<?php
/**
 * admin/index.php
 * Tables used: `orders`, `products`, `payments`, `activity_logs`
 * Main Role-Aware Enterprise Dashboard with Live Stats, Low-Stock Alerts, and Recent Orders.
 */
require_once __DIR__ . '/auth.php';
if (($_SESSION['admin_role'] ?? '') === 'staff') {
    header('Location: ' . app_url('staff/index.php?as_role=staff'));
    exit();
}
$conn = get_db_connection();

$stats = [
    'total_orders' => 0, 'revenue' => 0, 'pending_orders' => 0, 'delivered_orders' => 0,
    'verified_payments' => 0, 'low_stock' => 0, 'total_products' => 0, 'total_stock' => 0, 'total_customers' => 0,
    'new_customers_today' => 0, 'online_customers' => 0, 'failed_logins_today' => 0, 'blocked_customers' => 0
];
$recent_orders = [];
$low_stock_products = [];
$daily_chart = ['labels' => [], 'values' => []];
$monthly_chart = ['labels' => [], 'values' => []];
$yearly_chart = ['labels' => [], 'values' => []];
$product_chart = ['labels' => [], 'sold' => [], 'stock' => []];
$customer_chart = ['labels' => [], 'values' => []];
$max_id = 0;
$amount_sum_sql = is_owner() ? "COALESCE(SUM(total_amount), 0)" : "0";

