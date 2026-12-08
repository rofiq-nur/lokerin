<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

$ringkasan = hitung_ringkasan_loker($db);

$statAdminDash = $db->query("
    SELECT
      (SELECT COUNT(*) FROM peminjaman WHERE Status_Peminjaman = 'Menunggu Validasi') AS jml_pinjam,
      (SELECT COUNT(*) FROM peminjaman WHERE Status_Peminjaman IN ('Menunggu Kembali', 'Dipinjam')) AS jml_kembali,
      (SELECT COUNT(*) FROM peminjam) AS jml_user,
      (SELECT COUNT(*) FROM admin) AS jml_admin
")->fetch_assoc() ?: ['jml_pinjam' => 0, 'jml_kembali' => 0, 'jml_user' => 0, 'jml_admin' => 0];

$aktif = $db->query("
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.Status_Peminjaman,
           l.Nomer_loker, u.Id_Peminjam, u.Nama AS nama_peminjam, u.No_tlpn
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
    WHERE p.Status_Peminjaman IN ('Menunggu Validasi', 'Menunggu Kembali', 'Dipinjam')
    ORDER BY FIELD(p.Status_Peminjaman, 'Menunggu Validasi', 'Menunggu Kembali', 'Dipinjam'), p.id_peminjaman DESC
    LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

$totalBasis = max(1, (int)$ringkasan['total']);
$distribusi = [
    ['label' => 'Tersedia', 'jml' => (int)$ringkasan['tersedia'], 'cls' => 'tersedia'],
    ['label' => 'Dipinjam', 'jml' => (int)$ringkasan['dipinjam'], 'cls' => 'dipinjam'],
    ['label' => 'Dipesan', 'jml' => (int)$ringkasan['dipesan'], 'cls' => 'menunggu'],
    ['label' => 'Diperbaiki', 'jml' => (int)$ringkasan['diperbaiki'], 'cls' => 'diperbaiki'],
];

$dash_hero = true;
$judul = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>
<section class="dash-hero admin-dash-hero">
  <div class="dash-hero-inner">
    <div>
      <span class="admin-eyebrow is-on-dark">PANEL ADMINISTRATOR</span>
      <h1>Halo, Admin <?= e($_SESSION['nama_admin']) ?></h1>
      <p class="dash-hero-sub">Pantau unit loker, antrean validasi QRIS, dan aktivitas peminjam secara real-time.</p>
    </div>
    <div class="borrower-hero-actions">
      <a class="btn-dash-white" href="<?= BASE_URL ?>/admin/validasi.php">Scan / Validasi QRIS</a>
      <a class="btn-dash-ghost" href="<?= BASE_URL ?>/admin/loker.php">Kelola Data Loker</a>
    </div>
  </div>
</section>

<div class="dash-body admin-dash-body">
  <?= render_dash_stats($ringkasan) ?>

  <div class="admin-dash-grid">
    <div class="admin-dash-col">
      <div class="modern-panel">
        <div class="modern-panel-head">
          <div>
            <h2>Antrean Validasi &amp; Peminjaman Aktif</h2>
            <p class="panel-caption">Menunggu pengambilan kunci, sedang dipinjam, atau siap dikembalikan.</p>
          </div>
          <a class="dash-panel-link" href="<?= BASE_URL ?>/admin/peminjaman.php">Lihat Semua &rarr;</a>
        </div>
        <?php if (!$aktif): ?>
          <div class="admin-empty-state">
            <span class="admin-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </span>
            <h3>Semua antrean sudah beres</h3>
            <p>Saat ini tidak ada loker yang menunggu validasi ataupun sedang dipinjam.</p>
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/validasi.php">Buka Scanner QRIS</a>
          </div>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nomor Transaksi</th>
                  <th>Loker</th>
                  <th>Peminjam</th>
                  <th>Tanggal</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($aktif as $row):
                  $inisial = strtoupper(substr(trim($row['nama_peminjam']) ?: 'P', 0, 1));
                  $st = $row['Status_Peminjaman'];
                  $noTx = format_nomor_transaksi($row['id_peminjaman'], $st);
                  $isKembali = ($st === 'Menunggu Kembali' || $st === 'Dikembalikan');
                  $badgeClass = class_badge_loker($st);
                ?>
                  <tr>
                    <td><span class="tx-pill <?= $isKembali ? 'is-kembali' : 'is-pinjam' ?>"><?= e($noTx) ?></span></td>
                    <td>
                      <span class="dash-loker-chip">
                        <span class="dash-loker-badge is-<?= e($badgeClass) ?>"><?= e($row['Nomer_loker']) ?></span>
                        <span>Loker <?= e($row['Nomer_loker']) ?></span>
                      </span>
                    </td>
                    <td>
                      <div class="dash-user-chip">
                        <span class="dash-user-dot is-user"><?= e($inisial) ?></span>
                        <div>
                          <div style="font-weight:600;color:#0f172a"><?= e($row['nama_peminjam']) ?></div>
                          <small class="muted"><?= e($row['No_tlpn']) ?></small>
                        </div>
                      </div>
                    </td>
                    <td><span class="table-date"><?= e(tgl_indo($row['tanggal_peminjaman'])) ?></span></td>
                    <td><span class="badge status-dot badge-<?= e($badgeClass) ?>"><?= e($st) ?></span></td>
                    <td>
                      <?php if ($st === 'Menunggu Validasi'): ?>
                        <form method="post" action="<?= BASE_URL ?>/admin/peminjaman.php" data-confirm="Validasi peminjaman loker <?= e($row['Nomer_loker']) ?>?" data-confirm-title="Validasi Peminjaman" data-confirm-ok="Validasi">
                          <?= csrf_field() ?>
                          <input type="hidden" name="aksi" value="validasi_pinjam">
                          <input type="hidden" name="id_peminjaman" value="<?= (int)$row['id_peminjaman'] ?>">
                          <button class="btn btn-primary btn-sm" type="submit">Validasi Pinjam</button>
                        </form>
                      <?php else: ?>
                        <form method="post" action="<?= BASE_URL ?>/admin/peminjaman.php" data-confirm="Validasi pengembalian loker <?= e($row['Nomer_loker']) ?>?" data-confirm-title="Konfirmasi Pengembalian" data-confirm-ok="Kembalikan">
                          <?= csrf_field() ?>
                          <input type="hidden" name="aksi" value="kembalikan">
                          <input type="hidden" name="id_peminjaman" value="<?= (int)$row['id_peminjaman'] ?>">
                          <button class="btn-soft" type="submit">Validasi Kembali</button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="admin-dash-col">
      <div class="modern-panel">
        <div class="modern-panel-head">
          <h2>Ringkasan Antrean &amp; Akses Cepat</h2>
        </div>
        <div class="modern-panel-body">
          <div class="borrower-quick-grid">
            <div class="borrower-quick-box">
              <b><?= (int)$statAdminDash['jml_pinjam'] ?></b>
              <span>Validasi Pinjam</span>
            </div>
            <div class="borrower-quick-box">
              <b><?= (int)$statAdminDash['jml_kembali'] ?></b>
              <span>Perlu Kembali</span>
            </div>
            <div class="borrower-quick-box">
              <b><?= (int)$statAdminDash['jml_user'] + (int)$statAdminDash['jml_admin'] ?></b>
              <span>Total Akun</span>
            </div>
          </div>

          <div class="borrower-shortcut-list">
            <a class="borrower-shortcut" href="<?= BASE_URL ?>/admin/validasi.php">
              <div class="borrower-shortcut-left">
                <span class="borrower-shortcut-ic" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/></svg>
                </span>
                <div>
                  <strong>Scanner Validasi QRIS</strong>
                  <small>Scan kamera atau input kode transaksi</small>
                </div>
              </div>
              <span class="borrower-shortcut-arrow" aria-hidden="true">&rarr;</span>
            </a>

            <a class="borrower-shortcut" href="<?= BASE_URL ?>/admin/peminjaman.php">
              <div class="borrower-shortcut-left">
                <span class="borrower-shortcut-ic is-indigo" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                </span>
                <div>
                  <strong>Data Peminjaman</strong>
                  <small><?= (int)$statAdminDash['jml_pinjam'] ?> pengajuan menunggu validasi</small>
                </div>
              </div>
              <span class="borrower-shortcut-arrow" aria-hidden="true">&rarr;</span>
            </a>

            <a class="borrower-shortcut" href="<?= BASE_URL ?>/admin/pengembalian.php">
              <div class="borrower-shortcut-left">
                <span class="borrower-shortcut-ic is-blue" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </span>
                <div>
                  <strong>Data Pengembalian</strong>
                  <small><?= (int)$statAdminDash['jml_kembali'] ?> unit aktif menunggu kembali</small>
                </div>
              </div>
              <span class="borrower-shortcut-arrow" aria-hidden="true">&rarr;</span>
            </a>

            <a class="borrower-shortcut" href="<?= BASE_URL ?>/admin/pengguna.php">
              <div class="borrower-shortcut-left">
                <span class="borrower-shortcut-ic" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
                <div>
                  <strong>Data Pengguna &amp; Admin</strong>
                  <small><?= (int)$statAdminDash['jml_user'] ?> pengguna · <?= (int)$statAdminDash['jml_admin'] ?> admin</small>
                </div>
              </div>
              <span class="borrower-shortcut-arrow" aria-hidden="true">&rarr;</span>
            </a>
          </div>
        </div>
      </div>

      <div class="modern-panel">
        <div class="modern-panel-head">
          <h2>Distribusi Status Loker</h2>
          <span class="modern-panel-sub"><?= (int)$ringkasan['total'] ?> unit</span>
        </div>
        <div class="modern-panel-body">
          <div class="admin-dist-list">
            <?php foreach ($distribusi as $d):
              $pct = (int)round(($d['jml'] / $totalBasis) * 100);
            ?>
              <div class="admin-dist-row">
                <div class="admin-dist-meta">
                  <span><?= e($d['label']) ?></span>
                  <strong><?= $d['jml'] ?> unit (<?= $pct ?>%)</strong>
                </div>
                <div class="admin-dist-track" aria-hidden="true">
                  <span class="admin-dist-fill is-<?= e($d['cls']) ?>" style="width:<?= $pct ?>%"></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
