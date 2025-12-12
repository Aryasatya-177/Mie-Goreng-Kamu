<?php
/**
 * Konfigurasi Admin Module
 */
session_start();

// Include dependencies
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';

// Check admin role
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Base URL
define('ADMIN_BASE_URL', '/MYKape/admin/');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', '/MYKape/admin/uploads/');

// Helper functions
function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function formatDate($date, $format = 'd/m/Y H:i') {
    if (!$date) return '-';
    try {
        $dt = new DateTime($date);
        return $dt->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

function getStatusBadge($status) {
    $badges = [
        'active' => 'bg-success',
        'inactive' => 'bg-secondary',
        'hidden' => 'bg-warning',
        'deleted' => 'bg-danger',
        'available' => 'bg-success',
        'occupied' => 'bg-danger',
        'reserved' => 'bg-warning',
        'cleaning' => 'bg-info',
        'done' => 'bg-success',
        'selesai' => 'bg-success',
        'pending' => 'bg-warning',
        'new' => 'bg-info',
        'waiting' => 'bg-warning',
        'cooking' => 'bg-primary',
        'ready' => 'bg-success',
        'served' => 'bg-info',
        'billing' => 'bg-warning',
        'aktif' => 'bg-success',
        'nonaktif' => 'bg-secondary'
    ];
    
    $class = $badges[$status] ?? 'bg-secondary';
    $label = ucfirst($status);
    
    return "<span class='badge {$class}'>{$label}</span>";
}

