<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Audit Attendance Records';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / <span>Audit Attendance</span>';
requireAdminOrAuditor();
$db = getDB();

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delId = (int)$_POST['delete_id'];
    if ($delId) {
        $stmtDel = $db->prepare("DELETE FROM audit_attendance WHERE id = ?");
        $stmtDel->execute([$delId]);
        setFlash('success', 'Audit Attendance verwijderd.');
    }
    header('Location: ' . BASE_URL . '/records/audit_attendance.php');
    exit;
}

$stmt = $db->query("SELECT a.*, c.company_name, c.client_code FROM audit_attendance a LEFT JOIN clients c ON a.client_id = c.id ORDER BY a.audit_date DESC, a.id DESC");
$rows = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-users"></i> Audit Attendance</h1>
        <p class="page-subtitle">Overzicht van opgeslagen Audit Attendance lijsten</p>
    </div>
    <div>
        <a href="<?= BASE_URL ?>/forms/attendance.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nieuw Attendance</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Company</th>
                    <th>Audit Date</th>
                    <th>Location</th>
                    <th>Lead Auditor</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="8">Geen records gevonden.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <td><?= sanitize($r['client_code'] ?? '') ?></td>
                    <td><?= sanitize($r['company_name'] ?? '') ?></td>
                    <td><?= !empty($r['audit_date']) ? date('d M Y', strtotime($r['audit_date'])) : '—' ?></td>
                    <td><?= sanitize($r['audit_location'] ?? '') ?></td>
                    <td><?= sanitize($r['lead_auditor'] ?? '') ?></td>
                    <td><?= sanitize($r['form_status'] ?? '') ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>/forms/attendance.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline">View</a>
                        <a href="<?= BASE_URL ?>/forms/attendance.php?id=<?= (int)$r['id'] ?>&print=1" target="_blank" class="btn btn-sm btn-secondary">Print</a>
                        <form method="POST" style="display:inline-block;margin-left:6px;" onsubmit="return confirm('Weet je zeker dat je dit Attendance record wilt verwijderen?');">
                            <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Verwijder</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php';
