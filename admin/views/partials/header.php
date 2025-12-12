<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin Panel' ?> - Mie Goreng Kamu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= ADMIN_BASE_URL ?>assets/css/admin.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h4><i class="fas fa-utensils text-accent"></i> Admin <span class="text-accent">Panel</span></h4>
            <small class="text-muted">Mie Goreng Kamu</small>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>index.php">
                    <i class="fas fa-home"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'menu') !== false ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>menu/index.php">
                    <i class="fas fa-utensils"></i><span>Menu</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'inventory') !== false ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>inventory/index.php">
                    <i class="fas fa-box"></i><span>Inventory</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'meja') !== false ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>meja/index.php">
                    <i class="fas fa-chair"></i><span>Meja</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'finance') !== false ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>finance/index.php">
                    <i class="fas fa-wallet"></i><span>Keuangan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'report') !== false ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>report/index.php">
                    <i class="fas fa-chart-bar"></i><span>Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'comment') !== false ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>comment/index.php">
                    <i class="fas fa-comments"></i><span>Komentar</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'user') !== false ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>user/index.php">
                    <i class="fas fa-users"></i><span>User</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'activity') !== false ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>activity/index.php">
                    <i class="fas fa-history"></i><span>Activity Log</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'settings') !== false ? 'active' : '' ?>" href="<?= ADMIN_BASE_URL ?>settings/index.php">
                    <i class="fas fa-cog"></i><span>Pengaturan Website</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?= ADMIN_BASE_URL ?>index.php">
                    <i class="fas fa-home"></i><span>Dashboard Utama</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?= ADMIN_BASE_URL ?>../logout.php">
                    <i class="fas fa-sign-out-alt"></i><span>Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="content-wrapper">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="page-title"><?= $pageTitle ?? 'Admin Panel' ?></h2>
                <div class="user-info">
                    <span class="me-3"><i class="fas fa-user"></i> <?= htmlspecialchars($_SESSION['nama']) ?></span>
                    <span class="text-muted"><?= date('d/m/Y H:i') ?></span>
                </div>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="main-content">

