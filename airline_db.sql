-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 13, 2026 at 06:48 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `airline_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `aircraft`
--

CREATE TABLE `aircraft` (
  `aircraft_id` int(11) NOT NULL,
  `model` varchar(50) NOT NULL,
  `total_seats` int(11) NOT NULL,
  `seat_layout` varchar(10) DEFAULT '3-3'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `aircraft`
--

INSERT INTO `aircraft` (`aircraft_id`, `model`, `total_seats`, `seat_layout`) VALUES
(1, 'Airbus A320', 180, '3-3'),
(2, 'Airbus A320', 180, '3-3'),
(3, 'Airbus A320', 180, '3-3');

-- --------------------------------------------------------

--
-- Table structure for table `airports`
--

CREATE TABLE `airports` (
  `airport_id` int(11) NOT NULL,
  `code` char(3) NOT NULL,
  `name` varchar(100) NOT NULL,
  `city` varchar(50) NOT NULL,
  `country` varchar(50) NOT NULL,
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `airports`
--

INSERT INTO `airports` (`airport_id`, `code`, `name`, `city`, `country`, `latitude`, `longitude`) VALUES
(3, 'DEL', 'Indira Gandhi International', 'Delhi', 'India', 28.556200, 77.100000),
(4, 'BOM', 'Chhatrapati Shivaji Maharaj International', 'Mumbai', 'India', 19.089600, 72.865600),
(5, 'BLR', 'Kempegowda International', 'Bengluru', 'India', 13.198600, 77.706600),
(6, 'IDR', 'Devi Ahilya Bai Holkar', 'Indore', 'India', 22.721800, 75.801100),
(7, 'HYD', 'Rajiv Gandhi International', 'Hyderabad', 'India', 17.240300, 78.429400),
(8, 'MAA', 'Chennai International', 'Chennai', 'India', 12.994100, 80.170900);

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(11) NOT NULL,
  `pnr` char(6) NOT NULL,
  `user_id` int(11) NOT NULL,
  `flight_id` int(11) NOT NULL,
  `booking_time` datetime DEFAULT current_timestamp(),
  `status` enum('confirmed','cancelled') DEFAULT 'confirmed',
  `total_amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`booking_id`, `pnr`, `user_id`, `flight_id`, `booking_time`, `status`, `total_amount`) VALUES
(1, 'FPFTEN', 1, 17, '2026-12-11 12:30:58', 'cancelled', 50997.00),
(2, '56KTSL', 2, 1, '2026-12-11 13:24:25', 'cancelled', 9000.00),
(3, 'MXANFB', 2, 2, '2026-12-11 19:32:23', 'confirmed', 45000.00),
(4, 'P57WSR', 4, 1, '2026-12-12 00:33:38', 'confirmed', 9000.00),
(5, 'S9CUKA', 4, 11, '2026-12-12 00:39:29', 'confirmed', 12000.00),
(6, 'G2ADF7', 4, 11, '2026-12-12 12:35:23', 'confirmed', 25000.00),
(7, 'YJP7EU', 4, 6, '2026-12-12 13:02:57', 'confirmed', 19600.00),
(8, 'U53CGU', 4, 11, '2026-12-12 13:46:45', 'confirmed', 19000.00),
(9, 'ND6S76', 7, 11, '2026-12-12 14:50:55', 'confirmed', 19000.00),
(10, 'KLG3E3', 4, 1, '2026-12-12 15:23:34', 'confirmed', 100000.00),
(11, 'LTQFK3', 2, 5, '2026-12-12 18:19:53', 'confirmed', 15500.00),
(12, 'L9PTKQ', 2, 2, '2026-12-12 18:23:38', 'confirmed', 15000.00);

-- --------------------------------------------------------

--
-- Table structure for table `fares`
--

