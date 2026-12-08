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
$allRows = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$jumlahAktif = 0;
$jumlahMenunggu = 0;
$jumlahKembali = 0;
$jumlahBatal = 0;
foreach ($allRows as $row) {
    if ($row['Status_Peminjaman'] === 'Dipinjam') {
        $jumlahAktif++;
    } elseif (in_array($row['Status_Peminjaman'], ['Menunggu Validasi', 'Menunggu Kembali'], true)) {
        $jumlahMenunggu++;
    } elseif ($row['Status_Peminjaman'] === 'Dikembalikan') {
        $jumlahKembali++;
    } elseif ($row['Status_Peminjaman'] === 'Dibatalkan') {
        $jumlahBatal++;
    }
}
$totalSemua = count($allRows);
$jumlahAktifGabung = $jumlahAktif + $jumlahMenunggu;

$filter = $_GET['status'] ?? 'semua';
if (!in_array($filter, ['semua', 'aktif', 'selesai', 'dibatalkan'], true)) {
    $filter = 'semua';
}
$q = trim($_GET['q'] ?? '');
$qLower = strtolower($q);
$qParsed = parse_kode_qris($q);
$qTxId = $qParsed['id_peminjaman'] > 0 ? $qParsed['id_peminjaman'] : (ctype_digit($q) ? (int)$q : 0);

$rows = array_values(array_filter($allRows, function ($row) use ($filter, $q, $qLower, $qTxId) {
    $st = $row['Status_Peminjaman'];
    if ($filter === 'aktif' && !in_array($st, ['Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali'], true)) {
        return false;
    }
    if ($filter === 'selesai' && $st !== 'Dikembalikan') {
        return false;
    }
    if ($filter === 'dibatalkan' && $st !== 'Dibatalkan') {
        return false;
    }
    if ($q !== '') {
        $noTx = strtolower(format_nomor_transaksi($row['id_peminjaman'], $st));
        $noPinjam = strtolower(format_nomor_peminjaman($row['id_peminjaman']));
        $noKembali = strtolower(format_nomor_pengembalian($row['id_peminjaman']));
        $loker = strtolower($row['Nomer_loker']);
        $matchTx = $qTxId > 0 && (int)$row['id_peminjaman'] === $qTxId;
        if (!$matchTx && strpos($noTx, $qLower) === false && strpos($noPinjam, $qLower) === false && strpos($noKembali, $qLower) === false && strpos($loker, $qLower) === false) {
            return false;
        }
    }
    return true;
}));
$qSearch = $q !== '' ? '&q=' . urlencode($q) : '';

$hitungDurasi = function ($tglMulai, $tglSelesai, $st) {
    if (!$tglMulai) return '-';
    if ($st === 'Dibatalkan') return 'Dibatalkan';
    $start = strtotime($tglMulai);
    $end = $tglSelesai ? strtotime($tglSelesai) : strtotime(date('Y-m-d'));
    if (!$start || !$end) return '-';
    $hari = max(0, (int)round(($end - $start) / 86400));
    if ($tglSelesai) {
        return $hari === 0 ? 'Hari yang sama' : $hari . ' hari';
    }
    return $hari === 0 ? 'Hari ini' : $hari . ' hari berjalan';
};

