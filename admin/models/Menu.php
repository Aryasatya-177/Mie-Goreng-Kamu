<?php
/**
 * Model untuk Manajemen Menu (Extended dari models/Menu.php)
 */
require_once __DIR__ . '/../../db.php';

class AdminMenu {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Ambil semua menu
     */
    public function getAll($filters = []) {
        // Cek kolom status yang ada
        $cols = $this->getMenuColumns();
        $statusCol = $cols['status'] ?? 'status_menu';
        
        $sql = "SELECT * FROM menu WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            // Map status baru ke status lama jika perlu
            $statusValue = $filters['status'];
            if ($statusCol === 'status_menu') {
                // Map: active -> tersedia, inactive -> habis
                $statusValue = ($filters['status'] === 'active') ? 'tersedia' : (($filters['status'] === 'inactive') ? 'habis' : $filters['status']);
            }
            $sql .= " AND {$statusCol} = :status";
            $params[':status'] = $statusValue;
        } else {
            // Jika tidak ada filter status, tampilkan SEMUA menu KECUALI yang sudah dihapus (habis/inactive)
            // Ini termasuk menu baru yang belum punya status (akan ditampilkan juga)
            if ($statusCol === 'status_menu') {
                // Tampilkan menu dengan status 'tersedia' atau NULL/empty (menu baru)
                $sql .= " AND ({$statusCol} = 'tersedia' OR {$statusCol} IS NULL OR {$statusCol} = '')";
            } else {
                // Tampilkan menu dengan status 'active'/'aktif' atau NULL/empty (menu baru)
                $sql .= " AND ({$statusCol} = 'active' OR {$statusCol} = 'aktif' OR {$statusCol} IS NULL OR {$statusCol} = '')";
            }
        }

