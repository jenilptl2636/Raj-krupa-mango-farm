<?php
/**
 * Global customer login, activity, and security audit views.
 */
require_once __DIR__ . '/auth.php';
require_super_admin();

$conn = get_db_connection();
$view = (string)($_GET['view'] ?? 'login');
if (!in_array($view, ['login', 'activity', 'security'], true)) $view = 'login';
$search = trim((string)($_GET['search'] ?? ''));
$rows = [];
$role_param = '?as_role=' . urlencode((string)($_SESSION['admin_role'] ?? 'owner'));

if ($conn) {
    if ($view === 'login') {
        $sql = "SELECT l.`id`,l.`customer_id`,l.`login_identifier`,l.`login_method`,l.`login_status`,l.`ip_address`,l.`browser`,l.`browser_version`,l.`operating_system`,l.`device_type`,l.`device_name`,l.`timezone`,l.`login_at`,l.`logout_at`,l.`session_duration_seconds`,c.`name` AS customer_name,c.`phone` FROM `customer_login_history` l LEFT JOIN `customers` c ON c.`id` = l.`customer_id`";
        $query = $search !== '' ? $sql . " WHERE c.`name` LIKE ? OR c.`phone` LIKE ? OR l.`login_identifier` LIKE ? OR l.`ip_address` LIKE ? ORDER BY l.`id` DESC LIMIT 250" : $sql . " ORDER BY l.`id` DESC LIMIT 250";
    } elseif ($view === 'activity') {
        $sql = "SELECT a.`id`,a.`customer_id`,a.`actor_type`,a.`actor_name`,a.`actor_role`,a.`activity_type`,a.`description`,a.`old_value`,a.`new_value`,a.`ip_address`,a.`created_at`,c.`name` AS customer_name,c.`phone` FROM `customer_activity_logs` a LEFT JOIN `customers` c ON c.`id` = a.`customer_id`";
        $query = $search !== '' ? $sql . " WHERE c.`name` LIKE ? OR c.`phone` LIKE ? OR a.`activity_type` LIKE ? OR a.`description` LIKE ? OR a.`actor_name` LIKE ? ORDER BY a.`id` DESC LIMIT 250" : $sql . " ORDER BY a.`id` DESC LIMIT 250";
    } else {
        $query = "SELECT * FROM (
            SELECT l.`id`,l.`customer_id`,c.`name` AS customer_name,c.`phone`,l.`login_status` AS event_result,l.`login_method` AS event_channel,'login' AS event_type,l.`ip_address`,l.`login_at` AS event_at,l.`login_identifier` AS details FROM `customer_login_history` l LEFT JOIN `customers` c ON c.`id` = l.`customer_id` WHERE l.`login_status` IN ('failed','blocked')
            UNION ALL
            SELECT o.`id`,o.`customer_id`,c.`name` AS customer_name,c.`phone`,o.`result` AS event_result,o.`channel` AS event_channel,CONCAT('otp:',o.`action_type`) AS event_type,o.`ip_address`,o.`created_at` AS event_at,o.`phone_masked` AS details FROM `customer_otp_history` o LEFT JOIN `customers` c ON c.`id` = o.`customer_id` WHERE o.`result` IN ('rate_limited','delivery_failed','verification_failed')
            UNION ALL
            SELECT p.`id`,p.`customer_id`,c.`name` AS customer_name,c.`phone`,p.`change_type` AS event_result,p.`actor_type` AS event_channel,'password' AS event_type,p.`ip_address`,p.`created_at` AS event_at,p.`changed_by` AS details FROM `customer_password_history` p LEFT JOIN `customers` c ON c.`id` = p.`customer_id`
        ) security_events";
        $query .= $search !== '' ? " WHERE customer_name LIKE ? OR phone LIKE ? OR event_type LIKE ? OR details LIKE ? OR ip_address LIKE ? ORDER BY event_at DESC LIMIT 250" : " ORDER BY event_at DESC LIMIT 250";
    }

    $stmt = $conn->prepare($query);
    if ($stmt) {
        if ($search !== '') {
            $like = '%' . $search . '%';
            $parameter_count = $view === 'activity' ? 5 : ($view === 'security' ? 5 : 4);
            $types = str_repeat('s', $parameter_count);
            $parameters = array_fill(0, $parameter_count, $like);
            $args = [$types];
            foreach ($parameters as &$value) $args[] = &$value;
            call_user_func_array([$stmt, 'bind_param'], $args);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        $stmt->close();
    }
}

