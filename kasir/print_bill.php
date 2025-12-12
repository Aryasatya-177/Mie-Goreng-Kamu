<?php
/**
 * Print Bill - Kasir
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/KasirController.php';

AuthConfig::checkRole(['admin', 'kasir']);

$transaksi_id = $_GET['id'] ?? null;

if (!$transaksi_id) {
    die('Transaksi ID tidak valid');
}

$controller = new KasirController();
$order = $controller->getOrderDetail($transaksi_id);

if (!$order) {
    die('Transaksi tidak ditemukan');
}

// Calculate totals
$subtotal = $order['subtotal'] ?? 0;
$pajak = $order['pajak'] ?? 0;
$service = $order['service'] ?? 0;
$diskon_nominal = $order['diskon_nominal'] ?? 0;
$diskon_percent = $order['diskon_percent'] ?? 0;
$charge_tambahan = $order['charge_tambahan'] ?? 0;
$grand_total = $order['grand_total'] ?? $order['total_harga'] ?? 0;

// Calculate discount
$diskon_total = $diskon_nominal + ($subtotal * ($diskon_percent / 100));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk - <?= htmlspecialchars($order['kode_transaksi'] ?? 'N/A') ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.4;
            color: #000;
            background: #fff;
            padding: 20px;
        }

        .print-container {
            max-width: 80mm;
            margin: 0 auto;
            background: #fff;
        }

        .bill-header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }

        .bill-header h1 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .bill-header p {
            font-size: 10px;
            margin: 2px 0;
        }

        .bill-info {
            margin-bottom: 15px;
        }

        .bill-info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 11px;
        }

        .bill-info-label {
            font-weight: bold;
        }

        .bill-items {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 10px 0;
            margin: 15px 0;
        }

        .bill-item {
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px dotted #ccc;
        }

        .bill-item:last-child {
            border-bottom: none;
        }

        .item-name {
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 3px;
        }

        .item-detail {
            font-size: 10px;
            color: #333;
            display: flex;
            justify-content: space-between;
            margin-top: 3px;
        }

        .item-note {
            font-size: 9px;
            color: #666;
            font-style: italic;
            margin-top: 3px;
        }

        .bill-summary {
            margin-top: 15px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 11px;
        }

        .summary-row.total {
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 8px 0;
            margin: 10px 0;
            font-weight: bold;
            font-size: 14px;
        }

        .kembalian-positive {
            background-color: rgba(40, 167, 69, 0.1);
            padding: 8px;
            border-radius: 4px;
        }

        .kembalian-negative {
            background-color: rgba(220, 53, 69, 0.1);
            padding: 8px;
            border-radius: 4px;
        }

        .bill-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 2px dashed #000;
            font-size: 10px;
        }

        .bill-footer p {
            margin: 5px 0;
        }

        .no-print {
            display: none;
        }

        @media print {
            body {
                padding: 0;
            }

            .print-container {
                max-width: 100%;
            }

            .no-print {
                display: none !important;
            }

            @page {
                size: 80mm auto;
                margin: 0;
            }
        }

        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #d4af37;
            color: #000;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
            z-index: 1000;
        }

        .print-button:hover {
            background: #b8941f;
        }
    </style>
</head>

<body>
    <button class="print-button no-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print
    </button>

    <div class="print-container">
        <!-- Header -->
        <div class="bill-header">
            <h1>Mie Goreng Kamu</h1>
            <p>Jalan Deket Telkom</p>
            <p>Telp: 085717202328</p>
            <p>================================</p>
        </div>

        <!-- Info Transaksi -->
        <div class="bill-info">
            <div class="bill-info-row">
                <span class="bill-info-label">Kode:</span>
                <span><?= htmlspecialchars($order['kode_transaksi'] ?? 'N/A') ?></span>
            </div>
            <div class="bill-info-row">
                <span class="bill-info-label">Meja:</span>
                <span><?= htmlspecialchars($order['nomor_meja'] ?? 'N/A') ?></span>
            </div>
            <div class="bill-info-row">
                <span class="bill-info-label">Kasir:</span>
                <span><?= htmlspecialchars($order['kasir_nama'] ?? 'N/A') ?></span>
            </div>
            <div class="bill-info-row">
                <span class="bill-info-label">Tanggal:</span>
                <span><?= date('d/m/Y H:i', strtotime($order['jam_dibuat'] ?? $order['created_at'] ?? 'now')) ?></span>
            </div>
        </div>

        <!-- Items -->
        <div class="bill-items">
            <?php foreach ($order['items'] ?? [] as $item): ?>
                <div class="bill-item">
                    <div class="item-name"><?= htmlspecialchars($item['nama_menu']) ?></div>
                    <div class="item-detail">
                        <span><?= $item['qty'] ?> x Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></span>
                        <span><strong>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></strong></span>
                    </div>
                    <?php if (!empty($item['catatan'])): ?>
                        <div class="item-note">Note: <?= htmlspecialchars($item['catatan']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Summary -->
        <div class="bill-summary">
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
            </div>
            <?php if ($pajak > 0): ?>
                <div class="summary-row">
                    <span>Pajak:</span>
                    <span>Rp <?= number_format($pajak, 0, ',', '.') ?></span>
                </div>
            <?php endif; ?>
            <?php if ($service > 0): ?>
                <div class="summary-row">
                    <span>Service:</span>
                    <span>Rp <?= number_format($service, 0, ',', '.') ?></span>
                </div>
            <?php endif; ?>
            <?php if ($diskon_total > 0): ?>
                <div class="summary-row">
                    <span>Diskon:</span>
                    <span>- Rp <?= number_format($diskon_total, 0, ',', '.') ?></span>
                </div>
            <?php endif; ?>
            <?php if ($charge_tambahan > 0): ?>
                <div class="summary-row">
                    <span>Charge Tambahan:</span>
                    <span>Rp <?= number_format($charge_tambahan, 0, ',', '.') ?></span>
                </div>
            <?php endif; ?>
            <div class="summary-row total">
                <span>TOTAL HARGA:</span>
                <span>Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
            </div>
            <?php if (!empty($order['metode_pembayaran'])): ?>
                <div class="summary-row" style="margin-top: 10px; border-top: 1px dashed #000; padding-top: 8px;">
                    <span>Metode Pembayaran:</span>
                    <span><strong><?= strtoupper($order['metode_pembayaran']) ?></strong></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($order['uang_diberikan']) && $order['uang_diberikan'] > 0): ?>
                <div class="summary-row" style="margin-top: 8px;">
                    <span>Uang Diberikan:</span>
                    <span><strong>Rp <?= number_format($order['uang_diberikan'], 0, ',', '.') ?></strong></span>
                </div>
            <?php endif; ?>
            <?php if (isset($order['kembalian']) && $order['kembalian'] !== null): ?>
                <?php
                $kembalian = floatval($order['kembalian']);
                $kembalianClass = $kembalian >= 0 ? 'kembalian-positive' : 'kembalian-negative';
                ?>
                <div class="summary-row <?= $kembalianClass ?>"
                    style="border-top: 2px dashed #000; padding-top: 10px; margin-top: 10px; font-size: 13px;">
                    <span><strong>KEMBALIAN:</strong></span>
                    <span
                        style="font-size: 1.3em; font-weight: bold; <?= $kembalian >= 0 ? 'color: #28a745;' : 'color: #dc3545;' ?>">
                        <?php if ($kembalian >= 0): ?>
                            Rp <?= number_format($kembalian, 0, ',', '.') ?>
                        <?php else: ?>
                            Rp <?= number_format(abs($kembalian), 0, ',', '.') ?> (Kurang)
                        <?php endif; ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="bill-footer">
            <p>================================</p>
            <p><strong>Terima Kasih</strong></p>
            <p>Selamat Menikmati</p>
            <p>================================</p>
            <p style="margin-top: 10px; font-size: 9px;">
                Struk ini adalah bukti pembayaran yang sah
            </p>
        </div>
    </div>

    <script>
        // Auto print when page loads
        window.onload = function () {
            setTimeout(function () {
                window.print();
            }, 500);
        };
    </script>
</body>

</html>