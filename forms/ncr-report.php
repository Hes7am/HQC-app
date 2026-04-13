<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();
$id = intval($_GET['id'] ?? 0);
$data = [];

if ($id > 0) {
    $stmt = $db->prepare('SELECT * FROM ncr_audit_reports WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch() ?: [];
    if (!empty($data['findings'])) $data['findings'] = json_decode($data['findings'], true);
    if (!empty($data['customer_analysis'])) $data['customer_analysis'] = json_decode($data['customer_analysis'], true);
    if (!empty($data['followups'])) $data['followups'] = json_decode($data['followups'], true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = $_POST;

    // If client selected, resolve company name into posted data
    if (!empty($post['client_id'])) {
        $stmtC = $db->prepare('SELECT company_name FROM clients WHERE id = ?');
        $stmtC->execute([trim($post['client_id'])]);
        $cname = $stmtC->fetchColumn();
        if ($cname) $post['company_name'] = $cname;
    }

    // Build findings JSON
    $findings = [];
    $totalMajor = 0; $totalMinor = 0; $totalObs = 0;
    $findingNums = $post['finding_num'] ?? [];
    foreach ($findingNums as $i => $num) {
        $cls = $post['finding_class'][$i] ?? '';
        $findings[] = [
            'num' => $num,
            'classification' => $cls,
            'reference' => $post['finding_ref'][$i] ?? '',
            'description' => $post['finding_desc'][$i] ?? '',
        ];
        if ($cls === 'major') $totalMajor++;
        elseif ($cls === 'minor') $totalMinor++;
        elseif ($cls === 'obs') $totalObs++;
    }

    // Customer analysis
    $customerAnalysis = [];
    $caNums = $post['ca_num'] ?? [];
    foreach ($caNums as $i => $num) {
        $customerAnalysis[] = [
            'num' => $num,
            'root_cause' => $post['ca_root'][$i] ?? '',
            'corrective_action' => $post['ca_action'][$i] ?? '',
            'implementation_date' => $post['ca_date'][$i] ?? '',
        ];
    }

    // Follow-ups
    $followups = [];
    $fuNums = $post['fu_num'] ?? [];
    foreach ($fuNums as $i => $num) {
        $followups[] = [
            'num' => $num,
            'evidence_received' => $post['fu_evidence'][$i] ?? '',
            'outcome' => $post['fu_outcome'][$i] ?? '',
            'comments' => $post['fu_comments'][$i] ?? '',
        ];
    }

    $fields = [
        // If client_id provided, look up name and store it; fallback to provided company_name
        'company_name' => '',
        'company_address' => $post['company_address'] ?? '',
        'reporting_date' => $post['reporting_date'] ?? null,
        'company_country' => $post['company_country'] ?? '',
        'lead_auditor' => $post['lead_auditor'] ?? '',
        'shariah_board_member' => $post['shariah_board_member'] ?? '',
        'co_auditors' => $post['co_auditors'] ?? '',
        'auditor_presence' => $post['auditor_presence'] ?? null,
        'findings' => json_encode($findings),
        'total_major' => $totalMajor,
        'total_minor' => $totalMinor,
        'total_observation' => $totalObs,
        'scope_activities_fulfilled' => $post['scope_activities_fulfilled'] ?? null,
        'cert_scope_fulfilled' => $post['cert_scope_fulfilled'] ?? null,
        'corrective_action_timeframe' => intval($post['corrective_action_timeframe'] ?? 0),
        'corrective_action_unit' => $post['corrective_action_unit'] ?? null,
        'evidence_timeframe' => intval($post['evidence_timeframe'] ?? 0),
        'evidence_unit' => $post['evidence_unit'] ?? null,
        'date_approval_corrective' => $post['date_approval_corrective'] ?? null,
        'date_approval_evidence' => $post['date_approval_evidence'] ?? null,
        'sampling_article_description' => $post['sampling_article_description'] ?? '',
        'sampling_production_date' => $post['sampling_production_date'] ?? null,
        'sampling_expiry_date' => $post['sampling_expiry_date'] ?? null,
        'sampling_amount' => $post['sampling_amount'] ?? '',
        'sampling_lot_code' => $post['sampling_lot_code'] ?? '',
        'sampling_article_code' => $post['sampling_article_code'] ?? '',
        'lab_method_dna' => isset($post['lab_method_dna']) ? 1 : 0,
        'lab_method_hplc' => isset($post['lab_method_hplc']) ? 1 : 0,
        'lab_method_pcr' => isset($post['lab_method_pcr']) ? 1 : 0,
        'lab_method_elisa' => isset($post['lab_method_elisa']) ? 1 : 0,
        'lab_method_other' => isset($post['lab_method_other']) ? 1 : 0,
        'testing_by' => $post['testing_by'] ?? null,
        'lab_name' => $post['lab_name'] ?? '',
        'lab_country' => $post['lab_country'] ?? '',
        'customer_analysis' => json_encode($customerAnalysis),
        'followups' => json_encode($followups),
        'recommendation' => $post['recommendation'] ?? null,
        'conclusion' => $post['conclusion'] ?? '',
        'opportunities' => $post['opportunities'] ?? '',
        'unresolved_issues' => $post['unresolved_issues'] ?? '',
        'client_rep_name' => $post['client_rep_name'] ?? '',
        'client_id' => isset($post['client_id']) && $post['client_id'] !== '' ? (int)$post['client_id'] : null,
        'lead_auditor_name' => $post['lead_auditor_name'] ?? '',
        'client_commitment_agreed' => isset($post['client_commitment_agreed']) ? 1 : 0,
        'auditor_commitment_agreed' => isset($post['auditor_commitment_agreed']) ? 1 : 0,
        'status' => ($post['action'] ?? 'draft') === 'submit' ? 'submitted' : 'draft',
        'created_by' => $_SESSION['user_id'],
    ];

    if ($id > 0) {
        $setClauses = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($fields)));
        $fields['id'] = $id;
        $stmt = $db->prepare("UPDATE ncr_audit_reports SET $setClauses WHERE id = :id");
        $stmt->execute($fields);
        setFlash('success', 'NCR Report saved successfully.');
    } else {
        // If client selected, resolve name and ensure client_id is stored
        $clientId = trim($post['client_id'] ?? '');
        if ($clientId !== '') {
            $stmtC = $db->prepare('SELECT company_name FROM clients WHERE id = ?');
            $stmtC->execute([$clientId]);
            $cname = $stmtC->fetchColumn();
            if ($cname) {
                $fields['company_name'] = $cname;
                $fields['client_id'] = (int)$clientId;
            }
        } else {
            $fields['company_name'] = $post['company_name'] ?? '';
            // ensure client_id null when no client selected
            $fields['client_id'] = null;
        }
        $columns = implode(', ', array_keys($fields));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($fields)));
        $stmt = $db->prepare("INSERT INTO ncr_audit_reports ($columns) VALUES ($placeholders)");
        $stmt->execute($fields);
        $newId = $db->lastInsertId();
        setFlash('success', 'NCR Report created successfully.');
        header("Location: " . BASE_URL . "/forms/ncr-report.php?id=$newId");
        exit;
    }

    if (!empty($_POST['print_after'])) {
        $_SESSION['print_after'] = 1;
        header("Location: " . BASE_URL . "/forms/ncr-report.php?id=$id");
        exit;
    }
    header("Location: " . BASE_URL . "/forms/ncr-report.php?id=$id");
    exit;
}

