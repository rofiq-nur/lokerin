<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['aksi'] ?? '', ['validasi_pinjam', 'kembalikan', 'batal'], true)) {
    cek_csrf();
    $aksi = $_POST['aksi'];
    $idPinjam = (int)($_POST['id_peminjaman'] ?? 0);

    $db->begin_transaction();
    try {
        $s = $db->prepare("SELECT Id_loker, Status_Peminjaman FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE");
        $s->bind_param('i', $idPinjam);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if (!$row) throw new RuntimeException('Data peminjaman tidak ditemukan.');

        $today = date('Y-m-d');
        $idAdmin = (int)$_SESSION['id_admin'];
        $idLoker = (int)$row['Id_loker'];

        if ($aksi === 'validasi_pinjam') {
            if ($row['Status_Peminjaman'] !== 'Menunggu Validasi') {
                throw new RuntimeException('Peminjaman ini tidak sedang menunggu validasi.');
            }
            $updP = $db->prepare("UPDATE peminjaman SET Status_Peminjaman = 'Dipinjam', tanggal_peminjaman = ?, id_admin = ? WHERE id_peminjaman = ?");
            $updP->bind_param('sii', $today, $idAdmin, $idPinjam);
            $updP->execute();

            $updL = $db->prepare("UPDATE loker SET Status_loker = 'Dipinjam' WHERE Id_loker = ?");
            $updL->bind_param('i', $idLoker);
            $updL->execute();

            $db->commit();
            flash('success', 'Peminjaman berhasil divalidasi. Loker kini berstatus Dipinjam.');
        } elseif ($aksi === 'batal') {
            if ($row['Status_Peminjaman'] !== 'Menunggu Validasi') {
                throw new RuntimeException('Hanya pengajuan yang belum divalidasi yang dapat dibatalkan.');
            }
            $updP = $db->prepare("UPDATE peminjaman SET Status_Peminjaman = 'Dibatalkan', id_admin = ? WHERE id_peminjaman = ?");
            $updP->bind_param('ii', $idAdmin, $idPinjam);
            $updP->execute();

            $updL = $db->prepare("UPDATE loker SET Status_loker = 'Tersedia' WHERE Id_loker = ?");
            $updL->bind_param('i', $idLoker);
            $updL->execute();

            $db->commit();
            flash('success', 'Pengajuan peminjaman dibatalkan. Loker kini berstatus Tersedia.');
        } else {
            if (!in_array($row['Status_Peminjaman'], ['Dipinjam', 'Menunggu Kembali'], true)) {
                throw new RuntimeException('Loker ini belum divalidasi atau sudah dikembalikan.');
            }
            $updP = $db->prepare("UPDATE peminjaman SET tanggal_pengembalian = ?, Status_Peminjaman = 'Dikembalikan', id_admin = ? WHERE id_peminjaman = ?");
            $updP->bind_param('sii', $today, $idAdmin, $idPinjam);
            $updP->execute();

            $updL = $db->prepare("UPDATE loker SET Status_loker = 'Tersedia' WHERE Id_loker = ?");
            $updL->bind_param('i', $idLoker);
            $updL->execute();

            $db->commit();
            flash('success', 'Pengembalian berhasil divalidasi. Loker kini berstatus Tersedia.');
        }
    } catch (RuntimeException $ex) {
        $db->rollback();
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        $db->rollback();
        flash('error', 'Terjadi kesalahan saat memproses data peminjaman.');
    }
    redirect('/admin/peminjaman.php');
}

$q = trim($_GET['q'] ?? '');
$sql = "
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.Status_Peminjaman,
           l.Nomer_loker, u.Id_Peminjam, u.Nama AS nama_peminjam, u.email, u.No_tlpn,
           a.Nama_admin
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    JOIN admin a ON a.id_admin = p.id_admin
    WHERE p.Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali')
";
if ($q !== '') {
    $sql .= " AND (l.Nomer_loker LIKE ? OR u.Nama LIKE ? OR u.email LIKE ? OR CAST(u.Id_Peminjam AS CHAR) = ?)";
}
$sql .= " ORDER BY p.id_peminjaman DESC";

$stmt = $db->prepare($sql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param('ssss', $like, $like, $like, $q);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul = 'Data Peminjaman';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Data Peminjaman</h1>

<div class="filter-bar">
  <span class="muted">Menampilkan peminjaman aktif &amp; menunggu validasi QRIS (<?= count($rows) ?> data).</span>
  <div class="inline-form">
    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/admin/validasi.php">Buka Scanner QRIS</a>
    <form method="get" class="search-form">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari loker / ID / nama...">
      <button class="btn btn-outline btn-sm" type="submit">Cari</button>
      <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/peminjaman.php">Reset</a><?php endif; ?>
    </form>
  </div>
</div>

<div class="card table-wrap">
  <table>
    <thead>
      <tr>
        <th>ID Peminjam</th>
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
        <tr><td colspan="8" class="muted">Belum ada loker yang dipinjam atau menunggu validasi.</td></tr>
      <?php else: foreach ($rows as $r):
        $st = $r['Status_Peminjaman'];
      ?>
        <tr>
          <td><strong>#<?= (int)$r['Id_Peminjam'] ?></strong></td>
          <td><strong><?= e($r['Nomer_loker']) ?></strong></td>
          <td><?= e($r['nama_peminjam']) ?></td>
          <td><?= e($r['No_tlpn']) ?><br><small class="muted"><?= e($r['email']) ?></small></td>
          <td><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></td>
          <td><?= e($r['Nama_admin']) ?></td>
          <td><span class="badge badge-<?= e(class_badge_loker($st)) ?>"><?= e($st) ?></span></td>
          <td>
            <?php if ($st === 'Menunggu Validasi'): ?>
              <div class="inline-form">
                <form method="post" data-confirm="Validasi peminjaman loker <?= e($r['Nomer_loker']) ?>?" data-confirm-title="Validasi Peminjaman" data-confirm-ok="Validasi">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="validasi_pinjam">
                  <input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>">
                  <button class="btn btn-primary btn-sm" type="submit">Validasi Dipinjam</button>
                </form>
                <form method="post" data-confirm="Batalkan pengajuan loker <?= e($r['Nomer_loker']) ?>?" data-confirm-title="Batalkan Pengajuan" data-confirm-ok="Batalkan">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="batal">
                  <input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>">
                  <button class="btn btn-outline btn-sm" type="submit">Batalkan</button>
                </form>
              </div>
            <?php else: ?>
              <form method="post" data-confirm="Tandai loker <?= e($r['Nomer_loker']) ?> sudah dikembalikan?" data-confirm-title="Konfirmasi Pengembalian" data-confirm-ok="Kembalikan">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="kembalikan">
                <input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>">
                <button class="btn btn-outline btn-sm" type="submit">Validasi Kembali</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
