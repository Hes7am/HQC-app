<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Review Checklist';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/records/checklists.php">Checklists</a> / Review';
requireAdminOrAuditor();
$db = getDB();

// Get by checklist ID or client_id
$id = $_GET['id'] ?? 0;
$clientIdParam = $_GET['client_id'] ?? 0;

if ($id) {
    $stmt = $db->prepare("SELECT cs.*, c.company_name, c.client_code, c.contact_email FROM checklist_submissions cs LEFT JOIN clients c ON cs.client_id = c.id WHERE cs.id = ?");
    $stmt->execute([$id]);
} elseif ($clientIdParam) {
    $stmt = $db->prepare("SELECT cs.*, c.company_name, c.client_code, c.contact_email FROM checklist_submissions cs LEFT JOIN clients c ON cs.client_id = c.id WHERE cs.client_id = ? ORDER BY cs.created_at DESC LIMIT 1");
    $stmt->execute([$clientIdParam]);
} else {
    header('Location: ' . BASE_URL . '/records/checklists.php'); exit;
}
$checklist = $stmt->fetch();
if (!$checklist) { header('Location: ' . BASE_URL . '/records/checklists.php'); exit; }

// Handle auditor notes submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_notes'])) {
    $notes = $_POST['auditor_notes'] ?? '';
    $result = $_POST['overall_result'] ?? 'pending';
    $now = date('Y-m-d H:i:s');

    $stmt2 = $db->prepare("UPDATE checklist_submissions SET auditor_notes=?, overall_result=?, status='reviewed', auditor_reviewed_by=?, auditor_reviewed_at=? WHERE id=?");
    $stmt2->execute([$notes, $result, $_SESSION['user_id'], $now, $checklist['id']]);

    // Notify client
    $clientUser = null;
    if ($checklist['client_id']) {
        $stmtU = $db->prepare("SELECT * FROM users WHERE client_id=? AND role='client' LIMIT 1");
        $stmtU->execute([$checklist['client_id']]);
        $clientUser = $stmtU->fetch();
    }
    createNotification(
        'checklist_reviewed',
        'Checklist Reviewed',
        'Your HAP Checklist has been reviewed by our auditor. ' . ($notes ? 'Note: ' . substr($notes, 0, 100) : ''),
        $checklist['id'], 'checklist', 'client', $clientUser['id'] ?? null
    );

    // Mark related notifications as read
    $stmt3 = $db->prepare("UPDATE notifications SET is_read=1 WHERE related_id=? AND type='checklist_submitted'");
    $stmt3->execute([$checklist['id']]);

    setFlash('success', 'Checklist review saved. Client has been notified.');
    header('Location: ' . BASE_URL . '/admin/review-checklist.php?id=' . $checklist['id']);
    exit;
}

// Get uploaded master table file
$masterFile = null;
if ($checklist['master_table_file']) {
    $stmt4 = $db->prepare("SELECT * FROM file_uploads WHERE client_id=? AND file_type='master_table' ORDER BY created_at DESC LIMIT 1");
    $stmt4->execute([$checklist['client_id']]);
    $masterFile = $stmt4->fetch();
}

