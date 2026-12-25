<?php
/**
 * admin/payments.php
 * Tables used: `payments`, `orders`, `order_tracking_logs`, `order_inventory_reservations`, `activity_logs`
 * UPI UTR & COD Verification Ledger:
 * Confirming Verified Payment advances order from 'Order Placed' -> 'Payment Verified' and logs tracking!
 */
require_once __DIR__ . '/auth.php';
require_owner();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    $pid = intval($_POST['payment_id'] ?? 0);
    $oid = intval($_POST['order_id'] ?? 0);
    $new_st = $_POST['payment_status'] ?? 'Pending';
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF security token.';
    } elseif ($pid <= 0 || $oid <= 0 || !in_array($new_st, ['Pending', 'Verified', 'Failed'], true)) {
        $err = 'Invalid payment update request.';
    } else {
        $actor = $_SESSION['admin_user'] ?? 'admin';
        if (!$conn->begin_transaction()) {
            $err = 'Could not begin the payment update. Please retry.';
        } else {
            try {
                $payment_stmt = $conn->prepare("SELECT `order_id`, `payment_status` FROM `payments` WHERE `id` = ? LIMIT 1 FOR UPDATE");
                if (!$payment_stmt) throw new RuntimeException('Could not prepare payment lookup.');
                $payment_stmt->bind_param('i', $pid);
                if (!$payment_stmt->execute()) throw new RuntimeException('Could not lock the payment record.');
                $payment_row = $payment_stmt->get_result()->fetch_assoc();
                $payment_stmt->close();
                if (!$payment_row || intval($payment_row['order_id']) !== $oid) {
                    throw new RuntimeException('Payment does not belong to the selected order.');
                }
                if ($payment_row['payment_status'] === 'Verified' && $new_st !== 'Verified') {
                    throw new RuntimeException('A verified payment cannot be downgraded; use the refund process.');
                }

                $order_stmt = $conn->prepare("SELECT `tracking_id`, `order_status`, `customer_phone` FROM `orders` WHERE `id` = ? LIMIT 1 FOR UPDATE");
                if (!$order_stmt) throw new RuntimeException('Could not prepare order payment lookup.');
                $order_stmt->bind_param('i', $oid);
                if (!$order_stmt->execute()) throw new RuntimeException('Could not lock the order.');
                $ord_r = $order_stmt->get_result()->fetch_assoc();
                $order_stmt->close();
                if (!$ord_r) throw new RuntimeException('The payment order no longer exists.');
                if ($new_st === 'Verified' && $ord_r['order_status'] === 'Cancelled') {
                    throw new RuntimeException('A cancelled order cannot have its payment verified.');
                }

                $payment_update = $conn->prepare("UPDATE `payments` SET `payment_status` = ?, `verified_by` = ?, `verified_at` = NOW() WHERE `id` = ?");
                if (!$payment_update) throw new RuntimeException('Could not prepare payment status update.');
                $payment_update->bind_param('ssi', $new_st, $actor, $pid);
                if (!$payment_update->execute()) throw new RuntimeException('Could not update payment status.');
                $payment_update->close();

                $order_update = $conn->prepare(
                    "UPDATE `orders`
                     SET `payment_status` = ?,
                         `inventory_confirmed_at` = CASE WHEN ? = 'Verified' THEN COALESCE(`inventory_confirmed_at`, NOW()) ELSE `inventory_confirmed_at` END,
                         `order_status` = CASE
                             WHEN ? = 'Verified' AND `order_status` IN ('New','Order Placed') THEN 'Payment Verified'
                             ELSE `order_status`
                         END
                     WHERE `id` = ?"
                );
                if (!$order_update) throw new RuntimeException('Could not prepare order payment update.');
                $order_update->bind_param('sssi', $new_st, $new_st, $new_st, $oid);
                if (!$order_update->execute()) throw new RuntimeException('Could not update order payment status.');
                $order_update->close();

                if ($new_st === 'Verified') {
                    $reservation_update = $conn->prepare(
                        "UPDATE `order_inventory_reservations` SET `status` = 'confirmed'
                         WHERE `order_id` = ? AND `status` = 'reserved'"
                    );
                    if (!$reservation_update) throw new RuntimeException('Could not prepare inventory confirmation.');
                    $reservation_update->bind_param('i', $oid);
                    if (!$reservation_update->execute()) throw new RuntimeException('Could not confirm reserved inventory.');
                    $reservation_update->close();

                    if (in_array($ord_r['order_status'], ['New', 'Order Placed'], true)) {
                        $track_status = 'Payment Verified';
                        $location = 'Raj Krupa Accounts';
                        $note = "Payment confirmed against statement by {$actor}.";
                        $tracking = $conn->prepare(
                            "INSERT INTO `order_tracking_logs` (`order_id`,`tracking_id`,`status`,`location`,`notes`)
                             VALUES (?,?,?,?,?)"
                        );
                        if (!$tracking) throw new RuntimeException('Could not prepare payment tracking history.');
                        $tracking->bind_param('issss', $oid, $ord_r['tracking_id'], $track_status, $location, $note);
                        if (!$tracking->execute()) throw new RuntimeException('Could not record payment tracking history.');
                        $tracking->close();
                    }
                }

                if (!$conn->commit()) throw new RuntimeException('Could not commit payment status update.');
                log_activity('Payment Status Updated', "Payment #{$pid} marked {$new_st} by {$actor}");
                $customer_lookup = $conn->prepare("SELECT `id` FROM `customers` WHERE `phone` = ? LIMIT 1");
                if ($customer_lookup) {
                    $customer_lookup->bind_param('s', $ord_r['customer_phone']);
                    $customer_lookup->execute();
                    $customer_row = $customer_lookup->get_result()->fetch_assoc();
                    $customer_lookup->close();
                    if ($customer_row) {
                        log_customer_activity('payment_status_changed', 'Administrator updated payment status for a customer order.', intval($customer_row['id']), ['payment_status' => $payment_row['payment_status']], ['payment_status' => $new_st, 'payment_id' => $pid, 'order_id' => $oid], 'admin');
                    }
                }
                $msg = "Payment #{$pid} updated to {$new_st}.";
            } catch (Throwable $ex) {
                $conn->rollback();
                error_log('Payment verification failed for payment #' . $pid . ': ' . $ex->getMessage());
                $err = $ex->getMessage();
            }
        }
    }
}

