<?php
require_once __DIR__ . '/includes/header.php';
$lang = getCurrentLang();
$pageTitle = t('my_certificates');
$db = getDB();

$certs = [];
if ($clientId) {
    $stmt = $db->prepare("SELECT * FROM certificates WHERE client_id = ? ORDER BY created_at DESC");
    $stmt->execute([$clientId]);
    $certs = $stmt->fetchAll();
}
?>

<div class="portal-page-header">
    <div class="portal-page-title"><?= t('my_certificates') ?></div>
    <div class="portal-page-subtitle"><?= $lang==='nl'?'Bekijk uw Halal-certificaten':($lang==='ar'?'عرض شهادات الحلال الخاصة بك':'View your Halal certificates') ?></div>
</div>

<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-award"></i> <?= t('halal_certificate') ?></div>
    </div>
    <?php if (empty($certs)): ?>
    <div style="text-align:center;padding:40px;color:#9ca3af;">
        <i class="fas fa-award" style="font-size:40px;margin-bottom:12px;display:block;color:#c9a227;"></i>
        <div style="font-size:15px;font-weight:600;"><?= $lang==='nl'?'Nog geen certificaten':($lang==='ar'?'لا توجد شهادات بعد':'No certificates yet') ?></div>
        <div style="font-size:13px;margin-top:4px;"><?= $lang==='nl'?'Uw Halal-certificaat verschijnt hier zodra het is uitgegeven.':($lang==='ar'?'ستظهر شهادة الحلال الخاصة بك هنا بمجرد إصدارها.':'Your Halal certificate will appear here once issued.') ?></div>
    </div>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;">
        <?php foreach ($certs as $cert): ?>
        <div style="border:1px solid #e5e7eb;border-radius:12px;padding:20px;background:linear-gradient(135deg,#f0f7f3,white);">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
                <div style="width:44px;height:44px;background:linear-gradient(135deg,#c9a227,#e0b830);border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;font-size:20px;">
                    <i class="fas fa-certificate"></i>
                </div>
                <div>
                    <div style="font-size:14px;font-weight:700;color:#1f2937;"><?= htmlspecialchars($cert['certificate_number'] ?? '') ?></div>
                    <div style="font-size:12px;color:#6b7280;"><?= htmlspecialchars($cert['standard'] ?? 'Halal Standard') ?></div>
                </div>
            </div>
            <div style="font-size:13px;color:#374151;margin-bottom:4px;">
                <strong><?= $lang==='nl'?'Toepassingsgebied':($lang==='ar'?'النطاق':'Scope') ?>:</strong> <?= htmlspecialchars($cert['scope'] ?? '') ?>
            </div>
            <div style="font-size:13px;color:#374151;margin-bottom:4px;">
                <strong><?= $lang==='nl'?'Geldig tot':($lang==='ar'?'صالح حتى':'Valid until') ?>:</strong> <?= $cert['expiry_date'] ? date('d M Y', strtotime($cert['expiry_date'])) : 'N/A' ?>
            </div>
            <div style="margin-top:12px;">
                <span class="status-badge status-<?= $cert['status'] ?? 'active' ?>"><?= t($cert['status'] ?? 'active') ?></span>
            </div>
            <?php if ($cert['status'] === 'active'): ?>
            <a href="<?= $B ?>/certificates/print.php?id=<?= $cert['id'] ?>" target="_blank" class="btn-portal btn-portal-outline" style="margin-top:12px;width:100%;justify-content:center;">
                <i class="fas fa-print"></i> <?= $lang==='nl'?'Certificaat Bekijken':($lang==='ar'?'عرض الشهادة':'View Certificate') ?>
            </a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
