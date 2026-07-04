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
<section class="section" style="text-align:center;padding:80px 0">
  <div class="container" style="max-width:600px;margin:0 auto">
    <div style="width:80px;height:80px;background:rgba(34,197,94,0.15);border-radius:24px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;border:1px solid rgba(34,197,94,0.3)">
      <i class="ti ti-circle-check" style="font-size:40px;color:var(--green)"></i>
    </div>
    <h1 style="color:var(--green);margin-bottom:12px">Order Confirmed!</h1>
    <p style="color:var(--text-muted);margin-bottom:24px">Thank you! Your order <strong style="color:var(--gold)"><?= e($order['order_number']) ?></strong> has been placed successfully.</p>
    <div style="background:var(--dark-3);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;text-align:left;margin-bottom:24px">
      <h3 style="margin-bottom:16px">Order Details</h3>
      <?php foreach ($items as $item): ?>
        <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);font-size:14px">
          <span><?= e($item['product_name']) ?> × <?= $item['quantity'] ?></span>
          <span><?= formatPrice($item['total']) ?></span>
        </div>
      <?php endforeach; ?>
      <div style="display:flex;justify-content:space-between;padding:14px 0;font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;color:var(--gold)">
        <span>Total</span><span><?= formatPrice($order['total']) ?></span>
      </div>
      <p style="font-size:13px;color:var(--text-muted)">
        Shipping to: <?= e($order['shipping_name']) ?>, <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_zip']) ?><br>
        Payment: <?= strtoupper(e($order['payment_method'])) ?> | Status: <span class="order-badge status-<?= e($order['status']) ?>"><?= ucfirst(e($order['status'])) ?></span>
      </p>
    </div>
    <a href="shop.php" class="btn-primary">Continue Shopping →</a>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
