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
                die(
                    '<div style="background:#1a0a0a;color:#ff6b6b;padding:30px;font-family:Arial,sans-serif;text-align:center;">
                        <h2>⚠️ Database Connection Failed</h2>
                        <p>Please check your database configuration in <code>includes/config.php</code></p>
                        <p style="opacity:.8;">' . htmlspecialchars($e->getMessage()) . '</p>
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

function sanitize(?string $str): string
{
    return htmlspecialchars(strip_tags(trim((string)$str)), ENT_QUOTES, 'UTF-8');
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