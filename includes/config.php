<?php
// HQC Website Configuration
define('DB_HOST', 'localhost');    // Your MySQL host (usually localhost)
define('DB_NAME', 'halal');         // Your database name
define('DB_USER', 'root');          // Your MySQL username (root for XAMPP/WAMP/local)
define('DB_PASS', '');              // Your MySQL password (empty for default XAMPP/WAMP)
define('SITE_NAME', 'Halal Quality Control');

// Inactivity timeout (seconds) - users will be logged out after this period of inactivity
if (!defined('INACTIVITY_TIMEOUT')) define('INACTIVITY_TIMEOUT', 1800); // 30 minutes

// Auto-detect base URL - works whether installed at root or in a subfolder
$_base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
// Walk up to find the halal root (where index.php lives)
if (!defined('BASE_URL')) {
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    // Find the halal installation root by looking for known subdirs
    $knownDirs = ['/clients', '/certificates', '/forms', '/workflow', '/standards', '/records', '/includes', '/assets', '/admin', '/print', '/invoices', '/complaints', '/portal', '/portal/includes'];
    $base = dirname($scriptPath);
    foreach ($knownDirs as $dir) {
        if (substr($base, -strlen($dir)) === $dir) {
            $base = dirname($base);
            break;
        }
    }
    define('BASE_URL', rtrim($base, '/'));
}
define('SITE_URL', BASE_URL);
// Shortcut variable for use in HTML templates
$B = BASE_URL;
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Database connection
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    // Check inactivity timeout
    if (defined('INACTIVITY_TIMEOUT') && isset($_SESSION['last_activity'])) {
        $inactive = time() - $_SESSION['last_activity'];
        if ($inactive > INACTIVITY_TIMEOUT) {
            session_unset();
            session_destroy();
            header('Location: ' . BASE_URL . '/login.php?timeout=1');
            exit;
        }
    }
    // Update last activity timestamp
    $_SESSION['last_activity'] = time();
    // Redirect client users to portal
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'client') {
        $currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
        if (strpos($currentScript, '/portal/') === false) {
            header('Location: ' . BASE_URL . '/portal/index.php');
            exit;
        }
    }
}
function requireAdminOrAuditor() {
    requireLogin();
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','auditor','staff'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}
function requireAdmin() {
    requireLogin();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
function requireClientLogin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'client') {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}
function isClient() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'client';
}
function isAdminOrAuditor() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin','auditor','staff']);
}
function createNotification($type, $title, $message, $relatedId = null, $relatedType = null, $forRole = 'admin', $forUserId = null) {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO notifications (type, title, message, related_id, related_type, for_role, for_user_id) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$type, $title, $message, $relatedId, $relatedType, $forRole, $forUserId]);
    } catch (Exception $e) { /* silent fail */ }
}
function getUnreadNotifications($userId = null, $role = null) {
    try {
        $db = getDB();
        $userId = $userId ?? ($_SESSION['user_id'] ?? 0);
        $role = $role ?? ($_SESSION['role'] ?? 'staff');
        $stmt = $db->prepare("SELECT * FROM notifications WHERE is_read = 0 AND (for_user_id = ? OR (for_user_id IS NULL AND (for_role = ? OR for_role = 'all'))) ORDER BY created_at DESC LIMIT 20");
        $stmt->execute([$userId, $role]);
        return $stmt->fetchAll();
    } catch (Exception $e) { return []; }
}
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) return null;
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
function generateCustomerCode($countryCode = 'NL') {
    $db = getDB();
    $year = date('Y');
    $countryCode = strtoupper(preg_replace('/[^A-Z]/', '', $countryCode)) ?: 'NL';
    $db->beginTransaction();
    try {
        $stmt = $db->prepare("INSERT INTO customer_code_sequence (year, country_code, last_sequence) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE last_sequence = last_sequence + 1");
        $stmt->execute([$year, $countryCode]);
        $stmt = $db->prepare("SELECT last_sequence FROM customer_code_sequence WHERE year = ? AND country_code = ?");
        $stmt->execute([$year, $countryCode]);
        $seq = $stmt->fetchColumn();
        $db->commit();
        return 'HQC-' . $countryCode . '-' . $year . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    } catch (Exception $e) {
        $db->rollBack();
        return 'HQC-' . $countryCode . '-' . $year . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
}
function generateRef($prefix) {
    return $prefix . '-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}
function sanitize($input) {
    return htmlspecialchars(trim($input ?? ''), ENT_QUOTES, 'UTF-8');
}
function getCurrentLang() {
    return $_SESSION['lang'] ?? 'en';
}
function t($key, $lang = null) {
    if ($lang === null) $lang = getCurrentLang();
    $translations = getTranslations();
    return $translations[$lang][$key] ?? $translations['en'][$key] ?? $key;
}
function getTranslations() {
    return [
        'en' => [
            // General
            'welcome_back' => 'Welcome', 'quick_create' => 'Quick Create', 'start_new_form' => 'Start a new form',
            'certification_process' => 'Certification Process', 'view_all' => 'View All',
            'recent_activity' => 'Recent Activity', 'recent_activity_desc' => 'Latest forms and documents',
            'step_application' => 'Application & Intake', 'dmc_decision' => 'DMC Decision',
            'cert_issuance' => 'Certificate Issuance', 'halal_certificate' => 'Halal Certificate',
            // Navigation
            'dashboard' => 'Dashboard', 'clients' => 'Clients', 'all_clients' => 'All Clients',
            'new_client' => 'New Client', 'workflow' => 'Certification Workflow',
            'workflow_overview' => 'Workflow Overview', 'certificates' => 'Certificates',
            'forms' => 'Forms', 'checklist' => 'HAP Checklist', 'standards' => 'Halal Standards',
            'records' => 'Records', 'applications' => 'Applications', 'audit_plans' => 'Audit Plans',
            'ncr_reports' => 'NCR Reports', 'dmc_reports' => 'DMC Reports', 'sampling' => 'Sampling Forms',
            'management' => 'Management', 'complaints' => 'Complaints & Appeals', 'invoices' => 'Invoices',
            'user_management' => 'User Management', 'logout' => 'Logout',
            'audit_attendance' => 'Audit Attendance',
            // Buttons
            'save' => 'Save', 'cancel' => 'Cancel', 'edit' => 'Edit', 'view' => 'View', 'delete' => 'Delete',
            'search' => 'Search', 'filter' => 'Filter', 'reset' => 'Reset', 'submit' => 'Submit',
            'upload' => 'Upload', 'download' => 'Download', 'back' => 'Back', 'next' => 'Next',
            'send' => 'Send', 'print' => 'Print', 'export' => 'Export', 'import' => 'Import',
            // Table headers
            'status' => 'Status', 'date' => 'Date', 'actions' => 'Actions', 'company_name' => 'Company Name',
            'country' => 'Country', 'contact_person' => 'Contact Person',
            'certification_status' => 'Certification Status', 'certificate_expiry' => 'Certificate Expiry',
            'client_code' => 'Client Code', 'email' => 'Email', 'phone' => 'Phone',
            'city' => 'City', 'address' => 'Address', 'name' => 'Name', 'description' => 'Description',
            'notes' => 'Notes', 'reference' => 'Reference', 'type' => 'Type', 'category' => 'Category',
            // Status labels
            'yes' => 'Yes', 'no' => 'No', 'na' => 'N/A',
            'insufficient' => 'Insufficient', 'in_progress' => 'In Progress', 'draft' => 'Draft',
            'submitted' => 'Submitted', 'approved' => 'Approved', 'active' => 'Active',
            'suspended' => 'Suspended', 'expired' => 'Expired', 'withdrawn' => 'Withdrawn',
            'certified' => 'Certified', 'prospect' => 'Prospect', 'application' => 'Application',
            'in_audit' => 'In Audit', 'pending' => 'Pending', 'rejected' => 'Rejected',
            'reviewed' => 'Reviewed', 'accepted' => 'Accepted', 'clarification' => 'Clarification Needed',
            // Portal - Dashboard
            'portal_welcome' => 'Welcome', 'portal_subtitle' => 'Track your Halal certification progress below',
            'certification_progress' => 'Certification Progress',
            'recent_audit_plans' => 'Recent Audit Plans',
            'contact_info' => 'Contact Info',
            'no_recent_ncrs' => 'No recent NCRs found.',
            'no_recent_dmc' => 'No recent DMC reports found.',
            'checklist_review' => 'Checklist Review',
            'no_master_tables' => 'No master tables found.',
            'recent_checklists' => 'Recent Checklists',
            'no_checklists' => 'No checklists found.',
            'step_under_review' => 'Under Review', 'step_hap_checklist' => 'HAP Checklist',
            'step_audit' => 'Audit', 'step_dmc_decision' => 'DMC Decision', 'step_certificate' => 'Certificate',
            'quick_actions' => 'Quick Actions',
            'application_form' => 'Application Form', 'hap_checklist' => 'HAP Checklist',
            'my_audits' => 'My Audits', 'my_ncrs' => 'NCR Reports', 'my_certificates' => 'Certificates',
            'my_documents' => 'My Documents', 'navigation' => 'Navigation', 'my_application' => 'My Application',
            // Portal - Status messages
            'account_not_linked' => 'Your account is not yet linked to a client record. Please contact HQC to complete your account setup.',
            'start_journey' => 'Start your certification journey!',
            'start_journey_desc' => 'Submit your Application Form (F0422) to begin the Halal certification process.',
            'submit_application' => 'Submit Application Form',
            'app_pending_title' => 'Application submitted — awaiting review',
            'app_pending_desc' => 'Your application is being reviewed by our team. You will be notified once a decision has been made.',
            'app_rejected_title' => 'Application not accepted',
            'app_clarification_title' => 'Clarification needed',
            'app_clarification_default' => 'Our team requires additional information. Please contact HQC.',
            'app_accepted_title' => 'Application accepted!',
            'app_accepted_desc' => 'Please complete the HAP Checklist (F0427) and download & upload the Halal Master Table (F0438).',
            'go_to_checklist' => 'Go to HAP Checklist',
            'checklist_in_progress' => 'Checklist in progress',
            'checklist_in_progress_desc' => 'Please complete and submit your HAP Checklist and upload the Halal Master Table.',
            'continue_checklist' => 'Continue Checklist',
            'checklist_submitted_title' => 'Checklist submitted — awaiting auditor review',
            'checklist_submitted_desc' => 'Our auditor will review your checklist and contact you to schedule the audit.',
            'audit_in_progress' => 'Audit in progress',
            'audit_in_progress_desc' => 'Your audit has been scheduled. You can view the details below.',
            // Portal - Checklist
            'hap_checklist_title' => 'HAP Checklist (F0427)',
            'hap_checklist_subtitle' => 'Complete the Halal Assurance Programme checklist — Issue 2.3 (December 2024)',
            'upload_certificates_btn' => 'Upload Product Certificates',
            'upload_product_certificates' => 'Upload Product Certificates',
            'step1_title' => 'Step 1: Download & Upload Halal Master Table (F0438)',
            'step2_title' => 'Step 2: HAP Checklist Questions (F0427)',
            'master_table_required' => 'Important — Mandatory Step!',
            'important_mandatory' => 'Important — Mandatory Step!',
            'master_table_instruction' => 'You must download the Halal Master Table (F0438), fill it in completely, and upload it back. This document is required before your checklist can be reviewed.',
            'master_table_desc' => 'You must download the Halal Master Table (F0438), fill it in completely, and upload it back. This document is required before your checklist can be reviewed.',
            'master_table_name' => 'Halal Master Table — F0438',
            'download_master_table' => 'Download F0438 Master Table (.xlsx)',
            'click_to_select' => 'Click to select your completed Master Table file',
            'click_to_select_master' => 'Click to select your completed Master Table file',
            'click_to_replace' => 'Click to replace',
            'accepted_formats' => 'Accepted',
            'upload_master_table_btn' => 'Upload Completed Master Table',
            'master_table_submitted' => 'Master Table has been uploaded and submitted.',
            'uploaded' => 'Uploaded',
            'checklist_access_restricted' => 'Access restricted',
            'checklist_access_desc' => 'The HAP Checklist is only available after your Application Form has been accepted by HQC. Please wait for the review decision.',
            'back_to_dashboard' => 'Back to Dashboard',
            'contact_person_label' => 'Contact Person',
            'contact_person' => 'Contact Person',
            'country_label' => 'Country',
            'country' => 'Country',
            'date_label' => 'Date',
            'date' => 'Date',
            'back' => 'Back',
            'submit_checklist' => 'Submit Checklist',
            'checklist_submitted_msg' => 'Your checklist has been submitted. Our auditor will review it and contact you to schedule the audit.',
            'checklist_submitted_success' => 'Checklist submitted successfully! Our auditor will review it and contact you.',
            'upload_required' => 'Upload required!',
            'upload_required_msg' => 'Please upload the completed Halal Master Table (F0438) before submitting the checklist.',
            'upload_required_warning' => 'Upload required! Please upload the completed Halal Master Table (F0438) before submitting the checklist.',
            'auditor_note' => 'Auditor Note',
            'required' => 'REQUIRED',
            // Portal - Upload Certificates
            'upload_certs_title' => 'Upload Product Certificates',
            'upload_certs_subtitle' => 'Upload your existing product Halal certificates for review by HQC',
            'upload_how_it_works' => 'How it works',
            'upload_how_desc' => 'Select one or more certificate files below. You can upload up to 200+ files at once. Once you are done selecting files, click "Send Certificates to HQC" and we will be notified to review them.',
            'upload_certificates_card' => 'Upload Certificates',
            'drag_drop_title' => 'Drag & Drop your certificates here',
            'drag_drop_subtitle' => 'or click to browse files',
            'drag_drop_info' => 'Accepted: PDF, JPG, PNG, TIFF, DOCX, XLSX, ZIP | Max 20 MB per file | Up to 200+ files',
            'selected_files' => 'Selected Files',
            'clear_all' => 'Clear All',
            'uploading' => 'Uploading...',
            'additional_notes' => 'Additional Notes (optional)',
            'notes_placeholder' => 'e.g. These are certificates for our dairy product line, valid until 2026...',
            'back_to_checklist' => 'Back to Checklist',
            'upload_files_btn' => 'Upload Files',
            'send_to_hqc' => 'Send Certificates to HQC',
            'previous_uploads' => 'Previous Certificate Uploads',
            'batch_id' => 'Batch ID',
            'files_count' => 'Files',
            'uploaded_at' => 'Uploaded At',
            // Attendance / common labels
            'select_client' => '— Select client —',
            'client_label' => 'Client',
            'audit_date_label' => 'Audit Date',
            'location_label' => 'Location',
            'audit_type_label' => 'Audit Type',
            'lead_auditor' => 'Lead Auditor',
            'co_auditor' => 'Co-Auditor',
            'opening_meeting_time_label' => 'Opening Meeting Time',
            'closing_meeting_time_label' => 'Closing Meeting Time',
            'attendees_label' => 'Attendees',
            'add_row' => 'Add Row',
            'position' => 'Position',
            'organization' => 'Organization',
            'signature' => 'Signature',
            'choose' => 'Choose',
            'remarks' => 'Remarks',
            'save_and_print' => 'Save & Print',
            'company_name_required' => 'Company name is required.',
            // Attendance / common labels
            'select_client' => '— Select client —',
            'client_label' => 'Client',
            'audit_date_label' => 'Audit Date',
            'location_label' => 'Location',
            'audit_type_label' => 'Audit Type',
            'lead_auditor' => 'Lead Auditor',
            'co_auditor' => 'Co-Auditor',
            'opening_meeting_time_label' => 'Opening Meeting Time',
            'closing_meeting_time_label' => 'Closing Meeting Time',
            'attendees_label' => 'Attendees',
            'add_row' => 'Add Row',
            'name' => 'Name',
            'position' => 'Position',
            'organization' => 'Organization',
            'signature' => 'Signature',
            'choose' => 'Choose',
            'remarks' => 'Remarks',
            'save_and_print' => 'Save & Print',
            'company_name_required' => 'Company name is required.',
            // Login
            'login_title' => 'Sign In', 'login_subtitle' => 'Halal Quality Control Management System',
            'username_label' => 'Username or Email', 'password_label' => 'Password',
            'login_btn' => 'Sign In', 'login_error' => 'Invalid username or password.',
            'login_welcome' => 'Welcome to HQC',
            // Admin - General
            'admin_dashboard' => 'Dashboard', 'total_clients' => 'Total Clients',
            'active_certificates' => 'Active Certificates', 'pending_applications' => 'Pending Applications',
            'recent_applications' => 'Recent Applications', 'new_application' => 'New Application',
            'review' => 'Review', 'approve' => 'Approve', 'reject' => 'Reject',
            'application_review' => 'Application Review',
            'review_decision' => 'Review Decision', 'risk_classification' => 'Risk Classification',
            'determined_category' => 'Determined Category', 'applicable_standard' => 'Applicable Standard',
            'applicable_scheme' => 'Applicable Scheme', 'review_notes' => 'Review Notes / Remarks',
            'submit_review' => 'Submit Review Decision',
            'submit_review_decision' => 'Submit Review Decision',
            'review_application' => 'Review Application',
            'review_and_decide' => 'Review and decide on client application',
            'company_information' => 'Company Information',
            'official_name' => 'Official Name',
            'registration_no' => 'Registration No.',
            'website' => 'Website', 'company_type' => 'Company Type',
            'num_products' => 'No. of Products', 'num_employees' => 'No. of Employees',
            'annual_turnover' => 'Annual Turnover', 'production_lines' => 'Production Lines',
            'certification_scope' => 'Certification Scope',
            'products_description' => 'Products Description',
            'halal_declarations' => 'Halal Declarations',
            'outsource_production' => 'Outsource Production',
            'pork_present' => 'Pork Present',
            'free_from_meat' => 'Free from Meat',
            'alcohol_present' => 'Alcohol Present',
            'section_5_6_review' => 'Section 5 & 6: Application Review',
            'hqc_staff_only_fill' => 'To be filled in by HQC staff only',
            'name_reviewer_1' => 'Name of Reviewer 1',
            'function_reviewer_1' => 'Function/Position (Reviewer 1)',
            'name_reviewer_2' => 'Name of Reviewer 2 (if any)',
            'function_reviewer_2' => 'Function/Position (Reviewer 2)',
            'date_of_review' => 'Date of Review',
            'review_result' => 'Review Result',
            'application_accepted' => 'Application is Accepted',
            'application_dismissed' => 'Application is Dismissed',
            'needs_further_clarification' => 'Needs Further Clarification',
            'determined_cert_category' => 'Determined Certification Category',
            'determined_halal_standard' => 'Determined Reference Halal Standard',
            'determined_risk_classification' => 'Determined Risk Classification',
            'risk_critical' => 'Critical',
            'risk_high' => 'High Risk',
            'risk_low_medium' => 'Low to Medium Risk',
            'clarification_remarks' => 'Clarification or Remarks',
            'applicable_hqc_scheme' => 'Applicable HQC Scheme',
            'review_commitment_title' => 'Application Review Commitment',
            'review_commitment_text' => 'By providing this Application Review, I have read and made sure that the information provided is true and to the best of my knowledge. All information is confidential and will be used only for the official purpose of Halal Certification.',
            'agree_review_commitment' => 'I agree to the Application Review Commitment',
            // Notifications
            'notifications' => 'Notifications', 'unread' => 'Unread', 'mark_all_read' => 'Mark All Read',
            'no_notifications' => 'No notifications', 'all_caught_up' => 'You\'re all caught up!',
            'product_certs_uploaded' => 'Product Certificates Uploaded',
            // Forms
            'application_form_title' => 'Application Form (F0422)',
            'pork_free_declaration' => 'Pork-Free Declaration',
            'material_declaration' => 'Material Declaration',
            'ncr_report' => 'NCR & Audit Report',
            'dmc_report' => 'DMC Report',
            'sampling_form' => 'Sampling & Lab',
            'audit_plan' => 'Audit Planning',
        ],
        'ar' => [
            // General
            'welcome_back' => 'مرحباً', 'quick_create' => 'إنشاء سريع', 'start_new_form' => 'بدء نموذج جديد',
            'certification_process' => 'عملية الشهادة', 'view_all' => 'عرض الكل',
            'recent_activity' => 'النشاط الأخير', 'recent_activity_desc' => 'أحدث النماذج والوثائق',
            'step_application' => 'الطلب والاستقبال', 'dmc_decision' => 'قرار لجنة القرار',
            'cert_issuance' => 'إصدار الشهادة', 'halal_certificate' => 'شهادة حلال',
            // Navigation
            'dashboard' => 'لوحة التحكم', 'clients' => 'العملاء', 'all_clients' => 'جميع العملاء',
            'new_client' => 'عميل جديد', 'workflow' => 'سير عمل الشهادات',
            'workflow_overview' => 'نظرة عامة على سير العمل', 'certificates' => 'الشهادات',
            'forms' => 'النماذج', 'checklist' => 'قائمة التحقق HAP', 'standards' => 'معايير الحلال',
            'records' => 'السجلات', 'applications' => 'الطلبات', 'audit_plans' => 'خطط التدقيق',
            'ncr_reports' => 'تقارير عدم المطابقة', 'dmc_reports' => 'تقارير لجنة القرار',
            'sampling' => 'نماذج أخذ العينات', 'management' => 'الإدارة',
            'complaints' => 'الشكاوى والطعون', 'invoices' => 'الفواتير',
            'user_management' => 'إدارة المستخدمين', 'logout' => 'تسجيل الخروج',
            'audit_attendance' => 'حضور التدقيق',
            // Buttons
            'save' => 'حفظ', 'cancel' => 'إلغاء', 'edit' => 'تعديل', 'view' => 'عرض',
            'delete' => 'حذف', 'search' => 'بحث', 'filter' => 'تصفية', 'reset' => 'إعادة تعيين',
            'submit' => 'إرسال', 'upload' => 'رفع', 'download' => 'تنزيل', 'back' => 'رجوع',
            'next' => 'التالي', 'send' => 'إرسال', 'print' => 'طباعة', 'export' => 'تصدير', 'import' => 'استيراد',
            // Table headers
            'status' => 'الحالة', 'date' => 'التاريخ', 'actions' => 'الإجراءات',
            'company_name' => 'اسم الشركة', 'country' => 'البلد', 'contact_person' => 'جهة الاتصال',
            'certification_status' => 'حالة الشهادة', 'certificate_expiry' => 'انتهاء صلاحية الشهادة',
            'client_code' => 'رمز العميل', 'email' => 'البريد الإلكتروني', 'phone' => 'الهاتف',
            'city' => 'المدينة', 'address' => 'العنوان', 'name' => 'الاسم', 'description' => 'الوصف',
            'notes' => 'ملاحظات', 'reference' => 'المرجع', 'type' => 'النوع', 'category' => 'الفئة',
            // Status labels
            'yes' => 'نعم', 'no' => 'لا', 'na' => 'غير قابل للتطبيق',
            'insufficient' => 'غير كافٍ', 'in_progress' => 'قيد التنفيذ', 'draft' => 'مسودة',
            'submitted' => 'مُقدَّم', 'approved' => 'معتمد', 'active' => 'نشط',
            'suspended' => 'موقوف', 'expired' => 'منتهي الصلاحية', 'withdrawn' => 'مسحوب',
            'certified' => 'معتمد', 'prospect' => 'عميل محتمل', 'application' => 'طلب',
            'in_audit' => 'قيد التدقيق', 'pending' => 'قيد الانتظار', 'rejected' => 'مرفوض',
            'reviewed' => 'تمت المراجعة', 'accepted' => 'مقبول', 'clarification' => 'يحتاج توضيح',
            // Portal - Dashboard
            'portal_welcome' => 'مرحباً', 'portal_subtitle' => 'تتبع تقدم شهادة الحلال الخاصة بك أدناه',
            'certification_progress' => 'تقدم الشهادة',
            'recent_audit_plans' => 'خطط التدقيق الأخيرة',
            'contact_info' => 'معلومات الاتصال',
            'no_recent_ncrs' => 'لم يتم العثور على تقارير NCR حديثة.',
            'no_recent_dmc' => 'لم يتم العثور على تقارير DMC حديثة.',
            'checklist_review' => 'مراجعة قائمة التحقق',
            'no_master_tables' => 'لم يتم العثور على جداول رئيسية.',
            'recent_checklists' => 'قوائم التحقق الأخيرة',
            'no_checklists' => 'لم يتم العثور على قوائم التحقق.',
            'step_under_review' => 'قيد المراجعة', 'step_hap_checklist' => 'قائمة التحقق HAP',
            'step_audit' => 'التدقيق', 'step_dmc_decision' => 'قرار لجنة القرار', 'step_certificate' => 'الشهادة',
            'quick_actions' => 'الإجراءات السريعة',
            'application_form' => 'نموذج الطلب', 'hap_checklist' => 'قائمة التحقق HAP',
            'my_audits' => 'عمليات التدقيق', 'my_ncrs' => 'تقارير عدم المطابقة', 'my_certificates' => 'الشهادات',
            'my_documents' => 'وثائقي', 'navigation' => 'التنقل', 'my_application' => 'طلبي',
            // Portal - Status messages
            'account_not_linked' => 'حسابك غير مرتبط بعد بسجل عميل. يرجى الاتصال بـ HQC لإكمال إعداد حسابك.',
            'start_journey' => 'ابدأ رحلة الشهادة!',
            'start_journey_desc' => 'قدّم نموذج الطلب (F0422) لبدء عملية شهادة الحلال.',
            'submit_application' => 'تقديم نموذج الطلب',
            'app_pending_title' => 'تم تقديم الطلب — في انتظار المراجعة',
            'app_pending_desc' => 'فريقنا يراجع طلبك. سيتم إخطارك بمجرد اتخاذ القرار.',
            'app_rejected_title' => 'لم يتم قبول الطلب',
            'app_clarification_title' => 'مطلوب توضيح',
            'app_clarification_default' => 'يحتاج فريقنا إلى معلومات إضافية. يرجى الاتصال بـ HQC.',
            'app_accepted_title' => 'تم قبول الطلب!',
            'app_accepted_desc' => 'يرجى إكمال قائمة التحقق HAP (F0427) وتنزيل وتحميل جدول الحلال الرئيسي (F0438).',
            'go_to_checklist' => 'الذهاب إلى قائمة التحقق HAP',
            'checklist_in_progress' => 'قائمة التحقق قيد التنفيذ',
            'checklist_in_progress_desc' => 'يرجى إكمال وتقديم قائمة التحقق HAP وتحميل جدول الحلال الرئيسي.',
            'continue_checklist' => 'متابعة قائمة التحقق',
            'checklist_submitted_title' => 'تم تقديم قائمة التحقق — في انتظار مراجعة المدقق',
            'checklist_submitted_desc' => 'سيراجع المدقق قائمة التحقق الخاصة بك ويتصل بك لجدولة التدقيق.',
            'audit_in_progress' => 'التدقيق جارٍ',
            'audit_in_progress_desc' => 'تم جدولة التدقيق. يمكنك عرض التفاصيل أدناه.',
            // Portal - Checklist
            'hap_checklist_title' => 'قائمة التحقق HAP (F0427)',
            'hap_checklist_subtitle' => 'أكمل قائمة تحقق برنامج ضمان الحلال — الإصدار 2.3 (ديسمبر 2024)',
            'upload_certificates_btn' => 'رفع شهادات المنتجات',
            'upload_product_certificates' => 'رفع شهادات المنتجات',
            'step1_title' => 'الخطوة 1: تنزيل وتحميل جدول الحلال الرئيسي (F0438)',
            'step2_title' => 'الخطوة 2: أسئلة قائمة التحقق HAP (F0427)',
            'master_table_required' => 'مهم — خطوة إلزامية!',
            'important_mandatory' => 'مهم — خطوة إلزامية!',
            'master_table_instruction' => 'يجب تنزيل جدول الحلال الرئيسي (F0438) وملؤه بالكامل وإعادة تحميله. هذا المستند مطلوب قبل مراجعة قائمة التحقق.',
            'master_table_desc' => 'يجب تنزيل جدول الحلال الرئيسي (F0438) وملؤه بالكامل وإعادة تحميله. هذا المستند مطلوب قبل مراجعة قائمة التحقق.',
            'master_table_name' => 'جدول الحلال الرئيسي — F0438',
            'download_master_table' => 'تنزيل جدول F0438 الرئيسي (.xlsx)',
            'click_to_select' => 'انقر لتحديد ملف جدول الحلال الرئيسي المكتمل',
            'click_to_select_master' => 'انقر لتحديد ملف جدول الحلال الرئيسي المكتمل',
            'click_to_replace' => 'انقر للاستبدال',
            'accepted_formats' => 'مقبول',
            'upload_master_table_btn' => 'تحميل جدول الحلال الرئيسي المكتمل',
            'master_table_submitted' => 'تم تحميل جدول الحلال الرئيسي وتقديمه.',
            'uploaded' => 'تم التحميل',
            'checklist_access_restricted' => 'الوصول مقيد',
            'checklist_access_desc' => 'قائمة التحقق HAP متاحة فقط بعد قبول نموذج الطلب من قبل HQC. يرجى انتظار قرار المراجعة.',
            'back_to_dashboard' => 'العودة إلى لوحة التحكم',
            'contact_person_label' => 'جهة الاتصال',
            'contact_person' => 'جهة الاتصال',
            'country_label' => 'البلد',
            'country' => 'البلد',
            'date_label' => 'التاريخ',
            'date' => 'التاريخ',
            'back' => 'رجوع',
            'submit_checklist' => 'تقديم قائمة التحقق',
            'checklist_submitted_msg' => 'تم تقديم قائمة التحقق. سيراجعها المدقق ويتصل بك لجدولة التدقيق.',
            'checklist_submitted_success' => 'تم تقديم قائمة التحقق بنجاح! سيراجعها المدقق ويتصل بك.',
            'upload_required' => 'مطلوب تحميل!',
            'upload_required_msg' => 'يرجى تحميل جدول الحلال الرئيسي (F0438) قبل تقديم قائمة التحقق.',
            'upload_required_warning' => 'مطلوب تحميل! يرجى تحميل جدول الحلال الرئيسي (F0438) قبل تقديم قائمة التحقق.',
            'auditor_note' => 'ملاحظة المدقق',
            'required' => 'مطلوب',
            // Portal - Upload Certificates
            'upload_certs_title' => 'رفع شهادات المنتجات',
            'upload_certs_subtitle' => 'ارفع شهادات الحلال الخاصة بمنتجاتك لمراجعتها من قبل HQC',
            'upload_how_it_works' => 'كيف يعمل',
            'upload_how_desc' => 'حدد ملف شهادة واحد أو أكثر أدناه. يمكنك تحميل أكثر من 200 ملف دفعة واحدة. بمجرد الانتهاء، انقر على "إرسال الشهادات إلى HQC" وسيتم إخطارنا لمراجعتها.',
            'upload_certificates_card' => 'رفع الشهادات',
            'drag_drop_title' => 'اسحب وأفلت شهاداتك هنا',
            'drag_drop_subtitle' => 'أو انقر لتصفح الملفات',
            'drag_drop_info' => 'المقبول: PDF، JPG، PNG، TIFF، DOCX، XLSX، ZIP | الحد الأقصى 20 ميجابايت لكل ملف | حتى 200+ ملف',
            'selected_files' => 'الملفات المحددة',
            'clear_all' => 'مسح الكل',
            'uploading' => 'جارٍ الرفع...',
            'additional_notes' => 'ملاحظات إضافية (اختياري)',
            'notes_placeholder' => 'مثال: هذه شهادات لخط منتجات الألبان، صالحة حتى 2026...',
            'back_to_checklist' => 'العودة إلى قائمة التحقق',
            'upload_files_btn' => 'رفع الملفات',
            'send_to_hqc' => 'إرسال الشهادات إلى HQC',
            'previous_uploads' => 'عمليات الرفع السابقة',
            'batch_id' => 'معرف الدفعة',
            'files_count' => 'الملفات',
            'uploaded_at' => 'تاريخ الرفع',
            // Attendance / common labels
            'select_client' => '— اختر عميل —',
            'client_label' => 'العميل',
            'audit_date_label' => 'تاريخ التدقيق',
            'location_label' => 'الموقع',
            'audit_type_label' => 'نوع التدقيق',
            'lead_auditor' => 'المراجع الرئيسي',
            'co_auditor' => 'المراجع المشارك',
            'opening_meeting_time_label' => 'وقت اجتماع الافتتاح',
            'closing_meeting_time_label' => 'وقت اجتماع الاختتام',
            'attendees_label' => 'الحاضرون',
            'add_row' => 'أضف صف',
            'position' => 'المنصب',
            'organization' => 'المنظمة',
            'signature' => 'التوقيع',
            'choose' => 'اختر',
            'remarks' => 'ملاحظات',
            'save_and_print' => 'حفظ وطباعة',
            'company_name_required' => 'اسم الشركة مطلوب.',
            // Login
            'login_title' => 'تسجيل الدخول', 'login_subtitle' => 'نظام إدارة جودة الحلال',
            'username_label' => 'اسم المستخدم أو البريد الإلكتروني', 'password_label' => 'كلمة المرور',
            'login_btn' => 'تسجيل الدخول', 'login_error' => 'اسم المستخدم أو كلمة المرور غير صحيحة.',
            'login_welcome' => 'مرحباً بك في HQC',
            // Admin
            'admin_dashboard' => 'لوحة التحكم', 'total_clients' => 'إجمالي العملاء',
            'active_certificates' => 'الشهادات النشطة', 'pending_applications' => 'الطلبات المعلقة',
            'recent_applications' => 'الطلبات الأخيرة', 'new_application' => 'طلب جديد',
            'review' => 'مراجعة', 'approve' => 'موافقة', 'reject' => 'رفض',
            'application_review' => 'مراجعة الطلب',
            'review_decision' => 'قرار المراجعة', 'risk_classification' => 'تصنيف المخاطر',
            'determined_category' => 'الفئة المحددة', 'applicable_standard' => 'المعيار المطبق',
            'applicable_scheme' => 'المخطط المطبق', 'review_notes' => 'ملاحظات المراجعة',
            'submit_review' => 'تقديم قرار المراجعة',
            'submit_review_decision' => 'تقديم قرار المراجعة',
            'review_application' => 'مراجعة الطلب',
            'review_and_decide' => 'مراجعة واتخاذ قرار بشأن طلب العميل',
            'company_information' => 'معلومات الشركة',
            'official_name' => 'الاسم الرسمي',
            'registration_no' => 'رقم التسجيل',
            'website' => 'الموقع الإلكتروني', 'company_type' => 'نوع الشركة',
            'num_products' => 'عدد المنتجات', 'num_employees' => 'عدد الموظفين',
            'annual_turnover' => 'الإيرادات السنوية', 'production_lines' => 'خطوط الإنتاج',
            'certification_scope' => 'نطاق الشهادة',
            'products_description' => 'وصف المنتجات',
            'halal_declarations' => 'إعلانات الحلال',
            'outsource_production' => 'الإنتاج الخارجي',
            'pork_present' => 'وجود لحم الخنزير',
            'free_from_meat' => 'خالٍ من اللحوم',
            'alcohol_present' => 'وجود الكحول',
            'section_5_6_review' => 'القسم 5 و6: مراجعة الطلب',
            'hqc_staff_only_fill' => 'يُملأ من قبل موظفي HQC فقط',
            'name_reviewer_1' => 'اسم المراجع 1',
            'function_reviewer_1' => 'الوظيفة/المنصب (المراجع 1)',
            'name_reviewer_2' => 'اسم المراجع 2 (إن وجد)',
            'function_reviewer_2' => 'الوظيفة/المنصب (المراجع 2)',
            'date_of_review' => 'تاريخ المراجعة',
            'review_result' => 'نتيجة المراجعة',
            'application_accepted' => 'تم قبول الطلب',
            'application_dismissed' => 'تم رفض الطلب',
            'needs_further_clarification' => 'يحتاج إلى مزيد من التوضيح',
            'determined_cert_category' => 'فئة الشهادة المحددة',
            'determined_halal_standard' => 'معيار الحلال المرجعي المحدد',
            'determined_risk_classification' => 'تصنيف المخاطر المحدد',
            'risk_critical' => 'حرج',
            'risk_high' => 'مخاطر عالية',
            'risk_low_medium' => 'مخاطر منخفضة إلى متوسطة',
            'clarification_remarks' => 'التوضيح أو الملاحظات',
            'applicable_hqc_scheme' => 'مخطط HQC المطبق',
            'review_commitment_title' => 'التزام مراجعة الطلب',
            'review_commitment_text' => 'بتقديم مراجعة الطلب هذه، أقر بأنني اطلعت على المعلومات المقدمة وتأكدت من صحتها وفق أفضل معرفتي. جميع المعلومات سرية وستُستخدم فقط للأغراض الرسمية لشهادة الحلال.',
            'agree_review_commitment' => 'أوافق على التزام مراجعة الطلب',
            // Notifications
            'notifications' => 'الإشعارات', 'unread' => 'غير مقروء', 'mark_all_read' => 'تعليم الكل كمقروء',
            'no_notifications' => 'لا توجد إشعارات', 'all_caught_up' => 'لقد اطلعت على كل شيء!',
            'product_certs_uploaded' => 'تم رفع شهادات المنتجات',
            // Forms
            'application_form_title' => 'نموذج الطلب (F0422)',
            'pork_free_declaration' => 'إعلان خلو من لحم الخنزير',
            'material_declaration' => 'إعلان المواد',
            'ncr_report' => 'تقرير عدم المطابقة والتدقيق',
            'dmc_report' => 'تقرير لجنة القرار',
            'sampling_form' => 'أخذ العينات والمختبر',
            'audit_plan' => 'تخطيط التدقيق',
        ],
        'nl' => [
            // General
            'welcome_back' => 'Welkom', 'quick_create' => 'Snel Aanmaken', 'start_new_form' => 'Nieuw formulier starten',
            'certification_process' => 'Certificeringsproces', 'view_all' => 'Bekijk Alles',
            'recent_activity' => 'Recente Activiteit', 'recent_activity_desc' => 'Laatste formulieren en documenten',
            'step_application' => 'Aanvraag & Intake', 'dmc_decision' => 'DMC Beslissing',
            'cert_issuance' => 'Certificaat Uitgifte', 'halal_certificate' => 'Halal Certificaat',
            // Navigation
            'dashboard' => 'Dashboard', 'clients' => 'Klanten', 'all_clients' => 'Alle Klanten',
            'new_client' => 'Nieuwe Klant', 'workflow' => 'Certificering Workflow',
            'workflow_overview' => 'Workflow Overzicht', 'certificates' => 'Certificaten',
            'forms' => 'Formulieren', 'checklist' => 'HAP Checklist', 'standards' => 'Halal Standaarden',
            'records' => 'Archief', 'applications' => 'Aanvragen', 'audit_plans' => 'Audit Plannen',
            'ncr_reports' => 'NCR Rapporten', 'dmc_reports' => 'DMC Rapporten',
            'sampling' => 'Sampling Formulieren', 'management' => 'Beheer',
            'complaints' => 'Klachten & Beroepen', 'invoices' => 'Facturen',
            'user_management' => 'Gebruikersbeheer', 'logout' => 'Uitloggen',
            'audit_attendance' => 'Audit Aanwezigheid',
            // Buttons
            'save' => 'Opslaan', 'cancel' => 'Annuleren', 'edit' => 'Bewerken',
            'view' => 'Bekijken', 'delete' => 'Verwijderen', 'search' => 'Zoeken',
            'filter' => 'Filteren', 'reset' => 'Resetten', 'submit' => 'Indienen',
            'upload' => 'Uploaden', 'download' => 'Downloaden', 'back' => 'Terug',
            'next' => 'Volgende', 'send' => 'Versturen', 'print' => 'Afdrukken',
            'export' => 'Exporteren', 'import' => 'Importeren',
            // Table headers
            'status' => 'Status', 'date' => 'Datum', 'actions' => 'Acties', 'company_name' => 'Bedrijfsnaam',
            'country' => 'Land', 'contact_person' => 'Contactpersoon',
            'certification_status' => 'Certificeringsstatus', 'certificate_expiry' => 'Certificaat vervaldatum',
            'client_code' => 'Klantcode', 'email' => 'E-mail', 'phone' => 'Telefoon',
            'city' => 'Stad', 'address' => 'Adres', 'name' => 'Naam', 'description' => 'Beschrijving',
            'notes' => 'Notities', 'reference' => 'Referentie', 'type' => 'Type', 'category' => 'Categorie',
            // Status labels
            'yes' => 'Ja', 'no' => 'Nee', 'na' => 'N.v.t.',
            'insufficient' => 'Onvoldoende', 'in_progress' => 'In uitvoering', 'draft' => 'Concept',
            'submitted' => 'Ingediend', 'approved' => 'Goedgekeurd', 'active' => 'Actief',
            'suspended' => 'Geschorst', 'expired' => 'Verlopen', 'withdrawn' => 'Ingetrokken',
            'certified' => 'Gecertificeerd', 'prospect' => 'Prospect', 'application' => 'Aanvraag',
            'in_audit' => 'In Audit', 'pending' => 'In behandeling', 'rejected' => 'Afgewezen',
            'reviewed' => 'Beoordeeld', 'accepted' => 'Geaccepteerd', 'clarification' => 'Verduidelijking vereist',
            // Portal - Dashboard
            'portal_welcome' => 'Welkom', 'portal_subtitle' => 'Volg uw Halal certificeringsvoortgang hieronder',
            'certification_progress' => 'Certificeringsvoortgang',
            'step_under_review' => 'In Beoordeling', 'step_hap_checklist' => 'HAP Checklist',
            'step_audit' => 'Audit', 'step_dmc_decision' => 'DMC Beslissing', 'step_certificate' => 'Certificaat',
            'quick_actions' => 'Snelle Acties',
            'application_form' => 'Aanvraagformulier', 'hap_checklist' => 'HAP Checklist',
            'my_audits' => 'Mijn Audits', 'my_ncrs' => 'NCR Rapporten', 'my_certificates' => 'Certificaten',
            'my_documents' => 'Mijn Documenten', 'navigation' => 'Navigatie', 'my_application' => 'Mijn Aanvraag',
            // Portal - Status messages
            'account_not_linked' => 'Uw account is nog niet gekoppeld aan een klantrecord. Neem contact op met HQC om uw account in te stellen.',
            'start_journey' => 'Begin uw certificeringsreis!',
            'start_journey_desc' => 'Dien uw Aanvraagformulier (F0422) in om het Halal certificeringsproces te starten.',
            'submit_application' => 'Aanvraagformulier Indienen',
            'app_pending_title' => 'Aanvraag ingediend — wacht op beoordeling',
            'app_pending_desc' => 'Uw aanvraag wordt beoordeeld door ons team. U wordt op de hoogte gesteld zodra een beslissing is genomen.',
            'app_rejected_title' => 'Aanvraag niet geaccepteerd',
            'app_clarification_title' => 'Verduidelijking vereist',
            'app_clarification_default' => 'Ons team heeft aanvullende informatie nodig. Neem contact op met HQC.',
            'app_accepted_title' => 'Aanvraag geaccepteerd!',
            'app_accepted_desc' => 'Vul de HAP Checklist (F0427) in en download & upload de Halal Mastertabel (F0438).',
            'go_to_checklist' => 'Ga naar HAP Checklist',
            'checklist_in_progress' => 'Checklist in uitvoering',
            'checklist_in_progress_desc' => 'Vul de HAP Checklist in en upload de Halal Mastertabel.',
            'continue_checklist' => 'Checklist Voortzetten',
            'checklist_submitted_title' => 'Checklist ingediend — wacht op beoordeling door auditor',
            'checklist_submitted_desc' => 'Onze auditor beoordeelt uw checklist en neemt contact met u op om de audit in te plannen.',
            'audit_in_progress' => 'Audit in uitvoering',
            'audit_in_progress_desc' => 'Uw audit is gepland. U kunt de details hieronder bekijken.',
            // Portal - Checklist
            'hap_checklist_title' => 'HAP Checklist (F0427)',
            'hap_checklist_subtitle' => 'Vul de Halal Assurance Programme checklist in — Versie 2.3 (december 2024)',
            'upload_certificates_btn' => 'Productcertificaten Uploaden',
            'upload_product_certificates' => 'Productcertificaten Uploaden',
            'step1_title' => 'Stap 1: Download & Upload Halal Mastertabel (F0438)',
            'step2_title' => 'Stap 2: HAP Checklist Vragen (F0427)',
            'master_table_required' => 'Belangrijk — Verplichte Stap!',
            'important_mandatory' => 'Belangrijk — Verplichte Stap!',
            'master_table_instruction' => 'U moet de Halal Mastertabel (F0438) downloaden, volledig invullen en terugsturen. Dit document is vereist voordat uw checklist kan worden beoordeeld.',
            'master_table_desc' => 'U moet de Halal Mastertabel (F0438) downloaden, volledig invullen en terugsturen. Dit document is vereist voordat uw checklist kan worden beoordeeld.',
            'master_table_name' => 'Halal Mastertabel — F0438',
            'download_master_table' => 'Download F0438 Mastertabel (.xlsx)',
            'click_to_select' => 'Klik om uw ingevulde Mastertabel te selecteren',
            'click_to_select_master' => 'Klik om uw ingevulde Mastertabel te selecteren',
            'click_to_replace' => 'Klik om te vervangen',
            'accepted_formats' => 'Geaccepteerd',
            'upload_master_table_btn' => 'Ingevulde Mastertabel Uploaden',
            'master_table_submitted' => 'Mastertabel is geüpload en ingediend.',
            'uploaded' => 'Geüpload',
            'checklist_access_restricted' => 'Toegang beperkt',
            'checklist_access_desc' => 'De HAP Checklist is alleen beschikbaar nadat uw Aanvraagformulier is geaccepteerd door HQC. Wacht op de beoordelingsbeslissing.',
            'back_to_dashboard' => 'Terug naar Dashboard',
            'contact_person_label' => 'Contactpersoon',
            'contact_person' => 'Contactpersoon',
            'country_label' => 'Land',
            'country' => 'Land',
            'date_label' => 'Datum',
            'date' => 'Datum',
            'back' => 'Terug',
            'submit_checklist' => 'Checklist Indienen',
            'checklist_submitted_msg' => 'Uw checklist is ingediend. Onze auditor beoordeelt deze en neemt contact met u op om de audit in te plannen.',
            'checklist_submitted_success' => 'Checklist succesvol ingediend! Onze auditor beoordeelt deze en neemt contact met u op.',
            'upload_required' => 'Upload vereist!',
            'upload_required_msg' => 'Upload de ingevulde Halal Mastertabel (F0438) voordat u de checklist indient.',
            'upload_required_warning' => 'Upload vereist! Upload de ingevulde Halal Mastertabel (F0438) voordat u de checklist indient.',
            'auditor_note' => 'Opmerking Auditor',
            'required' => 'Vereist',
            // Portal - Upload Certificates
            'upload_certs_title' => 'Productcertificaten Uploaden',
            'upload_certs_subtitle' => 'Upload uw bestaande product Halal certificaten ter beoordeling door HQC',
            'upload_how_it_works' => 'Hoe het werkt',
            'upload_how_desc' => 'Selecteer hieronder één of meer certificaatbestanden. U kunt meer dan 200 bestanden tegelijk uploaden. Klik daarna op "Certificaten naar HQC Sturen" en wij worden direct op de hoogte gesteld.',
            'upload_certificates_card' => 'Certificaten Uploaden',
            'drag_drop_title' => 'Sleep uw certificaten hierheen',
            'drag_drop_subtitle' => 'of klik om bestanden te bladeren',
            'drag_drop_info' => 'Geaccepteerd: PDF, JPG, PNG, TIFF, DOCX, XLSX, ZIP | Max 20 MB per bestand | Tot 200+ bestanden',
            'selected_files' => 'Geselecteerde Bestanden',
            'clear_all' => 'Alles Wissen',
            'uploading' => 'Uploaden...',
            'additional_notes' => 'Aanvullende Opmerkingen (optioneel)',
            'notes_placeholder' => 'bijv. Dit zijn certificaten voor onze zuivelproductlijn, geldig tot 2026...',
            'back_to_checklist' => 'Terug naar Checklist',
            'upload_files_btn' => 'Bestanden Uploaden',
            'send_to_hqc' => 'Certificaten naar HQC Sturen',
            'previous_uploads' => 'Eerdere Certificaat Uploads',
            'batch_id' => 'Batch ID',
            'files_count' => 'Bestanden',
            'uploaded_at' => 'Geüpload op',
            // Attendance / common labels
            'select_client' => '— Selecteer klant —',
            'client_label' => 'Klant',
            'audit_date_label' => 'Auditdatum',
            'location_label' => 'Locatie',
            'audit_type_label' => 'Audit Type',
            'lead_auditor' => 'Lead Auditor',
            'co_auditor' => 'Co-Auditor',
            'opening_meeting_time_label' => 'Opening Meeting Tijd',
            'closing_meeting_time_label' => 'Closing Meeting Tijd',
            'attendees_label' => 'Aanwezigen',
            'add_row' => 'Rij Toevoegen',
            'position' => 'Functie',
            'organization' => 'Organisatie',
            'signature' => 'Handtekening',
            'choose' => 'Kies',
            'remarks' => 'Opmerkingen',
            'save_and_print' => 'Opslaan & Afdrukken',
            'company_name_required' => 'Bedrijfsnaam is verplicht.',
            // Login
            'login_title' => 'Inloggen', 'login_subtitle' => 'Halal Kwaliteitscontrole Beheersysteem',
            'username_label' => 'Gebruikersnaam of E-mail', 'password_label' => 'Wachtwoord',
            'login_btn' => 'Inloggen', 'login_error' => 'Ongeldige gebruikersnaam of wachtwoord.',
            'login_welcome' => 'Welkom bij HQC',
            // Admin
            'admin_dashboard' => 'Dashboard', 'total_clients' => 'Totaal Klanten',
            'active_certificates' => 'Actieve Certificaten', 'pending_applications' => 'Openstaande Aanvragen',
            'recent_applications' => 'Recente Aanvragen', 'new_application' => 'Nieuwe Aanvraag',
            'review' => 'Beoordelen', 'approve' => 'Goedkeuren', 'reject' => 'Afwijzen',
            'application_review' => 'Aanvraag Beoordeling',
            'review_decision' => 'Beoordelingsbeslissing', 'risk_classification' => 'Risicoklasse',
            'determined_category' => 'Vastgestelde Categorie', 'applicable_standard' => 'Toepasselijke Standaard',
            'applicable_scheme' => 'Toepasselijk Schema', 'review_notes' => 'Beoordelingsnotities',
            'submit_review' => 'Beoordelingsbeslissing Indienen',
            'submit_review_decision' => 'Beoordelingsbeslissing Indienen',
            'review_application' => 'Aanvraag Beoordelen',
            'review_and_decide' => 'Beoordeel en beslis over de klantaanvraag',
            'company_information' => 'Bedrijfsinformatie',
            'official_name' => 'Officiële Naam',
            'registration_no' => 'Registratienummer',
            'website' => 'Website', 'company_type' => 'Bedrijfstype',
            'num_products' => 'Aantal Producten', 'num_employees' => 'Aantal Medewerkers',
            'annual_turnover' => 'Jaarlijkse Omzet', 'production_lines' => 'Productielijnen',
            'certification_scope' => 'Certificeringsomvang',
            'products_description' => 'Productbeschrijving',
            'halal_declarations' => 'Halal Verklaringen',
            'outsource_production' => 'Uitbestede Productie',
            'pork_present' => 'Varkensvlees Aanwezig',
            'free_from_meat' => 'Vrij van Vlees',
            'alcohol_present' => 'Alcohol Aanwezig',
            'section_5_6_review' => 'Sectie 5 & 6: Aanvraag Beoordeling',
            'hqc_staff_only_fill' => 'In te vullen door HQC-personeel',
            'name_reviewer_1' => 'Naam Beoordelaar 1',
            'function_reviewer_1' => 'Functie/Positie (Beoordelaar 1)',
            'name_reviewer_2' => 'Naam Beoordelaar 2 (indien aanwezig)',
            'function_reviewer_2' => 'Functie/Positie (Beoordelaar 2)',
            'date_of_review' => 'Datum van Beoordeling',
            'review_result' => 'Beoordelingsresultaat',
            'application_accepted' => 'Aanvraag is Geaccepteerd',
            'application_dismissed' => 'Aanvraag is Afgewezen',
            'needs_further_clarification' => 'Verdere Verduidelijking Vereist',
            'determined_cert_category' => 'Vastgestelde Certificeringscategorie',
            'determined_halal_standard' => 'Vastgestelde Referentie Halal Standaard',
            'determined_risk_classification' => 'Vastgestelde Risicoklasse',
            'risk_critical' => 'Kritiek',
            'risk_high' => 'Hoog Risico',
            'risk_low_medium' => 'Laag tot Gemiddeld Risico',
            'clarification_remarks' => 'Verduidelijking of Opmerkingen',
            'applicable_hqc_scheme' => 'Toepasselijk HQC Schema',
            'review_commitment_title' => 'Beoordelingsverbintenis',
            'review_commitment_text' => 'Door deze Aanvraag Beoordeling in te dienen, verklaar ik de verstrekte informatie te hebben gelezen en gecontroleerd op juistheid naar beste weten. Alle informatie is vertrouwelijk en wordt uitsluitend gebruikt voor het officiële doel van Halal Certificering.',
            'agree_review_commitment' => 'Ik ga akkoord met de Beoordelingsverbintenis',
            // Notifications
            'notifications' => 'Meldingen', 'unread' => 'Ongelezen', 'mark_all_read' => 'Alles als Gelezen Markeren',
            'no_notifications' => 'Geen meldingen', 'all_caught_up' => 'U bent helemaal bijgewerkt!',
            'product_certs_uploaded' => 'Productcertificaten Geüpload',
            // Forms
            'application_form_title' => 'Aanvraagformulier (F0422)',
            'pork_free_declaration' => 'Varkensvrij Verklaring',
            'material_declaration' => 'Materiaalverklaring',
            'ncr_report' => 'NCR & Auditrapport',
            'dmc_report' => 'DMC Rapport',
            'sampling_form' => 'Bemonstering & Lab',
            'audit_plan' => 'Auditplanning',
        ],
    ];
}
