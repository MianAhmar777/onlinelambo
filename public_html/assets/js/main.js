/* OnlineLambo — Main JS */
'use strict';

/* ── Age Gate ── */
(function(){
  if(localStorage.getItem('age_verified')==='1') return;
  const gate = document.getElementById('age-gate');
  if(gate) gate.style.display='flex';
})();

function ageVerify(){
  localStorage.setItem('age_verified','1');
  const gate = document.getElementById('age-gate');
  if(gate){ gate.style.opacity='0'; setTimeout(()=>gate.style.display='none',300); }
  fetch('/age-verify.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`verified=1&csrf_token=${getCsrf()}`});
}

/* ── Toast Notifications ── */
function showToast(msg, type='success'){
  const icons = {success:'ti-check',error:'ti-alert-circle',info:'ti-info-circle',cart:'ti-shopping-bag'};
  const icon = icons[type]||icons.success;
  let container = document.getElementById('toast-container');
  if(!container){
    container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container';
    document.body.prepend(container);
  }
  const toast = document.createElement('div');
  toast.className = 'toast';
  toast.innerHTML = `<i class="ti ${icon}" aria-hidden="true"></i>${msg}`;
  container.appendChild(toast);
  setTimeout(()=>{ toast.style.opacity='0'; setTimeout(()=>toast.remove(), 300); }, 2800);
}

/* ── Cart AJAX ── */
function addToCart(productId, qty=1){
  fetch('/cart-action.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`action=add&product_id=${productId}&qty=${qty}&csrf_token=${getCsrf()}`
  }).then(r=>r.json()).then(d=>{
    if(d.success){
      updateCartCount(d.cart_count);
      showToast(d.message||'Added to cart','cart');
    } else {
      showToast(d.message||'Error adding to cart','error');
    }
  }).catch(()=>showToast('Failed to add to cart','error'));
}

function updateCartCount(count){
  document.querySelectorAll('.cart-count,[data-cart-count]').forEach(el=>{
    el.textContent = count||0;
  });
  const badge = document.querySelector('.cart-btn-count');
  if(badge) badge.textContent = count||0;
}

function removeCartItem(id){
  fetch('/cart-action.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`action=remove&product_id=${id}&csrf_token=${getCsrf()}`
  }).then(r=>r.json()).then(d=>{
    if(d.success) location.reload();
  });
}

function updateQty(id, qty){
  if(qty<1){ removeCartItem(id); return; }
  fetch('/cart-action.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`action=update&product_id=${id}&qty=${qty}&csrf_token=${getCsrf()}`
  }).then(r=>r.json()).then(d=>{
    if(d.success) location.reload();
  });
}

function applyCoupon(){
  const code = document.getElementById('coupon-code');
  if(!code) return;
  fetch('/cart-action.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`action=coupon&code=${encodeURIComponent(code.value.trim())}&csrf_token=${getCsrf()}`
  }).then(r=>r.json()).then(d=>{
    showToast(d.message, d.success?'success':'error');
    if(d.success) location.reload();
  });
}

/* ── Wishlist ── */
function toggleWishlist(btn, productId){
  const active = btn.classList.contains('active');
  btn.classList.toggle('active');
  const icon = btn.querySelector('i');
  if(icon) icon.style.color = btn.classList.contains('active') ? '#EF4444' : '';
  showToast(
    btn.classList.contains('active') ? 'Saved to wishlist' : 'Removed from wishlist',
    'info'
  );
  fetch('/wishlist-action.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`action=${active?'remove':'add'}&product_id=${productId}&csrf_token=${getCsrf()}`
  }).catch(()=>{});

  // Update wishlist badge count
  const badge = document.getElementById('wishlist-badge');
  if(badge){
    let count = parseInt(badge.dataset.count)||0;
    count = btn.classList.contains('active') ? count+1 : Math.max(0,count-1);
    badge.dataset.count = count;
    badge.textContent = count;
    badge.className = 'icon-badge' + (count>0?' show':'');
  }
}

/* ── Search ── */
let searchTimer;
function initSearch(){
  const input = document.getElementById('header-search');
  const drop = document.getElementById('search-dropdown');
  if(!input||!drop) return;

  input.addEventListener('input', function(){
    clearTimeout(searchTimer);
    const q = this.value.trim();
    if(!q){ drop.style.display='none'; return; }
    searchTimer = setTimeout(()=>{
      fetch(`/search.php?q=${encodeURIComponent(q)}&ajax=1`)
        .then(r=>r.json())
        .then(data=>{
          if(!data.length){ drop.style.display='none'; return; }
          drop.innerHTML = data.map(p=>`
            <a href="/product.php?slug=${encodeURIComponent(p.slug)}" class="search-item">
              <div class="search-item-em">${escHtml(p.emoji||'📦')}</div>
              <div style="flex:1">
                <div class="search-item-name">${escHtml(p.name)}</div>
                <div class="search-item-cat">${escHtml(p.category||'')}</div>
              </div>
              <div class="search-item-price">$${parseFloat(p.price).toFixed(2)}</div>
            </a>`).join('') + `
            <a href="/shop.php?q=${encodeURIComponent(q)}" class="search-item search-item-viewall">
              View all results for "${escHtml(q)}" <i class="ti ti-arrow-right" aria-hidden="true"></i>
            </a>`;
          drop.style.display='block';
        }).catch(()=>{ drop.style.display='none'; });
    }, 250);
  });

  input.addEventListener('keydown', function(e){
    if(e.key === 'Enter'){
      const q = this.value.trim();
      if(q) window.location.href = `/shop.php?q=${encodeURIComponent(q)}`;
    }
  });

  input.addEventListener('blur', ()=>setTimeout(()=>drop.style.display='none', 200));
  input.addEventListener('focus', function(){
    if(this.value.trim() && drop.children.length) drop.style.display='block';
  });
}

