<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Halal Certificaten';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <span>Certificaten</span>';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$where = ['1=1'];
$params = [];
if ($search) {
    $where[] = "(c.certificate_number LIKE ? OR cl.company_name LIKE ?)";
    $params = ["%$search%", "%$search%"];
}
if ($status) { $where[] = "c.status = ?"; $params[] = $status; }

$whereStr = implode(' AND ', $where);
$stmt = $db->prepare("SELECT c.*, cl.company_name, cl.client_code FROM certificates c LEFT JOIN clients cl ON c.client_id = cl.id WHERE $whereStr ORDER BY c.issue_date DESC");
$stmt->execute($params);
$certs = $stmt->fetchAll();

$statusColors = ['active'=>'success','suspended'=>'danger','withdrawn'=>'dark','expired'=>'secondary','under_renewal'=>'warning'];
$statusLabels = ['active'=>'Actief','suspended'=>'Geschorst','withdrawn'=>'Ingetrokken','expired'=>'Verlopen','under_renewal'=>'Verlenging'];
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-award"></i> Halal Certificaten</h1>
        <p class="page-subtitle">Beheer alle uitgegeven Halal certificaten</p>
    </div>
    <div class="page-header-right">
        <a href="<?= $B ?>/certificates/add.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nieuw Certificaat</a>
    </div>
</div>

<!-- Stats -->
<?php
$s = $db->query("SELECT status, COUNT(*) as cnt FROM certificates GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<div class="stats-row" style="display:grid;grid-template-columns:repeat(5,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card stat-success"><div class="stat-number"><?= $s['active'] ?? 0 ?></div><div class="stat-label">Actief</div></div>
    <div class="stat-card stat-warning"><div class="stat-number"><?= $s['under_renewal'] ?? 0 ?></div><div class="stat-label">Verlenging</div></div>
    <div class="stat-card stat-danger"><div class="stat-number"><?= $s['suspended'] ?? 0 ?></div><div class="stat-label">Geschorst</div></div>
    <div class="stat-card stat-secondary"><div class="stat-number"><?= $s['expired'] ?? 0 ?></div><div class="stat-label">Verlopen</div></div>
    <div class="stat-card"><div class="stat-number"><?= array_sum($s) ?></div><div class="stat-label">Totaal</div></div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-body">
        <form method="GET" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                <label class="form-label">Zoeken</label>
                <input data-live-search type="text" name="search" class="form-control" placeholder="Certificaatnummer of bedrijfsnaam..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Alle statussen</option>
                    <?php foreach ($statusLabels as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="margin:0;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <a href="<?= $B ?>/certificates/index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-list"></i> Certificaten (<?= count($certs) ?>)</h3></div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($certs)): ?>
        <div class="empty-state" style="padding:3rem;text-align:center;">
            <i class="fas fa-award" style="font-size:3rem;color:var(--gray-300);margin-bottom:1rem;display:block;"></i>
            <h3>Geen certificaten gevonden</h3>
            <a href="<?= $B ?>/certificates/add.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nieuw Certificaat</a>
        </div>
        <?php else: ?>
        <table class="table searchable-table">
            <thead>
                <tr>
                    <th>Certificaatnummer</th>
                    <th>Bedrijf</th>
                    <th>Uitgegeven</th>
                    <th>Vervalt</th>
                    <th>Standaard</th>
                    <th>Status</th>
                    <th>Acties</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($certs as $c): ?>
                <?php
                $expiry = strtotime($c['expiry_date']);
                $daysLeft = round(($expiry - time()) / 86400);
                ?>
                <tr>
                    <td><code><?= sanitize($c['certificate_number']) ?></code></td>
                    <td>
                        <?php if ($c['client_id']): ?>
                        <a href="<?= $B ?>/clients/view.php?id=<?= $c['client_id'] ?>"><?= sanitize($c['company_name'] ?? '—') ?></a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?= date('d-m-Y', strtotime($c['issue_date'])) ?></td>
                    <td>
                        <span class="<?= $daysLeft < 0 ? 'text-danger' : ($daysLeft < 60 ? 'text-warning' : '') ?>">
                            <?= date('d-m-Y', $expiry) ?>
                            <?php if ($daysLeft < 90 && $daysLeft > 0): ?><small>(<?= $daysLeft ?>d)</small><?php endif; ?>
                            <?php if ($daysLeft < 0): ?><small>(Verlopen)</small><?php endif; ?>
                        </span>
                    </td>
                    <td><?= sanitize($c['halal_standard'] ?? '—') ?></td>
                    <td><span class="badge badge-<?= $statusColors[$c['status']] ?? 'secondary' ?>"><?= $statusLabels[$c['status']] ?? $c['status'] ?></span></td>
                    <td>
                        <div class="action-buttons">
                            <a href="<?= $B ?>/certificates/view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                            <a href="<?= $B ?>/certificates/edit.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                            <a href="<?= $B ?>/certificates/print.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-secondary" target="_blank"><i class="fas fa-print"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
