-- File: database/parkir_db.sql

CREATE DATABASE IF NOT EXISTS parkir_db;
USE parkir_db;

-- Tabel Users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    level ENUM('admin', 'petugas', 'owner') NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Tarif Parkir
CREATE TABLE tarif_parkir (
    id INT PRIMARY KEY AUTO_INCREMENT,
    jenis_kendaraan VARCHAR(50) NOT NULL,
    jam_pertama DECIMAL(10,2) NOT NULL,
    per_jam_berikutnya DECIMAL(10,2) NOT NULL,
    per_hari DECIMAL(10,2),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif'
);

-- Tabel Area Parkir
CREATE TABLE area_parkir (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_area VARCHAR(10) UNIQUE NOT NULL,
    nama_area VARCHAR(100) NOT NULL,
    kapasitas INT NOT NULL,
    tersedia INT NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif'
);

-- Tabel Kendaraan
CREATE TABLE kendaraan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_plat VARCHAR(15) NOT NULL,
    jenis_kendaraan VARCHAR(50) NOT NULL,
    merk VARCHAR(50),
    warna VARCHAR(30),
    pemilik VARCHAR(100)
);

-- Tabel Transaksi
CREATE TABLE transaksi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_transaksi VARCHAR(20) UNIQUE NOT NULL,
    kendaraan_id INT NOT NULL,
    area_id INT NOT NULL,
    petugas_id INT NOT NULL,
    waktu_masuk DATETIME NOT NULL,
    waktu_keluar DATETIME,
    durasi_jam INT,
    tarif_jam_pertama DECIMAL(10,2),
    tarif_jam_berikutnya DECIMAL(10,2),
    total_biaya DECIMAL(10,2),
    status ENUM('masuk', 'keluar') DEFAULT 'masuk',
    FOREIGN KEY (kendaraan_id) REFERENCES kendaraan(id),
    FOREIGN KEY (area_id) REFERENCES area_parkir(id),
    FOREIGN KEY (petugas_id) REFERENCES users(id)
);

-- Tabel Log Aktifitas
CREATE TABLE log_aktifitas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    aktivitas TEXT NOT NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Data default
INSERT INTO users (username, password, nama_lengkap, level) VALUES
('admin', '$2y$10$YourHashHere', 'Administrator Sistem', 'admin'),
('petugas1', '$2y$10$YourHashHere', 'Budi Santoso', 'petugas'),
('owner', '$2y$10$YourHashHere', 'Pemilik Parkir', 'owner');

INSERT INTO tarif_parkir (jenis_kendaraan, jam_pertama, per_jam_berikutnya, per_hari) VALUES
('Mobil', 5000, 3000, 50000),
('Motor', 3000, 1500, 25000),
('Sepeda', 1000, 500, 10000);