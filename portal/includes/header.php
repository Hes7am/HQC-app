<?php
require_once __DIR__ . '/../../includes/config.php';
requireClientLogin();
$currentUser = getCurrentUser();
$lang = getCurrentLang();
$isRTL = ($lang === 'ar');
$B = BASE_URL;

// Get client info
$clientId = $_SESSION['client_id'] ?? null;
$client = null;
if ($clientId) {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM clients WHERE id = ?');
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    // ensure any existing reports created with company_name are linked to client_id
    // avoid collation mix by using same collation on both sides
    $db->exec("UPDATE ncr_audit_reports n JOIN clients c ON TRIM(n.company_name) COLLATE utf8mb4_unicode_ci = TRIM(c.company_name) COLLATE utf8mb4_unicode_ci SET n.client_id = c.id WHERE n.client_id IS NULL AND n.company_name IS NOT NULL AND n.company_name != ''");
    $db->exec("UPDATE dmc_reports d JOIN clients c ON TRIM(d.company_names) COLLATE utf8mb4_unicode_ci = TRIM(c.company_name) COLLATE utf8mb4_unicode_ci SET d.client_id = c.id WHERE d.client_id IS NULL AND d.company_names IS NOT NULL AND d.company_names != ''");
    $db->exec("UPDATE sampling_forms s JOIN clients c ON TRIM(s.company_name) COLLATE utf8mb4_unicode_ci = TRIM(c.company_name) COLLATE utf8mb4_unicode_ci SET s.client_id = c.id WHERE s.client_id IS NULL AND s.company_name IS NOT NULL AND s.company_name != ''");
}

