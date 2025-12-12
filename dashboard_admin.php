<?php
/**
 * Dashboard Admin - Redirect ke Admin Panel Baru
 * File ini di-redirect ke admin panel baru yang lebih lengkap
 */
include 'auth.php';
checkRole('admin');

// Redirect ke admin panel baru
header('Location: admin/index.php');
exit;

$db = new Database();
$conn = $db->getConnection();

// ============================================
// CEK KOLOM DATABASE UNTUK KOMPATIBILITAS
// ============================================
try {
    $stmt = $conn->query("SHOW COLUMNS FROM transaksi");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $hasStatusTransaksi = in_array('status_transaksi', $columns);
    $hasCreatedAt = in_array('created_at', $columns);
    $hasJamDibuat = in_array('jam_dibuat', $columns);
    $hasGrandTotal = in_array('grand_total', $columns);
    $hasKodeTransaksi = in_array('kode_transaksi', $columns);
    $hasMejaId = in_array('meja_id', $columns);
    $hasUserKasir = in_array('user_kasir', $columns);
    $hasUserId = in_array('user_id', $columns);
    
    // Build status condition untuk transaksi selesai (done/selesai)
    $statusCondition = $hasStatusTransaksi 
        ? "(t.status_transaksi = 'done' OR t.status = 'selesai')"
        : "(t.status = 'selesai' OR t.status = 'done')";
    
    // Build date column
    $dateCol = $hasCreatedAt ? 'created_at' : ($hasJamDibuat ? 'jam_dibuat' : 'created_at');
    
    // Build total column
    $totalCol = $hasGrandTotal ? 'grand_total' : 'total_harga';
    
} catch (PDOException $e) {
    error_log("Error checking columns: " . $e->getMessage());
    // Default values
    $hasStatusTransaksi = false;
    $dateCol = 'created_at';
    $totalCol = 'total_harga';
    $statusCondition = "(t.status = 'selesai' OR t.status = 'done')";
}

// ============================================
// STATISTIK PENDAPATAN
// ============================================

// Data Hari Ini
try {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as jumlah_transaksi,
            COALESCE(SUM(t.{$totalCol}), SUM(t.total_harga), 0) as total_pendapatan
        FROM transaksi t
        WHERE {$statusCondition} AND DATE(t.{$dateCol}) = CURDATE()
    ");
    $stmt->execute();
    $hari_ini = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$hari_ini) {
        $hari_ini = ['jumlah_transaksi' => 0, 'total_pendapatan' => 0];
    }
} catch (PDOException $e) {
    error_log("Error loading hari ini: " . $e->getMessage());
    $hari_ini = ['jumlah_transaksi' => 0, 'total_pendapatan' => 0];
}

// Data Bulan Ini
try {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as jumlah_transaksi,
            COALESCE(SUM(t.{$totalCol}), SUM(t.total_harga), 0) as total_pendapatan
        FROM transaksi t
        WHERE {$statusCondition} 
          AND YEAR(t.{$dateCol}) = YEAR(CURDATE()) 
          AND MONTH(t.{$dateCol}) = MONTH(CURDATE())
    ");
    $stmt->execute();
    $bulan_ini = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$bulan_ini) {
        $bulan_ini = ['jumlah_transaksi' => 0, 'total_pendapatan' => 0];
    }
} catch (PDOException $e) {
    error_log("Error loading bulan ini: " . $e->getMessage());
    $bulan_ini = ['jumlah_transaksi' => 0, 'total_pendapatan' => 0];
}

// Total Semua Waktu
try {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_transaksi,
            COALESCE(SUM(t.{$totalCol}), SUM(t.total_harga), 0) as total_pendapatan
        FROM transaksi t
        WHERE {$statusCondition}
    ");
    $stmt->execute();
    $total_all = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$total_all) {
        $total_all = ['total_transaksi' => 0, 'total_pendapatan' => 0];
    }
} catch (PDOException $e) {
    error_log("Error loading total all: " . $e->getMessage());
    $total_all = ['total_transaksi' => 0, 'total_pendapatan' => 0];
}

