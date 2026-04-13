<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $db->prepare('DELETE FROM application_forms WHERE id = ?');
    $stmt->execute([intval($_POST['delete_id'])]);
    setFlash('success', 'Application form deleted.');
    header('Location: ' . BASE_URL . '/records/applications.php');
    exit;
}

// Filters
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$where = [];
$params = [];
if ($search) {
    $where[] = '(company_name LIKE ? OR official_company_name LIKE ? OR contact_person_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $db->prepare("SELECT * FROM application_forms $whereSQL ORDER BY created_at DESC");
$stmt->execute($params);
$records = $stmt->fetchAll();

$pageTitle = 'All Applications';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / All Applications';
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon">
                <i class="fas fa-folder-open"></i>
            </div>
            <div>
                <div class="page-title">Application Forms</div>
                <div class="page-subtitle">All HQC Application Forms (F0422)</div>
            </div>
        </div>
        <div class="page-actions">
            <a href="<?= $B ?>/forms/application.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> New Application
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body" style="padding: 16px 24px;">
        <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label class="form-label">Search</label>
                  <input data-live-search type="text" name="search" class="form-control" placeholder="Company name, contact..."
                      value="<?= sanitize($search) ?>">
            </div>
            <div class="form-group" style="min-width: 150px;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="submitted" <?= $status === 'submitted' ? 'selected' : '' ?>>Submitted</option>
                    <option value="reviewed" <?= $status === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                    <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                <a href="<?= $B ?>/records/applications.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Records Table -->
<div class="card">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-list"></i></div>
            <div>
                <div class="card-title">Applications</div>
                <div class="card-subtitle"><?= count($records) ?> record(s) found</div>
            </div>
        </div>
    </div>
    <div class="table-container" style="border: none; border-radius: 0;">
        <table class="searchable-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Company Name</th>
                    <th>Contact Person</th>
                    <th>Date</th>
                    <th>Customer Type</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px; color: var(--gray-400);">
                        <i class="fas fa-folder-open" style="font-size: 32px; display: block; margin-bottom: 12px;"></i>
                        No application forms found.
                        <br><a href="<?= $B ?>/forms/application.php" class="btn btn-primary btn-sm mt-2">Create First Application</a>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($records as $r): ?>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500); font-size: 12px;">F0422-<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td>
                        <div style="font-weight: 500;"><?= sanitize($r['company_name'] ?: $r['official_company_name'] ?: '—') ?></div>
                        <?php if (!empty($r['company_country'])): ?>
                        <div style="font-size: 11px; color: var(--gray-400);"><i class="fas fa-map-marker-alt"></i> <?= sanitize($r['company_country'] ?? '') ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= sanitize($r['contact_person_name'] ?: '—') ?></td>
                    <td style="font-size: 12px; color: var(--gray-500);"><?= $r['date_of_application'] ? date('d M Y', strtotime($r['date_of_application'])) : date('d M Y', strtotime($r['created_at'])) ?></td>
                    <td>
                        <span class="badge <?= ($r['customer_type'] ?? 'new') === 'new' ? 'badge-info' : 'badge-gold' ?>">
                            <?= ucfirst($r['customer_type'] ?? 'new') ?>
                        </span>
                    </td>
                    <td>
                        <?php
                        $statusBadge = [
                            'draft' => 'badge-gray',
                            'submitted' => 'badge-warning',
                            'reviewed' => 'badge-info',
                            'approved' => 'badge-success',
                        ];
                        ?>
                            <span class="badge <?= $statusBadge[$r['status'] ?? 'draft'] ?? 'badge-gray' ?>">
                            <?= ucfirst($r['status'] ?? 'draft') ?>
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= $B ?>/forms/application.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if (isset($r['client_id']) && $r['client_id']): ?>
                            <a href="<?= $B ?>/admin/review-application.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-primary" title="Review Application">
                                <i class="fas fa-gavel"></i> Review
                            </a>
                            <?php endif; ?>
                            <a href="<?= $B ?>/forms/application.php?id=<?= $r['id'] ?>&print=1" class="btn btn-sm btn-print" title="Print" target="_blank">
                                <i class="fas fa-print"></i>
                            </a>
                            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this application?')">
                                <input type="hidden" name="delete_id" value="<?= $r['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
