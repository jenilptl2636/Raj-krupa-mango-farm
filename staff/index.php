<?php
/**
 * staff/index.php
 * Tables used: `orders`, `order_staff_assignments`, `products`, `delivery_areas`, `order_tracking_logs`, `activity_logs`
 * Dedicated Farm Staff Operations Panel (Packing, Dispatch Queue, Stock Check & Pincode Lookup).
 */
require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/notifications_helper.php';
if (!is_staff_or_above()) {
    render_access_denied('Staff Member or above');
}

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'staff');
$msg = '';
$err = '';
$is_staff = (($_SESSION['admin_role'] ?? '') === 'staff');
$staff_id = intval($_SESSION['admin_id'] ?? 0);
$staff_statuses = ['Processing', 'Packed', 'Quality Checked', 'Ready To Dispatch', 'Dispatched', 'Out For Delivery', 'Delivered'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF security token.';
    } else {
    $act = $_POST['action'] ?? '';
    if ($act === 'staff_status') {
        $oid = intval($_POST['order_id'] ?? 0);
        $st = trim((string)($_POST['order_status'] ?? ''));
        if ($oid <= 0 || !in_array($st, $staff_statuses, true)) {
            $err = 'Choose a valid order and an operational status.';
        } elseif ($is_staff && !is_order_assigned_to_staff($oid, $staff_id, $conn)) {
            $err = 'This order is not assigned to your Staff account.';
        } else {
            $tk_stmt = $conn->prepare("SELECT `tracking_id`, `invoice_no`, `customer_name`, `customer_phone`, `customer_email`, `payment_method`, `payment_status` FROM `orders` WHERE `id` = ? AND `is_deleted` = 0 LIMIT 1");
            if (!$tk_stmt) {
                $err = 'Could not load the order for update.';
            } else {
                $tk_stmt->bind_param('i', $oid);
                $tk_stmt->execute();
                $tk = $tk_stmt->get_result()->fetch_assoc();
                $tk_stmt->close();
                if (!$tk) {
                    $err = 'Order not found or no longer active.';
                } elseif (($tk['payment_method'] ?? '') === 'UPI_QR'
                    && ($tk['payment_status'] ?? '') !== 'Verified'
                    && !in_array($st, ['New', 'Order Placed', 'Cancelled'], true)) {
                    $err = 'Verify the UPI payment before advancing this order.';
                } elseif (!mysqli_begin_transaction($conn)) {
                    $err = 'Could not start the order update.';
                } else {
                    $tid = $tk['tracking_id'] ?? '';
                    $loc = 'Talala Packing Hub';
                    $note = 'Updated by Staff (' . ($_SESSION['admin_user'] ?? 'staff') . ')';
                    $u = $conn->prepare("UPDATE `orders` SET `order_status` = ? WHERE `id` = ? AND `is_deleted` = 0");
                    $l = $conn->prepare("INSERT INTO `order_tracking_logs` (`order_id`,`tracking_id`,`status`,`location`,`notes`) VALUES (?,?,?,?,?)");
                    $update_ok = $u && $l;
                    if ($update_ok) {
                        $u->bind_param('si', $st, $oid);
                        $update_ok = $u->execute();
                    }
                    if ($update_ok) {
                        $l->bind_param('issss', $oid, $tid, $st, $loc, $note);
                        $update_ok = $l->execute();
                    }
                    if ($u) $u->close();
                    if ($l) $l->close();

                    if ($update_ok && mysqli_commit($conn)) {
                        notify_customer_event($st === 'Delivered' ? 'order_delivered' : 'order_updated', [
                            'name' => $tk['customer_name'] ?? '',
                            'phone' => $tk['customer_phone'] ?? '',
                            'email' => $tk['customer_email'] ?? '',
                            'tracking_id' => $tid,
                            'invoice_no' => $tk['invoice_no'] ?? '',
                            'status' => $st
                        ]);
                        log_activity('Staff Order Update', "Order #{$oid} marked {$st}");
                        $msg = "Order #{$oid} updated to {$st}.";
                    } else {
                        mysqli_rollback($conn);
                        $err = 'Could not save the order update and tracking event.';
                    }
                }
            }
        }
    } elseif ($act === 'staff_stock') {
        $pid = intval($_POST['product_id'] ?? 0);
        $stk = intval($_POST['stock'] ?? -1);
        if ($pid <= 0) {
            $err = 'Invalid product selected.';
        } else {
            if ($stk < 0 || $stk > 100000000) {
                $err = 'Enter a valid non-negative stock count.';
            } elseif (set_product_stock_with_batches($pid, $stk, $conn, $_SESSION['admin_user'] ?? 'staff', 'Staff inventory adjustment')) {
                log_activity('Staff Stock Update', "Product #{$pid} stock set to {$stk}");
                $msg = "Product #{$pid} stock updated to {$stk}.";
            } else {
                $err = 'Stock adjustment failed or exceeds available batch stock.';
            }
        }
    }
    }
}

