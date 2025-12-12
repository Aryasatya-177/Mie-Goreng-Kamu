<?php
/**
 * Controller untuk Laporan Pesanan
 */
require_once __DIR__ . '/../../models/Transaksi.php';
require_once __DIR__ . '/../../models/TransaksiItem.php';

class ReportController {
    private $transaksi;
    private $transaksiItem;

    public function __construct() {
        $this->transaksi = new Transaksi();
        $this->transaksiItem = new TransaksiItem();
    }

    /**
     * List pesanan selesai
     */
    public function getCompletedOrders($filters = []) {
        // Build filters
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $kasirId = $filters['kasir_id'] ?? null;
        $jenisTransaksi = $filters['jenis_transaksi'] ?? null;

        $db = new Database();
        $conn = $db->getConnection();

        // Cek kolom
        $stmt = $conn->query("SHOW COLUMNS FROM transaksi");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $hasStatusTransaksi = in_array('status_transaksi', $columns);
        $hasCreatedAt = in_array('created_at', $columns);
        $hasJamDibuat = in_array('jam_dibuat', $columns);
        $hasKodeTransaksi = in_array('kode_transaksi', $columns);
        $hasMejaId = in_array('meja_id', $columns);
        $hasUserKasir = in_array('user_kasir', $columns);
        $hasUserId = in_array('user_id', $columns);

        $statusCol = $hasStatusTransaksi ? 'status_transaksi' : 'status';
        $dateCol = $hasCreatedAt ? 'created_at' : ($hasJamDibuat ? 'jam_dibuat' : 'created_at');

        $sql = "
            SELECT 
                t.id,
                COALESCE(t.kode_transaksi, CONCAT('ORD-', t.id)) as invoice_no,
                COALESCE(t.grand_total, t.total_harga, 0) as grand_total,
                COALESCE(t.{$statusCol}, t.status) as status,
                t.{$dateCol} as created_at,
                COALESCE(t.jenis_transaksi, 'Dine In') as jenis_transaksi,
                COALESCE(m.nomor_meja, t.nomor_meja, '-') as nomor_meja,
                COALESCE(u.nama, 'Guest') as kasir_nama
            FROM transaksi t
            LEFT JOIN meja m ON (t.meja_id = m.id OR t.nomor_meja = m.nomor_meja)
            LEFT JOIN users u ON (t.user_kasir = u.id OR t.user_id = u.id)
            WHERE (t.{$statusCol} = 'done' OR t.status = 'selesai')
        ";

        $params = [];

        if ($dateFrom) {
            $sql .= " AND DATE(t.{$dateCol}) >= :date_from";
            $params[':date_from'] = $dateFrom;
        }
        if ($dateTo) {
            $sql .= " AND DATE(t.{$dateCol}) <= :date_to";
            $params[':date_to'] = $dateTo;
        }
        if ($kasirId) {
            if ($hasUserKasir) {
                $sql .= " AND t.user_kasir = :kasir_id";
            } else {
                $sql .= " AND t.user_id = :kasir_id";
            }
            $params[':kasir_id'] = $kasirId;
        }
        if ($jenisTransaksi) {
            $sql .= " AND t.jenis_transaksi = :jenis_transaksi";
            $params[':jenis_transaksi'] = $jenisTransaksi;
        }

        $sql .= " ORDER BY t.{$dateCol} DESC LIMIT 100";

        $stmt = $conn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Detail pesanan
     */
    public function getOrderDetail($order_id) {
        $order = $this->transaksi->getById($order_id);
        if (!$order) {
            return null;
        }

        $items = $this->transaksiItem->getByTransaksiId($order_id);

        return [
            'order' => $order,
            'items' => $items
        ];
    }

    /**
     * Grafik transaksi
     */
    public function getTransactionChart($period = 'month', $months = 12) {
        $db = new Database();
        $conn = $db->getConnection();

        $stmt = $conn->query("SHOW COLUMNS FROM transaksi");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $hasStatusTransaksi = in_array('status_transaksi', $columns);
        $hasCreatedAt = in_array('created_at', $columns);
        $hasJamDibuat = in_array('jam_dibuat', $columns);
        $hasGrandTotal = in_array('grand_total', $columns);

        $statusCol = $hasStatusTransaksi ? 'status_transaksi' : 'status';
        $dateCol = $hasCreatedAt ? 'created_at' : ($hasJamDibuat ? 'jam_dibuat' : 'created_at');
        $totalCol = $hasGrandTotal ? 'grand_total' : 'total_harga';

        if ($period === 'month') {
            $sql = "
                SELECT 
                    DATE_FORMAT(t.{$dateCol}, '%Y-%m') as period,
                    COUNT(*) as jumlah_transaksi,
                    SUM(COALESCE(t.{$totalCol}, t.total_harga, 0)) as total_pendapatan
                FROM transaksi t
                WHERE (t.{$statusCol} = 'done' OR t.status = 'selesai')
                  AND t.{$dateCol} >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
                GROUP BY DATE_FORMAT(t.{$dateCol}, '%Y-%m')
                ORDER BY period ASC
            ";
        } else {
            $sql = "
                SELECT 
                    DATE(t.{$dateCol}) as period,
                    COUNT(*) as jumlah_transaksi,
                    SUM(COALESCE(t.{$totalCol}, t.total_harga, 0)) as total_pendapatan
                FROM transaksi t
                WHERE (t.{$statusCol} = 'done' OR t.status = 'selesai')
                  AND t.{$dateCol} >= DATE_SUB(CURDATE(), INTERVAL :months DAY)
                GROUP BY DATE(t.{$dateCol})
                ORDER BY period ASC
            ";
        }

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':months', $months, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

