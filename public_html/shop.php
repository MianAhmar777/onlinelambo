<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
requireCustomerLogin();

$catSlug     = sanitize($_GET['cat'] ?? '');
$subcatId    = (int)($_GET['subcat'] ?? 0);
$search      = sanitize($_GET['q'] ?? '');
$sort        = sanitize($_GET['sort'] ?? 'newest');
$minPrice    = (float)($_GET['min'] ?? 0);
$maxPrice    = (float)($_GET['max'] ?? 99999);
$page        = max(1, (int)($_GET['page'] ?? 1));
$perPage     = 12;
$offset      = ($page - 1) * $perPage;

$currentCat = null;
if ($catSlug) {
    $currentCat = DB::fetch("SELECT * FROM categories WHERE slug = ? AND is_active = 1", [$catSlug]);
}

// A sub-category is a tag (product_subcategories), separate from the single
// primary category above — resolved here so we can show its name in the toolbar.
$currentSubcat = null;
if ($subcatId) {
    $currentSubcat = DB::fetch("
        SELECT c.*, p.name AS parent_name FROM categories c
        JOIN categories p ON p.id = c.parent_id
        WHERE c.id = ? AND c.is_active = 1
    ", [$subcatId]);
    if (!$currentSubcat) $subcatId = 0;
}

// Products under a deactivated category should not appear even if the product itself is active.
$where = ["p.is_active = 1", "c.is_active = 1"];
$params = [];

if ($currentCat) {
    // Include products from this category plus every level of sub-category beneath it
    $catIds = array_merge([$currentCat['id']], getCategoryDescendantIds($currentCat['id']));
    $placeholders = implode(',', array_fill(0, count($catIds), '?'));
    $where[] = "p.category_id IN ($placeholders)";
    $params = array_merge($params, $catIds);
}
if ($subcatId) {
    $where[] = "p.id IN (SELECT product_id FROM product_subcategories WHERE subcategory_id = ?)";
    $params[] = $subcatId;
}
if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($minPrice > 0) { $where[] = "COALESCE(p.sale_price, p.price) >= ?"; $params[] = $minPrice; }
if ($maxPrice < 99999) { $where[] = "COALESCE(p.sale_price, p.price) <= ?"; $params[] = $maxPrice; }
if (!empty($_GET['featured'])) { $where[] = "p.is_featured = 1"; }

$whereStr = 'WHERE ' . implode(' AND ', $where);

$orderBy = match($sort) {
    'price_asc'  => "COALESCE(p.sale_price, p.price) ASC",
    'price_desc' => "COALESCE(p.sale_price, p.price) DESC",
    'name_asc'   => "p.name ASC",
    'popular'    => "p.views DESC",
    default      => "p.created_at DESC"
};

$totalCount = DB::fetch("SELECT COUNT(*) as c FROM products p JOIN categories c ON p.category_id = c.id $whereStr", $params)['c'];
$totalPages = max(1, (int)ceil($totalCount / $perPage));

$products = DB::fetchAll("
    SELECT p.*, c.name as cat_name, c.slug as cat_slug, rv.avg_rating, rv.review_count
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN (
        SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
        FROM reviews WHERE is_approved = 1 GROUP BY product_id
    ) rv ON rv.product_id = p.id
    $whereStr
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
", $params);

$categories = getTopLevelCategories();
$subcategoryGroups = getSubcategoriesGroupedByParent();
$pageTitle = ($currentCat ? e($currentCat['name']) . ' — ' : '') . 'Shop — OnlineLambo';
include 'includes/header.php';
?>

<div class="shop-page-header">
  <div class="container">
    <div class="breadcrumb shop-breadcrumb">
      <a href="/">Home</a><span class="sep">/</span>
      <span>Shop</span>
      <?php if ($currentCat):
        $crumbPath = getCategoryBreadcrumbPath($currentCat);
        $lastCrumbIdx = count($crumbPath) - 1;
      ?>
        <?php foreach ($crumbPath as $i => $_bc): ?>
          <span class="sep">/</span>
          <?php if ($i === $lastCrumbIdx): ?>
            <span><?= e($_bc['name']) ?></span>
          <?php else: ?>
            <a href="/shop.php?cat=<?= urlencode($_bc['slug']) ?>"><?= e($_bc['name']) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <h1><?= $currentCat ? e($currentCat['name']) : 'All Products' ?></h1>
    <p><?= $currentCat ? e($currentCat['description'] ?? '') : 'Browse our full catalog — real photos, premium quality.' ?></p>
  </div>
</div>

<section class="shop-page">
  <div class="container shop-page-inner">

    <button type="button" class="shop-filter-toggle" id="filterToggle" aria-expanded="false">
      <i class="ti ti-filter"></i> Filters
    </button>

    <div class="shop-page-layout">
      <aside class="shop-sidebar" id="shopSidebar">
        <form method="GET" action="shop.php" class="shop-filter-form">
          <?php if ($catSlug): ?><input type="hidden" name="cat" value="<?= e($catSlug) ?>"><?php endif; ?>
          <?php if ($subcatId): ?><input type="hidden" name="subcat" value="<?= $subcatId ?>"><?php endif; ?>
          <?php if ($search): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>

          <div class="shop-filter-block">
            <h3><i class="ti ti-category"></i> Categories</h3>
            <ul class="shop-cat-list">
              <li><a href="shop.php" class="<?= !$catSlug ? 'active' : '' ?>">All Products</a></li>
              <?php foreach ($categories as $cat): ?>
                <li>
                  <a href="shop.php?cat=<?= urlencode($cat['slug']) ?>" class="<?= $catSlug === $cat['slug'] ? 'active' : '' ?>">
                    <?= e($cat['name']) ?>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>

          <?php if (!empty($subcategoryGroups)): ?>
          <div class="shop-filter-block">
            <h3><i class="ti ti-tags"></i> Sub-Categories</h3>
            <?php foreach ($subcategoryGroups as $group): ?>
              <div class="shop-subcat-group">
                <div class="shop-subcat-parent"><?= e($group['parent_name']) ?></div>
                <ul class="shop-cat-list shop-subcat-list">
                  <?php foreach ($group['children'] as $sub): ?>
                    <li>
                      <a href="shop.php?subcat=<?= (int)$sub['id'] ?>" class="<?= $subcatId === (int)$sub['id'] ? 'active' : '' ?>">
                        <?= e($sub['name']) ?>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <div class="shop-filter-block">
            <h3><i class="ti ti-currency-dollar"></i> Price Range</h3>
            <div class="shop-price-row">
              <input type="number" name="min" placeholder="Min $" value="<?= $minPrice > 0 ? e((string)$minPrice) : '' ?>" class="form-control" min="0" step="0.01">
              <span>—</span>
              <input type="number" name="max" placeholder="Max $" value="<?= $maxPrice < 99999 ? e((string)$maxPrice) : '' ?>" class="form-control" min="0" step="0.01">
            </div>
          </div>

          <div class="shop-filter-block">
            <h3><i class="ti ti-star"></i> Quick Filters</h3>
            <label class="shop-check">
              <input type="checkbox" name="featured" value="1" <?= !empty($_GET['featured']) ? 'checked' : '' ?>>
              Featured only
            </label>
          </div>

          <button type="submit" class="btn-glow shop-apply-btn"><i class="ti ti-check"></i> Apply Filters</button>
          <a href="shop.php" class="btn-glass shop-reset-btn">Reset</a>
        </form>
      </aside>

      <div class="shop-main">
        <div class="shop-toolbar">
          <div class="shop-result-count">
            <strong><?= number_format($totalCount) ?></strong> product<?= $totalCount !== 1 ? 's' : '' ?> found
            <?php if ($search): ?><span class="shop-search-tag">"<?= e($search) ?>"</span><?php endif; ?>
            <?php if ($currentSubcat): ?>
              <span class="shop-search-tag">
                <?= e($currentSubcat['parent_name']) ?> › <?= e($currentSubcat['name']) ?>
                <a href="shop.php?<?= e(http_build_query(array_diff_key($_GET, ['subcat' => '']))) ?>" title="Clear sub-category filter">✕</a>
              </span>
            <?php endif; ?>
          </div>
          <select class="shop-sort-select" id="shopSort">
            <?php
            $sorts = ['newest'=>'Newest First','popular'=>'Most Popular','price_asc'=>'Price: Low to High','price_desc'=>'Price: High to Low','name_asc'=>'Name A–Z'];
            foreach ($sorts as $val => $label): ?>
              <option value="<?= $val ?>" <?= $sort === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if ($products): ?>
          <div class="product-grid shop-product-grid">
            <?php foreach ($products as $p): ?>
              <?php include 'includes/product-card.php'; ?>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="shop-empty">
            <i class="ti ti-search-off"></i>
            <h3>No products found</h3>
            <p>Try changing filters or browse all products.</p>
            <a href="shop.php" class="btn-glow">Browse All</a>
          </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
          <nav class="shop-pagination" aria-label="Pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++):
              $qp = array_merge($_GET, ['page' => $i]);
              ?>
              <a href="shop.php?<?= e(http_build_query($qp)) ?>" class="shop-page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
          </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<script>
document.getElementById('filterToggle')?.addEventListener('click', function() {
  const sb = document.getElementById('shopSidebar');
  const open = sb.classList.toggle('open');
  this.setAttribute('aria-expanded', open ? 'true' : 'false');
});
// fix sort dropdown
document.querySelector('.shop-sort-select')?.addEventListener('change', function() {
  const u = new URL(window.location.href);
  u.searchParams.set('sort', this.value);
  u.searchParams.delete('page');
  window.location.href = u.toString();
});
</script>

<?php include 'includes/footer.php'; ?>
