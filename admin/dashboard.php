<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

$ringkasan = hitung_ringkasan_loker($db);

$aktif = $db->query("
    SELECT p.id_peminjaman, p.tanggal_peminjaman, l.Nomer_loker, u.Nama AS nama_peminjam, u.No_tlpn
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    WHERE p.Status_Peminjaman = 'Dipinjam'
    ORDER BY p.id_peminjaman DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$totalPengembalian = (int)$db->query("SELECT COUNT(*) FROM peminjaman WHERE Status_Peminjaman = 'Dikembalikan'")->fetch_row()[0];

$judul = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Halo, <?= e($_SESSION['nama_admin']) ?><span class="role-pill">Admin</span></h1>

<div class="stat-cards">
  <div class="sc"><b><?= $ringkasan['total'] ?></b><span>Total loker</span></div>
  <div class="sc b"><b><?= $ringkasan['dipinjam'] ?></b><span>Sedang dipinjam</span></div>
  <div class="sc g"><b><?= $ringkasan['tersedia'] ?></b><span>Loker tersedia</span></div>
  <div class="sc w"><b><?= $ringkasan['diperbaiki'] ?></b><span>Diperbaiki</span></div>
</div>

<div class="quick-actions">
  <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/admin/loker.php">Kelola Data Loker</a>
  <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/peminjaman.php">Data Peminjaman (<?= $ringkasan['dipinjam'] ?>)</a>
  <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/pengembalian.php">Data Pengembalian (<?= $totalPengembalian ?>)</a>
</div>

<section>
  <div class="row-between section-title">
    <h2 style="margin:0">Peminjaman Aktif Terbaru</h2>
    <a href="<?= BASE_URL ?>/admin/peminjaman.php">Lihat semua &rarr;</a>
  </div>
  <div class="card table-wrap">
    <table>
      <thead>
        <tr>
          <th>Loker</th>
          <th>Peminjam</th>
          <th>No. Telepon</th>
          <th>Tanggal Pinjam</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$aktif): ?>
          <tr><td colspan="5" class="muted">Tidak ada loker yang sedang dipinjam.</td></tr>
        <?php else: foreach ($aktif as $row): ?>
          <tr>
            <td><strong><?= e($row['Nomer_loker']) ?></strong></td>
            <td><?= e($row['nama_peminjam']) ?></td>
            <td><?= e($row['No_tlpn']) ?></td>
            <td><?= e(tgl_indo($row['tanggal_peminjaman'])) ?></td>
            <td><span class="badge badge-dipinjam">Dipinjam</span></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
