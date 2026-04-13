<?php
require_once __DIR__ . '/../includes/config.php';
$isEdit = isset($_GET['id']) || isset($_POST['id']);
$clientId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$pageTitle = $isEdit ? 'Klant Bewerken' : 'Nieuwe Klant';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <a href="' . BASE_URL . '/clients/index.php">Klanten</a> <i class="fas fa-chevron-right"></i> <span>' . $pageTitle . '</span>';

$db = getDB();
$client = [];
$errors = [];

if ($isEdit && $clientId) {
    $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    if (!$client) { header('Location: ' . BASE_URL . '/clients/index.php'); exit; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'company_name' => trim($_POST['company_name'] ?? ''),
        'official_company_name' => trim($_POST['official_company_name'] ?? ''),
        'business_reg_number' => trim($_POST['business_reg_number'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'city' => trim($_POST['city'] ?? ''),
        'postal_code' => trim($_POST['postal_code'] ?? ''),
        'website' => trim($_POST['website'] ?? ''),
        'contact_person' => trim($_POST['contact_person'] ?? ''),
        'contact_email' => trim($_POST['contact_email'] ?? ''),
        'contact_phone' => trim($_POST['contact_phone'] ?? ''),
        'company_type' => $_POST['company_type'] ?? 'manufacturing',
        'certification_status' => $_POST['certification_status'] ?? 'prospect',
        'certificate_expiry' => $_POST['certificate_expiry'] ?: null,
        'risk_classification' => $_POST['risk_classification'] ?? 'low_medium',
        'notes' => trim($_POST['notes'] ?? ''),
    ];

    if (empty($data['company_name'])) $errors[] = 'Bedrijfsnaam is verplicht.';

    if (empty($errors)) {
        if ($isEdit) {
            $sql = "UPDATE clients SET company_name=?, official_company_name=?, business_reg_number=?, country=?, address=?, city=?, postal_code=?, website=?, contact_person=?, contact_email=?, contact_phone=?, company_type=?, certification_status=?, certificate_expiry=?, risk_classification=?, notes=? WHERE id=?";
            $params = array_values($data);
            $params[] = $clientId;
        } else {
            // Generate client code
            $year = date('Y');
            $countStmt = $db->query("SELECT COUNT(*) FROM clients WHERE YEAR(created_at) = $year");
            $count = $countStmt->fetchColumn() + 1;
            $data['client_code'] = 'HQC-NL-' . $year . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
            $data['created_by'] = $_SESSION['user_id'];
            $sql = "INSERT INTO clients (company_name, official_company_name, business_reg_number, country, address, city, postal_code, website, contact_person, contact_email, contact_phone, company_type, certification_status, certificate_expiry, risk_classification, notes, client_code, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $params = array_values($data);
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $newId = $isEdit ? $clientId : $db->lastInsertId();
        setFlash('success', $isEdit ? 'Klant succesvol bijgewerkt.' : 'Nieuwe klant aangemaakt.');
        header("Location: " . BASE_URL . "/clients/view.php?id=$newId");
        exit;
    }
}
?>

    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-<?= $isEdit ? 'edit' : 'plus-circle' ?>"></i> <?= $pageTitle ?></h1>
    </div>
    <div class="page-header-right">
        <a href="<?= $B ?>/clients/index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Terug</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul style="margin:0;padding-left:1.5rem;">
        <?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" class="form-card">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $clientId ?>"><?php endif; ?>

    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-building"></i> Bedrijfsinformatie</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label required">Bedrijfsnaam</label>
                    <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($client['company_name'] ?? $_POST['company_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Officiële bedrijfsnaam</label>
                    <input type="text" name="official_company_name" class="form-control" value="<?= htmlspecialchars($client['official_company_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">KvK / Registratienummer</label>
                    <input type="text" name="business_reg_number" class="form-control" value="<?= htmlspecialchars($client['business_reg_number'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Website</label>
                    <input type="url" name="website" class="form-control" placeholder="https://" value="<?= htmlspecialchars($client['website'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Type bedrijf</label>
                    <select name="company_type" class="form-control">
                        <option value="meat_processing" <?= ($client['company_type'] ?? '') === 'meat_processing' ? 'selected' : '' ?>>Vleesverwerking</option>
                        <option value="manufacturing" <?= ($client['company_type'] ?? 'manufacturing') === 'manufacturing' ? 'selected' : '' ?>>Productie / Manufacturing</option>
                        <option value="slaughtering" <?= ($client['company_type'] ?? '') === 'slaughtering' ? 'selected' : '' ?>>Slachterij</option>
                        <option value="cosmetics" <?= ($client['company_type'] ?? '') === 'cosmetics' ? 'selected' : '' ?>>Cosmetica</option>
                        <option value="other" <?= ($client['company_type'] ?? '') === 'other' ? 'selected' : '' ?>>Overig</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Risicoklasse</label>
                    <select name="risk_classification" class="form-control">
                        <option value="critical" <?= ($client['risk_classification'] ?? '') === 'critical' ? 'selected' : '' ?>>Kritiek</option>
                        <option value="high" <?= ($client['risk_classification'] ?? '') === 'high' ? 'selected' : '' ?>>Hoog</option>
                        <option value="low_medium" <?= ($client['risk_classification'] ?? 'low_medium') === 'low_medium' ? 'selected' : '' ?>>Laag/Middel</option>
                        <option value="not_applicable" <?= ($client['risk_classification'] ?? '') === 'not_applicable' ? 'selected' : '' ?>>Niet van toepassing</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-map-marker-alt"></i> Adresgegevens</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Adres</label>
                    <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($client['address'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Stad</label>
                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($client['city'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Postcode</label>
                    <input type="text" name="postal_code" class="form-control" value="<?= htmlspecialchars($client['postal_code'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Land</label>
                    <input type="text" name="country" class="form-control" value="<?= htmlspecialchars($client['country'] ?? 'Netherlands') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-user"></i> Contactpersoon</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Naam contactpersoon</label>
                    <input type="text" name="contact_person" class="form-control" value="<?= htmlspecialchars($client['contact_person'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">E-mailadres</label>
                    <input type="email" name="contact_email" class="form-control" value="<?= htmlspecialchars($client['contact_email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Telefoonnummer</label>
                    <input type="tel" name="contact_phone" class="form-control" value="<?= htmlspecialchars($client['contact_phone'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-award"></i> Certificeringsstatus</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="certification_status" class="form-control">
                        <option value="prospect" <?= ($client['certification_status'] ?? 'prospect') === 'prospect' ? 'selected' : '' ?>>Prospect</option>
                        <option value="application" <?= ($client['certification_status'] ?? '') === 'application' ? 'selected' : '' ?>>Aanvraag ingediend</option>
                        <option value="in_audit" <?= ($client['certification_status'] ?? '') === 'in_audit' ? 'selected' : '' ?>>In Audit</option>
                        <option value="certified" <?= ($client['certification_status'] ?? '') === 'certified' ? 'selected' : '' ?>>Gecertificeerd</option>
                        <option value="suspended" <?= ($client['certification_status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Geschorst</option>
                        <option value="withdrawn" <?= ($client['certification_status'] ?? '') === 'withdrawn' ? 'selected' : '' ?>>Ingetrokken</option>
                        <option value="expired" <?= ($client['certification_status'] ?? '') === 'expired' ? 'selected' : '' ?>>Verlopen</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Certificaat vervaldatum</label>
                    <input type="date" name="certificate_expiry" class="form-control" value="<?= $client['certificate_expiry'] ?? '' ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-sticky-note"></i> Notities</h3></div>
        <div class="card-body">
            <textarea name="notes" class="form-control" rows="4" placeholder="Interne notities over deze klant..."><?= htmlspecialchars($client['notes'] ?? '') ?></textarea>
        </div>
    </div>

    <div class="form-actions" style="margin-top:2rem;display:flex;gap:1rem;justify-content:flex-end;">
        <a href="<?= $B ?>/clients/index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Annuleren</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $isEdit ? 'Opslaan' : 'Klant Aanmaken' ?></button>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
