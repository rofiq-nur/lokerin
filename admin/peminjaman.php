<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'kembalikan') {
    cek_csrf();
    $idPinjam = (int)($_POST['id_peminjaman'] ?? 0);

    $db->begin_transaction();
    try {
        $s = $db->prepare("SELECT Id_loker FROM peminjaman WHERE id_peminjaman = ? AND Status_Peminjaman = 'Dipinjam' FOR UPDATE");
        $s->bind_param('i', $idPinjam);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if (!$row) throw new RuntimeException('Data peminjaman tidak ditemukan atau sudah dikembalikan.');

        $today = date('Y-m-d');
        $idAdmin = (int)$_SESSION['id_admin'];
        $updP = $db->prepare("UPDATE peminjaman SET tanggal_pengembalian = ?, Status_Peminjaman = 'Dikembalikan', id_admin = ? WHERE id_peminjaman = ?");
        $updP->bind_param('sii', $today, $idAdmin, $idPinjam);
        $updP->execute();

        $idLoker = (int)$row['Id_loker'];
        $updL = $db->prepare("UPDATE loker SET Status_loker = 'Tersedia' WHERE Id_loker = ?");
        $updL->bind_param('i', $idLoker);
        $updL->execute();

        $db->commit();
        flash('success', 'Loker berhasil ditandai sudah dikembalikan.');
    } catch (RuntimeException $ex) {
        $db->rollback();
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        $db->rollback();
        flash('error', 'Terjadi kesalahan saat memproses pengembalian.');
    }
    redirect('/admin/peminjaman.php');
}

$q = trim($_GET['q'] ?? '');
$sql = "
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.Status_Peminjaman,
           l.Nomer_loker, u.Nama AS nama_peminjam, u.email, u.No_tlpn,
           a.Nama_admin
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    JOIN admin a ON a.id_admin = p.id_admin
    WHERE p.Status_Peminjaman = 'Dipinjam'
";
if ($q !== '') {
    $sql .= " AND (l.Nomer_loker LIKE ? OR u.Nama LIKE ? OR u.email LIKE ?)";
}
$sql .= " ORDER BY p.id_peminjaman DESC";

$stmt = $db->prepare($sql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param('sss', $like, $like, $like);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul = 'Data Peminjaman';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Data Peminjaman</h1>

<div class="filter-bar">
  <span class="muted">Menampilkan semua loker yang sedang dipinjam (<?= count($rows) ?> data).</span>
  <form method="get" class="search-form">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari loker / peminjam...">
    <button class="btn btn-outline btn-sm" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/peminjaman.php">Reset</a><?php endif; ?>
  </form>
</div>

<div class="card table-wrap">
  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>Nomor Loker</th>
        <th>Peminjam</th>
        <th>Kontak</th>
        <th>Tanggal Pinjam</th>
        <th>Admin</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="8" class="muted">Belum ada loker yang sedang dipinjam.</td></tr>
      <?php else: foreach ($rows as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= e($r['Nomer_loker']) ?></strong></td>
          <td><?= e($r['nama_peminjam']) ?></td>
          <td><?= e($r['No_tlpn']) ?><br><small class="muted"><?= e($r['email']) ?></small></td>
          <td><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></td>
          <td><?= e($r['Nama_admin']) ?></td>
          <td><span class="badge badge-dipinjam"><?= e($r['Status_Peminjaman']) ?></span></td>
          <td>
            <form method="post" data-confirm="Tandai loker <?= e($r['Nomer_loker']) ?> sudah dikembalikan?" data-confirm-title="Konfirmasi Pengembalian" data-confirm-ok="Kembalikan">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="kembalikan">
              <input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>">
              <button class="btn btn-primary btn-sm" type="submit">Kembalikan</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
