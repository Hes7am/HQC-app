<?php
require_once __DIR__ . '/../includes/config.php';
$lang = getCurrentLang();
$pageTitle = t('all_clients');
$breadcrumb = '<a href="' . BASE_URL . '/index.php">' . t('dashboard') . '</a> <i class="fas fa-chevron-right"></i> <span>' . t('clients') . '</span>';
// header.php is included later after any possible redirects (delete handler)
// to avoid "headers already sent" errors when calling header() earlier.

$db = getDB();

$currentUser = getCurrentUser();

// Handle delete (admins only) - also remove related records and files
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!isset($currentUser['role']) || !in_array($currentUser['role'], ['admin','auditor'])) {
        setFlash('error', 'Not authorized.');
        header('Location: ' . BASE_URL . '/clients/index.php');
        exit;
    }
    $delId = intval($_POST['delete_id']);
    try {
        $db->beginTransaction();

        // Files stored in file_uploads
        $fstmt = $db->prepare('SELECT file_path FROM file_uploads WHERE client_id = ?');
        $fstmt->execute([$delId]);
        $files = $fstmt->fetchAll();
        foreach ($files as $f) {
            if (!empty($f['file_path']) && is_file(__DIR__ . '/../' . $f['file_path'])) {
                @unlink(__DIR__ . '/../' . $f['file_path']);
            }
        }

        // Files stored in product_certificate_uploads
        $pstmt = $db->prepare('SELECT file_path FROM product_certificate_uploads WHERE client_id = ?');
        $pstmt->execute([$delId]);
        $pfiles = $pstmt->fetchAll();
        foreach ($pfiles as $pf) {
            if (!empty($pf['file_path']) && is_file(__DIR__ . '/../' . $pf['file_path'])) {
                @unlink(__DIR__ . '/../' . $pf['file_path']);
            }
        }

        // Checklist master table files
        $cmstmt = $db->prepare('SELECT master_table_file FROM checklist_submissions WHERE client_id = ? AND master_table_file IS NOT NULL');
        $cmstmt->execute([$delId]);
        $cmfiles = $cmstmt->fetchAll();
        foreach ($cmfiles as $cmf) {
            if (!empty($cmf['master_table_file']) && is_file(__DIR__ . '/../' . $cmf['master_table_file'])) {
                @unlink(__DIR__ . '/../' . $cmf['master_table_file']);
            }
        }

        // Delete from tables that reference client_id
        $tables = [
            'users', 'product_certificate_uploads', 'file_uploads', 'checklist_submissions', 'halal_master_table',
            'certificates', 'certification_steps', 'certification_workflow', 'audit_attendance', 'audit_time_calculations',
            'audit_plans', 'application_forms', 'application_reviews', 'ncr_audit_reports', 'dmc_reports', 'complaints',
            'contracts', 'invoices', 'material_declarations', 'pork_free_declarations', 'product_certificate_uploads', 'sampling_forms'
        ];

        foreach ($tables as $t) {
            $dsql = "DELETE FROM `$t` WHERE client_id = ?";
            $dst = $db->prepare($dsql);
            $dst->execute([$delId]);
        }

        // Finally remove client record
        $stmt = $db->prepare('DELETE FROM clients WHERE id = ?');
        $stmt->execute([$delId]);

        $db->commit();
        setFlash('success', 'Client and related data deleted.');
    } catch (Exception $e) {
        $db->rollBack();
        setFlash('error', 'Unable to delete client: ' . $e->getMessage());
    }
    header('Location: ' . BASE_URL . '/clients/index.php');
    exit;
}

