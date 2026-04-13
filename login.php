<?php
require_once 'includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'client') {
        header('Location: ' . BASE_URL . '/portal/index.php');
    } else {
        header('Location: ' . BASE_URL . '/index.php');
    }
    exit;
}

$lang = getCurrentLang();
$isRTL = ($lang === 'ar');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['client_id'] = $user['client_id'] ?? null;
            // mark last activity for inactivity timeout
            $_SESSION['last_activity'] = time();
            if ($user['role'] === 'client') {
                header('Location: ' . BASE_URL . '/portal/index.php');
            } else {
                header('Location: ' . BASE_URL . '/index.php');
            }
            exit;
        } else {
            $error = t('login_error');
        }
    } else {
        $error = t('login_error');
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $isRTL ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('login_title') ?> | HQC — Halal Quality Control</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <style>
        body.login-body { display: block; min-height: 100vh; font-family: <?= $isRTL ? "'Noto Sans Arabic'" : "'Inter'" ?>, sans-serif; }
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0d4a28 0%, #1a6b3c 40%, #2d9e5f 80%, #c9a227 100%);
            position: relative;
            overflow: hidden;
        }
        .login-page::before {
            content: '';
            position: absolute;
            top: -100px;
            right: -100px;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: rgba(255,255,255,0.04);
        }
        .login-page::after {
            content: '';
            position: absolute;
            bottom: -150px;
            left: -100px;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: rgba(201,162,39,0.08);
        }
        .login-card {
            background: white;
            border-radius: 20px;
            padding: 48px 44px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.25);
            position: relative;
            z-index: 1;
        }
        .login-logo { text-align: center; margin-bottom: 36px; }
        .login-logo-icon {
            width: 72px; height: 72px;
            background: linear-gradient(135deg, #1a6b3c, #2d9e5f);
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            font-size: 30px; color: white;
            margin: 0 auto 16px;
            box-shadow: 0 8px 24px rgba(26,107,60,0.35);
        }
        .login-title { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 700; color: #1f2937; margin-bottom: 4px; }
        .login-subtitle { font-size: 13px; color: #6b7280; }
        .login-footer { text-align: center; margin-top: 24px; font-size: 12px; color: #9ca3af; }
        .login-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: #e8f5ee; color: #1a6b3c;
            font-size: 11px; font-weight: 600;
            padding: 4px 12px; border-radius: 20px; margin-bottom: 16px;
        }
        .lang-bar {
            position: absolute; top: 20px; right: 20px;
            display: flex; gap: 4px; background: rgba(255,255,255,0.15);
            border-radius: 8px; padding: 3px;
        }
        .lang-bar a {
            padding: 4px 10px; border-radius: 6px;
            font-size: 11px; font-weight: 700;
            text-decoration: none; color: rgba(255,255,255,0.8);
            transition: all 0.15s;
        }
        .lang-bar a.active { background: white; color: #1a6b3c; }
        .lang-bar a:hover:not(.active) { background: rgba(255,255,255,0.2); color: white; }
    </style>
</head>
<body class="login-body">
<div class="login-page">
    <!-- Language Switcher -->
    <div class="lang-bar">
        <a href="<?= BASE_URL ?>/lang.php?lang=en" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
        <a href="<?= BASE_URL ?>/lang.php?lang=ar" class="<?= $lang === 'ar' ? 'active' : '' ?>">AR</a>
        <a href="<?= BASE_URL ?>/lang.php?lang=nl" class="<?= $lang === 'nl' ? 'active' : '' ?>">NL</a>
    </div>

    <div class="login-card">
        <div class="login-logo">
            <div class="login-logo-icon">
                <i class="fas fa-certificate"></i>
            </div>
            <div class="login-badge"><i class="fas fa-shield-alt"></i> HQC Certified System</div>
            <div class="login-title">Halal Quality Control</div>
            <div class="login-subtitle"><?= t('login_subtitle') ?></div>
        </div>

        <?php if ($error): ?>
        <div style="margin: 0 0 20px; display:flex; align-items:center; gap:8px; padding:12px 16px; background:#fee2e2; border:1px solid #fca5a5; border-radius:10px; color:#dc2626; font-size:13px;">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/login.php">
            <div style="margin-bottom: 16px;">
                <label style="font-size:13px; font-weight:600; color:#374151; margin-bottom:6px; display:block;">
                    <i class="fas fa-user" style="color: #1a6b3c; margin-<?= $isRTL ? 'left' : 'right' ?>: 6px;"></i>
                    <?= t('username_label') ?>
                </label>
                <input type="text" name="username" placeholder="<?= t('username_label') ?>"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus
                       style="width:100%; padding:12px 16px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; transition:border-color 0.2s; outline:none; box-sizing:border-box;"
                       onfocus="this.style.borderColor='#1a6b3c'" onblur="this.style.borderColor='#e5e7eb'">
            </div>

            <div style="margin-bottom: 24px;">
                <label style="font-size:13px; font-weight:600; color:#374151; margin-bottom:6px; display:block;">
                    <i class="fas fa-lock" style="color: #1a6b3c; margin-<?= $isRTL ? 'left' : 'right' ?>: 6px;"></i>
                    <?= t('password_label') ?>
                </label>
                <div style="position: relative;">
                    <input type="password" name="password" id="passwordField"
                           placeholder="<?= t('password_label') ?>" required
                           style="width:100%; padding:12px 44px 12px 16px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; transition:border-color 0.2s; outline:none; box-sizing:border-box;"
                           onfocus="this.style.borderColor='#1a6b3c'" onblur="this.style.borderColor='#e5e7eb'">
                    <button type="button" onclick="togglePassword()" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af; padding:4px;">
                        <i class="fas fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" style="width:100%; padding:13px; background:linear-gradient(135deg,#1a6b3c,#2d9e5f); color:white; border:none; border-radius:10px; font-size:15px; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; transition:all 0.2s; box-shadow:0 4px 14px rgba(26,107,60,0.3);"
                    onmouseover="this.style.transform='translateY(-1px)';this.style.boxShadow='0 6px 20px rgba(26,107,60,0.4)'"
                    onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 14px rgba(26,107,60,0.3)'">
                <i class="fas fa-sign-in-alt"></i>
                <?= t('login_btn') ?>
            </button>
        </form>

        <div class="login-footer">
            <p>© <?= date('Y') ?> Halal Quality Control — All rights reserved</p>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const field = document.getElementById('passwordField');
    const icon = document.getElementById('eyeIcon');
    if (field.type === 'password') {
        field.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        field.type = 'password';
        icon.className = 'fas fa-eye';
    }
}
</script>
</body>
</html>
