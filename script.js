/**
 * script.js — Padlet Live Wall
 * ==============================
 * Mengelola semua interaksi UI:
 *   - Polling realtime setiap 1 detik
 *   - Render card baru
 *   - Form kirim pesan (AJAX)
 *   - Hapus pesan (AJAX)
 *   - Dark mode toggle
 *   - Admin mode (hapus semua)
 *   - Toast notifications
 *   - Skeleton loading
 */

'use strict';

// ── Konstanta ─────────────────────────────────────────────────
const POLL_INTERVAL = 1000;   // milidetik (1 detik)
const SKELETON_COUNT = 4;     // jumlah skeleton card saat loading awal

// ── State Aplikasi ────────────────────────────────────────────
const state = {
  messages:    new Map(),   // Map<id, messageObj> — semua pesan terloading
  isLoading:   true,        // apakah sedang loading pertama kali
  isSending:   false,       // apakah sedang mengirim pesan
  pollTimer:   null,        // referensi setInterval polling
  darkMode:    false,       // status dark mode
  isAdmin:     false,       // status admin untuk sesi ini
  userId:      null,        // unique ID untuk user ini
};

// ── Elemen DOM ────────────────────────────────────────────────
const DOM = {
  cardsBoard:     document.getElementById('cardsBoard'),
  messageCount:   document.getElementById('messageCount'),
  toastContainer: document.getElementById('toastContainer'),
  darkToggle:     document.getElementById('darkToggle'),
  sendModal:      document.getElementById('sendModal'),
  adminModal:     document.getElementById('adminModal'),
  sendForm:       document.getElementById('sendForm'),
  adminForm:      document.getElementById('adminForm'),
  inputTitle:     document.getElementById('inputTitle'),
  inputMessage:   document.getElementById('inputMessage'),
  inputAdminPass: document.getElementById('inputAdminPass'),
  submitBtn:      document.getElementById('submitBtn'),
};

// ─────────────────────────────────────────────────────────────
// 1. INISIALISASI
// ─────────────────────────────────────────────────────────────

/**
 * Generate unique user ID atau ambil dari localStorage jika sudah ada.
 * Format: user_XXXXXXXX-XXXX-4XXX-YXXX-XXXXXXXXXXXX (UUID v4-like)
 */
function getUserId() {
  const key = 'padlet_user_id';
  let userId = '';
  
  try {
    // Coba ambil dari localStorage
    userId = localStorage.getItem(key);
    
    if (!userId) {
      // Generate UUID v4-like
      userId = 'user_' + 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
      });
      
      // Simpan ke localStorage
      try {
        localStorage.setItem(key, userId);
      } catch (e) {
        console.warn('[Padlet] localStorage penuh atau disabled:', e.message);
      }
      
      console.log('[Padlet] User ID baru dibuat:', userId);
    } else {
      console.log('[Padlet] User ID dari localStorage:', userId);
    }
  } catch (e) {
    // Fallback jika localStorage tidak tersedia
    console.warn('[Padlet] localStorage tidak tersedia, gunakan fallback:', e.message);
    userId = 'user_' + 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
      const r = Math.random() * 16 | 0;
      const v = c === 'x' ? r : (r & 0x3 | 0x8);
      return v.toString(16);
    });
  }
  
  if (!userId || userId.trim() === '') {
    console.error('[Padlet] FATAL: Tidak bisa membuat User ID!');
    userId = 'user_fallback_' + Date.now();
  }
  
  return userId.trim();
}

function init() {
  // Cek status admin dalam sesi browser
  state.isAdmin = sessionStorage.getItem('padlet_admin') === '1';

  // Generate/ambil user ID
  state.userId = getUserId();
  
  // Safety check
  if (!state.userId || state.userId.trim() === '') {
    console.error('[Padlet] FATAL: state.userId tidak terset!');
    state.userId = 'user_fallback_' + Date.now();
    showToast('⚠️ User ID tidak berhasil dibuat. Menggunakan fallback.', 'error');
  }
  
  console.log('[Padlet] Init: state.userId =', state.userId, 'isAdmin =', state.isAdmin);

  // Muat preferensi dark mode dari localStorage
  const savedDark = localStorage.getItem('padlet_dark');
  if (savedDark === '1') enableDarkMode();

  // Tampilkan skeleton loading
  renderSkeletons();

  // Fetch pertama kali segera
  fetchMessages();

  // Mulai polling otomatis
  state.pollTimer = setInterval(fetchMessages, POLL_INTERVAL);

  // Bind semua event listener
  bindEvents();
}

