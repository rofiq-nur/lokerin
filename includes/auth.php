<?php
// Fungsi bantu: session, login (user & admin), flash message, CSRF, escape output
if (session_status() === PHP_SESSION_NONE) session_start();

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function sudah_login() { return isset($_SESSION['id_peminjam']); }
function sudah_login_admin() { return isset($_SESSION['id_admin']); }

function flash($tipe, $pesan) { $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan]; }
function ambil_flash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect($path) { header('Location: ' . BASE_URL . $path); exit; }

function wajib_login() {
    if (sudah_login()) return;
    if (sudah_login_admin()) {
        flash('error', 'Halaman ini khusus untuk user.');
        redirect('/admin/dashboard.php');
    }
    flash('error', 'Silakan masuk dulu.');
    redirect('/login.php');
}

function wajib_admin() {
    if (sudah_login_admin()) return;
    if (sudah_login()) {
        flash('error', 'Halaman ini khusus untuk admin.');
        redirect('/user/dashboard.php');
    }
    flash('error', 'Silakan login sebagai admin dulu.');
    redirect('/login.php?role=admin');
}

// Mendukung hash bcrypt (akun baru) dan SHA-256 (data awal SQL)
function verifikasi_password($input, $hash) {
    return password_verify($input, $hash) || hash_equals($hash, hash('sha256', $input));
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function cek_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        flash('error', 'Sesi tidak valid, silakan coba lagi.');
        redirect('/index.php');
    }
}

