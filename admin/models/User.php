<?php
/**
 * Model untuk Manajemen User
 */
require_once __DIR__ . '/../../db.php';

class AdminUser {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Ambil semua user
     */
    public function getAll($filters = []) {
        $sql = "SELECT * FROM users WHERE 1=1";
        $params = [];

        // Filter role
        if (!empty($filters['role'])) {
            $sql .= " AND role = :role";
            $params[':role'] = $filters['role'];
        }

        // Filter status
        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }

        // Filter search
        if (!empty($filters['search'])) {
            $sql .= " AND (nama LIKE :search OR email LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= " ORDER BY nama ASC";

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil user by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Tambah user baru
     */
    public function create($data) {
        $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt = $this->conn->prepare("
            INSERT INTO users (nama, email, password, role, status, created_at)
            VALUES (:nama, :email, :password, :role, 'aktif', NOW())
        ");
        return $stmt->execute([
            ':nama' => $data['nama'],
            ':email' => $data['email'],
            ':password' => $password_hash,
            ':role' => $data['role']
        ]);
    }

    /**
     * Update user
     */
    public function update($id, $data) {
        $sql = "UPDATE users SET nama = :nama, email = :email, role = :role";
        $params = [
            ':id' => $id,
            ':nama' => $data['nama'],
            ':email' => $data['email'],
            ':role' => $data['role']
        ];

        if (!empty($data['password'])) {
            $sql .= ", password = :password";
            $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (!empty($data['status'])) {
            $sql .= ", status = :status";
            $params[':status'] = $data['status'];
        }

        $sql .= " WHERE id = :id";

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Reset password
     */
    public function resetPassword($id, $new_password) {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("UPDATE users SET password = :password WHERE id = :id");
        return $stmt->execute([
            ':id' => $id,
            ':password' => $password_hash
        ]);
    }

    /**
     * Nonaktifkan user
     */
    public function deactivate($id) {
        $stmt = $this->conn->prepare("UPDATE users SET status = 'nonaktif' WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Aktifkan user
     */
    public function activate($id) {
        $stmt = $this->conn->prepare("UPDATE users SET status = 'aktif' WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Hapus user
     */
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM users WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}

