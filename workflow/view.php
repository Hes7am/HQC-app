<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Certification Workflow';
require_once '../includes/header.php';
$db = getDB();
$clientId = (int)($_GET['id'] ?? 0);
if (!$clientId) { header('Location: ' . BASE_URL . '/workflow/index.php'); exit; }
$stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();
if (!$client) { header('Location: ' . BASE_URL . '/workflow/index.php'); exit; }

// Get workflow steps for this client
$stmtSteps = $db->prepare("SELECT * FROM certification_workflow WHERE client_id = ? ORDER BY id");
$stmtSteps->execute([$clientId]);
$existingSteps = [];
foreach ($stmtSteps->fetchAll() as $s) {
    $existingSteps[$s['step_code']] = $s;
}

// Handle step update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_step'])) {
    $stepCode = $_POST['step_code'];
    $stepStatus = $_POST['step_status'];
    $stepNotes = $_POST['step_notes'] ?? '';
    $completedDate = $stepStatus === 'completed' ? date('Y-m-d') : null;
    
    $check = $db->prepare("SELECT id FROM certification_workflow WHERE client_id = ? AND step_code = ?");
    $check->execute([$clientId, $stepCode]);
    if ($check->fetch()) {
        $upd = $db->prepare("UPDATE certification_workflow SET status = ?, notes = ?, completed_date = ?, updated_at = NOW() WHERE client_id = ? AND step_code = ?");
        $upd->execute([$stepStatus, $stepNotes, $completedDate, $clientId, $stepCode]);
    } else {
        $ins = $db->prepare("INSERT INTO certification_workflow (client_id, step_code, step_name, status, notes, completed_date) VALUES (?,?,?,?,?,?)");
        $ins->execute([$clientId, $stepCode, $_POST['step_name'], $stepStatus, $stepNotes, $completedDate]);
    }
    // Update client certification status based on steps
    if ($stepCode === 'S13' && $stepStatus === 'completed') {
        $db->prepare("UPDATE clients SET certification_status = 'certified' WHERE id = ?")->execute([$clientId]);
    }
    setFlash('success', 'Step updated successfully.');
    header("Location: " . BASE_URL . "/workflow/view.php?id=$clientId");
    exit;
}

$steps = [
    ['code'=>'S01','name'=>'Application Received','icon'=>'fa-file-alt','desc'=>'Client submits application form F0422 with required documents. Review completeness of application.','form'=>'/forms/application.php?client_id='.$clientId,'form_label'=>'Application Form (F0422)'],
    ['code'=>'S02','name'=>'Application Review','icon'=>'fa-search','desc'=>'HQC reviews completeness of application, eligibility, and scope of certification.','form'=>null,'form_label'=>null],
    ['code'=>'S03','name'=>'Contract Signed','icon'=>'fa-file-signature','desc'=>'Certification contract (CR/HQC/...) signed between client and HQC. Define scope and applicable standards.','form'=>null,'form_label'=>null],
    ['code'=>'S04','name'=>'Invoice Issued','icon'=>'fa-file-invoice-dollar','desc'=>'Invoice issued for certification fees. Payment confirmed before audit planning.','form'=>'/invoices/add.php?client_id='.$clientId,'form_label'=>'Create Invoice'],
    ['code'=>'S05','name'=>'Audit Planning','icon'=>'fa-calendar-check','desc'=>'Audit plan prepared (F0401) including audit dates, auditor assignment, and audit scope. Communicated to client at least 2 weeks in advance.','form'=>'/forms/audit-plan.php?client_id='.$clientId,'form_label'=>'Audit Plan (F0401)'],
    ['code'=>'S06','name'=>'Stage 1 — Document Review','icon'=>'fa-folder-open','desc'=>'Off-site review of HAP documentation, Halal policy, procedures, and management system documentation.','form'=>null,'form_label'=>null],
    ['code'=>'S07','name'=>'Stage 2 — On-site Audit','icon'=>'fa-building','desc'=>'On-site inspection of production facilities, processes, ingredients, storage, and hygiene practices.','form'=>'/forms/checklist.php?client_id='.$clientId,'form_label'=>'HAP Checklist (F0427)'],
    ['code'=>'S08','name'=>'HAP Checklist Completed','icon'=>'fa-clipboard-check','desc'=>'Auditor completes the HAP checklist F0427 covering all 10 criteria sections.','form'=>'/forms/checklist.php?client_id='.$clientId,'form_label'=>'HAP Checklist (F0427)'],
    ['code'=>'S09','name'=>'NCR Issued (if applicable)','icon'=>'fa-exclamation-triangle','desc'=>'Non-conformities documented in NCR/Audit Report F0436. Client notified with deadline for corrective actions.','form'=>'/forms/ncr-report.php?client_id='.$clientId,'form_label'=>'NCR Report (F0436)'],
    ['code'=>'S10','name'=>'Corrective Actions Verified','icon'=>'fa-tools','desc'=>'Client submits corrective action plan and evidence. HQC verifies effectiveness of corrective actions.','form'=>null,'form_label'=>null],
    ['code'=>'S11','name'=>'DMC Review','icon'=>'fa-gavel','desc'=>'Decision Making Committee (DMC) reviews all audit findings, NCRs, and corrective actions. Prepares recommendation.','form'=>'/forms/dmc-report.php?client_id='.$clientId,'form_label'=>'DMC Report (F0403)'],
    ['code'=>'S12','name'=>'Certification Decision','icon'=>'fa-balance-scale','desc'=>'DMC issues formal certification decision: Grant Certification / Refuse Certification / Conditional Certification.','form'=>null,'form_label'=>null],
    ['code'=>'S13','name'=>'Certificate Issued','icon'=>'fa-award','desc'=>'Halal certificate issued and delivered to client. Certificate valid for 1 year (or 3 years with annual surveillance).','form'=>'/certificates/add.php?client_id='.$clientId,'form_label'=>'Issue Certificate'],
    ['code'=>'S14','name'=>'Surveillance Audit','icon'=>'fa-eye','desc'=>'Annual surveillance audit to verify continued compliance. Required for 3-year certification cycle.','form'=>'/forms/audit-plan.php?client_id='.$clientId,'form_label'=>'Surveillance Audit Plan'],
];

