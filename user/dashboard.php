<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
$id = (int)$_SESSION['id_peminjam'];

$s = $db->prepare("SELECT p.id_peminjaman, p.tanggal_peminjaman, p.Status_Peminjaman, l.Nomer_loker
                   FROM peminjaman p JOIN loker l ON l.Id_loker = p.Id_loker
                   WHERE p.Id_Peminjam = ? AND p.Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali')
                   ORDER BY p.id_peminjaman DESC");
$s->bind_param('i', $id);
$s->execute();
$aktif = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$sRiwayat = $db->prepare("SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengembalian, p.Status_Peminjaman, l.Nomer_loker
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
      <p class="dash-hero-sub">Halo, <?= e($_SESSION['nama']) ?> &middot; Pantau ringkasan loker dan status QRIS kamu.</p>
    </div>
    <?php if ($aktif): ?>
      <a class="btn-dash-white" href="<?= BASE_URL ?>/user/qris.php?id=<?= (int)$aktif[0]['id_peminjaman'] ?>">Lihat QRIS Saya</a>
    <?php else: ?>
      <a class="btn-dash-white" href="<?= BASE_URL ?>/user/ketersediaan.php">Pinjam Loker</a>
    <?php endif; ?>
  </div>
</section>

<div class="dash-body">
  <?= render_dash_stats($ringkasan) ?>

  <div class="dash-panel">
    <div class="dash-panel-head">
      <h2>Peminjaman &amp; QRIS Aktif</h2>
      <a class="dash-panel-link" href="<?= BASE_URL ?>/user/ketersediaan.php">Cek Ketersediaan Loker &rarr;</a>
    </div>
    <div class="dash-panel-body">
      <?php if (!$aktif): ?>
        <div class="row-between">
          <span class="muted">Kamu belum meminjam loker saat ini.</span>
          <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/ketersediaan.php">Pilih &amp; Pinjam Loker</a>
        </div>
      <?php else: foreach ($aktif as $a):
        $st = $a['Status_Peminjaman'];
        $isKembaliDash = ($st === 'Dipinjam' || $st === 'Menunggu Kembali');
        $labelNoDash = $isKembaliDash ? 'Nomor Pengembalian' : 'Nomor Peminjaman';
        $noDash = $isKembaliDash ? format_nomor_pengembalian($a['id_peminjaman']) : format_nomor_peminjaman($a['id_peminjaman']);
      ?>
        <div class="row-between" style="padding:6px 0">
          <div class="dash-loker-chip">
            <span class="dash-loker-badge"><?= e($a['Nomer_loker']) ?></span>
            <div>
              <div>
                Loker <?= e($a['Nomer_loker']) ?>
                <span class="badge badge-<?= e(class_badge_loker($st)) ?>" style="margin-left:6px"><?= e($st) ?></span>
              </div>
              <small class="muted" style="font-weight:400">
                <?= e($labelNoDash) ?>: <strong><?= e($noDash) ?></strong> &middot;
                <?= $st === 'Menunggu Validasi'
                  ? 'Tunjukkan QRIS Peminjaman ke admin untuk mengambil kunci'
                  : ($st === 'Menunggu Kembali'
                    ? 'Tunjukkan QRIS Pengembalian ke admin untuk validasi Pengembalian'
                    : 'Dipinjam sejak ' . e(tgl_indo($a['tanggal_peminjaman']))) ?>
              </small>
            </div>
          </div>
          <div class="inline-form">
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/qris.php?id=<?= (int)$a['id_peminjaman'] ?>">
              <?= $st === 'Menunggu Validasi' ? 'QRIS Peminjaman' : 'QRIS Pengembalian' ?>
            </a>
            <?php if ($st === 'Dipinjam'): ?>
              <form method="post" action="<?= BASE_URL ?>/user/kembali.php" data-confirm="Ajukan pengembalian loker <?= e($a['Nomer_loker']) ?> untuk divalidasi admin?" data-confirm-title="Pengembalian Kunci" data-confirm-ok="Tampilkan QRIS">
                <?= csrf_field() ?>
                <input type="hidden" name="id_peminjaman" value="<?= (int)$a['id_peminjaman'] ?>">
                <button class="btn btn-outline btn-sm" type="submit">Kembalikan</button>
              </form>
            <?php elseif ($st === 'Menunggu Validasi'): ?>
              <form method="post" action="<?= BASE_URL ?>/user/kembali.php" data-confirm="Batalkan pengajuan loker <?= e($a['Nomer_loker']) ?>?" data-confirm-title="Batalkan Pengajuan" data-confirm-ok="Batalkan">
                <?= csrf_field() ?>
                <input type="hidden" name="id_peminjaman" value="<?= (int)$a['id_peminjaman'] ?>">
                <input type="hidden" name="aksi" value="batal">
                <button class="btn btn-outline btn-sm" type="submit">Batal</button>
              </form>
            <?php endif; ?>
          </div>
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
