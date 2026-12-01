-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 08:37 AM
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
-- Database: `studyspace`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `booking_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`booking_id`, `room_id`, `student_id`, `booking_date`, `start_time`, `end_time`, `notes`, `created_at`) VALUES
(1, 1, '0393624', '2026-11-05', '10:00:00', '12:00:00', NULL, '2026-11-23 06:30:29'),
(2, 1, '0394838', '2026-11-24', '09:00:00', '11:00:00', 'Web Programming assignment planning', '2026-11-23 06:30:29'),
(3, 4, '0391102', '2026-11-24', '10:00:00', '12:00:00', 'Database design revision', '2026-11-23 06:30:29'),
(4, 3, '0391205', '2026-11-25', '14:00:00', '16:30:00', 'Group presentation rehearsal', '2026-11-23 06:30:29'),
(5, 2, '0391318', '2026-11-25', '13:00:00', '15:00:00', 'Quiet revision', '2026-11-23 06:30:29'),
(6, 3, '0391427', '2026-11-26', '15:00:00', '18:00:00', 'Capstone team meeting', '2026-11-23 06:30:29'),
(7, 1, '0393624', '2026-11-26', '09:00:00', '10:30:00', 'Study group', '2026-11-23 06:30:29');

-- --------------------------------------------------------

--
-- Table structure for table `booking_members`
--

CREATE TABLE `booking_members` (
  `booking_id` int(10) UNSIGNED NOT NULL,
  `student_id` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_members`
--

INSERT INTO `booking_members` (`booking_id`, `student_id`) VALUES
(1, '0391102'),
(1, '0394838'),
(2, '0391102'),
(2, '0393624'),
(3, '0391205'),
(4, '0391318'),
(4, '0391427'),
(5, '0391102'),
(6, '0393624'),
(7, '0394838');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `room_id` int(10) UNSIGNED NOT NULL,
  `room_name` varchar(100) NOT NULL,
  `capacity` tinyint(3) UNSIGNED NOT NULL,
  `location` varchar(100) NOT NULL,
  `equipment` varchar(255) NOT NULL,
  `status` enum('Available','Maintenance') NOT NULL DEFAULT 'Available'
) ;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`room_id`, `room_name`, `capacity`, `location`, `equipment`, `status`) VALUES
(1, 'Discussion Room A', 6, 'Library Level 2', 'Whiteboard, TV Screen', 'Available'),
(2, 'Quiet Pod 1', 2, 'Library Level 3', 'Power Sockets, LED Lamp', 'Available'),
(3, 'Group Study Suite', 10, 'Block D Level 4', 'Projector, Smart Board', 'Available'),
(4, 'Focus Room B', 4, 'Library Level 2', 'Whiteboard, Monitor', 'Available'),
(5, 'Innovation Lab', 8, 'Block E Level 1', 'Smart Board, Speaker System', 'Maintenance');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `student_id` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`student_id`, `full_name`, `password`, `is_admin`, `created_at`) VALUES
('0391102', 'Aisyah Rahman', '$2b$12$hvEOSH1lVpp6APw3Qooehu6rwike8ZjoiNd07NFqEIZCkWThZhsWq', 0, '2026-11-23 06:30:29'),
('0391205', 'Wei Jie Tan', '$2b$12$hvEOSH1lVpp6APw3Qooehu6rwike8ZjoiNd07NFqEIZCkWThZhsWq', 0, '2026-11-23 06:30:29'),
('0391318', 'Priya Nair', '$2b$12$hvEOSH1lVpp6APw3Qooehu6rwike8ZjoiNd07NFqEIZCkWThZhsWq', 0, '2026-11-23 06:30:29'),
('0391427', 'Daniel Lim', '$2b$12$hvEOSH1lVpp6APw3Qooehu6rwike8ZjoiNd07NFqEIZCkWThZhsWq', 0, '2026-11-23 06:30:29'),
('0393624', 'Ray', '$2b$12$5KWA5yeKNxi9inBIzQhBpuJ0DqxMavz7FAT37ZQbwOEE1el8saGg2', 0, '2026-11-23 06:30:29'),
('0393718', 'Anderson Chung', '$2b$12$ctuH9O0vSmhi/0iC6hJozOp9RssUQ25Yzy7n3I9tmm2zfHQOuX6D2', 1, '2026-11-23 06:30:29'),
('0393939', 'Alexander Lim', '$2y$10$7cvwAur8P49VQNgFkhBzIeFqM7AcOH/jbF11MdB6slGMr4x8ynHTy', 0, '2026-11-23 12:11:52'),
('0394838', 'Jia Min', '$2b$12$ctuH9O0vSmhi/0iC6hJozOp9RssUQ25Yzy7n3I9tmm2zfHQOuX6D2', 0, '2026-11-23 06:30:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `idx_room_slot` (`room_id`,`booking_date`,`start_time`,`end_time`),
  ADD KEY `fk_booking_user` (`student_id`);

--
-- Indexes for table `booking_members`
--
ALTER TABLE `booking_members`
  ADD PRIMARY KEY (`booking_id`,`student_id`),
  ADD KEY `fk_member_user` (`student_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`room_id`),
  ADD UNIQUE KEY `uq_room_name` (`room_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `room_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_booking_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_user` FOREIGN KEY (`student_id`) REFERENCES `users` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `booking_members`
--
ALTER TABLE `booking_members`
  ADD CONSTRAINT `fk_member_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_member_user` FOREIGN KEY (`student_id`) REFERENCES `users` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
