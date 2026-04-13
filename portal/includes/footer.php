        </div><!-- end portal-content -->
    </div><!-- end portal-main -->
</div><!-- end portal-wrapper -->

<!-- Notifications Panel -->
<div id="notifPanel" style="display:none;position:fixed;top:64px;right:20px;width:340px;background:white;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.15);z-index:200;overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;justify-content:space-between;">
        <strong style="font-size:15px;">Notifications</strong>
        <button onclick="markAllRead()" style="background:none;border:none;color:#1a6b3c;font-size:12px;cursor:pointer;font-weight:600;">Mark all read</button>
    </div>
    <div id="notifList" style="max-height:320px;overflow-y:auto;">
        <?php if (empty($notifications)): ?>
        <div style="padding:24px;text-align:center;color:#9ca3af;">
            <i class="fas fa-bell-slash" style="font-size:24px;margin-bottom:8px;display:block;"></i>
            No new notifications
        </div>
        <?php else: ?>
        <?php foreach ($notifications as $notif): ?>
        <div class="notif-item" data-id="<?= $notif['id'] ?>" style="padding:14px 20px;border-bottom:1px solid #f9fafb;cursor:pointer;transition:background 0.2s;" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='white'">
            <div style="font-size:13px;font-weight:600;color:#1f2937;"><?= htmlspecialchars($notif['title']) ?></div>
            <div style="font-size:12px;color:#6b7280;margin-top:3px;"><?= htmlspecialchars($notif['message'] ?? '') ?></div>
            <div style="font-size:11px;color:#9ca3af;margin-top:4px;"><?= date('d M Y H:i', strtotime($notif['created_at'])) ?></div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleNotifications() {
    const panel = document.getElementById('notifPanel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
}
function markAllRead() {
    fetch('<?= BASE_URL ?>/portal/api/mark-notifications-read.php', {method:'POST'})
        .then(() => { document.getElementById('notifPanel').style.display = 'none'; location.reload(); });
}
document.addEventListener('click', function(e) {
    const panel = document.getElementById('notifPanel');
    if (panel && !panel.contains(e.target) && !e.target.closest('.portal-notif-btn')) {
        panel.style.display = 'none';
    }
});
</script>
</body>
</html>
