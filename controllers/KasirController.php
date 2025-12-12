<?php
/**
 * Kasir Controller
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Meja.php';
require_once __DIR__ . '/../models/Menu.php';
require_once __DIR__ . '/../models/Transaksi.php';
require_once __DIR__ . '/../models/TransaksiItem.php';

class KasirController {
    private $mejaModel;
    private $menuModel;
    private $transaksiModel;
    private $transaksiItemModel;

    public function __construct() {
        AuthConfig::checkRole(['admin', 'kasir']);
        $this->mejaModel = new Meja();
        $this->menuModel = new Menu();
        $this->transaksiModel = new Transaksi();
        $this->transaksiItemModel = new TransaksiItem();
    }

    /**
     * Get all available meja
     */
    public function getAvailableMeja() {
        return $this->mejaModel->getAvailable();
    }

    /**
     * Get all menu
     */
    public function getMenu($search = null, $kategori = null) {
        if ($search) {
            return $this->menuModel->search($search);
        } elseif ($kategori) {
            return $this->menuModel->getByCategory($kategori);
        } else {
            return $this->menuModel->getAvailable();
        }
    }

    /**
     * Create new order
     */
    public function createOrder($data) {
        // Get database connection untuk transaction
        require_once __DIR__ . '/../config/database.php';
        $db = DatabaseConfig::getInstance();
        $conn = $db->getConnection();
        
        // Mulai transaction
        $conn->beginTransaction();
        
        try {
            // Generate kode transaksi
            $kode_transaksi = $this->generateKodeTransaksi();
            
            // Calculate totals
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $subtotal += $item['subtotal'];
            }
            
            $pajak = ($subtotal * ($data['pajak_percent'] ?? 0)) / 100;
            $service = ($subtotal * ($data['service_percent'] ?? 0)) / 100;
            $diskon_nominal = $data['diskon_nominal'] ?? 0;
            $diskon_percent = $data['diskon_percent'] ?? 0;
            $charge_tambahan = $data['charge_tambahan'] ?? 0;
            
            $grand_total = $subtotal + $pajak + $service - $diskon_nominal - ($subtotal * $diskon_percent / 100) + $charge_tambahan;
            
            // Create transaksi (tanpa transaction karena sudah di controller)
            $transaksiData = [
                'kode_transaksi' => $kode_transaksi,
                'meja_id' => $data['meja_id'] ?? null,
                'user_kasir' => AuthConfig::getUserId(),
                'subtotal' => $subtotal,
                'pajak' => $pajak,
                'service' => $service,
                'grand_total' => $grand_total,
                'metode_pembayaran' => $data['metode_pembayaran'] ?? null,
                'diskon_percent' => $diskon_percent,
                'diskon_nominal' => $diskon_nominal,
                'charge_tambahan' => $charge_tambahan,
                'catatan' => $data['catatan'] ?? null
            ];
            
            $transaksi_id = $this->transaksiModel->create($transaksiData, false); // false = tidak mulai transaction baru
            
            // Create transaksi items
            foreach ($data['items'] as $item) {
                $this->transaksiItemModel->create([
                    'transaksi_id' => $transaksi_id,
                    'menu_id' => $item['menu_id'],
                    'qty' => $item['qty'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal' => $item['subtotal'],
                    'catatan' => $item['catatan'] ?? null
                ]);
            }
            
            // Update transaksi status to waiting
            $this->transaksiModel->updateStatus($transaksi_id, 'waiting');
            
            // Update meja status to occupied
            if (!empty($data['meja_id'])) {
                require_once __DIR__ . '/../models/Meja.php';
                $mejaModel = new Meja();
                $mejaModel->setOccupied($data['meja_id']);
            }
            
            // Commit transaction
            $conn->commit();
            
            return [
                'success' => true,
                'transaksi_id' => $transaksi_id,
                'kode_transaksi' => $kode_transaksi
            ];
        } catch (Exception $e) {
            // Rollback transaction jika ada error
            $conn->rollBack();
            error_log("Create order error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal membuat transaksi: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get order detail
     */
    public function getOrderDetail($transaksi_id) {
        $transaksi = $this->transaksiModel->getById($transaksi_id);
        if (!$transaksi) {
            return null;
        }
        
        $items = $this->transaksiItemModel->getByTransaksiId($transaksi_id);
        $transaksi['items'] = $items;
        
        return $transaksi;
    }

    /**
     * Get active orders
     */
    public function getActiveOrders() {
        return $this->transaksiModel->getActive();
    }

    /**
     * Update order
     */
    public function updateOrder($transaksi_id, $data) {
        try {
            // Update transaksi
            if (isset($data['transaksi'])) {
                $this->transaksiModel->update($transaksi_id, $data['transaksi']);
            }
            
            // Update items
            if (isset($data['items'])) {
                foreach ($data['items'] as $item) {
                    if (isset($item['id'])) {
                        // Update existing item
                        $this->transaksiItemModel->update($item['id'], $item);
                    } else {
                        // Add new item
                        $item['transaksi_id'] = $transaksi_id;
                        $this->transaksiItemModel->create($item);
                    }
                }
            }
            
            // Recalculate total
            $this->recalculateTotal($transaksi_id);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Delete order
     */
    public function deleteOrder($transaksi_id) {
        try {
            $this->transaksiModel->delete($transaksi_id);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Complete order (billing)
     */
    public function completeOrder($transaksi_id, $metode_pembayaran) {
        try {
            $this->transaksiModel->update($transaksi_id, [
                'metode_pembayaran' => $metode_pembayaran,
                'status_transaksi' => 'billing'
            ]);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Finish order (done)
     */
    public function finishOrder($transaksi_id) {
        try {
            $this->transaksiModel->updateStatus($transaksi_id, 'done');
            
            // Update meja to cleaning
            $transaksi = $this->transaksiModel->getById($transaksi_id);
            if ($transaksi && $transaksi['meja_id']) {
                $this->mejaModel->setCleaning($transaksi['meja_id']);
            }
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Generate kode transaksi
     */
    private function generateKodeTransaksi() {
        $date = date('Ymd');
        $db = DatabaseConfig::getInstance();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM transaksi 
            WHERE DATE(jam_dibuat) = CURDATE()
        ");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        
        $number = str_pad($count + 1, 4, '0', STR_PAD_LEFT);
        return "ORD-{$date}-{$number}";
    }

    /**
     * Recalculate order total
     */
    private function recalculateTotal($transaksi_id) {
        $items = $this->transaksiItemModel->getByTransaksiId($transaksi_id);
        $subtotal = 0;
        
        foreach ($items as $item) {
            $subtotal += $item['subtotal'];
        }
        
        $transaksi = $this->transaksiModel->getById($transaksi_id);
        $pajak = ($subtotal * ($transaksi['pajak'] ?? 0)) / 100;
        $service = ($subtotal * ($transaksi['service'] ?? 0)) / 100;
        $diskon_nominal = $transaksi['diskon_nominal'] ?? 0;
        $diskon_percent = $transaksi['diskon_percent'] ?? 0;
        $charge_tambahan = $transaksi['charge_tambahan'] ?? 0;
        
        $grand_total = $subtotal + $pajak + $service - $diskon_nominal - ($subtotal * $diskon_percent / 100) + $charge_tambahan;
        
        $this->transaksiModel->update($transaksi_id, [
            'subtotal' => $subtotal,
            'grand_total' => $grand_total
        ]);
    }
}

