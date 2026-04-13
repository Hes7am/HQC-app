<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();
$id = intval($_GET['id'] ?? 0);
$data = [];

if ($id > 0) {
    $stmt = $db->prepare('SELECT * FROM application_forms WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch() ?: [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = $_POST;
    $action = $post['action'] ?? 'draft';

    $fields = [
        'company_name' => $post['company_name'] ?? '',
        'date_of_application' => $post['date_of_application'] ?? null,
        'customer_type' => $post['customer_type'] ?? 'new',
        'official_company_name' => $post['official_company_name'] ?? '',
        'business_reg_number' => $post['business_reg_number'] ?? '',
        'contact_person_name' => $post['contact_person_name'] ?? '',
        'contact_person_phone' => $post['contact_person_phone'] ?? '',
        'contact_person_email' => $post['contact_person_email'] ?? '',
        'finance_contact_name' => $post['finance_contact_name'] ?? '',
        'finance_contact_phone' => $post['finance_contact_phone'] ?? '',
        'finance_contact_email' => $post['finance_contact_email'] ?? '',
        'vat_number' => $post['vat_number'] ?? '',
        'address_street' => $post['address_street'] ?? '',
        'address_postal' => $post['address_postal'] ?? '',
        'address_city' => $post['address_city'] ?? '',
        'address_country' => $post['address_country'] ?? '',
        'sector_slaughtering' => isset($post['sector_slaughtering']) ? 1 : 0,
        'sector_meat_processing' => isset($post['sector_meat_processing']) ? 1 : 0,
        'sector_dairy' => isset($post['sector_dairy']) ? 1 : 0,
        'sector_ingredients' => isset($post['sector_ingredients']) ? 1 : 0,
        'sector_confectionery' => isset($post['sector_confectionery']) ? 1 : 0,
        'sector_beverages' => isset($post['sector_beverages']) ? 1 : 0,
        'sector_condiments' => isset($post['sector_condiments']) ? 1 : 0,
        'sector_chemicals' => isset($post['sector_chemicals']) ? 1 : 0,
        'sector_cosmetics' => isset($post['sector_cosmetics']) ? 1 : 0,
        'sector_animal_feed' => isset($post['sector_animal_feed']) ? 1 : 0,
        'sector_trading' => isset($post['sector_trading']) ? 1 : 0,
        'sector_service' => isset($post['sector_service']) ? 1 : 0,
        'sector_other' => isset($post['sector_other']) ? 1 : 0,
        'scope_of_activities' => $post['scope_of_activities'] ?? '',
        'ec_number' => $post['ec_number'] ?? '',
        'amount_products' => intval($post['amount_products'] ?? 0),
        'product_description' => $post['product_description'] ?? '',
        'production_volume' => $post['production_volume'] ?? '',
        'market_uae' => isset($post['market_uae']) ? 1 : 0,
        'market_saudi' => isset($post['market_saudi']) ? 1 : 0,
        'market_qatar' => isset($post['market_qatar']) ? 1 : 0,
        'market_indonesia' => isset($post['market_indonesia']) ? 1 : 0,
        'market_malaysia' => isset($post['market_malaysia']) ? 1 : 0,
        'market_singapore' => isset($post['market_singapore']) ? 1 : 0,
        'market_pakistan' => isset($post['market_pakistan']) ? 1 : 0,
        'market_turkiye' => isset($post['market_turkiye']) ? 1 : 0,
        'market_others' => $post['market_others'] ?? '',
        'preferred_language' => $post['preferred_language'] ?? '',
        'preferred_standard' => $post['preferred_standard'] ?? '',
        'previously_certified' => isset($post['previously_certified']) ? intval($post['previously_certified']) : null,
        'previously_certified_by' => $post['previously_certified_by'] ?? '',
        'currently_certified' => isset($post['currently_certified']) ? intval($post['currently_certified']) : null,
        'currently_certified_remarks' => $post['currently_certified_remarks'] ?? '',
        'outsource_production' => isset($post['outsource_production']) ? intval($post['outsource_production']) : null,
        'outsource_remarks' => $post['outsource_remarks'] ?? '',
        'pork_present' => isset($post['pork_present']) ? intval($post['pork_present']) : null,
        'pork_remarks' => $post['pork_remarks'] ?? '',
        'free_from_meat' => isset($post['free_from_meat']) ? intval($post['free_from_meat']) : null,
        'free_from_meat_remarks' => $post['free_from_meat_remarks'] ?? '',
        'alcohol_present' => isset($post['alcohol_present']) ? intval($post['alcohol_present']) : null,
        'alcohol_remarks' => $post['alcohol_remarks'] ?? '',
        'applicant_name' => $post['applicant_name'] ?? '',
        'applicant_position' => $post['applicant_position'] ?? '',
        'data_confidentiality_agreed' => isset($post['data_confidentiality_agreed']) ? 1 : 0,
        'application_commitment_agreed' => isset($post['application_commitment_agreed']) ? 1 : 0,
        'status' => $action === 'submit' ? 'submitted' : 'draft',
        'created_by' => $_SESSION['user_id'],
    ];

    // Only allow admins to set review-related fields — preserve existing values for others
    $reviewKeys = [
        'reviewer1_name','reviewer1_function','reviewer2_name','reviewer2_function',
        'review_date','review_result','determined_category','determined_standard',
        'risk_classification','clarification_remarks','applicable_scheme','review_commitment_agreed'
    ];
    if (isAdmin()) {
        $fields['reviewer1_name'] = $post['reviewer1_name'] ?? '';
        $fields['reviewer1_function'] = $post['reviewer1_function'] ?? '';
        $fields['reviewer2_name'] = $post['reviewer2_name'] ?? '';
        $fields['reviewer2_function'] = $post['reviewer2_function'] ?? '';
        $fields['review_date'] = $post['review_date'] ?? null;
        $fields['review_result'] = $post['review_result'] ?? null;
        $fields['determined_category'] = $post['determined_category'] ?? '';
        $fields['determined_standard'] = $post['determined_standard'] ?? '';
        $fields['risk_classification'] = $post['risk_classification'] ?? null;
        $fields['clarification_remarks'] = $post['clarification_remarks'] ?? '';
        $fields['applicable_scheme'] = $post['applicable_scheme'] ?? '';
        $fields['review_commitment_agreed'] = isset($post['review_commitment_agreed']) ? 1 : 0;
    } else {
        foreach ($reviewKeys as $k) {
            $fields[$k] = $data[$k] ?? null;
        }
    }

    if ($id > 0) {
        $setClauses = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($fields)));
        $fields['id'] = $id;
        $stmt = $db->prepare("UPDATE application_forms SET $setClauses WHERE id = :id");
        $stmt->execute($fields);
        setFlash('success', 'Application form updated successfully.');
    } else {
        $columns = implode(', ', array_keys($fields));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($fields)));
        $stmt = $db->prepare("INSERT INTO application_forms ($columns) VALUES ($placeholders)");
        $stmt->execute($fields);
        $newId = $db->lastInsertId();
        setFlash('success', 'Application form saved successfully.');

        if (!empty($_POST['print_after'])) {
            $_SESSION['print_after'] = 1;
            header("Location: " . BASE_URL . "/forms/application.php?id=$newId");
            exit;
        }
        header("Location: " . BASE_URL . "/forms/application.php?id=$newId");
        exit;
    }

    if (!empty($_POST['print_after'])) {
        $_SESSION['print_after'] = 1;
        header("Location: " . BASE_URL . "/forms/application.php?id=$id");
        exit;
    }
    header("Location: " . BASE_URL . "/forms/application.php?id=$id");
    exit;
}

