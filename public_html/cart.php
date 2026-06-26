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

<style>
.cart-page { padding: 32px 0 64px; }
.cart-page .breadcrumb { display:flex; align-items:center; gap:6px; font-size:13px; color:var(--text-3); margin-bottom:24px; }
.cart-page .breadcrumb a { color:var(--text-3); transition:color var(--transition); }
.cart-page .breadcrumb a:hover { color:var(--gold); }
.cart-page .breadcrumb .sep { color:var(--border-2); }

.cart-layout { display:grid; grid-template-columns:1fr 380px; gap:32px; align-items:start; }

/* Free shipping bar */
.free-ship-bar { background:var(--gold-light); border:1px solid var(--gold-mid); border-radius:var(--radius); padding:14px 18px; margin-bottom:20px; }
.free-ship-bar .label { font-size:13px; font-weight:600; color:var(--amber); margin-bottom:8px; display:flex; align-items:center; gap:6px; }
.free-ship-bar .progress { height:6px; background:var(--gold-mid); border-radius:99px; overflow:hidden; }
.free-ship-bar .progress-fill { height:100%; background:linear-gradient(90deg,var(--gold),var(--gold-dark)); border-radius:99px; transition:width .5s ease; }
.free-ship-bar.achieved { background:var(--green-bg); border-color:#A7F3D0; }
.free-ship-bar.achieved .label { color:var(--green); }
.free-ship-bar.achieved .progress-fill { background:var(--green); }

/* Cart items card */
.cart-card { background:#fff; border:1px solid var(--border); border-radius:var(--radius-lg); overflow:hidden; box-shadow:var(--shadow); }
.cart-card-header { padding:18px 24px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; }
.cart-card-header h2 { font-size:18px; font-weight:700; display:flex; align-items:center; gap:8px; }
.cart-count-badge { background:var(--gold); color:#fff; font-size:11px; font-weight:700; padding:2px 8px; border-radius:99px; }

/* Cart item rows */
.cart-item { display:grid; grid-template-columns:80px 1fr auto auto auto; gap:16px; align-items:center; padding:20px 24px; border-bottom:1px solid var(--border); transition:background var(--transition); }
.cart-item:last-child { border-bottom:none; }
.cart-item:hover { background:var(--off-white); }
.cart-item-img { width:72px; height:72px; border-radius:var(--radius); object-fit:cover; border:1px solid var(--border); background:var(--off-white); }
.cart-item-info { min-width:0; }
.cart-item-name { font-size:14px; font-weight:600; color:var(--text); display:block; margin-bottom:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; transition:color var(--transition); }
.cart-item-name:hover { color:var(--gold); }
.cart-item-price { font-size:13px; color:var(--text-3); }
.cart-item-subtotal { font-size:15px; font-weight:700; color:var(--text); white-space:nowrap; text-align:right; min-width:70px; }
.cart-item-remove { width:32px; height:32px; display:flex; align-items:center; justify-content:center; border-radius:var(--radius-sm); border:1px solid var(--border); color:var(--text-3); transition:all var(--transition); flex-shrink:0; }
.cart-item-remove:hover { background:var(--red-bg); border-color:#FCA5A5; color:var(--red); }

/* Qty stepper */
.qty-stepper { display:flex; align-items:center; gap:0; border:1px solid var(--border); border-radius:var(--radius-sm); overflow:hidden; }
.qty-stepper button { width:32px; height:32px; display:flex; align-items:center; justify-content:center; background:var(--off-white); color:var(--text-2); font-size:15px; font-weight:600; transition:all var(--transition); flex-shrink:0; border:none; cursor:pointer; }
.qty-stepper button:hover { background:var(--gold-light); color:var(--gold); }
.qty-stepper input { width:44px; height:32px; text-align:center; border:none; border-left:1px solid var(--border); border-right:1px solid var(--border); font-size:13px; font-weight:600; color:var(--text); background:#fff; }
.qty-stepper input::-webkit-outer-spin-button,
.qty-stepper input::-webkit-inner-spin-button { -webkit-appearance:none; }

/* Coupon section */
.coupon-section { padding:20px 24px; border-top:1px solid var(--border); background:var(--off-white); display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.coupon-section .form-control { max-width:220px; background:#fff; }

/* Summary card */
.summary-card { background:#fff; border:1px solid var(--border); border-radius:var(--radius-lg); padding:24px; box-shadow:var(--shadow); position:sticky; top:100px; }
.summary-card h3 { font-size:18px; font-weight:700; margin-bottom:20px; }
.summary-line { display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid var(--border); font-size:14px; }
.summary-line:last-of-type { border-bottom:none; }
.summary-line .label { color:var(--text-2); }
.summary-line .value { font-weight:600; color:var(--text); }
.summary-line.discount .value { color:var(--green); }
.summary-line.total-line { padding:14px 0 0; margin-top:4px; border-top:2px solid var(--border-2); border-bottom:none; }
.summary-line.total-line .label,
.summary-line.total-line .value { font-size:17px; font-weight:800; }
.checkout-btn { width:100%; padding:15px; font-size:15px; font-weight:700; border-radius:var(--radius); background:var(--gold); color:#fff; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; margin-top:18px; transition:all var(--transition); }
.checkout-btn:hover { background:var(--gold-dark); transform:translateY(-2px); box-shadow:0 8px 25px var(--gold-glow); }
.checkout-btn:active { transform:scale(.98); }
.trust-badges { display:flex; justify-content:center; gap:20px; margin-top:16px; padding-top:16px; border-top:1px solid var(--border); }
.trust-badge { display:flex; flex-direction:column; align-items:center; gap:4px; font-size:10px; color:var(--text-3); font-weight:600; letter-spacing:.04em; text-transform:uppercase; }
.trust-badge i { font-size:18px; color:var(--gold); }

/* Empty cart */
.empty-cart { text-align:center; padding:80px 24px; }
.empty-cart-icon { font-size:64px; margin-bottom:20px; opacity:.5; }
.empty-cart h3 { font-size:22px; font-weight:700; margin-bottom:8px; color:var(--text-2); }
.empty-cart p { color:var(--text-3); margin-bottom:28px; font-size:15px; }

/* Continue shopping */
.cart-footer { padding:16px 24px; display:flex; gap:12px; flex-wrap:wrap; }

@media(max-width:900px){
  .cart-layout { grid-template-columns:1fr; }
  .summary-card { position:static; }
  .cart-item { grid-template-columns:64px 1fr auto; grid-template-rows:auto auto; }
  .cart-item-subtotal { grid-column:2; grid-row:2; text-align:left; font-size:14px; }
  .cart-item-remove { grid-column:3; grid-row:1; }
}
@media(max-width:520px){
  .cart-item { padding:14px 16px; gap:12px; }
  .cart-item-img { width:56px; height:56px; }
}
</style>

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
                <img src="<?= $item['image'] !== 'default-product.jpg' && $item['image'] !== ''
                    ? UPLOADS_URL . 'products/' . e($item['image'])
                    : 'data:image/svg+xml,' . urlencode('<svg xmlns="http://www.w3.org/2000/svg" width="72" height="72"><rect fill="#F5F5F5" width="72" height="72" rx="8"/><text x="50%" y="54%" text-anchor="middle" fill="#999" font-size="28" dy=".1em">📦</text></svg>')
                  ?>"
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