$payments = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT p.*, o.customer_name, o.customer_phone, o.invoice_no FROM `payments` p LEFT JOIN `orders` o ON o.id = p.order_id ORDER BY p.id DESC");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $payments[] = $r;
}

render_admin_header('Payments & UTR Ledger', 'payments');
?>

<div class="space-y-5">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <div class="glass-card rounded-2xl p-4 text-xs flex flex-wrap items-center justify-between gap-2">
        <span class="text-stone-300">Verify incoming UTR references against your configured UPI account before confirming dispatch.</span>
    </div>

    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2.5 pr-4">Tracking / Invoice</th>
                    <th class="py-2.5 pr-4">Customer</th>
                    <th class="py-2.5 pr-4">Method, UTR &amp; Proof</th>
                    <th class="py-2.5 pr-4">Amount</th>
                    <th class="py-2.5 pr-4">Status</th>
                    <th class="py-2.5 text-right">Verify / Update</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php if (empty($payments)): ?>
                    <tr><td colspan="6" class="py-8 text-center text-stone-500">No payment records found.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                <tr>
                    <td class="py-3 pr-4">
                        <div class="font-mono font-bold text-gold-400"><?= e($p['tracking_id']); ?></div>
                        <div class="text-[10px] text-stone-500"><?= e($p['invoice_no'] ?? '-'); ?></div>
                    </td>
                    <td class="py-3 pr-4">
                        <div class="font-bold text-white"><?= e($p['customer_name'] ?? 'Customer'); ?></div>
                        <div class="text-stone-400"><?= e($p['customer_phone'] ?? ''); ?></div>
                    </td>
                    <td class="py-3 pr-4">
                        <div class="font-bold"><?= e($p['payment_method']); ?></div>
                        <div class="font-mono text-[11px] text-stone-300"><?= e($p['transaction_ref'] ?: 'N/A'); ?></div>
                        <?php if (!empty($p['proof_image'])): ?>
                            <a href="<?= e(app_url($p['proof_image'])); ?>" target="_blank" class="text-[10px] text-gold-400 underline">View Screenshot</a>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 pr-4 font-black text-emerald-400">₹<?= e(number_format(floatval($p['amount']), 2)); ?></td>
                    <td class="py-3 pr-4">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $p['payment_status'] === 'Verified' ? 'bg-emerald-500/20 text-emerald-300' : ($p['payment_status'] === 'Failed' ? 'bg-red-500/20 text-red-300' : 'bg-amber-500/20 text-amber-300'); ?>">
                            <?= e($p['payment_status']); ?>
                        </span>
                        <?php if (!empty($p['verified_by'])): ?><div class="text-[10px] text-stone-500 mt-0.5">by <?= e($p['verified_by']); ?></div><?php endif; ?>
                    </td>
                    <td class="py-3 text-right">
                        <form method="POST" action="payments.php<?= e($as_param); ?>" class="inline-flex gap-1.5 items-center">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="payment_id" value="<?= intval($p['id']); ?>">
                            <input type="hidden" name="order_id" value="<?= intval($p['order_id']); ?>">
                            <select name="payment_status" class="rkm-input px-2 py-1 text-[11px]">
                                <option value="Pending" <?= $p['payment_status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="Verified" <?= $p['payment_status'] === 'Verified' ? 'selected' : ''; ?>>Verified</option>
                                <option value="Failed" <?= $p['payment_status'] === 'Failed' ? 'selected' : ''; ?>>Failed</option>
                            </select>
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-gold-500 text-onyx-950 font-bold text-[11px]">Confirm</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_admin_footer(); ?>
