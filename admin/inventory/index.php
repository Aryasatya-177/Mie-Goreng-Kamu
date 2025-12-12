<?php
/**
 * Manajemen Inventory (Bahan Baku)
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/InventoryController.php';

$pageTitle = 'Manajemen Inventory';
$controller = new InventoryController();
$data = $controller->index();

$inventories = $data['inventories'];
$lowStock = $data['lowStock'];

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-box me-2"></i>Manajemen Inventory</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;">Kelola stok bahan baku restoran</p>
        </div>
        <button type="button" class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#addInventoryModal">
            <i class="fas fa-plus"></i> Tambah Inventory
        </button>
    </div>
</div>

<!-- Low Stock Warning -->
<?php if (!empty($lowStock)): ?>
<div class="card border-warning mb-4">
    <div class="card-header bg-warning text-dark">
        <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Peringatan Stok Rendah!</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <?php foreach ($lowStock as $item): ?>
                <div class="col-md-4 mb-3">
                    <div class="alert alert-warning mb-0">
                        <strong><?= htmlspecialchars($item['name']) ?></strong><br>
                        <small>Stok: <strong><?= $item['stock'] ?></strong> <?= htmlspecialchars($item['unit']) ?> | Min: <?= $item['min_stock'] ?> <?= htmlspecialchars($item['unit']) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Filter -->
<div class="filter-section">
    <form method="GET" action="">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label"><i class="fas fa-filter me-2"></i>Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="active" <?= ($_GET['status'] ?? '') == 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($_GET['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label"><i class="fas fa-search me-2"></i>Cari</label>
                <input type="text" name="search" class="form-control" placeholder="Cari nama bahan baku..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2 w-100">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="<?= ADMIN_BASE_URL ?>inventory/index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo"></i>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- List Inventory -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Inventory</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($inventories)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Nama Bahan</th>
                            <th>Stok</th>
                            <th>Satuan</th>
                            <th>Min Stok</th>
                            <th>Harga/Unit</th>
                            <th>Supplier</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inventories as $inv): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($inv['name']) ?></strong></td>
                                <td>
                                    <span class="<?= $inv['stock'] <= $inv['min_stock'] ? 'text-danger fw-bold' : 'text-success' ?>">
                                        <?= number_format($inv['stock'], 2) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($inv['unit']) ?></td>
                                <td><?= number_format($inv['min_stock'], 2) ?></td>
                                <td><?= formatRupiah($inv['price_per_unit'] ?? 0) ?></td>
                                <td><?= htmlspecialchars($inv['supplier'] ?? '-') ?></td>
                                <td><?= getStatusBadge($inv['status']) ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" onclick="editInventory(<?= $inv['id'] ?>, '<?= htmlspecialchars($inv['name'], ENT_QUOTES) ?>', <?= $inv['stock'] ?>, '<?= htmlspecialchars($inv['unit'], ENT_QUOTES) ?>', <?= $inv['min_stock'] ?>, '<?= htmlspecialchars($inv['supplier'] ?? '', ENT_QUOTES) ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-info" onclick="updateStock(<?= $inv['id'] ?>, '<?= htmlspecialchars($inv['name'], ENT_QUOTES) ?>')">
                                            <i class="fas fa-boxes"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="viewHistory(<?= $inv['id'] ?>)">
                                            <i class="fas fa-history"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" onclick="deleteInventory(<?= $inv['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-box fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">Tidak ada inventory ditemukan</h5>
                <p class="text-muted">Mulai dengan menambahkan inventory baru</p>
                <button type="button" class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#addInventoryModal">
                    <i class="fas fa-plus me-2"></i>Tambah Inventory Pertama
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Add Inventory -->
<div class="modal fade" id="addInventoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Tambah Inventory</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addInventoryForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Bahan Baku <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Satuan <span class="text-danger">*</span></label>
                        <select name="unit" class="form-select" required>
                            <option value="">Pilih Satuan</option>
                            <option value="kg">Kilogram (kg)</option>
                            <option value="gram">Gram (g)</option>
                            <option value="liter">Liter (L)</option>
                            <option value="ml">Mililiter (ml)</option>
                            <option value="pcs">Pieces (pcs)</option>
                            <option value="pack">Pack</option>
                            <option value="botol">Botol</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stok Awal</label>
                            <input type="number" name="stock" class="form-control" step="0.01" value="0" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Min Stok</label>
                            <input type="number" name="min_stock" class="form-control" step="0.01" value="10" min="0">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga per Unit</label>
                            <input type="number" name="price_per_unit" class="form-control" step="0.01" value="0" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Supplier</label>
                            <input type="text" name="supplier" class="form-control">
                        </div>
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

<!-- Modal Edit Inventory -->
<div class="modal fade" id="editInventoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Inventory</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editInventoryForm">
                <input type="hidden" id="editInventoryId" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Bahan Baku <span class="text-danger">*</span></label>
                        <input type="text" id="editInventoryName" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Satuan <span class="text-danger">*</span></label>
                        <select id="editInventoryUnit" name="unit" class="form-select" required>
                            <option value="kg">Kilogram (kg)</option>
                            <option value="gram">Gram (g)</option>
                            <option value="liter">Liter (L)</option>
                            <option value="ml">Mililiter (ml)</option>
                            <option value="pcs">Pieces (pcs)</option>
                            <option value="pack">Pack</option>
                            <option value="botol">Botol</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Min Stok</label>
                        <input type="number" id="editInventoryMinStock" name="min_stock" class="form-control" step="0.01" min="0">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga per Unit</label>
                            <input type="number" id="editInventoryPrice" name="price_per_unit" class="form-control" step="0.01" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Supplier</label>
                            <input type="text" id="editInventorySupplier" name="supplier" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select id="editInventoryStatus" name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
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

<!-- Modal Update Stock -->
<div class="modal fade" id="updateStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-boxes me-2"></i>Update Stok</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="updateStockForm">
                <input type="hidden" id="updateStockInventoryId" name="inventory_id">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong id="updateStockInventoryName"></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipe <span class="text-danger">*</span></label>
                        <select id="updateStockType" name="type" class="form-select" required>
                            <option value="in">Masuk (In)</option>
                            <option value="out">Keluar (Out)</option>
                            <option value="adjustment">Penyesuaian (Adjustment)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <input type="number" name="qty" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Catatan untuk perubahan stok..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Stok</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editInventory(id, name, stock, unit, minStock, supplier) {
    document.getElementById('editInventoryId').value = id;
    document.getElementById('editInventoryName').value = name;
    document.getElementById('editInventoryUnit').value = unit;
    document.getElementById('editInventoryMinStock').value = minStock;
    document.getElementById('editInventoryPrice').value = '';
    document.getElementById('editInventorySupplier').value = supplier || '';
    new bootstrap.Modal(document.getElementById('editInventoryModal')).show();
}

function updateStock(id, name) {
    document.getElementById('updateStockInventoryId').value = id;
    document.getElementById('updateStockInventoryName').textContent = name;
    document.getElementById('updateStockType').value = 'in';
    document.getElementById('updateStockForm').querySelector('input[name="qty"]').value = '';
    document.getElementById('updateStockForm').querySelector('textarea[name="notes"]').value = '';
    new bootstrap.Modal(document.getElementById('updateStockModal')).show();
}

function viewHistory(id) {
    window.location.href = '<?= ADMIN_BASE_URL ?>inventory/history.php?id=' + id;
}

function deleteInventory(id) {
    if (confirm('Hapus inventory ini? Tindakan ini tidak dapat dibatalkan.')) {
        fetch('<?= ADMIN_BASE_URL ?>api/inventory_delete.php', {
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

// Add Inventory Form
document.getElementById('addInventoryForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('<?= ADMIN_BASE_URL ?>api/inventory_create.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('addInventoryModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});

// Edit Inventory Form
document.getElementById('editInventoryForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('<?= ADMIN_BASE_URL ?>api/inventory_update.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('editInventoryModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});

// Update Stock Form
document.getElementById('updateStockForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = {
        inventory_id: document.getElementById('updateStockInventoryId').value,
        type: formData.get('type'),
        qty: parseFloat(formData.get('qty')),
        notes: formData.get('notes')
    };
    
    fetch('<?= ADMIN_BASE_URL ?>api/inventory_update_stock.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('updateStockModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

