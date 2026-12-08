<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

$statusValid = ['Tersedia', 'Dipesan', 'Dipinjam', 'Diperbaiki'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'edit') {
        $idLoker = (int)($_POST['id_loker'] ?? 0);
        $nomor   = strtoupper(trim($_POST['nomer_loker'] ?? ''));
        $status  = $_POST['status_loker'] ?? '';

        if ($idLoker <= 0 || $nomor === '' || strlen($nomor) > 10) {
            flash('error', 'Nomor loker wajib diisi (maksimal 10 karakter).');
        } elseif (!in_array($status, $statusValid, true)) {
            flash('error', 'Status loker tidak valid.');
        } else {
            $db->begin_transaction();
            try {
                $cek = $db->prepare("SELECT Id_loker FROM loker WHERE Nomer_loker = ? AND Id_loker != ? LIMIT 1");
                $cek->bind_param('si', $nomor, $idLoker);
                $cek->execute();
                if ($cek->get_result()->num_rows > 0) {
                    throw new RuntimeException('Nomor loker "' . $nomor . '" sudah digunakan.');
                }

                $upd = $db->prepare("UPDATE loker SET Nomer_loker = ?, Status_loker = ? WHERE Id_loker = ?");
                $upd->bind_param('ssi', $nomor, $status, $idLoker);
                $upd->execute();

                $catatan = '';
                // Jika status diubah menjadi Tersedia atau Diperbaiki, tutup transaksi aktif pada loker ini
                if ($status === 'Tersedia' || $status === 'Diperbaiki') {
                    $today = date('Y-m-d');
                    $idAdmin = (int)$_SESSION['id_admin'];
                    $close = $db->prepare("UPDATE peminjaman SET Status_Peminjaman = 'Dikembalikan', tanggal_pengembalian = ?, id_admin = ? WHERE Id_loker = ? AND Status_Peminjaman IN ('Dipinjam', 'Menunggu Kembali')");
                    $close->bind_param('sii', $today, $idAdmin, $idLoker);
                    $close->execute();

                    $cancel = $db->prepare("UPDATE peminjaman SET Status_Peminjaman = 'Dibatalkan', id_admin = ? WHERE Id_loker = ? AND Status_Peminjaman = 'Menunggu Validasi'");
                    $cancel->bind_param('ii', $idAdmin, $idLoker);
                    $cancel->execute();

                    if ($close->affected_rows > 0 || $cancel->affected_rows > 0) {
                        $catatan = ' Transaksi aktif pada loker ini otomatis diperbarui.';
                    }
                }

                $db->commit();
                flash('success', 'Data loker ' . $nomor . ' berhasil diperbarui menjadi ' . $status . '.' . $catatan);
            } catch (RuntimeException $ex) {
                $db->rollback();
                flash('error', $ex->getMessage());
            } catch (Throwable $ex) {
                $db->rollback();
                flash('error', 'Gagal memperbarui data loker.');
            }
        }
        redirect('/admin/loker.php' . (isset($_POST['filter']) && $_POST['filter'] !== '' ? '?status=' . urlencode($_POST['filter']) : ''));
    }

    if ($aksi === 'tambah') {
        $nomor  = strtoupper(trim($_POST['nomer_loker'] ?? ''));
        $status = $_POST['status_loker'] ?? 'Tersedia';

        if ($nomor === '' || strlen($nomor) > 10) {
            flash('error', 'Nomor loker wajib diisi (maksimal 10 karakter).');
        } elseif (!in_array($status, $statusValid, true)) {
            flash('error', 'Status loker tidak valid.');
        } else {
            $cek = $db->prepare("SELECT Id_loker FROM loker WHERE Nomer_loker = ? LIMIT 1");
            $cek->bind_param('s', $nomor);
            $cek->execute();
            if ($cek->get_result()->num_rows > 0) {
                flash('error', 'Nomor loker "' . $nomor . '" sudah ada.');
            } else {
                $ins = $db->prepare("INSERT INTO loker (Nomer_loker, Status_loker) VALUES (?, ?)");
                $ins->bind_param('ss', $nomor, $status);
                $ins->execute();
                flash('success', 'Loker ' . $nomor . ' berhasil ditambahkan.');
            }
        }
        redirect('/admin/loker.php');
    }

    if ($aksi === 'hapus') {
        $idLoker = (int)($_POST['id_loker'] ?? 0);
        $cek = $db->prepare("SELECT COUNT(*) FROM peminjaman WHERE Id_loker = ?");
        $cek->bind_param('i', $idLoker);
        $cek->execute();
        if ($cek->get_result()->fetch_row()[0] > 0) {
            flash('error', 'Loker tidak bisa dihapus karena memiliki riwayat peminjaman. Ubah statusnya saja.');
        } else {
            $del = $db->prepare("DELETE FROM loker WHERE Id_loker = ?");
            $del->bind_param('i', $idLoker);
            $del->execute();
            flash('success', 'Loker berhasil dihapus.');
        }
        redirect('/admin/loker.php');
    }
}

$filter = $_GET['status'] ?? 'semua';
if (!in_array($filter, ['semua', 'tersedia', 'dipesan', 'dipinjam', 'diperbaiki'], true)) {
    $filter = 'semua';
}
$q = trim($_GET['q'] ?? '');

$where = [];
if ($filter === 'tersedia') {
    $where[] = "Status_loker = 'Tersedia'";
} elseif ($filter === 'dipesan') {
    $where[] = "Status_loker = 'Dipesan'";
} elseif ($filter === 'dipinjam') {
    $where[] = "Status_loker = 'Dipinjam'";
} elseif ($filter === 'diperbaiki') {
    $where[] = "Status_loker IN ('Diperbaiki', 'Rusak')";
}
if ($q !== '') {
    $where[] = "Nomer_loker LIKE ?";
}

