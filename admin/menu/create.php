<?php
/**
 * Tambah Menu Baru
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/MenuController.php';

$pageTitle = 'Tambah Menu';
$controller = new AdminMenuController();
$menuModel = new AdminMenu();
$categories = $menuModel->getCategories();

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nama_menu' => $_POST['nama_menu'] ?? '',
        'kategori' => $_POST['kategori'] ?? null,
        'harga' => $_POST['harga'] ?? 0,
        'deskripsi' => $_POST['deskripsi'] ?? null
    ];
    
    // Handle file upload
    $file = $_FILES['gambar'] ?? null;
    
    if (empty($data['nama_menu']) || empty($data['harga'])) {
        $error = 'Nama menu dan harga harus diisi';
    } else {
        try {
            $result = $controller->create($data, $file);
            if ($result) {
                $success = 'Menu berhasil ditambahkan!';
                // Redirect ke halaman menu setelah 1 detik
                header('Refresh: 1; url=' . ADMIN_BASE_URL . 'menu/index.php');
                // Clear form
                $_POST = [];
                $_FILES = [];
            } else {
                $error = 'Gagal menambahkan menu. Silakan coba lagi.';
            }
        } catch (PDOException $e) {
            error_log("Database Error: " . $e->getMessage());
            $error = 'Terjadi kesalahan database: ' . $e->getMessage();
        } catch (Exception $e) {
            error_log("Error: " . $e->getMessage());
            $error = $e->getMessage();
        }
    }
}

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-plus me-2"></i>Tambah Menu Baru</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;">Tambah menu baru ke sistem</p>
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
        <div class="mt-2">
            <a href="<?= ADMIN_BASE_URL ?>menu/index.php" class="btn btn-sm btn-primary me-2">Lihat Daftar Menu</a>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="location.reload()">Tambah Menu Lagi</button>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-utensils me-2"></i>Form Tambah Menu</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Nama Menu <span class="text-danger">*</span></label>
                        <input type="text" name="nama_menu" class="form-control" value="<?= htmlspecialchars($_POST['nama_menu'] ?? '') ?>" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kategori</label>
                            <input type="text" name="kategori" class="form-control" value="<?= htmlspecialchars($_POST['kategori'] ?? '') ?>" list="kategori-list" placeholder="Contoh: Makanan, Minuman">
                            <datalist id="kategori-list">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga <span class="text-danger">*</span></label>
                            <input type="number" name="harga" class="form-control" value="<?= $_POST['harga'] ?? 0 ?>" min="0" step="100" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="4" placeholder="Deskripsi menu..."><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Gambar <span class="text-muted">(Opsional)</span></label>
                        <input type="file" name="gambar" class="form-control" accept="image/*" onchange="previewImage(this, 'imagePreview')">
                        <small class="text-muted">Format: JPG, PNG, WEBP. Maksimal 5MB. Gambar akan di-resize otomatis ke 800x600px.</small>
                    </div>
                    
                    <div class="mb-3" id="imagePreviewContainer" style="display: none;">
                        <label class="form-label">Preview Gambar</label>
                        <div>
                            <img id="imagePreview" class="img-thumbnail" style="max-width: 300px; max-height: 300px;">
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan Menu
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
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Tips</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Gunakan nama menu yang jelas dan menarik</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Harga harus dalam format angka (tanpa titik/koma)</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Gambar akan otomatis di-resize untuk optimasi</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Kategori bisa ditulis bebas atau pilih dari daftar</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById(previewId);
            const container = document.getElementById('imagePreviewContainer');
            preview.src = e.target.result;
            container.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

