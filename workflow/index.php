<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Certificering Workflow';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <span>Workflow</span>';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$db->exec("UPDATE audit_plans SET client_id = CAST(company_id AS UNSIGNED) WHERE client_id IS NULL AND company_id REGEXP '^[0-9]+$'");
// Backfill client_id for NCR, DMC and Sampling where company name matches a client
// Use explicit collation to avoid mixing collations between tables
$db->exec("UPDATE ncr_audit_reports n JOIN clients c ON TRIM(n.company_name) COLLATE utf8mb4_unicode_ci = TRIM(c.company_name) COLLATE utf8mb4_unicode_ci SET n.client_id = c.id WHERE n.client_id IS NULL AND n.company_name IS NOT NULL AND n.company_name != ''");
$db->exec("UPDATE dmc_reports d JOIN clients c ON TRIM(d.company_names) COLLATE utf8mb4_unicode_ci = TRIM(c.company_name) COLLATE utf8mb4_unicode_ci SET d.client_id = c.id WHERE d.client_id IS NULL AND d.company_names IS NOT NULL AND d.company_names != ''");
$db->exec("UPDATE sampling_forms s JOIN clients c ON TRIM(s.company_name) COLLATE utf8mb4_unicode_ci = TRIM(c.company_name) COLLATE utf8mb4_unicode_ci SET s.client_id = c.id WHERE s.client_id IS NULL AND s.company_name IS NOT NULL AND s.company_name != ''");
$clientId = (int)($_GET['client_id'] ?? 0);
$search = trim($_GET['search'] ?? '');

