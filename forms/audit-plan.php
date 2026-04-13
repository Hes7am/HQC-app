<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();
$id = intval($_GET['id'] ?? 0);
$data = [];

if ($id > 0) {
    $stmt = $db->prepare('SELECT * FROM audit_plans WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch() ?: [];
    if (!empty($data['hqc_team'])) $data['hqc_team'] = json_decode($data['hqc_team'], true);
    if (!empty($data['company_team'])) $data['company_team'] = json_decode($data['company_team'], true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = $_POST;

    // Determine submitted company id. If the current user is a client, force their client id.
    if (isClient()) {
        $submittedCompanyId = $_SESSION['client_id'] ?? '';
    } else {
        // Ensure the company exists in the system. Prefer explicit company_id if provided,
        // otherwise try to resolve `company_name` to a client. If not found, abort and notify.
        $submittedCompanyId = trim($post['company_id'] ?? '');
    }
    if ($submittedCompanyId === '') {
        setFlash('error', 'Please enter the Client Code (Company ID). Add the company first in Clients if it does not exist.');
        header('Location: ' . BASE_URL . '/forms/audit-plan.php' . ($id ? '?id='.$id : ''));
        exit;
    }
    // Verify the client exists
    $stmtC = $db->prepare('SELECT id FROM clients WHERE id = ?');
    $stmtC->execute([$submittedCompanyId]);
    $found = $stmtC->fetchColumn();
    if (!$found) {
        setFlash('error', 'Client code not found. Please verify the Client Code or add the company in Clients.');
        header('Location: ' . BASE_URL . '/forms/audit-plan.php' . ($id ? '?id='.$id : ''));
        exit;
    }
    // Prevent clients creating audits for other clients
    if (isClient() && (int)$submittedCompanyId !== (int)($_SESSION['client_id'] ?? 0)) {
        setFlash('error', 'You are not allowed to create audits for other clients.');
        header('Location: ' . BASE_URL . '/portal/index.php');
        exit;
    }
    // Load client name for storing in record
    $stmtCN = $db->prepare('SELECT company_name FROM clients WHERE id = ?');
    $stmtCN->execute([$submittedCompanyId]);
    $clientName = $stmtCN->fetchColumn();
    if ($clientName) $post['company_name'] = $clientName;
    // Build team JSON
    $hqcTeam = [];
    for ($i = 0; $i < 6; $i++) {
        $name = trim($post['hqc_team_name'][$i] ?? '');
        $pos = trim($post['hqc_team_pos'][$i] ?? '');
        if ($name || $pos) $hqcTeam[] = ['name' => $name, 'position' => $pos];
    }
    $companyTeam = [];
    for ($i = 0; $i < 6; $i++) {
        $name = trim($post['company_team_name'][$i] ?? '');
        $pos = trim($post['company_team_pos'][$i] ?? '');
        if ($name || $pos) $companyTeam[] = ['name' => $name, 'position' => $pos];
    }

    $fields = [
        'audit_date' => $post['audit_date'] ?? null,
        'hqc_contact_name' => $post['hqc_contact_name'] ?? '',
        'hqc_contact_email' => $post['hqc_contact_email'] ?? '',
        'hqc_contact_phone' => $post['hqc_contact_phone'] ?? '',
        'company_name' => $post['company_name'] ?? '',
        'company_country' => $post['company_country'] ?? '',
        'manufacturing_address' => $post['manufacturing_address'] ?? '',
        'company_id' => $submittedCompanyId,
        'client_id' => (int)$submittedCompanyId,
        'audit_type_stage1_remote' => isset($post['audit_type_stage1_remote']) ? 1 : 0,
        'audit_type_stage1_onsite' => isset($post['audit_type_stage1_onsite']) ? 1 : 0,
        'audit_type_stage2_onsite' => isset($post['audit_type_stage2_onsite']) ? 1 : 0,
        'audit_type_stage2_remote' => isset($post['audit_type_stage2_remote']) ? 1 : 0,
        'audit_type_preaudit' => isset($post['audit_type_preaudit']) ? 1 : 0,
        'audit_type_recertification' => isset($post['audit_type_recertification']) ? 1 : 0,
        'audit_type_surveillance' => isset($post['audit_type_surveillance']) ? 1 : 0,
        'audit_type_others' => $post['audit_type_others'] ?? '',
        'obj_documentation' => isset($post['obj_documentation']) ? 1 : 0,
        'obj_conformance' => isset($post['obj_conformance']) ? 1 : 0,
        'obj_production' => isset($post['obj_production']) ? 1 : 0,
        'obj_slaughtering' => isset($post['obj_slaughtering']) ? 1 : 0,
        'obj_system_validation' => isset($post['obj_system_validation']) ? 1 : 0,
        'obj_animal_welfare' => isset($post['obj_animal_welfare']) ? 1 : 0,
        'obj_ncr_implementation' => isset($post['obj_ncr_implementation']) ? 1 : 0,
        'obj_others' => $post['obj_others'] ?? '',
        'hqc_team' => json_encode($hqcTeam),
        'company_team' => json_encode($companyTeam),
        'standard_gso2055' => isset($post['standard_gso2055']) ? 1 : 0,
        'standard_uaes2055' => isset($post['standard_uaes2055']) ? 1 : 0,
        'standard_gso993' => isset($post['standard_gso993']) ? 1 : 0,
        'standard_uaes993' => isset($post['standard_uaes993']) ? 1 : 0,
        'standard_smiic1' => isset($post['standard_smiic1']) ? 1 : 0,
        'standard_ms1500' => isset($post['standard_ms1500']) ? 1 : 0,
        'standard_bpjph' => isset($post['standard_bpjph']) ? 1 : 0,
        'standard_other' => $post['standard_other'] ?? '',
        'certification_category' => $post['certification_category'] ?? '',
        'main_category' => $post['main_category'] ?? '',
        'sub_category' => $post['sub_category'] ?? '',
        'tech_documentation' => isset($post['tech_documentation']) ? 1 : 0,
        'tech_records' => isset($post['tech_records']) ? 1 : 0,
        'tech_traceability' => isset($post['tech_traceability']) ? 1 : 0,
        'tech_witness' => isset($post['tech_witness']) ? 1 : 0,
        'tech_interviewing' => isset($post['tech_interviewing']) ? 1 : 0,
        'tech_sampling_lab' => isset($post['tech_sampling_lab']) ? 1 : 0,
        'tech_others' => $post['tech_others'] ?? '',
        'risk_hazardous' => isset($post['risk_hazardous']) ? 1 : 0,
        'risk_animals_onsite' => isset($post['risk_animals_onsite']) ? 1 : 0,
        'risk_outbreaks' => isset($post['risk_outbreaks']) ? 1 : 0,
        'risk_personal_presence' => isset($post['risk_personal_presence']) ? 1 : 0,
        'risk_confidentiality' => isset($post['risk_confidentiality']) ? 1 : 0,
        'risk_others' => $post['risk_others'] ?? '',
        'fsms_brc' => isset($post['fsms_brc']) ? 1 : 0,
        'fsms_ifs' => isset($post['fsms_ifs']) ? 1 : 0,
        'fsms_fssc' => isset($post['fsms_fssc']) ? 1 : 0,
        'fsms_iso' => isset($post['fsms_iso']) ? 1 : 0,
        'fsms_tbd' => isset($post['fsms_tbd']) ? 1 : 0,
        'fsms_others' => $post['fsms_others'] ?? '',
        'scope_of_activities' => $post['scope_of_activities'] ?? '',
        'major_ncr_previous' => $post['major_ncr_previous'] ?? null,
        'reporting_language' => $post['reporting_language'] ?? '',
        'assessment_date1' => $post['assessment_date1'] ?? null,
        'assessment_date2' => $post['assessment_date2'] ?? null,
        'agenda_date1' => $post['agenda_date1'] ?? '',
        'agenda_date2' => $post['agenda_date2'] ?? '',
        'total_days_date1' => floatval($post['total_days_date1'] ?? 0),
        'total_hours_date1' => floatval($post['total_hours_date1'] ?? 0),
        'total_days_date2' => floatval($post['total_days_date2'] ?? 0),
        'total_hours_date2' => floatval($post['total_hours_date2'] ?? 0),
        'risk_classification' => $post['risk_classification'] ?? null,
        'existing_customer' => $post['existing_customer'] ?? null,
        'application_form_available' => $post['application_form_available'] ?? null,
        'contracting_completed' => $post['contracting_completed'] ?? null,
        'halal_master_table' => $post['halal_master_table'] ?? null,
        'applicable_checklist' => $post['applicable_checklist'] ?? null,
        'reduction_class_a' => isset($post['reduction_class_a']) ? 1 : 0,
        'reduction_class_b' => isset($post['reduction_class_b']) ? 1 : 0,
        'reduction_class_c' => isset($post['reduction_class_c']) ? 1 : 0,
        'reduction_class_d' => isset($post['reduction_class_d']) ? 1 : 0,
        'reduction_class_e' => isset($post['reduction_class_e']) ? 1 : 0,
        'sampling_required' => $post['sampling_required'] ?? null,
        'sampling_product1' => $post['sampling_product1'] ?? '',
        'sampling_product2' => $post['sampling_product2'] ?? '',
        'sampling_product3' => $post['sampling_product3'] ?? '',
        'remarks' => $post['remarks'] ?? '',
        'status' => ($post['action'] ?? 'draft') === 'submit' ? 'submitted' : 'draft',
        'created_by' => $_SESSION['user_id'],
    ];

    if ($id > 0) {
        $setClauses = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($fields)));
        $fields['id'] = $id;
        $stmt = $db->prepare("UPDATE audit_plans SET $setClauses WHERE id = :id");
        $stmt->execute($fields);
        setFlash('success', 'Audit Plan saved successfully.');
        $savedId = $id;
    } else {
        $columns = implode(', ', array_keys($fields));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($fields)));
        $stmt = $db->prepare("INSERT INTO audit_plans ($columns) VALUES ($placeholders)");
        $stmt->execute($fields);
        $savedId = $db->lastInsertId();
        setFlash('success', 'Audit Plan created successfully.');
    }

    // Ensure client_id is populated in the DB row (for compatibility with workflow which queries client_id)
    if ($savedId) {
        $upd = $db->prepare('UPDATE audit_plans SET client_id = ? WHERE id = ?');
        $upd->execute([(int)$submittedCompanyId, (int)$savedId]);
    }

    // If user requested printing after save, set session and redirect back to the form to trigger print.
    if (!empty($_POST['print_after'])) {
        $_SESSION['print_after'] = 1;
        header("Location: " . BASE_URL . "/forms/audit-plan.php?id=" . (int)$savedId);
        exit;
    }

    // Otherwise go to the audit plans list as requested
    header("Location: " . BASE_URL . "/records/audits.php");
    exit;
}

