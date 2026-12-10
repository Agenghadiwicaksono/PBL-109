-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2026 at 02:40 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `reclaim`
--

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(30) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `contact` varchar(20) NOT NULL,
  `age` int(11) NOT NULL,
  `address` text NOT NULL,
  `email` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `role`, `contact`, `age`, `address`, `email`, `password_hash`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, '', 'user', '', 0, '', 'sora@gmail.com', '$2y$12$r4JSK8VOvO4KT1t8u4/QjOdyMP4kSAvofhn1cUO0zXsdQJz7Nv5pi', '2026-12-10 07:04:43', NULL, NULL),
(2, '', 'user', '', 0, '', 'ffgaktu@gmail.com', '$2y$12$qOcI8G8.IoYVi.UOKNHsLOVg2mtYkjyWxpY3EgnZcFBDGPeRxcdF.', '2026-12-10 09:29:36', NULL, NULL),
(3, '', 'user', '', 0, '', 'satu@gmail.com', '$2y$12$a8hiF.2I963xwxAuLV0FIOCrzk.o/VHgX65XhF48t2V1hg9/uwktS', '2026-12-10 09:34:19', NULL, NULL),
(4, '', 'user', '', 0, '', 'dua@gmail.com', '$2y$12$b0i3QoWoOAxkzoCGdspSx.rAKgjiZ4pEntSr9WcZr0u3OUDmIKp7C', '2026-12-10 13:35:44', NULL, NULL),
(5, '', 'user', '', 0, '', 'tiga@gmail.com', '$2y$12$O3oNDv4.0f61rIbNhilgU.vdKsLM2bA3PqeDSPkv9v3O5FENsX2v.', '2026-12-10 13:37:19', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
