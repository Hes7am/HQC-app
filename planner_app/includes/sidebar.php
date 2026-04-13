<?php
// Sidebar include — requires $currentPage to be set
$currentPage = $currentPage ?? '';
$username = $_SESSION['username'] ?? 'Gebruiker';
$role     = $_SESSION['role']     ?? 'staff';
$initial  = strtoupper(substr($username, 0, 1));
?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="sidebar">

  <!-- Logo -->
  <div class="sidebar-logo">
    <div class="sidebar-logo-icon">🌿</div>
    <div class="sidebar-logo-text">
      <span class="sidebar-logo-name">HQC Planner</span>
      <span class="sidebar-logo-sub">Halal Quality Control</span>
    </div>
  </div>

  <!-- User -->
  <div class="sidebar-user">
    <div class="sidebar-avatar"><?= h($initial) ?></div>
    <div class="sidebar-user-info">
      <div class="sidebar-username"><?= h($username) ?></div>
      <div class="sidebar-role"><?= $role === 'admin' ? 'Administrator' : 'Medewerker' ?></div>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav">
    <div class="sidebar-section">Menu</div>

    <a href="index.php" class="sidebar-link <?= $currentPage === 'calendar' ? 'active' : '' ?>">
      <span class="sidebar-icon">📅</span>
      Kalender
    </a>

    <a href="tasks.php" class="sidebar-link <?= $currentPage === 'tasks' ? 'active' : '' ?>">
      <span class="sidebar-icon">✅</span>
      Taken
    </a>

    <a href="chat.php" class="sidebar-link <?= $currentPage === 'chat' ? 'active' : '' ?>">
      <span class="sidebar-icon">💬</span>
      Team Chat
      <span class="sidebar-badge" id="chatBadge" style="display:none;"></span>
    </a>

    <?php if ($role === 'admin'): ?>
    <div class="sidebar-section" style="margin-top:8px;">Beheer</div>
    <a href="admin_users.php" class="sidebar-link <?= $currentPage === 'users' ? 'active' : '' ?>">
      <span class="sidebar-icon">👥</span>
      Gebruikers
    </a>
    <?php endif; ?>

    <div class="sidebar-section" style="margin-top:8px;">Account</div>
    <a href="settings.php" class="sidebar-link <?= $currentPage === 'settings' ? 'active' : '' ?>">
      <span class="sidebar-icon">⚙️</span>
      Instellingen
    </a>
  </nav>

  <!-- Footer -->
  <div class="sidebar-footer">
    <a href="logout.php" class="sidebar-link" style="color:rgba(255,255,255,0.55);">
      <span class="sidebar-icon">🚪</span>
      Uitloggen
    </a>
  </div>
</aside>

<script>
function openSidebar() {
  document.getElementById('sidebar').classList.add('open');
  document.getElementById('sidebarOverlay').classList.add('show');
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('show');
}

// Chat badge updater
async function updateChatBadge() {
  try {
    const r = await fetch('unread_count.php');
    const j = await r.json();
    const badge = document.getElementById('chatBadge');
    if (!badge) return;
    const n = parseInt(j.count || 0);
    if (n > 0) {
      badge.style.display = 'inline-flex';
      badge.textContent = n > 99 ? '99+' : n;
    } else {
      badge.style.display = 'none';
    }
  } catch(e) {}
}
updateChatBadge();
setInterval(updateChatBadge, 8000);

// ── Automatische Herinnering Checker ──────────────────────
// Controleert elke 60 seconden op herinneringen.
// Geen handmatige actie nodig — werkt automatisch op de achtergrond.
async function checkReminders() {
  try {
    await fetch('check_reminders.php');
  } catch(e) {}
}
checkReminders();
setInterval(checkReminders, 60000);
</script>
