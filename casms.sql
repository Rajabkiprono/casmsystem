-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 28, 2026 at 06:07 AM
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
-- Database: `casms`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `booking_number` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `mechanic_id` int(11) DEFAULT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `status` enum('pending','confirmed','in_progress','completed','cancelled') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `estimated_cost` decimal(10,2) DEFAULT NULL,
  `actual_cost` decimal(10,2) DEFAULT NULL,
  `payment_status` enum('pending','paid','refunded') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `booking_number`, `user_id`, `vehicle_id`, `service_id`, `mechanic_id`, `appointment_date`, `appointment_time`, `status`, `notes`, `estimated_cost`, `actual_cost`, `payment_status`, `created_at`, `updated_at`) VALUES
(1, '', 13, 4, 13, 11, '0000-00-00', '00:00:00', '', '', NULL, NULL, 'pending', '2026-03-13 23:09:00', '2026-02-27 07:19:22'),
(3, 'BK-20260227-1748', 13, 4, 4, 11, '2026-02-27', '08:12:13', '', '', 2000.00, NULL, 'pending', '2026-02-27 07:12:13', '2026-02-27 12:56:27'),
(4, 'BK-20260227-6909', 13, 4, 29, NULL, '2026-02-28', '03:17:00', 'completed', '', 6000.00, NULL, 'pending', '2026-02-27 07:12:42', '2026-02-27 07:40:42'),
(5, 'BK-20260227-4413', 13, 4, 6, 11, '2026-03-14', '22:19:00', '', '', 5500.00, NULL, 'pending', '2026-02-27 14:15:51', '2026-02-27 15:14:46'),
(6, 'BK-20260227-3893', 13, 4, 9, 11, '2026-03-06', '23:07:00', '', '', 15000.00, NULL, 'pending', '2026-02-27 15:07:35', '2026-02-27 15:14:25'),
(7, 'BK-20260227-3059', 13, 4, 4, 11, '2026-03-06', '10:30:00', '', '', 2000.00, NULL, 'pending', '2026-02-27 15:27:50', '2026-02-27 15:28:40'),
(8, 'BK-20260228-2542', 13, 4, 10, 15, '2026-03-10', '09:59:00', 'completed', '', 25000.00, NULL, 'pending', '2026-02-28 03:56:17', '2026-02-28 04:38:35'),
(9, 'BK-20260228-4063', 13, 4, 25, 15, '2026-03-01', '09:58:00', '', '', 2500.00, NULL, 'pending', '2026-02-28 03:56:44', '2026-02-28 03:58:08'),
(10, 'BK-20260228-5188', 13, 4, 2, 15, '2026-03-19', '09:07:00', '', '', 4500.00, NULL, 'pending', '2026-02-28 04:07:39', '2026-02-28 04:37:19'),
(11, 'BK-20260228-6903', 13, 4, 13, 15, '2026-03-20', '11:41:00', '', '', 6500.00, NULL, 'pending', '2026-02-28 04:41:13', '2026-02-28 04:43:19'),
(12, 'BK-20260228-3267', 13, 4, 4, 15, '2026-03-28', '09:41:00', '', '', 2000.00, NULL, 'pending', '2026-02-28 04:41:31', '2026-02-28 04:42:19'),
(13, 'BK-20260228-9878', 13, 4, 4, 15, '2026-03-04', '10:45:00', '', '', 2000.00, NULL, 'pending', '2026-02-28 04:45:19', '2026-02-28 04:45:44'),
(14, 'BK-20260228-8387', 14, 5, 4, 15, '2026-03-26', '11:00:00', 'completed', '', 2000.00, NULL, 'pending', '2026-02-28 05:00:39', '2026-02-28 05:03:17'),
(15, 'BK-20260228-3877', 14, 5, 4, 15, '2026-03-28', '09:02:00', '', '', 2000.00, NULL, 'pending', '2026-02-28 05:01:04', '2026-02-28 05:01:37');

-- --------------------------------------------------------

--
-- Table structure for table `emergency_bookings`
--

