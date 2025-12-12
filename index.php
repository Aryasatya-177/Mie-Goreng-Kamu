<?php
include 'auth.php';
include 'db.php';

// Redirect kasir dan dapur ke halaman masing-masing
if (isLoggedIn()) {
    $user_role = $_SESSION['role'] ?? '';
    if ($user_role === 'kasir') {
        header('Location: kasir/index.php');
        exit;
    }
    if ($user_role === 'dapur') {
        header('Location: dapur/index.php');
        exit;
    }
    if ($user_role === 'admin') {
        // Redirect admin ke admin panel baru
        header('Location: admin/index.php');
        exit;
    }
}

$db = new Database();
$conn = $db->getConnection();

if (!$conn) {
    die("Gagal terhubung ke database. Silakan coba lagi nanti.");
}

// Ambil website settings
$website_settings = [];
try {
    $stmt_settings = $conn->query("SELECT setting_key, setting_value FROM website_settings");
    $settings_data = $stmt_settings->fetchAll(PDO::FETCH_ASSOC);
    foreach ($settings_data as $setting) {
        $website_settings[$setting['setting_key']] = $setting['setting_value'];
    }
} catch (PDOException $e) {
    // Jika tabel belum ada, gunakan default
    $website_settings = [];
}

// Helper function untuk get setting
function getSetting($key, $default = '') {
    global $website_settings;
    return $website_settings[$key] ?? $default;
}

// Ambil menu untuk ditampilkan - dengan kompatibilitas database
// Cek struktur database
$stmt_check = $conn->query("SHOW TABLES LIKE 'kategori_menu'");
$hasKategoriMenu = ($stmt_check->rowCount() > 0);

$stmt_check = $conn->query("SHOW COLUMNS FROM menu");
$menuColumns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
$hasStatusMenu = in_array('status_menu', $menuColumns);
$hasStatus = in_array('status', $menuColumns);
$hasKategori = in_array('kategori', $menuColumns);
$hasKategoriId = in_array('kategori_id', $menuColumns);
$hasHargaJual = in_array('harga_jual', $menuColumns);
$hasHarga = in_array('harga', $menuColumns);