// ─────────────────────────────────────────────────────────────
// 2. POLLING & FETCH MESSAGES
// ─────────────────────────────────────────────────────────────

/**
 * Ambil semua pesan dari server via AJAX.
 * Setelah fetch pertama berhasil, polling hanya ambil ID > max yang sudah ada.
 */
async function fetchMessages() {
  try {
    const res  = await fetch('fetch.php', { cache: 'no-store' });
    const data = await res.json();

    if (!data.success) throw new Error(data.error || 'Fetch gagal');

    // Jika ini pertama kali loading, clear skeleton
    if (state.isLoading) {
      state.isLoading = false;
      DOM.cardsBoard.innerHTML = '';
    }

    // Hapus pesan yang sudah dihapus di server dari state dan DOM
    const receivedIds = new Set(data.messages.map(msg => msg.id));
    for (const existingId of [...state.messages.keys()]) {
      if (!receivedIds.has(existingId)) {
        state.messages.delete(existingId);
        const card = DOM.cardsBoard.querySelector(`.message-card[data-id="${existingId}"]`);
        if (card) animateCardRemoval(card);
      }
    }

    // Proses pesan baru (data sudah diurutkan terbaru duluan)
    if (data.messages.length > 0) {
      // Balik urutan agar yang terbaru muncul paling kiri di board
      const newMessages = [...data.messages].reverse();
      newMessages.forEach(msg => {
        if (!state.messages.has(msg.id)) {
          state.messages.set(msg.id, msg);
          prependCard(msg);
        }
      });
    }

    // Tampilkan empty state jika tidak ada pesan sama sekali
    if (state.messages.size === 0) {
      renderEmpty();
    } else {
      removeEmpty();
    }

    // Update counter
    updateCount();

  } catch (err) {
    console.warn('[Padlet] Fetch error:', err.message);
    // Jika masih loading dan error, tampilkan error state
    if (state.isLoading) {
      state.isLoading = false;
      DOM.cardsBoard.innerHTML = '';
      renderEmpty('Koneksi database gagal. Pastikan XAMPP & MySQL aktif.');
    }
  }
}

// ─────────────────────────────────────────────────────────────
// 3. RENDER CARDS
// ─────────────────────────────────────────────────────────────

/**
 * Tambah card baru ke bagian paling depan (kiri) papan.
 */
function prependCard(msg) {
  removeEmpty();

  const card = createCardElement(msg);

  // Sisipkan sebagai anak pertama (terbaru di depan)
  DOM.cardsBoard.insertBefore(card, DOM.cardsBoard.firstChild);
}

/**
 * Buat elemen card dari data pesan.
 */
function createCardElement(msg) {
  const card = document.createElement('div');
  card.className = 'message-card';
  card.dataset.id = msg.id;

  // Jika pesan milik user saat ini, tambah class 'self-card'
  if (msg.user_id === state.userId) {
    card.classList.add('self-card');
  }

  // Escape HTML untuk keamanan XSS
  const safeTitle   = escapeHtml(msg.title);
  const safeMessage = escapeHtml(msg.message);
  const timeAgo     = msg.time_ago || 'Baru saja';
  const fullTime    = msg.formatted_time || '';

  const ownButton = (msg.user_id === state.userId || state.isAdmin)
    ? `<button class="card-delete" onclick="deleteMessage(${msg.id}, this)" title="Hapus pesan">✕</button>`
    : '';

  card.innerHTML = `
    <div class="card-title">${safeTitle}</div>
    <div class="card-message">${safeMessage}</div>
    <div class="card-footer">
      <span class="card-time" title="${fullTime}">${timeAgo}</span>
      ${ownButton}
    </div>
  `;

  return card;
}

/**
 * Tampilkan skeleton loading cards.
 */
function renderSkeletons() {
  DOM.cardsBoard.innerHTML = '';
  for (let i = 0; i < SKELETON_COUNT; i++) {
    const sk = document.createElement('div');
    sk.className = 'skeleton-card';
    sk.innerHTML = `
      <div class="skeleton-line skeleton-title"></div>
      <div class="skeleton-line skeleton-msg-1"></div>
      <div class="skeleton-line skeleton-msg-2"></div>
      <div class="skeleton-line skeleton-time"></div>
    `;
    DOM.cardsBoard.appendChild(sk);
  }
}

function refreshCards() {
  DOM.cardsBoard.innerHTML = '';

  if (state.messages.size === 0) {
    renderEmpty();
    return;
  }

  state.messages.forEach(msg => {
    prependCard(msg);
  });
}

