/**
 * assets/js/main.js
 * Gir Forest Luxury Storefront Controller:
 * - Strict Login Gating (Cart, Wishlist, Checkout, Orders, Reviews, Profile, Notifications)
 * - Strict EN/GU Isolation (digits, weights, prices, coupons, alerts)
 * - Product Quick View & Image Zoom Lightbox + Multiple Images + Related Products
 * - Product Side-by-Side Comparison + Recently Viewed History
 * - Coupon Code Validator (`api/apply_coupon.php`) + UPI QR / Uploaded QR Override
 */
(function () {
  'use strict';

  const GU_DIGITS = ['૦', '૧', '૨', '૩', '૪', '૫', '૬', '૭', '૮', '૯'];
  let currentLang = (function () {
    const p = new URLSearchParams(window.location.search).get('lang');
    if (p === 'en' || p === 'gu') return p;
    return localStorage.getItem('rajKrupaLang') || localStorage.getItem('site_lang') || 'en';
  })();

  let cart = [];
  let compareList = [];
  let appliedDiscount = 0;
  let appliedCouponCode = '';
  let couponValidatedSubtotal = null;
  let couponRequestId = 0;
  let couponRequestActive = false;
  let searchLogTimer = null;
  let lastLoggedSearch = '';

  if (window.RKM_CUST_LOGGED_IN) {
    try { cart = JSON.parse(localStorage.getItem('rkm_cart_' + (window.RKM_CUST_PHONE || 'cust')) || '[]') || []; } catch (e) { cart = []; }
  }

  let verifiedPhone = '';
  let verifiedToken = '';
  let submittedUtr = '';
  let submittedUtrAmount = null;
  let checkoutDeliveryPincode = '';
  let checkoutDeliveryAvailable = false;
  let checkoutDeliveryRequest = 0;

  function toGuDigits(val) {
    return String(val).replace(/[0-9]/g, (d) => GU_DIGITS[Number(d)]);
  }

  function fmtNum(val) {
    return currentLang === 'gu' ? toGuDigits(val) : String(val);
  }

  function formatMoney(amount) {
    const num = Number(amount || 0);
    const fixed = Number.isInteger(num) ? String(num) : num.toFixed(2);
    return '₹' + fmtNum(fixed);
  }

  function t(en, gu) {
    return currentLang === 'gu' ? gu : en;
  }

  function apiBase(path) {
    const base = window.RKM_BASE_URL || '/raj_krupa_mango_farm';
    return base.replace(/\/$/, '') + '/' + path.replace(/^\//, '');
  }

  function requireCustomerAuth() {
    if (window.RKM_CUST_LOGGED_IN) return true;
    showToast(t('Please login to your customer account first.', 'કૃપા કરીને પહેલાં તમારા ગ્રાહક ખાતામાં લોગિન કરો.'));
    setTimeout(() => {
      window.location.href = (window.RKM_LOGIN_URL || apiBase('customer/login.php')) + '?lang=' + encodeURIComponent(currentLang);
    }, 600);
    return false;
  }

  function setLanguage(lang) {
    currentLang = (lang === 'gu') ? 'gu' : 'en';
    localStorage.setItem('rajKrupaLang', currentLang);
    localStorage.setItem('site_lang', currentLang);
    document.documentElement.lang = currentLang;

    document.querySelectorAll('.lang-el').forEach((el) => {
      const txt = el.getAttribute(currentLang === 'gu' ? 'data-gu' : 'data-en');
      if (txt !== null) el.textContent = txt;
    });

    document.querySelectorAll('[data-ph-en]').forEach((el) => {
      const ph = el.getAttribute(currentLang === 'gu' ? 'data-ph-gu' : 'data-ph-en');
      if (ph !== null) el.placeholder = ph;
    });

    document.querySelectorAll('.price-fmt').forEach((el) => {
      el.textContent = formatMoney(el.getAttribute('data-price') || '0');
    });

    document.querySelectorAll('.num-fmt').forEach((el) => {
      el.textContent = fmtNum(el.getAttribute('data-num') || '');
    });

    const toggleBtn = document.getElementById('langToggleBtn');
    if (toggleBtn) toggleBtn.textContent = currentLang === 'gu' ? 'English' : 'ગુજરાતી';

    document.querySelectorAll('[data-lang-link]').forEach((a) => {
      try {
        const u = new URL(a.getAttribute('href'), window.location.href);
        u.searchParams.set('lang', currentLang);
        a.setAttribute('href', u.pathname + u.search + u.hash);
      } catch (e) {}
    });

    renderCart();
    renderRecentlyViewed();
    if (typeof window.onRkmLangChange === 'function') window.onRkmLangChange(currentLang);
  }

  function saveCart() {
    if (!window.RKM_CUST_LOGGED_IN) return;
    localStorage.setItem('rkm_cart_' + (window.RKM_CUST_PHONE || 'cust'), JSON.stringify(cart));
  }

  async function logCustomerActivity(event, details = {}) {
    if (!window.RKM_CUST_LOGGED_IN) return;
    try {
      const response = await fetch(apiBase('api/customer_activity.php'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.RKM_CSRF_TOKEN || ''
        },
        body: JSON.stringify(Object.assign({ event }, details))
      });
      if (!response.ok) console.warn('Customer activity could not be recorded:', event);
    } catch (error) {
      console.warn('Customer activity request failed:', event);
    }
  }

  function addToCart(product) {
    if (!requireCustomerAuth()) return;
    const existing = cart.find((item) => Number(item.id) === Number(product.id));
    if (existing) {
      if (existing.quantity < Number(product.stock || 99)) {
        existing.quantity += 1;
      } else {
        showToast(t('Maximum available farm stock reached.', 'ઉપલબ્ધ ફાર્મ સ્ટોકની મર્યાદા પૂરી થઈ છે.'));
        return;
      }
    } else {
      cart.push({
        id: Number(product.id),
        name: product.name_en,
        name_en: product.name_en,
        name_gu: product.name_gu,
        weight: product.weight,
        weight_gu: product.weight_gu || product.weight,
        price: Number(product.price),
        image: product.image_url,
        quantity: 1
      });
    }
    logCustomerActivity('cart_added', { product_id: Number(product.id) });
    saveCart();
    renderCart();
    showToast(t('Added to your basket!', 'બાસ્કેટમાં ઉમેર્યું!'));
  }

  function updateQty(id, delta) {
    const idx = cart.findIndex((i) => Number(i.id) === Number(id));
    if (idx === -1) return;
    cart[idx].quantity += delta;
    if (cart[idx].quantity <= 0) {
      cart.splice(idx, 1);
      logCustomerActivity('cart_removed', { product_id: Number(id) });
    } else {
      logCustomerActivity('cart_quantity_changed', { product_id: Number(id) });
    }
    saveCart();
    renderCart();
  }

  function clearCart() {
    cart = [];
    appliedDiscount = 0;
    appliedCouponCode = '';
    saveCart();
    renderCart();
  }

  function getCartTotals() {
    const subtotal = cart.reduce((acc, i) => acc + Number(i.price) * Number(i.quantity), 0);
    const gstRate = Number(window.RKM_GST_RATE || 0);
    const gstAmount = Math.round(subtotal * (gstRate / 100) * 100) / 100;
    const deliveryFee = Number(window.RKM_DELIVERY_CHARGE || 0);
    const discount = Math.min(subtotal, Number(appliedDiscount || 0));
    const count = cart.reduce((acc, i) => acc + Number(i.quantity), 0);
    return { subtotal, gstAmount, deliveryFee, discount, total: Math.max(0, subtotal + gstAmount - discount + deliveryFee), count };
  }

  function renderCart() {
    let totals = getCartTotals();
    if (appliedCouponCode && couponValidatedSubtotal !== totals.subtotal && !couponRequestActive) {
      appliedDiscount = 0;
      submittedUtr = '';
      submittedUtrAmount = null;
      totals = getCartTotals();
      applyCouponCode({ restore: true });
    }
    const { subtotal, gstAmount, deliveryFee, discount, total, count } = totals;
    document.querySelectorAll('.cart-count-badge').forEach((b) => {
      b.textContent = fmtNum(count);
    });

    const list = document.getElementById('cartItemsContainer');
    const subEl = document.getElementById('cartSubtotal');
    const delEl = document.getElementById('cartDeliveryFee');
    const totEl = document.getElementById('cartGrandTotal');

    if (subEl) subEl.textContent = formatMoney(subtotal);
    if (delEl) delEl.textContent = deliveryFee > 0 ? formatMoney(deliveryFee) : t('FREE', 'મફત');
    if (totEl) totEl.textContent = formatMoney(total);

    const discRow = document.getElementById('cartDiscountRow');
    const discEl = document.getElementById('cartDiscountAmount');
    if (discRow && discEl) {
      discRow.classList.toggle('hidden', discount <= 0);
      discEl.textContent = '-' + formatMoney(discount);
    }

    const gstRow = document.getElementById('cartGstRow');
    const gstEl = document.getElementById('cartGstAmount');
    if (gstRow && gstEl) {
      gstRow.classList.toggle('hidden', gstAmount <= 0);
      gstEl.textContent = formatMoney(gstAmount);
    }

    const checkoutStep = document.getElementById('checkoutStep3');
    if (checkoutStep && !checkoutStep.classList.contains('hidden')) renderUpiQr();
    if (!list) return;
    list.innerHTML = '';

    if (!window.RKM_CUST_LOGGED_IN) {
      const g = document.createElement('div');
      g.className = 'text-center py-10 text-stone-400 text-xs space-y-3';
      const p = document.createElement('p');
      p.textContent = t('Sign in to add products and manage your basket.', 'બાસ્કેટમાં કેરી ઉમેરવા કૃપા કરીને લોગિન કરો.');
      const a = document.createElement('a');
      a.href = window.RKM_LOGIN_URL || apiBase('customer/login.php');
      a.className = 'gold-btn px-5 py-2.5 text-xs inline-block';
      a.textContent = t('Customer Login', 'ગ્રાહક લોગિન');
      g.appendChild(p);
      g.appendChild(a);
      list.appendChild(g);
      return;
    }

    if (cart.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'text-center py-10 text-stone-400 text-sm';
      empty.textContent = t('Your mango basket is currently empty.', 'તમારું કેરી બાસ્કેટ હાલમાં ખાલી છે.');
      list.appendChild(empty);
      return;
    }

    cart.forEach((item) => {
      const row = document.createElement('div');
      row.className = 'flex items-center justify-between gap-3 p-3 rounded-2xl bg-onyx-900 border border-stone-800';

      const info = document.createElement('div');
      info.className = 'min-w-0 flex-1';

      const title = document.createElement('div');
      title.className = 'text-xs font-bold text-white truncate';
      title.textContent = currentLang === 'gu' ? (item.name_gu || item.name_en) : item.name_en;

      const meta = document.createElement('div');
      meta.className = 'text-[11px] text-gold-400 mt-0.5';
      meta.textContent = (currentLang === 'gu' ? (item.weight_gu || toGuDigits(item.weight)) : item.weight) + ' × ' + formatMoney(item.price);

      info.appendChild(title);
      info.appendChild(meta);

      const controls = document.createElement('div');
      controls.className = 'flex items-center gap-1.5 shrink-0';

      const btnMinus = document.createElement('button');
      btnMinus.type = 'button';
      btnMinus.className = 'w-7 h-7 rounded-lg bg-onyx-800 text-white font-bold hover:bg-red-900';
      btnMinus.textContent = '-';
      btnMinus.onclick = () => updateQty(item.id, -1);

      const qtySpan = document.createElement('span');
      qtySpan.className = 'text-xs font-bold w-6 text-center text-white';
      qtySpan.textContent = fmtNum(item.quantity);

      const btnPlus = document.createElement('button');
      btnPlus.type = 'button';
      btnPlus.className = 'w-7 h-7 rounded-lg bg-onyx-800 text-white font-bold hover:bg-gold-500 hover:text-onyx-950';
      btnPlus.textContent = '+';
      btnPlus.onclick = () => updateQty(item.id, 1);

      controls.appendChild(btnMinus);
      controls.appendChild(qtySpan);
      controls.appendChild(btnPlus);

      row.appendChild(info);
      row.appendChild(controls);
      list.appendChild(row);
    });
  }

  async function applyCouponCode(options = {}) {
    if (!requireCustomerAuth()) return;
    const restoring = options.restore === true;
    if (restoring && couponRequestActive) return;
    const requestId = ++couponRequestId;
    couponRequestActive = true;
    const input = document.getElementById('cartCouponInput');
    const code = restoring ? '' : (input?.value || '').trim().toUpperCase();
    const box = document.getElementById('couponMsgBox');
    const { subtotal } = getCartTotals();
    if (box && !restoring) box.classList.remove('hidden');

    try {
      const res = await fetch(apiBase('api/apply_coupon.php'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.RKM_CSRF_TOKEN || ''
        },
        body: JSON.stringify({ action: restoring ? 'restore' : 'apply', code, subtotal })
      });
      const data = await res.json();
      if (requestId !== couponRequestId) return;
      couponValidatedSubtotal = subtotal;
      if (data.success && data.applied !== false) {
        appliedDiscount = Number(data.discount_amount || 0);
        appliedCouponCode = data.code || '';
        if (input) input.value = appliedCouponCode;
        if (box) {
          box.className = 'text-[11px] text-emerald-300 mt-1';
          box.textContent = currentLang === 'gu' ? data.message_gu : data.message_en;
          box.classList.toggle('hidden', restoring && !data.message_en && !data.message_gu);
        }
      } else {
        appliedDiscount = 0;
        appliedCouponCode = '';
        if (input && restoring) input.value = '';
        if (box) {
          box.className = 'text-[11px] text-red-300 mt-1';
          box.textContent = currentLang === 'gu' ? (data.message_gu || data.message_en || '') : (data.message_en || data.message_gu || '');
          box.classList.toggle('hidden', restoring && !box.textContent);
        }
      }
    } catch (error) {
      if (requestId !== couponRequestId) return;
      appliedDiscount = 0;
      appliedCouponCode = '';
      couponValidatedSubtotal = subtotal;
      if (restoring) return;
      if (box) {
        box.classList.remove('hidden');
        box.className = 'text-[11px] text-red-300 mt-1';
        box.textContent = t('Coupon could not be checked. Please try again.', 'કૂપન ચકાસી શકાયું નથી. કૃપા કરીને ફરી પ્રયાસ કરો.');
      }
    } finally {
      if (requestId === couponRequestId) {
        couponRequestActive = false;
        renderCart();
      }
    }
  }

  // Product Quick View Modal + Image Gallery + Zoom + Recently Viewed Tracker
  function openProductDetail(product) {
    if (window.RKM_CUST_LOGGED_IN) {
      try {
        let rv = JSON.parse(localStorage.getItem('rkm_recent') || '[]') || [];
        rv = rv.filter((x) => Number(x.id) !== Number(product.id));
        rv.unshift(product);
        localStorage.setItem('rkm_recent', JSON.stringify(rv.slice(0, 4)));
        renderRecentlyViewed();
      } catch (e) {}
    }

    const modal = document.getElementById('productDetailModal');
    if (!modal) return;
    const mainImg = document.getElementById('pdMainImg');
    const thumbs = document.getElementById('pdThumbs');
    const imgs = [product.image_url].concat(Array.isArray(product.extra_images) ? product.extra_images : []).filter(Boolean);

    if (mainImg) mainImg.src = imgs[0];
    if (thumbs) {
      thumbs.innerHTML = '';
      imgs.forEach((src) => {
        const b = document.createElement('img');
        b.src = src;
        b.className = 'w-14 h-14 rounded-xl object-cover border border-gold-500/40 cursor-pointer hover:scale-105 transition';
        b.onclick = () => { if (mainImg) mainImg.src = src; };
        thumbs.appendChild(b);
      });
    }

    document.getElementById('pdTitle').textContent = currentLang === 'gu' ? product.name_gu : product.name_en;
    document.getElementById('pdWeight').textContent = currentLang === 'gu' ? (product.weight_gu || product.weight) : product.weight;
    document.getElementById('pdPrice').textContent = formatMoney(product.price);
    document.getElementById('pdDesc').textContent = currentLang === 'gu' ? product.description_gu : product.description_en;
    document.getElementById('pdStock').textContent = Number(product.stock) > 0
      ? t('In Stock: ' + product.stock + ' Boxes', 'ઉપલબ્ધ સ્ટોક: ' + toGuDigits(product.stock) + ' બોક્સ')
      : t('Out of Stock', 'સ્ટોક પૂર્ણ');

    const addBtn = document.getElementById('pdAddBtn');
    if (addBtn) {
      addBtn.onclick = () => { addToCart(product); modal.classList.add('hidden'); };
    }
    const fullLink = document.getElementById('pdFullLink');
    if (fullLink) {
      fullLink.href = apiBase('product.php?id=' + encodeURIComponent(product.id)) + '&lang=' + encodeURIComponent(currentLang);
    }
    const shareBtn = document.getElementById('pdShareBtn');
    if (shareBtn) {
      shareBtn.onclick = () => shareProduct(product);
    }
    modal.classList.remove('hidden');
  }

  function shareProduct(product) {
    const url = window.location.origin + apiBase('product.php?id=' + encodeURIComponent(product.id));
    const title = currentLang === 'gu' ? product.name_gu : product.name_en;
    const text = title + ' - ' + formatMoney(product.price) + ' (Raj Krupa Mango Farm)';
    if (navigator.share) {
      navigator.share({ title, text, url }).catch(() => {});
    } else if (navigator.clipboard) {
      navigator.clipboard.writeText(url);
      showToast(t('Product link copied!', 'પ્રોડક્ટ લિંક કોપી થઈ!'));
    } else {
      window.open('https://wa.me/?text=' + encodeURIComponent(text + ' ' + url), '_blank');
    }
  }

  let currentOfferIdx = 0;
  let offerTimer = null;
  function goOfferSlide(idx) {
    const track = document.getElementById('offerSliderTrack');
    if (!track || !track.children.length) return;
    const total = track.children.length;
    currentOfferIdx = ((idx % total) + total) % total;
    track.style.transform = `translateX(-${currentOfferIdx * 100}%)`;
    document.querySelectorAll('[data-slide-dot]').forEach((d, i) => {
      d.className = i === currentOfferIdx
        ? 'w-6 h-2.5 rounded-full transition bg-gold-400'
        : 'w-2.5 h-2.5 rounded-full transition bg-stone-600';
    });
  }
  function moveOfferSlide(delta) {
    goOfferSlide(currentOfferIdx + delta);
  }
  function filterGallery(cat, btn) {
    document.querySelectorAll('.gal-filter-btn').forEach((b) => {
      b.className = 'gal-filter-btn bg-onyx-850 border border-stone-700 text-stone-300 px-3 py-1.5 rounded-xl lang-el';
    });
    if (btn) btn.className = 'gal-filter-btn bg-gold-500 text-onyx-950 px-3 py-1.5 rounded-xl lang-el';
    document.querySelectorAll('.gallery-item').forEach((card) => {
      const c = card.getAttribute('data-gcat') || '';
      card.classList.toggle('hidden', cat !== 'all' && c.toLowerCase() !== cat.toLowerCase());
    });
  }

  function renderRecentlyViewed() {
    const sec = document.getElementById('recentlyViewedSection');
    const wrap = document.getElementById('recentlyViewedList');
    if (!sec || !wrap) return;
    if (!window.RKM_CUST_LOGGED_IN) { sec.classList.add('hidden'); return; }
    let rv = [];
    try { rv = JSON.parse(localStorage.getItem('rkm_recent') || '[]') || []; } catch (e) {}
    if (rv.length === 0) { sec.classList.add('hidden'); return; }
    sec.classList.remove('hidden');
    wrap.innerHTML = '';
    rv.forEach((p) => {
      const c = document.createElement('div');
      c.className = 'glass-card rounded-2xl p-3 flex items-center gap-3 text-xs cursor-pointer';
      c.onclick = () => openProductDetail(p);
      const im = document.createElement('img');
      im.src = p.image_url || apiBase('assets/images/mango-placeholder.svg');
      im.className = 'w-12 h-12 rounded-xl object-cover';
      im.alt = currentLang === 'gu' ? (p.name_gu || p.name_en || '') : (p.name_en || p.name_gu || '');
      im.loading = 'lazy';
      im.onerror = () => { im.onerror = null; im.src = apiBase('assets/images/mango-placeholder.svg'); };
      const tx = document.createElement('div');
      const nm = document.createElement('div');
      nm.className = 'font-bold text-white truncate max-w-[160px]';
      nm.textContent = currentLang === 'gu' ? p.name_gu : p.name_en;
      const pr = document.createElement('div');
      pr.className = 'text-gold-400 font-black';
      pr.textContent = formatMoney(p.price);
      tx.appendChild(nm);
      tx.appendChild(pr);
      c.appendChild(im);
      c.appendChild(tx);
      wrap.appendChild(c);
    });
  }

  function toggleCompare(product) {
    const idx = compareList.findIndex((x) => Number(x.id) === Number(product.id));
    if (idx >= 0) {
      compareList.splice(idx, 1);
    } else {
      if (compareList.length >= 3) compareList.shift();
      compareList.push(product);
    }
    renderCompareBar();
  }

  function renderCompareBar() {
    const bar = document.getElementById('compareBar');
    const grid = document.getElementById('compareGrid');
    if (!bar || !grid) return;
    bar.classList.toggle('hidden', compareList.length === 0);
    grid.innerHTML = '';
    compareList.forEach((p) => {
      const col = document.createElement('div');
      col.className = 'p-3 rounded-2xl bg-onyx-900 border border-gold-500/30 text-xs space-y-1';
      col.innerHTML = '';
      const tEl = document.createElement('div');
      tEl.className = 'font-bold text-white truncate';
      tEl.textContent = currentLang === 'gu' ? p.name_gu : p.name_en;
      const wEl = document.createElement('div');
      wEl.className = 'text-stone-400';
      wEl.textContent = (currentLang === 'gu' ? (p.weight_gu || p.weight) : p.weight) + ' • ' + formatMoney(p.price);
      const sEl = document.createElement('div');
      sEl.className = 'text-emerald-400 font-bold';
      sEl.textContent = t('Stock: ' + p.stock, 'સ્ટોક: ' + toGuDigits(p.stock));
      col.appendChild(tEl);
      col.appendChild(wEl);
      col.appendChild(sEl);
      grid.appendChild(col);
    });
  }

  async function toggleWishlist(productId, btnEl) {
    if (!requireCustomerAuth()) return;
    const res = await fetch(apiBase('api/wishlist.php'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.RKM_CSRF_TOKEN || '' },
      body: JSON.stringify({ action: 'toggle', product_id: productId })
    });
    const data = await res.json();
    if (data.requires_login) { requireCustomerAuth(); return; }
    if (data.success && btnEl) {
      btnEl.classList.toggle('text-rose-500', !!data.in_wishlist);
      btnEl.classList.toggle('text-stone-400', !data.in_wishlist);
      showToast(currentLang === 'gu' ? data.message_gu : data.message_en);
    }
  }

  async function toggleReviewLike(reviewId, countSpan) {
    if (!requireCustomerAuth()) return;
    const res = await fetch(apiBase('api/review_like.php'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.RKM_CSRF_TOKEN || '' },
      body: JSON.stringify({ review_id: reviewId })
    });
    const data = await res.json();
    if (data.success && countSpan) countSpan.textContent = fmtNum(data.count);
  }

  function showToast(msg) {
    const toast = document.createElement('div');
    toast.className = 'fixed top-20 right-4 z-[90] px-4 py-3 rounded-2xl bg-onyx-900 border border-gold-500/40 text-gold-300 text-xs font-bold shadow-2xl animate-fade-up';
    toast.textContent = msg;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 2600);
  }

  async function checkDeliveryArea() {
    const input = document.getElementById('pincodeInput');
    const box = document.getElementById('pincodeResult');
    if (!input || !box) return;
    const q = input.value.trim();
    box.classList.remove('hidden');
    if (!q) {
      box.className = 'mt-3 p-3 rounded-xl text-xs bg-red-950/60 border border-red-600/40 text-red-200';
      box.textContent = t('Please enter your PIN code or city name.', 'કૃપા કરીને તમારો પિન કોડ અથવા શહેરનું નામ દાખલ કરો.');
      return;
    }
    const res = await fetch(apiBase('api/check_delivery.php?query=' + encodeURIComponent(q)));
    const data = await res.json();
    if (data.available) {
      window.RKM_DELIVERY_CHARGE = Number(data.delivery_charge || 0);
      const cityField = document.getElementById('custCity');
      const pinField = document.getElementById('custPincode');
      if (cityField && !cityField.value) cityField.value = data.city_name || '';
      if (pinField && data.pincode && !pinField.value) pinField.value = data.pincode;
      renderCart();
      box.className = 'mt-3 p-3 rounded-xl text-xs bg-emerald-950/60 border border-emerald-500/40 text-emerald-200';
      box.textContent = currentLang === 'gu' ? data.message_gu : data.message_en;
    } else {
      window.RKM_DELIVERY_CHARGE = 0;
      renderCart();
      box.className = 'mt-3 p-3 rounded-xl text-xs bg-red-950/60 border border-red-600/40 text-red-200';
      box.textContent = currentLang === 'gu' ? data.message_gu : data.message_en;
    }
  }

  function renderUpiQr() {
    const { total } = getCartTotals();
    const upiId = window.RKM_UPI_ID || 'jenilpatel9089@oksbi';
    const receiver = window.RKM_UPI_RECEIVER || 'Raj Krupa Mango Farm';
    const upiUri = `upi://pay?pa=${encodeURIComponent(upiId)}&pn=${encodeURIComponent(receiver)}&am=${total.toFixed(2)}&cu=INR&tn=${encodeURIComponent('Raj Krupa Mango Order')}`;

    const amountBadge = document.getElementById('qrAmountLabel');
    if (amountBadge) amountBadge.textContent = formatMoney(total);
    const recEl = document.getElementById('qrReceiverLabel');
    if (recEl) recEl.textContent = receiver;
    const upiLink = document.getElementById('upiAppPayBtn');
    if (upiLink) upiLink.href = upiUri;

    const container = document.getElementById('dynamicQrCanvas');
    if (!container) return;
    container.innerHTML = '';

    if (typeof window.QRCode === 'function') {
      new window.QRCode(container, { text: upiUri, width: 184, height: 184, colorDark: '#000000', colorLight: '#ffffff', correctLevel: window.QRCode.CorrectLevel.M });
    } else {
      const message = document.createElement('p');
      message.className = 'max-w-44 p-3 text-xs text-red-700';
      message.textContent = t(
        'QR is unavailable. Use the Open UPI App button or reload this page.',
        'QR ઉપલબ્ધ નથી. UPI એપ ખોલો બટન વાપરો અથવા પેજ ફરી ખોલો.'
      );
      container.appendChild(message);
    }
  }

  function setCheckoutStep(step) {
    [1, 2, 3].forEach((n) => {
      document.getElementById('checkoutStep' + n)?.classList.toggle('hidden', n !== step);
      const pill = document.getElementById('stepPill' + n);
      if (pill) {
        pill.className = n === step
          ? 'px-3 py-1 rounded-full text-[11px] font-bold bg-gold-500 text-onyx-950'
          : 'px-3 py-1 rounded-full text-[11px] font-bold bg-onyx-800 text-stone-400';
      }
    });
    if (step === 3) renderUpiQr();
  }

  function showCheckoutDeliveryStatus(message, available) {
    const box = document.getElementById('checkoutDeliveryStatus');
    if (!box) return;
    box.className = available
      ? 'p-3 rounded-xl text-xs bg-emerald-950/60 border border-emerald-500/40 text-emerald-200'
      : 'p-3 rounded-xl text-xs bg-red-950/60 border border-red-600/40 text-red-200';
    box.textContent = message;
  }

  async function checkCheckoutDelivery() {
    const pinField = document.getElementById('custPincode');
    if (!pinField) return false;

    const pincode = pinField.value.trim();
    if (checkoutDeliveryAvailable && checkoutDeliveryPincode === pincode) return true;
    const requestId = ++checkoutDeliveryRequest;
    checkoutDeliveryPincode = '';
        checkoutDeliveryAvailable = false;
    window.RKM_DELIVERY_CHARGE = 0;
    submittedUtr = '';
    submittedUtrAmount = null;

    if (!/^\d{6}$/.test(pincode)) {
      showCheckoutDeliveryStatus(
        t('Enter a valid 6-digit PIN code to check delivery.', 'ડિલિવરી તપાસવા માટે ૬ અંકનો સાચો પિન કોડ દાખલ કરો.'),
        false
      );
      renderCart();
      return false;
    }

    showCheckoutDeliveryStatus(t('Checking delivery and shipping fee...', 'ડિલિવરી અને ચાર્જ તપાસી રહ્યા છીએ...'), false);
    try {
      const res = await fetch(apiBase('api/check_delivery.php?query=' + encodeURIComponent(pincode)));
      const data = await res.json();
      if (requestId !== checkoutDeliveryRequest) return false;
      if (!data.available) {
        showCheckoutDeliveryStatus(
          t('Delivery is not available for this PIN code. Contact farm support before ordering.', 'આ પિન કોડ પર ડિલિવરી ઉપલબ્ધ નથી. ઓર્ડર કરતાં પહેલાં ફાર્મનો સંપર્ક કરો.'),
          false
        );
        renderCart();
        return false;
      }

      checkoutDeliveryPincode = pincode;
      checkoutDeliveryAvailable = true;
      window.RKM_DELIVERY_CHARGE = Number(data.delivery_charge || 0);
      const cityField = document.getElementById('custCity');
      if (cityField && data.city_name) cityField.value = data.city_name;
      showCheckoutDeliveryStatus(currentLang === 'gu' ? data.message_gu : data.message_en, true);
      renderCart();
      const checkoutStep = document.getElementById('checkoutStep3');
      if (checkoutStep && !checkoutStep.classList.contains('hidden')) renderUpiQr();
      return true;
    } catch (error) {
      if (requestId === checkoutDeliveryRequest) {
        showCheckoutDeliveryStatus(
          t('Could not check delivery. Please try again before continuing.', 'ડિલિવરી તપાસી શકાઈ નથી. આગળ વધતાં પહેલાં ફરી પ્રયાસ કરો.'),
          false
        );
        renderCart();
      }
      return false;
    }
  }

  async function continueToOtp() {
    if (cart.length === 0) {
      alert(t('Your cart is empty.', 'તમારું કાર્ટ ખાલી છે.'));
      return;
    }
    if (!document.getElementById('custName')?.value.trim()
      || !document.getElementById('custAddress')?.value.trim()) {
      alert(t('Please complete your name and delivery address.', 'કૃપા કરીને નામ અને ડિલિવરી સરનામું ભરો.'));
      return;
    }
    if (!await checkCheckoutDelivery()) return;
    if (!document.getElementById('custCity')?.value.trim()) {
      alert(t('Enter your delivery city.', 'તમારું ડિલિવરી શહેર લખો.'));
      return;
    }
    logCustomerActivity('checkout_started');
    setCheckoutStep(2);
  }

  async function sendCheckoutOtp() {
    const phone = (document.getElementById('custPhone')?.value || '').replace(/\D/g, '').slice(-10);
    const box = document.getElementById('otpStatusBox');
    if (!box) return;
    box.classList.remove('hidden');
    const res = await fetch(apiBase('api/customer_otp.php'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.RKM_CSRF_TOKEN || '' },
      body: JSON.stringify({ action: 'send_otp', phone, action_type: 'checkout' })
    });
    const data = await res.json();
    if (data.success) {
      let msg = currentLang === 'gu' ? data.message_gu : data.message_en;
      if (data.otp_for_testing) {
        msg += ' ' + t(`[Local SMS OTP: ${data.otp_for_testing}]`, `[લોકલ OTP: ${fmtNum(data.otp_for_testing)}]`);
        const otpEl = document.getElementById('custOtpInput');
        if (otpEl) otpEl.value = data.otp_for_testing;
      }
      box.className = 'p-3 rounded-xl text-xs bg-emerald-950/60 border border-emerald-500/40 text-emerald-200';
      box.textContent = msg;
      document.getElementById('otpVerifyRow')?.classList.remove('hidden');
    } else {
      box.className = 'p-3 rounded-xl text-xs bg-red-950/60 border border-red-600/40 text-red-200';
      box.textContent = currentLang === 'gu' ? data.message_gu : data.message_en;
    }
  }

  async function verifyCheckoutOtp() {
    const phone = (document.getElementById('custPhone')?.value || '').replace(/\D/g, '').slice(-10);
    const code = (document.getElementById('custOtpInput')?.value || '').trim();
    const box = document.getElementById('otpStatusBox');
    if (!box) return;
    box.classList.remove('hidden');
    const res = await fetch(apiBase('api/customer_otp.php'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.RKM_CSRF_TOKEN || '' },
      body: JSON.stringify({ action: 'verify_otp', phone, otp_code: code, action_type: 'checkout' })
    });
    const data = await res.json();
    if (data.success && data.verified) {
      verifiedPhone = data.phone;
      verifiedToken = data.verification_token || '';
      box.className = 'p-3 rounded-xl text-xs bg-emerald-950/60 border border-emerald-500/40 text-emerald-200';
      box.textContent = currentLang === 'gu' ? data.message_gu : data.message_en;
      setTimeout(() => setCheckoutStep(3), 500);
    } else {
      box.className = 'p-3 rounded-xl text-xs bg-red-950/60 border border-red-600/40 text-red-200';
      box.textContent = currentLang === 'gu' ? data.message_gu : data.message_en;
    }
  }

  async function submitUtrRef() {
    if (!await checkCheckoutDelivery()) return;
    const utr = (document.getElementById('upiUtrInput')?.value || '').trim();
    const proofInput = document.getElementById('upiProofFile');
    const box = document.getElementById('utrStatusBox');
    if (!box) return;
    box.classList.remove('hidden');

    const { total } = getCartTotals();
    const fd = new FormData();
    fd.append('action', 'verify_utr');
    fd.append('utr_number', utr);
    fd.append('amount', total.toFixed(2));
    fd.append('phone', verifiedPhone || window.RKM_CUST_PHONE || '');
    if (proofInput && proofInput.files && proofInput.files[0]) fd.append('proof_image', proofInput.files[0]);

    const res = await fetch(apiBase('api/verify_payment.php'), {
      method: 'POST',
      headers: { 'X-CSRF-Token': window.RKM_CSRF_TOKEN || '' },
      body: fd
    });
    const data = await res.json();
    if (data.success && data.submitted) {
      submittedUtr = data.utr;
      submittedUtrAmount = Number(total.toFixed(2));
      box.className = 'p-3 rounded-xl text-xs bg-emerald-950/60 border border-emerald-500/40 text-emerald-200';
      box.textContent = currentLang === 'gu' ? data.message_gu : data.message_en;
    } else {
      submittedUtr = '';
      submittedUtrAmount = null;
      box.className = 'p-3 rounded-xl text-xs bg-red-950/60 border border-red-600/40 text-red-200';
      box.textContent = currentLang === 'gu' ? data.message_gu : data.message_en;
    }
  }

  async function submitOrder() {
    if (!requireCustomerAuth()) return;
    if (cart.length === 0) { alert(t('Your cart is empty.', 'તમારું બાસ્કેટ ખાલી છે.')); return; }
    if (!await checkCheckoutDelivery()) return;
    if (!verifiedPhone) { setCheckoutStep(2); return; }

    const mode = document.querySelector('input[name="payment_mode"]:checked')?.value || 'UPI_QR';
    if (mode === 'UPI_QR' && !submittedUtr) {
      alert(t('Please pay using the Raj Krupa UPI QR and submit the UPI reference first.', 'પહેલાં UPI QR પર પેમેન્ટ કરીને UPI રેફરન્સ દાખલ કરો.'));
      return;
    }
    if (mode === 'UPI_QR' && submittedUtrAmount !== Number(getCartTotals().total.toFixed(2))) {
      submittedUtr = '';
      submittedUtrAmount = null;
      alert(t('Your basket total changed. Please pay and submit your UPI reference again.', 'તમારા કાર્ટની કુલ રકમ બદલાઈ છે. કૃપા કરીને ફરી પેમેન્ટ કરીને UPI રેફરન્સ મોકલો.'));
      setCheckoutStep(3);
      return;
    }

    const payload = {
      name: (document.getElementById('custName')?.value || '').trim(),
      phone: verifiedPhone,
      verification_token: verifiedToken,
      email: (document.getElementById('custEmail')?.value || '').trim(),
      city: (document.getElementById('custCity')?.value || '').trim(),
      pincode: (document.getElementById('custPincode')?.value || '').trim(),
      address: (document.getElementById('custAddress')?.value || '').trim(),
      payment_method: mode,
      transaction_ref: submittedUtr,
      items: cart,
      lang: currentLang
    };

    const btn = document.getElementById('placeOrderBtn');
    if (btn) btn.disabled = true;

    try {
      const res = await fetch(apiBase('api/place_order.php'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.RKM_CSRF_TOKEN || ''
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.requires_login) { requireCustomerAuth(); return; }
      if (!data.success) {
        alert(currentLang === 'gu' ? (data.message_gu || data.message_en) : data.message_en);
        if (data.requires_otp) setCheckoutStep(2);
        return;
      }

      document.getElementById('succInvoice').textContent = data.invoice_no;
      document.getElementById('succTrackId').textContent = data.tracking_id;
      document.getElementById('succTotal').textContent = formatMoney(data.total_amount);
      document.getElementById('succTrackBtn').href = data.tracking_url + '&lang=' + encodeURIComponent(currentLang);
      document.getElementById('succInvoiceBtn').href = data.invoice_url + '&lang=' + encodeURIComponent(currentLang);
      document.getElementById('succWaBtn').href = data.whatsapp_url;

      clearCart();
      verifiedPhone = '';
      verifiedToken = '';
      submittedUtr = '';
      submittedUtrAmount = null;
      document.getElementById('checkoutModal')?.classList.add('hidden');
      document.getElementById('orderSuccessModal')?.classList.remove('hidden');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  function filterProducts() {
    const search = (document.getElementById('catalogSearch')?.value || '').trim().toLowerCase();
    if (search.length >= 2 && search !== lastLoggedSearch && window.RKM_CUST_LOGGED_IN) {
      clearTimeout(searchLogTimer);
      searchLogTimer = setTimeout(() => {
        lastLoggedSearch = search;
        logCustomerActivity('product_search', { query: search });
      }, 700);
    }
    const activeCat = document.querySelector('.cat-filter-btn.active-cat')?.getAttribute('data-cat') || 'all';
    document.querySelectorAll('.product-item-card').forEach((card) => {
      const cat = card.getAttribute('data-cat') || '';
      const feat = card.getAttribute('data-featured') === '1';
      const seas = card.getAttribute('data-seasonal') === '1';
      const best = Number(card.getAttribute('data-sold') || 0) > 0;
      const text = (card.getAttribute('data-search') || '').toLowerCase();

      let matchCat = (activeCat === 'all')
        || (activeCat === 'featured' && feat)
        || (activeCat === 'seasonal' && seas)
        || (activeCat === 'trending' && best)
        || (cat === activeCat);
      const matchText = !search || text.includes(search);
      card.classList.toggle('hidden', !(matchCat && matchText));
    });
    document.querySelectorAll('.catalog-category-group').forEach((group) => {
      const visibleProduct = group.querySelector('.product-item-card:not(.hidden)');
      group.classList.toggle('hidden', !visibleProduct);
    });
  }

  window.RKM = {
    getLang: () => currentLang,
    setLanguage, fmtNum, formatMoney, t, logCustomerActivity,
    getCart: () => cart.slice(), getCartTotals, setVerifiedPhone: (p) => { verifiedPhone = p; }, setSubmittedUtr: (u) => { submittedUtr = u; },
    addToCart, updateQty, clearCart, applyCouponCode, shareProduct, goOfferSlide, moveOfferSlide, filterGallery,
    openProductDetail, toggleCompare, toggleWishlist, toggleReviewLike,
    checkDeliveryArea, checkCheckoutDelivery, continueToOtp, setCheckoutStep, sendCheckoutOtp, verifyCheckoutOtp, submitUtrRef, submitOrder, filterProducts,
    toggleCheckoutModal: (open) => {
      if (open) {
        if (!requireCustomerAuth()) return;
        if (cart.length === 0) { showToast(t('Add at least 1 item to your cart first.', 'પહેલાં બાસ્કેટમાં ઓછામાં ઓછી ૧ વસ્તુ ઉમેરો.')); return; }
      }
      document.getElementById('checkoutModal')?.classList.toggle('hidden', !open);
      if (open) setCheckoutStep(1);
    },
    toggleCartDrawer: (open) => {
      if (open && !requireCustomerAuth()) return;
      document.getElementById('cartDrawer')?.classList.toggle('hidden', !open);
    }
  };

  document.addEventListener('DOMContentLoaded', () => {
    setLanguage(currentLang);
    if (window.RKM_CUST_LOGGED_IN) applyCouponCode({ restore: true });
    const navigationEntries = performance.getEntriesByType ? performance.getEntriesByType('navigation') : [];
    if (window.location.hash && navigationEntries[0] && navigationEntries[0].type === 'reload') {
      window.history.replaceState(null, '', window.location.pathname + window.location.search);
      window.scrollTo({ top: 0, behavior: 'auto' });
    }
    const checkoutPin = document.getElementById('custPincode');
    if (checkoutPin) {
      checkoutPin.addEventListener('input', () => {
        checkoutDeliveryRequest++;
        checkoutDeliveryAvailable = false;
        checkoutDeliveryPincode = '';
        window.RKM_DELIVERY_CHARGE = 0;
        submittedUtr = '';
        submittedUtrAmount = null;
        renderCart();
        if (checkoutPin.value.trim().length === 6) checkCheckoutDelivery();
      });
      if (checkoutPin.value.trim() !== '') checkCheckoutDelivery();
    }
    if (document.getElementById('offerSliderTrack')) {
      offerTimer = setInterval(() => moveOfferSlide(1), 4500);
    }
  });
})();
