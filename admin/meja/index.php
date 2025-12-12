<?php
/**
 * Manajemen Meja Restoran
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/MejaController.php';

$pageTitle = 'Manajemen Meja';
$controller = new AdminMejaController();
$data = $controller->index();

$mejas = $data['mejas'];
$stats = $data['stats'];

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-chair me-2"></i>Manajemen Meja</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;">Kelola meja restoran Anda</p>
        </div>
        <button type="button" class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#addMejaModal">
            <i class="fas fa-plus"></i> Tambah Meja
        </button>
    </div>
</div>

<!-- Statistik Meja -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="icon primary">
                <i class="fas fa-chair"></i>
            </div>
            <div class="stat-number"><?= $stats['total'] ?? 0 ?></div>
            <div class="stat-label">Total Meja</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-number"><?= $stats['available'] ?? 0 ?></div>
            <div class="stat-label">Tersedia</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="icon danger">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-number"><?= $stats['occupied'] ?? 0 ?></div>
            <div class="stat-label">Terpakai</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="icon warning">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-number"><?= ($stats['reserved'] ?? 0) + ($stats['cleaning'] ?? 0) ?></div>
            <div class="stat-label">Reserved/Cleaning</div>
        </div>
    </div>
</div>

<!-- List Meja -->
<div class="row g-4">
    <?php if (!empty($mejas)): ?>
        <?php foreach ($mejas as $meja): ?>
            <?php
            $status = $meja['status'] ?? 'available';
            $statusClass = '';
            $statusIcon = '';
            switch ($status) {
                case 'available':
                case 'tersedia':
                    $statusClass = 'success';
                    $statusIcon = 'fa-check-circle';
                    break;
                case 'occupied':
                case 'terpakai':
                case 'dipesan':
                    $statusClass = 'danger';
                    $statusIcon = 'fa-times-circle';
                    break;
                case 'reserved':
                    $statusClass = 'warning';
                    $statusIcon = 'fa-clock';
                    break;
                case 'cleaning':
                    $statusClass = 'info';
                    $statusIcon = 'fa-broom';
                    break;
                default:
                    $statusClass = 'secondary';
                    $statusIcon = 'fa-question-circle';
            }
            ?>
            <div class="col-md-3">
                <div class="card h-100 menu-card-item">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-chair fa-4x text-<?= $statusClass ?>"></i>
                        </div>
                        <h4 class="menu-card-title"><?= htmlspecialchars($meja['nomor_meja']) ?></h4>
                        <p class="text-muted mb-2">
                            <i class="fas fa-users me-1"></i> Kapasitas: <strong><?= $meja['kapasitas'] ?></strong> orang
                        </p>
                        <?php if (!empty($meja['location'])): ?>
                            <p class="text-muted mb-2">
                                <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($meja['location']) ?>
                            </p>
                        <?php endif; ?>
                        <div class="mb-3">
                            <?= getStatusBadge($status) ?>
                        </div>
                        <div class="menu-card-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="editMeja(<?= $meja['id'] ?>, '<?= htmlspecialchars($meja['nomor_meja'], ENT_QUOTES) ?>', <?= $meja['kapasitas'] ?>, '<?= htmlspecialchars($meja['location'] ?? '', ENT_QUOTES) ?>', '<?= $status ?>')">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-info" onclick="changeStatus(<?= $meja['id'] ?>, '<?= htmlspecialchars($meja['nomor_meja'], ENT_QUOTES) ?>')">
                                <i class="fas fa-sync"></i> Status
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteMeja(<?= $meja['id'] ?>)">
                                <i class="fas fa-trash"></i> Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-md-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-chair fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Tidak ada meja ditemukan</h5>
                    <p class="text-muted">Mulai dengan menambahkan meja baru</p>
                    <button type="button" class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#addMejaModal">
                        <i class="fas fa-plus me-2"></i>Tambah Meja Pertama
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Add Meja -->
<div class="modal fade" id="addMejaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Tambah Meja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addMejaForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nomor Meja <span class="text-danger">*</span></label>
                        <input type="text" name="nomor_meja" class="form-control" required placeholder="Contoh: M01, M02">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kapasitas <span class="text-danger">*</span></label>
                        <input type="number" name="kapasitas" class="form-control" required min="1" value="4">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi</label>
                        <input type="text" name="location" class="form-control" placeholder="Contoh: Lantai 1, Area Teras">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Meja -->
<div class="modal fade" id="editMejaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Meja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editMejaForm">
                <input type="hidden" id="editMejaId" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nomor Meja <span class="text-danger">*</span></label>
                        <input type="text" id="editMejaNomor" name="nomor_meja" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kapasitas <span class="text-danger">*</span></label>
                        <input type="number" id="editMejaKapasitas" name="kapasitas" class="form-control" required min="1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi</label>
                        <input type="text" id="editMejaLocation" name="location" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select id="editMejaStatus" name="status" class="form-select">
                            <option value="available">Available</option>
                            <option value="occupied">Occupied</option>
                            <option value="reserved">Reserved</option>
                            <option value="cleaning">Cleaning</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Change Status -->
<div class="modal fade" id="changeStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-sync me-2"></i>Ubah Status Meja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="changeStatusForm">
                <input type="hidden" id="changeStatusMejaId" name="id">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong id="changeStatusMejaNomor"></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status Baru <span class="text-danger">*</span></label>
                        <select id="changeStatusNewStatus" name="status" class="form-select" required>
                            <option value="available">Available (Tersedia)</option>
                            <option value="occupied">Occupied (Terpakai)</option>
                            <option value="reserved">Reserved (Dipesan)</option>
                            <option value="cleaning">Cleaning (Dibersihkan)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editMeja(id, nomor, kapasitas, location, status) {
    document.getElementById('editMejaId').value = id;
    document.getElementById('editMejaNomor').value = nomor;
    document.getElementById('editMejaKapasitas').value = kapasitas;
    document.getElementById('editMejaLocation').value = location || '';
    document.getElementById('editMejaStatus').value = status;
    new bootstrap.Modal(document.getElementById('editMejaModal')).show();
}

function changeStatus(id, nomor) {
    document.getElementById('changeStatusMejaId').value = id;
    document.getElementById('changeStatusMejaNomor').textContent = 'Meja: ' + nomor;
    new bootstrap.Modal(document.getElementById('changeStatusModal')).show();
}

function deleteMeja(id) {
    if (confirm('Hapus meja ini? Tindakan ini tidak dapat dibatalkan.')) {
        fetch('<?= ADMIN_BASE_URL ?>api/meja_delete.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id})
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
}

// Add Meja Form
document.getElementById('addMejaForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('<?= ADMIN_BASE_URL ?>api/meja_create.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('addMejaModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});

// Edit Meja Form
document.getElementById('editMejaForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('<?= ADMIN_BASE_URL ?>api/meja_update.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('editMejaModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});

// Change Status Form
document.getElementById('changeStatusForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('<?= ADMIN_BASE_URL ?>api/meja_update_status.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('changeStatusModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

