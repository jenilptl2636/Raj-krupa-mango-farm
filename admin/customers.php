<?php
/**
 * Customer directory and role-limited CSV export.
 */
require_once __DIR__ . '/auth.php';
require_admin();

function bind_customer_directory_params($statement, $types, &$params) {
    if ($types === '') return true;
    $args = [$types];
    foreach ($params as &$value) $args[] = &$value;
    return call_user_func_array([$statement, 'bind_param'], $args);
}

$conn = get_db_connection();
$search = trim((string)($_GET['search'] ?? ''));
$status_filter = in_array($_GET['status'] ?? '', ['active', 'blocked'], true) ? (string)$_GET['status'] : '';
$date_from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['date_from'] ?? '')) ? (string)$_GET['date_from'] : '';
$date_to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['date_to'] ?? '')) ? (string)$_GET['date_to'] : '';
$page = max(1, intval($_GET['page'] ?? 1));
$page_size = 50;
$offset = ($page - 1) * $page_size;
$show_financials = is_super_admin();
$customers = [];
$total_rows = 0;
$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $customer_id = intval($_POST['customer_id'] ?? 0);
        $new_status = ($_POST['status'] ?? '') === 'blocked' ? 'blocked' : 'active';
        $fetch = $conn->prepare("SELECT `status` FROM `customers` WHERE `id` = ? LIMIT 1");
        $fetch->bind_param('i', $customer_id);
        $fetch->execute();
        $old = $fetch->get_result()->fetch_assoc();
        $fetch->close();
        if (!$old) {
            $error = 'Customer record was not found.';
        } else {
            $update = $conn->prepare("UPDATE `customers` SET `status` = ? WHERE `id` = ?");
            $update->bind_param('si', $new_status, $customer_id);
            if ($update->execute()) {
                if ($new_status === 'blocked') {
                    deactivate_customer_device_sessions($customer_id);
                }
                log_customer_activity('account_status_changed', 'Administrator changed customer account status.', $customer_id, ['status' => $old['status']], ['status' => $new_status], 'admin');
                $notice = 'Customer status updated.';
            } else {
                $error = 'Could not update customer status.';
            }
            $update->close();
        }
    }
}

$where = ['1=1'];
$types = '';
$params = [];
if ($search !== '') {
    $where[] = "(c.`name` LIKE ? OR c.`username` LIKE ? OR c.`phone` LIKE ? OR c.`email` LIKE ? OR c.`city` LIKE ? OR c.`state` LIKE ? OR EXISTS (SELECT 1 FROM `orders` ox WHERE ox.`customer_phone` COLLATE utf8mb4_unicode_ci = c.`phone` AND ox.`is_deleted` = 0 AND (ox.`tracking_id` LIKE ? OR ox.`invoice_no` LIKE ?)))";
    $like = '%' . $search . '%';
    for ($i = 0; $i < 8; $i++) {
        $types .= 's';
        $params[] = $like;
    }
}
if ($status_filter !== '') {
    $where[] = 'c.`status` = ?';
    $types .= 's';
    $params[] = $status_filter;
}
if ($date_from !== '') {
    $where[] = 'c.`created_at` >= ?';
    $types .= 's';
    $params[] = $date_from . ' 00:00:00';
}
if ($date_to !== '') {
    $where[] = 'c.`created_at` < DATE_ADD(?, INTERVAL 1 DAY)';
    $types .= 's';
    $params[] = $date_to;
}
$where_sql = implode(' AND ', $where);
$spent_select = $show_financials ? 'COALESCE(SUM(o.`total_amount`),0)' : '0';

