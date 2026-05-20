<?php
/**
 * send.php — Simpan Pesan Baru ke Database
 * ==========================================
 * Menerima POST request dari form di index.php.
 * Memvalidasi input lalu menyimpan ke tabel messages.
 * Mengembalikan JSON response.
 *
 * Method: POST
 * Body params:
 *   title   (string, wajib) — judul pesan
 *   message (string, wajib) — isi pesan
 */

header('Content-Type: application/json; charset=utf-8');

// Hanya izinkan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method tidak diizinkan.']);
    exit;
}

require_once 'db.php';

// ── Ambil & Sanitasi Input ────────────────────────────────────
$title   = trim($_POST['title']   ?? '');
$message = trim($_POST['message'] ?? '');

// ── Validasi ──────────────────────────────────────────────────
$errors = [];

if ($title === '') {
    $errors[] = 'Judul pesan tidak boleh kosong.';
} elseif (mb_strlen($title) > 255) {
    $errors[] = 'Judul terlalu panjang (maks. 255 karakter).';
}

if ($message === '') {
    $errors[] = 'Isi pesan tidak boleh kosong.';
} elseif (mb_strlen($message) > 5000) {
    $errors[] = 'Pesan terlalu panjang (maks. 5000 karakter).';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// ── Simpan ke Database ────────────────────────────────────────
$sql  = "INSERT INTO messages (title, message, created_at) VALUES (?, ?, NOW())";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $title, $message);

if ($stmt->execute()) {
    $new_id = $conn->insert_id;

    // Ambil data yang baru disimpan untuk dikirim balik ke client
    $sel  = $conn->prepare("SELECT id, title, message, created_at FROM messages WHERE id = ?");
    $sel->bind_param('i', $new_id);
    $sel->execute();
    $row  = $sel->get_result()->fetch_assoc();
    $sel->close();

    $dt = new DateTime($row['created_at']);
    $row['formatted_time'] = $dt->format('d M Y, H:i');
    $row['time_ago']       = 'Baru saja';

    echo json_encode([
        'success' => true,
        'message' => 'Pesan berhasil dikirim!',
        'data'    => $row,
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Gagal menyimpan pesan: ' . $conn->error,
    ]);
}

$stmt->close();
$conn->close();
?>
