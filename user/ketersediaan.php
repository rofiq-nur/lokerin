<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
$id = (int)$_SESSION['id_peminjam'];

$s = $db->prepare("SELECT p.id_peminjaman, p.Status_Peminjaman, l.Nomer_loker
                   FROM peminjaman p JOIN loker l ON l.Id_loker = p.Id_loker
                   WHERE p.Id_Peminjam = ? AND p.Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali')
                   LIMIT 1");
$s->bind_param('i', $id);
$s->execute();
$aktif = $s->get_result()->fetch_assoc();

$filter = $_GET['status'] ?? 'semua';
if (!in_array($filter, ['semua', 'tersedia', 'dipesan', 'dipinjam', 'diperbaiki'], true)) {
    $filter = 'semua';
}
$q = trim($_GET['q'] ?? '');

$where = [];
if ($filter === 'tersedia') {
    $where[] = "l.Status_loker = 'Tersedia'";
} elseif ($filter === 'dipesan') {
    $where[] = "l.Status_loker = 'Dipesan'";
} elseif ($filter === 'dipinjam') {
    $where[] = "l.Status_loker = 'Dipinjam'";
} elseif ($filter === 'diperbaiki') {
    $where[] = "l.Status_loker IN ('Diperbaiki', 'Rusak')";
}
if ($q !== '') {
    $where[] = "l.Nomer_loker LIKE ?";
}

$sql = "
    SELECT l.Id_loker, l.Nomer_loker, l.Status_loker,
           p.id_peminjaman, p.tanggal_peminjaman, p.Id_Peminjam,
           u.Nama AS nama_peminjam
    FROM loker l
    LEFT JOIN peminjaman p ON p.Id_loker = l.Id_loker AND p.Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali')
    LEFT JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
";
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY l.Nomer_loker";

$stmt = $db->prepare($sql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param('s', $like);
}
$stmt->execute();
$lokers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ringkasan = hitung_ringkasan_loker($db);
$qSearch = $q !== '' ? '&q=' . urlencode($q) : '';

$judul = 'Cek Ketersediaan Loker';
require __DIR__ . '/../includes/header.php';
?>
<div class="borrower-page">
<div class="page-hero-bar">
  <div>
    <span class="borrower-eyebrow">TEMUKAN LOKER</span>
    <h1>Cek Ketersediaan Loker</h1>
    <p class="page-hero-sub">Pilih loker yang sesuai dan lihat statusnya sebelum mengajukan peminjaman.</p>
  </div>
  <div class="page-hero-actions">
    <span class="borrower-avail-pill">
      <i aria-hidden="true"></i>
      <span><?= $ringkasan['tersedia'] ?> dari <?= $ringkasan['total'] ?> loker tersedia</span>
    </span>
  </div>
</div>

<?php if ($aktif): ?>
  <div class="user-active-notice">
    <span class="user-notice-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/></svg>
    </span>
    <div class="user-notice-copy">
      <strong>Kamu punya transaksi aktif</strong>
      <span>Loker <?= e($aktif['Nomer_loker']) ?> &middot;
        <span class="badge badge-<?= e(class_badge_loker($aktif['Status_Peminjaman'])) ?>"><?= e($aktif['Status_Peminjaman']) ?></span>
      </span>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/qris.php?id=<?= (int)$aktif['id_peminjaman'] ?>">Lihat QRIS Saya</a>
  </div>
<?php endif; ?>

<div class="mini-stats">
  <div class="mini-stat">
    <div><div class="mini-stat-label">Total Loker</div><div class="mini-stat-val"><?= $ringkasan['total'] ?></div><div class="mini-stat-sub">Unit di area loker</div></div>
    <span class="dash-stat-icon dash-ic-indigo" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div><div class="mini-stat-label">Siap Dipinjam</div><div class="mini-stat-val"><?= $ringkasan['tersedia'] ?></div><div class="mini-stat-sub">Loker tersedia saat ini</div></div>
    <span class="dash-stat-icon dash-ic-green" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div><div class="mini-stat-label">Sedang Dipinjam</div><div class="mini-stat-val"><?= $ringkasan['dipinjam'] ?></div><div class="mini-stat-sub"><?= $ringkasan['dipesan'] ?> loker menunggu validasi</div></div>
    <span class="dash-stat-icon dash-ic-blue" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div><div class="mini-stat-label">Dalam Perbaikan</div><div class="mini-stat-val"><?= $ringkasan['diperbaiki'] ?></div><div class="mini-stat-sub">Belum bisa digunakan</div></div>
    <span class="dash-stat-icon dash-ic-amber" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    </span>
  </div>
</div>

<div class="modern-toolbar borrower-toolbar">
  <div class="seg-tabs">
    <a class="seg-tab <?= $filter === 'semua' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=semua<?= $qSearch ?>">Semua <span class="seg-tab-count"><?= $ringkasan['total'] ?></span></a>
    <a class="seg-tab <?= $filter === 'tersedia' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=tersedia<?= $qSearch ?>">Tersedia <span class="seg-tab-count"><?= $ringkasan['tersedia'] ?></span></a>
    <a class="seg-tab <?= $filter === 'dipesan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=dipesan<?= $qSearch ?>">Dipesan <span class="seg-tab-count"><?= $ringkasan['dipesan'] ?></span></a>
    <a class="seg-tab <?= $filter === 'dipinjam' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=dipinjam<?= $qSearch ?>">Dipinjam <span class="seg-tab-count"><?= $ringkasan['dipinjam'] ?></span></a>
    <a class="seg-tab <?= $filter === 'diperbaiki' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=diperbaiki<?= $qSearch ?>">Perbaikan <span class="seg-tab-count"><?= $ringkasan['diperbaiki'] ?></span></a>
  </div>
  <form method="get" class="modern-search">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <div class="modern-search-box">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" id="searchLokerLive" name="q" value="<?= e($q) ?>" placeholder="Cari nomor loker (mis. A01)...">
    </div>
    <button class="btn btn-outline btn-sm" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/user/ketersediaan.php?status=<?= e($filter) ?>">Reset</a><?php endif; ?>
  </form>
</div>

<?php if (!$lokers): ?>
  <div class="user-empty-state">
    <span class="user-empty-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4M8 11h6"/></svg>
    </span>
    <h2>Loker tidak ditemukan</h2>
    <p>Coba ubah filter status atau kata kunci pencarian.</p>
    <?php if ($q !== '' || $filter !== 'semua'): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/user/ketersediaan.php">Tampilkan semua loker</a><?php endif; ?>
  </div>
<?php else: ?>
  <div class="unit-grid borrower-unit-grid" id="borrowerUnitGrid">
    <?php foreach ($lokers as $l): ?>
      <?= render_kartu_loker($l, [
          'mode' => 'user',
          'id_peminjam_login' => $id,
          'punya_aktif' => !empty($aktif),
      ]) ?>
    <?php endforeach; ?>
  </div>
  <div class="user-empty-state" id="liveSearchEmpty" style="display:none;margin-top:16px">
    <span class="user-empty-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4M8 11h6"/></svg>
    </span>
    <h2>Nomor loker tidak cocok</h2>
    <p>Ketik nomor loker lain atau hapus kata pencarian.</p>
  </div>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('searchLokerLive');
    var cards = document.querySelectorAll('[data-loker-card]');
    var emptyEl = document.getElementById('liveSearchEmpty');
    if (!input || !cards.length) return;
    input.addEventListener('input', function () {
      var term = input.value.trim().toLowerCase();
      var shown = 0;
      cards.forEach(function (card) {
        var nomor = (card.dataset.nomor || '').toLowerCase();
        var match = term === '' || nomor.indexOf(term) !== -1;
        card.style.display = match ? '' : 'none';
        if (match) shown++;
      });
      if (emptyEl) emptyEl.style.display = shown === 0 ? 'grid' : 'none';
    });
  });
  </script>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
