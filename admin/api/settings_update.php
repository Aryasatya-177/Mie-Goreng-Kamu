<?php
/**
 * API: Update Website Settings
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/SettingsController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

try {
    $controller = new SettingsController();
    $result = $controller->update($input);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Pengaturan berhasil disimpan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan pengaturan']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


