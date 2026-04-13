<?php
// Process POST actions before including header (prevents headers-sent issues when redirecting)
require_once __DIR__ . '/../includes/config.php';
requireClientLogin();
$db = getDB();

// Fetch client info (needed for notifications in POST handlers)
$clientId = $_SESSION['client_id'] ?? null;
$client = null;
if ($clientId) {
    $stmt = $db->prepare('SELECT * FROM clients WHERE id = ?');
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
}

// Check if application is accepted
$application = null;
if ($clientId) {
    $stmt = $db->prepare("SELECT * FROM application_forms WHERE client_id = ? AND review_status = 'accepted' ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$clientId]);
    $application = $stmt->fetch();
}

// Get existing checklist submission
$checklist = null;
$stmt = $db->prepare("SELECT * FROM checklist_submissions WHERE client_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$clientId]);
$checklist = $stmt->fetch();

// Handle Master Table upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_master_table'])) {
    $uploadDir = __DIR__ . '/../uploads/master_tables/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    if (isset($_FILES['master_table_file']) && $_FILES['master_table_file']['error'] === UPLOAD_ERR_OK) {
        $origName = $_FILES['master_table_file']['name'];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx','xls','csv'])) {
            setFlash('error', 'Only Excel files (.xlsx, .xls, .csv) are accepted.');
            header('Location: ' . $B . '/portal/checklist.php');
            exit;
        }
        $storedName = 'master_table_' . $clientId . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . $storedName;
        if (move_uploaded_file($_FILES['master_table_file']['tmp_name'], $destPath)) {
            $stmt = $db->prepare("INSERT INTO file_uploads (client_id, uploaded_by, file_type, original_name, stored_name, file_path, file_size) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$clientId, $_SESSION['user_id'], 'master_table', $origName, $storedName, 'uploads/master_tables/' . $storedName, $_FILES['master_table_file']['size']]);
            // Count products in the uploaded master table and store the count with the checklist submission.
            function count_products_in_master_table($filePath, $ext) {
                $ext = strtolower($ext);
                // CSV: count non-empty lines (excluding header)
                if ($ext === 'csv') {
                    $cnt = 0;
                    if (($h = fopen($filePath, 'r')) !== false) {
                        $first = true;
                        while (($row = fgetcsv($h)) !== false) {
                            if ($first) { $first = false; continue; }
                            $hasData = false;
                            foreach ($row as $c) { if (trim($c) !== '') { $hasData = true; break; } }
                            if ($hasData) $cnt++;
                        }
                        fclose($h);
                    }
                    return $cnt;
                }

                // Basic XLSX support: open zip and count <row> elements in the named sheet.
                if ($ext === 'xlsx') {
                    // If ZipArchive is not available in this PHP build, gracefully skip XLSX parsing.
                    if (!class_exists('ZipArchive')) {
                        return 0;
                    }
                    $zip = new ZipArchive();
                    if ($zip->open($filePath) === true) {
                        // find workbook to map sheet names
                        $wb = $zip->getFromName('xl/workbook.xml');
                        if ($wb === false) { $zip->close(); return 0; }
                        $sx = simplexml_load_string($wb);
                        $namespaces = $sx->getNamespaces(true);
                        $sheets = [];
                        if (isset($sx->sheets->sheet)) {
                            foreach ($sx->sheets->sheet as $sh) {
                                $attrs = $sh->attributes();
                                $rId = (string)$attrs['r:id'];
                                $name = (string)$attrs['name'];
                                $sheets[$rId] = $name;
                            }
                        }
                        // map rId to sheetN via workbook rels
                        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
                        $sheetFile = null;
                        if ($rels !== false) {
                            $rxml = simplexml_load_string($rels);
                            foreach ($rxml->Relationship as $rel) {
                                $attr = $rel->attributes();
                                $Id = (string)$attr['Id'];
                                $Target = (string)$attr['Target'];
                                if (isset($sheets[$Id]) && $sheets[$Id] === 'Products for Halal Certificate') {
                                    $sheetFile = 'xl/' . $Target;
                                    break;
                                }
                            }
                        }
                        if (!$sheetFile) {
                            // fallback: search for any sheet with that exact name in workbook.xml (older format)
                            foreach ($sx->sheets->sheet as $sh) {
                                $attrs = $sh->attributes();
                                if ((string)$attrs['name'] === 'Products for Halal Certificate') {
                                    $sheetId = (int)$attrs['sheetId'];
                                    $sheetFile = 'xl/worksheets/sheet' . $sheetId . '.xml';
                                    break;
                                }
                            }
                        }
                        $count = 0;
                        if ($sheetFile && ($sheetXml = $zip->getFromName($sheetFile)) !== false) {
                            $sx2 = simplexml_load_string($sheetXml);
                            $rows = $sx2->sheetData->row;
                            // subtract header row if present
                            $count = 0;
                            foreach ($rows as $r) {
                                $has = false;
                                foreach ($r->c as $c) {
                                    $v = (string)$c->v;
                                    if (trim($v) !== '') { $has = true; break; }
                                }
                                if ($has) $count++;
                            }
                            // assume first row is header
                            if ($count > 0) $count = max(0, $count - 1);
                        }
                        $zip->close();
                        return $count;
                    }
                    return 0;
                }

                // Other types (.xls) not supported here — return 0
                return 0;
            }

            $productCount = count_products_in_master_table($destPath, $ext);

            // Ensure checklist_submissions has the product count column (if DB supports it); add if missing
            try {
                $colCheck = $db->prepare("SELECT COUNT(*) as c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'checklist_submissions' AND COLUMN_NAME = 'master_table_product_count'");
                $colCheck->execute();
                $colRow = $colCheck->fetch();
                if (intval($colRow['c']) === 0) {
                    $db->exec("ALTER TABLE checklist_submissions ADD COLUMN master_table_product_count INT DEFAULT NULL");
                }
            } catch (Exception $e) {
                // ignore schema alteration errors
            }

            if ($checklist) {
                $stmt2 = $db->prepare("UPDATE checklist_submissions SET master_table_uploaded=1, master_table_file=?, master_table_product_count=?, updated_at=NOW() WHERE id=?");
                $stmt2->execute([$storedName, $productCount, $checklist['id']]);
            } else {
                $stmt2 = $db->prepare("INSERT INTO checklist_submissions (form_code, client_id, filled_by, manufacturer_name, status, master_table_uploaded, master_table_file, master_table_product_count, submitted_by_client, created_by) VALUES ('F0427',?,?,?,?,1,?,?,1,?)");
                $stmt2->execute([$clientId, 'manufacturer', $client['company_name'] ?? '', 'draft', $storedName, $productCount, $_SESSION['user_id']]);
            }

            createNotification('master_table_uploaded', 'Master Table Uploaded',
                'Client ' . htmlspecialchars($client['company_name'] ?? '') . ' has uploaded the Halal Master Table (F0438).',
                $clientId, 'client', 'admin');
            createNotification('master_table_uploaded', 'Master Table Uploaded',
                'Client ' . htmlspecialchars($client['company_name'] ?? '') . ' has uploaded the Halal Master Table (F0438).',
                $clientId, 'client', 'auditor');

            setFlash('success', 'Master Table uploaded successfully!');
        } else {
            setFlash('error', 'Upload failed. Please try again.');
        }
    } else {
        setFlash('error', 'Please select a file to upload.');
    }
    header('Location: ' . $B . '/portal/checklist.php');
    exit;
}

