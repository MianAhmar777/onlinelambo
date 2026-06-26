<?php
require_once '../includes/config.php';
require_once 'includes/admin-auth.php';
requireAdmin();

$db = DB::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) die('Invalid CSRF token');
    
    $settings = [
        'site_name'        => sanitize($_POST['site_name'] ?? ''),
        'site_email'       => sanitize($_POST['site_email'] ?? ''),
        'site_phone'       => sanitize($_POST['site_phone'] ?? ''),
        'site_address'     => sanitize($_POST['site_address'] ?? ''),
        'tax_rate'         => (float)($_POST['tax_rate'] ?? 8.25),
        'shipping_rate'    => (float)($_POST['shipping_rate'] ?? 7.99),
        'free_shipping_threshold' => (float)($_POST['free_shipping_threshold'] ?? 50),
        'currency_symbol'  => sanitize($_POST['currency_symbol'] ?? '$'),
        'age_gate_enabled' => isset($_POST['age_gate_enabled']) ? '1' : '0',
        'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
        'meta_description' => sanitize($_POST['meta_description'] ?? ''),
        'footer_text'      => sanitize($_POST['footer_text'] ?? ''),
        'cashapp_handle'   => sanitize($_POST['cashapp_handle'] ?? ''),
        'zelle_handle'     => sanitize($_POST['zelle_handle'] ?? ''),
        'bank_info'        => sanitize($_POST['bank_info'] ?? ''),
    ];
    
    foreach ($settings as $key => $value) {
        $exists = $db->query("SELECT id FROM settings WHERE setting_key = ?", [$key])->fetch();
        if ($exists) {
            $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
        } else {
            $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?,?)", [$key, $value]);
        }
    }
    
    $_SESSION['admin_flash'] = ['msg' => 'Settings saved successfully.', 'type' => 'success'];
    redirect('/admin/settings.php');
}

// Load all settings
$all_settings = [];
foreach ($db->query("SELECT setting_key, setting_value FROM settings")->fetchAll() as $row) {
    $all_settings[$row['setting_key']] = $row['setting_value'];
}
function setting($key, $default = '') {
    global $all_settings;
    return $all_settings[$key] ?? $default;
}

$adminPageTitle = 'Settings';
include 'includes/admin-header.php';
?>
<div class="admin-topbar">
    <h1>⚙️ Site Settings</h1>
</div>
<div class="admin-content">
<form method="POST">
    <?= csrf_token() ?>
    
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
    <!-- General -->
    <div class="card">
        <h2 style="margin-bottom:20px">General</h2>
        
        <div class="form-group">
            <label class="form-label">Site Name</label>
            <input type="text" name="site_name" class="form-control" value="<?= e(setting('site_name', 'OnlineLambo')) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Contact Email</label>
            <input type="email" name="site_email" class="form-control" value="<?= e(setting('site_email')) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="text" name="site_phone" class="form-control" value="<?= e(setting('site_phone')) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Business Address</label>
            <textarea name="site_address" class="form-control" rows="2"><?= e(setting('site_address')) ?></textarea>
        </div>
        <div class="form-group">
            <label class="form-label">Meta Description (SEO)</label>
            <textarea name="meta_description" class="form-control" rows="2" placeholder="Brief site description for search engines…"><?= e(setting('meta_description')) ?></textarea>
        </div>
        <div class="form-group">
            <label class="form-label">Footer Text</label>
            <input type="text" name="footer_text" class="form-control" value="<?= e(setting('footer_text')) ?>" placeholder="e.g. © 2025 OnlineLambo. All rights reserved.">
        </div>
    </div>
    
    <!-- Pricing & Shipping -->
    <div>
        <div class="card" style="margin-bottom:20px">
            <h2 style="margin-bottom:20px">Pricing & Shipping</h2>
            <div class="form-group">
                <label class="form-label">Currency Symbol</label>
                <input type="text" name="currency_symbol" class="form-control" value="<?= e(setting('currency_symbol', '$')) ?>" style="max-width:80px">
            </div>
            <div class="form-group">
                <label class="form-label">Tax Rate (%)</label>
                <input type="number" name="tax_rate" class="form-control" value="<?= e(setting('tax_rate', '8.25')) ?>" step="0.01" min="0" max="30">
                <small class="form-hint">Texas default: 8.25%</small>
            </div>
            <div class="form-group">
                <label class="form-label">Flat Shipping Rate ($)</label>
                <input type="number" name="shipping_rate" class="form-control" value="<?= e(setting('shipping_rate', '7.99')) ?>" step="0.01" min="0">
            </div>
            <div class="form-group">
                <label class="form-label">Free Shipping Threshold ($)</label>
                <input type="number" name="free_shipping_threshold" class="form-control" value="<?= e(setting('free_shipping_threshold', '50')) ?>" step="0.01" min="0">
                <small class="form-hint">Orders above this get free shipping. Set to 0 to disable.</small>
            </div>
        </div>
        
        <!-- Payment Info -->
        <div class="card" style="margin-bottom:20px">
            <h2 style="margin-bottom:20px">Payment Info</h2>
            <div class="form-group">
                <label class="form-label">CashApp Handle</label>
                <input type="text" name="cashapp_handle" class="form-control" value="<?= e(setting('cashapp_handle')) ?>" placeholder="$YourHandle">
            </div>
            <div class="form-group">
                <label class="form-label">Zelle (Email/Phone)</label>
                <input type="text" name="zelle_handle" class="form-control" value="<?= e(setting('zelle_handle')) ?>" placeholder="email@example.com or 555-000-0000">
            </div>
            <div class="form-group">
                <label class="form-label">Bank Transfer Info</label>
                <textarea name="bank_info" class="form-control" rows="3" placeholder="Bank name, routing/account numbers…"><?= e(setting('bank_info')) ?></textarea>
            </div>
        </div>
        
        <!-- Toggles -->
        <div class="card">
            <h2 style="margin-bottom:20px">Site Options</h2>
            <div style="display:flex;flex-direction:column;gap:16px">
                <label style="display:flex;align-items:center;justify-content:space-between;cursor:pointer">
                    <div>
                        <div style="font-weight:600">Age Gate</div>
                        <div style="color:var(--text-muted);font-size:13px">Require visitors to confirm they are 21+</div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="age_gate_enabled" <?= setting('age_gate_enabled', '1') ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </label>
                <label style="display:flex;align-items:center;justify-content:space-between;cursor:pointer">
                    <div>
                        <div style="font-weight:600">Maintenance Mode</div>
                        <div style="color:var(--text-muted);font-size:13px">Show maintenance page to non-admins</div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="maintenance_mode" <?= setting('maintenance_mode', '0') ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </label>
            </div>
        </div>
    </div>
    </div>
    
    <div style="margin-top:20px">
        <button type="submit" class="btn btn-gold" style="padding:12px 32px;font-size:15px">💾 Save Settings</button>
    </div>
</form>
</div>
<?php include 'includes/admin-footer.php'; ?>
