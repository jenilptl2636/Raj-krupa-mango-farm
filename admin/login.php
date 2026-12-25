<?php
/**
 * admin/login.php
 * Tables used: `admin_users`, `login_attempts`, `login_history`, `password_reset_otps`, `activity_logs`, `security_logs`
 * Enterprise Dark + Gold 2FA Authentication Portal with Email/Phone/Username login,
 * 6-digit OTP verification, Forgot Password / Username recovery, Rate-Limit Lockout, and Multi-Tab Role Sessions.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/otp_gateway.php';

$conn = get_db_connection();
$active_sessions = $_SESSION['role_sessions'] ?? [];
$error_msg = '';
$success_msg = '';
$mode = $_GET['mode'] ?? 'login';
$step = $_GET['step'] ?? '1';

// Dev-only rate limit unlock
if (isset($_GET['unlock']) && is_local_dev_env() && $conn) {
    mysqli_query($conn, "TRUNCATE TABLE `login_attempts`");
    mysqli_query($conn, "UPDATE `admin_users` SET `failed_login_attempts` = 0, `lockout_until` = NULL");
    $success_msg = 'Lockout cleared for local testing. You may sign in now.';
}

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'timeout') $error_msg = 'Session expired due to 30 minutes of inactivity. Please sign in again.';
    elseif ($_GET['error'] === 'hijack') $error_msg = 'Security Alert: Network/browser mismatch detected. Please re-authenticate.';
    elseif ($_GET['error'] === 'logged_out') $success_msg = 'Signed out cleanly.';
    elseif ($_GET['error'] === 'session_ended') $error_msg = 'That role session ended or was signed out.';
}

$is_otp_step = !empty($_SESSION['otp_pending']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid CSRF security token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $client_ip = get_client_ip();

        if ($action === 'cancel_otp') {
            unset($_SESSION['otp_pending'], $_SESSION['otp_user_id'], $_SESSION['otp_code_display'], $_SESSION['otp_user_email'], $_SESSION['otp_user_phone']);
            header("Location: login.php");
            exit();
        }

        if ($action === 'resend_otp' && $is_otp_step && $conn) {
            $uid = intval($_SESSION['otp_user_id'] ?? 0);
            $phone_to = trim((string)($_SESSION['otp_user_phone'] ?? ''));
            $rl = $phone_to !== '' ? check_otp_rate_limit($phone_to, $client_ip, 'admin_2fa') : ['allowed' => true];
            if (!$rl['allowed']) {
                $error_msg = 'Please wait ' . intval($rl['wait_seconds']) . ' seconds before requesting another OTP.';
            } else {
                $new_otp = strval(random_int(100000, 999999));
                $st = $conn->prepare("UPDATE `admin_users` SET `otp_code` = ?, `otp_expiry` = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE `id` = ? AND `status` = 'active'");
                if ($st) {
                    $st->bind_param('si', $new_otp, $uid);
                    $st->execute();
                    $st->close();
                }
                if ($phone_to !== '') {
                    record_otp_send($phone_to, $client_ip, 'admin_2fa');
                    $sms_res = dispatch_sms_otp($phone_to, $new_otp, 'Admin 2FA Login');
                } else {
                    $sms_res = ['sent' => false, 'mode' => 'local_fallback'];
                }
                $email_to = trim((string)($_SESSION['otp_user_email'] ?? ''));
                $email_res = (empty($sms_res['sent']) && $email_to !== '')
                    ? dispatch_email_otp($email_to, $new_otp, 'Admin 2FA Login')
                    : ['sent' => false];
                if (empty($sms_res['sent']) && empty($email_res['sent']) && ($sms_res['mode'] ?? '') === 'local_fallback' && is_local_dev_env()) {
                    $_SESSION['otp_code_display'] = $new_otp;
                } else {
                    unset($_SESSION['otp_code_display']);
                }
                $success_msg = !empty($sms_res['sent'])
                    ? 'A fresh 6-digit SMS OTP has been dispatched.'
                    : (!empty($email_res['sent']) ? 'A fresh 6-digit Email OTP backup has been dispatched.' : 'A fresh 6-digit OTP has been generated.');
            }
        }

        if ($action === 'verify_otp' && $is_otp_step) {
            $uid = intval($_SESSION['otp_user_id'] ?? 0);
            $otp = trim((string)($_POST['otp_code'] ?? ''));

            if (!preg_match('/^\d{6}$/', $otp)) {
                $error_msg = 'Please enter the 6-digit OTP code.';
            } elseif (!$conn) {
                $error_msg = 'Database connection unavailable.';
            } else {
                $st = $conn->prepare("SELECT * FROM `admin_users` WHERE `id` = ? AND `status` = 'active' AND `otp_code` = ? AND `otp_expiry` >= NOW() LIMIT 1");
                $st->bind_param('is', $uid, $otp);
                $st->execute();
                $user_data = $st->get_result()->fetch_assoc();
                $st->close();

                if ($user_data) {
                    $clr = $conn->prepare("UPDATE `admin_users` SET `otp_code` = NULL, `otp_expiry` = NULL, `last_login` = NOW(), `failed_login_attempts` = 0 WHERE `id` = ?");
                    $clr->bind_param('i', $user_data['id']);
                    $clr->execute();
                    $clr->close();

                    unset($_SESSION['otp_pending'], $_SESSION['otp_user_id'], $_SESSION['otp_code_display'], $_SESSION['otp_user_email'], $_SESSION['otp_user_phone']);

                    $hid = log_login_history($user_data['id'], $user_data['username'], $user_data['role'], 'Success', 'Verified');
                    register_role_session($user_data, $hid);
                    log_activity('2FA Login Success', "User {$user_data['username']} ({$user_data['role']}) authenticated successfully");

                    if ($user_data['role'] === 'owner') {
                        header("Location: " . app_url('owner/index.php?as_role=owner'));
                    } elseif ($user_data['role'] === 'staff') {
                        header("Location: " . app_url('staff/index.php?as_role=staff'));
                    } else {
                        header("Location: index.php?as_role=" . urlencode($user_data['role']));
                    }
                    exit();
                } else {
                    $error_msg = 'Invalid or expired OTP code!';
                    log_security('Invalid OTP Attempt', 'Medium', "Invalid 2FA OTP entered for User ID: {$uid}", $_SESSION['otp_user_email'] ?? '');
                }
            }
        }

        if ($action === 'login_credentials') {
            $login_id = trim((string)($_POST['login_id'] ?? ''));
            $password = trim((string)($_POST['password'] ?? ''));

            if ($login_id === '' || $password === '') {
                $error_msg = 'Please enter your username/email/mobile and password.';
            } elseif (!$conn) {
                $error_msg = 'Database connection offline.';
            } elseif (is_login_locked($client_ip, $login_id)) {
                $error_msg = 'Access locked for 15 minutes due to 5 failed attempts.';
                if (is_local_dev_env()) {
                    $error_msg .= ' <a href="login.php?unlock=1" class="text-gold-400 underline font-bold ml-1">Unlock Now</a>';
                }
                log_security('Rate Limit Lockout', 'High', "Locked out IP: {$client_ip} attempting ID: {$login_id}", $login_id);
            } else {
                $clean_phone = preg_replace('/\D/', '', $login_id);
                $stmt = $conn->prepare("SELECT * FROM `admin_users` WHERE (`email` = ? OR `phone` = ? OR `phone` = ? OR `username` = ?) AND `status` = 'active'");
                $stmt->bind_param('ssss', $login_id, $login_id, $clean_phone, $login_id);
                $stmt->execute();
                $res = $stmt->get_result();
                $matched = null;
                while ($row = $res->fetch_assoc()) {
                    if (password_verify($password, $row['password'])) {
                        $matched = $row;
                        break;
                    }
                }
                $stmt->close();

                if ($matched) {
                    clear_failed_logins($client_ip, $login_id);
                    $otp_code = strval(random_int(100000, 999999));

                    $u_otp = $conn->prepare("UPDATE `admin_users` SET `otp_code` = ?, `otp_expiry` = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE `id` = ?");
                    $u_otp->bind_param('si', $otp_code, $matched['id']);
                    $u_otp->execute();
                    $u_otp->close();

                    $sms_res = ['sent' => false, 'mode' => 'local_fallback'];
                    if (!empty($matched['phone'])) {
                        record_otp_send($matched['phone'], $client_ip, 'admin_2fa');
                        $sms_res = dispatch_sms_otp($matched['phone'], $otp_code, 'Admin 2FA Login');
                    }
                    $email_res = (empty($sms_res['sent']) && !empty($matched['email']))
                        ? dispatch_email_otp($matched['email'], $otp_code, 'Admin 2FA Login')
                        : ['sent' => false];

                    $_SESSION['otp_pending'] = true;
                    $_SESSION['otp_user_id'] = $matched['id'];
                    $_SESSION['otp_user_name'] = $matched['name'];
                    $_SESSION['otp_user_email'] = $matched['email'];
                    $_SESSION['otp_user_phone'] = $matched['phone'];
                    if (empty($sms_res['sent']) && empty($email_res['sent']) && ($sms_res['mode'] ?? '') === 'local_fallback' && is_local_dev_env()) {
                        $_SESSION['otp_code_display'] = $otp_code;
                    } else {
                        unset($_SESSION['otp_code_display']);
                    }

                    log_activity('2FA Requested', "OTP dispatched (SMS/Email backup) for user {$matched['username']}");
                    header("Location: login.php");
                    exit();
                } else {
                    record_failed_login($client_ip, $login_id);
                    log_security('Failed Login Attempt', 'Medium', "Incorrect credentials for ID: {$login_id}", $login_id);
                    $error_msg = 'Invalid credentials or inactive account.';
                }
            }
        }

        // Forgot Password Flow (`password_reset_otps`)
        if ($action === 'forgot_pwd_request' && $conn) {
            $id_input = trim((string)($_POST['username'] ?? ''));
            $st = $conn->prepare("SELECT * FROM `admin_users` WHERE (`username` = ? OR `email` = ? OR `phone` = ?) AND `status` = 'active' LIMIT 1");
            $st->bind_param('sss', $id_input, $id_input, $id_input);
            $st->execute();
            $target = $st->get_result()->fetch_assoc();
            $st->close();

            if ($target) {
                $r_otp = strval(random_int(100000, 999999));
                $contact = $target['phone'] ?: $target['email'];
                $del = $conn->prepare("DELETE FROM `password_reset_otps` WHERE `user_id` = ?");
                $del->bind_param('i', $target['id']);
                $del->execute();
                $del->close();

                $ins = $conn->prepare("INSERT INTO `password_reset_otps` (`user_id`, `username`, `contact`, `otp_code`, `expires_at`) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))");
                $ins->bind_param('isss', $target['id'], $target['username'], $contact, $r_otp);
                $ins->execute();
                $ins->close();

                $sms_res = ['sent' => false, 'mode' => 'local_fallback'];
                if (!empty($target['phone'])) {
                    record_otp_send($target['phone'], $client_ip, 'admin_pwd_reset');
                    $sms_res = dispatch_sms_otp($target['phone'], $r_otp, 'Admin Password Reset');
                }
                $email_res = (empty($sms_res['sent']) && !empty($target['email']))
                    ? dispatch_email_otp($target['email'], $r_otp, 'Admin Password Reset')
                    : ['sent' => false];

                $_SESSION['pwd_reset'] = [
                    'user_id' => $target['id'],
                    'username' => $target['username'],
                    'otp_display' => (empty($sms_res['sent']) && empty($email_res['sent']) && ($sms_res['mode'] ?? '') === 'local_fallback' && is_local_dev_env()) ? $r_otp : null,
                    'verified' => false
                ];
                header("Location: login.php?mode=forgot_password&step=2");
                exit();
            } else {
                $error_msg = 'No active account found matching that ID.';
            }
        }

        if ($action === 'forgot_pwd_verify' && $conn) {
            $otp = trim((string)($_POST['reset_otp'] ?? ''));
            $sess = $_SESSION['pwd_reset'] ?? null;
            if ($sess && $otp !== '') {
                $chk = $conn->prepare("SELECT `id` FROM `password_reset_otps` WHERE `user_id` = ? AND `otp_code` = ? AND `expires_at` >= NOW() LIMIT 1");
                $chk->bind_param('is', $sess['user_id'], $otp);
                $chk->execute();
                $ok = $chk->get_result()->fetch_assoc();
                $chk->close();
                if ($ok) {
                    $up = $conn->prepare("UPDATE `password_reset_otps` SET `is_verified` = 1 WHERE `id` = ?");
                    $up->bind_param('i', $ok['id']);
                    $up->execute();
                    $up->close();
                    $_SESSION['pwd_reset']['verified'] = true;
                    header("Location: login.php?mode=forgot_password&step=3");
                    exit();
                }
            }
            $error_msg = 'Invalid or expired reset OTP.';
        }

        if ($action === 'forgot_pwd_update' && $conn) {
            $sess = $_SESSION['pwd_reset'] ?? null;
            $np = trim((string)($_POST['new_password'] ?? ''));
            $cp = trim((string)($_POST['confirm_password'] ?? ''));
            if (!$sess || empty($sess['verified'])) {
                $error_msg = 'Unauthorized reset session.';
            } elseif (strlen($np) < 6 || $np !== $cp) {
                $error_msg = 'Passwords must match and be at least 6 characters.';
            } else {
                $hash = password_hash($np, PASSWORD_BCRYPT);
                $up = $conn->prepare("UPDATE `admin_users` SET `password` = ?, `failed_login_attempts` = 0, `lockout_until` = NULL WHERE `id` = ?");
                $up->bind_param('si', $hash, $sess['user_id']);
                $up->execute();
                $up->close();
                log_security('Password Reset Complete', 'Medium', "Password reset completed for {$sess['username']}", $sess['username']);
                unset($_SESSION['pwd_reset']);
                $success_msg = 'Password updated successfully! Sign in with your new password.';
                $mode = 'login';
            }
        }

        if ($action === 'recover_username_request' && $conn) {
            $contact = trim((string)($_POST['contact'] ?? ''));
            $cp = preg_replace('/\D/', '', $contact);
            $st = $conn->prepare("SELECT `username`, `role`, `email`, `phone` FROM `admin_users` WHERE (`email` = ? OR `phone` = ? OR `phone` = ?) AND `status` = 'active' LIMIT 1");
            $st->bind_param('sss', $contact, $contact, $cp);
            $st->execute();
            $fu = $st->get_result()->fetch_assoc();
            $st->close();
            if ($fu) {
                $rec_otp = strval(random_int(100000, 999999));
                $sms_rec = !empty($fu['phone']) ? dispatch_sms_otp($fu['phone'], $rec_otp, 'Username Recovery') : ['sent' => false, 'mode' => 'local_fallback'];
                $email_rec = (empty($sms_rec['sent']) && !empty($fu['email'])) ? dispatch_email_otp($fu['email'], $rec_otp, 'Username Recovery') : ['sent' => false];
                $_SESSION['username_recovery'] = [
                    'username' => $fu['username'],
                    'role' => $fu['role'],
                    'otp_hash' => hash('sha256', $rec_otp),
                    'expires_at' => time() + 600,
                    'otp_display' => (empty($sms_rec['sent']) && empty($email_rec['sent']) && is_local_dev_env()) ? $rec_otp : null,
                    'verified' => false
                ];
                header("Location: login.php?mode=forgot_username&step=2");
                exit();
            } else {
                $error_msg = 'No active account found matching that email/phone.';
            }
        }

        if ($action === 'recover_username_verify') {
            $otp = trim((string)($_POST['recovery_otp'] ?? ''));
            $sess = $_SESSION['username_recovery'] ?? null;
            if ($sess && !empty($sess['otp_hash']) && time() <= intval($sess['expires_at']) && hash_equals($sess['otp_hash'], hash('sha256', $otp))) {
                $_SESSION['username_recovery']['verified'] = true;
                unset($_SESSION['username_recovery']['otp_hash'], $_SESSION['username_recovery']['otp_display']);
                header("Location: login.php?mode=forgot_username&step=3");
                exit();
            } else {
                $error_msg = 'Invalid or expired OTP code.';
            }
        }
    }
}

$logo_url = resolve_media_url(get_setting_value('logo_url', '', $conn), 'logo');
?>
<!DOCTYPE html>
<html lang="en" class="h-full dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enterprise 2FA Login | Raj Krupa Mango Farm</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class', theme: { extend: { colors: { gold: { 300: '#FCD34D', 400: '#FFD54F', 500: '#F5A000' }, onyx: { 800: '#222222', 850: '#1C1C1C', 900: '#141414', 950: '#090909' } } } } };</script>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')); ?>">
</head>
<body class="rkm-dark min-h-full flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-md space-y-6">
        <div class="text-center">
            <img src="<?= e($logo_url); ?>" alt="Logo" class="h-16 w-16 rounded-2xl mx-auto bg-onyx-900 border border-gold-500/40 p-1.5 object-contain mb-3"
                 onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/logo-placeholder.svg')); ?>';">
            <h1 class="text-2xl font-black text-white">Raj Krupa Mango Farm</h1>
            <p class="text-[11px] font-bold text-gold-400 uppercase tracking-widest mt-1">Enterprise 2FA Security Portal</p>
        </div>

        <div class="glass-card rounded-3xl p-6 sm:p-8 space-y-5">
            <?php if ($error_msg !== ''): ?>
                <div class="p-3.5 rounded-2xl bg-red-950/80 border border-red-600/50 text-red-200 text-xs flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-exclamation text-red-400 mt-0.5"></i>
                    <div><?= $error_msg; ?></div>
                </div>
            <?php endif; ?>
            <?php if ($success_msg !== ''): ?>
                <div class="p-3.5 rounded-2xl bg-emerald-950/80 border border-emerald-600/50 text-emerald-200 text-xs flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-400 mt-0.5"></i>
                    <div><?= e($success_msg); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($mode === 'login' && $is_otp_step): ?>
                <div class="text-center space-y-2">
                    <h2 class="text-lg font-bold text-white">Two-Factor Verification</h2>
                    <p class="text-xs text-stone-400">OTP sent to <strong class="text-gold-300"><?= e($_SESSION['otp_user_email'] ?? ''); ?></strong> / <strong class="text-gold-300"><?= e($_SESSION['otp_user_phone'] ?? ''); ?></strong></p>
                    <?php if (is_local_dev_env() && !empty($_SESSION['otp_code_display'])): ?>
                        <div class="inline-block px-4 py-2 rounded-xl bg-onyx-900 border border-gold-500/40">
                            <span class="block text-[10px] text-stone-400">Local Dev OTP</span>
                            <strong class="text-xl font-mono text-gold-400 tracking-widest"><?= e($_SESSION['otp_code_display']); ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
                <form method="POST" action="login.php" class="space-y-4">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="verify_otp">
                    <input type="text" name="otp_code" maxlength="6" required autofocus placeholder="Enter 6-Digit OTP"
                           class="rkm-input w-full py-3.5 text-center text-2xl font-mono tracking-[0.45em]">
                    <button type="submit" class="gold-btn w-full py-3.5 text-xs uppercase tracking-wider">Verify &amp; Open Panel</button>
                </form>
                <div class="flex justify-between text-xs pt-3 border-t border-stone-800">
                    <form method="POST" action="login.php"><?= csrf_field(); ?><input type="hidden" name="action" value="resend_otp"><button type="submit" class="text-gold-400 font-bold">Resend OTP</button></form>
                    <form method="POST" action="login.php"><?= csrf_field(); ?><input type="hidden" name="action" value="cancel_otp"><button type="submit" class="text-stone-400 hover:text-white">&larr; Back</button></form>
                </div>

            <?php elseif ($mode === 'forgot_password'): ?>
                <h2 class="text-lg font-bold text-white text-center">Password Recovery</h2>
                <?php if ($step === '1'): ?>
                    <form method="POST" action="login.php?mode=forgot_password&step=1" class="space-y-4">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="forgot_pwd_request">
                        <input type="text" name="username" required placeholder="Username / Email / Mobile" class="rkm-input w-full px-4 py-3 text-sm">
                        <button type="submit" class="gold-btn w-full py-3 text-xs uppercase">Send Reset OTP</button>
                    </form>
                <?php elseif ($step === '2'): ?>
                    <?php if (is_local_dev_env() && !empty($_SESSION['pwd_reset']['otp_display'])): ?>
                        <div class="p-2.5 rounded-xl bg-onyx-900 border border-gold-500/30 text-center text-xs">Local Dev OTP: <strong class="text-gold-400 font-mono text-base"><?= e($_SESSION['pwd_reset']['otp_display']); ?></strong></div>
                    <?php endif; ?>
                    <form method="POST" action="login.php?mode=forgot_password&step=2" class="space-y-4">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="forgot_pwd_verify">
                        <input type="text" name="reset_otp" maxlength="6" required placeholder="Enter 6-Digit Reset OTP" class="rkm-input w-full py-3 text-center text-xl font-mono tracking-widest">
                        <button type="submit" class="gold-btn w-full py-3 text-xs uppercase">Verify OTP</button>
                    </form>
                <?php else: ?>
                    <form method="POST" action="login.php?mode=forgot_password&step=3" class="space-y-4">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="forgot_pwd_update">
                        <input type="password" name="new_password" required minlength="6" placeholder="New Password (min 6 chars)" class="rkm-input w-full px-4 py-3 text-sm">
                        <input type="password" name="confirm_password" required minlength="6" placeholder="Confirm New Password" class="rkm-input w-full px-4 py-3 text-sm">
                        <button type="submit" class="gold-btn w-full py-3 text-xs uppercase">Update Password</button>
                    </form>
                <?php endif; ?>
                <div class="text-center text-xs"><a href="login.php" class="text-gold-400 font-bold">&larr; Back to Login</a></div>

            <?php elseif ($mode === 'forgot_username'): ?>
                <h2 class="text-lg font-bold text-white text-center">Recover Username</h2>
                <?php if ($step === '1'): ?>
                    <form method="POST" action="login.php?mode=forgot_username&step=1" class="space-y-4">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="recover_username_request">
                        <input type="text" name="contact" required placeholder="Registered Email or Mobile Number" class="rkm-input w-full px-4 py-3 text-sm">
                        <button type="submit" class="gold-btn w-full py-3 text-xs uppercase">Send OTP</button>
                    </form>
                <?php elseif ($step === '2'): ?>
                    <?php if (is_local_dev_env() && !empty($_SESSION['username_recovery']['otp_display'])): ?>
                        <div class="p-2.5 rounded-xl bg-onyx-900 border border-gold-500/30 text-center text-xs">Local Dev OTP: <strong class="text-gold-400 font-mono text-base"><?= e($_SESSION['username_recovery']['otp_display']); ?></strong></div>
                    <?php endif; ?>
                    <form method="POST" action="login.php?mode=forgot_username&step=2" class="space-y-4">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="recover_username_verify">
                        <input type="text" name="recovery_otp" maxlength="6" required placeholder="Enter 6-Digit OTP" class="rkm-input w-full py-3 text-center text-xl font-mono tracking-widest">
                        <button type="submit" class="gold-btn w-full py-3 text-xs uppercase">Reveal Username</button>
                    </form>
                <?php else: ?>
                    <div class="p-4 rounded-2xl bg-onyx-900 border border-gold-500/40 text-center space-y-2">
                        <div class="text-xs text-stone-400">Your Username:</div>
                        <div class="text-2xl font-mono font-black text-gold-400"><?= e($_SESSION['username_recovery']['username'] ?? ''); ?></div>
                        <div class="text-xs text-stone-300">Role: <strong><?= e(get_role_display_name($_SESSION['username_recovery']['role'] ?? 'staff')); ?></strong></div>
                    </div>
                <?php endif; ?>
                <div class="text-center text-xs"><a href="login.php" class="text-gold-400 font-bold">&larr; Back to Login</a></div>

            <?php else: ?>
                <?php if (!empty($active_sessions)): ?>
                    <div class="p-3 rounded-2xl bg-onyx-900 border border-gold-500/30 space-y-2 text-xs">
                        <div class="text-[10px] font-bold text-gold-400 uppercase tracking-wider">Active Sessions in Browser</div>
                        <?php foreach ($active_sessions as $rk => $rv):
                            $dest = ($rk === 'owner') ? app_url('owner/index.php?as_role=owner') : (($rk === 'staff') ? app_url('staff/index.php?as_role=staff') : app_url('admin/index.php?as_role=' . urlencode($rk)));
                        ?>
                            <div class="flex items-center justify-between bg-onyx-950 px-3 py-2 rounded-xl border border-stone-800">
                                <div><strong class="text-white"><?= e($rv['admin_name']); ?></strong> <span class="text-gold-400 text-[10px] uppercase ml-1">(<?= e(get_role_display_name($rk)); ?>)</span></div>
                                <div class="flex gap-1.5">
                                    <a href="<?= e($dest); ?>" class="px-2.5 py-1 rounded-lg bg-gold-500 text-onyx-950 font-bold text-[11px]">Open</a>
                                    <a href="logout.php?role=<?= urlencode($rk); ?>" class="px-2 py-1 rounded-lg bg-red-950 text-red-300 text-[11px]"><i class="fa-solid fa-power-off"></i></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="space-y-4 text-xs">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="login_credentials">
                    <div>
                        <label class="block font-bold text-stone-300 uppercase mb-1.5">Username / Email / Mobile</label>
                        <input type="text" name="login_id" required autofocus value="<?= e($_POST['login_id'] ?? ''); ?>"
                               placeholder="Enter email, mobile, or username" class="rkm-input w-full px-4 py-3 text-sm">
                    </div>
                    <div>
                        <div class="flex justify-between mb-1.5">
                            <label class="font-bold text-stone-300 uppercase">Password</label>
                            <a href="login.php?mode=forgot_password" class="text-gold-400 font-bold">Forgot Password?</a>
                        </div>
                        <div class="relative">
                            <input type="password" id="loginPassword" name="password" required placeholder="Enter password" class="rkm-input w-full px-4 py-3 pr-11 text-sm">
                            <button type="button" onclick="window.toggleInputPassword('loginPassword','pwdEye')" class="absolute inset-y-0 right-0 px-3.5 text-stone-400 hover:text-white">
                                <i id="pwdEye" class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="gold-btn w-full py-3.5 text-xs uppercase tracking-wider">Continue to OTP Verification</button>
                </form>

                <div class="flex justify-between text-xs text-stone-400 pt-3 border-t border-stone-800">
                    <a href="login.php?mode=forgot_username" class="hover:text-gold-300">Forgot Username?</a>
                    <a href="<?= e(app_url('index.php')); ?>" class="hover:text-white">Storefront &nearr;</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="<?= e(app_url('assets/js/admin.js')); ?>"></script>
</body>
</html>
