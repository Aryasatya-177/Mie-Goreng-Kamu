<?php
/**
 * Model untuk Manajemen Komentar
 */
require_once __DIR__ . '/../../db.php';

class Comment {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Ambil semua komentar dengan filter
     */
    public function getAll($filters = []) {
        $sql = "SELECT c.*, u.nama as admin_nama 
                FROM comments c 
                LEFT JOIN users u ON c.replied_by = u.id 
                WHERE 1=1";
        $params = [];

        // Filter status
        if (!empty($filters['status'])) {
            $sql .= " AND c.status = :status";
            $params[':status'] = $filters['status'];
        }

        // Filter rating
        if (!empty($filters['rating'])) {
            $sql .= " AND c.rating = :rating";
            $params[':rating'] = $filters['rating'];
        }

        // Filter search
        if (!empty($filters['search'])) {
            $sql .= " AND (c.customer_name LIKE :search OR c.message LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        // Filter tanggal
        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(c.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(c.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $sql .= " ORDER BY c.created_at DESC";

        // Limit & Offset
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = (int)$filters['limit'];
            if (!empty($filters['offset'])) {
                $sql .= " OFFSET :offset";
                $params[':offset'] = (int)$filters['offset'];
            }
        }

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            if ($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil komentar by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT c.*, u.nama as admin_nama 
            FROM comments c 
            LEFT JOIN users u ON c.replied_by = u.id 
            WHERE c.id = :id
        ");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Tambah komentar baru
     */
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO comments (user_id, customer_name, customer_email, message, rating, status, created_at)
            VALUES (:user_id, :customer_name, :customer_email, :message, :rating, 'active', NOW())
        ");
        return $stmt->execute([
            ':user_id' => $data['user_id'] ?? null,
            ':customer_name' => $data['customer_name'],
            ':customer_email' => $data['customer_email'] ?? null,
            ':message' => $data['message'],
            ':rating' => $data['rating'] ?? 5
        ]);
    }

    /**
     * Update status komentar
     */
    public function updateStatus($id, $status) {
        $stmt = $this->conn->prepare("
            UPDATE comments 
            SET status = :status, updated_at = NOW() 
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id' => $id,
            ':status' => $status
        ]);
    }

    /**
     * Balas komentar
     */
    public function reply($id, $reply, $admin_id) {
        $stmt = $this->conn->prepare("
            UPDATE comments 
            SET admin_reply = :reply, replied_at = NOW(), replied_by = :admin_id, updated_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id' => $id,
            ':reply' => $reply,
            ':admin_id' => $admin_id
        ]);
    }

    /**
     * Hapus komentar
     */
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM comments WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Statistik komentar
     */
    public function getStats($period = 'today') {
        $dateCondition = '';
        switch ($period) {
            case 'today':
                $dateCondition = "DATE(created_at) = CURDATE()";
                break;
            case 'week':
                $dateCondition = "YEARWEEK(created_at) = YEARWEEK(CURDATE())";
                break;
            case 'month':
                $dateCondition = "YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())";
                break;
            default:
                $dateCondition = "1=1";
        }

        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as total,
                AVG(rating) as avg_rating,
                COUNT(CASE WHEN status = 'active' THEN 1 END) as active_count,
                COUNT(CASE WHEN status = 'hidden' THEN 1 END) as hidden_count
            FROM comments
            WHERE {$dateCondition}
        ");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