// Pengeluaran hari ini
try {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(nominal), 0) as total_pengeluaran FROM pengeluaran WHERE DATE(tanggal) = CURDATE()");
    $stmt->execute();
    $pengeluaran_hari_ini = $stmt->fetchColumn() ?? 0;
} catch (PDOException $e) {
    $pengeluaran_hari_ini = 0;
}

// Profit hari ini
$profit_hari_ini = $hari_ini['total_pendapatan'] - $pengeluaran_hari_ini;

// ============================================
// STATISTIK USER
// ============================================
try {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_user,
            COUNT(CASE WHEN role = 'pelanggan' THEN 1 END) as pelanggan,
            COUNT(CASE WHEN role = 'admin' THEN 1 END) as admin,
            COUNT(CASE WHEN role = 'kasir' THEN 1 END) as kasir,
            COUNT(CASE WHEN role = 'dapur' THEN 1 END) as dapur
        FROM users
    ");
    $stmt->execute();
    $user_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user_stats) {
        $user_stats = ['total_user' => 0, 'pelanggan' => 0, 'admin' => 0, 'kasir' => 0, 'dapur' => 0];
    }
} catch (PDOException $e) {
    error_log("Error loading user stats: " . $e->getMessage());
    $user_stats = ['total_user' => 0, 'pelanggan' => 0, 'admin' => 0, 'kasir' => 0, 'dapur' => 0];
}

// ============================================
// STATISTIK MENU
// ============================================
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total_menu FROM menu WHERE status = 'aktif'");
    $stmt->execute();
    $menu_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$menu_stats) {
        $menu_stats = ['total_menu' => 0];
    }
} catch (PDOException $e) {
    $menu_stats = ['total_menu' => 0];
}

// ============================================
// STATISTIK MEJA
// ============================================
try {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_meja,
            COUNT(CASE WHEN status IN ('available', 'tersedia') THEN 1 END) as tersedia,
            COUNT(CASE WHEN status IN ('occupied', 'terpakai', 'dipesan') THEN 1 END) as terpakai,
            COUNT(CASE WHEN status = 'reserved' THEN 1 END) as reserved,
            COUNT(CASE WHEN status = 'cleaning' THEN 1 END) as cleaning
        FROM meja
    ");
    $stmt->execute();
    $meja_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$meja_stats) {
        $meja_stats = ['total_meja' => 0, 'tersedia' => 0, 'terpakai' => 0, 'reserved' => 0, 'cleaning' => 0];
    }
} catch (PDOException $e) {
    $meja_stats = ['total_meja' => 0, 'tersedia' => 0, 'terpakai' => 0, 'reserved' => 0, 'cleaning' => 0];
}

// ============================================
// MENU TERLARIS
// ============================================
$hasTransaksiItems = false;
try {
    $stmt = $conn->query("SHOW TABLES LIKE 'transaksi_items'");
    $hasTransaksiItems = ($stmt->rowCount() > 0);
} catch (PDOException $e) {
    $hasTransaksiItems = false;
}

