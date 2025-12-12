<?php
/**
 * Script untuk test query menu - debug
 */
require_once __DIR__ . '/../db.php';

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('Akses ditolak');
}

$db = new Database();
$conn = $db->getConnection();

echo "<h2>Test Query Menu</h2>";
echo "<pre>";

// Cek kolom yang ada
$stmt = $conn->query("SHOW COLUMNS FROM menu");
$columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "=== Kolom di tabel menu ===\n";
print_r($columns);

// Cek status column
$hasStatusMenu = in_array('status_menu', $columns);
$hasStatus = in_array('status', $columns);
$statusCol = $hasStatusMenu ? 'status_menu' : ($hasStatus ? 'status' : null);

echo "\n=== Status Column ===\n";
echo "status_menu: " . ($hasStatusMenu ? 'ADA' : 'TIDAK ADA') . "\n";
echo "status: " . ($hasStatus ? 'ADA' : 'TIDAK ADA') . "\n";
echo "Menggunakan: " . ($statusCol ?? 'TIDAK ADA') . "\n";

// Lihat semua menu di database
echo "\n=== SEMUA Menu di Database ===\n";
$stmt = $conn->query("SELECT id, nama_menu, " . ($statusCol ? $statusCol : "'N/A' as status") . " FROM menu ORDER BY id DESC");
$allMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($allMenus as $menu) {
    echo "ID: {$menu['id']}, Nama: {$menu['nama_menu']}, Status: " . ($menu[$statusCol] ?? 'NULL') . "\n";
}

// Test query seperti di getAll()
echo "\n=== Query seperti getAll() (tanpa filter) ===\n";
if ($statusCol) {
    if ($statusCol === 'status_menu') {
        $sql = "SELECT * FROM menu WHERE (status_menu = 'tersedia' OR status_menu IS NULL OR status_menu = '') ORDER BY id DESC, nama_menu ASC";
    } else {
        $sql = "SELECT * FROM menu WHERE (status = 'active' OR status = 'aktif' OR status IS NULL OR status = '') ORDER BY id DESC, nama_menu ASC";
    }
} else {
    $sql = "SELECT * FROM menu ORDER BY id DESC, nama_menu ASC";
}

$stmt = $conn->prepare($sql);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Jumlah menu yang ditemukan: " . count($results) . "\n";
foreach ($results as $menu) {
    $status = $menu[$statusCol] ?? 'NULL';
    echo "ID: {$menu['id']}, Nama: {$menu['nama_menu']}, Status: {$status}\n";
}

echo "</pre>";
echo "<br><a href='menu/index.php'>Kembali ke Daftar Menu</a>";
?>

