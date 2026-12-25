<?php
/**
 * api/send_invoice_email.php
 * Tables used: `orders`, `settings`
 * Sends an Official HTML Invoice Summary by Email (Authenticated Customer or Admin).
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

sync_role_session_context();
$is_staff = !empty($_SESSION['admin_logged_in']);
$is_cust = is_customer_logged_in();

if (!$is_staff && !$is_cust) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required to email invoice.']);
    exit();
}
if ($is_staff && !is_admin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Staff accounts cannot access invoice email.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF security token.']);
    exit();
}

$tracking_id = trim((string)($_POST['tracking_id'] ?? ''));
$to_email = trim((string)($_POST['email'] ?? ''));
if (!filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid recipient email address.']);
    exit();
}

$conn = get_db_connection();
if (!$conn || $tracking_id === '') {
    echo json_encode(['success' => false, 'message' => 'Order not specified or DB offline.']);
    exit();
}

$st = $conn->prepare("SELECT * FROM `orders` WHERE `tracking_id` = ? AND `is_deleted` = 0 LIMIT 1");
$st->bind_param('s', $tracking_id);
$st->execute();
$order = $st->get_result()->fetch_assoc();
$st->close();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found.']);
    exit();
}

// Customer can only email their own order invoice
if (!$is_staff && $order['customer_phone'] !== current_customer_phone()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized order access.']);
    exit();
}

$from_email = get_setting_value('email', 'rajkrupamangofarm@gmail.com', $conn);
$subject = "Tax Invoice {$order['invoice_no']} - Raj Krupa Mango Farm";
$track_link = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . app_url('track.php?id=' . urlencode($order['tracking_id']));

$body = "<html><body style='font-family:Arial,sans-serif;background:#141414;color:#f5f5f4;padding:24px;'>
<div style='max-width:600px;margin:auto;background:#1c1c1c;border:1px solid #f5a000;border-radius:16px;padding:24px;'>
<h2 style='color:#ffd54f;margin-top:0;'>Raj Krupa Mango Farm - Official Tax Invoice</h2>
<p><strong>Invoice No:</strong> " . e($order['invoice_no']) . "<br>
<strong>Tracking ID:</strong> " . e($order['tracking_id']) . "<br>
<strong>Customer:</strong> " . e($order['customer_name']) . " (" . e($order['customer_phone']) . ")<br>
<strong>Total Amount:</strong> Rs. " . number_format(floatval($order['total_amount']), 2) . "<br>
<strong>Payment Status:</strong> " . e($order['payment_status']) . " (" . e($order['payment_method']) . ")<br>
<strong>Order Status:</strong> " . e($order['order_status']) . "</p>
<p><a href='" . e($track_link) . "' style='display:inline-block;padding:10px 18px;background:#f5a000;color:#111;font-weight:bold;text-decoration:none;border-radius:8px;'>Track Your Order</a></p>
<hr style='border-color:#333;margin:18px 0;'>
<small style='color:#aaa;'>Raj Krupa Mango Farm, Jashapur (Gir), Talala, Gujarat - 362150</small>
</div></body></html>";

$headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: Raj Krupa Mango Farm <{$from_email}>\r\n";
$sent = @mail($to_email, $subject, $body, $headers);
if ($sent && $is_cust) {
    log_customer_activity('invoice_email', 'Customer emailed an invoice.', current_customer_id(), null, [
        'invoice_no' => (string)$order['invoice_no'],
        'tracking_id' => $tracking_id
    ]);
}

echo json_encode([
    'success' => $sent,
    'message' => $sent
        ? "Invoice emailed to {$to_email} successfully!"
        : "Server PHP mail() is not configured on local XAMPP. On live hosting with SMTP/sendmail enabled, this sends directly to {$to_email}."
]);
