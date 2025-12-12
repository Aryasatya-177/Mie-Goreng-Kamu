<?php
/**
 * Kelola Meja - Kasir
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/MejaController.php';

AuthConfig::checkRole(['admin', 'kasir']);

$page_title = 'Kelola Meja';
$app_name = 'Sistem Kasir';
$css_file = 'assets/style.css';
$js_file = 'assets/kasir.js';

$controller = new MejaController();
$mejaList = $controller->getAll();

include __DIR__ . '/../views/partials/header.php';
?>

<div class="kasir-container">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="text-gold mb-4">
                <i class="fas fa-chair"></i> Kelola Meja
            </h2>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-5">
        <div class="col-md-3 mb-3">
            <div class="card" style="border: 2px solid rgba(40, 167, 69, 0.5);">
                <div class="card-body text-center" style="padding: 2rem !important;">
                    <i class="fas fa-check-circle fa-3x mb-3" style="color: #28a745; opacity: 0.8;"></i>
                    <h3 class="text-gold" style="font-size: 3.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #28a745 !important;">
                        <?= count(array_filter($mejaList, fn($m) => $m['status'] === 'available')) ?>
                    </h3>
                    <p class="mb-0" style="font-size: 1.2rem; font-weight: 600; color: var(--text-secondary) !important; text-transform: uppercase; letter-spacing: 1px;">
                        Tersedia
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card" style="border: 2px solid rgba(220, 53, 69, 0.5);">
                <div class="card-body text-center" style="padding: 2rem !important;">
                    <i class="fas fa-lock fa-3x mb-3" style="color: #dc3545; opacity: 0.8;"></i>
                    <h3 class="text-gold" style="font-size: 3.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #dc3545 !important;">
                        <?= count(array_filter($mejaList, fn($m) => $m['status'] === 'occupied')) ?>
                    </h3>
                    <p class="mb-0" style="font-size: 1.2rem; font-weight: 600; color: var(--text-secondary) !important; text-transform: uppercase; letter-spacing: 1px;">
                        Terpakai
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card" style="border: 2px solid rgba(255, 193, 7, 0.5);">
                <div class="card-body text-center" style="padding: 2rem !important;">
                    <i class="fas fa-bookmark fa-3x mb-3" style="color: #ffc107; opacity: 0.8;"></i>
                    <h3 class="text-gold" style="font-size: 3.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #ffc107 !important;">
                        <?= count(array_filter($mejaList, fn($m) => $m['status'] === 'reserved')) ?>
                    </h3>
                    <p class="mb-0" style="font-size: 1.2rem; font-weight: 600; color: var(--text-secondary) !important; text-transform: uppercase; letter-spacing: 1px;">
                        Reserved
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card" style="border: 2px solid rgba(23, 162, 184, 0.5);">
                <div class="card-body text-center" style="padding: 2rem !important;">
                    <i class="fas fa-broom fa-3x mb-3" style="color: #17a2b8; opacity: 0.8;"></i>
                    <h3 class="text-gold" style="font-size: 3.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #17a2b8 !important;">
                        <?= count(array_filter($mejaList, fn($m) => $m['status'] === 'cleaning')) ?>
                    </h3>
                    <p class="mb-0" style="font-size: 1.2rem; font-weight: 600; color: var(--text-secondary) !important; text-transform: uppercase; letter-spacing: 1px;">
                        Cleaning
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Meja Grid -->
    <div class="row">
        <?php foreach ($mejaList as $meja): ?>
            <div class="col-md-3 mb-4">
                <div class="meja-card meja-<?= $meja['status'] ?>" id="meja-<?= $meja['id'] ?>">
                    <div class="card-body text-center" style="padding: 2rem !important;">
                        <i class="fas fa-chair fa-4x mb-3" style="color: var(--gold);"></i>
                        <h5 style="font-size: 2rem; font-weight: 700; color: var(--white) !important; margin-bottom: 1rem;">
                            <?= htmlspecialchars($meja['nomor_meja']) ?>
                        </h5>
                        <p class="mb-3" style="font-size: 1.15rem; color: var(--text-secondary) !important; font-weight: 500;">
                            <i class="fas fa-users me-2" style="color: var(--gold);"></i>
                            <strong>Kapasitas:</strong> <?= $meja['kapasitas'] ?> orang
                        </p>
                        <span class="badge badge-<?= $meja['status'] ?> mb-4" style="font-size: 1rem; padding: 0.75rem 1.5rem; font-weight: 700;">
                            <?= ucfirst($meja['status']) ?>
                        </span>
                        <div>
                            <?php if ($meja['status'] === 'cleaning'): ?>
                                <button class="btn btn-gold w-100" onclick="cleanMeja(<?= $meja['id'] ?>)" style="font-size: 1.1rem; padding: 0.875rem; font-weight: 700;">
                                    <i class="fas fa-check-circle me-2"></i> Selesai Cleaning
                                </button>
                            <?php elseif ($meja['status'] === 'occupied'): ?>
                                <button class="btn btn-outline-gold w-100" disabled style="font-size: 1.1rem; padding: 0.875rem; font-weight: 600; opacity: 0.6;">
                                    <i class="fas fa-lock me-2"></i> Terpakai
                                </button>
                            <?php else: ?>
                                <button class="btn btn-outline-gold w-100" onclick="reserveMeja(<?= $meja['id'] ?>)" style="font-size: 1.1rem; padding: 0.875rem; font-weight: 600;">
                                    <i class="fas fa-bookmark me-2"></i> Reserve
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
function cleanMeja(mejaId) {
    if (!confirm('Tandai meja sebagai tersedia?')) return;
    
    $.ajax({
        url: '../api/update_table.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            id: mejaId,
            status: 'available'
        }),
        success: function(response) {
            if (response.success) {
                alert('Meja berhasil dibersihkan');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        }
    });
}

function reserveMeja(mejaId) {
    if (!confirm('Reserve meja ini?')) return;
    
    $.ajax({
        url: '../api/update_table.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            id: mejaId,
            status: 'reserved'
        }),
        success: function(response) {
            if (response.success) {
                alert('Meja berhasil di-reserve');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        }
    });
}
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

