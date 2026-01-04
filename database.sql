-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 31, 2025 at 03:09 PM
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
-- Database: `nqt_comics`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` varchar(50) DEFAULT NULL,
  `target_id` int(10) UNSIGNED DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chapters`
--

CREATE TABLE `chapters` (
  `id` int(10) UNSIGNED NOT NULL,
  `manga_id` int(10) UNSIGNED NOT NULL,
  `chapter_number` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `is_vip` tinyint(1) NOT NULL DEFAULT 0,
  `price` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `views_total` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `scheduled_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chapters`
--

INSERT INTO `chapters` (`id`, `manga_id`, `chapter_number`, `title`, `is_published`, `is_vip`, `price`, `views_total`, `created_at`, `scheduled_at`, `updated_at`) VALUES
(33, 35, 1, 'Aishiteru, Uso Dakedo', 1, 0, 0, 0, '2025-12-18 20:38:37', NULL, '2025-12-18 20:39:37'),
(34, 35, 2, 'Majou wa Geboku ni Koi wo Suru', 1, 0, 0, 0, '2025-12-18 20:41:29', NULL, '2025-12-18 20:42:11'),
(35, 36, 1, 'Ch.0001', 1, 0, 0, 0, '2025-12-18 21:04:31', NULL, '2025-12-19 22:42:07'),
(36, 36, 2, 'Ch.0002', 1, 0, 0, 0, '2025-12-18 21:09:43', NULL, '2025-12-19 22:45:07'),
(37, 36, 3, 'Ch.0003', 1, 0, 0, 0, '2025-12-18 21:32:00', NULL, '2025-12-19 22:46:02'),
(38, 36, 4, 'Ch.0004', 1, 0, 0, 0, '2025-12-18 21:34:53', NULL, '2025-12-18 21:37:00'),
(39, 36, 5, 'Ch.0005', 1, 0, 0, 0, '2025-12-18 21:37:35', NULL, '2025-12-19 22:47:53'),
(40, 37, 1, 'Uzumaki Boruto!!', 1, 0, 0, 0, '2025-12-19 00:16:05', NULL, '2025-12-19 00:17:32'),
(41, 37, 2, 'Training Begins!!', 1, 0, 0, 0, '2025-12-19 00:19:39', NULL, '2025-12-19 00:20:09'),
(42, 37, 3, 'The Chunin Exam Begins!!', 1, 0, 0, 0, '2025-12-19 00:22:08', NULL, '2025-12-19 00:22:39'),
(44, 37, 4, 'You Damn Geezer...!!', 1, 0, 0, 0, '2025-12-19 00:24:35', NULL, '2025-12-19 00:24:35'),
(45, 37, 5, 'Momoshiki and Kinshiki!!', 1, 0, 0, 0, '2025-12-19 00:25:34', NULL, '2025-12-19 00:27:42'),
(46, 37, 6, 'Loser', 1, 0, 0, 0, '2025-12-19 00:28:44', NULL, '2025-12-19 00:29:11'),
(47, 37, 7, 'Clash...!!', 1, 0, 0, 0, '2025-12-19 00:31:10', NULL, '2025-12-19 00:31:41'),
(48, 37, 8, 'You Must Act', 1, 0, 0, 0, '2025-12-19 00:32:02', NULL, '2025-12-19 00:32:27'),
(49, 37, 9, 'You\'re Just Like', 1, 0, 0, 0, '2025-12-19 00:32:45', NULL, '2025-12-19 00:33:10'),
(50, 37, 10, 'My Story...!!', 1, 0, 0, 0, '2025-12-19 00:33:30', NULL, '2025-12-19 00:33:57'),
(51, 38, 1, 'Day of the Departure', 1, 0, 0, 0, '2025-12-19 20:45:01', NULL, '2025-12-19 20:45:28'),
(52, 38, 2, 'In the Tempest', 1, 0, 0, 0, '2025-12-19 20:45:59', NULL, '2025-12-19 20:48:53'),
(53, 38, 3, 'Final Choice', 1, 0, 0, 0, '2025-12-19 20:49:16', NULL, '2025-12-19 20:49:29'),
(54, 38, 4, 'The Monstrous Rat-Fox', 1, 0, 0, 0, '2025-12-19 20:50:05', NULL, '2025-12-19 20:50:26'),
(55, 38, 5, '1st Round The Trial Begins[1]', 1, 0, 0, 0, '2025-12-19 20:51:24', NULL, '2025-12-19 20:51:24'),
(56, 38, 6, '1st Round The Trial Begins[2]', 1, 0, 0, 0, '2025-12-19 20:52:02', NULL, '2025-12-19 20:52:02'),
(57, 38, 7, 'To Each One His Reasons', 1, 0, 0, 0, '2025-12-19 20:52:32', NULL, '2025-12-19 20:52:32'),
(58, 38, 8, 'One More Adversary', 1, 0, 0, 0, '2025-12-19 20:52:58', NULL, '2025-12-19 20:53:17'),
(59, 38, 9, 'Battle In The Mist', 1, 0, 0, 0, '2025-12-19 20:53:39', NULL, '2025-12-19 20:53:54'),
(60, 38, 10, 'A Test Unaccounted For', 1, 0, 0, 0, '2025-12-19 20:54:13', NULL, '2025-12-19 20:54:31'),
(61, 38, 11, 'An Obvious Result', 1, 0, 0, 0, '2025-12-19 20:54:54', NULL, '2025-12-19 20:54:54'),
(62, 38, 12, 'The President\'s Visit', 1, 0, 0, 0, '2025-12-19 20:55:29', NULL, '2025-12-19 20:55:45'),
(63, 38, 13, 'A Game at Midnight Part 1', 1, 0, 0, 0, '2025-12-19 20:56:01', NULL, '2025-12-19 20:56:30'),
(64, 38, 14, 'A Game at Midnight Part 2', 1, 0, 0, 0, '2025-12-19 20:57:02', NULL, '2025-12-19 20:57:16'),
(65, 38, 15, 'The Way the Majority Decides', 1, 0, 0, 0, '2025-12-19 20:57:44', NULL, '2025-12-19 20:58:54'),
(66, 39, 1, 'Chapter 1', 1, 0, 0, 0, '2025-12-19 21:04:36', NULL, '2025-12-19 21:13:31'),
(67, 39, 2, 'Chapter 2', 1, 0, 0, 0, '2025-12-19 21:05:46', NULL, '2025-12-19 21:13:41'),
(68, 39, 3, 'Chapter 3', 1, 0, 0, 0, '2025-12-19 21:06:29', NULL, '2025-12-19 21:09:17'),
(69, 39, 4, 'Chapter 4', 1, 0, 0, 0, '2025-12-19 21:10:01', NULL, '2025-12-19 21:10:29'),
(70, 39, 5, 'Chapter 5', 1, 0, 0, 0, '2025-12-19 21:10:44', NULL, '2025-12-19 21:11:09'),
(71, 39, 6, 'Chapter 6', 1, 0, 0, 0, '2025-12-19 21:11:22', NULL, '2025-12-19 21:11:22'),
(72, 39, 7, 'Chapter 7', 1, 1, 2000, 0, '2025-12-19 21:14:05', NULL, '2025-12-20 21:29:46'),
(73, 39, 8, 'Chapter 8', 1, 1, 2000, 0, '2025-12-19 21:19:07', NULL, '2025-12-20 21:30:01'),
(74, 39, 9, 'Chapter 9', 1, 1, 2000, 0, '2025-12-19 21:19:44', NULL, '2025-12-20 21:30:10'),
(75, 39, 10, 'Chapter 10', 1, 1, 2000, 0, '2025-12-19 21:22:56', NULL, '2025-12-20 21:30:23'),
(76, 40, 1, 'Chapter 1', 1, 0, 0, 0, '2025-12-19 21:49:47', NULL, '2025-12-19 21:50:23'),
(77, 40, 2, 'Chapter 2', 1, 0, 0, 0, '2025-12-19 21:50:35', NULL, '2025-12-19 21:50:35'),
(78, 40, 3, 'Chapter 3', 1, 0, 0, 0, '2025-12-19 21:50:59', NULL, '2025-12-19 21:51:19'),
(79, 40, 4, 'Chapter 4', 1, 0, 0, 0, '2025-12-19 21:51:25', NULL, '2025-12-19 21:55:04'),
(80, 40, 5, 'Chapter 5', 1, 0, 0, 0, '2025-12-19 21:52:30', NULL, '2025-12-19 21:55:14'),
(81, 40, 6, 'Chapter 6', 1, 0, 0, 0, '2025-12-19 21:53:12', NULL, '2025-12-19 21:54:02'),
(82, 40, 7, 'Chapter 7', 1, 0, 0, 0, '2025-12-19 21:54:16', NULL, '2025-12-19 21:54:16'),
(83, 40, 8, 'Chapter 8', 1, 0, 0, 0, '2025-12-19 21:55:21', NULL, '2025-12-19 21:55:21'),
(84, 40, 9, 'Chapter 9', 1, 0, 0, 0, '2025-12-19 21:55:53', NULL, '2025-12-19 21:55:53'),
(85, 40, 10, 'Chapter 10', 1, 0, 0, 0, '2025-12-19 21:56:18', NULL, '2025-12-19 21:56:18'),
(86, 41, 1, 'Chapter 1', 1, 0, 0, 0, '2025-12-19 22:11:21', NULL, '2025-12-19 22:11:35'),
(87, 41, 2, 'Chapter 2', 1, 0, 0, 0, '2025-12-19 22:11:50', NULL, '2025-12-19 22:11:50'),
(88, 41, 3, 'Chapter 3', 1, 0, 0, 0, '2025-12-19 22:12:22', NULL, '2025-12-19 22:12:22'),
(89, 41, 4, 'Chapter 4', 1, 0, 0, 0, '2025-12-19 22:12:43', NULL, '2025-12-19 22:13:01'),
(90, 41, 5, 'Chapter 5', 1, 0, 0, 0, '2025-12-19 22:13:08', NULL, '2025-12-19 22:13:08'),
(91, 41, 6, 'Chapter 6', 1, 0, 0, 0, '2025-12-19 22:13:44', NULL, '2025-12-19 22:13:44'),
(92, 41, 7, 'Chapter 7', 1, 0, 0, 0, '2025-12-19 22:14:12', NULL, '2025-12-19 22:14:35'),
(93, 41, 8, 'Chapter 8', 1, 0, 0, 0, '2025-12-19 22:14:42', NULL, '2025-12-19 22:14:42'),
(94, 41, 9, 'Chapter 9', 1, 0, 0, 0, '2025-12-19 22:15:01', NULL, '2025-12-19 22:15:01'),
(95, 41, 10, 'Chapter 10', 1, 0, 0, 0, '2025-12-19 22:15:22', NULL, '2025-12-19 22:15:22'),
(96, 41, 11, 'Chapter 11', 1, 0, 0, 0, '2025-12-19 22:15:39', NULL, '2025-12-19 22:15:39'),
(97, 42, 1, 'Chapter 1', 1, 0, 0, 0, '2025-12-19 22:25:46', NULL, '2025-12-19 22:35:34'),
(98, 42, 2, 'Chapter 2', 1, 0, 0, 0, '2025-12-19 22:35:41', NULL, '2025-12-19 22:35:57'),
(99, 42, 3, 'Chapter 3', 1, 0, 0, 0, '2025-12-19 22:36:04', NULL, '2025-12-19 22:36:20'),
(100, 42, 4, 'Chapter 4', 1, 0, 0, 0, '2025-12-19 22:36:28', NULL, '2025-12-19 22:36:28'),
(101, 42, 5, 'Chapter 5', 1, 0, 0, 0, '2025-12-19 22:36:47', NULL, '2025-12-19 22:36:47'),
(102, 42, 6, 'Chapter 6', 1, 0, 0, 0, '2025-12-19 22:37:08', NULL, '2025-12-19 22:37:08'),
(103, 42, 7, 'Chapter 7', 1, 0, 0, 0, '2025-12-19 22:37:30', NULL, '2025-12-19 22:37:30'),
(104, 42, 8, 'Chapter 8', 1, 0, 0, 0, '2025-12-19 22:37:49', NULL, '2025-12-19 22:37:49'),
(105, 42, 9, 'Chapter 9', 1, 0, 0, 0, '2025-12-19 22:38:13', NULL, '2025-12-19 22:38:13'),
(106, 42, 10, 'Chapter 10', 1, 0, 0, 0, '2025-12-19 22:38:38', NULL, '2025-12-19 22:38:38'),
(107, 36, 6, 'Chapter 6', 1, 0, 0, 0, '2025-12-19 22:48:03', NULL, '2025-12-19 22:48:03'),
(108, 36, 7, 'Chapter 7', 1, 0, 0, 0, '2025-12-19 22:48:27', NULL, '2025-12-19 22:48:27'),
(109, 36, 8, 'Chapter 8', 1, 1, 1000, 0, '2025-12-19 22:48:45', NULL, '2025-12-20 21:09:41'),
(110, 36, 9, 'Chapter 9', 1, 1, 1000, 0, '2025-12-19 22:49:25', NULL, '2025-12-20 21:13:37'),
(111, 36, 10, 'Chapter 10', 1, 1, 1000, 0, '2025-12-19 22:49:45', NULL, '2025-12-20 20:50:54'),
(112, 43, 1, 'Chapter 1', 1, 0, 0, 0, '2025-12-19 22:56:07', NULL, '2025-12-19 22:56:51'),
(113, 43, 2, 'Chapter 2', 1, 0, 0, 0, '2025-12-19 22:57:02', NULL, '2025-12-19 22:57:02'),
(114, 43, 3, 'Chapter 3', 1, 0, 0, 0, '2025-12-19 22:57:27', NULL, '2025-12-19 22:57:27'),
(115, 43, 4, 'Chapter 4', 1, 0, 0, 0, '2025-12-19 22:58:06', NULL, '2025-12-19 22:58:06'),
(116, 43, 5, 'Chapter 5', 1, 0, 0, 0, '2025-12-19 22:58:38', NULL, '2025-12-19 22:58:38'),
(117, 43, 6, 'Chapter 6', 1, 0, 0, 0, '2025-12-19 22:58:58', NULL, '2025-12-19 22:58:58'),
(118, 43, 7, 'Chapter 7', 1, 0, 0, 0, '2025-12-19 22:59:19', NULL, '2025-12-19 22:59:19'),
(119, 43, 8, 'Chapter 8', 1, 0, 0, 0, '2025-12-19 22:59:39', NULL, '2025-12-19 22:59:39'),
(120, 43, 9, 'Chapter 9', 1, 0, 0, 0, '2025-12-19 23:00:00', NULL, '2025-12-19 23:00:00'),
(121, 43, 10, 'Chapter 10', 1, 0, 0, 0, '2025-12-19 23:00:26', NULL, '2025-12-19 23:00:26'),
(122, 43, 11, 'Chapter 11', 1, 0, 0, 0, '2025-12-19 23:00:54', NULL, '2025-12-19 23:00:54'),
(123, 44, 1, 'Chapter 1', 1, 0, 0, 0, '2025-12-19 23:06:38', NULL, '2025-12-19 23:06:38'),
(124, 44, 2, 'Chapter 2', 1, 0, 0, 0, '2025-12-19 23:07:15', NULL, '2025-12-19 23:07:15'),
(125, 44, 3, 'Chapter 3', 1, 0, 0, 0, '2025-12-19 23:07:45', NULL, '2025-12-19 23:07:45'),
(126, 44, 4, 'Chapter 4', 1, 0, 0, 0, '2025-12-19 23:08:02', NULL, '2025-12-19 23:08:02'),
(127, 44, 5, 'Chapter 5', 1, 0, 0, 0, '2025-12-19 23:08:24', NULL, '2025-12-19 23:08:24'),
(128, 44, 6, 'Chapter 6', 1, 0, 0, 0, '2025-12-19 23:08:45', NULL, '2025-12-19 23:08:45'),
(129, 44, 7, 'Chapter 7', 1, 0, 0, 0, '2025-12-19 23:09:12', NULL, '2025-12-19 23:09:12'),
(130, 44, 8, 'Chapter 8', 1, 0, 0, 0, '2025-12-19 23:09:31', NULL, '2025-12-19 23:09:31'),
(131, 44, 9, 'Chapter 9', 1, 0, 0, 0, '2025-12-19 23:09:53', NULL, '2025-12-19 23:09:53'),
(132, 44, 10, 'Chapter 10', 1, 0, 0, 0, '2025-12-19 23:10:14', NULL, '2025-12-19 23:10:14'),
(133, 45, 1, 'Chapter 1', 1, 0, 0, 0, '2025-12-19 23:37:45', NULL, '2025-12-19 23:38:13'),
(134, 45, 2, 'Chapter 2', 1, 0, 0, 0, '2025-12-19 23:38:40', NULL, '2025-12-19 23:38:40'),
(135, 45, 3, 'Chapter 3', 1, 0, 0, 0, '2025-12-19 23:38:56', NULL, '2025-12-19 23:38:56'),
(136, 45, 4, 'Chapter 4', 1, 0, 0, 0, '2025-12-19 23:39:21', NULL, '2025-12-19 23:39:44'),
(137, 45, 5, 'Chapter 5', 1, 0, 0, 0, '2025-12-19 23:39:51', NULL, '2025-12-19 23:40:30'),
(138, 45, 6, 'Chapter 6', 1, 0, 0, 0, '2025-12-19 23:40:45', NULL, '2025-12-19 23:40:45'),
(139, 45, 7, 'Chapter 7', 1, 0, 0, 0, '2025-12-19 23:41:07', NULL, '2025-12-19 23:41:07'),
(140, 45, 8, 'Chapter 8', 1, 0, 0, 0, '2025-12-19 23:44:20', NULL, '2025-12-19 23:44:36'),
(141, 45, 9, 'Chapter 9', 1, 0, 0, 0, '2025-12-19 23:44:44', NULL, '2025-12-19 23:44:44'),
(142, 45, 10, 'Chapter 10', 1, 0, 0, 0, '2025-12-19 23:46:35', NULL, '2025-12-19 23:46:35'),
(143, 45, 11, 'Chapter 11', 1, 0, 0, 0, '2025-12-19 23:47:11', NULL, '2025-12-19 23:47:11'),
(144, 45, 12, 'Chapter 12', 1, 0, 0, 0, '2025-12-19 23:47:33', NULL, '2025-12-19 23:47:33'),
(145, 46, 1, 'Chapter 1', 1, 0, 0, 0, '2025-12-19 23:54:56', NULL, '2025-12-19 23:54:56'),
(146, 46, 2, 'Chapter 2', 1, 0, 0, 0, '2025-12-19 23:55:32', NULL, '2025-12-19 23:56:03'),
(147, 46, 3, 'Chapter 3', 1, 0, 0, 0, '2025-12-19 23:56:09', NULL, '2025-12-19 23:57:41'),
(148, 46, 4, 'Chapter 4', 1, 0, 0, 0, '2025-12-19 23:57:47', NULL, '2025-12-19 23:57:47'),
(149, 46, 5, 'Chapter 5', 1, 0, 0, 0, '2025-12-19 23:58:05', NULL, '2025-12-19 23:58:05'),
(150, 46, 6, 'Chapter 6', 1, 0, 0, 0, '2025-12-19 23:58:20', NULL, '2025-12-19 23:58:20'),
(151, 46, 7, 'Chapter 7', 1, 0, 0, 0, '2025-12-19 23:58:37', NULL, '2025-12-19 23:58:37'),
(152, 46, 8, 'Chapter 8', 1, 0, 0, 0, '2025-12-19 23:59:10', NULL, '2025-12-19 23:59:10'),
(153, 46, 9, 'Chapter 9', 1, 0, 0, 0, '2025-12-19 23:59:28', NULL, '2025-12-19 23:59:28'),
(154, 46, 10, 'Chapter 10', 1, 0, 0, 0, '2025-12-19 23:59:46', NULL, '2025-12-19 23:59:46');

-- --------------------------------------------------------

--
-- Table structure for table `chapter_unlocks`
--

CREATE TABLE `chapter_unlocks` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `manga_id` int(10) UNSIGNED NOT NULL,
  `chapter_id` int(10) UNSIGNED NOT NULL,
  `price` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chapter_unlocks`
--

INSERT INTO `chapter_unlocks` (`id`, `user_id`, `manga_id`, `chapter_id`, `price`, `created_at`) VALUES
(7, 6, 39, 72, 2000, '2025-12-20 21:37:41'),
(8, 6, 36, 109, 1000, '2025-12-21 23:05:26'),
(9, 6, 36, 110, 1000, '2025-12-21 23:05:37');

-- --------------------------------------------------------

--
-- Table structure for table `chapter_views`
--

CREATE TABLE `chapter_views` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `manga_id` int(10) UNSIGNED NOT NULL,
  `chapter_id` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chapter_views`
--

INSERT INTO `chapter_views` (`id`, `user_id`, `manga_id`, `chapter_id`, `created_at`) VALUES
(1, 6, 43, 112, '2025-12-21 22:48:53'),
(2, 6, 46, 145, '2025-12-21 22:51:14'),
(3, 6, 46, 146, '2025-12-21 22:51:17'),
(4, 6, 46, 147, '2025-12-21 22:51:17'),
(5, 6, 46, 148, '2025-12-21 22:51:17'),
(6, 6, 46, 149, '2025-12-21 22:51:17'),
(7, 6, 46, 150, '2025-12-21 22:51:18'),
(8, 6, 46, 151, '2025-12-21 22:51:18'),
(9, 6, 46, 152, '2025-12-21 22:51:18'),
(10, 6, 36, 109, '2025-12-21 23:05:29'),
(11, 6, 36, 110, '2025-12-21 23:05:37'),
(12, 6, 38, 51, '2025-12-21 23:15:11'),
(13, 6, 38, 52, '2025-12-21 23:15:15'),
(14, 6, 38, 53, '2025-12-21 23:15:16'),
(15, 6, 38, 54, '2025-12-21 23:15:16'),
(16, 6, 38, 55, '2025-12-21 23:15:16'),
(17, 6, 38, 56, '2025-12-21 23:15:16'),
(18, 6, 38, 57, '2025-12-21 23:15:17'),
(19, 6, 38, 58, '2025-12-21 23:15:17'),
(20, 6, 38, 59, '2025-12-21 23:15:18'),
(21, 6, 38, 60, '2025-12-21 23:15:18'),
(22, 6, 38, 61, '2025-12-21 23:15:18'),
(23, 6, 38, 62, '2025-12-21 23:15:18'),
(24, 6, 38, 63, '2025-12-21 23:15:19'),
(25, 6, 38, 64, '2025-12-21 23:15:19'),
(26, 6, 38, 65, '2025-12-21 23:15:20'),
(27, 6, 41, 86, '2025-12-21 23:35:23'),
(28, 6, 41, 87, '2025-12-21 23:35:24'),
(29, 6, 41, 88, '2025-12-21 23:35:25'),
(30, 6, 41, 89, '2025-12-21 23:35:25'),
(31, 6, 41, 90, '2025-12-21 23:35:25'),
(32, 6, 41, 91, '2025-12-21 23:35:26'),
(33, 6, 41, 92, '2025-12-21 23:35:26'),
(34, 6, 41, 93, '2025-12-21 23:35:26'),
(35, 6, 41, 94, '2025-12-21 23:35:27'),
(36, 6, 41, 95, '2025-12-21 23:35:27'),
(37, 6, 41, 96, '2025-12-21 23:35:28'),
(38, 6, 35, 33, '2025-12-22 00:15:22'),
(39, 6, 35, 34, '2025-12-22 00:15:23'),
(40, 7, 38, 62, '2025-12-22 20:00:41'),
(41, 7, 41, 96, '2025-12-22 20:03:10'),
(42, 7, 38, 65, '2025-12-22 20:24:02'),
(43, 7, 38, 60, '2025-12-22 20:24:10'),
(44, 7, 38, 59, '2025-12-22 20:24:41'),
(45, 7, 38, 58, '2025-12-22 20:25:25'),
(46, 7, 38, 51, '2025-12-22 20:25:30'),
(47, 7, 41, 88, '2025-12-22 20:25:44'),
(48, 7, 41, 86, '2025-12-22 20:25:54'),
(49, 7, 46, 145, '2025-12-22 20:26:11'),
(50, 7, 46, 146, '2025-12-22 20:26:13'),
(51, 7, 46, 147, '2025-12-22 20:26:14'),
(52, 7, 46, 148, '2025-12-22 20:26:14'),
(53, 7, 46, 149, '2025-12-22 20:26:14'),
(54, 7, 46, 150, '2025-12-22 20:26:15'),
(55, 7, 46, 151, '2025-12-22 20:26:15'),
(56, 7, 46, 152, '2025-12-22 20:26:15'),
(57, 7, 46, 153, '2025-12-22 20:26:16'),
(58, 7, 46, 154, '2025-12-22 20:26:16'),
(59, 6, 38, 59, '2025-12-22 20:27:02'),
(60, 6, 38, 51, '2025-12-22 20:27:11'),
(61, 6, 38, 52, '2025-12-22 20:28:23'),
(62, 6, 38, 53, '2025-12-22 20:28:23'),
(63, 6, 38, 54, '2025-12-22 20:28:23'),
(64, 6, 38, 55, '2025-12-22 20:28:24'),
(65, 6, 38, 56, '2025-12-22 20:28:24'),
(66, 6, 38, 57, '2025-12-22 20:28:24'),
(67, 6, 38, 58, '2025-12-22 20:28:25'),
(68, 6, 38, 60, '2025-12-22 20:28:25'),
(69, 6, 38, 61, '2025-12-22 20:28:26'),
(70, 6, 38, 62, '2025-12-22 20:28:26'),
(71, 6, 38, 63, '2025-12-22 20:28:26'),
(72, 6, 38, 64, '2025-12-22 20:28:27'),
(73, 6, 38, 65, '2025-12-22 20:28:27'),
(74, 6, 46, 145, '2025-12-22 20:28:44'),
(75, 6, 46, 146, '2025-12-22 20:28:46'),
(76, 6, 46, 147, '2025-12-22 20:28:46'),
(77, 6, 46, 148, '2025-12-22 20:28:46'),
(78, 6, 46, 149, '2025-12-22 20:28:47'),
(79, 6, 46, 150, '2025-12-22 20:28:47'),
(80, 6, 46, 151, '2025-12-22 20:28:47'),
(81, 6, 46, 152, '2025-12-22 20:28:47'),
(82, 6, 46, 153, '2025-12-22 20:28:47'),
(83, 6, 46, 154, '2025-12-22 20:28:48'),
(84, 7, 38, 52, '2025-12-22 20:29:49'),
(85, 7, 38, 53, '2025-12-22 20:29:49'),
(86, 7, 38, 54, '2025-12-22 20:29:49'),
(87, 7, 38, 55, '2025-12-22 20:29:50'),
(88, 7, 38, 56, '2025-12-22 20:29:50'),
(89, 7, 38, 57, '2025-12-22 20:29:50'),
(90, 7, 38, 61, '2025-12-22 20:29:52'),
(91, 7, 38, 62, '2025-12-22 20:29:52'),
(92, 7, 38, 63, '2025-12-22 20:29:52'),
(93, 7, 38, 64, '2025-12-22 20:29:53'),
(94, 7, 38, 51, '2025-12-22 20:34:46'),
(95, 7, 38, 53, '2025-12-22 20:34:55'),
(96, 7, 38, 65, '2025-12-22 20:35:11'),
(97, 7, 38, 52, '2025-12-22 20:36:42'),
(98, 7, 38, 54, '2025-12-22 20:36:42'),
(99, 7, 38, 55, '2025-12-22 20:36:43'),
(100, 7, 38, 56, '2025-12-22 20:36:43'),
(101, 7, 38, 57, '2025-12-22 20:36:43'),
(102, 7, 38, 58, '2025-12-22 20:36:44'),
(103, 7, 38, 59, '2025-12-22 20:36:44'),
(104, 7, 38, 60, '2025-12-22 20:36:44'),
(105, 7, 38, 61, '2025-12-22 20:36:45'),
(106, 7, 38, 62, '2025-12-22 20:36:45'),
(107, 7, 38, 63, '2025-12-22 20:36:45'),
(108, 7, 38, 64, '2025-12-22 20:36:46'),
(109, 6, 38, 51, '2025-12-22 20:38:33'),
(110, 6, 38, 52, '2025-12-22 20:38:35'),
(111, 6, 38, 53, '2025-12-22 20:38:35'),
(112, 6, 38, 54, '2025-12-22 20:38:35'),
(113, 6, 38, 55, '2025-12-22 20:38:36'),
(114, 6, 38, 56, '2025-12-22 20:38:36'),
(115, 6, 38, 57, '2025-12-22 20:38:36'),
(116, 6, 38, 58, '2025-12-22 20:38:37'),
(117, 6, 38, 59, '2025-12-22 20:38:37'),
(118, 6, 38, 60, '2025-12-22 20:38:37'),
(119, 6, 38, 61, '2025-12-22 20:38:37'),
(120, 6, 38, 62, '2025-12-22 20:38:38'),
(121, 6, 38, 63, '2025-12-22 20:38:38'),
(122, 6, 38, 64, '2025-12-22 20:38:38'),
(123, 6, 38, 65, '2025-12-22 20:38:39'),
(124, 6, 40, 76, '2025-12-22 20:41:17'),
(125, 6, 38, 64, '2025-12-22 20:46:34'),
(126, 6, 38, 51, '2025-12-22 21:05:37'),
(127, 6, 38, 52, '2025-12-22 21:05:41'),
(128, 6, 38, 53, '2025-12-22 21:05:41'),
(129, 6, 38, 54, '2025-12-22 21:05:41'),
(130, 6, 38, 55, '2025-12-22 21:05:41'),
(131, 6, 38, 56, '2025-12-22 21:05:41'),
(132, 6, 38, 57, '2025-12-22 21:05:41'),
(133, 6, 38, 58, '2025-12-22 21:05:42'),
(134, 6, 38, 59, '2025-12-22 21:05:42'),
(135, 6, 38, 60, '2025-12-22 21:05:42'),
(136, 6, 38, 61, '2025-12-22 21:05:42'),
(137, 6, 38, 62, '2025-12-22 21:05:42'),
(138, 6, 38, 63, '2025-12-22 21:05:43'),
(139, 6, 38, 64, '2025-12-22 21:05:43'),
(140, 6, 38, 65, '2025-12-22 21:05:43'),
(141, 6, 38, 65, '2025-12-22 21:26:14'),
(142, 6, 41, 96, '2025-12-22 21:28:18'),
(143, 6, 41, 86, '2025-12-22 21:33:04'),
(144, 6, 41, 88, '2025-12-22 21:33:06'),
(145, 6, 41, 87, '2025-12-22 21:33:14'),
(146, 6, 41, 89, '2025-12-22 21:33:15'),
(147, 6, 41, 90, '2025-12-22 21:33:15'),
(148, 6, 41, 91, '2025-12-22 21:33:16'),
(149, 6, 36, 110, '2025-12-22 22:41:30'),
(150, 6, 36, 39, '2025-12-31 20:24:01');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `manga_id` int(10) UNSIGNED NOT NULL,
  `chapter_id` int(10) UNSIGNED NOT NULL,
  `content` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `manga_id` int(10) UNSIGNED NOT NULL,
  `amount` int(10) UNSIGNED NOT NULL,
  `method` enum('wallet','bank') NOT NULL DEFAULT 'wallet',
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `follows`
--

CREATE TABLE `follows` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `manga_id` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `follows`
--

INSERT INTO `follows` (`id`, `user_id`, `manga_id`, `created_at`) VALUES
(46, 6, 46, '2025-12-22 21:27:36'),
(51, 6, 41, '2025-12-22 21:29:37'),
(52, 6, 38, '2025-12-22 21:39:22');

-- --------------------------------------------------------

--
-- Table structure for table `genres`
--

CREATE TABLE `genres` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `slug` varchar(191) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `genres`
--

INSERT INTO `genres` (`id`, `name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Action', 'action', 'Hành động, chiến đấu.', '2025-12-09 20:09:01', '2025-12-09 20:09:01'),
(2, 'Romance', 'romance', 'Tình cảm, lãng mạn.', '2025-12-09 20:09:01', '2025-12-09 20:09:01'),
(3, 'Comedy', 'comedy', 'Hài hước, giải trí.', '2025-12-09 20:09:01', '2025-12-09 20:09:01'),
(4, 'Fantasy', 'fantasy', 'Thế giới phép thuật.', '2025-12-09 20:09:01', '2025-12-09 20:09:01'),
(5, 'School Life', 'school-life', 'Đời sống học đường.', '2025-12-09 20:09:01', '2025-12-09 20:09:01'),
(6, 'Manhwa', 'manhwa', 'Truyện tranh Hàn Quốc.', '2025-12-09 20:09:01', '2025-12-09 20:09:01');

-- --------------------------------------------------------

--
-- Table structure for table `mangas`
--

CREATE TABLE `mangas` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `cover` varchar(255) DEFAULT NULL,
  `author` varchar(191) DEFAULT NULL,
  `translator_group` varchar(191) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `cover_url` varchar(255) DEFAULT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'manga',
  `status` varchar(50) NOT NULL DEFAULT 'ongoing',
  `is_hot` tinyint(1) NOT NULL DEFAULT 0,
  `views_total` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `rating_avg` decimal(3,1) NOT NULL DEFAULT 0.0,
  `rating_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `views_week` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mangas`
--

INSERT INTO `mangas` (`id`, `title`, `slug`, `cover`, `author`, `translator_group`, `description`, `cover_url`, `type`, `status`, `is_hot`, `views_total`, `rating_avg`, `rating_count`, `views_week`, `created_at`, `updated_at`) VALUES
(35, 'I lied about loving you', 'i-lied-about-loving-you', 'uploads/covers/i-lied-about-loving-you-20251218145018-18f1ff8f.png', 'Miko mitsuki', 'R&E studio', 'Câu chuyện xoay quanh một cô gái nghiêm túc rơi vào lưới tình với một chàng trai dối trá, lăng nhăng, và tồi tệ, mặc dù cô biết rõ tính các của anh ta', NULL, 'manga', 'ongoing', 0, 0, 0.0, 0, 0, '2025-12-18 20:37:27', '2025-12-22 00:10:52'),
(36, 'Jujutsu kaisen', 'jujutsu-kaisen', 'uploads/covers/jujutsu-kaisen-20251218150339-36a47a40.png', 'Gege Akutami', 'R&E studio', 'Câu chuyện xoay quanh Itadori Yuji, một nam sinh trung học có thể chất phi thường. Cuộc sống của cậu thay đổi hoàn toàn sau khi nuốt phải một ngón tay bị phong ấn của Ryomen Sukuna – \"Vua của các lời nguyền\" – để cứu bạn bè.', NULL, 'manga', 'ongoing', 1, 2, 4.0, 1, 0, '2025-12-18 21:03:39', '2025-12-31 20:24:01'),
(37, 'Boruto: Naruto next Generations', 'boruto-naruto-next-generations', 'uploads/covers/boruto-naruto-next-generations-20251218181459-f2761a4c.jpg', 'Masashi Kishimoto', 'R&E studio', 'Uzumaki Boruto là nhân vật chính của series manga/anime cùng tên, con trai của Naruto và Hinata, một thần đồng nhẫn giả đầy tài năng, thông minh, nghịch ngợm nhưng cuối cùng học cách tôn trọng cha mình, từ bỏ giấc mơ trở thành Hokage để theo con đường hỗ trợ làng như Sasuke, với sức mạnh đặc biệt từ con mắt Jōgan và ấn Karma, hướng tới trở thành một nhẫn giả mạnh mẽ nhưng khác biệt.', NULL, 'manga', 'ongoing', 1, 0, 0.0, 0, 0, '2025-12-19 00:14:59', '2025-12-21 21:00:55'),
(38, 'Hunter x Hunter', 'hunter-x-hunter', 'uploads/covers/hunter-x-hunter-20251219144248-1bdd6c2b.jpeg', 'Yoshihiro Togashi', 'R&E studio', 'Câu chuyện xoay quanh Gon Freecss, một cậu bé 12 tuổi sống trên Đảo Cá Voi. Sau khi phát hiện ra người cha tưởng đã chết của mình thực chất là một Hunter (Thợ săn) huyền thoại tên là Ging Freecss, Gon đã quyết định rời nhà để tham gia kỳ thi tuyển Hunter.\r\n\r\nMục tiêu của cậu không chỉ là trở thành một Hunter để hiểu tại sao cha lại chọn công việc này thay vì ở bên con trai, mà còn để rèn luyện bản thân và tìm thấy cha mình ở một nơi nào đó trên thế giới rộng lớn.', NULL, 'manga', 'ongoing', 1, 0, 4.5, 2, 0, '2025-12-19 20:42:48', '2025-12-22 21:26:14'),
(39, 'Solo Leveling', 'solo-leveling', 'uploads/covers/solo-leveling-20251219150359-4f04400e.png', 'Jang Sung-rak', 'R&E studio', 'Trong một thế giới mà định mệnh của mỗi người đã được an bài ngay từ khi thức tỉnh, sức mạnh là thứ không bao giờ thay đổi. Sung Jin-woo, kẻ bị mỉa mai là \'Vũ khí yếu nhất của nhân loại\', luôn phải đặt cược mạng sống trong những hầm ngục cấp thấp nhất chỉ để đổi lấy vài đồng bạc lẻ.\r\n\r\nThế nhưng, trong ranh giới mong manh giữa sự sống và cái chết tại một hầm ngục kép bí ẩn, một thông báo kỳ lạ đã hiện lên trước mắt anh: [Chúc mừng, bạn đã trở thành Người chơi].\r\n\r\nKể từ giây phút đó, Jin-woo nắm giữ một chìa khóa độc nhất: Khả năng \'Thăng cấp\' không giới hạn. Từ một kẻ đứng cuối hàng ngũ, anh bắt đầu hành trình đơn độc tiến vào những vùng đất chết, đối đầu với những thực thể tối thượng, chỉ để biến nỗi sợ hãi thành sức mạnh và biến những cái xác vô hồn thành đạo quân bóng tối của riêng mình.\r\n\r\nKhi anh thốt lên câu lệnh: \'Trỗi dậy\' (Arise), cả thế giới sẽ phải run sợ trước vị vua mới.', NULL, 'manga', 'ongoing', 1, 0, 0.0, 0, 0, '2025-12-19 21:03:59', '2025-12-19 21:09:28'),
(40, 'Kage no Jitsuryokusha ni Naritakute', 'kage-no-jitsuryokusha-ni-naritakute', 'uploads/covers/kage-no-jitsuryokusha-ni-naritakute-20251219154903-307c60d6.jpeg', 'Aizawa Daisuke', 'R&E studio', 'Cốt truyện xoay quanh Cid Kagenou (kiếp trước là Minoru Kagenou). Khác với các main main (nhân vật chính) khác muốn làm anh hùng hay kẻ ác, cậu bị ám ảnh bởi hình tượng \"Kẻ đứng trong bóng tối\" (Shadowbroker) – những kẻ bí ẩn giật dây mọi thứ từ phía sau và thể hiện sức mạnh áp đảo vào những phút cuối.', NULL, 'manga', 'ongoing', 1, 0, 0.0, 0, 0, '2025-12-19 21:49:03', '2025-12-22 20:41:17'),
(41, 'Chainsaw Man', 'chainsaw-man', 'uploads/covers/chainsaw-man-20251219160804-6b3402fe.jpg', 'Tatsuki Fujimoto', 'R&E studio', 'Câu chuyện xoay quanh Denji, một thiếu niên nghèo khổ phải gánh món nợ khổng lồ từ người cha quá cố. Cậu sống chui lủi, bán từng bộ phận cơ thể và làm thợ săn quỷ thuê cùng với Pochita – một con quỷ nhỏ có hình dạng giống cái cưa máy.', NULL, 'manga', 'ongoing', 1, 0, 0.0, 0, 0, '2025-12-19 22:08:04', '2025-12-22 21:33:16'),
(42, 'Onepunch-Man', 'onepunch-man', 'uploads/covers/onepunch-man-20251219162053-4edf88eb.webp', 'Yusuke Murata', 'R&E studio', 'One-Punch Man là câu chuyện về siêu anh hùng Saitama, một người có sức mạnh vô địch có thể đánh bại mọi kẻ thù chỉ bằng một cú đấm, nhưng lại cảm thấy nhàm chán vì không tìm được đối thủ xứng tầm, cùng với người đệ tử robot Genos và hành trình tìm kiếm danh tiếng và ý nghĩa trong Hiệp hội Anh hùng. Bộ truyện gốc của tác giả One (webcomic) và được Yusuke Murata minh họa lại, nổi tiếng với phong cách hài hước, hành động mãn nhãn và những màn \"one-punch\" kinh điển', NULL, 'manga', 'ongoing', 0, 0, 0.0, 0, 0, '2025-12-19 22:20:53', '2025-12-19 22:20:53'),
(43, 'Tokyo Ghoul', 'tokyo-ghoul', 'uploads/covers/tokyo-ghoul-20251219165538-d6ec6784.jpg', 'Sui Ishida', 'R&E studio', 'Tokyo Ghoul là một manga và anime nổi tiếng của Nhật Bản, kể về thế giới nơi loài người sống chung (và săn lùng) với Ghoul - những sinh vật ăn thịt người bí mật sống giữa xã hội, với nhân vật chính Kaneki Ken, một sinh viên đại học hiền lành bị biến thành bán Ghoul sau tai nạn, buộc phải đấu tranh để tồn tại, dung hòa giữa hai thế giới và đối mặt với kẻ thù, đồng thời che giấu thân phận giữa những người bạn loài người và tổ chức chống Ghou', NULL, 'manga', 'ongoing', 0, 0, 0.0, 0, 0, '2025-12-19 22:53:58', '2025-12-19 22:55:38'),
(44, 'Sousou no Frieren', 'sousou-no-frieren', 'uploads/covers/sousou-no-frieren-20251219170558-932c1c4b.jpg', 'Kanehito Yamada', NULL, 'Sousou no Frieren (Frieren - Pháp Sư Tiễn Táng) là một bộ anime/manga kỳ ảo, phiêu lưu, chính kịch xoay quanh Frieren, một nữ pháp sư Elf bất tử, sống lại hành trình sau khi đội anh hùng diệt Quỷ Vương và nhận ra giá trị cuộc sống của con người, tập trung vào cảm xúc, sự mất mát và hành trình trưởng thành qua thế giới đầy phép thuật, được đánh giá cao nhờ cốt truyện sâu sắc, chậm rãi, và hình ảnh đẹp, thu hút đông đảo người xem trên toàn cầu', NULL, 'manga', 'ongoing', 0, 0, 0.0, 0, 0, '2025-12-19 23:05:58', '2025-12-19 23:05:58'),
(45, 'Spy X Family', 'spy-x-family', 'uploads/covers/spy-x-family-20251219171912-833a0358.jpeg', 'ENDOU Tatsuya', 'R&E studio', 'Spy x Family (Gia Đình x Điệp Viên) là bộ manga và anime nổi tiếng kể về điệp viên siêu hạng Twilight, người phải lập một \"gia đình giả\" (vợ là sát thủ Yor, con gái là nhà ngoại cảm Anya) để thực hiện nhiệm vụ hòa bình thế giới, nhưng không ai biết bí mật của ai, tạo nên những tình huống dở khóc dở cười và ấm áp, kết hợp hài hước, hành động và tình cảm gia đình', NULL, 'manga', 'ongoing', 0, 0, 0.0, 0, 0, '2025-12-19 23:19:12', '2025-12-19 23:19:12'),
(46, 'Naruto', 'naruto', 'uploads/covers/naruto-20251219175430-50032a5b.jpg', 'Masashi Kishimoto', 'R&E studio', 'Câu chuyện xoay quanh Naruto Uzumaki, một ninja trẻ tuổi mồ côi ở làng Lá (Konohagakure). Naruto bị dân làng xa lánh vì trong cơ thể cậu phong ấn Cửu Vĩ Hồ Ly (Kurama) – một con quái vật từng tàn phá ngôi làng. Bất chấp sự ghẻ lạnh, Naruto luôn giữ thái độ lạc quan và nuôi khát vọng trở thành Hokage (người lãnh đạo làng) để được mọi người công nhận.', NULL, 'manga', 'ongoing', 0, 0, 4.0, 1, 0, '2025-12-19 23:54:30', '2025-12-22 20:29:14');

-- --------------------------------------------------------

--
-- Table structure for table `manga_genres`
--

CREATE TABLE `manga_genres` (
  `manga_id` int(10) UNSIGNED NOT NULL,
  `genre_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `manga_genres`
--

INSERT INTO `manga_genres` (`manga_id`, `genre_id`) VALUES
(35, 2),
(35, 5),
(36, 1),
(36, 4),
(36, 5),
(37, 1),
(37, 4),
(38, 1),
(38, 4),
(39, 1),
(39, 4),
(39, 6),
(40, 1),
(40, 4),
(41, 1),
(41, 4),
(42, 1),
(42, 4),
(43, 1),
(43, 4),
(44, 4),
(45, 1),
(45, 2),
(45, 3),
(45, 4),
(46, 1),
(46, 4);

-- --------------------------------------------------------

--
-- Table structure for table `manga_ratings`
--

CREATE TABLE `manga_ratings` (
  `id` int(11) NOT NULL,
  `manga_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `manga_ratings`
--

INSERT INTO `manga_ratings` (`id`, `manga_id`, `user_id`, `rating`, `created_at`, `updated_at`) VALUES
(82, 16, 6, 5, '2025-12-17 18:45:59', '2025-12-17 18:45:59'),
(83, 39, 6, 4, '2025-12-19 21:07:58', '2025-12-19 21:07:58'),
(84, 38, 6, 4, '2025-12-21 23:50:42', '2025-12-21 23:50:42'),
(85, 38, 7, 5, '2025-12-21 23:59:47', '2025-12-22 00:00:23'),
(87, 46, 6, 4, '2025-12-22 00:22:45', '2025-12-22 20:29:14'),
(91, 36, 6, 4, '2025-12-22 22:41:13', '2025-12-22 22:41:15');

-- --------------------------------------------------------

--
-- Table structure for table `missions`
--

CREATE TABLE `missions` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(50) NOT NULL,
  `title` varchar(191) NOT NULL,
  `description` text DEFAULT NULL,
  `reward` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `type` enum('daily','once','event') NOT NULL DEFAULT 'daily',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `missions`
--

INSERT INTO `missions` (`id`, `code`, `title`, `description`, `reward`, `type`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'daily_checkin', 'Điểm danh mỗi ngày', 'Đăng nhập và điểm danh mỗi ngày để nhận xu thưởng.', 50, 'daily', 1, '2025-12-11 11:21:09', NULL),
(2, 'read_1_chapter', 'Khởi động ngày mới', 'Đọc 1 chapter bất kỳ trong ngày để nhận thưởng nhỏ.', 20, 'daily', 1, '2025-12-10 11:21:09', NULL),
(3, 'read_3_chapters', 'Đọc 3 chapter', 'Đọc 3 chapter bất kỳ trong ngày để nhận thêm xu.', 60, 'daily', 1, '2025-12-10 11:21:09', NULL),
(4, 'read_5_chapters', 'Cày truyện vừa vừa', 'Đọc 5 chapter trong ngày để nhận thưởng cao hơn.', 120, 'daily', 1, '2025-12-10 11:21:09', NULL),
(5, 'read_10_chapters', 'Cày cuốc hết mình', 'Dành cho fan cứng: đọc 10 chapter trong ngày để nhận nhiều xu.', 250, 'daily', 1, '2025-12-10 11:21:09', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `mission_logs`
--

CREATE TABLE `mission_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `mission_id` int(10) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `count_done` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `reward_claimed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mission_logs`
--

INSERT INTO `mission_logs` (`id`, `user_id`, `mission_id`, `date`, `count_done`, `reward_claimed`, `created_at`, `updated_at`) VALUES
(1, 6, 1, '2025-12-10', 1, 1, '2025-12-10 11:22:04', '2025-12-10 11:22:04'),
(2, 6, 2, '2025-12-10', 30, 1, '2025-12-10 11:32:54', '2025-12-10 11:48:58'),
(3, 6, 3, '2025-12-10', 30, 1, '2025-12-10 11:32:54', '2025-12-10 11:49:00'),
(4, 6, 4, '2025-12-10', 30, 1, '2025-12-10 11:32:54', '2025-12-10 11:49:02'),
(5, 6, 5, '2025-12-10', 30, 1, '2025-12-10 11:32:54', '2025-12-10 11:49:03'),
(26, 7, 1, '2025-12-10', 1, 1, '2025-12-10 11:34:30', '2025-12-10 11:34:30'),
(27, 7, 2, '2025-12-10', 17, 0, '2025-12-10 11:34:40', '2025-12-10 20:17:35'),
(28, 7, 3, '2025-12-10', 17, 0, '2025-12-10 11:34:40', '2025-12-10 20:17:35'),
(29, 7, 4, '2025-12-10', 17, 0, '2025-12-10 11:34:40', '2025-12-10 20:17:35'),
(30, 7, 5, '2025-12-10', 17, 1, '2025-12-10 11:34:40', '2025-12-10 20:17:35'),
(200, 6, 1, '2025-12-11', 1, 1, '2025-12-11 12:15:50', '2025-12-11 12:15:50'),
(201, 6, 2, '2025-12-11', 4, 1, '2025-12-11 12:16:02', '2025-12-11 12:35:30'),
(202, 6, 3, '2025-12-11', 4, 0, '2025-12-11 12:16:02', '2025-12-11 12:35:30'),
(203, 6, 4, '2025-12-11', 4, 0, '2025-12-11 12:16:02', '2025-12-11 12:35:30'),
(204, 6, 5, '2025-12-11', 4, 0, '2025-12-11 12:16:02', '2025-12-11 12:35:30'),
(218, 7, 1, '2025-12-12', 1, 1, '2025-12-12 11:14:39', '2025-12-12 11:14:39'),
(219, 7, 2, '2025-12-12', 143, 1, '2025-12-12 11:28:07', '2025-12-12 15:54:38'),
(220, 7, 3, '2025-12-12', 143, 0, '2025-12-12 11:28:07', '2025-12-12 15:54:38'),
(221, 7, 4, '2025-12-12', 143, 0, '2025-12-12 11:28:07', '2025-12-12 15:54:38'),
(222, 7, 5, '2025-12-12', 143, 1, '2025-12-12 11:28:07', '2025-12-12 15:54:38'),
(291, 6, 2, '2025-12-12', 24, 1, '2025-12-12 11:47:32', '2025-12-12 20:34:36'),
(292, 6, 3, '2025-12-12', 24, 1, '2025-12-12 11:47:32', '2025-12-12 20:34:38'),
(293, 6, 4, '2025-12-12', 24, 1, '2025-12-12 11:47:32', '2025-12-12 20:34:41'),
(294, 6, 5, '2025-12-12', 24, 1, '2025-12-12 11:47:32', '2025-12-12 20:34:43'),
(889, 6, 1, '2025-12-12', 1, 1, '2025-12-12 20:34:35', '2025-12-12 20:34:35'),
(894, 7, 1, '2025-12-13', 1, 1, '2025-12-13 20:03:01', '2025-12-13 20:03:01'),
(895, 7, 2, '2025-12-13', 1, 1, '2025-12-13 22:20:04', '2025-12-13 22:20:10'),
(896, 7, 3, '2025-12-13', 1, 0, '2025-12-13 22:20:04', NULL),
(897, 7, 4, '2025-12-13', 1, 0, '2025-12-13 22:20:04', NULL),
(898, 7, 5, '2025-12-13', 1, 0, '2025-12-13 22:20:04', NULL),
(900, 6, 2, '2025-12-14', 2, 1, '2025-12-14 21:48:29', '2025-12-14 21:54:36'),
(901, 6, 3, '2025-12-14', 2, 0, '2025-12-14 21:48:29', '2025-12-14 21:54:07'),
(902, 6, 4, '2025-12-14', 2, 0, '2025-12-14 21:48:29', '2025-12-14 21:54:07'),
(903, 6, 5, '2025-12-14', 2, 0, '2025-12-14 21:48:29', '2025-12-14 21:54:07'),
(908, 6, 1, '2025-12-14', 1, 1, '2025-12-14 21:54:34', '2025-12-14 21:54:34'),
(910, 6, 2, '2025-12-15', 17, 0, '2025-12-15 17:53:12', '2025-12-15 22:37:06'),
(911, 6, 3, '2025-12-15', 17, 0, '2025-12-15 17:53:12', '2025-12-15 22:37:06'),
(912, 6, 4, '2025-12-15', 17, 0, '2025-12-15 17:53:12', '2025-12-15 22:37:06'),
(913, 6, 5, '2025-12-15', 17, 0, '2025-12-15 17:53:12', '2025-12-15 22:37:06'),
(978, 6, 2, '2025-12-17', 18, 0, '2025-12-17 14:55:36', '2025-12-17 15:41:01'),
(979, 6, 3, '2025-12-17', 18, 0, '2025-12-17 14:55:36', '2025-12-17 15:41:01'),
(980, 6, 4, '2025-12-17', 18, 0, '2025-12-17 14:55:36', '2025-12-17 15:41:01'),
(981, 6, 5, '2025-12-17', 18, 0, '2025-12-17 14:55:36', '2025-12-17 15:41:01'),
(1050, 6, 1, '2025-12-18', 1, 1, '2025-12-18 16:25:13', '2025-12-18 16:25:13'),
(1051, 6, 2, '2025-12-18', 13, 0, '2025-12-18 20:39:46', '2025-12-19 00:36:05'),
(1052, 6, 3, '2025-12-18', 13, 0, '2025-12-18 20:39:46', '2025-12-19 00:36:05'),
(1053, 6, 4, '2025-12-18', 13, 0, '2025-12-18 20:39:46', '2025-12-19 00:36:05'),
(1054, 6, 5, '2025-12-18', 13, 0, '2025-12-18 20:39:46', '2025-12-19 00:36:05'),
(1103, 6, 2, '2025-12-19', 9, 0, '2025-12-19 20:59:09', '2025-12-19 22:50:16'),
(1104, 6, 3, '2025-12-19', 9, 0, '2025-12-19 20:59:09', '2025-12-19 22:50:16'),
(1105, 6, 4, '2025-12-19', 9, 0, '2025-12-19 20:59:09', '2025-12-19 22:50:16'),
(1106, 6, 5, '2025-12-19', 9, 0, '2025-12-19 20:59:09', '2025-12-19 22:50:16'),
(1139, 6, 2, '2025-12-20', 35, 0, '2025-12-20 20:52:27', '2025-12-20 21:37:41'),
(1140, 6, 3, '2025-12-20', 35, 0, '2025-12-20 20:52:27', '2025-12-20 21:37:41'),
(1141, 6, 4, '2025-12-20', 35, 0, '2025-12-20 20:52:27', '2025-12-20 21:37:41'),
(1142, 6, 5, '2025-12-20', 35, 0, '2025-12-20 20:52:27', '2025-12-20 21:37:41'),
(1279, 6, 2, '2025-12-21', 73, 0, '2025-12-21 20:18:10', '2025-12-22 00:23:30'),
(1280, 6, 3, '2025-12-21', 73, 0, '2025-12-21 20:18:10', '2025-12-22 00:23:30'),
(1281, 6, 4, '2025-12-21', 73, 0, '2025-12-21 20:18:10', '2025-12-22 00:23:30'),
(1282, 6, 5, '2025-12-21', 73, 0, '2025-12-21 20:18:10', '2025-12-22 00:23:30'),
(1571, 7, 2, '2025-12-22', 73, 0, '2025-12-22 20:00:41', '2025-12-22 20:38:08'),
(1572, 7, 3, '2025-12-22', 73, 0, '2025-12-22 20:00:41', '2025-12-22 20:38:08'),
(1573, 7, 4, '2025-12-22', 73, 0, '2025-12-22 20:00:41', '2025-12-22 20:38:08'),
(1574, 7, 5, '2025-12-22', 73, 0, '2025-12-22 20:00:41', '2025-12-22 20:38:08'),
(1671, 6, 2, '2025-12-22', 72, 0, '2025-12-22 20:27:02', '2025-12-22 22:41:30'),
(1672, 6, 3, '2025-12-22', 72, 0, '2025-12-22 20:27:02', '2025-12-22 22:41:30'),
(1673, 6, 4, '2025-12-22', 72, 0, '2025-12-22 20:27:02', '2025-12-22 22:41:30'),
(1674, 6, 5, '2025-12-22', 72, 0, '2025-12-22 20:27:02', '2025-12-22 22:41:30'),
(2151, 6, 2, '2025-12-31', 1, 0, '2025-12-31 20:24:01', NULL),
(2152, 6, 3, '2025-12-31', 1, 0, '2025-12-31 20:24:01', NULL),
(2153, 6, 4, '2025-12-31', 1, 0, '2025-12-31 20:24:01', NULL),
(2154, 6, 5, '2025-12-31', 1, 0, '2025-12-31 20:24:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reading_history`
--

CREATE TABLE `reading_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `manga_id` int(11) NOT NULL,
  `chapter_id` int(11) NOT NULL,
  `last_page` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reading_history`
--

INSERT INTO `reading_history` (`id`, `user_id`, `manga_id`, `chapter_id`, `last_page`, `created_at`, `updated_at`) VALUES
(184, 6, 36, 39, 1, '2025-12-18 14:06:52', '2025-12-31 13:24:01'),
(189, 6, 37, 40, 1, '2025-12-18 17:18:24', '2025-12-21 14:01:04'),
(197, 6, 38, 65, 1, '2025-12-19 13:59:09', '2025-12-22 14:26:14'),
(200, 6, 39, 72, 1, '2025-12-19 14:12:58', '2025-12-20 14:37:41'),
(303, 6, 46, 153, 1, '2025-12-21 16:05:11', '2025-12-22 13:28:51'),
(326, 6, 41, 89, 1, '2025-12-21 16:35:23', '2025-12-22 14:33:18'),
(337, 6, 35, 33, 1, '2025-12-21 17:15:22', '2025-12-21 17:15:28'),
(361, 7, 38, 65, 1, '2025-12-22 13:00:41', '2025-12-22 13:38:08'),
(369, 7, 41, 86, 1, '2025-12-22 13:02:53', '2025-12-22 13:25:54'),
(379, 7, 46, 153, 1, '2025-12-22 13:26:11', '2025-12-22 13:26:18'),
(482, 6, 40, 76, 1, '2025-12-22 13:41:17', '2025-12-22 13:41:17');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `chapter_id` int(10) UNSIGNED NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(191) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(191) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `level` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `exp` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `role` enum('user','mod','admin') NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `name`, `avatar`, `level`, `exp`, `role`, `created_at`, `updated_at`) VALUES
(6, 'admin@gmail.com', '$2y$10$cSBBUXw9TAIBecKxWymTQ.dtPoD.M4NNcwxRlbefN8RWLAjXyYIcO', 'Long Trần', 'uploads/avatars/avatar_6_1765430114.png', 11, 50, 'admin', '2025-12-10 10:43:40', '2025-12-17 15:00:15'),
(7, 'long@gmail.com', '$2y$10$7iovCZr2M69F7F32outPBO8VTTe0.hbCdRicB8T9uo8AaO1oOBTCS', 'long', 'uploads/avatars/avatar_7_1765512839.png', 8, 150, 'user', '2025-12-10 11:34:24', '2025-12-13 20:06:29');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_manga_view_stats`
-- (See below for the actual view)
--
CREATE TABLE `v_manga_view_stats` (
`manga_id` int(10) unsigned
,`views_total` bigint(21)
,`views_30d` decimal(22,0)
);

-- --------------------------------------------------------

--
-- Table structure for table `wallets`
--

CREATE TABLE `wallets` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `balance` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_topup` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_recharge` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_spent` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallets`
--

INSERT INTO `wallets` (`id`, `user_id`, `balance`, `total_topup`, `total_recharge`, `total_spent`, `created_at`, `updated_at`) VALUES
(3, 6, 656050, 660050, 660000, 4000, '2025-12-18 16:25:09', '2025-12-21 23:05:37');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_topup_requests`
--

CREATE TABLE `wallet_topup_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `amount` int(10) UNSIGNED NOT NULL,
  `method` varchar(20) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approved_at` datetime DEFAULT NULL,
  `admin_id` int(10) UNSIGNED DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_topup_requests`
--

INSERT INTO `wallet_topup_requests` (`id`, `user_id`, `amount`, `method`, `status`, `created_at`, `approved_at`, `admin_id`, `note`) VALUES
(12, 6, 500000, 'momo', 'approved', '2025-12-18 16:25:47', '2025-12-18 16:26:33', 6, NULL),
(13, 6, 50000, 'momo', 'approved', '2025-12-18 16:25:53', '2025-12-18 16:26:36', 6, NULL),
(14, 6, 10000, 'momo', 'approved', '2025-12-18 16:25:58', '2025-12-18 16:26:39', 6, NULL),
(15, 6, 20000, 'momo', 'rejected', '2025-12-18 16:26:03', '2025-12-22 22:07:55', 6, 'gay'),
(16, 6, 100000, 'momo', 'approved', '2025-12-18 16:26:09', '2025-12-18 16:26:28', 6, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED DEFAULT NULL,
  `type` enum('topup','spend','reward','refund') NOT NULL,
  `amount` int(10) UNSIGNED NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_transactions`
--

INSERT INTO `wallet_transactions` (`id`, `user_id`, `request_id`, `type`, `amount`, `description`, `created_at`) VALUES
(11, 6, NULL, 'reward', 50, 'Thưởng nhiệm vụ: Điểm danh mỗi ngày', '2025-12-18 16:25:13'),
(12, 6, 16, 'topup', 100000, 'Nạp xu qua momo (yêu cầu #16)', '2025-12-18 16:26:28'),
(13, 6, 12, 'topup', 500000, 'Nạp xu qua momo (yêu cầu #12)', '2025-12-18 16:26:33'),
(14, 6, 13, 'topup', 50000, 'Nạp xu qua momo (yêu cầu #13)', '2025-12-18 16:26:36'),
(15, 6, 14, 'topup', 10000, 'Nạp xu qua momo (yêu cầu #14)', '2025-12-18 16:26:39'),
(22, 6, NULL, 'spend', 2000, 'Mở khóa chapter #72 (manga #39)', '2025-12-20 21:37:41'),
(23, 6, NULL, 'spend', 1000, 'Mở khóa chapter #109 (manga #36)', '2025-12-21 23:05:26'),
(24, 6, NULL, 'spend', 1000, 'Mở khóa chapter #110 (manga #36)', '2025-12-21 23:05:37');

-- --------------------------------------------------------

--
-- Structure for view `v_manga_view_stats`
--
DROP TABLE IF EXISTS `v_manga_view_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_manga_view_stats`  AS SELECT `m`.`id` AS `manga_id`, count(`cv`.`id`) AS `views_total`, sum(case when `cv`.`created_at` >= current_timestamp() - interval 30 day then 1 else 0 end) AS `views_30d` FROM (`mangas` `m` left join `chapter_views` `cv` on(`cv`.`manga_id` = `m`.`id`)) GROUP BY `m`.`id` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_admin_logs_admin` (`admin_id`);

--
-- Indexes for table `chapters`
--
ALTER TABLE `chapters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_chapters_manga` (`manga_id`),
  ADD KEY `idx_chapters_list` (`manga_id`,`chapter_number`);

--
-- Indexes for table `chapter_unlocks`
--
ALTER TABLE `chapter_unlocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_chapter` (`user_id`,`chapter_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_chapter` (`chapter_id`),
  ADD KEY `idx_manga` (`manga_id`);

--
-- Indexes for table `chapter_views`
--
ALTER TABLE `chapter_views`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_chapter_time` (`user_id`,`chapter_id`,`created_at`),
  ADD KEY `idx_manga_time` (`manga_id`,`created_at`),
  ADD KEY `idx_chapter_time` (`chapter_id`,`created_at`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_comments_user` (`user_id`),
  ADD KEY `fk_comments_manga` (`manga_id`),
  ADD KEY `fk_comments_chapter` (`chapter_id`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_donations_user` (`user_id`),
  ADD KEY `idx_donations_manga` (`manga_id`);

--
-- Indexes for table `follows`
--
ALTER TABLE `follows`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_follow` (`user_id`,`manga_id`),
  ADD UNIQUE KEY `uq_follow` (`user_id`,`manga_id`),
  ADD KEY `fk_follows_manga` (`manga_id`);

--
-- Indexes for table `genres`
--
ALTER TABLE `genres`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `mangas`
--
ALTER TABLE `mangas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `manga_genres`
--
ALTER TABLE `manga_genres`
  ADD PRIMARY KEY (`manga_id`,`genre_id`),
  ADD KEY `fk_manga_genres_genre` (`genre_id`);

--
-- Indexes for table `manga_ratings`
--
ALTER TABLE `manga_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_manga_user` (`manga_id`,`user_id`),
  ADD KEY `idx_manga` (`manga_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `missions`
--
ALTER TABLE `missions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `mission_logs`
--
ALTER TABLE `mission_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_mission_date` (`user_id`,`mission_id`,`date`),
  ADD KEY `fk_mission_logs_mission` (`mission_id`);

--
-- Indexes for table `reading_history`
--
ALTER TABLE `reading_history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_manga` (`user_id`,`manga_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_manga` (`manga_id`),
  ADD KEY `idx_chapter` (`chapter_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reports_user` (`user_id`),
  ADD KEY `fk_reports_chapter` (`chapter_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wallets_user` (`user_id`);

--
-- Indexes for table `wallet_topup_requests`
--
ALTER TABLE `wallet_topup_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `chapters`
--
ALTER TABLE `chapters`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=155;

--
-- AUTO_INCREMENT for table `chapter_unlocks`
--
ALTER TABLE `chapter_unlocks`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `chapter_views`
--
ALTER TABLE `chapter_views`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=151;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `follows`
--
ALTER TABLE `follows`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `genres`
--
ALTER TABLE `genres`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `mangas`
--
ALTER TABLE `mangas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `manga_ratings`
--
ALTER TABLE `manga_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT for table `missions`
--
ALTER TABLE `missions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `mission_logs`
--
ALTER TABLE `mission_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2155;

--
-- AUTO_INCREMENT for table `reading_history`
--
ALTER TABLE `reading_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=514;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `wallets`
--
ALTER TABLE `wallets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `wallet_topup_requests`
--
ALTER TABLE `wallet_topup_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD CONSTRAINT `fk_admin_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chapters`
--
ALTER TABLE `chapters`
  ADD CONSTRAINT `fk_chapters_manga` FOREIGN KEY (`manga_id`) REFERENCES `mangas` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chapter_unlocks`
--
ALTER TABLE `chapter_unlocks`
  ADD CONSTRAINT `fk_unlock_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_unlock_manga` FOREIGN KEY (`manga_id`) REFERENCES `mangas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_unlock_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `fk_comments_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comments_manga` FOREIGN KEY (`manga_id`) REFERENCES `mangas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `fk_donations_manga` FOREIGN KEY (`manga_id`) REFERENCES `mangas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_donations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `follows`
--
ALTER TABLE `follows`
  ADD CONSTRAINT `fk_follows_manga` FOREIGN KEY (`manga_id`) REFERENCES `mangas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_follows_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `manga_genres`
--
ALTER TABLE `manga_genres`
  ADD CONSTRAINT `fk_manga_genres_genre` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_manga_genres_manga` FOREIGN KEY (`manga_id`) REFERENCES `mangas` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mission_logs`
--
ALTER TABLE `mission_logs`
  ADD CONSTRAINT `fk_mission_logs_mission` FOREIGN KEY (`mission_id`) REFERENCES `missions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mission_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `fk_reports_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
