<?php
/**
 * API: Update Transaction Status
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../controllers/TransaksiController.php';

if (!AuthConfig::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['transaksi_id']) || !isset($data['status'])) {
        echo json_encode(['success' => false, 'message' => 'Transaksi ID and status required']);
        exit;
    }
    
    $controller = new TransaksiController();
    
    // Jika status adalah 'billing', update metode pembayaran juga dan ubah ke 'done'
    if ($data['status'] === 'billing') {
        require_once __DIR__ . '/../models/Transaksi.php';
        require_once __DIR__ . '/../models/Meja.php';
        
        $transaksiModel = new Transaksi();
        
        // Update metode pembayaran jika ada
        if (isset($data['metode_pembayaran']) && !empty($data['metode_pembayaran'])) {
            // Normalize metode pembayaran (lowercase)
            $metode = strtolower(trim($data['metode_pembayaran']));
            
            // Map common values
            $metodeMap = [
                'debit' => 'debit',
                'kredit' => 'kredit',
                'credit' => 'kredit',
                'cash' => 'cash',
                'tunai' => 'cash',
                'transfer' => 'transfer',
                'qris' => 'qris',
                'ewallet' => 'ewallet',
                'cod' => 'cod'
            ];
            
            // Map jika ada
            if (isset($metodeMap[$metode])) {
                $metode = $metodeMap[$metode];
            }
            
            $updateData = ['metode_pembayaran' => $metode];
            
            // Jika cash, simpan uang_diberikan dan kembalian
            if ($metode === 'cash' && isset($data['uang_diberikan']) && isset($data['kembalian'])) {
                $updateData['uang_diberikan'] = floatval($data['uang_diberikan']);
                $updateData['kembalian'] = floatval($data['kembalian']);
            }
            
            try {
                $transaksiModel->update($data['transaksi_id'], $updateData);
            } catch (Exception $e) {
                // Log error tapi jangan gagalkan proses billing
                error_log("Error updating metode_pembayaran: " . $e->getMessage());
            }
        }
        
        // Update status ke 'done' setelah billing
        $result = $controller->updateStatus($data['transaksi_id'], 'done');
        
        // Update meja status ke cleaning jika ada meja_id
        $transaksi = $transaksiModel->getById($data['transaksi_id']);
        if ($transaksi) {
            // Cek apakah ada meja_id atau nomor_meja
            $meja_id = $transaksi['meja_id'] ?? null;
            if (!$meja_id && !empty($transaksi['nomor_meja'])) {
                // Jika tidak ada meja_id, cari berdasarkan nomor_meja
                $mejaModel = new Meja();
                $mejaList = $mejaModel->getAll();
                foreach ($mejaList as $meja) {
                    if ($meja['nomor_meja'] === $transaksi['nomor_meja']) {
                        $meja_id = $meja['id'];
                        break;
                    }
                }
            }
            
            if ($meja_id) {
                $mejaModel = new Meja();
                $mejaModel->setCleaning($meja_id);
            }
        }
    } else {
        $result = $controller->updateStatus($data['transaksi_id'], $data['status']);
    }
    
    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