$titles = ['login' => 'Customer Login History', 'activity' => 'Customer Activity', 'security' => 'Customer Security Events'];
$active_key = 'customer_' . $view;
render_admin_header($titles[$view], $active_key);
?>
<div class="space-y-5">
    <div class="glass-card rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex flex-wrap gap-2">
            <?php foreach (['login' => 'Login History','activity' => 'Activity','security' => 'Security Events'] as $key => $label): ?>
                <a class="rounded-xl px-3 py-2 <?= $view === $key ? 'bg-gold-500 text-onyx-950 font-bold' : 'bg-onyx-850 text-stone-300'; ?>" href="customer_logs.php<?= e($role_param . '&view=' . $key); ?>"><?= e($label); ?></a>
            <?php endforeach; ?>
        </div>
        <form method="GET" class="flex gap-2">
            <input type="hidden" name="as_role" value="<?= e($_SESSION['admin_role'] ?? 'owner'); ?>"><input type="hidden" name="view" value="<?= e($view); ?>">
            <input name="search" value="<?= e($search); ?>" placeholder="Customer, event, IP or actor" class="rkm-input px-3 py-2 w-64">
            <button class="gold-btn px-4 py-2" type="submit">Search</button>
        </form>
    </div>
    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <?php if ($view === 'login'): ?>
            <table class="w-full text-xs text-left"><thead><tr class="border-b border-stone-800 text-stone-400"><th class="py-2">Customer</th><th>Status / Method</th><th>IP</th><th>Browser / OS / Device</th><th>Login</th><th>Logout / Duration</th></tr></thead><tbody>
            <?php foreach ($rows as $row): ?><tr class="border-b border-stone-800/70"><td class="py-3"><a class="text-gold-300 hover:underline" href="customer_details.php<?= e($role_param . '&id=' . intval($row['customer_id']) . '&tab=overview'); ?>"><?= e($row['customer_name'] ?: 'Unknown account'); ?></a><div class="text-[10px] text-stone-500"><?= e($row['phone'] ?: $row['login_identifier']); ?></div></td><td><?= e($row['login_status']); ?> / <?= e($row['login_method']); ?></td><td class="font-mono"><?= e($row['ip_address']); ?></td><td><?= e(trim($row['browser'] . ' ' . $row['browser_version'] . ' / ' . $row['operating_system'] . ' / ' . $row['device_name'])); ?></td><td><?= e($row['login_at']); ?><div class="text-[10px] text-stone-500"><?= e($row['timezone'] ?: 'Timezone unavailable'); ?></div></td><td><?= e($row['logout_at'] ?: 'Unclosed'); ?><?= $row['session_duration_seconds'] !== null ? ' · ' . intval($row['session_duration_seconds']) . 's' : ''; ?></td></tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6" class="py-8 text-center text-stone-500">No customer login records found.</td></tr><?php endif; ?></tbody></table>
        <?php elseif ($view === 'activity'): ?>
            <table class="w-full text-xs text-left"><thead><tr class="border-b border-stone-800 text-stone-400"><th class="py-2">Customer</th><th>Activity</th><th>Actor</th><th>Description</th><th>IP</th><th>Date</th></tr></thead><tbody>
            <?php foreach ($rows as $row): ?><tr class="border-b border-stone-800/70"><td class="py-3"><a class="text-gold-300 hover:underline" href="customer_details.php<?= e($role_param . '&id=' . intval($row['customer_id']) . '&tab=overview'); ?>"><?= e($row['customer_name'] ?: 'Unknown account'); ?></a><div class="text-[10px] text-stone-500"><?= e($row['phone'] ?: ''); ?></div></td><td><?= e($row['activity_type']); ?></td><td><?= e($row['actor_name'] . ' / ' . $row['actor_role']); ?></td><td><?= e($row['description']); ?><details class="mt-1"><summary class="cursor-pointer text-gold-300">Audit values</summary><pre class="whitespace-pre-wrap break-all text-[10px]"><?= e(($row['old_value'] ?: '') . "\n→\n" . ($row['new_value'] ?: '')); ?></pre></details></td><td class="font-mono"><?= e($row['ip_address']); ?></td><td><?= e($row['created_at']); ?></td></tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6" class="py-8 text-center text-stone-500">No customer activity records found.</td></tr><?php endif; ?></tbody></table>
        <?php else: ?>
            <table class="w-full text-xs text-left"><thead><tr class="border-b border-stone-800 text-stone-400"><th class="py-2">Customer</th><th>Event</th><th>Result</th><th>Channel</th><th>Details</th><th>IP</th><th>Date</th></tr></thead><tbody>
            <?php foreach ($rows as $row): ?><tr class="border-b border-stone-800/70"><td class="py-3"><a class="text-gold-300 hover:underline" href="customer_details.php<?= e($role_param . '&id=' . intval($row['customer_id']) . '&tab=security'); ?>"><?= e($row['customer_name'] ?: 'Unknown account'); ?></a><div class="text-[10px] text-stone-500"><?= e($row['phone'] ?: ''); ?></div></td><td><?= e($row['event_type']); ?></td><td><?= e($row['event_result']); ?></td><td><?= e($row['event_channel']); ?></td><td><?= e($row['details']); ?></td><td class="font-mono"><?= e($row['ip_address']); ?></td><td><?= e($row['event_at']); ?></td></tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="py-8 text-center text-stone-500">No customer security events found.</td></tr><?php endif; ?></tbody></table>
        <?php endif; ?>
    </div>
</div>
<?php render_admin_footer(); ?>