function animateCardRemoval(card) {
  return new Promise(resolve => {
    if (!card || card.classList.contains('removing')) {
      if (card) card.remove();
      return resolve();
    }

    card.classList.add('removing');
    card.addEventListener('animationend', function handleEnd() {
      card.removeEventListener('animationend', handleEnd);
      card.remove();
      resolve();
    });
  });
}

/**
 * Tampilkan empty state.
 */
function renderEmpty(msg = null) {
  if (document.getElementById('emptyState')) return; // sudah ada

  const el = document.createElement('div');
  el.id = 'emptyState';
  el.className = 'empty-state';
  el.innerHTML = msg
    ? `<div class="empty-icon">⚠️</div>
       <div class="empty-title">Terjadi Kesalahan</div>
       <div class="empty-subtitle">${escapeHtml(msg)}</div>`
    : `<div class="empty-icon">📌</div>
       <div class="empty-title">Papan masih kosong</div>
       <div class="empty-subtitle">Jadilah yang pertama mengirim pesan ke papan ini!</div>`;

  DOM.cardsBoard.appendChild(el);
}

function removeEmpty() {
  const el = document.getElementById('emptyState');
  if (el) el.remove();
}

function updateCount() {
  const count = state.messages.size;
  if (DOM.messageCount) {
    DOM.messageCount.textContent = count + ' pesan';
  }
}

// ─────────────────────────────────────────────────────────────
// 4. KIRIM PESAN
// ─────────────────────────────────────────────────────────────

async function handleSendForm(e) {
  e.preventDefault();
  if (state.isSending) return;

  // Validasi user_id
  if (!state.userId || state.userId.trim() === '') {
    showToast('❌ User ID tidak valid. Coba refresh halaman.', 'error');
    console.error('[Padlet] handleSendForm: state.userId invalid!');
    return;
  }

  const title   = DOM.inputTitle.value.trim();
  const message = DOM.inputMessage.value.trim();

  // Validasi client-side
  if (!title) { showToast('Judul pesan tidak boleh kosong!', 'error'); return; }
  if (!message) { showToast('Isi pesan tidak boleh kosong!', 'error'); return; }

  state.isSending = true;
  DOM.submitBtn.disabled = true;
  DOM.submitBtn.textContent = 'Mengirim...';

  try {
    const formData = new FormData();
    formData.append('user_id', state.userId);
    formData.append('title', title);
    formData.append('message', message);

    // Debug logging
    console.log('[Padlet] Mengirim pesan dengan user_id:', state.userId);

    const res  = await fetch('send.php', { method: 'POST', body: formData });
    const data = await res.json();

    if (!data.success) {
      const errMsg = data.errors ? data.errors.join(', ') : (data.error || 'Gagal mengirim pesan.');
      showToast(errMsg, 'error');
    } else {
      // Tambah ke state & render card baru
      const newMsg = data.data;
      state.messages.set(newMsg.id, newMsg);
      prependCard(newMsg);
      updateCount();

      // Reset form & tutup modal
      DOM.sendForm.reset();
      closeModal('sendModal');
      showToast('✓ Pesan berhasil dikirim!', 'success');
    }

  } catch (err) {
    showToast('Terjadi kesalahan koneksi. Coba lagi.', 'error');
    console.error('[Padlet] Send error:', err);
  } finally {
    state.isSending = false;
    DOM.submitBtn.disabled = false;
    DOM.submitBtn.textContent = 'Kirim Pesan';
  }
}

// ─────────────────────────────────────────────────────────────
// 5. HAPUS PESAN
// ─────────────────────────────────────────────────────────────

/**
 * Hapus satu pesan berdasarkan ID.
 * Dipanggil dari tombol ✕ di setiap card.
 */
async function deleteMessage(id, btn) {
  if (!confirm('Hapus pesan ini?')) return;

  const card = document.querySelector(`.message-card[data-id="${id}"]`);
  if (card) {
    await animateCardRemoval(card);
  }

  // Hapus dari state lokal dulu (optimistic UI)
  state.messages.delete(id);
  updateCount();
  if (state.messages.size === 0) renderEmpty();

  try {
    const formData = new FormData();
    formData.append('id', id);
    formData.append('user_id', state.userId);

    const res  = await fetch('delete.php', { method: 'POST', body: formData });
    const data = await res.json();

    if (data.success) {
      showToast('Pesan dihapus.', 'info');
    } else {
      showToast(data.error || 'Gagal menghapus pesan.', 'error');
    }

  } catch (err) {
    showToast('Gagal menghapus pesan.', 'error');
    console.error('[Padlet] Delete error:', err);
  }
}

/**
 * Hapus SEMUA pesan (admin mode).
 */
