<?php
// Fungsi bantu: session, login (user & admin), flash message, CSRF, escape output
if (session_status() === PHP_SESSION_NONE) session_start();

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function sudah_login() { return isset($_SESSION['id_peminjam']); }
function sudah_login_admin() { return isset($_SESSION['id_admin']); }

function flash($tipe, $pesan) { $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan]; }
function ambil_flash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect($path) { header('Location: ' . BASE_URL . $path); exit; }

function wajib_login() {
    if (sudah_login()) return;
    if (sudah_login_admin()) {
        flash('error', 'Halaman ini khusus untuk user.');
        redirect('/admin/dashboard.php');
    }
    flash('error', 'Silakan masuk dulu.');
    redirect('/login.php');
}

function wajib_admin() {
    if (sudah_login_admin()) return;
    if (sudah_login()) {
        flash('error', 'Halaman ini khusus untuk admin.');
        redirect('/user/dashboard.php');
    }
    flash('error', 'Silakan login sebagai admin dulu.');
    redirect('/login.php?role=admin');
}

// Mendukung hash bcrypt (akun baru) dan SHA-256 (data awal SQL)
function verifikasi_password($input, $hash) {
    return password_verify($input, $hash) || hash_equals($hash, hash('sha256', $input));
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function cek_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        flash('error', 'Sesi tidak valid, silakan coba lagi.');
        redirect('/index.php');
    }
}

// Label status loker yang konsisten (termasuk data lama 'Rusak' -> 'Diperbaiki')
function label_status_loker($status) {
    return strcasecmp($status, 'Rusak') === 0 ? 'Diperbaiki' : $status;
}

function class_badge_loker($status) {
    $s = strtolower((string)$status);
    if ($s === 'rusak' || $s === 'diperbaiki') return 'diperbaiki';
    return $s;
}

function tgl_indo($d) {
    return $d ? date('d M Y', strtotime($d)) : '-';
}

// Ringkasan jumlah loker per status (total, tersedia, dipinjam, diperbaiki)
function hitung_ringkasan_loker(mysqli $db) {
    $ringkasan = ['total' => 0, 'tersedia' => 0, 'dipinjam' => 0, 'diperbaiki' => 0];
    $res = $db->query("SELECT Status_loker, COUNT(*) AS jml FROM loker GROUP BY Status_loker");
    while ($row = $res->fetch_assoc()) {
        $jml = (int)$row['jml'];
        $ringkasan['total'] += $jml;
        $st = strtolower($row['Status_loker']);
        if ($st === 'tersedia') $ringkasan['tersedia'] += $jml;
        elseif ($st === 'dipinjam') $ringkasan['dipinjam'] += $jml;
        elseif ($st === 'diperbaiki' || $st === 'rusak') $ringkasan['diperbaiki'] += $jml;
    }
    return $ringkasan;
}

// Ikon mata untuk kolom password (dipakai di login & register)
function input_password($name, $label, $extra = '', $withIcon = false) {
    $lockSvg = $withIcon
        ? '<svg class="input-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>'
        : '';
    $wrapClass = $withIcon ? 'pw-wrap has-icon' : 'pw-wrap';
    return '<label>' . e($label) . '</label>
    <div class="' . $wrapClass . '">' . $lockSvg . '
      <input type="password" name="' . e($name) . '" ' . $extra . ' required>
      <button type="button" class="pw-toggle" data-target="' . e($name) . '" aria-label="Lihat password">
        <svg class="eye-open" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="eye-off" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
      </button>
    </div>';
}