$sql = "SELECT Id_loker, Nomer_loker, Status_loker FROM loker";
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY Nomer_loker";

$stmt = $db->prepare($sql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param('s', $like);
}
$stmt->execute();
$lokers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ringkasan = hitung_ringkasan_loker($db);
$qSearch = $q !== '' ? '&q=' . urlencode($q) : '';

$judul = 'Data Loker';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-hero-bar">
  <div>
    <h1>Data Loker</h1>
    <p class="page-hero-sub">Kelola inventaris loker, pantau ketersediaan, dan perbarui status unit.</p>
  </div>
</div>

<div class="mini-stats">
  <div class="mini-stat">
    <div><div class="mini-stat-label">Total Loker</div><div class="mini-stat-val"><?= $ringkasan['total'] ?></div><div class="mini-stat-sub">Seluruh unit terdaftar</div></div>
    <span class="dash-stat-icon dash-ic-indigo" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div><div class="mini-stat-label">Tersedia</div><div class="mini-stat-val"><?= $ringkasan['tersedia'] ?></div><div class="mini-stat-sub">Siap digunakan</div></div>
    <span class="dash-stat-icon dash-ic-green" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div><div class="mini-stat-label">Dipinjam</div><div class="mini-stat-val"><?= $ringkasan['dipinjam'] ?></div><div class="mini-stat-sub">Sedang digunakan</div></div>
    <span class="dash-stat-icon dash-ic-blue" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div><div class="mini-stat-label">Perlu Perbaikan</div><div class="mini-stat-val"><?= $ringkasan['diperbaiki'] ?></div><div class="mini-stat-sub"><?= $ringkasan['dipesan'] ?> loker dipesan</div></div>
    <span class="dash-stat-icon dash-ic-amber" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    </span>
  </div>
</div>

<section class="modern-panel">
  <div class="modern-panel-head">
    <h2>Tambah Loker Baru</h2>
    <span class="modern-panel-sub">Masukkan unit baru ke dalam inventaris</span>
  </div>
  <div class="modern-panel-body">
    <form method="post" class="inline-form">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="tambah">
      <input type="text" name="nomer_loker" class="input-kode" maxlength="10" placeholder="Misal: C01" required>
      <select name="status_loker" aria-label="Status loker baru">
        <option value="Tersedia">Tersedia</option>
        <option value="Dipinjam">Dipinjam</option>
        <option value="Diperbaiki">Diperbaiki</option>
      </select>
      <button class="btn btn-primary btn-sm" type="submit">Tambah Loker</button>
    </form>
  </div>
</section>

<div class="modern-toolbar">
  <div class="filter-tabs">
    <a class="filter-tab <?= $filter === 'semua' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=semua<?= $qSearch ?>">Semua (<?= $ringkasan['total'] ?>)</a>
    <a class="filter-tab <?= $filter === 'tersedia' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=tersedia<?= $qSearch ?>">Tersedia (<?= $ringkasan['tersedia'] ?>)</a>
    <a class="filter-tab <?= $filter === 'dipesan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=dipesan<?= $qSearch ?>">Dipesan (<?= $ringkasan['dipesan'] ?>)</a>
    <a class="filter-tab <?= $filter === 'dipinjam' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=dipinjam<?= $qSearch ?>">Dipinjam (<?= $ringkasan['dipinjam'] ?>)</a>
    <a class="filter-tab <?= $filter === 'diperbaiki' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=diperbaiki<?= $qSearch ?>">Diperbaiki (<?= $ringkasan['diperbaiki'] ?>)</a>
  </div>
  <form method="get" class="modern-search">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <div class="modern-search-box">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nomor loker...">
    </div>
    <button class="btn btn-outline btn-sm" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/loker.php?status=<?= e($filter) ?>">Reset</a><?php endif; ?>
  </form>
</div>

<section class="modern-panel">
  <div class="modern-panel-head">
    <h2>Daftar Loker</h2>
    <span class="modern-panel-sub">Menampilkan <?= count($lokers) ?> dari <?= $ringkasan['total'] ?> unit</span>
  </div>
  <div class="table-wrap">
    <table>
    <thead>
      <tr>
        <th>No</th>
        <th>Nomor Loker</th>
        <th>Status</th>
        <th>Edit Loker</th>
        <th>Hapus</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$lokers): ?>
        <tr><td colspan="5" class="muted">Tidak ada data loker untuk filter ini.</td></tr>
      <?php else: foreach ($lokers as $i => $l):
        $labelStatus = label_status_loker($l['Status_loker']);
        $badgeClass = class_badge_loker($l['Status_loker']);
      ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= e($l['Nomer_loker']) ?></strong></td>
          <td><span class="badge badge-<?= e($badgeClass) ?>"><?= e($labelStatus) ?></span></td>
          <td>
            <form method="post" class="inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="edit">
              <input type="hidden" name="filter" value="<?= e($filter === 'semua' ? '' : $filter) ?>">
              <input type="hidden" name="id_loker" value="<?= (int)$l['Id_loker'] ?>">
              <input type="text" name="nomer_loker" class="input-kode" value="<?= e($l['Nomer_loker']) ?>" maxlength="10" required aria-label="Nomor loker">
              <select name="status_loker" aria-label="Status loker">
                <?php foreach ($statusValid as $st): ?>
                  <option value="<?= e($st) ?>" <?= $labelStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
            </form>
          </td>
          <td>
            <form method="post" data-confirm="Hapus loker <?= e($l['Nomer_loker']) ?>?" data-confirm-title="Konfirmasi Hapus" data-confirm-ok="Hapus">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id_loker" value="<?= (int)$l['Id_loker'] ?>">
              <button class="btn btn-outline btn-sm" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