$pageTitle = 'Application Form — F0422';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/records/applications.php">Applications</a> / New Application';
if (empty($EMBEDDED_FORM)) {
    include '../includes/header.php';
}
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon"><i class="fas fa-file-alt"></i></div>
            <div>
                <div class="page-title">Application Form</div>
                <div class="page-subtitle">Halal Certification Application — <?= $id ? 'Edit #' . $id : 'New Form' ?></div>
                <span class="form-badge"><i class="fas fa-tag"></i> Form Code: F0422 | Version 10.0</span>
            </div>
        </div>
        <div class="page-actions">
            <?php if ($id): ?>
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> Print Form
            </button>
            <?php endif; ?>
            <a href="<?= $B ?>/records/applications.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<!-- Print Header (only visible when printing) -->
<div class="print-header">
    <div>
        <div class="print-logo-text">Halal Quality Control</div>
        <div style="font-size: 14px; color: #666;">Application Form</div>
    </div>
    <div class="print-form-info">
        <div><strong>Form Code:</strong> F0422</div>
        <div><strong>Version:</strong> 10.0</div>
        <div><strong>Date:</strong> <?= date('d.m.Y') ?></div>
    </div>
</div>

<?php
// Determine the correct form action: portal submissions go to portal handler, admin submissions stay in forms/
$formAction = !empty($EMBEDDED_FORM)
    ? BASE_URL . '/portal/application.php'
    : BASE_URL . '/forms/application.php' . ($id ? '?id=' . $id : '');