$menu_terlaris = [];
try {
    if ($hasTransaksiItems) {
        // Sistem baru: gunakan transaksi_items
        $stmt = $conn->prepare("
            SELECT 
                m.nama_menu, 
                COUNT(ti.id) as terjual, 
                SUM(ti.subtotal) as total_pendapatan
            FROM menu m
            JOIN transaksi_items ti ON m.id = ti.menu_id
            JOIN transaksi t ON ti.transaksi_id = t.id
            WHERE {$statusCondition}
            GROUP BY m.id, m.nama_menu
            ORDER BY terjual DESC 
            LIMIT 7
        ");
    } else {
        // Sistem lama: gunakan detail_transaksi
        $stmt = $conn->prepare("
            SELECT 
                m.nama_menu, 
                COUNT(dt.id) as terjual, 
                SUM(dt.subtotal) as total_pendapatan
            FROM menu m
            JOIN detail_transaksi dt ON m.id = dt.menu_id
            JOIN transaksi t ON dt.transaksi_id = t.id
            WHERE {$statusCondition}
            GROUP BY m.id, m.nama_menu
            ORDER BY terjual DESC 
            LIMIT 7
        ");
    }
    $stmt->execute();
    $menu_terlaris = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error loading menu terlaris: " . $e->getMessage());
    $menu_terlaris = [];
}

// ============================================
// TRANSAKSI TERBARU (DARI SISTEM KASIR)
// ============================================
$transaksi_terbaru = [];
try {
    // Build SELECT untuk kode/invoice
    if ($hasKodeTransaksi) {
        $kodeSelect = "COALESCE(t.kode_transaksi, CONCAT('ORD-', t.id)) as invoice_no";
    } else {
        $kodeSelect = "CONCAT('INV-', t.id) as invoice_no";
    }
    
    // Build JOIN untuk meja
    if ($hasMejaId) {
        $mejaJoin = "LEFT JOIN meja m ON t.meja_id = m.id";
        $mejaSelect = "COALESCE(m.nomor_meja, t.nomor_meja, '-') as nomor_meja";
    } else {
        $mejaJoin = "";
        $mejaSelect = "COALESCE(t.nomor_meja, '-') as nomor_meja";
    }
    
    // Build JOIN untuk user (kasir)
    if ($hasUserKasir) {
        $userJoin = "LEFT JOIN users u ON t.user_kasir = u.id";
        $userSelect = "COALESCE(u.nama, 'Guest') as nama_pelanggan";
    } elseif ($hasUserId) {
        $userJoin = "LEFT JOIN users u ON t.user_id = u.id";
        $userSelect = "COALESCE(u.nama, 'Guest') as nama_pelanggan";
    } else {
        $userJoin = "";
        $userSelect = "'Guest' as nama_pelanggan";
    }
    
    // Build status column
    $statusCol = $hasStatusTransaksi ? 'status_transaksi' : 'status';
    
    // Build created_at column
    $createdCol = $hasCreatedAt ? 'created_at' : ($hasJamDibuat ? 'jam_dibuat' : 'NOW()');
    
    // Build jenis_transaksi
    $jenisSelect = "COALESCE(t.jenis_transaksi, 'Dine In') as jenis_transaksi";
    
    // Ambil semua transaksi (prioritas yang sudah done/billing)
    $stmt = $conn->prepare("
        SELECT 
            t.id, 
            {$kodeSelect},
            {$userSelect},
            {$mejaSelect},
            {$jenisSelect},
            COALESCE(t.grand_total, t.total_harga, 0) as grand_total,
            COALESCE(t.{$statusCol}, t.status, 'new') as status,
            {$createdCol} as created_at
        FROM transaksi t
        {$userJoin}
        {$mejaJoin}
        WHERE (t.{$statusCol} IN ('done', 'selesai', 'billing', 'served', 'ready', 'cooking', 'waiting', 'new', 'pending', 'diproses', 'siap')
           OR t.status IN ('done', 'selesai', 'billing', 'served', 'ready', 'cooking', 'waiting', 'new', 'pending', 'diproses', 'siap'))
        ORDER BY 
            CASE 
                WHEN t.{$statusCol} IN ('done', 'selesai', 'billing') OR t.status IN ('done', 'selesai', 'billing') THEN 1
                ELSE 2
            END,
            {$createdCol} DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $transaksi_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error loading transaksi terbaru: " . $e->getMessage());
    $transaksi_terbaru = [];
}

// ============================================
// TRANSAKSI PENDING
// ============================================
try {
    if ($hasStatusTransaksi) {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as pending_count
            FROM transaksi t
            WHERE t.status_transaksi NOT IN ('done', 'selesai')
              AND t.status_transaksi IN ('new', 'waiting', 'cooking', 'ready', 'served', 'billing')
        ");
    } else {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as pending_count
            FROM transaksi t
            WHERE t.status IN ('pending', 'diproses', 'siap')
              AND t.status NOT IN ('done', 'selesai')
        ");
    }
    $stmt->execute();
    $pending_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pending_stats) {
        $pending_stats = ['pending_count' => 0];
    }
} catch (PDOException $e) {
    $pending_stats = ['pending_count' => 0];
}

// ============================================
// STOK RENDAH
// ============================================
$stok_rendah = [];
try {
    $stmt = $conn->prepare("
        SELECT nama_bahan, stok_tersedia, satuan
        FROM bahan_baku
        WHERE stok_tersedia < 10 AND stok_tersedia > 0
        ORDER BY stok_tersedia ASC 
        LIMIT 10
    ");
    $stmt->execute();
    $stok_rendah = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stok_rendah = [];
}

// ============================================
// GRAFIK PENDAPATAN 7 HARI TERAKHIR
// ============================================
$grafik = [];
try {
    $stmt = $conn->prepare("
        SELECT 
            DATE(t.{$dateCol}) as tanggal, 
            COALESCE(SUM(t.{$totalCol}), SUM(t.total_harga), 0) as pendapatan
        FROM transaksi t
        WHERE {$statusCondition} 
          AND t.{$dateCol} >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(t.{$dateCol})
        ORDER BY tanggal
    ");
    $stmt->execute();
    $grafik = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error loading grafik: " . $e->getMessage());
    $grafik = [];
}

// Buat label 7 hari terakhir
$labels = [];
$data_pendapatan = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('d M', strtotime($date));
    $found = false;
    foreach ($grafik as $g) {
        if ($g['tanggal'] == $date) {
            $data_pendapatan[] = (int) $g['pendapatan'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $data_pendapatan[] = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Mie Goreng Kamu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #7B241C;
            --accent: #D4AF37;
            --light: #FAF9F6;
            --dark: #1C1C1C;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: var(--dark);
            min-height: 100vh;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Playfair Display', serif;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 250px;
            background: var(--dark);
            color: white;
            padding: 20px 0;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-brand {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .sidebar-brand h4 {
            color: white;
            margin: 0;
            font-size: 1.5rem;
        }

        .text-accent {
            color: var(--accent) !important;
        }

        .nav {
            list-style: none;
            padding: 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .nav-link:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: var(--accent);
        }

        .nav-link.active {
            background: rgba(212, 175, 55, 0.2);
            color: var(--accent);
            border-left-color: var(--accent);
        }

        .nav-link i {
            width: 20px;
            margin-right: 10px;
        }

        .content {
            margin-left: 250px;
            padding: 30px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .page-subtitle {
            color: #666;
            font-size: 1.1rem;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.2);
        }

        .stat-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .stat-card .icon.primary {
            background: rgba(123, 36, 28, 0.1);
            color: var(--primary);
        }

        .stat-card .icon.success {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }

        .stat-card .icon.info {
            background: rgba(23, 162, 184, 0.1);
            color: var(--info);
        }

        .stat-card .icon.warning {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 0.95rem;
            font-weight: 500;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .card-header {
            background: var(--primary);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 15px 20px;
            font-weight: 600;
        }

        .card-body {
            padding: 20px;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            color: var(--dark);
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 8px 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .list-group-item {
            border: none;
            border-bottom: 1px solid #eee;
            padding: 15px 0;
        }

        .list-group-item:last-child {
            border-bottom: none;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }

            .content {
                margin-left: 0;
                padding: 20px;
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card, .card {
            animation: fadeIn 0.5s ease;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h4><i class="fas fa-utensils text-accent"></i> Mie Goreng <span class="text-accent">Kamu</span></h4>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard_admin.php">
                    <i class="fas fa-home"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="menu_list.php">
                    <i class="fas fa-utensils"></i><span>Menu</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="transaksi.php">
                    <i class="fas fa-shopping-cart"></i><span>Transaksi</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="table_management.php">
                    <i class="fas fa-credit-card"></i><span>Proses Pembayaran</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="metode_pembayaran.php">
                    <i class="fas fa-credit-card"></i><span>Metode Pembayaran</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="stok.php">
                    <i class="fas fa-box"></i><span>Stok</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="user.php">
                    <i class="fas fa-users"></i><span>Pengguna</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="laporan_keuangan.php">
                    <i class="fas fa-chart-bar"></i><span>Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i><span>Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="page-title">Dashboard Admin</h1>
                    <p class="page-subtitle">Selamat datang kembali, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>!</p>
                </div>
                <div class="text-end">
                    <div class="text-muted small"><?= date('l, d F Y') ?></div>
                    <div class="text-muted small"><i class="fas fa-clock me-1"></i><?= date('H:i') ?></div>
                </div>
            </div>
        </div>

        <!-- Statistik Cards - Row 1 -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="icon primary">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="stat-number">Rp <?= number_format($hari_ini['total_pendapatan'], 0, ',', '.') ?></div>
                    <div class="stat-label">Pendapatan Hari Ini</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="icon success">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number">Rp <?= number_format($bulan_ini['total_pendapatan'], 0, ',', '.') ?></div>
                    <div class="stat-label">Pendapatan Bulan Ini</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="icon info">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div class="stat-number"><?= $hari_ini['jumlah_transaksi'] ?></div>
                    <div class="stat-label">Transaksi Hari Ini</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="icon warning">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div class="stat-number"><?= $pending_stats['pending_count'] ?></div>
                    <div class="stat-label">Transaksi Pending</div>
                </div>
            </div>
        </div>

        <!-- Statistik Cards - Row 2 -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="icon success">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?= $user_stats['total_user'] ?></div>
                    <div class="stat-label">Total Pengguna</div>
                    <small class="text-muted"><?= $user_stats['pelanggan'] ?> pelanggan, <?= $user_stats['kasir'] ?> kasir</small>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="icon info">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <div class="stat-number"><?= $menu_stats['total_menu'] ?></div>
                    <div class="stat-label">Menu Aktif</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="icon primary">
                        <i class="fas fa-chair"></i>
                    </div>
                    <div class="stat-number"><?= $meja_stats['total_meja'] ?></div>
                    <div class="stat-label">Total Meja</div>
                    <small class="text-muted"><?= ($meja_stats['tersedia'] ?? 0) ?> tersedia, <?= ($meja_stats['terpakai'] ?? 0) ?> terpakai</small>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="icon success">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">Rp <?= number_format($total_all['total_pendapatan'], 0, ',', '.') ?></div>
                    <div class="stat-label">Total Pendapatan</div>
                </div>
            </div>
        </div>

        <!-- Charts and Lists -->
        <div class="row g-4">
            <!-- Grafik Pendapatan -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Pendapatan 7 Hari Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="pendapatanChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Menu Terlaris -->
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-fire me-2"></i>Menu Terlaris</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($menu_terlaris)): ?>
                            <ol class="list-group list-group-numbered">
                                <?php foreach ($menu_terlaris as $i => $m): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-start">
                                        <div class="ms-2 me-auto">
                                            <div class="fw-bold"><?= htmlspecialchars($m['nama_menu']) ?></div>
                                            <small class="text-muted">Rp <?= number_format($m['total_pendapatan'], 0, ',', '.') ?></small>
                                        </div>
                                        <span class="badge bg-primary rounded-pill"><?= $m['terjual'] ?>x</span>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">Belum ada data menu terlaris</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaksi Terbaru and Stok -->
        <div class="row g-4 mt-2">
            <!-- Transaksi Terbaru -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Transaksi Terbaru</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Pelanggan</th>
                                        <th>Meja</th>
                                        <th>Jenis</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($transaksi_terbaru)): ?>
                                        <?php foreach ($transaksi_terbaru as $t): ?>
                                            <tr>
                                                <td><strong>#<?= htmlspecialchars($t['invoice_no'] ?? 'INV-' . $t['id']) ?></strong></td>
                                                <td><?= htmlspecialchars($t['nama_pelanggan'] ?? $t['nama'] ?? 'Guest') ?></td>
                                                <td><?= !empty($t['nomor_meja']) && $t['nomor_meja'] !== '-' ? htmlspecialchars($t['nomor_meja']) : '-' ?></td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?= ucwords(str_replace('_', ' ', $t['jenis_transaksi'] ?? 'Dine In')) ?>
                                                    </span>
                                                </td>
                                                <td><strong>Rp <?= number_format($t['grand_total'] ?? 0, 0, ',', '.') ?></strong></td>
                                                <td>
                                                    <?php
                                                    $status = $t['status'] ?? 'new';
                                                    $statusMap = [
                                                        'new' => ['label' => 'Baru', 'class' => 'bg-secondary'],
                                                        'waiting' => ['label' => 'Menunggu', 'class' => 'bg-warning'],
                                                        'pending' => ['label' => 'Pending', 'class' => 'bg-warning'],
                                                        'cooking' => ['label' => 'Memasak', 'class' => 'bg-info'],
                                                        'diproses' => ['label' => 'Diproses', 'class' => 'bg-info'],
                                                        'ready' => ['label' => 'Siap', 'class' => 'bg-primary'],
                                                        'siap' => ['label' => 'Siap', 'class' => 'bg-primary'],
                                                        'served' => ['label' => 'Disajikan', 'class' => 'bg-primary'],
                                                        'billing' => ['label' => 'Billing', 'class' => 'bg-warning'],
                                                        'done' => ['label' => 'Selesai', 'class' => 'bg-success'],
                                                        'selesai' => ['label' => 'Selesai', 'class' => 'bg-success'],
                                                        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-danger']
                                                    ];
                                                    $statusInfo = $statusMap[$status] ?? ['label' => ucfirst($status), 'class' => 'bg-secondary'];
                                                    ?>
                                                    <span class="badge <?= $statusInfo['class'] ?>">
                                                        <?= $statusInfo['label'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $dateStr = $t['created_at'] ?? $t['jam_dibuat'] ?? 'now';
                                                    try {
                                                        $date = new DateTime($dateStr);
                                                        echo $date->format('d/m') . '<br>' . $date->format('H:i');
                                                    } catch (Exception $e) {
                                                        echo date('d/m H:i', strtotime($dateStr));
                                                    }
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">Belum ada transaksi</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stok Rendah & Quick Actions -->
            <div class="col-lg-4">
                <?php if (!empty($stok_rendah)): ?>
                    <div class="card border-warning mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Stok Rendah!</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <?php foreach ($stok_rendah as $s): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?= htmlspecialchars($s['nama_bahan']) ?></strong>
                                            <br><small class="text-muted"><?= $s['stok_tersedia'] ?> <?= htmlspecialchars($s['satuan']) ?></small>
                                        </div>
                                        <span class="badge bg-warning text-dark">Low</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="table_management.php" class="btn btn-outline-primary">
                                <i class="fas fa-credit-card me-2"></i>Proses Pembayaran
                            </a>
                            <a href="menu_list.php" class="btn btn-outline-primary">
                                <i class="fas fa-utensils me-2"></i>Kelola Menu
                            </a>
                            <a href="transaksi.php" class="btn btn-outline-primary">
                                <i class="fas fa-list me-2"></i>Lihat Transaksi
                            </a>
                            <a href="stok.php" class="btn btn-outline-primary">
                                <i class="fas fa-box me-2"></i>Kelola Stok
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Chart Pendapatan
        const ctx = document.getElementById('pendapatanChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($labels) ?>,
                    datasets: [{
                        label: 'Pendapatan (Rp)',
                        data: <?= json_encode($data_pendapatan) ?>,
                        borderColor: '#7B241C',
                        backgroundColor: 'rgba(123,36,28,0.1)',
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#7B241C',
                        pointBorderColor: '#fff',
                        pointRadius: 6,
                        pointHoverRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0,0,0,0.8)',
                            padding: 12,
                            titleFont: {
                                size: 14,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 13
                            },
                            callbacks: {
                                label: function (context) {
                                    return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>

