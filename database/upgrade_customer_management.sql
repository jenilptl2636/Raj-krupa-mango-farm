-- Additive customer CRM, authentication audit, and device-management migration.
-- Run against the existing Raj Krupa Mango Farm database.
SET NAMES utf8mb4;

ALTER TABLE `customers`
    ADD COLUMN IF NOT EXISTS `username` varchar(80) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `alternate_phone` varchar(20) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `whatsapp_number` varchar(20) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `gender` varchar(30) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `date_of_birth` date DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `language` varchar(10) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `state` varchar(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `district` varchar(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `village` varchar(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `profile_photo` varchar(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `account_type` varchar(40) NOT NULL DEFAULT 'customer',
    ADD COLUMN IF NOT EXISTS `email_verified_at` datetime DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `mobile_verified_at` datetime DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `password_created_at` datetime DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `password_changed_at` datetime DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `force_password_reset` tinyint(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `reward_points` int(11) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `wallet_balance` decimal(10,2) NOT NULL DEFAULT 0.00;

ALTER TABLE `customer_otps`
    ADD COLUMN IF NOT EXISTS `otp_hash` char(64) DEFAULT NULL,
    MODIFY COLUMN `otp_code` varchar(10) DEFAULT NULL;

UPDATE `customer_otps`
SET `otp_hash` = SHA2(`otp_code`, 256)
WHERE `otp_hash` IS NULL AND `otp_code` IS NOT NULL;

UPDATE `customer_otps` SET `otp_code` = NULL WHERE `otp_code` IS NOT NULL;

CREATE TABLE IF NOT EXISTS `customer_login_history` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `customer_id` int(11) DEFAULT NULL,
    `device_id` bigint unsigned DEFAULT NULL,
    `login_identifier` varchar(120) DEFAULT NULL,
    `login_method` varchar(30) NOT NULL DEFAULT 'password',
    `login_status` varchar(20) NOT NULL DEFAULT 'success',
    `ip_address` varchar(50) NOT NULL DEFAULT '',
    `user_agent` varchar(500) DEFAULT NULL,
    `browser` varchar(80) DEFAULT NULL,
    `browser_version` varchar(40) DEFAULT NULL,
    `operating_system` varchar(80) DEFAULT NULL,
    `device_type` varchar(50) DEFAULT NULL,
    `device_name` varchar(120) DEFAULT NULL,
    `timezone` varchar(80) DEFAULT NULL,
    `approx_location` varchar(120) DEFAULT NULL,
    `login_at` datetime NOT NULL DEFAULT current_timestamp(),
    `logout_at` datetime DEFAULT NULL,
    `session_duration_seconds` int unsigned DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_customer_login_customer_time` (`customer_id`,`login_at`),
    KEY `idx_customer_login_status_time` (`login_status`,`login_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_devices` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `customer_id` int(11) NOT NULL,
    `login_history_id` bigint unsigned DEFAULT NULL,
    `session_hash` char(64) NOT NULL,
    `device_fingerprint_hash` char(64) DEFAULT NULL,
    `browser` varchar(80) DEFAULT NULL,
    `browser_version` varchar(40) DEFAULT NULL,
    `operating_system` varchar(80) DEFAULT NULL,
    `device_type` varchar(50) DEFAULT NULL,
    `device_name` varchar(120) DEFAULT NULL,
    `ip_address` varchar(50) NOT NULL DEFAULT '',
    `approx_location` varchar(120) DEFAULT NULL,
    `timezone` varchar(80) DEFAULT NULL,
    `is_trusted` tinyint(1) NOT NULL DEFAULT 0,
    `is_blocked` tinyint(1) NOT NULL DEFAULT 0,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `last_login_at` datetime NOT NULL DEFAULT current_timestamp(),
    `last_seen_at` datetime NOT NULL DEFAULT current_timestamp(),
    `logged_out_at` datetime DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_customer_device_session` (`session_hash`),
    KEY `idx_customer_devices_customer_active` (`customer_id`,`is_active`),
    KEY `idx_customer_device_fingerprint` (`customer_id`,`device_fingerprint_hash`),
    KEY `idx_customer_devices_seen` (`last_seen_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_activity_logs` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `customer_id` int(11) DEFAULT NULL,
    `actor_type` varchar(20) NOT NULL DEFAULT 'customer',
    `actor_id` int(11) DEFAULT NULL,
    `actor_name` varchar(120) DEFAULT NULL,
    `actor_role` varchar(30) DEFAULT NULL,
    `activity_type` varchar(80) NOT NULL,
    `description` varchar(500) DEFAULT NULL,
    `old_value` longtext DEFAULT NULL,
    `new_value` longtext DEFAULT NULL,
    `ip_address` varchar(50) NOT NULL DEFAULT '',
    `user_agent` varchar(500) DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_customer_activity_customer_time` (`customer_id`,`created_at`),
    KEY `idx_customer_activity_type_time` (`activity_type`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_password_history` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `customer_id` int(11) NOT NULL,
    `change_type` varchar(40) NOT NULL,
    `changed_by` varchar(120) DEFAULT NULL,
    `actor_type` varchar(20) NOT NULL DEFAULT 'customer',
    `ip_address` varchar(50) NOT NULL DEFAULT '',
    `user_agent` varchar(500) DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_customer_password_history` (`customer_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_otp_history` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `customer_id` int(11) DEFAULT NULL,
    `phone_masked` varchar(30) DEFAULT NULL,
    `action_type` varchar(50) NOT NULL,
    `channel` varchar(20) NOT NULL DEFAULT 'sms',
    `result` varchar(20) NOT NULL,
    `ip_address` varchar(50) NOT NULL DEFAULT '',
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_customer_otp_history` (`customer_id`,`created_at`),
    KEY `idx_customer_otp_action` (`action_type`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
