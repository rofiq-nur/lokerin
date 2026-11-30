<?php
// ===== KONFIGURASI DATABASE (ubah di sini kalau perlu) =====
define('BASE_URL', '/lokerin'); // nama folder project di htdocs
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_loker';

date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Koneksi database gagal. Pastikan MySQL menyala dan database db_loker sudah di-import.');
}
