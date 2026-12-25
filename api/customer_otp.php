<?php
/**
 * api/customer_otp.php
 * Tables used: `customer_otps`, `otp_rate_limits`, `customers`
 * Sends & verifies 6-digit OTPs strictly to the user's own mobile number via SMS Gateway,
 * enforcing 5-minute expiry and 45s / 15-min resend rate limiting.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/otp_gateway.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message_en' => 'Invalid security token. Refresh the page and try again.', 'message_gu' => 'સુરક્ષા ટોકન અમાન્ય છે. પેજ રિફ્રેશ કરીને ફરી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$action = trim((string)($data['action'] ?? ''));
$phone_raw = trim((string)($data['phone'] ?? ''));
$action_type = trim((string)($data['action_type'] ?? 'checkout'));
$allowed_types = ['checkout', 'customer_register', 'customer_login', 'customer_reset', 'my_orders'];
if (!in_array($action_type, $allowed_types, true)) {
    $action_type = 'checkout';
}

$conn = get_db_connection();
$client_ip = get_client_ip();

$resolved_email = '';
$clean_phone = '';
if (filter_var($phone_raw, FILTER_VALIDATE_EMAIL) && in_array($action_type, ['customer_login', 'customer_reset'], true) && $conn) {
    $em_lookup = $conn->prepare("SELECT `phone`, `email` FROM `customers` WHERE `email` = ? LIMIT 1");
    if ($em_lookup) {
        $em_lookup->bind_param('s', $phone_raw);
        $em_lookup->execute();
        $em_row = $em_lookup->get_result()->fetch_assoc();
        $em_lookup->close();
        if ($em_row) {
            $clean_phone = preg_replace('/\D/', '', (string)$em_row['phone']);
            $resolved_email = trim((string)$em_row['email']);
        }
    }
    if ($clean_phone === '') {
        echo json_encode([
            'success' => false,
            'message_en' => 'No customer account registered with this email address.',
            'message_gu' => 'આ ઈમેઈલ સરનામા સાથે કોઈ ગ્રાહક ખાતું નોંધાયેલું નથી.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
} else {
    $clean_phone = preg_replace('/\D/', '', $phone_raw);
    if (strlen($clean_phone) > 10 && substr($clean_phone, 0, 2) === '91') {
        $clean_phone = substr($clean_phone, 2);
    }
}

if (strlen($clean_phone) !== 10 || !preg_match('/^[6-9]\d{9}$/', $clean_phone)) {
    echo json_encode([
        'success' => false,
        'message_en' => 'Please enter a valid 10-digit Indian mobile number.',
        'message_gu' => 'કૃપા કરીને ૧૦ અંકનો સાચો ભારતીય મોબાઈલ નંબર દાખલ કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Strict identity check: Customer must send OTP only to their own logged-in number at checkout
if ($action_type === 'checkout' && is_customer_logged_in() && $clean_phone !== current_customer_phone()) {
    echo json_encode([
        'success' => false,
        'message_en' => 'Checkout OTP can only be sent to your signed-in account mobile number.',
        'message_gu' => 'ચેકઆઉટ OTP ફક્ત તમારા લોગિન કરેલા મોબાઈલ નંબર પર જ મોકલી શકાય છે.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($action === 'send_otp') {
    // Verify account presence for customer_reset before sending
    if ($action_type === 'customer_reset' && $conn) {
        $chk_c = $conn->prepare("SELECT `id` FROM `customers` WHERE `phone` = ? LIMIT 1");
        $chk_c->bind_param('s', $clean_phone);
        $chk_c->execute();
        $found_c = $chk_c->get_result()->fetch_assoc();
        $chk_c->close();
        if (!$found_c) {
            echo json_encode([
                'success' => false,
                'message_en' => 'No customer account registered with this mobile number.',
                'message_gu' => 'આ મોબાઈલ નંબર સાથે કોઈ ગ્રાહક ખાતું નોંધાયેલું નથી.'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
    }

    // Enforce resend rate-limit
    $rl = check_otp_rate_limit($clean_phone, $client_ip, $action_type);
    if (!$rl['allowed']) {
        $wait = intval($rl['wait_seconds']);
        log_customer_otp_event($clean_phone, $action_type, 'sms', 'rate_limited');
        echo json_encode([
            'success' => false,
            'rate_limited' => true,
            'wait_seconds' => $wait,
            'message_en' => $rl['reason'] === 'cooldown'
                ? "Please wait {$wait} seconds before requesting another OTP."
                : 'Too many OTP requests. Please try again after 15 minutes.',
            'message_gu' => $rl['reason'] === 'cooldown'
                ? "નવો OTP મંગાવતા પહેલાં કૃપા કરીને " . to_gu_digits($wait) . " સેકન્ડ રાહ જુઓ."
                : 'ઘણા બધા OTP પ્રયાસો થયા છે. કૃપા કરીને ૧૫ મિનિટ પછી પ્રયાસ કરો.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $otp_code = strval(random_int(100000, 999999));

    if ($conn) {
        $del = $conn->prepare("DELETE FROM `customer_otps` WHERE `phone` = ? AND `action_type` = ?");
        if ($del) {
            $del->bind_param('ss', $clean_phone, $action_type);
            $del->execute();
            $del->close();
        }

        $ins = $conn->prepare("INSERT INTO `customer_otps` (`phone`, `otp_hash`, `action_type`, `is_verified`, `expires_at`) VALUES (?, ?, ?, 0, DATE_ADD(NOW(), INTERVAL 5 MINUTE))");
        if ($ins) {
            $otp_hash = hash('sha256', $otp_code);
            $ins->bind_param('sss', $clean_phone, $otp_hash, $action_type);
            $ins->execute();
            $ins->close();
        }
    }

    record_otp_send($clean_phone, $client_ip, $action_type);
    $sms_res = dispatch_sms_otp($clean_phone, $otp_code, 'Customer Verification');

    // Email fallback is limited to addresses already on an account, never an arbitrary request address.
    $cust_email = $resolved_email;
    if ($cust_email === '' && $action_type === 'checkout' && is_customer_logged_in() && current_customer_phone() === $clean_phone) {
        $cust_email = trim((string)$_SESSION['customer_email']);
    }
    if ($cust_email === '' && $conn) {
        $em_st = $conn->prepare("SELECT `email` FROM `customers` WHERE `phone` = ? AND `email` IS NOT NULL AND `email` != '' LIMIT 1");
        if ($em_st) {
            $em_st->bind_param('s', $clean_phone);
            $em_st->execute();
            $em_row = $em_st->get_result()->fetch_assoc();
            $em_st->close();
            if ($em_row && !empty($em_row['email'])) {
                $cust_email = trim((string)$em_row['email']);
            }
        }
    }
    $email_res = ['sent' => false, 'mode' => 'skipped'];
    if (empty($sms_res['sent']) && $cust_email !== '') {
        $email_res = dispatch_email_otp($cust_email, $otp_code, 'Customer Verification');
    }

    $gu_phone = to_gu_digits($clean_phone);
    $any_sent = !empty($sms_res['sent']) || !empty($email_res['sent']);
    $otp_channel = !empty($sms_res['sent']) ? 'sms' : (!empty($email_res['sent']) ? 'email' : 'local');
    log_customer_otp_event($clean_phone, $action_type, $otp_channel, $any_sent ? 'sent' : 'delivery_failed');
    if (!$any_sent && !is_local_dev_env()) {
        if ($conn) {
            $del = $conn->prepare("DELETE FROM `customer_otps` WHERE `phone` = ? AND `action_type` = ?");
            if ($del) {
                $del->bind_param('ss', $clean_phone, $action_type);
                $del->execute();
                $del->close();
            }
        }

        http_response_code(503);
        echo json_encode([
            'success' => false,
            'sms_sent' => false,
            'email_sent' => false,
            'message_en' => 'OTP could not be delivered. The farm must configure a working SMS gateway or email service before verification can continue.',
            'message_gu' => 'OTP મોકલી શકાયો નથી. ચકાસણી ચાલુ કરવા માટે ફાર્મે કાર્યરત SMS ગેટવે અથવા ઈમેઈલ સેવા ગોઠવવી જરૂરી છે.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $_SESSION['customer_otp_' . $clean_phone] = [
        'code_hash' => hash('sha256', $otp_code),
        'action_type' => $action_type,
        'channel' => $otp_channel,
        'expires' => time() + 300
    ];
    $masked_email = '';
    if ($cust_email !== '' && filter_var($cust_email, FILTER_VALIDATE_EMAIL)) {
        $email_parts = explode('@', $cust_email, 2);
        $masked_email = substr($email_parts[0], 0, 1) . str_repeat('*', max(2, strlen($email_parts[0]) - 1)) . '@' . $email_parts[1];
    }

    $resp = [
        'success' => true,
        'phone' => $clean_phone,
        'sms_sent' => !empty($sms_res['sent']),
        'email_sent' => !empty($email_res['sent']),
        'message_en' => !empty($sms_res['sent'])
            ? "6-digit SMS OTP sent to +91-{$clean_phone}. Valid for 5 minutes."
            : (!empty($email_res['sent'])
                ? "6-digit backup OTP sent to your email ({$masked_email}). Valid for 5 minutes."
                : "6-digit OTP generated for +91-{$clean_phone} (Configure SMS API Key in Owner Settings for live SMS). Valid 5 mins."),
        'message_gu' => "૬ અંકનો OTP +૯૧-{$gu_phone} પર મોકલવામાં આવ્યો છે. (માન્યતા: ૫ મિનિટ)"
    ];

    if (!$any_sent && ($sms_res['mode'] ?? '') === 'local_fallback' && is_local_dev_env()) {
        $resp['otp_for_testing'] = $otp_code;
    }

    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit();
}

if ($action === 'verify_otp') {
    $submitted = trim((string)($data['otp_code'] ?? ''));
    if (!preg_match('/^\d{6}$/', $submitted)) {
        echo json_encode([
            'success' => false,
            'verified' => false,
            'message_en' => 'Please enter the complete 6-digit OTP code.',
            'message_gu' => 'કૃપા કરીને ૬ અંકનો સંપૂર્ણ OTP દાખલ કરો.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $valid = false;
    if ($conn) {
        $chk = $conn->prepare("SELECT `id` FROM `customer_otps` WHERE `phone` = ? AND `otp_hash` = ? AND `action_type` = ? AND `expires_at` >= NOW() AND `is_verified` = 0 ORDER BY id DESC LIMIT 1");
        if ($chk) {
            $submitted_hash = hash('sha256', $submitted);
            $chk->bind_param('sss', $clean_phone, $submitted_hash, $action_type);
            $chk->execute();
            $row = $chk->get_result()->fetch_assoc();
            $chk->close();
            if ($row) {
                $valid = true;
                $upd = $conn->prepare("UPDATE `customer_otps` SET `is_verified` = 1 WHERE `id` = ?");
                if ($upd) {
                    $upd->bind_param('i', $row['id']);
                    $upd->execute();
                    $upd->close();
                }
            }
        }
    }

    if (!$valid && isset($_SESSION['customer_otp_' . $clean_phone])) {
        $sess = $_SESSION['customer_otp_' . $clean_phone];
        if (($sess['action_type'] ?? '') === $action_type && time() <= intval($sess['expires']) && hash_equals($sess['code_hash'], hash('sha256', $submitted))) {
            $valid = true;
        }
    }

    if ($valid) {
        $otp_session = $_SESSION['customer_otp_' . $clean_phone] ?? [];
        $otp_channel = (string)($otp_session['channel'] ?? 'sms');
        unset($_SESSION['customer_otp_' . $clean_phone]);
        $token = bin2hex(random_bytes(24));
        $_SESSION['verified_phone_' . $clean_phone] = [
            'token' => $token,
            'action_type' => $action_type,
            'channel' => $otp_channel,
            'timestamp' => time()
        ];
        log_customer_otp_event($clean_phone, $action_type, $otp_channel, 'verified');
        if ($action_type === 'customer_register' || $action_type === 'customer_reset') {
            log_customer_activity('mobile_verification', 'Registered mobile OTP verification completed.', null, null, ['action_type' => $action_type]);
        }

        echo json_encode([
            'success' => true,
            'verified' => true,
            'phone' => $clean_phone,
            'verification_token' => $token,
            'message_en' => 'Mobile number verified successfully!',
            'message_gu' => 'મોબાઈલ નંબર સફળતાપૂર્વક વેરિફાય થઈ ગયો છે!'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    log_customer_otp_event($clean_phone, $action_type, 'unknown', 'verification_failed');
    echo json_encode([
        'success' => false,
        'verified' => false,
        'message_en' => 'Invalid or expired OTP code! Please retry.',
        'message_gu' => 'અમાન્ય અથવા સમય વીતી ગયેલો OTP કોડ! કૃપા કરીને ફરી પ્રયાસ કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

echo json_encode(['success' => false, 'message_en' => 'Invalid OTP action.']);
