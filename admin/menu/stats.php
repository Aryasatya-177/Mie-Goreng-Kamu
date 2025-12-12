<?php
/**
 * Statistik Penjualan Menu
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/MenuController.php';

$pageTitle = 'Statistik Menu';
$controller = new AdminMenuController();

$menu_id = $_GET['id'] ?? null;
if (!$menu_id) {
    header('Location: ' . ADMIN_BASE_URL . 'menu/index.php');
    exit;
}

$menuModel = new AdminMenu();
$menu = $menuModel->getById($menu_id);

if (!$menu) {
    header('Location: ' . ADMIN_BASE_URL . 'menu/index.php');
    exit;
}

// Normalize kolom
if (isset($menu['foto']) && !isset($menu['gambar'])) {
    $menu['gambar'] = $menu['foto'];
}
if (isset($menu['harga_jual']) && !isset($menu['harga'])) {
    $menu['harga'] = $menu['harga_jual'];
}

$period = $_GET['period'] ?? 'month';
$stats = $controller->getSalesStats($menu_id, $period);

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-chart-bar me-2"></i>Statistik Penjualan</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;"><?= htmlspecialchars($menu['nama_menu']) ?></p>
        </div>
        <a href="<?= ADMIN_BASE_URL ?>menu/index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<!-- Period Filter -->
<div class="filter-section mb-4">
    <form method="GET" action="">
        <input type="hidden" name="id" value="<?= $menu_id ?>">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label"><i class="fas fa-calendar me-2"></i>Periode</label>
                <select name="period" class="form-select" onchange="this.form.submit()">
                    <option value="today" <?= $period == 'today' ? 'selected' : '' ?>>Hari Ini</option>
                    <option value="week" <?= $period == 'week' ? 'selected' : '' ?>>Minggu Ini</option>
                    <option value="month" <?= $period == 'month' ? 'selected' : '' ?>>Bulan Ini</option>
                </select>
            </div>
        </div>
    </form>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="icon success">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-number"><?= $stats[0]['jumlah_terjual'] ?? 0 ?></div>
            <div class="stat-label">Jumlah Terjual</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="icon gold">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-number"><?= formatRupiah($stats[0]['total_pendapatan'] ?? 0) ?></div>
            <div class="stat-label">Total Pendapatan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="icon info">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-number"><?= $stats[0]['total_qty'] ?? 0 ?></div>
            <div class="stat-label">Total Quantity</div>
        </div>
    </div>
</div>

<!-- Menu Info -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi Menu</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <?php 
                $imagePath = $menu['gambar'] ?? $menu['foto'] ?? null;
                if ($imagePath): 
                    if (strpos($imagePath, 'image/') === 0 || strpos($imagePath, 'admin/') === 0) {
                        $imgSrc = '../' . $imagePath;
                    } else {
                        $imgSrc = '../image/' . $imagePath;
                    }
                ?>
                    <img src="<?= htmlspecialchars($imgSrc) ?>" class="img-fluid rounded" alt="<?= htmlspecialchars($menu['nama_menu']) ?>">
                <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 200px;">
                        <i class="fas fa-utensils fa-3x text-muted"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-9">
                <h4><?= htmlspecialchars($menu['nama_menu']) ?></h4>
                <p class="text-muted mb-2">
                    <strong>Harga:</strong> <?= formatRupiah($menu['harga'] ?? 0) ?>
                </p>
                <?php if ($menu['kategori']): ?>
                    <p class="mb-2">
                        <span class="badge bg-info"><?= htmlspecialchars($menu['kategori']) ?></span>
                    </p>
                <?php endif; ?>
                <?php if ($menu['deskripsi']): ?>
                    <p class="mb-0"><?= htmlspecialchars($menu['deskripsi']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

