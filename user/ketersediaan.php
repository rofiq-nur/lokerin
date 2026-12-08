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

$judul = 'Cek Ketersediaan Loker';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Cek Ketersediaan Loker</h1>

<?php if ($aktif): ?>
  <div class="card row-between">
    <span>
      Kamu memiliki transaksi aktif pada <strong>Loker <?= e($aktif['Nomer_loker']) ?></strong>
      (<span class="badge badge-<?= e(class_badge_loker($aktif['Status_Peminjaman'])) ?>"><?= e($aktif['Status_Peminjaman']) ?></span>).
    </span>
    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/qris.php?id=<?= (int)$aktif['id_peminjaman'] ?>">Lihat QRIS Saya</a>
  </div>
<?php endif; ?>

<div class="filter-bar">
  <div class="filter-tabs">
    <a class="filter-tab <?= $filter === 'semua' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=semua">Semua (<?= $ringkasan['total'] ?>)</a>
    <a class="filter-tab <?= $filter === 'tersedia' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=tersedia">Tersedia (<?= $ringkasan['tersedia'] ?>)</a>
    <a class="filter-tab <?= $filter === 'dipesan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=dipesan">Dipesan (<?= $ringkasan['dipesan'] ?>)</a>
    <a class="filter-tab <?= $filter === 'dipinjam' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=dipinjam">Dipinjam (<?= $ringkasan['dipinjam'] ?>)</a>
    <a class="filter-tab <?= $filter === 'diperbaiki' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=diperbaiki">Diperbaiki (<?= $ringkasan['diperbaiki'] ?>)</a>
  </div>
</div>

<?php if (!$lokers): ?>
  <div class="card muted">Tidak ada loker untuk filter ini.</div>
<?php else: ?>
  <div class="unit-grid">
    <?php foreach ($lokers as $l): ?>
      <?= render_kartu_loker($l, [
          'mode' => 'user',
          'id_peminjam_login' => $id,
          'punya_aktif' => !empty($aktif),
      ]) ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
