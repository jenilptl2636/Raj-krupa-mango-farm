<?php
/**
 * app/index.php
 * Tables used: `products`, `orders`, `payments`, `banners`, `delivery_areas`, `product_reviews`, `settings`, `security_logs`
 * Mobile App & Android WebView Portal supporting separate logins for all 5 Roles:
 * - Customer (Products, Cart [Login-Gated], Orders, Tracking, Offers, Notifications, PDF Invoices)
 * - Staff (Assigned Orders, Packing, Dispatch, Delivery Update, Stock)
 * - Admin (Dashboard, Customers, Products, Payments, Reports)
 * - Super Admin (Admin + Security Logs & RBAC Users)
 * - Owner (Complete Control + Settings + SQL Backup)
 */
require_once __DIR__ . '/../config/app.php';
$conn = get_db_connection();

$requested_mode = trim((string)($_GET['mode'] ?? 'customer'));
$valid_modes = ['customer', 'staff', 'admin', 'super_admin', 'owner'];
if (!in_array($requested_mode, $valid_modes, true)) $requested_mode = 'customer';

sync_role_session_context($requested_mode !== 'customer' ? $requested_mode : null);

$is_admin_authed = !empty($_SESSION['admin_logged_in']);
$active_admin_role = $_SESSION['admin_role'] ?? '';
$cust_authed = is_customer_logged_in();

$settings = get_all_settings($conn);
$site_upi = trim((string)($settings['upi_id'] ?? 'jenilpatel9089@oksbi'));
if ($site_upi === '') $site_upi = 'jenilpatel9089@oksbi';
$site_logo = resolve_media_url($settings['logo_url'] ?? '', 'logo');

$mode_authorized = ($requested_mode === 'customer');
$role_error = '';
if ($requested_mode !== 'customer') {
    if (!$is_admin_authed) {
        $role_error = 'Sign in with your ' . get_role_display_name($requested_mode) . ' 2FA credentials to access this App Mode.';
    } elseif ($requested_mode === 'staff' && is_staff_or_above()) {
        $mode_authorized = true;
    } elseif ($requested_mode === 'admin' && is_admin()) {
        $mode_authorized = true;
    } elseif ($requested_mode === 'super_admin' && is_super_admin()) {
        $mode_authorized = true;
    } elseif ($requested_mode === 'owner' && is_owner()) {
        $mode_authorized = true;
    } else {
        $role_error = 'Access Denied: Your active role (' . get_role_display_name($active_admin_role) . ') cannot open ' . get_role_display_name($requested_mode) . ' App.';
    }
}

$active_mode = $mode_authorized ? $requested_mode : 'customer';

// Load data by active mode
$products = [];
$banners = [];
$cust_orders = [];
$app_orders = [];
$app_payments = [];
$app_customers = [];
$app_security = [];
$app_stats = ['orders' => 0, 'revenue' => 0, 'low_stock' => 0];

