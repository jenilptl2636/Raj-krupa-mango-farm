<?php
/**
 * Role-gated customer profile, order, support, and security detail view.
 */
require_once __DIR__ . '/auth.php';
require_admin();

$conn = get_db_connection();
$customer_id = max(0, intval($_GET['id'] ?? $_POST['customer_id'] ?? 0));
$tab = (string)($_GET['tab'] ?? 'overview');
$allowed_tabs = ['overview', 'orders', 'payments', 'invoices', 'support', 'login', 'activity', 'security'];
if (!in_array($tab, $allowed_tabs, true)) $tab = 'overview';
$restricted_tabs = ['payments', 'login', 'activity', 'security'];
if (in_array($tab, $restricted_tabs, true) && !is_super_admin()) render_access_denied('Super Admin or Farm Owner');

$notice = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'change_status') {
            $new_status = ($_POST['status'] ?? '') === 'blocked' ? 'blocked' : 'active';
            $old_status_stmt = $conn->prepare("SELECT `status` FROM `customers` WHERE `id` = ? LIMIT 1");
            $old_status_stmt->bind_param('i', $customer_id);
            $old_status_stmt->execute();
            $old_status = $old_status_stmt->get_result()->fetch_assoc();
            $old_status_stmt->close();
            if ($old_status) {
                $update = $conn->prepare("UPDATE `customers` SET `status` = ? WHERE `id` = ?");
                $update->bind_param('si', $new_status, $customer_id);
                if ($update->execute()) {
                    if ($new_status === 'blocked') {
                        deactivate_customer_device_sessions($customer_id);
                    }
                    log_customer_activity('account_status_changed', 'Administrator changed customer account status.', $customer_id, ['status' => $old_status['status']], ['status' => $new_status], 'admin');
                    $notice = 'Customer status updated.';
                } else {
                    $error = 'Could not update customer status.';
                }
                $update->close();
            } else {
                $error = 'Customer record was not found.';
            }
        } elseif (in_array($action, ['force_reset', 'force_logout_all', 'revoke_device', 'block_device', 'unblock_device', 'trust_device', 'untrust_device'], true)) {
            if (!is_super_admin()) {
                render_access_denied('Super Admin or Farm Owner');
            }
            if ($action === 'force_reset') {
                $update = $conn->prepare("UPDATE `customers` SET `force_password_reset` = 1 WHERE `id` = ?");
                $update->bind_param('i', $customer_id);
                if ($update->execute()) {
                    deactivate_customer_device_sessions($customer_id);
                    log_customer_activity('force_password_reset', 'Administrator required an OTP-based password reset and revoked active sessions.', $customer_id, null, ['required' => true], 'admin');
                    log_customer_password_event($customer_id, 'force_reset_requested', 'admin');
                    $notice = 'Password reset is required. Existing customer sessions were revoked; the customer must use the registered phone OTP flow.';
                } else {
                    $error = 'Could not require a password reset.';
                }
                $update->close();
            } elseif ($action === 'force_logout_all') {
                $update = $conn->prepare("SELECT COUNT(*) AS active_count FROM `customer_devices` WHERE `customer_id` = ? AND `is_active` = 1");
                $update->bind_param('i', $customer_id);
                if ($update->execute()) {
                    $active_count = intval($update->get_result()->fetch_assoc()['active_count'] ?? 0);
                    deactivate_customer_device_sessions($customer_id);
                    log_customer_activity('force_logout_all', 'Administrator revoked all active customer devices.', $customer_id, null, ['revoked' => $active_count], 'admin');
                    $notice = 'All active customer devices were signed out.';
                } else {
                    $error = 'Could not revoke customer sessions.';
                }
                $update->close();
            } else {
                $device_id = intval($_POST['device_id'] ?? 0);
                $device_row = $conn->prepare("SELECT `is_active`,`is_blocked`,`is_trusted` FROM `customer_devices` WHERE `id` = ? AND `customer_id` = ? LIMIT 1");
                $device_row->bind_param('ii', $device_id, $customer_id);
                $device_row->execute();
                $old_device = $device_row->get_result()->fetch_assoc();
                $device_row->close();
                if (!$old_device) {
                    $error = 'Device record was not found for this customer.';
                } else {
                    if (in_array($action, ['revoke_device', 'block_device'], true)) {
                        deactivate_customer_device_sessions($customer_id, $device_id);
                    }
                    $active = in_array($action, ['trust_device', 'untrust_device', 'unblock_device'], true) ? intval($old_device['is_active']) : 0;
                    $blocked = $action === 'block_device' ? 1 : ($action === 'unblock_device' ? 0 : intval($old_device['is_blocked']));
                    $trusted = $action === 'trust_device' ? 1 : ($action === 'untrust_device' ? 0 : intval($old_device['is_trusted']));
                    $device_update = $conn->prepare("UPDATE `customer_devices` SET `is_active` = ?, `is_blocked` = ?, `is_trusted` = ?, `logged_out_at` = IF(? = 0, NOW(), `logged_out_at`) WHERE `id` = ? AND `customer_id` = ?");
                    $device_update->bind_param('iiiiii', $active, $blocked, $trusted, $active, $device_id, $customer_id);
                    if ($device_update->execute()) {
                        log_customer_activity('device_' . $action, 'Administrator updated customer device security.', $customer_id, $old_device, ['is_active' => $active, 'is_blocked' => $blocked, 'is_trusted' => $trusted], 'admin');
                        $notice = 'Device security settings updated.';
                    } else {
                        $error = 'Could not update device security settings.';
                    }
                    $device_update->close();
                }
            }
        }
    }
}

