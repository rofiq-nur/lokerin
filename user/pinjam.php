<?php
// Proses meminjam loker (hanya menerima POST)
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/user/ketersediaan.php');
cek_csrf();

$idPeminjam = $_SESSION['id_peminjam'];
$idLoker = (int)($_POST['id_loker'] ?? 0);

$db->begin_transaction();
try {
    $s = $db->prepare("SELECT COUNT(*) FROM peminjaman WHERE Id_Peminjam = ? AND Status_Peminjaman = 'Dipinjam'");
    $s->bind_param('i', $idPeminjam);
    $s->execute();
    if ($s->get_result()->fetch_row()[0] > 0) throw new RuntimeException('Kamu masih meminjam satu loker. Kembalikan dulu.');

    $s = $db->prepare("SELECT Status_loker FROM loker WHERE Id_loker = ? FOR UPDATE");
    $s->bind_param('i', $idLoker);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if (!$row || $row['Status_loker'] !== 'Tersedia') throw new RuntimeException('Loker ini tidak tersedia.');

    // Kolom id_admin wajib diisi (foreign key), jadi dipakai admin pertama sebagai penanggung jawab
    $admin = $db->query("SELECT id_admin FROM admin ORDER BY id_admin LIMIT 1")->fetch_row();
    if (!$admin) throw new RuntimeException('Belum ada admin terdaftar.');
    $idAdmin = (int)$admin[0];

    $today = date('Y-m-d');
    $s = $db->prepare("INSERT INTO peminjaman (tanggal_peminjaman, Status_Peminjaman, id_admin, Id_loker, Id_Peminjam) VALUES (?, 'Dipinjam', ?, ?, ?)");
    $s->bind_param('siii', $today, $idAdmin, $idLoker, $idPeminjam);
    $s->execute();

    $s = $db->prepare("UPDATE loker SET Status_loker = 'Dipinjam' WHERE Id_loker = ?");
    $s->bind_param('i', $idLoker);
    $s->execute();

    $db->commit();
    flash('success', 'Loker berhasil dipinjam.');
    redirect('/user/dashboard.php');
} catch (RuntimeException $ex) {
    $db->rollback();
    flash('error', $ex->getMessage());
} catch (Throwable $ex) {
    $db->rollback();
    flash('error', 'Terjadi kesalahan pada database.');
}
redirect('/user/ketersediaan.php');
