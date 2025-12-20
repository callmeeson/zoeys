-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 20, 2025 at 03:15 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `zoeys_billiard`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(22, 1, 'PRICE_UPDATE', 'Updated table ID 14 (Reg: 1500.00, KTV: )', '::1', '2025-12-18 10:27:52'),
(23, 1, 'PRICE_UPDATE', 'Updated table ID 14 (Reg: 150, KTV: )', '::1', '2025-12-18 10:28:09'),
(24, 1, 'DB_BACKUP_DELETE', 'Deleted backup: backup_zoeys_billiard_2025-12-18_20-08-00.sql', '::1', '2025-12-18 12:21:03'),
(25, 1, 'DB_BACKUP_CREATE', 'Created backup: backup_zoeys_billiard_2025-12-18_20-21-05.sql (0.01 MB)', '::1', '2025-12-18 12:21:05'),
(26, 1, 'DB_BACKUP_DELETE', 'Deleted backup: backup_zoeys_billiard_2025-12-18_20-21-05.sql', '::1', '2025-12-18 12:21:14'),
(27, 1, 'DB_BACKUP_RESTORE', 'Restored database from: backup_zoeys_billiard_2025-12-18_20-33-08.sql', '::1', '2025-12-18 12:33:15'),
(28, 1, 'DB_BACKUP_RESTORE', 'Restored database from: backup_zoeys_billiard_2025-12-18_20-33-20.sql', '::1', '2025-12-18 12:36:58'),
(29, 1, 'USER_CREATE', 'Created user \'cashier1\' (staff)', '::1', '2025-12-18 12:46:56'),
(30, 1, 'SETTINGS_UPDATE', 'Maintenance Mode set to ON', '10.183.123.196', '2025-12-18 15:53:33'),
(31, 1, 'SETTINGS_UPDATE', 'Maintenance Mode set to OFF', '10.183.123.196', '2025-12-18 15:53:44'),
(32, 12, 'RESERVATION_VOID', 'Voided reservation R-27', '::1', '2025-12-18 15:57:04'),
(33, 12, 'SESSION_VOID', 'Voided walk-in session W-22', '127.0.0.1', '2025-12-18 17:05:31'),
(34, 12, 'RESERVATION_VOID', 'Voided reservation R-34', '::1', '2025-12-19 06:37:26'),
(35, 12, 'SESSION_VOID', 'Voided walk-in session W-24', '::1', '2025-12-19 06:38:58');

-- --------------------------------------------------------

--
-- Table structure for table `backup_history`
--

