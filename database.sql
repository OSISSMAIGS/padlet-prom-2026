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

-- Buat tabel messages (dengan kolom image dan message nullable)
CREATE TABLE `messages` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `user_id`    VARCHAR(50)  NOT NULL,
  `title`      VARCHAR(255) NOT NULL,
  `message`    TEXT         NULL,
  `image`      VARCHAR(255) NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Contoh data awal (opsional, bisa dihapus)
INSERT INTO `messages` (`user_id`, `title`, `message`, `created_at`) VALUES
('demo-user-1', 'Selamat Datang!',  'Ini adalah Padlet Live Wall. Kirim pesan pertamamu!', NOW()),
('demo-user-1', 'Tips Penggunaan',  'Klik tombol + untuk menambah pesan baru ke papan ini.', NOW()),
('demo-user-1', 'Realtime Update',  'Pesan akan muncul otomatis tanpa perlu refresh halaman.', NOW()),
('demo-user-1', 'Dark Mode',        'Coba klik tombol 🌙 di pojok kanan atas untuk dark mode!', NOW());