CREATE TABLE `fares` (
  `fare_id` int(11) NOT NULL,
  `flight_id` int(11) NOT NULL,
  `class` enum('economy','premium','business') NOT NULL,
  `base_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fares`
--

INSERT INTO `fares` (`fare_id`, `flight_id`, `class`, `base_price`) VALUES
(1, 1, 'business', 50000.00),
(2, 1, 'premium', 10000.25),
(3, 1, 'economy', 4500.00),
(4, 2, 'business', 15000.00),
(5, 2, 'premium', 8000.00),
(6, 2, 'economy', 5000.00),
(10, 4, 'business', 12500.00),
(11, 4, 'premium', 7500.00),
(12, 4, 'economy', 5000.00),
(13, 5, 'business', 15500.00),
(14, 5, 'premium', 10000.00),
(15, 5, 'economy', 4500.00),
(16, 6, 'business', 9800.00),
(17, 6, 'premium', 7500.00),
(18, 6, 'economy', 3500.00),
(19, 7, 'business', 16500.00),
(20, 7, 'premium', 6700.00),
(21, 7, 'economy', 5000.00),
(22, 8, 'business', 8000.00),
(23, 8, 'premium', 5000.00),
(24, 8, 'economy', 3000.00),
(25, 9, 'business', 16800.00),
(26, 9, 'premium', 9500.00),
(27, 9, 'economy', 3500.00),
(28, 10, 'business', 13600.00),
(29, 10, 'premium', 7800.00),
(30, 10, 'economy', 5500.00),
(31, 11, 'business', 19000.00),
(32, 11, 'premium', 12500.00),
(33, 11, 'economy', 6000.00),
(34, 12, 'business', 19300.00),
(35, 12, 'premium', 7500.00),
(36, 12, 'economy', 5500.00),
(37, 13, 'business', 18500.00),
(38, 13, 'premium', 8000.00),
(39, 13, 'economy', 4500.00),
(40, 14, 'business', 14620.00),
(41, 14, 'premium', 6600.00),
(42, 14, 'economy', 5200.00),
(43, 15, 'business', 15869.00),
(44, 15, 'premium', 5687.00),
(45, 15, 'economy', 4536.00),
(46, 16, 'business', 15000.00),
(47, 16, 'premium', 5630.00),
(48, 16, 'economy', 4400.00),
(49, 17, 'business', 16999.00),
(50, 17, 'premium', 8500.00),
(51, 17, 'economy', 5000.00),
(52, 18, 'business', 16999.00),
(53, 18, 'premium', 8500.00),
(54, 18, 'economy', 5000.00),
(55, 19, 'business', 15550.00),
(56, 19, 'premium', 9000.20),
(57, 19, 'economy', 5000.00);

-- --------------------------------------------------------

--
-- Table structure for table `flights`
--

CREATE TABLE `flights` (
  `flight_id` int(11) NOT NULL,
  `flight_no` varchar(10) NOT NULL,
  `origin_airport_id` int(11) NOT NULL,
  `destination_airport_id` int(11) NOT NULL,
  `aircraft_id` int(11) NOT NULL,
  `departure_time` datetime NOT NULL,
  `arrival_time` datetime NOT NULL,
  `status` enum('scheduled','delayed','departed','arrived','cancelled') DEFAULT 'scheduled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `flights`
--

INSERT INTO `flights` (`flight_id`, `flight_no`, `origin_airport_id`, `destination_airport_id`, `aircraft_id`, `departure_time`, `arrival_time`, `status`) VALUES
(1, 'AI101', 6, 3, 1, '2027-01-01 11:05:00', '2027-01-01 13:05:00', 'scheduled'),
(2, 'AI301', 6, 4, 1, '2026-12-29 12:10:00', '2026-12-29 14:10:00', 'scheduled'),
(4, 'AI205', 4, 7, 1, '2026-12-22 03:09:00', '2026-12-22 06:00:00', 'scheduled'),
(5, 'AI202', 6, 4, 1, '2026-12-31 11:18:00', '2026-12-31 13:18:00', 'scheduled'),
(6, 'AI204', 6, 4, 1, '2026-12-18 09:19:00', '2026-12-18 11:19:00', 'scheduled'),
(7, '6E301', 5, 7, 1, '2026-12-20 15:25:00', '2026-12-20 18:25:00', 'arrived'),
(8, '6E302', 5, 7, 1, '2026-12-26 04:24:00', '2026-12-26 07:26:00', 'delayed'),
(9, 'SG401', 8, 4, 1, '2026-12-19 07:30:00', '2026-12-19 09:30:00', 'delayed'),
(10, '6E303', 4, 6, 1, '2026-12-27 11:28:00', '2026-12-27 13:28:00', 'scheduled'),
(11, '6E308', 6, 7, 1, '2026-12-18 18:29:00', '2026-12-18 21:29:00', 'scheduled'),
(12, 'SG407', 8, 6, 1, '2026-12-17 16:30:00', '2026-12-17 18:30:00', 'scheduled'),
(13, 'SG409', 7, 8, 1, '2026-12-15 15:31:00', '2026-12-15 18:32:00', 'cancelled'),
(14, 'SG506', 8, 7, 1, '2026-12-17 02:32:00', '2026-12-17 03:32:00', 'scheduled'),
(15, '6E302', 7, 4, 1, '2026-12-21 15:38:00', '2026-12-21 17:40:00', 'departed'),
(16, '6E808', 6, 5, 1, '2026-12-23 00:44:00', '2026-12-23 02:39:00', 'scheduled'),
(17, 'AI102', 3, 6, 1, '2026-12-25 14:45:00', '2026-12-25 17:51:00', 'scheduled'),
(18, 'AI102', 3, 6, 1, '2026-12-25 14:45:00', '2026-12-25 17:51:00', 'scheduled'),
(19, '6E808', 6, 5, 1, '2027-01-21 15:23:00', '2027-01-21 18:26:00', 'scheduled');

-- --------------------------------------------------------

--
-- Table structure for table `passengers`
--

CREATE TABLE `passengers` (
  `passenger_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `flight_id` int(11) DEFAULT NULL,
  `seat_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `age` int(11) NOT NULL,
  `gender` enum('M','F','O') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `passengers`
--

INSERT INTO `passengers` (`passenger_id`, `booking_id`, `flight_id`, `seat_id`, `name`, `age`, `gender`) VALUES
(1, 1, NULL, 4, 'Hiteshi Visawadia', 21, 'F'),
(2, 1, NULL, 10, 'Diksha Vishwakarma', 21, 'F'),
(3, 1, NULL, 16, 'Dakshayani Agrawal', 21, 'F'),
(4, 2, NULL, 24, 'Dakshayani Agarwal', 21, 'F'),
(5, 3, 2, 16, 'Aradhana Visawadia', 45, 'F'),
(6, 3, 2, 17, 'Dharmendra Visawadia', 50, 'M'),
(7, 3, 2, 18, 'Hiya Visawadia', 21, 'F'),
(8, 4, 1, 19, 'Trisha Dwivedi', 21, 'F'),
(9, 5, 11, 46, 'Trisha Dwivedi', 21, 'F'),
(10, 5, 11, 47, 'Dakshayani', 21, 'F'),
(11, 6, 11, 22, 'HIteshi', 21, 'F'),
(12, 6, 11, 23, 'Trisha', 21, 'F'),
(13, 7, 6, 4, 'Hiteshi', 21, 'F'),
(14, 7, 6, 5, 'Daksha', 21, 'F'),
(15, 8, 11, 18, 'Divyansh', 21, 'M'),
(16, 9, 11, 6, 'mh8ozlh+R8nV0jNYCi5B8OgX+MwJYDNkyBQ7qMXFacQ6Hy87oaAewRfuiy2fbujN', 23, 'M'),
(17, 10, 1, 5, 'GDaLQdXA69GkGbdEu4UsIytoMCdPdICD2QCnK/CJimc=', 21, 'F'),
(18, 10, 1, 6, 'rReWx5G63FPVwhsEbseqZhNRySp5b5w4q4DIcVFpZb8=', 21, 'M'),
(19, 11, 5, 5, 'PqHyJyFkBTtE2pXz+mHBoXNYIT4ekDBpmULwjivpESc=', 21, 'F'),
(20, 12, 2, 4, 'BjxHVQQSWKVW7jSyXx4ZDuoGEvG6RGh753X+ht1NHPU=', 21, 'F');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `method` varchar(20) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('success','failed','refunded') NOT NULL,
  `paid_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `booking_id`, `method`, `amount`, `status`, `paid_at`) VALUES
(1, 1, 'Card', 50997.00, 'success', '2026-12-11 12:30:58'),
(2, 2, 'Card', 9000.00, 'success', '2026-12-11 13:24:25'),
(3, 3, 'Card', 45000.00, 'success', '2026-12-11 19:32:23'),
(4, 4, 'Card', 9000.00, 'success', '2026-12-12 00:33:38'),
(5, 5, 'Card', 12000.00, 'success', '2026-12-12 00:39:29'),
(6, 6, 'Card', 25000.00, 'success', '2026-12-12 12:35:23'),
(7, 7, 'Card', 19600.00, 'success', '2026-12-12 13:02:57'),
(8, 8, 'Card', 19000.00, 'success', '2026-12-12 13:46:45'),
(9, 1, 'Refund', 50997.00, 'refunded', '2026-12-12 14:08:50'),
(10, 2, 'Refund', 9000.00, 'refunded', '2026-12-12 14:34:01'),
(11, 9, 'Card', 19000.00, 'success', '2026-12-12 14:50:55'),
(12, 10, 'Card', 100000.00, 'success', '2026-12-12 15:23:34'),
(13, 11, 'Card', 15500.00, 'success', '2026-12-12 18:19:53'),
(14, 12, 'Card', 15000.00, 'success', '2026-12-12 18:23:38');

-- --------------------------------------------------------

--
-- Table structure for table `seats`
--

CREATE TABLE `seats` (
  `seat_id` int(11) NOT NULL,
  `aircraft_id` int(11) NOT NULL,
  `seat_no` varchar(4) NOT NULL,
  `class` enum('economy','premium','business') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `seats`
--

INSERT INTO `seats` (`seat_id`, `aircraft_id`, `seat_no`, `class`) VALUES
(1, 1, '1A', 'business'),
(2, 1, '1B', 'business'),
(3, 1, '1C', 'business'),
(4, 1, '1D', 'business'),
(5, 1, '1E', 'business'),
(6, 1, '1F', 'business'),
(7, 1, '2A', 'business'),
(8, 1, '2B', 'business'),
(9, 1, '2C', 'business'),
(10, 1, '2D', 'business'),
(11, 1, '2E', 'business'),
(12, 1, '2F', 'business'),
(13, 1, '3A', 'business'),
(14, 1, '3B', 'business'),
(15, 1, '3C', 'business'),
(16, 1, '3D', 'business'),
(17, 1, '3E', 'business'),
(18, 1, '3F', 'business'),
(19, 1, '4A', 'premium'),
(20, 1, '4B', 'premium'),
(21, 1, '4C', 'premium'),
(22, 1, '4D', 'premium'),
(23, 1, '4E', 'premium'),
(24, 1, '4F', 'premium'),
(25, 1, '5A', 'premium'),
(26, 1, '5B', 'premium'),
(27, 1, '5C', 'premium'),
(28, 1, '5D', 'premium'),
(29, 1, '5E', 'premium'),
(30, 1, '5F', 'premium'),
(31, 1, '6A', 'premium'),
(32, 1, '6B', 'premium'),
(33, 1, '6C', 'premium'),
(34, 1, '6D', 'premium'),
(35, 1, '6E', 'premium'),
(36, 1, '6F', 'premium'),
(37, 1, '7A', 'premium'),
(38, 1, '7B', 'premium'),
(39, 1, '7C', 'premium'),
(40, 1, '7D', 'premium'),
(41, 1, '7E', 'premium'),
(42, 1, '7F', 'premium'),
(43, 1, '8A', 'economy'),
(44, 1, '8B', 'economy'),
(45, 1, '8C', 'economy'),
(46, 1, '8D', 'economy'),
(47, 1, '8E', 'economy'),
(48, 1, '8F', 'economy'),
(49, 1, '9A', 'economy'),
(50, 1, '9B', 'economy'),
(51, 1, '9C', 'economy'),
(52, 1, '9D', 'economy'),
(53, 1, '9E', 'economy'),
(54, 1, '9F', 'economy'),
(55, 1, '10A', 'economy'),
(56, 1, '10B', 'economy'),
(57, 1, '10C', 'economy'),
(58, 1, '10D', 'economy'),
(59, 1, '10E', 'economy'),
(60, 1, '10F', 'economy'),
(61, 1, '11A', 'economy'),
(62, 1, '11B', 'economy'),
(63, 1, '11C', 'economy'),
(64, 1, '11D', 'economy'),
(65, 1, '11E', 'economy'),
(66, 1, '11F', 'economy'),
(67, 1, '12A', 'economy'),
(68, 1, '12B', 'economy'),
(69, 1, '12C', 'economy'),
(70, 1, '12D', 'economy'),
(71, 1, '12E', 'economy'),
(72, 1, '12F', 'economy'),
(73, 1, '13A', 'economy'),
(74, 1, '13B', 'economy'),
(75, 1, '13C', 'economy'),
(76, 1, '13D', 'economy'),
(77, 1, '13E', 'economy'),
(78, 1, '13F', 'economy'),
(79, 1, '14A', 'economy'),
(80, 1, '14B', 'economy'),
(81, 1, '14C', 'economy'),
(82, 1, '14D', 'economy'),
(83, 1, '14E', 'economy'),
(84, 1, '14F', 'economy'),
(85, 1, '15A', 'economy'),
(86, 1, '15B', 'economy'),
(87, 1, '15C', 'economy'),
(88, 1, '15D', 'economy'),
(89, 1, '15E', 'economy'),
(90, 1, '15F', 'economy'),
(91, 1, '16A', 'economy'),
(92, 1, '16B', 'economy'),
(93, 1, '16C', 'economy'),
(94, 1, '16D', 'economy'),
(95, 1, '16E', 'economy'),
(96, 1, '16F', 'economy'),
(97, 1, '17A', 'economy'),
(98, 1, '17B', 'economy'),
(99, 1, '17C', 'economy'),
(100, 1, '17D', 'economy'),
(101, 1, '17E', 'economy'),
(102, 1, '17F', 'economy'),
(103, 1, '18A', 'economy'),
(104, 1, '18B', 'economy'),
(105, 1, '18C', 'economy'),
(106, 1, '18D', 'economy'),
(107, 1, '18E', 'economy'),
(108, 1, '18F', 'economy'),
(109, 1, '19A', 'economy'),
(110, 1, '19B', 'economy'),
(111, 1, '19C', 'economy'),
(112, 1, '19D', 'economy'),
(113, 1, '19E', 'economy'),
(114, 1, '19F', 'economy'),
(115, 1, '20A', 'economy'),
(116, 1, '20B', 'economy'),
(117, 1, '20C', 'economy'),
(118, 1, '20D', 'economy'),
(119, 1, '20E', 'economy'),
(120, 1, '20F', 'economy'),
(121, 1, '21A', 'economy'),
(122, 1, '21B', 'economy'),
(123, 1, '21C', 'economy'),
(124, 1, '21D', 'economy'),
(125, 1, '21E', 'economy'),
(126, 1, '21F', 'economy'),
(127, 1, '22A', 'economy'),
(128, 1, '22B', 'economy'),
(129, 1, '22C', 'economy'),
(130, 1, '22D', 'economy'),
(131, 1, '22E', 'economy'),
(132, 1, '22F', 'economy'),
(133, 1, '23A', 'economy'),
(134, 1, '23B', 'economy'),
(135, 1, '23C', 'economy'),
(136, 1, '23D', 'economy'),
(137, 1, '23E', 'economy'),
(138, 1, '23F', 'economy'),
(139, 1, '24A', 'economy'),
(140, 1, '24B', 'economy'),
(141, 1, '24C', 'economy'),
(142, 1, '24D', 'economy'),
(143, 1, '24E', 'economy'),
(144, 1, '24F', 'economy'),
(145, 1, '25A', 'economy'),
(146, 1, '25B', 'economy'),
(147, 1, '25C', 'economy'),
(148, 1, '25D', 'economy'),
(149, 1, '25E', 'economy'),
(150, 1, '25F', 'economy'),
(151, 1, '26A', 'economy'),
(152, 1, '26B', 'economy'),
(153, 1, '26C', 'economy'),
(154, 1, '26D', 'economy'),
(155, 1, '26E', 'economy'),
(156, 1, '26F', 'economy'),
(157, 1, '27A', 'economy'),
(158, 1, '27B', 'economy'),
(159, 1, '27C', 'economy'),
(160, 1, '27D', 'economy'),
(161, 1, '27E', 'economy'),
(162, 1, '27F', 'economy'),
(163, 1, '28A', 'economy'),
(164, 1, '28B', 'economy'),
(165, 1, '28C', 'economy'),
(166, 1, '28D', 'economy'),
(167, 1, '28E', 'economy'),
(168, 1, '28F', 'economy'),
(169, 1, '29A', 'economy'),
(170, 1, '29B', 'economy'),
(171, 1, '29C', 'economy'),
(172, 1, '29D', 'economy'),
(173, 1, '29E', 'economy'),
(174, 1, '29F', 'economy'),
(175, 1, '30A', 'economy'),
(176, 1, '30B', 'economy'),
(177, 1, '30C', 'economy'),
(178, 1, '30D', 'economy'),
(179, 1, '30E', 'economy'),
(180, 1, '30F', 'economy'),
(181, 2, '1A', 'business'),
(182, 2, '1B', 'business'),
(183, 2, '1C', 'business'),
(184, 2, '1D', 'business'),
(185, 2, '1E', 'business'),
(186, 2, '1F', 'business'),
(187, 2, '2A', 'business'),
(188, 2, '2B', 'business'),
(189, 2, '2C', 'business'),
(190, 2, '2D', 'business'),
(191, 2, '2E', 'business'),
(192, 2, '2F', 'business'),
(193, 2, '3A', 'business'),
(194, 2, '3B', 'business'),
(195, 2, '3C', 'business'),
(196, 2, '3D', 'business'),
(197, 2, '3E', 'business'),
(198, 2, '3F', 'business'),
(199, 2, '4A', 'premium'),
(200, 2, '4B', 'premium'),
(201, 2, '4C', 'premium'),
(202, 2, '4D', 'premium'),
(203, 2, '4E', 'premium'),
(204, 2, '4F', 'premium'),
(205, 2, '5A', 'premium'),
(206, 2, '5B', 'premium'),
(207, 2, '5C', 'premium'),
(208, 2, '5D', 'premium'),
(209, 2, '5E', 'premium'),
(210, 2, '5F', 'premium'),
(211, 2, '6A', 'premium'),
(212, 2, '6B', 'premium'),
(213, 2, '6C', 'premium'),
(214, 2, '6D', 'premium'),
(215, 2, '6E', 'premium'),
(216, 2, '6F', 'premium'),
(217, 2, '7A', 'premium'),
(218, 2, '7B', 'premium'),
(219, 2, '7C', 'premium'),
(220, 2, '7D', 'premium'),
(221, 2, '7E', 'premium'),
(222, 2, '7F', 'premium'),
(223, 2, '8A', 'economy'),
(224, 2, '8B', 'economy'),
(225, 2, '8C', 'economy'),
(226, 2, '8D', 'economy'),
(227, 2, '8E', 'economy'),
(228, 2, '8F', 'economy'),
(229, 2, '9A', 'economy'),
(230, 2, '9B', 'economy'),
(231, 2, '9C', 'economy'),
(232, 2, '9D', 'economy'),
(233, 2, '9E', 'economy'),
(234, 2, '9F', 'economy'),
(235, 2, '10A', 'economy'),
(236, 2, '10B', 'economy'),
(237, 2, '10C', 'economy'),
(238, 2, '10D', 'economy'),
(239, 2, '10E', 'economy'),
(240, 2, '10F', 'economy'),
(241, 2, '11A', 'economy'),
(242, 2, '11B', 'economy'),
(243, 2, '11C', 'economy'),
(244, 2, '11D', 'economy'),
(245, 2, '11E', 'economy'),
(246, 2, '11F', 'economy'),
(247, 2, '12A', 'economy'),
(248, 2, '12B', 'economy'),
(249, 2, '12C', 'economy'),
(250, 2, '12D', 'economy'),
(251, 2, '12E', 'economy'),
(252, 2, '12F', 'economy'),
(253, 2, '13A', 'economy'),
(254, 2, '13B', 'economy'),
(255, 2, '13C', 'economy'),
(256, 2, '13D', 'economy'),
(257, 2, '13E', 'economy'),
(258, 2, '13F', 'economy'),
(259, 2, '14A', 'economy'),
(260, 2, '14B', 'economy'),
(261, 2, '14C', 'economy'),
(262, 2, '14D', 'economy'),
(263, 2, '14E', 'economy'),
(264, 2, '14F', 'economy'),
(265, 2, '15A', 'economy'),
(266, 2, '15B', 'economy'),
(267, 2, '15C', 'economy'),
(268, 2, '15D', 'economy'),
(269, 2, '15E', 'economy'),
(270, 2, '15F', 'economy'),
(271, 2, '16A', 'economy'),
(272, 2, '16B', 'economy'),
(273, 2, '16C', 'economy'),
(274, 2, '16D', 'economy'),
(275, 2, '16E', 'economy'),
(276, 2, '16F', 'economy'),
(277, 2, '17A', 'economy'),
(278, 2, '17B', 'economy'),
(279, 2, '17C', 'economy'),
(280, 2, '17D', 'economy'),
(281, 2, '17E', 'economy'),
(282, 2, '17F', 'economy'),
(283, 2, '18A', 'economy'),
(284, 2, '18B', 'economy'),
(285, 2, '18C', 'economy'),
(286, 2, '18D', 'economy'),
(287, 2, '18E', 'economy'),
(288, 2, '18F', 'economy'),
(289, 2, '19A', 'economy'),
(290, 2, '19B', 'economy'),
(291, 2, '19C', 'economy'),
(292, 2, '19D', 'economy'),
(293, 2, '19E', 'economy'),
(294, 2, '19F', 'economy'),
(295, 2, '20A', 'economy'),
(296, 2, '20B', 'economy'),
(297, 2, '20C', 'economy'),
(298, 2, '20D', 'economy'),
(299, 2, '20E', 'economy'),
(300, 2, '20F', 'economy'),
(301, 2, '21A', 'economy'),
(302, 2, '21B', 'economy'),
(303, 2, '21C', 'economy'),
(304, 2, '21D', 'economy'),
(305, 2, '21E', 'economy'),
(306, 2, '21F', 'economy'),
(307, 2, '22A', 'economy'),
(308, 2, '22B', 'economy'),
(309, 2, '22C', 'economy'),
(310, 2, '22D', 'economy'),
(311, 2, '22E', 'economy'),
(312, 2, '22F', 'economy'),
(313, 2, '23A', 'economy'),
(314, 2, '23B', 'economy'),
(315, 2, '23C', 'economy'),
(316, 2, '23D', 'economy'),
(317, 2, '23E', 'economy'),
(318, 2, '23F', 'economy'),
(319, 2, '24A', 'economy'),
(320, 2, '24B', 'economy'),
(321, 2, '24C', 'economy'),
(322, 2, '24D', 'economy'),
(323, 2, '24E', 'economy'),
(324, 2, '24F', 'economy'),
(325, 2, '25A', 'economy'),
(326, 2, '25B', 'economy'),
(327, 2, '25C', 'economy'),
(328, 2, '25D', 'economy'),
(329, 2, '25E', 'economy'),
(330, 2, '25F', 'economy'),
(331, 2, '26A', 'economy'),
(332, 2, '26B', 'economy'),
(333, 2, '26C', 'economy'),
(334, 2, '26D', 'economy'),
(335, 2, '26E', 'economy'),
(336, 2, '26F', 'economy'),
(337, 2, '27A', 'economy'),
(338, 2, '27B', 'economy'),
(339, 2, '27C', 'economy'),
(340, 2, '27D', 'economy'),
(341, 2, '27E', 'economy'),
(342, 2, '27F', 'economy'),
(343, 2, '28A', 'economy'),
(344, 2, '28B', 'economy'),
(345, 2, '28C', 'economy'),
(346, 2, '28D', 'economy'),
(347, 2, '28E', 'economy'),
(348, 2, '28F', 'economy'),
(349, 2, '29A', 'economy'),
(350, 2, '29B', 'economy'),
(351, 2, '29C', 'economy'),
(352, 2, '29D', 'economy'),
(353, 2, '29E', 'economy'),
(354, 2, '29F', 'economy'),
(355, 2, '30A', 'economy'),
(356, 2, '30B', 'economy'),
(357, 2, '30C', 'economy'),
(358, 2, '30D', 'economy'),
(359, 2, '30E', 'economy'),
(360, 2, '30F', 'economy'),
(361, 3, '1A', 'business'),
(362, 3, '1B', 'business'),
(363, 3, '1C', 'business'),
(364, 3, '1D', 'business'),
(365, 3, '1E', 'business'),
(366, 3, '1F', 'business'),
(367, 3, '2A', 'business'),
(368, 3, '2B', 'business'),
(369, 3, '2C', 'business'),
(370, 3, '2D', 'business'),
(371, 3, '2E', 'business'),
(372, 3, '2F', 'business'),
(373, 3, '3A', 'business'),
(374, 3, '3B', 'business'),
(375, 3, '3C', 'business'),
(376, 3, '3D', 'business'),
(377, 3, '3E', 'business'),
(378, 3, '3F', 'business'),
(379, 3, '4A', 'premium'),
(380, 3, '4B', 'premium'),
(381, 3, '4C', 'premium'),
(382, 3, '4D', 'premium'),
(383, 3, '4E', 'premium'),
(384, 3, '4F', 'premium'),
(385, 3, '5A', 'premium'),
(386, 3, '5B', 'premium'),
(387, 3, '5C', 'premium'),
(388, 3, '5D', 'premium'),
(389, 3, '5E', 'premium'),
(390, 3, '5F', 'premium'),
(391, 3, '6A', 'premium'),
(392, 3, '6B', 'premium'),
(393, 3, '6C', 'premium'),
(394, 3, '6D', 'premium'),
(395, 3, '6E', 'premium'),
(396, 3, '6F', 'premium'),
(397, 3, '7A', 'premium'),
(398, 3, '7B', 'premium'),
(399, 3, '7C', 'premium'),
(400, 3, '7D', 'premium'),
(401, 3, '7E', 'premium'),
(402, 3, '7F', 'premium'),
(403, 3, '8A', 'economy'),
(404, 3, '8B', 'economy'),
(405, 3, '8C', 'economy'),
(406, 3, '8D', 'economy'),
(407, 3, '8E', 'economy'),
(408, 3, '8F', 'economy'),
(409, 3, '9A', 'economy'),
(410, 3, '9B', 'economy'),
(411, 3, '9C', 'economy'),
(412, 3, '9D', 'economy'),
(413, 3, '9E', 'economy'),
(414, 3, '9F', 'economy'),
(415, 3, '10A', 'economy'),
(416, 3, '10B', 'economy'),
(417, 3, '10C', 'economy'),
(418, 3, '10D', 'economy'),
(419, 3, '10E', 'economy'),
(420, 3, '10F', 'economy'),
(421, 3, '11A', 'economy'),
(422, 3, '11B', 'economy'),
(423, 3, '11C', 'economy'),
(424, 3, '11D', 'economy'),
(425, 3, '11E', 'economy'),
(426, 3, '11F', 'economy'),
(427, 3, '12A', 'economy'),
(428, 3, '12B', 'economy'),
(429, 3, '12C', 'economy'),
(430, 3, '12D', 'economy'),
(431, 3, '12E', 'economy'),
(432, 3, '12F', 'economy'),
(433, 3, '13A', 'economy'),
(434, 3, '13B', 'economy'),
(435, 3, '13C', 'economy'),
(436, 3, '13D', 'economy'),
(437, 3, '13E', 'economy'),
(438, 3, '13F', 'economy'),
(439, 3, '14A', 'economy'),
(440, 3, '14B', 'economy'),
(441, 3, '14C', 'economy'),
(442, 3, '14D', 'economy'),
(443, 3, '14E', 'economy'),
(444, 3, '14F', 'economy'),
(445, 3, '15A', 'economy'),
(446, 3, '15B', 'economy'),
(447, 3, '15C', 'economy'),
(448, 3, '15D', 'economy'),
(449, 3, '15E', 'economy'),
(450, 3, '15F', 'economy'),
(451, 3, '16A', 'economy'),
(452, 3, '16B', 'economy'),
(453, 3, '16C', 'economy'),
(454, 3, '16D', 'economy'),
(455, 3, '16E', 'economy'),
(456, 3, '16F', 'economy'),
(457, 3, '17A', 'economy'),
(458, 3, '17B', 'economy'),
(459, 3, '17C', 'economy'),
(460, 3, '17D', 'economy'),
(461, 3, '17E', 'economy'),
(462, 3, '17F', 'economy'),
(463, 3, '18A', 'economy'),
(464, 3, '18B', 'economy'),
(465, 3, '18C', 'economy'),
(466, 3, '18D', 'economy'),
(467, 3, '18E', 'economy'),
(468, 3, '18F', 'economy'),
(469, 3, '19A', 'economy'),
(470, 3, '19B', 'economy'),
(471, 3, '19C', 'economy'),
(472, 3, '19D', 'economy'),
(473, 3, '19E', 'economy'),
(474, 3, '19F', 'economy'),
(475, 3, '20A', 'economy'),
(476, 3, '20B', 'economy'),
(477, 3, '20C', 'economy'),
(478, 3, '20D', 'economy'),
(479, 3, '20E', 'economy'),
(480, 3, '20F', 'economy'),
(481, 3, '21A', 'economy'),
(482, 3, '21B', 'economy'),
(483, 3, '21C', 'economy'),
(484, 3, '21D', 'economy'),
(485, 3, '21E', 'economy'),
(486, 3, '21F', 'economy'),
(487, 3, '22A', 'economy'),
(488, 3, '22B', 'economy'),
(489, 3, '22C', 'economy'),
(490, 3, '22D', 'economy'),
(491, 3, '22E', 'economy'),
(492, 3, '22F', 'economy'),
(493, 3, '23A', 'economy'),
(494, 3, '23B', 'economy'),
(495, 3, '23C', 'economy'),
(496, 3, '23D', 'economy'),
(497, 3, '23E', 'economy'),
(498, 3, '23F', 'economy'),
(499, 3, '24A', 'economy'),
(500, 3, '24B', 'economy'),
(501, 3, '24C', 'economy'),
(502, 3, '24D', 'economy'),
(503, 3, '24E', 'economy'),
(504, 3, '24F', 'economy'),
(505, 3, '25A', 'economy'),
(506, 3, '25B', 'economy'),
(507, 3, '25C', 'economy'),
(508, 3, '25D', 'economy'),
(509, 3, '25E', 'economy'),
(510, 3, '25F', 'economy'),
(511, 3, '26A', 'economy'),
(512, 3, '26B', 'economy'),
(513, 3, '26C', 'economy'),
(514, 3, '26D', 'economy'),
(515, 3, '26E', 'economy'),
(516, 3, '26F', 'economy'),
(517, 3, '27A', 'economy'),
(518, 3, '27B', 'economy'),
(519, 3, '27C', 'economy'),
(520, 3, '27D', 'economy'),
(521, 3, '27E', 'economy'),
(522, 3, '27F', 'economy'),
(523, 3, '28A', 'economy'),
(524, 3, '28B', 'economy'),
(525, 3, '28C', 'economy'),
(526, 3, '28D', 'economy'),
(527, 3, '28E', 'economy'),
(528, 3, '28F', 'economy'),
(529, 3, '29A', 'economy'),
(530, 3, '29B', 'economy'),
(531, 3, '29C', 'economy'),
(532, 3, '29D', 'economy'),
(533, 3, '29E', 'economy'),
(534, 3, '29F', 'economy'),
(535, 3, '30A', 'economy'),
(536, 3, '30B', 'economy'),
(537, 3, '30C', 'economy'),
(538, 3, '30D', 'economy'),
(539, 3, '30E', 'economy'),
(540, 3, '30F', 'economy');

-- --------------------------------------------------------

--
-- Table structure for table `seat_holds`
--

CREATE TABLE `seat_holds` (
  `hold_id` int(11) NOT NULL,
  `flight_id` int(11) NOT NULL,
  `seat_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `seat_holds`
--

INSERT INTO `seat_holds` (`hold_id`, `flight_id`, `seat_id`, `user_id`, `expires_at`) VALUES
(29, 14, 5, 4, '2026-12-12 12:31:20');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(255) NOT NULL,
  `role` enum('admin','customer') DEFAULT 'customer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password_hash`, `phone`, `role`) VALUES
(1, 'Hiteshi Visawadia', 'hiteshiv51@gmail.com', '$2y$12$x4JZAFhY5pb1C3SnlRGayeMEZz2GPyIJOU/DmyadbDWWXPqstiUWa', '8770049464', 'admin'),
(2, 'Dakshayani Agrawal', 'daksha@gmail.com', '$2y$12$afhupJHVW/y9tP.Qvx.K5uUNqaeNeKmuODCvNrQCioAr0S0ixhKTS', '5898741203', 'customer'),
(4, 'Trisha Dwivedi', 'trisha@gmail.com', '$2y$12$OMTsr4/bf4x.cWa4NtIOAO.t.oe4qI5ES/IishEanP03/oAmwhZE6', '4589658722', 'customer'),
(5, 'Divya', 'divya@gmail.com', '$2y$12$ux2XR62dTd6S1qtSgE3jo.Uj0kBLzN6x7HHukSJlW49.f/9tYpmy2', '4545454544', 'customer'),
(6, 'Dishika', 'd@gmail.com', '$2y$12$us4Yto.L7S6rLrQtLqLXjOK9v8YWXN794aXbXAvdL9WnYeUJyylhC', '4545454545', 'customer'),
(7, 'Aryan', 'aryan@gmail.com', '$2y$12$LuxYkOFWsQ8oJ.ShixANYeXxZ0v/CrXBBOIVc3jW./Ve1v9aga06.', 't/8b1hVeGeeDIwWRAYWPaRBKQYRODj1KTeWXOmADepA=', 'customer');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `aircraft`
--
ALTER TABLE `aircraft`
  ADD PRIMARY KEY (`aircraft_id`);

--
-- Indexes for table `airports`
--
ALTER TABLE `airports`
  ADD PRIMARY KEY (`airport_id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD UNIQUE KEY `pnr` (`pnr`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `flight_id` (`flight_id`);

--
-- Indexes for table `fares`
--
ALTER TABLE `fares`
  ADD PRIMARY KEY (`fare_id`),
  ADD UNIQUE KEY `flight_id` (`flight_id`,`class`);

--
-- Indexes for table `flights`
--
ALTER TABLE `flights`
  ADD PRIMARY KEY (`flight_id`),
  ADD KEY `origin_airport_id` (`origin_airport_id`),
  ADD KEY `destination_airport_id` (`destination_airport_id`),
  ADD KEY `aircraft_id` (`aircraft_id`);

--
-- Indexes for table `passengers`
--
ALTER TABLE `passengers`
  ADD PRIMARY KEY (`passenger_id`),
  ADD UNIQUE KEY `flight_id` (`flight_id`,`seat_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `seat_id` (`seat_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `seats`
--
ALTER TABLE `seats`
  ADD PRIMARY KEY (`seat_id`),
  ADD UNIQUE KEY `aircraft_id` (`aircraft_id`,`seat_no`);

--
-- Indexes for table `seat_holds`
--
ALTER TABLE `seat_holds`
  ADD PRIMARY KEY (`hold_id`),
  ADD UNIQUE KEY `flight_id` (`flight_id`,`seat_id`),
  ADD KEY `seat_id` (`seat_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `aircraft`
--
ALTER TABLE `aircraft`
  MODIFY `aircraft_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `airports`
--
ALTER TABLE `airports`
  MODIFY `airport_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `fares`
--
ALTER TABLE `fares`
  MODIFY `fare_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `flights`
--
ALTER TABLE `flights`
  MODIFY `flight_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `passengers`
--
ALTER TABLE `passengers`
  MODIFY `passenger_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `seats`
--
ALTER TABLE `seats`
  MODIFY `seat_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=541;

--
-- AUTO_INCREMENT for table `seat_holds`
--
ALTER TABLE `seat_holds`
  MODIFY `hold_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`flight_id`) REFERENCES `flights` (`flight_id`);

--
-- Constraints for table `fares`
--
ALTER TABLE `fares`
  ADD CONSTRAINT `fares_ibfk_1` FOREIGN KEY (`flight_id`) REFERENCES `flights` (`flight_id`);

--
-- Constraints for table `flights`
--
ALTER TABLE `flights`
  ADD CONSTRAINT `flights_ibfk_1` FOREIGN KEY (`origin_airport_id`) REFERENCES `airports` (`airport_id`),
  ADD CONSTRAINT `flights_ibfk_2` FOREIGN KEY (`destination_airport_id`) REFERENCES `airports` (`airport_id`),
  ADD CONSTRAINT `flights_ibfk_3` FOREIGN KEY (`aircraft_id`) REFERENCES `aircraft` (`aircraft_id`);

--
-- Constraints for table `passengers`
--
ALTER TABLE `passengers`
  ADD CONSTRAINT `passengers_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`),
  ADD CONSTRAINT `passengers_ibfk_2` FOREIGN KEY (`flight_id`) REFERENCES `flights` (`flight_id`),
  ADD CONSTRAINT `passengers_ibfk_3` FOREIGN KEY (`seat_id`) REFERENCES `seats` (`seat_id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`);

--
-- Constraints for table `seats`
--
ALTER TABLE `seats`
  ADD CONSTRAINT `seats_ibfk_1` FOREIGN KEY (`aircraft_id`) REFERENCES `aircraft` (`aircraft_id`);

--
-- Constraints for table `seat_holds`
--
ALTER TABLE `seat_holds`
  ADD CONSTRAINT `seat_holds_ibfk_1` FOREIGN KEY (`flight_id`) REFERENCES `flights` (`flight_id`),
  ADD CONSTRAINT `seat_holds_ibfk_2` FOREIGN KEY (`seat_id`) REFERENCES `seats` (`seat_id`),
  ADD CONSTRAINT `seat_holds_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
