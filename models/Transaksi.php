<?php
/**
 * Model Transaksi
 */
require_once __DIR__ . '/../config/database.php';

class Transaksi {
    private $conn;

    public function __construct() {
        $db = DatabaseConfig::getInstance();
        $this->conn = $db->getConnection();
    }

    /**
     * Create new transaksi
     * @param bool $useTransaction - Jika false, tidak akan memulai transaction (untuk digunakan dalam transaction yang sudah ada)
     */
    public function create($data, $useTransaction = false) {
        if ($useTransaction) {
            $this->conn->beginTransaction();
        }
        try {
            $statusCol = $this->getStatusColumn();
            $hasKodeTransaksi = $this->columnExists('kode_transaksi');
            $hasMejaId = $this->columnExists('meja_id');
            $hasUserKasir = $this->columnExists('user_kasir');
            $hasSubtotal = $this->columnExists('subtotal');
            $hasPajak = $this->columnExists('pajak');
            $hasService = $this->columnExists('service');
            $hasGrandTotal = $this->columnExists('grand_total');
            $hasMetodePembayaran = $this->columnExists('metode_pembayaran');
            $hasDiskonPercent = $this->columnExists('diskon_percent');
            $hasDiskonNominal = $this->columnExists('diskon_nominal');
            $hasChargeTambahan = $this->columnExists('charge_tambahan');
            $hasCatatan = $this->columnExists('catatan');
            $hasJamDibuat = $this->columnExists('jam_dibuat');
            
            // Build columns and values
            $columns = [];
            $placeholders = [];
            $values = [];
            
            if ($hasKodeTransaksi) {
                $columns[] = 'kode_transaksi';
                $placeholders[] = '?';
                $values[] = $data['kode_transaksi'] ?? null;
            }
            
            if ($hasMejaId) {
                $columns[] = 'meja_id';
                $placeholders[] = '?';
                $values[] = $data['meja_id'] ?? null;
            } elseif ($this->columnExists('nomor_meja')) {
                // Fallback to nomor_meja if meja_id doesn't exist
                $columns[] = 'nomor_meja';
                $placeholders[] = '?';
                $values[] = $data['nomor_meja'] ?? null;
            }
            
            if ($hasUserKasir) {
                $columns[] = 'user_kasir';
                $placeholders[] = '?';
                $values[] = $data['user_kasir'] ?? null;
            } elseif ($this->columnExists('user_id')) {
                $columns[] = 'user_id';
                $placeholders[] = '?';
                $values[] = $data['user_kasir'] ?? $data['user_id'] ?? null;
            }
            
            if ($hasSubtotal) {
                $columns[] = 'subtotal';
                $placeholders[] = '?';
                $values[] = $data['subtotal'] ?? 0;
            }
            
            if ($hasPajak) {
                $columns[] = 'pajak';
                $placeholders[] = '?';
                $values[] = $data['pajak'] ?? 0;
            }
            
            if ($hasService) {
                $columns[] = 'service';
                $placeholders[] = '?';
                $values[] = $data['service'] ?? 0;
            }
            
            // Handle grand_total dan total_harga
            // Hitung grand_total jika belum ada di data
            $grandTotal = $data['grand_total'] ?? 0;
            if ($grandTotal == 0) {
                // Hitung manual jika belum dihitung
                $subtotal = $data['subtotal'] ?? 0;
                $pajak = $data['pajak'] ?? 0;
                $service = $data['service'] ?? 0;
                $diskonNominal = $data['diskon_nominal'] ?? 0;
                $diskonPercent = $data['diskon_percent'] ?? 0;
                $chargeTambahan = $data['charge_tambahan'] ?? 0;
                
                $grandTotal = $subtotal + $pajak + $service - $diskonNominal - ($subtotal * $diskonPercent / 100) + $chargeTambahan;
            }
            
            if ($hasGrandTotal) {
                $columns[] = 'grand_total';
                $placeholders[] = '?';
                $values[] = $grandTotal;
            }
            
            // Jika total_harga juga ada (untuk kompatibilitas), isi juga dengan nilai yang sama
            if ($this->columnExists('total_harga')) {
                $columns[] = 'total_harga';
                $placeholders[] = '?';
                $values[] = $grandTotal; // Gunakan grand_total yang sudah dihitung
            }
            
            if ($hasMetodePembayaran) {
                $columns[] = 'metode_pembayaran';
                $placeholders[] = '?';
                $values[] = $data['metode_pembayaran'] ?? null;
            }
            
            // Status column
            $columns[] = $statusCol;
            $placeholders[] = '?';
            // Default status: 'new' untuk status_transaksi, 'pending' untuk status (lama)
            if ($statusCol === 'status_transaksi') {
                $values[] = 'new'; // Sesuai ENUM baru
            } else {
                $values[] = 'pending'; // Untuk kompatibilitas dengan schema lama
            }
            
            if ($hasDiskonPercent) {
                $columns[] = 'diskon_percent';
                $placeholders[] = '?';
                $values[] = $data['diskon_percent'] ?? 0;
            }
            
            if ($hasDiskonNominal) {
                $columns[] = 'diskon_nominal';
                $placeholders[] = '?';
                $values[] = $data['diskon_nominal'] ?? 0;
            }
            
            if ($hasChargeTambahan) {
                $columns[] = 'charge_tambahan';
                $placeholders[] = '?';
                $values[] = $data['charge_tambahan'] ?? 0;
            }
            
            if ($hasCatatan) {
                $columns[] = 'catatan';
                $placeholders[] = '?';
                $values[] = $data['catatan'] ?? null;
            }
            
            // Insert transaksi
            $columnsStr = implode(', ', $columns);
            $placeholdersStr = implode(', ', $placeholders);
            $stmt = $this->conn->prepare("
                INSERT INTO transaksi ({$columnsStr}) VALUES ({$placeholdersStr})
            ");
            
            $stmt->execute($values);

            $transaksi_id = $this->conn->lastInsertId();

            // Update meja status (jangan lakukan di sini jika dalam transaction, lakukan di controller)
            // if (!empty($data['meja_id'])) {
            //     $mejaModel = new Meja();
            //     $mejaModel->setOccupied($data['meja_id']);
            // }

            if ($useTransaction) {
                $this->conn->commit();
            }
            return $transaksi_id;
        } catch (PDOException $e) {
            if ($useTransaction) {
                $this->conn->rollBack();
            }
            // Log error untuk debugging
            error_log("Transaksi create error: " . $e->getMessage());
            throw new Exception("Gagal membuat transaksi: " . $e->getMessage());
        } catch (Exception $e) {
            if ($useTransaction) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Get transaksi by ID
     */
    public function getById($id) {
        $hasMejaId = $this->columnExists('meja_id');
        $hasUserKasir = $this->columnExists('user_kasir');
        
        $mejaJoin = $hasMejaId ? "LEFT JOIN meja m ON t.meja_id = m.id" : "LEFT JOIN meja m ON t.nomor_meja = m.nomor_meja";
        $userJoin = $hasUserKasir 
            ? "LEFT JOIN users u ON t.user_kasir = u.id" 
            : "LEFT JOIN users u ON t.user_id = u.id";
        
        $stmt = $this->conn->prepare("
            SELECT t.*, 
                   m.nomor_meja, 
                   u.nama as kasir_nama
            FROM transaksi t
            {$mejaJoin}
            {$userJoin}
            WHERE t.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Check if column exists
     */
    private function columnExists($column) {
        try {
            $stmt = $this->conn->query("SHOW COLUMNS FROM transaksi LIKE '{$column}'");
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get status column name (status_transaksi or status)
     */
    private function getStatusColumn() {
        if ($this->columnExists('status_transaksi')) {
            return 'status_transaksi';
        }
        return 'status';
    }

    /**
     * Get all transaksi by status
     */
    public function getByStatus($status) {
        $statusCol = $this->getStatusColumn();
        $hasMejaId = $this->columnExists('meja_id');
        $hasUserKasir = $this->columnExists('user_kasir');
        $hasCreatedAt = $this->columnExists('created_at');
        
        $mejaJoin = $hasMejaId ? "LEFT JOIN meja m ON t.meja_id = m.id" : "LEFT JOIN meja m ON t.nomor_meja = m.nomor_meja";
        $userJoin = $hasUserKasir 
            ? "LEFT JOIN users u ON t.user_kasir = u.id" 
            : "LEFT JOIN users u ON t.user_id = u.id";
        $orderBy = $hasCreatedAt ? "t.created_at DESC, t.id DESC" : "t.id DESC";
        
        $stmt = $this->conn->prepare("
            SELECT t.*, 
                   m.nomor_meja, 
                   u.nama as kasir_nama
            FROM transaksi t
            {$mejaJoin}
            {$userJoin}
            WHERE t.{$statusCol} = ?
            ORDER BY {$orderBy}
        ");
        $stmt->execute([$status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get active transaksi (not done)
     */
    public function getActive() {
        $statusCol = $this->getStatusColumn();
        $hasMejaId = $this->columnExists('meja_id');
        $hasUserKasir = $this->columnExists('user_kasir');
        $hasCreatedAt = $this->columnExists('created_at');
        $hasKodeTransaksi = $this->columnExists('kode_transaksi');
        $hasInvoiceNo = $this->columnExists('invoice_no');
        
        $mejaJoin = $hasMejaId ? "LEFT JOIN meja m ON t.meja_id = m.id" : "LEFT JOIN meja m ON t.nomor_meja = m.nomor_meja";
        $userJoin = $hasUserKasir 
            ? "LEFT JOIN users u ON t.user_kasir = u.id" 
            : "LEFT JOIN users u ON t.user_id = u.id";
        $orderBy = $hasCreatedAt ? "t.created_at DESC, t.id DESC" : "t.id DESC";
        
        // Generate kode_transaksi jika tidak ada
        if ($hasKodeTransaksi) {
            $kodeSelect = "COALESCE(t.kode_transaksi, CONCAT('ORD-', DATE_FORMAT(COALESCE(t.created_at, t.jam_dibuat, NOW()), '%Y%m%d'), '-', LPAD(t.id, 4, '0'))) as kode_transaksi";
        } elseif ($hasInvoiceNo) {
            $kodeSelect = "COALESCE(t.invoice_no, CONCAT('ORD-', DATE_FORMAT(COALESCE(t.created_at, t.jam_dibuat, NOW()), '%Y%m%d'), '-', LPAD(t.id, 4, '0'))) as kode_transaksi";
        } else {
            $kodeSelect = "CONCAT('ORD-', DATE_FORMAT(COALESCE(t.created_at, t.jam_dibuat, NOW()), '%Y%m%d'), '-', LPAD(t.id, 4, '0')) as kode_transaksi";
        }
        
        $stmt = $this->conn->prepare("
            SELECT t.*, 
                   COALESCE(m.nomor_meja, t.nomor_meja) as nomor_meja,
                   {$kodeSelect},
                   u.nama as kasir_nama
            FROM transaksi t
            {$mejaJoin}
            {$userJoin}
            WHERE t.{$statusCol} NOT IN ('done', 'selesai')
            ORDER BY {$orderBy}
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update transaksi status
     */
    public function updateStatus($id, $status) {
        $statusCol = $this->getStatusColumn();
        
        // Map status baru ke status lama jika perlu (hanya untuk kolom 'status' lama)
        $statusMap = [
            'new' => 'pending',
            'waiting' => 'pending',
            'cooking' => 'diproses',
            'ready' => 'siap',
            'served' => 'siap',
            'billing' => 'siap',
            'done' => 'selesai'
        ];
        
        // Jika menggunakan kolom status (lama), map ke nilai yang sesuai
        // Jika menggunakan status_transaksi (baru), gunakan nilai asli
        if ($statusCol === 'status' && isset($statusMap[$status])) {
            $mappedStatus = $statusMap[$status];
        } else {
            // Untuk status_transaksi, gunakan nilai asli (harus sesuai ENUM)
            $mappedStatus = $status;
        }
        
        $setClause = "{$statusCol} = ?";
        $params = [$mappedStatus, $id];
        
        // Update jam_selesai jika ada kolomnya
        if ($status === 'done' || $status === 'selesai') {
            if ($this->columnExists('jam_selesai')) {
                $setClause .= ", jam_selesai = NOW()";
            }
        }
        
        // Update status terlebih dahulu
        $stmt = $this->conn->prepare("UPDATE transaksi SET {$setClause} WHERE id = ?");
        $result = $stmt->execute($params);
        
        // Setelah status berhasil diupdate, buat record finance jika status adalah done/selesai
        if ($result && ($status === 'done' || $status === 'selesai')) {
            try {
                // Ambil data transaksi yang sudah terupdate
                $transaksi = $this->getById($id);
                if ($transaksi) {
                    // Ambil grand_total atau total_harga
                    $grandTotal = $transaksi['grand_total'] ?? $transaksi['total_harga'] ?? 0;
                    
                    if ($grandTotal > 0) {
                        // Cek apakah sudah ada record finance untuk transaksi ini
                        $stmt_check = $this->conn->prepare("
                            SELECT COUNT(*) FROM finance 
                            WHERE reference_type = 'transaksi' AND reference_id = ?
                        ");
                        $stmt_check->execute([$id]);
                        $exists = $stmt_check->fetchColumn() > 0;
                        
                        if (!$exists) {
                            // Ambil user_kasir atau user_id
                            $userKasir = $transaksi['user_kasir'] ?? $transaksi['user_id'] ?? null;
                            
                            // Buat record finance
                            $stmt_finance = $this->conn->prepare("
                                INSERT INTO finance (type, description, amount, category, reference_id, reference_type, created_by, created_at)
                                VALUES ('income', ?, ?, 'penjualan', ?, 'transaksi', ?, NOW())
                            ");
                            $kode = $transaksi['kode_transaksi'] ?? ('TRX-' . $id);
                            $description = "Pendapatan dari transaksi {$kode}";
                            
                            $stmt_finance->execute([
                                $description,
                                $grandTotal,
                                $id,
                                $userKasir
                            ]);
                            
                            error_log("Finance record created for transaksi ID: {$id}, Amount: {$grandTotal}");
                        } else {
                            error_log("Finance record already exists for transaksi ID: {$id}");
                        }
                    } else {
                        error_log("Grand total is 0 or null for transaksi ID: {$id}");
                    }
                } else {
                    error_log("Transaksi not found for ID: {$id}");
                }
            } catch (Exception $e) {
                // Log error tapi jangan gagalkan update status
                error_log("Error creating finance record for transaksi ID {$id}: " . $e->getMessage());
            }
        }
        
        return $result;
    }

    /**
     * Update transaksi
     */
    public function update($id, $data) {
        // Cek apakah kolom metode_pembayaran ada
        $hasMetodePembayaran = $this->columnExists('metode_pembayaran');
        $hasUangDiberikan = $this->columnExists('uang_diberikan');
        $hasKembalian = $this->columnExists('kembalian');
        
        $fields = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            // Skip jika kolom tidak ada
            if ($key === 'metode_pembayaran' && !$hasMetodePembayaran) {
                continue;
            }
            if ($key === 'uang_diberikan' && !$hasUangDiberikan) {
                continue;
            }
            if ($key === 'kembalian' && !$hasKembalian) {
                continue;
            }
            
            // Handle metode_pembayaran khusus untuk ENUM
            if ($key === 'metode_pembayaran' && $value !== null && $hasMetodePembayaran) {
                // Cek tipe kolom metode_pembayaran
                $columnInfo = $this->getColumnInfo('metode_pembayaran');
                if ($columnInfo) {
                    $columnType = strtolower($columnInfo['Type']);
                    
                    // Jika ENUM, validasi nilai
                    if (strpos($columnType, 'enum') !== false) {
                        // Extract ENUM values
                        preg_match("/enum\((.*)\)/i", $columnInfo['Type'], $matches);
                        if (!empty($matches[1])) {
                            $enumValues = array_map(function($v) {
                                return trim($v, "'\"");
                            }, explode(',', $matches[1]));
                            
                            // Normalize value (lowercase)
                            $normalizedValue = strtolower(trim($value));
                            
                            // Map common values
                            $valueMap = [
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
                            
                            // Map value jika ada
                            if (isset($valueMap[$normalizedValue])) {
                                $normalizedValue = $valueMap[$normalizedValue];
                            }
                            
                            // Cek apakah nilai valid di ENUM
                            if (in_array($normalizedValue, $enumValues)) {
                                $value = $normalizedValue;
                            } else {
                                // Jika tidak valid, gunakan nilai pertama dari ENUM atau null
                                $value = !empty($enumValues) ? $enumValues[0] : null;
                            }
                        }
                    }
                    // Jika VARCHAR atau TEXT, langsung gunakan (tapi normalize ke lowercase)
                    else {
                        $value = strtolower(trim($value));
                    }
                }
            }
            
            // Skip null values untuk kolom yang tidak nullable
            if ($value === null && $key !== 'metode_pembayaran') {
                continue;
            }
            
            $fields[] = "{$key} = ?";
            $values[] = $value;
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $values[] = $id;
        $setClause = implode(', ', $fields);
        
        try {
            $stmt = $this->conn->prepare("UPDATE transaksi SET {$setClause} WHERE id = ?");
            return $stmt->execute($values);
        } catch (PDOException $e) {
            error_log("Error updating transaksi: " . $e->getMessage());
            // Jika error karena ENUM, coba dengan nilai default
            if (strpos($e->getMessage(), 'Data truncated') !== false && isset($data['metode_pembayaran'])) {
                // Coba update tanpa metode_pembayaran atau dengan nilai null
                unset($data['metode_pembayaran']);
                return $this->update($id, $data);
            }
            throw $e;
        }
    }
    
    /**
     * Get column info
     */
    private function getColumnInfo($column) {
        try {
            $stmt = $this->conn->query("SHOW COLUMNS FROM transaksi WHERE Field = '{$column}'");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Delete transaksi
     */
    public function delete($id) {
        $this->conn->beginTransaction();
        try {
            // Get meja_id before delete
            $transaksi = $this->getById($id);
            
            // Delete transaksi items (cascade)
            $stmt = $this->conn->prepare("DELETE FROM transaksi_items WHERE transaksi_id = ?");
            $stmt->execute([$id]);
            
            // Delete transaksi
            $stmt = $this->conn->prepare("DELETE FROM transaksi WHERE id = ?");
            $stmt->execute([$id]);
            
            // Update meja status if exists
            if (!empty($transaksi['meja_id'])) {
                $mejaModel = new Meja();
                $mejaModel->setAvailable($transaksi['meja_id']);
            }
            
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
}

