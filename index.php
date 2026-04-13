<?php
require_once 'includes/config.php';
requireLogin();
$currentUser = getCurrentUser();
$db = getDB();

// Get counts for all modules
$counts = [];
$tableList = [
    'application_forms', 'audit_plans', 'ncr_audit_reports', 'dmc_reports',
    'sampling_forms', 'clients', 'certificates', 'complaints', 'invoices',
    'pork_free_declarations', 'halal_master_table', 'material_declarations',
    'checklist_submissions', 'halal_standards'
];
foreach ($tableList as $table) {
    try {
        $stmt = $db->query("SELECT COUNT(*) as cnt FROM $table");
        $counts[$table] = $stmt ? (int) $stmt->fetchColumn() : 0;
    } catch (Exception $e) {
        $counts[$table] = 0;
    }
}

// Certificates expiring soon (within 60 days)
try {
    $expiringSoon = $db->query("SELECT COUNT(*) as cnt FROM certificates WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY) AND cert_status = 'active'")->fetch()['cnt'];
} catch (Exception $e) { $expiringSoon = 0; }

// Open complaints
try {
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM complaints WHERE status IN ('open','in_progress')");
    $openComplaints = $stmt ? (int) $stmt->fetchColumn() : 0;
} catch (Exception $e) { $openComplaints = 0; }

// Unpaid invoices
try {
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM invoices WHERE payment_status = 'unpaid'");
    $unpaidInvoices = $stmt ? (int) $stmt->fetchColumn() : 0;
    $stmt2 = $db->query("SELECT COALESCE(SUM(amount_incl_vat),0) as total FROM invoices WHERE payment_status = 'unpaid'");
    $unpaidAmount = $stmt2 ? (float) $stmt2->fetchColumn() : 0;
} catch (Exception $e) { $unpaidInvoices = 0; $unpaidAmount = 0; }

