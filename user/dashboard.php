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

$sRiwayat = $db->prepare("SELECT p.tanggal_peminjaman, p.tanggal_pengembalian, p.Status_Peminjaman, l.Nomer_loker
                          FROM peminjaman p JOIN loker l ON l.Id_loker = p.Id_loker
                          WHERE p.Id_Peminjam = ?
                          ORDER BY p.id_peminjaman DESC
                          LIMIT 5");
$sRiwayat->bind_param('i', $id);
$sRiwayat->execute();
$riwayat = $sRiwayat->get_result()->fetch_all(MYSQLI_ASSOC);

$ringkasan = hitung_ringkasan_loker($db);

$dash_hero = true;
$judul = 'Dashboard User';
require __DIR__ . '/../includes/header.php';
?>
<section class="dash-hero">
  <div class="dash-hero-inner">
    <div>
      <h1>Dashboard</h1>
      <p class="dash-hero-sub">Halo, <?= e($_SESSION['nama']) ?> &middot; Pantau ringkasan ketersediaan dan peminjaman loker.</p>
    </div>
    <a class="btn-dash-white" href="<?= BASE_URL ?>/user/ketersediaan.php">Pinjam Loker</a>
  </div>
</section>

<div class="dash-body">
  <?= render_dash_stats($ringkasan) ?>

  <div class="dash-panel">
    <div class="dash-panel-head">
      <h2>Loker yang Sedang Kamu Pinjam</h2>
      <a class="dash-panel-link" href="<?= BASE_URL ?>/user/ketersediaan.php">Cek Ketersediaan Loker &rarr;</a>
    </div>
    <div class="dash-panel-body">
      <?php if (!$aktif): ?>
        <div class="row-between">
          <span class="muted">Kamu belum meminjam loker saat ini.</span>
          <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/ketersediaan.php">Cari Loker Tersedia</a>
        </div>
      <?php else: foreach ($aktif as $a): ?>
        <div class="row-between" style="padding:6px 0">
          <div class="dash-loker-chip">
            <span class="dash-loker-badge"><?= e($a['Nomer_loker']) ?></span>
            <div>
              <div>Loker <?= e($a['Nomer_loker']) ?></div>
              <small class="muted" style="font-weight:400">Dipinjam sejak <?= e(tgl_indo($a['tanggal_peminjaman'])) ?></small>
            </div>
          </div>
          <form method="post" action="<?= BASE_URL ?>/user/kembali.php" data-confirm="Kembalikan loker <?= e($a['Nomer_loker']) ?>?" data-confirm-title="Konfirmasi Pengembalian" data-confirm-ok="Kembalikan">
            <?= csrf_field() ?>
            <input type="hidden" name="id_peminjaman" value="<?= (int)$a['id_peminjaman'] ?>">
            <button class="btn btn-outline btn-sm" type="submit">Kembalikan</button>
          </form>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <div class="dash-panel">
    <div class="dash-panel-head">
      <h2>Riwayat Peminjaman Terbaru</h2>
      <a class="dash-panel-link" href="<?= BASE_URL ?>/user/riwayat.php">Lihat Semua &rarr;</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Loker</th>
            <th>Tanggal Pinjam</th>
            <th>Tanggal Kembali</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$riwayat): ?>
            <tr><td colspan="4" class="muted">Belum ada riwayat peminjaman.</td></tr>
          <?php else: foreach ($riwayat as $r): ?>
            <tr>
              <td>
                <span class="dash-loker-chip">
                  <span class="dash-loker-badge"><?= e($r['Nomer_loker']) ?></span>
                  <span>Loker <?= e($r['Nomer_loker']) ?></span>
                </span>
              </td>
              <td><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></td>
              <td><?= e(tgl_indo($r['tanggal_pengembalian'])) ?></td>
              <td><span class="badge badge-<?= e(class_badge_loker($r['Status_Peminjaman'])) ?>"><?= e($r['Status_Peminjaman']) ?></span></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
