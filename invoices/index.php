<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Facturen';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> <i class="fas fa-chevron-right"></i> <span>Facturen</span>';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = (int)($_POST['edit_id'] ?? 0);
    $data = [
        'client_id' => (int)$_POST['client_id'] ?: null,
        'company_name' => trim($_POST['company_name'] ?? ''),
        'invoice_date' => $_POST['invoice_date'] ?: date('Y-m-d'),
        'due_date' => $_POST['due_date'] ?: null,
        'service_description' => trim($_POST['service_description'] ?? ''),
        'amount_excl_vat' => (float)str_replace(',', '.', $_POST['amount_excl_vat'] ?? 0),
        'vat_percentage' => (float)($_POST['vat_percentage'] ?? 21),
        'payment_status' => $_POST['payment_status'] ?? 'unpaid',
        'notes' => trim($_POST['notes'] ?? ''),
        'created_by' => $_SESSION['user_id'],
    ];
    $data['vat_amount'] = round($data['amount_excl_vat'] * $data['vat_percentage'] / 100, 2);
    $data['amount_incl_vat'] = round($data['amount_excl_vat'] + $data['vat_amount'], 2);

    if (empty($data['company_name'])) $errors[] = 'Bedrijfsnaam is verplicht.';

    if (empty($errors)) {
        if ($editId) {
            $sets = []; foreach (array_keys($data) as $k) $sets[] = "$k=?";
            $stmt = $db->prepare("UPDATE invoices SET " . implode(',', $sets) . " WHERE id=?");
            $params = array_values($data); $params[] = $editId;
            $stmt->execute($params);
            setFlash('success', 'Factuur bijgewerkt.');
        } else {
            // Generate invoice number
            $year = date('Y'); $month = date('m');
            $cnt = $db->query("SELECT COUNT(*) FROM invoices WHERE YEAR(invoice_date) = $year")->fetchColumn() + 1;
            $data['invoice_number'] = "HQC-{$year}-{$month}-" . str_pad($cnt, 4, '0', STR_PAD_LEFT);
            $cols = implode(', ', array_keys($data));
            $ph = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $db->prepare("INSERT INTO invoices ($cols) VALUES ($ph)");
            $stmt->execute(array_values($data));
            setFlash('success', "Factuur {$data['invoice_number']} aangemaakt.");
        }
        header('Location: ' . BASE_URL . '/invoices/index.php'); exit;
    }
}

$invoices = $db->query("SELECT i.*, cl.company_name as client_company FROM invoices i LEFT JOIN clients cl ON i.client_id = cl.id ORDER BY i.invoice_date DESC")->fetchAll();
$clients = $db->query("SELECT id, company_name FROM clients ORDER BY company_name")->fetchAll();
$editRecord = [];
if ($id) { $stmt = $db->prepare("SELECT * FROM invoices WHERE id=?"); $stmt->execute([$id]); $editRecord = $stmt->fetch(); }

$statusColors = ['unpaid'=>'badge-danger','paid'=>'badge-success','overdue'=>'badge-danger','cancelled'=>'badge-secondary'];
$statusLabels = ['unpaid'=>'Onbetaald','paid'=>'Betaald','overdue'=>'Achterstallig','cancelled'=>'Geannuleerd'];
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="fas fa-file-invoice-dollar"></i> Facturen</h1>
    </div>
    <div class="page-header-right">
        <button onclick="document.getElementById('addModal').style.display='flex'" class="btn btn-primary"><i class="fas fa-plus"></i> Nieuwe Factuur</button>
    </div>
</div>

