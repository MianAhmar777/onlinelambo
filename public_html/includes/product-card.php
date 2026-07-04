<?php
// Expects: $p (product row array)
$slug = $p['category_slug'] ?? $p['cat_slug'] ?? '';
$catName = $p['category_name'] ?? $p['cat_name'] ?? $slug;
// avg_rating/review_count come from a LEFT JOIN on approved reviews in the
// query that built $p; both are null when a product has no reviews yet —
// show no rating at all then, rather than a fake default.
$stars = (int)round((float)($p['avg_rating'] ?? 0));
$rev_count = (int)($p['review_count'] ?? 0);
$price = isset($p['sale_price']) && $p['sale_price'] !== null ? (float)$p['sale_price'] : (float)$p['price'];
$comparePrice = isset($p['price']) && $p['sale_price'] ? (float)$p['price'] : null;
$is_sale = $comparePrice && $comparePrice > $price;
$imgUrl = productImageUrl($p['image'] ?? '', $slug);
$productSlug = $p['slug'] ?? '';
$isWishlisted = isInWishlist((int)$p['id']);
?>
<div class="product-card" onclick="window.location='/product.php?slug=<?= urlencode($productSlug) ?>'">
  <div class="product-card-img">
    <img src="<?= e($imgUrl) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
    <?php if ($p['is_featured'] ?? false): ?>
      <div style="position:absolute;top:10px;left:10px"><span class="badge badge-gold">Featured</span></div>
    <?php elseif ($is_sale): ?>
      <div style="position:absolute;top:10px;left:10px"><span class="badge badge-red">Sale</span></div>
    <?php endif; ?>
    <button class="product-wl-btn<?= $isWishlisted ? ' active' : '' ?>" onclick="event.stopPropagation();toggleWishlist(this,<?= (int)$p['id'] ?>)" aria-label="Wishlist">
      <i class="ti ti-heart"></i>
    </button>
  </div>
  <div class="product-body">
    <div class="product-category"><?= e($catName) ?></div>
    <div class="product-name"><?= e($p['name']) ?></div>
    <?php if ($rev_count > 0): ?>
      <div class="product-rating">
        <?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?>
        <span>(<?= $rev_count ?>)</span>
      </div>
    <?php endif; ?>
    <div class="product-price-row">
      <div>
        <span class="product-price"><?= formatPrice($price) ?></span>
        <?php if ($is_sale): ?>
          <span class="product-was"><?= formatPrice($comparePrice) ?></span>
        <?php endif; ?>
      </div>
      <button class="product-atc" onclick="event.stopPropagation();addToCart(<?= (int)$p['id'] ?>)" aria-label="Add to cart">
        <i class="ti ti-plus"></i> Add
      </button>
    </div>
  </div>
</div>