$pageTitle = 'Audit Planning — F0401';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/records/audits.php">Audit Plans</a> / ' . ($id ? 'Edit #'.$id : 'New');
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--primary-dark);">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div>
                <div class="page-title">Audit Planning Form</div>
                <div class="page-subtitle">HQC Audit Planning — <?= $id ? 'Edit #' . $id : 'New Form' ?></div>
                <span class="form-badge"><i class="fas fa-tag"></i> Form Code: F0401 | Rev. 05 | 13.05.2025</span>
            </div>
        </div>
        <div class="page-actions">
            <?php if ($id): ?>
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> Print Form
            </button>
            <?php endif; ?>
            <a href="<?= $B ?>/records/audits.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="print-header">
    <div>
        <div class="print-logo-text">Halal Quality Control</div>
        <div style="font-size: 14px;">Audit Planning</div>
    </div>
    <div class="print-form-info">
        <div><strong>Form:</strong> F0401</div>
        <div><strong>Revision Date:</strong> 13.05.2025</div>
        <div><strong>Date:</strong> <?= date('d.m.Y') ?></div>
    </div>
</div>

<form method="POST" action="<?= BASE_URL ?>/forms/audit-plan.php<?= $id ? '?id='.$id : '' ?>" data-validate>

<!-- Basic Info -->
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
                <label class="form-label">Audit Date <span class="required">*</span></label>
                <input type="date" name="audit_date" class="form-control" required data-today
                       value="<?= sanitize($data['audit_date'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Company <span class="required">*</span></label>
                <select name="company_id" class="form-control" required>
                    <option value="">— Select company —</option>
                        <?php
                        // If current user is a client, only show their company and select it
                        if (isClient()) {
                            $myId = $_SESSION['client_id'] ?? 0;
                            $stmtC = $db->prepare('SELECT id, company_name FROM clients WHERE id = ?');
                            $stmtC->execute([$myId]);
                            $cl = $stmtC->fetch();
                            if ($cl) {
                                echo '<option value="' . $cl['id'] . '" selected>' . sanitize($cl['company_name']) . '</option>';
                            } else {
                                echo '<option value="">— Select company —</option>';
                            }
                        } else {
                            $clients = $db->query('SELECT id, company_name FROM clients ORDER BY company_name')->fetchAll();
                            foreach ($clients as $cl): ?>
                                <option value="<?= $cl['id'] ?>" <?= (isset($data['company_id']) && $data['company_id']==$cl['id']) ? 'selected' : '' ?>><?= sanitize($cl['company_name']) ?></option>
                            <?php endforeach; }
                        ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Contact Person at HQC (Name)</label>
                <input type="text" name="hqc_contact_name" class="form-control"
                       value="<?= sanitize($data['hqc_contact_name'] ?? '') ?>" placeholder="Lead Auditor or Coordinator">
                <div class="form-hint">*Refers to the Lead Auditor or Coordinator</div>
            </div>
            <div class="form-group">
                <label class="form-label">HQC Contact — Email</label>
                <input type="email" name="hqc_contact_email" class="form-control"
                       value="<?= sanitize($data['hqc_contact_email'] ?? '') ?>" placeholder="email@hqc.com">
            </div>
            <div class="form-group">
                <label class="form-label">HQC Contact — Telephone</label>
                <input type="tel" name="hqc_contact_phone" class="form-control"
                       value="<?= sanitize($data['hqc_contact_phone'] ?? '') ?>" placeholder="+31 ...">
            </div>
            <div class="form-group">
                <label class="form-label">Country of the Company</label>
                <input type="text" name="company_country" class="form-control"
                       value="<?= sanitize($data['company_country'] ?? '') ?>" placeholder="Country">
            </div>
            <div class="form-group full-width">
                <label class="form-label">Manufacturing Site Address(es) for On-Site Assessment</label>
                <textarea name="manufacturing_address" class="form-control" rows="2"
                          placeholder="Full address(es)..."><?= sanitize($data['manufacturing_address'] ?? '') ?></textarea>
            </div>
            <!-- client_id is chosen above via select -->
        </div>

        <!-- Audit Type & Objectives -->
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" style="font-weight: 600; color: var(--primary-dark); font-size: 14px;">Audit Type</label>
                <div class="checkbox-group">
                    <?php
                    $auditTypes = [
                        'stage1_remote' => 'Stage 1 – Remote (Documentation Reviewing)',
                        'stage1_onsite' => 'Stage 1 – On-site (Documentation Reviewing)',
                        'stage2_onsite' => 'Stage 2 – On-site Audit',
                        'stage2_remote' => 'Stage 2 – Remote Audit',
                        'preaudit' => 'Pre-Audit – Activities',
                        'recertification' => 'Re-Certification',
                        'surveillance' => 'Surveillance',
                    ];
                    foreach ($auditTypes as $key => $label):
                        $checked = ($data["audit_type_$key"] ?? 0) ? 'checked' : '';
                    ?>
                    <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                        <input type="checkbox" name="audit_type_<?= $key ?>" <?= $checked ?>>
                        <span class="checkmark"></span>
                        <span class="checkbox-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                    <div class="form-group">
                        <label class="form-label">Others:</label>
                        <input type="text" name="audit_type_others" class="form-control"
                               value="<?= sanitize($data['audit_type_others'] ?? '') ?>" placeholder="Other audit type">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" style="font-weight: 600; color: var(--primary-dark); font-size: 14px;">Audit Objective</label>
                <div class="checkbox-group">
                    <?php
                    $objectives = [
                        'documentation' => 'Conformance Assessment Documentation',
                        'conformance' => 'Conformance Assessment',
                        'production' => 'Conformance Assessment Production Process',
                        'slaughtering' => 'Conformance Assessment Slaughtering Process',
                        'system_validation' => 'System Validation Process',
                        'animal_welfare' => 'Animal Welfare Control',
                        'ncr_implementation' => 'Implementation of previous NCR',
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
                    <div class="form-group">
                        <label class="form-label">Others:</label>
                        <input type="text" name="obj_others" class="form-control"
                               value="<?= sanitize($data['obj_others'] ?? '') ?>" placeholder="Other objective">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Part 1: Audit Teams -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-users"></i></div>
            <div><div class="card-title">Part 1: Audit Teams</div></div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid">
            <div>
                <label class="form-label" style="font-weight: 600; margin-bottom: 10px; display: block;">Halal Quality Control Team</label>
                <table class="dynamic-table">
                    <thead><tr><th>#</th><th>Name of Team Member</th><th>Position</th></tr></thead>
                    <tbody>
                        <?php
                        $hqcPositions = ['Lead Tech. Auditor', 'Shariah Auditor', '', '', '', ''];
                        for ($i = 0; $i < 6; $i++):
                            $member = $data['hqc_team'][$i] ?? [];
                        ?>
                        <tr>
                            <td style="width: 30px; text-align: center; color: var(--gray-400);"><?= $i+1 ?></td>
                            <td><input type="text" name="hqc_team_name[]" class="form-control"
                                       value="<?= sanitize($member['name'] ?? '') ?>" placeholder="Name"></td>
                            <td><input type="text" name="hqc_team_pos[]" class="form-control"
                                       value="<?= sanitize($member['position'] ?? $hqcPositions[$i]) ?>"
                                       placeholder="<?= $hqcPositions[$i] ?: 'Position' ?>"></td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
            <div>
                <label class="form-label" style="font-weight: 600; margin-bottom: 10px; display: block;">Representative(s) of the Company</label>
                <table class="dynamic-table">
                    <thead><tr><th>#</th><th>Name</th><th>Position</th></tr></thead>
                    <tbody>
                        <?php for ($i = 0; $i < 6; $i++):
                            $member = $data['company_team'][$i] ?? [];
                        ?>
                        <tr>
                            <td style="width: 30px; text-align: center; color: var(--gray-400);"><?= $i+1 ?></td>
                            <td><input type="text" name="company_team_name[]" class="form-control"
                                       value="<?= sanitize($member['name'] ?? '') ?>" placeholder="Name"></td>
                            <td><input type="text" name="company_team_pos[]" class="form-control"
                                       value="<?= sanitize($member['position'] ?? '') ?>" placeholder="Position"></td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Part 2: Audit Criteria -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-book"></i></div>
            <div><div class="card-title">Part 2: Audit Criteria</div></div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label" style="font-weight: 600;">Reference Halal Standard(s)</label>
                <div class="checkbox-group">
                    <?php
                    $standards = [
                        'gso2055' => 'GSO 2055-1',
                        'uaes2055' => 'UAE.S 2055-1',
                        'gso993' => 'GSO 993: 2015',
                        'uaes993' => 'UAE.S 993: 2022',
                        'smiic1' => 'SMIIC 1: 2019',
                        'ms1500' => 'MS 1500:2019',
                        'bpjph' => 'BPJPH Decree 23',
                    ];
                    foreach ($standards as $key => $label):
                        $checked = ($data["standard_$key"] ?? 0) ? 'checked' : '';
                    ?>
                    <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                        <input type="checkbox" name="standard_<?= $key ?>" <?= $checked ?>>
                        <span class="checkmark"></span>
                        <span class="checkbox-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                    <div class="form-group">
                        <label class="form-label">Other:</label>
                        <input type="text" name="standard_other" class="form-control"
                               value="<?= sanitize($data['standard_other'] ?? '') ?>" placeholder="Other standard">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" style="font-weight: 600;">Certification Category</label>
                <input type="text" name="certification_category" class="form-control mb-2"
                       value="<?= sanitize($data['certification_category'] ?? '') ?>" placeholder="See Category Index">
                <label class="form-label">Main Category:</label>
                <input type="text" name="main_category" class="form-control mb-2"
                       value="<?= sanitize($data['main_category'] ?? '') ?>" placeholder="Main category">
                <label class="form-label">Sub-category:</label>
                <input type="text" name="sub_category" class="form-control"
                       value="<?= sanitize($data['sub_category'] ?? '') ?>" placeholder="Sub-category">
            </div>
        </div>

        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label" style="font-weight: 600;">Sampling / Audit Technique(s)</label>
                <div class="checkbox-group">
                    <?php
                    $techniques = [
                        'documentation' => 'Documentation',
                        'records' => 'Records',
                        'traceability' => 'Traceability',
                        'witness' => 'Witness and Observing',
                        'interviewing' => 'Interviewing',
                        'sampling_lab' => 'Sampling for Laboratory Testing',
                    ];
                    foreach ($techniques as $key => $label):
                        $checked = ($data["tech_$key"] ?? 0) ? 'checked' : '';
                    ?>
                    <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                        <input type="checkbox" name="tech_<?= $key ?>" <?= $checked ?>>
                        <span class="checkmark"></span>
                        <span class="checkbox-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                    <div class="form-group">
                        <input type="text" name="tech_others" class="form-control"
                               value="<?= sanitize($data['tech_others'] ?? '') ?>" placeholder="Others...">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" style="font-weight: 600;">Risk(s) Involved</label>
                <div class="checkbox-group">
                    <?php
                    $risks = [
                        'hazardous' => 'Hazardous Materials',
                        'animals_onsite' => 'Animals On-Site',
                        'outbreaks' => 'Outbreaks or Pandemics',
                        'personal_presence' => 'Personal Presence',
                        'confidentiality' => 'Confidentiality and Information Security',
                    ];
                    foreach ($risks as $key => $label):
                        $checked = ($data["risk_$key"] ?? 0) ? 'checked' : '';
                    ?>
                    <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                        <input type="checkbox" name="risk_<?= $key ?>" <?= $checked ?>>
                        <span class="checkmark"></span>
                        <span class="checkbox-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                    <div class="form-group">
                        <input type="text" name="risk_others" class="form-control"
                               value="<?= sanitize($data['risk_others'] ?? '') ?>" placeholder="Others...">
                    </div>
                </div>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" style="font-weight: 600;">Food Safety Management System present at Company</label>
                <div class="checkbox-group">
                    <?php
                    $fsms = ['brc' => 'BRC', 'ifs' => 'IFS', 'fssc' => 'FSSC', 'iso' => 'ISO', 'tbd' => 'To be Determined'];
                    foreach ($fsms as $key => $label):
                        $checked = ($data["fsms_$key"] ?? 0) ? 'checked' : '';
                    ?>
                    <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                        <input type="checkbox" name="fsms_<?= $key ?>" <?= $checked ?>>
                        <span class="checkmark"></span>
                        <span class="checkbox-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                    <div class="form-group">
                        <input type="text" name="fsms_others" class="form-control"
                               value="<?= sanitize($data['fsms_others'] ?? '') ?>" placeholder="Others...">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" style="font-weight: 600;">Scope of Activities</label>
                <textarea name="scope_of_activities" class="form-control" rows="4"
                          placeholder="Describe scope..."><?= sanitize($data['scope_of_activities'] ?? '') ?></textarea>
                <label class="form-label mt-2" style="font-weight: 600;">Were there any Major Non-Conformances not Finalized based on Previous Audit?</label>
                <div class="radio-group mt-1">
                    <?php foreach (['yes' => 'Yes', 'no' => 'No', 'na' => 'Not Applicable'] as $val => $label):
                        $checked = ($data['major_ncr_previous'] ?? '') === $val ? 'checked' : '';
                    ?>
                    <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                        <input type="radio" name="major_ncr_previous" value="<?= $val ?>" <?= $checked ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <label class="form-label mt-2" style="font-weight: 600;">Reporting Language</label>
                <input type="text" name="reporting_language" class="form-control mt-1"
                       value="<?= sanitize($data['reporting_language'] ?? 'English') ?>" placeholder="e.g. English">
            </div>
        </div>
    </div>
</div>

<!-- Part 3: Audit Agenda -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-calendar-alt"></i></div>
            <div><div class="card-title">Part 3: Audit Agenda</div></div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Assessment Date 1</label>
                <input type="date" name="assessment_date1" class="form-control"
                       value="<?= sanitize($data['assessment_date1'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Assessment Date 2 (if any)</label>
                <input type="date" name="assessment_date2" class="form-control"
                       value="<?= sanitize($data['assessment_date2'] ?? '') ?>">
            </div>
        </div>
        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Agenda for Date 1 (Time / Activity / Phase / Subject)</label>
                <textarea name="agenda_date1" class="form-control" rows="5"
                          placeholder="e.g.&#10;09:00 - Opening Session&#10;10:00 - Documentation Review&#10;12:00 - Lunch Break&#10;13:00 - On-site Inspection&#10;16:00 - Closing Session"><?= sanitize($data['agenda_date1'] ?? '') ?></textarea>
                <div class="form-grid mt-2">
                    <div class="form-group">
                        <label class="form-label">Total Days (Date 1)</label>
                        <input type="number" name="total_days_date1" class="form-control" step="0.5" min="0"
                               value="<?= floatval($data['total_days_date1'] ?? 0) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total Hours (Date 1)</label>
                        <input type="number" name="total_hours_date1" class="form-control" step="0.5" min="0"
                               value="<?= floatval($data['total_hours_date1'] ?? 0) ?>">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Agenda for Date 2 (if any)</label>
                <textarea name="agenda_date2" class="form-control" rows="5"
                          placeholder="Agenda for second day..."><?= sanitize($data['agenda_date2'] ?? '') ?></textarea>
                <div class="form-grid mt-2">
                    <div class="form-group">
                        <label class="form-label">Total Days (Date 2)</label>
                        <input type="number" name="total_days_date2" class="form-control" step="0.5" min="0"
                               value="<?= floatval($data['total_days_date2'] ?? 0) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total Hours (Date 2)</label>
                        <input type="number" name="total_hours_date2" class="form-control" step="0.5" min="0"
                               value="<?= floatval($data['total_hours_date2'] ?? 0) ?>">
                    </div>
                </div>
            </div>
        </div>
        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <div>An Opening Session (presenting auditors and explaining the Audit Planning Form) is always included. A Closing Session (presenting findings, non-conformances, or rooms for improvements) is conducted at the end if time allows.</div>
        </div>
    </div>
</div>

<!-- Part 4: Quick Checklist -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-check-double"></i></div>
            <div>
                <div class="card-title">Part 4: Quick Checklist</div>
                <div class="card-subtitle">To be filled in by the Lead Auditor</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php
        $checklists = [
            ['key' => 'risk_classification', 'label' => '4.1 HQC Risk Classification', 'options' => ['critical' => 'Critical', 'high_risk' => 'High-Risk', 'low_medium' => 'Low to Medium', 'na' => 'Not Applicable']],
            ['key' => 'existing_customer', 'label' => '4.2 Existing HQC Customer', 'options' => ['yes' => 'Yes, Existing Customer', 'no' => 'No, New Customer']],
            ['key' => 'application_form_available', 'label' => '4.3 Application Form and Review', 'options' => ['available' => 'Available', 'not_available' => 'Not Available']],
            ['key' => 'contracting_completed', 'label' => '4.4 Contracting Arrangements', 'options' => ['completed' => 'Completed', 'not_completed' => 'Not Completed']],
            ['key' => 'halal_master_table', 'label' => '4.5 Halal Master Table (F0438)', 'options' => ['filled' => 'Filled in', 'not_filled' => 'Not Filled in', 'na' => 'Not Applicable']],
            ['key' => 'applicable_checklist', 'label' => '4.6 Applicable HQC Checklist', 'options' => ['filled' => 'Filled in', 'not_filled' => 'Not Filled in', 'na' => 'Not Applicable']],
        ];
        foreach ($checklists as $cl):
        ?>
        <div style="display: flex; align-items: center; gap: 16px; padding: 12px 0; border-bottom: 1px solid var(--gray-100);">
            <div style="min-width: 250px; font-size: 13.5px; font-weight: 500; color: var(--gray-700);"><?= $cl['label'] ?></div>
            <div class="radio-group" style="flex: 1;">
                <?php foreach ($cl['options'] as $val => $label):
                    $checked = ($data[$cl['key']] ?? '') === $val ? 'checked' : '';
                ?>
                <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                    <input type="radio" name="<?= $cl['key'] ?>" value="<?= $val ?>" <?= $checked ?>>
                    <span class="radio-dot"></span>
                    <span class="radio-label"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <div style="padding: 12px 0; border-bottom: 1px solid var(--gray-100);">
            <div style="font-size: 13.5px; font-weight: 500; color: var(--gray-700); margin-bottom: 10px;">4.7 Audit Time Reduction Factors (if applicable)</div>
            <div class="checkbox-grid">
                <?php
                $reductions = [
                    'a' => 'Class A — Existing Halal Certification / Training Certificates',
                    'b' => 'Class B — Established Halal Systems / Mechanism in Place',
                    'c' => 'Class C — Produces Exclusively Halal Products',
                    'd' => 'Class D — Complete Physical Separations of Halal Products',
                    'e' => 'Class E — Companies Previously Awarded Halal Certification without any Termination',
                ];
                foreach ($reductions as $key => $label):
                    $checked = ($data["reduction_class_$key"] ?? 0) ? 'checked' : '';
                ?>
                <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                    <input type="checkbox" name="reduction_class_<?= $key ?>" <?= $checked ?>>
                    <span class="checkmark"></span>
                    <span class="checkbox-label"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="padding: 12px 0; border-bottom: 1px solid var(--gray-100);">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div style="min-width: 250px; font-size: 13.5px; font-weight: 500; color: var(--gray-700);">4.8 Product Sampling Required</div>
                <div class="radio-group">
                    <?php foreach (['yes' => 'Yes [continue to 4.9]', 'no' => 'No', 'na' => 'Not Applicable'] as $val => $label):
                        $checked = ($data['sampling_required'] ?? '') === $val ? 'checked' : '';
                    ?>
                    <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                        <input type="radio" name="sampling_required" value="<?= $val ?>" <?= $checked ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-hint mt-1">Applicable to companies classified as Critical and possibly High-Risk.</div>
        </div>

        <div style="padding: 12px 0;">
            <div style="font-size: 13.5px; font-weight: 500; color: var(--gray-700); margin-bottom: 10px;">4.9 Products to be Sampled (only if 4.8 = Yes)</div>
            <div class="form-grid-3">
                <div class="form-group">
                    <label class="form-label">Product 1</label>
                    <input type="text" name="sampling_product1" class="form-control"
                           value="<?= sanitize($data['sampling_product1'] ?? '') ?>" placeholder="Product name">
                </div>
                <div class="form-group">
                    <label class="form-label">Product 2</label>
                    <input type="text" name="sampling_product2" class="form-control"
                           value="<?= sanitize($data['sampling_product2'] ?? '') ?>" placeholder="Product name">
                </div>
                <div class="form-group">
                    <label class="form-label">Product 3</label>
                    <input type="text" name="sampling_product3" class="form-control"
                           value="<?= sanitize($data['sampling_product3'] ?? '') ?>" placeholder="Product name">
                </div>
            </div>
        </div>

        <div class="form-group mt-3">
            <label class="form-label">Remarks or Comments</label>
            <textarea name="remarks" class="form-control" rows="3"
                      placeholder="Additional remarks..."><?= sanitize($data['remarks'] ?? '') ?></textarea>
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
            <i class="fas fa-paper-plane"></i> Submit Form
        </button>
        <?php if ($id): ?>
        <button type="button" onclick="window.print()" class="btn btn-print">
            <i class="fas fa-print"></i> Print
        </button>
        <?php endif; ?>
        <a href="<?= $B ?>/records/audits.php" class="btn btn-secondary" style="margin-left: auto;">
            <i class="fas fa-times"></i> Cancel
        </a>
    </div>
</div>

</form>

<?php if (!empty($_SESSION['print_after'])): ?>
<script>window.onload = function() { window.print(); }</script>
<?php unset($_SESSION['print_after']); endif; ?>

<script>
// Fallback: ensure checkbox items toggle correctly on this form
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.checkbox-item').forEach(function(item) {
        var input = item.querySelector('input[type="checkbox"]');
        if (!input) return;
        // set initial visual state
        item.classList.toggle('checked', input.checked);
        // click on label toggles checkbox
        item.addEventListener('click', function(e) {
            if (e.target === input) return;
            input.checked = !input.checked;
            item.classList.toggle('checked', input.checked);
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        // reflect programmatic changes
        input.addEventListener('change', function() {
            item.classList.toggle('checked', input.checked);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
