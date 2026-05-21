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
    $sql  = "SELECT id, user_id, title, message, image, created_at,
             TIMESTAMPDIFF(SECOND, created_at, NOW()) AS seconds_ago
             FROM messages
             WHERE id > ?
             ORDER BY id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $last_id);
} else {
    $sql  = "SELECT id, user_id, title, message, image, created_at,
             TIMESTAMPDIFF(SECOND, created_at, NOW()) AS seconds_ago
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
    $row['time_ago']       = time_ago_seconds((int)$row['seconds_ago']);
    unset($row['seconds_ago']);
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

// ── Helper: hitung "X menit lalu" dari selisih detik ──────────
function time_ago_seconds(int $seconds): string {
    if ($seconds < 0) {return 'Baru saja';}
    if ($seconds < 60) {return 'Baru saja';}
    if ($seconds < 3600) {return floor($seconds / 60) . ' menit lalu';}
    if ($seconds < 86400) {return floor($seconds / 3600) . ' jam lalu';}
    if ($seconds < 2592000) {return floor($seconds / 86400) . ' hari lalu';}
    if ($seconds < 31104000) {return floor($seconds / 2592000) . ' bulan lalu';}
    return floor($seconds / 31104000) . ' tahun lalu';
}
?>
