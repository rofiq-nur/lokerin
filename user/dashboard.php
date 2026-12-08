<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
$id = (int)$_SESSION['id_peminjam'];

$s = $db->prepare("SELECT p.id_peminjaman, p.tanggal_peminjaman, p.Status_Peminjaman, l.Nomer_loker
                   FROM peminjaman p JOIN loker l ON l.Id_loker = p.Id_loker
                   WHERE p.Id_Peminjam = ? AND p.Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali')
                   ORDER BY p.id_peminjaman DESC");
$s->bind_param('i', $id);
$s->execute();
$aktif = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$sRiwayat = $db->prepare("SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengembalian, p.Status_Peminjaman, l.Nomer_loker
                          FROM peminjaman p JOIN loker l ON l.Id_loker = p.Id_loker
                          WHERE p.Id_Peminjam = ?
                          ORDER BY p.id_peminjaman DESC
                          LIMIT 5");
$sRiwayat->bind_param('i', $id);
$sRiwayat->execute();
$riwayat = $sRiwayat->get_result()->fetch_all(MYSQLI_ASSOC);

$sStat = $db->prepare("SELECT
    COUNT(*) AS total_tx,
    SUM(CASE WHEN Status_Peminjaman = 'Dikembalikan' THEN 1 ELSE 0 END) AS total_selesai
    FROM peminjaman WHERE Id_Peminjam = ?");
$sStat->bind_param('i', $id);
$sStat->execute();
$statPribadi = $sStat->get_result()->fetch_assoc() ?: ['total_tx' => 0, 'total_selesai' => 0];

$ringkasan = hitung_ringkasan_loker($db);

$dash_hero = true;
$judul = 'Dashboard User';
require __DIR__ . '/../includes/header.php';
?>
<section class="dash-hero borrower-dash-hero">
  <div class="dash-hero-inner">
    <div>
      <span class="borrower-eyebrow is-on-dark">RUANG PEMINJAM</span>
      <h1>Halo, <?= e($_SESSION['nama']) ?></h1>
      <p class="dash-hero-sub">Pantau ketersediaan loker, progres peminjaman aktif, dan kode QRIS kamu dengan nyaman.</p>
    </div>
    <div class="borrower-hero-actions">
      <?php if ($aktif): ?>
        <a class="btn-dash-white" href="<?= BASE_URL ?>/user/qris.php?id=<?= (int)$aktif[0]['id_peminjaman'] ?>">Lihat QRIS Saya</a>
      <?php else: ?>
        <a class="btn-dash-white" href="<?= BASE_URL ?>/user/ketersediaan.php">Pinjam Loker</a>
      <?php endif; ?>
      <a class="btn-dash-ghost" href="<?= BASE_URL ?>/user/riwayat.php">Riwayat Peminjaman</a>
    </div>
  </div>
</section>

<div class="dash-body borrower-dash-body">
  <?= render_dash_stats($ringkasan) ?>

  <div class="borrower-dash-grid">
    <div class="borrower-dash-col">
      <div class="dash-panel">
        <div class="dash-panel-head">
          <h2>Peminjaman &amp; QRIS Aktif</h2>
          <a class="dash-panel-link" href="<?= BASE_URL ?>/user/ketersediaan.php">Cek Ketersediaan Loker &rarr;</a>
        </div>
        <div class="dash-panel-body borrowed-list">
          <?php if (!$aktif): ?>
            <div class="user-empty-state compact">
              <span class="user-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/></svg>
              </span>
              <div>
                <h3>Belum ada peminjaman aktif</h3>
                <p>Loker yang kamu pinjam akan muncul di sini beserta progres dan QRIS-nya.</p>
              </div>
              <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/ketersediaan.php">Cari Loker</a>
            </div>
          <?php else: foreach ($aktif as $a):
            $st = $a['Status_Peminjaman'];
            $isKembaliDash = ($st === 'Dipinjam' || $st === 'Menunggu Kembali');
            $labelNoDash = $isKembaliDash ? 'Nomor Pengembalian' : 'Nomor Peminjaman';
            $noDash = $isKembaliDash ? format_nomor_pengembalian($a['id_peminjaman']) : format_nomor_peminjaman($a['id_peminjaman']);
            $stepPos = $st === 'Menunggu Validasi' ? 1 : ($st === 'Dipinjam' ? 2 : 3);
          ?>
            <article class="borrowed-item">
              <div class="borrowed-item-content">
                <div class="dash-loker-chip">
                  <span class="dash-loker-badge"><?= e($a['Nomer_loker']) ?></span>
                  <div>
                    <div class="borrowed-title">Loker <?= e($a['Nomer_loker']) ?></div>
                    <span class="borrowed-meta"><?= e($labelNoDash) ?>: <strong><?= e($noDash) ?></strong></span>
                  </div>
                </div>
                <span class="badge badge-<?= e(class_badge_loker($st)) ?>"><?= e($st) ?></span>
              </div>

              <div class="borrower-stepper" aria-label="Progres peminjaman">
                <div class="borrower-step <?= $stepPos > 1 ? 'is-done' : 'is-current' ?>">
                  <span class="borrower-step-num"><?= $stepPos > 1 ? '&#10003;' : '1' ?></span>
                  <span>Validasi QRIS</span>
                </div>
                <div class="borrower-step <?= $stepPos > 2 ? 'is-done' : ($stepPos === 2 ? 'is-current' : '') ?>">
                  <span class="borrower-step-num"><?= $stepPos > 2 ? '&#10003;' : '2' ?></span>
                  <span>Kunci Dipinjam</span>
                </div>
                <div class="borrower-step <?= $stepPos === 3 ? 'is-current' : '' ?>">
                  <span class="borrower-step-num">3</span>
                  <span>Scan Kembali</span>
                </div>
              </div>

              <div class="borrowed-item-bottom">
                <p>
                  <?= $st === 'Menunggu Validasi'
                    ? 'Tunjukkan QRIS ke admin untuk mengambil kunci loker.'
                    : ($st === 'Menunggu Kembali'
                      ? 'Tunjukkan QRIS Pengembalian ke admin saat menyerahkan kunci.'
                      : 'Sedang dipinjam sejak ' . e(tgl_indo($a['tanggal_peminjaman']))) ?>
                </p>
                <div class="borrowed-actions">
                  <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/qris.php?id=<?= (int)$a['id_peminjaman'] ?>">
                    <?= $st === 'Menunggu Validasi' ? 'QRIS Peminjaman' : 'QRIS Pengembalian' ?>
                  </a>
                  <?php if ($st === 'Dipinjam'): ?>
                    <form method="post" action="<?= BASE_URL ?>/user/kembali.php" data-confirm="Ajukan pengembalian loker <?= e($a['Nomer_loker']) ?> untuk divalidasi admin?" data-confirm-title="Pengembalian Kunci" data-confirm-ok="Tampilkan QRIS">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id_peminjaman" value="<?= (int)$a['id_peminjaman'] ?>">
                      <button class="btn btn-outline btn-sm" type="submit">Kembalikan</button>
                    </form>
                  <?php elseif ($st === 'Menunggu Validasi'): ?>
                    <form method="post" action="<?= BASE_URL ?>/user/kembali.php" data-confirm="Batalkan pengajuan loker <?= e($a['Nomer_loker']) ?>?" data-confirm-title="Batalkan Pengajuan" data-confirm-ok="Batalkan">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id_peminjaman" value="<?= (int)$a['id_peminjaman'] ?>">
                      <input type="hidden" name="aksi" value="batal">
                      <button class="btn btn-outline btn-sm" type="submit">Batal</button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <div class="dash-panel">
        <div class="dash-panel-head">
          <h2>Riwayat Peminjaman Terbaru</h2>
          <a class="dash-panel-link" href="<?= BASE_URL ?>/user/riwayat.php">Lihat Semua &rarr;</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>No. Transaksi</th>
                <th>Loker</th>
                <th>Tanggal Pinjam</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$riwayat): ?>
                <tr><td colspan="4" class="muted">Belum ada riwayat peminjaman.</td></tr>
              <?php else: foreach ($riwayat as $r):
                $noTx = format_nomor_transaksi($r['id_peminjaman'], $r['Status_Peminjaman']);
                $isKembali = in_array($r['Status_Peminjaman'], ['Menunggu Kembali', 'Dikembalikan'], true);
              ?>
                <tr>
                  <td><span class="tx-pill <?= $isKembali ? 'is-kembali' : 'is-pinjam' ?>"><?= e($noTx) ?></span></td>
                  <td>
                    <span class="dash-loker-chip">
                      <span class="dash-loker-badge"><?= e($r['Nomer_loker']) ?></span>
                      <span>Loker <?= e($r['Nomer_loker']) ?></span>
                    </span>
                  </td>
                  <td><span class="table-date"><?= e(tgl_indo($r['tanggal_peminjaman'])) ?></span></td>
                  <td><span class="badge badge-<?= e(class_badge_loker($r['Status_Peminjaman'])) ?>"><?= e($r['Status_Peminjaman']) ?></span></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="borrower-dash-col">
      <div class="dash-panel">
        <div class="dash-panel-head">
          <h2>Aktivitas &amp; Akses Cepat</h2>
        </div>
        <div class="dash-panel-body">
          <div class="borrower-quick-grid">
            <div class="borrower-quick-box">
              <b><?= (int)$statPribadi['total_tx'] ?></b>
              <span>Total Pinjam</span>
            </div>
            <div class="borrower-quick-box">
              <b><?= count($aktif) ?></b>
              <span>Aktif</span>
            </div>
            <div class="borrower-quick-box">
              <b><?= (int)$statPribadi['total_selesai'] ?></b>
              <span>Selesai</span>
            </div>
          </div>

          <div class="borrower-shortcut-list">
            <a class="borrower-shortcut" href="<?= BASE_URL ?>/user/ketersediaan.php?status=tersedia">
              <div class="borrower-shortcut-left">
                <span class="borrower-shortcut-ic" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                </span>
                <div>
                  <strong>Pilih Loker Tersedia</strong>
                  <small><?= $ringkasan['tersedia'] ?> unit siap dipakai sekarang</small>
                </div>
              </div>
              <span class="borrower-shortcut-arrow" aria-hidden="true">&rarr;</span>
            </a>

            <a class="borrower-shortcut" href="<?= BASE_URL ?>/user/qris.php">
              <div class="borrower-shortcut-left">
                <span class="borrower-shortcut-ic is-blue" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3h-3"/><path d="M14 20h7"/></svg>
                </span>
                <div>
                  <strong>QRIS Peminjaman Saya</strong>
                  <small><?= $aktif ? 'Siap dipindai oleh admin' : 'Belum ada QRIS aktif' ?></small>
                </div>
              </div>
              <span class="borrower-shortcut-arrow" aria-hidden="true">&rarr;</span>
            </a>

            <a class="borrower-shortcut" href="<?= BASE_URL ?>/user/riwayat.php">
              <div class="borrower-shortcut-left">
                <span class="borrower-shortcut-ic is-indigo" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
                <div>
                  <strong>Semua Riwayat</strong>
                  <small>Lihat catatan transaksi lengkap</small>
                </div>
              </div>
              <span class="borrower-shortcut-arrow" aria-hidden="true">&rarr;</span>
            </a>
          </div>
        </div>
      </div>

      <div class="dash-panel">
        <div class="dash-panel-head">
          <h2>Alur Pinjam Cepat</h2>
        </div>
        <div class="dash-panel-body">
          <div class="borrower-guide-steps">
            <div class="borrower-guide-step">
              <span class="borrower-guide-num">1</span>
              <div>
                <strong>Pilih Loker Tersedia</strong>
                <p>Buka menu Cek Ketersediaan Loker dan klik Pinjam pada unit yang kosong.</p>
              </div>
            </div>
            <div class="borrower-guide-step">
              <span class="borrower-guide-num">2</span>
              <div>
                <strong>Validasi QRIS di Tempat</strong>
                <p>Tunjukkan QRIS Peminjaman ke admin untuk mengambil kunci loker.</p>
              </div>
            </div>
            <div class="borrower-guide-step">
              <span class="borrower-guide-num">3</span>
              <div>
                <strong>Kembalikan dengan QRIS</strong>
                <p>Saat selesai, tunjukkan QRIS Pengembalian agar loker kembali tersedia.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
