-- =============================================================================
-- Vehicle Factory Jabalpur (VFJ) – Defence Production Management & Monitoring System
-- Database Schema & Seed Data
-- Compatible with: MySQL 8.0+ / MariaDB 10.5+
-- Created for: AVNL | Ministry of Defence | Government of India
-- =============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+05:30";

-- Drop database if exists and create new
DROP DATABASE IF EXISTS `vfj_dpms`;
CREATE DATABASE IF NOT EXISTS `vfj_dpms`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `vfj_dpms`;

-- =============================================================================
-- 1. TABLE: roles
-- =============================================================================
CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_name` VARCHAR(100) NOT NULL,
  `role_code` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `roles` (`id`, `role_name`, `role_code`, `description`) VALUES
(1, 'Administrator', 'ADMIN', 'Full system access with all administrative privileges'),
(2, 'Production Manager', 'PROD_MGR', 'Oversight of all manufacturing, scheduling and departments'),
(3, 'Production Officer', 'PROD_OFF', 'Manages production orders and stages execution'),
(4, 'Quality Officer', 'QUAL_OFF', 'Performs vehicle inspections, reports defects, signs off QC approvals'),
(5, 'Store Officer', 'STORE_OFF', 'Manages raw material inventory, stock levels, suppliers, stock in/out'),
(6, 'Supervisor', 'SUPERVISOR', 'Supervises floor teams, assigns tasks, updates order statuses'),
(7, 'Operator', 'OPERATOR', 'Floor operator, running machines, updating logs'),
(8, 'Viewer', 'VIEWER', 'Read-only access to dashboards and reports');

-- =============================================================================
-- 2. TABLE: permissions
-- =============================================================================
CREATE TABLE `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_code` VARCHAR(100) NOT NULL UNIQUE,
  `description` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `permissions` (`id`, `permission_code`, `description`) VALUES
(1, 'all_privileges', 'All privileges in the system'),
(2, 'view_dashboard', 'Ability to view main dashboard analytics'),
(3, 'manage_vehicles', 'Add, Edit, View, and Delete vehicles'),
(4, 'manage_orders', 'Create and modify production orders'),
(5, 'manage_inventory', 'Manage stock and log supply transactions'),
(6, 'manage_employees', 'Register employees and track attendance'),
(7, 'manage_quality', 'Perform quality inspections and record passes/fails'),
(8, 'manage_machines', 'Monitor and schedule machine maintenance'),
(9, 'view_reports', 'Generate and export production/inventory reports'),
(10, 'manage_users', 'Admin operations: manage system login accounts');

-- =============================================================================
-- 3. TABLE: role_permissions
-- =============================================================================
CREATE TABLE `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin has all privileges
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
-- Production Manager permissions
(2, 2), (2, 3), (2, 4), (2, 5), (2, 6), (2, 7), (2, 8), (2, 9),
-- Production Officer permissions
(3, 2), (3, 3), (3, 4), (3, 7), (3, 8), (3, 9),
-- Quality Officer permissions
(4, 2), (4, 3), (4, 7), (4, 9),
-- Store Officer permissions
(5, 2), (5, 5), (5, 9),
-- Supervisor permissions
(6, 2), (6, 3), (6, 4), (6, 8),
-- Operator permissions
(7, 2), (7, 8),
-- Viewer permissions
(8, 2), (8, 9);

