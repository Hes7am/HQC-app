<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();
$id = intval($_GET['id'] ?? 0);
$data = [];

if ($id > 0) {
    $stmt = $db->prepare('SELECT * FROM sampling_forms WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch() ?: [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = $_POST;

    $fields = [
        'company_name' => $post['company_name'] ?? '',
        'sampling_date' => $post['sampling_date'] ?? null,
        'company_country' => $post['company_country'] ?? '',
        'lead_auditor' => $post['lead_auditor'] ?? '',
        'last_assessment_date' => $post['last_assessment_date'] ?? null,
        'sampling_collected' => $post['sampling_collected'] ?? null,
        'article_description' => $post['article_description'] ?? '',
        'production_date' => $post['production_date'] ?? null,
        'expiry_date' => $post['expiry_date'] ?? null,
        'amount_quantities' => $post['amount_quantities'] ?? '',
        'lot_batch_code' => $post['lot_batch_code'] ?? '',
        'article_code' => $post['article_code'] ?? '',
        'lab_method_dna' => isset($post['lab_method_dna']) ? 1 : 0,
        'lab_method_hplc' => isset($post['lab_method_hplc']) ? 1 : 0,
        'lab_method_pcr' => isset($post['lab_method_pcr']) ? 1 : 0,
        'lab_method_elisa' => isset($post['lab_method_elisa']) ? 1 : 0,
        'lab_method_other' => isset($post['lab_method_other']) ? 1 : 0,
        'testing_by' => $post['testing_by'] ?? null,
        'lab_name' => $post['lab_name'] ?? '',
        'lab_country' => $post['lab_country'] ?? '',
        'commitment_agreed' => isset($post['commitment_agreed']) ? 1 : 0,
        'status' => ($post['action'] ?? 'draft') === 'submit' ? 'submitted' : 'draft',
        'created_by' => $_SESSION['user_id'],
    ];

    if ($id > 0) {
        $setClauses = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($fields)));
        $fields['id'] = $id;
        $stmt = $db->prepare("UPDATE sampling_forms SET $setClauses WHERE id = :id");
        $stmt->execute($fields);
        setFlash('success', 'Sampling form saved successfully.');
    } else {
        $columns = implode(', ', array_keys($fields));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($fields)));
        $stmt = $db->prepare("INSERT INTO sampling_forms ($columns) VALUES ($placeholders)");
        $stmt->execute($fields);
        $newId = $db->lastInsertId();
        setFlash('success', 'Sampling form created successfully.');
        header("Location: " . BASE_URL . "/forms/sampling.php?id=$newId");
        exit;
    }

    if (isset($_POST['print_after'])) {
        header("Location: " . BASE_URL . "/forms/sampling.php?id=$id&print=1");
        exit;
    }
    header("Location: " . BASE_URL . "/forms/sampling.php?id=$id");
    exit;
}

