<?php
/**
 * api/wishlist.php
 * Tables used: `customer_wishlist`, `products`
 * Requires Customer Login. Toggles or lists wishlist items for the logged-in customer.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

if (!is_customer_logged_in()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'requires_login' => true,
        'message_en' => 'Please login first to save products to your wishlist.',
        'message_gu' => 'વિશલિસ્ટમાં ઉમેરવા માટે પહેલાં લોગિન કરો.'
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

$cid = current_customer_id();
$pid = intval($data['product_id'] ?? 0);
$action = trim((string)($data['action'] ?? 'toggle'));
$conn = get_db_connection();

if (!$conn || $pid <= 0) {
    echo json_encode(['success' => false, 'message_en' => 'Invalid product or connection.', 'message_gu' => 'અમાન્ય વિગત.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$chk = $conn->prepare("SELECT `id` FROM `customer_wishlist` WHERE `customer_id` = ? AND `product_id` = ? LIMIT 1");
$chk->bind_param('ii', $cid, $pid);
$chk->execute();
$row = $chk->get_result()->fetch_assoc();
$chk->close();

if ($action === 'remove' || ($action === 'toggle' && $row)) {
    $del = $conn->prepare("DELETE FROM `customer_wishlist` WHERE `customer_id` = ? AND `product_id` = ?");
    $del->bind_param('ii', $cid, $pid);
    $del->execute();
    $del->close();
    log_customer_activity('wishlist_removed', 'Product removed from wishlist.', $cid, ['product_id' => $pid], null);
    echo json_encode([
        'success' => true,
        'in_wishlist' => false,
        'message_en' => 'Removed from Wishlist.',
        'message_gu' => 'વિશલિસ્ટમાંથી દૂર કર્યું.'
    ], JSON_UNESCAPED_UNICODE);
} else {
    $ins = $conn->prepare("INSERT IGNORE INTO `customer_wishlist` (`customer_id`, `product_id`) VALUES (?, ?)");
    $ins->bind_param('ii', $cid, $pid);
    $saved = $ins->execute();
    $ins->close();
    if ($saved) log_customer_activity('wishlist_added', 'Product added to wishlist.', $cid, null, ['product_id' => $pid]);
    echo json_encode([
        'success' => true,
        'in_wishlist' => true,
        'message_en' => 'Added to your Wishlist!',
        'message_gu' => 'વિશલિસ્ટમાં ઉમેર્યું!'
    ], JSON_UNESCAPED_UNICODE);
}
