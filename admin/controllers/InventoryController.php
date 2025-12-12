<?php
/**
 * Controller untuk Manajemen Inventory
 */
require_once __DIR__ . '/../models/Inventory.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class InventoryController {
    private $inventory;
    private $activityLog;

    public function __construct() {
        $this->inventory = new Inventory();
        $this->activityLog = new ActivityLog();
    }

    /**
     * List semua inventory
     */
    public function index() {
        $filters = [
            'status' => $_GET['status'] ?? null,
            'low_stock' => isset($_GET['low_stock']) ? true : null,
            'search' => $_GET['search'] ?? null
        ];

        $inventories = $this->inventory->getAll($filters);
        $lowStock = $this->inventory->getLowStock();

        return [
            'inventories' => $inventories,
            'lowStock' => $lowStock
        ];
    }

    /**
     * Tambah inventory
     */
    public function create($data) {
        $result = $this->inventory->create($data);
        
        if ($result) {
            $db = new Database();
            $conn = $db->getConnection();
            $inventory_id = $conn->lastInsertId();
            try {
                $this->inventory->updateStock(
                    $inventory_id,
                    $data['stock'],
                    'in',
                    'Stok awal',
                    null,
                    null,
                    $_SESSION['user_id']
                );
            } catch (Exception $e) {
                // Log error but don't fail the create
                error_log("Error creating inventory log: " . $e->getMessage());
            }
            
            $this->activityLog->create(
                $_SESSION['user_id'],
                'add_inventory',
                'inventory',
                "Menambah inventory: {$data['name']}"
            );
        }
        
        return $result;
    }

    /**
     * Update inventory
     */
    public function update($id, $data) {
        $result = $this->inventory->update($id, $data);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'update_inventory',
                'inventory',
                "Mengupdate inventory ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Update stok
     */
    public function updateStock($id, $qty, $type, $notes = null) {
        $result = $this->inventory->updateStock(
            $id,
            $qty,
            $type,
            $notes,
            null,
            null,
            $_SESSION['user_id']
        );
        
        if ($result) {
            $inventory = $this->inventory->getById($id);
            $this->activityLog->create(
                $_SESSION['user_id'],
                'update_stock',
                'inventory',
                "Mengupdate stok {$inventory['name']}: {$type} {$qty}"
            );
        }
        
        return $result;
    }

    /**
     * Hapus inventory
     */
    public function delete($id) {
        $result = $this->inventory->delete($id);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'delete_inventory',
                'inventory',
                "Menghapus inventory ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Ambil history log
     */
    public function getLogs($inventory_id = null) {
        return $this->inventory->getLogs($inventory_id, 100);
    }
}