if ($conn) {
    $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT
        COUNT(*) AS total_orders,
        {$amount_sum_sql} AS revenue,
        SUM(CASE WHEN order_status NOT IN ('Delivered','Cancelled') THEN 1 ELSE 0 END) AS pending_orders,
        SUM(CASE WHEN order_status = 'Delivered' THEN 1 ELSE 0 END) AS delivered_orders,
        MAX(id) AS max_id
        FROM `orders` WHERE `is_deleted` = 0"));
    if ($r) {
        $stats['total_orders'] = intval($r['total_orders']);
        $stats['revenue'] = floatval($r['revenue']);
        $stats['pending_orders'] = intval($r['pending_orders']);
        $stats['delivered_orders'] = intval($r['delivered_orders']);
        $max_id = intval($r['max_id'] ?? 0);
    }

    $ps_sum = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt, COALESCE(SUM(`stock`),0) AS stk FROM `products` WHERE `is_deleted` = 0"));
    if ($ps_sum) {
        $stats['total_products'] = intval($ps_sum['cnt']);
        $stats['total_stock'] = intval($ps_sum['stk']);
    }

    if (is_owner()) {
        $pr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) AS vp FROM `payments` WHERE `payment_status` = 'Verified'"));
        $stats['verified_payments'] = floatval($pr['vp'] ?? 0);
        $cr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS ccnt FROM `customers`"));
        $stats['total_customers'] = intval($cr['ccnt'] ?? 0);

        $cgr = mysqli_query($conn, "SELECT DATE_FORMAT(`created_at`, '%b %Y') AS m_lbl, DATE_FORMAT(`created_at`, '%Y-%m') AS ym, COUNT(*) AS cnt FROM `customers` GROUP BY ym ORDER BY ym ASC LIMIT 12");
        if ($cgr) while ($row = mysqli_fetch_assoc($cgr)) { $customer_chart['labels'][] = $row['m_lbl']; $customer_chart['values'][] = intval($row['cnt']); }
    } else {
        $stats['revenue'] = 0;
    }

    $customer_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total_customers,SUM(CASE WHEN `status` = 'blocked' THEN 1 ELSE 0 END) AS blocked_customers,SUM(CASE WHEN DATE(`created_at`) = CURDATE() THEN 1 ELSE 0 END) AS new_customers_today FROM `customers`"));
    if ($customer_stats) {
        $stats['total_customers'] = intval($customer_stats['total_customers']);
        $stats['blocked_customers'] = intval($customer_stats['blocked_customers']);
        $stats['new_customers_today'] = intval($customer_stats['new_customers_today']);
    }
    $online_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT `customer_id`) AS active_customers FROM `customer_devices` WHERE `is_active` = 1 AND `last_seen_at` >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"));
    $stats['online_customers'] = intval($online_stats['active_customers'] ?? 0);
    $failed_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS failed_today FROM `customer_login_history` WHERE `login_status` IN ('failed','blocked') AND DATE(`login_at`) = CURDATE()"));
    $stats['failed_logins_today'] = intval($failed_stats['failed_today'] ?? 0);

    $dgr = mysqli_query($conn, "SELECT DATE(`created_at`) AS d, COUNT(*) AS cnt, {$amount_sum_sql} AS amt FROM `orders` WHERE `is_deleted` = 0 AND `order_status` != 'Cancelled' AND `created_at` >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) GROUP BY DATE(`created_at`) ORDER BY d ASC");
    if ($dgr) while ($row = mysqli_fetch_assoc($dgr)) { $daily_chart['labels'][] = date('d M', strtotime($row['d'])); $daily_chart['values'][] = is_owner() ? floatval($row['amt']) : intval($row['cnt']); }

    $mgr = mysqli_query($conn, "SELECT DATE_FORMAT(`created_at`, '%b %Y') AS m_lbl, DATE_FORMAT(`created_at`, '%Y-%m') AS ym, COUNT(*) AS cnt, {$amount_sum_sql} AS amt FROM `orders` WHERE `is_deleted` = 0 AND `order_status` != 'Cancelled' GROUP BY ym ORDER BY ym ASC LIMIT 12");
    if ($mgr) while ($row = mysqli_fetch_assoc($mgr)) { $monthly_chart['labels'][] = $row['m_lbl']; $monthly_chart['values'][] = is_owner() ? floatval($row['amt']) : intval($row['cnt']); }

    $ygr = mysqli_query($conn, "SELECT YEAR(`created_at`) AS yr, COUNT(*) AS cnt, {$amount_sum_sql} AS amt FROM `orders` WHERE `is_deleted` = 0 AND `order_status` != 'Cancelled' GROUP BY YEAR(`created_at`) ORDER BY yr ASC");
    if ($ygr) while ($row = mysqli_fetch_assoc($ygr)) { $yearly_chart['labels'][] = (string)$row['yr']; $yearly_chart['values'][] = is_owner() ? floatval($row['amt']) : intval($row['cnt']); }

    $pgr = mysqli_query($conn, "SELECT `name_en`, `sold_count`, `stock` FROM `products` WHERE `is_deleted` = 0 ORDER BY `sold_count` DESC LIMIT 8");
    if ($pgr) while ($row = mysqli_fetch_assoc($pgr)) { $product_chart['labels'][] = mb_strimwidth($row['name_en'], 0, 18, '..'); $product_chart['sold'][] = intval($row['sold_count']); $product_chart['stock'][] = intval($row['stock']); }

    $ls = mysqli_query($conn, "SELECT `id`, `name_en`, `stock`, `weight` FROM `products` WHERE `is_deleted` = 0 AND `stock` <= 30 ORDER BY `stock` ASC");
    if ($ls) {
        while ($row = mysqli_fetch_assoc($ls)) {
            $low_stock_products[] = $row;
        }
    }
    $stats['low_stock'] = count($low_stock_products);

    $recent_amount_column = is_owner() ? ", `total_amount`" : "";
    $ro = mysqli_query($conn, "SELECT `id`, `tracking_id`, `invoice_no`, `customer_name`, `customer_phone`, `city`{$recent_amount_column}, `payment_method`, `payment_status`, `order_status`, `created_at` FROM `orders` WHERE `is_deleted` = 0 ORDER BY `id` DESC LIMIT 8");
    if ($ro) {
        while ($row = mysqli_fetch_assoc($ro)) {
            $recent_orders[] = $row;
        }
    }
}

$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'staff');
render_admin_header('Executive Dashboard', 'dashboard');
?>

