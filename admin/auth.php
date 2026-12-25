<?php
/**
 * admin/auth.php
 * Tables used: `admin_users`, `login_history`, `activity_logs`, `security_logs`
 * Enforces authentication, 30-minute per-role inactivity timeout, IP/UA hijack protection,
 * and RBAC role guards (`owner`, `super_admin`, `admin`, `staff`).
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/admin_layout.php';

$requested_role_hint = trim((string)($_GET['as_role'] ?? $_POST['as_role'] ?? ''));
sync_role_session_context();

if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    $login_url = app_url('admin/login.php');
    if ($requested_role_hint !== '') {
        $login_url .= '?error=session_ended&logged_out_role=' . urlencode($requested_role_hint);
    }
    header("Location: " . $login_url);
    exit();
}

$active_role = $_SESSION['admin_role'] ?? 'staff';

// 1. 30-Minute Per-Role Inactivity Auto-Logout
$inactivity_limit = 1800;
$role_last_activity = $_SESSION['role_sessions'][$active_role]['last_activity'] ?? ($_SESSION['last_activity'] ?? time());
if (time() - $role_last_activity > $inactivity_limit) {
    log_activity('Auto Logout', "Role '{$active_role}' timed out after 30 minutes of inactivity");
    log_logout_history($active_role);
    unset($_SESSION['role_sessions'][$active_role]);
    clear_active_role_context_globals();

    if (empty($_SESSION['role_sessions'])) {
        $_SESSION = [];
        @setcookie('rkm_active_role', '', time() - 42000, '/');
        session_destroy();
    }
    header("Location: " . app_url('admin/login.php?error=timeout&logged_out_role=' . urlencode($active_role)));
    exit();
}

$now = time();
$_SESSION['last_activity'] = $now;
if (isset($_SESSION['role_sessions'][$active_role])) {
    $_SESSION['role_sessions'][$active_role]['last_activity'] = $now;
}

// 2. Per-Role Session Hijack Protection (IP + User-Agent check)
$current_ip = get_client_ip();
$current_ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
$stored_ip = $_SESSION['role_sessions'][$active_role]['user_ip'] ?? null;
$stored_ua = $_SESSION['role_sessions'][$active_role]['user_agent'] ?? null;

if ($stored_ip && $stored_ua && ($stored_ip !== $current_ip || $stored_ua !== $current_ua)) {
    log_security('Session Hijack Detected', 'Critical', "IP/UA mismatch for role {$active_role}: {$stored_ip} -> {$current_ip}", $_SESSION['admin_user'] ?? '');
    log_logout_history($active_role);
    unset($_SESSION['role_sessions'][$active_role]);
    clear_active_role_context_globals();
    header("Location: " . app_url('admin/login.php?error=hijack&logged_out_role=' . urlencode($active_role)));
    exit();
}

function render_access_denied($required_label = 'Higher Authority') {
    http_response_code(403);
    render_admin_header('Access Denied', '');
    $role = $_SESSION['admin_role'] ?? 'staff';
    echo '<div class="max-w-xl mx-auto my-12 glass-card rounded-3xl p-8 text-center space-y-5 border border-red-500/40">';
    echo '<div class="w-16 h-16 rounded-2xl bg-red-500/15 border border-red-500/40 text-red-400 flex items-center justify-center mx-auto text-3xl"><i class="fa-solid fa-shield-halved"></i></div>';
    echo '<h2 class="text-2xl font-black text-white">Access Denied (403 Forbidden)</h2>';
    echo '<p class="text-xs text-stone-400 leading-relaxed">This module is restricted to <strong class="text-white">' . e($required_label) . '</strong>. Your active role is <strong class="text-gold-400">' . e(get_role_display_name($role)) . '</strong>.</p>';
    echo '<a href="' . e(app_url('admin/index.php?as_role=' . urlencode($role))) . '" class="gold-btn px-6 py-3 text-xs inline-flex items-center gap-2"><i class="fa-solid fa-arrow-left"></i><span>Return to Dashboard</span></a>';
    echo '</div>';
    render_admin_footer(0);
    exit();
}

function require_owner() {
    if (!is_owner()) {
        log_security('Unauthorized Access Attempt', 'High', 'Non-owner attempted to access Farm Owner module', $_SESSION['admin_user'] ?? '');
        render_access_denied('Farm Owner (Highest Authority)');
    }
}

function require_super_admin() {
    if (!is_super_admin()) {
        log_security('Unauthorized Access Attempt', 'Medium', 'Attempted to access Super Admin module', $_SESSION['admin_user'] ?? '');
        render_access_denied('Super Admin or Farm Owner');
    }
}

function require_admin() {
    if (!is_admin()) {
        log_security('Unauthorized Access Attempt', 'Low', 'Staff attempted to access Admin module', $_SESSION['admin_user'] ?? '');
        render_access_denied('Administrator or above');
    }
}
