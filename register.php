<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';
if (sudah_login_admin()) redirect('/admin/dashboard.php');
if (sudah_login()) redirect('/user/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telp  = trim($_POST['no_tlpn'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($nama === '' || $email === '' || $telp === '' || $pass === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!preg_match('/^[0-9+]{8,20}$/', $telp)) {
        $error = 'Nomor telepon harus 8-20 digit angka.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($pass !== $pass2) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $s = $db->prepare("SELECT 1 FROM peminjam WHERE email = ?");
        $s->bind_param('s', $email);
        $s->execute();
        if ($s->get_result()->num_rows > 0) {
            $error = 'Email sudah terdaftar.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $s = $db->prepare("INSERT INTO peminjam (Nama, email, Password, No_tlpn) VALUES (?,?,?,?)");
            $s->bind_param('ssss', $nama, $email, $hash, $telp);
            $s->execute();
            flash('success', 'Pendaftaran berhasil, silakan masuk.');
            redirect('/login.php');
        }
    }
}

$halaman_penuh = true;
$nav_melayang = true;
$judul = 'Daftar';
require __DIR__ . '/includes/header.php';
?>
<section class="glass-auth">
  <div class="glass-auth-bg" aria-hidden="true"></div>
  <div class="glass-card">
    <div class="glass-logo-wrap">
      <span class="glass-logo">
        <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Lokerin" height="36">
      </span>
    </div>

    <h2>Daftar Akun</h2>
    <p class="glass-sub">Buat akun baru untuk mulai meminjam loker.</p>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>
      <label>Nama lengkap</label>
      <input type="text" name="nama" value="<?= e($_POST['nama'] ?? '') ?>" maxlength="100" placeholder="Nama lengkap" required>
      <label>Email</label>
      <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" maxlength="100" placeholder="username@gmail.com" required>
      <label>No. telepon</label>
      <input type="tel" name="no_tlpn" value="<?= e($_POST['no_tlpn'] ?? '') ?>" maxlength="20" placeholder="08xxxxxxxxxx" required>
      <?= input_password('password', 'Password', 'minlength="6" placeholder="Minimal 6 karakter"') ?>
      <?= input_password('password2', 'Ulangi password', 'minlength="6" placeholder="Ulangi password"') ?>
      <button class="btn btn-block btn-glass-signin" type="submit">Daftar</button>
    </form>

    <p class="glass-alt">Sudah punya akun? <a href="<?= BASE_URL ?>/login.php">Masuk</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