// Handle checklist form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_checklist'])) {
    $responses = $_POST['responses'] ?? [];
    $responsesJson = json_encode($responses);
    $contactPerson = $_POST['contact_person'] ?? '';
    $country = $_POST['country'] ?? '';
    $checklistDate = $_POST['checklist_date'] ?? date('Y-m-d');

    if ($checklist) {
        $stmt = $db->prepare("UPDATE checklist_submissions SET responses_json=?, contact_person=?, country=?, checklist_date=?, status='submitted', submitted_by_client=1, updated_at=NOW() WHERE id=?");
        $stmt->execute([$responsesJson, $contactPerson, $country, $checklistDate, $checklist['id']]);
        $checklistId = $checklist['id'];
    } else {
        $stmt = $db->prepare("INSERT INTO checklist_submissions (form_code, client_id, filled_by, manufacturer_name, contact_person, country, checklist_date, responses_json, status, submitted_by_client, created_by) VALUES ('F0427',?,'manufacturer',?,?,?,?,'submitted',1,?)");
        $stmt->execute([$clientId, $client['company_name'] ?? '', $contactPerson, $country, $checklistDate, $responsesJson, $_SESSION['user_id']]);
        $checklistId = $db->lastInsertId();
    }

    createNotification('checklist_submitted', 'HAP Checklist Submitted',
        'Client ' . htmlspecialchars($client['company_name'] ?? '') . ' has submitted the HAP Checklist (F0427).',
        $checklistId, 'checklist', 'admin');
    createNotification('checklist_submitted', 'HAP Checklist Submitted',
        'Client ' . htmlspecialchars($client['company_name'] ?? '') . ' has submitted the HAP Checklist (F0427).',
        $checklistId, 'checklist', 'auditor');

    setFlash('success', 'Checklist submitted successfully! Our auditor will review it and contact you.');
    header('Location: ' . $B . '/portal/checklist.php');
    exit;
}

$isSubmitted = ($checklist && $checklist['status'] === 'submitted');
$existingResponses = $checklist ? json_decode($checklist['responses_json'] ?? '{}', true) : [];
$masterUploaded = $checklist && $checklist['master_table_uploaded'];

$pageTitle = 'HAP Checklist (F0427)';
require_once __DIR__ . '/includes/header.php';