$pageTitle = 'Sampling & Lab Testing — F0449';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/records/sampling.php">Sampling Forms</a> / ' . ($id ? 'Edit #'.$id : 'New');
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background: linear-gradient(135deg, #d97706, #f59e0b);">
                <i class="fas fa-flask"></i>
            </div>
            <div>
                <div class="page-title">Sampling and Laboratory Testing Form</div>
                <div class="page-subtitle">Sampling & Lab Testing — <?= $id ? 'Edit #' . $id : 'New Form' ?></div>
                <span class="form-badge"><i class="fas fa-tag"></i> Form Code: F0449 | Rev. 01.12.2024</span>
            </div>
        </div>
        <div class="page-actions">
            <?php if ($id): ?>
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> Print Form
            </button>
            <?php endif; ?>
            <a href="<?= $B ?>/records/sampling.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="print-header">
    <div>
        <div class="print-logo-text">Halal Quality Control</div>
        <div style="font-size: 14px;">Sampling and Laboratory Testing Form</div>
    </div>
    <div class="print-form-info">
        <div><strong>Form:</strong> F0449</div>
        <div><strong>Date:</strong> <?= date('d.m.Y') ?></div>
    </div>
</div>

<form method="POST" action="<?= BASE_URL ?>/forms/sampling.php<?= $id ? '?id='.$id : '' ?>" data-validate>

<!-- General Info -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-info-circle"></i></div>
            <div><div class="card-title">General Information</div></div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Company Name or Client ID <span class="required">*</span></label>
                <input type="text" name="company_name" class="form-control" required
                       value="<?= sanitize($data['company_name'] ?? '') ?>" placeholder="Company name">
            </div>
            <div class="form-group">
                <label class="form-label">Sampling Date</label>
                <input type="date" name="sampling_date" class="form-control" data-today
                       value="<?= sanitize($data['sampling_date'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Country of the Company</label>
                <input type="text" name="company_country" class="form-control"
                       value="<?= sanitize($data['company_country'] ?? '') ?>" placeholder="Country">
            </div>
            <div class="form-group">
                <label class="form-label">Lead Auditor Taking or Recording the Sample</label>
                <input type="text" name="lead_auditor" class="form-control"
                       value="<?= sanitize($data['lead_auditor'] ?? '') ?>" placeholder="Lead Auditor name">
            </div>
            <div class="form-group">
                <label class="form-label">Last Assessment Date</label>
                <input type="date" name="last_assessment_date" class="form-control"
                       value="<?= sanitize($data['last_assessment_date'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Sampling is Collected</label>
                <div class="radio-group">
                    <?php foreach (['physically' => 'Physically On-Site', 'remotely' => 'Remotely'] as $val => $label):
                        $checked = ($data['sampling_collected'] ?? '') === $val ? 'checked' : '';
                    ?>
                    <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                        <input type="radio" name="sampling_collected" value="<?= $val ?>" <?= $checked ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sampling & Lab Info -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon" style="background: var(--warning);"><i class="fas fa-vial"></i></div>
            <div>
                <div class="card-title">Sampling and Laboratory Information</div>
                <div class="card-subtitle">Applicable only to Critical and High-Risk products</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="warning-box mb-3">
            <i class="fas fa-exclamation-triangle"></i>
            <div>We refer to the applicable HQC Scheme for Sampling Requirements. Applicable only to Critical and High-Risk products. Sampling is determined by the Lead Auditor.</div>
        </div>

        <div class="form-grid mb-3">
            <div class="form-group full-width">
                <label class="form-label">Article Description</label>
                <textarea name="article_description" class="form-control" rows="3"
                          placeholder="Describe the article/product..."><?= sanitize($data['article_description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Production Date</label>
                <input type="date" name="production_date" class="form-control"
                       value="<?= sanitize($data['production_date'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Expiry Date</label>
                <input type="date" name="expiry_date" class="form-control"
                       value="<?= sanitize($data['expiry_date'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Amount / Quantities</label>
                <input type="text" name="amount_quantities" class="form-control"
                       value="<?= sanitize($data['amount_quantities'] ?? '') ?>" placeholder="e.g. 500g x 3 samples">
            </div>
            <div class="form-group">
                <label class="form-label">LOT / Batch Code</label>
                <input type="text" name="lot_batch_code" class="form-control"
                       value="<?= sanitize($data['lot_batch_code'] ?? '') ?>" placeholder="LOT/batch code">
            </div>
            <div class="form-group">
                <label class="form-label">Article Code</label>
                <input type="text" name="article_code" class="form-control"
                       value="<?= sanitize($data['article_code'] ?? '') ?>" placeholder="Article code">
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" style="font-weight: 600;">Laboratory Testing Method</label>
                <div class="checkbox-group">
                    <?php
                    $labMethods = [
                        'dna' => 'DNA Testing (Animal Species)',
                        'hplc' => 'HPLC/GC-MS (Alcohol Analysis)',
                        'pcr' => 'PCR (Animal Species)',
                        'elisa' => 'ELISA (Animal-based Derivatives)',
                        'other' => 'Other (to be checked in laboratory results/report)',
                    ];
                    foreach ($labMethods as $key => $label):
                        $checked = ($data["lab_method_$key"] ?? 0) ? 'checked' : '';
                    ?>
                    <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                        <input type="checkbox" name="lab_method_<?= $key ?>" <?= $checked ?>>
                        <span class="checkmark"></span>
                        <span class="checkbox-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" style="font-weight: 600;">Testing Handled By</label>
                <div class="radio-group" style="flex-direction: column; gap: 8px;">
                    <?php foreach (['customer' => 'Testing handled by Customer', 'hqc' => 'Testing handled by HQC'] as $val => $label):
                        $checked = ($data['testing_by'] ?? '') === $val ? 'checked' : '';
                    ?>
                    <label class="radio-item <?= $checked ? 'checked' : '' ?>" style="border-radius: 8px;">
                        <input type="radio" name="testing_by" value="<?= $val ?>" <?= $checked ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <div class="form-group mt-3">
                    <label class="form-label">Name of the Laboratory</label>
                    <input type="text" name="lab_name" class="form-control"
                           value="<?= sanitize($data['lab_name'] ?? '') ?>" placeholder="Laboratory name">
                </div>
                <div class="form-group mt-2">
                    <label class="form-label">Country</label>
                    <input type="text" name="lab_country" class="form-control"
                           value="<?= sanitize($data['lab_country'] ?? '') ?>" placeholder="Country">
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Commitment -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-signature"></i></div>
            <div>
                <div class="card-title">Sampling Collection Commitment by the Lead Auditor</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="commitment-box mb-3">
            <div class="commitment-title"><i class="fas fa-user-shield"></i> Lead Auditor Commitment</div>
            <p>By checking the Box, I [the Lead Auditor] have read and made sure that the information provided by me is true and to the best of my knowledge.</p>
            <p style="margin-top: 8px;">I acknowledge that my provided information is based on the applicable requirements set out in the HQC Schemes. If any of my information is incorrect or misleading, the Client reserves the right to file a complaint or request action from me.</p>
            <p style="margin-top: 8px;">I do accept to keep track on the above given details until the laboratory results are available.</p>
        </div>

        <div class="form-group">
            <label class="form-label">Name of the Lead Auditor</label>
            <input type="text" name="lead_auditor_name" class="form-control" style="max-width: 400px;"
                   value="<?= sanitize($data['lead_auditor'] ?? '') ?>" placeholder="Full name">
        </div>

        <label class="checkbox-item mt-3 <?= ($data['commitment_agreed'] ?? 0) ? 'checked' : '' ?>">
            <input type="checkbox" name="commitment_agreed" value="1" <?= ($data['commitment_agreed'] ?? 0) ? 'checked' : '' ?>>
            <span class="checkmark"></span>
            <span class="checkbox-label"><strong>I agree to the Sampling Collection Commitment</strong></span>
        </label>

        <div class="signature-box mt-3" style="max-width: 300px;">Signature of Lead Auditor</div>
    </div>
</div>

<!-- Form Actions -->
<div class="card">
    <div class="card-body" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
        <button type="submit" name="action" value="draft" class="btn btn-secondary">
            <i class="fas fa-save"></i> Save as Draft
        </button>
        <button type="submit" name="action" value="submit" class="btn btn-primary">
            <i class="fas fa-paper-plane"></i> Submit Form
        </button>
        <?php if ($id): ?>
        <button type="button" onclick="window.print()" class="btn btn-print">
            <i class="fas fa-print"></i> Print Form
        </button>
        <?php endif; ?>
        <a href="<?= $B ?>/records/sampling.php" class="btn btn-secondary" style="margin-left: auto;">
            <i class="fas fa-times"></i> Cancel
        </a>
    </div>
</div>

</form>

<?php if (!empty($_SESSION['print_after'])): ?>
<script>window.onload = function() { window.print(); }</script>
<?php unset($_SESSION['print_after']); endif; ?>

<script>
// Page-specific fallback: ensure clicking styled checkbox/radio labels triggers native inputs
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.checkbox-item, .radio-item').forEach(function(label) {
        label.addEventListener('click', function(e) {
            var input = label.querySelector('input[type="checkbox"], input[type="radio"]');
            if (!input) return;
            if (e.target === input) return;
            try {
                input.click();
            } catch (err) {
                if (input.type === 'checkbox') input.checked = !input.checked;
                else if (input.type === 'radio') input.checked = true;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
