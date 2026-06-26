</main>

<footer class="site-footer">
  <div class="container">

    <div class="footer-newsletter">
      <div class="footer-newsletter-text">
        <h3>Stay in the loop</h3>
        <p>Early access to deals, new arrivals & exclusive drops for Houston customers.</p>
      </div>
      <form class="footer-newsletter-form" onsubmit="return subscribeNewsletter(this)">
        <?= csrf_token() ?>
        <input type="email" name="email" placeholder="your@email.com" required>
        <button type="submit"><i class="ti ti-send" style="font-size:15px"></i> Subscribe</button>
        <span class="newsletter-msg" style="display:none"></span>
      </form>
    </div>

    <div class="footer-grid">
      <div>
        <div class="footer-logo">Online<span>Lambo</span></div>
        <p class="footer-desc">Houston's premier online vape & smoke shop. Premium quality, fast shipping, age-verified — since 2021.</p>
        <div class="footer-pills">
          <span class="footer-pill"><i class="ti ti-flask" style="font-size:12px"></i> Lab Tested</span>
          <span class="footer-pill"><i class="ti ti-shield-check" style="font-size:12px"></i> Age Verified</span>
          <span class="footer-pill"><i class="ti ti-map-pin" style="font-size:12px"></i> Houston TX</span>
        </div>
      </div>

      <div>
        <div class="footer-col-title">Quick Links</div>
        <a href="/" class="footer-link"><i class="ti ti-home"></i> Home</a>
        <a href="/shop.php" class="footer-link"><i class="ti ti-shopping-bag"></i> Shop All</a>
        <a href="/account.php" class="footer-link"><i class="ti ti-user"></i> My Account</a>
        <a href="/cart.php" class="footer-link"><i class="ti ti-shopping-cart"></i> Cart</a>
        <a href="/track-order.php" class="footer-link"><i class="ti ti-truck"></i> Track Order</a>
        <a href="/admin/login.php" class="footer-link"><i class="ti ti-shield-lock"></i> Admin Panel</a>
      </div>

      <div>
        <div class="footer-col-title">Categories</div>
        <a href="/shop.php?cat=vapes" class="footer-link"><i class="ti ti-smoke"></i> Vapes</a>
        <a href="/shop.php?cat=electronics" class="footer-link"><i class="ti ti-device-mobile"></i> Electronics</a>
        <a href="/shop.php?cat=fashion" class="footer-link"><i class="ti ti-shirt"></i> Fashion</a>
        <a href="/shop.php?cat=books" class="footer-link"><i class="ti ti-book"></i> Books</a>
        <a href="/shop.php?featured=1" class="footer-link"><i class="ti ti-star"></i> Featured</a>
      </div>
    </div>

    <div class="footer-bottom">
      <span class="footer-copy">© <?= date('Y') ?> OnlineLambo · Houston, TX · All rights reserved</span>
      <div class="footer-bottom-badges">
        <span class="footer-bottom-badge" style="background:rgba(196,18,48,0.15);color:#FECDD3;border:1px solid rgba(196,18,48,0.25)">21+ Only</span>
        <span class="footer-bottom-badge" style="background:rgba(74,222,128,0.1);color:#86EFAC;border:1px solid rgba(74,222,128,0.2)">✓ Age Verified</span>
        <span class="footer-bottom-badge" style="background:rgba(255,255,255,0.06);color:rgba(255,255,255,0.5);border:1px solid rgba(255,255,255,0.12)">🔒 SSL Secure</span>
      </div>
    </div>

    <p class="footer-disclaimer">
      ⚠️ Must be 21+ to purchase. Products are not intended to diagnose, treat, cure, or prevent any disease.
      Keep out of reach of children. Statements have not been evaluated by the FDA. For tobacco use only where required by law.
    </p>

  </div>
</footer>

<script src="/assets/js/main.js"></script>
</body>
</html>
