<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
$id = (int)$_SESSION['id_peminjam'];

$s = $db->prepare("SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengembalian, p.Status_Peminjaman, l.Nomer_loker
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
    <thead><tr><th>Nomor Transaksi</th><th>Loker</th><th>Tanggal pinjam</th><th>Tanggal kembali</th><th>Status</th><th>QRIS</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="6" class="muted">Belum ada riwayat peminjaman.</td></tr>
    <?php else: foreach ($rows as $r):
      $aktif = in_array($r['Status_Peminjaman'], ['Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali'], true);
      $noTx = format_nomor_transaksi($r['id_peminjaman'], $r['Status_Peminjaman']);
    ?>
      <tr>
        <td><strong><?= e($noTx) ?></strong></td>
        <td><strong><?= e($r['Nomer_loker']) ?></strong></td>
        <td><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></td>
        <td><?= e(tgl_indo($r['tanggal_pengembalian'])) ?></td>
        <td><span class="badge badge-<?= e(class_badge_loker($r['Status_Peminjaman'])) ?>"><?= e($r['Status_Peminjaman']) ?></span></td>
        <td>
          <?php if ($aktif): ?>
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/qris.php?id=<?= (int)$r['id_peminjaman'] ?>">Lihat QRIS</a>
          <?php else: ?>
            <span class="muted">-</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
