<?php
/**
 * Website Settings - Admin Panel
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/SettingsController.php';

$pageTitle = 'Pengaturan Website';

$controller = new SettingsController();
$settings = $controller->getAll();

// Convert to associative array for easy access
$settingsArray = [];
foreach ($settings as $setting) {
    $settingsArray[$setting['setting_key']] = $setting['setting_value'];
}

include __DIR__ . '/../views/partials/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h2><i class="fas fa-cog me-2"></i>Pengaturan Website</h2>
            <p class="text-muted">Kelola pengaturan website seperti WhatsApp, Social Media, dan Banner Promo</p>
        </div>
    </div>

    <form id="settingsForm">
        <!-- WhatsApp Settings -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fab fa-whatsapp me-2"></i>Pengaturan WhatsApp</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Aktifkan Tombol WhatsApp</label>
                        <select name="whatsapp_enabled" class="form-select">
                            <option value="1" <?= ($settingsArray['whatsapp_enabled'] ?? '1') == '1' ? 'selected' : '' ?>>Aktif</option>
                            <option value="0" <?= ($settingsArray['whatsapp_enabled'] ?? '1') == '0' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nomor WhatsApp</label>
                        <input type="text" name="whatsapp_number" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['whatsapp_number'] ?? '085717202328') ?>"
                            placeholder="085717202328">
                        <small class="form-text text-muted">Format: 085717202328 (tanpa +, spasi, atau -)</small>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Pesan Default WhatsApp</label>
                        <textarea name="whatsapp_message" class="form-control" rows="3"
                            placeholder="Halo, saya ingin bertanya tentang menu dan layanan"><?= htmlspecialchars($settingsArray['whatsapp_message'] ?? 'Halo, saya ingin bertanya tentang menu dan layanan') ?></textarea>
                        <small class="form-text text-muted">Pesan ini akan muncul otomatis saat user klik tombol WhatsApp</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Social Media Links -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-share-alt me-2"></i>Social Media Links</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><i class="fab fa-facebook me-2"></i>Facebook URL</label>
                        <input type="url" name="facebook_url" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['facebook_url'] ?? '') ?>"
                            placeholder="https://facebook.com/yourpage">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><i class="fab fa-instagram me-2"></i>Instagram URL</label>
                        <input type="url" name="instagram_url" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['instagram_url'] ?? '') ?>"
                            placeholder="https://instagram.com/yourpage">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><i class="fab fa-twitter me-2"></i>Twitter URL</label>
                        <input type="url" name="twitter_url" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['twitter_url'] ?? '') ?>"
                            placeholder="https://twitter.com/yourpage">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><i class="fab fa-youtube me-2"></i>YouTube URL</label>
                        <input type="url" name="youtube_url" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['youtube_url'] ?? '') ?>"
                            placeholder="https://youtube.com/yourchannel">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><i class="fab fa-tiktok me-2"></i>TikTok URL</label>
                        <input type="url" name="tiktok_url" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['tiktok_url'] ?? '') ?>"
                            placeholder="https://tiktok.com/@yourpage">
                    </div>
                </div>
            </div>
        </div>

        <!-- Banner Promo -->
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-bullhorn me-2"></i>Banner Promo</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Aktifkan Banner Promo</label>
                        <select name="promo_banner_enabled" class="form-select">
                            <option value="1" <?= ($settingsArray['promo_banner_enabled'] ?? '0') == '1' ? 'selected' : '' ?>>Aktif</option>
                            <option value="0" <?= ($settingsArray['promo_banner_enabled'] ?? '0') == '0' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Judul Banner</label>
                        <input type="text" name="promo_banner_title" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['promo_banner_title'] ?? '') ?>"
                            placeholder="Promo Spesial Hari Ini!">
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Deskripsi Banner</label>
                        <textarea name="promo_banner_description" class="form-control" rows="3"
                            placeholder="Dapatkan diskon hingga 50% untuk semua menu"><?= htmlspecialchars($settingsArray['promo_banner_description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Gambar Banner</label>
                        <input type="text" name="promo_banner_image" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['promo_banner_image'] ?? '') ?>"
                            placeholder="image/promo.jpg atau URL gambar">
                        <small class="form-text text-muted">Path relatif dari root atau URL lengkap</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Link Banner (Opsional)</label>
                        <input type="url" name="promo_banner_link" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['promo_banner_link'] ?? '') ?>"
                            placeholder="https://... atau #menu-section">
                        <small class="form-text text-muted">Link saat banner diklik (kosongkan jika tidak ada)</small>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Teks Tombol</label>
                        <input type="text" name="promo_banner_button_text" class="form-control" 
                            value="<?= htmlspecialchars($settingsArray['promo_banner_button_text'] ?? 'Lihat Promo') ?>"
                            placeholder="Lihat Promo">
                    </div>
                    <?php if (!empty($settingsArray['promo_banner_image'])): ?>
                        <div class="col-md-12">
                            <label class="form-label">Preview Banner</label>
                            <div class="border rounded p-3" style="background: #f8f9fa;">
                                <img src="<?= htmlspecialchars($settingsArray['promo_banner_image']) ?>" 
                                    alt="Banner Preview" 
                                    style="max-width: 100%; max-height: 200px; object-fit: contain;"
                                    onerror="this.style.display='none';">
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="card">
            <div class="card-body">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>Simpan Pengaturan
                </button>
                <button type="button" class="btn btn-secondary btn-lg" onclick="location.reload()">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.getElementById('settingsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    try {
        const response = await fetch('<?= ADMIN_BASE_URL ?>api/settings_update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Pengaturan berhasil disimpan',
                confirmButtonColor: '#007bff'
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: result.message || 'Gagal menyimpan pengaturan',
                confirmButtonColor: '#dc3545'
            });
        }
    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'Terjadi kesalahan: ' + error.message,
            confirmButtonColor: '#dc3545'
        });
    }
});
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>


