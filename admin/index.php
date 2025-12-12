<?php
/**
 * Dashboard Admin - Modul Admin Lengkap
 */
// Clear cache headers
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once __DIR__ . '/config.php';

$pageTitle = 'Dashboard Admin';

// Get statistics
require_once __DIR__ . '/models/Menu.php';
require_once __DIR__ . '/models/Finance.php';
require_once __DIR__ . '/models/Comment.php';
require_once __DIR__ . '/models/Inventory.php';
require_once __DIR__ . '/models/ActivityLog.php';
require_once __DIR__ . '/../models/Transaksi.php';

$menuModel = new AdminMenu();
$financeModel = new Finance();
$commentModel = new Comment();
$inventoryModel = new Inventory();
$transaksiModel = new Transaksi();

// Top 3 menu terpopuler
$top3Menus = $menuModel->getTop3();

// Finance stats
$financeToday = $financeModel->getStats('today');
$financeMonth = $financeModel->getStats('month');

// Comment stats
$commentToday = $commentModel->getStats('today');
$commentWeek = $commentModel->getStats('week');

// Low stock
$lowStock = $inventoryModel->getLowStock();

// Recent transactions
$recentTransactions = $transaksiModel->getActive();
$recentTransactions = array_slice($recentTransactions, 0, 5);

// Activity log
$activityLog = new ActivityLog();
$recentActivities = $activityLog->getAll(['limit' => 10]);

// Daily income chart data
$dailyIncome = $financeModel->getDailyIncome(7);

include __DIR__ . '/views/partials/header.php';
?>

<div class="row g-4 mb-4">
    <!-- Stat Cards -->
    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="icon success">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="stat-number"><?= formatRupiah($financeToday['total_income'] - $financeToday['total_expense']) ?></div>
            <div class="stat-label">Profit Hari Ini</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="icon primary">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-number"><?= formatRupiah($financeMonth['total_income']) ?></div>
            <div class="stat-label">Pendapatan Bulan Ini</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="icon info">
                <i class="fas fa-comments"></i>
            </div>
            <div class="stat-number"><?= $commentToday['total'] ?? 0 ?></div>
            <div class="stat-label">Komentar Hari Ini</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="icon warning">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-number"><?= count($lowStock) ?></div>
            <div class="stat-label">Stok Rendah</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Top 3 Menu Terpopuler -->
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-fire me-2"></i>Top 3 Menu Terpopuler</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($top3Menus)): ?>
                    <div class="list-group">
                        <?php foreach ($top3Menus as $index => $menu): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-start">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <span class="badge bg-accent text-dark" style="font-size: 1.2rem; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                            <?= $index + 1 ?>
                                        </span>
                                    </div>
                                    <div>
                                        <h6 class="mb-1"><?= htmlspecialchars($menu['nama_menu']) ?></h6>
                                        <small class="text-muted"><?= $menu['jumlah_dipesan'] ?>x dipesan</small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <strong class="text-success"><?= formatRupiah($menu['total_pendapatan']) ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-3">Belum ada data menu terpopuler</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-2">
    <!-- Stok Rendah -->
    <?php if (!empty($lowStock)): ?>
    <div class="col-lg-6">
        <div class="card border-warning">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Peringatan Stok Rendah!</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <?php foreach ($lowStock as $item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= htmlspecialchars($item['name']) ?></strong>
                                <br><small class="text-muted">Stok: <?= $item['stock'] ?> <?= htmlspecialchars($item['unit']) ?> | Min: <?= $item['min_stock'] ?> <?= htmlspecialchars($item['unit']) ?></small>
                            </div>
                            <span class="badge bg-warning text-dark">Low</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="mt-3">
                    <a href="<?= ADMIN_BASE_URL ?>inventory/index.php" class="btn btn-warning">
                        <i class="fas fa-box me-2"></i>Kelola Inventory
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Activity Log -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Activity Log Terbaru</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($recentActivities)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentActivities as $activity): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong><?= htmlspecialchars($activity['user_name'] ?? 'System') ?></strong>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($activity['description'] ?? $activity['action']) ?></small>
                                    </div>
                                    <small class="text-muted"><?= formatDate($activity['created_at'], 'H:i') ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-3 text-center">
                        <a href="<?= ADMIN_BASE_URL ?>activity/index.php" class="btn btn-outline-primary btn-sm">
                            Lihat Semua <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-3">Belum ada activity log</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/views/partials/footer.php'; ?>


