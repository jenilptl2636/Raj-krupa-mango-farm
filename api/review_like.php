<?php
/**
 * api/review_like.php
 * Tables used: `review_likes`
 * Login-gated Review Like toggle for Verified Customer Reviews.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

if (!is_customer_logged_in()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'requires_login' => true,
        'message_en' => 'Please login first to like customer reviews.',
        'message_gu' => 'રિવ્યુ લાઈક કરવા માટે પહેલાં લોગિન કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message_en' => 'Invalid security token. Refresh the page and try again.', 'message_gu' => 'સુરક્ષા ટોકન અમાન્ય છે. પેજ રિફ્રેશ કરીને ફરી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;

$rid = intval($data['review_id'] ?? 0);
$cid = current_customer_id();
$conn = get_db_connection();

if (!$conn || $rid <= 0) {
    echo json_encode(['success' => false], JSON_UNESCAPED_UNICODE);
    exit();
}

$chk = $conn->prepare("SELECT `id` FROM `review_likes` WHERE `review_id` = ? AND `customer_id` = ? LIMIT 1");
$chk->bind_param('ii', $rid, $cid);
$chk->execute();
$exists = $chk->get_result()->fetch_assoc();
$chk->close();

$liked = false;
if ($exists) {
    $del = $conn->prepare("DELETE FROM `review_likes` WHERE `review_id` = ? AND `customer_id` = ?");
    $del->bind_param('ii', $rid, $cid);
    $del->execute();
    $del->close();
} else {
    $ins = $conn->prepare("INSERT IGNORE INTO `review_likes` (`review_id`, `customer_id`) VALUES (?, ?)");
    $ins->bind_param('ii', $rid, $cid);
    $ins->execute();
    $ins->close();
    $liked = true;
}

$cnt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM `review_likes` WHERE `review_id` = {$rid}"));
echo json_encode(['success' => true, 'liked' => $liked, 'count' => intval($cnt['c'] ?? 0)]);
