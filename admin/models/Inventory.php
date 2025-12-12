<?php
/**
 * Model untuk Manajemen Inventory (Bahan Baku)
 */
require_once __DIR__ . '/../../db.php';

class Inventory {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Ambil semua inventory
     */
    public function getAll($filters = []) {
        $sql = "SELECT * FROM inventory WHERE 1=1";
        $params = [];

        // Filter status
        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }

        // Filter low stock
        if (!empty($filters['low_stock']) && $filters['low_stock'] == true) {
            $sql .= " AND stock <= min_stock";
        }

        // Filter search
        if (!empty($filters['search'])) {
            $sql .= " AND name LIKE :search";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= " ORDER BY name ASC";

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil inventory by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM inventory WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Tambah inventory baru
     */
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO inventory (name, unit, stock, min_stock, price_per_unit, supplier, status, created_at)
            VALUES (:name, :unit, :stock, :min_stock, :price_per_unit, :supplier, 'active', NOW())
        ");
        return $stmt->execute([
            ':name' => $data['name'],
            ':unit' => $data['unit'],
            ':stock' => $data['stock'] ?? 0,
            ':min_stock' => $data['min_stock'] ?? 10,
            ':price_per_unit' => $data['price_per_unit'] ?? 0,
            ':supplier' => $data['supplier'] ?? null
        ]);
    }

    /**
     * Update inventory
     */
    public function update($id, $data) {
        $stmt = $this->conn->prepare("
            UPDATE inventory 
            SET name = :name, 
                unit = :unit, 
                min_stock = :min_stock,
                price_per_unit = :price_per_unit,
                supplier = :supplier,
                status = :status,
                updated_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':unit' => $data['unit'],
            ':min_stock' => $data['min_stock'],
            ':price_per_unit' => $data['price_per_unit'] ?? 0,
            ':supplier' => $data['supplier'] ?? null,
            ':status' => $data['status'] ?? 'active'
        ]);
    }

    /**
     * Update stok (dengan log)
     */
    public function updateStock($id, $qty, $type = 'adjustment', $notes = null, $reference_id = null, $reference_type = null, $user_id = null) {
        $this->conn->beginTransaction();
        try {
            // Ambil stok saat ini
            $inventory = $this->getById($id);
            if (!$inventory) {
                throw new Exception("Inventory not found");
            }

            $stock_before = $inventory['stock'];
            $stock_after = $stock_before;

            if ($type === 'in') {
                $stock_after = $stock_before + $qty;
            } elseif ($type === 'out') {
                $stock_after = $stock_before - $qty;
                if ($stock_after < 0) {
                    throw new Exception("Stok tidak cukup");
                }
            } elseif ($type === 'adjustment') {
                $stock_after = $qty;
            }

            // Update stok
            $stmt = $this->conn->prepare("
                UPDATE inventory 
                SET stock = :stock, updated_at = NOW() 
                WHERE id = :id
            ");
            $stmt->execute([
                ':id' => $id,
                ':stock' => $stock_after
            ]);

            // Insert log
            $logStmt = $this->conn->prepare("
                INSERT INTO inventory_log (inventory_id, type, qty, stock_before, stock_after, notes, reference_id, reference_type, created_by, created_at)
                VALUES (:inventory_id, :type, :qty, :stock_before, :stock_after, :notes, :reference_id, :reference_type, :created_by, NOW())
            ");
            $logStmt->execute([
                ':inventory_id' => $id,
                ':type' => $type,
                ':qty' => abs($qty),
                ':stock_before' => $stock_before,
                ':stock_after' => $stock_after,
                ':notes' => $notes,
                ':reference_id' => $reference_id,
                ':reference_type' => $reference_type,
                ':created_by' => $user_id
            ]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    /**
     * Hapus inventory
     */
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM inventory WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Ambil history log inventory
     */
    public function getLogs($inventory_id = null, $limit = 50) {
        $sql = "SELECT il.*, i.name as inventory_name, u.nama as user_name 
                FROM inventory_log il 
                LEFT JOIN inventory i ON il.inventory_id = i.id 
                LEFT JOIN users u ON il.created_by = u.id 
                WHERE 1=1";
        $params = [];

        if ($inventory_id) {
            $sql .= " AND il.inventory_id = :inventory_id";
            $params[':inventory_id'] = $inventory_id;
        }

        $sql .= " ORDER BY il.created_at DESC LIMIT :limit";
        $params[':limit'] = (int)$limit;

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            if ($key === ':limit') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil inventory dengan stok rendah
     */
    public function getLowStock() {
        $stmt = $this->conn->prepare("
            SELECT * FROM inventory 
            WHERE stock <= min_stock AND status = 'active'
            ORDER BY stock ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

