<?php
/**
 * API: Get Tables
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../controllers/MejaController.php';

if (!AuthConfig::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $controller = new MejaController();
    $status = $_GET['status'] ?? null;
    $meja = $controller->getAll($status);
    
    echo json_encode(['success' => true, 'data' => $meja]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


