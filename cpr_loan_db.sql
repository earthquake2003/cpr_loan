-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 06:19 PM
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
-- Database: `cpr_loan_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `cpr_loans`
--

CREATE TABLE `cpr_loans` (
  `id` int(11) NOT NULL,
  `ref_code` varchar(8) NOT NULL,
  `loan_date` date NOT NULL,
  `borrower_name` varchar(150) NOT NULL,
  `borrower_phone` varchar(30) NOT NULL,
  `department` varchar(150) DEFAULT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `date_from` date NOT NULL,
  `date_to` date NOT NULL,
  `total_days` int(11) DEFAULT NULL,
  `cpr_qty` int(11) NOT NULL DEFAULT 1,
  `returned_cpr_qty` int(11) NOT NULL DEFAULT 0,
  `due_date` date DEFAULT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 0,
  `lender_name` varchar(150) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `reject_reason` varchar(255) DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `returner_name` varchar(150) DEFAULT NULL,
  `receiver_name` varchar(150) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cpr_loans`
--

INSERT INTO `cpr_loans` (`id`, `ref_code`, `loan_date`, `borrower_name`, `borrower_phone`, `department`, `purpose`, `date_from`, `date_to`, `total_days`, `cpr_qty`, `returned_cpr_qty`, `due_date`, `status`, `lender_name`, `approved_at`, `reject_reason`, `return_date`, `returner_name`, `receiver_name`, `created_at`) VALUES
(4, 'UNJZ3N', '2026-11-17', 'นายปรีชา ใจอารัก', '0846593562', 'ทหารบก', 'ฝึกการ cpr เบื้องต้น', '2026-11-17', '2026-11-19', 3, 4, 2, '2026-11-19', 1, 'admin', '2026-11-17 08:42:50', NULL, '2026-12-03', 'นายปรีชา ใจอารัก', 'admin', '2026-11-17 01:42:29'),
(5, 'KBL7DG', '2026-11-17', 'พลตรีชัยนรงค์ คำรงภักดี', '0846593562', 'สำนักงานวิชาการ', 'ฝึกการ cpr เบื้องต้น', '2026-11-17', '2026-11-17', 1, 2, 2, '2026-11-17', 2, 'admin', '2026-11-17 15:00:00', NULL, '2026-12-03', 'พลตรีชัยนรงค์ คำรงภักดี', 'admin', '2026-11-17 08:00:00'),
(7, 'C9PA4U', '2026-12-03', 'นายชนพัฒน์ บุญเอือ', '0822036365', 'ห้องฉุกเฉิน', 'ฝึกอบรม', '2026-12-03', '2026-12-05', 3, 2, 0, '2026-12-05', 1, 'admin', '2026-12-03 23:48:09', NULL, NULL, NULL, NULL, '2026-12-03 16:48:09'),
(8, 'ACAGNL', '2026-12-03', 'นายชนพัฒน์ บุญเอือ', '0822036365', 'ห้องฉุกเฉิน', 'ฝึกอบรม', '2026-12-03', '2026-12-05', 3, 1, 0, '2026-12-05', 1, 'admin', '2026-12-03 23:49:39', NULL, NULL, NULL, NULL, '2026-12-03 16:49:39'),
(9, '6B9CC6', '2026-12-03', 'นายชนพัฒน์ บุญเอือ', '0822036365', 'ห้องฉุกเฉิน', 'ฝึกอบรม', '2026-12-03', '2026-12-07', 5, 4, 0, '2026-12-07', 1, 'admin', '2026-12-03 23:53:15', NULL, NULL, NULL, NULL, '2026-12-03 16:53:15'),
(10, 'E9KYXB', '2026-12-04', 'นายชนพัฒน์ บุญเอือ', '0822036365', 'ห้องฉุกเฉิน', 'ฝึกอบรม', '2026-12-04', '2026-12-08', 5, 2, 0, '2026-12-08', 1, 'admin', '2026-12-04 00:18:32', NULL, NULL, NULL, NULL, '2026-12-03 17:18:32');

-- --------------------------------------------------------

--
-- Table structure for table `cpr_loan_items`
--

CREATE TABLE `cpr_loan_items` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `item_name` varchar(200) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `returned_qty` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cpr_loan_items`
--

INSERT INTO `cpr_loan_items` (`id`, `loan_id`, `item_name`, `qty`, `returned_qty`) VALUES
(2, 7, 'AED', 1, 0),
(3, 7, 'Choking', 1, 0),
(4, 8, 'AED', 1, 0),
(5, 8, 'Choking', 1, 0),
(6, 10, 'AED', 1, 0),
(7, 10, 'Choking', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `cpr_loan_manikins`
--

CREATE TABLE `cpr_loan_manikins` (
  `loan_id` int(11) NOT NULL,
  `manikin_id` int(11) NOT NULL,
  `manikin_name` varchar(100) NOT NULL,
  `is_returned` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cpr_loan_manikins`
--

INSERT INTO `cpr_loan_manikins` (`loan_id`, `manikin_id`, `manikin_name`, `is_returned`) VALUES
(4, 1, 'Tommy 1', 0),
(4, 2, 'Tommy 2', 0),
(4, 3, 'Tommy 3', 1),
(4, 4, 'Tommy 4', 1),
(5, 7, 'Jacob', 1),
(5, 11, 'Kimberly', 1),
(7, 3, 'Tommy 3', 0),
(7, 4, 'Tommy 4', 0),
(8, 46, 'หุ่นเด็ก', 0),
(9, 6, 'Davin', 0),
(9, 8, 'Edward', 0),
(9, 10, 'Angelina', 0),
(9, 13, 'Alexandra', 0),
(10, 7, 'Jacob', 0),
(10, 12, 'Jasmine', 0);