$judul = 'Riwayat Peminjaman';
require __DIR__ . '/../includes/header.php';
?>
<div class="borrower-page">
  <div class="page-hero-bar">
    <div>
      <span class="borrower-eyebrow">AKTIVITAS AKUN</span>
      <h1>Riwayat Peminjaman</h1>
      <p class="page-hero-sub">Semua transaksi loker kamu tersimpan rapi dan dapat difilter kapan saja.</p>
    </div>
    <div class="page-hero-actions">
      <a class="btn-indigo" href="<?= BASE_URL ?>/user/ketersediaan.php">Cari Loker</a>
    </div>
  </div>

  <div class="mini-stats">
    <div class="mini-stat">
      <div><div class="mini-stat-label">Total Transaksi</div><div class="mini-stat-val"><?= $totalSemua ?></div><div class="mini-stat-sub">Seluruh riwayat akunmu</div></div>
      <span class="dash-stat-icon dash-ic-indigo" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/></svg>
      </span>
    </div>
    <div class="mini-stat">
      <div><div class="mini-stat-label">Sedang Dipinjam</div><div class="mini-stat-val"><?= $jumlahAktif ?></div><div class="mini-stat-sub">Loker yang masih digunakan</div></div>
      <span class="dash-stat-icon dash-ic-blue" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/></svg>
      </span>
    </div>
    <div class="mini-stat">
      <div><div class="mini-stat-label">Menunggu Validasi</div><div class="mini-stat-val"><?= $jumlahMenunggu ?></div><div class="mini-stat-sub">Perlu scan QRIS oleh admin</div></div>
      <span class="dash-stat-icon dash-ic-amber" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      </span>
    </div>
    <div class="mini-stat">
      <div><div class="mini-stat-label">Selesai</div><div class="mini-stat-val"><?= $jumlahKembali ?></div><div class="mini-stat-sub">Loker berhasil dikembalikan</div></div>
      <span class="dash-stat-icon dash-ic-green" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7v5h-5"/><path d="M4 17v-5h5"/><path d="M5.6 9a7 7 0 0 1 11.6-2L20 12M4 12l2.8 5a7 7 0 0 0 11.6-2"/></svg>
      </span>
    </div>
  </div>

  <div class="modern-toolbar borrower-toolbar">
    <div class="seg-tabs">
      <a class="seg-tab <?= $filter === 'semua' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/riwayat.php?status=semua<?= $qSearch ?>">Semua <span class="seg-tab-count"><?= $totalSemua ?></span></a>
      <a class="seg-tab <?= $filter === 'aktif' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/riwayat.php?status=aktif<?= $qSearch ?>">Aktif <span class="seg-tab-count"><?= $jumlahAktifGabung ?></span></a>
      <a class="seg-tab <?= $filter === 'selesai' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/riwayat.php?status=selesai<?= $qSearch ?>">Selesai <span class="seg-tab-count"><?= $jumlahKembali ?></span></a>
      <a class="seg-tab <?= $filter === 'dibatalkan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/riwayat.php?status=dibatalkan<?= $qSearch ?>">Dibatalkan <span class="seg-tab-count"><?= $jumlahBatal ?></span></a>
    </div>
    <form method="get" class="modern-search">
      <input type="hidden" name="status" value="<?= e($filter) ?>">
      <div class="modern-search-box">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nomor transaksi / loker...">
      </div>
      <button class="btn btn-outline btn-sm" type="submit">Cari</button>
      <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/user/riwayat.php?status=<?= e($filter) ?>">Reset</a><?php endif; ?>
    </form>
  </div>

  <section class="modern-panel borrower-history-panel">
    <div class="modern-panel-head">
      <div>
        <h2>Daftar Transaksi</h2>
        <p class="panel-caption">Pantau nomor transaksi, jadwal, durasi, status, dan QRIS.</p>
      </div>
      <span class="modern-panel-sub">Menampilkan <?= count($rows) ?> dari <?= $totalSemua ?> transaksi</span>
    </div>
    <?php if (!$rows): ?>
      <div class="user-empty-state" style="margin:20px">
        <span class="user-empty-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </span>
        <h2><?= $totalSemua === 0 ? 'Riwayatmu masih kosong' : 'Transaksi tidak ditemukan' ?></h2>
        <p><?= $totalSemua === 0 ? 'Setelah meminjam loker, detail transaksi akan muncul di halaman ini.' : 'Coba ubah filter status atau kata kunci pencarian.' ?></p>
        <?php if ($totalSemua === 0): ?>
          <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/ketersediaan.php">Lihat Loker Tersedia</a>
        <?php else: ?>
          <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/user/riwayat.php">Tampilkan Semua Transaksi</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="borrower-history-table">
          <thead>
            <tr>
              <th>Nomor Transaksi</th>
              <th>Loker</th>
              <th>Tanggal Pinjam</th>
              <th>Tanggal Kembali</th>
              <th>Durasi</th>
              <th>Status</th>
              <th>QRIS</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($rows as $r):
            $aktif = in_array($r['Status_Peminjaman'], ['Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali'], true);
            $noTx = format_nomor_transaksi($r['id_peminjaman'], $r['Status_Peminjaman']);
            $isKembali = in_array($r['Status_Peminjaman'], ['Menunggu Kembali', 'Dikembalikan'], true);
            $durasi = $hitungDurasi($r['tanggal_peminjaman'], $r['tanggal_pengembalian'], $r['Status_Peminjaman']);
          ?>
            <tr>
              <td><span class="tx-pill <?= $isKembali ? 'is-kembali' : 'is-pinjam' ?>"><?= e($noTx) ?></span></td>
              <td>
                <span class="dash-loker-chip">
                  <span class="dash-loker-badge"><?= e($r['Nomer_loker']) ?></span>
                  <span>Loker <?= e($r['Nomer_loker']) ?></span>
                </span>
              </td>
              <td><span class="table-date"><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></span></td>
              <td><span class="table-date"><?= e(tgl_indo($r['tanggal_pengembalian'])) ?></span></td>
              <td><span class="duration-pill"><?= e($durasi) ?></span></td>
              <td><span class="badge badge-<?= e(class_badge_loker($r['Status_Peminjaman'])) ?>"><?= e($r['Status_Peminjaman']) ?></span></td>
              <td>
                <?php if ($aktif): ?>
                  <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/qris.php?id=<?= (int)$r['id_peminjaman'] ?>">Lihat QRIS</a>
                <?php else: ?>
                  <span class="history-no-qris"><?= $r['Status_Peminjaman'] === 'Dikembalikan' ? 'Selesai' : 'Nonaktif' ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
