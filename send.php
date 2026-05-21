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

// Optional content blocklist
require_once 'blocklist.php';

// ── Ambil & Sanitasi Input ────────────────────────────────────
$user_id = trim($_POST['user_id']   ?? '');
$title   = trim($_POST['title']     ?? '');
$message = trim($_POST['message']   ?? '');

// Debug logging
error_log('[Padlet] send.php received: user_id=' . strlen($user_id) . ' chars, title=' . strlen($title) . ' chars');

// ── Validasi ──────────────────────────────────────────────────
$errors = [];

if (empty($user_id)) {
    $errors[] = 'User ID tidak valid atau kosong.';
} elseif (mb_strlen($user_id) > 50) {
    $errors[] = 'User ID terlalu panjang (maks. 50 karakter).';
}

if ($title === '') {
    $errors[] = 'Judul pesan tidak boleh kosong.';
} elseif (mb_strlen($title) > 255) {
    $errors[] = 'Judul terlalu panjang (maks. 255 karakter).';
}

$hasImageUpload = !empty($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($message === '' && !$hasImageUpload) {
    $errors[] = 'Isi pesan tidak boleh kosong kecuali jika ada gambar.';
} elseif ($message !== '' && mb_strlen($message) > 5000) {
    $errors[] = 'Pesan terlalu panjang (maks. 5000 karakter).';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// ── Content filter: block messages containing banned words ───
$combined = $title . "\n" . $message;
$blocked = find_blocked_words($combined, $BLOCKLIST);
if (!empty($blocked)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'errors'  => ['Pesan mengandung kata terlarang: ' . implode(', ', $blocked)],
        'blocked' => $blocked,
    ]);
    exit;
}

// ── Simpan ke Database ────────────────────────────────────────
// Handle optional single image upload
$image_path = null;
if (isset($_FILES['image']) && is_array($_FILES['image'])) {
    $file = $_FILES['image'];
    $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($uploadError === UPLOAD_ERR_OK) {
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];

        if ($file['size'] > 5 * 1024 * 1024) {
            http_response_code(422);
            echo json_encode(['success' => false, 'errors' => ['Ukuran file terlalu besar (maks 5MB).']]);
            exit;
        }

        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false || !isset($imageInfo['mime'])) {
            http_response_code(422);
            echo json_encode(['success' => false, 'errors' => ['File bukan gambar yang valid.']]);
            exit;
        }

        $mime = $imageInfo['mime'];
        if (!array_key_exists($mime, $allowed)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'errors' => ['Tipe file tidak didukung. Hanya JPG, PNG, GIF, dan WEBP.']]);
            exit;
        }

        $ext = $allowed[$mime];
        $uploads_dir = __DIR__ . '/uploads';
        if (!is_dir($uploads_dir) && !mkdir($uploads_dir, 0755, true) && !is_dir($uploads_dir)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Gagal membuat folder penyimpanan gambar.']);
            exit;
        }

        $basename = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
        $dest = $uploads_dir . '/' . $basename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Gagal menyimpan file.']);
            exit;
        }

        $image_path = 'uploads/' . $basename;
    } elseif ($uploadError !== UPLOAD_ERR_NO_FILE) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'File terlalu besar untuk konfigurasi server.',
            UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimum 5MB.',
            UPLOAD_ERR_PARTIAL => 'File gagal terunggah sepenuhnya.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara tidak ditemukan di server.',
            UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file ke disk.',
            UPLOAD_ERR_EXTENSION => 'Pengunggahan file dihentikan oleh ekstensi server.',
        ];
        $errorMessage = $uploadErrors[$uploadError] ?? 'Gagal mengunggah file gambar.';
        http_response_code(422);
        echo json_encode(['success' => false, 'errors' => [$errorMessage]]);
        exit;
    }
}

// Insert with or without image column depending on presence
if ($image_path !== null) {
    $sql = "INSERT INTO messages (user_id, title, message, image, created_at) VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssss', $user_id, $title, $message, $image_path);
} else {
    $sql = "INSERT INTO messages (user_id, title, message, created_at) VALUES (?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sss', $user_id, $title, $message);
}

if ($stmt->execute()) {
    $new_id = $conn->insert_id;

    // Ambil data yang baru disimpan untuk dikirim balik ke client
    $sel = $conn->prepare("SELECT id, user_id, title, message, created_at, image FROM messages WHERE id = ?");
    $sel->bind_param('i', $new_id);
    $sel->execute();
    $row = $sel->get_result()->fetch_assoc();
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
