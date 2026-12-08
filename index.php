<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

$sudahMasuk = sudah_login() || sudah_login_admin();
$tujuan = sudah_login_admin()
    ? BASE_URL . '/admin/dashboard.php'
    : (sudah_login() ? BASE_URL . '/user/dashboard.php' : BASE_URL . '/login.php');

// Contact person diambil dari tabel admin
$kontak = $db->query("SELECT Nama_admin, No_tlpn, Email FROM admin ORDER BY id_admin LIMIT 3")->fetch_all(MYSQLI_ASSOC);

function link_wa($no) {
    $d = preg_replace('/\D/', '', $no);
    return 'https://wa.me/' . (strpos($d, '0') === 0 ? '62' . substr($d, 1) : $d);
}

$halaman_penuh = true;
$nav_melayang = true; // navbar putih melayang di atas foto hero
$judul = 'Sistem Informasi Peminjaman Loker';
require __DIR__ . '/includes/header.php';
?>

<!-- ============ BERANDA ============ -->
<section id="beranda" class="hero">
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="hero-content">
    <p class="hero-welcome reveal" data-anim="zoom">Selamat datang di Lokerin</p>
    <h1 class="hero-title reveal" style="--d:.15s">SIMPAN AMAN.<span>PINJAM MUDAH.</span></h1>
    <p class="hero-text reveal" style="--d:.3s">Lokerin membantu kamu meminjam loker secara online. Lihat loker yang tersedia, pinjam dalam hitungan detik, lalu kembalikan saat selesai. Semua tercatat otomatis.</p>
    <div class="hero-actions reveal" style="--d:.45s">
      <a class="btn btn-hero" href="<?= $tujuan ?>"><?= $sudahMasuk ? 'Ke Dashboard' : 'Mulai Pinjam Loker' ?> <span aria-hidden="true">&rarr;</span></a>
      <a class="btn btn-ghost" href="#tentang">Lihat Cara Kerja</a>
    </div>
    <div class="hero-chips reveal" style="--d:.6s">
      <span><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>Barang aman</span>
      <span><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Tanpa antre</span>
      <span><svg viewBox="0 0 24 24"><path d="M5 12l4 4L19 6"/></svg>Tercatat otomatis</span>
    </div>
  </div>
  <a class="scroll-cue" href="#tentang" aria-label="Scroll ke bawah">&#8595;</a>
</section>

<!-- ============ TENTANG ============ -->
<section id="tentang" class="container section">
  <div class="center">
    <p class="kicker reveal" data-anim="zoom">Tentang</p>
    <h2 class="reveal" style="--d:.1s">Apa itu Lokerin?</h2>
    <p class="muted lead reveal" style="--d:.2s">Lokerin adalah sistem informasi peminjaman loker berbasis web. Kamu bisa melihat loker yang tersedia, meminjamnya, lalu mengembalikannya kapan saja. Semua tercatat otomatis, tanpa antre dan tanpa buku catatan manual.</p>
  </div>

  <h3 class="how-title reveal">Cara menggunakan</h3>
  <div class="steps4">
    <div class="step reveal" data-anim="flip"><span>1</span><h3>Pilih &amp; Pinjam</h3><p>Login, pilih loker tersedia, lalu ajukan peminjaman.</p></div>
    <div class="step reveal" data-anim="flip" style="--d:.12s"><span>2</span><h3>Dapat QRIS Pinjam</h3><p>Sistem membuat QRIS berisi ID peminjam dan nomor loker.</p></div>
    <div class="step reveal" data-anim="flip" style="--d:.24s"><span>3</span><h3>Validasi &amp; Ambil Kunci</h3><p>Tunjukkan QRIS ke admin di lokasi; setelah di-scan loker berstatus dipinjam.</p></div>
    <div class="step reveal" data-anim="flip" style="--d:.36s"><span>4</span><h3>QRIS Pengembalian</h3><p>Saat mengembalikan kunci, tunjukkan QRIS Pengembalian agar loker tersedia lagi.</p></div>
  </div>
</section>

<!-- ============ AJAKAN LOGIN ============ -->
<section class="cta-band reveal-band">
  <div class="container">
    <h2 class="reveal" data-anim="zoom">Siap menyimpan barangmu dengan aman?</h2>
    <p class="reveal" style="--d:.1s">Login untuk melihat loker yang tersedia dan mulai meminjam.</p>
    <a class="btn btn-light reveal" style="--d:.2s" href="<?= $tujuan ?>"><?= $sudahMasuk ? 'Ke Dashboard' : 'Login untuk Meminjam' ?></a>
  </div>
</section>

<!-- ============ KONTAK ============ -->
<section id="kontak" class="container section last">
  <div class="center">
    <p class="kicker reveal" data-anim="zoom">Kontak</p>
    <h2 class="reveal" style="--d:.1s">Contact Person</h2>
    <p class="muted lead reveal" style="--d:.2s">Ada kendala dengan loker atau akunmu? Hubungi pengelola berikut.</p>
  </div>
  <div class="cp-grid">
    <?php foreach ($kontak as $i => $k): ?>
      <div class="cp reveal" data-anim="<?= ['left', 'up', 'right'][$i % 3] ?>" style="--d:<?= $i * 0.12 ?>s">
        <div class="cp-avatar"><?= e(strtoupper(substr($k['Nama_admin'], 0, 1))) ?></div>
        <h3><?= e($k['Nama_admin']) ?></h3>
        <small>Pengelola Loker</small>
        <p><?= e($k['No_tlpn']) ?><br><?= e($k['Email']) ?></p>
        <a class="btn btn-outline btn-sm" href="<?= e(link_wa($k['No_tlpn'])) ?>" target="_blank" rel="noopener">Chat WhatsApp</a>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