if ($conn) {
    $count = $conn->prepare("SELECT COUNT(*) AS total FROM `customers` c WHERE {$where_sql}");
    if ($count) {
        bind_customer_directory_params($count, $types, $params);
        $count->execute();
        $total_rows = intval($count->get_result()->fetch_assoc()['total'] ?? 0);
        $count->close();
    }

    $sql = "SELECT c.`id`,c.`name`,c.`username`,c.`phone`,c.`email`,c.`alternate_phone`,c.`whatsapp_number`,c.`gender`,c.`date_of_birth`,c.`language`,c.`state`,c.`district`,c.`city`,c.`village`,c.`pincode`,c.`address`,c.`profile_photo`,c.`status`,c.`account_type`,c.`is_verified`,c.`email_verified_at`,c.`referral_code`,c.`reward_points`,c.`wallet_balance`,c.`created_at`,c.`last_login`,c.`failed_attempts`,c.`lockout_until`,COUNT(DISTINCT o.`id`) AS orders_count,{$spent_select} AS total_spent,MAX(o.`created_at`) AS last_order_at,EXISTS(SELECT 1 FROM `customer_devices` cd WHERE cd.`customer_id` = c.`id` AND cd.`is_active` = 1 AND cd.`last_seen_at` >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)) AS is_online FROM `customers` c LEFT JOIN `orders` o ON o.`customer_phone` COLLATE utf8mb4_unicode_ci = c.`phone` AND o.`is_deleted` = 0 WHERE {$where_sql} GROUP BY c.`id` ORDER BY c.`created_at` DESC,c.`id` DESC";
    if (isset($_GET['export']) && $_GET['export'] === 'csv') {
        $export = $conn->prepare($sql);
        if ($export) {
            bind_customer_directory_params($export, $types, $params);
            $export->execute();
            $export_rows = $export->get_result();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="raj_krupa_customers_' . date('Ymd_His') . '.csv"');
            header('Cache-Control: no-store, private');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $headers = ['Customer ID','Name','Username','Mobile','Alternate Mobile','WhatsApp','Email','Gender','Date of Birth','Language','State','District','City','Village','PIN','Address','Registered At','Status','Account Type','Mobile Verified','Email Verified','Referral Code','Reward Points','Orders','Last Order','Last Login'];
            if ($show_financials) $headers[] = 'Total Spent INR';
            fputcsv($out, $headers);
            while ($row = $export_rows->fetch_assoc()) {
                $values = [$row['id'],$row['name'],$row['username'],$row['phone'],$row['alternate_phone'],$row['whatsapp_number'],$row['email'],$row['gender'],$row['date_of_birth'],$row['language'],$row['state'],$row['district'],$row['city'],$row['village'],$row['pincode'],$row['address'],$row['created_at'],$row['status'],$row['account_type'],intval($row['is_verified']) === 1 ? 'Yes' : 'No',!empty($row['email_verified_at']) ? 'Yes' : 'No',$row['referral_code'],$row['reward_points'],$row['orders_count'],$row['last_order_at'],$row['last_login']];
                if ($show_financials) $values[] = $row['total_spent'];
                fputcsv($out, $values);
            }
            fclose($out);
            $export->close();
            exit();
        }
    } else {
        $sql .= " LIMIT ? OFFSET ?";
        $list = $conn->prepare($sql);
        if ($list) {
            $list_types = $types . 'ii';
            $list_params = $params;
            $list_params[] = $page_size;
            $list_params[] = $offset;
            bind_customer_directory_params($list, $list_types, $list_params);
            $list->execute();
            $res = $list->get_result();
            while ($row = $res->fetch_assoc()) $customers[] = $row;
            $list->close();
        }
    }
}

