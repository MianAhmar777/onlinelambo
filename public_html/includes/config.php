<?php
// ============================================================
// OnlineLambo - Database Configuration
// File: includes/config.php
// ============================================================

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Database Settings
|--------------------------------------------------------------------------
*/
/*
 * ── Credentials are loaded from a file OUTSIDE the web root ──
 * Create:  /home/uXXXXXXXXX/onlinelambo-secrets.php   (one level ABOVE public_html)
 * so it can never be downloaded over HTTP. See onlinelambo-secrets.sample.php.
 * If the secrets file is missing, the site fails closed instead of leaking.
 */
$__secrets = dirname(__DIR__, 2) . '/onlinelambo-secrets.php';
if (is_file($__secrets)) {
    require $__secrets;
}

// Fail closed if credentials were not provided by the secrets file.
foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $__req) {
    if (!defined($__req)) {
        http_response_code(500);
        die('Configuration error. Site administrator: create onlinelambo-secrets.php above public_html.');
    }
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

/*
|--------------------------------------------------------------------------
| Site Settings
|--------------------------------------------------------------------------
*/
if (!defined('SITE_URL')) {
    define('SITE_URL', 'https://onlinelambo.com');
}
define('SITE_NAME', 'OnlineLambo');
define('ADMIN_URL', SITE_URL . '/admin');
define('UPLOADS_DIR', __DIR__ . '/../uploads/');
define('UPLOADS_URL', SITE_URL . '/uploads/');

/*
|--------------------------------------------------------------------------
| Session Settings
|--------------------------------------------------------------------------
*/
define('SESSION_LIFETIME', 3600 * 24);        // 24 hours
define('REMEMBER_LIFETIME', 3600 * 24 * 30); // 30 days

/*
|--------------------------------------------------------------------------
| Error Reporting
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| Error Reporting  (PRODUCTION-SAFE)
|--------------------------------------------------------------------------
| Errors are LOGGED to a file, never shown to visitors. Showing errors in
| production leaks file paths, queries, and credentials to attackers.
| To debug locally, set ONLINELAMBO_DEBUG=1 in your environment.
*/
$__debug = getenv('ONLINELAMBO_DEBUG') === '1';

error_reporting(E_ALL);
ini_set('display_errors', $__debug ? '1' : '0');
ini_set('display_startup_errors', $__debug ? '1' : '0');
ini_set('log_errors', '1');
// Log file lives ABOVE the web root so it can't be downloaded.
ini_set('error_log', dirname(__DIR__, 2) . '/onlinelambo-error.log');

/*
|--------------------------------------------------------------------------
| Start Session
|--------------------------------------------------------------------------
*/
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

/*
|--------------------------------------------------------------------------
| PDO Database Connection Class
|--------------------------------------------------------------------------
*/
class DB
{
    private static ?DB $self = null;
    private static ?PDO $instance = null;

    // Backward compatibility for old code:
    public static function getInstance(): DB
    {
        if (self::$self === null) {
            self::$self = new self();
        }
        return self::$self;
    }

    public static function connect(): PDO
    {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                error_log('DB connection failed: ' . $e->getMessage());
                // Only the debug flag decides what a visitor sees here — never the
                // raw exception — so a DB outage can't leak host/schema details.
                $detail = getenv('ONLINELAMBO_DEBUG') === '1'
                    ? '<p style="opacity:.8;">' . htmlspecialchars($e->getMessage()) . '</p>'
                    : '';
                die(
                    '<div style="background:#1a0a0a;color:#ff6b6b;padding:30px;font-family:Arial,sans-serif;text-align:center;">
                        <h2>⚠️ Database Connection Failed</h2>
                        <p>Please try again shortly. If this continues, contact the site administrator.</p>
                        ' . $detail . '
                    </div>'
                );
            }
        }

        return self::$instance;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $result = self::query($sql, $params)->fetch();
        return $result ?: null;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function lastInsertId(): string
    {
        return self::connect()->lastInsertId();
    }

    // So old code like $db->fetchAll(...) also works
    public function __call(string $method, array $args): mixed
    {
        if (method_exists(__CLASS__, $method)) {
            return self::$method(...$args);
        }

        throw new BadMethodCallException("Method {$method} does not exist.");
    }
}

