<?php
require_once '../includes/config.php';
require_once 'includes/admin-auth.php';
requireAdmin();

$db = DB::getInstance();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$errors = [];
$success = '';

const MAX_CATEGORY_LEVEL = 2; // 0 = top-level, 1 = sub-category, 2 = sub-sub-category (3 levels total)

// Categories eligible to be picked as a "Parent Category" (can't nest past MAX_CATEGORY_LEVEL)
$parentOptionsAll = $db->query(
    "SELECT id, name, level, parent_id FROM categories WHERE level < ? AND is_active = 1 ORDER BY sort_order ASC, name ASC",
    [MAX_CATEGORY_LEVEL]
)->fetchAll();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $parent_id = ($_POST['parent_id'] ?? '') !== '' ? (int)$_POST['parent_id'] : null;
    $formId = (($_POST['form_action'] ?? '') === 'edit') ? $id : 0;

    if (empty($name)) $errors[] = 'Category name is required.';
    if ($parent_id !== null && $formId && $parent_id === $formId) {
        $errors[] = 'A category cannot be its own parent.';
    }

    $parentCat = null;
    $newLevel = 0;
    if (empty($errors) && $parent_id !== null) {
        $parentCat = $db->query("SELECT id, level, slug FROM categories WHERE id = ?", [$parent_id])->fetch();
        if (!$parentCat) {
            $errors[] = 'Selected parent category was not found.';
        } else {
            $newLevel = (int)$parentCat['level'] + 1;
        }
    }

    // If this category already has descendants (children AND grandchildren), moving it
    // deeper could push those descendants past the 3-level limit. $maxDescendantDepth is
    // -1 with no descendants, 0 with children only, 1 if grandchildren also exist, etc.
    $maxDescendantDepth = -1;
    if (empty($errors) && $formId) {
        $depthRow = $db->query("
            WITH RECURSIVE descendants AS (
                SELECT id, 0 AS depth FROM categories WHERE parent_id = ?
                UNION ALL
                SELECT c.id, d.depth + 1 FROM categories c JOIN descendants d ON c.parent_id = d.id
            )
            SELECT COALESCE(MAX(depth), -1) AS maxdepth FROM descendants
        ", [$formId])->fetch();
        $maxDescendantDepth = (int)$depthRow['maxdepth'];

        if ($maxDescendantDepth >= 0 && ($newLevel + $maxDescendantDepth + 1) > MAX_CATEGORY_LEVEL) {
            $errors[] = "Cannot move this category here: it has sub-categories nested {$maxDescendantDepth} level(s) deep, and this would exceed the 3-level limit.";
        }
    }

    if (empty($errors)) {
        $slug_val = $parentCat ? $parentCat['slug'] . '/' . slug($name) : slug($name);

        if ($_POST['form_action'] === 'add') {
            $existing = $db->query("SELECT id FROM categories WHERE slug = ?", [$slug_val])->fetch();
            if ($existing) $slug_val .= '-' . time();

            $db->query(
                "INSERT INTO categories (parent_id, level, name, slug, description, is_active, sort_order) VALUES (?,?,?,?,?,?,?)",
                [$parent_id, $newLevel, $name, $slug_val, $description, $is_active, $sort_order]
            );
            $_SESSION['admin_flash'] = ['msg' => 'Category added successfully.', 'type' => 'success'];
            redirect('/admin/categories.php');
        } elseif ($_POST['form_action'] === 'edit' && $id) {
            $existing = $db->query("SELECT id FROM categories WHERE slug = ? AND id != ?", [$slug_val, $id])->fetch();
            if ($existing) $slug_val .= '-' . $id;

            $db->query(
                "UPDATE categories SET parent_id=?, level=?, name=?, slug=?, description=?, is_active=?, sort_order=? WHERE id=?",
                [$parent_id, $newLevel, $name, $slug_val, $description, $is_active, $sort_order, $id]
            );
            // Cascade the new level down through the WHOLE subtree, not just direct
            // children — a grandchild's stored level goes stale otherwise (this used
            // to only update WHERE parent_id = $id, missing every deeper generation).
            if ($maxDescendantDepth >= 0) {
                $descendants = $db->query("
                    WITH RECURSIVE descendants AS (
                        SELECT id, 0 AS depth FROM categories WHERE parent_id = ?
                        UNION ALL
                        SELECT c.id, d.depth + 1 FROM categories c JOIN descendants d ON c.parent_id = d.id
                    )
                    SELECT id, depth FROM descendants
                ", [$id])->fetchAll();
                foreach ($descendants as $desc) {
                    $db->query("UPDATE categories SET level = ? WHERE id = ?", [$newLevel + 1 + (int)$desc['depth'], (int)$desc['id']]);
                }
            }

            $_SESSION['admin_flash'] = ['msg' => 'Category updated successfully.', 'type' => 'success'];
            redirect('/admin/categories.php');
        }
    }
}

// Handle delete (POST + CSRF only)
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    $child_count = (int)$db->query("SELECT COUNT(*) FROM categories WHERE parent_id = ?", [$id])->fetchColumn();
    $product_count = $db->query("SELECT COUNT(*) FROM products WHERE category_id = ?", [$id])->fetchColumn();
    if ($child_count > 0) {
        $_SESSION['admin_flash'] = ['msg' => "Cannot delete: this category has {$child_count} sub-categor" . ($child_count === 1 ? 'y' : 'ies') . ". Reassign or delete them first.", 'type' => 'error'];
    } elseif ($product_count > 0) {
        $_SESSION['admin_flash'] = ['msg' => "Cannot delete: {$product_count} product(s) use this category.", 'type' => 'error'];
    } else {
        $db->query("DELETE FROM categories WHERE id = ?", [$id]);
        $_SESSION['admin_flash'] = ['msg' => 'Category deleted.', 'type' => 'success'];
    }
    redirect('/admin/categories.php');
}

