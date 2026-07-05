<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

// Handle AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    if (!csrf_verify()) {
        echo json_encode(['success' => false, 'message' => 'Security error']);
        exit;
    }

    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $success = addToCart($productId, $qty);
        echo json_encode([
            'success' => $success,
            'cart_count' => getCartCount(),
            'message' => $success ? 'Added!' : 'Could not add to cart'
        ]);
        exit;
    }

    if ($action === 'update') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(0, (int)($_POST['qty'] ?? 0));
        $key = 'p_' . $productId;
        if ($qty === 0) {
            unset($_SESSION['cart'][$key]);
        } elseif (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['qty'] = min($qty, $_SESSION['cart'][$key]['max_qty']);
        }
        echo json_encode(['success' => true, 'cart_count' => getCartCount()]);
        exit;
    }

    if ($action === 'remove') {
        $productId = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart']['p_' . $productId]);
        echo json_encode(['success' => true, 'cart_count' => getCartCount()]);
        exit;
    }

    if ($action === 'coupon') {
        $code = strtoupper(sanitize($_POST['code'] ?? ''));
        $coupon = DB::fetch("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) AND used_count < max_uses", [$code]);
        if (!$coupon) {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code']);
            exit;
        }
        $cartTotal = getCartTotal();
        if ($cartTotal < $coupon['min_order']) {
            echo json_encode(['success' => false, 'message' => 'Minimum order of ' . formatPrice($coupon['min_order']) . ' required']);
            exit;
        }
        $_SESSION['coupon'] = $coupon;
        $disc = $coupon['type'] === 'percent'
            ? formatPrice($cartTotal * $coupon['value'] / 100)
            : formatPrice($coupon['value']);
        echo json_encode(['success' => true, 'discount' => "Saving $disc!"]);
        exit;
    }

    if ($action === 'remove_coupon') {
        unset($_SESSION['coupon']);
        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);
    exit;
}

// Cart page display
$pageTitle = 'Shopping Cart – OnlineLambo';
$cart = getCart();
$subtotal = getCartTotal();

$discount = 0;
$coupon = $_SESSION['coupon'] ?? null;
if ($coupon) {
    $discount = $coupon['type'] === 'percent'
        ? $subtotal * $coupon['value'] / 100
        : min((float)$coupon['value'], $subtotal);
}

$freeShippingThreshold = (float)getSetting('shipping_free_threshold', '50');
$shippingRate = (float)getSetting('shipping_flat_rate', '7.99');
$shipping = ($subtotal - $discount) >= $freeShippingThreshold ? 0 : $shippingRate;
$taxRate = (float)getSetting('tax_rate', '8.25') / 100;
$tax = ($subtotal - $discount + $shipping) * $taxRate;
$total = $subtotal - $discount + $shipping + $tax;

$toFreeShipping = max(0, $freeShippingThreshold - ($subtotal - $discount));
$freeShipPct = min(100, round(($subtotal - $discount) / $freeShippingThreshold * 100));

include 'includes/header.php';
?>

