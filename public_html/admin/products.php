<?php
require_once dirname(__DIR__) . '/admin/includes/admin-auth.php';
requireAdmin();

$action = sanitize($_GET['action'] ?? 'list');
$msg = '';
$msgType = 'success';

// --- HANDLE POST (Add/Edit) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }

    // --- BULK ACTION ---
    if (!empty($_POST['bulk_action']) && !empty($_POST['selected_ids'])) {
        $bulkAction = sanitize($_POST['bulk_action']);
        $ids = array_filter(array_map('intval', (array)$_POST['selected_ids']));
        if ($ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            if ($bulkAction === 'activate') {
                DB::query("UPDATE products SET is_active=1 WHERE id IN ($placeholders)", $ids);
                $_SESSION['admin_flash'] = ['msg' => count($ids) . ' products activated.', 'type' => 'success'];
            } elseif ($bulkAction === 'deactivate') {
                DB::query("UPDATE products SET is_active=0 WHERE id IN ($placeholders)", $ids);
                $_SESSION['admin_flash'] = ['msg' => count($ids) . ' products hidden.', 'type' => 'success'];
            } elseif ($bulkAction === 'delete') {
                DB::query("DELETE FROM products WHERE id IN ($placeholders)", $ids);
                $_SESSION['admin_flash'] = ['msg' => count($ids) . ' products deleted.', 'type' => 'success'];
            }
        }
        redirect(ADMIN_URL . '/products.php?' . http_build_query(array_filter([
            'q'     => $_GET['q'] ?? '',
            'cat'   => $_GET['cat'] ?? '',
            'stock' => $_GET['stock'] ?? '',
            'page'  => $_GET['page'] ?? '',
        ])));
    }

    // --- QUICK STOCK UPDATE ---
    if (isset($_POST['quick_stock'])) {
        $id    = (int)($_POST['id'] ?? 0);
        $stock = max(0, (int)$_POST['quick_stock']);
        if ($id) {
            DB::query("UPDATE products SET stock_qty=? WHERE id=?", [$stock, $id]);
        }
        redirect(ADMIN_URL . '/products.php?' . http_build_query(array_filter([
            'q'     => $_GET['q'] ?? '',
            'cat'   => $_GET['cat'] ?? '',
            'stock' => $_GET['stock'] ?? '',
            'page'  => $_GET['page'] ?? '',
        ])));
    }

    // --- ADD / EDIT ---
    $id         = (int)($_POST['id'] ?? 0);
    $catId      = (int)($_POST['category_id'] ?? 0);
    $name       = sanitize($_POST['name'] ?? '');
    $slug       = slug($name);
    $desc       = sanitize($_POST['description'] ?? '');
    $shortDesc  = sanitize($_POST['short_description'] ?? '');
    $price      = (float)($_POST['price'] ?? 0);
    $salePrice  = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
    $stock      = (int)($_POST['stock_qty'] ?? 0);
    $sku        = sanitize($_POST['sku'] ?? '');
    $brand      = !empty($_POST['brand']) ? sanitize($_POST['brand']) : null;
    $flavor     = !empty($_POST['flavor']) ? sanitize($_POST['flavor']) : null;
    $nicotine   = !empty($_POST['nicotine_level']) ? sanitize($_POST['nicotine_level']) : null;
    $strength   = !empty($_POST['strength']) ? sanitize($_POST['strength']) : null;
    $weight     = !empty($_POST['weight']) ? sanitize($_POST['weight']) : null;
    $featured   = !empty($_POST['is_featured']) ? 1 : 0;
    $active     = !empty($_POST['is_active']) ? 1 : 0;

    // Validate sale price < regular price
    if ($salePrice !== null && $salePrice >= $price) {
        $_SESSION['admin_flash'] = ['msg' => 'Sale price must be less than the regular price.', 'type' => 'error'];
        redirect(ADMIN_URL . '/products.php?action=' . ($id > 0 ? 'edit&id=' . $id : 'add'));
    }

    // Handle image upload — secure: MIME-validated, random name, safe folder
    $image = sanitize($_POST['current_image'] ?? 'default-product.jpg');
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowedMime = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($_FILES['image']['tmp_name']);
        $imgInfo  = @getimagesize($_FILES['image']['tmp_name']);

        if (isset($allowedMime[$realMime]) && $imgInfo !== false) {
            $ext     = $allowedMime[$realMime];
            $destDir = UPLOADS_DIR . 'products/';
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            $newName    = bin2hex(random_bytes(16)) . '.' . $ext;
            $uploadPath = $destDir . $newName;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
                @chmod($uploadPath, 0644);
                $image = $newName;
            } else {
                $_SESSION['admin_flash'] = ['msg' => 'Image upload failed (could not save file).', 'type' => 'error'];
            }
        } else {
            $_SESSION['admin_flash'] = ['msg' => 'Invalid image. Allowed: JPG, PNG, WEBP.', 'type' => 'error'];
            redirect(ADMIN_URL . '/products.php?action=' . ($id > 0 ? 'edit&id=' . $id : 'add'));
        }
    }

    // Sub-categories: only IDs that are actually sub-categories (level > 0)
    // survive inside saveProductSubcategories() itself, so a tampered form
    // submission can't tag a product under a top-level category.
    $subcategoryIds = array_map('intval', (array)($_POST['subcategory_ids'] ?? []));

    if ($id > 0) {
        $existing = DB::fetch("SELECT id FROM products WHERE slug = ? AND id != ?", [$slug, $id]);
        if ($existing) $slug .= '-' . $id;
        DB::query("UPDATE products SET category_id=?,name=?,slug=?,description=?,short_description=?,price=?,sale_price=?,stock_qty=?,sku=?,image=?,brand=?,flavor=?,nicotine_level=?,strength=?,weight=?,is_featured=?,is_active=? WHERE id=?",
            [$catId,$name,$slug,$desc,$shortDesc,$price,$salePrice,$stock,$sku,$image,$brand,$flavor,$nicotine,$strength,$weight,$featured,$active,$id]);
        saveProductSubcategories($id, $subcategoryIds);
        $msg = 'Product updated successfully!';
    } else {
        $existing = DB::fetch("SELECT id FROM products WHERE slug = ?", [$slug]);
        if ($existing) $slug .= '-' . time();
        DB::query("INSERT INTO products (category_id,name,slug,description,short_description,price,sale_price,stock_qty,sku,image,brand,flavor,nicotine_level,strength,weight,is_featured,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [$catId,$name,$slug,$desc,$shortDesc,$price,$salePrice,$stock,$sku,$image,$brand,$flavor,$nicotine,$strength,$weight,$featured,$active]);
        saveProductSubcategories((int)DB::lastInsertId(), $subcategoryIds);
        $msg = 'Product added successfully!';
    }
    $_SESSION['admin_flash'] = ['msg' => $msg, 'type' => 'success'];
    redirect(ADMIN_URL . '/products.php');
}

