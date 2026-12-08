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
<div class="admin-page">
<div class="page-hero-bar">
  <div>
    <span class="admin-eyebrow">INVENTARIS UNIT</span>
    <h1>Data Loker</h1>
    <p class="page-hero-sub">Kelola inventaris unit loker, pantau ketersediaan, dan perbarui status operasional.</p>
  </div>
  <div class="page-hero-actions">
    <button type="button" class="btn-indigo" id="btnOpenAddLoker">
      <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      <span>Tambah Loker</span>
    </button>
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
    <div><div class="mini-stat-label">Tersedia</div><div class="mini-stat-val"><?= $ringkasan['tersedia'] ?></div><div class="mini-stat-sub">Siap dipinjam pengguna</div></div>
    <span class="dash-stat-icon dash-ic-green" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div><div class="mini-stat-label">Dipinjam</div><div class="mini-stat-val"><?= $ringkasan['dipinjam'] ?></div><div class="mini-stat-sub"><?= $ringkasan['dipesan'] ?> unit dipesan</div></div>
    <span class="dash-stat-icon dash-ic-blue" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div><div class="mini-stat-label">Perlu Perbaikan</div><div class="mini-stat-val"><?= $ringkasan['diperbaiki'] ?></div><div class="mini-stat-sub">Unit nonaktif sementara</div></div>
    <span class="dash-stat-icon dash-ic-amber" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    </span>
  </div>
</div>

<div class="modern-toolbar">
  <div class="seg-tabs">
    <a class="seg-tab <?= $filter === 'semua' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=semua<?= $qSearch ?>">Semua <span class="seg-tab-count"><?= $ringkasan['total'] ?></span></a>
    <a class="seg-tab <?= $filter === 'tersedia' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=tersedia<?= $qSearch ?>">Tersedia <span class="seg-tab-count"><?= $ringkasan['tersedia'] ?></span></a>
    <a class="seg-tab <?= $filter === 'dipesan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=dipesan<?= $qSearch ?>">Dipesan <span class="seg-tab-count"><?= $ringkasan['dipesan'] ?></span></a>
    <a class="seg-tab <?= $filter === 'dipinjam' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=dipinjam<?= $qSearch ?>">Dipinjam <span class="seg-tab-count"><?= $ringkasan['dipinjam'] ?></span></a>
    <a class="seg-tab <?= $filter === 'diperbaiki' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/loker.php?status=diperbaiki<?= $qSearch ?>">Diperbaiki <span class="seg-tab-count"><?= $ringkasan['diperbaiki'] ?></span></a>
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
    <div>
      <h2>Daftar Unit Loker</h2>
      <p class="panel-caption">Klik Edit untuk memperbarui nomor atau status unit loker.</p>
    </div>
    <span class="modern-panel-sub">Menampilkan <?= count($lokers) ?> dari <?= $ringkasan['total'] ?> unit</span>
  </div>
  <?php if (!$lokers): ?>
    <div class="admin-empty-state">
      <span class="admin-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4M8 11h6"/></svg>
      </span>
      <h3>Tidak ada unit loker</h3>
      <p>Coba ubah filter status atau tambahkan unit loker baru.</p>
      <?php if ($q !== '' || $filter !== 'semua'): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/loker.php">Tampilkan Semua</a><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Unit Loker</th>
            <th>Status Operasional</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lokers as $l):
            $labelStatus = label_status_loker($l['Status_loker']);
            $badgeClass = class_badge_loker($l['Status_loker']);
          ?>
            <tr>
              <td>
                <div class="dash-loker-chip">
                  <span class="dash-loker-badge is-<?= e($badgeClass) ?>"><?= e($l['Nomer_loker']) ?></span>
                  <div>
                    <div style="font-weight:700;color:#0f172a">Loker <?= e($l['Nomer_loker']) ?></div>
                    <small class="muted">ID Unit #<?= (int)$l['Id_loker'] ?></small>
                  </div>
                </div>
              </td>
              <td>
                <span class="badge status-dot badge-<?= e($badgeClass) ?>"><?= e($labelStatus) ?></span>
              </td>
              <td>
                <div class="inline-form">
                  <button
                    type="button"
                    class="btn-soft"
                    data-edit-loker
                    data-id="<?= (int)$l['Id_loker'] ?>"
                    data-nomor="<?= e($l['Nomer_loker']) ?>"
                    data-status="<?= e($labelStatus) ?>"
                  >Edit</button>
                  <form method="post" data-confirm="Hapus loker <?= e($l['Nomer_loker']) ?>?" data-confirm-title="Konfirmasi Hapus Loker" data-confirm-ok="Hapus">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_loker" value="<?= (int)$l['Id_loker'] ?>">
                    <button class="btn-danger-soft" type="submit">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