async function handleAdminForm(e) {
  e.preventDefault();

  const pass = DOM.inputAdminPass.value.trim();
  if (!pass) { showToast('Masukkan password admin!', 'warning'); return; }

  const formData = new FormData();
  formData.append('admin_login', '1');
  formData.append('admin_pass', pass);

  try {
    const res  = await fetch('delete.php', { method: 'POST', body: formData });
    const data = await res.json();

    if (data.success) {
      state.isAdmin = true;
      sessionStorage.setItem('padlet_admin', '1');
      DOM.adminForm.reset();
      closeModal('adminModal');
      refreshCards();
      showToast('✓ Admin login berhasil. Anda sekarang dapat menghapus pesan apa pun.', 'success');
    } else {
      showToast(data.error || 'Password admin salah.', 'error');
    }

  } catch (err) {
    showToast('Terjadi kesalahan koneksi.', 'error');
    console.error('[Padlet] Admin login error:', err);
  }
}

// ─────────────────────────────────────────────────────────────
// 6. MODAL
// ─────────────────────────────────────────────────────────────

function openModal(id) {
  const overlay = document.getElementById(id);
  if (!overlay) return;
  overlay.classList.add('visible');
  // Fokus ke input pertama dalam modal
  const firstInput = overlay.querySelector('input, textarea');
  if (firstInput) setTimeout(() => firstInput.focus(), 100);
}

function closeModal(id) {
  const overlay = document.getElementById(id);
  if (overlay) overlay.classList.remove('visible');
}

// Tutup modal saat klik luar area modal
function handleOverlayClick(e) {
  if (e.target.classList.contains('modal-overlay')) {
    closeModal(e.target.id);
  }
}

// ─────────────────────────────────────────────────────────────
// 7. DARK MODE
// ─────────────────────────────────────────────────────────────

function toggleDarkMode() {
  state.darkMode ? disableDarkMode() : enableDarkMode();
}

function enableDarkMode() {
  document.documentElement.setAttribute('data-theme', 'dark');
  DOM.darkToggle.textContent = '☀️';
  DOM.darkToggle.title = 'Light Mode';
  state.darkMode = true;
  localStorage.setItem('padlet_dark', '1');
}

function disableDarkMode() {
  document.documentElement.removeAttribute('data-theme');
  DOM.darkToggle.textContent = '🌙';
  DOM.darkToggle.title = 'Dark Mode';
  state.darkMode = false;
  localStorage.setItem('padlet_dark', '0');
}

// ─────────────────────────────────────────────────────────────
// 8. TOAST NOTIFICATIONS
// ─────────────────────────────────────────────────────────────

/**
 * Tampilkan toast notification.
 * @param {string} message  - Teks notifikasi
 * @param {'success'|'error'|'info'|'warning'} type
 */
function showToast(message, type = 'info') {
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;

  DOM.toastContainer.appendChild(toast);

  // Hapus dari DOM setelah animasi keluar selesai
  setTimeout(() => toast.remove(), 3100);
}

// ─────────────────────────────────────────────────────────────
// 9. UTILS
// ─────────────────────────────────────────────────────────────

/** Escape karakter HTML untuk mencegah XSS */
function escapeHtml(str) {
  const div = document.createElement('div');
  div.appendChild(document.createTextNode(str));
  return div.innerHTML;
}

/** Promise-based sleep / delay */
function sleep(ms) {
  return new Promise(resolve => setTimeout(resolve, ms));
}

// ─────────────────────────────────────────────────────────────
// 10. EVENT BINDING
// ─────────────────────────────────────────────────────────────

function bindEvents() {
  // Form kirim pesan
  if (DOM.sendForm) DOM.sendForm.addEventListener('submit', handleSendForm);

  // Form admin
  if (DOM.adminForm) DOM.adminForm.addEventListener('submit', handleAdminForm);

  // Dark mode toggle
  if (DOM.darkToggle) DOM.darkToggle.addEventListener('click', toggleDarkMode);

  // Klik luar modal untuk tutup
  document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', handleOverlayClick);
  });

  // Keyboard shortcut: Escape untuk tutup modal
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.visible').forEach(el => {
        el.classList.remove('visible');
      });
    }
  });
}

// ─────────────────────────────────────────────────────────────
// 11. EKSPOS FUNGSI GLOBAL (dipanggil dari HTML onclick)
// ─────────────────────────────────────────────────────────────

window.openModal    = openModal;
window.closeModal   = closeModal;
window.deleteMessage = deleteMessage;

// ─────────────────────────────────────────────────────────────
// 12. START
// ─────────────────────────────────────────────────────────────

// Jalankan setelah DOM siap
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