-- =============================================================================
-- 4. TABLE: departments
-- =============================================================================
CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dept_code` VARCHAR(20) NOT NULL UNIQUE,
  `dept_name` VARCHAR(150) NOT NULL,
  `dept_head` VARCHAR(100),
  `contact_email` VARCHAR(100),
  `contact_phone` VARCHAR(20),
  `location` VARCHAR(100),
  `status` ENUM('Active','Inactive') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `departments` (`id`, `dept_code`, `dept_name`, `dept_head`, `contact_email`, `contact_phone`, `location`) VALUES
(1, 'ADMIN', 'Administration', 'Sh. Sanjay Tiwari', 'admin@vfj.gov.in', '0761-2702201', 'HQ Block A'),
(2, 'ASSY', 'Assembly Shop', 'Col. Vikram Bhatia', 'assembly@vfj.gov.in', '0761-2702205', 'Assembly Hall Block D'),
(3, 'BODY', 'Body Shop & Welding', 'Lt. Col. Anil Singh Thakur', 'bodyshop@vfj.gov.in', '0761-2702202', 'Welding Wing Block B'),
(4, 'PAINT', 'Paint Shop', 'Sh. Amit Verma', 'paint@vfj.gov.in', '0761-2702213', 'Paint Hall Block C'),
(5, 'MACH', 'Machine Shop', 'Sh. Pradeep Kumar Jain', 'machineshop@vfj.gov.in', '0761-2702206', 'Industrial Wing Block E'),
(6, 'TEST', 'Testing & Proving Ground', 'Lt. Col. Manoj Pandey', 'testing@vfj.gov.in', '0761-2702207', 'Range Section Block F'),
(7, 'QUAL', 'Quality Control & DQAE', 'Maj. Suresh Verma', 'quality@vfj.gov.in', '0761-2702203', 'Inspection Hub Block C'),
(8, 'STORE', 'Store & Inventory Control', 'Sh. Ramesh Chandra Gupta', 'store@vfj.gov.in', '0761-2702204', 'Central Warehouse Block E'),
(9, 'MAINT', 'Maintenance & Electrical', 'Sh. Deepak Srivastava', 'maintenance@vfj.gov.in', '0761-2702210', 'Utility Hub Block A');

-- =============================================================================
-- 5. TABLE: users
-- =============================================================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `designation` VARCHAR(150),
  `rank_title` VARCHAR(50),
  `employee_id` VARCHAR(30) UNIQUE,
  `email` VARCHAR(100) UNIQUE,
  `phone` VARCHAR(20),
  `department_id` INT UNSIGNED,
  `role_id` INT UNSIGNED NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `last_login` DATETIME,
  `profile_photo` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default users (password is standard bcrypt hash for 'password')
INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `designation`, `rank_title`, `employee_id`, `email`, `phone`, `department_id`, `role_id`) VALUES
(1, 'admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'IT Lead Administrator', 'Mr.', 'VFJ-ADM-01', 'admin@vfj.gov.in', '0761-2702200', 1, 1),
(2, 'prod_mgr', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Col. Rajesh Kumar Sharma', 'General Manager (Production)', 'Col.', 'VFJ-PM-01', 'prodmgr@vfj.gov.in', '0761-2702201', 2, 2),
(3, 'prod_off', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lt. Col. Anil Singh Thakur', 'Production Planning Officer', 'Lt. Col.', 'VFJ-PO-01', 'prodoff@vfj.gov.in', '0761-2702202', 3, 3),
(4, 'qual_off', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maj. Suresh Verma', 'Quality Acceptance Officer', 'Maj.', 'VFJ-QO-01', 'qualoff@vfj.gov.in', '0761-2702203', 7, 4),
(5, 'store_off', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sh. Ramesh Chandra Gupta', 'Stores Officer', 'Sh.', 'VFJ-SO-01', 'storeoff@vfj.gov.in', '0761-2702204', 8, 5),
(6, 'super_01', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sh. Amarjit Singh', 'Assembly Floor Supervisor', 'Sh.', 'VFJ-SV-01', 'super1@vfj.gov.in', '0761-2702211', 2, 6),
(7, 'oper_01', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sh. Amit Mishra', 'CNC Operator', 'Sh.', 'VFJ-OP-01', 'oper1@vfj.gov.in', '0761-2702215', 5, 7),
(8, 'viewer_01', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sh. Rakesh Pandey', 'General Viewer', 'Sh.', 'VFJ-VW-01', 'viewer@vfj.gov.in', '0761-2702299', 1, 8);

-- =============================================================================
-- 6. TABLE: employees
-- =============================================================================
CREATE TABLE `employees` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(30) NOT NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL,
  `photo` VARCHAR(255) DEFAULT NULL,
  `department_id` INT UNSIGNED,
  `designation` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20),
  `email` VARCHAR(100),
  `joining_date` DATE NOT NULL,
  `attendance_status` ENUM('Present','Absent','Leave') DEFAULT 'Present',
  `current_assignment` VARCHAR(255) DEFAULT 'Bench',
  `leave_balance` INT UNSIGNED DEFAULT 30,
  `salary_grade` VARCHAR(20) DEFAULT 'GP-4200',
  `user_id` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('Active','Retired','Suspended') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `employees` (`id`, `employee_code`, `name`, `department_id`, `designation`, `phone`, `email`, `joining_date`, `current_assignment`, `salary_grade`, `user_id`) VALUES
(1, 'EMP-VFJ-001', 'Col. Rajesh Kumar Sharma', 2, 'General Manager', '9425123456', 'prodmgr@vfj.gov.in', '2015-04-12', 'Production Planning Oversight', 'Pay Level 13', 2),
(2, 'EMP-VFJ-002', 'Lt. Col. Anil Singh Thakur', 3, 'Production Officer', '9425123457', 'prodoff@vfj.gov.in', '2017-08-15', 'Body Shop Incharge', 'Pay Level 12', 3),
(3, 'EMP-VFJ-003', 'Maj. Suresh Verma', 7, 'Quality Officer', '9425123458', 'qualoff@vfj.gov.in', '2019-01-20', 'Final Vehicle Testing Trials', 'Pay Level 11', 4),
(4, 'EMP-VFJ-004', 'Sh. Ramesh Chandra Gupta', 8, 'Store Officer', '9893123450', 'storeoff@vfj.gov.in', '2010-05-18', 'Central Stores Management', 'GP-6600', 5),
(5, 'EMP-VFJ-005', 'Sh. Amarjit Singh', 2, 'Floor Supervisor', '9407123451', 'super1@vfj.gov.in', '2012-09-01', 'MBT Turret Assembly Floor', 'GP-4800', 6),
(6, 'EMP-VFJ-006', 'Sh. Amit Mishra', 5, 'Senior CNC Operator', '9826123452', 'oper1@vfj.gov.in', '2018-06-25', 'Heavy Mill Machining', 'GP-4200', 7),
(7, 'EMP-VFJ-007', 'Sh. Vinay Kumar', 3, 'Senior Welder', '9926123453', 'vinay@vfj.gov.in', '2016-10-10', 'Armour Hull Welding', 'GP-4200', NULL),
(8, 'EMP-VFJ-008', 'Sh. Sanjay Sen', 4, 'Spray Painter', '9827123454', 'sanjay@vfj.gov.in', '2020-03-05', 'Camouflage Painting Section', 'GP-2800', NULL);

-- =============================================================================
-- 7. TABLE: vehicle_categories
-- =============================================================================
CREATE TABLE `vehicle_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  `status` ENUM('Active','Inactive') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `vehicle_categories` (`id`, `category_name`, `code`, `description`) VALUES
(1, 'Main Battle Tank', 'MBT', 'Armoured fighting vehicle with direct fire capabilities and heavy protection'),
(2, 'Infantry Combat Vehicle', 'ICV', 'Armoured vehicle designed to transport infantry and provide fire support'),
(3, 'Self-Propelled Artillery', 'SPA', 'Artillery weapon with its own propulsion system, carriage assemblies'),
(4, 'Mine Protected Vehicle', 'MPV', 'Light armored vehicle offering high protection against landmines and IEDs'),
(5, 'Multi Utility Vehicle', 'MUV', 'Logistics and general utility carrier fleet vehicles');

