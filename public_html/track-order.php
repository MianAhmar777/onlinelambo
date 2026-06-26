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
        $db = DB::getInstance();
        $order = $db->query(
            "SELECT o.* FROM orders o
             LEFT JOIN users u ON u.id = o.user_id
             WHERE o.order_number = ?
             AND (o.guest_email = ? OR u.email = ?)
             LIMIT 1",
            [$order_number, $email, $email]
        )->fetch();
        
        if (!$order) {
            $error = 'Order not found. Please check your order number and email address.';
        } else {
            $order['items'] = $db->query(
                "SELECT oi.*, p.name as product_name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?",
                [$order['id']]
            )->fetchAll();
        }
    }
}

$pageTitle = 'Track Order';
include 'includes/header.php';
?>

<div style="max-width:760px;margin:60px auto;padding:0 20px">

<h1 style="font-family:'Rajdhani',sans-serif;font-size:36px;margin-bottom:8px">Track Your Order</h1>
<p style="color:var(--text-muted,#888);margin-bottom:40px">Enter your order number and email address to track your order status.</p>

<div style="background:var(--dark-2,#111);border:1px solid var(--border,#222);border-radius:8px;padding:32px;margin-bottom:32px">
    <form method="POST">
        <?= csrf_token() ?>
        <?php if ($error): ?>
        <div style="background:rgba(230,57,70,.1);border:1px solid rgba(230,57,70,.3);border-radius:6px;padding:14px;margin-bottom:20px;color:#e63946"><?= e($error) ?></div>
        <?php endif; ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px">
            <div>
                <label style="display:block;margin-bottom:6px;color:var(--text-muted,#888)">Order Number *</label>
                <input type="text" name="order_number" placeholder="e.g. OL-123456" required
                    style="width:100%;padding:12px;background:#1a1a1a;border:1px solid #333;border-radius:6px;color:#fff;font-size:15px"
                    value="<?= e($_POST['order_number'] ?? '') ?>">
            </div>
            <div>
                <label style="display:block;margin-bottom:6px;color:var(--text-muted,#888)">Email Address *</label>
                <input type="email" name="email" placeholder="your@email.com" required
                    style="width:100%;padding:12px;background:#1a1a1a;border:1px solid #333;border-radius:6px;color:#fff;font-size:15px"
                    value="<?= e($_POST['email'] ?? '') ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-gold" style="padding:12px 32px">Track Order</button>
    </form>
</div>

<?php if ($order): ?>

<!-- Order Status -->
<?php
$statuses = ['pending', 'processing', 'shipped', 'delivered'];
$current_idx = array_search($order['status'], $statuses);
if ($current_idx === false) $current_idx = -1;
$status_labels = [
    'pending'    => ['icon' => '📋', 'label' => 'Order Placed', 'desc' => 'Your order has been received'],
    'processing' => ['icon' => '⚙️', 'label' => 'Processing',   'desc' => 'We\'re preparing your order'],
    'shipped'    => ['icon' => '🚚', 'label' => 'Shipped',       'desc' => 'Your order is on the way'],
    'delivered'  => ['icon' => '✅', 'label' => 'Delivered',     'desc' => 'Order has been delivered'],
];
?>

<div style="background:var(--dark-2,#111);border:1px solid var(--border,#222);border-radius:8px;padding:32px;margin-bottom:20px">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:32px">
        <div>
            <h2 style="margin-bottom:4px">Order #<?= e($order['order_number']) ?></h2>
            <p style="color:var(--text-muted,#888)"><?= date('F j, Y', strtotime($order['created_at'])) ?></p>
        </div>
        <?php if ($order['status'] === 'cancelled' || $order['status'] === 'refunded'): ?>
        <span style="background:rgba(230,57,70,.15);color:#e63946;padding:6px 16px;border-radius:4px;font-weight:600"><?= ucfirst($order['status']) ?></span>
        <?php endif; ?>
    </div>
    
    <?php if (!in_array($order['status'], ['cancelled','refunded'])): ?>
    <!-- Progress Bar -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin-bottom:32px;position:relative">
        <!-- Progress Line -->
        <div style="position:absolute;top:24px;left:12.5%;right:12.5%;height:3px;background:var(--border,#222);z-index:0"></div>
        <div style="position:absolute;top:24px;left:12.5%;height:3px;background:var(--gold,#c9a227);z-index:1;width:<?= min(100, max(0, $current_idx / 3 * 100)) ?>%;transition:width .5s ease"></div>
        
        <?php foreach ($statuses as $i => $s): ?>
        <?php $done = $i <= $current_idx; ?>
        <div style="text-align:center;position:relative;z-index:2">
            <div style="width:48px;height:48px;border-radius:50%;background:<?= $done ? 'var(--gold,#c9a227)' : 'var(--dark-3,#1c1c1c)' ?>;border:2px solid <?= $done ? 'var(--gold,#c9a227)' : 'var(--border,#222)' ?>;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:20px">
                <?= $done ? '✓' : $status_labels[$s]['icon'] ?>
            </div>
            <div style="font-weight:600;font-size:13px;margin-bottom:4px;color:<?= $done ? 'var(--text,#e8e8e8)' : 'var(--text-muted,#888)' ?>"><?= $status_labels[$s]['label'] ?></div>
            <div style="font-size:12px;color:var(--text-muted,#888)"><?= $status_labels[$s]['desc'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- Order Items -->
    <h3 style="margin-bottom:16px">Items Ordered</h3>
    <?php foreach ($order['items'] as $item): ?>
    <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border,#222)">
        <span><?= e($item['product_name']) ?> <span style="color:var(--text-muted,#888)">× <?= $item['quantity'] ?></span></span>
        <span style="font-weight:600"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
    </div>
    <?php endforeach; ?>
    
    <div style="text-align:right;margin-top:16px">
        <div style="color:var(--text-muted,#888);margin-bottom:4px">Total: <strong style="color:var(--gold,#c9a227);font-size:20px"><?= formatPrice($order['total']) ?></strong></div>
        <div style="color:var(--text-muted,#888);font-size:13px">Payment: <?= ucwords(str_replace('_',' ',$order['payment_method'] ?? 'N/A')) ?> — <span style="color:<?= $order['payment_status'] === 'paid' ? '#2ec27e' : '#f5b400' ?>"><?= ucfirst($order['payment_status'] ?? 'pending') ?></span></div>
    </div>
</div>

<!-- Shipping Address -->
<div style="background:var(--dark-2,#111);border:1px solid var(--border,#222);border-radius:8px;padding:24px">
    <h3 style="margin-bottom:16px">Shipping Address</h3>
    <p><?= e($order['shipping_name']) ?></p>
    <p><?= e($order['shipping_address1']) ?></p>
    <?php if ($order['shipping_address2'] ?? ''): ?><p><?= e($order['shipping_address2']) ?></p><?php endif; ?>
    <p><?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_zip']) ?></p>
</div>

<?php endif; ?>

<div style="text-align:center;margin-top:40px;color:var(--text-muted,#888)">
    Need help? <a href="mailto:<?= e(getSetting('site_email', 'support@onlinelambo.com')) ?>" style="color:var(--gold,#c9a227)">Contact Support</a>
</div>

</div>

<?php include 'includes/footer.php'; ?>
