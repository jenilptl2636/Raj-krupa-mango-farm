<?php
/**
 * admin/orders.php
 * Tables used: `orders`, `order_staff_assignments`, `order_tracking_logs`, `payments`, `admin_users`, `activity_logs`, `security_logs`
 * Full Order Management, 8-step status workflow, Soft-Delete / Trash Restore, and Permanent Deletion.
 */
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/../config/notifications_helper.php';
$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'staff');
$view_trash = (($_GET['view'] ?? '') === 'trash' && is_owner());
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF security token.';
    } else {
        $act = $_POST['action'] ?? '';
        $oid = intval($_POST['order_id'] ?? 0);

        if ($act === 'assign_staff' && $oid > 0 && is_admin() && !$view_trash) {
            $staff_ids = $_POST['staff_ids'] ?? [];
            $staff_ids = is_array($staff_ids) ? array_values(array_unique(array_filter(array_map('intval', $staff_ids), static function ($id) { return $id > 0; }))) : [];
            $order_check = $conn->prepare("SELECT `id` FROM `orders` WHERE `id` = ? AND `is_deleted` = 0 LIMIT 1");
            if (!$order_check) {
                $err = 'Could not verify the order before assigning staff.';
            } else {
                $order_check->bind_param('i', $oid);
                $order_check->execute();
                $order_exists = (bool)$order_check->get_result()->fetch_assoc();
                $order_check->close();

                $valid_staff_ids = [];
                if ($staff_ids !== []) {
                    $placeholders = implode(',', array_fill(0, count($staff_ids), '?'));
                    $staff_check = $conn->prepare("SELECT `id` FROM `admin_users` WHERE `role` = 'staff' AND `status` = 'active' AND `id` IN ({$placeholders})");
                    if ($staff_check) {
                        $types = str_repeat('i', count($staff_ids));
                        $staff_check->bind_param($types, ...$staff_ids);
                        if ($staff_check->execute()) {
                            $staff_result = $staff_check->get_result();
                            while ($staff_row = $staff_result->fetch_assoc()) $valid_staff_ids[] = intval($staff_row['id']);
                        }
                        $staff_check->close();
                    }
                }

                if (!$order_exists) {
                    $err = 'Order not found or no longer active.';
                } elseif (count($valid_staff_ids) !== count($staff_ids)) {
                    $err = 'Assignments can only be made to active Staff accounts.';
                } elseif (!mysqli_begin_transaction($conn)) {
                    $err = 'Could not start the assignment update.';
                } else {
                    $delete_assignments = $conn->prepare("DELETE FROM `order_staff_assignments` WHERE `order_id` = ?");
                    $insert_assignment = $conn->prepare("INSERT INTO `order_staff_assignments` (`order_id`, `staff_id`, `assigned_by`) VALUES (?, ?, ?)");
                    $assignment_ok = $delete_assignments && $insert_assignment;
                    if ($assignment_ok) {
                        $delete_assignments->bind_param('i', $oid);
                        $assignment_ok = $delete_assignments->execute();
                    }
                    if ($assignment_ok) {
                        $actor_id = intval($_SESSION['admin_id'] ?? 0);
                        foreach ($valid_staff_ids as $staff_id) {
                            $insert_assignment->bind_param('iii', $oid, $staff_id, $actor_id);
                            if (!$insert_assignment->execute()) {
                                $assignment_ok = false;
                                break;
                            }
                        }
                    }
                    if ($delete_assignments) $delete_assignments->close();
                    if ($insert_assignment) $insert_assignment->close();

                    if ($assignment_ok && mysqli_commit($conn)) {
                        log_activity('Order Staff Assigned', 'Staff assignments updated for Order #' . $oid);
                        $msg = "Staff assignments updated for Order #{$oid}.";
                    } else {
                        mysqli_rollback($conn);
                        $err = 'Could not save staff assignments. No assignment changes were kept.';
                    }
                }
            }
        } elseif ($act === 'update_status' && $oid > 0) {
            $new_status = trim((string)($_POST['order_status'] ?? ''));
            $notes = trim((string)($_POST['notes'] ?? ''));
            if (in_array($new_status, get_all_valid_order_statuses(), true)) {
                $prev_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT `tracking_id`, `order_status`, `payment_method`, `payment_status` FROM `orders` WHERE `id` = {$oid} LIMIT 1"));
                $prev_status = $prev_row['order_status'] ?? '';

                if ($new_status === 'Payment Verified') {
                    $err = 'Verify payment from the Payments section; order status cannot verify funds.';
                } elseif (($prev_row['payment_method'] ?? '') === 'UPI_QR'
                    && ($prev_row['payment_status'] ?? '') !== 'Verified'
                    && !in_array($new_status, ['New', 'Order Placed', 'Cancelled'], true)) {
                    $err = 'Verify the UPI payment before advancing this order.';
                } else {
                    if ($new_status === 'Cancelled') {
                        $status_updated = cancel_order_and_restore_stock($oid, $conn, $_SESSION['admin_user'] ?? 'admin');
                    } else {
                        $st = $conn->prepare("UPDATE `orders` SET `order_status` = ? WHERE `id` = ?");
                        if ($st) {
                            $st->bind_param('si', $new_status, $oid);
                            $status_updated = $st->execute();
                            $st->close();
                        } else {
                            $status_updated = false;
                        }
                    }

                    if (!$status_updated) {
                        $err = $new_status === 'Cancelled'
                            ? 'Order cancellation and stock restoration failed. Please retry or contact the owner.'
                            : 'Could not update the order status.';
                    } else {
                        $tid = $prev_row['tracking_id'] ?? '';
                        $loc = 'Jashapur (Gir) Hub';
                        $tn = $notes !== '' ? $notes : ('Status milestone updated by ' . ($_SESSION['admin_user'] ?? 'admin'));

                        $lt = $conn->prepare("INSERT INTO `order_tracking_logs` (`order_id`, `tracking_id`, `status`, `location`, `notes`) VALUES (?, ?, ?, ?, ?)");
                        if ($lt) {
                            $lt->bind_param('issss', $oid, $tid, $new_status, $loc, $tn);
                            $lt->execute();
                            $lt->close();
                        }

                        log_activity('Order Status Updated', "Order #{$oid} status changed to {$new_status}");
                        $oc_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT `customer_name`,`customer_phone`,`customer_email`,`tracking_id` FROM `orders` WHERE `id` = {$oid} LIMIT 1"));
                        if ($oc_info) {
                            notify_customer_event($new_status === 'Delivered' ? 'order_delivered' : 'order_updated', [
                                'name' => $oc_info['customer_name'],
                                'phone' => $oc_info['customer_phone'],
                                'email' => $oc_info['customer_email'],
                                'tracking_id' => $oc_info['tracking_id'],
                                'status' => $new_status
                            ]);
                        }
                        $msg = "Order #{$oid} status updated to {$new_status}.";
                    }
                }
            }
        } elseif ($act === 'soft_delete' && $oid > 0 && is_owner()) {
            $actor = $_SESSION['admin_user'] ?? 'owner';
            $sd = $conn->prepare("UPDATE `orders` SET `is_deleted` = 1, `deleted_by` = ?, `deleted_at` = NOW() WHERE `id` = ?");
            $sd->bind_param('si', $actor, $oid);
            $sd->execute();
            $sd->close();
            log_activity('Order Soft Deleted', "Order #{$oid} moved to trash by {$actor}");
            $msg = "Order #{$oid} moved to trash.";
        } elseif ($act === 'restore_order' && $oid > 0 && is_owner()) {
            mysqli_query($conn, "UPDATE `orders` SET `is_deleted` = 0, `deleted_by` = NULL, `deleted_at` = NULL WHERE `id` = {$oid}");
            log_activity('Order Restored', "Order #{$oid} restored from trash");
            $msg = "Order #{$oid} restored.";
        } elseif ($act === 'permanent_delete' && $oid > 0) {
            if (!is_owner()) {
                $err = 'Only Farm Owner can permanently erase orders.';
            } else {
                $pwd = trim((string)($_POST['confirm_password'] ?? ''));
                $aid = intval($_SESSION['admin_id'] ?? 0);
                $ps = $conn->prepare("SELECT `password` FROM `admin_users` WHERE `id` = ? AND `status` = 'active' LIMIT 1");
                $ps->bind_param('i', $aid);
                $ps->execute();
                $urow = $ps->get_result()->fetch_assoc();
                $ps->close();

                if ($urow && password_verify($pwd, $urow['password'])) {
                    mysqli_query($conn, "DELETE FROM `order_tracking_logs` WHERE `order_id` = {$oid}");
                    mysqli_query($conn, "DELETE FROM `payments` WHERE `order_id` = {$oid}");
                    mysqli_query($conn, "DELETE FROM `orders` WHERE `id` = {$oid}");
                    log_activity('Order Permanently Deleted', "Order #{$oid} permanently erased");
                    $msg = "Order #{$oid} permanently deleted.";
                } else {
                    log_security('Unauthorized Delete Attempt', 'High', "Invalid password for permanent order delete #{$oid}", $_SESSION['admin_user'] ?? '');
                    $err = 'Incorrect account password. Permanent delete denied.';
                }
            }
        }
    }
}

