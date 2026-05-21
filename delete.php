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

session_start();
require_once 'db.php';

// ── Password Admin (hardcoded) ────────────────────────────────
// Ganti sesuai kebutuhan
define('ADMIN_PASSWORD', 'admin123');

// ── Mode: Admin Login untuk Sesi Sekarang ──────────────────────
if (!empty($_POST['admin_login']) && $_POST['admin_login'] == '1') {
    $pass = $_POST['admin_pass'] ?? '';

    if ($pass !== ADMIN_PASSWORD) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Password admin salah.']);
        exit;
    }

    $_SESSION['is_admin'] = true;
    echo json_encode(['success' => true, 'message' => 'Admin login berhasil.']);
    $conn->close();
    exit;
}

// ── Mode: Hapus Semua (Admin) ─────────────────────────────────
if (!empty($_POST['delete_all']) && $_POST['delete_all'] == '1') {
    if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Akses admin dibutuhkan.']);
        exit;
    }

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
$user_id = trim($_POST['user_id'] ?? '');

if ($id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'ID pesan tidak valid.']);
    exit;
}

// Ambil nama file gambar (jika ada) untuk dihapus
$imagePath = null;
$sel = $conn->prepare('SELECT image FROM messages WHERE id = ?');
$sel->bind_param('i', $id);
$sel->execute();
$res = $sel->get_result();
if ($row = $res->fetch_assoc()) {
    $imagePath = $row['image'] ?? null;
}
$sel->close();

if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
    $stmt->bind_param('i', $id);
} else {
    if ($user_id === '') {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Akses ditolak.']);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ? AND user_id = ?");
    $stmt->bind_param('is', $id, $user_id);
}

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        // Hapus file gambar terkait jika ada
        if (!empty($imagePath)) {
            $full = __DIR__ . '/' . $imagePath;
            if (is_file($full)) @unlink($full);
        }

        echo json_encode(['success' => true, 'message' => 'Pesan berhasil dihapus.']);
    } else {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Pesan tidak ditemukan atau tidak bisa dihapus.']);
    }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Gagal menghapus pesan.']);
}

$stmt->close();
$conn->close();
?>
