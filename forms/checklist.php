<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'HAP Checklist (F0427)';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/forms/checklist.php">HAP Checklist</a>';
require_once '../includes/header.php';
$db = getDB();
$clients = $db->query("SELECT id, company_name, client_code FROM clients ORDER BY company_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $responses = $_POST['responses'] ?? [];
    $notes = $_POST['notes'] ?? [];
    $data = [];
    foreach ($responses as $qid => $resp) {
        $data[$qid] = ['response' => $resp, 'note' => $notes[$qid] ?? ''];
    }
    $stmt = $db->prepare("INSERT INTO checklist_submissions 
        (client_id, filled_by, manufacturer_name, auditor_name, contact_person, country, checklist_date, revision, responses_json, notes, status, created_by)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $_POST['client_id'] ?: null,
        $_POST['filled_by'],
        $_POST['manufacturer_name'],
        $_POST['auditor_name'],
        $_POST['contact_person'],
        $_POST['country'],
        $_POST['checklist_date'],
        'Feb 2025',
        json_encode($data, JSON_UNESCAPED_UNICODE),
        $_POST['overall_notes'] ?? '',
        isset($_POST['save_draft']) ? 'draft' : 'submitted',
        $_SESSION['user_id']
    ]);
    $id = $db->lastInsertId();
    setFlash('success', 'Checklist saved! Reference: CL-' . date('Y') . '-' . str_pad($id, 4, '0', STR_PAD_LEFT));
    header('Location: ' . BASE_URL . '/records/checklists.php');
    exit;
}

