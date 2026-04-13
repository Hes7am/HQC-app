<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'] ?? null;
$role    = $_SESSION['role'] ?? 'staff';
$username = $_SESSION['username'] ?? 'Gebruiker';

// Month navigation
$current_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$current_year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
if ($current_month < 1)  { $current_month = 12; $current_year--; }
if ($current_month > 12) { $current_month = 1;  $current_year++; }

// Get ALL tasks for this month — shared company calendar, everyone sees everything
$stmt = $pdo->prepare(
    'SELECT t.*,
            cb.username AS created_by_name,
            GROUP_CONCAT(ru.username ORDER BY ru.username SEPARATOR ", ") AS recipient_names
     FROM tasks t
     JOIN users cb ON cb.id = t.created_by
     LEFT JOIN task_recipients tr ON tr.task_id = t.id
     LEFT JOIN users ru ON ru.id = tr.user_id
     WHERE MONTH(t.task_date) = ? AND YEAR(t.task_date) = ?
     GROUP BY t.id
     ORDER BY t.task_date, t.task_time'
);
$stmt->execute([$current_month, $current_year]);
$tasks = $stmt->fetchAll();

// Group tasks by date
$tasksByDate = [];
foreach ($tasks as $t) {
    $tasksByDate[$t['task_date']][] = $t;
}

// Calendar calculations
$firstDay    = mktime(0, 0, 0, $current_month, 1, $current_year);
$daysInMonth = (int)date('t', $firstDay);
$startDow    = (int)date('N', $firstDay); // 1=Mon, 7=Sun

$monthNames = ['', 'Januari', 'Februari', 'Maart', 'April', 'Mei', 'Juni',
               'Juli', 'Augustus', 'September', 'Oktober', 'November', 'December'];

// Stats
$totalTasks     = count($tasks);
$completedTasks = count(array_filter($tasks, fn($t) => ($t['status'] ?? '') === 'done'));
$pendingTasks   = $totalTasks - $completedTasks;

// Day of week NL
$dayNames = ['', 'Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag', 'Zondag'];
$todayDow = (int)date('N');
$todayName = $dayNames[$todayDow];
$todayDate = date('d F Y');