$search = $_GET['search'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$filterType = $_GET['type'] ?? '';

$where = ['1=1'];
$params = [];
if ($search) {
    $where[] = "(c.company_name LIKE ? OR c.client_code LIKE ? OR c.contact_person LIKE ? OR c.contact_email LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]);
}
if ($filterStatus) { $where[] = "c.certification_status = ?"; $params[] = $filterStatus; }
if ($filterType) { $where[] = "c.company_type = ?"; $params[] = $filterType; }

$whereStr = implode(' AND ', $where);
$prodExpr = "NULL as product_count";
try {
    $colCheck = $db->prepare("SELECT COUNT(*) as c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'checklist_submissions' AND COLUMN_NAME = 'master_table_product_count'");
    $colCheck->execute();
    $colRow = $colCheck->fetch();
    if (intval($colRow['c']) > 0) {
        $prodExpr = "(SELECT MAX(cs.master_table_product_count) FROM checklist_submissions cs WHERE cs.client_id = c.id) as product_count";
    }
} catch (Exception $e) {
    // leave prodExpr as NULL if information_schema query fails
}

$sql = "SELECT c.*, 
    (SELECT COUNT(*) FROM certification_workflow w WHERE w.client_id = c.id) as workflow_count,
    (SELECT COUNT(*) FROM certificates cert WHERE cert.client_id = c.id AND cert.status = 'active') as active_certs,
    " . $prodExpr . " 
    FROM clients c WHERE $whereStr ORDER BY c.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();

$statusColors = [
    'prospect' => 'badge-secondary', 'application' => 'badge-info',
    'in_audit' => 'badge-warning', 'certified' => 'badge-success',
    'suspended' => 'badge-danger', 'withdrawn' => 'badge-dark', 'expired' => 'badge-secondary'
];

// Type labels translated
$typeLabels = [
    'meat_processing' => $lang==='nl' ? 'Vleesverwerking' : ($lang==='ar' ? 'معالجة اللحوم' : 'Meat Processing'),
    'manufacturing'   => $lang==='nl' ? 'Productie' : ($lang==='ar' ? 'تصنيع' : 'Manufacturing'),
    'slaughtering'    => $lang==='nl' ? 'Slachterij' : ($lang==='ar' ? 'مسلخ' : 'Slaughtering'),
    'cosmetics'       => $lang==='nl' ? 'Cosmetica' : ($lang==='ar' ? 'مستحضرات تجميل' : 'Cosmetics'),
    'other'           => $lang==='nl' ? 'Overig' : ($lang==='ar' ? 'أخرى' : 'Other'),
];

// Include header after processing (so header() redirects can run earlier)
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-building"></i> <?= t('all_clients') ?></h1>
        <p class="page-subtitle"><?= $lang==='nl' ? 'Beheer alle HQC-klanten en hun certificeringsstatus' : ($lang==='ar' ? 'إدارة جميع عملاء HQC وحالة شهاداتهم' : 'Manage all HQC clients and their certification status') ?></p>
    </div>
    <div class="page-header-right">
        <a href="<?= $B ?>/clients/add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> <?= t('new_client') ?>
        </a>
    </div>
</div>

<!-- Stats Row -->
<?php
$statsStmt = $db->query("SELECT 
    COUNT(*) as total,
    SUM(certification_status='certified') as certified,
    SUM(certification_status='in_audit') as in_audit,
    SUM(certification_status='application') as application,
    SUM(certification_status='suspended') as suspended
    FROM clients");
$stats = $statsStmt->fetch();
?>
<div class="stats-row" style="display:grid;grid-template-columns:repeat(5,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card"><div class="stat-number"><?= $stats['total'] ?></div><div class="stat-label"><?= $lang==='nl'?'Totaal Klanten':($lang==='ar'?'إجمالي العملاء':'Total Clients') ?></div></div>
    <div class="stat-card stat-success"><div class="stat-number"><?= $stats['certified'] ?></div><div class="stat-label"><?= t('certified') ?></div></div>
    <div class="stat-card stat-warning"><div class="stat-number"><?= $stats['in_audit'] ?></div><div class="stat-label"><?= t('in_audit') ?></div></div>
    <div class="stat-card stat-info"><div class="stat-number"><?= $stats['application'] ?></div><div class="stat-label"><?= t('application') ?></div></div>
    <div class="stat-card stat-danger"><div class="stat-number"><?= $stats['suspended'] ?></div><div class="stat-label"><?= t('suspended') ?></div></div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-body">
        <form method="GET" class="filter-form" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                <label class="form-label"><?= t('search') ?></label>
                <div class="input-icon">
                    <i class="fas fa-search"></i>
                    <input data-live-search type="text" name="search" class="form-control" placeholder="<?= $lang==='nl'?'Bedrijfsnaam, code, contactpersoon...':($lang==='ar'?'اسم الشركة، الرمز، جهة الاتصال...':'Company name, code, contact...') ?>" value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                <label class="form-label"><?= t('status') ?></label>
                <select name="status" class="form-control">
                    <option value=""><?= $lang==='nl'?'Alle statussen':($lang==='ar'?'جميع الحالات':'All statuses') ?></option>
                    <?php foreach ($statusColors as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $filterStatus === $k ? 'selected' : '' ?>><?= t($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                <label class="form-label"><?= t('type') ?></label>
                <select name="type" class="form-control">
                    <option value=""><?= $lang==='nl'?'Alle types':($lang==='ar'?'جميع الأنواع':'All types') ?></option>
                    <?php foreach ($typeLabels as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $filterType === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="margin:0;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> <?= t('filter') ?></button>
                <a href="<?= $B ?>/clients/index.php" class="btn btn-secondary"><i class="fas fa-times"></i> <?= t('reset') ?></a>
            </div>
        </form>
    </div>
</div>

<!-- Clients Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list"></i> <?= t('clients') ?> (<?= count($clients) ?>)</h3>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($clients)): ?>
        <div class="empty-state" style="padding:3rem;text-align:center;">
            <i class="fas fa-building" style="font-size:3rem;color:var(--gray-300);margin-bottom:1rem;display:block;"></i>
            <h3><?= $lang==='nl'?'Geen klanten gevonden':($lang==='ar'?'لم يتم العثور على عملاء':'No clients found') ?></h3>
            <p><?= $lang==='nl'?'Voeg een nieuwe klant toe om te beginnen.':($lang==='ar'?'أضف عميلاً جديداً للبدء.':'Add a new client to get started.') ?></p>
            <a href="<?= $B ?>/clients/add.php" class="btn btn-primary"><i class="fas fa-plus"></i> <?= t('new_client') ?></a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table searchable-table">
                <thead>
                    <tr>
                        <th><?= t('client_code') ?></th>
                        <th><?= t('company_name') ?></th>
                        <th><?= t('type') ?></th>
                        <th><?= t('country') ?></th>
                        <th><?= t('contact_person') ?></th>
                        <th><?= t('status') ?></th>
                        <th><?= t('certificate_expiry') ?></th>
                        <th><?= t('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $client): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($client['client_code'] ?? '-') ?></code></td>
                        <td>
                            <strong><?= htmlspecialchars($client['company_name']) ?></strong>
                            <?php if ($client['active_certs'] > 0): ?>
                            <span class="badge badge-success" style="margin-left:0.5rem;font-size:0.65rem;">✓ Halal</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $typeLabels[$client['company_type']] ?? htmlspecialchars($client['company_type']) ?></td>
                        <td><?= htmlspecialchars($client['country'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($client['contact_person'] ?? '-') ?></td>
                        <td>
                            <span class="badge <?= $statusColors[$client['certification_status']] ?? 'badge-secondary' ?>">
                                <?= t($client['certification_status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($client['certificate_expiry']): ?>
                                <?php
                                $expiry = strtotime($client['certificate_expiry']);
                                $now = time();
                                $daysLeft = round(($expiry - $now) / 86400);
                                $cls = $daysLeft < 0 ? 'text-danger' : ($daysLeft < 60 ? 'text-warning' : 'text-success');
                                ?>
                                <span class="<?= $cls ?>">
                                    <?= date('d-m-Y', $expiry) ?>
                                    <?php if ($daysLeft < 90): ?>
                                    <small>(<?= $daysLeft < 0 ? t('expired') : $daysLeft . ($lang==='ar'?' يوم':($lang==='nl'?' dagen':' days')) ?>)</small>
                                    <?php endif; ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($client['product_count'])): ?>
                            <span class="badge badge-primary" title="Products in Master Table" style="margin-right:0.5rem;"><?= intval($client['product_count']) ?> products</span>
                            <?php endif; ?>
                            <div class="action-buttons">
                                <a href="<?= $B ?>/clients/view.php?id=<?= $client['id'] ?>" class="btn btn-sm btn-info" title="<?= t('view') ?>">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?= $B ?>/clients/edit.php?id=<?= $client['id'] ?>" class="btn btn-sm btn-warning" title="<?= t('edit') ?>">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?= $B ?>/workflow/index.php?client_id=<?= $client['id'] ?>" class="btn btn-sm btn-primary" title="<?= t('workflow') ?>">
                                    <i class="fas fa-project-diagram"></i>
                                </a>
                                <?php if (in_array($currentUser['role'] ?? '', ['admin','auditor'])): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this client?')">
                                    <input type="hidden" name="delete_id" value="<?= $client['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
