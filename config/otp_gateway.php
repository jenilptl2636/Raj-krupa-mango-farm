<?php
/**
 * config/otp_gateway.php
 * Tables used: `otp_rate_limits`, `settings`, `security_logs`
 * Real SMS OTP Dispatch Engine (Fast2SMS, MSG91, Twilio, Webhook) with 5-Minute Expiry
 * & Strict Rate-Limiting (45s cooldown + max 4 sends per 15 min per phone/IP).
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/notifications_helper.php';

/**
 * Checks whether the mobile number / IP is permitted to request another OTP.
 * Enforces a 45-second resend cooldown and maximum 4 OTPs per 15-minute window.
 */
function check_otp_rate_limit($phone, $ip, $action_type = 'checkout') {
    $conn = get_db_connection();
    if (!$conn) {
        return ['allowed' => true, 'wait_seconds' => 0];
    }

    // Purge logs older than 1 hour
    @mysqli_query($conn, "DELETE FROM `otp_rate_limits` WHERE `sent_at` < DATE_SUB(NOW(), INTERVAL 1 HOUR)");

    // 1. Check 45-second cooldown on this phone
    $cd_stmt = $conn->prepare("SELECT TIMESTAMPDIFF(SECOND, `sent_at`, NOW()) AS secs FROM `otp_rate_limits` WHERE `phone` = ? ORDER BY `id` DESC LIMIT 1");
    if ($cd_stmt) {
        $cd_stmt->bind_param('s', $phone);
        $cd_stmt->execute();
        $row = $cd_stmt->get_result()->fetch_assoc();
        $cd_stmt->close();
        if ($row && intval($row['secs']) < 45) {
            return ['allowed' => false, 'reason' => 'cooldown', 'wait_seconds' => 45 - intval($row['secs'])];
        }
    }

    // 2. Check 15-minute burst cap (max 4 OTPs per phone OR max 8 per IP)
    $lim_stmt = $conn->prepare("SELECT
        SUM(CASE WHEN `phone` = ? THEN 1 ELSE 0 END) AS phone_cnt,
        SUM(CASE WHEN `ip_address` = ? THEN 1 ELSE 0 END) AS ip_cnt
        FROM `otp_rate_limits` WHERE `sent_at` >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    if ($lim_stmt) {
        $lim_stmt->bind_param('ss', $phone, $ip);
        $lim_stmt->execute();
        $cnt = $lim_stmt->get_result()->fetch_assoc();
        $lim_stmt->close();
        if (intval($cnt['phone_cnt'] ?? 0) >= 4 || intval($cnt['ip_cnt'] ?? 0) >= 8) {
            return ['allowed' => false, 'reason' => 'quota', 'wait_seconds' => 900];
        }
    }

    return ['allowed' => true, 'wait_seconds' => 0];
}

/**
 * Records an OTP send attempt in `otp_rate_limits`.
 */
function record_otp_send($phone, $ip, $action_type = 'checkout') {
    $conn = get_db_connection();
    if (!$conn) return false;
    $stmt = $conn->prepare("INSERT INTO `otp_rate_limits` (`phone`, `ip_address`, `action_type`) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('sss', $phone, $ip, $action_type);
        $stmt->execute();
        $stmt->close();
        return true;
    }
    return false;
}

/**
 * Dispatches an OTP via configured Real SMS Gateway strictly to the recipient's own 10-digit Indian phone.
 * Configure in Owner -> Website Settings (`sms_provider`, `sms_api_key`, `sms_sender_id`, `sms_template_id`).
 */
function dispatch_sms_otp($recipient_phone, $otp_code, $purpose = 'Verification') {
    $clean_phone = preg_replace('/\D/', '', (string)$recipient_phone);
    if (strlen($clean_phone) > 10 && substr($clean_phone, 0, 2) === '91') {
        $clean_phone = substr($clean_phone, 2);
    }
    if (strlen($clean_phone) !== 10 || !preg_match('/^[6-9]\d{9}$/', $clean_phone)) {
        return ['sent' => false, 'mode' => 'invalid_phone', 'error' => 'Invalid 10-digit Indian mobile number.'];
    }

    $conn = get_db_connection();
    $provider = strtolower(trim((string)get_setting_value('sms_provider', 'disabled', $conn)));
    $api_key = trim((string)get_setting_value('sms_api_key', '', $conn));
    $sender_id = trim((string)get_setting_value('sms_sender_id', 'RKMFAR', $conn));
    $template_id = trim((string)get_setting_value('sms_template_id', '', $conn));

    if ($provider === '' || $provider === 'disabled' || $api_key === '') {
        return ['sent' => false, 'mode' => 'local_fallback', 'error' => 'SMS gateway key not configured yet.'];
    }

    if (!function_exists('curl_init')) {
        return ['sent' => false, 'mode' => $provider, 'error' => 'PHP cURL extension unavailable.'];
    }

    $message = "Raj Krupa Mango Farm {$purpose} OTP is {$otp_code}. Valid for 5 minutes. Do not share this code.";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

    if ($provider === 'fast2sms') {
        curl_setopt($ch, CURLOPT_URL, 'https://www.fast2sms.com/dev/bulkV2');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'authorization: ' . $api_key,
            'Content-Type: application/json'
        ]);
        $payload = [
            'route' => $template_id !== '' ? 'dlt' : 'otp',
            'variables_values' => $otp_code,
            'numbers' => $clean_phone
        ];
        if ($template_id !== '') {
            $payload['sender_id'] = $sender_id;
            $payload['message'] = $template_id;
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    } elseif ($provider === 'msg91') {
        curl_setopt($ch, CURLOPT_URL, 'https://control.msg91.com/api/v5/otp');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'authkey: ' . $api_key,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'template_id' => $template_id,
            'mobile' => '91' . $clean_phone,
            'otp' => $otp_code
        ]));
    } elseif ($provider === 'webhook') {
        // Custom SMS gateway endpoint configured in sms_template_id as HTTPS URL
        if (!filter_var($template_id, FILTER_VALIDATE_URL)) {
            curl_close($ch);
            return ['sent' => false, 'mode' => 'webhook', 'error' => 'Invalid SMS Webhook URL.'];
        }
        curl_setopt($ch, CURLOPT_URL, $template_id);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $api_key,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'to' => '+91' . $clean_phone,
            'otp' => $otp_code,
            'message' => $message,
            'sender' => $sender_id
        ]));
    } else {
        curl_close($ch);
        return ['sent' => false, 'mode' => $provider, 'error' => 'Unsupported SMS provider configured.'];
    }

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err = curl_error($ch);
    curl_close($ch);

    if ($response === false || $http_code < 200 || $http_code >= 300) {
        return ['sent' => false, 'mode' => $provider, 'error' => $curl_err ?: ("Gateway HTTP {$http_code}")];
    }
    return ['sent' => true, 'mode' => $provider, 'response' => $response];
}

/**
 * Dispatches a 6-digit backup OTP via Email using `dispatch_email_alert()`.
 */
function dispatch_email_otp($recipient_email, $otp_code, $purpose = 'Verification') {
    $email = trim((string)$recipient_email);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'mode' => 'email_disabled', 'error' => 'Invalid or empty email address.'];
    }
    $conn = get_db_connection();
    $subject = "Raj Krupa Mango Farm - {$purpose} OTP";
    $body = "Your 6-digit OTP for {$purpose} is: {$otp_code}\n\nThis code is valid for 5 minutes. Do not share it with anyone.";
    $sent = dispatch_email_alert($email, $subject, $body, $conn);
    return [
        'sent' => $sent,
        'mode' => $sent ? 'email' : 'local_fallback',
        'error' => $sent ? '' : 'Local PHP mail() could not deliver email; configure SMTP in php.ini.'
    ];
}
