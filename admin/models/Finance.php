<?php
/**
 * Model untuk Manajemen Keuangan (Pendapatan & Pengeluaran)
 */
require_once __DIR__ . '/../../db.php';

class Finance {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Ambil semua data finance dengan filter
     */
    public function getAll($filters = []) {
        $sql = "SELECT f.*, u.nama as created_by_name 
                FROM finance f 
                LEFT JOIN users u ON f.created_by = u.id 
                WHERE 1=1";
        $params = [];

        // Filter type
        if (!empty($filters['type'])) {
            $sql .= " AND f.type = :type";
            $params[':type'] = $filters['type'];
        }

        // Filter category
        if (!empty($filters['category'])) {
            $sql .= " AND f.category = :category";
            $params[':category'] = $filters['category'];
        }

        // Filter tanggal
        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(f.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(f.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        // Filter search
        if (!empty($filters['search'])) {
            $sql .= " AND f.description LIKE :search";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= " ORDER BY f.created_at DESC";

        // Limit & Offset
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = (int)$filters['limit'];
            if (!empty($filters['offset'])) {
                $sql .= " OFFSET :offset";
                $params[':offset'] = (int)$filters['offset'];
            }
        }

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            if ($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil finance by ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT f.*, u.nama as created_by_name 
            FROM finance f 
            LEFT JOIN users u ON f.created_by = u.id 
            WHERE f.id = :id
        ");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Tambah finance baru
     */
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO finance (type, description, amount, category, reference_id, reference_type, created_by, created_at)
            VALUES (:type, :description, :amount, :category, :reference_id, :reference_type, :created_by, NOW())
        ");
        return $stmt->execute([
            ':type' => $data['type'],
            ':description' => $data['description'],
            ':amount' => $data['amount'],
            ':category' => $data['category'] ?? null,
            ':reference_id' => $data['reference_id'] ?? null,
            ':reference_type' => $data['reference_type'] ?? null,
            ':created_by' => $data['created_by'] ?? null
        ]);
    }

    /**
     * Update finance
     */
    public function update($id, $data) {
        $stmt = $this->conn->prepare("
            UPDATE finance 
            SET description = :description, 
                amount = :amount, 
                category = :category,
                updated_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id' => $id,
            ':description' => $data['description'],
            ':amount' => $data['amount'],
            ':category' => $data['category'] ?? null
        ]);
    }

    /**
     * Hapus finance
     */
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM finance WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Statistik finance (termasuk dari transaksi)
     */
    public function getStats($period = 'today') {
        // Cek kolom transaksi
        $stmt_check = $this->conn->query("SHOW COLUMNS FROM transaksi");
        $columns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
        $hasStatusTransaksi = in_array('status_transaksi', $columns);
        $hasGrandTotal = in_array('grand_total', $columns);
        $hasTotalHarga = in_array('total_harga', $columns);
        $hasCreatedAt = in_array('created_at', $columns);
        $hasJamDibuat = in_array('jam_dibuat', $columns);
        $hasJamSelesai = in_array('jam_selesai', $columns);
        
        $statusCol = $hasStatusTransaksi ? 'status_transaksi' : 'status';
        $totalCol = $hasGrandTotal ? 'grand_total' : 'total_harga';
        // Gunakan jam_selesai jika ada, jika tidak gunakan created_at/jam_dibuat
        $dateCol = $hasJamSelesai ? 'jam_selesai' : ($hasCreatedAt ? 'created_at' : ($hasJamDibuat ? 'jam_dibuat' : 'created_at'));
        
        // Build status condition untuk transaksi selesai
        $statusCondition = $hasStatusTransaksi 
            ? "(t.{$statusCol} = 'done' OR t.status = 'selesai')"
            : "(t.status = 'selesai' OR t.status = 'done')";
        
        // Build date condition
        $dateCondition = '';
        $transaksiDateCondition = '';
        switch ($period) {
            case 'today':
                $dateCondition = "DATE(created_at) = CURDATE()";
                $transaksiDateCondition = "DATE(t.{$dateCol}) = CURDATE()";
                break;
            case 'week':
                $dateCondition = "YEARWEEK(created_at) = YEARWEEK(CURDATE())";
                $transaksiDateCondition = "YEARWEEK(t.{$dateCol}) = YEARWEEK(CURDATE())";
                break;
            case 'month':
                $dateCondition = "YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())";
                $transaksiDateCondition = "YEAR(t.{$dateCol}) = YEAR(CURDATE()) AND MONTH(t.{$dateCol}) = MONTH(CURDATE())";
                break;
            default:
                $dateCondition = "1=1";
                $transaksiDateCondition = "1=1";
        }

        // Ambil dari tabel finance untuk expense saja
        $stmt = $this->conn->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense
            FROM finance
            WHERE {$dateCondition}
        ");
        $stmt->execute();
        $financeStats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Hitung pendapatan LANGSUNG dari transaksi yang sudah selesai
        // Ini lebih akurat karena sesuai dengan total harga pesanan yang sebenarnya
        $sql2 = "SELECT COALESCE(SUM(";
        if ($hasGrandTotal) {
            $sql2 .= "t.grand_total";
        } elseif ($hasTotalHarga) {
            $sql2 .= "t.total_harga";
        } else {
            $sql2 .= "0";
        }
        $sql2 .= "), 0) as total_income 
                  FROM transaksi t 
                  WHERE {$statusCondition} 
                    AND {$transaksiDateCondition}";
        
        $stmt2 = $this->conn->prepare($sql2);
        $stmt2->execute();
        $transaksiStats = $stmt2->fetch(PDO::FETCH_ASSOC);
        
        // Ambil juga income dari finance yang BUKAN dari transaksi (untuk pendapatan manual)
        $stmt3 = $this->conn->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN type = 'income' AND (reference_type != 'transaksi' OR reference_type IS NULL) THEN amount ELSE 0 END), 0) as total_income_manual
            FROM finance
            WHERE {$dateCondition}
        ");
        $stmt3->execute();
        $financeIncomeManual = $stmt3->fetch(PDO::FETCH_ASSOC);
        
        // Total pendapatan = pendapatan dari transaksi + pendapatan manual dari finance
        $total_income = ($transaksiStats['total_income'] ?? 0) + ($financeIncomeManual['total_income_manual'] ?? 0);
        $total_expense = $financeStats['total_expense'] ?? 0;
        $profit = $total_income - $total_expense;
        
        return [
            'total_income' => $total_income,
            'total_expense' => $total_expense,
            'profit' => $profit
        ];
    }