$statusColors = ['completed'=>'var(--success)','in_progress'=>'var(--warning)','pending'=>'var(--gray-300)','skipped'=>'var(--gray-400)','failed'=>'var(--danger)'];
$statusIcons = ['completed'=>'fa-check','in_progress'=>'fa-spinner fa-spin','pending'=>'fa-circle','skipped'=>'fa-minus','failed'=>'fa-times'];
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/workflow/index.php">Workflow</a> / ' . sanitize($client['company_name']);
?>
<div class="page-header">
  <div class="page-header-inner">
    <div class="page-title-group">
      <div class="page-icon"><i class="fas fa-project-diagram"></i></div>
      <div>
        <h1 class="page-title"><?= sanitize($client['company_name']) ?></h1>
        <p class="page-subtitle">Certification Workflow — P04 Process</p>
        <?php if ($client['client_code']): ?>
        <span class="client-code-badge" style="margin-top:4px;"><?= sanitize($client['client_code']) ?></span>
        <?php endif; ?>
      </div>
    </div>
    <div class="page-actions">
      <a href="<?= $B ?>/clients/view.php?id=<?= $clientId ?>" class="btn btn-secondary"><i class="fas fa-building"></i> Client Profile</a>
      <a href="<?= $B ?>/workflow/index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> All Clients</a>
    </div>
  </div>
</div>

<!-- Client Summary -->
<div class="card" style="margin-bottom:20px;">
  <div class="card-body" style="padding:16px 24px;">
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;">
      <div><div style="font-size:11px;color:var(--gray-400);text-transform:uppercase;font-weight:600;">Status</div>
        <div style="margin-top:4px;"><span class="badge badge-<?= $client['certification_status']==='certified'?'green':($client['certification_status']==='in_audit'?'orange':'gray') ?>"><?= ucfirst(str_replace('_',' ',$client['certification_status']??'prospect')) ?></span></div>
      </div>
      <div><div style="font-size:11px;color:var(--gray-400);text-transform:uppercase;font-weight:600;">Country</div>
        <div style="margin-top:4px;font-size:14px;font-weight:500;"><?= sanitize($client['country']??'—') ?></div>
      </div>
      <div><div style="font-size:11px;color:var(--gray-400);text-transform:uppercase;font-weight:600;">Risk Class</div>
        <div style="margin-top:4px;font-size:14px;font-weight:500;"><?= ucfirst(str_replace('_',' ',$client['risk_classification']??'—')) ?></div>
      </div>
      <div><div style="font-size:11px;color:var(--gray-400);text-transform:uppercase;font-weight:600;">Certificate Expiry</div>
        <div style="margin-top:4px;font-size:14px;font-weight:500;"><?= $client['certificate_expiry'] ? date('d M Y', strtotime($client['certificate_expiry'])) : '—' ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Timeline -->
