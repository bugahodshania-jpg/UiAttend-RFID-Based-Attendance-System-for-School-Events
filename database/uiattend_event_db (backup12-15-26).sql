-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3308
-- Generation Time: Dec 15, 2026 at 02:26 AM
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
-- Database: `uiattend_event_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_years`
--

CREATE TABLE `academic_years` (
  `id` int(11) NOT NULL,
  `name` varchar(30) NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `account_setup_tokens`
--

CREATE TABLE `account_setup_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `account_setup_tokens`
--

INSERT INTO `account_setup_tokens` (`id`, `user_id`, `token_hash`, `expires_at`, `used_at`, `created_at`) VALUES
(2, 41, 'cdbca29c663d482016f2ee0317f32047f2c66a339c50a8a07645a8426f76967f', '2026-09-20 19:48:47', '2026-09-20 19:38:28', '2026-09-20 11:33:47'),
(3, 42, 'ed67a7009181ad6527d0cf60e635fbf50b2f8314bcd8fdd5212c7dd34bc0e643', '2026-09-20 20:18:02', '2026-09-20 20:04:07', '2026-09-20 12:03:02'),
(4, 44, '2b74db02d6791dab1ec6d158eefaa70ddfb60b2ecab3410bca3c4b342ad57796', '2026-10-08 20:03:10', '2026-10-08 20:03:10', '2026-10-08 11:57:46'),
(5, 47, 'a83121e85eb4854f8803cba21fb29295a7c19d23db3183c6c41f6e8fa4cd7e51', '2026-10-12 14:18:09', '2026-10-12 14:18:09', '2026-10-12 06:11:29');

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `role` varchar(30) DEFAULT NULL,
  `activity_type` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `activity_status` enum('Success','Failed') NOT NULL DEFAULT 'Success',
  `ip_address` varchar(45) DEFAULT NULL,
  `device` varchar(100) DEFAULT NULL,
  `browser` varchar(100) DEFAULT NULL,
  `os` varchar(100) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `activity_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `username`, `role`, `activity_type`, `description`, `activity_status`, `ip_address`, `device`, `browser`, `os`, `user_agent`, `activity_time`) VALUES
