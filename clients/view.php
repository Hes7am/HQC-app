<?php
require_once __DIR__ . '/../includes/config.php';
$clientId = (int)($_GET['id'] ?? 0);
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();
if (!$client) { header('Location: ' . BASE_URL . '/clients/index.php'); exit; }

$pageTitle = sanitize($client['company_name']);
$breadcrumb = '<a href="' . BASE_URL . '/index.php">' . t('dashboard') . '</a> <i class="fas fa-chevron-right"></i> <a href="' . BASE_URL . '/clients/index.php">' . t('all_clients') . '</a> <i class="fas fa-chevron-right"></i> <span>' . $pageTitle . '</span>';

// Get related records
$auditStmt = $db->prepare("SELECT * FROM audit_plans WHERE client_id = ? ORDER BY created_at DESC LIMIT 5");
$auditStmt->execute([$clientId]);
$audits = $auditStmt->fetchAll();

$ncrStmt = $db->prepare("SELECT * FROM ncr_audit_reports WHERE client_id = ? ORDER BY created_at DESC LIMIT 5");
$ncrStmt->execute([$clientId]);
$ncrs = $ncrStmt->fetchAll();

$certStmt = $db->prepare("SELECT * FROM certificates WHERE client_id = ? ORDER BY issue_date DESC");
$certStmt->execute([$clientId]);
$certs = $certStmt->fetchAll();

$appStmt = $db->prepare("SELECT * FROM application_forms WHERE client_id = ? ORDER BY created_at DESC LIMIT 3");
$appStmt->execute([$clientId]);
$apps = $appStmt->fetchAll();

// DMC reports, master tables and checklist submissions
$dmcStmt = $db->prepare("SELECT * FROM dmc_reports WHERE client_id = ? ORDER BY created_at DESC LIMIT 5");
$dmcStmt->execute([$clientId]);
$dmcs = $dmcStmt->fetchAll();

$mtStmt = $db->prepare("SELECT * FROM halal_master_table WHERE client_id = ? ORDER BY created_at DESC LIMIT 5");
$mtStmt->execute([$clientId]);
$masterTables = $mtStmt->fetchAll();

$csStmt = $db->prepare("SELECT * FROM checklist_submissions WHERE client_id = ? ORDER BY created_at DESC LIMIT 5");
$csStmt->execute([$clientId]);
$checklists = $csStmt->fetchAll();

$statusColors = ['prospect'=>'badge-secondary','application'=>'badge-info','in_audit'=>'badge-warning','certified'=>'badge-success','suspended'=>'badge-danger','withdrawn'=>'badge-dark','expired'=>'badge-secondary'];
$statusLabels = ['prospect'=>'Prospect','application'=>'Aanvraag','in_audit'=>'In Audit','certified'=>'Gecertificeerd','suspended'=>'Geschorst','withdrawn'=>'Ingetrokken','expired'=>'Verlopen'];
$typeLabels = ['meat_processing'=>'Vleesverwerking','manufacturing'=>'Productie','slaughtering'=>'Slachterij','cosmetics'=>'Cosmetica','other'=>'Overig'];
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-building"></i> <?= sanitize($client['company_name']) ?></h1>
        <p class="page-subtitle">
            <code><?= sanitize($client['client_code'] ?? '') ?></code> &nbsp;|&nbsp;
            <span class="badge <?= $statusColors[$client['certification_status']] ?? 'badge-secondary' ?>">
                <?= $statusLabels[$client['certification_status']] ?? $client['certification_status'] ?>
            </span>
        </p>
    </div>
    <div class="page-header-right">
        <a href="<?= $B ?>/clients/edit.php?id=<?= $clientId ?>" class="btn btn-warning"><i class="fas fa-edit"></i> <?= t('edit') ?></a>
        <a href="<?= $B ?>/forms/application.php?client_id=<?= $clientId ?>" class="btn btn-primary"><i class="fas fa-plus"></i> <?= t('start_new_form') ?></a>
        <button onclick="window.print()" class="btn btn-secondary"><i class="fas fa-print"></i> <?= t('print') ?></button>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

    <!-- Client Info -->
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle"></i> <?= t('company_information') ?></h3></div>
        <div class="card-body">
            <table class="detail-table">
                <tr><th>Officiële naam</th><td><?= sanitize($client['official_company_name'] ?? '—') ?></td></tr>
                <tr><th>KvK nummer</th><td><?= sanitize($client['business_reg_number'] ?? '—') ?></td></tr>
                <tr><th>Type</th><td><?= $typeLabels[$client['company_type']] ?? $client['company_type'] ?></td></tr>
                <tr><th>Risicoklasse</th><td><?= ucfirst(str_replace('_',' ',$client['risk_classification'] ?? '—')) ?></td></tr>
                <tr><th>Adres</th><td><?= sanitize($client['address'] ?? '—') ?></td></tr>
                <tr><th>Stad</th><td><?= sanitize($client['city'] ?? '—') ?>, <?= sanitize($client['postal_code'] ?? '') ?></td></tr>
                <tr><th>Land</th><td><?= sanitize($client['country'] ?? '—') ?></td></tr>
                <tr><th>Website</th><td><?php if ($client['website']): ?><a href="<?= htmlspecialchars($client['website']) ?>" target="_blank"><?= sanitize($client['website']) ?></a><?php else: ?>—<?php endif; ?></td></tr>
            </table>
        </div>
    </div>

    <!-- Contact Info -->
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-user"></i> <?= t('contact_info') ?></h3></div>
        <div class="card-body">
            <table class="detail-table">
                <tr><th>Contactpersoon</th><td><?= sanitize($client['contact_person'] ?? '—') ?></td></tr>
                <tr><th>E-mail</th><td><?php if ($client['contact_email']): ?><a href="mailto:<?= htmlspecialchars($client['contact_email']) ?>"><?= sanitize($client['contact_email']) ?></a><?php else: ?>—<?php endif; ?></td></tr>
                <tr><th>Telefoon</th><td><?= sanitize($client['contact_phone'] ?? '—') ?></td></tr>
                <tr><th>Cert. status</th><td><span class="badge <?= $statusColors[$client['certification_status']] ?>"><?= $statusLabels[$client['certification_status']] ?></span></td></tr>
                <tr><th>Cert. vervaldatum</th><td><?= $client['certificate_expiry'] ? date('d-m-Y', strtotime($client['certificate_expiry'])) : '—' ?></td></tr>
                <tr><th>Klant sinds</th><td><?= date('d-m-Y', strtotime($client['created_at'])) ?></td></tr>
            </table>
        </div>
    </div>