$search = trim((string)($_GET['search'] ?? ''));
$f_status = trim((string)($_GET['status'] ?? ''));
$where = [$view_trash ? "`is_deleted` = 1" : "`is_deleted` = 0"];
$params = [];
$types = '';

if ($search !== '') {
    $like = '%' . $search . '%';
    $oid_search = intval(ltrim($search, '#'));
    if ($oid_search > 0 && ctype_digit(ltrim($search, '#'))) {
        $where[] = "(`id` = ? OR `tracking_id` LIKE ? OR `invoice_no` LIKE ? OR `customer_name` LIKE ? OR `customer_phone` LIKE ? OR `city` LIKE ?)";
        array_push($params, $oid_search, $like, $like, $like, $like, $like);
        $types .= 'isssss';
    } else {
        $where[] = "(`tracking_id` LIKE ? OR `invoice_no` LIKE ? OR `customer_name` LIKE ? OR `customer_phone` LIKE ? OR `city` LIKE ?)";
        array_push($params, $like, $like, $like, $like, $like);
        $types .= 'sssss';
    }
}
if ($f_status !== '') {
    $where[] = "`order_status` = ?";
    $params[] = $f_status;
    $types .= 's';
}

$orders = [];
if ($conn) {
    $sql = "SELECT * FROM `orders` WHERE " . implode(' AND ', $where) . " ORDER BY `id` DESC";
    $st = $conn->prepare($sql);
    if ($st) {
        if ($types !== '') {
            $st->bind_param($types, ...$params);
        }
        $st->execute();
        $res = $st->get_result();
        while ($r = $res->fetch_assoc()) {
            $orders[] = $r;
        }
        $st->close();
    }
}

