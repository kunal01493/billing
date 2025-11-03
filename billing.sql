-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 05, 2025 at 06:18 AM
-- Server version: 10.4.27-MariaDB
-- PHP Version: 8.2.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `billing`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `under_category` enum('Primary','Secondary') DEFAULT 'Primary',
  `status` enum('Enable','Disable') DEFAULT 'Enable',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`, `under_category`, `status`, `created_at`, `updated_at`) VALUES
(2, 'Math', 'Primary', 'Enable', '2025-07-21 09:42:07', '2025-07-21 09:42:13');

-- --------------------------------------------------------

--
-- Table structure for table `company_settings`
--

CREATE TABLE `company_settings` (
  `id` int(11) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'India',
  `pincode` varchar(10) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `pan_no` varchar(10) DEFAULT NULL,
  `gstin_uin` varchar(15) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `image` varchar(50) DEFAULT NULL,
  `currency_symbol` varchar(10) DEFAULT '₹',
  `financial_year_start` date DEFAULT NULL,
  `financial_year_end` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `company_settings`
--

INSERT INTO `company_settings` (`id`, `company_name`, `address`, `city`, `state`, `country`, `pincode`, `phone`, `mobile`, `email`, `website`, `pan_no`, `gstin_uin`, `logo_path`, `image`, `currency_symbol`, `financial_year_start`, `financial_year_end`, `created_at`, `updated_at`) VALUES
(1, 'Kc Enterprise ', 'M.G Road ,\r\nOpp.garden', 'Jetpur', 'Gujrat', 'India', '360370', '02823224044', '9909380620', 'K@gmail.com', 'http://ravicompters.org/', 'ADCPM3305R', '24ADCPM123456Z1', NULL, 'kc.jpg', '₹', '2025-04-01', '2026-03-31', '2025-07-22 05:29:39', '2025-07-24 08:09:51');

-- --------------------------------------------------------

--
-- Table structure for table `contra_vouchers`
--

CREATE TABLE `contra_vouchers` (
  `id` int(11) NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `voucher_date` date NOT NULL,
  `from_ledger_id` int(11) NOT NULL,
  `to_ledger_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `narration` text DEFAULT NULL,
  `status` enum('Active','Inactive','Deleted') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contra_vouchers`
--

INSERT INTO `contra_vouchers` (`id`, `voucher_no`, `voucher_date`, `from_ledger_id`, `to_ledger_id`, `amount`, `narration`, `status`, `created_at`, `updated_at`) VALUES
(4, 'CTR0001', '2025-07-22', 4, 7, '10000.00', 'for used ', 'Active', '2025-07-22 10:43:14', '2025-07-22 10:43:14'),
(5, 'CTR0002', '2025-07-22', 6, 4, '12500.00', '123', 'Active', '2025-07-22 10:43:42', '2025-07-22 10:44:17'),
(6, 'CTR0003', '2025-07-22', 4, 6, '1000.00', 'jgjh', 'Active', '2025-07-22 10:45:17', '2025-07-22 10:45:17'),
(7, 'CTR0004', '2025-07-22', 7, 6, '500.00', 'upda', 'Active', '2025-07-22 10:52:10', '2025-07-22 10:52:10'),
(8, 'CTR0005', '2025-07-22', 4, 7, '10000.00', '12', 'Active', '2025-07-22 10:56:59', '2025-07-22 10:56:59'),
(9, 'CTR0006', '2025-07-22', 7, 6, '122.00', '11', 'Active', '2025-07-22 11:03:56', '2025-07-22 11:03:56'),
(10, 'CTR0007', '2025-07-22', 6, 7, '10878.00', 'done', 'Active', '2025-07-22 11:07:03', '2025-07-22 11:07:03'),
(11, 'CTR0008', '2025-07-22', 6, 7, '21756.00', '11', 'Active', '2025-07-22 11:08:41', '2025-07-22 11:08:41'),
(12, 'CTR0009', '2025-07-22', 7, 4, '10000.00', '', 'Active', '2025-07-22 11:11:57', '2025-07-22 11:11:57');

-- --------------------------------------------------------

--
-- Table structure for table `customer_balances`
--

CREATE TABLE `customer_balances` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `current_balance` decimal(12,2) DEFAULT 0.00,
  `credit_limit` decimal(12,2) DEFAULT 0.00,
  `last_transaction_date` date DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_balances`
--

INSERT INTO `customer_balances` (`id`, `customer_id`, `current_balance`, `credit_limit`, `last_transaction_date`, `last_updated`) VALUES
(1, 1, '7242.40', '0.00', '2025-07-23', '2025-07-23 12:02:05'),
(2, 11, '2548.80', '0.00', '2025-07-23', '2025-07-23 12:06:10');

-- --------------------------------------------------------

--
-- Table structure for table `customer_transactions`
--

