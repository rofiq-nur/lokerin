<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

$q = trim($_GET['q'] ?? '');
$sql = "
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengembalian, p.Status_Peminjaman,
           l.Nomer_loker, u.Id_Peminjam, u.Nama AS nama_peminjam, u.email, u.No_tlpn,
           a.Nama_admin
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    JOIN admin a ON a.id_admin = p.id_admin
    WHERE p.Status_Peminjaman = 'Dikembalikan'
";
if ($q !== '') {
    $sql .= " AND (l.Nomer_loker LIKE ? OR u.Nama LIKE ? OR u.email LIKE ? OR CAST(u.Id_Peminjam AS CHAR) = ?)";
}
$sql .= " ORDER BY p.tanggal_pengembalian DESC, p.id_peminjaman DESC";

$stmt = $db->prepare($sql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param('ssss', $like, $like, $like, $q);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul = 'Data Pengembalian';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Data Pengembalian</h1>

<div class="filter-bar">
  <span class="muted">Menampilkan semua loker yang sudah dikembalikan (<?= count($rows) ?> data).</span>
  <form method="get" class="search-form">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari loker / ID / peminjam...">
    <button class="btn btn-outline btn-sm" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/pengembalian.php">Reset</a><?php endif; ?>
  </form>
</div>

<div class="card table-wrap">
  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>ID Peminjam</th>
        <th>Nomor Loker</th>
        <th>Peminjam</th>
        <th>Kontak</th>
        <th>Tanggal Pinjam</th>
        <th>Tanggal Kembali</th>
        <th>Admin</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="9" class="muted">Belum ada data pengembalian loker.</td></tr>
      <?php else: foreach ($rows as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong>#<?= (int)$r['Id_Peminjam'] ?></strong></td>
          <td><strong><?= e($r['Nomer_loker']) ?></strong></td>
          <td><?= e($r['nama_peminjam']) ?></td>
          <td><?= e($r['No_tlpn']) ?><br><small class="muted"><?= e($r['email']) ?></small></td>
          <td><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></td>
          <td><?= e(tgl_indo($r['tanggal_pengembalian'])) ?></td>
          <td><?= e($r['Nama_admin']) ?></td>
          <td><span class="badge badge-dikembalikan"><?= e($r['Status_Peminjaman']) ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