if ($conn) {
    $pr = mysqli_query($conn, "SELECT * FROM `products` WHERE `is_deleted` = 0 ORDER BY `id` ASC");
    if ($pr) {
        while ($r = mysqli_fetch_assoc($pr)) {
            $products[] = $r;
            if (intval($r['stock']) <= 25) $app_stats['low_stock']++;
        }
    }

    $br = mysqli_query($conn, "SELECT * FROM `banners` WHERE `is_active` = 1 ORDER BY `id` DESC LIMIT 6");
    if ($br) while ($r = mysqli_fetch_assoc($br)) $banners[] = $r;

    if ($cust_authed) {
        $cp = current_customer_phone();
        $co = $conn->prepare("SELECT * FROM `orders` WHERE `customer_phone` = ? AND `is_deleted` = 0 ORDER BY `id` DESC LIMIT 15");
        $co->bind_param('s', $cp);
        $co->execute();
        $res = $co->get_result();
        while ($r = $res->fetch_assoc()) $cust_orders[] = $r;
        $co->close();
    }

    if ($active_mode !== 'customer') {
        $sr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c, COALESCE(SUM(total_amount),0) AS s FROM `orders` WHERE `is_deleted` = 0"));
        $app_stats['orders'] = intval($sr['c'] ?? 0);
        $app_stats['revenue'] = floatval($sr['s'] ?? 0);

        $or = mysqli_query($conn, "SELECT * FROM `orders` WHERE `is_deleted` = 0 ORDER BY `id` DESC LIMIT 25");
        if ($or) while ($r = mysqli_fetch_assoc($or)) $app_orders[] = $r;

        if ($active_mode !== 'staff') {
            $pyr = mysqli_query($conn, "SELECT * FROM `payments` ORDER BY `id` DESC LIMIT 20");
            if ($pyr) while ($r = mysqli_fetch_assoc($pyr)) $app_payments[] = $r;

            $cur = mysqli_query($conn, "SELECT * FROM `customers` ORDER BY `id` DESC LIMIT 20");
            if ($cur) while ($r = mysqli_fetch_assoc($cur)) $app_customers[] = $r;
        }
        if (in_array($active_mode, ['super_admin', 'owner'], true)) {
            $sec = mysqli_query($conn, "SELECT * FROM `security_logs` ORDER BY `id` DESC LIMIT 15");
            if ($sec) while ($r = mysqli_fetch_assoc($sec)) $app_security[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#F5A000">
    <link rel="manifest" href="manifest.json">
    <title>Raj Krupa Mobile App</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Noto+Sans+Gujarati:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class', theme: { extend: { colors: { gold: { 300: '#FCD34D', 400: '#FFD54F', 500: '#F5A000' }, onyx: { 800: '#222222', 850: '#1C1C1C', 900: '#141414', 950: '#090909' } } } } };
        window.RKM_UPI_ID = <?= json_encode($site_upi); ?>;
        window.RKM_UPI_RECEIVER = 'Raj Krupa Mango Farm';
        window.RKM_CUST_LOGGED_IN = <?= $cust_authed ? 'true' : 'false'; ?>;
        window.RKM_CUST_PHONE = <?= json_encode($cust_authed ? current_customer_phone() : ''); ?>;
        window.RKM_CUST_NAME = <?= json_encode($cust_authed ? current_customer_name() : ''); ?>;
        window.RKM_LOGIN_URL = <?= json_encode(app_url('customer/login.php')); ?>;
        window.RKM_BASE_URL = <?= json_encode(BASE_URL); ?>;
    </script>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')); ?>">
</head>
<body class="rkm-dark min-h-screen pb-24">

    <!-- App Top Bar -->
    <header class="glass-nav sticky top-0 z-50 px-4 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <img src="<?= e($site_logo); ?>" class="w-9 h-9 rounded-xl bg-onyx-900 border border-gold-500/35 p-0.5 object-contain"
                 onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/logo-placeholder.svg')); ?>';">
            <div class="min-w-0">
                <div class="text-xs font-black text-white truncate lang-el" data-en="Raj Krupa App" data-gu="રાજ કૃપા એપ">Raj Krupa App</div>
                <div class="text-[10px] font-bold text-gold-400 uppercase"><?= e($active_mode === 'customer' ? 'Customer Mode' : get_role_display_name($active_mode) . ' App'); ?></div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($active_mode === 'customer'): ?>
                <button type="button" id="langToggleBtn" onclick="window.RKM.setLanguage(window.RKM.getLang() === 'en' ? 'gu' : 'en')" class="px-2.5 py-1 rounded-xl bg-onyx-850 border border-stone-700 text-xs font-bold text-gold-300">ગુજરાતી</button>
                <a href="<?= e($cust_authed ? app_url('customer/my_orders.php') : app_url('customer/login.php')); ?>" class="px-2.5 py-1 rounded-xl bg-onyx-850 border border-gold-500/35 text-xs font-bold text-white">
                    <i class="fa-solid fa-user"></i>
                </a>
            <?php else: ?>
                <a href="<?= e(app_url('admin/logout.php?role=' . urlencode($active_mode))); ?>" class="px-3 py-1 rounded-xl bg-red-950/70 text-red-300 text-xs font-bold">Logout</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-5 space-y-5">

        <?php if ($role_error !== ''): ?>
            <div class="glass-card rounded-2xl p-5 border border-amber-500/40 text-xs space-y-3">
                <p class="text-amber-200 font-semibold"><?= e($role_error); ?></p>
                <a href="<?= e(app_url('admin/login.php')); ?>" class="gold-btn px-4 py-2 text-xs inline-block">Sign In to Role Portal</a>
            </div>
        <?php endif; ?>

        <!-- Role Switcher ONLY visible when user is already authenticated in a Team Role OR explicitly requested ?portal=team -->
        <?php if ($is_admin_authed || (isset($_GET['portal']) && $_GET['portal'] === 'team')): ?>
        <div class="glass-card rounded-2xl p-3 flex flex-wrap gap-1.5 text-[11px] font-bold">
            <?php foreach (['customer' => 'Customer', 'staff' => 'Staff', 'admin' => 'Admin', 'super_admin' => 'Super Admin', 'owner' => 'Owner'] as $m_key => $m_lbl): ?>
                <a href="?mode=<?= e($m_key); ?>&portal=team<?= $m_key !== 'customer' ? '&as_role=' . urlencode($m_key) : ''; ?>"
                   class="px-3 py-1.5 rounded-xl <?= $active_mode === $m_key ? 'bg-gold-500 text-onyx-950' : 'bg-onyx-900 text-stone-300'; ?>">
                    <?= e($m_lbl); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($active_mode === 'customer'): ?>
            <!-- CUSTOMER APP: Notifications & Offers -->
            <section class="glass-card rounded-2xl p-4 space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-black text-gold-400 uppercase tracking-wider"><i class="fa-solid fa-bell mr-1"></i> <span class="lang-el" data-en="Farm Notifications &amp; Offers" data-gu="ફાર્મ સૂચનાઓ અને ઓફર">Farm Notifications &amp; Offers</span></span>
                </div>
                <p class="text-stone-300 lang-el" data-en="Season Harvest Live! Carbide-free Talala Gir Kesar boxes &amp; pulp are ready for dispatch. Pay securely via UPI." data-gu="તાજી ગીર કેસર કેરીની સીઝન શરૂ! ઓર્ડર માટે સુરક્ષિત UPI પેમેન્ટ ઉપલબ્ધ છે.">Season Harvest Live! Carbide-free Talala Gir Kesar boxes &amp; pulp are ready for dispatch. Pay securely via UPI.</p>
                <?php foreach ($banners as $b): ?>
                    <div class="p-2.5 rounded-xl bg-onyx-900 border border-gold-500/25 text-white font-semibold"><?= e($b['title']); ?></div>
                <?php endforeach; ?>
            </section>

            <!-- CUSTOMER APP: Products & Login-Gated Cart -->
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-black text-white lang-el" data-en="Harvest Catalog" data-gu="કેરીની યાદી">Harvest Catalog</h2>
                    <a href="<?= e(app_url('index.php#catalog')); ?>" data-lang-link class="text-xs font-bold text-gold-400 lang-el" data-en="Full Store &rarr;" data-gu="સંપૂર્ણ સ્ટોર &rarr;">Full Store &rarr;</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <?php foreach ($products as $p):
                        $in_stk = intval($p['is_available']) === 1 && intval($p['stock']) > 0;
                        $p_json = htmlspecialchars(json_encode([
                            'id' => intval($p['id']), 'name_en' => $p['name_en'], 'name_gu' => $p['name_gu'],
                            'weight' => $p['weight'], 'weight_gu' => translate_weight_gu($p['weight']),
                            'price' => floatval($p['price']), 'stock' => intval($p['stock']),
                            'image_url' => resolve_media_url($p['image_url'], 'product')
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="glass-card rounded-2xl p-3.5 flex gap-3 items-center text-xs">
                        <img src="<?= e(resolve_media_url($p['image_url'], 'product')); ?>" class="w-16 h-16 rounded-xl object-cover shrink-0 bg-onyx-900"
                             onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/mango-placeholder.svg')); ?>';">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="font-bold text-white truncate lang-el" data-en="<?= e($p['name_en']); ?>" data-gu="<?= e($p['name_gu']); ?>"><?= e($p['name_en']); ?></div>
                            <div class="text-gold-400 font-black price-fmt" data-price="<?= e($p['price']); ?>">₹<?= e(number_format(floatval($p['price']), 0)); ?></div>
                            <?php if ($in_stk): ?>
                                <button type="button" onclick='window.RKM.addToCart(<?= $p_json; ?>)' class="gold-btn px-3 py-1.5 text-[11px] lang-el" data-en="Add Cart" data-gu="ઉમેરો">Add Cart</button>
                            <?php else: ?>
                                <span class="text-red-400 font-bold text-[11px] lang-el" data-en="Out of Stock" data-gu="સ્ટોક પૂર્ણ">Out of Stock</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- CUSTOMER APP: My Orders & Invoices -->
            <section class="glass-card rounded-2xl p-4 space-y-3 text-xs">
                <h2 class="text-sm font-black text-white lang-el" data-en="My Orders &amp; PDF Invoices" data-gu="મારા ઓર્ડર્સ અને બિલ">My Orders &amp; PDF Invoices</h2>
                <?php if (!$cust_authed): ?>
                    <p class="text-stone-400 lang-el" data-en="Sign in as a customer to view your orders, wishlist, and PDF invoices." data-gu="તમારા ઓર્ડર્સ અને બિલ જોવા લોગિન કરો.">Sign in as a customer to view your orders, wishlist, and PDF invoices.</p>
                    <a href="<?= e(app_url('customer/login.php')); ?>" data-lang-link class="gold-btn px-5 py-2.5 text-xs inline-block lang-el" data-en="Customer Login" data-gu="ગ્રાહક લોગિન">Customer Login</a>
                <?php elseif (empty($cust_orders)): ?>
                    <p class="text-stone-400 lang-el" data-en="No orders yet." data-gu="હજુ સુધી કોઈ ઓર્ડર નથી.">No orders yet.</p>
                <?php else: foreach ($cust_orders as $co): ?>
                    <div class="p-3 rounded-xl bg-onyx-900 border border-stone-800 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-mono font-bold text-gold-400"><?= e($co['tracking_id']); ?></div>
                            <div class="text-[11px] text-stone-400"><?= e($co['order_status']); ?> &bull; ₹<?= e(number_format(floatval($co['total_amount']), 2)); ?></div>
                        </div>
                        <div class="flex gap-1.5">
                            <a href="<?= e(app_url('track.php?id=' . urlencode($co['tracking_id']))); ?>" data-lang-link class="px-2.5 py-1 rounded-lg bg-onyx-850 border border-gold-500/30 text-gold-300 font-bold">Track</a>
                            <a href="<?= e(app_url('invoice.php?id=' . urlencode($co['tracking_id']))); ?>" data-lang-link target="_blank" class="px-2.5 py-1 rounded-lg bg-emerald-600/20 text-emerald-300 font-bold">PDF</a>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </section>

        <?php elseif ($active_mode === 'staff'): ?>
            <!-- STAFF APP -->
            <section class="glass-card rounded-2xl p-5 space-y-4 text-xs">
                <div class="flex justify-between items-center">
                    <h2 class="text-base font-black text-white">Staff Operations (Assigned Orders &amp; Stock)</h2>
                    <a href="<?= e(app_url('staff/index.php?as_role=staff')); ?>" class="gold-btn px-3.5 py-1.5 text-[11px]">Full Staff Hub</a>
                </div>
                <?php foreach ($app_orders as $ao): if (in_array($ao['order_status'], ['Delivered', 'Cancelled'], true)) continue; ?>
                    <div class="p-3.5 rounded-xl bg-onyx-900 border border-stone-800 flex flex-wrap justify-between items-center gap-2">
                        <div>
                            <div class="font-mono font-bold text-gold-400"><?= e($ao['tracking_id']); ?></div>
                            <div class="text-stone-300"><?= e($ao['customer_name']); ?> (<?= e($ao['city']); ?>)</div>
                        </div>
                        <form onsubmit="appUpdateStatus(event, <?= intval($ao['id']); ?>)" class="flex gap-1.5">
                            <select name="order_status" class="rkm-input px-2 py-1 text-[11px]">
                                <?php foreach (['Processing', 'Packed', 'Quality Checked', 'Ready To Dispatch', 'Shipped', 'Out For Delivery', 'Delivered'] as $st): ?>
                                    <option value="<?= e($st); ?>" <?= $ao['order_status'] === $st ? 'selected' : ''; ?>><?= e($st); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-gold-500 text-onyx-950 font-bold">Save</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </section>

        <?php else: ?>
            <!-- ADMIN / SUPER ADMIN / OWNER APP -->
            <section class="grid grid-cols-3 gap-3 text-center text-xs">
                <div class="glass-card rounded-2xl p-4"><div class="text-stone-400">Orders</div><div class="text-2xl font-black text-white"><?= $app_stats['orders']; ?></div></div>
                <div class="glass-card rounded-2xl p-4"><div class="text-stone-400">Revenue</div><div class="text-lg font-black text-emerald-400">₹<?= e(number_format($app_stats['revenue'], 0)); ?></div></div>
                <div class="glass-card rounded-2xl p-4"><div class="text-stone-400">Low Stock</div><div class="text-2xl font-black text-red-400"><?= $app_stats['low_stock']; ?></div></div>
            </section>

            <section class="glass-card rounded-2xl p-4 flex flex-wrap gap-2 text-xs font-bold">
                <a href="<?= e(app_url('admin/orders.php?as_role=' . urlencode($active_mode))); ?>" class="px-3 py-2 rounded-xl bg-onyx-900 border border-stone-700 text-gold-300">Orders</a>
                <a href="<?= e(app_url('admin/stock.php?as_role=' . urlencode($active_mode))); ?>" class="px-3 py-2 rounded-xl bg-onyx-900 border border-stone-700 text-emerald-300">Stock &amp; Reports</a>
                <a href="<?= e(app_url('admin/payments.php?as_role=' . urlencode($active_mode))); ?>" class="px-3 py-2 rounded-xl bg-onyx-900 border border-stone-700 text-white">Payments</a>
                <a href="<?= e(app_url('admin/customers.php?as_role=' . urlencode($active_mode))); ?>" class="px-3 py-2 rounded-xl bg-onyx-900 border border-stone-700 text-white">Customers</a>
                <?php if ($active_mode === 'owner'): ?>
                    <a href="<?= e(app_url('owner/settings.php?as_role=owner')); ?>" class="gold-btn px-3 py-2">Owner Settings</a>
                    <a href="<?= e(app_url('owner/backup.php?as_role=owner')); ?>" class="px-3 py-2 rounded-xl bg-gold-500/20 border border-gold-500/40 text-gold-300">SQL Backup</a>
                <?php endif; ?>
            </section>

            <section class="glass-card rounded-2xl p-4 space-y-2.5 text-xs">
                <h3 class="font-black text-white">Latest Orders &amp; Payments</h3>
                <?php foreach (array_slice($app_orders, 0, 10) as $ao): ?>
                    <div class="p-3 rounded-xl bg-onyx-900 border border-stone-800 flex justify-between items-center">
                        <div>
                            <div class="font-mono font-bold text-gold-400"><?= e($ao['tracking_id']); ?></div>
                            <div class="text-stone-400"><?= e($ao['customer_name']); ?> &bull; <?= e($ao['order_status']); ?></div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-white">₹<?= e(number_format(floatval($ao['total_amount']), 2)); ?></div>
                            <div class="text-[10px] <?= $ao['payment_status'] === 'Verified' ? 'text-emerald-400' : 'text-amber-400'; ?>"><?= e($ao['payment_status']); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>

    <?php if ($active_mode === 'customer'): ?>
    <nav class="fixed bottom-0 inset-x-0 z-50 glass-nav px-6 py-2.5 flex items-center justify-around text-[11px] font-bold">
        <a href="<?= e(app_url('app/index.php')); ?>" data-lang-link class="flex flex-col items-center text-gold-400"><i class="fa-solid fa-house text-base"></i><span class="lang-el" data-en="Home" data-gu="હોમ">Home</span></a>
        <a href="<?= e(app_url('track.php')); ?>" data-lang-link class="flex flex-col items-center text-stone-300"><i class="fa-solid fa-truck-fast text-base"></i><span class="lang-el" data-en="Track" data-gu="ટ્રેક">Track</span></a>
        <a href="<?= e(app_url('customer/my_orders.php')); ?>" data-lang-link class="flex flex-col items-center text-stone-300"><i class="fa-solid fa-bag-shopping text-base"></i><span class="lang-el" data-en="Orders" data-gu="ઓર્ડર્સ">Orders</span></a>
        <a href="<?= e(app_url('index.php')); ?>" data-lang-link class="flex flex-col items-center text-emerald-400"><i class="fa-solid fa-basket-shopping text-base"></i><span><span class="cart-count-badge">0</span></span></a>
    </nav>
    <?php endif; ?>

    <script src="<?= e(app_url('assets/js/main.js')); ?>"></script>
    <script>
        async function appUpdateStatus(e, orderId) {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('order_id', orderId);
            fd.append('csrf_token', <?= json_encode(generate_csrf_token()); ?>);
            const res = await fetch('../api/update_order_status.php?as_role=<?= urlencode($active_mode); ?>', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) location.reload();
            else alert(data.message || 'Update failed');
        }
    </script>
</body>
</html>