CREATE TABLE `customer_transactions` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `transaction_type` enum('SALE','PAYMENT','CREDIT_NOTE','DEBIT_NOTE','OPENING') NOT NULL,
  `reference_type` enum('INVOICE','PAYMENT','ADJUSTMENT') NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `debit_amount` decimal(12,2) DEFAULT 0.00,
  `credit_amount` decimal(12,2) DEFAULT 0.00,
  `balance_after` decimal(12,2) DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_transactions`
--

INSERT INTO `customer_transactions` (`id`, `customer_id`, `transaction_type`, `reference_type`, `reference_id`, `reference_no`, `transaction_date`, `debit_amount`, `credit_amount`, `balance_after`, `description`, `created_at`) VALUES
(1, 1, 'SALE', 'INVOICE', 1, NULL, '2025-07-22', '1239.00', '0.00', '1239.00', 'Sales Invoice: INV0010/2025', '2025-07-23 10:08:18'),
(2, 1, '', 'INVOICE', 1, NULL, '2025-07-23', '0.00', '1239.00', '0.00', 'Deleted Sales Invoice: INV0010/2025', '2025-07-23 10:23:51'),
(3, 1, 'SALE', 'INVOICE', 2, NULL, '2025-07-23', '658.00', '0.00', '658.00', 'Sales Invoice: INV0011/2025', '2025-07-23 10:36:31'),
(4, 1, 'SALE', 'INVOICE', 3, NULL, '2025-07-23', '1274.40', '0.00', '1932.40', 'Sales Invoice: INV0023/2025', '2025-07-23 11:32:48'),
(5, 1, 'SALE', 'INVOICE', 4, NULL, '2025-07-23', '1486.80', '0.00', '3419.20', 'Sales Invoice: INV0025/2025', '2025-07-23 11:41:05'),
(6, 1, 'SALE', 'INVOICE', 5, NULL, '2025-07-23', '1486.80', '0.00', '4906.00', 'Sales Invoice: INV0026/2025', '2025-07-23 11:41:22'),
(7, 1, 'SALE', 'INVOICE', 6, NULL, '2025-07-23', '2336.40', '0.00', '7242.40', 'Updated Sales Invoice: INV0027/2025', '2025-07-23 11:47:41'),
(8, 11, 'SALE', 'INVOICE', 7, NULL, '2025-07-23', '2548.80', '0.00', '2548.80', 'Updated Sales Invoice: INV0028/2025', '2025-07-23 12:02:49');

-- --------------------------------------------------------

--
-- Table structure for table `groups`
--

CREATE TABLE `groups` (
  `id` int(11) NOT NULL,
  `group_name` varchar(100) NOT NULL,
  `group_code` varchar(20) DEFAULT NULL,
  `parent_group_id` int(11) DEFAULT NULL,
  `group_type` enum('Asset','Liability','Income','Expense') NOT NULL,
  `status` enum('Enable','Disable') DEFAULT 'Enable',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `groups`
--

INSERT INTO `groups` (`id`, `group_name`, `group_code`, `parent_group_id`, `group_type`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Assets', 'AST', NULL, 'Asset', 'Enable', '2025-07-19 05:51:55', '2025-07-19 09:46:06'),
(2, 'Current Assets', 'CA', 1, 'Asset', 'Enable', '2025-07-19 05:51:55', '2025-07-19 05:51:55'),
(3, 'Cash-in-Hand', 'CASH', 2, 'Asset', 'Enable', '2025-07-19 05:51:55', '2025-07-19 05:51:55'),
(4, 'Bank Accounts', 'BANK', 2, 'Asset', 'Enable', '2025-07-19 05:51:55', '2025-07-19 05:51:55'),
(5, 'Savings Bank', 'SB', 4, 'Asset', 'Enable', '2025-07-19 05:51:55', '2025-07-19 05:51:55'),
(6, 'Current Bank', 'CB', 4, 'Asset', 'Enable', '2025-07-19 05:51:55', '2025-07-19 05:51:55'),
(7, 'Fixed Deposits', 'FD', 4, 'Asset', 'Enable', '2025-07-19 05:51:55', '2025-07-19 05:51:55'),
(8, 'Assets', 'AST', NULL, 'Asset', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(10, 'Current Assets', 'CA', 8, 'Asset', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(11, 'Bank Accounts', 'BANK', 10, 'Asset', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(12, 'Cash-in-Hand', 'CASH', 10, 'Asset', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(13, 'Sundry Debtors', 'SD', 10, 'Asset', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(14, 'Loans & Advances', 'LA', 10, 'Asset', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(15, 'Investments', 'INV', 8, 'Asset', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(16, 'Deposits (Assets)', 'DA', 10, 'Asset', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(17, 'Stock-in-Hand', 'SIH', 10, 'Asset', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(18, 'Liabilities', 'LIA', NULL, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(19, 'Capital Account', 'CAP', 18, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(20, 'Reserves & Surplus', 'RS', 18, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(21, 'Loans (Liability)', 'LL', 18, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(22, 'Current Liabilities', 'CL', 18, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(23, 'Sundry Creditors', 'SC', 22, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(24, 'Duties & Taxes', 'DT', 22, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(25, 'Provisions', 'PR', 22, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(26, 'Outstanding Expenses', 'OE', 22, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(27, 'Advance from Customers', 'AFC', 22, 'Liability', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(28, 'Income', 'INC', NULL, 'Income', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(29, 'Sales Accounts', 'SA', 28, 'Income', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(30, 'Direct Income', 'DI', 28, 'Income', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(31, 'Indirect Incom', 'II', 28, 'Income', 'Enable', '2025-07-19 10:07:21', '2025-07-23 03:47:08'),
(32, 'Expenses', 'EXP', NULL, 'Expense', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(33, 'Direct Expenses', 'DE', 32, 'Expense', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(34, 'Indirect Expenses', 'IE', 32, 'Expense', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(35, 'Administrative Expenses', 'AE', 34, 'Expense', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(37, 'Depreciation', 'DEP', 34, 'Expense', 'Enable', '2025-07-19 10:07:21', '2025-07-19 10:07:21'),
(39, 'assr', '', 1, 'Asset', 'Enable', '2025-07-21 10:14:48', '2025-07-23 03:47:27'),
(42, 'purchase', 'ex', 32, 'Expense', 'Enable', '2025-07-23 03:41:52', '2025-07-23 03:49:14'),
(43, 'salessssss', '', 32, 'Expense', 'Enable', '2025-07-23 03:49:40', '2025-07-23 03:49:40');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_sequence`
--