$currentPage = 'calendar';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kalender - HQC Planner</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main">
    <div class="topbar">
      <button class="menu-toggle" onclick="openSidebar()">☰</button>
      <div>
        <div class="topbar-title">📅 Kalender</div>
        <div class="topbar-subtitle"><?= $monthNames[$current_month] ?> <?= $current_year ?></div>
      </div>
      <div class="topbar-actions">
        <?php if ($role === 'admin'): ?>
          <a href="tasks.php" class="btn btn-primary btn-sm">+ Nieuwe Taak</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="content">

      <!-- Welcome Banner -->
      <div class="welcome-banner">
        <div class="welcome-title">
          Welkom, <span><?= h($username) ?></span>
        </div>
        <div class="welcome-sub">
          HQC Planner &mdash; Halal Quality Control &nbsp;|&nbsp; <?= $todayName ?>, <?= date('d') ?> <?= $monthNames[(int)date('n')] ?> <?= date('Y') ?>
        </div>
      </div>

      <!-- Stats -->
      <div class="stats-row">
        <div class="stat-card">
          <div class="stat-icon green">📋</div>
          <div>
            <div class="stat-value"><?= $totalTasks ?></div>
            <div class="stat-label">Totaal taken</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon gold">⏳</div>
          <div>
            <div class="stat-value"><?= $pendingTasks ?></div>
            <div class="stat-label">In behandeling</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon blue">✅</div>
          <div>
            <div class="stat-value"><?= $completedTasks ?></div>
            <div class="stat-label">Voltooid</div>
          </div>
        </div>
      </div>

      <!-- Calendar -->
      <div class="calendar-wrap">
        <div class="calendar-header">
          <div class="calendar-nav">
            <button class="btn btn-outline btn-sm" onclick="changeMonth(-1)">← Vorige</button>
          </div>
          <span class="calendar-month"><?= $monthNames[$current_month] ?> <?= $current_year ?></span>
          <div class="calendar-nav">
            <button class="btn btn-outline btn-sm" onclick="changeMonth(1)">Volgende →</button>
          </div>
        </div>

        <div class="calendar-grid">
          <?php foreach (['Ma', 'Di', 'Wo', 'Do', 'Vr', 'Za', 'Zo'] as $day): ?>
            <div class="calendar-day-header"><?= $day ?></div>
          <?php endforeach; ?>

          <?php
          // Empty cells before first day
          for ($i = 1; $i < $startDow; $i++) {
              echo '<div class="calendar-cell other-month"><div class="day-num"></div></div>';
          }

          $today = date('Y-m-d');
          for ($d = 1; $d <= $daysInMonth; $d++) {
              $dateStr  = sprintf('%04d-%02d-%02d', $current_year, $current_month, $d);
              $isToday  = ($dateStr === $today);
              $dayTasks = $tasksByDate[$dateStr] ?? [];
              ?>
              <div class="calendar-cell <?= $isToday ? 'today' : '' ?>">
                <div class="day-num"><?= $d ?></div>
                <?php $shown = 0; foreach ($dayTasks as $t): if ($shown >= 3) break; $shown++;
                  $recipients = $t['recipient_names'] ?: $t['created_by_name'];
                  // Color: admin-created = gold, self-task = mine (blue), others = green
                  $evtClass = ($t['is_self_task'] ?? 0) ? 'mine' : ($t['created_by'] == $user_id ? 'admin' : 'others');
                  if ($role === 'admin') $evtClass = 'admin';
                  $isDone = ($t['status'] ?? '') === 'done';
                ?>
                  <div class="cal-event <?= $evtClass ?> <?= $isDone ? 'done' : '' ?>"
                       data-id="<?= $t['id'] ?>"
                       data-title="<?= h($t['title']) ?>"
                       data-desc="<?= h($t['description'] ?? '') ?>"
                       data-time="<?= date('H:i', strtotime($t['task_time'])) ?>"
                       data-date="<?= date('d-m-Y', strtotime($t['task_date'])) ?>"
                       data-assigned="<?= h($recipients) ?>"
                       data-createdby="<?= h($t['created_by_name']) ?>"
                       data-reminder="<?= !empty($t['reminder_at']) ? date('d-m-Y H:i', strtotime($t['reminder_at'])) : '' ?>"
                       data-completed="<?= ($t['status'] ?? '') === 'done' ? 1 : 0 ?>"
                       onclick="openTaskModal(this)">
                    <?= date('H:i', strtotime($t['task_time'])) ?> <?= h($t['title']) ?>
                  </div>
                <?php endforeach; ?>
                <?php if (count($dayTasks) > 3): ?>
                  <div style="font-size:0.65rem;color:var(--text-muted);padding:1px 4px;">+<?= count($dayTasks) - 3 ?> meer</div>
                <?php endif; ?>
              </div>
              <?php
          }

          // Fill remaining cells
          $lastDow = (int)date('N', mktime(0, 0, 0, $current_month, $daysInMonth, $current_year));
          for ($i = $lastDow; $i < 7; $i++) {
              echo '<div class="calendar-cell other-month"><div class="day-num"></div></div>';
          }
          ?>
        </div>
      </div><!-- end calendar-wrap -->

    </div>
  </main>
</div>

