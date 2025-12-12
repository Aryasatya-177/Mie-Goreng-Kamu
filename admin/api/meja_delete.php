<?php
/**
 * API: Hapus Meja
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

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID harus diisi']);
    exit;
}

try {
    $controller = new AdminMejaController();
    $result = $controller->delete($id);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Meja berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus meja']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

