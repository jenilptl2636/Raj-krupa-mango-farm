-- database/upgrade_enterprise.sql
-- Additive Enterprise Migration for Raj Krupa Mango Farm
-- Compatible with all 15 existing tables; adds Customer Accounts, Wishlist, Reviews, Stock History & OTP Rate Limits.

SET NAMES utf8mb4;

-- 1. Customer Accounts (Registration, Password Login, Forgot Password, Legacy Phone Compatibility)
CREATE TABLE IF NOT EXISTS `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('active','blocked') NOT NULL DEFAULT 'active',
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `lockout_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_customer_phone` (`phone`),
  KEY `idx_customer_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Customer Wishlist
CREATE TABLE IF NOT EXISTS `customer_wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cust_prod` (`customer_id`,`product_id`),
  KEY `idx_wish_prod` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Verified Customer Product Reviews (Requires Purchase + Admin Approval)
CREATE TABLE IF NOT EXISTS `product_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `customer_name` varchar(120) NOT NULL,
  `rating` tinyint(1) NOT NULL DEFAULT 5,
  `review_text` text NOT NULL,
  `photo_url` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` varchar(60) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rev_prod` (`product_id`),
  KEY `idx_rev_status` (`status`),
  KEY `idx_rev_cust` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Stock Purchase Entry & Inventory Audit History
CREATE TABLE IF NOT EXISTS `stock_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `change_type` enum('purchase','sale','adjustment','return') NOT NULL DEFAULT 'adjustment',
  `quantity_change` int(11) NOT NULL,
  `stock_before` int(11) NOT NULL,
  `stock_after` int(11) NOT NULL,
  `unit_cost` decimal(10,2) DEFAULT 0.00,
  `supplier_name` varchar(150) DEFAULT NULL,
  `reference_note` varchar(255) DEFAULT NULL,
  `created_by` varchar(60) NOT NULL DEFAULT 'System',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_stk_prod` (`product_id`),
  KEY `idx_stk_type` (`change_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. OTP Rate Limit Log (Prevents SMS Abuse & Enforces Cooldown)
CREATE TABLE IF NOT EXISTS `otp_rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` varchar(30) NOT NULL,
  `ip_address` varchar(50) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_otp_rl` (`phone`,`ip_address`,`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Update Payment QR UPI & Phone Numbers + Enterprise SMS/GST Defaults
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('upi_id', 'jenilpatel9089@oksbi'),
  ('phone', '9904200283'),
  ('whatsapp', '9904200283'),
  ('gst_enabled', '0'),
  ('gst_rate', '0'),
  ('gstin', ''),
  ('sms_provider', 'disabled'),
  ('sms_api_key', ''),
  ('sms_sender_id', 'RKMFAR'),
  ('sms_template_id', '')
ON DUPLICATE KEY UPDATE `setting_value` = CASE
  WHEN `setting_key` IN ('upi_id', 'phone', 'whatsapp') THEN VALUES(`setting_value`)
  ELSE `setting_value`
END;

-- 7. Backfill Legacy Customers Safely from Existing Orders
INSERT IGNORE INTO `customers` (`name`, `phone`, `email`, `city`, `pincode`, `address`, `is_verified`)
SELECT
  MAX(`customer_name`),
  `customer_phone`,
  MAX(`customer_email`),
  MAX(`city`),
  MAX(`pincode`),
  MAX(`delivery_address`),
  1
FROM `orders`
WHERE `customer_phone` IS NOT NULL AND `customer_phone` != ''
GROUP BY `customer_phone`;
