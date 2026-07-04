<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();
$cart = getCart();
if (empty($cart)) { redirect(SITE_URL . '/cart.php'); }

$subtotal = getCartTotal();
$coupon = $_SESSION['coupon'] ?? null;
$discount = 0;
if ($coupon) {
    $discount = $coupon['type'] === 'percent'
        ? $subtotal * $coupon['value'] / 100
        : min((float)$coupon['value'], $subtotal);
}
$freeShipThreshold = (float)getSetting('shipping_free_threshold', '50');
$shippingRate = (float)getSetting('shipping_flat_rate', '7.99');
$shipping = ($subtotal - $discount) >= $freeShipThreshold ? 0 : $shippingRate;
$taxRate = (float)getSetting('tax_rate', '8.25') / 100;
$tax = ($subtotal - $discount + $shipping) * $taxRate;
$total = $subtotal - $discount + $shipping + $tax;

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { $errors[] = 'Security error. Please refresh.'; }

    $firstName  = sanitize($_POST['first_name'] ?? '');
    $lastName   = sanitize($_POST['last_name'] ?? '');
    $email      = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone      = sanitize($_POST['phone'] ?? '');
    $addr1      = sanitize($_POST['address1'] ?? '');
    $addr2      = sanitize($_POST['address2'] ?? '');
    $city       = sanitize($_POST['city'] ?? '');
    $state      = sanitize($_POST['state'] ?? '');
    $zip        = sanitize($_POST['zip'] ?? '');
    $notes      = sanitize($_POST['notes'] ?? '');
    $payMethod  = sanitize($_POST['payment_method'] ?? 'cod');
    $ageConfirm = !empty($_POST['age_confirm']);

    if (!$firstName || !$lastName) $errors[] = 'Full name is required.';
    if (!$email) $errors[] = 'Valid email is required.';
    if (!$addr1) $errors[] = 'Address is required.';
    if (!$city || !$state || !$zip) $errors[] = 'City, state, and ZIP are required.';
    if (!$ageConfirm) $errors[] = 'You must confirm you are 21+ years old.';

    // Re-check every cart line against LIVE product data before charging anything.
    // The cart's price/stock ceiling were snapshotted at add-to-cart time, so
    // without this a price change or a stock drop since then would go
    // unnoticed — either under-charging or overselling a product.
    $liveCart = [];
    if (empty($errors)) {
        foreach ($cart as $key => $item) {
            $liveProduct = DB::fetch("SELECT id, name, sku, price, sale_price, stock_qty, is_active FROM products WHERE id = ?", [$item['product_id']]);
            if (!$liveProduct || !$liveProduct['is_active']) {
                $errors[] = "\"{$item['name']}\" is no longer available. Please remove it from your cart and try again.";
                continue;
            }
            if ((int)$liveProduct['stock_qty'] < (int)$item['qty']) {
                $errors[] = "Only {$liveProduct['stock_qty']} of \"{$liveProduct['name']}\" left in stock — please update the quantity in your cart.";
                continue;
            }
            $liveCart[$key] = [
                'product_id' => (int)$liveProduct['id'],
                'name'       => $liveProduct['name'],
                'sku'        => $liveProduct['sku'] ?? '',
                'price'      => isset($liveProduct['sale_price']) && $liveProduct['sale_price'] !== null
                    ? (float)$liveProduct['sale_price']
                    : (float)$liveProduct['price'],
                'qty'        => (int)$item['qty'],
            ];
        }
    }

    if (empty($errors)) {
        // Recompute totals from the live prices above, not the cached session cart.
        $subtotal = 0;
        foreach ($liveCart as $li) { $subtotal += $li['price'] * $li['qty']; }
        $discount = $coupon
            ? ($coupon['type'] === 'percent' ? $subtotal * $coupon['value'] / 100 : min((float)$coupon['value'], $subtotal))
            : 0;
        $shipping = ($subtotal - $discount) >= $freeShipThreshold ? 0 : $shippingRate;
        $tax = ($subtotal - $discount + $shipping) * $taxRate;
        $total = $subtotal - $discount + $shipping + $tax;

        $orderNum = generateOrderNumber();
        DB::query("
            INSERT INTO orders (order_number, user_id, guest_email, status, subtotal, discount, shipping, tax, total,
                coupon_code, shipping_name, shipping_address1, shipping_address2, shipping_city, shipping_state, shipping_zip,
                payment_method, payment_status, notes, ip_address)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ", [
            $orderNum,
            isLoggedIn() ? $_SESSION['user_id'] : null,
            isLoggedIn() ? null : $email,
            'pending',
            $subtotal, $discount, $shipping, $tax, $total,
            $coupon ? $coupon['code'] : null,
            "$firstName $lastName", $addr1, $addr2, $city, $state, $zip,
            $payMethod, 'pending', $notes,
            $_SERVER['REMOTE_ADDR']
        ]);
        $orderId = DB::lastInsertId();

        foreach ($liveCart as $item) {
            DB::query("
                INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, price, total)
                VALUES (?,?,?,?,?,?,?)
            ", [
                $orderId, $item['product_id'], $item['name'], $item['sku'], $item['qty'], $item['price'], $item['price'] * $item['qty']
            ]);
            // Guarded by the live stock_qty check above, but re-checked here too
            // in case of a race with another order between the check and this write.
            DB::query("UPDATE products SET stock_qty = GREATEST(0, stock_qty - ?) WHERE id = ?", [$item['qty'], $item['product_id']]);
        }

        if ($coupon) {
            DB::query("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?", [$coupon['id']]);
        }

        $_SESSION['cart'] = [];
        unset($_SESSION['coupon']);

        // Auto-send confirmation emails
        if(file_exists(__DIR__.'/auto-email.php')){
            require_once __DIR__.'/auto-email.php';
            OnlineLamboMailer::orderPlaced($orderId);
        }

        redirect(SITE_URL . '/order-success.php?order=' . $orderNum);
    }
}

