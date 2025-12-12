<?php
/**
 * Script untuk memperbaiki menu yang tidak muncul
 * Jalankan script ini untuk memastikan semua menu memiliki status yang benar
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

echo "<h2>Memperbaiki Menu yang Tidak Muncul</h2>";
echo "<pre>";

// Cek kolom status yang ada
$stmt_check = $conn->query("SHOW COLUMNS FROM menu LIKE 'status_menu'");
$hasStatusMenu = ($stmt_check->rowCount() > 0);

$stmt_check2 = $conn->query("SHOW COLUMNS FROM menu LIKE 'status'");
$hasStatus = ($stmt_check2->rowCount() > 0);

$statusCol = $hasStatusMenu ? 'status_menu' : ($hasStatus ? 'status' : null);

if (!$statusCol) {
    echo "✗ Tidak ada kolom status ditemukan di tabel menu\n";
    echo "</pre>";
    exit;
}

// Lihat semua menu
echo "=== Menu yang Ada di Database ===\n";
$stmt = $conn->query("SELECT id, nama_menu, {$statusCol} as status FROM menu ORDER BY id DESC");
$allMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($allMenus as $menu) {
    $status = $menu['status'] ?? null;
    echo "ID: {$menu['id']}, Nama: {$menu['nama_menu']}, Status: " . ($status ?? 'NULL') . "\n";
}

// Perbaiki menu yang tidak memiliki status atau status NULL
echo "\n=== Memperbaiki Menu yang Tidak Memiliki Status ===\n";
$fixed = 0;

foreach ($allMenus as $menu) {
    $status = $menu['status'] ?? null;
    
    if (empty($status) || $status === null) {
        $defaultStatus = $hasStatusMenu ? 'tersedia' : 'active';
        $stmt_update = $conn->prepare("UPDATE menu SET {$statusCol} = ? WHERE id = ?");
        $stmt_update->execute([$defaultStatus, $menu['id']]);
        echo "✓ Menu '{$menu['nama_menu']}' (ID: {$menu['id']}) diperbaiki: status diubah menjadi '{$defaultStatus}'\n";
        $fixed++;
    }
}

// Perbaiki menu yang memiliki status 'habis' atau 'inactive' (jika ingin diaktifkan kembali)
echo "\n=== Menu dengan Status Habis/Inactive ===\n";
$stmt = $conn->prepare("SELECT id, nama_menu, {$statusCol} as status FROM menu WHERE {$statusCol} IN ('habis', 'inactive') ORDER BY id DESC");
$stmt->execute();
$inactiveMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($inactiveMenus)) {
    echo "Tidak ada menu dengan status habis/inactive\n";
} else {
    foreach ($inactiveMenus as $menu) {
        echo "ID: {$menu['id']}, Nama: {$menu['nama_menu']}, Status: {$menu['status']}\n";
    }
    echo "\nCatatan: Menu dengan status 'habis' atau 'inactive' tidak akan muncul di daftar menu aktif.\n";
    echo "Jika ingin mengaktifkan kembali, edit menu tersebut dan ubah statusnya.\n";
}

echo "\n=== RINGKASAN ===\n";
echo "Menu yang diperbaiki: {$fixed}\n";
echo "Total menu di database: " . count($allMenus) . "\n";

// Tampilkan menu yang seharusnya muncul (aktif)
echo "\n=== Menu yang Seharusnya Muncul (Aktif) ===\n";
$activeStatus = $hasStatusMenu ? "status_menu = 'tersedia'" : "status = 'active' OR status = 'aktif'";
$stmt = $conn->prepare("SELECT id, nama_menu, {$statusCol} as status FROM menu WHERE {$activeStatus} OR {$statusCol} IS NULL ORDER BY id DESC");
$stmt->execute();
$activeMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($activeMenus)) {
    echo "Tidak ada menu aktif ditemukan\n";
} else {
    foreach ($activeMenus as $menu) {
        echo "✓ ID: {$menu['id']}, Nama: {$menu['nama_menu']}, Status: " . ($menu['status'] ?? 'NULL') . "\n";
    }
}

echo "</pre>";
echo "<br><a href='menu/index.php'>Kembali ke Daftar Menu</a>";
?>