$active_staff = [];
$assigned_staff_by_order = [];
if ($conn && is_admin()) {
    $staff_result = mysqli_query($conn, "SELECT `id`, `name` FROM `admin_users` WHERE `role` = 'staff' AND `status` = 'active' ORDER BY `name`");
    if ($staff_result) while ($staff_row = mysqli_fetch_assoc($staff_result)) $active_staff[] = $staff_row;

    $assignment_result = mysqli_query($conn, "SELECT osa.`order_id`, au.`id`, au.`name` FROM `order_staff_assignments` osa INNER JOIN `admin_users` au ON au.`id` = osa.`staff_id` WHERE au.`role` = 'staff' AND au.`status` = 'active'");
    if ($assignment_result) {
        while ($assignment = mysqli_fetch_assoc($assignment_result)) {
            $order_key = intval($assignment['order_id']);
            $assigned_staff_by_order[$order_key][] = $assignment;
        }
    }
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="raj_krupa_orders_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: no-store, private');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Order ID', 'Tracking ID', 'Invoice No', 'Customer Name', 'Phone', 'City', 'PIN Code', 'Total Amount', 'Payment Method', 'Payment Status', 'Order Status', 'Created At']);
    foreach ($orders as $ord) {
        fputcsv($out, [$ord['id'], $ord['tracking_id'], $ord['invoice_no'], $ord['customer_name'], $ord['customer_phone'], $ord['city'], $ord['pincode'], $ord['total_amount'], $ord['payment_method'], $ord['payment_status'], $ord['order_status'], $ord['created_at']]);
    }
    fclose($out);
    exit();
}

