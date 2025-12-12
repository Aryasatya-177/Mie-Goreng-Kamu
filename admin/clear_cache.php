<?php
/**
 * Clear Cache Admin Panel
 * File ini untuk membersihkan cache browser dan session
 */
session_start();

// Clear session cache
if (isset($_SESSION)) {
    $_SESSION = array();
    session_destroy();
    session_start();
}

// Set headers untuk clear browser cache
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Redirect ke login
header('Location: ../login.php?cache_cleared=1');
exit;