-- =============================================================================
-- 8. TABLE: vehicles
-- =============================================================================
CREATE TABLE `vehicles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_code` VARCHAR(30) NOT NULL UNIQUE,
  `vehicle_name` VARCHAR(150) NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `variant` VARCHAR(100),
  `chassis_number` VARCHAR(100) NOT NULL UNIQUE,
  `engine_number` VARCHAR(100) NOT NULL UNIQUE,
  `registration_number` VARCHAR(50) UNIQUE,
  `manufacturing_batch` VARCHAR(50),
  `production_date` DATE DEFAULT NULL,
  `delivery_date` DATE DEFAULT NULL,
  `current_stage` ENUM('Planning','Material Allocation','Assembly','Welding','Painting','Testing','Inspection','Approval','Dispatch') DEFAULT 'Planning',
  `status` ENUM('In Production','Ready','Delivered','Rejected') DEFAULT 'In Production',
  `assigned_supervisor_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`category_id`) REFERENCES `vehicle_categories`(`id`),
  FOREIGN KEY (`assigned_supervisor_id`) REFERENCES `employees`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `vehicles` (`id`, `vehicle_code`, `vehicle_name`, `category_id`, `variant`, `chassis_number`, `engine_number`, `registration_number`, `manufacturing_batch`, `current_stage`, `status`, `assigned_supervisor_id`) VALUES
(1, 'VFJ-T90-001', 'T-90S Bhishma', 1, 'Mark IV', 'MBT-CH-90011', 'ENG-T90-99011', 'BA-2024-T90-01', 'Batch-IV/2024', 'Inspection', 'In Production', 5),
(2, 'VFJ-BMP-021', 'BMP-II Sarath', 2, 'Sarath Mk.III', 'BMP-CH-20021', 'ENG-BMP-22021', 'BA-2024-BMP-21', 'Series-01/2024', 'Assembly', 'In Production', 5),
(3, 'VFJ-ATAGS-08', 'ATAGS Gun Carriage', 3, 'Carriage Mk.II', 'ATAGS-CH-8008', 'ENG-ATAGS-8808', 'BA-2024-ATG-08', 'Batch-01/2023', 'Testing', 'In Production', 5),
(4, 'VFJ-CAMEL-15', 'Camel 6x6 MPV', 4, 'Standard V-Hull', 'MPV-CH-60015', 'ENG-MPV-66015', 'BA-2024-MPV-15', 'Batch-01/2023', 'Painting', 'In Production', 5),
(5, 'VFJ-STLN-50', 'Stallion MUV', 5, 'Long Wheel Base', 'STLN-CH-50050', 'ENG-STLN-55050', 'BA-2024-STLN-50', 'Batch-02/2023', 'Approval', 'Ready', 5);

-- =============================================================================
-- 9. TABLE: production_orders
-- =============================================================================
CREATE TABLE `production_orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `vehicle_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `priority` ENUM('Critical','High','Medium','Low') DEFAULT 'Medium',
  `start_date` DATE NOT NULL,
  `expected_completion` DATE NOT NULL,
  `actual_completion` DATE DEFAULT NULL,
  `status` ENUM('Pending','Planning','In Progress','Suspended','Completed') DEFAULT 'Pending',
  `supervisor_id` INT UNSIGNED,
  `remarks` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`id`),
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`supervisor_id`) REFERENCES `employees`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `production_orders` (`id`, `order_number`, `vehicle_id`, `department_id`, `quantity`, `priority`, `start_date`, `expected_completion`, `status`, `supervisor_id`) VALUES
(1, 'ORD-2024-T90-04', 1, 2, 22, 'Critical', '2024-04-01', '2026-03-31', 'In Progress', 5),
(2, 'ORD-2024-BMP-01', 2, 2, 40, 'High', '2024-06-01', '2026-05-31', 'In Progress', 5),
(3, 'ORD-2023-ATG-01', 3, 2, 18, 'High', '2023-07-01', '2025-06-30', 'In Progress', 5),
(4, 'ORD-2023-MPV-01', 4, 3, 30, 'High', '2023-04-01', '2025-03-31', 'In Progress', 5),
(5, 'ORD-2023-STLN-02', 5, 2, 60, 'Medium', '2023-10-01', '2025-09-30', 'Completed', 5);

-- =============================================================================
-- 10. TABLE: production_order_items
-- =============================================================================
CREATE TABLE `production_order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `vehicle_item_code` VARCHAR(50) NOT NULL UNIQUE,
  `serial_number` VARCHAR(30) NOT NULL,
  `current_stage` ENUM('Planning','Material Allocation','Assembly','Welding','Painting','Testing','Inspection','Approval','Dispatch') DEFAULT 'Planning',
  `status` ENUM('Active','Hold','Scrapped','Completed') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`order_id`) REFERENCES `production_orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `production_order_items` (`id`, `order_id`, `vehicle_item_code`, `serial_number`, `current_stage`, `status`) VALUES
(1, 1, 'VFJ-T90-B04-01', 'SN-T90S-001', 'Inspection', 'Active'),
(2, 1, 'VFJ-T90-B04-02', 'SN-T90S-002', 'Assembly', 'Active'),
(3, 2, 'VFJ-BMP-S01-01', 'SN-BMP2-001', 'Assembly', 'Active'),
(4, 4, 'VFJ-MPV-B01-01', 'SN-MPV6-001', 'Painting', 'Active'),
(5, 5, 'VFJ-STLN-B02-01', 'SN-STLN-001', 'Dispatch', 'Completed');

-- =============================================================================
-- 11. TABLE: production_stages
-- =============================================================================
CREATE TABLE `production_stages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `stage_name` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT,
  `sequence_order` INT UNSIGNED NOT NULL,
  `status` ENUM('Active','Inactive') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `production_stages` (`id`, `stage_name`, `description`, `sequence_order`) VALUES
