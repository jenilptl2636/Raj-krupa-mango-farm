<?php
/**
 * api/newsletter.php
 * Tables used: `newsletter_subscribers`
 * Stores email newsletter signups safely.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message_en' => 'Invalid security token. Refresh the page and try again.', 'message_gu' => 'સુરક્ષા ટોકન અમાન્ય છે. પેજ રિફ્રેશ કરીને ફરી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;

$email = trim((string)($data['email'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message_en' => 'Enter a valid email address.', 'message_gu' => 'સાચું ઈમેઈલ સરનામું દાખલ કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$conn = get_db_connection();
if (!$conn) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message_en' => 'Newsletter signup is temporarily unavailable. Please try again later.', 'message_gu' => 'ન્યૂઝલેટર માટે હાલમાં નોંધણી થઈ શકતી નથી. કૃપા કરીને પછી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$st = $conn->prepare("INSERT IGNORE INTO `newsletter_subscribers` (`email`) VALUES (?)");
if (!$st) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message_en' => 'Unable to save your subscription right now.', 'message_gu' => 'હાલમાં તમારી નોંધણી સાચવી શકાતી નથી.'], JSON_UNESCAPED_UNICODE);
    exit();
}
$st->bind_param('s', $email);
$saved = $st->execute();
$added = $saved && $st->affected_rows === 1;
$st->close();
if (!$saved) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message_en' => 'Unable to save your subscription right now.', 'message_gu' => 'હાલમાં તમારી નોંધણી સાચવી શકાતી નથી.'], JSON_UNESCAPED_UNICODE);
    exit();
}

echo json_encode([
    'success' => true,
    'message_en' => $added
        ? 'Your email has been added to the harvest updates list. Email alerts are not sent automatically yet.'
        : 'Your email is already on the harvest updates list. Email alerts are not sent automatically yet.',
    'message_gu' => $added
        ? 'તમારું ઈમેઈલ પાકની માહિતીની યાદીમાં ઉમેરાયું છે. હાલમાં ઈમેઈલ અપડેટ આપમેળે મોકલાતા નથી.'
        : 'તમારું ઈમેઈલ પહેલેથી યાદીમાં છે. હાલમાં ઈમેઈલ અપડેટ આપમેળે મોકલાતા નથી.'
], JSON_UNESCAPED_UNICODE);
