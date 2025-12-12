<?php
/**
 * Controller untuk Manajemen Komentar
 */
require_once __DIR__ . '/../models/Comment.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class CommentController {
    private $comment;
    private $activityLog;

    public function __construct() {
        $this->comment = new Comment();
        $this->activityLog = new ActivityLog();
    }

    /**
     * List semua komentar
     */
    public function index() {
        $filters = [
            'status' => $_GET['status'] ?? null,
            'rating' => $_GET['rating'] ?? null,
            'search' => $_GET['search'] ?? null,
            'date_from' => $_GET['date_from'] ?? null,
            'date_to' => $_GET['date_to'] ?? null,
            'limit' => 50
        ];

        $comments = $this->comment->getAll($filters);
        $stats = [
            'today' => $this->comment->getStats('today'),
            'week' => $this->comment->getStats('week'),
            'month' => $this->comment->getStats('month')
        ];

        return [
            'comments' => $comments,
            'stats' => $stats,
            'filters' => $filters
        ];
    }

    /**
     * Update status komentar
     */
    public function updateStatus($id, $status) {
        $result = $this->comment->updateStatus($id, $status);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'update_comment_status',
                'comment',
                "Mengubah status komentar ID {$id} menjadi {$status}"
            );
        }
        
        return $result;
    }

    /**
     * Balas komentar
     */
    public function reply($id, $reply) {
        $result = $this->comment->reply($id, $reply, $_SESSION['user_id']);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'reply_comment',
                'comment',
                "Membalas komentar ID {$id}"
            );
        }
        
        return $result;
    }

    /**
     * Hapus komentar
     */
    public function delete($id) {
        $result = $this->comment->delete($id);
        
        if ($result) {
            $this->activityLog->create(
                $_SESSION['user_id'],
                'delete_comment',
                'comment',
                "Menghapus komentar ID {$id}"
            );
        }
        
        return $result;
    }
}

