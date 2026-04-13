<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Notifications';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / Notifications';
requireAdminOrAuditor();
$db = getDB();

// Mark notification as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE id=?");
    $stmt->execute([$_GET['mark_read']]);
    header('Location: ' . BASE_URL . '/admin/notifications.php');
    exit;
}

// Mark all as read
if (isset($_POST['mark_all_read'])) {
    $role = $_SESSION['role'];
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE for_user_id=? OR (for_user_id IS NULL AND (for_role=? OR for_role='all'))");
    $stmt->execute([$userId, $role]);
    header('Location: ' . BASE_URL . '/admin/notifications.php');
    exit;
}

$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'unread';

if ($filter === 'all') {
    $stmt = $db->prepare("
        SELECT n.*, af.company_name AS app_company_name
        FROM notifications n
        LEFT JOIN application_forms af ON n.related_id = af.id AND n.related_type = 'application'
        WHERE (n.for_user_id=? OR (n.for_user_id IS NULL AND (n.for_role=? OR n.for_role='all')))
        ORDER BY n.created_at DESC LIMIT 100
    ");
} else {
    $stmt = $db->prepare("
        SELECT n.*, af.company_name AS app_company_name
        FROM notifications n
        LEFT JOIN application_forms af ON n.related_id = af.id AND n.related_type = 'application'
        WHERE n.is_read=0 AND (n.for_user_id=? OR (n.for_user_id IS NULL AND (n.for_role=? OR n.for_role='all')))
        ORDER BY n.created_at DESC LIMIT 100
    ");
}
$stmt->execute([$userId, $role]);
$notifications = $stmt->fetchAll();

// Count unread
$stmtCount = $db->prepare("SELECT COUNT(*) FROM notifications WHERE is_read=0 AND (for_user_id=? OR (for_user_id IS NULL AND (for_role=? OR for_role='all')))");
$stmtCount->execute([$userId, $role]);
$unreadCount = $stmtCount->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon" style="background: linear-gradient(135deg, #c9a227, #e0b830);">
                <i class="fas fa-bell"></i>
            </div>
            <div>
                <div class="page-title">Notifications</div>
                <div class="page-subtitle">
                    Review alerts from client activities
                    <?php if ($unreadCount > 0): ?>
                    &mdash; <span style="color:#dc2626;font-weight:700;"><?= $unreadCount ?> unread</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="page-actions" style="display:flex;gap:10px;">
            <a href="?filter=unread" class="btn btn-<?= $filter === 'unread' ? 'primary' : 'secondary' ?>">
                <i class="fas fa-envelope"></i> Unread
                <?php if ($unreadCount > 0): ?>
                <span style="background:#dc2626;color:white;border-radius:10px;padding:1px 7px;font-size:11px;margin-left:4px;"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <a href="?filter=all" class="btn btn-<?= $filter === 'all' ? 'primary' : 'secondary' ?>">
                <i class="fas fa-list"></i> All
            </a>
            <form method="POST" style="display:inline;">
                <button type="submit" name="mark_all_read" class="btn btn-secondary">
                    <i class="fas fa-check-double"></i> Mark All Read
                </button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <?php if (empty($notifications)): ?>
    <div style="text-align:center;padding:60px;color:#9ca3af;">
        <i class="fas fa-bell-slash" style="font-size:48px;margin-bottom:16px;display:block;color:#d1d5db;"></i>
        <div style="font-size:16px;font-weight:600;color:#6b7280;">No <?= $filter === 'unread' ? 'unread ' : '' ?>notifications</div>
        <div style="font-size:13px;color:#9ca3af;margin-top:8px;">You're all caught up!</div>
    </div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:0;">
        <?php foreach ($notifications as $notif):
            $icon = match($notif['type']) {
                'new_application' => 'fa-file-alt',
                'checklist_submitted' => 'fa-clipboard-check',
                'master_table_uploaded' => 'fa-file-excel',
                'application_reviewed' => 'fa-gavel',
                'product_certificates_uploaded' => 'fa-certificate',
                default => 'fa-bell'
            };
            $color = match($notif['type']) {
                'new_application' => '#3b82f6',
                'checklist_submitted' => '#1a6b3c',
                'master_table_uploaded' => '#c9a227',
                'application_reviewed' => '#8b5cf6',
                'product_certificates_uploaded' => '#0891b2',
                default => '#6b7280'
            };
            // For new_application: link to review page AND to applications list
            $actionUrl = match($notif['type']) {
                'new_application' => BASE_URL . '/admin/review-application.php?id=' . $notif['related_id'],
                'checklist_submitted' => BASE_URL . '/admin/review-checklist.php?id=' . $notif['related_id'],
                'master_table_uploaded' => BASE_URL . '/admin/review-checklist.php?client_id=' . $notif['related_id'],
                'application_reviewed' => BASE_URL . '/records/applications.php',
                'product_certificates_uploaded' => BASE_URL . '/admin/product-certificates.php?client_id=' . $notif['related_id'],
                default => '#'
            };
            $listUrl = ($notif['type'] === 'new_application')
                ? BASE_URL . '/records/applications.php'
                : null;
            // Display company name from joined application_forms if available
            $companyDisplay = !empty($notif['app_company_name']) ? $notif['app_company_name'] : null;
        ?>
        <div style="display:flex;align-items:flex-start;gap:16px;padding:18px 24px;border-bottom:1px solid #f3f4f6;<?= !$notif['is_read'] ? 'background:linear-gradient(135deg,#eff6ff,#f8faff);border-left:4px solid ' . $color . ';' : 'border-left:4px solid transparent;' ?>transition:background 0.2s;" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='<?= !$notif['is_read'] ? 'linear-gradient(135deg,#eff6ff,#f8faff)' : 'white' ?>'">
            <div style="width:44px;height:44px;border-radius:12px;background:<?= $color ?>20;display:flex;align-items:center;justify-content:center;flex-shrink:0;border:1px solid <?= $color ?>30;">
                <i class="fas <?= $icon ?>" style="color:<?= $color ?>;font-size:18px;"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;flex-wrap:wrap;">
                    <strong style="font-size:14px;color:#1f2937;"><?= htmlspecialchars($notif['title']) ?></strong>
                    <?php if (!$notif['is_read']): ?>
                    <span style="background:#3b82f6;color:white;font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;">NEW</span>
                    <?php endif; ?>
                    <?php if ($companyDisplay): ?>
                    <span style="background:#f3f4f6;color:#374151;font-size:11px;font-weight:600;padding:2px 8px;border-radius:10px;"><i class="fas fa-building" style="margin-right:4px;"></i><?= htmlspecialchars($companyDisplay) ?></span>
                    <?php endif; ?>
                </div>
                <div style="font-size:13px;color:#6b7280;margin-bottom:6px;"><?= htmlspecialchars($notif['message'] ?? '') ?></div>
                <div style="font-size:11px;color:#9ca3af;">
                    <i class="fas fa-clock" style="margin-right:4px;"></i><?= date('d M Y H:i', strtotime($notif['created_at'])) ?>
                    <?php if ($notif['type'] === 'new_application' && $notif['related_id']): ?>
                    &nbsp;&bull;&nbsp; Application #F0422-<?= str_pad($notif['related_id'], 4, '0', STR_PAD_LEFT) ?>
                    <?php endif; ?>
                </div>
            </div>
            <div style="display:flex;gap:8px;flex-shrink:0;align-items:center;">
                <?php if ($actionUrl !== '#'): ?>
                <a href="<?= $actionUrl ?>" class="btn btn-primary btn-sm" title="Review Application" onclick="<?php if (!$notif['is_read']): ?>markRead(<?= $notif['id'] ?>)<?php endif; ?>">
                    <i class="fas fa-gavel"></i> Review
                </a>
                <?php endif; ?>
                <?php if ($listUrl): ?>
                <a href="<?= $listUrl ?>" class="btn btn-secondary btn-sm" title="View All Applications">
                    <i class="fas fa-list"></i>
                </a>
                <?php endif; ?>
                <?php if (!$notif['is_read']): ?>
                <a href="?mark_read=<?= $notif['id'] ?>&filter=<?= $filter ?>" class="btn btn-secondary btn-sm" title="Mark as read">
                    <i class="fas fa-check"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function markRead(id) {
    fetch('<?= BASE_URL ?>/admin/notifications.php?mark_read=' + id, {method:'GET'});
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
