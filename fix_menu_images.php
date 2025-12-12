<?php
/**
 * Script untuk memperbaiki path gambar menu di database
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

echo "<h2>Memperbaiki Path Gambar Menu</h2>";
echo "<pre>";

// Cek kolom foto/gambar
$stmt = $conn->query("SHOW COLUMNS FROM menu");
$columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
$hasFoto = in_array('foto', $columns);
$hasGambar = in_array('gambar', $columns);

$imageCol = $hasFoto ? 'foto' : ($hasGambar ? 'gambar' : null);

if (!$imageCol) {
    echo "✗ Tidak ada kolom foto/gambar ditemukan\n";
    echo "</pre>";
    exit;
}

echo "Menggunakan kolom: {$imageCol}\n\n";

// Ambil semua menu
$stmt = $conn->query("SELECT id, nama_menu, {$imageCol} FROM menu");
$menus = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "=== Menu di Database ===\n";
$fixed = 0;
$notFound = [];

foreach ($menus as $menu) {
    $currentPath = $menu[$imageCol] ?? '';
    $id = $menu['id'];
    $nama = $menu['nama_menu'];
    
    echo "ID: {$id}, Nama: {$nama}\n";
    echo "Path saat ini: " . ($currentPath ?: 'NULL') . "\n";
    
    if (empty($currentPath)) {
        echo "  → Tidak ada path, skip\n\n";
        continue;
    }
    
    // Cek file di berbagai lokasi
    $possiblePaths = [
        'admin/uploads/menu_images/' . basename($currentPath),
        'image/' . basename($currentPath),
        $currentPath
    ];
    
    $found = false;
    $correctPath = '';
    
    foreach ($possiblePaths as $testPath) {
        $absolutePath = __DIR__ . '/' . $testPath;
        if (file_exists($absolutePath)) {
            $found = true;
            $correctPath = $testPath;
            echo "  ✓ File ditemukan di: {$testPath}\n";
            break;
        }
    }
    
    if (!$found) {
        echo "  ✗ File tidak ditemukan di semua lokasi\n";
        $notFound[] = ['id' => $id, 'nama' => $nama, 'path' => $currentPath];
    } else {
        // Update path jika berbeda
        if ($correctPath !== $currentPath) {
            $stmt_update = $conn->prepare("UPDATE menu SET {$imageCol} = ? WHERE id = ?");
            $stmt_update->execute([$correctPath, $id]);
            echo "  → Path diperbaiki: {$currentPath} → {$correctPath}\n";
            $fixed++;
        } else {
            echo "  → Path sudah benar\n";
        }
    }
    echo "\n";
}

echo "\n=== RINGKASAN ===\n";
echo "Path yang diperbaiki: {$fixed}\n";
echo "File tidak ditemukan: " . count($notFound) . "\n";

if (!empty($notFound)) {
    echo "\n=== Menu dengan File Tidak Ditemukan ===\n";
    foreach ($notFound as $item) {
        echo "ID: {$item['id']}, Nama: {$item['nama']}, Path: {$item['path']}\n";
    }
}

echo "</pre>";
echo "<br><a href='kasir/order_baru.php'>Kembali ke Kasir</a>";
?>

