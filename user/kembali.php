<?php
// Proses ajukan pengembalian (menghasilkan QRIS Pengembalian) atau batalkan pengajuan sebelum diambil
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/user/dashboard.php');
cek_csrf();

$idPeminjam = (int)$_SESSION['id_peminjam'];
$idPinjam = (int)($_POST['id_peminjaman'] ?? 0);
$aksi = $_POST['aksi'] ?? 'kembalikan';

$db->begin_transaction();
try {
    $s = $db->prepare("SELECT Id_loker, Status_Peminjaman FROM peminjaman WHERE id_peminjaman = ? AND Id_Peminjam = ? FOR UPDATE");
    $s->bind_param('ii', $idPinjam, $idPeminjam);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if (!$row) throw new RuntimeException('Data peminjaman tidak ditemukan.');

    $idLoker = (int)$row['Id_loker'];
    $status = $row['Status_Peminjaman'];

    if ($aksi === 'batal') {
        if ($status !== 'Menunggu Validasi') {
            throw new RuntimeException('Hanya pengajuan yang belum divalidasi yang dapat dibatalkan.');
        }
        $updP = $db->prepare("UPDATE peminjaman SET Status_Peminjaman = 'Dibatalkan' WHERE id_peminjaman = ?");
        $updP->bind_param('i', $idPinjam);
        $updP->execute();

        $updL = $db->prepare("UPDATE loker SET Status_loker = 'Tersedia' WHERE Id_loker = ?");
        $updL->bind_param('i', $idLoker);
        $updL->execute();

        $db->commit();
        flash('success', 'Pengajuan peminjaman berhasil dibatalkan.');
        redirect('/user/dashboard.php');
    }

    if ($status !== 'Dipinjam' && $status !== 'Menunggu Kembali') {
        throw new RuntimeException('Loker ini belum divalidasi atau sudah dikembalikan.');
    }

    if ($status === 'Dipinjam') {
        $updP = $db->prepare("UPDATE peminjaman SET Status_Peminjaman = 'Menunggu Kembali' WHERE id_peminjaman = ?");
        $updP->bind_param('i', $idPinjam);
        $updP->execute();
    }

    $db->commit();
    flash('success', 'Tunjukkan QRIS Pengembalian ini kepada admin saat mengembalikan kunci.');
    redirect('/user/qris.php?id=' . $idPinjam);
} catch (RuntimeException $ex) {
    $db->rollback();
    flash('error', $ex->getMessage());
} catch (Throwable $ex) {
    $db->rollback();
    flash('error', 'Terjadi kesalahan pada database.');
}
redirect('/user/dashboard.php');