$customer = null;
$orders = [];
$payments = [];
$activity_rows = [];
$login_rows = [];
$devices = [];
$password_history = [];
$otp_history = [];
$support_rows = [];
$wishlist_rows = [];
$review_rows = [];
if ($conn && $customer_id > 0) {
    $customer_stmt = $conn->prepare("SELECT c.*,(SELECT COUNT(*) FROM `orders` o WHERE o.`customer_phone` COLLATE utf8mb4_unicode_ci = c.`phone` AND o.`is_deleted` = 0) AS order_count,(SELECT COALESCE(SUM(o.`total_amount`),0) FROM `orders` o WHERE o.`customer_phone` COLLATE utf8mb4_unicode_ci = c.`phone` AND o.`is_deleted` = 0) AS total_purchase,(SELECT COALESCE(AVG(o.`total_amount`),0) FROM `orders` o WHERE o.`customer_phone` COLLATE utf8mb4_unicode_ci = c.`phone` AND o.`is_deleted` = 0) AS average_order_value,(SELECT MAX(o.`created_at`) FROM `orders` o WHERE o.`customer_phone` COLLATE utf8mb4_unicode_ci = c.`phone` AND o.`is_deleted` = 0) AS last_order_at FROM `customers` c WHERE c.`id` = ? LIMIT 1");
    $customer_stmt->bind_param('i', $customer_id);
    $customer_stmt->execute();
    $customer = $customer_stmt->get_result()->fetch_assoc();
    $customer_stmt->close();
    if ($customer) {
        $order_stmt = $conn->prepare("SELECT * FROM `orders` WHERE `customer_phone` = ? AND `is_deleted` = 0 ORDER BY `id` DESC LIMIT 100");
        $order_stmt->bind_param('s', $customer['phone']);
        $order_stmt->execute();
        $result = $order_stmt->get_result();
        while ($row = $result->fetch_assoc()) $orders[] = $row;
        $order_stmt->close();

        if (is_super_admin()) {
            $payment_stmt = $conn->prepare("SELECT p.*,o.`invoice_no`,o.`created_at` AS order_created_at FROM `payments` p INNER JOIN `orders` o ON o.`id` = p.`order_id` WHERE o.`customer_phone` = ? AND o.`is_deleted` = 0 ORDER BY p.`id` DESC LIMIT 100");
            $payment_stmt->bind_param('s', $customer['phone']);
            $payment_stmt->execute();
            $result = $payment_stmt->get_result();
            while ($row = $result->fetch_assoc()) $payments[] = $row;
            $payment_stmt->close();

            $login_stmt = $conn->prepare("SELECT * FROM `customer_login_history` WHERE `customer_id` = ? ORDER BY `id` DESC LIMIT 100");
            $login_stmt->bind_param('i', $customer_id);
            $login_stmt->execute();
            $result = $login_stmt->get_result();
            while ($row = $result->fetch_assoc()) $login_rows[] = $row;
            $login_stmt->close();

            $activity_stmt = $conn->prepare("SELECT * FROM `customer_activity_logs` WHERE `customer_id` = ? ORDER BY `id` DESC LIMIT 100");
            $activity_stmt->bind_param('i', $customer_id);
            $activity_stmt->execute();
            $result = $activity_stmt->get_result();
            while ($row = $result->fetch_assoc()) $activity_rows[] = $row;
            $activity_stmt->close();

            $device_stmt = $conn->prepare("SELECT * FROM `customer_devices` WHERE `customer_id` = ? ORDER BY `last_seen_at` DESC LIMIT 100");
            $device_stmt->bind_param('i', $customer_id);
            $device_stmt->execute();
            $result = $device_stmt->get_result();
            while ($row = $result->fetch_assoc()) $devices[] = $row;
            $device_stmt->close();

            foreach (['customer_password_history' => 'password_history', 'customer_otp_history' => 'otp_history'] as $table => $target) {
                $history_stmt = $conn->prepare("SELECT * FROM `{$table}` WHERE `customer_id` = ? ORDER BY `id` DESC LIMIT 100");
                $history_stmt->bind_param('i', $customer_id);
                $history_stmt->execute();
                $result = $history_stmt->get_result();
                while ($row = $result->fetch_assoc()) ${$target}[] = $row;
                $history_stmt->close();
            }
        }

        $support_stmt = $conn->prepare("SELECT `id`,`subject`,`message`,`status`,`created_at` FROM `contact_messages` WHERE `customer_id` = ? ORDER BY `id` DESC LIMIT 50");
        $support_stmt->bind_param('i', $customer_id);
        $support_stmt->execute();
        $result = $support_stmt->get_result();
        while ($row = $result->fetch_assoc()) $support_rows[] = $row;
        $support_stmt->close();

        $wishlist_stmt = $conn->prepare("SELECT p.`name_en`,w.`created_at` FROM `customer_wishlist` w LEFT JOIN `products` p ON p.`id` = w.`product_id` WHERE w.`customer_id` = ? ORDER BY w.`id` DESC LIMIT 50");
        $wishlist_stmt->bind_param('i', $customer_id);
        $wishlist_stmt->execute();
        $result = $wishlist_stmt->get_result();
        while ($row = $result->fetch_assoc()) $wishlist_rows[] = $row;
        $wishlist_stmt->close();

        $review_stmt = $conn->prepare("SELECT p.`name_en`,r.`rating`,r.`status`,r.`created_at` FROM `product_reviews` r LEFT JOIN `products` p ON p.`id` = r.`product_id` WHERE r.`customer_id` = ? ORDER BY r.`id` DESC LIMIT 50");
        $review_stmt->bind_param('i', $customer_id);
        $review_stmt->execute();
        $result = $review_stmt->get_result();
        while ($row = $result->fetch_assoc()) $review_rows[] = $row;
        $review_stmt->close();
    }
}

