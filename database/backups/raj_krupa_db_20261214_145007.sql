-- Raj Krupa Mango Farm Full SQL Backup
-- Generated: 2026-12-14 14:50:07 IST
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'admin',
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(50) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=212 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activity_logs` VALUES ('1', '1', 'admin', 'admin', 'Login Success', 'User admin (admin) logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 15:25:15');
INSERT INTO `activity_logs` VALUES ('2', '1', 'admin', 'admin', 'Order Status Updated', 'Order #3 status changed to Processing', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 15:28:53');
INSERT INTO `activity_logs` VALUES ('3', '1', 'admin', 'admin', 'Order Status Updated', 'Order #3 status changed to Delivered', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 15:28:56');
INSERT INTO `activity_logs` VALUES ('4', '1', 'admin', 'admin', 'Auto Logout', 'Session timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 18:43:11');
INSERT INTO `activity_logs` VALUES ('5', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9904200283 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 18:44:01');
INSERT INTO `activity_logs` VALUES ('6', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9904200283 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 18:48:34');
INSERT INTO `activity_logs` VALUES ('7', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9904200283 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 18:48:57');
INSERT INTO `activity_logs` VALUES ('8', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9904200283 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 18:49:28');
INSERT INTO `activity_logs` VALUES ('9', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9904200283 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 18:50:42');
INSERT INTO `activity_logs` VALUES ('10', NULL, 'System', 'guest', 'Login Blocked', 'Locked out IP: ::1 attempted: 9904200283', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 18:51:13');
INSERT INTO `activity_logs` VALUES ('11', NULL, 'System', 'guest', 'Login Blocked', 'Locked out IP: ::1 attempted: 9316803661', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 18:52:51');
INSERT INTO `activity_logs` VALUES ('12', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9904200283 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-09 15:27:11');
INSERT INTO `activity_logs` VALUES ('13', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9316803661 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-09 15:29:22');
INSERT INTO `activity_logs` VALUES ('14', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9316803661 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-11 13:45:03');
INSERT INTO `activity_logs` VALUES ('15', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9316803661 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:03:30');
INSERT INTO `activity_logs` VALUES ('16', NULL, 'System', 'guest', 'OTP Generated', '6-digit OTP generated for superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:24:53');
INSERT INTO `activity_logs` VALUES ('17', NULL, 'System', 'guest', 'Login Failed', 'Failed credentials attempt for: 9904200283 from IP: ::1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:24:55');
INSERT INTO `activity_logs` VALUES ('18', '2', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin authenticated with OTP successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:25:08');
INSERT INTO `activity_logs` VALUES ('19', '2', 'superadmin', 'super_admin', 'User Created', 'Super Admin created user: 9904200283 with role: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:27:01');
INSERT INTO `activity_logs` VALUES ('20', '2', 'superadmin', 'super_admin', 'User Created', 'Super Admin created user: jenil2636 with role: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:28:07');
INSERT INTO `activity_logs` VALUES ('21', '2', 'superadmin', 'super_admin', 'Settings Updated', 'Website contact and social settings updated', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:43:01');
INSERT INTO `activity_logs` VALUES ('22', '2', 'superadmin', 'super_admin', 'Logout', 'User superadmin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:43:28');
INSERT INTO `activity_logs` VALUES ('23', NULL, 'System', 'guest', 'OTP Generated', '6-digit OTP generated for admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:44:03');
INSERT INTO `activity_logs` VALUES ('24', '1', 'admin', 'admin', '2FA Login Success', 'User admin authenticated with OTP successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:44:31');
INSERT INTO `activity_logs` VALUES ('25', '1', 'admin', 'admin', 'Order Status Updated', 'Order #3 status changed to Delivered', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:45:08');
INSERT INTO `activity_logs` VALUES ('26', '1', 'admin', 'admin', 'Logout', 'User admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:46:41');
INSERT INTO `activity_logs` VALUES ('27', NULL, 'System', 'guest', 'OTP Generated', '6-digit OTP generated for superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:47:06');
INSERT INTO `activity_logs` VALUES ('28', '2', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin authenticated with OTP successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:47:17');
INSERT INTO `activity_logs` VALUES ('29', '2', 'superadmin', 'super_admin', 'Order Soft Deleted', 'Order #1 moved to trash by superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:53:57');
INSERT INTO `activity_logs` VALUES ('30', '2', 'superadmin', 'super_admin', 'Order Restored', 'Order #1 restored from trash by superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 14:54:38');
INSERT INTO `activity_logs` VALUES ('31', '2', 'superadmin', 'super_admin', 'Order Status Updated', 'Order #4 status changed to Processing', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 15:03:11');
INSERT INTO `activity_logs` VALUES ('32', '2', 'superadmin', 'super_admin', 'Auto Logout', 'Session timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:30:36');
INSERT INTO `activity_logs` VALUES ('33', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:31:45');
INSERT INTO `activity_logs` VALUES ('34', '5', 'owner', 'owner', 'Order Status Updated', 'Order #6 status changed to Processing', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:32:42');
INSERT INTO `activity_logs` VALUES ('35', '5', 'owner', 'owner', 'Order Status Updated', 'Order #5 status changed to Processing', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:32:47');
INSERT INTO `activity_logs` VALUES ('36', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:34:02');
INSERT INTO `activity_logs` VALUES ('37', '5', 'owner', 'owner', 'User Created', 'Created staff user: priyanshi@123', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:35:32');
INSERT INTO `activity_logs` VALUES ('38', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:36:15');
INSERT INTO `activity_logs` VALUES ('39', '5', 'owner', 'owner', 'Logout', 'User owner logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:37:07');
INSERT INTO `activity_logs` VALUES ('40', '7', 'priyanshi@123', 'staff', '2FA Login Success', 'User priyanshi@123 (staff) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:37:59');
INSERT INTO `activity_logs` VALUES ('41', '7', 'priyanshi@123', 'staff', 'Logout', 'User priyanshi@123 logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:38:27');
INSERT INTO `activity_logs` VALUES ('42', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:39:02');
INSERT INTO `activity_logs` VALUES ('43', '5', 'owner', 'owner', 'Logout', 'User owner logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 16:58:25');
INSERT INTO `activity_logs` VALUES ('44', '1', 'admin', 'admin', '2FA Login Success', 'User admin (admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 17:07:53');
INSERT INTO `activity_logs` VALUES ('45', '1', 'admin', 'admin', 'Logout', 'User admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 17:08:47');
INSERT INTO `activity_logs` VALUES ('46', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 17:11:58');
INSERT INTO `activity_logs` VALUES ('47', '5', 'owner', 'owner', 'Auto Logout', 'Session timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 19:17:18');
INSERT INTO `activity_logs` VALUES ('48', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 19:18:01');
INSERT INTO `activity_logs` VALUES ('49', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:58:09');
INSERT INTO `activity_logs` VALUES ('50', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:58:18');
INSERT INTO `activity_logs` VALUES ('51', '5', 'owner', 'owner', 'Order Status Updated', 'Order #7 status changed to Payment Verified', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:58:44');
INSERT INTO `activity_logs` VALUES ('52', '5', 'owner', 'owner', 'Order Status Updated', 'Order #7 status changed to Confirmed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:58:50');
INSERT INTO `activity_logs` VALUES ('53', '5', 'owner', 'owner', 'Order Status Updated', 'Order #4 status changed to Dispatched', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:59:14');
INSERT INTO `activity_logs` VALUES ('54', '5', 'owner', 'owner', 'Order Status Updated', 'Order #5 status changed to Dispatched', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:59:18');
INSERT INTO `activity_logs` VALUES ('55', '5', 'owner', 'owner', 'Order Status Updated', 'Order #6 status changed to Dispatched', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:59:22');
INSERT INTO `activity_logs` VALUES ('56', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:49:13');
INSERT INTO `activity_logs` VALUES ('57', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:49:36');
INSERT INTO `activity_logs` VALUES ('58', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:49:44');
INSERT INTO `activity_logs` VALUES ('59', '5', 'owner', 'owner', 'Order Status Updated', 'Order #8 status changed to Payment Verified', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:50:21');
INSERT INTO `activity_logs` VALUES ('60', '5', 'owner', 'owner', 'Order Status Updated', 'Order #8 status changed to Confirmed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:50:32');
INSERT INTO `activity_logs` VALUES ('61', '5', 'owner', 'owner', 'System Maintenance', 'All orders, payments, and tracking logs have been completely reset by Farm Owner.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:53:59');
INSERT INTO `activity_logs` VALUES ('62', '5', 'owner', 'owner', 'User Deleted', 'Deleted user 9904200283 (owner)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:55:51');
INSERT INTO `activity_logs` VALUES ('63', '5', 'owner', 'owner', 'User Deleted', 'Deleted user superadmin (super_admin)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:55:59');
INSERT INTO `activity_logs` VALUES ('64', '5', 'owner', 'owner', 'User Deleted', 'Deleted user superadmin (super_admin)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:56:04');
INSERT INTO `activity_logs` VALUES ('65', '5', 'owner', 'owner', 'User Deleted', 'Deleted user superadmin (super_admin)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:56:11');
INSERT INTO `activity_logs` VALUES ('66', '5', 'owner', 'owner', 'User Deleted', 'Deleted user superadmin (super_admin)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:56:18');
INSERT INTO `activity_logs` VALUES ('67', '5', 'owner', 'owner', 'User Deleted', 'Deleted user superadmin (super_admin)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:56:23');
INSERT INTO `activity_logs` VALUES ('68', '5', 'owner', 'owner', 'User Deleted', 'Deleted user superadmin (super_admin)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:56:29');
INSERT INTO `activity_logs` VALUES ('69', '5', 'owner', 'owner', 'User Deleted', 'Deleted user superadmin (super_admin)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:56:34');
INSERT INTO `activity_logs` VALUES ('70', '5', 'owner', 'owner', 'User Deleted', 'Deleted user priyanshi@123 (staff)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:56:41');
INSERT INTO `activity_logs` VALUES ('71', '5', 'owner', 'owner', 'User Deleted', 'Deleted user staff (staff)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:56:47');
INSERT INTO `activity_logs` VALUES ('72', '5', 'owner', 'owner', 'User Deleted', 'Deleted user staff (staff)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:56:52');
INSERT INTO `activity_logs` VALUES ('73', '5', 'owner', 'owner', 'User Deleted', 'Deleted user staff (staff)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:57:06');
INSERT INTO `activity_logs` VALUES ('74', '5', 'owner', 'owner', 'Password Reset', 'Password reset for User ID #5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:57:39');
INSERT INTO `activity_logs` VALUES ('75', '5', 'owner', 'owner', 'User Deleted', 'Deleted user jenil2636 (admin)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:58:31');
INSERT INTO `activity_logs` VALUES ('76', '5', 'owner', 'owner', 'Order Status Updated', 'Order #1 status changed to Payment Verified', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:00:17');
INSERT INTO `activity_logs` VALUES ('77', '5', 'owner', 'owner', 'Order Status Updated', 'Order #1 status changed to Confirmed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:04:49');
INSERT INTO `activity_logs` VALUES ('78', '5', 'owner', 'owner', 'Order Status Updated', 'Order #1 status changed to Delivered', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:04:59');
INSERT INTO `activity_logs` VALUES ('79', '5', 'owner', 'owner', 'Order Status Updated', 'Order #2 status changed to Payment Verified', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:05:05');
INSERT INTO `activity_logs` VALUES ('80', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:42:54');
INSERT INTO `activity_logs` VALUES ('81', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:43:05');
INSERT INTO `activity_logs` VALUES ('82', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:43:19');
INSERT INTO `activity_logs` VALUES ('83', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:44:06');
INSERT INTO `activity_logs` VALUES ('84', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:44:23');
INSERT INTO `activity_logs` VALUES ('85', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:44:35');
INSERT INTO `activity_logs` VALUES ('86', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #17', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 11:44:45');
INSERT INTO `activity_logs` VALUES ('87', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:13:51');
INSERT INTO `activity_logs` VALUES ('88', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:14:10');
INSERT INTO `activity_logs` VALUES ('89', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:14:32');
INSERT INTO `activity_logs` VALUES ('90', '5', 'owner', 'owner', 'Delivery Area Updated', 'Updated Area ID #1 (Ahmedabad)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:17:05');
INSERT INTO `activity_logs` VALUES ('91', '5', 'owner', 'owner', 'Delivery Status Toggled', 'Delivery Area #2 status set to 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:17:19');
INSERT INTO `activity_logs` VALUES ('92', '5', 'owner', 'owner', 'Delivery Status Toggled', 'Delivery Area #2 status set to 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:17:24');
INSERT INTO `activity_logs` VALUES ('93', '5', 'owner', 'owner', 'Delivery Status Toggled', 'Delivery Area #2 status set to 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:17:31');
INSERT INTO `activity_logs` VALUES ('94', '5', 'owner', 'owner', 'Delivery Area Updated', 'Updated Area ID #2 (Ahmedabad)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:17:41');
INSERT INTO `activity_logs` VALUES ('95', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 19:08:08');
INSERT INTO `activity_logs` VALUES ('96', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 19:08:18');
INSERT INTO `activity_logs` VALUES ('97', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 19:43:04');
INSERT INTO `activity_logs` VALUES ('98', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 19:43:15');
INSERT INTO `activity_logs` VALUES ('99', '5', 'owner', 'owner', 'Order Status Updated', 'Order #1 status changed to Delivered', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 19:43:48');
INSERT INTO `activity_logs` VALUES ('100', '5', 'owner', 'owner', 'Order Status Updated', 'Order #2 status changed to Confirmed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 19:43:54');
INSERT INTO `activity_logs` VALUES ('101', '5', 'owner', 'owner', 'User Status Toggled', 'User #17 status changed to active', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 19:44:38');
INSERT INTO `activity_logs` VALUES ('102', '5', 'owner', 'owner', 'User Deleted', 'Deleted user staff (staff)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 19:44:43');
INSERT INTO `activity_logs` VALUES ('103', '5', 'owner', 'owner', 'Settings Updated', 'Website contact, UPI, and branding settings updated by Owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 19:45:43');
INSERT INTO `activity_logs` VALUES ('104', '5', 'owner', 'owner', 'Settings Updated', 'Website contact, UPI, and branding settings updated by Owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 19:46:11');
INSERT INTO `activity_logs` VALUES ('105', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 20:57:24');
INSERT INTO `activity_logs` VALUES ('106', NULL, 'System', 'guest', '2FA Requested', 'SMS OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 20:57:40');
INSERT INTO `activity_logs` VALUES ('107', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 20:57:47');
INSERT INTO `activity_logs` VALUES ('108', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 09:13:03');
INSERT INTO `activity_logs` VALUES ('109', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 09:13:03');
INSERT INTO `activity_logs` VALUES ('110', NULL, 'System', 'guest', '2FA Requested', 'SMS OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 09:13:12');
INSERT INTO `activity_logs` VALUES ('111', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 09:13:30');
INSERT INTO `activity_logs` VALUES ('112', '5', 'owner', 'owner', 'Settings Updated', 'Website contact, UPI, and branding settings updated by Owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 09:34:45');
INSERT INTO `activity_logs` VALUES ('113', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:11:22');
INSERT INTO `activity_logs` VALUES ('114', NULL, 'System', 'guest', '2FA Requested', 'SMS OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:11:30');
INSERT INTO `activity_logs` VALUES ('115', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:11:34');
INSERT INTO `activity_logs` VALUES ('116', '5', 'owner', 'owner', 'Order Soft Deleted', 'Order #2 moved to trash by owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:16:46');
INSERT INTO `activity_logs` VALUES ('117', '5', 'owner', 'owner', 'Order Soft Deleted', 'Order #1 moved to trash by owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:16:48');
INSERT INTO `activity_logs` VALUES ('118', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:18:30');
INSERT INTO `activity_logs` VALUES ('119', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:18:36');
INSERT INTO `activity_logs` VALUES ('120', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:18:54');
INSERT INTO `activity_logs` VALUES ('121', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:19:14');
INSERT INTO `activity_logs` VALUES ('122', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:19:29');
INSERT INTO `activity_logs` VALUES ('123', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:19:44');
INSERT INTO `activity_logs` VALUES ('124', '5', 'owner', 'owner', 'User Updated', 'Updated details for User ID #14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:19:53');
INSERT INTO `activity_logs` VALUES ('125', '5', 'owner', 'owner', 'Logout', 'User owner (owner) signed out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:20:11');
INSERT INTO `activity_logs` VALUES ('126', NULL, 'System', 'guest', '2FA Requested', 'SMS OTP dispatched for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:20:33');
INSERT INTO `activity_logs` VALUES ('127', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:20:42');
INSERT INTO `activity_logs` VALUES ('128', '14', 'superadmin', 'super_admin', 'User Updated', 'Updated details for User ID #1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:21:39');
INSERT INTO `activity_logs` VALUES ('129', NULL, 'System', 'guest', '2FA Requested', 'SMS OTP dispatched for user admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:21:59');
INSERT INTO `activity_logs` VALUES ('130', '1', 'admin', 'admin', '2FA Login Success', 'User admin (admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:22:10');
INSERT INTO `activity_logs` VALUES ('131', '14', 'superadmin', 'super_admin', '2FA Requested', 'SMS OTP dispatched for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:23:21');
INSERT INTO `activity_logs` VALUES ('132', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:23:28');
INSERT INTO `activity_logs` VALUES ('133', '14', 'superadmin', 'super_admin', '2FA Requested', 'SMS OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:24:26');
INSERT INTO `activity_logs` VALUES ('134', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:24:32');
INSERT INTO `activity_logs` VALUES ('135', '14', 'superadmin', 'super_admin', 'Auto Logout', 'Role \'super_admin\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:31:42');
INSERT INTO `activity_logs` VALUES ('136', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:31:46');
INSERT INTO `activity_logs` VALUES ('137', NULL, 'System', 'guest', '2FA Requested', 'SMS OTP dispatched for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:31:54');
INSERT INTO `activity_logs` VALUES ('138', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:32:01');
INSERT INTO `activity_logs` VALUES ('139', '5', 'owner', 'owner', 'Banner Added', 'Added banner: Gir no kesar keri mango', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:35:48');
INSERT INTO `activity_logs` VALUES ('140', '5', 'owner', 'owner', 'Banner Deleted', 'Deleted Banner #1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:37:28');
INSERT INTO `activity_logs` VALUES ('141', '5', 'owner', 'owner', 'Gallery Added', 'Added gallery photo: Gir preimum', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:39:17');
INSERT INTO `activity_logs` VALUES ('142', '5', 'owner', 'owner', 'Staff Stock Update', 'Product #1 stock set to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:40:40');
INSERT INTO `activity_logs` VALUES ('143', '5', 'owner', 'owner', 'Staff Stock Update', 'Product #2 stock set to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:40:47');
INSERT INTO `activity_logs` VALUES ('144', '5', 'owner', 'owner', 'Staff Stock Update', 'Product #3 stock set to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:40:51');
INSERT INTO `activity_logs` VALUES ('145', '5', 'owner', 'owner', 'Staff Stock Update', 'Product #4 stock set to 120', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:40:57');
INSERT INTO `activity_logs` VALUES ('146', '5', 'owner', 'owner', 'Staff Stock Update', 'Product #5 stock set to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:41:03');
INSERT INTO `activity_logs` VALUES ('147', '1', 'admin', 'admin', 'Auto Logout', 'Role \'admin\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 10:40:37');
INSERT INTO `activity_logs` VALUES ('148', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 10:40:51');
INSERT INTO `activity_logs` VALUES ('149', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 10:40:59');
INSERT INTO `activity_logs` VALUES ('150', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 10:41:55');
INSERT INTO `activity_logs` VALUES ('151', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 10:41:58');
INSERT INTO `activity_logs` VALUES ('152', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 10:42:06');
INSERT INTO `activity_logs` VALUES ('153', '5', 'owner', 'owner', 'Owner 3-Step Module Reset', 'Executed reset_orders after Password + OTP + Confirmation', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 10:44:30');
INSERT INTO `activity_logs` VALUES ('154', '5', 'owner', 'owner', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 10:47:50');
INSERT INTO `activity_logs` VALUES ('155', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 10:48:03');
INSERT INTO `activity_logs` VALUES ('156', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:28:42');
INSERT INTO `activity_logs` VALUES ('157', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:29:11');
INSERT INTO `activity_logs` VALUES ('158', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:29:19');
INSERT INTO `activity_logs` VALUES ('159', '14', 'superadmin', 'super_admin', 'Auto Logout', 'Role \'super_admin\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:29:41');
INSERT INTO `activity_logs` VALUES ('160', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:29:44');
INSERT INTO `activity_logs` VALUES ('161', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:30:03');
INSERT INTO `activity_logs` VALUES ('162', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:30:11');
INSERT INTO `activity_logs` VALUES ('163', '14', 'superadmin', 'super_admin', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:08:26');
INSERT INTO `activity_logs` VALUES ('164', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:08:34');
INSERT INTO `activity_logs` VALUES ('165', '14', 'superadmin', 'super_admin', 'Auto Logout', 'Role \'super_admin\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:08:54');
INSERT INTO `activity_logs` VALUES ('166', '5', 'owner', 'owner', 'Coupon Added', 'Created coupon RAJKRUPA', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:17:28');
INSERT INTO `activity_logs` VALUES ('167', '5', 'owner', 'owner', 'Coupon Deleted', 'Deleted Coupon #3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:17:37');
INSERT INTO `activity_logs` VALUES ('168', '5', 'owner', 'owner', 'Coupon Added', 'Created coupon RAJKRUPA', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:18:08');
INSERT INTO `activity_logs` VALUES ('169', '5', 'owner', 'owner', 'Stock Updated', 'Product #1 stock updated to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:22:49');
INSERT INTO `activity_logs` VALUES ('170', '5', 'owner', 'owner', 'Product Updated', 'Updated Product #1 (Raj Krupa Special Kesar (10 KG Box))', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:25:03');
INSERT INTO `activity_logs` VALUES ('171', '5', 'owner', 'owner', 'Stock Updated', 'Product #1 stock updated to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:25:07');
INSERT INTO `activity_logs` VALUES ('172', '5', 'owner', 'owner', 'Product Updated', 'Updated Product #1 (Raj Krupa Special Kesar (10 KG Box))', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:47:12');
INSERT INTO `activity_logs` VALUES ('173', '5', 'owner', 'owner', 'Stock Updated', 'Product #1 stock updated to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:47:16');
INSERT INTO `activity_logs` VALUES ('174', '5', 'owner', 'owner', 'Stock Updated', 'Product #1 stock updated to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:47:20');
INSERT INTO `activity_logs` VALUES ('175', '5', 'owner', 'owner', 'Product Updated', 'Updated Product #1 (Raj Krupa Special Kesar (10 KG Box))', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:47:38');
INSERT INTO `activity_logs` VALUES ('176', '5', 'owner', 'owner', 'Stock Updated', 'Product #1 stock updated to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:47:46');
INSERT INTO `activity_logs` VALUES ('177', '5', 'owner', 'owner', 'Stock Updated', 'Product #1 stock updated to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:51:02');
INSERT INTO `activity_logs` VALUES ('178', '5', 'owner', 'owner', 'Stock Updated', 'Product #1 stock updated to 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:51:47');
INSERT INTO `activity_logs` VALUES ('179', '5', 'owner', 'owner', 'Product Deleted', 'Soft deleted Product #6', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:52:10');
INSERT INTO `activity_logs` VALUES ('180', '5', 'owner', 'owner', 'Product Deleted', 'Soft deleted Product #3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:52:20');
INSERT INTO `activity_logs` VALUES ('181', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:53:48');
INSERT INTO `activity_logs` VALUES ('182', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:53:54');
INSERT INTO `activity_logs` VALUES ('183', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:22:34');
INSERT INTO `activity_logs` VALUES ('184', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:22:48');
INSERT INTO `activity_logs` VALUES ('185', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:23:00');
INSERT INTO `activity_logs` VALUES ('186', '14', 'superadmin', 'super_admin', 'Auto Logout', 'Role \'super_admin\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:23:47');
INSERT INTO `activity_logs` VALUES ('187', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:24:06');
INSERT INTO `activity_logs` VALUES ('188', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:24:14');
INSERT INTO `activity_logs` VALUES ('189', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 19:44:01');
INSERT INTO `activity_logs` VALUES ('190', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 19:44:15');
INSERT INTO `activity_logs` VALUES ('191', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 19:44:24');
INSERT INTO `activity_logs` VALUES ('192', '5', 'owner', 'owner', 'Settings Updated', 'Website contact, UPI, and branding settings updated by Owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 19:56:42');
INSERT INTO `activity_logs` VALUES ('193', '5', 'owner', 'owner', 'Settings Updated', 'Website contact, UPI, and branding settings updated by Owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 19:57:37');
INSERT INTO `activity_logs` VALUES ('194', '14', 'superadmin', 'super_admin', 'Auto Logout', 'Role \'super_admin\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 20:02:38');
INSERT INTO `activity_logs` VALUES ('195', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 20:02:49');
INSERT INTO `activity_logs` VALUES ('196', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 20:02:56');
INSERT INTO `activity_logs` VALUES ('197', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 20:27:40');
INSERT INTO `activity_logs` VALUES ('198', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 20:28:04');
INSERT INTO `activity_logs` VALUES ('199', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 20:28:13');
INSERT INTO `activity_logs` VALUES ('200', '14', 'superadmin', 'super_admin', 'Auto Logout', 'Role \'super_admin\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 09:32:59');
INSERT INTO `activity_logs` VALUES ('201', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 09:33:14');
INSERT INTO `activity_logs` VALUES ('202', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 09:33:20');
INSERT INTO `activity_logs` VALUES ('203', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user superadmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 11:18:50');
INSERT INTO `activity_logs` VALUES ('204', '14', 'superadmin', 'super_admin', '2FA Login Success', 'User superadmin (super_admin) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 11:18:59');
INSERT INTO `activity_logs` VALUES ('205', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 13:43:27');
INSERT INTO `activity_logs` VALUES ('206', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 13:43:30');
INSERT INTO `activity_logs` VALUES ('207', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 13:43:43');
INSERT INTO `activity_logs` VALUES ('208', '5', 'owner', 'owner', 'Auto Logout', 'Role \'owner\' timed out after 30 minutes of inactivity', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 14:49:00');
INSERT INTO `activity_logs` VALUES ('209', NULL, 'System', 'guest', '2FA Requested', 'OTP dispatched (SMS/Email backup) for user owner', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 14:49:11');
INSERT INTO `activity_logs` VALUES ('210', '5', 'owner', 'owner', '2FA Login Success', 'User owner (owner) authenticated successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 14:49:18');
INSERT INTO `activity_logs` VALUES ('211', '5', 'owner', 'owner', 'Database Backup Downloaded', 'Owner downloaded SQL backup (raj_krupa_db_20261214_144947.sql)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 14:49:47');

DROP TABLE IF EXISTS `admin_users`;
CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL DEFAULT 'Admin',
  `role` enum('owner','super_admin','admin','staff') NOT NULL DEFAULT 'staff',
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT '9316803661',
  `avatar` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `failed_login_attempts` int(11) NOT NULL DEFAULT 0,
  `otp_code` varchar(10) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL,
  `lockout_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admin` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `admin_users` VALUES ('1', 'admin', '$2y$12$YJBv0RYxXZRImZKlPqv0Q./XkxyS9ZsdxwdcsBT9/Z876ffOzFeJy', 'Admin', 'admin', 'staff@rajkrupa.com', '7285897612', NULL, 'active', '0', NULL, NULL, NULL, '2026-12-09 19:22:10');
INSERT INTO `admin_users` VALUES ('5', 'owner', '$2y$12$OKPBJdbxOjHyokuXumOwYeCCYHDmP6w8S5fCUsM89qPC7EL3SO7VS', 'jenil Farm Owner (Highest Authority)', 'owner', 'rajkrupamangofarm@gmail.com', '9904200283', NULL, 'active', '0', NULL, NULL, NULL, '2026-12-14 14:49:18');
INSERT INTO `admin_users` VALUES ('14', 'superadmin', '$2y$12$zHpAb/0Ao3fuGFpo1sxROeRgF.XR.eMBpENyLlmHnNXVvzeNBNqie', 'Super Administrator', 'super_admin', 'superadmin@rajkrupa.com', '9316803661', NULL, 'active', '0', NULL, NULL, NULL, '2026-12-14 11:18:59');

DROP TABLE IF EXISTS `banners`;
CREATE TABLE `banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `banner_type` varchar(50) NOT NULL DEFAULT 'homepage',
  `title` varchar(150) DEFAULT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `image_url` varchar(255) NOT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE `contact_messages` (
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contact_messages` VALUES ('1', '2', 'jenil sojitra', '9904200283', 'jenilsojitra90@gmail.com', 'mango order', 'mango is fresh and delivery is how many time?', 'Resolved', '2026-12-10 20:03:57');

DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `coupons` VALUES ('1', 'GIRKESAR100', 'flat', '100.00', '1400.00', '500', '0', '2026-12-31', '1', '2026-12-09 19:40:33');
INSERT INTO `coupons` VALUES ('2', 'WELCOME5', 'percent', '5.00', '700.00', '1000', '0', '2026-12-31', '1', '2026-12-09 19:40:33');
INSERT INTO `coupons` VALUES ('4', 'RAJKRUPA', 'flat', '500.00', '2500.00', '100', '0', '2027-01-31', '1', '2026-12-10 12:18:08');

DROP TABLE IF EXISTS `customer_otps`;
CREATE TABLE `customer_otps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` varchar(30) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `action_type` varchar(50) NOT NULL DEFAULT 'checkout',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customer_otps` VALUES ('1', '7698393948', '566505', 'checkout', '1', '2026-11-11 16:49:04', '2026-11-11 16:44:04');
INSERT INTO `customer_otps` VALUES ('4', '6351840657', '933358', 'checkout', '1', '2026-11-28 11:07:47', '2026-11-28 11:02:47');
INSERT INTO `customer_otps` VALUES ('8', '9904200283', '675722', 'customer_login', '1', '2026-12-09 19:55:27', '2026-12-09 19:50:27');
INSERT INTO `customer_otps` VALUES ('9', '9904200283', '306162', 'checkout', '1', '2026-12-10 12:23:37', '2026-12-10 12:18:37');

DROP TABLE IF EXISTS `customer_wishlist`;
CREATE TABLE `customer_wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cust_prod` (`customer_id`,`product_id`),
  KEY `idx_wish_prod` (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `referral_code` varchar(25) DEFAULT NULL,
  `referred_by` varchar(25) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('active','blocked') NOT NULL DEFAULT 'active',
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `lockout_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_customer_phone` (`phone`),
  KEY `idx_customer_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customers` VALUES ('1', 'Abhay panasala', '6351840657', 'abhaypansala@gmail.com', NULL, 'Ahemdabad', '380001', 'yogeshwar apartment, c p nagar road, 380068', 'RKMF0001', NULL, '1', 'active', '0', NULL, NULL, '2026-12-08 20:12:30');
INSERT INTO `customers` VALUES ('2', 'jenil sojitra', '9904200283', 'jenilsojitra90@gmail.com', NULL, 'Ahemdabad', '380001', 'yogeshwar apartment, c p nagar road, 380068', 'RKMF0002', NULL, '1', 'active', '0', NULL, '2026-12-09 19:50:29', '2026-12-08 20:12:30');

DROP TABLE IF EXISTS `delivery_areas`;
CREATE TABLE `delivery_areas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `city_name` varchar(100) NOT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `estimated_days` varchar(50) NOT NULL DEFAULT '2-3 Days',
  `delivery_charge` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `delivery_areas` VALUES ('1', 'Ahmedabad', '380001', '1-2 Days', '100.00', '1', 'Express Free Delivery across Ahmedabad', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('2', 'Ahmedabad', '380015', '1-2 Days', '100.00', '1', 'Express Free Delivery across Ahmedabad', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('3', 'Surat', '395001', '1-2 Days', '0.00', '1', 'Express Free Delivery across Surat', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('4', 'Surat', '395007', '1-2 Days', '0.00', '1', 'Express Free Delivery across Surat', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('5', 'Rajkot', '360001', '1 Day', '0.00', '1', 'Next Day Morning Delivery', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('6', 'Vadodara', '390001', '1-2 Days', '0.00', '1', 'Express Free Delivery across Vadodara', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('7', 'Junagadh', '362001', 'Same Day / 1 Day', '0.00', '1', 'Direct Farm Route Free Delivery', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('8', 'Talala (Gir)', '362150', 'Same Day', '0.00', '1', 'Local Farm Pickup & Same Day Dispatch', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('9', 'Mumbai', '400001', '2-3 Days', '100.00', '1', 'Insulated Safety Crate via Express Courier', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('10', 'Pune', '411001', '2-3 Days', '120.00', '1', 'Insulated Safety Crate via Express Courier', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('11', 'Delhi / NCR', '110001', '3-4 Days', '150.00', '1', 'Air Cargo Dispatch for Peak Freshness', '2026-11-11 15:36:14');
INSERT INTO `delivery_areas` VALUES ('12', 'Bengaluru', '560001', '3-4 Days', '180.00', '1', 'Air Cargo Dispatch for Peak Freshness', '2026-11-11 15:36:14');

DROP TABLE IF EXISTS `faqs`;
CREATE TABLE `faqs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `entry_type` enum('faq','article') NOT NULL DEFAULT 'faq',
  `question_en` varchar(255) NOT NULL,
  `question_gu` varchar(255) NOT NULL,
  `answer_en` text NOT NULL,
  `answer_gu` text NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `faqs` VALUES ('1', 'faq', 'Are Raj Krupa Gir Kesar mangoes 100% carbide-free?', 'શું રાજ કૃપાની ગીર કેસર કેરી ૧૦૦% કાર્બાઈડ-મુક્ત છે?', 'Yes, every mango is hand-picked at maturity in Jashapur (Talala, Gir) and naturally ripened in traditional desi grass without calcium carbide.', 'હા, અમારી દરેક કેરી જશાપુર (તલાલા-ગીર) ની વાડીમાં કુદરતી રીતે દેશી ઘાસમાં કેમિકલ કે કાર્બાઈડ વગર પકવવામાં આવે છે.', NULL, '1', '1', '2026-12-10 10:29:18');
INSERT INTO `faqs` VALUES ('2', 'faq', 'How do I pay securely using UPI?', 'UPI ?????? ???????? ??????? ???? ???? ??????', 'After verifying your mobile OTP at checkout, scan the Raj Krupa Mango Farm UPI QR code, complete payment in your UPI app, and enter your 12-digit UTR number for verification.', 'ચેકઆઉટ સમયે મોબાઈલ OTP ચકાસી, રાજ કૃપા મેંગો ફાર્મનો UPI QR સ્કેન કરીને પેમેન્ટ પૂર્ણ કરો અને ૧૨ અંકનો UTR નંબર દાખલ કરો.', NULL, '2', '1', '2026-12-10 10:29:18');
INSERT INTO `faqs` VALUES ('3', 'faq', 'How fast is home delivery across Gujarat and India?', 'ગુજરાત અને ભારતમાં હોમ ડિલિવરી કેટલા સમયમાં થાય છે?', 'Same-day delivery in Talala/Junagadh and 1-2 business days across major Gujarat cities in ventilated orchard boxes.', 'તલાલા અને જૂનાગઢમાં તે જ દિવસે તથા ગુજરાતના મુખ્ય શહેરોમાં ૧-૨ દિવસમાં સુરક્ષિત બોક્સમાં ડિલિવરી થાય છે.', NULL, '3', '1', '2026-12-10 10:29:18');
INSERT INTO `faqs` VALUES ('4', 'article', 'How to Ripen & Store Gir Kesar Mangoes Naturally at Home', 'ઘરે ગીર કેસર કેરીને કુદરતી રીતે કેવી રીતે પકવવી અને સાચવવી?', 'Keep orchard-packed boxes at room temperature away from direct harsh sunlight. Once gently fragrant and soft near the stem, refrigerate for 1-2 hours before slicing for peak sweetness.', 'ફાર્મમાંથી આવેલા બોક્સને સીધા તડકાથી દૂર ઓરડાના તાપમાને રાખો. સુગંધ આવે અને ડીંટા પાસે સહેજ નરમ થાય ત્યારે કાપતા પહેલા ૧-૨ કલાક ફ્રિજમાં ઠંડી કરો.', NULL, '10', '1', '2026-12-10 11:05:23');
INSERT INTO `faqs` VALUES ('5', 'article', 'How to Verify Your Order & UPI Payment on Raj Krupa Mango Farm', 'રાજ કૃપા મેંગો ફાર્મ પર તમારો ઓર્ડર અને UPI પેમેન્ટ કેવી રીતે ચકાસવું?', 'Every verified checkout generates a unique RK-YYYY-XXXXXX invoice number and RKM tracking code. You can download your PDF invoice or share it via WhatsApp and Email directly from Track Order or My Profile.', 'દરેક વેરિફાઈડ ઓર્ડર પર એક ખાસ RK બિલ નંબર અને RKM ટ્રેકિંગ કોડ બને છે, જેનાથી તમે લાઇવ સ્ટેટસ જોઈ શકો છો અને PDF બિલ ડાઉનલોડ કરી શકો છો.', NULL, '11', '1', '2026-12-10 11:05:23');

DROP TABLE IF EXISTS `gallery`;
CREATE TABLE `gallery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title_en` varchar(150) NOT NULL,
  `title_gu` varchar(150) NOT NULL,
  `category` varchar(60) NOT NULL DEFAULT 'Orchard',
  `media_type` enum('photo','video') NOT NULL DEFAULT 'photo',
  `image_url` varchar(255) NOT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `gallery` VALUES ('2', 'Gir preimum', 'Gir ni kesar keri', 'Orchard', 'photo', 'uploads/gallery/ddf36b3abbe0b990b670ab0459b42ae4.png', NULL, '1', '2026-12-10 09:39:17');

DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `login_history`;
CREATE TABLE `login_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `role` varchar(30) NOT NULL,
  `ip_address` varchar(50) NOT NULL,
  `browser` varchar(100) DEFAULT NULL,
  `os` varchar(100) DEFAULT NULL,
  `device` varchar(100) DEFAULT NULL,
  `login_time` datetime NOT NULL,
  `logout_time` datetime DEFAULT NULL,
  `session_duration` varchar(50) DEFAULT NULL,
  `status` enum('Success','Failed') NOT NULL DEFAULT 'Success',
  `otp_status` varchar(50) NOT NULL DEFAULT 'Verified',
  `location` varchar(150) DEFAULT 'India',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `login_history` VALUES ('1', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-11 16:31:45', '2026-11-11 16:37:07', '5m 22s', 'Success', 'Verified', 'India', '2026-11-11 16:31:45');
INSERT INTO `login_history` VALUES ('2', '7', 'priyanshi@123', 'staff', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-11 16:37:59', '2026-11-11 16:38:27', '28s', 'Success', 'Verified', 'India', '2026-11-11 16:37:59');
INSERT INTO `login_history` VALUES ('3', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-11 16:39:02', '2026-11-11 16:58:25', '19m 23s', 'Success', 'Verified', 'India', '2026-11-11 16:39:02');
INSERT INTO `login_history` VALUES ('4', '1', 'admin', 'admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-11 17:07:53', '2026-11-11 17:08:47', '54s', 'Success', 'Verified', 'India', '2026-11-11 17:07:53');
INSERT INTO `login_history` VALUES ('5', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-11 17:11:58', '2026-11-11 19:17:18', '125m 20s', 'Success', 'Verified', 'India', '2026-11-11 17:11:58');
INSERT INTO `login_history` VALUES ('6', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-11 19:18:01', NULL, NULL, 'Success', 'Verified', 'India', '2026-11-11 19:18:01');
INSERT INTO `login_history` VALUES ('7', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-28 09:58:18', '2026-11-28 10:49:13', '50m 55s', 'Success', 'Verified', 'India', '2026-11-28 09:58:18');
INSERT INTO `login_history` VALUES ('8', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-28 10:49:44', '2026-11-28 11:42:54', '53m 10s', 'Success', 'Verified', 'India', '2026-11-28 10:49:44');
INSERT INTO `login_history` VALUES ('9', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-28 11:43:19', '2026-11-28 13:13:51', '90m 32s', 'Success', 'Verified', 'India', '2026-11-28 11:43:19');
INSERT INTO `login_history` VALUES ('10', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-11-28 13:14:32', NULL, NULL, 'Success', 'Verified', 'India', '2026-11-28 13:14:32');
INSERT INTO `login_history` VALUES ('11', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-01 19:08:18', NULL, NULL, 'Success', 'Verified', 'India', '2026-12-01 19:08:18');
INSERT INTO `login_history` VALUES ('12', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-08 19:43:15', '2026-12-08 20:57:24', '74m 9s', 'Success', 'Verified', 'India', '2026-12-08 19:43:15');
INSERT INTO `login_history` VALUES ('13', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-08 20:57:47', '2026-12-09 09:13:03', '735m 16s', 'Success', 'Verified', 'India', '2026-12-08 20:57:47');
INSERT INTO `login_history` VALUES ('14', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-09 09:13:30', '2026-12-09 19:11:22', '597m 52s', 'Success', 'Verified', 'India', '2026-12-09 09:13:30');
INSERT INTO `login_history` VALUES ('15', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-09 19:11:34', '2026-12-09 19:20:11', '8m 37s', 'Success', 'Verified', 'India', '2026-12-09 19:11:34');
INSERT INTO `login_history` VALUES ('16', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-09 19:20:42', NULL, NULL, 'Success', 'Verified', 'India', '2026-12-09 19:20:42');
INSERT INTO `login_history` VALUES ('17', '1', 'admin', 'admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-09 19:22:10', '2026-12-10 10:40:37', '918m 27s', 'Success', 'Verified', 'India', '2026-12-09 19:22:10');
INSERT INTO `login_history` VALUES ('18', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-09 19:23:28', '2026-12-10 09:31:42', '848m 14s', 'Success', 'Verified', 'India', '2026-12-09 19:23:28');
INSERT INTO `login_history` VALUES ('19', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-09 19:24:32', '2026-12-10 09:31:46', '847m 14s', 'Success', 'Verified', 'India', '2026-12-09 19:24:32');
INSERT INTO `login_history` VALUES ('20', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 09:32:01', '2026-12-10 11:28:42', '116m 41s', 'Success', 'Verified', 'India', '2026-12-10 09:32:01');
INSERT INTO `login_history` VALUES ('21', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 10:40:59', NULL, NULL, 'Success', 'Verified', 'India', '2026-12-10 10:40:59');
INSERT INTO `login_history` VALUES ('22', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 10:42:06', '2026-12-10 11:29:44', '47m 38s', 'Success', 'Verified', 'India', '2026-12-10 10:42:06');
INSERT INTO `login_history` VALUES ('23', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 10:48:03', '2026-12-10 11:29:41', '41m 38s', 'Success', 'Verified', 'India', '2026-12-10 10:48:03');
INSERT INTO `login_history` VALUES ('24', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 11:29:19', '2026-12-10 12:08:54', '39m 35s', 'Success', 'Verified', 'India', '2026-12-10 11:29:19');
INSERT INTO `login_history` VALUES ('25', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 11:30:11', '2026-12-10 17:22:34', '352m 23s', 'Success', 'Verified', 'India', '2026-12-10 11:30:11');
INSERT INTO `login_history` VALUES ('26', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 12:08:34', NULL, NULL, 'Success', 'Verified', 'India', '2026-12-10 12:08:34');
INSERT INTO `login_history` VALUES ('27', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 12:53:54', '2026-12-10 17:23:47', '269m 53s', 'Success', 'Verified', 'India', '2026-12-10 12:53:54');
INSERT INTO `login_history` VALUES ('28', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 17:23:00', '2026-12-10 19:44:01', '141m 1s', 'Success', 'Verified', 'India', '2026-12-10 17:23:00');
INSERT INTO `login_history` VALUES ('29', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 17:24:14', '2026-12-10 20:02:38', '158m 24s', 'Success', 'Verified', 'India', '2026-12-10 17:24:14');
INSERT INTO `login_history` VALUES ('30', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 19:44:24', '2026-12-10 20:27:40', '43m 16s', 'Success', 'Verified', 'India', '2026-12-10 19:44:24');
INSERT INTO `login_history` VALUES ('31', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 20:02:56', '2026-12-14 09:32:59', '5130m 3s', 'Success', 'Verified', 'India', '2026-12-10 20:02:56');
INSERT INTO `login_history` VALUES ('32', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-10 20:28:13', NULL, NULL, 'Success', 'Verified', 'India', '2026-12-10 20:28:13');
INSERT INTO `login_history` VALUES ('33', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-14 09:33:20', NULL, NULL, 'Success', 'Verified', 'India', '2026-12-14 09:33:20');
INSERT INTO `login_history` VALUES ('34', '14', 'superadmin', 'super_admin', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-14 11:18:59', NULL, NULL, 'Success', 'Verified', 'India', '2026-12-14 11:18:59');
INSERT INTO `login_history` VALUES ('35', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-14 13:43:43', '2026-12-14 14:49:00', '65m 17s', 'Success', 'Verified', 'India', '2026-12-14 13:43:43');
INSERT INTO `login_history` VALUES ('36', '5', 'owner', 'owner', '::1', 'Google Chrome', 'Windows 10/11', 'Desktop PC / Laptop', '2026-12-14 14:49:18', NULL, NULL, 'Success', 'Verified', 'India', '2026-12-14 14:49:18');

DROP TABLE IF EXISTS `login_users`;
CREATE TABLE `login_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `last_login` datetime DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `newsletter_subscribers`;
CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sub_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `newsletter_subscribers` VALUES ('1', 'saahosast09@gmail.com', '2026-12-10 20:02:30');

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notifications` VALUES ('1', 'all_customers', NULL, 'Welcome to Raj Krupa Mango Farm 2026 Season', 'àª°àª¾àªœ àª•à«ƒàªªàª¾ àª®à«‡àª‚àª—à«‹ àª«àª¾àª°à«àª® àª¸à«€àªàª¨ à«¨à«¦à«¨à«¬ àª®àª¾àª‚ àª†àªªàª¨à«àª‚ àª¸à«àªµàª¾àª—àª¤ àª›à«‡', 'Authentic Jashapur (Gir) Kesar mango boxes & natural pulp are fresh and ready for doorstep dispatch.', 'àªœàª¶àª¾àªªà«àª° (àª—à«€àª°) àª¨à«€ àª…àª¸àª² àª•à«‡àª¸àª° àª•à«‡àª°à«€àª¨àª¾ àª¬à«‹àª•à«àª¸ àª…àª¨à«‡ àª¶à«àª¦à«àª§ àª°àª¸ àª¹àªµà«‡ àª¤àª¾àªœàª¾ àªªà«‡àª•àª¿àª‚àª—àª®àª¾àª‚ àª‰àªªàª²àª¬à«àª§ àª›à«‡.', '1', '2026-12-09 19:40:34');

DROP TABLE IF EXISTS `order_tracking_logs`;
CREATE TABLE `order_tracking_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `tracking_id` varchar(50) NOT NULL,
  `status` varchar(50) NOT NULL,
  `location` varchar(100) DEFAULT 'Jashapur (Gir) Farm',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `tracking_id` (`tracking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tracking_id` varchar(50) NOT NULL,
  `invoice_no` varchar(50) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `customer_email` varchar(100) DEFAULT NULL,
  `delivery_address` text NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `order_items` text NOT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `coupon_code` varchar(40) DEFAULT NULL,
  `delivery_charge` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(50) NOT NULL DEFAULT 'COD',
  `payment_status` varchar(50) NOT NULL DEFAULT 'Pending',
  `order_status` varchar(50) NOT NULL DEFAULT 'New',
  `notes` text DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `deleted_by` varchar(50) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `tracking_id` (`tracking_id`),
  UNIQUE KEY `invoice_no` (`invoice_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `otp_rate_limits`;
CREATE TABLE `otp_rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` varchar(30) NOT NULL,
  `ip_address` varchar(50) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_otp_rl` (`phone`,`ip_address`,`sent_at`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `otp_rate_limits` VALUES ('18', '9316803661', '::1', 'admin_2fa', '2026-12-10 11:29:09');
INSERT INTO `otp_rate_limits` VALUES ('19', '9904200283', '::1', 'admin_2fa', '2026-12-10 11:30:01');
INSERT INTO `otp_rate_limits` VALUES ('20', '9904200283', '::1', 'admin_2fa', '2026-12-10 12:08:24');
INSERT INTO `otp_rate_limits` VALUES ('21', '9904200283', '::1', 'checkout', '2026-12-10 12:18:37');
INSERT INTO `otp_rate_limits` VALUES ('22', '9316803661', '::1', 'admin_2fa', '2026-12-10 12:53:46');
INSERT INTO `otp_rate_limits` VALUES ('23', '9904200283', '::1', 'admin_2fa', '2026-12-10 17:22:46');
INSERT INTO `otp_rate_limits` VALUES ('24', '9316803661', '::1', 'admin_2fa', '2026-12-10 17:24:04');
INSERT INTO `otp_rate_limits` VALUES ('25', '9904200283', '::1', 'admin_2fa', '2026-12-10 19:44:13');
INSERT INTO `otp_rate_limits` VALUES ('26', '9316803661', '::1', 'admin_2fa', '2026-12-10 20:02:47');
INSERT INTO `otp_rate_limits` VALUES ('27', '9904200283', '::1', 'admin_2fa', '2026-12-10 20:28:02');
INSERT INTO `otp_rate_limits` VALUES ('28', '9316803661', '::1', 'admin_2fa', '2026-12-14 09:33:12');
INSERT INTO `otp_rate_limits` VALUES ('29', '9316803661', '::1', 'admin_2fa', '2026-12-14 11:18:47');
INSERT INTO `otp_rate_limits` VALUES ('30', '9904200283', '::1', 'admin_2fa', '2026-12-14 13:43:25');
INSERT INTO `otp_rate_limits` VALUES ('31', '9904200283', '::1', 'admin_2fa', '2026-12-14 13:43:28');
INSERT INTO `otp_rate_limits` VALUES ('32', '9904200283', '::1', 'admin_2fa', '2026-12-14 14:49:09');

DROP TABLE IF EXISTS `password_reset_otps`;
CREATE TABLE `password_reset_otps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `contact` varchar(100) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `username` (`username`),
  KEY `otp_code` (`otp_code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `password_reset_otps` VALUES ('1', '5', 'owner', '9904200283', '181023', '1', '2026-12-09 19:28:50', '2026-12-09 19:23:50');

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `tracking_id` varchar(50) NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'UPI_QR',
  `transaction_ref` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('Pending','Verified','Failed') NOT NULL DEFAULT 'Pending',
  `proof_image` varchar(255) DEFAULT NULL,
  `verified_by` varchar(50) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `product_reviews`;
CREATE TABLE `product_reviews` (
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

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name_gu` varchar(150) NOT NULL,
  `name_en` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'mango',
  `weight` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `original_price` decimal(10,2) DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 100,
  `sold_count` int(11) NOT NULL DEFAULT 0,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 1,
  `is_seasonal` tinyint(1) NOT NULL DEFAULT 1,
  `image_url` varchar(255) NOT NULL,
  `extra_images` text DEFAULT NULL,
  `badge_gu` varchar(50) DEFAULT NULL,
  `badge_en` varchar(50) DEFAULT NULL,
  `description_gu` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `deleted_by` varchar(50) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `products` VALUES ('1', 'રાજ કૃપા સ્પેશિયલ કેસર (૧૦ કિલો બોક્સ)', 'Raj Krupa Special Kesar (10 KG Box)', 'mango', '10 KG Box', '1650.00', '1800.00', '20', '3', '1', '1', '1', 'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png', NULL, 'બેસ્ટ સેલર (Best Seller)', 'Best Seller', 'જશાપુર (ગીર) ની અસલ દેશી ઘાસમાં પકવેલી પ્રીમિયમ A-ગ્રેડ કેસર કેરી.', 'Original Gir Talala Kesar naturally ripened in traditional hay.', '0', NULL, NULL, '2026-11-06 15:25:04');
INSERT INTO `products` VALUES ('2', 'ગીર કેસર કેરી ફેમિલી પેક (૫ કિલો બોક્સ)', 'Gir Kesar Family Pack (5 KG Box)', 'mango', '5 KG Box', '799.00', '950.00', '20', '0', '1', '1', '1', 'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png', NULL, 'ફેમિલી ચોઈસ', 'Family Choice', 'નાના પરિવાર માટે અનુકૂળ ૫ કિલોનું ફ્રેશ બોક્સ.', 'Perfect 5kg box for smaller families.', '0', NULL, NULL, '2026-11-06 15:25:04');
INSERT INTO `products` VALUES ('3', 'રોયલ જમ્બો બોક્સ (૨૦ કિલો મહા પેક)', 'Royal Jumbo Box (20 KG Feast)', 'mango', '20 KG (2x10kg)', '2899.00', '3400.00', '20', '4', '1', '1', '1', 'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png', NULL, 'વધુ બચત (Big Saver)', 'Big Saver', 'સગાં-સંબંધીઓ અને મિત્રોને ભેટ આપવા માટે ૨૦ કિલોનું બલ્ક પેક.', 'Bulk pack ideal for gifting to family and friends.', '1', 'owner', '2026-12-10 12:52:20', '2026-11-06 15:25:04');
INSERT INTO `products` VALUES ('4', '૧૦૦% શુદ્ધ કેસર કેરીનો રસ (૧ લિટર)', '100% Pure Kesar Mango Pulp (1 Liter)', 'juice', '1 Liter Bottle', '299.00', '350.00', '120', '0', '1', '1', '1', 'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png', NULL, 'નો પ્રિઝર્વેટિવ', 'No Preservatives', 'પાણી કે કલર વગરનો શુદ્ધ કેસર કેરીનો થીક રસ.', '100% pure thick natural pulp without water or additives.', '0', NULL, NULL, '2026-11-06 15:25:04');
INSERT INTO `products` VALUES ('5', 'શુદ્ધ રસ ફેમિલી પેક (૨ લિટર)', 'Pure Mango Pulp Family Pack (2 Liters)', 'juice', '2 Liters (2x1L)', '549.00', '650.00', '20', '3', '1', '1', '1', 'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png', NULL, 'સ્પેશિયલ ડિસ્કાઉન્ટ', 'Special Discount', '૨ લિટર શુદ્ધ રસ પર વિશેષ રાહત દર.', '2 Liters of fresh Kesar pulp with extra savings.', '0', NULL, NULL, '2026-11-06 15:25:04');
INSERT INTO `products` VALUES ('6', 'ગીર મહા કોમ્બો (૧૦ કિગ્રા કેરી + ૧ લીટર રસ)', 'Gir Grand Combo (10 KG Mango + 1L Juice)', 'mango', 'Combo Pack', '1699.00', '2099.00', '100', '0', '1', '1', '1', 'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png', NULL, 'સુપર કોમ્બો (Super Deal)', 'Super Deal', '૧૦ કિલો પ્રીમિયમ કેસર કેરી સાથે ૧ લિટર અસલ રસ મફત જેવા ભાવે.', 'Complete combo pack with 10kg mangoes and 1L pure juice.', '1', 'owner', '2026-12-10 12:52:10', '2026-11-06 15:25:04');

DROP TABLE IF EXISTS `review_likes`;
CREATE TABLE `review_likes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `review_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rev_like` (`review_id`,`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `security_logs`;
CREATE TABLE `security_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_type` varchar(100) NOT NULL,
  `severity` enum('Low','Medium','High','Critical') DEFAULT 'Medium',
  `ip_address` varchar(50) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `username_attempted` varchar(100) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `security_logs` VALUES ('1', 'Unauthorized Access Attempt', 'Low', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'priyanshi@123', 'Staff attempted to access Admin module', '2026-11-11 16:38:05');
INSERT INTO `security_logs` VALUES ('2', 'Unauthorized Access Attempt', 'Low', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'priyanshi@123', 'Staff attempted to access Admin module', '2026-11-11 16:38:20');
INSERT INTO `security_logs` VALUES ('3', 'Orders Table Reset', 'Critical', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'owner', 'Orders table truncated by Owner', '2026-11-28 10:53:59');
INSERT INTO `security_logs` VALUES ('4', 'Failed Reset Attempt', 'Critical', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'owner', 'Failed master password for maintenance action: reset_users', '2026-11-28 10:58:15');
INSERT INTO `security_logs` VALUES ('5', 'Invalid OTP Attempt', 'Medium', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'rajkrupamangofarm@gmail.com', 'Invalid 2FA OTP entered for User ID: 5', '2026-12-09 09:13:20');
INSERT INTO `security_logs` VALUES ('6', 'Failed Login Attempt', 'Medium', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '9904200283', 'Incorrect credentials for ID: 9904200283', '2026-12-09 19:22:57');
INSERT INTO `security_logs` VALUES ('7', 'Password Reset Complete', 'Medium', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'owner', 'Password reset completed for owner', '2026-12-09 19:24:14');
INSERT INTO `security_logs` VALUES ('8', 'Failed Reset Auth Step 1', 'Critical', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'owner', 'Invalid Owner password for module: reset_orders', '2026-12-10 10:43:29');
INSERT INTO `security_logs` VALUES ('9', 'Failed Login Attempt', 'Medium', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '9316803661', 'Incorrect credentials for ID: 9316803661', '2026-12-10 10:46:43');
INSERT INTO `security_logs` VALUES ('10', 'Failed Login Attempt', 'Medium', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '9316803661', 'Incorrect credentials for ID: 9316803661', '2026-12-10 10:46:54');

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=22341 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` VALUES ('1', 'site_name', 'રાજ કૃપા મેંગો ફાર્મ (Raj Krupa Mango Farm)', '2026-11-06 15:25:05');
INSERT INTO `settings` VALUES ('2', 'phone', '9904200283', '2026-11-11 14:43:01');
INSERT INTO `settings` VALUES ('3', 'whatsapp', '9904200283', '2026-12-08 20:12:30');
INSERT INTO `settings` VALUES ('4', 'email', 'rajkrupamangofarm@gmail.com', '2026-11-06 15:25:05');
INSERT INTO `settings` VALUES ('5', 'address', 'રાજ કૃપા મેંગો ફાર્મ, મુ. જશાપુર (ગીર), તા. તલાલા, જિલ્લો: (ગીર) સોમનાથ, ગુજરાત - ૩૬૨૧૫૦', '2026-12-08 19:46:11');
INSERT INTO `settings` VALUES ('6', 'google_map', 'https://www.google.com/maps/place/Raj+krupa+farm+house+%F0%9F%8F%A1/@21.1058811,70.6223732,15z/data=!4m6!3m5!1s0x3be2b9007374db45:0x6410ecb073f57a7c!8m2!3d21.1058808!4d70.6292464!16s%2Fg%2F11z7f9m___?entry=ttu&g_ep=EgoyMDI2MTIwNy4wIKXMDSoASAFQAw%3D%3D', '2026-12-10 19:57:37');
INSERT INTO `settings` VALUES ('7', 'facebook', 'https://www.facebook.com/share/1DtYY5SDRi/', '2026-12-09 09:34:45');
INSERT INTO `settings` VALUES ('8', 'instagram', 'https://www.instagram.com/raj_krupa_mango_farm?utm_source=ig_web_button_share_sheet&avpt=ZDNlZDc0MzIxNw==', '2026-12-09 09:34:45');
INSERT INTO `settings` VALUES ('9', 'youtube', 'https://l.instagram.com/?u=https%3A%2F%2Fyoutube.com%2F%40jenilsojitra%3Fsi%3DICec0UzFH1bGr1BH%26fbclid%3DPAZXh0bgNhZW0CMTEAcGRvZgJzcnRjBmFwcF9pZA85MzY2MTk3NDMzOTI0NTkAAaeziOnIlJT0IhS9_qBLI9NgXljS8oGuEveyHiLYnTV2EPo6VmqE6D4O-0FI0g_aem_2WuUZbSbjpN7ROlqi366PQ&e=AUA75J5ng9lpGIXEyUMkw_awefw4OATD-yJQq7yzIOvoSX_7izjG5LebO9WV67oIklbEApYeEwzYwW1swPY3MuhXEU3pI-u82Q_KR7RV_8gtA-zxWtS_PP8UqJVDob5co0DP5srnZSo47JIVBYVkwZs', '2026-12-09 09:34:45');
INSERT INTO `settings` VALUES ('10', 'logo_url', 'https://forthcoming-rose-fnc9xrggcp.edgeone.app/Raj%20Krupa%20Mango%20Farm%20logo.png', '2026-11-06 15:25:05');
INSERT INTO `settings` VALUES ('11', 'banner_homepage', 'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png', '2026-11-06 15:25:05');
INSERT INTO `settings` VALUES ('12', 'banner_offer', 'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png', '2026-11-06 15:25:05');
INSERT INTO `settings` VALUES ('13', 'banner_festival', '', '2026-11-06 15:25:05');
INSERT INTO `settings` VALUES ('7685', 'upi_id', 'jenilpatel9089@oksbi', '2026-12-08 20:12:30');
INSERT INTO `settings` VALUES ('22212', 'gst_enabled', '0', '2026-12-08 20:12:30');
INSERT INTO `settings` VALUES ('22213', 'gst_rate', '0', '2026-12-08 20:12:30');
INSERT INTO `settings` VALUES ('22214', 'gstin', '', '2026-12-08 20:12:30');
INSERT INTO `settings` VALUES ('22215', 'sms_provider', 'disabled', '2026-12-08 20:12:30');
INSERT INTO `settings` VALUES ('22216', 'sms_api_key', '', '2026-12-08 20:12:30');
INSERT INTO `settings` VALUES ('22217', 'sms_sender_id', 'RKMFAR', '2026-12-08 20:12:30');
INSERT INTO `settings` VALUES ('22218', 'sms_template_id', '', '2026-12-08 20:12:30');
INSERT INTO `settings` VALUES ('22240', 'upi_qr_image_url', '', '2026-12-09 19:40:34');
INSERT INTO `settings` VALUES ('22241', 'pg_provider', 'upi_direct', '2026-12-09 19:40:34');
INSERT INTO `settings` VALUES ('22242', 'pg_key_id', '', '2026-12-09 19:40:34');
INSERT INTO `settings` VALUES ('22243', 'pg_key_secret', '', '2026-12-09 19:40:34');
INSERT INTO `settings` VALUES ('22244', 'marquee_en', 'Festival Offer Live! Save ₹100 with Code GIRKESAR100 • Today\'s Fresh Harvest Batch Ready • Free Delivery on Selected Gujarat PINs • New Kesar Pulp Arrivals!', '2026-12-10 10:29:18');
INSERT INTO `settings` VALUES ('22245', 'marquee_gu', 'તહેવાર સ્પેશિયલ ઓફર! કોડ GIRKESAR100 પર ₹૧૦૦ બચત • આજનો તાજો પાક તૈયાર • પસંદગીના શહેરોમાં મફત ડિલિવરી • તાજો કેસર રસ ઉપલબ્ધ!', '2026-12-10 10:29:18');
INSERT INTO `settings` VALUES ('22246', 'cms_hero_title', 'Raj Krupa Mango Farm', '2026-12-10 10:28:59');
INSERT INTO `settings` VALUES ('22248', 'cms_hero_subtitle_en', 'Located in the lush Gir region of Talala, Raj Krupa Mango Farm delivers naturally ripened, carbide-free Gir Kesar mangoes directly from our orchard to your home.', '2026-12-10 10:28:59');
INSERT INTO `settings` VALUES ('22250', 'cms_products_title_en', 'Famous Gir Kesar Mangoes', '2026-12-10 11:05:23');
INSERT INTO `settings` VALUES ('22251', 'cms_products_title_gu', 'ગીરની કેસર કેરી', '2026-12-10 10:29:18');
INSERT INTO `settings` VALUES ('22252', 'cms_products_highlights_gu', 'તાલાલા ગીરની પ્રખ્યાત કેસર કેરી | કાર્બાઇડ ફ્રી | 100% કુદરતી | ફાર્મ થી સીધી | શ્રેષ્ઠ ગુણવત્તા', '2026-12-10 10:29:18');
INSERT INTO `settings` VALUES ('22255', 'cms_footer_tagline_en', 'Authentic Gir Forest Kesar Mango Orchard - Jashapur, Talala (Gir), Gujarat.', '2026-12-10 10:28:59');
INSERT INTO `settings` VALUES ('22256', 'email_notifications_enabled', '1', '2026-12-10 10:28:59');
INSERT INTO `settings` VALUES ('22257', 'sms_notifications_enabled', '1', '2026-12-10 10:28:59');
INSERT INTO `settings` VALUES ('22274', 'cms_hero_badge', 'Gir Forest Heritage • Kesar Orchard', '2026-12-10 10:29:39');
INSERT INTO `settings` VALUES ('22275', 'cms_hero_subtitle_gu', 'તાલાલા ગીરના કુદરતી વાતાવરણમાં પાકેલી ૧૦૦% કાર્બાઈડ-મુક્ત અસલ કેસર કેરી ખેતરથી સીધી તમારા ઘરે.', '2026-12-10 10:29:39');
INSERT INTO `settings` VALUES ('22276', 'cms_about_title_gu', 'તાલાલા ગીર ની પ્રખ્યાત કેસર કેરી', '2026-12-10 10:29:39');
INSERT INTO `settings` VALUES ('22277', 'cms_about_body_gu', 'રાજ કૃપા મેંગો ફાર્મ તલાલા (ગીર) ના કુદરતી જંગલ વિસ્તારમાં આવેલું છે અને પોતાની અસલ, મીઠી અને કાર્બાઇડ-મુક્ત કેસર કેરી માટે જાણીતું છે. ખેડૂત દ્વારા સીધું વેચાણ અને શુદ્ધતાની મીઠાશ હવે તમને ઘરે બેઠા બેઠા મળી જશે.', '2026-12-10 10:29:39');
INSERT INTO `settings` VALUES ('22306', 'ga_measurement_id', '', '2026-12-10 19:56:42');
INSERT INTO `settings` VALUES ('22307', 'gsc_verification', '', '2026-12-10 19:56:42');
INSERT INTO `settings` VALUES ('22308', 'backup_schedule', '', '2026-12-10 19:56:42');
INSERT INTO `settings` VALUES ('22309', 'cloud_backup_webhook', '', '2026-12-10 19:56:42');

DROP TABLE IF EXISTS `stock_logs`;
CREATE TABLE `stock_logs` (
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

SET FOREIGN_KEY_CHECKS=1;
