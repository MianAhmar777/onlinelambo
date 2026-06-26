<?php
require_once '../includes/config.php';
require_once 'includes/admin-auth.php';
requireAdmin();

$db = DB::getInstance();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$errors = [];

// Handle delete (POST + CSRF only)
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    $db->query("DELETE FROM coupons WHERE id = ?", [$id]);
    $_SESSION['admin_flash'] = ['msg' => 'Coupon deleted.', 'type' => 'success'];
    redirect('/admin/coupons.php');
}

// Toggle active (POST + CSRF only)
if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    $db->query("UPDATE coupons SET is_active = NOT is_active WHERE id = ?", [$id]);
    redirect('/admin/coupons.php');
}

// Handle form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) die('Invalid CSRF token');
    
    $code = strtoupper(sanitize($_POST['code'] ?? ''));
    $type = sanitize($_POST['type'] ?? 'percent');
    $value = (float)($_POST['value'] ?? 0);
    $min_order = (float)($_POST['min_order'] ?? 0);
    $max_uses = (int)($_POST['max_uses'] ?? 0);
    $expires_at = sanitize($_POST['expires_at'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($code)) $errors[] = 'Coupon code is required.';
    if ($value <= 0) $errors[] = 'Value must be greater than 0.';
    if (!in_array($type, ['percent','fixed'])) $errors[] = 'Invalid type.';
    if ($type === 'percent' && $value > 100) $errors[] = 'Percentage cannot exceed 100.';
    
    if (empty($errors)) {
        $expires = $expires_at ? $expires_at . ' 23:59:59' : null;
        
        if ($_POST['form_action'] === 'add') {
            $existing = $db->query("SELECT id FROM coupons WHERE code = ?", [$code])->fetch();
            if ($existing) { $errors[] = 'Coupon code already exists.'; }
            else {
                $db->query(
                    "INSERT INTO coupons (code, type, value, min_order, max_uses, expires_at, is_active) VALUES (?,?,?,?,?,?,?)",
                    [$code, $type, $value, $min_order, $max_uses ?: null, $expires, $is_active]
                );
                $_SESSION['admin_flash'] = ['msg' => 'Coupon created.', 'type' => 'success'];
                redirect('/admin/coupons.php');
            }
        } elseif ($_POST['form_action'] === 'edit' && $id) {
            $existing = $db->query("SELECT id FROM coupons WHERE code = ? AND id != ?", [$code, $id])->fetch();
            if ($existing) { $errors[] = 'Coupon code already exists.'; }
            else {
                $db->query(
                    "UPDATE coupons SET code=?, type=?, value=?, min_order=?, max_uses=?, expires_at=?, is_active=? WHERE id=?",
                    [$code, $type, $value, $min_order, $max_uses ?: null, $expires, $is_active, $id]
                );
                $_SESSION['admin_flash'] = ['msg' => 'Coupon updated.', 'type' => 'success'];
                redirect('/admin/coupons.php');
            }
        }
    }
}

$editCoupon = null;
if ($action === 'edit' && $id) {
    $editCoupon = $db->query("SELECT * FROM coupons WHERE id = ?", [$id])->fetch();
    if (!$editCoupon) redirect('/admin/coupons.php');
}

$coupons = $db->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
$adminPageTitle = 'Coupons';
include 'includes/admin-header.php';
?>
<div class="admin-topbar">
    <h1>🎟 Coupons</h1>
    <div class="admin-topbar-right">
        <a href="coupons.php?action=add" class="btn btn-gold">+ New Coupon</a>
    </div>
</div>
<div class="admin-content">

