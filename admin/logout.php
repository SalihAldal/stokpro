<?php
/**
 * ================================================================
 * STOKPRO - Çıkış İşlemi
 * Kullanıcı oturumunu sonlandırır
 * ================================================================
 */

require_once __DIR__ . '/../db.php';

// Aktivite logu
if (isLoggedIn()) {
    logActivity('logout', 'admins', $_SESSION['admin_id']);
}

// Session'ı temizle
$_SESSION = [];

// Session cookie'sini sil
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Session'ı yok et
session_destroy();

// Login sayfasına yönlendir
header('Location: login.php');
exit;

