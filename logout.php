<?php
// ============================================
// logout.php — Proses keluar dari sesi
// ============================================
require_once 'config.php';

// Hapus semua data session
$_SESSION = [];

// Hapus cookie session dari browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '',
        time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan session sepenuhnya
session_destroy();

// Redirect ke halaman login
header('Location: login.php?logout=1');
exit;
