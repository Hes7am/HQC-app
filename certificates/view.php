<?php
require_once __DIR__ . '/../includes/config.php';
$certId = (int)($_GET['id'] ?? 0);
require_once __DIR__ . '/../includes/header.php';
$db = getDB();
$stmt = $db->prepare("SELECT c.*, cl.company_name, cl.official_company_name, cl.address, cl.city, cl.country, cl.client_code, cl.contact_person, cl.contact_email FROM certificates c LEFT JOIN clients cl ON c.client_id = cl.id WHERE c.id = ?");
$stmt->execute([$certId]);
$cert = $stmt->fetch();
if (!$cert) { header('Location: ' . BASE_URL . '/certificates/index.php'); exit; }

$pageTitle = 'Certificaat ' . sanitize($cert['certificate_number']);
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <a href="' . BASE_URL . '/certificates/index.php">Certificaten</a> <i class="fas fa-chevron-right"></i> <span>' . $pageTitle . '</span>';
$statusColors = ['active'=>'success','suspended'=>'danger','withdrawn'=>'dark','expired'=>'secondary','under_renewal'=>'warning'];
$statusLabels = ['active'=>'Actief','suspended'=>'Geschorst','withdrawn'=>'Ingetrokken','expired'=>'Verlopen','under_renewal'=>'Onder Verlenging'];
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-award"></i> Certificaat <?= sanitize($cert['certificate_number']) ?></h1>
        <p><span class="badge badge-<?= $statusColors[$cert['cert_status']] ?? 'secondary' ?>"><?= $statusLabels[$cert['cert_status']] ?? $cert['cert_status'] ?></span></p>
    </div>
    <div class="page-header-right">
        <a href="<?= $B ?>/certificates/edit.php?id=<?= $certId ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Bewerken</a>
        <a href="<?= $B ?>/certificates/print.php?id=<?= $certId ?>" class="btn btn-secondary" target="_blank"><i class="fas fa-print"></i> Afdrukken</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-building"></i> Klantgegevens</h3></div>
        <div class="card-body">
            <table class="detail-table">
                <tr><th>Bedrijfsnaam</th><td><?= sanitize($cert['company_name'] ?? '—') ?></td></tr>
                <tr><th>Officiële naam</th><td><?= sanitize($cert['official_company_name'] ?? '—') ?></td></tr>
                <tr><th>Adres</th><td><?= sanitize($cert['address'] ?? '—') ?>, <?= sanitize($cert['city'] ?? '') ?></td></tr>
                <tr><th>Land</th><td><?= sanitize($cert['country'] ?? '—') ?></td></tr>
                <tr><th>Contactpersoon</th><td><?= sanitize($cert['contact_person'] ?? '—') ?></td></tr>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-certificate"></i> Certificaatgegevens</h3></div>
        <div class="card-body">
            <table class="detail-table">
                <tr><th>Certificaatnummer</th><td><strong><?= sanitize($cert['certificate_number']) ?></strong></td></tr>
                <tr><th>Uitgiftedatum</th><td><?= date('d-m-Y', strtotime($cert['issue_date'])) ?></td></tr>
                <tr><th>Vervaldatum</th><td><?= date('d-m-Y', strtotime($cert['expiry_date'])) ?></td></tr>
                <tr><th>Halal Standaard</th><td><?= sanitize($cert['halal_standard'] ?? '—') ?></td></tr>
                <tr><th>Categorie</th><td><?= sanitize($cert['certification_category'] ?? '—') ?></td></tr>
                <tr><th>Status</th><td><span class="badge badge-<?= $statusColors[$cert['cert_status']] ?>"><?= $statusLabels[$cert['cert_status']] ?></span></td></tr>
            </table>
        </div>
    </div>
</div>

<?php if ($cert['scope_text']): ?>
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header"><h3 class="card-title">Scope</h3></div>
    <div class="card-body"><p><?= nl2br(sanitize($cert['scope_text'])) ?></p></div>
</div>
<?php endif; ?>

<?php if ($cert['products_list']): ?>
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header"><h3 class="card-title">Gecertificeerde Producten</h3></div>
    <div class="card-body"><p><?= nl2br(sanitize($cert['products_list'])) ?></p></div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
