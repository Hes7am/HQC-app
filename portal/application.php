<?php
// Client-facing application form — reuse admin `forms/application.php` fields and storage
require_once __DIR__ . '/../includes/config.php';
requireClientLogin();
$currentUser = getCurrentUser();
$db = getDB();

$clientId = $_SESSION['client_id'] ?? null;
$data = [];
if ($clientId) {
    $stmt = $db->prepare('SELECT * FROM application_forms WHERE client_id = ? ORDER BY created_at DESC LIMIT 1');
    $stmt->execute([$clientId]);
    $data = $stmt->fetch() ?: [];
}

// Handle submission (same field mapping as admin form)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = $_POST;
    $action = $post['action'] ?? 'draft';

    $companyName = $post['company_name'] ?? '';

    $fields = [
        'company_name' => $companyName,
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
        'client_id' => $clientId,
    ];

    $wasAlreadySubmitted = !empty($data['id']) && ($data['status'] ?? '') === 'submitted';

    // if existing record, update; else insert
    if (!empty($data['id'])) {
        $appId = $data['id'];
        // Build SET clauses excluding 'id' to avoid duplicate parameter
        $updateFields = array_filter($fields, fn($k) => $k !== 'id', ARRAY_FILTER_USE_KEY);
        $setClauses = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($updateFields)));
        $updateFields['id'] = $appId;
        $stmt = $db->prepare("UPDATE application_forms SET $setClauses WHERE id = :id");
        $stmt->execute($updateFields);
        if ($action === 'submit') {
            setFlash('success', 'Application form submitted successfully! The HQC team has been notified and will review your application.');
        } else {
            setFlash('success', 'Application form saved as draft.');
        }
    } else {
        $columns = implode(', ', array_keys($fields));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($fields)));
        $stmt = $db->prepare("INSERT INTO application_forms ($columns) VALUES ($placeholders)");
        $stmt->execute($fields);
        $appId = $db->lastInsertId();
        if ($action === 'submit') {
            setFlash('success', 'Application form submitted successfully! The HQC team has been notified and will review your application.');
        } else {
            setFlash('success', 'Application form saved as draft.');
        }
    }

    // Send notifications ONLY when action is 'submit' and it was not already submitted before
    if ($action === 'submit' && !$wasAlreadySubmitted) {
        $displayName = !empty($companyName) ? $companyName : ($currentUser['full_name'] ?? 'A client');
        $notifTitle = 'New Application Submitted';
        $notifMessage = $displayName . ' has submitted a Halal Certification application form and is awaiting review.';

        // Notify all admins
        createNotification('new_application', $notifTitle, $notifMessage, $appId, 'application', 'admin');

        // Notify all auditors
        createNotification('new_application', $notifTitle, $notifMessage, $appId, 'application', 'auditor');
    }

    if ($action === 'submit') {
        header('Location: ' . BASE_URL . '/portal/application.php');
        exit;
    }

    // For draft save, reload the page with updated data
    header('Location: ' . BASE_URL . '/portal/application.php');
    exit;
}

$a = $data;
$isSubmitted = ($a && ($a['status'] ?? '') === 'submitted');
?>

<?php
$lang = getCurrentLang();
$pageTitle = $lang==='nl'?'Aanvraagformulier (F0422)':($lang==='ar'?'نموذج الطلب (F0422)':'Application Form (F0422)');
require_once __DIR__ . '/includes/header.php';
?>

<?php
// Show submitted status banner if already submitted
if ($isSubmitted):
?>
<div style="background: linear-gradient(135deg, #d1fae5, #a7f3d0); border: 1px solid #6ee7b7; border-radius: 12px; padding: 20px 24px; margin-bottom: 24px; display: flex; align-items: center; gap: 16px;">
    <div style="width: 48px; height: 48px; background: #10b981; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
        <i class="fas fa-check" style="color: white; font-size: 20px;"></i>
    </div>
    <div>
        <div style="font-size: 16px; font-weight: 700; color: #065f46;"><?= $lang==='nl'?'Aanvraag Ingediend':($lang==='ar'?'تم تقديم الطلب':'Application Submitted') ?></div>
        <div style="font-size: 13px; color: #047857; margin-top: 4px;"><?= $lang==='nl'?'Uw aanvraag is ingediend en het HQC-team is op de hoogte gesteld. Zij zullen uw aanvraag beoordelen en binnenkort contact met u opnemen.':($lang==='ar'?'تم تقديم طلبك وتم إخطار فريق HQC. سيراجعون طلبك ويتصلون بك قريبًا.':'Your application has been submitted and the HQC team has been notified. They will review your application and contact you shortly.') ?></div>
    </div>
</div>
<?php endif; ?>

<?php $EMBEDDED_FORM = true; include __DIR__ . '/../forms/application.php'; // reuse the full form HTML from admin side (renders the form and uses $data) ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