(1, 'Planning', 'Pre-production project design and resource scheduling approvals', 1),
(2, 'Material Allocation', 'Sourcing steel plates, engines, transmissions from stores inventory', 2),
(3, 'Welding', 'Structural welding of chassis and high-strength hulls', 3),
(4, 'Assembly', 'Integration of engines, gearboxes, electrical boards, and suspensions', 4),
(5, 'Painting', 'Applying anti-corrosion primer and multi-terrain camouflage patterns', 5),
(6, 'Testing', 'Dynamic track test, engine run-in trials, and component calibration', 6),
(7, 'Inspection', 'Official DQAE inspection check and QA certifications validation', 7),
(8, 'Approval', 'Command sign-off and final sanction approval from the GM office', 8),
(9, 'Dispatch', 'Final shipment log release and military transit routing to logistics depot', 9);

-- =============================================================================
-- 12. TABLE: production_logs
-- =============================================================================
CREATE TABLE `production_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `vehicle_id` INT UNSIGNED NOT NULL,
  `stage_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(50) DEFAULT 'Success',
  `details` TEXT,
  `operator_id` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`order_id`) REFERENCES `production_orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`stage_id`) REFERENCES `production_stages`(`id`),
  FOREIGN KEY (`operator_id`) REFERENCES `employees`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `production_logs` (`id`, `order_id`, `vehicle_id`, `stage_id`, `status`, `details`, `operator_id`) VALUES
(1, 1, 1, 1, 'Completed', 'Project planning approved. 22 units sanctioned.', 1),
(2, 1, 1, 2, 'Completed', 'Steel plate panels and engine assemblies allocated from central stores.', 4),
(3, 1, 1, 3, 'Completed', 'Hull structural welding successfully concluded and passed testing.', 7),
(4, 1, 1, 4, 'Completed', 'V92S2 engine integrated, transmission mounted to assembly line.', 5),
(5, 1, 1, 5, 'Completed', 'Combat camouflage spray paint applied. Dried and verified under UV.', 8),
(6, 1, 1, 6, 'Completed', 'Track and system trials completed. Dynamometer tests cleared.', 2);

-- =============================================================================
-- 13. TABLE: suppliers
-- =============================================================================
CREATE TABLE `suppliers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_name` VARCHAR(150) NOT NULL UNIQUE,
  `contact_name` VARCHAR(100),
  `email` VARCHAR(100),
  `phone` VARCHAR(20),
  `address` TEXT,
  `status` ENUM('Active','Blacklisted','Inactive') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `suppliers` (`id`, `supplier_name`, `contact_name`, `email`, `phone`, `address`) VALUES
(1, 'Steel Authority of India (SAIL)', 'Sh. Rajan Pillai', 'gov.support@sail.co.in', '011-22441122', 'Lodhi Road, New Delhi'),
(2, 'Ordnance Factory Medak (OFMK)', 'Lt. Col. P. C. Das', 'mktg@ofmk.gov.in', '08455-238201', 'Yeddumailaram, Telangana'),
(3, 'Bharat Electronics Limited (BEL)', 'Dr. Sunita Sen', 'bel.support@bel.co.in', '080-25013000', 'Outer Ring Road, Bengaluru'),
(4, 'Ashok Leyland Defence Systems', 'Sh. Vikram Shah', 'defence@ashokleyland.com', '044-22201010', 'Sardar Patel Road, Chennai'),
(5, 'BEML Limited', 'Sh. G. K. Raju', 'beml@beml.co.in', '080-22224458', 'Unity Buildings, Bengaluru');

-- =============================================================================
-- 14. TABLE: inventory
-- =============================================================================
CREATE TABLE `inventory` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_name` VARCHAR(150) NOT NULL,
  `item_code` VARCHAR(50) NOT NULL UNIQUE,
  `category` ENUM('Steel Plates','Aluminium Ingots','Engines','Transmissions','Batteries','Tyres','Hydraulic Parts','Electrical Panels','Fasteners','Paints','Lubricants','Tools') NOT NULL,
  `quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `unit` VARCHAR(20) DEFAULT 'units',
  `min_stock` DECIMAL(12,2) NOT NULL DEFAULT 5.00,
  `max_stock` DECIMAL(12,2) NOT NULL DEFAULT 500.00,
  `bin_location` VARCHAR(50),
  `status` ENUM('In Stock','Low Stock','Out of Stock') DEFAULT 'In Stock',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `inventory` (`id`, `item_name`, `item_code`, `category`, `quantity`, `unit`, `min_stock`, `max_stock`, `bin_location`, `status`) VALUES
(1, 'Armour Grade Steel Plates 20mm', 'INV-STL-20', 'Steel Plates', 150.00, 'tons', 20.00, 500.00, 'Yard-A1', 'In Stock'),
(2, 'V-92S2 Diesel Engine 1000HP', 'INV-ENG-V92', 'Engines', 4.00, 'units', 5.00, 50.00, 'Bldg-5B', 'Low Stock'),
(3, 'Automatic Transmission BMP-2', 'INV-TRA-BMP', 'Transmissions', 18.00, 'units', 10.00, 100.00, 'Bldg-5C', 'In Stock'),
(4, 'Heavy Duty Armoured Tyres 14.00R20', 'INV-TYR-R20', 'Tyres', 12.00, 'units', 24.00, 200.00, 'Yard-D3', 'Low Stock'),
(5, 'Military Hydraulic Actuators 50T', 'INV-HYD-50', 'Hydraulic Parts', 35.00, 'units', 15.00, 120.00, 'Row-12B', 'In Stock'),
(6, 'Combat Camouflage Paint Olive Green', 'INV-PNT-OG', 'Paints', 420.00, 'liters', 100.00, 2000.00, 'Chem-Store', 'In Stock'),
(7, 'Engine Lubricant 15W40', 'INV-LUB-15W', 'Lubricants', 850.00, 'liters', 200.00, 5000.00, 'Chem-Store', 'In Stock');

-- =============================================================================
-- 15. TABLE: inventory_transactions
-- =============================================================================
CREATE TABLE `inventory_transactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_id` INT UNSIGNED NOT NULL,
  `type` ENUM('Stock In','Stock Out') NOT NULL,
  `quantity` DECIMAL(12,2) NOT NULL,
  `reference_no` VARCHAR(100),
  `remarks` TEXT,
  `transaction_date` DATETIME NOT NULL,
  `user_id` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`inventory_id`) REFERENCES `inventory`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `inventory_transactions` (`id`, `inventory_id`, `type`, `quantity`, `reference_no`, `remarks`, `transaction_date`, `user_id`) VALUES
(1, 1, 'Stock In', 50.00, 'PO-SAIL-901', 'Received structural grade steel batch.', '2026-06-15 10:30:00', 5),
(2, 2, 'Stock Out', 2.00, 'MR-T90-004', 'Issued engines to assembly floor line A1.', '2026-06-20 14:15:00', 5),
(3, 4, 'Stock Out', 6.00, 'MR-MPV-015', 'Issued heavy duty tyres to wheel assembly unit.', '2026-06-25 09:00:00', 5);

-- =============================================================================
-- 16. TABLE: machines
-- =============================================================================
CREATE TABLE `machines` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `machine_code` VARCHAR(50) NOT NULL UNIQUE,
  `machine_name` VARCHAR(150) NOT NULL,
  `department_id` INT UNSIGNED,
  `running_status` ENUM('Online','Offline','Maintenance','Failure') DEFAULT 'Offline',
  `working_hours` DECIMAL(10,2) DEFAULT 0.00,
  `downtime` DECIMAL(10,2) DEFAULT 0.00,
  `maintenance_schedule` DATE DEFAULT NULL,
  `efficiency` TINYINT UNSIGNED DEFAULT 100,
  `operator_id` INT UNSIGNED,
  `health_status` ENUM('Good','Fair','Critical') DEFAULT 'Good',
  `status` ENUM('Active','Scrapped') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`operator_id`) REFERENCES `employees`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `machines` (`id`, `machine_code`, `machine_name`, `department_id`, `running_status`, `working_hours`, `downtime`, `maintenance_schedule`, `efficiency`, `operator_id`, `health_status`) VALUES
(1, 'CNC-M01', 'Heavy CNC Boring Mill M-01', 5, 'Online', 1250.50, 42.00, '2026-07-15', 92, 6, 'Good'),
(2, 'WLD-ROB-02', 'Robotic Welding Arm W-02', 3, 'Online', 850.25, 12.50, '2026-07-20', 98, 7, 'Good'),
(3, 'HYD-PRS-05', '500T Hydraulic Press P-05', 5, 'Maintenance', 2340.00, 180.00, '2026-06-28', 75, 6, 'Fair'),
(4, 'PNT-BTH-01', 'Automated Camouflage Spray Cabin', 4, 'Offline', 450.10, 8.00, '2026-08-01', 94, 8, 'Good');

-- =============================================================================
-- 17. TABLE: machine_logs
-- =============================================================================
CREATE TABLE `machine_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `machine_id` INT UNSIGNED NOT NULL,
  `event_type` ENUM('Startup','Shutdown','Maintenance','Failure','Efficiency Log') NOT NULL,
  `details` TEXT,
  `downtime_minutes` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`machine_id`) REFERENCES `machines`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `machine_logs` (`id`, `machine_id`, `event_type`, `details`, `downtime_minutes`) VALUES
