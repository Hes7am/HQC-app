<?php
require_once __DIR__ . '/../includes/config.php';
$lang = getCurrentLang();
$pageTitle = t('review_application');
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/records/applications.php">Applications</a> / Review';
requireAdmin();
$db = getDB();

$id = $_GET['id'] ?? 0;
if (!$id) { header('Location: ' . BASE_URL . '/records/applications.php'); exit; }

$stmt = $db->prepare("SELECT af.*, c.company_name, c.client_code, c.contact_email FROM application_forms af LEFT JOIN clients c ON af.client_id = c.id WHERE af.id = ?");
$stmt->execute([$id]);
$app = $stmt->fetch();
if (!$app) { header('Location: ' . BASE_URL . '/records/applications.php'); exit; }

// Fetch existing review
$existingReview = null;
$stmtRev = $db->prepare("SELECT * FROM application_reviews WHERE application_id=? ORDER BY id DESC LIMIT 1");
$stmtRev->execute([$id]);
$existingReview = $stmtRev->fetch();

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $reviewer1Name    = trim($_POST['reviewer1_name'] ?? '');
    $reviewer1Func    = trim($_POST['reviewer1_function'] ?? '');
    $reviewer2Name    = trim($_POST['reviewer2_name'] ?? '');
    $reviewer2Func    = trim($_POST['reviewer2_function'] ?? '');
    $reviewDate       = $_POST['review_date'] ?? date('Y-m-d');
    $reviewResult     = $_POST['review_result'] ?? '';
    $detCategory      = trim($_POST['determined_category'] ?? '');
    $detStandard      = trim($_POST['determined_standard'] ?? '');
    $riskClass        = $_POST['risk_classification'] ?? '';
    $clarRemarks      = trim($_POST['clarification_remarks'] ?? '');
    $applicableScheme = $_POST['applicable_hqc_scheme'] ?? '';
    $commitment       = isset($_POST['review_commitment_agreed']) ? 1 : 0;
    $now              = date('Y-m-d H:i:s');

    // Map review_result to review_status
    $statusMap = [
        'accepted'             => 'accepted',
        'dismissed'            => 'rejected',
        'clarification_needed' => 'clarification',
    ];
    $reviewStatus = $statusMap[$reviewResult] ?? 'pending';

    // Update application
    $stmt2 = $db->prepare("UPDATE application_forms SET review_status=?, review_notes=?, reviewed_by=?, reviewed_at=?, status='reviewed' WHERE id=?");
    $stmt2->execute([$reviewStatus, $clarRemarks, $_SESSION['user_id'], $now, $id]);

    // Insert into application_reviews
    $stmt3 = $db->prepare("INSERT INTO application_reviews (application_id, client_id, reviewer_id, reviewer1_name, reviewer1_function, reviewer2_name, reviewer2_function, review_date, review_result, review_notes, clarification_remarks, determined_category, determined_standard, risk_classification, applicable_scheme, applicable_hqc_scheme, review_commitment_agreed) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt3->execute([$id, $app['client_id'], $_SESSION['user_id'], $reviewer1Name, $reviewer1Func, $reviewer2Name, $reviewer2Func, $reviewDate, $reviewResult, $clarRemarks, $clarRemarks, $detCategory, $detStandard, $riskClass, $applicableScheme, $applicableScheme, $commitment]);

    // Notify client
    $clientUser = null;
    if ($app['client_id']) {
        $stmtU = $db->prepare("SELECT * FROM users WHERE client_id=? AND role='client' LIMIT 1");
        $stmtU->execute([$app['client_id']]);
        $clientUser = $stmtU->fetch();
    }
    $resultLabel = $reviewResult === 'accepted' ? 'accepted' : ($reviewResult === 'dismissed' ? 'dismissed' : 'requires clarification');
    createNotification(
        'application_reviewed',
        'Application ' . ucfirst($reviewResult),
        'Your application has been ' . $resultLabel . '. ' . ($clarRemarks ? 'Note: ' . $clarRemarks : ''),
        $id, 'application', 'client', $clientUser['id'] ?? null
    );

    // Mark related notifications as read
    $stmt4 = $db->prepare("UPDATE notifications SET is_read=1 WHERE related_id=? AND related_type='application' AND type='new_application'");
    $stmt4->execute([$id]);

    setFlash('success', 'Application review submitted. Client has been notified.');
    header('Location: ' . BASE_URL . '/admin/review-application.php?id=' . $id);
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-file-check" style="color:#1a6b3c;margin-right:10px;"></i><?= t('application_review') ?></h1>
        <p class="page-subtitle"><?= t('review_and_decide') ?></p>
    </div>
    <div>
        <span class="badge badge-<?= ($app['review_status'] ?? 'pending') === 'accepted' ? 'success' : ( ($app['review_status'] ?? 'pending') === 'rejected' ? 'danger' : 'warning') ?>">
            <?= ucfirst($app['review_status'] ?? 'pending') ?>
        </span>
    </div>
</div>

<!-- Application Details -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-building"></i> <?= t('company_information') ?></h3>
        <span style="font-size:13px;color:#6b7280;"><?= htmlspecialchars($app['client_code'] ?? '') ?></span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;padding:20px;">
        <?php
        $fields = [
            t('company_name')    => $app['company_name'] ?? null,
            t('official_name')   => $app['official_company_name'] ?? null,
            t('registration_no') => $app['business_reg_number'] ?? null,
            t('country')         => $app['country'] ?? null,
            t('city')            => $app['city'] ?? null,
            t('website')         => $app['website'] ?? null,
            t('contact_person')  => $app['contact_person'] ?? null,
            t('email')           => $app['contact_email'] ?? null,
            t('phone')           => $app['contact_phone'] ?? null,
            t('company_type')    => !empty($app['company_type']) ? ucfirst(str_replace('_', ' ', $app['company_type'])) : null,
            t('num_products')    => $app['num_products'] ?? null,
            t('num_employees')   => $app['num_employees'] ?? null,
            t('annual_turnover') => $app['annual_turnover'] ?? null,
            t('production_lines')=> $app['num_production_lines'] ?? null,
            t('submitted')       => !empty($app['created_at']) ? date('d M Y H:i', strtotime($app['created_at'])) : '—',
        ];
        foreach ($fields as $label => $value):
        ?>
        <div>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;"><?= $label ?></div>
            <div style="font-size:14px;color:#1f2937;"><?= htmlspecialchars($value ?? '—') ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <div style="padding:0 20px 20px;">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:6px;"><?= t('certification_scope') ?></div>
        <div style="font-size:14px;color:#1f2937;background:#f9fafb;padding:12px;border-radius:8px;"><?= htmlspecialchars($app['certification_scope'] ?? '—') ?></div>
    </div>
    <div style="padding:0 20px 20px;">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:6px;"><?= t('products_description') ?></div>
        <div style="font-size:14px;color:#1f2937;background:#f9fafb;padding:12px;border-radius:8px;"><?= nl2br(htmlspecialchars($app['products_description'] ?? '—')) ?></div>
    </div>
    <div style="padding:0 20px 20px;">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:8px;"><?= t('halal_declarations') ?></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            <?php
            $decls = [
                t('outsource_production') => !empty($app['outsource_production']),
                t('pork_present')         => !empty($app['pork_present']),
                t('free_from_meat')       => !empty($app['free_from_meat']),
                t('alcohol_present')      => !empty($app['alcohol_present']),
            ];
            foreach ($decls as $label => $val):
            ?>
            <div style="display:flex;align-items:center;gap:8px;padding:8px 12px;background:#f9fafb;border-radius:6px;">
                <span style="font-size:13px;font-weight:600;color:#374151;"><?= $label ?>:</span>
                <span style="font-size:13px;color:<?= $val ? '#dc2626' : '#1a6b3c' ?>;"><?= $val ? 'Yes' : 'No' ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Section 5 & 6: Application Review (matches Word form layout) -->
<?php if (($app['review_status'] ?? 'pending') === 'pending' || ($app['review_status'] ?? '') === 'clarification'): ?>
<div class="card">
    <div class="card-header" style="background:linear-gradient(135deg,#f0f7f3,#e8f5ee);border-bottom:2px solid #1a6b3c;">
        <div style="display:flex;align-items:center;gap:12px;">
            <div style="width:40px;height:40px;background:#1a6b3c;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                <i class="fas fa-search" style="color:white;font-size:16px;"></i>
            </div>
            <div>
                <h3 class="card-title" style="margin:0;font-size:16px;"><?= t('section_5_6_review') ?></h3>
                <div style="font-size:12px;color:#6b7280;margin-top:2px;"><?= t('hqc_staff_only_fill') ?></div>
            </div>
        </div>
        <span style="font-size:12px;color:#c9a227;font-weight:700;"><i class="fas fa-lock" style="margin-right:4px;"></i>HQC Staff Only</span>
    </div>

    <form method="POST" style="padding:24px;">
        <!-- Reviewer Names & Functions -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
            <div>
                <label class="form-label"><?= t('name_reviewer_1') ?></label>
                <input type="text" name="reviewer1_name" class="form-control" placeholder="Reviewer name" value="<?= htmlspecialchars($existingReview['reviewer1_name'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label"><?= t('function_reviewer_1') ?></label>
                <input type="text" name="reviewer1_function" class="form-control" placeholder="Function" value="<?= htmlspecialchars($existingReview['reviewer1_function'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label"><?= t('name_reviewer_2') ?></label>
                <input type="text" name="reviewer2_name" class="form-control" placeholder="Reviewer name" value="<?= htmlspecialchars($existingReview['reviewer2_name'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label"><?= t('function_reviewer_2') ?></label>
                <input type="text" name="reviewer2_function" class="form-control" placeholder="Function" value="<?= htmlspecialchars($existingReview['reviewer2_function'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label"><?= t('date_of_review') ?></label>
                <input type="date" name="review_date" class="form-control" value="<?= htmlspecialchars($existingReview['review_date'] ?? date('Y-m-d')) ?>">
            </div>
        </div>

        <!-- Review Result — Radio Buttons -->
        <div style="margin-bottom:20px;padding:16px;background:#f9fafb;border-radius:10px;border:1px solid #e5e7eb;">
            <label class="form-label" style="font-size:14px;font-weight:700;color:#1f2937;margin-bottom:12px;display:block;"><?= t('review_result') ?> <span style="color:#dc2626;">*</span></label>
            <div style="display:flex;gap:24px;flex-wrap:wrap;">
                <?php
                $resultOptions = [
                    'accepted'             => t('application_accepted'),
                    'dismissed'            => t('application_dismissed'),
                    'clarification_needed' => t('needs_further_clarification'),
                ];
                $currentResult = $existingReview['review_result'] ?? '';
                foreach ($resultOptions as $val => $label):
                ?>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;font-weight:500;color:#374151;">
                    <input type="radio" name="review_result" value="<?= $val ?>" required <?= $currentResult === $val ? 'checked' : '' ?>
                           style="width:16px;height:16px;accent-color:#1a6b3c;">
                    <?= $label ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Determined Category & Standard -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
            <div>
                <label class="form-label"><?= t('determined_cert_category') ?></label>
                <input type="text" name="determined_category" class="form-control" placeholder="e.g. CI, CII, K..." value="<?= htmlspecialchars($existingReview['determined_category'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label"><?= t('determined_halal_standard') ?></label>
                <input type="text" name="determined_standard" class="form-control" placeholder="e.g. SMIIC 1:2019" value="<?= htmlspecialchars($existingReview['determined_standard'] ?? '') ?>">
            </div>
        </div>

        <!-- Risk Classification — Radio Buttons -->
        <div style="margin-bottom:20px;padding:16px;background:#f9fafb;border-radius:10px;border:1px solid #e5e7eb;">
            <label class="form-label" style="font-size:14px;font-weight:700;color:#1f2937;margin-bottom:12px;display:block;"><?= t('determined_risk_classification') ?></label>
            <div style="display:flex;gap:24px;flex-wrap:wrap;">
                <?php
                $riskOptions = [
                    'critical'    => t('risk_critical'),
                    'high_risk'   => t('risk_high'),
                    'low_medium'  => t('risk_low_medium'),
                ];
                $currentRisk = $existingReview['risk_classification'] ?? '';
                foreach ($riskOptions as $val => $label):
                ?>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;font-weight:500;color:#374151;">
                    <input type="radio" name="risk_classification" value="<?= $val ?>" <?= $currentRisk === $val ? 'checked' : '' ?>
                           style="width:16px;height:16px;accent-color:#1a6b3c;">
                    <?= $label ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Clarification or Remarks -->
        <div style="margin-bottom:20px;">
            <label class="form-label"><?= t('clarification_remarks') ?></label>
            <textarea name="clarification_remarks" rows="4" class="form-control" placeholder="If the application needs further clarification..."><?= htmlspecialchars($existingReview['clarification_remarks'] ?? '') ?></textarea>
        </div>

        <!-- Applicable HQC Scheme — Radio Buttons -->
        <div style="margin-bottom:20px;padding:16px;background:#f9fafb;border-radius:10px;border:1px solid #e5e7eb;">
            <label class="form-label" style="font-size:14px;font-weight:700;color:#1f2937;margin-bottom:12px;display:block;"><?= t('applicable_hqc_scheme') ?></label>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <?php
                $schemeOptions = [
                    'HQC Halal Assurance Program'                    => 'HQC Halal Assurance Program',
                    'HQC Halal Service Provider Scheme'              => 'HQC Halal Service Provider Scheme',
                    'HQC Halal Animal Slaughtering and Awareness Scheme' => 'HQC Halal Animal Slaughtering and Awareness Scheme',
                ];
                $currentScheme = $existingReview['applicable_hqc_scheme'] ?? $existingReview['applicable_scheme'] ?? '';
                foreach ($schemeOptions as $val => $label):
                ?>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;font-weight:500;color:#374151;padding:8px 12px;background:white;border-radius:8px;border:1px solid #e5e7eb;">
                    <input type="radio" name="applicable_hqc_scheme" value="<?= $val ?>" <?= $currentScheme === $val ? 'checked' : '' ?>
                           style="width:16px;height:16px;accent-color:#1a6b3c;">
                    <?= $label ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Application Review Commitment -->
        <div style="margin-bottom:24px;padding:20px;background:linear-gradient(135deg,#f0f7f3,#e8f5ee);border-radius:12px;border:2px solid #1a6b3c;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                <i class="fas fa-check-circle" style="color:#1a6b3c;font-size:18px;"></i>
                <strong style="font-size:14px;color:#1a6b3c;"><?= t('review_commitment_title') ?></strong>
            </div>
            <p style="font-size:13px;color:#374151;margin-bottom:14px;line-height:1.6;">
                <?= t('review_commitment_text') ?>
            </p>
            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:13px;font-weight:600;color:#1a6b3c;">
                <input type="checkbox" name="review_commitment_agreed" value="1" <?= !empty($existingReview['review_commitment_agreed']) ? 'checked' : '' ?>
                       style="width:16px;height:16px;accent-color:#1a6b3c;">
                <?= t('agree_review_commitment') ?>
            </label>
        </div>

        <div style="display:flex;gap:12px;justify-content:flex-end;">
            <a href="<?= BASE_URL ?>/records/applications.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> <?= t('cancel') ?>
            </a>
            <button type="submit" name="submit_review" class="btn btn-primary">
                <i class="fas fa-gavel"></i> <?= t('submit_review_decision') ?>
            </button>
        </div>
    </form>
</div>

<?php else: ?>
<!-- Review Completed View -->
<div class="card">
    <div class="card-header" style="background:linear-gradient(135deg,#f0f7f3,#e8f5ee);border-bottom:2px solid #1a6b3c;">
        <div style="display:flex;align-items:center;gap:12px;">
            <div style="width:40px;height:40px;background:#1a6b3c;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                <i class="fas fa-check-circle" style="color:white;font-size:16px;"></i>
            </div>
            <div>
                <h3 class="card-title" style="margin:0;font-size:16px;">Section 5 &amp; 6: Application Review</h3>
                <div style="font-size:12px;color:#6b7280;margin-top:2px;">Review Completed</div>
            </div>
        </div>
        <span class="badge badge-<?= ($app['review_status'] ?? '') === 'accepted' ? 'success' : (($app['review_status'] ?? '') === 'rejected' ? 'danger' : 'warning') ?>"><?= ucfirst($app['review_status'] ?? '—') ?></span>
    </div>
    <div style="padding:24px;">
        <?php if ($existingReview): ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Reviewer 1</div>
                <div style="font-size:14px;color:#1f2937;"><?= htmlspecialchars($existingReview['reviewer1_name'] ?? '—') ?></div>
                <div style="font-size:12px;color:#6b7280;"><?= htmlspecialchars($existingReview['reviewer1_function'] ?? '') ?></div>
            </div>
            <?php if (!empty($existingReview['reviewer2_name'])): ?>
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Reviewer 2</div>
                <div style="font-size:14px;color:#1f2937;"><?= htmlspecialchars($existingReview['reviewer2_name']) ?></div>
                <div style="font-size:12px;color:#6b7280;"><?= htmlspecialchars($existingReview['reviewer2_function'] ?? '') ?></div>
            </div>
            <?php endif; ?>
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Review Date</div>
                <div style="font-size:14px;color:#1f2937;"><?= !empty($existingReview['review_date']) ? date('d M Y', strtotime($existingReview['review_date'])) : '—' ?></div>
            </div>
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Review Result</div>
                <?php
                $resultLabels = ['accepted'=>'Application is Accepted','dismissed'=>'Application is Dismissed','clarification_needed'=>'Needs Further Clarification'];
                $rl = $resultLabels[$existingReview['review_result'] ?? ''] ?? ucfirst($existingReview['review_result'] ?? '—');
                ?>
                <span class="badge badge-<?= ($existingReview['review_result'] ?? '') === 'accepted' ? 'success' : (($existingReview['review_result'] ?? '') === 'dismissed' ? 'danger' : 'warning') ?>"><?= $rl ?></span>
            </div>
            <?php if (!empty($existingReview['determined_category'])): ?>
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Determined Category</div>
                <div style="font-size:14px;color:#1f2937;"><?= htmlspecialchars($existingReview['determined_category']) ?></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($existingReview['determined_standard'])): ?>
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Reference Halal Standard</div>
                <div style="font-size:14px;color:#1f2937;"><?= htmlspecialchars($existingReview['determined_standard']) ?></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($existingReview['risk_classification'])): ?>
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Risk Classification</div>
                <?php $riskLabels = ['critical'=>'Critical','high_risk'=>'High Risk','low_medium'=>'Low to Medium Risk']; ?>
                <div style="font-size:14px;color:#1f2937;"><?= $riskLabels[$existingReview['risk_classification']] ?? ucfirst($existingReview['risk_classification']) ?></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($existingReview['applicable_hqc_scheme'] ?? $existingReview['applicable_scheme'])): ?>
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Applicable HQC Scheme</div>
                <div style="font-size:14px;color:#1f2937;"><?= htmlspecialchars($existingReview['applicable_hqc_scheme'] ?? $existingReview['applicable_scheme']) ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php if (!empty($existingReview['clarification_remarks'])): ?>
        <div>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:6px;">Clarification / Remarks</div>
            <div style="font-size:14px;background:#f9fafb;padding:12px;border-radius:8px;color:#374151;"><?= nl2br(htmlspecialchars($existingReview['clarification_remarks'])) ?></div>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Decision</div>
                <span class="badge badge-<?= ($app['review_status'] ?? '') === 'accepted' ? 'success' : 'danger' ?>"><?= ucfirst($app['review_status'] ?? '—') ?></span>
            </div>
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Reviewed At</div>
                <div style="font-size:14px;"><?= !empty($app['reviewed_at']) ? date('d M Y H:i', strtotime($app['reviewed_at'])) : '—' ?></div>
            </div>
            <?php if (!empty($app['review_notes'])): ?>
            <div style="grid-column:span 2;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-bottom:3px;">Notes</div>
                <div style="font-size:14px;background:#f9fafb;padding:12px;border-radius:8px;"><?= nl2br(htmlspecialchars($app['review_notes'])) ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
