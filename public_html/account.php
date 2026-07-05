<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

$db = DB::getInstance();
$user_id = $_SESSION['user_id'] ?? 0;
$tab = sanitize($_GET['tab'] ?? 'orders');
$errors = [];
$success = '';

$user = $db->query("SELECT id, first_name, last_name, email, phone, created_at FROM users WHERE id=?", [$user_id])->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) die('Invalid CSRF token');
    $firstName = sanitize($_POST['first_name'] ?? '');
    $lastName  = sanitize($_POST['last_name'] ?? '');
    $phone     = sanitize($_POST['phone'] ?? '');
    if (!$firstName || !$lastName) $errors[] = 'First and last name are required.';
    if (empty($errors)) {
        $db->query("UPDATE users SET first_name=?, last_name=?, phone=? WHERE id=?", [$firstName, $lastName, $phone, $user_id]);
        $_SESSION['user_name'] = trim($firstName . ' ' . $lastName);
        $success = 'Profile updated successfully.';
        $user = $db->query("SELECT id, first_name, last_name, email, phone, created_at FROM users WHERE id=?", [$user_id])->fetch();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) die('Invalid CSRF token');
    $current  = $_POST['current_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $user_data = $db->query("SELECT password FROM users WHERE id=?", [$user_id])->fetch();
    if (!password_verify($current, $user_data['password'])) $errors[] = 'Current password is incorrect.';
    elseif (strlen($new_pass) < 8) $errors[] = 'New password must be at least 8 characters.';
    elseif ($new_pass !== $confirm) $errors[] = 'Passwords do not match.';
    else {
        $db->query("UPDATE users SET password=? WHERE id=?", [password_hash($new_pass, PASSWORD_DEFAULT), $user_id]);
        $success = 'Password updated successfully.';
    }
    $tab = 'settings';
}

$orders = $db->query("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC", [$user_id])->fetchAll();
$wishlistCount = getWishlistCount($user_id);
$wishlistProducts = $tab === 'wishlist' ? getWishlistProducts($user_id) : [];

$view_order = null;
if (isset($_GET['order_id'])) {
    $oid = (int)$_GET['order_id'];
    $view_order = $db->query("SELECT * FROM orders WHERE id=? AND user_id=?", [$oid, $user_id])->fetch();
    if ($view_order) {
        $view_order['items'] = $db->query("SELECT oi.*, p.name as product_name FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?", [$oid])->fetchAll();
    }
}

$initials = strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? '', 0, 1));
$fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));

$statusClass = fn($s) => match($s) {
    'delivered'  => 'status-delivered',
    'shipped'    => 'status-shipped',
    'processing' => 'status-processing',
    'cancelled','refunded' => 'status-cancelled',
    default      => 'status-pending'
};

$pageTitle = 'My Account — OnlineLambo';
include 'includes/header.php';
?>

