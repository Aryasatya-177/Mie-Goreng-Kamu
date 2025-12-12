<?php
/**
 * Kasir Dashboard
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/KasirController.php';

AuthConfig::checkRole(['admin', 'kasir']);

$page_title = 'Dashboard Kasir';
$app_name = 'Sistem Kasir';
$css_file = 'assets/style.css';
$js_file = 'assets/kasir.js';

$controller = new KasirController();
$activeOrders = $controller->getActiveOrders();

include __DIR__ . '/../views/partials/header.php';
?>

<div class="kasir-container">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="text-gold mb-4">
                <i class="fas fa-tachometer-alt"></i> Dashboard Kasir
            </h2>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-5">
        <div class="col-md-3 mb-3">
            <div class="card" style="border: 2px solid rgba(108, 117, 125, 0.5);">
                <div class="card-body text-center" style="padding: 2rem !important;">
                    <i class="fas fa-file-invoice fa-3x mb-3" style="color: var(--text-muted); opacity: 0.8;"></i>
                    <h3 class="text-gold" style="font-size: 3.5rem; font-weight: 700; margin-bottom: 0.5rem; color: var(--text-primary) !important;">
                        <?= count(array_filter($activeOrders, fn($o) => ($o['status_transaksi'] ?? $o['status'] ?? 'new') === 'new')) ?>
                    </h3>
                    <p class="mb-0"
                        style="font-size: 1.2rem; font-weight: 600; color: var(--text-secondary) !important; text-transform: uppercase; letter-spacing: 1px;">
                        Order Baru
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card" style="border: 2px solid rgba(255, 193, 7, 0.5);">
                <div class="card-body text-center" style="padding: 2rem !important;">
                    <i class="fas fa-clock fa-3x mb-3" style="color: #ffc107; opacity: 0.8;"></i>
                    <h3 class="text-gold"
                        style="font-size: 3.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #ffc107 !important;">
                        <?= count(array_filter($activeOrders, fn($o) => ($o['status_transaksi'] ?? $o['status'] ?? '') === 'waiting' || ($o['status_transaksi'] ?? $o['status'] ?? '') === 'pending')) ?>
                    </h3>
                    <p class="mb-0"
                        style="font-size: 1.2rem; font-weight: 600; color: var(--text-secondary) !important; text-transform: uppercase; letter-spacing: 1px;">
                        Menunggu
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card" style="border: 2px solid rgba(23, 162, 184, 0.5);">
                <div class="card-body text-center" style="padding: 2rem !important;">
                    <i class="fas fa-money-bill-wave fa-3x mb-3" style="color: #17a2b8; opacity: 0.8;"></i>
                    <h3 class="text-gold"
                        style="font-size: 3.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #17a2b8 !important;">
                        <?= count(array_filter($activeOrders, fn($o) => ($o['status_transaksi'] ?? $o['status'] ?? '') === 'billing')) ?>
                    </h3>
                    <p class="mb-0"
                        style="font-size: 1.2rem; font-weight: 600; color: var(--text-secondary) !important; text-transform: uppercase; letter-spacing: 1px;">
                        Billing
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card" style="border: 2px solid var(--primary);">
                <div class="card-body text-center" style="padding: 2rem !important;">
                    <i class="fas fa-list-alt fa-3x mb-3" style="color: var(--primary); opacity: 0.8;"></i>
                    <h3 class="text-gold" style="font-size: 3.5rem; font-weight: 700; margin-bottom: 0.5rem;">
                        <?= count($activeOrders) ?>
                    </h3>
                    <p class="mb-0"
                        style="font-size: 1.2rem; font-weight: 600; color: var(--text-secondary) !important; text-transform: uppercase; letter-spacing: 1px;">
                        Total Aktif
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-bolt"></i> Quick Actions
                </div>
                <div class="card-body">
                    <a href="order_baru.php" class="btn btn-gold me-3 mb-2"
                        style="font-size: 1.15rem; padding: 1rem 2rem; font-weight: 700;">
                        <i class="fas fa-plus-circle me-2"></i> Order Baru
                    </a>
                    <a href="pesanan_aktif.php" class="btn btn-outline-gold me-3 mb-2"
                        style="font-size: 1.15rem; padding: 1rem 2rem; font-weight: 600;">
                        <i class="fas fa-list me-2"></i> Pesanan Aktif
                    </a>
                    <a href="meja.php" class="btn btn-outline-gold mb-2"
                        style="font-size: 1.15rem; padding: 1rem 2rem; font-weight: 600;">
                        <i class="fas fa-chair me-2"></i> Kelola Meja
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-clock"></i> Pesanan Terbaru
                </div>
                <div class="card-body">
                    <div id="orders-container">
                        <?php if (empty($activeOrders)): ?>
                            <p class="text-center text-muted">Tidak ada pesanan aktif</p>
                        <?php else: ?>
                            <?php foreach (array_slice($activeOrders, 0, 5) as $order): ?>
                                <?php
                                $status = $order['status_transaksi'] ?? $order['status'] ?? 'new';
                                $kode = $order['kode_transaksi'] ?? 'ORD-' . $order['id'];
                                $meja = $order['nomor_meja'] ?? '-';
                                $total = $order['grand_total'] ?? $order['total_harga'] ?? 0;
                                ?>
                                <div class="pesanan-card mb-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h5 class="text-gold mb-2">
                                                <i class="fas fa-receipt"></i> <?= htmlspecialchars($kode) ?>
                                            </h5>
                                            <div class="mb-2">
                                                <span class="badge status-badge badge-<?= $status ?> me-2">
                                                    <?= ucfirst($status) ?>
                                                </span>
                                            </div>
                                            <p class="mb-1">
                                                <i class="fas fa-chair"></i> <strong>Meja:</strong>
                                                <?= htmlspecialchars($meja) ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="fas fa-user"></i> <strong>Kasir:</strong>
                                                <?= htmlspecialchars($order['kasir_nama'] ?? '-') ?>
                                            </p>
                                            <p class="mb-0">
                                                <i class="fas fa-money-bill-wave"></i> <strong>Total:</strong>
                                                <span class="text-gold fw-bold">Rp
                                                    <?= number_format($total, 0, ',', '.') ?></span>
                                            </p>
                                        </div>
                                        <div class="ms-3">
                                            <a href="detail_order.php?id=<?= $order['id'] ?>" class="btn btn-gold btn-sm">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>