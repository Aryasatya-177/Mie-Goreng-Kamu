<?php
/**
 * Meja Controller
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Meja.php';

class MejaController {
    private $mejaModel;

    public function __construct() {
        AuthConfig::checkRole(['admin', 'kasir']);
        $this->mejaModel = new Meja();
    }

    /**
     * Get all meja
     */
    public function getAll($status = null) {
        return $this->mejaModel->getAll($status);
    }

    /**
     * Get meja by ID
     */
    public function getById($id) {
        return $this->mejaModel->getById($id);
    }

    /**
     * Update meja status
     */
    public function updateStatus($id, $status) {
        try {
            $this->mejaModel->updateStatus($id, $status);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Clean meja (set to available)
     */
    public function cleanMeja($id) {
        try {
            $this->mejaModel->setAvailable($id);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}