// Recent activity
$recent = [];
$recentQueries = [
    ['table' => 'application_forms', 'label' => 'Application Form', 'icon' => 'file-alt', 'color' => 'green', 'link' => BASE_URL . '/records/applications.php', 'company_col' => 'company_name'],
    ['table' => 'audit_plans', 'label' => 'Audit Plan', 'icon' => 'clipboard-list', 'color' => 'gold', 'link' => BASE_URL . '/records/audits.php', 'company_col' => 'company_name'],
    ['table' => 'ncr_audit_reports', 'label' => 'NCR Report', 'icon' => 'exclamation-triangle', 'color' => 'red', 'link' => BASE_URL . '/records/ncrs.php', 'company_col' => 'company_name'],
    ['table' => 'dmc_reports', 'label' => 'DMC Report', 'icon' => 'gavel', 'color' => 'blue', 'link' => BASE_URL . '/records/dmc.php', 'company_col' => 'company_names AS company_name'],
    ['table' => 'sampling_forms', 'label' => 'Sampling Form', 'icon' => 'flask', 'color' => 'orange', 'link' => BASE_URL . '/records/sampling.php', 'company_col' => 'company_name'],
    ['table' => 'certificates', 'label' => 'Certificate', 'icon' => 'certificate', 'color' => 'green', 'link' => BASE_URL . '/certificates/index.php', 'company_col' => 'company_name'],
    ['table' => 'pork_free_declarations', 'label' => 'Pork-Free Declaration', 'icon' => 'ban', 'color' => 'red', 'link' => BASE_URL . '/forms/pork-free.php', 'company_col' => 'company_name'],
];
foreach ($recentQueries as $q) {
        try {
            $stmt = $db->query("SELECT id, {$q['company_col']}, created_at, form_status as status FROM {$q['table']} ORDER BY created_at DESC LIMIT 2");
            $rows = $stmt ? $stmt->fetchAll() : [];
        foreach ($rows as $row) {
            $row['form_type'] = $q['label'];
            $row['icon'] = $q['icon'];
            $row['color'] = $q['color'];
            $row['link'] = $q['link'];
            $recent[] = $row;
        }
    } catch (Exception $e) {}
}
usort($recent, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
$recent = array_slice($recent, 0, 10);

$pageTitle = t('dashboard');
$breadcrumb = '<a href="' . BASE_URL . '/index.php">' . t('dashboard') . '</a>';
include 'includes/header.php';
?>

<div class="dashboard-welcome">
    <div class="welcome-title">
        <?= t('welcome_back') ?>, <span class="welcome-gold"><?= sanitize($currentUser['full_name']) ?></span>
    </div>
    <div class="welcome-subtitle">
        Halal Quality Control — <?= t('login_subtitle') ?> &nbsp;|&nbsp; <?= date('l, d F Y') ?>
    </div>
</div>

<!-- Alert Banner for expiring certs / open complaints -->
<?php if ($expiringSoon > 0 || $openComplaints > 0 || $unpaidInvoices > 0): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem;margin-bottom:1.5rem;">
    <?php if ($expiringSoon > 0): ?>
    <div style="background:#fff8e1;border:1px solid #ffc107;border-radius:10px;padding:1rem;display:flex;align-items:center;gap:1rem;">
        <i class="fas fa-exclamation-circle" style="color:#ffc107;font-size:1.5rem;"></i>
        <div><strong><?= $expiringSoon ?> <?= t('certificates') ?></strong> <?= $lang==='nl'?'verlopen binnenkort (60 dagen)':($lang==='ar'?'ستنتهي صلاحيتها قريباً (60 يوماً)':'expiring soon (60 days)') ?><br><a href="<?= $B ?>/certificates/index.php" style="color:#e65100;font-size:0.85rem;"><?= t('view') ?> →</a></div>
    </div>
    <?php endif; ?>
    <?php if ($openComplaints > 0): ?>
    <div style="background:#fce4ec;border:1px solid #e91e63;border-radius:10px;padding:1rem;display:flex;align-items:center;gap:1rem;">
        <i class="fas fa-comment-alt" style="color:#e91e63;font-size:1.5rem;"></i>
        <div><strong><?= $openComplaints ?> <?= t('complaints') ?></strong> <?= $lang==='nl'?'wachten op behandeling':($lang==='ar'?'في انتظار المعالجة':'awaiting processing') ?><br><a href="<?= $B ?>/complaints/index.php" style="color:#c62828;font-size:0.85rem;"><?= t('view') ?> →</a></div>
    </div>
    <?php endif; ?>
    <?php /* Invoices widget removed per request */ ?>
</div>
<?php endif; ?>

<!-- Main Stats Grid -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:2rem;">
    <a href="<?= $B ?>/clients/index.php" class="stat-card">
        <div class="stat-icon green"><i class="fas fa-building"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $counts['clients'] ?></div><div class="stat-label"><?= t('clients') ?></div></div>
    </a>
    <a href="<?= $B ?>/certificates/index.php" class="stat-card">
        <div class="stat-icon gold"><i class="fas fa-certificate"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $counts['certificates'] ?></div><div class="stat-label"><?= t('certificates') ?></div></div>
    </a>
    <a href="<?= $B ?>/records/applications.php" class="stat-card">
        <div class="stat-icon green"><i class="fas fa-file-alt"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $counts['application_forms'] ?></div><div class="stat-label"><?= t('applications') ?></div></div>
    </a>
    <a href="<?= $B ?>/records/audits.php" class="stat-card">
        <div class="stat-icon gold"><i class="fas fa-clipboard-list"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $counts['audit_plans'] ?></div><div class="stat-label"><?= t('audit_plans') ?></div></div>
    </a>
    <a href="<?= $B ?>/records/ncrs.php" class="stat-card">
        <div class="stat-icon red"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $counts['ncr_audit_reports'] ?></div><div class="stat-label"><?= t('ncr_reports') ?></div></div>
    </a>
    <a href="<?= $B ?>/records/dmc.php" class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-gavel"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $counts['dmc_reports'] ?></div><div class="stat-label"><?= t('dmc_reports') ?></div></div>
    </a>
    <a href="<?= $B ?>/records/sampling.php" class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-flask"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $counts['sampling_forms'] ?></div><div class="stat-label"><?= t('sampling') ?></div></div>
    </a>
    <a href="<?= $B ?>/complaints/index.php" class="stat-card">
        <div class="stat-icon red"><i class="fas fa-comment-alt"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $counts['complaints'] ?></div><div class="stat-label"><?= t('complaints') ?></div></div>
    </a>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">
    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <div class="card-header-left">
                <div class="card-header-icon"><i class="fas fa-plus-circle"></i></div>
                <div><div class="card-title"><?= t('quick_create') ?></div><div class="card-subtitle"><?= t('start_new_form') ?></div></div>
            </div>
        </div>
        <div class="card-body">
            <div class="quick-actions-grid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.75rem;">
                <a href="<?= $B ?>/clients/add.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#e8f5e9;color:#1B5E20;"><i class="fas fa-building"></i></div>
                    <div class="quick-action-label"><?= t('new_client') ?></div>
                    <div class="quick-action-code">CRM</div>
                </a>
                <a href="<?= $B ?>/forms/application.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#e8f5e9;color:#1B5E20;"><i class="fas fa-file-alt"></i></div>
                    <div class="quick-action-label"><?= t('application_form') ?></div>
                    <div class="quick-action-code">F0422</div>
                </a>
                <a href="<?= $B ?>/forms/audit-plan.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#fff8e1;color:#F9A825;"><i class="fas fa-clipboard-list"></i></div>
                    <div class="quick-action-label"><?= t('audit_plan') ?></div>
                    <div class="quick-action-code">F0401</div>
                </a>
                <a href="<?= $B ?>/forms/ncr-report.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#fce4ec;color:#c62828;"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="quick-action-label"><?= t('ncr_report') ?></div>
                    <div class="quick-action-code">F0436</div>
                </a>
                <a href="<?= $B ?>/forms/dmc-report.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#e3f2fd;color:#1565C0;"><i class="fas fa-gavel"></i></div>
                    <div class="quick-action-label"><?= t('dmc_report') ?></div>
                    <div class="quick-action-code">F0403</div>
                </a>
                <a href="<?= $B ?>/forms/sampling.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#fff3e0;color:#E65100;"><i class="fas fa-flask"></i></div>
                    <div class="quick-action-label"><?= t('sampling_form') ?></div>
                    <div class="quick-action-code">F0449</div>
                </a>
                <a href="<?= $B ?>/forms/pork-free.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#fce4ec;color:#c62828;"><i class="fas fa-ban"></i></div>
                    <div class="quick-action-label"><?= t('pork_free_declaration') ?></div>
                    <div class="quick-action-code">F0451</div>
                </a>
                <a href="<?= $B ?>/forms/checklist.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#e8f5e9;color:#1B5E20;"><i class="fas fa-clipboard-check"></i></div>
                    <div class="quick-action-label"><?= t('hap_checklist') ?></div>
                    <div class="quick-action-code">F0427</div>
                </a>
                <a href="<?= $B ?>/standards/index.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#fff8e1;color:#F9A825;"><i class="fas fa-book"></i></div>
                    <div class="quick-action-label"><?= t('standards') ?></div>
                    <div class="quick-action-code">REF</div>
                </a>
                <a href="<?= $B ?>/forms/attendance.php" class="quick-action-card">
                    <div class="quick-action-icon" style="background:#e3f2fd;color:#1565C0;"><i class="fas fa-users"></i></div>
                    <div class="quick-action-label"><?= t('audit_attendance') ?></div>
                    <div class="quick-action-code">ATT</div>
                </a>
            </div>
        </div>
    </div>

    <!-- Workflow Overview -->
    <div class="card">
        <div class="card-header">
            <div class="card-header-left">
                <div class="card-header-icon"><i class="fas fa-project-diagram"></i></div>
                <div><div class="card-title"><?= t('certification_process') ?></div><div class="card-subtitle">HQC <?= t('workflow_overview') ?></div></div>
            </div>
            <a href="<?= $B ?>/workflow/index.php" class="btn btn-sm btn-outline"><?= t('view_all') ?></a>
        </div>
        <div class="card-body">
            <div style="display:flex;flex-direction:column;gap:0.75rem;">
                <?php
                $steps = [
                    ['icon'=>'file-alt','color'=>'#1B5E20','label'=>'1. '.t('step_application'),'link'=> BASE_URL . '/records/applications.php','count'=>$counts['application_forms'],'desc'=>'Application Form (F0422)'],
                    ['icon'=>'clipboard-check','color'=>'#1B5E20','label'=>'2. '.t('checklist'),'link'=> BASE_URL . '/records/checklists.php','count'=>$counts['checklist_submissions'],'desc'=>'HAP Checklist (F0427)'],
                    ['icon'=>'clipboard-list','color'=>'#F9A825','label'=>'3. '.t('audit_plans'),'link'=> BASE_URL . '/records/audits.php','count'=>$counts['audit_plans'],'desc'=>'Audit Plan (F0401)'],
                    ['icon'=>'exclamation-triangle','color'=>'#c62828','label'=>'4. '.t('ncr_reports'),'link'=> BASE_URL . '/records/ncrs.php','count'=>$counts['ncr_audit_reports'],'desc'=>'NCR Report (F0436)'],
                    ['icon'=>'gavel','color'=>'#1565C0','label'=>'5. '.t('dmc_decision'),'link'=> BASE_URL . '/records/dmc.php','count'=>$counts['dmc_reports'],'desc'=>'DMC Report (F0403)'],
                    ['icon'=>'certificate','color'=>'#1B5E20','label'=>'6. '.t('cert_issuance'),'link'=> BASE_URL . '/certificates/index.php','count'=>$counts['certificates'],'desc'=>t('halal_certificate')],
                ];
                foreach ($steps as $step):
                ?>
                <a href="<?= $step['link'] ?>" style="display:flex;align-items:center;gap:1rem;padding:0.75rem;background:#f9f9f9;border-radius:8px;text-decoration:none;color:inherit;transition:background 0.2s;" onmouseover="this.style.background='#f0f7f0'" onmouseout="this.style.background='#f9f9f9'">
                    <div style="width:36px;height:36px;border-radius:50%;background:<?= $step['color'] ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas fa-<?= $step['icon'] ?>" style="color:#fff;font-size:14px;"></i>
                    </div>
                    <div style="flex:1;">
                        <div style="font-weight:600;font-size:0.9rem;color:#1a1a1a;"><?= $step['label'] ?></div>
                        <div style="font-size:0.8rem;color:#888;"><?= $step['desc'] ?></div>
                    </div>
                    <div style="background:#e8f5e9;color:#1B5E20;padding:2px 10px;border-radius:20px;font-size:0.85rem;font-weight:600;"><?= $step['count'] ?></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="card">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-clock"></i></div>
            <div><div class="card-title"><?= t('recent_activity') ?></div><div class="card-subtitle"><?= t('recent_activity_desc') ?></div></div>
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($recent)): ?>
        <div style="text-align: center; padding: 40px; color: var(--gray-400);">
            <i class="fas fa-inbox" style="font-size: 40px; margin-bottom: 12px; display: block;"></i>
            <?= $lang==='nl' ? 'Nog geen records. Begin met het aanmaken van een nieuw formulier.' : ($lang==='ar' ? 'لا توجد سجلات بعد. ابدأ بإنشاء نموذج جديد.' : 'No records yet. Start by creating a new form.') ?>
        </div>
        <?php else: ?>
        <div class="table-container" style="border: none; border-radius: 0;">
            <table>
                <thead>
                    <tr>
                        <th><?= t('type') ?></th>
                        <th><?= t('company_name') ?></th>
                        <th><?= t('status') ?></th>
                        <th><?= t('date') ?></th>
                        <th><?= t('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $item): ?>
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div class="stat-icon <?= $item['color'] ?>" style="width: 28px; height: 28px; font-size: 12px; border-radius: 8px;">
                                    <i class="fas fa-<?= $item['icon'] ?>"></i>
                                </div>
                                <span style="font-size: 13px; font-weight: 500;"><?= $item['form_type'] ?></span>
                            </div>
                        </td>
                        <td><?= sanitize($item['company_name'] ?? '—') ?></td>
                        <td>
                            <?php
                            $statusColors = ['draft'=>'gray','submitted'=>'info','approved'=>'success','reviewed'=>'warning','closed'=>'success','active'=>'success'];
                            $status = $item['status'] ?? 'draft';
                            $color = $statusColors[$status] ?? 'gray';
                            ?>
                            <span class="badge badge-<?= $color ?>"><?= t($status) ?></span>
                        </td>
                        <td style="font-size: 12px; color: var(--gray-500);"><?= date('d M Y', strtotime($item['created_at'])) ?></td>
                        <td><a href="<?= $item['link'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-eye"></i> <?= t('view') ?></a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
