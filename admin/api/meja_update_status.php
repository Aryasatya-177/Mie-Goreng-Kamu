<?php
/**
 * API: Update Status Meja
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/MejaController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? null;
$status = $input['status'] ?? null;

if (!$id || !$status) {
    echo json_encode(['success' => false, 'message' => 'ID dan status harus diisi']);
    exit;
}

try {
    require_once __DIR__ . '/../models/Meja.php';
    $mejaModel = new AdminMeja();
    $meja = $mejaModel->getById($id);
    if (!$meja) {
        echo json_encode(['success' => false, 'message' => 'Meja tidak ditemukan']);
        exit;
    }
    
    $controller = new AdminMejaController();
    $data = [
        'nomor_meja' => $meja['nomor_meja'],
        'kapasitas' => $meja['kapasitas'],
        'location' => $meja['location'] ?? null,
        'status' => $status
    ];
    
    $result = $controller->update($id, $data);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Status meja berhasil diupdate']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengupdate status meja']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