$queue = [];
$products = [];
if ($conn) {
    if ($is_staff) {
        $q = $conn->prepare("SELECT o.`id`,o.`tracking_id`,o.`customer_name`,o.`customer_phone`,o.`city`,o.`pincode`,o.`order_items`,o.`order_status` FROM `orders` o INNER JOIN `order_staff_assignments` osa ON osa.`order_id` = o.`id` WHERE osa.`staff_id` = ? AND o.`is_deleted` = 0 AND o.`order_status` NOT IN ('Delivered','Cancelled') ORDER BY o.`id` ASC");
        if ($q) {
            $q->bind_param('i', $staff_id);
            $q->execute();
            $queue_result = $q->get_result();
            while ($r = $queue_result->fetch_assoc()) $queue[] = $r;
            $q->close();
        }
    } else {
        $q = mysqli_query($conn, "SELECT `id`,`tracking_id`,`customer_name`,`customer_phone`,`city`,`pincode`,`order_items`,`order_status` FROM `orders` WHERE `is_deleted` = 0 AND `order_status` NOT IN ('Delivered','Cancelled') ORDER BY `id` ASC");
        if ($q) while ($r = mysqli_fetch_assoc($q)) $queue[] = $r;
    }

    $p = mysqli_query($conn, "SELECT `id`,`name_en`,`weight`,`stock`,`is_available` FROM `products` WHERE `is_deleted` = 0 ORDER BY `id` ASC");
    if ($p) while ($r = mysqli_fetch_assoc($p)) $products[] = $r;
}

render_admin_header('Staff Operations Hub', 'staff_hub');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Active Packing &amp; Dispatch Queue (<?= count($queue); ?>)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                    <tr class="border-b border-stone-800 text-stone-400 uppercase">
                        <th class="py-2 pr-4">Tracking ID</th>
                        <th class="py-2 pr-4">Customer &amp; City</th>
                        <th class="py-2 pr-4">Boxes</th>
                        <th class="py-2 pr-4">Current Stage</th>
                        <th class="py-2 text-right">Advance Stage</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800/70">
                    <?php if (empty($queue)): ?>
                        <tr><td colspan="5" class="py-6 text-center text-stone-500">All orders are delivered or cleared!</td></tr>
                    <?php else: foreach ($queue as $o):
                        $items = json_decode((string)$o['order_items'], true) ?: [];
                    ?>
                        <tr>
                            <td class="py-3 pr-4 font-mono font-bold text-gold-400"><?= e($o['tracking_id']); ?></td>
                            <td class="py-3 pr-4"><?= e($o['customer_name']); ?><div class="text-stone-400"><?= e($o['city']); ?> - <?= e($o['pincode']); ?></div><a class="text-gold-400" href="tel:<?= e($o['customer_phone']); ?>"><?= e($o['customer_phone']); ?></a></td>
                            <td class="py-3 pr-4">
                                <?php foreach ($items as $it): ?>
                                    <div><?= e(($it['name_en'] ?? 'Item') . ' × ' . intval($it['quantity'] ?? 1)); ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td class="py-3 pr-4"><span class="px-2.5 py-0.5 rounded-full bg-gold-500/20 text-gold-300 font-bold text-[10px]"><?= e($o['order_status']); ?></span></td>
                            <td class="py-3 text-right">
                                <form method="POST" action="index.php<?= e($as_param); ?>" class="inline-flex gap-1.5 items-center">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="action" value="staff_status">
                                    <input type="hidden" name="order_id" value="<?= intval($o['id']); ?>">
                                    <select name="order_status" class="rkm-input px-2 py-1 text-[11px]">
                                        <?php foreach ($staff_statuses as $st): ?>
                                            <option value="<?= e($st); ?>" <?= $o['order_status'] === $st ? 'selected' : ''; ?>><?= e($st); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-gold-500 text-onyx-950 font-bold text-[11px]">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Orchard Stock Quick Update</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
            <?php foreach ($products as $p): ?>
            <form method="POST" action="index.php<?= e($as_param); ?>" class="p-4 rounded-2xl bg-onyx-900 border border-stone-800 space-y-2.5">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="staff_stock">
                <input type="hidden" name="product_id" value="<?= intval($p['id']); ?>">
                <div class="font-bold text-white truncate"><?= e($p['name_en']); ?></div>
                <div class="text-[11px] text-stone-400"><?= e($p['weight']); ?></div>
                <div class="flex gap-2">
                    <input type="number" name="stock" value="<?= intval($p['stock']); ?>" min="0" class="rkm-input px-3 py-1.5 flex-1">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-gold-500 text-onyx-950 font-bold">Save</button>
                </div>
            </form>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php render_admin_footer(); ?>
