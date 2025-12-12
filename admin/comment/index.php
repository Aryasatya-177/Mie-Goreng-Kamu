<?php
/**
 * Manajemen Komentar Pelanggan
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/CommentController.php';

$pageTitle = 'Manajemen Komentar';
$controller = new CommentController();
$data = $controller->index();

$comments = $data['comments'];
$stats = $data['stats'];
$filters = $data['filters'];

include __DIR__ . '/../views/partials/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-comments me-2"></i>Statistik Komentar</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="text-center">
                            <h3 class="text-primary"><?= $stats['today']['total'] ?? 0 ?></h3>
                            <p class="text-muted mb-0">Hari Ini</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center">
                            <h3 class="text-info"><?= $stats['week']['total'] ?? 0 ?></h3>
                            <p class="text-muted mb-0">Minggu Ini</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center">
                            <h3 class="text-success"><?= $stats['month']['total'] ?? 0 ?></h3>
                            <p class="text-muted mb-0">Bulan Ini</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="active" <?= $filters['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="hidden" <?= $filters['status'] == 'hidden' ? 'selected' : '' ?>>Hidden</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Rating</label>
                    <select name="rating" class="form-select">
                        <option value="">Semua</option>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>" <?= $filters['rating'] == $i ? 'selected' : '' ?>><?= $i ?> Bintang</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control" value="<?= $filters['date_from'] ?? '' ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control" value="<?= $filters['date_to'] ?? '' ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau pesan..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-search me-2"></i>Filter
                    </button>
                    <a href="<?= ADMIN_BASE_URL ?>comment/index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-redo me-2"></i>Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- List Komentar -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Komentar</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($comments)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Pesan</th>
                            <th>Rating</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comments as $comment): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($comment['customer_name']) ?></strong>
                                    <?php if ($comment['customer_email']): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($comment['customer_email']) ?></small>
                                    <?php endif; ?>
                                    <?php if ($comment['user_id']): ?>
                                        <br><small class="text-muted">User ID: <?= $comment['user_id'] ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="max-width: 300px;">
                                        <?= nl2br(htmlspecialchars(substr($comment['message'], 0, 100))) ?>
                                        <?= strlen($comment['message']) > 100 ? '...' : '' ?>
                                    </div>
                                    <?php if ($comment['admin_reply']): ?>
                                        <div class="mt-2 p-2 bg-light rounded">
                                            <small><strong>Balasan Admin<?= $comment['admin_nama'] ? ' (' . htmlspecialchars($comment['admin_nama']) . ')' : '' ?>:</strong> <?= htmlspecialchars($comment['admin_reply']) ?></small>
                                            <?php if ($comment['replied_at']): ?>
                                                <br><small class="text-muted"><?= formatDate($comment['replied_at']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?= $i <= $comment['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                                    <?php endfor; ?>
                                </td>
                                <td><?= getStatusBadge($comment['status']) ?></td>
                                <td><?= formatDate($comment['created_at']) ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-info" onclick="replyComment(<?= $comment['id'] ?>)">
                                            <i class="fas fa-reply"></i>
                                        </button>
                                        <?php if ($comment['status'] == 'active'): ?>
                                            <button type="button" class="btn btn-warning" onclick="hideComment(<?= $comment['id'] ?>)">
                                                <i class="fas fa-eye-slash"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-success" onclick="showComment(<?= $comment['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-danger" onclick="deleteComment(<?= $comment['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted text-center py-4">Tidak ada komentar ditemukan</p>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Reply -->
<div class="modal fade" id="replyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Balas Komentar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="replyForm">
                <div class="modal-body">
                    <input type="hidden" id="commentId" name="comment_id">
                    <div class="mb-3">
                        <label class="form-label">Balasan</label>
                        <textarea name="reply" id="replyText" class="form-control" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Kirim Balasan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function replyComment(id) {
    document.getElementById('commentId').value = id;
    document.getElementById('replyText').value = '';
    new bootstrap.Modal(document.getElementById('replyModal')).show();
}

function hideComment(id) {
    if (confirm('Sembunyikan komentar ini?')) {
        fetch('<?= ADMIN_BASE_URL ?>api/comment_update_status.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id, status: 'hidden'})
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
}

function showComment(id) {
    fetch('<?= ADMIN_BASE_URL ?>api/comment_update_status.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id: id, status: 'active'})
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
}

function deleteComment(id) {
    if (confirm('Hapus komentar ini? Tindakan ini tidak dapat dibatalkan.')) {
        fetch('<?= ADMIN_BASE_URL ?>api/comment_delete.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id})
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
}

document.getElementById('replyForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = {
        id: document.getElementById('commentId').value,
        reply: document.getElementById('replyText').value
    };
    
    fetch('<?= ADMIN_BASE_URL ?>api/comment_reply.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('replyModal')).hide();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});
</script>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

