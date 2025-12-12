<?php
/**
 * Laporan Pesanan Selesai
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/ReportController.php';

$pageTitle = 'Laporan Pesanan';
$controller = new ReportController();

// Get filters
$filters = [
    'date_from' => $_GET['date_from'] ?? null,
    'date_to' => $_GET['date_to'] ?? null,
    'kasir_id' => $_GET['kasir_id'] ?? null,
    'jenis_transaksi' => $_GET['jenis_transaksi'] ?? null
];

$orders = $controller->getCompletedOrders($filters);
$chartData = $controller->getTransactionChart('month', 12);

// Get kasir list
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT id, nama FROM users WHERE role IN ('admin', 'kasir') ORDER BY nama");
$kasirList = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-chart-bar me-2"></i>Laporan Pesanan</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;">Laporan pesanan yang sudah selesai</p>
        </div>
        <div>
            <button type="button" class="btn btn-accent" onclick="exportReport()">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>
</div>

<!-- Grafik Transaksi -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Grafik Transaksi (12 Bulan Terakhir)</h5>
    </div>
    <div class="card-body">
        <div class="chart-container">
            <canvas id="transactionChart"></canvas>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="filter-section">
    <form method="GET" action="">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label"><i class="fas fa-calendar me-2"></i>Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control" value="<?= $filters['date_from'] ?? '' ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label"><i class="fas fa-calendar me-2"></i>Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control" value="<?= $filters['date_to'] ?? '' ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label"><i class="fas fa-user me-2"></i>Kasir</label>
                <select name="kasir_id" class="form-select">
                    <option value="">Semua Kasir</option>
                    <?php foreach ($kasirList as $kasir): ?>
                        <option value="<?= $kasir['id'] ?>" <?= ($filters['kasir_id'] ?? '') == $kasir['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kasir['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label"><i class="fas fa-utensils me-2"></i>Jenis Pesanan</label>
                <select name="jenis_transaksi" class="form-select">
                    <option value="">Semua Jenis</option>
                    <option value="Dine In" <?= ($filters['jenis_transaksi'] ?? '') == 'Dine In' ? 'selected' : '' ?>>Dine In</option>
                    <option value="Takeaway" <?= ($filters['jenis_transaksi'] ?? '') == 'Takeaway' ? 'selected' : '' ?>>Takeaway</option>
                </select>
            </div>
            <div class="col-md-12 d-flex">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="<?= ADMIN_BASE_URL ?>report/index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo"></i> Reset
                </a>
            </div>
        </div>
    </form>
</div>

<!-- List Orders -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Pesanan Selesai</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($orders)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th>Meja</th>
                            <th>Jenis</th>
                            <th>Total</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($order['invoice_no']) ?></strong></td>
                                <td><?= formatDate($order['created_at']) ?></td>
                                <td><?= htmlspecialchars($order['kasir_nama']) ?></td>
                                <td><?= htmlspecialchars($order['nomor_meja']) ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?= htmlspecialchars($order['jenis_transaksi']) ?>
                                    </span>
                                </td>
                                <td><strong><?= formatRupiah($order['grand_total']) ?></strong></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= ADMIN_BASE_URL ?>report/detail.php?id=<?= $order['id'] ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                        <a href="<?= ADMIN_BASE_URL ?>../kasir/print_bill.php?id=<?= $order['id'] ?>" target="_blank" class="btn btn-outline-info">
                                            <i class="fas fa-print"></i> Print
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-receipt fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">Tidak ada pesanan ditemukan</h5>
                <p class="text-muted">Belum ada pesanan yang selesai dalam periode ini</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Transaction Chart - Pastikan Chart.js sudah di-load dari footer
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart === 'undefined') {
        console.error('Chart.js belum dimuat. Pastikan Chart.js di-include sebelum script ini.');
        return;
    }

    const transactionCtx = document.getElementById('transactionChart');
    if (transactionCtx) {
    const chartData = <?= json_encode($chartData) ?>;
    const labels = chartData.map(d => {
        if (d.period.includes('-')) {
            const [year, month] = d.period.split('-');
            const date = new Date(year, month - 1);
            return date.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
        } else {
            const date = new Date(d.period);
            return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
        }
    });
    const data = chartData.map(d => parseFloat(d.total_pendapatan || 0));
    const counts = chartData.map(d => parseInt(d.jumlah_transaksi || 0));

    new Chart(transactionCtx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: data,
                backgroundColor: 'rgba(212, 175, 55, 0.8)',
                borderColor: '#D4AF37',
                borderWidth: 2,
                yAxisID: 'y'
            }, {
                label: 'Jumlah Transaksi',
                data: counts,
                type: 'line',
                borderColor: '#7B241C',
                backgroundColor: 'rgba(123, 36, 28, 0.1)',
                yAxisID: 'y1',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            if (context.datasetIndex === 0) {
                                return 'Pendapatan: Rp ' + context.parsed.y.toLocaleString('id-ID');
                            } else {
                                return 'Transaksi: ' + context.parsed.y + 'x';
                            }
                        }
                    }
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    beginAtZero: true,
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    }
});

function exportReport() {
    const params = new URLSearchParams(window.location.search);
    window.open('<?= ADMIN_BASE_URL ?>report/export.php?' + params.toString(), '_blank');
}
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

