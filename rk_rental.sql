-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 05, 2026 at 10:49 AM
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
-- Database: `rk_rental`
--

-- --------------------------------------------------------

--
-- Table structure for table `bikes`
--

CREATE TABLE `bikes` (
  `id` int(11) NOT NULL,
  `model_name` varchar(100) DEFAULT NULL,
  `brand` varchar(50) DEFAULT NULL,
  `plate_number` varchar(20) DEFAULT NULL,
  `rental_rate` decimal(10,2) DEFAULT NULL,
  `status` enum('available','rented','maintenance') DEFAULT 'available',
  `category` enum('Sportbike','Scooter','Adventure','Cruiser','Touring','Naked') DEFAULT 'Sportbike',
  `maintenance_notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bikes`
--

INSERT INTO `bikes` (`id`, `model_name`, `brand`, `plate_number`, `rental_rate`, `status`, `category`) VALUES
(2, '1000', 'NINJA', 'AAA123', 2500.00, 'available', 'Sportbike'),
(6, '400', 'NINJA', 'ZZZ123', 1800.00, 'available', 'Sportbike'),
(7, 'S1000', 'BMW', 'abc123', 2500.00, 'available', 'Sportbike');

-- --------------------------------------------------------

--
-- Table structure for table `rentals`
--

CREATE TABLE `rentals` (
  `id` int(11) NOT NULL,
  `bike_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `contact_no` varchar(11) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `id_type_1` varchar(100) DEFAULT NULL,
  `id_type_2` varchar(100) DEFAULT NULL,
  `id_photo_1` varchar(255) DEFAULT NULL,
  `id_photo_2` varchar(255) DEFAULT NULL,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `paid_amount` decimal(10,2) DEFAULT 0.00,
  `processed_by` int(11) DEFAULT NULL,
  `status` enum('active','returned','reserved','cancelled') DEFAULT 'active',
  `late_fee` decimal(10,2) DEFAULT 0.00,
  `deposit_type` varchar(50) DEFAULT 'Cash',
  `deposit_details` varchar(255) DEFAULT '2,000'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rentals`
--

INSERT INTO `rentals` (`id`, `bike_id`, `customer_name`, `contact_no`, `email`, `id_type_1`, `id_type_2`, `id_photo_1`, `id_photo_2`, `start_date`, `end_date`, `total_price`, `paid_amount`, `processed_by`, `status`, `late_fee`, `deposit_type`, `deposit_details`) VALUES
(23, 2, 'asd', NULL, NULL, 'Driver License', 'National ID', 'ID1_1771404738_415492359_1068264074293649_3776543007067602265_n.png', 'ID2_1771404738_410646002_316200798077229_6186403889589899952_n.png', '2026-02-18 16:51:00', '2026-03-03 20:03:33', 5000.00, 0.00, 4, 'returned', 1200.00, 'Cash', '2,000'),
(24, 6, 'Billy Jean', NULL, NULL, 'Driver License', 'National ID', 'ID1_1771406999_410919042_1562553741248174_7959004033164654341_n.png', 'ID2_1771406999_413929857_390768720122811_7813620212553504672_n.png', '2026-02-18 17:28:00', '2026-02-20 17:28:00', 3600.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(25, 2, 'shaun de guzman', NULL, NULL, 'Driver License', 'National ID', 'ID1_1771413431_logo1.png', 'ID2_1771413431_415492359_1068264074293649_3776543007067602265_n.png', '2026-02-18 19:16:00', '2026-02-20 19:16:00', 5000.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(26, 2, 'cj clado', NULL, NULL, 'Driver License', 'National ID', 'ID1_1771416012_413447374_1420015038922820_789147575640580685_n.png', 'ID2_1771416012_385537954_334806206066484_8668804711385259080_n.png', '2026-02-18 19:59:00', '2026-02-20 19:59:00', 5000.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(27, 7, 'jojoy pollente', NULL, NULL, 'Driver License', 'Postal ID', 'ID1_1771422129_410919042_1562553741248174_7959004033164654341_n.png', 'ID2_1771422129_haha.jpg', '2026-02-18 21:40:00', '2026-02-21 21:40:00', 7500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(28, 2, 'rosemarie bacani', NULL, NULL, 'Driver License', 'National ID', 'ID1_1771479749_385537954_334806206066484_8668804711385259080_n (1).png', 'ID2_1771479749_385537954_334806206066484_8668804711385259080_n.png', '2026-02-19 13:41:00', '2026-02-21 13:41:00', 5000.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(29, 7, 'Ollie Queen', NULL, NULL, 'Driver License', 'National ID', 'ID1_1771572852_411166220_742156631184641_6881782912854650236_n.png', 'ID2_1771572852_410646002_316200798077229_6186403889589899952_n.png', '2026-02-20 15:33:00', '2026-02-22 15:33:00', 5000.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(30, 2, 'hatfpdgasdfasdfasdf', NULL, NULL, 'Driver License', 'National ID', 'ID1_1771662960_413929857_390768720122811_7813620212553504672_n.png', 'ID2_1771662960_410787105_1435551410329115_2227536919119529748_n.png', '2026-02-21 16:35:00', '2026-02-22 16:35:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(31, 6, 'qwerty', NULL, NULL, 'Driver License', 'National ID', 'ID1_1772089227_410787105_1435551410329115_2227536919119529748_n.png', 'ID2_1772089227_385537954_334806206066484_8668804711385259080_n (1).png', '2026-02-26 14:59:00', '2026-02-27 14:59:00', 1800.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(32, 7, 'sadwa', NULL, NULL, 'Driver License', 'National ID', 'ID1_1772089370_410919042_1562553741248174_7959004033164654341_n.png', 'ID2_1772089370_411166220_742156631184641_6881782912854650236_n.png', '2026-02-26 15:01:00', '2026-02-26 15:03:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(33, 2, 'frsgd', NULL, NULL, 'Driver License', 'National ID', 'ID1_1772089714_410787105_1435551410329115_2227536919119529748_n.png', 'ID2_1772089714_411166220_742156631184641_6881782912854650236_n.png', '2026-02-26 15:08:00', '2026-02-26 15:10:00', 2500.00, 0.00, 4, 'returned', 400.00, 'Cash', '2,000'),
(34, 2, 'asdsadsadsadsa', NULL, NULL, 'Driver License', 'National ID', 'ID1_1772096196_411439374_1725356651311011_4803332963565083943_n.png', 'ID2_1772096196_413929857_390768720122811_7813620212553504672_n.png', '2026-02-26 16:55:00', '2026-02-26 16:57:00', 2500.00, 0.00, 4, 'returned', 200.00, 'Cash', '2,000'),
(35, 2, 'dsgsdfsd', NULL, NULL, 'Driver License', 'National ID', 'ID1_1772097561_410787105_1435551410329115_2227536919119529748_n.png', 'ID2_1772097561_411166220_742156631184641_6881782912854650236_n.png', '2026-02-26 17:18:00', '2026-02-26 17:20:00', 2500.00, 0.00, 4, 'returned', 200.00, 'Cash', '2,000'),
(36, 6, 'asdasfge', NULL, NULL, 'Driver License', 'Postal ID', 'ID1_1772097771_410787105_1435551410329115_2227536919119529748_n.png', 'ID2_1772097771_411439374_1725356651311011_4803332963565083943_n.png', '2026-02-26 17:22:00', '2026-02-27 17:22:00', 1800.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(37, 2, 'hdfhsdhf', NULL, NULL, 'Driver License', 'National ID', 'ID1_1772177368_410787105_1435551410329115_2227536919119529748_n.png', 'ID2_1772177368_385537954_334806206066484_8668804711385259080_n (1).png', '2026-02-27 15:27:00', '2026-02-28 15:27:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(38, 2, 'gsfdfe', NULL, NULL, 'Driver License', 'National ID', 'ID1_1772177463_410646002_316200798077229_6186403889589899952_n.png', 'ID2_1772177463_411439374_1725356651311011_4803332963565083943_n.png', '2026-02-27 15:30:00', '2026-02-27 15:32:00', 2500.00, 0.00, 4, 'returned', 200.00, 'Cash', '2,000'),
(39, 2, 'asdassad', NULL, NULL, 'Driver License', 'National ID', 'id_69a15b20de202.png', 'id_69a15b20de77b.png', '2026-02-27 16:47:00', '2026-02-28 16:47:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(40, 6, 'asdsaf', NULL, NULL, 'Driver License', 'National ID', 'id_69a15b495c529.png', 'id_69a15b495cba4.png', '2026-02-27 16:51:00', '2026-02-28 16:51:00', 1800.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(41, 2, 'asdsad', NULL, NULL, 'Driver License', 'Postal ID', 'ID1_1772182803_410646002_316200798077229_6186403889589899952_n.png', 'ID2_1772182803_411166220_742156631184641_6881782912854650236_n.png', '2026-02-27 16:59:00', '2026-02-28 16:59:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(42, 6, 'asdasdasda', NULL, NULL, 'Driver License', 'National ID', 'ID1_1772183456_410919042_1562553741248174_7959004033164654341_n.png', 'ID2_1772183456_411439374_1725356651311011_4803332963565083943_n.png', '2026-02-27 17:10:00', '2026-02-28 17:10:00', 1800.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(43, 7, 'asf33dd', '09123456789', 'sadsadsaf@gmail.com', 'Driver License', 'National ID', 'ID_69a189c234d11.png', 'ID_69a189c236cb5.png', '2026-02-27 20:08:00', '2026-02-28 20:08:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(44, 2, 'lf;k;ewjoekjfoejf', '09123456789', 'ojrjfejfei@gmail.com', 'Driver License', 'National ID', 'ID_69a18dac9f35a.png', 'ID_69a18daca006e.png', '2026-02-27 20:26:00', '2026-02-28 20:26:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(45, 6, 'safgew', NULL, NULL, 'Driver License', 'National ID', 'ID1_1772195420_410787105_1435551410329115_2227536919119529748_n.png', 'ID2_1772195420_410646002_316200798077229_6186403889589899952_n.png', '2026-02-27 20:29:00', '2026-02-28 20:29:00', 1800.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(46, 7, 'asdsadasdsa', '09123456789', 'gtgeqa@gmail.com', 'Driver License', 'National ID', '1772196555_1_410787105_1435551410329115_2227536919119529748_n.png', '1772196555_2_385537954_334806206066484_8668804711385259080_n (1).png', '2026-02-27 20:48:00', '2026-02-28 20:48:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(47, 2, 'sasfefwq', '09123456789', 'gefwdw@gmail.com', 'Driver License', 'National ID', '1772244316_1_410919042_1562553741248174_7959004033164654341_n.png', '1772244316_2_411439374_1725356651311011_4803332963565083943_n.png', '2026-02-28 10:04:00', '2026-03-01 10:04:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(48, 6, 'hdfhsdhf', '09123456789', 'gefwdw@gmail.com', 'Driver License', 'National ID', 'ID_69a24ecb27681.png', 'ID_69a24ecb289f7.png', '2026-02-28 10:10:00', '2026-03-01 10:10:00', 1800.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(49, 7, 'fagddf', '09123456789', '', 'Driver\'s License', 'National ID', '1772251627_1_413929857_390768720122811_7813620212553504672_n.png', '1772251627_2_410919042_1562553741248174_7959004033164654341_n.png', '2026-02-28 00:00:00', '2026-03-01 00:00:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(50, 7, 'fasdsad', '09123456789', '', 'Driver\'s License', 'National ID', '1772252175_1_385537954_334806206066484_8668804711385259080_n__1_.png', '1772252175_2_410919042_1562553741248174_7959004033164654341_n.png', '2026-02-28 00:00:00', '2026-03-01 00:00:00', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(51, 7, 'wqedd', '09123456789', '', 'Driver\'s License', 'National ID', '1772253759_1_411439374_1725356651311011_4803332963565083943_n.png', '1772253759_2_385537954_334806206066484_8668804711385259080_n.png', '2026-02-28 12:42:39', '2026-03-01 12:42:39', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(52, 2, 'sadsadsadsa', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'National ID', '1772255702_1_410919042_1562553741248174_7959004033164654341_n.png', '1772255702_2_414423794_391342259916533_6440567825276526435_n.png', '2026-02-28 13:15:02', '2026-03-01 13:15:02', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(54, 6, 'gasdasd', '09123456789', NULL, NULL, NULL, NULL, NULL, '2026-02-28 00:00:00', '2026-03-02 00:00:00', NULL, 1000.00, NULL, 'returned', 0.00, 'Cash', '2,000'),
(55, 2, 'dfasd', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'National ID', '1772258479_1_410646002_316200798077229_6186403889589899952_n.png', '1772258479_2_413929857_390768720122811_7813620212553504672_n.png', '2026-02-28 14:01:19', '2026-03-01 14:01:19', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(56, 6, 'sdadsd', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'Voter\'s ID', '1772258545_1_410646002_316200798077229_6186403889589899952_n.png', '1772258545_2_385537954_334806206066484_8668804711385259080_n__1_.png', '2026-02-28 14:02:25', '2026-03-01 14:02:25', 1800.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(57, 7, 'sdfsdf', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'National ID', '1772267493_1_385537954_334806206066484_8668804711385259080_n.png', '1772267493_2_410646002_316200798077229_6186403889589899952_n.png', '2026-02-28 16:31:33', '2026-03-01 16:31:33', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(58, 2, 'asdsadsad', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'National ID', '1772268207_1_410787105_1435551410329115_2227536919119529748_n.png', '1772268207_2_410919042_1562553741248174_7959004033164654341_n.png', '2026-02-28 16:43:27', '2026-03-01 16:43:27', 2500.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(59, 6, 'gsfdfe', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'National ID', '1772268625_1_385537954_334806206066484_8668804711385259080_n.png', '1772268625_2_411166220_742156631184641_6881782912854650236_n.png', '2026-02-28 16:50:25', '2026-03-01 16:50:25', 1800.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(61, 7, 'asdsadsad', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'Passport', 'ID1_1772285858_69a2efa2e7591.png', 'ID2_1772285858_69a2efa2e7aea.png', '2026-03-09 13:00:00', '2026-03-12 13:00:00', 7500.00, 200.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(62, 7, 'gsfdfe', '09123456789', '', 'Driver\'s License', 'Passport', 'ID1_1772291565_69a305ed58609.png', 'ID2_1772291565_69a305ed58d67.png', '2026-02-28 23:12:00', '2026-03-03 17:59:28', 5000.00, 900.00, 4, 'returned', 3800.00, 'Cash', '2,000'),
(63, 2, 'nash', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'Passport', 'ID1_1772297808_69a31e508e8a6.png', 'ID2_1772337508_69a3b9648415c.png', '2026-03-14 00:55:00', '2026-03-03 17:59:42', 12500.00, 500.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(67, 2, 'frwefas', '09123456789', 'gefwdw@gmail.com', '', 'National ID', '1772338354_1_385537954_334806206066484_8668804711385259080_n.png', '1772338354_2_411439374_1725356651311011_4803332963565083943_n.png', '2026-02-28 12:12:34', '2026-03-03 17:59:35', 10000.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(68, 7, 'gsfdfefsa', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'National ID', 'ID1_1772400291_69a4aea32c47c.png', 'ID2_1772400291_69a4aea32d0cb.png', '2026-03-07 08:25:00', '2026-03-10 08:25:00', 7500.00, 600.00, 4, '', 0.00, 'Cash', '2,000'),
(69, 7, 'jgrhwundfj', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'Passport', 'ID1_1772400596_69a4afd404ede.png', 'ID2_1772400596_69a4afd406f4e.png', '2026-03-11 10:30:00', '2026-03-13 10:30:00', 5000.00, 400.00, NULL, 'reserved', 0.00, 'Cash', '2000'),
(72, 7, 'gegegege', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'Passport', 'ID1_1772525856_69a69920d832e.png', 'ID2_1772525856_69a69920d9dc3.png', '2026-03-18 10:00:00', '2026-03-20 10:00:00', 5000.00, 800.00, NULL, 'reserved', 0.00, 'Cash', '2,000'),
(74, 2, 'memememmeememe', '09123456789', '', 'Driver\\\'s License', 'National ID', '1772533179_1_385537954_334806206066484_8668804711385259080_n.png', '1772533179_2_410787105_1435551410329115_2227536919119529748_n.png', '2026-03-03 18:19:39', '2026-03-03 19:46:29', 5000.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(76, 7, 'gsfdfefsafsds', '09123456789', '', 'Driver\'s License', 'National ID', '1772608193_1_410787105_1435551410329115_2227536919119529748_n.png', '1772608193_2_385537954_334806206066484_8668804711385259080_n__1_.png', '2026-03-04 15:09:00', '2026-03-04 22:51:51', 5000.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(1000, 2, 'asd', NULL, NULL, 'Driver License', 'National ID', 'ID1_1771404738_415492359_1068264074293649_37765430...', 'ID2_1771404738_410646002_316200798077229_618640388...', '2026-02-18 16:51:00', '2026-03-04 15:23:33', 5000.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(1001, 7, 'asf3dadas2', '09123456789', 'asdasda@gmail.com', 'Driver\'s License', 'National ID', 'ID1_1772638319_69a8506f3256d.png', 'ID2_1772638319_69a8506f3371f.png', '2026-03-04 23:35:00', '2026-03-04 23:36:45', 5000.00, 1000.00, 4, 'returned', 0.00, 'Cash', '2000'),
(1002, 7, 'gsfdfefsa', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'National ID', 'ID1_1772640508_69a858fcda9e2.png', 'ID2_1772640508_69a858fcdb29c.png', '2026-03-05 01:00:00', '2026-03-05 05:04:08', 5000.00, 500.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(1003, 7, 'jonas', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'Postal ID', '1772658440_1_385537954_334806206066484_8668804711385259080_n__1_.png', '1772658440_2_413447374_1420015038922820_789147575640580685_n.png', '2026-03-05 05:04:00', '2026-03-05 05:09:03', 5000.00, 0.00, 4, 'returned', 0.00, 'Cash', '2,000'),
(1004, 7, 'rusmare bacani', '09123456789', 'gefwdw@gmail.com', 'Driver\'s License', 'National ID', 'ID1_1772703204_69a94de4b1fce.png', 'ID2_1772703204_69a94de4b3419.png', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 1000.00, NULL, 'reserved', 0.00, 'Cash', '2,000');

-- --------------------------------------------------------

--
-- Table structure for table `staff_logs`
--

CREATE TABLE `staff_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` enum('login','logout') NOT NULL,
  `timestamp` datetime DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_logs`
--

INSERT INTO `staff_logs` (`id`, `user_id`, `action`, `timestamp`, `ip_address`) VALUES
(1, 7, 'logout', '2026-03-05 04:37:34', '::1'),
(2, 4, 'login', '2026-03-05 04:37:40', '::1'),
(3, 4, 'logout', '2026-03-05 04:38:39', '::1'),
(4, 7, 'login', '2026-03-05 04:38:43', '::1'),
(5, 7, 'logout', '2026-03-05 04:39:11', '::1'),
(6, 4, 'login', '2026-03-05 04:39:15', '::1'),
(7, 4, 'logout', '2026-03-05 04:39:59', '::1'),
(8, 7, 'login', '2026-03-05 04:40:01', '::1'),
(9, 7, 'logout', '2026-03-05 05:03:01', '::1'),
(10, 4, 'login', '2026-03-05 05:03:06', '::1'),
(11, 7, 'login', '2026-03-05 13:20:34', '::1'),
(12, 7, 'logout', '2026-03-05 13:39:04', '::1'),
(13, 4, 'login', '2026-03-05 13:39:08', '::1'),
(14, 4, 'logout', '2026-03-05 13:39:19', '::1'),
(15, 7, 'login', '2026-03-05 13:39:22', '::1'),
(16, 7, 'logout', '2026-03-05 13:59:17', '::1'),
(17, 4, 'login', '2026-03-05 13:59:21', '::1'),
(18, 4, 'logout', '2026-03-05 17:01:54', '::1'),
(19, 7, 'login', '2026-03-05 17:01:57', '::1'),
(20, 7, 'logout', '2026-03-05 17:05:39', '::1'),
(21, 7, 'login', '2026-03-05 17:06:26', '::1'),
(22, 7, 'logout', '2026-03-05 17:07:34', '::1'),
(23, 4, 'login', '2026-03-05 17:28:19', '::1');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `email`, `reset_token`) VALUES
(2, 'nash', '$2y$10$dF/OrqriRxFxum69HZz3u.KNXT8uz/AnJ/yP2m2hEU8.S1n6krB2W', 'staff', 'Nash Rawat', 'jonasababao29@gmail.com', '986156'),
(4, 'staff', '$2y$10$UJd7fu5ZqaKm71dWUxiTNekVGuJ6rdA4CIxo64MCrtsCCtl39lZi2', 'staff', 'CJ Clado', 'rsmrbacani@gmail.com', NULL),
(7, 'admin', '$2y$10$VLFECU8Rk/HKfcMLn2vN..crb7IHPkJSUcI83HDe02a.RvPC8wGYa', 'admin', 'Jonas Ababao', 'ababaojonas@gmail.com', NULL);

--
-- logines for dumped tables
--

--
-- logines for table `bikes`
--
ALTER TABLE `bikes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `plate_number` (`plate_number`);

--
-- logines for table `rentals`
--
ALTER TABLE `rentals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bike_id` (`bike_id`),
  ADD KEY `processed_by` (`processed_by`);

--
-- logines for table `staff_logs`
--
ALTER TABLE `staff_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- logines for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bikes`
--
ALTER TABLE `bikes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `rentals`
--
ALTER TABLE `rentals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1005;

--
-- AUTO_INCREMENT for table `staff_logs`
--
ALTER TABLE `staff_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `rentals`
--
ALTER TABLE `rentals`
  ADD CONSTRAINT `rentals_ibfk_1` FOREIGN KEY (`bike_id`) REFERENCES `bikes` (`id`),
  ADD CONSTRAINT `rentals_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `staff_logs`
--
ALTER TABLE `staff_logs`
  ADD CONSTRAINT `staff_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
