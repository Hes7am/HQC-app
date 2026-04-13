<?php
require_once __DIR__ . '/includes/header.php';
requireClientLogin();
$lang = getCurrentLang();
$db = getDB();

$id = intval($_GET['id'] ?? 0);
$audit = null;
if ($id > 0) {
    $stmt = $db->prepare('SELECT ap.*, u.full_name as auditor_name FROM audit_plans ap LEFT JOIN users u ON ap.created_by = u.id WHERE ap.id = ? AND ap.client_id = ?');
    $stmt->execute([$id, $_SESSION['client_id'] ?? 0]);
    $audit = $stmt->fetch();
}

if (!$audit) {
    setFlash('error', 'Audit not found or you do not have permission to view it.');
    header('Location: ' . BASE_URL . '/portal/my-audits.php');
    exit;
}

if (!empty($audit['hqc_team'])) $audit['hqc_team'] = json_decode($audit['hqc_team'], true);
if (!empty($audit['company_team'])) $audit['company_team'] = json_decode($audit['company_team'], true);

$pageTitle = 'Audit Detail';
?>
<div class="portal-page-header">
    <div class="portal-page-title">Audit — <?= htmlspecialchars($audit['company_name'] ?? '') ?></div>
    <div class="portal-page-subtitle"><?= $audit['audit_date'] ? date('d M Y', strtotime($audit['audit_date'])) : '' ?></div>
</div>

<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-clipboard-list"></i> Audit Details</div>
        <div>
            <a href="<?= BASE_URL ?>/portal/my-audits.php" class="btn-portal btn-portal-outline">Back</a>
            <button onclick="window.print()" class="btn-portal btn-portal-primary">Print</button>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Company</label>
                <div class="form-value"><?= htmlspecialchars($audit['company_name'] ?? '') ?></div>
            </div>
            <div class="form-group">
                <label class="form-label">Audit Date</label>
                <div class="form-value"><?= $audit['audit_date'] ? date('d M Y', strtotime($audit['audit_date'])) : 'TBD' ?></div>
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <div class="form-value"><?= htmlspecialchars($audit['status'] ?? '') ?></div>
            </div>
            <div class="form-group">
                <label class="form-label">Created By</label>
                <div class="form-value"><?= htmlspecialchars($audit['auditor_name'] ?? '') ?> — <?= htmlspecialchars($audit['created_at'] ?? '') ?></div>
            </div>
        </div>

        <div class="card form-section" style="margin-top:16px;">
            <div class="card-header"><div class="card-title">Audit Types</div></div>
            <div class="card-body">
                <?php
                $types = [];
                if ($audit['audit_type_stage1_remote']) $types[] = 'Stage 1 Remote';
                if ($audit['audit_type_stage1_onsite']) $types[] = 'Stage 1 On-site';
                if ($audit['audit_type_stage2_onsite']) $types[] = 'Stage 2 On-site';
                if ($audit['audit_type_stage2_remote']) $types[] = 'Stage 2 Remote';
                if ($audit['audit_type_recertification']) $types[] = 'Re-Cert';
                if ($audit['audit_type_surveillance']) $types[] = 'Surveillance';
                echo $types ? '<div>' . implode(', ', $types) . '</div>' : '<div>—</div>';
                ?>
            </div>
        </div>

        <div class="card form-section" style="margin-top:16px;">
            <div class="card-header"><div class="card-title">Objectives & Standards</div></div>
            <div class="card-body">
                <div style="margin-bottom:8px;"><strong>Objectives:</strong>
                <?php
                $objs = [];
                if ($audit['obj_documentation']) $objs[] = 'Documentation';
                if ($audit['obj_conformance']) $objs[] = 'Conformance';
                if ($audit['obj_production']) $objs[] = 'Production';
                if ($audit['obj_slaughtering']) $objs[] = 'Slaughtering';
                if ($audit['obj_system_validation']) $objs[] = 'System Validation';
                if ($audit['obj_animal_welfare']) $objs[] = 'Animal Welfare';
                if ($audit['obj_ncr_implementation']) $objs[] = 'NCR Implementation';
                echo $objs ? implode(', ', $objs) : '—';
                ?></div>
                <div><strong>Standards:</strong>
                <?php
                $stds = [];
                if ($audit['standard_gso2055']) $stds[] = 'GSO 2055';
                if ($audit['standard_smiic1']) $stds[] = 'SMIIC 1';
                if ($audit['standard_ms1500']) $stds[] = 'MS 1500';
                if ($audit['standard_bpjph']) $stds[] = 'BPJPH';
                echo $stds ? implode(', ', $stds) : ($audit['standard_other'] ?: '—');
                ?></div>
            </div>
        </div>

        <div class="card form-section" style="margin-top:16px;">
            <div class="card-header"><div class="card-title">Teams</div></div>
            <div class="card-body">
                <div style="display:flex;gap:24px;flex-wrap:wrap;">
                    <div style="flex:1;min-width:220px;">
                        <strong>HQC Team</strong>
                        <ul>
                            <?php foreach ($audit['hqc_team'] ?? [] as $m): ?>
                                <li><?= htmlspecialchars(($m['name'] ?? '') . ' — ' . ($m['position'] ?? '')) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div style="flex:1;min-width:220px;">
                        <strong>Company Team</strong>
                        <ul>
                            <?php foreach ($audit['company_team'] ?? [] as $m): ?>
                                <li><?= htmlspecialchars(($m['name'] ?? '') . ' — ' . ($m['position'] ?? '')) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="card form-section" style="margin-top:16px;">
            <div class="card-header"><div class="card-title">Agenda / Timing</div></div>
            <div class="card-body">
                <div><strong>Day 1:</strong> <?= nl2br(htmlspecialchars($audit['agenda_date1'] ?? '')) ?> — <?= htmlspecialchars($audit['total_hours_date1'] ?? '0') ?> hours</div>
                <div style="margin-top:8px;"><strong>Day 2:</strong> <?= nl2br(htmlspecialchars($audit['agenda_date2'] ?? '')) ?> — <?= htmlspecialchars($audit['total_hours_date2'] ?? '0') ?> hours</div>
            </div>
        </div>

        <div class="card form-section" style="margin-top:16px;">
            <div class="card-header"><div class="card-title">Remarks</div></div>
            <div class="card-body">
                <?= nl2br(htmlspecialchars($audit['remarks'] ?? '')) ?: '<em>No remarks</em>' ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
