<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Sistem Restoran' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= $css_file ?? '' ?>">
    <style>
        :root {
            /* Light Theme Colors */
            --primary-bg: #ffffff;
            --secondary-bg: #f8f9fa;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --text-primary: #000000;
            --text-secondary: #1f2937;
            --text-muted: #6b7280;
            --border-color: #e5e7eb;
        }
        
        body {
            background-color: var(--primary-bg);
            color: var(--text-primary);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 16px;
            line-height: 1.6;
        }
        
        .text-gold {
            color: var(--primary) !important;
            font-weight: 700;
        }
        
        h1, h2, h3, h4, h5, h6 {
            color: var(--text-primary) !important;
            font-weight: 700;
        }
        
        p, span, div, label {
            color: var(--text-secondary) !important;
        }
        
        /* Navbar - Light Theme dengan Background Putih */
        .navbar {
            background: var(--primary-bg) !important;
            border-bottom: 2px solid var(--primary);
            box-shadow: 0 2px 10px rgba(37, 99, 235, 0.15);
            padding: 1rem 0;
        }
        
        .navbar-light {
            background: var(--primary-bg) !important;
        }
        
        .navbar-brand {
            color: var(--primary) !important;
            font-weight: 700;
            font-size: 1.75rem;
            letter-spacing: 0.5px;
        }
        
        .navbar-brand:hover {
            color: var(--primary-dark) !important;
        }
        
        .nav-link {
            color: var(--text-secondary) !important;
            font-weight: 500;
            font-size: 1rem;
            padding: 0.75rem 1rem !important;
            transition: all 0.3s;
            border-radius: 8px;
            margin: 0 0.25rem;
        }
        
        .nav-link:hover {
            color: var(--primary) !important;
            background: rgba(37, 99, 235, 0.1);
        }
        
        .nav-link.active {
            color: var(--primary) !important;
            font-weight: 700;
            background: rgba(37, 99, 235, 0.15);
        }
        
        .navbar-toggler {
            border-color: var(--border-color);
        }
        
        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(0, 0, 0, 0.85)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        
        /* Buttons - Biru */
        .btn-gold {
            background-color: var(--primary);
            color: #ffffff;
            border: none;
            font-weight: 700;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }
        
        .btn-gold:hover {
            background-color: var(--primary-dark);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.4);
        }
        
        .btn-outline-gold {
            border: 2px solid var(--primary);
            color: var(--primary);
            background: transparent;
            font-weight: 600;
        }
        
        .btn-outline-gold:hover {
            background-color: var(--primary);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }
        
        .btn-outline-gold.active {
            background-color: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }
        
        /* Cards - Light Theme */
        .card {
            background-color: var(--primary-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            background: var(--primary);
            color: #ffffff;
            font-weight: 700;
            border-bottom: 2px solid var(--primary-dark);
        }
        
        /* Badges - Warna Memanjakan Mata */
        .badge-waiting {
            background-color: var(--warning);
            color: #000;
        }
        
        .badge-cooking {
            background-color: var(--danger);
            color: #fff;
        }
        
        .badge-ready {
            background-color: var(--success);
            color: #fff;
        }
        
        .badge-served {
            background-color: var(--primary);
            color: #fff;
        }
        
        .badge-new {
            background-color: var(--text-muted);
            color: #fff;
        }
        
        .badge-billing {
            background-color: #8b5cf6;
            color: #fff;
        }
        
        .badge-done {
            background-color: var(--success);
            color: #fff;
        }
        
        /* Tables - Light Theme */
        .table-dark {
            background-color: var(--primary-bg);
            color: var(--text-primary);
        }
        
        .table-dark th {
            border-color: var(--border-color);
            color: var(--text-primary);
            background-color: var(--secondary-bg);
        }
        
        .table-dark td {
            border-color: var(--border-color);
            color: var(--text-secondary);
        }
        
        /* Form Controls - Light Theme */
        .form-control, .form-select {
            background-color: var(--primary-bg) !important;
            border: 2px solid var(--border-color) !important;
            color: var(--text-primary) !important;
            font-size: 1rem;
            padding: 0.75rem 1rem;
        }
        
        .form-control:focus, .form-select:focus {
            background-color: var(--primary-bg) !important;
            border-color: var(--primary) !important;
            color: var(--text-primary) !important;
            box-shadow: 0 0 0 0.3rem rgba(37, 99, 235, 0.15) !important;
        }
        
        .form-control::placeholder {
            color: var(--text-muted) !important;
        }
        
        /* Meja Cards */
        .meja-card {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .meja-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(37, 99, 235, 0.2);
        }
        
        .meja-available {
            border-color: var(--success);
        }
        
        .meja-occupied {
            border-color: var(--danger);
        }
        
        .meja-reserved {
            border-color: var(--warning);
        }
        
        .meja-cleaning {
            border-color: var(--info);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light" style="background: #ffffff !important;">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-utensils"></i> <?= $app_name ?? 'Restoran' ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php 
                    // Deteksi base path berdasarkan lokasi file yang memanggil header
                    $current_script = $_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '';
                    $is_in_kasir = strpos($current_script, '/kasir/') !== false;
                    $is_in_dapur = strpos($current_script, '/dapur/') !== false;
                    
                    // Path untuk kasir
                    $kasir_dashboard = $is_in_kasir ? 'index.php' : '../kasir/index.php';
                    $kasir_order = $is_in_kasir ? 'order_baru.php' : '../kasir/order_baru.php';
                    $kasir_pesanan = $is_in_kasir ? 'pesanan_aktif.php' : '../kasir/pesanan_aktif.php';
                    $kasir_meja = $is_in_kasir ? 'meja.php' : '../kasir/meja.php';
                    
                    // Path untuk dapur
                    $dapur_index = $is_in_dapur ? 'index.php' : '../dapur/index.php';
                    
                    // Path logout
                    $logout_path = ($is_in_kasir || $is_in_dapur) ? '../logout.php' : 'logout.php';
                    ?>
                    <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'kasir'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $kasir_dashboard ?>">
                                <i class="fas fa-home"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $kasir_order ?>">
                                <i class="fas fa-plus-circle"></i> Order Baru
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $kasir_pesanan ?>">
                                <i class="fas fa-list"></i> Pesanan Aktif
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $kasir_meja ?>">
                                <i class="fas fa-chair"></i> Meja
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dapur'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $dapur_index ?>">
                                <i class="fas fa-fire"></i> Dapur
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $logout_path ?>">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container-fluid mt-4">

