-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 01, 2025 at 06:00 PM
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
-- Database: `switch`
--

-- --------------------------------------------------------

--
-- Table structure for table `switches`
--

CREATE TABLE `switches` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `mgmt_ip` varchar(64) NOT NULL,
  `api_user` varchar(64) NOT NULL,
  `api_pass` varchar(128) NOT NULL,
  `location` varchar(120) DEFAULT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `switches`
--

INSERT INTO `switches` (`id`, `label`, `mgmt_ip`, `api_user`, `api_pass`, `location`, `enabled`, `created_at`, `updated_at`) VALUES
(1, 'Core Switch', '10.250.250.2', 'swapon', 's9124', 'DC', 1, '2025-10-01 13:46:57', '2025-10-01 13:46:57'),
(2, 'Nilkuthi Switch', '10.250.250.3', 'swapon', 's9124', 'Nilkuthi', 1, '2025-10-01 13:46:57', '2025-10-01 13:46:57'),
(3, 'Mahmudabad Switch', '10.250.250.4', 'swapon', 's9124', 'Mahmudabad', 1, '2025-10-01 13:46:57', '2025-10-01 15:16:37'),
(4, 'Bhairab Switch', '10.250.250.5', 'swapon', 's9124', 'Bhairab', 1, '2025-10-01 13:46:57', '2025-10-01 15:16:36'),
(5, 'Narayanpur Switch', '10.250.250.6', 'swapon', 's9124', 'Narayanpur', 1, '2025-10-01 13:46:57', '2025-10-01 15:16:33');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `switches`
--
ALTER TABLE `switches`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `switches`
--
ALTER TABLE `switches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
