-- database/upgrade_v5_articles_gallery.sql
-- Additive SQL Upgrade: Help Articles, Gallery Video/Category Types & Strict EN Title Reset
SET NAMES utf8mb4;

-- 1. Add entry_type to faqs so Help Center supports both FAQs and Help Articles
SET @col_faq = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'faqs' AND COLUMN_NAME = 'entry_type');
SET @sql_faq = IF(@col_faq = 0, "ALTER TABLE `faqs` ADD COLUMN `entry_type` ENUM('faq','article') NOT NULL DEFAULT 'faq' AFTER `id`", "SELECT 1");
PREPARE stmt1 FROM @sql_faq;
EXECUTE stmt1;
DEALLOCATE PREPARE stmt1;

-- 2. Add media_type and video_url to gallery so Gallery supports Farm/Harvest/Packing/Delivery Photos & Videos
SET @col_gal1 = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'gallery' AND COLUMN_NAME = 'media_type');
SET @sql_gal1 = IF(@col_gal1 = 0, "ALTER TABLE `gallery` ADD COLUMN `media_type` ENUM('photo','video') NOT NULL DEFAULT 'photo' AFTER `category`", "SELECT 1");
PREPARE stmt2 FROM @sql_gal1;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

SET @col_gal2 = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'gallery' AND COLUMN_NAME = 'video_url');
SET @sql_gal2 = IF(@col_gal2 = 0, "ALTER TABLE `gallery` ADD COLUMN `video_url` VARCHAR(255) DEFAULT NULL AFTER `image_url`", "SELECT 1");
PREPARE stmt3 FROM @sql_gal2;
EXECUTE stmt3;
DEALLOCATE PREPARE stmt3;

-- Seed 2 bilingual Help Articles if none exist yet
INSERT INTO `faqs` (`entry_type`, `question_en`, `question_gu`, `answer_en`, `answer_gu`, `sort_order`, `is_active`)
SELECT 'article', 'How to Ripen & Store Gir Kesar Mangoes Naturally at Home', 'ઘરે ગીર કેસર કેરીને કુદરતી રીતે કેવી રીતે પકવવી અને સાચવવી?', 'Keep orchard-packed boxes at room temperature away from direct harsh sunlight. Once gently fragrant and soft near the stem, refrigerate for 1-2 hours before slicing for peak sweetness.', 'ફાર્મમાંથી આવેલા બોક્સને સીધા તડકાથી દૂર ઓરડાના તાપમાને રાખો. સુગંધ આવે અને ડીંટા પાસે સહેજ નરમ થાય ત્યારે કાપતા પહેલા ૧-૨ કલાક ફ્રિજમાં ઠંડી કરો.', 10, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `entry_type` = 'article' LIMIT 1);

INSERT INTO `faqs` (`entry_type`, `question_en`, `question_gu`, `answer_en`, `answer_gu`, `sort_order`, `is_active`)
SELECT 'article', 'How to Verify Your Order & UPI Payment on Raj Krupa Mango Farm', 'રાજ કૃપા મેંગો ફાર્મ પર તમારો ઓર્ડર અને UPI પેમેન્ટ કેવી રીતે ચકાસવું?', 'Every verified checkout generates a unique RK-YYYY-XXXXXX invoice number and RKM tracking code. You can download your PDF invoice or share it via WhatsApp and Email directly from Track Order or My Profile.', 'દરેક વેરિફાઈડ ઓર્ડર પર એક ખાસ RK બિલ નંબર અને RKM ટ્રેકિંગ કોડ બને છે, જેનાથી તમે લાઇવ સ્ટેટસ જોઈ શકો છો અને PDF બિલ ડાઉનલોડ કરી શકો છો.', 11, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `entry_type` = 'article' AND `sort_order` = 11 LIMIT 1);

-- 3. Ensure English Products Section Title is strictly English when English is active
UPDATE `settings` SET `setting_value` = 'Famous Gir Kesar Mangoes' WHERE `setting_key` = 'cms_products_title_en' AND `setting_value` = 'ગીરની કેસર કેરી';
