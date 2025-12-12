<?php
/**
 * API: Get Menu
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../controllers/MenuController.php';

if (!AuthConfig::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $controller = new MenuController();
    $search = $_GET['search'] ?? '';
    $kategori = $_GET['kategori'] ?? '';
    
    if ($search) {
        $menu = $controller->search($search);
    } elseif ($kategori) {
        $menu = $controller->getByCategory($kategori);
    } else {
        $menu = $controller->getAll();
    }
    
    echo json_encode(['success' => true, 'data' => $menu]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


