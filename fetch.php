<?php
/**
 * fetch.php — Ambil Semua Pesan dari Database
 * ============================================
 * Dipanggil oleh JavaScript setiap 1 detik via AJAX polling.
 * Mengembalikan data JSON array berisi semua pesan, urutan terbaru duluan.
 *
 * Query param (opsional):
 *   ?last_id=N  → hanya ambil pesan dengan id > N (untuk efisiensi)
 */

// Izinkan request dari origin yang sama (same-origin AJAX)
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Hubungkan ke database
require_once 'db.php';

// Ambil parameter last_id jika ada (untuk incremental fetch)
$last_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

// ── Query: ambil semua pesan terbaru ─────────────────────────
// Jika last_id dikirim, hanya ambil yang lebih baru dari itu
if ($last_id > 0) {
    $sql  = "SELECT id, title, message, created_at
             FROM messages
             WHERE id > ?
             ORDER BY id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $last_id);
} else {
    $sql  = "SELECT id, title, message, created_at
             FROM messages
             ORDER BY id DESC";
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$result = $stmt->get_result();

// ── Kumpulkan hasil ke array ──────────────────────────────────
$messages = [];
while ($row = $result->fetch_assoc()) {
    // Format tanggal agar mudah dibaca di frontend
    $dt = new DateTime($row['created_at']);
    $row['formatted_time'] = $dt->format('d M Y, H:i');
    $row['time_ago']       = time_ago($row['created_at']);
    $messages[]            = $row;
}

$stmt->close();
$conn->close();

// Kirim response JSON
echo json_encode([
    'success'  => true,
    'count'    => count($messages),
    'messages' => $messages,
]);

// ── Helper: hitung "X menit lalu" ────────────────────────────
function time_ago(string $datetime): string {
    $now  = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0)  return $diff->y . ' tahun lalu';
    if ($diff->m > 0)  return $diff->m . ' bulan lalu';
    if ($diff->d > 0)  return $diff->d . ' hari lalu';
    if ($diff->h > 0)  return $diff->h . ' jam lalu';
    if ($diff->i > 0)  return $diff->i . ' menit lalu';
    return 'Baru saja';
}
?>
