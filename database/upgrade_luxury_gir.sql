-- database/upgrade_luxury_gir.sql
-- Additive SQL Schema for Gir Forest Luxury Theme, Coupons, Gallery, Notifications,
-- Review Likes, Contact Inquiries, Newsletter, Multi-Image Products & Referral Codes.

SET NAMES utf8mb4;

-- 1. Coupons Table (Admin Coupon & Promo Management + Checkout Application)
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `discount_type` enum('percent','flat') NOT NULL DEFAULT 'flat',
  `discount_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_order_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_uses` int(11) NOT NULL DEFAULT 100,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `expires_at` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_coupon_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed 2 verified seasonal offer coupons if empty
INSERT IGNORE INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_order_amount`, `max_uses`, `expires_at`, `is_active`) VALUES
('GIRKESAR100', 'flat', 100.00, 1400.00, 500, '2026-12-31', 1),
('WELCOME5', 'percent', 5.00, 700.00, 1000, '2026-12-31', 1);

-- 2. Orchard Photo Gallery Table
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title_en` varchar(150) NOT NULL,
  `title_gu` varchar(150) NOT NULL,
  `category` varchar(60) NOT NULL DEFAULT 'Orchard',
  `image_url` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Customer & Role Notifications Table
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `target_role` enum('all_customers','customer','staff','admin','super_admin','owner') NOT NULL DEFAULT 'all_customers',
  `target_phone` varchar(20) DEFAULT NULL,
  `title_en` varchar(150) NOT NULL,
  `title_gu` varchar(150) NOT NULL,
  `message_en` text NOT NULL,
  `message_gu` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_target` (`target_role`,`target_phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Review Likes Table
CREATE TABLE IF NOT EXISTS `review_likes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `review_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rev_like` (`review_id`,`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Contact Form Inquiries & Support Tickets
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` enum('Open','Resolved') NOT NULL DEFAULT 'Open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Newsletter Subscribers
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sub_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Additive columns on existing tables (if missing)
ALTER TABLE `products`
  ADD COLUMN IF NOT EXISTS `extra_images` text DEFAULT NULL AFTER `image_url`,
  ADD COLUMN IF NOT EXISTS `is_featured` tinyint(1) NOT NULL DEFAULT 1 AFTER `is_available`,
  ADD COLUMN IF NOT EXISTS `is_seasonal` tinyint(1) NOT NULL DEFAULT 1 AFTER `is_featured`;

ALTER TABLE `customers`
  ADD COLUMN IF NOT EXISTS `referral_code` varchar(25) DEFAULT NULL AFTER `address`,
  ADD COLUMN IF NOT EXISTS `referred_by` varchar(25) DEFAULT NULL AFTER `referral_code`;

ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `coupon_code` varchar(40) DEFAULT NULL AFTER `discount_amount`;

-- Backfill unique referral codes for existing customers
UPDATE `customers`
SET `referral_code` = CONCAT('RKMF', LPAD(`id`, 4, '0'))
WHERE `referral_code` IS NULL OR `referral_code` = '';

-- 8. Settings for Payment Gateway & Custom UPI QR Image Override
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('upi_qr_image_url', ''),
  ('pg_provider', 'upi_direct'),
  ('pg_key_id', ''),
  ('pg_key_secret', ''),
  ('marquee_en', 'Season Harvest Booking Open! Natural Carbide-Free Talala Gir Kesar Mangoes • Free Delivery on Selected Gujarat PINs • Use Code GIRKESAR100 for ₹100 Off'),
  ('marquee_gu', 'તાજી ગીર કેસર કેરીની સીઝન શરૂ! ૧૦૦% કાર્બાઈડ-મુક્ત અસલ તલાલા કેસર કેરી • કોડ GIRKESAR100 વાપરી ₹૧૦૦ બચત મેળવો')
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;

-- Seed initial orchard welcome notification & gallery items if empty
INSERT INTO `notifications` (`target_role`, `title_en`, `title_gu`, `message_en`, `message_gu`)
SELECT 'all_customers',
       'Welcome to Raj Krupa Mango Farm 2026 Season',
       'રાજ કૃપા મેંગો ફાર્મ સીઝન ૨૦૨૬ માં આપનું સ્વાગત છે',
       'Authentic Jashapur (Gir) Kesar mango boxes & natural pulp are fresh and ready for doorstep dispatch.',
       'જશાપુર (ગીર) ની અસલ કેસર કેરીના બોક્સ અને શુદ્ધ રસ હવે તાજા પેકિંગમાં ઉપલબ્ધ છે.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `notifications` LIMIT 1);

INSERT INTO `gallery` (`title_en`, `title_gu`, `category`, `image_url`)
SELECT 'Jashapur (Gir) Mango Orchard', 'જશાપુર (ગીર) ની આંબાવાડી', 'Orchard', 'assets/images/gir-orchard.svg'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `gallery` LIMIT 1);
