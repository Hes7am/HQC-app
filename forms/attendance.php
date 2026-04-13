<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Audit Attendance List';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <span>Audit Attendance</span>';
// header will be included after POST handling to allow redirects before output

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$preClientId = (int)($_GET['client_id'] ?? 0);
$record = [];
$errors = [];

if ($id) {
    $stmt = $db->prepare("SELECT * FROM audit_attendance WHERE id = ?");
    $stmt->execute([$id]);
    $record = $stmt->fetch();
}

$clients = $db->query("SELECT id, company_name FROM clients ORDER BY company_name")->fetchAll();
$audits = $db->query("SELECT id, company_name, audit_date FROM audit_plans ORDER BY audit_date DESC LIMIT 50")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'audit_plan_id' => (int)($_POST['audit_plan_id'] ?? 0) ?: null,
        'client_id' => (int)$_POST['client_id'] ?: null,
        'company_name' => trim($_POST['company_name'] ?? ''),
        'audit_date' => $_POST['audit_date'] ?: date('Y-m-d'),
        'audit_location' => trim($_POST['audit_location'] ?? ''),
        'audit_type' => $_POST['audit_type'] ?? 'initial',
        'opening_meeting_time' => $_POST['opening_meeting_time'] ?? '',
        'closing_meeting_time' => $_POST['closing_meeting_time'] ?? '',
        'lead_auditor' => trim($_POST['lead_auditor'] ?? ''),
        'co_auditor' => trim($_POST['co_auditor'] ?? ''),
        'attendees_json' => json_encode($_POST['attendees'] ?? []),
        'remarks' => trim($_POST['remarks'] ?? ''),
        'form_status' => $_POST['form_status'] ?? 'draft',
        'created_by' => $_SESSION['user_id'],
    ];

    if (empty($data['company_name'])) $errors[] = t('company_name_required');

    if (empty($errors)) {
        // Ensure we only INSERT/UPDATE columns that actually exist in the table
        try {
            $colsRes = $db->query("SHOW COLUMNS FROM audit_attendance")->fetchAll(PDO::FETCH_ASSOC);
            $allowedCols = array_column($colsRes, 'Field');
        } catch (Exception $e) {
            $allowedCols = array_keys($data);
        }
        $data = array_intersect_key($data, array_flip($allowedCols));

        if ($id) {
            $sets = [];
            foreach (array_keys($data) as $k) $sets[] = "$k=?";
            $stmt = $db->prepare("UPDATE audit_attendance SET " . implode(',', $sets) . " WHERE id=?");
            $params = array_values($data); $params[] = $id;
            $stmt->execute($params);
        } else {
            $cols = implode(', ', array_keys($data));
            $ph = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $db->prepare("INSERT INTO audit_attendance ($cols) VALUES ($ph)");
            $stmt->execute(array_values($data));
            $id = $db->lastInsertId();
        }
        setFlash('success', 'Audit Attendance opgeslagen.');
        if (($_POST['action'] ?? '') === 'print') {
            header("Location: " . BASE_URL . "/forms/attendance.php?id=$id&print=1"); exit;
        }
        // Redirect back to the Audit Attendance records list after saving
        header("Location: " . BASE_URL . "/records/audit_attendance.php"); exit;
    }
}

$d = !empty($record) ? $record : ($_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : []);
$attendees = [];
if (!empty($d['attendees_json'])) {
    $attendees = json_decode($d['attendees_json'], true) ?? [];
}
if (empty($attendees)) {
    $attendees = array_fill(0, 8, ['name' => '', 'position' => '', 'organization' => '', 'signature' => '']);
}

