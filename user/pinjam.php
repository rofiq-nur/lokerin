<?php
// Proses meminjam loker: membuat transaksi Menunggu Validasi dan mengarahkan ke QRIS Peminjaman
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/user/ketersediaan.php');
cek_csrf();

$idPeminjam = (int)$_SESSION['id_peminjam'];
$idLoker = (int)($_POST['id_loker'] ?? 0);

$db->begin_transaction();
try {
    $s = $db->prepare("SELECT COUNT(*) FROM peminjaman WHERE Id_Peminjam = ? AND Status_Peminjaman IN ('Menunggu Validasi', 'Dipinjam', 'Menunggu Kembali')");
    $s->bind_param('i', $idPeminjam);
    $s->execute();
    if ($s->get_result()->fetch_row()[0] > 0) {
        throw new RuntimeException('Kamu masih memiliki peminjaman atau pemesanan loker yang aktif.');
    }

    $s = $db->prepare("SELECT Status_loker FROM loker WHERE Id_loker = ? FOR UPDATE");
    $s->bind_param('i', $idLoker);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if (!$row || $row['Status_loker'] !== 'Tersedia') {
        throw new RuntimeException('Loker ini tidak tersedia.');
    }

    $admin = $db->query("SELECT id_admin FROM admin ORDER BY id_admin LIMIT 1")->fetch_row();
    if (!$admin) throw new RuntimeException('Belum ada admin terdaftar.');
    $idAdmin = (int)$admin[0];

    $today = date('Y-m-d');
    $s = $db->prepare("INSERT INTO peminjaman (tanggal_peminjaman, Status_Peminjaman, id_admin, Id_loker, Id_Peminjam) VALUES (?, 'Menunggu Validasi', ?, ?, ?)");
    $s->bind_param('siii', $today, $idAdmin, $idLoker, $idPeminjam);
    $s->execute();
    $idPinjam = (int)$db->insert_id;

    $s = $db->prepare("UPDATE loker SET Status_loker = 'Dipesan' WHERE Id_loker = ?");
    $s->bind_param('i', $idLoker);
    $s->execute();

    $db->commit();
    flash('success', 'Peminjaman dibuat! Tunjukkan QRIS Peminjaman ini kepada admin untuk mengambil kunci.');
    redirect('/user/qris.php?id=' . $idPinjam);
} catch (RuntimeException $ex) {
    $db->rollback();
    flash('error', $ex->getMessage());
} catch (Throwable $ex) {
    $db->rollback();
    flash('error', 'Terjadi kesalahan pada database.');
}
redirect('/user/ketersediaan.php');
