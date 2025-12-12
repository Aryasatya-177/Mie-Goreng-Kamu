<?php
/**
 * Script debug untuk cek path gambar menu di kasir
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/MenuController.php';

AuthConfig::checkRole(['admin', 'kasir']);

$menuController = new MenuController();
$menuList = $menuController->getAll();

echo "<h2>Debug Path Gambar Menu di Kasir</h2>";
echo "<style>
    body { background: #1a1a1a; color: #fff; padding: 20px; font-family: monospace; }
    .menu-item { background: #252525; padding: 15px; margin: 10px 0; border-radius: 8px; border: 1px solid #d4af37; }
    .success { color: #28a745; }
    .error { color: #dc3545; }
    .info { color: #17a2b8; }
    pre { background: #0f0f0f; padding: 10px; border-radius: 5px; }
</style>";

echo "<pre>";
echo "=== Informasi Path ===\n";
echo "Current Directory: " . __DIR__ . "\n";
echo "Root Directory: " . dirname(__DIR__) . "\n";
echo "Image Directory: " . dirname(__DIR__) . "/admin/uploads/menu_images/\n\n";

echo "=== Menu di Database ===\n";
foreach ($menuList as $menu) {
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "ID: {$menu['id']}\n";
    echo "Nama: {$menu['nama_menu']}\n";
    echo "Foto (raw): " . ($menu['foto'] ?? 'NULL') . "\n";
    echo "Gambar (raw): " . ($menu['gambar'] ?? 'NULL') . "\n";
    
    $foto = $menu['foto'] ?? $menu['gambar'] ?? '';
    
    if (!empty($foto)) {
        // Simulasi logika path di kasir/order_baru.php
        $foto_clean = str_replace('\\', '/', $foto);
        $foto_clean = trim($foto_clean);
        $foto_clean = str_replace(' ', '_', $foto_clean);
        
        $paths = [];
        
        if (strpos($foto_clean, 'admin/uploads/menu_images/') === 0) {
            $paths[] = '../' . $foto_clean;
        } elseif (strpos($foto_clean, 'image/') === 0) {
            $paths[] = '../' . $foto_clean;
        } elseif (strpos($foto_clean, '/') === false && strpos($foto_clean, '\\') === false) {
            $paths[] = '../admin/uploads/menu_images/' . $foto_clean;
        } else {
            $filename = basename($foto_clean);
            $filename = str_replace(' ', '_', $filename);
            $paths[] = '../admin/uploads/menu_images/' . $filename;
        }
        
        echo "\nPath yang akan digunakan:\n";
        foreach ($paths as $path) {
            $absolutePath = __DIR__ . '/../' . ltrim($path, './');
            $exists = file_exists($absolutePath);
            $status = $exists ? "✓ ADA" : "✗ TIDAK ADA";
            $color = $exists ? "success" : "error";
            echo "  <span class='{$color}'>{$status}</span> Path: {$path}\n";
            echo "    Absolute: {$absolutePath}\n";
            
            if ($exists) {
                echo "    Size: " . filesize($absolutePath) . " bytes\n";
            }
        }
        
        // Cek juga file asli di folder
        $filename_only = basename($foto_clean);
        $filename_only = str_replace(' ', '_', $filename_only);
        $checkPath = dirname(__DIR__) . '/admin/uploads/menu_images/' . $filename_only;
        if (file_exists($checkPath)) {
            echo "  <span class='success'>✓ File ditemukan dengan nama: {$filename_only}</span>\n";
        } else {
            echo "  <span class='error'>✗ File tidak ditemukan dengan nama: {$filename_only}</span>\n";
        }
    } else {
        echo "  <span class='error'>TIDAK ADA FOTO/GAMBAR</span>\n";
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "</pre>";
echo "<br><a href='order_baru.php' style='color: #d4af37;'>Kembali ke Order Baru</a>";
?>