CREATE TABLE `invoice_sequence` (
  `id` int(11) NOT NULL,
  `year` year(4) NOT NULL,
  `prefix` varchar(10) DEFAULT 'INV',
  `current_number` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoice_sequence`
--

INSERT INTO `invoice_sequence` (`id`, `year`, `prefix`, `current_number`, `created_at`, `updated_at`) VALUES
(1, 2025, 'INV', 29, '2025-07-23 07:33:20', '2025-07-23 12:02:49');

-- --------------------------------------------------------

--
-- Table structure for table `ledgers`
--

CREATE TABLE `ledgers` (
  `id` int(11) NOT NULL,
  `ledger_name` varchar(255) NOT NULL,
  `ledger_alias` varchar(255) DEFAULT NULL,
  `group_id` int(11) NOT NULL,
  `opening_balance` decimal(15,2) DEFAULT 0.00,
  `balance_type` enum('Dr','Cr') DEFAULT 'Dr',
  `opening_date` date DEFAULT NULL,
  `mailing_name` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'India',
  `pincode` varchar(10) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `pan_no` varchar(10) DEFAULT NULL,
  `gstin_uin` varchar(15) DEFAULT NULL,
  `registration_type` enum('Regular','Composition','Unregistered') DEFAULT 'Regular',
  `tax_type` varchar(50) DEFAULT NULL,
  `tax_percentage` decimal(5,2) DEFAULT 0.00,
  `set_alter_gst_details` enum('Yes','No') DEFAULT 'No',
  `bank_account_holder` varchar(255) DEFAULT NULL,
  `bank_account_no` varchar(50) DEFAULT NULL,
  `bank_ifsc_code` varchar(11) DEFAULT NULL,
  `bank_swift_code` varchar(11) DEFAULT NULL,
  `bank_name` varchar(255) DEFAULT NULL,
  `bank_branch` varchar(255) DEFAULT NULL,
  `enable_cheque_printing` enum('Yes','No') DEFAULT 'No',
  `auto_reconciliation` enum('Yes','No') DEFAULT 'No',
  `enable_epayments` enum('Yes','No') DEFAULT 'No',
  `notional_bank_postdated` enum('Yes','No') DEFAULT 'No',
  `credit_limit` decimal(15,2) DEFAULT 0.00,
  `credit_days` int(11) DEFAULT 0,
  `default_credit_period` int(11) DEFAULT 0,
  `maintain_bill_wise` enum('Yes','No') DEFAULT 'No',
  `check_credit_days_voucher` enum('Yes','No') DEFAULT 'No',
  `cost_centres_applicable` enum('Yes','No') DEFAULT 'No',
  `provide_bank_details` enum('Yes','No') DEFAULT 'No',
  `status` enum('Active','Inactive','Deleted') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ledgers`
--

INSERT INTO `ledgers` (`id`, `ledger_name`, `ledger_alias`, `group_id`, `opening_balance`, `balance_type`, `opening_date`, `mailing_name`, `address`, `city`, `state`, `country`, `pincode`, `phone`, `mobile`, `email`, `website`, `pan_no`, `gstin_uin`, `registration_type`, `tax_type`, `tax_percentage`, `set_alter_gst_details`, `bank_account_holder`, `bank_account_no`, `bank_ifsc_code`, `bank_swift_code`, `bank_name`, `bank_branch`, `enable_cheque_printing`, `auto_reconciliation`, `enable_epayments`, `notional_bank_postdated`, `credit_limit`, `credit_days`, `default_credit_period`, `maintain_bill_wise`, `check_credit_days_voucher`, `cost_centres_applicable`, `provide_bank_details`, `status`, `created_at`, `updated_at`) VALUES
(1, 'keyur Chatbar', 'KC', 13, '7850.00', 'Cr', '2025-07-21', 'kc', 'Jayram Apartment B-302\r\nPanchpipla Road', 'Jetpur', 'Gujarat', 'India', '360370', '9909380620', '', 'kunal01493@gmail.com', '', 'AAAAA1234R', '24AAAAA1234r2zf', 'Regular', '', '0.00', '', '', '', '', '', '', '', '', '', '', '', '0.00', 0, 0, '', '', '', '', 'Active', '2025-07-21 04:50:58', '2025-07-23 10:12:26'),
(2, 'CGST', 'tax', 24, '18000.00', 'Dr', '2025-07-21', '', '', '', '', 'India', '', '', '', '', '', '', '', 'Regular', 'CGST', '9.00', 'Yes', '', '', '', '', '', '', 'No', 'No', 'No', 'No', '0.00', 0, 0, 'No', 'No', 'No', 'No', 'Active', '2025-07-21 04:54:42', '2025-07-22 10:43:28'),
(3, 'State Tex', '', 24, '5000.00', 'Cr', '2025-07-21', '', '', '', '', 'India', '', '', '', '', '', '', '', 'Regular', 'SGST', '18.00', 'No', '', '', '', '', '', '', 'No', 'No', 'No', 'No', '0.00', 0, 0, 'No', 'No', 'No', 'No', 'Active', '2025-07-21 05:38:59', '2025-07-22 10:43:21'),
(4, 'State Bank Of India', '', 4, '14650.00', 'Cr', '2025-07-21', '', '', '', '', 'India', '', '', '', '', '', '', '', 'Regular', '', '0.00', 'No', 'Keyur', '3', '', '', '', '', 'No', 'No', 'No', 'No', NULL, NULL, NULL, 'No', 'No', 'No', 'No', 'Active', '2025-07-21 11:22:36', '2025-07-22 11:11:57'),
(5, 'Telphone Bill', '', 32, '2462.00', 'Dr', '2025-07-22', '', '', '', '', 'India', '', '', '', '', '', '', '', 'Regular', '', '0.00', 'No', '', '', '', '', '', '', 'No', 'No', 'No', 'No', NULL, NULL, NULL, 'No', 'No', 'No', 'No', 'Active', '2025-07-22 06:42:08', '2025-07-22 09:34:26'),
(6, 'Cash', 'cash', 3, '43512.00', 'Cr', '2025-07-22', '', '', '', '', 'India', '', '', '', '', '', '', '', 'Regular', '', '0.00', 'No', '', '', '', '', '', '', 'No', 'No', 'No', 'No', NULL, NULL, NULL, 'No', 'No', 'No', 'No', 'Active', '2025-07-22 10:38:19', '2025-07-22 11:08:41'),
(7, 'Bank Of India', 'BOB', 11, '52012.00', 'Dr', '2025-07-22', '', 'mg road opee garden', 'jetpur', 'gujrat', 'India', '360370', '224044', '9909908998', 'bob@gmaill.com', '', '', '', 'Regular', '', '0.00', 'No', 'Kumar', '546343468468468', 'bob12314', 'dfsfsd2413', 'BOB', 'jetpur', 'Yes', 'Yes', 'Yes', 'Yes', NULL, NULL, NULL, 'No', 'No', 'No', 'No', 'Active', '2025-07-22 10:40:33', '2025-07-22 11:11:57'),
(8, 'Kumar Mehta', 'Kumar', 23, '0.00', 'Dr', '2025-07-22', 'KM', 'Mg Road', 'jetpur', 'gujrat', 'India', '360370', '224044', '9426483807', 'kumar@gmail.com', '', '', '', 'Regular', '', '0.00', 'No', '', '', '', '', '', '', 'No', 'No', 'No', 'No', NULL, NULL, NULL, 'Yes', 'Yes', 'Yes', 'Yes', 'Active', '2025-07-22 12:21:37', '2025-07-22 12:21:37'),
(9, 'Purchase Return', '', 42, '0.00', 'Dr', '2025-07-23', '', '', '', '', 'India', '', '', '', '', '', '', '', 'Regular', '', '0.00', 'No', '', '', '', '', '', '', 'No', 'No', 'No', 'No', NULL, NULL, NULL, 'No', 'No', 'No', 'No', 'Active', '2025-07-23 05:09:13', '2025-07-23 05:09:13'),
(10, 'Purchase A/c', '', 42, '0.00', 'Dr', '2025-07-23', '', '', '', '', 'India', '', '', '', '', '', '', '', 'Regular', '', '0.00', 'No', '', '', '', '', '', '', 'No', 'No', 'No', 'No', NULL, NULL, NULL, 'No', 'No', 'No', 'No', 'Active', '2025-07-23 05:09:59', '2025-07-23 05:09:59'),
(11, 'Sales A/c', 'inco', 29, '0.00', 'Dr', '2025-07-23', '', '', '', '', 'India', '', '', '', '', '', '', '', 'Regular', '', '0.00', 'No', '', '', '', '', '', '', 'No', 'No', 'No', 'No', NULL, NULL, NULL, 'No', 'No', 'No', 'No', 'Active', '2025-07-23 09:05:01', '2025-07-23 09:05:01');

-- --------------------------------------------------------

--
-- Table structure for table `payment_vouchers`
--

CREATE TABLE `payment_vouchers` (
  `id` int(11) NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `voucher_date` date NOT NULL,
  `ledger_id` int(11) NOT NULL,
  `bank_ledger_id` int(11) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `narration` text DEFAULT NULL,
  `payment_mode` enum('cash','bank','cheque') NOT NULL DEFAULT 'cash',
  `cheque_no` varchar(50) DEFAULT NULL,
  `cheque_date` date DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_vouchers`
--

INSERT INTO `payment_vouchers` (`id`, `voucher_no`, `voucher_date`, `ledger_id`, `bank_ledger_id`, `amount`, `narration`, `payment_mode`, `cheque_no`, `cheque_date`, `reference_no`, `created_at`, `updated_at`, `created_by`, `status`) VALUES
(2, 'PAY0001', '2025-07-22', 5, NULL, '12.00', '1', 'cash', '', NULL, '', '2025-07-22 09:19:03', '2025-07-22 09:19:03', NULL, 'Active'),
(3, 'PAY0002', '2025-07-22', 5, 4, '800.00', '', 'cheque', '12', '2025-07-22', '123', '2025-07-22 09:20:27', '2025-07-22 09:24:55', NULL, 'Active'),
(4, 'PAY0003', '2025-07-22', 5, NULL, '100.00', '12', 'cash', '', NULL, '', '2025-07-22 09:24:04', '2025-07-22 09:32:40', NULL, 'Active'),
(5, 'PAY0004', '2025-07-22', 5, 4, '125.00', '654654', 'cheque', '164645', '2025-07-22', '123', '2025-07-22 09:33:16', '2025-07-22 09:33:16', NULL, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_alias` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `product_group_id` int(11) DEFAULT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `under_product` enum('Primary','Secondary') DEFAULT 'Primary',
  `product_type` enum('Goods','Services') DEFAULT 'Goods',
  `gst_applicable` enum('Yes','No') DEFAULT 'Yes',
  `hsn_sac_code` varchar(50) DEFAULT NULL,
  `gst_rate` decimal(5,2) DEFAULT 0.00,
  `purchase_rate` decimal(10,2) DEFAULT 0.00,
  `sale_rate` decimal(10,2) DEFAULT 0.00,
  `mrp` decimal(10,2) DEFAULT 0.00,
  `opening_stock` decimal(10,2) DEFAULT 0.00,
  `minimum_stock` decimal(10,2) DEFAULT 0.00,
  `maximum_stock` decimal(10,2) DEFAULT 0.00,
  `status` enum('Enable','Disable') DEFAULT 'Enable',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `product_name`, `product_alias`, `category_id`, `product_group_id`, `unit_id`, `product_image`, `under_product`, `product_type`, `gst_applicable`, `hsn_sac_code`, `gst_rate`, `purchase_rate`, `sale_rate`, `mrp`, `opening_stock`, `minimum_stock`, `maximum_stock`, `status`, `created_at`, `updated_at`) VALUES
(1, '10th math', 'eng', 2, 2, 1, '', 'Primary', 'Goods', 'Yes', '', '18.00', '0.00', '0.00', '0.00', '-164.00', '0.00', '0.00', 'Enable', '2025-07-21 09:56:02', '2025-07-23 12:06:10');

-- --------------------------------------------------------

--
-- Table structure for table `product_groups`
--

CREATE TABLE `product_groups` (
  `id` int(11) NOT NULL,
  `group_name` varchar(255) NOT NULL,
  `status` enum('Enable','Disable') NOT NULL DEFAULT 'Enable',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_groups`
--

INSERT INTO `product_groups` (`id`, `group_name`, `status`, `created_at`, `updated_at`) VALUES
(2, 'Books', 'Enable', '2025-07-21 07:02:01', '2025-07-21 07:02:01');

-- --------------------------------------------------------

--
-- Table structure for table `product_stock`
--

CREATE TABLE `product_stock` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `current_stock` decimal(10,2) DEFAULT 0.00,
  `reserved_stock` decimal(10,2) DEFAULT 0.00,
  `available_stock` decimal(10,2) GENERATED ALWAYS AS (`current_stock` - `reserved_stock`) VIRTUAL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_stock`
--

INSERT INTO `product_stock` (`id`, `product_id`, `current_stock`, `reserved_stock`, `last_updated`) VALUES
(1, 1, '2338.00', '0.00', '2025-07-24 06:13:56');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_invoices`
--

CREATE TABLE `purchase_invoices` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `purchase_account_id` int(11) DEFAULT NULL,
  `bill_no` varchar(50) NOT NULL,
  `bill_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `reference_no` varchar(50) DEFAULT NULL,
  `place_of_supply` varchar(100) DEFAULT NULL,
  `narration` text DEFAULT NULL,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `freight_amount` decimal(15,2) DEFAULT 0.00,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `status` enum('Active','Cancelled','Deleted') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_invoices`
--

INSERT INTO `purchase_invoices` (`id`, `supplier_id`, `purchase_account_id`, `bill_no`, `bill_date`, `due_date`, `reference_no`, `place_of_supply`, `narration`, `discount_amount`, `freight_amount`, `subtotal`, `tax_amount`, `total_amount`, `status`, `created_at`, `updated_at`) VALUES
(16, 8, 10, 'RC/001', '2025-07-23', '2025-08-01', '5555', NULL, 'Loc5al purchase', '55.00', '10.00', '5455.00', '990.00', '6445.00', 'Active', '2025-07-23 07:27:11', '2025-07-23 07:27:11');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_invoice_items`
--

CREATE TABLE `purchase_invoice_items` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `gst_rate` decimal(5,2) DEFAULT 0.00,
  `sgst_amount` decimal(15,2) DEFAULT 0.00,
  `cgst_amount` decimal(15,2) DEFAULT 0.00,
  `igst_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_invoice_items`
--

INSERT INTO `purchase_invoice_items` (`id`, `invoice_id`, `product_id`, `quantity`, `rate`, `amount`, `gst_rate`, `sgst_amount`, `cgst_amount`, `igst_amount`, `total_amount`, `created_at`) VALUES
(0, 0, 1, '50.00', '180.00', '9000.00', '18.00', '145.80', '145.80', '0.00', '9291.60', '2025-07-22 13:16:15'),
(0, 15, 1, '50.00', '80.00', '4000.00', '18.00', '360.00', '360.00', '0.00', '4720.00', '2025-07-23 07:12:07'),
(0, 16, 1, '50.00', '110.00', '5500.00', '18.00', '495.00', '495.00', '0.00', '6490.00', '2025-07-23 07:27:11');

-- --------------------------------------------------------

--
-- Table structure for table `receipt_vouchers`
--

CREATE TABLE `receipt_vouchers` (
  `id` int(11) NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `voucher_date` date NOT NULL,
  `ledger_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `narration` text DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `instrument_date` date DEFAULT NULL,
  `bank_ledger_id` int(11) DEFAULT NULL,
  `cheque_no` varchar(50) DEFAULT NULL,
  `drawer_bank` varchar(255) DEFAULT NULL,
  `is_post_dated` enum('Yes','No') DEFAULT 'No',
  `post_date` date DEFAULT NULL,
  `company_id` int(11) DEFAULT 1,
  `financial_year` varchar(20) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `status` enum('Active','Cancelled','Deleted') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `receipt_vouchers`
--

INSERT INTO `receipt_vouchers` (`id`, `voucher_no`, `voucher_date`, `ledger_id`, `amount`, `narration`, `reference_no`, `instrument_date`, `bank_ledger_id`, `cheque_no`, `drawer_bank`, `is_post_dated`, `post_date`, `company_id`, `financial_year`, `created_by`, `status`, `created_at`, `updated_at`) VALUES
(1, 'RCP0001', '2025-07-21', 1, '100.00', 'ghhkg', '', '0000-00-00', 0, '', '', 'No', '0000-00-00', 1, NULL, NULL, 'Active', '2025-07-21 11:41:55', '2025-07-21 11:44:50'),
(3, 'RCP0002', '2025-07-22', 1, '1000.00', 'For ', '', NULL, NULL, '', '', 'No', NULL, 1, NULL, NULL, 'Active', '2025-07-22 04:57:59', '2025-07-22 06:01:22'),
(4, 'RCP0003', '2025-07-22', 1, '10.00', 'xddd', '', NULL, NULL, '', '', 'No', NULL, 1, NULL, NULL, 'Active', '2025-07-22 05:06:49', '2025-07-22 05:37:22'),
(6, 'RCP0004', '2025-07-23', 1, '1240.00', '', '', NULL, NULL, '', '', 'No', NULL, 1, NULL, NULL, 'Active', '2025-07-23 10:12:26', '2025-07-23 10:12:26');

-- --------------------------------------------------------

--
-- Table structure for table `sales_invoices`
--

CREATE TABLE `sales_invoices` (
  `id` int(11) NOT NULL,
  `invoice_no` varchar(50) NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NOT NULL,
  `customer_id` int(11) NOT NULL,
  `sales_account_id` int(11) NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `narration` text DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) DEFAULT 0.00,
  `freight_amount` decimal(12,2) DEFAULT 0.00,
  `sgst_amount` decimal(12,2) DEFAULT 0.00,
  `cgst_amount` decimal(12,2) DEFAULT 0.00,
  `igst_amount` decimal(12,2) DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `payment_status` enum('PENDING','PARTIAL','PAID') DEFAULT 'PENDING',
  `status` enum('DRAFT','SENT','PAID','CANCELLED') DEFAULT 'DRAFT',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales_invoices`
--

INSERT INTO `sales_invoices` (`id`, `invoice_no`, `invoice_date`, `due_date`, `customer_id`, `sales_account_id`, `reference`, `narration`, `subtotal`, `discount_amount`, `freight_amount`, `sgst_amount`, `cgst_amount`, `igst_amount`, `total_amount`, `payment_status`, `status`, `created_at`, `updated_at`) VALUES
(2, 'INV0011/2025', '2025-07-23', '2025-07-25', 1, 11, '44654', 'Local sales', '550.00', '50.00', '0.00', '54.00', '54.00', '0.00', '658.00', 'PENDING', 'SENT', '2025-07-23 10:36:31', '2025-07-23 10:36:31'),
(3, 'INV0023/2025', '2025-07-23', '2025-08-01', 1, 11, '', 'Local sales', '1080.00', '0.00', '0.00', '97.20', '97.20', '0.00', '1274.40', 'PENDING', 'SENT', '2025-07-23 11:32:47', '2025-07-23 11:32:47'),
(4, 'INV0025/2025', '2025-07-23', '2025-08-01', 1, 11, '', 'Local sales', '1260.00', '0.00', '0.00', '113.40', '113.40', '0.00', '1486.80', 'PENDING', 'SENT', '2025-07-23 11:41:05', '2025-07-23 11:41:05'),
(5, 'INV0026/2025', '2025-07-23', '2025-08-01', 1, 11, '', 'Local sales', '1260.00', '0.00', '0.00', '113.40', '113.40', '0.00', '1486.80', 'PENDING', 'SENT', '2025-07-23 11:41:22', '2025-07-23 11:41:22'),
(6, 'INV0027/2025', '2025-07-23', '2025-08-01', 1, 11, '', 'Local sales', '1980.00', '0.00', '0.00', '178.20', '178.20', '0.00', '2336.40', 'PENDING', 'SENT', '2025-07-23 11:47:41', '2025-07-23 12:02:05'),
(7, 'INV0028/2025', '2025-07-23', '2025-08-02', 11, 11, '', 'Local sales', '2160.00', '0.00', '0.00', '194.40', '194.40', '0.00', '2548.80', 'PENDING', 'SENT', '2025-07-23 12:02:49', '2025-07-23 12:06:10');

-- --------------------------------------------------------

--
-- Table structure for table `sales_invoice_items`
--

CREATE TABLE `sales_invoice_items` (
  `id` int(11) NOT NULL,
  `sales_invoice_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `gst_rate` decimal(5,2) DEFAULT 0.00,
  `gst_amount` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales_invoice_items`
--

INSERT INTO `sales_invoice_items` (`id`, `sales_invoice_id`, `product_id`, `quantity`, `rate`, `amount`, `gst_rate`, `gst_amount`, `created_at`) VALUES
(1, 1, 1, '5.00', '210.00', '1050.00', '18.00', '189.00', '2025-07-23 10:08:18'),
(2, 2, 1, '5.00', '120.00', '600.00', '18.00', '108.00', '2025-07-23 10:36:31'),
(3, 3, 1, '6.00', '180.00', '1080.00', '18.00', '194.40', '2025-07-23 11:32:47'),
(4, 4, 1, '7.00', '180.00', '1260.00', '18.00', '226.80', '2025-07-23 11:41:05'),
(5, 5, 1, '7.00', '180.00', '1260.00', '18.00', '226.80', '2025-07-23 11:41:22'),
(6, 6, 1, '11.00', '180.00', '1980.00', '18.00', '356.40', '2025-07-23 11:47:41'),
(7, 7, 1, '18.00', '120.00', '2160.00', '18.00', '388.80', '2025-07-23 12:02:49');

-- --------------------------------------------------------

--
-- Table structure for table `stock_adjustments`
--

CREATE TABLE `stock_adjustments` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `adjustment_type` enum('increase','decrease') NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `reason` text NOT NULL,
  `previous_stock` decimal(10,2) NOT NULL,
  `new_stock` decimal(10,2) NOT NULL,
  `adjustment_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_adjustments`
--

INSERT INTO `stock_adjustments` (`id`, `product_id`, `adjustment_type`, `quantity`, `reason`, `previous_stock`, `new_stock`, `adjustment_date`, `created_at`) VALUES
(1, 1, 'increase', '2502.00', 'not his', '-164.00', '2338.00', '2025-07-24', '2025-07-24 06:13:57');

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `movement_type` enum('IN','OUT','ADJUSTMENT') NOT NULL,
  `reference_type` enum('PURCHASE','SALE','ADJUSTMENT','OPENING') NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit_cost` decimal(10,2) DEFAULT 0.00,
  `total_value` decimal(12,2) DEFAULT 0.00,
  `movement_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `product_id`, `movement_type`, `reference_type`, `reference_id`, `quantity`, `unit_cost`, `total_value`, `movement_date`, `notes`, `created_at`) VALUES
(6, 1, 'IN', 'PURCHASE', 8, '5.00', '100.00', '500.00', '2025-07-23', 'Purchase Invoice: RC/003', '2025-07-23 05:41:25'),
(7, 1, 'IN', 'PURCHASE', 9, '5.00', '100.00', '500.00', '2025-07-23', 'Purchase Invoice: RC/003', '2025-07-23 05:43:15'),
(8, 1, 'IN', 'PURCHASE', 10, '100.00', '50.00', '5000.00', '2025-07-23', 'Purchase Invoice: RC/004', '2025-07-23 05:44:05'),
(9, 1, 'IN', 'PURCHASE', 11, '100.00', '50.00', '5000.00', '2025-07-23', 'Purchase Invoice: RC/004', '2025-07-23 05:55:37'),
(10, 1, 'IN', 'PURCHASE', 12, '50.00', '100.00', '5000.00', '2025-07-23', 'Purchase Invoice: RC/005', '2025-07-23 06:06:31'),
(11, 1, 'OUT', '', 12, '50.00', '100.00', '5000.00', '2025-07-23', 'Reverse for edit: RC/005', '2025-07-23 06:29:37'),
(12, 1, 'IN', '', 12, '40.00', '100.00', '5000.00', '2025-07-23', 'Updated Purchase Invoice: RC/005', '2025-07-23 06:29:37'),
(13, 1, 'OUT', '', 11, '100.00', '50.00', '5000.00', '2025-07-23', 'Delete Purchase Invoice: RC/004', '2025-07-23 06:30:30'),
(14, 1, 'OUT', '', 9, '5.00', '100.00', '500.00', '2025-07-23', 'Delete Purchase Invoice: RC/003', '2025-07-23 06:30:38'),
(15, 1, 'OUT', '', 12, '40.00', '100.00', '5000.00', '2025-07-23', 'Reverse for edit: RC/005', '2025-07-23 06:30:57'),
(16, 1, 'IN', '', 12, '40.00', '80.00', '5000.00', '2025-07-23', 'Updated Purchase Invoice: RC/005', '2025-07-23 06:30:57'),
(17, 1, 'OUT', '', 12, '40.00', '80.00', '5000.00', '2025-07-23', 'Reverse for edit: RC/005', '2025-07-23 06:46:23'),
(18, 1, 'IN', '', 12, '30.00', '80.00', '2400.00', '2025-07-23', 'Updated Purchase Invoice: RC/005', '2025-07-23 06:46:23'),
(19, 1, 'OUT', '', 12, '30.00', '80.00', '2400.00', '2025-07-23', 'Delete Purchase Invoice: RC/005', '2025-07-23 06:49:33'),
(20, 1, 'OUT', '', 10, '100.00', '50.00', '5000.00', '2025-07-23', 'Delete Purchase Invoice: RC/004', '2025-07-23 06:49:36'),
(21, 1, 'OUT', '', 8, '5.00', '100.00', '500.00', '2025-07-23', 'Delete Purchase Invoice: RC/003', '2025-07-23 06:49:40'),
(22, 1, 'OUT', '', 2, '50.00', '5.00', '250.00', '2025-07-23', 'Delete Purchase Invoice: RC/002', '2025-07-23 06:49:43'),
(23, 1, 'IN', 'PURCHASE', 13, '200.00', '80.00', '16000.00', '2025-07-23', 'Purchase Invoice: RC/001', '2025-07-23 06:50:22'),
(24, 1, 'IN', 'PURCHASE', 14, '50.00', '80.00', '4000.00', '2025-07-23', 'Purchase Invoice: RC/002', '2025-07-23 07:04:39'),
(25, 1, 'IN', 'PURCHASE', 15, '50.00', '80.00', '4000.00', '2025-07-23', 'Purchase Invoice: RC/003', '2025-07-23 07:07:43'),
(26, 1, 'OUT', '', 14, '50.00', '80.00', '4000.00', '2025-07-23', 'Reverse for edit: RC/002', '2025-07-23 07:08:05'),
(27, 1, 'IN', '', 14, '20.00', '80.00', '1600.00', '2025-07-23', 'Updated Purchase Invoice: RC/002', '2025-07-23 07:08:05'),
(28, 1, 'OUT', '', 15, '50.00', '80.00', '4000.00', '2025-07-23', 'Reverse for edit: RC/003', '2025-07-23 07:10:42'),
(29, 1, 'IN', '', 15, '50.00', '80.00', '4000.00', '2025-07-23', 'Updated Purchase Invoice: RC/003', '2025-07-23 07:10:42'),
(30, 1, 'OUT', '', 15, '50.00', '80.00', '4000.00', '2025-07-23', 'Reverse for edit: RC/003', '2025-07-23 07:12:06'),
(31, 1, 'IN', '', 15, '50.00', '80.00', '4000.00', '2025-07-23', 'Updated Purchase Invoice: RC/003', '2025-07-23 07:12:07'),
(32, 1, 'OUT', '', 15, '50.00', '80.00', '4000.00', '2025-07-23', 'Delete Purchase Invoice: RC/003', '2025-07-23 07:12:32'),
(33, 1, 'OUT', '', 14, '20.00', '80.00', '1600.00', '2025-07-23', 'Delete Purchase Invoice: RC/002', '2025-07-23 07:21:17'),
(34, 1, 'OUT', '', 13, '200.00', '80.00', '16000.00', '2025-07-23', 'Delete Purchase Invoice: RC/001', '2025-07-23 07:26:17'),
(35, 1, 'IN', 'PURCHASE', 16, '50.00', '110.00', '5500.00', '2025-07-23', 'Purchase Invoice: RC/001', '2025-07-23 07:27:11'),
(36, 1, 'OUT', 'SALE', 1, '5.00', '210.00', '1050.00', '2025-07-22', 'Sales Invoice: INV0010/2025', '2025-07-23 10:08:18'),
(37, 1, 'IN', '', 1, '5.00', '210.00', '1050.00', '2025-07-23', 'Delete Sales Invoice: INV0010/2025', '2025-07-23 10:23:51'),
(38, 1, 'OUT', 'SALE', 2, '5.00', '120.00', '600.00', '2025-07-23', 'Sales Invoice: INV0011/2025', '2025-07-23 10:36:31'),
(39, 1, 'OUT', 'SALE', 3, '6.00', '180.00', '1080.00', '2025-07-23', 'Sales Invoice: INV0023/2025', '2025-07-23 11:32:47'),
(40, 1, 'OUT', 'SALE', 4, '7.00', '180.00', '1260.00', '2025-07-23', 'Sales Invoice: INV0025/2025', '2025-07-23 11:41:05'),
(41, 1, 'OUT', 'SALE', 5, '7.00', '180.00', '1260.00', '2025-07-23', 'Sales Invoice: INV0026/2025', '2025-07-23 11:41:22'),
(42, 1, 'OUT', 'SALE', 6, '11.00', '180.00', '1980.00', '2025-07-23', 'Updated Sales Invoice: INV0027/2025', '2025-07-23 11:47:41'),
(43, 1, 'OUT', 'SALE', 7, '18.00', '120.00', '2160.00', '2025-07-23', 'Updated Sales Invoice: INV0028/2025', '2025-07-23 12:02:49');

-- --------------------------------------------------------

--
-- Table structure for table `supplier_balances`
--

CREATE TABLE `supplier_balances` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `current_balance` decimal(12,2) DEFAULT 0.00,
  `credit_limit` decimal(12,2) DEFAULT 0.00,
  `last_transaction_date` date DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier_balances`
--

INSERT INTO `supplier_balances` (`id`, `supplier_id`, `current_balance`, `credit_limit`, `last_transaction_date`, `last_updated`) VALUES
(1, 1, '0.00', '0.00', NULL, '2025-07-23 05:17:10'),
(2, 2, '0.00', '0.00', NULL, '2025-07-23 05:17:10'),
(3, 3, '0.00', '0.00', NULL, '2025-07-23 05:17:10'),
(4, 4, '0.00', '0.00', NULL, '2025-07-23 05:17:10'),
(5, 5, '0.00', '0.00', NULL, '2025-07-23 05:17:10'),
(6, 6, '0.00', '0.00', NULL, '2025-07-23 05:17:10'),
(7, 7, '0.00', '0.00', NULL, '2025-07-23 05:17:10'),
(8, 8, '-4470.00', '0.00', '2025-07-23', '2025-07-23 07:27:11'),
(9, 9, '0.00', '0.00', NULL, '2025-07-23 05:17:10'),
(10, 10, '0.00', '0.00', NULL, '2025-07-23 05:17:10');

-- --------------------------------------------------------

--
-- Table structure for table `supplier_transactions`
--

CREATE TABLE `supplier_transactions` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `transaction_type` enum('PURCHASE','PAYMENT','CREDIT_NOTE','DEBIT_NOTE','OPENING') NOT NULL,
  `reference_type` enum('INVOICE','PAYMENT','ADJUSTMENT') NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `debit_amount` decimal(12,2) DEFAULT 0.00,
  `credit_amount` decimal(12,2) DEFAULT 0.00,
  `balance_after` decimal(12,2) DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier_transactions`
--

INSERT INTO `supplier_transactions` (`id`, `supplier_id`, `transaction_type`, `reference_type`, `reference_id`, `reference_no`, `transaction_date`, `debit_amount`, `credit_amount`, `balance_after`, `description`, `created_at`) VALUES
(1, 8, 'PURCHASE', 'INVOICE', 8, NULL, '2025-07-23', '542.80', '0.00', '542.80', 'Purchase Invoice: RC/003', '2025-07-23 05:41:25'),
(2, 8, 'PURCHASE', 'INVOICE', 9, NULL, '2025-07-23', '542.80', '0.00', '1085.60', 'Purchase Invoice: RC/003', '2025-07-23 05:43:15'),
(3, 8, 'PURCHASE', 'INVOICE', 10, NULL, '2025-07-23', '5852.80', '0.00', '6938.40', 'Purchase Invoice: RC/004', '2025-07-23 05:44:05'),
(4, 8, 'PURCHASE', 'INVOICE', 11, NULL, '2025-07-23', '5852.80', '0.00', '12791.20', 'Purchase Invoice: RC/004', '2025-07-23 05:55:38'),
(5, 8, 'PURCHASE', 'INVOICE', 12, NULL, '2025-07-23', '5900.00', '0.00', '18691.20', 'Purchase Invoice: RC/005', '2025-07-23 06:06:31'),
(6, 8, '', 'INVOICE', 12, NULL, '2025-07-23', '5900.00', '0.00', '18691.20', 'Updated Purchase Invoice: RC/005', '2025-07-23 06:29:37'),
(7, 8, '', 'INVOICE', 11, NULL, '2025-07-23', '0.00', '5852.80', '12838.40', 'Deleted Purchase Invoice: RC/004', '2025-07-23 06:30:30'),
(8, 8, '', 'INVOICE', 9, NULL, '2025-07-23', '0.00', '542.80', '12295.60', 'Deleted Purchase Invoice: RC/003', '2025-07-23 06:30:38'),
(9, 8, '', 'INVOICE', 12, NULL, '2025-07-23', '5900.00', '0.00', '12295.60', 'Updated Purchase Invoice: RC/005', '2025-07-23 06:30:57'),
(10, 8, '', 'INVOICE', 12, NULL, '2025-07-23', '2782.00', '0.00', '9177.60', 'Updated Purchase Invoice: RC/005', '2025-07-23 06:46:23'),
(11, 8, '', 'INVOICE', 12, NULL, '2025-07-23', '0.00', '2782.00', '6395.60', 'Deleted Purchase Invoice: RC/005', '2025-07-23 06:49:33'),
(12, 8, '', 'INVOICE', 10, NULL, '2025-07-23', '0.00', '5852.80', '542.80', 'Deleted Purchase Invoice: RC/004', '2025-07-23 06:49:36'),
(13, 8, '', 'INVOICE', 8, NULL, '2025-07-23', '0.00', '542.80', '0.00', 'Deleted Purchase Invoice: RC/003', '2025-07-23 06:49:40'),
(14, 8, '', 'INVOICE', 2, NULL, '2025-07-23', '0.00', '295.00', '-295.00', 'Deleted Purchase Invoice: RC/002', '2025-07-23 06:49:44'),
(15, 8, '', 'INVOICE', 1, NULL, '2025-07-23', '0.00', '10620.00', '-10915.00', 'Deleted Purchase Invoice: RC/001', '2025-07-23 06:49:47'),
(16, 8, 'PURCHASE', 'INVOICE', 13, NULL, '2025-07-23', '18780.00', '0.00', '7865.00', 'Purchase Invoice: RC/001', '2025-07-23 06:50:22'),
(17, 8, 'PURCHASE', 'INVOICE', 14, NULL, '2025-07-23', '4670.00', '0.00', '12535.00', 'Purchase Invoice: RC/002', '2025-07-23 07:04:39'),
(18, 8, 'PURCHASE', 'INVOICE', 15, NULL, '2025-07-23', '4670.00', '0.00', '17205.00', 'Purchase Invoice: RC/003', '2025-07-23 07:07:44'),
(19, 8, '', 'INVOICE', 14, NULL, '2025-07-23', '1838.00', '0.00', '14373.00', 'Updated Purchase Invoice: RC/002', '2025-07-23 07:08:06'),
(20, 8, '', 'INVOICE', 15, NULL, '2025-07-23', '4720.00', '0.00', '14423.00', 'Updated Purchase Invoice: RC/003', '2025-07-23 07:10:42'),
(21, 8, '', 'INVOICE', 15, NULL, '2025-07-23', '4670.00', '0.00', '14373.00', 'Updated Purchase Invoice: RC/003', '2025-07-23 07:12:07'),
(22, 8, '', 'INVOICE', 15, NULL, '2025-07-23', '0.00', '4670.00', '9703.00', 'Deleted Purchase Invoice: RC/003', '2025-07-23 07:12:32'),
(23, 8, '', 'INVOICE', 14, NULL, '2025-07-23', '0.00', '1838.00', '7865.00', 'Deleted Purchase Invoice: RC/002', '2025-07-23 07:21:17'),
(24, 8, '', 'INVOICE', 13, NULL, '2025-07-23', '0.00', '18780.00', '-10915.00', 'Deleted Purchase Invoice: RC/001', '2025-07-23 07:26:17'),
(25, 8, 'PURCHASE', 'INVOICE', 16, NULL, '2025-07-23', '6445.00', '0.00', '-4470.00', 'Purchase Invoice: RC/001', '2025-07-23 07:27:11');

-- --------------------------------------------------------

--
-- Table structure for table `units`
--

CREATE TABLE `units` (
  `id` int(11) NOT NULL,
  `unit_name` varchar(100) NOT NULL,
  `unit_symbol` varchar(20) NOT NULL,
  `unit_type` enum('Simple','Compound') DEFAULT 'Simple',
  `status` enum('Enable','Disable') DEFAULT 'Enable',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `units`
--

INSERT INTO `units` (`id`, `unit_name`, `unit_symbol`, `unit_type`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Numbers', 'nos', 'Simple', 'Enable', '2025-07-21 06:35:44', '2025-07-21 06:39:17'),
(2, 'Gram', 'g', 'Simple', 'Enable', '2025-07-31 09:48:38', '2025-07-31 09:48:38'),
(3, 'Liter', 'L', 'Simple', 'Enable', '2025-07-31 09:48:38', '2025-07-31 09:48:38'),
(4, 'Milliliter', 'ml', 'Simple', 'Enable', '2025-07-31 09:48:38', '2025-07-31 09:48:38'),
(5, 'Meter', 'm', 'Simple', 'Enable', '2025-07-31 09:48:38', '2025-07-31 09:48:38'),
(6, 'Centimeter', 'cm', 'Simple', 'Enable', '2025-07-31 09:48:38', '2025-07-31 09:48:38'),
(7, 'Square Meter', 'm²', 'Compound', 'Enable', '2025-07-31 09:48:38', '2025-07-31 09:48:38'),
(8, 'Cubic Meter', 'm³', 'Compound', 'Enable', '2025-07-31 09:48:38', '2025-07-31 09:48:38'),
(9, 'Piece', 'pcs', 'Simple', 'Enable', '2025-07-31 09:48:38', '2025-07-31 09:48:38'),
(10, 'Dozen', 'doz', 'Compound', 'Enable', '2025-07-31 09:48:38', '2025-07-31 09:48:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `firstname` varchar(255) NOT NULL,
  `lastname` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  `mobile` varchar(255) NOT NULL,
  `level` enum('editor','admin') NOT NULL,
  `state_name` varchar(255) NOT NULL,
  `city_name` varchar(255) NOT NULL,
  `pincode` varchar(255) NOT NULL,
  `status` enum('Enable','Disable') NOT NULL,
  `createdAt` datetime NOT NULL,
  `modifiedAt` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `firstname`, `lastname`, `address`, `username`, `email`, `password`, `image`, `mobile`, `level`, `state_name`, `city_name`, `pincode`, `status`, `createdAt`, `modifiedAt`) VALUES
(1, 'keyur', 'chhatbar', 'Mg road', 'admin', 'krm@gmail.com', 'a52e0d7dedccab5820ebdf0bd39a9bb1', 'krm.jpg', '99909090909', 'admin', 'gujrat', 'jetpur', '360370', 'Enable', '2025-06-10 09:05:38', '2025-07-24 14:09:28'),
(3, 'mehta', 'kumar', 'mg road', 'kumar7670', 'k@gmail.com', '202cb962ac59075b964b07152d234b70', 'krm.jpg', '9426483807', 'admin', 'gujrar', 'jetpur', '360370', 'Enable', '0000-00-00 00:00:00', '');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `company_settings`
--
ALTER TABLE `company_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contra_vouchers`
--
ALTER TABLE `contra_vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `voucher_no` (`voucher_no`),
  ADD KEY `from_ledger_id` (`from_ledger_id`),
  ADD KEY `to_ledger_id` (`to_ledger_id`),
  ADD KEY `voucher_date` (`voucher_date`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `customer_balances`
--
ALTER TABLE `customer_balances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customer_id` (`customer_id`);

--
-- Indexes for table `customer_transactions`
--
ALTER TABLE `customer_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `transaction_date` (`transaction_date`);

--
-- Indexes for table `groups`
--
ALTER TABLE `groups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_group_id` (`parent_group_id`);

--
-- Indexes for table `invoice_sequence`
--
ALTER TABLE `invoice_sequence`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `year_prefix` (`year`,`prefix`);

--
-- Indexes for table `ledgers`
--
ALTER TABLE `ledgers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ledger_name` (`ledger_name`),
  ADD KEY `group_id` (`group_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `payment_vouchers`
--
ALTER TABLE `payment_vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `voucher_no` (`voucher_no`),
  ADD KEY `ledger_id` (`ledger_id`),
  ADD KEY `bank_ledger_id` (`bank_ledger_id`),
  ADD KEY `voucher_date` (`voucher_date`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `product_group_id` (`product_group_id`),
  ADD KEY `unit_id` (`unit_id`);

--
-- Indexes for table `product_groups`
--
ALTER TABLE `product_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `group_name` (`group_name`);

--
-- Indexes for table `product_stock`
--
ALTER TABLE `product_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_product` (`product_id`),
  ADD KEY `idx_product_id` (`product_id`);

--
-- Indexes for table `purchase_invoices`
--
ALTER TABLE `purchase_invoices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_purchase_account_id` (`purchase_account_id`);

--
-- Indexes for table `receipt_vouchers`
--
ALTER TABLE `receipt_vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_voucher` (`voucher_no`,`company_id`,`financial_year`),
  ADD KEY `idx_voucher_date` (`voucher_date`),
  ADD KEY `idx_ledger_id` (`ledger_id`),
  ADD KEY `idx_bank_ledger_id` (`bank_ledger_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `sales_invoices`
--
ALTER TABLE `sales_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `sales_account_id` (`sales_account_id`),
  ADD KEY `invoice_date` (`invoice_date`);

--
-- Indexes for table `sales_invoice_items`
--
ALTER TABLE `sales_invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sales_invoice_id` (`sales_invoice_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_id` (`product_id`),
  ADD KEY `idx_reference` (`reference_type`,`reference_id`),
  ADD KEY `idx_movement_date` (`movement_date`);

--
-- Indexes for table `supplier_balances`
--
ALTER TABLE `supplier_balances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_supplier` (`supplier_id`),
  ADD KEY `idx_supplier_id` (`supplier_id`);

--
-- Indexes for table `supplier_transactions`
--
ALTER TABLE `supplier_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_supplier_id` (`supplier_id`),
  ADD KEY `idx_transaction_date` (`transaction_date`),
  ADD KEY `idx_reference` (`reference_type`,`reference_id`);

--
-- Indexes for table `units`
--
ALTER TABLE `units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unit_symbol` (`unit_symbol`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `company_settings`
--
ALTER TABLE `company_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `contra_vouchers`
--
ALTER TABLE `contra_vouchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `customer_balances`
--
ALTER TABLE `customer_balances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `customer_transactions`
--
ALTER TABLE `customer_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `groups`
--
ALTER TABLE `groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `invoice_sequence`
--
ALTER TABLE `invoice_sequence`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ledgers`
--
ALTER TABLE `ledgers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `payment_vouchers`
--
ALTER TABLE `payment_vouchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `product_groups`
--
ALTER TABLE `product_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `product_stock`
--
ALTER TABLE `product_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `purchase_invoices`
--
ALTER TABLE `purchase_invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `receipt_vouchers`
--
ALTER TABLE `receipt_vouchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `sales_invoices`
--
ALTER TABLE `sales_invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `sales_invoice_items`
--
ALTER TABLE `sales_invoice_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `supplier_balances`
--
ALTER TABLE `supplier_balances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `supplier_transactions`
--
ALTER TABLE `supplier_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `units`
--
ALTER TABLE `units`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `contra_vouchers`
--
ALTER TABLE `contra_vouchers`
  ADD CONSTRAINT `fk_contra_from_ledger` FOREIGN KEY (`from_ledger_id`) REFERENCES `ledgers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_contra_to_ledger` FOREIGN KEY (`to_ledger_id`) REFERENCES `ledgers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `groups`
--
ALTER TABLE `groups`
  ADD CONSTRAINT `fk_groups_parent` FOREIGN KEY (`parent_group_id`) REFERENCES `groups` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`product_group_id`) REFERENCES `product_groups` (`id`),
  ADD CONSTRAINT `products_ibfk_3` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`);

--
-- Constraints for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  ADD CONSTRAINT `stock_adjustments_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
