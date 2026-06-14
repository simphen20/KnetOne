-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 16, 2026 at 06:08 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `knetone`
--

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `id` int(11) NOT NULL,
  `asset_code` varchar(50) NOT NULL,
  `asset_description` varchar(200) NOT NULL,
  `asset_category` varchar(100) DEFAULT NULL,
  `gl_code` varchar(20) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `purchase_date` date NOT NULL,
  `cost_value` decimal(18,2) NOT NULL,
  `salvage_value` decimal(18,2) DEFAULT 0.00,
  `useful_life_years` int(11) NOT NULL,
  `depreciation_method` enum('Straight Line','Reducing Balance','Exempt') NOT NULL DEFAULT 'Straight Line',
  `accumulated_depreciation` decimal(18,2) DEFAULT 0.00,
  `current_book_value` decimal(18,2) GENERATED ALWAYS AS (`cost_value` - `accumulated_depreciation`) STORED,
  `location` varchar(100) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `status` enum('Active','Disposed','Transferred') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `purchase_order_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `custodian` varchar(100) DEFAULT NULL,
  `depreciation_rate_percent` decimal(5,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assets`
--

INSERT INTO `assets` (`id`, `asset_code`, `asset_description`, `asset_category`, `gl_code`, `account_name`, `purchase_date`, `cost_value`, `salvage_value`, `useful_life_years`, `depreciation_method`, `accumulated_depreciation`, `location`, `supplier_id`, `status`, `created_at`, `purchase_order_id`, `image_path`, `custodian`, `depreciation_rate_percent`) VALUES
(24, 'FA/2026/0001', 'Sofa set (Unit 1) [SN: M001]', 'Machinery', '11100', 'Furniture & Fittings', '2026-05-07', 150000.00, 0.00, 5, 'Straight Line', 0.00, 'Reception', 3, 'Active', '2026-05-06 23:57:40', 78, NULL, NULL, 0.00),
(25, 'FA/2026/0002', 'Sofa set (Unit 2) [SN: M002]', 'Machinery', '11100', 'Furniture & Fittings', '2026-05-07', 150000.00, 0.00, 5, 'Straight Line', 0.00, 'Accounts', 3, 'Active', '2026-05-06 23:57:40', 78, NULL, NULL, 0.00),
(26, 'FA/2026/0003', 'Sofa set (Unit 3) [SN: M003]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 150000.00, 0.00, 5, 'Straight Line', 0.00, 'Administration', 3, 'Active', '2026-05-06 23:57:40', 78, NULL, NULL, 0.00),
(27, 'FA/2026/0004', 'Sofa set (Unit 4) [SN: M004]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 150000.00, 0.00, 5, 'Straight Line', 0.00, 'Human Resource', 3, 'Active', '2026-05-06 23:57:40', 78, NULL, NULL, 0.00),
(28, 'FA/2026/0005', 'Sofa set (Unit 5) [SN: M005]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 150000.00, 0.00, 5, 'Straight Line', 0.00, 'Procurement', 3, 'Active', '2026-05-06 23:57:40', 78, NULL, NULL, 0.00),
(35, 'FA/2026/0006', 'Chairs (Unit 1) [SN: CH07]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 175000.00, 0.00, 5, 'Straight Line', 0.00, 'Reception', 1, 'Active', '2026-05-07 08:39:57', 83, NULL, NULL, 0.00),
(36, 'FA/2026/0007', 'Chairs (Unit 2) [SN: CH01]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 175000.00, 0.00, 5, 'Straight Line', 0.00, 'Accounts', 1, 'Active', '2026-05-07 08:39:57', 83, NULL, NULL, 0.00),
(37, 'FA/2026/0008', 'Chairs (Unit 3) [SN: CH02]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 175000.00, 0.00, 5, 'Straight Line', 0.00, 'Administration', 1, 'Active', '2026-05-07 08:39:57', 83, NULL, NULL, 0.00),
(38, 'FA/2026/0009', 'Chairs (Unit 4) [SN: CH03]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 175000.00, 0.00, 5, 'Straight Line', 0.00, 'Human Resource', 1, 'Active', '2026-05-07 08:39:57', 83, NULL, NULL, 0.00),
(39, 'FA/2026/0010', 'Chairs (Unit 5) [SN: CH04]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 175000.00, 0.00, 5, 'Straight Line', 0.00, 'Procurement', 1, 'Active', '2026-05-07 08:39:57', 83, NULL, NULL, 0.00),
(40, 'FA/2026/0011', 'Chairs (Unit 6) [SN: CH05]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 175000.00, 0.00, 5, 'Straight Line', 0.00, 'Stores Department', 1, 'Active', '2026-05-07 08:39:57', 83, NULL, NULL, 0.00),
(41, 'FA/2026/0012', 'Chairs (Unit 7) [SN: CH06]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 175000.00, 0.00, 5, 'Straight Line', 0.00, 'Sales Department', 1, 'Active', '2026-05-07 08:39:57', 83, NULL, NULL, 0.00),
(50, 'FA/2026/0013', 'Tables (Unit 1) [SN: T01]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 170000.00, 0.00, 5, 'Straight Line', 0.00, 'Reception', 3, 'Active', '2026-05-07 09:19:15', 84, NULL, NULL, 0.00),
(51, 'FA/2026/0014', 'Tables (Unit 2) [SN: T02]', 'Furniture', '11100', 'Furniture & Fittings', '2026-05-07', 170000.00, 0.00, 5, 'Straight Line', 0.00, 'Accounts', 3, 'Active', '2026-05-07 09:19:15', 84, NULL, NULL, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `asset_depreciation_history`
--

CREATE TABLE `asset_depreciation_history` (
  `id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `depreciation_date` date NOT NULL,
  `depreciation_amount` decimal(18,2) NOT NULL,
  `accumulated_after` decimal(18,2) DEFAULT NULL,
  `book_value_after` decimal(18,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `asset_depreciation_history`
--
DELIMITER $$
CREATE TRIGGER `trg_after_depreciation_post` AFTER INSERT ON `asset_depreciation_history` FOR EACH ROW BEGIN
    UPDATE assets 
    SET accumulated_depreciation = accumulated_depreciation + NEW.depreciation_amount
    WHERE id = NEW.asset_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `asset_locations`
--

CREATE TABLE `asset_locations` (
  `id` int(11) NOT NULL,
  `location_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(200) NOT NULL,
  `table_name` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id`, `user_id`, `action`, `table_name`, `record_id`, `old_values`, `new_values`, `ip_address`, `created_at`) VALUES
(200, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-06 14:23:10'),
(201, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-06 14:23:21'),
(202, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-06 15:30:17'),
(203, 6, 'User Login Successful', 'users', 6, NULL, NULL, '::1', '2026-05-06 15:31:48'),
(204, 6, 'User Logout', 'users', 6, NULL, NULL, '::1', '2026-05-06 15:32:54'),
(205, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-06 15:33:00'),
(206, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-06 15:33:47'),
(207, 6, 'User Login Successful', 'users', 6, NULL, NULL, '::1', '2026-05-06 15:33:58'),
(208, 6, 'User Logout', 'users', 6, NULL, NULL, '::1', '2026-05-06 15:36:42'),
(209, 10, 'User Login Successful', 'users', 10, NULL, NULL, '::1', '2026-05-06 15:37:01'),
(210, 10, 'User Logout', 'users', 10, NULL, NULL, '::1', '2026-05-06 16:24:26'),
(211, 5, 'User Login Successful', 'users', 5, NULL, NULL, '::1', '2026-05-06 16:24:33'),
(212, 5, 'User Logout', 'users', 5, NULL, NULL, '::1', '2026-05-06 16:27:06'),
(213, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-06 16:27:13'),
(214, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-06 16:27:32'),
(215, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-06 16:48:52'),
(216, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-06 16:56:05'),
(217, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-06 17:17:50'),
(218, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-06 19:49:41'),
(219, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-06 19:49:50'),
(220, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-06 20:10:56'),
(221, 5, 'User Login Successful', 'users', 5, NULL, NULL, '::1', '2026-05-06 20:11:07'),
(222, 5, 'User Logout', 'users', 5, NULL, NULL, '::1', '2026-05-06 22:33:37'),
(223, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-06 22:44:19'),
(224, 2, 'Stock Requisition Created', 'stock_requisitions', 0, NULL, NULL, '::1', '2026-05-07 01:46:36'),
(225, 2, 'Stock Requisition Created', 'stock_requisitions', 4, NULL, NULL, '::1', '2026-05-07 01:56:18'),
(226, NULL, 'QUANTITY_CHANGE', 'inventory_items', 5, '{\"qty\": -5.00, \"cost\": 5000.00}', '{\"qty\": -12.00, \"cost\": 5000.00}', NULL, '2026-05-07 02:07:11'),
(227, 2, 'Stock Requisition Created', 'stock_requisitions', 5, NULL, NULL, '::1', '2026-05-07 02:12:30'),
(228, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-07 02:21:15'),
(229, 5, 'User Login Successful', 'users', 5, NULL, NULL, '::1', '2026-05-07 02:21:35'),
(230, 5, 'Stock Requisition Created', 'stock_requisitions', 0, NULL, NULL, '::1', '2026-05-07 02:35:02'),
(231, 5, 'Stock Requisition Created', 'stock_requisitions', 7, NULL, NULL, '::1', '2026-05-07 02:59:55'),
(232, NULL, 'QUANTITY_CHANGE', 'inventory_items', 6, '{\"qty\": 0.00, \"cost\": 4500.00}', '{\"qty\": -1.00, \"cost\": 4500.00}', NULL, '2026-05-07 03:15:17'),
(233, NULL, 'QUANTITY_CHANGE', 'inventory_items', 6, '{\"qty\": -1.00, \"cost\": 4500.00}', '{\"qty\": -2.00, \"cost\": 4500.00}', NULL, '2026-05-07 03:16:52'),
(234, NULL, 'QUANTITY_CHANGE', 'inventory_items', 6, '{\"qty\": -2.00, \"cost\": 4500.00}', '{\"qty\": -3.00, \"cost\": 4500.00}', NULL, '2026-05-07 03:23:15'),
(235, 5, 'JOURNAL_CREATED', 'journals', 17, '\"VENDOR-INV-INV-20260507015156\"', NULL, '::1', '2026-05-07 04:13:12'),
(236, 5, 'JOURNAL_CREATED', 'journals', 18, '\"VENDOR-INV-INV-20260507031656\"', NULL, '::1', '2026-05-07 04:21:38'),
(237, NULL, 'QUANTITY_CHANGE', 'inventory_items', 5, '{\"qty\": -12.00, \"cost\": 5000.00}', '{\"qty\": -15.00, \"cost\": 5000.00}', NULL, '2026-05-07 05:38:29'),
(238, NULL, 'QUANTITY_CHANGE', 'inventory_items', 6, '{\"qty\": -3.00, \"cost\": 4500.00}', '{\"qty\": -8.00, \"cost\": 4500.00}', NULL, '2026-05-07 05:48:56'),
(239, 5, 'Stock Requisition Created', 'stock_requisitions', 8, NULL, NULL, '::1', '2026-05-07 06:01:28'),
(240, 5, 'JOURNAL_CREATED', 'journals', 19, '\"INV-20260507092449\"', NULL, '::1', '2026-05-07 07:24:49'),
(241, 5, 'User Logout', 'users', 5, NULL, NULL, '::1', '2026-05-07 09:41:36'),
(242, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-07 09:41:42'),
(244, 5, 'User Login Successful', 'users', 5, NULL, NULL, '::1', '2026-05-07 17:49:25'),
(245, 5, 'User Logout', 'users', 5, NULL, NULL, '::1', '2026-05-07 18:11:21'),
(246, 5, 'User Login Successful', 'users', 5, NULL, NULL, '::1', '2026-05-07 18:11:53'),
(247, 5, 'User Login Successful', 'users', 5, NULL, NULL, '::1', '2026-05-08 04:17:00'),
(248, 5, 'User Logout', 'users', 5, NULL, NULL, '::1', '2026-05-08 05:15:40'),
(249, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-08 05:17:07'),
(250, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-08 05:33:53'),
(251, 5, 'User Login Successful', 'users', 5, NULL, NULL, '::1', '2026-05-08 05:34:00'),
(252, 5, 'User Logout', 'users', 5, NULL, NULL, '::1', '2026-05-09 21:08:51'),
(253, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-09 21:23:03'),
(254, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-11 04:46:25'),
(255, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-11 04:46:31'),
(256, 2, 'User Logout', 'users', 2, NULL, NULL, '::1', '2026-05-11 09:21:22'),
(257, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-11 09:21:36'),
(258, 5, 'User Login Successful', 'users', 5, NULL, NULL, '::1', '2026-05-15 21:22:39'),
(259, 5, 'User Login Successful', 'users', 5, NULL, NULL, '::1', '2026-05-16 06:29:44'),
(260, 5, 'User Logout', 'users', 5, NULL, NULL, '::1', '2026-05-16 16:05:19'),
(261, 2, 'User Login Successful', 'users', 2, NULL, NULL, '::1', '2026-05-16 16:05:35');

-- --------------------------------------------------------

--
-- Table structure for table `backup_log`
--

CREATE TABLE `backup_log` (
  `id` int(11) NOT NULL,
  `backup_file` varchar(255) NOT NULL,
  `backup_type` enum('full','transactions','files') DEFAULT 'full',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `budgets`
--

CREATE TABLE `budgets` (
  `id` int(11) NOT NULL,
  `budget_code` varchar(50) DEFAULT NULL,
  `budget_year` year(4) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `budgeted_amount` decimal(18,2) NOT NULL,
  `revised_amount` decimal(18,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `approval_status` enum('Draft','Pending','Approved','Rejected') DEFAULT 'Approved',
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'Active',
  `budget_period` enum('Annual','Quarterly','Semi-Annual') DEFAULT 'Annual',
  `quarter` tinyint(4) DEFAULT NULL,
  `half_year` tinyint(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `budget_commitments`
--

CREATE TABLE `budget_commitments` (
  `id` int(11) NOT NULL,
  `budget_id` int(11) DEFAULT NULL,
  `source_module` varchar(50) DEFAULT NULL,
  `source_ref` varchar(100) DEFAULT NULL,
  `amount` decimal(18,2) DEFAULT NULL,
  `status` enum('Reserved','Released','Cancelled') DEFAULT 'Reserved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `budget_documents`
--

CREATE TABLE `budget_documents` (
  `id` int(11) NOT NULL,
  `budget_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `budget_releases`
--

CREATE TABLE `budget_releases` (
  `id` int(11) NOT NULL,
  `budget_id` int(11) DEFAULT NULL,
  `amount` decimal(18,2) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `released_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chart_of_accounts`
--

CREATE TABLE `chart_of_accounts` (
  `id` int(11) NOT NULL,
  `account_code` varchar(20) DEFAULT NULL,
  `account_name` varchar(150) NOT NULL,
  `account_description` text DEFAULT NULL,
  `sub_group` varchar(100) DEFAULT NULL,
  `account_type` enum('Asset','Liability','Equity','Revenue','Expense') NOT NULL,
  `group_name` varchar(100) DEFAULT NULL,
  `sub_group_name` varchar(100) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `is_control_account` tinyint(1) DEFAULT 0,
  `currency` varchar(3) DEFAULT 'RWF',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `classification` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chart_of_accounts`
--

INSERT INTO `chart_of_accounts` (`id`, `account_code`, `account_name`, `account_description`, `sub_group`, `account_type`, `group_name`, `sub_group_name`, `parent_id`, `is_control_account`, `currency`, `created_at`, `classification`) VALUES
(42, '11100', 'Furniture & Fittings', 'Office furniture', 'Direct', 'Asset', 'Asset', NULL, NULL, 0, 'RWF', '2026-03-29 15:49:06', 'PPE'),
(43, '11200', 'Electronic Equipment', 'Electronics', 'Direct', 'Asset', 'Asset', NULL, NULL, 0, 'RWF', '2026-03-29 15:49:06', 'PPE'),
(44, '11300', 'Computer Hardware', 'IT equipment', 'Direct', 'Asset', 'Asset', NULL, NULL, 0, 'RWF', '2026-03-29 15:49:06', 'PPE'),
(45, '11400', 'IT Software', 'Systems', 'Direct', 'Asset', 'Asset', NULL, NULL, 0, 'RWF', '2026-03-29 15:49:06', 'PPE'),
(46, '11500', 'Vehicles', 'Company vehicles', 'Direct', 'Asset', 'Asset', NULL, NULL, 0, 'RWF', '2026-03-29 15:49:06', 'PPE'),
(47, '11600', 'Other Equipments', 'Other Equipments', 'Direct', 'Asset', 'Asset', NULL, NULL, 0, 'RWF', '2026-03-29 15:49:06', 'PPE'),
(48, '11700', 'Buildings', 'Buildings', 'Direct', 'Asset', 'Asset', NULL, NULL, 0, 'RWF', '2026-03-29 15:49:06', 'PPE'),
(49, '11800', 'Land', 'Land', 'Direct', 'Asset', 'Asset', NULL, NULL, 0, 'RWF', '2026-03-29 15:49:06', 'PPE'),
(50, '11900', 'Accumulated Depreciation', 'Contra', NULL, 'Asset', 'Asset', NULL, NULL, 1, 'RWF', '2026-03-29 15:49:06', 'PPE'),
(51, '15000', 'Current Assets', 'Short-term assets', NULL, 'Asset', 'Assets', 'Current Assets', NULL, 1, 'RWF', '2026-03-29 15:49:33', 'Current Assets'),
(52, '15100', 'Inventory', 'Stock items', NULL, 'Asset', 'Assets', 'Current Assets', 51, 1, 'RWF', '2026-03-29 15:49:33', 'Inventory'),
(53, '15110', 'Stock inflow', 'Stock Items', NULL, 'Asset', 'Assets', 'Current Assets', 52, 0, 'RWF', '2026-03-29 15:49:33', 'Inventory'),
(55, '16000', 'Private Individuals Patients', 'Private Individuals Patients Due', '', 'Asset', 'Asset', NULL, 51, 1, 'RWF', '2026-03-29 15:49:33', 'Receivables'),
(56, '16100', 'Insurance Companies', 'Insurance Companies Contribution Due', '', 'Asset', 'Asset', NULL, 55, 0, 'RWF', '2026-03-29 15:49:33', 'Receivables'),
(57, '16110', 'Patients Contributions', 'Patients Contributions Due', '', 'Asset', 'Asset', NULL, 55, 0, 'RWF', '2026-03-29 15:49:33', 'Receivables'),
(58, '16120', 'Staff Advances', 'Staff loans', NULL, 'Asset', 'Asset', NULL, 55, 0, 'RWF', '2026-03-29 15:49:33', 'Receivables'),
(59, '17000', 'Cash & Bank', 'Cash balances', NULL, 'Asset', 'Asset', NULL, 51, 1, 'RWF', '2026-03-29 15:49:33', 'Cash'),
(60, '17100', 'Petty Cash', 'Office cash', NULL, 'Asset', 'Asset', NULL, 59, 0, 'RWF', '2026-03-29 15:49:33', 'Cash'),
(61, '17200', 'Bank Operating', 'Main account', NULL, 'Asset', 'Asset', NULL, 59, 0, 'RWF', '2026-03-29 15:49:33', 'Cash'),
(62, '17210', 'Bank Claims', 'Claims account', NULL, 'Asset', 'Asset', NULL, 59, 0, 'RWF', '2026-03-29 15:49:33', 'Cash'),
(63, '20000', 'Liabilities', 'All obligations', NULL, 'Liability', 'Liabilities', 'Payables', NULL, 1, 'RWF', '2026-03-29 15:50:03', 'Total Liabilities'),
(64, '21000', 'Current Liabilities', 'Short-term', NULL, 'Liability', 'Liability', NULL, 63, 1, 'RWF', '2026-03-29 15:50:03', 'Liability'),
(66, '21110', 'Trade Payables', 'Suppliers', NULL, 'Liability', 'Liability', NULL, NULL, 0, 'RWF', '2026-03-29 15:50:03', 'Payables'),
(67, '21120', 'Accrued Expenses', 'Accruals', NULL, 'Liability', 'Liability', NULL, NULL, 0, 'RWF', '2026-03-29 15:50:03', 'Payables'),
(69, '21210', 'Other Staff Accruals', 'Other Staff Accruals', NULL, 'Liability', 'Liability', NULL, NULL, 0, 'RWF', '2026-03-29 15:50:03', 'Claims'),
(70, '21220', 'IBNR', 'Reserve', NULL, 'Liability', 'Liability', NULL, NULL, 0, 'RWF', '2026-03-29 15:50:03', 'Claims'),
(71, '30000', 'Equity', 'Owners funds', NULL, 'Equity', 'Equity', 'Capital & Reserves', NULL, 1, 'RWF', '2026-03-29 15:50:42', 'Equity'),
(72, '31000', 'Share Capital', 'Capital', NULL, 'Equity', 'Equity', NULL, 71, 0, 'RWF', '2026-03-29 15:50:42', 'Equity'),
(73, '32000', 'Retained Earnings', 'Profits', NULL, 'Equity', 'Equity', NULL, 71, 0, 'RWF', '2026-03-29 15:50:42', 'Equity'),
(74, '40000', 'Private Individuals Patients', 'Private Individuals Patients', NULL, 'Revenue', 'Revenue', 'Contribution Revenue', NULL, 1, 'RWF', '2026-03-29 15:51:37', 'Revenue'),
(75, '41000', 'Insurance Companies Contribution', 'Insurance Companies Contribution', NULL, 'Revenue', 'Revenue', NULL, 74, 1, 'RWF', '2026-03-29 15:51:38', 'Revenue'),
(76, '41100', 'Patients Contributions', 'Patients Contributions (Insured Patients)', NULL, 'Revenue', 'Revenue', NULL, 75, 0, 'RWF', '2026-03-29 15:51:38', 'Revenue'),
(77, '41110', 'Other  Income', 'Other  Income', NULL, 'Revenue', 'Revenue', NULL, 75, 0, 'RWF', '2026-03-29 15:51:38', 'Revenue'),
(78, '50000', 'General Expenses', 'All costs', NULL, 'Expense', 'Expense', NULL, NULL, 1, 'RWF', '2026-03-29 15:51:53', 'Expense'),
(79, '51000', 'Other staff Claims Cost', 'Other staff Claims Cost', NULL, 'Expense', 'Expense', NULL, 78, 1, 'RWF', '2026-03-29 15:51:53', 'Expense'),
(80, '51100', 'Gross Salary', 'Total Earnings', NULL, 'Expense', 'Expense', NULL, 79, 0, 'RWF', '2026-03-29 15:51:53', 'Expense'),
(81, '52000', 'Staff Costs', 'HR', NULL, 'Expense', 'Expense', NULL, 78, 0, 'RWF', '2026-03-29 15:51:53', 'Expense'),
(124, '21100', 'Payables', 'Suppliers', NULL, 'Liability', NULL, NULL, NULL, 1, 'RWF', '2026-04-20 05:31:56', 'Payables'),
(125, '21200', 'Salaries Payable', 'Staff Salaries Due', NULL, 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-04-20 05:31:56', 'Claims'),
(268, '49000', 'Consumables', 'Purchases / Consumables Bought', NULL, 'Expense', NULL, NULL, NULL, 0, 'RWF', '2026-04-20 07:01:40', 'Expense'),
(272, '50001', 'Stock materials consumed Expense', 'Stock Consumed', 'Indirect', 'Expense', NULL, NULL, NULL, 0, 'RWF', '2026-04-27 06:56:08', NULL),
(273, '50049', 'Depreciation', 'Fixed Assets Depreciation', 'Indirect', 'Expense', NULL, NULL, NULL, 0, 'RWF', '2026-04-27 09:59:19', NULL),
(274, '21310', 'PAYE', 'Personal Income Tax', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-04-30 18:27:20', NULL),
(275, '21320', 'RSSB (3% + 3% + 2%)', 'Pension & Occupational Haz.', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-04-30 18:30:08', NULL),
(276, '21330', 'RAMA (7.5% + 7.5%)', 'Medical Insurance', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-04-30 18:32:47', NULL),
(277, '21340', 'Maternity (0.3% + 0.3%)', 'Maternity Fund', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-04-30 18:37:15', NULL),
(278, '21350', 'CBHI (0.5%)', 'Mutuelle de Santé', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-04-30 18:39:39', NULL),
(279, '50101', 'Salary & Wages Expense', NULL, NULL, 'Expense', NULL, NULL, NULL, 0, 'RWF', '2026-05-01 17:41:54', NULL),
(281, '21370', 'VAT 18%', 'Value Added Tax', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-05-03 11:34:21', NULL),
(282, '21380', 'Withholding Tax 15%', 'Withholding Tax', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-05-03 11:35:32', NULL),
(283, '21390', 'Withholding Tax 3&', 'Withholding Tax', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-05-03 11:36:34', NULL),
(284, '21395', 'Other Taxes', 'Other Taxes & Penalities', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-05-03 11:38:48', NULL),
(285, '21499', 'Accrued Corporation Tax Payable', 'Corporation Tax', '', 'Liability', NULL, NULL, NULL, 0, 'RWF', '2026-05-03 12:27:52', NULL),
(286, '16115', 'Other Receivables & Prepayments', 'Other Receivables & Prepayments Due', '', 'Asset', NULL, NULL, NULL, 0, 'RWF', '2026-05-16 07:07:28', NULL);

--
-- Triggers `chart_of_accounts`
--
DELIMITER $$
CREATE TRIGGER `trg_sync_journal_account_name` AFTER UPDATE ON `chart_of_accounts` FOR EACH ROW BEGIN
    -- Update journals if the account name changes
    IF OLD.account_name <> NEW.account_name THEN
        UPDATE journal_entries 
        SET account_name = NEW.account_name
        WHERE gl_code = NEW.account_code;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_sync_supplier_gl_name` AFTER UPDATE ON `chart_of_accounts` FOR EACH ROW BEGIN
    -- Update supplier linkage if the account name changes
    IF OLD.account_name <> NEW.account_name THEN
        UPDATE suppliers 
        SET gl_account_name = NEW.account_name
        WHERE gl_account_code = NEW.account_code;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_update_supplier_gl_name` AFTER UPDATE ON `chart_of_accounts` FOR EACH ROW BEGIN
    IF OLD.account_name <> NEW.account_name THEN
        UPDATE suppliers 
        SET gl_account_name = NEW.account_name
        WHERE gl_account_code = NEW.account_code;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `closed_requisitions`
--

CREATE TABLE `closed_requisitions` (
  `id` int(11) NOT NULL,
  `requisition_id` int(11) NOT NULL,
  `closed_by` int(11) NOT NULL,
  `closed_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `reason` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `closed_requisitions`
--

INSERT INTO `closed_requisitions` (`id`, `requisition_id`, `closed_by`, `closed_date`, `reason`) VALUES
(69, 96, 2, '2026-05-06 23:47:01', 'Group REQ-20260507-8184 converted to PO: PO-20260507-5827'),
(70, 95, 2, '2026-05-06 23:48:05', 'Group REQ-20260507-6566 converted to PO: PO-20260507-9422'),
(71, 98, 2, '2026-05-07 00:40:41', 'Group REQ-20260507-6397 converted to PO: PO-20260507-3359'),
(72, 100, 2, '2026-05-07 00:43:39', 'Group REQ-20260507-2602 converted to PO: PO-20260507-8792'),
(73, 94, 2, '2026-05-07 01:30:54', 'Group REQ-20260507-9787 converted to PO: PO-20260507-6531'),
(74, 97, 5, '2026-05-07 07:53:32', 'Group REQ-20260507-5350 converted to PO: PO-20260507-3979'),
(75, 102, 5, '2026-05-07 07:53:59', 'Group REQ-20260507-6887 converted to PO: PO-20260507-6724'),
(76, 103, 5, '2026-05-07 08:52:00', 'Group REQ-20260507-4013 converted to PO: PO-20260507-7203');

--
-- Triggers `closed_requisitions`
--
DELIMITER $$
CREATE TRIGGER `trg_lock_requisition_on_po` AFTER INSERT ON `closed_requisitions` FOR EACH ROW BEGIN
    UPDATE prc_requisitions 
    SET status = 'Converted to PO' 
    WHERE id = NEW.requisition_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `company_settings`
--

CREATE TABLE `company_settings` (
  `id` int(11) NOT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `website` varchar(150) DEFAULT NULL,
  `tin_number` varchar(100) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `company_settings`
--

INSERT INTO `company_settings` (`id`, `company_name`, `address`, `phone`, `email`, `website`, `tin_number`, `logo`, `updated_at`) VALUES
(1, 'COMPANY NAME LIMITED', 'Kicukiro, Kigali - Rwanda', '+250783673863', 'rpcclimited@gmail.com', 'mmi-cfms.co,rw', '122844997', 'uploads/logo/1778087908_KNET1.jpg', '2026-05-06 17:18:28');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `dept_name` varchar(100) NOT NULL,
  `dept_code` varchar(10) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `dept_name`, `dept_code`, `status`) VALUES
(1, 'Executive Office', 'EXEC', 'Active'),
(2, 'Finance & Accounting', 'FIN', 'Active'),
(3, 'Human Resources', 'HR', 'Active'),
(4, 'Information Technology', 'IT', 'Active'),
(5, 'Procurement & Supply', 'PROC', 'Active'),
(6, 'Operations & Logistics', 'OPS', 'Active'),
(7, 'Legal & Compliance', 'LEGAL', 'Active'),
(8, 'Marketing & Sales', 'MKT', 'Active'),
(9, 'Audit & Internal Control', 'AUDIT', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `doc_number` varchar(50) DEFAULT NULL,
  `doc_type` varchar(50) DEFAULT NULL,
  `title` varchar(150) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `owner_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dts_audit_log`
--

CREATE TABLE `dts_audit_log` (
  `id` int(11) NOT NULL,
  `document_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `log_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dts_comments`
--

CREATE TABLE `dts_comments` (
  `id` int(11) NOT NULL,
  `document_no` varchar(50) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dts_digital_signatures`
--

CREATE TABLE `dts_digital_signatures` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role` varchar(100) DEFAULT NULL,
  `signature_image` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `signed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dts_documents`
--

CREATE TABLE `dts_documents` (
  `id` int(11) NOT NULL,
  `document_no` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `sender` varchar(255) DEFAULT NULL,
  `assigned_dept` varchar(100) DEFAULT NULL,
  `priority` varchar(50) DEFAULT 'Normal',
  `status` varchar(50) DEFAULT 'Pending',
  `attachment` varchar(255) DEFAULT NULL,
  `date_received` datetime DEFAULT NULL,
  `current_level` int(11) DEFAULT 1,
  `submitted_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `rejected_by` int(11) DEFAULT NULL,
  `final_action_date` datetime DEFAULT NULL,
  `workflow_state` varchar(50) DEFAULT 'CREATED',
  `assigned_user` int(11) DEFAULT NULL,
  `sla_deadline` datetime DEFAULT NULL,
  `priority_level` varchar(20) DEFAULT 'Normal',
  `assigned_to` int(11) DEFAULT NULL,
  `workflow_status` varchar(50) DEFAULT 'Pending',
  `version_no` int(11) DEFAULT 1,
  `parent_document_id` int(11) DEFAULT NULL,
  `revision_status` varchar(50) DEFAULT 'Original',
  `last_modified_by` int(11) DEFAULT NULL,
  `last_modified_at` datetime DEFAULT NULL,
  `director_name` varchar(255) DEFAULT NULL,
  `director_signed_at` datetime DEFAULT NULL,
  `director_signature` varchar(255) DEFAULT NULL,
  `director_remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `dts_documents`
--
DELIMITER $$
CREATE TRIGGER `trg_dts_notifications_insert` AFTER INSERT ON `dts_documents` FOR EACH ROW BEGIN

    INSERT INTO dts_notifications (
        user_id,
        document_id,
        message,
        is_read,
        created_at
    )
    VALUES (
        IFNULL(NEW.assigned_to, 0),
        NEW.id,
        CONCAT('? New document assigned: ', NEW.document_no),
        0,
        NOW()
    );

END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_dts_notifications_update` AFTER UPDATE ON `dts_documents` FOR EACH ROW BEGIN

    -- LEVEL CHANGE
    IF NEW.current_level <> OLD.current_level THEN

        INSERT INTO dts_notifications (
            user_id,
            document_id,
            message,
            is_read,
            created_at
        )
        VALUES (
            IFNULL(NEW.assigned_to, 0),
            NEW.id,
            CONCAT('? Document moved to Level ', NEW.current_level),
            0,
            NOW()
        );

    END IF;

    -- STATUS CHANGE
    IF NEW.status <> OLD.status THEN

        INSERT INTO dts_notifications (
            user_id,
            document_id,
            message,
            is_read,
            created_at
        )
        VALUES (
            IFNULL(NEW.assigned_to, 0),
            NEW.id,
            CONCAT('? Status changed: ', NEW.status),
            0,
            NOW()
        );

    END IF;

END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_dts_workflow_insert` AFTER INSERT ON `dts_documents` FOR EACH ROW BEGIN

    INSERT INTO workflow_logs (
        document_id,
        action_by,
        action_type,
        comments,
        created_at
    )
    VALUES (
        NEW.id,
        NEW.submitted_by,
        'DOCUMENT_CREATED',
        'Document submitted into system',
        NOW()
    );

END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_dts_workflow_update` AFTER UPDATE ON `dts_documents` FOR EACH ROW BEGIN

    IF OLD.current_level <> NEW.current_level THEN

        INSERT INTO dts_workflow_log (
            document_id,
            action,
            from_level,
            to_level,
            performed_by,
            comment,
            created_at
        )
        VALUES (
            NEW.id,
            'Level Changed',
            OLD.current_level,
            NEW.current_level,
            NEW.last_modified_by,
            CONCAT('Workflow moved from Level ', OLD.current_level, ' to Level ', NEW.current_level),
            NOW()
        );

    END IF;

END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `dts_document_versions`
--

CREATE TABLE `dts_document_versions` (
  `id` int(11) NOT NULL,
  `document_id` int(11) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `revision_comment` text DEFAULT NULL,
  `previous_status` varchar(100) DEFAULT NULL,
  `version` int(11) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dts_notifications`
--

CREATE TABLE `dts_notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dts_workflow`
--

CREATE TABLE `dts_workflow` (
  `id` int(11) NOT NULL,
  `document_id` int(11) DEFAULT NULL,
  `from_user` int(11) DEFAULT NULL,
  `to_user` int(11) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `action_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dts_workflow_actions`
--

CREATE TABLE `dts_workflow_actions` (
  `id` int(11) NOT NULL,
  `document_id` int(11) DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `action_level` int(11) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dts_workflow_log`
--

CREATE TABLE `dts_workflow_log` (
  `id` int(11) NOT NULL,
  `document_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `from_level` int(11) DEFAULT NULL,
  `to_level` int(11) DEFAULT NULL,
  `performed_by` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dts_workflow_rules`
--

CREATE TABLE `dts_workflow_rules` (
  `id` int(11) NOT NULL,
  `document_type` varchar(100) DEFAULT NULL,
  `step_order` int(11) DEFAULT NULL,
  `role_required` varchar(100) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `email`, `phone`, `message`, `created_at`) VALUES
(1, 'simphen20@gmail.com', '+250783673863', 'I would like to talk to you Developer', '2026-05-11 09:30:54'),
(2, 'simphen20@gmail.com', '+250783673863', 'I would like to talk to you Developer', '2026-05-11 09:36:29');

-- --------------------------------------------------------

--
-- Table structure for table `goods_received_notes`
--

CREATE TABLE `goods_received_notes` (
  `id` int(11) NOT NULL,
  `grn_number` varchar(50) NOT NULL,
  `grn_date` date NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `purchase_order_id` int(11) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `movement_type` varchar(50) DEFAULT 'Service/Goods Receipt',
  `total_amount` decimal(18,2) DEFAULT NULL,
  `status` enum('Pending','Posted') DEFAULT 'Pending',
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `goods_received_notes`
--

INSERT INTO `goods_received_notes` (`id`, `grn_number`, `grn_date`, `supplier_id`, `purchase_order_id`, `reference_no`, `movement_type`, `total_amount`, `status`, `created_by`) VALUES
(69, 'GRN-20260507015156', '2026-05-07', 1, 77, 'INV-20260507015156', 'Service/Goods Receipt', 350000.00, 'Pending', 2),
(70, 'GRN-20260507031656', '2026-05-07', 3, 80, 'INV-20260507031656', 'Service/Goods Receipt', 232500.00, 'Pending', 2),
(71, 'GRN-20260507032325', '2026-05-07', 3, 80, 'INV-20260507032325', 'Service/Goods Receipt', 232500.00, 'Pending', 2),
(72, 'GRN-20260507033154', '2026-05-07', 1, 81, 'INV-20260507033154', 'Service/Goods Receipt', 165000.00, 'Pending', 2);

-- --------------------------------------------------------

--
-- Table structure for table `grn_items`
--

CREATE TABLE `grn_items` (
  `id` int(11) NOT NULL,
  `grn_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `service_name` varchar(255) DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit_price` decimal(18,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(18,2) NOT NULL DEFAULT 0.00,
  `gl_code` varchar(20) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `grn_items`
--

INSERT INTO `grn_items` (`id`, `grn_id`, `item_id`, `service_name`, `quantity`, `unit_price`, `line_total`, `gl_code`, `account_name`, `created_at`) VALUES
(72, 70, NULL, 'Pen', 15.00, 5000.00, 75000.00, '15110', NULL, '2026-05-07 01:16:56'),
(73, 70, NULL, 'Rim of Paper', 35.00, 4500.00, 157500.00, '15110', NULL, '2026-05-07 01:16:56'),
(74, 71, NULL, 'Pen', 15.00, 5000.00, 75000.00, '15110', NULL, '2026-05-07 01:23:25'),
(75, 71, NULL, 'Rim of Paper', 35.00, 4500.00, 157500.00, '15110', NULL, '2026-05-07 01:23:25'),
(76, 72, NULL, 'Pen', 30.00, 5500.00, 165000.00, '15110', NULL, '2026-05-07 01:31:54');

--
-- Triggers `grn_items`
--
DELIMITER $$
CREATE TRIGGER `after_grn_item_insert` AFTER INSERT ON `grn_items` FOR EACH ROW BEGIN
    DECLARE found_item_id INT;
    SET found_item_id = NEW.item_id;

    -- SELF-HEALING: If item_id is NULL, try to find it by name
    IF found_item_id IS NULL THEN
        SET found_item_id = (SELECT id FROM inventory_items WHERE item_name = NEW.service_name LIMIT 1);
    END IF;

    -- Now, only post if we actually found an ID (to avoid service-only rows)
    IF found_item_id IS NOT NULL THEN
        INSERT INTO stock_movements (
            movement_date,
            movement_type,
            item_id,
            quantity,
            unit_cost,
            reference_no,
            notes
        )
        VALUES (
            CURRENT_DATE,
            'Receipt',
            found_item_id,
            NEW.quantity,
            NEW.unit_price,
            CAST(NEW.grn_id AS CHAR),
            CONCAT('Auto-GRN: ', NEW.service_name)
        );
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_prevent_over_receive` BEFORE INSERT ON `grn_items` FOR EACH ROW BEGIN
    SET @ordered = (SELECT ordered_qty FROM purchase_order_items WHERE po_id = (SELECT purchase_order_id FROM goods_received_notes WHERE id = NEW.grn_id) AND (item_id = NEW.item_id OR service_name = NEW.service_name) LIMIT 1);
    
    IF NEW.quantity > @ordered THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Double Entry Error: Received quantity exceeds Purchase Order quantity.';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `hr_advances`
--

CREATE TABLE `hr_advances` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `type` enum('Advance','Recovery') NOT NULL,
  `description` text DEFAULT NULL,
  `date_posted` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hr_advances`
--

INSERT INTO `hr_advances` (`id`, `employee_id`, `amount`, `type`, `description`, `date_posted`) VALUES
(16, 2, 20000.00, 'Recovery', 'Penalty Charge: jjjjjjjjjjjjjjjjj', '2026-05-06 03:51:01'),
(21, 4, -11363.64, 'Advance', 'Approved overtime claim', '2026-05-06 15:12:27'),
(22, 2, -17045.45, 'Advance', 'Approved overtime claim', '2026-05-06 15:20:31'),
(23, 4, 11363.64, 'Recovery', 'Reversal of overtime claim', '2026-05-06 15:20:43'),
(24, 6, 35000.00, 'Advance', 'ffffffffffooooooooooooooooo', '2026-05-06 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `hr_advance_requests`
--

CREATE TABLE `hr_advance_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `request_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Paid') DEFAULT 'Pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hr_advance_requests`
--

INSERT INTO `hr_advance_requests` (`id`, `employee_id`, `request_date`, `amount`, `reason`, `status`, `approved_by`, `approved_at`, `paid_at`, `created_at`) VALUES
(1, 6, '2026-05-06', 35000.00, 'ffffffffffooooooooooooooooo', 'Paid', 10, '2026-05-06 17:37:45', '2026-05-06 17:55:28', '2026-05-06 15:34:53');

-- --------------------------------------------------------

--
-- Table structure for table `hr_attendance`
--

CREATE TABLE `hr_attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `attendance_date` date DEFAULT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` enum('Present','Absent','Late','Half Day') DEFAULT 'Present',
  `remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hr_documents`
--

CREATE TABLE `hr_documents` (
  `id` int(11) NOT NULL,
  `related_id` int(11) NOT NULL,
  `module` varchar(50) DEFAULT 'budget',
  `title` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hr_employees`
--

CREATE TABLE `hr_employees` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `department` varchar(50) NOT NULL,
  `designation` varchar(50) NOT NULL,
  `net_salary` decimal(15,2) DEFAULT NULL,
  `net_pay` decimal(15,2) DEFAULT 0.00,
  `join_date` date NOT NULL,
  `photo` varchar(255) DEFAULT 'default_avatar.png',
  `status` varchar(20) DEFAULT 'Active',
  `gross_salary` decimal(15,2) DEFAULT 0.00,
  `housing_allowance` decimal(15,2) DEFAULT 0.00,
  `transport_allowance` decimal(15,2) DEFAULT 0.00,
  `last_paid_month` varchar(20) DEFAULT '',
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `contract_type` varchar(50) DEFAULT 'Permanent'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hr_employees`
--

INSERT INTO `hr_employees` (`id`, `employee_id`, `full_name`, `email`, `phone`, `department`, `designation`, `net_salary`, `net_pay`, `join_date`, `photo`, `status`, `gross_salary`, `housing_allowance`, `transport_allowance`, `last_paid_month`, `contract_start_date`, `contract_end_date`, `contract_type`) VALUES
(1, 'EMP-001', 'Staff -02', 'staff1@company.com', '001', 'Finance', 'Clinical Director', 526177.00, 600000.00, '2026-04-30', 'default_avatar.png', 'Active', 918071.92, 0.00, 0.00, 'May 2026', NULL, NULL, 'Permanent'),
(2, 'EMP-002', 'Staff -01', 'staff2@company.com', '002', 'Finance', 'Managing Director', 442223.00, 500000.00, '2026-04-30', 'default_avatar.png', 'Active', 760887.26, 0.00, 0.00, 'May 2026', NULL, NULL, 'Permanent'),
(3, 'EMP-003', 'Staff -05', 'staff3@company.com', '003', 'Operations', 'Clinic Assistant', 232339.00, 250000.00, '2026-04-30', 'default_avatar.png', 'Active', 367932.72, 0.00, 0.00, 'May 2026', NULL, NULL, 'Permanent'),
(4, 'EMP -004', 'Staff -03', 'amos@gmail.com', 'Contract 04', 'Finance', 'Accountant', 358270.00, 400000.00, '2026-05-01', '1777629259_Staff-04.jpg', 'Active', 603705.94, 0.00, 0.00, 'May 2026', NULL, NULL, 'Permanent'),
(5, 'EMP -005', 'Staff -04', 'isack@gmail.com', '0782412300', 'Operations', 'Clinic Assistant', 450000.00, 0.00, '2026-05-01', 'default_avatar.png', 'Active', 775449.37, 155090.05, 232635.07, '', NULL, NULL, 'Permanent'),
(6, 'EMP -006', 'Staff -07', 'nantume@gmail.com', '0783542185', 'Administration', 'Receptionist', 300000.00, 0.00, '2026-05-01', 'default_avatar.png', 'Active', 494611.36, 0.00, 0.00, '', NULL, NULL, 'Permanent'),
(7, 'EMP -007', 'Staff -06', 'marry@gmail.com', '0788415210', 'Administration', 'Cleaner', 200001.00, 0.00, '2026-05-02', 'default_avatar.png', 'Active', 307386.79, 0.00, 0.00, '', '2026-05-02', '2029-05-31', 'Permanent');

-- --------------------------------------------------------

--
-- Table structure for table `hr_employee_contracts`
--

CREATE TABLE `hr_employee_contracts` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `contract_title` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `contract_file` varchar(255) DEFAULT NULL,
  `status` enum('Active','Expired','Terminated') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hr_employee_documents`
--

CREATE TABLE `hr_employee_documents` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `document_title` varchar(255) NOT NULL,
  `document_file` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hr_exit_clearance`
--

CREATE TABLE `hr_exit_clearance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `clearance_item` varchar(255) DEFAULT NULL,
  `cleared_by` varchar(100) DEFAULT NULL,
  `status` enum('Pending','Cleared') DEFAULT 'Pending',
  `remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hr_hr_transactions`
--

CREATE TABLE `hr_hr_transactions` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `type` enum('Overtime','Casual','Penalty') DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `gl_debit` int(11) DEFAULT NULL,
  `gl_credit` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `transaction_date` date DEFAULT NULL,
  `posted_to_gl` enum('No','Yes') DEFAULT 'No'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hr_leave_requests`
--

CREATE TABLE `hr_leave_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `leave_type_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `approved_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hr_leave_types`
--

CREATE TABLE `hr_leave_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `paid` enum('Yes','No') DEFAULT 'Yes'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hr_leave_types`
--

INSERT INTO `hr_leave_types` (`id`, `name`, `paid`) VALUES
(1, 'Sick Leave', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `hr_overtime_requests`
--

CREATE TABLE `hr_overtime_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `request_date` date NOT NULL,
  `hours` decimal(10,2) NOT NULL DEFAULT 0.00,
  `claim_amount` decimal(15,2) DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hr_overtime_requests`
--

INSERT INTO `hr_overtime_requests` (`id`, `employee_id`, `request_date`, `hours`, `claim_amount`, `reason`, `status`, `created_at`) VALUES
(3, 4, '2026-05-06', 5.00, 11363.64, 'vvvvvvvvvvvvvuuuuuuuu', 'Rejected', '2026-05-06 13:11:52'),
(4, 2, '2026-05-06', 6.00, 17045.45, 'kkkkkkkkkkkkke', 'Approved', '2026-05-06 13:19:11');

-- --------------------------------------------------------

--
-- Table structure for table `hr_payments`
--

CREATE TABLE `hr_payments` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `payment_month` varchar(20) DEFAULT NULL,
  `gross_salary` decimal(15,2) DEFAULT NULL,
  `advance_deduction` decimal(15,2) DEFAULT NULL,
  `net_payout` decimal(15,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `gl_account` varchar(10) DEFAULT NULL,
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hr_staff`
--

CREATE TABLE `hr_staff` (
  `id` int(11) NOT NULL,
  `staff_id` varchar(20) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `department` varchar(50) DEFAULT NULL,
  `designation` varchar(50) DEFAULT NULL,
  `basic_salary` decimal(15,2) DEFAULT NULL,
  `bank_account` varchar(50) DEFAULT NULL,
  `status` enum('Active','Suspended','Terminated') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ifrs17_groups`
--

CREATE TABLE `ifrs17_groups` (
  `id` int(11) NOT NULL,
  `group_id` varchar(50) NOT NULL,
  `model_type` enum('BBA','VFA','PAA') DEFAULT 'BBA',
  `pvfcf` decimal(15,2) DEFAULT 0.00,
  `risk_adj` decimal(15,2) DEFAULT 0.00,
  `csm` decimal(15,2) DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'Balanced',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ifrs_contracts`
--

CREATE TABLE `ifrs_contracts` (
  `id` int(11) NOT NULL,
  `contract_number` varchar(50) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `portfolio_id` int(11) DEFAULT NULL,
  `cohort_year` year(4) NOT NULL,
  `profitability` enum('onerous','non-onerous','remaining') NOT NULL,
  `measurement_model` enum('GMM','PAA','VFA') DEFAULT 'GMM',
  `inception_date` date NOT NULL,
  `coverage_end_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ifrs_csm_rollforward`
--

CREATE TABLE `ifrs_csm_rollforward` (
  `id` int(11) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `reporting_period` date NOT NULL,
  `opening_csm` decimal(18,2) DEFAULT NULL,
  `interest_accrual` decimal(18,2) DEFAULT NULL,
  `new_contracts` decimal(18,2) DEFAULT NULL,
  `release_to_revenue` decimal(18,2) DEFAULT NULL,
  `changes_in_assumptions` decimal(18,2) DEFAULT NULL,
  `closing_csm` decimal(18,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ifrs_fulfilment_cashflows`
--

CREATE TABLE `ifrs_fulfilment_cashflows` (
  `id` int(11) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `estimate_date` date NOT NULL,
  `cashflow_type` enum('premium_in','claim_out','expense') NOT NULL,
  `undiscounted_amount` decimal(18,2) NOT NULL,
  `discount_rate` decimal(6,4) DEFAULT NULL,
  `present_value` decimal(18,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ifrs_portfolios`
--

CREATE TABLE `ifrs_portfolios` (
  `id` int(11) NOT NULL,
  `portfolio_name` varchar(100) NOT NULL,
  `risk_type` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ifrs_risk_adjustment`
--

CREATE TABLE `ifrs_risk_adjustment` (
  `id` int(11) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `ra_amount` decimal(18,2) DEFAULT NULL,
  `confidence_level` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_items`
--

CREATE TABLE `inventory_items` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `item_code` varchar(50) NOT NULL,
  `item_name` varchar(150) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `sub_category` varchar(100) DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `quantity` decimal(12,2) DEFAULT 0.00,
  `unit_cost` decimal(18,2) DEFAULT NULL,
  `gl_code` varchar(20) DEFAULT '11001',
  `valuation_method` enum('FIFO','Weighted_Average') DEFAULT 'Weighted_Average',
  `reorder_level` int(11) DEFAULT 10
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_items`
--

INSERT INTO `inventory_items` (`id`, `category_id`, `item_code`, `item_name`, `category`, `sub_category`, `unit`, `quantity`, `unit_cost`, `gl_code`, `valuation_method`, `reorder_level`) VALUES
(4, 8, 'MED*001', 'soap', 'Cleaning Supplies', 'Consummables', 'Pcs', -28.00, 2500.00, '11001', 'Weighted_Average', 10),
(5, 6, 'MED 002', 'Pen', 'Office Stationary', 'Consummables', 'Box', -15.00, 5000.00, '11001', 'Weighted_Average', 10),
(6, 6, 'MED 003', 'Rim of Paper', 'Office Stationary', 'Consummables', 'Rim', -8.00, 4500.00, '11001', 'Weighted_Average', 10);

--
-- Triggers `inventory_items`
--
DELIMITER $$
CREATE TRIGGER `trg_audit_inventory_update` AFTER UPDATE ON `inventory_items` FOR EACH ROW BEGIN
    INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values)
    VALUES (
        NULL, -- System automated
        'QUANTITY_CHANGE',
        'inventory_items',
        NEW.id,
        JSON_OBJECT('qty', OLD.quantity, 'cost', OLD.unit_cost),
        JSON_OBJECT('qty', NEW.quantity, 'cost', NEW.unit_cost)
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `investments`
--

CREATE TABLE `investments` (
  `id` int(11) NOT NULL,
  `investment_type` enum('Bonds','Equities','Deposits','Real_Estate') NOT NULL,
  `description` varchar(200) DEFAULT NULL,
  `acquisition_date` date DEFAULT NULL,
  `amount` decimal(18,2) DEFAULT NULL,
  `current_value` decimal(18,2) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inv_assets`
--

CREATE TABLE `inv_assets` (
  `id` int(11) NOT NULL,
  `asset_name` varchar(255) NOT NULL,
  `asset_type` varchar(100) NOT NULL,
  `principal_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `maturity_date` date DEFAULT NULL,
  `interest_rate` decimal(5,2) DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journals`
--

CREATE TABLE `journals` (
  `id` int(11) NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `journal_date` date NOT NULL,
  `journal_reference` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `period` varchar(7) NOT NULL,
  `initiated_by` int(11) NOT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `confirmed_by` int(11) DEFAULT NULL,
  `status` enum('draft','initiated','processed','verified','confirmed','posted','rejected') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `journals`
--

INSERT INTO `journals` (`id`, `reference`, `journal_date`, `journal_reference`, `description`, `period`, `initiated_by`, `processed_by`, `verified_by`, `confirmed_by`, `status`, `created_at`) VALUES
(17, 'VENDOR-INV-INV-20260507015156', '2026-05-07', 'JR-20260507061312', 'Vendor payment for Invoice #INV-20260507015156', '2026-05', 5, NULL, NULL, NULL, 'posted', '2026-05-07 04:13:12'),
(18, 'VENDOR-INV-INV-20260507031656', '2026-05-07', 'JR-20260507062138', 'Vendor payment for Invoice #INV-20260507031656', '2026-05', 5, NULL, NULL, NULL, 'posted', '2026-05-07 04:21:38'),
(19, 'INV-20260507092449', '2026-05-07', 'JR-20260507092449', 'General services offered', '2026-05', 5, NULL, NULL, NULL, 'posted', '2026-05-07 07:24:49');

-- --------------------------------------------------------

--
-- Table structure for table `journal_entries`
--

CREATE TABLE `journal_entries` (
  `id` int(11) NOT NULL,
  `transaction_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `account_code` varchar(20) NOT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `supplier_name` varchar(255) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `supplier_code` varchar(50) DEFAULT NULL,
  `gl_code` varchar(20) NOT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `debit` decimal(15,2) DEFAULT 0.00,
  `credit` decimal(15,2) DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `transaction_type` varchar(50) DEFAULT NULL,
  `reference` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `journal_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `journal_entries`
--

INSERT INTO `journal_entries` (`id`, `transaction_date`, `due_date`, `account_code`, `full_name`, `supplier_name`, `member_id`, `supplier_code`, `gl_code`, `account_name`, `debit`, `credit`, `description`, `transaction_type`, `reference`, `created_at`, `journal_id`) VALUES
(451, '2026-05-06', NULL, '16120', 'Bladly Limited', NULL, 2, NULL, '16120', 'Staff Advances', 20000.00, 0.00, 'Penalty Charge: jjjjjjjjjjjjjjjjj', 'HR Penalty', 'EMP-002', '2026-05-06 01:51:01', NULL),
(452, '2026-05-06', NULL, '41100', 'Bladly Limited', NULL, 2, NULL, '41100', 'Patients Contributions', 0.00, 20000.00, 'Penalty Charge: jjjjjjjjjjjjjjjjj', 'HR Penalty', 'EMP-002', '2026-05-06 01:51:01', NULL),
(453, '2026-05-06', NULL, '51100', NULL, NULL, NULL, NULL, '51100', NULL, 4228045.36, 0.00, 'Monthly Payroll Posting - May 2026', NULL, 'PAYROLL-202605', '2026-05-06 02:01:10', NULL),
(454, '2026-05-06', NULL, '21310', NULL, NULL, NULL, NULL, '21310', NULL, 0.00, 1016413.61, 'Monthly Payroll Posting - May 2026', NULL, 'PAYROLL-202605', '2026-05-06 02:01:10', NULL),
(455, '2026-05-06', NULL, '21320', NULL, NULL, NULL, NULL, '21320', NULL, 0.00, 355155.81, 'Monthly Payroll Posting - May 2026', NULL, 'PAYROLL-202605', '2026-05-06 02:01:10', NULL),
(456, '2026-05-06', NULL, '21330', NULL, NULL, NULL, NULL, '21330', NULL, 0.00, 317103.40, 'Monthly Payroll Posting - May 2026', NULL, 'PAYROLL-202605', '2026-05-06 02:01:10', NULL),
(457, '2026-05-06', NULL, '21340', NULL, NULL, NULL, NULL, '21340', NULL, 0.00, 17757.79, 'Monthly Payroll Posting - May 2026', NULL, 'PAYROLL-202605', '2026-05-06 02:01:10', NULL),
(458, '2026-05-06', NULL, '21350', NULL, NULL, NULL, NULL, '21350', NULL, 0.00, 12608.07, 'Monthly Payroll Posting - May 2026', NULL, 'PAYROLL-202605', '2026-05-06 02:01:10', NULL),
(459, '2026-05-06', NULL, '21200', NULL, NULL, NULL, NULL, '21200', NULL, 0.00, 2509006.68, 'Monthly Payroll Posting - May 2026', NULL, 'PAYROLL-202605', '2026-05-06 02:01:10', NULL),
(468, '2026-05-06', NULL, '51000', 'Staff -03', NULL, NULL, NULL, '51000', 'Other staff Claims Cost', 11363.64, 0.00, 'Approved overtime claim for Staff -03 (5 hrs)', 'Overtime Claim', 'OT-APP-3', '2026-05-06 13:12:27', NULL),
(469, '2026-05-06', NULL, '16120', 'Staff -03', NULL, NULL, NULL, '16120', 'Staff Advances', 0.00, 11363.64, 'Approved overtime claim for Staff -03 (5 hrs)', 'Overtime Claim', 'OT-APP-3', '2026-05-06 13:12:27', NULL),
(470, '2026-05-06', NULL, '51000', 'Staff -01', NULL, NULL, NULL, '51000', 'Other staff Claims Cost', 17045.45, 0.00, 'Approved overtime claim for Staff -01 (6 hrs)', 'Overtime Claim', 'OT-APP-4', '2026-05-06 13:20:31', NULL),
(471, '2026-05-06', NULL, '16120', 'Staff -01', NULL, NULL, NULL, '16120', 'Staff Advances', 0.00, 17045.45, 'Approved overtime claim for Staff -01 (6 hrs)', 'Overtime Claim', 'OT-APP-4', '2026-05-06 13:20:31', NULL),
(472, '2026-05-06', NULL, '16120', 'Staff -03', NULL, NULL, NULL, '16120', 'Staff Advances', 11363.64, 0.00, 'Reversal of overtime claim for Staff -03', 'Overtime Reversal', 'OT-REV-3', '2026-05-06 13:20:43', NULL),
(473, '2026-05-06', NULL, '51000', 'Staff -03', NULL, NULL, NULL, '51000', 'Other staff Claims Cost', 0.00, 11363.64, 'Reversal of overtime claim for Staff -03', 'Overtime Reversal', 'OT-REV-3', '2026-05-06 13:20:43', NULL),
(474, '2026-05-06', NULL, '16120', 'Staff -07', NULL, NULL, NULL, '16120', 'Staff Advances', 35000.00, 0.00, 'Staff Advance: Staff -07 - ffffffffffooooooooooooooooo', NULL, 'ADV-BEB616', '2026-05-06 15:55:28', NULL),
(475, '2026-05-06', NULL, '17200', 'Staff -07', NULL, NULL, NULL, '17200', 'Bank Operating', 0.00, 35000.00, 'Staff Advance: Staff -07 - ffffffffffooooooooooooooooo', NULL, 'ADV-BEB616', '2026-05-06 15:55:28', NULL),
(478, '2026-05-07', NULL, '11100', 'Bladly Limited', NULL, 2, NULL, '11100', 'Furniture & Fittings', 750000.00, 0.00, 'Fixed Asset Acquisition - Machinery', NULL, 'ASSET-REG-PO-20260507-9422', '2026-05-06 23:57:40', NULL),
(479, '2026-05-07', NULL, '21110', 'Bladly Limited', NULL, 2, NULL, '21110', 'Trade Payables', 0.00, 750000.00, 'Fixed Asset Acquisition via PO: PO-20260507-9422', NULL, 'ASSET-REG-PO-20260507-9422', '2026-05-06 23:57:40', NULL),
(483, '2026-05-07', NULL, '15110', NULL, NULL, 3, NULL, '15110', 'Stock inflow', 75000.00, 0.00, 'Stock Inflow: Pen (Ref: INV-20260507031656)', NULL, 'GRN-20260507031656', '2026-05-07 01:16:56', NULL),
(484, '2026-05-07', NULL, '15110', NULL, NULL, 3, NULL, '15110', 'Stock inflow', 157500.00, 0.00, 'Stock Inflow: Rim of Paper (Ref: INV-20260507031656)', NULL, 'GRN-20260507031656', '2026-05-07 01:16:56', NULL),
(485, '2026-05-07', NULL, '21110', NULL, NULL, 3, NULL, '21110', 'Trade Payables', 0.00, 232500.00, 'Payable for GRN GRN-20260507031656 / Vendor Ref INV-20260507031656', NULL, 'GRN-20260507031656', '2026-05-07 01:16:56', NULL),
(486, '2026-05-07', NULL, '15110', NULL, NULL, 3, NULL, '15110', 'Stock inflow', 75000.00, 0.00, 'Stock Inflow: Pen (Ref: INV-20260507032325)', NULL, 'GRN-20260507032325', '2026-05-07 01:23:25', NULL),
(487, '2026-05-07', NULL, '15110', NULL, NULL, 3, NULL, '15110', 'Stock inflow', 157500.00, 0.00, 'Stock Inflow: Rim of Paper (Ref: INV-20260507032325)', NULL, 'GRN-20260507032325', '2026-05-07 01:23:25', NULL),
(488, '2026-05-07', NULL, '21110', NULL, NULL, 3, NULL, '21110', 'Trade Payables', 0.00, 232500.00, 'Payable for GRN GRN-20260507032325 / Vendor Ref INV-20260507032325', NULL, 'GRN-20260507032325', '2026-05-07 01:23:25', NULL),
(489, '2026-05-07', NULL, '15110', 'Adams Rwengo', NULL, 1, NULL, '15110', 'Stock inflow', 165000.00, 0.00, 'Stock Inflow: Pen (Ref: INV-20260507033154)', NULL, 'GRN-20260507033154', '2026-05-07 01:31:54', NULL),
(490, '2026-05-07', NULL, '21110', 'Adams Rwengo', NULL, 1, NULL, '21110', 'Trade Payables', 0.00, 165000.00, 'Payable for GRN GRN-20260507033154 / Vendor Ref INV-20260507033154', NULL, 'GRN-20260507033154', '2026-05-07 01:31:54', NULL),
(491, '2026-05-07', NULL, '50001', 'Bladly Limited', NULL, 2, NULL, '50001', 'Stock Consumed Expense', 35000.00, 0.00, 'Stock Issue: Pen Qty 7', NULL, 'ISSUE-20260507040711', '2026-05-07 02:07:11', NULL),
(492, '2026-05-07', NULL, '15110', 'Bladly Limited', NULL, 2, NULL, '15110', 'Stock inflow', 0.00, 35000.00, 'Stock Issue: Pen Qty 7', NULL, 'ISSUE-20260507040711', '2026-05-07 02:07:11', NULL),
(493, '2026-05-07', NULL, '21110', NULL, 'XXL LIMITED', NULL, '1', '21110', 'Trade Payables', 100000.00, 0.00, 'Settlement of vendor invoice', 'VENDOR_PAYMENT', 'VENDOR-INV-INV-20260507015156', '2026-05-07 04:13:12', NULL),
(494, '2026-05-07', NULL, '17200', NULL, 'XXL LIMITED', NULL, '1', '17200', 'Bank Operating', 0.00, 100000.00, 'Cash/Bank payment to supplier', 'VENDOR_PAYMENT', 'VENDOR-INV-INV-20260507015156', '2026-05-07 04:13:12', NULL),
(495, '2026-05-07', NULL, '21110', NULL, 'Morgan limited', NULL, '3', '21110', 'Trade Payables', 232500.00, 0.00, 'Settlement of vendor invoice', 'VENDOR_PAYMENT', 'VENDOR-INV-INV-20260507031656', '2026-05-07 04:21:38', NULL),
(496, '2026-05-07', NULL, '17200', NULL, 'Morgan limited', NULL, '3', '17200', 'Bank Operating', 0.00, 232500.00, 'Cash/Bank payment to supplier', 'VENDOR_PAYMENT', 'VENDOR-INV-INV-20260507031656', '2026-05-07 04:21:38', NULL),
(497, '2026-05-07', NULL, '50001', NULL, NULL, 5, NULL, '50001', 'Stock consumed Expense', 15000.00, 0.00, 'Issue: Pen (Qty: 3) to Finance & Accounting', NULL, 'ISSUE-20260507073829', '2026-05-07 05:38:29', NULL),
(498, '2026-05-07', NULL, '15110', NULL, NULL, 5, NULL, '15110', 'Stock inflow', 0.00, 15000.00, 'Issue: Pen (Qty: 3) to Finance & Accounting', NULL, 'ISSUE-20260507073829', '2026-05-07 05:38:29', NULL),
(499, '2026-05-07', NULL, '50001', NULL, NULL, 5, NULL, '50001', 'Stock consumed Expense', 22500.00, 0.00, 'Stock Issue: Rim of Paper (Qty: 5) - Req: admin', NULL, 'ISSUE-20260507074856', '2026-05-07 05:48:56', NULL),
(500, '2026-05-07', NULL, '15110', NULL, NULL, 5, NULL, '15110', 'Stock inflow', 0.00, 22500.00, 'Stock Issue: Rim of Paper (Qty: 5) - Req: admin', NULL, 'ISSUE-20260507074856', '2026-05-07 05:48:56', NULL),
(501, '2026-05-07', NULL, '16000', 'Adams Rwengo', NULL, 1, NULL, '16000', 'Private Individuals Patients', 23600000.00, 0.00, 'Accounts Receivable - Sales Invoice', 'SALES_INVOICE', 'INV-20260507092449', '2026-05-07 07:24:49', NULL),
(502, '2026-05-07', NULL, '41100', 'Adams Rwengo', NULL, 1, NULL, '41100', 'Patients Contributions', 0.00, 20000000.00, 'Consultancy Services', 'SALES_INVOICE', 'INV-20260507092449', '2026-05-07 07:24:49', NULL),
(503, '2026-05-07', NULL, '21370', 'Adams Rwengo', NULL, 1, NULL, '21370', 'VAT 18%', 0.00, 3600000.00, 'VAT 18% Liability', 'SALES_INVOICE', 'INV-20260507092449', '2026-05-07 07:24:49', NULL),
(504, '2026-05-07', NULL, '11100', NULL, NULL, 5, NULL, '11100', 'Furniture & Fittings', 1225000.00, 0.00, 'Fixed Asset Acquisition - Furniture', NULL, 'ASSET-REG-PO-20260507-6724', '2026-05-07 08:39:57', NULL),
(505, '2026-05-07', NULL, '21110', NULL, NULL, 5, NULL, '21110', 'Trade Payables', 0.00, 1225000.00, 'Fixed Asset Acquisition via PO: PO-20260507-6724', NULL, 'ASSET-REG-PO-20260507-6724', '2026-05-07 08:39:57', NULL),
(515, '2026-05-07', NULL, '11100', NULL, NULL, 5, NULL, '11100', 'Furniture & Fittings', 340000.00, 0.00, 'Fixed Asset Acquisition - Furniture', NULL, 'ASSET-REG-PO-20260507-7203', '2026-05-07 09:19:15', NULL),
(516, '2026-05-07', NULL, '21110', NULL, NULL, 5, NULL, '21110', 'Trade Payables', 0.00, 340000.00, 'Fixed Asset Acquisition via PO: PO-20260507-7203', NULL, 'ASSET-REG-PO-20260507-7203', '2026-05-07 09:19:15', NULL),
(517, '2026-05-07', NULL, '17200', 'Adams Rwengo', NULL, 1, NULL, '17200', 'Bank Operating', 9000000.00, 0.00, 'Receipt REC-20260507113925 from Adams Rwengo', 'RECEIPT', '0', '2026-05-07 09:40:21', NULL),
(518, '2026-05-07', NULL, '16000', 'Adams Rwengo', NULL, 1, NULL, '16000', 'Private Individuals Patients', 0.00, 9000000.00, 'Settlement Invoice INV-20260507092449', 'RECEIPT', 'REC-20260507113925', '2026-05-07 09:40:21', NULL),
(519, '2026-05-07', NULL, '50000', NULL, NULL, 5, NULL, '50000', 'General Expenses', 350000.00, 0.00, 'Edited GRN: Consultancy services', NULL, 'GRN-20260507015156', '2026-05-08 03:06:12', NULL),
(520, '2026-05-07', NULL, '21110', NULL, NULL, 5, NULL, '21110', 'Trade Payables', 0.00, 350000.00, 'GRN Update: GRN-20260507015156', NULL, 'GRN-20260507015156', '2026-05-08 03:06:12', NULL),
(521, '2026-05-16', NULL, '16100', 'RSSB', NULL, 4, NULL, '16100', 'Insurance Portion', 76500.00, 0.00, 'Debit Allocation: Insurance Portion (REAL-TEST-777-INS)', 'Sales', 'REAL-TEST-777-INS', '2026-05-16 08:07:38', NULL),
(522, '2026-05-16', NULL, '41000', 'RSSB', NULL, 4, NULL, '41000', 'Insurance Portion', 0.00, 76500.00, 'Credit Allocation: Insurance Portion (REAL-TEST-777-INS)', 'Sales', 'REAL-TEST-777-INS', '2026-05-16 08:07:38', NULL),
(523, '2026-05-16', NULL, '16110', 'Emmanuel Nsengiyumva', NULL, 3, NULL, '16110', 'Patient Co-pay', 13500.00, 0.00, 'Debit Allocation: Patient Co-pay (REAL-TEST-777-PAT)', 'Sales', 'REAL-TEST-777-PAT', '2026-05-16 08:07:38', NULL),
(524, '2026-05-16', NULL, '41100', 'Emmanuel Nsengiyumva', NULL, 3, NULL, '41100', 'Patient Co-pay', 0.00, 13500.00, 'Credit Allocation: Patient Co-pay (REAL-TEST-777-PAT)', 'Sales', 'REAL-TEST-777-PAT', '2026-05-16 08:07:38', NULL),
(525, '2026-05-16', NULL, '16000', 'Eric Gasana', NULL, 5, NULL, '16000', 'Private Patient', 45000.00, 0.00, 'Debit Allocation: Private Patient (REAL-PRIVATE-999)', 'Sales', 'REAL-PRIVATE-999', '2026-05-16 08:40:12', NULL),
(526, '2026-05-16', NULL, '40000', 'Eric Gasana', NULL, 5, NULL, '40000', 'Private Patient', 0.00, 45000.00, 'Credit Allocation: Private Patient (REAL-PRIVATE-999)', 'Sales', 'REAL-PRIVATE-999', '2026-05-16 08:40:12', NULL),
(527, '2026-05-16', NULL, '16100', 'RSSB', NULL, 7, NULL, '16100', 'Insurance Portion', 36000.00, 0.00, 'Debit Allocation: Insurance Portion (BATCH-INSURED-01-INS)', 'Sales', 'BATCH-INSURED-01-INS', '2026-05-16 10:03:37', NULL),
(528, '2026-05-16', NULL, '41000', 'RSSB', NULL, 7, NULL, '41000', 'Insurance Portion', 0.00, 36000.00, 'Credit Allocation: Insurance Portion (BATCH-INSURED-01-INS)', 'Sales', 'BATCH-INSURED-01-INS', '2026-05-16 10:03:37', NULL),
(529, '2026-05-16', NULL, '16110', 'Claudine Mutoni', NULL, 6, NULL, '16110', 'Patient Co-pay', 4000.00, 0.00, 'Debit Allocation: Patient Co-pay (BATCH-INSURED-01-PAT)', 'Sales', 'BATCH-INSURED-01-PAT', '2026-05-16 10:03:37', NULL),
(530, '2026-05-16', NULL, '41100', 'Claudine Mutoni', NULL, 6, NULL, '41100', 'Patient Co-pay', 0.00, 4000.00, 'Credit Allocation: Patient Co-pay (BATCH-INSURED-01-PAT)', 'Sales', 'BATCH-INSURED-01-PAT', '2026-05-16 10:03:37', NULL),
(531, '2026-05-16', NULL, '16000', 'Innocent Habimana', NULL, 8, NULL, '16000', 'Private Patient', 25000.00, 0.00, 'Debit Allocation: Private Patient (BATCH-PRIVATE-02)', 'Sales', 'BATCH-PRIVATE-02', '2026-05-16 10:03:37', NULL),
(532, '2026-05-16', NULL, '40000', 'Innocent Habimana', NULL, 8, NULL, '40000', 'Private Patient', 0.00, 25000.00, 'Credit Allocation: Private Patient (BATCH-PRIVATE-02)', 'Sales', 'BATCH-PRIVATE-02', '2026-05-16 10:03:37', NULL),
(533, '2026-05-16', NULL, '16100', 'RSSB', NULL, 7, NULL, '16100', 'Insurance Portion', 45000.00, 0.00, 'Debit Allocation: Insurance Portion (GRP-MUTUELLE-01-INS)', 'Sales', 'GRP-MUTUELLE-01-INS', '2026-05-16 10:28:24', NULL),
(534, '2026-05-16', NULL, '41000', 'RSSB', NULL, 7, NULL, '41000', 'Insurance Portion', 0.00, 45000.00, 'Credit Allocation: Insurance Portion (GRP-MUTUELLE-01-INS)', 'Sales', 'GRP-MUTUELLE-01-INS', '2026-05-16 10:28:24', NULL),
(535, '2026-05-16', NULL, '16110', 'Vestine Nyiraharerimana', NULL, 9, NULL, '16110', 'Patient Co-pay', 5000.00, 0.00, 'Debit Allocation: Patient Co-pay (GRP-MUTUELLE-01-PAT)', 'Sales', 'GRP-MUTUELLE-01-PAT', '2026-05-16 10:28:24', NULL),
(536, '2026-05-16', NULL, '41100', 'Vestine Nyiraharerimana', NULL, 9, NULL, '41100', 'Patient Co-pay', 0.00, 5000.00, 'Credit Allocation: Patient Co-pay (GRP-MUTUELLE-01-PAT)', 'Sales', 'GRP-MUTUELLE-01-PAT', '2026-05-16 10:28:24', NULL),
(537, '2026-05-16', NULL, '16100', 'RSSB', NULL, 11, NULL, '16100', 'Insurance Portion', 102000.00, 0.00, 'Debit Allocation: Insurance Portion (GRP-MMI-02-INS)', 'Sales', 'GRP-MMI-02-INS', '2026-05-16 10:28:24', NULL),
(538, '2026-05-16', NULL, '41000', 'RSSB', NULL, 11, NULL, '41000', 'Insurance Portion', 0.00, 102000.00, 'Credit Allocation: Insurance Portion (GRP-MMI-02-INS)', 'Sales', 'GRP-MMI-02-INS', '2026-05-16 10:28:24', NULL),
(539, '2026-05-16', NULL, '16110', 'Phillippe Kamanzi', NULL, 10, NULL, '16110', 'Patient Co-pay', 18000.00, 0.00, 'Debit Allocation: Patient Co-pay (GRP-MMI-02-PAT)', 'Sales', 'GRP-MMI-02-PAT', '2026-05-16 10:28:24', NULL),
(540, '2026-05-16', NULL, '41100', 'Phillippe Kamanzi', NULL, 10, NULL, '41100', 'Patient Co-pay', 0.00, 18000.00, 'Credit Allocation: Patient Co-pay (GRP-MMI-02-PAT)', 'Sales', 'GRP-MMI-02-PAT', '2026-05-16 10:28:24', NULL),
(541, '2026-05-16', NULL, '16100', 'RSSB', NULL, 13, NULL, '16100', 'Insurance Portion', 68000.00, 0.00, 'Debit Allocation: Insurance Portion (GRP-SONARWA-03-INS)', 'Sales', 'GRP-SONARWA-03-INS', '2026-05-16 10:28:24', NULL),
(542, '2026-05-16', NULL, '41000', 'RSSB', NULL, 13, NULL, '41000', 'Insurance Portion', 0.00, 68000.00, 'Credit Allocation: Insurance Portion (GRP-SONARWA-03-INS)', 'Sales', 'GRP-SONARWA-03-INS', '2026-05-16 10:28:24', NULL),
(543, '2026-05-16', NULL, '16110', 'Thierry Gakwaya', NULL, 12, NULL, '16110', 'Patient Co-pay', 17000.00, 0.00, 'Debit Allocation: Patient Co-pay (GRP-SONARWA-03-PAT)', 'Sales', 'GRP-SONARWA-03-PAT', '2026-05-16 10:28:24', NULL),
(544, '2026-05-16', NULL, '41100', 'Thierry Gakwaya', NULL, 12, NULL, '41100', 'Patient Co-pay', 0.00, 17000.00, 'Credit Allocation: Patient Co-pay (GRP-SONARWA-03-PAT)', 'Sales', 'GRP-SONARWA-03-PAT', '2026-05-16 10:28:24', NULL),
(545, '2026-05-16', NULL, '16000', 'Eric Gasana', NULL, 5, NULL, '16000', 'Private Patient', 30000.00, 0.00, 'Debit Allocation: Private Patient (GRP-PRIVATE-04)', 'Sales', 'GRP-PRIVATE-04', '2026-05-16 10:28:24', NULL),
(546, '2026-05-16', NULL, '40000', 'Eric Gasana', NULL, 5, NULL, '40000', 'Private Patient', 0.00, 30000.00, 'Credit Allocation: Private Patient (GRP-PRIVATE-04)', 'Sales', 'GRP-PRIVATE-04', '2026-05-16 10:28:24', NULL),
(547, '2026-05-16', NULL, '16100', 'RSSB', NULL, 7, NULL, '16100', 'Insurance Portion', 45000.00, 0.00, 'Debit Allocation: Insurance Portion (BATCH-MUTUELLE-01-INS)', 'Sales', 'BATCH-MUTUELLE-01-INS', '2026-05-16 10:53:09', NULL),
(548, '2026-05-16', NULL, '41000', 'RSSB', NULL, 7, NULL, '41000', 'Insurance Portion', 0.00, 45000.00, 'Credit Allocation: Insurance Portion (BATCH-MUTUELLE-01-INS)', 'Sales', 'BATCH-MUTUELLE-01-INS', '2026-05-16 10:53:09', NULL),
(549, '2026-05-16', NULL, '16110', 'Claudine Mutoni', NULL, 6, NULL, '16110', 'Patient Co-pay', 5000.00, 0.00, 'Debit Allocation: Patient Co-pay (BATCH-MUTUELLE-01-PAT)', 'Sales', 'BATCH-MUTUELLE-01-PAT', '2026-05-16 10:53:09', NULL),
(550, '2026-05-16', NULL, '41100', 'Claudine Mutoni', NULL, 6, NULL, '41100', 'Patient Co-pay', 0.00, 5000.00, 'Credit Allocation: Patient Co-pay (BATCH-MUTUELLE-01-PAT)', 'Sales', 'BATCH-MUTUELLE-01-PAT', '2026-05-16 10:53:09', NULL),
(551, '2026-05-16', NULL, '16100', 'RSSB', NULL, 11, NULL, '16100', 'Insurance Portion', 102000.00, 0.00, 'Debit Allocation: Insurance Portion (BATCH-MMI-02-INS)', 'Sales', 'BATCH-MMI-02-INS', '2026-05-16 10:53:09', NULL),
(552, '2026-05-16', NULL, '41000', 'RSSB', NULL, 11, NULL, '41000', 'Insurance Portion', 0.00, 102000.00, 'Credit Allocation: Insurance Portion (BATCH-MMI-02-INS)', 'Sales', 'BATCH-MMI-02-INS', '2026-05-16 10:53:09', NULL),
(553, '2026-05-16', NULL, '16110', 'Phillippe Kamanzi', NULL, 10, NULL, '16110', 'Patient Co-pay', 18000.00, 0.00, 'Debit Allocation: Patient Co-pay (BATCH-MMI-02-PAT)', 'Sales', 'BATCH-MMI-02-PAT', '2026-05-16 10:53:09', NULL),
(554, '2026-05-16', NULL, '41100', 'Phillippe Kamanzi', NULL, 10, NULL, '41100', 'Patient Co-pay', 0.00, 18000.00, 'Credit Allocation: Patient Co-pay (BATCH-MMI-02-PAT)', 'Sales', 'BATCH-MMI-02-PAT', '2026-05-16 10:53:09', NULL),
(555, '2026-05-16', NULL, '16100', 'RSSB', NULL, 13, NULL, '16100', 'Insurance Portion', 68000.00, 0.00, 'Debit Allocation: Insurance Portion (BATCH-SONARWA-03-INS)', 'Sales', 'BATCH-SONARWA-03-INS', '2026-05-16 10:53:09', NULL),
(556, '2026-05-16', NULL, '41000', 'RSSB', NULL, 13, NULL, '41000', 'Insurance Portion', 0.00, 68000.00, 'Credit Allocation: Insurance Portion (BATCH-SONARWA-03-INS)', 'Sales', 'BATCH-SONARWA-03-INS', '2026-05-16 10:53:09', NULL),
(557, '2026-05-16', NULL, '16110', 'Thierry Gakwaya', NULL, 12, NULL, '16110', 'Patient Co-pay', 17000.00, 0.00, 'Debit Allocation: Patient Co-pay (BATCH-SONARWA-03-PAT)', 'Sales', 'BATCH-SONARWA-03-PAT', '2026-05-16 10:53:09', NULL),
(558, '2026-05-16', NULL, '41100', 'Thierry Gakwaya', NULL, 12, NULL, '41100', 'Patient Co-pay', 0.00, 17000.00, 'Credit Allocation: Patient Co-pay (BATCH-SONARWA-03-PAT)', 'Sales', 'BATCH-SONARWA-03-PAT', '2026-05-16 10:53:09', NULL),
(559, '2026-05-16', NULL, '16000', 'Innocent Habimana', NULL, 8, NULL, '16000', 'Private Patient', 35000.00, 0.00, 'Debit Allocation: Private Patient (BATCH-PRIVATE-04)', 'Sales', 'BATCH-PRIVATE-04', '2026-05-16 10:53:09', NULL),
(560, '2026-05-16', NULL, '40000', 'Innocent Habimana', NULL, 8, NULL, '40000', 'Private Patient', 0.00, 35000.00, 'Credit Allocation: Private Patient (BATCH-PRIVATE-04)', 'Sales', 'BATCH-PRIVATE-04', '2026-05-16 10:53:09', NULL),
(561, '2026-05-16', NULL, '16100', 'Radiant Insurance Company', NULL, 15, NULL, '16100', 'Insurance Portion', 54000.00, 0.00, 'Debit Allocation: Insurance Portion (TRK-RADIANT-01-INS)', 'Sales', 'TRK-RADIANT-01-INS', '2026-05-16 11:28:40', NULL),
(562, '2026-05-16', NULL, '41000', 'Radiant Insurance Company', NULL, 15, NULL, '41000', 'Insurance Portion', 0.00, 54000.00, 'Credit Allocation: Insurance Portion (TRK-RADIANT-01-INS)', 'Sales', 'TRK-RADIANT-01-INS', '2026-05-16 11:28:40', NULL),
(563, '2026-05-16', NULL, '16110', 'Solange Uwineza', NULL, 14, NULL, '16110', 'Patient Co-pay', 6000.00, 0.00, 'Debit Allocation: Patient Co-pay (TRK-RADIANT-01-PAT)', 'Sales', 'TRK-RADIANT-01-PAT', '2026-05-16 11:28:40', NULL),
(564, '2026-05-16', NULL, '41100', 'Solange Uwineza', NULL, 14, NULL, '41100', 'Patient Co-pay', 0.00, 6000.00, 'Credit Allocation: Patient Co-pay (TRK-RADIANT-01-PAT)', 'Sales', 'TRK-RADIANT-01-PAT', '2026-05-16 11:28:40', NULL),
(565, '2026-05-16', NULL, '16100', 'Sanlam Rwanda', NULL, 17, NULL, '16100', 'Insurance Portion', 120000.00, 0.00, 'Debit Allocation: Insurance Portion (TRK-SANLAM-02-INS)', 'Sales', 'TRK-SANLAM-02-INS', '2026-05-16 11:28:40', NULL),
(566, '2026-05-16', NULL, '41000', 'Sanlam Rwanda', NULL, 17, NULL, '41000', 'Insurance Portion', 0.00, 120000.00, 'Credit Allocation: Insurance Portion (TRK-SANLAM-02-INS)', 'Sales', 'TRK-SANLAM-02-INS', '2026-05-16 11:28:40', NULL),
(567, '2026-05-16', NULL, '16110', 'Jean de Dieu Mugisha', NULL, 16, NULL, '16110', 'Patient Co-pay', 30000.00, 0.00, 'Debit Allocation: Patient Co-pay (TRK-SANLAM-02-PAT)', 'Sales', 'TRK-SANLAM-02-PAT', '2026-05-16 11:28:40', NULL),
(568, '2026-05-16', NULL, '41100', 'Jean de Dieu Mugisha', NULL, 16, NULL, '41100', 'Patient Co-pay', 0.00, 30000.00, 'Credit Allocation: Patient Co-pay (TRK-SANLAM-02-PAT)', 'Sales', 'TRK-SANLAM-02-PAT', '2026-05-16 11:28:40', NULL),
(569, '2026-05-16', NULL, '16100', 'UAP Old Mutual Rwanda', NULL, 19, NULL, '16100', 'Insurance Portion', 68000.00, 0.00, 'Debit Allocation: Insurance Portion (TRK-UAP-03-INS)', 'Sales', 'TRK-UAP-03-INS', '2026-05-16 11:28:40', NULL),
(570, '2026-05-16', NULL, '41000', 'UAP Old Mutual Rwanda', NULL, 19, NULL, '41000', 'Insurance Portion', 0.00, 68000.00, 'Credit Allocation: Insurance Portion (TRK-UAP-03-INS)', 'Sales', 'TRK-UAP-03-INS', '2026-05-16 11:28:40', NULL),
(571, '2026-05-16', NULL, '16110', 'Alphonse Nkurunziza', NULL, 18, NULL, '16110', 'Patient Co-pay', 12000.00, 0.00, 'Debit Allocation: Patient Co-pay (TRK-UAP-03-PAT)', 'Sales', 'TRK-UAP-03-PAT', '2026-05-16 11:28:40', NULL),
(572, '2026-05-16', NULL, '41100', 'Alphonse Nkurunziza', NULL, 18, NULL, '41100', 'Patient Co-pay', 0.00, 12000.00, 'Credit Allocation: Patient Co-pay (TRK-UAP-03-PAT)', 'Sales', 'TRK-UAP-03-PAT', '2026-05-16 11:28:40', NULL),
(573, '2026-05-16', NULL, '16000', 'Innocent Habimana', NULL, 8, NULL, '16000', 'Private Patient', 40000.00, 0.00, 'Debit Allocation: Private Patient (TRK-PRIVATE-04)', 'Sales', 'TRK-PRIVATE-04', '2026-05-16 11:28:40', NULL),
(574, '2026-05-16', NULL, '40000', 'Innocent Habimana', NULL, 8, NULL, '40000', 'Private Patient', 0.00, 40000.00, 'Credit Allocation: Private Patient (TRK-PRIVATE-04)', 'Sales', 'TRK-PRIVATE-04', '2026-05-16 11:28:40', NULL);

--
-- Triggers `journal_entries`
--
DELIMITER $$
CREATE TRIGGER `trg_fill_member_details` BEFORE INSERT ON `journal_entries` FOR EACH ROW BEGIN
    -- Look for ID in Receipts
    IF NEW.member_id IS NULL OR NEW.member_id = 0 THEN
        SET NEW.member_id = (SELECT member_id FROM receipts WHERE receipt_number = NEW.reference LIMIT 1);
    END IF;

    -- Look for ID in Sales Invoices
    IF NEW.member_id IS NULL OR NEW.member_id = 0 THEN
        SET NEW.member_id = (SELECT member_id FROM sales_invoices WHERE invoice_number = NEW.reference LIMIT 1);
    END IF;
    
    -- Auto-fill Name from the member table once ID is found
    IF NEW.member_id IS NOT NULL AND NEW.member_id > 0 THEN
        SET NEW.full_name = (SELECT full_name FROM members_clients WHERE id = NEW.member_id LIMIT 1);
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `journal_lines`
--

CREATE TABLE `journal_lines` (
  `id` int(11) NOT NULL,
  `journal_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `gl_code` varchar(20) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `debit` decimal(18,2) DEFAULT 0.00,
  `credit` decimal(18,2) DEFAULT 0.00,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `members_clients`
--

CREATE TABLE `members_clients` (
  `id` int(11) NOT NULL,
  `member_number` varchar(50) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `contribution_balance` decimal(18,2) DEFAULT 0.00,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `members_clients`
--

INSERT INTO `members_clients` (`id`, `member_number`, `full_name`, `contribution_balance`, `email`, `phone`, `created_at`) VALUES
(1, 'M001', 'Adams Rwengo', 560000.00, 'adams@gmail.com', '0782412300', '2026-05-02 15:29:33'),
(2, 'CL- 002', 'Bladly Limited', 0.00, 'bladly@gmail.com', '0784124541', '2026-05-02 15:29:33'),
(3, 'PAT-1006', 'Emmanuel Nsengiyumva', 0.00, NULL, NULL, '2026-05-16 08:07:38'),
(4, 'INS-2006', 'RSSB', 0.00, NULL, NULL, '2026-05-16 08:07:38'),
(5, 'PAT-1020', 'Eric Gasana', 0.00, NULL, NULL, '2026-05-16 08:40:12'),
(6, 'PAT-1007', 'Claudine Mutoni', 0.00, NULL, NULL, '2026-05-16 10:03:37'),
(7, 'INS-2007', 'RSSB', 0.00, NULL, NULL, '2026-05-16 10:03:37'),
(8, 'PAT-1016', 'Innocent Habimana', 0.00, NULL, NULL, '2026-05-16 10:03:37'),
(9, 'PAT-1009', 'Vestine Nyiraharerimana', 0.00, NULL, NULL, '2026-05-16 10:28:24'),
(10, 'PAT-1010', 'Phillippe Kamanzi', 0.00, NULL, NULL, '2026-05-16 10:28:24'),
(11, 'INS-2010', 'RSSB', 0.00, NULL, NULL, '2026-05-16 10:28:24'),
(12, 'PAT-1012', 'Thierry Gakwaya', 0.00, NULL, NULL, '2026-05-16 10:28:24'),
(13, 'INS-2012', 'RSSB', 0.00, NULL, NULL, '2026-05-16 10:28:24'),
(14, 'PAT-1008', 'Solange Uwineza', 0.00, NULL, NULL, '2026-05-16 11:28:40'),
(15, 'INS-2008', 'Radiant Insurance Company', 0.00, NULL, NULL, '2026-05-16 11:28:40'),
(16, 'PAT-1011', 'Jean de Dieu Mugisha', 0.00, NULL, NULL, '2026-05-16 11:28:40'),
(17, 'INS-2011', 'Sanlam Rwanda', 0.00, NULL, NULL, '2026-05-16 11:28:40'),
(18, 'PAT-1013', 'Alphonse Nkurunziza', 0.00, NULL, NULL, '2026-05-16 11:28:40'),
(19, 'INS-2013', 'UAP Old Mutual Rwanda', 0.00, NULL, NULL, '2026-05-16 11:28:40');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message_text` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mmi_settings`
--

CREATE TABLE `mmi_settings` (
  `id` int(11) NOT NULL,
  `org_name` varchar(100) DEFAULT 'Military Medical Insurance',
  `logo_path` varchar(255) DEFAULT 'assets/images/logo.jpg',
  `primary_color` varchar(7) DEFAULT '#00BFFF',
  `accent_color` varchar(7) DEFAULT '#20B2AA',
  `email_from` varchar(100) DEFAULT 'no-reply@mmi.rw',
  `backup_path` varchar(255) DEFAULT '../backups/',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mmi_settings`
--

INSERT INTO `mmi_settings` (`id`, `org_name`, `logo_path`, `primary_color`, `accent_color`, `email_from`, `backup_path`, `updated_at`) VALUES
(1, 'Military Medical Insurance', 'assets/images/logo.jpg', '#00BFFF', '#20B2AA', 'no-reply@mmi.rw', '../backups/', '2026-03-28 21:34:42');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('registration','transaction','approval','rejection','backup','system') NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `is_sent` tinyint(1) DEFAULT 0,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payroll_items`
--

CREATE TABLE `payroll_items` (
  `id` int(11) NOT NULL,
  `payroll_run_id` int(11) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `component_name` varchar(50) DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `type` enum('Earning','Deduction') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payroll_runs`
--

CREATE TABLE `payroll_runs` (
  `id` int(11) NOT NULL,
  `month_year` varchar(7) DEFAULT NULL,
  `status` enum('Draft','Verified','Approved') DEFAULT 'Draft',
  `total_debit` decimal(15,2) DEFAULT NULL,
  `total_credit` decimal(15,2) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `prc_requisitions`
--

CREATE TABLE `prc_requisitions` (
  `id` int(11) NOT NULL,
  `req_no` varchar(50) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `estimated_cost` decimal(15,2) NOT NULL,
  `department` varchar(100) NOT NULL,
  `type` enum('goods','service','fixed_asset') NOT NULL DEFAULT 'goods',
  `status` varchar(50) DEFAULT 'Pending',
  `requested_by` int(11) DEFAULT NULL,
  `date_requested` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prc_requisitions`
--

INSERT INTO `prc_requisitions` (`id`, `req_no`, `item_name`, `quantity`, `estimated_cost`, `department`, `type`, `status`, `requested_by`, `date_requested`) VALUES
(94, 'REQ-20260507-9787', 'Pen', 30, 5500.00, 'Finance', 'goods', 'Converted to PO', 2, '2026-05-07 01:43:05'),
(95, 'REQ-20260507-6566', 'Sofa set', 5, 150000.00, 'HR', 'fixed_asset', 'Converted to PO', 2, '2026-05-07 01:44:11'),
(96, 'REQ-20260507-8184', 'Consultancy services', 1, 350000.00, 'Procurement', 'service', 'Converted to PO', 2, '2026-05-07 01:45:18'),
(97, 'REQ-20260507-5350', 'Tables', 110, 80000.00, 'Procurement', 'fixed_asset', 'Converted to PO', 2, '2026-05-07 02:35:15'),
(98, 'REQ-20260507-6397', 'TOYOTA Hilux', 1, 4800000.00, 'Finance', 'fixed_asset', 'Converted to PO', 2, '2026-05-07 02:37:13'),
(99, 'REQ-20260507-6397', 'Computers', 5, 100000.00, 'Finance', 'fixed_asset', 'Converted to PO', 2, '2026-05-07 02:37:13'),
(100, 'REQ-20260507-2602', 'Pen', 15, 5000.00, 'HR', 'goods', 'Converted to PO', 2, '2026-05-07 02:39:00'),
(101, 'REQ-20260507-2602', 'Rim of Paper', 35, 4500.00, 'HR', 'goods', 'Converted to PO', 2, '2026-05-07 02:39:00'),
(102, 'REQ-20260507-6887', 'Chairs', 7, 175000.00, 'IT', 'fixed_asset', 'Converted to PO', 5, '2026-05-07 09:51:48'),
(103, 'REQ-20260507-4013', 'Tables', 2, 170000.00, 'Procurement', 'fixed_asset', 'Converted to PO', 5, '2026-05-07 10:51:13');

-- --------------------------------------------------------

--
-- Table structure for table `processed_purchase_orders`
--

CREATE TABLE `processed_purchase_orders` (
  `id` int(11) NOT NULL,
  `po_id` int(11) NOT NULL,
  `grn_id` int(11) DEFAULT NULL,
  `po_number` varchar(50) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `total_amount` decimal(18,2) DEFAULT NULL,
  `processed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_by` int(11) DEFAULT NULL,
  `grn_reference` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Archived'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL,
  `po_line_id` int(11) DEFAULT NULL,
  `requisition_id` int(11) DEFAULT NULL,
  `po_number` varchar(50) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `quantity` decimal(12,2) DEFAULT NULL,
  `unit_price` decimal(18,2) DEFAULT NULL,
  `line_total` decimal(18,2) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `type` enum('goods','service','fixed_asset') NOT NULL DEFAULT 'goods',
  `order_date` date NOT NULL,
  `delivery_date` date DEFAULT NULL,
  `status` enum('Draft','Approved','Received','Invoiced') DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `po_line_id`, `requisition_id`, `po_number`, `supplier_id`, `notes`, `item_name`, `quantity`, `unit_price`, `line_total`, `department`, `type`, `order_date`, `delivery_date`, `status`, `created_by`, `updated_at`) VALUES
(77, NULL, 96, 'PO-20260507-5827', 1, 'Do codification services', 'Consultancy services', 1.00, 350000.00, 350000.00, NULL, 'goods', '2026-05-07', NULL, 'Received', 2, '2026-05-06 23:51:56'),
(78, NULL, 95, 'PO-20260507-9422', 3, 'For Meeting room setup', 'Sofa set', 5.00, 150000.00, 750000.00, NULL, 'goods', '2026-05-07', NULL, 'Received', 2, '2026-05-06 23:57:40'),
(79, NULL, 98, 'PO-20260507-3359', 2, 'Assets urgently needed for a special ocassion', 'TOYOTA Hilux', 1.00, 4800000.00, 5300000.00, NULL, 'goods', '2026-05-07', NULL, 'Received', 2, '2026-05-07 01:12:49'),
(80, NULL, 100, 'PO-20260507-8792', 3, 'Needed by next week', 'Pen', 15.00, 5000.00, 232500.00, NULL, 'goods', '2026-05-07', NULL, 'Received', 2, '2026-05-07 01:16:56'),
(81, NULL, 94, 'PO-20260507-6531', 1, 'For Restocking', 'Pen', 30.00, 5500.00, 165000.00, NULL, 'goods', '2026-05-07', NULL, 'Received', 2, '2026-05-07 01:31:54'),
(83, NULL, 102, 'PO-20260507-6724', 1, 'ccccccccccccccclllllllllll', 'Chairs', 7.00, 175000.00, 1225000.00, NULL, 'goods', '2026-05-07', NULL, 'Received', 5, '2026-05-07 08:39:57'),
(84, NULL, 103, 'PO-20260507-7203', 3, 'fffffffffffffffffffffffffffffffffffffffff', 'Tables', 2.00, 170000.00, 340000.00, NULL, 'goods', '2026-05-07', NULL, 'Received', 5, '2026-05-07 09:19:15');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_items`
--

CREATE TABLE `purchase_order_items` (
  `id` int(11) NOT NULL,
  `po_id` int(11) NOT NULL,
  `po_number` varchar(50) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `service_name` varchar(255) DEFAULT NULL,
  `ordered_qty` decimal(12,2) NOT NULL,
  `unit_price` decimal(18,2) NOT NULL,
  `line_total` decimal(18,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_order_items`
--

INSERT INTO `purchase_order_items` (`id`, `po_id`, `po_number`, `item_id`, `service_name`, `ordered_qty`, `unit_price`, `line_total`, `created_at`) VALUES
(71, 77, NULL, NULL, 'Consultancy services', 1.00, 350000.00, 350000.00, '2026-05-06 23:47:01'),
(72, 78, NULL, NULL, 'Sofa set', 5.00, 150000.00, 750000.00, '2026-05-06 23:48:05'),
(73, 79, NULL, NULL, 'TOYOTA Hilux', 1.00, 4800000.00, 4800000.00, '2026-05-07 00:40:41'),
(74, 79, NULL, NULL, 'Computers', 5.00, 100000.00, 500000.00, '2026-05-07 00:40:41'),
(75, 80, NULL, NULL, 'Pen', 15.00, 5000.00, 75000.00, '2026-05-07 00:43:39'),
(76, 80, NULL, NULL, 'Rim of Paper', 35.00, 4500.00, 157500.00, '2026-05-07 00:43:39'),
(77, 81, NULL, NULL, 'Pen', 30.00, 5500.00, 165000.00, '2026-05-07 01:30:54'),
(79, 83, NULL, NULL, 'Chairs', 7.00, 175000.00, 1225000.00, '2026-05-07 07:53:59'),
(80, 84, NULL, NULL, 'Tables', 2.00, 170000.00, 340000.00, '2026-05-07 08:52:00');

-- --------------------------------------------------------

--
-- Table structure for table `qb_oauth_tokens`
--

CREATE TABLE `qb_oauth_tokens` (
  `id` int(11) NOT NULL,
  `realm_id` varchar(50) NOT NULL,
  `access_token` text NOT NULL,
  `refresh_token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `refresh_expires_at` datetime NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `qb_sync_logs`
--

CREATE TABLE `qb_sync_logs` (
  `id` int(11) NOT NULL,
  `invoice_number` varchar(100) NOT NULL,
  `sync_status` enum('pending','success','failed') DEFAULT 'pending',
  `attempts` int(11) DEFAULT 0,
  `error_message` text DEFAULT NULL,
  `last_attempt_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `qb_sync_mapping`
--

CREATE TABLE `qb_sync_mapping` (
  `id` int(11) NOT NULL,
  `local_entity_type` enum('customer','insurance','invoice') NOT NULL,
  `local_entity_id` varchar(100) NOT NULL,
  `qb_id` varchar(100) NOT NULL,
  `synchronized_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `receipts`
--

CREATE TABLE `receipts` (
  `id` int(11) NOT NULL,
  `receipt_number` varchar(50) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `receipt_date` date NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `amount` decimal(18,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `account_code` varchar(20) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `receipts`
--

INSERT INTO `receipts` (`id`, `receipt_number`, `invoice_id`, `receipt_date`, `member_id`, `amount`, `payment_method`, `account_code`, `created_by`) VALUES
(17, 'REC-20260507113925', 7, '2026-05-07', 1, 9000000.00, 'CASH/BANK', '17200', 5);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(60) NOT NULL,
  `approval_level` tinyint(4) NOT NULL DEFAULT 1,
  `permissions` longtext NOT NULL COMMENT 'JSON array of permissions',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stores system access levels and functional permissions';

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`, `approval_level`, `permissions`, `description`, `created_at`) VALUES
(1, 'Admin', 4, '[\"all\"]', 'Full access', '2026-03-28 21:34:42'),
(2, 'Managing Director', 4, '[\"approve_high\",\"view_reports\"]', 'High approval', '2026-03-28 21:34:42'),
(3, 'Finance_Officer', 3, '[\"gl_post\",\"ifrs17_view\",\"verify\"]', 'Verification', '2026-03-28 21:34:42'),
(4, 'Initiator', 1, '[\"create\",\"initiate\"]', 'Initiation', '2026-03-28 21:34:42'),
(5, 'Finance Manager', 3, '[\"gl_post\",\"ifrs17_view\",\"verify\",\"approve_high\"]', 'CFO / Finance Department', '2026-03-29 14:05:02'),
(6, 'Accountant', 2, '[\"gl_post\",\"record\",\"verify\"]', 'Financial Accounting & GL', '2026-03-29 14:05:02'),
(7, 'Procurement Officer', 2, '[\"procurement\",\"verify\"]', 'Procurement & Stores', '2026-03-29 14:05:02'),
(8, 'Claims Officer', 2, '[\"claims_process\",\"verify\"]', 'Medical & Claims Department', '2026-03-29 14:05:02'),
(9, 'Sales Officer', 1, '[\"record\",\"initiate\"]', 'Sales & Marketing', '2026-03-29 14:05:02'),
(10, 'Storekeeper', 1, '[\"stock_record\",\"initiate\"]', 'Stores & Inventory', '2026-03-29 14:05:02'),
(11, 'HR Officer', 2, '[\"hr_manage\",\"verify\"]', 'Human Resources', '2026-03-29 14:05:02'),
(12, 'Viewer', 1, '[\"view_reports\"]', 'Read-only access', '2026-03-29 14:05:02');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL,
  `role_id` int(11) DEFAULT NULL,
  `module` varchar(100) DEFAULT NULL,
  `can_view` tinyint(4) DEFAULT 0,
  `can_create` tinyint(4) DEFAULT 0,
  `can_edit` tinyint(4) DEFAULT 0,
  `can_delete` tinyint(4) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sales_invoices`
--

CREATE TABLE `sales_invoices` (
  `id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `invoice_date` date NOT NULL,
  `member_id` int(11) NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `subtotal` decimal(18,2) DEFAULT 0.00,
  `tax_rate` decimal(10,2) DEFAULT 0.00,
  `tax_amount` decimal(18,2) DEFAULT 0.00,
  `grand_total` decimal(18,2) DEFAULT 0.00,
  `amount_paid` decimal(18,2) DEFAULT 0.00,
  `balance_due` decimal(18,2) DEFAULT 0.00,
  `invoice_status` varchar(30) DEFAULT 'Unpaid',
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales_invoices`
--

INSERT INTO `sales_invoices` (`id`, `invoice_number`, `invoice_date`, `member_id`, `amount`, `subtotal`, `tax_rate`, `tax_amount`, `grand_total`, `amount_paid`, `balance_due`, `invoice_status`, `description`, `created_by`, `created_at`) VALUES
(7, 'INV-20260507092449', '2026-05-07', 1, 23600000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'Unpaid', 'General services offered', NULL, '2026-05-07 07:24:49'),
(8, 'REAL-TEST-777-INS', '2026-05-16', 4, 76500.00, 0.00, 0.00, 0.00, 76500.00, 0.00, 76500.00, 'Unpaid', 'Insurance Portion for RSSB', 1, '2026-05-16 08:07:38'),
(9, 'REAL-TEST-777-PAT', '2026-05-16', 3, 13500.00, 0.00, 0.00, 0.00, 13500.00, 0.00, 13500.00, 'Unpaid', 'Patient Co-pay for Emmanuel Nsengiyumva', 1, '2026-05-16 08:07:38'),
(10, 'REAL-PRIVATE-999', '2026-05-16', 5, 45000.00, 0.00, 0.00, 0.00, 45000.00, 0.00, 45000.00, 'Unpaid', 'Private Patient for Eric Gasana', 1, '2026-05-16 08:40:12'),
(11, 'BATCH-INSURED-01-INS', '2026-05-16', 7, 36000.00, 0.00, 0.00, 0.00, 36000.00, 0.00, 36000.00, 'Unpaid', 'Insurance Portion for RSSB', 1, '2026-05-16 10:03:37'),
(12, 'BATCH-INSURED-01-PAT', '2026-05-16', 6, 4000.00, 0.00, 0.00, 0.00, 4000.00, 0.00, 4000.00, 'Unpaid', 'Patient Co-pay for Claudine Mutoni', 1, '2026-05-16 10:03:37'),
(13, 'BATCH-PRIVATE-02', '2026-05-16', 8, 25000.00, 0.00, 0.00, 0.00, 25000.00, 0.00, 25000.00, 'Unpaid', 'Private Patient for Innocent Habimana', 1, '2026-05-16 10:03:37'),
(14, 'GRP-MUTUELLE-01-INS', '2026-05-16', 7, 45000.00, 0.00, 0.00, 0.00, 45000.00, 0.00, 45000.00, 'Unpaid', 'Insurance Portion for RSSB', 1, '2026-05-16 10:28:24'),
(15, 'GRP-MUTUELLE-01-PAT', '2026-05-16', 9, 5000.00, 0.00, 0.00, 0.00, 5000.00, 0.00, 5000.00, 'Unpaid', 'Patient Co-pay for Vestine Nyiraharerimana', 1, '2026-05-16 10:28:24'),
(16, 'GRP-MMI-02-INS', '2026-05-16', 11, 102000.00, 0.00, 0.00, 0.00, 102000.00, 0.00, 102000.00, 'Unpaid', 'Insurance Portion for RSSB', 1, '2026-05-16 10:28:24'),
(17, 'GRP-MMI-02-PAT', '2026-05-16', 10, 18000.00, 0.00, 0.00, 0.00, 18000.00, 0.00, 18000.00, 'Unpaid', 'Patient Co-pay for Phillippe Kamanzi', 1, '2026-05-16 10:28:24'),
(18, 'GRP-SONARWA-03-INS', '2026-05-16', 13, 68000.00, 0.00, 0.00, 0.00, 68000.00, 0.00, 68000.00, 'Unpaid', 'Insurance Portion for RSSB', 1, '2026-05-16 10:28:24'),
(19, 'GRP-SONARWA-03-PAT', '2026-05-16', 12, 17000.00, 0.00, 0.00, 0.00, 17000.00, 0.00, 17000.00, 'Unpaid', 'Patient Co-pay for Thierry Gakwaya', 1, '2026-05-16 10:28:24'),
(20, 'GRP-PRIVATE-04', '2026-05-16', 5, 30000.00, 0.00, 0.00, 0.00, 30000.00, 0.00, 30000.00, 'Unpaid', 'Private Patient for Eric Gasana', 1, '2026-05-16 10:28:24'),
(21, 'BATCH-MUTUELLE-01-INS', '2026-05-16', 7, 45000.00, 0.00, 0.00, 0.00, 45000.00, 0.00, 45000.00, 'Unpaid', 'Insurance Portion for RSSB', 1, '2026-05-16 10:53:09'),
(22, 'BATCH-MUTUELLE-01-PAT', '2026-05-16', 6, 5000.00, 0.00, 0.00, 0.00, 5000.00, 0.00, 5000.00, 'Unpaid', 'Patient Co-pay for Claudine Mutoni', 1, '2026-05-16 10:53:09'),
(23, 'BATCH-MMI-02-INS', '2026-05-16', 11, 102000.00, 0.00, 0.00, 0.00, 102000.00, 0.00, 102000.00, 'Unpaid', 'Insurance Portion for RSSB', 1, '2026-05-16 10:53:09'),
(24, 'BATCH-MMI-02-PAT', '2026-05-16', 10, 18000.00, 0.00, 0.00, 0.00, 18000.00, 0.00, 18000.00, 'Unpaid', 'Patient Co-pay for Phillippe Kamanzi', 1, '2026-05-16 10:53:09'),
(25, 'BATCH-SONARWA-03-INS', '2026-05-16', 13, 68000.00, 0.00, 0.00, 0.00, 68000.00, 0.00, 68000.00, 'Unpaid', 'Insurance Portion for RSSB', 1, '2026-05-16 10:53:09'),
(26, 'BATCH-SONARWA-03-PAT', '2026-05-16', 12, 17000.00, 0.00, 0.00, 0.00, 17000.00, 0.00, 17000.00, 'Unpaid', 'Patient Co-pay for Thierry Gakwaya', 1, '2026-05-16 10:53:09'),
(27, 'BATCH-PRIVATE-04', '2026-05-16', 8, 35000.00, 0.00, 0.00, 0.00, 35000.00, 0.00, 35000.00, 'Unpaid', 'Private Patient for Innocent Habimana', 1, '2026-05-16 10:53:09'),
(28, 'TRK-RADIANT-01-INS', '2026-05-16', 15, 54000.00, 0.00, 0.00, 0.00, 54000.00, 0.00, 54000.00, 'Unpaid', 'Insurance Portion for Radiant Insurance Company', 1, '2026-05-16 11:28:40'),
(29, 'TRK-RADIANT-01-PAT', '2026-05-16', 14, 6000.00, 0.00, 0.00, 0.00, 6000.00, 0.00, 6000.00, 'Unpaid', 'Patient Co-pay for Solange Uwineza', 1, '2026-05-16 11:28:40'),
(30, 'TRK-SANLAM-02-INS', '2026-05-16', 17, 120000.00, 0.00, 0.00, 0.00, 120000.00, 0.00, 120000.00, 'Unpaid', 'Insurance Portion for Sanlam Rwanda', 1, '2026-05-16 11:28:40'),
(31, 'TRK-SANLAM-02-PAT', '2026-05-16', 16, 30000.00, 0.00, 0.00, 0.00, 30000.00, 0.00, 30000.00, 'Unpaid', 'Patient Co-pay for Jean de Dieu Mugisha', 1, '2026-05-16 11:28:40'),
(32, 'TRK-UAP-03-INS', '2026-05-16', 19, 68000.00, 0.00, 0.00, 0.00, 68000.00, 0.00, 68000.00, 'Unpaid', 'Insurance Portion for UAP Old Mutual Rwanda', 1, '2026-05-16 11:28:40'),
(33, 'TRK-UAP-03-PAT', '2026-05-16', 18, 12000.00, 0.00, 0.00, 0.00, 12000.00, 0.00, 12000.00, 'Unpaid', 'Patient Co-pay for Alphonse Nkurunziza', 1, '2026-05-16 11:28:40'),
(34, 'TRK-PRIVATE-04', '2026-05-16', 8, 40000.00, 0.00, 0.00, 0.00, 40000.00, 0.00, 40000.00, 'Unpaid', 'Private Patient for Innocent Habimana', 1, '2026-05-16 11:28:40');

-- --------------------------------------------------------

--
-- Table structure for table `sales_invoice_items`
--

CREATE TABLE `sales_invoice_items` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `item_description` text DEFAULT NULL,
  `quantity` decimal(18,2) DEFAULT NULL,
  `unit_price` decimal(18,2) DEFAULT NULL,
  `total_amount` decimal(18,2) DEFAULT NULL,
  `revenue_account` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales_invoice_items`
--

INSERT INTO `sales_invoice_items` (`id`, `invoice_id`, `item_description`, `quantity`, `unit_price`, `total_amount`, `revenue_account`, `created_at`) VALUES
(4, 7, 'Consultancy Services', 1.00, 20000000.00, 20000000.00, '41100', '2026-05-07 07:24:49');

-- --------------------------------------------------------

--
-- Table structure for table `staff_advances`
--

CREATE TABLE `staff_advances` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `request_date` date NOT NULL,
  `status` enum('Pending','Approved','Deducted') DEFAULT 'Approved',
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_categories`
--

CREATE TABLE `stock_categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `category_type` enum('Goods','Service','Fixed Asset') DEFAULT 'Goods',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_categories`
--

INSERT INTO `stock_categories` (`id`, `category_name`, `category_type`, `description`, `created_at`, `updated_at`) VALUES
(5, 'Medical Supplies', 'Goods', 'Clinical consumables, medicine, and surgical tools', '2026-04-22 08:46:10', '2026-04-22 08:46:10'),
(6, 'Office Stationary', 'Goods', 'Paper, pens, toner, and general office supplies', '2026-04-22 08:46:10', '2026-04-22 08:46:10'),
(7, 'Other Consumable Items', 'Goods', 'General use items that are depleted upon use', '2026-04-22 08:46:10', '2026-04-22 08:46:10'),
(8, 'Cleaning Supplies', 'Goods', 'Detergents, disinfectants, and janitorial tools', '2026-04-22 08:56:53', '2026-04-22 08:56:53');

-- --------------------------------------------------------

--
-- Table structure for table `stock_issue_notes`
--

CREATE TABLE `stock_issue_notes` (
  `id` int(11) NOT NULL,
  `issue_number` varchar(50) NOT NULL,
  `issue_date` date NOT NULL,
  `requisition_id` int(11) DEFAULT NULL,
  `issued_by` int(11) DEFAULT NULL,
  `received_by` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL,
  `movement_date` date NOT NULL,
  `movement_type` enum('Receipt','Issue','Transfer','Adjustment','WriteOff') NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_cost` decimal(18,2) DEFAULT NULL,
  `reference` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `reference_no` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `movement_date`, `movement_type`, `item_id`, `quantity`, `unit_cost`, `reference`, `notes`, `created_by`, `reference_no`) VALUES
(61, '2026-05-07', 'Receipt', 5, 15.00, 5000.00, NULL, 'Auto-GRN: Pen', NULL, '70'),
(62, '2026-05-07', 'Receipt', 6, 35.00, 4500.00, NULL, 'Auto-GRN: Rim of Paper', NULL, '70'),
(63, '2026-05-07', 'Receipt', 5, 15.00, 5000.00, NULL, 'Auto-GRN: Pen', NULL, '71'),
(64, '2026-05-07', 'Receipt', 6, 35.00, 4500.00, NULL, 'Auto-GRN: Rim of Paper', NULL, '71'),
(65, '2026-05-07', 'Receipt', 5, 30.00, 5500.00, NULL, 'Auto-GRN: Pen', NULL, '72'),
(66, '2026-05-07', 'Issue', 5, 7.00, 5000.00, 'ISSUE-20260507040711', 'Received By: Finance | Requested By: ', 2, NULL),
(70, '2026-05-07', 'Issue', 5, 3.00, 5000.00, 'ISSUE-20260507073829', 'Received By: Finance & Accounting | Requested By: Amos', 5, NULL),
(71, '2026-05-07', 'Issue', 6, 5.00, 4500.00, 'ISSUE-20260507074856', 'Received By: IT department | Requested By: admin', 5, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `stock_requisitions`
--

CREATE TABLE `stock_requisitions` (
  `id` int(11) NOT NULL,
  `requisition_number` varchar(50) NOT NULL,
  `requisition_date` date NOT NULL,
  `requested_by` int(11) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `quantity` decimal(15,2) DEFAULT NULL,
  `status` enum('Pending','Approved','Issued','Rejected') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_requisitions`
--

INSERT INTO `stock_requisitions` (`id`, `requisition_number`, `requisition_date`, `requested_by`, `department`, `item_id`, `quantity`, `status`) VALUES
(4, 'REQ-20260507035618', '2026-05-07', 2, 'Finance', 5, 7.00, 'Issued'),
(5, 'REQ-20260507041230', '2026-05-07', 2, 'IT department', 6, 5.00, 'Issued'),
(6, 'REQ-20260507045528184', '2026-05-07', 5, 'Finance & Accounting', 5, 3.00, 'Issued'),
(7, 'REQ-20260507045955', '2026-05-07', 5, 'Finance & Accounting', 6, 1.00, 'Issued'),
(8, 'REQ-20260507080128', '2026-05-07', 5, 'Reception', 5, 12.00, 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `supplier_code` varchar(50) DEFAULT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `gl_account_code` varchar(20) DEFAULT NULL,
  `gl_account_name` varchar(100) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `service_offered` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `supplier_code`, `supplier_name`, `gl_account_code`, `gl_account_name`, `contact_person`, `phone`, `email`, `service_offered`, `address`) VALUES
(1, 'V001', 'XXL LIMITED', '21110', 'Trade Payables', 'John Doe', '0788415210', 'hdoe@gmail.com', 'soap supplier', 'Kasubi Zone III'),
(2, '002', 'Aman Limited', '21120', 'Accrued Expenses', 'Alex Okello', '0784124541', 'Aman@gmail.com', 'Omo', ''),
(3, 'SUP*003', 'Morgan limited', '2110', 'Payables', 'Richard', '07881245141', 'richard@gmail.com', 'Chairs supplier', 'Kimironko - Kigali');

-- --------------------------------------------------------

--
-- Table structure for table `system_config`
--

CREATE TABLE `system_config` (
  `config_key` varchar(50) NOT NULL,
  `config_value` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_config`
--

INSERT INTO `system_config` (`config_key`, `config_value`, `description`, `updated_at`) VALUES
('stock_valuation_method', 'FIFO', 'Stock valuation method used across all inventory reports and forms', '2026-05-04 08:24:07');

-- --------------------------------------------------------

--
-- Table structure for table `tax_rates`
--

CREATE TABLE `tax_rates` (
  `id` int(11) NOT NULL,
  `tax_name` varchar(100) DEFAULT NULL,
  `tax_rate` decimal(10,2) DEFAULT NULL,
  `tax_account_code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tax_rates`
--

INSERT INTO `tax_rates` (`id`, `tax_name`, `tax_rate`, `tax_account_code`, `description`) VALUES
(10, 'VAT 18%', 18.00, '21370', 'Value Added Tax'),
(11, 'Withholding Tax 15%', 15.00, '21380', 'Withholding Tax Liability'),
(12, 'Withholding Tax 3%', 3.00, '21390', 'Withholding Tax Liability'),
(13, 'Other Taxes', 0.00, '21395', 'Other Tax Liabilities'),
(14, 'No Tax', 0.00, NULL, 'No Tax Applied'),
(15, 'Corporation Tax', 28.00, '21499', 'Corporate income tax provision');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `responsibility` varchar(150) DEFAULT NULL,
  `role_id` int(11) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `employee_id` int(11) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `email`, `department`, `responsibility`, `role_id`, `status`, `last_login`, `created_at`, `employee_id`, `full_name`) VALUES
(2, 'admin', '$2y$10$O4pU9YUc2P4EAoIKhs2xueZn8qSe78rgzxg2dlpyXDDe66nxZOZI2', 'rpcclimited@gmail.com', 'IT department', 'xxxxxxxxxxxxxxxxxxx', 1, 'active', '2026-05-16 16:05:35', '2026-03-29 12:23:21', NULL, 'System  Administrator'),
(5, 'Amos', '$2y$10$mOUaLf.Rd.JszpvsbMQEaefyFjY2YUOJO0nKrnqKhHMMK8XJBrYPC', 'amos@gmail.com', 'Finance & Accounting', 'Transaction verification', 6, 'active', '2026-05-16 06:29:44', '2026-04-19 09:56:43', NULL, NULL),
(6, 'Staff1', '$2y$10$sIdiez5AV5ZaK77NyIfdD.KR6I.vYwwItrS6drzX8LvB0ShjSq/.q', 'staff2@company.com', 'Finance', NULL, 3, 'active', '2026-05-06 15:33:58', '2026-05-06 15:20:53', 2, NULL),
(10, 'Human', '$2y$10$DZbsYVH8bNdCMUUffqDWiOp7h7.GlM9YhyFR0rKSpUu1Y5PpQpe5K', 'amos@gmail.com', 'Finance', NULL, 11, 'active', '2026-05-06 15:37:01', '2026-05-06 15:28:59', 4, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vendor_invoices`
--

CREATE TABLE `vendor_invoices` (
  `id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `grn_id` int(11) DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `total_amount` decimal(18,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `po_number` varchar(50) DEFAULT NULL,
  `status` enum('Unpaid','Partially Paid','Paid') DEFAULT 'Unpaid',
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vendor_invoices`
--

INSERT INTO `vendor_invoices` (`id`, `invoice_number`, `supplier_id`, `grn_id`, `invoice_date`, `due_date`, `total_amount`, `description`, `po_number`, `status`, `created_by`) VALUES
(48, 'INV-20260507015156', 1, 69, '2026-05-07', NULL, 350000.00, NULL, NULL, 'Partially Paid', 2),
(49, 'INV-20260507031656', 3, 70, '2026-05-07', NULL, 232500.00, NULL, NULL, 'Paid', 2),
(50, 'INV-20260507032325', 3, 71, '2026-05-07', NULL, 232500.00, NULL, NULL, 'Unpaid', 2),
(51, 'INV-20260507033154', 1, 72, '2026-05-07', NULL, 165000.00, NULL, NULL, 'Unpaid', 2),
(52, 'INV-FA-1778145555', 3, 84, '2026-05-07', '2026-06-06', 340000.00, 'Fixed Asset Acquisition via PO: PO-20260507-7203', 'PO-20260507-7203', 'Unpaid', 5);

-- --------------------------------------------------------

--
-- Table structure for table `workflow_comments`
--

CREATE TABLE `workflow_comments` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `action_taken` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `workflow_logs`
--

CREATE TABLE `workflow_logs` (
  `id` int(11) NOT NULL,
  `document_id` int(11) DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `action_type` varchar(100) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `asset_code` (`asset_code`),
  ADD KEY `idx_asset_code` (`asset_code`);

--
-- Indexes for table `asset_depreciation_history`
--
ALTER TABLE `asset_depreciation_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `asset_id` (`asset_id`);

--
-- Indexes for table `asset_locations`
--
ALTER TABLE `asset_locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `location_name` (`location_name`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `backup_log`
--
ALTER TABLE `backup_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `budgets`
--
ALTER TABLE `budgets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `account_id` (`account_id`);

--
-- Indexes for table `budget_commitments`
--
ALTER TABLE `budget_commitments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `budget_documents`
--
ALTER TABLE `budget_documents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `budget_releases`
--
ALTER TABLE `budget_releases`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chart_of_accounts`
--
ALTER TABLE `chart_of_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_code` (`account_code`),
  ADD KEY `parent_id` (`parent_id`),
  ADD KEY `account_code_2` (`account_code`);

--
-- Indexes for table `closed_requisitions`
--
ALTER TABLE `closed_requisitions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `requisition_id` (`requisition_id`);

--
-- Indexes for table `company_settings`
--
ALTER TABLE `company_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `doc_number` (`doc_number`),
  ADD KEY `owner_id` (`owner_id`);

--
-- Indexes for table `dts_audit_log`
--
ALTER TABLE `dts_audit_log`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dts_comments`
--
ALTER TABLE `dts_comments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dts_digital_signatures`
--
ALTER TABLE `dts_digital_signatures`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dts_documents`
--
ALTER TABLE `dts_documents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dts_document_versions`
--
ALTER TABLE `dts_document_versions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dts_notifications`
--
ALTER TABLE `dts_notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dts_workflow`
--
ALTER TABLE `dts_workflow`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dts_workflow_actions`
--
ALTER TABLE `dts_workflow_actions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dts_workflow_log`
--
ALTER TABLE `dts_workflow_log`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dts_workflow_rules`
--
ALTER TABLE `dts_workflow_rules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `goods_received_notes`
--
ALTER TABLE `goods_received_notes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `grn_number` (`grn_number`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `grn_items`
--
ALTER TABLE `grn_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `grn_id` (`grn_id`);

--
-- Indexes for table `hr_advances`
--
ALTER TABLE `hr_advances`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_advance_requests`
--
ALTER TABLE `hr_advance_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_employee` (`employee_id`);

--
-- Indexes for table `hr_attendance`
--
ALTER TABLE `hr_attendance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_documents`
--
ALTER TABLE `hr_documents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_employees`
--
ALTER TABLE `hr_employees`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_employee_contracts`
--
ALTER TABLE `hr_employee_contracts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_employee_documents`
--
ALTER TABLE `hr_employee_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `hr_exit_clearance`
--
ALTER TABLE `hr_exit_clearance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_hr_transactions`
--
ALTER TABLE `hr_hr_transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_leave_requests`
--
ALTER TABLE `hr_leave_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_leave_types`
--
ALTER TABLE `hr_leave_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_overtime_requests`
--
ALTER TABLE `hr_overtime_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_overtime_employee` (`employee_id`);

--
-- Indexes for table `hr_payments`
--
ALTER TABLE `hr_payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_staff`
--
ALTER TABLE `hr_staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`);

--
-- Indexes for table `ifrs17_groups`
--
ALTER TABLE `ifrs17_groups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ifrs_contracts`
--
ALTER TABLE `ifrs_contracts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `contract_number` (`contract_number`),
  ADD KEY `portfolio_id` (`portfolio_id`),
  ADD KEY `idx_ifrs_contract` (`contract_number`);

--
-- Indexes for table `ifrs_csm_rollforward`
--
ALTER TABLE `ifrs_csm_rollforward`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contract_id` (`contract_id`);

--
-- Indexes for table `ifrs_fulfilment_cashflows`
--
ALTER TABLE `ifrs_fulfilment_cashflows`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contract_id` (`contract_id`);

--
-- Indexes for table `ifrs_portfolios`
--
ALTER TABLE `ifrs_portfolios`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ifrs_risk_adjustment`
--
ALTER TABLE `ifrs_risk_adjustment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contract_id` (`contract_id`);

--
-- Indexes for table `inventory_items`
--
ALTER TABLE `inventory_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `item_code` (`item_code`),
  ADD UNIQUE KEY `item_code_2` (`item_code`),
  ADD KEY `fk_item_category` (`category_id`);

--
-- Indexes for table `investments`
--
ALTER TABLE `investments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inv_assets`
--
ALTER TABLE `inv_assets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `journals`
--
ALTER TABLE `journals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `journal_reference` (`journal_reference`),
  ADD KEY `initiated_by` (`initiated_by`),
  ADD KEY `processed_by` (`processed_by`),
  ADD KEY `verified_by` (`verified_by`),
  ADD KEY `confirmed_by` (`confirmed_by`),
  ADD KEY `idx_journal_date` (`journal_date`),
  ADD KEY `idx_journal_status` (`status`);

--
-- Indexes for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `account_code` (`account_code`),
  ADD KEY `gl_code` (`gl_code`);

--
-- Indexes for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `journal_id` (`journal_id`),
  ADD KEY `account_id` (`account_id`);

--
-- Indexes for table `members_clients`
--
ALTER TABLE `members_clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `member_number` (`member_number`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `mmi_settings`
--
ALTER TABLE `mmi_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notification_user` (`user_id`,`is_read`);

--
-- Indexes for table `payroll_items`
--
ALTER TABLE `payroll_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payroll_run_id` (`payroll_run_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `prc_requisitions`
--
ALTER TABLE `prc_requisitions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `processed_purchase_orders`
--
ALTER TABLE `processed_purchase_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_requisition` (`requisition_id`);

--
-- Indexes for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `po_id` (`po_id`),
  ADD KEY `idx_po_number` (`po_number`);

--
-- Indexes for table `qb_oauth_tokens`
--
ALTER TABLE `qb_oauth_tokens`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `qb_sync_logs`
--
ALTER TABLE `qb_sync_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `qb_sync_mapping`
--
ALTER TABLE `qb_sync_mapping`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_local_entity` (`local_entity_type`,`local_entity_id`);

--
-- Indexes for table `receipts`
--
ALTER TABLE `receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_number` (`receipt_number`),
  ADD UNIQUE KEY `receipt_number_2` (`receipt_number`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sales_invoices`
--
ALTER TABLE `sales_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `sales_invoice_items`
--
ALTER TABLE `sales_invoice_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staff_advances`
--
ALTER TABLE `staff_advances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `stock_categories`
--
ALTER TABLE `stock_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_issue_notes`
--
ALTER TABLE `stock_issue_notes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `issue_number` (`issue_number`),
  ADD KEY `requisition_id` (`requisition_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_stock_date` (`movement_date`);

--
-- Indexes for table `stock_requisitions`
--
ALTER TABLE `stock_requisitions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `requisition_number` (`requisition_number`),
  ADD KEY `requested_by` (`requested_by`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `supplier_code` (`supplier_code`),
  ADD KEY `gl_account_code` (`gl_account_code`);

--
-- Indexes for table `system_config`
--
ALTER TABLE `system_config`
  ADD PRIMARY KEY (`config_key`);

--
-- Indexes for table `tax_rates`
--
ALTER TABLE `tax_rates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD UNIQUE KEY `uq_employee_user` (`employee_id`),
  ADD KEY `fk_user_role` (`role_id`);

--
-- Indexes for table `vendor_invoices`
--
ALTER TABLE `vendor_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `workflow_comments`
--
ALTER TABLE `workflow_comments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `workflow_logs`
--
ALTER TABLE `workflow_logs`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `asset_depreciation_history`
--
ALTER TABLE `asset_depreciation_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=211;

--
-- AUTO_INCREMENT for table `asset_locations`
--
ALTER TABLE `asset_locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=262;

--
-- AUTO_INCREMENT for table `backup_log`
--
ALTER TABLE `backup_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `budgets`
--
ALTER TABLE `budgets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `budget_commitments`
--
ALTER TABLE `budget_commitments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `budget_documents`
--
ALTER TABLE `budget_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `budget_releases`
--
ALTER TABLE `budget_releases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chart_of_accounts`
--
ALTER TABLE `chart_of_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=287;

--
-- AUTO_INCREMENT for table `closed_requisitions`
--
ALTER TABLE `closed_requisitions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- AUTO_INCREMENT for table `company_settings`
--
ALTER TABLE `company_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dts_audit_log`
--
ALTER TABLE `dts_audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dts_comments`
--
ALTER TABLE `dts_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dts_digital_signatures`
--
ALTER TABLE `dts_digital_signatures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dts_documents`
--
ALTER TABLE `dts_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `dts_document_versions`
--
ALTER TABLE `dts_document_versions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dts_notifications`
--
ALTER TABLE `dts_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `dts_workflow`
--
ALTER TABLE `dts_workflow`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dts_workflow_actions`
--
ALTER TABLE `dts_workflow_actions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `dts_workflow_log`
--
ALTER TABLE `dts_workflow_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `dts_workflow_rules`
--
ALTER TABLE `dts_workflow_rules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `goods_received_notes`
--
ALTER TABLE `goods_received_notes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `grn_items`
--
ALTER TABLE `grn_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `hr_advances`
--
ALTER TABLE `hr_advances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `hr_advance_requests`
--
ALTER TABLE `hr_advance_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `hr_attendance`
--
ALTER TABLE `hr_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hr_documents`
--
ALTER TABLE `hr_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hr_employees`
--
ALTER TABLE `hr_employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `hr_employee_contracts`
--
ALTER TABLE `hr_employee_contracts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hr_employee_documents`
--
ALTER TABLE `hr_employee_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hr_exit_clearance`
--
ALTER TABLE `hr_exit_clearance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hr_hr_transactions`
--
ALTER TABLE `hr_hr_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hr_leave_requests`
--
ALTER TABLE `hr_leave_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hr_leave_types`
--
ALTER TABLE `hr_leave_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `hr_overtime_requests`
--
ALTER TABLE `hr_overtime_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `hr_payments`
--
ALTER TABLE `hr_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `hr_staff`
--
ALTER TABLE `hr_staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `ifrs17_groups`
--
ALTER TABLE `ifrs17_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ifrs_contracts`
--
ALTER TABLE `ifrs_contracts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ifrs_csm_rollforward`
--
ALTER TABLE `ifrs_csm_rollforward`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ifrs_fulfilment_cashflows`
--
ALTER TABLE `ifrs_fulfilment_cashflows`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ifrs_portfolios`
--
ALTER TABLE `ifrs_portfolios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ifrs_risk_adjustment`
--
ALTER TABLE `ifrs_risk_adjustment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_items`
--
ALTER TABLE `inventory_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `investments`
--
ALTER TABLE `investments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inv_assets`
--
ALTER TABLE `inv_assets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `journals`
--
ALTER TABLE `journals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `journal_entries`
--
ALTER TABLE `journal_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=575;

--
-- AUTO_INCREMENT for table `journal_lines`
--
ALTER TABLE `journal_lines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `members_clients`
--
ALTER TABLE `members_clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mmi_settings`
--
ALTER TABLE `mmi_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payroll_items`
--
ALTER TABLE `payroll_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prc_requisitions`
--
ALTER TABLE `prc_requisitions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT for table `processed_purchase_orders`
--
ALTER TABLE `processed_purchase_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `qb_oauth_tokens`
--
ALTER TABLE `qb_oauth_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qb_sync_logs`
--
ALTER TABLE `qb_sync_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qb_sync_mapping`
--
ALTER TABLE `qb_sync_mapping`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `receipts`
--
ALTER TABLE `receipts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sales_invoices`
--
ALTER TABLE `sales_invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `sales_invoice_items`
--
ALTER TABLE `sales_invoice_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `staff_advances`
--
ALTER TABLE `staff_advances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_categories`
--
ALTER TABLE `stock_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `stock_issue_notes`
--
ALTER TABLE `stock_issue_notes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `stock_requisitions`
--
ALTER TABLE `stock_requisitions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tax_rates`
--
ALTER TABLE `tax_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `vendor_invoices`
--
ALTER TABLE `vendor_invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `workflow_comments`
--
ALTER TABLE `workflow_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `workflow_logs`
--
ALTER TABLE `workflow_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `asset_depreciation_history`
--
ALTER TABLE `asset_depreciation_history`
  ADD CONSTRAINT `asset_depreciation_history_ibfk_1` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `backup_log`
--
ALTER TABLE `backup_log`
  ADD CONSTRAINT `backup_log_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `budgets`
--
ALTER TABLE `budgets`
  ADD CONSTRAINT `budgets_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`);

--
-- Constraints for table `chart_of_accounts`
--
ALTER TABLE `chart_of_accounts`
  ADD CONSTRAINT `chart_of_accounts_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `chart_of_accounts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `closed_requisitions`
--
ALTER TABLE `closed_requisitions`
  ADD CONSTRAINT `closed_requisitions_ibfk_1` FOREIGN KEY (`requisition_id`) REFERENCES `prc_requisitions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `goods_received_notes`
--
ALTER TABLE `goods_received_notes`
  ADD CONSTRAINT `goods_received_notes_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  ADD CONSTRAINT `goods_received_notes_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `grn_items`
--
ALTER TABLE `grn_items`
  ADD CONSTRAINT `grn_items_ibfk_1` FOREIGN KEY (`grn_id`) REFERENCES `goods_received_notes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `hr_employee_documents`
--
ALTER TABLE `hr_employee_documents`
  ADD CONSTRAINT `hr_employee_documents_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `hr_overtime_requests`
--
ALTER TABLE `hr_overtime_requests`
  ADD CONSTRAINT `fk_overtime_employee` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ifrs_contracts`
--
ALTER TABLE `ifrs_contracts`
  ADD CONSTRAINT `ifrs_contracts_ibfk_1` FOREIGN KEY (`portfolio_id`) REFERENCES `ifrs_portfolios` (`id`);

--
-- Constraints for table `ifrs_csm_rollforward`
--
ALTER TABLE `ifrs_csm_rollforward`
  ADD CONSTRAINT `ifrs_csm_rollforward_ibfk_1` FOREIGN KEY (`contract_id`) REFERENCES `ifrs_contracts` (`id`);

--
-- Constraints for table `ifrs_fulfilment_cashflows`
--
ALTER TABLE `ifrs_fulfilment_cashflows`
  ADD CONSTRAINT `ifrs_fulfilment_cashflows_ibfk_1` FOREIGN KEY (`contract_id`) REFERENCES `ifrs_contracts` (`id`);

--
-- Constraints for table `ifrs_risk_adjustment`
--
ALTER TABLE `ifrs_risk_adjustment`
  ADD CONSTRAINT `ifrs_risk_adjustment_ibfk_1` FOREIGN KEY (`contract_id`) REFERENCES `ifrs_contracts` (`id`);

--
-- Constraints for table `inventory_items`
--
ALTER TABLE `inventory_items`
  ADD CONSTRAINT `fk_item_category` FOREIGN KEY (`category_id`) REFERENCES `stock_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `journals`
--
ALTER TABLE `journals`
  ADD CONSTRAINT `journals_ibfk_1` FOREIGN KEY (`initiated_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `journals_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `journals_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `journals_ibfk_4` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD CONSTRAINT `fk_journal_coa` FOREIGN KEY (`gl_code`) REFERENCES `chart_of_accounts` (`account_code`) ON UPDATE CASCADE;

--
-- Constraints for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD CONSTRAINT `journal_lines_ibfk_1` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `journal_lines_ibfk_2` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payroll_items`
--
ALTER TABLE `payroll_items`
  ADD CONSTRAINT `payroll_items_ibfk_1` FOREIGN KEY (`payroll_run_id`) REFERENCES `payroll_runs` (`id`),
  ADD CONSTRAINT `payroll_items_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `hr_staff` (`id`);

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  ADD CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD CONSTRAINT `purchase_order_items_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `receipts`
--
ALTER TABLE `receipts`
  ADD CONSTRAINT `fk_receipt_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `sales_invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `receipts_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members_clients` (`id`),
  ADD CONSTRAINT `receipts_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `sales_invoices`
--
ALTER TABLE `sales_invoices`
  ADD CONSTRAINT `sales_invoices_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members_clients` (`id`);

--
-- Constraints for table `staff_advances`
--
ALTER TABLE `staff_advances`
  ADD CONSTRAINT `staff_advances_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_issue_notes`
--
ALTER TABLE `stock_issue_notes`
  ADD CONSTRAINT `stock_issue_notes_ibfk_1` FOREIGN KEY (`requisition_id`) REFERENCES `stock_requisitions` (`id`);

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `stock_requisitions`
--
ALTER TABLE `stock_requisitions`
  ADD CONSTRAINT `stock_requisitions_ibfk_1` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `vendor_invoices`
--
ALTER TABLE `vendor_invoices`
  ADD CONSTRAINT `vendor_invoices_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  ADD CONSTRAINT `vendor_invoices_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
