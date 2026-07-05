<?php
// wishlist-action.php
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

$userId    = (int)$_SESSION['user_id'];
$productId = (int)($_POST['product_id'] ?? 0);
$action    = sanitize($_POST['action'] ?? '');

if ($productId <= 0 || !in_array($action, ['add', 'remove'], true)) {
    echo json_encode(['success' => false, 'message' => 'Unknown action']);
    exit;
}

$product = DB::fetch("SELECT id FROM products WHERE id = ? AND is_active = 1", [$productId]);
if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit;
}

$isActive = toggleWishlist($userId, $productId);

// toggleWishlist() flips current state; if the requested action doesn't
// match what actually happened (e.g. a double-click race), flip back so
// the response always reflects the caller's intent.
if (($action === 'add' && !$isActive) || ($action === 'remove' && $isActive)) {
    $isActive = toggleWishlist($userId, $productId);
}

echo json_encode([
    'success'        => true,
    'active'         => $isActive,
    'wishlist_count' => getWishlistCount($userId),
]);
exit;