// --- DELETE (POST + CSRF only) ---
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    DB::query("DELETE FROM products WHERE id = ?", [$id]);
    $_SESSION['admin_flash'] = ['msg' => 'Product deleted.', 'type' => 'success'];
    redirect(ADMIN_URL . '/products.php');
}

// --- TOGGLE (POST + CSRF only) ---
if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    DB::query("UPDATE products SET is_active = NOT is_active WHERE id = ?", [$id]);
    redirect(ADMIN_URL . '/products.php?' . http_build_query(array_filter([
        'q'     => $_GET['q'] ?? '',
        'cat'   => $_GET['cat'] ?? '',
        'stock' => $_GET['stock'] ?? '',
        'page'  => $_GET['page'] ?? '',
    ])));
}

// For add/edit form
$editProduct = null;
$editProductSubcategoryIds = [];
if ($action === 'edit' && isset($_GET['id'])) {
    $editProduct = DB::fetch("SELECT * FROM products WHERE id = ?", [(int)$_GET['id']]);
    if (!$editProduct) redirect(ADMIN_URL . '/products.php');
    $editProductSubcategoryIds = getProductSubcategoryIds((int)$editProduct['id']);
}
$categories = getCategories();

// Flatten the (up to 3-level) category tree into a single indent-ordered list,
// so the "Category" picker can offer every level — not just direct children.
$catById = [];
foreach ($categories as $c) { $catById[(int)$c['id']] = $c; }
$childrenOf = [];
foreach ($categories as $c) {
    if (!empty($c['parent_id'])) $childrenOf[(int)$c['parent_id']][] = (int)$c['id'];
}
$flattenCategories = function (array $ids) use (&$flattenCategories, $catById, $childrenOf): array {
    usort($ids, fn($a, $b) => [$catById[$a]['sort_order'], $catById[$a]['name']] <=> [$catById[$b]['sort_order'], $catById[$b]['name']]);
    $out = [];
    foreach ($ids as $id) {
        $out[] = $catById[$id];
        if (!empty($childrenOf[$id])) {
            $out = array_merge($out, $flattenCategories($childrenOf[$id]));
        }
    }
    return $out;
};
$topIds = [];
foreach ($categories as $c) { if (empty($c['parent_id'])) $topIds[] = (int)$c['id']; }
$categoryOptions = $flattenCategories($topIds);

