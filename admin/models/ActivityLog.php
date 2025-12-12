<?php
/**
 * Model untuk Activity Log (Log semua aksi admin)
 */
require_once __DIR__ . '/../../db.php';

class ActivityLog {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Tambah log aktivitas
     */
    public function create($user_id, $action, $module = null, $description = null) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $stmt = $this->conn->prepare("
            INSERT INTO activity_log (user_id, action, module, description, ip_address, user_agent, created_at)
            VALUES (:user_id, :action, :module, :description, :ip_address, :user_agent, NOW())
        ");
        return $stmt->execute([
            ':user_id' => $user_id,
            ':action' => $action,
            ':module' => $module,
            ':description' => $description,
            ':ip_address' => $ip_address,
            ':user_agent' => $user_agent
        ]);
    }

    /**
     * Ambil semua log dengan filter
     */
    public function getAll($filters = []) {
        $sql = "SELECT al.*, u.nama as user_name 
                FROM activity_log al 
                LEFT JOIN users u ON al.user_id = u.id 
                WHERE 1=1";
        $params = [];

        // Filter user
        if (!empty($filters['user_id'])) {
            $sql .= " AND al.user_id = :user_id";
            $params[':user_id'] = $filters['user_id'];
        }

        // Filter action
        if (!empty($filters['action'])) {
            $sql .= " AND al.action = :action";
            $params[':action'] = $filters['action'];
        }

        // Filter module
        if (!empty($filters['module'])) {
            $sql .= " AND al.module = :module";
            $params[':module'] = $filters['module'];
        }

        // Filter tanggal
        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(al.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(al.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $sql .= " ORDER BY al.created_at DESC";

        // Limit
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = (int)$filters['limit'];
            if (!empty($filters['offset'])) {
                $sql .= " OFFSET :offset";
                $params[':offset'] = (int)$filters['offset'];
            }
        } else {
            $sql .= " LIMIT 100";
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
     * Ambil log by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT al.*, u.nama as user_name 
            FROM activity_log al 
            LEFT JOIN users u ON al.user_id = u.id 
            WHERE al.id = :id
        ");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

