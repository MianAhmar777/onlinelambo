<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

$orderNum = sanitize($_GET['order'] ?? '');
$order = $orderNum ? DB::fetch("SELECT * FROM orders WHERE order_number = ?", [$orderNum]) : null;
// Only the order's owner may view it here — without this, anyone who knows
// or guesses an order number could see a stranger's name, address, phone,
// items, and payment method.
if (!$order || (int)($order['user_id'] ?? 0) !== (int)($_SESSION['user_id'] ?? 0)) {
    redirect(SITE_URL);
}
$items = DB::fetchAll("SELECT * FROM order_items WHERE order_id = ?", [$order['id']]);
$pageTitle = 'Order Confirmed – OnlineLambo';
include 'includes/header.php';
?>
<section class="success-page">
  <div class="success-card">
    <div class="success-icon">
      <i class="ti ti-circle-check" style="color:var(--green)"></i>
    </div>
    <h1>Order Confirmed!</h1>
    <p>Thank you! Your order has been placed successfully.</p>
    <div class="success-order-num"><?= e($order['order_number']) ?></div>

    <div style="background:var(--bg-2);border:1px solid var(--border);border-radius:var(--radius);padding:20px;text-align:left;margin-bottom:24px">
      <?php foreach ($items as $item): ?>
        <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);font-size:14px">
          <span><?= e($item['product_name']) ?> × <?= $item['quantity'] ?></span>
          <span><?= formatPrice($item['total']) ?></span>
        </div>
      <?php endforeach; ?>
      <div style="display:flex;justify-content:space-between;padding:14px 0 0;font-family:var(--font-display);font-size:20px;font-weight:700;color:var(--primary)">
        <span>Total</span><span><?= formatPrice($order['total']) ?></span>
      </div>
    </div>

    <p style="font-size:13px;color:var(--text-3);margin-bottom:24px">
      Shipping to: <?= e($order['shipping_name']) ?>, <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_zip']) ?><br>
      Payment: <?= strtoupper(e($order['payment_method'])) ?> | Status: <span class="status-badge status-<?= e($order['status']) ?>"><?= ucfirst(e($order['status'])) ?></span>
    </p>

    <a href="shop.php" class="btn-primary">Continue Shopping →</a>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
