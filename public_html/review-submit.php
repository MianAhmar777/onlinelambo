<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(SITE_URL . '/shop.php');
}

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    die('Invalid CSRF token');
}

$product_id = (int)($_POST['product_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$title = sanitize($_POST['title'] ?? '');
$text = sanitize($_POST['body'] ?? '');
$user_id = (int)($_SESSION['user_id'] ?? 0);

if ($product_id <= 0 || $rating < 1 || $rating > 5 || empty($text)) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Please fill in all required review fields.'];
    redirect(SITE_URL . '/shop.php');
}

$product = DB::fetch("SELECT id, slug FROM products WHERE id = ? AND is_active = 1", [$product_id]);
if (!$product) {
    redirect(SITE_URL . '/shop.php');
}

$existing = DB::fetch("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?", [$product_id, $user_id]);
if ($existing) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'You have already reviewed this product.'];
    redirect(SITE_URL . '/product.php?slug=' . urlencode($product['slug']));
}

$reviewer = DB::fetch("SELECT first_name, last_name FROM users WHERE id = ?", [$user_id]);
$reviewerName = $reviewer ? trim($reviewer['first_name'] . ' ' . $reviewer['last_name']) : 'Anonymous';

DB::query(
    "INSERT INTO reviews (product_id, user_id, reviewer_name, rating, title, body, is_approved, created_at) VALUES (?,?,?,?,?,?,0,NOW())",
    [$product_id, $user_id, $reviewerName, $rating, $title, $text]
);

$_SESSION['flash'] = ['type' => 'success', 'msg' => 'Thank you! Your review is pending approval.'];
redirect(SITE_URL . '/product.php?slug=' . urlencode($product['slug']));
