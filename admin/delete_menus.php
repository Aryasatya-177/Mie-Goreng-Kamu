<?php
/**
 * Script untuk menghapus menu yang masih muncul di user/kasir
 * Jalankan script ini sekali untuk menghapus menu yang sudah dihapus di admin
 */
require_once __DIR__ . '/../db.php';

session_start();

// Hanya admin yang bisa menjalankan script ini
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('Akses ditolak. Hanya admin yang bisa menjalankan script ini.');
}

$db = new Database();
$conn = $db->getConnection();

if (!$conn) {
    die('Koneksi database gagal');
}

// Nama menu yang akan dihapus (sesuai yang muncul di gambar)
$menuToDelete = [
    'Mie Ayam Spesial',
    'Pangsit Goreng', 
    'Mie Ayam Bakso'
];

echo "<h2>Menghapus Menu yang Masih Muncul</h2>";
echo "<pre>";

$deleted = [];
$notFound = [];

foreach ($menuToDelete as $menuName) {
    // Cari menu berdasarkan nama
    $stmt = $conn->prepare("SELECT id, nama_menu, status_menu, status FROM menu WHERE nama_menu = ?");
    $stmt->execute([$menuName]);
    $menu = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($menu) {
        $menuId = $menu['id'];
        
        // Cek apakah menu digunakan di transaksi
        $stmt_check = $conn->prepare("SELECT COUNT(*) as count FROM transaksi_items WHERE menu_id = ?");
        $stmt_check->execute([$menuId]);
        $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
        $isUsed = ($result && $result['count'] > 0);
        
        if ($isUsed) {
            // Jika digunakan, hapus dulu data di transaksi_items, lalu hapus menu
            try {
                // Hapus transaksi_items yang menggunakan menu ini
                $stmt_delete_items = $conn->prepare("DELETE ti FROM transaksi_items ti WHERE ti.menu_id = ?");
                $stmt_delete_items->execute([$menuId]);
                
                // Setelah itu hapus menu
                $stmt_delete = $conn->prepare("DELETE FROM menu WHERE id = ?");
                $stmt_delete->execute([$menuId]);
                
                // Verifikasi
                $stmt_verify = $conn->prepare("SELECT COUNT(*) as count FROM menu WHERE id = ?");
                $stmt_verify->execute([$menuId]);
                $verify = $stmt_verify->fetch(PDO::FETCH_ASSOC);
                
                if ($verify && $verify['count'] == 0) {
                    echo "✓ Menu '{$menuName}' berhasil dihapus permanen (termasuk data transaksi_items terkait)\n";
                    $deleted[] = $menuName;
                } else {
                    // Jika masih gagal, nonaktifkan saja
                    $stmt_update = $conn->prepare("UPDATE menu SET status_menu = 'habis' WHERE id = ?");
                    $stmt_update->execute([$menuId]);
                    echo "✓ Menu '{$menuName}' dinonaktifkan (status = 'habis') karena masih digunakan\n";
                }
            } catch (PDOException $e) {
                // Jika gagal, nonaktifkan saja
                $stmt_update = $conn->prepare("UPDATE menu SET status_menu = 'habis' WHERE id = ?");
                $stmt_update->execute([$menuId]);
                echo "✓ Menu '{$menuName}' dinonaktifkan (status = 'habis') karena error: " . $e->getMessage() . "\n";
            }
        } else {
            // Jika tidak digunakan, hapus permanen
            try {
                $stmt_delete = $conn->prepare("DELETE FROM menu WHERE id = ?");
                $stmt_delete->execute([$menuId]);
                
                // Verifikasi
                $stmt_verify = $conn->prepare("SELECT COUNT(*) as count FROM menu WHERE id = ?");
                $stmt_verify->execute([$menuId]);
                $verify = $stmt_verify->fetch(PDO::FETCH_ASSOC);
                
                if ($verify && $verify['count'] == 0) {
                    echo "✓ Menu '{$menuName}' berhasil dihapus permanen\n";
                    $deleted[] = $menuName;
                } else {
                    echo "✗ Menu '{$menuName}' gagal dihapus, mencoba nonaktifkan...\n";
                    $stmt_update = $conn->prepare("UPDATE menu SET status_menu = 'habis' WHERE id = ?");
                    $stmt_update->execute([$menuId]);
                    echo "✓ Menu '{$menuName}' dinonaktifkan (status = 'habis')\n";
                }
            } catch (PDOException $e) {
                // Jika ada foreign key constraint, nonaktifkan saja
                if (strpos($e->getMessage(), 'foreign key') !== false || 
                    strpos($e->getMessage(), '1451') !== false ||
                    $e->getCode() == '23000') {
                    $stmt_update = $conn->prepare("UPDATE menu SET status_menu = 'habis' WHERE id = ?");
                    $stmt_update->execute([$menuId]);
                    echo "✓ Menu '{$menuName}' dinonaktifkan (status = 'habis') karena ada foreign key constraint\n";
                } else {
                    echo "✗ Error menghapus menu '{$menuName}': " . $e->getMessage() . "\n";
                }
            }
        }
    } else {
        echo "✗ Menu '{$menuName}' tidak ditemukan di database\n";
        $notFound[] = $menuName;
    }
}

echo "\n=== RINGKASAN ===\n";
echo "Menu yang berhasil dihapus/dinonaktifkan: " . count($deleted) . "\n";
echo "Menu yang tidak ditemukan: " . count($notFound) . "\n";

// Tampilkan menu yang masih ada dengan status tersedia
echo "\n=== Menu yang Masih Aktif ===\n";
$stmt = $conn->query("SELECT id, nama_menu, status_menu, status FROM menu WHERE status_menu = 'tersedia' OR status = 'active' OR status = 'aktif' ORDER BY id");
$activeMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($activeMenus as $menu) {
    echo "- ID: {$menu['id']}, Nama: {$menu['nama_menu']}, Status: " . ($menu['status_menu'] ?? $menu['status'] ?? 'N/A') . "\n";
}

echo "</pre>";
echo "<br><a href='menu/index.php'>Kembali ke Daftar Menu</a>";
?>

