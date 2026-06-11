<?php
// config/config.example.php
date_default_timezone_set("Asia/Jakarta");

$_host = (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost');
$_proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_script = $_SERVER['SCRIPT_NAME'] ?? '/';
$_parts = explode('/', trim($_script, '/'));
$_root = '';
if (!empty($_parts[0])) $_root = '/' . $_parts[0];
define("BASE_URL", $_proto . '://' . $_host . $_root . '/');

define("DB_HOST", "localhost");
define("DB_NAME", "nama_database");
define("DB_USER", "user_database");
define("DB_PASS", "password_database");

define("STATUS_AKTIF",  "AKTIF");
define("STATUS_BLOKIR", "BLOKIR");

define("ROLE_USER",    "USER");
define("ROLE_PETUGAS", "PETUGAS");
define("ROLE_ADMIN",   "ADMIN");

define("BLOKIR_RUSAK_HARI",  7);
define("BLOKIR_HILANG_BULAN", 1);

define("DENDA_RUSAK_PERSEN",  20);
define("DENDA_HILANG_PERSEN", 100);

define("UPLOAD_BUKTI_TRANSFER", "../uploads/bukti_transfer/");
define("UPLOAD_FOTO_ALAT",    "../uploads/foto_alat/");
