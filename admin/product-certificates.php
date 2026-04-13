<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Product Certificates';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / Product Certificates';
requireAdminOrAuditor();
$db = getDB();

$clientId = $_GET['client_id'] ?? null;
$batchId = $_GET['batch_id'] ?? null;

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $fileId = $_POST['file_id'] ?? null;
    $newStatus = $_POST['new_status'] ?? 'pending';
    if ($fileId && in_array($newStatus, ['pending','reviewed','approved','rejected'])) {
        $stmt = $db->prepare("UPDATE product_certificate_uploads SET status=? WHERE id=?");
        $stmt->execute([$newStatus, $fileId]);
    }
    header('Location: ' . BASE_URL . '/admin/product-certificates.php' . ($clientId ? '?client_id=' . $clientId : '') . ($batchId ? '&batch_id=' . $batchId : ''));
    exit;
}

// Fetch certificates
$where = '1=1';
$params = [];
if ($clientId) { $where .= ' AND pcu.client_id = ?'; $params[] = $clientId; }
if ($batchId) { $where .= ' AND pcu.batch_id = ?'; $params[] = $batchId; }

$stmt = $db->prepare("
    SELECT pcu.*, c.company_name, c.client_code
    FROM product_certificate_uploads pcu
    LEFT JOIN clients c ON pcu.client_id = c.id
    WHERE $where
    ORDER BY pcu.created_at DESC
");
$stmt->execute($params);
$certs = $stmt->fetchAll();

// If no specific client selected, fetch clients with certificate counts for the summary view
$clientsWithCounts = [];
if (!$clientId) {
    $stmt2 = $db->prepare("SELECT c.id, c.company_name, c.client_code, COUNT(pcu.id) AS cert_count FROM clients c LEFT JOIN product_certificate_uploads pcu ON pcu.client_id = c.id GROUP BY c.id HAVING cert_count > 0 ORDER BY cert_count DESC, c.company_name ASC");
    $stmt2->execute();
    $clientsWithCounts = $stmt2->fetchAll();
}

// Fetch all clients for filter
$allClients = $db->query("SELECT id, company_name, client_code FROM clients ORDER BY company_name")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background:linear-gradient(135deg,#0891b2,#06b6d4);">
                <i class="fas fa-certificate"></i>
            </div>
            <div>
                <div class="page-title">Product Certificates</div>
                <div class="page-subtitle">Review certificates uploaded by clients</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card" style="margin-bottom:20px;padding:16px 20px;">
    <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <div>
            <label style="font-size:12px;font-weight:600;color:#374151;display:block;margin-bottom:4px;">Filter by Client</label>
            <select name="client_id" class="form-control" style="min-width:220px;">
                <option value="">All Clients</option>
                <?php foreach ($allClients as $cl): ?>
                <option value="<?= $cl['id'] ?>" <?= $clientId == $cl['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cl['company_name']) ?> (<?= htmlspecialchars($cl['client_code'] ?? '') ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:12px;font-weight:600;color:#374151;display:block;margin-bottom:4px;">Batch ID</label>
            <input type="text" name="batch_id" value="<?= htmlspecialchars($batchId ?? '') ?>" class="form-control" placeholder="e.g. B1234567890" style="min-width:180px;">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
        <a href="<?= BASE_URL ?>/admin/product-certificates.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
    </form>
</div>

<!-- Certificates Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-certificate"></i> Uploaded Certificates</h3>
        <span style="font-size:13px;color:#6b7280;"><?= count($certs) ?> file(s)</span>
    </div>
    <?php if (!$clientId): ?>
        <!-- Show clients with certificate counts -->
        <?php if (empty($clientsWithCounts)): ?>
            <div style="text-align:center;padding:60px;color:#9ca3af;">
                <i class="fas fa-building" style="font-size:48px;margin-bottom:16px;display:block;color:#d1d5db;"></i>
                <div style="font-size:16px;font-weight:600;color:#6b7280;">No companies with product certificates found</div>
            </div>
        <?php else: ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;padding:12px;">
                <?php foreach ($clientsWithCounts as $cl): ?>
                    <a href="<?= BASE_URL ?>/admin/product-certificates.php?client_id=<?= $cl['id'] ?>" style="display:block;padding:14px;border-radius:8px;border:1px solid #e6f4f1;background:white;text-decoration:none;color:inherit;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                            <div style="font-weight:700;color:#134e4a;"><?= htmlspecialchars($cl['company_name']) ?></div>
                            <div style="background:#ecfdf5;color:#065f46;padding:6px 10px;border-radius:999px;font-weight:700;font-size:13px;"><?= (int)$cl['cert_count'] ?></div>
                        </div>
                        <div style="font-size:12px;color:#6b7280;margin-top:6px;"><?= htmlspecialchars($cl['client_code'] ?? '') ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
    <?php if (empty($certs)): ?>
        <div style="text-align:center;padding:60px;color:#9ca3af;">
            <i class="fas fa-certificate" style="font-size:48px;margin-bottom:16px;display:block;color:#d1d5db;"></i>
            <div style="font-size:16px;font-weight:600;color:#6b7280;">No certificates found for this company</div>
        </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="background:#f9fafb;border-bottom:2px solid #e5e7eb;">
                    <th style="padding:10px 14px;text-align:left;font-weight:700;color:#374151;">#</th>
                    <th style="padding:10px 14px;text-align:left;font-weight:700;color:#374151;">Client</th>
                    <th style="padding:10px 14px;text-align:left;font-weight:700;color:#374151;">File Name</th>
                    <th style="padding:10px 14px;text-align:left;font-weight:700;color:#374151;">Batch</th>
                    <th style="padding:10px 14px;text-align:center;font-weight:700;color:#374151;">Size</th>
                    <th style="padding:10px 14px;text-align:left;font-weight:700;color:#374151;">Uploaded</th>
                    <th style="padding:10px 14px;text-align:center;font-weight:700;color:#374151;">Status</th>
                    <th style="padding:10px 14px;text-align:center;font-weight:700;color:#374151;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($certs as $i => $cert):
                    $ext = strtolower(pathinfo($cert['original_name'], PATHINFO_EXTENSION));
                    $icon = in_array($ext, ['pdf']) ? 'fa-file-pdf' : (
                        in_array($ext, ['jpg','jpeg','png','gif','bmp','tiff','tif','webp']) ? 'fa-file-image' : (
                            in_array($ext, ['xlsx','xls']) ? 'fa-file-excel' : (
                                in_array($ext, ['doc','docx']) ? 'fa-file-word' : (
                                    in_array($ext, ['zip']) ? 'fa-file-archive' : 'fa-file'
                                )
                            )
                        )
                    );
                    $iconColor = in_array($ext, ['pdf']) ? '#dc2626' : (
                        in_array($ext, ['jpg','jpeg','png','gif','bmp','tiff','tif','webp']) ? '#2563eb' : (
                            in_array($ext, ['xlsx','xls']) ? '#16a34a' : '#6b7280'
                        )
                    );
                    $statusColors = ['pending'=>'background:#fef3c7;color:#92400e', 'reviewed'=>'background:#dbeafe;color:#1e40af', 'approved'=>'background:#d1fae5;color:#065f46', 'rejected'=>'background:#fee2e2;color:#991b1b'];
                    $sc = $statusColors[$cert['status']] ?? 'background:#f3f4f6;color:#6b7280';
                    $filePath = BASE_URL . '/' . $cert['file_path'];
                ?>
                <tr style="border-bottom:1px solid #f3f4f6;<?= $i % 2 === 0 ? '' : 'background:#f9fafb;' ?>">
                    <td style="padding:10px 14px;color:#9ca3af;"><?= $i + 1 ?></td>
                    <td style="padding:10px 14px;">
                        <div style="font-weight:600;color:#1f2937;"><?= htmlspecialchars($cert['company_name'] ?? '—') ?></div>
                        <div style="font-size:11px;color:#9ca3af;"><?= htmlspecialchars($cert['client_code'] ?? '') ?></div>
                    </td>
                    <td style="padding:10px 14px;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <i class="fas <?= $icon ?>" style="color:<?= $iconColor ?>;font-size:16px;"></i>
                            <span style="font-size:13px;color:#1f2937;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($cert['original_name']) ?>"><?= htmlspecialchars($cert['original_name']) ?></span>
                        </div>
                    </td>
                    <td style="padding:10px 14px;font-family:monospace;font-size:11px;color:#1a6b3c;"><?= htmlspecialchars($cert['batch_id']) ?></td>
                    <td style="padding:10px 14px;text-align:center;color:#6b7280;"><?= $cert['file_size'] ? round($cert['file_size'] / 1024) . ' KB' : '—' ?></td>
                    <td style="padding:10px 14px;color:#6b7280;"><?= date('d M Y H:i', strtotime($cert['created_at'])) ?></td>
                    <td style="padding:10px 14px;text-align:center;">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="update_status" value="1">
                            <input type="hidden" name="file_id" value="<?= $cert['id'] ?>">
                            <select name="new_status" onchange="this.form.submit()" style="padding:3px 8px;border-radius:6px;border:1px solid #e5e7eb;font-size:11px;font-weight:700;<?= $sc ?>">
                                <option value="pending" <?= $cert['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="reviewed" <?= $cert['status'] === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                <option value="approved" <?= $cert['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= $cert['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </form>
                    </td>
                    <td style="padding:10px 14px;text-align:center;">
                        <a href="<?= $filePath ?>" target="_blank" class="btn btn-primary btn-sm" title="View/Download">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="<?= $filePath ?>" download class="btn btn-secondary btn-sm" title="Download">
                            <i class="fas fa-download"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
