<?php
/**
 * API: Hapus Menu
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/MenuController.php';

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
    $controller = new AdminMenuController();
    
    // Selalu force delete untuk menghapus permanen
    // Admin ingin menu benar-benar dihapus, bukan hanya dinonaktifkan
    $forceDelete = isset($input['force']) && $input['force'] === true;
    
    // Jika tidak force, tetap coba hapus permanen dulu
    $result = $controller->delete($id, $forceDelete);
    
    if ($result) {
        // Verifikasi bahwa menu benar-benar terhapus
        $menuModel = new AdminMenu();
        $menu = $menuModel->getById($id);
        
        if ($menu) {
            // Menu masih ada, berarti hanya soft delete
            echo json_encode([
                'success' => true, 
                'message' => 'Menu dinonaktifkan karena masih digunakan dalam transaksi',
                'soft_delete' => true
            ]);
        } else {
            // Menu benar-benar terhapus
            echo json_encode([
                'success' => true, 
                'message' => 'Menu berhasil dihapus permanen',
                'soft_delete' => false
            ]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus menu. Silakan coba lagi.']);
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    error_log("Error Code: " . $e->getCode());
    error_log("Error Info: " . print_r($e->errorInfo, true));
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan database: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

