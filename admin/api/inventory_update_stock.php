<?php
/**
 * API: Update Stock Inventory
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/InventoryController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['inventory_id'] ?? null;
$type = $input['type'] ?? null;
$qty = $input['qty'] ?? null;
$notes = $input['notes'] ?? null;

if (!$id || !$type || $qty === null) {
    echo json_encode(['success' => false, 'message' => 'ID, type, dan qty harus diisi']);
    exit;
}

try {
    $controller = new InventoryController();
    $result = $controller->updateStock($id, $qty, $type, $notes);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Stok berhasil diupdate']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengupdate stok']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

