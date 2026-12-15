-- ==============================================================================
-- SCHEMA BASIS DATA AISSYA LAUNDRY
-- Proyek Individu Pemrograman Web Berbasis OBE - Universitas Borneo Tarakan
-- Sesuai Modul 10: Integrasi Basis Data, Data Modeling, PDO, ERD & Prepared Statements
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS aissya_laundry 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE aissya_laundry;

-- ------------------------------------------------------------------------------
-- 1. TABEL PENGGUNA (users)
-- Menyimpan kredensial admin dan pelanggan dengan password hashing (bcrypt)
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
    no_hp VARCHAR(25) NOT NULL,
    alamat TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_role (role),
    INDEX idx_user_email (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------------------
-- 2. TABEL LAYANAN / PAKET LAUNDRY (layanan)
-- Master data tarif paket cuci kiloan, satuan, dan express
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS layanan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_layanan VARCHAR(120) NOT NULL,
    kategori ENUM('Kiloan', 'Satuan', 'Express') NOT NULL DEFAULT 'Kiloan',
    harga INT UNSIGNED NOT NULL DEFAULT 0,
    satuan VARCHAR(20) NOT NULL DEFAULT 'kg',
    estimasi_hari INT UNSIGNED NOT NULL DEFAULT 2,
    deskripsi TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_layanan_kategori (kategori)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------------------
-- 3. TABEL TRANSAKSI / PESANAN (pesanan)
-- Mencatat order penjemputan & status laundry antar-jemput
-- Relasi: Many-to-One ke users dan Many-to-One ke layanan
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pesanan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(30) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NOT NULL,
    layanan_id BIGINT UNSIGNED NOT NULL,
    berat_jumlah DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    total_biaya INT UNSIGNED NOT NULL DEFAULT 0,
    tanggal_pesan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    tanggal_jemput DATE NOT NULL,
    status ENUM('Menunggu', 'Diproses', 'Siap Diantar', 'Selesai', 'Batal') NOT NULL DEFAULT 'Menunggu',
    catatan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pesanan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pesanan_layanan FOREIGN KEY (layanan_id) REFERENCES layanan(id) ON DELETE RESTRICT,
    INDEX idx_pesanan_status (status),
    INDEX idx_pesanan_user (user_id),
    INDEX idx_pesanan_tanggal (tanggal_jemput)
) ENGINE=InnoDB;

-- ==============================================================================
-- DATA AWAL / SEED DATA UNTUK PENGUJIAN DAN DEMO SISTEM
-- ==============================================================================

-- Seed Akun Pengguna:
-- 1. admin / admin123 (Admin Utama Sistem)
-- 2. andi / luna123 atau umkm123 (Pelanggan Reguler)
INSERT INTO users (nama, email, username, password_hash, role, no_hp, alamat) VALUES
('Admin Utama Aissya', 'admin@aissyalaundry.com', 'admin', '$2y$12$qgsspFsOe.32h6/qSwMfEem93FnE5wSjr2ma3.GqL/PJFDjPPIVpu', 'admin', '081234567890', 'Jl. Kusuma Bangsa No. 12, Tarakan'),
('Andi', 'luna@gmail.com', 'luna', '$2y$12$T.mcUNNGrFOlEpT.FsgnXO9.Z6zKWweO0/RVaig.Ro5AAitMihwcK', 'pelanggan', '082198765432', 'Jl. Sebengkok Waru RT 04, Tarakan'),
('Andi', 'AndiMuhammadArsa@gmail.com', 'andi', '$2y$12$1/.UJeLtU3wFcWNBtBPQMebWe9qSEbsnLdixc7oNA6vOrQ6BUFo9W', 'pelanggan', '082287115221', 'Universitas Borneo Tarakan, Kaltara')
ON DUPLICATE KEY UPDATE nama=VALUES(nama);

-- Seed Data Layanan Laundry
INSERT INTO layanan (nama_layanan, kategori, harga, satuan, estimasi_hari, deskripsi) VALUES
('Cuci Komplit (Cuci + Setrika Uap)', 'Kiloan', 8000, 'kg', 2, 'Pakaian dicuci bersih, diberi pewangi tahan lama, disetrika uap rapi, dan dikemas plastik kedap udara.'),
('Cuci Kering Lipat', 'Kiloan', 6000, 'kg', 2, 'Pakaian dicuci bersih higienis, dikeringkan mesin hingga 100%, dan dilipat rapi.'),
('Setrika Uap Kiloan', 'Kiloan', 5000, 'kg', 1, 'Layanan khusus setrika uap halus untuk pakaian yang sudah dicuci sendiri di rumah.'),
('Cuci Bed Cover & Selimut', 'Satuan', 25000, 'pcs', 3, 'Pembersihan mendalam untuk bed cover besar dan selimut tebal bebas tungau dan debu.'),
('Cuci Sepatu Premium', 'Satuan', 35000, 'pasang', 2, 'Deep cleaning khusus material sneakers, kanvas, suede dengan sabun premium anti-rusak.'),
('Express Kilat 6 Jam Selesai', 'Express', 15000, 'kg', 1, 'Layanan prioritas selesai hari ini, siap antar kembali ke lokasi pelanggan dalam hitungan jam.')
ON DUPLICATE KEY UPDATE nama_layanan=VALUES(nama_layanan);

-- Seed Data Pesanan Laundry
INSERT INTO pesanan (kode_pesanan, user_id, layanan_id, berat_jumlah, total_biaya, tanggal_jemput, status, catatan) VALUES
('AL-2026-001', 2, 1, 4.00, 32000, CURDATE(), 'Diproses', 'Tolong jangan pakai pewangi berlebihan untuk seragam putih.'),
('AL-2026-002', 3, 5, 2.00, 70000, CURDATE(), 'Menunggu', 'Sepatu lari warna putih tolong bagian midsole dibersihkan ekstra.'),
('AL-2026-003', 2, 4, 1.00, 25000, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Selesai', 'Bed cover king size motif bunga.')
ON DUPLICATE KEY UPDATE kode_pesanan=VALUES(kode_pesanan);

