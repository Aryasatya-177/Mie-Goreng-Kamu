<?php
/**
 * API: Tambah Meja
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/MejaController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['nomor_meja']) || empty($input['kapasitas'])) {
    echo json_encode(['success' => false, 'message' => 'Nomor meja dan kapasitas harus diisi']);
    exit;
}

try {
    $controller = new AdminMejaController();
    $result = $controller->create($input);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Meja berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambahkan meja']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

