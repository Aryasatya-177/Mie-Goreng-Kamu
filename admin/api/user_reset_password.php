<?php
/**
 * API: Reset Password User
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/UserController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? null;
$new_password = $input['new_password'] ?? null;

if (!$id || !$new_password) {
    echo json_encode(['success' => false, 'message' => 'ID dan password baru harus diisi']);
    exit;
}

try {
    $controller = new UserController();
    $result = $controller->resetPassword($id, $new_password);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Password berhasil direset']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal reset password']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

