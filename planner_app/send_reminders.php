<?php
/**
 * HQC Planner — Reminder Processor
 * Supports multi-recipient reminders via task_recipients table
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

set_time_limit(120);
ignore_user_abort(true);

$sent   = 0;
$failed = 0;
$log    = [];

writeLog("=== Reminder check gestart ===");

// Find due reminders from task_recipients table (multi-recipient support)
$stmt = $pdo->query(
    "SELECT t.id AS task_id, t.title, t.description, t.task_date, t.task_time,
            tr.id AS recipient_row_id, tr.user_id, tr.reminder_sent,
            u.username, u.email
     FROM tasks t
     JOIN task_recipients tr ON tr.task_id = t.id
     JOIN users u ON u.id = tr.user_id
     WHERE t.reminder_at IS NOT NULL
       AND t.reminder_at <= NOW()
       AND tr.reminder_sent = 0
       AND (t.status IS NULL OR t.status = 'pending')
     ORDER BY t.reminder_at ASC"
);
$dueReminders = $stmt->fetchAll();
$legacyReminders = []; // No legacy support needed

// Process task_recipients reminders
foreach ($dueReminders as $r) {
    if (!filter_var($r['email'], FILTER_VALIDATE_EMAIL)) continue;
    $ok = sendReminderEmail($r['email'], $r['username'], $r['title'], $r['description'], $r['task_date'], $r['task_time']);
    if ($ok) {
        $pdo->prepare('UPDATE task_recipients SET reminder_sent = 1, reminder_sent_at = NOW() WHERE id = ?')
            ->execute([$r['recipient_row_id']]);
        $sent++;
        $log[] = "Verstuurd naar {$r['username']} ({$r['email']}) — {$r['title']}";
        writeLog("Herinnering verstuurd naar {$r['email']} voor: {$r['title']}");
    } else {
        $failed++;
        $log[] = "Mislukt voor {$r['username']} ({$r['email']}) — {$r['title']}";
    }
}

// Mark task as fully reminded if ALL recipients notified
$tasksDone = $pdo->query(
    "SELECT t.id FROM tasks t
     WHERE t.reminder_at IS NOT NULL AND t.reminder_at <= NOW()
       AND t.reminder_sent = 0 AND (t.status IS NULL OR t.status = 'pending')
       AND t.id IN (SELECT task_id FROM task_recipients)
       AND NOT EXISTS (
           SELECT 1 FROM task_recipients tr2
           WHERE tr2.task_id = t.id AND tr2.reminder_sent = 0
       )"
)->fetchAll();
foreach ($tasksDone as $td) {
    $pdo->prepare('UPDATE tasks SET reminder_sent = 1 WHERE id = ?')->execute([$td['id']]);
}

// Process legacy reminders
foreach ($legacyReminders as $r) {
    if (!filter_var($r['email'], FILTER_VALIDATE_EMAIL)) continue;
    $ok = sendReminderEmail($r['email'], $r['username'], $r['title'], $r['description'], $r['task_date'], $r['task_time']);
    if ($ok) {
        $pdo->prepare('UPDATE tasks SET reminder_sent = 1 WHERE id = ?')->execute([$r['task_id']]);
        $sent++;
        $log[] = "Verstuurd naar {$r['username']} ({$r['email']}) — {$r['title']}";
        writeLog("Herinnering verstuurd naar {$r['email']} voor: {$r['title']}");
    } else {
        $failed++;
    }
}

function sendReminderEmail($email, $username, $title, $desc, $date, $time) {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->Timeout    = 30;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($email, $username);
        $mail->isHTML(true);
        $mail->Subject = '🔔 Herinnering: ' . $title;
        $mail->Body = "
        <div style='font-family:Inter,Arial,sans-serif;max-width:520px;margin:0 auto;background:#f8fafc;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;'>
          <div style='background:linear-gradient(135deg,#166534,#16a34a);padding:24px 28px;'>
            <h1 style='margin:0;font-size:18px;color:#fff;font-weight:700;'>🔔 Herinnering</h1>
            <p style='margin:4px 0 0;color:rgba(255,255,255,0.7);font-size:13px;'>HQC Planner — Halal Quality Control</p>
          </div>
          <div style='padding:24px 28px;background:#fff;'>
            <p style='color:#334155;margin-top:0;font-size:14px;'>Beste <strong style='color:#0f172a;'>{$username}</strong>,</p>
            <p style='color:#334155;font-size:14px;'>Dit is een herinnering voor de volgende taak:</p>
            <div style='background:#fef3c7;border:1px solid #fde68a;border-left:4px solid #d97706;border-radius:8px;padding:16px;margin:16px 0;'>
              <h2 style='margin:0 0 10px;font-size:15px;color:#0f172a;font-weight:700;'>{$title}</h2>
              " . ($desc ? "<p style='margin:0 0 12px;color:#64748b;font-size:13px;'>{$desc}</p>" : '') . "
              <p style='margin:4px 0;font-size:13px;'><strong style='color:#d97706;'>📅 Datum:</strong> " . date('d-m-Y', strtotime($date)) . "</p>
              <p style='margin:4px 0;font-size:13px;'><strong style='color:#d97706;'>⏰ Tijd:</strong> " . date('H:i', strtotime($time)) . "</p>
            </div>
            <p style='color:#94a3b8;font-size:12px;margin-bottom:0;'>Met vriendelijke groet,<br><strong style='color:#64748b;'>HQC Planner — Halal Quality Control</strong></p>
          </div>
        </div>";
        $mail->AltBody = "Herinnering: {$title}\nDatum: " . date('d-m-Y', strtotime($date)) . "\nTijd: " . date('H:i', strtotime($time));
        $mail->send();
        return true;
    } catch (Exception $e) {
        writeLog("Reminder email fout: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

writeLog("=== Klaar: {$sent} verstuurd, {$failed} mislukt ===");

// JSON response for AJAX
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) || isset($_GET['json']);
if ($isAjax || php_sapi_name() === 'cli') {
    if ($isAjax) header('Content-Type: application/json');
    echo json_encode(['success'=>true,'sent'=>$sent,'failed'=>$failed,'total'=>count($dueReminders)+count($legacyReminders),'log'=>$log]);
    exit;
}

// Browser output
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$currentPage = '';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Herinneringen - HQC Planner</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <?php include 'includes/sidebar.php'; ?>
  <main class="main">
    <div class="topbar">
      <button class="menu-toggle" onclick="openSidebar()">☰</button>
      <div><div class="topbar-title">🔔 Herinneringen</div><div class="topbar-subtitle">Verwerking resultaat</div></div>
    </div>
    <div class="content">
      <div class="card" style="max-width:500px;">
        <div class="card-header">
          <div class="card-title">📧 Herinneringen Verwerkt</div>
        </div>
        <?php if ($sent > 0): ?>
          <div class="alert alert-success">✅ <?= $sent ?> herinnering(en) verstuurd</div>
        <?php elseif ($failed > 0): ?>
          <div class="alert alert-danger">❌ <?= $failed ?> herinnering(en) mislukt</div>
        <?php else: ?>
          <div class="alert alert-success">✅ Geen herinneringen te versturen</div>
        <?php endif; ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:16px 0;">
          <div style="background:var(--green-pale);border-radius:10px;padding:16px;text-align:center;">
            <div style="font-size:1.8rem;font-weight:800;color:var(--green-deep);"><?= $sent ?></div>
            <div style="font-size:0.75rem;color:var(--green-deep);font-weight:600;">Verstuurd</div>
          </div>
          <div style="background:#fee2e2;border-radius:10px;padding:16px;text-align:center;">
            <div style="font-size:1.8rem;font-weight:800;color:#dc2626;"><?= $failed ?></div>
            <div style="font-size:0.75rem;color:#991b1b;font-weight:600;">Mislukt</div>
          </div>
        </div>
        <?php if (!empty($log)): ?>
          <div style="background:var(--bg);border-radius:8px;padding:12px;font-size:0.78rem;line-height:2;margin-bottom:16px;">
            <?php foreach ($log as $l): ?><div><?= h($l) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>
        <a href="tasks.php" class="btn btn-primary btn-sm">← Terug naar Taken</a>
      </div>
    </div>
  </main>
</div>
</body>
</html>
