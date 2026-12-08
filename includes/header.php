<?php
$flash = ambil_flash();
$penuh = !empty($halaman_penuh); // wajib set $judul sebelum include
$dashHero = !empty($dash_hero);
$scriptName = basename($_SERVER['SCRIPT_NAME'] ?? '');
$inAdmin = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false;
$inUser  = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/user/') !== false;
$pakaiAppShell = !$penuh && (sudah_login_admin() || sudah_login());
$isBorrowerShell = $pakaiAppShell && !sudah_login_admin();
$isAdminShell = $pakaiAppShell && sudah_login_admin();

$navAktif = function ($target) use ($scriptName) {
    return $scriptName === $target ? ' active' : '';
};

$namaAkun = sudah_login_admin() ? ($_SESSION['nama_admin'] ?? 'Admin') : ($_SESSION['nama'] ?? 'User');
$inisialAkun = strtoupper(substr(trim($namaAkun) ?: 'U', 0, 1));
$labelPeran = sudah_login_admin() ? 'Admin' : 'User';
$searchAction = sudah_login_admin() ? BASE_URL . '/admin/loker.php' : BASE_URL . '/user/ketersediaan.php';
$searchQuery = trim($_GET['q'] ?? '');

$renderFlash = function () use ($flash) {
    if (!$flash) return '';
    $isErr = ($flash['tipe'] ?? '') === 'error';
    $icon = $isErr
        ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>'
        : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
    $judulNotif = $isErr ? 'Perhatian' : 'Berhasil';
    return '<div class="flash-wrap" role="status" aria-live="polite">'
        . '<div class="flash-toast is-' . ($isErr ? 'error' : 'success') . '">'
        . '<div class="flash-toast-icon" aria-hidden="true">' . $icon . '</div>'
        . '<div class="flash-toast-body">'
        . '<div class="flash-toast-title">' . $judulNotif . '</div>'
        . '<div class="flash-toast-msg">' . e($flash['pesan']) . '</div>'
        . '</div>'
        . '<button type="button" class="flash-toast-close" aria-label="Tutup notifikasi">&times;</button>'
        . '<span class="flash-toast-bar" aria-hidden="true"></span>'
        . '</div>'
        . '</div>';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> | Lokerin</title>
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo.png">
  <!-- Animasi scroll hanya aktif kalau main.js berhasil jalan. Kalau gagal, semua konten tetap tampil -->
  <script>
    document.documentElement.classList.add('js');
    setTimeout(function () { if (!window.lokerinReady) document.documentElement.classList.remove('js'); }, 2500);
  </script>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body class="<?= trim((!empty($nav_melayang) ? 'nav-float ' : '') . ($pakaiAppShell ? 'app-body ' : '') . ($isBorrowerShell ? 'is-borrower' : ($isAdminShell ? 'is-admin' : ''))) ?>">

<?php if ($pakaiAppShell): ?>
<div class="app-shell">
  <aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
      <a href="<?= BASE_URL ?>/index.php" class="sidebar-brand-link">
        <span class="sidebar-logo-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
        </span>
        <span>Lokerin</span>
      </a>
    </div>

    <nav class="sidebar-nav" aria-label="Menu utama">
      <?php if (sudah_login_admin()): ?>
        <a class="sidebar-link<?= $inAdmin ? $navAktif('dashboard.php') : '' ?>" href="<?= BASE_URL ?>/admin/dashboard.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          <span>Dashboard</span>
        </a>
        <div class="sidebar-label">Manajemen Loker</div>
        <a class="sidebar-link<?= $inAdmin ? $navAktif('validasi.php') : '' ?>" href="<?= BASE_URL ?>/admin/validasi.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/><path d="M13 13h4v4h-4z"/></svg>
          <span>Validasi QRIS</span>
        </a>
        <a class="sidebar-link<?= $inAdmin ? $navAktif('loker.php') : '' ?>" href="<?= BASE_URL ?>/admin/loker.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
          <span>Data Loker</span>
        </a>
        <a class="sidebar-link<?= $inAdmin ? $navAktif('pengguna.php') : '' ?>" href="<?= BASE_URL ?>/admin/pengguna.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span>Data Pengguna</span>
        </a>
        <a class="sidebar-link<?= $inAdmin ? $navAktif('peminjaman.php') : '' ?>" href="<?= BASE_URL ?>/admin/peminjaman.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
          <span>Data Peminjaman</span>
        </a>
        <a class="sidebar-link<?= $inAdmin ? $navAktif('pengembalian.php') : '' ?>" href="<?= BASE_URL ?>/admin/pengembalian.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          <span>Data Pengembalian</span>
        </a>
      <?php else: ?>
        <a class="sidebar-link<?= $inUser ? $navAktif('dashboard.php') : '' ?>" href="<?= BASE_URL ?>/user/dashboard.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          <span>Dashboard</span>
        </a>
        <div class="sidebar-label">Layanan Loker</div>
        <a class="sidebar-link<?= $inUser ? $navAktif('ketersediaan.php') : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
          <span>Cek Ketersediaan Loker</span>
        </a>
        <a class="sidebar-link<?= $inUser ? $navAktif('qris.php') : '' ?>" href="<?= BASE_URL ?>/user/qris.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3h-3"/><path d="M14 20h7"/></svg>
          <span>QRIS Saya</span>
        </a>
        <a class="sidebar-link<?= $inUser ? $navAktif('riwayat.php') : '' ?>" href="<?= BASE_URL ?>/user/riwayat.php">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          <span>Riwayat Peminjaman</span>
        </a>
      <?php endif; ?>
      <div class="sidebar-label">Akun</div>
      <a class="sidebar-link sidebar-logout" href="<?= BASE_URL ?>/logout.php">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        <span>Logout</span>
      </a>
    </nav>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <div class="app-main">
    <header class="app-topbar">
      <div class="app-topbar-left">
        <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Buka atau tutup menu">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <form class="topbar-search" method="get" action="<?= e($searchAction) ?>">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="Cari nomor loker..." aria-label="Cari nomor loker">
        </form>
      </div>
      <div class="app-user-info">
        <span class="app-user-badge"><?= e($labelPeran) ?></span>
        <span class="app-user-name"><?= e($namaAkun) ?></span>
        <div class="app-avatar" title="<?= e($namaAkun) ?>">
          <?= e($inisialAkun) ?>
          <span class="app-avatar-dot" aria-hidden="true"></span>
        </div>
      </div>
    </header>

    <?= $renderFlash() ?>
    <main class="app-content<?= $dashHero ? ' is-dash' : '' ?>">
<?php else: ?>
<header class="navbar">
  <div class="container nav-inner">
    <a class="brand" href="<?= BASE_URL ?>/index.php"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Lokerin"></a>
    <button class="nav-toggle" id="navToggle" aria-label="Menu">&#9776;</button>
    <nav id="navMenu">
      <a class="nav-link" href="<?= BASE_URL ?>/index.php#beranda">Beranda</a>
      <a class="nav-link" href="<?= BASE_URL ?>/index.php#tentang">Tentang</a>
      <a class="nav-link" href="<?= BASE_URL ?>/index.php#kontak">Kontak</a>
      <?php if (sudah_login_admin()): ?>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard Admin</a>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a>
      <?php elseif (sudah_login()): ?>
        <a class="nav-link" href="<?= BASE_URL ?>/user/dashboard.php">Dashboard</a>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a>
      <?php else: ?>
        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/login.php">Login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?= $renderFlash() ?>
<main class="<?= $penuh ? 'main-full' : 'container main' ?>">
<?php endif; ?>
