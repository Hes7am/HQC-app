<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $db->prepare('DELETE FROM audit_plans WHERE id = ?');
    $stmt->execute([intval($_POST['delete_id'])]);
    setFlash('success', 'Audit plan deleted.');
    header('Location: ' . BASE_URL . '/records/audits.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$year = $_GET['year'] ?? '';

// Build where clause
$where = [];
$params = [];
if ($search) {
    $where[] = '(company_name LIKE ? OR hqc_contact_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status) {
    $where[] = 'status = ?';
    $params[] = $status;
}
if ($year) {
    $where[] = 'YEAR(audit_date) = ?';
    $params[] = $year;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $db->prepare("SELECT * FROM audit_plans $whereSQL ORDER BY audit_date DESC, created_at DESC");
$stmt->execute($params);
$records = $stmt->fetchAll();

// years list for filter
$years = $db->query("SELECT DISTINCT YEAR(audit_date) as y FROM audit_plans WHERE audit_date IS NOT NULL ORDER BY y DESC")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'All Audit Plans';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / All Audit Plans';
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--primary-dark);">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div>
                <div class="page-title">Audit Plans</div>
                <div class="page-subtitle">All HQC Audit Planning Forms (F0401)</div>
            </div>
        </div>
        <div class="page-actions">
            <a href="<?= $B ?>/forms/audit-plan.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Audit Plan</a>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body" style="padding: 16px 24px;">
        <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label class="form-label">Search</label>
                <input data-live-search type="text" name="search" class="form-control" placeholder="Company name, auditor..." value="<?= sanitize($search) ?>">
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
            <div class="form-group" style="min-width: 160px;">
                <label class="form-label">Year</label>
                <select name="year" class="form-control">
                    <option value="">All Years</option>
                    <?php foreach ($years as $y): ?>
                        <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                <a href="<?= $B ?>/records/audits.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon" style="background: var(--gold);"><i class="fas fa-clipboard-list"></i></div>
            <div>
                <div class="card-title">Audit Plans</div>
                <div class="card-subtitle"><?= count($records) ?> record(s) found</div>
            </div>
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php
        // Group records by year (use audit_date when available, otherwise group under 'No Date')
        $grouped = [];
        foreach ($records as $r) {
            $yr = $r['audit_date'] ? date('Y', strtotime($r['audit_date'])) : 'No Date';
            $grouped[$yr][] = $r;
        }

        // Sort years descending, keep 'No Date' last
        uksort($grouped, function($a, $b) {
            if ($a === 'No Date') return 1;
            if ($b === 'No Date') return -1;
            return intval($b) <=> intval($a);
        });

        if (empty($grouped)):
        ?>
        <div style="padding: 24px; text-align: center; color: var(--gray-400);">
            <i class="fas fa-clipboard-list" style="font-size: 32px; display: block; margin-bottom: 12px;"></i>
            No audit plans found.
            <br><a href="<?= $B ?>/forms/audit-plan.php" class="btn btn-primary btn-sm mt-2">Create First Audit Plan</a>
        </div>
        <?php else:
            foreach ($grouped as $yr => $rows): ?>
        <div style="padding: 16px 24px; border-top: 1px solid var(--gray-100);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <div style="font-weight:600; font-size:16px;">Audit Plans <?= $yr ?></div>
                <div style="font-size:12px; color:var(--gray-500);">&nbsp;</div>
            </div>
            <div class="table-container" style="border: none; border-radius: 0;">
                <table class="searchable-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Company</th>
                            <th>Audit Date</th>
                            <th>Lead Auditor</th>
                            <th>Audit Type</th>
                            <th>Standard</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td style="font-weight: 600; color: var(--gray-500); font-size: 12px;">F0401-<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
                            <td>
                                <div style="font-weight: 500;"><?= sanitize($r['company_name'] ?: '—') ?></div>
                                <?php if ($r['company_country']): ?>
                                <div style="font-size: 11px; color: var(--gray-400);"><i class="fas fa-map-marker-alt"></i> <?= sanitize($r['company_country']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12px;"><?= $r['audit_date'] ? date('d M Y', strtotime($r['audit_date'])) : '—' ?></td>
                            <td><?= sanitize($r['hqc_contact_name'] ?: '—') ?></td>
                            <td style="font-size: 12px;">
                                <?php
                                $types = [];
                                if ($r['audit_type_stage1_remote']) $types[] = 'Stage 1 Remote';
                                if ($r['audit_type_stage1_onsite']) $types[] = 'Stage 1 On-site';
                                if ($r['audit_type_stage2_onsite']) $types[] = 'Stage 2 On-site';
                                if ($r['audit_type_stage2_remote']) $types[] = 'Stage 2 Remote';
                                if ($r['audit_type_recertification']) $types[] = 'Re-Cert';
                                if ($r['audit_type_surveillance']) $types[] = 'Surveillance';
                                echo $types ? implode(', ', $types) : '—';
                                ?>
                            </td>
                            <td style="font-size: 12px;">
                                <?php
                                $stds = [];
                                if ($r['standard_gso2055']) $stds[] = 'GSO 2055';
                                if ($r['standard_smiic1']) $stds[] = 'SMIIC 1';
                                if ($r['standard_ms1500']) $stds[] = 'MS 1500';
                                if ($r['standard_bpjph']) $stds[] = 'BPJPH';
                                echo $stds ? implode(', ', $stds) : ($r['standard_other'] ?: '—');
                                ?>
                            </td>
                            <td>
                                <?php $statusBadge = ['draft' => 'badge-gray', 'submitted' => 'badge-warning', 'approved' => 'badge-success']; ?>
                                <span class="badge <?= $statusBadge[$r['status']] ?? 'badge-gray' ?>"><?= ucfirst($r['status']) ?></span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= $B ?>/forms/audit-plan.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline" title="Edit"><i class="fas fa-edit"></i></a>
                                    <a href="<?= $B ?>/forms/audit-plan.php?id=<?= $r['id'] ?>&print=1" class="btn btn-sm btn-print" title="Print" target="_blank"><i class="fas fa-print"></i></a>
                                    <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this audit plan?')">
                                        <input type="hidden" name="delete_id" value="<?= $r['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