<div class="space-y-6">
    <!-- KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card rounded-2xl p-5 space-y-1">
            <div class="text-xs text-stone-400 uppercase font-bold">Total Active Orders</div>
            <div id="liveOrderCount" class="text-3xl font-black text-white"><?= $stats['total_orders']; ?></div>
            <div class="text-[11px] text-emerald-400 font-semibold"><?= $stats['delivered_orders']; ?> Delivered</div>
        </div>
        <div class="glass-card rounded-2xl p-5 space-y-1">
            <div class="text-xs text-stone-400 uppercase font-bold">Pending Fulfillment</div>
            <div class="text-3xl font-black text-gold-400"><?= $stats['pending_orders']; ?></div>
            <div class="text-[11px] text-stone-400">Across 8-step workflow</div>
        </div>
        <?php if (is_owner()): ?>
        <div class="glass-card rounded-2xl p-5 space-y-1">
            <div class="text-xs text-stone-400 uppercase font-bold">Gross Revenue</div>
            <div class="text-3xl font-black text-emerald-400">₹<?= e(number_format($stats['revenue'], 2)); ?></div>
            <div class="text-[11px] text-stone-400">Verified UPI: ₹<?= e(number_format($stats['verified_payments'], 2)); ?></div>
        </div>
        <?php else: ?>
        <div class="glass-card rounded-2xl p-5 space-y-1">
            <div class="text-xs text-stone-400 uppercase font-bold">Delivered Orders</div>
            <div class="text-3xl font-black text-emerald-400"><?= $stats['delivered_orders']; ?></div>
            <div class="text-[11px] text-stone-400">Completed orchard dispatches</div>
        </div>
        <?php endif; ?>
        <div class="glass-card rounded-2xl p-5 space-y-1">
            <div class="text-xs text-stone-400 uppercase font-bold">Total Products &amp; Stock</div>
            <div class="text-3xl font-black text-white"><?= $stats['total_products']; ?> <span class="text-sm text-gold-400 font-bold">/ <?= $stats['total_stock']; ?> boxes</span></div>
            <div class="text-[11px] <?= $stats['low_stock'] > 0 ? 'text-red-400' : 'text-emerald-400'; ?> font-semibold"><?= $stats['low_stock']; ?> Low Stock (&le; 30)</div>
        </div>
        <?php if (is_admin()): ?>
        <div class="sm:col-span-2 lg:col-span-4 grid grid-cols-2 md:grid-cols-5 gap-3">
            <?php foreach ([
                'Total Customers' => $stats['total_customers'],
                'New Today' => $stats['new_customers_today'],
                'Online (15 min)' => $stats['online_customers'],
                'Failed Logins Today' => $stats['failed_logins_today'],
                'Blocked Accounts' => $stats['blocked_customers']
            ] as $customer_widget => $customer_value): ?>
                <a href="<?= e(app_url('admin/customers.php' . $as_param)); ?>" class="glass-card rounded-2xl p-4 hover:border-gold-500/40 transition">
                    <div class="text-[10px] text-stone-400 uppercase font-bold"><?= e($customer_widget); ?></div>
                    <div class="mt-1 text-2xl font-black text-gold-300"><?= intval($customer_value); ?></div>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Analytics Charts (Chart.js) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="glass-card rounded-3xl p-5 space-y-3">
            <h2 class="text-sm font-black text-white uppercase">Daily <?= is_owner() ? 'Sales (₹)' : 'Order Volume'; ?> (Last 14 Days)</h2>
            <canvas id="dailyChartCanvas" height="140"></canvas>
        </div>
        <div class="glass-card rounded-3xl p-5 space-y-3">
            <h2 class="text-sm font-black text-white uppercase">Monthly <?= is_owner() ? 'Sales (₹)' : 'Orders'; ?> &amp; Yearly Comparison</h2>
            <canvas id="monthlyChartCanvas" height="140"></canvas>
        </div>
        <div class="glass-card rounded-3xl p-5 space-y-3">
            <h2 class="text-sm font-black text-white uppercase">Product Performance (Sold vs Available Stock)</h2>
            <canvas id="productChartCanvas" height="140"></canvas>
        </div>
        <?php if (is_owner()): ?>
        <div class="glass-card rounded-3xl p-5 space-y-3">
            <h2 class="text-sm font-black text-white uppercase">Customer Growth &amp; Yearly Sales (₹)</h2>
            <canvas id="customerYearlyCanvas" height="140"></canvas>
        </div>
        <?php else: ?>
        <div class="glass-card rounded-3xl p-5 space-y-3">
            <h2 class="text-sm font-black text-white uppercase">Yearly Fulfillment Trend</h2>
            <canvas id="customerYearlyCanvas" height="140"></canvas>
        </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        (function(){
            if (typeof Chart === 'undefined') return;
            Chart.defaults.color = '#a8a29e';
            Chart.defaults.borderColor = 'rgba(255,255,255,0.08)';
            new Chart(document.getElementById('dailyChartCanvas'), {
                type: 'line',
                data: { labels: <?= json_encode($daily_chart['labels']); ?>, datasets: [{ label: <?= json_encode(is_owner() ? 'Sales INR' : 'Orders'); ?>, data: <?= json_encode($daily_chart['values']); ?>, borderColor: '#F5A000', backgroundColor: 'rgba(245,160,0,0.2)', fill: true, tension: 0.35 }] }
            });
            new Chart(document.getElementById('monthlyChartCanvas'), {
                type: 'bar',
                data: { labels: <?= json_encode($monthly_chart['labels']); ?>, datasets: [{ label: <?= json_encode(is_owner() ? 'Monthly INR' : 'Monthly Orders'); ?>, data: <?= json_encode($monthly_chart['values']); ?>, backgroundColor: '#10b981' }] }
            });
            new Chart(document.getElementById('productChartCanvas'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode($product_chart['labels']); ?>,
                    datasets: [
                        { label: 'Boxes Sold', data: <?= json_encode($product_chart['sold']); ?>, backgroundColor: '#F5A000' },
                        { label: 'Boxes Left', data: <?= json_encode($product_chart['stock']); ?>, backgroundColor: '#3b82f6' }
                    ]
                }
            });
            new Chart(document.getElementById('customerYearlyCanvas'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode(is_owner() && !empty($customer_chart['labels']) ? $customer_chart['labels'] : $yearly_chart['labels']); ?>,
                    datasets: [{ label: <?= json_encode(is_owner() && !empty($customer_chart['labels']) ? 'New Customers' : 'Yearly Orders'); ?>, data: <?= json_encode(is_owner() && !empty($customer_chart['values']) ? $customer_chart['values'] : $yearly_chart['values']); ?>, backgroundColor: '#FFD54F' }]
                }
            });
        })();
    </script>

    <!-- Recent Orders -->
    <div class="glass-card rounded-3xl p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-black text-white">Recent Customer Orders</h2>
            <a href="<?= e(app_url('admin/orders.php' . $as_param)); ?>" class="text-xs font-bold text-gold-400 hover:underline">Manage All Orders &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                    <tr class="border-b border-stone-800 text-stone-400 uppercase">
                        <th class="py-2.5 pr-4">Tracking / Invoice</th>
                        <th class="py-2.5 pr-4">Customer</th>
                        <th class="py-2.5 pr-4">City</th>
                        <?php if (is_owner()): ?><th class="py-2.5 pr-4">Amount</th><?php endif; ?>
                        <th class="py-2.5 pr-4">Payment</th>
                        <th class="py-2.5 pr-4">Order Status</th>
                        <th class="py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800/70">
                    <?php if (empty($recent_orders)): ?>
                        <tr><td colspan="<?= is_owner() ? 7 : 6; ?>" class="py-6 text-center text-stone-500">No active orders found.</td></tr>
                    <?php else: foreach ($recent_orders as $ord): ?>
                        <tr>
                            <td class="py-3 pr-4">
                                <div class="font-mono font-bold text-gold-400"><?= e($ord['tracking_id']); ?></div>
                                <div class="text-[10px] text-stone-500"><?= e($ord['invoice_no']); ?></div>
                            </td>
                            <td class="py-3 pr-4">
                                <div class="font-bold text-white"><?= e($ord['customer_name']); ?></div>
                                <div class="text-[10px] text-stone-400"><?= e($ord['customer_phone']); ?></div>
                            </td>
                            <td class="py-3 pr-4 text-stone-300"><?= e($ord['city']); ?></td>
                            <?php if (is_owner()): ?><td class="py-3 pr-4 font-bold text-white">₹<?= e(number_format(floatval($ord['total_amount']), 2)); ?></td><?php endif; ?>
                            <td class="py-3 pr-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $ord['payment_status'] === 'Verified' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300'; ?>">
                                    <?= e($ord['payment_method'] . ' • ' . $ord['payment_status']); ?>
                                </span>
                            </td>
                            <td class="py-3 pr-4"><span class="px-2.5 py-1 rounded-full bg-onyx-850 border border-gold-500/30 text-gold-300 text-[10px] font-bold"><?= e($ord['order_status']); ?></span></td>
                            <td class="py-3 text-right">
                                <a href="<?= e(app_url('invoice.php?id=' . urlencode($ord['tracking_id']))); ?>" target="_blank" class="text-gold-400 hover:underline font-bold">Invoice</a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php render_admin_footer($max_id); ?>
