<?php
/**
 * delete.php — Hapus Pesan dari Database
 * ========================================
 * Mendukung dua mode:
 *   1. Hapus satu pesan berdasarkan ID
 *   2. Hapus SEMUA pesan (mode admin)
 *
 * Method: POST
 * Body params:
 *   id         (int)    — ID pesan yang dihapus (mode single)
 *   delete_all (bool)   — "1" untuk hapus semua (mode admin)
 *   admin_pass (string) — password admin (wajib jika delete_all=1)
 */

header('Content-Type: application/json; charset=utf-8');

// Hanya izinkan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method tidak diizinkan.']);
    exit;
}

require_once 'db.php';

// ── Password Admin (hardcoded) ────────────────────────────────
// Ganti sesuai kebutuhan
define('ADMIN_PASSWORD', 'admin123');

// ── Mode: Hapus Semua (Admin) ─────────────────────────────────
if (!empty($_POST['delete_all']) && $_POST['delete_all'] == '1') {

    $pass = $_POST['admin_pass'] ?? '';

    if ($pass !== ADMIN_PASSWORD) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Password admin salah.']);
        exit;
    }

    // Truncate lebih cepat dari DELETE untuk hapus semua
    if ($conn->query("TRUNCATE TABLE messages")) {
        echo json_encode(['success' => true, 'message' => 'Semua pesan berhasil dihapus.']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Gagal menghapus semua pesan.']);
    }

    $conn->close();
    exit;
}

// ── Mode: Hapus Satu Pesan ────────────────────────────────────
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'ID pesan tidak valid.']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Pesan berhasil dihapus.']);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Pesan tidak ditemukan.']);
    }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Gagal menghapus pesan.']);
}

$stmt->close();
$conn->close();
?>
