<?php
/**
 * Script untuk debug gambar menu di kasir
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/MenuController.php';

AuthConfig::checkRole(['admin', 'kasir']);

$menuController = new MenuController();
$menuList = $menuController->getAll();

echo "<h2>Debug Gambar Menu di Kasir</h2>";
echo "<pre>";
echo "=== Informasi Path ===\n";
echo "Current Directory: " . __DIR__ . "\n";
echo "Root Directory: " . dirname(__DIR__) . "\n";
echo "Image Directory: " . dirname(__DIR__) . "/image/\n";
echo "Admin Upload Directory: " . dirname(__DIR__) . "/admin/uploads/menu_images/\n\n";

echo "=== Menu di Database ===\n";
foreach ($menuList as $menu) {
    echo "ID: {$menu['id']}\n";
    echo "Nama: {$menu['nama_menu']}\n";
    echo "Foto (raw): " . ($menu['foto'] ?? 'NULL') . "\n";
    echo "Gambar (raw): " . ($menu['gambar'] ?? 'NULL') . "\n";
    
    $foto = $menu['foto'] ?? $menu['gambar'] ?? '';
    
    if (!empty($foto)) {
        // Cek berbagai path
        $paths = [
            'Path di DB' => $foto,
            'Path 1 (admin/uploads/menu_images/)' => dirname(__DIR__) . '/' . $foto,
            'Path 2 (../admin/uploads/menu_images/)' => dirname(__DIR__) . '/admin/uploads/menu_images/' . basename($foto),
            'Path 3 (image/)' => dirname(__DIR__) . '/image/' . $foto,
            'Path 4 (../image/)' => dirname(__DIR__) . '/image/' . basename($foto),
        ];
        
        echo "Cek Path:\n";
        foreach ($paths as $label => $path) {
            $exists = file_exists($path);
            $status = $exists ? "✓ ADA" : "✗ TIDAK ADA";
            echo "  {$label}: {$status}\n";
            if ($exists) {
                echo "    Full Path: {$path}\n";
                echo "    Size: " . filesize($path) . " bytes\n";
            }
        }
        
        // Tentukan path yang benar untuk kasir
        if (strpos($foto, 'admin/uploads/menu_images/') === 0) {
            $correctPath = '../' . $foto;
            $absolutePath = dirname(__DIR__) . '/' . $foto;
        } else {
            $correctPath = '../admin/uploads/menu_images/' . basename($foto);
            $absolutePath = dirname(__DIR__) . '/admin/uploads/menu_images/' . basename($foto);
        }
        
        echo "\nPath yang digunakan di kasir: {$correctPath}\n";
        echo "File exists: " . (file_exists($absolutePath) ? "YA" : "TIDAK") . "\n";
    } else {
        echo "TIDAK ADA FOTO/GAMBAR\n";
    }
    echo "\n" . str_repeat("-", 60) . "\n\n";
}

echo "</pre>";
echo "<br><a href='order_baru.php'>Kembali ke Order Baru</a>";
?>

