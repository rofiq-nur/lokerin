<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
$id = (int)$_SESSION['id_peminjam'];

$s = $db->prepare("SELECT p.tanggal_peminjaman, p.tanggal_pengembalian, p.Status_Peminjaman, l.Nomer_loker
                   FROM peminjaman p JOIN loker l ON l.Id_loker = p.Id_loker
                   WHERE p.Id_Peminjam = ? ORDER BY p.id_peminjaman DESC");
$s->bind_param('i', $id);
$s->execute();
$rows = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$judul = 'Riwayat Peminjaman';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Riwayat Peminjaman</h1>
<div class="card table-wrap">
  <table>
    <thead><tr><th>Loker</th><th>Tanggal pinjam</th><th>Tanggal kembali</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="4" class="muted">Belum ada riwayat peminjaman.</td></tr>
    <?php else: foreach ($rows as $r): ?>
      <tr>
        <td><strong><?= e($r['Nomer_loker']) ?></strong></td>
        <td><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></td>
        <td><?= e(tgl_indo($r['tanggal_pengembalian'])) ?></td>
        <td><span class="badge badge-<?= e(class_badge_loker($r['Status_Peminjaman'])) ?>"><?= e($r['Status_Peminjaman']) ?></span></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
