<?php
/**
 * API: Tambah User
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/UserController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['nama']) || empty($input['email']) || empty($input['password']) || empty($input['role'])) {
    echo json_encode(['success' => false, 'message' => 'Nama, email, password, dan role harus diisi']);
    exit;
}

try {
    $controller = new UserController();
    $result = $controller->create($input);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'User berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambahkan user']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

