<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
$id = (int)$_SESSION['id_peminjam'];

$s = $db->prepare("SELECT p.id_peminjaman, p.tanggal_peminjaman, l.Nomer_loker
                   FROM peminjaman p JOIN loker l ON l.Id_loker = p.Id_loker
                   WHERE p.Id_Peminjam = ? AND p.Status_Peminjaman = 'Dipinjam'
                   ORDER BY p.id_peminjaman DESC");
$s->bind_param('i', $id);
$s->execute();
$aktif = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$ringkasan = hitung_ringkasan_loker($db);

$sRiwayat = $db->prepare("SELECT COUNT(*) FROM peminjaman WHERE Id_Peminjam = ?");
$sRiwayat->bind_param('i', $id);
$sRiwayat->execute();
$totalRiwayat = (int)$sRiwayat->get_result()->fetch_row()[0];

$judul = 'Dashboard User';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Halo, <?= e($_SESSION['nama']) ?><span class="role-pill">User</span></h1>

<div class="stat-cards">
  <div class="sc"><b><?= $ringkasan['total'] ?></b><span>Total loker</span></div>
  <div class="sc b"><b><?= $ringkasan['dipinjam'] ?></b><span>Sedang dipinjam</span></div>
  <div class="sc g"><b><?= $ringkasan['tersedia'] ?></b><span>Loker tersedia</span></div>
  <div class="sc w"><b><?= $ringkasan['diperbaiki'] ?></b><span>Diperbaiki</span></div>
</div>

<div class="quick-actions">
  <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/ketersediaan.php">Cek Ketersediaan Loker (<?= $ringkasan['tersedia'] ?>)</a>
  <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/user/riwayat.php">Riwayat Peminjaman (<?= $totalRiwayat ?>)</a>
</div>

<section>
  <h2 class="section-title">Loker yang sedang kamu pinjam</h2>
  <?php if (!$aktif): ?>
    <div class="card row-between">
      <span class="muted">Kamu belum meminjam loker saat ini.</span>
      <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/ketersediaan.php">Pinjam Loker</a>
    </div>
  <?php else: foreach ($aktif as $a): ?>
    <div class="card row-between">
      <div>
        <strong>Loker <?= e($a['Nomer_loker']) ?></strong><br>
        <small class="muted">Dipinjam sejak <?= e(tgl_indo($a['tanggal_peminjaman'])) ?></small>
      </div>
      <form method="post" action="<?= BASE_URL ?>/user/kembali.php" data-confirm="Kembalikan loker <?= e($a['Nomer_loker']) ?>?">
        <?= csrf_field() ?>
        <input type="hidden" name="id_peminjaman" value="<?= (int)$a['id_peminjaman'] ?>">
        <button class="btn btn-outline" type="submit">Kembalikan</button>
      </form>
    </div>
  <?php endforeach; endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
