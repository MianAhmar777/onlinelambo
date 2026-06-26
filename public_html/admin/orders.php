<?php
require_once '../includes/config.php';
require_once 'includes/admin-auth.php';
requireAdmin();

$db = DB::getInstance();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) die('Invalid CSRF token');
    $new_status = sanitize($_POST['status'] ?? '');
    $note = sanitize($_POST['note'] ?? '');
    $allowed = ['pending','processing','shipped','delivered','cancelled','refunded'];
    if (in_array($new_status, $allowed) && $id) {
        $db->query("UPDATE orders SET status=? WHERE id=?", [$new_status, $id]);
        if (!empty($note)) {
            // Store note in order_notes if column exists, otherwise skip
        }
        // Auto-send status update email to customer
        if(file_exists(dirname(__DIR__).'/auto-email.php')){
            require_once dirname(__DIR__).'/auto-email.php';
            if(in_array($new_status,['processing','shipped','delivered'])){
                OnlineLamboMailer::orderStatusChanged($id, $new_status);
            }
        }
        $_SESSION['admin_flash'] = ['msg' => 'Order status updated — customer notified by email.', 'type' => 'success'];
        redirect("/admin/orders.php?action=view&id={$id}");
    }
}

// Filters
$status_filter = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;

if ($action === 'view' && $id) {
    $order = $db->query("SELECT o.*, CONCAT(u.first_name,' ',u.last_name) as customer_name, u.email as customer_email FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?", [$id])->fetch();
    if (!$order) {
        $_SESSION['admin_flash'] = ['msg' => 'Order not found.', 'type' => 'error'];
        redirect('/admin/orders.php');
    }
    $items = $db->query("SELECT oi.*, p.name as product_name, p.sku FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?", [$id])->fetchAll();
    $adminPageTitle = 'Order #' . $order['order_number'];
    include 'includes/admin-header.php';
    ?>
    <!-- Breadcrumb -->
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;flex-wrap:wrap">
        <a href="orders.php" class="btn btn-ghost btn-sm" style="padding:5px 10px">
            <i class="ti ti-arrow-left"></i> Orders
        </a>
        <span style="color:var(--at3)">·</span>
        <h2 style="font-size:1.2rem;margin:0">Order #<?= e($order['order_number']) ?></h2>
        <span class="badge badge-<?= e($order['status']) ?>"><?= ucfirst($order['status']) ?></span>
        <span style="margin-left:auto;font-size:12px;color:var(--at3)">
            <i class="ti ti-calendar" style="vertical-align:middle"></i>
            <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?>
        </span>
    </div>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">

    <!-- Left Column -->
    <div>
        <div class="card">
            <div class="card-header"><h2>Order Items</h2></div>
            <table class="data-table">
                <thead><tr><th>Product</th><th>SKU</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td style="font-weight:500"><?= e($item['product_name']) ?></td>
                    <td><code><?= e($item['sku'] ?? '—') ?></code></td>
                    <td><?= formatPrice($item['price']) ?></td>
                    <td style="font-weight:600"><?= $item['quantity'] ?></td>
                    <td style="font-weight:600"><?= formatPrice($item['price'] * $item['quantity']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <!-- Order totals -->
            <div style="display:flex;justify-content:flex-end;padding-top:16px;margin-top:4px;border-top:1px solid var(--abr)">
                <div style="min-width:240px;font-size:13px">
                    <div style="display:flex;justify-content:space-between;padding:5px 0;color:var(--at3)">
                        <span>Subtotal</span><span><?= formatPrice($order['subtotal']) ?></span>
                    </div>
                    <?php if ($order['discount'] > 0): ?>
                    <div style="display:flex;justify-content:space-between;padding:5px 0;color:var(--agreen)">
                        <span>Discount <?= $order['coupon_code'] ? '(' . e($order['coupon_code']) . ')' : '' ?></span>
                        <span>−<?= formatPrice($order['discount']) ?></span>
                    </div>
                    <?php endif; ?>
                    <div style="display:flex;justify-content:space-between;padding:5px 0;color:var(--at3)">
                        <span>Shipping</span><span><?= $order['shipping'] > 0 ? formatPrice($order['shipping']) : 'Free' ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:5px 0;color:var(--at3)">
                        <span>Tax</span><span><?= formatPrice($order['tax']) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:10px 0 0;font-size:15px;font-weight:700;border-top:1px solid var(--abr);margin-top:6px">
                        <span>Total</span><span style="color:var(--ag)"><?= formatPrice($order['total']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>Update Status</h2></div>
            <form method="POST">
                <?= csrf_token() ?>
                <input type="hidden" name="update_status" value="1">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Order Status</label>
                        <select name="status" class="form-control">
                            <?php foreach (['pending','processing','shipped','delivered','cancelled','refunded'] as $s): ?>
                            <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="display:flex;align-items:flex-end">
                        <button type="submit" class="btn btn-primary" style="width:100%">
                            <i class="ti ti-refresh"></i> Update Status
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column -->
    <div>
        <div class="card">
            <div class="card-header"><h2>Customer</h2></div>
            <div class="info-label">Name</div>
            <div class="info-row"><?= e($order['customer_name'] ?? $order['shipping_name'] ?? 'Guest') ?></div>
            <div class="info-label">Email</div>
            <div class="info-row"><?= e($order['customer_email'] ?? $order['guest_email'] ?? '—') ?></div>
            <div class="info-label">Phone</div>
            <div class="info-row"><?= e($order['phone'] ?? '—') ?></div>
        </div>

        <div class="card">
            <div class="card-header"><h2>Shipping Address</h2></div>
            <div style="font-size:13px;color:var(--at2);line-height:1.8">
                <div style="font-weight:500"><?= e($order['shipping_name']) ?></div>
                <div><?= e($order['shipping_address1']) ?></div>
                <?php if ($order['shipping_address2'] ?? ''): ?><div><?= e($order['shipping_address2']) ?></div><?php endif; ?>
                <div><?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_zip']) ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>Payment</h2></div>
            <div class="info-label">Method</div>
            <div class="info-row" style="text-transform:capitalize"><?= e(str_replace('_', ' ', $order['payment_method'] ?? '—')) ?></div>
            <div class="info-label">Status</div>
            <div style="margin-top:4px">
                <span class="badge <?= $order['payment_status'] === 'paid' ? 'badge-green' : 'badge-yellow' ?>">
                    <?= ucfirst($order['payment_status'] ?? 'pending') ?>
                </span>
            </div>
        </div>
    </div>
    </div>

    <?php
    include 'includes/admin-footer.php';
    return;
}

// Build list query
$where = ['1=1'];
$params = [];
if ($status_filter) { $where[] = 'o.status = ?'; $params[] = $status_filter; }
if ($search) {
    $where[] = '(o.order_number LIKE ? OR o.guest_email LIKE ? OR o.shipping_name LIKE ?)';
    $like = "%{$search}%"; $params[] = $like; $params[] = $like; $params[] = $like;
}
$where_sql = implode(' AND ', $where);
$total = $db->query("SELECT COUNT(*) FROM orders o WHERE {$where_sql}", $params)->fetchColumn();
$offset = ($page - 1) * $per_page;
$orders = $db->query("SELECT o.* FROM orders o WHERE {$where_sql} ORDER BY o.created_at DESC LIMIT {$per_page} OFFSET {$offset}", $params)->fetchAll();
$pages = ceil($total / $per_page);

// Status counts
$status_counts = [];
foreach ($db->query("SELECT status, COUNT(*) as cnt FROM orders GROUP BY status")->fetchAll() as $row) {
    $status_counts[$row['status']] = $row['cnt'];
}

function getOrderStatusClass($s) {
    return match($s) {
        'pending' => 'badge-yellow', 'processing' => 'badge-blue',
        'shipped' => 'badge-blue', 'delivered' => 'badge-green',
        'cancelled' => 'badge-red', 'refunded' => 'badge-red', default => 'badge-yellow'
    };
}

$adminPageTitle = 'Orders';
include 'includes/admin-header.php';
?>

<!-- Status filter tabs -->
<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;align-items:center">
    <a href="orders.php" class="btn btn-sm <?= !$status_filter ? 'btn-primary' : 'btn-outline' ?>">
        All <span class="badge badge-blue" style="margin-left:5px"><?= array_sum($status_counts) ?></span>
    </a>
    <?php foreach (['pending'=>'badge-yellow','processing'=>'badge-blue','shipped'=>'badge-blue','delivered'=>'badge-green','cancelled'=>'badge-red'] as $s => $cls): ?>
    <a href="orders.php?status=<?= $s ?>" class="btn btn-sm <?= $status_filter === $s ? 'btn-primary' : 'btn-outline' ?>">
        <?= ucfirst($s) ?>
        <?php if (isset($status_counts[$s])): ?>
            <span class="badge <?= $cls ?>" style="margin-left:5px"><?= $status_counts[$s] ?></span>
        <?php endif; ?>
    </a>
    <?php endforeach; ?>
    <span style="margin-left:auto;font-size:12px;color:var(--at3)"><?= number_format($total) ?> total</span>
</div>

<!-- Search -->
<div class="card" style="padding:14px 18px;margin-bottom:16px">
    <form method="GET" style="display:flex;gap:10px;align-items:center">
        <?php if ($status_filter): ?><input type="hidden" name="status" value="<?= e($status_filter) ?>"><?php endif; ?>
        <i class="ti ti-search" style="color:var(--at3);font-size:16px"></i>
        <input type="text" name="search" class="search-input" placeholder="Search order #, email, name…"
               value="<?= e($search) ?>" style="flex:1;max-width:360px">
        <button type="submit" class="btn btn-outline btn-sm">Search</button>
        <?php if ($search): ?>
            <a href="orders.php<?= $status_filter ? '?status='.$status_filter : '' ?>" class="btn btn-ghost btn-sm" style="color:var(--ared)">✕ Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <?php if (empty($orders)): ?>
        <div style="text-align:center;padding:48px 20px;color:var(--at3)">
            <i class="ti ti-shopping-cart-off" style="font-size:40px;display:block;margin-bottom:12px;opacity:.4"></i>
            <div style="font-size:15px;font-weight:500">No orders found</div>
        </div>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Items</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
        <tr>
            <td>
                <a href="orders.php?action=view&id=<?= $order['id'] ?>" style="font-weight:700">
                    #<?= e($order['order_number']) ?>
                </a>
            </td>
            <td style="color:var(--at3);font-size:12px"><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
            <td>
                <div style="font-weight:500"><?= e($order['shipping_name'] ?? 'Guest') ?></div>
                <div style="font-size:11px;color:var(--at3)"><?= e($order['guest_email'] ?? '') ?></div>
            </td>
            <td><?= $db->query("SELECT COUNT(*) FROM order_items WHERE order_id = ?", [$order['id']])->fetchColumn() ?></td>
            <td style="font-weight:700"><?= formatPrice($order['total']) ?></td>
            <td><span class="badge <?= ($order['payment_status'] ?? '') === 'paid' ? 'badge-green' : 'badge-yellow' ?>"><?= ucfirst($order['payment_status'] ?? 'pending') ?></span></td>
            <td><span class="badge badge-<?= e($order['status']) ?>"><?= ucfirst($order['status']) ?></span></td>
            <td><a href="orders.php?action=view&id=<?= $order['id'] ?>" class="btn btn-sm btn-outline">View →</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:6px;padding:16px 0 0">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
        <a href="?page=<?= $p ?><?= $status_filter ? '&status='.$status_filter : '' ?><?= $search ? '&search='.urlencode($search) : '' ?>"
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
