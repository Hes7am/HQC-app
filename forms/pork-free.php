<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Pork-Free Declaration (F0451)';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <span>Pork-Free Declaration</span>';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$preClientId = (int)($_GET['client_id'] ?? 0);
$record = [];
$errors = [];

if ($id) {
    $stmt = $db->prepare("SELECT * FROM pork_free_declarations WHERE id = ?");
    $stmt->execute([$id]);
    $record = $stmt->fetch();
}

$clients = $db->query("SELECT id, company_name FROM clients ORDER BY company_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'client_id' => (int)$_POST['client_id'] ?: null,
        'company_name' => trim($_POST['company_name'] ?? ''),
        'company_address' => trim($_POST['company_address'] ?? ''),
        'contact_person' => trim($_POST['contact_person'] ?? ''),
        'declaration_date' => $_POST['declaration_date'] ?: date('Y-m-d'),
        'product_name' => trim($_POST['product_name'] ?? ''),
        'product_description' => trim($_POST['product_description'] ?? ''),
        'ingredients' => trim($_POST['ingredients'] ?? ''),
        'no_pork_ingredients' => isset($_POST['no_pork_ingredients']) ? 1 : 0,
        'no_pork_derivatives' => isset($_POST['no_pork_derivatives']) ? 1 : 0,
        'no_cross_contamination' => isset($_POST['no_cross_contamination']) ? 1 : 0,
        'separate_storage' => isset($_POST['separate_storage']) ? 1 : 0,
        'separate_processing' => isset($_POST['separate_processing']) ? 1 : 0,
        'signatory_name' => trim($_POST['signatory_name'] ?? ''),
        'signatory_position' => trim($_POST['signatory_position'] ?? ''),
        'signatory_date' => $_POST['signatory_date'] ?: date('Y-m-d'),
        'remarks' => trim($_POST['remarks'] ?? ''),
        'form_status' => $_POST['form_status'] ?? 'draft',
        'created_by' => $_SESSION['user_id'],
    ];

    if (empty($data['company_name'])) $errors[] = 'Bedrijfsnaam is verplicht.';

    if (empty($errors)) {
        if ($id) {
            $sets = [];
            foreach (array_keys($data) as $k) $sets[] = "$k=?";
            $stmt = $db->prepare("UPDATE pork_free_declarations SET " . implode(',',$sets) . " WHERE id=?");
            $params = array_values($data); $params[] = $id;
            $stmt->execute($params);
        } else {
            $cols = implode(', ', array_keys($data));
            $ph = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $db->prepare("INSERT INTO pork_free_declarations ($cols) VALUES ($ph)");
            $stmt->execute(array_values($data));
            $id = $db->lastInsertId();
        }
        setFlash('success', 'Pork-Free Declaration opgeslagen.');
        if (($_POST['action'] ?? '') === 'print') {
            header("Location: " . BASE_URL . "/forms/pork-free.php?id=$id&print=1"); exit;
        }
        header("Location: " . BASE_URL . "/forms/pork-free.php?id=$id"); exit;
    }
}

$d = !empty($record) ? $record : ($_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : []);
if (empty($d) && $preClientId) {
    $cl = $db->prepare("SELECT company_name, address, city, contact_person FROM clients WHERE id=?");
    $cl->execute([$preClientId]);
    $clData = $cl->fetch();
    if ($clData) {
        $d['client_id'] = $preClientId;
        $d['company_name'] = $clData['company_name'];
        $d['company_address'] = ($clData['address'] ?? '') . ', ' . ($clData['city'] ?? '');
        $d['contact_person'] = $clData['contact_person'] ?? '';
    }
}

