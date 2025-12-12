<?php
/**
 * Dapur Dashboard - KDS (Kitchen Display System)
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/DapurController.php';

AuthConfig::checkRole(['admin', 'dapur']);

$page_title = 'Dapur - KDS';
$app_name = 'Sistem Dapur';
$css_file = 'assets/style.css';
$js_file = 'assets/dapur.js';

$controller = new DapurController();
$waitingItems = $controller->getWaitingItems();
$cookingItems = $controller->getCookingItems();
$readyItems = $controller->getReadyItems();

include __DIR__ . '/../views/partials/header.php';
?>

<div class="dapur-container">
    <div class="row mb-5">
        <div class="col-12">
            <div class="page-header">
                <h2 class="mb-2" style="color: #ffffff !important; font-weight: 800; font-size: 2.5rem;">
                    <i class="fas fa-fire me-3"></i> Kitchen Display System (KDS)
                </h2>
                <p class="mb-0" style="font-size: 1.1rem; color: rgba(255, 255, 255, 0.9) !important;">
                    <i class="fas fa-info-circle me-2"></i>Monitor dan kelola pesanan dapur secara real-time
                </p>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-5">
        <div class="col-md-4 mb-3">
            <div class="stats-card stats-waiting">
                <div class="stats-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stats-number" id="stats-waiting"><?= count($waitingItems) ?></div>
                <div class="stats-label">Menunggu</div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stats-card stats-cooking">
                <div class="stats-icon">
                    <i class="fas fa-fire"></i>
                </div>
                <div class="stats-number" id="stats-cooking"><?= count($cookingItems) ?></div>
                <div class="stats-label">Memasak</div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stats-card stats-ready">
                <div class="stats-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stats-number" id="stats-ready"><?= count($readyItems) ?></div>
                <div class="stats-label">Siap</div>
            </div>
        </div>
    </div>

    <!-- Status Tabs -->
    <div class="status-tabs">
        <button class="status-tab active" data-filter="waiting">
            <i class="fas fa-clock me-2"></i> Menunggu 
            <span class="badge-count" id="tab-waiting-count"><?= count($waitingItems) ?></span>
        </button>
        <button class="status-tab" data-filter="cooking">
            <i class="fas fa-fire me-2"></i> Memasak 
            <span class="badge-count" id="tab-cooking-count"><?= count($cookingItems) ?></span>
        </button>
        <button class="status-tab" data-filter="ready">
            <i class="fas fa-check-circle me-2"></i> Siap 
            <span class="badge-count" id="tab-ready-count"><?= count($readyItems) ?></span>
        </button>
        <button class="status-tab" data-filter="all">
            <i class="fas fa-list me-2"></i> Semua
        </button>
    </div>

    <!-- Orders Display -->
    <div class="kds-display" id="orders-container">
        <!-- Orders will be loaded via AJAX -->
    </div>
</div>

<script>
// Initial load
$(document).ready(function() {
    loadOrders();
});
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

