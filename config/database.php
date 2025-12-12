<?php
/**
 * Database Configuration
 * Menggunakan class Database yang sudah ada di db.php
 */

require_once __DIR__ . '/../db.php';

class DatabaseConfig {
    private static $instance = null;
    private $db;
    private $conn = null;

    private function __construct() {
        $this->db = new Database();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        // Reuse connection jika sudah ada dan masih aktif
        if ($this->conn === null) {
            $this->conn = $this->db->getConnection();
            // Set timeout untuk mencegah lock wait timeout
            if ($this->conn) {
                $this->conn->setAttribute(PDO::ATTR_TIMEOUT, 5);
                // Pastikan autocommit aktif secara default
                $this->conn->setAttribute(PDO::ATTR_AUTOCOMMIT, 1);
            }
        }
        return $this->conn;
    }
}


