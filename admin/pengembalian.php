<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'kembalikan') {
    cek_csrf();
    $idPinjam = (int)($_POST['id_peminjaman'] ?? 0);

    $db->begin_transaction();
    try {
        $s = $db->prepare("SELECT Id_loker, Status_Peminjaman FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE");
        $s->bind_param('i', $idPinjam);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if (!$row || !in_array($row['Status_Peminjaman'], ['Dipinjam', 'Menunggu Kembali'], true)) {
            throw new RuntimeException('Loker ini belum divalidasi atau sudah dikembalikan.');
        }

        $today = date('Y-m-d');
        $idAdmin = (int)$_SESSION['id_admin'];
        $idLoker = (int)$row['Id_loker'];

        $updP = $db->prepare("UPDATE peminjaman SET tanggal_pengembalian = ?, Status_Peminjaman = 'Dikembalikan', id_admin = ? WHERE id_peminjaman = ?");
        $updP->bind_param('sii', $today, $idAdmin, $idPinjam);
        $updP->execute();

        $updL = $db->prepare("UPDATE loker SET Status_loker = 'Tersedia' WHERE Id_loker = ?");
        $updL->bind_param('i', $idLoker);
        $updL->execute();

        $db->commit();
        flash('success', 'Pengembalian berhasil divalidasi (' . format_nomor_pengembalian($idPinjam) . '). Loker kini berstatus Tersedia.');
    } catch (RuntimeException $ex) {
        $db->rollback();
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        $db->rollback();
        flash('error', 'Terjadi kesalahan saat memproses pengembalian.');
    }
    redirect('/admin/pengembalian.php');
}

$q = trim($_GET['q'] ?? '');
$qParsed = parse_kode_qris($q);
$qTxId = $qParsed['id_peminjaman'] > 0 ? $qParsed['id_peminjaman'] : (ctype_digit($q) ? (int)$q : 0);

$whereSearch = '';
if ($q !== '') {
    $whereSearch = " AND (l.Nomer_loker LIKE ? OR u.Nama LIKE ? OR u.email LIKE ? OR p.id_peminjaman = ?)";
}

$sqlMenunggu = "
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.Status_Peminjaman,
           l.Nomer_loker, u.Nama AS nama_peminjam, u.email, u.No_tlpn
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    WHERE p.Status_Peminjaman IN ('Menunggu Kembali', 'Dipinjam')
    $whereSearch
    ORDER BY (p.Status_Peminjaman = 'Menunggu Kembali') DESC, p.id_peminjaman DESC
";

$sqlRiwayat = "
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengembalian, p.Status_Peminjaman,
           l.Nomer_loker, u.Nama AS nama_peminjam, u.email, u.No_tlpn,
           a.Nama_admin
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    JOIN admin a ON a.id_admin = p.id_admin
    WHERE p.Status_Peminjaman = 'Dikembalikan'
    $whereSearch
    ORDER BY p.tanggal_pengembalian DESC, p.id_peminjaman DESC
";

$stmtMenunggu = $db->prepare($sqlMenunggu);
$stmtRiwayat = $db->prepare($sqlRiwayat);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmtMenunggu->bind_param('sssi', $like, $like, $like, $qTxId);
    $stmtRiwayat->bind_param('sssi', $like, $like, $like, $qTxId);
}
$stmtMenunggu->execute();
$menungguKembali = $stmtMenunggu->get_result()->fetch_all(MYSQLI_ASSOC);

$stmtRiwayat->execute();
$rows = $stmtRiwayat->get_result()->fetch_all(MYSQLI_ASSOC);
$jumlahMenunggu = count($menungguKembali);
$jumlahRiwayat = count($rows);

$judul = 'Data Pengembalian';
require __DIR__ . '/../includes/header.php';
?>
<div class="admin-page">
<div class="page-hero-bar">
  <div>
    <span class="admin-eyebrow">VALIDASI &amp; RIWAYAT</span>
    <h1>Data Pengembalian</h1>
    <p class="page-hero-sub">Validasi pengembalian kunci loker dan tinjau seluruh riwayat transaksi selesai.</p>
  </div>
  <div class="page-hero-actions">
    <a class="btn-indigo" href="<?= BASE_URL ?>/admin/validasi.php">Buka Scanner QRIS</a>
  </div>
</div>

<div class="mini-stats">
  <div class="mini-stat">
    <div>
      <div class="mini-stat-label">Menunggu Pengembalian</div>
      <div class="mini-stat-val"><?= $jumlahMenunggu ?></div>
      <div class="mini-stat-sub">Loker belum divalidasi kembali</div>
    </div>
    <span class="dash-stat-icon dash-ic-amber" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div>
      <div class="mini-stat-label">Riwayat Selesai</div>
      <div class="mini-stat-val"><?= $jumlahRiwayat ?></div>
      <div class="mini-stat-sub">Transaksi telah dikembalikan</div>
    </div>
    <span class="dash-stat-icon dash-ic-green" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7v5h-5"/><path d="M4 17v-5h5"/><path d="M5.6 9a7 7 0 0 1 11.6-2L20 12M4 12l2.8 5a7 7 0 0 0 11.6-2"/></svg>
    </span>
  </div>
