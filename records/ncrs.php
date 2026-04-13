<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();

// If an individual record id is provided, redirect to the single NCR view/edit page
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $rid = (int)$_GET['id'];
    header('Location: ' . BASE_URL . '/forms/ncr-report.php?id=' . $rid);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $db->prepare('DELETE FROM ncr_audit_reports WHERE id = ?');
    $stmt->execute([intval($_POST['delete_id'])]);
    setFlash('success', 'NCR Report deleted.');
    header('Location: ' . BASE_URL . '/records/ncrs.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$where = [];
$params = [];
if ($search) {
    $where[] = '(company_name LIKE ? OR lead_auditor LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $db->prepare("SELECT * FROM ncr_audit_reports $whereSQL ORDER BY created_at DESC");
$stmt->execute($params);
$records = $stmt->fetchAll();

$pageTitle = 'All NCR Reports';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / All NCR Reports';
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background: linear-gradient(135deg, #dc2626, #ef4444);">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
                <div class="page-title">NCR & Audit Reports</div>
                <div class="page-subtitle">All Non-Conformance and Audit Reports (F0436)</div>
            </div>
        </div>
        <div class="page-actions">
            <a href="<?= $B ?>/forms/ncr-report.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> New NCR Report
            </a>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body" style="padding: 16px 24px;">
        <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label class="form-label">Search</label>
                  <input data-live-search type="text" name="search" class="form-control" placeholder="Company name, lead auditor..."
                      value="<?= sanitize($search) ?>">
            </div>
            <div class="form-group" style="min-width: 150px;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="submitted" <?= $status === 'submitted' ? 'selected' : '' ?>>Submitted</option>
                    <option value="reviewed" <?= $status === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                    <option value="closed" <?= $status === 'closed' ? 'selected' : '' ?>>Closed</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                <a href="<?= $B ?>/records/ncrs.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon" style="background: var(--danger);"><i class="fas fa-exclamation-triangle"></i></div>
            <div>
                <div class="card-title">NCR & Audit Reports</div>
                <div class="card-subtitle"><?= count($records) ?> record(s) found</div>
            </div>
        </div>
    </div>
    <div class="table-container" style="border: none; border-radius: 0;">
        <table class="searchable-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Company</th>
                    <th>Reporting Date</th>
                    <th>Lead Auditor</th>
                    <th>Findings</th>
                    <th>Recommendation</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 40px; color: var(--gray-400);">
                        <i class="fas fa-exclamation-triangle" style="font-size: 32px; display: block; margin-bottom: 12px;"></i>
                        No NCR reports found.
                        <br><a href="<?= $B ?>/forms/ncr-report.php" class="btn btn-primary btn-sm mt-2">Create First NCR Report</a>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($records as $r): ?>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500); font-size: 12px;">F0436-<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td>
                        <div style="font-weight: 500;"><?= sanitize($r['company_name'] ?: '—') ?></div>
                        <?php if ($r['company_country']): ?>
                        <div style="font-size: 11px; color: var(--gray-400);"><i class="fas fa-map-marker-alt"></i> <?= sanitize($r['company_country']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-size: 12px;"><?= $r['reporting_date'] ? date('d M Y', strtotime($r['reporting_date'])) : '—' ?></td>
                    <td><?= sanitize($r['lead_auditor'] ?: '—') ?></td>
                    <td>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                            <?php if ($r['total_major'] > 0): ?>
                            <span class="badge badge-danger"><i class="fas fa-times-circle"></i> <?= $r['total_major'] ?> Major</span>
                            <?php endif; ?>
                            <?php if ($r['total_minor'] > 0): ?>
                            <span class="badge badge-warning"><?= $r['total_minor'] ?> Minor</span>
                            <?php endif; ?>
                            <?php if ($r['total_observation'] > 0): ?>
                            <span class="badge badge-info"><?= $r['total_observation'] ?> OBS</span>
                            <?php endif; ?>
                            <?php if (!$r['total_major'] && !$r['total_minor'] && !$r['total_observation']): ?>
                            <span class="badge badge-gray">—</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <?php
                        $recLabels = [
                            'fulfilled' => ['badge-success', 'Passed'],
                            'action_documentation' => ['badge-warning', 'Action Req.'],
                            'action_inspection' => ['badge-warning', 'Inspection Req.'],
                            'failure' => ['badge-danger', 'Failure'],
                        ];
                        if ($r['recommendation'] && isset($recLabels[$r['recommendation']])) {
                            [$cls, $lbl] = $recLabels[$r['recommendation']];
                            echo "<span class='badge $cls'>$lbl</span>";
                        } else {
                            echo '<span class="badge badge-gray">—</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <?php
                        $statusBadge = ['draft' => 'badge-gray', 'submitted' => 'badge-warning', 'reviewed' => 'badge-info', 'closed' => 'badge-success'];
                        ?>
                        <span class="badge <?= $statusBadge[$r['status']] ?? 'badge-gray' ?>"><?= ucfirst($r['status']) ?></span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= $B ?>/forms/ncr-report.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="<?= $B ?>/forms/ncr-report.php?id=<?= $r['id'] ?>&print=1" class="btn btn-sm btn-print" title="Print" target="_blank">
                                <i class="fas fa-print"></i>
                            </a>
                            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this NCR report?')">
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
