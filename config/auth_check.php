<?php
// config/auth_check.php — OPTIMIZED
require_once "config.php";
require_once "helper.php";
secureSessionStart();
securityHeaders();
require_once "koneksi.php";
require_once "auto_unblock.php";

function _base_path() {
    $segs = array_filter(explode('/', trim($_SERVER['PHP_SELF'], '/')));
    $depth = max(0, count($segs) - 1);
    return str_repeat('../', $depth);
}

if (!isset($_SESSION["id_user"])) {
    header("Location: " . _base_path() . "auth/login.php");
    exit;
}

autoUnblockUser($pdo, $_SESSION["id_user"]);

function requireRole($role) {
    if (!isset($_SESSION["role"])) {
        header("Location: " . _base_path() . "auth/login.php");
        exit;
    }
    if ($_SESSION["role"] != $role) {
        die("Akses ditolak! Role tidak sesuai.");
    }
}

function requireRoles($roles = []) {
    if (!isset($_SESSION["role"])) {
        header("Location: " . _base_path() . "auth/login.php");
        exit;
    }
    if (!in_array($_SESSION["role"], $roles)) {
        die("Akses ditolak! Role tidak sesuai.");
    }
}