<div class="card">
  <div class="card-header">
    <div class="card-header-left">
      <div class="card-header-icon"><i class="fas fa-route"></i></div>
      <div><div class="card-title">14-Step Certification Process</div><div class="card-subtitle">Click on a step to update its status</div></div>
    </div>
  </div>
  <div class="card-body">
    <?php foreach ($steps as $i => $step):
      $stepData = $existingSteps[$step['code']] ?? null;
      $stepStatus = $stepData['status'] ?? 'pending';
      $stepNotes = $stepData['notes'] ?? '';
      $completedDate = $stepData['completed_date'] ?? null;
      $iconColor = $statusColors[$stepStatus] ?? 'var(--gray-300)';
      $iconClass = $statusIcons[$stepStatus] ?? 'fa-circle';
    ?>
    <div style="display:flex;gap:20px;padding:12px 0;border-bottom:1px solid var(--gray-100);" id="step-<?= $step['code'] ?>">
      <!-- Step Icon -->
      <div style="display:flex;flex-direction:column;align-items:center;flex-shrink:0;">
        <div style="width:44px;height:44px;border-radius:50%;background:<?= $iconColor ?>;color:white;display:flex;align-items:center;justify-content:center;font-size:16px;box-shadow:0 2px 8px rgba(0,0,0,0.15);">
          <i class="fas <?= $stepStatus==='completed' ? 'fa-check' : $step['icon'] ?>"></i>
        </div>
        <?php if ($i < count($steps)-1): ?>
        <div style="width:2px;flex:1;min-height:20px;background:<?= $stepStatus==='completed'?'var(--success)':'var(--gray-200)' ?>;margin-top:4px;"></div>
        <?php endif; ?>
      </div>
      <!-- Step Content -->
      <div style="flex:1;padding-bottom:8px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:4px;">
          <div>
            <span style="font-size:11px;font-weight:700;color:var(--primary);margin-right:8px;"><?= $step['code'] ?></span>
            <span style="font-size:14px;font-weight:600;color:var(--gray-800);"><?= sanitize($step['name']) ?></span>
          </div>
          <div style="display:flex;align-items:center;gap:8px;">
            <?php if ($completedDate): ?>
            <span style="font-size:11px;color:var(--gray-400);"><?= date('d M Y', strtotime($completedDate)) ?></span>
            <?php endif; ?>
            <span class="badge badge-<?= $stepStatus==='completed'?'green':($stepStatus==='in_progress'?'orange':($stepStatus==='failed'?'red':'gray')) ?>"><?= ucfirst(str_replace('_',' ',$stepStatus)) ?></span>
            <button onclick="toggleStepForm('<?= $step['code'] ?>')" class="btn btn-sm btn-outline" style="padding:3px 8px;font-size:11px;">
              <i class="fas fa-edit"></i> Update
            </button>
          </div>
        </div>
        <div style="font-size:12.5px;color:var(--gray-500);line-height:1.5;margin-bottom:6px;"><?= sanitize($step['desc']) ?></div>
        <?php if ($stepNotes): ?>
        <div style="font-size:12px;background:var(--gray-50);border-left:3px solid var(--primary);padding:6px 10px;border-radius:0 6px 6px 0;color:var(--gray-600);"><?= sanitize($stepNotes) ?></div>
        <?php endif; ?>
        <?php if ($step['form']): ?>
        <div style="margin-top:6px;">
          <a href="<?= $step['form'] ?>" class="btn btn-sm btn-gold" style="font-size:11px;padding:4px 10px;">
            <i class="fas fa-external-link-alt"></i> <?= $step['form_label'] ?>
          </a>
        </div>
        <?php endif; ?>
        <!-- Update Form (hidden) -->
        <div id="form-<?= $step['code'] ?>" style="display:none;margin-top:12px;background:var(--gray-50);border-radius:8px;padding:16px;border:1px solid var(--gray-200);">
          <form method="POST">
            <input type="hidden" name="update_step" value="1">
            <input type="hidden" name="step_code" value="<?= $step['code'] ?>">
            <input type="hidden" name="step_name" value="<?= sanitize($step['name']) ?>">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
              <div>
                <label style="font-size:12px;font-weight:600;color:var(--gray-700);display:block;margin-bottom:4px;">Status</label>
                <select name="step_status" class="form-control" style="font-size:13px;">
                  <?php foreach(['pending','in_progress','completed','skipped','failed'] as $s): ?>
                  <option value="<?= $s ?>" <?= $stepStatus===$s?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label style="font-size:12px;font-weight:600;color:var(--gray-700);display:block;margin-bottom:4px;">Notes</label>
                <input type="text" name="step_notes" class="form-control" style="font-size:13px;" value="<?= sanitize($stepNotes) ?>" placeholder="Add notes...">
              </div>
            </div>
            <div style="display:flex;gap:8px;">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Save</button>
              <button type="button" onclick="toggleStepForm('<?= $step['code'] ?>')" class="btn btn-secondary btn-sm">Cancel</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
function toggleStepForm(code) {
    const form = document.getElementById('form-' + code);
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
</script>
<?php require_once '../includes/footer.php'; ?>