(1, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Blocked) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 20:42:57'),
(2, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Blocked) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 20:43:25'),
(3, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 20:45:16'),
(4, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 20:46:02'),
(5, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new User account @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 20:54:43'),
(6, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Unblocked account Shania Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 20:58:02'),
(7, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new Admin account @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:01:48'),
(8, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new Admin account @riahanna_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:07:29'),
(9, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:14:03'),
(11, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:14:38'),
(12, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:14:55'),
(13, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Unblocked account Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:16:22'),
(14, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:16:27'),
(15, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:16:49'),
(16, 3, 'jeth_taguran', 'Admin', 'Registration', 'Requested deletion of registration for Shania Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:20:54'),
(17, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:21:02'),
(18, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:21:22'),
(19, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:21:39'),
(20, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:21:52'),
(21, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Approved deletion request for Shania Bugahod (registration)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:22:27'),
(22, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:22:34'),
(23, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:22:47'),
(24, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-05 21:28:38'),
(25, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-05 21:28:48'),
(26, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-05 21:29:31'),
(27, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @jeth_taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-05 21:29:49'),
(28, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-05 21:30:00'),
(29, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:55:21'),
(30, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 21:55:41'),
(31, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 22:03:08'),
(32, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 22:03:35'),
(33, 3, 'jeth_taguran', 'Admin', 'Account', 'Created new Admin account @shaun_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 22:51:12'),
(34, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 22:51:54'),
(40, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 22:55:19'),
(41, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new User account @shan_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:15:25'),
(42, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:15:36'),
(49, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:18:27'),
(50, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:24:45'),
(53, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:27:39'),
(54, 1, 'juan_delacruz', 'SuperAdmin', 'Security', 'Set security questions', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:29:03'),
(55, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:29:17'),
(56, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:29:28'),
(57, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Rejected registration for Shania Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:31:56'),
(58, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Cancelled rejection, returned registration to review for Shania Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:32:40'),
(59, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Blocked account Riahanna Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:35:52'),
(60, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Deleted a login log entry (#29)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:45:19'),
(61, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Deleted a login log entry (#28)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:52:06'),
(62, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:52:25'),
(63, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:52:41'),
(64, 3, 'jeth_taguran', 'Admin', 'System', 'Requested deletion of login log entry #30 (@jeth_taguran)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:53:15'),
(65, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:53:23'),
(66, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:53:43'),
(67, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Approved deletion request for @jeth_taguran (login_log)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:54:01'),
(68, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Reverted approved deletion request for @jeth_taguran (login_log)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:54:15'),
(69, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 23:55:41'),
(70, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 00:02:35'),
(71, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 00:02:47'),
(72, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 01:19:51'),
(73, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 01:20:25'),
(74, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 01:20:56'),
(75, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 01:21:38'),
(76, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 01:42:15'),
(77, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 01:42:22'),
(78, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 01:42:25'),
(79, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Locked) â€” incorrect password (3 attempts) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:33:37'),
(80, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:33:58'),
(81, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:34:02'),
(82, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Locked) â€” incorrect password (3 attempts) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:34:52'),
(83, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:35:28'),
(84, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:35:32'),
(85, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Locked) â€” incorrect password (3 attempts) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:41:33'),
(86, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:42:41'),
(87, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:42:45'),
(88, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 02:56:18'),
(89, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 03:06:20'),
(90, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 03:06:55'),
(91, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 03:06:58'),
(92, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 03:25:48'),
(93, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 03:56:06'),
(94, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 03:56:19'),
(95, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:12:41'),
(96, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:12:59'),
(97, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:17:52'),
(98, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:18:17'),
(99, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated privileges for admin Shaun Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:20:56'),
(100, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated privileges for admin Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:21:35'),
(101, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:21:37'),
(102, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:21:54'),
(103, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 05:22:02'),
(104, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 05:22:15'),
(105, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:26:18'),
(106, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:26:36'),
(107, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:26:47'),
(108, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:27:07'),
(109, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:27:17'),
(110, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:38:39'),
(111, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:38:52'),
(112, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:39:02'),
(113, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated privileges for admin Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:55:04'),
(114, 3, 'jeth_taguran', 'Admin', 'Registration', 'Rejected registration for Shania Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 05:56:03'),
(115, 3, 'jeth_taguran', 'Admin', 'Registration', 'Cancelled rejection, returned registration to review for Shania Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 05:56:32'),
(116, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated privileges for admin Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:57:44'),
(117, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated privileges for admin Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 05:58:46'),
(118, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new Admin account @shaji_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 06:13:52'),
(119, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated privileges for admin Shaji Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 06:36:26'),
(120, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated privileges for admin Shaun Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 06:37:01'),
(121, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated privileges for admin Riahanna Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 06:37:26'),
(122, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated privileges for admin Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 06:37:55'),
(123, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new Admin account @ruperto_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 06:41:16'),
(124, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Rejected deletion request for @jeth_taguran (login_log)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 07:41:31'),
(125, 3, 'jeth_taguran', 'Admin', 'System', 'Requested deletion of login log entry #59 (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 07:46:29'),
(126, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Approved deletion request for @juan_delacruz (login_log)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 07:47:03'),
(127, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Undid approved deletion request for @juan_delacruz (login_log) and returned it to pending review', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 07:49:18'),
(128, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 08:03:52'),
(129, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 08:04:03'),
(130, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 09:16:16'),
(131, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 09:16:31'),
(132, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 09:18:18'),
(135, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 09:26:00'),
(136, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 09:55:54'),
(139, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 09:56:56'),
(140, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 09:59:59'),
(144, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 10:04:43'),
(145, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 10:04:55'),
(146, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Rejected registration for Ann Joe', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 10:06:14'),
(147, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Cancelled rejection, returned registration to review for Ann Joe', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 10:06:45'),
(148, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 10:07:05'),
(149, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 21:19:26'),
(150, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 21:19:41'),
(151, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @jeth_taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 21:36:00'),
(152, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-06 21:36:20'),
(153, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 22:55:36'),
(154, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new Admin account @gina_leen', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 22:57:42'),
(155, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new Admin account @emmy_gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 23:07:52'),
(156, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-06 23:16:00'),
(159, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 00:06:05'),
(160, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 00:06:17'),
(161, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 04:19:32'),
(162, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 17:28:02'),
(163, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 17:28:32'),
(164, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 17:28:48'),
(165, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 17:29:04'),
(166, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 17:32:07'),
(167, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 17:58:57'),
(168, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:01:44'),
(169, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:08:24'),
(170, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-07 18:12:49'),
(171, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:23:35'),
(172, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:23:49'),
(173, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:27:19'),
(174, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:28:07'),
(175, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:29:06'),
(176, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:38:36'),
(177, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:38:51'),
(178, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Ruperto Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-07 18:46:11'),
(179, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-10 22:44:47'),
(180, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-10 23:18:01'),
(181, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-10 23:25:41'),
(182, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-10 23:26:55'),
(183, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 06:56:56'),
(184, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 07:04:10'),
(185, NULL, 'admin', NULL, 'Login', 'Login attempt (Failed) for @admin', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 07:04:29'),
(186, NULL, 'cdsfdsf', NULL, 'Login', 'Login attempt (Failed) for @cdsfdsf', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 07:04:35'),
(187, NULL, 'hjhjh', NULL, 'Login', 'Login attempt (Failed) for @hjhjh', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:07:41');
INSERT INTO `activity_logs` (`id`, `user_id`, `username`, `role`, `activity_type`, `description`, `activity_status`, `ip_address`, `device`, `browser`, `os`, `user_agent`, `activity_time`) VALUES
(188, NULL, 'superadmin', NULL, 'Login', 'Login attempt (Failed) for @superadmin', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:07:50'),
(189, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:07:57'),
(190, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:08:02'),
(191, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Locked) â€” incorrect password (3 attempts) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:08:07'),
(192, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:09:54'),
(193, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:09:58'),
(194, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Locked) â€” incorrect password (3 attempts) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:10:02'),
(195, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:12:33'),
(196, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:12:37'),
(197, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Locked) â€” incorrect password (3 attempts) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:13:27'),
(198, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:15:55'),
(199, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:15:59'),
(200, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Locked) â€” incorrect password (3 attempts) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-11 08:16:02'),
(201, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 04:24:23'),
(202, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Ann Joe', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 04:46:12'),
(203, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Shania Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 04:46:45'),
(204, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 04:47:49'),
(205, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 04:51:35'),
(206, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 04:51:45'),
(207, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new User account @ash_rivera', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 05:05:32'),
(209, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Rejected registration for jesh Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 05:15:53'),
(210, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new User account @nana_rivera', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 05:29:47'),
(211, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Cancelled rejection and assigned a new user ID for jesh Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 05:31:59'),
(212, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for jesh Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 05:32:32'),
(213, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 05:43:41'),
(214, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 05:45:33'),
(217, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Rejected registration for Shanny Timogan and moved it out of the user ID sequence', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 05:49:04'),
(218, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new User account @jenny_leen', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 05:50:26'),
(219, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Cancelled rejection and assigned a new user ID for Shanny Timogan', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 05:51:33'),
(220, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Rejected registration for Shanny Timogan and moved it out of the user ID sequence', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 05:56:31'),
(221, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new User account @sisy_rivera', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 05:57:26'),
(222, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Cancelled rejection and assigned a new user ID for Shanny Timogan', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 05:58:19'),
(223, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 06:00:43'),
(224, 3, 'jeth_taguran', 'Admin', 'Registration', 'Rejected registration for Shanny Timogan and moved it out of the user ID sequence', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 06:01:13'),
(225, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Cancelled rejection and assigned a new user ID for Shanny Timogan', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 06:01:58'),
(226, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Emmy Gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 06:13:10'),
(227, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Rejected registration for Shanny Timogan and moved it out of the user ID sequence', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 07:05:24'),
(228, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Cancelled rejection and assigned a new user ID for Shanny Timogan', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 07:05:46'),
(229, 3, 'jeth_taguran', 'Admin', 'Profile', 'Admin updated their profile information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 07:21:25'),
(230, 3, 'jeth_taguran', 'Admin', 'Profile', 'Admin updated their profile information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 07:24:37'),
(235, 3, 'jeth_taguran', 'Admin', 'Profile', 'Admin updated their profile information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 07:33:21'),
(242, 1, 'juan_delacruz', 'SuperAdmin', 'Profile', 'SuperAdmin updated their profile information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 07:50:06'),
(245, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 16:32:28'),
(246, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 16:32:52'),
(252, 3, 'jeth_taguran', 'Admin', 'Security', 'Admin updated their security questions', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 17:07:51'),
(253, 1, 'juan_delacruz', 'SuperAdmin', 'Security', 'SuperAdmin updated their security questions', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 17:16:59'),
(254, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Deleted account Temp Priv', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 17:20:44'),
(258, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 17:51:05'),
(275, NULL, 'jeth.taguran', NULL, 'Login', 'Login attempt (Failed) for @jeth.taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 19:23:42'),
(276, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 19:23:56'),
(277, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 19:24:46'),
(281, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 19:42:49'),
(282, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new User account @shaje_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 19:47:54'),
(283, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 19:48:02'),
(292, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Deleted account @shaje_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 20:24:47'),
(293, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Shanny Timogan', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 20:25:22'),
(294, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new User account @shania_gultiano', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 20:28:40'),
(297, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @jeth_taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 20:34:35'),
(298, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @jeth_taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 20:34:38'),
(307, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new User account @jetskie_tagurs', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 20:47:28'),
(316, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Locked) â€” incorrect password (3 attempts) for @jeth_taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 20:53:11'),
(317, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @jeth_taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 20:53:32'),
(318, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @jeth_taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 20:53:37'),
(319, 3, 'jeth_taguran', 'Admin', 'Security', 'User reset their password', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 21:14:46'),
(320, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Locked) â€” incorrect password (3 attempts) for @jeth_taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 21:15:00'),
(321, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0', '2026-09-12 21:15:44'),
(322, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 00:12:34'),
(323, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 00:12:45'),
(324, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 00:12:48'),
(326, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 00:51:27'),
(327, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 00:55:50'),
(328, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 00:58:52'),
(329, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 00:59:12'),
(330, 3, 'jeth_taguran', 'Admin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 01:04:48'),
(331, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 01:05:04'),
(332, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 01:05:12'),
(333, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Deleted account Riahanna Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 01:22:02'),
(334, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Set Jeth Taguran as the active Super Admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 02:30:57'),
(335, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Blocked) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 02:34:18'),
(336, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 02:34:39'),
(337, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Unblocked account Juan Dela Cruz and set role to Admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 02:48:38'),
(338, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Set Juan Dela Cruz as the active Super Admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 02:57:30'),
(339, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 02:58:03'),
(340, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Unblocked Super Admin Jeth Taguran and blocked the previous active Super Admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:08:10'),
(341, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Blocked) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:08:33'),
(342, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:09:02'),
(343, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Changed Juan Dela Cruz from Super Admin to Admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:13:17'),
(344, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Set Juan Dela Cruz as the active Super Admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:13:49'),
(345, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:14:01'),
(346, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Changed Jeth Taguran from Super Admin to Admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:16:17'),
(347, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Set Jeth Taguran as the active Super Admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:16:36'),
(348, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:16:52'),
(349, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Blocked) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 03:22:24'),
(350, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Blocked) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 03:29:37'),
(351, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Blocked) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 03:34:20'),
(352, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Created new Admin account @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 04:34:45'),
(353, 37, 'jet_rivera', 'User', 'Registration', 'Registered a new User account @jet_rivera', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 04:42:11'),
(354, 37, 'jet_rivera', NULL, 'Login', 'Login attempt (Failed) for @jet_rivera', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 04:42:58'),
(355, 3, 'jeth_taguran', 'SuperAdmin', 'Registration', 'Rejected registration for Jet Rivera and moved it out of the user ID sequence', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 04:45:27'),
(356, 3, 'jeth_taguran', 'SuperAdmin', 'Registration', 'Cancelled rejection and assigned a new user ID for Jet Rivera', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 04:46:06'),
(357, 3, 'jeth_taguran', 'SuperAdmin', 'Registration', 'Approved registration for Jet Rivera', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 04:47:31'),
(358, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 04:51:23'),
(359, 36, 'shania_bugahod', 'Admin', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 04:57:51'),
(360, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @shania_bugahod', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 04:58:22'),
(361, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @shania_bugahod', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 04:58:38'),
(362, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 04:59:30'),
(363, 36, 'shania_bugahod', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:00:09'),
(364, 36, 'shania_bugahod', 'Admin', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:00:15'),
(365, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:00:32'),
(366, 36, 'shania_bugahod', 'Admin', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:01:02'),
(367, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:01:21'),
(368, 36, 'shania_bugahod', 'Admin', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:06:32'),
(369, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:06:47'),
(370, 36, 'shania_bugahod', 'Admin', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:11:24'),
(371, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:13:04'),
(372, 36, 'shania_bugahod', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:13:42'),
(373, 36, 'shania_bugahod', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:13:50'),
(374, 36, 'shania_bugahod', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:14:02'),
(375, 36, 'shania_bugahod', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:14:30'),
(376, 36, 'shania_bugahod', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:17:18'),
(377, 36, 'shania_bugahod', 'Admin', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:17:21'),
(378, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:17:39'),
(379, 36, 'shania_bugahod', 'Admin', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:17:55'),
(380, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Failed) â€” incorrect password for @shania_bugahod', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:18:08'),
(381, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:18:16'),
(382, 36, 'shania_bugahod', 'Admin', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:18:30'),
(383, 36, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:18:42'),
(384, 36, 'shania_bugahod', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:19:44'),
(385, 36, 'shania_bugahod', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:19:53'),
(386, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Created new Admin account @shaje_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 05:42:43'),
(387, 36, 'shania_bugahod', 'Admin', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:43:15'),
(388, 39, 'shaje_taguran', NULL, 'Login', 'Login attempt (Success) for @shaje_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:43:33'),
(389, 39, 'shaje_taguran', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:44:03'),
(390, 39, 'shaje_taguran', 'Admin', 'Profile', 'Completed first-login account information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:44:50'),
(391, 39, 'shaje_taguran', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:48:19'),
(392, 39, 'shaje_taguran', 'Admin', 'Security', 'Changed password during first-login setup', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:49:41'),
(393, 39, 'shaje_taguran', 'Admin', 'Security', 'Set security questions', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-13 05:50:05'),
(394, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Updated privileges for admin Shaje Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 06:50:37'),
(395, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Updated privileges for admin Shaje Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 06:51:18'),
(396, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Updated privileges for admin Shaje Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 06:58:51'),
(397, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Updated privileges for admin Shaje Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 07:00:19'),
(398, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Blocked) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 21:08:47'),
(399, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 21:09:52'),
(400, NULL, 'juan_delecruz', NULL, 'Login', 'Login attempt (Failed) for @juan_delecruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 08:07:10'),
(401, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Blocked) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 08:08:13'),
(402, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 08:09:29'),
(403, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 08:12:27'),
(404, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 08:12:48'),
(405, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Locked) — incorrect password (3 attempts) for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 08:13:39'),
(406, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 08:14:30'),
(407, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 08:15:24'),
(408, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 09:52:31'),
(409, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 09:52:31'),
(410, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin renewed the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 09:52:58'),
(411, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 09:52:58'),
(412, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:04:01'),
(413, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:04:11'),
(414, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin renewed the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:04:24'),
(415, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:04:24');
INSERT INTO `activity_logs` (`id`, `user_id`, `username`, `role`, `activity_type`, `description`, `activity_status`, `ip_address`, `device`, `browser`, `os`, `user_agent`, `activity_time`) VALUES
(416, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin renewed the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:04:54'),
(417, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:04:54'),
(418, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin renewed the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:07:22'),
(419, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:07:22'),
(420, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:11:21'),
(421, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:11:21'),
(422, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:11:38'),
(423, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:11:38'),
(424, 3, 'jeth_taguran', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@jeth_taguran)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:13:15'),
(425, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 10:13:15'),
(426, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin login denied because the active session is already in use (@juan_delacruz)', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 10:14:04'),
(427, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — super admin session already in use for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 10:14:04'),
(428, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin login denied because the active session is already in use (@juan_delacruz)', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:00:41'),
(429, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — super admin session already in use for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:00:41'),
(430, 3, 'jeth_taguran', 'SuperAdmin', 'Login', 'Super Admin renewed the exclusive active session (@jeth_taguran)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:02:18'),
(431, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:02:18'),
(432, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Created new Admin account @shan_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:07:45'),
(433, 40, 'shan_bugahod', 'Admin', 'Security', 'Created password from account setup link', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:09:13'),
(434, 40, 'shan_bugahod', 'Admin', 'Profile', 'Completed first-login account information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:10:51'),
(435, 40, 'shan_bugahod', 'Admin', 'Security', 'Set security questions', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:12:32'),
(436, 3, 'jeth_taguran', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@jeth_taguran)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 11:16:59'),
(437, 3, 'jeth_taguran', 'SuperAdmin', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 11:16:59'),
(438, 40, 'shan_bugahod', NULL, 'Login', 'Login attempt (Success) for @shan_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-20 11:17:51'),
(439, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:19:51'),
(440, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:19:51'),
(441, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new Admin account @taguran_jeth', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:33:47'),
(442, 41, 'taguran_jeth', 'Admin', 'Security', 'Verified email OTP before creating a setup password', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:37:57'),
(443, 41, 'taguran_jeth', 'Admin', 'Security', 'Created password from account setup link', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 11:38:28'),
(444, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Deleted account Shan Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 12:02:17'),
(445, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Created new Admin account @shan_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 12:03:02'),
(446, 42, 'shan_bugahod', 'Admin', 'Security', 'Created password from account setup link', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 12:04:07'),
(447, 42, 'shan_bugahod', 'Admin', 'Profile', 'Completed first-login account information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 12:05:04'),
(448, 42, 'shan_bugahod', 'Admin', 'Security', 'Set security questions', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 12:05:29'),
(449, 42, 'shan_bugahod', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @shan_bugahod', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 12:05:58'),
(450, 42, 'shan_bugahod', NULL, 'Login', 'Login attempt (Success) for @shan_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 12:06:12'),
(451, 42, 'shan_bugahod', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 12:06:41'),
(452, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Added attendance schedule: LCO Days', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:04:13'),
(453, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:16:28'),
(454, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:16:28'),
(455, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:22:59'),
(456, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:22:59'),
(457, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:26:22'),
(458, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:26:22'),
(459, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:26:44'),
(460, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:26:56'),
(461, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:27:13'),
(462, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:27:13'),
(463, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Deleted account @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:28:41'),
(464, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:35:47'),
(465, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:35:47'),
(466, 43, 'shania_bugahod', 'User', 'Registration', 'Registered a new User account @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:41:14'),
(467, NULL, 'shania_bugahod@csucc.edu.ph', NULL, 'Login', 'Login attempt (Failed) for @shania_bugahod@csucc.edu.ph', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:43:10'),
(468, 43, 'shania_bugahod', NULL, 'Login', 'Login attempt (Failed) for @shania_bugahod', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:43:30'),
(469, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:43:56'),
(470, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:43:56'),
(471, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Shania Bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:44:46'),
(472, 1, '', 'SuperAdmin', 'Logout', 'Super Admin released the exclusive active session (@#1)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 13:48:48'),
(473, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 14:05:21'),
(474, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 14:05:21'),
(475, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Recorded live attendance IN for 2026-0003', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 14:47:08'),
(476, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: LCO Days', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 14:59:51'),
(477, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Recorded live attendance OUT for 2026-0003', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 15:00:32'),
(478, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: LCO Days', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 15:14:34'),
(479, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Recorded live attendance IN for 2026-0003', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 15:15:02'),
(480, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: LCO Days', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 15:16:22'),
(481, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Recorded live attendance OUT for 2026-0003', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-20 15:17:00'),
(482, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 02:40:00'),
(483, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 02:40:00'),
(484, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 02:40:00'),
(485, 43, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 02:42:03'),
(486, 43, 'shania_bugahod', 'User', 'System', 'Submitted an attendance concern', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 03:11:36'),
(487, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Reviewed attendance concern #1', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 03:12:20'),
(488, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Reviewed attendance concern #1', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 03:12:37'),
(489, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Reviewed attendance concern #1', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 03:12:56'),
(490, 43, 'shania_bugahod', 'User', 'System', 'Submitted an attendance concern', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 03:44:02'),
(491, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:27:34'),
(492, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:27:34'),
(493, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:27:34'),
(494, 43, 'shania_bugahod', NULL, 'Login', 'Login attempt (Success) for @shania_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 06:39:40'),
(495, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:40:38'),
(496, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:40:38'),
(497, 42, 'shan_bugahod', NULL, 'Login', 'Login attempt (Success) for @shan_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:40:51'),
(498, 42, 'shan_bugahod', 'Admin', 'Logout', 'User @shan_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:41:25'),
(499, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:41:35'),
(500, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:41:35'),
(501, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Added attendance schedule: Kumbati', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:43:16'),
(502, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Recorded live attendance IN for 2026-0003', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:43:55'),
(503, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: Kumbati', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:47:42'),
(504, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Recorded live attendance OUT for 2026-0003', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 06:47:54'),
(505, 43, 'shania_bugahod', 'User', 'Logout', 'User @shania_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 07:16:49'),
(506, 3, 'jeth_taguran', 'SuperAdmin', 'Login', 'Super Admin login denied because the active session is already in use (@jeth_taguran)', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 07:17:06'),
(507, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Failed) — super admin session already in use for @jeth_taguran', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 07:17:06'),
(508, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Blocked Super Admin Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 07:42:13'),
(509, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin renewed the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 07:49:00'),
(510, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 07:49:00'),
(511, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Unblocked Super Admin Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 07:51:56'),
(512, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Blocked Super Admin Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 07:57:19'),
(513, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Unblocked Super Admin Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 08:01:10'),
(514, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 08:15:34'),
(515, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 08:15:34'),
(516, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 08:21:24'),
(517, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 08:21:24'),
(518, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 08:22:02'),
(519, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-21 08:22:02'),
(520, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 09:05:13'),
(521, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-21 09:05:13'),
(522, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-23 11:39:52'),
(523, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-23 11:39:52'),
(524, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-23 11:39:52'),
(525, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-01 09:08:49'),
(526, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-01 09:08:49'),
(527, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-01 09:08:49'),
(528, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Added attendance schedule: Kumbati', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-01 09:10:45'),
(529, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Recorded live attendance IN for 2026-0003', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-01 09:11:06'),
(530, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 09:47:24'),
(531, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 09:47:35'),
(532, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 09:47:35'),
(533, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 09:47:35'),
(534, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 15:02:32'),
(535, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 15:02:39'),
(536, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 15:02:39'),
(537, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 15:02:39'),
(540, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Added attendance schedule: Kumbati', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:00:18'),
(541, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: Kumbati', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:01:05'),
(542, 0, 'rfid-terminal', 'Device', 'System', 'Recorded unregistered RFID 4300C46DDF', 'Success', '192.168.137.47', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-02 16:01:09'),
(543, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Juan Dela Cruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:02:31'),
(544, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:02:31'),
(545, 3, 'jeth_taguran', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@jeth_taguran)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:03:42'),
(546, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:03:42'),
(547, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Updated account information for Juan Dela Cruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:04:13'),
(548, 3, 'jeth_taguran', 'SuperAdmin', 'Account', 'Updated account information for Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:04:40'),
(549, 3, 'jeth_taguran', 'SuperAdmin', 'Logout', 'Super Admin released the exclusive active session (@jeth_taguran)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:04:40'),
(550, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:04:50'),
(551, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:04:59'),
(552, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:05:06'),
(553, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:05:06'),
(554, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Jeth Taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:16:28'),
(555, 3, 'rfid-terminal', 'Device', 'System', 'Recorded IN On Time for Jeth Rivera Taguran', 'Success', '192.168.137.47', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-02 16:19:40'),
(556, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: Kumbati', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-02 16:23:54'),
(557, 3, 'rfid-terminal', 'Device', 'System', 'Recorded OUT On Time for Jeth Rivera Taguran', 'Success', '192.168.137.47', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-02 16:23:59'),
(558, 0, 'rfid-terminal', 'Device', 'System', 'Recorded unregistered RFID 0000000000', 'Success', '192.168.137.47', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-02 16:42:22'),
(559, 0, 'rfid-terminal', 'Device', 'System', 'Recorded unregistered RFID 1F0045F08B', 'Success', '192.168.137.15', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-02 16:56:36'),
(560, NULL, 'juan.delacruz', NULL, 'Login', 'Login attempt (Failed) for @juan.delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-06 07:04:06'),
(561, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-06 07:04:17'),
(562, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-06 07:04:17'),
(563, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-06 07:04:17'),
(564, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Added attendance schedule: Kumbati', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-06 07:06:18'),
(565, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: Kumbati', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-06 07:07:00'),
(566, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Recorded live attendance OUT for 2026-0003', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-06 07:07:22'),
(567, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 08:23:52'),
(568, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 08:23:52'),
(569, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 08:23:52'),
(570, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:07:46'),
(571, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:07:46'),
(572, 42, 'shan_bugahod', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @shan_bugahod', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:08:02'),
(573, 42, 'shan_bugahod', NULL, 'Login', 'Login attempt (Success) for @shan_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:08:17'),
(574, 42, 'shan_bugahod', 'Admin', 'Logout', 'User @shan_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:19:18'),
(575, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:24:31');
INSERT INTO `activity_logs` (`id`, `user_id`, `username`, `role`, `activity_type`, `description`, `activity_status`, `ip_address`, `device`, `browser`, `os`, `user_agent`, `activity_time`) VALUES
(576, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:24:31'),
(577, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:28:02'),
(578, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:28:02'),
(579, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:37:26'),
(580, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:37:26'),
(581, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:41:49'),
(582, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:41:49'),
(583, NULL, 'orgtest_admin1_1791453354', NULL, 'Login', 'Login attempt (Failed) for @orgtest_admin1_1791453354', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:42:03'),
(584, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:43:17'),
(585, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:43:17'),
(586, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:46:28'),
(587, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:46:28'),
(588, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:54:09'),
(589, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 10:54:09'),
(590, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Registered organization admin @augustin_aboc for League of Information Technology Society', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 11:57:46'),
(591, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 11:58:25'),
(592, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 11:58:25'),
(593, 44, 'augustin_aboc', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 12:02:07'),
(594, 44, 'augustin_aboc', 'Admin', 'Security', 'Changed password during first-login setup', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 12:02:40'),
(595, 44, 'augustin_aboc', 'Admin', 'Security', 'Set security questions', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 12:03:10'),
(596, 44, 'augustin_aboc', NULL, 'Login', 'Login attempt (Success) for @augustin_aboc', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 12:05:27'),
(597, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 12:16:35'),
(598, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 12:16:35'),
(599, 44, 'augustin_aboc', 'Admin', 'System', 'Added attendance schedule: IT Days', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 12:20:01'),
(600, 44, 'augustin_aboc', 'Admin', 'System', 'Requested deletion of attendance schedule: IT Days · 2026-10-08 · Morning', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 12:20:16'),
(601, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Approved deletion request for IT Days · 2026-10-08 · Morning ()', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 12:20:50'),
(602, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 15:02:33'),
(603, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 15:02:33'),
(604, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 15:02:33'),
(605, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Added attendance schedule: IT DAYS', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 15:08:23'),
(606, 3, 'rfid-terminal', 'Device', 'System', 'Recorded IN On Time for Jeth Rivera Taguran', 'Success', '192.168.137.139', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-08 15:08:49'),
(607, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:09:27'),
(608, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:09:27'),
(609, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:09:46'),
(610, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 16:12:13'),
(611, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 16:12:13'),
(612, 3, 'jeth_taguran', 'User', 'Profile', 'User updated their profile information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:26:26'),
(613, 3, 'jeth_taguran', 'User', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:27:05'),
(614, 44, 'augustin_aboc', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @augustin_aboc', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:27:24'),
(615, 44, 'augustin_aboc', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @augustin_aboc', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:27:46'),
(616, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Reset password for Augustin Aboc', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 16:28:20'),
(617, 44, 'augustin_aboc', NULL, 'Login', 'Login attempt (Success) for @augustin_aboc', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:28:30'),
(618, 44, 'augustin_aboc', 'Admin', 'Logout', 'User @augustin_aboc logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:29:06'),
(619, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Added attendance schedule: IT DAYS', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 16:30:38'),
(620, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: IT DAYS', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 16:31:35'),
(621, 3, 'rfid-terminal', 'Device', 'System', 'Recorded IN Late for Jeth Rivera Taguran', 'Success', '192.168.137.139', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-08 16:31:47'),
(622, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: IT DAYS', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 16:32:19'),
(623, 3, 'rfid-terminal', 'Device', 'System', 'Recorded OUT Late for Jeth Rivera Taguran', 'Success', '192.168.137.139', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-08 16:32:30'),
(624, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-08 16:43:07'),
(625, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-09 06:14:19'),
(626, 3, 'jeth_taguran', 'User', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-09 06:14:23'),
(627, 44, 'augustin_aboc', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @augustin_aboc', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-09 06:14:58'),
(628, 44, 'augustin_aboc', NULL, 'Login', 'Login attempt (Success) for @augustin_aboc', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-09 06:15:11'),
(629, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-09 06:15:57'),
(630, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-09 06:16:07'),
(631, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-09 06:16:07'),
(632, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-09 06:16:07'),
(633, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-09 09:11:58'),
(634, 3, 'jeth_taguran', 'User', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-09 09:12:03'),
(635, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-09 09:12:18'),
(636, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-09 09:12:18'),
(637, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-10-09 09:12:18'),
(638, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-11 11:26:10'),
(639, 3, 'jeth_taguran', 'User', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-11 11:26:13'),
(640, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-11 11:26:15'),
(641, 3, 'jeth_taguran', 'User', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-11 11:26:21'),
(642, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-11 11:26:33'),
(643, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-11 11:26:33'),
(644, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-11 11:26:33'),
(645, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 01:50:54'),
(646, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 01:50:54'),
(647, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 01:50:54'),
(648, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Added attendance schedule: IT DAYS', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 02:30:57'),
(649, 3, 'rfid-terminal', 'Device', 'System', 'Recorded IN On Time for Jeth Rivera Taguran', 'Success', '192.168.137.247', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 02:31:06'),
(650, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: IT DAYS', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 02:31:48'),
(651, 3, 'rfid-terminal', 'Device', 'System', 'Recorded OUT On Time for Jeth Rivera Taguran', 'Success', '192.168.137.247', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 02:31:56'),
(652, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 05:10:14'),
(653, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 05:10:14'),
(654, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 05:10:14'),
(655, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 05:17:26'),
(656, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 05:17:26'),
(657, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 05:20:50'),
(658, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 05:20:50'),
(659, 45, 'rodel_maraon', 'User', 'Registration', 'Registered a new User account @rodel_maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 05:22:31'),
(660, 45, 'rodel_maraon', NULL, 'Login', 'Login attempt (Failed) for @rodel_maraon', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 05:22:53'),
(661, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Rodel James Maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 05:23:25'),
(662, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: IT DAYS', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 05:25:11'),
(663, 45, 'rfid-terminal', 'Device', 'System', 'Recorded IN On Time for Rodel James Gultiano Maraon', 'Success', '192.168.137.28', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 05:25:34'),
(664, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Updated account information for Rodel James Maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 05:26:32'),
(665, 0, 'rfid-terminal', 'Device', 'System', 'Recorded unregistered RFID 1F0045CEAF', 'Success', '192.168.137.28', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 05:26:48'),
(666, 0, 'rfid-terminal', 'Device', 'System', 'Recorded unregistered RFID 1F0046CEF8', 'Success', '192.168.137.28', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 05:36:36'),
(667, 45, 'rfid-terminal', 'Device', 'System', 'Recorded IN On Time for Rodel James Galardo Maraon', 'Success', '192.168.137.28', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 05:39:55'),
(668, 46, 'eunice_lorenzo', 'User', 'Registration', 'Registered a new User account @eunice_lorenzo', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 05:42:01'),
(669, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Eunice Lorenzo', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 05:42:45'),
(670, 3, 'jeth_taguran', NULL, 'Login', 'Login attempt (Success) for @jeth_taguran', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 05:59:03'),
(671, 44, 'augustin_aboc', NULL, 'Login', 'Login attempt (Success) for @augustin_aboc', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:00:15'),
(672, 44, 'augustin_aboc', 'Admin', 'Profile', 'Completed first-login account information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:00:55'),
(673, 45, 'rfid-terminal', 'Device', 'System', 'Recorded IN Absent for Rodel James Galardo Maraon', 'Success', '192.168.137.36', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 06:03:04'),
(674, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Registered organization admin @nathaniel_palco for LSG', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:11:29'),
(675, 3, 'jeth_taguran', 'User', 'Logout', 'User @jeth_taguran logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 06:12:03'),
(676, 47, 'nathaniel_palco', 'Admin', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:16:01'),
(677, 47, 'nathaniel_palco', 'Admin', 'Security', 'Changed password during first-login setup', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:16:53'),
(678, 47, 'nathaniel_palco', 'Admin', 'Profile', 'Completed first-login account information', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:17:53'),
(679, 47, 'nathaniel_palco', 'Admin', 'Security', 'Set security questions', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:18:09'),
(680, 47, 'nathaniel_palco', NULL, 'Login', 'Login attempt (Success) for @nathaniel_palco', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:18:23'),
(681, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Deleted attendance schedule: IT DAYS', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:20:48'),
(682, 47, 'nathaniel_palco', 'Admin', 'System', 'Added attendance schedule: CEIT Days', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:22:04'),
(683, 1, 'juan_delacruz', 'SuperAdmin', 'System', 'Updated attendance schedule: CEIT Days', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:22:16'),
(684, 45, 'rfid-terminal', 'Device', 'System', 'Recorded IN On Time for Rodel James Galardo Maraon', 'Success', '192.168.137.36', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 06:22:32'),
(685, 46, 'rfid-terminal', 'Device', 'System', 'Recorded IN Late for Eunice Gultiano Lorenzo', 'Success', '192.168.137.36', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 06:23:01'),
(686, 0, 'rfid-terminal', 'Device', 'System', 'Recorded unregistered RFID 1F0045CEAF', 'Success', '192.168.137.36', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 06:26:09'),
(687, 0, 'rfid-terminal', 'Device', 'System', 'Recorded unregistered RFID 1F002851CA', 'Success', '192.168.137.36', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 06:26:37'),
(688, 44, 'augustin_aboc', 'Admin', 'Logout', 'User @augustin_aboc logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:26:45'),
(689, 48, 'kenneth_baldomar', 'User', 'Registration', 'Registered a new User account @kenneth_baldomar', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:30:31'),
(690, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Kenneth Baldomar', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-12 06:31:30'),
(691, 48, 'rfid-terminal', 'Device', 'System', 'Recorded IN Absent for Kenneth Baldomar', 'Success', '192.168.137.36', 'Unknown Device', 'Unknown', 'Unknown', 'ESP32HTTPClient', '2026-10-12 06:31:42'),
(692, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 07:23:40'),
(693, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin renewed the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 07:23:49'),
(694, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 07:23:49'),
(695, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 07:39:43'),
(696, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 07:39:43'),
(697, 47, 'nathaniel_palco', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @nathaniel_palco', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 07:39:58'),
(698, 47, 'nathaniel_palco', NULL, 'Login', 'Login attempt (Success) for @nathaniel_palco', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 07:40:14'),
(699, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-28 06:22:33'),
(700, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-28 06:22:33'),
(701, 49, 'lyka_maraon', 'User', 'Registration', 'Registered a new User account @lyka_maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:40:30'),
(702, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Lyka Maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-28 06:41:14'),
(703, 49, 'lyka_maraon', NULL, 'Login', 'Login attempt (Success) for @lyka_maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:41:27'),
(704, 49, 'lyka_maraon', 'User', 'Logout', 'User @lyka_maraon logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:46:00'),
(705, 49, 'lyka_maraon', NULL, 'Login', 'Login attempt (Success) for @lyka_maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:46:08'),
(706, 49, 'lyka_maraon', 'User', 'Logout', 'User @lyka_maraon logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:52:55'),
(707, 49, 'lyka_maraon', NULL, 'Login', 'Login attempt (Success) for @lyka_maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:53:03'),
(708, 49, 'lyka_maraon', 'User', 'Security', 'Verified email with first-login OTP', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:56:56'),
(709, 49, 'lyka_maraon', 'User', 'Logout', 'User @lyka_maraon logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:58:57'),
(710, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Failed) — incorrect password for @juan_delacruz', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:00:48'),
(711, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'Super Admin signed out after 1 hour of inactivity and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:00:58'),
(712, 1, 'juan_delacruz', 'SuperAdmin', 'Login', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:00:58'),
(713, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:00:58'),
(714, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Assigned Eunice Lorenzo (@eunice_lorenzo) as admin of LSG', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:25:14'),
(715, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Removed Eunice Lorenzo (@eunice_lorenzo) as organization admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:25:39'),
(716, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Assigned Shania Bugahod (@shania_bugahod) as admin of LSG', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:25:56'),
(717, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Removed Shania Bugahod (@shania_bugahod) as organization admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:26:07'),
(718, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Failed password check while deleting organization #2', 'Failed', '', 'Unknown Device', 'Unknown', 'Unknown', '', '2026-11-29 02:34:16'),
(721, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Assigned Rodel James Maraon (@rodel_maraon) as admin of LSG', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:46:31'),
(722, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Removed Rodel James Maraon (@rodel_maraon) as organization admin', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 02:46:43'),
(723, 49, 'lyka_maraon', NULL, 'Login', 'Login attempt (Success) for @lyka_maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 03:04:43'),
(724, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Reset password for Nathaniel Palco', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 03:05:25'),
(725, 49, 'lyka_maraon', 'User', 'Logout', 'User @lyka_maraon logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 03:05:34'),
(726, 47, 'nathaniel_palco', NULL, 'Login', 'Login attempt (Success) for @nathaniel_palco', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 03:05:41'),
(731, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Assigned Augustin Aboc (@augustin_aboc) as admin of LSG', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 03:21:41'),
(732, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Registered organization Org2 lang sa CBA', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 03:30:38'),
(733, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Assigned Augustin Aboc (@augustin_aboc) as admin of Org2 lang sa CBA', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 03:30:38'),
(740, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Removed Augustin Aboc (@augustin_aboc) as admin of Org2 lang sa CBA', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 03:38:24'),
(742, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Registered organization LSG-CEIT', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 03:43:29'),
(743, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Assigned Kenneth Baldomar (@kenneth_baldomar) as admin of LSG-CEIT', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 03:43:29'),
(744, 47, 'nathaniel_palco', 'Admin', 'Logout', 'User @nathaniel_palco logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 03:47:09'),
(745, 49, 'lyka_maraon', NULL, 'Login', 'Login attempt (Success) for @lyka_maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 03:47:20'),
(774, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Assigned Lyka Maraon (@lyka_maraon) as admin of League of Information Technology Society', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 04:01:47'),
(775, 1, 'juan_delacruz', 'SuperAdmin', 'Organization', 'Assigned Lyka Maraon (@lyka_maraon) as admin of LSG', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-29 04:01:59'),
(776, 49, 'lyka_maraon', NULL, 'Login', 'Login attempt (Success) for @lyka_maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 04:02:10'),
(777, 49, 'lyka_maraon', 'Admin', 'Organization', 'Switched to organization admin of LSG', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 04:02:59'),
(778, 49, 'lyka_maraon', 'Admin', 'Organization', 'Switched to organization admin of League of Information Technology Society', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 04:03:22');
INSERT INTO `activity_logs` (`id`, `user_id`, `username`, `role`, `activity_type`, `description`, `activity_status`, `ip_address`, `device`, `browser`, `os`, `user_agent`, `activity_time`) VALUES
(779, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 05:11:14'),
(780, 42, 'shan_bugahod', NULL, 'Login', 'Login attempt (Success) for @shan_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 05:58:25'),
(781, 42, 'shan_bugahod', 'User', 'Logout', 'User @shan_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 06:02:04'),
(782, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 06:09:56'),
(783, 50, 'zylceelove_dalagon', 'User', 'Registration', 'Registered a new User account @zylceelove_dalagon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 06:32:27'),
(784, 1, 'juan_delacruz', 'SuperAdmin', 'Registration', 'Approved registration for Zylcee Love Dalagon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 06:33:22'),
(785, 50, 'zylceelove_dalagon', NULL, 'Login', 'Login attempt (Success) for @zylceelove_dalagon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 06:33:59'),
(786, 50, 'zylceelove_dalagon', 'User', 'Logout', 'User @zylceelove_dalagon logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 06:42:04'),
(787, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 07:16:33'),
(788, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 10:04:19'),
(789, 42, 'shan_bugahod', NULL, 'Login', 'Login attempt (Success) for @shan_bugahod', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:12:28'),
(790, 42, 'shan_bugahod', 'User', 'Logout', 'User @shan_bugahod logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:12:36'),
(791, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:12:55'),
(792, 1, 'juan_delacruz', 'SuperAdmin', 'Account', 'Reset password for Lyka Maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:15:37'),
(793, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:15:43'),
(794, 49, 'lyka_maraon', NULL, 'Login', 'Login attempt (Success) for @lyka_maraon', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:16:04'),
(795, 49, 'lyka_maraon', 'User', 'Security', 'Wrong password while switching role', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:17:37'),
(796, 49, 'lyka_maraon', 'User', 'Security', 'Wrong password while switching role', 'Failed', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:18:03'),
(797, 49, 'lyka_maraon', 'User', 'Logout', 'User @lyka_maraon logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:18:14'),
(798, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:53:03'),
(799, 1, 'juan_delacruz', 'SuperAdmin', 'Logout', 'User @juan_delacruz logged out', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:57:18'),
(800, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 14:09:47'),
(801, 1, 'juan_delacruz', NULL, 'Login', 'Login attempt (Success) for @juan_delacruz', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 15:11:58');

-- --------------------------------------------------------

--
-- Table structure for table `admin_privileges`
--

CREATE TABLE `admin_privileges` (
  `user_id` int(11) NOT NULL,
  `can_add_user` tinyint(1) NOT NULL DEFAULT 1,
  `can_approve_registration` tinyint(1) NOT NULL DEFAULT 0,
  `can_delete_logs` tinyint(1) NOT NULL DEFAULT 1,
  `can_edit_user` tinyint(1) NOT NULL DEFAULT 0,
  `can_delete_user` tinyint(1) NOT NULL DEFAULT 1,
  `can_block_user` tinyint(1) NOT NULL DEFAULT 0,
  `can_request_deletion` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_privileges`
--

INSERT INTO `admin_privileges` (`user_id`, `can_add_user`, `can_approve_registration`, `can_delete_logs`, `can_edit_user`, `can_delete_user`, `can_block_user`, `can_request_deletion`, `updated_at`) VALUES
(39, 1, 0, 1, 1, 1, 0, 1, '2026-09-13 07:00:19'),
(41, 1, 1, 1, 1, 1, 1, 1, '2026-09-20 11:33:47'),
(42, 1, 1, 1, 1, 1, 1, 1, '2026-09-20 12:03:02'),
(44, 1, 1, 1, 1, 1, 1, 1, '2026-10-08 11:57:46'),
(47, 1, 1, 1, 1, 1, 1, 1, '2026-10-12 06:11:29'),
(48, 1, 1, 1, 1, 1, 1, 1, '2026-11-29 03:43:29'),
(49, 1, 1, 1, 1, 1, 1, 1, '2026-11-29 04:01:47');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_admin_scopes_backup_20261129`
--

CREATE TABLE `attendance_admin_scopes_backup_20261129` (
  `user_id` int(11) NOT NULL,
  `organization_name` varchar(255) NOT NULL,
  `scope_type` enum('all','college','program') NOT NULL,
  `scope_value` varchar(80) NOT NULL DEFAULT '',
  `created_by` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_admin_scopes_backup_20261129`
--

INSERT INTO `attendance_admin_scopes_backup_20261129` (`user_id`, `organization_name`, `scope_type`, `scope_value`, `created_by`, `created_at`) VALUES
(44, 'League of Information Technology Society', 'program', 'BSIT', 1, '2026-10-08 11:57:46'),
(47, 'LSG', 'college', 'CEIT', 1, '2026-10-12 06:11:29');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_concerns`
--

CREATE TABLE `attendance_concerns` (
  `id` int(11) NOT NULL,
  `record_id` int(11) NOT NULL,
  `student_user_id` int(11) NOT NULL,
  `student_public_user_id` varchar(9) NOT NULL DEFAULT '',
  `student_name` varchar(150) NOT NULL DEFAULT '',
  `message` text NOT NULL,
  `status` enum('Pending','Reviewed','Updated','Replied','Resolved') NOT NULL DEFAULT 'Pending',
  `reply` text DEFAULT NULL,
  `replied_by` int(11) DEFAULT NULL,
  `replied_by_name` varchar(150) NOT NULL DEFAULT '',
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_concerns`
--

INSERT INTO `attendance_concerns` (`id`, `record_id`, `student_user_id`, `student_public_user_id`, `student_name`, `message`, `status`, `reply`, `replied_by`, `replied_by_name`, `replied_at`, `created_at`, `updated_at`) VALUES
(1, 3, 43, '2026-0003', 'Shania Bugahod', 'nothing', 'Resolved', '', 1, 'Juan Dela Cruz', NULL, '2026-09-21 03:11:36', '2026-09-21 03:12:56'),
(2, 3, 43, '2026-0003', 'Shania Bugahod', 'incorrect status in in', 'Pending', NULL, NULL, '', NULL, '2026-09-21 03:44:02', '2026-09-21 03:44:02');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_events`
--

CREATE TABLE `attendance_events` (
  `id` int(11) NOT NULL,
  `event_name` varchar(150) NOT NULL,
  `organization_name` varchar(255) NOT NULL,
  `event_date` date NOT NULL,
  `session` enum('Morning','Afternoon','Evening') NOT NULL,
  `attendance_type` enum('IN','OUT') NOT NULL,
  `time_start` time NOT NULL,
  `time_late` time NOT NULL,
  `time_absent` time NOT NULL,
  `configured_by` int(11) NOT NULL,
  `configured_by_user_id` varchar(9) NOT NULL,
  `schedule_key` char(64) NOT NULL,
  `status` enum('Pending','Approved') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `parent_event_id` int(11) DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `requested_by_admin` tinyint(1) NOT NULL DEFAULT 0,
  `review_state` enum('Pending','Approved','Denied','Cancelled') NOT NULL DEFAULT 'Pending',
  `denial_reason` varchar(500) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_events`
--

INSERT INTO `attendance_events` (`id`, `event_name`, `organization_name`, `event_date`, `session`, `attendance_type`, `time_start`, `time_late`, `time_absent`, `configured_by`, `configured_by_user_id`, `schedule_key`, `status`, `created_at`, `updated_at`, `parent_event_id`, `is_enabled`, `requested_by_admin`, `review_state`, `denial_reason`, `reviewed_by`, `reviewed_at`) VALUES
(2, 'LCO Days', 'LCO', '2026-09-20', 'Evening', 'OUT', '23:15:00', '23:40:00', '23:59:00', 1, '2026-0001', '5e4915a5853ffe9ff749891887cf6e3041d438da0969cc015ff807416a41767b', 'Approved', '2026-09-20 13:04:13', '2026-09-20 15:16:22', 5, 1, 0, 'Pending', NULL, NULL, NULL),
(5, 'Kumbati', 'USG', '2026-09-21', 'Afternoon', 'OUT', '16:00:00', '16:30:00', '16:50:00', 1, '2026-0001', '9db458baf1fd4e0280a6909bd4d0611dcfb7546841d4c88df57995f86b1c6ff8', 'Approved', '2026-09-21 06:43:16', '2026-09-21 06:47:42', 1, 1, 0, 'Pending', NULL, NULL, NULL),
(6, 'Kumbati', 'USG', '2026-10-01', 'Morning', 'IN', '08:00:00', '08:15:00', '08:30:00', 1, '2026-0001', 'caeb145ead34bec5dd9944e31c39f291e41205e1de3dfcc9d33989758a91f0dd', 'Approved', '2026-10-01 09:10:45', '2026-10-01 09:10:45', 2, 1, 0, 'Pending', NULL, NULL, NULL),
(8, 'Kumbati', 'USG', '2026-10-06', 'Evening', 'OUT', '00:00:00', '00:30:00', '00:50:00', 1, '2026-0001', '8c6155992e1c021c18c8c736eb069a7c8f3aeb5539d3b58724737387dd1382f3', 'Approved', '2026-10-02 16:00:18', '2026-10-06 07:07:00', 4, 1, 0, 'Pending', NULL, NULL, NULL),
(9, 'Kumbati', 'USG', '2026-10-03', 'Morning', 'IN', '08:00:00', '08:15:00', '08:30:00', 1, '2026-0001', '3cbd05139df2309a41e520d72f4c9e4dcb636adeabbc5025e579437ad70e659e', 'Approved', '2026-10-06 07:06:18', '2026-10-06 07:06:18', 3, 1, 0, 'Pending', NULL, NULL, NULL),
(11, 'IT DAYS', 'League of Information Technology Society', '2026-10-08', 'Evening', 'IN', '23:00:00', '23:20:00', '23:58:00', 1, '2026-0001', 'd2ad3f1d5665eaabb0f68ba811546e59c0379d3478626fb066cea656e49d85b3', 'Approved', '2026-10-08 15:08:22', '2026-10-08 15:08:22', NULL, 1, 0, 'Pending', NULL, NULL, NULL),
(12, 'IT DAYS', 'League of Information Technology Society', '2026-10-09', 'Morning', 'OUT', '00:10:00', '00:30:00', '01:30:00', 1, '2026-0001', '329f9aa664394aac6f0230fccb69706174ef9b75b0ee40713a5fedfd8ec3faba', 'Approved', '2026-10-08 16:30:38', '2026-10-08 16:32:19', NULL, 1, 0, 'Pending', NULL, NULL, NULL),
(14, 'CEIT Days', 'LSG', '2026-10-12', 'Afternoon', 'IN', '14:19:00', '14:23:00', '14:25:00', 47, '2026-0011', '5e797211f0c37a64a537f5a190c8073cc216e396f37b88b7fac0e2a529793fff', 'Approved', '2026-10-12 06:22:04', '2026-10-12 06:22:16', NULL, 1, 0, 'Pending', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `attendance_event_history`
--

CREATE TABLE `attendance_event_history` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `action` enum('Created','Updated') NOT NULL,
  `actor_user_id` int(11) NOT NULL DEFAULT 0,
  `actor_public_user_id` varchar(9) NOT NULL DEFAULT '',
  `actor_username` varchar(100) NOT NULL DEFAULT '',
  `actor_role` varchar(30) NOT NULL DEFAULT '',
  `summary` varchar(255) NOT NULL DEFAULT '',
  `changes_json` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_event_history`
--

INSERT INTO `attendance_event_history` (`id`, `event_id`, `action`, `actor_user_id`, `actor_public_user_id`, `actor_username`, `actor_role`, `summary`, `changes_json`, `created_at`) VALUES
(1, 2, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: LCO Days', '[{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"IN\",\"to\":\"OUT\"}]', '2026-09-20 14:59:51'),
(2, 2, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: LCO Days', '[{\"field\":\"session\",\"label\":\"Session\",\"from\":\"Afternoon\",\"to\":\"Evening\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"OUT\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"1:00 PM\",\"to\":\"11:15 PM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"1:15 PM\",\"to\":\"11:40 PM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"1:30 PM\",\"to\":\"11:59 PM\"}]', '2026-09-20 15:14:34'),
(3, 2, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: LCO Days', '[{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"IN\",\"to\":\"OUT\"}]', '2026-09-20 15:16:22'),
(4, 5, 'Created', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Added attendance schedule: Kumbati', '[{\"field\":\"event_name\",\"label\":\"Event\",\"from\":\"\",\"to\":\"Kumbati\"},{\"field\":\"organization_name\",\"label\":\"Organization\",\"from\":\"\",\"to\":\"USG\"},{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"\",\"to\":\"Sep 21, 2026\"},{\"field\":\"session\",\"label\":\"Session\",\"from\":\"\",\"to\":\"Afternoon\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"\",\"to\":\"2:00 PM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"\",\"to\":\"2:30 PM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"\",\"to\":\"3:30 PM\"},{\"field\":\"status\",\"label\":\"Status\",\"from\":\"\",\"to\":\"Approved\"}]', '2026-09-21 06:43:16'),
(5, 5, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: Kumbati', '[{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"IN\",\"to\":\"OUT\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"2:00 PM\",\"to\":\"4:00 PM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"2:30 PM\",\"to\":\"4:30 PM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"3:30 PM\",\"to\":\"4:50 PM\"}]', '2026-09-21 06:47:42'),
(6, 6, 'Created', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Added attendance schedule: Kumbati', '[{\"field\":\"event_name\",\"label\":\"Event\",\"from\":\"\",\"to\":\"Kumbati\"},{\"field\":\"organization_name\",\"label\":\"Organization\",\"from\":\"\",\"to\":\"USG\"},{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"\",\"to\":\"Oct 1, 2026\"},{\"field\":\"session\",\"label\":\"Session\",\"from\":\"\",\"to\":\"Morning\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"\",\"to\":\"8:00 AM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"\",\"to\":\"8:15 AM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"\",\"to\":\"8:30 AM\"},{\"field\":\"status\",\"label\":\"Status\",\"from\":\"\",\"to\":\"Approved\"}]', '2026-10-01 09:10:45'),
(7, 8, 'Created', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Added attendance schedule: Kumbati', '[{\"field\":\"event_name\",\"label\":\"Event\",\"from\":\"\",\"to\":\"Kumbati\"},{\"field\":\"organization_name\",\"label\":\"Organization\",\"from\":\"\",\"to\":\"USG\"},{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"\",\"to\":\"Oct 2, 2026\"},{\"field\":\"session\",\"label\":\"Session\",\"from\":\"\",\"to\":\"Evening\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"\",\"to\":\"12:00 AM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"\",\"to\":\"12:30 AM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"\",\"to\":\"12:50 AM\"},{\"field\":\"status\",\"label\":\"Status\",\"from\":\"\",\"to\":\"Approved\"}]', '2026-10-02 16:00:18'),
(8, 8, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: Kumbati', '[{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"Oct 2, 2026\",\"to\":\"Oct 3, 2026\"}]', '2026-10-02 16:01:05'),
(9, 8, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: Kumbati', '[{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"IN\",\"to\":\"OUT\"}]', '2026-10-02 16:23:54'),
(10, 9, 'Created', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Added attendance schedule: Kumbati', '[{\"field\":\"event_name\",\"label\":\"Event\",\"from\":\"\",\"to\":\"Kumbati\"},{\"field\":\"organization_name\",\"label\":\"Organization\",\"from\":\"\",\"to\":\"USG\"},{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"\",\"to\":\"Oct 3, 2026\"},{\"field\":\"session\",\"label\":\"Session\",\"from\":\"\",\"to\":\"Morning\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"\",\"to\":\"8:00 AM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"\",\"to\":\"8:15 AM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"\",\"to\":\"8:30 AM\"},{\"field\":\"status\",\"label\":\"Status\",\"from\":\"\",\"to\":\"Approved\"}]', '2026-10-06 07:06:18'),
(11, 8, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: Kumbati', '[{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"Oct 3, 2026\",\"to\":\"Oct 6, 2026\"}]', '2026-10-06 07:07:00'),
(13, 11, 'Created', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Added attendance schedule: IT DAYS', '[{\"field\":\"event_name\",\"label\":\"Event\",\"from\":\"\",\"to\":\"IT DAYS\"},{\"field\":\"organization_name\",\"label\":\"Organization\",\"from\":\"\",\"to\":\"League of Information Technology Society\"},{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"\",\"to\":\"Oct 8, 2026\"},{\"field\":\"session\",\"label\":\"Session\",\"from\":\"\",\"to\":\"Evening\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"\",\"to\":\"11:00 PM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"\",\"to\":\"11:20 PM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"\",\"to\":\"11:58 PM\"},{\"field\":\"status\",\"label\":\"Status\",\"from\":\"\",\"to\":\"Approved\"}]', '2026-10-08 15:08:22'),
(14, 12, 'Created', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Added attendance schedule: IT DAYS', '[{\"field\":\"event_name\",\"label\":\"Event\",\"from\":\"\",\"to\":\"IT DAYS\"},{\"field\":\"organization_name\",\"label\":\"Organization\",\"from\":\"\",\"to\":\"League of Information Technology Society\"},{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"\",\"to\":\"Oct 9, 2026\"},{\"field\":\"session\",\"label\":\"Session\",\"from\":\"\",\"to\":\"Morning\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"\",\"to\":\"8:00 AM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"\",\"to\":\"8:15 AM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"\",\"to\":\"8:30 AM\"},{\"field\":\"status\",\"label\":\"Status\",\"from\":\"\",\"to\":\"Approved\"}]', '2026-10-08 16:30:38'),
(15, 12, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: IT DAYS', '[{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"8:00 AM\",\"to\":\"12:10 AM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"8:15 AM\",\"to\":\"12:30 AM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"8:30 AM\",\"to\":\"1:30 AM\"}]', '2026-10-08 16:31:35'),
(16, 12, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: IT DAYS', '[{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"IN\",\"to\":\"OUT\"}]', '2026-10-08 16:32:19'),
(17, 13, 'Created', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Added attendance schedule: IT DAYS', '[{\"field\":\"event_name\",\"label\":\"Event\",\"from\":\"\",\"to\":\"IT DAYS\"},{\"field\":\"organization_name\",\"label\":\"Organization\",\"from\":\"\",\"to\":\"League of Information Technology Society\"},{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"\",\"to\":\"Oct 12, 2026\"},{\"field\":\"session\",\"label\":\"Session\",\"from\":\"\",\"to\":\"Morning\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"\",\"to\":\"10:31 AM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"\",\"to\":\"10:33 AM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"\",\"to\":\"10:35 AM\"},{\"field\":\"status\",\"label\":\"Status\",\"from\":\"\",\"to\":\"Approved\"}]', '2026-10-12 02:30:57'),
(18, 13, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: IT DAYS', '[{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"IN\",\"to\":\"OUT\"}]', '2026-10-12 02:31:48'),
(19, 13, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: IT DAYS', '[{\"field\":\"session\",\"label\":\"Session\",\"from\":\"Morning\",\"to\":\"Afternoon\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"OUT\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"10:31 AM\",\"to\":\"1:20 PM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"10:33 AM\",\"to\":\"1:40 PM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"10:35 AM\",\"to\":\"1:50 PM\"}]', '2026-10-12 05:25:11'),
(20, 14, 'Created', 47, '2026-0011', 'nathaniel_palco', 'Admin', 'Added attendance schedule: CEIT Days', '[{\"field\":\"event_name\",\"label\":\"Event\",\"from\":\"\",\"to\":\"CEIT Days\"},{\"field\":\"organization_name\",\"label\":\"Organization\",\"from\":\"\",\"to\":\"LSG\"},{\"field\":\"event_date\",\"label\":\"Date\",\"from\":\"\",\"to\":\"Oct 12, 2026\"},{\"field\":\"session\",\"label\":\"Session\",\"from\":\"\",\"to\":\"Afternoon\"},{\"field\":\"attendance_type\",\"label\":\"Type\",\"from\":\"\",\"to\":\"IN\"},{\"field\":\"time_start\",\"label\":\"Time Start\",\"from\":\"\",\"to\":\"2:19 PM\"},{\"field\":\"time_late\",\"label\":\"Late\",\"from\":\"\",\"to\":\"2:23 PM\"},{\"field\":\"time_absent\",\"label\":\"Absent\",\"from\":\"\",\"to\":\"2:25 PM\"},{\"field\":\"status\",\"label\":\"Status\",\"from\":\"\",\"to\":\"Pending\"}]', '2026-10-12 06:22:04'),
(21, 14, 'Updated', 1, '2026-0001', 'juan_delacruz', 'SuperAdmin', 'Updated attendance schedule: CEIT Days', '[{\"field\":\"status\",\"label\":\"Status\",\"from\":\"Pending\",\"to\":\"Approved\"}]', '2026-10-12 06:22:16');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_organizations`
--

CREATE TABLE `attendance_organizations` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `scope_type` enum('all','college','program','members') NOT NULL DEFAULT 'all',
  `scope_value` varchar(80) NOT NULL DEFAULT '',
  `created_by` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_organizations`
--

INSERT INTO `attendance_organizations` (`id`, `name`, `scope_type`, `scope_value`, `created_by`, `created_at`) VALUES
(1, 'League of Information Technology Society', 'program', 'BSIT', 1, '2026-10-08 11:57:46'),
(2, 'LSG', 'college', 'CEIT', 1, '2026-10-12 06:11:29'),
(9, 'Org2 lang sa CBA', 'college', 'CBA', 1, '2026-11-29 03:30:38'),
(16, 'LSG-CEIT', 'college', 'CEIT', 1, '2026-11-29 03:43:29');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_organization_admins`
--

CREATE TABLE `attendance_organization_admins` (
  `user_id` int(11) NOT NULL,
  `organization_id` int(11) NOT NULL,
  `previous_role` varchar(30) NOT NULL DEFAULT 'User',
  `assigned_by` int(11) NOT NULL DEFAULT 0,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_organization_admins`
--

INSERT INTO `attendance_organization_admins` (`user_id`, `organization_id`, `previous_role`, `assigned_by`, `assigned_at`) VALUES
(44, 1, 'User', 1, '2026-10-08 11:57:46'),
(44, 2, 'User', 1, '2026-11-29 03:21:41'),
(47, 2, 'User', 1, '2026-10-12 06:11:29'),
(48, 16, 'User', 1, '2026-11-29 03:43:29'),
(49, 1, 'User', 1, '2026-11-29 04:01:47'),
(49, 2, 'User', 1, '2026-11-29 04:01:59');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_organization_members`
--

CREATE TABLE `attendance_organization_members` (
  `organization_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `added_by` int(11) NOT NULL DEFAULT 0,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance_records`
--

CREATE TABLE `attendance_records` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `public_user_id` varchar(9) NOT NULL,
  `rfid_uid` varchar(32) NOT NULL DEFAULT '',
  `event_name` varchar(150) NOT NULL,
  `organization_name` varchar(255) NOT NULL,
  `event_date` date NOT NULL,
  `session` enum('Morning','Afternoon','Evening') NOT NULL,
  `sign_in_event_id` int(11) DEFAULT NULL,
  `sign_in_at` datetime DEFAULT NULL,
  `sign_in_status` enum('On Time','Late','Absent','Not Register') DEFAULT NULL,
  `sign_out_event_id` int(11) DEFAULT NULL,
  `sign_out_at` datetime DEFAULT NULL,
  `sign_out_status` enum('On Time','Late','Absent','Not Register') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `parent_event_id` int(11) DEFAULT NULL,
  `is_guest` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_records`
--

INSERT INTO `attendance_records` (`id`, `user_id`, `public_user_id`, `rfid_uid`, `event_name`, `organization_name`, `event_date`, `session`, `sign_in_event_id`, `sign_in_at`, `sign_in_status`, `sign_out_event_id`, `sign_out_at`, `sign_out_status`, `created_at`, `updated_at`, `parent_event_id`, `is_guest`) VALUES
(3, 43, '2026-0003', 'CH89R7HF', 'LCO Days', 'LCO', '2026-09-20', 'Evening', 2, '2026-09-20 23:15:00', 'On Time', 2, '2026-09-20 23:17:00', 'On Time', '2026-09-20 15:15:02', '2026-09-21 03:12:37', 5, 0),
(4, 43, '2026-0003', 'CH89R7HF', 'Kumbati', 'USG', '2026-09-21', 'Afternoon', 5, '2026-09-21 14:43:55', 'Late', 5, '2026-09-21 14:47:54', 'On Time', '2026-09-21 06:43:55', '2026-09-21 06:47:54', 1, 0),
(5, 43, '2026-0003', 'CH89R7HF', 'Kumbati', 'USG', '2026-10-01', 'Morning', 6, '2026-10-01 17:11:06', 'Absent', NULL, NULL, NULL, '2026-10-01 09:11:06', '2026-10-01 09:11:06', 2, 0),
(8, 0, '', '4300C46DDF', 'Kumbati', 'USG', '2026-10-03', 'Evening', 8, '2026-10-03 00:01:09', 'Not Register', NULL, NULL, NULL, '2026-10-02 16:01:09', '2026-10-02 16:01:09', 3, 0),
(9, 3, '2026-0002', '4300C46DDF', 'Kumbati', 'USG', '2026-10-03', 'Evening', 8, '2026-10-03 00:19:40', 'On Time', 8, '2026-10-03 00:23:59', 'On Time', '2026-10-02 16:19:40', '2026-10-02 16:23:59', 3, 0),
(10, 0, '', '0000000000', 'Kumbati', 'USG', '2026-10-03', 'Evening', NULL, NULL, NULL, 8, '2026-10-03 00:42:22', 'Not Register', '2026-10-02 16:42:22', '2026-10-02 16:42:22', 3, 0),
(11, 0, '', '1F0045F08B', 'Kumbati', 'USG', '2026-10-03', 'Evening', NULL, NULL, NULL, 8, '2026-10-03 00:56:36', 'Not Register', '2026-10-02 16:56:36', '2026-10-02 16:56:36', 3, 0),
(12, 43, '2026-0003', 'CH89R7HF', 'Kumbati', 'USG', '2026-10-06', 'Evening', NULL, NULL, NULL, 8, '2026-10-06 15:07:22', 'Absent', '2026-10-06 07:07:22', '2026-10-06 07:07:22', 4, 0),
(13, 3, '2026-0002', '4300C46DDF', 'IT DAYS', 'League of Information Technology Society', '2026-10-08', 'Evening', 11, '2026-10-08 23:08:49', 'On Time', NULL, NULL, NULL, '2026-10-08 15:08:49', '2026-10-08 15:08:49', NULL, 0),
(14, 3, '2026-0002', '4300C46DDF', 'IT DAYS', 'League of Information Technology Society', '2026-10-09', 'Morning', 12, '2026-10-09 00:31:47', 'Late', 12, '2026-10-09 00:32:30', 'Late', '2026-10-08 16:31:47', '2026-10-08 16:32:30', NULL, 0),
(15, 3, '2026-0002', '4300C46DDF', 'IT DAYS', 'League of Information Technology Society', '2026-10-12', 'Morning', 13, '2026-10-12 10:31:06', 'On Time', 13, '2026-10-12 10:31:56', 'On Time', '2026-10-12 02:31:06', '2026-10-12 02:31:56', NULL, 0),
(17, 0, '', '1F0045CEAF', 'IT DAYS', 'League of Information Technology Society', '2026-10-12', 'Afternoon', 13, '2026-10-12 13:26:48', 'Not Register', NULL, NULL, NULL, '2026-10-12 05:26:48', '2026-10-12 05:26:48', NULL, 0),
(18, 0, '', '1F0046CEF8', 'IT DAYS', 'League of Information Technology Society', '2026-10-12', 'Afternoon', 13, '2026-10-12 13:36:36', 'Not Register', NULL, NULL, NULL, '2026-10-12 05:36:36', '2026-10-12 05:36:36', NULL, 0),
(20, 45, '2026-0009', '1F0046D006', 'IT DAYS', 'League of Information Technology Society', '2026-10-12', 'Afternoon', 13, '2026-10-12 14:03:04', 'Absent', NULL, NULL, NULL, '2026-10-12 06:03:04', '2026-10-12 06:03:04', NULL, 0),
(21, 45, '2026-0009', '1F0046D006', 'CEIT Days', 'LSG', '2026-10-12', 'Afternoon', 14, '2026-10-12 14:22:32', 'On Time', NULL, NULL, NULL, '2026-10-12 06:22:32', '2026-10-12 06:22:32', NULL, 0),
(22, 46, '2026-0010', '1F0046CEF8', 'CEIT Days', 'LSG', '2026-10-12', 'Afternoon', 14, '2026-10-12 14:23:01', 'Late', NULL, NULL, NULL, '2026-10-12 06:23:01', '2026-10-12 06:23:01', NULL, 0),
(23, 0, '', '1F0045CEAF', 'CEIT Days', 'LSG', '2026-10-12', 'Afternoon', 14, '2026-10-12 14:26:09', 'Not Register', NULL, NULL, NULL, '2026-10-12 06:26:09', '2026-10-12 06:26:09', NULL, 0),
(24, 0, '', '1F002851CA', 'CEIT Days', 'LSG', '2026-10-12', 'Afternoon', 14, '2026-10-12 14:26:37', 'Not Register', NULL, NULL, NULL, '2026-10-12 06:26:37', '2026-10-12 06:26:37', NULL, 0),
(25, 48, '2026-0012', '1F002851CA', 'CEIT Days', 'LSG', '2026-10-12', 'Afternoon', 14, '2026-10-12 14:31:42', 'Absent', NULL, NULL, NULL, '2026-10-12 06:31:42', '2026-10-12 06:31:42', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `colleges`
--

CREATE TABLE `colleges` (
  `id` int(11) NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `colleges`
--

INSERT INTO `colleges` (`id`, `code`, `name`, `status`) VALUES
(1, 'CEIT', 'CEIT', 'Active'),
(2, 'CITTE', 'CITTE', 'Active'),
(3, 'CTHM', 'CTHM', 'Active'),
(4, 'CBA', 'CBA', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `delete_requests`
--

CREATE TABLE `delete_requests` (
  `id` int(11) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `requested_by_username` varchar(100) NOT NULL,
  `target_type` varchar(50) NOT NULL,
  `target_id` int(11) NOT NULL,
  `target_label` varchar(255) NOT NULL,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `status` enum('Pending','Approved','Rejected','Reverted') NOT NULL DEFAULT 'Pending',
  `decided_by` int(11) DEFAULT NULL,
  `decided_by_username` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `decided_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delete_requests`
--

INSERT INTO `delete_requests` (`id`, `requested_by`, `requested_by_username`, `target_type`, `target_id`, `target_label`, `reason`, `status`, `decided_by`, `decided_by_username`, `created_at`, `decided_at`) VALUES
(1, 3, 'jeth_taguran', 'registration', 2, 'Shania Bugahod', 'Data clean up', 'Approved', 1, 'juan_delacruz', '2026-09-05 21:20:54', '2026-09-05 21:22:27'),
(2, 3, 'jeth_taguran', 'login_log', 30, '@jeth_taguran', 'Data Cleanup', 'Rejected', 1, 'juan_delacruz', '2026-09-05 23:53:15', '2026-09-06 07:41:31'),
(3, 3, 'jeth_taguran', 'login_log', 59, '@juan_delacruz', 'data clean up', 'Pending', NULL, NULL, '2026-09-06 07:46:29', NULL),
(4, 44, 'augustin_aboc', 'attendance_event', 10, 'IT Days · 2026-10-08 · Morning', 'none', 'Approved', 1, 'juan_delacruz', '2026-10-08 12:20:16', '2026-10-08 12:20:50');

-- --------------------------------------------------------

--
-- Table structure for table `delete_request_backups`
--

CREATE TABLE `delete_request_backups` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `target_type` varchar(50) NOT NULL,
  `target_id` int(11) NOT NULL,
  `backup_data` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `restored_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delete_request_backups`
--

INSERT INTO `delete_request_backups` (`id`, `request_id`, `target_type`, `target_id`, `backup_data`, `created_at`, `restored_at`) VALUES
(1, 2, 'login_log', 30, '{\"login_logs\":[{\"id\":30,\"user_id\":3,\"username\":\"jeth_taguran\",\"login_status\":\"Success\",\"login_time\":\"2026-09-06 00:52:41\",\"ip_address\":\"127.0.0.1\",\"device\":\"Desktop (Windows)\",\"browser\":\"Chrome\",\"os\":\"Windows 10\\/11\",\"user_agent\":\"Mozilla\\/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit\\/537.36 (KHTML, like Gecko) Chrome\\/152.0.0.0 Safari\\/537.36\"}]}', '2026-09-05 23:54:01', '2026-09-05 23:54:15'),
(2, 3, 'login_log', 59, '{\"login_logs\":[{\"id\":59,\"user_id\":1,\"username\":\"juan_delacruz\",\"login_status\":\"Success\",\"login_time\":\"2026-09-06 06:27:17\",\"ip_address\":\"127.0.0.1\",\"device\":\"Desktop (Windows)\",\"browser\":\"Chrome\",\"os\":\"Windows 10\\/11\",\"user_agent\":\"Mozilla\\/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit\\/537.36 (KHTML, like Gecko) Chrome\\/152.0.0.0 Safari\\/537.36\"}]}', '2026-09-06 07:47:03', '2026-09-06 07:49:18');

-- --------------------------------------------------------

--
-- Table structure for table `delete_request_proofs`
--

CREATE TABLE `delete_request_proofs` (
  `request_id` int(11) NOT NULL,
  `file_name` varchar(64) NOT NULL,
  `mime_type` varchar(50) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `organization_id` int(11) DEFAULT NULL,
  `academic_year_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `venue` varchar(150) NOT NULL DEFAULT '',
  `category` varchar(80) NOT NULL DEFAULT '',
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `approval_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `status` enum('Draft','Published','Cancelled','Archived') DEFAULT 'Draft',
  `registration_required` tinyint(4) NOT NULL DEFAULT 0,
  `registration_deadline` datetime DEFAULT NULL,
  `allow_guests` tinyint(4) NOT NULL DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `roster_finalized_at` datetime DEFAULT NULL,
  `legacy_organization_name` varchar(255) DEFAULT NULL,
  `legacy_key` char(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `organization_id`, `academic_year_id`, `created_by`, `title`, `description`, `venue`, `category`, `event_date`, `start_time`, `end_time`, `approval_status`, `status`, `registration_required`, `registration_deadline`, `allow_guests`, `approved_by`, `approved_at`, `roster_finalized_at`, `legacy_organization_name`, `legacy_key`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 1, 'Kumbati', NULL, '', '', '2026-09-21', '16:00:00', '16:50:00', 'Pending', 'Draft', 0, NULL, 0, NULL, NULL, NULL, 'USG', 'a972d37ecbef379fdec3d351e79e79523011d6c85b0a1983b980f4e87d3eef3d', '2026-09-21 06:43:16', '2026-10-08 10:46:47'),
(2, 1, NULL, 1, 'Kumbati', NULL, '', '', '2026-10-01', '08:00:00', '08:30:00', 'Pending', 'Draft', 0, NULL, 0, NULL, NULL, NULL, 'USG', 'b5bc9371c1be97f933d17261f7a8f38b2a168984279ed8f4c409cd0371dc6c58', '2026-10-01 09:10:45', '2026-10-08 10:46:47'),
(3, 1, NULL, 1, 'Kumbati', NULL, '', '', '2026-10-03', '08:00:00', '08:30:00', 'Pending', 'Draft', 0, NULL, 0, NULL, NULL, NULL, 'USG', '61781fc85e192158937606eb5274944d20256371f40b3a4afcc8e0e5ee931695', '2026-10-06 07:06:18', '2026-10-08 10:46:47'),
(4, 1, NULL, 1, 'Kumbati', NULL, '', '', '2026-10-06', '00:00:00', '00:50:00', 'Pending', 'Draft', 0, NULL, 0, NULL, NULL, NULL, 'USG', '3ad7e20225f632842d8316a39585e2aa0db82b5122820090fb1548bb93ecf453', '2026-10-02 16:00:18', '2026-10-08 10:46:47'),
(5, 2, NULL, 1, 'LCO Days', NULL, '', '', '2026-09-20', '23:15:00', '23:59:00', 'Pending', 'Draft', 0, NULL, 0, NULL, NULL, NULL, 'LCO', '7838445c56e95ed6364b9133c40461f5fc1aaa2a5fa6832f780cea1f2e2f1edb', '2026-09-20 13:04:13', '2026-10-08 10:46:47');

-- --------------------------------------------------------

--
-- Table structure for table `event_eligible_students`
--

CREATE TABLE `event_eligible_students` (
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event_expected_students`
--

CREATE TABLE `event_expected_students` (
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event_registrations`
--

CREATE TABLE `event_registrations` (
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('Confirmed','Cancelled') DEFAULT 'Confirmed',
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event_target_audiences`
--

CREATE TABLE `event_target_audiences` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `group_number` int(11) NOT NULL DEFAULT 1,
  `audience_type` enum('all','college','program','year','section','membership','scholarship','nstp','student') NOT NULL,
  `reference_value` varchar(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `login_status` enum('Success','Failed','Blocked','Locked','Rejected') NOT NULL DEFAULT 'Success',
  `login_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `device` varchar(100) DEFAULT NULL,
  `browser` varchar(100) DEFAULT NULL,
  `os` varchar(100) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_logs`
--

INSERT INTO `login_logs` (`id`, `user_id`, `username`, `login_status`, `login_time`, `ip_address`, `device`, `browser`, `os`, `user_agent`) VALUES
(1, 1, 'juan_delacruz', 'Blocked', '2026-09-05 20:42:57', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(2, 1, 'juan_delacruz', 'Blocked', '2026-09-05 20:43:25', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(3, 1, 'juan_delacruz', 'Failed', '2026-09-05 20:45:16', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(4, 1, 'juan_delacruz', 'Success', '2026-09-05 20:46:02', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(5, 3, 'jeth_taguran', 'Blocked', '2026-09-05 21:14:17', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(6, 1, 'juan_delacruz', 'Failed', '2026-09-05 21:14:38', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(7, 1, 'juan_delacruz', 'Success', '2026-09-05 21:14:55', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(8, 3, 'jeth_taguran', 'Success', '2026-09-05 21:16:49', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(9, 1, 'juan_delacruz', 'Failed', '2026-09-05 21:21:22', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(10, 1, 'juan_delacruz', 'Failed', '2026-09-05 21:21:39', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(11, 1, 'juan_delacruz', 'Success', '2026-09-05 21:21:52', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(12, 3, 'jeth_taguran', 'Success', '2026-09-05 21:22:47', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(13, 1, 'juan_delacruz', 'Failed', '2026-09-05 21:28:38', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(14, 1, 'juan_delacruz', 'Success', '2026-09-05 21:28:48', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(15, 3, 'jeth_taguran', 'Failed', '2026-09-05 21:29:49', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(16, 3, 'jeth_taguran', 'Success', '2026-09-05 21:30:00', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(17, 1, 'juan_delacruz', 'Success', '2026-09-05 21:55:41', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(18, 3, 'jeth_taguran', 'Success', '2026-09-05 22:03:35', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(21, 1, 'juan_delacruz', 'Success', '2026-09-05 22:55:19', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(26, 1, 'juan_delacruz', 'Success', '2026-09-05 23:18:27', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(30, 3, 'jeth_taguran', 'Success', '2026-09-05 23:52:41', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(31, 1, 'juan_delacruz', 'Success', '2026-09-05 23:53:43', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(32, 1, 'juan_delacruz', 'Failed', '2026-09-06 00:02:35', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(33, 1, 'juan_delacruz', 'Success', '2026-09-06 00:02:47', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(34, 3, 'jeth_taguran', 'Success', '2026-09-06 01:20:25', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(35, 1, 'juan_delacruz', 'Success', '2026-09-06 01:21:38', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(36, 1, 'juan_delacruz', 'Failed', '2026-09-06 01:42:22', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(37, 1, 'juan_delacruz', 'Failed', '2026-09-06 01:42:25', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(38, 1, 'juan_delacruz', 'Locked', '2026-09-06 02:33:37', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(39, 1, 'juan_delacruz', 'Failed', '2026-09-06 02:33:58', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(40, 1, 'juan_delacruz', 'Failed', '2026-09-06 02:34:02', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(41, 1, 'juan_delacruz', 'Locked', '2026-09-06 02:34:52', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(42, 1, 'juan_delacruz', 'Failed', '2026-09-06 02:35:28', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(43, 1, 'juan_delacruz', 'Failed', '2026-09-06 02:35:32', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(44, 1, 'juan_delacruz', 'Locked', '2026-09-06 02:41:33', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(45, 1, 'juan_delacruz', 'Failed', '2026-09-06 02:42:41', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(46, 1, 'juan_delacruz', 'Failed', '2026-09-06 02:42:45', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(47, 1, 'juan_delacruz', 'Success', '2026-09-06 02:56:18', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(48, 1, 'juan_delacruz', 'Failed', '2026-09-06 03:06:55', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(49, 1, 'juan_delacruz', 'Failed', '2026-09-06 03:06:58', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(50, 1, 'juan_delacruz', 'Success', '2026-09-06 03:25:48', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(51, 1, 'juan_delacruz', 'Failed', '2026-09-06 03:56:06', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(52, 1, 'juan_delacruz', 'Success', '2026-09-06 03:56:19', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(53, 3, 'jeth_taguran', 'Success', '2026-09-06 05:12:59', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(54, 1, 'juan_delacruz', 'Success', '2026-09-06 05:18:17', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(55, 1, 'juan_delacruz', 'Success', '2026-09-06 05:21:54', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(56, 3, 'jeth_taguran', 'Success', '2026-09-06 05:22:15', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(57, 1, 'juan_delacruz', 'Failed', '2026-09-06 05:26:36', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(58, 1, 'juan_delacruz', 'Success', '2026-09-06 05:26:47', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(59, 1, 'juan_delacruz', 'Success', '2026-09-06 05:27:17', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(60, 1, 'juan_delacruz', 'Failed', '2026-09-06 05:38:52', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(61, 1, 'juan_delacruz', 'Success', '2026-09-06 05:39:02', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(62, 1, 'juan_delacruz', 'Success', '2026-09-06 08:04:03', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(63, 1, 'juan_delacruz', 'Success', '2026-09-06 09:16:31', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(65, 3, 'jeth_taguran', 'Success', '2026-09-06 09:26:00', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(67, 3, 'jeth_taguran', 'Success', '2026-09-06 09:56:56', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(70, 3, 'jeth_taguran', 'Success', '2026-09-06 10:04:43', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(71, 1, 'juan_delacruz', 'Failed', '2026-09-06 21:19:26', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(72, 1, 'juan_delacruz', 'Success', '2026-09-06 21:19:41', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(73, 3, 'jeth_taguran', 'Failed', '2026-09-06 21:36:00', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(74, 3, 'jeth_taguran', 'Success', '2026-09-06 21:36:20', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(75, 1, 'juan_delacruz', 'Success', '2026-09-06 22:55:36', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(77, 1, 'juan_delacruz', 'Failed', '2026-09-07 00:06:05', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(78, 1, 'juan_delacruz', 'Success', '2026-09-07 00:06:17', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(79, 1, 'juan_delacruz', 'Success', '2026-09-07 04:19:32', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(80, 3, 'jeth_taguran', 'Success', '2026-09-07 18:12:49', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(81, 1, 'juan_delacruz', 'Success', '2026-09-10 22:44:47', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(82, 1, 'juan_delacruz', 'Success', '2026-09-10 23:18:01', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(83, 1, 'juan_delacruz', 'Success', '2026-09-10 23:25:41', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(84, 1, 'juan_delacruz', 'Success', '2026-09-11 06:56:56', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(85, NULL, 'admin', 'Failed', '2026-09-11 07:04:29', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(86, NULL, 'cdsfdsf', 'Failed', '2026-09-11 07:04:35', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(87, NULL, 'hjhjh', 'Failed', '2026-09-11 08:07:41', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(88, NULL, 'superadmin', 'Failed', '2026-09-11 08:07:50', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(89, 1, 'juan_delacruz', 'Failed', '2026-09-11 08:07:57', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(90, 1, 'juan_delacruz', 'Failed', '2026-09-11 08:08:02', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(91, 1, 'juan_delacruz', 'Locked', '2026-09-11 08:08:07', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(92, 1, 'juan_delacruz', 'Failed', '2026-09-11 08:09:54', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(93, 1, 'juan_delacruz', 'Failed', '2026-09-11 08:09:58', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(94, 1, 'juan_delacruz', 'Locked', '2026-09-11 08:10:02', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(95, 1, 'juan_delacruz', 'Failed', '2026-09-11 08:12:33', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(96, 1, 'juan_delacruz', 'Failed', '2026-09-11 08:12:37', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(97, 1, 'juan_delacruz', 'Locked', '2026-09-11 08:13:27', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(98, 1, 'juan_delacruz', 'Failed', '2026-09-11 08:15:55', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(99, 1, 'juan_delacruz', 'Failed', '2026-09-11 08:15:59', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(100, 1, 'juan_delacruz', 'Locked', '2026-09-11 08:16:02', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36'),
(101, 1, 'juan_delacruz', 'Success', '2026-09-12 04:24:23', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(102, 1, 'juan_delacruz', 'Failed', '2026-09-12 04:51:35', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(103, 1, 'juan_delacruz', 'Success', '2026-09-12 04:51:45', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(104, 1, 'juan_delacruz', 'Success', '2026-09-12 05:43:41', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(106, 3, 'jeth_taguran', 'Success', '2026-09-12 06:00:43', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(110, 1, 'juan_delacruz', 'Success', '2026-09-12 16:32:28', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(111, 3, 'jeth_taguran', 'Success', '2026-09-12 16:32:52', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(120, NULL, 'jeth.taguran', 'Failed', '2026-09-12 19:23:42', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(121, 3, 'jeth_taguran', 'Success', '2026-09-12 19:23:56', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(123, 1, 'juan_delacruz', 'Success', '2026-09-12 19:42:49', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(129, 3, 'jeth_taguran', 'Failed', '2026-09-12 20:34:35', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(130, 3, 'jeth_taguran', 'Failed', '2026-09-12 20:34:38', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(136, 3, 'jeth_taguran', 'Locked', '2026-09-12 20:53:11', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(137, 3, 'jeth_taguran', 'Failed', '2026-09-12 20:53:32', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(138, 3, 'jeth_taguran', 'Failed', '2026-09-12 20:53:37', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(139, 3, 'jeth_taguran', 'Locked', '2026-09-12 21:15:00', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(140, 3, 'jeth_taguran', 'Success', '2026-09-12 21:15:44', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0'),
(141, 1, 'juan_delacruz', 'Failed', '2026-09-13 00:12:45', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(142, 1, 'juan_delacruz', 'Failed', '2026-09-13 00:12:48', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(143, 1, 'juan_delacruz', 'Success', '2026-09-13 00:51:27', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(144, 3, 'jeth_taguran', 'Success', '2026-09-13 00:59:12', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(145, 1, 'juan_delacruz', 'Failed', '2026-09-13 01:05:04', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(146, 1, 'juan_delacruz', 'Success', '2026-09-13 01:05:12', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(147, 1, 'juan_delacruz', 'Blocked', '2026-09-13 02:34:18', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(148, 3, 'jeth_taguran', 'Success', '2026-09-13 02:34:39', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(149, 1, 'juan_delacruz', 'Success', '2026-09-13 02:58:03', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(150, 1, 'juan_delacruz', 'Blocked', '2026-09-13 03:08:33', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(151, 3, 'jeth_taguran', 'Success', '2026-09-13 03:09:02', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(152, 1, 'juan_delacruz', 'Success', '2026-09-13 03:14:01', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(153, 3, 'jeth_taguran', 'Success', '2026-09-13 03:16:52', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(154, 1, 'juan_delacruz', 'Blocked', '2026-09-13 03:22:24', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(155, 1, 'juan_delacruz', 'Blocked', '2026-09-13 03:29:37', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(156, 1, 'juan_delacruz', 'Blocked', '2026-09-13 03:34:20', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(157, 37, 'jet_rivera', 'Failed', '2026-09-13 04:42:58', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(158, 36, 'shania_bugahod', 'Success', '2026-09-13 04:51:23', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(159, 36, 'shania_bugahod', 'Failed', '2026-09-13 04:58:22', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(160, 36, 'shania_bugahod', 'Failed', '2026-09-13 04:58:38', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(161, 36, 'shania_bugahod', 'Success', '2026-09-13 04:59:30', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(162, 36, 'shania_bugahod', 'Success', '2026-09-13 05:00:32', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(163, 36, 'shania_bugahod', 'Success', '2026-09-13 05:01:21', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(164, 36, 'shania_bugahod', 'Success', '2026-09-13 05:06:47', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(165, 36, 'shania_bugahod', 'Success', '2026-09-13 05:13:04', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(166, 36, 'shania_bugahod', 'Success', '2026-09-13 05:17:39', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(167, 36, 'shania_bugahod', 'Failed', '2026-09-13 05:18:08', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(168, 36, 'shania_bugahod', 'Success', '2026-09-13 05:18:16', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(169, 36, 'shania_bugahod', 'Success', '2026-09-13 05:18:42', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(170, 39, 'shaje_taguran', 'Success', '2026-09-13 05:43:33', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(171, 1, 'juan_delacruz', 'Blocked', '2026-09-13 21:08:47', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(172, 3, 'jeth_taguran', 'Success', '2026-09-13 21:09:52', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(173, NULL, 'juan_delecruz', 'Failed', '2026-09-20 08:07:10', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(174, 1, 'juan_delacruz', 'Blocked', '2026-09-20 08:08:13', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(175, 1, 'juan_delacruz', 'Failed', '2026-09-20 08:09:29', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(176, 1, 'juan_delacruz', 'Failed', '2026-09-20 08:12:27', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(177, 1, 'juan_delacruz', 'Failed', '2026-09-20 08:12:48', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(178, 1, 'juan_delacruz', 'Locked', '2026-09-20 08:13:39', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(179, 1, 'juan_delacruz', 'Failed', '2026-09-20 08:14:30', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(180, 1, 'juan_delacruz', 'Success', '2026-09-20 08:15:24', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(181, 1, 'juan_delacruz', 'Success', '2026-09-20 09:52:31', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(182, 1, 'juan_delacruz', 'Success', '2026-09-20 09:52:58', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(183, 1, 'juan_delacruz', 'Failed', '2026-09-20 10:04:01', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(184, 1, 'juan_delacruz', 'Failed', '2026-09-20 10:04:11', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(185, 1, 'juan_delacruz', 'Success', '2026-09-20 10:04:24', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(186, 1, 'juan_delacruz', 'Success', '2026-09-20 10:04:54', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(187, 1, 'juan_delacruz', 'Success', '2026-09-20 10:07:22', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(188, 1, 'juan_delacruz', 'Success', '2026-09-20 10:11:21', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(189, 3, 'jeth_taguran', 'Success', '2026-09-20 10:13:15', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(190, 1, 'juan_delacruz', 'Failed', '2026-09-20 10:14:04', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(191, 1, 'juan_delacruz', 'Failed', '2026-09-20 11:00:41', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(192, 3, 'jeth_taguran', 'Success', '2026-09-20 11:02:18', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(193, 40, 'shan_bugahod', 'Success', '2026-09-20 11:09:13', '127.0.0.1', 'Setup Link', 'Setup Link', 'Setup Link', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(194, 40, 'shan_bugahod', 'Success', '2026-09-20 11:17:51', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(195, 1, 'juan_delacruz', 'Success', '2026-09-20 11:19:51', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(196, 42, 'shan_bugahod', 'Failed', '2026-09-20 12:05:58', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(197, 42, 'shan_bugahod', 'Success', '2026-09-20 12:06:12', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(198, 1, 'juan_delacruz', 'Success', '2026-09-20 13:22:59', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(199, 1, 'juan_delacruz', 'Failed', '2026-09-20 13:26:44', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(200, 1, 'juan_delacruz', 'Failed', '2026-09-20 13:26:56', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(201, 1, 'juan_delacruz', 'Success', '2026-09-20 13:27:13', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(202, NULL, 'shania_bugahod@csucc.edu.ph', 'Failed', '2026-09-20 13:43:10', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(203, 43, 'shania_bugahod', 'Failed', '2026-09-20 13:43:30', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(204, 1, 'juan_delacruz', 'Success', '2026-09-20 13:43:56', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(205, 1, 'juan_delacruz', 'Success', '2026-09-20 14:05:21', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(206, 1, 'juan_delacruz', 'Success', '2026-09-21 02:40:00', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(207, 43, 'shania_bugahod', 'Success', '2026-09-21 02:42:03', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(208, 1, 'juan_delacruz', 'Success', '2026-09-21 06:27:34', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(209, 43, 'shania_bugahod', 'Success', '2026-09-21 06:39:40', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(210, 42, 'shan_bugahod', 'Success', '2026-09-21 06:40:51', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(211, 1, 'juan_delacruz', 'Success', '2026-09-21 06:41:35', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(212, 3, 'jeth_taguran', 'Failed', '2026-09-21 07:17:06', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(213, 1, 'juan_delacruz', 'Success', '2026-09-21 07:49:00', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(214, 1, 'juan_delacruz', 'Success', '2026-09-21 08:21:24', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(215, 1, 'juan_delacruz', 'Success', '2026-09-21 09:05:13', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36'),
(216, 1, 'juan_delacruz', 'Success', '2026-09-23 11:39:52', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0'),
(217, 1, 'juan_delacruz', 'Success', '2026-10-01 09:08:49', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(218, 1, 'juan_delacruz', 'Failed', '2026-10-02 09:47:24', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(219, 1, 'juan_delacruz', 'Success', '2026-10-02 09:47:35', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(220, 1, 'juan_delacruz', 'Failed', '2026-10-02 15:02:32', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(221, 1, 'juan_delacruz', 'Success', '2026-10-02 15:02:39', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(222, 3, 'jeth_taguran', 'Success', '2026-10-02 16:03:42', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(223, 1, 'juan_delacruz', 'Failed', '2026-10-02 16:04:50', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(224, 1, 'juan_delacruz', 'Failed', '2026-10-02 16:04:59', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(225, 1, 'juan_delacruz', 'Success', '2026-10-02 16:05:06', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(226, NULL, 'juan.delacruz', 'Failed', '2026-10-06 07:04:06', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(227, 1, 'juan_delacruz', 'Success', '2026-10-06 07:04:17', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(228, 1, 'juan_delacruz', 'Success', '2026-10-08 08:23:52', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(229, 42, 'shan_bugahod', 'Failed', '2026-10-08 10:08:02', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(230, 42, 'shan_bugahod', 'Success', '2026-10-08 10:08:17', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(231, 1, 'juan_delacruz', 'Success', '2026-10-08 10:24:31', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(232, 1, 'juan_delacruz', 'Success', '2026-10-08 10:37:26', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(233, NULL, 'orgtest_admin1_1791453354', 'Failed', '2026-10-08 10:42:03', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(234, 1, 'juan_delacruz', 'Success', '2026-10-08 10:43:17', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(235, 1, 'juan_delacruz', 'Success', '2026-10-08 10:54:09', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(236, 44, 'augustin_aboc', 'Success', '2026-10-08 12:05:27', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36'),
(237, 1, 'juan_delacruz', 'Success', '2026-10-08 12:16:35', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(238, 1, 'juan_delacruz', 'Success', '2026-10-08 15:02:33', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(239, 3, 'jeth_taguran', 'Success', '2026-10-08 16:09:46', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(240, 1, 'juan_delacruz', 'Success', '2026-10-08 16:12:13', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36'),
(241, 44, 'augustin_aboc', 'Failed', '2026-10-08 16:27:24', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(242, 44, 'augustin_aboc', 'Failed', '2026-10-08 16:27:46', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(243, 44, 'augustin_aboc', 'Success', '2026-10-08 16:28:30', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(244, 3, 'jeth_taguran', 'Success', '2026-10-08 16:43:07', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(245, 3, 'jeth_taguran', 'Success', '2026-10-09 06:14:19', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0');
INSERT INTO `login_logs` (`id`, `user_id`, `username`, `login_status`, `login_time`, `ip_address`, `device`, `browser`, `os`, `user_agent`) VALUES
(246, 44, 'augustin_aboc', 'Failed', '2026-10-09 06:14:58', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(247, 44, 'augustin_aboc', 'Success', '2026-10-09 06:15:11', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(248, 1, 'juan_delacruz', 'Failed', '2026-10-09 06:15:57', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36'),
(249, 1, 'juan_delacruz', 'Success', '2026-10-09 06:16:07', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36'),
(250, 3, 'jeth_taguran', 'Success', '2026-10-09 09:11:58', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(251, 1, 'juan_delacruz', 'Success', '2026-10-09 09:12:18', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0'),
(252, 3, 'jeth_taguran', 'Success', '2026-10-11 11:26:10', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0'),
(253, 3, 'jeth_taguran', 'Success', '2026-10-11 11:26:15', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0'),
(254, 1, 'juan_delacruz', 'Success', '2026-10-11 11:26:33', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0'),
(255, 1, 'juan_delacruz', 'Success', '2026-10-12 01:50:54', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0'),
(256, 1, 'juan_delacruz', 'Success', '2026-10-12 05:10:14', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0'),
(257, 1, 'juan_delacruz', 'Success', '2026-10-12 05:20:50', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36'),
(258, 45, 'rodel_maraon', 'Failed', '2026-10-12 05:22:53', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0'),
(259, 3, 'jeth_taguran', 'Success', '2026-10-12 05:59:03', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0'),
(260, 44, 'augustin_aboc', 'Success', '2026-10-12 06:00:15', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36'),
(261, 47, 'nathaniel_palco', 'Success', '2026-10-12 06:18:23', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36'),
(262, 1, 'juan_delacruz', 'Failed', '2026-10-12 07:23:40', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36'),
(263, 1, 'juan_delacruz', 'Success', '2026-10-12 07:23:49', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36'),
(264, 47, 'nathaniel_palco', 'Failed', '2026-10-12 07:39:58', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36'),
(265, 47, 'nathaniel_palco', 'Success', '2026-10-12 07:40:14', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36'),
(266, 1, 'juan_delacruz', 'Success', '2026-11-28 06:22:33', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(267, 49, 'lyka_maraon', 'Success', '2026-11-28 06:41:27', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(268, 49, 'lyka_maraon', 'Success', '2026-11-28 06:46:08', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(269, 49, 'lyka_maraon', 'Success', '2026-11-28 06:53:03', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(270, 1, 'juan_delacruz', 'Failed', '2026-11-29 02:00:48', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(271, 1, 'juan_delacruz', 'Success', '2026-11-29 02:00:58', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(272, 49, 'lyka_maraon', 'Success', '2026-11-29 03:04:43', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(273, 47, 'nathaniel_palco', 'Success', '2026-11-29 03:05:41', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(274, 49, 'lyka_maraon', 'Success', '2026-11-29 03:47:20', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(278, 49, 'lyka_maraon', 'Success', '2026-11-29 04:02:10', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(279, 1, 'juan_delacruz', 'Success', '2026-11-30 05:11:14', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(280, 42, 'shan_bugahod', 'Success', '2026-11-30 05:58:25', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(281, 1, 'juan_delacruz', 'Success', '2026-11-30 06:09:56', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(282, 50, 'zylceelove_dalagon', 'Success', '2026-11-30 06:33:59', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(283, 1, 'juan_delacruz', 'Success', '2026-11-30 07:16:33', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(284, 1, 'juan_delacruz', 'Success', '2026-11-30 10:04:19', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(285, 42, 'shan_bugahod', 'Success', '2026-12-14 13:12:28', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0'),
(286, 1, 'juan_delacruz', 'Success', '2026-12-14 13:12:55', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0'),
(287, 49, 'lyka_maraon', 'Success', '2026-12-14 13:16:04', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0'),
(288, 1, 'juan_delacruz', 'Success', '2026-12-14 13:53:03', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0'),
(289, 1, 'juan_delacruz', 'Success', '2026-12-14 14:09:47', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0'),
(290, 1, 'juan_delacruz', 'Success', '2026-12-14 15:11:58', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `recipient_user_id` int(11) NOT NULL,
  `actor_user_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` varchar(500) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `parent_event_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organizations`
--

CREATE TABLE `organizations` (
  `id` int(11) NOT NULL,
  `seed_key` varchar(100) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `acronym` varchar(40) NOT NULL DEFAULT '',
  `category_id` int(11) NOT NULL,
  `college_id` int(11) DEFAULT NULL,
  `parent_organization_id` int(11) DEFAULT NULL,
  `default_audience_type` varchar(40) NOT NULL DEFAULT 'membership',
  `default_audience_label` varchar(200) NOT NULL DEFAULT '',
  `accreditation_status` enum('Unverified','Verified','Accredited') DEFAULT 'Unverified',
  `status` enum('Active','Inactive','Archived') DEFAULT 'Inactive',
  `document_required` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organizations`
--

INSERT INTO `organizations` (`id`, `seed_key`, `name`, `acronym`, `category_id`, `college_id`, `parent_organization_id`, `default_audience_type`, `default_audience_label`, `accreditation_status`, `status`, `document_required`, `created_at`, `updated_at`) VALUES
(1, 'master-1', 'University Student Government', 'USG', 1, NULL, NULL, 'all', 'All Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(2, 'master-2', 'League of Campus Organizations', 'LCO', 1, NULL, NULL, 'membership', 'Organization Members / All Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(3, 'master-3', 'CEIT Local Student Government', 'CEIT-LSG', 1, 1, NULL, 'college', 'All CEIT Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(4, 'master-4', 'CITTE Local Student Government', 'CITTE-LSG', 1, 2, NULL, 'college', 'All CITTE Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(5, 'master-5', 'CTHM Local Student Government', 'CTHM-LSG', 1, 3, NULL, 'college', 'All CTHM Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(6, 'master-6', 'CBA Local Student Government', 'CBA-LSG', 1, 4, NULL, 'college', 'All CBA Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(7, 'master-7', 'Institute of Integrated Electrical Engineers of the Philippines – Council of Student Chapters', 'IIEE-CSC', 7, 1, NULL, 'program', 'BSEE Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(8, 'master-8', 'Institute of Computer Engineers of the Philippines – Student Edition', 'ICpEP.SE', 7, 1, NULL, 'program', 'BSCpE Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(9, 'master-9', 'League of Information on Technology Students', 'LITS', 7, 1, NULL, 'program', 'BSIT Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(10, 'master-10', 'Sucre Spot Club', '', 10, NULL, NULL, 'membership', 'Verified Organization Members', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(11, 'master-11', 'Society of Information Technology and Engineering Students', '', 10, 1, NULL, 'college', 'CEIT Students / Organization Members', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(12, 'master-12', 'Tourism and Hospitality Student Society', '', 10, 3, NULL, 'college', 'CTHM Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(13, 'master-13', 'Let\'s Dough It Club', '', 10, NULL, NULL, 'membership', 'Verified Organization Members', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(14, 'master-14', 'Tallista\'s Club', '', 10, NULL, NULL, 'membership', 'Verified Organization Members', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(15, 'master-15', 'Society of Tourism Management Students', '', 10, 3, NULL, 'program', 'BSTM Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(16, 'master-16', 'Drum and Glockenspiel Corps', '', 10, NULL, NULL, 'membership', 'Verified Organization Members', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(17, 'master-17', 'Home Economics Ready Action Club', '', 10, 2, NULL, 'college', 'CITTE Students / Organization Members', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(18, 'master-18', 'Pre-Service Teachers and Technocrats Society', '', 10, 2, NULL, 'college', 'CITTE Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(19, 'master-19', 'Ultimate Flair Bartenders Club', '', 10, NULL, NULL, 'membership', 'Verified Organization Members', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(20, 'master-20', 'Event Organizers Club', '', 10, NULL, NULL, 'membership', 'Verified Organization Members', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(21, 'master-21', 'University Music Club', '', 10, NULL, NULL, 'membership', 'Verified Organization Members', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(22, 'master-22', 'Inter-Varsity Christian Fellowship', 'IVCF', 22, NULL, NULL, 'membership', 'Voluntary Members / All Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(23, 'master-23', 'Christian Brotherhood International', 'CBI', 22, NULL, NULL, 'membership', 'Voluntary Members / All Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(24, 'master-24', 'DOST Scholars', 'DOST', 24, NULL, NULL, 'scholarship', 'Verified DOST Scholars', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(25, 'master-25', 'CHED Scholars', 'CHED', 24, NULL, NULL, 'scholarship', 'Verified CHED Scholars', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(26, 'master-26', 'Tertiary Education Subsidy Grantees', 'TES', 24, NULL, NULL, 'scholarship', 'Verified TES Grantees', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(27, 'master-27', 'Tulong Dunong Program Grantees', 'TDP', 24, NULL, NULL, 'scholarship', 'Verified TDP Grantees', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(28, 'master-28', 'Expanded Students\' Grants-in-Aid Program for Poverty Alleviation', 'ESGP-PA', 24, NULL, NULL, 'scholarship', 'Verified ESGP-PA Grantees', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(29, 'master-29', 'Academic Scholars', '', 24, NULL, NULL, 'scholarship', 'Verified Academic Scholars', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(30, 'master-30', 'Student Assistants', 'SA', 24, NULL, NULL, 'scholarship', 'Registered Student Assistants', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(31, 'master-31', 'National Service Training Program', 'NSTP', 31, NULL, NULL, 'nstp', 'All NSTP-Enrolled Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(32, 'master-32', 'Civic Welfare Training Service', 'CWTS', 31, NULL, NULL, 'nstp', 'CWTS-Enrolled Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(33, 'master-33', 'Reserve Officers\' Training Corps', 'ROTC', 31, NULL, NULL, 'nstp', 'ROTC-Enrolled Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(34, 'master-34', 'Guidance and Counseling Office', 'GCO', 34, NULL, NULL, 'all', 'All Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(35, 'master-35', 'Office of Student Affairs and Services', 'OSAS', 34, NULL, NULL, 'all', 'All Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(36, 'master-36', 'Office of Admission, Scholarship and Financial Assistance', '', 34, NULL, NULL, 'all', 'All Students / Selected Scholarship Groups', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(37, 'master-37', 'Health Services Unit / University Clinic', '', 34, NULL, NULL, 'all', 'All Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47'),
(38, 'master-38', 'University Library', '', 34, NULL, NULL, 'all', 'All Students', 'Unverified', 'Inactive', 0, '2026-10-08 10:46:47', '2026-10-08 10:46:47');

-- --------------------------------------------------------

--
-- Table structure for table `organization_academic_years`
--

CREATE TABLE `organization_academic_years` (
  `organization_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `available` tinyint(4) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organization_admin_assignments`
--

CREATE TABLE `organization_admin_assignments` (
  `id` int(11) NOT NULL,
  `organization_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `is_primary` tinyint(4) NOT NULL DEFAULT 0,
  `academic_year_id` int(11) NOT NULL,
  `status` enum('Active','Revoked') NOT NULL DEFAULT 'Active',
  `assigned_by` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `revoked_at` datetime DEFAULT NULL,
  `primary_key_active` varchar(50) GENERATED ALWAYS AS (if(`is_primary` = 1 and `status` = 'Active',concat(`organization_id`,':',`academic_year_id`),NULL)) STORED,
  `account_key_active` varchar(80) GENERATED ALWAYS AS (if(`status` = 'Active',concat(`organization_id`,':',`academic_year_id`,':',`user_id`),NULL)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organization_admin_requests`
--

CREATE TABLE `organization_admin_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `organization_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `verification_status` enum('Unverified','Verified') DEFAULT 'Unverified',
  `approval_status` enum('Pending','Additional Verification','Approved','Rejected') DEFAULT 'Pending',
  `supporting_document` varchar(255) DEFAULT NULL,
  `document_mime` varchar(50) DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `open_request_key` varchar(80) GENERATED ALWAYS AS (if(`approval_status` in ('Pending','Additional Verification'),concat(`user_id`,':',`organization_id`,':',`academic_year_id`),NULL)) STORED,
  `applicant_note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organization_audit_logs`
--

CREATE TABLE `organization_audit_logs` (
  `id` bigint(20) NOT NULL,
  `actor_user_id` int(11) DEFAULT NULL,
  `organization_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details_json` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_audit_logs`
--

INSERT INTO `organization_audit_logs` (`id`, `actor_user_id`, `organization_id`, `action`, `details_json`, `created_at`) VALUES
(1, NULL, NULL, 'Migration applied', '{\"version\":\"001_organization_management\"}', '2026-10-08 10:46:47'),
(2, 44, NULL, 'Email verified', '{\"purpose\":\"activation\"}', '2026-10-08 12:02:07'),
(3, 47, NULL, 'Email verified', '{\"purpose\":\"activation\"}', '2026-10-12 06:16:01'),
(4, 49, NULL, 'Email verified', '{\"purpose\":\"activation\"}', '2026-11-28 06:56:56'),
(5, 50, NULL, 'Email verified', '{\"purpose\":\"activation\"}', '2026-11-30 06:34:56');

-- --------------------------------------------------------

--
-- Table structure for table `organization_categories`
--

CREATE TABLE `organization_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_categories`
--

INSERT INTO `organization_categories` (`id`, `name`, `description`) VALUES
(1, 'Student Governance', NULL),
(7, 'Academic Organizations', NULL),
(10, 'Service-Oriented Organizations', NULL),
(22, 'Religious Organizations', NULL),
(24, 'Scholarship Groups', NULL),
(31, 'National Service Training Program', NULL),
(34, 'University Offices and Student Services', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `organization_default_audiences`
--

CREATE TABLE `organization_default_audiences` (
  `id` int(11) NOT NULL,
  `organization_id` int(11) NOT NULL,
  `group_number` int(11) NOT NULL DEFAULT 1,
  `audience_type` varchar(30) NOT NULL,
  `reference_value` varchar(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_default_audiences`
--

INSERT INTO `organization_default_audiences` (`id`, `organization_id`, `group_number`, `audience_type`, `reference_value`) VALUES
(1, 1, 1, 'all', ''),
(2, 2, 1, 'membership', '2'),
(3, 3, 1, 'college', '1'),
(4, 4, 1, 'college', '2'),
(5, 5, 1, 'college', '3'),
(6, 6, 1, 'college', '4'),
(7, 7, 1, 'program', '1'),
(8, 8, 1, 'program', '2'),
(9, 9, 1, 'program', '3'),
(10, 10, 1, 'membership', '10'),
(11, 11, 1, 'college', '1'),
(12, 12, 1, 'college', '3'),
(13, 13, 1, 'membership', '13'),
(14, 14, 1, 'membership', '14'),
(15, 15, 1, 'program', '4'),
(16, 16, 1, 'membership', '16'),
(17, 17, 1, 'college', '2'),
(18, 18, 1, 'college', '2'),
(19, 19, 1, 'membership', '19'),
(20, 20, 1, 'membership', '20'),
(21, 21, 1, 'membership', '21'),
(22, 22, 1, 'membership', '22'),
(23, 23, 1, 'membership', '23'),
(24, 24, 1, 'scholarship', '24'),
(25, 25, 1, 'scholarship', '25'),
(26, 26, 1, 'scholarship', '26'),
(27, 27, 1, 'scholarship', '27'),
(28, 28, 1, 'scholarship', '28'),
(29, 29, 1, 'scholarship', '29'),
(30, 30, 1, 'scholarship', '30'),
(31, 31, 1, 'nstp', '31'),
(32, 32, 1, 'nstp', '32'),
(33, 33, 1, 'nstp', '33'),
(34, 34, 1, 'all', ''),
(35, 35, 1, 'all', ''),
(36, 36, 1, 'all', ''),
(37, 37, 1, 'all', ''),
(38, 38, 1, 'all', '');

-- --------------------------------------------------------

--
-- Table structure for table `organization_memberships`
--

CREATE TABLE `organization_memberships` (
  `id` int(11) NOT NULL,
  `organization_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `position` varchar(100) DEFAULT 'Member',
  `status` enum('Verified','Revoked') DEFAULT 'Verified',
  `verified_by` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organization_membership_consents`
--

CREATE TABLE `organization_membership_consents` (
  `organization_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `consented_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organization_otp_challenges`
--

CREATE TABLE `organization_otp_challenges` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `purpose` varchar(30) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` int(11) DEFAULT 0,
  `consumed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_otp_challenges`
--

INSERT INTO `organization_otp_challenges` (`id`, `user_id`, `purpose`, `otp_hash`, `expires_at`, `attempts`, `consumed_at`, `created_at`) VALUES
(1, 44, 'activation', '$2y$10$Jg.LWJKqC7eUV2iOnLFWsuV2DhVBJCLniu0DKkGAJhWra3HIvmJ4.', '2026-10-08 20:11:40', 1, '2026-10-08 20:02:07', '2026-10-08 12:01:40'),
(2, 47, 'activation', '$2y$10$xFwwb9VJ63HLUT/TE7gqyObxb66B70YW5Y/Pp/3rBMgifXvhG9CNO', '2026-10-12 14:25:38', 1, '2026-10-12 14:16:01', '2026-10-12 06:15:38'),
(3, 49, 'activation', '$2y$10$4goLP2JwzUjtjujBFDpkqOoQ4NRSMnUgl.MwiDKgBLsQZsExwJEOO', '2026-11-28 15:06:36', 1, '2026-11-28 14:56:56', '2026-11-28 06:56:36'),
(4, 50, 'activation', '$2y$10$qb4I5zBcT48hJEH07qcqHO.7ug3WmVZRJPd7RSSmi9Csiai5j7a/S', '2026-11-30 14:44:06', 1, '2026-11-30 14:34:56', '2026-11-30 06:34:06');

-- --------------------------------------------------------

--
-- Table structure for table `organization_rate_limits`
--

CREATE TABLE `organization_rate_limits` (
  `bucket_hash` char(64) NOT NULL,
  `attempts` int(11) DEFAULT 0,
  `window_started` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_rate_limits`
--

INSERT INTO `organization_rate_limits` (`bucket_hash`, `attempts`, `window_started`) VALUES
('1cab5ef8d1c232bdf443c8a53ebc22e61fe5255fb45294212dab491c2ea0fb67', 2, '2026-12-14 21:17:37'),
('2263c3b416b6484f340a12bf750ad9aeaf7954bbca81a274c5e5fb8a950a3bb6', 1, '2026-10-12 14:15:33'),
('4550149b3624f4bcfac22c9dcfbe528bcccc498838980a2c80ae3633adacfb70', 1, '2026-10-12 14:16:01'),
('542336413fc24f37cbd8b1f8e2c0326b54f6ccfaebb5d982e6ce357922460afb', 1, '2026-11-30 14:34:56'),
('57c62b551b041c0f7830119948b66ac143cd3c178074fb31e6d005583e3128fd', 1, '2026-11-28 14:56:56'),
('67622cf90988a82b288aee4c2f3c4ab22369d6202d35045098520b5bcebdead1', 1, '2026-10-08 20:01:34'),
('6d143d4c7626c51d698e4ef5d85d89debc5241793c06624949668e8bcc6c248e', 1, '2026-11-28 14:56:32'),
('726ab904f7b0ecd419f3afc6eead469ba851f9ab99ff22ef283970722dc21a01', 1, '2026-10-08 20:02:07'),
('c04ff60ca4813312ed90b6b366dfd3e20561eb0e9219c3b0b573b065d4530748', 1, '2026-11-30 14:34:00');

-- --------------------------------------------------------

--
-- Table structure for table `organization_schema_versions`
--

CREATE TABLE `organization_schema_versions` (
  `version` varchar(50) NOT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_schema_versions`
--

INSERT INTO `organization_schema_versions` (`version`, `applied_at`) VALUES
('001_organization_management', '2026-10-08 10:46:47');

-- --------------------------------------------------------

--
-- Table structure for table `organization_settings`
--

CREATE TABLE `organization_settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `organization_settings`
--

INSERT INTO `organization_settings` (`setting_key`, `setting_value`) VALUES
('institutional_email_domains', '[]');

-- --------------------------------------------------------

--
-- Table structure for table `programs`
--

CREATE TABLE `programs` (
  `id` int(11) NOT NULL,
  `college_id` int(11) NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `programs`
--

INSERT INTO `programs` (`id`, `college_id`, `code`, `name`, `status`) VALUES
(1, 1, 'BSEE', 'BS Electrical Engineering', 'Active'),
(2, 1, 'BSCpE', 'BS Computer Engineering', 'Active'),
(3, 1, 'BSIT', 'BS Information Technology', 'Active'),
(4, 3, 'BSTM', 'BS Tourism Management', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `public_user_id_counters`
--

CREATE TABLE `public_user_id_counters` (
  `id_year` smallint(5) UNSIGNED NOT NULL,
  `last_number` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `public_user_id_counters`
--

INSERT INTO `public_user_id_counters` (`id_year`, `last_number`) VALUES
(2026, 9998);

-- --------------------------------------------------------

--
-- Table structure for table `rejected_registrations`
--

CREATE TABLE `rejected_registrations` (
  `id` int(11) NOT NULL,
  `former_user_pk` int(11) DEFAULT NULL,
  `former_user_id` varchar(9) DEFAULT NULL COMMENT 'Historical ID only; does not occupy the users sequence',
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `extension_name` varchar(10) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `sex` varchar(10) DEFAULT NULL,
  `username` varchar(30) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'User',
  `street` varchar(100) DEFAULT NULL,
  `barangay` varchar(50) DEFAULT NULL,
  `city_municipality` varchar(50) DEFAULT NULL,
  `province` varchar(50) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `zip_code` varchar(10) DEFAULT NULL,
  `q1` varchar(255) DEFAULT NULL,
  `a1` varchar(255) DEFAULT NULL,
  `q2` varchar(255) DEFAULT NULL,
  `a2` varchar(255) DEFAULT NULL,
  `q3` varchar(255) DEFAULT NULL,
  `a3` varchar(255) DEFAULT NULL,
  `originally_created_at` datetime DEFAULT NULL,
  `rejected_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rfid_device_heartbeats`
--

CREATE TABLE `rfid_device_heartbeats` (
  `device_key` varchar(64) NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `last_seen_at` datetime NOT NULL,
  `last_action` varchar(16) NOT NULL DEFAULT '',
  `last_scan_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rfid_device_heartbeats`
--

INSERT INTO `rfid_device_heartbeats` (`device_key`, `ip_address`, `last_seen_at`, `last_action`, `last_scan_at`) VALUES
('d4f7d8c5c92cae5ef25698386e1d0daf023d0dbce09c0fada21f3e9a3a3ffe99', '192.168.137.253', '2026-11-30 15:26:25', 'poll', '2026-11-30 15:23:06');

-- --------------------------------------------------------

--
-- Table structure for table `rfid_readers`
--

CREATE TABLE `rfid_readers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `organization_id` int(11) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rfid_readers`
--

INSERT INTO `rfid_readers` (`id`, `name`, `token_hash`, `organization_id`, `status`) VALUES
(1, 'Existing RFID reader', 'd67109537869fe0a685595e6dc44f5aaa4ec6611b9af4377b5d5a264ffc7964c', NULL, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `rfid_reader_assignments`
--

CREATE TABLE `rfid_reader_assignments` (
  `reader_id` int(11) NOT NULL,
  `parent_event_id` int(11) NOT NULL,
  `session` varchar(20) NOT NULL,
  `assigned_by` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rfid_scan_attempts`
--

CREATE TABLE `rfid_scan_attempts` (
  `id` bigint(20) NOT NULL,
  `reader_id` int(11) DEFAULT NULL,
  `parent_event_id` int(11) DEFAULT NULL,
  `uid` varchar(32) NOT NULL,
  `result` varchar(50) NOT NULL,
  `scanned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `scanned_uids`
--

CREATE TABLE `scanned_uids` (
  `id` int(11) NOT NULL,
  `rfid_uid` varchar(32) NOT NULL,
  `first_scanned_at` datetime NOT NULL,
  `last_scanned_at` datetime NOT NULL,
  `scan_count` int(11) NOT NULL DEFAULT 1,
  `enrolled_user_id` int(11) DEFAULT NULL,
  `enrolled_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `scanned_uids`
--

INSERT INTO `scanned_uids` (`id`, `rfid_uid`, `first_scanned_at`, `last_scanned_at`, `scan_count`, `enrolled_user_id`, `enrolled_at`) VALUES
(1, '0000000000', '2026-10-03 00:42:22', '2026-10-03 00:42:22', 1, 49, '2026-11-28 14:40:30'),
(2, '1F0045F08B', '2026-10-03 00:56:36', '2026-10-03 00:56:36', 1, NULL, NULL),
(22, '1F0046D006', '2026-10-12 13:15:03', '2026-10-12 13:20:58', 3, 45, '2026-10-12 13:26:32'),
(36, '1F0045CEAF', '2026-10-12 13:26:48', '2026-10-12 14:26:09', 7, NULL, NULL),
(52, '1F0046CEF8', '2026-10-12 13:36:36', '2026-10-12 13:37:05', 3, 46, '2026-10-12 13:42:01'),
(68, '1F002851CA', '2026-10-12 14:26:37', '2026-10-12 14:29:03', 2, 48, '2026-10-12 14:30:31'),
(98, '5900891F41', '2026-11-30 14:09:26', '2026-11-30 14:10:22', 3, NULL, NULL),
(109, '5700733598', '2026-11-30 14:26:56', '2026-11-30 14:27:14', 2, 50, '2026-11-30 14:32:27'),
(121, '5900882CF5', '2026-11-30 15:23:06', '2026-11-30 15:23:06', 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `school_catalog_mappings`
--

CREATE TABLE `school_catalog_mappings` (
  `id` int(11) NOT NULL,
  `legacy_college` varchar(120) NOT NULL,
  `legacy_program` varchar(150) NOT NULL,
  `college_id` int(11) NOT NULL,
  `program_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `program_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_enrollments`
--

CREATE TABLE `student_enrollments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `college_id` int(11) NOT NULL,
  `program_id` int(11) NOT NULL,
  `year_level` varchar(20) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `nstp_organization_id` int(11) DEFAULT NULL,
  `verified_by` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `superadmin_active_session`
--

CREATE TABLE `superadmin_active_session` (
  `lock_id` tinyint(3) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_token` varchar(64) DEFAULT NULL,
  `acquired_at` datetime DEFAULT NULL,
  `last_seen_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `superadmin_active_session`
--

INSERT INTO `superadmin_active_session` (`lock_id`, `user_id`, `session_token`, `acquired_at`, `last_seen_at`, `expires_at`) VALUES
(1, 1, '67ab8a57f5f49e4a97c9c2ca1897ad48d0451f64d55660255f773e28cefa528b', '2026-12-14 23:11:58', '2026-12-14 23:20:49', '2026-12-14 23:35:49');

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `role` varchar(30) DEFAULT NULL,
  `log_category` varchar(20) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `log_status` enum('Success','Failed') NOT NULL DEFAULT 'Success',
  `ip_address` varchar(45) DEFAULT NULL,
  `device` varchar(100) DEFAULT NULL,
  `browser` varchar(100) DEFAULT NULL,
  `os` varchar(100) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `logged_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_logs`
--

INSERT INTO `system_logs` (`id`, `user_id`, `username`, `role`, `log_category`, `description`, `log_status`, `ip_address`, `device`, `browser`, `os`, `user_agent`, `logged_at`) VALUES
(1, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin session expired and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 05:11:14'),
(2, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 05:11:14'),
(3, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin session expired and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 06:09:56'),
(4, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 06:09:56'),
(5, 1, 'juan_delacruz', 'SuperAdmin', 'Email', 'Account approval accepted for delivery to z***@csucc.edu.ph.', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 06:33:26'),
(6, 50, 'zylceelove_dalagon', 'User', 'Email', 'First-login code accepted for delivery to z***@csucc.edu.ph.', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 06:34:06'),
(7, 50, 'zylceelove_dalagon', 'User', 'OTP', 'First-login email code verified.', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 06:34:56'),
(8, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin session expired and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 07:16:33'),
(9, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Chrome', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 07:16:33'),
(10, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin session expired and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 10:04:19'),
(11, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-30 10:04:19'),
(12, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin session expired and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:12:55'),
(13, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:12:55'),
(14, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:15:43'),
(15, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:53:03'),
(16, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin logged out and released the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 13:57:18'),
(17, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 14:09:47'),
(18, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin session expired and the active slot was released (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 15:11:58'),
(19, 1, 'juan_delacruz', 'SuperAdmin', 'Session', 'Super Admin acquired the exclusive active session (@juan_delacruz)', 'Success', '127.0.0.1', 'Desktop (Windows)', 'Edge', 'Windows 10/11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 15:11:58');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_id` varchar(9) NOT NULL COMMENT 'Format: YYYY-xxxx (auto-increment, e.g. 2026-0001)',
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL COMMENT 'Optional field',
  `last_name` varchar(50) NOT NULL,
  `extension_name` varchar(10) DEFAULT NULL COMMENT 'Optional field (Jr., Sr., III, etc.)',
  `date_of_birth` date DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `sex` enum('Male','Female') DEFAULT NULL,
  `username` varchar(30) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'Hashed password using PHP password_hash()',
  `role` enum('SuperAdmin','Admin','User') NOT NULL DEFAULT 'User' COMMENT 'User role for access control',
  `approval_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending' COMMENT 'Registration approval workflow state',
  `is_blocked` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Blocked users cannot log in',
  `is_superadmin_active` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Only one SuperAdmin can be active at a time',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `setup_required` tinyint(1) NOT NULL DEFAULT 0,
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `institutional_id` varchar(50) DEFAULT NULL,
  `contact_number` varchar(30) DEFAULT NULL,
  `verified_email` varchar(100) DEFAULT NULL,
  `post_setup_otp` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_id`, `first_name`, `middle_name`, `last_name`, `extension_name`, `date_of_birth`, `age`, `sex`, `username`, `email`, `password_hash`, `role`, `approval_status`, `is_blocked`, `is_superadmin_active`, `created_at`, `updated_at`, `is_active`, `must_change_password`, `setup_required`, `email_verified`, `institutional_id`, `contact_number`, `verified_email`, `post_setup_otp`) VALUES
(1, '2026-0001', 'Juan', 'Santos', 'Dela Cruz', 'Sr.', '1995-06-15', 31, 'Male', 'juan_delacruz', 'juan.delacruz@csucc.edu.ph', '$2y$10$ufLgPlmg0W6nHFnxvphSReF9tKxgQQXYB08wdEWQIo/lUYNPUFTuS', 'SuperAdmin', 'Approved', 0, 1, '2026-09-05 20:31:24', '2026-12-14 15:11:58', 1, 0, 0, 1, NULL, NULL, 'juan.delacruz@csucc.edu.ph', 0),
(3, '2026-0002', 'Jeth', 'Rivera', 'Taguran', '', '2004-10-16', 21, 'Male', 'jeth_taguran', 'jeth.taguran@csucc.edu.ph', '$2y$10$h3ZkyyfuOAHR/4BYdjpMEulMVl6xE3IoteRSSDFNHHN.JZjIUqyeW', 'User', 'Approved', 0, 0, '2026-09-05 21:01:48', '2026-10-12 07:23:24', 1, 0, 0, 1, NULL, NULL, 'jeth.taguran@csucc.edu.ph', 0),
(38, '2026-0003', 'Jet', '', 'Rivera', '', '2004-10-16', 21, 'Male', 'jet_rivera', 'jethplane16@gmail.com', '$2y$10$tgj.Ez3TPyLE7cZGWXSZwOZ0vREFx2qaLSDqgkULSrpqbi9iWz8h.', 'User', 'Approved', 0, 0, '2026-09-13 04:46:06', '2026-10-12 07:23:24', 1, 0, 0, 1, NULL, NULL, 'jethplane16@gmail.com', 0),
(39, '2026-0004', 'Shaje', '', 'Taguran', '', '2004-10-30', 22, 'Male', 'shaje_taguran', 'taguranshaje@gmail.com', '$2y$10$8nVcEgbRgGgu38gBnl7IL.7jta2YuS2j1Rez5MkJ8qj1bzGN3dCtO', 'User', 'Approved', 0, 0, '2026-09-13 05:42:43', '2026-11-29 03:28:53', 1, 0, 0, 1, NULL, NULL, 'taguranshaje@gmail.com', 0),
(41, '2026-0005', '', '', '', '', NULL, NULL, NULL, 'taguran_jeth', 'taguranjeth@gmail.com', '$argon2id$v=19$m=65536,t=4,p=1$dlVOb3ZnY1Ezai5GQVJJdw$v3BHF/zVsNrQzR/ZsOcN3/KCgoYOyKv279Ust12nEck', 'Admin', 'Approved', 0, 0, '2026-09-20 11:33:47', '2026-10-12 07:23:24', 1, 0, 1, 1, NULL, NULL, 'taguranjeth@gmail.com', 0),
(42, '2026-0006', 'Shan', '', 'Bugahod', '', '2005-09-30', 21, 'Female', 'shan_bugahod', 'bugahodshania@gmail.com', '$argon2id$v=19$m=65536,t=4,p=1$cGlzUWxMUmZqVTB2ZDNueg$Zwp2B42VsgwbE91GbqO/9EuvRJ7DvTi3dPn++cHqjVE', 'User', 'Approved', 0, 0, '2026-09-20 12:03:02', '2026-11-29 03:26:22', 1, 0, 0, 1, NULL, NULL, 'bugahodshania@gmail.com', 0),
(43, '2026-0007', 'Shania', 'Gultiano', 'Bugahod', '', '2005-01-30', 21, 'Female', 'shania_bugahod', 'shania.bugahod@csucc.edu.ph', '$2y$10$/FI3jc902ZQC5zATUgwmDOCnwBvSwEogU4iWvb4skpUeYqiCfRcci', 'User', 'Approved', 0, 0, '2026-09-20 13:41:14', '2026-11-29 02:26:07', 1, 0, 0, 1, NULL, NULL, 'shania.bugahod@csucc.edu.ph', 0),
(44, '2026-0008', 'Augustin', '', 'Aboc', '', '2000-01-01', 26, 'Male', 'augustin_aboc', 'augustin.aboc@csucc.edu.ph', '$2y$10$3sUT5vSy0qQ7ZOiUMxAvteJnigFXecTwXOhgcqWY23NmUajyQyZPy', 'Admin', 'Approved', 0, 0, '2026-10-08 11:57:46', '2026-10-12 07:23:24', 1, 0, 0, 1, NULL, NULL, 'augustin.aboc@csucc.edu.ph', 0),
(45, '2026-0009', 'Rodel James', 'Galardo', 'Maraon', '', '2005-06-06', 21, 'Male', 'rodel_maraon', 'rodeljames.maraon@csucc.edu.ph', '$argon2id$v=19$m=65536,t=4,p=1$MVhkR3ZaSURWbnZJeTRLbg$9N9xiETBjkQCX154WtXvQ+wAaFydxTkXbn5VASoWp0U', 'User', 'Approved', 0, 0, '2026-10-12 05:22:31', '2026-11-29 02:46:43', 1, 0, 0, 1, '2023-0122', '09514618653', NULL, 0),
(46, '2026-0010', 'Eunice', 'Gultiano', 'Lorenzo', '', '2005-06-06', 21, 'Female', 'eunice_lorenzo', 'eunice.lorenzo@csucc.edu.ph', '$argon2id$v=19$m=65536,t=4,p=1$N0libEdwLkNOc1hwYkJQaA$K2qh26jwwE4uDXiFvL8g7kRhPvD1ozo7fTwa5wrCZ3Q', 'User', 'Approved', 0, 0, '2026-10-12 05:42:00', '2026-11-29 02:25:39', 1, 0, 0, 1, '2023-0055', '09123456465', NULL, 0),
(47, '2026-0011', 'Nathaniel', '', 'Palco', '', '2000-01-01', 26, 'Male', 'nathaniel_palco', 'nathaniel.palco@csucc.edu.ph', '$2y$10$V4F2l1eJK1o0mncZxHBfee300RZlJ3T5mrQn2J5rMh7l58LAH20Hy', 'Admin', 'Approved', 0, 0, '2026-10-12 06:11:29', '2026-11-29 03:05:25', 1, 0, 0, 1, NULL, NULL, 'nathaniel.palco@csucc.edu.ph', 0),
(48, '2026-0012', 'Kenneth', '', 'Baldomar', '', '2005-06-06', 21, 'Female', 'kenneth_baldomar', 'kenneth.baldomar@gmail.com', '$argon2id$v=19$m=65536,t=4,p=1$VGhFRXBJMHR1QUhYRWh2Nw$v7zGEAlJ61O7GBrrhGZ68h1o4TcU2UWLoKA/c3nKI7Q', 'User', 'Approved', 0, 0, '2026-10-12 06:30:31', '2026-11-29 03:57:06', 1, 0, 0, 1, '2023-1016', '09124971069', NULL, 0),
(49, '2026-0013', 'Lyka', '', 'Maraon', '', '2005-06-06', 21, 'Female', 'lyka_maraon', 'marsrodel@gmail.com', '$2y$10$oike1UwIF1CQ2Kn.WicYzOs/PDOA9HTBMa3nCKZP9AdKAI/S.jdkW', 'User', 'Approved', 0, 0, '2026-11-28 06:40:30', '2026-12-14 13:15:37', 1, 0, 0, 1, '2023-0123', '09124971068', 'marsrodel@gmail.com', 0),
(50, '2026-0014', 'Zylcee Love', '', 'Dalagon', '', '2005-10-16', 21, 'Female', 'zylceelove_dalagon', 'zylceelove.dalagon@csucc.edu.ph', '$argon2id$v=19$m=65536,t=4,p=1$QU40WFRXdDNJMC4vaktjWQ$BbmiwkoM5oOJ4tVeqMx1ygQWzDiB3GdepH4bKJposas', 'User', 'Approved', 0, 0, '2026-11-30 06:32:27', '2026-11-30 06:34:56', 1, 0, 0, 1, '2023-0077', '09528153153', 'zylceelove.dalagon@csucc.edu.ph', 0);

--
-- Triggers `users`
--
DELIMITER $$
CREATE TRIGGER `validate_email_format` BEFORE INSERT ON `users` FOR EACH ROW BEGIN
    IF NEW.email NOT REGEXP '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+.[A-Za-z]{2,}$' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid email format';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validate_user_id_format` BEFORE INSERT ON `users` FOR EACH ROW BEGIN
    IF NEW.user_id NOT REGEXP '^[0-9]{4}-[0-9]{4}$' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User ID must be in format xxxx-xxxx';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `user_addresses`
--

CREATE TABLE `user_addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `street` varchar(100) NOT NULL COMMENT 'Purok/Street',
  `barangay` varchar(50) NOT NULL,
  `city_municipality` varchar(50) NOT NULL,
  `province` varchar(50) NOT NULL,
  `country` varchar(50) NOT NULL,
  `zip_code` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_addresses`
--

INSERT INTO `user_addresses` (`id`, `user_id`, `street`, `barangay`, `city_municipality`, `province`, `country`, `zip_code`, `created_at`, `updated_at`) VALUES
(1, 1, '123 Main Street', 'Barangay 1', 'Manila', 'Metro Manila', 'Philippines', '1000', '2026-09-05 20:31:24', '2026-09-05 20:31:24'),
(3, 3, 'Purok-14', 'Magkiangkang', 'Bayugan City', 'Agusan Del Sur', 'Philippines', '8603', '2026-09-05 21:01:48', '2026-09-05 21:01:48'),
(23, 38, 'Purok-14', 'Magkiangkang', 'Bayugan City', 'Agusan Del Sur', 'Philippines', '8603', '2026-09-13 04:46:06', '2026-09-13 04:46:06'),
(24, 39, 'Purok-14', 'Magkiangkang', 'Bayugan City', 'Agusan Del Sur', 'Philippines', '8603', '2026-09-13 05:44:50', '2026-09-13 05:44:50'),
(26, 42, 'Purok-4', 'Tolosa', 'Cabadbaran City', 'Agusan Del Norte', 'Philippines', '8605', '2026-09-20 12:05:04', '2026-09-20 12:05:04'),
(27, 43, 'Purok-4', 'Tolosa', 'Cabadbaran City', 'Agusan Del Norte', 'Philippines', '8605', '2026-09-20 13:41:14', '2026-09-20 13:41:14'),
(28, 45, 'Purok-4', 'Tolosa', 'Cabadbaran City', 'Agusan Del Norte', 'Philippines', '8605', '2026-10-12 05:22:31', '2026-10-12 05:22:31'),
(29, 46, 'Purok-4', 'Tolosa', 'Cabadbaran City', 'Agusan Del Norte', 'Philippines', '8605', '2026-10-12 05:42:00', '2026-10-12 05:42:00'),
(30, 44, 'Purok-4', 'Tolosa', 'Cabadbaran City', 'Agusan Del Norte', 'Philippines', '8605', '2026-10-12 06:00:55', '2026-10-12 06:00:55'),
(31, 47, 'Purok-3', 'Barangay-7', 'Cabadbaran City', 'Agusal Del Norte', 'Philippines', '8605', '2026-10-12 06:17:53', '2026-10-12 06:17:53'),
(32, 48, 'Purok-4', 'Tolosa', 'Cabadbaran City', 'Agusan Del Norte', 'Philippines', '8605', '2026-10-12 06:30:31', '2026-10-12 06:30:31'),
(33, 49, 'Purok-2', 'Barangay-7', 'Cabadbaran City', 'Agusan Del Norte', 'Philippines', '8605', '2026-11-28 06:40:30', '2026-11-28 06:40:30'),
(34, 50, 'Purok-4', 'Uno', 'Magallanes', 'Agusan Del Norte', 'Philippines', '4815', '2026-11-30 06:32:27', '2026-11-30 06:32:27');

-- --------------------------------------------------------

--
-- Stand-in structure for view `user_profile`
-- (See below for the actual view)
--
CREATE TABLE `user_profile` (
`id` int(11)
,`user_id` varchar(9)
,`first_name` varchar(50)
,`middle_name` varchar(50)
,`last_name` varchar(50)
,`extension_name` varchar(10)
,`full_name` varchar(163)
,`date_of_birth` date
,`age` int(11)
,`sex` enum('Male','Female')
,`username` varchar(30)
,`email` varchar(100)
,`role` enum('SuperAdmin','Admin','User')
,`created_at` timestamp
,`is_active` tinyint(1)
,`street` varchar(100)
,`barangay` varchar(50)
,`city_municipality` varchar(50)
,`province` varchar(50)
,`country` varchar(50)
,`zip_code` varchar(10)
);

-- --------------------------------------------------------

--
-- Table structure for table `user_school_info`
--

CREATE TABLE `user_school_info` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rfid_uid` varchar(32) NOT NULL,
  `college` varchar(120) NOT NULL,
  `program` varchar(150) NOT NULL,
  `year_level` varchar(20) NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `college_id` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_school_info`
--

INSERT INTO `user_school_info` (`id`, `user_id`, `rfid_uid`, `college`, `program`, `year_level`, `photo_path`, `created_at`, `updated_at`, `college_id`, `program_id`) VALUES
(1, 43, 'CH89R7HF', 'College of Information Technology', 'BS Information Technology', '4th Year', 'uploads/user_photos/2026-0003.jpg', '2026-09-20 13:41:14', '2026-09-20 13:41:14', NULL, NULL),
(2, 3, '4300C46DDF', 'CEIT', 'BS Electrical Engineering', '4th Year', '', '2026-10-02 16:16:28', '2026-10-08 16:26:26', 1, 1),
(3, 45, '1F0046D006', 'CEIT', 'BS Information Technology', '4th Year', 'uploads/user_photos/2026-0009.jpg', '2026-10-12 05:22:31', '2026-10-12 05:22:31', 1, 3),
(4, 46, '1F0046CEF8', 'CEIT', 'BS Information Technology', '4th Year', 'uploads/user_photos/2026-0010.jpg', '2026-10-12 05:42:01', '2026-10-12 05:42:01', 1, 3),
(5, 48, '1F002851CA', 'CEIT', 'BS Information Technology', '4th Year', 'uploads/user_photos/2026-0012.jpg', '2026-10-12 06:30:31', '2026-10-12 06:30:31', 1, 3),
(6, 49, '0000000000', 'CEIT', 'BS Information Technology', '4th Year', 'uploads/user_photos/2026-0013.jpg', '2026-11-28 06:40:30', '2026-11-28 06:40:30', 1, 3),
(7, 50, '5700733598', 'CEIT', 'BS Information Technology', '4th Year', 'uploads/user_photos/2026-0014.jpg', '2026-11-30 06:32:27', '2026-11-30 06:32:27', 1, 3);

-- --------------------------------------------------------

--
-- Table structure for table `user_security_questions`
--

CREATE TABLE `user_security_questions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `q1` varchar(255) NOT NULL,
  `a1` varchar(255) NOT NULL,
  `q2` varchar(255) NOT NULL,
  `a2` varchar(255) NOT NULL,
  `q3` varchar(255) NOT NULL,
  `a3` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_security_questions`
--

INSERT INTO `user_security_questions` (`id`, `user_id`, `q1`, `a1`, `q2`, `a2`, `q3`, `a3`, `created_at`, `updated_at`) VALUES
(2, 3, 'Who is your best friend in Elementary?', '$2y$10$5ETFnrvl7maeotWJ2.o5KeB2EJlKdNVA56Untg5sNtm3L4RBIwRgG', 'What is the name of your favorite pet?', '$2y$10$2vWNrTuftoDue3P7ocNou.p/BOBjf6Qx6LaAPwiVv6hRSp3kuoneK', 'What is your mother\'s maiden name?', '$2y$10$XkjIZqFpdWYIiHmlp2vJCe3anN3Tt.7uQ3iz4N61JvslNgob2aaJC', '2026-09-05 21:01:48', '2026-09-12 17:07:51'),
(6, 1, 'Who is your best friend in Elementary?', '$2y$10$l5dMk6FKCbNGLhyLG7Kjo./b9vpYc4Hzqnb/nKz.z7C9jRjxLWXWa', 'What is the name of your favorite pet?', '$2y$10$VC4Vr1kY3otp0nFeGL2tG.orZZq/GKjTWzdLAhNSj7JBjy6eO4HDO', 'Who is your favorite teacher in high school?', '$2y$10$99agNk7ltublxfO7UMwXkexiYlQqeh8HyZp0YNBoezqPf8zEFIqq6', '2026-09-05 23:29:03', '2026-09-12 17:16:59'),
(24, 38, 'Who is your best friend in Elementary?', '$2y$10$5A7mCeHKqa2ucF9cZUqQe.kIkkwLYQM15dI175Jj5LwXxvgnDuYoa', 'What is the name of your favorite pet?', '$2y$10$dDJE62dUenKQ4evRe5AbgeC1ESeQnrjwq1sF.AeU5dhGL7Bo898JK', 'What is your mother\'s maiden name?', '$2y$10$GF8EsAMVMWXBBoaeDa4KV.1WGBnzAUEjhPh380IBdAO6wbuPUHXDK', '2026-09-13 04:46:06', '2026-09-13 04:46:06'),
(25, 39, 'Who is your best friend in Elementary?', '$2y$10$3jQuCPDSTOL38qkU2J8RE.TVTePZwx2RN9id40Zo7XFqDJLKbjtyi', 'What is the name of your favorite pet?', '$2y$10$bz.VR2kWNsW0FEoKmQXE6ueGtI8.1/jeeEhAvFPXkDOGuWBNksFCO', 'What is your mother\'s maiden name?', '$2y$10$cagIPSWZmSaxFDdzZ5CgYO5QWfzSByJLDangzelR/xc/vOo5tNWl2', '2026-09-13 05:50:05', '2026-09-13 05:50:05'),
(27, 42, 'Who is your best friend in Elementary?', '$2y$10$OPzd3q2iZufnywFoQzvDO.QkqSBuBFeAZhnZK64ynwX6FF/hqSsje', 'What is the name of your favorite pet?', '$2y$10$4ct6r..Y2lNQ0o2NZ0uNhOhn8UgpJtBuVuVQG0ThtkeRfmcA7YXKC', 'Who is your favorite teacher in high school?', '$2y$10$tpLdNxHhFvfjRZjgA3ObM.FQHI5kiC03mFhoUPLiw.7RjAKJeeX2G', '2026-09-20 12:05:29', '2026-09-20 12:05:29'),
(28, 43, 'Who is your best friend in Elementary?', '$2y$10$4JxHD3WubkCnYhisKZCpyO40hl.SX1dTiUgXErqXCUv35o8BdXaNS', 'What is the name of your favorite pet?', '$2y$10$wrdt2n19jsp.G8OooEbRtesum.p5s9fv.l32Mk1SCgO9jNzTan10S', 'Who is your favorite teacher in high school?', '$2y$10$3c.YazDpHkfbjJcvtuZXw.Y1SkOTn1ntpHJLxFgdkgvKAhNpzgC/G', '2026-09-20 13:41:14', '2026-09-20 13:41:14'),
(29, 44, 'Who is your best friend in Elementary?', '$2y$10$ozjJ5.jOqYQnAp14rbVru.skn3zNIndTErgXBOWNSexNdjgD9Hv6i', 'What is the name of your favorite pet?', '$2y$10$7Ntkdb9VZDg.0nf3wNAp9OeMqTtOiKr2ey2KN.JIp6hwIt7TNSLW2', 'Who is your favorite teacher in high school?', '$2y$10$2WfGdH4r/zM0xHie9ZDpKeIY//mdvlh7jUcl/abJXDOFpQC1TUcyW', '2026-10-08 12:03:10', '2026-10-08 12:03:10'),
(30, 45, 'Who is your best friend in Elementary?', '$2y$10$n4nEjTSzBlrJ3YOqBUzXte2lUoRmq5Nra9ze91fSv3WEJbPZ9m4Xi', 'What is the name of your favorite pet?', '$2y$10$KS6m67iu80gCyyyEPZ.i4etw4jydONSBAseuCFXYfNdIZj5fWgSUm', 'Who is your favorite teacher in high school?', '$2y$10$grL9dYDR43dZ2ekZLh6IoeruhkaakGN/kpUSj8BW0XKAXa6FetQwy', '2026-10-12 05:22:31', '2026-10-12 05:22:31'),
(31, 46, 'Who is your best friend in Elementary?', '$2y$10$5GGJn76oJFhHVw1KPXvc3uXgaRb1sjZqsBnFFzMzeljWqEB.DrXvi', 'What is the name of your favorite pet?', '$2y$10$sCihYCfgs/5ktkqaIZbj8uSWMwMY1qeu7jjOGbmoB2I48bCpFVia6', 'Who is your favorite teacher in high school?', '$2y$10$0HA/nrdghwDil2DKuXszWulEScK9FqRfd77ZnA/ABRiCT9GYkwfvC', '2026-10-12 05:42:01', '2026-10-12 05:42:01'),
(32, 47, 'Who is your best friend in Elementary?', '$2y$10$xrh0IfDCa1xUgfMVpOb/eumP/PiYSeN6AG1cGk9DfK0C59.cnhWam', 'What is the name of your favorite pet?', '$2y$10$N12ERrhHrgM8mrlJCfVRTeiWkJlqtIDZSArT/m1QLtpE0dSx9vpxK', 'Who is your favorite teacher in high school?', '$2y$10$Qj1mi6JaoUlTgHPOtw5mD.0BVd18GELUkZZwOFTi99fGbpgKLfIsu', '2026-10-12 06:18:09', '2026-10-12 06:18:09'),
(33, 48, 'Who is your best friend in Elementary?', '$2y$10$iyHSvpkwT2DoP2dtSWyKVe.sr7nr8dmDzMswzAqshtNuimb03IYsa', 'What is the name of your favorite pet?', '$2y$10$nwyWckxhojNishwn2O9FhOpfFWwE.ozIrj5ML8W6XInOw8tnjA1By', 'Who is your favorite teacher in high school?', '$2y$10$qOz6LecE.fGw98kmD/Xtl.cc9N2pIGJpGyoqm/NyabwCbDqolKsjG', '2026-10-12 06:30:31', '2026-10-12 06:30:31'),
(34, 49, 'Who is your best friend in Elementary?', '$2y$10$RPXSaPGz6zWDivn64JtnUuqzkGXhm1ntItW3jhkvr35jHtXkpoYjG', 'What is the name of your favorite pet?', '$2y$10$344j620BrR0TgOlzDur9..NeX51wOKhM9KrJhfHUXypyHDEDpi99C', 'Who is your favorite teacher in high school?', '$2y$10$kKQB2GTXQTChy/kJLDw4wuGPAaBIVTtutEp8hzDW5FyllWc6mRq72', '2026-11-28 06:40:30', '2026-11-28 06:40:30'),
(35, 50, 'Who is your best friend in Elementary?', '$2y$10$.kDwJB05D19062Jo5Dma1e72TjcIgewT7R/w.4AbI7twodm1YQnUm', 'What is the name of your favorite pet?', '$2y$10$wwH76IMT7uLC/dW8Jza5EelZX0xO9alq1mxNByMo69f/Xnra6esd2', 'Who is your favorite teacher in high school?', '$2y$10$wDqGkn0iN4.ThQviOC7f6O5bkqbd5SdgVntsFzfrDo92hNeelR8kS', '2026-11-30 06:32:27', '2026-11-30 06:32:27');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `lock_stage` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_sessions`
--

INSERT INTO `user_sessions` (`id`, `user_id`, `session_token`, `created_at`, `expires_at`, `is_active`, `failed_attempts`, `locked_until`, `lock_stage`) VALUES
(1, 1, '46858022c08f96209e487d0a70606f0fdce2de66690d2dca', '2026-12-14 15:11:58', '2026-12-14 23:35:49', 1, 0, NULL, 0),
(2, 3, NULL, '2026-09-05 21:16:49', '2026-10-12 14:12:03', 0, 0, NULL, 0),
(21, 39, '3b4f9c386fb8b7d8f79e4b4823763f6f98d447f5466a2fd4', '2026-09-13 05:43:33', '2026-09-14 21:43:33', 1, 0, NULL, 0),
(23, 42, NULL, '2026-12-14 13:12:28', '2026-12-14 21:12:36', 0, 0, NULL, 0),
(24, 43, NULL, '2026-09-21 02:42:03', '2026-09-21 15:16:49', 0, 0, NULL, 0),
(25, 44, NULL, '2026-10-08 12:05:26', '2026-10-12 14:26:45', 0, 0, NULL, 0),
(26, 47, NULL, '2026-10-12 06:18:22', '2026-11-29 11:47:09', 0, 0, NULL, 0),
(27, 49, NULL, '2026-12-14 13:16:04', '2026-12-14 21:18:14', 0, 0, NULL, 0),
(45, 50, NULL, '2026-11-30 06:33:59', '2026-11-30 14:42:04', 0, 0, NULL, 0);

-- --------------------------------------------------------

--
-- Structure for view `user_profile`
--
DROP TABLE IF EXISTS `user_profile`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `user_profile`  AS SELECT `u`.`id` AS `id`, `u`.`user_id` AS `user_id`, `u`.`first_name` AS `first_name`, `u`.`middle_name` AS `middle_name`, `u`.`last_name` AS `last_name`, `u`.`extension_name` AS `extension_name`, concat(`u`.`first_name`,case when `u`.`middle_name` is not null then concat(' ',`u`.`middle_name`) else '' end,' ',`u`.`last_name`,case when `u`.`extension_name` is not null then concat(' ',`u`.`extension_name`) else '' end) AS `full_name`, `u`.`date_of_birth` AS `date_of_birth`, `u`.`age` AS `age`, `u`.`sex` AS `sex`, `u`.`username` AS `username`, `u`.`email` AS `email`, `u`.`role` AS `role`, `u`.`created_at` AS `created_at`, `u`.`is_active` AS `is_active`, `ua`.`street` AS `street`, `ua`.`barangay` AS `barangay`, `ua`.`city_municipality` AS `city_municipality`, `ua`.`province` AS `province`, `ua`.`country` AS `country`, `ua`.`zip_code` AS `zip_code` FROM (`users` `u` left join `user_addresses` `ua` on(`u`.`id` = `ua`.`user_id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_years`
--
ALTER TABLE `academic_years`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `account_setup_tokens`
--
ALTER TABLE `account_setup_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_setup_token_hash` (`token_hash`),
  ADD KEY `idx_setup_token_user` (`user_id`),
  ADD KEY `idx_setup_token_expires` (`expires_at`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_activity_time` (`activity_time`);

--
-- Indexes for table `admin_privileges`
--
ALTER TABLE `admin_privileges`
  ADD PRIMARY KEY (`user_id`),
  ADD KEY `idx_admin_privileges_user` (`user_id`);

--
-- Indexes for table `attendance_admin_scopes_backup_20261129`
--
ALTER TABLE `attendance_admin_scopes_backup_20261129`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `attendance_concerns`
--
ALTER TABLE `attendance_concerns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_concern_record` (`record_id`),
  ADD KEY `idx_concern_student` (`student_user_id`),
  ADD KEY `idx_concern_status` (`status`),
  ADD KEY `idx_concern_created` (`created_at`);

--
-- Indexes for table `attendance_events`
--
ALTER TABLE `attendance_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_schedule_key` (`schedule_key`),
  ADD KEY `idx_event_date` (`event_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_configured_by` (`configured_by`),
  ADD KEY `idx_schedule_parent` (`parent_event_id`);

--
-- Indexes for table `attendance_event_history`
--
ALTER TABLE `attendance_event_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_event_history_event` (`event_id`),
  ADD KEY `idx_event_history_created` (`created_at`);

--
-- Indexes for table `attendance_organizations`
--
ALTER TABLE `attendance_organizations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_attendance_org_name` (`name`);

--
-- Indexes for table `attendance_organization_admins`
--
ALTER TABLE `attendance_organization_admins`
  ADD PRIMARY KEY (`user_id`,`organization_id`),
  ADD KEY `idx_attendance_org_admin_org` (`organization_id`);

--
-- Indexes for table `attendance_organization_members`
--
ALTER TABLE `attendance_organization_members`
  ADD PRIMARY KEY (`organization_id`,`user_id`),
  ADD KEY `idx_attendance_org_member_user` (`user_id`);

--
-- Indexes for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_attendance_record` (`user_id`,`rfid_uid`,`event_date`,`session`,`event_name`,`organization_name`),
  ADD UNIQUE KEY `uq_parent_student_session` (`parent_event_id`,`user_id`,`rfid_uid`,`session`),
  ADD KEY `idx_event_date` (`event_date`),
  ADD KEY `idx_rfid_uid` (`rfid_uid`),
  ADD KEY `idx_public_user_id` (`public_user_id`),
  ADD KEY `idx_sign_in_status` (`sign_in_status`),
  ADD KEY `idx_sign_out_status` (`sign_out_status`);

--
-- Indexes for table `colleges`
--
ALTER TABLE `colleges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `delete_requests`
--
ALTER TABLE `delete_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_requested_by` (`requested_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_target_type` (`target_type`);

--
-- Indexes for table `delete_request_backups`
--
ALTER TABLE `delete_request_backups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD KEY `idx_request_id` (`request_id`),
  ADD KEY `idx_target` (`target_type`,`target_id`);

--
-- Indexes for table `delete_request_proofs`
--
ALTER TABLE `delete_request_proofs`
  ADD PRIMARY KEY (`request_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `legacy_key` (`legacy_key`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `organization_id` (`organization_id`,`event_date`);

--
-- Indexes for table `event_eligible_students`
--
ALTER TABLE `event_eligible_students`
  ADD PRIMARY KEY (`event_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `event_expected_students`
--
ALTER TABLE `event_expected_students`
  ADD PRIMARY KEY (`event_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `event_registrations`
--
ALTER TABLE `event_registrations`
  ADD PRIMARY KEY (`event_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `event_target_audiences`
--
ALTER TABLE `event_target_audiences`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`,`group_number`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_login_time` (`login_time`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_recipient` (`recipient_user_id`,`is_read`,`created_at`);

--
-- Indexes for table `organizations`
--
ALTER TABLE `organizations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `seed_key` (`seed_key`),
  ADD KEY `college_id` (`college_id`),
  ADD KEY `parent_organization_id` (`parent_organization_id`),
  ADD KEY `name` (`name`),
  ADD KEY `category_id` (`category_id`,`status`);

--
-- Indexes for table `organization_academic_years`
--
ALTER TABLE `organization_academic_years`
  ADD PRIMARY KEY (`organization_id`,`academic_year_id`),
  ADD KEY `academic_year_id` (`academic_year_id`);

--
-- Indexes for table `organization_admin_assignments`
--
ALTER TABLE `organization_admin_assignments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `primary_key_active` (`primary_key_active`),
  ADD UNIQUE KEY `account_key_active` (`account_key_active`),
  ADD KEY `organization_id` (`organization_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `assigned_by` (`assigned_by`),
  ADD KEY `user_id` (`user_id`,`status`);

--
-- Indexes for table `organization_admin_requests`
--
ALTER TABLE `organization_admin_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `open_request_key` (`open_request_key`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `organization_id` (`organization_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `organization_audit_logs`
--
ALTER TABLE `organization_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `organization_id` (`organization_id`,`created_at`);

--
-- Indexes for table `organization_categories`
--
ALTER TABLE `organization_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `organization_default_audiences`
--
ALTER TABLE `organization_default_audiences`
  ADD PRIMARY KEY (`id`),
  ADD KEY `organization_id` (`organization_id`);

--
-- Indexes for table `organization_memberships`
--
ALTER TABLE `organization_memberships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `organization_id` (`organization_id`,`user_id`,`academic_year_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `organization_membership_consents`
--
ALTER TABLE `organization_membership_consents`
  ADD PRIMARY KEY (`organization_id`,`user_id`,`academic_year_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `academic_year_id` (`academic_year_id`);

--
-- Indexes for table `organization_otp_challenges`
--
ALTER TABLE `organization_otp_challenges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`purpose`);

--
-- Indexes for table `organization_rate_limits`
--
ALTER TABLE `organization_rate_limits`
  ADD PRIMARY KEY (`bucket_hash`);

--
-- Indexes for table `organization_schema_versions`
--
ALTER TABLE `organization_schema_versions`
  ADD PRIMARY KEY (`version`);

--
-- Indexes for table `organization_settings`
--
ALTER TABLE `organization_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `programs`
--
ALTER TABLE `programs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `college_id` (`college_id`);

--
-- Indexes for table `public_user_id_counters`
--
ALTER TABLE `public_user_id_counters`
  ADD PRIMARY KEY (`id_year`);

--
-- Indexes for table `rejected_registrations`
--
ALTER TABLE `rejected_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rejected_username` (`username`),
  ADD UNIQUE KEY `uq_rejected_email` (`email`),
  ADD KEY `idx_rejected_at` (`rejected_at`);

--
-- Indexes for table `rfid_device_heartbeats`
--
ALTER TABLE `rfid_device_heartbeats`
  ADD PRIMARY KEY (`device_key`);

--
-- Indexes for table `rfid_readers`
--
ALTER TABLE `rfid_readers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `organization_id` (`organization_id`);

--
-- Indexes for table `rfid_reader_assignments`
--
ALTER TABLE `rfid_reader_assignments`
  ADD PRIMARY KEY (`reader_id`),
  ADD KEY `parent_event_id` (`parent_event_id`),
  ADD KEY `assigned_by` (`assigned_by`);

--
-- Indexes for table `rfid_scan_attempts`
--
ALTER TABLE `rfid_scan_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_event_id` (`parent_event_id`,`scanned_at`);

--
-- Indexes for table `scanned_uids`
--
ALTER TABLE `scanned_uids`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_scanned_rfid` (`rfid_uid`),
  ADD KEY `idx_scanned_enrolled` (`enrolled_user_id`);

--
-- Indexes for table `school_catalog_mappings`
--
ALTER TABLE `school_catalog_mappings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `legacy_college` (`legacy_college`,`legacy_program`),
  ADD KEY `college_id` (`college_id`),
  ADD KEY `program_id` (`program_id`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `program_id` (`program_id`,`academic_year_id`,`name`),
  ADD KEY `academic_year_id` (`academic_year_id`);

--
-- Indexes for table `student_enrollments`
--
ALTER TABLE `student_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`academic_year_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `college_id` (`college_id`),
  ADD KEY `program_id` (`program_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `nstp_organization_id` (`nstp_organization_id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `superadmin_active_session`
--
ALTER TABLE `superadmin_active_session`
  ADD PRIMARY KEY (`lock_id`),
  ADD KEY `idx_sa_session_user` (`user_id`),
  ADD KEY `idx_sa_session_expires` (`expires_at`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_system_user` (`user_id`),
  ADD KEY `idx_system_logged` (`logged_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uq_institutional_id` (`institutional_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_users_full_name` (`first_name`,`last_name`),
  ADD KEY `idx_users_birth_date` (`date_of_birth`);

--
-- Indexes for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_city` (`city_municipality`),
  ADD KEY `idx_province` (`province`),
  ADD KEY `idx_addresses_location` (`city_municipality`,`province`);

--
-- Indexes for table `user_school_info`
--
ALTER TABLE `user_school_info`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_school_user` (`user_id`),
  ADD UNIQUE KEY `uq_rfid_uid` (`rfid_uid`),
  ADD KEY `idx_college` (`college`),
  ADD KEY `idx_program` (`program`);

--
-- Indexes for table `user_security_questions`
--
ALTER TABLE `user_security_questions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user` (`user_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_token` (`session_token`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_session_token` (`session_token`),
  ADD KEY `idx_expires_at` (`expires_at`),
  ADD KEY `idx_locked_until` (`locked_until`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_years`
--
ALTER TABLE `academic_years`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `account_setup_tokens`
--
ALTER TABLE `account_setup_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=802;

--
-- AUTO_INCREMENT for table `attendance_concerns`
--
ALTER TABLE `attendance_concerns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance_events`
--
ALTER TABLE `attendance_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `attendance_event_history`
--
ALTER TABLE `attendance_event_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `attendance_organizations`
--
ALTER TABLE `attendance_organizations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `colleges`
--
ALTER TABLE `colleges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `delete_requests`
--
ALTER TABLE `delete_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `delete_request_backups`
--
ALTER TABLE `delete_request_backups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `event_target_audiences`
--
ALTER TABLE `event_target_audiences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=291;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `organizations`
--
ALTER TABLE `organizations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `organization_admin_assignments`
--
ALTER TABLE `organization_admin_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `organization_admin_requests`
--
ALTER TABLE `organization_admin_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `organization_audit_logs`
--
ALTER TABLE `organization_audit_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `organization_categories`
--
ALTER TABLE `organization_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `organization_default_audiences`
--
ALTER TABLE `organization_default_audiences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `organization_memberships`
--
ALTER TABLE `organization_memberships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `organization_otp_challenges`
--
ALTER TABLE `organization_otp_challenges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `programs`
--
ALTER TABLE `programs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rejected_registrations`
--
ALTER TABLE `rejected_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rfid_readers`
--
ALTER TABLE `rfid_readers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rfid_scan_attempts`
--
ALTER TABLE `rfid_scan_attempts`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `scanned_uids`
--
ALTER TABLE `scanned_uids`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=125;

--
-- AUTO_INCREMENT for table `school_catalog_mappings`
--
ALTER TABLE `school_catalog_mappings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_enrollments`
--
ALTER TABLE `student_enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `user_addresses`
--
ALTER TABLE `user_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `user_school_info`
--
ALTER TABLE `user_school_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user_security_questions`
--
ALTER TABLE `user_security_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `account_setup_tokens`
--
ALTER TABLE `account_setup_tokens`
  ADD CONSTRAINT `fk_setup_token_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `admin_privileges`
--
ALTER TABLE `admin_privileges`
  ADD CONSTRAINT `admin_privileges_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance_organization_admins`
--
ALTER TABLE `attendance_organization_admins`
  ADD CONSTRAINT `fk_attendance_org_admin_org` FOREIGN KEY (`organization_id`) REFERENCES `attendance_organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attendance_org_admin_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance_organization_members`
--
ALTER TABLE `attendance_organization_members`
  ADD CONSTRAINT `fk_attendance_org_member_org` FOREIGN KEY (`organization_id`) REFERENCES `attendance_organizations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attendance_org_member_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  ADD CONSTRAINT `events_ibfk_2` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  ADD CONSTRAINT `events_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `events_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `event_eligible_students`
--
ALTER TABLE `event_eligible_students`
  ADD CONSTRAINT `event_eligible_students_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`),
  ADD CONSTRAINT `event_eligible_students_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `event_expected_students`
--
ALTER TABLE `event_expected_students`
  ADD CONSTRAINT `event_expected_students_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`),
  ADD CONSTRAINT `event_expected_students_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `event_registrations`
--
ALTER TABLE `event_registrations`
  ADD CONSTRAINT `event_registrations_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`),
  ADD CONSTRAINT `event_registrations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `event_target_audiences`
--
ALTER TABLE `event_target_audiences`
  ADD CONSTRAINT `event_target_audiences_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`);

--
-- Constraints for table `organizations`
--
ALTER TABLE `organizations`
  ADD CONSTRAINT `organizations_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `organization_categories` (`id`),
  ADD CONSTRAINT `organizations_ibfk_2` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`),
  ADD CONSTRAINT `organizations_ibfk_3` FOREIGN KEY (`parent_organization_id`) REFERENCES `organizations` (`id`);

--
-- Constraints for table `organization_academic_years`
--
ALTER TABLE `organization_academic_years`
  ADD CONSTRAINT `organization_academic_years_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  ADD CONSTRAINT `organization_academic_years_ibfk_2` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`);

--
-- Constraints for table `organization_admin_assignments`
--
ALTER TABLE `organization_admin_assignments`
  ADD CONSTRAINT `organization_admin_assignments_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  ADD CONSTRAINT `organization_admin_assignments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `organization_admin_assignments_ibfk_3` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  ADD CONSTRAINT `organization_admin_assignments_ibfk_4` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `organization_admin_requests`
--
ALTER TABLE `organization_admin_requests`
  ADD CONSTRAINT `organization_admin_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `organization_admin_requests_ibfk_2` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  ADD CONSTRAINT `organization_admin_requests_ibfk_3` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  ADD CONSTRAINT `organization_admin_requests_ibfk_4` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `organization_default_audiences`
--
ALTER TABLE `organization_default_audiences`
  ADD CONSTRAINT `organization_default_audiences_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`);

--
-- Constraints for table `organization_memberships`
--
ALTER TABLE `organization_memberships`
  ADD CONSTRAINT `organization_memberships_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  ADD CONSTRAINT `organization_memberships_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `organization_memberships_ibfk_3` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  ADD CONSTRAINT `organization_memberships_ibfk_4` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `organization_membership_consents`
--
ALTER TABLE `organization_membership_consents`
  ADD CONSTRAINT `organization_membership_consents_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  ADD CONSTRAINT `organization_membership_consents_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `organization_membership_consents_ibfk_3` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`);

--
-- Constraints for table `organization_otp_challenges`
--
ALTER TABLE `organization_otp_challenges`
  ADD CONSTRAINT `organization_otp_challenges_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `programs`
--
ALTER TABLE `programs`
  ADD CONSTRAINT `programs_ibfk_1` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`);

--
-- Constraints for table `rfid_readers`
--
ALTER TABLE `rfid_readers`
  ADD CONSTRAINT `rfid_readers_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`);

--
-- Constraints for table `rfid_reader_assignments`
--
ALTER TABLE `rfid_reader_assignments`
  ADD CONSTRAINT `rfid_reader_assignments_ibfk_1` FOREIGN KEY (`reader_id`) REFERENCES `rfid_readers` (`id`),
  ADD CONSTRAINT `rfid_reader_assignments_ibfk_2` FOREIGN KEY (`parent_event_id`) REFERENCES `events` (`id`),
  ADD CONSTRAINT `rfid_reader_assignments_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `school_catalog_mappings`
--
ALTER TABLE `school_catalog_mappings`
  ADD CONSTRAINT `school_catalog_mappings_ibfk_1` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`),
  ADD CONSTRAINT `school_catalog_mappings_ibfk_2` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`);

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `sections_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`),
  ADD CONSTRAINT `sections_ibfk_2` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`);

--
-- Constraints for table `student_enrollments`
--
ALTER TABLE `student_enrollments`
  ADD CONSTRAINT `student_enrollments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `student_enrollments_ibfk_2` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  ADD CONSTRAINT `student_enrollments_ibfk_3` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`),
  ADD CONSTRAINT `student_enrollments_ibfk_4` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`),
  ADD CONSTRAINT `student_enrollments_ibfk_5` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`),
  ADD CONSTRAINT `student_enrollments_ibfk_6` FOREIGN KEY (`nstp_organization_id`) REFERENCES `organizations` (`id`),
  ADD CONSTRAINT `student_enrollments_ibfk_7` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD CONSTRAINT `user_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_security_questions`
--
ALTER TABLE `user_security_questions`
  ADD CONSTRAINT `user_security_questions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
