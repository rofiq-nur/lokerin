<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
if (sudah_login_admin()) redirect('/admin/dashboard.php');
redirect('/login.php?role=admin');
