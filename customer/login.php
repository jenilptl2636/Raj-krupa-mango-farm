<?php
/**
 * customer/login.php
 * Tables used: `customers`, `customer_otps`, customer login and password audit tables
 * Enterprise Customer Authentication Portal:
 * 1. Existing Customer Login (Password OR OTP verification for legacy customers)
 * 2. New Customer Registration (OTP-verified + Bcrypt Password Hash)
 * 3. Forgot Password (SMS OTP + New Password & Confirmation)
 * Strictly EN/GU Isolated, Zero Admin links.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/notifications_helper.php';
$conn = get_db_connection();

if (is_customer_logged_in()) {
    $redir = trim((string)($_GET['redirect'] ?? ''));
    header("Location: " . ($redir !== '' && strpos($redir, '://') === false ? $redir : app_url('index.php')));
    exit();
}

$tab = trim((string)($_GET['tab'] ?? 'login'));
if (!in_array($tab, ['login', 'register', 'forgot'], true)) $tab = 'login';
$redirect_to = trim((string)($_GET['redirect'] ?? ($_POST['redirect'] ?? '')));
$err_en = '';
$err_gu = '';
$ok_en = '';
$ok_gu = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err_en = 'Invalid security token. Please refresh and try again.';
        $err_gu = 'અમાન્ય સુરક્ષા ટોકન. કૃપા કરીને પેજ રિફ્રેશ કરો.';
    } else {
        $action = $_POST['action'] ?? '';

        // 1. Existing Customer Password Login (or OTP login)
        if ($action === 'customer_login') {
            $login_id = trim((string)($_POST['login_id'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $otp_code = trim((string)($_POST['login_otp'] ?? ''));
            $timezone = trim((string)($_POST['timezone'] ?? ''));
            $clean_phone = preg_replace('/\D/', '', $login_id);
            if (strlen($clean_phone) > 10 && substr($clean_phone, 0, 2) === '91') $clean_phone = substr($clean_phone, 2);

            $stmt = $conn->prepare("SELECT * FROM `customers` WHERE (`phone` = ? OR `email` = ?) LIMIT 1");
            $stmt->bind_param('ss', $clean_phone, $login_id);
            $stmt->execute();
            $cust = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $lock_key = $cust ? (string)$cust['phone'] : ($clean_phone !== '' ? $clean_phone : $login_id);
            $client_ip = get_client_ip();

            $account_locked = $cust && !empty($cust['lockout_until']) && strtotime($cust['lockout_until']) > time();
            if (is_login_locked($client_ip, $lock_key) || $account_locked) {
                log_customer_login_attempt($cust ? intval($cust['id']) : null, $login_id, 'password', 'blocked', $timezone);
                $err_en = 'Sign-in is locked for 15 minutes after 5 failed attempts. Please try again later.';
                $err_gu = '૫ ખોટા પ્રયાસો પછી લોગિન ૧૫ મિનિટ માટે બંધ છે. કૃપા કરીને પછી ફરી પ્રયાસ કરો.';
                log_security('Rate Limit Lockout', 'High', "Customer sign-in lockout for {$lock_key}", $lock_key);
            } elseif (!$cust) {
                record_failed_login($client_ip, $lock_key);
                log_customer_login_attempt(null, $login_id, 'password', 'failed', $timezone);
                log_security('Failed Customer Login', 'Medium', "No customer account found for {$lock_key}", $lock_key);
                $err_en = 'No customer account found with this phone or email. Please Register as a New Customer.';
                $err_gu = 'આ નંબર કે ઈમેઈલ સાથે કોઈ ખાતું મળ્યું નથી. કૃપા કરીને નવું રજીસ્ટ્રેશન કરો.';
            } elseif ($cust['status'] === 'blocked') {
                log_customer_login_attempt(intval($cust['id']), $login_id, 'password', 'blocked', $timezone);
                $err_en = 'Your customer account is blocked. Contact farm support (+91-9904200283).';
                $err_gu = 'તમારું ખાતું બ્લોક થયેલ છે. ફાર્મ સપોર્ટનો સંપર્ક કરો.';
            } elseif (intval($cust['force_password_reset'] ?? 0) === 1) {
                log_customer_login_attempt(intval($cust['id']), $login_id, 'password', 'blocked', $timezone);
                $err_en = 'A password reset is required. Use Forgot Password and verify your registered mobile with OTP.';
                $err_gu = 'પાસવર્ડ રીસેટ જરૂરી છે. Forgot Password દ્વારા રજીસ્ટર્ડ મોબાઈલ OTP ચકાસો.';
            } else {
                $authed = false;
                if ($password !== '' && !empty($cust['password']) && password_verify($password, $cust['password'])) {
                    $authed = true;
                    $login_method = 'password';
                } elseif ($otp_code !== '' && preg_match('/^\d{6}$/', $otp_code)) {
                    $otp_hash = hash('sha256', $otp_code);
                    $oc = $conn->prepare("SELECT `id` FROM `customer_otps` WHERE `phone` = ? AND `otp_hash` = ? AND `action_type` = 'customer_login' AND `expires_at` >= NOW() AND `is_verified` = 0 ORDER BY `id` DESC LIMIT 1");
                    $oc->bind_param('ss', $cust['phone'], $otp_hash);
                    $oc->execute();
                    $orow = $oc->get_result()->fetch_assoc();
                    $oc->close();
                    if ($orow) {
                        $mark = $conn->prepare("UPDATE `customer_otps` SET `is_verified` = 1 WHERE `id` = ? AND `is_verified` = 0");
                        if ($mark) {
                            $otp_id = intval($orow['id']);
                            $mark->bind_param('i', $otp_id);
                            $authed = $mark->execute() && $mark->affected_rows === 1;
                            $mark->close();
                            if ($authed) {
                                $otp_session = $_SESSION['customer_otp_' . $cust['phone']] ?? [];
                                $otp_channel = (string)($otp_session['channel'] ?? 'sms');
                                log_customer_otp_event($cust['phone'], 'customer_login', $otp_channel, 'verified');
                                $login_method = $otp_channel === 'email' ? 'email_otp' : 'sms_otp';
                            }
                        }
                    }
                }

                if ($authed) {
                    clear_failed_logins($client_ip, $lock_key);
                    if (!login_customer_session($cust, $login_method, $timezone)) {
                        $err_en = 'Sign-in could not be completed because the secure login record was not saved. Please try again.';
                        $err_gu = 'સુરક્ષિત લોગિન નોંધ સાચવી ન શકાતા લોગિન થઈ શક્યું નથી. કૃપા કરીને ફરી પ્રયાસ કરો.';
                    } else {
                        unset($_SESSION['customer_otp_' . $cust['phone']]);
                        $dest = ($redirect_to !== '' && strpos($redirect_to, '://') === false && $redirect_to[0] === '/') ? $redirect_to : app_url('index.php');
                        header("Location: " . $dest);
                        exit();
                    }
                } else {
                    record_failed_login($client_ip, $lock_key);
                    log_customer_login_attempt(intval($cust['id']), $login_id, $otp_code !== '' ? 'sms_otp' : 'password', 'failed', $timezone);
                    record_customer_failed_attempt(intval($cust['id']));
                    log_security('Failed Customer Login', 'Medium', "Incorrect customer credentials for {$lock_key}", $lock_key);
                    $err_en = empty($cust['password'])
                        ? 'Your legacy account has no password yet. Please verify with SMS OTP or use Forgot Password to set a password.'
                        : 'Invalid password or OTP code.';
                    $err_gu = empty($cust['password'])
                        ? 'તમારા જૂના ખાતામાં પાસવર્ડ સેટ નથી. OTP વડે લોગિન કરો અથવા નવો પાસવર્ડ સેટ કરો.'
                        : 'ખોટો પાસવર્ડ અથવા OTP કોડ.';
                }
            }
        }

        // 2. New Customer Registration (Requires Verified Phone OTP)
        if ($action === 'customer_register') {
            $tab = 'register';
            $name = trim((string)($_POST['name'] ?? ''));
            $phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
            if (strlen($phone) > 10 && substr($phone, 0, 2) === '91') $phone = substr($phone, 2);
            $email = trim((string)($_POST['email'] ?? ''));
            $city = trim((string)($_POST['city'] ?? ''));
            $pincode = trim((string)($_POST['pincode'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $pwd = (string)($_POST['password'] ?? '');
            $cpwd = (string)($_POST['confirm_password'] ?? '');

            $otp_session = $_SESSION['verified_phone_' . $phone] ?? [];
            $otp_ok = ($otp_session['action_type'] ?? '') === 'customer_register' && (time() - intval($otp_session['timestamp'] ?? 0)) <= 1800;

            if ($name === '' || strlen($phone) !== 10 || !preg_match('/^[6-9]\d{9}$/', $phone)) {
                $err_en = 'Valid full name and 10-digit Indian mobile number are required.';
                $err_gu = 'પૂરું નામ અને ૧૦ અંકનો સાચો મોબાઈલ નંબર ફરજિયાત છે.';
            } elseif (!$otp_ok) {
                $err_en = 'Please verify your mobile number with 6-digit SMS OTP before registering.';
                $err_gu = 'રજીસ્ટ્રેશન પહેલાં કૃપા કરીને મોબાઈલ નંબર OTP દ્વારા ચકાસો.';
            } elseif (strlen($pwd) < 6 || $pwd !== $cpwd) {
                $err_en = 'Password must be at least 6 characters and match confirmation.';
                $err_gu = 'પાસવર્ડ ઓછામાં ઓછા ૬ અક્ષરનો હોવો જોઈએ અને સરખો હોવો જોઈએ.';
            } else {
                $chk = $conn->prepare("SELECT `id`, `password`, `status` FROM `customers` WHERE `phone` = ? LIMIT 1");
                $chk->bind_param('s', $phone);
                $chk->execute();
                $existing = $chk->get_result()->fetch_assoc();
                $chk->close();

                $hash = password_hash($pwd, PASSWORD_BCRYPT);
                if ($existing && $existing['status'] === 'blocked') {
                    $err_en = 'This account is blocked. Contact farm support.';
                    $err_gu = 'આ ખાતું બ્લોક છે. ફાર્મ સપોર્ટનો સંપર્ક કરો.';
                } elseif ($existing && !empty($existing['password'])) {
                    $err_en = 'This mobile number is already registered. Please sign in or reset password.';
                    $err_gu = 'આ મોબાઈલ નંબર પહેલેથી જ રજીસ્ટર છે. કૃપા કરીને લોગિન કરો.';
                } elseif ($existing) {
                    // Upgrade legacy customer record with verified password
                    $up = $conn->prepare("UPDATE `customers` SET `name`=?, `email`=?, `password`=?, `city`=?, `pincode`=?, `address`=?, `is_verified`=1, `mobile_verified_at`=NOW(), `password_created_at`=NOW(), `password_changed_at`=NOW() WHERE `id`=?");
                    $up->bind_param('ssssssi', $name, $email, $hash, $city, $pincode, $address, $existing['id']);
                    $saved = $up->execute();
                    $up->close();
                    if (!$saved) {
                        $err_en = 'Could not complete registration. Please retry.';
                        $err_gu = 'રજીસ્ટ્રેશન પૂર્ણ થઈ શક્યું નથી. ફરી પ્રયાસ કરો.';
                    } else {
                        $cust = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM `customers` WHERE `id`=" . intval($existing['id'])));
                        unset($_SESSION['verified_phone_' . $phone]);
                        log_customer_password_event(intval($existing['id']), 'created');
                        if (!login_customer_session($cust, 'password', trim((string)($_POST['timezone'] ?? '')))) {
                            $err_en = 'Account created, but secure sign-in could not be recorded. Please sign in again.';
                            $err_gu = 'ખાતું બન્યું, પરંતુ સુરક્ષિત લોગિન નોંધાઈ શક્યું નથી. ફરી લોગિન કરો.';
                        } else {
                            log_customer_activity('registration', 'Legacy customer account upgraded with a password.', intval($existing['id']));
                            header("Location: " . app_url('index.php'));
                            exit();
                        }
                    }
                } else {
                    $ref_code = 'RKMF' . strval(random_int(1000, 9999));
                    $ins = $conn->prepare("INSERT INTO `customers` (`name`,`phone`,`email`,`password`,`city`,`pincode`,`address`,`referral_code`,`is_verified`,`mobile_verified_at`,`password_created_at`,`password_changed_at`) VALUES (?,?,?,?,?,?,?,?,1,NOW(),NOW(),NOW())");
                    $ins->bind_param('ssssssss', $name, $phone, $email, $hash, $city, $pincode, $address, $ref_code);
                    if ($ins->execute()) {
                        $cid = $ins->insert_id;
                        $ins->close();
                        $cust = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM `customers` WHERE `id`=" . intval($cid)));
                        unset($_SESSION['verified_phone_' . $phone]);
                        notify_customer_event('registration', ['name' => $name, 'phone' => $phone, 'email' => $email]);
                        log_customer_password_event($cid, 'created');
                        if (!login_customer_session($cust, 'password', trim((string)($_POST['timezone'] ?? '')))) {
                            $err_en = 'Account created, but secure sign-in could not be recorded. Please sign in again.';
                            $err_gu = 'ખાતું બન્યું, પરંતુ સુરક્ષિત લોગિન નોંધાઈ શક્યું નથી. ફરી લોગિન કરો.';
                        } else {
                            log_customer_activity('registration', 'Customer account registered.', $cid);
                            header("Location: " . app_url('index.php'));
                            exit();
                        }
                    } else {
                        $ins->close();
                        $err_en = 'Registration failed. Try again.';
                        $err_gu = 'રજીસ્ટ્રેશન નિષ્ફળ ગયું.';
                    }
                }
            }
        }

        // 3. Forgot Password (Verified SMS/Email OTP -> Reset Password by Mobile or Email)
        if ($action === 'customer_reset_pwd') {
            $tab = 'forgot';
            $contact_raw = trim((string)($_POST['phone'] ?? ''));
            $phone = preg_replace('/\D/', '', $contact_raw);
            if (strlen($phone) > 10 && substr($phone, 0, 2) === '91') $phone = substr($phone, 2);
            if (filter_var($contact_raw, FILTER_VALIDATE_EMAIL)) {
                $fl = $conn->prepare("SELECT `phone` FROM `customers` WHERE `email` = ? LIMIT 1");
                if ($fl) {
                    $fl->bind_param('s', $contact_raw);
                    $fl->execute();
                    $fr = $fl->get_result()->fetch_assoc();
                    $fl->close();
                    if ($fr) $phone = preg_replace('/\D/', '', (string)$fr['phone']);
                }
            }
            $pwd = (string)($_POST['new_password'] ?? '');
            $cpwd = (string)($_POST['confirm_password'] ?? '');

            $otp_session = $_SESSION['verified_phone_' . $phone] ?? [];
            $otp_ok = ($otp_session['action_type'] ?? '') === 'customer_reset' && (time() - intval($otp_session['timestamp'] ?? 0)) <= 1800;

            if (!$otp_ok) {
                $err_en = 'Verify your registered mobile OTP first before resetting password.';
                $err_gu = 'પાસવર્ડ બદલવા પહેલાં રજીસ્ટર્ડ મોબાઈલ OTP ચકાસો.';
            } elseif (strlen($pwd) < 6 || $pwd !== $cpwd) {
                $err_en = 'New password must be at least 6 characters and match confirmation.';
                $err_gu = 'નવો પાસવર્ડ ઓછામાં ઓછા ૬ અક્ષરનો અને સરખો હોવો જોઈએ.';
            } else {
                $hash = password_hash($pwd, PASSWORD_BCRYPT);
                $up = $conn->prepare("UPDATE `customers` SET `password` = ?, `password_created_at` = COALESCE(`password_created_at`, NOW()), `password_changed_at` = NOW(), `force_password_reset` = 0 WHERE `phone` = ?");
                $up->bind_param('ss', $hash, $phone);
                $updated = $up->execute();
                $aff = $up->affected_rows;
                $up->close();

                if ($updated && $aff === 1) {
                    unset($_SESSION['verified_phone_' . $phone]);
                    notify_customer_event('password_reset', ['phone' => $phone]);
                    $customer_lookup = $conn->prepare("SELECT `id` FROM `customers` WHERE `phone` = ? LIMIT 1");
                    $customer_lookup->bind_param('s', $phone);
                    $customer_lookup->execute();
                    $customer_row = $customer_lookup->get_result()->fetch_assoc();
                    $customer_lookup->close();
                    if ($customer_row) log_customer_password_event(intval($customer_row['id']), 'reset');
                    $tab = 'login';
                    $ok_en = 'Password reset successfully! Please sign in with your new password.';
                    $ok_gu = 'પાસવર્ડ સફળતાપૂર્વક બદલાઈ ગયો! હવે નવા પાસવર્ડથી લોગિન કરો.';
                } else {
                    $err_en = 'Could not update password.';
                    $err_gu = 'પાસવર્ડ અપડેટ થઈ શક્યો નથી.';
                }
            }
        }
    }
}

$page_title_en = 'Customer Account | Raj Krupa Mango Farm';
$active_nav = 'account';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="max-w-lg mx-auto w-full px-4 py-10 space-y-6">
    <div class="glass-card rounded-3xl p-6 sm:p-8 space-y-6">
        <div class="text-center space-y-1.5">
            <h1 class="text-2xl font-black text-white lang-el" data-en="Customer Account" data-gu="ગ્રાહક ખાતું">Customer Account</h1>
            <p class="text-xs text-stone-400 lang-el" data-en="Sign in to add mangoes to cart, save wishlist, checkout &amp; review orders" data-gu="કાર્ટ, વિશલિસ્ટ, ઓર્ડર અને રિવ્યુ માટે લોગિન કરો">Sign in to add mangoes to cart, save wishlist, checkout &amp; review orders</p>
        </div>

        <!-- Tabs -->
        <div class="grid grid-cols-3 gap-2 text-xs font-bold">
            <a href="?tab=login" class="py-2.5 text-center rounded-xl transition lang-el <?= $tab === 'login' ? 'bg-gold-500 text-onyx-950 font-black' : 'bg-onyx-900 text-stone-300'; ?>" data-en="Sign In" data-gu="લોગિન">Sign In</a>
            <a href="?tab=register" class="py-2.5 text-center rounded-xl transition lang-el <?= $tab === 'register' ? 'bg-gold-500 text-onyx-950 font-black' : 'bg-onyx-900 text-stone-300'; ?>" data-en="Register" data-gu="નવું ખાતું">Register</a>
            <a href="?tab=forgot" class="py-2.5 text-center rounded-xl transition lang-el <?= $tab === 'forgot' ? 'bg-gold-500 text-onyx-950 font-black' : 'bg-onyx-900 text-stone-300'; ?>" data-en="Forgot Pass" data-gu="પાસવર્ડ ભૂલ્યા">Forgot Pass</a>
        </div>

        <?php if ($err_en !== ''): ?>
            <div class="p-3.5 rounded-2xl bg-red-950/75 border border-red-600/50 text-red-200 text-xs lang-el" data-en="<?= e($err_en); ?>" data-gu="<?= e($err_gu); ?>"><?= e($err_en); ?></div>
        <?php endif; ?>
        <?php if ($ok_en !== ''): ?>
            <div class="p-3.5 rounded-2xl bg-emerald-950/75 border border-emerald-600/50 text-emerald-200 text-xs lang-el" data-en="<?= e($ok_en); ?>" data-gu="<?= e($ok_gu); ?>"><?= e($ok_en); ?></div>
        <?php endif; ?>

        <?php if ($tab === 'login'): ?>
            <form method="POST" action="login.php?tab=login" class="space-y-4 text-xs">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="customer_login">
                <input type="hidden" name="redirect" value="<?= e($redirect_to); ?>">
                <input type="hidden" name="timezone" value="">

                <div>
                    <label class="block font-bold text-stone-300 mb-1.5 lang-el" data-en="Mobile Number or Email *" data-gu="મોબાઈલ નંબર અથવા ઈમેઈલ *">Mobile Number or Email *</label>
                    <div class="flex gap-2">
                        <input type="text" id="custLoginId" name="login_id" required
                               data-ph-en="10-digit Mobile or Email" data-ph-gu="૧૦ અંકનો મોબાઈલ અથવા ઈમેઈલ"
                               placeholder="10-digit Mobile or Email" class="rkm-input flex-1 px-4 py-3 text-sm">
                        <button type="button" onclick="sendCustAuthOtp('custLoginId', 'customer_login', 'custLoginOtpBox', 'custLoginOtp')"
                                class="px-3.5 py-2 rounded-xl bg-onyx-850 border border-gold-500/40 text-gold-300 font-bold shrink-0 lang-el"
                                data-en="SMS OTP" data-gu="SMS OTP">SMS OTP</button>
                    </div>
                </div>

                <div id="custLoginOtpBox" class="hidden"></div>

                <div>
                    <label class="block font-bold text-stone-300 mb-1.5 lang-el" data-en="Password (or leave blank if logging in with OTP)" data-gu="પાસવર્ડ (અથવા નીચે OTP દાખલ કરો)">Password (or leave blank if logging in with OTP)</label>
                    <input type="password" name="password" data-ph-en="Enter your password" data-ph-gu="તમારો પાસવર્ડ લખો" placeholder="Enter your password" class="rkm-input w-full px-4 py-3 text-sm">
                </div>

                <div>
                    <label class="block font-bold text-stone-300 mb-1.5 lang-el" data-en="6-Digit SMS OTP (For OTP Sign-In / Existing Phone Accounts)" data-gu="૬ અંકનો SMS OTP (OTP લોગિન માટે)">6-Digit SMS OTP (For OTP Sign-In / Existing Phone Accounts)</label>
                    <input type="text" id="custLoginOtp" name="login_otp" maxlength="6" data-ph-en="6-digit OTP (Optional if using password)" data-ph-gu="૬ અંકનો OTP (વૈકલ્પિક)" placeholder="6-digit OTP (Optional if using password)" class="rkm-input w-full px-4 py-3 text-sm font-mono tracking-widest">
                </div>

                <button type="submit" class="gold-btn w-full py-3.5 text-xs uppercase tracking-wider lang-el" data-en="Sign In Securely" data-gu="સુરક્ષિત લોગિન કરો">Sign In Securely</button>
            </form>

        <?php elseif ($tab === 'register'): ?>
            <form method="POST" action="login.php?tab=register" class="space-y-3.5 text-xs">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="customer_register">
                <input type="hidden" name="timezone" value="">
                <input type="text" name="name" required data-ph-en="Full Name *" data-ph-gu="પૂરું નામ *" placeholder="Full Name *" class="rkm-input w-full px-4 py-3">

                <div class="flex gap-2">
                    <input type="tel" id="regPhone" name="phone" required maxlength="10" data-ph-en="10-Digit Mobile *" data-ph-gu="૧૦ અંકનો મોબાઈલ *" placeholder="10-Digit Mobile *" class="rkm-input flex-1 px-4 py-3">
                    <button type="button" onclick="sendCustAuthOtp('regPhone', 'customer_register', 'regOtpBox', 'regOtpInput')" class="gold-btn px-4 py-2 text-xs shrink-0 lang-el" data-en="Send OTP" data-gu="OTP મોકલો">Send OTP</button>
                </div>
                <div id="regOtpBox" class="hidden"></div>

                <div id="regOtpVerifyWrap" class="flex gap-2">
                    <input type="text" id="regOtpInput" maxlength="6" data-ph-en="Enter 6-Digit OTP *" data-ph-gu="૬ અંકનો OTP *" placeholder="Enter 6-Digit OTP *" class="rkm-input flex-1 px-4 py-2.5 font-mono">
                    <button type="button" onclick="verifyCustAuthOtp('regPhone', 'regOtpInput', 'customer_register', 'regOtpBox')" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-bold shrink-0 lang-el" data-en="Verify OTP" data-gu="ચકાસો">Verify OTP</button>
                </div>

                <input type="email" id="regEmail" name="email" data-ph-en="Email Address *" data-ph-gu="ઈમેઈલ સરનામું *" placeholder="Email Address *" required class="rkm-input w-full px-4 py-3">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="city" data-ph-en="City" data-ph-gu="શહેર" placeholder="City" class="rkm-input px-4 py-2.5">
                    <input type="text" name="pincode" maxlength="6" data-ph-en="PIN Code" data-ph-gu="પિન કોડ" placeholder="PIN Code" class="rkm-input px-4 py-2.5">
                </div>
                <textarea name="address" rows="2" data-ph-en="Delivery Address" data-ph-gu="ડિલિવરી સરનામું" placeholder="Delivery Address" class="rkm-input w-full px-4 py-2.5"></textarea>
                <input type="password" name="password" required minlength="6" data-ph-en="Create Password (Min 6 chars) *" data-ph-gu="નવો પાસવર્ડ (ઓછામાં ઓછા ૬ અક્ષર) *" placeholder="Create Password (Min 6 chars) *" class="rkm-input w-full px-4 py-3">
                <input type="password" name="confirm_password" required minlength="6" data-ph-en="Confirm Password *" data-ph-gu="પાસવર્ડ ફરી લખો *" placeholder="Confirm Password *" class="rkm-input w-full px-4 py-3">

                <button type="submit" class="gold-btn w-full py-3.5 text-xs uppercase tracking-wider lang-el" data-en="Create Verified Account" data-gu="વેરિફાઈડ ખાતું બનાવો">Create Verified Account</button>
            </form>

        <?php else: ?>
            <form method="POST" action="login.php?tab=forgot" class="space-y-3.5 text-xs">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="customer_reset_pwd">
                <div class="flex gap-2">
                    <input type="text" id="fpPhone" name="phone" required data-ph-en="Registered Mobile or Email *" data-ph-gu="રજીસ્ટર્ડ મોબાઈલ અથવા ઈમેઈલ *" placeholder="Registered Mobile or Email *" class="rkm-input flex-1 px-4 py-3">
                    <button type="button" onclick="sendCustAuthOtp('fpPhone', 'customer_reset', 'fpOtpBox', 'fpOtpInput')" class="gold-btn px-4 py-2 text-xs shrink-0 lang-el" data-en="Send OTP" data-gu="OTP મોકલો">Send OTP</button>
                </div>
                <div id="fpOtpBox" class="hidden"></div>
                <div class="flex gap-2">
                    <input type="text" id="fpOtpInput" maxlength="6" data-ph-en="Enter 6-Digit OTP *" data-ph-gu="૬ અંકનો OTP *" placeholder="Enter 6-Digit OTP *" class="rkm-input flex-1 px-4 py-2.5 font-mono">
                    <button type="button" onclick="verifyCustAuthOtp('fpPhone', 'fpOtpInput', 'customer_reset', 'fpOtpBox')" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-bold shrink-0 lang-el" data-en="Verify OTP" data-gu="ચકાસો">Verify OTP</button>
                </div>
                <input type="password" name="new_password" required minlength="6" data-ph-en="New Password (Min 6 chars) *" data-ph-gu="નવો પાસવર્ડ *" placeholder="New Password (Min 6 chars) *" class="rkm-input w-full px-4 py-3">
                <input type="password" name="confirm_password" required minlength="6" data-ph-en="Confirm New Password *" data-ph-gu="નવો પાસવર્ડ ફરી લખો *" placeholder="Confirm New Password *" class="rkm-input w-full px-4 py-3">
                <button type="submit" class="gold-btn w-full py-3.5 text-xs uppercase tracking-wider lang-el" data-en="Reset Password" data-gu="પાસવર્ડ બદલો">Reset Password</button>
            </form>
        <?php endif; ?>
    </div>
</main>

<script>
window.RKM_CSRF_TOKEN = <?= json_encode(generate_csrf_token()); ?>;
async function sendCustAuthOtp(phoneElId, actionType, boxId, otpFillId) {
    const rawVal = (document.getElementById(phoneElId)?.value || '').trim();
    const phone = rawVal.includes('@') ? rawVal : rawVal.replace(/\D/g, '').slice(-10);
    const emailEl = document.getElementById('regEmail');
    const box = document.getElementById(boxId);
    box.classList.remove('hidden');
    const lang = window.RKM ? window.RKM.getLang() : 'en';
    const res = await fetch('../api/customer_otp.php', {
        method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-Token': window.RKM_CSRF_TOKEN || ''},
        body: JSON.stringify({ action: 'send_otp', phone, email: emailEl ? emailEl.value.trim() : '', action_type: actionType })
    });
    const data = await res.json();
    if (data.success) {
        let msg = lang === 'gu' ? data.message_gu : data.message_en;
        if (data.otp_for_testing) {
            msg += (lang === 'gu' ? ` [લોકલ OTP: ${window.RKM.fmtNum(data.otp_for_testing)}]` : ` [Local OTP: ${data.otp_for_testing}]`);
            const f = document.getElementById(otpFillId);
            if (f) f.value = data.otp_for_testing;
        }
        box.className = 'p-3 rounded-xl text-xs bg-emerald-950/70 border border-emerald-500/40 text-emerald-200';
        box.textContent = msg;
    } else {
        box.className = 'p-3 rounded-xl text-xs bg-red-950/70 border border-red-500/40 text-red-200';
        box.textContent = lang === 'gu' ? data.message_gu : data.message_en;
    }
}

async function verifyCustAuthOtp(phoneElId, otpElId, actionType, boxId) {
    const rawVal = (document.getElementById(phoneElId)?.value || '').trim();
    const phone = rawVal.includes('@') ? rawVal : rawVal.replace(/\D/g, '').slice(-10);
    const otp = (document.getElementById(otpElId)?.value || '').trim();
    const box = document.getElementById(boxId);
    box.classList.remove('hidden');
    const lang = window.RKM ? window.RKM.getLang() : 'en';
    const res = await fetch('../api/customer_otp.php', {
        method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-Token': window.RKM_CSRF_TOKEN || ''},
        body: JSON.stringify({ action: 'verify_otp', phone, otp_code: otp, action_type: actionType })
    });
    const data = await res.json();
    box.className = data.verified
        ? 'p-3 rounded-xl text-xs bg-emerald-950/70 border border-emerald-500/40 text-emerald-200'
        : 'p-3 rounded-xl text-xs bg-red-950/70 border border-red-500/40 text-red-200';
    box.textContent = lang === 'gu' ? data.message_gu : data.message_en;
}
</script>
<script>
document.querySelectorAll('input[name="timezone"]').forEach(function (field) {
    try { field.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
