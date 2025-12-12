<?php
include 'auth.php';
checkRole('pelanggan');
include 'db.php';

$db = new Database();
$conn = $db->getConnection();

// Ambil informasi pengguna
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Ambil jumlah pesanan total
$stmt = $conn->prepare("SELECT COUNT(*) FROM transaksi WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_pesanan = $stmt->fetchColumn();

// Ambil jumlah pesanan aktif
$stmt = $conn->prepare("SELECT COUNT(*) FROM transaksi WHERE user_id = ? AND status IN ('pending', 'diproses', 'siap', 'dikirim')");
$stmt->execute([$_SESSION['user_id']]);
$pesanan_aktif = $stmt->fetchColumn();

// Ambil total pengeluaran
$stmt = $conn->prepare("SELECT SUM(grand_total) FROM transaksi WHERE user_id = ? AND status = 'selesai'");
$stmt->execute([$_SESSION['user_id']]);
$total_pengeluaran = $stmt->fetchColumn() ?: 0;

// Ambil pesanan terbaru
$stmt = $conn->prepare("SELECT t.*, COUNT(dt.id) as jumlah_item FROM transaksi t LEFT JOIN detail_transaksi dt ON t.id = dt.transaksi_id WHERE t.user_id = ? GROUP BY t.id ORDER BY t.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$pesanan_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Mie Goreng Kamu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <link href="style.css" rel="stylesheet">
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
        }

        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background-color: #5a1a14;
            border-color: #5a1a14;
        }

        .card {
            border: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .stat-card {
            text-align: center;
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: var(--primary);
        }

        .stat-label {
            font-size: 0.9em;
            color: #666;
        }

        .table th {
            background-color: #f8f9fa;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            padding: 2px 8px;
            border-radius: 5px;
        }

        .status-diproses {
            background-color: #cce5ff;
            color: #0d6efd;
            padding: 2px 8px;
            border-radius: 5px;
        }

        .status-siap {
            background-color: #d4edda;
            color: #155724;
            padding: 2px 8px;
            border-radius: 5px;
        }

        .status-selesai {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 2px 8px;
            border-radius: 5px;
        }

        .btn-action {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.85em;
        }

        .btn-action:hover {
            background-color: #5a1a14;
            color: white;
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <!-- Navbar -->
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"> <!-- ⬅️ Pastikan link ke index.php -->
                <i class="fas fa-utensils me-2"></i>🍜 Mie Goreng Kamu
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Kembali ke Beranda</a>
                        <!-- ⬅️ Pastikan link ke index.php -->
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard_user.php">Pesanan</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?>!</h2>
            <div>
                <span class="badge bg-primary">Pelanggan</span>
            </div>
        </div>

        <!-- Statistik User -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-card animate-fade-in-up delay-100">
                    <div class="stat-number"><?= $total_pesanan ?></div>
                    <div class="stat-label">Total Pesanan</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card animate-fade-in-up delay-200">
                    <div class="stat-number"><?= $pesanan_aktif ?></div>
                    <div class="stat-label">Pesanan Aktif</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card animate-fade-in-up delay-300">
                    <div class="stat-number">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Pengeluaran</div>
                </div>
            </div>
        </div>

        <!-- Aksi Cepat -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="d-flex gap-3 animate-fade-in-up delay-400">
                    <a href="transaksi_dinein.php" class="btn btn-primary">
                        <i class="fas fa-utensils me-2"></i>Pesan Sekarang
                    </a>
                    <a href="user_orders.php" class="btn btn-outline-primary">
                        <i class="fas fa-shopping-cart me-2"></i>Riwayat Pesanan
                    </a>
                    <a href="user_profile.php" class="btn btn-outline-primary">
                        <i class="fas fa-user me-2"></i>Profil Saya
                    </a>
                </div>
            </div>
        </div>

        <!-- Pesanan Terbaru -->
        <div class="card animate-fade-in-up delay-500 scroll-reveal">
            <div class="card-header">
                <h5>Pesanan Terbaru</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Status</th>
                                <th>Total Item</th>
                                <th>Total Harga</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pesanan_terbaru)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">Belum ada pesanan</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pesanan_terbaru as $pesanan): ?>
                                    <tr>
                                        <td>#<?= $pesanan['id'] ?></td>
                                        <td><?= date('d M Y H:i', strtotime($pesanan['created_at'])) ?></td>
                                        <td>
                                            <span
                                                class="badge bg-info"><?= $pesanan['jenis_transaksi'] == 'dine_in' ? 'Dine In' : 'Take Away' ?></span>
                                        </td>
                                        <td>
                                            <span class="status-<?= strtolower($pesanan['status']) ?>">
                                                <?= ucfirst($pesanan['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= $pesanan['jumlah_item'] ?></td>
                                        <td>Rp <?= number_format($pesanan['grand_total'], 0, ',', '.') ?></td>
                                        <td>
                                            <a href="user_order_detail.php?id=<?= $pesanan['id'] ?>" class="btn-action">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="animations.js"></script>
</body>

</html>