$as_param = '?as_role=' . urlencode((string)($_SESSION['admin_role'] ?? 'admin'));
render_admin_header('Customer Directory', 'customers');
?>
<div class="space-y-5">
    <?php if ($notice !== ''): ?><div class="rounded-xl border border-emerald-600/40 bg-emerald-950/60 p-3 text-xs text-emerald-200"><?= e($notice); ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="rounded-xl border border-red-600/40 bg-red-950/60 p-3 text-xs text-red-200"><?= e($error); ?></div><?php endif; ?>
    <div class="glass-card rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="text-stone-400"><?= number_format($total_rows); ?> customer accounts &bull; Customer activity and security data are role-restricted.</div>
        <div class="flex flex-wrap gap-2">
            <form method="GET" action="customers.php" class="flex flex-wrap gap-2">
                <input type="hidden" name="as_role" value="<?= e($_SESSION['admin_role'] ?? 'admin'); ?>">
                <input type="text" name="search" value="<?= e($search); ?>" placeholder="Name, contact, location or order ID" class="rkm-input px-3 py-2 w-64">
                <select name="status" class="rkm-input px-3 py-2"><option value="">All statuses</option><option value="active" <?= $status_filter === 'active' ? 'selected' : ''; ?>>Active</option><option value="blocked" <?= $status_filter === 'blocked' ? 'selected' : ''; ?>>Blocked</option></select>
                <input type="date" name="date_from" value="<?= e($date_from); ?>" class="rkm-input px-2 py-2" aria-label="Registered from">
                <input type="date" name="date_to" value="<?= e($date_to); ?>" class="rkm-input px-2 py-2" aria-label="Registered to">
                <button type="submit" class="gold-btn px-4 py-2">Filter</button>
            </form>
            <a href="customers.php<?= e($as_param . '&export=csv&search=' . urlencode($search) . '&status=' . urlencode($status_filter) . '&date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to)); ?>" class="px-4 py-2 rounded-xl bg-emerald-700 text-white font-bold">Export CSV</a>
        </div>
    </div>
    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead><tr class="border-b border-stone-800 text-stone-400 uppercase">
                <th class="py-2.5 pr-4">Customer</th><th class="py-2.5 pr-4">Contact</th><th class="py-2.5 pr-4">Location</th><th class="py-2.5 pr-4">Registered / Login</th><th class="py-2.5 pr-4">Orders</th>
                <?php if ($show_financials): ?><th class="py-2.5 pr-4">Purchase total</th><?php endif; ?>
                <th class="py-2.5 pr-4">Account</th><th class="py-2.5 text-right">Manage</th>
            </tr></thead>
            <tbody class="divide-y divide-stone-800/70">
            <?php if (!$customers): ?><tr><td colspan="<?= $show_financials ? 8 : 7; ?>" class="py-8 text-center text-stone-500">No customers found.</td></tr>
            <?php else: foreach ($customers as $c): ?>
                <tr>
                    <td class="py-3 pr-4"><a class="font-bold text-white hover:text-gold-300" href="customer_details.php?id=<?= intval($c['id']); ?>&amp;tab=overview&amp;as_role=<?= e(urlencode((string)($_SESSION['admin_role'] ?? 'admin'))); ?>"><?= e($c['name']); ?></a><div class="text-[10px] text-stone-500">ID <?= intval($c['id']); ?><?= !empty($c['username']) ? ' · ' . e($c['username']) : ''; ?></div></td>
                    <td class="py-3 pr-4"><div class="font-mono text-gold-300"><?= e($c['phone']); ?></div><div class="text-[10px] text-stone-400"><?= e($c['email'] ?: 'No email'); ?></div></td>
                    <td class="py-3 pr-4 text-stone-300"><?= e(implode(', ', array_filter([$c['village'], $c['city'], $c['district'], $c['state'], $c['pincode']])) ?: 'Not provided'); ?></td>
                    <td class="py-3 pr-4 text-stone-300"><?= e($c['created_at']); ?><div class="text-[10px] text-stone-500">Last login: <?= e($c['last_login'] ?: 'Never'); ?></div></td>
                    <td class="py-3 pr-4 font-bold text-white"><?= intval($c['orders_count']); ?><div class="text-[10px] text-stone-500"><?= e($c['last_order_at'] ?: 'No orders'); ?></div></td>
                    <?php if ($show_financials): ?><td class="py-3 pr-4 font-bold text-emerald-300">₹<?= e(number_format(floatval($c['total_spent']), 2)); ?></td><?php endif; ?>
                    <td class="py-3 pr-4"><span class="rounded-full px-2 py-1 text-[10px] font-bold <?= $c['status'] === 'active' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-red-500/15 text-red-300'; ?>"><?= e(ucfirst($c['status'])); ?></span><div class="text-[10px] mt-1 <?= intval($c['is_online']) ? 'text-emerald-300' : 'text-stone-500'; ?>"><?= intval($c['is_online']) ? 'Online recently' : 'Offline'; ?></div><div class="text-[10px] text-stone-500"><?= intval($c['is_verified']) === 1 ? 'Mobile verified' : 'Mobile not verified'; ?></div></td>
                    <td class="py-3 text-right">
                        <a href="customer_details.php?id=<?= intval($c['id']); ?>&amp;tab=overview&amp;as_role=<?= e(urlencode((string)($_SESSION['admin_role'] ?? 'admin'))); ?>" class="text-gold-300 font-bold hover:underline">Details</a>
                        <form method="POST" class="inline ml-2"><?= csrf_field(); ?><input type="hidden" name="customer_id" value="<?= intval($c['id']); ?>"><input type="hidden" name="status" value="<?= $c['status'] === 'active' ? 'blocked' : 'active'; ?>"><button class="text-red-300 hover:underline" type="submit"><?= $c['status'] === 'active' ? 'Block' : 'Unblock'; ?></button></form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        <div class="flex justify-between items-center pt-4 text-xs text-stone-400">
            <span>Page <?= $page; ?> of <?= max(1, (int)ceil($total_rows / $page_size)); ?></span>
            <div class="flex gap-2">
                <?php if ($page > 1): ?><a class="px-3 py-1 rounded bg-onyx-850" href="customers.php<?= e($as_param . '&page=' . ($page - 1) . '&search=' . urlencode($search) . '&status=' . urlencode($status_filter) . '&date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to)); ?>">Previous</a><?php endif; ?>
                <?php if ($page * $page_size < $total_rows): ?><a class="px-3 py-1 rounded bg-onyx-850" href="customers.php<?= e($as_param . '&page=' . ($page + 1) . '&search=' . urlencode($search) . '&status=' . urlencode($status_filter) . '&date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to)); ?>">Next</a><?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php render_admin_footer(); ?>