// PRINT MODE
if (isset($_GET['print']) && $id):
?>
<!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8"><title>Audit Attendance - HQC</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:Arial,sans-serif;font-size:10pt;padding:15mm;}
.hdr{text-align:center;border-bottom:2px solid #1B5E20;padding-bottom:4mm;margin-bottom:6mm;}
.hdr-title{font-size:16pt;font-weight:bold;color:#1B5E20;}
h3{color:#1B5E20;margin:5mm 0 3mm;font-size:11pt;}
table{width:100%;border-collapse:collapse;margin:3mm 0;}
th,td{border:1px solid #ccc;padding:2.5mm;font-size:9.5pt;}
th{background:#f0f7f0;color:#1B5E20;font-weight:bold;}
.info-table th{width:40%;}
@media print{.no-print{display:none;}}
</style></head><body>
<div class="no-print" style="text-align:center;padding:8px;background:#f5f5f5;margin-bottom:10px;">
<button onclick="window.print()" style="background:#1B5E20;color:#fff;border:none;padding:8px 24px;border-radius:4px;cursor:pointer;">🖨️ Afdrukken</button>
<a href="<?= $B ?>/forms/attendance.php?id=<?= $id ?>" style="margin-left:10px;color:#1B5E20;">← Terug</a>
</div>
<div class="hdr">
    <div class="hdr-title">HQC — HALAL QUALITY CONTROL</div>
    <div style="font-size:13pt;font-weight:bold;margin-top:2mm;">AUDIT ATTENDANCE LIST</div>
    <div style="font-size:9pt;color:#888;margin-top:1mm;">Ref: HQC-NL-<?= date('Y') ?></div>
</div>
<table class="info-table">
<tr><th>Bedrijfsnaam</th><td><?= htmlspecialchars($d['company_name'] ?? '') ?></td><th>Auditdatum</th><td><?= !empty($d['audit_date']) ? date('d-m-Y', strtotime($d['audit_date'])) : '' ?></td></tr>
<tr><th>Locatie</th><td><?= htmlspecialchars($d['audit_location'] ?? '') ?></td><th>Audit Type</th><td><?= ucfirst($d['audit_type'] ?? '') ?></td></tr>
<tr><th>Lead Auditor</th><td><?= htmlspecialchars($d['lead_auditor'] ?? '') ?></td><th>Co-Auditor</th><td><?= htmlspecialchars($d['co_auditor'] ?? '') ?></td></tr>
<tr><th>Opening Meeting</th><td><?= htmlspecialchars($d['opening_meeting_time'] ?? '') ?></td><th>Closing Meeting</th><td><?= htmlspecialchars($d['closing_meeting_time'] ?? '') ?></td></tr>
</table>
<h3>Aanwezigen / Attendees</h3>
<table>
<thead><tr><th>#</th><th>Naam / Name</th><th>Functie / Position</th><th>Organisatie / Organization</th><th>Handtekening / Signature</th></tr></thead>
<tbody>
<?php foreach ($attendees as $i => $att): ?>
<tr>
    <td><?= $i + 1 ?></td>
    <td><?= htmlspecialchars($att['name'] ?? '') ?></td>
    <td><?= htmlspecialchars($att['position'] ?? '') ?></td>
    <td><?= htmlspecialchars($att['organization'] ?? '') ?></td>
    <td style="min-width:40mm;">&nbsp;</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php if (!empty($d['remarks'])): ?>
<h3>Opmerkingen</h3>
<p><?= nl2br(htmlspecialchars($d['remarks'])) ?></p>
<?php endif; ?>
</body></html>
<?php exit; endif; ?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-users"></i> Audit Attendance List</h1>
    </div>
    <div class="page-header-right">
        <?php if ($id): ?>
        <a href="<?= $B ?>/forms/attendance.php?id=<?= $id ?>&print=1" class="btn btn-secondary" target="_blank"><i class="fas fa-print"></i> Afdrukken</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul style="margin:0;padding-left:1.5rem;"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="POST" id="attendanceForm">
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle"></i> Auditgegevens</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label"><?= t('client_label') ?></label>
                    <select name="client_id" class="form-control">
                        <option value=""><?= t('select_client') ?></option>
                        <?php foreach ($clients as $cl): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($d['client_id'] ?? $preClientId) == $cl['id'] ? 'selected' : '' ?>><?= sanitize($cl['company_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required"><?= t('company_name') ?></label>
                    <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($d['company_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('audit_date_label') ?></label>
                    <input type="date" name="audit_date" class="form-control" value="<?= $d['audit_date'] ?? date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('location_label') ?></label>
                    <input type="text" name="audit_location" class="form-control" value="<?= htmlspecialchars($d['audit_location'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('audit_type_label') ?></label>
                    <select name="audit_type" class="form-control">
                        <option value="initial" <?= ($d['audit_type'] ?? 'initial') === 'initial' ? 'selected' : '' ?>>Initial Audit</option>
                        <option value="stage1" <?= ($d['audit_type'] ?? '') === 'stage1' ? 'selected' : '' ?>>Stage 1 Audit</option>
                        <option value="stage2" <?= ($d['audit_type'] ?? '') === 'stage2' ? 'selected' : '' ?>>Stage 2 Audit</option>
                        <option value="surveillance" <?= ($d['audit_type'] ?? '') === 'surveillance' ? 'selected' : '' ?>>Surveillance Audit</option>
                        <option value="renewal" <?= ($d['audit_type'] ?? '') === 'renewal' ? 'selected' : '' ?>>Renewal Audit</option>
                        <option value="special" <?= ($d['audit_type'] ?? '') === 'special' ? 'selected' : '' ?>>Special Audit</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('lead_auditor') ?></label>
                    <input type="text" name="lead_auditor" class="form-control" value="<?= htmlspecialchars($d['lead_auditor'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('co_auditor') ?></label>
                    <input type="text" name="co_auditor" class="form-control" value="<?= htmlspecialchars($d['co_auditor'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('opening_meeting_time_label') ?></label>
                    <input type="time" name="opening_meeting_time" class="form-control" value="<?= $d['opening_meeting_time'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('closing_meeting_time_label') ?></label>
                    <input type="time" name="closing_meeting_time" class="form-control" value="<?= $d['closing_meeting_time'] ?? '' ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-users"></i> <?= t('attendees_label') ?></h3>
            <button type="button" onclick="addAttendee()" class="btn btn-sm btn-outline"><i class="fas fa-plus"></i> <?= t('add_row') ?></button>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="table" id="attendeesTable">
                <thead>
                    <tr>
                        <th style="width:30px;">#</th>
                        <th><?= t('name') ?></th>
                        <th><?= t('position') ?></th>
                        <th><?= t('organization') ?></th>
                        <th style="width:40px;"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendees as $i => $att): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                                <td>
                                    <select name="attendees[<?= $i ?>][name]" class="form-control form-control-sm">
                                        <?php
                                        $attNames = [
                                            'Ahmad alchaman',
                                            'Anis',
                                            'Dewi',
                                            'Falko Ibrahim Evers',
                                            'Ghassan',
                                            'Ibrahim Akkari',
                                            'Laila',
                                            'Mawar',
                                            'Moshaman',
                                            'Mustafa Alshaman',
                                            'Reinergeelen',
                                            'Safwan Murshed',
                                            'Tarik Azouau Tajja',
                                            'Tariq',
                                            'Wasim Alchaman'
                                        ];
                                        $emptySel = trim($att['name'] ?? '') === '' ? 'selected' : '';
                                        ?>
                                        <option value="" <?= $emptySel ?>><?= t('choose') ?></option>
                                        <?php foreach ($attNames as $an):
                                            $sel = (trim($att['name'] ?? '') === $an) ? 'selected' : '';
                                        ?>
                                        <option value="<?= htmlspecialchars($an) ?>" <?= $sel ?>><?= htmlspecialchars($an) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                        <td><input type="text" name="attendees[<?= $i ?>][position]" class="form-control form-control-sm" value="<?= htmlspecialchars($att['position'] ?? '') ?>"></td>
                        <td><input type="text" name="attendees[<?= $i ?>][organization]" class="form-control form-control-sm" value="<?= htmlspecialchars($att['organization'] ?? '') ?>"></td>
                        <td><button type="button" onclick="this.closest('tr').remove();renumberRows()" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-body">
            <div class="form-group">
                <label class="form-label"><?= t('remarks') ?></label>
                <textarea name="remarks" class="form-control" rows="3"><?= htmlspecialchars($d['remarks'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <div class="form-actions" style="margin-top:2rem;display:flex;gap:1rem;justify-content:flex-end;">
        <select name="form_status" class="form-control" style="width:auto;">
            <option value="draft" <?= ($d['form_status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>><?= t('draft') ?></option>
            <option value="submitted" <?= ($d['form_status'] ?? '') === 'submitted' ? 'selected' : '' ?>><?= t('submitted') ?></option>
        </select>
        <button type="submit" name="action" value="save" class="btn btn-primary"><i class="fas fa-save"></i> <?= t('save') ?></button>
        <button type="submit" name="action" value="print" class="btn btn-secondary"><i class="fas fa-print"></i> <?= t('save_and_print') ?></button>
    </div>
</form>

<script>
let rowCount = <?= count($attendees) ?>;
function addAttendee() {
    const tbody = document.querySelector('#attendeesTable tbody');
    const tr = document.createElement('tr');
    const options = `<?php
        // Build options HTML for JS insertion (escaped)
        $opts = '<option value="">' . htmlspecialchars(t('choose'), ENT_QUOTES) . '</option>';
        $attNames = [
            'Ahmad alchaman',
            'Anis',
            'Dewi',
            'Falko Ibrahim Evers',
            'Ghassan',
            'Ibrahim Akkari',
            'Laila',
            'Mawar',
            'Moshaman',
            'Mustafa Alshaman',
            'Reinergeelen',
            'Safwan Murshed',
            'Tarik Azouau Tajja',
            'Tariq',
            'Wasim Alchaman'
        ];
        foreach ($attNames as $an) {
            $opts .= '<option value="' . htmlspecialchars($an, ENT_QUOTES) . '">' . htmlspecialchars($an) . '</option>';
        }
        echo addslashes($opts);
    ?>`;
    tr.innerHTML = `<td>${rowCount + 1}</td>
        <td><select name="attendees[${rowCount}][name]" class="form-control form-control-sm">${options}</select></td>
        <td><input type="text" name="attendees[${rowCount}][position]" class="form-control form-control-sm"></td>
        <td><input type="text" name="attendees[${rowCount}][organization]" class="form-control form-control-sm"></td>
        <td><button type="button" onclick="this.closest('tr').remove();renumberRows()" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button></td>`;
    tbody.appendChild(tr);
    rowCount++;
}
function renumberRows() {
    document.querySelectorAll('#attendeesTable tbody tr').forEach((tr, i) => {
        tr.cells[0].textContent = i + 1;
        tr.querySelectorAll('input, select').forEach(inp => {
            inp.name = inp.name.replace(/\[\d+\]/, `[${i}]`);
        });
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
