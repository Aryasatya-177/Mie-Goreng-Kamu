<?php
/**
 * Detail Pesanan - Dapur
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/DapurController.php';

AuthConfig::checkRole(['admin', 'dapur']);

$page_title = 'Detail Pesanan';
$app_name = 'Sistem Dapur';
$css_file = 'assets/style.css';
$js_file = 'assets/dapur.js';

$transaksi_id = $_GET['id'] ?? null;

if (!$transaksi_id) {
    header('Location: index.php');
    exit;
}

$controller = new DapurController();
$order = $controller->getOrderDetail($transaksi_id);

if (!$order) {
    header('Location: index.php');
    exit;
}

include __DIR__ . '/../views/partials/header.php';
?>

<div class="dapur-container">
    <div class="row mb-4">
        <div class="col-12">
            <a href="index.php" class="btn btn-outline-gold mb-3">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
            <h2 class="text-gold mb-4">
                <i class="fas fa-file-invoice"></i> Detail Pesanan: <?= htmlspecialchars($order['kode_transaksi'] ?? 'N/A') ?>
            </h2>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Order Info -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-info-circle"></i> Informasi Pesanan
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Kode Transaksi:</strong> <?= htmlspecialchars($order['kode_transaksi'] ?? 'N/A') ?></p>
                            <p><strong>Meja:</strong> <?= htmlspecialchars($order['nomor_meja'] ?? 'N/A') ?></p>
                            <p><strong>Status:</strong> 
                                <span class="badge status-badge badge-<?= $order['status_transaksi'] ?>">
                                    <?= ucfirst($order['status_transaksi']) ?>
                                </span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($order['jam_dibuat'])) ?></p>
                            <?php if ($order['catatan']): ?>
                                <p><strong>Catatan:</strong> <?= htmlspecialchars($order['catatan']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-list"></i> Daftar Item
                </div>
                <div class="card-body">
                    <?php foreach ($order['items'] ?? [] as $item): ?>
                        <div class="item-card mb-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <div class="item-name"><?= htmlspecialchars($item['nama_menu']) ?></div>
                                    <div class="item-qty">Qty: <?= $item['qty'] ?></div>
                                    <?php if (!empty($item['catatan'])): ?>
                                        <div class="item-note">
                                            <i class="fas fa-sticky-note"></i> <?= htmlspecialchars($item['catatan']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <span class="item-status-badge badge-<?= $item['status_item'] ?>">
                                        <?= ucfirst($item['status_item']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="action-buttons mt-3">
                                <?php if ($item['status_item'] === 'waiting'): ?>
                                    <button class="btn-action btn-start" onclick="updateItemStatus(<?= $item['id'] ?>, 'cooking')">
                                        <i class="fas fa-play"></i> Mulai Masak
                                    </button>
                                <?php elseif ($item['status_item'] === 'cooking'): ?>
                                    <button class="btn-action btn-ready" onclick="updateItemStatus(<?= $item['id'] ?>, 'ready')">
                                        <i class="fas fa-check"></i> Selesai
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Quick Stats -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-chart-bar"></i> Statistik Item
                </div>
                <div class="card-body">
                    <?php
                    $waiting = count(array_filter($order['items'] ?? [], fn($i) => $i['status_item'] === 'waiting'));
                    $cooking = count(array_filter($order['items'] ?? [], fn($i) => $i['status_item'] === 'cooking'));
                    $ready = count(array_filter($order['items'] ?? [], fn($i) => $i['status_item'] === 'ready'));
                    ?>
                    <p><strong>Menunggu:</strong> <?= $waiting ?></p>
                    <p><strong>Memasak:</strong> <?= $cooking ?></p>
                    <p><strong>Siap:</strong> <?= $ready ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