(1, 3, 'Maintenance', 'Routine replacement of hydraulic valve lines.', 180),
(2, 1, 'Efficiency Log', 'Mill run achieved 92% efficiency rating on turret blocks.', 0),
(3, 2, 'Startup', 'Welding unit initialization and electrode verification completed.', 0);

-- =============================================================================
-- 18. TABLE: quality_control
-- =============================================================================
CREATE TABLE `quality_control` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inspection_number` VARCHAR(50) NOT NULL UNIQUE,
  `order_id` INT UNSIGNED NOT NULL,
  `inspector_id` INT UNSIGNED,
  `inspection_date` DATE NOT NULL,
  `result` ENUM('Passed','Failed','Pending') DEFAULT 'Pending',
  `remarks` TEXT,
  `status` ENUM('Active','Closed') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`order_id`) REFERENCES `production_orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`inspector_id`) REFERENCES `employees`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `quality_control` (`id`, `inspection_number`, `order_id`, `inspector_id`, `inspection_date`, `result`, `remarks`) VALUES
(1, 'QC-2026-T90-01', 1, 3, '2026-06-25', 'Passed', 'Completed detailed hull clearance. Ultrasonics passed.'),
(2, 'QC-2026-BMP-05', 2, 3, '2026-06-27', 'Pending', 'Scheduled track test inspection tomorrow.');