// Build query dinamis - HANYA tampilkan menu yang aktif/tersedia (tidak termasuk yang dihapus/dinonaktifkan)
// Pastikan menu yang sudah dihapus (status = 'habis' atau 'inactive') TIDAK muncul
if ($hasKategoriMenu && $hasKategoriId) {
    if ($hasStatusMenu) {
        $statusCondition = "m.status_menu = 'tersedia'";
    } elseif ($hasStatus) {
        $statusCondition = "(m.status = 'aktif' OR m.status = 'active')";
    } else {
        $statusCondition = "1=1";
    }
    try {
        $stmt = $conn->prepare("SELECT m.*, k.nama_kategori FROM menu m LEFT JOIN kategori_menu k ON m.kategori_id = k.id WHERE {$statusCondition} ORDER BY m.id DESC LIMIT 6");
        $stmt->execute();
        $menu_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Fallback jika join gagal
        $stmt = $conn->prepare("SELECT m.*, '' as nama_kategori FROM menu m WHERE {$statusCondition} ORDER BY m.id DESC LIMIT 6");
        $stmt->execute();
        $menu_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif ($hasKategori) {
    if ($hasStatusMenu) {
        $statusCondition = "m.status_menu = 'tersedia'";
    } elseif ($hasStatus) {
        $statusCondition = "(m.status = 'aktif' OR m.status = 'active')";
    } else {
        $statusCondition = "1=1";
    }
    $stmt = $conn->prepare("SELECT m.*, m.kategori as nama_kategori FROM menu m WHERE {$statusCondition} ORDER BY m.id DESC LIMIT 6");
    $stmt->execute();
    $menu_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    if ($hasStatusMenu) {
        $statusCondition = "m.status_menu = 'tersedia'";
    } elseif ($hasStatus) {
        $statusCondition = "(m.status = 'aktif' OR m.status = 'active')";
    } else {
        $statusCondition = "1=1";
    }
    $stmt = $conn->prepare("SELECT m.*, '' as nama_kategori FROM menu m WHERE {$statusCondition} ORDER BY m.id DESC LIMIT 6");
    $stmt->execute();
    $menu_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Filter tambahan: Pastikan menu yang sudah dihapus tidak muncul
$menu_list = array_filter($menu_list, function ($menu) {
    $status = $menu['status_menu'] ?? $menu['status'] ?? '';
    // Hanya tampilkan menu dengan status tersedia/active, bukan habis/inactive
    return ($status === 'tersedia' || $status === 'active' || $status === 'aktif') &&
        $status !== 'habis' &&
        $status !== 'inactive';
});
$menu_list = array_values($menu_list); // Re-index array

// Ambil semua harga menu untuk membuat range harga dinamis
$priceRanges = [];
try {
    $priceColumn = $hasHargaJual ? 'harga_jual' : ($hasHarga ? 'harga' : null);
    if ($priceColumn) {
        $statusConditionForPrice = $hasStatusMenu ? "status_menu = 'tersedia'" : ($hasStatus ? "(status = 'active' OR status = 'aktif')" : "1=1");
        $stmt_prices = $conn->prepare("SELECT {$priceColumn} as harga FROM menu WHERE {$statusConditionForPrice} AND {$priceColumn} > 0 ORDER BY {$priceColumn} ASC");
        $stmt_prices->execute();
        $prices = $stmt_prices->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($prices) && count($prices) > 0) {
            $minPrice = min($prices);
            $maxPrice = max($prices);
            
            // Buat range dinamis: bagi menjadi 4 range yang masuk akal
            $rangeCount = 4;
            $rangeSize = ($maxPrice - $minPrice) / $rangeCount;
            
            // Jika range terlalu kecil, gunakan range yang lebih sederhana
            if ($rangeSize < 1000) {
                // Gunakan range dengan interval tetap
                $interval = max(5000, ceil(($maxPrice - $minPrice) / 4));
                $priceRanges = [];
                for ($i = 0; $i < $rangeCount; $i++) {
                    $rangeMin = $minPrice + ($i * $interval);
                    $rangeMax = ($i === $rangeCount - 1) ? $maxPrice : ($minPrice + (($i + 1) * $interval) - 1);
                    
                    if ($i === $rangeCount - 1) {
                        $priceRanges[] = [
                            'value' => $rangeMin . '-' . '999999',
                            'label' => 'Rp ' . number_format($rangeMin, 0, ',', '.') . '+'
                        ];
                    } else {
                        $priceRanges[] = [
                            'value' => $rangeMin . '-' . $rangeMax,
                            'label' => 'Rp ' . number_format($rangeMin, 0, ',', '.') . ' - Rp ' . number_format($rangeMax, 0, ',', '.')
                        ];
                    }
                }
            } else {
                $priceRanges = [];
                for ($i = 0; $i < $rangeCount; $i++) {
                    $rangeMin = floor($minPrice + ($i * $rangeSize));
                    $rangeMax = ($i === $rangeCount - 1) ? $maxPrice : floor($minPrice + (($i + 1) * $rangeSize));
                    
                    if ($i === $rangeCount - 1) {
                        $priceRanges[] = [
                            'value' => $rangeMin . '-' . '999999',
                            'label' => 'Rp ' . number_format($rangeMin, 0, ',', '.') . '+'
                        ];
                    } else {
                        $priceRanges[] = [
                            'value' => $rangeMin . '-' . $rangeMax,
                            'label' => 'Rp ' . number_format($rangeMin, 0, ',', '.') . ' - Rp ' . number_format($rangeMax, 0, ',', '.')
                        ];
                    }
                }
            }
        }
    }
} catch (PDOException $e) {
    error_log("Error getting price ranges: " . $e->getMessage());
}

// Fallback ke range default jika tidak ada data atau error
if (empty($priceRanges)) {
    $priceRanges = [
        ['value' => '0-20000', 'label' => 'Rp 0 - Rp 20.000'],
        ['value' => '20000-30000', 'label' => 'Rp 20.000 - Rp 30.000'],
        ['value' => '30000-50000', 'label' => 'Rp 30.000 - Rp 50.000'],
        ['value' => '50000-999999', 'label' => 'Rp 50.000+']
    ];
}

// Ambil 3 menu paling populer - dengan kompatibilitas database
// Cek apakah tabel transaksi_items ada
$stmt_check = $conn->query("SHOW TABLES LIKE 'transaksi_items'");
$hasTransaksiItems = ($stmt_check->rowCount() > 0);

// Cek apakah tabel kategori_menu ada
$stmt_check = $conn->query("SHOW TABLES LIKE 'kategori_menu'");
$hasKategoriMenu = ($stmt_check->rowCount() > 0);

// Cek kolom status di transaksi
$stmt_check = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'status_transaksi'");
$hasStatusTransaksi = ($stmt_check->rowCount() > 0);

// Cek kolom di menu
$stmt_check = $conn->query("SHOW COLUMNS FROM menu");
$menuColumns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
$hasFoto = in_array('foto', $menuColumns);
$hasGambar = in_array('gambar', $menuColumns);
$hasHargaJual = in_array('harga_jual', $menuColumns);
$hasHarga = in_array('harga', $menuColumns);
$hasStatusMenu = in_array('status_menu', $menuColumns);
$hasStatus = in_array('status', $menuColumns);
$hasKategori = in_array('kategori', $menuColumns);
$hasKategoriId = in_array('kategori_id', $menuColumns);

// Build query dinamis
$imageCol = $hasFoto ? 'm.foto' : ($hasGambar ? 'm.gambar' : 'NULL as foto');
$priceCol = $hasHargaJual ? 'm.harga_jual' : ($hasHarga ? 'm.harga' : '0 as harga_jual');
$statusCol = $hasStatusMenu ? 'm.status_menu' : ($hasStatus ? 'm.status' : "'aktif' as status");
// Hanya tampilkan menu dengan status tersedia/active, bukan habis/inactive
$statusCondition = $hasStatusMenu ? "m.status_menu = 'tersedia'" : ($hasStatus ? "(m.status = 'active' OR m.status = 'aktif')" : "1=1");

// Status transaksi - termasuk billing dan done/selesai
$transaksiStatusCol = $hasStatusTransaksi ? 't.status_transaksi' : 't.status';
$transaksiStatusCondition = $hasStatusTransaksi
    ? "({$transaksiStatusCol} = 'done' OR {$transaksiStatusCol} = 'selesai' OR {$transaksiStatusCol} = 'billing')"
    : "({$transaksiStatusCol} = 'selesai' OR {$transaksiStatusCol} = 'done' OR {$transaksiStatusCol} = 'billing')";

// Tabel transaksi items
$itemsTable = $hasTransaksiItems ? 'transaksi_items' : 'detail_transaksi';
$itemsIdCol = $hasTransaksiItems ? 'ti.id' : 'dt.id';
$itemsMenuIdCol = $hasTransaksiItems ? 'ti.menu_id' : 'dt.menu_id';
$itemsTransaksiIdCol = $hasTransaksiItems ? 'ti.transaksi_id' : 'dt.transaksi_id';

// Cek apakah kolom qty ada di tabel items
$hasQty = false;
if ($hasTransaksiItems) {
    try {
        $stmt_check = $conn->query("SHOW COLUMNS FROM transaksi_items LIKE 'qty'");
        $hasQty = ($stmt_check->rowCount() > 0);
    } catch (PDOException $e) {
        $hasQty = false;
    }
} else {
    try {
        $stmt_check = $conn->query("SHOW COLUMNS FROM detail_transaksi LIKE 'qty'");
        $hasQty = ($stmt_check->rowCount() > 0);
    } catch (PDOException $e) {
        $hasQty = false;
    }
}

// Kategori
if ($hasKategoriMenu && $hasKategoriId) {
    $kategoriSelect = 'k.nama_kategori';
    $kategoriJoin = 'LEFT JOIN kategori_menu k ON m.kategori_id = k.id';
} elseif ($hasKategori) {
    $kategoriSelect = 'm.kategori as nama_kategori';
    $kategoriJoin = '';
} else {
    $kategoriSelect = "'' as nama_kategori";
    $kategoriJoin = '';
}

// Query untuk menu paling populer berdasarkan total qty yang dipesan
// Jika kolom qty ada, gunakan SUM(qty), jika tidak gunakan COUNT untuk menghitung jumlah item
$qtyCol = $hasQty ? ($hasTransaksiItems ? 'ti.qty' : 'dt.qty') : '1';
$qtyExpression = $hasQty ? "SUM({$qtyCol})" : "COUNT({$itemsIdCol})";

// Coba query dengan transaksi selesai terlebih dahulu
$sql_favorit = "
    SELECT 
        m.id,
        m.nama_menu,
        m.deskripsi,
        {$priceCol} as harga_jual,
        {$imageCol} as foto,
        {$kategoriSelect},
        COALESCE({$qtyExpression}, 0) as jumlah_dipesan
    FROM menu m
    {$kategoriJoin}
    LEFT JOIN {$itemsTable} " . ($hasTransaksiItems ? 'ti' : 'dt') . " ON m.id = {$itemsMenuIdCol}
    LEFT JOIN transaksi t ON {$itemsTransaksiIdCol} = t.id AND {$transaksiStatusCondition}
    WHERE {$statusCondition}
    GROUP BY m.id, m.nama_menu, m.deskripsi, {$priceCol}, {$imageCol}" . ($hasKategoriMenu && $hasKategoriId ? ", k.nama_kategori" : ($hasKategori ? ", m.kategori" : "")) . "
    HAVING jumlah_dipesan > 0
    ORDER BY jumlah_dipesan DESC
    LIMIT 3
";

$menu_favorit = [];
try {
    $stmt_favorit = $conn->prepare($sql_favorit);
    $stmt_favorit->execute();
    $menu_favorit = $stmt_favorit->fetchAll(PDO::FETCH_ASSOC);

    // Filter tambahan: Pastikan menu yang sudah dihapus tidak muncul
    if (!empty($menu_favorit)) {
        $menu_favorit = array_filter($menu_favorit, function ($menu) {
            $status = $menu['status_menu'] ?? $menu['status'] ?? '';
            return ($status === 'tersedia' || $status === 'active' || $status === 'aktif') &&
                $status !== 'habis' &&
                $status !== 'inactive';
        });
        $menu_favorit = array_values($menu_favorit);
    }
} catch (PDOException $e) {
    error_log("Error fetching popular menu (first query): " . $e->getMessage());
    $menu_favorit = [];
}

// Jika tidak ada menu populer (belum ada transaksi selesai), tampilkan menu aktif terbaru
if (empty($menu_favorit)) {
    try {
        $fallbackStatus = $hasStatusMenu ? "m.status_menu = 'tersedia'" : ($hasStatus ? "(m.status = 'active' OR m.status = 'aktif')" : "1=1");
        $fallbackSql = "SELECT m.*, " . ($hasKategori ? "m.kategori as nama_kategori" : "'' as nama_kategori") . ", 
                        " . ($hasFoto ? "m.foto" : ($hasGambar ? "m.gambar" : "NULL as foto")) . " as foto,
                        " . ($hasHargaJual ? "m.harga_jual" : ($hasHarga ? "m.harga" : "0 as harga_jual")) . " as harga_jual,
                        0 as jumlah_dipesan
                        FROM menu m 
                        WHERE {$fallbackStatus}
                        ORDER BY m.id DESC LIMIT 3";
        $stmt_favorit = $conn->prepare($fallbackSql);
        $stmt_favorit->execute();
        $menu_favorit = $stmt_favorit->fetchAll(PDO::FETCH_ASSOC);

        // Filter tambahan: Pastikan menu yang sudah dihapus tidak muncul
        $menu_favorit = array_filter($menu_favorit, function ($menu) {
            $status = $menu['status_menu'] ?? $menu['status'] ?? '';
            return ($status === 'tersedia' || $status === 'active' || $status === 'aktif') &&
                $status !== 'habis' &&
                $status !== 'inactive';
        });
        $menu_favorit = array_values($menu_favorit);
    } catch (PDOException $e) {
        error_log("Error fetching popular menu (fallback): " . $e->getMessage());
        $menu_favorit = [];
    }
}

// Filter tambahan untuk menu_favorit dari query utama
if (!empty($menu_favorit)) {
    $menu_favorit = array_filter($menu_favorit, function ($menu) {
        $status = $menu['status_menu'] ?? $menu['status'] ?? '';
        return ($status === 'tersedia' || $status === 'active' || $status === 'aktif') &&
            $status !== 'habis' &&
            $status !== 'inactive';
    });
    $menu_favorit = array_values($menu_favorit);
}

// Ambil kategori - dengan kompatibilitas
$stmt_check = $conn->query("SHOW TABLES LIKE 'kategori_menu'");
$hasKategoriMenu = ($stmt_check->rowCount() > 0);

if ($hasKategoriMenu) {
    try {
        $stmt_kategori = $conn->prepare("SELECT * FROM kategori_menu");
        $stmt_kategori->execute();
        $kategoris = $stmt_kategori->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $kategoris = [];
    }
} else {
    // Ambil kategori dari kolom menu jika tidak ada tabel kategori_menu
    $stmt_check = $conn->query("SHOW COLUMNS FROM menu LIKE 'kategori'");
    $hasKategori = ($stmt_check->rowCount() > 0);
    if ($hasKategori) {
        try {
            // Hanya ambil kategori dari menu yang aktif/tersedia
            $statusFilter = $hasStatusMenu ? "status_menu = 'tersedia' AND status_menu != 'habis'" : ($hasStatus ? "(status = 'aktif' OR status = 'active') AND status != 'inactive' AND status != 'habis'" : "1=1");
            $stmt_kategori = $conn->query("SELECT DISTINCT kategori as nama_kategori, kategori as id FROM menu WHERE kategori IS NOT NULL AND kategori != '' AND {$statusFilter} ORDER BY kategori");
            $kategoris = $stmt_kategori->fetchAll(PDO::FETCH_ASSOC);
            // Tambahkan id numerik
            foreach ($kategoris as $key => $kat) {
                $kategoris[$key]['id'] = $key + 1;
            }
        } catch (PDOException $e) {
            $kategoris = [];
        }
    } else {
        $kategoris = [];
    }
}

// Ambil jumlah menu dan kategori - dengan kompatibilitas database
$stmt_check = $conn->query("SHOW COLUMNS FROM menu");
$menuColumns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
$hasStatusMenu = in_array('status_menu', $menuColumns);
$hasStatus = in_array('status', $menuColumns);

if ($hasStatusMenu) {
    $statusCondition = "status_menu = 'tersedia'";
} elseif ($hasStatus) {
    $statusCondition = "(status = 'aktif' OR status = 'active')";
} else {
    $statusCondition = "1=1";
}

try {
    $stmt_jumlah_menu = $conn->prepare("SELECT COUNT(*) FROM menu WHERE {$statusCondition}");
    $stmt_jumlah_menu->execute();
    $jumlah_menu = $stmt_jumlah_menu->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $jumlah_menu = 0;
}

$stmt_jumlah_kategori = $conn->prepare("SELECT COUNT(*) FROM kategori_menu");
$stmt_jumlah_kategori->execute();
$jumlah_kategori = $stmt_jumlah_kategori->fetchColumn();

// Ambil statistik tambahan untuk Statistik Kami
// 1. Jumlah Pelanggan
try {
    $stmt_pelanggan = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'pelanggan'");
    $stmt_pelanggan->execute();
    $jumlah_pelanggan = $stmt_pelanggan->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $jumlah_pelanggan = 0;
}

// 2. Total Transaksi Selesai
try {
    $stmt_check = $conn->query("SHOW COLUMNS FROM transaksi");
    $transaksiColumns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
    $hasStatusTransaksi = in_array('status_transaksi', $transaksiColumns);
    $statusCondition = $hasStatusTransaksi
        ? "(status_transaksi = 'done' OR status = 'selesai')"
        : "(status = 'selesai' OR status = 'done')";

    $stmt_transaksi = $conn->prepare("SELECT COUNT(*) FROM transaksi WHERE {$statusCondition}");
    $stmt_transaksi->execute();
    $total_transaksi = $stmt_transaksi->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_transaksi = 0;
}

// 3. Total Pendapatan
try {
    $stmt_check = $conn->query("SHOW COLUMNS FROM transaksi");
    $transaksiColumns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
    $hasStatusTransaksi = in_array('status_transaksi', $transaksiColumns);
    $hasGrandTotal = in_array('grand_total', $transaksiColumns);
    $hasTotalHarga = in_array('total_harga', $transaksiColumns);

    $statusCondition = $hasStatusTransaksi
        ? "(status_transaksi = 'done' OR status = 'selesai')"
        : "(status = 'selesai' OR status = 'done')";

    $totalCol = $hasGrandTotal ? 'grand_total' : ($hasTotalHarga ? 'total_harga' : '0');
    $stmt_pendapatan = $conn->prepare("SELECT COALESCE(SUM({$totalCol}), 0) FROM transaksi WHERE {$statusCondition}");
    $stmt_pendapatan->execute();
    $total_pendapatan = $stmt_pendapatan->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_pendapatan = 0;
}

// 4. Rating Rata-rata dari Testimoni
try {
    $stmt_rating = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_testimoni FROM comments WHERE status = 'active'");
    $stmt_rating->execute();
    $rating_data = $stmt_rating->fetch(PDO::FETCH_ASSOC);
    $rating_rata = $rating_data['avg_rating'] ? round($rating_data['avg_rating'], 1) : 0;
    $total_testimoni = $rating_data['total_testimoni'] ?: 0;
} catch (PDOException $e) {
    $rating_rata = 0;
    $total_testimoni = 0;
}

// Ambil testimoni dari pelanggan (dari tabel comments)
// Cek kolom yang ada
$stmt_check_image = $conn->query("SHOW COLUMNS FROM comments LIKE 'image_url'");
$hasImageUrl = $stmt_check_image->rowCount() > 0;

$stmt_check_reply = $conn->query("SHOW COLUMNS FROM comments LIKE 'admin_reply'");
$hasAdminReply = $stmt_check_reply->rowCount() > 0;

$stmt_check_replied_at = $conn->query("SHOW COLUMNS FROM comments LIKE 'replied_at'");
$hasRepliedAt = $stmt_check_replied_at->rowCount() > 0;

// Build query dengan kolom yang tersedia
$selectFields = "message as komentar, customer_name as nama_pelanggan, rating";
if ($hasImageUrl) {
    $selectFields .= ", image_url";
}
if ($hasAdminReply) {
    $selectFields .= ", admin_reply";
}
if ($hasRepliedAt) {
    $selectFields .= ", replied_at";
}

$stmt_testimoni = $conn->prepare("SELECT {$selectFields} FROM comments WHERE status = 'active' ORDER BY created_at DESC LIMIT 10");
$stmt_testimoni->execute();
$testimoni_list = $stmt_testimoni->fetchAll(PDO::FETCH_ASSOC);
if (!is_array($testimoni_list)) {
    $testimoni_list = [];
}

// Cek apakah ada pesan dari redirect
$show_message = isset($_GET['message']) && $_GET['message'] === 'pemesanan_offline';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mie Goreng Kamu - Restoran Mie Modern</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <link href="animations.css" rel="stylesheet">
    <style>
        :root {
            --primary: #7B241C;
            --accent: #D4AF37;
            --light: #FAF9F6;
            --dark: #1C1C1C;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            color: var(--dark);
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: 'Playfair Display', serif;
        }

        .navbar {
            background-color: var(--primary);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        /* Dropdown menu styling */
        .dropdown-menu {
            border-radius: 8px;
            margin-top: 10px;
        }

        .dropdown-item {
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: var(--primary);
            padding-left: 25px;
        }

        .dropdown-item i {
            width: 20px;
            text-align: center;
        }

        .dropdown-header {
            font-size: 0.9rem;
            padding: 10px 20px;
        }

        /* Tombol Logout di Navbar */
        .navbar .nav-item form button.nav-link {
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .navbar .nav-item form button.nav-link:hover {
            color: #ff6b6b !important;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 5px;
        }

        .navbar .nav-item form button.nav-link:focus {
            outline: none;
            box-shadow: none;
        }

        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://source.unsplash.com/random/1600x900/?noodle');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 150px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(123, 36, 28, 0.1), rgba(212, 175, 55, 0.1));
            animation: pulse 3s ease-in-out infinite;
        }

        /* Perbaikan ukuran tombol - versi seimbang & sejajar menggunakan Bootstrap */
        .btn-hero-balanced {
            padding: 10px 25px;
            font-size: 1em;
            border-radius: 30px;
            transition: all 0.3s;
            min-width: 150px;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-hero-balanced:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(123, 36, 28, 0.3);
        }

        /* Untuk tombol "Lihat Menu" (merah) */
        .btn-primary.hero-btn-balanced {
            background-color: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .btn-primary.hero-btn-balanced:hover {
            background-color: #5a1a14;
            border-color: #5a1a14;
        }

        /* Untuk tombol "Pesan Sekarang" / "Daftar Sekarang" (putih dengan border) */
        .btn-outline-light.hero-btn-balanced {
            border-color: white;
            color: white;
            background-color: transparent;
        }

        .btn-outline-light.hero-btn-balanced:hover {
            background-color: white;
            color: var(--primary);
            border-color: white;
        }

        .card {
            border: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            border-radius: 15px;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .menu-item {
            cursor: pointer;
        }

        .kategori-item {
            background-color: white;
            border: 2px solid var(--light);
            transition: all 0.3s;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
        }

        .kategori-item:hover,
        .kategori-item.active {
            border-color: var(--accent);
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .harga {
            color: var(--primary);
            font-weight: bold;
        }

        .tentang-section {
            background-color: #f8f8f8;
            padding: 80px 0;
        }

        .tentang-image {
            max-width: 100%;
            height: auto;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .menu-favorit {
            position: relative;
        }

        .menu-favorit::before {
            content: "★";
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--accent);
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9em;
            z-index: 1;
        }

        .footer {
            background-color: var(--dark);
            color: white;
            padding: 60px 0 30px;
        }

        .footer-logo {
            max-height: 80px;
            margin-bottom: 15px;
        }

        .social-icons a {
            display: inline-block;
            width: 40px;
            height: 40px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            text-align: center;
            line-height: 40px;
            color: white;
            margin-right: 10px;
            transition: all 0.3s;
        }

        .social-icons a:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
        }

        .section-title {
            position: relative;
            margin-bottom: 50px;
            text-align: center;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: var(--accent);
        }

        /* Testimoni Carousel Styles */
        .testimoni-carousel {
            position: relative;
            overflow: hidden;
            padding: 40px 0;
        }

        .testimoni-wrapper {
            display: flex;
            transition: transform 0.5s ease;
        }

        .testimoni-slide {
            min-width: 100%;
            padding: 0 15px;
        }

        .testimoni-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
            margin: 0 auto;
            max-width: 700px;
        }

        .testimoni-card::before {
            content: '"';
            font-size: 6em;
            color: var(--accent);
            opacity: 0.2;
            position: absolute;
            top: -20px;
            left: 30px;
            font-family: 'Playfair Display', serif;
        }

        .testimoni-content {
            font-size: 1.1em;
            line-height: 1.8;
            margin-bottom: 20px;
            font-style: italic;
        }

        .testimoni-author {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 20px;
        }

        .author-name {
            font-weight: 600;
            color: var(--primary);
            font-size: 1.1em;
        }

        .author-rating {
            color: var(--accent);
        }

        /* Admin Reply Styling */
        .admin-reply {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1) 0%, rgba(212, 175, 55, 0.05) 100%);
            border-left: 4px solid var(--accent);
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }

        .admin-reply-header {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
            font-size: 1.05em;
            color: var(--primary);
        }

        .admin-reply-content {
            color: var(--text-secondary);
            line-height: 1.7;
            font-size: 1em;
            padding-left: 25px;
            position: relative;
        }

        .admin-reply-content::before {
            content: '"';
            position: absolute;
            left: 0;
            top: -5px;
            font-size: 2.5em;
            color: var(--accent);
            opacity: 0.3;
            font-family: 'Playfair Display', serif;
        }

        /* Testimoni Images Styling */
        .testimoni-images {
            margin-top: 20px;
        }

        .testimoni-img {
            width: 100%;
            max-height: 400px;
            height: auto;
            object-fit: contain;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border: 2px solid transparent;
            background-color: #f8f9fa;
            display: block;
            margin: 0 auto;
        }

        .testimoni-img:hover {
            transform: scale(1.02);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
            border-color: var(--accent);
        }

        .testimoni-image {
            text-align: center;
            margin: 20px 0;
        }

        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .image-overlay:hover {
            background: rgba(0, 0, 0, 0.7);
        }

        .overlay-text {
            color: white;
            font-size: 1.5em;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }

        /* Image Modal */
        .image-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            animation: fadeIn 0.3s;
        }

        .image-modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .image-modal-content {
            max-width: 90%;
            max-height: 90%;
            position: relative;
        }

        .image-modal-content img {
            max-width: 100%;
            max-height: 90vh;
            object-fit: contain;
            border-radius: 8px;
        }

        .image-modal-close {
            position: absolute;
            top: -40px;
            right: 0;
            color: white;
            font-size: 2em;
            font-weight: bold;
            cursor: pointer;
            background: rgba(0, 0, 0, 0.5);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .image-modal-close:hover {
            background: rgba(0, 0, 0, 0.8);
            transform: rotate(90deg);
        }

        .image-gallery-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 15px 20px;
            font-size: 1.5em;
            cursor: pointer;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .image-gallery-nav:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .image-gallery-nav.prev {
            left: 20px;
        }

        .image-gallery-nav.next {
            right: 20px;
        }

        .image-gallery-counter {
            position: absolute;
            bottom: -40px;
            left: 50%;
            transform: translateX(-50%);
            color: white;
            font-size: 1.1em;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .carousel-controls {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }

        .carousel-btn {
            background: var(--primary);
            color: white;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .carousel-btn:hover {
            background: var(--accent);
            transform: scale(1.1);
        }

        .carousel-indicators {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .indicator-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #ddd;
            cursor: pointer;
            transition: all 0.3s;
        }

        .indicator-dot.active {
            background: var(--accent);
            width: 30px;
            border-radius: 6px;
        }

        /* Form Testimoni */
        .form-testimoni {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            max-width: 700px;
            margin: 0 auto 50px;
        }

        .rating-input {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin: 20px 0;
        }

        .rating-star {
            font-size: 2em;
            color: #ddd;
            cursor: pointer;
            transition: all 0.3s;
        }

        .rating-star:hover,
        .rating-star.active {
            color: var(--accent);
            transform: scale(1.2);
        }

        .btn-submit-testimoni {
            background: var(--primary);
            border: none;
            padding: 12px 40px;
            border-radius: 30px;
            color: white;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-submit-testimoni:hover {
            background: var(--accent);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .stat-card {
            text-align: center;
            padding: 40px 30px;
            background-color: white;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 2rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        .stat-number {
            font-size: 2.8em;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 10px;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 1.2em;
            color: #333;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .stat-sublabel {
            font-size: 0.9em;
            color: #888;
            font-style: italic;
            margin-top: 5px;
        }

        .lokasi-section {
            background-color: #f8f8f8;
            padding: 80px 0;
        }

        .map-container {
            height: 400px;
            background-color: #ddd;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Smooth scroll behavior */
        html {
            scroll-behavior: smooth;
        }

        /* Offset untuk fixed navbar */
        section[id] {
            scroll-margin-top: 80px;
        }

        /* Kategori Tab */
        .nav-tabs .nav-link {
            border: 2px solid var(--light);
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
            background-color: white;
            color: var(--dark);
            transition: all 0.3s;
        }

        .nav-tabs .nav-link:hover {
            border-color: var(--accent);
            background-color: var(--accent);
            color: white;
        }

        .nav-tabs .nav-link.active {
            border-color: var(--accent);
            background-color: var(--accent);
            color: white;
        }

        /* Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .menu-card {
            border: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 15px;
            overflow: hidden;
            transition: transform 0.3s;
        }

        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .menu-card img {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }

        .menu-card-body {
            padding: 20px;
        }

        .menu-price {
            color: var(--primary);
            font-weight: bold;
            font-size: 1.1em;
        }

        .menu-category {
            font-size: 0.9em;
            color: #666;
        }

        .btn-pesan {
            width: 100%;
            background-color: var(--primary);
            border-color: var(--primary);
            color: white;
            transition: all 0.3s;
        }

        .btn-pesan:hover {
            background-color: #5a1a14;
            border-color: #5a1a14;
            transform: translateY(-2px);
        }

        /* Scroll to section */
        .scroll-to-menu {
            display: block;
            width: 100%;
            text-align: center;
            padding: 20px;
            background-color: var(--primary);
            color: white;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .scroll-to-menu:hover {
            background-color: #5a1a14;
            color: white;
        }

        .hero-section {
            position: relative;
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            min-height: 90vh;
            display: flex;
            align-items: center;
            color: white;
            padding: 100px 0;
        }

        /* Overlay gelap agar teks tetap terbaca */
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, rgba(0, 0, 0, 0.6) 0%, rgba(0, 0, 0, 0.4) 100%);
            z-index: 1;
        }

        /* Agar konten di atas overlay */
        .hero-section .container {
            position: relative;
            z-index: 2;
        }

        /* Efek shadow pada teks supaya lebih jelas */
        .text-shadow {
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.8);
        }

        /* Responsif untuk mobile */
        @media (max-width: 768px) {
            .hero-section {
                min-height: 70vh;
                padding: 80px 0;
            }

            .hero-section h1 {
                font-size: 2.5rem;
            }
        }

        .menu-card img,
        .card.menu-favorit img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            border-top-left-radius: 15px;
            border-top-right-radius: 15px;
        }

        .tentang-image {
            object-fit: cover;
            width: 100%;
            height: 400px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        /* Fallback untuk gambar yang tidak tersedia */
        .img-fallback {
            background-color: #f8f8f8;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 1.2em;
        }

        .hero-section {
            min-height: 100vh;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            display: flex;
            align-items: center;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            /* Overlay gelap agar teks lebih terbaca */
        }

        .text-shadow {
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8);
        }

        .menu-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            object-position: center;
            display: block;
        }

        .img-fallback {
            width: 100%;
            height: 250px;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 1.2rem;
        }

        .img-fallback i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #adb5bd;
        }

        .menu-card {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            background: white;
        }

        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .card-img-top {
            border-radius: 0;
        }

        /* WhatsApp Floating Button */
        .whatsapp-float {
            position: fixed;
            width: 65px;
            height: 65px;
            bottom: 25px;
            right: 25px;
            background: linear-gradient(135deg, #25d366 0%, #128c7e 100%);
            color: white;
            border-radius: 50%;
            text-align: center;
            font-size: 32px;
            box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4), 0 2px 8px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            text-decoration: none;
            animation: whatsappPulse 2s infinite;
            border: 3px solid rgba(255, 255, 255, 0.3);
            overflow: visible;
        }

        .whatsapp-float::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: rgba(37, 211, 102, 0.3);
            animation: whatsappRipple 2s infinite;
            z-index: -1;
        }

        .whatsapp-float:hover {
            background: linear-gradient(135deg, #128c7e 0%, #25d366 100%);
            color: white;
            transform: scale(1.15) translateY(-5px);
            box-shadow: 0 8px 25px rgba(37, 211, 102, 0.6), 0 4px 12px rgba(0, 0, 0, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
            animation: none;
        }

        .whatsapp-float:active {
            transform: scale(1.05) translateY(-2px);
        }

        .whatsapp-float i {
            position: relative;
            z-index: 1;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
            transition: transform 0.3s;
        }

        .whatsapp-float:hover i {
            transform: scale(1.1);
        }

        /* Tooltip untuk WhatsApp button */
        .whatsapp-tooltip {
            position: absolute;
            right: 75px;
            top: 50%;
            transform: translateY(-50%) translateX(-10px);
            background: rgba(0, 0, 0, 0.9);
            color: white;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            z-index: 1001;
        }

        .whatsapp-tooltip::after {
            content: '';
            position: absolute;
            right: -6px;
            top: 50%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            border: 6px solid transparent;
            border-left-color: rgba(0, 0, 0, 0.9);
        }

        .whatsapp-float:hover .whatsapp-tooltip {
            opacity: 1;
            transform: translateY(-50%) translateX(0);
        }

        /* Animasi pulse untuk WhatsApp button */
        @keyframes whatsappPulse {
            0% {
                box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4), 0 2px 8px rgba(0, 0, 0, 0.2);
            }
            50% {
                box-shadow: 0 6px 20px rgba(37, 211, 102, 0.6), 0 3px 10px rgba(0, 0, 0, 0.3);
            }
            100% {
                box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4), 0 2px 8px rgba(0, 0, 0, 0.2);
            }
        }

        /* Animasi ripple untuk WhatsApp button */
        @keyframes whatsappRipple {
            0% {
                transform: scale(1);
                opacity: 0.7;
            }
            50% {
                transform: scale(1.3);
                opacity: 0.3;
            }
            100% {
                transform: scale(1.6);
                opacity: 0;
            }
        }

        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            width: 60px;
            height: 60px;
            bottom: 100px;
            right: 25px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            color: white;
            border: none;
            border-radius: 50%;
            text-align: center;
            font-size: 22px;
            box-shadow: 0 4px 15px rgba(123, 36, 28, 0.4), 0 2px 8px rgba(0, 0, 0, 0.2);
            z-index: 999;
            display: none;
            align-items: center;
            justify-content: center;
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            cursor: pointer;
            border: 3px solid rgba(255, 255, 255, 0.3);
            overflow: visible;
        }

        .back-to-top::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: rgba(123, 36, 28, 0.2);
            animation: backToTopPulse 2s infinite;
            z-index: -1;
        }

        .back-to-top:hover {
            background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%);
            color: white;
            transform: scale(1.15) translateY(-5px);
            box-shadow: 0 8px 25px rgba(123, 36, 28, 0.6), 0 4px 12px rgba(0, 0, 0, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
            animation: none;
        }

        .back-to-top:active {
            transform: scale(1.05) translateY(-2px);
        }

        .back-to-top i {
            position: relative;
            z-index: 1;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
            transition: transform 0.3s;
        }

        .back-to-top:hover i {
            transform: translateY(-3px);
        }

        .back-to-top.show {
            display: flex;
            animation: backToTopFadeIn 0.3s ease-out;
        }

        /* Tooltip untuk Back to Top button */
        .back-to-top-tooltip {
            position: absolute;
            right: 75px;
            top: 50%;
            transform: translateY(-50%) translateX(-10px);
            background: rgba(0, 0, 0, 0.9);
            color: white;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            z-index: 1001;
        }

        .back-to-top-tooltip::after {
            content: '';
            position: absolute;
            right: -6px;
            top: 50%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            border: 6px solid transparent;
            border-left-color: rgba(0, 0, 0, 0.9);
        }

        .back-to-top:hover .back-to-top-tooltip {
            opacity: 1;
            transform: translateY(-50%) translateX(0);
        }

        /* Animasi pulse untuk Back to Top button */
        @keyframes backToTopPulse {
            0% {
                box-shadow: 0 4px 15px rgba(123, 36, 28, 0.4), 0 2px 8px rgba(0, 0, 0, 0.2);
            }
            50% {
                box-shadow: 0 6px 20px rgba(123, 36, 28, 0.6), 0 3px 10px rgba(0, 0, 0, 0.3);
            }
            100% {
                box-shadow: 0 4px 15px rgba(123, 36, 28, 0.4), 0 2px 8px rgba(0, 0, 0, 0.2);
            }
        }

        /* Animasi fade in untuk Back to Top button */
        @keyframes backToTopFadeIn {
            from {
                opacity: 0;
                transform: scale(0.8);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* Social Links */
        .social-links {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .social-link {
            color: white;
            font-size: 26px;
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        .social-link:hover {
            color: var(--accent);
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px) scale(1.1);
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.4);
        }

        .social-link i {
            transition: transform 0.3s;
        }

        .social-link:hover i {
            transform: scale(1.2);
        }

        /* Promo Banner */
        .promo-banner-section {
            position: relative;
            overflow: hidden;
            margin: 20px 0;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .promo-banner-section .container {
            position: relative;
            z-index: 1;
        }

        .promo-banner-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
            z-index: 0;
        }

        /* Menu Search and Filter */
        .menu-search-filter {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        #menuGrid .menu-card {
            transition: all 0.3s;
        }

        #menuGrid .menu-card.hidden {
            display: none;
        }
    </style>
</head>

<body>
    <?php if ($show_message): ?>
        <div class="alert alert-warning alert-dismissible fade show m-0" role="alert"
            style="position: fixed; top: 0; left: 0; right: 0; z-index: 9999; border-radius: 0;">
            <div class="container">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Pemesanan Online Tidak Tersedia</strong> - Pemesanan hanya dapat dilakukan dengan datang langsung ke
                restoran. Silakan lihat menu yang tersedia di bawah ini.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="<?= $show_message ? 'margin-top: 60px;' : '' ?>">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-utensils me-2"></i>🍜 Mie Goreng Kamu
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php" id="nav-beranda">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#menu-section" id="nav-menu">Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="#testimoni-section" id="nav-testimoni">Testimoni</a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer;">
                                <i
                                    class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Akun') ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown"
                                style="background-color: white; border: 1px solid rgba(0,0,0,0.1); box-shadow: 0 4px 6px rgba(0,0,0,0.1); min-width: 200px; z-index: 1050;">
                                <li>
                                    <h6 class="dropdown-header" style="color: var(--primary); font-weight: 600;">
                                        <i
                                            class="fas fa-user me-2"></i><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username'] ?? 'User') ?>
                                    </h6>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item" href="dashboard_user.php"
                                        style="color: #333; padding: 10px 20px;">
                                        <i class="fas fa-tachometer-alt me-2" style="color: var(--primary);"></i>Dashboard
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="user_profile.php"
                                        style="color: #333; padding: 10px 20px;">
                                        <i class="fas fa-user me-2" style="color: var(--primary);"></i>Profil Saya
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <!-- PERBAIKAN: Gunakan form untuk logout -->
                                    <form method="POST" action="logout.php" style="margin: 0; padding: 0;">
                                        <button type="submit" class="dropdown-item"
                                            style="color: #dc3545; padding: 10px 20px; font-weight: 500; cursor: pointer; border: none; background: none; width: 100%; text-align: left;">
                                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                        <!-- Tombol Logout Langsung di Navbar -->
                        <li class="nav-item">
                            <form method="POST" action="logout.php" style="margin: 0; display: inline;">
                                <button type="submit" class="nav-link btn btn-link"
                                    style="color: #dc3545; padding: 8px 15px; margin: 0; border: none; background: none; text-decoration: none; cursor: pointer;"
                                    onclick="return confirm('Yakin ingin logout?');">
                                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                                </button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Login
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <!-- Hero Section -->
    <section class="hero-section" style="background-image: url('image/BGMIE.jpg');">
        <div class="hero-overlay"></div>
        <div class="container position-relative">
            <div class="row justify-content-center text-center">
                <div class="col-lg-10">
                    <h1 class="display-3 fw-bold mb-4 text-white text-shadow">
                        Nikmati Rasa Mie Terbaik
                    </h1>
                    <p class="lead mb-5 text-white text-shadow">
                        Mie pilihan dengan bahan premium dan resep tradisional
                    </p>
                </div>
                <div class="d-flex justify-content-center gap-4 flex-wrap">
                    <a href="#menu-section" class="btn btn-primary hero-btn-balanced shadow-lg">
                        <i class="fas fa-utensils me-2"></i>Lihat Menu
                    </a>
                    <a href="#lokasi-section" class="btn btn-outline-light hero-btn-balanced shadow-lg">
                        <i class="fas fa-map-marker-alt me-2"></i>Lokasi Kami
                    </a>
                </div>
            </div>
        </div>
        </div>
    </section>

    <!-- Banner Promo -->
    <?php 
    $promoEnabled = getSetting('promo_banner_enabled', '0') == '1';
    $promoTitle = getSetting('promo_banner_title', '');
    $promoDescription = getSetting('promo_banner_description', '');
    $promoImage = getSetting('promo_banner_image', '');
    $promoLink = getSetting('promo_banner_link', '');
    $promoButtonText = getSetting('promo_banner_button_text', 'Lihat Promo');
    
    // Tampilkan banner jika enabled dan ada minimal title atau description
    if ($promoEnabled && (!empty($promoTitle) || !empty($promoDescription))): 
    ?>
        <section class="promo-banner-section py-4" style="background: linear-gradient(135deg, rgba(123, 36, 28, 0.95) 0%, rgba(212, 175, 55, 0.95) 100%);">
            <div class="container">
                <div class="row align-items-center">
                    <?php if (!empty($promoImage)): ?>
                        <div class="col-md-4 mb-3 mb-md-0">
                            <img src="<?= htmlspecialchars($promoImage) ?>" 
                                alt="Promo Banner" 
                                class="img-fluid rounded shadow-lg"
                                style="max-height: 200px; width: 100%; object-fit: cover; border: 3px solid rgba(255, 255, 255, 0.3);">
                        </div>
                    <?php endif; ?>
                    <div class="<?= !empty($promoImage) ? 'col-md-8' : 'col-md-12' ?>">
                        <div class="text-white">
                            <?php if (!empty($promoTitle)): ?>
                                <h3 class="mb-2 fw-bold"><?= htmlspecialchars($promoTitle) ?></h3>
                            <?php endif; ?>
                            <?php if (!empty($promoDescription)): ?>
                                <p class="mb-3" style="font-size: 1.1em;"><?= htmlspecialchars($promoDescription) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($promoLink)): ?>
                                <a href="<?= htmlspecialchars($promoLink) ?>" 
                                    class="btn btn-light btn-lg shadow-sm">
                                    <i class="fas fa-arrow-right me-2"></i><?= htmlspecialchars($promoButtonText) ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Tentang Restoran -->
    <section class="tentang-section">
        <div class="container">
            <h2 class="section-title">Tentang Mie Goreng Kamu</h2>
            <div class="row align-items-center">
                <div class="col-md-6 mb-4 mb-md-0">
                    <img src="image/about.jpg" alt="Tentang Kami" class="tentang-image">
                </div>
                <div class="col-md-6">
                    <h3>Kami Menyajikan Mie Terbaik</h3>
                    <p>Kami menyajikan mie dengan bahan-bahan premium dan resep tradisional yang diolah dengan cinta dan
                        ketelitian. Setiap mangkuk adalah kepuasan pelanggan yang kami utamakan.</p>
                    <p>Restoran kami menyediakan layanan makan di tempat dan take away untuk memudahkan Anda
                        menikmati mie favorit kapan saja.</p>
                    <div class="mt-4">
                        <h4>Keunggulan Kami:</h4>
                        <ul>
                            <li>Bahan premium berkualitas tinggi</li>
                            <li>Resep tradisional yang otentik</li>
                            <li>Pelayanan ramah dan cepat</li>
                            <li>Harga terjangkau</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistik Restoran -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">Statistik Kami</h2>
            <div class="row g-4 justify-content-center">
                <div class="col-md-4 col-sm-6">
                    <div class="stat-card animate-fade-in-up delay-100 scroll-reveal">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #7B241C 0%, #A93226 100%);">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div class="stat-number"><?= $jumlah_menu ?></div>
                        <div class="stat-label">Menu Pilihan</div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="stat-card animate-fade-in-up delay-200 scroll-reveal">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #D4AF37 0%, #F4D03F 100%);">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number">
                            <?= $jumlah_pelanggan > 0 ? number_format($jumlah_pelanggan, 0, ',', '.') : '1000+' ?>
                        </div>
                        <div class="stat-label">Pelanggan Setia</div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="stat-card animate-fade-in-up delay-300 scroll-reveal">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-number"><?= $rating_rata > 0 ? $rating_rata : '5.0' ?></div>
                        <div class="stat-label">Rating Rata-rata</div>
                        <?php if ($total_testimoni > 0): ?>
                            <div class="stat-sublabel">dari <?= $total_testimoni ?> testimoni</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Menu -->
    <section class="py-5" id="menu-section">
        <div class="container">
            <h2 class="section-title">Menu</h2>
            
            <!-- Search and Filter -->
            <div class="menu-search-filter mb-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" id="menuSearch" class="form-control" 
                                placeholder="Cari menu... (contoh: Mie Goreng, Pisang)">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select id="menuKategoriFilter" class="form-select">
                            <option value="">Semua Kategori</option>
                            <option value="Makanan">Makanan</option>
                            <option value="Minuman">Minuman</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="menuPriceFilter" class="form-select">
                            <option value="">Semua Harga</option>
                            <?php foreach ($priceRanges as $range): ?>
                                <option value="<?= htmlspecialchars($range['value']) ?>">
                                    <?= htmlspecialchars($range['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetMenuFilter()">
                        <i class="fas fa-redo me-1"></i>Reset Filter
                    </button>
                    <span id="menuCount" class="ms-3 text-muted"></span>
                </div>
            </div>
            
            <div class="menu-grid" id="menuGrid">
                <?php foreach ($menu_list as $index => $menu): ?>
                    <div class="menu-card scroll-reveal" style="animation-delay: <?= $index * 0.1 ?>s;">
                        <?php
                        // Helper function untuk mendapatkan path gambar
                        $getImagePath = function ($foto) {
                            if (empty($foto))
                                return ['path' => '', 'exists' => false];

                            // Cek apakah path sudah lengkap (admin/uploads/menu_images/...)
                            if (strpos($foto, 'admin/uploads/menu_images/') === 0) {
                                $imagePath = $foto;
                                $absolutePath = __DIR__ . '/' . $foto;
                                if (file_exists($absolutePath)) {
                                    return ['path' => $imagePath, 'exists' => true];
                                }
                            }

                            // Coba path lama: image/filename.jpg
                            $imagePath = 'image/' . $foto;
                            $absolutePath = __DIR__ . '/' . $imagePath;
                            if (file_exists($absolutePath)) {
                                return ['path' => $imagePath, 'exists' => true];
                            }

                            // Coba di admin/uploads/menu_images/
                            $altPath = __DIR__ . '/admin/uploads/menu_images/' . basename($foto);
                            if (file_exists($altPath)) {
                                return ['path' => 'admin/uploads/menu_images/' . basename($foto), 'exists' => true];
                            }

                            return ['path' => $imagePath, 'exists' => false];
                        };

                        $imageInfo = $getImagePath($menu['foto'] ?? '');
                        $imagePath = $imageInfo['path'];
                        $hasImage = $imageInfo['exists'];

                        if ($hasImage): ?>
                            <img src="<?= htmlspecialchars($imagePath) ?>" class="card-img-top menu-image"
                                alt="<?= htmlspecialchars($menu['nama_menu'] ?? '') ?>"
                                onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="card-img-top img-fallback" style="display:none;">
                                <i class="fas fa-utensils"></i>
                                <span>No Image</span>
                            </div>
                        <?php else: ?>
                            <div class="card-img-top img-fallback">
                                <i class="fas fa-utensils"></i>
                                <span>No Image</span>
                            </div>
                        <?php endif; ?>

                        <div class="menu-card-body">
                            <h5 class="card-title"><?= htmlspecialchars($menu['nama_menu'] ?? '') ?></h5>
                            <p class="card-text"><?= htmlspecialchars($menu['deskripsi'] ?? '') ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="menu-price">Rp
                                    <?= number_format($menu['harga_jual'] ?? 0, 0, ',', '.') ?></span>
                            </div>
                            <div class="mt-3">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Menu Paling Populer -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">Menu Paling Populer</h2>
            <div class="row">
                <?php if (!empty($menu_favorit)): ?>
                    <?php foreach ($menu_favorit as $index => $menu): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card menu-favorit scroll-reveal" style="animation-delay: <?= $index * 0.15 ?>s;">
                                <?php
                                $imagePath = '';
                                $hasImage = false;
                                // Helper function untuk mendapatkan path gambar
                                $getImagePath = function ($foto) {
                                    if (empty($foto))
                                        return ['path' => '', 'exists' => false];

                                    // Cek apakah path sudah lengkap (admin/uploads/menu_images/...)
                                    if (strpos($foto, 'admin/uploads/menu_images/') === 0) {
                                        $imagePath = $foto;
                                        $absolutePath = __DIR__ . '/' . $foto;
                                        if (file_exists($absolutePath)) {
                                            return ['path' => $imagePath, 'exists' => true];
                                        }
                                    }

                                    // Coba path lama: image/filename.jpg
                                    $imagePath = 'image/' . $foto;
                                    $absolutePath = __DIR__ . '/' . $imagePath;
                                    if (file_exists($absolutePath)) {
                                        return ['path' => $imagePath, 'exists' => true];
                                    }

                                    // Coba di admin/uploads/menu_images/
                                    $altPath = __DIR__ . '/admin/uploads/menu_images/' . basename($foto);
                                    if (file_exists($altPath)) {
                                        return ['path' => 'admin/uploads/menu_images/' . basename($foto), 'exists' => true];
                                    }

                                    return ['path' => $imagePath, 'exists' => false];
                                };

                                $imageInfo = $getImagePath($menu['foto'] ?? '');
                                $imagePath = $imageInfo['path'];
                                $hasImage = $imageInfo['exists'];
                                if ($hasImage): ?>
                                    <img src="<?= htmlspecialchars($imagePath) ?>" class="card-img-top"
                                        alt="<?= htmlspecialchars($menu['nama_menu'] ?? '') ?>"
                                        onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="card-img-top img-fallback" style="display:none;">
                                        <i class="fas fa-utensils"></i> <?= htmlspecialchars($menu['nama_menu'] ?? '') ?>
                                    </div>
                                <?php else: ?>
                                    <div class="card-img-top img-fallback">
                                        <i class="fas fa-utensils"></i> <?= htmlspecialchars($menu['nama_menu'] ?? '') ?>
                                    </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($menu['nama_menu'] ?? '') ?></h5>
                                    <p class="card-text"><?= htmlspecialchars($menu['deskripsi'] ?? '') ?></p>

                                    <!-- Tambahkan label kategori di sini -->
                                    <div class="mt-2">
                                        <span
                                            class="badge bg-success"><?= htmlspecialchars($menu['nama_kategori'] ?? '') ?></span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <span class="harga">Rp
                                            <?= number_format($menu['harga_jual'] ?? 0, 0, ',', '.') ?></span>
                                        <span class="badge bg-warning">
                                            <i class="fas fa-fire me-1"></i>Populer
                                        </span>
                                    </div>
                                    <?php if (isset($menu['jumlah_dipesan']) && $menu['jumlah_dipesan'] > 0): ?>
                                        <div class="mt-2 text-center">
                                            <small class="text-muted">
                                                <i class="fas fa-shopping-cart me-1"></i>
                                                Terjual: <strong><?= number_format($menu['jumlah_dipesan'], 0, ',', '.') ?></strong>
                                                porsi
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                    <div class="mt-3">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p class="text-muted">Belum ada menu populer.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Lokasi & Kontak -->
    <section class="lokasi-section" id="lokasi-section">
        <div class="container">
            <h2 class="section-title">Lokasi & Kontak</h2>
            <div class="row">
                <div class="col-md-6">
                    <h3>Alamat Kami</h3>
                    <p><i class="fas fa-map-marker-alt me-2"></i> Jalan Deket Telkom</p>
                    <p><i class="fas fa-phone me-2"></i> 085717202328</p>
                    <p><i class="fas fa-envelope me-2"></i> info@miestore.com</p>
                    <h3>Jam Operasional</h3>
                    <p><i class="fas fa-clock me-2"></i> Senin - Minggu</p>
                    <p>08:00 - 22:00</p>
                    <h3>Layanan</h3>
                    <ul>
                        <li><i class="fas fa-check me-2"></i> Dine In</li>
                        <li><i class="fas fa-check me-2"></i> Take Away</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <div class="map-container">
                        <iframe
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.521260322283!2d106.8195613502864!3d-6.194741395493371!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69f5390917b759%3A0x6b45e839560a856!2sMonumen%20Nasional!5e0!3m2!1sid!2sid!4v1638179390843!5m2!1sid!2sid"
                            width="100%" height="100%" style="border:0; border-radius: 15px;" allowfullscreen=""
                            loading="lazy">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimoni Section -->
    <section class="py-5" id="testimoni-section">
        <div class="container">
            <h2 class="section-title">Apa Kata Pelanggan Kami</h2>

            <?php if (isLoggedIn()): ?>
                <!-- Form Tambah Testimoni -->
                <div class="form-testimoni">
                    <h4 class="text-center mb-4">Bagikan Pengalaman Anda</h4>
                    <form id="formTestimoni" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Rating Anda</label>
                            <div class="rating-input" id="ratingInput">
                                <i class="fas fa-star rating-star" data-rating="1"></i>
                                <i class="fas fa-star rating-star" data-rating="2"></i>
                                <i class="fas fa-star rating-star" data-rating="3"></i>
                                <i class="fas fa-star rating-star" data-rating="4"></i>
                                <i class="fas fa-star rating-star" data-rating="5"></i>
                            </div>
                            <input type="hidden" id="rating" name="rating" value="5">
                        </div>
                        <div class="mb-3">
                            <label for="komentar" class="form-label">Komentar Anda</label>
                            <textarea class="form-control" id="komentar" name="komentar" rows="4"
                                placeholder="Ceritakan pengalaman Anda..." required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="review_image" class="form-label">
                                <i class="fas fa-image me-2"></i>Upload Gambar (Opsional)
                            </label>
                            <input type="file" class="form-control" id="review_image" name="review_image"
                                accept="image/jpeg,image/jpg,image/png" onchange="previewImage(this)">
                            <small class="form-text text-muted">
                                Format: JPG, JPEG, PNG. Maksimal 2MB.
                            </small>
                            <div id="imagePreview" class="mt-3" style="display: none;">
                                <img id="previewImg" src="" alt="Preview"
                                    style="max-width: 300px; max-height: 300px; border-radius: 8px; border: 2px solid #ddd; object-fit: cover;">
                                <button type="button" class="btn btn-sm btn-danger mt-2" onclick="removeImage()">
                                    <i class="fas fa-times me-1"></i>Hapus Gambar
                                </button>
                            </div>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-submit-testimoni">
                                <i class="fas fa-paper-plane me-2"></i>Kirim Testimoni
                            </button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center max-width-700 mx-auto mb-5"
                    style="padding: 30px; border-radius: 15px;">
                    <i class="fas fa-lock fa-3x mb-3" style="color: var(--primary);"></i>
                    <h5 class="mb-3">Login Diperlukan</h5>
                    <p class="mb-3">Anda harus login terlebih dahulu untuk memberikan komentar dan testimoni.</p>
                    <a href="login.php?redirect=index.php#testimoni-section" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt me-2"></i>Login Sekarang
                    </a>
                </div>
            <?php endif; ?>

            <!-- Carousel Testimoni -->
            <?php if (!empty($testimoni_list)): ?>
                <div class="testimoni-carousel">
                    <div class="testimoni-wrapper" id="testimoniWrapper">
                        <?php foreach ($testimoni_list as $testimoni): ?>
                            <div class="testimoni-slide">
                                <div class="testimoni-card">
                                    <div class="testimoni-content">
                                        <?= htmlspecialchars($testimoni['komentar']) ?>
                                    </div>
                                    <?php if (!empty($testimoni['image_url'])): 
                                        // Handle JSON array (backward compatibility) atau string
                                        $image_url = $testimoni['image_url'];
                                        $decoded = json_decode($image_url, true);
                                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && !empty($decoded)) {
                                            // Ambil gambar pertama jika JSON array (backward compatibility)
                                            $image_url = $decoded[0];
                                        }
                                    ?>
                                        <div class="testimoni-image mt-3">
                                            <img src="<?= htmlspecialchars($image_url) ?>" 
                                                alt="Review Image" 
                                                class="testimoni-img"
                                                onclick="openImageModal('<?= htmlspecialchars($image_url) ?>')">
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($testimoni['admin_reply'])): ?>
                                        <div class="admin-reply mt-4">
                                            <div class="admin-reply-header">
                                                <i class="fas fa-shield-alt me-2" style="color: var(--accent);"></i>
                                                <strong>Balasan dari Admin</strong>
                                                <?php if (!empty($testimoni['replied_at'])): ?>
                                                    <small class="text-muted ms-2">
                                                        <?= date('d/m/Y H:i', strtotime($testimoni['replied_at'])) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="admin-reply-content">
                                                <?= nl2br(htmlspecialchars($testimoni['admin_reply'])) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="testimoni-author">
                                        <div class="author-name">
                                            <i class="fas fa-user-circle me-2"></i>
                                            <?= htmlspecialchars($testimoni['nama_pelanggan']) ?>
                                        </div>
                                        <div class="author-rating">
                                            <?php for ($i = 0; $i < $testimoni['rating']; $i++): ?>
                                                <i class="fas fa-star"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="carousel-controls">
                        <button class="carousel-btn" id="prevBtn">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="carousel-btn" id="nextBtn">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    <div class="carousel-indicators" id="indicators"></div>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-comments" style="font-size: 4em; color: #ddd;"></i>
                    <p class="text-muted mt-3">Belum ada testimoni. Jadilah yang pertama!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                    <p class="mb-0">&copy; 2025 Mie Goreng Kamu. Semua hak dilindungi.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <?php
                    $facebookUrl = getSetting('facebook_url', '');
                    $instagramUrl = getSetting('instagram_url', '');
                    $twitterUrl = getSetting('twitter_url', '');
                    $youtubeUrl = getSetting('youtube_url', '');
                    $tiktokUrl = getSetting('tiktok_url', '');
                    $hasSocialMedia = !empty($facebookUrl) || !empty($instagramUrl) || !empty($twitterUrl) || !empty($youtubeUrl) || !empty($tiktokUrl);
                    ?>
                    <?php if ($hasSocialMedia): ?>
                        <div class="social-links">
                            <span class="me-3" style="font-size: 0.9em; opacity: 0.8;">Ikuti kami:</span>
                            <?php if (!empty($facebookUrl)): ?>
                                <a href="<?= htmlspecialchars($facebookUrl) ?>" 
                                    target="_blank" rel="noopener noreferrer" 
                                    class="social-link me-3" title="Facebook">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($instagramUrl)): ?>
                                <a href="<?= htmlspecialchars($instagramUrl) ?>" 
                                    target="_blank" rel="noopener noreferrer" 
                                    class="social-link me-3" title="Instagram">
                                    <i class="fab fa-instagram"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($twitterUrl)): ?>
                                <a href="<?= htmlspecialchars($twitterUrl) ?>" 
                                    target="_blank" rel="noopener noreferrer" 
                                    class="social-link me-3" title="Twitter">
                                    <i class="fab fa-twitter"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($youtubeUrl)): ?>
                                <a href="<?= htmlspecialchars($youtubeUrl) ?>" 
                                    target="_blank" rel="noopener noreferrer" 
                                    class="social-link me-3" title="YouTube">
                                    <i class="fab fa-youtube"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($tiktokUrl)): ?>
                                <a href="<?= htmlspecialchars($tiktokUrl) ?>" 
                                    target="_blank" rel="noopener noreferrer" 
                                    class="social-link" title="TikTok">
                                    <i class="fab fa-tiktok"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </footer>

    <!-- WhatsApp Floating Button -->
    <?php if (getSetting('whatsapp_enabled', '1') == '1' && !empty(getSetting('whatsapp_number', ''))): ?>
        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', getSetting('whatsapp_number', '')) ?>?text=<?= urlencode(getSetting('whatsapp_message', 'Halo, saya ingin bertanya tentang menu dan layanan')) ?>" 
            target="_blank" rel="noopener noreferrer"
            class="whatsapp-float" 
            title="Chat via WhatsApp">
            <i class="fab fa-whatsapp"></i>
            <span class="whatsapp-tooltip">Chat dengan kami</span>
        </a>
    <?php endif; ?>

    <!-- Back to Top Button -->
    <button id="backToTop" class="back-to-top" title="Kembali ke atas">
        <i class="fas fa-arrow-up"></i>
        <span class="back-to-top-tooltip">Kembali ke atas</span>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="animations.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Rating System
        const ratingStars = document.querySelectorAll('.rating-star');
        const ratingInput = document.getElementById('rating');

        ratingStars.forEach(star => {
            star.addEventListener('click', function () {
                const rating = this.getAttribute('data-rating');
                ratingInput.value = rating;

                ratingStars.forEach(s => s.classList.remove('active'));
                for (let i = 0; i < rating; i++) {
                    ratingStars[i].classList.add('active');
                }
            });
        });

        // Set default rating to 5
        ratingStars.forEach(s => s.classList.add('active'));

        // Image Preview Function
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            const file = input.files[0];

            if (file) {
                // Validasi ukuran file (2MB = 2 * 1024 * 1024 bytes)
                if (file.size > 2 * 1024 * 1024) {
                    Swal.fire({
                        icon: 'error',
                        title: 'File Terlalu Besar',
                        text: 'Ukuran file maksimal 2MB. Silakan pilih file lain.',
                        confirmButtonColor: '#7B241C'
                    });
                    input.value = '';
                    preview.style.display = 'none';
                    return;
                }

                // Validasi tipe file
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                if (!validTypes.includes(file.type)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Format Tidak Valid',
                        text: 'Hanya file JPG, JPEG, dan PNG yang diizinkan.',
                        confirmButtonColor: '#7B241C'
                    });
                    input.value = '';
                    preview.style.display = 'none';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        }

        // Remove Image Function
        function removeImage() {
            const input = document.getElementById('review_image');
            const preview = document.getElementById('imagePreview');
            input.value = '';
            preview.style.display = 'none';
        }

        // Form Submit
        document.getElementById('formTestimoni')?.addEventListener('submit', async function (e) {
            e.preventDefault();

            const formData = new FormData(this);

            try {
                const response = await fetch('testimoni_handler.php', {
                    method: 'POST',
                    body: formData
                });

                // Cek apakah response valid
                if (!response.ok) {
                    throw new Error('HTTP error! status: ' + response.status);
                }

                const text = await response.text();
                let result;
                try {
                    result = JSON.parse(text);
                } catch (e) {
                    console.error('Invalid JSON response:', text);
                    throw new Error('Response tidak valid dari server');
                }

                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: result.message,
                        confirmButtonColor: '#7B241C'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    // Jika perlu redirect ke login
                    if (result.redirect) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Login Diperlukan',
                            text: result.message,
                            confirmButtonColor: '#7B241C',
                            confirmButtonText: 'Login Sekarang'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = result.redirect;
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: result.message,
                            confirmButtonColor: '#7B241C'
                        });
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Terjadi kesalahan sistem: ' + (error.message || 'Tidak dapat memproses request'),
                    confirmButtonColor: '#7B241C'
                });
            }
        });

        // Carousel Functionality
        const wrapper = document.getElementById('testimoniWrapper');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const indicatorsContainer = document.getElementById('indicators');

        if (wrapper) {
            const slides = wrapper.querySelectorAll('.testimoni-slide');
            let currentIndex = 0;

            // Create indicators
            slides.forEach((_, index) => {
                const dot = document.createElement('div');
                dot.classList.add('indicator-dot');
                if (index === 0) dot.classList.add('active');
                dot.addEventListener('click', () => goToSlide(index));
                indicatorsContainer.appendChild(dot);
            });

            const indicators = document.querySelectorAll('.indicator-dot');

            function updateCarousel() {
                wrapper.style.transform = `translateX(-${currentIndex * 100}%)`;
                indicators.forEach((dot, index) => {
                    dot.classList.toggle('active', index === currentIndex);
                });
            }

            function goToSlide(index) {
                currentIndex = index;
                updateCarousel();
            }

            function nextSlide() {
                currentIndex = (currentIndex + 1) % slides.length;
                updateCarousel();
            }

            function prevSlide() {
                currentIndex = (currentIndex - 1 + slides.length) % slides.length;
                updateCarousel();
            }

            nextBtn.addEventListener('click', nextSlide);
            prevBtn.addEventListener('click', prevSlide);

            // Auto slide every 5 seconds
            setInterval(nextSlide, 5000);

            // Keyboard navigation
            document.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowLeft') prevSlide();
                if (e.key === 'ArrowRight') nextSlide();
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            const navBeranda = document.getElementById('nav-beranda');
            const navMenu = document.getElementById('nav-menu');
            const navTestimoni = document.getElementById('nav-testimoni');

            // Set beranda active by default
            navBeranda.classList.add('active');

            // Handle click pada nav links
            navBeranda.addEventListener('click', function () {
                removeAllActive();
                this.classList.add('active');
            });

            navMenu.addEventListener('click', function () {
                removeAllActive();
                this.classList.add('active');
            });

            navTestimoni.addEventListener('click', function () {
                removeAllActive();
                this.classList.add('active');
            });

            // Function untuk remove semua active class
            function removeAllActive() {
                navBeranda.classList.remove('active');
                navMenu.classList.remove('active');
                navTestimoni.classList.remove('active');
            }

            // Detect scroll position untuk set active berdasarkan section yang terlihat
            window.addEventListener('scroll', function () {
                const menuSection = document.getElementById('menu-section');
                const testimoniSection = document.getElementById('testimoni-section');

                if (menuSection && testimoniSection) {
                    const scrollPos = window.scrollY + 100; // offset untuk navbar

                    const menuTop = menuSection.offsetTop;
                    const testimoniTop = testimoniSection.offsetTop;

                    if (scrollPos >= testimoniTop) {
                        removeAllActive();
                        navTestimoni.classList.add('active');
                    } else if (scrollPos >= menuTop) {
                        removeAllActive();
                        navMenu.classList.add('active');
                    } else {
                        removeAllActive();
                        navBeranda.classList.add('active');
                    }
                }
            });
        });

        // Handle logout dengan konfirmasi - versi sederhana dan reliable
        document.addEventListener('DOMContentLoaded', function () {
            const logoutLink = document.getElementById('logoutLink');
            if (logoutLink) {
                logoutLink.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const logoutUrl = this.getAttribute('href');

                    // Cek apakah SweetAlert2 tersedia
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Yakin ingin logout?',
                            text: 'Anda akan keluar dari akun Anda',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#dc3545',
                            cancelButtonColor: '#6c757d',
                            confirmButtonText: 'Ya, Logout',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = logoutUrl;
                            }
                        });
                    } else {
                        // Fallback jika SweetAlert2 tidak tersedia
                        if (confirm('Yakin ingin logout?')) {
                            window.location.href = logoutUrl;
                        }
                    }
                    return false;
                });
            }
        });

        // Menu Search and Filter
        document.addEventListener('DOMContentLoaded', function() {
            const menuSearch = document.getElementById('menuSearch');
            const menuKategoriFilter = document.getElementById('menuKategoriFilter');
            const menuPriceFilter = document.getElementById('menuPriceFilter');
            const menuGrid = document.getElementById('menuGrid');
            const menuCount = document.getElementById('menuCount');
            const menuCards = menuGrid ? Array.from(menuGrid.querySelectorAll('.menu-card')) : [];

            function filterMenus() {
                const searchTerm = (menuSearch?.value || '').toLowerCase();
                const kategoriFilter = menuKategoriFilter?.value || '';
                const priceFilter = menuPriceFilter?.value || '';

                let visibleCount = 0;

                menuCards.forEach(card => {
                    const menuName = (card.querySelector('.menu-card-body h5')?.textContent || '').toLowerCase();
                    const menuDeskripsi = (card.querySelector('.menu-card-body p')?.textContent || '').toLowerCase();
                    const menuKategori = (card.querySelector('.menu-category')?.textContent || '').trim().toLowerCase();
                    const menuPriceText = card.querySelector('.menu-price')?.textContent || '';
                    // Parse harga dengan lebih robust - hapus semua karakter non-digit dan ambil angka
                    const menuPrice = parseInt(menuPriceText.replace(/[^0-9]/g, '')) || 0;

                    // Search filter
                    const matchesSearch = !searchTerm || 
                        menuName.includes(searchTerm) || 
                        menuDeskripsi.includes(searchTerm);

                    // Kategori filter - Logic untuk Makanan dan Minuman
                    let matchesKategori = true;
                    if (kategoriFilter) {
                        // Kata kunci untuk minuman
                        const minumanKeywords = ['minuman', 'es', 'jus', 'teh', 'kopi', 'soda', 'air', 'drink', 'beverage', 'soft drink'];
                        const isMinuman = minumanKeywords.some(keyword => 
                            menuKategori.includes(keyword) || 
                            menuName.includes(keyword) || 
                            menuDeskripsi.includes(keyword)
                        );
                        
                        if (kategoriFilter === 'Minuman') {
                            matchesKategori = isMinuman;
                        } else if (kategoriFilter === 'Makanan') {
                            matchesKategori = !isMinuman;
                        }
                    }

                    // Price filter - Pastikan bekerja untuk semua kategori termasuk minuman
                    // Filter harga harus independen dari filter kategori
                    let matchesPrice = true;
                    if (priceFilter) {
                        const priceParts = priceFilter.split('-');
                        const min = parseInt(priceParts[0]) || 0;
                        const max = parseInt(priceParts[1]) || 0;
                        
                        // Jika max adalah 999999 atau lebih besar, berarti range "harga+", jadi hanya cek min
                        if (max >= 999999) {
                            matchesPrice = menuPrice >= min;
                        } else {
                            // Range normal: harga harus antara min dan max (inklusif)
                            matchesPrice = menuPrice >= min && menuPrice <= max;
                        }
                    }

                    // Gabungkan semua filter: search, kategori, dan harga
                    // Filter harga bekerja untuk semua kategori (makanan dan minuman)
                    // Jika kategori filter kosong, semua kategori akan ditampilkan jika harganya sesuai
                    if (matchesSearch && matchesKategori && matchesPrice) {
                        card.classList.remove('hidden');
                        visibleCount++;
                    } else {
                        card.classList.add('hidden');
                    }
                });

                if (menuCount) {
                    menuCount.textContent = `${visibleCount} menu ditemukan`;
                }
            }

            if (menuSearch) {
                menuSearch.addEventListener('input', filterMenus);
            }
            if (menuKategoriFilter) {
                menuKategoriFilter.addEventListener('change', filterMenus);
            }
            if (menuPriceFilter) {
                menuPriceFilter.addEventListener('change', filterMenus);
            }

            // Reset filter function
            window.resetMenuFilter = function() {
                if (menuSearch) menuSearch.value = '';
                if (menuKategoriFilter) menuKategoriFilter.value = '';
                if (menuPriceFilter) menuPriceFilter.value = '';
                filterMenus();
            };

            // Initial count
            if (menuCount && menuCards.length > 0) {
                menuCount.textContent = `${menuCards.length} menu ditemukan`;
            }
        });

        // Back to Top Button
        document.addEventListener('DOMContentLoaded', function() {
            const backToTopBtn = document.getElementById('backToTop');
            
            if (backToTopBtn) {
                // Show/hide button based on scroll position
                window.addEventListener('scroll', function() {
                    if (window.pageYOffset > 300) {
                        backToTopBtn.classList.add('show');
                    } else {
                        backToTopBtn.classList.remove('show');
                    }
                });

                // Scroll to top when clicked
                backToTopBtn.addEventListener('click', function() {
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                });
            }
        });
    </script>

    <!-- Image Modal -->
    <div id="imageModal" class="image-modal">
        <div class="image-modal-content">
            <span class="image-modal-close" onclick="closeImageModal()">&times;</span>
            <button class="image-gallery-nav prev" onclick="prevImage()" id="prevImageBtn" style="display: none;">
                <i class="fas fa-chevron-left"></i>
            </button>
            <img id="modalImage" src="" alt="Review Image">
            <button class="image-gallery-nav next" onclick="nextImage()" id="nextImageBtn" style="display: none;">
                <i class="fas fa-chevron-right"></i>
            </button>
            <div class="image-gallery-counter" id="imageCounter" style="display: none;"></div>
        </div>
    </div>

    <script>
        // Image Gallery Variables
        let currentImageIndex = 0;
        let imageGallery = [];

        // Open Single Image Modal
        function openImageModal(imageSrc) {
            imageGallery = [imageSrc];
            currentImageIndex = 0;
            showImageModal();
        }

        // Open Image Gallery
        function openImageGallery(images) {
            imageGallery = images;
            currentImageIndex = 0;
            showImageModal();
        }

        // Show Image Modal
        function showImageModal() {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            const prevBtn = document.getElementById('prevImageBtn');
            const nextBtn = document.getElementById('nextImageBtn');
            const counter = document.getElementById('imageCounter');

            if (imageGallery.length > 0) {
                modalImg.src = imageGallery[currentImageIndex];
                modal.classList.add('active');

                // Show/hide navigation buttons
                if (imageGallery.length > 1) {
                    prevBtn.style.display = 'block';
                    nextBtn.style.display = 'block';
                    counter.style.display = 'block';
                    counter.textContent = `${currentImageIndex + 1} / ${imageGallery.length}`;
                } else {
                    prevBtn.style.display = 'none';
                    nextBtn.style.display = 'none';
                    counter.style.display = 'none';
                }
            }
        }

        // Close Image Modal
        function closeImageModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.remove('active');
        }

        // Previous Image
        function prevImage() {
            if (imageGallery.length > 1) {
                currentImageIndex = (currentImageIndex - 1 + imageGallery.length) % imageGallery.length;
                document.getElementById('modalImage').src = imageGallery[currentImageIndex];
                document.getElementById('imageCounter').textContent = `${currentImageIndex + 1} / ${imageGallery.length}`;
            }
        }

        // Next Image
        function nextImage() {
            if (imageGallery.length > 1) {
                currentImageIndex = (currentImageIndex + 1) % imageGallery.length;
                document.getElementById('modalImage').src = imageGallery[currentImageIndex];
                document.getElementById('imageCounter').textContent = `${currentImageIndex + 1} / ${imageGallery.length}`;
            }
        }

        // Close modal when clicking outside
        document.getElementById('imageModal')?.addEventListener('click', function (e) {
            if (e.target === this) {
                closeImageModal();
            }
        });

        // Keyboard navigation
        document.addEventListener('keydown', function (e) {
            const modal = document.getElementById('imageModal');
            if (modal.classList.contains('active')) {
                if (e.key === 'Escape') {
                    closeImageModal();
                } else if (e.key === 'ArrowLeft') {
                    prevImage();
                } else if (e.key === 'ArrowRight') {
                    nextImage();
                }
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="animations.js"></script>
</body>

</html>