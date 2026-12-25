<?php
/**
 * admin/reports.php
 * Tables used: `orders`, `products`, `customers` (Owner only)
 * Enterprise Daily, Weekly, Monthly, Yearly, Product, Stock & Owner-Only Customer Reports + CSV Export.
 */
require_once __DIR__ . '/auth.php';
require_super_admin();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'super_admin');
$tab = trim((string)($_GET['tab'] ?? 'daily'));
$allowed_tabs = ['daily', 'weekly', 'monthly', 'yearly', 'products', 'stock'];
if (is_owner()) $allowed_tabs[] = 'customers';
if (!in_array($tab, $allowed_tabs, true)) $tab = 'daily';

$summary = ['orders' => 0, 'revenue' => 0, 'avg_order' => 0, 'upi_total' => 0, 'cod_total' => 0];
$daily_rows = [];
$weekly_rows = [];
$monthly_rows = [];
$yearly_rows = [];
$product_rows = [];
$customer_rows = [];

if ($conn) {
    if (is_owner()) {
        $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT
            COUNT(*) AS orders,
            COALESCE(SUM(total_amount),0) AS revenue,
            COALESCE(AVG(total_amount),0) AS avg_order,
            COALESCE(SUM(CASE WHEN payment_method='UPI_QR' THEN total_amount ELSE 0 END),0) AS upi_total,
            COALESCE(SUM(CASE WHEN payment_method='COD' THEN total_amount ELSE 0 END),0) AS cod_total
            FROM `orders` WHERE `is_deleted` = 0 AND `order_status` != 'Cancelled'"));
    } else {
        $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS orders FROM `orders` WHERE `is_deleted` = 0 AND `order_status` != 'Cancelled'"));
    }
    if ($r) $summary = $r;

    $revenue_select = is_owner() ? "COALESCE(SUM(`total_amount`),0)" : "0";
    $dq = mysqli_query($conn, "SELECT DATE(`created_at`) AS period, COUNT(*) AS orders, {$revenue_select} AS revenue FROM `orders` WHERE `is_deleted` = 0 AND `order_status` != 'Cancelled' GROUP BY DATE(`created_at`) ORDER BY period DESC LIMIT 30");
    if ($dq) while ($row = mysqli_fetch_assoc($dq)) $daily_rows[] = $row;

    $wq = mysqli_query($conn, "SELECT YEARWEEK(`created_at`, 1) AS yw, MIN(DATE(`created_at`)) AS week_start, COUNT(*) AS orders, {$revenue_select} AS revenue FROM `orders` WHERE `is_deleted` = 0 AND `order_status` != 'Cancelled' GROUP BY YEARWEEK(`created_at`, 1) ORDER BY yw DESC LIMIT 20");
    if ($wq) while ($row = mysqli_fetch_assoc($wq)) $weekly_rows[] = $row;

    $mq = mysqli_query($conn, "SELECT DATE_FORMAT(`created_at`, '%Y-%m') AS ym, DATE_FORMAT(`created_at`, '%b %Y') AS label, COUNT(*) AS orders, {$revenue_select} AS revenue FROM `orders` WHERE `is_deleted` = 0 AND `order_status` != 'Cancelled' GROUP BY ym ORDER BY ym DESC LIMIT 24");
    if ($mq) while ($row = mysqli_fetch_assoc($mq)) $monthly_rows[] = $row;

    $yq = mysqli_query($conn, "SELECT YEAR(`created_at`) AS yr, COUNT(*) AS orders, {$revenue_select} AS revenue FROM `orders` WHERE `is_deleted` = 0 AND `order_status` != 'Cancelled' GROUP BY YEAR(`created_at`) ORDER BY yr DESC");
    if ($yq) while ($row = mysqli_fetch_assoc($yq)) $yearly_rows[] = $row;

    $estimated_sales_select = is_owner() ? "(`price` * `sold_count`)" : "0";
    $pq = mysqli_query($conn, "SELECT `id`, `name_en`, `category`, `weight`, `price`, `sold_count`, `stock`, {$estimated_sales_select} AS est_sales FROM `products` WHERE `is_deleted` = 0 ORDER BY `sold_count` DESC");
    if ($pq) while ($row = mysqli_fetch_assoc($pq)) $product_rows[] = $row;

    if (is_owner()) {
        $cq = mysqli_query($conn, "SELECT c.`name`, c.`phone`, c.`city`, COUNT(o.`id`) AS order_count, COALESCE(SUM(o.`total_amount`),0) AS total_spent FROM `customers` c LEFT JOIN `orders` o ON o.`customer_phone` COLLATE utf8mb4_unicode_ci = c.`phone` AND o.`is_deleted` = 0 AND o.`order_status` != 'Cancelled' GROUP BY c.`id` ORDER BY total_spent DESC LIMIT 100");
        if ($cq) while ($row = mysqli_fetch_assoc($cq)) $customer_rows[] = $row;
    }
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="raj_krupa_report_' . $tab . '_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: no-store, private');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    if ($tab === 'daily') {
        fputcsv($out, is_owner() ? ['Date', 'Orders', 'Revenue'] : ['Date', 'Orders']);
        foreach ($daily_rows as $d) fputcsv($out, is_owner() ? [$d['period'], $d['orders'], $d['revenue']] : [$d['period'], $d['orders']]);
    } elseif ($tab === 'weekly') {
        fputcsv($out, is_owner() ? ['Week Start', 'YearWeek', 'Orders', 'Revenue'] : ['Week Start', 'YearWeek', 'Orders']);
        foreach ($weekly_rows as $w) fputcsv($out, is_owner() ? [$w['week_start'], $w['yw'], $w['orders'], $w['revenue']] : [$w['week_start'], $w['yw'], $w['orders']]);
    } elseif ($tab === 'monthly') {
        fputcsv($out, is_owner() ? ['Month', 'Orders', 'Revenue'] : ['Month', 'Orders']);
        foreach ($monthly_rows as $m) fputcsv($out, is_owner() ? [$m['label'], $m['orders'], $m['revenue']] : [$m['label'], $m['orders']]);
    } elseif ($tab === 'yearly') {
        fputcsv($out, is_owner() ? ['Year', 'Orders', 'Revenue'] : ['Year', 'Orders']);
        foreach ($yearly_rows as $y) fputcsv($out, is_owner() ? [$y['yr'], $y['orders'], $y['revenue']] : [$y['yr'], $y['orders']]);
    } elseif ($tab === 'products' || $tab === 'stock') {
        fputcsv($out, is_owner()
            ? ['ID', 'Product', 'Category', 'Weight', 'Price', 'Sold Boxes', 'Remaining Stock', 'Est Sales']
            : ['ID', 'Product', 'Category', 'Weight', 'Price', 'Sold Boxes', 'Remaining Stock']);
        foreach ($product_rows as $p) {
            $product_export = [$p['id'], $p['name_en'], $p['category'], $p['weight'], $p['price'], $p['sold_count'], $p['stock']];
            if (is_owner()) $product_export[] = $p['est_sales'];
            fputcsv($out, $product_export);
        }
    } elseif ($tab === 'customers' && is_owner()) {
        fputcsv($out, ['Customer Name', 'Phone', 'City', 'Orders', 'Total Spending']);
        foreach ($customer_rows as $c) fputcsv($out, [$c['name'], $c['phone'], $c['city'], $c['order_count'], $c['total_spent']]);
    }
    fclose($out);
    exit();
}