// Toggle active (POST + CSRF only)
if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    $db->query("UPDATE categories SET is_active = NOT is_active WHERE id = ?", [$id]);
    redirect('/admin/categories.php');
}

// --- Fetch all categories, with product/sub-category counts and parent name ---
$allCategories = $db->query("
    SELECT c.*, COUNT(p.id) as product_count, par.name as parent_name,
           (SELECT COUNT(*) FROM categories ch WHERE ch.parent_id = c.id) as child_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    LEFT JOIN categories par ON par.id = c.parent_id
    GROUP BY c.id
")->fetchAll();
$totalCategoryCount = count($allCategories);

// --- Build a parent -> children tree so the table can render in proper hierarchical order ---
$catById = [];
foreach ($allCategories as $c) { $catById[(int)$c['id']] = $c; }

$childrenOf = [];
foreach ($allCategories as $c) {
    if (!empty($c['parent_id'])) {
        $childrenOf[(int)$c['parent_id']][] = (int)$c['id'];
    }
}

function sortCategoryIds(array $ids, array $catById): array
{
    usort($ids, function ($a, $b) use ($catById) {
        return [$catById[$a]['sort_order'], $catById[$a]['name']] <=> [$catById[$b]['sort_order'], $catById[$b]['name']];
    });
    return $ids;
}

function flattenCategoryTree(array $ids, array $catById, array $childrenOf, array &$out): void
{
    foreach (sortCategoryIds($ids, $catById) as $id) {
        $out[] = $catById[$id];
        if (!empty($childrenOf[$id])) {
            flattenCategoryTree($childrenOf[$id], $catById, $childrenOf, $out);
        }
    }
}

$topIds = [];
foreach ($allCategories as $c) {
    if (empty($c['parent_id'])) $topIds[] = (int)$c['id'];
}
$categories = [];
flattenCategoryTree($topIds, $catById, $childrenOf, $categories);

// --- Filters: by parent category, and quick top-level / sub-category toggle ---
$parentFilter = isset($_GET['parent']) && $_GET['parent'] !== '' ? (int)$_GET['parent'] : null;
$levelFilter  = in_array($_GET['level_filter'] ?? '', ['top', 'sub'], true) ? $_GET['level_filter'] : '';

if ($levelFilter === 'top') {
    $categories = array_values(array_filter($categories, fn($c) => empty($c['parent_id'])));
} elseif ($levelFilter === 'sub') {
    $categories = array_values(array_filter($categories, fn($c) => !empty($c['parent_id'])));
}
if ($parentFilter) {
    $categories = array_values(array_filter($categories, fn($c) => (int)($c['parent_id'] ?? 0) === $parentFilter));
}

// Categories that actually have sub-categories, for the "filter by parent" dropdown
$parentFilterOptions = array_values(array_filter($allCategories, fn($c) => (int)$c['child_count'] > 0));

$editCat = null;
if ($action === 'edit' && $id) {
    $editCat = $db->query("SELECT * FROM categories WHERE id = ?", [$id])->fetch();
    if (!$editCat) redirect('/admin/categories.php');
}

// Parent dropdown for the form: exclude the category being edited (can't be its own parent)
$parentOptionsForm = array_values(array_filter(
    $parentOptionsAll,
    fn($t) => !($action === 'edit' && (int)$t['id'] === $id)
));

$adminPageTitle = 'Categories';
include 'includes/admin-header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error"><?= implode('<br>', array_map('e', $errors)) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Add / Edit Form -->
<div class="card" style="max-width:580px">
    <div class="card-header">
        <h2><?= $action === 'edit' ? '✏️ Edit Category' : '➕ Add Category' ?></h2>
        <a href="categories.php" class="btn btn-outline btn-sm">← Back</a>
    </div>
    <form method="POST">
        <?= csrf_token() ?>
        <input type="hidden" name="form_action" value="<?= e($action) ?>">

        <div class="form-group">
            <label class="form-label">Parent Category</label>
            <select name="parent_id" class="form-control">
                <option value="">— None (top-level category) —</option>
                <?php foreach ($parentOptionsForm as $tt): ?>
                    <option value="<?= $tt['id'] ?>" <?= (isset($editCat['parent_id']) && (int)$editCat['parent_id'] === (int)$tt['id']) ? 'selected' : '' ?>>
                        <?= $tt['level'] > 0 ? str_repeat('— ', (int)$tt['level']) : '' ?><?= e($tt['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-hint">Choose a parent to nest this as a sub-category (up to 3 levels deep), or leave blank for a top-level category.</div>
        </div>

        <div class="form-group">
            <label class="form-label">Level</label>
            <div class="form-control" style="background:rgba(255,255,255,.03);cursor:default">
                <?= $action === 'edit' ? 'Level ' . (int)($editCat['level'] ?? 0) . ((int)($editCat['level'] ?? 0) === 0 ? ' (top-level)' : '') : 'Determined automatically from Parent Category' ?>
            </div>
            <div class="form-hint">Level is calculated automatically: 1 + the parent's level.</div>
        </div>

        <div class="form-group">
            <label class="form-label">Category Name <span style="color:var(--ared)">*</span></label>
            <input type="text" name="name" class="form-control" value="<?= e($editCat['name'] ?? '') ?>" required placeholder="e.g. Disposable Vapes">
        </div>

        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Brief category description…"><?= e($editCat['description'] ?? '') ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Sort Order</label>
                <input type="number" name="sort_order" class="form-control" value="<?= e($editCat['sort_order'] ?? '0') ?>" min="0">
                <div class="form-hint">Lower number = appears first</div>
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <div style="display:flex;align-items:center;gap:12px;height:42px">
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" <?= (!isset($editCat) || $editCat['is_active']) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                    <span style="font-size:13px;color:var(--at2)">Active (visible in store)</span>
                </div>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:8px">
            <button type="submit" class="btn btn-primary">
                <?= $action === 'edit' ? '💾 Update Category' : '➕ Add Category' ?>
            </button>
            <a href="categories.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Categories Table -->
<div class="card">
    <div class="card-header">
        <h2>All Categories <span class="badge badge-blue" style="margin-left:6px"><?= $totalCategoryCount ?></span></h2>
        <?php if ($action === 'list'): ?>
            <a href="categories.php?action=add" class="btn btn-primary btn-sm">+ Add Category</a>
        <?php endif; ?>
    </div>

    <?php if ($action === 'list'): ?>
    <div style="display:flex;gap:8px;flex-wrap:wrap;padding:14px 16px 0">
        <form method="GET" style="display:contents">
            <select name="parent" class="search-input" style="padding:6px 10px" onchange="this.form.submit()">
                <option value="">All Parents</option>
                <?php foreach ($parentFilterOptions as $po): ?>
                    <option value="<?= $po['id'] ?>" <?= $parentFilter === (int)$po['id'] ? 'selected' : '' ?>><?= e($po['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="level_filter" class="search-input" style="padding:6px 10px" onchange="this.form.submit()">
                <option value="">All Levels</option>
                <option value="top" <?= $levelFilter === 'top' ? 'selected' : '' ?>>Top-level only</option>
                <option value="sub" <?= $levelFilter === 'sub' ? 'selected' : '' ?>>Sub-categories only</option>
            </select>
        </form>
        <?php if ($parentFilter || $levelFilter): ?>
            <a href="categories.php" class="btn btn-outline btn-sm" style="color:#f87171">✕ Clear filters</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (empty($categories)): ?>
        <div style="text-align:center;padding:48px;color:var(--at3)">
            <i class="ti ti-folder-off" style="font-size:40px;display:block;margin-bottom:12px;opacity:.4"></i>
            <div style="font-size:15px;font-weight:500;margin-bottom:10px">No categories found</div>
            <a href="categories.php?action=add" class="btn btn-primary btn-sm">+ Add your first category</a>
        </div>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Parent Category</th>
                <th>Slug</th>
                <th>Description</th>
                <th>Products</th>
                <th>Sort</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): $level = (int)$cat['level']; $childCount = (int)$cat['child_count']; ?>
            <tr <?= $level === 0 ? 'style="background:rgba(255,255,255,.03)"' : '' ?>>
                <td style="font-weight:600;padding-left:<?= 16 + $level * 22 ?>px">
                    <?php if ($level > 0): ?><span style="color:var(--at3);margin-right:6px">├──</span><?php endif; ?>
                    <?= e($cat['name']) ?>
                    <?php if ($childCount > 0): ?>
                        <span class="badge badge-blue" style="margin-left:6px;font-size:10px"><?= $childCount ?> sub<?= $childCount === 1 ? '' : 's' ?></span>
                    <?php endif; ?>
                </td>
                <td style="color:var(--at3);font-size:12px">
                    <?= $cat['parent_name'] ? e($cat['parent_name']) : '<span style="opacity:.4">—</span>' ?>
                </td>
                <td><code><?= e($cat['slug']) ?></code></td>
                <td style="color:var(--at3);max-width:200px;font-size:12px">
                    <?= e(mb_substr($cat['description'] ?? '', 0, 60)) ?><?= strlen($cat['description'] ?? '') > 60 ? '…' : '' ?>
                </td>
                <td>
                    <a href="products.php?cat=<?= $cat['id'] ?>" style="font-weight:600">
                        <?= $cat['product_count'] ?>
                    </a>
                </td>
                <td style="color:var(--at3)"><?= $cat['sort_order'] ?></td>
                <td>
                    <form method="POST" action="categories.php?action=toggle" style="display:inline;margin:0">
                        <?= csrf_token() ?>
                        <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                        <button type="submit"
                                class="badge <?= $cat['is_active'] ? 'badge-active' : 'badge-inactive' ?>"
                                style="cursor:pointer;border:none;background:none;font:inherit;padding:3px 9px">
                            <?= $cat['is_active'] ? 'Active' : 'Inactive' ?>
                        </button>
                    </form>
                </td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                        <?php if ($childCount > 0): ?>
                            <a href="categories.php?parent=<?= $cat['id'] ?>" class="btn btn-sm btn-outline" title="View sub-categories">🔽 Sub</a>
                        <?php endif; ?>
                        <a href="categories.php?action=edit&id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline">✏️ Edit</a>
                        <form method="POST" action="categories.php?action=delete" style="display:inline;margin:0"
                              onsubmit="return confirm('Delete category &quot;<?= addslashes(e($cat['name'])) ?>&quot;? Products in this category must be reassigned first.')">
                            <?= csrf_token() ?>
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include 'includes/admin-footer.php'; ?>