// Label status loker yang konsisten (termasuk data lama 'Rusak' -> 'Diperbaiki')
function pastikan_skema_qris(mysqli $db) {
    if (!empty($_SESSION['qris_schema_ok'])) return;
    try {
        $dbNameRow = $db->query("SELECT DATABASE()")->fetch_row();
        $dbName = $dbNameRow[0] ?? '';
        if ($dbName === '') return;

        $q = $db->prepare("
            SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = ?
              AND ((TABLE_NAME = 'loker' AND COLUMN_NAME = 'Status_loker')
                OR (TABLE_NAME = 'peminjaman' AND COLUMN_NAME IN ('Status_Peminjaman', 'tanggal_pengembalian')))
        ");
        $q->bind_param('s', $dbName);
        $q->execute();
        $cols = $q->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($cols as $c) {
            $type = strtolower((string)$c['COLUMN_TYPE']);
            if ($c['TABLE_NAME'] === 'loker' && $c['COLUMN_NAME'] === 'Status_loker') {
                if (strpos($type, 'enum(') === 0 && (strpos($type, "'dipesan'") === false || strpos($type, "'diperbaiki'") === false)) {
                    $db->query("ALTER TABLE loker MODIFY Status_loker ENUM('Tersedia','Dipesan','Dipinjam','Diperbaiki','Rusak') NOT NULL DEFAULT 'Tersedia'");
                }
            } elseif ($c['TABLE_NAME'] === 'peminjaman' && $c['COLUMN_NAME'] === 'Status_Peminjaman') {
                if (strpos($type, 'enum(') === 0 && (strpos($type, "'menunggu validasi'") === false || strpos($type, "'menunggu kembali'") === false || strpos($type, "'dibatalkan'") === false)) {
                    $db->query("ALTER TABLE peminjaman MODIFY Status_Peminjaman ENUM('Menunggu Validasi','Dipinjam','Menunggu Kembali','Dikembalikan','Dibatalkan') NOT NULL DEFAULT 'Menunggu Validasi'");
                }
            } elseif ($c['TABLE_NAME'] === 'peminjaman' && $c['COLUMN_NAME'] === 'tanggal_pengembalian') {
                if (strtoupper((string)$c['IS_NULLABLE']) === 'NO') {
                    $db->query("ALTER TABLE peminjaman MODIFY tanggal_pengembalian DATE NULL");
                }
            }
        }
        $_SESSION['qris_schema_ok'] = true;
    } catch (Throwable $ex) {
        // Abaikan jika user DB tidak memiliki hak ALTER
    }
}

if (isset($db) && $db instanceof mysqli) {
    pastikan_skema_qris($db);
}

function label_status_loker($status) {
    return strcasecmp($status, 'Rusak') === 0 ? 'Diperbaiki' : $status;
}

function class_badge_loker($status) {
    $s = strtolower(trim((string)$status));
    if ($s === 'rusak' || $s === 'diperbaiki') return 'diperbaiki';
    if ($s === 'dipesan' || $s === 'menunggu validasi' || $s === 'menunggu kembali') return 'menunggu';
    if ($s === 'dibatalkan') return 'dibatalkan';
    return $s;
}

function tgl_indo($d) {
    return $d ? date('d M Y', strtotime($d)) : '-';
}

function format_nomor_peminjaman($idPeminjaman) {
    return 'Pmnjmn-' . (int)$idPeminjaman;
}

function format_nomor_pengembalian($idPeminjaman) {
    return 'pngmbln-' . (int)$idPeminjaman;
}

function format_nomor_transaksi($idPeminjaman, $status = '') {
    $st = strtolower(trim((string)$status));
    if ($st === 'menunggu kembali' || $st === 'dikembalikan') {
        return format_nomor_pengembalian($idPeminjaman);
    }
    return format_nomor_peminjaman($idPeminjaman);
}

function buat_kode_qris($aksi, $idPeminjam, $nomerLoker, $idPeminjaman) {
    $aksi = strtoupper($aksi) === 'KEMBALI' ? 'KEMBALI' : 'PINJAM';
    $nomorTransaksi = $aksi === 'KEMBALI'
        ? format_nomor_pengembalian($idPeminjaman)
        : format_nomor_peminjaman($idPeminjaman);
    return 'LOKERIN|' . $aksi . '|NO:' . $nomorTransaksi . '|ID:' . (int)$idPeminjam . '|LOKER:' . strtoupper(trim($nomerLoker)) . '|TX:' . (int)$idPeminjaman;
}

function parse_kode_qris($input) {
    $raw = trim((string)$input);
    $hasil = ['aksi' => '', 'id_peminjam' => 0, 'nomer_loker' => '', 'id_peminjaman' => 0];
    if ($raw === '') return $hasil;

    if (stripos($raw, 'LOKERIN|') === 0) {
        $parts = explode('|', $raw);
        $hasil['aksi'] = strtoupper($parts[1] ?? '');
        foreach ($parts as $p) {
            if (stripos($p, 'ID:') === 0) $hasil['id_peminjam'] = (int)substr($p, 3);
            elseif (stripos($p, 'LOKER:') === 0) $hasil['nomer_loker'] = strtoupper(trim(substr($p, 6)));
            elseif (stripos($p, 'TX:') === 0) $hasil['id_peminjaman'] = (int)substr($p, 3);
            elseif (stripos($p, 'NO:') === 0) {
                $no = trim(substr($p, 3));
                if (preg_match('/^pmnjmn-(\d+)$/i', $no, $m)) {
                    $hasil['id_peminjaman'] = (int)$m[1];
                } elseif (preg_match('/^pngmbln-(\d+)$/i', $no, $m)) {
                    $hasil['id_peminjaman'] = (int)$m[1];
                }
            }
        }
        return $hasil;
    }

    if (preg_match('/^pmnjmn-(\d+)$/i', $raw, $m)) {
        $hasil['aksi'] = 'PINJAM';
        $hasil['id_peminjaman'] = (int)$m[1];
        return $hasil;
    }

    if (preg_match('/^pngmbln-(\d+)$/i', $raw, $m)) {
        $hasil['aksi'] = 'KEMBALI';
        $hasil['id_peminjaman'] = (int)$m[1];
        return $hasil;
    }

    if (ctype_digit($raw)) {
        $hasil['id_peminjam'] = (int)$raw;
    }
    return $hasil;
}

// Ringkasan jumlah loker per status (total, tersedia, dipinjam, dipesan, diperbaiki)
function hitung_ringkasan_loker(mysqli $db) {
    $ringkasan = ['total' => 0, 'tersedia' => 0, 'dipinjam' => 0, 'dipesan' => 0, 'diperbaiki' => 0];
    $res = $db->query("SELECT Status_loker, COUNT(*) AS jml FROM loker GROUP BY Status_loker");
    while ($row = $res->fetch_assoc()) {
        $jml = (int)$row['jml'];
        $ringkasan['total'] += $jml;
        $st = strtolower(trim($row['Status_loker']));
        if ($st === 'tersedia') $ringkasan['tersedia'] += $jml;
        elseif ($st === 'dipinjam') $ringkasan['dipinjam'] += $jml;
        elseif ($st === 'dipesan') $ringkasan['dipesan'] += $jml;
        elseif ($st === 'diperbaiki' || $st === 'rusak') $ringkasan['diperbaiki'] += $jml;
    }
    return $ringkasan;
}

// Render 4 kartu ringkasan statistik gaya Dash UI (dipakai di dashboard user & admin)
function render_dash_stats(array $ringkasan) {
    $total = (int)$ringkasan['total'];
    $dipinjam = (int)$ringkasan['dipinjam'];
    $dipesan = (int)($ringkasan['dipesan'] ?? 0);
    $tersedia = (int)$ringkasan['tersedia'];
    $diperbaiki = (int)$ringkasan['diperbaiki'];
    $basis = max(1, $total);
    $pctDipinjam = (int)round(($dipinjam / $basis) * 100);
    $pctTersedia = (int)round(($tersedia / $basis) * 100);

    ob_start();
    ?>
    <div class="dash-stats">
      <div class="dash-stat-card">
        <div class="dash-stat-top">
          <span class="dash-stat-label">Total Loker</span>
          <span class="dash-stat-icon dash-ic-indigo" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
          </span>
        </div>
        <div class="dash-stat-val"><?= $total ?></div>
        <div class="dash-stat-meta"><b>Semua</b> unit loker</div>
      </div>

      <div class="dash-stat-card">
        <div class="dash-stat-top">
          <span class="dash-stat-label">Sedang Dipinjam</span>
          <span class="dash-stat-icon dash-ic-blue" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </span>
        </div>
        <div class="dash-stat-val"><?= $dipinjam ?></div>
        <div class="dash-stat-meta"><b><?= $pctDipinjam ?>%</b> terpakai<?= $dipesan > 0 ? ' &middot; ' . $dipesan . ' dipesan' : '' ?></div>
        <div class="dash-stat-bar" aria-hidden="true"><span class="dash-stat-bar-fill is-blue" style="width:<?= $pctDipinjam ?>%"></span></div>
      </div>

      <div class="dash-stat-card">
        <div class="dash-stat-top">
          <span class="dash-stat-label">Loker Tersedia</span>
          <span class="dash-stat-icon dash-ic-green" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          </span>
        </div>
        <div class="dash-stat-val"><?= $tersedia ?></div>
        <div class="dash-stat-meta"><b><?= $pctTersedia ?>%</b> siap dipinjam</div>
        <div class="dash-stat-bar" aria-hidden="true"><span class="dash-stat-bar-fill is-green" style="width:<?= $pctTersedia ?>%"></span></div>
      </div>

      <div class="dash-stat-card">
        <div class="dash-stat-top">
          <span class="dash-stat-label">Diperbaiki</span>
          <span class="dash-stat-icon dash-ic-amber" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          </span>
        </div>
        <div class="dash-stat-val"><?= $diperbaiki ?></div>
        <div class="dash-stat-meta">Unit dalam perbaikan</div>
      </div>
    </div>
    <?php
    return ob_get_clean();
}

// Render satu kartu loker model header berwarna (dipakai di dashboard & cek ketersediaan)
function render_kartu_loker(array $l, array $opsi = []) {
    $mode        = $opsi['mode'] ?? 'user';
    $idUserLogin = (int)($opsi['id_peminjam_login'] ?? 0);
    $punyaAktif  = !empty($opsi['punya_aktif']);

    $labelStatus = label_status_loker($l['Status_loker']);
    $badgeClass  = class_badge_loker($l['Status_loker']);
    $nomor       = $l['Nomer_loker'];

    $idPeminjamRow = (int)($l['Id_Peminjam'] ?? 0);
    $milikSendiri  = $idUserLogin > 0 && $idPeminjamRow === $idUserLogin;

    if ($badgeClass === 'tersedia') {
        $ket = 'Loker kosong dan siap digunakan untuk peminjaman.';
    } elseif ($badgeClass === 'menunggu') {
        $ket = $milikSendiri
            ? 'Pemesanan menunggu validasi QRIS oleh admin untuk pengambilan kunci.'
            : 'Loker sudah dipesan dan sedang menunggu validasi admin.';
    } elseif ($badgeClass === 'dipinjam') {
        $ket = $milikSendiri ? 'Loker ini sedang kamu pinjam.' : 'Loker sedang digunakan oleh peminjam lain.';
    } else {
        $ket = 'Loker sedang dalam perbaikan dan belum dapat dipinjam.';
    }

    $tampilPeminjam = ($mode === 'admin' || $milikSendiri) ? ($l['nama_peminjam'] ?? '') : '';
    $tampilTanggal  = ($mode === 'admin' || $milikSendiri) && !empty($l['tanggal_peminjaman'])
        ? tgl_indo($l['tanggal_peminjaman'])
        : '';

    if ($badgeClass === 'tersedia') {
        $subSingkat = 'Siap dipinjam sekarang';
    } elseif ($badgeClass === 'menunggu') {
        $subSingkat = $milikSendiri ? 'Menunggu validasi QRIS' : 'Sudah dipesan pengguna';
    } elseif ($badgeClass === 'dipinjam') {
        $subSingkat = $milikSendiri
            ? ('Dipinjam oleh kamu' . ($tampilTanggal !== '' ? ' · ' . $tampilTanggal : ''))
            : 'Sedang digunakan';
    } else {
        $subSingkat = 'Dalam pemeliharaan';
    }

    ob_start();
    ?>
    <div class="unit-card<?= $milikSendiri ? ' is-mine' : '' ?>" data-loker-card data-nomor="<?= e(strtolower($nomor)) ?>">
      <div class="unit-head is-<?= e($badgeClass) ?>">
        <span class="unit-code-label"><?= e($nomor) ?></span>
        <span class="unit-status-pill is-<?= e($badgeClass) ?>">
          <i class="unit-pill-dot" aria-hidden="true"></i><?= e($labelStatus) ?>
        </span>
      </div>
      <div class="unit-body">
        <div>
          <div class="unit-preview is-<?= e($badgeClass) ?>">
            <div class="unit-preview-bg" aria-hidden="true"></div>
            <?php if ($milikSendiri): ?>
              <span class="unit-mine-tag">Milik Kamu</span>
            <?php endif; ?>
            <div class="unit-locker-box" aria-hidden="true">
              <div class="unit-locker-vents"><span></span><span></span><span></span></div>
              <div class="unit-locker-tag"><?= e($nomor) ?></div>
              <div class="unit-locker-led is-<?= e($badgeClass) ?>"><i></i><b></b></div>
            </div>
          </div>
          <p class="unit-title">Loker <?= e($nomor) ?></p>
          <p class="unit-subtitle"><?= e($subSingkat) ?></p>
        </div>
        <div class="unit-actions">
          <button
            type="button"
            class="unit-btn unit-btn-detail"
            data-loker-detail
            data-nomor="<?= e($nomor) ?>"
            data-status="<?= e($labelStatus) ?>"
            data-peminjam="<?= e($tampilPeminjam) ?>"
            data-tanggal="<?= e($tampilTanggal) ?>"
            data-ket="<?= e($ket) ?>"
          >
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <span>Detail</span>
          </button>
          <?php if ($mode === 'admin'): ?>
            <a class="unit-btn unit-btn-edit" href="<?= BASE_URL ?>/admin/loker.php?status=<?= e($badgeClass) ?>">Kelola</a>
          <?php elseif ($l['Status_loker'] === 'Tersedia' && !$punyaAktif): ?>
            <form method="post" action="<?= BASE_URL ?>/user/pinjam.php" data-confirm="Pinjam loker <?= e($nomor) ?>?" data-confirm-title="Konfirmasi Peminjaman" data-confirm-ok="Pinjam">
              <?= csrf_field() ?>
              <input type="hidden" name="id_loker" value="<?= (int)$l['Id_loker'] ?>">
              <button class="unit-btn unit-btn-pinjam" type="submit">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                <span>Pinjam</span>
              </button>
            </form>
          <?php elseif (($l['Status_loker'] === 'Dipinjam' || $l['Status_loker'] === 'Dipesan') && $milikSendiri && !empty($l['id_peminjaman'])): ?>
            <a class="unit-btn unit-btn-kembali" href="<?= BASE_URL ?>/user/qris.php?id=<?= (int)$l['id_peminjaman'] ?>">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3h-3"/><path d="M14 20h7"/></svg>
              <span><?= $l['Status_loker'] === 'Dipesan' ? 'QRIS Pinjam' : 'QRIS Kembali' ?></span>
            </a>
          <?php elseif ($l['Status_loker'] === 'Tersedia'): ?>
            <button type="button" class="unit-btn unit-btn-disabled" disabled title="Kembalikan loker yang sedang dipinjam terlebih dahulu">Pinjam</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php
    return ob_get_clean();
}

// Ikon mata untuk kolom password (dipakai di login & register)
function input_password($name, $label, $extra = '', $withIcon = false) {
    $lockSvg = $withIcon
        ? '<svg class="input-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>'
        : '';
    $wrapClass = $withIcon ? 'pw-wrap has-icon' : 'pw-wrap';
    return '<label>' . e($label) . '</label>
    <div class="' . $wrapClass . '">' . $lockSvg . '
      <input type="password" name="' . e($name) . '" ' . $extra . ' required>
      <button type="button" class="pw-toggle" data-target="' . e($name) . '" aria-label="Lihat password">
        <svg class="eye-open" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="eye-off" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
      </button>
    </div>';
}
