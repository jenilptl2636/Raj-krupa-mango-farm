<?php
/**
 * config/app.php
 * Enterprise Core Helpers: Security Headers (CSP), File Upload Validator, CSRF,
 * Customer Account Auth, Multi-Tab RBAC Session Isolation, Audit Loggers,
 * Order Timeline Constants & Strict Bilingual Helpers.
 */

if (session_status() === PHP_SESSION_NONE) {
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? 80) == 443);
    @session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $is_https,
        'samesite' => 'Lax'
    ]);
    session_start();
}

date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/database.php';

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://www.googletagmanager.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' https: data: blob:; connect-src 'self' https://www.google-analytics.com; frame-src 'self' https://maps.google.com https://www.google.com https://www.youtube.com;");
}

if (!defined('BASE_URL')) {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/raj_krupa_mango_farm/index.php');
    $base = '/raj_krupa_mango_farm';
    if (preg_match('#^(.*/raj_krupa_mango_farm)(?:/|$)#i', $script, $m)) {
        $base = $m[1];
    }
    define('BASE_URL', rtrim($base, '/'));
}

function app_url($path = '') {
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

function app_absolute_url($path = '') {
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if (!preg_match('/\A(?:[a-z0-9.-]+|\[[0-9a-f:]+\])(?::[0-9]{1,5})?\z/i', $host)) {
        return app_url($path);
    }
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https';
    return ($is_https ? 'https' : 'http') . '://' . $host . app_url($path);
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function resolve_media_url($url, $type = 'product') {
    $u = trim((string)$url);
    if ($u === '') {
        if ($type === 'logo') return app_url('assets/images/logo-placeholder.svg');
        if ($type === 'banner') return app_url('assets/images/banner-placeholder.svg');
        return app_url('assets/images/mango-placeholder.svg');
    }
    if (preg_match('#^(https?://|data:|/)#i', $u)) {
        return $u;
    }
    return app_url($u);
}

/**
 * CSRF Token Helpers
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], (string)$token);
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(generate_csrf_token()) . '">';
}

/**
 * Secure Image Upload Validator (MIME + Extension + Size + Non-Executable Path)
 */
function secure_save_uploaded_image($file_entry, $subdir = 'misc', $max_bytes = 5242880) {
    if (empty($file_entry) || !isset($file_entry['error']) || intval($file_entry['error']) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'empty' => true, 'error' => 'No file uploaded.'];
    }
    if (intval($file_entry['error']) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload transfer failed.'];
    }
    if (intval($file_entry['size']) > $max_bytes || intval($file_entry['size']) <= 0) {
        return ['ok' => false, 'error' => 'File must be 5 MB or less.'];
    }
    $tmp = $file_entry['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmp) : '';

    $allowed_mimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];
    if (!isset($allowed_mimes[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, or WEBP images are allowed.'];
    }

    $ext = $allowed_mimes[$mime];
    $safe_subdir = preg_replace('/[^a-zA-Z0-9_-]/', '', $subdir) ?: 'misc';
    $relative_dir = $safe_subdir === 'products' ? 'assets/images/products' : 'uploads/' . $safe_subdir;
    $target_dir = __DIR__ . '/../' . $relative_dir;
    if (!is_dir($target_dir)) {
        if (!mkdir($target_dir, 0755, true) && !is_dir($target_dir)) {
            return ['ok' => false, 'error' => 'Could not create the image upload directory.'];
        }
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $target_dir . '/' . $filename;
    if (!move_uploaded_file($tmp, $dest)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded image.'];
    }

    return ['ok' => true, 'path' => $relative_dir . '/' . $filename];
}

/**
 * Customer Authentication Helpers
 */
function is_customer_logged_in() {
    if (empty($_SESSION['customer_logged_in']) || empty($_SESSION['customer_id']) || empty($_SESSION['customer_phone']) || empty($_SESSION['customer_device_id'])) {
        return false;
    }

    if (time() - intval($_SESSION['customer_last_activity'] ?? 0) >= 1800) {
        logout_customer_session('session_timeout');
        return false;
    }

    $conn = get_db_connection();
    if (!$conn) {
        clear_customer_session();
        return false;
    }

    $device_id = intval($_SESSION['customer_device_id']);
    $customer_id = intval($_SESSION['customer_id']);
    $session_hash = hash('sha256', session_id());
    $stmt = $conn->prepare("SELECT d.`is_active`, d.`is_blocked`, d.`session_hash`, c.`status` AS account_status, c.`force_password_reset` FROM `customer_devices` d JOIN `customers` c ON c.`id` = d.`customer_id` WHERE d.`id` = ? AND d.`customer_id` = ? LIMIT 1");
    if (!$stmt) {
        clear_customer_session();
        return false;
    }
    $stmt->bind_param('ii', $device_id, $customer_id);
    if (!$stmt->execute()) {
        $stmt->close();
        clear_customer_session();
        return false;
    }
    $device = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$device || intval($device['is_active']) !== 1 || intval($device['is_blocked']) === 1 || $device['account_status'] !== 'active' || intval($device['force_password_reset']) === 1 || !hash_equals((string)$device['session_hash'], $session_hash)) {
        clear_customer_session();
        return false;
    }

    if (time() - intval($_SESSION['customer_device_seen_at'] ?? 0) >= 300) {
        $touch = $conn->prepare("UPDATE `customer_devices` SET `last_seen_at` = NOW() WHERE `id` = ? AND `is_active` = 1");
        if ($touch) {
            $touch->bind_param('i', $device_id);
            $touch->execute();
            $touch->close();
        }
        $_SESSION['customer_device_seen_at'] = time();
    }
    $_SESSION['customer_last_activity'] = time();
    return true;
}

function current_customer_id() {
    return intval($_SESSION['customer_id'] ?? 0);
}

function current_customer_phone() {
    return (string)($_SESSION['customer_phone'] ?? '');
}

function current_customer_name() {
    return (string)($_SESSION['customer_name'] ?? '');
}

function customer_request_metadata($timezone = '') {
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 500);
    $parsed = parse_user_agent($ua);
    $browser_version = null;
    $version_pattern = '/(?:Edg|OPR|Chrome|Firefox|Version)\/([0-9.]+)/i';
    if (preg_match($version_pattern, $ua, $matches)) {
        $browser_version = substr($matches[1], 0, 40);
    }
    $timezone = trim((string)$timezone);
    if ($timezone === '' || strlen($timezone) > 80 || !preg_match('/^[A-Za-z0-9_+\/-]+$/', $timezone)) {
        $timezone = '';
    }
    return [
        'ip' => substr((string)get_client_ip(), 0, 50),
        'ua' => $ua,
        'browser' => $parsed['browser'],
        'browser_version' => $browser_version,
        'os' => $parsed['os'],
        'device_type' => $parsed['device'],
        'device_name' => $parsed['device'],
        'timezone' => $timezone
    ];
}

function ensure_customer_device_cookie() {
    $token = (string)($_COOKIE['rkm_customer_device'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $token = bin2hex(random_bytes(32));
        $secure = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
        setcookie('rkm_customer_device', $token, [
            'expires' => time() + 31536000,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    return hash('sha256', $token);
}

function log_customer_activity($activity_type, $description = '', $customer_id = null, $old_value = null, $new_value = null, $actor_type = null, $actor_id = null, $actor_name = null, $actor_role = null) {
    $conn = get_db_connection();
    if (!$conn) return false;
    $customer_id = $customer_id === null ? (is_customer_logged_in() ? current_customer_id() : null) : intval($customer_id);
    $actor_type = $actor_type ?: (is_customer_logged_in() ? 'customer' : (!empty($_SESSION['admin_logged_in']) ? 'admin' : 'system'));
    $actor_id = $actor_id ?? ($actor_type === 'customer' ? $customer_id : ($_SESSION['admin_id'] ?? null));
    $actor_name = $actor_name ?? ($actor_type === 'customer' ? current_customer_name() : ($_SESSION['admin_user'] ?? 'System'));
    $actor_role = $actor_role ?? ($_SESSION['admin_role'] ?? null);
    $old_json = $old_value === null ? null : json_encode($old_value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    $new_json = $new_value === null ? null : json_encode($new_value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    $meta = customer_request_metadata();
    $activity_type = substr(trim((string)$activity_type), 0, 80);
    $description = substr(trim((string)$description), 0, 500);
    if ($activity_type === '') return false;
    $stmt = $conn->prepare("INSERT INTO `customer_activity_logs` (`customer_id`,`actor_type`,`actor_id`,`actor_name`,`actor_role`,`activity_type`,`description`,`old_value`,`new_value`,`ip_address`,`user_agent`) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    if (!$stmt) return false;
    $stmt->bind_param('isissssssss', $customer_id, $actor_type, $actor_id, $actor_name, $actor_role, $activity_type, $description, $old_json, $new_json, $meta['ip'], $meta['ua']);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function log_customer_password_event($customer_id, $change_type, $actor_type = 'customer', $changed_by = null) {
    $conn = get_db_connection();
    if (!$conn) return false;
    $meta = customer_request_metadata();
    $changed_by = $changed_by ?? ($actor_type === 'customer' ? current_customer_name() : ($_SESSION['admin_user'] ?? 'System'));
    $stmt = $conn->prepare("INSERT INTO `customer_password_history` (`customer_id`,`change_type`,`changed_by`,`actor_type`,`ip_address`,`user_agent`) VALUES (?,?,?,?,?,?)");
    if (!$stmt) return false;
    $customer_id = intval($customer_id);
    $stmt->bind_param('isssss', $customer_id, $change_type, $changed_by, $actor_type, $meta['ip'], $meta['ua']);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) log_customer_activity('password_' . $change_type, 'Password changed; password material is never recorded.', $customer_id, null, null, $actor_type);
    return $ok;
}

function log_customer_otp_event($phone, $action_type, $channel, $result) {
    $conn = get_db_connection();
    if (!$conn) return false;
    $phone = preg_replace('/\D/', '', (string)$phone);
    $masked = strlen($phone) > 4 ? str_repeat('*', strlen($phone) - 4) . substr($phone, -4) : '****';
    $customer_id = null;
    $lookup = $conn->prepare("SELECT `id` FROM `customers` WHERE `phone` = ? LIMIT 1");
    if ($lookup) {
        $lookup->bind_param('s', $phone);
        $lookup->execute();
        $row = $lookup->get_result()->fetch_assoc();
        $lookup->close();
        if ($row) $customer_id = intval($row['id']);
    }
    $meta = customer_request_metadata();
    $stmt = $conn->prepare("INSERT INTO `customer_otp_history` (`customer_id`,`phone_masked`,`action_type`,`channel`,`result`,`ip_address`) VALUES (?,?,?,?,?,?)");
    if (!$stmt) return false;
    $stmt->bind_param('isssss', $customer_id, $masked, $action_type, $channel, $result, $meta['ip']);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function log_customer_login_attempt($customer_id, $identifier, $method, $status, $timezone = '') {
    $conn = get_db_connection();
    if (!$conn) return false;
    $meta = customer_request_metadata($timezone);
    $customer_id = $customer_id === null ? null : intval($customer_id);
    $identifier = substr(trim((string)$identifier), 0, 120);
    $method = in_array($method, ['password', 'sms_otp', 'email_otp', 'google'], true) ? $method : 'password';
    $status = in_array($status, ['success', 'failed', 'blocked'], true) ? $status : 'failed';
    $stmt = $conn->prepare("INSERT INTO `customer_login_history` (`customer_id`,`login_identifier`,`login_method`,`login_status`,`ip_address`,`user_agent`,`browser`,`browser_version`,`operating_system`,`device_type`,`device_name`,`timezone`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    if (!$stmt) return false;
    $stmt->bind_param('isssssssssss', $customer_id, $identifier, $method, $status, $meta['ip'], $meta['ua'], $meta['browser'], $meta['browser_version'], $meta['os'], $meta['device_type'], $meta['device_name'], $meta['timezone']);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function record_customer_failed_attempt($customer_id) {
    $customer_id = intval($customer_id);
    if ($customer_id <= 0) return false;
    $conn = get_db_connection();
    if (!$conn) return false;
    $stmt = $conn->prepare("UPDATE `customers` SET `failed_attempts` = `failed_attempts` + 1, `lockout_until` = IF(`failed_attempts` + 1 >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), `lockout_until`) WHERE `id` = ?");
    if (!$stmt) return false;
    $stmt->bind_param('i', $customer_id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function deactivate_customer_device_sessions($customer_id, $device_id = null) {
    $customer_id = intval($customer_id);
    if ($customer_id <= 0) return false;
    $conn = get_db_connection();
    if (!$conn) return false;

    $history_sql = "UPDATE `customer_login_history` l INNER JOIN `customer_devices` d ON d.`login_history_id` = l.`id` SET l.`logout_at` = NOW(), l.`session_duration_seconds` = GREATEST(TIMESTAMPDIFF(SECOND,l.`login_at`,NOW()),0) WHERE d.`customer_id` = ? AND d.`is_active` = 1 AND l.`logout_at` IS NULL";
    $device_sql = "UPDATE `customer_devices` SET `is_active` = 0, `logged_out_at` = NOW(), `last_seen_at` = NOW() WHERE `customer_id` = ? AND `is_active` = 1";
    if ($device_id !== null) {
        $history_sql .= " AND d.`id` = ?";
        $device_sql .= " AND `id` = ?";
    }

    $history = $conn->prepare($history_sql);
    $devices = $conn->prepare($device_sql);
    if (!$history || !$devices) {
        if ($history) $history->close();
        if ($devices) $devices->close();
        return false;
    }
    if ($device_id === null) {
        $history->bind_param('i', $customer_id);
        $devices->bind_param('i', $customer_id);
    } else {
        $device_id = intval($device_id);
        $history->bind_param('ii', $customer_id, $device_id);
        $devices->bind_param('ii', $customer_id, $device_id);
    }
    $history_ok = $history->execute();
    $history->close();
    $device_ok = $devices->execute();
    $devices->close();
    return $history_ok && $device_ok;
}

function login_customer_session($customer_row, $login_method = 'password', $timezone = '') {
    $conn = get_db_connection();
    if (!$conn || empty($customer_row['id']) || empty($customer_row['phone']) || !session_regenerate_id(true)) return false;
    $customer_id = intval($customer_row['id']);
    $session_hash = hash('sha256', session_id());
    $device_fingerprint_hash = ensure_customer_device_cookie();
    $meta = customer_request_metadata($timezone);
    $login_method = in_array($login_method, ['password', 'sms_otp', 'email_otp', 'google'], true) ? $login_method : 'password';
    $identifier = substr((string)($customer_row['phone'] ?? ''), 0, 120);
    $blocked_device = $conn->prepare("SELECT `id` FROM `customer_devices` WHERE `customer_id` = ? AND `device_fingerprint_hash` = ? AND `is_blocked` = 1 LIMIT 1");
    if (!$blocked_device) return false;
    $blocked_device->bind_param('is', $customer_id, $device_fingerprint_hash);
    if (!$blocked_device->execute()) {
        $blocked_device->close();
        return false;
    }
    $blocked = $blocked_device->get_result()->fetch_assoc();
    $blocked_device->close();
    if ($blocked) {
        log_customer_login_attempt($customer_id, $identifier, $login_method, 'blocked', $timezone);
        return false;
    }

    if (!$conn->begin_transaction()) return false;
    $history = $conn->prepare("INSERT INTO `customer_login_history` (`customer_id`,`login_identifier`,`login_method`,`login_status`,`ip_address`,`user_agent`,`browser`,`browser_version`,`operating_system`,`device_type`,`device_name`,`timezone`) VALUES (?,?,?,'success',?,?,?,?,?,?,?,?)");
    if (!$history) {
        $conn->rollback();
        return false;
    }
    $history->bind_param('issssssssss', $customer_id, $identifier, $login_method, $meta['ip'], $meta['ua'], $meta['browser'], $meta['browser_version'], $meta['os'], $meta['device_type'], $meta['device_name'], $meta['timezone']);
    if (!$history->execute()) {
        $history->close();
        $conn->rollback();
        return false;
    }
    $history_id = intval($history->insert_id);
    $history->close();

    $device = $conn->prepare("INSERT INTO `customer_devices` (`customer_id`,`login_history_id`,`session_hash`,`device_fingerprint_hash`,`browser`,`browser_version`,`operating_system`,`device_type`,`device_name`,`ip_address`,`timezone`) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    if (!$device) {
        $conn->rollback();
        return false;
    }
    $device->bind_param('iisssssssss', $customer_id, $history_id, $session_hash, $device_fingerprint_hash, $meta['browser'], $meta['browser_version'], $meta['os'], $meta['device_type'], $meta['device_name'], $meta['ip'], $meta['timezone']);
    if (!$device->execute()) {
        $device->close();
        $conn->rollback();
        return false;
    }
    $device_id = intval($device->insert_id);
    $device->close();

    $link_history = $conn->prepare("UPDATE `customer_login_history` SET `device_id` = ? WHERE `id` = ?");
    if (!$link_history) {
        $conn->rollback();
        return false;
    }
    $link_history->bind_param('ii', $device_id, $history_id);
    if (!$link_history->execute()) {
        $link_history->close();
        $conn->rollback();
        return false;
    }
    $link_history->close();

    $update = $conn->prepare("UPDATE `customers` SET `last_login` = NOW(), `failed_attempts` = 0, `lockout_until` = NULL WHERE `id` = ?");
    if (!$update) {
        $conn->rollback();
        return false;
    }
    $update->bind_param('i', $customer_id);
    $updated = $update->execute();
    $update->close();
    if (!$updated || !$conn->commit()) {
        $conn->rollback();
        return false;
    }

    $_SESSION['customer_logged_in'] = true;
    $_SESSION['customer_id'] = $customer_id;
    $_SESSION['customer_phone'] = (string)$customer_row['phone'];
    $_SESSION['customer_name'] = (string)$customer_row['name'];
    $_SESSION['customer_email'] = (string)($customer_row['email'] ?? '');
    $_SESSION['customer_verified_phone'] = (string)$customer_row['phone'];
    $_SESSION['customer_device_id'] = $device_id;
    $_SESSION['customer_login_history_id'] = $history_id;
    $_SESSION['customer_login_at'] = time();
    $_SESSION['customer_last_activity'] = time();
    $_SESSION['customer_device_seen_at'] = time();
    $_SESSION['customer_force_password_reset'] = intval($customer_row['force_password_reset'] ?? 0);
    log_customer_activity('login', 'Customer signed in using ' . $login_method . '.', $customer_id);
    return true;
}

function clear_customer_session() {
    unset(
        $_SESSION['customer_logged_in'],
        $_SESSION['customer_id'],
        $_SESSION['customer_phone'],
        $_SESSION['customer_name'],
        $_SESSION['customer_email'],
        $_SESSION['customer_verified_phone'],
        $_SESSION['customer_device_id'],
        $_SESSION['customer_login_history_id'],
        $_SESSION['customer_login_at'],
        $_SESSION['customer_last_activity'],
        $_SESSION['customer_device_seen_at'],
        $_SESSION['customer_force_password_reset']
    );
}

function logout_customer_session($reason = 'manual') {
    if (!empty($_SESSION['customer_logged_in']) && !empty($_SESSION['customer_id'])) {
        $conn = get_db_connection();
        $customer_id = intval($_SESSION['customer_id']);
        $customer_name = (string)($_SESSION['customer_name'] ?? '');
        $device_id = intval($_SESSION['customer_device_id'] ?? 0);
        $history_id = intval($_SESSION['customer_login_history_id'] ?? 0);
        $duration = max(0, time() - intval($_SESSION['customer_login_at'] ?? time()));
        if ($conn && $device_id > 0) {
            $stmt = $conn->prepare("UPDATE `customer_devices` SET `is_active` = 0, `logged_out_at` = NOW(), `last_seen_at` = NOW() WHERE `id` = ? AND `customer_id` = ?");
            if ($stmt) {
                $customer_id = intval($_SESSION['customer_id']);
                $stmt->bind_param('ii', $device_id, $customer_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        if ($conn && $history_id > 0) {
            $stmt = $conn->prepare("UPDATE `customer_login_history` SET `logout_at` = NOW(), `session_duration_seconds` = ? WHERE `id` = ? AND `customer_id` = ? AND `logout_at` IS NULL");
            if ($stmt) {
                $customer_id = intval($_SESSION['customer_id']);
                $stmt->bind_param('iii', $duration, $history_id, $customer_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        $description = $reason === 'session_timeout' ? 'Customer session expired after inactivity.' : 'Customer signed out.';
        log_customer_activity('logout', $description, $customer_id, null, null, 'customer', $customer_id, $customer_name);
    }
    clear_customer_session();
}

/**
 * Client IP & User-Agent Helpers
 */
function get_client_ip() {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($parts[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function parse_user_agent($ua = null) {
    $ua = (string)($ua ?? ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'));
    $browser = 'Other Browser';
    if (stripos($ua, 'Edg') !== false) $browser = 'Microsoft Edge';
    elseif (stripos($ua, 'OPR') !== false || stripos($ua, 'Opera') !== false) $browser = 'Opera';
    elseif (stripos($ua, 'Chrome') !== false) $browser = 'Google Chrome';
    elseif (stripos($ua, 'Firefox') !== false) $browser = 'Mozilla Firefox';
    elseif (stripos($ua, 'Safari') !== false) $browser = 'Apple Safari';

    $os = 'Other OS';
    if (stripos($ua, 'Windows') !== false) $os = 'Windows 10/11';
    elseif (stripos($ua, 'Android') !== false) $os = 'Android';
    elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) $os = 'iOS / iPadOS';
    elseif (stripos($ua, 'Mac OS') !== false) $os = 'macOS';
    elseif (stripos($ua, 'Linux') !== false) $os = 'Linux';

    $device = 'Desktop PC / Laptop';
    if (stripos($ua, 'Mobile') !== false || stripos($ua, 'Android') !== false || stripos($ua, 'iPhone') !== false) {
        $device = 'Mobile / Tablet';
    }
    return ['browser' => $browser, 'os' => $os, 'device' => $device];
}

/**
 * Admin Role Hierarchy & RBAC Helpers
 */
function get_role_level($role) {
    $levels = ['owner' => 4, 'super_admin' => 3, 'admin' => 2, 'staff' => 1];
    return $levels[$role] ?? 0;
}

function get_role_display_name($role) {
    $names = [
        'owner' => 'Farm Owner',
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'staff' => 'Staff Member'
    ];
    return $names[$role] ?? ucfirst((string)$role);
}

function is_owner() { return (($_SESSION['admin_role'] ?? '') === 'owner'); }
function is_super_admin() { return in_array(($_SESSION['admin_role'] ?? ''), ['owner', 'super_admin'], true); }
function is_admin() { return in_array(($_SESSION['admin_role'] ?? ''), ['owner', 'super_admin', 'admin'], true); }
function is_staff_or_above() { return in_array(($_SESSION['admin_role'] ?? ''), ['owner', 'super_admin', 'admin', 'staff'], true); }

function is_order_assigned_to_staff($order_id, $staff_id, $conn = null) {
    $order_id = intval($order_id);
    $staff_id = intval($staff_id);
    $db = $conn ?: get_db_connection();
    if ($order_id <= 0 || $staff_id <= 0 || !$db) return false;

    $stmt = $db->prepare("SELECT 1 FROM `order_staff_assignments` osa INNER JOIN `admin_users` au ON au.`id` = osa.`staff_id` WHERE osa.`order_id` = ? AND osa.`staff_id` = ? AND au.`role` = 'staff' AND au.`status` = 'active' LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('ii', $order_id, $staff_id);
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    $assigned = (bool)$stmt->get_result()->fetch_row();
    $stmt->close();
    return $assigned;
}

function resolve_explicit_role_param() {
    $r = trim((string)($_GET['as_role'] ?? $_POST['as_role'] ?? ''));
    return in_array($r, ['owner', 'super_admin', 'admin', 'staff'], true) ? $r : '';
}

function clear_active_role_context_globals() {
    unset(
        $_SESSION['admin_logged_in'], $_SESSION['admin_id'], $_SESSION['admin_user'],
        $_SESSION['admin_name'], $_SESSION['admin_role'], $_SESSION['admin_email'],
        $_SESSION['admin_phone'], $_SESSION['last_activity'], $_SESSION['user_ip'],
        $_SESSION['user_agent'], $_SESSION['login_history_id']
    );
}

function hydrate_role_session_context($role) {
    if (empty($_SESSION['role_sessions'][$role])) {
        clear_active_role_context_globals();
        return false;
    }
    $ctx = $_SESSION['role_sessions'][$role];
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = $ctx['admin_id'];
    $_SESSION['admin_user'] = $ctx['admin_user'];
    $_SESSION['admin_name'] = $ctx['admin_name'];
    $_SESSION['admin_role'] = $role;
    $_SESSION['admin_email'] = $ctx['admin_email'] ?? '';
    $_SESSION['admin_phone'] = $ctx['admin_phone'] ?? '';
    $_SESSION['last_activity'] = $ctx['last_activity'] ?? time();
    $_SESSION['user_ip'] = $ctx['user_ip'] ?? get_client_ip();
    $_SESSION['user_agent'] = $ctx['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
    $_SESSION['login_history_id'] = $ctx['login_history_id'] ?? null;
    @setcookie('rkm_active_role', $role, 0, '/');
    return true;
}

function sync_role_session_context($requested_role = null) {
    $sessions = $_SESSION['role_sessions'] ?? [];
    if (empty($sessions)) {
        clear_active_role_context_globals();
        return null;
    }
    $explicit = $requested_role ?: resolve_explicit_role_param();
    if ($explicit !== '') {
        if (isset($sessions[$explicit])) {
            hydrate_role_session_context($explicit);
            return $explicit;
        }
        clear_active_role_context_globals();
        return null;
    }
    $cookie_role = trim((string)($_COOKIE['rkm_active_role'] ?? ''));
    if ($cookie_role !== '' && isset($sessions[$cookie_role])) {
        hydrate_role_session_context($cookie_role);
        return $cookie_role;
    }
    $current = $_SESSION['admin_role'] ?? '';
    if ($current !== '' && isset($sessions[$current])) {
        hydrate_role_session_context($current);
        return $current;
    }
    $first = array_key_first($sessions);
    if ($first !== null) {
        hydrate_role_session_context($first);
        return $first;
    }
    clear_active_role_context_globals();
    return null;
}

function register_role_session($user_data, $history_id = null) {
    @session_regenerate_id(true);
    $role = $user_data['role'] ?? 'staff';
    $now = time();
    if (!isset($_SESSION['role_sessions']) || !is_array($_SESSION['role_sessions'])) {
        $_SESSION['role_sessions'] = [];
    }
    $_SESSION['role_sessions'][$role] = [
        'admin_id' => (int)$user_data['id'],
        'admin_user' => (string)$user_data['username'],
        'admin_name' => (string)$user_data['name'],
        'admin_role' => $role,
        'admin_email' => (string)($user_data['email'] ?? ''),
        'admin_phone' => (string)($user_data['phone'] ?? ''),
        'last_activity' => $now,
        'login_time' => $now,
        'user_ip' => get_client_ip(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        'login_history_id' => $history_id
    ];
    hydrate_role_session_context($role);
}

/**
 * Audit & Security Loggers
 */
function log_activity($action, $details = '', $user_id = null, $username = null, $role = null) {
    $conn = get_db_connection();
    if (!$conn) return false;
    $uid = $user_id ?? ($_SESSION['admin_id'] ?? null);
    $uname = $username ?? ($_SESSION['admin_user'] ?? 'System');
    $urole = $role ?? ($_SESSION['admin_role'] ?? 'guest');
    $ip = get_client_ip();
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 255);
    $stmt = $conn->prepare("INSERT INTO `activity_logs` (`user_id`, `username`, `role`, `action`, `details`, `ip_address`, `user_agent`) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) return false;
    $stmt->bind_param('issssss', $uid, $uname, $urole, $action, $details, $ip, $ua);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function log_security($event_type, $severity = 'Medium', $details = '', $username_attempted = '') {
    $conn = get_db_connection();
    if (!$conn) return false;
    $ip = get_client_ip();
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 255);
    if (!in_array($severity, ['Low', 'Medium', 'High', 'Critical'], true)) $severity = 'Medium';
    $stmt = $conn->prepare("INSERT INTO `security_logs` (`event_type`, `severity`, `ip_address`, `user_agent`, `username_attempted`, `details`) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) return false;
    $stmt->bind_param('ssssss', $event_type, $severity, $ip, $ua, $username_attempted, $details);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function log_login_history($user_id, $username, $role, $status = 'Success', $otp_status = 'Verified') {
    $conn = get_db_connection();
    if (!$conn) return null;
    $ip = get_client_ip();
    $parsed = parse_user_agent();
    $status_clean = ($status === 'Failed') ? 'Failed' : 'Success';
    $stmt = $conn->prepare("INSERT INTO `login_history` (`user_id`, `username`, `role`, `ip_address`, `browser`, `os`, `device`, `login_time`, `status`, `otp_status`, `location`) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, 'India')");
    if (!$stmt) return null;
    $stmt->bind_param('issssssss', $user_id, $username, $role, $ip, $parsed['browser'], $parsed['os'], $parsed['device'], $status_clean, $otp_status);
    $stmt->execute();
    $hid = $stmt->insert_id ?: null;
    $stmt->close();
    return $hid;
}

function log_logout_history($target_role = null) {
    $conn = get_db_connection();
    if (!$conn) return false;
    $role = $target_role ?: ($_SESSION['admin_role'] ?? '');
    $hid = $role && isset($_SESSION['role_sessions'][$role]['login_history_id'])
        ? intval($_SESSION['role_sessions'][$role]['login_history_id'])
        : intval($_SESSION['login_history_id'] ?? 0);
    $login_ts = $role && isset($_SESSION['role_sessions'][$role]['login_time'])
        ? intval($_SESSION['role_sessions'][$role]['login_time'])
        : 0;
    if ($hid <= 0) return false;
    $diff = $login_ts > 0 ? max(1, time() - $login_ts) : 0;
    $mins = floor($diff / 60);
    $secs = $diff % 60;
    $dur = $mins > 0 ? "{$mins}m {$secs}s" : "{$secs}s";
    $stmt = $conn->prepare("UPDATE `login_history` SET `logout_time` = NOW(), `session_duration` = ? WHERE `id` = ?");
    if (!$stmt) return false;
    $stmt->bind_param('si', $dur, $hid);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function is_login_locked($ip, $login_id) {
    $conn = get_db_connection();
    if (!$conn) return false;
    @mysqli_query($conn, "DELETE FROM `login_attempts` WHERE `attempted_at` < DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM `login_attempts` WHERE (`ip_address` = ? OR `username` = ?) AND `attempted_at` >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    if (!$stmt) return false;
    $u = substr((string)$login_id, 0, 50);
    $stmt->bind_param('ss', $ip, $u);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return intval($row['cnt'] ?? 0) >= 5;
}

function record_failed_login($ip, $login_id) {
    $conn = get_db_connection();
    if (!$conn) return false;
    $u = substr((string)$login_id, 0, 50);
    $stmt = $conn->prepare("INSERT INTO `login_attempts` (`ip_address`, `username`, `attempted_at`) VALUES (?, ?, NOW())");
    if ($stmt) {
        $stmt->bind_param('ss', $ip, $u);
        $stmt->execute();
        $stmt->close();
    }
    return true;
}

function clear_failed_logins($ip, $login_id = '') {
    $conn = get_db_connection();
    if (!$conn) return false;
    $stmt = $conn->prepare("DELETE FROM `login_attempts` WHERE `ip_address` = ? OR `username` = ?");
    if ($stmt) {
        $u = substr((string)$login_id, 0, 50);
        $stmt->bind_param('ss', $ip, $u);
        $stmt->execute();
        $stmt->close();
    }
    return true;
}

/**
 * Enterprise shipment timeline (with backward-compatible legacy status support)
 */
function get_order_workflow_steps() {
    return [
        'Order Placed',
        'Payment Verified',
        'Processing',
        'Packed',
        'Quality Checked',
        'Ready To Dispatch',
        'Dispatched',
        'Out For Delivery',
        'Delivered'
    ];
}

function get_all_valid_order_statuses() {
    return array_merge(
        get_order_workflow_steps(),
        ['Confirmed', 'Shipped', 'In Transit', 'Out for Delivery', 'New', 'Cancelled', 'Returned', 'Refunded']
    );
}

function to_gu_digits($val) {
    return strtr((string)$val, ['0'=>'૦','1'=>'૧','2'=>'૨','3'=>'૩','4'=>'૪','5'=>'૫','6'=>'૬','7'=>'૭','8'=>'૮','9'=>'૯']);
}

function translate_weight_gu($weight) {
    $map = [
        '10 KG Box' => '૧૦ કિલો બોક્સ',
        '5 KG Box' => '૫ કિલો બોક્સ',
        '20 KG (2x10kg)' => '૨૦ કિલો (૨×૧૦ કિલો)',
        '1 Liter Bottle' => '૧ લિટર બોટલ',
        '1 Litre Bottle' => '૧ લિટર બોટલ',
        '2 Liters (2x1L)' => '૨ લિટર (૨×૧ લિટર)',
        'Combo Pack' => 'કોમ્બો પેક',
        'Combo Crate' => 'કોમ્બો ક્રેટ'
    ];
    if (isset($map[$weight])) return $map[$weight];
    $gu = strtr((string)$weight, [
        'KG' => 'કિલો', 'Kg' => 'કિલો', 'kg' => 'કિલો',
        'Box' => 'બોક્સ', 'Liters' => 'લિટર', 'Liter' => 'લિટર',
        'Litres' => 'લિટર', 'Litre' => 'લિટર', 'Bottle' => 'બોટલ',
        'Pack' => 'પેક', 'Crate' => 'ક્રેટ'
    ]);
    return to_gu_digits($gu);
}

function reserve_order_inventory($order_id, $product_id, $quantity, $conn, $actor = 'System') {
    if (!$conn || $order_id <= 0 || $product_id <= 0 || $quantity <= 0) return false;

    $batch_stmt = $conn->prepare(
        "SELECT b.`id`, b.`warehouse_id`, b.`quantity`
         FROM `inventory_batches` b
         INNER JOIN `warehouses` w ON w.`id` = b.`warehouse_id`
         WHERE b.`product_id` = ? AND b.`quantity` > 0 AND w.`status` = 'active'
         ORDER BY w.`is_default` DESC, (b.`expiry_date` IS NULL) ASC,
                  b.`expiry_date` ASC, b.`received_at` ASC, b.`id` ASC
         FOR UPDATE"
    );
    if (!$batch_stmt) throw new RuntimeException('Could not prepare inventory batch allocation.');
    $batch_stmt->bind_param('i', $product_id);
    if (!$batch_stmt->execute()) {
        $batch_stmt->close();
        throw new RuntimeException('Could not lock inventory batches.');
    }
    $batches = $batch_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $batch_stmt->close();

    $available = 0;
    foreach ($batches as $batch) $available += intval($batch['quantity']);
    if ($available < $quantity) return false;

    $remaining = $quantity;
    foreach ($batches as $batch) {
        if ($remaining <= 0) break;
        $batch_id = intval($batch['id']);
        $warehouse_id = intval($batch['warehouse_id']);
        $before = intval($batch['quantity']);
        $allocated = min($before, $remaining);
        $after = $before - $allocated;

        $update = $conn->prepare("UPDATE `inventory_batches` SET `quantity` = ? WHERE `id` = ? AND `quantity` = ?");
        if (!$update) throw new RuntimeException('Could not prepare batch reservation.');
        $update->bind_param('iii', $after, $batch_id, $before);
        if (!$update->execute() || $update->affected_rows !== 1) {
            $update->close();
            throw new RuntimeException('Inventory batch changed during order reservation.');
        }
        $update->close();

        $reservation = $conn->prepare(
            "INSERT INTO `order_inventory_reservations`
                (`order_id`,`product_id`,`warehouse_id`,`batch_id`,`quantity`,`status`)
             VALUES (?,?,?,?,?,'reserved')
             ON DUPLICATE KEY UPDATE `quantity` = `quantity` + VALUES(`quantity`), `status` = 'reserved'"
        );
        if (!$reservation) throw new RuntimeException('Could not prepare order inventory reservation.');
        $reservation->bind_param('iiiii', $order_id, $product_id, $warehouse_id, $batch_id, $allocated);
        if (!$reservation->execute()) {
            $reservation->close();
            throw new RuntimeException('Could not record order inventory reservation.');
        }
        $reservation->close();

        $movement_quantity = -$allocated;
        $after_note = 'Reserved for order #' . $order_id;
        $movement = $conn->prepare(
            "INSERT INTO `inventory_movements`
                (`product_id`,`warehouse_id`,`batch_id`,`order_id`,`movement_type`,`quantity`,
                 `stock_before`,`stock_after`,`reference_note`,`created_by`)
             VALUES (?,?,?,?,'order_reserve',?,?,?,?,?)"
        );
        if (!$movement) throw new RuntimeException('Could not prepare inventory reservation history.');
        $movement->bind_param(
            'iiiiiiiss',
            $product_id,
            $warehouse_id,
            $batch_id,
            $order_id,
            $movement_quantity,
            $before,
            $after,
            $after_note,
            $actor
        );
        if (!$movement->execute()) {
            $movement->close();
            throw new RuntimeException('Could not record inventory reservation history.');
        }
        $movement->close();
        $remaining -= $allocated;
    }

    return $remaining === 0;
}

function change_product_stock_in_transaction($conn, $product_id, $new_stock, $actor, $note, $is_available = null) {
    if (!$conn || $product_id <= 0 || $new_stock < 0) return false;
    $product_stmt = $conn->prepare("SELECT `stock` FROM `products` WHERE `id` = ? AND `is_deleted` = 0 LIMIT 1 FOR UPDATE");
    if (!$product_stmt) throw new RuntimeException('Could not prepare product stock adjustment.');
    $product_stmt->bind_param('i', $product_id);
    if (!$product_stmt->execute()) {
        $product_stmt->close();
        throw new RuntimeException('Could not lock product stock.');
    }
    $product = $product_stmt->get_result()->fetch_assoc();
    $product_stmt->close();
    if (!$product) throw new RuntimeException('Product not found for stock adjustment.');

    $before = intval($product['stock']);
    $delta = $new_stock - $before;
    if ($delta > 0) {
        $warehouse_stmt = $conn->prepare("SELECT `id` FROM `warehouses` WHERE `status` = 'active' ORDER BY `is_default` DESC,`id` ASC LIMIT 1");
        if (!$warehouse_stmt || !$warehouse_stmt->execute()) {
            if ($warehouse_stmt) $warehouse_stmt->close();
            throw new RuntimeException('Could not find an active warehouse for stock adjustment.');
        }
        $warehouse = $warehouse_stmt->get_result()->fetch_assoc();
        $warehouse_stmt->close();
        if (!$warehouse) throw new RuntimeException('No active warehouse is available.');

        $warehouse_id = intval($warehouse['id']);
        $batch_code = 'ADJ-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $batch_insert = $conn->prepare(
            "INSERT INTO `inventory_batches` (`product_id`,`warehouse_id`,`batch_code`,`quantity`,`created_by`)
             VALUES (?,?,?,?,?)"
        );
        if (!$batch_insert) throw new RuntimeException('Could not prepare adjustment batch creation.');
        $batch_insert->bind_param('iisis', $product_id, $warehouse_id, $batch_code, $delta, $actor);
        if (!$batch_insert->execute()) {
            $batch_insert->close();
            throw new RuntimeException('Could not create adjustment inventory batch.');
        }
        $batch_id = intval($batch_insert->insert_id);
        $batch_insert->close();

        $movement_quantity = $delta;
        $batch_before = 0;
        $batch_after = $delta;
        $movement_type = 'adjustment_in';
        $movement = $conn->prepare(
            "INSERT INTO `inventory_movements`
                (`product_id`,`warehouse_id`,`batch_id`,`movement_type`,`quantity`,`stock_before`,`stock_after`,`reference_note`,`created_by`)
             VALUES (?,?,?,?,?,?,?,?,?)"
        );
        if (!$movement) throw new RuntimeException('Could not prepare stock adjustment history.');
        $movement->bind_param('iiisiiiss', $product_id, $warehouse_id, $batch_id, $movement_type, $movement_quantity, $batch_before, $batch_after, $note, $actor);
        if (!$movement->execute()) {
            $movement->close();
            throw new RuntimeException('Could not record stock adjustment history.');
        }
        $movement->close();
    } elseif ($delta < 0) {
        $needed = abs($delta);
        $batch_stmt = $conn->prepare(
            "SELECT b.`id`,b.`warehouse_id`,b.`quantity`
             FROM `inventory_batches` b
             INNER JOIN `warehouses` w ON w.`id` = b.`warehouse_id`
             WHERE b.`product_id` = ? AND b.`quantity` > 0 AND w.`status` = 'active'
             ORDER BY w.`is_default` DESC,(b.`expiry_date` IS NULL) ASC,
                      b.`expiry_date` ASC,b.`received_at` ASC,b.`id` ASC
             FOR UPDATE"
        );
        if (!$batch_stmt) throw new RuntimeException('Could not prepare stock adjustment batches.');
        $batch_stmt->bind_param('i', $product_id);
        if (!$batch_stmt->execute()) {
            $batch_stmt->close();
            throw new RuntimeException('Could not lock stock adjustment batches.');
        }
        $batches = $batch_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $batch_stmt->close();
        $available = 0;
        foreach ($batches as $batch) $available += intval($batch['quantity']);
        if ($available < $needed) return false;

        $remaining = $needed;
        foreach ($batches as $batch) {
            if ($remaining <= 0) break;
            $batch_id = intval($batch['id']);
            $warehouse_id = intval($batch['warehouse_id']);
            $batch_before = intval($batch['quantity']);
            $removed = min($batch_before, $remaining);
            $batch_after = $batch_before - $removed;
            $batch_update = $conn->prepare("UPDATE `inventory_batches` SET `quantity` = ? WHERE `id` = ? AND `quantity` = ?");
            if (!$batch_update) throw new RuntimeException('Could not prepare batch stock adjustment.');
            $batch_update->bind_param('iii', $batch_after, $batch_id, $batch_before);
            if (!$batch_update->execute() || $batch_update->affected_rows !== 1) {
                $batch_update->close();
                throw new RuntimeException('Inventory batch changed during stock adjustment.');
            }
            $batch_update->close();

            $movement_quantity = -$removed;
            $movement_type = 'adjustment_out';
            $movement = $conn->prepare(
                "INSERT INTO `inventory_movements`
                    (`product_id`,`warehouse_id`,`batch_id`,`movement_type`,`quantity`,`stock_before`,`stock_after`,`reference_note`,`created_by`)
                 VALUES (?,?,?,?,?,?,?,?,?)"
            );
            if (!$movement) throw new RuntimeException('Could not prepare stock adjustment history.');
            $movement->bind_param('iiisiiiss', $product_id, $warehouse_id, $batch_id, $movement_type, $movement_quantity, $batch_before, $batch_after, $note, $actor);
            if (!$movement->execute()) {
                $movement->close();
                throw new RuntimeException('Could not record stock adjustment history.');
            }
            $movement->close();
            $remaining -= $removed;
        }
    }

    if ($is_available === null) {
        $update = $conn->prepare("UPDATE `products` SET `stock` = ? WHERE `id` = ?");
        if (!$update) throw new RuntimeException('Could not prepare product stock update.');
        $update->bind_param('ii', $new_stock, $product_id);
    } else {
        $update = $conn->prepare("UPDATE `products` SET `stock` = ?, `is_available` = ? WHERE `id` = ?");
        if (!$update) throw new RuntimeException('Could not prepare product stock and availability update.');
        $update->bind_param('iii', $new_stock, $is_available, $product_id);
    }
    if (!$update->execute()) {
        $update->close();
        throw new RuntimeException('Could not update product stock.');
    }
    $update->close();

    if ($delta !== 0) {
        $log = $conn->prepare(
            "INSERT INTO `stock_logs`
                (`product_id`,`change_type`,`quantity_change`,`stock_before`,`stock_after`,`reference_note`,`created_by`)
             VALUES (?,'adjustment',?,?,?,?,?)"
        );
        if (!$log) throw new RuntimeException('Could not prepare product stock ledger entry.');
        $log->bind_param('iiiiss', $product_id, $delta, $before, $new_stock, $note, $actor);
        if (!$log->execute()) {
            $log->close();
            throw new RuntimeException('Could not record product stock ledger entry.');
        }
        $log->close();
    }
    return true;
}

function set_product_stock_with_batches($product_id, $new_stock, $conn = null, $actor = 'Admin', $note = 'Manual stock adjustment', $is_available = null) {
    $db = $conn ?: get_db_connection();
    if (!$db || $product_id <= 0 || $new_stock < 0) return false;
    if (!$db->begin_transaction()) {
        error_log('Could not begin product stock adjustment: ' . $db->error);
        return false;
    }
    try {
        if (!change_product_stock_in_transaction($db, $product_id, $new_stock, (string)$actor, (string)$note, $is_available)) {
            $db->rollback();
            return false;
        }
        if (!$db->commit()) throw new RuntimeException('Could not commit product stock adjustment.');
        return true;
    } catch (Throwable $ex) {
        $db->rollback();
        error_log('Product stock adjustment failed for product #' . $product_id . ': ' . $ex->getMessage());
        return false;
    }
}

function restore_order_stock_in_transaction($order_id, $db, $actor) {
    $st = $db->prepare(
        "SELECT `tracking_id`, `order_items`, `inventory_released_at`
         FROM `orders` WHERE `id` = ? LIMIT 1 FOR UPDATE"
    );
    if (!$st) throw new RuntimeException('Could not prepare order inventory release.');
    $st->bind_param('i', $order_id);
    if (!$st->execute()) {
        $st->close();
        throw new RuntimeException('Could not lock the order for inventory release.');
    }
    $ord = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$ord) return false;
    if (!empty($ord['inventory_released_at'])) return true;

    $reservation_stmt = $db->prepare(
        "SELECT `id`, `product_id`, `warehouse_id`, `batch_id`, `quantity`
         FROM `order_inventory_reservations`
         WHERE `order_id` = ? AND `status` IN ('reserved','confirmed')
         ORDER BY `product_id`, `batch_id`"
    );
    if (!$reservation_stmt) throw new RuntimeException('Could not prepare reserved inventory lookup.');
    $reservation_stmt->bind_param('i', $order_id);
    if (!$reservation_stmt->execute()) {
        $reservation_stmt->close();
        throw new RuntimeException('Could not load reserved inventory.');
    }
    $reservations = $reservation_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $reservation_stmt->close();

    $quantities = [];
    foreach ($reservations as $reservation) {
        $product_id = intval($reservation['product_id']);
        $quantities[$product_id] = ($quantities[$product_id] ?? 0) + intval($reservation['quantity']);
    }

    $legacy_items = [];
    if (!$reservations) {
        $items = json_decode((string)$ord['order_items'], true);
        if (!is_array($items)) throw new RuntimeException('Order inventory details are invalid.');
        foreach ($items as $item) {
            $product_id = intval($item['id'] ?? 0);
            $quantity = intval($item['quantity'] ?? 0);
            if ($product_id > 0 && $quantity > 0) {
                $legacy_items[$product_id] = ($legacy_items[$product_id] ?? 0) + $quantity;
                $quantities[$product_id] = ($quantities[$product_id] ?? 0) + $quantity;
            }
        }
    }

    $product_rows = [];
    $product_ids = array_keys($quantities);
    sort($product_ids, SORT_NUMERIC);
    foreach ($product_ids as $product_id) {
        $product_stmt = $db->prepare("SELECT `stock`, `sold_count` FROM `products` WHERE `id` = ? LIMIT 1 FOR UPDATE");
        if (!$product_stmt) throw new RuntimeException('Could not prepare product inventory release.');
        $product_stmt->bind_param('i', $product_id);
        if (!$product_stmt->execute()) {
            $product_stmt->close();
            throw new RuntimeException('Could not lock product inventory for release.');
        }
        $product = $product_stmt->get_result()->fetch_assoc();
        $product_stmt->close();
        if (!$product) throw new RuntimeException('A reserved product no longer exists.');
        $product_rows[$product_id] = $product;
    }

    foreach ($reservations as $reservation) {
        $batch_id = intval($reservation['batch_id']);
        $quantity = intval($reservation['quantity']);
        $product_id = intval($reservation['product_id']);
        $warehouse_id = intval($reservation['warehouse_id']);
        $batch_stmt = $db->prepare("SELECT `quantity` FROM `inventory_batches` WHERE `id` = ? LIMIT 1 FOR UPDATE");
        if (!$batch_stmt) throw new RuntimeException('Could not prepare reserved batch release.');
        $batch_stmt->bind_param('i', $batch_id);
        if (!$batch_stmt->execute()) {
            $batch_stmt->close();
            throw new RuntimeException('Could not lock the reserved batch.');
        }
        $batch = $batch_stmt->get_result()->fetch_assoc();
        $batch_stmt->close();
        if (!$batch) throw new RuntimeException('A reserved inventory batch no longer exists.');

        $before = intval($batch['quantity']);
        $after = $before + $quantity;
        $batch_update = $db->prepare("UPDATE `inventory_batches` SET `quantity` = ? WHERE `id` = ?");
        if (!$batch_update) throw new RuntimeException('Could not prepare reserved batch restoration.');
        $batch_update->bind_param('ii', $after, $batch_id);
        if (!$batch_update->execute()) {
            $batch_update->close();
            throw new RuntimeException('Could not restore the reserved batch.');
        }
        $batch_update->close();

        $release = $db->prepare("UPDATE `order_inventory_reservations` SET `status` = 'released' WHERE `id` = ? AND `status` IN ('reserved','confirmed')");
        if (!$release) throw new RuntimeException('Could not prepare reservation release.');
        $reservation_id = intval($reservation['id']);
        $release->bind_param('i', $reservation_id);
        if (!$release->execute() || $release->affected_rows !== 1) {
            $release->close();
            throw new RuntimeException('Order inventory reservation changed during release.');
        }
        $release->close();

        $note = 'Released on cancellation (' . ($ord['tracking_id'] ?: '#' . $order_id) . ')';
        $movement = $db->prepare(
            "INSERT INTO `inventory_movements`
                (`product_id`,`warehouse_id`,`batch_id`,`order_id`,`movement_type`,`quantity`,
                 `stock_before`,`stock_after`,`reference_note`,`created_by`)
             VALUES (?,?,?,?,'order_release',?,?,?,?,?)"
        );
        if (!$movement) throw new RuntimeException('Could not prepare inventory release history.');
        $movement->bind_param('iiiiiiiss', $product_id, $warehouse_id, $batch_id, $order_id, $quantity, $before, $after, $note, $actor);
        if (!$movement->execute()) {
            $movement->close();
            throw new RuntimeException('Could not record inventory release history.');
        }
        $movement->close();
    }

    if ($legacy_items) {
        $warehouse_stmt = $db->prepare("SELECT `id` FROM `warehouses` WHERE `status` = 'active' ORDER BY `is_default` DESC, `id` ASC LIMIT 1");
        if (!$warehouse_stmt || !$warehouse_stmt->execute()) {
            if ($warehouse_stmt) $warehouse_stmt->close();
            throw new RuntimeException('Could not find an active warehouse for legacy order stock.');
        }
        $warehouse = $warehouse_stmt->get_result()->fetch_assoc();
        $warehouse_stmt->close();
        if (!$warehouse) throw new RuntimeException('No active warehouse is available for legacy order stock.');
        $warehouse_id = intval($warehouse['id']);

        foreach ($legacy_items as $product_id => $quantity) {
            $batch_code = 'RETURN-' . $order_id . '-' . $product_id;
            $find_batch = $db->prepare("SELECT `id`, `quantity` FROM `inventory_batches` WHERE `warehouse_id` = ? AND `product_id` = ? AND `batch_code` = ? LIMIT 1 FOR UPDATE");
            if (!$find_batch) throw new RuntimeException('Could not prepare legacy return batch lookup.');
            $find_batch->bind_param('iis', $warehouse_id, $product_id, $batch_code);
            if (!$find_batch->execute()) {
                $find_batch->close();
                throw new RuntimeException('Could not load the legacy return batch.');
            }
            $batch = $find_batch->get_result()->fetch_assoc();
            $find_batch->close();
            $before = intval($batch['quantity'] ?? 0);
            $after = $before + $quantity;

            if ($batch) {
                $batch_id = intval($batch['id']);
                $batch_update = $db->prepare("UPDATE `inventory_batches` SET `quantity` = ? WHERE `id` = ?");
                if (!$batch_update) throw new RuntimeException('Could not prepare legacy batch restoration.');
                $batch_update->bind_param('ii', $after, $batch_id);
                if (!$batch_update->execute()) {
                    $batch_update->close();
                    throw new RuntimeException('Could not restore legacy order stock.');
                }
                $batch_update->close();
            } else {
                $batch_insert = $db->prepare(
                    "INSERT INTO `inventory_batches` (`product_id`,`warehouse_id`,`batch_code`,`quantity`,`created_by`)
                     VALUES (?,?,?,?,?)"
                );
                if (!$batch_insert) throw new RuntimeException('Could not prepare legacy return batch creation.');
                $batch_insert->bind_param('iisis', $product_id, $warehouse_id, $batch_code, $quantity, $actor);
                if (!$batch_insert->execute()) {
                    $batch_insert->close();
                    throw new RuntimeException('Could not create legacy return batch.');
                }
                $batch_id = intval($batch_insert->insert_id);
                $batch_insert->close();
            }

            $note = 'Released on cancellation (' . ($ord['tracking_id'] ?: '#' . $order_id) . ')';
            $movement = $db->prepare(
                "INSERT INTO `inventory_movements`
                    (`product_id`,`warehouse_id`,`batch_id`,`order_id`,`movement_type`,`quantity`,
                     `stock_before`,`stock_after`,`reference_note`,`created_by`)
                 VALUES (?,?,?,?,'order_release',?,?,?,?,?)"
            );
            if (!$movement) throw new RuntimeException('Could not prepare legacy inventory release history.');
            $movement->bind_param('iiiiiiiss', $product_id, $warehouse_id, $batch_id, $order_id, $quantity, $before, $after, $note, $actor);
            if (!$movement->execute()) {
                $movement->close();
                throw new RuntimeException('Could not record legacy inventory release history.');
            }
            $movement->close();
        }
    }

    foreach ($quantities as $product_id => $quantity) {
        $before = intval($product_rows[$product_id]['stock']);
        $after = $before + $quantity;
        $sold = max(0, intval($product_rows[$product_id]['sold_count']) - $quantity);
        $update = $db->prepare("UPDATE `products` SET `stock` = ?, `sold_count` = ?, `is_available` = 1 WHERE `id` = ?");
        if (!$update) throw new RuntimeException('Could not prepare product stock restoration.');
        $update->bind_param('iii', $after, $sold, $product_id);
        if (!$update->execute()) {
            $update->close();
            throw new RuntimeException('Could not restore product stock.');
        }
        $update->close();

        $note = 'Restored on order cancellation (' . ($ord['tracking_id'] ?: '#' . $order_id) . ')';
        $log = $db->prepare(
            "INSERT INTO `stock_logs`
                (`product_id`,`change_type`,`quantity_change`,`stock_before`,`stock_after`,`reference_note`,`created_by`)
             VALUES (?,'return',?,?,?,?,?)"
        );
        if (!$log) throw new RuntimeException('Could not prepare stock restoration log.');
        $log->bind_param('iiiiss', $product_id, $quantity, $before, $after, $note, $actor);
        if (!$log->execute()) {
            $log->close();
            throw new RuntimeException('Could not record product stock restoration.');
        }
        $log->close();
    }

    $released = $db->prepare("UPDATE `orders` SET `inventory_released_at` = NOW() WHERE `id` = ? AND `inventory_released_at` IS NULL");
    if (!$released) throw new RuntimeException('Could not prepare order inventory release marker.');
    $released->bind_param('i', $order_id);
    if (!$released->execute()) {
        $released->close();
        throw new RuntimeException('Could not mark order inventory as released.');
    }
    $released->close();
    return true;
}

function restore_order_stock($order_id, $conn = null, $actor = 'Admin') {
    $db = $conn ?: get_db_connection();
    if (!$db || $order_id <= 0) return false;
    if (!$db->begin_transaction()) {
        error_log('Could not begin order inventory release transaction: ' . $db->error);
        return false;
    }
    try {
        $restored = restore_order_stock_in_transaction($order_id, $db, (string)$actor);
        if (!$restored || !$db->commit()) throw new RuntimeException('Could not commit order inventory release.');
        return true;
    } catch (Throwable $ex) {
        $db->rollback();
        error_log('Order inventory release failed for order #' . $order_id . ': ' . $ex->getMessage());
        return false;
    }
}

function cancel_order_and_restore_stock($order_id, $conn = null, $actor = 'Admin') {
    $db = $conn ?: get_db_connection();
    if (!$db || $order_id <= 0 || !$db->begin_transaction()) return false;
    try {
        $lock = $db->prepare("SELECT `id`,`order_status` FROM `orders` WHERE `id` = ? AND `is_deleted` = 0 LIMIT 1 FOR UPDATE");
        if (!$lock) throw new RuntimeException('Could not prepare order cancellation.');
        $lock->bind_param('i', $order_id);
        if (!$lock->execute()) {
            $lock->close();
            throw new RuntimeException('Could not lock the order for cancellation.');
        }
        $order = $lock->get_result()->fetch_assoc();
        $lock->close();
        if (!$order) throw new RuntimeException('Order not found for cancellation.');
        if ($order['order_status'] === 'Cancelled') {
            if (!$db->commit()) throw new RuntimeException('Could not finish the already-cancelled order update.');
            return true;
        }

        $cancel = $db->prepare("UPDATE `orders` SET `order_status` = 'Cancelled' WHERE `id` = ?");
        if (!$cancel) throw new RuntimeException('Could not prepare order cancellation update.');
        $cancel->bind_param('i', $order_id);
        if (!$cancel->execute()) {
            $cancel->close();
            throw new RuntimeException('Could not cancel the order.');
        }
        $cancel->close();

        if (!restore_order_stock_in_transaction($order_id, $db, (string)$actor)) {
            throw new RuntimeException('Could not release inventory for the cancelled order.');
        }
        if (!$db->commit()) throw new RuntimeException('Could not commit order cancellation.');
        return true;
    } catch (Throwable $ex) {
        $db->rollback();
        error_log('Order cancellation failed for order #' . $order_id . ': ' . $ex->getMessage());
        return false;
    }
}
