<?php
/**
 * owner/index.php
 * Tables used: `orders`, `payments`, `products`, `admin_users`, `security_logs`
 * Farm Owner Exclusive Executive Console (Highest Authority).
 */
require_once __DIR__ . '/../admin/auth.php';
require_owner();

$conn = get_db_connection();
$as_param = '?as_role=owner';
$kpi = ['orders' => 0, 'revenue' => 0, 'users' => 0, 'alerts' => 0];
if ($conn) {
    $r1 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c, COALESCE(SUM(total_amount),0) AS s FROM `orders` WHERE `is_deleted` = 0"));
    $r2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM `admin_users`"));
    $r3 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM `security_logs`"));
    $kpi['orders'] = intval($r1['c'] ?? 0);
    $kpi['revenue'] = floatval($r1['s'] ?? 0);
    $kpi['users'] = intval($r2['c'] ?? 0);
    $kpi['alerts'] = intval($r3['c'] ?? 0);
}

render_admin_header('Farm Owner Executive Console', 'owner_hub');
?>

<div class="space-y-6">
    <div class="glass-card rounded-3xl p-6 sm:p-8 border border-gold-500/40 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="px-3 py-1 rounded-full bg-gold-500/20 border border-gold-500/40 text-gold-300 text-[10px] font-black uppercase tracking-wider">
                <i class="fa-solid fa-crown mr-1"></i> Farm Owner (Highest Authority)
            </span>
            <h2 class="text-2xl font-black text-white">Welcome, <?= e($_SESSION['admin_name'] ?? 'Farm Owner'); ?></h2>
            <p class="text-xs text-stone-400">Full system authority across storefront settings, UPI ID, SQL database backups, RBAC users, and financial ledgers.</p>
        </div>
        <div class="flex flex-wrap gap-2.5 text-xs">
            <a href="<?= e(app_url('owner/cms.php' . $as_param)); ?>" class="gold-btn px-5 py-2.5">Website CMS Editor</a>
            <a href="<?= e(app_url('owner/settings.php' . $as_param)); ?>" class="px-5 py-2.5 rounded-xl bg-onyx-850 border border-gold-500/35 text-gold-300 font-bold hover:bg-onyx-800">UPI &amp; SMS Settings</a>
            <a href="<?= e(app_url('owner/backup.php' . $as_param)); ?>" class="px-5 py-2.5 rounded-xl bg-onyx-850 border border-emerald-500/35 text-emerald-300 font-bold hover:bg-onyx-800">SQL Backup</a>
            <a href="<?= e(app_url('owner/maintenance.php' . $as_param)); ?>" class="px-5 py-2.5 rounded-xl bg-red-950/70 border border-red-600/40 text-red-200 font-bold hover:bg-red-900">Module Reset</a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">Active Orders</div><div class="text-3xl font-black text-white mt-1"><?= $kpi['orders']; ?></div></div>
        <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">Total Revenue</div><div class="text-3xl font-black text-emerald-400 mt-1">₹<?= e(number_format($kpi['revenue'], 2)); ?></div></div>
        <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">Registered Team Accounts</div><div class="text-3xl font-black text-gold-400 mt-1"><?= $kpi['users']; ?></div></div>
        <div class="glass-card rounded-2xl p-5"><div class="text-xs text-stone-400">Security Audit Events</div><div class="text-3xl font-black text-red-400 mt-1"><?= $kpi['alerts']; ?></div></div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <a href="<?= e(app_url('admin/users.php' . $as_param)); ?>" class="glass-card rounded-2xl p-5 hover:border-gold-500/60 transition space-y-1.5">
            <i class="fa-solid fa-user-shield text-2xl text-gold-400"></i>
            <h3 class="text-sm font-black text-white">Manage All Team Roles</h3>
            <p class="text-stone-400">Create, activate, edit, or delete Super Admin, Admin, and Staff accounts.</p>
        </a>
        <a href="<?= e(app_url('admin/payments.php' . $as_param)); ?>" class="glass-card rounded-2xl p-5 hover:border-gold-500/60 transition space-y-1.5">
            <i class="fa-solid fa-indian-rupee-sign text-2xl text-emerald-400"></i>
            <h3 class="text-sm font-black text-white">Payments &amp; UTR Ledger</h3>
            <p class="text-stone-400">Inspect verified UPI transactions and reconcile COD collections.</p>
        </a>
        <a href="<?= e(app_url('admin/security_logs.php' . $as_param)); ?>" class="glass-card rounded-2xl p-5 hover:border-gold-500/60 transition space-y-1.5">
            <i class="fa-solid fa-shield-halved text-2xl text-red-400"></i>
            <h3 class="text-sm font-black text-white">Security &amp; Login History</h3>
            <p class="text-stone-400">Audit lockouts, failed OTP events, and browser session timestamps.</p>
        </a>
    </div>
</div>

<?php render_admin_footer(); ?>
