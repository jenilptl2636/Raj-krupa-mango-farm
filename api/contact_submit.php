<?php
/**
 * api/contact_submit.php
 * Tables used: `contact_messages`
 * Saves customer contact / support messages safely.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message_en' => 'Invalid security token.', 'message_gu' => 'અમાન્ય સુરક્ષા ટોકન.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$name = trim((string)($_POST['name'] ?? ''));
$phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$subject = trim((string)($_POST['subject'] ?? 'General Farm Inquiry'));
$message = trim((string)($_POST['message'] ?? ''));

if ($name === '' || strlen($phone) < 10 || $message === '') {
    echo json_encode([
        'success' => false,
        'message_en' => 'Please enter your name, 10-digit phone number, and message.',
        'message_gu' => 'કૃપા કરીને તમારું નામ, મોબાઈલ નંબર અને સંદેશ લખો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$conn = get_db_connection();
if (!$conn) {
    echo json_encode(['success' => false, 'message_en' => 'Database offline.', 'message_gu' => 'ડેટાબેઝ ઓફલાઇન છે.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$cid = is_customer_logged_in() ? current_customer_id() : null;
$st = $conn->prepare("INSERT INTO `contact_messages` (`customer_id`,`name`,`phone`,`email`,`subject`,`message`) VALUES (?,?,?,?,?,?)");
$st->bind_param('isssss', $cid, $name, $phone, $email, $subject, $message);
$ok = $st->execute();
$st->close();
if ($ok && $cid !== null) log_customer_activity('support_ticket', 'Customer submitted an orchard support inquiry.', $cid, null, ['subject' => $subject]);

echo json_encode([
    'success' => $ok,
    'message_en' => $ok ? 'Thank you! Our Gir orchard team received your inquiry and will reply shortly.' : 'Unable to send message.',
    'message_gu' => $ok ? 'આભાર! અમારી ફાર્મ ટીમને તમારો સંદેશ મળી ગયો છે.' : 'સંદેશ મોકલી શકાયો નથી.'
], JSON_UNESCAPED_UNICODE);
