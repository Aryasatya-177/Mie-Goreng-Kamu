<?php
/**
 * Model untuk Manajemen Meja (Extended dari models/Meja.php)
 */
require_once __DIR__ . '/../../db.php';

class AdminMeja {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Ambil semua meja
     */
    public function getAll() {
        $stmt = $this->conn->query("SELECT * FROM meja ORDER BY nomor_meja ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil meja by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM meja WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    // Extend functionality untuk admin

    /**
     * Tambah meja baru
     */
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO meja (nomor_meja, kapasitas, location, status, created_at)
            VALUES (:nomor_meja, :kapasitas, :location, 'available', NOW())
        ");
        return $stmt->execute([
            ':nomor_meja' => $data['nomor_meja'],
            ':kapasitas' => $data['kapasitas'],
            ':location' => $data['location'] ?? null,
        ]);
    }

    /**
     * Update meja
     */
    public function update($id, $data) {
        $stmt = $this->conn->prepare("
            UPDATE meja 
            SET nomor_meja = :nomor_meja, 
                kapasitas = :kapasitas, 
                location = :location,
                status = :status
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id' => $id,
            ':nomor_meja' => $data['nomor_meja'],
            ':kapasitas' => $data['kapasitas'],
            ':location' => $data['location'] ?? null,
            ':status' => $data['status'] ?? 'available'
        ]);
    }

    /**
     * Hapus meja
     */
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM meja WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Statistik meja
     */
    public function getStats() {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN status IN ('available', 'tersedia') THEN 1 END) as available,
                COUNT(CASE WHEN status IN ('occupied', 'terpakai', 'dipesan') THEN 1 END) as occupied,
                COUNT(CASE WHEN status = 'reserved' THEN 1 END) as reserved,
                COUNT(CASE WHEN status = 'cleaning' THEN 1 END) as cleaning
            FROM meja
        ");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

