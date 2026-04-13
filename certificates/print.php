<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE_URL . '/login.php'); exit; }
$certId = (int)($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT c.*, cl.company_name, cl.official_company_name, cl.address, cl.city, cl.postal_code, cl.country, cl.contact_person FROM certificates c LEFT JOIN clients cl ON c.client_id = cl.id WHERE c.id = ?");
$stmt->execute([$certId]);
$cert = $stmt->fetch();
if (!$cert) die('Certificaat niet gevonden.');
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Halal Certificaat - <?= htmlspecialchars($cert['certificate_number']) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Times New Roman', serif; background: #fff; color: #1a1a1a; }
        .cert-page { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 20mm; position: relative; border: 3px solid #1B5E20; }
        .cert-border { position: absolute; top: 8mm; left: 8mm; right: 8mm; bottom: 8mm; border: 1px solid #4CAF50; pointer-events: none; }
        .cert-header { text-align: center; margin-bottom: 20mm; }
        .cert-logo { font-size: 28pt; font-weight: bold; color: #1B5E20; letter-spacing: 3px; }
        .cert-logo-sub { font-size: 11pt; color: #4CAF50; letter-spacing: 2px; margin-top: 3mm; }
        .cert-divider { border: none; border-top: 2px solid #1B5E20; margin: 8mm 0; }
        .cert-title { font-size: 22pt; font-weight: bold; color: #1B5E20; text-align: center; margin: 8mm 0; letter-spacing: 1px; }
        .cert-subtitle { font-size: 13pt; text-align: center; color: #555; margin-bottom: 10mm; }
        .cert-body { margin: 8mm 0; }
        .cert-body p { font-size: 12pt; line-height: 1.8; margin-bottom: 4mm; }
        .cert-company { font-size: 18pt; font-weight: bold; color: #1B5E20; text-align: center; margin: 6mm 0; border-bottom: 1px solid #ccc; padding-bottom: 4mm; }
        .cert-field { display: flex; margin-bottom: 3mm; }
        .cert-field-label { width: 60mm; font-weight: bold; font-size: 11pt; color: #333; }
        .cert-field-value { flex: 1; font-size: 11pt; }
        .cert-scope { background: #f9f9f9; border-left: 4px solid #1B5E20; padding: 5mm; margin: 6mm 0; font-size: 11pt; line-height: 1.6; }
        .cert-footer { margin-top: 15mm; display: flex; justify-content: space-between; align-items: flex-end; }
        .cert-sig { text-align: center; }
        .cert-sig-line { border-top: 1px solid #333; width: 60mm; margin: 0 auto 2mm; }
        .cert-sig-name { font-size: 10pt; font-weight: bold; }
        .cert-sig-title { font-size: 9pt; color: #666; }
        .cert-number { text-align: center; margin-top: 8mm; font-size: 10pt; color: #888; }
        .cert-status-badge { display: inline-block; background: #1B5E20; color: #fff; padding: 2mm 8mm; border-radius: 20px; font-size: 11pt; font-weight: bold; letter-spacing: 1px; }
        .halal-symbol { font-size: 40pt; color: #1B5E20; text-align: center; margin: 5mm 0; }
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<!-- Print button -->
<div class="no-print" style="text-align:center;padding:10px;background:#f0f0f0;">
    <button onclick="window.print()" style="background:#1B5E20;color:#fff;border:none;padding:10px 30px;font-size:14px;border-radius:5px;cursor:pointer;">
        🖨️ Certificaat Afdrukken
    </button>
    <a href="<?= $B ?>/certificates/view.php?id=<?= $certId ?>" style="margin-left:10px;color:#1B5E20;">← Terug</a>
</div>

<div class="cert-page">
    <div class="cert-border"></div>

    <!-- Header -->
    <div class="cert-header">
        <div class="cert-logo">HQC</div>
        <div class="cert-logo-sub">HALAL QUALITY CONTROL</div>
        <div style="font-size:9pt;color:#888;margin-top:2mm;">Netherlands | Accredited Halal Certification Body</div>
    </div>

    <hr class="cert-divider">

    <div class="halal-symbol">☪</div>

    <div class="cert-title">HALAL CERTIFICAAT</div>
    <div class="cert-subtitle">HALAL CERTIFICATE</div>

    <div class="cert-body">
        <p style="text-align:center;">Hierbij verklaart <strong>Halal Quality Control (HQC)</strong> dat het onderstaande bedrijf voldoet aan de vereisten van de Halal-standaard:</p>

        <div class="cert-company"><?= htmlspecialchars($cert['company_name'] ?? '') ?></div>
        <?php if ($cert['official_company_name'] && $cert['official_company_name'] !== $cert['company_name']): ?>
        <p style="text-align:center;font-size:11pt;color:#555;"><?= htmlspecialchars($cert['official_company_name']) ?></p>
        <?php endif; ?>
        <p style="text-align:center;font-size:11pt;color:#555;margin-bottom:6mm;"><?= htmlspecialchars(($cert['address'] ?? '') . ', ' . ($cert['city'] ?? '') . ', ' . ($cert['country'] ?? '')) ?></p>

        <div style="margin:6mm 0;">
            <div class="cert-field">
                <div class="cert-field-label">Certificaatnummer:</div>
                <div class="cert-field-value"><strong><?= htmlspecialchars($cert['certificate_number']) ?></strong></div>
            </div>
            <div class="cert-field">
                <div class="cert-field-label">Halal Standaard:</div>
                <div class="cert-field-value"><?= htmlspecialchars($cert['halal_standard'] ?? '—') ?></div>
            </div>
            <div class="cert-field">
                <div class="cert-field-label">Categorie:</div>
                <div class="cert-field-value"><?= htmlspecialchars($cert['certification_category'] ?? '—') ?></div>
            </div>
            <div class="cert-field">
                <div class="cert-field-label">Uitgiftedatum:</div>
                <div class="cert-field-value"><?= date('d MMMM Y', strtotime($cert['issue_date'])) ?><?= date('d-m-Y', strtotime($cert['issue_date'])) ?></div>
            </div>
            <div class="cert-field">
                <div class="cert-field-label">Geldig tot:</div>
                <div class="cert-field-value"><strong><?= date('d-m-Y', strtotime($cert['expiry_date'])) ?></strong></div>
            </div>
            <div class="cert-field">
                <div class="cert-field-label">Status:</div>
                <div class="cert-field-value"><span class="cert-status-badge"><?= strtoupper($cert['cert_status']) ?></span></div>
            </div>
        </div>

        <?php if ($cert['scope_text']): ?>
        <div class="cert-scope">
            <strong>Scope / Toepassingsgebied:</strong><br>
            <?= nl2br(htmlspecialchars($cert['scope_text'])) ?>
        </div>
        <?php endif; ?>

        <?php if ($cert['products_list']): ?>
        <div class="cert-scope" style="margin-top:4mm;">
            <strong>Gecertificeerde Producten:</strong><br>
            <?= nl2br(htmlspecialchars($cert['products_list'])) ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer with signatures -->
    <div class="cert-footer">
        <div class="cert-sig">
            <div class="cert-sig-line"></div>
            <div class="cert-sig-name">General Manager</div>
            <div class="cert-sig-title">Halal Quality Control</div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:9pt;color:#888;">Uitgegeven door</div>
            <div style="font-size:12pt;font-weight:bold;color:#1B5E20;">HQC Netherlands</div>
            <div style="font-size:9pt;color:#888;">www.halaloffice.com</div>
        </div>
        <div class="cert-sig">
            <div class="cert-sig-line"></div>
            <div class="cert-sig-name">Quality Manager</div>
            <div class="cert-sig-title">Halal Quality Control</div>
        </div>
    </div>

    <div class="cert-number">
        Certificaatnummer: <?= htmlspecialchars($cert['certificate_number']) ?> | 
        Gegenereerd op: <?= date('d-m-Y H:i') ?> |
        Dit certificaat is alleen geldig met officieel HQC-zegel
    </div>
</div>

</body>
</html>
