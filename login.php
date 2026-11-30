<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';
if (sudah_login()) redirect('/user/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $s = $db->prepare("SELECT Id_Peminjam, Nama, Password FROM peminjam WHERE email = ? LIMIT 1");
    $s->bind_param('s', $email);
    $s->execute();
    $u = $s->get_result()->fetch_assoc();

    // Mendukung hash bcrypt (akun baru dari register) dan SHA-256 (data awal SQL)
    $ok = $u && (password_verify($pass, $u['Password']) || hash_equals($u['Password'], hash('sha256', $pass)));
    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['id_peminjam'] = $u['Id_Peminjam'];
        $_SESSION['nama'] = $u['Nama'];
        flash('success', 'Selamat datang, ' . $u['Nama'] . '!');
        redirect('/user/dashboard.php');
    }
    $error = 'Email atau password salah.';
}

$judul = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-box card">
  <h2>Masuk</h2>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <label>Email</label>
    <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
    <?= input_password('password', 'Password') ?>
    <button class="btn btn-primary btn-block" type="submit">Masuk</button>
  </form>
  <p class="auth-alt">Belum punya akun? <a href="<?= BASE_URL ?>/register.php">Daftar</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
