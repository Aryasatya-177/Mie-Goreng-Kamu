<?php
/**
 * API: Tambah Finance
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/FinanceController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['type']) || empty($input['description']) || empty($input['amount'])) {
    echo json_encode(['success' => false, 'message' => 'Tipe, deskripsi, dan jumlah harus diisi']);
    exit;
}

try {
    $controller = new FinanceController();
    $result = $controller->create($input);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Transaksi berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambahkan transaksi']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

