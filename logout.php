<?php
/**
 * Logout Handler
 */
// Start session jika belum dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Simpan pesan logout sebelum menghancurkan session
$logout_message = 'logout_success';

// Hapus semua data session
$_SESSION = array();

// Hapus session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Redirect to login page dengan pesan
header('Location: login.php?message=' . urlencode($logout_message));
exit();