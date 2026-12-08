<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

$idAdminLogin = (int)$_SESSION['id_admin'];
$roleFilter = $_GET['role'] ?? 'semua';
if (!in_array($roleFilter, ['semua', 'pengguna', 'admin'], true)) {
    $roleFilter = 'semua';
}
$q = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $peran = ($_POST['peran'] ?? 'pengguna') === 'admin' ? 'admin' : 'pengguna';

    if ($aksi === 'tambah') {
        $nama  = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telp  = trim($_POST['no_tlpn'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if ($nama === '' || $email === '' || $telp === '' || $pass === '') {
            flash('error', 'Semua kolom wajib diisi.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
        } elseif (!preg_match('/^[0-9+]{8,20}$/', $telp)) {
            flash('error', 'Nomor telepon harus 8-20 digit angka.');
        } elseif (strlen($pass) < 6) {
            flash('error', 'Password minimal 6 karakter.');
        } else {
            $cekU = $db->prepare("SELECT 1 FROM peminjam WHERE email = ? LIMIT 1");
            $cekU->bind_param('s', $email);
            $cekU->execute();
            $adaDiUser = $cekU->get_result()->num_rows > 0;

            $cekA = $db->prepare("SELECT 1 FROM admin WHERE Email = ? LIMIT 1");
            $cekA->bind_param('s', $email);
            $cekA->execute();
            $adaDiAdmin = $cekA->get_result()->num_rows > 0;

            if ($adaDiUser || $adaDiAdmin) {
                flash('error', 'Email sudah terdaftar di sistem.');
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                if ($peran === 'admin') {
                    $ins = $db->prepare("INSERT INTO admin (Nama_admin, Email, Password, No_tlpn) VALUES (?, ?, ?, ?)");
                    $ins->bind_param('ssss', $nama, $email, $hash, $telp);
                    $ins->execute();
                    flash('success', 'Admin baru "' . $nama . '" berhasil ditambahkan.');
                } else {
                    $ins = $db->prepare("INSERT INTO peminjam (Nama, email, Password, No_tlpn) VALUES (?, ?, ?, ?)");
                    $ins->bind_param('ssss', $nama, $email, $hash, $telp);
                    $ins->execute();
                    flash('success', 'Pengguna baru "' . $nama . '" berhasil ditambahkan.');
                }
            }
        }
        redirect('/admin/pengguna.php' . ($roleFilter !== 'semua' ? '?role=' . $roleFilter : ''));
    }

    if ($aksi === 'edit') {
        $idAkun = (int)($_POST['id_akun'] ?? 0);
        $nama   = trim($_POST['nama'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $telp   = trim($_POST['no_tlpn'] ?? '');
        $pass   = $_POST['password'] ?? '';

        if ($idAkun <= 0 || $nama === '' || $email === '' || $telp === '') {
            flash('error', 'Nama, email, dan nomor telepon wajib diisi.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
        } elseif (!preg_match('/^[0-9+]{8,20}$/', $telp)) {
            flash('error', 'Nomor telepon harus 8-20 digit angka.');
        } elseif ($pass !== '' && strlen($pass) < 6) {
            flash('error', 'Password baru minimal 6 karakter.');
        } else {
            if ($peran === 'admin') {
                $cekU = $db->prepare("SELECT 1 FROM peminjam WHERE email = ? LIMIT 1");
                $cekU->bind_param('s', $email);
                $cekU->execute();
                $cekA = $db->prepare("SELECT 1 FROM admin WHERE Email = ? AND id_admin != ? LIMIT 1");
                $cekA->bind_param('si', $email, $idAkun);
                $cekA->execute();
            } else {
                $cekU = $db->prepare("SELECT 1 FROM peminjam WHERE email = ? AND Id_Peminjam != ? LIMIT 1");
                $cekU->bind_param('si', $email, $idAkun);
                $cekU->execute();
                $cekA = $db->prepare("SELECT 1 FROM admin WHERE Email = ? LIMIT 1");
                $cekA->bind_param('s', $email);
                $cekA->execute();
            }

            if ($cekU->get_result()->num_rows > 0 || $cekA->get_result()->num_rows > 0) {
                flash('error', 'Email sudah digunakan oleh akun lain.');
            } else {
                if ($peran === 'admin') {
                    if ($pass !== '') {
                        $hash = password_hash($pass, PASSWORD_DEFAULT);
                        $upd = $db->prepare("UPDATE admin SET Nama_admin = ?, Email = ?, No_tlpn = ?, Password = ? WHERE id_admin = ?");
                        $upd->bind_param('ssssi', $nama, $email, $telp, $hash, $idAkun);
                    } else {
                        $upd = $db->prepare("UPDATE admin SET Nama_admin = ?, Email = ?, No_tlpn = ? WHERE id_admin = ?");
                        $upd->bind_param('sssi', $nama, $email, $telp, $idAkun);
                    }
                    $upd->execute();
                    if ($idAkun === $idAdminLogin) {
                        $_SESSION['nama_admin'] = $nama;
                    }
                    flash('success', 'Data admin "' . $nama . '" berhasil diperbarui.');
                } else {
                    if ($pass !== '') {
                        $hash = password_hash($pass, PASSWORD_DEFAULT);
                        $upd = $db->prepare("UPDATE peminjam SET Nama = ?, email = ?, No_tlpn = ?, Password = ? WHERE Id_Peminjam = ?");
                        $upd->bind_param('ssssi', $nama, $email, $telp, $hash, $idAkun);
                    } else {
                        $upd = $db->prepare("UPDATE peminjam SET Nama = ?, email = ?, No_tlpn = ? WHERE Id_Peminjam = ?");
                        $upd->bind_param('sssi', $nama, $email, $telp, $idAkun);
                    }
                    $upd->execute();
                    flash('success', 'Data pengguna "' . $nama . '" berhasil diperbarui.');
                }
            }
        }
        redirect('/admin/pengguna.php' . ($roleFilter !== 'semua' ? '?role=' . $roleFilter : ''));
    }

    if ($aksi === 'hapus') {
        $idAkun = (int)($_POST['id_akun'] ?? 0);
        if ($peran === 'admin') {
            if ($idAkun === $idAdminLogin) {
                flash('error', 'Akun admin yang sedang login tidak dapat dihapus.');
            } else {
                $cek = $db->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_admin = ?");
                $cek->bind_param('i', $idAkun);
                $cek->execute();
                if ($cek->get_result()->fetch_row()[0] > 0) {
                    flash('error', 'Admin tidak dapat dihapus karena memiliki riwayat validasi transaksi.');
                } else {
                    $del = $db->prepare("DELETE FROM admin WHERE id_admin = ?");
                    $del->bind_param('i', $idAkun);
                    $del->execute();
                    flash('success', 'Akun admin berhasil dihapus.');
                }
            }
        } else {
            $cek = $db->prepare("SELECT COUNT(*) FROM peminjaman WHERE Id_Peminjam = ?");
            $cek->bind_param('i', $idAkun);
            $cek->execute();
            if ($cek->get_result()->fetch_row()[0] > 0) {
                flash('error', 'Pengguna tidak dapat dihapus karena memiliki riwayat peminjaman.');
            } else {
                $del = $db->prepare("DELETE FROM peminjam WHERE Id_Peminjam = ?");
                $del->bind_param('i', $idAkun);
                $del->execute();
                flash('success', 'Pengguna berhasil dihapus.');
            }
        }
        redirect('/admin/pengguna.php' . ($roleFilter !== 'semua' ? '?role=' . $roleFilter : ''));
    }
}

// Ringkasan statistik keseluruhan
$statUser = $db->query("
    SELECT COUNT(*) AS jml_user,
           (SELECT COUNT(DISTINCT Id_Peminjam) FROM peminjaman WHERE Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali')) AS jml_aktif
    FROM peminjam
")->fetch_assoc();
$statAdmin = $db->query("SELECT COUNT(*) AS jml_admin FROM admin")->fetch_assoc();

$totalUser = (int)($statUser['jml_user'] ?? 0);
$totalAdmin = (int)($statAdmin['jml_admin'] ?? 0);
$totalSemua = $totalUser + $totalAdmin;
$userAktifPinjam = (int)($statUser['jml_aktif'] ?? 0);

// Ambil data pengguna
$users = [];
if ($roleFilter === 'semua' || $roleFilter === 'pengguna') {
    $sqlU = "
        SELECT u.Id_Peminjam AS id_akun, u.Nama AS nama, u.email, u.No_tlpn AS no_tlpn,
               'pengguna' AS peran,
               SUM(CASE WHEN p.Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali') THEN 1 ELSE 0 END) AS jml_aktif,
               COUNT(p.id_peminjaman) AS jml_total
        FROM peminjam u
        LEFT JOIN peminjaman p ON p.Id_Peminjam = u.Id_Peminjam
    ";
    if ($q !== '') {
        $sqlU .= " WHERE u.Nama LIKE ? OR u.email LIKE ? OR u.No_tlpn LIKE ? OR CAST(u.Id_Peminjam AS CHAR) = ?";
    }
    $sqlU .= " GROUP BY u.Id_Peminjam, u.Nama, u.email, u.No_tlpn ORDER BY u.Id_Peminjam ASC";

    $stU = $db->prepare($sqlU);
    if ($q !== '') {
        $like = '%' . $q . '%';
        $stU->bind_param('ssss', $like, $like, $like, $q);
    }
    $stU->execute();
    $users = $stU->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Ambil data admin
$admins = [];
if ($roleFilter === 'semua' || $roleFilter === 'admin') {
    $sqlA = "
        SELECT a.id_admin AS id_akun, a.Nama_admin AS nama, a.Email AS email, a.No_tlpn AS no_tlpn,
               'admin' AS peran,
               0 AS jml_aktif,
               COUNT(p.id_peminjaman) AS jml_total
        FROM admin a
        LEFT JOIN peminjaman p ON p.id_admin = a.id_admin
    ";
    if ($q !== '') {
        $sqlA .= " WHERE a.Nama_admin LIKE ? OR a.Email LIKE ? OR a.No_tlpn LIKE ? OR CAST(a.id_admin AS CHAR) = ?";
    }
    $sqlA .= " GROUP BY a.id_admin, a.Nama_admin, a.Email, a.No_tlpn ORDER BY a.id_admin ASC";

    $stA = $db->prepare($sqlA);
    if ($q !== '') {
        $like = '%' . $q . '%';
        $stA->bind_param('ssss', $like, $like, $like, $q);
    }
    $stA->execute();
    $admins = $stA->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Gabungkan untuk ditampilkan sesuai urutan peran (Admin dulu lalu Pengguna)
$akunList = array_merge($admins, $users);

$judul = 'Data Pengguna & Admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="admin-page">
<div class="page-hero-bar">
  <div>
    <span class="admin-eyebrow">MANAJEMEN AKUN</span>
    <h1>Data Pengguna &amp; Admin</h1>
    <p class="page-hero-sub">Pantau aktivitas peminjam dan kelola akun pengelola loker dalam satu tempat.</p>
  </div>
  <div class="page-hero-actions">
    <button type="button" class="btn-indigo" id="btnOpenAddAkun">
      <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      <span>Tambah Pengguna / Admin</span>
    </button>
  </div>
</div>

<div class="mini-stats">
  <div class="mini-stat">
    <div>
      <div class="mini-stat-label">Total Akun</div>
      <div class="mini-stat-val"><?= $totalSemua ?></div>
      <div class="mini-stat-sub">Pengguna &amp; admin aktif</div>
    </div>
    <span class="dash-stat-icon dash-ic-indigo" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div>
      <div class="mini-stat-label">Pengguna (Peminjam)</div>
      <div class="mini-stat-val"><?= $totalUser ?></div>
      <div class="mini-stat-sub">Akun peminjam loker</div>
    </div>
    <span class="dash-stat-icon dash-ic-blue" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div>
      <div class="mini-stat-label">Admin Pengelola</div>
      <div class="mini-stat-val"><?= $totalAdmin ?></div>
      <div class="mini-stat-sub">Validator loker &amp; kunci</div>
    </div>
    <span class="dash-stat-icon dash-ic-amber" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div>
      <div class="mini-stat-label">Sedang Meminjam</div>
      <div class="mini-stat-val"><?= $userAktifPinjam ?></div>
      <div class="mini-stat-sub">Pengguna dengan transaksi aktif</div>
    </div>
    <span class="dash-stat-icon dash-ic-green" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    </span>
  </div>
</div>

<div class="modern-toolbar">
  <div class="seg-tabs">
    <a class="seg-tab <?= $roleFilter === 'semua' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/pengguna.php?role=semua<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">Semua <span class="seg-tab-count"><?= $totalSemua ?></span></a>
    <a class="seg-tab <?= $roleFilter === 'pengguna' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/pengguna.php?role=pengguna<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">Pengguna <span class="seg-tab-count"><?= $totalUser ?></span></a>
    <a class="seg-tab <?= $roleFilter === 'admin' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/pengguna.php?role=admin<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">Admin <span class="seg-tab-count"><?= $totalAdmin ?></span></a>
  </div>
  <form method="get" class="modern-search">
    <?php if ($roleFilter !== 'semua'): ?>
      <input type="hidden" name="role" value="<?= e($roleFilter) ?>">
    <?php endif; ?>
    <div class="modern-search-box">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, no. telp...">
    </div>
    <button class="btn btn-outline btn-sm" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/pengguna.php<?= $roleFilter !== 'semua' ? '?role=' . urlencode($roleFilter) : '' ?>">Reset</a><?php endif; ?>
  </form>
</div>

<div class="modern-panel">
  <div class="modern-panel-head">
    <h2>Daftar Akun Terdaftar</h2>
    <span class="modern-panel-sub">Menampilkan <?= count($akunList) ?> akun</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Akun</th>
          <th>Peran</th>
          <th>Kontak</th>
          <th>Aktivitas</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$akunList): ?>
          <tr><td colspan="5" class="muted">Tidak ada data akun yang cocok.</td></tr>
        <?php else: foreach ($akunList as $u):
          $isAdminRow = $u['peran'] === 'admin';
          $inisial = strtoupper(substr(trim($u['nama']) ?: 'U', 0, 1));
          $isSelf = $isAdminRow && ((int)$u['id_akun'] === $idAdminLogin);
        ?>
          <tr>
            <td>
              <div class="dash-user-chip">
                <span class="dash-user-dot <?= $isAdminRow ? 'is-admin' : 'is-user' ?>"><?= e($inisial) ?></span>
                <div>
                  <div style="font-weight:700;color:#0f172a">
                    <?= e($u['nama']) ?>
                    <?php if ($isSelf): ?><small class="muted" style="font-weight:600">(Akun Saya)</small><?php endif; ?>
                  </div>
                  <small class="muted"><?= $isAdminRow ? 'Admin #' . (int)$u['id_akun'] : 'Pengguna #' . (int)$u['id_akun'] ?></small>
                </div>
              </div>
            </td>
            <td>
              <span class="role-badge <?= $isAdminRow ? 'is-admin' : 'is-user' ?>">
                <?= $isAdminRow ? 'Admin' : 'Pengguna' ?>
              </span>
            </td>
            <td>
              <div style="font-weight:500;color:#1e293b"><?= e($u['email']) ?></div>
              <small class="muted"><?= e($u['no_tlpn']) ?></small>
            </td>
            <td>
              <?php if ($isAdminRow): ?>
                <span class="badge badge-menunggu"><?= (int)$u['jml_total'] ?> transaksi ditangani</span>
              <?php else: ?>
                <span class="badge <?= (int)$u['jml_aktif'] > 0 ? 'badge-dipinjam' : 'badge-tersedia' ?>">
                  <?= (int)$u['jml_aktif'] ?> aktif / <?= (int)$u['jml_total'] ?> total
                </span>
              <?php endif; ?>
            </td>
            <td>
              <div class="inline-form">
                <button
                  type="button"
                  class="btn-soft"
                  data-edit-akun
                  data-peran="<?= e($u['peran']) ?>"
                  data-id="<?= (int)$u['id_akun'] ?>"
                  data-nama="<?= e($u['nama']) ?>"
                  data-email="<?= e($u['email']) ?>"
                  data-telp="<?= e($u['no_tlpn']) ?>"
                >Edit</button>
                <?php if (!$isSelf): ?>
                  <form method="post" action="<?= BASE_URL ?>/admin/pengguna.php<?= $roleFilter !== 'semua' ? '?role=' . urlencode($roleFilter) : '' ?>" data-confirm="Hapus <?= $isAdminRow ? 'admin' : 'pengguna' ?> <?= e($u['nama']) ?>?" data-confirm-title="Konfirmasi Hapus Akun" data-confirm-ok="Hapus">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="peran" value="<?= e($u['peran']) ?>">
                    <input type="hidden" name="id_akun" value="<?= (int)$u['id_akun'] ?>">
                    <button class="btn-danger-soft" type="submit">Hapus</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
</div>

<!-- Modal Tambah Pengguna / Admin -->
<div class="admin-modal-backdrop" id="modalAddAkun">
  <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="addAkunTitle">
    <div class="admin-modal-head">
      <h3 id="addAkunTitle">Tambah Pengguna / Admin</h3>
      <button type="button" class="admin-modal-close" data-close-modal="modalAddAkun" aria-label="Tutup">&times;</button>
    </div>
    <div class="admin-modal-body">
      <form method="post" action="<?= BASE_URL ?>/admin/pengguna.php<?= $roleFilter !== 'semua' ? '?role=' . urlencode($roleFilter) : '' ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="tambah">
        <label for="addPeran">Jenis Akun</label>
        <select id="addPeran" name="peran">
          <option value="pengguna" <?= $roleFilter === 'admin' ? '' : 'selected' ?>>Pengguna (Peminjam Loker)</option>
          <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin (Pengelola &amp; Validator)</option>
        </select>
        <label for="addNama">Nama Lengkap</label>
        <input id="addNama" type="text" name="nama" maxlength="100" placeholder="Contoh: Budi Santoso" required>
        <label for="addEmail">Email</label>
        <input id="addEmail" type="email" name="email" maxlength="100" placeholder="nama@email.com" required>
        <label for="addTelp">No. Telepon</label>
        <input id="addTelp" type="tel" name="no_tlpn" maxlength="20" placeholder="08xxxxxxxxxx" required>
        <label for="addPass">Password</label>
        <input id="addPass" type="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
        <div class="admin-modal-foot">
          <button type="button" class="btn btn-outline btn-sm" data-close-modal="modalAddAkun">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">Simpan Akun</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Pengguna / Admin -->
<div class="admin-modal-backdrop" id="modalEditAkun">
  <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="editAkunTitle">
    <div class="admin-modal-head">
      <h3 id="editAkunTitle">Edit Akun</h3>
      <button type="button" class="admin-modal-close" data-close-modal="modalEditAkun" aria-label="Tutup">&times;</button>
    </div>
    <div class="admin-modal-body">
      <form method="post" action="<?= BASE_URL ?>/admin/pengguna.php<?= $roleFilter !== 'semua' ? '?role=' . urlencode($roleFilter) : '' ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="edit">
        <input type="hidden" name="peran" id="editPeran">
        <input type="hidden" name="id_akun" id="editIdAkun">
        <label for="editNama">Nama Lengkap</label>
        <input id="editNama" type="text" name="nama" maxlength="100" required>
        <label for="editEmail">Email</label>
        <input id="editEmail" type="email" name="email" maxlength="100" required>
        <label for="editTelp">No. Telepon</label>
        <input id="editTelp" type="tel" name="no_tlpn" maxlength="20" required>
        <label for="editPass">Password Baru (opsional)</label>
        <input id="editPass" type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak diubah">
        <div class="admin-modal-foot">
          <button type="button" class="btn btn-outline btn-sm" data-close-modal="modalEditAkun">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var addModal = document.getElementById('modalAddAkun');
  var editModal = document.getElementById('modalEditAkun');

  function openModal(m) { if (m) m.classList.add('open'); }
  function closeModal(m) { if (m) m.classList.remove('open'); }

  document.getElementById('btnOpenAddAkun').addEventListener('click', function () {
    openModal(addModal);
  });

  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      closeModal(document.getElementById(btn.dataset.closeModal));
    });
  });

  [addModal, editModal].forEach(function (m) {
    m.addEventListener('click', function (e) {
      if (e.target === m) closeModal(m);
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeModal(addModal);
      closeModal(editModal);
    }
  });

  document.querySelectorAll('[data-edit-akun]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var peran = btn.dataset.peran || 'pengguna';
      document.getElementById('editAkunTitle').textContent = peran === 'admin' ? 'Edit Data Admin' : 'Edit Data Pengguna';
      document.getElementById('editPeran').value = peran;
      document.getElementById('editIdAkun').value = btn.dataset.id || '';
      document.getElementById('editNama').value = btn.dataset.nama || '';
      document.getElementById('editEmail').value = btn.dataset.email || '';
      document.getElementById('editTelp').value = btn.dataset.telp || '';
      document.getElementById('editPass').value = '';
      openModal(editModal);
    });
  });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
