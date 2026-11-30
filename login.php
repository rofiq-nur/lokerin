<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

$role = ($_REQUEST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';

if (sudah_login_admin() && $role === 'admin') redirect('/admin/dashboard.php');
if (sudah_login() && $role === 'user' && !isset($_GET['role'])) redirect('/user/dashboard.php');
if (sudah_login_admin() && !isset($_GET['role'])) redirect('/admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($role === 'admin') {
        $s = $db->prepare("SELECT id_admin, Nama_admin, Password FROM admin WHERE Email = ? LIMIT 1");
        $s->bind_param('s', $email);
        $s->execute();
        $u = $s->get_result()->fetch_assoc();

        if ($u && verifikasi_password($pass, $u['Password'])) {
            session_regenerate_id(true);
            unset($_SESSION['id_peminjam'], $_SESSION['nama']);
            $_SESSION['id_admin'] = (int)$u['id_admin'];
            $_SESSION['nama_admin'] = $u['Nama_admin'];
            flash('success', 'Selamat datang, Admin ' . $u['Nama_admin'] . '!');
            redirect('/admin/dashboard.php');
        }
        $error = 'Email atau password admin salah.';
    } else {
        $s = $db->prepare("SELECT Id_Peminjam, Nama, Password FROM peminjam WHERE email = ? LIMIT 1");
        $s->bind_param('s', $email);
        $s->execute();
        $u = $s->get_result()->fetch_assoc();

        if ($u && verifikasi_password($pass, $u['Password'])) {
            session_regenerate_id(true);
            unset($_SESSION['id_admin'], $_SESSION['nama_admin']);
            $_SESSION['id_peminjam'] = (int)$u['Id_Peminjam'];
            $_SESSION['nama'] = $u['Nama'];
            flash('success', 'Selamat datang, ' . $u['Nama'] . '!');
            redirect('/user/dashboard.php');
        }
        $error = 'Email atau password user salah.';
    }
}

$isAdmin = $role === 'admin';
$halaman_penuh = true;
$nav_melayang = true;
$judul = $isAdmin ? 'Login Admin' : 'Login User';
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

    <div class="glass-role-tabs" role="tablist" aria-label="Pilih jenis login">
      <a class="glass-role-tab<?= !$isAdmin ? ' active' : '' ?>" href="<?= BASE_URL ?>/login.php?role=user">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        User
      </a>
      <a class="glass-role-tab<?= $isAdmin ? ' active' : '' ?>" href="<?= BASE_URL ?>/login.php?role=admin">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        Admin
      </a>
    </div>

    <h2><?= $isAdmin ? 'Login Admin' : 'Login' ?></h2>
    <p class="glass-sub"><?= $isAdmin ? 'Masuk menggunakan akun pengelola loker.' : 'Masuk untuk meminjam dan memantau loker.' ?></p>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <input type="hidden" name="role" value="<?= e($role) ?>">

      <label>Email</label>
      <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="<?= $isAdmin ? 'admin@loker.com' : 'username@gmail.com' ?>" required>

      <?= input_password('password', 'Password', 'placeholder="Password"') ?>

      <button class="btn btn-block btn-glass-signin" type="submit">Masuk</button>
    </form>

    <p class="glass-alt">
      <?php if (!$isAdmin): ?>
        Belum punya akun? <a href="<?= BASE_URL ?>/register.php">Daftar gratis</a>
      <?php else: ?>
        Ingin meminjam loker? <a href="<?= BASE_URL ?>/login.php?role=user">Login sebagai User</a>
      <?php endif; ?>
    </p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
