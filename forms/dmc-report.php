<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();
$id = intval($_GET['id'] ?? 0);
$data = [];

if ($id > 0) {
    $stmt = $db->prepare('SELECT * FROM dmc_reports WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch() ?: [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = $_POST;

    // If client selected, resolve company name into posted data
    if (!empty($post['client_id'])) {
        $stmtC = $db->prepare('SELECT company_name FROM clients WHERE id = ?');
        $stmtC->execute([trim($post['client_id'])]);
        $cname = $stmtC->fetchColumn();
        if ($cname) $post['company_names'] = $cname;
    }

    $fields = [
        'client_id' => isset($post['client_id']) && $post['client_id'] !== '' ? (int)$post['client_id'] : null,
        'date_of_dmcr' => $post['date_of_dmcr'] ?? null,
        'company_names' => $post['company_names'] ?? '',
        'date_of_application' => $post['date_of_application'] ?? null,
        'scope' => $post['scope'] ?? '',
        'category' => $post['category'] ?? '',
        'reference_standard' => $post['reference_standard'] ?? '',
        'dmcr_revision' => $post['dmcr_revision'] ?? '',
        'obj_granting' => isset($post['obj_granting']) ? 1 : 0,
        'obj_renewing' => isset($post['obj_renewing']) ? 1 : 0,
        'obj_suspending' => isset($post['obj_suspending']) ? 1 : 0,
        'obj_restoring' => isset($post['obj_restoring']) ? 1 : 0,
        'obj_withdrawing' => isset($post['obj_withdrawing']) ? 1 : 0,
        'obj_expanding' => isset($post['obj_expanding']) ? 1 : 0,
        'obj_others' => $post['obj_others'] ?? '',
        'cert_type' => $post['cert_type'] ?? '',
        'review_application' => $post['review_application'] ?? null,
        'review_contracts' => $post['review_contracts'] ?? null,
        'review_preaudit' => $post['review_preaudit'] ?? null,
        'review_audit_planning' => $post['review_audit_planning'] ?? null,
        'review_ncr' => $post['review_ncr'] ?? null,
        'review_corrective' => $post['review_corrective'] ?? null,
        'review_invoicing' => $post['review_invoicing'] ?? null,
        'review_next_audits' => $post['review_next_audits'] ?? null,
        'products_attachment_type' => $post['products_attachment_type'] ?? null,
        'products_attachment_value' => $post['products_attachment_value'] ?? '',
        'conclusion_grant' => isset($post['conclusion_grant']) ? 1 : 0,
        'conclusion_renew' => isset($post['conclusion_renew']) ? 1 : 0,
        'conclusion_expand' => isset($post['conclusion_expand']) ? 1 : 0,
        'conclusion_suspend' => isset($post['conclusion_suspend']) ? 1 : 0,
        'suspension_period' => $post['suspension_period'] ?? '',
        'conclusion_withdraw' => isset($post['conclusion_withdraw']) ? 1 : 0,
        'withdrawal_date' => $post['withdrawal_date'] ?? null,
        'conclusion_others' => $post['conclusion_others'] ?? '',
        'remarks' => $post['remarks'] ?? '',
        'dmc_member1_name' => $post['dmc_member1_name'] ?? '',
        'dmc_member2_name' => $post['dmc_member2_name'] ?? '',
        'dmc_member3_name' => $post['dmc_member3_name'] ?? '',
        'status' => ($post['action'] ?? 'draft') === 'submit' ? 'submitted' : 'draft',
        'created_by' => $_SESSION['user_id'],
    ];

    if ($id > 0) {
        $setClauses = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($fields)));
        $fields['id'] = $id;
        $stmt = $db->prepare("UPDATE dmc_reports SET $setClauses WHERE id = :id");
        $stmt->execute($fields);
        setFlash('success', 'DMC Report saved successfully.');
    } else {
        // ensure company_names and client_id are set if client_id provided
        $clientId = trim($post['client_id'] ?? '');
        if ($clientId !== '') {
            $stmtC = $db->prepare('SELECT company_name FROM clients WHERE id = ?');
            $stmtC->execute([$clientId]);
            $cname = $stmtC->fetchColumn();
            if ($cname) {
                $fields['company_names'] = $cname;
                $fields['client_id'] = (int)$clientId;
            }
        }

        $columns = implode(', ', array_keys($fields));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($fields)));
        $stmt = $db->prepare("INSERT INTO dmc_reports ($columns) VALUES ($placeholders)");
        $stmt->execute($fields);
        $newId = $db->lastInsertId();
        setFlash('success', 'DMC Report created successfully.');
        header("Location: " . BASE_URL . "/forms/dmc-report.php?id=$newId");
        exit;
    }

    if (!empty($_POST['print_after'])) {
        $_SESSION['print_after'] = 1;
        header("Location: " . BASE_URL . "/forms/dmc-report.php?id=$id");
        exit;
    }
    header("Location: " . BASE_URL . "/forms/dmc-report.php?id=$id");
    exit;
}

