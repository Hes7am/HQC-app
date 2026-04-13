<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Checklist Records';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / Checklist Records';
require_once '../includes/header.php';
$db = getDB();
$stmt = $db->query("SELECT cs.*, c.company_name, c.client_code FROM checklist_submissions cs LEFT JOIN clients c ON cs.client_id = c.id ORDER BY cs.created_at DESC");
$submissions = $stmt->fetchAll();
?>
<div class="page-header">
  <div class="page-header-inner">
    <div class="page-title-group">
      <div class="page-icon"><i class="fas fa-tasks"></i></div>
      <div>
        <h1 class="page-title">Checklist Records</h1>
        <p class="page-subtitle">All submitted HAP Checklists (F0427)</p>
      </div>
    </div>
    <div class="page-actions">
      <a href="<?= $B ?>/forms/checklist.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Checklist</a>
    </div>
  </div>
</div>
<div class="card">
  <div class="card-body" style="padding:0;">
    <table class="table">
      <thead>
        <tr>
          <th>Reference</th>
          <th>Manufacturer</th>
          <th>Client</th>
          <th>Auditor</th>
          <th>Date</th>
          <th>Filled By</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($submissions)): ?>
        <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-400);">
          <i class="fas fa-clipboard" style="font-size:32px;display:block;margin-bottom:8px;"></i>
          No checklists yet. <a href="<?= $B ?>/forms/checklist.php">Create the first one</a>.
        </td></tr>
        <?php else: foreach($submissions as $s): ?>
        <tr>
          <td><span class="client-code-badge">CL-<?= date('Y', strtotime($s['created_at'])) ?>-<?= str_pad($s['id'],4,'0',STR_PAD_LEFT) ?></span></td>
          <td><?= sanitize($s['manufacturer_name'] ?? '') ?></td>
          <td><?= $s['company_name'] ? sanitize($s['company_name']) . ($s['client_code'] ? ' <span class="client-code-badge" style="font-size:10px;">' . $s['client_code'] . '</span>' : '') : '<span style="color:var(--gray-400);">—</span>' ?></td>
          <td><?= sanitize($s['auditor_name'] ?? '—') ?></td>
          <td><?= $s['checklist_date'] ? date('d M Y', strtotime($s['checklist_date'])) : '—' ?></td>
          <td><span class="badge <?= $s['filled_by']==='auditor'?'badge-blue':'badge-green' ?>"><?= ucfirst($s['filled_by']) ?></span></td>
          <td><span class="badge <?= $s['status']==='submitted'?'badge-green':($s['status']==='reviewed'?'badge-blue':'badge-gray') ?>"><?= ucfirst($s['status']) ?></span></td>
          <td class="action-buttons">
            <a href="<?= $B ?>/records/checklist-view.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-eye"></i> View</a>
            <?php if ($s['submitted_by_client'] ?? false): ?>
            <a href="<?= $B ?>/admin/review-checklist.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-primary"><i class="fas fa-pen"></i> Review</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once '../includes/footer.php'; ?>
