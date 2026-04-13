<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Klachten & Beroepen';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <span>Klachten & Beroepen</span>';
// NOTE: do not include header yet — handle POST redirects before any output

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = (int)($_POST['edit_id'] ?? 0);
    $data = [
        'client_id' => (int)$_POST['client_id'] ?: null,
        'company_name' => trim($_POST['company_name'] ?? ''),
        'complaint_type' => $_POST['complaint_type'] ?? 'complaint',
        'complaint_date' => $_POST['complaint_date'] ?: date('Y-m-d'),
        'description' => trim($_POST['description'] ?? ''),
        'action_taken' => trim($_POST['action_taken'] ?? ''),
        'resolution' => trim($_POST['resolution'] ?? ''),
        'status' => $_POST['status'] ?? 'open',
        'created_by' => $_SESSION['user_id'],
    ];
    if (empty($data['company_name'])) $errors[] = 'Bedrijfsnaam is verplicht.';
    if (empty($data['description'])) $errors[] = 'Beschrijving is verplicht.';

    if (empty($errors)) {
        if ($editId) {
            $sets = []; foreach (array_keys($data) as $k) $sets[] = "$k=?";
            $stmt = $db->prepare("UPDATE complaints SET " . implode(',', $sets) . " WHERE id=?");
            $params = array_values($data); $params[] = $editId;
            $stmt->execute($params);
            setFlash('success', 'Klacht bijgewerkt.');
        } else {
            // Only allow clients to create new complaints via this page
            if (!isClient()) {
                setFlash('error', 'Alleen klanten kunnen nieuwe klachten indienen.');
                header('Location: ' . BASE_URL . '/complaints/index.php'); exit;
            }
            $cols = implode(', ', array_keys($data));
            $ph = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $db->prepare("INSERT INTO complaints ($cols) VALUES ($ph)");
            $stmt->execute(array_values($data));
            setFlash('success', 'Klacht geregistreerd.');
        }
        header('Location: ' . BASE_URL . '/complaints/index.php'); exit;
    }
}

$complaints = $db->query("SELECT c.*, cl.company_name as client_company FROM complaints c LEFT JOIN clients cl ON c.client_id = cl.id ORDER BY c.complaint_date DESC")->fetchAll();
$clients = $db->query("SELECT id, company_name FROM clients ORDER BY company_name")->fetchAll();

$editRecord = [];
if ($id) {
    $stmt = $db->prepare("SELECT * FROM complaints WHERE id=?");
    $stmt->execute([$id]);
    $editRecord = $stmt->fetch();
}

$statusColors = ['open'=>'badge-danger','in_progress'=>'badge-warning','resolved'=>'badge-success','closed'=>'badge-secondary'];
$statusLabels = ['open'=>'Open','in_progress'=>'In Behandeling','resolved'=>'Opgelost','closed'=>'Gesloten'];
$typeColors = ['complaint'=>'badge-danger','appeal'=>'badge-warning','feedback'=>'badge-info'];
$typeLabels = ['complaint'=>'Klacht','appeal'=>'Beroep','feedback'=>'Feedback'];
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-comment-alt"></i> Klachten &amp; Beroepen</h1>
        <p class="page-subtitle">Registreer en beheer klachten, beroepen en feedback</p>
    </div>
    <div class="page-header-right">
        <?php if (isClient()): ?>
        <button onclick="document.getElementById('addModal').style.display='flex'" class="btn btn-primary"><i class="fas fa-plus"></i> Nieuwe Klacht</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul style="margin:0;padding-left:1.5rem;"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<!-- Stats -->
