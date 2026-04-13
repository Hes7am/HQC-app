<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

$db = getDB();
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'Checklist not found.');
    header('Location: ' . BASE_URL . '/records/checklists.php');
    exit;
}

$stmt = $db->prepare('SELECT cs.*, c.company_name, c.client_code FROM checklist_submissions cs LEFT JOIN clients c ON cs.client_id = c.id WHERE cs.id = ? LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    http_response_code(404);
    $pageTitle = 'Not Found';
    include '../includes/header.php';
    echo '<div style="padding:28px;"><h1>Not Found</h1><p>The requested checklist was not found.</p></div>';
    include '../includes/footer.php';
    exit;
}

$responses = json_decode($row['responses_json'] ?? '{}', true) ?: [];

$pageTitle = 'Checklist — CL-' . date('Y', strtotime($row['created_at'])) . '-' . str_pad($row['id'],4,'0',STR_PAD_LEFT);
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <a href="' . BASE_URL . '/records/checklists.php">Checklist Records</a> / View';
include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-inner">
    <div class="page-title-group">
      <div class="page-icon"><i class="fas fa-clipboard-check"></i></div>
      <div>
        <h1 class="page-title">Checklist Details</h1>
        <p class="page-subtitle">Reference: CL-<?= date('Y', strtotime($row['created_at'])) ?>-<?= str_pad($row['id'],4,'0',STR_PAD_LEFT) ?></p>
      </div>
    </div>
    <div class="page-actions">
      <a href="<?= $B ?>/records/checklists.php" class="btn btn-secondary"><i class="fas fa-list"></i> Back to list</a>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <div style="display:flex;gap:24px;flex-wrap:wrap;margin-bottom:12px;">
      <div><strong>Manufacturer:</strong> <?= htmlspecialchars($row['manufacturer_name'] ?? '') ?></div>
      <div><strong>Client:</strong> <?= htmlspecialchars($row['company_name'] ?? '—') ?> <?= $row['client_code'] ? '<span class="client-code-badge">'.$row['client_code'].'</span>' : '' ?></div>
      <div><strong>Auditor:</strong> <?= htmlspecialchars($row['auditor_name'] ?? '—') ?></div>
      <div><strong>Date:</strong> <?= $row['checklist_date'] ? date('d M Y', strtotime($row['checklist_date'])) : '—' ?></div>
      <div><strong>Status:</strong> <span class="badge <?= $row['status']==='submitted' ? 'badge-green' : ($row['status']==='reviewed' ? 'badge-blue' : 'badge-gray') ?>"><?= ucfirst($row['status'] ?? '—') ?></span></div>
    </div>

    <?php if (!empty($row['notes'])): ?>
    <div style="margin-bottom:16px;"><strong>Overall notes:</strong><div style="margin-top:6px;white-space:pre-wrap;"><?= htmlspecialchars($row['notes']) ?></div></div>
    <?php endif; ?>

    <h3 style="margin-top:8px;margin-bottom:8px;">Responses</h3>
    <?php if (empty($responses)): ?>
      <div style="color:var(--gray-400);padding:16px;border:1px dashed var(--gray-200);">No responses recorded.</div>
    <?php else: ?>
      <div style="display:grid;grid-template-columns:1fr 140px 1fr;gap:12px;align-items:start;">
        <div style="font-weight:700;color:var(--gray-600);">Question</div>
        <div style="font-weight:700;color:var(--gray-600);">Response</div>
        <div style="font-weight:700;color:var(--gray-600);">Notes / Evidence</div>
      </div>
      <div style="margin-top:8px;">
      <?php foreach ($responses as $qid => $r): ?>
        <div style="display:grid;grid-template-columns:1fr 140px 1fr;gap:12px;padding:12px 0;border-top:1px solid #f3f4f6;">
          <div style="color:#374151;"><strong><?= htmlspecialchars($qid) ?></strong><div style="margin-top:6px;color:#6b7280;"><?= nl2br(htmlspecialchars($r['question'] ?? '')) ?></div></div>
          <div><?= htmlspecialchars(ucfirst($r['response'] ?? '—')) ?></div>
          <div style="color:#374151;"><?= nl2br(htmlspecialchars($r['note'] ?? '')) ?></div>
        </div>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
