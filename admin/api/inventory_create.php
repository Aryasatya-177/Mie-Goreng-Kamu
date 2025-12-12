<?php
/**
 * API: Tambah Inventory
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/InventoryController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['name']) || empty($input['unit'])) {
    echo json_encode(['success' => false, 'message' => 'Nama dan satuan harus diisi']);
    exit;
}

try {
    $controller = new InventoryController();
    $result = $controller->create($input);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Inventory berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambahkan inventory']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

