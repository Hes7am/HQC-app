<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// Get user info
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_unset(); session_destroy();
    header('Location: login.php'); exit;
}

// Update email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_email'])) {
    $new_email = trim($_POST['email'] ?? '');
    if ($new_email && filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$new_email, $user_id]);
        $_SESSION['email'] = $new_email;
        $user['email']     = $new_email;
        $success = 'Email succesvol bijgewerkt!';
    } else {
        $error = 'Voer een geldig email adres in.';
    }
}

// Update password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current  = trim($_POST['current_password'] ?? '');
    $new      = trim($_POST['new_password']     ?? '');
    $confirm  = trim($_POST['confirm_password'] ?? '');

    if (password_verify($current, $user['password'])) {
        if ($new === $confirm && strlen($new) >= 6) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hashed, $user_id]);
            $success = 'Wachtwoord succesvol bijgewerkt!';
        } else {
            $error = 'Wachtwoorden komen niet overeen of zijn te kort (min. 6 tekens).';
        }
    } else {
        $error = 'Huidig wachtwoord is onjuist.';
    }
}

$currentPage = 'settings';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Instellingen - HQC Planner</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main">
    <div class="topbar">
      <button class="menu-toggle" onclick="openSidebar()">☰</button>
      <div>
        <div class="topbar-title">⚙️ Instellingen</div>
        <div class="topbar-subtitle">Beheer je account</div>
      </div>
    </div>

    <div class="content">
      <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= h($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger">⚠️ <?= h($error) ?></div>
      <?php endif; ?>

      <!-- Profile Info -->
      <div class="card" style="margin-bottom:16px;">
        <div class="card-header">
          <div class="card-title">👤 Profiel Informatie</div>
        </div>
        <div style="display:flex;align-items:center;gap:1.25rem;padding:0.5rem 0 1rem;">
          <div class="avatar <?= $user['role'] === 'admin' ? 'admin-avatar' : '' ?>"
               style="width:56px;height:56px;font-size:1.2rem;border-radius:14px;">
            <?= strtoupper(substr($user['username'], 0, 1)) ?>
          </div>
          <div>
            <div style="font-size:1.1rem;font-weight:700;"><?= h($user['username']) ?></div>
            <div style="color:var(--text-light);font-size:0.84rem;"><?= h($user['email']) ?></div>
            <span class="user-role <?= $user['role'] === 'admin' ? 'role-admin' : 'role-staff' ?> mt-1">
              <?= $user['role'] === 'admin' ? '👑 Admin' : '👤 Medewerker' ?>
            </span>
          </div>
        </div>
      </div>

      <div class="form-row" style="align-items:start;">
        <!-- Update Email -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">📧 Email Bijwerken</div>
          </div>
          <form method="POST" action="settings.php">
            <div class="form-group">
              <label class="form-label">Nieuw Email Adres</label>
              <input type="email" name="email" class="form-control"
                     value="<?= h($user['email']) ?>" required>
            </div>
            <button type="submit" name="update_email" class="btn btn-primary btn-sm">
              Opslaan
            </button>
          </form>
        </div>

        <!-- Update Password -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">🔑 Wachtwoord Wijzigen</div>
          </div>
          <form method="POST" action="settings.php">
            <div class="form-group">
              <label class="form-label">Huidig Wachtwoord</label>
              <input type="password" name="current_password" class="form-control"
                     placeholder="Voer huidig wachtwoord in" required>
            </div>
            <div class="form-group">
              <label class="form-label">Nieuw Wachtwoord</label>
              <input type="password" name="new_password" class="form-control"
                     placeholder="Minimaal 6 tekens" required>
            </div>
            <div class="form-group">
              <label class="form-label">Bevestig Wachtwoord</label>
              <input type="password" name="confirm_password" class="form-control"
                     placeholder="Herhaal nieuw wachtwoord" required>
            </div>
            <button type="submit" name="update_password" class="btn btn-primary btn-sm">
              Wachtwoord Wijzigen
            </button>
          </form>
        </div>
      </div>
    </div>
  </main>
</div>
</body>
</html>