$pageTitle = 'DMC Report — F0403';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/records/dmc.php">DMC Reports</a> / ' . ($id ? 'Edit #'.$id : 'New');
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background: linear-gradient(135deg, #1e40af, #3b82f6);">
                <i class="fas fa-gavel"></i>
            </div>
            <div>
                <div class="page-title">Decision Making Committee Report</div>
                <div class="page-subtitle">DMC Report — <?= $id ? 'Edit #' . $id : 'New Form' ?></div>
                <span class="form-badge"><i class="fas fa-tag"></i> Form Code: F0403 | V3.1 | 3 February 2023</span>
            </div>
        </div>
        <div class="page-actions">
            <?php if ($id): ?>
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> Print Report
            </button>
            <?php endif; ?>
            <a href="<?= $B ?>/records/dmc.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="print-header">
    <div>
        <div class="print-logo-text">Halal Quality Control</div>
        <div style="font-size: 14px;">Decision Making Committee Report</div>
    </div>
    <div class="print-form-info">
        <div><strong>Form:</strong> F0403 | V3.1</div>
        <div><strong>Date:</strong> <?= date('d.m.Y') ?></div>
    </div>
</div>

<form method="POST" action="<?= BASE_URL ?>/forms/dmc-report.php<?= $id ? '?id='.$id : '' ?>" data-validate>

<!-- Header Info -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-info-circle"></i></div>
            <div><div class="card-title">Report Information</div></div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Date of DMCR <span class="required">*</span></label>
                <input type="date" name="date_of_dmcr" class="form-control" required data-today
                       value="<?= sanitize($data['date_of_dmcr'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Date of Application</label>
                <input type="date" name="date_of_application" class="form-control"
                       value="<?= sanitize($data['date_of_application'] ?? '') ?>">
            </div>
            <div class="form-group full-width">
                    <label class="form-label">Company Reviewed <span class="required">*</span></label>
                    <select name="client_id" class="form-control" required>
                        <option value="">— Select company —</option>
                        <?php
                        $clients = $db->query('SELECT id, company_name FROM clients ORDER BY company_name')->fetchAll();
                        foreach ($clients as $cl): ?>
                            <option value="<?= $cl['id'] ?>" <?= (isset($data['client_id']) && $data['client_id']==$cl['id']) ? 'selected' : '' ?>><?= sanitize($cl['company_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
            </div>
            <div class="form-group">
                <label class="form-label">Scope</label>
                <input type="text" name="scope" class="form-control"
                       value="<?= sanitize($data['scope'] ?? '') ?>" placeholder="Scope of certification">
            </div>
            <div class="form-group">
                <label class="form-label">Category</label>
                <input type="text" name="category" class="form-control"
                       value="<?= sanitize($data['category'] ?? '') ?>" placeholder="e.g. CI, CII, K">
            </div>
            <div class="form-group">
                <label class="form-label">Reference Standard</label>
                <input type="text" name="reference_standard" class="form-control"
                       value="<?= sanitize($data['reference_standard'] ?? '') ?>" placeholder="e.g. SMIIC 1:2019">
            </div>
            <div class="form-group">
                <label class="form-label">DMCR Revision</label>
                <input type="text" name="dmcr_revision" class="form-control"
                       value="<?= sanitize($data['dmcr_revision'] ?? '') ?>" placeholder="Revision number">
            </div>
        </div>
    </div>
</div>

<!-- Section 1: Objective -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-bullseye"></i></div>
            <div>
                <div class="card-title">Section 1: Objective</div>
                <div class="card-subtitle">Objective of the Decision-Making Committee Report</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="checkbox-grid">
            <?php
            $objectives = [
                'granting' => 'Granting Certification [New Customers]',
                'renewing' => 'Renewing or Extending Certification [Existing Customers]',
                'suspending' => 'Suspending Certification',
                'restoring' => 'Restoring Certification',
                'withdrawing' => 'Withdrawing Certification',
                'expanding' => 'Expanding Certification',
            ];
            foreach ($objectives as $key => $label):
                $checked = ($data["obj_$key"] ?? 0) ? 'checked' : '';
            ?>
            <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                <input type="checkbox" name="obj_<?= $key ?>" <?= $checked ?>>
                <span class="checkmark"></span>
                <span class="checkbox-label"><?= $label ?></span>
            </label>
            <?php endforeach; ?>
        </div>
        <div class="form-group mt-3">
            <label class="form-label">Others:</label>
            <input type="text" name="obj_others" class="form-control"
                   value="<?= sanitize($data['obj_others'] ?? '') ?>" placeholder="Other objective...">
        </div>
    </div>
</div>

<!-- Section 2: Review -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-clipboard-check"></i></div>
            <div>
                <div class="card-title">Section 2: Review</div>
                <div class="card-subtitle">To be Reviewed Documents and Results</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-group mb-3">
            <label class="form-label">Type of Certificate</label>
            <input type="text" name="cert_type" class="form-control" style="max-width: 400px;"
                   value="<?= sanitize($data['cert_type'] ?? '') ?>" placeholder="Factory / Shipment / Declaration">
            <div class="form-hint">Please refer to the Types of Certificates in Section 2.6 of the Certification Scheme.</div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Document to be Reviewed</th>
                        <th style="width: 120px;">Accepted</th>
                        <th style="width: 120px;">In Process</th>
                        <th style="width: 120px;">Refused</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $reviewDocs = [
                        'review_application' => 'Application Form and Review',
                        'review_contracts' => 'Contracts',
                        'review_preaudit' => 'Pre-Audit Activities',
                        'review_audit_planning' => 'Audit Planning',
                        'review_ncr' => 'Non-Conformance Reporting',
                        'review_corrective' => 'Corrective Actions and Evidence',
                        'review_invoicing' => 'Invoicing',
                        'review_next_audits' => 'Planning of Next Audits',
                    ];
                    foreach ($reviewDocs as $key => $label):
                    ?>
                    <tr>
                        <td style="font-weight: 500;"><?= $label ?></td>
                        <?php foreach (['accepted' => 'Accepted', 'in_process' => 'In Process', 'refused' => 'Refused'] as $val => $vLabel):
                            $checked = ($data[$key] ?? '') === $val ? 'checked' : '';
                        ?>
                        <td style="text-align: center;">
                            <label style="display: flex; align-items: center; justify-content: center; gap: 6px; cursor: pointer;">
                                <input type="radio" name="<?= $key ?>" value="<?= $val ?>" <?= $checked ?>
                                       style="accent-color: var(--primary); width: 16px; height: 16px;">
                                <span style="font-size: 12px; color: var(--gray-600);"><?= $vLabel ?></span>
                            </label>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Section 3: Approved Products -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-boxes"></i></div>
            <div>
                <div class="card-title">Section 3: Approved Products, Ingredients, Brands, Services, or Processes</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-group mb-3">
            <label class="form-label">The items to be included in the Appendix are attached as:</label>
            <div class="radio-group">
                <?php foreach (['excel' => 'A separate Excel File', 'link' => 'Direct Link'] as $val => $label):
                    $checked = ($data['products_attachment_type'] ?? '') === $val ? 'checked' : '';
                ?>
                <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                    <input type="radio" name="products_attachment_type" value="<?= $val ?>" <?= $checked ?>>
                    <span class="radio-dot"></span>
                    <span class="radio-label"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">File name or Link</label>
            <input type="text" name="products_attachment_value" class="form-control"
                   value="<?= sanitize($data['products_attachment_value'] ?? '') ?>"
                   placeholder="File name or URL...">
        </div>
        <div class="info-box mt-3">
            <i class="fas fa-info-circle"></i>
            <div>The supporting documents related to the above are listed in either the E-Matrix or Form 0438.</div>
        </div>
    </div>
</div>

<!-- Section 4: Conclusion -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-gavel"></i></div>
            <div>
                <div class="card-title">Section 4: Conclusion</div>
                <div class="card-subtitle">Conclusion of the DMC Report</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="checkbox-group mb-3">
            <?php
            $conclusions = [
                'grant' => 'The Halal Certificate may be granted.',
                'renew' => 'The Halal Certificate may be renewed or temporarily extended [max 3 months]',
                'expand' => 'The Halal Certificate may be expanded [adding of more certified products]',
                'suspend' => 'The Halal Certificate is suspended',
                'withdraw' => 'The Halal Certificate shall be withdrawn',
            ];
            foreach ($conclusions as $key => $label):
                $checked = ($data["conclusion_$key"] ?? 0) ? 'checked' : '';
            ?>
            <label class="checkbox-item <?= $checked ? 'checked' : '' ?>" style="border-radius: 10px;">
                <input type="checkbox" name="conclusion_<?= $key ?>" <?= $checked ?>>
                <span class="checkmark"></span>
                <span class="checkbox-label" style="font-size: 14px;"><?= $label ?></span>
            </label>
            <?php endforeach; ?>
        </div>

        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Suspension Period (if applicable)</label>
                <input type="text" name="suspension_period" class="form-control"
                       value="<?= sanitize($data['suspension_period'] ?? '') ?>" placeholder="e.g. 3 months">
            </div>
            <div class="form-group">
                <label class="form-label">Withdrawal Date (if applicable)</label>
                <input type="date" name="withdrawal_date" class="form-control"
                       value="<?= sanitize($data['withdrawal_date'] ?? '') ?>">
            </div>
        </div>

        <div class="form-group mb-3">
            <label class="form-label">Others:</label>
            <input type="text" name="conclusion_others" class="form-control"
                   value="<?= sanitize($data['conclusion_others'] ?? '') ?>" placeholder="Other conclusion...">
        </div>

        <div class="form-group">
            <label class="form-label">Remarks on the DMC Report</label>
            <textarea name="remarks" class="form-control" rows="4"
                      placeholder="Additional remarks..."><?= sanitize($data['remarks'] ?? '') ?></textarea>
        </div>
    </div>
</div>

<!-- DMC Members -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-users-cog"></i></div>
            <div>
                <div class="card-title">Section 4: Undersigning and Stamping by DMC Members</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid-3">
            <?php for ($i = 1; $i <= 3; $i++): ?>
            <div style="border: 1px solid var(--gray-200); border-radius: 12px; padding: 20px; text-align: center;">
                <div style="font-size: 13px; font-weight: 600; color: var(--gray-600); margin-bottom: 12px;">
                    DMC Member <?= $i ?>
                </div>
                <div class="form-group">
                    <label class="form-label">Name</label>
                    <input type="text" name="dmc_member<?= $i ?>_name" class="form-control"
                           value="<?= sanitize($data["dmc_member{$i}_name"] ?? '') ?>" placeholder="Full name">
                </div>
                <div class="signature-box mt-2">Signature / Stamp</div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</div>

<!-- Form Actions -->
<div class="card">
    <div class="card-body" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
        <button type="submit" name="action" value="draft" class="btn btn-secondary">
            <i class="fas fa-save"></i> Save as Draft
        </button>
        <button type="submit" name="action" value="submit" class="btn btn-primary">
            <i class="fas fa-paper-plane"></i> Submit Report
        </button>
        <?php if ($id): ?>
        <button type="button" onclick="window.print()" class="btn btn-print">
            <i class="fas fa-print"></i> Print Report
        </button>
        <?php endif; ?>
        <a href="<?= $B ?>/records/dmc.php" class="btn btn-secondary" style="margin-left: auto;">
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