</div>

<div class="modern-toolbar">
  <span class="muted"><?= $q !== '' ? 'Hasil pencarian untuk "' . e($q) . '"' : 'Kelola pengembalian kunci dan loker.' ?></span>
  <form method="get" class="modern-search">
    <div class="modern-search-box">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nomor pengembalian / loker / nama...">
    </div>
    <button class="btn btn-outline btn-sm" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/pengembalian.php">Reset</a><?php endif; ?>
  </form>
</div>

<section class="modern-panel">
  <div class="modern-panel-head">
    <div>
      <h2>Menunggu Validasi Pengembalian</h2>
      <p class="panel-caption">Loker aktif atau pengajuan kembali yang perlu dikonfirmasi kuncinya.</p>
    </div>
    <span class="modern-panel-sub"><?= $jumlahMenunggu ?> loker</span>
  </div>
  <?php if (!$menungguKembali): ?>
    <div class="admin-empty-state">
      <span class="admin-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
      </span>
      <h3>Tidak ada antrean pengembalian</h3>
      <p>Semua loker yang selesai digunakan sudah divalidasi kembali.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nomor Pengembalian</th>
            <th>Nomor Loker</th>
            <th>Peminjam</th>
            <th>Kontak</th>
            <th>Tanggal Pinjam</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($menungguKembali as $r):
            $noKembali = format_nomor_pengembalian($r['id_peminjaman']);
            $inisial = strtoupper(substr(trim($r['nama_peminjam']) ?: 'U', 0, 1));
            $badgeClass = class_badge_loker($r['Status_Peminjaman']);
          ?>
            <tr>
              <td><span class="tx-pill is-kembali"><?= e($noKembali) ?></span></td>
              <td>
                <span class="dash-loker-chip">
                  <span class="dash-loker-badge is-<?= e($badgeClass) ?>"><?= e($r['Nomer_loker']) ?></span>
                  <span>Loker <?= e($r['Nomer_loker']) ?></span>
                </span>
              </td>
              <td>
                <div class="dash-user-chip">
                  <span class="dash-user-dot is-user"><?= e($inisial) ?></span>
                  <span style="font-weight:600;color:#0f172a"><?= e($r['nama_peminjam']) ?></span>
                </div>
              </td>
              <td>
                <div style="font-weight:500;color:#1e293b"><?= e($r['No_tlpn']) ?></div>
                <small class="muted"><?= e($r['email']) ?></small>
              </td>
              <td><span class="table-date"><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></span></td>
              <td><span class="badge status-dot badge-<?= e($badgeClass) ?>"><?= e($r['Status_Peminjaman']) ?></span></td>
              <td>
                <form method="post" data-confirm="Validasi pengembalian <?= e($noKembali) ?> untuk loker <?= e($r['Nomer_loker']) ?>? Loker akan tersedia kembali." data-confirm-title="Validasi Pengembalian" data-confirm-ok="Kembalikan">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="kembalikan">
                  <input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>">
                  <button class="btn btn-primary btn-sm" type="submit">Validasi Kembali</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="modern-panel">
  <div class="modern-panel-head">
    <div>
      <h2>Riwayat Pengembalian</h2>
      <p class="panel-caption">Catatan lengkap loker yang telah dikembalikan dan tersedia kembali.</p>
    </div>
    <span class="modern-panel-sub"><?= $jumlahRiwayat ?> transaksi</span>
  </div>
  <?php if (!$rows): ?>
    <div class="admin-empty-state">
      <span class="admin-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
      </span>
      <h3>Belum ada riwayat pengembalian</h3>
      <p>Transaksi yang sudah selesai divalidasi kembali akan tercatat di sini.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Nomor Pengembalian</th>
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
          <?php foreach ($rows as $i => $r):
            $inisial = strtoupper(substr(trim($r['nama_peminjam']) ?: 'U', 0, 1));
          ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><span class="tx-pill is-kembali"><?= e(format_nomor_pengembalian($r['id_peminjaman'])) ?></span></td>
              <td>
                <span class="dash-loker-chip">
                  <span class="dash-loker-badge is-tersedia"><?= e($r['Nomer_loker']) ?></span>
                  <span>Loker <?= e($r['Nomer_loker']) ?></span>
                </span>
              </td>
              <td>
                <div class="dash-user-chip">
                  <span class="dash-user-dot is-user"><?= e($inisial) ?></span>
                  <span style="font-weight:600;color:#0f172a"><?= e($r['nama_peminjam']) ?></span>
                </div>
              </td>
              <td>
                <div style="font-weight:500;color:#1e293b"><?= e($r['No_tlpn']) ?></div>
                <small class="muted"><?= e($r['email']) ?></small>
              </td>
              <td><span class="table-date"><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></span></td>
              <td><span class="table-date"><?= e(tgl_indo($r['tanggal_pengembalian'])) ?></span></td>
              <td><?= e($r['Nama_admin']) ?></td>
              <td><span class="badge status-dot badge-dikembalikan"><?= e($r['Status_Peminjaman']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
