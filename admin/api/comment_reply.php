<?php
/**
 * API: Balas Komentar
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/CommentController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? null;
$reply = $input['reply'] ?? null;

if (!$id || !$reply) {
    echo json_encode(['success' => false, 'message' => 'ID dan balasan harus diisi']);
    exit;
}

try {
    $controller = new CommentController();
    $result = $controller->reply($id, $reply);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Balasan berhasil dikirim']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengirim balasan']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