// Build where clause (allow searching by company name or client code)
$where = ['1=1'];
$params = [];
if ($clientId) { $where[] = 'c.id = ?'; $params[] = $clientId; }
if ($search !== '') {
    $where[] = "(c.company_name LIKE ? OR c.client_code LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}

$whereStr = implode(' AND ', $where);

// Get clients with their workflow status
$sql = "SELECT c.*, 
    (SELECT COUNT(*) FROM audit_plans ap WHERE ap.client_id = c.id) as audit_count,
    (SELECT COUNT(*) FROM ncr_audit_reports ncr WHERE ncr.client_id = c.id) as ncr_count,
    (SELECT COUNT(*) FROM ncr_audit_reports ncr WHERE ncr.client_id = c.id AND ncr.status = 'closed') as ncr_closed,
    (SELECT COUNT(*) FROM dmc_reports d WHERE d.client_id = c.id) as dmc_count,
    (SELECT COUNT(*) FROM certificates cert WHERE cert.client_id = c.id AND cert.status = 'active') as active_certs,
    (SELECT COUNT(*) FROM application_forms af WHERE af.client_id = c.id) as app_count,
    (SELECT COUNT(*) FROM checklist_submissions cs WHERE cs.client_id = c.id) as checklist_count
    FROM clients c WHERE $whereStr";

if ($clientId) {
    $sql .= " ORDER BY c.certification_status, c.company_name";
} else {
    $sql .= " ORDER BY FIELD(c.certification_status,'in_audit','application','prospect','certified','suspended','expired','withdrawn'), c.company_name";
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();

$steps = [
    'application_received' => ['label' => '1. Aanvraag', 'icon' => 'fa-file-alt', 'color' => '#6c757d'],
    'application_review' => ['label' => '2. Review', 'icon' => 'fa-search', 'color' => '#17a2b8'],
    'proposal_sent' => ['label' => '3. Voorstel', 'icon' => 'fa-paper-plane', 'color' => '#17a2b8'],
    'contract_signed' => ['label' => '4. Contract', 'icon' => 'fa-file-signature', 'color' => '#fd7e14'],
    'audit_preparation' => ['label' => '5. Voorbereiding', 'icon' => 'fa-tasks', 'color' => '#fd7e14'],
    'stage1_audit' => ['label' => '6. Stage 1 Audit', 'icon' => 'fa-clipboard-check', 'color' => '#ffc107'],
    'stage2_audit' => ['label' => '7. Stage 2 Audit', 'icon' => 'fa-clipboard-check', 'color' => '#ffc107'],
    'ncr_open' => ['label' => '8. NCR Open', 'icon' => 'fa-exclamation-triangle', 'color' => '#dc3545'],
    'ncr_closed' => ['label' => '9. NCR Gesloten', 'icon' => 'fa-check-circle', 'color' => '#28a745'],
    'document_review' => ['label' => '10. Doc Review', 'icon' => 'fa-folder-open', 'color' => '#6610f2'],
    'dmc_review' => ['label' => '11. DMC Besluit', 'icon' => 'fa-gavel', 'color' => '#6610f2'],
    'certificate_issued' => ['label' => '12. Certificaat', 'icon' => 'fa-award', 'color' => '#1B5E20'],
];

function getWorkflowStep($client) {
    // Prefer real data over stored certification_status. Determine step by existence of records.
    if (!empty($client['active_certs'])) return 'certificate_issued';

    // If DMC decisions exist, show DMC review (give DMC priority over open NCRs)
    if (!empty($client['dmc_count'])) return 'dmc_review';

    // If there are open NCRs, show NCR open
    if (!empty($client['ncr_count']) && intval($client['ncr_closed']) < intval($client['ncr_count'])) return 'ncr_open';

    // If audits exist, show audit stage
    if (!empty($client['audit_count'])) return 'stage2_audit';

    // If checklist exists and application exists, move to checklist/review
    if (!empty($client['checklist_count'])) return 'stage1_audit';

    if (!empty($client['app_count'])) return 'application_review';

    return 'application_received';
}
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-project-diagram"></i> Certificering Workflow</h1>
        <p class="page-subtitle">Overzicht van het volledige HQC certificeringsproces per klant</p>
    </div>
</div>

<!-- Process Overview -->
<div class="card" style="margin-bottom:2rem;">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle"></i> HQC Certificeringsproces (P04)</h3></div>
    <div class="card-body">
        <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
            <?php foreach ($steps as $key => $step): ?>
            <div style="display:flex;align-items:center;gap:0.3rem;">
                <div style="background:<?= $step['color'] ?>;color:#fff;border-radius:50%;width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-size:0.75rem;">
                    <i class="fas <?= $step['icon'] ?>"></i>
                </div>
                <span style="font-size:0.8rem;font-weight:500;"><?= $step['label'] ?></span>
                <?php if ($key !== 'certificate_issued'): ?>
                <i class="fas fa-chevron-right" style="color:#ccc;font-size:0.7rem;margin:0 0.2rem;"></i>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Client Workflow Cards -->
        <div class="card" style="margin-bottom:1.5rem;">
                <div class="card-body">
                <form method="GET" class="filter-form" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
                    <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                        <label class="form-label"><?= t('search') ?></label>
                        <div class="input-icon">
                            <i class="fas fa-search"></i>
                            <input data-live-search type="text" name="search" class="form-control" placeholder="Bedrijfsnaam of Client Code" value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div style="margin:0;">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> <?= t('filter') ?></button>
                        <a href="<?= $B ?>/workflow/index.php" class="btn btn-secondary"><i class="fas fa-times"></i> <?= t('reset') ?></a>
                    </div>
                    <?php if ($clientId): ?>
                        <input type="hidden" name="client_id" value="<?= (int)$clientId ?>">
                    <?php endif; ?>
                </form>
            </div>
        </div>
<?php if (empty($clients)): ?>
<div class="empty-state" style="text-align:center;padding:3rem;">
    <i class="fas fa-project-diagram" style="font-size:3rem;color:#ccc;display:block;margin-bottom:1rem;"></i>
    <h3>Geen klanten gevonden</h3>
    <a href="<?= $B ?>/clients/add.php" class="btn btn-primary"><i class="fas fa-plus"></i> Klant Toevoegen</a>
</div>
<?php else: ?>
<div class="searchable-list">
<?php foreach ($clients as $c): ?>
<?php
$currentStep = getWorkflowStep($c);
$stepKeys = array_keys($steps);
$currentIdx = array_search($currentStep, $stepKeys);
$statusColors = ['prospect'=>'#6c757d','application'=>'#17a2b8','in_audit'=>'#ffc107','certified'=>'#1B5E20','suspended'=>'#dc3545','withdrawn'=>'#343a40','expired'=>'#6c757d'];
$statusLabels = ['prospect'=>'Prospect','application'=>'Aanvraag','in_audit'=>'In Audit','certified'=>'Gecertificeerd','suspended'=>'Geschorst','withdrawn'=>'Ingetrokken','expired'=>'Verlopen'];
?>
<div class="card" style="margin-bottom:1.5rem;border-left:4px solid <?= $statusColors[$c['certification_status']] ?? '#ccc' ?>;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <h3 style="margin:0;font-size:1.1rem;">
                <a href="<?= $B ?>/clients/view.php?id=<?= $c['id'] ?>" style="color:inherit;text-decoration:none;">
                    <?= sanitize($c['company_name']) ?>
                </a>
            </h3>
            <small style="color:#888;"><?= sanitize($c['client_code'] ?? '') ?> | <?= ucfirst(str_replace('_',' ',$c['company_type'])) ?></small>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;">
            <span style="background:<?= $statusColors[$c['certification_status']] ?? '#ccc' ?>;color:#fff;padding:3px 10px;border-radius:20px;font-size:0.8rem;font-weight:600;">
                <?= $statusLabels[$c['certification_status']] ?? $c['certification_status'] ?>
            </span>
            <a href="<?= $B ?>/clients/view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-eye"></i></a>
        </div>
    </div>
    <div class="card-body" style="padding:1rem;">
        <!-- Progress Bar -->
        <div style="display:flex;gap:3px;margin-bottom:1rem;">
            <?php foreach ($stepKeys as $idx => $key): ?>
            <?php
            $isDone = $idx < $currentIdx;
            $isCurrent = $idx === $currentIdx;
            $bg = $isDone ? '#1B5E20' : ($isCurrent ? $steps[$key]['color'] : '#e9ecef');
            $textColor = ($isDone || $isCurrent) ? '#fff' : '#aaa';
            ?>
            <div style="flex:1;height:8px;background:<?= $bg ?>;border-radius:2px;" title="<?= $steps[$key]['label'] ?>"></div>
            <?php endforeach; ?>
        </div>
        <div style="font-size:0.85rem;color:#666;margin-bottom:1rem;">
            <strong>Huidige stap:</strong> <?= $steps[$currentStep]['label'] ?? $currentStep ?>
        </div>
        <!-- Stats -->
        <div style="display:flex;gap:1rem;flex-wrap:wrap;">
            <span style="font-size:0.8rem;"><i class="fas fa-file-alt" style="color:#17a2b8;"></i> <?= $c['app_count'] ?> aanvragen</span>
            <span style="font-size:0.8rem;"><i class="fas fa-clipboard-list" style="color:#fd7e14;"></i> <?= $c['audit_count'] ?> audits</span>
            <span style="font-size:0.8rem;"><i class="fas fa-exclamation-triangle" style="color:#dc3545;"></i> <?= $c['ncr_count'] ?> NCR's (<?= $c['ncr_closed'] ?> gesloten)</span>
            <span style="font-size:0.8rem;"><i class="fas fa-gavel" style="color:#6610f2;"></i> <?= $c['dmc_count'] ?> DMC</span>
            <span style="font-size:0.8rem;"><i class="fas fa-award" style="color:#1B5E20;"></i> <?= $c['active_certs'] ?> actieve cert.</span>
        </div>
        <!-- Quick Actions -->
        <div style="margin-top:1rem;display:flex;gap:0.5rem;flex-wrap:wrap;">
            <a href="<?= $B ?>/forms/audit-plan.php?client_id=<?= $c['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-plus"></i> Audit Plan</a>
            <a href="<?= $B ?>/forms/ncr-report.php?client_id=<?= $c['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-plus"></i> NCR</a>
            <a href="<?= $B ?>/forms/dmc-report.php?client_id=<?= $c['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-plus"></i> DMC</a>
            <?php if ($c['certification_status'] !== 'certified'): ?>
            <a href="<?= $B ?>/certificates/add.php?client_id=<?= $c['id'] ?>" class="btn btn-sm btn-success"><i class="fas fa-award"></i> Certificaat Uitgeven</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
