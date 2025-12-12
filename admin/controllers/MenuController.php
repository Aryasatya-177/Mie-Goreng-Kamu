<?php
/**
 * Controller untuk Manajemen Menu (Admin)
 */
require_once __DIR__ . '/../models/Menu.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class AdminMenuController {
    private $menu;
    private $activityLog;

    public function __construct() {
        $this->menu = new AdminMenu();
        $this->activityLog = new ActivityLog();
    }

    /**
     * List semua menu
     */
    public function index() {
        $filters = [
            'status' => $_GET['status'] ?? null,
            'kategori' => $_GET['kategori'] ?? null,
            'search' => $_GET['search'] ?? null
        ];

        $menus = $this->menu->getAll($filters);
        
        // Query sudah memfilter menu yang dihapus, tidak perlu filter lagi di PHP
        
        $categories = $this->menu->getCategories();
        $top3 = $this->menu->getTop3();

        return [
            'menus' => $menus,
            'categories' => $categories,
            'top3' => $top3
        ];
    }

    /**
     * Tambah menu
     */
    public function create($data, $file = null) {
        // Handle upload gambar
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $data['gambar'] = $this->uploadImage($file);
        }

        $result = $this->menu->create($data);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'add_menu',
                'menu',
                "Menambah menu: {$data['nama_menu']}"
            );
        }
        
        return $result;
    }

    /**
     * Update menu
     */
    public function update($id, $data, $file = null) {
        // Handle upload gambar baru
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            // Hapus gambar lama jika ada
            $oldMenu = $this->menu->getById($id);
            if ($oldMenu && !empty($oldMenu['gambar'])) {
                $oldPath = __DIR__ . '/../uploads/menu_images/' . basename($oldMenu['gambar']);
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }
            $data['gambar'] = $this->uploadImage($file);
        }

        $result = $this->menu->update($id, $data);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'update_menu',
                'menu',
                "Mengupdate menu ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Hapus menu
     */
    public function delete($id, $forceDelete = false) {
        // Ambil data menu sebelum dihapus
        $menu = $this->menu->getById($id);
        
        if (!$menu) {
            return false; // Menu tidak ditemukan
        }
        
        // Hapus gambar jika ada
        if (!empty($menu['gambar']) || !empty($menu['foto'])) {
            $imageFile = !empty($menu['gambar']) ? $menu['gambar'] : $menu['foto'];
            $imagePath = __DIR__ . '/../uploads/menu_images/' . basename($imageFile);
            if (file_exists($imagePath)) {
                @unlink($imagePath);
            }
        }

        $result = $this->menu->delete($id, $forceDelete);
        
        if ($result) {
            // Verifikasi apakah benar-benar terhapus atau hanya soft delete
            $menuAfter = $this->menu->getById($id);
            $isHardDelete = !$menuAfter;
            
            $this->activityLog->create(
                $_SESSION['user_id'],
                $isHardDelete ? 'delete_menu' : 'deactivate_menu',
                'menu',
                $isHardDelete ? "Menghapus menu ID {$id}: {$menu['nama_menu']}" : "Menonaktifkan menu ID {$id}: {$menu['nama_menu']}"
            );
        }
        
        return $result;
    }

    /**
     * Upload dan resize gambar
     */
    private function uploadImage($file) {
        $uploadDir = __DIR__ . '/../uploads/menu_images/';
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        // Buat folder jika belum ada
        if (!file_exists($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new Exception("Gagal membuat folder upload. Pastikan folder uploads/menu_images dapat ditulis.");
            }
        }

        // Pastikan folder bisa ditulis
        if (!is_writable($uploadDir)) {
            throw new Exception("Folder upload tidak dapat ditulis. Pastikan folder uploads/menu_images memiliki permission yang benar.");
        }

        // Validasi
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception("Format file tidak didukung. Gunakan JPG, PNG, atau WEBP");
        }

        if ($file['size'] > $maxSize) {
            throw new Exception("Ukuran file terlalu besar. Maksimal 5MB");
        }

        // Generate nama file unik
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'menu_' . time() . '_' . uniqid() . '.' . $extension;
        $targetPath = $uploadDir . $filename;

        // Upload file
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new Exception("Gagal mengupload gambar. Pastikan folder uploads/menu_images dapat ditulis.");
        }

        // Resize gambar jika fungsi tersedia
        try {
            $this->resizeImage($targetPath, 800, 600);
        } catch (Exception $e) {
            // Jika resize gagal, tetap lanjutkan (gambar sudah terupload)
            error_log("Resize image error: " . $e->getMessage());
        }

        return 'admin/uploads/menu_images/' . $filename;
    }

    /**
     * Resize gambar
     */
    private function resizeImage($filePath, $maxWidth = 800, $maxHeight = 600) {
        $imageInfo = getimagesize($filePath);
        if (!$imageInfo) {
            return false;
        }

        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $mime = $imageInfo['mime'];

        // Hitung ukuran baru
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $newWidth = (int)($width * $ratio);
        $newHeight = (int)($height * $ratio);

        // Buat gambar dari file
        switch ($mime) {
            case 'image/jpeg':
                $source = imagecreatefromjpeg($filePath);
                break;
            case 'image/png':
                $source = imagecreatefrompng($filePath);
                break;
            case 'image/webp':
                $source = imagecreatefromwebp($filePath);
                break;
            default:
                return false;
        }

        // Buat canvas baru
        $canvas = imagecreatetruecolor($newWidth, $newHeight);

        // Preserve transparency untuk PNG
        if ($mime === 'image/png') {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefill($canvas, 0, 0, $transparent);
        }

        // Resize
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        // Simpan
        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($canvas, $filePath, 85);
                break;
            case 'image/png':
                imagepng($canvas, $filePath, 8);
                break;
            case 'image/webp':
                imagewebp($canvas, $filePath, 85);
                break;
        }

        // Cleanup
        imagedestroy($source);
        imagedestroy($canvas);

        return true;
    }

    /**
     * Statistik penjualan menu
     */
    public function getSalesStats($menu_id = null, $period = 'month') {
        return $this->menu->getSalesStats($menu_id, $period);
    }
}

