-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 23, 2025 at 08:16 AM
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
-- Database: `roadcare`
--

-- --------------------------------------------------------

--
-- Table structure for table `crew_members`
--

CREATE TABLE `crew_members` (
  `crew_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `crew_members`
--

INSERT INTO `crew_members` (`crew_id`, `user_id`) VALUES
(2, 4),
(3, 6);

-- --------------------------------------------------------

--
-- Table structure for table `damage_claims`
--

CREATE TABLE `damage_claims` (
  `claim_id` int(11) NOT NULL,
  `report_id` int(11) NOT NULL,
  `citizen_name` varchar(150) DEFAULT NULL,
  `damage_description` text DEFAULT NULL,
  `claim_amount` decimal(10,2) DEFAULT NULL,
  `status_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `issuetypes`
--

CREATE TABLE `issuetypes` (
  `issue_type_id` int(11) NOT NULL,
  `issue_type_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `issuetypes`
--

INSERT INTO `issuetypes` (`issue_type_id`, `issue_type_name`) VALUES
(4, 'Flooding'),
(6, 'Garbage'),
(1, 'Pothole'),
(3, 'Road Crack'),
(5, 'Sign Damage'),
(2, 'Streetlight Issue');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `location_id` int(11) NOT NULL,
  `report_id` int(11) NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `district_ward` varchar(100) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`location_id`, `report_id`, `latitude`, `longitude`, `address`, `district_ward`, `image_url`) VALUES
(1, 1, 28.61394400, 77.20902100, 'Main Street, Near City Mall', 'Central Ward', 'uploads/pothole1.jpg'),
(2, 2, 28.61500000, 77.21000000, 'Park Avenue, Block A', 'North Ward', 'uploads/light1.jpg'),
(3, 3, 28.61600000, 77.21100000, 'Highway 101, Mile Marker 5', 'South Ward', 'uploads/crack1.jpg'),
(4, 4, 20.91401474, 74.76995271, 'dhule', 'dhule', 'uploads/report_1760712421_68f256e54647d.jpeg'),
(5, 5, 20.91407421, 74.76997367, 'near guwahati', 'mumbai', 'uploads/report_1760721149_68f278fd9f770.jpg'),
(6, 6, 20.91405596, 74.76990460, 'aajad colony', 'nashik', NULL),
(7, 7, 20.91401474, 74.76995271, 'raghumangalya karve nagar pune', 'pune', 'uploads/report_1760774845_68f34abd73281.jpg'),
(8, 8, 0.00000000, 0.00000000, 'main street', 'nashik', NULL),
(9, 9, 20.91396349, 74.76994405, 'near location', 'mumbai', 'uploads/report_1760861911_68f49ed7b6155.jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_history`
--

CREATE TABLE `maintenance_history` (
  `history_id` int(11) NOT NULL,
  `work_order_id` int(11) NOT NULL,
  `action_taken` text DEFAULT NULL,
  `materials_used` text DEFAULT NULL,
  `personnel_hours` decimal(6,2) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance_history`
--

INSERT INTO `maintenance_history` (`history_id`, `work_order_id`, `action_taken`, `materials_used`, `personnel_hours`, `timestamp`) VALUES
(1, 1, 'awesome work', 'heavy material used', 12.00, '2025-10-17 14:54:23'),
(2, 2, 'fastly', 'cement', 10.00, '2025-10-17 16:57:58'),
(3, 3, 'road', 'heavy material', 15.00, '2025-10-17 17:28:08'),
(4, 3, 'cool', '', 10.00, '2025-10-18 07:01:14'),
(5, 4, 'complete', '', NULL, '2025-10-18 07:44:09'),
(6, 5, 'mnbvxz', 'concrete, steel bars, wood', 45.00, '2025-10-18 08:17:38');

-- --------------------------------------------------------

--
-- Table structure for table `repair_crews`
--

CREATE TABLE `repair_crews` (
  `crew_id` int(11) NOT NULL,
  `crew_name` varchar(150) NOT NULL,
  `contact_person` varchar(150) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `equipment` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `repair_crews`
--

INSERT INTO `repair_crews` (`crew_id`, `crew_name`, `contact_person`, `contact_phone`, `equipment`) VALUES
(1, 'Road Maintenance Crew A', 'Mike Johnson', '9876543220', 'Asphalt mixer, Roller, Jackhammer'),
(2, 'Emergency Repair Team', 'Sarah Williams', '9876543221', 'Portable lights, Safety cones, Quick-fix materials'),
(3, 'Infrastructure Team', 'David Brown', '9876543222', 'Crane, Excavator, Cement mixer');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `report_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `issue_type_id` int(11) NOT NULL,
  `status_id` int(11) NOT NULL,
  `severity` int(11) DEFAULT NULL CHECK (`severity` between 1 and 10),
  `description` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`report_id`, `user_id`, `issue_type_id`, `status_id`, `severity`, `description`, `submitted_at`, `updated_at`) VALUES
(1, 2, 5, 5, 10, 'Large pothole on Main Street causing traffic issues', '2025-10-17 10:52:05', '2025-10-17 15:47:16'),
(2, 3, 2, 6, 6, 'Street light not working near Park Avenue', '2025-10-17 10:52:05', '2025-10-17 15:58:28'),
(3, 2, 3, 3, 5, 'Multiple cracks on Highway 101', '2025-10-17 10:52:05', '2025-10-17 10:52:05'),
(4, 5, 2, 3, 10, 'big issue', '2025-10-17 14:47:01', '2025-10-17 16:57:58'),
(5, 5, 4, 4, 7, 'big issue', '2025-10-17 17:12:29', '2025-10-18 07:01:14'),
(6, 5, 2, 4, 10, 'big issue', '2025-10-18 07:38:23', '2025-10-18 07:44:09'),
(7, 7, 2, 5, 7, 'streetlights', '2025-10-18 08:07:25', '2025-10-18 08:20:58'),
(8, 10, 6, 3, 5, 'serious', '2025-10-18 13:11:58', '2025-10-18 13:14:58'),
(9, 11, 6, 1, 7, 'serious issue', '2025-10-19 08:18:31', '2025-10-19 08:18:31');

-- --------------------------------------------------------

--
-- Table structure for table `statuses`
--

CREATE TABLE `statuses` (
  `status_id` int(11) NOT NULL,
  `status_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `statuses`
--

INSERT INTO `statuses` (`status_id`, `status_name`) VALUES
(5, 'Closed'),
(3, 'In Progress'),
(2, 'In Review'),
(6, 'Rejected'),
(4, 'Resolved'),
(1, 'Submitted');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `user_type` varchar(50) DEFAULT NULL CHECK (`user_type` in ('citizen','admin','staff')),
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `user_type`, `first_name`, `last_name`, `email`, `phone_number`, `created_at`) VALUES
(1, 'admin', '$2y$10$dzTR6XCRjBlnxkCGUrMiT.6xRZHhV/TbCmDat8Q.4GoUKzHVyL5C.', 'admin', 'Admin', 'User', 'admin@roadcare.com', '9876543210', '2025-10-17 10:52:05'),
(2, 'john_doe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'citizen', 'John', 'Doe', 'john@example.com', '9876543211', '2025-10-17 10:52:05'),
(3, 'jane_smith', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'citizen', 'Jane', 'Smith', 'jane@example.com', '9876543212', '2025-10-17 10:52:05'),
(4, 'staff1', '$2y$10$/HilcXJQwtc7qyA.KS1/2.EjBYEa/BSWtbX.ZtDf6B5/m8Z4jgk3e', 'staff', 'Akshay', 'Patil', 'akshay@roadcare.com', '9876543213', '2025-10-17 10:52:05'),
(5, 'ajay', '$2y$10$eTRA0NaH0wcErXf9o70lP.tOqQb6OdEj3WRZKF/Ukd8ZbhbMi9o8e', 'citizen', 'ajay', 'sharma', 'ajay@gmail.com', '893832912', '2025-10-17 11:25:21'),
(6, 'staff2', '$2y$10$E.FSAxl7m.fe3tYpmoD6COq.jvtx.OlQm0cZ/yOuUT/Hcbmkas8CC', 'staff', 'boss', 'don', 'boss@gmail.com', '9876543213', '2025-10-17 16:52:21'),
(7, 'ruchita09', '$2y$10$HEjZOPQJLF73nAEjJHIJ0ODRwPa0fM98omAjkUt8W/vvX6R7UNdaC', 'citizen', 'ruchita', 'chitodkar', 'ruchitachitodkar09@g.com', '9970504093', '2025-10-18 08:04:15'),
(8, 'ruhi', '$2y$10$s60mes363.YXIpZPo9yVtehRbACYJAUS.q..EvyN/D21CEl4I7ySu', 'admin', 'rachit', 'desai', 'ruhidesai@gmail.com', '9995638525', '2025-10-18 08:11:32'),
(9, 'raj_16', '$2y$10$3yVYhfJMURMeltZrZ9LZDOObjvNRbY2Zou8DSl5vWd59DFQNKKiSO', 'citizen', 'raj', 'patil', 'raj@gmail.com', '1234567890', '2025-10-18 13:03:26'),
(10, 'abhi', '$2y$10$oU/qetPMA.sMHUfTxRr4Guf1R4Cm1DDREwJ/dbg.Ze2jz8/MZH.y2', 'citizen', 'abhay', 'kishor', 'abhi@gmail.com', '9765482124', '2025-10-18 13:10:48'),
(11, 'teju', '$2y$10$BFBofGFinXDC.tYFr0VbSe475rDsvVgT5jIwlhLOmwVQtBAoBNj36', 'citizen', 'Tejas', 'patil', 'tej@gmail.com', '1234567898', '2025-10-19 08:16:24');

-- --------------------------------------------------------

--
-- Table structure for table `work_orders`
--

CREATE TABLE `work_orders` (
  `work_order_id` int(11) NOT NULL,
  `report_id` int(11) NOT NULL,
  `crew_id` int(11) DEFAULT NULL,
  `status_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `estimated_cost` decimal(10,2) DEFAULT NULL,
  `actual_cost` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `work_orders`
--

INSERT INTO `work_orders` (`work_order_id`, `report_id`, `crew_id`, `status_id`, `start_date`, `completion_date`, `estimated_cost`, `actual_cost`) VALUES
(1, 1, 1, 5, '2025-10-17', '2025-10-18', 1200.00, 12000.00),
(2, 4, 2, 3, '2025-10-17', '2025-10-19', 12000.00, 13000.00),
(3, 5, 3, 4, '2025-10-17', '2025-11-15', 8999.00, 15000.00),
(4, 6, 3, 4, '2025-10-18', '2025-10-20', 15000.00, NULL),
(5, 7, 2, 5, '2025-10-18', '2025-10-20', 12358.00, 13584.00),
(6, 8, 3, 3, '2025-10-18', '2025-10-29', 8976.00, 9999.00);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `crew_members`
--
ALTER TABLE `crew_members`
  ADD PRIMARY KEY (`crew_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `damage_claims`
--
ALTER TABLE `damage_claims`
  ADD PRIMARY KEY (`claim_id`),
  ADD UNIQUE KEY `report_id` (`report_id`),
  ADD KEY `status_id` (`status_id`);

--
-- Indexes for table `issuetypes`
--
ALTER TABLE `issuetypes`
  ADD PRIMARY KEY (`issue_type_id`),
  ADD UNIQUE KEY `issue_type_name` (`issue_type_name`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`location_id`),
  ADD UNIQUE KEY `report_id` (`report_id`);

--
-- Indexes for table `maintenance_history`
--
ALTER TABLE `maintenance_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `work_order_id` (`work_order_id`);

--
-- Indexes for table `repair_crews`
--
ALTER TABLE `repair_crews`
  ADD PRIMARY KEY (`crew_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `issue_type_id` (`issue_type_id`),
  ADD KEY `status_id` (`status_id`);

--
-- Indexes for table `statuses`
--
ALTER TABLE `statuses`
  ADD PRIMARY KEY (`status_id`),
  ADD UNIQUE KEY `status_name` (`status_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `work_orders`
--
ALTER TABLE `work_orders`
  ADD PRIMARY KEY (`work_order_id`),
  ADD UNIQUE KEY `report_id` (`report_id`),
  ADD KEY `crew_id` (`crew_id`),
  ADD KEY `status_id` (`status_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `damage_claims`
--
ALTER TABLE `damage_claims`
  MODIFY `claim_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `issuetypes`
--
ALTER TABLE `issuetypes`
  MODIFY `issue_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `maintenance_history`
--
ALTER TABLE `maintenance_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `repair_crews`
--
ALTER TABLE `repair_crews`
  MODIFY `crew_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `statuses`
--
ALTER TABLE `statuses`
  MODIFY `status_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `work_orders`
--
ALTER TABLE `work_orders`
  MODIFY `work_order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `crew_members`
--
ALTER TABLE `crew_members`
  ADD CONSTRAINT `crew_members_ibfk_1` FOREIGN KEY (`crew_id`) REFERENCES `repair_crews` (`crew_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `crew_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `damage_claims`
--
ALTER TABLE `damage_claims`
  ADD CONSTRAINT `damage_claims_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `damage_claims_ibfk_2` FOREIGN KEY (`status_id`) REFERENCES `statuses` (`status_id`);

--
-- Constraints for table `locations`
--
ALTER TABLE `locations`
  ADD CONSTRAINT `locations_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE;

--
-- Constraints for table `maintenance_history`
--
ALTER TABLE `maintenance_history`
  ADD CONSTRAINT `maintenance_history_ibfk_1` FOREIGN KEY (`work_order_id`) REFERENCES `work_orders` (`work_order_id`) ON DELETE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`issue_type_id`) REFERENCES `issuetypes` (`issue_type_id`),
  ADD CONSTRAINT `reports_ibfk_3` FOREIGN KEY (`status_id`) REFERENCES `statuses` (`status_id`);

--
-- Constraints for table `work_orders`
--
ALTER TABLE `work_orders`
  ADD CONSTRAINT `work_orders_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `work_orders_ibfk_2` FOREIGN KEY (`crew_id`) REFERENCES `repair_crews` (`crew_id`),
  ADD CONSTRAINT `work_orders_ibfk_3` FOREIGN KEY (`status_id`) REFERENCES `statuses` (`status_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
