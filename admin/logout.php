<?php
/**
 * admin/logout.php
 * Tables used: `login_history`, `activity_logs`
 * Logs out the requested role session (preserving other concurrent tabs) and closes its `login_history` record.
 */
require_once __DIR__ . '/../config/app.php';

$target_role = trim((string)($_GET['role'] ?? ''));
if ($target_role === '') {
    $target_role = sync_role_session_context() ?: '';
}

if ($target_role !== '' && isset($_SESSION['role_sessions'][$target_role])) {
    hydrate_role_session_context($target_role);
    log_activity('Logout', "User {$_SESSION['admin_user']} ({$target_role}) signed out");
    log_logout_history($target_role);
    unset($_SESSION['role_sessions'][$target_role]);
}

clear_active_role_context_globals();

if (empty($_SESSION['role_sessions'])) {
    $_SESSION = [];
    @setcookie('rkm_active_role', '', time() - 42000, '/');
    session_destroy();
}

header("Location: login.php?error=logged_out&logged_out_role=" . urlencode($target_role));
exit();