CREATE TABLE `emergency_bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `emergency_type` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `location_name` varchar(255) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','dispatched','arrived','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `emergency_bookings`
--

INSERT INTO `emergency_bookings` (`id`, `user_id`, `vehicle_id`, `emergency_type`, `description`, `latitude`, `longitude`, `location_name`, `photo_path`, `status`, `created_at`, `updated_at`) VALUES
(1, 13, 4, 'accident', 'issue', 0.00000000, 0.00000000, '', '', 'pending', '2026-02-27 14:41:43', '2026-02-27 14:41:43');

-- --------------------------------------------------------

--
-- Table structure for table `emergency_requests`
--

CREATE TABLE `emergency_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `location` text NOT NULL,
  `issue_type` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','dispatched','en_route','arrived','completed','cancelled') DEFAULT 'pending',
  `assigned_mechanic_id` int(11) DEFAULT NULL,
  `estimated_arrival` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `invoice_number` varchar(20) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `tax` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','card','mpesa','bank') DEFAULT 'cash',
  `payment_reference` varchar(100) DEFAULT NULL,
  `status` enum('draft','sent','paid','overdue','cancelled') DEFAULT 'draft',
  `due_date` date DEFAULT NULL,
  `paid_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `invoice_number`, `booking_id`, `user_id`, `subtotal`, `tax`, `discount`, `total`, `payment_method`, `payment_reference`, `status`, `due_date`, `paid_date`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'INV-20260227-1694', 1, 13, 50000.00, 50.00, 100.00, 49950.00, 'mpesa', 'dsfghfd', 'paid', '2026-03-06', '2026-02-28 07:27:56', '', '2026-02-27 07:19:53', '2026-02-28 04:27:56'),
(2, 'INV-20260227-2077', 3, 13, 50000.00, 70.00, 0.00, 50070.00, 'cash', 'bjhjjh', 'paid', '2026-03-06', '2026-02-28 07:40:09', '', '2026-02-27 15:13:53', '2026-02-28 04:40:09'),
(3, 'INV-20260228-7808', 8, 13, 50000.00, 0.00, 0.00, 50000.00, 'cash', 're4dfyu', 'paid', '2026-03-07', '2026-02-28 07:39:51', '', '2026-02-28 04:39:27', '2026-02-28 04:39:51'),
(4, 'INV-20260228-4974', 14, 14, 50000.00, 0.00, 0.00, 50000.00, 'cash', 'bjhjjhjihjnh', 'paid', '2026-03-07', '2026-02-28 08:04:55', '', '2026-02-28 05:04:29', '2026-02-28 05:04:55');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('info','success','warning','emergency') DEFAULT 'info',
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `role` enum('admin','finance','mechanic','user') NOT NULL,
  `permission` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `role`, `permission`, `created_at`) VALUES
(1, 'admin', 'dashboard.view', '2026-02-26 13:15:03'),
(2, 'admin', 'users.manage', '2026-02-26 13:15:03'),
(3, 'admin', 'vehicles.view_all', '2026-02-26 13:15:03'),
(4, 'admin', 'vehicles.manage_all', '2026-02-26 13:15:03'),
(5, 'admin', 'services.manage', '2026-02-26 13:15:03'),
(6, 'admin', 'bookings.view_all', '2026-02-26 13:15:03'),
(7, 'admin', 'bookings.manage', '2026-02-26 13:15:03'),
(8, 'admin', 'finance.view_all', '2026-02-26 13:15:03'),
(9, 'admin', 'reports.generate', '2026-02-26 13:15:03'),
(10, 'admin', 'settings.manage', '2026-02-26 13:15:03'),
(11, 'admin', 'notifications.manage', '2026-02-26 13:15:03'),
(12, 'admin', 'spare_parts.manage', '2026-02-26 13:15:03'),
(13, 'admin', 'mechanics.manage', '2026-02-26 13:15:03'),
(14, 'admin', 'invoices.manage', '2026-02-26 13:15:03'),
(15, 'admin', 'transactions.view_all', '2026-02-26 13:15:03'),
(16, 'finance', 'dashboard.view', '2026-02-26 13:15:03'),
(17, 'finance', 'finance.dashboard', '2026-02-26 13:15:03'),
(18, 'finance', 'transactions.view', '2026-02-26 13:15:03'),
(19, 'finance', 'transactions.create', '2026-02-26 13:15:03'),
(20, 'finance', 'invoices.manage', '2026-02-26 13:15:03'),
(21, 'finance', 'payments.process', '2026-02-26 13:15:03'),
(22, 'finance', 'reports.financial', '2026-02-26 13:15:03'),
(23, 'finance', 'bookings.view_all', '2026-02-26 13:15:03'),
(24, 'finance', 'expenses.manage', '2026-02-26 13:15:03'),
(25, 'finance', 'revenue.view', '2026-02-26 13:15:03'),
(26, 'mechanic', 'dashboard.view', '2026-02-26 13:15:03'),
(27, 'mechanic', 'mechanic.dashboard', '2026-02-26 13:15:03'),
(28, 'mechanic', 'services.view_assigned', '2026-02-26 13:15:03'),
(29, 'mechanic', 'services.update_status', '2026-02-26 13:15:03'),
(30, 'mechanic', 'services.add_notes', '2026-02-26 13:15:03'),
(31, 'mechanic', 'spare_parts.view', '2026-02-26 13:15:03'),
(32, 'mechanic', 'spare_parts.request', '2026-02-26 13:15:03'),
(33, 'mechanic', 'vehicles.view_details', '2026-02-26 13:15:03'),
(34, 'mechanic', 'service_history.view_assigned', '2026-02-26 13:15:03'),
(35, 'user', 'dashboard.view', '2026-02-26 13:15:03'),
(36, 'user', 'vehicles.manage_own', '2026-02-26 13:15:03'),
(37, 'user', 'services.view', '2026-02-26 13:15:03'),
(38, 'user', 'services.book', '2026-02-26 13:15:03'),
(39, 'user', 'bookings.view_own', '2026-02-26 13:15:03'),
(40, 'user', 'bookings.cancel_own', '2026-02-26 13:15:03'),
(41, 'user', 'profile.manage', '2026-02-26 13:15:03'),
(42, 'user', 'notifications.view', '2026-02-26 13:15:03'),
(43, 'user', 'service_history.view_own', '2026-02-26 13:15:03'),
(44, 'user', 'spare_parts.view', '2026-02-26 13:15:03'),
(45, 'user', 'invoices.view_own', '2026-02-26 13:15:03'),
(46, 'user', 'emergency.request', '2026-02-26 13:15:03');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `service_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration` int(11) DEFAULT NULL COMMENT 'Duration in minutes',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `service_name`, `description`, `category`, `price`, `duration`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Oil Change', 'Complete engine oil change with filter replacement', 'Maintenance', 3500.00, 30, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(2, 'Brake Pad Replacement', 'Replace front or rear brake pads', 'Repair', 4500.00, 60, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(3, 'Wheel Alignment', 'Computerized wheel alignment', 'Maintenance', 2500.00, 45, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(4, 'Engine Diagnostic', 'Complete engine diagnostic scan', 'Diagnostic', 2000.00, 30, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(5, 'AC Service', 'Air conditioning service and refill', 'Maintenance', 4000.00, 90, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(6, 'Battery Replacement', 'Car battery testing and replacement', 'Repair', 5500.00, 30, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(7, 'Tire Rotation', 'Rotate tires and balance', 'Maintenance', 1500.00, 30, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(8, 'Full Service', 'Complete vehicle service check', 'Maintenance', 12000.00, 180, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(9, 'Timing Belt Replacement', 'Replace timing belt and tensioner', 'Repair', 15000.00, 240, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(10, 'Clutch Replacement', 'Complete clutch system replacement', 'Repair', 25000.00, 300, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(11, 'Oil Change', 'Complete engine oil change with quality oil and new oil filter. Includes fluid top-up and general inspection.', 'Maintenance', 3500.00, 30, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(12, 'Brake Pad Replacement', 'Replace front or rear brake pads. Inspection of brake rotors and brake system included. Test drive after service.', 'Brakes', 4500.00, 60, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(13, 'Engine Tune-Up', 'Complete engine diagnostic, spark plug replacement, air and fuel filter checks. Performance optimization and emission test.', 'Engine', 6500.00, 120, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(14, 'Wheel Alignment', 'Computerized wheel alignment to prevent uneven tire wear and improve handling. Front and rear alignment.', 'Tires', 2500.00, 45, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(15, 'Tire Rotation', 'Rotate tires to ensure even wear and extend tire life. Wheel balancing included. Pressure check and adjustment.', 'Tires', 1500.00, 30, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(16, 'AC Service', 'AC system performance check, refrigerant top-up, leak test, and cabin filter inspection. Temperature test.', 'AC', 5500.00, 90, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(17, 'Battery Replacement', 'Battery load testing, replacement with new quality battery, and charging system check. Old battery disposed.', 'Electrical', 8000.00, 30, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(18, 'Transmission Service', 'Automatic or manual transmission fluid change, filter replacement, and system check. Improves shifting performance.', 'Transmission', 9500.00, 120, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(19, 'Coolant Flush', 'Complete cooling system flush and refill with quality coolant. Radiator cap and hose inspection.', 'Maintenance', 3000.00, 60, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(20, 'Brake Fluid Change', 'Complete brake fluid flush and replacement with DOT4 fluid. Brake system bleed and brake test.', 'Brakes', 2500.00, 45, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(21, 'Suspension Check', 'Complete suspension inspection, shock absorber check, bushing inspection, and test drive.', 'Suspension', 2000.00, 60, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(22, 'Timing Belt Replacement', 'Replace timing belt, tensioner, and water pump. Critical engine maintenance to prevent engine damage.', 'Engine', 15000.00, 240, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(23, 'Fuel System Cleaning', 'Fuel injector cleaning, throttle body cleaning, and fuel system diagnostic. Improves fuel economy.', 'Engine', 4500.00, 90, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(24, 'Headlight Restoration', 'Restore cloudy or yellowed headlights to improve visibility and appearance. UV protective coating applied.', 'Exterior', 2000.00, 45, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(25, 'Diagnostic Scan', 'Complete computer diagnostic scan to identify check engine lights and system faults. Full vehicle system scan.', 'Diagnostic', 2500.00, 30, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(26, 'Wheel Bearing Replacement', 'Replace worn wheel bearings to eliminate noise and ensure safety. Includes hub inspection.', 'Wheels', 5500.00, 120, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(27, 'Alternator Repair', 'Alternator testing, repair or replacement. Complete charging system check and battery test.', 'Electrical', 8500.00, 120, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(28, 'Starter Motor Repair', 'Starter motor diagnostic, repair or replacement. Crank system check and electrical testing.', 'Electrical', 7500.00, 120, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(29, 'Exhaust System Repair', 'Exhaust leak repair, muffler replacement, and complete exhaust system check. Emissions test.', 'Exhaust', 6000.00, 90, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04'),
(30, 'Full Service', 'Comprehensive vehicle check including oil change, all filters, fluids top-up, brake inspection, and 50-point safety check.', 'Maintenance', 12000.00, 180, 1, '2026-02-26 18:52:04', '2026-02-26 18:52:04');

-- --------------------------------------------------------

--
-- Table structure for table `service_history`
--

CREATE TABLE `service_history` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `mechanic_id` int(11) DEFAULT NULL,
  `service_notes` text DEFAULT NULL,
  `parts_used` text DEFAULT NULL,
  `hours_spent` decimal(5,2) DEFAULT NULL,
  `completion_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_parts`
--

CREATE TABLE `service_parts` (
  `id` int(11) NOT NULL,
  `service_history_id` int(11) NOT NULL,
  `part_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `spare_parts`
