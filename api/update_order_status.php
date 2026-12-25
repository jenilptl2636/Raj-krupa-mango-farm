<?php
/**
 * api/update_order_status.php
 * Tables used: `orders`, `payments`, `order_tracking_logs`, `activity_logs`
 * Updates an order along the shipment workflow and logs tracking history.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/notifications_helper.php';

sync_role_session_context();
if (empty($_SESSION['admin_logged_in']) || !is_staff_or_above()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit();
}

$order_id = intval($_POST['order_id'] ?? 0);
$new_status = trim((string)($_POST['order_status'] ?? ''));
$location = trim((string)($_POST['location'] ?? 'Jashapur (Gir) Hub'));
$notes = trim((string)($_POST['notes'] ?? ''));

$valid_statuses = get_all_valid_order_statuses();
if ($order_id <= 0 || !in_array($new_status, $valid_statuses, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid order status or ID.']);
    exit();
}

$conn = get_db_connection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database offline.']);
    exit();
}

$o_stmt = $conn->prepare("SELECT `tracking_id`, `invoice_no`, `customer_name`, `customer_phone`, `customer_email`, `order_status`, `payment_method`, `payment_status` FROM `orders` WHERE `id` = ? AND `is_deleted` = 0 LIMIT 1");
$o_stmt->bind_param('i', $order_id);
$o_stmt->execute();
$order = $o_stmt->get_result()->fetch_assoc();
$o_stmt->close();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found.']);
    exit();
}

if (($_SESSION['admin_role'] ?? '') === 'staff') {
    $staff_id = intval($_SESSION['admin_id'] ?? 0);
    if (!is_order_assigned_to_staff($order_id, $staff_id, $conn)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'This order is not assigned to your Staff account.']);
        exit();
    }
    if (!in_array($new_status, ['Processing', 'Packed', 'Quality Checked', 'Ready To Dispatch', 'Dispatched', 'Out For Delivery', 'Delivered'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Staff can only update operational order stages.']);
        exit();
    }
}

if ($new_status === 'Payment Verified') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Verify payment from the Payments section; order status cannot verify funds.']);
    exit();
}
if (($order['payment_method'] ?? '') === 'UPI_QR'
    && ($order['payment_status'] ?? '') !== 'Verified'
    && !in_array($new_status, ['New', 'Order Placed', 'Cancelled'], true)) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Verify the UPI payment before advancing this order.']);
    exit();
}

if ($new_status === 'Cancelled') {
    if (!cancel_order_and_restore_stock($order_id, $conn, $_SESSION['admin_user'] ?? 'admin')) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Order cancellation and stock restoration failed. Please retry or contact the owner.']);
        exit();
    }
} else {
    $upd = $conn->prepare("UPDATE `orders` SET `order_status` = ? WHERE `id` = ?");
    if (!$upd) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not prepare order status update.']);
        exit();
    }
    $upd->bind_param('si', $new_status, $order_id);
    if (!$upd->execute()) {
        $upd->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not update order status.']);
        exit();
    }
    $upd->close();
}

$track_note = $notes !== '' ? $notes : ('Status milestone updated by ' . ($_SESSION['admin_user'] ?? 'admin'));
$t_ins = $conn->prepare("INSERT INTO `order_tracking_logs` (`order_id`, `tracking_id`, `status`, `location`, `notes`) VALUES (?, ?, ?, ?, ?)");
$t_ins->bind_param('issss', $order_id, $order['tracking_id'], $new_status, $location, $track_note);
$t_ins->execute();
$t_ins->close();

log_activity('Order Status Updated', "Order #{$order_id} status changed to {$new_status}");
notify_customer_event($new_status === 'Delivered' ? 'order_delivered' : 'order_updated', [
    'name' => $order['customer_name'] ?? '',
    'phone' => $order['customer_phone'] ?? '',
    'email' => $order['customer_email'] ?? '',
    'tracking_id' => $order['tracking_id'] ?? '',
    'invoice_no' => $order['invoice_no'] ?? '',
    'status' => $new_status
]);

echo json_encode(['success' => true, 'order_status' => $new_status]);