if (!$application) {
    echo '<div class="portal-card">';
    echo '<div class="alert-portal alert-portal-warning"><i class="fas fa-lock"></i><div><strong>Access restricted</strong><br>The HAP Checklist is only available after your Application Form has been accepted by HQC. Please wait for the review decision.</div></div>';
    echo '<a href="' . $B . '/portal/index.php" class="btn-portal btn-portal-outline"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>';
    echo '</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// =====================================================================
// FULL CHECKLIST SECTIONS — based on F0427 HQC Checklist Feb 2025
// Options: yes / no / insufficient / in_progress / na
// =====================================================================
$sections = [

    // ---- CRITERIA 1: GENERAL PREREQUISITES ----
    '4.1.1' => [
        'title' => '4.1.1 General Prerequisites',
        'questions' => [
            '4.1.1.1' => 'Has a Halal Assurance Programme (HAP) or relevant manual been developed, maintained, and made readily accessible, either as a standalone document or integrated into existing quality systems, and does a competent department manage it?',
            '4.1.1.2' => 'Are Standard Operating Procedures (SOPs) established for all risky or critical Halal production processes and activities as separate documents or integrated into existing SOPs?',
            '4.1.1.3' => 'If the above question is answered yes, do the SOPs consider the following aspects: Identification of potential risks, Critical control points, Permissible limits for specific items (if applicable), Corrective and preventive actions, Control measures, Supplier questionnaires, Risk analysis?',
        ]
    ],
    '4.1.2' => [
        'title' => '4.1.2 Establishment of a Halal Policy',
        'questions' => [
            '4.1.2.1' => 'Is there a written policy in place, either as a separate document or integrated into existing policies, that expresses the company\'s commitment to maintaining a Halal production environment?',
            '4.1.2.2' => 'Does the Halal Policy include all the following points: Commitment to Halal Standards (including having a copy of the standard), Commitment to Halal Certification, Implementation of a Halal Manual, Training and Education, Internal Audits and Reviews, Supplier Management, Continual Improvement?',
        ]
    ],
    '4.1.3' => [
        'title' => '4.1.3 Formation of Halal Management Team',
        'questions' => [
            '4.1.3.1' => 'Has a Halal Management Team (HMT) been formed, consisting of at least two staff members with sufficient managerial or production authority within the organization?',
            '4.1.3.2' => 'Are the members of the Halal Management Team (HMT) mentioned in the Halal manual with detailed outlines of their specific roles, responsibilities, positions, and functions within the company?',
            '4.1.3.3' => 'Are the responsibilities of the HMT outlined with (some) of the following criteria: Establishing and preserving the HAP, Orchestrating and executing the HAP, Facilitating communication between the company and HQC personnel, Periodically reviewing and amending the HAP, Comprehending the HQC Schemes, form templates, and operational guidelines?',
        ]
    ],
    '4.1.4' => [
        'title' => '4.1.4 Training Requirements',
        'questions' => [
            '4.1.4.1' => 'If the company is classified as Critical or High-Risk as outlined in Appendix 5.1, has the Halal training been given? (If not applicable, please select N/A)',
            '4.1.4.2' => 'Did the company conduct a Halal training session with HQC Academy?',
            '4.1.4.3' => 'If yes, have the training certificates been issued and verified?',
            '4.1.4.4' => 'If the customer is being certified against the SJPH (HPAS Indonesia) standard, is it ensured that the customer is aware of the Halal Supervisor training requirements as detailed in SJPH Decree 20/2023?',
            '4.1.4.5' => 'If Yes, by which training institution was the Halal Supervisor certificate issued, and did the customer provide a copy of the training certificate and ensured that the training body is an approved body by the BPJPH?',
        ]
    ],
    '4.1.5' => [
        'title' => '4.1.5 Management of Changes',
        'questions' => [
            '4.1.5.1' => 'Is the organization ensuring that control measures are in place for any significant alterations occurring during the certification cycle, such as: Transition in company ownership, Modification in senior management, Alteration in product formulation or composition, Introduction of new equipment potentially posing contamination risk, Changes in HMT composition, Changes in suppliers that could potentially pose a risk?',
        ]
    ],

    // ---- CRITERIA 2: DOCUMENTS AND PROCEDURES MANAGEMENT ----
    '4.2.1' => [
        'title' => '4.2.1 Supporting Documents',
        'questions' => [
            '4.2.1.1' => 'Is the company aware of HQC\'s Guideline related to the approval process of raw materials (HQC Guideline 0438), and has this document been sent to the company?',
            '4.2.1.2' => 'Are all supporting documents (including Halal certificates) available at the company?',
            '4.2.1.3' => 'Are any supporting documents classified as confidential and unable to be shared with Halal Quality Control (except during the audits)?',
            '4.2.1.4' => 'Are all necessary details of the product(s) and/or ingredient(s) for Halal certification described fully in Form 0438?',
            '4.2.1.5' => 'Did the company submit a Pork-Free Facility Declaration or Pork-Free Production Line Declaration?',
        ]
    ],
    '4.2.2' => [
        'title' => '4.2.2 Halal Certificates',
        'questions' => [
            '4.2.2.1' => 'Is the company aware of Halal Quality Control\'s Guideline 0405 (Third-Party Certificate Requirements)?',
            '4.2.2.2' => 'Are all Halal Certificates (including third-party certificates) retained as records within the company (where applicable)?',
            '4.2.2.3' => 'Do all Halal Certificates have an appendix describing the certified products?',
            '4.2.2.4' => 'Can the company ensure a mechanism to monitor the expiry dates of its Halal Certificates?',
        ]
    ],
    '4.2.3' => [
        'title' => '4.2.3 Internal Audits',
        'questions' => [
            '4.2.3.1' => 'Did the company undertake an internal audit of its Halal production activities?',
            '4.2.3.2' => 'Did the company document the outcomes of the internal audit?',
            '4.2.3.3' => 'If yes, are the non-conformances or observations (if any) solved or is any action taken?',
        ]
    ],
    '4.2.4' => [
        'title' => '4.2.4 Risk Management',
        'questions' => [
            '4.2.4.1' => 'Did the Halal Management Team create a mechanism, technique, matrix, and/or an SOP with respect to Halal activities to ensure potential risks or critical activities can be identified and mitigated as a preventive measure?',
            '4.2.4.2' => 'Can potentially risks or critical activities be recognized and mitigated in the following areas: Transitions within the organization, Influx of materials, Purchasing of products or ingredients, Storage and handling procedures, Outsourced manufacturing activities, Repacking processes, Supplier-related risks, Equipment and utensils, Calibration of crucial devices?',
        ]
    ],
    '4.2.5' => [
        'title' => '4.2.5 Purchasing Procedures',
        'questions' => [
            '4.2.5.1' => 'Has the company established a purchasing procedure for its incoming materials?',
            '4.2.5.2' => 'Do the company\'s purchasing procedures cover Halal control points, and are these deemed sufficient?',
        ]
    ],
    '4.2.6' => [
        'title' => '4.2.6 Traceability',
        'questions' => [
            '4.2.6.1' => 'Has the company established a procedure for recalling Halal products, and is this sufficient?',
            '4.2.6.2' => 'Can animal-derived products or alcohol compounds, if any, be traced back to their source?',
            '4.2.6.3' => 'Is the company able to demonstrate a hypothetical recall of a Halal product?',
        ]
    ],

    // ---- CRITERIA 3: PRODUCTION AND PROCESS OVERSIGHT ----
    '4.3.1' => [
        'title' => '4.3.1 Halal Control Points',
        'questions' => [
            '4.3.1.1' => 'Has the company established Halal control points related to its Halal activities?',
            '4.3.1.2' => 'If yes, are the Halal control points identifiable to mitigate risks?',
            '4.3.1.3' => 'Is it ensured that the Halal Management Team oversees, manages, and updates the Halal control points?',
            '4.3.1.4' => 'Does the company have any porcine (pork derivatives) products, ingredients, or materials in its production facility (including storage areas)?',
            '4.3.1.5' => 'If yes, is it ensured that complete physical segregation is implemented within the production facility (including storage areas)?',
            '4.3.1.6' => 'Does the company have any alcoholic products, ingredients, materials, or items fit for human consumption (e.g. alcoholic beverages, fermented products, foods/sweets containing alcohol) in its production facility?',
            '4.3.1.7' => 'Does the company have any alcoholic products, ingredients, materials, or items NOT fit for human consumption (e.g. solvents, antibacterial agents, isopropanol, syrups) in its production facility?',
            '4.3.1.8' => 'If yes, do the requirements described in the HQC Alcohol Policy apply regarding the permissibility of alcohol usage and the maximum residue percentage?',
            '4.3.1.9' => 'Does the company have other animal products, meat, or extractions in the production facility? (Excludes fresh milk, honey, or eggs from permissible animals)',
            '4.3.1.10' => 'If yes, do all the animal meats or extractions have a valid Halal certificate?',
        ]
    ],
    '4.3.2' => [
        'title' => '4.3.2 Management of Suppliers',
        'questions' => [
            '4.3.2.1' => 'Has the company established a supplier assessment process to evaluate the potential risks associated with each supplier related to its Halal activities, especially for Critical sectors?',
            '4.3.2.2' => 'Are any Halal Statements or Halal Declaration Forms available for suppliers classified as High-Risk with no Halal certification?',
            '4.3.2.3' => 'If yes, have these statements or declaration forms been approved by HQC for usage?',
            '4.3.2.4' => 'Are all suppliers\' Halal Certificates, if any, kept as records and able to be shared with HQC auditors?',
            '4.3.2.5' => 'Are all supporting documents available upon request from the suppliers, or are there restrictions or confidential documents?',
        ]
    ],
    '4.3.3' => [
        'title' => '4.3.3 Halal Products and Services — Cross-Contamination',
        'questions' => [
            '4.3.3.1' => 'Is cross-contamination avoided with forbidden materials, products, or compounds (including processing aids, cleaning materials, and additives) during production?',
            '4.3.3.2' => 'Is cross-contamination avoided with impure materials, products, or compounds (including processing aids, cleaning materials, and additives) during production?',
            '4.3.3.3' => 'For critical items or meat-based products seeking Halal certification, is clear Halal labeling or marking implemented for easy differentiation from non-Halal or Impure products?',
        ]
    ],
    '4.3.4' => [
        'title' => '4.3.4 Halal Products and Services — Equipment & Utensils',
        'questions' => [
            '4.3.4.1' => 'Are all equipment and utensils (including production lines) that are used to produce Halal products free from forbidden items?',
            '4.3.4.2' => 'Are there any equipment and utensils dedicated to Halal productions? If yes, please describe where or which equipment.',
            '4.3.4.3' => 'If yes, is it ensured that equipment and utensils dedicated to Halal items are not utilized to process forbidden and impure items?',
            '4.3.4.4' => 'Is it ensured that prevention of cross-contamination between Halal products and Impurities is permanently adhered to within the production facility?',
            '4.3.4.5' => 'If Halal and forbidden materials items are produced within the same manufacturing premises, is it ensured that permanent physical segregation of equipment, lines, storage, trays, and utensils is adhered to (where applicable and acceptable)?',
        ]
    ],
    '4.3.5' => [
        'title' => '4.3.5 Transportation, Tanks, and Storage',
        'questions' => [
            '4.3.5.1' => 'Is direct cross-contamination avoided with forbidden materials, products, or compounds during incoming and outgoing transportation?',
            '4.3.5.2' => 'Is direct cross-contamination avoided with forbidden materials, products, or compounds during internal and external storage?',
            '4.3.5.3' => 'Are the Halal products distinctly labeled or marked during storage to minimize any risks of confusion?',
            '4.3.5.4' => 'During the internal or external (re)packing process, is direct cross-contamination avoided with forbidden materials, products, or compounds (including the packaging material itself)?',
            '4.3.5.5' => 'If tanks are used to store Halal materials, compounds, or products, is direct cross-contamination avoided with forbidden materials, products, or compounds (including all forms of liquid items)?',
            '4.3.5.6' => 'Are any services outsourced to third parties that the company does not own or control?',
            '4.3.5.7' => 'If yes, is it ensured that direct cross-contamination is always avoided, or does the third party hold a Halal certification?',
        ]
    ],
    '4.3.6' => [
        'title' => '4.3.6 Cleaning Procedures',
        'questions' => [
            '4.3.6.1' => 'Are all cleaning items utilized for the sanitation of production lines validated as Halal-suitable (free from forbidden materials)?',
            '4.3.6.2' => 'Does the company have a suitable cleaning procedure for its manufacturing environment?',
            '4.3.6.3' => 'If both Halal and Impure products are produced on the same line, do the cleaning procedures describe the correct mechanism of when to perform the cleaning process?',
            '4.3.6.4' => 'Does the company carry out validation methods to control the effectiveness of the cleaning process?',
            '4.3.6.5' => 'If yes, is it ensured that the tools used to validate the cleaning are free from forbidden substances?',
            '4.3.6.6' => 'Are all cleaning supplies or aids used in the process mentioned in the Halal Master Table (Form 0438)?',
        ]
    ],
    '4.3.7' => [
        'title' => '4.3.7 Packaging and Labeling',
        'questions' => [
            '4.3.7.1' => 'Are the packaging materials destined for Halal products deemed Halal-suitable?',
            '4.3.7.2' => 'Are the supporting documents of the packaging materials used for Halal products maintained as part of the supporting documentation (including Halal certificates, if any)?',
            '4.3.7.3' => 'Are all imagery and text depicted on Halal product labels deemed appropriate or within the limits described within the applicable reference Halal standard?',
            '4.3.7.4' => 'Does the company use or plan to use the Halal Quality Control label on its labels of Halal products?',
            '4.3.7.5' => 'If yes, has a sample been shown to HQC and approved for usage?',
        ]
    ],

    // ---- CRITERIA 4: EXTERNAL OPERATIONS MANAGEMENT ----
    '4.4.1' => [
        'title' => '4.4.1 Private Label Holders and Toll Manufacturers',
        'questions' => [
            '4.4.1.1' => 'Does the company produce private labeling for third parties?',
            '4.4.1.2' => 'If yes, does the company insert a Halal label onto the products for private labeling?',
            '4.4.1.3' => 'Is it ensured that (if) private labeling for Halal products does occur on behalf of third parties, all the products are listed and mentioned in the Halal Master Table (Form 0438)?',
            '4.4.1.4' => 'Is the company aware of the requirements for private label holders and that restrictions may apply for privately labeled products?',
            '4.4.1.5' => 'If yes, has a sample been shown to HQC and approved for usage?',
        ]
    ],
    '4.4.2' => [
        'title' => '4.4.2 Lab Testing and Sampling',
        'questions' => [
            '4.4.2.1' => 'Is it ensured that the customer is aware of the HQC Sampling and Laboratory Testing Scheme? (Mainly applicable to Critical and High-Risk sectors)',
            '4.4.2.2' => 'Does the company use an in-house laboratory to test its materials or products?',
            '4.4.2.3' => 'Does the company have a contract or agreement with an external laboratory accredited by the local governmental authority, including ISO 17025?',
            '4.4.2.4' => 'If yes, does the external laboratory have accreditation to detect and determine animal species and alcohol residues, or as specified in the Sampling and Laboratory Testing Scheme?',
            '4.4.2.5' => 'If the company\'s materials or products are deemed Critical or High-Risk, is it ensured that a sample is taken during the audits with Halal Quality Control?',
        ]
    ],

    // ---- CRITERIA 5: OTHER CERTIFICATIONS ----
    '4.5.1' => [
        'title' => '4.5.1 Food Safety Certification (Food-Grade Manufacturers)',
        'questions' => [
            '4.5.1.1' => 'Does the company have an operational and efficient Food Safety Management System (FSMS) certification, in addition to the Halal Assurance Program requirements?',
            '4.5.1.2' => 'If yes, is the certificate of the FSMS certification body disclosed to Halal Quality Control?',
            '4.5.1.3' => 'Is the FSMS certificate issuer a member of the International Accreditation Forum (IAF)?',
        ]
    ],
    '4.5.2' => [
        'title' => '4.5.2 Certification Requirements for Non-Food Grade Manufacturers',
        'questions' => [
            '4.5.2.1' => 'Does the company have an effective and established Good Manufacturing Practices (GMP) system certification or other relevant certification?',
            '4.5.2.2' => 'If yes, is the certificate disclosed to the Halal Quality Control auditor?',
            '4.5.2.3' => 'Is it ensured that relevant national or international regulatory bodies recognize the relevant certifying authorities?',
        ]
    ],
];

$options = [
    'yes' => t('yes'),
    'no' => t('no'),
    'insufficient' => t('insufficient'),
    'in_progress' => t('in_progress'),
    'na' => 'N/A'
];

// Group sections by criteria for display
$criteriaGroups = [
    'Criteria 1: General Prerequisites' => ['4.1.1', '4.1.2', '4.1.3', '4.1.4', '4.1.5'],
    'Criteria 2: Documents and Procedures Management' => ['4.2.1', '4.2.2', '4.2.3', '4.2.4', '4.2.5', '4.2.6'],
    'Criteria 3: Production and Process Oversight' => ['4.3.1', '4.3.2', '4.3.3', '4.3.4', '4.3.5', '4.3.6', '4.3.7'],
    'Criteria 4: External Operations Management' => ['4.4.1', '4.4.2'],
    'Criteria 5: Other Certifications' => ['4.5.1', '4.5.2'],
];
?>

<div class="portal-page-header">
    <div class="portal-page-title"><?= t('hap_checklist_title') ?></div>
    <div class="portal-page-subtitle"><?= t('hap_checklist_subtitle') ?></div>
</div>

<!-- Upload Certificates Button -->
<div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
    <a href="<?= $B ?>/portal/upload-certificates.php" class="btn-portal btn-portal-gold">
        <i class="fas fa-upload"></i> <?= t('upload_product_certificates') ?>
    </a>
</div>

<!-- Auditor Note -->
<?php if ($checklist && $checklist['auditor_notes']): ?>
<div class="alert-portal alert-portal-info" style="margin-bottom:20px;">
    <i class="fas fa-comment-alt"></i>
    <div>
        <strong><?= t('auditor_note') ?>:</strong><br>
        <?= nl2br(htmlspecialchars($checklist['auditor_notes'])) ?>
    </div>
</div>
<?php endif; ?>

<!-- STEP 1: Download & Upload Master Table -->
<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title">
            <i class="fas fa-download"></i> <?= t('step1_title') ?>
            <span class="required-badge"><i class="fas fa-exclamation"></i> <?= t('required') ?></span>
        </div>
        <?php if ($masterUploaded): ?>
        <span class="status-badge status-accepted"><i class="fas fa-check"></i> <?= t('uploaded') ?></span>
        <?php endif; ?>
    </div>

    <div class="alert-portal alert-portal-warning">
        <i class="fas fa-exclamation-triangle"></i>
        <div>
            <strong><?= t('important_mandatory') ?></strong><br>
            <?= t('master_table_instruction') ?>
        </div>
    </div>

    <div class="download-box">
        <i class="fas fa-file-excel" style="font-size:40px;color:#1a6b3c;margin-bottom:12px;display:block;"></i>
        <div style="font-size:16px;font-weight:700;color:#1f2937;margin-bottom:4px;"><?= t('master_table_name') ?></div>
        <div style="font-size:13px;color:#6b7280;margin-bottom:16px;"><?= t('master_table_desc') ?></div>
        <?php if ($masterUploaded && !empty($checklist['master_table_file'])): ?>
            <a href="<?= $B ?>/downloads/download.php?type=master_table&file=<?= urlencode($checklist['master_table_file']) ?>" class="btn-portal btn-portal-primary">
                <i class="fas fa-download"></i> <?= t('download_master_table') ?>
            </a>
        <?php else: ?>
            <a href="<?= $B ?>/downloads/download.php?type=forms&file=F0438MasterTable.xlsx" class="btn-portal btn-portal-primary">
                <i class="fas fa-download"></i> <?= t('download_master_table') ?>
            </a>
        <?php endif; ?>
    </div>

    <?php if (!$isSubmitted): ?>
    <form method="POST" enctype="multipart/form-data" style="margin-top:16px;">
        <div class="upload-box" id="uploadBox" onclick="document.getElementById('masterTableFile').click()">
            <i class="fas fa-cloud-upload-alt" style="font-size:32px;color:#9ca3af;margin-bottom:8px;display:block;"></i>
            <div style="font-size:14px;font-weight:600;color:#374151;" id="uploadLabel">
                <?php if ($masterUploaded): ?>
                <span style="color:#1a6b3c;"><i class="fas fa-check-circle"></i> File uploaded: <?= htmlspecialchars($checklist['master_table_file'] ?? '') ?></span><br>
                <span style="font-size:12px;color:#6b7280;"><?= t('click_to_replace') ?></span>
                <?php else: ?>
                <?= t('click_to_select_master') ?>
                <?php endif; ?>
            </div>
            <div style="font-size:12px;color:#9ca3af;margin-top:4px;"><?= t('accepted_formats') ?>: .xlsx, .xls, .csv</div>
        </div>
        <input type="file" id="masterTableFile" name="master_table_file" accept=".xlsx,.xls,.csv" style="display:none;" onchange="updateUploadLabel(this)">
        <div style="text-align:center;margin-top:12px;">
                <button type="submit" name="upload_master_table" class="btn-portal btn-portal-gold">
                <i class="fas fa-upload"></i> <?= t('upload_master_table_btn') ?>
            </button>
        </div>
    </form>
    <?php else: ?>
    <div style="text-align:center;padding:12px;background:#d1fae5;border-radius:8px;color:#065f46;font-size:13px;">
        <i class="fas fa-check-circle"></i> <?= t('master_table_submitted') ?>
    </div>
    <?php endif; ?>
</div>

<!-- STEP 2: HAP Checklist -->
<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-clipboard-check"></i> <?= t('step2_title') ?></div>
        <?php if ($isSubmitted): ?>
        <span class="status-badge status-submitted"><i class="fas fa-paper-plane"></i> <?= t('submitted') ?></span>
        <?php endif; ?>
    </div>

    <?php if ($isSubmitted): ?>
    <div class="alert-portal alert-portal-success">
        <i class="fas fa-check-circle"></i>
        <div><?= t('checklist_submitted_msg') ?></div>
    </div>
    <?php endif; ?>

    <form method="POST" action="" id="checklistForm">
        <!-- General Details -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;padding:16px;background:#f9fafb;border-radius:12px;">
            <div>
                <label style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:4px;"><?= t('contact_person') ?> <span style="color:#dc2626;">*</span></label>
                <input type="text" name="contact_person" value="<?= htmlspecialchars($checklist['contact_person'] ?? $client['contact_person'] ?? '') ?>" required <?= $isSubmitted ? 'readonly' : '' ?>
                       style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:14px;">
            </div>
            <div>
                <label style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:4px;"><?= t('country') ?> <span style="color:#dc2626;">*</span></label>
                <input type="text" name="country" value="<?= htmlspecialchars($checklist['country'] ?? $client['country'] ?? '') ?>" required <?= $isSubmitted ? 'readonly' : '' ?>
                       style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:14px;">
            </div>
            <div>
                <label style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:4px;"><?= t('date') ?></label>
                <input type="date" name="checklist_date" value="<?= htmlspecialchars($checklist['checklist_date'] ?? date('Y-m-d')) ?>" <?= $isSubmitted ? 'readonly' : '' ?>
                       style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:14px;">
            </div>
        </div>

        <?php foreach ($criteriaGroups as $criteriaTitle => $sectionKeys): ?>
        <!-- Criteria Header -->
        <div style="background:linear-gradient(135deg,#0d4a28,#1a6b3c);color:white;padding:14px 20px;border-radius:12px;margin-bottom:4px;margin-top:28px;font-size:15px;font-weight:700;letter-spacing:0.3px;">
            <i class="fas fa-layer-group" style="margin-right:8px;opacity:0.8;"></i><?= htmlspecialchars($criteriaTitle) ?>
        </div>

        <?php foreach ($sectionKeys as $sectionKey):
            $section = $sections[$sectionKey] ?? null;
            if (!$section) continue;
        ?>
        <div style="margin-bottom:20px;">
            <div style="background:linear-gradient(135deg,#1a6b3c,#2d9e5f);color:white;padding:11px 16px;font-size:13px;font-weight:700;border-radius:0;">
                <?= htmlspecialchars($section['title']) ?>
            </div>
            <div style="border:1px solid #e5e7eb;border-top:none;border-radius:0 0 10px 10px;overflow:hidden;">
                <?php $qNum = 0; foreach ($section['questions'] as $qKey => $question): $qNum++; ?>
                <div style="display:grid;grid-template-columns:1fr auto;gap:16px;align-items:center;padding:14px 16px;<?= $qNum % 2 === 0 ? 'background:#f9fafb;' : 'background:white;' ?>border-bottom:1px solid #f3f4f6;">
                    <div style="font-size:13px;color:#374151;line-height:1.5;">
                        <strong style="color:#1a6b3c;"><?= $qKey ?>.</strong> <?= htmlspecialchars($question) ?>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;min-width:280px;">
                        <?php foreach ($options as $val => $label): ?>
                        <label style="display:flex;align-items:center;gap:4px;cursor:pointer;font-size:11px;font-weight:500;padding:4px 9px;border-radius:6px;border:1px solid #e5e7eb;transition:all 0.15s;<?= ($existingResponses[$qKey] ?? '') === $val ? 'background:#1a6b3c;color:white;border-color:#1a6b3c;' : 'background:white;color:#374151;' ?>">
                            <input type="radio" name="responses[<?= $qKey ?>]" value="<?= $val ?>"
                                   <?= ($existingResponses[$qKey] ?? '') === $val ? 'checked' : '' ?>
                                   <?= $isSubmitted ? 'disabled' : '' ?>
                                   style="display:none;" onchange="updateRadioStyle(this)">
                            <?= $label ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endforeach; ?>

        <?php if (!$isSubmitted): ?>
        <?php if (!$masterUploaded): ?>
        <div class="alert-portal alert-portal-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <div><strong><?= t('upload_required') ?></strong> <?= t('upload_required_msg') ?></div>
        </div>
        <?php endif; ?>
        <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
            <a href="<?= $B ?>/portal/index.php" class="btn-portal btn-portal-outline">
                <i class="fas fa-arrow-left"></i> <?= t('back') ?>
            </a>
            <button type="submit" name="submit_checklist" class="btn-portal btn-portal-primary" <?= !$masterUploaded ? 'onclick="return confirmSubmit()"' : '' ?>>
                <i class="fas fa-paper-plane"></i> <?= t('submit_checklist') ?>
            </button>
        </div>
        <?php endif; ?>
    </form>
</div>

<script>
function updateUploadLabel(input) {
    if (input.files.length > 0) {
        document.getElementById('uploadLabel').innerHTML = '<i class="fas fa-file-excel" style="color:#1a6b3c;"></i> Selected: ' + input.files[0].name;
        document.getElementById('uploadBox').style.borderColor = '#1a6b3c';
        document.getElementById('uploadBox').style.background = '#f0f7f3';
    }
}
function updateRadioStyle(radio) {
    const group = document.querySelectorAll('input[name="' + radio.name + '"]');
    group.forEach(r => {
        const label = r.parentElement;
        if (r.checked) {
            label.style.background = '#1a6b3c';
            label.style.color = 'white';
            label.style.borderColor = '#1a6b3c';
        } else {
            label.style.background = 'white';
            label.style.color = '#374151';
            label.style.borderColor = '#e5e7eb';
        }
    });
}
function confirmSubmit() {
    return confirm('Warning: The Halal Master Table (F0438) has not been uploaded yet. Are you sure you want to submit without it? You can still upload it after submission.');
}
const uploadBox = document.getElementById('uploadBox');
if (uploadBox) {
    uploadBox.addEventListener('dragover', e => { e.preventDefault(); uploadBox.classList.add('drag-over'); });
    uploadBox.addEventListener('dragleave', () => uploadBox.classList.remove('drag-over'));
    uploadBox.addEventListener('drop', e => {
        e.preventDefault();
        uploadBox.classList.remove('drag-over');
        const file = e.dataTransfer.files[0];
        if (file) {
            document.getElementById('masterTableFile').files = e.dataTransfer.files;
            updateUploadLabel(document.getElementById('masterTableFile'));
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