-- =============================================================================
-- 19. TABLE: vehicle_inspections
-- =============================================================================
CREATE TABLE `vehicle_inspections` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_id` INT UNSIGNED NOT NULL,
  `inspector_id` INT UNSIGNED,
  `inspection_date` DATE NOT NULL,
  `defects` TEXT,
  `result` ENUM('Passed','Failed','Conditional') NOT NULL,
  `corrective_action` TEXT,
  `approval_status` ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
  `digital_signature` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`inspector_id`) REFERENCES `employees`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `vehicle_inspections` (`id`, `vehicle_id`, `inspector_id`, `inspection_date`, `defects`, `result`, `corrective_action`, `approval_status`, `digital_signature`) VALUES
(1, 1, 3, '2026-06-28', 'Minor scratch on left side skirt paint.', 'Passed', 'Touch-up paint to be applied during final finishing stage.', 'Approved', 'Maj. Suresh Verma [IP-30312]'),
(2, 4, 3, '2026-06-29', 'Rear hatch rubber seal alignment deviation.', 'Failed', 'Replace rubber gasket and test for moisture entry.', 'Pending', NULL);

-- =============================================================================
-- 20. TABLE: attendance
-- =============================================================================
CREATE TABLE `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `date` DATE NOT NULL,
  `status` ENUM('Present','Absent','Leave') NOT NULL,
  `clock_in` TIME DEFAULT NULL,
  `clock_out` TIME DEFAULT NULL,
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_date_unique` (`employee_id`, `date`),
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `attendance` (`id`, `employee_id`, `date`, `status`, `clock_in`, `clock_out`) VALUES
(1, 1, '2026-06-30', 'Present', '08:45:00', '17:30:00'),
(2, 2, '2026-06-30', 'Present', '08:50:00', '17:15:00'),
(3, 3, '2026-06-30', 'Present', '09:00:00', '17:30:00'),
(4, 4, '2026-06-30', 'Present', '08:30:00', '17:00:00'),
(5, 5, '2026-06-30', 'Present', '08:00:00', '16:30:00'),
(6, 6, '2026-06-30', 'Present', '07:55:00', '16:00:00'),
(7, 7, '2026-06-30', 'Present', '07:50:00', '16:00:00'),
(8, 8, '2026-06-30', 'Leave', NULL, NULL);

-- =============================================================================
-- 21. TABLE: notifications
-- =============================================================================
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` ENUM('Low Stock','Production Delay','Machine Failure','Rejected Vehicles','Pending Inspection','Info') DEFAULT 'Info',
  `title` VARCHAR(250) NOT NULL,
  `message` TEXT,
  `recipient_role` VARCHAR(50) DEFAULT 'ALL',
  `recipient_user_id` INT UNSIGNED DEFAULT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `priority` ENUM('High','Medium','Low') DEFAULT 'Medium',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`recipient_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `notifications` (`id`, `type`, `title`, `message`, `recipient_role`, `recipient_user_id`, `priority`) VALUES
(1, 'Low Stock', 'Critical Shortage: V-92S2 Engines', 'Stock levels for T-90S vehicle engines are below minimum threshold safety levels (Available: 4).', 'STORE_OFF', NULL, 'High'),
(2, 'Machine Failure', 'Machine Outage: Hydraulic Press P-05', '500T Hydraulic press in Machine Shop reports maintenance scheduling needed.', 'ADMIN', NULL, 'Medium'),
(3, 'Pending Inspection', 'Quality Clearance Required: BMP-II', 'Batch Series-01 assembly complete. Quality validation check pending inspection clearance.', 'QUAL_OFF', NULL, 'High'),
(4, 'Rejected Vehicles', 'Quality Fail: Camel 6x6 MPV', 'Chassis MPV-CH-60015 has failed waterproofing and hull testing under quality inspections.', 'PROD_MGR', NULL, 'High');

-- =============================================================================
-- 22. TABLE: reports
-- =============================================================================
CREATE TABLE `reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_name` VARCHAR(250) NOT NULL,
  `type` ENUM('Daily Production','Weekly Production','Monthly Production','Inventory Report','Machine Performance','Quality Report') NOT NULL,
  `generated_by` INT UNSIGNED,
  `file_path` VARCHAR(500) DEFAULT NULL,
  `format` ENUM('PDF','Excel','CSV') DEFAULT 'PDF',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`generated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `reports` (`id`, `report_name`, `type`, `generated_by`, `format`) VALUES
