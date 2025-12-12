<?php
/**
 * Model TransaksiItem
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Meja.php';
require_once __DIR__ . '/Transaksi.php';

class TransaksiItem {
    private $conn;

    public function __construct() {
        $db = DatabaseConfig::getInstance();
        $this->conn = $db->getConnection();
    }

    /**
     * Create transaksi item
     */
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO transaksi_items (
                transaksi_id, menu_id, qty, harga_satuan, 
                subtotal, catatan, status_item
            ) VALUES (?, ?, ?, ?, ?, ?, 'waiting')
        ");
        
        return $stmt->execute([
            $data['transaksi_id'],
            $data['menu_id'],
            $data['qty'],
            $data['harga_satuan'],
            $data['subtotal'],
            $data['catatan'] ?? null
        ]);
    }

    /**
     * Get items by transaksi_id
     */
    public function getByTransaksiId($transaksi_id) {
        $stmt = $this->conn->prepare("
            SELECT ti.*, 
                   m.nama_menu, 
                   m.kategori,
                   m.foto
            FROM transaksi_items ti
            JOIN menu m ON ti.menu_id = m.id
            WHERE ti.transaksi_id = ?
            ORDER BY ti.id ASC
        ");
        $stmt->execute([$transaksi_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get item by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT ti.*, 
                   m.nama_menu, 
                   m.kategori
            FROM transaksi_items ti
            JOIN menu m ON ti.menu_id = m.id
            WHERE ti.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Check if column exists
     */
    private function columnExists($table, $column) {
        try {
            $stmt = $this->conn->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get status column name
     */
    private function getStatusColumn() {
        if ($this->columnExists('transaksi', 'status_transaksi')) {
            return 'status_transaksi';
        }
        return 'status';
    }

    /**
     * Get items by status
     */
    public function getByStatus($status) {
        $statusCol = $this->getStatusColumn();
        $hasMejaId = $this->columnExists('transaksi', 'meja_id');
        $hasKodeTransaksi = $this->columnExists('transaksi', 'kode_transaksi');
        $hasCreatedAt = $this->columnExists('transaksi_items', 'created_at');
        
        $mejaJoin = $hasMejaId 
            ? "LEFT JOIN meja m2 ON t.meja_id = m2.id" 
            : "LEFT JOIN meja m2 ON t.nomor_meja = m2.nomor_meja";
        
        $kodeSelect = $hasKodeTransaksi 
            ? "t.kode_transaksi" 
            : "CONCAT('ORD-', t.id) as kode_transaksi";
        
        $orderBy = $hasCreatedAt ? "ti.created_at ASC" : "ti.id ASC";
        
        $stmt = $this->conn->prepare("
            SELECT ti.*, 
                   m.nama_menu, 
                   m.kategori,
                   {$kodeSelect},
                   m2.nomor_meja
            FROM transaksi_items ti
            JOIN menu m ON ti.menu_id = m.id
            JOIN transaksi t ON ti.transaksi_id = t.id
            {$mejaJoin}
            WHERE ti.status_item = ? AND t.{$statusCol} NOT IN ('done', 'selesai')
            ORDER BY {$orderBy}
        ");
        $stmt->execute([$status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get waiting items for dapur
     */
    public function getWaitingItems() {
        return $this->getByStatus('waiting');
    }

    /**
     * Get cooking items for dapur
     */
    public function getCookingItems() {
        return $this->getByStatus('cooking');
    }

    /**
     * Get ready items
     */
    public function getReadyItems() {
        return $this->getByStatus('ready');
    }

    /**
     * Update item status
     */
    public function updateStatus($id, $status) {
        // Cek apakah kolom updated_at ada
        $hasUpdatedAt = $this->columnExists('transaksi_items', 'updated_at');
        $setClause = "status_item = ?";
        if ($hasUpdatedAt) {
            $setClause .= ", updated_at = NOW()";
        }
        
        $stmt = $this->conn->prepare("UPDATE transaksi_items SET {$setClause} WHERE id = ?");
        $result = $stmt->execute([$status, $id]);
        
        // Auto update transaksi status based on items
        if ($result) {
            $item = $this->getById($id);
            if ($item) {
                $this->updateTransaksiStatus($item['transaksi_id']);
            }
        }
        
        return $result;
    }

    /**
     * Update transaksi status based on items
     */
    private function updateTransaksiStatus($transaksi_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as total_items,
                SUM(CASE WHEN status_item = 'waiting' THEN 1 ELSE 0 END) as waiting,
                SUM(CASE WHEN status_item = 'cooking' THEN 1 ELSE 0 END) as cooking,
                SUM(CASE WHEN status_item = 'ready' THEN 1 ELSE 0 END) as ready,
                SUM(CASE WHEN status_item = 'served' THEN 1 ELSE 0 END) as served
            FROM transaksi_items
            WHERE transaksi_id = ?
        ");
        $stmt->execute([$transaksi_id]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        require_once __DIR__ . '/Transaksi.php';
        $transaksiModel = new Transaksi();
        
        // Map status baru ke status lama jika perlu
        if ($stats['served'] == $stats['total_items']) {
            // All items served
            $transaksiModel->updateStatus($transaksi_id, 'served');
        } elseif ($stats['ready'] == $stats['total_items']) {
            // All items ready
            $transaksiModel->updateStatus($transaksi_id, 'ready');
        } elseif ($stats['cooking'] > 0 || $stats['ready'] > 0) {
            // Some items cooking or ready
            $transaksiModel->updateStatus($transaksi_id, 'cooking');
        } elseif ($stats['waiting'] > 0) {
            // All items waiting
            $transaksiModel->updateStatus($transaksi_id, 'waiting');
        }
    }

    /**
     * Update item
     */
    public function update($id, $data) {
        $fields = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            $fields[] = "{$key} = ?";
            $values[] = $value;
        }
        
        $values[] = $id;
        $setClause = implode(', ', $fields);
        
        // Cek apakah kolom updated_at ada
        $hasUpdatedAt = $this->columnExists('transaksi_items', 'updated_at');
        if ($hasUpdatedAt) {
            $setClause .= ", updated_at = NOW()";
        }
        
        $stmt = $this->conn->prepare("UPDATE transaksi_items SET {$setClause} WHERE id = ?");
        return $stmt->execute($values);
    }

    /**
     * Delete item
     */
    public function delete($id) {
        $item = $this->getById($id);
        if (!$item) return false;
        
        $stmt = $this->conn->prepare("DELETE FROM transaksi_items WHERE id = ?");
        $result = $stmt->execute([$id]);
        
        // Recalculate transaksi total
        if ($result) {
            $this->recalculateTransaksiTotal($item['transaksi_id']);
        }
        
        return $result;
    }

    /**
     * Recalculate transaksi total
     */
    private function recalculateTransaksiTotal($transaksi_id) {
        $stmt = $this->conn->prepare("
            SELECT SUM(subtotal) as total FROM transaksi_items WHERE transaksi_id = ?
        ");
        $stmt->execute([$transaksi_id]);
        $total = $stmt->fetchColumn() ?? 0;
        
        $transaksi = (new Transaksi())->getById($transaksi_id);
        if ($transaksi) {
            $subtotal = $total;
            $pajak = $transaksi['pajak'] ?? 0;
            $service = $transaksi['service'] ?? 0;
            $diskon_percent = $transaksi['diskon_percent'] ?? 0;
            $diskon_nominal = $transaksi['diskon_nominal'] ?? 0;
            $charge_tambahan = $transaksi['charge_tambahan'] ?? 0;
            
            $grand_total = $subtotal + $pajak + $service - $diskon_nominal - ($subtotal * $diskon_percent / 100) + $charge_tambahan;
            
            (new Transaksi())->update($transaksi_id, [
                'subtotal' => $subtotal,
                'grand_total' => $grand_total
            ]);
        }
    }
}