CREATE TABLE `backup_history` (
  `backup_id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `file_size` bigint(20) NOT NULL,
  `backup_type` enum('manual','scheduled') DEFAULT 'manual',
  `status` enum('success','failed') DEFAULT 'success',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `reservation_id` int(10) UNSIGNED NOT NULL,
  `table_id` int(10) UNSIGNED NOT NULL,
  `table_name_snapshot` varchar(100) DEFAULT NULL,
  `reservation_date` date NOT NULL,
  `time_in` time NOT NULL,
  `time_out` time NOT NULL,
  `duration_minutes` int(10) UNSIGNED NOT NULL,
  `total_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ktv_enabled` tinyint(1) DEFAULT 0,
  `downpayment` decimal(10,2) DEFAULT 0.00,
  `player_1` varchar(100) NOT NULL,
  `player_2` varchar(100) DEFAULT NULL,
  `player_3` varchar(100) DEFAULT NULL,
  `player_4` varchar(100) DEFAULT NULL,
  `status` enum('active','billed','void') DEFAULT 'active',
  `voided_by` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`reservation_id`, `table_id`, `table_name_snapshot`, `reservation_date`, `time_in`, `time_out`, `duration_minutes`, `total_cost`, `ktv_enabled`, `downpayment`, `player_1`, `player_2`, `player_3`, `player_4`, `status`, `voided_by`, `created_by`, `created_at`) VALUES
(27, 22, 'VIP Room', '2025-12-18', '23:54:00', '01:54:00', 120, 400.00, 1, 0.00, 'eson', '', '', '', 'void', 12, 12, '2025-12-18 15:54:32'),
(28, 22, 'VIP Room', '2025-12-18', '23:57:00', '00:57:00', 60, 150.00, 0, 150.00, 'ada', '', '', '', 'billed', NULL, 12, '2025-12-18 15:57:34'),
(29, 23, 'KTV Room', '2025-12-18', '23:58:00', '00:58:00', 60, 150.00, 0, 0.00, 'sdad', '', '', '', 'billed', NULL, 12, '2025-12-18 15:58:45'),
(30, 23, 'KTV Room', '2025-12-25', '00:01:00', '03:01:00', 180, 450.00, 0, 0.00, 'asdsa', '', '', '', 'active', NULL, 12, '2025-12-18 16:01:39'),
(31, 22, 'VIP Room', '2025-12-19', '00:44:00', '01:44:00', 60, 150.00, 0, 0.00, 'xs', '', '', '', 'billed', NULL, 12, '2025-12-18 16:44:22'),
(32, 22, 'VIP Room', '2025-12-19', '14:35:00', '15:35:00', 60, 150.00, 0, 150.00, 'dsas', '', '', '', 'billed', NULL, 12, '2025-12-19 06:35:35'),
(33, 22, 'VIP Room', '2025-12-19', '14:35:00', '17:35:00', 180, 600.00, 1, 0.00, 'dasd', '', '', '', 'billed', NULL, 12, '2025-12-19 06:36:01'),
(34, 23, 'KTV Room', '2025-12-19', '14:37:00', '16:07:00', 90, 225.00, 0, 0.00, 'asda', '', '', '', 'void', 12, 12, '2025-12-19 06:37:17'),
(35, 23, 'KTV Room', '2025-12-19', '23:39:00', '03:39:00', 240, 600.00, 0, 0.00, 'dasda', '', '', '', 'billed', NULL, 12, '2025-12-19 15:39:46');

-- --------------------------------------------------------

--
-- Table structure for table `reservation_transactions`
--

CREATE TABLE `reservation_transactions` (
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `reservation_id` int(10) UNSIGNED NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cashier_name_snapshot` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_transactions`
--

INSERT INTO `reservation_transactions` (`transaction_id`, `reservation_id`, `amount_paid`, `created_by`, `created_at`, `cashier_name_snapshot`) VALUES
(9, 29, 150.00, 12, '2025-12-18 15:59:00', 'cashier1 Santos'),
(10, 28, 0.00, 12, '2025-12-18 16:02:55', 'cashier1 Santos'),
(11, 31, 150.00, 12, '2025-12-19 06:35:08', 'cashier1 Santos'),
(12, 32, 0.00, 12, '2025-12-19 06:35:41', 'cashier1 Santos'),
(13, 33, 600.00, 12, '2025-12-19 06:36:33', 'cashier1 Santos'),
(14, 35, 600.00, 12, '2025-12-19 15:40:03', 'cashier1 Santos');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('maintenance_mode', '0', '2025-12-18 15:53:44'),
('receipt_footer', 'Thank you for coming!', '2025-12-16 17:42:33'),
('receipt_header', 'Welcome to Zoeys!', '2025-12-16 17:42:33'),
('store_name', 'Zoeys KTV & Billiards', '2025-12-16 17:42:33');

-- --------------------------------------------------------

--
-- Table structure for table `tables`
--

CREATE TABLE `tables` (
  `table_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `type` enum('walkin','reservation') NOT NULL,
  `supports_ktv` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tables`
--

INSERT INTO `tables` (`table_id`, `name`, `type`, `supports_ktv`, `is_active`, `created_at`) VALUES
(14, 'Table 1', 'walkin', 0, 1, '2025-12-18 10:21:02'),
(15, 'Table 2', 'walkin', 0, 1, '2025-12-18 10:21:18'),
(16, 'Table 3', 'walkin', 0, 1, '2025-12-18 10:22:29'),
(17, 'Table 4', 'walkin', 0, 1, '2025-12-18 10:23:01'),
(18, 'Table 5', 'walkin', 0, 1, '2025-12-18 10:23:10'),
(19, 'Table 6', 'walkin', 0, 1, '2025-12-18 10:23:22'),
(20, 'Table 7', 'walkin', 0, 1, '2025-12-18 10:23:41'),
(21, 'Table 8', 'walkin', 0, 1, '2025-12-18 10:23:52'),
(22, 'VIP Room', 'reservation', 1, 1, '2025-12-18 10:24:14'),
(23, 'KTV Room', 'reservation', 0, 1, '2025-12-18 10:24:32');

-- --------------------------------------------------------

--
-- Table structure for table `table_prices`
--

CREATE TABLE `table_prices` (
  `price_id` int(11) NOT NULL,
  `table_id` int(11) NOT NULL,
  `regular_price` decimal(10,2) NOT NULL,
  `ktv_price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `table_prices`
--

INSERT INTO `table_prices` (`price_id`, `table_id`, `regular_price`, `ktv_price`) VALUES
(14, 14, 150.00, NULL),
(15, 15, 150.00, NULL),
(16, 16, 100.00, NULL),
(17, 17, 100.00, NULL),
(18, 18, 100.00, NULL),
(19, 19, 100.00, NULL),
(20, 20, 120.00, NULL),
(21, 21, 120.00, NULL),
(22, 22, 150.00, 200.00),
(23, 23, 150.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `role` enum('admin','staff','super_admin') NOT NULL DEFAULT 'staff',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `first_name`, `last_name`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$lLufLeb/kEGneRlaI.Bb9.iqqR5nn8HGYBYK.ceDBahtyd02xuZ4i', 'System', 'Administrator', 'super_admin', 1, '2025-12-14 17:50:59', '2025-12-16 17:42:33'),
(12, 'cashier1', '$2y$10$xLudAyXupVXSS6dzAFCM8eQGabRUEW9fPmL3jAZqWdxBmP1WrYeU.', 'cashier1', 'Santos', 'staff', 1, '2025-12-18 12:46:56', '2025-12-18 12:46:56');

-- --------------------------------------------------------

--
-- Table structure for table `walkin_sessions`
--

CREATE TABLE `walkin_sessions` (
  `session_id` int(10) UNSIGNED NOT NULL,
  `table_id` int(10) UNSIGNED NOT NULL,
  `table_name_snapshot` varchar(100) DEFAULT NULL,
  `player_1` varchar(100) NOT NULL,
  `player_2` varchar(100) DEFAULT NULL,
  `player_3` varchar(100) DEFAULT NULL,
  `player_4` varchar(100) DEFAULT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `duration_minutes` int(10) UNSIGNED NOT NULL,
  `rate_per_hour` decimal(10,2) NOT NULL,
  `total_cost` decimal(10,2) NOT NULL,
  `status` enum('active','billed','void') DEFAULT 'active',
  `voided_by` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `walkin_sessions`
--

INSERT INTO `walkin_sessions` (`session_id`, `table_id`, `table_name_snapshot`, `player_1`, `player_2`, `player_3`, `player_4`, `start_time`, `end_time`, `duration_minutes`, `rate_per_hour`, `total_cost`, `status`, `voided_by`, `created_by`, `created_at`) VALUES
(22, 14, 'Table 1', 'DSADSA', NULL, NULL, NULL, '2025-12-19 01:05:10', '2025-12-19 03:05:10', 120, 150.00, 300.00, 'void', 12, 12, '2025-12-18 17:05:10'),
(23, 14, 'Table 1', 'da', NULL, NULL, NULL, '2025-12-19 14:37:53', '2025-12-19 16:37:53', 120, 150.00, 300.00, 'billed', NULL, 12, '2025-12-19 06:37:53'),
(24, 16, 'Table 3', 'dassad', NULL, NULL, NULL, '2025-12-19 14:38:32', '2025-12-19 15:08:32', 30, 100.00, 50.00, 'void', 12, 12, '2025-12-19 06:38:32');

-- --------------------------------------------------------

--
-- Table structure for table `walkin_transactions`
--

CREATE TABLE `walkin_transactions` (
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `session_id` int(10) UNSIGNED NOT NULL,
  `amount_due` decimal(10,2) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `billed_by` int(10) UNSIGNED NOT NULL,
  `billed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cashier_name_snapshot` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `walkin_transactions`
--

INSERT INTO `walkin_transactions` (`transaction_id`, `session_id`, `amount_due`, `amount_paid`, `billed_by`, `billed_at`, `cashier_name_snapshot`) VALUES
(8, 23, 300.00, 400.00, 12, '2025-12-19 06:38:10', 'cashier1 Santos');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `backup_history`
--
ALTER TABLE `backup_history`
  ADD PRIMARY KEY (`backup_id`),
  ADD KEY `idx_created_by` (`created_by`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`reservation_id`);

--
-- Indexes for table `reservation_transactions`
--
ALTER TABLE `reservation_transactions`
  ADD PRIMARY KEY (`transaction_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `tables`
--
ALTER TABLE `tables`
  ADD PRIMARY KEY (`table_id`);

--
-- Indexes for table `table_prices`
--
ALTER TABLE `table_prices`
  ADD PRIMARY KEY (`price_id`),
  ADD KEY `table_id` (`table_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `walkin_sessions`
--
ALTER TABLE `walkin_sessions`
  ADD PRIMARY KEY (`session_id`);

--
-- Indexes for table `walkin_transactions`
--
ALTER TABLE `walkin_transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD UNIQUE KEY `uniq_session` (`session_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `backup_history`
--
ALTER TABLE `backup_history`
  MODIFY `backup_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `reservation_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `reservation_transactions`
--
ALTER TABLE `reservation_transactions`
  MODIFY `transaction_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `tables`
--
ALTER TABLE `tables`
  MODIFY `table_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `table_prices`
--
ALTER TABLE `table_prices`
  MODIFY `price_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `walkin_sessions`
--
ALTER TABLE `walkin_sessions`
  MODIFY `session_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `walkin_transactions`
--
ALTER TABLE `walkin_transactions`
  MODIFY `transaction_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `table_prices`
--
ALTER TABLE `table_prices`
  ADD CONSTRAINT `table_prices_ibfk_1` FOREIGN KEY (`table_id`) REFERENCES `tables` (`table_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
