-- database/upgrade_v4_cms_faq.sql
-- Additive Enterprise SQL Upgrade: Dynamic FAQs with Images & Owner No-Code CMS Settings

SET NAMES utf8mb4;

-- 1. Dynamic Help Center FAQs Table (with Image Upload support)
CREATE TABLE IF NOT EXISTS `faqs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_en` varchar(255) NOT NULL,
  `question_gu` varchar(255) NOT NULL,
  `answer_en` text NOT NULL,
  `answer_gu` text NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `faqs` (`question_en`, `question_gu`, `answer_en`, `answer_gu`, `sort_order`, `is_active`)
SELECT 'Are Raj Krupa Gir Kesar mangoes 100% carbide-free?', 'શું રાજ કૃપાની ગીર કેસર કેરી ૧૦૦% કાર્બાઈડ-મુક્ત છે?', 'Yes, every mango is hand-picked at maturity in Jashapur (Talala, Gir) and naturally ripened in traditional desi grass without calcium carbide.', 'હા, અમારી દરેક કેરી જશાપુર (તલાલા-ગીર) ની વાડીમાં કુદરતી રીતે દેશી ઘાસમાં કેમિકલ કે કાર્બાઈડ વગર પકવવામાં આવે છે.', 1, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `faqs` LIMIT 1);

INSERT INTO `faqs` (`question_en`, `question_gu`, `answer_en`, `answer_gu`, `sort_order`, `is_active`)
SELECT 'How do I pay securely using UPI?', 'UPI દ્વારા સુરક્ષિત પેમેન્ટ કેવી રીતે કરવું?', 'After verifying your mobile OTP at checkout, scan the Raj Krupa Mango Farm UPI QR code, complete payment in your UPI app, and enter your 12-digit UTR number for verification.', 'ચેકઆઉટ સમયે મોબાઈલ OTP ચકાસી, રાજ કૃપા મેંગો ફાર્મનો UPI QR સ્કેન કરીને પેમેન્ટ પૂર્ણ કરો અને ૧૨ અંકનો UTR નંબર દાખલ કરો.', 2, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `sort_order` = 2 LIMIT 1);

INSERT INTO `faqs` (`question_en`, `question_gu`, `answer_en`, `answer_gu`, `sort_order`, `is_active`)
SELECT 'How fast is home delivery across Gujarat and India?', 'ગુજરાત અને ભારતમાં હોમ ડિલિવરી કેટલા સમયમાં થાય છે?', 'Same-day delivery in Talala/Junagadh and 1-2 business days across major Gujarat cities in ventilated orchard boxes.', 'તલાલા અને જૂનાગઢમાં તે જ દિવસે તથા ગુજરાતના મુખ્ય શહેરોમાં ૧-૨ દિવસમાં સુરક્ષિત બોક્સમાં ડિલિવરી થાય છે.', 3, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `sort_order` = 3 LIMIT 1);

-- 2. Owner Website CMS & Email Notification Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('cms_hero_title', 'Raj Krupa Mango Farm'),
  ('cms_hero_badge', 'Gir Forest Heritage • Kesar Orchard'),
  ('cms_hero_subtitle_en', 'Located in the lush Gir region of Talala, Raj Krupa Mango Farm delivers naturally ripened, carbide-free Gir Kesar mangoes directly from our orchard to your home.'),
  ('cms_hero_subtitle_gu', 'તાલાલા ગીરના કુદરતી વાતાવરણમાં પાકેલી ૧૦૦% કાર્બાઈડ-મુક્ત અસલ કેસર કેરી ખેતરથી સીધી તમારા ઘરે.'),
  ('cms_products_title_en', 'ગીરની કેસર કેરી'),
  ('cms_products_title_gu', 'ગીરની કેસર કેરી'),
  ('cms_products_highlights_gu', 'તાલાલા ગીરની પ્રખ્યાત કેસર કેરી | કાર્બાઇડ ફ્રી | 100% કુદરતી | ફાર્મ થી સીધી | શ્રેષ્ઠ ગુણવત્તા'),
  ('cms_about_title_gu', 'તાલાલા ગીર ની પ્રખ્યાત કેસર કેરી'),
  ('cms_about_body_gu', 'રાજ કૃપા મેંગો ફાર્મ તલાલા (ગીર) ના કુદરતી જંગલ વિસ્તારમાં આવેલું છે અને પોતાની અસલ, મીઠી અને કાર્બાઇડ-મુક્ત કેસર કેરી માટે જાણીતું છે. ખેડૂત દ્વારા સીધું વેચાણ અને શુદ્ધતાની મીઠાશ હવે તમને ઘરે બેઠા બેઠા મળી જશે.'),
  ('cms_footer_tagline_en', 'Authentic Gir Forest Kesar Mango Orchard - Jashapur, Talala (Gir), Gujarat.'),
  ('marquee_en', 'Festival Offer Live! Save ₹100 with Code GIRKESAR100 • Today''s Fresh Harvest Batch Ready • Free Delivery on Selected Gujarat PINs • New Kesar Pulp Arrivals!'),
  ('marquee_gu', 'તહેવાર સ્પેશિયલ ઓફર! કોડ GIRKESAR100 પર ₹૧૦૦ બચત • આજનો તાજો પાક તૈયાર • પસંદગીના શહેરોમાં મફત ડિલિવરી • તાજો કેસર રસ ઉપલબ્ધ!'),
  ('email_notifications_enabled', '1'),
  ('sms_notifications_enabled', '1')
ON DUPLICATE KEY UPDATE `setting_value` = CASE
  WHEN `setting_key` IN ('cms_hero_title', 'cms_products_title_en', 'cms_products_title_gu', 'cms_products_highlights_gu', 'marquee_en', 'marquee_gu') THEN VALUES(`setting_value`)
  ELSE `setting_value`
END;
