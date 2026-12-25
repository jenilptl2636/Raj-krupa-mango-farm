<?php
/**
 * Validated customer-facing interaction events that originate in the storefront UI.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

if (!is_customer_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Customer authentication required.']);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit();
}
$data = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($data)) $data = $_POST;
$event = trim((string)($data['event'] ?? ''));
$customer_id = current_customer_id();
$conn = get_db_connection();
if (!$conn) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Database unavailable.']);
    exit();
}

$allowed_events = ['product_search', 'cart_added', 'cart_removed', 'cart_quantity_changed', 'checkout_started', 'coupon_copy', 'invoice_download', 'invoice_print', 'invoice_share'];
$details = [];
$description = '';
if (!in_array($event, $allowed_events, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Unsupported activity event.']);
    exit();
}

if (in_array($event, ['cart_added', 'cart_removed', 'cart_quantity_changed'], true)) {
    $product_id = intval($data['product_id'] ?? 0);
    $product_stmt = $conn->prepare("SELECT `id` FROM `products` WHERE `id` = ? AND `is_deleted` = 0 LIMIT 1");
    $product_stmt->bind_param('i', $product_id);
    $product_stmt->execute();
    $product_exists = (bool)$product_stmt->get_result()->fetch_assoc();
    $product_stmt->close();
    if (!$product_exists) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Product was not found.']);
        exit();
    }
    $details = ['product_id' => $product_id];
    $description = 'Customer updated their local shopping basket.';
} elseif ($event === 'product_search') {
    $query = trim((string)($data['query'] ?? ''));
    if (strlen($query) < 2) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Search term is too short.']);
        exit();
    }
    $details = ['query' => substr($query, 0, 120)];
    $description = 'Customer searched the product catalog.';
} elseif ($event === 'checkout_started') {
    $description = 'Customer proceeded to the checkout flow.';
} elseif ($event === 'coupon_copy') {
    $code = strtoupper(trim((string)($data['coupon_code'] ?? '')));
    $coupon_stmt = $conn->prepare("SELECT `code` FROM `coupons` WHERE `code` = ? LIMIT 1");
    $coupon_stmt->bind_param('s', $code);
    $coupon_stmt->execute();
    $coupon = $coupon_stmt->get_result()->fetch_assoc();
    $coupon_stmt->close();
    if (!$coupon) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Coupon code was not found.']);
        exit();
    }
    $details = ['code' => $code];
    $description = 'Customer copied a coupon code.';
} elseif (in_array($event, ['invoice_download', 'invoice_print', 'invoice_share'], true)) {
    $tracking_id = trim((string)($data['tracking_id'] ?? ''));
    $order_stmt = $conn->prepare("SELECT `id`,`invoice_no` FROM `orders` WHERE `tracking_id` = ? AND `customer_phone` = ? AND `is_deleted` = 0 LIMIT 1");
    $phone = current_customer_phone();
    $order_stmt->bind_param('ss', $tracking_id, $phone);
    $order_stmt->execute();
    $order = $order_stmt->get_result()->fetch_assoc();
    $order_stmt->close();
    if (!$order) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'This invoice does not belong to the signed-in customer.']);
        exit();
    }
    $details = ['order_id' => intval($order['id']), 'invoice_no' => $order['invoice_no'], 'tracking_id' => $tracking_id];
    $description = 'Customer ' . str_replace('invoice_', '', $event) . ' an invoice.';
}

if (!log_customer_activity($event, $description, $customer_id, null, $details)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not save customer activity.']);
    exit();
}
echo json_encode(['success' => true]);
