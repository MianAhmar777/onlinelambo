<?php
if(session_status()===PHP_SESSION_NONE) session_start();
$adminPageTitle = $adminPageTitle ?? 'Admin';
$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

// Map page filename → breadcrumb label
$pageFile  = basename($_SERVER['PHP_SELF']);
$pageIcons = [
    'dashboard.php'  => 'ti-layout-dashboard',
    'products.php'   => 'ti-package',
    'categories.php' => 'ti-folder',
    'orders.php'     => 'ti-shopping-cart',
    'coupons.php'    => 'ti-ticket',
    'customers.php'  => 'ti-users',
    'reviews.php'    => 'ti-star',
    'newsletter.php' => 'ti-mail',
    'settings.php'   => 'ti-settings',
    'admins.php'     => 'ti-shield-lock',
];
$currentIcon = $pageIcons[$pageFile] ?? 'ti-circle';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($adminPageTitle) ?> — OnlineLambo Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/admin.css">
<style>
/* Layout skeleton — non-themeable structural rules */
body { background: #f3f4f6 }
.admin-wrapper   { display: flex; min-height: 100vh; }
.admin-sidebar   { width: 220px; flex-shrink: 0; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
.admin-sidebar-logo { padding: 20px; border-bottom: 1px solid rgba(255,255,255,.07); }
.admin-content-wrap { flex: 1; display: flex; flex-direction: column; min-width: 0; overflow: hidden; }
.admin-top-bar  { padding: 0 24px; height: 56px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; }
.admin-content  { padding: 24px; flex: 1; }

/* Responsive: collapse sidebar on narrow screens */
@media (max-width: 900px) {
  .admin-sidebar { width: 60px; }
  .admin-sidebar .admin-nav-group,
  .admin-sidebar .logo-sub,
  .admin-sidebar .logo-text span:not(:first-child),
  .admin-sidebar .sidebar-user-name,
  .admin-sidebar .sidebar-user-role,
  .admin-sidebar .nav-label { display: none; }
  .admin-sidebar .admin-nav-item { justify-content: center; padding: 10px; margin: 1px 4px; }
  .admin-sidebar .admin-nav-item i { font-size: 18px; }
  .admin-sidebar-logo { padding: 14px; }
  .admin-sidebar-logo .logo-text { font-size: 14px !important; }
}
</style>
</head>
<body class="admin-theme">

<div class="admin-wrapper">

<!-- ── Sidebar ── -->
<aside class="admin-sidebar">
  <div class="admin-sidebar-logo">
    <div class="logo-text">Online<span>Lambo</span></div>
    <div class="logo-sub">Admin Panel</div>
  </div>

  <nav style="padding:6px 0;flex:1;overflow-y:auto" aria-label="Admin navigation">
    <div class="admin-nav-group">Overview</div>
    <a href="/admin/dashboard.php" class="admin-nav-item <?= $pageFile==='dashboard.php'?'active':'' ?>">
      <i class="ti ti-layout-dashboard" aria-hidden="true"></i>
      <span class="nav-label">Dashboard</span>
    </a>

    <div class="admin-nav-group">Store</div>
    <a href="/admin/products.php" class="admin-nav-item <?= $pageFile==='products.php'?'active':'' ?>">
      <i class="ti ti-package" aria-hidden="true"></i>
      <span class="nav-label">Products</span>
    </a>
    <a href="/admin/categories.php" class="admin-nav-item <?= $pageFile==='categories.php'?'active':'' ?>">
      <i class="ti ti-folder" aria-hidden="true"></i>
      <span class="nav-label">Categories</span>
    </a>
    <a href="/admin/orders.php" class="admin-nav-item <?= $pageFile==='orders.php'?'active':'' ?>">
      <i class="ti ti-shopping-cart" aria-hidden="true"></i>
      <span class="nav-label">Orders</span>
    </a>
    <a href="/admin/coupons.php" class="admin-nav-item <?= $pageFile==='coupons.php'?'active':'' ?>">
      <i class="ti ti-ticket" aria-hidden="true"></i>
      <span class="nav-label">Coupons</span>
    </a>

    <div class="admin-nav-group">Customers</div>
    <a href="/admin/customers.php" class="admin-nav-item <?= $pageFile==='customers.php'?'active':'' ?>">
      <i class="ti ti-users" aria-hidden="true"></i>
      <span class="nav-label">Customers</span>
    </a>
    <a href="/admin/reviews.php" class="admin-nav-item <?= $pageFile==='reviews.php'?'active':'' ?>">
      <i class="ti ti-star" aria-hidden="true"></i>
      <span class="nav-label">Reviews</span>
    </a>
    <a href="/admin/newsletter.php" class="admin-nav-item <?= $pageFile==='newsletter.php'?'active':'' ?>">
      <i class="ti ti-mail" aria-hidden="true"></i>
      <span class="nav-label">Newsletter</span>
    </a>

    <div class="admin-nav-group">Settings</div>
    <a href="/admin/settings.php" class="admin-nav-item <?= $pageFile==='settings.php'?'active':'' ?>">
      <i class="ti ti-settings" aria-hidden="true"></i>
      <span class="nav-label">Site Settings</span>
    </a>
    <a href="/admin/admins.php" class="admin-nav-item <?= $pageFile==='admins.php'?'active':'' ?>">
      <i class="ti ti-shield-lock" aria-hidden="true"></i>
      <span class="nav-label">Admin Users</span>
    </a>
  </nav>

  <!-- Sidebar user footer -->
  <div style="padding:14px 16px;border-top:1px solid rgba(255,255,255,.07)">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
      <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#e53935,#ff8a65);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#fff;flex-shrink:0">
        <?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?>
      </div>
      <div style="overflow:hidden;min-width:0">
        <div class="sidebar-user-name"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></div>
        <div class="sidebar-user-role"><?= htmlspecialchars($_SESSION['admin_role'] ?? 'admin') ?></div>
      </div>
    </div>
    <a href="/admin/logout.php" class="btn btn-ghost btn-sm" style="width:100%;justify-content:center;font-size:12px">
      <i class="ti ti-logout" aria-hidden="true"></i>
      <span class="nav-label">Sign Out</span>
    </a>
  </div>
</aside>

<!-- ── Main content ── -->
<div class="admin-content-wrap">

  <!-- Top bar -->
  <div class="admin-top-bar">
    <div style="display:flex;align-items:center;gap:10px">
      <i class="ti <?= $currentIcon ?>" style="font-size:17px;color:var(--ag)" aria-hidden="true"></i>
      <div>
        <div class="admin-page-title"><?= htmlspecialchars($adminPageTitle) ?></div>
      </div>
    </div>
    <div class="admin-topbar-right" style="display:flex;align-items:center;gap:8px">
      <a href="/" target="_blank" class="btn btn-ghost btn-sm" title="View live site">
        <i class="ti ti-external-link" aria-hidden="true"></i>
        <span style="font-size:12px">View Site</span>
      </a>
      <div style="width:1px;height:20px;background:rgba(255,255,255,.1)"></div>
      <div style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#e53935,#ff8a65);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;cursor:default" title="<?= htmlspecialchars($_SESSION['admin_name'] ?? '') ?>">
        <?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?>
      </div>
    </div>
  </div>

  <div class="admin-content">
    <?php if($flash): ?>
    <div class="flash-msg flash-<?= htmlspecialchars($flash['type'] ?? 'info') ?>">
      <i class="ti <?= ($flash['type'] ?? '') === 'success' ? 'ti-circle-check' : 'ti-alert-circle' ?>" aria-hidden="true"></i>
      <?= htmlspecialchars($flash['msg'] ?? '') ?>
    </div>
    <?php endif; ?>
