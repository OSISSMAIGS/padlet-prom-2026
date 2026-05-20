-- ============================================================
-- Padlet Live Wall - Database Setup
-- Database: padlet_prom_2026
-- Cara Import:
--   1. Buka phpMyAdmin di browser: http://localhost/phpmyadmin
--   2. Klik tab "SQL" atau "Import"
--   3. Paste/upload file ini lalu klik "Go"
-- ============================================================

-- Buat database jika belum ada
CREATE DATABASE IF NOT EXISTS `padlet_prom_2026`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Gunakan database tersebut
USE `padlet_prom_2026`;

-- Hapus tabel lama jika ada (untuk fresh install)
DROP TABLE IF EXISTS `messages`;

-- Buat tabel messages
CREATE TABLE `messages` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(255) NOT NULL,
  `message`    TEXT         NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Contoh data awal (opsional, bisa dihapus)
INSERT INTO `messages` (`title`, `message`, `created_at`) VALUES
('Selamat Datang!',  'Ini adalah Padlet Live Wall. Kirim pesan pertamamu!', NOW()),
('Tips Penggunaan',  'Klik tombol + untuk menambah pesan baru ke papan ini.', NOW()),
('Realtime Update',  'Pesan akan muncul otomatis tanpa perlu refresh halaman.', NOW()),
('Dark Mode',        'Coba klik tombol 🌙 di pojok kanan atas untuk dark mode!', NOW());
