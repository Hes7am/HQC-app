<?php
require_once '../includes/config.php';
requireLogin();
$currentUser = getCurrentUser();

// Only admins
if (($currentUser['role'] ?? '') !== 'admin') {
    setFlash('error', 'Access denied. Admin only.');
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'staff';
        $password = $_POST['password'] ?? '';

        if ($username && $fullName && $password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$username, $hash, $fullName, $email, $role]);
            setFlash('success', "User '$username' created successfully.");
        } else {
            setFlash('error', 'Please fill in all required fields.');
        }
    }

    if ($action === 'update') {
        $uid = intval($_POST['user_id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'staff';
        $password = $_POST['password'] ?? '';

        if ($uid > 0) {
            if ($password) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare('UPDATE users SET full_name=?, email=?, role=?, password=? WHERE id=?');
                $stmt->execute([$fullName, $email, $role, $hash, $uid]);
            } else {
                $stmt = $db->prepare('UPDATE users SET full_name=?, email=?, role=? WHERE id=?');
                $stmt->execute([$fullName, $email, $role, $uid]);
            }
            setFlash('success', 'User updated successfully.');
        }
    }

    if ($action === 'delete') {
        $uid = intval($_POST['user_id'] ?? 0);
        if ($uid > 0 && $uid !== $_SESSION['user_id']) {
            $stmt = $db->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$uid]);
            setFlash('success', 'User deleted.');
        } else {
            setFlash('error', 'Cannot delete your own account.');
        }
    }

    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$users = $db->query('SELECT * FROM users ORDER BY role, full_name')->fetchAll();

$pageTitle = 'User Management';
$breadcrumb = '<a href="' . BASE_URL . '/index.php">Dashboard</a> / User Management';
include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="page-title-group">
            <div class="page-icon">
                <i class="fas fa-users-cog"></i>
            </div>
            <div>
                <div class="page-title">User Management</div>
                <div class="page-subtitle">Manage HQC system users and access roles</div>
            </div>
        </div>
        <div class="page-actions">
            <button onclick="document.getElementById('createUserModal').style.display='flex'" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Add User
            </button>
        </div>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-users"></i></div>
            <div>
                <div class="card-title">System Users</div>
                <div class="card-subtitle"><?= count($users) ?> user(s)</div>
            </div>
        </div>
    </div>
    <div class="table-container" style="border: none; border-radius: 0;">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 34px; height: 34px; background: var(--primary-pale); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; color: var(--primary); font-weight: 600;">
                                <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                            </div>
                            <div style="font-weight: 500;"><?= sanitize($u['full_name']) ?></div>
                        </div>
                    </td>
                    <td style="font-family: monospace; font-size: 13px;"><?= sanitize($u['username']) ?></td>
                    <td><?= sanitize($u['email'] ?: '—') ?></td>
                    <td>
                        <?php
                        $roleBadge = ['admin' => 'badge-danger', 'auditor' => 'badge-info', 'staff' => 'badge-gray'];
                        ?>
                        <span class="badge <?= $roleBadge[$u['role']] ?? 'badge-gray' ?>">
                            <?= ucfirst($u['role']) ?>
                        </span>
                    </td>
                    <td style="font-size: 12px; color: var(--gray-500);"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <div class="table-actions">
                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($u)) ?>)" class="btn btn-sm btn-outline" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete user <?= sanitize($u['username']) ?>?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create User Modal -->
<div id="createUserModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div style="background:white; border-radius:16px; padding:32px; width:100%; max-width:480px; box-shadow: 0 25px 50px rgba(0,0,0,0.25);">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:24px;">
            <h3 style="font-family:'Playfair Display',serif; font-size:20px;">Add New User</h3>
            <button onclick="document.getElementById('createUserModal').style.display='none'" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--gray-500);">&times;</button>
        </div>
        <form method="POST" class="login-form">
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label class="form-label">Full Name <span class="required">*</span></label>
                <input type="text" name="full_name" class="form-control" required placeholder="Full name">
            </div>
            <div class="form-group">
                <label class="form-label">Username <span class="required">*</span></label>
                <input type="text" name="username" class="form-control" required placeholder="Username (no spaces)">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="Email address">
            </div>
            <div class="form-group">
                <label class="form-label">Role</label>
                <select name="role" class="form-control">
                    <option value="staff">Staff</option>
                    <option value="auditor">Auditor</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Password <span class="required">*</span></label>
                <input type="password" name="password" class="form-control" required placeholder="Password">
            </div>
            <div style="display:flex; gap:12px; margin-top:8px;">
                <button type="submit" class="btn btn-primary" style="flex:1;"><i class="fas fa-user-plus"></i> Create User</button>
                <button type="button" onclick="document.getElementById('createUserModal').style.display='none'" class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div style="background:white; border-radius:16px; padding:32px; width:100%; max-width:480px; box-shadow: 0 25px 50px rgba(0,0,0,0.25);">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:24px;">
            <h3 style="font-family:'Playfair Display',serif; font-size:20px;">Edit User</h3>
            <button onclick="document.getElementById('editUserModal').style.display='none'" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--gray-500);">&times;</button>
        </div>
        <form method="POST" class="login-form">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="user_id" id="editUserId">
            <div class="form-group">
                <label class="form-label">Full Name <span class="required">*</span></label>
                <input type="text" name="full_name" id="editFullName" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" id="editEmail" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Role</label>
                <select name="role" id="editRole" class="form-control">
                    <option value="staff">Staff</option>
                    <option value="auditor">Auditor</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">New Password (leave blank to keep current)</label>
                <input type="password" name="password" class="form-control" placeholder="New password (optional)">
            </div>
            <div style="display:flex; gap:12px; margin-top:8px;">
                <button type="submit" class="btn btn-primary" style="flex:1;"><i class="fas fa-save"></i> Save Changes</button>
                <button type="button" onclick="document.getElementById('editUserModal').style.display='none'" class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(user) {
    document.getElementById('editUserId').value = user.id;
    document.getElementById('editFullName').value = user.full_name;
    document.getElementById('editEmail').value = user.email || '';
    document.getElementById('editRole').value = user.role;
    document.getElementById('editUserModal').style.display = 'flex';
}
</script>

<?php include '../includes/footer.php'; ?>
