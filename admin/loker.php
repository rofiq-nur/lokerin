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

$judul = 'Data Loker';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Data Loker</h1>

<div class="card">
  <h3 style="margin:0 0 12px">Tambah Loker Baru</h3>
  <form method="post" class="inline-form">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="tambah">
    <input type="text" name="nomer_loker" class="input-kode" maxlength="10" placeholder="Misal: C01" required>
    <select name="status_loker">
      <option value="Tersedia">Tersedia</option>
      <option value="Dipinjam">Dipinjam</option>
      <option value="Diperbaiki">Diperbaiki</option>
    </select>
    <button class="btn btn-primary btn-sm" type="submit">Tambah Loker</button>
  </form>
</div>

<div class="filter-bar">
  <div class="filter-tabs">
    <a class="filter-tab <?= $filter === 'semua' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=semua">Semua (<?= $ringkasan['total'] ?>)</a>
    <a class="filter-tab <?= $filter === 'tersedia' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=tersedia">Tersedia (<?= $ringkasan['tersedia'] ?>)</a>
    <a class="filter-tab <?= $filter === 'dipesan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=dipesan">Dipesan (<?= $ringkasan['dipesan'] ?>)</a>
    <a class="filter-tab <?= $filter === 'dipinjam' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=dipinjam">Dipinjam (<?= $ringkasan['dipinjam'] ?>)</a>
    <a class="filter-tab <?= $filter === 'diperbaiki' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=diperbaiki">Diperbaiki (<?= $ringkasan['diperbaiki'] ?>)</a>
  </div>
</div>

<div class="card table-wrap">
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
