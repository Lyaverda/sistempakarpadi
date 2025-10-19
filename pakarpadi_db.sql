-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 18, 2025 at 07:56 AM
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
-- Database: `pakarpadi_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `diagnosis_results`
--

CREATE TABLE `diagnosis_results` (
  `id` int(11) NOT NULL,
  `diagnosis_date` datetime NOT NULL,
  `symptoms_ids` varchar(50) NOT NULL,
  `disease_id` varchar(2) NOT NULL,
  `cf_value` float NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `diagnosis_results`
--

INSERT INTO `diagnosis_results` (`id`, `diagnosis_date`, `symptoms_ids`, `disease_id`, `cf_value`, `user_id`) VALUES
(46, '2025-10-18 05:29:58', 'G1,G4,G5', 'P1', 0.6, 6);

-- --------------------------------------------------------

--
-- Table structure for table `diseases`
--

CREATE TABLE `diseases` (
  `id` varchar(2) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `diseases`
--

INSERT INTO `diseases` (`id`, `name`) VALUES
('P1', 'Blas (Pyricularia oryzae)'),
('P2', 'Hawar daun bakteri'),
('P3', 'Tungro'),
('P4', 'Stem rot'),
('P5', 'Bacterial leaf streak');

-- --------------------------------------------------------

--
-- Table structure for table `rules`
--

CREATE TABLE `rules` (
  `id` int(11) NOT NULL,
  `disease_id` varchar(2) NOT NULL,
  `symptoms_ids` varchar(20) NOT NULL,
  `cf` float NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `rules`
--

INSERT INTO `rules` (`id`, `disease_id`, `symptoms_ids`, `cf`) VALUES
(1, 'P1', 'G1,G2', 0.8),
(2, 'P1', 'G2,G9', 0.9),
(3, 'P3', 'G6,G4', 0.95),
(4, 'P4', 'G3', 0.85),
(5, 'P4', 'G7', 0.7),
(6, 'P2', 'G2,G10', 0.8),
(7, 'P5', 'G9,G8', 0.75),
(8, 'P1', 'G5', 0.6);

-- --------------------------------------------------------

--
-- Table structure for table `symptoms`
--

CREATE TABLE `symptoms` (
  `id` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `symptoms`
--

INSERT INTO `symptoms` (`id`, `name`) VALUES
('G1', 'Daun menguning'),
('G10', 'Tanaman layu'),
('G2', 'Daun berbintik coklat'),
('G3', 'Batang membusuk'),
('G4', 'Tanaman kerdil'),
('G5', 'Hama ulat pada daun'),
('G6', 'Daun menggulung'),
('G7', 'Akar membusuk'),
('G8', 'Daun kering'),
('G9', 'Bercak daun berbentuk oval');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','user') NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `role`, `created_at`) VALUES
(1, 'admin', 'admin123', 'Administrator', 'admin', '2025-10-13 11:48:58'),
(6, 'lalali', '$2y$10$RIMDhowS6tAZ9RmKoZSd4u9QDAQogYFX1Ugnc3TOXSD5KxRptultu', 'lalali', 'user', '2025-10-17 09:06:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `diagnosis_results`
--
ALTER TABLE `diagnosis_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `disease_id` (`disease_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `diseases`
--
ALTER TABLE `diseases`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rules`
--
ALTER TABLE `rules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `disease_id` (`disease_id`);

--
-- Indexes for table `symptoms`
--
ALTER TABLE `symptoms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `diagnosis_results`
--
ALTER TABLE `diagnosis_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `rules`
--
ALTER TABLE `rules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `diagnosis_results`
--
ALTER TABLE `diagnosis_results`
  ADD CONSTRAINT `diagnosis_results_ibfk_1` FOREIGN KEY (`disease_id`) REFERENCES `diseases` (`id`),
  ADD CONSTRAINT `diagnosis_results_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `rules`
--
ALTER TABLE `rules`
  ADD CONSTRAINT `rules_ibfk_1` FOREIGN KEY (`disease_id`) REFERENCES `diseases` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