// Get unread notifications for this client user
$notifications = getUnreadNotifications($_SESSION['user_id'], 'client');
$notifCount = count($notifications);

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $isRTL ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — HQC Client Portal' : 'HQC Client Portal' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= $B ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= $B ?>/assets/css/portal.css">
    <style>
        :root {
            --portal-primary: #1a6b3c;
            --portal-gold: #c9a227;
            --portal-bg: #f0f7f3;
        }
        body { background: var(--portal-bg); }
        .portal-wrapper { display: flex; min-height: 100vh; }
        .portal-sidebar {
            width: 260px;
            background: linear-gradient(180deg, #0d4a28 0%, #1a6b3c 100%);
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 100;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
        }
        .portal-sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .portal-logo { display: flex; align-items: center; gap: 12px; }
        .portal-logo-icon {
            width: 44px; height: 44px;
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
        }
        .portal-logo-text .title { font-size: 16px; font-weight: 700; }
        .portal-logo-text .subtitle { font-size: 11px; opacity: 0.7; }
        .portal-client-info {
            padding: 16px 20px;
            background: rgba(255,255,255,0.07);
            margin: 12px;
            border-radius: 10px;
        }
        .portal-client-name { font-size: 13px; font-weight: 600; }
        .portal-client-code { font-size: 11px; opacity: 0.7; margin-top: 2px; }
        .portal-nav { flex: 1; padding: 8px 0; overflow-y: auto; }
        .portal-nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        .portal-nav-item:hover, .portal-nav-item.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: var(--portal-gold);
        }
        .portal-nav-item i { width: 18px; text-align: center; }
        .portal-nav-badge {
            margin-left: auto;
            background: var(--portal-gold);
            color: #0d4a28;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 10px;
        }
        .portal-nav-section {
            padding: 12px 20px 4px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.5;
        }
        .portal-footer {
            padding: 16px 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .portal-main {
            margin-left: 260px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .portal-topbar {
            background: linear-gradient(90deg, rgba(26,107,60,0.06), rgba(201,162,39,0.03));
            padding: 0 28px;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(13,74,40,0.06);
            position: fixed;
            top: 0;
            left: 260px;
            right: 0;
            z-index: 1000;
            backdrop-filter: blur(2px);
        }
        .portal-topbar-title { font-size: 18px; font-weight: 700; color: var(--portal-primary); }
        .portal-topbar-right { display: flex; align-items: center; gap: 16px; }
        .portal-notif-btn {
            position: relative;
            width: 38px; height: 38px;
            border-radius: 50%;
            background: #f3f4f6;
            border: none;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            color: #6b7280;
            transition: all 0.2s;
        }
        .portal-notif-btn:hover { background: #e5e7eb; color: #1f2937; }
        .portal-notif-count {
            position: absolute; top: -2px; right: -2px;
            background: #dc2626;
            color: white;
            font-size: 9px;
            font-weight: 700;
            width: 16px; height: 16px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
        }
        .portal-content { padding: 28px; flex: 1; }
        .portal-page-header {
            margin-bottom: 24px;
        }
        .portal-page-title {
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
            font-family: 'Playfair Display', serif;
        }
        .portal-page-subtitle { font-size: 14px; color: #6b7280; margin-top: 4px; }
        .portal-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-bottom: 20px;
        }
        .portal-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid #f3f4f6;
        }
        .portal-card-title {
            font-size: 16px;
            font-weight: 700;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .portal-card-title i { color: var(--portal-primary); }
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-accepted { background: #d1fae5; color: #065f46; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        .status-submitted { background: #dbeafe; color: #1e40af; }
        .status-reviewed { background: #e0e7ff; color: #3730a3; }
        .status-draft { background: #f3f4f6; color: #6b7280; }
        .step-flow {
            display: flex;
            gap: 0;
            margin-bottom: 28px;
        }
        .step-item {
            flex: 1;
            text-align: center;
            position: relative;
        }
        .step-item::after {
            content: '';
            position: absolute;
            top: 20px;
            right: -50%;
            width: 100%;
            height: 2px;
            background: #e5e7eb;
            z-index: 0;
        }
        .step-item:last-child::after { display: none; }
        .step-circle {
            width: 40px; height: 40px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 8px;
            font-size: 14px;
            font-weight: 700;
            position: relative;
            z-index: 1;
            border: 2px solid #e5e7eb;
            background: white;
            color: #9ca3af;
        }
        .step-circle.done { background: var(--portal-primary); border-color: var(--portal-primary); color: white; }
        .step-circle.active { background: var(--portal-gold); border-color: var(--portal-gold); color: white; }
        .step-label { font-size: 11px; color: #6b7280; font-weight: 500; }
        .step-label.active { color: var(--portal-primary); font-weight: 700; }
        .btn-portal {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-portal-primary {
            background: linear-gradient(135deg, #1a6b3c, #2d9e5f);
            color: white;
            box-shadow: 0 4px 12px rgba(26,107,60,0.25);
        }
        .btn-portal-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,107,60,0.35); }
        .btn-portal-gold {
            background: linear-gradient(135deg, #c9a227, #e0b830);
            color: white;
            box-shadow: 0 4px 12px rgba(201,162,39,0.25);
        }
        .btn-portal-outline {
            background: white;
            color: var(--portal-primary);
            border: 2px solid var(--portal-primary);
        }
        .btn-portal-outline:hover { background: var(--portal-primary); color: white; }
        .download-box {
            background: linear-gradient(135deg, #f0f7f3, #e8f5ee);
            border: 2px dashed #2d9e5f;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            margin: 16px 0;
        }
        .upload-box {
            background: #f8fafc;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            margin: 16px 0;
            cursor: pointer;
            transition: all 0.2s;
        }
        .upload-box:hover, .upload-box.drag-over {
            border-color: var(--portal-primary);
            background: #f0f7f3;
        }
        .alert-portal {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 16px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            font-size: 14px;
        }
        .alert-portal-info { background: #dbeafe; color: #1e40af; border-left: 4px solid #3b82f6; }
        .alert-portal-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        .alert-portal-warning { background: #fef3c7; color: #92400e; border-left: 4px solid #f59e0b; }
        .alert-portal-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #ef4444; }
        .required-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #fee2e2;
            color: #dc2626;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
        }
    </style>
    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body>
<div class="portal-wrapper">
    <!-- Sidebar -->
    <aside class="portal-sidebar">
        <div class="portal-sidebar-header">
            <div class="portal-logo">
                <a href="<?= $B ?>/portal/index.php" style="display:flex;align-items:center;gap:12px;">
                    <img src="<?= $B ?>/assets/images/logo.png" alt="HQC Portal" class="portal-sidebar-logo">
                </a>
            </div>
        </div>
        <?php if ($client): ?>
        <div class="portal-client-info">
            <div class="portal-client-name"><i class="fas fa-building" style="margin-right:6px;opacity:0.7;"></i><?= htmlspecialchars($client['company_name']) ?></div>
            <div class="portal-client-code"><?= htmlspecialchars($client['client_code'] ?? '') ?></div>
        </div>
        <?php endif; ?>
        <nav class="portal-nav">
            <div class="portal-nav-section"><?= t('navigation') ?></div>
            <a href="<?= $B ?>/portal/index.php" class="portal-nav-item <?= $currentPage === 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> <?= t('dashboard') ?>
            </a>
            <div class="portal-nav-section"><?= t('my_application') ?></div>
            <a href="<?= $B ?>/portal/application.php" class="portal-nav-item <?= $currentPage === 'application.php' ? 'active' : '' ?>">
                <i class="fas fa-file-alt"></i> <?= t('application_form') ?>
            </a>
            <a href="<?= $B ?>/portal/checklist.php" class="portal-nav-item <?= $currentPage === 'checklist.php' ? 'active' : '' ?>" id="checklistNavItem">
                <i class="fas fa-clipboard-check"></i> <?= t('hap_checklist') ?>
            </a>
            <div class="portal-nav-section"><?= t('my_documents') ?></div>
            <a href="<?= $B ?>/portal/my-audits.php" class="portal-nav-item <?= $currentPage === 'my-audits.php' ? 'active' : '' ?>">
                <i class="fas fa-search"></i> <?= t('my_audits') ?>
            </a>
            <a href="<?= $B ?>/portal/my-ncrs.php" class="portal-nav-item <?= $currentPage === 'my-ncrs.php' ? 'active' : '' ?>">
                <i class="fas fa-exclamation-triangle"></i> <?= t('my_ncrs') ?>
            </a>
            <a href="<?= $B ?>/portal/my-certificates.php" class="portal-nav-item <?= $currentPage === 'my-certificates.php' ? 'active' : '' ?>">
                <i class="fas fa-award"></i> <?= t('my_certificates') ?>
            </a>
            <a href="<?= $B ?>/portal/complaints.php" class="portal-nav-item <?= $currentPage === 'complaints.php' ? 'active' : '' ?>">
                <i class="fas fa-comment-dots"></i> <?= t('complaints') ?>
            </a>
            <div class="portal-nav-section"><?= t('forms') ?></div>
            <a href="<?= $B ?>/forms/pork-free.php" class="portal-nav-item">
                <i class="fas fa-ban"></i> <?= t('pork_free_declaration') ?>
                <span class="portal-nav-badge">F0451</span>
            </a>
            <a href="<?= $B ?>/forms/material-declaration.php" class="portal-nav-item">
                <i class="fas fa-boxes"></i> <?= t('material_declaration') ?>
                <span class="portal-nav-badge">F0439</span>
            </a>
        </nav>
        <div class="portal-footer">
            <a href="<?= $B ?>/logout.php" class="portal-nav-item" style="border-radius:8px;">
                <i class="fas fa-sign-out-alt"></i> <?= t('logout') ?>
            </a>
        </div>
    </aside>
    <!-- Main Content -->
    <div class="portal-main">
        <header class="portal-topbar">
            <div class="portal-topbar-title">
                <?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Client Portal' ?>
            </div>
            <div class="portal-topbar-right">
                <!-- Language Switcher -->
                <div style="display:flex;align-items:center;gap:4px;background:#f3f4f6;border-radius:8px;padding:3px;">
                    <a href="<?= $B ?>/lang.php?lang=en" style="padding:4px 9px;border-radius:6px;font-size:11px;font-weight:700;text-decoration:none;transition:all 0.15s;<?= $lang === 'en' ? 'background:#1a6b3c;color:white;' : 'color:#6b7280;' ?>" title="English">EN</a>
                    <a href="<?= $B ?>/lang.php?lang=ar" style="padding:4px 9px;border-radius:6px;font-size:11px;font-weight:700;text-decoration:none;transition:all 0.15s;<?= $lang === 'ar' ? 'background:#1a6b3c;color:white;' : 'color:#6b7280;' ?>" title="&#x627;&#x644;&#x639;&#x631;&#x628;&#x64A;&#x629;">AR</a>
                    <a href="<?= $B ?>/lang.php?lang=nl" style="padding:4px 9px;border-radius:6px;font-size:11px;font-weight:700;text-decoration:none;transition:all 0.15s;<?= $lang === 'nl' ? 'background:#1a6b3c;color:white;' : 'color:#6b7280;' ?>" title="Nederlands">NL</a>
                </div>
                <!-- Notifications -->
                <button class="portal-notif-btn" onclick="toggleNotifications()" title="<?= t('notifications') ?>">
                    <i class="fas fa-bell"></i>
                    <?php if ($notifCount > 0): ?>
                    <span class="portal-notif-count"><?= $notifCount ?></span>
                    <?php endif; ?>
                </button>
                <!-- User info -->
                <div style="display:flex;align-items:center;gap:8px;">
                    <div style="width:34px;height:34px;background:linear-gradient(135deg,#1a6b3c,#2d9e5f);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:14px;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <div style="font-size:13px;font-weight:600;color:#1f2937;"><?= htmlspecialchars($currentUser['full_name'] ?? '') ?></div>
                        <div style="font-size:11px;color:#6b7280;"><?= t('clients') ?></div>
                    </div>
                </div>
            </div>
        </header>
        <!-- Flash Messages -->
        <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert-portal alert-portal-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin:16px 28px 0;">
            <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= htmlspecialchars($flash['message']) ?>
        </div>
        <?php endif; ?>
        <div class="portal-content">
