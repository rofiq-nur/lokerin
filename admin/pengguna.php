<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nama  = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telp  = trim($_POST['no_tlpn'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if ($nama === '' || $email === '' || $telp === '' || $pass === '') {
            flash('error', 'Semua kolom pengguna wajib diisi.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
        } elseif (!preg_match('/^[0-9+]{8,20}$/', $telp)) {
            flash('error', 'Nomor telepon harus 8-20 digit angka.');
        } elseif (strlen($pass) < 6) {
            flash('error', 'Password minimal 6 karakter.');
        } else {
            $cek = $db->prepare("SELECT 1 FROM peminjam WHERE email = ? LIMIT 1");
            $cek->bind_param('s', $email);
            $cek->execute();
            if ($cek->get_result()->num_rows > 0) {
                flash('error', 'Email sudah terdaftar.');
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $ins = $db->prepare("INSERT INTO peminjam (Nama, email, Password, No_tlpn) VALUES (?, ?, ?, ?)");
                $ins->bind_param('ssss', $nama, $email, $hash, $telp);
                $ins->execute();
                flash('success', 'Pengguna ' . $nama . ' berhasil ditambahkan (ID Peminjam #' . $db->insert_id . ').');
            }
        }
        redirect('/admin/pengguna.php');
    }

    if ($aksi === 'edit') {
        $idUser = (int)($_POST['id_peminjam'] ?? 0);
        $nama   = trim($_POST['nama'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $telp   = trim($_POST['no_tlpn'] ?? '');
        $pass   = $_POST['password'] ?? '';

        if ($idUser <= 0 || $nama === '' || $email === '' || $telp === '') {
            flash('error', 'Nama, email, dan nomor telepon wajib diisi.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
        } elseif (!preg_match('/^[0-9+]{8,20}$/', $telp)) {
            flash('error', 'Nomor telepon harus 8-20 digit angka.');
        } elseif ($pass !== '' && strlen($pass) < 6) {
            flash('error', 'Password baru minimal 6 karakter.');
        } else {
            $cek = $db->prepare("SELECT 1 FROM peminjam WHERE email = ? AND Id_Peminjam != ? LIMIT 1");
            $cek->bind_param('si', $email, $idUser);
            $cek->execute();
            if ($cek->get_result()->num_rows > 0) {
                flash('error', 'Email sudah digunakan oleh pengguna lain.');
            } else {
                if ($pass !== '') {
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $upd = $db->prepare("UPDATE peminjam SET Nama = ?, email = ?, No_tlpn = ?, Password = ? WHERE Id_Peminjam = ?");
                    $upd->bind_param('ssssi', $nama, $email, $telp, $hash, $idUser);
                } else {
                    $upd = $db->prepare("UPDATE peminjam SET Nama = ?, email = ?, No_tlpn = ? WHERE Id_Peminjam = ?");
                    $upd->bind_param('sssi', $nama, $email, $telp, $idUser);
                }
                $upd->execute();
                flash('success', 'Data pengguna #' . $idUser . ' berhasil diperbarui.');
            }
        }
        redirect('/admin/pengguna.php');
    }

    if ($aksi === 'hapus') {
        $idUser = (int)($_POST['id_peminjam'] ?? 0);
        $cek = $db->prepare("SELECT COUNT(*) FROM peminjaman WHERE Id_Peminjam = ?");
        $cek->bind_param('i', $idUser);
        $cek->execute();
        if ($cek->get_result()->fetch_row()[0] > 0) {
            flash('error', 'Pengguna tidak dapat dihapus karena memiliki riwayat peminjaman.');
        } else {
            $del = $db->prepare("DELETE FROM peminjam WHERE Id_Peminjam = ?");
            $del->bind_param('i', $idUser);
            $del->execute();
            flash('success', 'Pengguna berhasil dihapus.');
        }
        redirect('/admin/pengguna.php');
    }
}

$q = trim($_GET['q'] ?? '');
$sql = "
    SELECT u.Id_Peminjam, u.Nama, u.email, u.No_tlpn,
           SUM(CASE WHEN p.Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali') THEN 1 ELSE 0 END) AS jml_aktif,
           COUNT(p.id_peminjaman) AS jml_total
    FROM peminjam u
    LEFT JOIN peminjaman p ON p.Id_Peminjam = u.Id_Peminjam
";
if ($q !== '') {
    $sql .= " WHERE u.Nama LIKE ? OR u.email LIKE ? OR u.No_tlpn LIKE ? OR CAST(u.Id_Peminjam AS CHAR) = ?";
}
$sql .= " GROUP BY u.Id_Peminjam, u.Nama, u.email, u.No_tlpn ORDER BY u.Id_Peminjam ASC";

$stmt = $db->prepare($sql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param('ssss', $like, $like, $like, $q);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul = 'Data Pengguna';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Data Pengguna</h1>

<div class="card">
  <h3 style="margin:0 0 12px">Tambah Pengguna Baru</h3>
  <form method="post" class="inline-form">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="tambah">
    <input type="text" name="nama" maxlength="100" placeholder="Nama lengkap" required>
    <input type="email" name="email" maxlength="100" placeholder="Email" required>
    <input type="tel" name="no_tlpn" maxlength="20" placeholder="No. telepon" required>
    <input type="password" name="password" minlength="6" placeholder="Password (min. 6)" required>
    <button class="btn btn-primary btn-sm" type="submit">Tambah Pengguna</button>
  </form>
</div>

<div class="filter-bar">
  <span class="muted">Total pengguna terdaftar: <strong><?= count($users) ?></strong></span>
  <form method="get" class="search-form">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari ID, nama, atau email...">
    <button class="btn btn-outline btn-sm" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/pengguna.php">Reset</a><?php endif; ?>
  </form>
</div>

<div class="card table-wrap">
  <table>
    <thead>
      <tr>
        <th>ID Peminjam</th>
        <th>Edit Data Pengguna</th>
        <th>Transaksi</th>
        <th>Hapus</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$users): ?>
        <tr><td colspan="4" class="muted">Belum ada data pengguna.</td></tr>
      <?php else: foreach ($users as $u): ?>
        <tr>
          <td><strong>#<?= (int)$u['Id_Peminjam'] ?></strong></td>
          <td>
            <form method="post" class="inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="edit">
              <input type="hidden" name="id_peminjam" value="<?= (int)$u['Id_Peminjam'] ?>">
              <input type="text" name="nama" value="<?= e($u['Nama']) ?>" maxlength="100" required aria-label="Nama">
              <input type="email" name="email" value="<?= e($u['email']) ?>" maxlength="100" required aria-label="Email">
              <input type="tel" name="no_tlpn" value="<?= e($u['No_tlpn']) ?>" maxlength="20" required aria-label="No telepon" style="width:135px">
              <input type="password" name="password" minlength="6" placeholder="Password baru (opsional)" aria-label="Password baru" style="width:175px">
              <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
            </form>
          </td>
          <td>
            <span class="badge <?= (int)$u['jml_aktif'] > 0 ? 'badge-dipinjam' : 'badge-tersedia' ?>">
              <?= (int)$u['jml_aktif'] ?> aktif / <?= (int)$u['jml_total'] ?> total
            </span>
          </td>
          <td>
            <form method="post" data-confirm="Hapus pengguna <?= e($u['Nama']) ?>?" data-confirm-title="Konfirmasi Hapus" data-confirm-ok="Hapus">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id_peminjam" value="<?= (int)$u['Id_Peminjam'] ?>">
              <button class="btn btn-outline btn-sm" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
