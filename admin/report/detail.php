<?php
/**
 * Detail Pesanan
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/ReportController.php';

$pageTitle = 'Detail Pesanan';
$controller = new ReportController();

$order_id = $_GET['id'] ?? null;
if (!$order_id) {
    header('Location: ' . ADMIN_BASE_URL . 'report/index.php');
    exit;
}

$orderDetail = $controller->getOrderDetail($order_id);
if (!$orderDetail) {
    header('Location: ' . ADMIN_BASE_URL . 'report/index.php');
    exit;
}

$order = $orderDetail['order'];
$items = $orderDetail['items'];

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-receipt me-2"></i>Detail Pesanan</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;">Invoice: #<?= htmlspecialchars($order['invoice_no'] ?? 'ORD-' . $order['id']) ?></p>
        </div>
        <div>
            <a href="<?= ADMIN_BASE_URL ?>../kasir/print_bill.php?id=<?= $order['id'] ?>" target="_blank" class="btn btn-accent">
                <i class="fas fa-print"></i> Print Bill
            </a>
            <a href="<?= ADMIN_BASE_URL ?>report/index.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Item Pesanan</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Qty</th>
                                <th>Harga</th>
                                <th>Subtotal</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($item['nama_menu'] ?? 'Menu') ?></strong></td>
                                    <td><?= $item['qty'] ?></td>
                                    <td><?= formatRupiah($item['harga'] ?? 0) ?></td>
                                    <td><strong><?= formatRupiah($item['subtotal'] ?? 0) ?></strong></td>
                                    <td><?= htmlspecialchars($item['catatan'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi Pesanan</h5>
            </div>
            <div class="card-body">
                <p><strong>Invoice:</strong><br>#<?= htmlspecialchars($order['invoice_no'] ?? 'ORD-' . $order['id']) ?></p>
                <p><strong>Tanggal:</strong><br><?= formatDate($order['created_at'] ?? $order['jam_dibuat'] ?? 'now') ?></p>
                <p><strong>Kasir:</strong><br><?= htmlspecialchars($order['kasir_nama'] ?? 'Guest') ?></p>
                <p><strong>Meja:</strong><br><?= htmlspecialchars($order['nomor_meja'] ?? '-') ?></p>
                <p><strong>Jenis:</strong><br><?= htmlspecialchars($order['jenis_transaksi'] ?? 'Dine In') ?></p>
                <p><strong>Status:</strong><br><?= getStatusBadge($order['status'] ?? 'done') ?></p>
                <hr>
                <p><strong>Subtotal:</strong><br><?= formatRupiah($order['subtotal'] ?? 0) ?></p>
                <p><strong>Pajak:</strong><br><?= formatRupiah($order['pajak'] ?? 0) ?></p>
                <p><strong>Service:</strong><br><?= formatRupiah($order['service'] ?? 0) ?></p>
                <p><strong>Diskon:</strong><br><?= formatRupiah($order['diskon'] ?? 0) ?></p>
                <p><strong>Total:</strong><br><strong class="text-success" style="font-size: 1.2rem;"><?= formatRupiah($order['grand_total'] ?? $order['total_harga'] ?? 0) ?></strong></p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