// Sub-categories (level > 0), grouped by parent — for the "Assign Sub-Categories" checkbox list.
$subcategoryGroups = getSubcategoriesGroupedByParent();

// Pagination & filters
$search      = sanitize($_GET['q'] ?? '');
$catFilter   = (int)($_GET['cat'] ?? 0);
$stockFilter = sanitize($_GET['stock'] ?? '');
$page        = max(1, (int)($_GET['page'] ?? 1));
$perPage     = 20;

// Sorting
$allowedSort = ['name','price','stock_qty','created_at'];
$sort    = in_array($_GET['sort'] ?? '', $allowedSort) ? $_GET['sort'] : 'created_at';
$dir     = (($_GET['dir'] ?? 'desc') === 'asc') ? 'asc' : 'desc';
$nextDir = $dir === 'asc' ? 'desc' : 'asc';

$where  = ["1=1"];
$params = [];
if ($search)      { $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($catFilter)   { $where[] = "p.category_id = ?"; $params[] = $catFilter; }
if ($stockFilter === 'low') { $where[] = "p.stock_qty < 5"; }
if ($stockFilter === 'out') { $where[] = "p.stock_qty = 0"; }
$whereStr = implode(' AND ', $where);

$total      = DB::fetch("SELECT COUNT(*) as c FROM products p WHERE $whereStr", $params)['c'];
$totalPages = max(1, (int)ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$products = DB::fetchAll(
    "SELECT p.*, c.name as cat_name, catparent.name as cat_parent_name
     FROM products p
     JOIN categories c ON p.category_id = c.id
     LEFT JOIN categories catparent ON catparent.id = c.parent_id
     WHERE $whereStr ORDER BY p.$sort $dir LIMIT $perPage OFFSET $offset",
    $params
);

$adminPageTitle = ($action === 'add') ? 'Add Product' : (($action === 'edit') ? 'Edit Product' : 'Products');
include dirname(__DIR__) . '/admin/includes/admin-header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ==================== ADD / EDIT FORM ==================== -->
<div class="card">
  <div class="card-header">
    <h2><?= $action === 'edit' ? '✏️ Edit Product' : '➕ Add New Product' ?></h2>
    <a href="products.php" class="btn btn-outline btn-sm">← Back to Products</a>
  </div>

  <form method="POST" enctype="multipart/form-data" id="product-form" novalidate>
    <?= csrf_token() ?>
    <?php if ($editProduct): ?>
      <input type="hidden" name="id" value="<?= $editProduct['id'] ?>">
      <input type="hidden" name="current_image" value="<?= e($editProduct['image']) ?>">
    <?php endif; ?>

    <!-- Name + Category -->
    <div class="form-row-3">
      <div class="form-group" style="grid-column:span 2">
        <label class="form-label">Product Name <span style="color:var(--red)">*</span></label>
        <input type="text" name="name" id="prod-name" class="form-control" required
               value="<?= e($editProduct['name'] ?? '') ?>" placeholder="e.g. Blue Razz Ice 5000 Puffs">
        <div style="font-size:11px;color:var(--admin-muted);margin-top:4px">
          Slug: <span id="slug-preview" style="color:var(--admin-gold)"><?= e($editProduct['slug'] ?? '') ?></span>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Category <span style="color:var(--red)">*</span></label>
        <select name="category_id" class="form-control" required>
          <option value="">Select category...</option>
          <?php foreach ($categoryOptions as $opt): ?>
            <option value="<?= $opt['id'] ?>" <?= ($editProduct['category_id'] ?? 0) == $opt['id'] ? 'selected' : '' ?>>
              <?= str_repeat('&nbsp;&nbsp;', (int)$opt['level']) ?><?= $opt['level'] > 0 ? '↳ ' : '' ?><?= e($opt['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Sub-Categories (many-to-many; independent of the single primary Category above) -->
    <div class="form-group">
      <label class="form-label">Sub-Categories
        <span style="font-weight:400;color:var(--admin-muted);font-size:11px">(optional — a product can have several)</span>
      </label>
      <?php if (empty($subcategoryGroups)): ?>
        <div class="form-control" style="background:rgba(255,255,255,.03);cursor:default;color:var(--admin-muted)">
          No sub-categories exist yet. Create some under <a href="categories.php" style="color:var(--admin-gold)">Categories</a> first.
        </div>
      <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;padding:14px;background:rgba(255,255,255,.03);border-radius:10px;border:1px solid var(--admin-border)">
          <?php foreach ($subcategoryGroups as $group): ?>
            <div>
              <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--admin-muted);margin-bottom:6px"><?= e($group['parent_name']) ?></div>
              <?php foreach ($group['children'] as $sub): ?>
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;padding:3px 0;cursor:pointer">
                  <input type="checkbox" name="subcategory_ids[]" value="<?= $sub['id'] ?>"
                         <?= in_array((int)$sub['id'], $editProductSubcategoryIds, true) ? 'checked' : '' ?>>
                  <?= e($sub['name']) ?>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Descriptions -->
    <div class="form-group">
      <label class="form-label">Short Description
        <span style="font-weight:400;color:var(--admin-muted);font-size:11px">(shown in listings)</span>
      </label>
      <input type="text" name="short_description" class="form-control" id="short-desc-input"
             maxlength="200" value="<?= e($editProduct['short_description'] ?? '') ?>"
             placeholder="One-line summary for product cards">
      <div style="font-size:11px;color:var(--admin-muted);margin-top:4px;text-align:right">
        <span id="short-desc-count"><?= strlen($editProduct['short_description'] ?? '') ?></span>/200
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Full Description</label>
      <textarea name="description" class="form-control" rows="5"
                placeholder="Detailed product description..."><?= e($editProduct['description'] ?? '') ?></textarea>
    </div>

    <!-- Pricing + Stock -->
    <div class="form-row-3">
      <div class="form-group">
        <label class="form-label">Regular Price ($) <span style="color:var(--red)">*</span></label>
        <input type="number" name="price" id="price-input" class="form-control" step="0.01" min="0" required
               value="<?= e($editProduct['price'] ?? '') ?>" placeholder="0.00">
      </div>
      <div class="form-group">
        <label class="form-label">Sale Price ($)
          <span style="font-weight:400;color:var(--admin-muted);font-size:11px">(optional)</span>
        </label>
        <input type="number" name="sale_price" id="sale-price-input" class="form-control" step="0.01" min="0"
               value="<?= e($editProduct['sale_price'] ?? '') ?>" placeholder="0.00">
        <div id="sale-price-warn" style="display:none;font-size:11px;color:#f87171;margin-top:4px">
          ⚠ Sale price must be less than regular price
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Stock Qty</label>
        <input type="number" name="stock_qty" class="form-control" min="0"
               value="<?= e($editProduct['stock_qty'] ?? 0) ?>">
      </div>
    </div>

    <!-- SKU + Brand + Flavor -->
    <div class="form-row-3">
      <div class="form-group">
        <label class="form-label">SKU</label>
        <input type="text" name="sku" id="sku-input" class="form-control"
               value="<?= e($editProduct['sku'] ?? '') ?>" placeholder="Auto-generated if blank">
      </div>
      <div class="form-group">
        <label class="form-label">Brand</label>
        <input type="text" name="brand" class="form-control"
               value="<?= e($editProduct['brand'] ?? '') ?>" placeholder="e.g. Elf Bar">
      </div>
      <div class="form-group">
        <label class="form-label">Flavor</label>
        <input type="text" name="flavor" class="form-control"
               value="<?= e($editProduct['flavor'] ?? '') ?>" placeholder="e.g. Blue Razz Ice">
      </div>
    </div>

    <!-- Vape-specific fields -->
    <div class="form-row-3">
      <div class="form-group">
        <label class="form-label">Nicotine Level</label>
        <input type="text" name="nicotine_level" class="form-control" placeholder="e.g. 5%"
               value="<?= e($editProduct['nicotine_level'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Strength</label>
        <input type="text" name="strength" class="form-control" placeholder="e.g. 500mg"
               value="<?= e($editProduct['strength'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Weight / Volume</label>
        <input type="text" name="weight" class="form-control" placeholder="e.g. 30ml"
               value="<?= e($editProduct['weight'] ?? '') ?>">
      </div>
    </div>

    <!-- Image upload with live preview -->
    <div class="form-group">
      <label class="form-label">Product Image</label>
      <div class="img-preview-box" id="img-preview-box">
        <img id="img-preview" src="<?php
          if (!empty($editProduct['image']) && $editProduct['image'] !== 'default-product.jpg')
              echo e(productImageUrl($editProduct['image']));
          else
              echo 'data:image/svg+xml,' . urlencode('<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60"><rect fill="#1c1c2e" width="60" height="60" rx="8"/><text x="50%" y="54%" text-anchor="middle" fill="#444" font-size="26" dy=".1em">📦</text></svg>');
        ?>" style="width:60px;height:60px;object-fit:cover;border-radius:8px;border:1px solid var(--admin-border)">
        <div>
          <div id="img-preview-name" style="font-size:13px;color:var(--admin-text);font-weight:500">
            <?= !empty($editProduct['image']) && $editProduct['image'] !== 'default-product.jpg' ? e($editProduct['image']) : 'No image selected' ?>
          </div>
          <div style="font-size:11px;color:var(--admin-muted);margin-top:3px">JPG, PNG, or WEBP · Max 5MB</div>
          <label style="display:inline-block;margin-top:8px;cursor:pointer">
            <span class="btn btn-outline btn-sm" style="cursor:pointer">Choose Image</span>
            <input type="file" name="image" id="img-file-input" accept="image/jpeg,image/png,image/webp"
                   style="display:none">
          </label>
        </div>
      </div>
    </div>

    <!-- Toggles -->
    <div style="display:flex;gap:24px;margin-bottom:24px;padding:16px;background:rgba(255,255,255,0.03);border-radius:10px;border:1px solid var(--admin-border)">
      <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:14px">
        <input type="checkbox" name="is_featured" value="1"
               <?= !empty($editProduct['is_featured']) ? 'checked' : '' ?>>
        <span>⭐ Featured Product</span>
        <span style="font-size:11px;color:var(--admin-muted)">(shown on homepage)</span>
      </label>
      <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:14px">
        <input type="checkbox" name="is_active" value="1"
               <?= ($editProduct['is_active'] ?? 1) ? 'checked' : '' ?>>
        <span>✓ Active</span>
        <span style="font-size:11px;color:var(--admin-muted)">(visible in store)</span>
      </label>
    </div>

    <div style="display:flex;gap:12px">
      <button type="submit" class="btn btn-primary">
        <?= $action === 'edit' ? '💾 Update Product' : '➕ Add Product' ?>
      </button>
      <a href="products.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<script>
// Live slug preview
(function(){
  const nameEl = document.getElementById('prod-name');
  const slugEl = document.getElementById('slug-preview');
  if (!nameEl || !slugEl) return;
  nameEl.addEventListener('input', function(){
    slugEl.textContent = this.value.toLowerCase()
      .replace(/[^a-z0-9\s-]/g,'').trim().replace(/\s+/g,'-');
  });
})();

// Short description char count
(function(){
  const inp = document.getElementById('short-desc-input');
  const cnt = document.getElementById('short-desc-count');
  if (!inp || !cnt) return;
  inp.addEventListener('input', function(){ cnt.textContent = this.value.length; });
})();

// Sale price validation warning
(function(){
  const priceEl     = document.getElementById('price-input');
  const salePriceEl = document.getElementById('sale-price-input');
  const warn        = document.getElementById('sale-price-warn');
  function check() {
    if (!salePriceEl.value) { warn.style.display='none'; return; }
    warn.style.display = (+salePriceEl.value >= +priceEl.value) ? 'block' : 'none';
  }
  if (priceEl && salePriceEl) {
    priceEl.addEventListener('input', check);
    salePriceEl.addEventListener('input', check);
  }
})();

// Live image preview
(function(){
  const inp     = document.getElementById('img-file-input');
  const preview = document.getElementById('img-preview');
  const name    = document.getElementById('img-preview-name');
  if (!inp) return;
  inp.addEventListener('change', function(){
    const file = this.files[0];
    if (!file) return;
    name.textContent = file.name + ' (' + (file.size/1024).toFixed(1) + ' KB)';
    const reader = new FileReader();
    reader.onload = e => { preview.src = e.target.result; };
    reader.readAsDataURL(file);
  });
})();
</script>

<?php else: ?>
<!-- ==================== PRODUCT LIST ==================== -->
<div class="card">
  <div class="card-header">
    <h2>All Products <span style="color:var(--admin-muted);font-size:14px;font-weight:400">(<?= $total ?>)</span></h2>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap" id="filter-form">
        <input type="text" name="q" placeholder="Search name, SKU, brand..." value="<?= e($search) ?>"
               class="search-input" style="padding:6px 10px;min-width:180px">
        <select name="cat" class="search-input" style="padding:6px 10px">
          <option value="">All Categories</option>
          <?php foreach ($categoryOptions as $opt): ?>
            <option value="<?= $opt['id'] ?>" <?= $catFilter==$opt['id']?'selected':'' ?>>
              <?= str_repeat('&nbsp;&nbsp;', (int)$opt['level']) ?><?= $opt['level'] > 0 ? '↳ ' : '' ?><?= e($opt['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="stock" class="search-input" style="padding:6px 10px">
          <option value="">All Stock</option>
          <option value="low"  <?= $stockFilter==='low'?'selected':'' ?>>Low (&lt;5)</option>
          <option value="out"  <?= $stockFilter==='out'?'selected':'' ?>>Out of Stock</option>
        </select>
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <input type="hidden" name="dir"  value="<?= e($dir) ?>">
        <button type="submit" class="btn btn-outline btn-sm">Filter</button>
        <?php if ($search || $catFilter || $stockFilter): ?>
          <a href="products.php" class="btn btn-outline btn-sm" style="color:#f87171">✕ Clear</a>
        <?php endif; ?>
      </form>
      <a href="products.php?action=add" class="btn btn-primary btn-sm">+ Add Product</a>
    </div>
  </div>

  <!-- Bulk action bar (shown when items are selected) -->
  <div class="bulk-bar" id="bulk-bar">
    <span id="bulk-count">0</span> selected &nbsp;
    <form method="POST" id="bulk-form" style="display:inline;margin:0">
      <?= csrf_token() ?>
      <div id="bulk-ids-container"></div>
      <input type="hidden" name="bulk_action" id="bulk-action-input">
      <button type="button" class="btn btn-outline btn-sm" onclick="bulkDo('activate')">Activate</button>
      <button type="button" class="btn btn-outline btn-sm" onclick="bulkDo('deactivate')">Hide</button>
      <button type="button" class="btn btn-danger btn-sm" onclick="bulkDo('delete')">Delete</button>
    </form>
    <button type="button" class="btn btn-ghost btn-sm" onclick="clearSelection()">✕ Deselect all</button>
  </div>

  <?php
    // Helper for sortable header links
    function sortLink(string $col, string $label, string $currentSort, string $currentDir, string $nextDir, array $extra): string {
        $isActive = $currentSort === $col;
        $icon = $isActive ? ($currentDir === 'asc' ? ' ↑' : ' ↓') : '';
        $params = array_merge($extra, ['sort' => $col, 'dir' => $isActive ? $nextDir : 'asc']);
        return '<a href="products.php?' . htmlspecialchars(http_build_query(array_filter($params))) . '" class="sort-link' . ($isActive?' active':'') . '">' . htmlspecialchars($label) . $icon . '</a>';
    }
    $sortExtra = array_filter(['q' => $search, 'cat' => $catFilter ?: '', 'stock' => $stockFilter]);
  ?>

  <table class="data-table" id="products-table">
    <thead>
      <tr>
        <th style="width:36px"><input type="checkbox" id="select-all" title="Select all"></th>
        <th>Image</th>
        <th><?= sortLink('name', 'Name / SKU', $sort, $dir, $nextDir, $sortExtra) ?></th>
        <th>Category</th>
        <th><?= sortLink('price', 'Price', $sort, $dir, $nextDir, $sortExtra) ?></th>
        <th><?= sortLink('stock_qty', 'Stock', $sort, $dir, $nextDir, $sortExtra) ?></th>
        <th>Featured</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p): ?>
        <?php
        $imgSrc = !empty($p['image']) && $p['image'] !== 'default-product.jpg'
            ? e(productImageUrl($p['image']))
            : 'data:image/svg+xml,' . urlencode('<svg xmlns="http://www.w3.org/2000/svg" width="44" height="44"><rect fill="#1c1c2e" width="44" height="44" rx="8"/><text x="50%" y="54%" text-anchor="middle" fill="#444" font-size="20" dy=".1em">📦</text></svg>');
        ?>
        <tr>
          <td><input type="checkbox" class="row-check" data-id="<?= $p['id'] ?>"></td>
          <td><img src="<?= $imgSrc ?>" class="product-img-thumb" alt=""></td>
          <td>
            <div style="font-weight:600;font-size:13px"><?= e($p['name']) ?></div>
            <div style="font-size:11px;color:var(--admin-muted)"><?= e($p['sku'] ?? '—') ?> · <?= e($p['brand'] ?? '—') ?></div>
          </td>
          <td style="font-size:12px">
            <?php if (!empty($p['cat_parent_name'])): ?>
              <span style="color:var(--admin-muted)"><?= e($p['cat_parent_name']) ?> ›</span> <?= e($p['cat_name']) ?>
            <?php else: ?>
              <?= e($p['cat_name']) ?>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($p['sale_price']): ?>
              <div style="color:var(--green);font-weight:600;font-size:13px"><?= formatPrice($p['sale_price']) ?></div>
              <div style="text-decoration:line-through;color:var(--admin-muted);font-size:11px"><?= formatPrice($p['price']) ?></div>
            <?php else: ?>
              <div style="font-size:13px"><?= formatPrice($p['price']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <!-- Inline stock quick-edit: click number to edit -->
            <form method="POST" class="stock-quick-form" style="display:inline">
              <?= csrf_token() ?>
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <span class="stock-val" title="Click to edit"
                    style="color:<?= $p['stock_qty'] === 0 ? '#f87171' : ($p['stock_qty'] < 5 ? '#fb923c' : '#4ade80') ?>"
                    onclick="startStockEdit(this)">
                <?= $p['stock_qty'] ?>
              </span>
              <input type="number" name="quick_stock" class="stock-edit-input"
                     value="<?= $p['stock_qty'] ?>" min="0" style="display:none"
                     onblur="cancelStockEdit(this)" onkeydown="stockKeyDown(event, this)">
            </form>
          </td>
          <td style="text-align:center"><?= $p['is_featured'] ? '<span title="Featured">⭐</span>' : '<span style="color:var(--admin-muted)">—</span>' ?></td>
          <td>
            <span class="badge badge-<?= $p['is_active'] ? 'active' : 'inactive' ?>">
              <?= $p['is_active'] ? 'Active' : 'Hidden' ?>
            </span>
          </td>
          <td>
            <div style="display:flex;gap:5px;align-items:center">
              <a href="products.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-outline btn-sm" title="Edit">✏️</a>
              <form method="POST" action="products.php?action=toggle&<?= http_build_query(array_filter(['q'=>$search,'cat'=>$catFilter?:'','stock'=>$stockFilter,'page'=>$page>1?$page:''])) ?>" style="display:inline;margin:0">
                <?= csrf_token() ?>
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm"
                        title="<?= $p['is_active'] ? 'Hide product' : 'Show product' ?>">
                  <?= $p['is_active'] ? '🙈' : '👁️' ?>
                </button>
              </form>
              <form method="POST" action="products.php?action=delete" style="display:inline;margin:0"
                    onsubmit="return confirm('Delete «<?= e(addslashes($p['name'])) ?>»? This cannot be undone.')">
                <?= csrf_token() ?>
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm" title="Delete">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($products)): ?>
        <tr>
          <td colspan="9" style="text-align:center;padding:48px 20px;color:var(--admin-muted)">
            <div style="font-size:36px;margin-bottom:10px">📦</div>
            <div style="font-size:15px;font-weight:500">No products found</div>
            <?php if ($search || $catFilter || $stockFilter): ?>
              <div style="margin-top:6px;font-size:13px">Try adjusting your filters or <a href="products.php" style="color:var(--admin-gold)">clear them</a></div>
            <?php else: ?>
              <div style="margin-top:10px"><a href="products.php?action=add" class="btn btn-primary btn-sm">+ Add your first product</a></div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
    <div style="display:flex;justify-content:space-between;align-items:center;padding:16px 4px 4px">
      <div style="font-size:12px;color:var(--admin-muted)">
        Showing <?= $offset+1 ?>–<?= min($offset+$perPage, $total) ?> of <?= $total ?>
      </div>
      <div style="display:flex;gap:6px">
        <?php
          $baseParams = array_filter(['q'=>$search,'cat'=>$catFilter?:'','stock'=>$stockFilter,'sort'=>$sort,'dir'=>$dir]);
          // Show at most 7 page numbers with ellipsis
          $range = [];
          for ($i = 1; $i <= $totalPages; $i++) {
            if ($i===1 || $i===$totalPages || abs($i-$page)<=2) $range[] = $i;
            elseif (end($range) !== '…') $range[] = '…';
          }
          foreach ($range as $pg):
            if ($pg === '…'): ?>
              <span style="padding:5px 4px;color:var(--admin-muted)">…</span>
            <?php else:
              $qp = array_merge($baseParams, ['page' => $pg]); ?>
              <a href="products.php?<?= htmlspecialchars(http_build_query($qp)) ?>"
                 style="padding:5px 10px;border-radius:7px;font-size:12px;text-decoration:none;
                        background:<?= $pg===$page ? 'var(--admin-gold)' : 'rgba(255,255,255,0.06)' ?>;
                        color:<?= $pg===$page ? '#0a0a12' : 'var(--admin-muted)' ?>;
                        font-weight:<?= $pg===$page ? '700' : '400' ?>">
                <?= $pg ?>
              </a>
        <?php endif; endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
// Select-all / bulk action logic
const selectAll  = document.getElementById('select-all');
const bulkBar    = document.getElementById('bulk-bar');
const bulkCount  = document.getElementById('bulk-count');
const bulkIds    = document.getElementById('bulk-ids-container');
const bulkAction = document.getElementById('bulk-action-input');
const bulkForm   = document.getElementById('bulk-form');

function updateBulkBar() {
  const checked = document.querySelectorAll('.row-check:checked');
  if (checked.length > 0) {
    bulkBar.classList.add('visible');
    bulkCount.textContent = checked.length;
  } else {
    bulkBar.classList.remove('visible');
  }
}

selectAll && selectAll.addEventListener('change', function(){
  document.querySelectorAll('.row-check').forEach(c => c.checked = this.checked);
  updateBulkBar();
});

document.querySelectorAll('.row-check').forEach(c => {
  c.addEventListener('change', function(){
    selectAll.checked = document.querySelectorAll('.row-check:not(:checked)').length === 0;
    updateBulkBar();
  });
});

function bulkDo(action) {
  const checked = document.querySelectorAll('.row-check:checked');
  if (!checked.length) return;
  if (action === 'delete' && !confirm('Delete ' + checked.length + ' products? This cannot be undone.')) return;
  bulkIds.innerHTML = '';
  checked.forEach(c => {
    const inp = document.createElement('input');
    inp.type = 'hidden'; inp.name = 'selected_ids[]'; inp.value = c.dataset.id;
    bulkIds.appendChild(inp);
  });
  bulkAction.value = action;
  bulkForm.submit();
}

function clearSelection() {
  document.querySelectorAll('.row-check').forEach(c => c.checked = false);
  if (selectAll) selectAll.checked = false;
  updateBulkBar();
}

// Inline stock quick-edit
function startStockEdit(span) {
  const input = span.nextElementSibling;
  span.style.display = 'none';
  input.style.display = 'inline-block';
  input.focus();
  input.select();
}

function cancelStockEdit(input) {
  const span = input.previousElementSibling;
  span.style.display = '';
  input.style.display = 'none';
}

function stockKeyDown(event, input) {
  if (event.key === 'Enter') {
    event.preventDefault();
    input.closest('form').submit();
  }
  if (event.key === 'Escape') {
    cancelStockEdit(input);
  }
}
</script>
<?php endif; ?>

<?php include dirname(__DIR__) . '/admin/includes/admin-footer.php'; ?>
