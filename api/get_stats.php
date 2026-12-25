<?php
/**
 * api/get_stats.php
 * Tables used: `orders`, `order_staff_assignments`
 * Real-time order polling & dashboard KPI counters (role-isolated).
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

sync_role_session_context();
if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$conn = get_db_connection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database offline']);
    exit();
}

$last_id = max(0, intval($_GET['last_id'] ?? 0));
$is_staff = (($_SESSION['admin_role'] ?? '') === 'staff');
$staff_id = intval($_SESSION['admin_id'] ?? 0);
$revenue_select = is_owner() ? "COALESCE(SUM(o.`total_amount`), 0)" : "0";
if ($is_staff) {
    $stats_stmt = $conn->prepare("SELECT COUNT(DISTINCT o.`id`) AS total, {$revenue_select} AS revenue, SUM(CASE WHEN o.`order_status` NOT IN ('Delivered', 'Cancelled') THEN 1 ELSE 0 END) AS pending, SUM(CASE WHEN o.`order_status` = 'Delivered' THEN 1 ELSE 0 END) AS delivered FROM `orders` o INNER JOIN `order_staff_assignments` osa ON osa.`order_id` = o.`id` WHERE osa.`staff_id` = ? AND o.`is_deleted` = 0");
    if (!$stats_stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not load assigned-order statistics.']);
        exit();
    }
    $stats_stmt->bind_param('i', $staff_id);
    if (!$stats_stmt->execute()) {
        $stats_stmt->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not load assigned-order statistics.']);
        exit();
    }
    $stats = $stats_stmt->get_result()->fetch_assoc() ?: [];
    $stats_stmt->close();
} else {
    $stats_res = mysqli_query($conn, "SELECT
        COUNT(*) AS total,
        " . (is_owner() ? "COALESCE(SUM(total_amount), 0)" : "0") . " AS revenue,
        SUM(CASE WHEN order_status NOT IN ('Delivered', 'Cancelled') THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN order_status = 'Delivered' THEN 1 ELSE 0 END) AS delivered
        FROM `orders` WHERE `is_deleted` = 0");
    $stats = $stats_res ? mysqli_fetch_assoc($stats_res) : [];
}

$new_orders = [];
if ($last_id > 0) {
    if ($is_staff) {
        $stmt = $conn->prepare("SELECT o.`id`, o.`tracking_id`, o.`customer_name`, o.`order_status` FROM `orders` o INNER JOIN `order_staff_assignments` osa ON osa.`order_id` = o.`id` WHERE o.`id` > ? AND osa.`staff_id` = ? AND o.`is_deleted` = 0 ORDER BY o.`id` DESC");
    } elseif (is_owner()) {
        $stmt = $conn->prepare("SELECT `id`, `tracking_id`, `customer_name`, `total_amount`, `order_status` FROM `orders` WHERE `id` > ? AND `is_deleted` = 0 ORDER BY `id` DESC");
    } else {
        $stmt = $conn->prepare("SELECT `id`, `tracking_id`, `customer_name`, `order_status` FROM `orders` WHERE `id` > ? AND `is_deleted` = 0 ORDER BY `id` DESC");
    }
    if ($stmt) {
        if ($is_staff) $stmt->bind_param('ii', $last_id, $staff_id);
        else $stmt->bind_param('i', $last_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $new_orders[] = $r;
        }
        $stmt->close();
    }
}

if ($is_staff) {
    $max_stmt = $conn->prepare("SELECT MAX(o.`id`) AS max_id FROM `orders` o INNER JOIN `order_staff_assignments` osa ON osa.`order_id` = o.`id` WHERE osa.`staff_id` = ? AND o.`is_deleted` = 0");
    if (!$max_stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not load the latest assigned order.']);
        exit();
    }
    $max_stmt->bind_param('i', $staff_id);
    if (!$max_stmt->execute()) {
        $max_stmt->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not load the latest assigned order.']);
        exit();
    }
    $max_row = $max_stmt->get_result()->fetch_assoc();
    $max_stmt->close();
} else {
    $max_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(`id`) AS max_id FROM `orders` WHERE `is_deleted` = 0"));
}
echo json_encode([
    'success' => true,
    'max_id' => intval($max_row['max_id'] ?? 0),
    'new_orders_count' => count($new_orders),
    'new_orders' => $new_orders,
    'stats' => [
        'total' => intval($stats['total'] ?? 0),
        'revenue' => is_owner() ? floatval($stats['revenue'] ?? 0) : null,
        'pending' => intval($stats['pending'] ?? 0),
        'delivered' => intval($stats['delivered'] ?? 0)
    ]
]);
