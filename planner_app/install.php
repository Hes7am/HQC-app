<?php
/**
 * HQC Planner — Installatie Wizard
 * Ga naar: http://localhost/planner_app/install.php
 */

$step    = $_POST['step'] ?? 'form';
$results = [];
$success = false;
$error   = '';

if ($step === 'install') {
    $db_host = trim($_POST['db_host'] ?? 'localhost');
    $db_user = trim($_POST['db_user'] ?? 'root');
    $db_pass = $_POST['db_pass'] ?? '';
    $db_name = trim($_POST['db_name'] ?? 'bedrijfs_planner');

    try {
        // Verbinding zonder database naam
        $pdo = new PDO(
            "mysql:host={$db_host};charset=utf8mb4",
            $db_user,
            $db_pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // Database aanmaken
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$db_name}`");
        $results[] = ['ok', "Database '{$db_name}' aangemaakt of al aanwezig."];

        // Tabel: users
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            username     VARCHAR(80)  NOT NULL UNIQUE,
            email        VARCHAR(180) NOT NULL UNIQUE,
            password     VARCHAR(255) NOT NULL,
            role         ENUM('admin','staff') NOT NULL DEFAULT 'staff',
            last_read_at DATETIME DEFAULT NULL,
            created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', "Tabel 'users' aangemaakt."];

        // Tabel: tasks
        $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            created_by    INT NOT NULL,
            title         VARCHAR(255) NOT NULL,
            description   TEXT,
            task_date     DATE NOT NULL,
            task_time     TIME NOT NULL,
            reminder_at   DATETIME DEFAULT NULL,
            reminder_sent TINYINT(1) DEFAULT 0,
            is_self_task  TINYINT(1) DEFAULT 0,
            status        ENUM('pending','done') DEFAULT 'pending',
            created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', "Tabel 'tasks' aangemaakt."];

        // Tabel: task_recipients
        $pdo->exec("CREATE TABLE IF NOT EXISTS task_recipients (
            id               INT AUTO_INCREMENT PRIMARY KEY,
            task_id          INT NOT NULL,
            user_id          INT NOT NULL,
            reminder_sent    TINYINT(1) DEFAULT 0,
            reminder_sent_at DATETIME DEFAULT NULL,
            UNIQUE KEY uq_task_user (task_id, user_id),
            FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', "Tabel 'task_recipients' aangemaakt."];

        // Tabel: messages
        $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            user_id    INT NOT NULL,
            message    TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', "Tabel 'messages' aangemaakt."];

        // ── Bestaande database bijwerken: ontbrekende kolommen toevoegen ──────
        // is_self_task
        try { $pdo->exec("ALTER TABLE tasks ADD COLUMN is_self_task TINYINT(1) DEFAULT 0"); $results[] = ['ok', "Kolom 'is_self_task' toegevoegd aan tasks."];} catch(Exception $e) {}
        // is_completed
        try { $pdo->exec("ALTER TABLE tasks ADD COLUMN is_completed TINYINT(1) DEFAULT 0"); $results[] = ['ok', "Kolom 'is_completed' toegevoegd aan tasks."];} catch(Exception $e) {}
        // completed_at
        try { $pdo->exec("ALTER TABLE tasks ADD COLUMN completed_at DATETIME DEFAULT NULL"); $results[] = ['ok', "Kolom 'completed_at' toegevoegd aan tasks."];} catch(Exception $e) {}
        // reminder_at (sommige versies gebruiken reminder_time)
        try { $pdo->exec("ALTER TABLE tasks ADD COLUMN reminder_at DATETIME DEFAULT NULL"); $results[] = ['ok', "Kolom 'reminder_at' toegevoegd aan tasks."];} catch(Exception $e) {}
        // assigned_to
        try { $pdo->exec("ALTER TABLE tasks ADD COLUMN assigned_to INT DEFAULT NULL"); $results[] = ['ok', "Kolom 'assigned_to' toegevoegd aan tasks."];} catch(Exception $e) {}
        // status
        try { $pdo->exec("ALTER TABLE tasks ADD COLUMN status ENUM('pending','done') DEFAULT 'pending'"); $results[] = ['ok', "Kolom 'status' toegevoegd aan tasks."];} catch(Exception $e) {}

        // Indexes
        try { $pdo->exec("CREATE INDEX idx_tasks_date ON tasks(task_date)"); } catch(Exception $e) {}
        try { $pdo->exec("CREATE INDEX idx_tasks_reminder ON tasks(reminder_at, reminder_sent)"); } catch(Exception $e) {}

        // Gebruikers aanmaken
        $users = [
            ['akkari',     'i.akkari@halaloffice.com',       'akkari20120',     'admin'],
            ['safwan',     'safwan@halalqualitycontrol.com', 'safwan20130',     'staff'],
            ['ghassan',    'ghassan@halaloffice.com',        'ghassan20140',    'staff'],
            ['nurita',     'nurita@halaloffice.com',         'nurita20150',     'staff'],
            ['a.alchaman', 'a.alchaman@halaloffice.com',     'a.alchaman20160', 'staff'],
            ['laila',      'laila@halaloffice.com',          'laila20170',      'staff'],
        ];

        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password, role)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                email    = VALUES(email),
                password = VALUES(password),
                role     = VALUES(role)
        ");

        foreach ($users as $u) {
            $hash = password_hash($u[2], PASSWORD_BCRYPT);
            $stmt->execute([$u[0], $u[1], $hash, $u[3]]);
            $badge = $u[3] === 'admin' ? '👑 Admin' : '👤 Medewerker';
            $results[] = ['ok', "Gebruiker '{$u[0]}' aangemaakt — {$badge}"];
        }

        // Config.php bijwerken met nieuwe database gegevens
        $configPath = __DIR__ . '/config.php';
        if (file_exists($configPath)) {
            $config = file_get_contents($configPath);
            $config = preg_replace("/define\('DB_HOST',\s*'[^']*'\)/", "define('DB_HOST', '{$db_host}')", $config);
            $config = preg_replace("/define\('DB_USER',\s*'[^']*'\)/", "define('DB_USER', '{$db_user}')", $config);
            $config = preg_replace("/define\('DB_PASS',\s*'[^']*'\)/", "define('DB_PASS', '{$db_pass}')", $config);
            $config = preg_replace("/define\('DB_NAME',\s*'[^']*'\)/", "define('DB_NAME', '{$db_name}')", $config);
            file_put_contents($configPath, $config);
            $results[] = ['ok', "config.php bijgewerkt met database gegevens."];
        }

        $success = true;

    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HQC Planner — Installatie</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, #14532d 0%, #166534 50%, #15803d 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .card {
      background: #fff;
      border-radius: 16px;
      padding: 40px;
      width: 100%;
      max-width: 520px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    }
    .logo {
      text-align: center;
      margin-bottom: 28px;
    }
    .logo-icon {
      width: 64px; height: 64px;
      background: linear-gradient(135deg, #166534, #22c55e);
      border-radius: 16px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      margin-bottom: 12px;
    }
    .logo h1 { font-size: 1.5rem; color: #14532d; font-weight: 800; }
    .logo p  { font-size: 0.82rem; color: #6b7280; margin-top: 4px; }
    h2 { font-size: 1.1rem; color: #111827; margin-bottom: 6px; }
    .subtitle { font-size: 0.82rem; color: #6b7280; margin-bottom: 24px; }
    .form-group { margin-bottom: 16px; }
    label { display: block; font-size: 0.78rem; font-weight: 700; color: #374151; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px; }
    input[type=text], input[type=password] {
      width: 100%;
      padding: 10px 14px;
      border: 1.5px solid #d1d5db;
      border-radius: 8px;
      font-size: 0.9rem;
      color: #111827;
      outline: none;
      transition: border-color 0.15s, box-shadow 0.15s;
    }
    input:focus { border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,0.15); }
    .hint { font-size: 0.72rem; color: #9ca3af; margin-top: 4px; }
    .btn {
      width: 100%;
      padding: 12px;
      background: linear-gradient(135deg, #166534, #16a34a);
      color: #fff;
      border: none;
      border-radius: 8px;
      font-size: 0.95rem;
      font-weight: 700;
      cursor: pointer;
      margin-top: 8px;
      transition: opacity 0.15s;
    }
    .btn:hover { opacity: 0.9; }
    .error-box {
      background: #fef2f2;
      border: 1px solid #fca5a5;
      border-radius: 8px;
      padding: 12px 16px;
      color: #dc2626;
      font-size: 0.85rem;
      margin-bottom: 20px;
    }
    .results { margin-bottom: 24px; }
    .result-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px 0;
      border-bottom: 1px solid #f3f4f6;
      font-size: 0.85rem;
      color: #374151;
    }
    .result-item .icon { font-size: 1rem; flex-shrink: 0; }
    .success-box {
      background: #f0fdf4;
      border: 2px solid #86efac;
      border-radius: 12px;
      padding: 20px;
      text-align: center;
      margin-bottom: 20px;
    }
    .success-box h3 { color: #166534; font-size: 1.1rem; margin-bottom: 8px; }
    .success-box p  { color: #15803d; font-size: 0.85rem; }
    .accounts-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.82rem;
      margin: 16px 0;
    }
    .accounts-table th {
      background: #f0fdf4;
      color: #166534;
      font-weight: 700;
      padding: 8px 10px;
      text-align: left;
      border-bottom: 2px solid #bbf7d0;
    }
    .accounts-table td {
      padding: 7px 10px;
      border-bottom: 1px solid #f3f4f6;
      color: #374151;
    }
    .badge-admin {
      background: #fef3c7;
      color: #92400e;
      padding: 2px 8px;
      border-radius: 20px;
      font-size: 0.7rem;
      font-weight: 700;
    }
    .badge-staff {
      background: #eff6ff;
      color: #1e40af;
      padding: 2px 8px;
      border-radius: 20px;
      font-size: 0.7rem;
      font-weight: 700;
    }
    .login-btn {
      display: block;
      text-align: center;
      padding: 12px;
      background: linear-gradient(135deg, #166534, #16a34a);
      color: #fff;
      text-decoration: none;
      border-radius: 8px;
      font-size: 0.95rem;
      font-weight: 700;
      margin-top: 8px;
      transition: opacity 0.15s;
    }
    .login-btn:hover { opacity: 0.9; }
    .divider { border: none; border-top: 1px solid #e5e7eb; margin: 20px 0; }
  </style>
</head>
<body>
<div class="card">
  <div class="logo">
    <div class="logo-icon">🌿</div>
    <h1>HQC Planner</h1>
    <p>Halal Quality Control — Installatie Wizard</p>
  </div>

  <?php if ($success): ?>
    <!-- SUCCESS STATE -->
    <div class="success-box">
      <h3>✅ Installatie geslaagd!</h3>
      <p>Database en alle gebruikers zijn aangemaakt.</p>
    </div>

    <div class="results">
      <?php foreach ($results as $r): ?>
        <div class="result-item">
          <span class="icon"><?= $r[0] === 'ok' ? '✅' : '❌' ?></span>
          <span><?= htmlspecialchars($r[1]) ?></span>
        </div>
      <?php endforeach; ?>
    </div>

    <hr class="divider">

    <p style="font-size:0.82rem;font-weight:700;color:#374151;margin-bottom:10px;">Aangemelde accounts:</p>
    <table class="accounts-table">
      <thead>
        <tr><th>Gebruikersnaam</th><th>Wachtwoord</th><th>Rol</th></tr>
      </thead>
      <tbody>
        <tr><td><strong>akkari</strong></td><td>akkari20120</td><td><span class="badge-admin">👑 Admin</span></td></tr>
        <tr><td>safwan</td><td>safwan20130</td><td><span class="badge-staff">Medewerker</span></td></tr>
        <tr><td>ghassan</td><td>ghassan20140</td><td><span class="badge-staff">Medewerker</span></td></tr>
        <tr><td>nurita</td><td>nurita20150</td><td><span class="badge-staff">Medewerker</span></td></tr>
        <tr><td>a.alchaman</td><td>a.alchaman20160</td><td><span class="badge-staff">Medewerker</span></td></tr>
        <tr><td>laila</td><td>laila20170</td><td><span class="badge-staff">Medewerker</span></td></tr>
      </tbody>
    </table>

    <a href="login.php" class="login-btn">→ Ga naar de inlogpagina</a>

    <p style="font-size:0.7rem;color:#9ca3af;text-align:center;margin-top:12px;">
      Verwijder of hernoem install.php na de installatie voor veiligheid.
    </p>

  <?php elseif ($step === 'install' && $error): ?>
    <!-- ERROR STATE -->
    <h2>Database Installatie</h2>
    <p class="subtitle">Er is een fout opgetreden</p>
    <div class="error-box">
      ❌ <strong>Fout:</strong> <?= htmlspecialchars($error) ?>
    </div>
    <form method="POST">
      <input type="hidden" name="step" value="form">
      <button type="submit" class="btn">← Terug en opnieuw proberen</button>
    </form>

  <?php else: ?>
    <!-- INSTALL FORM -->
    <h2>Database Installatie</h2>
    <p class="subtitle">Vul je database gegevens in om de installatie te starten</p>

    <form method="POST">
      <input type="hidden" name="step" value="install">

      <div class="form-group">
        <label>Database Host</label>
        <input type="text" name="db_host" value="localhost" required>
        <div class="hint">Meestal 'localhost'</div>
      </div>

      <div class="form-group">
        <label>Database Gebruikersnaam</label>
        <input type="text" name="db_user" value="root" required>
      </div>

      <div class="form-group">
        <label>Database Wachtwoord</label>
        <input type="password" name="db_pass" placeholder="Leeg laten als geen wachtwoord">
      </div>

      <div class="form-group">
        <label>Database Naam</label>
        <input type="text" name="db_name" value="bedrijfs_planner" required>
        <div class="hint">Wordt automatisch aangemaakt als die niet bestaat</div>
      </div>

      <button type="submit" class="btn">🚀 Installatie Starten</button>
    </form>

    <hr class="divider">
    <p style="font-size:0.75rem;color:#9ca3af;text-align:center;">
      Dit maakt de database, tabellen en alle gebruikers automatisch aan.
    </p>
  <?php endif; ?>
</div>
</body>
</html>
