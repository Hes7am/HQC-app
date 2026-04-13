<?php
require_once __DIR__ . '/config.php';
requireLogin();
$currentUser = getCurrentUser();
$lang = getCurrentLang();
$isRTL = ($lang === 'ar');
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
function isActive($page, $dir = '') {
    global $currentPage, $currentDir;
    if ($dir && $currentDir !== $dir) return '';
    return ($currentPage === $page) ? 'active' : '';
}
$B = BASE_URL;
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $isRTL ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — HQC' : 'Halal Quality Control' ?></title>
    <link rel="stylesheet" href="<?= $B ?>/assets/css/main.css">
    <?php if ($isRTL): ?>
    <link rel="stylesheet" href="<?= $B ?>/assets/css/rtl.css">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body class="<?= $isRTL ? 'rtl' : '' ?>">
    <script>window.HQC = window.HQC || {}; window.HQC.baseUrl = '<?= $B ?>';</script>
    <!-- Sidebar Navigation -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo-container">
                <a href="<?= $B ?>/index.php">
                    <img src="<?= $B ?>/assets/images/logo.png" alt="HQC" class="sidebar-logo">
                </a>
            </div>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-chevron-<?= $isRTL ? 'right' : 'left' ?>"></i>
            </button>
        </div>
        <!-- User info in sidebar -->
        <div class="sidebar-user">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-info">
                <span class="user-name"><?= sanitize($currentUser['full_name'] ?? 'User') ?></span>
                <span class="user-role"><?= ucfirst($currentUser['role'] ?? 'staff') ?></span>
            </div>
        </div>
        <div class="sidebar-nav">
            <!-- Dashboard -->
            <a href="<?= $B ?>/index.php" class="nav-item <?= isActive('index.php') ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span><?= t('dashboard') ?></span>
            </a>
            <!-- CLIENTS -->
            <div class="nav-section">
                <span class="nav-section-title"><?= t('clients') ?></span>
                <a href="<?= $B ?>/clients/index.php" class="nav-item <?= isActive('index.php','clients') ?>">
                    <i class="fas fa-building"></i>
                    <span><?= t('all_clients') ?></span>
                </a>
                <a href="<?= $B ?>/clients/add.php" class="nav-item <?= isActive('add.php','clients') ?>">
                    <i class="fas fa-plus-circle"></i>
                    <span><?= t('new_client') ?></span>
                </a>
            </div>
            <!-- WORKFLOW -->
            <div class="nav-section">
                <span class="nav-section-title"><?= t('workflow') ?></span>
                <a href="<?= $B ?>/workflow/index.php" class="nav-item <?= isActive('index.php','workflow') ?>">
                    <i class="fas fa-project-diagram"></i>
                    <span><?= t('workflow_overview') ?></span>
                </a>
                <a href="<?= $B ?>/certificates/index.php" class="nav-item <?= isActive('index.php','certificates') ?>">
                    <i class="fas fa-award"></i>
                    <span><?= t('certificates') ?></span>
                </a>
                <a href="<?= $B ?>/standards/index.php" class="nav-item <?= isActive('index.php','standards') ?>">
                    <i class="fas fa-book"></i>
                    <span><?= t('standards') ?></span>
                </a>
            </div>
            <!-- FORMS -->
            <div class="nav-section">
                <span class="nav-section-title"><?= t('forms') ?></span>
                <a href="<?= $B ?>/forms/application.php" class="nav-item <?= isActive('application.php','forms') ?>">
                    <i class="fas fa-file-alt"></i>
                    <span>Application Form</span>
                    <span class="nav-badge">F0422</span>
                </a>
                <a href="<?= $B ?>/forms/checklist.php" class="nav-item <?= isActive('checklist.php','forms') ?>">
                    <i class="fas fa-clipboard-check"></i>
                    <span><?= t('checklist') ?></span>
                    <span class="nav-badge">F0427</span>
                </a>
                <a href="<?= $B ?>/forms/audit-plan.php" class="nav-item <?= isActive('audit-plan.php','forms') ?>">
                    <i class="fas fa-clipboard-list"></i>
                    <span><?= t('audit_plan') ?></span>
                    <span class="nav-badge">F0401</span>
                </a>
                <a href="<?= $B ?>/forms/ncr-report.php" class="nav-item <?= isActive('ncr-report.php','forms') ?>">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?= t('ncr_report') ?></span>
                    <span class="nav-badge">F0436</span>
                </a>
                <a href="<?= $B ?>/forms/dmc-report.php" class="nav-item <?= isActive('dmc-report.php','forms') ?>">
                    <i class="fas fa-gavel"></i>
                    <span><?= t('dmc_report') ?></span>
                    <span class="nav-badge">F0403</span>
                </a>
                <a href="<?= $B ?>/forms/sampling.php" class="nav-item <?= isActive('sampling.php','forms') ?>">
                    <i class="fas fa-flask"></i>
                    <span><?= t('sampling_form') ?></span>
                    <span class="nav-badge">F0449</span>
                </a>
                <a href="<?= $B ?>/forms/attendance.php" class="nav-item <?= isActive('attendance.php','forms') ?>">
                    <i class="fas fa-users"></i>
                    <span><?= t('audit_attendance') ?></span>
                </a>
            </div>
            <!-- RECORDS -->
            <div class="nav-section">
                <span class="nav-section-title"><?= t('records') ?></span>
                <a href="<?= $B ?>/records/applications.php" class="nav-item <?= isActive('applications.php','records') ?>">
                    <i class="fas fa-folder-open"></i>
                    <span><?= t('applications') ?></span>
                </a>
                <a href="<?= $B ?>/records/audits.php" class="nav-item <?= isActive('audits.php','records') ?>">
                    <i class="fas fa-search"></i>
                    <span><?= t('audit_plans') ?></span>
                </a>
                <a href="<?= $B ?>/records/audit_attendance.php" class="nav-item <?= isActive('audit_attendance.php','records') ?>">
                    <i class="fas fa-users"></i>
                    <span><?= t('audit_attendance') ?></span>
                </a>
                <a href="<?= $B ?>/records/ncrs.php" class="nav-item <?= isActive('ncrs.php','records') ?>">
                    <i class="fas fa-list-alt"></i>
                    <span><?= t('ncr_reports') ?></span>
                </a>
                <a href="<?= $B ?>/records/dmc.php" class="nav-item <?= isActive('dmc.php','records') ?>">
                    <i class="fas fa-balance-scale"></i>
                    <span><?= t('dmc_reports') ?></span>
                </a>
                <a href="<?= $B ?>/records/sampling.php" class="nav-item <?= isActive('sampling.php','records') ?>">
                    <i class="fas fa-vials"></i>
                    <span><?= t('sampling') ?></span>
                </a>
                <a href="<?= $B ?>/records/checklists.php" class="nav-item <?= isActive('checklists.php','records') ?>">
                    <i class="fas fa-tasks"></i>
                    <span><?= t('checklist') ?></span>
                </a>
            </div>
            <!-- MANAGEMENT -->
            <div class="nav-section">
                <span class="nav-section-title"><?= t('management') ?></span>
                <a href="<?= $B ?>/complaints/index.php" class="nav-item <?= isActive('index.php','complaints') ?>">
                    <i class="fas fa-comment-alt"></i>
                    <span><?= t('complaints') ?></span>
                </a>
                <!-- Invoices removed per request -->
                <a href="<?= $B ?>/admin/notifications.php" class="nav-item <?= isActive('notifications.php','admin') ?>" id="navNotifications">
                    <i class="fas fa-bell"></i>
                    <span><?= t('notifications') ?></span>
                    <?php
                    $notifDb = getDB();
                    $notifRole = $currentUser['role'] ?? '';
                    $notifUserId = $currentUser['id'] ?? 0;
                    $notifStmt = $notifDb->prepare("SELECT COUNT(*) FROM notifications WHERE is_read=0 AND (for_user_id=? OR (for_user_id IS NULL AND (for_role=? OR for_role='all')))");
                    $notifStmt->execute([$notifUserId, $notifRole]);
                    $notifCount = $notifStmt->fetchColumn();
                    if ($notifCount > 0): ?>
                    <span class="nav-badge" style="background:#dc2626;"><?= $notifCount ?></span>
                    <?php endif; ?>
                </a>
                <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                <a href="<?= $B ?>/admin/client-accounts.php" class="nav-item <?= isActive('client-accounts.php','admin') ?>">
                    <i class="fas fa-user-shield"></i>
                    <span><?= t('all_clients') ?></span>
                </a>
                <a href="<?= $B ?>/admin/users.php" class="nav-item <?= isActive('users.php','admin') ?>">
                    <i class="fas fa-user-cog"></i>
                    <span><?= t('user_management') ?></span>
                </a>
                <a href="<?= $B ?>/admin/product-certificates.php" class="nav-item <?= isActive('product-certificates.php','admin') ?>">
                    <i class="fas fa-boxes"></i>
                    <span>Product Certificates</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="sidebar-footer">
            <a href="<?= $B ?>/logout.php" class="nav-item logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span><?= t('logout') ?></span>
            </a>
        </div>
    </nav>
    <!-- Main Content -->
    <div class="main-wrapper" id="mainWrapper">
        <!-- Top Bar -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="mobile-toggle" id="mobileToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="breadcrumb">
                    <?= isset($breadcrumb) ? $breadcrumb : '<a href="' . $B . '/index.php">' . t('dashboard') . '</a>' ?>
                </div>
            </div>
            <div class="topbar-right">
                <!-- Language Switcher -->
                <div class="lang-switcher">
                    <a href="<?= $B ?>/lang.php?lang=en" class="lang-btn <?= $lang === 'en' ? 'active' : '' ?>" title="English">EN</a>
                    <a href="<?= $B ?>/lang.php?lang=ar" class="lang-btn <?= $lang === 'ar' ? 'active' : '' ?>" title="العربية">AR</a>
                    <a href="<?= $B ?>/lang.php?lang=nl" class="lang-btn <?= $lang === 'nl' ? 'active' : '' ?>" title="Nederlands">NL</a>
                </div>
                <div class="topbar-date" data-dblhref="<?= $B ?>/planner_app/index.php" title="Open planner (dubbelklik)" style="cursor:pointer;">
                    <i class="fas fa-calendar-alt"></i>
                    <span><?= date('d F Y') ?></span>
                </div>
                <a href="<?= $B ?>/admin/notifications.php" class="btn btn-sm btn-secondary" style="margin-<?= $isRTL ? 'right' : 'left' ?>:0.5rem;position:relative;" title="Notifications">
                    <i class="fas fa-bell"></i>
                    <?php if (!empty($notifCount) && $notifCount > 0): ?>
                    <span style="position:absolute;top:-4px;right:-4px;background:#dc2626;color:white;font-size:10px;font-weight:700;border-radius:50%;width:18px;height:18px;display:flex;align-items:center;justify-content:center;"><?= $notifCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= $B ?>/clients/add.php" class="btn btn-sm btn-primary" style="margin-<?= $isRTL ? 'right' : 'left' ?>:0.5rem;">
                    <i class="fas fa-plus"></i> <?= t('new_client') ?>
                </a>
            </div>
        </header>
        <!-- Flash Messages -->
        <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>" id="flashMessage">
            <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= sanitize($flash['message']) ?>
            <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
        </div>
        <?php endif; ?>
        <main class="content">
