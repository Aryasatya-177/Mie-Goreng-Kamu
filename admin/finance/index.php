<?php
/**
 * Manajemen Keuangan (Pendapatan & Pengeluaran)
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/FinanceController.php';

$pageTitle = 'Manajemen Keuangan';
$controller = new FinanceController();
$data = $controller->index();

$finances = $data['finances'];
$stats = $data['stats'];
$dailyIncome = $data['dailyIncome'];
$monthlyIncome = $data['monthlyIncome'];
$filters = $data['filters'];

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-wallet me-2"></i>Manajemen Keuangan</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;">Kelola pendapatan dan pengeluaran restoran</p>
        </div>
        <button type="button" class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#addFinanceModal">
            <i class="fas fa-plus"></i> Tambah Transaksi
        </button>
    </div>
</div>

<!-- Statistik Keuangan -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="icon success">
                <i class="fas fa-arrow-up"></i>
            </div>
            <div class="stat-number"><?= formatRupiah($stats['today']['total_income'] ?? 0) ?></div>
            <div class="stat-label">Pendapatan Hari Ini</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="icon danger">
                <i class="fas fa-arrow-down"></i>
            </div>
            <div class="stat-number"><?= formatRupiah($stats['today']['total_expense'] ?? 0) ?></div>
            <div class="stat-label">Pengeluaran Hari Ini</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="icon gold">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-number"><?= formatRupiah($stats['today']['profit'] ?? 0) ?></div>
            <div class="stat-label">Profit Hari Ini</div>
        </div>
    </div>
</div>

<!-- Grafik -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Pendapatan Harian (7 Hari)</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="dailyIncomeChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Pendapatan Bulanan (12 Bulan)</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="monthlyIncomeChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="filter-section">
    <form method="GET" action="">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label"><i class="fas fa-filter me-2"></i>Tipe</label>
                <select name="type" class="form-select">
                    <option value="">Semua Tipe</option>
                    <option value="income" <?= ($_GET['type'] ?? '') == 'income' ? 'selected' : '' ?>>Pendapatan</option>
                    <option value="expense" <?= ($_GET['type'] ?? '') == 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label"><i class="fas fa-tag me-2"></i>Kategori</label>
                <input type="text" name="category" class="form-control" placeholder="Kategori..." value="<?= htmlspecialchars($_GET['category'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label"><i class="fas fa-calendar me-2"></i>Dari</label>
                <input type="date" name="date_from" class="form-control" value="<?= $_GET['date_from'] ?? '' ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label"><i class="fas fa-calendar me-2"></i>Sampai</label>
                <input type="date" name="date_to" class="form-control" value="<?= $_GET['date_to'] ?? '' ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2 w-100">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="<?= ADMIN_BASE_URL ?>finance/index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo"></i>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- List Finance -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Transaksi Keuangan</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($finances)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Tipe</th>
                            <th>Deskripsi</th>
                            <th>Kategori</th>
                            <th>Jumlah</th>
                            <th>Dibuat Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($finances as $finance): ?>
                            <tr>
                                <td><?= formatDate($finance['created_at'], 'd/m/Y H:i') ?></td>
                                <td>
                                    <?php if ($finance['type'] == 'income'): ?>
                                        <span class="badge bg-success"><i class="fas fa-arrow-up me-1"></i>Pendapatan</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><i class="fas fa-arrow-down me-1"></i>Pengeluaran</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($finance['description']) ?></strong></td>
                                <td><?= htmlspecialchars($finance['category'] ?? '-') ?></td>
                                <td>
                                    <strong class="<?= $finance['type'] == 'income' ? 'text-success' : 'text-danger' ?>">
                                        <?= $finance['type'] == 'income' ? '+' : '-' ?><?= formatRupiah($finance['amount']) ?>
                                    </strong>
                                </td>
                                <td><?= htmlspecialchars($finance['created_by_name'] ?? '-') ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" onclick="editFinance(<?= $finance['id'] ?>, '<?= htmlspecialchars($finance['description'], ENT_QUOTES) ?>', <?= $finance['amount'] ?>, '<?= htmlspecialchars($finance['category'] ?? '', ENT_QUOTES) ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" onclick="deleteFinance(<?= $finance['id'] ?>)">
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
                <i class="fas fa-wallet fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">Tidak ada transaksi ditemukan</h5>
                <p class="text-muted">Mulai dengan menambahkan transaksi baru</p>
                <button type="button" class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#addFinanceModal">
                    <i class="fas fa-plus me-2"></i>Tambah Transaksi Pertama
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Add Finance -->
<div class="modal fade" id="addFinanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Tambah Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addFinanceForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tipe <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="">Pilih Tipe</option>
                            <option value="income">Pendapatan</option>
                            <option value="expense">Pengeluaran</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi <span class="text-danger">*</span></label>
                        <input type="text" name="description" class="form-control" required placeholder="Contoh: Pembelian bahan baku">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="category" class="form-control" placeholder="Contoh: bahan_baku, gaji, listrik">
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

<!-- Modal Edit Finance -->
<div class="modal fade" id="editFinanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editFinanceForm">
                <input type="hidden" id="editFinanceId" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Deskripsi <span class="text-danger">*</span></label>
                        <input type="text" id="editFinanceDescription" name="description" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <input type="number" id="editFinanceAmount" name="amount" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" id="editFinanceCategory" name="category" class="form-control">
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

<script>
function editFinance(id, description, amount, category) {
    document.getElementById('editFinanceId').value = id;
    document.getElementById('editFinanceDescription').value = description;
    document.getElementById('editFinanceAmount').value = amount;
    document.getElementById('editFinanceCategory').value = category || '';
    new bootstrap.Modal(document.getElementById('editFinanceModal')).show();
}

function deleteFinance(id) {
    if (confirm('Hapus transaksi ini? Tindakan ini tidak dapat dibatalkan.')) {
        fetch('<?= ADMIN_BASE_URL ?>api/finance_delete.php', {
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

// Add Finance Form
document.getElementById('addFinanceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    data.amount = parseFloat(data.amount);
    
    fetch('<?= ADMIN_BASE_URL ?>api/finance_create.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('addFinanceModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});

// Edit Finance Form
document.getElementById('editFinanceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    data.amount = parseFloat(data.amount);
    
    fetch('<?= ADMIN_BASE_URL ?>api/finance_update.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('editFinanceModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

<script>
// Charts - Pastikan Chart.js sudah di-load dari footer
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart === 'undefined') {
        console.error('Chart.js belum dimuat. Pastikan Chart.js di-include sebelum script ini.');
        return;
    }

    const dailyCtx = document.getElementById('dailyIncomeChart');
    if (dailyCtx) {
        const dailyData = <?= json_encode($dailyIncome) ?>;
        const labels = dailyData.map(d => {
            const date = new Date(d.date);
            return date.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });
        });
        const data = dailyData.map(d => parseFloat(d.total));

        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: data,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }

    const monthlyCtx = document.getElementById('monthlyIncomeChart');
    if (monthlyCtx) {
        const monthlyData = <?= json_encode($monthlyIncome) ?>;
        const labels = monthlyData.map(d => {
            const [year, month] = d.month.split('-');
            const date = new Date(year, month - 1);
            return date.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
        });
        const data = monthlyData.map(d => parseFloat(d.total));

        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: data,
                    backgroundColor: 'rgba(212, 175, 55, 0.8)',
                    borderColor: '#D4AF37',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>

