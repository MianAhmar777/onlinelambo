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
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='16' fill='%230E6E68'/><text y='.9em' font-size='72' x='50%' text-anchor='middle' font-family='Georgia,serif' font-weight='900' fill='%23C9A24A'>L</text></svg>">
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/premium.css">
</head>
<body class="store-theme">

<!-- Age verification gate: hidden by default, shown by main.js unless
     localStorage already has age_verified=1 (see assets/js/main.js). -->
<div id="age-gate" role="dialog" aria-modal="true" aria-labelledby="age-gate-title">
  <div class="age-gate-card">
    <div class="age-gate-logo">Online<span>Lambo</span></div>
    <h2 id="age-gate-title">You must be 21+ to enter</h2>
    <p>This site sells age-restricted products. Please confirm your age to continue.</p>
    <div class="age-gate-actions">
      <button type="button" class="btn-glow" onclick="ageVerify()">I am 21 or older — Enter</button>
      <a href="https://www.google.com" class="age-gate-exit">I am under 21 — Exit</a>
    </div>
  </div>
</div>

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

      <?php $_navTypes = getCategoryNavTree(); $_activeCat = $_GET['cat'] ?? ''; ?>
      <nav class="header-nav" aria-label="Main navigation">
        <a href="/" class="nav-link <?= $currentPage==='index.php'?'active':'' ?>">Home</a>
        <a href="/shop.php" class="nav-link <?= $currentPage==='shop.php'?'active':'' ?>">Shop</a>
        <?php foreach ($_navTypes as $_nt): $_children = $_nt['children']; ?>
          <div class="nav-item-dropdown">
            <a href="/shop.php?cat=<?= urlencode($_nt['slug']) ?>" class="nav-link <?= $_activeCat===$_nt['slug']?'active':'' ?>">
              <?= e($_nt['name']) ?><?php if ($_children): ?><i class="ti ti-chevron-down nav-caret"></i><?php endif; ?>
            </a>
            <?php if ($_children): ?>
              <div class="nav-dropdown-menu">
                <?php foreach ($_children as $_c1): $_grandchildren = $_c1['children']; ?>
                  <div class="nav-dropdown-item-wrap">
                    <a href="/shop.php?cat=<?= urlencode($_c1['slug']) ?>" class="nav-dropdown-link <?= $_activeCat===$_c1['slug']?'active':'' ?>">
                      <?= e($_c1['name']) ?><?php if ($_grandchildren): ?><i class="ti ti-chevron-right nav-caret-sub"></i><?php endif; ?>
                    </a>
                    <?php if ($_grandchildren): ?>
                      <div class="nav-dropdown-submenu">
                        <?php foreach ($_grandchildren as $_c2): ?>
                          <a href="/shop.php?cat=<?= urlencode($_c2['slug']) ?>" class="nav-dropdown-link <?= $_activeCat===$_c2['slug']?'active':'' ?>"><?= e($_c2['name']) ?></a>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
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

    <button class="mobile-shop-toggle <?= $currentPage==='shop.php'?'open':'' ?>" id="mobileShopToggle" aria-expanded="<?= $currentPage==='shop.php'?'true':'false' ?>">
      <span><i class="ti ti-shopping-bag" style="margin-right:8px"></i>Shop</span>
      <i class="ti ti-chevron-down toggle-chevron"></i>
    </button>
    <div class="mobile-shop-sub <?= $currentPage==='shop.php'?'open':'' ?>" id="mobileShopSub">
      <a href="/shop.php" class="shop-drop-item <?= ($currentPage==='shop.php' && empty($_activeCat))?'active':'' ?>">All Products</a>
      <?php foreach ($_navTypes as $_mnc): ?>
        <a href="/shop.php?cat=<?= urlencode($_mnc['slug']) ?>"
           class="shop-drop-item <?= $_activeCat === $_mnc['slug'] ? 'active' : '' ?>"><?= e($_mnc['name']) ?></a>
        <?php foreach ($_mnc['children'] as $_mc1): ?>
          <a href="/shop.php?cat=<?= urlencode($_mc1['slug']) ?>"
             class="shop-drop-item shop-drop-item-lvl1 <?= $_activeCat === $_mc1['slug'] ? 'active' : '' ?>"><?= e($_mc1['name']) ?></a>
          <?php foreach ($_mc1['children'] as $_mc2): ?>
            <a href="/shop.php?cat=<?= urlencode($_mc2['slug']) ?>"
               class="shop-drop-item shop-drop-item-lvl2 <?= $_activeCat === $_mc2['slug'] ? 'active' : '' ?>"><?= e($_mc2['name']) ?></a>
          <?php endforeach; ?>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </div>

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
// Mobile shop accordion
(function(){
  var toggle = document.getElementById('mobileShopToggle');
  var sub    = document.getElementById('mobileShopSub');
  if(!toggle||!sub) return;
  toggle.addEventListener('click', function(){
    var open = sub.classList.toggle('open');
    toggle.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', open);
  });
})();
</script>
