-- ====================================================================
-- Web-Based Attendance Monitoring System with Automated DTR Generation
-- for Student Assistants (Computer Lab, CPSC)
-- Database Schema: sa_attendance_db
-- ====================================================================

CREATE DATABASE IF NOT EXISTS `sa_attendance_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sa_attendance_db`;

-- 1. Table: users
DROP TABLE IF EXISTS `attendance_records`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `user_id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` VARCHAR(50) NULL UNIQUE,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `course_year` VARCHAR(100) DEFAULT 'BSIT',
    `role` ENUM('admin', 'sa') DEFAULT 'sa',
    `status` ENUM('pending', 'approved', 'rejected', 'terminated') DEFAULT 'pending',
    `lab_assigned` VARCHAR(100) DEFAULT 'Computer Laboratory (Main)',
    `approved_at` DATETIME NULL,
    `approved_by` INT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table: attendance_records
CREATE TABLE `attendance_records` (
    `record_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `date` DATE NOT NULL,
    `clock_in_time` TIME NOT NULL,
    `clock_out_time` TIME NULL,
    `session_type` ENUM('AM', 'PM') NOT NULL,
    `status` ENUM('present', 'late', 'absent') DEFAULT 'present',
    `total_minutes` INT DEFAULT 0,
    `auto_closed` TINYINT(1) DEFAULT 0,
    `admin_edited` TINYINT(1) DEFAULT 0,
    `edited_by` INT NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (`user_id`),
    INDEX (`date`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table: system_settings
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
    `setting_id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table: audit_logs
CREATE TABLE `audit_logs` (
    `log_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ====================================================================
-- SEED INITIAL DATA
-- ====================================================================

-- System Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('college_name', 'Camiguin Polytechnic State College'),
('campus_name', 'Main Campus, Balbagon, Mambajao, Camiguin'),
('lab_name', 'Computer Laboratory (CPSC)'),
('lab_supervisor', 'Engr. Laboratory In-Charge'),
('lab_supervisor_title', 'Computer Laboratory Supervisor'),
('required_monthly_hours', '100'),
('am_start', '08:00'),
('am_end', '12:00'),
('pm_start', '13:00'),
('pm_end', '17:00');

-- Default Admin (Password: admin123 -> bcrypt)
INSERT INTO `users` (`user_id`, `student_id`, `username`, `password`, `full_name`, `email`, `course_year`, `role`, `status`, `lab_assigned`) VALUES
(1, 'ADMIN-001', 'admin', '$2y$10$eE0G9e49r0n0s6y0oP5I9.qHj9uDqTfZ1bBfC9yDq.3t89eZc2Psm', 'Lab Administrator', 'admin@cpsc.edu.ph', 'Faculty/Staff', 'admin', 'approved', 'Computer Laboratory');

-- Sample Approved Student Assistants (Password: pass123 -> bcrypt)
INSERT INTO `users` (`user_id`, `student_id`, `username`, `password`, `full_name`, `email`, `course_year`, `role`, `status`, `lab_assigned`, `approved_at`, `approved_by`) VALUES
(2, '2023-CPSC-1001', 'sa_jesriel', '$2y$10$vOiq84z1bUaE9iV7Fz1Z9e8Y6cRz7eP8yW8m9z1oQz0y1A2b3C4D.', 'Jesriel Lorijas', 'jesriel.lorijas@cpsc.edu.ph', 'BSIT 3rd Year', 'sa', 'approved', 'Computer Laboratory (Main)', NOW(), 1),
(3, '2023-CPSC-1002', 'sa_maria', '$2y$10$vOiq84z1bUaE9iV7Fz1Z9e8Y6cRz7eP8yW8m9z1oQz0y1A2b3C4D.', 'Maria Santos', 'maria.santos@cpsc.edu.ph', 'BSCS 2nd Year', 'sa', 'approved', 'Computer Laboratory (Main)', NOW(), 1);

-- Sample Pending Student Assistant (Password: pass123)
INSERT INTO `users` (`user_id`, `student_id`, `username`, `password`, `full_name`, `email`, `course_year`, `role`, `status`, `lab_assigned`) VALUES
(4, '2024-CPSC-1044', 'sa_mark', '$2y$10$vOiq84z1bUaE9iV7Fz1Z9e8Y6cRz7eP8yW8m9z1oQz0y1A2b3C4D.', 'Mark Anthony Bautista', 'mark.bautista@cpsc.edu.ph', 'BSIT 1st Year', 'sa', 'pending', 'Computer Laboratory (Main)');
