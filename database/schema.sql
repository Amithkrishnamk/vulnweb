-- Employee Hub Database Schema & Seed Data

CREATE DATABASE IF NOT EXISTS `employee_hub` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `employee_hub`;

-- Drop existing tables if re-initializing
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `documents`;
DROP TABLE IF EXISTS `employees`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `roles`;

-- Roles Table
CREATE TABLE `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Departments Table
CREATE TABLE `departments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `location` VARCHAR(100) NOT NULL,
  `budget` DECIMAL(12, 2) DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Users Table
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employee_code` VARCHAR(20) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role_id` INT NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Employees Table
CREATE TABLE `employees` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `department_id` INT NOT NULL,
  `position` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `office_location` VARCHAR(100) DEFAULT NULL,
  `manager_name` VARCHAR(100) DEFAULT NULL,
  `hire_date` DATE DEFAULT NULL,
  `profile_image` VARCHAR(255) DEFAULT 'default_avatar.png',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Documents Table
CREATE TABLE `documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `file_size` INT NOT NULL,
  `uploaded_by` INT NOT NULL,
  `is_public` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Announcements Table
CREATE TABLE `announcements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `content` TEXT NOT NULL,
  `author_id` INT NOT NULL,
  `is_pinned` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit Logs Table
CREATE TABLE `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert Roles
INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'Administrator', 'Full system access and employee management permissions'),
(2, 'Employee', 'Standard staff member access');

-- Insert Departments
INSERT INTO `departments` (`id`, `name`, `code`, `location`, `budget`) VALUES
(1, 'Human Resources', 'HR', 'Building A, Floor 2', 250000.00),
(2, 'Information Technology', 'IT', 'Building B, Floor 4', 750000.00),
(3, 'Finance & Accounting', 'FIN', 'Building A, Floor 3', 400000.00),
(4, 'Marketing & Sales', 'MKT', 'Building C, Floor 1', 300000.00),
(5, 'Engineering', 'ENG', 'Building B, Floor 5', 900000.00);

-- Insert Demo Password Hash (Default Password for all seed users: "Password123!")
-- Hash generated via password_hash('Password123!', PASSWORD_BCRYPT)
SET @default_pass = '$2y$10$8v893a7HlX77fKjQ1Qd13.G3gJ3r8Z8QZ5Z2k/8/3mJ8k18L7Z9Cq';

-- Insert Demo Users
-- Admin: EMP001 / admin@corp.local / Password123!
-- Employees: EMP002..EMP006 / Password123!
INSERT INTO `users` (`id`, `employee_code`, `email`, `password_hash`, `role_id`, `is_active`) VALUES
(1, 'EMP001', 'admin@corp.local', '$2y$10$w0uO1C8gM9m.XwP/F3z1x.7t.Sg3n1s9yZ4a6Q/n5/N/J2b8o3x.S', 1, 1),
(2, 'EMP002', 'jane.doe@corp.local', '$2y$10$w0uO1C8gM9m.XwP/F3z1x.7t.Sg3n1s9yZ4a6Q/n5/N/J2b8o3x.S', 2, 1),
(3, 'EMP003', 'john.lee@corp.local', '$2y$10$w0uO1C8gM9m.XwP/F3z1x.7t.Sg3n1s9yZ4a6Q/n5/N/J2b8o3x.S', 2, 1),
(4, 'EMP004', 'sarah.kim@corp.local', '$2y$10$w0uO1C8gM9m.XwP/F3z1x.7t.Sg3n1s9yZ4a6Q/n5/N/J2b8o3x.S', 2, 1),
(5, 'EMP005', 'alex.rivera@corp.local', '$2y$10$w0uO1C8gM9m.XwP/F3z1x.7t.Sg3n1s9yZ4a6Q/n5/N/J2b8o3x.S', 2, 1),
(6, 'EMP006', 'david.chen@corp.local', '$2y$10$w0uO1C8gM9m.XwP/F3z1x.7t.Sg3n1s9yZ4a6Q/n5/N/J2b8o3x.S', 2, 1);

-- Insert Employee Details
INSERT INTO `employees` (`id`, `user_id`, `first_name`, `last_name`, `department_id`, `position`, `phone`, `office_location`, `manager_name`, `hire_date`) VALUES
(1, 1, 'System', 'Admin', 2, 'IT Systems Director', '+1 (555) 010-0001', 'Building B, Office 401', 'Executive Board', '2020-01-15'),
(2, 2, 'Jane', 'Doe', 1, 'HR Manager', '+1 (555) 010-0002', 'Building A, Office 205', 'System Admin', '2021-03-10'),
(3, 3, 'John', 'Lee', 2, 'Senior Security Analyst', '+1 (555) 010-0003', 'Building B, Office 412', 'System Admin', '2021-06-01'),
(4, 4, 'Sarah', 'Kim', 3, 'Finance Officer', '+1 (555) 010-0004', 'Building A, Office 310', 'Jane Doe', '2022-02-14'),
(5, 5, 'Alex', 'Rivera', 4, 'Marketing Lead', '+1 (555) 010-0005', 'Building C, Office 102', 'Jane Doe', '2022-08-20'),
(6, 6, 'David', 'Chen', 5, 'Software Engineer', '+1 (555) 010-0006', 'Building B, Office 504', 'John Lee', '2023-01-09');

-- Insert Announcements
INSERT INTO `announcements` (`id`, `title`, `content`, `author_id`, `is_pinned`) VALUES
(1, 'Welcome to the New Employee Hub Portal', 'We are pleased to introduce our consolidated Employee Hub application. Please explore the directory, update your security settings, and view company documents.', 1, 1),
(2, 'Annual Security Awareness & Code Training', 'All staff are required to complete the Q3 security review. Check the documents portal for the latest policy updates and guidelines.', 3, 0),
(3, 'Building Maintenance Notice - Building B', 'Routine server room cooling maintenance is scheduled for this coming Saturday from 02:00 AM to 06:00 AM. Core services will remain online.', 1, 0);

-- Insert Documents
INSERT INTO `documents` (`id`, `title`, `category`, `filename`, `original_name`, `file_size`, `uploaded_by`, `is_public`) VALUES
(1, 'Employee Code of Conduct 2026', 'HR Policy', 'doc_code_of_conduct.pdf', 'Employee_Code_of_Conduct_2026.pdf', 1048576, 2, 1),
(2, 'IT & Cyber Security Standard Operating Procedures', 'IT Guidelines', 'doc_it_security_sop.pdf', 'IT_Security_SOP.pdf', 2097152, 3, 1),
(3, 'Q2 Financial Reporting & Budget Template', 'Finance Forms', 'doc_q2_finance_template.xlsx', 'Q2_Finance_Template.xlsx', 524288, 4, 1);

-- Insert Audit Logs
INSERT INTO `audit_logs` (`user_id`, `action`, `details`, `ip_address`) VALUES
(1, 'SYSTEM_INIT', 'Employee Hub database schema initialized successfully', '127.0.0.1'),
(1, 'USER_LOGIN', 'Administrator logged into system', '127.0.0.1');