if (!$customer) {
    http_response_code(404);
    render_admin_header('Customer Not Found', 'customers');
    echo '<div class="glass-card rounded-2xl p-6 text-sm text-red-300">Customer record was not found.</div>';
    render_admin_footer();
    exit();
}

$role_param = '?as_role=' . urlencode((string)($_SESSION['admin_role'] ?? 'admin'));
render_admin_header('Customer Details', 'customer_details');
?>
<div class="space-y-5">
    <?php if ($notice !== ''): ?><div class="rounded-xl border border-emerald-600/40 bg-emerald-950/60 p-3 text-xs text-emerald-200"><?= e($notice); ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="rounded-xl border border-red-600/40 bg-red-950/60 p-3 text-xs text-red-200"><?= e($error); ?></div><?php endif; ?>
    <div class="glass-card rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <?php if (!empty($customer['profile_photo'])): ?><img src="<?= e(resolve_media_url($customer['profile_photo'], 'customer')); ?>" alt="Profile photo" class="w-16 h-16 rounded-full object-cover border border-gold-500/40"><?php else: ?><div class="w-16 h-16 rounded-full bg-onyx-850 border border-gold-500/40 flex items-center justify-center text-2xl font-black text-gold-400"><?= e(strtoupper(substr($customer['name'], 0, 1))); ?></div><?php endif; ?>
            <div><h2 class="text-xl font-black text-white"><?= e($customer['name']); ?></h2><div class="text-xs text-stone-400">Customer #<?= intval($customer['id']); ?> &bull; <span class="font-mono"><?= e($customer['phone']); ?></span> &bull; <?= e($customer['email'] ?: 'No email'); ?></div><div class="mt-1 text-[11px] text-stone-500"><?= e($customer['city']); ?> <?= e($customer['state']); ?> <?= e($customer['pincode']); ?></div></div>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST"><?= csrf_field(); ?><input type="hidden" name="customer_id" value="<?= $customer_id; ?>"><input type="hidden" name="action" value="change_status"><input type="hidden" name="status" value="<?= $customer['status'] === 'active' ? 'blocked' : 'active'; ?>"><button class="px-3 py-2 rounded-xl <?= $customer['status'] === 'active' ? 'bg-red-900/70 text-red-200' : 'bg-emerald-800/70 text-emerald-200'; ?>" type="submit"><?= $customer['status'] === 'active' ? 'Block account' : 'Unblock account'; ?></button></form>
            <?php if (is_super_admin()): ?>
                <form method="POST" onsubmit="return confirm('Sign out all active customer devices?');"><?= csrf_field(); ?><input type="hidden" name="customer_id" value="<?= $customer_id; ?>"><input type="hidden" name="action" value="force_logout_all"><button class="px-3 py-2 rounded-xl bg-onyx-850 text-stone-200" type="submit">Force logout all</button></form>
                <form method="POST" onsubmit="return confirm('Require this customer to reset their password using registered-phone OTP?');"><?= csrf_field(); ?><input type="hidden" name="customer_id" value="<?= $customer_id; ?>"><input type="hidden" name="action" value="force_reset"><button class="px-3 py-2 rounded-xl bg-amber-900/70 text-amber-200" type="submit">Require password reset</button></form>
            <?php endif; ?>
        </div>
    </div>
    <div class="flex flex-wrap gap-2 text-xs">
        <?php foreach (['overview' => 'Overview','orders' => 'Orders','invoices' => 'Invoices','support' => 'Support'] as $key => $label): ?>
            <a class="rounded-xl px-3 py-2 <?= $tab === $key ? 'bg-gold-500 text-onyx-950 font-bold' : 'bg-onyx-850 text-stone-300'; ?>" href="customer_details.php<?= e($role_param . '&id=' . $customer_id . '&tab=' . $key); ?>"><?= e($label); ?></a>
        <?php endforeach; ?>
        <?php if (is_super_admin()): foreach (['payments' => 'Payments','login' => 'Login History','activity' => 'Activity','security' => 'Security'] as $key => $label): ?>
            <a class="rounded-xl px-3 py-2 <?= $tab === $key ? 'bg-gold-500 text-onyx-950 font-bold' : 'bg-onyx-850 text-stone-300'; ?>" href="customer_details.php<?= e($role_param . '&id=' . $customer_id . '&tab=' . $key); ?>"><?= e($label); ?></a>
        <?php endforeach; endif; ?>
    </div>

    <?php if ($tab === 'overview'): ?>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <?php
            $overview_metrics = ['Orders' => intval($customer['order_count']), 'Reward points' => intval($customer['reward_points'])];
            if (is_super_admin()) {
                $overview_metrics['Total purchase'] = '₹' . number_format(floatval($customer['total_purchase']), 2);
                $overview_metrics['Average order value'] = '₹' . number_format(floatval($customer['average_order_value']), 2);
                $overview_metrics['Wallet balance'] = '₹' . number_format(floatval($customer['wallet_balance']), 2);
            }
            foreach ($overview_metrics as $label => $value): ?>
                <div class="glass-card rounded-2xl p-4"><div class="text-[11px] text-stone-400"><?= e($label); ?></div><div class="text-lg font-black text-white"><?= e((string)$value); ?></div></div>
            <?php endforeach; ?>
        </div>
        <div class="glass-card rounded-2xl p-5 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <?php
            $profile_fields = [
                'Username' => $customer['username'], 'Alternate mobile' => $customer['alternate_phone'], 'WhatsApp' => $customer['whatsapp_number'],
                'Gender' => $customer['gender'], 'Date of birth' => $customer['date_of_birth'], 'Preferred language' => $customer['language'],
                'State' => $customer['state'], 'District' => $customer['district'], 'City' => $customer['city'], 'Village' => $customer['village'],
                'PIN code' => $customer['pincode'], 'Address' => $customer['address'], 'Account type' => $customer['account_type'],
                'Referral code' => $customer['referral_code'], 'Registered' => $customer['created_at'], 'Last login' => $customer['last_login'],
                'Email verified' => !empty($customer['email_verified_at']) ? $customer['email_verified_at'] : 'No',
                'Mobile verified' => intval($customer['is_verified']) === 1 ? ($customer['mobile_verified_at'] ?: 'Yes') : 'No',
                'Password created' => $customer['password_created_at'] ?: 'Not recorded', 'Last password change' => $customer['password_changed_at'] ?: 'Not recorded',
                'Failed login attempts' => $customer['failed_attempts'], 'Locked until' => $customer['lockout_until'] ?: 'Not locked'
            ];
            foreach ($profile_fields as $label => $value): ?>
                <div class="border-b border-stone-800 pb-2"><span class="text-stone-500"><?= e($label); ?></span><div class="mt-1 text-stone-200 break-words"><?= e($value === null || $value === '' ? 'Not provided' : (string)$value); ?></div></div>
            <?php endforeach; ?>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="glass-card rounded-2xl p-5"><h3 class="font-black text-white mb-3">Recent Wishlist</h3><?php foreach ($wishlist_rows as $row): ?><div class="border-b border-stone-800 py-2 text-xs text-stone-300"><?= e($row['name_en'] ?: 'Product'); ?> <span class="text-stone-500"><?= e($row['created_at']); ?></span></div><?php endforeach; ?><?php if (!$wishlist_rows): ?><div class="text-xs text-stone-500">No saved products.</div><?php endif; ?></div>
            <div class="glass-card rounded-2xl p-5"><h3 class="font-black text-white mb-3">Reviews</h3><?php foreach ($review_rows as $row): ?><div class="border-b border-stone-800 py-2 text-xs text-stone-300"><?= e($row['name_en'] ?: 'Product'); ?> &bull; <?= intval($row['rating']); ?>/5 &bull; <?= e($row['status']); ?></div><?php endforeach; ?><?php if (!$review_rows): ?><div class="text-xs text-stone-500">No reviews.</div><?php endif; ?></div>
        </div>
    <?php elseif ($tab === 'orders' || $tab === 'invoices'): ?>
        <div class="glass-card rounded-2xl p-5 overflow-x-auto"><table class="w-full text-xs text-left"><thead><tr class="border-b border-stone-800 text-stone-400"><th class="py-2">Order / tracking</th><th>Invoice</th><th>Date</th><th>Status</th><?php if (is_super_admin()): ?><th>Payment</th><?php endif; ?><th>Amount</th><th></th></tr></thead><tbody>
        <?php foreach ($orders as $order): ?><tr class="border-b border-stone-800/70"><td class="py-3 font-mono text-gold-300"><?= e($order['tracking_id']); ?></td><td><?= e($order['invoice_no'] ?: '-'); ?></td><td><?= e($order['created_at']); ?></td><td><?= e($order['order_status']); ?></td><?php if (is_super_admin()): ?><td><?= e($order['payment_method'] . ' / ' . $order['payment_status']); ?></td><?php endif; ?><td><?= is_super_admin() ? '₹' . e(number_format(floatval($order['total_amount']), 2)) : '—'; ?></td><td><a class="text-gold-300 hover:underline" target="_blank" href="<?= e(app_url('invoice.php?id=' . urlencode($order['tracking_id']))); ?>">Invoice</a> &nbsp;<a class="text-gold-300 hover:underline" href="<?= e(app_url('track.php?id=' . urlencode($order['tracking_id']))); ?>">Track</a></td></tr><?php endforeach; ?>
        <?php if (!$orders): ?><tr><td colspan="7" class="py-6 text-center text-stone-500">No orders found.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php elseif ($tab === 'payments'): ?>
        <div class="glass-card rounded-2xl p-5 overflow-x-auto"><table class="w-full text-xs text-left"><thead><tr class="border-b border-stone-800 text-stone-400"><th class="py-2">Invoice</th><th>Method</th><th>Transaction reference</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
        <?php foreach ($payments as $payment): ?><tr class="border-b border-stone-800/70"><td class="py-3"><?= e($payment['invoice_no'] ?: $payment['tracking_id']); ?></td><td><?= e($payment['payment_method']); ?></td><td><?= e($payment['transaction_ref'] ?: '—'); ?></td><td>₹<?= e(number_format(floatval($payment['amount']), 2)); ?></td><td><?= e($payment['payment_status']); ?></td><td><?= e($payment['created_at']); ?></td></tr><?php endforeach; ?>
        <?php if (!$payments): ?><tr><td colspan="6" class="py-6 text-center text-stone-500">No payment records found.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php elseif ($tab === 'support'): ?>
        <div class="space-y-3"><?php foreach ($support_rows as $ticket): ?><article class="glass-card rounded-2xl p-4 text-xs"><div class="flex justify-between gap-4"><strong class="text-white"><?= e($ticket['subject']); ?></strong><span class="text-gold-300"><?= e($ticket['status']); ?></span></div><p class="mt-2 text-stone-300 whitespace-pre-wrap"><?= e($ticket['message']); ?></p><div class="mt-2 text-stone-500"><?= e($ticket['created_at']); ?> &bull; Ticket #<?= intval($ticket['id']); ?></div></article><?php endforeach; ?><?php if (!$support_rows): ?><div class="glass-card rounded-2xl p-5 text-xs text-stone-500">No customer support inquiries found.</div><?php endif; ?></div>
    <?php elseif ($tab === 'login'): ?>
        <div class="glass-card rounded-2xl p-5 overflow-x-auto"><table class="w-full text-xs text-left"><thead><tr class="border-b border-stone-800 text-stone-400"><th class="py-2">Date</th><th>Status / Method</th><th>IP</th><th>Browser / OS / Device</th><th>Timezone</th><th>Logout / duration</th></tr></thead><tbody><?php foreach ($login_rows as $row): ?><tr class="border-b border-stone-800/70"><td class="py-3"><?= e($row['login_at']); ?></td><td><?= e($row['login_status'] . ' / ' . $row['login_method']); ?></td><td class="font-mono"><?= e($row['ip_address']); ?></td><td><?= e(trim($row['browser'] . ' ' . $row['browser_version'] . ' / ' . $row['operating_system'] . ' / ' . $row['device_name'])); ?></td><td><?= e($row['timezone'] ?: 'Not supplied'); ?></td><td><?= e($row['logout_at'] ?: 'Active / not closed'); ?><?= $row['session_duration_seconds'] !== null ? ' · ' . intval($row['session_duration_seconds']) . 's' : ''; ?></td></tr><?php endforeach; ?><?php if (!$login_rows): ?><tr><td colspan="6" class="py-6 text-center text-stone-500">No customer login history.</td></tr><?php endif; ?></tbody></table></div>
    <?php elseif ($tab === 'activity'): ?>
        <div class="glass-card rounded-2xl p-5 overflow-x-auto"><table class="w-full text-xs text-left"><thead><tr class="border-b border-stone-800 text-stone-400"><th class="py-2">Date</th><th>Activity</th><th>Actor</th><th>Description</th><th>IP</th><th>Old / new values</th></tr></thead><tbody><?php foreach ($activity_rows as $row): ?><tr class="border-b border-stone-800/70"><td class="py-3"><?= e($row['created_at']); ?></td><td><?= e($row['activity_type']); ?></td><td><?= e($row['actor_name'] . ' / ' . $row['actor_role']); ?></td><td><?= e($row['description']); ?></td><td class="font-mono"><?= e($row['ip_address']); ?></td><td><details><summary class="cursor-pointer text-gold-300">View</summary><pre class="whitespace-pre-wrap break-all text-[10px]"><?= e(($row['old_value'] ?: '') . "\n→\n" . ($row['new_value'] ?: '')); ?></pre></details></td></tr><?php endforeach; ?><?php if (!$activity_rows): ?><tr><td colspan="6" class="py-6 text-center text-stone-500">No customer activity recorded.</td></tr><?php endif; ?></tbody></table></div>
    <?php else: ?>
        <div class="space-y-5">
            <div class="glass-card rounded-2xl p-5"><div class="flex flex-wrap items-center justify-between gap-3"><h3 class="font-black text-white">Password and Account Security</h3><span class="<?= !empty($customer['force_password_reset']) ? 'text-amber-300' : 'text-emerald-300'; ?>"><?= !empty($customer['force_password_reset']) ? 'Password reset required' : 'No reset required'; ?></span></div><p class="mt-2 text-xs text-stone-400">Passwords are stored as hashes only. This page never displays a customer's password or creates a plaintext temporary password.</p><div class="mt-3 text-xs text-stone-300">Failed attempts: <?= intval($customer['failed_attempts']); ?> &bull; Locked until: <?= e($customer['lockout_until'] ?: 'Not locked'); ?> &bull; Email verified: <?= !empty($customer['email_verified_at']) ? 'Yes' : 'No'; ?> &bull; Mobile verified: <?= intval($customer['is_verified']) === 1 ? 'Yes' : 'No'; ?></div></div>
            <div class="glass-card rounded-2xl p-5 overflow-x-auto"><h3 class="font-black text-white mb-3">Active and Previous Devices</h3><p class="mb-3 text-[11px] text-stone-500">Untrusted devices are newly observed devices; approximate location is not resolved because no IP-geolocation service is configured.</p><table class="w-full text-xs text-left"><thead><tr class="border-b border-stone-800 text-stone-400"><th class="py-2">Device</th><th>IP / Location</th><th>Last seen</th><th>State</th><th>Actions</th></tr></thead><tbody><?php foreach ($devices as $device): ?><tr class="border-b border-stone-800/70"><td class="py-3"><?= e($device['browser'] . ' ' . $device['browser_version']); ?><div class="text-[10px] text-stone-500"><?= e($device['operating_system'] . ' · ' . $device['device_name']); ?></div></td><td class="font-mono"><?= e($device['ip_address']); ?><div class="text-[10px] text-stone-500"><?= e($device['approx_location'] ?: 'Not resolved'); ?></div></td><td><?= e($device['last_seen_at']); ?></td><td><?= intval($device['is_active']) ? 'Active' : 'Signed out'; ?><?= intval($device['is_blocked']) ? ' · Blocked' : ''; ?><?= intval($device['is_trusted']) ? ' · Trusted' : ' · Untrusted'; ?></td><td><div class="flex flex-wrap gap-1"><?php if (intval($device['is_active'])): foreach (['revoke_device' => 'Force logout','block_device' => 'Block'] as $action => $label): ?><form method="POST"><?= csrf_field(); ?><input type="hidden" name="customer_id" value="<?= $customer_id; ?>"><input type="hidden" name="device_id" value="<?= intval($device['id']); ?>"><input type="hidden" name="action" value="<?= e($action); ?>"><button class="text-gold-300 hover:underline" type="submit"><?= e($label); ?></button></form><?php endforeach; $trust_action = intval($device['is_trusted']) ? 'untrust_device' : 'trust_device'; ?><form method="POST"><?= csrf_field(); ?><input type="hidden" name="customer_id" value="<?= $customer_id; ?>"><input type="hidden" name="device_id" value="<?= intval($device['id']); ?>"><input type="hidden" name="action" value="<?= e($trust_action); ?>"><button class="text-gold-300 hover:underline" type="submit"><?= intval($device['is_trusted']) ? 'Untrust' : 'Trust'; ?></button></form><?php elseif (intval($device['is_blocked'])): ?><form method="POST"><?= csrf_field(); ?><input type="hidden" name="customer_id" value="<?= $customer_id; ?>"><input type="hidden" name="device_id" value="<?= intval($device['id']); ?>"><input type="hidden" name="action" value="unblock_device"><button class="text-emerald-300 hover:underline" type="submit">Unblock device</button></form><?php endif; ?></div></td></tr><?php endforeach; ?><?php if (!$devices): ?><tr><td colspan="5" class="py-6 text-center text-stone-500">No device history.</td></tr><?php endif; ?></tbody></table></div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="glass-card rounded-2xl p-5"><h3 class="font-black text-white mb-3">Password Reset History</h3><?php foreach ($password_history as $row): ?><div class="border-b border-stone-800 py-2 text-xs text-stone-300"><?= e($row['change_type']); ?> &bull; <?= e($row['changed_by'] ?: $row['actor_type']); ?> &bull; <?= e($row['created_at']); ?></div><?php endforeach; ?><?php if (!$password_history): ?><div class="text-xs text-stone-500">No password changes recorded.</div><?php endif; ?></div>
                <div class="glass-card rounded-2xl p-5"><h3 class="font-black text-white mb-3">OTP Verification History</h3><?php foreach ($otp_history as $row): ?><div class="border-b border-stone-800 py-2 text-xs text-stone-300"><?= e($row['action_type']); ?> &bull; <?= e($row['channel']); ?> &bull; <?= e($row['result']); ?> &bull; <?= e($row['phone_masked']); ?> &bull; <?= e($row['created_at']); ?></div><?php endforeach; ?><?php if (!$otp_history): ?><div class="text-xs text-stone-500">No OTP activity recorded.</div><?php endif; ?></div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php render_admin_footer(); ?>
