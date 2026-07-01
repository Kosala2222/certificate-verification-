-- CPSTL Certificate Verification System Database Schema
-- Compatible with MySQL 5.7+ / 8.0+

CREATE DATABASE IF NOT EXISTS `cpstl_certs` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cpstl_certs`;

-- 1. Table: admins
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('Super Admin', 'Admin', 'User') NOT NULL DEFAULT 'User',
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table: trainees
CREATE TABLE IF NOT EXISTS `trainees` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(255) NOT NULL,
  `nic` VARCHAR(20) UNIQUE DEFAULT NULL,
  `passport` VARCHAR(20) UNIQUE DEFAULT NULL,
  `phone` VARCHAR(15) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `password` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_trainee_nic` (`nic`),
  INDEX `idx_trainee_passport` (`passport`),
  INDEX `idx_trainee_name` (`full_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Table: certificates
CREATE TABLE IF NOT EXISTS `certificates` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `certificate_number` VARCHAR(50) NOT NULL UNIQUE,
  `trainee_id` INT NOT NULL,
  `training_program_name` VARCHAR(255) NOT NULL DEFAULT 'Fire and Safety Training Program for Flammable Liquid Transport',
  `training_start_date` DATE NOT NULL,
  `training_end_date` DATE NOT NULL,
  `date_of_issue` DATE NOT NULL,
  `valid_until` DATE NOT NULL,
  `certificate_status` ENUM('Valid', 'Expired', 'Revoked') NOT NULL DEFAULT 'Valid',
  `qr_code_path` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_cert_number` (`certificate_number`),
  INDEX `idx_cert_status` (`certificate_status`),
  CONSTRAINT `fk_certificates_trainees` FOREIGN KEY (`trainee_id`) REFERENCES `trainees` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Table: verification_logs
CREATE TABLE IF NOT EXISTS `verification_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `certificate_number` VARCHAR(50) NOT NULL,
  `date_time_verified` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT NOT NULL,
  `verification_result` ENUM('Valid', 'Expired', 'Invalid') NOT NULL,
  INDEX `idx_log_cert_no` (`certificate_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Table: audit_logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_audit_logs_admins` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =======================================================
-- INSERT SAMPLE DATA
-- =======================================================

-- Default password is 'admin123'
INSERT INTO `admins` (`id`, `username`, `password`, `email`, `full_name`, `role`, `status`) VALUES
(1, 'admin', '$2y$10$mq9Xr07lMJu/xaHLHBEdVOZtLs4wwf/XNH/p7kGD2McXIcxMXy2dW', 'admin@cpstl.lk', 'CPSTL System Administrator', 'Super Admin', 'Active'),
(2, 'manager', '$2y$10$mq9Xr07lMJu/xaHLHBEdVOZtLs4wwf/XNH/p7kGD2McXIcxMXy2dW', 'manager@cpstl.lk', 'Fire & Safety Officer', 'Admin', 'Active'),
(3, 'staff', '$2y$10$mq9Xr07lMJu/xaHLHBEdVOZtLs4wwf/XNH/p7kGD2McXIcxMXy2dW', 'staff@cpstl.lk', 'Safety Registry Clerk', 'User', 'Active');

INSERT INTO `trainees` (`id`, `full_name`, `nic`, `passport`, `phone`, `email`) VALUES
(1, 'Kusal Mendis Silva', '199234509120', NULL, '+94771234567', 'kusal.silva@gmail.com'),
(2, 'Pathum Nissanka Fernando', '199587401344', NULL, '+94719876543', 'pathum.nissanka@gmail.com'),
(3, 'John Doe Smith', NULL, 'N1234567B', '+94761112223', 'johndoe@email.com'),
(4, 'Charith Asalanka Perera', '199723049581', NULL, '+94723334445', 'asalanka@cpstl.lk');

INSERT INTO `certificates` (`id`, `certificate_number`, `trainee_id`, `training_program_name`, `training_start_date`, `training_end_date`, `date_of_issue`, `valid_until`, `certificate_status`, `qr_code_path`) VALUES
(1, 'CPSTL-2026-0001', 1, 'Fire and Safety Training Program for Flammable Liquid Transport', '2026-01-10', '2026-01-12', '2026-01-15', '2028-01-15', 'Valid', 'uploads/qrcodes/CPSTL-2026-0001.png'),
(2, 'CPSTL-2023-0012', 2, 'Fire and Safety Training Program for Flammable Liquid Transport', '2023-05-15', '2023-05-17', '2023-05-20', '2025-05-20', 'Expired', 'uploads/qrcodes/CPSTL-2023-0012.png'),
(3, 'CPSTL-2026-0003', 3, 'Fire and Safety Training Program for Flammable Liquid Transport', '2026-02-20', '2026-02-22', '2026-02-25', '2028-02-25', 'Valid', 'uploads/qrcodes/CPSTL-2026-0003.png'),
(4, 'CPSTL-2025-0045', 4, 'Fire and Safety Training Program for Flammable Liquid Transport', '2025-03-01', '2025-03-03', '2025-03-05', '2027-03-05', 'Revoked', 'uploads/qrcodes/CPSTL-2025-0045.png');

INSERT INTO `verification_logs` (`certificate_number`, `date_time_verified`, `ip_address`, `user_agent`, `verification_result`) VALUES
('CPSTL-2026-0001', '2026-06-11 10:15:30', '192.168.1.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'Valid'),
('CPSTL-2023-0012', '2026-06-11 11:22:00', '203.94.12.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)', 'Expired'),
('CPSTL-INVALID-999', '2026-06-11 12:00:15', '124.43.19.12', 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_5 like Mac OS X)', 'Invalid');

INSERT INTO `audit_logs` (`admin_id`, `action`, `details`, `ip_address`) VALUES
(1, 'Login', 'Administrator logged in successfully', '127.0.0.1'),
(1, 'Create Certificate', 'Created certificate CPSTL-2026-0001 for Kusal Mendis Silva', '127.0.0.1');
