<?php
/**
 * Controller untuk Manajemen Meja (Admin)
 */
require_once __DIR__ . '/../models/Meja.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class AdminMejaController {
    private $meja;
    private $activityLog;

    public function __construct() {
        $this->meja = new AdminMeja();
        $this->activityLog = new ActivityLog();
    }

    /**
     * List semua meja
     */
    public function index() {
        $mejas = $this->meja->getAll();
        $stats = $this->meja->getStats();

        return [
            'mejas' => $mejas,
            'stats' => $stats
        ];
    }

    /**
     * Tambah meja
     */
    public function create($data) {
        $result = $this->meja->create($data);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'add_meja',
                'meja',
                "Menambah meja: {$data['nomor_meja']}"
            );
        }
        
        return $result;
    }

    /**
     * Update meja
     */
    public function update($id, $data) {
        $result = $this->meja->update($id, $data);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'update_meja',
                'meja',
                "Mengupdate meja ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Hapus meja
     */
    public function delete($id) {
        $result = $this->meja->delete($id);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'delete_meja',
                'meja',
                "Menghapus meja ID {$id}"
            );
        }
        
        return $result;
    }
}

