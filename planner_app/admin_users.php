<?php
require_once 'config.php';
requireAdmin();

$success = '';
$error   = '';

// ---- Add user ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $uname = trim($_POST['username'] ?? '');
    $email = trim($_POST['email']    ?? '');
    $pass  = trim($_POST['password'] ?? '');
    $role  = in_array($_POST['role'] ?? '', ['admin', 'staff']) ? $_POST['role'] : 'staff';

    if ($uname && $email && $pass) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Ongeldig email adres.';
        } elseif (strlen($pass) < 6) {
            $error = 'Wachtwoord moet minimaal 6 tekens zijn.';
        } else {
            try {
                $hashed = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)')
                    ->execute([$uname, $email, $hashed, $role]);
                $success = "Gebruiker '{$uname}' succesvol aangemaakt!";
            } catch (PDOException $e) {
                $error = strpos($e->getMessage(), 'Duplicate') !== false
                    ? 'Gebruikersnaam of email bestaat al.'
                    : 'Fout: ' . $e->getMessage();
            }
        }
    } else {
        $error = 'Vul alle verplichte velden in.';
    }
}

// ---- Delete user ----
if (isset($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    if ($uid !== (int)$_SESSION['user_id']) {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        $success = 'Gebruiker verwijderd.';
    } else {
        $error = 'Je kunt je eigen account niet verwijderen.';
    }
}

// ---- Reset password ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $uid     = (int)$_POST['user_id'];
    $newpass = trim($_POST['new_password'] ?? '');
    if ($newpass && strlen($newpass) >= 6) {
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
            ->execute([password_hash($newpass, PASSWORD_DEFAULT), $uid]);
        $success = 'Wachtwoord succesvol gereset.';
    } else {
        $error = 'Wachtwoord moet minimaal 6 tekens zijn.';
    }
}

// ---- Fetch all users ----
$users = $pdo->query('SELECT * FROM users ORDER BY role DESC, username ASC')->fetchAll();
$adminCount = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
$staffCount = count(array_filter($users, fn($u) => $u['role'] === 'staff'));

$currentPage = 'users';

