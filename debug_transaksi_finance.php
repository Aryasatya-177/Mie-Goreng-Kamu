<?php
/**
 * Script debug untuk cek data transaksi dan finance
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

echo "<h2>Debug Transaksi dan Finance</h2>";
echo "<style>
    body { background: #1a1a1a; color: #fff; padding: 20px; font-family: monospace; }
    .section { background: #252525; padding: 15px; margin: 10px 0; border-radius: 8px; border: 1px solid #d4af37; }
    .success { color: #28a745; }
    .error { color: #dc3545; }
    .info { color: #17a2b8; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { padding: 8px; text-align: left; border: 1px solid #444; }
    th { background: #333; }
</style>";

echo "<div class='section'>";
echo "<h3>1. Cek Kolom Transaksi</h3>";
$stmt = $conn->query("SHOW COLUMNS FROM transaksi");
$columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
$hasStatusTransaksi = in_array('status_transaksi', $columns);
$hasGrandTotal = in_array('grand_total', $columns);
$hasCreatedAt = in_array('created_at', $columns);
$hasJamDibuat = in_array('jam_dibuat', $columns);
$hasTotalHarga = in_array('total_harga', $columns);

echo "status_transaksi: " . ($hasStatusTransaksi ? "✓" : "✗") . "<br>";
echo "grand_total: " . ($hasGrandTotal ? "✓" : "✗") . "<br>";
echo "total_harga: " . ($hasTotalHarga ? "✓" : "✗") . "<br>";
echo "created_at: " . ($hasCreatedAt ? "✓" : "✗") . "<br>";
echo "jam_dibuat: " . ($hasJamDibuat ? "✓" : "✗") . "<br>";

$statusCol = $hasStatusTransaksi ? 'status_transaksi' : 'status';
$totalCol = $hasGrandTotal ? 'grand_total' : 'total_harga';
$dateCol = $hasCreatedAt ? 'created_at' : ($hasJamDibuat ? 'jam_dibuat' : 'created_at');

echo "<br>Status Column: <strong>{$statusCol}</strong><br>";
echo "Total Column: <strong>{$totalCol}</strong><br>";
echo "Date Column: <strong>{$dateCol}</strong><br>";
echo "</div>";

echo "<div class='section'>";
echo "<h3>2. Semua Transaksi (Status)</h3>";
$stmt = $conn->query("SELECT id, kode_transaksi, {$statusCol} as status, {$totalCol} as total, {$dateCol} as tanggal FROM transaksi ORDER BY id DESC LIMIT 10");
$transaksis = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<table>";
echo "<tr><th>ID</th><th>Kode</th><th>Status</th><th>Total</th><th>Tanggal</th></tr>";
foreach ($transaksis as $t) {
    $statusColor = (in_array($t['status'], ['done', 'selesai'])) ? 'success' : 'error';
    echo "<tr>";
    echo "<td>{$t['id']}</td>";
    echo "<td>{$t['kode_transaksi']}</td>";
    echo "<td class='{$statusColor}'>{$t['status']}</td>";
    echo "<td>Rp " . number_format($t['total'], 0, ',', '.') . "</td>";
    echo "<td>{$t['tanggal']}</td>";
    echo "</tr>";
}
echo "</table>";
echo "</div>";

echo "<div class='section'>";
echo "<h3>3. Transaksi Selesai (done/selesai) Hari Ini</h3>";
$statusCondition = $hasStatusTransaksi 
    ? "(t.{$statusCol} = 'done' OR t.status = 'selesai')"
    : "(t.status = 'selesai' OR t.status = 'done')";
$dateCondition = "DATE(t.{$dateCol}) = CURDATE()";

$stmt = $conn->prepare("
    SELECT 
        t.id,
        t.kode_transaksi,
        t.{$statusCol} as status,
        t.{$totalCol} as total,
        t.{$dateCol} as tanggal
    FROM transaksi t
    WHERE {$statusCondition} AND {$dateCondition}
    ORDER BY t.id DESC
");
$stmt->execute();
$doneToday = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Total: " . count($doneToday) . " transaksi<br>";
$totalToday = 0;
echo "<table>";
echo "<tr><th>ID</th><th>Kode</th><th>Status</th><th>Total</th><th>Tanggal</th></tr>";
foreach ($doneToday as $t) {
    $totalToday += floatval($t['total']);
    echo "<tr>";
    echo "<td>{$t['id']}</td>";
    echo "<td>{$t['kode_transaksi']}</td>";
    echo "<td class='success'>{$t['status']}</td>";
    echo "<td>Rp " . number_format($t['total'], 0, ',', '.') . "</td>";
    echo "<td>{$t['tanggal']}</td>";
    echo "</tr>";
}
echo "</table>";
echo "<br><strong>Total Pendapatan Hari Ini: Rp " . number_format($totalToday, 0, ',', '.') . "</strong>";
echo "</div>";

echo "<div class='section'>";
echo "<h3>4. Data di Tabel Finance</h3>";
$stmt = $conn->query("SELECT * FROM finance WHERE DATE(created_at) = CURDATE() ORDER BY id DESC LIMIT 10");
$finances = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Total: " . count($finances) . " record<br>";
$totalFinance = 0;
echo "<table>";
echo "<tr><th>ID</th><th>Type</th><th>Description</th><th>Amount</th><th>Reference</th></tr>";
foreach ($finances as $f) {
    if ($f['type'] === 'income') {
        $totalFinance += floatval($f['amount']);
    }
    echo "<tr>";
    echo "<td>{$f['id']}</td>";
    echo "<td>{$f['type']}</td>";
    echo "<td>{$f['description']}</td>";
    echo "<td>Rp " . number_format($f['amount'], 0, ',', '.') . "</td>";
    echo "<td>{$f['reference_type']} #{$f['reference_id']}</td>";
    echo "</tr>";
}
echo "</table>";
echo "<br><strong>Total Income di Finance Hari Ini: Rp " . number_format($totalFinance, 0, ',', '.') . "</strong>";
echo "</div>";

echo "<div class='section'>";
echo "<h3>5. Test Query Finance Model (getStats)</h3>";
require_once __DIR__ . '/admin/models/Finance.php';
$financeModel = new Finance();
$statsToday = $financeModel->getStats('today');
echo "Total Income: Rp " . number_format($statsToday['total_income'], 0, ',', '.') . "<br>";
echo "Total Expense: Rp " . number_format($statsToday['total_expense'], 0, ',', '.') . "<br>";
echo "Profit: Rp " . number_format($statsToday['profit'], 0, ',', '.') . "<br>";
echo "</div>";

echo "<div class='section'>";
echo "<h3>6. Rekomendasi</h3>";
if (count($doneToday) > 0 && $totalToday > 0) {
    echo "<p class='info'>✓ Ada transaksi selesai hari ini dengan total Rp " . number_format($totalToday, 0, ',', '.') . "</p>";
    if ($statsToday['total_income'] == 0) {
        echo "<p class='error'>✗ Tapi total income di dashboard masih 0. Kemungkinan masalah di query.</p>";
        echo "<p>Solusi: Jalankan <a href='sync_transaksi_to_finance.php' style='color: #d4af37;'>sync_transaksi_to_finance.php</a> untuk sync data yang sudah ada.</p>";
    } else {
        echo "<p class='success'>✓ Data sudah muncul di dashboard!</p>";
    }
} else {
    echo "<p class='error'>✗ Tidak ada transaksi selesai hari ini.</p>";
    echo "<p>Pastikan transaksi sudah di-billing dan status menjadi 'done' atau 'selesai'.</p>";
}
echo "</div>";

echo "<br><a href='admin/index.php' style='color: #d4af37;'>Kembali ke Dashboard Admin</a>";
?>