// PRINT MODE
if (isset($_GET['print']) && $id):
?>
<!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8"><title>Pork-Free Declaration - F0451</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:Arial,sans-serif;font-size:11pt;padding:15mm;}
.hdr{text-align:center;border-bottom:2px solid #1B5E20;padding-bottom:5mm;margin-bottom:8mm;}
.hdr-title{font-size:18pt;font-weight:bold;color:#1B5E20;}
.hdr-sub{font-size:11pt;color:#555;}
.form-code{font-size:9pt;color:#888;margin-top:2mm;}
h3{color:#1B5E20;margin:6mm 0 3mm;font-size:12pt;}
.field{margin-bottom:3mm;display:flex;gap:5mm;}
.fl{font-weight:bold;min-width:50mm;color:#333;}
.fv{flex:1;border-bottom:1px solid #ccc;padding-bottom:1mm;}
.check-row{display:flex;align-items:center;gap:3mm;margin-bottom:3mm;}
.box{width:14px;height:14px;border:1.5px solid #333;display:inline-flex;align-items:center;justify-content:center;font-size:10pt;}
.box.checked{background:#1B5E20;color:#fff;}
.sig-area{display:flex;justify-content:space-between;margin-top:15mm;gap:10mm;}
.sig-block{flex:1;text-align:center;}
.sig-line{border-top:1px solid #333;padding-top:2mm;font-size:9pt;}
@media print{.no-print{display:none;}}
</style></head><body>
<div class="no-print" style="text-align:center;padding:8px;background:#f5f5f5;margin-bottom:10px;">
<button onclick="window.print()" style="background:#1B5E20;color:#fff;border:none;padding:8px 24px;border-radius:4px;cursor:pointer;font-size:13px;">🖨️ Afdrukken</button>
<a href="<?= $B ?>/forms/pork-free.php?id=<?= $id ?>" style="margin-left:10px;color:#1B5E20;">← Terug naar formulier</a>
</div>
<div class="hdr">
    <div class="hdr-title">HQC — HALAL QUALITY CONTROL</div>
    <div class="hdr-sub">Pork-Free Declaration / Verklaring Varkensvrij</div>
    <div class="form-code">Form Code: F0451 | Ref: HQC-NL-<?= date('Y') ?></div>
</div>
<h3>Bedrijfsgegevens / Company Details</h3>
<div class="field"><span class="fl">Bedrijfsnaam:</span><span class="fv"><?= htmlspecialchars($d['company_name'] ?? '') ?></span></div>
<div class="field"><span class="fl">Adres:</span><span class="fv"><?= htmlspecialchars($d['company_address'] ?? '') ?></span></div>
<div class="field"><span class="fl">Contactpersoon:</span><span class="fv"><?= htmlspecialchars($d['contact_person'] ?? '') ?></span></div>
<div class="field"><span class="fl">Datum:</span><span class="fv"><?= $d['declaration_date'] ? date('d-m-Y', strtotime($d['declaration_date'])) : '' ?></span></div>
<h3>Productinformatie / Product Information</h3>
<div class="field"><span class="fl">Productnaam:</span><span class="fv"><?= htmlspecialchars($d['product_name'] ?? '') ?></span></div>
<div class="field"><span class="fl">Beschrijving:</span><span class="fv"><?= htmlspecialchars($d['product_description'] ?? '') ?></span></div>
<div class="field"><span class="fl">Ingrediënten:</span><span class="fv"><?= nl2br(htmlspecialchars($d['ingredients'] ?? '')) ?></span></div>
<h3>Verklaringen / Declarations</h3>
<?php
$checks = [
    'no_pork_ingredients' => 'Dit product bevat GEEN varkensvlees of varkensafgeleide ingrediënten / This product does NOT contain any pork or pork-derived ingredients',
    'no_pork_derivatives' => 'Dit product bevat GEEN varkensderivaten (gelatine, reuzel, etc.) / No pork derivatives (gelatin, lard, etc.)',
    'no_cross_contamination' => 'Er is GEEN risico op kruisbesmetting met varkensproducten / No risk of cross-contamination with pork',
    'separate_storage' => 'Producten worden apart opgeslagen van varkensproducten / Separate storage from pork products',
    'separate_processing' => 'Producten worden verwerkt op apparatuur die niet wordt gedeeld met varkensproducten / Separate processing equipment',
];
foreach ($checks as $key => $label): ?>
<div class="check-row">
    <span class="box <?= !empty($d[$key]) ? 'checked' : '' ?>"><?= !empty($d[$key]) ? '✓' : '' ?></span>
    <span><?= $label ?></span>
</div>
<?php endforeach; ?>
<?php if (!empty($d['remarks'])): ?>
<h3>Opmerkingen / Remarks</h3>
<p><?= nl2br(htmlspecialchars($d['remarks'])) ?></p>
<?php endif; ?>
<div class="sig-area">
    <div class="sig-block">
        <div class="sig-line">
            Naam: <?= htmlspecialchars($d['signatory_name'] ?? '') ?><br>
            Functie: <?= htmlspecialchars($d['signatory_position'] ?? '') ?><br>
            Datum: <?= !empty($d['signatory_date']) ? date('d-m-Y', strtotime($d['signatory_date'])) : '' ?>
        </div>
        <div style="font-size:9pt;color:#888;margin-top:2mm;">Handtekening klant / Client Signature</div>
    </div>
    <div class="sig-block">
        <div class="sig-line">
            Naam: _____________________<br>
            Functie: HQC Representative<br>
            Datum: ___________________
        </div>
        <div style="font-size:9pt;color:#888;margin-top:2mm;">HQC Handtekening / HQC Signature</div>
    </div>
</div>
</body></html>
<?php exit; endif; ?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-ban"></i> Pork-Free Declaration <span class="form-code-badge">F0451</span></h1>
    </div>
    <div class="page-header-right">
        <?php if ($id): ?>
        <a href="<?= $B ?>/forms/pork-free.php?id=<?= $id ?>&print=1" class="btn btn-secondary" target="_blank"><i class="fas fa-print"></i> Afdrukken</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul style="margin:0;padding-left:1.5rem;"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="POST">
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-building"></i> Bedrijfsgegevens</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Klant koppelen (optioneel)</label>
                    <select name="client_id" class="form-control" id="clientSelect" onchange="fillClientData(this)">
                        <option value="">— Selecteer klant —</option>
                        <?php foreach ($clients as $cl): ?>
                        <option value="<?= $cl['id'] ?>" data-name="<?= htmlspecialchars($cl['company_name']) ?>" <?= ($d['client_id'] ?? $preClientId) == $cl['id'] ? 'selected' : '' ?>>
                            <?= sanitize($cl['company_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Datum</label>
                    <input type="date" name="declaration_date" class="form-control" value="<?= $d['declaration_date'] ?? date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label required">Bedrijfsnaam</label>
                    <input type="text" name="company_name" id="companyName" class="form-control" value="<?= htmlspecialchars($d['company_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Contactpersoon</label>
                    <input type="text" name="contact_person" id="contactPerson" class="form-control" value="<?= htmlspecialchars($d['contact_person'] ?? '') ?>">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Adres</label>
                    <input type="text" name="company_address" id="companyAddress" class="form-control" value="<?= htmlspecialchars($d['company_address'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-box"></i> Productinformatie</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label required">Productnaam</label>
                    <input type="text" name="product_name" class="form-control" value="<?= htmlspecialchars($d['product_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Productbeschrijving</label>
                    <input type="text" name="product_description" class="form-control" value="<?= htmlspecialchars($d['product_description'] ?? '') ?>">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Ingrediënten / Ingredients</label>
                    <textarea name="ingredients" class="form-control" rows="4" placeholder="Lijst van ingrediënten..."><?= htmlspecialchars($d['ingredients'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-check-square"></i> Verklaringen / Declarations</h3></div>
        <div class="card-body">
            <?php
            $checkLabels = [
                'no_pork_ingredients' => 'Dit product bevat GEEN varkensvlees of varkensafgeleide ingrediënten',
                'no_pork_derivatives' => 'Dit product bevat GEEN varkensderivaten (gelatine, reuzel, etc.)',
                'no_cross_contamination' => 'Er is GEEN risico op kruisbesmetting met varkensproducten',
                'separate_storage' => 'Producten worden apart opgeslagen van varkensproducten',
                'separate_processing' => 'Producten worden verwerkt op apparatuur die niet wordt gedeeld met varkensproducten',
            ];
            foreach ($checkLabels as $key => $label): ?>
            <div class="form-check" style="margin-bottom:0.75rem;">
                <input type="checkbox" name="<?= $key ?>" id="<?= $key ?>" class="form-check-input" value="1" <?= !empty($d[$key]) ? 'checked' : '' ?>>
                <label for="<?= $key ?>" class="form-check-label"><?= $label ?></label>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-signature"></i> Ondertekening</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Naam ondertekenaar</label>
                    <input type="text" name="signatory_name" class="form-control" value="<?= htmlspecialchars($d['signatory_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Functie</label>
                    <input type="text" name="signatory_position" class="form-control" value="<?= htmlspecialchars($d['signatory_position'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Datum ondertekening</label>
                    <input type="date" name="signatory_date" class="form-control" value="<?= $d['signatory_date'] ?? date('Y-m-d') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-sticky-note"></i> Opmerkingen</h3></div>
        <div class="card-body">
            <textarea name="remarks" class="form-control" rows="3"><?= htmlspecialchars($d['remarks'] ?? '') ?></textarea>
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
function fillClientData(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (opt.value) {
        document.getElementById('companyName').value = opt.dataset.name || '';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
