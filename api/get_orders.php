<?php
/**
 * API: Get Orders
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../controllers/KasirController.php';

if (!AuthConfig::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $controller = new KasirController();
    $status = $_GET['status'] ?? null;
    
    if ($status) {
        $orders = $controller->getActiveOrders();
        // Filter by status if needed
        if ($status !== 'all') {
            $orders = array_filter($orders, function($order) use ($status) {
                return $order['status_transaksi'] === $status;
            });
        }
    } else {
        $orders = $controller->getActiveOrders();
    }
    
    echo json_encode(['success' => true, 'data' => array_values($orders)]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


