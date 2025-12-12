<?php
/**
 * Pesanan Masuk - Dapur (Alternative View)
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/DapurController.php';

AuthConfig::checkRole(['admin', 'dapur']);

$page_title = 'Pesanan Masuk';
$app_name = 'Sistem Dapur';
$css_file = 'assets/style.css';
$js_file = 'assets/dapur.js';

$controller = new DapurController();
$waitingItems = $controller->getWaitingItems();

include __DIR__ . '/../views/partials/header.php';
?>

<div class="dapur-container">
    <div class="row mb-4">
        <div class="col-12">
            <a href="index.php" class="btn btn-outline-gold mb-3">
                <i class="fas fa-arrow-left"></i> Kembali ke KDS
            </a>
            <h2 class="text-gold mb-4">
                <i class="fas fa-inbox"></i> Pesanan Masuk
            </h2>
        </div>
    </div>

    <!-- Orders List -->
    <div class="kds-display" id="orders-container">
        <?php if (empty($waitingItems)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Tidak ada pesanan masuk</h3>
                <p>Pesanan baru akan muncul di sini secara otomatis</p>
            </div>
        <?php else: ?>
            <?php
            // Group items by transaksi
            $grouped = [];
            foreach ($waitingItems as $item) {
                $transaksi_id = $item['transaksi_id'];
                if (!isset($grouped[$transaksi_id])) {
                    $order = $controller->getOrderDetail($transaksi_id);
                    $grouped[$transaksi_id] = $order;
                }
            }
            ?>
            <?php foreach ($grouped as $order): ?>
                <div class="order-card waiting" data-order-id="<?= $order['id'] ?>">
                    <div class="order-header">
                        <div class="order-number"><?= htmlspecialchars($order['kode_transaksi'] ?? 'N/A') ?></div>
                        <div class="order-time">
                            <i class="fas fa-clock"></i> <?= date('d/m/Y H:i', strtotime($order['jam_dibuat'])) ?>
                        </div>
                        <div class="order-time">
                            <i class="fas fa-chair"></i> Meja: <?= htmlspecialchars($order['nomor_meja'] ?? 'N/A') ?>
                        </div>
                    </div>
                    <div class="item-list">
                        <?php foreach ($order['items'] ?? [] as $item): ?>
                            <?php if ($item['status_item'] === 'waiting'): ?>
                                <div class="item-card" data-item-id="<?= $item['id'] ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="item-name"><?= htmlspecialchars($item['nama_menu']) ?></div>
                                            <div class="item-qty">Qty: <?= $item['qty'] ?></div>
                                            <?php if (!empty($item['catatan'])): ?>
                                                <div class="item-note">
                                                    <i class="fas fa-sticky-note"></i> <?= htmlspecialchars($item['catatan']) ?>
                                                </div>
                                            <?php endif; ?>
                                            <span class="item-status-badge badge-waiting">Menunggu</span>
                                        </div>
                                    </div>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-start" onclick="updateItemStatus(<?= $item['id'] ?>, 'cooking')">
                                            <i class="fas fa-play"></i> Mulai Masak
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    // Auto-refresh every 3 seconds
    setInterval(function () {
        location.reload();
    }, 3000);
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>