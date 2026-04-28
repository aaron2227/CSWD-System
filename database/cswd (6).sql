-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 03, 2025 at 04:16 PM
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
-- Database: `cswd`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `activity_type` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `related_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assistance`
--

CREATE TABLE `assistance` (
  `assistance_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `family_id` int(11) NOT NULL,
  `type` enum('Medical','PWD','Burial','Family') NOT NULL,
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `amount_requested` decimal(10,2) DEFAULT NULL,
  `amount_approved` decimal(10,2) DEFAULT NULL,
  `approval_date` datetime DEFAULT NULL,
  `released_date` datetime DEFAULT NULL,
  `released_by_user_id` int(11) DEFAULT NULL,
  `status` enum('Submitted','Pending','Approved','Released','Denied') NOT NULL DEFAULT 'Submitted',
  `approved_by` int(11) DEFAULT NULL COMMENT 'FK to users table (encoder or admin)',
  `remarks` text DEFAULT NULL,
  `medical_condition` varchar(255) DEFAULT NULL,
  `hospital_name` varchar(255) DEFAULT NULL,
  `estimated_cost` decimal(10,2) DEFAULT NULL,
  `barangay_indigency_path` varchar(255) DEFAULT NULL,
  `valid_id_path` varchar(255) DEFAULT NULL,
  `medical_certificate_path` varchar(255) DEFAULT NULL,
  `hospital_bill_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assistance`
--

INSERT INTO `assistance` (`assistance_id`, `member_id`, `family_id`, `type`, `request_date`, `amount_requested`, `amount_approved`, `approval_date`, `released_date`, `released_by_user_id`, `status`, `approved_by`, `remarks`, `medical_condition`, `hospital_name`, `estimated_cost`, `barangay_indigency_path`, `valid_id_path`, `medical_certificate_path`, `hospital_bill_path`) VALUES
(2, 19, 11, 'Family', '2025-11-02 11:58:36', NULL, 2500.00, '2025-11-02 20:06:42', '2025-11-02 20:31:32', 5, 'Released', 5, NULL, NULL, NULL, NULL, '../../uploads/69070e458695c5.79797420-ChatGPTImageOct25202509_44_04PM.png', '../../uploads/69070e4586bf54.02704673-ChatGPTImageOct25202509_44_04PM.png', NULL, NULL),
(3, 19, 11, 'Medical', '2025-11-02 12:14:09', NULL, 5000.00, '2025-11-02 21:24:55', NULL, NULL, 'Approved', 2, NULL, 'dfsdf', 'dsfdsf', 0.00, '../../uploads/69074b11dd5617.19667280-shopping.jpg', '../../uploads/69074b11dd8638.24251257-ClaimStub-Entino-21.pdf', '../../uploads/69074b11dde549.84916449-attendance_records1.pdf', '../../uploads/69074b11ddb866.04214907-ClaimStub-Entino-24.pdf'),
(4, 13, 9, 'Family', '2025-11-02 12:27:10', NULL, NULL, NULL, NULL, NULL, 'Submitted', 5, NULL, NULL, NULL, NULL, '../../uploads/690708c5dc0b58.43573405-ChatGPTImageOct25202509_44_04PM.png', '../../uploads/690708c5dc3ae6.31438560-ChatGPTImageOct25202509_44_04PM.png', NULL, NULL),
(5, 20, 12, 'Medical', '2025-11-02 13:41:05', NULL, 5000.00, '2023-03-10 09:00:00', '2023-03-12 09:00:00', NULL, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(6, 22, 13, 'PWD', '2025-11-02 13:41:05', NULL, 3000.00, '2023-04-15 09:00:00', '2023-04-17 09:00:00', NULL, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(7, 20, 12, 'Family', '2025-11-02 13:41:05', NULL, 2500.00, '2023-06-20 09:00:00', '2025-11-03 21:01:53', 5, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 22, 13, 'Medical', '2025-11-02 13:41:05', NULL, 5000.00, '2024-02-20 09:00:00', '2024-02-22 09:00:00', NULL, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(9, 20, 12, 'Burial', '2025-11-02 13:41:05', NULL, 10000.00, '2024-05-01 09:00:00', '2024-05-03 09:00:00', NULL, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(10, 22, 13, 'Family', '2025-11-02 13:41:05', NULL, 2500.00, '2024-07-11 09:00:00', '2025-11-03 21:01:53', 5, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(11, 20, 12, 'PWD', '2025-11-02 13:41:05', NULL, 3000.00, '2024-09-05 09:00:00', '2024-09-07 09:00:00', NULL, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(12, 20, 12, 'Medical', '2025-11-02 13:41:05', NULL, 5000.00, '2025-01-15 09:00:00', '2025-01-17 09:00:00', NULL, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(13, 22, 13, 'Medical', '2025-11-02 13:41:05', NULL, 5000.00, '2025-03-22 09:00:00', '2025-03-24 09:00:00', NULL, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(14, 20, 12, 'Family', '2025-11-02 13:41:05', NULL, 2500.00, '2025-05-18 09:00:00', '2025-11-03 21:01:53', 5, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(15, 22, 13, 'Burial', '2025-11-02 13:41:05', NULL, 10000.00, '2025-08-02 09:00:00', '2025-08-04 09:00:00', NULL, 'Released', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `barangay`
--

CREATE TABLE `barangay` (
  `barangay_id` int(11) NOT NULL,
  `barangay_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barangay`
--

INSERT INTO `barangay` (`barangay_id`, `barangay_name`) VALUES
(1, 'Aplaya'),
(2, 'Balibago'),
(3, 'Caingin');

-- --------------------------------------------------------

--
-- Table structure for table `budget_proposals`
--

CREATE TABLE `budget_proposals` (
  `id` int(11) NOT NULL,
  `proposal_id_str` varchar(20) NOT NULL,
  `fiscal_year` int(11) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `created_by_user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `budget_proposals`
--

INSERT INTO `budget_proposals` (`id`, `proposal_id_str`, `fiscal_year`, `total_amount`, `status`, `created_by_user_id`, `created_at`) VALUES
(1, 'BPR-53DA271C', 2026, 115000.00, 'Approved', 1, '2025-09-07 08:56:05'),
(2, 'BPR-455EBEC2', 2026, 101.00, '', 1, '2025-09-07 12:21:16'),
(3, 'BPR-13E346C6', 2026, 8.00, 'Rejected', 1, '2025-09-07 12:22:33'),
(4, 'BPR-HIST-2023', 2023, 150000.00, 'Approved', 1, '2022-11-15 02:00:00'),
(5, 'BPR-HIST-2024', 2024, 175000.00, 'Approved', 1, '2023-11-15 02:00:00'),
(6, 'BPR-HIST-2025', 2025, 205000.00, 'Approved', 1, '2024-11-15 02:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `budget_proposal_items`
--

CREATE TABLE `budget_proposal_items` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `program_name` varchar(255) NOT NULL,
  `proposed_amount` decimal(15,2) NOT NULL,
  `justification` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `budget_proposal_items`
--

INSERT INTO `budget_proposal_items` (`id`, `proposal_id`, `program_name`, `proposed_amount`, `justification`) VALUES
(1, 1, 'PWD Assistance Program', 100000.00, 'Justified'),
(2, 1, 'Medical/Hospital Assistance Program', 1000.00, 'Justified2'),
(3, 1, 'Head of Family Program', 2000.00, 'Justified3'),
(4, 1, 'Burial Assistance Program', 12000.00, 'Justified4'),
(5, 2, 'PWD Assistance Program', 10.00, 'R1'),
(6, 2, 'Medical/Hospital Assistance Program', 20.00, 'R2'),
(7, 2, 'Head of Family Program', 31.00, 'R3'),
(8, 2, 'Burial Assistance Program', 40.00, 'R4'),
(9, 3, 'PWD Assistance Program', 1.00, '1'),
(10, 3, 'Head of Family Program', 3.00, '3'),
(11, 3, 'Burial Assistance Program', 4.00, '4'),
(12, 4, 'Medical/Hospital Assistance Program', 60000.00, NULL),
(13, 4, 'PWD Assistance Program', 30000.00, NULL),
(14, 4, 'Burial Assistance Program', 40000.00, NULL),
(15, 4, 'Head of Family Program', 20000.00, NULL),
(16, 5, 'Medical/Hospital Assistance Program', 70000.00, NULL),
(17, 5, 'PWD Assistance Program', 35000.00, NULL),
(18, 5, 'Burial Assistance Program', 45000.00, NULL),
(19, 5, 'Head of Family Program', 25000.00, NULL),
(20, 6, 'Medical/Hospital Assistance Program', 80000.00, NULL),
(21, 6, 'PWD Assistance Program', 45000.00, NULL),
(22, 6, 'Burial Assistance Program', 50000.00, NULL),
(23, 6, 'Head of Family Program', 30000.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `family`
--

CREATE TABLE `family` (
  `family_id` int(11) NOT NULL,
  `family_name` varchar(255) NOT NULL,
  `barangay_indigency_path` varchar(255) DEFAULT NULL,
  `valid_id_path` varchar(255) DEFAULT NULL,
  `house_id` int(11) NOT NULL,
  `head_member_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `family`
--

INSERT INTO `family` (`family_id`, `family_name`, `barangay_indigency_path`, `valid_id_path`, `house_id`, `head_member_id`, `created_at`) VALUES
(7, 'Entino Family', '../../uploads/6900e0a3be78b9.35469748-ChatGPTImageOct25202509_44_04PM.png', '../../uploads/6900e0a3beb927.66161333-476148810_1171737084323784_2872251700159287596_n.jpg', 6, 11, '2025-10-28 15:26:27'),
(8, 'Try Family', '../../uploads/69036f3a156bf1.23135614-476148810_1171737084323784_2872251700159287596_n.jpg', '../../uploads/69036f3a15a319.20102231-ChatGPTImageOct25202509_44_04PM.png', 7, 12, '2025-10-30 13:59:22'),
(9, 'Entino Family', '../../uploads/690708c5dc0b58.43573405-ChatGPTImageOct25202509_44_04PM.png', '../../uploads/690708c5dc3ae6.31438560-ChatGPTImageOct25202509_44_04PM.png', 8, 13, '2025-11-02 07:31:17'),
(10, 'Qwe Family', '../../uploads/69070c95ad44c8.28106409-ChatGPTImageOct25202509_44_04PM.png', '../../uploads/69070c95ad70e5.69734558-ChatGPTImageOct25202509_44_04PM.png', 6, 17, '2025-11-02 07:47:33'),
(11, 'Tor Family', '../../uploads/69070e458695c5.79797420-ChatGPTImageOct25202509_44_04PM.png', '../../uploads/69070e4586bf54.02704673-ChatGPTImageOct25202509_44_04PM.png', 6, 19, '2025-11-02 07:54:45'),
(12, 'Doe Family', NULL, NULL, 9, 20, '2025-11-02 13:41:02'),
(13, 'Smith Family', NULL, NULL, 10, 22, '2025-11-02 13:41:03');

-- --------------------------------------------------------

--
-- Table structure for table `house`
--

CREATE TABLE `house` (
  `house_id` int(11) NOT NULL,
  `house_number` varchar(100) NOT NULL,
  `barangay_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `house`
--

INSERT INTO `house` (`house_id`, `house_number`, `barangay_id`) VALUES
(3, '0009', 2),
(4, '009', 3),
(1, '1', 1),
(9, '101', 2),
(6, '12', 1),
(7, '12', 2),
(2, '123', 1),
(8, '123', 3),
(5, '123456', 2),
(10, '202', 3);

-- --------------------------------------------------------

--
-- Table structure for table `member`
--

CREATE TABLE `member` (
  `member_id` int(11) NOT NULL,
  `family_id` int(11) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `relationship_to_head` varchar(100) NOT NULL,
  `birthdate` date DEFAULT NULL,
  `sex` enum('Male','Female','Other') DEFAULT NULL,
  `occupation` varchar(255) DEFAULT NULL,
  `mobile_number` varchar(20) DEFAULT NULL,
  `status` enum('Active','Deceased','Moved') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member`
--

INSERT INTO `member` (`member_id`, `family_id`, `first_name`, `last_name`, `relationship_to_head`, `birthdate`, `sex`, `occupation`, `mobile_number`, `status`, `created_at`) VALUES
(11, 7, 'Raymart', 'Entino', 'Head', NULL, NULL, NULL, '09852856898', 'Active', '2025-10-28 15:26:27'),
(12, 8, 'Try', 'Try', 'Head', NULL, NULL, NULL, '12', 'Active', '2025-10-30 13:59:22'),
(13, 9, 'James', 'Entino', 'Head', NULL, NULL, NULL, '453454353', 'Active', '2025-11-02 07:31:17'),
(14, 9, 'Chu', 'Chu', 'Parent', '1999-09-29', NULL, NULL, NULL, 'Active', '2025-11-02 07:35:51'),
(15, 7, 'Theo', 'Entino', 'Son', '1999-09-29', NULL, NULL, NULL, 'Active', '2025-11-02 07:40:44'),
(16, 7, 'Jake', 'Entino', 'Sibling', '1999-09-29', NULL, NULL, NULL, 'Active', '2025-11-02 07:46:58'),
(17, 10, 'Qwe', 'Qwe', 'Head', NULL, NULL, NULL, '53535435', 'Active', '2025-11-02 07:47:33'),
(18, 10, 'Jas', 'Jas', 'Parent', '1999-09-29', NULL, NULL, NULL, 'Active', '2025-11-02 07:54:14'),
(19, 11, 'Tor', 'Tor', 'Head', NULL, NULL, NULL, '121321', 'Active', '2025-11-02 07:54:45'),
(20, 12, 'John', 'Doe', 'Head', NULL, NULL, NULL, '09111111111', 'Active', '2025-11-02 13:41:02'),
(21, 12, 'Jane', 'Doe', 'Spouse', '1985-05-15', NULL, NULL, NULL, 'Active', '2025-11-02 13:41:03'),
(22, 13, 'Peter', 'Smith', 'Head', NULL, NULL, NULL, '09222222222', 'Active', '2025-11-02 13:41:03');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('superadmin','admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `program_type` enum('Medical','PWD','Burial','Family') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `user_type`, `created_at`, `program_type`) VALUES
(1, 'cipher21@gmail.com', '$2y$10$CSkJGqEL9Jt1PO0wd4m/5.ieDfuKalct90mxA6J/1QB8UMCG8y.D6', 'superadmin', '2025-09-07 03:41:50', NULL),
(2, 'cipher@gmail.com', '$2y$10$dpV9JramDSoJ1BDPdG/5/ewM3KcVsWTZyvXaHlMOz1jpxb3O9U9XO', 'user', '2025-09-07 04:19:04', 'Medical'),
(3, 'cipher2120@gmail.com', '$2y$10$rPsx5yAX7wej3pOgmRGXq.4p0FwZBaliuhhTWP.pLbO.oARmnrFRa', 'user', '2025-09-10 11:58:20', 'PWD'),
(4, 'ciphertheo@gmail.com', '$2y$10$b1T3xYoVh1a6fspmqbT4QekjkSabZZO1kFbgpIB74cwsbYeiNRLmy', 'user', '2025-09-10 13:14:28', 'Burial'),
(5, 'cipher022120@gmail.com', '$2y$10$Z0enrmCBEaxaHLWbL.yLne1VxDyOvrHm1SY7Xv61J1bcjWGbZcBSK', 'user', '2025-09-22 12:26:26', 'Family');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `assistance`
--
ALTER TABLE `assistance`
  ADD PRIMARY KEY (`assistance_id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `family_id` (`family_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `barangay`
--
ALTER TABLE `barangay`
  ADD PRIMARY KEY (`barangay_id`),
  ADD UNIQUE KEY `barangay_name` (`barangay_name`);

--
-- Indexes for table `budget_proposals`
--
ALTER TABLE `budget_proposals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `proposal_id_str` (`proposal_id_str`),
  ADD KEY `created_by_user_id` (`created_by_user_id`);

--
-- Indexes for table `budget_proposal_items`
--
ALTER TABLE `budget_proposal_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `proposal_id` (`proposal_id`);

--
-- Indexes for table `family`
--
ALTER TABLE `family`
  ADD PRIMARY KEY (`family_id`),
  ADD KEY `head_member_id` (`head_member_id`),
  ADD KEY `house_id` (`house_id`);

--
-- Indexes for table `house`
--
ALTER TABLE `house`
  ADD PRIMARY KEY (`house_id`),
  ADD UNIQUE KEY `unique_house_in_barangay` (`house_number`,`barangay_id`),
  ADD KEY `barangay_id` (`barangay_id`);

--
-- Indexes for table `member`
--
ALTER TABLE `member`
  ADD PRIMARY KEY (`member_id`),
  ADD KEY `family_id` (`family_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assistance`
--
ALTER TABLE `assistance`
  MODIFY `assistance_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `barangay`
--
ALTER TABLE `barangay`
  MODIFY `barangay_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `budget_proposals`
--
ALTER TABLE `budget_proposals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `budget_proposal_items`
--
ALTER TABLE `budget_proposal_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `family`
--
ALTER TABLE `family`
  MODIFY `family_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `house`
--
ALTER TABLE `house`
  MODIFY `house_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `member`
--
ALTER TABLE `member`
  MODIFY `member_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assistance`
--
ALTER TABLE `assistance`
  ADD CONSTRAINT `assistance_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assistance_ibfk_2` FOREIGN KEY (`family_id`) REFERENCES `family` (`family_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assistance_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `budget_proposals`
--
ALTER TABLE `budget_proposals`
  ADD CONSTRAINT `budget_proposals_ibfk_1` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `budget_proposal_items`
--
ALTER TABLE `budget_proposal_items`
  ADD CONSTRAINT `budget_proposal_items_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `budget_proposals` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `family`
--
ALTER TABLE `family`
  ADD CONSTRAINT `family_ibfk_1` FOREIGN KEY (`head_member_id`) REFERENCES `member` (`member_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `family_ibfk_2` FOREIGN KEY (`house_id`) REFERENCES `house` (`house_id`) ON DELETE CASCADE;

--
-- Constraints for table `house`
--
ALTER TABLE `house`
  ADD CONSTRAINT `house_ibfk_1` FOREIGN KEY (`barangay_id`) REFERENCES `barangay` (`barangay_id`) ON DELETE CASCADE;

--
-- Constraints for table `member`
--
ALTER TABLE `member`
  ADD CONSTRAINT `member_ibfk_1` FOREIGN KEY (`family_id`) REFERENCES `family` (`family_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
