<?php
/**
 * Activity Log
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/ActivityLog.php';

$pageTitle = 'Activity Log';
$activityLog = new ActivityLog();

// Get filters
$filters = [
    'user_id' => $_GET['user_id'] ?? null,
    'action' => $_GET['action'] ?? null,
    'module' => $_GET['module'] ?? null,
    'date_from' => $_GET['date_from'] ?? null,
    'date_to' => $_GET['date_to'] ?? null,
    'limit' => 100
];

$activities = $activityLog->getAll($filters);

// Get user list for filter
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT id, nama FROM users ORDER BY nama");
$userList = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../views/partials/header.php';
?>

<div class="page-header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-history me-2"></i>Activity Log</h3>
            <p class="mb-0 mt-2" style="opacity: 0.9;">Log semua aktivitas admin</p>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="filter-section">
    <form method="GET" action="">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label"><i class="fas fa-user me-2"></i>User</label>
                <select name="user_id" class="form-select">
                    <option value="">Semua User</option>
                    <?php foreach ($userList as $user): ?>
                        <option value="<?= $user['id'] ?>" <?= ($_GET['user_id'] ?? '') == $user['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($user['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label"><i class="fas fa-cog me-2"></i>Action</label>
                <input type="text" name="action" class="form-control" placeholder="Cari action..." value="<?= htmlspecialchars($_GET['action'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label"><i class="fas fa-folder me-2"></i>Module</label>
                <select name="module" class="form-select">
                    <option value="">Semua Module</option>
                    <option value="menu" <?= ($_GET['module'] ?? '') == 'menu' ? 'selected' : '' ?>>Menu</option>
                    <option value="inventory" <?= ($_GET['module'] ?? '') == 'inventory' ? 'selected' : '' ?>>Inventory</option>
                    <option value="finance" <?= ($_GET['module'] ?? '') == 'finance' ? 'selected' : '' ?>>Finance</option>
                    <option value="meja" <?= ($_GET['module'] ?? '') == 'meja' ? 'selected' : '' ?>>Meja</option>
                    <option value="user" <?= ($_GET['module'] ?? '') == 'user' ? 'selected' : '' ?>>User</option>
                    <option value="comment" <?= ($_GET['module'] ?? '') == 'comment' ? 'selected' : '' ?>>Comment</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2 w-100">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="<?= ADMIN_BASE_URL ?>activity/index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo"></i>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- List Activities -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Activity Log</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($activities)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Module</th>
                            <th>Deskripsi</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activities as $activity): ?>
                            <tr>
                                <td><?= formatDate($activity['created_at'], 'd/m/Y H:i:s') ?></td>
                                <td><strong><?= htmlspecialchars($activity['user_name'] ?? 'System') ?></strong></td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?= htmlspecialchars($activity['action']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($activity['module']): ?>
                                        <span class="badge bg-info">
                                            <?= htmlspecialchars($activity['module']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($activity['description'] ?? '-') ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($activity['ip_address'] ?? '-') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-history fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">Tidak ada activity log ditemukan</h5>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

