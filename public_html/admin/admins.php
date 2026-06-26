<?php
require_once '../includes/config.php';
require_once 'includes/admin-auth.php';
requireSuperAdmin(); // Only super admins can manage admin accounts

$db = DB::getInstance();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$errors = [];

// Delete (POST + CSRF only)
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    $current_id = $_SESSION['admin_id'];
    if ($id == $current_id) {
        $_SESSION['admin_flash'] = ['msg' => 'You cannot delete your own account.', 'type' => 'error'];
    } else {
        $db->query("DELETE FROM admins WHERE id = ?", [$id]);
        $_SESSION['admin_flash'] = ['msg' => 'Admin deleted.', 'type' => 'success'];
    }
    redirect('/admin/admins.php');
}

// Toggle active (POST + CSRF only)
if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    if ($id == $_SESSION['admin_id']) {
        $_SESSION['admin_flash'] = ['msg' => 'Cannot deactivate your own account.', 'type' => 'error'];
    } else {
        $db->query("UPDATE admins SET is_active = NOT is_active WHERE id = ?", [$id]);
    }
    redirect('/admin/admins.php');
}

// Handle form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) die('Invalid CSRF token');
    
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $role = sanitize($_POST['role'] ?? 'admin');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($name)) $errors[] = 'Name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!in_array($role, ['admin','superadmin'])) $errors[] = 'Invalid role.';
    
    if ($_POST['form_action'] === 'add') {
        if (empty($password)) $errors[] = 'Password is required.';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    } elseif (!empty($password)) {
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    }
    
    if (empty($errors)) {
        if ($_POST['form_action'] === 'add') {
            $existing = $db->query("SELECT id FROM admins WHERE email = ?", [$email])->fetch();
            if ($existing) { $errors[] = 'Email already in use.'; }
            else {
                $db->query("INSERT INTO admins (name, email, password, role, is_active) VALUES (?,?,?,?,?)",
                    [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $is_active]);
                $_SESSION['admin_flash'] = ['msg' => 'Admin account created.', 'type' => 'success'];
                redirect('/admin/admins.php');
            }
        } elseif ($_POST['form_action'] === 'edit' && $id) {
            $existing = $db->query("SELECT id FROM admins WHERE email = ? AND id != ?", [$email, $id])->fetch();
            if ($existing) { $errors[] = 'Email already in use by another admin.'; }
            else {
                if (!empty($password)) {
                    $db->query("UPDATE admins SET name=?, email=?, password=?, role=?, is_active=? WHERE id=?",
                        [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $is_active, $id]);
                } else {
                    $db->query("UPDATE admins SET name=?, email=?, role=?, is_active=? WHERE id=?",
                        [$name, $email, $role, $is_active, $id]);
                }
                $_SESSION['admin_flash'] = ['msg' => 'Admin updated.', 'type' => 'success'];
                redirect('/admin/admins.php');
            }
        }
    }
}

$editAdmin = null;
if ($action === 'edit' && $id) {
    $editAdmin = $db->query("SELECT * FROM admins WHERE id = ?", [$id])->fetch();
    if (!$editAdmin) redirect('/admin/admins.php');
}

$admins = $db->query("SELECT * FROM admins ORDER BY created_at DESC")->fetchAll();
$adminPageTitle = 'Admin Users';
include 'includes/admin-header.php';
?>
<div class="admin-topbar">
    <h1>🔐 Admin Users</h1>
    <div class="admin-topbar-right">
        <a href="admins.php?action=add" class="btn btn-gold">+ Add Admin</a>
    </div>
</div>
<div class="admin-content">

<?php if (!empty($errors)): ?>
    <div class="alert alert-error"><?= implode('<br>', array_map('e', $errors)) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card" style="max-width:560px">
    <h2 style="margin-bottom:20px"><?= $action === 'edit' ? 'Edit Admin' : 'Add Admin' ?></h2>
    <form method="POST">
        <?= csrf_token() ?>
        <input type="hidden" name="form_action" value="<?= e($action) ?>">
        
        <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="name" class="form-control" value="<?= e($editAdmin['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Email *</label>
            <input type="email" name="email" class="form-control" value="<?= e($editAdmin['email'] ?? '') ?>" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label"><?= $action === 'edit' ? 'New Password' : 'Password *' ?></label>
                <input type="password" name="password" class="form-control" <?= $action === 'add' ? 'required' : '' ?> minlength="8">
                <?php if ($action === 'edit'): ?>
                <small class="form-hint">Leave blank to keep current password</small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Role</label>
                <select name="role" class="form-control">
                    <option value="admin" <?= ($editAdmin['role'] ?? 'admin') === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="superadmin" <?= ($editAdmin['role'] ?? '') === 'superadmin' ? 'selected' : '' ?>>Super Admin</option>
                </select>
                <small class="form-hint">Super admins can manage other admins</small>
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <div style="display:flex;align-items:center;gap:10px;height:42px">
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" <?= (!isset($editAdmin) || $editAdmin['is_active']) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                    <span>Active</span>
                </div>
            </div>
        </div>
        <div style="display:flex;gap:10px;margin-top:8px">
            <button type="submit" class="btn btn-gold"><?= $action === 'edit' ? 'Update' : 'Create' ?> Admin</button>
            <a href="admins.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2 style="margin-bottom:16px">All Admins <span class="badge badge-blue"><?= count($admins) ?></span></h2>
    <table class="data-table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last Login</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($admins as $a): ?>
        <tr>
            <td>
                <strong><?= e($a['name']) ?></strong>
                <?php if ($a['id'] == $_SESSION['admin_id']): ?><span class="badge badge-blue" style="margin-left:6px">You</span><?php endif; ?>
            </td>
            <td style="color:var(--text-muted)"><?= e($a['email']) ?></td>
            <td><span class="badge <?= $a['role'] === 'superadmin' ? 'badge-yellow' : 'badge-blue' ?>"><?= $a['role'] === 'superadmin' ? 'Super Admin' : 'Admin' ?></span></td>
            <td style="color:var(--text-muted)"><?= $a['last_login'] ? date('M j, Y', strtotime($a['last_login'])) : 'Never' ?></td>
            <td>
                <?php if ($a['id'] != $_SESSION['admin_id']): ?>
                <form method="POST" action="admins.php?action=toggle" style="display:inline">
                    <?= csrf_token() ?>
                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                    <button type="submit" class="badge <?= $a['is_active'] ? 'badge-green' : 'badge-red' ?>" style="cursor:pointer;border:none;font:inherit">
                        <?= $a['is_active'] ? 'Active' : 'Inactive' ?>
                    </button>
                </form>
                <?php else: ?>
                <span class="badge badge-green">Active</span>
                <?php endif; ?>
            </td>
            <td>
                <div style="display:flex;gap:8px">
                    <a href="admins.php?action=edit&id=<?= $a['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                    <?php if ($a['id'] != $_SESSION['admin_id']): ?>
                    <form method="POST" action="admins.php?action=delete" style="display:inline" onsubmit="return confirm('Delete admin <?= addslashes(e($a['name'])) ?>?')">
                        <?= csrf_token() ?>
                        <input type="hidden" name="id" value="<?= $a['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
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
<?php include 'includes/admin-footer.php'; ?>
