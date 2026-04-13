<?php
/**
 * HQC Planner — Automatische Herinnering Verwerker
 * ================================================
 * Dit script verstuurt herinneringen via email.
 * Het kan worden uitgevoerd via:
 *   - Windows Task Scheduler (elke minuut)
 *   - Linux/Mac cron job
 *   - Handmatig via browser of command line
 *
 * GEBRUIK:
 *   php run_reminders.php
 *
 * WINDOWS TASK SCHEDULER:
 *   Programma: C:\xampp\php\php.exe
 *   Argumenten: C:\xampp\htdocs\planner_app\run_reminders.php
 *   Interval: elke 1 minuut
 */

// Zorg dat dit script ook werkt als het direct via CLI wordt aangeroepen
define('RUNNING_CLI', php_sapi_name() === 'cli');

// Laad configuratie (database + SMTP)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$sent   = 0;
$failed = 0;
$errors = [];

writeLog("=== run_reminders.php gestart ===");

// ── Zoek alle herinneringen die verstuurd moeten worden ──────────────────────
$stmt = $pdo->query(
    "SELECT
        t.id          AS task_id,
        t.title,
        t.description,
        t.task_date,
        t.task_time,
        t.reminder_at,
        tr.id         AS recipient_row_id,
        u.username,
        u.email
     FROM tasks t
     JOIN task_recipients tr ON tr.task_id = t.id
     JOIN users u            ON u.id = tr.user_id
     WHERE t.reminder_at IS NOT NULL
       AND t.reminder_at <= NOW()
       AND tr.reminder_sent = 0
       AND t.status = 'pending'
     ORDER BY t.reminder_at ASC"
);
$dueReminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($dueReminders)) {
    writeLog("Geen herinneringen te versturen.");
    if (RUNNING_CLI) echo "[OK] Geen herinneringen te versturen.\n";
    exit(0);
}

writeLog("Gevonden: " . count($dueReminders) . " herinnering(en) te versturen.");

// ── Verstuur elke herinnering ────────────────────────────────────────────────
foreach ($dueReminders as $r) {
    if (!filter_var($r['email'], FILTER_VALIDATE_EMAIL)) {
        writeLog("Ongeldig email adres overgeslagen: {$r['email']}", 'WARN');
        continue;
    }

    try {
        $mail = new PHPMailer(true);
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
        $mail->addAddress($r['email'], $r['username']);
        $mail->isHTML(true);
        $mail->Subject = '🔔 Herinnering: ' . $r['title'];

        $dateFormatted = date('d-m-Y', strtotime($r['task_date']));
        $timeFormatted = date('H:i',   strtotime($r['task_time']));
        $descHtml      = !empty($r['description'])
            ? "<p style='margin:0 0 12px;color:#64748b;font-size:14px;'>" . htmlspecialchars($r['description']) . "</p>"
            : '';

        $mail->Body = "
        <div style='font-family:Inter,Arial,sans-serif;max-width:540px;margin:0 auto;background:#f8fafc;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;'>

          <!-- Header -->
          <div style='background:linear-gradient(135deg,#14532d 0%,#16a34a 100%);padding:28px 32px;'>
            <table width='100%' cellpadding='0' cellspacing='0'>
              <tr>
                <td>
                  <div style='font-size:22px;margin-bottom:4px;'>🔔</div>
                  <h1 style='margin:0;font-size:20px;color:#fff;font-weight:700;letter-spacing:-0.3px;'>Herinnering</h1>
                  <p style='margin:4px 0 0;color:rgba(255,255,255,0.75);font-size:13px;'>HQC Planner — Halal Quality Control</p>
                </td>
              </tr>
            </table>
          </div>

          <!-- Body -->
          <div style='padding:28px 32px;background:#fff;'>
            <p style='color:#334155;margin:0 0 16px;font-size:15px;'>Beste <strong style='color:#0f172a;'>" . htmlspecialchars($r['username']) . "</strong>,</p>
            <p style='color:#64748b;margin:0 0 20px;font-size:14px;'>Dit is een herinnering voor de volgende geplande taak:</p>

            <!-- Task card -->
            <div style='background:#fefce8;border:1px solid #fde68a;border-left:5px solid #d97706;border-radius:10px;padding:20px;margin-bottom:24px;'>
              <h2 style='margin:0 0 12px;font-size:17px;color:#0f172a;font-weight:700;'>" . htmlspecialchars($r['title']) . "</h2>
              {$descHtml}
              <table cellpadding='0' cellspacing='0'>
                <tr>
                  <td style='padding:4px 16px 4px 0;'>
                    <span style='background:#fff;border:1px solid #fde68a;border-radius:6px;padding:5px 12px;font-size:13px;color:#92400e;font-weight:600;'>
                      📅 {$dateFormatted}
                    </span>
                  </td>
                  <td style='padding:4px 0;'>
                    <span style='background:#fff;border:1px solid #fde68a;border-radius:6px;padding:5px 12px;font-size:13px;color:#92400e;font-weight:600;'>
                      ⏰ {$timeFormatted}
                    </span>
                  </td>
                </tr>
              </table>
            </div>

            <p style='color:#94a3b8;font-size:12px;margin:0;border-top:1px solid #f1f5f9;padding-top:16px;'>
              Met vriendelijke groet,<br>
              <strong style='color:#64748b;'>HQC Planner — Halal Quality Control</strong>
            </p>
          </div>
        </div>";

        $mail->AltBody = "Herinnering: {$r['title']}\nDatum: {$dateFormatted}\nTijd: {$timeFormatted}";
        $mail->send();

        // Markeer als verstuurd
        $pdo->prepare('UPDATE task_recipients SET reminder_sent = 1, reminder_sent_at = NOW() WHERE id = ?')
            ->execute([$r['recipient_row_id']]);

        $sent++;
        writeLog("✓ Herinnering verstuurd → {$r['email']} | Taak: {$r['title']}");
        if (RUNNING_CLI) echo "[OK] Verstuurd naar {$r['username']} ({$r['email']}) — {$r['title']}\n";

    } catch (Exception $e) {
        $failed++;
        $errMsg = $mail->ErrorInfo ?: $e->getMessage();
        $errors[] = $errMsg;
        writeLog("✗ Fout bij versturen naar {$r['email']}: {$errMsg}", 'ERROR');
        if (RUNNING_CLI) echo "[FOUT] {$r['username']} ({$r['email']}): {$errMsg}\n";
    }
}

// ── Markeer taken als volledig herinnerd als alle ontvangers zijn notified ───
$pdo->query(
    "UPDATE tasks SET reminder_sent = 1
     WHERE reminder_at IS NOT NULL
       AND reminder_at <= NOW()
       AND reminder_sent = 0
       AND status = 'pending'
       AND id IN (SELECT task_id FROM task_recipients)
       AND id NOT IN (
           SELECT DISTINCT task_id FROM task_recipients WHERE reminder_sent = 0
       )"
);

writeLog("=== Klaar: {$sent} verstuurd, {$failed} mislukt ===");
if (RUNNING_CLI) {
    echo "\n[KLAAR] {$sent} verstuurd, {$failed} mislukt.\n";
}

// JSON response voor browser/AJAX
if (!RUNNING_CLI) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'sent'    => $sent,
        'failed'  => $failed,
        'errors'  => $errors,
    ]);
}
