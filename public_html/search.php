<?php
// search.php — AJAX product search, called from the header search box (assets/js/main.js).
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

header('Content-Type: application/json');

$q = trim((string)($_GET['q'] ?? ''));
if ($q === '') {
    echo json_encode([]);
    exit;
}

$results = DB::fetchAll("
    SELECT p.id, p.name, p.slug, p.price, p.sale_price, c.name AS category, c.icon AS emoji
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1 AND c.is_active = 1
      AND (p.name LIKE ? OR p.brand LIKE ? OR p.sku LIKE ?)
    ORDER BY p.is_featured DESC, p.views DESC
    LIMIT 8
", ["%$q%", "%$q%", "%$q%"]);

echo json_encode(array_map(function ($p) {
    return [
        'id'       => (int)$p['id'],
        'slug'     => $p['slug'],
        'name'     => $p['name'],
        'category' => $p['category'],
        'price'    => (float)($p['sale_price'] ?? $p['price']),
        'emoji'    => $p['emoji'],
    ];
}, $results));