$avatarColors = ['#166534','#15803d','#d97706','#2563eb','#dc2626','#7c3aed','#0891b2'];
function getAvatarColor($name, $colors) {
    return $colors[abs(crc32($name)) % count($colors)];
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gebruikers - HQC Planner</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .user-cell { display:flex; align-items:center; gap:10px; }
    .user-av {
      width:32px; height:32px; border-radius:8px;
      color:#fff; font-size:0.75rem; font-weight:700;
      display:flex; align-items:center; justify-content:center;
      flex-shrink:0;
    }
    .user-name-cell { font-size:0.85rem; font-weight:600; color:var(--text); }
    .user-email-cell { font-size:0.78rem; color:var(--text-muted); }
    /* Modal */
    .modal-overlay {
      position:fixed; inset:0; background:rgba(15,23,42,0.45);
      backdrop-filter:blur(4px); z-index:200;
      display:flex; align-items:center; justify-content:center;
      opacity:0; pointer-events:none; transition:opacity 0.2s;
    }
    .modal-overlay.show { opacity:1; pointer-events:all; }
    .modal {
      background:var(--bg-card); border-radius:var(--radius-lg);
      box-shadow:var(--shadow-lg); width:420px; max-width:calc(100vw - 32px);
      overflow:hidden; transform:scale(0.95) translateY(8px);
      transition:transform 0.2s; border:1px solid var(--border);
    }
    .modal-overlay.show .modal { transform:scale(1) translateY(0); }
    .modal-header {
      display:flex; align-items:center; justify-content:space-between;
      padding:18px 20px; border-bottom:1px solid var(--border); background:var(--bg);
    }
    .modal-title { font-size:0.92rem; font-weight:700; color:var(--text); }
    .modal-close {
      width:28px; height:28px; border:1px solid var(--border); border-radius:var(--radius-sm);
      background:var(--bg-card); cursor:pointer; font-size:0.8rem; color:var(--text-muted);
      display:flex; align-items:center; justify-content:center; transition:all 0.15s;
    }
    .modal-close:hover { background:var(--bg-hover); color:var(--text); }
    .modal-body { padding:16px 20px; }
    .modal-body .form-group { padding:0 0 14px; }
  </style>
</head>
<body>
<div class="app">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main">
    <div class="topbar">
      <button class="menu-toggle" onclick="openSidebar()">☰</button>
      <div>
        <div class="topbar-title">👥 Gebruikersbeheer</div>
        <div class="topbar-subtitle">Beheer alle accounts en rollen</div>
      </div>
      <div class="topbar-actions">
        <button class="btn btn-primary btn-sm" onclick="openAddModal()">+ Nieuwe Gebruiker</button>
      </div>
    </div>

    <div class="content">
      <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= h($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger">⚠️ <?= h($error) ?></div>
      <?php endif; ?>

      <!-- Stats -->
      <div class="stats-row" style="max-width:480px;margin-bottom:20px;">
        <div class="stat-card">
          <div class="stat-icon gold">👑</div>
          <div>
            <div class="stat-value"><?= $adminCount ?></div>
            <div class="stat-label">Admins</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon blue">👤</div>
          <div>
            <div class="stat-value"><?= $staffCount ?></div>
            <div class="stat-label">Medewerkers</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">👥</div>
          <div>
            <div class="stat-value"><?= count($users) ?></div>
            <div class="stat-label">Totaal</div>
          </div>
        </div>
      </div>

      <!-- Users Table -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">
            <span style="background:var(--green-pale);border-radius:6px;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;font-size:0.85rem;">👥</span>
            Alle Gebruikers
          </div>
          <span class="section-count"><?= count($users) ?> accounts</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Gebruiker</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Aangemaakt</th>
                <th>Acties</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
                <tr>
                  <td>
                    <div class="user-cell">
                      <div class="user-av" style="background:<?= getAvatarColor($u['username'], $avatarColors) ?>;">
                        <?= strtoupper(substr($u['username'], 0, 1)) ?>
                      </div>
                      <div>
                        <div class="user-name-cell">
                          <?= h($u['username']) ?>
                          <?php if ($u['id'] == $_SESSION['user_id']): ?>
                            <span class="badge badge-done" style="font-size:0.6rem;margin-left:4px;">Jij</span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>
                  </td>
                  <td><span class="user-email-cell"><?= h($u['email']) ?></span></td>
                  <td>
                    <span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-staff' ?>">
                      <?= $u['role'] === 'admin' ? '👑 Admin' : '👤 Medewerker' ?>
                    </span>
                  </td>
                  <td style="color:var(--text-light);font-size:0.82rem;">
                    <?= date('d-m-Y', strtotime($u['created_at'])) ?>
                  </td>
                  <td>
                    <div style="display:flex;gap:6px;">
                      <button class="btn-icon" title="Reset wachtwoord"
                              onclick="openResetModal(<?= $u['id'] ?>, '<?= h($u['username']) ?>')">
                        🔑
                      </button>
                      <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <a href="admin_users.php?delete=<?= $u['id'] ?>"
                           class="btn-icon danger"
                           onclick="return confirm('Gebruiker \'<?= h($u['username']) ?>\' verwijderen?')"
                           title="Verwijder">🗑</a>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">➕ Nieuwe Gebruiker Aanmaken</span>
      <button class="modal-close" onclick="closeAddModal()">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST" action="admin_users.php" id="addUserForm">
        <div class="form-group">
          <label class="form-label">Gebruikersnaam *</label>
          <input type="text" name="username" class="form-control" placeholder="bijv. jan.jansen" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email *</label>
          <input type="email" name="email" class="form-control" placeholder="email@bedrijf.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Wachtwoord *</label>
          <input type="password" name="password" class="form-control" placeholder="Minimaal 6 tekens" required>
        </div>
        <div class="form-group">
          <label class="form-label">Rol *</label>
          <select name="role" class="form-control">
            <option value="staff">👤 Medewerker</option>
            <option value="admin">👑 Admin</option>
          </select>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline btn-sm" onclick="closeAddModal()">Annuleer</button>
      <button type="submit" form="addUserForm" name="add_user" class="btn btn-primary btn-sm">✅ Aanmaken</button>
    </div>
  </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-overlay" id="resetModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">🔑 Wachtwoord Resetten</span>
      <button class="modal-close" onclick="closeResetModal()">✕</button>
    </div>
    <div class="modal-body">
      <p style="color:var(--text-mid);font-size:0.85rem;margin-bottom:14px;">
        Nieuw wachtwoord voor: <strong id="resetUsername" style="color:var(--green);"></strong>
      </p>
      <form method="POST" action="admin_users.php" id="resetForm">
        <input type="hidden" name="user_id" id="resetUserId">
        <div class="form-group">
          <label class="form-label">Nieuw Wachtwoord *</label>
          <input type="password" name="new_password" class="form-control" placeholder="Minimaal 6 tekens" required>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline btn-sm" onclick="closeResetModal()">Annuleer</button>
      <button type="submit" form="resetForm" name="reset_password" class="btn btn-primary btn-sm">💾 Opslaan</button>
    </div>
  </div>
</div>

<script>
function openAddModal()  { document.getElementById('addModal').classList.add('show'); }
function closeAddModal() { document.getElementById('addModal').classList.remove('show'); }
function openResetModal(id, name) {
  document.getElementById('resetUserId').value = id;
  document.getElementById('resetUsername').textContent = name;
  document.getElementById('resetModal').classList.add('show');
}
function closeResetModal() { document.getElementById('resetModal').classList.remove('show'); }

<?php if ($error && !isset($_GET['delete'])): ?>
  openAddModal();
<?php endif; ?>

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') { closeAddModal(); closeResetModal(); }
});
[...document.querySelectorAll('.modal-overlay')].forEach(el => {
  el.addEventListener('click', e => { if (e.target === el) { closeAddModal(); closeResetModal(); } });
});
</script>
</body>
</html>