?>
<form method="POST" action="<?= $formAction ?>" data-validate>

<!-- Section 1: General Information -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-building"></i></div>
            <div>
                <div class="card-title">Section 1: General Information of the Company</div>
                <div class="card-subtitle">Algemene informatie over het Bedrijf</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Company Name <span class="required">*</span></label>
                <input type="text" name="company_name" class="form-control" required
                       value="<?= sanitize($data['company_name'] ?? '') ?>" placeholder="Company name">
            </div>
            <div class="form-group">
                <label class="form-label">Date of Application</label>
                <input type="date" name="date_of_application" class="form-control" data-today
                       value="<?= sanitize($data['date_of_application'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="form-group full-width">
                <label class="form-label">Customer Type</label>
                <div class="radio-group">
                    <label class="radio-item <?= ($data['customer_type'] ?? 'new') === 'new' ? 'checked' : '' ?>">
                        <input type="radio" name="customer_type" value="new" <?= ($data['customer_type'] ?? 'new') === 'new' ? 'checked' : '' ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label"><i class="fas fa-user-plus" style="color: var(--primary);"></i> New Customer</span>
                    </label>
                    <label class="radio-item <?= ($data['customer_type'] ?? '') === 'existing' ? 'checked' : '' ?>">
                        <input type="radio" name="customer_type" value="existing" <?= ($data['customer_type'] ?? '') === 'existing' ? 'checked' : '' ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label"><i class="fas fa-user-check" style="color: var(--gold);"></i> Existing Customer</span>
                    </label>
                </div>
                <div class="form-hint">If Existing, Section 3 may be skipped. Existing customers might be requested to refill after 5 years.</div>
            </div>
        </div>

        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Official Company Name (as per Legal Registration)</label>
                <input type="text" name="official_company_name" class="form-control"
                       value="<?= sanitize($data['official_company_name'] ?? '') ?>" placeholder="Official registered name">
            </div>
            <div class="form-group">
                <label class="form-label">Business Registration Number (KvK)</label>
                <input type="text" name="business_reg_number" class="form-control"
                       value="<?= sanitize($data['business_reg_number'] ?? '') ?>" placeholder="Registration number">
            </div>
            <div class="form-group">
                <label class="form-label">VAT / Tax Number (BTW)</label>
                <input type="text" name="vat_number" class="form-control"
                       value="<?= sanitize($data['vat_number'] ?? '') ?>" placeholder="VAT number">
            </div>
        </div>

        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">General Contact Person — Name</label>
                <input type="text" name="contact_person_name" class="form-control"
                       value="<?= sanitize($data['contact_person_name'] ?? '') ?>" placeholder="Full name">
            </div>
            <div class="form-group">
                <label class="form-label">General Contact — Telephone</label>
                <input type="tel" name="contact_person_phone" class="form-control"
                       value="<?= sanitize($data['contact_person_phone'] ?? '') ?>" placeholder="+31 ...">
            </div>
            <div class="form-group">
                <label class="form-label">General Contact — Email</label>
                <input type="email" name="contact_person_email" class="form-control"
                       value="<?= sanitize($data['contact_person_email'] ?? '') ?>" placeholder="email@company.com">
            </div>
            <div class="form-group">
                <label class="form-label">Finance Contact Person — Name</label>
                <input type="text" name="finance_contact_name" class="form-control"
                       value="<?= sanitize($data['finance_contact_name'] ?? '') ?>" placeholder="Full name">
            </div>
            <div class="form-group">
                <label class="form-label">Finance Contact — Telephone</label>
                <input type="tel" name="finance_contact_phone" class="form-control"
                       value="<?= sanitize($data['finance_contact_phone'] ?? '') ?>" placeholder="+31 ...">
            </div>
            <div class="form-group">
                <label class="form-label">Finance Contact — Email</label>
                <input type="email" name="finance_contact_email" class="form-control"
                       value="<?= sanitize($data['finance_contact_email'] ?? '') ?>" placeholder="finance@company.com">
            </div>
        </div>

        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Street Address</label>
                <input type="text" name="address_street" class="form-control"
                       value="<?= sanitize($data['address_street'] ?? '') ?>" placeholder="Street and number">
            </div>
            <div class="form-group">
                <label class="form-label">Postal Code / PO Box</label>
                <input type="text" name="address_postal" class="form-control"
                       value="<?= sanitize($data['address_postal'] ?? '') ?>" placeholder="Postal code">
            </div>
            <div class="form-group">
                <label class="form-label">City</label>
                <input type="text" name="address_city" class="form-control"
                       value="<?= sanitize($data['address_city'] ?? '') ?>" placeholder="City">
            </div>
            <div class="form-group">
                <label class="form-label">Country</label>
                <input type="text" name="address_country" class="form-control"
                       value="<?= sanitize($data['address_country'] ?? '') ?>" placeholder="Country">
            </div>
        </div>

        <div class="form-group mb-3">
            <label class="form-label">Applicable Sector (select all that apply)</label>
            <div class="checkbox-grid">
                <?php
                $sectors = [
                    'slaughtering' => 'Slaughtering',
                    'meat_processing' => 'Meat Processing',
                    'dairy' => 'Dairy',
                    'ingredients' => 'Ingredients',
                    'confectionery' => 'Confectionery',
                    'beverages' => 'Beverages',
                    'condiments' => 'Condiments',
                    'chemicals' => '(Synthetic) Chemicals',
                    'cosmetics' => 'Cosmetics',
                    'animal_feed' => 'Animal Feed',
                    'trading' => 'Trading or Private Labeling',
                    'service' => 'Service Provider [non-manufacturing]',
                    'other' => 'Other',
                ];
                foreach ($sectors as $key => $label):
                    $checked = ($data["sector_$key"] ?? 0) ? 'checked' : '';
                ?>
                <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                    <input type="checkbox" name="sector_<?= $key ?>" <?= $checked ?>>
                    <span class="checkmark"></span>
                    <span class="checkbox-label"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Scope of Activities</label>
                <textarea name="scope_of_activities" class="form-control" rows="3"
                          placeholder="Describe the scope of production activities..."><?= sanitize($data['scope_of_activities'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Brief Product/Service Description</label>
                <textarea name="product_description" class="form-control" rows="3"
                          placeholder="Describe your products or services..."><?= sanitize($data['product_description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">EG / EC Number (if applicable)</label>
                <input type="text" name="ec_number" class="form-control"
                       value="<?= sanitize($data['ec_number'] ?? '') ?>" placeholder="EC number">
            </div>
            <div class="form-group">
                <label class="form-label">Amount of Products for Halal Certification</label>
                <input type="number" name="amount_products" class="form-control" min="0"
                       value="<?= intval($data['amount_products'] ?? 0) ?>" placeholder="Number of products">
            </div>
            <div class="form-group">
                <label class="form-label">Estimated Halal Production Volume per Year</label>
                <input type="text" name="production_volume" class="form-control"
                       value="<?= sanitize($data['production_volume'] ?? '') ?>" placeholder="e.g. 50,000 kg/year">
            </div>
        </div>

        <div class="form-group mt-3">
            <label class="form-label">Market Destination(s)</label>
            <div class="checkbox-grid">
                <?php
                $markets = [
                    'uae' => 'United Arab Emirates',
                    'saudi' => 'Saudi Arabia',
                    'qatar' => 'Qatar',
                    'indonesia' => 'Indonesia',
                    'malaysia' => 'Malaysia',
                    'singapore' => 'Singapore',
                    'pakistan' => 'Pakistan',
                    'turkiye' => 'Türkiye',
                ];
                foreach ($markets as $key => $label):
                    $checked = ($data["market_$key"] ?? 0) ? 'checked' : '';
                ?>
                <label class="checkbox-item <?= $checked ? 'checked' : '' ?>">
                    <input type="checkbox" name="market_<?= $key ?>" <?= $checked ?>>
                    <span class="checkmark"></span>
                    <span class="checkbox-label"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <div class="form-group mt-2">
                <label class="form-label">Other Market(s)</label>
                <input type="text" name="market_others" class="form-control"
                       value="<?= sanitize($data['market_others'] ?? '') ?>" placeholder="Other destinations...">
            </div>
        </div>
    </div>
</div>

<!-- Section 2: Preferences -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-sliders-h"></i></div>
            <div>
                <div class="card-title">Section 2: Preferences</div>
                <div class="card-subtitle">Voorkeuren</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Preferred Language during Audits</label>
                <input type="text" name="preferred_language" class="form-control"
                       value="<?= sanitize($data['preferred_language'] ?? '') ?>" placeholder="e.g. English, Dutch">
            </div>
            <div class="form-group">
                <label class="form-label">Preferred Reference Halal Standard</label>
                <div class="radio-group" style="flex-direction: column; gap: 6px;">
                    <?php
                    $standards = [
                        'SMIIC 1: 2019' => 'SMIIC 1: 2019 [Turkiye and OIC]',
                        'GSO Standard' => 'GSO Standard [Gulf Region]',
                        'UAE.S Standard' => 'UAE.S Standard [UAE]',
                        'SNI/BPJPH Standard' => 'SNI/BPJPH Standard [Indonesia]',
                        'MS Standard' => 'MS Standard [Malaysia]',
                        'Unknown' => 'Unknown / Onbekend',
                    ];
                    foreach ($standards as $val => $label):
                        $checked = ($data['preferred_standard'] ?? '') === $val ? 'checked' : '';
                    ?>
                    <label class="radio-item <?= $checked ? 'checked' : '' ?>" style="border-radius: 8px;">
                        <input type="radio" name="preferred_standard" value="<?= $val ?>" <?= $checked ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Section 3: Other Information -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-info-circle"></i></div>
            <div>
                <div class="card-title">Section 3: Other Information</div>
                <div class="card-subtitle">Overige Informatie (waar van toepassing)</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php
        $yesNoFields = [
            ['key' => 'previously_certified', 'label' => 'Has your Company previously been awarded Halal Certification?', 'remark' => 'previously_certified_by', 'remark_label' => 'If Yes, by whom:'],
            ['key' => 'currently_certified', 'label' => 'Is your Company currently Halal Certified?', 'remark' => 'currently_certified_remarks', 'remark_label' => 'Remarks:'],
            ['key' => 'outsource_production', 'label' => 'Does the Company Outsource Production Activities to Third Parties (Toll Manufacturers)?', 'remark' => 'outsource_remarks', 'remark_label' => 'Remarks:'],
            ['key' => 'pork_present', 'label' => 'Are there any pork or pork derivatives present within the Company?', 'remark' => 'pork_remarks', 'remark_label' => 'Remarks:'],
            ['key' => 'free_from_meat', 'label' => 'Is the Company free from any type of meats or animal derivatives?', 'remark' => 'free_from_meat_remarks', 'remark_label' => 'Remarks:'],
            ['key' => 'alcohol_present', 'label' => 'Is any amount of Alcohol present in any of your Products?', 'remark' => 'alcohol_remarks', 'remark_label' => 'Remarks:'],
        ];
        foreach ($yesNoFields as $field):
        ?>
        <div class="form-section" style="border: 1px solid var(--gray-200); border-radius: 10px; padding: 16px; margin-bottom: 16px;">
            <div class="form-group">
                <label class="form-label" style="font-weight: 600; color: var(--gray-800);"><?= $field['label'] ?></label>
                <div class="radio-group mt-1">
                    <label class="radio-item <?= ($data[$field['key']] ?? null) == 1 ? 'checked' : '' ?>">
                        <input type="radio" name="<?= $field['key'] ?>" value="1" <?= ($data[$field['key']] ?? null) == 1 ? 'checked' : '' ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label" style="color: var(--success); font-weight: 500;">Yes</span>
                    </label>
                    <label class="radio-item <?= ($data[$field['key']] ?? null) == 0 ? 'checked' : '' ?>">
                        <input type="radio" name="<?= $field['key'] ?>" value="0" <?= ($data[$field['key']] ?? null) == 0 ? 'checked' : '' ?>>
                        <span class="radio-dot"></span>
                        <span class="radio-label" style="color: var(--danger); font-weight: 500;">No</span>
                    </label>
                </div>
            </div>
            <div class="form-group mt-2">
                <label class="form-label"><?= $field['remark_label'] ?></label>
                <input type="text" name="<?= $field['remark'] ?>" class="form-control"
                       value="<?= sanitize($data[$field['remark']] ?? '') ?>" placeholder="Enter details...">
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Section 4: Approval -->
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-signature"></i></div>
            <div>
                <div class="card-title">Section 4: Approval of the Contact Person</div>
                <div class="card-subtitle">To be filled in by the applicant</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Name and Surname</label>
                <input type="text" name="applicant_name" class="form-control"
                       value="<?= sanitize($data['applicant_name'] ?? '') ?>" placeholder="Full name">
            </div>
            <div class="form-group">
                <label class="form-label">Position / Function / Title</label>
                <input type="text" name="applicant_position" class="form-control"
                       value="<?= sanitize($data['applicant_position'] ?? '') ?>" placeholder="Your position">
            </div>
        </div>

        <div class="form-grid">
            <div class="commitment-box">
                <div class="commitment-title"><i class="fas fa-shield-alt"></i> Data Confidentiality Commitment</div>
                <p>All the above information is confidential and will be used as such and only for the official purpose of applying a request for Halal Certification through Halal Quality Control.</p>
                <label class="checkbox-item mt-2 <?= ($data['data_confidentiality_agreed'] ?? 0) ? 'checked' : '' ?>">
                    <input type="checkbox" name="data_confidentiality_agreed" value="1" <?= ($data['data_confidentiality_agreed'] ?? 0) ? 'checked' : '' ?>>
                    <span class="checkmark"></span>
                    <span class="checkbox-label"><strong>I agree to the Data Confidentiality Commitment</strong></span>
                </label>
            </div>
            <div class="commitment-box">
                <div class="commitment-title"><i class="fas fa-file-signature"></i> Application Form Commitment</div>
                <p>By providing this Application Form, I have read and made sure that the information provided is true and to the best of my knowledge. I agree that the service provider may request additional documentation if information is missing or unclear.</p>
                <label class="checkbox-item mt-2 <?= ($data['application_commitment_agreed'] ?? 0) ? 'checked' : '' ?>">
                    <input type="checkbox" name="application_commitment_agreed" value="1" <?= ($data['application_commitment_agreed'] ?? 0) ? 'checked' : '' ?>>
                    <span class="checkmark"></span>
                    <span class="checkbox-label"><strong>I agree to the Application Form Commitment</strong></span>
                </label>
            </div>
        </div>
    </div>
</div>

<!-- Section 5: Application Review (HQC Staff Only) -->
<?php if (isAdmin()): ?>
<div class="card form-section">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon" style="background: var(--gold);"><i class="fas fa-search"></i></div>
            <div>
                <div class="card-title">Section 5 & 6: Application Review</div>
                <div class="card-subtitle">To be filled in by HQC staff only</div>
            </div>
        </div>
        <span class="badge badge-gold"><i class="fas fa-lock"></i> HQC Staff Only</span>
    </div>
    <div class="card-body">
        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Name of Reviewer 1</label>
                <input type="text" name="reviewer1_name" class="form-control"
                       value="<?= sanitize($data['reviewer1_name'] ?? '') ?>" placeholder="Reviewer name">
            </div>
            <div class="form-group">
                <label class="form-label">Function/Position (Reviewer 1)</label>
                <input type="text" name="reviewer1_function" class="form-control"
                       value="<?= sanitize($data['reviewer1_function'] ?? '') ?>" placeholder="Function">
            </div>
            <div class="form-group">
                <label class="form-label">Name of Reviewer 2 (if any)</label>
                <input type="text" name="reviewer2_name" class="form-control"
                       value="<?= sanitize($data['reviewer2_name'] ?? '') ?>" placeholder="Reviewer name">
            </div>
            <div class="form-group">
                <label class="form-label">Function/Position (Reviewer 2)</label>
                <input type="text" name="reviewer2_function" class="form-control"
                       value="<?= sanitize($data['reviewer2_function'] ?? '') ?>" placeholder="Function">
            </div>
            <div class="form-group">
                <label class="form-label">Date of Review</label>
                <input type="date" name="review_date" class="form-control"
                       value="<?= sanitize($data['review_date'] ?? '') ?>">
            </div>
        </div>

        <div class="form-group mb-3">
            <label class="form-label">Review Result</label>
            <div class="radio-group">
                <?php
                $results = ['accepted' => 'Application is Accepted', 'dismissed' => 'Application is Dismissed', 'clarification_needed' => 'Needs Further Clarification'];
                foreach ($results as $val => $label):
                    $checked = ($data['review_result'] ?? '') === $val ? 'checked' : '';
                ?>
                <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                    <input type="radio" name="review_result" value="<?= $val ?>" <?= $checked ?>>
                    <span class="radio-dot"></span>
                    <span class="radio-label"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-grid mb-3">
            <div class="form-group">
                <label class="form-label">Determined Certification Category</label>
                <input type="text" name="determined_category" class="form-control"
                       value="<?= sanitize($data['determined_category'] ?? '') ?>" placeholder="e.g. CI, CII, K...">
            </div>
            <div class="form-group">
                <label class="form-label">Determined Reference Halal Standard</label>
                <input type="text" name="determined_standard" class="form-control"
                       value="<?= sanitize($data['determined_standard'] ?? '') ?>" placeholder="e.g. SMIIC 1:2019">
            </div>
        </div>

        <div class="form-group mb-3">
            <label class="form-label">Determined Risk Classification</label>
            <div class="radio-group">
                <?php
                $risks = ['critical' => 'Critical', 'high_risk' => 'High Risk', 'low_medium' => 'Low to Medium Risk'];
                foreach ($risks as $val => $label):
                    $checked = ($data['risk_classification'] ?? '') === $val ? 'checked' : '';
                ?>
                <label class="radio-item <?= $checked ? 'checked' : '' ?>">
                    <input type="radio" name="risk_classification" value="<?= $val ?>" <?= $checked ?>>
                    <span class="radio-dot"></span>
                    <span class="radio-label"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-group mb-3">
            <label class="form-label">Clarification or Remarks</label>
            <textarea name="clarification_remarks" class="form-control" rows="3"
                      placeholder="If the application needs further clarification..."><?= sanitize($data['clarification_remarks'] ?? '') ?></textarea>
        </div>

        <div class="form-group mb-3">
            <label class="form-label">Applicable HQC Scheme</label>
            <div class="radio-group" style="flex-direction: column; gap: 6px;">
                <?php
                $schemes = [
                    'HQC Halal Assurance Program' => 'HQC Halal Assurance Program',
                    'HQC Halal Service Provider Scheme' => 'HQC Halal Service Provider Scheme',
                    'HQC Halal Animal Slaughtering and Awareness Scheme' => 'HQC Halal Animal Slaughtering and Awareness Scheme',
                ];
                foreach ($schemes as $val => $label):
                    $checked = ($data['applicable_scheme'] ?? '') === $val ? 'checked' : '';
                ?>
                <label class="radio-item <?= $checked ? 'checked' : '' ?>" style="border-radius: 8px;">
                    <input type="radio" name="applicable_scheme" value="<?= $val ?>" <?= $checked ?>>
                    <span class="radio-dot"></span>
                    <span class="radio-label"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="commitment-box">
            <div class="commitment-title"><i class="fas fa-check-circle"></i> Application Review Commitment</div>
            <p>By providing this Application Review, I have read and made sure that the information provided is true and to the best of my knowledge. All information is confidential and will be used only for the official purpose of Halal Certification.</p>
            <label class="checkbox-item mt-2 <?= ($data['review_commitment_agreed'] ?? 0) ? 'checked' : '' ?>">
                <input type="checkbox" name="review_commitment_agreed" value="1" <?= ($data['review_commitment_agreed'] ?? 0) ? 'checked' : '' ?>>
                <span class="checkmark"></span>
                <span class="checkbox-label"><strong>I agree to the Application Review Commitment</strong></span>
            </label>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Form Actions -->
<div class="card">
    <div class="card-body" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
        <button type="submit" name="action" value="draft" class="btn btn-secondary" onclick="document.getElementsByName('print_after')[0].value=''">
            <i class="fas fa-save"></i> Save as Draft
        </button>
        <button type="submit" name="action" value="submit" class="btn btn-primary" onclick="document.getElementsByName('print_after')[0].value=''">
            <i class="fas fa-paper-plane"></i> Submit Form
        </button>
        <?php if ($id && empty($EMBEDDED_FORM)): ?>
        <button type="submit" name="action" value="draft" formaction="<?= BASE_URL ?>/forms/application.php?id=<?= $id ?>" onclick="document.querySelector('[name=print_after]').value='1'" class="btn btn-print">
            <i class="fas fa-print"></i> Save & Print
        </button>
        <?php endif; ?>
        <input type="hidden" name="print_after" value="">
        <?php if (empty($EMBEDDED_FORM)): ?>
        <a href="<?= $B ?>/records/applications.php" class="btn btn-secondary" style="margin-left: auto;">
            <i class="fas fa-times"></i> Cancel
        </a>
        <?php else: ?>
        <a href="<?= BASE_URL ?>/portal/index.php" class="btn btn-secondary" style="margin-left: auto;">
            <i class="fas fa-times"></i> Cancel
        </a>
        <?php endif; ?>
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
            // If the actual native input was clicked, allow default behavior
            if (e.target === input) return;
            // Prevent double-toggle: stop native label click default
            e.preventDefault();
            if (input.type === 'checkbox') {
                input.checked = !input.checked;
            } else if (input.type === 'radio') {
                // radios: set checked and ensure other radios in the same name are updated by browser
                input.checked = true;
            }
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
});
</script>

<?php
if (empty($EMBEDDED_FORM)) {
    include '../includes/footer.php';
}
?>
