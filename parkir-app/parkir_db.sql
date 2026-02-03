-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 02, 2026 at 06:01 PM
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
-- Database: `parkir_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `area_parkir`
--

CREATE TABLE `area_parkir` (
  `id` int(11) NOT NULL,
  `kode_area` varchar(10) NOT NULL,
  `nama_area` varchar(100) NOT NULL,
  `kapasitas` int(11) NOT NULL,
  `tersedia` int(11) NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `area_parkir`
--

INSERT INTO `area_parkir` (`id`, `kode_area`, `nama_area`, `kapasitas`, `tersedia`, `status`) VALUES
(1, 'B-01', 'Area B-a', 30, 30, 'aktif'),
(2, 'B-02', 'Area B-b', 30, 27, 'aktif'),
(3, 'B-03', 'Area B-c', 30, 28, 'aktif'),
(4, 'B-04', 'Area B-d', 30, 30, 'aktif'),
(5, 'Z-00', 'Area A-a', 20, 17, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `kendaraan`
--

CREATE TABLE `kendaraan` (
  `id` int(11) NOT NULL,
  `no_plat` varchar(15) NOT NULL,
  `jenis_kendaraan` varchar(50) NOT NULL,
  `merk` varchar(50) DEFAULT NULL,
  `warna` varchar(30) DEFAULT NULL,
  `pemilik` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kendaraan`
--

