<?php
require_once __DIR__ . '/includes/header.php';
$lang = getCurrentLang();
$pageTitle = t('ncr_reports');
$db = getDB();

$ncrs = [];
if ($clientId) {
    $stmt = $db->prepare("SELECT * FROM ncr_audit_reports WHERE client_id = ? ORDER BY created_at DESC");
    $stmt->execute([$clientId]);
    $ncrs = $stmt->fetchAll();
}
?>

<div class="portal-page-header">
    <div class="portal-page-title"><?= t('ncr_reports') ?></div>
    <div class="portal-page-subtitle"><?= $lang==='nl'?'Bekijk uw non-conformance rapporten':($lang==='ar'?'عرض تقارير عدم المطابقة الخاصة بك':'View your non-conformance reports') ?></div>
</div>

<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-exclamation-triangle"></i> <?= t('ncr_reports') ?></div>
    </div>
    <?php if (empty($ncrs)): ?>
    <div style="text-align:center;padding:40px;color:#9ca3af;">
        <i class="fas fa-check-circle" style="font-size:40px;margin-bottom:12px;display:block;color:#10b981;"></i>
        <div style="font-size:15px;font-weight:600;"><?= $lang==='nl'?'Geen NCR-rapporten':($lang==='ar'?'لا توجد تقارير NCR':'No NCR reports') ?></div>
        <div style="font-size:13px;margin-top:4px;"><?= $lang==='nl'?'Er zijn geen non-conformance rapporten uitgegeven.':($lang==='ar'?'لم يتم إصدار أي تقارير عدم مطابقة.':'No non-conformance reports have been issued.') ?></div>
    </div>
    <?php else: ?>
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f9fafb;">
                <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;"><?= $lang==='nl'?'NCR Code':($lang==='ar'?'رمز NCR':'NCR Code') ?></th>
                <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;"><?= t('description') ?></th>
                <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;"><?= t('date') ?></th>
                <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase;"><?= t('status') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ncrs as $ncr): ?>
            <tr style="border-top:1px solid #f3f4f6;">
                <td style="padding:12px 16px;font-size:14px;font-weight:600;color:#dc2626;"><?= htmlspecialchars($ncr['form_code'] ?? 'F0436') ?></td>
                <td style="padding:12px 16px;font-size:14px;"><?= htmlspecialchars(substr($ncr['finding_description'] ?? ($lang==='nl'?'Non-conformance gevonden':($lang==='ar'?'تم العثور على عدم مطابقة':'Non-conformance found')), 0, 80)) ?>...</td>
                <td style="padding:12px 16px;font-size:14px;"><?= date('d M Y', strtotime($ncr['created_at'])) ?></td>
                <td style="padding:12px 16px;">
                    <span class="status-badge status-<?= $ncr['status'] ?? 'draft' ?>"><?= t($ncr['status'] ?? 'draft') ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
