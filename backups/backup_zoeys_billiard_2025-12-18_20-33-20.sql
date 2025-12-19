-- MySQL/MariaDB Database Backup
-- Database: zoeys_billiard
-- Date: 2025-12-18 20:33:20

SET FOREIGN_KEY_CHECKS=0;


-- Table: audit_logs
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for table: audit_logs
INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES (22, 1, 'PRICE_UPDATE', 'Updated table ID 14 (Reg: 1500.00, KTV: )', '::1', '2025-12-18 18:27:52');
INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES (23, 1, 'PRICE_UPDATE', 'Updated table ID 14 (Reg: 150, KTV: )', '::1', '2025-12-18 18:28:09');
INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES (24, 1, 'DB_BACKUP_DELETE', 'Deleted backup: backup_zoeys_billiard_2025-12-18_20-08-00.sql', '::1', '2025-12-18 20:21:03');
INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES (25, 1, 'DB_BACKUP_CREATE', 'Created backup: backup_zoeys_billiard_2025-12-18_20-21-05.sql (0.01 MB)', '::1', '2025-12-18 20:21:05');
INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES (26, 1, 'DB_BACKUP_DELETE', 'Deleted backup: backup_zoeys_billiard_2025-12-18_20-21-05.sql', '::1', '2025-12-18 20:21:14');
INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES (27, 1, 'DB_BACKUP_RESTORE', 'Restored database from: backup_zoeys_billiard_2025-12-18_20-33-08.sql', '::1', '2025-12-18 20:33:15');


-- Table: backup_history
DROP TABLE IF EXISTS `backup_history`;
CREATE TABLE `backup_history` (
  `backup_id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `file_size` bigint(20) NOT NULL,
  `backup_type` enum('manual','scheduled') DEFAULT 'manual',
  `status` enum('success','failed') DEFAULT 'success',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`backup_id`),
  KEY `idx_created_by` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table: reservation_transactions
DROP TABLE IF EXISTS `reservation_transactions`;
CREATE TABLE `reservation_transactions` (
  `transaction_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reservation_id` int(10) unsigned NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cashier_name_snapshot` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`transaction_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: reservations
DROP TABLE IF EXISTS `reservations`;
CREATE TABLE `reservations` (
  `reservation_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` int(10) unsigned NOT NULL,
  `table_name_snapshot` varchar(100) DEFAULT NULL,
  `reservation_date` date NOT NULL,
  `time_in` time NOT NULL,
  `time_out` time NOT NULL,
  `duration_minutes` int(10) unsigned NOT NULL,
  `total_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ktv_enabled` tinyint(1) DEFAULT 0,
  `downpayment` decimal(10,2) DEFAULT 0.00,
  `player_1` varchar(100) NOT NULL,
  `player_2` varchar(100) DEFAULT NULL,
  `player_3` varchar(100) DEFAULT NULL,
  `player_4` varchar(100) DEFAULT NULL,
  `status` enum('active','billed','void') DEFAULT 'active',
  `voided_by` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`reservation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: system_settings
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for table: system_settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('maintenance_mode', '0', '2025-12-18 12:40:29');
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('receipt_footer', 'Thank you for coming!', '2025-12-17 01:42:33');
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('receipt_header', 'Welcome to Zoeys!', '2025-12-17 01:42:33');
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('store_name', 'Zoeys KTV & Billiards', '2025-12-17 01:42:33');


-- Table: table_prices
DROP TABLE IF EXISTS `table_prices`;
CREATE TABLE `table_prices` (
  `price_id` int(11) NOT NULL AUTO_INCREMENT,
  `table_id` int(11) NOT NULL,
  `regular_price` decimal(10,2) NOT NULL,
  `ktv_price` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`price_id`),
  KEY `table_id` (`table_id`),
  CONSTRAINT `table_prices_ibfk_1` FOREIGN KEY (`table_id`) REFERENCES `tables` (`table_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table: table_prices
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (14, 14, '150.00', NULL);
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (15, 15, '150.00', NULL);
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (16, 16, '100.00', NULL);
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (17, 17, '100.00', NULL);
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (18, 18, '100.00', NULL);
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (19, 19, '100.00', NULL);
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (20, 20, '120.00', NULL);
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (21, 21, '120.00', NULL);
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (22, 22, '150.00', '200.00');
INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES (23, 23, '150.00', NULL);


-- Table: tables
DROP TABLE IF EXISTS `tables`;
CREATE TABLE `tables` (
  `table_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `type` enum('walkin','reservation') NOT NULL,
  `supports_ktv` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`table_id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table: tables
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (14, 'Table 1', 'walkin', 0, 1, '2025-12-18 18:21:02');
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (15, 'Table 2', 'walkin', 0, 1, '2025-12-18 18:21:18');
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (16, 'Table 3', 'walkin', 0, 1, '2025-12-18 18:22:29');
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (17, 'Table 4', 'walkin', 0, 1, '2025-12-18 18:23:01');
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (18, 'Table 5', 'walkin', 0, 1, '2025-12-18 18:23:10');
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (19, 'Table 6', 'walkin', 0, 1, '2025-12-18 18:23:22');
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (20, 'Table 7', 'walkin', 0, 1, '2025-12-18 18:23:41');
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (21, 'Table 8', 'walkin', 0, 1, '2025-12-18 18:23:52');
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (22, 'VIP Room', 'reservation', 1, 1, '2025-12-18 18:24:14');
INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES (23, 'KTV Room', 'reservation', 0, 1, '2025-12-18 18:24:32');


-- Table: users
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `role` enum('admin','staff','super_admin') NOT NULL DEFAULT 'staff',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table: users
INSERT INTO `users` (`user_id`, `username`, `password_hash`, `first_name`, `last_name`, `role`, `is_active`, `created_at`, `updated_at`) VALUES (1, 'admin', '$2y$10$lLufLeb/kEGneRlaI.Bb9.iqqR5nn8HGYBYK.ceDBahtyd02xuZ4i', 'System', 'Administrator', 'super_admin', 1, '2025-12-15 01:50:59', '2025-12-17 01:42:33');


-- Table: walkin_sessions
DROP TABLE IF EXISTS `walkin_sessions`;
CREATE TABLE `walkin_sessions` (
  `session_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` int(10) unsigned NOT NULL,
  `table_name_snapshot` varchar(100) DEFAULT NULL,
  `player_1` varchar(100) NOT NULL,
  `player_2` varchar(100) DEFAULT NULL,
  `player_3` varchar(100) DEFAULT NULL,
  `player_4` varchar(100) DEFAULT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `duration_minutes` int(10) unsigned NOT NULL,
  `rate_per_hour` decimal(10,2) NOT NULL,
  `total_cost` decimal(10,2) NOT NULL,
  `status` enum('active','billed','void') DEFAULT 'active',
  `voided_by` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`session_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: walkin_transactions
DROP TABLE IF EXISTS `walkin_transactions`;
CREATE TABLE `walkin_transactions` (
  `transaction_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `session_id` int(10) unsigned NOT NULL,
  `amount_due` decimal(10,2) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `billed_by` int(10) unsigned NOT NULL,
  `billed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cashier_name_snapshot` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`transaction_id`),
  UNIQUE KEY `uniq_session` (`session_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