--

CREATE TABLE `spare_parts` (
  `id` int(11) NOT NULL,
  `part_name` varchar(100) NOT NULL,
  `part_number` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `quantity` int(11) DEFAULT 0,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `reorder_level` int(11) DEFAULT 10,
  `supplier` varchar(100) DEFAULT NULL,
  `location` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `spare_parts`
--

INSERT INTO `spare_parts` (`id`, `part_name`, `part_number`, `description`, `category`, `quantity`, `unit_price`, `reorder_level`, `supplier`, `location`, `created_at`, `updated_at`) VALUES
(1, 'Oil Filter', 'OF-001', NULL, 'Filters', 50, 450.00, 10, NULL, NULL, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(2, 'Air Filter', 'AF-001', NULL, 'Filters', 40, 650.00, 8, NULL, NULL, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(3, 'Brake Pads (Front)', 'BP-F-001', NULL, 'Brakes', 30, 1800.00, 5, NULL, NULL, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(4, 'Brake Pads (Rear)', 'BP-R-001', NULL, 'Brakes', 30, 1650.00, 5, NULL, NULL, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(5, 'Spark Plug', 'SP-001', NULL, 'Engine', 100, 350.00, 20, NULL, NULL, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(6, 'Engine Oil (5L)', 'EO-5L-001', NULL, 'Lubricants', 25, 2200.00, 5, NULL, NULL, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(7, 'Coolant (5L)', 'COOL-5L', NULL, 'Cooling', 20, 1800.00, 4, NULL, NULL, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(8, 'Battery 12V', 'BAT-12V-001', NULL, 'Electrical', 15, 4500.00, 3, NULL, NULL, '2026-02-26 13:15:03', '2026-02-26 13:15:03');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `transaction_number` varchar(50) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` enum('payment','refund','expense') NOT NULL,
  `payment_method` enum('cash','card','mpesa','bank') NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `status` enum('pending','completed','failed') DEFAULT 'completed',
  `description` text DEFAULT NULL,
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('admin','finance','mechanic','user') DEFAULT 'user',
  `profile_pic` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `address`, `role`, `profile_pic`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'System Administrator', 'admin@casms.com', '$2y$10$YourHashedPasswordHere', NULL, NULL, 'admin', NULL, 1, '2026-02-26 13:15:03', '2026-02-26 13:15:03'),
(2, 'Rajab Kiprono', 'ramathankipchum5@gmail.com', '$2y$10$ds32MUiE8n9PwtlHk5IoQ.UY5lrFJ6cgOXOW22zI7vIkyfX14Uex.', '0115285771', NULL, 'user', NULL, 1, '2026-02-26 13:54:27', '2026-02-26 13:54:27'),
(3, 'Rajab Kiprono', 'ramathankipchum52@gmail.com', '$2y$10$Ftl7bAlTl47z8OZVbp8mFe1CHkrfDTrbOBbLqNs61fk/2kWxDVBna', '0115285771', NULL, 'user', NULL, 1, '2026-02-26 14:11:55', '2026-02-26 14:11:55'),
(4, 'Rajab Kiprono', 'ramathankipchum51@gmail.com', '$2y$10$cxj0S8UiHwTvrHi23zdBc./f05iJNUGfyc41X3khYdxIeZ8O4XW7C', '0115285771', NULL, 'admin', NULL, 1, '2026-02-26 14:12:35', '2026-02-26 14:16:29'),
(5, 'Rajab Kiprono', 'mechanic@gmail.com', '$2y$10$tpiliUvONT/OyOYGMR/i4Ofgkn7kcHAjEjuUMleuM8sEQCS6k1Rle', '0115285771', NULL, 'admin', NULL, 1, '2026-02-26 14:17:11', '2026-02-26 18:09:47'),
(6, 'Rajab Kiprono', 'ramathankipchum551@gmail.com', '$2y$10$XkibRRrhdHp8uDjpd/1QGe3LVb6HDJF3iTiUFW2I2qEE.NNIPgto.', '0115285771', NULL, 'mechanic', NULL, 1, '2026-02-26 14:20:13', '2026-02-26 14:21:04'),
(7, 'Rajab Kipron', 'rajab@gmail.com', '$2y$10$PV8CkqmAbvkYodGo1RXaGedII/NwQ3lJ3vgd/pg.6szQHS7Go0qcq', '0115285771', NULL, 'user', NULL, 1, '2026-02-26 17:52:14', '2026-02-26 17:52:14'),
(8, 'admin', 'admin@gmail.com', '$2y$10$0xxM7nT7jJ2s5CNrF81hhOLWJA2DBCmalW4BoSFdb4Qc3r3QbzMWi', '0115285771', NULL, 'admin', NULL, 1, '2026-02-26 19:12:51', '2026-02-26 19:12:51'),
(9, 'user', 'user@gmail.com', '$2y$10$Qf94xVfNxFLmCpmKo3vd3ODjYrKcAPdxfNrA3pv6Fn7/VqABqB4yS', '0115285771', NULL, 'user', NULL, 1, '2026-02-26 19:13:21', '2026-02-26 19:13:21'),
(11, 'mechanic', 'mechanic1@gmail.com', '$2y$10$lHIn8.VkhJCkkkxLmYc4iuMzVgqwjvGPW4SqiqoStk5TS2PrOb8Zq', '0115285771', NULL, 'mechanic', NULL, 1, '2026-02-26 19:14:43', '2026-02-26 19:14:43'),
(12, 'finance', 'finance1@gmail.com', '$2y$10$YJZY5WiSybT8rtqNod4dbOSi/g24BcF5DCo6GAEih1EUMuduVAeZG', '0115285771', NULL, 'finance', NULL, 1, '2026-02-26 19:15:16', '2026-02-26 19:15:16'),
(13, 'Rajab Kiprono', 'user1@gmail.com', '$2y$10$92ZqwfYbK/wlPnJAQVehLe1acWBcVM2SI0jpAcIcJ1UaXkjadK21e', '0115285771', NULL, 'user', NULL, 1, '2026-02-26 19:48:42', '2026-02-26 19:48:42'),
(14, 'Rajab Kiprono', 'user2@gmail.com', '$2y$10$RneVkNX6x0z0IAN9Lit5meWNxbrZ6.ahhqg3v75FOQRNG/bioKGdG', '0115285771', NULL, 'user', NULL, 1, '2026-02-27 15:10:34', '2026-02-27 15:10:34'),
(15, 'Rambo', 'mechanic2@gmail.com', '$2y$10$cnHka1I/2Hb2hnkX2TuMtO9pWMLqZuF1ZG/4SlqCYPxs0Us2PXGgG', '0115285771', NULL, 'mechanic', NULL, 1, '2026-02-28 03:54:04', '2026-02-28 03:54:04');

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `brand` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `year` int(11) NOT NULL,
  `license_plate` varchar(20) NOT NULL,
  `vin` varchar(50) DEFAULT NULL,
  `color` varchar(30) DEFAULT NULL,
  `fuel_type` enum('Petrol','Diesel','Electric','Hybrid','CNG') DEFAULT 'Petrol',
  `transmission` enum('Manual','Automatic','CVT','DCT') DEFAULT 'Manual',
  `is_active` tinyint(1) DEFAULT 1,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`id`, `user_id`, `brand`, `model`, `year`, `license_plate`, `vin`, `color`, `fuel_type`, `transmission`, `is_active`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'toyota', 'CIVIC', 2020, 'ABC 353F', NULL, '', 'Petrol', 'Manual', 1, NULL, '2026-02-26 13:55:02', '2026-02-26 13:55:02'),
(3, 5, 'toyota', 'CIVIC', 2026, 'ABC 553F', NULL, '', 'Petrol', 'Manual', 1, NULL, '2026-02-26 18:58:38', '2026-02-26 18:58:38'),
(4, 13, 'toyota', 'CIVIC', 2026, 'KBC 350F', NULL, '', 'Petrol', 'Manual', 1, NULL, '2026-02-26 19:49:51', '2026-02-26 19:49:51'),
(5, 14, 'toyota', 'CIVIC', 2022, 'ABC 589F', NULL, '', 'Petrol', 'Manual', 1, NULL, '2026-02-27 15:11:26', '2026-02-27 15:11:26');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_number` (`booking_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `vehicle_id` (`vehicle_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `mechanic_id` (`mechanic_id`);

--
-- Indexes for table `emergency_bookings`
--
ALTER TABLE `emergency_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- Indexes for table `emergency_requests`
--
ALTER TABLE `emergency_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `vehicle_id` (`vehicle_id`),
  ADD KEY `assigned_mechanic_id` (`assigned_mechanic_id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_role_permission` (`role`,`permission`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `service_history`
--
ALTER TABLE `service_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `mechanic_id` (`mechanic_id`);

--
-- Indexes for table `service_parts`
--
ALTER TABLE `service_parts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_history_id` (`service_history_id`),
  ADD KEY `part_id` (`part_id`);

--
-- Indexes for table `spare_parts`
--
ALTER TABLE `spare_parts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `part_number` (`part_number`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_number` (`transaction_number`),
  ADD KEY `invoice_id` (`invoice_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `license_plate` (`license_plate`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `emergency_bookings`
--
ALTER TABLE `emergency_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `emergency_requests`
--
ALTER TABLE `emergency_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `service_history`
--
ALTER TABLE `service_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_parts`
--
ALTER TABLE `service_parts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `spare_parts`
--
ALTER TABLE `spare_parts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `bookings_ibfk_4` FOREIGN KEY (`mechanic_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `emergency_bookings`
--
ALTER TABLE `emergency_bookings`
  ADD CONSTRAINT `emergency_bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `emergency_bookings_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`);

--
-- Constraints for table `emergency_requests`
--
ALTER TABLE `emergency_requests`
  ADD CONSTRAINT `emergency_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `emergency_requests_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
  ADD CONSTRAINT `emergency_requests_ibfk_3` FOREIGN KEY (`assigned_mechanic_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_history`
--
ALTER TABLE `service_history`
  ADD CONSTRAINT `service_history_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_history_ibfk_2` FOREIGN KEY (`mechanic_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `service_parts`
--
ALTER TABLE `service_parts`
  ADD CONSTRAINT `service_parts_ibfk_1` FOREIGN KEY (`service_history_id`) REFERENCES `service_history` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_parts_ibfk_2` FOREIGN KEY (`part_id`) REFERENCES `spare_parts` (`id`);

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD CONSTRAINT `vehicles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
