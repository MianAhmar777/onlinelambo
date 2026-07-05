<?php
require_once '../includes/config.php';
require_once 'includes/admin-auth.php';
requireAdmin();

$db = DB::getInstance();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Toggle active (POST + CSRF only)
if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $toggleId = (int)($_POST['id'] ?? 0);
    if ($toggleId) {
        $db->query("UPDATE users SET is_active = NOT is_active WHERE id = ?", [$toggleId]);
    }
    redirect('/admin/customers.php');
}

// View customer
if ($action === 'view' && $id) {
    $customer = $db->query("SELECT *, CONCAT(first_name, ' ', last_name) as name FROM users WHERE id = ?", [$id])->fetch();
    if (!$customer) { redirect('/admin/customers.php'); }
    $orders = $db->query("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 20", [$id])->fetchAll();
    $total_spent = $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE user_id = ? AND status NOT IN ('cancelled','refunded')", [$id])->fetchColumn();
    $adminPageTitle = 'Customer: ' . $customer['name'];
    include 'includes/admin-header.php';
    ?>
    <!-- Breadcrumb + title -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px">
        <div style="display:flex;align-items:center;gap:10px">
            <a href="customers.php" class="btn btn-ghost btn-sm" style="padding:5px 10px">
                <i class="ti ti-arrow-left"></i> Customers
            </a>
            <span style="color:var(--at3)">·</span>
            <h2 style="font-size:1.2rem;margin:0"><?= e($customer['name']) ?></h2>
            <span class="badge <?= $customer['is_active'] ? 'badge-green' : 'badge-red' ?>">
                <?= $customer['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
        </div>
        <form method="POST" action="customers.php?action=toggle" style="display:inline;margin:0">
            <?= csrf_token() ?>
            <input type="hidden" name="id" value="<?= $customer['id'] ?>">
            <button type="submit" class="btn btn-outline btn-sm">
                <?= $customer['is_active'] ? 'Deactivate' : 'Activate' ?>
            </button>
        </form>
    </div>

    <div style="display:grid;grid-template-columns:1fr 280px;gap:20px;align-items:start">
    <div>
        <div class="card">
            <div class="card-header"><h2>Order History</h2></div>
            <?php if (empty($orders)): ?>
                <div style="text-align:center;padding:32px;color:var(--at3)">No orders yet.</div>
            <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Order #</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><a href="orders.php?action=view&id=<?= $o['id'] ?>" style="font-weight:600">#<?= e($o['order_number']) ?></a></td>
                    <td style="color:var(--at3);font-size:12px"><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                    <td style="font-weight:600"><?= formatPrice($o['total']) ?></td>
                    <td><span class="badge badge-<?= match($o['status']) { 'delivered'=>'green', 'cancelled','refunded'=>'red', 'processing','shipped'=>'blue', default=>'yellow' } ?>"><?= ucfirst($o['status']) ?></span></td>
                    <td><a href="orders.php?action=view&id=<?= $o['id'] ?>" class="btn btn-sm btn-outline">View →</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <div>
        <!-- Spend summary -->
        <div class="card" style="text-align:center;padding:24px !important">
            <div style="font-size:2rem;font-weight:800;font-family:'Space Grotesk',sans-serif;color:var(--ag)">
                <?= formatPrice($total_spent) ?>
            </div>
            <div style="color:var(--at3);font-size:11px;text-transform:uppercase;letter-spacing:.07em;margin-top:4px">Total Spent</div>
            <div style="display:flex;justify-content:center;gap:24px;margin-top:16px;padding-top:16px;border-top:1px solid var(--abr)">
                <div style="text-align:center">
                    <div style="font-size:1.4rem;font-weight:700;font-family:'Space Grotesk',sans-serif"><?= count($orders) ?></div>
                    <div style="font-size:11px;color:var(--at3);text-transform:uppercase;letter-spacing:.06em">Orders</div>
                </div>
            </div>
        </div>
        <!-- Customer info -->
        <div class="card">
            <div class="card-header"><h2>Customer Info</h2></div>
            <div class="stat-row"><span class="stat-label">Name</span><span><?= e($customer['name']) ?></span></div>
            <div class="stat-row"><span class="stat-label">Email</span><span style="font-size:12px;word-break:break-all"><?= e($customer['email']) ?></span></div>
            <div class="stat-row"><span class="stat-label">Phone</span><span><?= e($customer['phone'] ?? '—') ?></span></div>
            <div class="stat-row"><span class="stat-label">Joined</span><span><?= date('M j, Y', strtotime($customer['created_at'])) ?></span></div>
            <div class="stat-row"><span class="stat-label">Age Verified</span>
                <span class="badge <?= $customer['age_verified'] ? 'badge-green' : 'badge-red' ?>" style="font-size:10px">
                    <?= $customer['age_verified'] ? 'Yes' : 'No' ?>
                </span>
            </div>
        </div>
    </div>
    </div>
    <?php
    include 'includes/admin-footer.php';
    return;
}

// List
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 25;
$where = ['1=1']; $params = [];
if ($search) {
    // users has first_name/last_name, not a single "name" column — the CONCAT
    // alias below is only visible in that query's own SELECT list, not usable
    // in a WHERE clause (here or in the COUNT query, which doesn't select it at all).
    $where[] = '(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = "%{$search}%"; $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
}
$where_sql = implode(' AND ', $where);
$total = $db->query("SELECT COUNT(*) FROM users WHERE {$where_sql}", $params)->fetchColumn();
$offset = ($page-1)*$per_page;
$customers = $db->query("
    SELECT u.*, CONCAT(u.first_name, ' ', u.last_name) as name, COUNT(o.id) as order_count, COALESCE(SUM(CASE WHEN o.status NOT IN ('cancelled','refunded') THEN o.total ELSE 0 END),0) as total_spent
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id
    WHERE {$where_sql}
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT {$per_page} OFFSET {$offset}
", $params)->fetchAll();
$pages = ceil($total / $per_page);
$adminPageTitle = 'Customers';
include 'includes/admin-header.php';
?>
<div class="card" style="padding:14px 18px;margin-bottom:16px">
    <form method="GET" style="display:flex;gap:10px;align-items:center">
        <i class="ti ti-search" style="color:var(--at3);font-size:16px"></i>
        <input type="text" name="search" class="search-input" placeholder="Search name, email, phone…"
               value="<?= e($search) ?>" style="flex:1;max-width:360px">
        <button type="submit" class="btn btn-outline btn-sm">Search</button>
        <?php if ($search): ?>
            <a href="customers.php" class="btn btn-ghost btn-sm" style="color:var(--ared)">✕ Clear</a>
        <?php endif; ?>
        <span style="margin-left:auto;font-size:12px;color:var(--at3)"><?= number_format($total) ?> customers</span>
    </form>
</div>
<div class="card">
    <?php if (empty($customers)): ?>
        <div style="text-align:center;padding:48px;color:var(--at3)">
            <i class="ti ti-user-off" style="font-size:40px;display:block;margin-bottom:12px;opacity:.4"></i>
            <div style="font-size:15px;font-weight:500">No customers found</div>
        </div>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Joined</th>
                <th>Orders</th>
                <th>Total Spent</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($customers as $c): ?>
        <tr>
            <td style="font-weight:600"><?= e($c['name']) ?></td>
            <td style="color:var(--at3);font-size:12px"><?= e($c['email']) ?></td>
            <td style="color:var(--at3);font-size:12px"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
            <td style="font-weight:500"><?= $c['order_count'] ?></td>
            <td style="color:var(--ag);font-weight:600"><?= formatPrice($c['total_spent']) ?></td>
            <td>
                <form method="POST" action="customers.php?action=toggle" style="display:inline;margin:0">
                    <?= csrf_token() ?>
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit"
                            class="badge <?= $c['is_active'] ? 'badge-active' : 'badge-inactive' ?>"
                            style="cursor:pointer;border:none;background:none;font:inherit;padding:3px 9px">
                        <?= $c['is_active'] ? 'Active' : 'Inactive' ?>
                    </button>
                </form>
            </td>
            <td><a href="customers.php?action=view&id=<?= $c['id'] ?>" class="btn btn-sm btn-outline">View →</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:6px;padding:16px 0 0">
        <?php for ($p=1;$p<=$pages;$p++): ?>
        <a href="?page=<?= $p ?><?= $search ? '&search='.urlencode($search) : '' ?>"
           style="padding:5px 10px;border-radius:7px;font-size:12px;text-decoration:none;
                  background:<?= $p===$page ? 'var(--ag)' : 'rgba(255,255,255,.06)' ?>;
                  color:<?= $p===$page ? '#0a0a12' : 'var(--at2)' ?>;
                  font-weight:<?= $p===$page ? '700' : '400' ?>">
            <?= $p ?>
        </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
<?php include 'includes/admin-footer.php'; ?>
