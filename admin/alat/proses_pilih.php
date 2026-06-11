<?php
session_start();
require_once "../../config/koneksi.php";
require_once "../../config/auth_check.php";

requireRole("ADMIN");

if (!isset($_POST["aksi"])) {
    die("Aksi tidak ditemukan!");
}

$aksi = $_POST["aksi"];

$id_katagori = $_POST["id_katagori"];
$nama_alat = $_POST["nama_alat"];
$harga_alat = $_POST["harga_alat"];

if ($aksi == "hapus_semua") {
    header("Location: hapus_semua.php?id_katagori=$id_katagori&nama_alat=" . urlencode($nama_alat) . "&harga_alat=$harga_alat");
    exit;
}

if ($aksi == "edit_semua") {
    header("Location: edit_semua.php?id_katagori=$id_katagori&nama_alat=" . urlencode($nama_alat) . "&harga_alat=$harga_alat");
    exit;
}

if (!isset($_POST["id_alat"]) || count($_POST["id_alat"]) == 0) {
    $_SESSION["flash"] = "Pilih minimal 1 alat!";
    header("Location: detail.php?id_katagori=$id_katagori&nama_alat=" . urlencode($nama_alat) . "&harga_alat=$harga_alat");
    exit;
}

$id_alat = $_POST["id_alat"];

$_SESSION["selected_alat"] = $id_alat;

if ($aksi == "hapus_pilih") {
    header("Location: hapus_pilih.php");
    exit;
}

if ($aksi == "edit_pilih") {
    header("Location: edit_pilih.php");
    exit;
}

die("Aksi tidak valid!");