render_admin_header('Enterprise Sales & Operations Reports', 'reports');
?>

<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">Net Active Orders</div><div class="text-2xl font-black text-white mt-1"><?= intval($summary['orders']); ?></div></div>
        <?php if (is_owner()): ?>
            <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">Total Revenue</div><div class="text-2xl font-black text-emerald-400 mt-1">₹<?= e(number_format(floatval($summary['revenue']), 2)); ?></div></div>
            <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">Avg. Order Value</div><div class="text-2xl font-black text-gold-400 mt-1">₹<?= e(number_format(floatval($summary['avg_order']), 2)); ?></div></div>
            <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">UPI / COD Split</div><div class="text-sm font-bold text-white mt-2">UPI: ₹<?= e(number_format(floatval($summary['upi_total']), 0)); ?> &bull; COD: ₹<?= e(number_format(floatval($summary['cod_total']), 0)); ?></div></div>
        <?php else: ?>
            <div class="glass-card rounded-2xl p-5 sm:col-span-3 flex items-center justify-between">
                <div><div class="text-xs text-stone-400">Financial &amp; Customer Totals</div><div class="text-sm font-bold text-gold-300 mt-1">Restricted to Farm Owner</div></div>
            </div>
        <?php endif; ?>
    </div>

    <div class="glass-card rounded-2xl p-3 flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
        <div class="flex flex-wrap gap-1.5">
            <?php
            $tab_labels = ['daily' => 'Daily Sales', 'weekly' => 'Weekly Sales', 'monthly' => 'Monthly Sales', 'yearly' => 'Yearly Sales', 'products' => 'Product Report', 'stock' => 'Stock Report'];
            if (is_owner()) $tab_labels['customers'] = 'Customer Report';
            foreach ($tab_labels as $tk => $tl):
            ?>
                <a href="reports.php<?= e($as_param . '&tab=' . $tk); ?>"
                   class="px-3.5 py-2 rounded-xl transition <?= $tab === $tk ? 'bg-gold-500 text-onyx-950 font-black' : 'bg-onyx-900 text-stone-300 hover:text-gold-400'; ?>"><?= e($tl); ?></a>
            <?php endforeach; ?>
        </div>
        <a href="reports.php<?= e($as_param . '&tab=' . $tab . '&export=csv'); ?>"
           class="px-3.5 py-2 rounded-xl bg-emerald-600/20 border border-emerald-500/40 text-emerald-300 hover:bg-emerald-600 hover:text-onyx-950 transition">
            <i class="fa-solid fa-file-csv mr-1"></i>Download CSV
        </a>
    </div>

    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <?php if ($tab === 'daily'): ?>
                <thead><tr class="border-b border-stone-800 text-stone-400 uppercase"><th class="py-2 pr-4">Date</th><th class="py-2 pr-4">Orders</th><?php if (is_owner()): ?><th class="py-2 text-right">Sales Revenue</th><?php endif; ?></tr></thead>
                <tbody class="divide-y divide-stone-800/70">
                    <?php foreach ($daily_rows as $d): ?>
                    <tr><td class="py-2.5 pr-4 font-bold text-white"><?= e($d['period']); ?></td><td class="py-2.5 pr-4 text-gold-300"><?= intval($d['orders']); ?></td><?php if (is_owner()): ?><td class="py-2.5 text-right text-emerald-400 font-bold">₹<?= e(number_format(floatval($d['revenue']), 2)); ?></td><?php endif; ?></tr>
                    <?php endforeach; ?>
                </tbody>
            <?php elseif ($tab === 'weekly'): ?>
                <thead><tr class="border-b border-stone-800 text-stone-400 uppercase"><th class="py-2 pr-4">Week Starting</th><th class="py-2 pr-4">Orders</th><?php if (is_owner()): ?><th class="py-2 text-right">Weekly Revenue</th><?php endif; ?></tr></thead>
                <tbody class="divide-y divide-stone-800/70">
                    <?php foreach ($weekly_rows as $w): ?>
                    <tr><td class="py-2.5 pr-4 font-bold text-white"><?= e($w['week_start']); ?></td><td class="py-2.5 pr-4 text-gold-300"><?= intval($w['orders']); ?></td><?php if (is_owner()): ?><td class="py-2.5 text-right text-emerald-400 font-bold">₹<?= e(number_format(floatval($w['revenue']), 2)); ?></td><?php endif; ?></tr>
                    <?php endforeach; ?>
                </tbody>
            <?php elseif ($tab === 'monthly'): ?>
                <thead><tr class="border-b border-stone-800 text-stone-400 uppercase"><th class="py-2 pr-4">Month</th><th class="py-2 pr-4">Orders</th><?php if (is_owner()): ?><th class="py-2 text-right">Monthly Revenue</th><?php endif; ?></tr></thead>
                <tbody class="divide-y divide-stone-800/70">
                    <?php foreach ($monthly_rows as $m): ?>
                    <tr><td class="py-2.5 pr-4 font-bold text-white"><?= e($m['label']); ?></td><td class="py-2.5 pr-4 text-gold-300"><?= intval($m['orders']); ?></td><?php if (is_owner()): ?><td class="py-2.5 text-right text-emerald-400 font-bold">₹<?= e(number_format(floatval($m['revenue']), 2)); ?></td><?php endif; ?></tr>
                    <?php endforeach; ?>
                </tbody>
            <?php elseif ($tab === 'yearly'): ?>
                <thead><tr class="border-b border-stone-800 text-stone-400 uppercase"><th class="py-2 pr-4">Year</th><th class="py-2 pr-4">Orders</th><?php if (is_owner()): ?><th class="py-2 text-right">Annual Revenue</th><?php endif; ?></tr></thead>
                <tbody class="divide-y divide-stone-800/70">
                    <?php foreach ($yearly_rows as $y): ?>
                    <tr><td class="py-2.5 pr-4 font-bold text-white"><?= e($y['yr']); ?></td><td class="py-2.5 pr-4 text-gold-300"><?= intval($y['orders']); ?></td><?php if (is_owner()): ?><td class="py-2.5 text-right text-emerald-400 font-bold">₹<?= e(number_format(floatval($y['revenue']), 2)); ?></td><?php endif; ?></tr>
                    <?php endforeach; ?>
                </tbody>
            <?php elseif ($tab === 'products' || $tab === 'stock'): ?>
                <thead><tr class="border-b border-stone-800 text-stone-400 uppercase"><th class="py-2 pr-4">Product</th><th class="py-2 pr-4">Pack</th><th class="py-2 pr-4">Price</th><th class="py-2 pr-4">Boxes Sold</th><th class="py-2 text-right">Remaining Stock</th></tr></thead>
                <tbody class="divide-y divide-stone-800/70">
                    <?php foreach ($product_rows as $p): ?>
                    <tr><td class="py-2.5 pr-4 font-bold text-white"><?= e($p['name_en']); ?></td><td class="py-2.5 pr-4 text-stone-400"><?= e($p['weight']); ?></td><td class="py-2.5 pr-4 text-gold-400">₹<?= e(number_format(floatval($p['price']), 0)); ?></td><td class="py-2.5 pr-4 text-emerald-400 font-bold"><?= intval($p['sold_count']); ?></td><td class="py-2.5 text-right font-black <?= intval($p['stock']) <= 25 ? 'text-red-400' : 'text-white'; ?>"><?= intval($p['stock']); ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            <?php elseif ($tab === 'customers' && is_owner()): ?>
                <thead><tr class="border-b border-stone-800 text-stone-400 uppercase"><th class="py-2 pr-4">Customer Name</th><th class="py-2 pr-4">Phone</th><th class="py-2 pr-4">City</th><th class="py-2 pr-4">Orders</th><th class="py-2 text-right">Total Spending</th></tr></thead>
                <tbody class="divide-y divide-stone-800/70">
                    <?php foreach ($customer_rows as $c): ?>
                    <tr><td class="py-2.5 pr-4 font-bold text-white"><?= e($c['name']); ?></td><td class="py-2.5 pr-4 font-mono"><?= e($c['phone']); ?></td><td class="py-2.5 pr-4 text-stone-300"><?= e($c['city']); ?></td><td class="py-2.5 pr-4 text-gold-300"><?= intval($c['order_count']); ?></td><td class="py-2.5 text-right text-emerald-400 font-bold">₹<?= e(number_format(floatval($c['total_spent']), 2)); ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php render_admin_footer(); ?>
