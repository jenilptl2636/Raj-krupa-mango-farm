<?php
/**
 * config/notifications_helper.php
 * Tables used: `notifications`, `settings`, `activity_logs`
 * Sends SMS, Email, and In-App Customer Profile Notifications for:
 * - Successful Registration
 * - Password Reset
 * - Order Confirmation
 * - Order Status Updates
 * - Order Delivery
 */
require_once __DIR__ . '/database.php';

function dispatch_email_alert($to_email, $subject, $message_text, $conn = null) {
    if (empty($to_email) || !filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $db = $conn ?: get_db_connection();
    if (get_setting_value('email_notifications_enabled', '1', $db) !== '1') {
        return false;
    }
    $from = get_setting_value('email', 'rajkrupamangofarm@gmail.com', $db);
    $html = "<html><body style='font-family:Arial,sans-serif;background:#04180e;color:#f5f5f4;padding:20px;'>
        <div style='max-width:560px;margin:auto;background:#0a2216;border:1px solid #f5a000;border-radius:14px;padding:22px;'>
        <h3 style='color:#ffd54f;margin-top:0;'>Raj Krupa Mango Farm</h3>
        <p style='line-height:1.6;'>" . nl2br(htmlspecialchars($message_text, ENT_QUOTES, 'UTF-8')) . "</p>
        <hr style='border-color:#1e4d33;margin:16px 0;'>
        <small style='color:#a8a29e;'>Talala (Gir), Gujarat &bull; Phone: +91 9904200283</small>
        </div></body></html>";
    $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: Raj Krupa Mango Farm <{$from}>\r\n";
    return @mail($to_email, $subject, $html, $headers);
}

function dispatch_sms_alert($recipient_phone, $text_msg, $conn = null) {
    $clean = preg_replace('/\D/', '', (string)$recipient_phone);
    if (strlen($clean) > 10 && substr($clean, 0, 2) === '91') $clean = substr($clean, 2);
    if (strlen($clean) !== 10 || !function_exists('curl_init')) return false;

    $db = $conn ?: get_db_connection();
    if (get_setting_value('sms_notifications_enabled', '1', $db) !== '1') return false;

    $provider = strtolower(trim((string)get_setting_value('sms_provider', 'disabled', $db)));
    $api_key = trim((string)get_setting_value('sms_api_key', '', $db));
    $sender_id = trim((string)get_setting_value('sms_sender_id', 'RKMFAR', $db));
    $template_id = trim((string)get_setting_value('sms_template_id', '', $db));
    if ($provider === '' || $provider === 'disabled' || $api_key === '') return false;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    if ($provider === 'webhook' && filter_var($template_id, FILTER_VALIDATE_URL)) {
        curl_setopt($ch, CURLOPT_URL, $template_id);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $api_key, 'Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['to' => '+91' . $clean, 'message' => $text_msg, 'sender' => $sender_id]));
        $ok = curl_exec($ch) !== false;
        curl_close($ch);
        return $ok;
    } elseif ($provider === 'fast2sms') {
        curl_setopt($ch, CURLOPT_URL, 'https://www.fast2sms.com/dev/bulkV2');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['authorization: ' . $api_key, 'Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['route' => 'q', 'message' => $text_msg, 'numbers' => $clean]));
        $ok = curl_exec($ch) !== false;
        curl_close($ch);
        return $ok;
    }
    curl_close($ch);
    return false;
}

function notify_customer_event($event, $data = []) {
    $conn = get_db_connection();
    $phone = trim((string)($data['phone'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $name = trim((string)($data['name'] ?? 'Customer'));
    $tid = trim((string)($data['tracking_id'] ?? ''));
    $inv = trim((string)($data['invoice_no'] ?? ''));
    $st = trim((string)($data['status'] ?? ''));

    $title_en = 'Raj Krupa Mango Farm Update';
    $title_gu = 'રાજ કૃપા મેંગો ફાર્મ સૂચના';
    $msg_en = '';
    $msg_gu = '';

    if ($event === 'registration') {
        $title_en = 'Welcome to Raj Krupa Mango Farm!';
        $title_gu = 'રાજ કૃપા મેંગો ફાર્મમાં સ્વાગત છે!';
        $msg_en = "Hello {$name}, your customer account (+91-{$phone}) is now verified and active.";
        $msg_gu = "નમસ્તે {$name}, તમારું ગ્રાહક ખાતું (+91-{$phone}) સફળતાપૂર્વક રજીસ્ટર થઈ ગયું છે.";
    } elseif ($event === 'password_reset') {
        $title_en = 'Password Reset Successful';
        $title_gu = 'પાસવર્ડ સફળતાપૂર્વક બદલાયો';
        $msg_en = "Security Notice: Password for +91-{$phone} was updated cleanly.";
        $msg_gu = "સુરક્ષા સૂચના: +91-{$phone} નો પાસવર્ડ સફળતાપૂર્વક બદલાઈ ગયો છે.";
    } elseif ($event === 'order_confirmed') {
        $title_en = "Order Received: {$tid}";
        $title_gu = "ઓર્ડર નોંધાયો: {$tid}";
        $msg_en = "Thank you {$name}! Order {$tid} (Invoice {$inv}) has been placed. Track live anytime on our portal.";
        $msg_gu = "આભાર {$name}! તમારો ઓર્ડર {$tid} (બિલ {$inv}) નોંધાઈ ગયો છે.";
    } elseif ($event === 'order_updated') {
        $title_en = "Order {$tid} Update: {$st}";
        $title_gu = "ઓર્ડર {$tid} અપડેટ: {$st}";
        $msg_en = "Hello {$name}, your mango order {$tid} is now: {$st}.";
        $msg_gu = "નમસ્તે {$name}, તમારા ઓર્ડર {$tid} ની નવી સ્થિતિ: {$st}.";
    } elseif ($event === 'order_delivered') {
        $title_en = "Delivered: {$tid}";
        $title_gu = "ઓર્ડર ડિલિવર થયો: {$tid}";
        $msg_en = "Hello {$name}, your Gir Kesar mango box ({$tid}) has been Delivered! Share a photo review in your profile.";
        $msg_gu = "નમસ્તે {$name}, તમારું ગીર કેસર કેરી બોક્સ ({$tid}) સફળતાપૂર્વક ડિલિવર થઈ ગયું છે!";
    }

    if ($msg_en === '') return false;

    // 1. In-App Profile Notification (`notifications` table)
    if ($conn && $phone !== '') {
        $ins = $conn->prepare("INSERT INTO `notifications` (`target_role`,`target_phone`,`title_en`,`title_gu`,`message_en`,`message_gu`) VALUES ('customer',?,?,?,?,?)");
        if ($ins) {
            $ins->bind_param('sssss', $phone, $title_en, $title_gu, $msg_en, $msg_gu);
            $ins->execute();
            $ins->close();
        }
    }

    // 2. SMS + Email notifications
    if ($phone !== '') dispatch_sms_alert($phone, $msg_en, $conn);
    if ($email !== '') dispatch_email_alert($email, $title_en, $msg_en, $conn);
    return true;
}