<?php if (!empty($errors)): ?>
    <div class="alert alert-error"><?= implode('<br>', array_map('e', $errors)) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card" style="max-width:600px">
    <h2 style="margin-bottom:20px"><?= $action === 'edit' ? 'Edit Coupon' : 'Create Coupon' ?></h2>
    <form method="POST">
        <?= csrf_token() ?>
        <input type="hidden" name="form_action" value="<?= e($action) ?>">
        
        <div class="form-group">
            <label class="form-label">Coupon Code *</label>
            <input type="text" name="code" class="form-control" value="<?= e($editCoupon['code'] ?? '') ?>" placeholder="e.g. SAVE20" style="text-transform:uppercase" required>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Discount Type *</label>
                <select name="type" class="form-control" id="couponType" onchange="updateValueLabel()">
                    <option value="percent" <?= ($editCoupon['type'] ?? 'percent') === 'percent' ? 'selected' : '' ?>>Percentage (%)</option>
                    <option value="fixed" <?= ($editCoupon['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed Amount ($)</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" id="valueLabel">Value *</label>
                <input type="number" name="value" class="form-control" value="<?= e($editCoupon['value'] ?? '') ?>" step="0.01" min="0.01" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Minimum Order ($)</label>
                <input type="number" name="min_order" class="form-control" value="<?= e($editCoupon['min_order'] ?? '0') ?>" step="0.01" min="0">
                <small class="form-hint">0 = no minimum</small>
            </div>
            <div class="form-group">
                <label class="form-label">Max Uses</label>
                <input type="number" name="max_uses" class="form-control" value="<?= e($editCoupon['max_uses'] ?? '') ?>" min="0" placeholder="Unlimited">
                <small class="form-hint">Leave empty for unlimited</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Expires On</label>
                <input type="date" name="expires_at" class="form-control" value="<?= $editCoupon['expires_at'] ? date('Y-m-d', strtotime($editCoupon['expires_at'])) : '' ?>">
                <small class="form-hint">Leave empty for no expiry</small>
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <div style="display:flex;align-items:center;gap:10px;height:42px">
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" <?= (!isset($editCoupon) || $editCoupon['is_active']) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                    <span>Active</span>
                </div>
            </div>
        </div>
        
        <div style="display:flex;gap:10px;margin-top:8px">
            <button type="submit" class="btn btn-gold"><?= $action === 'edit' ? 'Update' : 'Create' ?> Coupon</button>
            <a href="coupons.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>
<script>
function updateValueLabel() {
    const type = document.getElementById('couponType').value;
    document.getElementById('valueLabel').textContent = type === 'percent' ? 'Percentage (%)' : 'Amount ($)';
}
updateValueLabel();
</script>
<?php endif; ?>

<div class="card">
    <h2 style="margin-bottom:16px">All Coupons <span class="badge badge-blue"><?= count($coupons) ?></span></h2>
    <?php if (empty($coupons)): ?>
        <p style="color:var(--text-muted);text-align:center;padding:40px">No coupons yet. <a href="coupons.php?action=add">Create one.</a></p>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Uses</th><th>Expires</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($coupons as $c): ?>
        <?php
            $expired = $c['expires_at'] && strtotime($c['expires_at']) < time();
            $maxed = $c['max_uses'] && $c['used_count'] >= $c['max_uses'];
        ?>
        <tr>
            <td><strong style="font-family:monospace;letter-spacing:.05em"><?= e($c['code']) ?></strong></td>
            <td><?= ucfirst($c['type']) ?></td>
            <td style="color:var(--gold);font-weight:600">
                <?= $c['type'] === 'percent' ? $c['value'].'%' : formatPrice($c['value']) ?>
            </td>
            <td><?= $c['min_order'] > 0 ? formatPrice($c['min_order']) : '—' ?></td>
            <td>
                <?= $c['used_count'] ?>
                <?= $c['max_uses'] ? ' / ' . $c['max_uses'] : ' / ∞' ?>
            </td>
            <td style="color:<?= $expired ? 'var(--red)' : 'var(--text-muted)' ?>">
                <?= $c['expires_at'] ? date('M j, Y', strtotime($c['expires_at'])) : '—' ?>
                <?= $expired ? ' <span style="color:var(--red)">(Expired)</span>' : '' ?>
            </td>
            <td>
                <form method="POST" action="coupons.php?action=toggle" style="display:inline">
                    <?= csrf_token() ?>
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit" class="badge <?= $c['is_active'] && !$expired && !$maxed ? 'badge-green' : 'badge-red' ?>" style="cursor:pointer;border:none;font:inherit">
                        <?= $c['is_active'] && !$expired && !$maxed ? 'Active' : 'Inactive' ?>
                    </button>
                </form>
            </td>
            <td>
                <div style="display:flex;gap:8px">
                    <a href="coupons.php?action=edit&id=<?= $c['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                    <form method="POST" action="coupons.php?action=delete" style="display:inline" onsubmit="return confirm('Delete coupon <?= e($c['code']) ?>?')">
                        <?= csrf_token() ?>
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
</div>
<?php include 'includes/admin-footer.php'; ?>
