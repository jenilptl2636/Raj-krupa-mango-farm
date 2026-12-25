<?php
/**
 * api/update_stock.php
 * Tables used: `products`, `activity_logs`
 * Authenticated Staff/Admin/SuperAdmin/Owner quick stock & availability adjustment API.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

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

$pid = intval($_POST['product_id'] ?? 0);
$stock = intval($_POST['stock'] ?? -1);
$is_available = !empty($_POST['is_available']) ? 1 : 0;

$conn = get_db_connection();
if (!$conn || $pid <= 0 || $stock < 0 || $stock > 100000000) {
    echo json_encode(['success' => false, 'message' => 'Invalid product or database offline.']);
    exit();
}

$actor = $_SESSION['admin_user'] ?? 'admin';
$ok = set_product_stock_with_batches($pid, $stock, $conn, $actor, 'Quick stock update', $is_available);

if ($ok) {
    log_activity('Stock Updated', "Product #{$pid} stock set to {$stock} (available: {$is_available})");
}

if (!$ok) http_response_code(409);
echo json_encode([
    'success' => $ok,
    'stock' => $stock,
    'is_available' => $is_available,
    'message' => $ok ? 'Stock and warehouse batches updated.' : 'Stock adjustment failed or exceeds available batch stock.'
]);
