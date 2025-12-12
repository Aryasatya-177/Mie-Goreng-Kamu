<?php
/**
 * Manajemen Menu Restoran
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/MenuController.php';

$pageTitle = 'Manajemen Menu';
$controller = new AdminMenuController();
$data = $controller->index();

$menus = $data['menus'];
$categories = $data['categories'];
$top3 = $data['top3'];

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-utensils me-2"></i>Daftar Menu</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;">Kelola menu restoran Anda</p>
        </div>
        <a href="<?= ADMIN_BASE_URL ?>menu/create.php" class="btn btn-accent">
            <i class="fas fa-plus"></i> Tambah Menu
        </a>
    </div>
</div>

<!-- Filter -->
<div class="filter-section">
    <form method="GET" action="">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label"><i class="fas fa-tags me-2"></i>Kategori</label>
                <select name="kategori" class="form-select">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= ($_GET['kategori'] ?? '') == $cat ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label"><i class="fas fa-toggle-on me-2"></i>Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="active" <?= ($_GET['status'] ?? '') == 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($_GET['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2 w-100">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="<?= ADMIN_BASE_URL ?>menu/index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo"></i>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- List Menu -->
<?php if (!empty($menus)): ?>
    <div class="menu-card-grid">
        <?php foreach ($menus as $menu): ?>
            <div class="menu-card-item">
                <?php 
                $imagePath = $menu['gambar'] ?? $menu['foto'] ?? null;
                $imgSrc = null;
                $hasImage = false;
                
                if ($imagePath): 
                    // Handle path yang berbeda
                    // Dari admin/menu/index.php ke root: ../../ (naik 2 level)
                    if (strpos($imagePath, 'admin/uploads/menu_images/') === 0) {
                        // Path sudah lengkap: admin/uploads/menu_images/filename.jpg
                        // Dari admin/menu/ ke root: ../../, lalu tambahkan path
                        $imgSrc = '../../' . $imagePath;
                        $absolutePath = __DIR__ . '/../../' . $imagePath;
                        $hasImage = file_exists($absolutePath);
                    } elseif (strpos($imagePath, 'uploads/menu_images/') === 0) {
                        // Path: uploads/menu_images/filename.jpg
                        $imgSrc = '../../' . $imagePath;
                        $absolutePath = __DIR__ . '/../../' . $imagePath;
                        $hasImage = file_exists($absolutePath);
                    } elseif (strpos($imagePath, 'image/') === 0) {
                        // Path lama: image/filename.jpg
                        $imgSrc = '../../' . $imagePath;
                        $absolutePath = __DIR__ . '/../../' . $imagePath;
                        $hasImage = file_exists($absolutePath);
                    } elseif (strpos($imagePath, 'admin/') === 0) {
                        // Path dengan admin/: admin/...
                        $imgSrc = '../../' . $imagePath;
                        $absolutePath = __DIR__ . '/../../' . $imagePath;
                        $hasImage = file_exists($absolutePath);
                    } else {
                        // Hanya filename, coba beberapa lokasi
                        // Coba di admin/uploads/menu_images/
                        $absolutePath = __DIR__ . '/../uploads/menu_images/' . $imagePath;
                        if (file_exists($absolutePath)) {
                            $imgSrc = '../uploads/menu_images/' . $imagePath;
                            $hasImage = true;
                        } else {
                            // Coba di image/ (di root)
                            $absolutePath = __DIR__ . '/../../image/' . $imagePath;
                            if (file_exists($absolutePath)) {
                                $imgSrc = '../../image/' . $imagePath;
                                $hasImage = true;
                            } else {
                                // Coba langsung di admin/uploads/menu_images/ dengan path lengkap
                                $absolutePath = __DIR__ . '/../../admin/uploads/menu_images/' . $imagePath;
                                if (file_exists($absolutePath)) {
                                    $imgSrc = '../../admin/uploads/menu_images/' . $imagePath;
                                    $hasImage = true;
                                }
                            }
                        }
                    }
                endif;
                
                if ($hasImage && $imgSrc): ?>
                    <img src="<?= htmlspecialchars($imgSrc) ?>" class="menu-card-image" alt="<?= htmlspecialchars($menu['nama_menu'] ?? '') ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="menu-card-placeholder" style="display:none;">
                        <i class="fas fa-utensils fa-3x"></i>
                    </div>
                <?php else: ?>
                    <div class="menu-card-placeholder">
                        <i class="fas fa-utensils fa-3x"></i>
                    </div>
                <?php endif; ?>
                
                <div class="menu-card-body">
                    <h5 class="menu-card-title"><?= htmlspecialchars($menu['nama_menu']) ?></h5>
                    <div class="menu-card-price"><?= formatRupiah($menu['harga'] ?? $menu['harga_jual'] ?? 0) ?></div>
                    
                    <div class="menu-card-badges">
                        <?php if ($menu['kategori']): ?>
                            <span class="badge bg-info">
                                <i class="fas fa-tag"></i> <?= htmlspecialchars($menu['kategori']) ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($menu['status']): ?>
                            <?= getStatusBadge($menu['status']) ?>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($menu['deskripsi']): ?>
                        <p class="menu-card-description"><?= htmlspecialchars(substr($menu['deskripsi'], 0, 100)) ?><?= strlen($menu['deskripsi']) > 100 ? '...' : '' ?></p>
                    <?php endif; ?>
                    
                    <div class="menu-card-actions">
                        <a href="<?= ADMIN_BASE_URL ?>menu/edit.php?id=<?= $menu['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit Menu">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="<?= ADMIN_BASE_URL ?>menu/stats.php?id=<?= $menu['id'] ?>" class="btn btn-sm btn-outline-info" title="Lihat Statistik">
                            <i class="fas fa-chart-bar"></i> Stats
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteMenu(<?= $menu['id'] ?>)" title="Hapus Menu">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-utensils fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">Tidak ada menu ditemukan</h5>
            <p class="text-muted">Mulai dengan menambahkan menu baru</p>
            <a href="<?= ADMIN_BASE_URL ?>menu/create.php" class="btn btn-primary mt-3">
                <i class="fas fa-plus me-2"></i>Tambah Menu Pertama
            </a>
        </div>
    </div>
<?php endif; ?>

<script>
function deleteMenu(id) {
    if (confirm('Hapus menu ini? Menu akan dihapus permanen jika tidak digunakan dalam transaksi.')) {
        fetch('<?= ADMIN_BASE_URL ?>api/menu_delete.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id})
        })
        .then(res => {
            if (!res.ok) {
                throw new Error('HTTP error! status: ' + res.status);
            }
            return res.json();
        })
        .then(data => {
            if (data.success) {
                if (data.soft_delete) {
                    alert('Menu dinonaktifkan karena masih digunakan dalam transaksi. Menu tidak akan muncul di daftar menu aktif.');
                } else {
                    alert('Menu berhasil dihapus permanen!');
                }
                // Reload halaman untuk update daftar menu
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Gagal menghapus menu'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menghapus menu: ' + error.message);
        });
    }
}
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

