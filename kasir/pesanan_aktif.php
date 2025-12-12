<?php
/**
 * Pesanan Aktif - Kasir
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/KasirController.php';

AuthConfig::checkRole(['admin', 'kasir']);

$page_title = 'Pesanan Aktif';
$app_name = 'Sistem Kasir';
$css_file = 'assets/style.css';
$js_file = 'assets/kasir.js';

$controller = new KasirController();
$activeOrders = $controller->getActiveOrders();

// Filter by status if provided
$status_filter = $_GET['status'] ?? 'all';
if ($status_filter !== 'all') {
    $activeOrders = array_filter($activeOrders, function($order) use ($status_filter) {
        return $order['status_transaksi'] === $status_filter;
    });
}

include __DIR__ . '/../views/partials/header.php';
?>

<div class="kasir-container">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="text-gold mb-4">
                <i class="fas fa-list"></i> Pesanan Aktif
            </h2>
        </div>
    </div>

    <!-- Filter Buttons -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="btn-group flex-wrap" role="group" style="gap: 0.5rem;">
                        <a href="?status=all" class="btn btn-outline-gold <?= $status_filter === 'all' ? 'active' : '' ?>" style="font-size: 1.05rem; padding: 0.75rem 1.5rem; font-weight: 600;">
                            <i class="fas fa-list me-2"></i> Semua
                        </a>
                        <a href="?status=new" class="btn btn-outline-gold <?= $status_filter === 'new' ? 'active' : '' ?>" style="font-size: 1.05rem; padding: 0.75rem 1.5rem; font-weight: 600;">
                            <i class="fas fa-file-invoice me-2"></i> Baru
                        </a>
                        <a href="?status=waiting" class="btn btn-outline-gold <?= $status_filter === 'waiting' ? 'active' : '' ?>" style="font-size: 1.05rem; padding: 0.75rem 1.5rem; font-weight: 600;">
                            <i class="fas fa-clock me-2"></i> Menunggu
                        </a>
                        <a href="?status=cooking" class="btn btn-outline-gold <?= $status_filter === 'cooking' ? 'active' : '' ?>" style="font-size: 1.05rem; padding: 0.75rem 1.5rem; font-weight: 600;">
                            <i class="fas fa-fire me-2"></i> Memasak
                        </a>
                        <a href="?status=ready" class="btn btn-outline-gold <?= $status_filter === 'ready' ? 'active' : '' ?>" style="font-size: 1.05rem; padding: 0.75rem 1.5rem; font-weight: 600;">
                            <i class="fas fa-check-circle me-2"></i> Siap
                        </a>
                        <a href="?status=billing" class="btn btn-outline-gold <?= $status_filter === 'billing' ? 'active' : '' ?>" style="font-size: 1.05rem; padding: 0.75rem 1.5rem; font-weight: 600;">
                            <i class="fas fa-money-bill-wave me-2"></i> Billing
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Orders List -->
    <div class="row">
        <div class="col-12">
            <div id="orders-container">
                <?php if (empty($activeOrders)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Tidak ada pesanan aktif</h3>
                        <p>Pesanan akan muncul di sini setelah dibuat</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($activeOrders as $order): ?>
                        <?php 
                        $status = $order['status_transaksi'] ?? $order['status'] ?? 'new';
                        $kode = $order['kode_transaksi'] ?? 'ORD-' . $order['id'];
                        $meja = $order['nomor_meja'] ?? '-';
                        $total = $order['grand_total'] ?? $order['total_harga'] ?? 0;
                        ?>
                        <div class="pesanan-card">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="text-gold mb-3" style="font-size: 1.75rem; font-weight: 700;">
                                        <i class="fas fa-receipt me-2"></i><?= htmlspecialchars($kode) ?>
                                    </h5>
                                    <div class="mb-2">
                                        <span class="badge status-badge badge-<?= $status ?>" style="font-size: 1rem; padding: 0.75rem 1.25rem;">
                                            <?= ucfirst($status) ?>
                                        </span>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <p class="mb-2" style="font-size: 1.05rem; color: var(--text-secondary) !important;">
                                                <i class="fas fa-chair me-2" style="color: var(--gold);"></i>
                                                <strong>Meja:</strong> <?= htmlspecialchars($meja) ?>
                                            </p>
                                            <p class="mb-2" style="font-size: 1.05rem; color: var(--text-secondary) !important;">
                                                <i class="fas fa-user me-2" style="color: var(--gold);"></i>
                                                <strong>Kasir:</strong> <?= htmlspecialchars($order['kasir_nama'] ?? '-') ?>
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            <p class="mb-2" style="font-size: 1.05rem; color: var(--text-secondary) !important;">
                                                <i class="fas fa-clock me-2" style="color: var(--gold);"></i>
                                                <strong>Waktu:</strong> <?= date('d/m/Y H:i', strtotime($order['jam_dibuat'] ?? $order['created_at'] ?? 'now')) ?>
                                            </p>
                                            <p class="mb-0" style="font-size: 1.25rem; font-weight: 700;">
                                                <i class="fas fa-money-bill-wave me-2" style="color: var(--gold);"></i>
                                                <strong class="text-gold">Total: Rp <?= number_format($total, 0, ',', '.') ?></strong>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 text-end">
                                    <a href="detail_order.php?id=<?= $order['id'] ?>" class="btn btn-gold" style="font-size: 1.1rem; padding: 0.875rem 2rem; font-weight: 700;">
                                        <i class="fas fa-eye me-2"></i> Detail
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

<script>
// Auto-refresh every 5 seconds
setInterval(function() {
    location.reload();
}, 5000);
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

