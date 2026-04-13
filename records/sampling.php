<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $db->prepare('DELETE FROM sampling_forms WHERE id = ?');
    $stmt->execute([intval($_POST['delete_id'])]);
    setFlash('success', 'Sampling form deleted.');
    header('Location: ' . BASE_URL . '/records/sampling.php');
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
$stmt = $db->prepare("SELECT * FROM sampling_forms $whereSQL ORDER BY created_at DESC");
$stmt->execute($params);
$records = $stmt->fetchAll();

$pageTitle = 'All Sampling Forms';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / All Sampling Forms';
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background: linear-gradient(135deg, #d97706, #f59e0b);">
                <i class="fas fa-flask"></i>
            </div>
            <div>
                <div class="page-title">Sampling & Lab Testing</div>
                <div class="page-subtitle">All Sampling and Laboratory Testing Forms (F0449)</div>
            </div>
        </div>
        <div class="page-actions">
            <a href="<?= $B ?>/forms/sampling.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> New Sampling Form
            </a>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body" style="padding: 16px 24px;">
        <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label class="form-label">Search</label>
                  <input data-live-search type="text" name="search" class="form-control" placeholder="Company name, auditor..."
                      value="<?= sanitize($search) ?>">
            </div>
            <div class="form-group" style="min-width: 150px;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="submitted" <?= $status === 'submitted' ? 'selected' : '' ?>>Submitted</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                <a href="<?= $B ?>/records/sampling.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon" style="background: #d97706;"><i class="fas fa-flask"></i></div>
            <div>
                <div class="card-title">Sampling Forms</div>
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
                    <th>Sampling Date</th>
                    <th>Lead Auditor</th>
                    <th>Article</th>
                    <th>Testing Method</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 40px; color: var(--gray-400);">
                        <i class="fas fa-flask" style="font-size: 32px; display: block; margin-bottom: 12px;"></i>
                        No sampling forms found.
                        <br><a href="<?= $B ?>/forms/sampling.php" class="btn btn-primary btn-sm mt-2">Create First Sampling Form</a>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($records as $r): ?>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500); font-size: 12px;">F0449-<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td>
                        <div style="font-weight: 500;"><?= sanitize($r['company_name'] ?: '—') ?></div>
                        <?php if ($r['company_country']): ?>
                        <div style="font-size: 11px; color: var(--gray-400);"><i class="fas fa-map-marker-alt"></i> <?= sanitize($r['company_country']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-size: 12px;"><?= $r['sampling_date'] ? date('d M Y', strtotime($r['sampling_date'])) : '—' ?></td>
                    <td><?= sanitize($r['lead_auditor'] ?: '—') ?></td>
                    <td style="font-size: 12px; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?= sanitize($r['article_description'] ?: '—') ?>
                    </td>
                    <td style="font-size: 12px;">
                        <?php
                        $methods = [];
                        if ($r['lab_method_dna']) $methods[] = 'DNA';
                        if ($r['lab_method_hplc']) $methods[] = 'HPLC';
                        if ($r['lab_method_pcr']) $methods[] = 'PCR';
                        if ($r['lab_method_elisa']) $methods[] = 'ELISA';
                        if ($r['lab_method_other']) $methods[] = 'Other';
                        echo $methods ? implode(', ', $methods) : '—';
                        ?>
                    </td>
                    <td>
                        <?php
                        $statusBadge = ['draft' => 'badge-gray', 'submitted' => 'badge-success'];
                        ?>
                        <span class="badge <?= $statusBadge[$r['status']] ?? 'badge-gray' ?>"><?= ucfirst($r['status']) ?></span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= $B ?>/forms/sampling.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="<?= $B ?>/forms/sampling.php?id=<?= $r['id'] ?>&print=1" class="btn btn-sm btn-print" title="Print" target="_blank">
                                <i class="fas fa-print"></i>
                            </a>
                            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this sampling form?')">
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