render_admin_header('Orders Management', 'orders');
?>

<div class="space-y-5">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <!-- Filters -->
    <div class="glass-card rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
        <form method="GET" action="orders.php" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="as_role" value="<?= e($_SESSION['admin_role'] ?? 'staff'); ?>">
            <?php if ($view_trash): ?><input type="hidden" name="view" value="trash"><?php endif; ?>
            <input type="text" name="search" value="<?= e($search); ?>" placeholder="Search Order ID, Tracking, Invoice, Name, Phone..." class="rkm-input px-3.5 py-2 w-72">
            <select name="status" class="rkm-input px-3 py-2">
                <option value="">All Statuses</option>
                <?php foreach (get_all_valid_order_statuses() as $s): ?>
                    <option value="<?= e($s); ?>" <?= $f_status === $s ? 'selected' : ''; ?>><?= e($s); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="gold-btn px-4 py-2">Filter</button>
        </form>
        <div class="flex items-center gap-2">
            <a href="orders.php<?= e($as_param . '&export=csv&search=' . urlencode($search) . '&status=' . urlencode($f_status)); ?>"
               class="px-3.5 py-2 rounded-xl bg-emerald-600/20 border border-emerald-500/40 text-emerald-300 font-bold hover:bg-emerald-600 hover:text-onyx-950 transition">
                <i class="fa-solid fa-file-excel mr-1"></i>Export CSV
            </a>
            <?php if (is_owner()): ?>
                <a href="orders.php<?= e($as_param . ($view_trash ? '' : '&view=trash')); ?>" class="px-3.5 py-2 rounded-xl bg-onyx-900 border border-stone-700 text-stone-300 hover:text-gold-400 font-bold">
                    <?= $view_trash ? 'Active Orders' : 'Trash Bin (Owner)'; ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2.5 pr-4">Order / Tracking</th>
                    <th class="py-2.5 pr-4">Customer &amp; City</th>
                    <th class="py-2.5 pr-4">Items &amp; Total</th>
                    <th class="py-2.5 pr-4">Payment</th>
                    <th class="py-2.5 pr-4">Assigned Staff</th>
                    <th class="py-2.5 pr-4">Workflow Status</th>
                    <th class="py-2.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="py-8 text-center text-stone-500">No matching orders found.</td></tr>
                <?php else: foreach ($orders as $ord):
                    $items = json_decode((string)$ord['order_items'], true) ?: [];
                ?>
                <tr>
                    <td class="py-3.5 pr-4 align-top">
                        <div class="font-mono font-black text-gold-400"><?= e($ord['tracking_id']); ?></div>
                        <div class="text-[10px] text-stone-500"><?= e($ord['invoice_no']); ?></div>
                        <div class="text-[10px] text-stone-500"><?= e(date('d M Y H:i', strtotime($ord['created_at']))); ?></div>
                    </td>
                    <td class="py-3.5 pr-4 align-top">
                        <div class="font-bold text-white"><?= e($ord['customer_name']); ?></div>
                        <div class="text-stone-400"><?= e($ord['customer_phone']); ?></div>
                        <div class="text-[11px] text-stone-400"><?= e($ord['city']); ?> - <?= e($ord['pincode']); ?></div>
                    </td>
                    <td class="py-3.5 pr-4 align-top">
                        <?php foreach ($items as $it): ?>
                            <div class="text-[11px] text-stone-300"><?= e(($it['name_en'] ?? $it['name'] ?? 'Item') . ' × ' . intval($it['quantity'] ?? 1)); ?></div>
                        <?php endforeach; ?>
                        <div class="font-black text-emerald-400 mt-1">₹<?= e(number_format(floatval($ord['total_amount']), 2)); ?></div>
                    </td>
                    <td class="py-3.5 pr-4 align-top">
                        <div class="font-bold"><?= e($ord['payment_method']); ?></div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $ord['payment_status'] === 'Verified' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300'; ?>"><?= e($ord['payment_status']); ?></span>
                        <?php if (!empty($ord['notes'])): ?><div class="text-[10px] text-stone-400 mt-1"><?= e($ord['notes']); ?></div><?php endif; ?>
                    </td>
                    <td class="py-3.5 pr-4 align-top">
                        <?php if (!$view_trash): ?>
                            <?php $assigned_ids = array_map('intval', array_column($assigned_staff_by_order[intval($ord['id'])] ?? [], 'id')); ?>
                            <form method="POST" action="orders.php<?= e($as_param); ?>" class="space-y-1.5">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="assign_staff">
                                <input type="hidden" name="order_id" value="<?= intval($ord['id']); ?>">
                                <select name="staff_ids[]" multiple size="3" aria-label="Assign staff to order <?= intval($ord['id']); ?>" class="rkm-input min-w-36 px-2 py-1 text-[10px]">
                                    <?php foreach ($active_staff as $staff_member): ?>
                                        <option value="<?= intval($staff_member['id']); ?>" <?= in_array(intval($staff_member['id']), $assigned_ids, true) ? 'selected' : ''; ?>><?= e($staff_member['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="block rounded-lg bg-onyx-850 border border-stone-700 px-2 py-1 text-[10px] font-bold text-gold-300">Save Assignment</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td class="py-3.5 pr-4 align-top">
                        <?php if (!$view_trash): ?>
                        <form method="POST" action="orders.php<?= e($as_param); ?>" class="flex gap-1.5 items-center">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?= intval($ord['id']); ?>">
                            <select name="order_status" class="rkm-input px-2 py-1.5 text-[11px]">
                                <?php if ($ord['order_status'] === 'Payment Verified'): ?>
                                    <option value="" selected disabled>Payment Verified — choose next status</option>
                                <?php endif; ?>
                                <?php foreach (get_all_valid_order_statuses() as $st): ?>
                                    <?php if ($st === 'Payment Verified') continue; ?>
                                    <option value="<?= e($st); ?>" <?= $ord['order_status'] === $st ? 'selected' : ''; ?>><?= e($st); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-gold-500 text-onyx-950 font-bold text-[11px]">Save</button>
                        </form>
                        <?php else: ?>
                            <span class="text-red-300 font-bold"><?= e($ord['order_status']); ?> (Trashed)</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3.5 text-right align-top space-y-1.5">
                        <div class="flex justify-end gap-2">
                            <a href="<?= e(app_url('track.php?id=' . urlencode($ord['tracking_id']))); ?>" target="_blank" class="text-gold-400 hover:underline font-bold">Track</a>
                            <a href="<?= e(app_url('invoice.php?id=' . urlencode($ord['tracking_id']))); ?>" target="_blank" class="text-emerald-400 hover:underline font-bold">Invoice</a>
                        </div>
                        <?php if (is_owner() && !$view_trash): ?>
                            <form method="POST" action="orders.php<?= e($as_param); ?>" onsubmit="return confirm('Move order to trash?');">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="soft_delete">
                                <input type="hidden" name="order_id" value="<?= intval($ord['id']); ?>">
                                <button type="submit" class="text-red-400 hover:underline text-[11px]">Move to Trash</button>
                            </form>
                        <?php elseif ($view_trash && is_owner()): ?>
                            <form method="POST" action="orders.php<?= e($as_param . '&view=trash'); ?>">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="restore_order">
                                <input type="hidden" name="order_id" value="<?= intval($ord['id']); ?>">
                                <button type="submit" class="text-emerald-400 hover:underline text-[11px]">Restore</button>
                            </form>
                            <form method="POST" action="orders.php<?= e($as_param . '&view=trash'); ?>" class="flex gap-1 justify-end mt-1" onsubmit="return confirm('Permanently delete this order?');">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="permanent_delete">
                                <input type="hidden" name="order_id" value="<?= intval($ord['id']); ?>">
                                <input type="password" name="confirm_password" required placeholder="Owner Password" class="rkm-input px-2 py-1 w-28 text-[10px]">
                                <button type="submit" class="px-2 py-1 rounded bg-red-700 text-white text-[10px] font-bold">Erase</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_admin_footer(); ?>
