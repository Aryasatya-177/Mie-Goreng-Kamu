<?php
/**
 * Authentication Configuration
 * Menggunakan auth.php yang sudah ada
 */

require_once __DIR__ . '/../auth.php';

class AuthConfig {
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        return isLoggedIn();
    }

    /**
     * Check user role
     */
    public static function checkRole($required_role) {
        checkRole($required_role);
    }

    /**
     * Get current user ID
     */
    public static function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Get current user role
     */
    public static function getUserRole() {
        return $_SESSION['role'] ?? null;
    }

    /**
     * Get current user name
     */
    public static function getUserName() {
        return $_SESSION['nama'] ?? null;
    }

    /**
     * Check if user has specific role
     */
    public static function hasRole($role) {
        $user_role = self::getUserRole();
        if (is_array($role)) {
            return in_array($user_role, $role);
        }
        return $user_role === $role;
    }
}


