<?php
require_once 'config.php';
requireLogin();

$user_id  = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? 'Gebruiker';

// ---- Send message ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $msg = trim($_POST['message'] ?? '');
    if ($msg !== '' && strlen($msg) <= 2000) {
        $pdo->prepare('INSERT INTO messages (user_id, message) VALUES (?, ?)')->execute([$user_id, $msg]);
    }
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
    header('Location: chat.php');
    exit;
}

// ---- Delete message ----
if (isset($_GET['delete_message'])) {
    $mid = (int)$_GET['delete_message'];
    $row = $pdo->prepare('SELECT user_id FROM messages WHERE id = ?');
    $row->execute([$mid]);
    $row = $row->fetch();
    if ($row && ((int)$row['user_id'] === $user_id || $_SESSION['role'] === 'admin')) {
        $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([$mid]);
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// ---- Get messages (AJAX) ----
if (isset($_GET['fetch'])) {
    $since = (int)($_GET['since'] ?? 0);
    $stmt  = $pdo->prepare(
        'SELECT m.id, m.user_id AS uid, m.message, m.created_at, u.username, u.role
         FROM messages m JOIN users u ON u.id = m.user_id
         WHERE m.id > ?
         ORDER BY m.created_at ASC LIMIT 50'
    );
    $stmt->execute([$since]);
    $msgs = $stmt->fetchAll();
    header('Content-Type: application/json');
    echo json_encode($msgs);
    exit;
}

// ---- Mark as read ----
$pdo->prepare('UPDATE users SET last_read_at = NOW() WHERE id = ?')->execute([$user_id]);

// ---- Load initial messages ----
$messages = $pdo->query(
    'SELECT m.id, m.user_id AS uid, m.message, m.created_at, u.username, u.role
     FROM messages m JOIN users u ON u.id = m.user_id
     ORDER BY m.created_at DESC LIMIT 60'
)->fetchAll();
$messages = array_reverse($messages);

// Avatar colors per user
function avatarColor($name) {
    $colors = ['#166534','#1e40af','#7c3aed','#be185d','#b45309','#0f766e','#c2410c','#4338ca'];
    return $colors[abs(crc32($name)) % count($colors)];
}

$currentPage = 'chat';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Team Chat - HQC Planner</title>
  <link rel="stylesheet" href="style.css">
  <style>
    /* ── Chat page overrides ────────────────────────────── */
    .chat-page {
      display: flex;
      flex-direction: column;
      height: calc(100vh - var(--topbar-h));
      overflow: hidden;
    }

    .chat-body {
      flex: 1;
      overflow-y: auto;
      padding: 20px 24px;
      display: flex;
      flex-direction: column;
      gap: 4px;
      background: #f8fafc;
    }

    /* Date separator */
    .chat-date-sep {
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 14px 0 8px;
    }
    .chat-date-sep::before,
    .chat-date-sep::after {
      content: '';
      flex: 1;
      height: 1px;
      background: var(--border);
    }
    .chat-date-sep span {
      font-size: 0.72rem;
      font-weight: 600;
      color: var(--text-muted);
      background: #f8fafc;
      padding: 0 8px;
      white-space: nowrap;
    }

    /* Message row */
    .chat-row {
      display: flex;
      align-items: flex-end;
      gap: 8px;
      max-width: 75%;
    }

    .chat-row.own {
      flex-direction: row-reverse;
      align-self: flex-end;
    }

    .chat-row.other {
      align-self: flex-start;
    }

    /* Avatar */
    .chat-av {
      width: 34px; height: 34px;
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 0.82rem;
      font-weight: 700;
      color: #fff;
      flex-shrink: 0;
      margin-bottom: 2px;
    }

    .chat-av.hidden { visibility: hidden; }

    /* Bubble group */
    .chat-group {
      display: flex;
      flex-direction: column;
      gap: 2px;
      max-width: 100%;
    }

    .chat-row.own .chat-group { align-items: flex-end; }
    .chat-row.other .chat-group { align-items: flex-start; }

    /* Sender name */
    .chat-sender-name {
      font-size: 0.75rem;
      font-weight: 700;
      color: var(--text-light);
      margin-bottom: 2px;
      padding: 0 4px;
    }

    /* Bubble */
    .chat-bbl {
      position: relative;
      padding: 9px 13px;
      border-radius: 16px;
      font-size: 0.9rem;
      line-height: 1.5;
      word-break: break-word;
      max-width: 480px;
    }

    .chat-row.other .chat-bbl {
      background: #ffffff;
      color: var(--text);
      border: 1px solid var(--border);
      border-bottom-left-radius: 4px;
      box-shadow: 0 1px 2px rgba(0,0,0,0.06);
    }

    .chat-row.own .chat-bbl {
      background: var(--green);
      color: #fff;
      border-bottom-right-radius: 4px;
      box-shadow: 0 2px 6px rgba(22,101,52,0.25);
    }

    /* Time + delete */
    .chat-foot {
      display: flex;
      align-items: center;
      gap: 5px;
      padding: 0 4px;
    }

    .chat-time {
      font-size: 0.68rem;
      color: var(--text-muted);
    }

    .chat-del {
      width: 18px; height: 18px;
      border: none;
      background: none;
      cursor: pointer;
      font-size: 0.65rem;
      color: var(--text-muted);
      border-radius: 4px;
      display: flex; align-items: center; justify-content: center;
      opacity: 0;
      transition: opacity 0.15s, background 0.15s;
      padding: 0;
    }

    .chat-row:hover .chat-del { opacity: 1; }
    .chat-del:hover { background: #fee2e2; color: #dc2626; }

    /* Empty state */
    .chat-empty {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 8px;
      color: var(--text-muted);
    }
    .chat-empty-icon { font-size: 3rem; opacity: 0.3; }
    .chat-empty-text { font-size: 0.9rem; font-weight: 600; }
    .chat-empty-sub  { font-size: 0.8rem; }

    /* Input bar */
    .chat-input-bar {
      background: #fff;
      border-top: 1px solid var(--border);
      padding: 14px 20px;
      display: flex;
      align-items: flex-end;
      gap: 10px;
    }

    .chat-input-wrap {
      flex: 1;
      background: var(--bg);
      border: 1px solid var(--border-mid);
      border-radius: 22px;
      display: flex;
      align-items: flex-end;
      padding: 8px 14px;
      transition: border-color 0.15s, box-shadow 0.15s;
    }

    .chat-input-wrap:focus-within {
      border-color: var(--green-light);
      box-shadow: 0 0 0 3px rgba(22,163,74,0.1);
    }

    .chat-input {
      flex: 1;
      border: none;
      background: transparent;
      outline: none;
      font-size: 0.92rem;
      color: var(--text);
      resize: none;
      max-height: 120px;
      line-height: 1.5;
      font-family: inherit;
    }

    .chat-input::placeholder { color: var(--text-muted); }

    .chat-send-btn {
      width: 42px; height: 42px;
      background: var(--green);
      border: none;
      border-radius: 50%;
      cursor: pointer;
      display: flex; align-items: center; justify-content: center;
      font-size: 1rem;
      color: #fff;
      flex-shrink: 0;
      transition: background 0.15s, transform 0.1s;
      box-shadow: 0 2px 8px rgba(22,101,52,0.3);
    }

    .chat-send-btn:hover {
      background: var(--green-deep);
      transform: scale(1.05);
    }

    .chat-send-btn:active { transform: scale(0.95); }
  </style>
</head>
<body>
<div class="app">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main">
    <div class="topbar">
      <button class="menu-toggle" onclick="openSidebar()">☰</button>
      <div>
        <div class="topbar-title">💬 Team Chat</div>
        <div class="topbar-subtitle">Communiceer met je team</div>
      </div>
      <div class="topbar-actions">
        <span style="font-size:0.8rem;color:var(--text-muted);">
          <?= count($messages) ?> berichten geladen
        </span>
      </div>
    </div>

    <div class="chat-page">
      <!-- Messages -->
      <div class="chat-body" id="chatMessages">
        <?php if (empty($messages)): ?>
          <div class="chat-empty">
            <div class="chat-empty-icon">💬</div>
            <div class="chat-empty-text">Nog geen berichten</div>
            <div class="chat-empty-sub">Stuur het eerste bericht aan je team!</div>
          </div>
        <?php else: ?>
          <?php
          $prevDate = null;
          $prevUid  = null;
          foreach ($messages as $i => $m):
            $isMine  = ((int)$m['uid'] === $user_id);
            $msgDate = date('Y-m-d', strtotime($m['created_at']));
            $today   = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));

            // Date separator
            if ($msgDate !== $prevDate):
              $dateLabel = $msgDate === $today ? 'Vandaag' : ($msgDate === $yesterday ? 'Gisteren' : date('d M Y', strtotime($m['created_at'])));
          ?>
            <div class="chat-date-sep"><span><?= $dateLabel ?></span></div>
          <?php
            endif;

            // Show avatar only for first message in a group from same user
            $nextMsg = $messages[$i + 1] ?? null;
            $isLastInGroup = !$nextMsg || (int)$nextMsg['uid'] !== (int)$m['uid'];
            $isFirstInGroup = $prevUid !== (int)$m['uid'];
            $color = avatarColor($m['username']);
          ?>
            <div class="chat-row <?= $isMine ? 'own' : 'other' ?>" data-id="<?= $m['id'] ?>">
              <?php if (!$isMine): ?>
                <div class="chat-av <?= !$isLastInGroup ? 'hidden' : '' ?>"
                     style="background:<?= $color ?>;">
                  <?= strtoupper(substr($m['username'], 0, 1)) ?>
                </div>
              <?php endif; ?>

              <div class="chat-group">
                <?php if (!$isMine && $isFirstInGroup): ?>
                  <div class="chat-sender-name"><?= h($m['username']) ?></div>
                <?php endif; ?>

                <div class="chat-bbl"><?= nl2br(h($m['message'])) ?></div>

                <div class="chat-foot">
                  <span class="chat-time"><?= date('H:i', strtotime($m['created_at'])) ?></span>
                  <?php if ($isMine || $_SESSION['role'] === 'admin'): ?>
                    <button class="chat-del" onclick="deleteMessage(<?= $m['id'] ?>, this)" title="Verwijder">✕</button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php
            $prevDate = $msgDate;
            $prevUid  = (int)$m['uid'];
          endforeach;
          ?>
        <?php endif; ?>
      </div>

      <!-- Input bar -->
      <div class="chat-input-bar">
        <div class="chat-input-wrap">
          <textarea class="chat-input" id="chatInput"
                    placeholder="Typ een bericht... (Enter om te versturen)"
                    rows="1"
                    onkeydown="handleKey(event)"></textarea>
        </div>
        <button class="chat-send-btn" onclick="sendMessage()" title="Verstuur">
          ➤
        </button>
      </div>
    </div>
  </main>
</div>

<script>
const ME     = '<?= h($username) ?>';
const MY_ID  = <?= $user_id ?>;
const IS_ADM = <?= $_SESSION['role'] === 'admin' ? 'true' : 'false' ?>;
let lastId   = <?= !empty($messages) ? end($messages)['id'] : 0 ?>;

const COLORS = ['#166534','#1e40af','#7c3aed','#be185d','#b45309','#0f766e','#c2410c','#4338ca'];

function avatarColor(name) {
  let h = 0;
  for (let i = 0; i < name.length; i++) h = Math.imul(31, h) + name.charCodeAt(i) | 0;
  return COLORS[Math.abs(h) % COLORS.length];
}

function escHtml(s) {
  return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function scrollToBottom(smooth = false) {
  const el = document.getElementById('chatMessages');
  el.scrollTo({ top: el.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
}

scrollToBottom();

function handleKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    sendMessage();
  }
}

async function sendMessage() {
  const input = document.getElementById('chatInput');
  const msg   = input.value.trim();
  if (!msg) return;
  input.value = '';
  input.style.height = 'auto';

  try {
    const fd = new FormData();
    fd.append('message', msg);
    await fetch('chat.php', {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: fd
    });
    await fetchNewMessages();
  } catch(e) { console.error(e); }
}

async function fetchNewMessages() {
  try {
    const r    = await fetch('chat.php?fetch=1&since=' + lastId);
    const msgs = await r.json();
    if (!msgs.length) return;

    const container = document.getElementById('chatMessages');
    const empty = container.querySelector('.chat-empty');
    if (empty) empty.remove();

    msgs.forEach(m => {
      const isMine = parseInt(m.uid) === MY_ID || m.username === ME;
      const canDel = isMine || IS_ADM;
      const time   = new Date(m.created_at).toLocaleTimeString('nl-NL', {hour:'2-digit',minute:'2-digit'});
      const color  = avatarColor(m.username);

      const row = document.createElement('div');
      row.className = 'chat-row ' + (isMine ? 'own' : 'other');
      row.dataset.id = m.id;

      const avatarHtml = !isMine
        ? `<div class="chat-av" style="background:${color};">${m.username[0].toUpperCase()}</div>`
        : '';

      const delBtn = canDel
        ? `<button class="chat-del" onclick="deleteMessage(${m.id}, this)" title="Verwijder">✕</button>`
        : '';

      row.innerHTML = `
        ${avatarHtml}
        <div class="chat-group">
          ${!isMine ? `<div class="chat-sender-name">${escHtml(m.username)}</div>` : ''}
          <div class="chat-bbl">${escHtml(m.message).replace(/\n/g,'<br>')}</div>
          <div class="chat-foot">
            <span class="chat-time">${time}</span>
            ${delBtn}
          </div>
        </div>`;

      container.appendChild(row);
      lastId = Math.max(lastId, parseInt(m.id));
    });

    scrollToBottom(true);
  } catch(e) { console.error(e); }
}

async function deleteMessage(id, btn) {
  if (!confirm('Bericht verwijderen?')) return;
  try {
    await fetch('chat.php?delete_message=' + id, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const row = btn.closest('.chat-row');
    if (row) row.remove();
  } catch(e) { console.error(e); }
}

// Auto-resize textarea
document.getElementById('chatInput').addEventListener('input', function() {
  this.style.height = 'auto';
  this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});

// Poll for new messages every 3 seconds
setInterval(fetchNewMessages, 3000);
</script>
</body>
</html>