        if (!empty($filters['kategori'])) {
            $sql .= " AND kategori = :kategori";
            $params[':kategori'] = $filters['kategori'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND nama_menu LIKE :search";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= " ORDER BY id DESC, nama_menu ASC";

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Normalize kolom untuk kompatibilitas
        foreach ($results as &$row) {
            // Map kolom image
            if (isset($row['foto']) && !isset($row['gambar'])) {
                $row['gambar'] = $row['foto'];
            }
            // Map kolom harga
            if (isset($row['harga_jual']) && !isset($row['harga'])) {
                $row['harga'] = $row['harga_jual'];
            }
            // Map kolom status
            if (isset($row['status_menu']) && !isset($row['status'])) {
                $row['status'] = ($row['status_menu'] === 'tersedia') ? 'active' : 'inactive';
            }
        }
        
        return $results;
    }

    /**
     * Ambil menu by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM menu WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil kategori
     */
    public function getCategories() {
        $stmt = $this->conn->query("SELECT DISTINCT kategori FROM menu WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Cek kolom yang ada di tabel menu
     */
    private function getMenuColumns() {
        $stmt = $this->conn->query("SHOW COLUMNS FROM menu");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return [
            'image' => in_array('foto', $columns) ? 'foto' : (in_array('gambar', $columns) ? 'gambar' : null),
            'price' => in_array('harga_jual', $columns) ? 'harga_jual' : (in_array('harga', $columns) ? 'harga' : null),
            'status' => in_array('status_menu', $columns) ? 'status_menu' : (in_array('status', $columns) ? 'status' : null),
            'harga_modal' => in_array('harga_modal', $columns)
        ];
    }

    /**
     * Tambah menu baru
     */
    public function create($data) {
        $cols = $this->getMenuColumns();
        $imageCol = $cols['image'] ?? 'foto';
        $priceCol = $cols['price'] ?? 'harga_jual';
        $statusCol = $cols['status'] ?? 'status_menu';
        $hasHargaModal = $cols['harga_modal'] ?? false;
        
        // Map status
        $statusValue = 'tersedia'; // default untuk status_menu
        if ($statusCol === 'status') {
            $statusValue = 'active';
        }
        
        // Build SQL dengan kolom yang ada
        $sqlColumns = "nama_menu, kategori, {$priceCol}, {$imageCol}, deskripsi, {$statusCol}";
        $sqlValues = ":nama_menu, :kategori, :harga, :gambar, :deskripsi, :status";
        $params = [
            ':nama_menu' => $data['nama_menu'],
            ':kategori' => $data['kategori'] ?? null,
            ':harga' => $data['harga'],
            ':gambar' => $data['gambar'] ?? null,
            ':deskripsi' => $data['deskripsi'] ?? null,
            ':status' => $statusValue
        ];
        
        // Tambahkan harga_modal jika kolom ada
        if ($hasHargaModal) {
            $sqlColumns .= ", harga_modal";
            $sqlValues .= ", :harga_modal";
            $params[':harga_modal'] = $data['harga_modal'] ?? 0;
        }
        
        $sql = "INSERT INTO menu ({$sqlColumns}, created_at)
                VALUES ({$sqlValues}, NOW())";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Update menu
     */
    public function update($id, $data) {
        $cols = $this->getMenuColumns();
        $imageCol = $cols['image'] ?? 'foto';
        $priceCol = $cols['price'] ?? 'harga_jual';
        $statusCol = $cols['status'] ?? 'status_menu';
        $hasHargaModal = $cols['harga_modal'] ?? false;
        
        $sql = "UPDATE menu SET nama_menu = :nama_menu, kategori = :kategori, {$priceCol} = :harga, deskripsi = :deskripsi";
        $params = [
            ':id' => $id,
            ':nama_menu' => $data['nama_menu'],
            ':kategori' => $data['kategori'] ?? null,
            ':harga' => $data['harga'],
            ':deskripsi' => $data['deskripsi'] ?? null,
        ];

        // Tambahkan harga_modal jika kolom ada dan ada di data
        if ($hasHargaModal && isset($data['harga_modal'])) {
            $sql .= ", harga_modal = :harga_modal";
            $params[':harga_modal'] = $data['harga_modal'] ?? 0;
        }

        if (!empty($data['gambar'])) {
            $sql .= ", {$imageCol} = :gambar";
            $params[':gambar'] = $data['gambar'];
        }

        if (!empty($data['status'])) {
            // Map status
            $statusValue = $data['status'];
            if ($statusCol === 'status_menu') {
                $statusValue = ($data['status'] === 'active') ? 'tersedia' : (($data['status'] === 'inactive') ? 'habis' : $data['status']);
            }
            $sql .= ", {$statusCol} = :status";
            $params[':status'] = $statusValue;
        }

        $sql .= " WHERE id = :id";

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Hapus menu (hard delete - benar-benar menghapus dari database)
     * @param int $id ID menu yang akan dihapus
     * @param bool $forceDelete Jika true, hapus permanen meskipun digunakan di transaksi
     */
    public function delete($id, $forceDelete = false) {
        try {
            // Jika force delete, langsung hapus tanpa cek
            if ($forceDelete) {
                $stmt = $this->conn->prepare("DELETE FROM menu WHERE id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $result = $stmt->execute();
                
                // Verifikasi penghapusan
                if ($result) {
                    $stmt_verify = $this->conn->prepare("SELECT COUNT(*) as count FROM menu WHERE id = :id");
                    $stmt_verify->bindParam(':id', $id, PDO::PARAM_INT);
                    $stmt_verify->execute();
                    $verify = $stmt_verify->fetch(PDO::FETCH_ASSOC);
                    return ($verify && $verify['count'] == 0);
                }
                return $result;
            }
            
            // Cek apakah tabel transaksi_items ada
            $stmt_table = $this->conn->query("SHOW TABLES LIKE 'transaksi_items'");
            $hasTransaksiItems = ($stmt_table->rowCount() > 0);
            
            $isUsed = false;
            
            if ($hasTransaksiItems) {
                // Cek apakah menu digunakan di transaksi_items
                try {
                    $stmt_check = $this->conn->prepare("
                        SELECT COUNT(*) as count 
                        FROM transaksi_items 
                        WHERE menu_id = :id
                    ");
                    $stmt_check->bindParam(':id', $id, PDO::PARAM_INT);
                    $stmt_check->execute();
                    $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    $isUsed = ($result && $result['count'] > 0);
                } catch (PDOException $e) {
                    error_log("Check transaksi_items error: " . $e->getMessage());
                    $isUsed = false;
                }
            }
            
            // Cek juga di detail_transaksi jika ada
            if (!$isUsed) {
                $stmt_table2 = $this->conn->query("SHOW TABLES LIKE 'detail_transaksi'");
                if ($stmt_table2->rowCount() > 0) {
                    try {
                        $stmt_check = $this->conn->prepare("
                            SELECT COUNT(*) as count 
                            FROM detail_transaksi 
                            WHERE menu_id = :id
                        ");
                        $stmt_check->bindParam(':id', $id, PDO::PARAM_INT);
                        $stmt_check->execute();
                        $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                        $isUsed = ($result && $result['count'] > 0);
                    } catch (PDOException $e) {
                        error_log("Check detail_transaksi error: " . $e->getMessage());
                    }
                }
            }
            
            // Coba hapus permanen dulu (meskipun digunakan, karena admin minta hapus)
            try {
                $stmt = $this->conn->prepare("DELETE FROM menu WHERE id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $result = $stmt->execute();
                
                // Verifikasi penghapusan
                if ($result) {
                    $stmt_verify = $this->conn->prepare("SELECT COUNT(*) as count FROM menu WHERE id = :id");
                    $stmt_verify->bindParam(':id', $id, PDO::PARAM_INT);
                    $stmt_verify->execute();
                    $verify = $stmt_verify->fetch(PDO::FETCH_ASSOC);
                    if ($verify && $verify['count'] == 0) {
                        return true; // Berhasil dihapus permanen
                    }
                }
                
                // Jika masih ada, berarti ada foreign key constraint
                // Gunakan soft delete sebagai fallback
                $cols = $this->getMenuColumns();
                $statusCol = $cols['status'] ?? 'status_menu';
                $statusValue = ($statusCol === 'status_menu') ? 'habis' : 'inactive';
                
                $stmt = $this->conn->prepare("UPDATE menu SET {$statusCol} = :status WHERE id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->bindValue(':status', $statusValue);
                return $stmt->execute();
                
            } catch (PDOException $e) {
                // Jika ada foreign key constraint, gunakan soft delete
                if (strpos($e->getMessage(), 'foreign key') !== false || 
                    strpos($e->getMessage(), '1451') !== false ||
                    $e->getCode() == '23000') {
                    $cols = $this->getMenuColumns();
                    $statusCol = $cols['status'] ?? 'status_menu';
                    $statusValue = ($statusCol === 'status_menu') ? 'habis' : 'inactive';
                    
                    $stmt = $this->conn->prepare("UPDATE menu SET {$statusCol} = :status WHERE id = :id");
                    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                    $stmt->bindValue(':status', $statusValue);
                    return $stmt->execute();
                }
                throw $e;
            }
        } catch (PDOException $e) {
            error_log("Delete menu error: " . $e->getMessage());
            error_log("Error code: " . $e->getCode());
            error_log("Error info: " . print_r($e->errorInfo, true));
            
            // Jika ada foreign key constraint error, coba soft delete
            if (strpos($e->getMessage(), 'foreign key') !== false || 
                strpos($e->getMessage(), '1451') !== false ||
                $e->getCode() == '23000') {
                $cols = $this->getMenuColumns();
                $statusCol = $cols['status'] ?? 'status_menu';
                $statusValue = ($statusCol === 'status_menu') ? 'habis' : 'inactive';
                
                $stmt = $this->conn->prepare("UPDATE menu SET {$statusCol} = :status WHERE id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->bindValue(':status', $statusValue);
                return $stmt->execute();
            }
            throw $e;
        }
    }

    /**
     * Statistik menu terjual
     */
    public function getSalesStats($menu_id = null, $period = 'month') {
        $dateCondition = '';
        switch ($period) {
            case 'today':
                $dateCondition = "DATE(t.created_at) = CURDATE() OR DATE(t.jam_dibuat) = CURDATE()";
                break;
            case 'week':
                $dateCondition = "YEARWEEK(t.created_at) = YEARWEEK(CURDATE()) OR YEARWEEK(t.jam_dibuat) = YEARWEEK(CURDATE())";
                break;
            case 'month':
                $dateCondition = "YEAR(t.created_at) = YEAR(CURDATE()) AND MONTH(t.created_at) = MONTH(CURDATE()) OR (YEAR(t.jam_dibuat) = YEAR(CURDATE()) AND MONTH(t.jam_dibuat) = MONTH(CURDATE()))";
                break;
            default:
                $dateCondition = "1=1";
        }

        // Cek apakah tabel transaksi_items ada
        $stmt = $this->conn->query("SHOW TABLES LIKE 'transaksi_items'");
        $hasTransaksiItems = ($stmt->rowCount() > 0);

        if ($hasTransaksiItems) {
            $sql = "
                SELECT 
                    m.id,
                    m.nama_menu,
                    COUNT(ti.id) as jumlah_terjual,
                    SUM(ti.subtotal) as total_pendapatan,
                    SUM(ti.qty) as total_qty
                FROM menu m
                LEFT JOIN transaksi_items ti ON m.id = ti.menu_id
                LEFT JOIN transaksi t ON ti.transaksi_id = t.id
                WHERE ({$dateCondition}) AND (t.status_transaksi = 'done' OR t.status = 'selesai')
            ";
        } else {
            $sql = "
                SELECT 
                    m.id,
                    m.nama_menu,
                    COUNT(dt.id) as jumlah_terjual,
                    SUM(dt.subtotal) as total_pendapatan,
                    SUM(dt.qty) as total_qty
                FROM menu m
                LEFT JOIN detail_transaksi dt ON m.id = dt.menu_id
                LEFT JOIN transaksi t ON dt.transaksi_id = t.id
                WHERE ({$dateCondition}) AND (t.status = 'selesai' OR t.status = 'done')
            ";
        }

        if ($menu_id) {
            $sql .= " AND m.id = :menu_id";
        }

        $sql .= " GROUP BY m.id, m.nama_menu ORDER BY jumlah_terjual DESC";

        $stmt = $this->conn->prepare($sql);
        if ($menu_id) {
            $stmt->bindParam(':menu_id', $menu_id, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Top 3 menu terpopuler
     */
    public function getTop3() {
        // Cek kolom yang ada
        $cols = $this->getMenuColumns();
        $imageCol = $cols['image'] ?? 'foto';
        $priceCol = $cols['price'] ?? 'harga_jual';
        
        // Cek apakah tabel transaksi_items ada
        $stmt = $this->conn->query("SHOW TABLES LIKE 'transaksi_items'");
        $hasTransaksiItems = ($stmt->rowCount() > 0);

        // Cek kolom status transaksi
        $stmt_status = $this->conn->query("SHOW COLUMNS FROM transaksi");
        $transaksiColumns = $stmt_status->fetchAll(PDO::FETCH_COLUMN);
        $hasStatusTransaksi = in_array('status_transaksi', $transaksiColumns);
        $statusCondition = $hasStatusTransaksi 
            ? "(t.status_transaksi = 'done' OR t.status = 'selesai')"
            : "(t.status = 'selesai' OR t.status = 'done')";
        
        // Cek apakah ada kolom qty di transaksi_items
        $hasQty = false;
        if ($hasTransaksiItems) {
            $stmt_qty = $this->conn->query("SHOW COLUMNS FROM transaksi_items LIKE 'qty'");
            $hasQty = ($stmt_qty->rowCount() > 0);
        } else {
            $stmt_qty = $this->conn->query("SHOW COLUMNS FROM detail_transaksi LIKE 'qty'");
            $hasQty = ($stmt_qty->rowCount() > 0);
        }

        if ($hasTransaksiItems) {
            // Gunakan SUM(qty) untuk menghitung total quantity yang dipesan, bukan COUNT
            $qtyField = $hasQty ? "SUM(ti.qty)" : "COUNT(ti.id)";
            $sql = "
                SELECT 
                    m.id,
                    m.nama_menu,
                    m.{$imageCol} as gambar,
                    m.{$priceCol} as harga,
                    {$qtyField} as jumlah_dipesan,
                    COALESCE(SUM(ti.subtotal), 0) as total_pendapatan
                FROM menu m
                INNER JOIN transaksi_items ti ON m.id = ti.menu_id
                INNER JOIN transaksi t ON ti.transaksi_id = t.id
                WHERE {$statusCondition}
                GROUP BY m.id, m.nama_menu, m.{$imageCol}, m.{$priceCol}
                HAVING jumlah_dipesan > 0
                ORDER BY jumlah_dipesan DESC
                LIMIT 3
            ";
        } else {
            // Gunakan SUM(qty) untuk menghitung total quantity yang dipesan, bukan COUNT
            $qtyField = $hasQty ? "SUM(dt.qty)" : "COUNT(dt.id)";
            $sql = "
                SELECT 
                    m.id,
                    m.nama_menu,
                    m.{$imageCol} as gambar,
                    m.{$priceCol} as harga,
                    {$qtyField} as jumlah_dipesan,
                    COALESCE(SUM(dt.subtotal), 0) as total_pendapatan
                FROM menu m
                INNER JOIN detail_transaksi dt ON m.id = dt.menu_id
                INNER JOIN transaksi t ON dt.transaksi_id = t.id
                WHERE {$statusCondition}
                GROUP BY m.id, m.nama_menu, m.{$imageCol}, m.{$priceCol}
                HAVING jumlah_dipesan > 0
                ORDER BY jumlah_dipesan DESC
                LIMIT 3
            ";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

