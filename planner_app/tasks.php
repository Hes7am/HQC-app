<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];

// ---- AJAX: Delete task ----
if (isset($_GET['delete']) && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    $tid = (int)$_GET['delete'];
    if ($role === 'admin') {
        $pdo->prepare('DELETE FROM tasks WHERE id = ?')->execute([$tid]);
    } else {
        $pdo->prepare('DELETE FROM tasks WHERE id = ? AND created_by = ?')->execute([$tid, $user_id]);
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// ---- Complete task ----
if (isset($_GET['complete'])) {
    $tid = (int)$_GET['complete'];
    if ($role === 'admin') {
        $pdo->prepare("UPDATE tasks SET status='done', completed_at=NOW() WHERE id=?")->execute([$tid]);
    } else {
        $pdo->prepare("UPDATE tasks SET status='done', completed_at=NOW() WHERE id=? AND created_by=?")->execute([$tid, $user_id]);
    }
    header('Location: tasks.php');
    exit;
}

// ---- Delete task (non-AJAX) ----
if (isset($_GET['delete']) && !isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    $tid = (int)$_GET['delete'];
    if ($role === 'admin') {
        $pdo->prepare('DELETE FROM tasks WHERE id = ?')->execute([$tid]);
    } else {
        $pdo->prepare('DELETE FROM tasks WHERE id = ? AND created_by = ?')->execute([$tid, $user_id]);
    }
    header('Location: tasks.php');
    exit;
}

$success = '';
$error   = '';

// ---- Add task (ADMIN: assign to multiple, STAFF: self only) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    $title        = trim($_POST['title']       ?? '');
    $description  = trim($_POST['description'] ?? '');
    $task_date    = trim($_POST['task_date']   ?? '');
    $task_time    = trim($_POST['task_time']   ?? '');
    $use_reminder = isset($_POST['use_reminder']) ? 1 : 0;
    $reminder_at  = null;

    if ($use_reminder && !empty($_POST['reminder_time'])) {
        $reminder_at = date('Y-m-d H:i:s', strtotime($_POST['reminder_time']));
    }

    if ($role === 'admin') {
        // Admin: can assign to multiple recipients
        $recipient_ids = $_POST['recipient_ids'] ?? [];
        if (!is_array($recipient_ids)) $recipient_ids = [$recipient_ids];
        $recipient_ids = array_filter(array_map('intval', $recipient_ids));

        if ($title && $task_date && $task_time && !empty($recipient_ids)) {
            $stmt = $pdo->prepare(
                'INSERT INTO tasks (created_by, title, description, task_date, task_time, reminder_at, reminder_sent, is_self_task, status)
                 VALUES (?, ?, ?, ?, ?, ?, 0, 0, "pending")'
            );
            $stmt->execute([$user_id, $title, $description, $task_date, $task_time, $reminder_at]);
            $task_id = $pdo->lastInsertId();

            // Insert all recipients into task_recipients
            $rStmt = $pdo->prepare('INSERT IGNORE INTO task_recipients (task_id, user_id) VALUES (?, ?)');
            foreach ($recipient_ids as $rid) {
                $rStmt->execute([$task_id, $rid]);
            }

            // Send immediate email notification to all recipients
            foreach ($recipient_ids as $rid) {
                $rUser = $pdo->prepare('SELECT * FROM users WHERE id = ?');
                $rUser->execute([$rid]);
                $rUser = $rUser->fetch();
                if ($rUser) {
                    sendTaskNotification($rUser, $title, $description, $task_date, $task_time, $reminder_at, count($recipient_ids));
                }
            }

            $success = 'Taak succesvol toegevoegd voor ' . count($recipient_ids) . ' medewerker(s)!';
        } else {
            $error = 'Vul alle verplichte velden in en selecteer minimaal één medewerker.';
        }

    } else {
        // Staff: can only plan for themselves
        if ($title && $task_date && $task_time) {
            $stmt = $pdo->prepare(
                'INSERT INTO tasks (created_by, title, description, task_date, task_time, reminder_at, reminder_sent, is_self_task, status)
                 VALUES (?, ?, ?, ?, ?, ?, 0, 1, "pending")'
            );
            $stmt->execute([$user_id, $title, $description, $task_date, $task_time, $reminder_at]);
            $task_id = $pdo->lastInsertId();

            // Insert self as recipient
            $pdo->prepare('INSERT IGNORE INTO task_recipients (task_id, user_id) VALUES (?, ?)')->execute([$task_id, $user_id]);

            $success = 'Taak succesvol aangemaakt!';
        } else {
            $error = 'Vul alle verplichte velden in.';
        }
    }
}

// ---- Fetch tasks ----
// Everyone sees ALL tasks (shared company calendar)
$pending_tasks = $pdo->query(
    'SELECT t.*,
            cb.username AS created_by_name,
            GROUP_CONCAT(ru.username ORDER BY ru.username SEPARATOR ", ") AS recipient_names
     FROM tasks t
     JOIN users cb ON cb.id = t.created_by
     LEFT JOIN task_recipients tr ON tr.task_id = t.id
     LEFT JOIN users ru ON ru.id = tr.user_id
     WHERE t.status = "pending"
     GROUP BY t.id
     ORDER BY t.task_date, t.task_time'
)->fetchAll();

$completed_tasks = $pdo->query(
    'SELECT t.*,
            cb.username AS created_by_name,
            GROUP_CONCAT(ru.username ORDER BY ru.username SEPARATOR ", ") AS recipient_names
     FROM tasks t
     JOIN users cb ON cb.id = t.created_by
     LEFT JOIN task_recipients tr ON tr.task_id = t.id
     LEFT JOIN users ru ON ru.id = tr.user_id
     WHERE t.status = "done"
     GROUP BY t.id
     ORDER BY t.completed_at DESC LIMIT 20'
)->fetchAll();

// ---- Get users for admin checkbox list ----
$all_users = $pdo->query('SELECT id, username, email FROM users ORDER BY username')->fetchAll();

// ---- Email notification function ----
function sendTaskNotification($user, $title, $desc, $date, $time, $reminderAt, $totalRecipients = 1) {
    try {
        require_once __DIR__ . '/vendor/autoload.php';
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host        = SMTP_HOST;
        $mail->SMTPAuth    = true;
        $mail->Username    = SMTP_USER;
        $mail->Password    = SMTP_PASS;
        $mail->SMTPSecure  = SMTP_SECURE;
        $mail->Port        = SMTP_PORT;
        $mail->Timeout     = 30;
        $mail->CharSet     = 'UTF-8';
        $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($user['email'], $user['username']);
        $mail->isHTML(true);
        $mail->Subject = '📋 Nieuwe taak: ' . $title;

        $reminderInfo = $reminderAt
            ? '<p style="margin:4px 0;font-size:13px;"><strong style="color:#d97706;">🔔 Herinnering:</strong> ' . date('d-m-Y H:i', strtotime($reminderAt)) . '</p>'
            : '';

        $mail->Body = "
        <div style='font-family:Inter,Arial,sans-serif;max-width:520px;margin:0 auto;background:#f8fafc;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;'>
          <div style='background:linear-gradient(135deg,#166534,#16a34a);padding:24px 28px;'>
            <h1 style='margin:0;font-size:18px;color:#0f172a;font-weight:700;'>📋 Nieuwe taak toegewezen</h1>
            <p style='margin:4px 0 0;color:rgba(15,23,42,0.75);font-size:13px;'>HQC Planner — Halal Quality Control</p>
          </div>
          <div style='padding:24px 28px;background:#fff;'>
            <p style='color:#334155;margin-top:0;font-size:14px;'>Beste <strong>{$user['username']}</strong>,</p>
            <div style='background:#f0fdf4;border-left:4px solid #16a34a;border-radius:8px;padding:16px;margin:16px 0;'>
              <h2 style='margin:0 0 10px;font-size:15px;color:#0f172a;font-weight:700;'>{$title}</h2>
              " . ($desc ? "<p style='margin:0 0 12px;color:#64748b;font-size:13px;'>{$desc}</p>" : '') . "
              <p style='margin:4px 0;font-size:13px;'><strong style='color:#15803d;'>📅 Datum:</strong> " . date('d-m-Y', strtotime($date)) . "</p>
              <p style='margin:4px 0;font-size:13px;'><strong style='color:#15803d;'>⏰ Tijd:</strong> " . date('H:i', strtotime($time)) . "</p>
              {$reminderInfo}
            </div>
            <p style='color:#94a3b8;font-size:12px;'>Met vriendelijke groet,<br><strong>HQC Planner — Halal Quality Control</strong></p>
          </div>
        </div>";

        $mail->AltBody = "Nieuwe taak: {$title}\nDatum: " . date('d-m-Y', strtotime($date)) . "\nTijd: " . date('H:i', strtotime($time));
        $mail->send();
        writeLog("📧 Taak notificatie verstuurd naar {$user['email']} voor taak: {$title}");
    } catch (Exception $e) {
        writeLog("❌ Kon taak notificatie niet versturen: " . $e->getMessage(), 'ERROR');
    }
}

$currentPage = 'tasks';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Taken - HQC Planner</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main">
    <div class="topbar">
      <button class="menu-toggle" onclick="openSidebar()">☰</button>
      <div>
        <div class="topbar-title">✅ Taken</div>
        <div class="topbar-subtitle">Bedrijfsplanner — alle taken zijn zichtbaar voor iedereen</div>
      </div>
      <div class="topbar-actions">
        <button class="btn btn-primary btn-sm" onclick="document.getElementById('addTaskForm').scrollIntoView({behavior:'smooth'})">
          + Nieuwe Taak
        </button>
      </div>
    </div>

    <div class="content">
      <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= h($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger">⚠️ <?= h($error) ?></div>
      <?php endif; ?>

      <div class="two-col">

        <!-- Add Task Form -->
        <div id="addTaskForm">
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">
                  <span style="background:var(--green-pale);border-radius:6px;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;font-size:0.85rem;">➕</span>
                  Nieuwe Taak
                </div>
                <div class="card-subtitle">
                  <?= $role === 'admin' ? 'Plan een taak voor medewerkers' : 'Plan een taak voor jezelf' ?>
                </div>
              </div>
            </div>

            <form method="POST" action="tasks.php">
              <div class="form-group">
                <label class="form-label">Titel *</label>
                <input type="text" name="title" class="form-control"
                       placeholder="Taaknaam..." required>
              </div>

              <div class="form-group">
                <label class="form-label">Beschrijving</label>
                <textarea name="description" class="form-control"
                          placeholder="Optionele beschrijving..." rows="3"></textarea>
              </div>

              <?php if ($role === 'admin'): ?>
              <!-- Admin: checkbox list for recipients -->
              <div class="form-group">
                <label class="form-label">Toegewezen aan *</label>
                <div class="checkbox-list">
                  <?php foreach ($all_users as $u): ?>
                    <label class="checkbox-item">
                      <input type="checkbox" name="recipient_ids[]" value="<?= $u['id'] ?>">
                      <span class="checkbox-item-label">
                        <span class="checkbox-item-avatar"><?= strtoupper(substr($u['username'], 0, 1)) ?></span>
                        <?= h($u['username']) ?>
                      </span>
                    </label>
                  <?php endforeach; ?>
                </div>
                <div class="form-hint">✅ Selecteer één of meerdere medewerkers die deze taak ontvangen</div>
              </div>
              <?php else: ?>
              <!-- Staff: only self -->
              <div class="form-group">
                <label class="form-label">Toegewezen aan</label>
                <div class="form-control" style="background:var(--bg-hover);color:var(--text-light);cursor:not-allowed;display:flex;align-items:center;gap:8px;">
                  <?php $sessName = $_SESSION['username'] ?? 'Gebruiker'; ?>
                  <span style="width:22px;height:22px;background:var(--green);border-radius:5px;color:#fff;font-size:0.7rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center;">
                    <?= strtoupper(substr($sessName, 0, 1)) ?>
                  </span>
                  <?= h($sessName) ?> <span style="font-size:0.72rem;color:var(--text-muted);">(jijzelf)</span>
                </div>
              </div>
              <?php endif; ?>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Datum *</label>
                  <input type="date" name="task_date" class="form-control"
                         value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                  <label class="form-label">Tijd *</label>
                  <input type="time" name="task_time" class="form-control"
                         value="<?= date('H:i') ?>" required>
                </div>
              </div>

              <!-- Reminder Toggle -->
              <div class="form-group">
                <label class="reminder-toggle-row" for="reminderToggle">
                  <span class="reminder-label">🔔 Herinnering instellen (optioneel)</span>
                  <label class="toggle-switch" onclick="event.stopPropagation()">
                    <input type="checkbox" id="reminderToggle" name="use_reminder"
                           onchange="toggleReminder()">
                    <span class="toggle-slider"></span>
                  </label>
                </label>
                <div class="reminder-time-box" id="reminderFields">
                  <label class="form-label">Herinneringstijdstip</label>
                  <input type="datetime-local" name="reminder_time" id="reminderTime"
                         class="form-control"
                         value="<?= date('Y-m-d\TH:i', strtotime('+1 hour')) ?>">
                  <div class="reminder-hint">
                    📧 <?= $role === 'admin'
                        ? 'Alle geselecteerde medewerkers ontvangen een email herinnering op dit tijdstip'
                        : 'Je ontvangt een email herinnering op dit tijdstip' ?>
                  </div>
                </div>
              </div>

              <button type="submit" name="add_task" class="btn btn-primary w-full"
                      style="justify-content:center;padding:10px;">
                ✅ Taak Toevoegen
              </button>
            </form>
          </div>
        </div>

        <!-- Tasks List -->
        <div>
          <!-- Pending Tasks -->
          <div class="card" style="margin-bottom:16px;">
            <div class="card-header">
              <div class="card-title">
                <span style="background:var(--gold-light);border-radius:6px;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;font-size:0.85rem;">⏳</span>
                Komende Taken
                <span style="font-size:0.72rem;font-weight:400;color:var(--text-muted);">— alle medewerkers</span>
              </div>
              <span class="section-count"><?= count($pending_tasks) ?></span>
            </div>

            <?php if (empty($pending_tasks)): ?>
              <div class="empty-state">
                <div class="empty-icon">📭</div>
                <div class="empty-title">Geen komende taken</div>
                <div class="empty-text">Maak een nieuwe taak aan via het formulier.</div>
              </div>
            <?php else: ?>
              <div class="task-list">
              <?php foreach ($pending_tasks as $t):
                $canEdit = ($role === 'admin') || ((int)$t['created_by'] === $user_id);
                $recipients = $t['recipient_names'] ?: $t['created_by_name'];
              ?>
                <div class="task-item">
                  <?php if ($canEdit): ?>
                  <a href="tasks.php?complete=<?= $t['id'] ?>"
                     class="task-check"
                     title="Markeer als voltooid"
                     onclick="return confirm('Taak markeren als voltooid?')">
                  </a>
                  <?php else: ?>
                  <div class="task-check" title="Alleen de eigenaar kan voltooien" style="cursor:default;opacity:0.4;"></div>
                  <?php endif; ?>

                  <div class="task-body">
                    <div class="task-title"><?= h($t['title']) ?></div>
                    <?php if ($t['description']): ?>
                      <div style="font-size:0.78rem;color:var(--text-light);margin-bottom:4px;"><?= h($t['description']) ?></div>
                    <?php endif; ?>
                    <div class="task-meta">
                      <span class="task-meta-item">📅 <?= date('d-m-Y', strtotime($t['task_date'])) ?></span>
                      <span class="task-meta-item">⏰ <?= date('H:i', strtotime($t['task_time'])) ?></span>
                      <span class="task-meta-item" style="color:var(--green-dark);font-weight:600;">
                        👤 <?= h($recipients) ?>
                      </span>
                      <?php if ($t['is_self_task']): ?>
                        <span class="task-meta-item" style="color:var(--text-muted);font-style:italic;">eigen taak</span>
                      <?php endif; ?>
                      <?php if (!empty($t['reminder_at'])): ?>
                        <span class="task-meta-item" style="color:var(--gold);">
                          🔔 <?= date('d-m-Y H:i', strtotime($t['reminder_at'])) ?>
                          <?= $t['reminder_sent'] ? '<span style="color:var(--green-dark);">✓</span>' : '' ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="task-actions">
                    <?php if ($canEdit): ?>
                      <a href="tasks.php?delete=<?= $t['id'] ?>"
                         class="btn-icon danger"
                         onclick="return confirm('Taak verwijderen?')"
                         title="Verwijder">🗑</a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Completed Tasks -->
          <?php if (!empty($completed_tasks)): ?>
          <div class="card">
            <div class="card-header">
              <div class="card-title">
                <span style="background:var(--green-pale);border-radius:6px;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;font-size:0.85rem;">✅</span>
                Afgeronde Taken
              </div>
              <span class="section-count"><?= count($completed_tasks) ?></span>
            </div>

            <div class="task-list">
            <?php foreach ($completed_tasks as $t):
              $recipients = $t['recipient_names'] ?: $t['created_by_name'];
            ?>
              <div class="task-item done">
                <div class="task-check checked">✓</div>
                <div class="task-body">
                  <div class="task-title done"><?= h($t['title']) ?></div>
                  <div class="task-meta">
                    <span class="task-meta-item">📅 <?= date('d-m-Y', strtotime($t['task_date'])) ?></span>
                    <span class="task-meta-item">👤 <?= h($recipients) ?></span>
                    <?php if (!empty($t['completed_at'])): ?>
                      <span class="task-meta-item" style="color:var(--green-dark);">
                        ✅ <?= date('d-m-Y H:i', strtotime($t['completed_at'])) ?>
                      </span>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="task-actions">
                  <?php if ($role === 'admin'): ?>
                    <a href="tasks.php?delete=<?= $t['id'] ?>"
                       class="btn-icon danger"
                       onclick="return confirm('Taak verwijderen?')"
                       title="Verwijder">🗑</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
        </div>

      </div><!-- end two-col -->
    </div>
  </main>
</div>

<script>
function toggleReminder() {
  const toggle = document.getElementById('reminderToggle');
  const fields = document.getElementById('reminderFields');
  if (toggle && fields) {
    fields.classList.toggle('show', toggle.checked);
  }
}
</script>
</body>
</html>
