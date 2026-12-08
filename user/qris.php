<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
$idPeminjam = (int)$_SESSION['id_peminjam'];
$idReq = (int)($_GET['id'] ?? 0);

if ($idReq > 0) {
    $s = $db->prepare("
        SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengembalian, p.Status_Peminjaman,
               l.Nomer_loker, l.Status_loker
        FROM peminjaman p
        JOIN loker l ON l.Id_loker = p.Id_loker
        WHERE p.id_peminjaman = ? AND p.Id_Peminjam = ?
        LIMIT 1
    ");
    $s->bind_param('ii', $idReq, $idPeminjam);
} else {
    $s = $db->prepare("
        SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengembalian, p.Status_Peminjaman,
               l.Nomer_loker, l.Status_loker
        FROM peminjaman p
        JOIN loker l ON l.Id_loker = p.Id_loker
        WHERE p.Id_Peminjam = ? AND p.Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali')
        ORDER BY p.id_peminjaman DESC
        LIMIT 1
    ");
    $s->bind_param('i', $idPeminjam);
}
$s->execute();
$tx = $s->get_result()->fetch_assoc();

$judul = 'QRIS Peminjaman & Pengembalian';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">QRIS Loker Saya</h1>

<?php if (!$tx): ?>
  <div class="card row-between">
    <span class="muted">Kamu belum memiliki transaksi loker aktif yang membutuhkan QRIS.</span>
    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/ketersediaan.php">Pilih &amp; Pinjam Loker</a>
  </div>
<?php else:
  $st = $tx['Status_Peminjaman'];
  $isSelesai = ($st === 'Dikembalikan' || $st === 'Dibatalkan');
  $isKembali = ($st === 'Dipinjam' || $st === 'Menunggu Kembali');
  $aksiQris = $isKembali ? 'KEMBALI' : 'PINJAM';
  $kodeQris = buat_kode_qris($aksiQris, $idPeminjam, $tx['Nomer_loker'], $tx['id_peminjaman']);
  $isModeKembali = ($isKembali || $st === 'Dikembalikan');
  $labelNomorTx = $isModeKembali ? 'Nomor Pengembalian' : 'Nomor Peminjaman';
  $nomorTx = $isModeKembali
      ? format_nomor_pengembalian($tx['id_peminjaman'])
      : format_nomor_peminjaman($tx['id_peminjaman']);
?>
  <div class="qris-wrap">
    <div class="qris-card">
      <div class="qris-head<?= $isKembali ? ' is-kembali' : '' ?>">
        <span class="qris-brand">QRIS LOKERIN</span>
        <span class="qris-type-pill">
          <?= $st === 'Dikembalikan' ? 'Selesai' : ($st === 'Dibatalkan' ? 'Dibatalkan' : ($isKembali ? 'QRIS Pengembalian' : 'QRIS Peminjaman')) ?>
        </span>
      </div>

      <div class="qris-body">
        <?php if ($isSelesai): ?>
          <p class="muted" style="margin-top:0">
            <?= $st === 'Dikembalikan'
              ? 'Kunci loker telah divalidasi kembali oleh admin. Loker kini tersedia kembali.'
              : 'Pengajuan peminjaman ini telah dibatalkan.' ?>
          </p>
        <?php else: ?>
          <p class="muted" style="margin:0 0 6px">
            <?= $isKembali
              ? 'Tunjukkan QRIS Pengembalian ini kepada admin saat mengembalikan kunci loker.'
              : 'Datang ke tempat peminjaman dan tunjukkan QRIS Peminjaman ini ke admin untuk mengambil kunci.' ?>
          </p>
          <div class="qris-frame" id="qrisTarget" data-qris="<?= e($kodeQris) ?>"></div>
          <div><span class="qris-code-box"><?= e($kodeQris) ?></span></div>
          <p class="muted" style="font-size:12.5px;margin:10px 0 0">
            Jika kamera admin tidak tersedia, sebutkan <strong><?= e($labelNomorTx) ?>: <?= e($nomorTx) ?></strong> dan <strong>Nomor Loker: <?= e($tx['Nomer_loker']) ?></strong>.
          </p>
          <p class="muted" id="qrisLiveStatus" style="font-size:12px;margin:6px 0 0">
            Status akan diperbarui otomatis setelah divalidasi admin.
          </p>
        <?php endif; ?>

        <div class="qris-meta">
          <div class="qris-meta-row"><span class="muted"><?= e($labelNomorTx) ?></span><strong><?= e($nomorTx) ?></strong></div>
          <div class="qris-meta-row"><span class="muted">Nama Peminjam</span><strong><?= e($_SESSION['nama']) ?></strong></div>
          <div class="qris-meta-row"><span class="muted">Nomor Loker</span><strong><?= e($tx['Nomer_loker']) ?></strong></div>
          <div class="qris-meta-row"><span class="muted">Tanggal Pinjam</span><strong><?= e(tgl_indo($tx['tanggal_peminjaman'])) ?></strong></div>
          <?php if ($tx['tanggal_pengembalian']): ?>
            <div class="qris-meta-row"><span class="muted">Tanggal Kembali</span><strong><?= e(tgl_indo($tx['tanggal_pengembalian'])) ?></strong></div>
          <?php endif; ?>
          <div class="qris-meta-row">
            <span class="muted">Status</span>
            <span class="badge badge-<?= e(class_badge_loker($st)) ?>"><?= e($st) ?></span>
          </div>
        </div>

        <div class="qris-actions">
          <?php if (!$isSelesai): ?>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Cetak / Simpan QRIS</button>
          <?php endif; ?>
          <?php if ($st === 'Menunggu Validasi'): ?>
            <form method="post" action="<?= BASE_URL ?>/user/kembali.php" data-confirm="Batalkan pemesanan loker <?= e($tx['Nomer_loker']) ?>?" data-confirm-title="Batalkan Pemesanan" data-confirm-ok="Ya, Batalkan">
              <?= csrf_field() ?>
              <input type="hidden" name="id_peminjaman" value="<?= (int)$tx['id_peminjaman'] ?>">
              <input type="hidden" name="aksi" value="batal">
              <button class="btn btn-outline btn-sm" type="submit">Batalkan Pengajuan</button>
            </form>
          <?php endif; ?>
          <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/user/dashboard.php">Kembali ke Dashboard</a>
        </div>
      </div>
    </div>
  </div>
  <?php if (!$isSelesai): ?>
    <script src="<?= BASE_URL ?>/assets/js/qris.js?v=<?= filemtime(__DIR__ . '/../assets/js/qris.js') ?>"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var el = document.getElementById('qrisTarget');
        if (el && window.LokerinQR) window.LokerinQR.renderSvg(el, el.dataset.qris);

        var currentStatus = <?= json_encode($st) ?>;
        var txId = <?= (int)$tx['id_peminjaman'] ?>;
        var pollUrl = <?= json_encode(BASE_URL . '/user/qris_status.php?id=' . (int)$tx['id_peminjaman']) ?>;
        var liveEl = document.getElementById('qrisLiveStatus');
        var timer = setInterval(function () {
          fetch(pollUrl, { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
              if (!d || !d.ok || !d.status_peminjaman) return;
              if (d.status_peminjaman !== currentStatus) {
                clearInterval(timer);
                if (liveEl) liveEl.textContent = 'Status berubah menjadi ' + d.status_peminjaman + '. Memuat ulang...';
                window.location.href = <?= json_encode(BASE_URL . '/user/qris.php?id=' . (int)$tx['id_peminjaman']) ?>;
              }
            })
            .catch(function () {});
        }, 3000);
      });
    </script>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
