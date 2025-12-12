<?php
/**
 * Order Baru - Kasir
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/KasirController.php';
require_once __DIR__ . '/../controllers/MenuController.php';
require_once __DIR__ . '/../controllers/MejaController.php';

AuthConfig::checkRole(['admin', 'kasir']);

$page_title = 'Order Baru';
$app_name = 'Sistem Kasir';
$css_file = 'assets/style.css';
$js_file = 'assets/kasir.js';

$kasirController = new KasirController();
$menuController = new MenuController();
$mejaController = new MejaController();

$menuList = $menuController->getAll();
$categories = $menuController->getCategories();
$mejaList = $mejaController->getAll();

include __DIR__ . '/../views/partials/header.php';
?>

<div class="kasir-container">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="text-gold mb-4">
                <i class="fas fa-plus-circle"></i> Order Baru
            </h2>
        </div>
    </div>

    <div class="row" style="overflow: visible !important;">
        <!-- Left Column: Menu & Meja Selection -->
        <div class="col-lg-9" style="overflow: visible !important;">
            <!-- Meja Selection - Diperkecil -->
            <div class="card mb-3">
                <div class="card-header" style="padding: 0.75rem;">
                    <i class="fas fa-chair"></i> Pilih Meja
                </div>
                <div class="card-body" style="padding: 1rem;">
                    <div id="selected-meja" class="alert alert-info mb-3"
                        style="font-size: 0.95rem; font-weight: 600; padding: 0.75rem;">
                        <i class="fas fa-info-circle me-2"></i> Belum ada meja dipilih
                    </div>
                    <div class="row" id="meja-container">
                        <?php foreach ($mejaList as $meja): ?>
                            <?php if ($meja['status'] === 'available' || $meja['status'] === 'reserved'): ?>
                                <div class="col-md-2 col-sm-3 col-4 mb-2">
                                    <div class="meja-card meja-<?= $meja['status'] ?>" id="meja-<?= $meja['id'] ?>"
                                        onclick="selectMeja(<?= htmlspecialchars(json_encode($meja)) ?>)">
                                        <div class="card-body text-center" style="padding: 0.75rem;">
                                            <i class="fas fa-chair fa-2x mb-2" style="color: var(--gold);"></i>
                                            <h5
                                                style="font-size: 1.1rem; font-weight: 700; color: var(--white) !important; margin-bottom: 0.5rem;">
                                                <?= htmlspecialchars($meja['nomor_meja']) ?>
                                            </h5>
                                            <p class="mb-1"
                                                style="font-size: 0.8rem; color: var(--text-secondary) !important; font-weight: 500;">
                                                <?= $meja['kapasitas'] ?> org
                                            </p>
                                            <span class="badge badge-<?= $meja['status'] ?>"
                                                style="font-size: 0.75rem; padding: 0.25rem 0.5rem;">
                                                <?= ucfirst($meja['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Menu Selection -->
            <div class="card menu-selection-card">
                <div class="card-header" style="flex-shrink: 0;">
                    <i class="fas fa-utensils"></i> Pilih Menu
                </div>
                <div class="card-body"
                    style="overflow: visible !important; height: auto !important; max-height: none !important;">
                    <!-- Search & Filter -->
                    <div class="row mb-3" style="flex-shrink: 0;">
                        <div class="col-md-6">
                            <input type="text" class="form-control" id="menu-search" placeholder="Cari menu..."
                                onkeyup="loadMenu(this.value)">
                        </div>
                        <div class="col-md-6">
                            <select class="form-select" id="menu-kategori" onchange="loadMenu('', this.value)">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Menu Grid -->
                    <div class="menu-grid" id="menu-container"
                        style="overflow: visible !important; height: auto !important; min-height: auto !important; max-height: none !important;">
                        <?php foreach ($menuList as $menu): ?>
                            <?php
                            // Helper function untuk mendapatkan path gambar - DIPERBAIKI
                            $getImagePath = function ($foto) {
                                if (empty($foto))
                                    return '';

                                // Bersihkan path dari backslash atau karakter aneh
                                $foto = str_replace('\\', '/', $foto);
                                $foto = trim($foto);

                                // Normalisasi: ganti spasi dengan underscore (karena file sebenarnya pakai underscore)
                                $foto = str_replace(' ', '_', $foto);

                                // Ambil filename saja (basename)
                                $filename = basename($foto);
                                $filename = str_replace(' ', '_', $filename);

                                // Cek apakah file ada di admin/uploads/menu_images/
                                $absolutePath = __DIR__ . '/../admin/uploads/menu_images/' . $filename;
                                if (file_exists($absolutePath)) {
                                    return '../admin/uploads/menu_images/' . $filename;
                                }

                                // Jika path sudah lengkap (admin/uploads/menu_images/...)
                                if (strpos($foto, 'admin/uploads/menu_images/') === 0) {
                                    $testPath = __DIR__ . '/../' . $foto;
                                    if (file_exists($testPath)) {
                                        return '../' . $foto;
                                    }
                                }

                                // Jika path dimulai dengan image/
                                if (strpos($foto, 'image/') === 0) {
                                    $testPath = __DIR__ . '/../' . $foto;
                                    if (file_exists($testPath)) {
                                        return '../' . $foto;
                                    }
                                }

                                // Default: coba dengan filename saja
                                return '../admin/uploads/menu_images/' . $filename;
                            };

                            $foto = $menu['foto'] ?? $menu['gambar'] ?? '';
                            $imagePath = $getImagePath($foto);
                            $hasImage = !empty($foto);
                            ?>
                            <div class="menu-card"
                                onclick="addToCart(<?= $menu['id'] ?>, '<?= htmlspecialchars($menu['nama_menu']) ?>', <?= $menu['harga_jual'] ?? $menu['harga'] ?>, '<?= htmlspecialchars($menu['foto'] ?? '') ?>')">
                                <?php if ($hasImage): ?>
                                    <div
                                        style="position: relative; width: 100%; height: 280px; min-height: 280px; max-height: 280px; overflow: hidden; border-radius: 15px; border: 4px solid rgba(212, 175, 55, 0.6); box-shadow: 0 6px 16px rgba(0, 0, 0, 0.7), 0 0 0 1px rgba(212, 175, 55, 0.1) inset; background: #1a1a1a;">
                                        <img src="<?= htmlspecialchars($imagePath) ?>"
                                            alt="<?= htmlspecialchars($menu['nama_menu'] ?? '') ?>" class="menu-card-image"
                                            style="width: 100%; height: 100%; object-fit: cover; object-position: center center; display: block; filter: brightness(1.15) contrast(1.2) saturate(1.2); transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); transform: scale(1);"
                                            loading="eager"
                                            onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                            onload="this.style.opacity='1';"
                                            onmouseover="this.style.transform='scale(1.05)'; this.style.filter='brightness(1.25) contrast(1.3) saturate(1.3)'; this.parentElement.style.borderColor='rgba(212, 175, 55, 0.9)'; this.parentElement.style.boxShadow='0 10px 30px rgba(212, 175, 55, 0.6), 0 0 0 2px rgba(212, 175, 55, 0.2) inset';"
                                            onmouseout="this.style.transform='scale(1)'; this.style.filter='brightness(1.15) contrast(1.2) saturate(1.2)'; this.parentElement.style.borderColor='rgba(212, 175, 55, 0.6)'; this.parentElement.style.boxShadow='0 6px 16px rgba(0, 0, 0, 0.7), 0 0 0 1px rgba(212, 175, 55, 0.1) inset';">
                                        <div class="menu-image-placeholder"
                                            style="display: none; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(212, 175, 55, 0.15) 0%, rgba(184, 148, 31, 0.15) 100%); border-radius: 15px; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                                            <i class="fas fa-utensils fa-3x" style="color: var(--gold); opacity: 0.5;"></i>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="menu-image-placeholder"
                                        style="width: 100%; height: 280px; min-height: 280px; max-height: 280px; background: linear-gradient(135deg, rgba(212, 175, 55, 0.15) 0%, rgba(184, 148, 31, 0.15) 100%); border-radius: 15px; border: 4px solid rgba(212, 175, 55, 0.5); box-shadow: 0 6px 16px rgba(0, 0, 0, 0.7); display: flex; align-items: center; justify-content: center; flex-direction: column;">
                                        <i class="fas fa-utensils fa-3x" style="color: var(--gold); opacity: 0.5;"></i>
                                    </div>
                                <?php endif; ?>
                                <h6 class="mt-2"
                                    style="font-size: 1.1rem; font-weight: 600; color: var(--white) !important; min-height: 3rem; display: flex; align-items: center;">
                                    <?= htmlspecialchars($menu['nama_menu']) ?>
                                </h6>
                                <p class="text-gold mb-0" style="font-size: 1.2rem; font-weight: 700; margin-top: 0.5rem;">
                                    Rp <?= number_format($menu['harga_jual'] ?? $menu['harga'], 0, ',', '.') ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Cart & Summary -->
        <div class="col-lg-3">
            <div class="cart-summary">
                <h4 class="text-gold mb-4" style="font-size: 1.75rem; font-weight: 700;">
                    <i class="fas fa-shopping-cart me-2"></i> Keranjang
                    <span class="badge bg-secondary ms-2" id="cart-count"
                        style="font-size: 1rem; padding: 0.5rem 0.75rem;">0</span>
                </h4>

                <!-- Cart Items -->
                <div id="cart-items" class="mb-4" style="max-height: 400px; overflow-y: auto;">
                    <p class="text-center text-muted" style="font-size: 1.1rem; padding: 2rem;">
                        <i class="fas fa-shopping-basket fa-2x mb-3 d-block" style="opacity: 0.3;"></i>
                        Keranjang kosong
                    </p>
                </div>

                <!-- Order Settings -->
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-cog me-2"></i> Pengaturan Order
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-percent me-1"></i> Pajak (%)
                            </label>
                            <input type="number" class="form-control form-control-lg" id="pajak-percent" value="0"
                                step="0.01" style="font-size: 1.1rem;">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-hand-holding-usd me-1"></i> Service (%)
                            </label>
                            <input type="number" class="form-control form-control-lg" id="service-percent" value="0"
                                step="0.01" style="font-size: 1.1rem;">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-tag me-1"></i> Diskon (%)
                            </label>
                            <input type="number" class="form-control form-control-lg" id="diskon-percent" value="0"
                                step="0.01" style="font-size: 1.1rem;">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-money-bill-wave me-1"></i> Diskon (Rp)
                            </label>
                            <input type="number" class="form-control form-control-lg" id="diskon-nominal" value="0"
                                style="font-size: 1.1rem;">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-plus-circle me-1"></i> Charge Tambahan (Rp)
                            </label>
                            <input type="number" class="form-control form-control-lg" id="charge-tambahan" value="0"
                                style="font-size: 1.1rem;">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-sticky-note me-1"></i> Catatan
                            </label>
                            <textarea class="form-control" id="order-catatan" rows="3"
                                style="font-size: 1rem; resize: vertical;"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Total -->
                <div class="card mb-4"
                    style="border: 3px solid var(--gold); background: linear-gradient(135deg, rgba(212, 175, 55, 0.1) 0%, rgba(184, 148, 31, 0.1) 100%);">
                    <div class="card-body text-center">
                        <p class="mb-2"
                            style="font-size: 1.1rem; color: var(--text-secondary) !important; font-weight: 600;">
                            TOTAL PEMBAYARAN
                        </p>
                        <h3 class="text-gold mb-0" style="font-size: 2.5rem; font-weight: 700;">
                            Rp <span id="cart-total">0</span>
                        </h3>
                    </div>
                </div>

                <!-- Action Buttons -->
                <button class="btn btn-gold w-100 mb-3" onclick="createOrder(); return false;"
                    style="font-size: 1.2rem; padding: 1rem; font-weight: 700;">
                    <i class="fas fa-check-circle me-2"></i> Buat Order
                </button>
                <button class="btn btn-outline-gold w-100" onclick="location.reload()"
                    style="font-size: 1.1rem; padding: 0.875rem; font-weight: 600;">
                    <i class="fas fa-redo me-2"></i> Reset
                </button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>