/*
|--------------------------------------------------------------------------
| Helper Functions
|--------------------------------------------------------------------------
*/
function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// Strips tags and trims for safe storage; does NOT HTML-encode — every render
// site already escapes with e() at output time, so encoding here too caused
// double-encoding (e.g. an apostrophe in a name showing up as "&#039;" on screen).
function sanitize(?string $str): string
{
    return strip_tags(trim((string)$str));
}

function slug(string $str): string
{
    $str = strtolower(trim($str));
    $str = preg_replace('/[^a-z0-9-]+/', '-', $str);
    $str = preg_replace('/-+/', '-', $str);
    return trim($str, '-');
}

function formatPrice(float $price): string
{
    return '$' . number_format($price, 2);
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

function csrf_value(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_value(), ENT_QUOTES, 'UTF-8') . '">';
}

/** Resolve product image — supports full URL, upload filename, or category fallback. */
function productImageUrl(?string $image, string $categorySlug = 'product'): string
{
    $fallbacks = [
        'vapes'       => '/assets/images/products/vape.png',
        'electronics' => '/assets/images/products/laptop.png',
        'fashion'     => '/assets/images/products/tshirt.png',
        'books'       => '/assets/images/products/books.png',
        'gummies'     => '/assets/images/products/tshirt.png',
        'kratom'      => '/assets/images/products/books-stack.png',
        'product'     => '/assets/images/products/electronics.png',
    ];

    $image = trim((string)$image);
    if ($image !== '' && $image !== 'default-product.jpg') {
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }
        if (str_starts_with($image, '/')) {
            return $image;
        }
        return UPLOADS_URL . 'products/' . rawurlencode($image);
    }

    return $fallbacks[$categorySlug] ?? $fallbacks['product'];
}

function categoryImageUrl(string $slug): string
{
    $map = [
        'vapes'       => '/assets/images/products/vape.png',
        'electronics' => '/assets/images/products/laptop.png',
        'fashion'     => '/assets/images/products/fashion.png',
        'books'       => '/assets/images/products/books.png',
        'gummies'     => '/assets/images/products/tshirt.png',
        'kratom'      => '/assets/images/products/books-stack.png',
    ];
    return $map[$slug] ?? '/assets/images/products/electronics.png';
}

/*
|--------------------------------------------------------------------------
| Settings
|--------------------------------------------------------------------------
*/
function getSetting(string $key, string $default = ''): string
{
    static $cache = [];

    if (!array_key_exists($key, $cache)) {
        $row = DB::fetch(
            "SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1",
            [$key]
        );
        $cache[$key] = $row['setting_value'] ?? $default;
    }

    return $cache[$key];
}

