<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();

// If an individual record id is provided, redirect to the single DMC view/edit page
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $rid = (int)$_GET['id'];
    header('Location: ' . BASE_URL . '/forms/dmc-report.php?id=' . $rid);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $db->prepare('DELETE FROM dmc_reports WHERE id = ?');
    $stmt->execute([intval($_POST['delete_id'])]);
    setFlash('success', 'DMC Report deleted.');
    header('Location: ' . BASE_URL . '/records/dmc.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$where = [];
$params = [];
if ($search) {
    $where[] = '(company_names LIKE ? OR scope LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $db->prepare("SELECT * FROM dmc_reports $whereSQL ORDER BY created_at DESC");
$stmt->execute($params);
$records = $stmt->fetchAll();

$pageTitle = 'All DMC Reports';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / All DMC Reports';
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background: linear-gradient(135deg, #1e40af, #3b82f6);">
                <i class="fas fa-gavel"></i>
            </div>
            <div>
                <div class="page-title">DMC Reports</div>
                <div class="page-subtitle">All Decision Making Committee Reports (F0403)</div>
            </div>
        </div>
        <div class="page-actions">
            <a href="<?= $B ?>/forms/dmc-report.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> New DMC Report
            </a>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body" style="padding: 16px 24px;">
        <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label class="form-label">Search</label>
                  <input data-live-search type="text" name="search" class="form-control" placeholder="Company name, scope..."
                      value="<?= sanitize($search) ?>">
            </div>
            <div class="form-group" style="min-width: 150px;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="submitted" <?= $status === 'submitted' ? 'selected' : '' ?>>Submitted</option>
                    <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                <a href="<?= $B ?>/records/dmc.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon" style="background: #1e40af;"><i class="fas fa-gavel"></i></div>
            <div>
                <div class="card-title">DMC Reports</div>
                <div class="card-subtitle"><?= count($records) ?> record(s) found</div>
            </div>
        </div>
    </div>
    <div class="table-container" style="border: none; border-radius: 0;">
        <table class="searchable-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Company Name(s)</th>
                    <th>DMCR Date</th>
                    <th>Standard</th>
                    <th>Objective</th>
                    <th>Conclusion</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 40px; color: var(--gray-400);">
                        <i class="fas fa-gavel" style="font-size: 32px; display: block; margin-bottom: 12px;"></i>
                        No DMC reports found.
                        <br><a href="<?= $B ?>/forms/dmc-report.php" class="btn btn-primary btn-sm mt-2">Create First DMC Report</a>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($records as $r): ?>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500); font-size: 12px;">F0403-<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td>
                        <div style="font-weight: 500; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <?= sanitize($r['company_names'] ?: '—') ?>
                        </div>
                    </td>
                    <td style="font-size: 12px;"><?= $r['date_of_dmcr'] ? date('d M Y', strtotime($r['date_of_dmcr'])) : '—' ?></td>
                    <td style="font-size: 12px;"><?= sanitize($r['reference_standard'] ?: '—') ?></td>
                    <td style="font-size: 12px;">
                        <?php
                        $objs = [];
                        if ($r['obj_granting']) $objs[] = 'Granting';
                        if ($r['obj_renewing']) $objs[] = 'Renewing';
                        if ($r['obj_suspending']) $objs[] = 'Suspending';
                        if ($r['obj_withdrawing']) $objs[] = 'Withdrawing';
                        if ($r['obj_expanding']) $objs[] = 'Expanding';
                        echo $objs ? implode(', ', $objs) : '—';
                        ?>
                    </td>
                    <td>
                        <?php
                        $concs = [];
                        if ($r['conclusion_grant']) $concs[] = '<span class="badge badge-success">Grant</span>';
                        if ($r['conclusion_renew']) $concs[] = '<span class="badge badge-info">Renew</span>';
                        if ($r['conclusion_suspend']) $concs[] = '<span class="badge badge-warning">Suspend</span>';
                        if ($r['conclusion_withdraw']) $concs[] = '<span class="badge badge-danger">Withdraw</span>';
                        if ($r['conclusion_expand']) $concs[] = '<span class="badge badge-gold">Expand</span>';
                        echo $concs ? implode(' ', $concs) : '<span class="badge badge-gray">—</span>';
                        ?>
                    </td>
                    <td>
                        <?php
                        $statusBadge = ['draft' => 'badge-gray', 'submitted' => 'badge-warning', 'approved' => 'badge-success'];
                        ?>
                        <span class="badge <?= $statusBadge[$r['status']] ?? 'badge-gray' ?>"><?= ucfirst($r['status']) ?></span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= $B ?>/forms/dmc-report.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="<?= $B ?>/forms/dmc-report.php?id=<?= $r['id'] ?>&print=1" class="btn btn-sm btn-print" title="Print" target="_blank">
                                <i class="fas fa-print"></i>
                            </a>
                            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this DMC report?')">
                                <input type="hidden" name="delete_id" value="<?= $r['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="fas fa-trash"></i></button>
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