-- --------------------------------------------------------

--
-- Table structure for table `cpr_manikins`
--

CREATE TABLE `cpr_manikins` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `category` enum('standard','special') NOT NULL DEFAULT 'standard',
  `color` char(7) NOT NULL DEFAULT '#2563eb',
  `is_repair` tinyint(4) NOT NULL DEFAULT 0,
  `is_active` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cpr_manikins`
--

INSERT INTO `cpr_manikins` (`id`, `name`, `details`, `category`, `color`, `is_repair`, `is_active`, `created_at`) VALUES
(1, 'Tommy 1', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(2, 'Tommy 2', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(3, 'Tommy 3', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(4, 'Tommy 4', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(5, 'Taylor', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(6, 'Davin', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(7, 'Jacob', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(8, 'Edward', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(9, 'Madison', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(10, 'Angelina', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(11, 'Kimberly', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(12, 'Jasmine', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(13, 'Alexandra', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(14, 'Sarah', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(15, 'Morgan', NULL, 'standard', '#2563EB', 0, 1, '2026-11-17 01:17:45'),
(46, 'หุ่นเด็ก', NULL, 'special', '#EB2424', 0, 1, '2026-12-03 11:29:15');

-- --------------------------------------------------------

--
-- Table structure for table `cpr_return_items`
--

CREATE TABLE `cpr_return_items` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `item_name` varchar(200) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  `item_cond` tinyint(4) NOT NULL DEFAULT 1,
  `detail` varchar(255) DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `is_confirmed` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cpr_return_items`
--

INSERT INTO `cpr_return_items` (`id`, `loan_id`, `item_name`, `qty`, `item_cond`, `detail`, `return_date`, `is_confirmed`) VALUES
(10, 4, 'หุ่น CPR - Tommy 3', 1, 1, '', '2026-12-03', 1),
(11, 4, 'หุ่น CPR - Tommy 4', 1, 1, '', '2026-12-03', 1),
(12, 5, 'หุ่น CPR - Jacob', 1, 1, '', '2026-12-03', 1),
(13, 5, 'หุ่น CPR - Kimberly', 1, 1, '', '2026-12-03', 1);

-- --------------------------------------------------------

--
-- Table structure for table `cpr_settings`
--

CREATE TABLE `cpr_settings` (
  `skey` varchar(50) NOT NULL,
  `svalue` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cpr_settings`
--

INSERT INTO `cpr_settings` (`skey`, `svalue`) VALUES
('total_cpr', '5');

-- --------------------------------------------------------

--
-- Table structure for table `cpr_users`
--

CREATE TABLE `cpr_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cpr_users`
--

INSERT INTO `cpr_users` (`id`, `username`, `password_hash`, `full_name`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$12$zy9CHPxk/w9e5eL93x5ct.Lx7UGpW87vthBQCYvsRNuFg7msr6UP.', 'admin', 'admin', '2026-11-13 02:43:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cpr_loans`
--
ALTER TABLE `cpr_loans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ref_code` (`ref_code`),
  ADD KEY `status` (`status`),
  ADD KEY `date_from` (`date_from`,`date_to`);

--
-- Indexes for table `cpr_loan_items`
--
ALTER TABLE `cpr_loan_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loan_id` (`loan_id`);

--
-- Indexes for table `cpr_loan_manikins`
--
ALTER TABLE `cpr_loan_manikins`
  ADD PRIMARY KEY (`loan_id`,`manikin_id`),
  ADD KEY `manikin_id` (`manikin_id`);

--
-- Indexes for table `cpr_manikins`
--
ALTER TABLE `cpr_manikins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `cpr_return_items`
--
ALTER TABLE `cpr_return_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loan_id` (`loan_id`);

--
-- Indexes for table `cpr_settings`
--
ALTER TABLE `cpr_settings`
  ADD PRIMARY KEY (`skey`);

--
-- Indexes for table `cpr_users`
--
ALTER TABLE `cpr_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cpr_loans`
--
ALTER TABLE `cpr_loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `cpr_loan_items`
--
ALTER TABLE `cpr_loan_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `cpr_manikins`
--
ALTER TABLE `cpr_manikins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- AUTO_INCREMENT for table `cpr_return_items`
--
ALTER TABLE `cpr_return_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `cpr_users`
--
ALTER TABLE `cpr_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cpr_loan_items`
--
ALTER TABLE `cpr_loan_items`
  ADD CONSTRAINT `cpr_loan_items_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `cpr_loans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cpr_loan_manikins`
--
ALTER TABLE `cpr_loan_manikins`
  ADD CONSTRAINT `cpr_loan_manikins_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `cpr_loans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cpr_loan_manikins_ibfk_2` FOREIGN KEY (`manikin_id`) REFERENCES `cpr_manikins` (`id`);

--
-- Constraints for table `cpr_return_items`
--
ALTER TABLE `cpr_return_items`
  ADD CONSTRAINT `cpr_return_items_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `cpr_loans` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
