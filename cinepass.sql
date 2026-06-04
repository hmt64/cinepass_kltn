-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 21, 2026 at 01:06 PM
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
-- Database: `cinepass`
--

-- --------------------------------------------------------

--
-- Table structure for table `binhluan`
--

CREATE TABLE `binhluan` (
  `id` int(11) NOT NULL,
  `id_phim` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `noidung` text NOT NULL,
  `ngaybinhluan` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `combo`
--

CREATE TABLE `combo` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `slug` varchar(80) NOT NULL,
  `ten` varchar(190) NOT NULL,
  `mo_ta` varchar(500) DEFAULT NULL,
  `gia` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `thu_tu` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `combo`
--

INSERT INTO `combo` (`id`, `slug`, `ten`, `mo_ta`, `gia`, `thu_tu`, `created_at`, `updated_at`) VALUES
(1, 'combo_doi', 'Combo Đôi', '1 bắp lớn + 2 Coca lớn', 129000, 1, '2026-04-19 03:18:51', '2026-04-19 03:18:51'),
(2, 'combo_solo', 'Combo Solo', '1 bắp vừa + 1 Coca vừa', 89000, 2, '2026-04-19 03:18:51', '2026-04-19 03:18:51'),
(3, 'bap_lon', 'Bắp rang bơ — lớn', 'Bắp cỡ lớn', 65000, 3, '2026-04-19 03:18:51', '2026-04-19 03:18:51'),
(4, 'bap_vua', 'Bắp rang bơ — vừa', 'Bắp cỡ vừa', 50000, 4, '2026-04-19 03:18:51', '2026-04-19 03:18:51'),
(5, 'coca_lon', 'Coca-Cola — lớn', 'Ly 32oz', 39000, 5, '2026-04-19 03:18:51', '2026-04-19 03:18:51'),
(6, 'coca_vua', 'Coca-Cola — vừa', 'Ly 22oz', 29000, 6, '2026-04-19 03:18:51', '2026-04-19 03:18:51'),
(7, 'nuoc_suoi', 'Nước suối', 'Chai 500ml', 15000, 7, '2026-04-19 03:18:51', '2026-04-19 03:18:51');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hoa_don`
--

CREATE TABLE `hoa_don` (
  `id` int(11) NOT NULL,
  `ngay_tt` datetime NOT NULL,
  `trang_thai` int(11) DEFAULT 0,
  `thanh_tien` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

--
-- Dumping data for table `hoa_don`
--

INSERT INTO `hoa_don` (`id`, `ngay_tt`, `trang_thai`, `thanh_tien`) VALUES
(95, '2026-11-30 14:03:54', 0, 385000),
(96, '2026-11-30 16:27:55', 0, 510000),
(97, '2026-11-30 17:23:11', 1, 285000),
(98, '2026-11-30 17:27:37', 0, 285000),
(99, '2026-11-30 17:32:42', 0, 0),
(100, '2026-11-30 17:33:00', 0, 285000),
(101, '2026-11-30 17:35:24', 0, 285000),
(102, '2026-11-30 17:36:22', 0, 285000),
(103, '2026-11-30 18:07:37', 1, 285000),
(104, '2026-12-01 11:35:07', 1, 385000),
(105, '2026-12-01 12:03:11', 1, 385000),
(106, '2026-12-01 12:07:47', 1, 285000),
(107, '2026-12-01 16:12:59', 1, 985000),
(108, '2026-12-01 16:24:43', 1, 1185000),
(109, '2026-12-01 16:30:13', 1, 585000),
(110, '2026-12-01 22:56:12', 1, 3585000),
(111, '2026-12-01 23:25:23', 1, 200000),
(112, '2026-12-01 23:32:30', 0, 1185000),
(113, '2026-12-01 23:47:23', 0, 3600000),
(114, '2026-12-02 11:21:12', 1, 700000),
(115, '2026-12-02 16:27:44', 1, 285000),
(116, '2026-12-03 21:10:54', 0, 200000),
(117, '2026-12-03 21:13:29', 0, 410000),
(118, '2026-12-03 21:15:41', 1, 200000),
(119, '2026-12-04 00:35:11', 1, 1085000),
(120, '2026-12-04 10:18:51', 0, 200000),
(121, '2026-12-04 10:57:58', 0, 510000),
(122, '2026-12-04 10:59:07', 0, 510000),
(123, '2026-12-04 10:59:18', 0, 510000),
(124, '2026-12-04 11:29:53', 0, 385000),
(125, '2026-12-04 11:30:21', 0, 385000),
(126, '2026-12-04 11:30:40', 0, 385000),
(127, '2026-12-04 11:32:47', 0, 385000),
(128, '2026-12-04 11:52:08', 0, 325000),
(129, '2026-12-04 13:11:10', 0, 485000),
(130, '2026-12-04 13:39:36', 1, 685000),
(131, '2026-12-04 13:46:10', 1, 2125000),
(132, '2026-12-04 16:51:06', 0, 485000),
(133, '2026-12-04 16:56:09', 0, 485000),
(134, '2026-12-04 17:01:28', 0, 710000),
(135, '2026-12-04 17:02:23', 0, 710000),
(136, '2026-12-04 17:02:50', 0, 710000),
(137, '2026-12-04 17:03:27', 0, 710000),
(138, '2026-12-04 17:04:18', 0, 710000),
(139, '2026-12-04 20:06:52', 1, 285000),
(140, '2026-12-05 11:53:07', 0, 1025000),
(141, '2026-12-05 12:04:38', 0, 600000),
(142, '2026-12-05 12:05:36', 0, 600000),
(143, '2026-12-05 12:08:01', 0, 385000),
(144, '2026-12-05 12:08:46', 0, 385000),
(145, '2026-12-05 12:09:21', 0, 485000),
(146, '2026-12-05 12:10:47', 0, 485000),
(147, '2026-12-05 12:47:56', 1, 785000),
(148, '2026-12-05 13:25:18', 0, 585000),
(149, '2026-12-05 13:25:36', 0, 585000),
(150, '2026-12-05 13:26:04', 0, 585000),
(151, '2026-12-05 13:29:57', 0, 1085000),
(152, '2026-12-05 13:31:59', 0, 585000),
(153, '2026-12-05 14:06:20', 0, 738000),
(154, '2026-12-05 14:06:36', 0, 300000),
(155, '2026-12-05 14:32:36', 1, 1018000),
(156, '2026-12-05 18:10:36', 1, 1699000),
(157, '2026-12-05 23:39:26', 0, 1498000),
(158, '2026-12-06 21:54:46', 1, 1700000),
(159, '2026-12-06 23:01:22', 0, 499000),
(160, '2026-12-07 12:04:25', 0, 600000),
(161, '2026-12-08 11:17:09', 1, 499000),
(162, '2026-12-08 12:02:20', 1, 1499000),
(163, '2026-12-08 12:14:09', 1, 1499000),
(164, '2026-12-08 12:32:02', 1, 299000),
(165, '2026-12-08 16:42:28', 1, 1784000),
(166, '2026-12-08 17:05:02', 1, 1177000),
(167, '2026-12-08 17:11:19', 1, 1429000),
(168, '2026-12-08 17:30:43', 1, 599000),
(169, '2026-12-08 20:55:39', 1, 899000),
(170, '2026-12-08 21:20:32', 1, 1084000),
(171, '2026-12-09 16:39:07', 1, 336000),
(172, '2026-12-09 19:11:34', 0, 585000),
(173, '2026-12-09 21:38:39', 0, 400000),
(174, '2026-12-09 22:01:08', 1, 785000),
(175, '2026-12-10 14:18:22', 1, 1099000),
(176, '2026-12-10 15:12:25', 1, 799000),
(177, '2026-12-10 15:16:56', 1, 799000),
(178, '2026-12-10 15:20:22', 0, 599000),
(179, '2026-12-10 15:22:28', 0, 600000),
(180, '2026-12-10 15:24:36', 0, 799000),
(181, '2026-12-10 18:16:38', 0, 599000),
(182, '2026-12-10 22:50:30', 0, 799000),
(183, '2026-12-10 23:52:57', 0, 0),
(184, '2026-12-11 09:55:13', 0, 600000),
(185, '2026-12-11 22:16:16', 1, 799000),
(186, '2026-12-11 22:29:43', 1, 1018000),
(187, '2026-12-12 11:13:36', 0, 984000),
(188, '2026-12-12 11:14:33', 0, 984000),
(189, '2026-12-12 11:14:46', 0, 984000),
(190, '2026-12-12 11:16:41', 0, 984000),
(191, '2026-12-12 11:16:59', 0, 499000),
(192, '2026-12-12 11:19:11', 0, 499000),
(193, '2026-12-12 11:19:23', 0, 499000),
(194, '2026-12-12 11:19:35', 0, 799000),
(195, '2026-12-12 11:20:12', 1, 499000),
(196, '2026-12-12 11:35:54', 0, 899000),
(197, '2026-12-12 11:36:45', 0, 899000),
(198, '2026-12-12 11:38:28', 0, 899000),
(199, '2026-12-12 11:40:09', 0, 899000),
(200, '2026-12-12 11:40:36', 0, 499000),
(201, '2026-12-12 11:41:36', 0, 499000),
(202, '2026-12-12 11:43:34', 0, 499000),
(203, '2026-12-12 11:43:47', 0, 799000),
(204, '2026-12-12 11:44:15', 0, 799000),
(205, '2026-12-12 11:45:15', 0, 799000),
(206, '2026-12-12 11:46:08', 0, 799000),
(207, '2026-12-12 11:46:23', 0, 799000),
(208, '2026-12-12 11:47:43', 0, 799000),
(209, '2026-12-12 11:48:40', 0, 799000),
(210, '2026-12-12 11:48:55', 0, 499000),
(211, '2026-12-12 11:49:05', 0, 799000),
(212, '2026-12-12 11:49:40', 0, 559000),
(213, '2026-12-12 11:49:50', 0, 399000),
(214, '2026-12-12 11:51:27', 0, 300000),
(215, '2026-12-12 11:52:14', 0, 300000),
(216, '2026-12-12 11:52:25', 0, 300000),
(217, '2026-12-12 11:52:38', 0, 499000),
(218, '2026-12-12 11:57:14', 0, 499000),
(219, '2026-12-12 11:57:27', 0, 499000),
(220, '2026-12-12 11:58:33', 0, 499000),
(221, '2026-12-12 11:58:46', 0, 300000),
(222, '2026-12-12 11:59:16', 0, 499000),
(223, '2026-12-12 12:02:09', 0, 499000),
(224, '2026-12-12 12:02:21', 0, 499000),
(225, '2026-12-12 12:03:41', 0, 499000),
(226, '2026-12-12 12:05:09', 0, 499000),
(227, '2026-12-12 12:05:35', 0, 499000),
(228, '2026-12-12 12:06:25', 0, 499000),
(229, '2026-12-12 12:07:28', 0, 499000),
(230, '2026-12-12 12:07:41', 0, 499000),
(231, '2026-12-12 12:08:24', 0, 499000),
(232, '2026-12-12 12:09:23', 0, 499000),
(233, '2026-12-12 12:09:34', 0, 499000),
(234, '2026-12-12 12:11:52', 0, 499000),
(235, '2026-12-12 12:12:04', 0, 499000),
(236, '2026-12-12 12:12:17', 0, 499000),
(237, '2026-12-12 12:13:20', 0, 499000),
(238, '2026-12-12 12:13:29', 0, 499000),
(239, '2026-12-12 12:13:49', 0, 499000),
(240, '2026-12-12 12:14:23', 0, 499000),
(241, '2026-12-12 12:14:35', 0, 499000),
(242, '2026-12-12 12:16:25', 0, 499000),
(243, '2026-12-12 12:17:00', 0, 499000),
(244, '2026-12-12 12:17:16', 0, 499000),
(245, '2026-12-12 12:18:01', 0, 499000),
(246, '2026-12-12 12:18:30', 0, 799000),
(247, '2026-12-12 12:19:41', 0, 799000),
(248, '2026-12-12 12:19:58', 0, 499000),
(249, '2026-12-12 12:20:12', 0, 699000),
(250, '2026-12-12 12:22:38', 0, 799000),
(251, '2026-12-12 12:23:41', 0, 300000),
(252, '2026-12-12 12:29:20', 0, 400000),
(253, '2026-12-12 12:29:42', 0, 799000),
(254, '2026-12-12 12:30:25', 0, 799000),
(255, '2026-12-12 12:30:42', 1, 1003000),
(256, '2026-12-12 16:13:20', 0, 784000),
(257, '2026-12-12 16:13:39', 0, 459000),
(258, '2026-12-12 16:14:10', 1, 459000),
(259, '2026-12-12 16:26:18', 1, 1284000),
(260, '2026-12-12 20:06:08', 0, 1303000),
(261, '2026-12-12 20:06:20', 0, 499000),
(262, '2026-12-13 20:00:40', 0, 1484000),
(263, '2026-12-13 20:01:01', 0, 799000),
(264, '2026-12-13 20:01:21', 0, 599000),
(265, '2026-12-13 20:02:39', 1, 599000),
(266, '2026-12-13 23:41:31', 1, 2284000),
(267, '2026-12-13 23:44:42', 0, 499000),
(268, '2026-12-13 23:45:55', 0, 2499000),
(269, '2026-12-13 23:46:23', 0, 799000),
(270, '2026-12-15 19:33:09', 0, 984000),
(271, '2026-12-15 22:11:29', 0, 899000),
(272, '2026-12-26 10:16:02', 0, 1884000),
(273, '2026-12-26 10:16:24', 0, 499000),
(274, '2026-12-26 10:21:26', 0, 600000),
(275, '2026-12-26 10:21:42', 0, 600000),
(276, '2026-12-26 10:21:54', 0, 799000),
(277, '2026-12-26 10:22:27', 0, 300000),
(278, '2026-12-26 10:24:27', 0, 100000),
(279, '2026-12-26 10:24:56', 0, 400000),
(280, '2026-12-26 10:25:26', 0, 400000),
(281, '2026-12-26 10:26:16', 0, 400000),
(282, '2026-12-26 10:26:28', 0, 299000),
(283, '2026-12-26 10:26:39', 0, 399000),
(284, '2026-12-27 14:22:33', 0, 0),
(285, '2026-01-19 13:10:54', 0, 984000),
(286, '2026-01-19 13:16:06', 0, 599000),
(287, '2026-01-19 13:18:42', 0, 1059000),
(288, '2026-01-19 13:20:11', 0, 559000),
(289, '2026-01-19 13:25:59', 0, 200000),
(290, '2026-01-19 13:55:03', 0, 1259000),
(291, '2026-01-19 13:58:31', 0, 500000),
(292, '2026-01-19 14:01:09', 0, 859000),
(293, '2026-01-19 14:27:02', 0, 1584000),
(294, '2026-01-19 14:29:38', 0, 959000),
(295, '2026-01-19 16:29:29', 0, 1658000),
(296, '2026-01-19 16:36:18', 0, 1418000),
(297, '2026-01-19 17:11:43', 0, 500000),
(298, '2026-01-19 17:11:43', 0, 500000),
(299, '2026-01-19 17:14:02', 0, 200000),
(300, '2026-01-19 17:15:23', 0, 100000),
(301, '2026-01-19 17:18:36', 0, 400000),
(302, '2026-01-19 17:24:59', 0, 200000),
(303, '2026-01-19 17:25:00', 0, 200000),
(304, '2026-01-23 10:40:53', 0, 1259000),
(305, '2026-01-20 16:38:36', 0, 599000),
(306, '2026-03-06 08:21:55', 0, 400000),
(307, '2026-03-24 13:17:29', 0, 100000),
(308, '2026-03-24 13:18:11', 0, 100000),
(309, '2026-03-24 13:21:32', 0, 100000),
(310, '2026-03-24 13:28:40', 0, 100000),
(311, '2026-03-24 13:32:23', 0, 300000),
(312, '2026-03-24 13:39:31', 0, 200000),
(313, '2026-03-24 13:47:06', 0, 400000),
(314, '2026-03-24 13:47:17', 0, 400000),
(315, '2026-04-12 13:27:54', 0, 10),
(316, '2026-04-12 14:25:40', 0, 30),
(317, '2026-04-12 14:36:14', 0, 10),
(318, '2026-04-13 10:29:51', 0, 10),
(319, '2026-04-16 05:54:37', 0, 20),
(320, '2026-04-19 10:29:31', 0, 204000),
(321, '2026-04-19 10:36:31', 0, 75000);

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `khung_gio_chieu`
--

CREATE TABLE `khung_gio_chieu` (
  `id` int(11) NOT NULL,
  `id_lich_chieu` int(11) NOT NULL,
  `id_phong` int(11) NOT NULL,
  `thoi_gian_chieu` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

--
-- Dumping data for table `khung_gio_chieu`
--

INSERT INTO `khung_gio_chieu` (`id`, `id_lich_chieu`, `id_phong`, `thoi_gian_chieu`) VALUES
(6, 10, 1, '23:15:00'),
(7, 11, 1, '23:15:00'),
(8, 10, 2, '17:00:00'),
(9, 11, 2, '17:00:00'),
(10, 14, 1, '23:15:00'),
(11, 14, 1, '12:00:00'),
(12, 13, 1, '00:00:00'),
(13, 11, 1, '22:00:00'),
(14, 15, 1, '22:00:00'),
(15, 17, 1, '00:00:00'),
(16, 17, 2, '21:00:00'),
(17, 16, 1, '19:00:00'),
(18, 16, 2, '21:00:00'),
(19, 21, 2, '23:15:00'),
(20, 21, 1, '21:00:00'),
(21, 22, 1, '17:00:00'),
(22, 22, 2, '21:00:00'),
(23, 23, 2, '17:00:00'),
(24, 23, 2, '21:00:00'),
(25, 24, 1, '12:00:00'),
(26, 24, 1, '21:00:00'),
(29, 27, 2, '10:00:00'),
(30, 26, 2, '10:00:00'),
(31, 26, 2, '12:00:00'),
(32, 26, 2, '22:50:00'),
(33, 26, 1, '22:30:00'),
(34, 26, 2, '04:00:00'),
(36, 25, 1, '22:00:00'),
(39, 29, 10, '06:00:00'),
(40, 15, 10, '15:00:00'),
(41, 30, 10, '03:00:00'),
(42, 30, 1, '16:34:00'),
(44, 31, 2, '16:09:00'),
(45, 31, 10, '19:12:00'),
(46, 31, 1, '16:12:00'),
(47, 31, 1, '22:12:00'),
(48, 32, 2, '17:08:00'),
(49, 32, 2, '17:12:00'),
(50, 33, 1, '17:08:00'),
(51, 34, 1, '15:09:00'),
(52, 35, 1, '18:39:00'),
(53, 36, 1, '19:46:00'),
(54, 37, 2, '23:11:00'),
(55, 38, 1, '21:11:00'),
(56, 39, 2, '20:11:00'),
(57, 40, 1, '19:18:00'),
(58, 40, 1, '12:38:00'),
(59, 40, 2, '11:38:00'),
(60, 46, 1, '18:39:00'),
(61, 46, 1, '18:39:00'),
(62, 47, 1, '08:47:00'),
(63, 48, 16, '15:30:00'),
(64, 49, 16, '15:30:00'),
(65, 50, 16, '20:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `lichchieu`
--

CREATE TABLE `lichchieu` (
  `id` int(11) NOT NULL,
  `id_phim` int(11) NOT NULL,
  `id_rap` bigint(20) UNSIGNED DEFAULT NULL,
  `ngay_chieu` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

--
-- Dumping data for table `lichchieu`
--

INSERT INTO `lichchieu` (`id`, `id_phim`, `id_rap`, `ngay_chieu`) VALUES
(10, 6, 1, '2026-11-27'),
(11, 7, 1, '2026-11-27'),
(12, 8, 1, '2026-12-01'),
(13, 8, 1, '2026-12-02'),
(14, 5, 1, '2026-12-04'),
(15, 6, 1, '2026-12-02'),
(16, 7, 1, '2026-12-09'),
(17, 7, 1, '2026-12-16'),
(19, 27, 1, '2026-12-23'),
(20, 27, 1, '2026-12-19'),
(21, 24, 2, '2026-01-03'),
(22, 24, 1, '2026-12-27'),
(23, 24, 2, '2026-04-22'),
(24, 27, 1, '2026-01-01'),
(25, 26, 1, '2026-12-30'),
(27, 29, 2, '2026-01-12'),
(30, 33, 1, '2026-01-12'),
(31, 33, 2, '2026-01-20'),
(32, 30, 2, '2026-01-21'),
(33, 25, 1, '2026-01-22'),
(34, 24, 1, '2026-01-19'),
(35, 25, 1, '2026-01-25'),
(36, 26, 1, '2026-01-20'),
(37, 5, 2, '2026-01-20'),
(38, 7, 1, '2026-01-20'),
(39, 22, 2, '2026-01-20'),
(46, 33, 1, '2026-01-21'),
(47, 38, 1, '2026-01-28'),
(48, 40, 2, '2026-04-11'),
(49, 40, 2, '2026-04-19'),
(50, 40, 2, '2026-04-20');

-- --------------------------------------------------------

--
-- Table structure for table `loaiphim`
--

CREATE TABLE `loaiphim` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

--
-- Dumping data for table `loaiphim`
--

INSERT INTO `loaiphim` (`id`, `name`) VALUES
(1, 'Kinh Dị'),
(2, 'Ngôn Tình'),
(3, 'Hài'),
(5, 'Ca nhạc'),
(8, 'Cổ Trang'),
(9, 'Hoạt Hình'),
(13, 'Hành Động'),
(14, 'Tình Cảm'),
(15, 'Tâm Lý');

-- --------------------------------------------------------

--
-- Table structure for table `loai_ghe`
--

CREATE TABLE `loai_ghe` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ten` varchar(100) NOT NULL,
  `gia` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `ma_tier` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loai_ghe`
--

INSERT INTO `loai_ghe` (`id`, `ten`, `gia`, `ma_tier`) VALUES
(1, 'Thường', 75000, 10),
(2, 'VIP', 95000, 20),
(3, 'Sweetbox', 150000, 30);

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_04_11_000001_create_tin_tuc_table', 1),
(5, '2026_04_12_000001_add_img_to_tin_tuc_table', 2),
(6, '2026_04_13_000001_add_rapchieu_room_link_and_payment_deadline', 2),
(7, '2026_04_14_000001_create_loai_ghe_and_combo_tables', 3),
(8, '2026_04_19_000002_add_id_rap_to_lichchieu', 4);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `phim`
--

CREATE TABLE `phim` (
  `id` int(11) NOT NULL,
  `tieu_de` varchar(255) NOT NULL,
  `daodien` varchar(255) NOT NULL,
  `dienvien` varchar(255) NOT NULL,
  `img` varchar(255) NOT NULL,
  `mo_ta` text NOT NULL,
  `date_phat_hanh` date NOT NULL,
  `thoi_luong_phim` int(11) NOT NULL,
  `id_loai` int(11) NOT NULL,
  `quoc_gia` varchar(255) NOT NULL,
  `gia_han_tuoi` int(11) NOT NULL,
  `link_trailer` varchar(5000) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

--
-- Dumping data for table `phim`
--

INSERT INTO `phim` (`id`, `tieu_de`, `daodien`, `dienvien`, `img`, `mo_ta`, `date_phat_hanh`, `thoi_luong_phim`, `id_loai`, `quoc_gia`, `gia_han_tuoi`, `link_trailer`) VALUES
(5, 'CỨU', 'Justine Triet', 'Sandra Hüller, Swann Arlaud, Milo Machado-Graner', 'sndhp_007c_g_vie-vn_68.58x101.6_.jpg', 'Sẽ ra sao nếu bạn mắc kẹt trên đảo hoang với tay sếp đáng ghét sau khi trở thành những người sống sót duy nhất trong một vụ rơi máy bay? Bỏ qua hiềm khích để cùng sinh tồn hay tiếp tục mang chuyện cũ ra khơi, câu chuyện sẽ được bật mí trong CỨU - một tác phẩm hài đen từ nhà 20th Century Studios sẽ ra mắt 30.01.2026', '2026-01-30', 113, 13, 'Anh', 18, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/dZdtN-Tce78?si=zqudwVQYo8d2xdOv\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(6, 'Búp bê', 'Scott Cawthon', 'Scott Cawthon, Leon Riskin, Allen Simpson', 'Năm đêm kinh hoàng.jpg', 'Scott Cawthon, Leon Riskin, Allen Simpson', '2026-12-14', 123, 9, 'Trung Quốc', 16, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/RdW5xbBhDfk?si=nyTKv1Gzf0-6s21k\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(7, 'ĐỒI CÂM LẶNG: ÁC MỘNG TRONG SƯƠNG', 'Nguyễn Quang Dũng', ' Trấn Thành, Nguyễn Trinh Hoan, Nguyen Tri Vien', '1200x1800-silent-hill.jpg', 'Sau khi nhận được lá thư bí ẩn từ người bạn gái đã mất, James Sunderland cảm thấy bị thu hút bởi thị trấn Silent Hill và quyết định đặt chân đến đó, một thị trấn từng quen thuộc nay đã chìm trong bóng tối. Hàng loạt những thực thể quái quỷ như Kim Tự Tháp Đỏ, Y Tá Quỷ đang chờ đợi anh ta.', '2026-01-23', 106, 13, 'Việt Nam', 13, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/hktzirCnJmQ?si=4x--iJO1e1QnLPFj\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(8, 'THE MARVELS', ' Nia DaCosta', 'Brie Larson, Samuel L. Jackson, Zawe Ashton', 'Biệt đội Marvels.jpg', 'Carol Danvers bị vướng vào sức mạnh của Kamala Khan và Monica Rambeau, buộc họ phải hợp tác với nhau để cứu vũ trụ.', '2026-11-09', 233, 2, 'Mỹ', 13, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/rX1znA4na5I?si=3csEmDaichYD6QBZ\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(22, 'QUỶ LÙN TINH NGHỊCH: ĐỒNG TÂM HIỆP NHẠC', 'Walt Dohrn, Tim Heitz', 'Anna Kendrick, Zooey Deschanel, Justin Timberlake', 'wolfoo và hòn đảo kỳ bí.jpg', 'Sự xuất hiện đột ngột của John Dory, anh trai thất lạc đã lâu của Branch mở ra quá khứ bí mật được che giấu bấy lâu nay của Branch. Đó là quá khứ về một ban nhạc có tên BroZone từng rất nổi tiếng nhưng đã tan rã. Hành trình đi tìm lại các thành viên để làm một ban nhạc như xưa trở thành chuyến phiêu lưu âm nhạc đầy cảm xúc, tràn trề hi vọng về một cuộc sum họp gia đình tuyệt với nhất.', '2026-11-23', 85, 3, 'Mỹ', 6, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/izi44lM_HSo?si=I5JLlxyg-9NKl5nN\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(24, 'CHÚA TỂ CỦA NHỮNG CHIẾC NHẪN - SỰ TRỞ VỀ CỦA NHÀ VUA ', 'Peter Jackson', 'Elijah Wood, Viggo Mortensen, Ian McKellen,...', 'la.jpg', 'Chương cuối cùng của loạt phim Chúa Tể Của Những Chiếc Nhẫn mang tới trận chiến cuối cùng giữa thiện và ác cùng tương lai của Trung Địa. Frodo và Sam đến với Mordor trên hành trình phá hủy chiếc nhẫn, trong khi Aragon tiếp tục lãnh đạo nhóm của mình chống lại đoàn quân của Sauron. Phần phim thứ ba này được coi là thành công nhất cả loạt phim trên khía cạnh thương mại và phê bình, với doanh thu toàn cầu vượt mốc 1 tỷ đô la cùng 11 giải Oscar danh giá. (Chiếu lại từ 29/11/2026)', '2026-12-26', 125, 1, 'Ấn Độ', 18, '<iframe width=\"560px\" height=\"315px\" src=\"https://www.youtube.com/embed/4qhMENRhQxo?si=fUzhrjWRsv5t6yfF\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(25, 'BỐ GIÀ TRỞ LẠI', 'Nam Dae-jung', 'Kang Ha-neul, Jung So-min, Kim Sun-young, Lim Chul-hyung, Yoon Kyung-ho, Jo Min-soo,....', 'bgtl-poster_doc.jpg', 'Bộ phim kể về ông Đằng, một trinh sát ngầm tưởng chừng được khép lại quá khứ đầy máu lửa – buộc phải dấn thân vào một cuộc chiến khốc liệt khi con gái ông, Yến, bất ngờ bị bắt cóc. Cuộc giải cứu con gái không chỉ là một hành trình đầy kịch tính, kết hợp giữa yếu tố hành động chống lại cái ác một cách không khoan nhượng mà còn là một hành trình hàn gắn tình cảm gia đình của ông sau những rạn nứt, đổ vỡ.', '2026-12-20', 95, 13, 'Hàn Quốc', 16, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/081I7DXNknc?si=S1UeeKF1caKSTcAJ\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(26, 'LINH TRƯỞNG', 'Trần Hữu Tấn', 'Hoàng Hà, Võ Điền Gia Huy, Huỳnh Thanh Trực, NSƯT Chiều Xuân, Nghệ sĩ Viết Liên, NSND Ngọc Thư, Nguyễn Hữu Tiến, Nguyễn Phước Lộc, Nghinh Lộc, Lý Hồng Ân, Vũ Đức Ngọc…', 'prm_miniteaser_700x1000.jpg', 'Khi kì nghỉ của nhóm bạn bỗng hóa cơn ác mộng kinh hoàng về nỗi sợ và bản năng sinh tồn.', '2026-01-23', 89, 13, 'Việt Nam', 18, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/Ac5PuRpFeRU?si=FCxQZOQ2_88BleIl\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(27, 'HÀM CÁ MẬP', 'Victor Vũ', 'Kaity Nguyễn - Thuận Nguyễn - NSƯT Quang Thắng - NSƯT Kim Oanh - Đinh Ngọc Diệp - Anh Dũng - Quốc Huy - Bé Lưu Ly', 'jaw_imax_700x1000.jpg', 'Sau sự cố một người phụ nữ trẻ bị cá mập sát hại khi đang bơi gần bãi tắm của thị trấn du lịch Amity thuộc New England, cảnh sát trưởng Martin Brody đã muốn đóng cửa các bãi biển. Thế nhưng, thị trưởng Larry Vaughn lại ngăn cản vì lo sợ thị trấn sẽ kiệt quệ do mất nguồn doanh thu từ du khách. Nhà ngư học Matt Hooper cùng thuyền trưởng lão luyện Quint đã đề nghị hỗ trợ Brody truy bắt con quái vật khát máu. Bộ ba dấn thân vào cuộc chiến kịch tính giữa con người và thiên nhiên.', '2026-01-23', 124, 1, 'Việt Nam', 16, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/TtS_V55VcxA?si=NnMnDilitNBaTXOF\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(29, 'Bảy Viên Ngọc Rồng Siêu Cấp: Siêu Anh Hùng', 'Tokuda', 'Masako Nozawa,Toshio Furukawa,Yuko Minaguchi,...', 'poster.jpg', 'Đội quân Ruy Băng Đỏ đã bị Son Goku tiêu diệt. Thế nhưng, những kẻ kế nghiệp của chúng đã tạo ra hai chiến binh Android mới là Gamma 1 và Gamma 2. Hai Android này tự nhận mình là “Siêu anh hùng”. Chúng bắt đầu tấn công Piccolo và Gohan… Mục tiêu của Đội quân Ruy Băng Đỏ mới này là gì? Trước nguy cơ cận kề, đã đến lúc các siêu anh hùng thực thụ phải thức tỉnh!', '2026-12-23', 128, 8, 'Nhật Bản', 12, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/cQoNi0BVkj8?si=noUmGcjm6CJn8Rm0\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(30, 'BẰNG CHỨNG SINH TỬ', 'Sam Wrench', 'Taylor Swift', '350x495-mercy.jpg', 'Phim lấy bối cảnh tương lai, khi xã hội vận hành tòa án Mercy – một hệ thống xét xử do AI điều khiển, dựa trên dữ liệu từ camera và thiết bị điện tử để đưa ra phán quyết. Thanh tra Raven bị tình nghi sát hại vợ và chỉ có 90 phút, cùng dữ liệu từ Mercy để chứng minh mình vô tội.', '2026-01-23', 100, 13, 'Mỹ', 12, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/cwLAor_smGw?si=2xnYd5m-iCFpB-Yn\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(31, 'WONKA', 'Paul King', 'Timothée Chalamet, Hugh Grant, Rowan Atkinson, Matt Lucas, Mathew Baynton.', '700x1000_22_.jpg', 'Dựa trên nhân vật từ quyến sách gối đầu giường của các em nhỏ trên toàn thế giới \"Charlie và Nhà Máy Sôcôla\" và phiên bản phim điện ảnh cùng tên vào năm 2005, WONKA kể câu chuyện kỳ diệu về hành trình của nhà phát minh, ảo thuật gia và nhà sản xuất sôcôla vĩ đại nhất thế giới trở thành WILLY WONKA đáng yêu mà chúng ta biết ngày nay. Từ đạo diễn loạt phim Paddington và nhà sản xuất loạt phim chuyển thể đình đám Harry Potter, WONKA hứa hẹn sẽ là một bộ phim đầy vui nhộn và màu sắc cho khán giả dịp Lễ Giáng Sinh năm nay.', '2026-12-17', 116, 9, 'Anh', 13, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/1JHj4hc5MEI?si=buPaabXX7WVAd61P\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(33, 'AVATAR 3: LỬA VÀ TRO TÀN', 'vfdv', 'df', 'cgv_350x495_1_2.jpg', 'Avatar: Lửa Và Tro Tàn lấy bối cảnh một năm sau khi gia đình Sully định cư tại bộ tộc Metkayina. Jake (Sam Worthington) và Neytiri (Zoe Saldaña) cùng các thành viên đang phải vật lộn với nỗi đau sau cái chết của Neteyam (Jamie Flatters). ', '2026-12-21', 197, 13, 'dfb', 32, '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/L3t9jW4eRAs?si=OwjViaUsQ2yMosxw\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>'),
(38, 'TIỂU YÊU QUÁI NÚI LÃNG LÃNG', 'Shui Yu', 'Ziping Chen,Yang Lu,Wenliang Dong', '350x495-nobodu_1.jpg', 'Giữa thế đạo mà \"kẻ mạnh làm vua\", một nhóm tiểu yêu quái vô danh và tầm thường gồm Heo, Ếch, Chồn và Khỉ Đột vốn chỉ quen bị bắt nạt và xua đuổi, đã quyết tâm hợp lực thay đổi số phận. Chúng quyết định thực hiện một phen đánh cược điên rồ khi giả danh đoàn thỉnh kinh, vượt vạn dặm tới Tây Thiên để cầu xin Phật Tổ sự bất tử và vang danh. Hành trình hài hước và đầy tính nhân văn đã chinh phục trái tim người xem, đưa “Tiểu yêu quái núi Lãng Lãng” trở thành tác phẩm phim hoạt hình 2D đạt doanh thu cao nhất Trung Quốc mọi thời đại.', '2026-01-23', 118, 13, 'Trung Quốc', 0, 'https://www.youtube.com/watch?v=D6vLPsyMSUY'),
(39, 'HẸN EM NGÀY NHẬT THỰC', 'Lê Thiện Viễn', 'Đoàn Thiên Ân, Khương Lê, NSND Lê Khanh, Huỳnh Phương, Nguyên Thảo, NSND Kim Xuân, Thanh Sơn, Hứa Vĩ Văn, Lâm Vỹ Dạ, Hứa Minh Đạt.', '1776002761_470wx700h-nhatthuc.jpg', 'Năm 1995, khi đang đứng trước một quyết định quan trọng của cuộc đời, Ân bất ngờ bị kéo trở lại quá khứ bởi những bức thư tình chưa từng trao tay. Hành trình tìm gặp Thiên - mối tình đầu từng khắc sâu trong tim - đưa cô về lại thôn xóm Trà Mây năm xưa, nơi những ký ức ngọt ngào xen lẫn tổn thương vẫn chưa hề nguôi ngoai. Trong khoảnh khắc định mệnh khi hai người bất ngờ chạm mặt, những bí mật bị che giấu suốt nhiều năm dần hé lộ, buộc Ân phải đối diện với sự thật và lựa chọn con đường cho riêng mình. “Hẹn Em Ngày Nhật Thực” là câu chuyện tình yêu đầy cảm xúc về những điều chưa nói, về tình yêu vĩnh cửu và câu hỏi day dứt: nếu còn cơ hội, ta có dám tin vào trái tim mình một lần nữa?', '2026-03-30', 118, 14, 'Việt Nam', 16, 'https://www.youtube.com/watch?v=niPGexbd6pM'),
(40, 'BẪY TIỀN', 'Oscar Dương', 'Liên Bỉnh Phát, Tam Triều Dâng, Kiều Oanh, Lê Hải, Mai Cát Vi và một số diễn viên khác', '1776076555_ba_y_tie_n_-_payoff_poster_-_kc_10042026.jpg', 'When a sudden phone scam strikes, Dang Thuc—who once believed he had a stable life in his hands—is pulled into a dangerous spiral of money, family, and trust, where every choice costs not only cash, but also the very people he loves.', '2026-04-10', 113, 15, 'Việt Nam', 16, 'https://www.youtube.com/watch?v=oRUSnFHQU2I');

-- --------------------------------------------------------

--
-- Table structure for table `phongchieu`
--

CREATE TABLE `phongchieu` (
  `id` int(11) NOT NULL,
  `id_rap` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

--
-- Dumping data for table `phongchieu`
--

INSERT INTO `phongchieu` (`id`, `id_rap`, `name`) VALUES
(1, 1, 'P101'),
(2, 2, 'P102'),
(10, 0, 'P109'),
(15, 1, 'P103'),
(16, 2, 'Phòng 03');

-- --------------------------------------------------------

--
-- Table structure for table `rapchieu`
--

CREATE TABLE `rapchieu` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(190) NOT NULL,
  `dia_chi` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rapchieu`
--

INSERT INTO `rapchieu` (`id`, `name`, `dia_chi`) VALUES
(1, 'CinePass Hà Đông', NULL),
(2, 'CinePass Quốc Thanh (TP.HCM)', '271 Nguyễn Trãi, Phường Cầu Ông Lãnh,Thành Phố Hồ Chí Minh');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `taikhoan`
--

CREATE TABLE `taikhoan` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `user` varchar(255) NOT NULL,
  `pass` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `dia_chi` varchar(255) NOT NULL,
  `vai_tro` int(11) NOT NULL,
  `img` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

--
-- Dumping data for table `taikhoan`
--

INSERT INTO `taikhoan` (`id`, `name`, `user`, `pass`, `email`, `phone`, `dia_chi`, `vai_tro`, `img`) VALUES
(1, 'Kháchhang', '', '123456', '', '0366508004', 'TPHCM', 0, ''),
(2, '', 'ngocsang2', '12345678', '', '', '', 0, ''),
(6, '', 'ngocsang4', '', '', '0358835442', '', 0, ''),
(7, '', 'ngocsang5', '1234', '', '', '', 0, ''),
(9, 'ngocsang1', 'ngocsang1', '12345', 'hangocsang2001@gmail.com', '1234', 'hcm', 0, ''),
(10, 'Ngọc Sáng', 'admin2', '1234', 'hangocsang2001@gmail.com', '1234567890', 'TPHCM', 2, ''),
(12, 'talon', 'taloi123', '12345678', 'llo667527@gmail.com', '0366508004', 'Ấn độ', 0, ''),
(13, 'demoweb', 'demoweb', 'demoweb', 'nnn@gmail.com', '0987666644', 'hcm', 0, ''),
(14, 'nhanvien', 'nhanvien', '1234', 'nhanvien@gmail.com', '0987666642', 'nhanvien', 1, ''),
(15, 'ngocsang3', 'ngocsang3', '', '', '', 'tphcm2', 0, ''),
(16, '', 'huynhminhtai', '1234', '', '', '', 0, ''),
(19, 'ngocsang2', 'ngocsang2', '1234', 'hangocsang20012@gmail.com', '0123451231', 'abcbs', 2, ''),
(20, 'nguyen anh', 'mmzzl1', 'huyhan', 'hdautobank@gmail.com', '0388284444', 'aaa', 0, '');

-- --------------------------------------------------------

--
-- Table structure for table `tin_tuc`
--

CREATE TABLE `tin_tuc` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tieu_de` varchar(500) NOT NULL,
  `img` varchar(255) DEFAULT NULL,
  `trich_dan` text DEFAULT NULL,
  `noi_dung` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tin_tuc`
--

INSERT INTO `tin_tuc` (`id`, `tieu_de`, `img`, `trich_dan`, `noi_dung`, `created_at`, `updated_at`) VALUES
(1, 'THÔNG BÁO VỀ SỰ CỐ BUỔI CHIẾU REBROADCAST BTS WORLD TOUR \'ARIANG\' IN GOYANG NGÀY 12/4', NULL, NULL, 'Kính gửi Quý khách hàng, CGV Việt Nam xin gửi lời xin lỗi chân thành đến tất cả các Quý khách hàng đã yêu mến, mua vé và dành thời gian quý báu để đến tham dự sự kiện re-broadcast BTS World Tour \'ARIANG\' in Goyang (Day 2) vào ngày hôm nay, 12/04.\r\nDo gặp phải sự cố kỹ thuật bất khả kháng về đường truyền tín hiệu tiếp sóng từ Hàn Quốc trên toàn hệ thống tại Việt Nam, buổi chiếu đã phải trì hoãn để khắc phục trong hơn 1 giờ đồng hồ và cuối cùng chúng tôi rất lấy làm tiếc khi buộc lòng phải huỷ buổi chiếu ngày hôm nay sau nhiều nỗ lực chờ đợi tín hiệu từ nguồn phát sóng.\r\nTrong nỗ lực nhằm khắc phục sự cố một cách tối đa, CGV xin được đưa ra hướng giải quyết tối ưu nhất với mong muốn bù đắp cho các trải nghiệm chưa được trọn vẹn của Quý khách hàng:\r\n1. Hoàn tiền 100%: Toàn bộ khách hàng sở hữu vé xem re-broadcast ngày hôm nay (12/04) sẽ được hoàn lại toàn bộ giá trị vé thông qua đúng kênh thanh toán mà Quý khách đã sử dụng.\r\n+ Khách hàng mua vé qua thẻ ngân hàng hoặc thẻ tín dụng ngân hàng nội địa và quốc tế sẽ được hoàn sau 7-45 ngày làm việc tuỳ theo quy định từng ngân hàng.\r\n2. Quà tặng tri ân: CGV xin gửi tặng thêm 02 voucher vé xem phim 2D đến mỗi khách hàng mua vé sự kiện re-broadcast ngày 12/4.\r\n+ Khách hàng hôm nay chưa nhận được voucher vé 2D xin vui lòng quay lại rạp đã mua vé re-broadcast để chúng tôi có thể gửi quà tặng này đến các bạn.\r\n3. Quà tặng chính thức từ sự kiện re-broadcast: với mỗi vé xem sự kiện re-broadcast ngày 12/4, CGV vẫn sẽ gửi tặng quý khách 01 poster A4 và 01 ticket Goyang.\r\n+ Khách hàng hôm nay chưa nhận được poster và ticket, xin vui lòng quay lại rạp đã mua vé re-broadcast để chúng tôi có thể gửi quà tặng này đến các bạn.\r\nHỗ trợ trực tiếp: Trong trường hợp Quý khách cần hỗ trợ thêm thông tin, Quý khách vui lòng liên hệ hotline 19006017, hoặc nhắn tin trực tiếp vào fanpage CGV Cinemas Việt Nam.\r\nMột lần nữa, chúng tôi xin gửi lời xin lỗi chân thành tới Quý Khách và cộng đồng người hâm mộ về sự cố không mong muốn này. Rất mong các bạn có thể thông cảm và tiếp tục ủng hộ những buổi chiếu sắp tới của BTS World Tour ‘Arirang’ tại hệ thống rạp CGV Việt Nam.\r\nTrân trọng.', '2026-04-12 07:59:12', '2026-04-12 07:59:32'),
(2, 'CHỈ CÓ TẠI SNEAKSHOW \"PHÍ PHÔNG\" TẠI CGV!', NULL, NULL, '1. NỘI DUNG:\r\n\r\nKhách hàng khi mua 02 vé xem PHÍ PHÔNG: QUỶ MÁU RỪNG THIÊNG, sẽ được nhận 01 khăn Tây Bắc CGV độc quyền (mẫu ngẫu nhiên).\r\n\r\nÁp dụng tặng lũy tiến. Ví dụ cụ thể:\r\n\r\n- 02 vé tặng 01 khăn.\r\n\r\n- 04 vé tặng 02 khăn.\r\n\r\n- …\r\n\r\n\r\n2. THỜI GIAN\r\n\r\n- Áp dụng cho các suất chiếu SNEAKSHOW từ 16/04 đến 19/04/2026.\r\n\r\n- Mua vé trước ngày 16/04 nhưng thỏa điều kiện suất chiếu SNEAKSHOW từ 16/04 – 19/04 thì vẫn được áp dụng.\r\n\r\n- Ngày bắt đầu nhận quà: từ ngày 16/04/2026 đến hết ngày 19/04/2026 hoặc kết thúc sớm hơn ngay khi hết số lượng quà tặng.\r\n\r\n\r\n3. RẠP ÁP DỤNG\r\n\r\n- Hà Nội: CGV Vincom Times City, CGV Vincom D Capitable.\r\n\r\n- TP. HCM: CGV Bình Dương Square, CGV Gigamall Thủ Đức.\r\n\r\n\r\n4. KÊNH ÁP DỤNG:\r\n\r\n- CGV member mua Online qua Web CGV và App CGV .\r\n\r\n*KHÔNG ÁP DỤNG khi mua qua kênh API của các đối tác khác.\r\n\r\n- Và CGV member khi mua vé offline trực tiếp tại quầy.\r\n\r\n(giao dịch tích điểm và không tích điểm đều được áp dụng).\r\n\r\n\r\n5. ĐIỀU KIỆN & ĐIỀU KHOẢN\r\n\r\n- Mua vé tại rạp nào thì nhận quà ở rạp đó. Khách thỏa điều kiện trước nhận coupon trước.\r\n\r\n- Các vé thỏa điều kiện chương trình cần thực hiện trong cùng một giao dịch, đặt cho cùng suất chiếu.\r\n\r\n- Số lượng quà tặng có hạn. Chương trình có thể kết thúc sớm hơn thời hạn ngay khi đã phát hết quà tại từng rạp.\r\n\r\n- Quà khăn Tây Bắc được tặng mẫu ngầu nhiên, quà để lưu niệm và sưu tầm, không có giá trị quy đổi thành vé xem phim hoặc các sản phẩm/dịch vụ khác.\r\n\r\n- Các chương trình dành cho thẻ thành viên CGV như U22, HSSV, Culture Day, Happy Day vẫn áp dụng miễn không xuất vé 0 VND và thỏa điều kiện là khách hàng thành viên CGV.\r\n\r\n- Áp dụng cho tất cả các hình thức thanh toán.\r\n\r\n- Không áp dụng đổi quà đối với những khách hàng đã mua vé nhận Coupon mà hoàn lại vé.\r\n\r\n- Không áp dụng chương trình cho mọi loại Vé 0đ, CGVians.\r\n\r\n- Không áp dụng cho các vé mua qua đối tác thứ 3 như Zalopay, Momo,... và các ứng dụng ngân hàng khác.\r\n\r\n- Không áp dụng đồng thời cùng chương trình khuyến mãi khác tại CGV.\r\n\r\n- Không áp dụng tách, gộp hóa đơn để tham gia chương trình.\r\n\r\n- Trong mọi trường hợp CGV là người quyết định cuối cùng.', '2026-04-12 08:00:36', '2026-04-12 08:00:36');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ve`
--

CREATE TABLE `ve` (
  `id` int(11) NOT NULL,
  `id_phim` int(11) NOT NULL,
  `id_thoi_gian_chieu` int(11) NOT NULL,
  `id_ngay_chieu` int(11) NOT NULL,
  `id_tk` int(11) NOT NULL,
  `ghe` varchar(255) NOT NULL,
  `combo` text NOT NULL,
  `price` varchar(10) NOT NULL,
  `id_hd` int(11) NOT NULL,
  `trang_thai` tinyint(4) NOT NULL DEFAULT 0,
  `ngay_dat` datetime NOT NULL,
  `cho_thanh_toan_den` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

--
-- Dumping data for table `ve`
--

INSERT INTO `ve` (`id`, `id_phim`, `id_thoi_gian_chieu`, `id_ngay_chieu`, `id_tk`, `ghe`, `combo`, `price`, `id_hd`, `trang_thai`, `ngay_dat`, `cho_thanh_toan_den`) VALUES
(296, 33, 44, 31, 1, 'E8,D7,D6,D4,D5', 'Combo-Halo ', '1259000', 290, 2, '2026-01-19 13:55:03', NULL),
(297, 33, 44, 31, 1, 'B9,B8,B7,B6,B5', '', '500000', 291, 1, '2026-01-19 13:58:31', NULL),
(298, 33, 44, 31, 1, 'G7,G6', 'Combo-Halo ', '859000', 292, 0, '2026-01-19 14:01:09', NULL),
(299, 33, 44, 31, 13, 'H4,H5,B3,C3,E4,E5', 'Combo-Wish-C1 , Combo-Halo ', '1584000', 293, 2, '2026-01-19 14:27:02', NULL),
(300, 25, 50, 33, 13, 'D6,D5,C4,B4,A4', 'Combo-Halo ', '959000', 294, 2, '2026-01-19 14:29:38', NULL),
(301, 33, 44, 31, 15, 'C7,E6,G5,G6,G7', 'Combo-Hủy-Diệt , Combo-Halo ', '1658000', 295, 1, '2026-01-19 16:29:29', NULL),
(302, 33, 44, 31, 16, 'G3,E2,F2,F3,E3', 'Combo-Coca , Combo-Halo ', '1418000', 296, 1, '2026-01-19 16:36:18', NULL),
(303, 5, 54, 37, 16, 'E5,D5,C5', '', '500000', 297, 0, '2026-01-19 17:11:43', NULL),
(304, 5, 54, 37, 16, 'E5,D5,C5', '', '500000', 298, 1, '2026-01-19 17:11:43', NULL),
(305, 7, 55, 38, 16, 'E4', '', '200000', 299, 1, '2026-01-19 17:14:02', NULL),
(306, 22, 56, 39, 16, 'A3', '', '100000', 300, 1, '2026-01-19 17:15:23', NULL),
(307, 28, 57, 40, 16, 'D5,C5,B5', '', '400000', 301, 1, '2026-01-19 17:18:36', NULL),
(308, 33, 44, 31, 16, 'D6', '', '200000', 302, 0, '2026-01-19 17:24:59', NULL),
(309, 33, 44, 31, 16, 'D6', '', '200000', 303, 0, '2026-01-19 17:25:00', NULL),
(310, 28, 57, 40, 15, 'F5,E5,E4,D4,C4,B4', 'Combo-Halo ', '1259000', 304, 0, '2026-01-23 10:40:53', NULL),
(311, 33, 60, 46, 18, 'D5,D4', 'Combo-Hủy-Diệt ', '599000', 305, 1, '2026-01-20 16:38:36', NULL),
(312, 5, 10, 14, 9, 'B10,A10,B01,A01', '', '400000', 306, 0, '2026-03-06 08:21:55', NULL),
(313, 5, 10, 14, 9, 'A01', '', '100000', 307, 0, '2026-03-24 13:17:29', NULL),
(314, 5, 10, 14, 9, 'A10', '', '100000', 308, 0, '2026-03-24 13:18:11', NULL),
(315, 5, 10, 14, 9, 'A10', '', '100000', 309, 0, '2026-03-24 13:21:32', NULL),
(316, 5, 10, 14, 9, 'A10', '', '100000', 310, 0, '2026-03-24 13:28:40', NULL),
(317, 5, 10, 14, 9, 'H06', '', '300000', 311, 0, '2026-03-24 13:32:23', NULL),
(318, 5, 10, 14, 9, 'D06', '', '200000', 312, 0, '2026-03-24 13:39:31', NULL),
(319, 8, 12, 13, 9, 'B09,B10,A09,A10', '', '400000', 313, 0, '2026-03-24 13:47:06', NULL),
(320, 8, 12, 13, 9, 'A09,B10,B09,A10', '', '400000', 314, 0, '2026-03-24 13:47:17', NULL),
(321, 5, 10, 14, 9, 'A01', '', '10', 315, 0, '2026-04-12 13:27:54', NULL),
(322, 6, 6, 10, 9, 'A10,A09,A08', '', '30', 316, 0, '2026-04-12 14:25:40', NULL),
(323, 7, 7, 11, 9, 'A10', '', '10', 317, 1, '2026-04-12 14:36:14', NULL),
(324, 7, 7, 11, 9, 'A09', '', '10', 318, 1, '2026-04-13 10:29:51', NULL),
(325, 7, 7, 11, 9, 'A08,A07', '', '20', 319, 1, '2026-04-16 05:54:37', NULL),
(326, 40, 65, 50, 9, 'A10', 'Combo Đôi x1', '204000', 320, 1, '2026-04-19 10:29:31', NULL),
(327, 40, 65, 50, 9, 'A09', '', '75000', 321, 1, '2026-04-19 10:36:31', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `binhluan`
--
ALTER TABLE `binhluan`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `id_phim` (`id_phim`) USING BTREE,
  ADD KEY `id_user` (`id_user`) USING BTREE;

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `combo`
--
ALTER TABLE `combo`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `combo_slug_unique` (`slug`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `hoa_don`
--
ALTER TABLE `hoa_don`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `khung_gio_chieu`
--
ALTER TABLE `khung_gio_chieu`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `id_lich_chieu` (`id_lich_chieu`) USING BTREE,
  ADD KEY `id_phong` (`id_phong`) USING BTREE;

--
-- Indexes for table `lichchieu`
--
ALTER TABLE `lichchieu`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `id_phim` (`id_phim`) USING BTREE;

--
-- Indexes for table `loaiphim`
--
ALTER TABLE `loaiphim`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- Indexes for table `loai_ghe`
--
ALTER TABLE `loai_ghe`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `loai_ghe_ma_tier_unique` (`ma_tier`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `phim`
--
ALTER TABLE `phim`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `id_loai` (`id_loai`) USING BTREE;

--
-- Indexes for table `phongchieu`
--
ALTER TABLE `phongchieu`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `id_rap` (`id_rap`) USING BTREE;

--
-- Indexes for table `rapchieu`
--
ALTER TABLE `rapchieu`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- Indexes for table `tin_tuc`
--
ALTER TABLE `tin_tuc`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- Indexes for table `ve`
--
ALTER TABLE `ve`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `id_tk` (`id_tk`) USING BTREE,
  ADD KEY `ve_ibfk_2` (`id_thoi_gian_chieu`) USING BTREE,
  ADD KEY `id_ngay_chieu` (`id_ngay_chieu`) USING BTREE;

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `binhluan`
--
ALTER TABLE `binhluan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `combo`
--
ALTER TABLE `combo`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hoa_don`
--
ALTER TABLE `hoa_don`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=322;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `khung_gio_chieu`
--
ALTER TABLE `khung_gio_chieu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `lichchieu`
--
ALTER TABLE `lichchieu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `loaiphim`
--
ALTER TABLE `loaiphim`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `loai_ghe`
--
ALTER TABLE `loai_ghe`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `phim`
--
ALTER TABLE `phim`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `phongchieu`
--
ALTER TABLE `phongchieu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `rapchieu`
--
ALTER TABLE `rapchieu`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `taikhoan`
--
ALTER TABLE `taikhoan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `tin_tuc`
--
ALTER TABLE `tin_tuc`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ve`
--
ALTER TABLE `ve`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=328;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `binhluan`
--
ALTER TABLE `binhluan`
  ADD CONSTRAINT `binhluan_ibfk_1` FOREIGN KEY (`id_phim`) REFERENCES `phim` (`id`),
  ADD CONSTRAINT `binhluan_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `taikhoan` (`id`);

--
-- Constraints for table `lichchieu`
--
ALTER TABLE `lichchieu`
  ADD CONSTRAINT `lichchieu_ibfk_1` FOREIGN KEY (`id_phim`) REFERENCES `phim` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
