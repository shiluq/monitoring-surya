-- =====================================================================
-- Monitoring Surya - skema database
-- XAMPP lokal : import file ini apa adanya lewat phpMyAdmin (tab Import).
-- Hosting     : HAPUS 2 baris CREATE DATABASE & USE di bawah ini, lalu
--               import lewat phpMyAdmin setelah memilih database dari panel.
-- =====================================================================



-- 1) Tabel pengguna (autentikasi & otorisasi berbasis role)
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Tabel utama panel surya
CREATE TABLE IF NOT EXISTS panel_surya (
    id VARCHAR(10) NOT NULL,
    lokasi VARCHAR(60) NOT NULL,
    tegangan DECIMAL(5,2) NOT NULL,
    arus DECIMAL(5,2) NOT NULL,
    jam TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Tabel relasi hasil pemeriksaan panel (1 panel -> banyak item pemeriksaan)
CREATE TABLE IF NOT EXISTS panel_pemeriksaan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    panel_id VARCHAR(10) NOT NULL,
    item ENUM('bersih', 'kabel', 'inverter') NOT NULL,
    UNIQUE KEY uq_panel_item (panel_id, item),
    CONSTRAINT fk_periksa_panel
        FOREIGN KEY (panel_id) REFERENCES panel_surya(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATA AWAL (Seed Data)
-- =====================================================================

-- Akun latihan admin: admin / rahasia123 (disimpan dalam bentuk bcrypt hash)
-- Untuk akun pengguna biasa (role 'user'), silakan daftar melalui register.php
INSERT IGNORE INTO users (username, password_hash, nama_lengkap, role) VALUES
('admin', '$2y$10$qDhJtRoFbV/l7j17vTCWbeXwj3XVHp0I/sQNxw12hOgFg6CUmqLye', 'Administrator', 'admin');

-- 12 data awal panel surya (sama dengan modul Pertemuan 10)
INSERT IGNORE INTO panel_surya (id, lokasi, tegangan, arus, jam) VALUES
('PV01', 'Atap Gedung A',    36.20, 7.80, 10),
('PV02', 'Atap Gedung A',    35.80, 7.50, 10),
('PV03', 'Atap Gedung B',    34.10, 6.90,  9),
('PV04', 'Atap Gedung B',    33.50, 6.20,  9),
('PV05', 'Lapangan Parkir',  37.00, 8.10, 11),
('PV06', 'Lapangan Parkir',  36.50, 7.90, 11),
('PV07', 'Atap Lab Elektro', 32.00, 5.40,  8),
('PV08', 'Atap Lab Elektro', 30.20, 4.80,  8),
('PV09', 'Atap Gedung C',    35.00, 7.10, 10),
('PV10', 'Atap Gedung C',    28.40, 3.90,  7),
('PV11', 'Pos Satpam',       34.80, 6.70,  9),
('PV12', 'Pos Satpam',       36.90, 7.60, 10);

-- Hasil pemeriksaan awal untuk PV01 - PV12 (semua 3 item tercentang)
INSERT IGNORE INTO panel_pemeriksaan (panel_id, item) VALUES
('PV01', 'bersih'), ('PV01', 'kabel'), ('PV01', 'inverter'),
('PV02', 'bersih'), ('PV02', 'kabel'), ('PV02', 'inverter'),
('PV03', 'bersih'), ('PV03', 'kabel'), ('PV03', 'inverter'),
('PV04', 'bersih'), ('PV04', 'kabel'), ('PV04', 'inverter'),
('PV05', 'bersih'), ('PV05', 'kabel'), ('PV05', 'inverter'),
('PV06', 'bersih'), ('PV06', 'kabel'), ('PV06', 'inverter'),
('PV07', 'bersih'), ('PV07', 'kabel'), ('PV07', 'inverter'),
('PV08', 'bersih'), ('PV08', 'kabel'), ('PV08', 'inverter'),
('PV09', 'bersih'), ('PV09', 'kabel'), ('PV09', 'inverter'),
('PV10', 'bersih'), ('PV10', 'kabel'), ('PV10', 'inverter'),
('PV11', 'bersih'), ('PV11', 'kabel'), ('PV11', 'inverter'),
('PV12', 'bersih'), ('PV12', 'kabel'), ('PV12', 'inverter');
