<?php
// auth.php

// Tambahkan cek session aktif sebelum session_start()
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Tambahkan cek jika fungsi sudah dideklarasikan
if (!function_exists('isLoggedIn')) {
    function isLoggedIn()
    {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('checkRole')) {
    function checkRole($required_role)
    {
        if (!isLoggedIn()) {
            header('Location: login.php');
            exit();
        }

        $user_role = $_SESSION['role'] ?? '';

        // Jika required_role adalah array, cek apakah user_role ada di array
        if (is_array($required_role)) {
            if (!in_array($user_role, $required_role)) {
                header('Location: index.php');
                exit();
            }
        } else {
            // Single role check
            if ($required_role === 'admin' && $user_role !== 'admin') {
                header('Location: admin/index.php');
                exit();
            }
            if ($required_role === 'kasir' && !in_array($user_role, ['admin', 'kasir'])) {
                header('Location: kasir/index.php');
                exit();
            }
            if ($required_role === 'dapur' && !in_array($user_role, ['admin', 'dapur'])) {
                header('Location: dapur/index.php');
                exit();
            }
            if ($required_role === 'pelanggan' && $user_role !== 'pelanggan') {
                header('Location: index.php');
                exit();
            }
        }
    }
}

if (!function_exists('logout')) {
    function logout()
    {
        session_destroy();
        header('Location: login.php');
        exit();
    }
}

if (!function_exists('redirectBasedOnRole')) {
    function redirectBasedOnRole()
    {
        $role = $_SESSION['role'] ?? '';
        switch ($role) {
            case 'admin':
                header('Location: admin/index.php');
                break;
            case 'kasir':
                header('Location: kasir/index.php');
                break;
            case 'dapur':
                header('Location: dapur/index.php');
                break;
            case 'pelanggan':
                header('Location: index.php');
                break;
            default:
                header('Location: index.php');
        }
        exit();
    }
}
?>