</div>

<!-- Modal Tambah Loker -->
<div class="admin-modal-backdrop" id="modalAddLoker">
  <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="addLokerTitle">
    <div class="admin-modal-head">
      <h3 id="addLokerTitle">Tambah Loker Baru</h3>
      <button type="button" class="admin-modal-close" data-close-modal="modalAddLoker" aria-label="Tutup">&times;</button>
    </div>
    <div class="admin-modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="tambah">
        <label for="addNomorLoker">Nomor / Kode Loker</label>
        <input id="addNomorLoker" type="text" name="nomer_loker" maxlength="10" placeholder="Contoh: C01" required>
        <label for="addStatusLoker">Status Awal</label>
        <select id="addStatusLoker" name="status_loker">
          <option value="Tersedia">Tersedia</option>
          <option value="Dipinjam">Dipinjam</option>
          <option value="Diperbaiki">Diperbaiki</option>
        </select>
        <div class="admin-modal-foot">
          <button type="button" class="btn btn-outline btn-sm" data-close-modal="modalAddLoker">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">Simpan Loker</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Loker -->
<div class="admin-modal-backdrop" id="modalEditLoker">
  <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="editLokerTitle">
    <div class="admin-modal-head">
      <h3 id="editLokerTitle">Edit Data Loker</h3>
      <button type="button" class="admin-modal-close" data-close-modal="modalEditLoker" aria-label="Tutup">&times;</button>
    </div>
    <div class="admin-modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="edit">
        <input type="hidden" name="filter" value="<?= e($filter === 'semua' ? '' : $filter) ?>">
        <input type="hidden" name="id_loker" id="editIdLoker">
        <label for="editNomorLoker">Nomor / Kode Loker</label>
        <input id="editNomorLoker" type="text" name="nomer_loker" maxlength="10" required>
        <label for="editStatusLoker">Status Operasional</label>
        <select id="editStatusLoker" name="status_loker">
          <?php foreach ($statusValid as $st): ?>
            <option value="<?= e($st) ?>"><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="admin-modal-foot">
          <button type="button" class="btn btn-outline btn-sm" data-close-modal="modalEditLoker">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var addModal = document.getElementById('modalAddLoker');
  var editModal = document.getElementById('modalEditLoker');
  function openModal(m) { if (m) m.classList.add('open'); }
  function closeModal(m) { if (m) m.classList.remove('open'); }

  document.getElementById('btnOpenAddLoker').addEventListener('click', function () {
    openModal(addModal);
  });
  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      closeModal(document.getElementById(btn.dataset.closeModal));
    });
  });
  [addModal, editModal].forEach(function (m) {
    m.addEventListener('click', function (e) { if (e.target === m) closeModal(m); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeModal(addModal); closeModal(editModal); }
  });
  document.querySelectorAll('[data-edit-loker]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('editLokerTitle').textContent = 'Edit Loker ' + (btn.dataset.nomor || '');
      document.getElementById('editIdLoker').value = btn.dataset.id || '';
      document.getElementById('editNomorLoker').value = btn.dataset.nomor || '';
      document.getElementById('editStatusLoker').value = btn.dataset.status || 'Tersedia';
      openModal(editModal);
    });
  });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
