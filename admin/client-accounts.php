<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Client Accounts';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / Client Accounts';
requireAdminOrAuditor();
$db = getDB();

// Handle create client account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_account'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullName = trim($_POST['full_name'] ?? '');
    $clientId = intval($_POST['client_id'] ?? 0);

    if (!$username || !$email || !$password || !$clientId) {
        setFlash('error', 'All fields are required.');
    } else {
        // Check if username or email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username=? OR email=?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            setFlash('error', 'Username or email already exists.');
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt2 = $db->prepare("INSERT INTO users (username, email, password, full_name, role, client_id, is_active, created_at) VALUES (?,?,?,'client',?,1,NOW())");
            $stmt2->execute([$username, $email, $hash, $fullName, $clientId]);
            setFlash('success', 'Client account created successfully! Username: ' . $username);
        }
    }
    header('Location: ' . BASE_URL . '/admin/client-accounts.php');
    exit;
}

// Handle toggle active
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $stmt = $db->prepare("UPDATE users SET is_active = 1 - is_active WHERE id=? AND role='client'");
    $stmt->execute([$_GET['toggle']]);
    header('Location: ' . BASE_URL . '/admin/client-accounts.php');
    exit;
}

// Handle reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $userId = intval($_POST['user_id'] ?? 0);
    $newPass = $_POST['new_password'] ?? '';
    if ($userId && strlen($newPass) >= 6) {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password=? WHERE id=? AND role='client'");
        $stmt->execute([$hash, $userId]);
        setFlash('success', 'Password reset successfully.');
    }
    header('Location: ' . BASE_URL . '/admin/client-accounts.php');
    exit;
}

// Get all client accounts
$stmt = $db->prepare("SELECT u.*, c.company_name, c.client_code FROM users u LEFT JOIN clients c ON u.client_id = c.id WHERE u.role='client' ORDER BY u.created_at DESC");
$stmt->execute();
$clientUsers = $stmt->fetchAll();

// Get clients without accounts
$stmt2 = $db->prepare("SELECT c.id, c.company_name, c.client_code FROM clients c WHERE c.id NOT IN (SELECT client_id FROM users WHERE role='client' AND client_id IS NOT NULL) ORDER BY c.company_name");
$stmt2->execute();
$clientsWithoutAccount = $stmt2->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-user-shield" style="color:#1a6b3c;margin-right:10px;"></i>Client Accounts</h1>
        <p class="page-subtitle">Manage client portal login accounts</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('createModal').style.display='flex'">
        <i class="fas fa-plus"></i> Create Client Account
    </button>
</div>

<!-- Client Accounts Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-users"></i> Client Portal Accounts (<?= count($clientUsers) ?>)</h3>
    </div>
    <?php if (empty($clientUsers)): ?>
    <div style="text-align:center;padding:60px;color:#9ca3af;">
        <i class="fas fa-user-slash" style="font-size:48px;margin-bottom:16px;display:block;"></i>
        <div style="font-size:16px;font-weight:600;">No client accounts yet</div>
        <div style="font-size:13px;margin-top:4px;">Create a client account to give clients access to the portal.</div>
    </div>
    <?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th>Client</th>
                <th>Username</th>
                <th>Email</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($clientUsers as $u): ?>
            <tr>
                <td>
                    <div style="font-weight:600;color:#1a6b3c;"><?= htmlspecialchars($u['company_name'] ?? '—') ?></div>
                    <div style="font-size:12px;color:#9ca3af;"><?= htmlspecialchars($u['client_code'] ?? '') ?></div>
                </td>
                <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td>
                    <span class="badge badge-<?= $u['is_active'] ? 'success' : 'danger' ?>">
                        <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                </td>
                <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?toggle=<?= $u['id'] ?>" class="btn btn-secondary btn-sm" title="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>">
                            <i class="fas fa-<?= $u['is_active'] ? 'ban' : 'check' ?>"></i>
                        </a>
                        <button class="btn btn-secondary btn-sm" onclick="showResetModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username']) ?>')" title="Reset Password">
                            <i class="fas fa-key"></i>
                        </button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Create Account Modal -->
<div id="createModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div style="background:white;border-radius:16px;padding:32px;width:480px;max-width:90vw;">
        <h3 style="margin:0 0 20px;font-size:18px;color:#1f2937;"><i class="fas fa-user-plus" style="color:#1a6b3c;margin-right:8px;"></i>Create Client Account</h3>
        <form method="POST">
            <div style="margin-bottom:14px;">
                <label class="form-label">Link to Client <span style="color:#dc2626;">*</span></label>
                <select name="client_id" required class="form-control">
                    <option value="">-- Select Client --</option>
                    <?php foreach ($clientsWithoutAccount as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['company_name']) ?> (<?= htmlspecialchars($c['client_code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="margin-bottom:14px;">
                <label class="form-label">Full Name <span style="color:#dc2626;">*</span></label>
                <input type="text" name="full_name" required class="form-control" placeholder="Contact person name">
            </div>
            <div style="margin-bottom:14px;">
                <label class="form-label">Username <span style="color:#dc2626;">*</span></label>
                <input type="text" name="username" required class="form-control" placeholder="e.g. company_name">
            </div>
            <div style="margin-bottom:14px;">
                <label class="form-label">Email <span style="color:#dc2626;">*</span></label>
                <input type="email" name="email" required class="form-control">
            </div>
            <div style="margin-bottom:20px;">
                <label class="form-label">Password <span style="color:#dc2626;">*</span></label>
                <input type="password" name="password" required class="form-control" minlength="6" placeholder="Minimum 6 characters">
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('createModal').style.display='none'">Cancel</button>
                <button type="submit" name="create_account" class="btn btn-primary"><i class="fas fa-save"></i> Create Account</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div id="resetModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div style="background:white;border-radius:16px;padding:32px;width:400px;max-width:90vw;">
        <h3 style="margin:0 0 20px;font-size:18px;color:#1f2937;"><i class="fas fa-key" style="color:#c9a227;margin-right:8px;"></i>Reset Password</h3>
        <p style="font-size:14px;color:#6b7280;margin-bottom:16px;">Reset password for: <strong id="resetUsername"></strong></p>
        <form method="POST">
            <input type="hidden" name="user_id" id="resetUserId">
            <div style="margin-bottom:20px;">
                <label class="form-label">New Password <span style="color:#dc2626;">*</span></label>
                <input type="password" name="new_password" required class="form-control" minlength="6" placeholder="Minimum 6 characters">
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('resetModal').style.display='none'">Cancel</button>
                <button type="submit" name="reset_password" class="btn btn-primary"><i class="fas fa-save"></i> Reset Password</button>
            </div>
        </form>
    </div>
</div>

<script>
function showResetModal(userId, username) {
    document.getElementById('resetUserId').value = userId;
    document.getElementById('resetUsername').textContent = username;
    document.getElementById('resetModal').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
