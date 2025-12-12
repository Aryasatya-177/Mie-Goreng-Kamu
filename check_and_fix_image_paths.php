<?php
/**
 * Script untuk cek dan perbaiki path gambar menu di database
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

echo "<h2>Cek dan Perbaiki Path Gambar Menu</h2>";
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
$stmt = $conn->query("SELECT id, nama_menu, {$imageCol} FROM menu WHERE {$imageCol} IS NOT NULL AND {$imageCol} != ''");
$menus = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "=== Menu dengan Gambar ===\n";
$fixed = 0;
$notFound = [];

// Ambil semua file yang ada di folder
$imageDir = __DIR__ . '/admin/uploads/menu_images/';
$existingFiles = [];
if (is_dir($imageDir)) {
    $files = scandir($imageDir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && (strpos($file, '.jpg') !== false || strpos($file, '.jpeg') !== false || strpos($file, '.png') !== false)) {
            $existingFiles[] = $file;
        }
    }
}

echo "File yang ada di folder: " . count($existingFiles) . "\n\n";

foreach ($menus as $menu) {
    $currentPath = $menu[$imageCol] ?? '';
    $id = $menu['id'];
    $nama = $menu['nama_menu'];
    
    echo "ID: {$id}, Nama: {$nama}\n";
    echo "Path di DB: '{$currentPath}'\n";
    
    // Normalisasi path - ganti spasi dengan underscore jika perlu
    $normalizedPath = str_replace(' ', '_', $currentPath);
    $filename = basename($normalizedPath);
    
    // Cek apakah file ada dengan nama yang sama (dengan atau tanpa path)
    $found = false;
    $correctPath = '';
    
    // Cek 1: Path lengkap dengan admin/uploads/menu_images/
    if (strpos($currentPath, 'admin/uploads/menu_images/') === 0) {
        $testFile = str_replace('admin/uploads/menu_images/', '', $currentPath);
        $testFile = str_replace(' ', '_', $testFile);
        if (in_array($testFile, $existingFiles)) {
            $found = true;
            $correctPath = 'admin/uploads/menu_images/' . $testFile;
        }
    }
    
    // Cek 2: Hanya filename
    if (!$found) {
        $testFile = basename($currentPath);
        $testFile = str_replace(' ', '_', $testFile);
        if (in_array($testFile, $existingFiles)) {
            $found = true;
            $correctPath = 'admin/uploads/menu_images/' . $testFile;
        }
    }
    
    // Cek 3: Cari file yang mirip (tanpa spasi)
    if (!$found) {
        foreach ($existingFiles as $file) {
            // Bandingkan tanpa spasi/underscore
            $dbFileClean = preg_replace('/[_\s]/', '', basename($currentPath));
            $existingFileClean = preg_replace('/[_\s]/', '', $file);
            if (strtolower($dbFileClean) === strtolower($existingFileClean)) {
                $found = true;
                $correctPath = 'admin/uploads/menu_images/' . $file;
                break;
            }
        }
    }
    
    if ($found) {
        if ($correctPath !== $currentPath) {
            // Update path di database
            $stmt_update = $conn->prepare("UPDATE menu SET {$imageCol} = ? WHERE id = ?");
            $stmt_update->execute([$correctPath, $id]);
            echo "  ✓ Path diperbaiki: '{$currentPath}' → '{$correctPath}'\n";
            $fixed++;
        } else {
            echo "  → Path sudah benar\n";
        }
    } else {
        echo "  ✗ File tidak ditemukan\n";
        echo "    Mencari: " . basename($currentPath) . "\n";
        $notFound[] = ['id' => $id, 'nama' => $nama, 'path' => $currentPath];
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

