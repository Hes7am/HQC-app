<?php
require_once __DIR__ . '/../includes/config.php';
requireClientLogin();
$currentUser = getCurrentUser();
$db = getDB();

$clientId = $_SESSION['client_id'] ?? null;
$client = null;
if ($clientId) {
    $stmt = $db->prepare('SELECT * FROM clients WHERE id = ?');
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
}

// Fetch client's previous complaints to show 'My complaints'
$myComplaints = [];
if ($clientId) {
    $m = $db->prepare('SELECT * FROM complaints WHERE client_id = ? ORDER BY complaint_date DESC');
    $m->execute([$clientId]);
    $myComplaints = $m->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['complaint_type'] ?? 'complaint';
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $name = trim($_POST['complainant_name'] ?? ($currentUser['full_name'] ?? ''));
    $email = trim($_POST['complainant_email'] ?? ($currentUser['email'] ?? ''));
    $phone = trim($_POST['complainant_phone'] ?? ($currentUser['phone'] ?? ''));

    $stmt = $db->prepare("INSERT INTO complaints (client_id, complainant_name, complainant_email, complainant_phone, complaint_type, subject, description, date_received, status, company_name, complaint_date, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $date = date('Y-m-d');
    $stmt->execute([$clientId, $name, $email, $phone, $type, $subject, $description, $date, 'open', $client['company_name'] ?? null, $date, $_SESSION['user_id']]);
    $cid = $db->lastInsertId();
    if ($cid) {
        $complaint_number = 'C-' . date('Y') . '-' . str_pad($cid, 6, '0', STR_PAD_LEFT);
        $u = $db->prepare('UPDATE complaints SET complaint_number = ? WHERE id = ?');
        $u->execute([$complaint_number, $cid]);
        // Notify admins
        $displayName = $client['company_name'] ?? ($currentUser['full_name'] ?? 'A client');
        createNotification('complaint', 'New Complaint Received', $displayName . ' has submitted a complaint: ' . $subject, $cid, 'complaint', 'admin');
        setFlash('success', 'Uw klacht is verzonden. Wij zullen contact met u opnemen.');
    } else {
        setFlash('error', 'Er ging iets mis bij het verzenden van uw klacht.');
    }

    header('Location: ' . BASE_URL . '/portal/complaints.php');
    exit;
}

$pageTitle = 'Klachten & Beroepen';
require_once __DIR__ . '/includes/header.php';
?>

<div class="portal-content">
    <div class="portal-page-header">
        <div class="portal-page-title"><?= htmlspecialchars($pageTitle) ?></div>
        <div class="portal-page-subtitle">Stuur ons een klacht of beroep. We nemen zo snel mogelijk contact op.</div>
    </div>

    <div class="portal-card">
        <?php $flash = getFlash(); if ($flash): ?>
            <div class="alert-portal alert-portal-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= sanitize($flash['message']) ?></div>
        <?php endif; ?>

        <form method="post">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <label>
                    <?= t('type') ?>
                    <select name="complaint_type" required>
                        <option value="complaint">Complaint</option>
                        <option value="appeal">Appeal</option>
                    </select>
                </label>
                <label>
                    <?= t('date') ?>
                    <input type="date" name="complaint_date" value="<?= date('Y-m-d') ?>" disabled>
                </label>
            </div>
            <label style="margin-top:12px;display:block;"><?= t('subject') ?><br>
                <input type="text" name="subject" required style="width:100%;padding:10px;margin-top:6px;" />
            </label>
            <label style="margin-top:12px;display:block;"><?= t('description') ?><br>
                <textarea name="description" required style="width:100%;min-height:140px;padding:10px;margin-top:6px;"></textarea>
            </label>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px;">
                <label>Naam<br>
                    <input type="text" name="complainant_name" value="<?= sanitize($currentUser['full_name'] ?? '') ?>" style="width:100%;padding:10px;margin-top:6px;" />
                </label>
                <label>Email<br>
                    <input type="email" name="complainant_email" value="<?= sanitize($currentUser['email'] ?? '') ?>" style="width:100%;padding:10px;margin-top:6px;" />
                </label>
            </div>
            <label style="margin-top:12px;display:block;">Telefoon<br>
                <input type="text" name="complainant_phone" value="<?= sanitize($currentUser['phone'] ?? '') ?>" style="width:100%;padding:10px;margin-top:6px;" />
            </label>

            <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end;">
                <button type="submit" class="btn-portal btn-portal-primary"><?= t('send') ?></button>
                <a href="<?= BASE_URL ?>/portal/index.php" class="btn-portal btn-portal-outline"><?= t('back') ?></a>
            </div>
        </form>
    </div>

    <?php if (!empty($myComplaints)): ?>
    <div class="portal-card">
        <div class="portal-card-header">
            <div class="portal-card-title"><i class="fas fa-list"></i> Mijn Klachten &amp; Beroepen</div>
        </div>
        <div>
            <table style="width:100%;border-collapse:collapse;margin-top:8px;">
                <thead>
                    <tr style="text-align:left;color:#374151;font-weight:700;">
                        <th style="padding:12px 8px;border-bottom:1px solid #e6f2ec;width:140px;">Datum</th>
                        <th style="padding:12px 8px;border-bottom:1px solid #e6f2ec;width:120px;">Type</th>
                        <th style="padding:12px 8px;border-bottom:1px solid #e6f2ec;">Onderwerp</th>
                        <th style="padding:12px 8px;border-bottom:1px solid #e6f2ec;width:120px;">Status</th>
                        <th style="padding:12px 8px;border-bottom:1px solid #e6f2ec;width:120px;text-align:right;">Acties</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myComplaints as $mc): ?>
                    <tr style="background:white;">
                        <td style="padding:12px 8px;border-bottom:1px solid #f3f7f4;"><?= date('d-m-Y', strtotime($mc['complaint_date'] ?? $mc['date_received'])) ?></td>
                        <td style="padding:12px 8px;border-bottom:1px solid #f3f7f4;"><?php if ($mc['complaint_type']==='appeal') echo 'Beroep'; elseif ($mc['complaint_type']==='feedback') echo 'Feedback'; else echo 'Klacht'; ?></td>
                        <td style="padding:12px 8px;border-bottom:1px solid #f3f7f4;"><?= sanitize($mc['subject'] ?? '') ?></td>
                        <td style="padding:12px 8px;border-bottom:1px solid #f3f7f4;"><?= ucfirst($mc['status']) ?></td>
                        <td style="padding:12px 8px;border-bottom:1px solid #f3f7f4;text-align:right;"><a href="<?= BASE_URL ?>/portal/complaints.php?id=<?= $mc['id'] ?>" class="btn-portal btn-portal-outline">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