<section class="account-page">
<div class="container">
  <div class="account-layout">

    <!-- SIDEBAR -->
    <div>
      <div class="account-sidebar-card">
        <div class="account-avatar"><?= e($initials) ?></div>
        <div class="account-name"><?= e($fullName) ?></div>
        <div class="account-email"><?= e($user['email']) ?></div>
        <div style="margin-top:12px;font-size:11px;color:var(--text-3)">
          Member since <?= date('M Y', strtotime($user['created_at'])) ?>
        </div>
      </div>

      <nav class="account-nav" aria-label="Account navigation">
        <a href="account.php?tab=orders" class="account-nav-link <?= $tab==='orders'?'active':'' ?>">
          <i class="ti ti-package"></i> My Orders
          <?php if (count($orders)): ?>
            <span style="margin-left:auto;background:var(--primary-light);color:var(--primary);padding:2px 8px;border-radius:99px;font-size:11px;font-weight:700"><?= count($orders) ?></span>
          <?php endif; ?>
        </a>
        <a href="account.php?tab=wishlist" class="account-nav-link <?= $tab==='wishlist'?'active':'' ?>">
          <i class="ti ti-heart"></i> My Wishlist
          <?php if ($wishlistCount): ?>
            <span style="margin-left:auto;background:var(--primary-light);color:var(--primary);padding:2px 8px;border-radius:99px;font-size:11px;font-weight:700"><?= $wishlistCount ?></span>
          <?php endif; ?>
        </a>
        <a href="account.php?tab=settings" class="account-nav-link <?= $tab==='settings'?'active':'' ?>">
          <i class="ti ti-settings"></i> Account Settings
        </a>
        <a href="/track-order.php" class="account-nav-link">
          <i class="ti ti-truck"></i> Track Order
        </a>
        <a href="logout.php" class="account-nav-link danger">
          <i class="ti ti-logout"></i> Sign Out
        </a>
      </nav>
    </div>

    <!-- CONTENT -->
    <div>
      <?php if ($errors): ?>
        <div class="alert-error" style="margin-bottom:20px">
          <i class="ti ti-alert-circle"></i>
          <?= implode('<br>', array_map('e', $errors)) ?>
        </div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert-success">
          <i class="ti ti-circle-check"></i> <?= e($success) ?>
        </div>
      <?php endif; ?>

      <?php if ($tab === 'orders'): ?>

        <?php if ($view_order): ?>
          <!-- SINGLE ORDER -->
          <div class="account-card">
            <a href="account.php?tab=orders" style="display:inline-flex;align-items:center;gap:6px;color:var(--text-3);font-size:13px;margin-bottom:20px;text-decoration:none">
              <i class="ti ti-arrow-left"></i> Back to orders
            </a>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:6px">
              <h2 style="margin-bottom:0">Order #<?= e($view_order['order_number']) ?></h2>
              <span class="status-badge <?= $statusClass($view_order['status']) ?>"><?= ucfirst($view_order['status']) ?></span>
            </div>
            <p style="color:var(--text-3);font-size:13px;margin-bottom:24px"><?= date('F j, Y \a\t g:ia', strtotime($view_order['created_at'])) ?></p>

            <table style="width:100%;border-collapse:collapse">
              <thead>
                <tr style="border-bottom:2px solid var(--border)">
                  <th style="text-align:left;padding:8px 0;color:var(--text-3);font-size:11px;text-transform:uppercase;letter-spacing:.07em;font-weight:700">Product</th>
                  <th style="text-align:right;padding:8px 0;color:var(--text-3);font-size:11px;text-transform:uppercase;letter-spacing:.07em;font-weight:700">Price</th>
                  <th style="text-align:right;padding:8px 0;color:var(--text-3);font-size:11px;text-transform:uppercase;letter-spacing:.07em;font-weight:700">Qty</th>
                  <th style="text-align:right;padding:8px 0;color:var(--text-3);font-size:11px;text-transform:uppercase;letter-spacing:.07em;font-weight:700">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($view_order['items'] as $item): ?>
                  <tr style="border-bottom:1px solid var(--border)">
                    <td style="padding:12px 0;color:var(--text);font-size:14px"><?= e($item['product_name']) ?></td>
                    <td style="text-align:right;padding:12px 0;color:var(--text-2);font-size:14px"><?= formatPrice($item['price']) ?></td>
                    <td style="text-align:right;padding:12px 0;color:var(--text-2);font-size:14px"><?= $item['quantity'] ?></td>
                    <td style="text-align:right;padding:12px 0;font-weight:700;color:var(--text);font-size:14px"><?= formatPrice($item['price'] * $item['quantity']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>

            <div style="margin-top:20px;border-top:1px solid var(--border);padding-top:16px;max-width:280px;margin-left:auto">
              <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:var(--text-3)"><span>Subtotal</span><span><?= formatPrice($view_order['subtotal'] ?? $view_order['total']) ?></span></div>
              <?php if (($view_order['discount'] ?? 0) > 0): ?>
                <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:var(--green)"><span>Discount</span><span>-<?= formatPrice($view_order['discount']) ?></span></div>
              <?php endif; ?>
              <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:var(--text-3)"><span>Shipping</span><span><?= ($view_order['shipping'] ?? 0) > 0 ? formatPrice($view_order['shipping']) : 'Free' ?></span></div>
              <?php if (($view_order['tax'] ?? 0) > 0): ?>
                <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:var(--text-3)"><span>Tax</span><span><?= formatPrice($view_order['tax']) ?></span></div>
              <?php endif; ?>
              <div style="display:flex;justify-content:space-between;padding:12px 0 0;border-top:2px solid var(--border);margin-top:6px">
                <span style="font-size:16px;font-weight:700;color:var(--text)">Total</span>
                <span style="font-size:20px;font-weight:800;color:var(--primary);font-family:var(--font-display)"><?= formatPrice($view_order['total']) ?></span>
              </div>
            </div>
          </div>

        <?php else: ?>
          <!-- ORDERS LIST -->
          <div class="account-card">
            <h1>My Orders</h1>
            <?php if (empty($orders)): ?>
              <div class="order-empty">
                <i class="ti ti-package"></i>
                <h3>No orders yet</h3>
                <p>You haven't placed any orders yet.</p>
                <a href="shop.php" class="btn-glow" style="font-size:14px;padding:12px 28px"><i class="ti ti-shopping-bag"></i> Start Shopping</a>
              </div>
            <?php else: ?>
              <?php foreach ($orders as $o): ?>
                <div class="order-row">
                  <div>
                    <div class="order-num">#<?= e($o['order_number']) ?></div>
                    <div class="order-date"><?= date('M j, Y', strtotime($o['created_at'])) ?></div>
                  </div>
                  <div class="order-total"><?= formatPrice($o['total']) ?></div>
                  <span class="status-badge <?= $statusClass($o['status']) ?>"><?= ucfirst($o['status']) ?></span>
                  <a href="account.php?tab=orders&order_id=<?= $o['id'] ?>" class="btn-glass" style="padding:8px 18px;font-size:13px">
                    <i class="ti ti-eye"></i> View
                  </a>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>

      <?php elseif ($tab === 'wishlist'): ?>

        <div class="account-card">
          <h1>My Wishlist</h1>
          <?php if (empty($wishlistProducts)): ?>
            <div class="order-empty">
              <i class="ti ti-heart"></i>
              <h3>Your wishlist is empty</h3>
              <p>Tap the heart on any product to save it here.</p>
              <a href="shop.php" class="btn-glow" style="font-size:14px;padding:12px 28px"><i class="ti ti-shopping-bag"></i> Browse Products</a>
            </div>
          <?php else: ?>
            <div class="product-grid">
              <?php foreach ($wishlistProducts as $p): ?>
                <?php include 'includes/product-card.php'; ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

      <?php elseif ($tab === 'settings'): ?>

        <!-- PROFILE -->
        <div class="account-card">
          <h2><i class="ti ti-user" style="color:var(--primary)"></i> Personal Information</h2>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_value() ?>">
            <input type="hidden" name="update_profile" value="1">
            <div class="settings-grid">
              <div class="form-group">
                <label>First Name</label>
                <input type="text" name="first_name" value="<?= e($user['first_name'] ?? '') ?>" required>
              </div>
              <div class="form-group">
                <label>Last Name</label>
                <input type="text" name="last_name" value="<?= e($user['last_name'] ?? '') ?>" required>
              </div>
            </div>
            <div class="settings-grid">
              <div class="form-group">
                <label>Phone</label>
                <input type="tel" name="phone" value="<?= e($user['phone'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label>Email <span style="color:var(--text-4);font-weight:400;text-transform:none">(read only)</span></label>
                <input type="email" value="<?= e($user['email']) ?>" disabled>
              </div>
            </div>
            <button type="submit" class="btn-glow" style="font-size:14px;padding:12px 28px">
              <i class="ti ti-check"></i> Save Changes
            </button>
          </form>
        </div>

        <!-- PASSWORD -->
        <div class="account-card">
          <h2><i class="ti ti-lock" style="color:var(--primary)"></i> Change Password</h2>
          <form method="POST" style="max-width:480px">
            <input type="hidden" name="csrf_token" value="<?= csrf_value() ?>">
            <input type="hidden" name="change_password" value="1">
            <div class="form-group">
              <label>Current Password</label>
              <input type="password" name="current_password" required>
            </div>
            <div class="settings-grid">
              <div class="form-group">
                <label>New Password (min 8 chars)</label>
                <input type="password" name="new_password" minlength="8" required>
              </div>
              <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>
              </div>
            </div>
            <button type="submit" class="btn-glow" style="font-size:14px;padding:12px 28px">
              <i class="ti ti-lock-check"></i> Update Password
            </button>
          </form>
        </div>

      <?php endif; ?>
    </div>
  </div>
</div>
</section>

<?php include 'includes/footer.php'; ?>
