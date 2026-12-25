<?php
/**
 * config/database.php
 * Primary MySQL Database Connection & Settings Helpers for Raj Krupa Mango Farm.
 * Connects strictly to the existing `raj_krupa_mango_farm` schema without creating
 * duplicate tables or altering existing records.
 */

/**
 * Production & Environment Configuration Layer
 * Supports Apache SetEnv / hosting environment variables (`RKM_DB_HOST`, etc.) with clean XAMPP local fallback.
 */
if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('RKM_DB_HOST') ?: 'localhost');
    define('DB_USER', getenv('RKM_DB_USER') ?: 'root');
    define('DB_PASS', getenv('RKM_DB_PASS') !== false ? getenv('RKM_DB_PASS') : '');
    define('DB_NAME', getenv('RKM_DB_NAME') ?: 'raj_krupa_mango_farm');
}

// Production-safe PHP error handling: hide raw warnings in production while logging errors internally
if (function_exists('is_local_dev_env') || isset($_SERVER['HTTP_HOST'])) {
    $host_check = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
    if ($host_check !== '' && !in_array($host_check, ['localhost', '127.0.0.1', '::1'], true)) {
        @ini_set('display_errors', '0');
        @ini_set('log_errors', '1');
    }
}

mysqli_report(MYSQLI_REPORT_OFF);

/**
 * Returns a shared MySQLi connection to the existing database, or null if offline.
 */
function get_db_connection() {
    static $conn = null;
    static $attempted = false;

    if ($attempted) {
        return ($conn && @mysqli_ping($conn)) ? $conn : null;
    }
    $attempted = true;

    $link = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$link) {
        return null;
    }

    mysqli_set_charset($link, 'utf8mb4');
    @mysqli_query($link, "SET time_zone = '+05:30'");
    $conn = $link;
    return $conn;
}

/**
 * Detects whether the application is running on a local development host.
 */
function is_local_dev_env() {
    $host = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
    $host_only = explode(':', $host)[0];
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));

    if (in_array($host_only, ['localhost', '127.0.0.1', '::1'], true)) {
        return true;
    }
    if (in_array($remote, ['127.0.0.1', '::1'], true) && $host_only === '') {
        return true;
    }
    return false;
}

/**
 * Fetches a single setting value from `settings` by `setting_key`.
 */
function get_setting_value($key, $default = '', $conn = null) {
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $db = $conn ?: get_db_connection();
    if (!$db) {
        return $default;
    }

    $stmt = $db->prepare("SELECT `setting_value` FROM `settings` WHERE `setting_key` = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        if ($row && $row['setting_value'] !== null && $row['setting_value'] !== '') {
            $cache[$key] = $row['setting_value'];
            return $row['setting_value'];
        }
    }
    return $default;
}

/**
 * Loads all key-value pairs from the `settings` table.
 */
function get_all_settings($conn = null) {
    $db = $conn ?: get_db_connection();
    $settings = [];
    if (!$db) {
        return $settings;
    }
    $res = @mysqli_query($db, "SELECT `setting_key`, `setting_value` FROM `settings`");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings;
}

/**
 * Inserts or updates a key inside the `settings` table.
 */
function update_setting($key, $value, $conn = null) {
    $db = $conn ?: get_db_connection();
    if (!$db) {
        return false;
    }
    $stmt = $db->prepare("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");
    if (!$stmt) {
        return false;
    }
    $val = (string)$value;
    $stmt->bind_param('ss', $key, $val);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}
