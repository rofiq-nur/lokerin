<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
$id = (int)$_SESSION['id_peminjam'];

$s = $db->prepare("SELECT p.id_peminjaman, l.Nomer_loker
                   FROM peminjaman p JOIN loker l ON l.Id_loker = p.Id_loker
                   WHERE p.Id_Peminjam = ? AND p.Status_Peminjaman = 'Dipinjam'
                   LIMIT 1");
$s->bind_param('i', $id);
$s->execute();
$aktif = $s->get_result()->fetch_assoc();

$filter = $_GET['status'] ?? 'semua';
if (!in_array($filter, ['semua', 'tersedia', 'dipinjam', 'diperbaiki'], true)) {
    $filter = 'semua';
}

$sql = "SELECT Id_loker, Nomer_loker, Status_loker FROM loker";
if ($filter === 'tersedia') {
    $sql .= " WHERE Status_loker = 'Tersedia'";
} elseif ($filter === 'dipinjam') {
    $sql .= " WHERE Status_loker = 'Dipinjam'";
} elseif ($filter === 'diperbaiki') {
    $sql .= " WHERE Status_loker IN ('Diperbaiki', 'Rusak')";
}
$sql .= " ORDER BY Nomer_loker";
$lokers = $db->query($sql)->fetch_all(MYSQLI_ASSOC);

$ringkasan = hitung_ringkasan_loker($db);

$judul = 'Cek Ketersediaan Loker';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Cek Ketersediaan Loker</h1>

<?php if ($aktif): ?>
  <div class="card row-between">
    <span>Kamu sedang meminjam <strong>Loker <?= e($aktif['Nomer_loker']) ?></strong>. Kembalikan dulu untuk meminjam loker lain.</span>
    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/user/dashboard.php">Ke Dashboard</a>
  </div>
<?php endif; ?>

<div class="filter-bar">
  <div class="filter-tabs">
    <a class="filter-tab <?= $filter === 'semua' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=semua">Semua (<?= $ringkasan['total'] ?>)</a>
    <a class="filter-tab <?= $filter === 'tersedia' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=tersedia">Tersedia (<?= $ringkasan['tersedia'] ?>)</a>
    <a class="filter-tab <?= $filter === 'dipinjam' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=dipinjam">Dipinjam (<?= $ringkasan['dipinjam'] ?>)</a>
    <a class="filter-tab <?= $filter === 'diperbaiki' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/ketersediaan.php?status=diperbaiki">Diperbaiki (<?= $ringkasan['diperbaiki'] ?>)</a>
  </div>
</div>

<?php if (!$lokers): ?>
  <div class="card muted">Tidak ada loker untuk status ini.</div>
<?php else: ?>
  <div class="grid grid-4">
    <?php foreach ($lokers as $l):
      $label = label_status_loker($l['Status_loker']);
      $badge = class_badge_loker($l['Status_loker']);
    ?>
      <div class="card loker">
        <div class="loker-no"><?= e($l['Nomer_loker']) ?></div>
        <span class="badge badge-<?= e($badge) ?>"><?= e($label) ?></span>
        <?php if ($l['Status_loker'] === 'Tersedia' && !$aktif): ?>
          <form method="post" action="<?= BASE_URL ?>/user/pinjam.php" data-confirm="Pinjam loker <?= e($l['Nomer_loker']) ?>?">
            <?= csrf_field() ?>
            <input type="hidden" name="id_loker" value="<?= (int)$l['Id_loker'] ?>">
            <button class="btn btn-primary btn-sm btn-block" type="submit">Pinjam Loker</button>
          </form>
        <?php elseif ($l['Status_loker'] === 'Tersedia'): ?>
          <small class="muted">Tersedia (kembalikan loker aktif dulu)</small>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
