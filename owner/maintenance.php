<?php
/**
 * owner/maintenance.php
 * Tables used: `admin_users`, `orders`, `order_staff_assignments`, `payments`, `order_tracking_logs`, `stock_logs`,
 * `warehouses`, `inventory_batches`, `inventory_movements`, `order_inventory_reservations`,
 * `coupons`, `customer_otps`, `login_attempts`, `activity_logs`, `security_logs`
 * STRICT AUTHORIZATION: Farm Owner Only (3-Step Security Verification: Password -> OTP -> Final Confirmation -> Reset).
 */
require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/otp_gateway.php';
require_owner();

$conn = get_db_connection();
$msg = '';
$err = '';
$flow = $_SESSION['owner_reset_flow'] ?? null;

$modules = [
    'reset_orders' => ['Reset Orders & Payments', 'Deletes `orders`, `payments`, `order_tracking_logs` and staff assignments while retaining inventory history.'],
    'reset_stock_logs' => ['Reset Inventory & Stock Logs', 'Restores product stock to 150 boxes and wipes `stock_logs`.'],
    'reset_logs' => ['Purge Activity & Security Logs', 'Clears `activity_logs`, `security_logs`, and `login_history`.'],
    'reset_cache' => ['Flush Application Cache', 'Resets PHP OPcache cleanly without modifying database records.']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF security token.';
    } else {
        $step_act = $_POST['step_action'] ?? '';
        $oid = intval($_SESSION['admin_id'] ?? 0);

        if ($step_act === 'cancel_reset') {
            unset($_SESSION['owner_reset_flow']);
            $flow = null;
        } elseif ($step_act === 'step1_password') {
            $target_mod = trim((string)($_POST['module_key'] ?? ''));
            $pwd = trim((string)($_POST['owner_password'] ?? ''));

            if (!isset($modules[$target_mod])) {
                $err = 'Select a valid maintenance module.';
            } else {
                $st = $conn->prepare("SELECT `password`, `phone`, `email` FROM `admin_users` WHERE `id` = ? AND `role` = 'owner' AND `status` = 'active' LIMIT 1");
                $st->bind_param('i', $oid);
                $st->execute();
                $row = $st->get_result()->fetch_assoc();
                $st->close();

                if (!$row || !password_verify($pwd, $row['password'])) {
                    log_security('Failed Reset Auth Step 1', 'Critical', "Invalid Owner password for module: {$target_mod}", $_SESSION['admin_user'] ?? 'owner');
                    $err = 'Verification Denied: Incorrect Farm Owner password.';
                } else {
                    $otp = strval(random_int(100000, 999999));
                    $sms_res = ['sent' => false, 'mode' => 'local_fallback'];
                    if (!empty($row['phone'])) {
                        record_otp_send($row['phone'], get_client_ip(), 'owner_reset');
                        $sms_res = dispatch_sms_otp($row['phone'], $otp, 'Owner Module Reset');
                    }
                    // Email OTP backup
                    $email_sent = false;
                    if (!empty($row['email']) && filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
                        $email_sent = @mail($row['email'], 'Owner Security Reset OTP - Raj Krupa Mango Farm', "Your Owner verification OTP is: {$otp} (valid for 5 minutes).");
                    }

                    $_SESSION['owner_reset_flow'] = [
                        'step' => 2,
                        'module' => $target_mod,
                        'otp_hash' => hash('sha256', $otp),
                        'expires' => time() + 300,
                        'otp_dev' => (empty($sms_res['sent']) && !$email_sent && is_local_dev_env()) ? $otp : null
                    ];
                    $flow = $_SESSION['owner_reset_flow'];
                    $msg = 'Step 1 Passed! Enter the 6-digit Owner Security OTP sent to your registered mobile/email.';
                }
            }
        } elseif ($step_act === 'step2_otp' && $flow && intval($flow['step']) === 2) {
            $submitted_otp = trim((string)($_POST['reset_otp'] ?? ''));
            if (time() > intval($flow['expires'])) {
                unset($_SESSION['owner_reset_flow']);
                $flow = null;
                $err = 'Security OTP expired (5-minute limit). Please start again.';
            } elseif (!hash_equals($flow['otp_hash'], hash('sha256', $submitted_otp))) {
                log_security('Failed Reset OTP Step 2', 'High', 'Invalid Owner reset OTP submitted', $_SESSION['admin_user'] ?? 'owner');
                $err = 'Invalid 6-digit OTP. Please try again.';
            } else {
                $_SESSION['owner_reset_flow']['step'] = 3;
                $_SESSION['owner_reset_flow']['otp_verified'] = true;
                unset($_SESSION['owner_reset_flow']['otp_dev']);
                $flow = $_SESSION['owner_reset_flow'];
                $msg = 'OTP Verified! Review and provide your Final Confirmation below.';
            }
        } elseif ($step_act === 'step3_execute' && $flow && intval($flow['step']) === 3 && !empty($flow['otp_verified'])) {
            $confirm_check = !empty($_POST['confirm_final']);
            $act = $flow['module'] ?? '';
            if (!$confirm_check) {
                $err = 'You must check the Final Confirmation box to execute the reset.';
            } else {
                if ($act === 'reset_orders') {
                    if (!$conn->begin_transaction()) {
                        $err = 'Could not begin the order reset.';
                    } else {
                        try {
                            foreach (['order_staff_assignments', 'payments', 'order_tracking_logs', 'orders'] as $table) {
                                if (!$conn->query("DELETE FROM `{$table}`")) {
                                    throw new RuntimeException('Could not clear table ' . $table . '.');
                                }
                            }
                            if (!$conn->commit()) throw new RuntimeException('Could not commit order reset.');
                            $msg = 'Orders, Payments, Tracking Logs & Staff Assignments completely reset. Inventory movement history is retained.';
                        } catch (Throwable $ex) {
                            $conn->rollback();
                            error_log('Owner order reset failed: ' . $ex->getMessage());
                            $err = $ex->getMessage();
                        }
                    }
                } elseif ($act === 'reset_stock_logs') {
                    if (!$conn->begin_transaction()) {
                        $err = 'Could not begin the inventory reset.';
                    } else {
                        try {
                            $product_ids = [];
                            $products_result = $conn->query("SELECT `id` FROM `products` WHERE `is_deleted` = 0 ORDER BY `id`");
                            if (!$products_result) throw new RuntimeException('Could not load products for inventory reset.');
                            while ($product_row = $products_result->fetch_assoc()) $product_ids[] = intval($product_row['id']);
                            $products_result->free();

                            foreach ($product_ids as $product_id) {
                                if (!change_product_stock_in_transaction($conn, $product_id, 150, $_SESSION['admin_user'] ?? 'owner', 'Owner inventory reset to 150 boxes')) {
                                    throw new RuntimeException('Could not reconcile product #' . $product_id . ' inventory batches.');
                                }
                                $reset_sales = $conn->prepare("UPDATE `products` SET `sold_count` = 0 WHERE `id` = ?");
                                if (!$reset_sales) throw new RuntimeException('Could not prepare sold-count reset.');
                                $reset_sales->bind_param('i', $product_id);
                                if (!$reset_sales->execute()) {
                                    $reset_sales->close();
                                    throw new RuntimeException('Could not reset sold count for product #' . $product_id . '.');
                                }
                                $reset_sales->close();
                            }
                            if (!$conn->query("DELETE FROM `stock_logs`")) throw new RuntimeException('Could not clear stock logs.');
                            if (!$conn->commit()) throw new RuntimeException('Could not commit inventory reset.');
                            $msg = 'Inventory restored to 150 boxes per item and Stock Logs cleared.';
                        } catch (Throwable $ex) {
                            $conn->rollback();
                            error_log('Owner inventory reset failed: ' . $ex->getMessage());
                            $err = $ex->getMessage();
                        }
                    }
                } elseif ($act === 'reset_logs') {
                    mysqli_query($conn, "TRUNCATE TABLE `activity_logs`");
                    mysqli_query($conn, "TRUNCATE TABLE `security_logs`");
                    mysqli_query($conn, "TRUNCATE TABLE `login_history`");
                    mysqli_query($conn, "TRUNCATE TABLE `login_attempts`");
                    $msg = 'All Audit, Security & Login Logs wiped cleanly.';
                } elseif ($act === 'reset_cache') {
                    if (function_exists('opcache_reset')) @opcache_reset();
                    $msg = 'PHP OPcache & application cache flushed.';
                }
                if ($msg !== '') {
                    log_activity('Owner 3-Step Module Reset', "Executed {$act} after Password + OTP + Confirmation");
                    unset($_SESSION['owner_reset_flow']);
                    $flow = null;
                }
            }
        }
    }
}

