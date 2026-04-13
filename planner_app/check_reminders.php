<?php
/**
 * check_reminders.php — AJAX endpoint
 * Wordt automatisch elke 60 seconden aangeroepen vanuit de browser.
 * Verstuurt herinneringen die klaar staan.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

header('Content-Type: application/json');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$sent   = 0;
$failed = 0;

// Zoek alle herinneringen die verstuurd moeten worden
try {
    $rows = $pdo->query(
        "SELECT
            t.id          AS task_id,
            t.title,
            t.description,
            t.task_date,
            t.task_time,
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
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    echo json_encode(['checked' => 0, 'sent' => 0, 'failed' => 0, 'error' => $e->getMessage()]);
    exit;
}

$dueCount = count($rows);

foreach ($rows as $r) {
    if (!filter_var($r['email'], FILTER_VALIDATE_EMAIL)) continue;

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
          <div style='background:linear-gradient(135deg,#14532d 0%,#16a34a 100%);padding:28px 32px;'>
            <div style='font-size:22px;margin-bottom:4px;color:#0f172a;'>🔔</div>
            <h1 style='margin:0;font-size:20px;color:#0f172a;font-weight:700;'>Herinnering</h1>
            <p style='margin:4px 0 0;color:rgba(15,23,42,0.75);font-size:13px;'>HQC Planner — Halal Quality Control</p>
          </div>
          <div style='padding:28px 32px;background:#fff;'>
            <p style='color:#334155;margin:0 0 16px;font-size:15px;'>Beste <strong style='color:#0f172a;'>" . htmlspecialchars($r['username']) . "</strong>,</p>
            <p style='color:#64748b;margin:0 0 20px;font-size:14px;'>Dit is een herinnering voor de volgende geplande taak:</p>
            <div style='background:#fefce8;border:1px solid #fde68a;border-left:5px solid #d97706;border-radius:10px;padding:20px;margin-bottom:24px;'>
              <h2 style='margin:0 0 12px;font-size:17px;color:#0f172a;font-weight:700;'>" . htmlspecialchars($r['title']) . "</h2>
              {$descHtml}
              <span style='background:#fff;border:1px solid #fde68a;border-radius:6px;padding:5px 12px;font-size:13px;color:#92400e;font-weight:600;margin-right:8px;'>📅 {$dateFormatted}</span>
              <span style='background:#fff;border:1px solid #fde68a;border-radius:6px;padding:5px 12px;font-size:13px;color:#92400e;font-weight:600;'>⏰ {$timeFormatted}</span>
            </div>
            <p style='color:#94a3b8;font-size:12px;margin:0;border-top:1px solid #f1f5f9;padding-top:16px;'>
              Met vriendelijke groet,<br>
              <strong style='color:#64748b;'>HQC Planner — Halal Quality Control</strong>
            </p>
          </div>
        </div>";

        $mail->AltBody = "Herinnering: {$r['title']}\nDatum: {$dateFormatted}\nTijd: {$timeFormatted}";
        $mail->send();

        $pdo->prepare('UPDATE task_recipients SET reminder_sent = 1, reminder_sent_at = NOW() WHERE id = ?')
            ->execute([$r['recipient_row_id']]);
        $sent++;
        writeLog("Auto-reminder verstuurd → {$r['email']} | {$r['title']}");

    } catch (Exception $e) {
        $failed++;
        writeLog("Auto-reminder fout voor {$r['email']}: " . ($mail->ErrorInfo ?: $e->getMessage()), 'ERROR');
    }
}

// Markeer taken als volledig herinnerd
if ($sent > 0) {
    try {
        $pdo->query(
            "UPDATE tasks SET reminder_sent = 1
             WHERE reminder_at IS NOT NULL AND reminder_at <= NOW()
               AND reminder_sent = 0 AND status = 'pending'
               AND id IN (SELECT task_id FROM task_recipients)
               AND id NOT IN (
                   SELECT DISTINCT task_id FROM task_recipients WHERE reminder_sent = 0
               )"
        );
    } catch (Exception $e) {}
}

echo json_encode(['checked' => $dueCount, 'sent' => $sent, 'failed' => $failed, 'due' => $dueCount]);
