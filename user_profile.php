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

if (!$user) {
    header('Location: login.php');
    exit();
}

// Ambil jumlah pesanan aktif
$stmt = $conn->prepare("SELECT COUNT(*) FROM transaksi WHERE user_id = ? AND status IN ('pending', 'diproses', 'siap', 'dikirim')");
$stmt->execute([$_SESSION['user_id']]);
$jumlah_pesanan_aktif = $stmt->fetchColumn();

// Ambil jumlah pesanan selesai
$stmt = $conn->prepare("SELECT COUNT(*) FROM transaksi WHERE user_id = ? AND status = 'selesai'");
$stmt->execute([$_SESSION['user_id']]);
$jumlah_pesanan_selesai = $stmt->fetchColumn();

// Ambil total pengeluaran
$stmt = $conn->prepare("SELECT SUM(grand_total) FROM transaksi WHERE user_id = ? AND status = 'selesai'");
$stmt->execute([$_SESSION['user_id']]);
$total_pengeluaran = $stmt->fetchColumn() ?: 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Mie Goreng Kamu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <link href="style.css" rel="stylesheet">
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

        .profile-header {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('assets/img/profile-bg.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 60px 0;
            border-radius: 10px 10px 0 0;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border: 5px solid white;
            border-radius: 50%;
            object-fit: cover;
        }

        .stats-card {
            text-align: center;
            padding: 20px;
        }

        .stats-card .number {
            font-size: 2em;
            font-weight: bold;
            color: var(--primary);
        }

        .stats-card .label {
            font-size: 0.9em;
            color: #666;
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-utensils me-2"></i>🍜 Mie Goreng Kamu
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">kembali ke beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="user_profile.php">profil</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card">
            <div class="profile-header">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            <img src="image/BGMIE.jpg" alt="Avatar" class="profile-avatar">
                        </div>
                        <div class="col-md-10">
                            <h1>Selamat Datang, <?= htmlspecialchars($user['nama']) ?>!</h1>
                            <p class="lead">Akun Pelanggan</p>
                            <span class="badge bg-primary">Pelanggan</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h3>Informasi Akun</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control"
                                        value="<?= htmlspecialchars($user['nama']) ?>" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-control"
                                        value="<?= htmlspecialchars($user['username']) ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control"
                                        value="<?= htmlspecialchars($user['email']) ?>" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">No. Telepon</label>
                                    <input type="text" class="form-control"
                                        value="<?= htmlspecialchars($user['no_telp'] ?: '-') ?>" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" rows="3"
                                readonly><?= htmlspecialchars($user['alamat'] ?: '-') ?></textarea>
                        </div>

                        <div class="mt-4">
                            <a href="edit_profile.php" class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i>Edit Profil
                            </a>
                            <a href="change_password.php" class="btn btn-outline-primary">
                                <i class="fas fa-lock me-2"></i>Ubah Password
                            </a>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <h3>Statistik Akun</h3>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <div class="card stats-card">
                                    <div class="number"><?= $jumlah_pesanan_aktif ?></div>
                                    <div class="label">Pesanan Aktif</div>
                                </div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <div class="card stats-card">
                                    <div class="number"><?= $jumlah_pesanan_selesai ?></div>
                                    <div class="label">Pesanan Selesai</div>
                                </div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <div class="card stats-card">
                                    <div class="number">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></div>
                                    <div class="label">Total Pengeluaran</div>
                                </div>
                            </div>
                        </div>

                        <h3>Aksi Cepat</h3>
                        <div class="list-group">
                            <a href="user_orders.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-shopping-cart me-2"></i>Riwayat Pesanan
                            </a>
                            <a href="menu_list.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-utensils me-2"></i>Lihat Menu
                            </a>
                            <a href="transaksi_dinein.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-plus me-2"></i>Pesan Sekarang
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>

</html>