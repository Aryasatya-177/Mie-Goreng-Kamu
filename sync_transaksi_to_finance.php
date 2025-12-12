<?php
/**
 * Script untuk sync transaksi yang sudah selesai ke tabel finance
 * Jalankan script ini sekali untuk sync data transaksi yang sudah ada
 */
require_once __DIR__ . '/db.php';

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('Akses ditolak. Hanya admin yang bisa menjalankan script ini.');
}

$db = new Database();
$conn = $db->getConnection();

if (!$conn) {
    die('Koneksi database gagal');
}

echo "<h2>Sync Transaksi ke Finance</h2>";
echo "<pre>";

// Cek kolom transaksi
$stmt_check = $conn->query("SHOW COLUMNS FROM transaksi");
$columns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
$hasStatusTransaksi = in_array('status_transaksi', $columns);
$hasGrandTotal = in_array('grand_total', $columns);
$hasTotalHarga = in_array('total_harga', $columns);
$hasKodeTransaksi = in_array('kode_transaksi', $columns);
$hasUserKasir = in_array('user_kasir', $columns);
$hasUserId = in_array('user_id', $columns);

$statusCol = $hasStatusTransaksi ? 'status_transaksi' : 'status';
$totalCol = $hasGrandTotal ? 'grand_total' : ($hasTotalHarga ? 'total_harga' : '0');

// Build status condition
$statusCondition = $hasStatusTransaksi 
    ? "(t.{$statusCol} = 'done' OR t.status = 'selesai')"
    : "(t.status = 'selesai' OR t.status = 'done')";

// Ambil semua transaksi yang sudah selesai
$selectFields = "t.id";
if ($hasGrandTotal) {
    $selectFields .= ", t.grand_total";
}
if ($hasTotalHarga) {
    $selectFields .= ", t.total_harga";
}
$selectFields .= ", " . ($hasKodeTransaksi ? "t.kode_transaksi" : "CONCAT('TRX-', t.id)") . " as kode_transaksi";
if ($hasUserKasir) {
    $selectFields .= ", t.user_kasir";
} elseif ($hasUserId) {
    $selectFields .= ", t.user_id as user_kasir";
} else {
    $selectFields .= ", NULL as user_kasir";
}

$stmt = $conn->prepare("
    SELECT {$selectFields}
    FROM transaksi t
    WHERE {$statusCondition}
    ORDER BY t.id DESC
");
$stmt->execute();
$transaksis = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Total transaksi selesai: " . count($transaksis) . "\n\n";

$synced = 0;
$skipped = 0;
$errors = 0;

foreach ($transaksis as $transaksi) {
    $transaksi_id = $transaksi['id'];
    $grand_total = $transaksi['grand_total'] ?? $transaksi['total_harga'] ?? 0;
    $kode = $transaksi['kode_transaksi'] ?? 'TRX-' . $transaksi_id;
    $user_kasir = $transaksi['user_kasir'] ?? null;
    
    // Pastikan grand_total valid
    if (empty($grand_total) || $grand_total <= 0) {
        $grand_total = 0;
    }
    
    if ($grand_total <= 0) {
        echo "ID {$transaksi_id}: Skip (grand_total = 0)\n";
        $skipped++;
        continue;
    }
    
    // Cek apakah sudah ada record finance
    $stmt_check = $conn->prepare("
        SELECT COUNT(*) FROM finance 
        WHERE reference_type = 'transaksi' AND reference_id = ?
    ");
    $stmt_check->execute([$transaksi_id]);
    $exists = $stmt_check->fetchColumn() > 0;
    
    if ($exists) {
        echo "ID {$transaksi_id}: Skip (sudah ada di finance)\n";
        $skipped++;
        continue;
    }
    
    // Buat record finance
    try {
        $stmt_insert = $conn->prepare("
            INSERT INTO finance (type, description, amount, category, reference_id, reference_type, created_by, created_at)
            VALUES ('income', ?, ?, 'penjualan', ?, 'transaksi', ?, NOW())
        ");
        $description = "Pendapatan dari transaksi {$kode}";
        $stmt_insert->execute([
            $description,
            $grand_total,
            $transaksi_id,
            $user_kasir
        ]);
        
        echo "ID {$transaksi_id}: ✓ Synced (Rp " . number_format($grand_total, 0, ',', '.') . ")\n";
        $synced++;
    } catch (Exception $e) {
        echo "ID {$transaksi_id}: ✗ Error - " . $e->getMessage() . "\n";
        $errors++;
    }
}

echo "\n=== RINGKASAN ===\n";
echo "Berhasil di-sync: {$synced}\n";
echo "Dilewati: {$skipped}\n";
echo "Error: {$errors}\n";

echo "</pre>";
echo "<br><a href='admin/index.php'>Kembali ke Dashboard Admin</a>";
?>


