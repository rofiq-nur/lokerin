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
$qParsed = parse_kode_qris($q);
$qTxId = $qParsed['id_peminjaman'] > 0 ? $qParsed['id_peminjaman'] : (ctype_digit($q) ? (int)$q : 0);

$whereSearch = '';
if ($q !== '') {
    $whereSearch = " AND (l.Nomer_loker LIKE ? OR u.Nama LIKE ? OR u.email LIKE ? OR p.id_peminjaman = ?)";
}

$sqlMenunggu = "
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.Status_Peminjaman,
           l.Nomer_loker, u.Nama AS nama_peminjam, u.email, u.No_tlpn,
           a.Nama_admin
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    JOIN admin a ON a.id_admin = p.id_admin
    WHERE p.Status_Peminjaman = 'Menunggu Validasi'
    $whereSearch
    ORDER BY p.id_peminjaman DESC
";

$sqlAktif = "
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.Status_Peminjaman,
           l.Nomer_loker, u.Nama AS nama_peminjam, u.email, u.No_tlpn,
           a.Nama_admin
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    JOIN admin a ON a.id_admin = p.id_admin
    WHERE p.Status_Peminjaman IN ('Dipinjam', 'Menunggu Kembali')
    $whereSearch
    ORDER BY p.id_peminjaman DESC
";

$stmtMenunggu = $db->prepare($sqlMenunggu);
$stmtAktif = $db->prepare($sqlAktif);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmtMenunggu->bind_param('sssi', $like, $like, $like, $qTxId);
    $stmtAktif->bind_param('sssi', $like, $like, $like, $qTxId);
}
$stmtMenunggu->execute();
$menungguRows = $stmtMenunggu->get_result()->fetch_all(MYSQLI_ASSOC);

$stmtAktif->execute();
$rows = $stmtAktif->get_result()->fetch_all(MYSQLI_ASSOC);
$jumlahMenunggu = count($menungguRows);
$jumlahAktif = count($rows);

$judul = 'Data Peminjaman';
require __DIR__ . '/../includes/header.php';
?>
<div class="admin-page">
<div class="page-hero-bar">
  <div>
    <span class="admin-eyebrow">ANTREAN &amp; TRANSAKSI</span>
    <h1>Data Peminjaman</h1>
    <p class="page-hero-sub">Pantau pengajuan baru, transaksi aktif, dan validasi peminjaman loker.</p>
  </div>
  <div class="page-hero-actions">
    <a class="btn-indigo" href="<?= BASE_URL ?>/admin/validasi.php">Buka Scanner QRIS</a>
  </div>
</div>

<div class="mini-stats">
  <div class="mini-stat">
    <div>
      <div class="mini-stat-label">Menunggu Validasi</div>
      <div class="mini-stat-val"><?= $jumlahMenunggu ?></div>
      <div class="mini-stat-sub">Pengajuan peminjaman baru</div>
    </div>
    <span class="dash-stat-icon dash-ic-amber" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    </span>
  </div>
  <div class="mini-stat">
    <div>
      <div class="mini-stat-label">Peminjaman Aktif</div>
      <div class="mini-stat-val"><?= $jumlahAktif ?></div>
      <div class="mini-stat-sub">Loker sedang digunakan</div>
    </div>
    <span class="dash-stat-icon dash-ic-blue" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/></svg>
    </span>
  </div>
</div>

<div class="modern-toolbar">
  <span class="muted"><?= $q !== '' ? 'Hasil pencarian untuk "' . e($q) . '"' : 'Kelola antrean validasi pengambilan kunci.' ?></span>
  <form method="get" class="modern-search">
    <div class="modern-search-box">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nomor peminjaman / loker / nama...">
    </div>
    <button class="btn btn-outline btn-sm" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/peminjaman.php">Reset</a><?php endif; ?>
  </form>
</div>

<section class="modern-panel">
  <div class="modern-panel-head">
    <div>
      <h2>Menunggu Validasi Peminjaman</h2>
      <p class="panel-caption">Pengguna sudah memilih loker dan siap mengambil kunci dengan QRIS.</p>
    </div>
    <span class="modern-panel-sub"><?= $jumlahMenunggu ?> pengajuan</span>
  </div>
  <?php if (!$menungguRows): ?>
    <div class="admin-empty-state">
      <span class="admin-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
      </span>
      <h3>Tidak ada pengajuan menunggu validasi</h3>
      <p>Semua pengajuan peminjaman sudah diproses atau belum ada peminjaman baru.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nomor Peminjaman</th>
            <th>Nomor Loker</th>
            <th>Peminjam</th>
            <th>Kontak</th>
            <th>Tanggal Pengajuan</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($menungguRows as $r):
            $noPinjam = format_nomor_peminjaman($r['id_peminjaman']);
            $inisial = strtoupper(substr(trim($r['nama_peminjam']) ?: 'U', 0, 1));
          ?>
            <tr>
              <td><span class="tx-pill is-pinjam"><?= e($noPinjam) ?></span></td>
              <td>
                <span class="dash-loker-chip">
                  <span class="dash-loker-badge is-menunggu"><?= e($r['Nomer_loker']) ?></span>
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
              <td><span class="badge status-dot badge-menunggu"><?= e($r['Status_Peminjaman']) ?></span></td>
              <td>
                <div class="inline-form">
                  <form method="post" data-confirm="Validasi peminjaman <?= e($noPinjam) ?> untuk loker <?= e($r['Nomer_loker']) ?>?" data-confirm-title="Validasi Peminjaman" data-confirm-ok="Validasi">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="validasi_pinjam">
                    <input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>">
                    <button class="btn btn-primary btn-sm" type="submit">Validasi Dipinjam</button>
                  </form>
                  <form method="post" data-confirm="Batalkan pengajuan <?= e($noPinjam) ?> pada loker <?= e($r['Nomer_loker']) ?>?" data-confirm-title="Batalkan Pengajuan" data-confirm-ok="Batalkan">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="batal">
                    <input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>">
                    <button class="btn-danger-soft" type="submit">Batalkan</button>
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

<section class="modern-panel">
  <div class="modern-panel-head">
    <div>
      <h2>Peminjaman Aktif</h2>
      <p class="panel-caption">Daftar loker yang saat ini sedang digunakan oleh peminjam.</p>
    </div>
    <span class="modern-panel-sub"><?= $jumlahAktif ?> transaksi</span>
  </div>
  <?php if (!$rows): ?>
    <div class="admin-empty-state">
      <span class="admin-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/></svg>
      </span>
      <h3>Belum ada peminjaman aktif</h3>
      <p>Loker yang sudah divalidasi dan sedang dipakai peminjam akan tampil di sini.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nomor Peminjaman</th>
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
          <?php foreach ($rows as $r):
            $st = $r['Status_Peminjaman'];
            $noPinjam = format_nomor_peminjaman($r['id_peminjaman']);
            $inisial = strtoupper(substr(trim($r['nama_peminjam']) ?: 'U', 0, 1));
            $badgeClass = class_badge_loker($st);
          ?>
            <tr>
              <td><span class="tx-pill is-pinjam"><?= e($noPinjam) ?></span></td>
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
              <td><?= e($r['Nama_admin']) ?></td>
              <td><span class="badge status-dot badge-<?= e($badgeClass) ?>"><?= e($st) ?></span></td>
              <td>
                <form method="post" data-confirm="Tandai loker <?= e($r['Nomer_loker']) ?> sudah dikembalikan?" data-confirm-title="Konfirmasi Pengembalian" data-confirm-ok="Kembalikan">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="kembalikan">
                  <input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>">
                  <button class="btn-soft" type="submit">Validasi Kembali</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
