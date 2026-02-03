-- ============================================
-- Smart Parking System Database
-- Complete Schema with Sample Data
-- ============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS parkir_db;
USE parkir_db;

-- Table: users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    level ENUM('admin', 'petugas', 'owner') NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: tarif_parkir
CREATE TABLE tarif_parkir (
    id INT PRIMARY KEY AUTO_INCREMENT,
    jenis_kendaraan VARCHAR(50) NOT NULL,
    jam_pertama DECIMAL(10,2) NOT NULL,
    per_jam_berikutnya DECIMAL(10,2) NOT NULL,
    per_hari DECIMAL(10,2),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: area_parkir
CREATE TABLE area_parkir (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_area VARCHAR(10) UNIQUE NOT NULL,
    nama_area VARCHAR(100) NOT NULL,
    kapasitas INT NOT NULL,
    tersedia INT NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: kendaraan
CREATE TABLE kendaraan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_plat VARCHAR(15) NOT NULL,
    jenis_kendaraan VARCHAR(50) NOT NULL,
    merk VARCHAR(50),
    warna VARCHAR(30),
    pemilik VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: transaksi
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kendaraan_id) REFERENCES kendaraan(id) ON DELETE CASCADE,
    FOREIGN KEY (area_id) REFERENCES area_parkir(id) ON DELETE CASCADE,
    FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table: log_aktifitas
CREATE TABLE log_aktifitas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    aktivitas TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- SAMPLE DATA
-- ============================================

-- Insert default users (password: hashed version of 'password123')
INSERT INTO users (username, password, nama_lengkap, email, level) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator Sistem', 'admin@smartparking.com', 'admin'),
('petugas1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Budi Santoso', 'budi@smartparking.com', 'petugas'),
('petugas2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Siti Rahayu', 'siti@smartparking.com', 'petugas'),
('owner', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pemilik Parkir', 'owner@smartparking.com', 'owner');

-- Insert tariff data
INSERT INTO tarif_parkir (jenis_kendaraan, jam_pertama, per_jam_berikutnya, per_hari) VALUES
('Mobil', 5000.00, 3000.00, 50000.00),
('Motor', 3000.00, 1500.00, 25000.00),
('Sepeda', 1000.00, 500.00, 10000.00),
('Truk', 10000.00, 5000.00, 100000.00),
('Bus', 15000.00, 8000.00, 150000.00);

-- Insert parking areas
INSERT INTO area_parkir (kode_area, nama_area, kapasitas, tersedia) VALUES
('A-01', 'Area Mobil A', 50, 35),
('A-02', 'Area Mobil B', 50, 40),
('M-01', 'Area Motor A', 100, 75),
('M-02', 'Area Motor B', 100, 80),
('S-01', 'Area Sepeda', 50, 45),
('T-01', 'Area Truk', 20, 15),
('B-01', 'Area Bus', 10, 8);

-- Insert sample vehicles
INSERT INTO kendaraan (no_plat, jenis_kendaraan, merk, warna, pemilik) VALUES
('B 1234 XYZ', 'Mobil', 'Toyota Avanza', 'Hitam', 'Budi Santoso'),
('B 5678 ABC', 'Mobil', 'Honda Civic', 'Putih', 'Siti Rahayu'),
('B 9012 DEF', 'Motor', 'Yamaha NMAX', 'Merah', 'Ahmad Fauzi'),
('B 3456 GHI', 'Motor', 'Honda Vario', 'Biru', 'Rina Wijaya'),
('B 7890 JKL', 'Sepeda', 'Polygon', 'Hijau', 'Dewi Anggraini');

-- Insert sample transactions
INSERT INTO transaksi (kode_transaksi, kendaraan_id, area_id, petugas_id, waktu_masuk, waktu_keluar, durasi_jam, tarif_jam_pertama, tarif_jam_berikutnya, total_biaya, status) VALUES
('TRX-20240115-0001', 1, 1, 2, '2024-01-15 08:30:00', '2024-01-15 10:30:00', 2, 5000.00, 3000.00, 8000.00, 'keluar'),
('TRX-20240115-0002', 2, 2, 2, '2024-01-15 09:15:00', '2024-01-15 12:15:00', 3, 5000.00, 3000.00, 11000.00, 'keluar'),
('TRX-20240115-0003', 3, 3, 3, '2024-01-15 10:00:00', NULL, NULL, NULL, NULL, NULL, 'masuk'),
('TRX-20240115-0004', 4, 4, 3, '2024-01-15 11:30:00', '2024-01-15 13:30:00', 2, 3000.00, 1500.00, 4500.00, 'keluar'),
('TRX-20240115-0005', 5, 5, 2, '2024-01-15 12:00:00', NULL, NULL, NULL, NULL, NULL, 'masuk');

-- Insert sample activity logs
INSERT INTO log_aktifitas (user_id, aktivitas, ip_address, user_agent) VALUES
(1, 'Login ke sistem', '192.168.1.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(2, 'Transaksi masuk: TRX-20240115-0001', '192.168.1.101', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(2, 'Transaksi keluar: TRX-20240115-0001', '192.168.1.101', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(3, 'Transaksi masuk: TRX-20240115-0003', '192.168.1.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

-- ============================================
-- INDEXES for Performance
-- ============================================

-- Index for users table
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_level ON users(level);
CREATE INDEX idx_users_status ON users(status);

-- Index for transaksi table
CREATE INDEX idx_transaksi_kode ON transaksi(kode_transaksi);
CREATE INDEX idx_transaksi_status ON transaksi(status);
CREATE INDEX idx_transaksi_waktu_masuk ON transaksi(waktu_masuk);
CREATE INDEX idx_transaksi_petugas ON transaksi(petugas_id);

-- Index for kendaraan table
CREATE INDEX idx_kendaraan_no_plat ON kendaraan(no_plat);

-- Index for log_aktifitas table
CREATE INDEX idx_log_user ON log_aktifitas(user_id);
CREATE INDEX idx_log_waktu ON log_aktifitas(waktu);

-- ============================================
-- STORED PROCEDURES
-- ============================================

-- Procedure untuk menghitung pendapatan harian
DELIMITER //
CREATE PROCEDURE GetDailyRevenue(
    IN p_date DATE
)
BEGIN
    SELECT 
        DATE(waktu_masuk) as tanggal,
        COUNT(*) as jumlah_transaksi,
        COALESCE(SUM(total_biaya), 0) as total_pendapatan,
        COUNT(CASE WHEN status = 'masuk' THEN 1 END) as aktif,
        COUNT(CASE WHEN status = 'keluar' THEN 1 END) as selesai
    FROM transaksi
    WHERE DATE(waktu_masuk) = p_date
    GROUP BY DATE(waktu_masuk);
END //
DELIMITER ;

-- Procedure untuk mendapatkan statistik bulanan
DELIMITER //
CREATE PROCEDURE GetMonthlyStats(
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT 
        YEAR(waktu_masuk) as tahun,
        MONTH(waktu_masuk) as bulan,
        COUNT(*) as total_transaksi,
        COALESCE(SUM(total_biaya), 0) as total_pendapatan,
        COUNT(DISTINCT petugas_id) as jumlah_petugas,
        COUNT(DISTINCT DATE(waktu_masuk)) as hari_operasional
    FROM transaksi
    WHERE YEAR(waktu_masuk) = p_year
        AND MONTH(waktu_masuk) = p_month
        AND status = 'keluar'
    GROUP BY YEAR(waktu_masuk), MONTH(waktu_masuk);
END //
DELIMITER ;

-- ============================================
-- TRIGGERS
-- ============================================

-- Trigger untuk update tersedia area parkir setelah transaksi masuk
DELIMITER //
CREATE TRIGGER after_transaction_insert
AFTER INSERT ON transaksi
FOR EACH ROW
BEGIN
    IF NEW.status = 'masuk' THEN
        UPDATE area_parkir 
        SET tersedia = tersedia - 1 
        WHERE id = NEW.area_id;
    END IF;
END //
DELIMITER ;

-- Trigger untuk update tersedia area parkir setelah transaksi keluar
DELIMITER //
CREATE TRIGGER after_transaction_update
AFTER UPDATE ON transaksi
FOR EACH ROW
BEGIN
    IF NEW.status = 'keluar' AND OLD.status = 'masuk' THEN
        UPDATE area_parkir 
        SET tersedia = tersedia + 1 
        WHERE id = NEW.area_id;
    END IF;
END //
DELIMITER ;

-- Trigger untuk log perubahan tarif
DELIMITER //
CREATE TRIGGER before_tarif_update
BEFORE UPDATE ON tarif_parkir
FOR EACH ROW
BEGIN
    INSERT INTO log_aktifitas (user_id, aktivitas)
    VALUES (1, CONCAT('Tarif updated: ', OLD.jenis_kendaraan, 
                      ' from ', OLD.jam_pertama, '/', OLD.per_jam_berikutnya,
                      ' to ', NEW.jam_pertama, '/', NEW.per_jam_berikutnya));
END //
DELIMITER ;

-- ============================================
-- VIEWS
-- ============================================

-- View untuk dashboard petugas
CREATE VIEW vw_petugas_dashboard AS
SELECT 
    u.id as petugas_id,
    u.nama_lengkap,
    COUNT(t.id) as total_transaksi_hari_ini,
    COALESCE(SUM(CASE WHEN t.status = 'keluar' THEN t.total_biaya ELSE 0 END), 0) as pendapatan_hari_ini,
    COUNT(CASE WHEN t.status = 'masuk' THEN 1 END) as kendaraan_aktif
FROM users u
LEFT JOIN transaksi t ON u.id = t.petugas_id AND DATE(t.waktu_masuk) = CURDATE()
WHERE u.level = 'petugas' AND u.status = 'aktif'
GROUP BY u.id;

-- View untuk laporan harian
CREATE VIEW vw_laporan_harian AS
SELECT 
    DATE(t.waktu_masuk) as tanggal,
    COUNT(*) as jumlah_transaksi,
    COALESCE(SUM(t.total_biaya), 0) as total_pendapatan,
    COUNT(DISTINCT t.petugas_id) as jumlah_petugas,
    GROUP_CONCAT(DISTINCT k.jenis_kendaraan) as jenis_kendaraan
FROM transaksi t
JOIN kendaraan k ON t.kendaraan_id = k.id
WHERE t.status = 'keluar'
GROUP BY DATE(t.waktu_masuk)
ORDER BY tanggal DESC;

-- View untuk utilisasi area parkir
CREATE VIEW vw_utilisasi_area AS
SELECT 
    a.*,
    COUNT(t.id) as sedang_digunakan,
    ROUND((COUNT(t.id) * 100.0 / a.kapasitas), 2) as persentase_terisi
FROM area_parkir a
LEFT JOIN transaksi t ON a.id = t.area_id AND t.status = 'masuk'
WHERE a.status = 'aktif'
GROUP BY a.id;

-- ============================================
-- FINAL COMMENTS
-- ============================================
-- Database ini siap untuk digunakan dengan aplikasi Smart Parking System
-- Password default untuk semua user: password123
-- Untuk production, ubah password default dan tambahkan security measures

COMMIT;