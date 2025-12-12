<?php
/**
 * Transaksi Controller
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Transaksi.php';
require_once __DIR__ . '/../models/TransaksiItem.php';

class TransaksiController {
    private $transaksiModel;
    private $transaksiItemModel;

    public function __construct() {
        AuthConfig::checkRole(['admin', 'kasir']);
        $this->transaksiModel = new Transaksi();
        $this->transaksiItemModel = new TransaksiItem();
    }

    /**
     * Get transaksi by ID with items
     */
    public function getById($id) {
        $transaksi = $this->transaksiModel->getById($id);
        if ($transaksi) {
            $transaksi['items'] = $this->transaksiItemModel->getByTransaksiId($id);
        }
        return $transaksi;
    }

    /**
     * Get all transaksi
     */
    public function getAll($status = null) {
        if ($status) {
            return $this->transaksiModel->getByStatus($status);
        }
        return $this->transaksiModel->getActive();
    }

    /**
     * Update transaksi status
     */
    public function updateStatus($id, $status) {
        try {
            $this->transaksiModel->updateStatus($id, $status);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}