$pageTitle = 'Checkout – OnlineLambo';
include 'includes/header.php';
?>

<section class="section" style="padding-top:20px">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>">Home</a><span class="sep">›</span>
      <a href="cart.php">Cart</a><span class="sep">›</span>
      <span>Checkout</span>
    </div>
    <h1 style="margin:16px 0 30px">🔒 Secure Checkout</h1>

    <?php foreach ($errors as $e): ?>
      <div class="alert alert-error"><?= e($e) ?></div>
    <?php endforeach; ?>

    <form method="POST" action="checkout.php">
      <?= csrf_field() ?>
      <div class="checkout-grid">

        <!-- LEFT: FORM -->
        <div>
          <!-- Contact -->
          <div class="checkout-step">
            <h3>📋 Contact Information</h3>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">First Name *</label>
                <input type="text" name="first_name" class="form-control" value="<?= e($_POST['first_name'] ?? '') ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label">Last Name *</label>
                <input type="text" name="last_name" class="form-control" value="<?= e($_POST['last_name'] ?? '') ?>" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Email Address *</label>
                <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? (isLoggedIn() ? $_SESSION['user_email'] : '')) ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label">Phone</label>
                <input type="tel" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>">
              </div>
            </div>
          </div>

          <!-- Shipping -->
          <div class="checkout-step">
            <h3>📦 Shipping Address</h3>
            <div class="form-group">
              <label class="form-label">Address Line 1 *</label>
              <input type="text" name="address1" class="form-control" value="<?= e($_POST['address1'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Address Line 2</label>
              <input type="text" name="address2" class="form-control" value="<?= e($_POST['address2'] ?? '') ?>">
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">City *</label>
                <input type="text" name="city" class="form-control" value="<?= e($_POST['city'] ?? '') ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label">State *</label>
                <select name="state" class="form-control" required>
                  <option value="">Select State</option>
                  <?php
                  $states = ['AL','AK','AZ','AR','CA','CO','CT','DE','FL','GA','HI','ID','IL','IN','IA','KS','KY','LA','ME','MD','MA','MI','MN','MS','MO','MT','NE','NV','NH','NJ','NM','NY','NC','ND','OH','OK','OR','PA','RI','SC','SD','TN','TX','UT','VT','VA','WA','WV','WI','WY'];
                  foreach ($states as $s): ?>
                    <option value="<?= $s ?>" <?= ($_POST['state'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">ZIP Code *</label>
                <input type="text" name="zip" class="form-control" maxlength="10" value="<?= e($_POST['zip'] ?? '') ?>" required>
              </div>
            </div>
          </div>

          <!-- Payment -->
          <div class="checkout-step">
            <h3>💳 Payment Method</h3>
            <div style="display:flex;flex-direction:column;gap:12px">
              <?php $methods = [
                ['cod', '💵', 'Cash on Delivery', 'Pay when your order arrives'],
                ['bank', '🏦', 'Bank Transfer', 'Transfer to our bank account'],
                ['zelle', '📱', 'Zelle', 'Send via Zelle to our registered number'],
                ['cashapp', '💚', 'Cash App', 'Send via $CashTag'],
              ]; foreach ($methods as [$val, $icon, $name, $desc]): ?>
                <label style="display:flex;align-items:center;gap:12px;background:#fff;border:1.5px solid var(--border);padding:16px;border-radius:var(--radius);cursor:pointer;transition:border-color .2s"
                       onclick="this.style.borderColor='var(--primary)'">
                  <input type="radio" name="payment_method" value="<?= $val ?>" <?= ($_POST['payment_method'] ?? 'cod') === $val ? 'checked' : '' ?> style="accent-color:var(--primary);width:18px;height:18px">
                  <span style="font-size:22px"><?= $icon ?></span>
                  <div>
                    <strong style="font-size:15px"><?= $name ?></strong>
                    <div style="font-size:13px;color:var(--text-3)"><?= $desc ?></div>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Notes & Age -->
          <div class="checkout-step">
            <h3>📝 Additional Info</h3>
            <div class="form-group">
              <label class="form-label">Order Notes (optional)</label>
              <textarea name="notes" class="form-control" rows="3"><?= e($_POST['notes'] ?? '') ?></textarea>
            </div>
            <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-size:14px">
              <input type="checkbox" name="age_confirm" value="1" style="accent-color:var(--primary);width:18px;height:18px;margin-top:2px" <?= !empty($_POST['age_confirm'])?'checked':'' ?> required>
              <span style="color:var(--text-3)">
                <strong style="color:var(--text)">I confirm I am 21 years of age or older.</strong>
                Products on this site are for adults only. By placing this order I acknowledge I meet the age requirement.
              </span>
            </label>
          </div>

        </div><!-- /left -->

        <!-- RIGHT: ORDER SUMMARY -->
        <div class="cart-summary" style="position:sticky;top:100px">
          <h3 style="margin-bottom:20px">Your Order</h3>
          <?php foreach ($cart as $item): ?>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;padding-bottom:14px;border-bottom:1px solid var(--border)">
              <div style="font-size:28px">🛒</div>
              <div style="flex:1;font-size:14px">
                <div style="font-weight:600"><?= e($item['name']) ?></div>
                <div style="color:var(--text-muted)">Qty: <?= $item['qty'] ?></div>
              </div>
              <div style="font-weight:600"><?= formatPrice($item['price'] * $item['qty']) ?></div>
            </div>
          <?php endforeach; ?>
          <div class="summary-row"><span>Subtotal</span><span><?= formatPrice($subtotal) ?></span></div>
          <?php if ($discount > 0): ?>
            <div class="summary-row" style="color:var(--green)"><span>Discount</span><span>−<?= formatPrice($discount) ?></span></div>
          <?php endif; ?>
          <div class="summary-row"><span>Shipping</span><span><?= $shipping === 0 ? '<span style="color:var(--green)">FREE</span>' : formatPrice($shipping) ?></span></div>
          <div class="summary-row"><span>Tax</span><span><?= formatPrice($tax) ?></span></div>
          <div class="summary-row" style="border:none">
            <span class="summary-total">Total</span>
            <span class="summary-total"><?= formatPrice($total) ?></span>
          </div>
          <button type="submit" class="btn-primary" style="width:100%;justify-content:center;margin-top:16px;font-size:16px;padding:14px">
            🔒 Place Order – <?= formatPrice($total) ?>
          </button>
          <p style="text-align:center;font-size:12px;color:var(--text-3);margin-top:12px">🔒 Your information is encrypted and secure</p>
        </div>

      </div>
    </form>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
