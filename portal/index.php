<?php
require_once __DIR__ . '/../includes/config.php';
requireClientLogin();
$lang = getCurrentLang();
$clientId = $_SESSION['client_id'] ?? null;
$pageTitle = t('dashboard');
require_once __DIR__ . '/includes/header.php';
$db = getDB();

// Backfill client_id for legacy audit_plans where company_id stored the client id
$db->exec("UPDATE audit_plans SET client_id = CAST(company_id AS UNSIGNED) WHERE client_id IS NULL AND company_id REGEXP '^[0-9]+$'");

$application = null;
$checklist = null;
$auditCount = 0;
$ncrCount = 0;
$certCount = 0;

if ($clientId) {
    $stmt = $db->prepare("SELECT * FROM application_forms WHERE client_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$clientId]);
    $application = $stmt->fetch();

    if ($application) {
        $stmt2 = $db->prepare("SELECT * FROM checklist_submissions WHERE client_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt2->execute([$clientId]);
        $checklist = $stmt2->fetch();

        $auditCount = $db->prepare("SELECT COUNT(*) FROM audit_plans WHERE client_id = ?");
        $auditCount->execute([$clientId]);
        $auditCount = $auditCount->fetchColumn();

        $ncrCount = $db->prepare("SELECT COUNT(*) FROM ncr_audit_reports WHERE client_id = ?");
        $ncrCount->execute([$clientId]);
        $ncrCount = $ncrCount->fetchColumn();

        $certCount = $db->prepare("SELECT COUNT(*) FROM certificates WHERE client_id = ?");
        $certCount->execute([$clientId]);
        $certCount = $certCount->fetchColumn();
    }
}

$currentStep = 1;
$appStatus = $application['review_status'] ?? 'none';
if ($application) {
    $currentStep = 2; // Application submitted
    if ($appStatus === 'accepted') {
        $currentStep = 3; // Under review / accepted
        // If checklist exists, mark checklist step completed
        if ($checklist) {
            $currentStep = 4; // HAP Checklist completed
        }
        // Only mark Audit step as completed when there is at least one audit
        if ($auditCount > 0) {
            $currentStep = 5; // Audit completed, move to DMC
        }
        // Certificate step when certificates exist
        if ($certCount > 0) {
            $currentStep = 6; // Certificate issued
        }
    }
}
?>

<div class="portal-page-header">
    <div class="portal-page-title"><?= t('portal_welcome') ?>, <?= htmlspecialchars($currentUser['full_name'] ?? t('clients')) ?></div>
    <div class="portal-page-subtitle"><?= t('portal_subtitle') ?></div>
</div>

<!-- Certification Progress Flow -->
<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-project-diagram"></i> <?= t('certification_progress') ?></div>
    </div>
    <div class="step-flow">
        <div class="step-item">
            <div class="step-circle <?= $currentStep >= 1 ? 'done' : '' ?>">
                <?= $currentStep > 1 ? '<i class="fas fa-check"></i>' : '1' ?>
            </div>
            <div class="step-label <?= $currentStep === 1 ? 'active' : '' ?>"><?= t('application') ?></div>
        </div>
        <div class="step-item">
            <div class="step-circle <?= $currentStep >= 2 ? ($currentStep > 2 ? 'done' : 'active') : '' ?>">
                <?= $currentStep > 2 ? '<i class="fas fa-check"></i>' : '2' ?>
            </div>
            <div class="step-label <?= $currentStep === 2 ? 'active' : '' ?>"><?= t('step_under_review') ?></div>
        </div>
        <div class="step-item">
            <div class="step-circle <?= $currentStep >= 3 ? ($currentStep > 3 ? 'done' : 'active') : '' ?>">
                <?= $currentStep > 3 ? '<i class="fas fa-check"></i>' : '3' ?>
            </div>
            <div class="step-label <?= $currentStep === 3 ? 'active' : '' ?>"><?= t('step_hap_checklist') ?></div>
        </div>
        <div class="step-item">
            <div class="step-circle <?= $currentStep >= 4 ? ($currentStep > 4 ? 'done' : 'active') : '' ?>">
                <?= $currentStep > 4 ? '<i class="fas fa-check"></i>' : '4' ?>
            </div>
            <div class="step-label <?= $currentStep === 4 ? 'active' : '' ?>"><?= t('step_audit') ?></div>
        </div>
        <div class="step-item">
            <div class="step-circle <?= $currentStep >= 5 ? ($currentStep > 5 ? 'done' : 'active') : '' ?>">
                <?= $currentStep > 5 ? '<i class="fas fa-check"></i>' : '5' ?>
            </div>
            <div class="step-label <?= $currentStep === 5 ? 'active' : '' ?>"><?= t('step_dmc_decision') ?></div>
        </div>
        <div class="step-item">
            <div class="step-circle <?= $certCount > 0 ? 'done' : '' ?>">
                <?= $certCount > 0 ? '<i class="fas fa-check"></i>' : '6' ?>
            </div>
            <div class="step-label"><?= t('step_certificate') ?></div>
        </div>
    </div>

    <?php if (!$clientId): ?>
    <div class="alert-portal alert-portal-warning">
        <i class="fas fa-exclamation-triangle"></i>
        <div><?= t('account_not_linked') ?></div>
    </div>
    <?php elseif (!$application): ?>
    <div class="alert-portal alert-portal-info">
        <i class="fas fa-info-circle"></i>
        <div>
            <strong><?= t('start_journey') ?></strong><br>
            <?= t('start_journey_desc') ?>
        </div>
    </div>
    <a href="<?= $B ?>/portal/application.php" class="btn-portal btn-portal-primary">
        <i class="fas fa-file-alt"></i> <?= t('submit_application') ?>
    </a>
    <?php elseif ($appStatus === 'pending'): ?>
    <div class="alert-portal alert-portal-info">
        <i class="fas fa-clock"></i>
        <div>
            <strong><?= t('app_pending_title') ?></strong><br>
            <?= t('app_pending_desc') ?>
        </div>
    </div>
    <?php elseif ($appStatus === 'rejected'): ?>
    <div class="alert-portal alert-portal-error">
        <i class="fas fa-times-circle"></i>
        <div>
            <strong><?= t('app_rejected_title') ?></strong><br>
            <?= htmlspecialchars($application['review_notes'] ?? t('app_clarification_default')) ?>
        </div>
    </div>
    <?php elseif ($appStatus === 'clarification'): ?>
    <div class="alert-portal alert-portal-warning">
        <i class="fas fa-question-circle"></i>
        <div>
            <strong><?= t('app_clarification_title') ?></strong><br>
            <?= htmlspecialchars($application['review_notes'] ?? t('app_clarification_default')) ?>
        </div>
    </div>
    <?php elseif ($appStatus === 'accepted' && !$checklist): ?>
    <div class="alert-portal alert-portal-success">
        <i class="fas fa-check-circle"></i>
        <div>
            <strong><?= t('app_accepted_title') ?></strong><br>
            <?= t('app_accepted_desc') ?>
        </div>
    </div>
    <a href="<?= $B ?>/portal/checklist.php" class="btn-portal btn-portal-primary">
        <i class="fas fa-clipboard-check"></i> <?= t('go_to_checklist') ?>
    </a>
    <?php elseif ($checklist && $checklist['status'] === 'draft'): ?>
    <div class="alert-portal alert-portal-warning">
        <i class="fas fa-edit"></i>
        <div>
            <strong><?= t('checklist_in_progress') ?></strong><br>
            <?= t('checklist_in_progress_desc') ?>
        </div>
    </div>
    <a href="<?= $B ?>/portal/checklist.php" class="btn-portal btn-portal-gold">
        <i class="fas fa-clipboard-check"></i> <?= t('continue_checklist') ?>
    </a>
    <?php elseif ($checklist && $checklist['status'] === 'submitted'): ?>
    <div class="alert-portal alert-portal-info">
        <i class="fas fa-clock"></i>
        <div>
            <strong><?= t('checklist_submitted_title') ?></strong><br>
            <?= t('checklist_submitted_desc') ?>
        </div>
    </div>
    <?php elseif ($auditCount > 0): ?>
    <div class="alert-portal alert-portal-success">
        <i class="fas fa-search"></i>
        <div>
            <strong><?= t('audit_in_progress') ?></strong><br>
            <?= t('audit_in_progress_desc') ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Stats Row -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:20px;">
    <div class="portal-card" style="margin-bottom:0;text-align:center;padding:20px;">
        <div style="font-size:28px;font-weight:700;color:<?= $application ? '#1a6b3c' : '#9ca3af' ?>;"><?= $application ? '1' : '0' ?></div>
        <div style="font-size:13px;color:#6b7280;margin-top:4px;"><?= t('application') ?></div>
        <?php if ($application): ?>
        <span class="status-badge status-<?= $appStatus ?>" style="margin-top:8px;"><?= t($appStatus) ?></span>
        <?php endif; ?>
    </div>
    <div class="portal-card" style="margin-bottom:0;text-align:center;padding:20px;">
        <div style="font-size:28px;font-weight:700;color:<?= $checklist ? '#1a6b3c' : '#9ca3af' ?>;"><?= $checklist ? '1' : '0' ?></div>
        <div style="font-size:13px;color:#6b7280;margin-top:4px;"><?= t('checklist') ?></div>
        <?php if ($checklist): ?>
        <span class="status-badge status-<?= $checklist['status'] ?>" style="margin-top:8px;"><?= t($checklist['status']) ?></span>
        <?php endif; ?>
    </div>
    <div class="portal-card" style="margin-bottom:0;text-align:center;padding:20px;">
        <div style="font-size:28px;font-weight:700;color:<?= $auditCount > 0 ? '#1a6b3c' : '#9ca3af' ?>;"><?= $auditCount ?></div>
        <div style="font-size:13px;color:#6b7280;margin-top:4px;"><?= t('step_audit') ?></div>
    </div>
    <div class="portal-card" style="margin-bottom:0;text-align:center;padding:20px;">
        <div style="font-size:28px;font-weight:700;color:<?= $certCount > 0 ? '#c9a227' : '#9ca3af' ?>;"><?= $certCount ?></div>
        <div style="font-size:13px;color:#6b7280;margin-top:4px;"><?= t('certificates') ?></div>
    </div>
</div>

<!-- Quick Actions -->
<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-bolt"></i> <?= t('quick_actions') ?></div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
        <a href="<?= $B ?>/portal/application.php" style="display:flex;flex-direction:column;align-items:center;gap:8px;padding:20px;background:#f0f7f3;border-radius:12px;text-decoration:none;color:#1a6b3c;transition:all 0.2s;" onmouseover="this.style.background='#d1fae5'" onmouseout="this.style.background='#f0f7f3'">
            <i class="fas fa-file-alt" style="font-size:24px;"></i>
            <span style="font-size:13px;font-weight:600;"><?= t('application_form') ?></span>
        </a>
        <?php if ($appStatus === 'accepted'): ?>
        <a href="<?= $B ?>/portal/checklist.php" style="display:flex;flex-direction:column;align-items:center;gap:8px;padding:20px;background:#fef3c7;border-radius:12px;text-decoration:none;color:#92400e;transition:all 0.2s;" onmouseover="this.style.background='#fde68a'" onmouseout="this.style.background='#fef3c7'">
            <i class="fas fa-clipboard-check" style="font-size:24px;"></i>
            <span style="font-size:13px;font-weight:600;"><?= t('hap_checklist') ?></span>
        </a>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;align-items:center;gap:8px;padding:20px;background:#f9fafb;border-radius:12px;color:#9ca3af;opacity:0.6;">
            <i class="fas fa-clipboard-check" style="font-size:24px;"></i>
            <span style="font-size:13px;font-weight:600;"><?= t('hap_checklist') ?></span>
        </div>
        <?php endif; ?>
        <a href="<?= $B ?>/portal/my-audits.php" style="display:flex;flex-direction:column;align-items:center;gap:8px;padding:20px;background:#f0f7f3;border-radius:12px;text-decoration:none;color:#1a6b3c;transition:all 0.2s;" onmouseover="this.style.background='#d1fae5'" onmouseout="this.style.background='#f0f7f3'">
            <i class="fas fa-search" style="font-size:24px;"></i>
            <span style="font-size:13px;font-weight:600;"><?= t('my_audits') ?></span>
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
