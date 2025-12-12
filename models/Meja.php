<?php
/**
 * Model Meja
 */
require_once __DIR__ . '/../config/database.php';

class Meja {
    private $conn;

    public function __construct() {
        $db = DatabaseConfig::getInstance();
        $this->conn = $db->getConnection();
    }

    /**
     * Get all meja
     */
    public function getAll($status = null) {
        if ($status) {
            $stmt = $this->conn->prepare("SELECT * FROM meja WHERE status = ? ORDER BY nomor_meja ASC");
            $stmt->execute([$status]);
        } else {
            $stmt = $this->conn->prepare("SELECT * FROM meja ORDER BY nomor_meja ASC");
            $stmt->execute();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get meja by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM meja WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get available meja
     */
    public function getAvailable() {
        return $this->getAll('available');
    }

    /**
     * Check if column exists
     */
    private function columnExists($column) {
        try {
            $stmt = $this->conn->query("SHOW COLUMNS FROM meja LIKE '{$column}'");
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Update meja status
     */
    public function updateStatus($id, $status) {
        // Cek apakah kolom updated_at ada
        $hasUpdatedAt = $this->columnExists('updated_at');
        $setClause = "status = ?";
        if ($hasUpdatedAt) {
            $setClause .= ", updated_at = NOW()";
        }
        
        $stmt = $this->conn->prepare("UPDATE meja SET {$setClause} WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    /**
     * Set meja to occupied
     */
    public function setOccupied($id) {
        return $this->updateStatus($id, 'occupied');
    }

    /**
     * Set meja to available
     */
    public function setAvailable($id) {
        return $this->updateStatus($id, 'available');
    }

    /**
     * Set meja to cleaning
     */
    public function setCleaning($id) {
        return $this->updateStatus($id, 'cleaning');
    }

    /**
     * Create new meja
     */
    public function create($nomor_meja, $kapasitas = 4) {
        $stmt = $this->conn->prepare("INSERT INTO meja (nomor_meja, kapasitas, status) VALUES (?, ?, 'available')");
        return $stmt->execute([$nomor_meja, $kapasitas]);
    }

    /**
     * Delete meja
     */
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM meja WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

