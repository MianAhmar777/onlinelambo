<?php
require_once '../includes/config.php';
require_once 'includes/admin-auth.php';
requireAdmin();

$db = DB::getInstance();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$errors = [];
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    if (empty($name)) $errors[] = 'Category name is required.';
    
    if (empty($errors)) {
        $slug_val = slug($name);
        
        if ($_POST['form_action'] === 'add') {
            // Check duplicate slug
            $existing = $db->query("SELECT id FROM categories WHERE slug = ?", [$slug_val])->fetch();
            if ($existing) $slug_val .= '-' . time();
            
            $db->query(
                "INSERT INTO categories (name, slug, description, is_active, sort_order) VALUES (?,?,?,?,?)",
                [$name, $slug_val, $description, $is_active, $sort_order]
            );
            $_SESSION['admin_flash'] = ['msg' => 'Category added successfully.', 'type' => 'success'];
            redirect('/admin/categories.php');
        } elseif ($_POST['form_action'] === 'edit' && $id) {
            $existing = $db->query("SELECT id FROM categories WHERE slug = ? AND id != ?", [$slug_val, $id])->fetch();
            if ($existing) $slug_val .= '-' . $id;
            
            $db->query(
                "UPDATE categories SET name=?, slug=?, description=?, is_active=?, sort_order=? WHERE id=?",
                [$name, $slug_val, $description, $is_active, $sort_order, $id]
            );
            $_SESSION['admin_flash'] = ['msg' => 'Category updated successfully.', 'type' => 'success'];
            redirect('/admin/categories.php');
        }
    }
}

// Handle delete (POST + CSRF only)
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    $product_count = $db->query("SELECT COUNT(*) FROM products WHERE category_id = ?", [$id])->fetchColumn();
    if ($product_count > 0) {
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

// Fetch data
$categories = $db->query("
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON p.category_id = c.id 
    GROUP BY c.id 
    ORDER BY c.sort_order ASC, c.name ASC
")->fetchAll();

$editCat = null;
if ($action === 'edit' && $id) {
    $editCat = $db->query("SELECT * FROM categories WHERE id = ?", [$id])->fetch();
    if (!$editCat) redirect('/admin/categories.php');
}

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
        <h2>All Categories <span class="badge badge-blue" style="margin-left:6px"><?= count($categories) ?></span></h2>
        <?php if ($action === 'list'): ?>
            <a href="categories.php?action=add" class="btn btn-primary btn-sm">+ Add Category</a>
        <?php endif; ?>
    </div>

    <?php if (empty($categories)): ?>
        <div style="text-align:center;padding:48px;color:var(--at3)">
            <i class="ti ti-folder-off" style="font-size:40px;display:block;margin-bottom:12px;opacity:.4"></i>
            <div style="font-size:15px;font-weight:500;margin-bottom:10px">No categories yet</div>
            <a href="categories.php?action=add" class="btn btn-primary btn-sm">+ Add your first category</a>
        </div>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Slug</th>
                <th>Description</th>
                <th>Products</th>
                <th>Sort</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): ?>
            <tr>
                <td style="font-weight:600"><?= e($cat['name']) ?></td>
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
                    <div style="display:flex;gap:6px">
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
