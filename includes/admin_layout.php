<?php
/**
 * includes/admin_layout.php
 * Unified Enterprise Dark + Gold Glassmorphism Shell for Admin, Owner, Super Admin & Staff Panels.
 * Pure English UI, Role-Gated Sidebar, Multi-Tab `?as_role=` Link Propagation.
 */

function render_admin_header($page_title = 'Dashboard', $active_page = 'dashboard') {
    $role = $_SESSION['admin_role'] ?? 'staff';
    $user_name = $_SESSION['admin_name'] ?? 'Administrator';
    $as_param = '?as_role=' . urlencode($role);
    $site_logo = resolve_media_url(get_setting_value('logo_url', ''), 'logo');

    $nav_items = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-chart-pie', 'href' => app_url('admin/index.php' . $as_param), 'show' => is_admin()],
        ['key' => 'staff_hub', 'label' => 'Staff Operations', 'icon' => 'fa-clipboard-check', 'href' => app_url('staff/index.php' . $as_param), 'show' => is_staff_or_above()],
        ['key' => 'orders', 'label' => 'Orders & Invoices', 'icon' => 'fa-boxes-packing', 'href' => app_url('admin/orders.php' . $as_param), 'show' => is_admin()],
        ['key' => 'stock', 'label' => 'Stock & Inventory', 'icon' => 'fa-warehouse', 'href' => app_url('admin/stock.php' . $as_param), 'show' => is_admin()],
        ['key' => 'products', 'label' => 'Products Catalog', 'icon' => 'fa-cubes', 'href' => app_url('admin/products.php' . $as_param), 'show' => is_admin()],
        ['key' => 'coupons', 'label' => 'Coupons & Promo', 'icon' => 'fa-ticket', 'href' => app_url('admin/coupons.php' . $as_param), 'show' => is_admin()],
        ['key' => 'banners', 'label' => 'Offers & Banners', 'icon' => 'fa-images', 'href' => app_url('admin/banners.php' . $as_param), 'show' => is_admin()],
        ['key' => 'faqs', 'label' => 'Help Center FAQs', 'icon' => 'fa-circle-question', 'href' => app_url('admin/faqs.php' . $as_param), 'show' => is_admin()],
        ['key' => 'delivery', 'label' => 'Delivery Areas', 'icon' => 'fa-truck-fast', 'href' => app_url('admin/delivery.php' . $as_param), 'show' => is_admin()],
        ['key' => 'gallery', 'label' => 'Orchard Gallery', 'icon' => 'fa-camera-retro', 'href' => app_url('admin/gallery.php' . $as_param), 'show' => is_super_admin()],
        ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'fa-bell', 'href' => app_url('admin/notifications.php' . $as_param), 'show' => is_super_admin()],
        ['key' => 'inquiries', 'label' => 'Support & Newsletter', 'icon' => 'fa-headset', 'href' => app_url('admin/inquiries.php' . $as_param), 'show' => is_admin()],
        ['key' => 'reports', 'label' => 'Reports & Sales', 'icon' => 'fa-chart-line', 'href' => app_url('admin/reports.php' . $as_param), 'show' => is_super_admin()],
        ['key' => 'owner_hub', 'label' => 'Owner Console', 'icon' => 'fa-crown', 'href' => app_url('owner/index.php' . $as_param), 'show' => is_owner()],
        ['key' => 'cms', 'label' => 'Website CMS Editor', 'icon' => 'fa-pen-to-square', 'href' => app_url('owner/cms.php' . $as_param), 'show' => is_owner()],
        ['key' => 'reviews', 'label' => 'Customer Reviews', 'icon' => 'fa-star-half-stroke', 'href' => app_url('admin/reviews.php' . $as_param), 'show' => is_admin()],
        ['key' => 'payments', 'label' => 'Payments & UPI', 'icon' => 'fa-indian-rupee-sign', 'href' => app_url('admin/payments.php' . $as_param), 'show' => is_owner()],
        ['key' => 'customers', 'label' => 'Customers', 'icon' => 'fa-users', 'href' => app_url('admin/customers.php' . $as_param), 'show' => is_admin()],
        ['key' => 'customer_details', 'label' => 'Customer Details', 'icon' => 'fa-address-card', 'href' => app_url('admin/customers.php' . $as_param), 'show' => is_admin()],
        ['key' => 'customer_login', 'label' => 'Customer Login History', 'icon' => 'fa-clock-rotate-left', 'href' => app_url('admin/customer_logs.php?view=login&as_role=' . urlencode($role)), 'show' => is_super_admin()],
        ['key' => 'customer_activity', 'label' => 'Customer Activity', 'icon' => 'fa-list-check', 'href' => app_url('admin/customer_logs.php?view=activity&as_role=' . urlencode($role)), 'show' => is_super_admin()],
        ['key' => 'customer_security', 'label' => 'Customer Security', 'icon' => 'fa-shield-halved', 'href' => app_url('admin/customer_logs.php?view=security&as_role=' . urlencode($role)), 'show' => is_super_admin()],
        ['key' => 'users', 'label' => 'User & Role Management', 'icon' => 'fa-user-shield', 'href' => app_url('admin/users.php' . $as_param), 'show' => is_owner()],
        ['key' => 'login_history', 'label' => 'Login Activity', 'icon' => 'fa-clock-rotate-left', 'href' => app_url('admin/login_history.php' . $as_param), 'show' => is_owner()],
        ['key' => 'activity_logs', 'label' => 'System Logs', 'icon' => 'fa-list-check', 'href' => app_url('admin/activity_logs.php' . $as_param), 'show' => is_owner()],
        ['key' => 'security_logs', 'label' => 'Security Logs', 'icon' => 'fa-shield-halved', 'href' => app_url('admin/security_logs.php' . $as_param), 'show' => is_owner()],
        ['key' => 'settings', 'label' => 'Website & UPI Settings', 'icon' => 'fa-sliders', 'href' => app_url('owner/settings.php' . $as_param), 'show' => is_owner()],
        ['key' => 'backup', 'label' => 'Database Backup', 'icon' => 'fa-database', 'href' => app_url('owner/backup.php' . $as_param), 'show' => is_owner()],
        ['key' => 'maintenance', 'label' => 'Module Reset', 'icon' => 'fa-triangle-exclamation', 'href' => app_url('owner/maintenance.php' . $as_param), 'show' => is_owner()],
    ];
    ?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title); ?> | Raj Krupa Mango Farm Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        gold: { 300: '#FCD34D', 400: '#FFD54F', 500: '#F5A000', 600: '#D97706' },
                        onyx: { 700: '#2E2E2E', 800: '#222222', 850: '#1C1C1C', 900: '#141414', 950: '#090909' }
                    },
                    fontFamily: { sans: ['Poppins', 'sans-serif'] }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')); ?>">
