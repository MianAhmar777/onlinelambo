<?php
// cart-action.php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!csrf_verify()) {
    echo json_encode(['success' => false, 'message' => 'Security token mismatch']);
    exit;
}

$action = sanitize($_POST['action'] ?? '');

switch ($action) {
    case 'add':
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $success = addToCart($productId, $qty);
        echo json_encode([
            'success'    => $success,
            'cart_count' => getCartCount(),
            'message'    => $success ? 'Added to cart!' : 'Could not add to cart'
        ]);
        break;

    case 'update':
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(0, (int)($_POST['qty'] ?? 0));
        $key = 'p_' . $productId;
        if ($qty === 0) {
            unset($_SESSION['cart'][$key]);
        } elseif (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['qty'] = min($qty, $_SESSION['cart'][$key]['max_qty']);
        }
        echo json_encode(['success' => true, 'cart_count' => getCartCount()]);
        break;

    case 'remove':
        $productId = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart']['p_' . $productId]);
        echo json_encode(['success' => true, 'cart_count' => getCartCount()]);
        break;

    case 'coupon':
        $code = strtoupper(sanitize($_POST['code'] ?? ''));
        $coupon = DB::fetch(
            "SELECT * FROM coupons WHERE code = ? AND is_active = 1 
             AND (expires_at IS NULL OR expires_at >= CURDATE()) 
             AND used_count < max_uses",
            [$code]
        );
        if (!$coupon) {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code']);
            break;
        }
        $cartTotal = getCartTotal();
        if ($cartTotal < $coupon['min_order']) {
            echo json_encode(['success' => false, 'message' => 'Minimum order of ' . formatPrice($coupon['min_order']) . ' required']);
            break;
        }
        $_SESSION['coupon'] = $coupon;
        $disc = $coupon['type'] === 'percent'
            ? formatPrice($cartTotal * $coupon['value'] / 100)
            : formatPrice($coupon['value']);
        echo json_encode(['success' => true, 'discount' => "Saving $disc!"]);
        break;

    case 'remove_coupon':
        unset($_SESSION['coupon']);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
}
exit;