$checklist = [
    ['section' => '4.1.1 General Prerequisites', 'icon' => 'fa-cogs', 'questions' => [
        ['id' => '4.1.1.1', 'text' => 'Has a Halal Assurance Programme (HAP) or relevant manual been developed, maintained, and made readily accessible, either as a standalone document or integrated into existing quality systems, and does a competent department manage it?'],
        ['id' => '4.1.1.2', 'text' => 'Are Standard Operating Procedures (SOPs) established for all risky or critical Halal production processes and activities as separate documents or integrated into existing SOPs?'],
        ['id' => '4.1.1.3', 'text' => "If the above question is answered yes, do the SOPs consider the following aspects:\n• Identification of potential risks\n• Critical control points\n• Permissible limits for specific items, if applicable\n• Corrective and preventive actions\n• Control measures\n• Supplier questionnaires\n• Risk analysis"],
    ]],
    ['section' => '4.1.2 Establishment of a Halal Policy', 'icon' => 'fa-file-contract', 'questions' => [
        ['id' => '4.1.2.1', 'text' => "Is there a written policy in place, either as a separate document or integrated into existing policies, that expresses the company's commitment to maintaining a Halal production environment?"],
        ['id' => '4.1.2.2', 'text' => "Does the Halal Policy include all the following points:\n• Commitment to Halal Standards (including having a copy of the standard)\n• Commitment to Halal Certification\n• Implementation of a Halal Manual\n• Training and Education\n• Internal Audits and Reviews\n• Supplier Management\n• Continual Improvement"],
    ]],
    ['section' => '4.1.3 Formation of Halal Management Team', 'icon' => 'fa-users-cog', 'questions' => [
        ['id' => '4.1.3.1', 'text' => 'Has a Halal Management Team (HMT) been formed, consisting of at least two staff members with sufficient managerial or production authority within the organization?'],
        ['id' => '4.1.3.2', 'text' => 'Are the members of the Halal Management Team (HMT) mentioned in the Halal manual with detailed outlines of their specific roles, responsibilities, positions, and functions within the company?'],
        ['id' => '4.1.3.3', 'text' => "Are the responsibilities of the HMT outlined with (some) of the following criteria:\n• Establishing and preserving the HAP\n• Orchestrating and executing the HAP\n• Facilitating communication between the company and HQC personnel\n• Periodically reviewing and amending the HAP\n• Comprehending the HQC Schemes, form templates, and operational guidelines"],
    ]],
    ['section' => '4.1.4 Training Requirements', 'icon' => 'fa-graduation-cap', 'questions' => [
        ['id' => '4.1.4.1', 'text' => 'If the company is classified as Critical or High-Risk (as outlined in Appendix 5.1), has the Halal training been given? (If not applicable, select N/A)'],
        ['id' => '4.1.4.2', 'text' => 'Did the company conduct a Halal training session with HQC Academy?'],
        ['id' => '4.1.4.3', 'text' => 'Is there a training record available for the Halal training?'],
    ]],
    ['section' => '4.1.5 Internal Audit', 'icon' => 'fa-search', 'questions' => [
        ['id' => '4.1.5.1', 'text' => 'Has the company conducted an internal Halal audit within the last 12 months?'],
        ['id' => '4.1.5.2', 'text' => 'Is there a documented internal audit report available?'],
        ['id' => '4.1.5.3', 'text' => 'Were any non-conformities identified during the internal audit, and if so, have corrective actions been taken?'],
    ]],
    ['section' => '4.2 Halal Ingredients & Raw Materials', 'icon' => 'fa-boxes', 'questions' => [
        ['id' => '4.2.1', 'text' => 'Does the company maintain a complete list of all ingredients, raw materials, and additives used in production?'],
        ['id' => '4.2.2', 'text' => 'Are all ingredients verified as Halal-compliant through valid certificates or supplier declarations?'],
        ['id' => '4.2.3', 'text' => 'Are Halal certificates of suppliers and ingredients available and up to date?'],
        ['id' => '4.2.4', 'text' => 'Is there a procedure for evaluating and approving new suppliers from a Halal perspective?'],
        ['id' => '4.2.5', 'text' => 'Are animal-derived ingredients (including E-numbers) specifically identified and verified as Halal?'],
        ['id' => '4.2.6', 'text' => 'Is alcohol or any intoxicating substance used in any ingredient or processing aid? If yes, is it within permissible limits?'],
    ]],
    ['section' => '4.3 Production & Processing', 'icon' => 'fa-industry', 'questions' => [
        ['id' => '4.3.1', 'text' => 'Are Halal products produced on dedicated equipment, or is there a validated cleaning procedure to prevent cross-contamination with non-Halal products?'],
        ['id' => '4.3.2', 'text' => 'Is there a documented cleaning and sanitation procedure for equipment used in Halal production?'],
        ['id' => '4.3.3', 'text' => 'Are production records maintained that allow traceability of Halal products from raw materials to finished goods?'],
        ['id' => '4.3.4', 'text' => 'Is there a procedure to handle non-conforming Halal products?'],
        ['id' => '4.3.5', 'text' => 'Are production staff aware of Halal requirements and trained accordingly?'],
    ]],
    ['section' => '4.4 Storage, Packaging & Labelling', 'icon' => 'fa-tag', 'questions' => [
        ['id' => '4.4.1', 'text' => 'Are Halal products stored separately from non-Halal or haram products?'],
        ['id' => '4.4.2', 'text' => 'Is the packaging material verified as Halal-compliant (free from animal-derived components unless Halal-certified)?'],
        ['id' => '4.4.3', 'text' => 'Does the product label accurately reflect the Halal status and comply with applicable Halal standards?'],
        ['id' => '4.4.4', 'text' => 'Is the Halal logo/mark used correctly and only on certified products?'],
    ]],
    ['section' => '4.5 Transportation & Distribution', 'icon' => 'fa-truck', 'questions' => [
        ['id' => '4.5.1', 'text' => 'Are Halal products transported in vehicles/containers that are free from contamination with non-Halal substances?'],
        ['id' => '4.5.2', 'text' => 'Is there a cleaning procedure for transport vehicles used for Halal products?'],
        ['id' => '4.5.3', 'text' => 'Are transport records maintained for Halal product deliveries?'],
    ]],
    ['section' => '4.6 Hygiene & Premises', 'icon' => 'fa-broom', 'questions' => [
        ['id' => '4.6.1', 'text' => 'Are the premises clean and maintained in a manner that prevents Halal contamination?'],
        ['id' => '4.6.2', 'text' => 'Are pest control measures in place, and are the chemicals used verified as Halal-compatible?'],
        ['id' => '4.6.3', 'text' => 'Are cleaning agents and sanitizers verified as free from haram substances?'],
        ['id' => '4.6.4', 'text' => 'Is there a waste management procedure that prevents contamination of Halal products?'],
    ]],
];
$totalQ = array_sum(array_map(fn($s) => count($s['questions']), $checklist));
?>
<div class="page-header">
  <div class="page-header-inner">
    <div class="page-title-group">
      <div class="page-icon"><i class="fas fa-clipboard-check"></i></div>
      <div>
        <h1 class="page-title">HAP Checklist</h1>
        <p class="page-subtitle">Halal Assurance Programme Audit Checklist — Form F0427 (Rev. Feb 2025)</p>
        <span class="form-badge"><i class="fas fa-file-alt"></i> F0427 | HQC Halal Certification</span>
      </div>
    </div>
    <div class="page-actions">
      <a href="<?= $B ?>/records/checklists.php" class="btn btn-secondary"><i class="fas fa-list"></i> View All Checklists</a>
    </div>
  </div>
</div>

<div class="card" style="margin-bottom:20px;">
  <div class="card-body" style="padding:16px 24px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <span style="font-size:13px;font-weight:600;color:var(--gray-700);">Completion Progress</span>
      <span id="progressText" style="font-size:13px;font-weight:700;color:var(--primary);">0 / <?= $totalQ ?> answered</span>
    </div>
    <div class="checklist-progress"><div class="checklist-progress-bar" id="progressBar" style="width:0%"></div></div>
  </div>
</div>

