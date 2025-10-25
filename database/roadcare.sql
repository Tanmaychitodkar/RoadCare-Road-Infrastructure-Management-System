-- -----------------------------------------------------
-- Database: roadcare
-- -----------------------------------------------------
CREATE DATABASE IF NOT EXISTS `roadcare` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `roadcare`;

-- -----------------------------------------------------
-- Table: Users
-- -----------------------------------------------------
CREATE TABLE `Users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `user_type` varchar(50) DEFAULT NULL CHECK (`user_type` in ('citizen','admin','staff')),
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Table: IssueTypes
-- -----------------------------------------------------
CREATE TABLE `IssueTypes` (
  `issue_type_id` int(11) NOT NULL AUTO_INCREMENT,
  `issue_type_name` varchar(100) NOT NULL,
  PRIMARY KEY (`issue_type_id`),
  UNIQUE KEY `issue_type_name` (`issue_type_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Table: Statuses
-- -----------------------------------------------------
CREATE TABLE `Statuses` (
  `status_id` int(11) NOT NULL AUTO_INCREMENT,
  `status_name` varchar(100) NOT NULL,
  PRIMARY KEY (`status_id`),
  UNIQUE KEY `status_name` (`status_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Table: Reports
-- -----------------------------------------------------
CREATE TABLE `Reports` (
  `report_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `issue_type_id` int(11) NOT NULL,
  `status_id` int(11) NOT NULL,
  `severity` int(11) DEFAULT NULL CHECK (`severity` between 1 and 10),
  `description` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`report_id`),
  KEY `user_id` (`user_id`),
  KEY `issue_type_id` (`issue_type_id`),
  KEY `status_id` (`status_id`),
  CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`issue_type_id`) REFERENCES `IssueTypes` (`issue_type_id`),
  CONSTRAINT `reports_ibfk_3` FOREIGN KEY (`status_id`) REFERENCES `Statuses` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Table: Locations
-- -----------------------------------------------------
CREATE TABLE `Locations` (
  `location_id` int(11) NOT NULL AUTO_INCREMENT,
  `report_id` int(11) NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `district_ward` varchar(100) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`location_id`),
  UNIQUE KEY `report_id` (`report_id`),
  CONSTRAINT `locations_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `Reports` (`report_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Table: Repair_Crews
-- -----------------------------------------------------
CREATE TABLE `Repair_Crews` (
  `crew_id` int(11) NOT NULL AUTO_INCREMENT,
  `crew_name` varchar(150) NOT NULL,
  `contact_person` varchar(150) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `equipment` text DEFAULT NULL,
  PRIMARY KEY (`crew_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Table: Work_Orders
-- -----------------------------------------------------
CREATE TABLE `Work_Orders` (
  `work_order_id` int(11) NOT NULL AUTO_INCREMENT,
  `report_id` int(11) NOT NULL,
  `crew_id` int(11) DEFAULT NULL,
  `status_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `estimated_cost` decimal(10,2) DEFAULT NULL,
  `actual_cost` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`work_order_id`),
  UNIQUE KEY `report_id` (`report_id`),
  KEY `crew_id` (`crew_id`),
  KEY `status_id` (`status_id`),
  CONSTRAINT `work_orders_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `Reports` (`report_id`) ON DELETE CASCADE,
  CONSTRAINT `work_orders_ibfk_2` FOREIGN KEY (`crew_id`) REFERENCES `Repair_Crews` (`crew_id`),
  CONSTRAINT `work_orders_ibfk_3` FOREIGN KEY (`status_id`) REFERENCES `Statuses` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Table: Crew_Members
-- -----------------------------------------------------
CREATE TABLE `Crew_Members` (
  `crew_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`crew_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `crew_members_ibfk_1` FOREIGN KEY (`crew_id`) REFERENCES `Repair_Crews` (`crew_id`) ON DELETE CASCADE,
  CONSTRAINT `crew_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `Users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Table: Damage_Claims
-- -----------------------------------------------------
CREATE TABLE `Damage_Claims` (
  `claim_id` int(11) NOT NULL AUTO_INCREMENT,
  `report_id` int(11) NOT NULL,
  `citizen_name` varchar(150) DEFAULT NULL,
  `damage_description` text DEFAULT NULL,
  `claim_amount` decimal(10,2) DEFAULT NULL,
  `status_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`claim_id`),
  UNIQUE KEY `report_id` (`report_id`),
  KEY `status_id` (`status_id`),
  CONSTRAINT `damage_claims_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `Reports` (`report_id`) ON DELETE CASCADE,
  CONSTRAINT `damage_claims_ibfk_2` FOREIGN KEY (`status_id`) REFERENCES `Statuses` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Table: Maintenance_History
-- -----------------------------------------------------
CREATE TABLE `Maintenance_History` (
  `history_id` int(11) NOT NULL AUTO_INCREMENT,
  `work_order_id` int(11) NOT NULL,
  `action_taken` text DEFAULT NULL,
  `materials_used` text DEFAULT NULL,
  `personnel_hours` decimal(6,2) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`history_id`),
  KEY `work_order_id` (`work_order_id`),
  CONSTRAINT `maintenance_history_ibfk_1` FOREIGN KEY (`work_order_id`) REFERENCES `Work_Orders` (`work_order_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Sample Inserts
