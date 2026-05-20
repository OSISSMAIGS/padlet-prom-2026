<?php
/**
 * index.php — Padlet Live Wall (Halaman Utama)
 * =============================================
 * Entry point aplikasi. Menampilkan UI papan pesan realtime.
 *
 * CARA MENJALANKAN DI XAMPP:
 * ─────────────────────────
 * 1. Pastikan XAMPP terinstall (https://www.apachefriends.org)
 * 2. Jalankan Apache & MySQL dari XAMPP Control Panel
 * 3. Salin folder "padlet_live_wall" ke: C:\xampp\htdocs\
 * 4. Buka phpMyAdmin: http://localhost/phpmyadmin
 * 5. Klik "New" → buat database "padlet_prom_2026"
 * 6. Klik tab "SQL" → paste isi file database.sql → klik "Go"
 * 7. Buka browser: http://localhost/padlet_live_wall/
 *
 * STRUKTUR FOLDER:
 * ────────────────
 * padlet_live_wall/
 * ├── index.php       ← Halaman utama (file ini)
 * ├── style.css       ← Semua styling CSS
 * ├── script.js       ← Logika JavaScript + AJAX
 * ├── db.php          ← Koneksi database MySQL
 * ├── fetch.php       ← API: ambil pesan (GET)
 * ├── send.php        ← API: kirim pesan baru (POST)
 * ├── delete.php      ← API: hapus pesan (POST)
 * └── database.sql    ← SQL setup database & tabel
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Padlet Live Wall — Papan pesan realtime kolaboratif">
  <title>Padlet Live Wall</title>

  <!-- Preconnect Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- App Stylesheet -->
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <!-- ══════════════════════════════════════════════
       NAVBAR — macOS style
  ══════════════════════════════════════════════ -->
  <nav class="navbar" role="navigation" aria-label="Navigasi utama">

    <!-- Traffic light dots (dekoratif macOS style) -->
    <div class="navbar-dots" aria-hidden="true">
      <span class="dot dot-red"></span>
      <span class="dot dot-yellow"></span>
      <span class="dot dot-green"></span>
    </div>

    <!-- Judul tengah -->
    <div class="navbar-title">
      <span class="folder-icon" aria-hidden="true">📌</span>
      <span>Padlet Live Wall</span>
    </div>

    <!-- Aksi kanan: Dark mode toggle -->
    <div class="navbar-actions">
      <button
        id="darkToggle"
        class="btn-icon"
        title="Dark Mode"
        aria-label="Toggle dark mode"
      >🌙</button>
    </div>
  </nav>

  <!-- ══════════════════════════════════════════════
       KONTEN UTAMA
  ══════════════════════════════════════════════ -->
  <main class="main-content" role="main">

    <!-- Board Header: judul + tombol aksi -->
    <div class="board-header">
      <div>
        <h1 class="board-title">Live Wall 📌</h1>
        <div class="board-meta">
          <span class="live-badge">
            <span class="live-dot"></span>
            LIVE
          </span>
          &nbsp;·&nbsp;
          <span id="messageCount">0 pesan</span>
        </div>
      </div>

      <!-- Tombol Aksi -->
      <div class="board-actions">
        <!-- Admin: hapus semua -->
        <button
          class="btn btn-admin"
          onclick="openModal('adminModal')"
          title="Mode Admin"
          aria-label="Buka mode admin"
        >
          🔑 Admin
        </button>

        <!-- Kirim pesan baru -->
        <button
          class="btn btn-primary"
          onclick="openModal('sendModal')"
          aria-label="Kirim pesan baru"
        >
          + Pesan Baru
        </button>
      </div>
    </div>

    <!-- ── Board Kartu Pesan ──────────────────── -->
    <!--
      Cards board: tempat semua pesan ditampilkan.
      Diisi dinamis oleh JavaScript via AJAX polling.
      Skeleton loading tampil terlebih dulu saat pertama load.
    -->
    <div
      id="cardsBoard"
      class="cards-board"
      role="list"
      aria-label="Papan pesan"
      aria-live="polite"
    >
      <!-- Skeleton loading cards dirender oleh script.js -->
    </div>

  </main>

  <!-- ══════════════════════════════════════════════
       MODAL: KIRIM PESAN BARU
  ══════════════════════════════════════════════ -->
  <div
    id="sendModal"
    class="modal-overlay"
    role="dialog"
    aria-modal="true"
    aria-labelledby="sendModalTitle"
  >
    <div class="modal">
      <div class="modal-header">
        <h2 class="modal-title" id="sendModalTitle">✏️ Pesan Baru</h2>
        <button
          class="modal-close"
          onclick="closeModal('sendModal')"
          aria-label="Tutup dialog"
        >✕</button>
      </div>

      <form id="sendForm" novalidate>

        <!-- Input Judul -->
        <div class="form-group">
          <label class="form-label" for="inputTitle">Judul</label>
          <input
            id="inputTitle"
            class="form-input"
            type="text"
            name="title"
            placeholder="Tulis judul pesan..."
            maxlength="255"
            autocomplete="off"
            required
          >
        </div>

        <!-- Input Isi Pesan -->
        <div class="form-group">
          <label class="form-label" for="inputMessage">Pesan</label>
          <textarea
            id="inputMessage"
            class="form-textarea"
            name="message"
            placeholder="Tulis pesan kamu di sini..."
            maxlength="5000"
            required
          ></textarea>
        </div>

        <!-- Tombol Submit -->
        <div class="form-footer">
          <button
            type="button"
            class="btn btn-secondary"
            onclick="closeModal('sendModal')"
          >Batal</button>
          <button
            id="submitBtn"
            type="submit"
            class="btn btn-primary"
          >Kirim Pesan</button>
        </div>

      </form>
    </div>
  </div>

  <!-- ══════════════════════════════════════════════
       MODAL: ADMIN — HAPUS SEMUA PESAN
  ══════════════════════════════════════════════ -->
  <div
    id="adminModal"
    class="modal-overlay admin-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="adminModalTitle"
  >
    <div class="modal">
      <div class="modal-header">
        <h2 class="modal-title" id="adminModalTitle">🔑 Mode Admin</h2>
        <button
          class="modal-close"
          onclick="closeModal('adminModal')"
          aria-label="Tutup dialog admin"
        >✕</button>
      </div>

      <p style="font-size:14px; color:var(--text-secondary); margin-bottom:18px; line-height:1.5;">
        Masukkan password admin untuk menghapus <strong>semua pesan</strong> dari papan ini.
        Tindakan ini tidak dapat dibatalkan.
      </p>

      <form id="adminForm" novalidate>

        <div class="form-group">
          <label class="form-label" for="inputAdminPass">Password Admin</label>
          <input
            id="inputAdminPass"
            class="form-input"
            type="password"
            name="admin_pass"
            placeholder="Masukkan password..."
            autocomplete="current-password"
            required
          >
        </div>

        <div class="form-footer">
          <button
            type="button"
            class="btn btn-secondary"
            onclick="closeModal('adminModal')"
          >Batal</button>
          <button
            type="submit"
            class="btn btn-danger"
          >🗑 Hapus Semua</button>
        </div>

      </form>
    </div>
  </div>

  <!-- ══════════════════════════════════════════════
       TOAST NOTIFICATION CONTAINER
  ══════════════════════════════════════════════ -->
  <div
    id="toastContainer"
    class="toast-container"
    aria-live="assertive"
    aria-atomic="true"
  ></div>

  <!-- App JavaScript -->
  <script src="script.js"></script>

</body>
</html>
