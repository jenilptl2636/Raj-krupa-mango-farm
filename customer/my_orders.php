<?php
/**
 * customer/my_orders.php
 * Tables used: `customers`, `orders`, `customer_wishlist`, `products`, `product_reviews`, `notifications`
 * Complete Login-Gated Customer Profile Hub:
 * - My Account & Saved Address & Password Update & Referral Code
 * - Customer Notifications
 * - My Orders, Live Tracking & PDF Invoices
 * - Saved Wishlist & Submitted Reviews
 * - Help Center & Support + Logout
 */
require_once __DIR__ . '/../config/app.php';
$conn = get_db_connection();

if (!is_customer_logged_in()) {
    header("Location: " . app_url('customer/login.php?redirect=' . urlencode(app_url('customer/my_orders.php'))));
    exit();
}

$cid = current_customer_id();
$cphone = current_customer_phone();
$msg_en = '';
$msg_gu = '';
$err_en = '';
$err_gu = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err_en = 'Invalid CSRF security token.';
        $err_gu = 'અમાન્ય સુરક્ષા ટોકન.';
    } else {
        $act = $_POST['action'] ?? '';
        if ($act === 'update_profile') {
            $name = trim((string)($_POST['name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $alternate_phone = preg_replace('/\D/', '', (string)($_POST['alternate_phone'] ?? ''));
            $whatsapp_number = preg_replace('/\D/', '', (string)($_POST['whatsapp_number'] ?? ''));
            $gender = trim((string)($_POST['gender'] ?? ''));
            $date_of_birth = trim((string)($_POST['date_of_birth'] ?? ''));
            $language = in_array($_POST['language'] ?? 'en', ['en', 'gu'], true) ? $_POST['language'] : 'en';
            $city = trim((string)($_POST['city'] ?? ''));
            $state = trim((string)($_POST['state'] ?? ''));
            $district = trim((string)($_POST['district'] ?? ''));
            $village = trim((string)($_POST['village'] ?? ''));
            $pin = trim((string)($_POST['pincode'] ?? ''));
            $addr = trim((string)($_POST['address'] ?? ''));
            $gender = in_array($gender, ['female', 'male', 'other', 'prefer_not_to_say'], true) ? $gender : '';
            $birth_date = null;
            if ($date_of_birth !== '') {
                $birth_date_obj = DateTime::createFromFormat('!Y-m-d', $date_of_birth);
                $birth_date = $birth_date_obj && $birth_date_obj->format('Y-m-d') === $date_of_birth && $date_of_birth <= date('Y-m-d') ? $date_of_birth : false;
            }
            $old_stmt = $conn->prepare("SELECT `name`,`email`,`username`,`alternate_phone`,`whatsapp_number`,`gender`,`date_of_birth`,`language`,`city`,`state`,`district`,`village`,`pincode`,`address`,`profile_photo` FROM `customers` WHERE `id` = ? LIMIT 1");
            $old_stmt->bind_param('i', $cid);
            $old_stmt->execute();
            $old_profile = $old_stmt->get_result()->fetch_assoc();
            $old_stmt->close();
            $photo_path = $old_profile['profile_photo'] ?? null;
            if (!empty($_FILES['profile_photo']['name'])) {
                $photo_result = secure_save_uploaded_image($_FILES['profile_photo'], 'customers');
                if (!$photo_result['ok']) {
                    $err_en = $photo_result['error'];
                    $err_gu = 'પ્રોફાઇલ ફોટો અપલોડ થઈ શક્યો નથી.';
                } else {
                    $photo_path = $photo_result['path'];
                }
            }
            if ($name === '' || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) || strlen($username) > 80 || ($alternate_phone !== '' && strlen($alternate_phone) < 10) || ($whatsapp_number !== '' && strlen($whatsapp_number) < 10) || strlen($alternate_phone) > 15 || strlen($whatsapp_number) > 15 || ($pin !== '' && !preg_match('/^\d{6}$/', $pin)) || $birth_date === false) {
                $err_en = 'Check the name, email, optional phone numbers, date of birth and 6-digit PIN code.';
                $err_gu = 'નામ, ઈમેઈલ, વૈકલ્પિક મોબાઈલ, જન્મ તારીખ અને ૬ અંકનો પિન કોડ તપાસો.';
            } elseif ($err_en === '' && $old_profile) {
                $up = $conn->prepare("UPDATE `customers` SET `name`=?, `email`=?, `username`=?, `alternate_phone`=?, `whatsapp_number`=?, `gender`=?, `date_of_birth`=?, `language`=?, `city`=?, `state`=?, `district`=?, `village`=?, `pincode`=?, `address`=?, `profile_photo`=?, `email_verified_at`=IF(COALESCE(`email`,'') <> ?, NULL, `email_verified_at`) WHERE `id`=?");
                if (!$up) {
                    $err_en = 'Could not prepare your profile update.';
                    $err_gu = 'પ્રોફાઇલ અપડેટ તૈયાર થઈ શક્યું નથી.';
                } else {
                    $up->bind_param('ssssssssssssssssi', $name, $email, $username, $alternate_phone, $whatsapp_number, $gender, $birth_date, $language, $city, $state, $district, $village, $pin, $addr, $photo_path, $email, $cid);
                    $updated = $up->execute();
                    $up->close();
                    if ($updated) {
                $_SESSION['customer_name'] = $name;
                $_SESSION['customer_email'] = $email;
                        $new_profile = [
                            'name' => $name, 'email' => $email, 'username' => $username,
                            'alternate_phone' => $alternate_phone, 'whatsapp_number' => $whatsapp_number,
                            'gender' => $gender, 'date_of_birth' => $birth_date, 'language' => $language,
                            'city' => $city, 'state' => $state, 'district' => $district, 'village' => $village,
                            'pincode' => $pin, 'address' => $addr, 'profile_photo' => $photo_path
                        ];
                        log_customer_activity('profile_update', 'Customer profile and saved address updated.', $cid, $old_profile, $new_profile);
                $msg_en = 'Account & saved address updated successfully!';
                $msg_gu = 'પ્રોફાઇલ અને સરનામું સફળતાપૂર્વક અપડેટ થયા!';
                    } else {
                        $err_en = 'Could not update your profile. Please retry.';
                        $err_gu = 'પ્રોફાઇલ અપડેટ થઈ શકી નથી. ફરી પ્રયાસ કરો.';
                    }
                }
            } elseif ($err_en === '') {
                $err_en = 'Could not load your existing profile.';
                $err_gu = 'હાલની પ્રોફાઇલ લોડ થઈ શકી નથી.';
            }
        } elseif ($act === 'change_password') {
            $current_password = (string)($_POST['current_password'] ?? '');
            $new_password = (string)($_POST['new_password'] ?? '');
            $confirm_password = (string)($_POST['confirm_password'] ?? '');

            $password_stmt = $conn->prepare("SELECT `password` FROM `customers` WHERE `id` = ? LIMIT 1");
            if (!$password_stmt) {
                $err_en = 'Could not verify your account. Please try again.';
                $err_gu = 'તમારું ખાતું ચકાસી શકાયું નથી. કૃપા કરીને ફરી પ્રયાસ કરો.';
            } else {
                $password_stmt->bind_param('i', $cid);
                $password_stmt->execute();
                $password_row = $password_stmt->get_result()->fetch_assoc();
                $password_stmt->close();

                if (!$password_row || empty($password_row['password'])) {
                    $err_en = 'Set a password first using Forgot Password and mobile OTP.';
                    $err_gu = 'પહેલાં Forgot Password અને મોબાઈલ OTP વડે પાસવર્ડ સેટ કરો.';
                } elseif (!password_verify($current_password, $password_row['password'])) {
                    $err_en = 'Your current password is incorrect.';
                    $err_gu = 'તમારો હાલનો પાસવર્ડ ખોટો છે.';
                } elseif (strlen($new_password) < 6 || $new_password !== $confirm_password) {
                    $err_en = 'The new password must be at least 6 characters and match the confirmation.';
                    $err_gu = 'નવો પાસવર્ડ ઓછામાં ઓછા ૬ અક્ષરનો અને પુષ્ટિ પાસવર્ડ સાથે સરખો હોવો જોઈએ.';
                } elseif (password_verify($new_password, $password_row['password'])) {
                    $err_en = 'Choose a password different from your current password.';
                    $err_gu = 'હાલના પાસવર્ડથી અલગ નવો પાસવર્ડ પસંદ કરો.';
                } else {
                    $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                    $password_update = $conn->prepare("UPDATE `customers` SET `password` = ?, `password_created_at` = COALESCE(`password_created_at`, NOW()), `password_changed_at` = NOW(), `force_password_reset` = 0 WHERE `id` = ?");
                    if (!$password_update) {
                        $err_en = 'Could not update your password. Please try again.';
                        $err_gu = 'પાસવર્ડ અપડેટ થઈ શક્યો નથી. કૃપા કરીને ફરી પ્રયાસ કરો.';
                    } else {
                        $password_update->bind_param('si', $new_hash, $cid);
                        if ($password_update->execute() && $password_update->affected_rows === 1) {
                            $session_refreshed = session_regenerate_id(true);
                            if ($session_refreshed) {
                                $session_hash = hash('sha256', session_id());
                                $device_id = intval($_SESSION['customer_device_id'] ?? 0);
                                $device_update = $conn->prepare("UPDATE `customer_devices` SET `session_hash` = ? WHERE `id` = ? AND `customer_id` = ? AND `is_active` = 1");
                                if ($device_update) {
                                    $device_update->bind_param('sii', $session_hash, $device_id, $cid);
                                    $device_saved = $device_update->execute() && $device_update->affected_rows === 1;
                                    $device_update->close();
                                    if (!$device_saved) {
                                        logout_customer_session();
                                        $err_en = 'Password changed, but this session could not be refreshed. Sign in again.';
                                        $err_gu = 'પાસવર્ડ બદલાયો, પરંતુ સત્ર રિફ્રેશ ન થતાં ફરી લોગિન કરો.';
                                    }
                                } else {
                                    logout_customer_session();
                                    $err_en = 'Password changed, but this session could not be refreshed. Sign in again.';
                                    $err_gu = 'પાસવર્ડ બદલાયો, પરંતુ સત્ર રિફ્રેશ ન થતાં ફરી લોગિન કરો.';
                                }
                            } else {
                                logout_customer_session();
                                $err_en = 'Password changed, but this session could not be refreshed. Sign in again.';
                                $err_gu = 'પાસવર્ડ બદલાયો, પરંતુ સત્ર રિફ્રેશ ન થતાં ફરી લોગિન કરો.';
                            }
                            log_security('Customer Password Changed', 'Medium', 'Customer changed their account password.', $cphone);
                            log_customer_password_event($cid, 'changed');
                            if ($err_en === '') {
                                $msg_en = 'Your password has been changed successfully.';
                                $msg_gu = 'તમારો પાસવર્ડ સફળતાપૂર્વક બદલાઈ ગયો છે.';
                            }
                        } else {
                            $err_en = 'Could not update your password. Please try again.';
                            $err_gu = 'પાસવર્ડ અપડેટ થઈ શક્યો નથી. કૃપા કરીને ફરી પ્રયાસ કરો.';
                        }
                        $password_update->close();
                    }
                }
            }
        } elseif ($act === 'mark_notifs_read') {
            $u = $conn->prepare("UPDATE `notifications` SET `is_read` = 1 WHERE `target_role` = 'all_customers' OR (`target_role` = 'customer' AND `target_phone` = ?)");
            $u->bind_param('s', $cphone);
            $u->execute();
            $u->close();
            $msg_en = 'Notifications marked as read.';
            $msg_gu = 'સૂચનાઓ વાંચેલી તરીકે નોંધાઈ.';
        }
    }
}

$profile = null;
$orders = [];
$wishlist = [];
$my_reviews = [];
$notifications = [];

if ($conn) {
    $ps = $conn->prepare("SELECT * FROM `customers` WHERE `id` = ? LIMIT 1");
    $ps->bind_param('i', $cid);
    $ps->execute();
    $profile = $ps->get_result()->fetch_assoc();
    $ps->close();

    if ($profile && empty($profile['referral_code'])) {
        $ref = 'RKMF' . str_pad(strval($cid), 4, '0', STR_PAD_LEFT);
        mysqli_query($conn, "UPDATE `customers` SET `referral_code` = '" . mysqli_real_escape_string($conn, $ref) . "' WHERE `id` = {$cid}");
        $profile['referral_code'] = $ref;
    }

    $os = $conn->prepare("SELECT * FROM `orders` WHERE `customer_phone` = ? AND `is_deleted` = 0 ORDER BY `id` DESC LIMIT 25");
    $os->bind_param('s', $cphone);
    $os->execute();
    $ores = $os->get_result();
    while ($r = $ores->fetch_assoc()) $orders[] = $r;
    $os->close();

    $ws = $conn->prepare("SELECT p.* FROM `customer_wishlist` w INNER JOIN `products` p ON p.id = w.product_id WHERE w.customer_id = ? AND p.is_deleted = 0 ORDER BY w.id DESC");
    $ws->bind_param('i', $cid);
    $ws->execute();
    $wres = $ws->get_result();
    while ($r = $wres->fetch_assoc()) $wishlist[] = $r;
    $ws->close();

    $rs = $conn->prepare("SELECT r.*, p.name_en, p.name_gu FROM `product_reviews` r LEFT JOIN `products` p ON p.id = r.product_id WHERE r.customer_id = ? ORDER BY r.id DESC");
    $rs->bind_param('i', $cid);
    $rs->execute();
    $rres = $rs->get_result();
    while ($r = $rres->fetch_assoc()) $my_reviews[] = $r;
    $rs->close();

    $ns = $conn->prepare("SELECT * FROM `notifications` WHERE `target_role` = 'all_customers' OR (`target_role` = 'customer' AND `target_phone` = ?) ORDER BY `id` DESC LIMIT 15");
    $ns->bind_param('s', $cphone);
    $ns->execute();
    $nres = $ns->get_result();
    while ($nr = $nres->fetch_assoc()) $notifications[] = $nr;
    $ns->close();
}

$status_gu_map = [
    'Order Placed' => 'ઓર્ડર નોંધાયેલ',
    'Payment Verified' => 'પેમેન્ટ વેરિફાઈડ',
    'Processing' => 'પ્રક્રિયામાં',
    'Packed' => 'પાર્સલ પેક',
    'Quality Checked' => 'ગુણવત્તા તપાસેલ',
    'Ready To Dispatch' => 'મોકલવા તૈયાર',
    'Dispatched' => 'રવાના કરેલ',
    'Shipped' => 'રવાના કરેલ',
    'Out For Delivery' => 'ડિલિવરી માટે રવાના',
    'Delivered' => 'સફળતાપૂર્વક ડિલિવર',
    'Cancelled' => 'રદ થયેલ',
    'Returned' => 'પરત આવેલ',
    'Refunded' => 'રિફંડ પૂર્ણ'
];

$page_title_en = 'My Account & Orders | Raj Krupa Mango Farm';
$active_nav = 'my_orders';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="max-w-6xl mx-auto w-full px-4 sm:px-6 py-8 space-y-8">

    <section class="glass-card rounded-3xl p-6 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-black text-white lang-el" data-en="My Profile &amp; Orchard Portal" data-gu="મારી પ્રોફાઇલ અને ઓર્ડર્સ">My Profile &amp; Orchard Portal</h1>
            <p class="text-xs text-stone-400">
                <strong class="text-gold-400"><?= e($profile['name'] ?? current_customer_name()); ?></strong> &bull;
                <span class="num-fmt" data-num="+91 <?= e($cphone); ?>">+91 <?= e($cphone); ?></span>
                <?php if (!empty($profile['referral_code'])): ?>
                    &bull; <span class="text-emerald-400 font-bold"><span class="lang-el" data-en="Referral Code:" data-gu="રેફરલ કોડ:">Referral Code:</span> <span class="font-mono"><?= e($profile['referral_code']); ?></span></span>
                <?php endif; ?>
            </p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="<?= e(app_url('index.php#contact-help')); ?>" data-lang-link class="px-4 py-2 rounded-xl bg-onyx-850 border border-stone-700 text-stone-200 font-bold lang-el" data-en="Help Center" data-gu="મદદ કેન્દ્ર">Help Center</a>
            <a href="<?= e(app_url('customer/logout.php')); ?>" class="px-4 py-2 rounded-xl bg-red-950/70 border border-red-700/50 text-red-200 font-bold lang-el" data-en="Logout" data-gu="લોગઆઉટ">Logout</a>
        </div>
    </section>

    <?php if ($msg_en !== ''): ?>
        <div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs lang-el" data-en="<?= e($msg_en); ?>" data-gu="<?= e($msg_gu); ?>"><?= e($msg_en); ?></div>
    <?php endif; ?>
    <?php if ($err_en !== ''): ?>
        <div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs lang-el" data-en="<?= e($err_en); ?>" data-gu="<?= e($err_gu); ?>"><?= e($err_en); ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- MY ACCOUNT & SAVED ADDRESS -->
        <section class="lg:col-span-5 glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-base font-black text-white lang-el" data-en="Account &amp; Saved Address" data-gu="ખાતું અને સેવ કરેલું સરનામું">Account &amp; Saved Address</h2>
            <form method="POST" action="my_orders.php" enctype="multipart/form-data" class="space-y-3 text-xs">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="flex items-center gap-3">
                    <?php if (!empty($profile['profile_photo'])): ?>
                        <img src="<?= e(resolve_media_url($profile['profile_photo'], 'customer')); ?>" alt="Profile photo" class="w-12 h-12 rounded-full object-cover border border-gold-500/40">
                    <?php else: ?>
                        <div class="w-12 h-12 rounded-full bg-onyx-850 border border-gold-500/40 flex items-center justify-center text-lg font-black text-gold-400"><?= e(strtoupper(substr((string)($profile['name'] ?? 'C'), 0, 1))); ?></div>
                    <?php endif; ?>
                    <label class="flex-1 text-stone-300">Profile photo <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="rkm-input block w-full mt-1 px-2 py-2"></label>
                </div>
                <input type="text" name="name" required value="<?= e($profile['name'] ?? ''); ?>" data-ph-en="Full Name" data-ph-gu="પૂરું નામ" placeholder="Full Name" class="rkm-input w-full px-3.5 py-2.5">
                <input type="text" name="username" value="<?= e($profile['username'] ?? ''); ?>" maxlength="80" placeholder="Username (optional)" class="rkm-input w-full px-3.5 py-2.5">
                <input type="email" name="email" value="<?= e($profile['email'] ?? ''); ?>" data-ph-en="Email Address" data-ph-gu="ઈમેઈલ" placeholder="Email Address" class="rkm-input w-full px-3.5 py-2.5">
                <div class="grid grid-cols-2 gap-2">
                    <input type="tel" name="alternate_phone" value="<?= e($profile['alternate_phone'] ?? ''); ?>" maxlength="15" placeholder="Alternate mobile" class="rkm-input px-3.5 py-2.5">
                    <input type="tel" name="whatsapp_number" value="<?= e($profile['whatsapp_number'] ?? ''); ?>" maxlength="15" placeholder="WhatsApp number" class="rkm-input px-3.5 py-2.5">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="gender" class="rkm-input px-3.5 py-2.5">
                        <option value="">Gender (optional)</option>
                        <?php foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other', 'prefer_not_to_say' => 'Prefer not to say'] as $gender_value => $gender_label): ?>
                            <option value="<?= e($gender_value); ?>" <?= ($profile['gender'] ?? '') === $gender_value ? 'selected' : ''; ?>><?= e($gender_label); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" name="date_of_birth" value="<?= e($profile['date_of_birth'] ?? ''); ?>" class="rkm-input px-3.5 py-2.5" aria-label="Date of birth">
                </div>
                <select name="language" class="rkm-input w-full px-3.5 py-2.5">
                    <option value="en" <?= ($profile['language'] ?? 'en') === 'en' ? 'selected' : ''; ?>>English</option>
                    <option value="gu" <?= ($profile['language'] ?? '') === 'gu' ? 'selected' : ''; ?>>Gujarati</option>
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="city" value="<?= e($profile['city'] ?? ''); ?>" data-ph-en="City" data-ph-gu="શહેર" placeholder="City" class="rkm-input px-3.5 py-2.5">
                    <input type="text" name="pincode" maxlength="6" value="<?= e($profile['pincode'] ?? ''); ?>" data-ph-en="PIN Code" data-ph-gu="પિન કોડ" placeholder="PIN Code" class="rkm-input px-3.5 py-2.5">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="state" value="<?= e($profile['state'] ?? ''); ?>" placeholder="State" class="rkm-input px-3.5 py-2.5">
                    <input type="text" name="district" value="<?= e($profile['district'] ?? ''); ?>" placeholder="District" class="rkm-input px-3.5 py-2.5">
                </div>
                <input type="text" name="village" value="<?= e($profile['village'] ?? ''); ?>" placeholder="Village / town" class="rkm-input w-full px-3.5 py-2.5">
                <textarea name="address" rows="2" data-ph-en="Saved Delivery Address" data-ph-gu="ડિલિવરી સરનામું" placeholder="Saved Delivery Address" class="rkm-input w-full px-3.5 py-2.5"><?= e($profile['address'] ?? ''); ?></textarea>
                <div class="text-[11px] text-stone-400">
                    Mobile verification: <strong class="<?= !empty($profile['is_verified']) ? 'text-emerald-300' : 'text-amber-300'; ?>"><?= !empty($profile['is_verified']) ? 'Verified' : 'Not verified'; ?></strong>
                    &nbsp;|&nbsp; Email verification: <strong class="<?= !empty($profile['email_verified_at']) ? 'text-emerald-300' : 'text-amber-300'; ?>"><?= !empty($profile['email_verified_at']) ? 'Verified' : 'Not verified'; ?></strong>
                </div>
                <button type="submit" class="gold-btn w-full py-2.5 text-xs lang-el" data-en="Save Account Details" data-gu="વિગતો સાચવો">Save Account Details</button>
            </form>
        </section>

        <!-- NOTIFICATIONS -->
        <section class="lg:col-span-7 glass-card rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-black text-white lang-el" data-en="Notifications &amp; Orchard Updates" data-gu="સૂચનાઓ અને ફાર્મ અપડેટ્સ">Notifications &amp; Orchard Updates</h2>
                <form method="POST" action="my_orders.php">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="mark_notifs_read">
                    <button type="submit" class="text-xs font-bold text-gold-400 hover:underline lang-el" data-en="Mark All Read" data-gu="બધું વાંચેલું ગણો">Mark All Read</button>
                </form>
            </div>
            <div class="space-y-2.5 max-h-72 overflow-y-auto text-xs">
                <?php if (empty($notifications)): ?>
                    <p class="text-stone-400 lang-el" data-en="No notifications yet." data-gu="કોઈ નવી સૂચના નથી.">No notifications yet.</p>
                <?php else: foreach ($notifications as $nf): ?>
                    <div class="p-3.5 rounded-2xl bg-onyx-900 border <?= intval($nf['is_read']) === 0 ? 'border-gold-500/45' : 'border-stone-800'; ?>">
                        <div class="flex justify-between items-center">
                            <strong class="text-gold-300 lang-el" data-en="<?= e($nf['title_en']); ?>" data-gu="<?= e($nf['title_gu']); ?>"><?= e($nf['title_en']); ?></strong>
                            <span class="text-[10px] text-stone-500 num-fmt" data-num="<?= e(date('d M', strtotime($nf['created_at']))); ?>"><?= e(date('d M', strtotime($nf['created_at']))); ?></span>
                        </div>
                        <p class="text-stone-300 mt-1 lang-el" data-en="<?= e($nf['message_en']); ?>" data-gu="<?= e($nf['message_gu']); ?>"><?= e($nf['message_en']); ?></p>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </section>
    </div>

    <!-- ACCOUNT SECURITY -->
    <section class="glass-card rounded-3xl p-6 space-y-4">
        <div>
            <h2 class="text-base font-black text-white lang-el" data-en="Account Security" data-gu="ખાતાની સુરક્ષા">Account Security</h2>
            <p class="text-xs text-stone-400 mt-1 lang-el" data-en="Change your password using your current password." data-gu="હાલના પાસવર્ડ વડે તમારો પાસવર્ડ બદલો.">Change your password using your current password.</p>
        </div>
        <?php if (!empty($profile['password'])): ?>
            <form method="POST" action="my_orders.php" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="change_password">
                <input type="password" name="current_password" required autocomplete="current-password" data-ph-en="Current password" data-ph-gu="હાલનો પાસવર્ડ" placeholder="Current password" class="rkm-input px-3.5 py-2.5">
                <input type="password" name="new_password" required minlength="6" autocomplete="new-password" data-ph-en="New password (min 6 characters)" data-ph-gu="નવો પાસવર્ડ (ઓછામાં ઓછા ૬ અક્ષર)" placeholder="New password (min 6 characters)" class="rkm-input px-3.5 py-2.5">
                <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password" data-ph-en="Confirm new password" data-ph-gu="નવો પાસવર્ડ ફરી લખો" placeholder="Confirm new password" class="rkm-input px-3.5 py-2.5">
                <button type="submit" class="gold-btn py-2.5 text-xs lang-el" data-en="Change Password" data-gu="પાસવર્ડ બદલો">Change Password</button>
            </form>
        <?php else: ?>
            <a href="<?= e(app_url('customer/login.php?tab=forgot')); ?>" class="inline-flex text-xs font-bold text-gold-400 hover:underline lang-el" data-en="Set a password with mobile OTP" data-gu="મોબાઈલ OTP વડે પાસવર્ડ સેટ કરો">Set a password with mobile OTP</a>
        <?php endif; ?>
    </section>

    <!-- ORDERS & INVOICES -->
    <section class="space-y-4">
        <h2 class="text-lg font-black text-white lang-el" data-en="My Orders &amp; Invoices" data-gu="મારા ઓર્ડર્સ અને બિલ">My Orders &amp; Invoices</h2>
        <?php if (empty($orders)): ?>
            <div class="glass-card rounded-2xl p-6 text-xs text-stone-400 lang-el" data-en="You have not placed any orders yet." data-gu="તમે હજુ સુધી કોઈ ઓર્ડર કર્યો નથી.">You have not placed any orders yet.</div>
        <?php else: foreach ($orders as $ord):
            $st_gu = $status_gu_map[$ord['order_status']] ?? $ord['order_status'];
        ?>
            <div class="glass-card rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4 text-xs">
                <div class="space-y-1">
                    <div class="font-mono font-black text-gold-400 text-sm"><?= e($ord['tracking_id']); ?> <span class="text-stone-500 font-normal">&bull; <?= e($ord['invoice_no']); ?></span></div>
                    <div class="text-stone-300"><?= e($ord['city']); ?> &bull; <span class="num-fmt" data-num="<?= e(date('d M Y', strtotime($ord['created_at']))); ?>"><?= e(date('d M Y', strtotime($ord['created_at']))); ?></span></div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-gold-500/20 text-gold-300 font-bold lang-el" data-en="<?= e($ord['order_status']); ?>" data-gu="<?= e($st_gu); ?>"><?= e($ord['order_status']); ?></span>
                </div>
                <div class="text-right space-y-2">
                    <div class="text-lg font-black text-white price-fmt" data-price="<?= e($ord['total_amount']); ?>">₹<?= e(number_format(floatval($ord['total_amount']), 2)); ?></div>
                    <div class="flex gap-2 justify-end">
                        <a href="<?= e(app_url('track.php?id=' . urlencode($ord['tracking_id']))); ?>" data-lang-link class="px-3 py-1.5 rounded-xl bg-onyx-850 border border-gold-500/35 text-gold-300 font-bold lang-el" data-en="Track" data-gu="ટ્રેક">Track</a>
                        <a href="<?= e(app_url('invoice.php?id=' . urlencode($ord['tracking_id']))); ?>" data-lang-link target="_blank" class="px-3 py-1.5 rounded-xl bg-emerald-600/20 border border-emerald-500/40 text-emerald-300 font-bold lang-el" data-en="PDF Invoice" data-gu="PDF બિલ">PDF Invoice</a>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </section>

    <!-- WISHLIST & REVIEWS -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="space-y-3">
            <h2 class="text-lg font-black text-white lang-el" data-en="Saved Wishlist" data-gu="મારું વિશલિસ્ટ">Saved Wishlist</h2>
            <?php if (empty($wishlist)): ?>
                <div class="glass-card rounded-2xl p-6 text-xs text-stone-400 lang-el" data-en="Your wishlist is empty." data-gu="તમારું વિશલિસ્ટ ખાલી છે.">Your wishlist is empty.</div>
            <?php else: foreach ($wishlist as $wp):
                $p_json = htmlspecialchars(json_encode([
                    'id' => intval($wp['id']), 'name_en' => $wp['name_en'], 'name_gu' => $wp['name_gu'],
                    'weight' => $wp['weight'], 'weight_gu' => translate_weight_gu($wp['weight']),
                    'price' => floatval($wp['price']), 'stock' => intval($wp['stock']),
                    'image_url' => resolve_media_url($wp['image_url'], 'product')
                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
            ?>
                <div class="glass-card rounded-2xl p-4 flex items-center justify-between gap-4 text-xs">
                    <div class="min-w-0">
                        <div class="font-bold text-white truncate lang-el" data-en="<?= e($wp['name_en']); ?>" data-gu="<?= e($wp['name_gu']); ?>"><?= e($wp['name_en']); ?></div>
                        <div class="text-gold-400 font-black price-fmt" data-price="<?= e($wp['price']); ?>">₹<?= e(number_format(floatval($wp['price']), 0)); ?></div>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button type="button" onclick='window.RKM.addToCart(<?= $p_json; ?>)' class="gold-btn px-3 py-1.5 text-xs lang-el" data-en="Add Cart" data-gu="ઉમેરો">Add Cart</button>
                        <button type="button" onclick="window.RKM.toggleWishlist(<?= intval($wp['id']); ?>, this); setTimeout(()=>location.reload(), 400);" class="px-3 py-1.5 rounded-xl bg-red-950/70 text-red-300 text-xs lang-el" data-en="Remove" data-gu="દૂર કરો">Remove</button>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-black text-white lang-el" data-en="My Submitted Reviews" data-gu="મારા સબમિટ કરેલ રિવ્યુ">My Submitted Reviews</h2>
            <?php if (empty($my_reviews)): ?>
                <div class="glass-card rounded-2xl p-6 text-xs text-stone-400 lang-el" data-en="You have not submitted any product reviews yet." data-gu="તમે હજુ સુધી કોઈ રિવ્યુ આપ્યો નથી.">You have not submitted any product reviews yet.</div>
            <?php else: foreach ($my_reviews as $mr): ?>
                <div class="glass-card rounded-2xl p-4 text-xs space-y-1.5">
                    <div class="flex justify-between">
                        <strong class="text-white lang-el" data-en="<?= e($mr['name_en'] ?? 'Mango Product'); ?>" data-gu="<?= e($mr['name_gu'] ?? $mr['name_en'] ?? 'કેરી'); ?>"><?= e($mr['name_en'] ?? 'Mango Product'); ?></strong>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $mr['status'] === 'approved' ? 'bg-emerald-500/20 text-emerald-300' : ($mr['status'] === 'rejected' ? 'bg-red-500/20 text-red-300' : 'bg-amber-500/20 text-amber-300'); ?>"><?= e($mr['status']); ?></span>
                    </div>
                    <div class="text-gold-400"><?= str_repeat('★', intval($mr['rating'])); ?></div>
                    <p class="text-stone-300"><?= e($mr['review_text']); ?></p>
                </div>
            <?php endforeach; endif; ?>
        </section>
    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
