<?php
/**
 * Script cepat untuk perbaiki path gambar - ganti spasi dengan underscore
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

echo "<h2>Memperbaiki Path Gambar (Spasi → Underscore)</h2>";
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

// Ambil semua menu dengan path yang mengandung spasi
$stmt = $conn->query("SELECT id, nama_menu, {$imageCol} FROM menu WHERE {$imageCol} IS NOT NULL AND {$imageCol} != '' AND {$imageCol} LIKE '% %'");
$menus = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Menu dengan path mengandung spasi: " . count($menus) . "\n\n";

$fixed = 0;

foreach ($menus as $menu) {
    $currentPath = $menu[$imageCol];
    $id = $menu['id'];
    $nama = $menu['nama_menu'];
    
    // Ganti spasi dengan underscore
    $newPath = str_replace(' ', '_', $currentPath);
    
    // Jika path berubah, update database
    if ($newPath !== $currentPath) {
        $stmt_update = $conn->prepare("UPDATE menu SET {$imageCol} = ? WHERE id = ?");
        $stmt_update->execute([$newPath, $id]);
        echo "ID: {$id}, Nama: {$nama}\n";
        echo "  Path lama: '{$currentPath}'\n";
        echo "  Path baru: '{$newPath}'\n";
        echo "  ✓ Diperbaiki\n\n";
        $fixed++;
    }
}

echo "\n=== RINGKASAN ===\n";
echo "Path yang diperbaiki: {$fixed}\n";

// Cek juga path yang tidak lengkap (hanya filename)
$stmt2 = $conn->query("SELECT id, nama_menu, {$imageCol} FROM menu WHERE {$imageCol} IS NOT NULL AND {$imageCol} != '' AND {$imageCol} NOT LIKE 'admin/%' AND {$imageCol} NOT LIKE 'image/%'");
$menus2 = $stmt2->fetchAll(PDO::FETCH_ASSOC);

if (count($menus2) > 0) {
    echo "\nMenu dengan path tidak lengkap (hanya filename): " . count($menus2) . "\n";
    $fixed2 = 0;
    foreach ($menus2 as $menu) {
        $currentPath = $menu[$imageCol];
        $id = $menu['id'];
        $nama = $menu['nama_menu'];
        
        // Normalisasi filename
        $filename = basename($currentPath);
        $filename = str_replace(' ', '_', $filename);
        $newPath = 'admin/uploads/menu_images/' . $filename;
        
        $stmt_update = $conn->prepare("UPDATE menu SET {$imageCol} = ? WHERE id = ?");
        $stmt_update->execute([$newPath, $id]);
        echo "ID: {$id}, Nama: {$nama}\n";
        echo "  Path lama: '{$currentPath}'\n";
        echo "  Path baru: '{$newPath}'\n";
        echo "  ✓ Diperbaiki\n\n";
        $fixed2++;
    }
    echo "Path yang diperbaiki (tidak lengkap): {$fixed2}\n";
}

echo "</pre>";
echo "<br><a href='kasir/order_baru.php'>Kembali ke Kasir</a>";
?>