(1, 'Daily Production Review - 30 Jun 2026', 'Daily Production', 2, 'PDF'),
(2, 'Monthly Inventory Auditing Report - Jun 2026', 'Inventory Report', 5, 'Excel'),
(3, 'DQAE Quality Acceptance Trials Batch Summary', 'Quality Report', 4, 'PDF');

-- =============================================================================
-- 23. TABLE: audit_logs
-- =============================================================================
CREATE TABLE `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED,
  `action` VARCHAR(100) NOT NULL,
  `module` VARCHAR(50),
  `record_id` INT UNSIGNED DEFAULT NULL,
  `description` TEXT,
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `record_id`, `description`, `ip_address`) VALUES
(1, 1, 'LOGIN', 'Authentication', NULL, 'User admin logged in successfully from secure terminal', '192.168.1.10'),
(2, 2, 'UPDATE', 'Production', 1, 'Updated T-90S production progress logs', '192.168.1.12'),
(3, 5, 'STOCK_OUT', 'Inventory', 4, 'Issued Tyres INV-TYR-R20 for Camel MPV construction', '192.168.1.15'),
(4, 4, 'INSPECT', 'Quality', 1, 'Signed vehicle inspection for VFJ-T90-001', '192.168.1.18');

-- =============================================================================
-- 24. TABLE: settings
-- =============================================================================
CREATE TABLE `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `category` VARCHAR(50) DEFAULT 'System',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `category`) VALUES
(1, 'site_title', 'Vehicle Factory Jabalpur - Defence Production Management', 'General'),
(2, 'system_mode', 'Operational', 'System'),
(3, 'auto_refresh_rate', '30', 'Interface'),
(4, 'encryption_key', 'vfj_security_token_#2026', 'Security'),
(5, 'backup_frequency', 'Daily', 'Database');

-- =============================================================================
-- 25. TABLE: sessions
-- =============================================================================
CREATE TABLE `sessions` (
  `id` VARCHAR(255) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `last_activity` INT UNSIGNED NOT NULL,
  `payload` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