/* ── Product Gallery ── */
function initGallery(){
  document.querySelectorAll('.pd-thumb').forEach(thumb=>{
    thumb.addEventListener('click', function(){
      document.querySelectorAll('.pd-thumb').forEach(t=>t.classList.remove('active'));
      this.classList.add('active');
      const main = document.getElementById('pd-main-img');
      if(main) main.textContent = this.dataset.emoji || this.textContent;
    });
  });
}

/* ── Qty Controls ── */
function initQtyControls(){
  document.querySelectorAll('[data-qty-control]').forEach(wrap=>{
    const minus = wrap.querySelector('[data-qty-minus]');
    const plus  = wrap.querySelector('[data-qty-plus]');
    const val   = wrap.querySelector('[data-qty-value]');
    const inp   = wrap.querySelector('[data-qty-input]');
    const productId = wrap.dataset.productId;
    if(!val) return;
    let current = parseInt(val.textContent)||1;

    if(minus) minus.addEventListener('click',()=>{
      current = Math.max(1,current-1);
      val.textContent = current;
      if(inp) inp.value = current;
      if(productId && wrap.dataset.cartMode) updateQty(productId, current);
    });
    if(plus) plus.addEventListener('click',()=>{
      current++;
      val.textContent = current;
      if(inp) inp.value = current;
    });
  });
}

/* ── Tabs ── */
function initTabs(){
  document.querySelectorAll('[data-tab-group]').forEach(group=>{
    const name = group.dataset.tabGroup;
    const tabs = document.querySelectorAll(`[data-tab="${name}"]`);
    const panes = document.querySelectorAll(`[data-pane="${name}"]`);
    tabs.forEach(tab=>{
      tab.addEventListener('click',()=>{
        tabs.forEach(t=>t.classList.remove('active'));
        panes.forEach(p=>p.classList.remove('active'));
        tab.classList.add('active');
        const target = document.querySelector(`[data-pane="${name}"][data-id="${tab.dataset.id}"]`);
        if(target) target.classList.add('active');
      });
    });
  });
}

/* ── Mobile Menu ── */
/* Handled by inline script in header.php (includes icon toggle + aria) */
function initMobileMenu(){}

/* ── Newsletter ── */
function subscribeNewsletter(form){
  const email = form.querySelector('[name=email]');
  const msg = form.querySelector('.newsletter-msg');
  if(!email) return false;
  fetch('/newsletter.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`email=${encodeURIComponent(email.value)}&csrf_token=${getCsrf()}`
  }).then(r=>r.json()).then(d=>{
    if(msg){
      msg.textContent = d.message;
      msg.className = 'newsletter-msg ' + (d.success?'text-success':'text-error');
      msg.style.display = 'inline-block';
    }
    if(d.success){ email.value=''; showToast(d.message,'success'); }
    else showToast(d.message,'error');
  }).catch(()=>showToast('Subscription failed','error'));
  return false;
}

/* ── Helpers ── */
function getCsrf(){
  const meta = document.querySelector('meta[name=csrf-token]');
  return meta ? meta.content : (document.querySelector('[name=csrf_token]')?.value||'');
}

function escHtml(s){
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

/* ── Star Rating Input ── */
function initStarRating(){
  document.querySelectorAll('.star-rating-input').forEach(wrap=>{
    const stars = wrap.querySelectorAll('.star');
    const input = wrap.querySelector('input[type=hidden]');
    stars.forEach((star,i)=>{
      star.addEventListener('mouseenter',()=>{
        stars.forEach((s,j)=>s.style.color = j<=i ? '#F59E0B' : '#DDD');
      });
      star.addEventListener('mouseleave',()=>{
        const val = parseInt(input?.value)||0;
        stars.forEach((s,j)=>s.style.color = j<val ? '#F59E0B' : '#DDD');
      });
      star.addEventListener('click',()=>{
        if(input) input.value = i+1;
        stars.forEach((s,j)=>s.style.color = j<=i ? '#F59E0B' : '#DDD');
      });
    });
  });
}

/* ── Track order status progress ── */
function initTrackProgress(){
  const steps = ['pending','processing','shipped','delivered'];
  const currentStatus = document.getElementById('track-status')?.dataset.status;
  if(!currentStatus) return;
  const idx = steps.indexOf(currentStatus);
  const fill = document.getElementById('track-line-fill');
  if(fill) fill.style.width = Math.max(0,(idx/3*100))+'%';
  document.querySelectorAll('.track-step').forEach((step,i)=>{
    if(i<=idx) step.classList.add('done');
  });
}

/* ── Init ── */
document.addEventListener('DOMContentLoaded',()=>{
  initSearch();
  initGallery();
  initQtyControls();
  initTabs();
  initMobileMenu();
  initStarRating();
  initTrackProgress();
});
