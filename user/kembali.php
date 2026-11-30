<?php
// Proses mengembalikan loker (hanya menerima POST)
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/user/dashboard.php');
cek_csrf();

$idPeminjam = $_SESSION['id_peminjam'];
$idPinjam = (int)($_POST['id_peminjaman'] ?? 0);

$db->begin_transaction();
try {
    $s = $db->prepare("SELECT Id_loker FROM peminjaman WHERE id_peminjaman = ? AND Id_Peminjam = ? AND Status_Peminjaman = 'Dipinjam' FOR UPDATE");
    $s->bind_param('ii', $idPinjam, $idPeminjam);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if (!$row) throw new RuntimeException('Data peminjaman tidak ditemukan.');
    $idLoker = (int)$row['Id_loker'];

    $today = date('Y-m-d');
    $s = $db->prepare("UPDATE peminjaman SET tanggal_pengembalian = ?, Status_Peminjaman = 'Dikembalikan' WHERE id_peminjaman = ?");
    $s->bind_param('si', $today, $idPinjam);
    $s->execute();

    $s = $db->prepare("UPDATE loker SET Status_loker = 'Tersedia' WHERE Id_loker = ?");
    $s->bind_param('i', $idLoker);
    $s->execute();

    $db->commit();
    flash('success', 'Loker berhasil dikembalikan.');
} catch (RuntimeException $ex) {
    $db->rollback();
    flash('error', $ex->getMessage());
} catch (Throwable $ex) {
    $db->rollback();
    flash('error', 'Terjadi kesalahan pada database.');
}
redirect('/user/dashboard.php');
