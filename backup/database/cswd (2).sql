-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 25, 2025 at 01:56 AM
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
(3, 'BPR-13E346C6', 2026, 8.00, 'Rejected', 1, '2025-09-07 12:22:33');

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
(11, 3, 'Burial Assistance Program', 4.00, '4');

-- --------------------------------------------------------

--
-- Table structure for table `family_members`
--

CREATE TABLE `family_members` (
  `id` int(11) NOT NULL,
  `registration_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `relationship` varchar(100) NOT NULL,
  `birthdate` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `family_members`
--

INSERT INTO `family_members` (`id`, `registration_id`, `full_name`, `relationship`, `birthdate`) VALUES
(1, 10, 'Ivey Palen', 'Spouse', '2002-02-04'),
(2, 10, 'Dorothea Entino', 'Daughter', '2025-11-07'),
(3, 10, 'Cipher Theo', 'Son', '2025-10-30'),
(4, 11, 'Raymart Entino', 'Sibling', '1999-09-29');

-- --------------------------------------------------------

--
-- Table structure for table `medical_registrations`
--

CREATE TABLE `medical_registrations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `mobile_number` varchar(20) NOT NULL,
  `barangay` varchar(100) NOT NULL,
  `program_type` enum('PWD','Medical','Family','Burial') NOT NULL,
  `medical_condition` varchar(255) NOT NULL,
  `hospital_name` varchar(255) NOT NULL,
  `estimated_cost` decimal(10,2) NOT NULL,
  `barangay_indigency_path` varchar(255) NOT NULL,
  `valid_id_path` varchar(255) NOT NULL,
  `medical_certificate_path` varchar(255) DEFAULT NULL,
  `hospital_bill_path` varchar(255) NOT NULL,
  `status` enum('Submitted','Pending','Approved','Rejected') DEFAULT 'Submitted',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medical_registrations`
--

INSERT INTO `medical_registrations` (`id`, `user_id`, `first_name`, `last_name`, `mobile_number`, `barangay`, `program_type`, `medical_condition`, `hospital_name`, `estimated_cost`, `barangay_indigency_path`, `valid_id_path`, `medical_certificate_path`, `hospital_bill_path`, `status`, `submitted_at`) VALUES
(1, 2, 'Raymart', 'Entino', '09852856898', 'San Agustin', 'Medical', 'Diabetes', 'Tondo Medical Center', 1200.00, '../../uploads/68bd3fc7ac70d-5219574.png', '../../uploads/68bd3fc7ac965-10181172.png', '../../uploads/68bd3fc7ad1ba-1751804898353.jpg', '../../uploads/68bd3fc7acebd-download.png', 'Approved', '2025-09-07 08:18:15'),
(2, 2, 'Ivey', 'Palen', '09382144968', 'Uban', 'Medical', 'Mental 2', 'EVRMC', 2000.00, '../../uploads/68bd429062b09-download.png', '../../uploads/68bd429062e0e-5219574.png', '../../uploads/68bd429063382-1751804898353.jpg', '../../uploads/68bd4290630c5-10181172.png', 'Approved', '2025-09-07 08:30:08'),
(3, 2, 'Dorothea EDITED', 'Entino EDITED', '098321348621213213', 'Sitio Batang EDITED', 'PWD', 'Dengue EDITED', 'Fabella Hospital EDITED', 100000.00, '../../uploads/68bd463b758ac-5219574.png', '../../uploads/68bd463b75bce-1751804898353.jpg', '../../uploads/68bd463b7609f-10181172.png', '../../uploads/68bd463b75e45-download.png', 'Pending', '2025-09-07 08:45:47'),
(4, 1, 'Cipher Theo', 'En', '09852856898', 'San Agustin', 'Medical', 'Mental 3', 'Fabella Hospital', 20000.00, '../../uploads/68bd996f05fd9-5219574.png', '../../uploads/68bd996f063c4-1751804898353.jpg', '../../uploads/68bd996f06af0-10181172.png', '../../uploads/68bd996f0670c-download.png', 'Approved', '2025-09-07 14:40:47'),
(5, 2, 'User 1', 'User 1', '09852856898', 'San Agustin', 'Medical', 'Dengue EDITED', 'Fabella Hospital EDITED', 12000.00, '../../uploads/68bed9bad6c84-download.png', '../../uploads/68bed9bad6f32-1751804898353.jpg', '../../uploads/68bed9bad739e-download.png', '../../uploads/68bed9bad717f-1751804898353.jpg', 'Pending', '2025-09-08 13:27:22'),
(6, 3, 'Owen', 'Lin', '12', 'China', 'PWD', 'Crazy', 'Ayala', 11.99, '../../uploads/68c16f0c4c6da6.24097841-5219574.png', '../../uploads/68c16f0c4ccd26.89810955-10181172.png', '../../uploads/68c16f0c4d5de4.81059956-1751804898353.jpg', '../../uploads/68c16f0c4d20c6.40730204-download.png', 'Approved', '2025-09-10 12:29:00'),
(7, 2, 'Elaine', 'Chen', '13', 'Taiwan', 'Burial', 'Death', 'Taiwan Hospital', 1555.00, '../../uploads/68c181b09b5b35.73154928-1751804898353.jpg', '../../uploads/68c181b09b94c8.59257968-5219574.png', '../../uploads/68c181b09bfa97.82066855-1751804898353.jpg', '../../uploads/68c181b09bc777.00373250-1751804898353.jpg', 'Pending', '2025-09-10 13:48:32'),
(8, 2, 'Medical User', 'Medical User', '09852856898', 'Sitio Batang', 'Medical', 'Crazy', 'Tondo Medical Center', 12000.00, '../../uploads/68cd68d59d8b55.38789051-479970033_987205550181125_4108269562195278835_n.jpg', '../../uploads/68cd68d59dd052.76129766-1751804898353.jpg', '../../uploads/68cd68d59e3bb2.30653236-download.png', '../../uploads/68cd68d59e0ab0.62223206-479970033_987205550181125_4108269562195278835_n.jpg', 'Pending', '2025-09-19 14:29:41'),
(9, 4, 'Try', 'Try', '09', 'San', 'Burial', 'TRY', 'TRY', 16000.00, '../../uploads/68cfb212a9c596.42692017-10181172.png', '../../uploads/68cfb212a9ee50.47672721-5219574.png', '../../uploads/68cfb212aa3e49.31797669-479970033_987205550181125_4108269562195278835_n.jpg', '../../uploads/68cfb212aa1437.66060381-1751804898353.jpg', 'Approved', '2025-09-21 08:06:42'),
(10, 5, 'Raymart', 'Entino', '09852856898', 'San Agustin', 'Family', '', '', 0.00, '../../uploads/68d145a112fdf8.11773288-479970033_987205550181125_4108269562195278835_n.jpg', '../../uploads/68d145a1132bd6.23106474-JOSE-V.-YAP-SPORTS-AND-RECREATIONAL-COMPLEX--SAN-JOSE-TARLAC.jpg', NULL, '', 'Submitted', '2025-09-22 12:48:33'),
(11, 5, 'Entino', 'Raymart', '09852856898', 'Sitio Batang', 'Family', '', '', 0.00, '../../uploads/68d14941e5f679.69145376-479970033_987205550181125_4108269562195278835_n.jpg', '../../uploads/68d14941e621d9.72245688-JOSE-V.-YAP-SPORTS-AND-RECREATIONAL-COMPLEX--SAN-JOSE-TARLAC.jpg', NULL, '', 'Approved', '2025-09-22 13:04:01'),
(12, 2, 'Try Another', 'Try Another', 'Try Another', 'Try Another', 'Medical', 'Try Another', 'Try Another', 12.00, '../../uploads/68d3f342d1ce70.94713765-479970033_987205550181125_4108269562195278835_n.jpg', '../../uploads/68d3f342d1fe74.37352469-1751804898353.jpg', '../../uploads/68d3f342d25381.95203971-479970033_987205550181125_4108269562195278835_n.jpg', '../../uploads/68d3f342d22643.14455294-479970033_987205550181125_4108269562195278835_n.jpg', 'Approved', '2025-09-24 13:33:54'),
(14, 1, '1', '1', '1', '1', 'Medical', '1', '1', 1.00, '../../uploads/68d3f89b5bc547.25385947-479970033_987205550181125_4108269562195278835_n.jpg', '../../uploads/68d3f89b5bf359.04976251-5219574.png', '../../uploads/68d3f89b5c4c00.52144009-1751804898353.jpg', '../../uploads/68d3f89b5c1f55.32630247-10181172.png', 'Pending', '2025-09-24 13:56:43'),
(15, 1, '2', '2', '2', '2', 'Medical', '2', '2', 1.98, '../../uploads/68d3f8ae5e5317.56688482-479970033_987205550181125_4108269562195278835_n.jpg', '../../uploads/68d3f8ae5e8ed9.46584686-1751804898353.jpg', '../../uploads/68d3f8ae62f2f3.77881937-download.png', '../../uploads/68d3f8ae62bad4.35632162-JOSE-V.-YAP-SPORTS-AND-RECREATIONAL-COMPLEX--SAN-JOSE-TARLAC.jpg', 'Pending', '2025-09-24 13:57:02'),
(16, 1, '3', '3', '3', '3', 'Medical', '3', '3', 2.97, '../../uploads/68d3f8c2a05860.96754630-479970033_987205550181125_4108269562195278835_n.jpg', '../../uploads/68d3f8c2a087d7.42863697-JOSE-V.-YAP-SPORTS-AND-RECREATIONAL-COMPLEX--SAN-JOSE-TARLAC.jpg', '../../uploads/68d3f8c2a11c35.95202193-download.png', '../../uploads/68d3f8c2a0d064.74504551-photo2jpg.jpg', 'Pending', '2025-09-24 13:57:22');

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
-- Indexes for table `family_members`
--
ALTER TABLE `family_members`
  ADD PRIMARY KEY (`id`),
  ADD KEY `registration_id` (`registration_id`);

--
-- Indexes for table `medical_registrations`
--
ALTER TABLE `medical_registrations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT for table `budget_proposals`
--
ALTER TABLE `budget_proposals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `budget_proposal_items`
--
ALTER TABLE `budget_proposal_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `family_members`
--
ALTER TABLE `family_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `medical_registrations`
--
ALTER TABLE `medical_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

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
-- Constraints for table `family_members`
--
ALTER TABLE `family_members`
  ADD CONSTRAINT `family_members_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `medical_registrations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `medical_registrations`
--
ALTER TABLE `medical_registrations`
  ADD CONSTRAINT `medical_registrations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
