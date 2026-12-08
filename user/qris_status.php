<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=UTF-8');

if (!sudah_login()) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

$idPeminjam = (int)$_SESSION['id_peminjam'];
$idTx = (int)($_GET['id'] ?? 0);
if ($idTx <= 0) {
    echo json_encode(['ok' => false]);
    exit;
}

$s = $db->prepare("
    SELECT p.Status_Peminjaman, l.Status_loker
    FROM peminjaman p
    JOIN loker l ON l.Id_loker = p.Id_loker
    WHERE p.id_peminjaman = ? AND p.Id_Peminjam = ?
    LIMIT 1
");
$s->bind_param('ii', $idTx, $idPeminjam);
$s->execute();
$row = $s->get_result()->fetch_assoc();

if (!$row) {
    echo json_encode(['ok' => false]);
    exit;
}

echo json_encode([
    'ok' => true,
    'status_peminjaman' => $row['Status_Peminjaman'],
    'status_loker' => $row['Status_loker'],
]);
