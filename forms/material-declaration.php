<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Material Declaration (F0439)';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <span>Material Declaration</span>';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$preClientId = (int)($_GET['client_id'] ?? 0);
$record = [];
$errors = [];

if ($id) {
    $stmt = $db->prepare("SELECT * FROM material_declarations WHERE id = ?");
    $stmt->execute([$id]);
    $record = $stmt->fetch();
}

$clients = $db->query("SELECT id, company_name FROM clients ORDER BY company_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'client_id' => (int)$_POST['client_id'] ?: null,
        'company_name' => trim($_POST['company_name'] ?? ''),
        'material_name' => trim($_POST['material_name'] ?? ''),
        'material_code' => trim($_POST['material_code'] ?? ''),
        'material_type' => $_POST['material_type'] ?? 'raw_material',
        'supplier_name' => trim($_POST['supplier_name'] ?? ''),
        'supplier_country' => trim($_POST['supplier_country'] ?? ''),
        'supplier_cert_number' => trim($_POST['supplier_cert_number'] ?? ''),
        'animal_origin' => isset($_POST['animal_origin']) ? 1 : 0,
        'animal_species' => trim($_POST['animal_species'] ?? ''),
        'slaughter_method' => trim($_POST['slaughter_method'] ?? ''),
        'alcohol_content' => isset($_POST['alcohol_content']) ? 1 : 0,
        'alcohol_percentage' => trim($_POST['alcohol_percentage'] ?? ''),
        'halal_status' => $_POST['halal_status'] ?? 'halal',
        'halal_cert_attached' => isset($_POST['halal_cert_attached']) ? 1 : 0,
        'remarks' => trim($_POST['remarks'] ?? ''),
        'form_status' => $_POST['form_status'] ?? 'draft',
        'created_by' => $_SESSION['user_id'],
    ];

    if (empty($data['company_name'])) $errors[] = 'Bedrijfsnaam is verplicht.';
    if (empty($data['material_name'])) $errors[] = 'Materiaalname is verplicht.';

    if (empty($errors)) {
        if ($id) {
            $sets = [];
            foreach (array_keys($data) as $k) $sets[] = "$k=?";
            $stmt = $db->prepare("UPDATE material_declarations SET " . implode(',', $sets) . " WHERE id=?");
            $params = array_values($data); $params[] = $id;
            $stmt->execute($params);
        } else {
            $cols = implode(', ', array_keys($data));
            $ph = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $db->prepare("INSERT INTO material_declarations ($cols) VALUES ($ph)");
            $stmt->execute(array_values($data));
            $id = $db->lastInsertId();
        }
        setFlash('success', 'Material Declaration opgeslagen.');
        if (($_POST['action'] ?? '') === 'print') {
            header("Location: " . BASE_URL . "/forms/material-declaration.php?id=$id&print=1"); exit;
        }
        header("Location: " . BASE_URL . "/forms/material-declaration.php?id=$id"); exit;
    }
}

$d = !empty($record) ? $record : ($_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : []);
if (empty($d) && $preClientId) {
    $cl = $db->prepare("SELECT company_name FROM clients WHERE id=?");
    $cl->execute([$preClientId]);
    $clData = $cl->fetch();
    if ($clData) { $d['client_id'] = $preClientId; $d['company_name'] = $clData['company_name']; }
}

