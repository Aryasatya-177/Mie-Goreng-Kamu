<?php
/**
 * Controller untuk Manajemen Keuangan
 */
require_once __DIR__ . '/../models/Finance.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class FinanceController {
    private $finance;
    private $activityLog;

    public function __construct() {
        $this->finance = new Finance();
        $this->activityLog = new ActivityLog();
    }

    /**
     * List semua finance
     */
    public function index() {
        $filters = [
            'type' => $_GET['type'] ?? null,
            'category' => $_GET['category'] ?? null,
            'date_from' => $_GET['date_from'] ?? null,
            'date_to' => $_GET['date_to'] ?? null,
            'search' => $_GET['search'] ?? null,
            'limit' => 100
        ];

        $finances = $this->finance->getAll($filters);
        $stats = [
            'today' => $this->finance->getStats('today'),
            'week' => $this->finance->getStats('week'),
            'month' => $this->finance->getStats('month')
        ];

        $dailyIncome = $this->finance->getDailyIncome(7);
        $monthlyIncome = $this->finance->getMonthlyIncome(12);

        return [
            'finances' => $finances,
            'stats' => $stats,
            'dailyIncome' => $dailyIncome,
            'monthlyIncome' => $monthlyIncome,
            'filters' => $filters
        ];
    }

    /**
     * Tambah finance
     */
    public function create($data) {
        $data['created_by'] = $_SESSION['user_id'];
        $result = $this->finance->create($data);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'add_' . $data['type'],
                'finance',
                "Menambah {$data['type']}: {$data['description']} - Rp " . number_format($data['amount'], 0, ',', '.')
            );
        }
        
        return $result;
    }

    /**
     * Update finance
     */
    public function update($id, $data) {
        $result = $this->finance->update($id, $data);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'update_finance',
                'finance',
                "Mengupdate finance ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Hapus finance
     */
    public function delete($id) {
        $result = $this->finance->delete($id);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'delete_finance',
                'finance',
                "Menghapus finance ID {$id}"
            );
        }
        
        return $result;
    }
}