INSERT INTO `kendaraan` (`id`, `no_plat`, `jenis_kendaraan`, `merk`, `warna`, `pemilik`) VALUES
(1, 'B 1250 GUE', 'Mobil', 'Honda', 'Hitam', 'Ahmad Julian'),
(2, 'AB 32511 BE', 'Crosang', 'Angkutan umum', 'Hitam', ''),
(3, 'BA 7684 UB', 'Mobil', 'Toyota', 'Abu-abu', ''),
(4, 'AC 7865 EG', 'Bus', '', 'Hijau', ''),
(5, 'AB 3251 BE', 'Truk', 'Toyota', 'Abu-abu', 'Memed Putrea'),
(6, 'B 1250 GUE', 'Mobil', NULL, NULL, NULL),
(7, 'B 1250 GUGA', 'Motor', 'Honda', 'Hitam', ''),
(8, 'BA 7684 UI', 'Sepeda', NULL, NULL, NULL),
(9, 'B 1250 GUGA', 'Sepeda', NULL, NULL, NULL),
(10, 'BA 7684 UB', 'Bus', NULL, NULL, NULL),
(11, 'N 3456 OI', 'Mobil', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `log_aktifitas`
--

CREATE TABLE `log_aktifitas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `aktivitas` text NOT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_aktifitas`
--

INSERT INTO `log_aktifitas` (`id`, `user_id`, `aktivitas`, `waktu`) VALUES
(1, 1, 'Login ke sistem', '2026-02-02 08:41:59'),
(2, 1, 'Menambah user: admin2', '2026-02-02 08:42:34'),
(3, 1, 'Menghapus user ID: 4', '2026-02-02 08:43:34'),
(4, 1, 'Logout dari sistem', '2026-02-02 08:43:36'),
(5, 2, 'Login ke sistem', '2026-02-02 08:43:45'),
(6, 2, 'Logout dari sistem', '2026-02-02 08:44:26'),
(7, 1, 'Login ke sistem', '2026-02-02 08:44:35'),
(8, 1, 'Menambah area parkir: Area b lantai 2 (B-01)', '2026-02-02 08:44:55'),
(9, 1, 'Logout dari sistem', '2026-02-02 08:45:10'),
(10, 2, 'Login ke sistem', '2026-02-02 08:45:16'),
(11, 2, 'Transaksi masuk: TRX-20260202-9407 - B 1250 GUE', '2026-02-02 08:48:18'),
(12, 2, 'Transaksi keluar: TRX-20260202-9407 - Biaya: Rp 5,000', '2026-02-02 08:49:11'),
(13, 2, 'Logout dari sistem', '2026-02-02 08:49:43'),
(14, 3, 'Login ke sistem', '2026-02-02 08:49:54'),
(15, 3, 'Logout dari sistem', '2026-02-02 08:52:16'),
(16, 1, 'Login ke sistem', '2026-02-02 08:52:25'),
(17, 1, 'Logout dari sistem', '2026-02-02 08:54:34'),
(18, 2, 'Login ke sistem', '2026-02-02 08:54:42'),
(19, 2, 'Logout dari sistem', '2026-02-02 11:56:55'),
(20, 1, 'Login ke sistem', '2026-02-02 11:57:00'),
(21, 1, 'Logout dari sistem', '2026-02-02 12:05:04'),
(22, 2, 'Login ke sistem', '2026-02-02 12:05:13'),
(23, 2, 'Transaksi masuk: TRX-20260202-2785 - AB 32511 BE', '2026-02-02 12:11:37'),
(24, 2, 'Transaksi keluar: TRX-20260202-2785 - Biaya: Rp 3,000', '2026-02-02 12:13:10'),
(25, 2, 'Logout dari sistem', '2026-02-02 12:16:42'),
(26, 1, 'Login ke sistem', '2026-02-02 12:16:46'),
(27, 1, 'Menambah tarif: Bus', '2026-02-02 12:57:15'),
(28, 1, 'Menambah user: Sebastian', '2026-02-02 13:02:15'),
(29, 1, 'Menghapus user ID: 5', '2026-02-02 13:02:34'),
(30, 1, 'Mengupdate user ID: 3', '2026-02-02 13:03:00'),
(31, 1, 'Mengupdate user ID: 3', '2026-02-02 13:03:12'),
(32, 1, 'Mengupdate user ID: 3', '2026-02-02 13:08:20'),
(33, 1, 'Mengupdate user ID: 3', '2026-02-02 13:09:09'),
(34, 1, 'Mengupdate user ID: 3', '2026-02-02 13:09:39'),
(35, 1, 'Mengupdate user ID: 3', '2026-02-02 13:11:41'),
(36, 1, 'Menambah user: Johndoe', '2026-02-02 13:12:10'),
(37, 1, 'Menghapus user ID: 6', '2026-02-02 13:12:27'),
(38, 1, 'Menambah user: Johndoe', '2026-02-02 13:12:42'),
(39, 1, 'Logout dari sistem', '2026-02-02 13:13:00'),
(40, 7, 'Login ke sistem', '2026-02-02 13:13:09'),
(41, 7, 'Logout dari sistem', '2026-02-02 13:13:34'),
(42, 1, 'Login ke sistem', '2026-02-02 13:13:39'),
(43, 1, 'Logout dari sistem', '2026-02-02 13:14:37'),
(44, 2, 'Login ke sistem', '2026-02-02 13:14:40'),
(45, 2, 'Login ke sistem', '2026-02-02 13:18:48'),
(46, 2, 'Login ke sistem', '2026-02-02 13:19:19'),
(47, 2, 'Logout dari sistem', '2026-02-02 13:20:07'),
(48, 1, 'Login ke sistem', '2026-02-02 13:20:12'),
(49, 1, 'Mengupdate area parkir ID: 1', '2026-02-02 13:21:23'),
(50, 1, 'Logout dari sistem', '2026-02-02 13:41:43'),
(51, 3, 'Login ke sistem', '2026-02-02 13:41:49'),
(52, 3, 'Logout dari sistem', '2026-02-02 15:40:46'),
(53, 1, 'Login ke sistem', '2026-02-02 15:41:05'),
(54, 1, 'Menambah tarif: Truk', '2026-02-02 15:41:48'),
(55, 1, 'Mengupdate area parkir ID: 1', '2026-02-02 15:42:21'),
(56, 1, 'Menambah area parkir: Area B-b (B-02)', '2026-02-02 15:42:39'),
(57, 1, 'Menambah area parkir: Area B-c (B-03)', '2026-02-02 15:43:19'),
(58, 1, 'Menambah area parkir: Area B-d (B-04)', '2026-02-02 15:43:39'),
(59, 1, 'Logout dari sistem', '2026-02-02 15:43:50'),
(60, 2, 'Login ke sistem', '2026-02-02 15:43:56'),
(61, 2, 'Transaksi masuk: TRX-20260202-2455 - BA 7684 UB', '2026-02-02 15:49:21'),
(62, 2, 'Transaksi masuk: TRX-20260202-1301 - AC 7865 EG', '2026-02-02 16:05:47'),
(63, 2, 'Transaksi masuk: TRX-20260202-7356 - AB 3251 BE', '2026-02-02 16:20:34'),
(64, 2, 'Logout dari sistem', '2026-02-02 16:39:57'),
(65, 1, 'Login ke sistem', '2026-02-02 16:40:00'),
(66, 1, 'Menambah tarif: Crosang', '2026-02-02 16:40:22'),
(67, 1, 'Menambah area parkir: Area A-a (Z-00)', '2026-02-02 16:41:00'),
(68, 1, 'Logout dari sistem', '2026-02-02 16:41:03'),
(69, 2, 'Login ke sistem', '2026-02-02 16:41:07'),
(70, 2, 'Transaksi masuk: TRX-20260202-7966 - AB 32511 BE', '2026-02-02 16:58:07');

-- --------------------------------------------------------

--
-- Table structure for table `tarif_parkir`
--

CREATE TABLE `tarif_parkir` (
  `id` int(11) NOT NULL,
  `jenis_kendaraan` varchar(50) NOT NULL,
  `jam_pertama` decimal(10,2) NOT NULL,
  `per_jam_berikutnya` decimal(10,2) NOT NULL,
  `per_hari` decimal(10,2) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tarif_parkir`
--

INSERT INTO `tarif_parkir` (`id`, `jenis_kendaraan`, `jam_pertama`, `per_jam_berikutnya`, `per_hari`, `status`) VALUES
(1, 'Mobil', 5000.00, 3000.00, 50000.00, 'aktif'),
(2, 'Motor', 3000.00, 1500.00, 25000.00, 'aktif'),
(3, 'Sepeda', 1000.00, 500.00, 10000.00, 'aktif'),
(4, 'Bus', 5000.00, 10000.00, 30000.00, 'aktif'),
(5, 'Truk', 5000.00, 8000.00, 20000.00, 'aktif'),
(6, 'Crosang', 1000.00, 2000.00, 20000.00, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL,
  `kode_transaksi` varchar(20) NOT NULL,
  `kendaraan_id` int(11) NOT NULL,
  `area_id` int(11) NOT NULL,
  `petugas_id` int(11) NOT NULL,
  `waktu_masuk` datetime NOT NULL,
  `waktu_keluar` datetime DEFAULT NULL,
  `durasi_jam` int(11) DEFAULT NULL,
  `tarif_jam_pertama` decimal(10,2) DEFAULT NULL,
  `tarif_jam_berikutnya` decimal(10,2) DEFAULT NULL,
  `total_biaya` decimal(10,2) DEFAULT NULL,
  `status` enum('masuk','keluar') DEFAULT 'masuk'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id`, `kode_transaksi`, `kendaraan_id`, `area_id`, `petugas_id`, `waktu_masuk`, `waktu_keluar`, `durasi_jam`, `tarif_jam_pertama`, `tarif_jam_berikutnya`, `total_biaya`, `status`) VALUES
(1, 'TRX-20260202-9407', 1, 1, 2, '2026-02-02 15:48:18', '2026-02-02 15:49:11', 0, 5000.00, 3000.00, 5000.00, 'keluar'),
(2, 'TRX-20260202-2785', 2, 1, 2, '2026-02-02 19:11:37', '2026-02-02 19:13:10', 0, 3000.00, 1500.00, 3000.00, 'keluar'),
(3, 'TRX-20260202-2455', 3, 2, 2, '2026-02-02 22:49:21', NULL, NULL, NULL, NULL, NULL, 'masuk'),
(4, 'TRX-20260202-1301', 4, 4, 2, '2026-02-02 23:05:47', '2026-02-02 23:06:21', 1, 5000.00, 10000.00, 5000.00, 'keluar'),
(5, 'TRX-20260202-7356', 5, 3, 2, '2026-02-02 23:20:34', NULL, NULL, NULL, NULL, NULL, 'masuk'),
(6, 'TRX-20260202-7297', 6, 2, 2, '2026-02-02 23:23:54', NULL, NULL, NULL, NULL, NULL, 'masuk'),
(7, 'TRX-20260202-7101', 7, 1, 2, '2026-02-02 23:31:40', '2026-02-02 23:32:06', 1, NULL, NULL, 3000.00, 'keluar'),
(8, 'TRX-20260202-5653', 8, 5, 2, '2026-02-02 23:44:30', NULL, NULL, NULL, NULL, NULL, 'masuk'),
(9, 'TRX-20260202-8464', 9, 5, 2, '2026-02-02 23:45:16', NULL, NULL, NULL, NULL, NULL, 'masuk'),
(10, 'TRX-20260202-7966', 2, 3, 2, '2026-02-02 23:58:07', NULL, NULL, NULL, NULL, NULL, 'masuk'),
(11, 'TRX-20260202-1065', 10, 2, 2, '2026-02-02 23:59:20', NULL, NULL, NULL, NULL, NULL, 'masuk'),
(12, 'TRX-20260202-1706', 11, 5, 2, '2026-02-02 23:59:38', NULL, NULL, NULL, NULL, NULL, 'masuk');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `level` enum('admin','petugas','owner') NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `email`, `level`, `status`, `created_at`) VALUES
(1, 'admin', '$2y$10$T5E8fephgPZZ8B5J3bQzBegho/StIuJFiwaLzccJcvZ1I7PXwL8O.', 'Administrator Sistem', NULL, 'admin', 'aktif', '2026-02-02 08:39:51'),
(2, 'petugas1', '$2y$10$T5E8fephgPZZ8B5J3bQzBegho/StIuJFiwaLzccJcvZ1I7PXwL8O.', 'Budi Santoso', NULL, 'petugas', 'aktif', '2026-02-02 08:39:51'),
(3, 'owner', '$2y$10$T5E8fephgPZZ8B5J3bQzBegho/StIuJFiwaLzccJcvZ1I7PXwL8O.', 'Sebastian Jonathan', 'Sebastian_Jonathan@gmail.com', 'owner', 'aktif', '2026-02-02 08:39:51'),
(7, 'Johndoe', '$2y$10$GDC79vtAZTuP7DPPIune7.DnLra537gsZ9.FD.IFt2FW80/MAIrde', 'John Doe', '', 'owner', 'aktif', '2026-02-02 13:12:42');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `area_parkir`
--
ALTER TABLE `area_parkir`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_area` (`kode_area`);

--
-- Indexes for table `kendaraan`
--
ALTER TABLE `kendaraan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `log_aktifitas`
--
ALTER TABLE `log_aktifitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `tarif_parkir`
--
ALTER TABLE `tarif_parkir`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD KEY `kendaraan_id` (`kendaraan_id`),
  ADD KEY `area_id` (`area_id`),
  ADD KEY `petugas_id` (`petugas_id`);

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
-- AUTO_INCREMENT for table `area_parkir`
--
ALTER TABLE `area_parkir`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kendaraan`
--
ALTER TABLE `kendaraan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `log_aktifitas`
--
ALTER TABLE `log_aktifitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `tarif_parkir`
--
ALTER TABLE `tarif_parkir`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `log_aktifitas`
--
ALTER TABLE `log_aktifitas`
  ADD CONSTRAINT `log_aktifitas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`kendaraan_id`) REFERENCES `kendaraan` (`id`),
  ADD CONSTRAINT `transaksi_ibfk_2` FOREIGN KEY (`area_id`) REFERENCES `area_parkir` (`id`),
  ADD CONSTRAINT `transaksi_ibfk_3` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