// PRINT MODE
if (isset($_GET['print']) && $id):
?>
<!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8"><title>Material Declaration - F0439</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:Arial,sans-serif;font-size:10pt;padding:15mm;}
.hdr{text-align:center;border-bottom:2px solid #1B5E20;padding-bottom:4mm;margin-bottom:6mm;}
.hdr-title{font-size:16pt;font-weight:bold;color:#1B5E20;}
h3{color:#1B5E20;margin:5mm 0 3mm;font-size:11pt;}
table{width:100%;border-collapse:collapse;margin:3mm 0;}
th,td{border:1px solid #ccc;padding:2.5mm;font-size:9.5pt;}
th{background:#f0f7f0;color:#1B5E20;font-weight:bold;width:40%;}
.check{display:inline-block;width:12px;height:12px;border:1px solid #333;margin-right:4px;text-align:center;line-height:12px;font-size:8pt;}
.checked{background:#1B5E20;color:#fff;}
.sig-area{display:flex;justify-content:space-between;margin-top:12mm;}
.sig-block{flex:1;text-align:center;}
.sig-line{border-top:1px solid #333;padding-top:2mm;font-size:9pt;}
@media print{.no-print{display:none;}}
</style></head><body>
<div class="no-print" style="text-align:center;padding:8px;background:#f5f5f5;margin-bottom:10px;">
<button onclick="window.print()" style="background:#1B5E20;color:#fff;border:none;padding:8px 24px;border-radius:4px;cursor:pointer;">🖨️ Afdrukken</button>
<a href="<?= $B ?>/forms/material-declaration.php?id=<?= $id ?>" style="margin-left:10px;color:#1B5E20;">← Terug</a>
</div>
<div class="hdr">
    <div class="hdr-title">HQC — HALAL QUALITY CONTROL</div>
    <div style="font-size:13pt;font-weight:bold;margin-top:2mm;">MATERIAL DECLARATION FORM</div>
    <div style="font-size:9pt;color:#888;margin-top:1mm;">Form Code: F0439 | Ref: HQC-NL-<?= date('Y') ?></div>
</div>
<table>
<tr><th>Bedrijfsnaam</th><td><?= htmlspecialchars($d['company_name'] ?? '') ?></td></tr>
<tr><th>Materiaalname</th><td><?= htmlspecialchars($d['material_name'] ?? '') ?></td></tr>
<tr><th>Materiaalcode</th><td><?= htmlspecialchars($d['material_code'] ?? '') ?></td></tr>
<tr><th>Type materiaal</th><td><?= ucfirst(str_replace('_',' ',$d['material_type'] ?? '')) ?></td></tr>
<tr><th>Leverancier</th><td><?= htmlspecialchars($d['supplier_name'] ?? '') ?></td></tr>
<tr><th>Land van herkomst</th><td><?= htmlspecialchars($d['supplier_country'] ?? '') ?></td></tr>
<tr><th>Halal cert. nr. leverancier</th><td><?= htmlspecialchars($d['supplier_cert_number'] ?? '') ?></td></tr>
<tr><th>Halal Status</th><td><strong><?= strtoupper($d['halal_status'] ?? 'HALAL') ?></strong></td></tr>
</table>
<h3>Dierlijke Oorsprong / Animal Origin</h3>
<div><span class="check <?= !empty($d['animal_origin']) ? 'checked' : '' ?>"><?= !empty($d['animal_origin']) ? '✓' : '' ?></span> Bevat dierlijke ingrediënten</div>
<?php if (!empty($d['animal_origin'])): ?>
<p style="margin-top:2mm;">Diersoort: <?= htmlspecialchars($d['animal_species'] ?? '') ?> | Slachtmethode: <?= htmlspecialchars($d['slaughter_method'] ?? '') ?></p>
<?php endif; ?>
<h3>Alcohol</h3>
<div><span class="check <?= !empty($d['alcohol_content']) ? 'checked' : '' ?>"><?= !empty($d['alcohol_content']) ? '✓' : '' ?></span> Bevat alcohol</div>
<?php if (!empty($d['alcohol_content'])): ?>
<p style="margin-top:2mm;">Percentage: <?= htmlspecialchars($d['alcohol_percentage'] ?? '') ?>%</p>
<?php endif; ?>
<h3>Halal Certificaat bijgevoegd</h3>
<div><span class="check <?= !empty($d['halal_cert_attached']) ? 'checked' : '' ?>"><?= !empty($d['halal_cert_attached']) ? '✓' : '' ?></span> Halal certificaat leverancier bijgevoegd</div>
<?php if (!empty($d['remarks'])): ?>
<h3>Opmerkingen</h3>
<p><?= nl2br(htmlspecialchars($d['remarks'])) ?></p>
<?php endif; ?>
<div class="sig-area">
    <div class="sig-block"><div class="sig-line">Naam klant<br>Datum: ___________</div></div>
    <div class="sig-block"><div class="sig-line">HQC Auditor<br>Datum: ___________</div></div>
</div>
</body></html>
<?php exit; endif; ?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-boxes"></i> Material Declaration <span class="form-code-badge">F0439</span></h1>
    </div>
    <div class="page-header-right">
        <?php if ($id): ?>
        <a href="<?= $B ?>/forms/material-declaration.php?id=<?= $id ?>&print=1" class="btn btn-secondary" target="_blank"><i class="fas fa-print"></i> Afdrukken</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul style="margin:0;padding-left:1.5rem;"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="POST">
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-building"></i> Bedrijfs- en Materiaalgegevens</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Klant</label>
                    <select name="client_id" class="form-control">
                        <option value="">— Selecteer klant —</option>
                        <?php foreach ($clients as $cl): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($d['client_id'] ?? $preClientId) == $cl['id'] ? 'selected' : '' ?>><?= sanitize($cl['company_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required">Bedrijfsnaam</label>
                    <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($d['company_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label required">Materiaalname</label>
                    <input type="text" name="material_name" class="form-control" value="<?= htmlspecialchars($d['material_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Materiaalcode</label>
                    <input type="text" name="material_code" class="form-control" value="<?= htmlspecialchars($d['material_code'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Type materiaal</label>
                    <select name="material_type" class="form-control">
                        <option value="raw_material" <?= ($d['material_type'] ?? 'raw_material') === 'raw_material' ? 'selected' : '' ?>>Grondstof</option>
                        <option value="additive" <?= ($d['material_type'] ?? '') === 'additive' ? 'selected' : '' ?>>Additief / E-nummer</option>
                        <option value="processing_aid" <?= ($d['material_type'] ?? '') === 'processing_aid' ? 'selected' : '' ?>>Verwerkingshulpstof</option>
                        <option value="packaging" <?= ($d['material_type'] ?? '') === 'packaging' ? 'selected' : '' ?>>Verpakkingsmateriaal</option>
                        <option value="other" <?= ($d['material_type'] ?? '') === 'other' ? 'selected' : '' ?>>Overig</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Halal Status</label>
                    <select name="halal_status" class="form-control">
                        <option value="halal" <?= ($d['halal_status'] ?? 'halal') === 'halal' ? 'selected' : '' ?>>✅ Halal</option>
                        <option value="mashbooh" <?= ($d['halal_status'] ?? '') === 'mashbooh' ? 'selected' : '' ?>>⚠️ Mashbooh</option>
                        <option value="haram" <?= ($d['halal_status'] ?? '') === 'haram' ? 'selected' : '' ?>>❌ Haram</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-truck"></i> Leveranciersinformatie</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Naam leverancier</label>
                    <input type="text" name="supplier_name" class="form-control" value="<?= htmlspecialchars($d['supplier_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Land van herkomst</label>
                    <input type="text" name="supplier_country" class="form-control" value="<?= htmlspecialchars($d['supplier_country'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Halal cert. nr. leverancier</label>
                    <input type="text" name="supplier_cert_number" class="form-control" value="<?= htmlspecialchars($d['supplier_cert_number'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-exclamation-circle"></i> Kritische Punten</h3></div>
        <div class="card-body">
            <div class="form-check" style="margin-bottom:1rem;">
                <input type="checkbox" name="animal_origin" id="animal_origin" class="form-check-input" value="1" <?= !empty($d['animal_origin']) ? 'checked' : '' ?> onchange="toggleAnimal(this)">
                <label for="animal_origin" class="form-check-label"><strong>Bevat dierlijke ingrediënten</strong></label>
            </div>
            <div id="animalFields" style="<?= empty($d['animal_origin']) ? 'display:none;' : '' ?>margin-left:1.5rem;margin-bottom:1rem;">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Diersoort</label>
                        <input type="text" name="animal_species" class="form-control" placeholder="bijv. Rund, Kip, Lam" value="<?= htmlspecialchars($d['animal_species'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Slachtmethode</label>
                        <select name="slaughter_method" class="form-control">
                            <option value="">— Selecteer —</option>
                            <option value="Halal slaughter" <?= ($d['slaughter_method'] ?? '') === 'Halal slaughter' ? 'selected' : '' ?>>Halal slacht</option>
                            <option value="Mechanical slaughter" <?= ($d['slaughter_method'] ?? '') === 'Mechanical slaughter' ? 'selected' : '' ?>>Mechanisch geslacht</option>
                            <option value="Not applicable" <?= ($d['slaughter_method'] ?? '') === 'Not applicable' ? 'selected' : '' ?>>Niet van toepassing</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="form-check" style="margin-bottom:1rem;">
                <input type="checkbox" name="alcohol_content" id="alcohol_content" class="form-check-input" value="1" <?= !empty($d['alcohol_content']) ? 'checked' : '' ?> onchange="toggleAlcohol(this)">
                <label for="alcohol_content" class="form-check-label"><strong>Bevat alcohol</strong></label>
            </div>
            <div id="alcoholFields" style="<?= empty($d['alcohol_content']) ? 'display:none;' : '' ?>margin-left:1.5rem;margin-bottom:1rem;">
                <div class="form-group" style="max-width:200px;">
                    <label class="form-label">Alcoholpercentage (%)</label>
                    <input type="text" name="alcohol_percentage" class="form-control" value="<?= htmlspecialchars($d['alcohol_percentage'] ?? '') ?>">
                </div>
            </div>
            <div class="form-check">
                <input type="checkbox" name="halal_cert_attached" id="halal_cert_attached" class="form-check-input" value="1" <?= !empty($d['halal_cert_attached']) ? 'checked' : '' ?>>
                <label for="halal_cert_attached" class="form-check-label">Halal certificaat leverancier bijgevoegd</label>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-body">
            <div class="form-group">
                <label class="form-label">Opmerkingen</label>
                <textarea name="remarks" class="form-control" rows="3"><?= htmlspecialchars($d['remarks'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <div class="form-actions" style="margin-top:2rem;display:flex;gap:1rem;justify-content:flex-end;">
        <select name="form_status" class="form-control" style="width:auto;">
            <option value="draft" <?= ($d['form_status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Concept</option>
            <option value="submitted" <?= ($d['form_status'] ?? '') === 'submitted' ? 'selected' : '' ?>>Ingediend</option>
            <option value="approved" <?= ($d['form_status'] ?? '') === 'approved' ? 'selected' : '' ?>>Goedgekeurd</option>
        </select>
        <button type="submit" name="action" value="save" class="btn btn-primary"><i class="fas fa-save"></i> Opslaan</button>
        <button type="submit" name="action" value="print" class="btn btn-secondary"><i class="fas fa-print"></i> Opslaan &amp; Afdrukken</button>
    </div>
</form>

<script>
function toggleAnimal(cb) { document.getElementById('animalFields').style.display = cb.checked ? 'block' : 'none'; }
function toggleAlcohol(cb) { document.getElementById('alcoholFields').style.display = cb.checked ? 'block' : 'none'; }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
