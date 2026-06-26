<?php
if(session_status()===PHP_SESSION_NONE) session_start();
$isLoggedIn = isLoggedIn();
$userName = $_SESSION['user_name'] ?? '';
$cartCount = getCartCount();
$pageTitle = $pageTitle ?? 'OnlineLambo — Premium Smoke Shop';
$pageDesc  = $pageDesc  ?? 'Age-verified premium products. Houston TX.';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_value(), ENT_QUOTES) ?>">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='16' fill='%23C41230'/><text y='.9em' font-size='72' x='50%' text-anchor='middle' font-family='Arial,sans-serif' font-weight='900' fill='white'>L</text></svg>">
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/premium.css">
</head>
<body class="store-theme">

<div class="bg-mesh" aria-hidden="true"></div>
<div class="bg-orbs" aria-hidden="true">
  <span class="orb orb-1"></span>
  <span class="orb orb-2"></span>
  <span class="orb orb-3"></span>
</div>

<div id="toast-container" class="toast-container"></div>

<div class="topbar">
  <strong>WELCOME15</strong> — 15% off first order &nbsp;·&nbsp;
  Free shipping on orders $50+ &nbsp;·&nbsp;
  Same-day dispatch from Houston, TX
</div>

<header class="site-header" id="siteHeader">
  <div class="container">
    <div class="header-inner">

      <a href="/" class="site-logo">Online<span>Lambo</span></a>

      <div class="header-search">
        <i class="ti ti-search search-icon-pos" aria-hidden="true"></i>
        <input id="header-search" type="search" placeholder="Search products..." autocomplete="off" aria-label="Search products">
        <div id="search-dropdown" class="search-dropdown" role="listbox"></div>
      </div>

      <nav class="header-nav" aria-label="Main navigation">
        <a href="/" class="nav-link <?= $currentPage==='index.php'?'active':'' ?>">Home</a>
        <a href="/shop.php" class="nav-link <?= $currentPage==='shop.php'?'active':'' ?>">Shop</a>
        <a href="/shop.php?cat=vapes" class="nav-link">Vapes</a>
        <a href="/shop.php?cat=electronics" class="nav-link">Electronics</a>
        <a href="/shop.php?cat=fashion" class="nav-link">Fashion</a>
        <a href="/shop.php?cat=books" class="nav-link">Books</a>
      </nav>

      <div class="header-icons">
        <?php if ($isLoggedIn): ?>
          <a href="/account.php" class="icon-btn" aria-label="My Account" title="<?= e($userName) ?>">
            <i class="ti ti-user-circle"></i>
          </a>
        <?php endif; ?>
        <a href="/admin/login.php" class="icon-btn" aria-label="Admin" title="Admin Panel">
          <i class="ti ti-shield-lock"></i>
        </a>
        <?php if ($isLoggedIn): ?>
          <a href="/logout.php" class="icon-btn" aria-label="Sign Out" title="Sign Out">
            <i class="ti ti-logout"></i>
          </a>
        <?php endif; ?>
        <a href="/cart.php" class="cart-btn" aria-label="Shopping Cart">
          <i class="ti ti-shopping-bag"></i>
          <span class="cart-btn-count" id="cart-badge"><?= $cartCount ?></span>
        </a>
        <button id="mobile-menu-btn" aria-label="Menu" aria-expanded="false">
          <i class="ti ti-menu-2"></i>
        </button>
      </div>

    </div>
  </div>

  <!-- Mobile nav -->
  <nav id="mobile-nav" aria-label="Mobile navigation">
    <a href="/" class="nav-link <?= $currentPage==='index.php'?'active':'' ?>"><i class="ti ti-home"></i> Home</a>
    <a href="/shop.php" class="nav-link <?= $currentPage==='shop.php'?'active':'' ?>"><i class="ti ti-shopping-bag"></i> Shop All</a>
    <a href="/shop.php?cat=vapes" class="nav-link"><i class="ti ti-smoke"></i> Vapes</a>
    <a href="/shop.php?cat=electronics" class="nav-link"><i class="ti ti-device-mobile"></i> Electronics</a>
    <a href="/shop.php?cat=fashion" class="nav-link"><i class="ti ti-shirt"></i> Fashion</a>
    <a href="/shop.php?cat=books" class="nav-link"><i class="ti ti-book"></i> Books</a>
    <a href="/account.php" class="nav-link"><i class="ti ti-user"></i> My Account</a>
    <a href="/cart.php" class="nav-link"><i class="ti ti-shopping-cart"></i> Cart (<?= $cartCount ?>)</a>
    <a href="/logout.php" class="nav-link"><i class="ti ti-logout"></i> Sign Out</a>
  </nav>
</header>

<main>
<script>
// Sticky header scroll effect
(function(){
  var h = document.getElementById('siteHeader');
  if(!h) return;
  window.addEventListener('scroll', function(){
    h.classList.toggle('scrolled', window.scrollY > 20);
  }, {passive:true});
})();
// Mobile menu
(function(){
  var btn = document.getElementById('mobile-menu-btn');
  var nav = document.getElementById('mobile-nav');
  if(!btn||!nav) return;
  btn.addEventListener('click', function(){
    var open = nav.classList.toggle('open');
    btn.setAttribute('aria-expanded', open);
    btn.querySelector('i').className = open ? 'ti ti-x' : 'ti ti-menu-2';
  });
})();
</script>
