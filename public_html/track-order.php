<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

$order = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) die('Invalid CSRF token');
    $order_number = sanitize($_POST['order_number'] ?? '');
    $email = sanitize($_POST['email'] ?? '');

    if (empty($order_number) || empty($email)) {
        $error = 'Please enter both your order number and email address.';
    } else {
        $order = DB::fetch(
            "SELECT o.* FROM orders o
             LEFT JOIN users u ON u.id = o.user_id
             WHERE o.order_number = ?
             AND (o.guest_email = ? OR u.email = ?)
             LIMIT 1",
            [$order_number, $email, $email]
        );

        if (!$order) {
            $error = 'Order not found. Please check your order number and email address.';
        } else {
            $order['items'] = DB::fetchAll(
                "SELECT oi.*, p.name as product_name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?",
                [$order['id']]
            );
        }
    }
}

$statusClass = fn($s) => match($s) {
    'delivered'  => 'status-delivered',
    'shipped'    => 'status-shipped',
    'processing' => 'status-processing',
    'cancelled','refunded' => 'status-cancelled',
    default      => 'status-pending'
};

$pageTitle = 'Track Order — OnlineLambo';
include 'includes/header.php';
?>

<div class="shop-page-header">
  <div class="container">
    <div class="breadcrumb">
      <a href="/">Home</a><span class="sep">/</span>
      <span>Track Order</span>
    </div>
    <h1>Track Your Order</h1>
    <p>Enter your order number and email address to see its current status.</p>
  </div>
</div>

<section class="section-premium" style="padding-top:40px">
  <div class="container" style="max-width:760px">

    <div class="account-card">
      <form method="POST">
        <?= csrf_field() ?>
        <?php if ($error): ?>
          <div class="alert-error"><i class="ti ti-alert-circle"></i> <?= e($error) ?></div>
        <?php endif; ?>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Order Number</label>
            <input type="text" name="order_number" class="form-control" placeholder="e.g. LMB-123456-20260705" required value="<?= e($_POST['order_number'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="your@email.com" required value="<?= e($_POST['email'] ?? '') ?>">
          </div>
        </div>
        <button type="submit" class="btn-glow"><i class="ti ti-search"></i> Track Order</button>
      </form>
    </div>

    <?php if ($order):
      $statuses = ['pending', 'processing', 'shipped', 'delivered'];
      $current_idx = array_search($order['status'], $statuses);
      if ($current_idx === false) $current_idx = -1;
      $status_labels = [
          'pending'    => ['icon' => 'ti-clipboard-list', 'label' => 'Order Placed', 'desc' => 'Your order has been received'],
          'processing' => ['icon' => 'ti-settings',       'label' => 'Processing',   'desc' => "We're preparing your order"],
          'shipped'    => ['icon' => 'ti-truck',          'label' => 'Shipped',      'desc' => 'Your order is on the way'],
          'delivered'  => ['icon' => 'ti-circle-check',   'label' => 'Delivered',    'desc' => 'Order has been delivered'],
      ];
      $isCancelled = in_array($order['status'], ['cancelled', 'refunded']);
    ?>

    <div class="account-card" style="margin-top:20px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:6px">
        <div>
          <h2 style="margin-bottom:4px">Order #<?= e($order['order_number']) ?></h2>
          <p style="color:var(--text-3);font-size:13px"><?= date('F j, Y', strtotime($order['created_at'])) ?></p>
        </div>
        <span class="status-badge <?= $statusClass($order['status']) ?>"><?= ucfirst($order['status']) ?></span>
      </div>

      <?php if (!$isCancelled): ?>
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin:28px 0;position:relative">
        <div style="position:absolute;top:24px;left:12.5%;right:12.5%;height:3px;background:var(--border);z-index:0"></div>
        <div style="position:absolute;top:24px;left:12.5%;height:3px;background:var(--primary);z-index:1;width:<?= min(100, max(0, $current_idx / 3 * 100)) ?>%;transition:width .5s ease"></div>
        <?php foreach ($statuses as $i => $s): $done = $i <= $current_idx; ?>
          <div style="text-align:center;position:relative;z-index:2">
            <div style="width:48px;height:48px;border-radius:50%;background:<?= $done ? 'var(--primary)' : '#fff' ?>;border:2px solid <?= $done ? 'var(--primary)' : 'var(--border)' ?>;display:flex;align-items:center;justify-content:center;margin:0 auto 10px;font-size:19px;color:<?= $done ? '#fff' : 'var(--text-4)' ?>">
              <i class="ti <?= $done ? 'ti-check' : $status_labels[$s]['icon'] ?>"></i>
            </div>
            <div style="font-weight:700;font-size:13px;margin-bottom:2px;color:<?= $done ? 'var(--text)' : 'var(--text-4)' ?>"><?= $status_labels[$s]['label'] ?></div>
            <div style="font-size:11px;color:var(--text-3)"><?= $status_labels[$s]['desc'] ?></div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <h3 style="font-size:15px;margin:24px 0 12px">Items Ordered</h3>
      <?php foreach ($order['items'] as $item): ?>
        <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);font-size:14px">
          <span><?= e($item['product_name']) ?> <span style="color:var(--text-3)">× <?= $item['quantity'] ?></span></span>
          <span style="font-weight:700"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
        </div>
      <?php endforeach; ?>

      <div style="text-align:right;margin-top:16px">
        <div style="color:var(--text-3);margin-bottom:4px">Total: <strong style="color:var(--primary);font-size:18px;font-family:var(--font-display)"><?= formatPrice($order['total']) ?></strong></div>
        <div style="color:var(--text-3);font-size:13px">Payment: <?= ucwords(str_replace('_',' ',$order['payment_method'] ?? 'N/A')) ?> — <span style="color:<?= $order['payment_status'] === 'paid' ? 'var(--green)' : 'var(--amber)' ?>"><?= ucfirst($order['payment_status'] ?? 'pending') ?></span></div>
      </div>
    </div>

    <div class="account-card">
      <h3 style="font-size:15px;margin-bottom:12px">Shipping Address</h3>
      <p style="color:var(--text-2)"><?= e($order['shipping_name']) ?></p>
      <p style="color:var(--text-2)"><?= e($order['shipping_address1']) ?></p>
      <?php if ($order['shipping_address2'] ?? ''): ?><p style="color:var(--text-2)"><?= e($order['shipping_address2']) ?></p><?php endif; ?>
      <p style="color:var(--text-2)"><?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_zip']) ?></p>
    </div>
    <?php endif; ?>

    <p style="text-align:center;margin-top:32px;color:var(--text-3)">
      Need help? <a href="mailto:<?= e(getSetting('site_email', 'support@onlinelambo.com')) ?>" style="color:var(--primary);font-weight:600">Contact Support</a>
    </p>

  </div>
</section>

<?php include 'includes/footer.php'; ?>
