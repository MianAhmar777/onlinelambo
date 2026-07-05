<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

$slug = sanitize($_GET['slug'] ?? '');
if (!$slug) { redirect(SITE_URL . '/shop.php'); }

$p = DB::fetch("
    SELECT p.*, c.name as cat_name, c.slug as cat_slug, c.icon as cat_icon
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.slug = ? AND p.is_active = 1
", [$slug]);
if (!$p) { redirect(SITE_URL . '/shop.php'); }

DB::query("UPDATE products SET views = views + 1 WHERE id = ?", [$p['id']]);

// Ordered by popularity/recency rather than RAND(), which forces a full
// table scan + sort on every product page view.
$related = DB::fetchAll("
    SELECT p.*, c.name as cat_name, c.slug as cat_slug, rv.avg_rating, rv.review_count
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN (
        SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
        FROM reviews WHERE is_approved = 1 GROUP BY product_id
    ) rv ON rv.product_id = p.id
    WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
    ORDER BY p.views DESC, p.created_at DESC LIMIT 4
", [$p['category_id'], $p['id']]);

$productCat = DB::fetch("SELECT * FROM categories WHERE id = ?", [$p['category_id']]);
$catBreadcrumbPath = $productCat ? getCategoryBreadcrumbPath($productCat) : [];

$reviews    = DB::fetchAll("SELECT * FROM reviews WHERE product_id = ? AND is_approved = 1 ORDER BY created_at DESC", [$p['id']]);
$avgRating  = count($reviews) ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
$productSubcats = getProductSubcategories((int)$p['id']);
$displayPrice = (float)($p['sale_price'] ?? $p['price']);
$imgSrc     = productImageUrl($p['image'] ?? '', $p['cat_slug'] ?? '');

$pageTitle = e($p['name']) . ' – OnlineLambo';
$pageDesc  = e(substr($p['short_description'] ?? $p['description'] ?? '', 0, 160));
include 'includes/header.php';
?>

<div class="container">
  <!-- Breadcrumb -->
  <nav class="pd-breadcrumb" aria-label="Breadcrumb">
    <a href="<?= SITE_URL ?>">Home</a>
    <span class="sep">›</span>
    <a href="<?= SITE_URL ?>/shop.php">Shop</a>
    <?php foreach ($catBreadcrumbPath as $_bc): ?>
      <span class="sep">›</span>
      <a href="<?= SITE_URL ?>/shop.php?cat=<?= urlencode($_bc['slug']) ?>"><?= e($_bc['name']) ?></a>
    <?php endforeach; ?>
    <span class="sep">›</span>
    <span><?= e($p['name']) ?></span>
  </nav>

  <div class="product-detail-grid">

    <!-- IMAGE -->
    <div>
      <img id="mainProductImg" src="<?= e($imgSrc) ?>" alt="<?= e($p['name']) ?>" class="pd-img-main">
      <?php
      $gallery = !empty($p['gallery']) ? json_decode($p['gallery'], true) : [];
      if ($gallery): ?>
        <div class="pd-gallery">
          <img src="<?= e($imgSrc) ?>" class="pd-thumb active" onclick="switchImg(this, '<?= e($imgSrc) ?>')" alt="Main">
          <?php foreach ($gallery as $gImg):
            $gSrc = UPLOADS_URL . 'products/' . e($gImg); ?>
            <img src="<?= $gSrc ?>" class="pd-thumb" onclick="switchImg(this, '<?= $gSrc ?>')" alt="Gallery">
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- INFO -->
    <div>
      <div class="pd-category"><?= e($p['cat_name']) ?></div>
      <?php if (!empty($p['brand'])): ?>
        <div class="pd-brand"><?= e($p['brand']) ?></div>
      <?php endif; ?>
      <h1 class="pd-title"><?= e($p['name']) ?></h1>

      <?php if (count($reviews) > 0): ?>
        <div class="pd-rating">
          <span><?= str_repeat('★', round($avgRating)) . str_repeat('☆', 5 - round($avgRating)) ?></span>
          <span><?= number_format($avgRating, 1) ?> (<?= count($reviews) ?> review<?= count($reviews) !== 1 ? 's' : '' ?>)</span>
        </div>
      <?php endif; ?>

      <div class="pd-price-wrap">
        <span class="pd-price"><?= formatPrice($displayPrice) ?></span>
        <?php if ($p['sale_price']): ?>
          <span class="price-old"><?= formatPrice((float)$p['price']) ?></span>
          <span class="badge-sale">SALE</span>
        <?php endif; ?>
      </div>

      <?php if ($p['short_description']): ?>
        <p class="pd-desc"><?= e($p['short_description']) ?></p>
      <?php endif; ?>

      <?php if ($productSubcats): ?>
        <div class="pd-subcats">
          <?php foreach ($productSubcats as $sc): ?>
            <a href="<?= SITE_URL ?>/shop.php?subcat=<?= (int)$sc['id'] ?>" class="pd-subcat-chip" title="See other products in <?= e($sc['name']) ?>">
              <?= e($sc['name']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="pd-meta">
        <?php if ($p['sku']): ?><p>SKU <span><?= e($p['sku']) ?></span></p><?php endif; ?>
        <?php if ($p['flavor']): ?><p>Flavor <span><?= e($p['flavor']) ?></span></p><?php endif; ?>
        <?php if ($p['nicotine_level']): ?><p>Nicotine <span><?= e($p['nicotine_level']) ?></span></p><?php endif; ?>
        <?php if ($p['strength']): ?><p>Strength <span><?= e($p['strength']) ?></span></p><?php endif; ?>
        <?php if ($p['weight']): ?><p>Weight <span><?= e($p['weight']) ?></span></p><?php endif; ?>
        <p>Availability
          <span style="color:<?= $p['stock_qty'] > 0 ? 'var(--green)' : '#DC2626' ?>">
            <?= $p['stock_qty'] > 0
              ? '<i class="ti ti-check"></i> In Stock (' . $p['stock_qty'] . ' left)'
              : '<i class="ti ti-x"></i> Out of Stock' ?>
          </span>
        </p>
      </div>

      <?php if ($p['stock_qty'] > 0): ?>
        <?= csrf_field() ?>
        <div class="pd-actions">
          <div class="pd-qty">
            <button type="button" onclick="this.nextElementSibling.value=Math.max(1,+this.nextElementSibling.value-1)" title="Decrease">−</button>
            <input type="number" id="pdQty" value="1" min="1" max="<?= (int)$p['stock_qty'] ?>">
            <button type="button" onclick="this.previousElementSibling.value=Math.min(<?= (int)$p['stock_qty'] ?>,+this.previousElementSibling.value+1)" title="Increase">+</button>
          </div>
          <button class="pd-add-btn" onclick="addToCart(<?= (int)$p['id'] ?>, +document.getElementById('pdQty').value)">
            <i class="ti ti-shopping-cart"></i> Add to Cart
          </button>
          <button type="button" class="pd-wl-btn<?= isInWishlist((int)$p['id']) ? ' active' : '' ?>" onclick="toggleWishlist(this, <?= (int)$p['id'] ?>)" aria-label="Add to wishlist" title="Add to wishlist">
            <i class="ti ti-heart"></i>
          </button>
        </div>
      <?php else: ?>
        <div class="alert-error"><i class="ti ti-alert-circle"></i> Out of stock — check back soon.</div>
      <?php endif; ?>

      <div class="pd-trust">
        <span class="pd-trust-item"><i class="ti ti-lock"></i> Secure checkout</span>
        <span class="pd-trust-item"><i class="ti ti-truck"></i> Fast dispatch</span>
        <span class="pd-trust-item"><i class="ti ti-flask"></i> Lab tested</span>
        <span class="pd-trust-item"><i class="ti ti-shield-check"></i> Age verified</span>
      </div>
    </div>

  </div><!-- /product-detail-grid -->

  <!-- TABS -->
  <div class="pd-tabs-wrap">
    <div class="pd-tabs-nav">
      <button class="pd-tab-btn active" onclick="pdTab('desc', this)">Description</button>
      <button class="pd-tab-btn" onclick="pdTab('reviews', this)">Reviews (<?= count($reviews) ?>)</button>
    </div>

    <div id="pd-desc" class="pd-tab-panel active">
      <div class="pd-desc-content">
        <?= nl2br(e($p['description'] ?? 'No description available.')) ?>
      </div>
    </div>

    <div id="pd-reviews" class="pd-tab-panel">
      <?php if ($reviews): ?>
        <?php foreach ($reviews as $r): ?>
          <div class="review-card">
            <div class="review-card-head">
              <div>
                <div class="review-author"><?= e($r['reviewer_name'] ?? 'Anonymous') ?></div>
                <div class="review-date"><?= date('M j, Y', strtotime($r['created_at'])) ?></div>
              </div>
              <div class="review-stars"><?= str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']) ?></div>
            </div>
            <?php if ($r['title']): ?><div class="review-title"><?= e($r['title']) ?></div><?php endif; ?>
            <div class="review-body"><?= e($r['body'] ?? '') ?></div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p style="color:var(--text-3);padding:20px 0">No reviews yet. Be the first!</p>
      <?php endif; ?>

      <div class="review-form-card">
        <h3><i class="ti ti-pencil" style="color:var(--primary)"></i> Write a Review</h3>
        <form method="POST" action="review-submit.php">
          <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label">Rating</label>
            <select name="rating" class="form-control" required>
              <option value="5">★★★★★ Excellent</option>
              <option value="4">★★★★☆ Good</option>
              <option value="3">★★★☆☆ Average</option>
              <option value="2">★★☆☆☆ Poor</option>
              <option value="1">★☆☆☆☆ Terrible</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Review Title</label>
            <input type="text" name="title" class="form-control" placeholder="Summarize your experience">
          </div>
          <div class="form-group">
            <label class="form-label">Review</label>
            <textarea name="body" class="form-control" rows="4" required placeholder="Tell us what you think..."></textarea>
          </div>
          <button type="submit" class="btn-glow" style="font-size:14px;padding:12px 28px">
            <i class="ti ti-send"></i> Submit Review
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- RELATED -->
  <?php if ($related): ?>
    <div style="margin-top:64px;padding-bottom:64px">
      <div class="section-head">
        <h2>You May Also <span class="accent">Like</span></h2>
        <a href="/shop.php?cat=<?= e($p['cat_slug']) ?>">More in <?= e($p['cat_name']) ?> <i class="ti ti-arrow-right"></i></a>
      </div>
      <div class="product-grid stagger">
        <?php foreach ($related as $p): ?>
          <?php include 'includes/product-card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

</div><!-- /container -->

<script>
function pdTab(id, btn) {
  document.querySelectorAll('.pd-tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.pd-tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('pd-' + id).classList.add('active');
  btn.classList.add('active');
}
function switchImg(thumb, src) {
  document.getElementById('mainProductImg').src = src;
  document.querySelectorAll('.pd-thumb').forEach(t => t.classList.remove('active'));
  thumb.classList.add('active');
}
</script>

<?php include 'includes/footer.php'; ?>