</div>

<!-- Quick Actions -->
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-bolt"></i> <?= t('quick_actions') ?></h3></div>
    <div class="card-body">
        <div style="display:flex;gap:1rem;flex-wrap:wrap;">
            <a href="<?= $B ?>/forms/application.php?client_id=<?= $clientId ?>" class="btn btn-outline"><i class="fas fa-file-alt"></i> <?= t('application_form') ?></a>
            <a href="<?= $B ?>/forms/audit-plan.php?client_id=<?= $clientId ?>" class="btn btn-outline"><i class="fas fa-clipboard-list"></i> <?= t('audit_plan') ?></a>
            <a href="<?= $B ?>/forms/ncr-report.php?client_id=<?= $clientId ?>" class="btn btn-outline"><i class="fas fa-exclamation-triangle"></i> <?= t('ncr_report') ?></a>
            <a href="<?= $B ?>/forms/dmc-report.php?client_id=<?= $clientId ?>" class="btn btn-outline"><i class="fas fa-gavel"></i> <?= t('dmc_report') ?></a>
            <a href="<?= $B ?>/forms/sampling.php?client_id=<?= $clientId ?>" class="btn btn-outline"><i class="fas fa-flask"></i> <?= t('sampling_form') ?></a>
            <a href="<?= $B ?>/forms/master-table.php?client_id=<?= $clientId ?>" class="btn btn-outline"><i class="fas fa-table"></i> <?= t('master_table_name') ?></a>
            <a href="<?= $B ?>/forms/pork-free.php?client_id=<?= $clientId ?>" class="btn btn-outline"><i class="fas fa-ban"></i> <?= t('pork_free_declaration') ?></a>
            <a href="<?= $B ?>/certificates/add.php?client_id=<?= $clientId ?>" class="btn btn-outline btn-success"><i class="fas fa-award"></i> <?= t('cert_issuance') ?></a>
        </div>
    </div>
</div>

<!-- Recent Audits -->
<?php if (!empty($audits)): ?>
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-clipboard-list"></i> <?= t('recent_audit_plans') ?></h3>
        <a href="<?= $B ?>/records/audits.php?client_id=<?= $clientId ?>" class="btn btn-sm btn-outline"><?= t('view_all') ?></a>
    </div>
    <div class="card-body" style="padding:0;">
        <table class="table">
            <thead><tr><th>Datum</th><th>Type</th><th>Auditor</th><th>Status</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($audits as $a): ?>
                <tr>
                    <td><?= $a['audit_date'] ? date('d-m-Y', strtotime($a['audit_date'])) : '—' ?></td>
                    <td><?= sanitize($a['audit_type'] ?? '—') ?></td>
                    <td><?= sanitize($a['lead_auditor'] ?? '—') ?></td>
                    <td><span class="badge badge-<?= $a['status'] === 'submitted' ? 'success' : 'warning' ?>"><?= ucfirst($a['status']) ?></span></td>
                    <td><a href="<?= $B ?>/forms/audit-plan.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Certificates -->