// Default 10 findings
$findings = $data['findings'] ?? array_fill(0, 10, ['num' => '', 'classification' => '', 'reference' => '', 'description' => '']);
$customerAnalysis = $data['customer_analysis'] ?? array_fill(0, 10, ['num' => '', 'root_cause' => '', 'corrective_action' => '', 'implementation_date' => '']);
$followups = $data['followups'] ?? array_fill(0, 10, ['num' => '', 'evidence_received' => '', 'outcome' => '', 'comments' => '']);

$pageTitle = 'NCR & Audit Report — F0436';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/records/ncrs.php">NCR Reports</a> / ' . ($id ? 'Edit #'.$id : 'New');
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background: linear-gradient(135deg, #dc2626, #ef4444);">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
                <div class="page-title">Non-Conformance and Audit Report</div>
                <div class="page-subtitle">NCR & Audit Report — <?= $id ? 'Edit #' . $id : 'New Form' ?></div>
                <span class="form-badge"><i class="fas fa-tag"></i> Form Code: F0436 | Rev. 08 | 01.12.2024</span>
            </div>
        </div>
        <div class="page-actions">
            <?php if ($id): ?>
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> Print Report
            </button>
            <?php endif; ?>
            <a href="<?= $B ?>/records/ncrs.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="print-header">
    <div>
        <div class="print-logo-text">Halal Quality Control</div>
        <div style="font-size: 14px;">Non-Conformance and Audit Report</div>
    </div>
    <div class="print-form-info">
        <div><strong>Form:</strong> F0436 | Rev. 08</div>
        <div><strong>Date:</strong> <?= date('d.m.Y') ?></div>
    </div>
</div>

<form method="POST" action="<?= BASE_URL ?>/forms/ncr-report.php<?= $id ? '?id='.$id : '' ?>" data-validate>

<!-- Header Info -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-info-circle"></i></div>
            <div><div class="card-title">Report Information</div></div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Company <span class="required">*</span></label>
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
                <label class="form-label">Reporting Date</label>
                <input type="date" name="reporting_date" class="form-control" data-today
                       value="<?= sanitize($data['reporting_date'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="form-group full-width">
                <label class="form-label">Company Address</label>
                <textarea name="company_address" class="form-control" rows="2"
                          placeholder="Full address..."><?= sanitize($data['company_address'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Country of the Company</label>
                <input type="text" name="company_country" class="form-control"
                       value="<?= sanitize($data['company_country'] ?? '') ?>" placeholder="Country">
            </div>
        </div>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Lead Auditor (on-site)</label>
                <input type="text" name="lead_auditor" class="form-control"
                       value="<?= sanitize($data['lead_auditor'] ?? '') ?>" placeholder="Lead Auditor name">
            </div>
            <div class="form-group">
                <label class="form-label">Shariah Board Member</label>
                <input type="text" name="shariah_board_member" class="form-control"
                       value="<?= sanitize($data['shariah_board_member'] ?? '') ?>" placeholder="Shariah Board Member name">
            </div>
            <div class="form-group">
                <label class="form-label">Co-Auditor(s) (on-site)</label>
                <input type="text" name="co_auditors" class="form-control"
                       value="<?= sanitize($data['co_auditors'] ?? '') ?>" placeholder="Co-auditor names">
            </div>
            <div class="form-group">
                <label class="form-label">Auditor Presence</label>
                <div class="radio-group">
                    <?php foreach (['online' => 'Present Online', 'onsite' => 'Present On-Site'] as $val => $label):
                        $checked = ($data['auditor_presence'] ?? '') === $val ? 'checked' : '';
                    ?>
                    <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                        <input type="radio" name="auditor_presence" value="<?= $val ?>" <?= $checked ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Section 1: Findings -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon" style="background: var(--danger);"><i class="fas fa-search"></i></div>
            <div>
                <div class="card-title">Section 1: Findings</div>
                <div class="card-subtitle">To be filled in by the Halal Quality Control auditor</div>
            </div>
        </div>
        <div style="display: flex; gap: 16px; font-size: 13px;">
            <span class="badge badge-danger">Major: <strong id="totalMajor"><?= $data['total_major'] ?? 0 ?></strong></span>
            <span class="badge badge-warning">Minor: <strong id="totalMinor"><?= $data['total_minor'] ?? 0 ?></strong></span>
            <span class="badge badge-info">OBS: <strong id="totalObs"><?= $data['total_observation'] ?? 0 ?></strong></span>
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-container" style="border: none; border-radius: 0;">
            <table id="findingsTable">
                <thead>
                    <tr>
                        <th style="width: 40px;">No.</th>
                        <th style="width: 130px;">Classification</th>
                        <th style="width: 180px;">Reference (HQC Checklist / Standard)</th>
                        <th>Statement and Description of Non-Conformance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($findings as $i => $finding): ?>
                    <tr>
                        <td style="text-align: center; font-weight: 600; color: var(--gray-500);">
                            <input type="hidden" name="finding_num[]" value="<?= $i+1 ?>">
                            <?= $i+1 ?>
                        </td>
                        <td>
                            <div class="finding-classification">
                                <?php foreach (['major' => 'Major', 'minor' => 'Minor', 'obs' => 'OBS'] as $val => $label):
                                    $checked = ($finding['classification'] ?? '') === $val ? 'checked' : '';
                                    $cls = $val === 'major' ? 'classification-major' : ($val === 'minor' ? 'classification-minor' : 'classification-obs');
                                ?>
                                <label>
                                    <input type="radio" name="finding_class[<?= $i ?>]" value="<?= $val ?>" <?= $checked ?> onchange="updateFindingCounts()">
                                    <span class="<?= $cls ?>"><?= $label ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td>
                            <textarea name="finding_ref[<?= $i ?>]" class="form-control" rows="3"
                                      placeholder="Reference..."><?= sanitize($finding['reference'] ?? '') ?></textarea>
                        </td>
                        <td>
                            <textarea name="finding_desc[<?= $i ?>]" class="form-control" rows="3"
                                      placeholder="Describe the non-conformance in detail..."><?= sanitize($finding['description'] ?? '') ?></textarea>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Summary of Findings -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-chart-bar"></i></div>
            <div><div class="card-title">Summary of the Findings</div></div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid mb-3">
            <div style="border: 1px solid var(--gray-200); border-radius: 10px; padding: 16px;">
                <div style="font-weight: 600; margin-bottom: 10px; color: var(--gray-700);">Scope Appropriateness</div>
                <div style="margin-bottom: 12px;">
                    <div style="font-size: 13px; margin-bottom: 6px;">1. Scope of Activities</div>
                    <div class="radio-group">
                        <?php foreach (['fulfilled' => 'Fulfilled', 'not_fulfilled' => 'Not Fulfilled'] as $val => $label):
                            $checked = ($data['scope_activities_fulfilled'] ?? '') === $val ? 'checked' : '';
                        ?>
                        <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                            <input type="radio" name="scope_activities_fulfilled" value="<?= $val ?>" <?= $checked ?>>
                            <span class="radio-dot"></span>
                            <span class="radio-label"><?= $label ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 13px; margin-bottom: 6px;">2. Certification Scope (Category)</div>
                    <div class="radio-group">
                        <?php foreach (['fulfilled' => 'Fulfilled', 'not_fulfilled' => 'Not Fulfilled'] as $val => $label):
                            $checked = ($data['cert_scope_fulfilled'] ?? '') === $val ? 'checked' : '';
                        ?>
                        <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                            <input type="radio" name="cert_scope_fulfilled" value="<?= $val ?>" <?= $checked ?>>
                            <span class="radio-dot"></span>
                            <span class="radio-label"><?= $label ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div style="border: 1px solid var(--gray-200); border-radius: 10px; padding: 16px;">
                <div style="font-weight: 600; margin-bottom: 10px; color: var(--gray-700);">Timeframes and Approvals</div>
                <div class="form-grid mb-2">
                    <div class="form-group">
                        <label class="form-label">Corrective Action Delivery Timeframe</label>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <input type="number" name="corrective_action_timeframe" class="form-control" min="0"
                                   value="<?= intval($data['corrective_action_timeframe'] ?? 0) ?>" style="width: 80px;">
                            <select name="corrective_action_unit" class="form-control">
                                <option value="days" <?= ($data['corrective_action_unit'] ?? '') === 'days' ? 'selected' : '' ?>>Days</option>
                                <option value="weeks" <?= ($data['corrective_action_unit'] ?? '') === 'weeks' ? 'selected' : '' ?>>Weeks</option>
                                <option value="months" <?= ($data['corrective_action_unit'] ?? '') === 'months' ? 'selected' : '' ?>>Months</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Evidence Delivery Timeframe</label>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <input type="number" name="evidence_timeframe" class="form-control" min="0"
                                   value="<?= intval($data['evidence_timeframe'] ?? 0) ?>" style="width: 80px;">
                            <select name="evidence_unit" class="form-control">
                                <option value="days" <?= ($data['evidence_unit'] ?? '') === 'days' ? 'selected' : '' ?>>Days</option>
                                <option value="weeks" <?= ($data['evidence_unit'] ?? '') === 'weeks' ? 'selected' : '' ?>>Weeks</option>
                                <option value="months" <?= ($data['evidence_unit'] ?? '') === 'months' ? 'selected' : '' ?>>Months</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date of Approval — Corrective Actions</label>
                        <input type="date" name="date_approval_corrective" class="form-control"
                               value="<?= sanitize($data['date_approval_corrective'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date of Approval — Evidence</label>
                        <input type="date" name="date_approval_evidence" class="form-control"
                               value="<?= sanitize($data['date_approval_evidence'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- Sampling Info -->
        <div style="border: 1px solid var(--gray-200); border-radius: 10px; padding: 16px; margin-top: 16px;">
            <div style="font-weight: 600; margin-bottom: 12px; color: var(--gray-700);">
                <i class="fas fa-flask" style="color: var(--warning);"></i> Sampling and Laboratory Information (where applicable)
            </div>
            <div class="form-grid mb-3">
                <div class="form-group">
                    <label class="form-label">Article Description</label>
                    <textarea name="sampling_article_description" class="form-control" rows="2"
                              placeholder="Article description..."><?= sanitize($data['sampling_article_description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Amount / Quantities</label>
                    <input type="text" name="sampling_amount" class="form-control"
                           value="<?= sanitize($data['sampling_amount'] ?? '') ?>" placeholder="e.g. 500g x 3">
                </div>
                <div class="form-group">
                    <label class="form-label">Production Date</label>
                    <input type="date" name="sampling_production_date" class="form-control"
                           value="<?= sanitize($data['sampling_production_date'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Expiry Date</label>
                    <input type="date" name="sampling_expiry_date" class="form-control"
                           value="<?= sanitize($data['sampling_expiry_date'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">LOT / Batch Code</label>
                    <input type="text" name="sampling_lot_code" class="form-control"
                           value="<?= sanitize($data['sampling_lot_code'] ?? '') ?>" placeholder="LOT code">
                </div>
                <div class="form-group">
                    <label class="form-label">Article Code</label>
                    <input type="text" name="sampling_article_code" class="form-control"
                           value="<?= sanitize($data['sampling_article_code'] ?? '') ?>" placeholder="Article code">
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Laboratory Testing Method</label>
                    <div class="checkbox-group">
                        <?php
                        $labMethods = [
                            'dna' => 'DNA Testing (Animal Species)',
                            'hplc' => 'HPLC/GC-MS (Alcohol Analysis)',
                            'pcr' => 'PCR (Animal Species)',
                            'elisa' => 'ELISA (Animal-based Derivatives)',
                            'other' => 'Other',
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
                    <label class="form-label">Testing Handled By</label>
                    <div class="radio-group">
                        <?php foreach (['customer' => 'Testing handled by Customer', 'hqc' => 'Testing handled by HQC'] as $val => $label):
                            $checked = ($data['testing_by'] ?? '') === $val ? 'checked' : '';
                        ?>
                        <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                            <input type="radio" name="testing_by" value="<?= $val ?>" <?= $checked ?>>
                            <span class="radio-dot"></span>
                            <span class="radio-label"><?= $label ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-grid mt-2">
                        <div class="form-group">
                            <label class="form-label">Name of the Laboratory</label>
                            <input type="text" name="lab_name" class="form-control"
                                   value="<?= sanitize($data['lab_name'] ?? '') ?>" placeholder="Laboratory name">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Country</label>
                            <input type="text" name="lab_country" class="form-control"
                                   value="<?= sanitize($data['lab_country'] ?? '') ?>" placeholder="Country">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Section 2: Customer Analysis -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon" style="background: var(--warning);"><i class="fas fa-user-edit"></i></div>
            <div>
                <div class="card-title">Section 2: Customer Analysis and Corrective Actions</div>
                <div class="card-subtitle">To be filled in by the customer</div>
            </div>
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-container" style="border: none; border-radius: 0;">
            <table>
                <thead>
                    <tr>
                        <th style="width: 40px;">No.</th>
                        <th>Root Cause Analysis (Identification of the Problem)</th>
                        <th>Proposed Corrective Action (Description)</th>
                        <th style="width: 160px;">Proposed Implementation Date / Comments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customerAnalysis as $i => $ca): ?>
                    <tr>
                        <td style="text-align: center; font-weight: 600; color: var(--gray-500);">
                            <input type="hidden" name="ca_num[]" value="<?= $i+1 ?>">
                            <?= $i+1 ?>
                        </td>
                        <td>
                            <textarea name="ca_root[<?= $i ?>]" class="form-control" rows="3"
                                      placeholder="Root cause..."><?= sanitize($ca['root_cause'] ?? '') ?></textarea>
                        </td>
                        <td>
                            <textarea name="ca_action[<?= $i ?>]" class="form-control" rows="3"
                                      placeholder="Corrective action..."><?= sanitize($ca['corrective_action'] ?? '') ?></textarea>
                        </td>
                        <td>
                            <input type="date" name="ca_date[<?= $i ?>]" class="form-control"
                                   value="<?= sanitize($ca['implementation_date'] ?? '') ?>">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Section 3: Follow-Ups -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon" style="background: var(--success);"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="card-title">Section 3: Remarks, Follow-Ups, Closing, or Decisions</div>
                <div class="card-subtitle">Based on Section 2</div>
            </div>
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-container" style="border: none; border-radius: 0;">
            <table>
                <thead>
                    <tr>
                        <th style="width: 40px;">No.</th>
                        <th style="width: 180px;">Evidence Received from Auditee?</th>
                        <th style="width: 160px;">Outcome of the Evidence</th>
                        <th>Comments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($followups as $i => $fu): ?>
                    <tr>
                        <td style="text-align: center; font-weight: 600; color: var(--gray-500);">
                            <input type="hidden" name="fu_num[]" value="<?= $i+1 ?>">
                            <?= $i+1 ?>
                        </td>
                        <td>
                            <div class="finding-classification">
                                <?php foreach (['yes' => 'Yes', 'no' => 'No'] as $val => $label):
                                    $checked = ($fu['evidence_received'] ?? '') === $val ? 'checked' : '';
                                ?>
                                <label>
                                    <input type="radio" name="fu_evidence[<?= $i ?>]" value="<?= $val ?>" <?= $checked ?>>
                                    <span style="font-size: 12px; color: <?= $val === 'yes' ? 'var(--success)' : 'var(--danger)' ?>; font-weight: 600;"><?= $label ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td>
                            <div class="finding-classification">
                                <?php foreach (['accepted' => 'Accepted', 'rejected' => 'Rejected'] as $val => $label):
                                    $checked = ($fu['outcome'] ?? '') === $val ? 'checked' : '';
                                ?>
                                <label>
                                    <input type="radio" name="fu_outcome[<?= $i ?>]" value="<?= $val ?>" <?= $checked ?>>
                                    <span style="font-size: 12px; color: <?= $val === 'accepted' ? 'var(--success)' : 'var(--danger)' ?>; font-weight: 600;"><?= $label ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td>
                            <textarea name="fu_comments[<?= $i ?>]" class="form-control" rows="2"
                                      placeholder="Comments..."><?= sanitize($fu['comments'] ?? '') ?></textarea>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Recommendation -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-star"></i></div>
            <div><div class="card-title">Recommendation by the Lead Auditor</div></div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-group mb-3">
            <div class="radio-group" style="flex-wrap: wrap;">
                <?php
                $recs = [
                    'fulfilled' => 'The Audit Objective is Fulfilled (Passed)',
                    'action_documentation' => 'Action Required (Documentation)',
                    'action_inspection' => 'Action Required (Physical Inspection)',
                    'failure' => 'Failure / Non-Compliance with the Audit Objective',
                ];
                foreach ($recs as $val => $label):
                    $checked = ($data['recommendation'] ?? '') === $val ? 'checked' : '';
                    $color = $val === 'fulfilled' ? 'var(--success)' : ($val === 'failure' ? 'var(--danger)' : 'var(--warning)');
                ?>
                <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                    <input type="radio" name="recommendation" value="<?= $val ?>" <?= $checked ?>>
                    <span class="radio-dot"></span>
                    <span class="radio-label" style="color: <?= $color ?>; font-weight: 500;"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="form-group mb-3">
            <label class="form-label">Conclusion / Summary of the Assessment</label>
            <textarea name="conclusion" class="form-control" rows="4"
                      placeholder="Provide a conclusion and summary..."><?= sanitize($data['conclusion'] ?? '') ?></textarea>
        </div>
        <div class="form-group mb-3">
            <label class="form-label">Opportunities for Improvements</label>
            <textarea name="opportunities" class="form-control" rows="3"
                      placeholder="Opportunities for improvement..."><?= sanitize($data['opportunities'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label class="form-label">Unresolved Issues (if any)</label>
            <textarea name="unresolved_issues" class="form-control" rows="3"
                      placeholder="List any unresolved issues..."><?= sanitize($data['unresolved_issues'] ?? '') ?></textarea>
        </div>
    </div>
</div>

<!-- Signatures & Commitments -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-signature"></i></div>
            <div><div class="card-title">Signatures and Commitments</div></div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid">
            <div>
                <div class="commitment-box">
                    <div class="commitment-title"><i class="fas fa-user-tie"></i> NCR and Audit Report Commitment by the Client Representative</div>
                    <p style="font-size: 12px; line-height: 1.6;">By checking the Box, I [the Representative] have read and made sure that the information provided by HQC is accepted and to the best of my awareness. I agree that HQC reserves the right to request additional documentation or revisits if information is missing or is unclear.</p>
                    <div class="form-group mt-2">
                        <label class="form-label">Name of Client Representative</label>
                        <input type="text" name="client_rep_name" class="form-control"
                               value="<?= sanitize($data['client_rep_name'] ?? '') ?>" placeholder="Full name">
                    </div>
                    <label class="checkbox-item mt-2 <?= ($data['client_commitment_agreed'] ?? 0) ? 'checked' : '' ?>">
                        <input type="checkbox" name="client_commitment_agreed" value="1" <?= ($data['client_commitment_agreed'] ?? 0) ? 'checked' : '' ?>>
                        <span class="checkmark"></span>
                        <span class="checkbox-label"><strong>Client Representative agrees</strong></span>
                    </label>
                    <div class="signature-box mt-2">Signature area</div>
                </div>
            </div>
            <div>
                <div class="commitment-box">
                    <div class="commitment-title"><i class="fas fa-user-shield"></i> NCR and Audit Report Commitment by the Lead Auditor</div>
                    <p style="font-size: 12px; line-height: 1.6;">By checking the Box, I [the Lead Auditor] have read and made sure that the information provided by me is true and to the best of my knowledge. I acknowledge that my provided information is based on facts and evidence collected during the audit.</p>
                    <div class="form-group mt-2">
                        <label class="form-label">Name of Lead Auditor</label>
                        <input type="text" name="lead_auditor_name" class="form-control"
                               value="<?= sanitize($data['lead_auditor_name'] ?? '') ?>" placeholder="Full name">
                    </div>
                    <label class="checkbox-item mt-2 <?= ($data['auditor_commitment_agreed'] ?? 0) ? 'checked' : '' ?>">
                        <input type="checkbox" name="auditor_commitment_agreed" value="1" <?= ($data['auditor_commitment_agreed'] ?? 0) ? 'checked' : '' ?>>
                        <span class="checkmark"></span>
                        <span class="checkbox-label"><strong>Lead Auditor agrees</strong></span>
                    </label>
                    <div class="signature-box mt-2">Signature area</div>
                </div>
            </div>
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
        <a href="<?= $B ?>/records/ncrs.php" class="btn btn-secondary" style="margin-left: auto;">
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
            // if the native input was clicked, do nothing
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
