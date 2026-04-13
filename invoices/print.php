<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE_URL . '/login.php'); exit; }
$id = (int)($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT i.*, cl.address, cl.city, cl.postal_code, cl.country, cl.contact_email FROM invoices i LEFT JOIN clients cl ON i.client_id = cl.id WHERE i.id = ?");
$stmt->execute([$id]);
$inv = $stmt->fetch();
if (!$inv) die('Factuur niet gevonden.');
$statusLabels = ['unpaid'=>'Te Betalen','paid'=>'Betaald','overdue'=>'Achterstallig','cancelled'=>'Geannuleerd'];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Factuur <?= htmlspecialchars($inv['invoice_number']) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 10pt; padding: 15mm; color: #1a1a1a; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10mm; padding-bottom: 5mm; border-bottom: 2px solid #1B5E20; }
        .logo { font-size: 22pt; font-weight: bold; color: #1B5E20; }
        .logo-sub { font-size: 9pt; color: #4CAF50; }
        .invoice-title { font-size: 20pt; font-weight: bold; color: #1B5E20; text-align: right; }
        .invoice-num { font-size: 11pt; color: #666; text-align: right; }
        .addresses { display: flex; justify-content: space-between; margin: 8mm 0; }
        .address-block { flex: 1; }
        .address-block h4 { color: #1B5E20; font-size: 9pt; text-transform: uppercase; margin-bottom: 2mm; }
        .address-block p { font-size: 10pt; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin: 8mm 0; }
        th { background: #1B5E20; color: #fff; padding: 3mm; text-align: left; font-size: 10pt; }
        td { padding: 3mm; border-bottom: 1px solid #e0e0e0; font-size: 10pt; }
        .total-section { margin-top: 5mm; }
        .total-row { display: flex; justify-content: flex-end; margin-bottom: 2mm; }
        .total-label { width: 60mm; text-align: right; padding-right: 5mm; font-size: 10pt; color: #666; }
        .total-value { width: 40mm; text-align: right; font-size: 10pt; }
        .grand-total { border-top: 2px solid #1B5E20; padding-top: 2mm; }
        .grand-total .total-label, .grand-total .total-value { font-weight: bold; font-size: 12pt; color: #1B5E20; }
        .status-badge { display: inline-block; padding: 2mm 6mm; border-radius: 20px; font-size: 10pt; font-weight: bold; }
        .status-unpaid { background: #fff3cd; color: #856404; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-overdue { background: #f8d7da; color: #721c24; }
        .footer { margin-top: 15mm; padding-top: 5mm; border-top: 1px solid #e0e0e0; font-size: 9pt; color: #888; text-align: center; }
        .bank-info { background: #f0f7f0; border: 1px solid #c8e6c9; border-radius: 4px; padding: 4mm; margin: 6mm 0; }
        .bank-info h4 { color: #1B5E20; margin-bottom: 2mm; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print" style="text-align:center;padding:8px;background:#f5f5f5;margin-bottom:10px;">
    <button onclick="window.print()" style="background:#1B5E20;color:#fff;border:none;padding:8px 24px;border-radius:4px;cursor:pointer;font-size:13px;">🖨️ Factuur Afdrukken</button>
    <a href="<?= $B ?>/invoices/index.php" style="margin-left:10px;color:#1B5E20;">← Terug</a>
</div>

<div class="hdr">
    <div>
        <div class="logo">HQC</div>
        <div class="logo-sub">HALAL QUALITY CONTROL</div>
        <div style="font-size:9pt;color:#888;margin-top:2mm;">
            KvK: 12345678<br>
            BTW: NL123456789B01<br>
            info@halaloffice.com
        </div>
    </div>
    <div>
        <div class="invoice-title">FACTUUR</div>
        <div class="invoice-num"><?= htmlspecialchars($inv['invoice_number']) ?></div>
        <div style="margin-top:3mm;">
            <span class="status-badge status-<?= $inv['payment_status'] ?>"><?= $statusLabels[$inv['payment_status']] ?? $inv['payment_status'] ?></span>
        </div>
    </div>
</div>

<div class="addresses">
    <div class="address-block">
        <h4>Van / From</h4>
        <p>
            <strong>Halal Quality Control</strong><br>
            HQC Netherlands<br>
            Nederland<br>
            www.halaloffice.com
        </p>
    </div>
    <div class="address-block" style="text-align:right;">
        <h4>Aan / To</h4>
        <p>
            <strong><?= htmlspecialchars($inv['company_name']) ?></strong><br>
            <?php if ($inv['address']): ?><?= htmlspecialchars($inv['address']) ?><br><?php endif; ?>
            <?php if ($inv['city']): ?><?= htmlspecialchars($inv['postal_code'] . ' ' . $inv['city']) ?><br><?php endif; ?>
            <?php if ($inv['country']): ?><?= htmlspecialchars($inv['country']) ?><br><?php endif; ?>
            <?php if ($inv['contact_email']): ?><?= htmlspecialchars($inv['contact_email']) ?><?php endif; ?>
        </p>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>Factuurdatum</th>
            <th>Vervaldatum</th>
            <th>Factuurnummer</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><?= date('d-m-Y', strtotime($inv['invoice_date'])) ?></td>
            <td><?= $inv['due_date'] ? date('d-m-Y', strtotime($inv['due_date'])) : '—' ?></td>
            <td><?= htmlspecialchars($inv['invoice_number']) ?></td>
        </tr>
    </tbody>
</table>

<table>
    <thead>
        <tr>
            <th>Omschrijving / Description</th>
            <th style="width:30mm;text-align:right;">Bedrag excl. BTW</th>
            <th style="width:20mm;text-align:right;">BTW %</th>
            <th style="width:30mm;text-align:right;">BTW Bedrag</th>
            <th style="width:35mm;text-align:right;">Totaal incl. BTW</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><?= nl2br(htmlspecialchars($inv['service_description'] ?? 'Halal certificeringskosten')) ?></td>
            <td style="text-align:right;">€<?= number_format($inv['amount_excl_vat'], 2, ',', '.') ?></td>
            <td style="text-align:right;"><?= $inv['vat_percentage'] ?>%</td>
            <td style="text-align:right;">€<?= number_format($inv['vat_amount'], 2, ',', '.') ?></td>
            <td style="text-align:right;">€<?= number_format($inv['amount_incl_vat'], 2, ',', '.') ?></td>
        </tr>
    </tbody>
</table>

<div class="total-section">
    <div class="total-row"><span class="total-label">Subtotaal excl. BTW:</span><span class="total-value">€<?= number_format($inv['amount_excl_vat'], 2, ',', '.') ?></span></div>
    <div class="total-row"><span class="total-label">BTW (<?= $inv['vat_percentage'] ?>%):</span><span class="total-value">€<?= number_format($inv['vat_amount'], 2, ',', '.') ?></span></div>
    <div class="total-row grand-total"><span class="total-label">TOTAAL INCL. BTW:</span><span class="total-value">€<?= number_format($inv['amount_incl_vat'], 2, ',', '.') ?></span></div>
</div>

<div class="bank-info">
    <h4>Betalingsinformatie / Payment Information</h4>
    <p>
        Bankrekening: NL00 INGB 0000 0000 00 | T.n.v. Halal Quality Control<br>
        Betalingstermijn: 30 dagen na factuurdatum | Vermeld factuurnummer: <strong><?= htmlspecialchars($inv['invoice_number']) ?></strong>
    </p>
</div>

<?php if ($inv['notes']): ?>
<p style="font-size:9pt;color:#666;margin-top:4mm;"><strong>Notities:</strong> <?= nl2br(htmlspecialchars($inv['notes'])) ?></p>
<?php endif; ?>

<div class="footer">
    Halal Quality Control | KvK: 12345678 | BTW: NL123456789B01 | www.halaloffice.com<br>
    Factuur gegenereerd op <?= date('d-m-Y H:i') ?>
</div>
</body>
</html>
