<?php
$flash = ambil_flash();
$penuh = !empty($halaman_penuh); // wajib set $judul sebelum include
$scriptName = basename($_SERVER['SCRIPT_NAME'] ?? '');
$inAdmin = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false;
$inUser  = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/user/') !== false;
$navAktif = function ($target) use ($scriptName) {
    return $scriptName === $target ? ' active' : '';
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
<body<?= !empty($nav_melayang) ? ' class="nav-float"' : '' ?>>
<header class="navbar">
  <div class="container nav-inner">
    <a class="brand" href="<?= BASE_URL ?>/index.php"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Lokerin"></a>
    <button class="nav-toggle" id="navToggle" aria-label="Menu">&#9776;</button>
    <nav id="navMenu">
      <?php if (!$penuh && sudah_login_admin()): ?>
        <a class="nav-link<?= $inAdmin ? $navAktif('dashboard.php') : '' ?>" href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
        <a class="nav-link<?= $inAdmin ? $navAktif('loker.php') : '' ?>" href="<?= BASE_URL ?>/admin/loker.php">Data Loker</a>
        <a class="nav-link<?= $inAdmin ? $navAktif('peminjaman.php') : '' ?>" href="<?= BASE_URL ?>/admin/peminjaman.php">Data Peminjaman</a>
        <a class="nav-link<?= $inAdmin ? $navAktif('pengembalian.php') : '' ?>" href="<?= BASE_URL ?>/admin/pengembalian.php">Data Pengembalian</a>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a>
      <?php elseif (!$penuh && sudah_login()): ?>
        <a class="nav-link<?= $inUser ? $navAktif('dashboard.php') : '' ?>" href="<?= BASE_URL ?>/user/dashboard.php">Dashboard</a>
        <a class="nav-link<?= $inUser ? $navAktif('ketersediaan.php') : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php">Cek Ketersediaan Loker</a>
        <a class="nav-link<?= $inUser ? $navAktif('riwayat.php') : '' ?>" href="<?= BASE_URL ?>/user/riwayat.php">Riwayat Peminjaman</a>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a>
      <?php else: ?>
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
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if ($flash): ?>
  <div class="flash-wrap"><div class="alert alert-<?= e($flash['tipe']) ?>"><?= e($flash['pesan']) ?></div></div>
<?php endif; ?>
<main class="<?= $penuh ? 'main-full' : 'container main' ?>">
