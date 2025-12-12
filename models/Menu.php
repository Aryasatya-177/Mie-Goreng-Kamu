<?php
/**
 * Model Menu
 */
require_once __DIR__ . '/../config/database.php';

class Menu {
    private $conn;

    public function __construct() {
        $db = DatabaseConfig::getInstance();
        $this->conn = $db->getConnection();
    }

    /**
     * Get all menu - hanya menu yang aktif/tersedia, tidak termasuk yang dihapus
     */
    public function getAll($status = null) {
        if ($status) {
            $stmt = $this->conn->prepare("SELECT * FROM menu WHERE status_menu = ? ORDER BY nama_menu ASC");
            $stmt->execute([$status]);
        } else {
            // Hanya tampilkan menu yang aktif/tersedia, tidak termasuk yang dihapus/dinonaktifkan
            // Cek kolom status yang ada
            $stmt_check = $this->conn->query("SHOW COLUMNS FROM menu LIKE 'status_menu'");
            $hasStatusMenu = ($stmt_check->rowCount() > 0);
            
            if ($hasStatusMenu) {
                $stmt = $this->conn->prepare("SELECT * FROM menu WHERE status_menu = 'tersedia' ORDER BY nama_menu ASC");
            } else {
                $stmt_check2 = $this->conn->query("SHOW COLUMNS FROM menu LIKE 'status'");
                if ($stmt_check2->rowCount() > 0) {
                    $stmt = $this->conn->prepare("SELECT * FROM menu WHERE (status = 'active' OR status = 'aktif') ORDER BY nama_menu ASC");
                } else {
                    $stmt = $this->conn->prepare("SELECT * FROM menu ORDER BY nama_menu ASC");
                }
            }
            $stmt->execute();
        }
        $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Filter tambahan di PHP untuk memastikan menu yang dihapus tidak muncul
        $menus = array_filter($menus, function($menu) {
            $status = $menu['status_menu'] ?? $menu['status'] ?? '';
            // Hanya tampilkan menu dengan status tersedia/active, bukan habis/inactive
            return ($status === 'tersedia' || $status === 'active' || $status === 'aktif') && 
                   $status !== 'habis' && 
                   $status !== 'inactive';
        });
        
        return array_values($menus);
    }

    /**
     * Get menu by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM menu WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get available menu - hanya menu yang aktif/tersedia, tidak termasuk yang dihapus
     */
    public function getAvailable() {
        // Cek kolom status yang ada
        $stmt_check = $this->conn->query("SHOW COLUMNS FROM menu LIKE 'status_menu'");
        $hasStatusMenu = ($stmt_check->rowCount() > 0);
        
        if ($hasStatusMenu) {
            // Hanya ambil menu dengan status tersedia (bukan habis)
            $stmt = $this->conn->prepare("SELECT * FROM menu WHERE status_menu = 'tersedia' ORDER BY nama_menu ASC");
        } else {
            // Jika tidak ada kolom status_menu, cek kolom status
            $stmt_check2 = $this->conn->query("SHOW COLUMNS FROM menu LIKE 'status'");
            if ($stmt_check2->rowCount() > 0) {
                $stmt = $this->conn->prepare("SELECT * FROM menu WHERE (status = 'active' OR status = 'aktif') AND status != 'inactive' AND status != 'habis' ORDER BY nama_menu ASC");
            } else {
                // Jika tidak ada kolom status sama sekali, ambil semua
                $stmt = $this->conn->prepare("SELECT * FROM menu ORDER BY nama_menu ASC");
            }
        }
        $stmt->execute();
        $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Filter tambahan di PHP untuk memastikan menu yang dihapus tidak muncul
        $menus = array_filter($menus, function($menu) {
            $status = $menu['status_menu'] ?? $menu['status'] ?? '';
            // Hanya tampilkan menu dengan status tersedia/active, bukan habis/inactive
            return ($status === 'tersedia' || $status === 'active' || $status === 'aktif') && 
                   $status !== 'habis' && 
                   $status !== 'inactive';
        });
        
        return array_values($menus);
    }

    /**
     * Search menu by name
     */
    public function search($keyword) {
        $keyword = "%{$keyword}%";
        $stmt = $this->conn->prepare("SELECT * FROM menu WHERE (nama_menu LIKE ? OR kategori LIKE ?) AND status_menu = 'tersedia' ORDER BY nama_menu ASC");
        $stmt->execute([$keyword, $keyword]);
        $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Filter tambahan: Pastikan menu yang sudah dihapus tidak muncul
        $menus = array_filter($menus, function($menu) {
            $status = $menu['status_menu'] ?? $menu['status'] ?? '';
            return ($status === 'tersedia' || $status === 'active' || $status === 'aktif') && 
                   $status !== 'habis' && 
                   $status !== 'inactive';
        });
        
        return array_values($menus);
    }

    /**
     * Get menu by category
     */
    public function getByCategory($kategori) {
        $stmt = $this->conn->prepare("SELECT * FROM menu WHERE kategori = ? AND status_menu = 'tersedia' ORDER BY nama_menu ASC");
        $stmt->execute([$kategori]);
        $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Filter tambahan: Pastikan menu yang sudah dihapus tidak muncul
        $menus = array_filter($menus, function($menu) {
            $status = $menu['status_menu'] ?? $menu['status'] ?? '';
            return ($status === 'tersedia' || $status === 'active' || $status === 'aktif') && 
                   $status !== 'habis' && 
                   $status !== 'inactive';
        });
        
        return array_values($menus);
    }

    /**
     * Get all categories - hanya dari menu yang aktif
     */
    public function getCategories() {
        $stmt = $this->conn->prepare("SELECT DISTINCT kategori FROM menu WHERE status_menu = 'tersedia' AND status_menu != 'habis' AND kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}


