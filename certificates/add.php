<?php
require_once __DIR__ . '/../includes/config.php';
$isEdit = isset($_GET['id']);
$certId = (int)($_GET['id'] ?? 0);
$preClientId = (int)($_GET['client_id'] ?? 0);
$pageTitle = $isEdit ? 'Certificaat Bewerken' : 'Nieuw Certificaat Uitgeven';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <a href="' . BASE_URL . '/certificates/index.php">Certificaten</a> <i class="fas fa-chevron-right"></i> <span>' . $pageTitle . '</span>';

$db = getDB();
$cert = [];
$errors = [];

if ($isEdit) {
    $stmt = $db->prepare("SELECT * FROM certificates WHERE id = ?");
    $stmt->execute([$certId]);
    $cert = $stmt->fetch();
    if (!$cert) { header('Location: ' . BASE_URL . '/certificates/index.php'); exit; }
}

$clients = $db->query("SELECT id, company_name, client_code FROM clients ORDER BY company_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientId = (int)$_POST['client_id'];
    $issueDate = $_POST['issue_date'] ?? '';
    $expiryDate = $_POST['expiry_date'] ?? '';
    $scope = trim($_POST['scope_text'] ?? '');
    $products = trim($_POST['products_list'] ?? '');
    $standard = trim($_POST['halal_standard'] ?? '');
    $category = trim($_POST['certification_category'] ?? '');
    $status = $_POST['cert_status'] ?? 'active';
    $notes = trim($_POST['notes'] ?? '');

    if (!$clientId) $errors[] = 'Selecteer een klant.';
    if (!$issueDate) $errors[] = 'Uitgiftedatum is verplicht.';
    if (!$expiryDate) $errors[] = 'Vervaldatum is verplicht.';

    if (empty($errors)) {
        if ($isEdit) {
            $stmt = $db->prepare("UPDATE certificates SET client_id=?, issue_date=?, expiry_date=?, cert_status=?, scope_text=?, products_list=?, halal_standard=?, certification_category=?, notes=? WHERE id=?");
            $stmt->execute([$clientId, $issueDate, $expiryDate, $status, $scope, $products, $standard, $category, $notes, $certId]);
            // Update client status
            if ($status === 'active') {
                $db->prepare("UPDATE clients SET certification_status='certified', certificate_expiry=? WHERE id=?")->execute([$expiryDate, $clientId]);
            }
            setFlash('success', 'Certificaat bijgewerkt.');
            header("Location: " . BASE_URL . "/certificates/view.php?id=$certId"); exit;
        } else {
            // Generate certificate number: HQC-NL-MMYY-Serial
            $mm = date('m'); $yy = date('y');
            $countStmt = $db->query("SELECT COUNT(*) FROM certificates WHERE YEAR(issue_date) = YEAR(NOW())");
            $serial = str_pad($countStmt->fetchColumn() + 1, 4, '0', STR_PAD_LEFT);
            $certNum = "HQC-NL-{$mm}{$yy}-{$serial}";

            $stmt = $db->prepare("INSERT INTO certificates (certificate_number, client_id, issue_date, expiry_date, cert_status, scope_text, products_list, halal_standard, certification_category, notes, issued_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$certNum, $clientId, $issueDate, $expiryDate, $status, $scope, $products, $standard, $category, $notes, $_SESSION['user_id']]);
            $newId = $db->lastInsertId();
            // Update client status
            $db->prepare("UPDATE clients SET certification_status='certified', certificate_expiry=? WHERE id=?")->execute([$expiryDate, $clientId]);
            setFlash('success', "Certificaat $certNum succesvol aangemaakt.");
            header("Location: " . BASE_URL . "/certificates/view.php?id=$newId"); exit;
        }
    }
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-award"></i> <?= $pageTitle ?></h1>
    </div>
    <div class="page-header-right">
        <a href="<?= $B ?>/certificates/index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Terug</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul style="margin:0;padding-left:1.5rem;"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

 
<form method="POST">
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-award"></i> Certificaatgegevens</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label required">Klant</label>
                    <select name="client_id" class="form-control" required>
                        <option value="">— Selecteer klant —</option>
                        <?php foreach ($clients as $cl): ?>
                        <option value="<?= $cl['id'] ?>" <?= (($cert['client_id'] ?? $preClientId) == $cl['id']) ? 'selected' : '' ?>>
                            <?= sanitize($cl['company_name']) ?> (<?= sanitize($cl['client_code'] ?? '') ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required">Uitgiftedatum</label>
                    <input type="date" name="issue_date" class="form-control" value="<?= $cert['issue_date'] ?? date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label required">Vervaldatum (max. 3 jaar)</label>
                    <input type="date" name="expiry_date" class="form-control" value="<?= $cert['expiry_date'] ?? date('Y-m-d', strtotime('+3 years')) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Halal Standaard</label>
                    <select name="halal_standard" class="form-control">
                        <option value="GSO 2055-1:2015" <?= ($cert['halal_standard'] ?? '') === 'GSO 2055-1:2015' ? 'selected' : '' ?>>GSO 2055-1:2015 (Halal Food)</option>
                        <option value="GSO 2055-2:2021" <?= ($cert['halal_standard'] ?? '') === 'GSO 2055-2:2021' ? 'selected' : '' ?>>GSO 2055-2:2021 (Certification Bodies)</option>
                        <option value="UAE.S 2055-1:2015" <?= ($cert['halal_standard'] ?? '') === 'UAE.S 2055-1:2015' ? 'selected' : '' ?>>UAE.S 2055-1:2015</option>
                        <option value="OIC/SMIIC-1:2019" <?= ($cert['halal_standard'] ?? '') === 'OIC/SMIIC-1:2019' ? 'selected' : '' ?>>OIC/SMIIC-1:2019</option>
                        <option value="MS1500:2019" <?= ($cert['halal_standard'] ?? '') === 'MS1500:2019' ? 'selected' : '' ?>>MS1500:2019</option>
                        <option value="HAS 23000" <?= ($cert['halal_standard'] ?? '') === 'HAS 23000' ? 'selected' : '' ?>>HAS 23000</option>
                        <option value="GSO 993:2015" <?= ($cert['halal_standard'] ?? '') === 'GSO 993:2015' ? 'selected' : '' ?>>GSO 993:2015 (Slaughtering)</option>
                        <option value="GSO 2055-4:2021" <?= ($cert['halal_standard'] ?? '') === 'GSO 2055-4:2021' ? 'selected' : '' ?>>GSO 2055-4:2021 (Cosmetics)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Categorie</label>
                    <select name="certification_category" class="form-control">
                        <option value="Food Processing">Food Processing</option>
                        <option value="Slaughtering">Slaughtering</option>
                        <option value="Cosmetics">Cosmetics</option>
                        <option value="Logistics">Logistics / Warehousing</option>
                        <option value="Retail">Retail</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="cert_status" class="form-control">
                        <option value="active" <?= ($cert['cert_status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Actief</option>
                        <option value="suspended" <?= ($cert['cert_status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Geschorst</option>
                        <option value="withdrawn" <?= ($cert['cert_status'] ?? '') === 'withdrawn' ? 'selected' : '' ?>>Ingetrokken</option>
                        <option value="expired" <?= ($cert['cert_status'] ?? '') === 'expired' ? 'selected' : '' ?>>Verlopen</option>
                        <option value="under_renewal" <?= ($cert['cert_status'] ?? '') === 'under_renewal' ? 'selected' : '' ?>>Onder Verlenging</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Scope (certificeringsomvang)</label>
                    <textarea name="scope_text" class="form-control" rows="3" placeholder="Beschrijf de scope van het certificaat..."><?= htmlspecialchars($cert['scope_text'] ?? '') ?></textarea>
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Gecertificeerde producten</label>
                    <textarea name="products_list" class="form-control" rows="4" placeholder="Lijst van gecertificeerde producten (één per regel)..."><?= htmlspecialchars($cert['products_list'] ?? '') ?></textarea>
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Notities</label>
                    <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($cert['notes'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions" style="margin-top:2rem;display:flex;gap:1rem;justify-content:flex-end;">
        <a href="<?= $B ?>/certificates/index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Annuleren</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $isEdit ? 'Opslaan' : 'Certificaat Uitgeven' ?></button>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
