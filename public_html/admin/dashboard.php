<?php
require_once dirname(__DIR__) . '/admin/includes/admin-auth.php';
requireAdmin();
$adminPageTitle = 'Dashboard';

$stats = [
    'revenue'   => DB::fetch("SELECT COALESCE(SUM(total),0) as v FROM orders WHERE status NOT IN ('cancelled','refunded') AND DATE_FORMAT(created_at,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')")['v'],
    'orders'    => DB::fetch("SELECT COUNT(*) as v FROM orders WHERE DATE_FORMAT(created_at,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')")['v'],
    'products'  => DB::fetch("SELECT COUNT(*) as v FROM products WHERE is_active=1")['v'],
    'customers' => DB::fetch("SELECT COUNT(*) as v FROM users")['v'],
    'pending'   => DB::fetch("SELECT COUNT(*) as v FROM orders WHERE status='pending'")['v'],
    'low_stock' => DB::fetch("SELECT COUNT(*) as v FROM products WHERE stock_qty < 5 AND is_active=1")['v'],
];

$recentOrders = DB::fetchAll("
    SELECT o.*,
           COALESCE(NULLIF(TRIM(CONCAT(u.first_name,' ',u.last_name)), ''), o.guest_email, o.shipping_name, 'Guest') AS customer_name
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 8
");

$topProducts = DB::fetchAll("
    SELECT p.name, p.price, SUM(oi.quantity) as sold, SUM(oi.total) as revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status NOT IN ('cancelled')
    GROUP BY p.id
    ORDER BY sold DESC
    LIMIT 5
");

include dirname(__DIR__) . '/admin/includes/admin-header.php';
?>

<!-- ── STAT CARDS ── -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:#fff0f0">
      <i class="ti ti-currency-dollar" style="font-size:20px;color:#e53935"></i>
    </div>
    <div class="stat-value"><?= formatPrice((float)$stats['revenue']) ?></div>
    <div class="stat-label">Revenue This Month</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(96,165,250,.12)">
      <i class="ti ti-shopping-cart" style="font-size:20px;color:var(--ablue)"></i>
    </div>
    <div class="stat-value" style="color:var(--ablue)"><?= $stats['orders'] ?></div>
    <div class="stat-label">Orders This Month</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(52,211,153,.12)">
      <i class="ti ti-package" style="font-size:20px;color:var(--agreen)"></i>
    </div>
    <div class="stat-value" style="color:var(--agreen)"><?= $stats['products'] ?></div>
    <div class="stat-label">Active Products</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(167,139,250,.12)">
      <i class="ti ti-users" style="font-size:20px;color:#a78bfa"></i>
    </div>
    <div class="stat-value" style="color:#a78bfa"><?= $stats['customers'] ?></div>
    <div class="stat-label">Total Customers</div>
  </div>
  <div class="stat-card" style="border-color:rgba(251,191,36,.2)">
    <div class="stat-icon" style="background:rgba(251,191,36,.12)">
      <i class="ti ti-clock" style="font-size:20px;color:var(--ayellow)"></i>
    </div>
    <div class="stat-value" style="color:var(--ayellow)"><?= $stats['pending'] ?></div>
    <div class="stat-label">Pending Orders</div>
  </div>
  <div class="stat-card" style="border-color:rgba(248,113,113,.2)">
    <div class="stat-icon" style="background:rgba(248,113,113,.12)">
      <i class="ti ti-alert-triangle" style="font-size:20px;color:var(--ared)"></i>
    </div>
    <div class="stat-value" style="color:var(--ared)"><?= $stats['low_stock'] ?></div>
    <div class="stat-label">Low Stock Items</div>
  </div>
</div>

<!-- ── QUICK ACTIONS ── -->
<div class="quick-actions">
  <a href="products.php?action=add" class="btn btn-primary btn-sm">
    <i class="ti ti-plus"></i> Add Product
  </a>
  <a href="orders.php?status=pending" class="btn btn-outline btn-sm">
    <i class="ti ti-clock"></i> Pending Orders
  </a>
  <a href="products.php?stock=low" class="btn btn-outline btn-sm">
    <i class="ti ti-alert-triangle"></i> Low Stock
  </a>
  <a href="customers.php" class="btn btn-outline btn-sm">
    <i class="ti ti-users"></i> Customers
  </a>
</div>

<!-- ── MAIN GRID ── -->
<div style="display:grid;grid-template-columns:1.6fr 1fr;gap:20px">

  <!-- Recent Orders -->
  <div class="card">
    <div class="card-header">
      <h2>Recent Orders</h2>
      <a href="orders.php" class="btn btn-outline btn-sm">View All →</a>
    </div>
    <table class="data-table">
      <thead>
        <tr>
          <th>Order #</th>
          <th>Customer</th>
          <th>Total</th>
          <th>Status</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentOrders as $order): ?>
          <tr>
            <td>
              <a href="orders.php?action=view&id=<?= (int)$order['id'] ?>" style="font-weight:600">
                #<?= e($order['order_number']) ?>
              </a>
            </td>
            <td><?= e($order['customer_name']) ?></td>
            <td style="font-weight:600"><?= formatPrice($order['total']) ?></td>
            <td>
              <span class="badge badge-<?= e($order['status']) ?>">
                <?= ucfirst(e($order['status'])) ?>
              </span>
            </td>
            <td style="color:var(--at3)"><?= date('M j', strtotime($order['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($recentOrders)): ?>
          <tr><td colspan="5">No orders yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Top Products -->
  <div class="card">
    <div class="card-header">
      <h2>Top Products</h2>
      <a href="products.php" class="btn btn-outline btn-sm">All →</a>
    </div>
    <table class="data-table">
      <thead>
        <tr><th>Product</th><th>Sold</th><th>Revenue</th></tr>
      </thead>
      <tbody>
        <?php foreach ($topProducts as $tp): ?>
          <tr>
            <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
              <?= e($tp['name']) ?>
            </td>
            <td style="font-weight:600"><?= $tp['sold'] ?></td>
            <td style="color:var(--ag)"><?= formatPrice($tp['revenue']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($topProducts)): ?>
          <tr><td colspan="3">No sales data yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</div>

<?php include dirname(__DIR__) . '/admin/includes/admin-footer.php'; ?>