<section class="cart-page">
  <div class="container">

    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>">Home</a>
      <span class="sep">›</span>
      <span>Shopping Cart</span>
    </div>

    <?= csrf_field() ?>

    <?php if (empty($cart)): ?>

      <div class="empty-cart animate-fade-up">
        <div class="empty-cart-icon">🛒</div>
        <h3>Your cart is empty</h3>
        <p>Looks like you haven't added anything yet.</p>
        <a href="shop.php" class="btn btn-primary btn-lg">
          <i class="ti ti-shopping-bag"></i> Browse Products
        </a>
      </div>

    <?php else: ?>

      <!-- Free shipping progress bar -->
      <div class="free-ship-bar <?= $toFreeShipping <= 0 ? 'achieved' : '' ?> animate-fade-up" style="animation-delay:.05s">
        <?php if ($toFreeShipping <= 0): ?>
          <div class="label"><i class="ti ti-truck"></i> You've unlocked FREE shipping!</div>
        <?php else: ?>
          <div class="label"><i class="ti ti-truck"></i> Add <?= formatPrice($toFreeShipping) ?> more for free shipping</div>
        <?php endif; ?>
        <div class="progress"><div class="progress-fill" style="width:<?= $freeShipPct ?>%"></div></div>
      </div>

      <div class="cart-layout">

        <!-- LEFT: Cart Items -->
        <div class="animate-fade-up" style="animation-delay:.1s">
          <div class="cart-card">
            <div class="cart-card-header">
              <h2>
                <i class="ti ti-shopping-cart" style="color:var(--gold)"></i>
                Your Cart
                <span class="cart-count-badge"><?= getCartCount() ?></span>
              </h2>
            </div>

            <?php foreach ($cart as $item): ?>
              <div class="cart-item" id="cart-row-<?= $item['product_id'] ?>">
                <!-- Image -->
                <img src="<?= e(productImageUrl($item['image'] ?? '')) ?>"
                  class="cart-item-img"
                  alt="<?= e($item['name']) ?>"
                  onerror="this.src='data:image/svg+xml,<?= urlencode('<svg xmlns="http://www.w3.org/2000/svg" width="72" height="72"><rect fill="#F5F5F5" width="72" height="72" rx="8"/><text x="50%" y="54%" text-anchor="middle" fill="#999" font-size="28" dy=".1em">📦</text></svg>') ?>'">

                <!-- Info -->
                <div class="cart-item-info">
                  <a href="product.php?slug=<?= e($item['slug']) ?>" class="cart-item-name"><?= e($item['name']) ?></a>
                  <div class="cart-item-price"><?= formatPrice($item['price']) ?> each</div>
                </div>

                <!-- Qty stepper -->
                <div class="qty-stepper">
                  <button type="button" onclick="cartQty(<?= $item['product_id'] ?>, -1, this)" title="Decrease">−</button>
                  <input type="number"
                    id="qty-<?= $item['product_id'] ?>"
                    value="<?= $item['qty'] ?>"
                    min="1"
                    max="<?= $item['max_qty'] ?>"
                    onchange="cartQtySet(<?= $item['product_id'] ?>, this.value)">
                  <button type="button" onclick="cartQty(<?= $item['product_id'] ?>, 1, this)" title="Increase">+</button>
                </div>

                <!-- Subtotal -->
                <div class="cart-item-subtotal" id="subtotal-<?= $item['product_id'] ?>"><?= formatPrice($item['price'] * $item['qty']) ?></div>

                <!-- Remove -->
                <button type="button"
                  class="cart-item-remove"
                  onclick="cartRemove(<?= $item['product_id'] ?>)"
                  title="Remove item">
                  <i class="ti ti-x"></i>
                </button>
              </div>
            <?php endforeach; ?>

            <!-- Coupon -->
            <div class="coupon-section">
              <i class="ti ti-discount-2" style="color:var(--gold);font-size:18px"></i>
              <input type="text"
                id="coupon-code"
                class="form-control"
                placeholder="Coupon code"
                value="<?= $coupon ? e($coupon['code']) : '' ?>"
                <?= $coupon ? 'readonly' : '' ?>>
              <?php if ($coupon): ?>
                <button type="button" onclick="cartRemoveCoupon()" class="btn btn-sm btn-danger">
                  <i class="ti ti-x"></i> Remove
                </button>
                <span style="font-size:13px;color:var(--green);font-weight:600">
                  <i class="ti ti-check"></i> Applied!
                </span>
              <?php else: ?>
                <button type="button" onclick="applyCoupon()" class="btn btn-sm btn-outline">Apply</button>
              <?php endif; ?>
            </div>

            <!-- Footer -->
            <div class="cart-footer">
              <a href="shop.php" class="btn btn-outline btn-sm">
                <i class="ti ti-arrow-left"></i> Continue Shopping
              </a>
            </div>
          </div>
        </div>

        <!-- RIGHT: Summary -->
        <div class="animate-fade-up" style="animation-delay:.15s">
          <div class="summary-card">
            <h3>Order Summary</h3>

            <div class="summary-line">
              <span class="label">Subtotal (<?= getCartCount() ?> items)</span>
              <span class="value"><?= formatPrice($subtotal) ?></span>
            </div>

            <?php if ($discount > 0): ?>
              <div class="summary-line discount">
                <span class="label">
                  <i class="ti ti-discount-2" style="font-size:13px"></i>
                  Coupon (<?= e($coupon['code']) ?>)
                </span>
                <span class="value">−<?= formatPrice($discount) ?></span>
              </div>
            <?php endif; ?>

            <div class="summary-line">
              <span class="label">Shipping</span>
              <span class="value">
                <?php if ($shipping === 0): ?>
                  <span style="color:var(--green);font-weight:700">FREE</span>
                <?php else: ?>
                  <?= formatPrice($shipping) ?>
                <?php endif; ?>
              </span>
            </div>

            <div class="summary-line">
              <span class="label">Tax (<?= getSetting('tax_rate', '8.25') ?>%)</span>
              <span class="value"><?= formatPrice($tax) ?></span>
            </div>

            <div class="summary-line total-line">
              <span class="label">Total</span>
              <span class="value" style="color:var(--gold)"><?= formatPrice($total) ?></span>
            </div>

            <a href="checkout.php" class="checkout-btn">
              <i class="ti ti-lock"></i>
              Proceed to Checkout
              <i class="ti ti-arrow-right"></i>
            </a>

            <div class="trust-badges">
              <div class="trust-badge"><i class="ti ti-shield-check"></i> Secure</div>
              <div class="trust-badge"><i class="ti ti-truck"></i> Fast Ship</div>
              <div class="trust-badge"><i class="ti ti-credit-card"></i> Encrypted</div>
            </div>
          </div>
        </div>

      </div><!-- /cart-layout -->
    <?php endif; ?>
  </div>
</section>

<script>
function cartQty(productId, delta, btn) {
  var input = document.getElementById('qty-' + productId);
  if (!input) return;
  var newQty = Math.max(1, Math.min(parseInt(input.max) || 99, parseInt(input.value) + delta));
  input.value = newQty;
  cartQtySet(productId, newQty);
}

function cartQtySet(productId, qty) {
  qty = parseInt(qty);
  if (qty < 1) { cartRemove(productId); return; }
  fetch('/cart-action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: 'action=update&product_id=' + productId + '&qty=' + qty + '&csrf_token=' + getCsrf()
  }).then(function(r){ return r.json(); }).then(function(d){
    if (d.success) {
      updateCartCount(d.cart_count);
      location.reload();
    }
  });
}

function cartRemove(productId) {
  fetch('/cart-action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: 'action=remove&product_id=' + productId + '&csrf_token=' + getCsrf()
  }).then(function(r){ return r.json(); }).then(function(d){
    if (d.success) {
      updateCartCount(d.cart_count);
      var row = document.getElementById('cart-row-' + productId);
      if (row) { row.style.opacity = '0'; row.style.transition = 'opacity .3s'; setTimeout(function(){ location.reload(); }, 300); }
    }
  });
}

function cartRemoveCoupon() {
  fetch('/cart-action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: 'action=remove_coupon&csrf_token=' + getCsrf()
  }).then(function(){ location.reload(); });
}
</script>

<?php include 'includes/footer.php'; ?>