<form method="POST" id="checklistForm">
<div class="card" style="margin-bottom:20px;">
  <div class="card-header">
    <div class="card-header-left">
      <div class="card-header-icon"><i class="fas fa-info-circle"></i></div>
      <div><div class="card-title">Checklist Information</div><div class="card-subtitle">General details about this audit</div></div>
    </div>
  </div>
  <div class="card-body">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Linked Client</label>
        <select name="client_id" class="form-control">
          <option value="">— Select Client (optional) —</option>
          <?php foreach($clients as $c): ?>
          <option value="<?= $c['id'] ?>"><?= sanitize($c['company_name']) ?><?= $c['client_code'] ? ' [' . $c['client_code'] . ']' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Filled By <span class="required-star">*</span></label>
        <select name="filled_by" class="form-control" required>
          <option value="manufacturer">Manufacturer / Applicant</option>
          <option value="auditor">Auditor (HQC)</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Manufacturer / Company Name <span class="required-star">*</span></label>
        <input type="text" name="manufacturer_name" class="form-control" required placeholder="Company name">
      </div>
      <div class="form-group">
        <label class="form-label">Auditor Name</label>
        <input type="text" name="auditor_name" class="form-control" placeholder="HQC Auditor name">
      </div>
      <div class="form-group">
        <label class="form-label">Contact Person <span class="required-star">*</span></label>
        <input type="text" name="contact_person" class="form-control" required placeholder="Contact person at company">
      </div>
      <div class="form-group">
        <label class="form-label">Country <span class="required-star">*</span></label>
        <input type="text" name="country" class="form-control" required placeholder="Country of production facility">
      </div>
      <div class="form-group">
        <label class="form-label">Checklist Date <span class="required-star">*</span></label>
        <input type="date" name="checklist_date" class="form-control" required value="<?= date('Y-m-d') ?>">
      </div>
    </div>
  </div>
</div>

<?php foreach ($checklist as $section): ?>
<div class="card" style="margin-bottom:20px;">
  <div class="checklist-section-header">
    <i class="fas <?= $section['icon'] ?>"></i>
    <span><?= sanitize($section['section']) ?></span>
    <span style="margin-left:auto;font-size:12px;opacity:0.8;"><?= count($section['questions']) ?> questions</span>
  </div>
  <div style="display:grid;grid-template-columns:1fr 200px 1fr;gap:16px;padding:10px 20px;background:var(--gray-50);border-bottom:1px solid var(--gray-200);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--gray-500);">
    <span>Question / Criterion</span><span>Response</span><span>Notes / Evidence</span>
  </div>
  <?php foreach ($section['questions'] as $q): ?>
  <div class="checklist-question-row">
    <div class="checklist-question-text">
      <span style="font-size:11px;font-weight:700;color:var(--primary);margin-right:6px;"><?= $q['id'] ?></span>
      <?= nl2br(sanitize($q['text'])) ?>
    </div>
    <div class="checklist-response-group">
      <?php foreach (['Yes' => 'yes', 'No' => 'no', 'N/A' => 'na', 'Insufficient' => 'insufficient'] as $label => $val): ?>
      <label class="checklist-radio-label">
        <input type="radio" name="responses[<?= $q['id'] ?>]" value="<?= $val ?>" class="checklist-radio">
        <span><?= $label ?></span>
      </label>
      <?php endforeach; ?>
    </div>
    <div>
      <textarea name="notes[<?= $q['id'] ?>]" class="checklist-notes-field" placeholder="Notes, evidence reference, observations..."></textarea>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endforeach; ?>

<div class="card" style="margin-bottom:20px;">
  <div class="card-header">
    <div class="card-header-left">
      <div class="card-header-icon"><i class="fas fa-comment-alt"></i></div>
      <div><div class="card-title">Overall Notes & Observations</div></div>
    </div>
  </div>
  <div class="card-body">
    <textarea name="overall_notes" class="form-control" rows="5" placeholder="General observations, summary findings, recommendations..."></textarea>
  </div>
</div>

<div style="display:flex;gap:12px;justify-content:flex-end;margin-bottom:40px;">
  <button type="submit" name="save_draft" value="1" class="btn btn-secondary"><i class="fas fa-save"></i> Save as Draft</button>
  <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-paper-plane"></i> Submit Checklist</button>
</div>
</form>

<script>
const radios = document.querySelectorAll('.checklist-radio');
const total = <?= $totalQ ?>;
function updateProgress() {
    const answered = new Set();
    radios.forEach(r => { if (r.checked) answered.add(r.name); });
    const pct = total > 0 ? Math.round((answered.size / total) * 100) : 0;
    document.getElementById('progressBar').style.width = pct + '%';
    document.getElementById('progressText').textContent = answered.size + ' / ' + total + ' answered (' + pct + '%)';
}
radios.forEach(r => r.addEventListener('change', updateProgress));
</script>
<?php require_once '../includes/footer.php'; ?>