<?php
$stats = $db->query("SELECT status, COUNT(*) as cnt FROM complaints GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<div class="stats-row" style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card stat-danger"><div class="stat-number"><?= $stats['open'] ?? 0 ?></div><div class="stat-label">Open</div></div>
    <div class="stat-card stat-warning"><div class="stat-number"><?= $stats['in_progress'] ?? 0 ?></div><div class="stat-label">In Behandeling</div></div>
    <div class="stat-card stat-success"><div class="stat-number"><?= $stats['resolved'] ?? 0 ?></div><div class="stat-label">Opgelost</div></div>
    <div class="stat-card"><div class="stat-number"><?= array_sum($stats) ?></div><div class="stat-label">Totaal</div></div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-list"></i> Alle Klachten (<?= count($complaints) ?>)</h3></div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($complaints)): ?>
        <div style="text-align:center;padding:3rem;color:#888;">
            <i class="fas fa-comment-alt" style="font-size:3rem;display:block;margin-bottom:1rem;"></i>
            <p>Geen klachten geregistreerd.</p>
        </div>
        <?php else: ?>
        <table class="table">
            <thead><tr><th>Datum</th><th>Type</th><th>Bedrijf</th><th>Beschrijving</th><th>Status</th><th>Acties</th></tr></thead>
            <tbody>
                <?php foreach ($complaints as $c): ?>
                <tr>
                    <td><?= date('d-m-Y', strtotime($c['complaint_date'])) ?></td>
                    <td><span class="badge <?= $typeColors[$c['complaint_type']] ?? 'badge-secondary' ?>"><?= $typeLabels[$c['complaint_type']] ?? $c['complaint_type'] ?></span></td>
                    <td><?= sanitize($c['company_name'] ?? $c['client_company'] ?? '—') ?></td>
                    <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= sanitize($c['description']) ?></td>
                    <td><span class="badge <?= $statusColors[$c['status']] ?? 'badge-secondary' ?>"><?= $statusLabels[$c['status']] ?? $c['status'] ?></span></td>
                    <td>
                        <a href="<?= $B ?>/complaints/index.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="addModal" style="display:<?= ($errors || $editRecord) ? 'flex' : 'none' ?>;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;padding:2rem;width:600px;max-width:95%;max-height:90vh;overflow-y:auto;">
        <h3 style="margin-bottom:1.5rem;color:#1B5E20;"><?= $editRecord ? 'Klacht Bewerken' : 'Nieuwe Klacht Registreren' ?></h3>
        <form method="POST">
            <?php if ($editRecord): ?><input type="hidden" name="edit_id" value="<?= $editRecord['id'] ?>"><?php endif; ?>
            <div class="form-group">
                <label class="form-label">Klant</label>
                <select name="client_id" class="form-control">
                    <option value="">— Selecteer klant —</option>
                    <?php foreach ($clients as $cl): ?>
                    <option value="<?= $cl['id'] ?>" <?= ($editRecord['client_id'] ?? '') == $cl['id'] ? 'selected' : '' ?>><?= sanitize($cl['company_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label required">Bedrijfsnaam</label>
                <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($editRecord['company_name'] ?? '') ?>" required>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group">
                    <label class="form-label">Type</label>
                    <select name="complaint_type" class="form-control">
                        <option value="complaint" <?= ($editRecord['complaint_type'] ?? 'complaint') === 'complaint' ? 'selected' : '' ?>>Klacht</option>
                        <option value="appeal" <?= ($editRecord['complaint_type'] ?? '') === 'appeal' ? 'selected' : '' ?>>Beroep</option>
                        <option value="feedback" <?= ($editRecord['complaint_type'] ?? '') === 'feedback' ? 'selected' : '' ?>>Feedback</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Datum</label>
                    <input type="date" name="complaint_date" class="form-control" value="<?= $editRecord['complaint_date'] ?? date('Y-m-d') ?>">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label required">Beschrijving</label>
                <textarea name="description" class="form-control" rows="3" required><?= htmlspecialchars($editRecord['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Ondernomen actie</label>
                <textarea name="action_taken" class="form-control" rows="2"><?= htmlspecialchars($editRecord['action_taken'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Oplossing / Resolution</label>
                <textarea name="resolution" class="form-control" rows="2"><?= htmlspecialchars($editRecord['resolution'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="open" <?= ($editRecord['status'] ?? 'open') === 'open' ? 'selected' : '' ?>>Open</option>
                    <option value="in_progress" <?= ($editRecord['status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>In Behandeling</option>
                    <option value="resolved" <?= ($editRecord['status'] ?? '') === 'resolved' ? 'selected' : '' ?>>Opgelost</option>
                    <option value="closed" <?= ($editRecord['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Gesloten</option>
                </select>
            </div>
            <div style="display:flex;gap:1rem;justify-content:flex-end;margin-top:1rem;">
                <button type="button" onclick="document.getElementById('addModal').style.display='none'" class="btn btn-secondary">Annuleren</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Opslaan</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
