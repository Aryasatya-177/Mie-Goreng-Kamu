<?php
/**
 * Dapur Controller
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/TransaksiItem.php';
require_once __DIR__ . '/../models/Transaksi.php';

class DapurController {
    private $transaksiItemModel;
    private $transaksiModel;

    public function __construct() {
        AuthConfig::checkRole(['admin', 'dapur']);
        $this->transaksiItemModel = new TransaksiItem();
        $this->transaksiModel = new Transaksi();
    }

    /**
     * Get all waiting items
     */
    public function getWaitingItems() {
        return $this->transaksiItemModel->getWaitingItems();
    }

    /**
     * Get all cooking items
     */
    public function getCookingItems() {
        return $this->transaksiItemModel->getCookingItems();
    }

    /**
     * Get all ready items
     */
    public function getReadyItems() {
        return $this->transaksiItemModel->getReadyItems();
    }

    /**
     * Get all active orders for dapur
     */
    public function getActiveOrders() {
        $orders = $this->transaksiModel->getByStatus('waiting');
        $orders = array_merge($orders, $this->transaksiModel->getByStatus('cooking'));
        
        // Add items to each order
        foreach ($orders as &$order) {
            $items = $this->transaksiItemModel->getByTransaksiId($order['id']);
            $order['items'] = $items;
        }
        
        return $orders;
    }

    /**
     * Update item status
     */
    public function updateItemStatus($item_id, $status) {
        try {
            $this->transaksiItemModel->updateStatus($item_id, $status);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get order detail with items
     */
    public function getOrderDetail($transaksi_id) {
        $transaksi = $this->transaksiModel->getById($transaksi_id);
        if (!$transaksi) {
            return null;
        }
        
        $items = $this->transaksiItemModel->getByTransaksiId($transaksi_id);
        $transaksi['items'] = $items;
        
        return $transaksi;
    }
}

