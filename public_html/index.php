<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

function safeFetchAll(string $sql, array $params = []): array {
    try { return DB::fetchAll($sql, $params); }
    catch (Throwable $e) { error_log('Homepage query: ' . $e->getMessage()); return []; }
}

// LEFT JOIN a per-product rating rollup so product-card.php can show a real
// average/count instead of its old hardcoded fallback (~4 stars, 0 reviews).
$ratingJoin = "LEFT JOIN (
    SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
    FROM reviews WHERE is_approved = 1 GROUP BY product_id
) rv ON rv.product_id = p.id";

$featured     = safeFetchAll("SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, rv.avg_rating, rv.review_count FROM products p JOIN categories c ON c.id = p.category_id $ratingJoin WHERE p.is_featured = 1 AND p.is_active = 1 ORDER BY p.id DESC LIMIT 8");
$new_arrivals = safeFetchAll("SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, rv.avg_rating, rv.review_count FROM products p JOIN categories c ON c.id = p.category_id $ratingJoin WHERE p.is_active = 1 ORDER BY p.id DESC LIMIT 4");
try { $categories = getCategories(); } catch (Throwable $e) { $categories = []; }

$firstName = e(explode(' ', $_SESSION['user_name'] ?? 'Member')[0]);
$pageTitle = 'Home — OnlineLambo';
$pageDesc  = 'Premium smoke shop — Houston TX';
include 'includes/header.php';
?>

<!-- HERO -->
<section class="hero-premium">
  <div class="hero-premium-inner">
    <div class="hero-eyebrow-pill">
      <span class="dot"></span>
      Houston's #1 Premium Smoke Shop
    </div>
    <h1>Welcome back, <em><?= $firstName ?></em></h1>
    <p class="hero-premium-desc">
      Premium vapes, gummies, kratom &amp; more. Age-verified, discreet packaging, same-day dispatch from Houston.
    </p>
    <div class="hero-premium-btns">
      <a href="/shop.php" class="btn-glow"><i class="ti ti-shopping-bag"></i> Shop Now</a>
      <a href="/account.php" class="btn-glass"><i class="ti ti-package"></i> My Orders</a>
    </div>
    <div class="hero-stats-row">
      <div class="hero-stat-item"><strong>500+</strong><span>Happy Customers</span></div>
      <div class="hero-stat-item"><strong>50+</strong><span>Premium Products</span></div>
      <div class="hero-stat-item"><strong>4.9★</strong><span>Average Rating</span></div>
      <div class="hero-stat-item"><strong>24h</strong><span>Fast Dispatch</span></div>
    </div>
  </div>
</section>

<!-- PROMO TICKER -->
<div class="promo-ticker">
  <div class="promo-ticker-track">
    <span><strong>WELCOME15</strong> — 15% off first order</span>
    <span><strong>FREE SHIP</strong> — Orders over $50</span>
    <span><strong>LAB TESTED</strong> — Quality guaranteed</span>
    <span><strong>21+ ONLY</strong> — Age verified store</span>
    <span><strong>HOUSTON TX</strong> — Same-day dispatch</span>
    <span><strong>WELCOME15</strong> — 15% off first order</span>
    <span><strong>FREE SHIP</strong> — Orders over $50</span>
    <span><strong>LAB TESTED</strong> — Quality guaranteed</span>
    <span><strong>21+ ONLY</strong> — Age verified store</span>
    <span><strong>HOUSTON TX</strong> — Same-day dispatch</span>
  </div>
</div>

<!-- FEATURES STRIP -->
<section class="section-premium" style="padding-top:48px;padding-bottom:0">
  <div class="container">
    <div class="features-strip stagger">
      <div class="feature-tile">
        <span class="icon">🚚</span>
        <h4>Free Shipping</h4>
        <p>Free on all orders over $50. Same-day dispatch from Houston, TX.</p>
      </div>
      <div class="feature-tile">
        <span class="icon">🔒</span>
        <h4>Secure & Discreet</h4>
        <p>SSL encrypted checkout. All orders shipped in plain, unmarked packaging.</p>
      </div>
      <div class="feature-tile">
        <span class="icon">🧪</span>
        <h4>Lab Tested</h4>
        <p>Every product is third-party lab tested for purity and potency.</p>
      </div>
      <div class="feature-tile">
        <span class="icon">🎁</span>
        <h4>Loyalty Rewards</h4>
        <p>Earn points on every purchase. Use code WELCOME15 for 15% off.</p>
      </div>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<?php if ($categories): ?>
<section class="section-premium">
  <div class="container">
    <div class="section-head">
      <h2>Shop by <span class="accent">Category</span></h2>
      <a href="/shop.php">View all <i class="ti ti-arrow-right"></i></a>
    </div>
    <div class="category-grid-premium stagger">
      <?php foreach ($categories as $cat): ?>
        <a href="/shop.php?cat=<?= urlencode($cat['slug']) ?>" class="category-card-premium">
          <img src="<?= e(categoryImageUrl($cat['slug'])) ?>" alt="<?= e($cat['name']) ?>" loading="lazy">
          <div class="category-card-overlay">
            <h3><?= e($cat['name']) ?></h3>
            <span>Explore →</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- FEATURED PRODUCTS -->
<section class="section-premium">
  <div class="container">
    <div class="section-head">
      <h2>Featured <span class="accent">Products</span></h2>
      <a href="/shop.php">Shop all <i class="ti ti-arrow-right"></i></a>
    </div>
    <div class="product-grid stagger">
      <?php foreach ($featured as $p): ?>
        <?php include 'includes/product-card.php'; ?>
      <?php endforeach; ?>
      <?php if (empty($featured)): ?>
        <p style="color:var(--text-3);grid-column:1/-1;text-align:center;padding:60px 0">No featured products yet. <a href="/shop.php" style="color:var(--primary)">Browse all →</a></p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- NEW ARRIVALS -->
<?php if ($new_arrivals): ?>
<section class="section-premium" style="padding-bottom:80px">
  <div class="container">
    <div class="section-head">
      <h2>New <span class="accent">Arrivals</span></h2>
      <a href="/shop.php?sort=newest">See newest <i class="ti ti-arrow-right"></i></a>
    </div>
    <div class="product-grid stagger">
      <?php foreach ($new_arrivals as $p): ?>
        <?php include 'includes/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
