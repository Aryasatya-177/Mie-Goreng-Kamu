<?php
/**
 * API: Get Orders for Dapur (Realtime)
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../controllers/DapurController.php';

if (!AuthConfig::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $controller = new DapurController();
    $type = $_GET['type'] ?? 'waiting'; // waiting, cooking, ready, all
    
    // Get items based on type
    switch ($type) {
        case 'waiting':
            $items = $controller->getWaitingItems();
            break;
        case 'cooking':
            $items = $controller->getCookingItems();
            break;
        case 'ready':
            $items = $controller->getReadyItems();
            break;
        case 'all':
        default:
            // Get all active items (waiting, cooking, ready)
            $items = array_merge(
                $controller->getWaitingItems(),
                $controller->getCookingItems(),
                $controller->getReadyItems()
            );
            break;
    }
    
    // Group by transaksi and filter items by status
    $grouped = [];
    foreach ($items as $item) {
        $transaksi_id = $item['transaksi_id'];
        if (!isset($grouped[$transaksi_id])) {
            $order = $controller->getOrderDetail($transaksi_id);
            if ($order) {
                // Filter items based on current filter type
                if ($type !== 'all') {
                    $order['items'] = array_filter($order['items'] ?? [], function($orderItem) use ($type) {
                        return $orderItem['status_item'] === $type;
                    });
                    // Re-index array
                    $order['items'] = array_values($order['items']);
                }
                $grouped[$transaksi_id] = $order;
            }
        }
    }
    
    echo json_encode(['success' => true, 'data' => array_values($grouped)]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


