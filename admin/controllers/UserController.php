<?php
/**
 * Controller untuk Manajemen User
 */
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class UserController {
    private $user;
    private $activityLog;

    public function __construct() {
        $this->user = new AdminUser();
        $this->activityLog = new ActivityLog();
    }

    /**
     * List semua user
     */
    public function index() {
        $filters = [
            'role' => $_GET['role'] ?? null,
            'status' => $_GET['status'] ?? null,
            'search' => $_GET['search'] ?? null
        ];

        $users = $this->user->getAll($filters);

        return [
            'users' => $users,
            'filters' => $filters
        ];
    }

    /**
     * Tambah user
     */
    public function create($data) {
        $result = $this->user->create($data);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'add_user',
                'user',
                "Menambah user: {$data['nama']} ({$data['role']})"
            );
        }
        
        return $result;
    }

    /**
     * Update user
     */
    public function update($id, $data) {
        $result = $this->user->update($id, $data);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'update_user',
                'user',
                "Mengupdate user ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Reset password
     */
    public function resetPassword($id, $new_password) {
        $result = $this->user->resetPassword($id, $new_password);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'reset_password',
                'user',
                "Reset password user ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Nonaktifkan user
     */
    public function deactivate($id) {
        $result = $this->user->deactivate($id);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'deactivate_user',
                'user',
                "Menonaktifkan user ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Aktifkan user
     */
    public function activate($id) {
        $result = $this->user->activate($id);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'activate_user',
                'user',
                "Mengaktifkan user ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Hapus user
     */
    public function delete($id) {
        $result = $this->user->delete($id);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'delete_user',
                'user',
                "Menghapus user ID {$id}"
            );
        }
        
        return $result;
    }
}

