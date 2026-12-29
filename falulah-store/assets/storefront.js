(() => {
  'use strict';

  const bootEl = document.getElementById('falulah-data');
  if (!bootEl) return;
  let boot;
  try { boot = JSON.parse(bootEl.textContent || '{}'); } catch (_) { return; }

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  const state = {
    products: Array.isArray(boot.catalog?.products) ? boot.catalog.products.slice() : [],
    total: Number(boot.catalog?.total || 0),
    page: Number(boot.catalog?.page || 1),
    pages: Number(boot.catalog?.pages || 1),
    categories: Array.isArray(boot.categories) ? boot.categories : [],
    category: 'all',
    sort: 'curated',
    cart: boot.cart || { items: [], count: 0, subtotal: 0, shipping: 0, hasShipping: false, giftWrap: false, giftNote: '', giftWrapFee: 0, discount: 0, total: 0, coupons: [], freeShippingGoal: 0, freeShippingLeft: 0, productQuantities: {} },
    nonce: boot.nonce || '',
    favs: loadFavs(),
    activeProduct: null,
    selectedAttrs: {},
    activeVariation: null,
    qty: 1,
    loadingCatalog: false,
    busyCart: false,
    sgMode: 'abaya',
    sgUnit: 'cm',
    sgRec: '54',
    sgReturnToProduct: false,
  };

  const cur = boot.currency || { symbol: 'ر.س', decimals: 2, decimalSep: '.', thousandSep: ',', position: 'right_space' };
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

  function formatMoney(minor) {
    const neg = minor < 0;
    const abs = Math.abs(Number(minor) || 0);
    const factor = Math.pow(10, cur.decimals || 0);
    const val = cur.decimals ? (abs / factor) : abs;
    const isWhole = cur.decimals && Math.abs(val - Math.round(val)) < 1e-6;
    const numStr = isWhole
      ? Math.round(val).toLocaleString('en-US')
      : val.toLocaleString('en-US', { minimumFractionDigits: cur.decimals, maximumFractionDigits: cur.decimals });
    const formatted = numStr.replace(/,/g, cur.thousandSep || ',').replace(/\./g, cur.decimalSep || '.');
    return (neg ? '-' : '') + formatted + ' ' + cur.symbol;
  }

  function loadFavs() {
    try {
      const raw = JSON.parse(localStorage.getItem('falulah_favs') || '[]');
      return Array.isArray(raw) ? raw.map(Number).filter(Boolean) : [];
    } catch (_) { return []; }
  }
  function saveFavs() {
    try { localStorage.setItem('falulah_favs', JSON.stringify(state.favs)); } catch (_) {}
  }

  let toastTimer = null;
  function showToast(msg) {
    const t = $('#toast');
    if (!t || !msg) return;
    t.textContent = msg;
    t.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { t.hidden = true; }, 2800);
  }

  async function postAjax(url, params) {
    const body = new URLSearchParams({ nonce: state.nonce, ...params });
    const res = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString(),
    });
    const data = await res.json().catch(() => ({ ok: false, message: 'تعذّر الاتصال بالخادم.' }));
    if (res.status === 403 && data.code === 'bad_nonce') {
      await refreshCart();
      body.set('nonce', state.nonce);
      const retry = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString(),
      });
      return { ok: retry.ok, status: retry.status, data: await retry.json().catch(() => ({ ok: false })) };
    }
    return { ok: res.ok && data.ok !== false, status: res.status, data };
  }

  async function refreshCart() {
    try {
      const res = await fetch(boot.endpoints.cart, { credentials: 'same-origin' });
      const data = await res.json();
      if (data && data.ok) {
        if (data.nonce) state.nonce = data.nonce;
        if (data.cart) {
          state.cart = data.cart;
          renderCart();
          syncCardButtons();
          if (state.activeProduct) updateDetail();
        }
      }
    } catch (_) {}
  }

  /* ── Category Rail with Automatic Abaya/Fashion Icons & RTL Arrows ── */
  const pillsEl = $('#categoryPills');
  const priorArrow = $('#catPrior');
  const moreArrow = $('#catMore');

  function categoryIcon(slug, name) {
    const txt = (slug + ' ' + name).toLowerCase();
    if (slug === 'all') return '#i-grid';
    if (/(سهر|مناسب|مخمل|حرير|evening|silk)/.test(txt)) return '#i-spark';
    if (/(عمل|دوام|بليزر|رسم|work|blazer)/.test(txt)) return '#i-brief';
    if (/(فستان|فساتين|dress|داخلي)/.test(txt)) return '#i-dress';
    if (/(طرح|هدا|هدي|طقم|gift|scarf|shayla)/.test(txt)) return '#i-gift';
    return '#i-abaya';
  }

  function renderCategories() {
    if (!pillsEl) return;
    const all = [{ slug: 'all', name: 'الكل' }, ...state.categories];
    pillsEl.innerHTML = all.map((c) => {
      const active = state.category === c.slug;
      const ico = categoryIcon(c.slug, c.name);
      return `<button type="button" class="cat-pill" data-cat="${esc(c.slug)}" aria-pressed="${active ? 'true' : 'false'}"><svg aria-hidden="true"><use href="${ico}"/></svg><span>${esc(c.name)}</span></button>`;
    }).join('');
    updateCategoryRail();
  }

  function updateCategoryRail() {
    if (!pillsEl || !priorArrow || !moreArrow) return;
    const overflow = pillsEl.scrollWidth - pillsEl.clientWidth;
    if (overflow <= 4) {
      priorArrow.hidden = true;
      moreArrow.hidden = true;
      pillsEl.style.setProperty('--rail-left', '1');
      pillsEl.style.setProperty('--rail-right', '1');
      return;
    }
    const scrolled = Math.abs(pillsEl.scrollLeft);
    const hasPrior = scrolled > 6;
    const hasMore = scrolled < overflow - 6;
    priorArrow.hidden = !hasPrior;
    moreArrow.hidden = !hasMore;
    pillsEl.style.setProperty('--rail-right', hasPrior ? '0' : '1');
    pillsEl.style.setProperty('--rail-left', hasMore ? '0' : '1');
  }

  function stepCategoryRail(dir) {
    if (!pillsEl) return;
    const step = Math.max(180, Math.round(pillsEl.clientWidth * 0.72));
    pillsEl.scrollBy({ left: dir * step, behavior: 'smooth' });
  }

  if (priorArrow) priorArrow.addEventListener('click', () => stepCategoryRail(1));
  if (moreArrow) moreArrow.addEventListener('click', () => stepCategoryRail(-1));
  if (pillsEl) {
    pillsEl.addEventListener('scroll', updateCategoryRail, { passive: true });
    pillsEl.addEventListener('focusin', (e) => {
      const btn = e.target.closest('.cat-pill');
      if (btn) btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    });
    if ('ResizeObserver' in window) {
      new ResizeObserver(updateCategoryRail).observe(pillsEl);
    }
  }

  /* ── Shared Parent Stock Math ── */
  function reservedInCart(stockId, productId, variationId) {
    let total = 0;
    for (const item of state.cart.items || []) {
      if (stockId > 0) {
        if (Number(item.stockId) === stockId) total += Number(item.qty || 0);
      } else if (variationId > 0) {
        if (Number(item.variationId) === variationId) total += Number(item.qty || 0);
      } else if (Number(item.productId) === productId) {
        total += Number(item.qty || 0);
      }
    }
    return total;
  }

  function remainingStock(maxUnits, stockId, productId, variationId) {
    if (!maxUnits || maxUnits <= 0) return 0;
    const used = reservedInCart(stockId, productId, variationId);
    return Math.max(0, maxUnits - used);
  }

  function cartItemCanInc(item) {
    if (!item.max || item.max <= 0) return false;
    const stockId = Number(item.stockId || 0);
    if (stockId > 0) {
      const used = reservedInCart(stockId, item.productId, item.variationId);
      return used < item.max;
    }
    return Number(item.qty || 0) < item.max;
  }

  /* ── Product Cards & Grid ── */
  function cardHtml(p, index = 0) {
    const isFav = state.favs.includes(p.id);
    const inCartQty = Number((state.cart.productQuantities || {})[p.id] || 0);
    const isSale = p.onSale && p.regular > p.price;
    const pct = isSale ? Math.round(((p.regular - p.price) / p.regular) * 100) : 0;
    const isLowShared = p.inStock && p.type === 'variable' && p.stockId > 0 && p.variations.length > 0 && p.variations[0].max > 0 && p.variations[0].max <= 3;

    let badge = '';
    if (!p.inStock) {
      badge = '<span class="card-badge is-out">نفدت الكمية</span>';
    } else if (isSale && pct > 0) {
      badge = `<span class="card-badge">تخفيض ${pct}%</span>`;
    } else if (isLowShared) {
      badge = '<span class="card-badge is-limited">إصدار محدود</span>';
    }

    const loadAttr = index < 4 ? 'loading="eager"' : 'loading="lazy"';
    const isSimple = p.type === 'simple';
    const ctaClass = inCartQty > 0 && isSimple ? 'card-cta is-added' : 'card-cta';
    const ctaLabel = !p.inStock
      ? 'نفدت'
      : isSimple
        ? (inCartQty > 0 ? `<svg aria-hidden="true"><use href="#i-check"/></svg><span>تم · ${inCartQty}</span>` : '<svg aria-hidden="true"><use href="#i-bag"/></svg><span>أضيفي</span>')
        : '<svg aria-hidden="true"><use href="#i-bag"/></svg><span>اختاري</span>';

    return `<article class="product-card" data-id="${p.id}">
      <div class="card-media">
        <button type="button" class="card-fav" data-fav="${p.id}" aria-label="حفظ ${esc(p.name)} في المفضلة" aria-pressed="${isFav ? 'true' : 'false'}"><svg aria-hidden="true"><use href="#i-heart"/></svg></button>
        ${badge}
        <button type="button" class="card-open" data-open="${p.id}" aria-label="معاينة ${esc(p.name)}">
          <img src="${esc(p.thumb)}" alt="${esc(p.name)}" width="600" height="600" ${loadAttr} decoding="async">
        </button>
      </div>
      <div class="card-body">
        <span class="card-cat">${esc(p.category)}</span>
        <h3 class="card-title"><button type="button" data-open="${p.id}">${esc(p.name)}</button></h3>
        <div class="card-foot">
          <div class="card-price">
            ${isSale ? `<del>${esc(formatMoney(p.regular))}</del>` : ''}
            <strong class="${isSale ? 'is-sale' : ''}">${esc(formatMoney(p.price))}</strong>
          </div>
          <button type="button" class="${ctaClass}" data-card-cta="${p.id}" ${!p.inStock ? 'disabled' : ''}>${ctaLabel}</button>
        </div>
      </div>
    </article>`;
  }

  function renderGrid() {
    const grid = $('#productGrid');
    const meta = $('#catalogMeta');
    const loadWrap = $('#loadMoreWrap');
    if (!grid) return;

    if (meta) {
      meta.textContent = state.total > 0 ? `عرض ${state.products.length} من ${state.total} تصميم` : '';
    }
    if (!state.products.length) {
      grid.innerHTML = `<div class="empty-state"><h3>لا توجد تصاميم مطابقة حالياً</h3><p>جرّبي اختيار قسم آخر أو تصفّح جميع مجموعات فلوله.</p><button type="button" class="btn-primary" data-cat="all">عرض كل التصاميم</button></div>`;
      if (loadWrap) loadWrap.hidden = true;
      return;
    }

    grid.innerHTML = state.products.map((p, idx) => cardHtml(p, idx)).join('');
    if (loadWrap) loadWrap.hidden = state.page >= state.pages;
  }

  function syncCardButtons() {
    $$('.product-card').forEach((card) => {
      const id = Number(card.dataset.id || 0);
      const p = state.products.find((x) => x.id === id);
      if (!p || p.type !== 'simple') return;
      const btn = card.querySelector('[data-card-cta]');
      if (!btn || !p.inStock) return;
      const qty = Number((state.cart.productQuantities || {})[id] || 0);
      btn.classList.toggle('is-added', qty > 0);
      btn.innerHTML = qty > 0
        ? `<svg aria-hidden="true"><use href="#i-check"/></svg><span>تم · ${qty}</span>`
        : '<svg aria-hidden="true"><use href="#i-bag"/></svg><span>أضيفي</span>';
    });
  }

  async function fetchCatalog({ page = 1, append = false } = {}) {
    if (state.loadingCatalog) return;
    state.loadingCatalog = true;
    const grid = $('#productGrid');
    if (grid && !append) grid.style.opacity = '0.55';
    try {
      const url = new URL(boot.endpoints.catalog, window.location.origin);
      url.searchParams.set('page', String(page));
      url.searchParams.set('category', state.category);
      url.searchParams.set('sort', state.sort);
      const res = await fetch(url.toString(), { credentials: 'same-origin' });
      const data = await res.json();
      if (data && data.ok) {
        state.page = Number(data.page || page);
        state.pages = Number(data.pages || 1);
        state.total = Number(data.total || 0);
        state.products = append ? state.products.concat(data.products || []) : (data.products || []);
        renderGrid();
      }
    } catch (_) {
      showToast('تعذّر تحميل التصاميم حالياً.');
    } finally {
      state.loadingCatalog = false;
      if (grid) grid.style.opacity = '';
    }
  }

  /* ── Quick View Product Modal ── */
  const productDialog = $('#productDialog');

  function openProduct(p) {
    if (!p || !productDialog) return;
    state.activeProduct = p;
    state.qty = 1;
    state.selectedAttrs = {};

    if (p.type === 'variable' && Array.isArray(p.variations) && p.variations.length) {
      const firstAvail = p.variations.find((v) => v.inStock) || p.variations[0];
      state.selectedAttrs = { ...(firstAvail.attributes || {}) };
    }

    $('#detailCat').textContent = p.category || '';
    $('#detailTitle').textContent = p.name || '';
    $('#detailDesc').textContent = p.description || '';
    $('#detailPermalink').href = p.url || '#';

    // Gallery
    const thumbs = $('#detailThumbs');
    const gallery = Array.isArray(p.gallery) && p.gallery.length ? p.gallery : [{ thumb: p.thumb, image: p.image }];
    $('#detailImg').src = gallery[0].image || boot.placeholder;
    $('#detailImg').alt = p.name || '';
    if (thumbs) {
      if (gallery.length > 1) {
        thumbs.hidden = false;
        thumbs.innerHTML = gallery.map((g, i) => `<button type="button" class="detail-thumb${i === 0 ? ' is-active' : ''}" data-gimg="${esc(g.image)}"><img src="${esc(g.thumb)}" alt=""></button>`).join('');
      } else {
        thumbs.hidden = true;
        thumbs.innerHTML = '';
      }
    }

    // Real Specs Grid (ONLY real populated specs, never hardcoded duplicates)
    const specsEl = $('#detailSpecs');
    if (specsEl) {
      if (Array.isArray(p.specs) && p.specs.length) {
        specsEl.hidden = false;
        specsEl.innerHTML = p.specs.map((s) => `<div><dt>${esc(s.label)}</dt><dd>${esc(s.value)}</dd></div>`).join('');
      } else {
        specsEl.hidden = true;
        specsEl.innerHTML = '';
      }
    }

    const careEl = $('#detailCare');
    if (careEl) {
      if (p.care) {
        careEl.hidden = false;
        careEl.open = false;
        $('#detailCareText').textContent = p.care;
      } else {
        careEl.hidden = true;
      }
    }

    // Smart Size Guide button inside Quick View for Abayas / Dresses
    const sgTrig = $('#detailSizeTrigger');
    if (sgTrig) {
      sgTrig.hidden = !p.sizeMode;
      sgTrig.dataset.mode = p.sizeMode || 'abaya';
    }

    // WhatsApp product inquiry
    const waLink = $('#detailWa');
    if (waLink) {
      if (boot.whatsapp) {
        waLink.hidden = false;
        waLink.href = `https://wa.me/${encodeURIComponent(boot.whatsapp)}?text=${encodeURIComponent(`مرحباً ${boot.name}، أرغب بالاستفسار عن: ${p.name}\n${p.url}`)}`;
      } else {
        waLink.hidden = true;
      }
    }

    renderVariantGroups();
    updateDetail();

    const favBtn = $('#detailFav');
    if (favBtn) favBtn.setAttribute('aria-pressed', state.favs.includes(p.id) ? 'true' : 'false');

    if (!productDialog.open) productDialog.showModal();
  }

  function findMatchingVariation(p, selected) {
    if (!p || p.type !== 'variable') return null;
    return (p.variations || []).find((v) => {
      const va = v.attributes || {};
      return Object.keys(va).every((k) => !va[k] || va[k] === selected[k]);
    }) || null;
  }

  function renderVariantGroups() {
    const wrap = $('#detailVariants');
    const p = state.activeProduct;
    if (!wrap || !p || p.type !== 'variable' || !Array.isArray(p.attributes) || !p.attributes.length) {
      if (wrap) { wrap.hidden = true; wrap.innerHTML = ''; }
      return;
    }
    wrap.hidden = false;
    wrap.innerHTML = p.attributes.map((g) => {
      const pills = g.options.map((opt) => {
        const pressed = state.selectedAttrs[g.key] === opt.value;
        const candidate = { ...state.selectedAttrs, [g.key]: opt.value };
        const matched = findMatchingVariation(p, candidate);
        const disabled = matched ? !matched.inStock : false;
        return `<button type="button" class="var-pill" data-attr-key="${esc(g.key)}" data-attr-val="${esc(opt.value)}" aria-pressed="${pressed ? 'true' : 'false'}" ${disabled ? 'disabled' : ''}>${esc(opt.label)}</button>`;
      }).join('');
      return `<div><span class="var-group-label">${esc(g.label)}</span><div class="var-pills">${pills}</div></div>`;
    }).join('');
  }

  function updateDetail() {
    const p = state.activeProduct;
    if (!p) return;

    const v = p.type === 'variable' ? findMatchingVariation(p, state.selectedAttrs) : null;
    state.activeVariation = v;

    const price = v ? v.price : p.price;
    const regular = v ? v.regular : p.regular;
    const rawMax = v ? v.max : p.max;
    const stockId = v ? Number(v.stockId || p.stockId || 0) : Number(p.stockId || 0);
    const varId = v ? v.id : 0;
    const avail = remainingStock(rawMax, stockId, p.id, varId);
    const inStock = v ? v.inStock : p.inStock;

    if (v && v.image) {
      $('#detailImg').src = v.image;
    }

    const isSale = regular > price;
    const priceEl = $('#detailPrice');
    const regEl = $('#detailRegular');
    const saleBadge = $('#detailSale');
    priceEl.textContent = formatMoney(price);
    priceEl.classList.toggle('is-sale', isSale);
    if (isSale) {
      regEl.hidden = false;
      regEl.textContent = formatMoney(regular);
      const pct = Math.round(((regular - price) / regular) * 100);
      saleBadge.hidden = pct <= 0;
      saleBadge.textContent = `تخفيض ${pct}%`;
    } else {
      regEl.hidden = true;
      saleBadge.hidden = true;
    }

    const stockEl = $('#detailStock');
    const limitEl = $('#detailLimit');
    stockEl.classList.remove('is-low', 'is-out');
    limitEl.textContent = '';

    if (!inStock) {
      stockEl.textContent = 'نفدت الكمية';
      stockEl.classList.add('is-out');
      state.qty = 0;
    } else if (avail === 0) {
      stockEl.textContent = 'كل الكمية المتاحة في سلتكِ';
      stockEl.classList.add('is-low');
      limitEl.textContent = 'كل الكمية المتاحة في سلتكِ.';
      state.qty = 0;
    } else {
      if (avail <= 3) {
        stockEl.textContent = avail === 1 ? 'متبقي قطعة واحدة فقط' : (avail === 2 ? 'متبقي قطعتان فقط' : `متبقي ${avail} قطع فقط`);
        stockEl.classList.add('is-low');
      } else {
        stockEl.textContent = 'متوفر وجاهز للشحن';
      }
      state.qty = Math.max(1, Math.min(state.qty || 1, avail));
    }

    $('#qtyValue').textContent = String(state.qty);
    $('#qtyMinus').disabled = state.qty <= 1;
    $('#qtyPlus').disabled = !inStock || state.qty >= avail;
    $('#detailTotal').textContent = formatMoney(price * state.qty);

    const addBtn = $('#detailAdd');
    const addSpan = addBtn.querySelector('span');
    if (!inStock) {
      addBtn.disabled = true;
      addSpan.textContent = 'نفدت الكمية';
    } else if (avail === 0) {
      addBtn.disabled = true;
      addSpan.textContent = 'الكمية كاملة في السلة';
    } else if (p.type === 'variable' && !v) {
      addBtn.disabled = true;
      addSpan.textContent = 'اختاري المقاس أولاً';
    } else {
      addBtn.disabled = false;
      addSpan.textContent = 'أضيفي للسلة';
    }
  }

  /* ── Smart Size Calculator Dialog (Abayas 50-60 + Dresses S-XXL) ── */
  const sizeDialog = $('#sizeDialog');
  const abayaRows = [
    { k: '50', h: '150 – 154 سم', chest: 53, sleeve: 66, len: 127 },
    { k: '52', h: '155 – 159 سم', chest: 56, sleeve: 69, len: 132 },
    { k: '54', h: '160 – 164 سم', chest: 58, sleeve: 71, len: 137 },
    { k: '56', h: '165 – 169 سم', chest: 61, sleeve: 74, len: 142 },
    { k: '58', h: '170 – 174 سم', chest: 64, sleeve: 76, len: 147 },
    { k: '60', h: '175 – 180 سم', chest: 66, sleeve: 79, len: 152 },
  ];
  const dressRows = [
    { k: 'S', bust: 88, waist: 70, hip: 96, w: '45 – 56 كجم' },
    { k: 'M', bust: 94, waist: 76, hip: 102, w: '57 – 66 كجم' },
    { k: 'L', bust: 100, waist: 82, hip: 108, w: '67 – 78 كجم' },
    { k: 'XL', bust: 108, waist: 90, hip: 116, w: '79 – 92 كجم' },
    { k: 'XXL', bust: 116, waist: 98, hip: 124, w: '93+ كجم' },
  ];

  function fmtMeasure(cm) {
    return state.sgUnit === 'cm' ? `${cm} سم` : `${(cm / 2.54).toFixed(1)} إنش`;
  }

  function renderSizeTable() {
    const thead = $('#sgThead');
    const tbody = $('#sgTbody');
    if (!thead || !tbody) return;
    if (state.sgMode === 'abaya') {
      thead.innerHTML = '<th>المقاس</th><th>طول القامة</th><th>عرض الصدر</th><th>طول الكم</th><th>طول العباية</th>';
      tbody.innerHTML = abayaRows.map((r) => `<tr data-k="${r.k}"><td><strong>${r.k}</strong></td><td>${r.h}</td><td>${fmtMeasure(r.chest)}</td><td>${fmtMeasure(r.sleeve)}</td><td>${fmtMeasure(r.len)}</td></tr>`).join('');
    } else {
      thead.innerHTML = '<th>المقاس</th><th>الصدر</th><th>الخصر</th><th>الأرداف</th><th>الوزن التقريبي</th>';
      tbody.innerHTML = dressRows.map((r) => `<tr data-k="${r.k}"><td><strong>${r.k}</strong></td><td>${fmtMeasure(r.bust)}</td><td>${fmtMeasure(r.waist)}</td><td>${fmtMeasure(r.hip)}</td><td>${r.w}</td></tr>`).join('');
    }
  }

  function findSizeOptionInActiveProduct(code) {
    const p = state.activeProduct;
    if (!p || p.type !== 'variable' || !Array.isArray(p.attributes)) return null;
    const upper = String(code).toUpperCase();
    for (const g of p.attributes) {
      for (const opt of g.options) {
        if (String(opt.label).toUpperCase() === upper || String(opt.value).toUpperCase() === upper) {
          return { key: g.key, value: opt.value };
        }
      }
    }
    return null;
  }

  function computeSizeRecommendation() {
    const h = Math.max(140, Math.min(190, parseInt($('#sgHeight')?.value || '162', 10) || 162));
    const w = Math.max(38, Math.min(135, parseInt($('#sgWeight')?.value || '62', 10) || 62));
    const fit = parseInt($('#sgFit')?.value || '0', 10) || 0;
    const heel = state.sgMode === 'abaya' ? (parseInt($('#sgHeel')?.value || '0', 10) || 0) : 0;

    const effH = h + heel;
    let ab = '54';
    if (effH <= 154) ab = '50';
    else if (effH <= 159) ab = '52';
    else if (effH <= 164) ab = '54';
    else if (effH <= 169) ab = '56';
    else if (effH <= 174) ab = '58';
    else ab = '60';

    const wIdx = Math.min(4, (w < 57 ? 0 : w < 67 ? 1 : w < 79 ? 2 : w < 93 ? 3 : 4) + fit);
    const dr = ['S', 'M', 'L', 'XL', 'XXL'][wIdx];
    state.sgRec = state.sgMode === 'abaya' ? ab : dr;

    $('#sgRecPrimary').textContent = state.sgRec;
    $('#sgRecSecondary').textContent = state.sgMode === 'abaya' ? `(مقاس الفساتين المكافئ: ${dr})` : `(طول العباية المقترح: ${ab})`;

    const tip = $('#sgRecTip');
    if (state.sgMode === 'abaya' && wIdx >= 3 && parseInt(ab, 10) <= 54) {
      tip.textContent = 'نصيحة: للراحة الإضافية في العرض، نوصي باختيار قَصّة بشت أو كلوش واسعة.';
    } else if (fit === 1) {
      tip.textContent = 'تمت مراعاة تفضيلكِ للقَصّة الواسعة والمريحة في الاقتراح.';
    } else {
      tip.textContent = 'يمكنكِ تبديل المقاس مجاناً خلال 7 أيام من الاستلام.';
    }

    $$('#sgTbody tr').forEach((tr) => tr.classList.toggle('is-rec', tr.dataset.k === state.sgRec));

    const applyBtn = $('#sgApplyBtn');
    const match = state.sgReturnToProduct ? findSizeOptionInActiveProduct(state.sgRec) : null;
    if (applyBtn) {
      applyBtn.hidden = !match;
      if (match) applyBtn.textContent = `اعتماد مقاس ${state.sgRec} في الطلب`;
    }
  }

  function openSizeDialog(mode = 'abaya', fromProduct = false) {
    if (!sizeDialog) return;
    state.sgMode = mode === 'dress' ? 'dress' : 'abaya';
    state.sgReturnToProduct = fromProduct;
    $$('.sg-tab').forEach((b) => {
      const a = b.dataset.sgTab === state.sgMode;
      b.classList.toggle('is-active', a);
      b.setAttribute('aria-selected', a ? 'true' : 'false');
    });
    const heelWrap = $('#sgHeelWrap');
    if (heelWrap) heelWrap.hidden = state.sgMode !== 'abaya';
    renderSizeTable();
    computeSizeRecommendation();
    if (!sizeDialog.open) sizeDialog.showModal();
  }

  /* ── Cart Drawer ── */
  const cartDialog = $('#cartDialog');

  function buildCartWhatsAppUrl() {
    if (!boot.whatsapp || !state.cart.items.length) return '';
    const lines = [`مرحباً ${boot.name}، أرغب بطلب القطع التالية:`, ''];
    state.cart.items.forEach((it) => {
      const meta = it.meta ? ` (${it.meta})` : '';
      lines.push(`• ${it.name}${meta} × ${it.qty} — ${formatMoney(it.lineTotal)}`);
    });
    if (state.cart.giftWrap && boot.giftWrap?.label) {
      lines.push(`• ${boot.giftWrap.label}${state.cart.giftNote ? ` (البطاقة: ${state.cart.giftNote})` : ''}`);
    }
    lines.push('');
    lines.push(`المجموع الفرعي: ${formatMoney(state.cart.subtotal)}`);
    if (state.cart.giftWrapFee > 0) lines.push(`تغليف الإهداء: ${formatMoney(state.cart.giftWrapFee)}`);
    if (state.cart.discount > 0) lines.push(`الخصم: -${formatMoney(state.cart.discount)}`);
    if (state.cart.hasShipping) lines.push(`الشحن: ${state.cart.shipping > 0 ? formatMoney(state.cart.shipping) : 'مجاني'}`);
    lines.push(`الإجمالي: ${formatMoney(state.cart.total)}`);
    return `https://wa.me/${encodeURIComponent(boot.whatsapp)}?text=${encodeURIComponent(lines.join('\n'))}`;
  }

  function renderCart() {
    const c = state.cart;
    const badge = $('#cartCount');
    if (badge) {
      badge.textContent = String(c.count || 0);
      badge.hidden = !c.count;
    }

    // Free shipping bar
    const shipBar = $('#freeShipBar');
    if (shipBar) {
      if (c.count > 0 && c.freeShippingGoal > 0) {
        shipBar.hidden = false;
        const unlocked = c.freeShippingLeft <= 0;
        shipBar.classList.toggle('is-unlocked', unlocked);
        $('#freeShipText').textContent = unlocked
          ? 'تهانينا! طلبكِ مؤهل الآن للشحن المجاني ✓'
          : `أضيفي ${formatMoney(c.freeShippingLeft)} للحصول على شحن مجاني`;
        const pct = Math.min(100, Math.round(((c.freeShippingGoal - c.freeShippingLeft) / c.freeShippingGoal) * 100));
        $('#freeShipFill').style.width = `${pct}%`;
      } else {
        shipBar.hidden = true;
      }
    }

    const body = $('#cartBody');
    const foot = $('#cartFoot');
    if (!body || !foot) return;

    if (!c.items || !c.items.length) {
      body.innerHTML = `<div class="empty-state"><h3>سلتكِ فارغة حالياً</h3><p>تصفّحي مجموعات فلوله وأضيفي التصاميم التي تناسب ذوقكِ.</p><button type="button" class="btn-primary" data-close="cartDialog">تصفّحي التصاميم</button></div>`;
      foot.hidden = true;
      return;
    }

    foot.hidden = false;
    body.innerHTML = c.items.map((it) => {
      const canInc = cartItemCanInc(it);
      return `<div class="cart-item" data-key="${esc(it.key)}">
        <img class="cart-item-img" src="${esc(it.thumb)}" alt="${esc(it.name)}" width="72" height="72">
        <div class="cart-item-info">
          <div class="cart-item-title">${esc(it.name)}</div>
          ${it.meta ? `<div class="cart-item-meta">${esc(it.meta)}</div>` : ''}
          <div class="cart-item-price">${esc(formatMoney(it.lineTotal))}</div>
          <div class="qty-control cart-item-qty">
            <button type="button" data-cart-dec="${esc(it.key)}" aria-label="تقليل كمية ${esc(it.name)}"><svg><use href="#i-minus"/></svg></button>
            <output>${it.qty}</output>
            <button type="button" data-cart-inc="${esc(it.key)}" aria-label="زيادة كمية ${esc(it.name)}" ${!canInc ? 'disabled' : ''}><svg><use href="#i-plus"/></svg></button>
          </div>
        </div>
        <button type="button" class="cart-remove" data-cart-rm="${esc(it.key)}" aria-label="إزالة ${esc(it.name)}"><svg><use href="#i-close"/></svg></button>
      </div>`;
    }).join('');

    // Gift Wrap controls
    const gwCheck = $('#giftWrapCheck');
    const gwWrap = $('#giftNoteWrap');
    const gwInput = $('#giftNoteInput');
    const gwFeeLbl = $('#giftWrapFeeLabel');
    if (gwFeeLbl && boot.giftWrap?.fee > 0) {
      gwFeeLbl.textContent = `(+${formatMoney(boot.giftWrap.fee)})`;
    }
    if (gwCheck) gwCheck.checked = Boolean(c.giftWrap);
    if (gwWrap) gwWrap.hidden = !c.giftWrap;
    if (gwInput && document.activeElement !== gwInput) gwInput.value = c.giftNote || '';

    // Coupons
    const cTags = $('#couponTags');
    if (cTags) {
      if (Array.isArray(c.coupons) && c.coupons.length) {
        cTags.hidden = false;
        cTags.innerHTML = c.coupons.map((cp) => `<span class="coupon-tag">${esc(cp.code)} <button type="button" data-rm-coupon="${esc(cp.code)}" aria-label="إزالة ${esc(cp.code)}">×</button></span>`).join('');
      } else {
        cTags.hidden = true;
        cTags.innerHTML = '';
      }
    }

    $('#cartSubtotal').textContent = formatMoney(c.subtotal);
    const giftRow = $('#cartGiftRow');
    if (giftRow) {
      giftRow.hidden = !(c.giftWrapFee > 0);
      if (c.giftWrapFee > 0) $('#cartGiftFee').textContent = formatMoney(c.giftWrapFee);
    }
    const discRow = $('#cartDiscRow');
    if (discRow) {
      discRow.hidden = !(c.discount > 0);
      if (c.discount > 0) $('#cartDiscount').textContent = `-${formatMoney(c.discount)}`;
    }
    const shipRow = $('#cartShipRow');
    if (shipRow) {
      shipRow.hidden = !c.hasShipping;
      if (c.hasShipping) $('#cartShipping').textContent = c.shipping > 0 ? formatMoney(c.shipping) : 'مجاني';
    }
    $('#cartTotal').textContent = formatMoney(c.total);

    const waBtn = $('#cartWaBtn');
    if (waBtn) {
      const waUrl = buildCartWhatsAppUrl();
      waBtn.hidden = !waUrl;
      if (waUrl) waBtn.href = waUrl;
    }
  }

  /* ── Favorites Drawer ── */
  function renderFavs() {
    const badge = $('#favCount');
    if (badge) {
      badge.textContent = String(state.favs.length);
      badge.hidden = state.favs.length === 0;
    }
    const body = $('#favBody');
    if (!body) return;
    const saved = state.products.filter((p) => state.favs.includes(p.id));
    if (!saved.length) {
      body.innerHTML = `<div class="empty-state"><h3>المفضلة فارغة</h3><p>احفظي التصاميم المفضلة لديكِ للرجوع إليها سريعاً.</p></div>`;
      return;
    }
    body.innerHTML = saved.map((p) => `<div class="cart-item">
      <img class="cart-item-img" src="${esc(p.thumb)}" alt="${esc(p.name)}" width="72" height="72">
      <div class="cart-item-info">
        <button type="button" class="cart-item-title" data-open="${p.id}" style="text-align:start">${esc(p.name)}</button>
        <div class="cart-item-price">${esc(formatMoney(p.price))}</div>
      </div>
      <button type="button" class="cart-remove" data-fav="${p.id}" aria-label="إزالة من المفضلة"><svg><use href="#i-close"/></svg></button>
    </div>`).join('');
  }

  function toggleFav(id) {
    const idx = state.favs.indexOf(id);
    if (idx >= 0) {
      state.favs.splice(idx, 1);
      showToast('أُزيل التصميم من المفضلة.');
    } else {
      state.favs.push(id);
      showToast('أُضيف التصميم إلى المفضلة.');
    }
    saveFavs();
    renderFavs();
    $$(`[data-fav="${id}"]`).forEach((b) => b.setAttribute('aria-pressed', state.favs.includes(id) ? 'true' : 'false'));
    if (state.activeProduct && state.activeProduct.id === id) {
      $('#detailFav')?.setAttribute('aria-pressed', state.favs.includes(id) ? 'true' : 'false');
    }
  }

  /* ── Search Overlay ── */
  let searchTimer = null;
  async function runSearch(query) {
    const box = $('#searchResults');
    if (!box) return;
    const q = query.trim();
    if (!q) {
      box.innerHTML = '<p style="color:var(--muted);text-align:center;padding:18px">اكتبي اسم العباية أو نوع القماش (كلوش، كتان، حرير، بشت، بليزر…).</p>';
      return;
    }
    box.innerHTML = '<p style="color:var(--muted);text-align:center;padding:18px">جارٍ البحث في تصاميم فلوله…</p>';
    try {
      const url = new URL(boot.endpoints.catalog, window.location.origin);
      url.searchParams.set('search', q);
      url.searchParams.set('page', '1');
      const res = await fetch(url.toString(), { credentials: 'same-origin' });
      const data = await res.json();
      const rows = (data && data.ok && Array.isArray(data.products)) ? data.products : [];
      if (!rows.length) {
        box.innerHTML = '<p style="color:var(--muted);text-align:center;padding:18px">لا توجد تصاميم مطابقة لعبارة البحث.</p>';
        return;
      }
      rows.forEach((r) => {
        if (!state.products.some((x) => x.id === r.id)) state.products.push(r);
      });
      box.innerHTML = rows.map((p) => `<button type="button" class="search-item" data-search-open="${p.id}"><img src="${esc(p.thumb)}" alt=""><span class="search-item-info"><strong>${esc(p.name)}</strong><span>${esc(p.category)} · ${esc(formatMoney(p.price))}</span></span></button>`).join('');
    } catch (_) {
      box.innerHTML = '<p style="color:var(--sale);text-align:center;padding:18px">تعذّر إتمام البحث حالياً.</p>';
    }
  }

  /* ── Deep Linking (#piece-ID) ── */
  function clearPieceHash() {
    if (/^#piece-\d+$/.test(window.location.hash)) {
      history.replaceState(null, '', window.location.pathname + window.location.search);
    }
  }

  async function openLinkedProduct() {
    const m = /^#piece-(\d+)$/.exec(window.location.hash);
    if (!m) return;
    const id = Number(m[1]);
    let p = state.products.find((x) => x.id === id);
    if (!p) {
      try {
        const url = new URL(boot.endpoints.catalog, window.location.origin);
        url.searchParams.set('product_id', String(id));
        const res = await fetch(url.toString(), { credentials: 'same-origin' });
        const data = await res.json();
        if (data && data.ok && data.product) {
          p = data.product;
          state.products.push(p);
        }
      } catch (_) {}
    }
    if (p) openProduct(p);
  }

  /* ── Cart Mutations ── */
  async function addToCart(productId, qty = 1, variationId = 0, variation = {}) {
    if (state.busyCart) return false;
    state.busyCart = true;
    try {
      const { ok, data } = await postAjax(boot.endpoints.add, {
        product_id: String(productId),
        quantity: String(qty),
        variation_id: String(variationId || 0),
        variation: variationId ? JSON.stringify(variation) : '',
      });
      if (data?.cart) {
        state.cart = data.cart;
        renderCart();
        syncCardButtons();
      }
      if (!ok) {
        showToast(data?.message || 'تعذّرت الإضافة إلى السلة.');
        if (state.activeProduct) updateDetail();
        return false;
      }
      showToast('أُضيف التصميم إلى سلتكِ.');
      return true;
    } finally {
      state.busyCart = false;
    }
  }

  async function updateCartQty(key, qty) {
    if (state.busyCart) return;
    state.busyCart = true;
    try {
      const { ok, data } = await postAjax(boot.endpoints.update, { key, quantity: String(qty) });
      if (data?.cart) {
        state.cart = data.cart;
        renderCart();
        syncCardButtons();
        if (state.activeProduct) updateDetail();
      }
      if (!ok && data?.message) showToast(data.message);
    } finally {
      state.busyCart = false;
    }
  }

  let giftNoteTimer = null;
  async function syncGiftWrap(enabled, note) {
    const { ok, data } = await postAjax(boot.endpoints.giftWrap, {
      enabled: enabled ? '1' : '0',
      note: note || '',
    });
    if (ok && data?.cart) {
      state.cart = data.cart;
      renderCart();
    }
  }

  /* ── Global Delegated Events ── */
  document.addEventListener('click', async (e) => {
    const closeBtn = e.target.closest('[data-close]');
    if (closeBtn) {
      const dlg = document.getElementById(closeBtn.dataset.close);
      if (dlg && dlg.open) dlg.close();
      return;
    }

    const jump = e.target.closest('[data-jump]');
    if (jump) {
      const target = document.getElementById(jump.dataset.jump);
      if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      return;
    }

    const catBtn = e.target.closest('[data-cat]');
    if (catBtn) {
      state.category = catBtn.dataset.cat || 'all';
      renderCategories();
      fetchCatalog({ page: 1, append: false });
      return;
    }

    const favBtn = e.target.closest('[data-fav]');
    if (favBtn) {
      toggleFav(Number(favBtn.dataset.fav));
      return;
    }

    const openBtn = e.target.closest('[data-open]');
    if (openBtn) {
      const p = state.products.find((x) => x.id === Number(openBtn.dataset.open));
      if (p) {
        if ($('#favDialog')?.open) $('#favDialog').close();
        openProduct(p);
      }
      return;
    }

    const searchOpenBtn = e.target.closest('[data-search-open]');
    if (searchOpenBtn) {
      const p = state.products.find((x) => x.id === Number(searchOpenBtn.dataset.searchOpen));
      if ($('#searchDialog')?.open) $('#searchDialog').close();
      if (p) openProduct(p);
      return;
    }

    const ctaBtn = e.target.closest('[data-card-cta]');
    if (ctaBtn) {
      const p = state.products.find((x) => x.id === Number(ctaBtn.dataset.cardCta));
      if (!p) return;
      if (p.type === 'variable') {
        openProduct(p);
      } else {
        await addToCart(p.id, 1);
      }
      return;
    }

    const gThumb = e.target.closest('[data-gimg]');
    if (gThumb) {
      $('#detailImg').src = gThumb.dataset.gimg;
      $$('.detail-thumb').forEach((t) => t.classList.toggle('is-active', t === gThumb));
      return;
    }

    const varPill = e.target.closest('[data-attr-key]');
    if (varPill && !varPill.disabled) {
      state.selectedAttrs[varPill.dataset.attrKey] = varPill.dataset.attrVal;
      renderVariantGroups();
      updateDetail();
      return;
    }

    const decBtn = e.target.closest('[data-cart-dec]');
    if (decBtn) {
      const it = state.cart.items.find((x) => x.key === decBtn.dataset.cartDec);
      if (it) await updateCartQty(it.key, Math.max(0, it.qty - 1));
      return;
    }

    const incBtn = e.target.closest('[data-cart-inc]');
    if (incBtn && !incBtn.disabled) {
      const it = state.cart.items.find((x) => x.key === incBtn.dataset.cartInc);
      if (it) await updateCartQty(it.key, it.qty + 1);
      return;
    }

    const rmBtn = e.target.closest('[data-cart-rm]');
    if (rmBtn) {
      await updateCartQty(rmBtn.dataset.cartRm, 0);
      return;
    }

    const rmCoupon = e.target.closest('[data-rm-coupon]');
    if (rmCoupon) {
      const { ok, data } = await postAjax(boot.endpoints.coupon, { mode: 'remove', code: rmCoupon.dataset.rmCoupon });
      if (data?.cart) { state.cart = data.cart; renderCart(); }
      if (data?.message) showToast(data.message);
      return;
    }

    const sgTab = e.target.closest('.sg-tab');
    if (sgTab) {
      state.sgMode = sgTab.dataset.sgTab === 'dress' ? 'dress' : 'abaya';
      $$('.sg-tab').forEach((b) => {
        const a = b === sgTab;
        b.classList.toggle('is-active', a);
        b.setAttribute('aria-selected', a ? 'true' : 'false');
      });
      const heelWrap = $('#sgHeelWrap');
      if (heelWrap) heelWrap.hidden = state.sgMode !== 'abaya';
      renderSizeTable();
      computeSizeRecommendation();
      return;
    }

    const sgUnit = e.target.closest('.sg-unit');
    if (sgUnit) {
      state.sgUnit = sgUnit.dataset.sgUnit === 'in' ? 'in' : 'cm';
      $$('.sg-unit').forEach((b) => {
        const a = b === sgUnit;
        b.classList.toggle('is-active', a);
        b.setAttribute('aria-pressed', a ? 'true' : 'false');
      });
      renderSizeTable();
      computeSizeRecommendation();
    }
  });

  // Backdrop click closes dialogs
  $$('dialog.dialog').forEach((dlg) => {
    dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
  });
  if (productDialog) {
    productDialog.addEventListener('close', () => { clearPieceHash(); });
  }

  // Specific Controls
  $('#annClose')?.addEventListener('click', () => { $('#annBar')?.remove(); });
  $('#sortSelect')?.addEventListener('change', (e) => {
    state.sort = e.target.value || 'curated';
    fetchCatalog({ page: 1, append: false });
  });
  $('#loadMore')?.addEventListener('click', () => fetchCatalog({ page: state.page + 1, append: true }));
  $('#cartOpen')?.addEventListener('click', () => { renderCart(); cartDialog?.showModal(); });
  $('#favOpen')?.addEventListener('click', () => { renderFavs(); $('#favDialog')?.showModal(); });
  $('#searchOpen')?.addEventListener('click', () => {
    $('#searchDialog')?.showModal();
    const inp = $('#searchInput');
    if (inp) { inp.focus(); runSearch(inp.value); }
  });
  $('#searchInput')?.addEventListener('input', (e) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => runSearch(e.target.value), 260);
  });

  $('#heroSizeGuide')?.addEventListener('click', () => openSizeDialog('abaya', false));
  $('#detailSizeTrigger')?.addEventListener('click', () => openSizeDialog($('#detailSizeTrigger').dataset.mode || 'abaya', true));

  ['#sgHeight', '#sgWeight', '#sgFit', '#sgHeel'].forEach((sel) => {
    const el = $(sel);
    if (el) {
      el.addEventListener('input', computeSizeRecommendation);
      el.addEventListener('change', computeSizeRecommendation);
    }
  });

  $('#sgApplyBtn')?.addEventListener('click', () => {
    const match = findSizeOptionInActiveProduct(state.sgRec);
    if (match) {
      state.selectedAttrs[match.key] = match.value;
      renderVariantGroups();
      updateDetail();
      showToast(`تم اعتماد مقاس ${state.sgRec}.`);
    }
    sizeDialog?.close();
  });

  $('#qtyMinus')?.addEventListener('click', () => {
    if (state.qty > 1) { state.qty--; updateDetail(); }
  });
  $('#qtyPlus')?.addEventListener('click', () => {
    state.qty++;
    updateDetail();
  });
  $('#detailFav')?.addEventListener('click', () => {
    if (state.activeProduct) toggleFav(state.activeProduct.id);
  });
  $('#detailAdd')?.addEventListener('click', async () => {
    const p = state.activeProduct;
    if (!p || state.qty < 1) return;
    const v = state.activeVariation;
    const ok = await addToCart(p.id, state.qty, v ? v.id : 0, v ? state.selectedAttrs : {});
    if (ok) productDialog?.close();
  });

  $('#couponForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const inp = $('#couponInput');
    const code = (inp?.value || '').trim();
    if (!code) { showToast('أدخلي كود الخصم أولاً.'); return; }
    const { ok, data } = await postAjax(boot.endpoints.coupon, { mode: 'apply', code });
    if (data?.cart) { state.cart = data.cart; renderCart(); }
    if (ok && inp) inp.value = '';
    if (data?.message) showToast(data.message);
  });

  $('#giftWrapCheck')?.addEventListener('change', (e) => {
    const on = Boolean(e.target.checked);
    const wrap = $('#giftNoteWrap');
    if (wrap) wrap.hidden = !on;
    syncGiftWrap(on, $('#giftNoteInput')?.value || '');
  });
  $('#giftNoteInput')?.addEventListener('input', (e) => {
    clearTimeout(giftNoteTimer);
    giftNoteTimer = setTimeout(() => {
      if ($('#giftWrapCheck')?.checked) syncGiftWrap(true, e.target.value);
    }, 450);
  });

  window.addEventListener('hashchange', openLinkedProduct);

  // Initial Bootstrap Render
  renderCategories();
  renderGrid();
  renderCart();
  renderFavs();
  openLinkedProduct();
})();