render_admin_header('Owner Module Reset Center', 'maintenance');
?>

<div class="max-w-3xl space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-6 border border-red-500/40 space-y-2">
        <span class="px-3 py-1 rounded-full bg-red-500/20 text-red-300 text-[10px] font-black uppercase">Farm Owner Exclusive &bull; 3-Step Verification</span>
        <h2 class="text-xl font-black text-white">Enterprise System Reset Flow</h2>
        <p class="text-xs text-stone-400">Owner Password &rarr; SMS / Email OTP &rarr; Final Confirmation &rarr; Reset Execution.</p>
    </div>

    <div class="glass-card rounded-3xl p-6 sm:p-8 space-y-5 text-xs">
        <?php if (!$flow): ?>
            <!-- STEP 1: Select Module & Verify Owner Password -->
            <form method="POST" action="maintenance.php?as_role=owner" class="space-y-4">
                <?= csrf_field(); ?>
                <input type="hidden" name="step_action" value="step1_password">
                <div>
                    <label class="block font-bold text-stone-300 uppercase mb-1.5">1. Select Target Module</label>
                    <select name="module_key" required class="rkm-input w-full px-4 py-3 text-sm">
                        <?php foreach ($modules as $mk => $mv): ?>
                            <option value="<?= e($mk); ?>"><?= e($mv[0] . ' — ' . $mv[1]); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-stone-300 uppercase mb-1.5">2. Enter Farm Owner Password *</label>
                    <input type="password" name="owner_password" required placeholder="Confirm Farm Owner password" class="rkm-input w-full px-4 py-3 text-sm">
                </div>
                <button type="submit" class="gold-btn px-6 py-3 text-xs uppercase">Step 1: Verify Password &amp; Send OTP</button>
            </form>

        <?php elseif (intval($flow['step']) === 2): ?>
            <!-- STEP 2: Verify Owner Security OTP -->
            <div class="space-y-4">
                <div class="p-4 rounded-2xl bg-onyx-900 border border-gold-500/35">
                    Target Module: <strong class="text-gold-400"><?= e($modules[$flow['module']][0] ?? $flow['module']); ?></strong>
                </div>
                <?php if (!empty($flow['otp_dev'])): ?>
                    <div class="p-3 rounded-xl bg-onyx-900 border border-emerald-500/40 text-emerald-300 font-mono text-sm">Local Dev Owner OTP: <strong><?= e($flow['otp_dev']); ?></strong></div>
                <?php endif; ?>
                <form method="POST" action="maintenance.php?as_role=owner" class="space-y-4">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="step_action" value="step2_otp">
                    <input type="text" name="reset_otp" maxlength="6" required placeholder="Enter 6-Digit Security OTP" class="rkm-input w-full px-4 py-3 text-center text-xl font-mono tracking-widest">
                    <button type="submit" class="gold-btn px-6 py-3 text-xs uppercase">Step 2: Verify OTP</button>
                </form>
                <form method="POST" action="maintenance.php?as_role=owner"><?= csrf_field(); ?><input type="hidden" name="step_action" value="cancel_reset"><button type="submit" class="text-stone-400 hover:text-white underline">Cancel Reset</button></form>
            </div>

        <?php else: ?>
            <!-- STEP 3: Explicit Final Confirmation & Execute -->
            <div class="space-y-4">
                <div class="p-4 rounded-2xl bg-red-950/60 border border-red-500/40 text-red-200 space-y-1">
                    <div class="font-black text-sm">Final Confirmation Required</div>
                    <p>Action: <strong><?= e($modules[$flow['module']][0] ?? $flow['module']); ?></strong> — <?= e($modules[$flow['module']][1] ?? ''); ?></p>
                </div>
                <form method="POST" action="maintenance.php?as_role=owner" class="space-y-4">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="step_action" value="step3_execute">
                    <label class="flex items-center gap-2.5 p-3 rounded-xl bg-onyx-900 border border-stone-700 cursor-pointer">
                        <input type="checkbox" name="confirm_final" value="1" required>
                        <span class="font-bold text-white">I understand this operation cannot be undone and confirm executing the reset now.</span>
                    </label>
                    <button type="submit" class="px-6 py-3 rounded-xl bg-red-700 hover:bg-red-600 text-white font-black uppercase">Confirm &amp; Execute Reset</button>
                </form>
                <form method="POST" action="maintenance.php?as_role=owner"><?= csrf_field(); ?><input type="hidden" name="step_action" value="cancel_reset"><button type="submit" class="text-stone-400 hover:text-white underline">Cancel</button></form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php render_admin_footer(); ?>
