<?php
/**
 * Model Website Settings
 */
require_once __DIR__ . '/../../config/database.php';

class Settings {
    private $conn;

    public function __construct() {
        $db = DatabaseConfig::getInstance();
        $this->conn = $db->getConnection();
    }

    /**
     * Get setting value by key
     */
    public function get($key, $default = null) {
        try {
            $stmt = $this->conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            $result = $stmt->fetchColumn();
            return $result !== false ? $result : $default;
        } catch (PDOException $e) {
            error_log("Error getting setting: " . $e->getMessage());
            return $default;
        }
    }

    /**
     * Set setting value
     */
    public function set($key, $value, $type = 'text', $description = null, $updated_by = null) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO website_settings (setting_key, setting_value, setting_type, description, updated_by, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                    setting_value = VALUES(setting_value),
                    setting_type = VALUES(setting_type),
                    description = VALUES(description),
                    updated_by = VALUES(updated_by),
                    updated_at = NOW()
            ");
            return $stmt->execute([$key, $value, $type, $description, $updated_by]);
        } catch (PDOException $e) {
            error_log("Error setting setting: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all settings
     */
    public function getAll() {
        try {
            $stmt = $this->conn->query("SELECT * FROM website_settings ORDER BY setting_key");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting all settings: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get settings by group
     */
    public function getByGroup($group) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM website_settings WHERE setting_key LIKE ? ORDER BY setting_key");
            $stmt->execute([$group . '%']);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting settings by group: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Delete setting
     */
    public function delete($key) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM website_settings WHERE setting_key = ?");
            return $stmt->execute([$key]);
        } catch (PDOException $e) {
            error_log("Error deleting setting: " . $e->getMessage());
            return false;
        }
    }
}


