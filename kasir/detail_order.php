<?php
/**
 * Detail Order - Kasir
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/KasirController.php';

AuthConfig::checkRole(['admin', 'kasir']);

$page_title = 'Detail Order';
$app_name = 'Sistem Kasir';
$css_file = 'assets/style.css';
$js_file = 'assets/kasir.js';

$transaksi_id = $_GET['id'] ?? null;

if (!$transaksi_id) {
    header('Location: index.php');
    exit;
}

$controller = new KasirController();
$order = $controller->getOrderDetail($transaksi_id);

if (!$order) {
    header('Location: index.php');
    exit;
}

include __DIR__ . '/../views/partials/header.php';
?>

<div class="kasir-container">
    <div class="row mb-4">
        <div class="col-12">
            <a href="pesanan_aktif.php" class="btn btn-outline-gold mb-3">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
            <h2 class="text-gold mb-4">
                <i class="fas fa-file-invoice"></i> Detail Order:
                <?= htmlspecialchars($order['kode_transaksi'] ?? 'N/A') ?>
            </h2>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Order Info -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-info-circle"></i> Informasi Order
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-3" style="font-size: 1.1rem; color: var(--text-secondary) !important;">
                                <i class="fas fa-receipt me-2" style="color: var(--gold);"></i>
                                <strong style="color: var(--gold) !important;">Kode Transaksi:</strong>
                                <span
                                    style="color: var(--white) !important; font-weight: 600;"><?= htmlspecialchars($order['kode_transaksi'] ?? 'N/A') ?></span>
                            </p>
                            <p class="mb-3" style="font-size: 1.1rem; color: var(--text-secondary) !important;">
                                <i class="fas fa-chair me-2" style="color: var(--gold);"></i>
                                <strong style="color: var(--gold) !important;">Meja:</strong>
                                <span
                                    style="color: var(--white) !important; font-weight: 600;"><?= htmlspecialchars($order['nomor_meja'] ?? 'N/A') ?></span>
                            </p>
                            <p class="mb-3" style="font-size: 1.1rem; color: var(--text-secondary) !important;">
                                <i class="fas fa-user me-2" style="color: var(--gold);"></i>
                                <strong style="color: var(--gold) !important;">Kasir:</strong>
                                <span
                                    style="color: var(--white) !important; font-weight: 600;"><?= htmlspecialchars($order['kasir_nama'] ?? 'N/A') ?></span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-3" style="font-size: 1.1rem; color: var(--text-secondary) !important;">
                                <i class="fas fa-info-circle me-2" style="color: var(--gold);"></i>
                                <strong style="color: var(--gold) !important;">Status:</strong>
                                <span
                                    class="badge status-badge badge-<?= $order['status_transaksi'] ?? $order['status'] ?>"
                                    style="font-size: 1rem; padding: 0.75rem 1.25rem;">
                                    <?= ucfirst($order['status_transaksi'] ?? $order['status'] ?? 'new') ?>
                                </span>
                            </p>
                            <p class="mb-3" style="font-size: 1.1rem; color: var(--text-secondary) !important;">
                                <i class="fas fa-calendar me-2" style="color: var(--gold);"></i>
                                <strong style="color: var(--gold) !important;">Tanggal:</strong>
                                <span
                                    style="color: var(--white) !important; font-weight: 600;"><?= date('d/m/Y H:i', strtotime($order['jam_dibuat'] ?? $order['created_at'] ?? 'now')) ?></span>
                            </p>
                            <?php if ($order['jam_selesai'] ?? $order['updated_at']): ?>
                                <p class="mb-3" style="font-size: 1.1rem; color: var(--text-secondary) !important;">
                                    <i class="fas fa-check-circle me-2" style="color: var(--gold);"></i>
                                    <strong style="color: var(--gold) !important;">Selesai:</strong>
                                    <span
                                        style="color: var(--white) !important; font-weight: 600;"><?= date('d/m/Y H:i', strtotime($order['jam_selesai'] ?? $order['updated_at'])) ?></span>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-list"></i> Daftar Item
                </div>
                <div class="card-body">
                    <div class="table-responsive" style="overflow-x: auto; width: 100%;">
                        <table class="table table-dark" style="width: 100%; table-layout: auto; min-width: 800px;">
                            <thead>
                                <tr>
                                    <th style="min-width: 200px; white-space: nowrap;">Menu</th>
                                    <th style="min-width: 80px; text-align: center; white-space: nowrap;">Qty</th>
                                    <th style="min-width: 120px; text-align: right; white-space: nowrap;">Harga</th>
                                    <th style="min-width: 140px; text-align: right; white-space: nowrap;">Subtotal</th>
                                    <th style="min-width: 120px; text-align: center; white-space: nowrap;">Status</th>
                                    <th style="min-width: 150px; white-space: normal; word-wrap: break-word;">Catatan
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order['items'] ?? [] as $item): ?>
                                    <tr>
                                        <td
                                            style="font-size: 1.05rem; font-weight: 600; color: var(--white) !important; white-space: normal; word-wrap: break-word; max-width: 250px;">
                                            <i class="fas fa-utensils me-2" style="color: var(--gold);"></i>
                                            <?= htmlspecialchars($item['nama_menu']) ?>
                                        </td>
                                        <td
                                            style="font-size: 1.05rem; color: var(--text-secondary) !important; font-weight: 600; text-align: center; white-space: nowrap;">
                                            <?= $item['qty'] ?>
                                        </td>
                                        <td
                                            style="font-size: 1.05rem; color: var(--text-secondary) !important; text-align: right; white-space: nowrap;">
                                            Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?>
                                        </td>
                                        <td
                                            style="font-size: 1.1rem; color: var(--gold) !important; font-weight: 700; text-align: right; white-space: nowrap;">
                                            Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                                        </td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            <span class="badge badge-<?= $item['status_item'] ?>"
                                                style="font-size: 0.95rem; padding: 0.6rem 1rem; display: inline-block;">
                                                <?= ucfirst($item['status_item']) ?>
                                            </span>
                                        </td>
                                        <td
                                            style="font-size: 1rem; color: var(--text-secondary) !important; font-style: italic; white-space: normal; word-wrap: break-word; max-width: 200px;">
                                            <?= !empty($item['catatan']) ? '<i class="fas fa-sticky-note me-1" style="color: var(--gold);"></i>' . htmlspecialchars($item['catatan']) : '-' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Order Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-calculator"></i> Ringkasan
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3" style="font-size: 1.05rem;">
                        <span style="color: var(--text-secondary) !important; font-weight: 500;">
                            <i class="fas fa-calculator me-2" style="color: var(--gold);"></i>Subtotal:
                        </span>
                        <span style="color: var(--white) !important; font-weight: 600;">
                            Rp <?= number_format($order['subtotal'] ?? 0, 0, ',', '.') ?>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between mb-3" style="font-size: 1.05rem;">
                        <span style="color: var(--text-secondary) !important; font-weight: 500;">
                            <i class="fas fa-percent me-2" style="color: var(--gold);"></i>Pajak:
                        </span>
                        <span style="color: var(--white) !important; font-weight: 600;">
                            Rp <?= number_format($order['pajak'] ?? 0, 0, ',', '.') ?>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between mb-3" style="font-size: 1.05rem;">
                        <span style="color: var(--text-secondary) !important; font-weight: 500;">
                            <i class="fas fa-hand-holding-usd me-2" style="color: var(--gold);"></i>Service:
                        </span>
                        <span style="color: var(--white) !important; font-weight: 600;">
                            Rp <?= number_format($order['service'] ?? 0, 0, ',', '.') ?>
                        </span>
                    </div>
                    <?php if (($order['diskon_nominal'] ?? 0) > 0 || ($order['diskon_percent'] ?? 0) > 0): ?>
                        <div class="d-flex justify-content-between mb-3" style="font-size: 1.05rem;">
                            <span style="color: var(--text-secondary) !important; font-weight: 500;">
                                <i class="fas fa-tag me-2" style="color: #dc3545;"></i>Diskon:
                            </span>
                            <span style="color: #dc3545 !important; font-weight: 700;">
                                - Rp
                                <?= number_format(($order['diskon_nominal'] ?? 0) + (($order['subtotal'] ?? 0) * (($order['diskon_percent'] ?? 0) / 100)), 0, ',', '.') ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    <?php if (($order['charge_tambahan'] ?? 0) > 0): ?>
                        <div class="d-flex justify-content-between mb-3" style="font-size: 1.05rem;">
                            <span style="color: var(--text-secondary) !important; font-weight: 500;">
                                <i class="fas fa-plus-circle me-2" style="color: var(--gold);"></i>Charge Tambahan:
                            </span>
                            <span style="color: var(--white) !important; font-weight: 600;">
                                Rp <?= number_format($order['charge_tambahan'], 0, ',', '.') ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    <hr style="border-color: rgba(212, 175, 55, 0.3); margin: 1.5rem 0;">
                    <div class="d-flex justify-content-between align-items-center"
                        style="padding: 1rem; background: rgba(212, 175, 55, 0.1); border-radius: 10px;">
                        <strong style="font-size: 1.3rem; color: var(--gold) !important; font-weight: 700;">
                            <i class="fas fa-money-bill-wave me-2"></i>Grand Total:
                        </strong>
                        <strong class="text-gold" style="font-size: 1.75rem; font-weight: 700;">
                            Rp <?= number_format($order['grand_total'] ?? $order['total_harga'] ?? 0, 0, ',', '.') ?>
                        </strong>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-cog"></i> Aksi
                </div>
                <div class="card-body">
                    <?php
                    $status = $order['status_transaksi'] ?? $order['status'] ?? 'new';
                    ?>
                    <?php if ($status === 'ready' || $status === 'served'): ?>
                        <button class="btn btn-gold w-100 mb-3" onclick="openBillingModal(<?= $order['id'] ?>)"
                            style="font-size: 1.15rem; padding: 1rem; font-weight: 700;">
                            <i class="fas fa-money-bill-wave me-2"></i> Billing
                        </button>
                    <?php endif; ?>

                    <button class="btn btn-outline-gold w-100 mb-3" onclick="printBill(<?= $order['id'] ?>)"
                        style="font-size: 1.1rem; padding: 0.875rem; font-weight: 600;">
                        <i class="fas fa-print me-2"></i> Print Bill
                    </button>

                    <?php if ($status !== 'done' && $status !== 'selesai'): ?>
                        <button class="btn btn-outline-danger w-100" onclick="cancelOrder(<?= $order['id'] ?>)"
                            style="font-size: 1.1rem; padding: 0.875rem; font-weight: 600;">
                            <i class="fas fa-times-circle me-2"></i> Batalkan Order
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Billing Modal -->
<div class="modal fade" id="billingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Billing</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Metode Pembayaran</label>
                    <select class="form-select" id="billing-metode" onchange="toggleCashInput()">
                        <option value="cash">Cash</option>
                        <option value="debit">Debit</option>
                        <option value="kredit">Kredit</option>
                        <option value="transfer">Transfer</option>
                        <option value="qris">QRIS</option>
                        <option value="ewallet">E-Wallet</option>
                    </select>
                </div>

                <!-- Cash Input (hanya muncul jika metode = cash) -->
                <div id="cash-input-section" style="display: none;">
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-money-bill-wave me-2"></i>Uang yang Diberikan
                        </label>
                        <input type="number" class="form-control form-control-lg" id="uang-diberikan" placeholder="0"
                            min="0" step="1000" oninput="calculateKembalian()"
                            style="font-size: 1.2rem; font-weight: 600;">
                    </div>
                    <div class="mb-3">
                        <div class="card" style="background: rgba(212, 175, 55, 0.1); border: 2px solid var(--gold);">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span
                                        style="font-size: 1.1rem; font-weight: 600; color: var(--text-secondary) !important;">
                                        <i class="fas fa-calculator me-2" style="color: var(--gold);"></i>Total
                                        Pembayaran:
                                    </span>
                                    <span id="total-pembayaran"
                                        style="font-size: 1.3rem; font-weight: 700; color: var(--gold) !important;">
                                        Rp
                                        <?= number_format($order['grand_total'] ?? $order['total_harga'] ?? 0, 0, ',', '.') ?>
                                    </span>
                                </div>
                                <hr style="border-color: var(--gold); margin: 10px 0;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span
                                        style="font-size: 1.1rem; font-weight: 600; color: var(--text-secondary) !important;">
                                        <i class="fas fa-coins me-2" style="color: var(--gold);"></i>Kembalian:
                                    </span>
                                    <span id="kembalian-display"
                                        style="font-size: 1.5rem; font-weight: 700; color: var(--success) !important;">
                                        Rp 0
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-gold" onclick="processBilling(<?= $order['id'] ?>)">Proses</button>
            </div>
        </div>
    </div>
</div>

<script>
    const grandTotal = <?= $order['grand_total'] ?? $order['total_harga'] ?? 0 ?>;

    function openBillingModal(transaksiId) {
        // Reset form
        $('#uang-diberikan').val('');
        $('#kembalian-display').text('Rp 0');
        toggleCashInput();
        $('#billingModal').modal('show');
    }

    function toggleCashInput() {
        const metode = $('#billing-metode').val();
        if (metode === 'cash') {
            $('#cash-input-section').slideDown();
            $('#uang-diberikan').focus();
        } else {
            $('#cash-input-section').slideUp();
            $('#uang-diberikan').val('');
            $('#kembalian-display').text('Rp 0');
        }
    }

    function calculateKembalian() {
        const uangDiberikan = parseFloat($('#uang-diberikan').val()) || 0;
        const kembalian = uangDiberikan - grandTotal;

        if (kembalian < 0) {
            $('#kembalian-display').css('color', 'var(--danger)');
            $('#kembalian-display').text('Rp ' + Math.abs(kembalian).toLocaleString('id-ID') + ' (Kurang)');
        } else {
            $('#kembalian-display').css('color', 'var(--success)');
            $('#kembalian-display').text('Rp ' + kembalian.toLocaleString('id-ID'));
        }
    }

    function processBilling(transaksiId) {
        const metode = $('#billing-metode').val();
        const uangDiberikan = parseFloat($('#uang-diberikan').val()) || 0;
        const kembalian = uangDiberikan - grandTotal;

        // Validasi jika cash
        if (metode === 'cash') {
            if (uangDiberikan <= 0) {
                alert('Masukkan uang yang diberikan!');
                $('#uang-diberikan').focus();
                return;
            }
            if (kembalian < 0) {
                if (!confirm('Uang yang diberikan kurang. Lanjutkan pembayaran?')) {
                    return;
                }
            }
        }

        const data = {
            transaksi_id: transaksiId,
            status: 'billing',
            metode_pembayaran: metode
        };

        // Tambahkan uang_diberikan dan kembalian jika cash
        if (metode === 'cash') {
            data.uang_diberikan = uangDiberikan;
            data.kembalian = kembalian;
        }

        $.ajax({
            url: '../api/update_status.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function (response) {
                if (response.success) {
                    alert('Billing berhasil!');
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function () {
                alert('Error: Terjadi kesalahan saat memproses billing');
            }
        });
    }

    function cancelOrder(transaksiId) {
        if (!confirm('Yakin ingin membatalkan order ini?')) return;

        $.ajax({
            url: '../api/update_status.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                transaksi_id: transaksiId,
                status: 'done'
            }),
            success: function (response) {
                if (response.success) {
                    alert('Order dibatalkan');
                    location.href = 'pesanan_aktif.php';
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>