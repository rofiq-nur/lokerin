<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi_form'] ?? '') === 'batal') {
    cek_csrf();
    $idPinjam = (int)($_POST['id_peminjaman'] ?? 0);
    $db->begin_transaction();
    try {
        $s = $db->prepare("SELECT Id_loker, Status_Peminjaman FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE");
        $s->bind_param('i', $idPinjam);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if (!$row || $row['Status_Peminjaman'] !== 'Menunggu Validasi') {
            throw new RuntimeException('Hanya pengajuan yang belum divalidasi yang dapat dibatalkan.');
        }
        $idAdmin = (int)$_SESSION['id_admin'];
        $idLoker = (int)$row['Id_loker'];
        $updP = $db->prepare("UPDATE peminjaman SET Status_Peminjaman = 'Dibatalkan', id_admin = ? WHERE id_peminjaman = ?");
        $updP->bind_param('ii', $idAdmin, $idPinjam);
        $updP->execute();

        $updL = $db->prepare("UPDATE loker SET Status_loker = 'Tersedia' WHERE Id_loker = ?");
        $updL->bind_param('i', $idLoker);
        $updL->execute();

        $db->commit();
        flash('success', 'Pengajuan peminjaman dibatalkan. Loker kini tersedia kembali.');
    } catch (RuntimeException $ex) {
        $db->rollback();
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        $db->rollback();
        flash('error', 'Gagal membatalkan pengajuan.');
    }
    redirect('/admin/validasi.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi_form'] ?? '') === 'validasi') {
    cek_csrf();

    $kodeRaw = trim($_POST['kode_qris'] ?? '');
    $manualRaw = trim($_POST['nomor_transaksi'] ?? '');
    $parsed  = parse_kode_qris($kodeRaw !== '' ? $kodeRaw : $manualRaw);

    $idPinjam    = (int)($_POST['id_peminjaman'] ?? 0);
    if ($idPinjam <= 0 && $parsed['id_peminjaman'] > 0) $idPinjam = $parsed['id_peminjaman'];

    $idPeminjam  = (int)($_POST['id_peminjam'] ?? 0);
    if ($idPeminjam <= 0 && $parsed['id_peminjam'] > 0) $idPeminjam = $parsed['id_peminjam'];

    $nomerLoker  = strtoupper(trim($_POST['nomer_loker'] ?? ''));
    if ($nomerLoker === '' && $parsed['nomer_loker'] !== '') $nomerLoker = $parsed['nomer_loker'];

    $aksiQris = $parsed['aksi']; // 'PINJAM', 'KEMBALI', atau '' (input manual)
    if ($aksiQris === '') {
        $jenisManual = strtoupper(trim($_POST['jenis_validasi'] ?? ''));
        if ($jenisManual === 'PINJAM' || $jenisManual === 'KEMBALI') {
            $aksiQris = $jenisManual;
        }
    }

    $db->begin_transaction();
    try {
        if ($idPinjam > 0) {
            $s = $db->prepare("
                SELECT p.id_peminjaman, p.Status_Peminjaman, p.Id_loker, p.Id_Peminjam,
                       l.Nomer_loker, u.Nama
                FROM peminjaman p
                JOIN loker l ON l.Id_loker = p.Id_loker
                JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
                WHERE p.id_peminjaman = ?
                FOR UPDATE
            ");
            $s->bind_param('i', $idPinjam);
        } elseif ($idPeminjam > 0) {
            $sqlCari = "
                SELECT p.id_peminjaman, p.Status_Peminjaman, p.Id_loker, p.Id_Peminjam,
                       l.Nomer_loker, u.Nama
                FROM peminjaman p
                JOIN loker l ON l.Id_loker = p.Id_loker
                JOIN peminjam u ON u.Id_Peminjam = p.Id_Peminjam
                WHERE p.Id_Peminjam = ?
                  AND p.Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali')
            ";
            if ($nomerLoker !== '') {
                $sqlCari .= " AND UPPER(l.Nomer_loker) = ?";
            }
            $sqlCari .= " ORDER BY p.id_peminjaman DESC LIMIT 1 FOR UPDATE";
            $s = $db->prepare($sqlCari);
            if ($nomerLoker !== '') {
                $s->bind_param('is', $idPeminjam, $nomerLoker);
            } else {
                $s->bind_param('i', $idPeminjam);
            }
        } else {
            throw new RuntimeException('Masukkan Nomor Peminjaman (misal Pmnjmn-1), Nomor Pengembalian (misal pngmbln-1), atau scan QRIS yang valid.');
        }

        $s->execute();
        $tx = $s->get_result()->fetch_assoc();
        if (!$tx) {
            throw new RuntimeException('Tidak ditemukan transaksi peminjaman atau pengembalian aktif untuk data tersebut.');
        }

        if ($idPeminjam > 0 && (int)$tx['Id_Peminjam'] !== $idPeminjam) {
            throw new RuntimeException('ID Peminjam pada QRIS tidak cocok dengan transaksi.');
        }
        if ($nomerLoker !== '' && strtoupper($tx['Nomer_loker']) !== $nomerLoker) {
            throw new RuntimeException('Nomor loker tidak cocok dengan transaksi.');
        }

        $st = $tx['Status_Peminjaman'];
        $idAdmin = (int)$_SESSION['id_admin'];
        $today = date('Y-m-d');
        $txId = (int)$tx['id_peminjaman'];
        $idLoker = (int)$tx['Id_loker'];

        if ($st === 'Menunggu Validasi') {
            if ($aksiQris === 'KEMBALI') {
                throw new RuntimeException('Transaksi ini masih menunggu validasi pengambilan kunci, belum dapat dikembalikan.');
            }
            $updP = $db->prepare("UPDATE peminjaman SET Status_Peminjaman = 'Dipinjam', tanggal_peminjaman = ?, id_admin = ? WHERE id_peminjaman = ?");
            $updP->bind_param('sii', $today, $idAdmin, $txId);
            $updP->execute();

            $updL = $db->prepare("UPDATE loker SET Status_loker = 'Dipinjam' WHERE Id_loker = ?");
            $updL->bind_param('i', $idLoker);
            $updL->execute();

            $db->commit();
            flash('success', 'Validasi peminjaman berhasil! ' . format_nomor_peminjaman($txId) . ' — Loker ' . $tx['Nomer_loker'] . ' (' . $tx['Nama'] . ') kini berstatus Dipinjam.');
        } elseif ($st === 'Dipinjam' || $st === 'Menunggu Kembali') {
            if ($aksiQris === 'PINJAM') {
                throw new RuntimeException('QRIS / Nomor Peminjaman ini sudah divalidasi sebelumnya (status: ' . $st . '). Gunakan Nomor Pengembalian (' . format_nomor_pengembalian($txId) . ') atau QRIS Pengembalian.');
            }
            $updP = $db->prepare("UPDATE peminjaman SET Status_Peminjaman = 'Dikembalikan', tanggal_pengembalian = ?, id_admin = ? WHERE id_peminjaman = ?");
            $updP->bind_param('sii', $today, $idAdmin, $txId);
            $updP->execute();

            $updL = $db->prepare("UPDATE loker SET Status_loker = 'Tersedia' WHERE Id_loker = ?");
            $updL->bind_param('i', $idLoker);
            $updL->execute();

            $db->commit();
            flash('success', 'Validasi pengembalian berhasil! ' . format_nomor_pengembalian($txId) . ' — Loker ' . $tx['Nomer_loker'] . ' berstatus Dikembalikan dan tersedia kembali.');
        } else {
            throw new RuntimeException('Transaksi ini sudah selesai (' . $st . ').');
        }
    } catch (RuntimeException $ex) {
        $db->rollback();
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        $db->rollback();
        flash('error', 'Terjadi kesalahan saat memvalidasi QRIS.');
    }
    redirect('/admin/validasi.php');
}

$judul = 'Validasi QRIS';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Validasi QRIS Peminjaman &amp; Pengembalian</h1>

<div class="scan-grid">
  <div class="card">
    <h3 style="margin:0 0 10px">Scan QRIS via Kamera</h3>
    <div class="scan-video-wrap">
      <video id="scanVideo" autoplay playsinline muted></video>
      <div class="scan-reticle" aria-hidden="true"></div>
    </div>
    <p class="scan-status" id="scanStatus">Klik tombol di bawah untuk mengaktifkan kamera dan mengarahkan QRIS pengguna.</p>
    <div id="cameraSelectWrap" style="display:none;margin-bottom:10px">
      <label for="cameraSelect" style="margin:0 0 4px">Pilih Kamera</label>
      <select id="cameraSelect"></select>
    </div>
    <div class="inline-form">
      <button type="button" class="btn btn-primary btn-sm" id="btnStartScan">Aktifkan Kamera</button>
      <button type="button" class="btn btn-outline btn-sm" id="btnStopScan" style="display:none">Matikan Kamera</button>
      <button type="button" class="btn btn-outline btn-sm" id="btnScanFile">Scan dari Gambar</button>
      <input type="file" id="qrFileInput" accept="image/*" capture="environment" style="display:none">
    </div>
    <div id="secureContextHint" style="display:none;margin-top:10px"></div>

    <form method="post" id="qrScanForm" style="margin-top:16px">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi_form" value="validasi">
      <label>Kode QRIS (otomatis terisi saat scan / tempel manual)</label>
      <div class="inline-form">
        <input type="text" name="kode_qris" id="kodeQrisInput" placeholder="LOKERIN|PINJAM|NO:Pmnjmn-1|ID:1|LOKER:A01|TX:1" style="flex:1;min-width:200px">
        <button class="btn btn-primary btn-sm" type="submit">Validasi QRIS</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h3 style="margin:0 0 8px">Input Manual Nomor Peminjaman / Pengembalian</h3>
    <p class="muted" style="margin:0 0 14px;font-size:14px">
      Jika browser tidak memiliki akses kamera, masukkan <strong>Nomor Peminjaman</strong> (contoh: <code>Pmnjmn-1</code>) atau <strong>Nomor Pengembalian</strong> (contoh: <code>pngmbln-1</code>).
    </p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi_form" value="validasi">
      <label>Nomor Peminjaman / Pengembalian</label>
      <input type="text" name="nomor_transaksi" placeholder="Contoh: Pmnjmn-1 atau pngmbln-1" required>
      <label>Nomor Loker (opsional)</label>
      <input type="text" name="nomer_loker" maxlength="10" placeholder="Contoh: A01">
      <label>Jenis Validasi</label>
      <select name="jenis_validasi">
        <option value="">Otomatis sesuai nomor / status transaksi</option>
        <option value="PINJAM">Validasi Peminjaman (Ambil Kunci)</option>
        <option value="KEMBALI">Validasi Pengembalian (Kembalikan Kunci)</option>
      </select>
      <button class="btn btn-primary btn-block" type="submit" style="margin-top:18px">Validasi Manual Sekarang</button>
    </form>
  </div>
</div>

<div class="scan-grid">
  <div class="card row-between">
    <div>
      <strong>Menunggu Validasi Peminjaman</strong>
      <div class="muted" style="font-size:13.5px">Lihat dan validasi antrean pengambilan kunci loker.</div>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/admin/peminjaman.php">Buka Data Peminjaman &rarr;</a>
  </div>
  <div class="card row-between">
    <div>
      <strong>Menunggu Validasi Pengembalian</strong>
      <div class="muted" style="font-size:13.5px">Lihat dan validasi antrean pengembalian kunci loker.</div>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/pengembalian.php">Buka Data Pengembalian &rarr;</a>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var video = document.getElementById('scanVideo');
  var statusEl = document.getElementById('scanStatus');
  var btnStart = document.getElementById('btnStartScan');
  var btnStop = document.getElementById('btnStopScan');
  var cameraWrap = document.getElementById('cameraSelectWrap');
  var cameraSelect = document.getElementById('cameraSelect');
  var btnScanFile = document.getElementById('btnScanFile');
  var qrFileInput = document.getElementById('qrFileInput');
  var secureHint = document.getElementById('secureContextHint');
  var kodeInput = document.getElementById('kodeQrisInput');
  var qrForm = document.getElementById('qrScanForm');

  var canvas = document.createElement('canvas');
  var ctx = canvas.getContext('2d', { willReadFrequently: true });
  var stream = null;
  var scanTimer = null;
  var scanning = false;

  function hasNativeDetector() {
    return typeof window.BarcodeDetector === 'function';
  }

  function showLocalhostHint(labelText) {
    var localhostUrl = 'http://localhost' + window.location.pathname + window.location.search;
    secureHint.innerHTML = '';
    var link = document.createElement('a');
    link.className = 'btn btn-outline btn-sm';
    link.href = localhostUrl;
    link.textContent = labelText;
    secureHint.appendChild(link);
    secureHint.style.display = 'block';
  }

  function setStatus(msg, isErr) {
    statusEl.textContent = msg;
    statusEl.style.color = isErr ? '#b91c1c' : '';
  }

  function stopCamera() {
    scanning = false;
    if (scanTimer) {
      clearTimeout(scanTimer);
      scanTimer = null;
    }
    if (stream) {
      stream.getTracks().forEach(function (t) { t.stop(); });
      stream = null;
    }
    video.srcObject = null;
    btnStart.style.display = 'inline-block';
    btnStop.style.display = 'none';
  }

  function submitDecoded(val) {
    stopCamera();
    kodeInput.value = val;
    setStatus('QRIS terbaca: ' + val + '. Memvalidasi...', false);
    qrForm.submit();
  }

  async function populateCameras(activeDeviceId) {
    if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
    try {
      var devices = await navigator.mediaDevices.enumerateDevices();
      var cams = devices.filter(function (d) { return d.kind === 'videoinput'; });
      if (cams.length <= 1) {
        cameraWrap.style.display = 'none';
        return;
      }
      cameraSelect.innerHTML = '';
      cams.forEach(function (cam, idx) {
        var opt = document.createElement('option');
        opt.value = cam.deviceId;
        opt.textContent = cam.label || ('Kamera ' + (idx + 1));
        if (activeDeviceId && cam.deviceId === activeDeviceId) opt.selected = true;
        cameraSelect.appendChild(opt);
      });
      cameraWrap.style.display = 'block';
    } catch (e) {
      // Abaikan jika browser membatasi enumerateDevices
    }
  }

  function decodeFrameWithJsQR(source, width, height) {
    if (typeof window.jsQR !== 'function' || !ctx || !width || !height) return null;
    var maxSide = 720;
    var scale = Math.min(1, maxSide / Math.max(width, height));
    var w = Math.max(1, Math.round(width * scale));
    var h = Math.max(1, Math.round(height * scale));
    if (canvas.width !== w || canvas.height !== h) {
      canvas.width = w;
      canvas.height = h;
    }
    ctx.drawImage(source, 0, 0, w, h);
    var imgData = ctx.getImageData(0, 0, w, h);
    var res = window.jsQR(imgData.data, w, h, { inversionAttempts: 'attemptBoth' });
    return res && res.data ? res.data.trim() : null;
  }

  async function runScanLoop(detector) {
    if (!scanning || !stream) return;
    try {
      if (video.readyState >= 2 && video.videoWidth > 0 && video.videoHeight > 0) {
        if (detector) {
          var codes = await detector.detect(video);
          if (codes && codes.length && codes[0].rawValue) {
            var val = codes[0].rawValue.trim();
            if (val) {
              submitDecoded(val);
              return;
            }
          }
        } else if (typeof window.jsQR === 'function') {
          var decoded = decodeFrameWithJsQR(video, video.videoWidth, video.videoHeight);
          if (decoded) {
            submitDecoded(decoded);
            return;
          }
        }
      }
    } catch (err) {
      // Jika BarcodeDetector gagal pada frame/browser tertentu, fallback ke jsQR
      if (detector && typeof window.jsQR === 'function') {
        detector = null;
      }
    }
    if (scanning) {
      scanTimer = setTimeout(function () { runScanLoop(detector); }, 250);
    }
  }

  async function openCameraStream(deviceId) {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      if (!window.isSecureContext && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
        setStatus('Kamera diblokir karena alamat belum menggunakan localhost atau HTTPS.', true);
        showLocalhostHint('Buka via localhost agar kamera aktif');
      } else {
        setStatus('Browser tidak mendukung akses kamera. Gunakan Scan dari Gambar atau Input Manual ID Peminjam.', true);
      }
      return;
    }

    stopCamera();
    setStatus('Menghubungkan ke kamera...', false);

    var attempts = [];
    if (deviceId) {
      attempts.push({ video: { deviceId: { exact: deviceId } }, audio: false });
    }
    attempts.push({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
    attempts.push({ video: true, audio: false });

    var lastErr = null;
    for (var i = 0; i < attempts.length; i++) {
      try {
        stream = await navigator.mediaDevices.getUserMedia(attempts[i]);
        break;
      } catch (err) {
        lastErr = err;
        if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) {
          break;
        }
      }
    }

    if (!stream) {
      var name = lastErr ? lastErr.name : '';
      if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
        setStatus('Izin kamera ditolak. Izinkan akses kamera pada ikon gembok di address bar browser, lalu klik Aktifkan Kamera lagi.', true);
      } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
        setStatus('Perangkat kamera tidak ditemukan. Pastikan webcam terpasang atau gunakan Input Manual ID Peminjam.', true);
      } else if (name === 'NotReadableError' || name === 'TrackStartError') {
        setStatus('Kamera sedang dipakai oleh aplikasi atau tab lain. Tutup aplikasi lain lalu coba lagi.', true);
      } else {
        setStatus('Gagal menghubungkan kamera (' + (name || 'Error') + '). Gunakan Input Manual ID Peminjam di samping.', true);
      }
      return;
    }

    video.setAttribute('playsinline', '');
    video.muted = true;
    video.srcObject = stream;
    try {
      await video.play();
    } catch (playErr) {
      // Abaikan jika browser sudah autoplay
    }

    var track = stream.getVideoTracks()[0];
    var settings = track && track.getSettings ? track.getSettings() : {};
    await populateCameras(settings.deviceId || deviceId || '');

    btnStart.style.display = 'none';
    btnStop.style.display = 'inline-block';
    scanning = true;

    var detector = null;
    if (hasNativeDetector()) {
      try {
        detector = new window.BarcodeDetector({ formats: ['qr_code'] });
      } catch (e) {
        detector = null;
      }
    }

    if (detector || typeof window.jsQR === 'function') {
      setStatus('Kamera terhubung. Arahkan QRIS pengguna ke dalam kotak...', false);
      runScanLoop(detector);
    } else {
      setStatus('Kamera terhubung, namun decoder QR offline tidak tersedia (koneksi internet dibutuhkan untuk jsQR). Gunakan Input Manual ID Peminjam di samping.', true);
    }
  }

  if (!window.isSecureContext && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
    setStatus('Untuk mengakses kamera, buka halaman ini melalui localhost atau HTTPS.', true);
    showLocalhostHint('Buka via localhost');
  } else if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    setStatus('Kamera tidak didukung di browser ini. Gunakan Scan dari Gambar atau Input Manual ID Peminjam.', true);
  }

  btnStop.addEventListener('click', function () {
    stopCamera();
    setStatus('Kamera dimatikan.', false);
  });

  btnStart.addEventListener('click', function () {
    openCameraStream(cameraSelect.value || '');
  });

  cameraSelect.addEventListener('change', function () {
    if (stream) {
      openCameraStream(cameraSelect.value);
    }
  });

  btnScanFile.addEventListener('click', function () {
    qrFileInput.click();
  });

  qrFileInput.addEventListener('change', function () {
    var file = qrFileInput.files && qrFileInput.files[0];
    if (!file) return;
    var img = new Image();
    var objUrl = URL.createObjectURL(file);
    img.onload = async function () {
      try {
        var val = null;
        if (hasNativeDetector()) {
          try {
            var det = new window.BarcodeDetector({ formats: ['qr_code'] });
            var codes = await det.detect(img);
            if (codes && codes.length && codes[0].rawValue) val = codes[0].rawValue.trim();
          } catch (e) {}
        }
        if (!val && typeof window.jsQR === 'function') {
          val = decodeFrameWithJsQR(img, img.naturalWidth || img.width, img.naturalHeight || img.height);
        }
        if (val) {
          submitDecoded(val);
        } else {
          setStatus('QRIS tidak terbaca pada gambar tersebut. Pastikan gambar jelas atau gunakan Input Manual ID Peminjam.', true);
        }
      } finally {
        URL.revokeObjectURL(objUrl);
        qrFileInput.value = '';
      }
    };
    img.onerror = function () {
      URL.revokeObjectURL(objUrl);
      qrFileInput.value = '';
      setStatus('Gagal membaca file gambar.', true);
    };
    img.src = objUrl;
  });

  window.addEventListener('beforeunload', stopCamera);
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
