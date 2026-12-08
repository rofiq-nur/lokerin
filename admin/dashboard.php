<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

$ringkasan = hitung_ringkasan_loker($db);

$aktif = $db->query("
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.Status_Peminjaman,
           l.Nomer_loker, u.Id_Peminjam, u.Nama AS nama_peminjam, u.No_tlpn
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    WHERE p.Status_Peminjaman IN ('Menunggu Validasi', 'Menunggu Kembali', 'Dipinjam')
    ORDER BY FIELD(p.Status_Peminjaman, 'Menunggu Validasi', 'Menunggu Kembali', 'Dipinjam'), p.id_peminjaman DESC
    LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

$dash_hero = true;
$judul = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>
<section class="dash-hero">
  <div class="dash-hero-inner">
    <div>
      <h1>Dashboard</h1>
      <p class="dash-hero-sub">Halo, Admin <?= e($_SESSION['nama_admin']) ?> &middot; Kelola loker, pengguna, dan validasi QRIS peminjaman.</p>
    </div>
    <div class="inline-form">
      <a class="btn-dash-white" href="<?= BASE_URL ?>/admin/validasi.php">Scan / Validasi QRIS</a>
      <a class="btn-dash-white" href="<?= BASE_URL ?>/admin/loker.php">Kelola Data Loker</a>
    </div>
  </div>
</section>

<div class="dash-body">
  <?= render_dash_stats($ringkasan) ?>

  <div class="dash-panel">
    <div class="dash-panel-head">
      <h2>Antrean Validasi &amp; Peminjaman Aktif</h2>
      <a class="dash-panel-link" href="<?= BASE_URL ?>/admin/peminjaman.php">Lihat Semua &rarr;</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nomor Transaksi</th>
            <th>Loker</th>
            <th>Peminjam</th>
            <th>No. Telepon</th>
            <th>Tanggal Pinjam</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$aktif): ?>
            <tr><td colspan="7" class="muted">Tidak ada loker yang menunggu validasi atau sedang dipinjam saat ini.</td></tr>
          <?php else: foreach ($aktif as $row):
            $inisial = strtoupper(substr(trim($row['nama_peminjam']) ?: 'P', 0, 1));
            $st = $row['Status_Peminjaman'];
            $noTx = format_nomor_transaksi($row['id_peminjaman'], $st);
          ?>
            <tr>
              <td><strong><?= e($noTx) ?></strong></td>
              <td>
                <span class="dash-loker-chip">
                  <span class="dash-loker-badge"><?= e($row['Nomer_loker']) ?></span>
                  <span>Loker <?= e($row['Nomer_loker']) ?></span>
                </span>
              </td>
              <td>
                <span class="dash-user-chip">
                  <span class="dash-user-dot"><?= e($inisial) ?></span>
                  <span><?= e($row['nama_peminjam']) ?></span>
                </span>
              </td>
              <td><?= e($row['No_tlpn']) ?></td>
              <td><?= e(tgl_indo($row['tanggal_peminjaman'])) ?></td>
              <td><span class="badge badge-<?= e(class_badge_loker($st)) ?>"><?= e($st) ?></span></td>
              <td>
                <?php if ($st === 'Menunggu Validasi'): ?>
                  <form method="post" action="<?= BASE_URL ?>/admin/peminjaman.php" data-confirm="Validasi peminjaman loker <?= e($row['Nomer_loker']) ?>?" data-confirm-title="Validasi Peminjaman" data-confirm-ok="Validasi">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="validasi_pinjam">
                    <input type="hidden" name="id_peminjaman" value="<?= (int)$row['id_peminjaman'] ?>">
                    <button class="btn btn-primary btn-sm" type="submit">Validasi Dipinjam</button>
                  </form>
                <?php else: ?>
                  <form method="post" action="<?= BASE_URL ?>/admin/peminjaman.php" data-confirm="Validasi pengembalian loker <?= e($row['Nomer_loker']) ?>?" data-confirm-title="Konfirmasi Pengembalian" data-confirm-ok="Kembalikan">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="kembalikan">
                    <input type="hidden" name="id_peminjaman" value="<?= (int)$row['id_peminjaman'] ?>">
                    <button class="btn btn-outline btn-sm" type="submit">Validasi Kembali</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