/*
|--------------------------------------------------------------------------
| Categories
|--------------------------------------------------------------------------
*/
function getCategories(): array
{
    return DB::fetchAll("
        SELECT *
        FROM categories
        WHERE is_active = 1
        ORDER BY sort_order ASC, id ASC
    ");
}

function getTopLevelCategories(): array
{
    return DB::fetchAll("
        SELECT *
        FROM categories
        WHERE parent_id IS NULL AND is_active = 1
        ORDER BY sort_order ASC, id ASC
    ");
}

/** Direct active sub-categories of a given category. */
function getCategoryChildren(int $parentId): array
{
    return DB::fetchAll("
        SELECT *
        FROM categories
        WHERE parent_id = ? AND is_active = 1
        ORDER BY sort_order ASC, id ASC
    ", [$parentId]);
}

/**
 * Full active category tree (top-level categories with nested 'children'),
 * fetched in a single query instead of one getCategoryChildren() call per
 * category — used by the site nav, which needs every level at once.
 */
function getCategoryNavTree(): array
{
    $all = DB::fetchAll("
        SELECT *
        FROM categories
        WHERE is_active = 1
        ORDER BY sort_order ASC, id ASC
    ");

    $byParent = [];
    foreach ($all as $cat) {
        $byParent[$cat['parent_id'] ?? 0][] = $cat;
    }

    $build = function (array $nodes) use (&$build, $byParent): array {
        foreach ($nodes as &$node) {
            $node['children'] = $build($byParent[$node['id']] ?? []);
        }
        return $nodes;
    };

    return $build($byParent[0] ?? []);
}

/** All active descendant category IDs (children + grandchildren), not including the category itself. */
function getCategoryDescendantIds(int $categoryId): array
{
    $rows = DB::fetchAll("
        WITH RECURSIVE descendants AS (
            SELECT id FROM categories WHERE parent_id = ? AND is_active = 1
            UNION ALL
            SELECT c.id FROM categories c
            INNER JOIN descendants d ON c.parent_id = d.id
            WHERE c.is_active = 1
        )
        SELECT id FROM descendants
    ", [$categoryId]);

    return array_map(fn($r) => (int)$r['id'], $rows);
}

/** Ancestor chain from the top-level category down to (and including) the given category. */
function getCategoryBreadcrumbPath(array $category): array
{
    if (empty($category['parent_id'])) {
        return [$category];
    }

    $ancestors = DB::fetchAll("
        WITH RECURSIVE ancestors AS (
            SELECT * FROM categories WHERE id = ?
            UNION ALL
            SELECT c.* FROM categories c
            INNER JOIN ancestors a ON c.id = a.parent_id
        )
        SELECT * FROM ancestors
    ", [$category['parent_id']]);

    // The recursive CTE returns parent -> ... -> top-level in reverse (child-first) order.
    return [...array_reverse($ancestors), $category];
}

/*
|--------------------------------------------------------------------------
| Product Sub-Categories (many-to-many)
|--------------------------------------------------------------------------
| A product keeps its single primary category on products.category_id.
| The product_subcategories join table additionally lets a product be
| tagged under any number of sub-categories (categories with parent_id
| set), e.g. a vape juice tagged under both "Fruity" and "Menthol".
*/

/** All active sub-categories (level > 0), grouped under their parent's name — for the admin checkbox list and the shop sidebar filter. */
function getSubcategoriesGroupedByParent(): array
{
    $subcats = DB::fetchAll("
        SELECT c.*, p.name AS parent_name
        FROM categories c
        JOIN categories p ON p.id = c.parent_id
        WHERE c.is_active = 1 AND p.is_active = 1
        ORDER BY p.sort_order ASC, p.name ASC, c.sort_order ASC, c.name ASC
    ");

    $grouped = [];
    foreach ($subcats as $c) {
        $grouped[$c['parent_id']]['parent_name'] ??= $c['parent_name'];
        $grouped[$c['parent_id']]['children'][] = $c;
    }
    return $grouped;
}

/** IDs of every sub-category currently assigned to a product — used to pre-check the admin form. */
function getProductSubcategoryIds(int $productId): array
{
    $rows = DB::fetchAll("SELECT subcategory_id FROM product_subcategories WHERE product_id = ?", [$productId]);
    return array_map(fn($r) => (int)$r['subcategory_id'], $rows);
}

/** Full sub-category rows assigned to a product (with parent name) — used to render filter chips on the storefront. */
function getProductSubcategories(int $productId): array
{
    return DB::fetchAll("
        SELECT c.*, p.name AS parent_name
        FROM product_subcategories ps
        JOIN categories c ON c.id = ps.subcategory_id
        JOIN categories p ON p.id = c.parent_id
        WHERE ps.product_id = ? AND c.is_active = 1
        ORDER BY p.sort_order ASC, c.sort_order ASC
    ", [$productId]);
}

/**
 * Replace a product's assigned sub-categories with the given set (add/edit form).
 * Silently drops any ID that isn't actually a sub-category (level > 0) so a
 * tampered or stale form submission can't tag a product under a top-level
 * category or a non-existent ID.
 */
function saveProductSubcategories(int $productId, array $subcategoryIds): void
{
    $subcategoryIds = array_values(array_unique(array_map('intval', $subcategoryIds)));

    $pdo = DB::connect();
    $pdo->beginTransaction();
    try {
        DB::query("DELETE FROM product_subcategories WHERE product_id = ?", [$productId]);

        if (!empty($subcategoryIds)) {
            $placeholders = implode(',', array_fill(0, count($subcategoryIds), '?'));
            $valid = DB::fetchAll(
                "SELECT id FROM categories WHERE level > 0 AND id IN ($placeholders)",
                $subcategoryIds
            );
            foreach ($valid as $row) {
                DB::query(
                    "INSERT INTO product_subcategories (product_id, subcategory_id) VALUES (?, ?)",
                    [$productId, (int)$row['id']]
                );
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/*
|--------------------------------------------------------------------------
| CSRF Protection
|--------------------------------------------------------------------------
*/
function csrf_token(): string
{
    return csrf_field();
}

function csrf_verify(string $token = ''): bool
{
    $submitted = $token ?: ($_POST['csrf_token'] ?? '');
    return !empty($submitted) && hash_equals($_SESSION['csrf_token'] ?? '', $submitted);
}

/*
|--------------------------------------------------------------------------
| Authentication Helpers
|--------------------------------------------------------------------------
*/
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']);
}

/*
|--------------------------------------------------------------------------
| Order Number Generator
|--------------------------------------------------------------------------
*/
function generateOrderNumber(): string
{
    return 'LMB-' . strtoupper(substr(uniqid('', true), -6)) . '-' . date('Ymd');
}

/*
|--------------------------------------------------------------------------
| Cart Functions
|--------------------------------------------------------------------------
*/
function getCart(): array
{
    return $_SESSION['cart'] ?? [];
}

function getCartCount(): int
{
    $count = 0;
    foreach (getCart() as $item) {
        $count += (int)($item['qty'] ?? 0);
    }
    return $count;
}

function getCartTotal(): float
{
    $total = 0;
    foreach (getCart() as $item) {
        $price = (float)($item['price'] ?? 0);
        $qty   = (int)($item['qty'] ?? 0);
        $total += $price * $qty;
    }
    return $total;
}

function addToCart(int $productId, int $qty = 1): bool
{
    $product = DB::fetch(
        "SELECT id, name, price, sale_price, stock_qty, image, slug
         FROM products
         WHERE id = ? AND is_active = 1
         LIMIT 1",
        [$productId]
    );

    if (!$product) {
        return false;
    }

    $stockQty = (int)$product['stock_qty'];
    if ($qty < 1 || $qty > $stockQty) {
        return false;
    }

    $price = isset($product['sale_price']) && $product['sale_price'] !== null
        ? (float)$product['sale_price']
        : (float)$product['price'];

    $key = 'p_' . $productId;

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$key])) {
        $newQty = (int)$_SESSION['cart'][$key]['qty'] + $qty;

        if ($newQty > $stockQty) {
            return false;
        }

        $_SESSION['cart'][$key]['qty'] = $newQty;
    } else {
        $_SESSION['cart'][$key] = [
            'product_id' => (int)$product['id'],
            'name'       => $product['name'],
            'price'      => $price,
            'image'      => $product['image'] ?? '',
            'slug'       => $product['slug'] ?? '',
            'qty'        => $qty,
            'max_qty'    => $stockQty
        ];
    }

    return true;
}

/*
|--------------------------------------------------------------------------
| Wishlist Functions
|--------------------------------------------------------------------------
| Persisted per logged-in user (unlike the cart, which is session-only), so
| a saved product survives across devices/sessions until removed.
*/

/** IDs of every product the given user has wishlisted — used to render the heart icon's initial state. */
function getWishlistProductIds(int $userId): array
{
    $rows = DB::fetchAll("SELECT product_id FROM wishlist WHERE user_id = ?", [$userId]);
    return array_map(fn($r) => (int)$r['product_id'], $rows);
}

/**
 * Whether a product is on the current visitor's wishlist. Statically caches
 * the full ID list on first call so rendering many product cards on one
 * page (shop grid, related products, etc.) costs a single query, not one
 * per card.
 */
function isInWishlist(int $productId): bool
{
    static $ids = null;
    if ($ids === null) {
        $ids = isLoggedIn() ? getWishlistProductIds((int)$_SESSION['user_id']) : [];
    }
    return in_array($productId, $ids, true);
}

function getWishlistCount(int $userId): int
{
    return (int)DB::fetch("SELECT COUNT(*) AS c FROM wishlist WHERE user_id = ?", [$userId])['c'];
}

/** Full product rows for a user's wishlist, shaped like the shop/homepage product queries so product-card.php can render them as-is. */
function getWishlistProducts(int $userId): array
{
    return DB::fetchAll("
        SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, rv.avg_rating, rv.review_count
        FROM wishlist w
        JOIN products p ON p.id = w.product_id
        JOIN categories c ON c.id = p.category_id
        LEFT JOIN (
            SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
            FROM reviews WHERE is_approved = 1 GROUP BY product_id
        ) rv ON rv.product_id = p.id
        WHERE w.user_id = ? AND p.is_active = 1
        ORDER BY w.created_at DESC
    ", [$userId]);
}

/** Adds/removes a product from a user's wishlist. Returns the resulting active state (true = now saved). */
function toggleWishlist(int $userId, int $productId): bool
{
    $exists = DB::fetch("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?", [$userId, $productId]);
    if ($exists) {
        DB::query("DELETE FROM wishlist WHERE id = ?", [$exists['id']]);
        return false;
    }
    DB::query("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)", [$userId, $productId]);
    return true;
}