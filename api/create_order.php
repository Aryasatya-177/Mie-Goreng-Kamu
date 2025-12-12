<?php
/**
 * API: Create Order
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../controllers/KasirController.php';

if (!AuthConfig::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['items']) || empty($data['items'])) {
        echo json_encode(['success' => false, 'message' => 'Items required']);
        exit;
    }
    
    if (!isset($data['meja_id']) || empty($data['meja_id'])) {
        echo json_encode(['success' => false, 'message' => 'Meja harus dipilih']);
        exit;
    }
    
    $controller = new KasirController();
    $result = $controller->createOrder($data);
    
    echo json_encode($result);
} catch (PDOException $e) {
    // Handle database errors specifically
    $message = 'Terjadi kesalahan database';
    if (strpos($e->getMessage(), 'status_transaksi') !== false) {
        $message = 'Error: Status transaksi tidak valid. Pastikan ENUM status_transaksi sudah benar di database.';
    }
    echo json_encode(['success' => false, 'message' => $message . ' - ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

