<?php
require_once __DIR__ . '/includes/header.php';
$lang = getCurrentLang();
$pageTitle = t('my_audits');
$db = getDB();
$db = getDB();
// Backfill client_id for legacy audit_plans where company_id stored the client id
$db->exec("UPDATE audit_plans SET client_id = CAST(company_id AS UNSIGNED) WHERE client_id IS NULL AND company_id REGEXP '^[0-9]+$'");
$audits = [];
$ncrs = [];
if ($clientId) {
    $stmt = $db->prepare("SELECT ap.*, u.full_name as auditor_name FROM audit_plans ap LEFT JOIN users u ON ap.created_by = u.id WHERE ap.client_id = ? ORDER BY ap.created_at DESC");
    $stmt->execute([$clientId]);
    $audits = $stmt->fetchAll();

    $stmt2 = $db->prepare("SELECT * FROM ncr_audit_reports WHERE client_id = ? ORDER BY created_at DESC");
    $stmt2->execute([$clientId]);
    $ncrs = $stmt2->fetchAll();
}
?>

<div class="portal-page-header">
    <div class="portal-page-title"><?= t('my_audits') ?></div>
    <div class="portal-page-subtitle"><?= $lang==='nl'?'Bekijk uw geplande en voltooide audits':($lang==='ar'?'عرض عمليات التدقيق المجدولة والمكتملة':'View your scheduled and completed audits') ?></div>
</div>

<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-search"></i> <?= t('audit_plans') ?></div>
    </div>
    <?php if (empty($audits)): ?>
    <div style="text-align:center;padding:40px;color:#9ca3af;">
        <i class="fas fa-calendar-times" style="font-size:40px;margin-bottom:12px;display:block;"></i>
        <div style="font-size:15px;font-weight:600;"><?= $lang==='nl'?'Nog geen audits gepland':($lang==='ar'?'لا توجد عمليات تدقيق مجدولة بعد':'No audits scheduled yet') ?></div>
        <div style="font-size:13px;margin-top:4px;"><?= $lang==='nl'?'Zodra uw checklist is beoordeeld, wordt een audit gepland.':($lang==='ar'?'بمجرد مراجعة قائمة التحقق الخاصة بك، سيتم جدولة عملية تدقيق.':'Once your checklist is reviewed, an audit will be scheduled.') ?></div>
    </div>
    <?php else: ?>
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f9fafb;">
                <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;"><?= t('audit_code') ?></th>
                <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;"><?= t('type') ?></th>
                <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;"><?= t('auditor') ?></th>
                <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;"><?= t('date') ?></th>
                <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;"><?= t('status') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($audits as $audit): ?>
            <tr style="border-top:1px solid #f3f4f6;">
                    <td style="padding:12px 16px;font-size:14px;font-weight:600;color:#1a6b3c;">
                        <a href="<?= BASE_URL ?>/portal/audit-view.php?id=<?= (int)$audit['id'] ?>" style="color:inherit;text-decoration:none;"><?= htmlspecialchars($audit['form_code'] ?? 'F0401') ?></a>
                    </td>
                <td style="padding:12px 16px;font-size:14px;"><?= htmlspecialchars($audit['audit_type'] ?? ($lang==='nl'?'Initieel':($lang==='ar'?'أولي':'Initial'))) ?></td>
                <td style="padding:12px 16px;font-size:14px;"><?= htmlspecialchars($audit['auditor_name'] ?? ($lang==='nl'?'Nader te bepalen':($lang==='ar'?'سيتم تحديده':'TBD'))) ?></td>
                <td style="padding:12px 16px;font-size:14px;"><?= $audit['audit_date'] ? date('d M Y', strtotime($audit['audit_date'])) : ($lang==='nl'?'Nader te bepalen':($lang==='ar'?'سيتم تحديده':'TBD')) ?></td>
                <td style="padding:12px 16px;">
                    <span class="status-badge status-<?= $audit['status'] ?? 'draft' ?>"><?= t($audit['status'] ?? 'draft') ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-exclamation-triangle"></i> <?= t('ncr_reports') ?></div>
    </div>
    <div style="text-align:center;padding:28px;color:#6b7280;">
        <p style="margin:0 0 12px;font-size:15px;font-weight:600;"><?= $lang==='nl'?'Beheer uw non-conformance rapporten':($lang==='ar'?'إدارة تقارير عدم المطابقة الخاصة بك':'Manage your non-conformance reports') ?></p>
        <p style="margin:0 0 16px;font-size:13px;"><?= $lang==='nl'?'NCR-rapporten worden op een eigen pagina weergegeven. Klik hieronder om alle rapporten te bekijken.':($lang==='ar'?'تظهر تقارير NCR في صفحتها الخاصة. انقر أدناه لعرض جميع التقارير.':'NCRs are displayed on their own page. Click below to view all reports.') ?></p>
        <a href="<?= BASE_URL ?>/portal/my-ncrs.php" class="btn-portal btn-portal-outline" style="display:inline-block;"><?= $lang==='nl'?'NCR Rapporten Bekijken':($lang==='ar'?'عرض تقارير NCR':'View NCR Reports') ?></a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