</head>
<body class="rkm-dark min-h-screen flex text-stone-100" data-server-role="<?= e($role); ?>">

    <!-- Sidebar -->
    <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-onyx-950 border-r border-gold-500/20 transform -translate-x-full lg:translate-x-0 lg:static transition-transform duration-200 flex flex-col shrink-0">
        <div class="p-4 border-b border-stone-800 flex items-center gap-3">
            <img src="<?= e($site_logo); ?>" alt="Logo"
                 class="h-10 w-10 rounded-xl bg-onyx-900 border border-gold-500/30 p-1 object-contain"
                 onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/logo-placeholder.svg')); ?>';">
            <div class="min-w-0">
                <div class="text-xs font-black text-white truncate">Raj Krupa Farm</div>
                <div class="text-[10px] font-bold text-gold-400 uppercase tracking-wider"><?= e(get_role_display_name($role)); ?></div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto p-3 space-y-1">
            <?php foreach ($nav_items as $item): if (!$item['show']) continue;
                $is_active = ($active_page === $item['key']);
                $cls = $is_active
                    ? 'bg-gradient-to-r from-gold-500 to-amber-400 text-onyx-950 font-black shadow-lg'
                    : 'text-stone-300 hover:bg-onyx-850 hover:text-gold-400 font-medium';
            ?>
                <a href="<?= e($item['href']); ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs transition <?= $cls; ?>">
                    <i class="fa-solid <?= e($item['icon']); ?> w-4 text-center"></i>
                    <span><?= e($item['label']); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="p-3 border-t border-stone-800 space-y-1.5 text-xs">
            <a href="<?= e(app_url('index.php')); ?>" target="_blank" class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-onyx-900 text-stone-300 hover:text-gold-400 transition">
                <i class="fa-solid fa-store"></i><span>View Storefront</span>
            </a>
            <a href="<?= e(app_url('admin/logout.php?role=' . urlencode($role))); ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-red-950/60 border border-red-700/40 text-red-300 hover:bg-red-900 transition font-bold">
                <i class="fa-solid fa-power-off"></i><span>Sign Out (<?= e(get_role_display_name($role)); ?>)</span>
            </a>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="glass-nav sticky top-0 z-40 px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('adminSidebar').classList.toggle('-translate-x-full')"
                        class="lg:hidden w-9 h-9 rounded-xl bg-onyx-850 border border-gold-500/30 text-gold-400 flex items-center justify-center">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h1 class="text-base sm:text-lg font-black text-white"><?= e($page_title); ?></h1>
            </div>

            <div class="flex items-center gap-3 text-xs">
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-onyx-900 border border-gold-500/25">
                    <i class="fa-solid fa-user-shield text-gold-400"></i>
                    <span class="font-bold text-white"><?= e($user_name); ?></span>
                    <span class="px-2 py-0.5 rounded-md bg-gold-500/20 text-gold-300 text-[10px] font-black uppercase"><?= e(get_role_display_name($role)); ?></span>
                </div>
                <a href="<?= e(app_url('admin/login.php')); ?>" class="px-3 py-1.5 rounded-xl bg-onyx-850 border border-stone-700 text-stone-300 hover:text-gold-400 font-semibold transition">
                    Switch Role
                </a>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6">
    <?php
}

function render_admin_footer($poll_max_id = 0) {
    $role = $_SESSION['admin_role'] ?? 'staff';
    ?>
        </main>
        <footer class="border-t border-stone-800/80 px-6 py-3 text-[11px] text-stone-500 flex flex-wrap items-center justify-between gap-2">
            <span>Raj Krupa Mango Farm &bull; Enterprise Management System</span>
            <span>Role Session Isolated: <strong class="text-gold-400"><?= e(get_role_display_name($role)); ?></strong></span>
        </footer>
    </div>

    <script src="<?= e(app_url('assets/js/admin.js')); ?>"></script>
    <script>
        (function () {
            const role = document.body.getAttribute('data-server-role');
            if (role) {
                try { sessionStorage.setItem('rkm_tab_role', role); } catch (e) {}
            }
            if (typeof window.initOrderPolling === 'function') {
                window.initOrderPolling(<?= json_encode(app_url('api/get_stats.php')); ?>, role || 'staff', <?= intval($poll_max_id); ?>);
            }
        })();
    </script>
</body>
</html>
    <?php
}