<!-- Task Detail Modal -->
<div class="event-modal-overlay" id="taskModal">
  <div class="event-modal">
    <div class="event-modal-header">
      <div class="event-modal-title" id="modalTitle">Taak Details</div>
      <button class="event-modal-close" onclick="closeTaskModal()">✕</button>
    </div>
    <div class="event-modal-body">
      <div class="event-detail-row" id="modalDescRow">
        <span class="event-detail-icon">📝</span>
        <span class="event-detail-label">Omschrijving</span>
        <span class="event-detail-value" id="modalDesc" style="color:var(--text-mid);">—</span>
      </div>
      <div class="event-detail-row">
        <span class="event-detail-icon">📅</span>
        <span class="event-detail-label">Datum</span>
        <span class="event-detail-value" id="modalDate"></span>
      </div>
      <div class="event-detail-row">
        <span class="event-detail-icon">⏰</span>
        <span class="event-detail-label">Tijd</span>
        <span class="event-detail-value" id="modalTime"></span>
      </div>
      <div class="event-detail-row">
        <span class="event-detail-icon">👤</span>
        <span class="event-detail-label">Toegewezen</span>
        <span class="event-detail-value" id="modalAssigned"></span>
      </div>
      <div class="event-detail-row" id="modalReminderRow" style="display:none">
        <span class="event-detail-icon">🔔</span>
        <span class="event-detail-label">Herinnering</span>
        <span class="event-detail-value" id="modalReminder" style="color:var(--warning);"></span>
      </div>
      <div class="event-detail-row">
        <span class="event-detail-icon">📊</span>
        <span class="event-detail-label">Status</span>
        <span id="modalStatus"></span>
      </div>
    </div>
    <div class="modal-footer">
      <a id="modalCompleteBtn" href="#" class="btn btn-primary btn-sm">✓ Voltooien</a>
      <?php if ($role === 'admin'): ?>
        <button id="modalDeleteBtn" class="btn btn-danger btn-sm" onclick="deleteTask()">🗑 Verwijder</button>
      <?php endif; ?>
      <button class="btn btn-outline btn-sm" onclick="closeTaskModal()">Sluiten</button>
    </div>
  </div>
</div>

<script>
let currentTaskId = null;

function changeMonth(delta) {
  let m = <?= $current_month ?>;
  let y = <?= $current_year ?>;
  m += delta;
  if (m < 1) { m = 12; y--; }
  if (m > 12) { m = 1; y++; }
  window.location.href = 'index.php?month=' + m + '&year=' + y;
}

function openTaskModal(el) {
  currentTaskId = el.dataset.id;
  document.getElementById('modalTitle').textContent    = el.dataset.title    || 'Geen titel';
  document.getElementById('modalDesc').textContent     = el.dataset.desc     || 'Geen beschrijving';
  document.getElementById('modalDate').textContent     = el.dataset.date     || '';
  document.getElementById('modalTime').textContent     = el.dataset.time     || '';
  document.getElementById('modalAssigned').textContent = el.dataset.assigned || '';

  // Reminder
  const reminderRow = document.getElementById('modalReminderRow');
  const reminderVal = document.getElementById('modalReminder');
  if (el.dataset.reminder) {
    reminderRow.style.display = 'flex';
    reminderVal.textContent = el.dataset.reminder;
  } else {
    reminderRow.style.display = 'none';
  }

  const completed = el.dataset.completed == '1';
  const statusEl  = document.getElementById('modalStatus');
  statusEl.innerHTML = completed
    ? '<span class="badge badge-done">✓ Voltooid</span>'
    : '<span class="badge badge-pending">⏳ In behandeling</span>';

  const completeBtn = document.getElementById('modalCompleteBtn');
  if (completeBtn) {
    completeBtn.href = 'tasks.php?complete=' + currentTaskId;
    completeBtn.style.display = completed ? 'none' : 'inline-flex';
  }

  document.getElementById('taskModal').classList.add('show');
}

function closeTaskModal() {
  document.getElementById('taskModal').classList.remove('show');
  currentTaskId = null;
}

async function deleteTask() {
  if (!currentTaskId) return;
  if (!confirm('Weet je zeker dat je deze taak wilt verwijderen?')) return;
  try {
    const res = await fetch('tasks.php?delete=' + currentTaskId, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const j = await res.json();
    if (j.success) { closeTaskModal(); location.reload(); }
    else alert('Kon taak niet verwijderen.');
  } catch(e) { alert('Fout bij verwijderen.'); }
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeTaskModal(); });
document.getElementById('taskModal').addEventListener('click', function(e) {
  if (e.target === this) closeTaskModal();
});

// Also fix calendar nav to use proper wrapper
const calNav = document.querySelector('.calendar-nav');
if (calNav) {
  calNav.style.display = 'flex';
  calNav.style.alignItems = 'center';
  calNav.style.justifyContent = 'space-between';
  calNav.style.padding = '16px 20px';
  calNav.style.borderBottom = '1px solid var(--border)';
}
</script>
</body>
</html>