$responses = json_decode($checklist['responses_json'] ?? '{}', true) ?? [];
$sections = [
    'A' => ['title' => 'A. Halal Policy & Management', 'questions' => ['A1'=>'Does the company have a documented Halal Policy?','A2'=>'Is the Halal Policy approved by top management?','A3'=>'Is a Halal Management Team (HMT) established?','A4'=>'Is a Halal Assurance System (HAS) implemented?','A5'=>'Are Halal responsibilities clearly defined?']],
    'B' => ['title' => 'B. Raw Materials & Ingredients', 'questions' => ['B1'=>'Are all raw materials verified as Halal compliant?','B2'=>'Is there a list of approved Halal suppliers?','B3'=>'Are Halal certificates obtained for all critical ingredients?','B4'=>'Are non-Halal materials clearly identified and segregated?','B5'=>'Is there a procedure for evaluating new raw materials?','B6'=>'Are alcohol and pork-derived ingredients absent from the process?']],
    'C' => ['title' => 'C. Production & Processing', 'questions' => ['C1'=>'Are Halal and non-Halal production lines clearly separated?','C2'=>'Is there a cleaning and sanitation procedure for Halal production?','C3'=>'Are production records maintained for Halal products?','C4'=>'Is cross-contamination with non-Halal products prevented?','C5'=>'Are equipment and utensils dedicated to Halal production?','C6'=>'Is there a procedure for handling Halal non-conformances?']],
    'D' => ['title' => 'D. Storage, Packaging & Labelling', 'questions' => ['D1'=>'Are Halal products stored separately from non-Halal products?','D2'=>'Is the packaging material free from non-Halal substances?','D3'=>'Are Halal labels used correctly on all certified products?','D4'=>'Is there a traceability system for Halal products?','D5'=>'Are transport vehicles dedicated to or cleaned before Halal transport?']],
    'E' => ['title' => 'E. Training & Internal Audit', 'questions' => ['E1'=>'Are all relevant staff trained on Halal requirements?','E2'=>'Are training records maintained?','E3'=>'Are internal Halal audits conducted regularly?','E4'=>'Are audit findings documented and corrective actions taken?','E5'=>'Is management review of the Halal system conducted?']],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-clipboard-check" style="color:#1a6b3c;margin-right:10px;"></i>Checklist Review</h1>
        <p class="page-subtitle"><?= htmlspecialchars($checklist['company_name'] ?? '') ?> — <?= htmlspecialchars($checklist['client_code'] ?? '') ?></p>
    </div>
    <div>
        <span class="badge badge-<?= $checklist['status'] === 'reviewed' ? 'success' : 'warning' ?>"><?= ucfirst($checklist['status']) ?></span>
    </div>
</div>

<!-- Master Table Download -->
<?php if ($checklist['master_table_uploaded'] && $checklist['master_table_file']): ?>
<div class="card" style="margin-bottom:20px;border-left:4px solid #c9a227;">
    <div style="padding:16px 20px;display:flex;align-items:center;justify-content:space-between;">
        <div style="display:flex;align-items:center;gap:12px;">
            <i class="fas fa-file-excel" style="font-size:24px;color:#1a6b3c;"></i>
            <div>
                <div style="font-size:14px;font-weight:700;color:#1f2937;">Halal Master Table (F0438) — Uploaded by client</div>
                <div style="font-size:12px;color:#6b7280;"><?= htmlspecialchars($checklist['master_table_file']) ?></div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/uploads/master_tables/<?= htmlspecialchars($checklist['master_table_file']) ?>" download class="btn btn-primary btn-sm">
            <i class="fas fa-download"></i> Download
        </a>
    </div>
</div>
<?php else: ?>
<div class="card" style="margin-bottom:20px;border-left:4px solid #f3f4f6;">
    <div style="padding:16px 20px;display:flex;align-items:center;gap:12px;">
        <i class="fas fa-exclamation-triangle" style="color:#f59e0b;font-size:20px;"></i>
        <div>
            <div style="font-weight:700;color:#374151;">Master Table not yet uploaded</div>
            <div style="color:#6b7280;font-size:13px;">The client has not yet uploaded the Halal Master Table (F0438).</div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Checklist Responses and Sidebar -->
<div style="display:grid;grid-template-columns:1fr 360px;gap:1.5rem;align-items:start;">

    <!-- Checklist Responses -->
    <div>
    <div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list-check"></i> Checklist Responses</h3>
        <div style="font-size:13px;color:#6b7280;">Submitted: <?= date('d M Y H:i', strtotime($checklist['created_at'])) ?></div>
    </div>
    <?php
    $totalQ = 0; $yesCount = 0; $noCount = 0; $naCount = 0;
    foreach ($sections as $sKey => $section):
    ?>
    <div style="margin-bottom:0;">
        <div style="background:#f0f7f3;padding:10px 20px;font-size:13px;font-weight:700;color:#1a6b3c;border-bottom:1px solid #e5e7eb;">
            <?= htmlspecialchars($section['title']) ?>
        </div>
        <?php $qNum = 0; foreach ($section['questions'] as $qKey => $question):
            $qNum++; $totalQ++;
            $response = $responses[$qKey] ?? 'not_answered';
            if ($response === 'yes') $yesCount++;
            elseif ($response === 'no') $noCount++;
            elseif ($response === 'na') $naCount++;
            $bgColor = match($response) { 'yes' => '#f0fdf4', 'no' => '#fef2f2', 'na' => '#f9fafb', default => '#fffbeb' };
            $badgeColor = match($response) { 'yes' => '#065f46', 'no' => '#991b1b', 'na' => '#6b7280', default => '#92400e' };
            $badgeBg = match($response) { 'yes' => '#d1fae5', 'no' => '#fee2e2', 'na' => '#f3f4f6', default => '#fef3c7' };
        ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 20px;background:<?= $bgColor ?>;border-bottom:1px solid #f3f4f6;">
            <div style="font-size:13px;color:#374151;">
                <strong style="color:#1a6b3c;"><?= $qKey ?>.</strong> <?= htmlspecialchars($question) ?>
            </div>
            <span style="background:<?= $badgeBg ?>;color:<?= $badgeColor ?>;font-size:11px;font-weight:700;padding:3px 12px;border-radius:20px;white-space:nowrap;margin-left:16px;">
                <?= strtoupper($response === 'not_answered' ? 'N/A' : $response) ?>
            </span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <!-- Summary -->
    <div style="padding:16px 20px;background:#f9fafb;display:flex;gap:24px;">
        <div style="text-align:center;"><div style="font-size:20px;font-weight:700;color:#1a6b3c;"><?= $yesCount ?></div><div style="font-size:12px;color:#6b7280;">Yes</div></div>
        <div style="text-align:center;"><div style="font-size:20px;font-weight:700;color:#dc2626;"><?= $noCount ?></div><div style="font-size:12px;color:#6b7280;">No</div></div>
        <div style="text-align:center;"><div style="font-size:20px;font-weight:700;color:#6b7280;"><?= $naCount ?></div><div style="font-size:12px;color:#6b7280;">N/A</div></div>
        <div style="text-align:center;"><div style="font-size:20px;font-weight:700;color:#374151;"><?= $totalQ ?></div><div style="font-size:12px;color:#6b7280;">Total</div></div>
        <div style="text-align:center;"><div style="font-size:20px;font-weight:700;color:#1a6b3c;"><?= $totalQ > 0 ? round($yesCount/$totalQ*100) : 0 ?>%</div><div style="font-size:12px;color:#6b7280;">Compliance</div></div>
    </div>
    </div>

    <!-- Auditor Notes (right column) -->
    <div>
    <div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-pen"></i> Auditor Notes &amp; Decision</h3>
    </div>
    <form method="POST" style="padding:20px;">
        <div style="margin-bottom:16px;">
            <label class="form-label">Overall Result <span style="color:#dc2626;">*</span></label>
            <select name="overall_result" required class="form-control" style="max-width:300px;">
                <option value="pending" <?= $checklist['overall_result'] === 'pending' ? 'selected' : '' ?>>Pending Review</option>
                <option value="pass" <?= $checklist['overall_result'] === 'pass' ? 'selected' : '' ?>>✅ Pass</option>
                <option value="conditional" <?= $checklist['overall_result'] === 'conditional' ? 'selected' : '' ?>>⚠️ Conditional Pass</option>
                <option value="fail" <?= $checklist['overall_result'] === 'fail' ? 'selected' : '' ?>>❌ Fail</option>
            </select>
        </div>
        <div style="margin-bottom:16px;">
            <label class="form-label">Auditor Notes (visible to client)</label>
            <textarea name="auditor_notes" rows="6" class="form-control" placeholder="Enter your notes, observations, and recommendations for the client..."><?= htmlspecialchars($checklist['auditor_notes'] ?? '') ?></textarea>
        </div>
        <div style="display:flex;gap:12px;justify-content:flex-end;">
            <a href="<?= BASE_URL ?>/records/checklists.php" class="btn btn-secondary">Back</a>
            <button type="submit" name="submit_notes" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Notes &amp; Notify Client
            </button>
        </div>
    </form>
    </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
