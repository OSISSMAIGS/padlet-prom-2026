<?php
/**
 * db.php — Koneksi Database MySQL
 * ================================
 * File ini diinclude oleh semua file PHP lain yang butuh akses database.
 * Pastikan XAMPP MySQL sudah berjalan sebelum menggunakan aplikasi ini.
 *
 * Cara menjalankan:
 *   1. Letakkan folder "padlet_live_wall" di: C:\xampp\htdocs\
 *   2. Jalankan Apache & MySQL dari XAMPP Control Panel
 *   3. Import database.sql via phpMyAdmin
 *   4. Buka browser: http://localhost/padlet_live_wall/
 */

// ── Konfigurasi Database ──────────────────────────────────────
define('DB_HOST',     'localhost');
define('DB_USER',     'root');
define('DB_PASS',     '');           // kosong untuk XAMPP default
define('DB_NAME',     'padlet_prom_2026');
define('DB_CHARSET',  'utf8mb4');

// ── Buat Koneksi MySQLi ───────────────────────────────────────
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek apakah koneksi berhasil
if ($conn->connect_error) {
    // Kirim response JSON error agar AJAX bisa menanganinya
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error'   => 'Koneksi database gagal: ' . $conn->connect_error
    ]);
    exit;
}

// Set charset agar karakter Unicode/Emoji tersimpan dengan benar
$conn->set_charset(DB_CHARSET);
?>