-- -----------------------------------------------------
INSERT INTO `Statuses` (`status_name`) VALUES
('Submitted'), ('In Review'), ('In Progress'), ('Resolved'), ('Closed'), ('Rejected');

INSERT INTO `IssueTypes` (`issue_type_name`) VALUES
('Pothole'), ('Streetlight Issue'), ('Road Crack'), ('Flooding'), ('Sign Damage'), ('Garbage');

-- Sample Users (password for all: password123)
INSERT INTO `Users` (`username`, `password_hash`, `user_type`, `first_name`, `last_name`, `email`, `phone_number`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Admin', 'User', 'admin@roadcare.com', '9876543210'),
('john_doe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'citizen', 'John', 'Doe', 'john@example.com', '9876543211'),
('jane_smith', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'citizen', 'Jane', 'Smith', 'jane@example.com', '9876543212'),
('staff1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'Bob', 'Worker', 'bob@roadcare.com', '9876543213');

-- Sample Repair Crews
INSERT INTO `Repair_Crews` (`crew_name`, `contact_person`, `contact_phone`, `equipment`) VALUES
('Road Maintenance Crew A', 'Mike Johnson', '9876543220', 'Asphalt mixer, Roller, Jackhammer'),
('Emergency Repair Team', 'Sarah Williams', '9876543221', 'Portable lights, Safety cones, Quick-fix materials'),
('Infrastructure Team', 'David Brown', '9876543222', 'Crane, Excavator, Cement mixer');

-- Link staff to crews
INSERT INTO `Crew_Members` (`crew_id`, `user_id`) VALUES (1, 4);

-- Sample Reports
INSERT INTO `Reports` (`user_id`, `issue_type_id`, `status_id`, `severity`, `description`) VALUES
(2, 1, 1, 8, 'Large pothole on Main Street causing traffic issues'),
(3, 2, 2, 6, 'Street light not working near Park Avenue'),
(2, 3, 3, 5, 'Multiple cracks on Highway 101');

-- Sample Locations
INSERT INTO `Locations` (`report_id`, `latitude`, `longitude`, `address`, `district_ward`, `image_url`) VALUES
(1, 28.61394400, 77.20902100, 'Main Street, Near City Mall', 'Central Ward', 'uploads/pothole1.jpg'),
(2, 28.61500000, 77.21000000, 'Park Avenue, Block A', 'North Ward', 'uploads/light1.jpg'),
(3, 28.61600000, 77.21100000, 'Highway 101, Mile Marker 5', 'South Ward', 'uploads/crack1.jpg');
