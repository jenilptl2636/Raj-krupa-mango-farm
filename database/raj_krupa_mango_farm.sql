/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: raj_krupa_mango_farm
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=97 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES
(1,1,'admin','admin','Login Success','User admin (admin) logged in successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 09:55:15'),
(2,1,'admin','admin','Order Status Updated','Order #3 status changed to Processing','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 09:58:53'),
(3,1,'admin','admin','Order Status Updated','Order #3 status changed to Delivered','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 09:58:56'),
(4,1,'admin','admin','Auto Logout','Session timed out after 30 minutes of inactivity','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 13:13:11'),
(5,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9904200283 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 13:14:01'),
(6,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9904200283 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 13:18:34'),
(7,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9904200283 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 13:18:57'),
(8,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9904200283 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 13:19:28'),
(9,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9904200283 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 13:20:42'),
(10,NULL,'System','guest','Login Blocked','Locked out IP: ::1 attempted: 9904200283','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 13:21:13'),
(11,NULL,'System','guest','Login Blocked','Locked out IP: ::1 attempted: 9316803661','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-06 13:22:51'),
(12,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9904200283 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-09 09:57:11'),
(13,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9316803661 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-09 09:59:22'),
(14,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9316803661 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','2026-11-11 08:15:03'),
(15,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9316803661 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 08:33:30'),
(16,NULL,'System','guest','OTP Generated','6-digit OTP generated for superadmin','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 08:54:53'),
(17,NULL,'System','guest','Login Failed','Failed credentials attempt for: 9904200283 from IP: ::1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 08:54:55'),
(18,2,'superadmin','super_admin','2FA Login Success','User superadmin authenticated with OTP successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 08:55:08'),
(19,2,'superadmin','super_admin','User Created','Super Admin created user: 9904200283 with role: admin','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 08:57:01'),
(20,2,'superadmin','super_admin','User Created','Super Admin created user: jenil2636 with role: admin','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 08:58:07'),
(21,2,'superadmin','super_admin','Settings Updated','Website contact and social settings updated','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:13:01'),
(22,2,'superadmin','super_admin','Logout','User superadmin logged out','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:13:28'),
(23,NULL,'System','guest','OTP Generated','6-digit OTP generated for admin','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:14:03'),
(24,1,'admin','admin','2FA Login Success','User admin authenticated with OTP successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:14:31'),
(25,1,'admin','admin','Order Status Updated','Order #3 status changed to Delivered','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:15:08'),
(26,1,'admin','admin','Logout','User admin logged out','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:16:41'),
(27,NULL,'System','guest','OTP Generated','6-digit OTP generated for superadmin','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:17:06'),
(28,2,'superadmin','super_admin','2FA Login Success','User superadmin authenticated with OTP successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:17:17'),
(29,2,'superadmin','super_admin','Order Soft Deleted','Order #1 moved to trash by superadmin','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:23:57'),
(30,2,'superadmin','super_admin','Order Restored','Order #1 restored from trash by superadmin','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:24:38'),
(31,2,'superadmin','super_admin','Order Status Updated','Order #4 status changed to Processing','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 09:33:11'),
(32,2,'superadmin','super_admin','Auto Logout','Session timed out after 30 minutes of inactivity','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:00:36'),
(33,5,'owner','owner','2FA Login Success','User owner (owner) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:01:45'),
(34,5,'owner','owner','Order Status Updated','Order #6 status changed to Processing','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:02:42'),
(35,5,'owner','owner','Order Status Updated','Order #5 status changed to Processing','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:02:47'),
(36,5,'owner','owner','User Updated','Updated details for User ID #3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:04:02'),
(37,5,'owner','owner','User Created','Created staff user: priyanshi@123','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:05:32'),
(38,5,'owner','owner','User Updated','Updated details for User ID #5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:06:15'),
(39,5,'owner','owner','Logout','User owner logged out','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:07:07'),
(40,7,'priyanshi@123','staff','2FA Login Success','User priyanshi@123 (staff) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:07:59'),
(41,7,'priyanshi@123','staff','Logout','User priyanshi@123 logged out','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:08:27'),
(42,5,'owner','owner','2FA Login Success','User owner (owner) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:09:02'),
(43,5,'owner','owner','Logout','User owner logged out','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:28:25'),
(44,1,'admin','admin','2FA Login Success','User admin (admin) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:37:53'),
(45,1,'admin','admin','Logout','User admin logged out','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:38:47'),
(46,5,'owner','owner','2FA Login Success','User owner (owner) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 11:41:58'),
(47,5,'owner','owner','Auto Logout','Session timed out after 30 minutes of inactivity','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 13:47:18'),
(48,5,'owner','owner','2FA Login Success','User owner (owner) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 13:48:01'),
(49,NULL,'System','guest','2FA Requested','OTP dispatched for user owner','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 04:28:09'),
(50,5,'owner','owner','2FA Login Success','User owner (owner) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 04:28:18'),
(51,5,'owner','owner','Order Status Updated','Order #7 status changed to Payment Verified','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 04:28:44'),
(52,5,'owner','owner','Order Status Updated','Order #7 status changed to Confirmed','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 04:28:50'),
(53,5,'owner','owner','Order Status Updated','Order #4 status changed to Dispatched','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 04:29:14'),
(54,5,'owner','owner','Order Status Updated','Order #5 status changed to Dispatched','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 04:29:18'),
(55,5,'owner','owner','Order Status Updated','Order #6 status changed to Dispatched','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 04:29:22'),
(56,5,'owner','owner','Auto Logout','Role \'owner\' timed out after 30 minutes of inactivity','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:19:13'),
(57,NULL,'System','guest','2FA Requested','OTP dispatched for user owner','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:19:36'),
(58,5,'owner','owner','2FA Login Success','User owner (owner) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:19:44'),
(59,5,'owner','owner','Order Status Updated','Order #8 status changed to Payment Verified','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:20:21'),
(60,5,'owner','owner','Order Status Updated','Order #8 status changed to Confirmed','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:20:32'),
(61,5,'owner','owner','System Maintenance','All orders, payments, and tracking logs have been completely reset by Farm Owner.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:23:59'),
(62,5,'owner','owner','User Deleted','Deleted user 9904200283 (owner)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:25:51'),
(63,5,'owner','owner','User Deleted','Deleted user superadmin (super_admin)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:25:59'),
(64,5,'owner','owner','User Deleted','Deleted user superadmin (super_admin)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:26:04'),
(65,5,'owner','owner','User Deleted','Deleted user superadmin (super_admin)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:26:11'),
(66,5,'owner','owner','User Deleted','Deleted user superadmin (super_admin)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:26:18'),
(67,5,'owner','owner','User Deleted','Deleted user superadmin (super_admin)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:26:23'),
(68,5,'owner','owner','User Deleted','Deleted user superadmin (super_admin)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:26:29'),
(69,5,'owner','owner','User Deleted','Deleted user superadmin (super_admin)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:26:34'),
(70,5,'owner','owner','User Deleted','Deleted user priyanshi@123 (staff)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:26:41'),
(71,5,'owner','owner','User Deleted','Deleted user staff (staff)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:26:47'),
(72,5,'owner','owner','User Deleted','Deleted user staff (staff)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:26:52'),
(73,5,'owner','owner','User Deleted','Deleted user staff (staff)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:27:06'),
(74,5,'owner','owner','Password Reset','Password reset for User ID #5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:27:39'),
(75,5,'owner','owner','User Deleted','Deleted user jenil2636 (admin)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:28:31'),
(76,5,'owner','owner','Order Status Updated','Order #1 status changed to Payment Verified','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:30:17'),
(77,5,'owner','owner','Order Status Updated','Order #1 status changed to Confirmed','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:34:49'),
(78,5,'owner','owner','Order Status Updated','Order #1 status changed to Delivered','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:34:59'),
(79,5,'owner','owner','Order Status Updated','Order #2 status changed to Payment Verified','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 05:35:05'),
(80,5,'owner','owner','Auto Logout','Role \'owner\' timed out after 30 minutes of inactivity','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 06:12:54'),
(81,NULL,'System','guest','2FA Requested','OTP dispatched for user owner','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 06:13:05'),
(82,5,'owner','owner','2FA Login Success','User owner (owner) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 06:13:19'),
(83,5,'owner','owner','User Updated','Updated details for User ID #14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 06:14:06'),
(84,5,'owner','owner','User Updated','Updated details for User ID #1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 06:14:23'),
(85,5,'owner','owner','User Updated','Updated details for User ID #1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 06:14:35'),
(86,5,'owner','owner','User Updated','Updated details for User ID #17','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 06:14:45'),
(87,5,'owner','owner','Auto Logout','Role \'owner\' timed out after 30 minutes of inactivity','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 07:43:51'),
(88,NULL,'System','guest','2FA Requested','OTP dispatched for user owner','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 07:44:10'),
(89,5,'owner','owner','2FA Login Success','User owner (owner) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 07:44:32'),
(90,5,'owner','owner','Delivery Area Updated','Updated Area ID #1 (Ahmedabad)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 07:47:05'),
(91,5,'owner','owner','Delivery Status Toggled','Delivery Area #2 status set to 0','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 07:47:19'),
(92,5,'owner','owner','Delivery Status Toggled','Delivery Area #2 status set to 0','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 07:47:24'),
(93,5,'owner','owner','Delivery Status Toggled','Delivery Area #2 status set to 1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 07:47:31'),
(94,5,'owner','owner','Delivery Area Updated','Updated Area ID #2 (Ahmedabad)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 07:47:41'),
(95,NULL,'System','guest','2FA Requested','OTP dispatched for user owner','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-01 13:38:08'),
(96,5,'owner','owner','2FA Login Success','User owner (owner) authenticated successfully','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-01 13:38:18');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admin_users`
--

DROP TABLE IF EXISTS `admin_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_users`
--

LOCK TABLES `admin_users` WRITE;
/*!40000 ALTER TABLE `admin_users` DISABLE KEYS */;
INSERT INTO `admin_users` VALUES
(1,'admin','$2y$10$LW.mG6fCEJYVn.0RNhbXbujpgP8b3vAcusHdJWm.ayPeFM.XLDd1C','Admin','admin','staff@rajkrupa.com','9876543210',NULL,'inactive',0,NULL,NULL,NULL,'2026-11-11 17:07:53'),
(5,'owner','$2y$10$sfYirC7Suj8FgW01eONTJeiBIECAtEfwNTJ6MQ.75IJ9DYQJJR3t.','jenil Farm Owner (Highest Authority)','owner','rajkrupamangofarm@gmail.com','9316803661',NULL,'active',0,NULL,NULL,NULL,'2026-12-01 19:08:18'),
(14,'superadmin','$2y$10$JtP1XqhtfaxC2OFmrI18pOXhJjFXdTt55KtFebebRyW0MUDaj7/02','Super Administrator','super_admin','superadmin@rajkrupa.com','9876543211',NULL,'inactive',0,NULL,NULL,NULL,NULL),
(17,'staff','$2y$10$zd.9g7IQw3oFDutouuQb7ObqrwUTiRxqwFH0gN97ZFKutX8pqsWEC','Farm Store Staff','staff','staff@rajkrupa.com','9123456780',NULL,'inactive',0,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `admin_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `banners`
--

DROP TABLE IF EXISTS `banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `banners`
--

LOCK TABLES `banners` WRITE;
/*!40000 ALTER TABLE `banners` DISABLE KEYS */;
/*!40000 ALTER TABLE `banners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_otps`
--

DROP TABLE IF EXISTS `customer_otps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_otps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` varchar(30) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `action_type` varchar(50) NOT NULL DEFAULT 'checkout',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_otps`
--

LOCK TABLES `customer_otps` WRITE;
/*!40000 ALTER TABLE `customer_otps` DISABLE KEYS */;
INSERT INTO `customer_otps` VALUES
(1,'7698393948','566505','checkout',1,'2026-11-11 16:49:04','2026-11-11 11:14:04'),
(3,'9904200283','209785','checkout',1,'2026-11-28 11:04:47','2026-11-28 05:29:47'),
(4,'6351840657','933358','checkout',1,'2026-11-28 11:07:47','2026-11-28 05:32:47');
/*!40000 ALTER TABLE `customer_otps` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `delivery_areas`
--

DROP TABLE IF EXISTS `delivery_areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `delivery_areas`
--

LOCK TABLES `delivery_areas` WRITE;
/*!40000 ALTER TABLE `delivery_areas` DISABLE KEYS */;
INSERT INTO `delivery_areas` VALUES
(1,'Ahmedabad','380001','1-2 Days',100.00,1,'Express Free Delivery across Ahmedabad','2026-11-11 10:06:14'),
(2,'Ahmedabad','380015','1-2 Days',100.00,1,'Express Free Delivery across Ahmedabad','2026-11-11 10:06:14'),
(3,'Surat','395001','1-2 Days',0.00,1,'Express Free Delivery across Surat','2026-11-11 10:06:14'),
(4,'Surat','395007','1-2 Days',0.00,1,'Express Free Delivery across Surat','2026-11-11 10:06:14'),
(5,'Rajkot','360001','1 Day',0.00,1,'Next Day Morning Delivery','2026-11-11 10:06:14'),
(6,'Vadodara','390001','1-2 Days',0.00,1,'Express Free Delivery across Vadodara','2026-11-11 10:06:14'),
(7,'Junagadh','362001','Same Day / 1 Day',0.00,1,'Direct Farm Route Free Delivery','2026-11-11 10:06:14'),
(8,'Talala (Gir)','362150','Same Day',0.00,1,'Local Farm Pickup & Same Day Dispatch','2026-11-11 10:06:14'),
(9,'Mumbai','400001','2-3 Days',100.00,1,'Insulated Safety Crate via Express Courier','2026-11-11 10:06:14'),
(10,'Pune','411001','2-3 Days',120.00,1,'Insulated Safety Crate via Express Courier','2026-11-11 10:06:14'),
(11,'Delhi / NCR','110001','3-4 Days',150.00,1,'Air Cargo Dispatch for Peak Freshness','2026-11-11 10:06:14'),
(12,'Bengaluru','560001','3-4 Days',180.00,1,'Air Cargo Dispatch for Peak Freshness','2026-11-11 10:06:14');
/*!40000 ALTER TABLE `delivery_areas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_history`
--

DROP TABLE IF EXISTS `login_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_history`
--

LOCK TABLES `login_history` WRITE;
/*!40000 ALTER TABLE `login_history` DISABLE KEYS */;
INSERT INTO `login_history` VALUES
(1,5,'owner','owner','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-11 16:31:45','2026-11-11 16:37:07','5m 22s','Success','Verified','India','2026-11-11 11:01:45'),
(2,7,'priyanshi@123','staff','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-11 16:37:59','2026-11-11 16:38:27','28s','Success','Verified','India','2026-11-11 11:07:59'),
(3,5,'owner','owner','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-11 16:39:02','2026-11-11 16:58:25','19m 23s','Success','Verified','India','2026-11-11 11:09:02'),
(4,1,'admin','admin','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-11 17:07:53','2026-11-11 17:08:47','54s','Success','Verified','India','2026-11-11 11:37:53'),
(5,5,'owner','owner','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-11 17:11:58','2026-11-11 19:17:18','125m 20s','Success','Verified','India','2026-11-11 11:41:58'),
(6,5,'owner','owner','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-11 19:18:01',NULL,NULL,'Success','Verified','India','2026-11-11 13:48:01'),
(7,5,'owner','owner','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-28 09:58:18','2026-11-28 10:49:13','50m 55s','Success','Verified','India','2026-11-28 04:28:18'),
(8,5,'owner','owner','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-28 10:49:44','2026-11-28 11:42:54','53m 10s','Success','Verified','India','2026-11-28 05:19:44'),
(9,5,'owner','owner','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-28 11:43:19','2026-11-28 13:13:51','90m 32s','Success','Verified','India','2026-11-28 06:13:19'),
(10,5,'owner','owner','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-11-28 13:14:32',NULL,NULL,'Success','Verified','India','2026-11-28 07:44:32'),
(11,5,'owner','owner','::1','Google Chrome','Windows 10/11','Desktop PC / Laptop','2026-12-01 19:08:18',NULL,NULL,'Success','Verified','India','2026-12-01 13:38:18');
/*!40000 ALTER TABLE `login_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_users`
--

DROP TABLE IF EXISTS `login_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_users`
--

LOCK TABLES `login_users` WRITE;
/*!40000 ALTER TABLE `login_users` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_tracking_logs`
--

DROP TABLE IF EXISTS `order_tracking_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_tracking_logs`
--

LOCK TABLES `order_tracking_logs` WRITE;
/*!40000 ALTER TABLE `order_tracking_logs` DISABLE KEYS */;
INSERT INTO `order_tracking_logs` VALUES
(1,1,'RKM-2026-7657','Order Placed','Raj Krupa Web Portal','Order placed by jenil sojitra (+91-9904200283) for Ahemdabad. Invoice No: RK-2026-000001.','2026-11-28 05:30:00'),
(2,1,'RKM-2026-7657','Payment Verified','Jashapur (Gir) Hub','Status milestone updated by owner','2026-11-28 05:30:17'),
(3,2,'RKM-2026-8950','Order Placed','Raj Krupa Web Portal','Order placed by Abhay panasala (+91-6351840657) for Ahemdabad. Invoice No: RK-2026-000002.','2026-11-28 05:32:53'),
(4,1,'RKM-2026-7657','Confirmed','Jashapur (Gir) Hub','Status milestone updated by owner','2026-11-28 05:34:49'),
(5,1,'RKM-2026-7657','Delivered','Jashapur (Gir) Hub','Status milestone updated by owner','2026-11-28 05:34:59'),
(6,2,'RKM-2026-8950','Payment Verified','Jashapur (Gir) Hub','Status milestone updated by owner','2026-11-28 05:35:05');
/*!40000 ALTER TABLE `order_tracking_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES
(1,'RKM-2026-7657','RK-2026-000001','jenil sojitra','9904200283','jenilsojitra90@gmail.com','yogeshwar apartment, c p nagar road, 380068','Ahemdabad','380001','[{\"id\":3,\"name\":\"Royal Jumbo Box (20 KG Feast)\",\"name_en\":\"Royal Jumbo Box (20 KG Feast)\",\"name_gu\":\"રોયલ જમ્બો બોક્સ (૨૦ કિલો મહા પેક)\",\"price\":2899,\"weight\":\"20 KG (2x10kg)\",\"image\":\"https:\\/\\/average-aqua-ovdviakfgo.edgeone.app\\/mango%201%20one.png\",\"quantity\":3}]',8697.00,0.00,0.00,'COD','Pending','Delivered','',0,NULL,NULL,'2026-11-28 05:30:00'),
(2,'RKM-2026-8950','RK-2026-000002','Abhay panasala','6351840657','abhaypansala@gmail.com','yogeshwar apartment, c p nagar road, 380068','Ahemdabad','380001','[{\"id\":1,\"name\":\"Raj Krupa Special Kesar (10 KG Box)\",\"name_en\":\"Raj Krupa Special Kesar (10 KG Box)\",\"name_gu\":\"રાજ કૃપા સ્પેશિયલ કેસર (૧૦ કિલો બોક્સ)\",\"price\":1499,\"weight\":\"10 KG Box\",\"image\":\"https:\\/\\/average-aqua-ovdviakfgo.edgeone.app\\/mango%201%20one.png\",\"quantity\":1}]',1499.00,0.00,0.00,'COD','Pending','Payment Verified','',0,NULL,NULL,'2026-11-28 05:32:53');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_otps`
--

DROP TABLE IF EXISTS `password_reset_otps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_otps`
--

LOCK TABLES `password_reset_otps` WRITE;
/*!40000 ALTER TABLE `password_reset_otps` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_otps` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES
(1,1,'RKM-2026-7657','COD','',8697.00,'Pending',NULL,NULL,NULL,'2026-11-28 05:30:00'),
(2,2,'RKM-2026-8950','COD','',1499.00,'Pending',NULL,NULL,NULL,'2026-11-28 05:32:53');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
  `image_url` varchar(255) NOT NULL,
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES
(1,'રાજ કૃપા સ્પેશિયલ કેસર (૧૦ કિલો બોક્સ)','Raj Krupa Special Kesar (10 KG Box)','mango','10 KG Box',1499.00,1799.00,247,3,1,'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png','બેસ્ટ સેલર (Best Seller)','Best Seller','જશાપુર (ગીર) ની અસલ દેશી ઘાસમાં પકવેલી પ્રીમિયમ A-ગ્રેડ કેસર કેરી.','Original Gir Talala Kesar naturally ripened in traditional hay.',0,NULL,NULL,'2026-11-06 09:55:04'),
(2,'ગીર કેસર કેરી ફેમિલી પેક (૫ કિલો બોક્સ)','Gir Kesar Family Pack (5 KG Box)','mango','5 KG Box',799.00,950.00,180,0,1,'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png','ફેમિલી ચોઈસ','Family Choice','નાના પરિવાર માટે અનુકૂળ ૫ કિલોનું ફ્રેશ બોક્સ.','Perfect 5kg box for smaller families.',0,NULL,NULL,'2026-11-06 09:55:04'),
(3,'રોયલ જમ્બો બોક્સ (૨૦ કિલો મહા પેક)','Royal Jumbo Box (20 KG Feast)','mango','20 KG (2x10kg)',2899.00,3400.00,76,4,1,'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png','વધુ બચત (Big Saver)','Big Saver','સગાં-સંબંધીઓ અને મિત્રોને ભેટ આપવા માટે ૨૦ કિલોનું બલ્ક પેક.','Bulk pack ideal for gifting to family and friends.',0,NULL,NULL,'2026-11-06 09:55:04'),
(4,'૧૦૦% શુદ્ધ કેસર કેરીનો રસ (૧ લિટર)','100% Pure Kesar Mango Pulp (1 Liter)','juice','1 Liter Bottle',299.00,350.00,120,0,1,'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png','નો પ્રિઝર્વેટિવ','No Preservatives','પાણી કે કલર વગરનો શુદ્ધ કેસર કેરીનો થીક રસ.','100% pure thick natural pulp without water or additives.',0,NULL,NULL,'2026-11-06 09:55:04'),
(5,'શુદ્ધ રસ ફેમિલી પેક (૨ લિટર)','Pure Mango Pulp Family Pack (2 Liters)','juice','2 Liters (2x1L)',549.00,650.00,87,3,1,'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png','સ્પેશિયલ ડિસ્કાઉન્ટ','Special Discount','૨ લિટર શુદ્ધ રસ પર વિશેષ રાહત દર.','2 Liters of fresh Kesar pulp with extra savings.',0,NULL,NULL,'2026-11-06 09:55:04'),
(6,'ગીર મહા કોમ્બો (૧૦ કિગ્રા કેરી + ૧ લીટર રસ)','Gir Grand Combo (10 KG Mango + 1L Juice)','mango','Combo Pack',1699.00,2099.00,100,0,1,'https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png','સુપર કોમ્બો (Super Deal)','Super Deal','૧૦ કિલો પ્રીમિયમ કેસર કેરી સાથે ૧ લિટર અસલ રસ મફત જેવા ભાવે.','Complete combo pack with 10kg mangoes and 1L pure juice.',0,NULL,NULL,'2026-11-06 09:55:04');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_logs`
--

DROP TABLE IF EXISTS `security_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_logs`
--

LOCK TABLES `security_logs` WRITE;
/*!40000 ALTER TABLE `security_logs` DISABLE KEYS */;
INSERT INTO `security_logs` VALUES
(1,'Unauthorized Access Attempt','Low','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','priyanshi@123','Staff attempted to access Admin module','2026-11-11 11:08:05'),
(2,'Unauthorized Access Attempt','Low','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','priyanshi@123','Staff attempted to access Admin module','2026-11-11 11:08:20'),
(3,'Orders Table Reset','Critical','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','owner','Orders table truncated by Owner','2026-11-28 05:23:59'),
(4,'Failed Reset Attempt','Critical','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','owner','Failed master password for maintenance action: reset_users','2026-11-28 05:28:15');
/*!40000 ALTER TABLE `security_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=22184 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES
(1,'site_name','રાજ કૃપા મેંગો ફાર્મ (Raj Krupa Mango Farm)','2026-11-06 09:55:05'),
(2,'phone','9904200283','2026-11-11 09:13:01'),
(3,'whatsapp','9316803661','2026-11-06 09:55:05'),
(4,'email','rajkrupamangofarm@gmail.com','2026-11-06 09:55:05'),
(5,'address','રાજ કૃપા મેંગો ફાર્મ, મુ. જશાપુર (ગીર), તા. તલાલા, જિલ્લો: ગીર સોમનાથ, ગુજરાત - ૩૬૨૧૫૦','2026-11-06 09:55:05'),
(6,'google_map','https://maps.google.com/?q=Talala+Gir+Gujarat','2026-11-06 09:55:05'),
(7,'facebook','https://facebook.com','2026-11-06 09:55:05'),
(8,'instagram','https://instagram.com','2026-11-06 09:55:05'),
(9,'youtube','https://youtube.com','2026-11-06 09:55:05'),
(10,'logo_url','https://forthcoming-rose-fnc9xrggcp.edgeone.app/Raj%20Krupa%20Mango%20Farm%20logo.png','2026-11-06 09:55:05'),
(11,'banner_homepage','https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png','2026-11-06 09:55:05'),
(12,'banner_offer','https://average-aqua-ovdviakfgo.edgeone.app/mango%201%20one.png','2026-11-06 09:55:05'),
(13,'banner_festival','','2026-11-06 09:55:05'),
(7685,'upi_id','9316803661@upi','2026-11-11 10:06:14');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'raj_krupa_mango_farm'
--

--
-- Dumping routines for database 'raj_krupa_mango_farm'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-08 19:27:51
