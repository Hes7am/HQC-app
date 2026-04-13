<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
// Info messages (bijv. timeout)
$info = '';

if (isset($_GET['timeout']) && $_GET['timeout'] == '1') {
  $info = 'Je bent uitgelogd wegens 30 minuten inactiviteit. Log opnieuw in.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email']    = $user['email'];
            $_SESSION['role']     = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Onjuiste gebruikersnaam of wachtwoord.';
        }
    } else {
        $error = 'Vul alle velden in.';
    }
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inloggen - HQC Planner</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">

    <div class="login-logo">
      <div class="login-logo-icon">🌿</div>
      <h1>HQC Planner</h1>
      <p>Halal Quality Control — Planningssysteem</p>
    </div>

    <p style="font-size:0.95rem;font-weight:700;color:var(--text);margin-bottom:4px;">Welkom terug</p>
    <p style="font-size:0.78rem;color:var(--text-muted);margin-bottom:20px;">Log in op je account om door te gaan</p>

    <?php if ($info): ?>
      <div class="login-info">ℹ️ <?= h($info) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="login-error">⚠️ <?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="form-group" style="padding:0 0 14px;">
        <label class="form-label">Gebruikersnaam</label>
        <input type="text" name="username" class="form-control"
               placeholder="Voer je gebruikersnaam in"
               value="<?= h($_POST['username'] ?? '') ?>"
               autocomplete="username" required autofocus>
      </div>

      <div class="form-group" style="padding:0 0 20px;">
        <label class="form-label">Wachtwoord</label>
        <input type="password" name="password" class="form-control"
               placeholder="Voer je wachtwoord in"
               autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:11px;font-size:0.88rem;">
        Inloggen →
      </button>
    </form>

    <div style="text-align:center;margin-top:24px;font-size:0.72rem;color:var(--text-muted);">
      © <?= date('Y') ?> Halal Quality Control &mdash; Alle rechten voorbehouden
    </div>
  </div>
</div>
</body>
</html>
