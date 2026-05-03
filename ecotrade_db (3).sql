-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: May 03, 2026 at 03:32 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ecotrade_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `archived_waste_items`
--

CREATE TABLE `archived_waste_items` (
  `id` int(11) NOT NULL,
  `original_item_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `junk_shops`
--

CREATE TABLE `junk_shops` (
  `id` int(11) NOT NULL,
  `owner_user_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `phone` varchar(80) NOT NULL,
  `hours` varchar(120) NOT NULL,
  `status` varchar(80) NOT NULL DEFAULT 'Open',
  `approval_status` varchar(40) NOT NULL DEFAULT 'Approved',
  `business_permit_no` varchar(120) DEFAULT '',
  `valid_id_type` varchar(120) DEFAULT '',
  `valid_id_no` varchar(120) DEFAULT '',
  `registration_no` varchar(120) DEFAULT '',
  `lat` decimal(10,7) NOT NULL,
  `lng` decimal(10,7) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `junk_shops`
--

INSERT INTO `junk_shops` (`id`, `owner_user_id`, `name`, `address`, `phone`, `hours`, `status`, `approval_status`, `business_permit_no`, `valid_id_type`, `valid_id_no`, `registration_no`, `lat`, `lng`, `created_at`) VALUES
(1, NULL, 'Green Hub', 'davao', '0907', '9-00:10:00PM', 'open', 'Approved', '', '', '', '', 7.0794000, 125.5450000, '2026-04-04 14:24:32'),
(2, NULL, 'Ulas Junk Shop', 'Ulas', '22656454', '9-00:10:00PM', 'Open', 'Approved', '', '', '', '', 7.0568000, 125.5487000, '2026-04-13 08:00:28'),
(3, NULL, 'Junkshop ni Esco', 'Ecoland, Davao City, Davao del Sur', '09070970970', '9-00:10:00PM', 'Open', 'Approved', '', '', '', '', 7.0490214, 125.5886438, '2026-04-13 08:03:30'),
(4, 5, 'Jankshop', 'MacArthur Highway, Matina, 74-A Matina Crossing, Talomo District, Davao City, Davao Region, 8000, Philippines', '121141414', 'Mon-Sat, 8:00 AM - 5:00 PM', 'Open', 'Approved', '1214214', 'National ID', '14141414', '141414', 7.0618821, 125.5936507, '2026-05-03 12:32:44');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `recipient_role` varchar(40) NOT NULL,
  `recipient_user_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `recipient_role`, `recipient_user_id`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(1, 'admin', NULL, 'New owner account pending', 'test owner registered Jankshop and is waiting for admin approval.', 'admin.php?page=users', 0, '2026-05-03 12:32:44'),
(2, 'owner', 5, 'Owner account approved', 'Your owner account has been approved. You can now log in to the owner portal.', 'owner-login.php', 0, '2026-05-03 12:33:35');

-- --------------------------------------------------------

--
-- Table structure for table `owner_accounts`
--

CREATE TABLE `owner_accounts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `fullname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `approval_status` varchar(40) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `owner_accounts`
--

INSERT INTO `owner_accounts` (`id`, `user_id`, `shop_id`, `fullname`, `email`, `approval_status`, `created_at`) VALUES
(1, 5, 4, 'test owner', 'testowner@gmail.com', 'Approved', '2026-05-03 12:32:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin','owner') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'System Admin', 'admin@ecotrade.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2026-04-02 04:21:26'),
(2, 'John Doe', 'user@ecotrade.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '2026-04-02 04:21:26'),
(3, 'TestUser', 'test@gmail.com', '$2y$10$B8gg26LiQUoJigNWXvv6LOslv.OK/c4dN3yF70MDInBa/abZoCITC', 'user', '2026-04-02 05:48:36'),
(4, 'test admin', 'testadmin@gmail.com', '$2y$10$dyy38Ce19WLAKPWr/l34fecoLD9dWWp4QaxT8uagunUu0wzNWcp6e', 'admin', '2026-04-02 05:49:16'),
(5, 'test owner', 'testowner@gmail.com', '$2y$10$A5KFGzstsC8FgND7x7PJdOrECFLnSLZLv/H9fyzrMc8FKr2//dQ.2', 'owner', '2026-05-03 12:32:44');

-- --------------------------------------------------------

--
-- Table structure for table `waste_items`
--

CREATE TABLE `waste_items` (
  `id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_items`
--

INSERT INTO `waste_items` (`id`, `item_name`, `category`, `price_per_kg`, `created_at`, `updated_at`) VALUES
(1, 'Plastic Bottles (PET)', 'Plastic', 12.00, '2026-04-02 03:56:37', '2026-05-03 11:35:39'),
(2, 'Corrugated Cardboard', 'Paper', 5.50, '2026-04-02 03:56:37', '2026-05-03 11:35:39'),
(5, 'CARDBOARD', 'PAPER', 1.00, '2026-04-02 14:58:28', '2026-05-03 11:35:39'),
(7, 'cardboard', 'paper', 1.00, '2026-04-03 04:30:37', '2026-05-03 11:35:39'),
(9, 'Metal', 'Metal', 5.00, '2026-04-03 04:34:00', '2026-05-03 11:35:39'),
(10, 'Plastic', 'Plastic', 5.00, '2026-04-04 14:14:21', '2026-05-03 11:35:39');

-- --------------------------------------------------------

--
-- Table structure for table `waste_transactions`
--

CREATE TABLE `waste_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_name` varchar(255) NOT NULL,
  `junk_shop_id` int(11) DEFAULT NULL,
  `junk_shop_name` varchar(255) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `quantity_kg` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` varchar(80) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_transactions`
--

INSERT INTO `waste_transactions` (`id`, `user_id`, `user_name`, `junk_shop_id`, `junk_shop_name`, `item_id`, `item_name`, `category`, `price_per_kg`, `quantity_kg`, `total_amount`, `status`, `created_at`) VALUES
(1, 3, 'TestUser', 1, 'arjiel', 9, 'Metal', 'Metal', 5.00, 1.00, 5.00, 'Accepted', '2026-04-04 14:38:28'),
(2, 3, 'TestUser', 1, 'arjiel', 9, 'Metal', 'Metal', 5.00, 1.00, 5.00, 'Rejected', '2026-04-04 14:46:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `archived_waste_items`
--
ALTER TABLE `archived_waste_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `junk_shops`
--
ALTER TABLE `junk_shops`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `owner_accounts`
--
ALTER TABLE `owner_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `owner_accounts_user_id_unique` (`user_id`),
  ADD UNIQUE KEY `owner_accounts_email_unique` (`email`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `waste_items`
--
ALTER TABLE `waste_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `waste_transactions`
--
ALTER TABLE `waste_transactions`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `archived_waste_items`
--
ALTER TABLE `archived_waste_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `junk_shops`
--
ALTER TABLE `junk_shops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `owner_accounts`
--
ALTER TABLE `owner_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `waste_items`
--
ALTER TABLE `waste_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `waste_transactions`
--
ALTER TABLE `waste_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
