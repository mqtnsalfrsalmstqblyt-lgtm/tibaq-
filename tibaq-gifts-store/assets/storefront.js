(() => {
  'use strict';

  const bootEl = document.getElementById('tibaq-boot');
  if (!bootEl) return;
  let BOOT = {};
  try { BOOT = JSON.parse(bootEl.textContent || '{}'); } catch { return; }

  const $ = (s, root = document) => root.querySelector(s);
  const all = (s, root = document) => [...root.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

  const favKey = 'tibaq:favs:' + (BOOT.homeUrl || location.origin);
  const readFavs = () => {
    try {
      const list = JSON.parse(localStorage.getItem(favKey));
      return Array.isArray(list) ? list.map(Number).filter((n) => n > 0).slice(0, 50) : [];
    } catch { return []; }
  };

  const state = {
    products: Array.isArray(BOOT.products) ? BOOT.products : [],
    categories: Array.isArray(BOOT.categories) ? BOOT.categories : [],
    cart: BOOT.cart || { count: 0, items: [] },
    favs: readFavs(),
    filters: { cat: 0, budget: '', players: '', age: '', minutes: '', available: false, sale: false, sort: '' },
    reopenCartAfterGift: false,
    detailCache: new Map(),
  };

  // Toast helper
  let toastTimer = 0;
  function showToast(msg) {
    const el = $('#tq-toast');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { el.hidden = true; }, 2800);
  }

  // AJAX helpers
  async function apiPost(action, fields = {}) {
    const fd = new FormData();
    fd.append('action', action);
    fd.append('nonce', BOOT.nonce || '');
    Object.entries(fields).forEach(([k, v]) => {
      if (v && typeof v === 'object') {
        Object.entries(v).forEach(([ak, av]) => fd.append(`${k}[${ak}]`, String(av)));
      } else if (v !== undefined && v !== null) {
        fd.append(k, String(v));
      }
    });
    const res = await fetch(BOOT.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
    let data = null;
    try { data = await res.json(); } catch {}
    if (!res.ok || !data || !data.success) {
      throw new Error(data?.data?.message || 'حدث خطأ مؤقت في الاتصال، حاول مجدداً.');
    }
    return data.data;
  }

  async function apiGet(action, params = {}) {
    const url = new URL(BOOT.ajaxUrl, location.href);
    url.searchParams.set('action', action);
    Object.entries(params).forEach(([k, v]) => url.searchParams.set(k, String(v)));
    const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
    let data = null;
    try { data = await res.json(); } catch {}
    if (!res.ok || !data || !data.success) throw new Error(data?.data?.message || 'تعذّر التحميل، حاول مجدداً.');
    return data.data;
  }

  // Favorites UI
  function paintFavs() {
    all('[data-fav]').forEach((btn) => {
      const id = Number(btn.dataset.fav);
      btn.setAttribute('aria-pressed', state.favs.includes(id) ? 'true' : 'false');
    });
    const badge = $('#tq-saved-count');
    if (badge) {
      badge.textContent = String(state.favs.length);
      badge.hidden = state.favs.length === 0;
    }
  }

  function toggleFav(id) {
    if (state.favs.includes(id)) {
      state.favs = state.favs.filter((x) => x !== id);
      showToast('أُزيل المنتج من المفضلة.');
    } else {
      if (state.favs.length >= 50) {
        openDialog('tq-saved');
        return;
      }
      state.favs.unshift(id);
      showToast('حُفظ المنتج في المفضلة.');
    }
    try { localStorage.setItem(favKey, JSON.stringify(state.favs)); } catch {}
    paintFavs();
    if ($('#tq-saved')?.open) renderSaved();
  }

  // Card markup renderer
  function cardHtml(p, idx = 4) {
    const eager = idx < 4 ? 'eager' : 'lazy';
    const pressed = state.favs.includes(p.id) ? 'true' : 'false';
    const flag = p.badgeText
      ? `<span class="card-flag ${p.badgeType === 'deal' ? 'is-deal' : 'is-soldout'}">${esc(p.badgeText)}</span>`
      : '';
    const sub = p.specsHtml ? p.specsHtml : `<small class="card-cat">${esc(p.catName || '')}</small>`;
    let action = `<a class="more-link" href="${esc(p.url)}" data-quick-view="${p.id}">التفاصيل <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12H3m8-8-8 8 8 8"/></svg></a>`;
    if (p.isFastAdd) {
      action = `<button type="button" class="add-btn" data-add="${p.id}"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg><span>أضف</span></button>`;
    } else if (p.isVariable && p.inStock) {
      action = `<button type="button" class="add-btn is-select" data-quick-view="${p.id}"><span>اختر الخيار</span></button>`;
    }
    return `
      <article class="card" data-id="${p.id}">
        <div class="card-media">
          <a class="card-img-link" href="${esc(p.url)}" data-quick-view="${p.id}" aria-label="${esc(p.name)}">
            <img src="${esc(p.image)}" alt="${esc(p.name)}" loading="${eager}" decoding="async">
          </a>
          ${flag}
          <button type="button" class="fav-btn" data-fav="${p.id}" aria-label="${esc('المفضلة: ' + p.name)}" aria-pressed="${pressed}">
            <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21C9 18 2 14 2 8.5a5.5 5.5 0 0 1 10-3 5.5 5.5 0 0 1 10 3C22 14 15 18 12 21Z"/></svg>
          </button>
        </div>
        <div class="card-body">
          <h3><a href="${esc(p.url)}" data-quick-view="${p.id}">${esc(p.name)}</a></h3>
          ${sub}
          <div class="card-buy">
            <div class="card-price">${p.priceHtml}</div>
            ${action}
          </div>
        </div>
      </article>`;
  }

  function greetingGridHtml() {
    return `
      <section class="greeting-card is-grid-span">
        <img src="${esc(BOOT.letterImg || '')}" width="360" height="360" alt="" loading="lazy">
        <div class="greeting-copy">
          <h2>بخطّ قلبك</h2>
          <p>اكتب إهداءك الآن، وستجده محفوظاً مع طلبك عند الدفع.</p>
          <button type="button" class="cta-btn" data-open="tq-letters">اكتب إهداءك <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12H3m8-8-8 8 8 8"/></svg></button>
        </div>
      </section>`;
  }

  // Filter & sort logic (zero duplicate rows for variable products + full game specs matching)
  function hasActiveFilters() {
    const f = state.filters;
    return !!(f.cat || f.budget !== '' || f.players !== '' || f.age !== '' || f.minutes !== '' || f.available || f.sale || f.sort);
  }

  function filteredProducts() {
    const f = state.filters;
    const list = state.products.filter((p) => {
      if (f.cat && !p.catIds.includes(Number(f.cat))) return false;
      if (f.available && !p.inStock) return false;
      if (f.sale && !p.onSale) return false;
      if (f.budget !== '' && !Number.isNaN(Number(f.budget))) {
        if (Number(p.minPrice) > Number(f.budget)) return false;
      }
      const sp = p.specs || {};
      if (f.players !== '' && Number(f.players) > 0) {
        const pl = Number(f.players);
        if (!sp.minPlayers) return false;
        if (pl < sp.minPlayers) return false;
        if (sp.maxPlayers > 0 && pl > sp.maxPlayers) return false;
      }
      if (f.age !== '' && Number(f.age) > 0) {
        if (!sp.minAge || sp.minAge > Number(f.age)) return false;
      }
      if (f.minutes !== '' && Number(f.minutes) > 0) {
        if (!sp.minutes || sp.minutes > Number(f.minutes)) return false;
      }
      return true;
    });

    if (f.sort === 'asc') {
      list.sort((a, b) => a.minPrice - b.minPrice || a.id - b.id);
    } else if (f.sort === 'desc') {
      list.sort((a, b) => b.minPrice - a.minPrice || a.id - b.id);
    } else if (f.sort === 'name') {
      list.sort((a, b) => a.name.localeCompare(b.name, 'ar'));
    } else {
      list.sort((a, b) => a.menuOrder - b.menuOrder || a.name.localeCompare(b.name, 'ar'));
    }
    return list;
  }

  function renderAppliedBar(count) {
    const bar = $('#tq-applied-bar');
    if (!bar) return;
    const f = state.filters;
    const chips = [];
    if (f.budget !== '') chips.push(['budget', `السعر حتى ${f.budget} ${BOOT.currency || ''}`]);
    if (f.players !== '') chips.push(['players', `عدد اللاعبين ${f.players}`]);
    if (f.age !== '') chips.push(['age', `عمر الأصغر ${f.age}`]);
    if (f.minutes !== '') chips.push(['minutes', `حتى ${f.minutes} د`]);
    if (f.available) chips.push(['available', 'المتوفر فقط']);
    if (f.sale) chips.push(['sale', 'العروض فقط']);

    if (!chips.length && !f.sort) {
      bar.hidden = true;
      bar.innerHTML = '';
      return;
    }

    bar.hidden = false;
    bar.innerHTML = `
      <strong>النتائج (${count})</strong>
      ${chips.map(([k, lbl]) => `<button type="button" class="applied-chip" data-clear-filter="${k}">${esc(lbl)} ×</button>`).join('')}
      <button type="button" class="applied-reset" id="tq-reset-all">مسح الكل</button>
    `;
  }

  function renderCatalog() {
    const grid = $('#tq-grid');
    if (!grid) return;
    const list = filteredProducts();
    const active = hasActiveFilters();

    all('#tq-cat-tabs .cat-tab').forEach((btn) => {
      const isCur = Number(btn.dataset.cat) === Number(state.filters.cat);
      btn.classList.toggle('is-active', isCur);
      if (isCur) btn.setAttribute('aria-current', 'true');
      else btn.removeAttribute('aria-current');
    });

    const sortEl = $('#tq-sort');
    if (sortEl && sortEl.value !== state.filters.sort) sortEl.value = state.filters.sort;

    renderAppliedBar(list.length);

    const standalone = $('#tq-standalone-greeting');
    if (!list.length) {
      grid.innerHTML = `
        <div class="empty-state">
          <h2>لا توجد منتجات مطابقة</h2>
          <p>جرّب تعديل اختياراتك أو اعرض جميع الألعاب والهدايا.</p>
          <button type="button" class="cta-btn" id="tq-empty-reset">عرض الكل</button>
        </div>`;
      if (standalone) standalone.hidden = false;
    } else {
      const inlineGreeting = !active && (list.length % 4 === 2);
      grid.innerHTML = list.map((p, i) => cardHtml(p, i)).join('') + (inlineGreeting ? greetingGridHtml() : '');
      if (standalone) standalone.hidden = inlineGreeting;
    }

    const ann = $('#tq-announce');
    if (ann) ann.textContent = `عدد المنتجات المعروضة ${list.length}`;
    paintFavs();
  }

  function resetAllFilters() {
    state.filters = { cat: 0, budget: '', players: '', age: '', minutes: '', available: false, sale: false, sort: '' };
    renderCatalog();
  }

  // Cart Drawer rendering
  function renderCart() {
    const c = state.cart;
    const badge = $('#tq-cart-count');
    if (badge) {
      badge.textContent = String(c.count || 0);
      badge.hidden = !c.count;
    }
    const body = $('#tq-cart-body');
    if (!body) return;

    if (!c.items || !c.items.length) {
      body.innerHTML = `
        <div class="cart-empty">
          <p>سلتك فارغة حالياً — اختر لعبتك أو هديتك المفضلة لتبدأ.</p>
          <button type="button" class="cta-btn" data-close>تصفّح المنتجات</button>
        </div>`;
      return;
    }

    let shipBar = '';
    if (c.freeShippingMin > 0) {
      shipBar = c.freeUnlocked
        ? `<div class="ship-bar is-unlocked">مبارك! حصلت على شحن مجاني لطلبك<div class="ship-track"><div class="ship-fill" style="width:100%"></div></div></div>`
        : `<div class="ship-bar">تبقّى ${c.freeRemainingHtml} للحصول على شحن مجاني<div class="ship-track"><div class="ship-fill" style="width:${c.freeProgress}%"></div></div></div>`;
    }

    const itemsHtml = c.items.map((it) => `
      <div class="cart-item" data-key="${esc(it.key)}">
        <img src="${esc(it.image)}" alt="${esc(it.name)}">
        <div class="cart-item-info">
          <div class="cart-item-top">
            <div>
              <a class="cart-item-title" href="${esc(it.url)}">${esc(it.name)}</a>
              ${it.meta ? `<div class="cart-item-meta">${esc(it.meta)}</div>` : ''}
            </div>
            <button type="button" class="cart-remove" data-cart-remove="${esc(it.key)}" aria-label="إزالة">×</button>
          </div>
          <div class="cart-item-bottom">
            <div class="qty-stepper">
              <button type="button" data-cart-qty="${esc(it.key)}" data-next-qty="${it.qty + 1}" aria-label="زيادة الكمية">+</button>
              <span>${it.qty}</span>
              <button type="button" data-cart-qty="${esc(it.key)}" data-next-qty="${it.qty - 1}" aria-label="تقليل الكمية">−</button>
            </div>
            <div class="cart-line-price">${it.lineHtml}</div>
          </div>
        </div>
      </div>`).join('');

    const giftToggle = c.giftWrapEnabled
      ? `<label class="cart-gift-toggle"><input type="checkbox" id="tq-cart-wrap" ${c.giftWrap ? 'checked' : ''}><span>${esc(c.giftWrapLabel)} (+${c.giftWrapFeeHtml})</span></label>`
      : '';
    const giftPreview = c.giftMessage ? (c.giftMessage.length > 32 ? c.giftMessage.slice(0, 32).replace(/[.\s،؛!?؟]+$/, '') + '…' : c.giftMessage) : '';
    const giftNoteLabel = giftPreview ? `تعديل عبارة الإهداء: «${esc(giftPreview)}»` : 'أضف عبارة إهداء «بخطّ قلبك»';

    const feeRow = c.feesHtml ? `<div class="cart-summary-row"><span>تغليف الإهداء</span><strong>${c.feesHtml}</strong></div>` : '';
    const waBtn = c.whatsappUrl
      ? `<a class="cta-btn is-wa is-full" href="${esc(c.whatsappUrl)}" target="_blank" rel="noopener">طلب سريع عبر واتساب</a>`
      : '';

    body.innerHTML = `
      ${shipBar}
      <div class="cart-list">${itemsHtml}</div>
      <div class="cart-gift-box">
        ${giftToggle}
        <button type="button" class="cart-gift-note-btn" id="tq-cart-open-gift">
          <span>${giftNoteLabel}</span>
          <span>←</span>
        </button>
      </div>
      <div class="cart-summary">
        <div class="cart-summary-row"><span>المجموع الفرعي</span><strong>${c.subtotalHtml}</strong></div>
        ${feeRow}
        <div class="cart-summary-row"><span>الشحن</span><strong>${c.shippingHtml}</strong></div>
        <div class="cart-summary-row is-total"><span>الإجمالي</span><strong>${c.totalHtml}</strong></div>
      </div>
      <div class="cart-actions">
        <a class="cta-btn is-gold is-full" href="${esc(c.checkoutUrl)}">إتمام الطلب</a>
        ${waBtn}
        <a class="ghost-btn" href="${esc(c.cartUrl)}">عرض صفحة السلة الكاملة</a>
      </div>`;
  }

  function renderSaved() {
    const grid = $('#tq-saved-grid');
    if (!grid) return;
    const items = state.favs.map((id) => state.products.find((p) => p.id === id)).filter(Boolean);
    if (!items.length) {
      grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:var(--muted);padding:24px 0">لا توجد منتجات محفوظة بعد. اضغط على أيقونة القلب لحفظ ما يعجبك.</p>';
      return;
    }
    grid.innerHTML = items.map((p) => cardHtml(p, 4)).join('');
    paintFavs();
  }

  // Quick View Modal (supports Variable Products & shared stockId!)
  async function openQuickView(id, updateHash = true) {
    const dlg = $('#tq-detail');
    const body = $('#tq-detail-body');
    if (!dlg || !body) return;
    body.innerHTML = '<p style="text-align:center;padding:36px 0;color:var(--muted)">جارٍ تحميل التفاصيل…</p>';
    openDialog('tq-detail');
    if (updateHash) {
      try { history.replaceState(null, '', '#piece-' + id); } catch {}
    }

    try {
      let detail = state.detailCache.get(id);
      if (!detail) {
        detail = await apiGet('tibaq_product_detail', { id });
        state.detailCache.set(id, detail);
      }
      renderDetail(detail);
    } catch {
      body.innerHTML = '<p style="text-align:center;padding:28px 0;color:var(--coral)">تعذّر تحميل بيانات المنتج.</p>';
    }
  }

  function renderDetail(p) {
    const body = $('#tq-detail-body');
    if (!body) return;

    const selectedAttrs = {};
    if (p.isVariable && Array.isArray(p.attributes)) {
      p.attributes.forEach((g) => {
        if (g.options && g.options[0]) selectedAttrs[g.key] = g.options[0].value;
      });
    }

    const matchVariation = () => {
      if (!p.isVariable || !Array.isArray(p.variations)) return null;
      return p.variations.find((v) =>
        Object.entries(selectedAttrs).every(([k, val]) => !v.attributes[k] || v.attributes[k] === val)
      ) || null;
    };

    const draw = () => {
      const v = matchVariation();
      const activePrice = v ? v.priceHtml : p.priceHtml;
      const inStock = v ? v.inStock : p.inStock;
      const activeImg = (v && v.image) ? v.image : p.imageLarge;
      const stockId = v ? v.stockId : p.stockId;
      const stockQty = v ? v.stockQty : p.stockQty;
      const inCartSamePool = (state.cart.items || []).reduce((sum, it) => sum + (it.stockId === stockId ? it.qty : 0), 0);
      const remaining = (stockQty !== null && stockQty !== undefined) ? Math.max(0, stockQty - inCartSamePool) : null;

      let stockBadge = inStock ? 'متوفر للطلب الفوري' : 'نفدت الكمية';
      if (inStock && remaining !== null && remaining <= 5 && remaining > 0) {
        stockBadge = `متبقي ${remaining} فقط`;
      } else if (inStock && remaining === 0) {
        stockBadge = 'الكمية المتاحة بالكامل في سلتك';
      }

      const attrsHtml = (p.attributes || []).map((g) => `
        <div class="var-group">
          <div class="var-label">${esc(g.label)}: <strong>${esc((g.options.find((o) => o.value === selectedAttrs[g.key]) || {}).label || '')}</strong></div>
          <div class="var-chips">
            ${g.options.map((o) => `<button type="button" class="var-chip ${selectedAttrs[g.key] === o.value ? 'is-selected' : ''}" data-attr-key="${esc(g.key)}" data-attr-val="${esc(o.value)}">${esc(o.label)}</button>`).join('')}
          </div>
        </div>`).join('');

      const canAdd = inStock && (!p.isVariable || !!v) && (remaining === null || remaining > 0);
      body.innerHTML = `
        <div class="detail-grid">
          <div class="detail-media"><img src="${esc(activeImg)}" alt="${esc(p.name)}"></div>
          <div class="detail-info">
            <div class="detail-top-meta">
              <span class="detail-stock ${canAdd ? '' : 'is-out'}">${esc(stockBadge)}</span>
              ${p.catName ? `<small style="color:var(--muted)">${esc(p.catName)}</small>` : ''}
            </div>
            <h2 id="tq-detail-title">${esc(p.name)}</h2>
            <div class="detail-price">${activePrice}</div>
            ${p.specsFull || ''}
            ${p.shortDesc ? `<div class="detail-desc">${p.shortDesc}</div>` : ''}
            ${attrsHtml}
            <div class="detail-actions">
              <button type="button" class="cta-btn is-gold" id="tq-detail-add" ${canAdd ? '' : 'disabled style="opacity:.5;cursor:not-allowed"'}>
                ${canAdd ? 'أضف إلى السلة' : 'غير متاح للإضافة'}
              </button>
              <a class="ghost-btn" href="${esc(p.url)}">صفحة المنتج الكاملة</a>
            </div>
          </div>
        </div>`;

      all('.var-chip', body).forEach((chip) => {
        chip.addEventListener('click', () => {
          selectedAttrs[chip.dataset.attrKey] = chip.dataset.attrVal;
          draw();
        });
      });

      const addBtn = $('#tq-detail-add', body);
      addBtn?.addEventListener('click', async () => {
        addBtn.disabled = true;
        try {
          state.cart = await apiPost('tibaq_add_cart', {
            product_id: p.id,
            variation_id: v ? v.id : 0,
            qty: 1,
            attributes: selectedAttrs,
          });
          renderCart();
          $('#tq-detail')?.close();
          showToast('أُضيف المنتج إلى سلتك.');
          openDialog('tq-cart');
        } catch (err) {
          showToast(err.message);
          draw();
        }
      });
    };

    draw();
  }

  // Dialog Manager
  function openDialog(id) {
    const dlg = document.getElementById(id);
    if (!dlg) return;
    all('dialog[open]').forEach((d) => { if (d !== dlg) d.close(); });

    if (id === 'tq-picker') {
      const form = $('#tq-picker-form');
      if (form) {
        form.elements.cat.value = String(state.filters.cat || 0);
        form.elements.budget.value = state.filters.budget;
        form.elements.players.value = state.filters.players;
        form.elements.age.value = state.filters.age;
        form.elements.minutes.value = state.filters.minutes;
        form.elements.available.checked = !!state.filters.available;
        form.elements.sale.checked = !!state.filters.sale;
        form.elements.sort.value = state.filters.sort;
      }
    } else if (id === 'tq-saved') {
      renderSaved();
    } else if (id === 'tq-cart') {
      renderCart();
    } else if (id === 'tq-letters') {
      const ta = $('#tq-gift-text');
      const fb = $('#tq-gift-feedback');
      if (ta) {
        ta.value = state.cart.giftMessage || '';
        updateGiftCharCount();
      }
      if (fb) fb.textContent = '';
    }

    if (!dlg.open) dlg.showModal();
  }

  // Clear hash when quick-view closes
  $('#tq-detail')?.addEventListener('close', () => {
    if (location.hash.startsWith('#piece-')) {
      try { history.replaceState(null, '', location.pathname + location.search); } catch {}
    }
  });

  // Gift composer helpers
  function updateGiftCharCount() {
    const ta = $('#tq-gift-text');
    const c = $('#tq-gift-chars');
    if (ta && c) c.textContent = String(ta.value.length);
  }
  $('#tq-gift-text')?.addEventListener('input', () => {
    updateGiftCharCount();
    const fb = $('#tq-gift-feedback');
    if (fb) fb.textContent = '';
  });

  all('[data-phrase]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const ta = $('#tq-gift-text');
      if (!ta) return;
      ta.value = btn.dataset.phrase || '';
      updateGiftCharCount();
      ta.focus();
    });
  });

  $('#tq-gift-save')?.addEventListener('click', async () => {
    const ta = $('#tq-gift-text');
    const fb = $('#tq-gift-feedback');
    if (!ta) return;
    try {
      state.cart = await apiPost('tibaq_save_gift', { gift_message: ta.value.trim() });
      renderCart();
      $('#tq-letters')?.close();
      showToast(ta.value.trim() ? 'حُفظت عبارة الإهداء وستنتقل مع طلبك.' : 'تم مسح عبارة الإهداء.');
      if (state.reopenCartAfterGift) {
        state.reopenCartAfterGift = false;
        openDialog('tq-cart');
      }
    } catch (err) {
      if (fb) fb.textContent = err.message;
    }
  });

  $('#tq-gift-copy')?.addEventListener('click', async () => {
    const ta = $('#tq-gift-text');
    const fb = $('#tq-gift-feedback');
    if (!ta || !ta.value.trim()) {
      if (fb) fb.textContent = 'اكتب عبارة أو اختر مناسبة أولاً.';
      return;
    }
    try {
      await navigator.clipboard.writeText(ta.value);
      if (fb) fb.textContent = 'نُسخت العبارة بنجاح.';
    } catch {
      ta.select();
      if (fb) fb.textContent = 'حدّدنا العبارة، انسخها من قائمة الجهاز.';
    }
  });

  // Live Instant Search
  const searchInput = $('#tq-search');
  const searchMatches = $('#tq-search-matches');
  const searchClear = $('#tq-search-clear');

  function runSearch() {
    if (!searchInput || !searchMatches) return;
    const term = searchInput.value.trim().toLowerCase();
    if (searchClear) searchClear.hidden = !term;
    if (term.length < 2) {
      searchMatches.hidden = true;
      return;
    }
    const hits = state.products.filter((p) =>
      p.name.toLowerCase().includes(term) || (p.catName || '').toLowerCase().includes(term)
    ).slice(0, 6);

    if (!hits.length) {
      searchMatches.innerHTML = '<div class="search-empty">لا توجد نتائج مطابقة. جرّب كلمة أقصر.</div>';
    } else {
      searchMatches.innerHTML = hits.map((p) => `
        <button type="button" class="search-match-item" data-quick-view="${p.id}">
          <img src="${esc(p.image)}" alt="">
          <strong>${esc(p.name)}</strong>
          <span class="sm-price">${p.priceHtml}</span>
        </button>`).join('');
    }
    searchMatches.hidden = false;
  }

  searchInput?.addEventListener('input', runSearch);
  searchClear?.addEventListener('click', () => {
    searchInput.value = '';
    searchClear.hidden = true;
    searchMatches.hidden = true;
    searchInput.focus();
  });

  // Global Event Delegation
  document.addEventListener('click', async (e) => {
    const t = e.target;

    if (!t.closest('.search-box') && searchMatches) searchMatches.hidden = true;

    const opener = t.closest('[data-open]');
    if (opener) {
      e.preventDefault();
      state.reopenCartAfterGift = false;
      openDialog(opener.dataset.open);
      return;
    }

    if (t.closest('[data-close]')) {
      t.closest('dialog')?.close();
      return;
    }

    if (t.matches('dialog')) {
      const r = t.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) {
        t.close();
      }
      return;
    }

    const catBtn = t.closest('.cat-tab');
    if (catBtn) {
      state.filters.cat = Number(catBtn.dataset.cat || 0);
      renderCatalog();
      return;
    }

    const clearF = t.closest('[data-clear-filter]');
    if (clearF) {
      const k = clearF.dataset.clearFilter;
      state.filters[k] = (k === 'available' || k === 'sale') ? false : '';
      renderCatalog();
      return;
    }

    if (t.closest('#tq-reset-all') || t.closest('#tq-empty-reset')) {
      resetAllFilters();
      return;
    }

    const favBtn = t.closest('[data-fav]');
    if (favBtn) {
      e.preventDefault();
      toggleFav(Number(favBtn.dataset.fav));
      return;
    }

    const qv = t.closest('[data-quick-view]');
    if (qv && !e.ctrlKey && !e.metaKey) {
      e.preventDefault();
      if (searchMatches) searchMatches.hidden = true;
      openQuickView(Number(qv.dataset.quickView));
      return;
    }

    const addBtn = t.closest('[data-add]');
    if (addBtn) {
      e.preventDefault();
      addBtn.classList.add('is-busy');
      try {
        state.cart = await apiPost('tibaq_add_cart', { product_id: Number(addBtn.dataset.add), qty: 1 });
        renderCart();
        showToast('أُضيف المنتج إلى سلتك.');
      } catch (err) {
        showToast(err.message);
      } finally {
        addBtn.classList.remove('is-busy');
      }
      return;
    }

    const qtyBtn = t.closest('[data-cart-qty]');
    if (qtyBtn) {
      try {
        state.cart = await apiPost('tibaq_update_cart', {
          key: qtyBtn.dataset.cartQty,
          qty: Number(qtyBtn.dataset.nextQty),
        });
        renderCart();
      } catch (err) {
        showToast(err.message);
      }
      return;
    }

    const remBtn = t.closest('[data-cart-remove]');
    if (remBtn) {
      try {
        state.cart = await apiPost('tibaq_update_cart', { key: remBtn.dataset.cartRemove, qty: 0 });
        renderCart();
      } catch (err) {
        showToast(err.message);
      }
      return;
    }

    if (t.closest('#tq-cart-open-gift')) {
      state.reopenCartAfterGift = true;
      openDialog('tq-letters');
      return;
    }

    if (t.closest('#tq-publish-now')) {
      try {
        await apiPost('tibaq_publish_store');
        $('#tq-coming-soon-bar')?.remove();
        showToast('تم نشر المتجر للجميع بنجاح.');
      } catch (err) {
        showToast(err.message);
      }
    }
  });

  document.addEventListener('change', async (e) => {
    if (e.target.id === 'tq-sort') {
      state.filters.sort = e.target.value;
      renderCatalog();
    } else if (e.target.id === 'tq-cart-wrap') {
      try {
        state.cart = await apiPost('tibaq_save_gift', { gift_wrap: e.target.checked ? '1' : '0' });
        renderCart();
        showToast(e.target.checked ? 'أُضيف تغليف الهدية الفاخر.' : 'أُزيل تغليف الهدية.');
      } catch (err) {
        showToast(err.message);
      }
    }
  });

  $('#tq-picker-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const fm = e.target;
    state.filters = {
      cat: Number(fm.elements.cat.value || 0),
      budget: fm.elements.budget.value.trim(),
      players: fm.elements.players.value.trim(),
      age: fm.elements.age.value.trim(),
      minutes: fm.elements.minutes.value.trim(),
      available: fm.elements.available.checked,
      sale: fm.elements.sale.checked,
      sort: fm.elements.sort.value,
    };
    $('#tq-picker')?.close();
    renderCatalog();
    $('#products')?.scrollIntoView({ behavior: 'smooth' });
  });

  $('#tq-picker-reset')?.addEventListener('click', () => {
    $('#tq-picker-form')?.reset();
    resetAllFilters();
    $('#tq-picker')?.close();
  });

  // Initialize UI + deep-link `#piece-ID`
  paintFavs();
  renderCart();
  updateGiftCharCount();

  const pieceMatch = location.hash.match(/^#piece-(\d+)$/);
  if (pieceMatch) {
    openQuickView(Number(pieceMatch[1]), false);
  }
})();
