-- ============================================
-- SIAKAD MINI — Sistem Informasi Manajemen Dosen & Mata Kuliah
-- Database: siakad_mini
-- Jalankan file ini di phpMyAdmin atau MySQL CLI
-- ============================================

CREATE DATABASE IF NOT EXISTS siakad_mini
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE siakad_mini;

-- Pengguna sistem (untuk autentikasi & otorisasi)
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','operator') NOT NULL DEFAULT 'operator',
    login_attempts INT UNSIGNED NOT NULL DEFAULT 0,
    locked_until   TIMESTAMP NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data dosen (dengan soft delete)
CREATE TABLE IF NOT EXISTS dosen (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nidn           CHAR(10)     NOT NULL UNIQUE,
    nama           VARCHAR(100) NOT NULL,
    email          VARCHAR(120) NOT NULL UNIQUE,
    program_studi  ENUM('Teknik Informatika','Sistem Informasi','Teknik Elektro') NOT NULL,
    foto           VARCHAR(255) NULL,
    status         ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at     TIMESTAMP    NULL,
    INDEX idx_status (status),
    INDEX idx_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mata kuliah
CREATE TABLE IF NOT EXISTS mata_kuliah (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode  VARCHAR(12)  NOT NULL UNIQUE,
    nama  VARCHAR(100) NOT NULL,
    sks   TINYINT UNSIGNED NOT NULL CHECK (sks BETWEEN 1 AND 6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pivot many-to-many
CREATE TABLE IF NOT EXISTS dosen_matakuliah (
    dosen_id       INT UNSIGNED NOT NULL,
    matakuliah_id  INT UNSIGNED NOT NULL,
    semester       ENUM('Ganjil','Genap') NOT NULL,
    PRIMARY KEY (dosen_id, matakuliah_id, semester),
    FOREIGN KEY (dosen_id)      REFERENCES dosen(id)        ON DELETE CASCADE,
    FOREIGN KEY (matakuliah_id) REFERENCES mata_kuliah(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit log (Level 3)
CREATE TABLE IF NOT EXISTS activity_log (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    aksi        VARCHAR(20)  NOT NULL,
    entitas     VARCHAR(50)  NOT NULL,
    entitas_id  INT UNSIGNED NULL,
    keterangan  VARCHAR(255) NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SEED DATA AKUN
-- Akun admin    : admin / admin123
-- Akun operator : operator / operator123
-- Hash dibuat via password_hash() dengan PASSWORD_BCRYPT
-- ============================================
INSERT INTO users (username, password_hash, role) VALUES
('admin',    '$2y$10$YEbSqCL7xBHaxLDJHLvhzuCfGxNhBZ.DQj6VsQ6Zy.aXEnR0O3yMy', 'admin'),
('operator', '$2y$10$mFElP7yAoIq0IbVJf3K5hOjS1.gC5E5Kf.3j1TFT7z0V5Rj7q1qLe', 'operator');

-- Data Mata Kuliah
INSERT INTO mata_kuliah (kode, nama, sks) VALUES
('TI101', 'Pemrograman Web', 3),
('TI102', 'Basis Data', 3),
('TI103', 'Algoritma & Pemrograman', 4),
('TI104', 'Jaringan Komputer', 3),
('TI105', 'Sistem Operasi', 3),
('TI106', 'Struktur Data', 3),
('TI107', 'Rekayasa Perangkat Lunak', 3),
('TI108', 'Kecerdasan Buatan', 3);

-- Data Dosen Contoh
INSERT INTO dosen (nidn, nama, email, program_studi, status) VALUES
('0001234567', 'Dr. Ahmad Fauzi, M.Kom', 'ahmad.fauzi@unsiq.ac.id', 'Teknik Informatika', 'aktif'),
('0001234568', 'Siti Nurhaliza, M.T.', 'siti.nurhaliza@unsiq.ac.id', 'Sistem Informasi', 'aktif'),
('0001234569', 'Budi Santoso, M.Cs.', 'budi.santoso@unsiq.ac.id', 'Teknik Informatika', 'aktif'),
('0001234570', 'Dewi Kartini, Ph.D.', 'dewi.kartini@unsiq.ac.id', 'Teknik Elektro', 'aktif'),
('0001234571', 'M. Alif Baihaqy, M.Kom', 'alif.baihaqy@unsiq.ac.id', 'Teknik Informatika', 'aktif'),
('0001234572', 'Ratna Sari, M.Kom', 'ratna.sari@unsiq.ac.id', 'Sistem Informasi', 'nonaktif');

-- Relasi dosen-matakuliah contoh
INSERT INTO dosen_matakuliah (dosen_id, matakuliah_id, semester) VALUES
(1, 1, 'Genap'), (1, 2, 'Genap'),
(2, 3, 'Ganjil'), (2, 4, 'Ganjil'),
(3, 5, 'Genap'), (3, 6, 'Ganjil'),
(4, 7, 'Genap'),
(5, 1, 'Ganjil'), (5, 8, 'Genap');
