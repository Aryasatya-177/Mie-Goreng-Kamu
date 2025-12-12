<?php
/**
 * Edit Menu
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/MenuController.php';

$pageTitle = 'Edit Menu';
$controller = new AdminMenuController();

$menu_id = $_GET['id'] ?? null;
if (!$menu_id) {
    header('Location: ' . ADMIN_BASE_URL . 'menu/index.php');
    exit;
}

$menuModel = new AdminMenu();
$menu = $menuModel->getById($menu_id);

if (!$menu) {
    header('Location: ' . ADMIN_BASE_URL . 'menu/index.php');
    exit;
}

// Normalize kolom
if (isset($menu['foto']) && !isset($menu['gambar'])) {
    $menu['gambar'] = $menu['foto'];
}
if (isset($menu['harga_jual']) && !isset($menu['harga'])) {
    $menu['harga'] = $menu['harga_jual'];
}
if (isset($menu['status_menu']) && !isset($menu['status'])) {
    $menu['status'] = ($menu['status_menu'] === 'tersedia') ? 'active' : 'inactive';
}

$categories = $menuModel->getCategories();

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nama_menu' => $_POST['nama_menu'] ?? '',
        'kategori' => $_POST['kategori'] ?? null,
        'harga' => $_POST['harga'] ?? 0,
        'deskripsi' => $_POST['deskripsi'] ?? null,
        'status' => $_POST['status'] ?? 'active'
    ];
    
    // Handle file upload
    $file = $_FILES['gambar'] ?? null;
    
    try {
        $result = $controller->update($menu_id, $data, $file);
        if ($result) {
            $success = 'Menu berhasil diupdate!';
            // Reload menu data
            $menu = $menuModel->getById($menu_id);
            if (isset($menu['foto']) && !isset($menu['gambar'])) {
                $menu['gambar'] = $menu['foto'];
            }
            if (isset($menu['harga_jual']) && !isset($menu['harga'])) {
                $menu['harga'] = $menu['harga_jual'];
            }
            if (isset($menu['status_menu']) && !isset($menu['status'])) {
                $menu['status'] = ($menu['status_menu'] === 'tersedia') ? 'active' : 'inactive';
            }
        } else {
            $error = 'Gagal mengupdate menu';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-edit me-2"></i>Edit Menu</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;">Edit menu: <?= htmlspecialchars($menu['nama_menu']) ?></p>
        </div>
        <a href="<?= ADMIN_BASE_URL ?>menu/index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-utensils me-2"></i>Form Edit Menu</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Nama Menu <span class="text-danger">*</span></label>
                        <input type="text" name="nama_menu" class="form-control" value="<?= htmlspecialchars($menu['nama_menu']) ?>" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kategori</label>
                            <input type="text" name="kategori" class="form-control" value="<?= htmlspecialchars($menu['kategori'] ?? '') ?>" list="kategori-list">
                            <datalist id="kategori-list">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga <span class="text-danger">*</span></label>
                            <input type="number" name="harga" class="form-control" value="<?= $menu['harga'] ?? $menu['harga_jual'] ?? 0 ?>" min="0" step="100" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="4"><?= htmlspecialchars($menu['deskripsi'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Gambar</label>
                        <input type="file" name="gambar" class="form-control" accept="image/*" onchange="previewImage(this, 'imagePreview')">
                        <small class="text-muted">Format: JPG, PNG, WEBP. Maksimal 5MB. Gambar akan di-resize otomatis.</small>
                    </div>
                    
                    <?php 
                    $currentImage = $menu['gambar'] ?? $menu['foto'] ?? null;
                    if ($currentImage): 
                        if (strpos($currentImage, 'image/') === 0 || strpos($currentImage, 'admin/') === 0) {
                            $imgSrc = '../' . $currentImage;
                        } else {
                            $imgSrc = '../image/' . $currentImage;
                        }
                    ?>
                        <div class="mb-3">
                            <label class="form-label">Gambar Saat Ini</label>
                            <div>
                                <img src="<?= htmlspecialchars($imgSrc) ?>" id="imagePreview" class="img-thumbnail" style="max-width: 300px; max-height: 300px;" onerror="this.style.display='none'">
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?= ($menu['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($menu['status'] ?? 'active') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Menu
                        </button>
                        <a href="<?= ADMIN_BASE_URL ?>menu/index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i>Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi</h5>
            </div>
            <div class="card-body">
                <p><strong>ID Menu:</strong> <?= $menu['id'] ?></p>
                <p><strong>Dibuat:</strong> <?= formatDate($menu['created_at'] ?? 'now') ?></p>
                <?php if ($menu['updated_at'] ?? null): ?>
                    <p><strong>Diupdate:</strong> <?= formatDate($menu['updated_at']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            let preview = document.getElementById(previewId);
            if (!preview) {
                preview = document.createElement('img');
                preview.id = previewId;
                preview.className = 'img-thumbnail';
                preview.style.maxWidth = '300px';
                preview.style.maxHeight = '300px';
                input.parentElement.insertAdjacentElement('afterend', preview);
            }
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