<?php if (!empty($certs)): ?>
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-award"></i> <?= t('halal_certificate') ?></h3></div>
    <div class="card-body" style="padding:0;">
        <table class="table">
            <thead><tr><th>Certificaatnummer</th><th>Uitgegeven</th><th>Vervalt</th><th>Status</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($certs as $c): ?>
                <tr>
                    <td><code><?= sanitize($c['certificate_number']) ?></code></td>
                    <td><?= date('d-m-Y', strtotime($c['issue_date'])) ?></td>
                    <td><?= date('d-m-Y', strtotime($c['expiry_date'])) ?></td>
                    <td>
                        <?php $cs = ['active'=>'success','suspended'=>'danger','withdrawn'=>'dark','expired'=>'secondary','under_renewal'=>'warning']; ?>
                        <span class="badge badge-<?= $cs[$c['cert_status']] ?? 'secondary' ?>"><?= ucfirst(str_replace('_',' ',$c['cert_status'])) ?></span>
                    </td>
                    <td><a href="<?= $B ?>/certificates/view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Recente NCRs -->
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-exclamation-triangle"></i> <?= t('ncr_reports') ?></h3>
        <a href="<?= $B ?>/records/ncrs.php?client_id=<?= $clientId ?>" class="btn btn-sm btn-outline"><?= t('view_all') ?></a>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (!empty($ncrs)): ?>
        <table class="table">
            <thead><tr><th>Datum</th><th>Onderwerp</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($ncrs as $nr): ?>
                <tr>
                    <td><?= $nr['created_at'] ? date('d-m-Y', strtotime($nr['created_at'])) : '—' ?></td>
                    <td><?= sanitize($nr['title'] ?? ('NCR #' . $nr['id'])) ?></td>
                    <td><a href="<?= $B ?>/records/ncrs.php?id=<?= $nr['id'] ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div style="padding:1rem;"><?= t('no_recent_ncrs') ?></div>
        <?php endif; ?>
    </div>
</div>

<!-- Recente DMC rapporten -->
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-gavel"></i> <?= t('dmc_reports') ?></h3>
        <a href="<?= $B ?>/records/dmc.php?client_id=<?= $clientId ?>" class="btn btn-sm btn-outline"><?= t('view_all') ?></a>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (!empty($dmcs)): ?>
        <table class="table">
            <thead><tr><th>Datum</th><th>Onderwerp</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($dmcs as $d): ?>
                <tr>
                    <td><?= $d['created_at'] ? date('d-m-Y', strtotime($d['created_at'])) : '—' ?></td>
                    <td><?= sanitize($d['title'] ?? ('DMC #' . $d['id'])) ?></td>
                    <td><a href="<?= $B ?>/records/dmc.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div style="padding:1rem;"><?= t('no_recent_dmc') ?></div>
        <?php endif; ?>
    </div>
</div>

<!-- Checklist Review (Master Table + Checklists) -->
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-clipboard-list"></i> <?= t('checklist_review') ?></h3>
        <a href="<?= $B ?>/records/checklists.php?client_id=<?= $clientId ?>" class="btn btn-sm btn-outline"><?= t('view_all') ?></a>
    </div>
    <div class="card-body">
        <?php if (!empty($masterTables)): ?>
            <?php $mt = $masterTables[0]; ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem;border:1px solid #e6f4ea;background:#f6fbf8;border-radius:6px;margin-bottom:1rem;">
                <div><i class="fas fa-file-excel"></i> <?= t('master_table_name') ?> (<?= sanitize($mt['name'] ?? ('Master Table #' . $mt['id'])) ?>) — <?= t('uploaded') ?></div>
                <a href="<?= $B ?>/forms/master-table.php?id=<?= $mt['id'] ?>" class="btn btn-success"><?= t('download') ?></a>
            </div>
        <?php else: ?>
            <div style="margin-bottom:1rem;"><?= t('no_master_tables') ?></div>
        <?php endif; ?>

        <h4 style="margin-top:0;"><?= t('recent_checklists') ?></h4>
        <?php if (!empty($checklists)): ?>
            <div style="padding:0;">
                <table class="table">
                    <thead><tr><th>Datum</th><th>Titel</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($checklists as $cs): ?>
                        <tr>
                            <td><?= $cs['created_at'] ? date('d-m-Y', strtotime($cs['created_at'])) : '—' ?></td>
                            <td><?= sanitize($cs['title'] ?? ('Checklist #' . $cs['id'])) ?></td>
                            <td><a href="<?= $B ?>/records/checklist-view.php?id=<?= $cs['id'] ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div><?= t('no_checklists') ?></div>
        <?php endif; ?>
    </div>
</div>

<?php if ($client['notes']): ?>
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-sticky-note"></i> Notities</h3></div>
    <div class="card-body"><p><?= nl2br(sanitize($client['notes'])) ?></p></div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