<!-- Stats -->
<?php
$totals = $db->query("SELECT payment_status, SUM(amount_incl_vat) as total FROM invoices GROUP BY payment_status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<div class="stats-row" style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card stat-success"><div class="stat-number">€<?= number_format($totals['paid'] ?? 0, 0, ',', '.') ?></div><div class="stat-label">Betaald</div></div>
    <div class="stat-card stat-danger"><div class="stat-number">€<?= number_format($totals['unpaid'] ?? 0, 0, ',', '.') ?></div><div class="stat-label">Openstaand</div></div>
    <div class="stat-card stat-warning"><div class="stat-number">€<?= number_format($totals['overdue'] ?? 0, 0, ',', '.') ?></div><div class="stat-label">Achterstallig</div></div>
    <div class="stat-card"><div class="stat-number"><?= count($invoices) ?></div><div class="stat-label">Totaal Facturen</div></div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-list"></i> Alle Facturen</h3></div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($invoices)): ?>
        <div style="text-align:center;padding:3rem;color:#888;"><i class="fas fa-file-invoice" style="font-size:3rem;display:block;margin-bottom:1rem;"></i><p>Geen facturen gevonden.</p></div>
        <?php else: ?>
        <table class="table">
            <thead><tr><th>Factuurnummer</th><th>Bedrijf</th><th>Datum</th><th>Vervaldatum</th><th>Bedrag (incl. BTW)</th><th>Status</th><th>Acties</th></tr></thead>
            <tbody>
                <?php foreach ($invoices as $inv): ?>
                <?php
                $isOverdue = $inv['payment_status'] === 'unpaid' && $inv['due_date'] && strtotime($inv['due_date']) < time();
                $status = $isOverdue ? 'overdue' : $inv['payment_status'];
                ?>
                <tr>
                    <td><code><?= sanitize($inv['invoice_number']) ?></code></td>
                    <td><?= sanitize($inv['company_name'] ?? $inv['client_company'] ?? '—') ?></td>
                    <td><?= date('d-m-Y', strtotime($inv['invoice_date'])) ?></td>
                    <td><?= $inv['due_date'] ? date('d-m-Y', strtotime($inv['due_date'])) : '—' ?></td>
                    <td><strong>€<?= number_format($inv['amount_incl_vat'], 2, ',', '.') ?></strong></td>
                    <td><span class="badge <?= $statusColors[$status] ?? 'badge-secondary' ?>"><?= $statusLabels[$status] ?? $status ?></span></td>
                    <td>
                        <a href="<?= $B ?>/invoices/index.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                        <a href="<?= $B ?>/invoices/print.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-secondary" target="_blank"><i class="fas fa-print"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="addModal" style="display:<?= ($errors || $editRecord) ? 'flex' : 'none' ?>;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;padding:2rem;width:650px;max-width:95%;max-height:90vh;overflow-y:auto;">
        <h3 style="margin-bottom:1.5rem;color:#1B5E20;"><?= $editRecord ? 'Factuur Bewerken' : 'Nieuwe Factuur' ?></h3>
        <form method="POST">
            <?php if ($editRecord): ?><input type="hidden" name="edit_id" value="<?= $editRecord['id'] ?>"><?php endif; ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Klant</label>
                    <select name="client_id" class="form-control">
                        <option value="">— Selecteer klant —</option>
                        <?php foreach ($clients as $cl): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($editRecord['client_id'] ?? '') == $cl['id'] ? 'selected' : '' ?>><?= sanitize($cl['company_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label required">Bedrijfsnaam</label>
                    <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($editRecord['company_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Factuurdatum</label>
                    <input type="date" name="invoice_date" class="form-control" value="<?= $editRecord['invoice_date'] ?? date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Vervaldatum</label>
                    <input type="date" name="due_date" class="form-control" value="<?= $editRecord['due_date'] ?? date('Y-m-d', strtotime('+30 days')) ?>">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Dienst / Omschrijving</label>
                    <textarea name="service_description" class="form-control" rows="3"><?= htmlspecialchars($editRecord['service_description'] ?? 'Halal certificeringskosten') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Bedrag excl. BTW (€)</label>
                    <input type="number" name="amount_excl_vat" class="form-control" step="0.01" value="<?= $editRecord['amount_excl_vat'] ?? '' ?>" oninput="calcTotal(this)">
                </div>
                <div class="form-group">
                    <label class="form-label">BTW (%)</label>
                    <select name="vat_percentage" class="form-control" onchange="calcTotal(document.querySelector('[name=amount_excl_vat]'))">
                        <option value="21" <?= ($editRecord['vat_percentage'] ?? 21) == 21 ? 'selected' : '' ?>>21%</option>
                        <option value="9" <?= ($editRecord['vat_percentage'] ?? '') == 9 ? 'selected' : '' ?>>9%</option>
                        <option value="0" <?= ($editRecord['vat_percentage'] ?? '') == 0 ? 'selected' : '' ?>>0% (vrijgesteld)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Totaal incl. BTW</label>
                    <input type="text" id="totalDisplay" class="form-control" readonly style="background:#f5f5f5;" value="€<?= number_format($editRecord['amount_incl_vat'] ?? 0, 2, ',', '.') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Betalingsstatus</label>
                    <select name="payment_status" class="form-control">
                        <option value="unpaid" <?= ($editRecord['payment_status'] ?? 'unpaid') === 'unpaid' ? 'selected' : '' ?>>Onbetaald</option>
                        <option value="paid" <?= ($editRecord['payment_status'] ?? '') === 'paid' ? 'selected' : '' ?>>Betaald</option>
                        <option value="overdue" <?= ($editRecord['payment_status'] ?? '') === 'overdue' ? 'selected' : '' ?>>Achterstallig</option>
                        <option value="cancelled" <?= ($editRecord['payment_status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Geannuleerd</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Notities</label>
                    <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($editRecord['notes'] ?? '') ?></textarea>
                </div>
            </div>
            <div style="display:flex;gap:1rem;justify-content:flex-end;margin-top:1rem;">
                <button type="button" onclick="document.getElementById('addModal').style.display='none'" class="btn btn-secondary">Annuleren</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Opslaan</button>
            </div>
        </form>
    </div>
</div>

<script>
function calcTotal(inp) {
    const excl = parseFloat(inp.value) || 0;
    const vat = parseFloat(document.querySelector('[name=vat_percentage]').value) || 0;
    const total = excl * (1 + vat / 100);
    document.getElementById('totalDisplay').value = '€' + total.toFixed(2).replace('.', ',');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