    /**
     * Grafik pendapatan harian (termasuk dari transaksi)
     */
    public function getDailyIncome($days = 7) {
        // Cek kolom transaksi
        $stmt_check = $this->conn->query("SHOW COLUMNS FROM transaksi");
        $columns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
        $hasStatusTransaksi = in_array('status_transaksi', $columns);
        $hasGrandTotal = in_array('grand_total', $columns);
        $hasTotalHarga = in_array('total_harga', $columns);
        $hasCreatedAt = in_array('created_at', $columns);
        $hasJamDibuat = in_array('jam_dibuat', $columns);
        $hasJamSelesai = in_array('jam_selesai', $columns);
        
        $statusCol = $hasStatusTransaksi ? 'status_transaksi' : 'status';
        $totalCol = $hasGrandTotal ? 'grand_total' : ($hasTotalHarga ? 'total_harga' : '0');
        // Gunakan jam_selesai jika ada, jika tidak gunakan created_at/jam_dibuat
        $dateCol = $hasJamSelesai ? 'jam_selesai' : ($hasCreatedAt ? 'created_at' : ($hasJamDibuat ? 'jam_dibuat' : 'created_at'));
        
        // Build status condition
        $statusCondition = $hasStatusTransaksi 
            ? "(t.{$statusCol} = 'done' OR t.status = 'selesai')"
            : "(t.status = 'selesai' OR t.status = 'done')";
        
        // Ambil pendapatan dari transaksi yang sudah selesai (sesuai total harga pesanan)
        $sql2 = "SELECT DATE(t.{$dateCol}) as date, COALESCE(SUM(";
        if ($hasGrandTotal) {
            $sql2 .= "t.grand_total";
        } elseif ($hasTotalHarga) {
            $sql2 .= "t.total_harga";
        } else {
            $sql2 .= "0";
        }
        $sql2 .= "), 0) as total 
                  FROM transaksi t 
                  WHERE {$statusCondition} 
                    AND t.{$dateCol} >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                  GROUP BY DATE(t.{$dateCol})";
        
        $stmt2 = $this->conn->prepare($sql2);
        $stmt2->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt2->execute();
        $transaksiData = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        
        // Ambil juga pendapatan manual dari finance (yang bukan dari transaksi)
        $stmt = $this->conn->prepare("
            SELECT 
                DATE(created_at) as date,
                SUM(amount) as total
            FROM finance
            WHERE type = 'income' 
              AND (reference_type != 'transaksi' OR reference_type IS NULL)
              AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
            GROUP BY DATE(created_at)
        ");
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        $financeData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Gabungkan data
        $combined = [];
        foreach ($financeData as $row) {
            $date = $row['date'];
            if (!isset($combined[$date])) {
                $combined[$date] = 0;
            }
            $combined[$date] += floatval($row['total']);
        }
        foreach ($transaksiData as $row) {
            $date = $row['date'];
            if (!isset($combined[$date])) {
                $combined[$date] = 0;
            }
            $combined[$date] += floatval($row['total']);
        }
        
        // Convert ke format yang diharapkan
        $result = [];
        foreach ($combined as $date => $total) {
            $result[] = [
                'date' => $date,
                'total' => $total
            ];
        }
        
        // Sort by date
        usort($result, function($a, $b) {
            return strcmp($a['date'], $b['date']);
        });
        
        return $result;
    }

    /**
     * Grafik pendapatan bulanan
     */
    public function getMonthlyIncome($months = 12) {
        $stmt = $this->conn->prepare("
            SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                SUM(amount) as total
            FROM finance
            WHERE type = 'income' 
              AND created_at >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month ASC
        ");
        $stmt->bindValue(':months', $months, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

