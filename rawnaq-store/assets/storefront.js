(() => {
  'use strict';

  const bootEl = document.getElementById('rawnaq-boot');
  if (!bootEl) return;
  let BOOT = {};
  try { BOOT = JSON.parse(bootEl.textContent || '{}'); } catch { return; }

  const $ = (s, root = document) => root.querySelector(s);
  const all = (s, root = document) => [...root.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

  const favKey = 'rawnaq:favs:' + (BOOT.homeUrl || location.origin);
  const readFavs = () => {
    try {
      const list = JSON.parse(localStorage.getItem(favKey));
      return Array.isArray(list) ? list.map(Number).filter((n) => n > 0).slice(0, 50) : [];
    } catch { return []; }
  };

  const RING_SIZES = [
    { size: '5', circ: 49.3, diam: 15.7 },
    { size: '6', circ: 51.9, diam: 16.5 },
    { size: '7', circ: 54.4, diam: 17.3 },
    { size: '8', circ: 57.0, diam: 18.1 },
    { size: '9', circ: 59.5, diam: 18.9 },
  ];

  const state = {
    products: Array.isArray(BOOT.products) ? BOOT.products : [],
    cart: BOOT.cart || { count: 0, items: [] },
    favs: readFavs(),
    cat: 0,
    sort: '',
    reopenCartAfterGift: false,
    activeDetailApplySize: null,
    detailCache: new Map(),
  };

  let toastTimer = 0;
  function showToast(msg) {
    const el = $('#rn-toast');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { el.hidden = true; }, 2800);
  }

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
      throw new Error(data?.data?.message || 'حدث خطأ مؤقت، حاولي مجدداً.');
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
    if (!res.ok || !data || !data.success) throw new Error(data?.data?.message || 'تعذّر التحميل.');
    return data.data;
  }

  function paintFavs() {
    all('[data-fav]').forEach((btn) => {
      const id = Number(btn.dataset.fav);
      btn.setAttribute('aria-pressed', state.favs.includes(id) ? 'true' : 'false');
    });
    const badge = $('#rn-saved-count');
    if (badge) {
      badge.textContent = String(state.favs.length);
      badge.hidden = state.favs.length === 0;
    }
  }

  function toggleFav(id) {
    if (state.favs.includes(id)) {
      state.favs = state.favs.filter((x) => x !== id);
      showToast('أُزيلت القطعة من المفضلة.');
    } else {
      if (state.favs.length >= 50) { openDialog('rn-saved'); return; }
      state.favs.unshift(id);
      showToast('حُفظت القطعة في المفضلة.');
    }
    try { localStorage.setItem(favKey, JSON.stringify(state.favs)); } catch {}
    paintFavs();
    if ($('#rn-saved')?.open) renderSaved();
  }

  function cardHtml(p, idx = 4) {
    const eager = idx < 4 ? 'eager' : 'lazy';
    const pressed = state.favs.includes(p.id) ? 'true' : 'false';
    const flag = p.badgeText
      ? `<span class="card-flag ${p.badgeType === 'deal' ? 'is-deal' : 'is-soldout'}">${esc(p.badgeText)}</span>`
      : '';
    let action = `<a class="more-link" href="${esc(p.url)}" data-quick-view="${p.id}">التفاصيل</a>`;
    if (p.isFastAdd) {
      action = `<button type="button" class="add-btn" data-add="${p.id}"><svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg><span>أضيفي</span></button>`;
    } else if (p.isVariable && p.inStock) {
      action = `<button type="button" class="add-btn is-select" data-quick-view="${p.id}"><span>اختاري المقاس</span></button>`;
    }
    return `
      <article class="card" data-id="${p.id}">
        <div class="card-media">
          <a class="card-img-link" href="${esc(p.url)}" data-quick-view="${p.id}" aria-label="${esc(p.name)}">
            <img src="${esc(p.image)}" alt="${esc(p.name)}" loading="${eager}" decoding="async">
          </a>
          ${flag}
          <button type="button" class="fav-btn" data-fav="${p.id}" aria-label="${esc('المفضلة: ' + p.name)}" aria-pressed="${pressed}">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21C9 18 2 14 2 8.5a5.5 5.5 0 0 1 10-3 5.5 5.5 0 0 1 10 3C22 14 15 18 12 21Z"/></svg>
          </button>
        </div>
        <div class="card-body">
          <small class="card-cat">${esc(p.catName || '')}</small>
          <h3><a href="${esc(p.url)}" data-quick-view="${p.id}">${esc(p.name)}</a></h3>
          <div class="card-buy">
            <div class="card-price">${p.priceHtml}</div>
            ${action}
          </div>
        </div>
      </article>`;
  }

  function renderCatalog() {
    const grid = $('#rn-grid');
    if (!grid) return;
    let list = state.products.filter((p) => !state.cat || p.catIds.includes(Number(state.cat)));

    if (state.sort === 'asc') list.sort((a, b) => a.minPrice - b.minPrice || a.id - b.id);
    else if (state.sort === 'desc') list.sort((a, b) => b.minPrice - a.minPrice || a.id - b.id);
    else if (state.sort === 'sale') list.sort((a, b) => Number(b.onSale) - Number(a.onSale) || a.menuOrder - b.menuOrder);
    else if (state.sort === 'name') list.sort((a, b) => a.name.localeCompare(b.name, 'ar'));
    else list.sort((a, b) => a.menuOrder - b.menuOrder || a.id - b.id);

    all('#rn-cat-tabs .cat-tab').forEach((btn) => {
      const cur = Number(btn.dataset.cat) === Number(state.cat);
      btn.classList.toggle('is-active', cur);
      if (cur) btn.setAttribute('aria-current', 'true');
      else btn.removeAttribute('aria-current');
    });

    grid.innerHTML = list.length
      ? list.map((p, i) => cardHtml(p, i)).join('')
      : '<div class="empty-state"><h2>لا توجد قطع في هذا القسم حالياً</h2><button type="button" class="cta-btn" data-cat="0">عرض كل القطع</button></div>';

    paintFavs();
  }

  function renderCart() {
    const c = state.cart;
    const badge = $('#rn-cart-count');
    if (badge) {
      badge.textContent = String(c.count || 0);
      badge.hidden = !c.count;
    }
    const body = $('#rn-cart-body');
    if (!body) return;

    if (!c.items || !c.items.length) {
      body.innerHTML = `
        <div class="cart-empty">
          <p>سلتكِ فارغة حالياً — تصفّحي تشكيلة رونق وأضيفي القطع التي تليق بإطلالتكِ.</p>
          <button type="button" class="cta-btn" data-close>تصفّحي التشكيلة</button>
        </div>`;
      return;
    }

    let shipBar = '';
    if (c.freeShippingMin > 0) {
      shipBar = c.freeUnlocked
        ? `<div class="ship-bar is-unlocked">مبارك! حصلتِ على شحن مجاني لطلبكِ<div class="ship-track"><div class="ship-fill" style="width:100%"></div></div></div>`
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
      ? `<label class="cart-gift-toggle"><input type="checkbox" id="rn-cart-wrap" ${c.giftWrap ? 'checked' : ''}><span>${esc(c.giftWrapLabel)} (+${c.giftWrapFeeHtml})</span></label>`
      : '';
    const giftPreview = c.giftMessage
      ? (c.giftMessage.length > 32 ? c.giftMessage.slice(0, 32).replace(/[.\s،؛!?؟]+$/, '') + '…' : c.giftMessage)
      : '';
    const giftNoteLabel = giftPreview ? `تعديل بطاقة الإهداء: «${esc(giftPreview)}»` : 'أضيفي عبارة بطاقة الإهداء';
    const feeRow = c.feesHtml ? `<div class="cart-summary-row"><span>تغليف الإهداء</span><strong>${c.feesHtml}</strong></div>` : '';
    const waBtn = c.whatsappUrl
      ? `<a class="cta-btn is-wa is-full" href="${esc(c.whatsappUrl)}" target="_blank" rel="noopener">طلب سريع عبر واتساب</a>`
      : '';

    body.innerHTML = `
      ${shipBar}
      <div class="cart-list">${itemsHtml}</div>
      <div class="cart-gift-box">
        ${giftToggle}
        <button type="button" class="cart-gift-note-btn" id="rn-cart-open-gift">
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
        <a class="cta-btn is-full" href="${esc(c.checkoutUrl)}">إتمام الطلب</a>
        ${waBtn}
        <a class="ghost-btn" href="${esc(c.cartUrl)}">عرض صفحة السلة الكاملة</a>
      </div>`;
  }

  function renderSaved() {
    const grid = $('#rn-saved-grid');
    if (!grid) return;
    const items = state.favs.map((id) => state.products.find((p) => p.id === id)).filter(Boolean);
    if (!items.length) {
      grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:var(--muted);padding:24px 0">لا توجد قطع محفوظة بعد. اضغطي على القلب لحفظ ما يعجبكِ.</p>';
      return;
    }
    grid.innerHTML = items.map((p) => cardHtml(p, 4)).join('');
    paintFavs();
  }

  // Ring Size Calculator
  let currentRecSize = '7';
  function calcRingSize() {
    const mode = $('#rn-ring-mode')?.value || 'circ';
    const val = parseFloat($('#rn-ring-val')?.value || '54.4');
    if (Number.isNaN(val)) return;
    let best = RING_SIZES[2];
    let bestDiff = Infinity;
    RING_SIZES.forEach((r) => {
      const target = mode === 'diam' ? r.diam : r.circ;
      const diff = Math.abs(val - target);
      if (diff < bestDiff) { bestDiff = diff; best = r; }
    });
    currentRecSize = best.size;
    const out = $('#rn-ring-out');
    if (out) out.textContent = best.size;
    const recBox = $('#rn-ring-rec span');
    if (recBox) recBox.innerHTML = `المقاس المقترح لكِ: <strong id="rn-ring-out">${best.size}</strong> (محيط ${best.circ} ملم · قطر ${best.diam} ملم)`;
    all('#rn-ring-rows tr').forEach((tr) => tr.classList.toggle('is-rec', tr.dataset.size === best.size));
    const applyBtn = $('#rn-ring-apply');
    if (applyBtn) {
      applyBtn.textContent = `تطبيق مقاس ${best.size}`;
      applyBtn.hidden = !state.activeDetailApplySize;
    }
  }

  $('#rn-ring-mode')?.addEventListener('change', () => {
    const mode = $('#rn-ring-mode').value;
    const inp = $('#rn-ring-val');
    if (inp) {
      inp.value = mode === 'diam' ? '17.3' : '54.4';
      inp.min = mode === 'diam' ? '14' : '45';
      inp.max = mode === 'diam' ? '22' : '66';
    }
    calcRingSize();
  });
  $('#rn-ring-val')?.addEventListener('input', calcRingSize);
  $('#rn-ring-apply')?.addEventListener('click', () => {
    const fn = state.activeDetailApplySize;
    $('#rn-ring-guide')?.close();
    if (typeof fn === 'function') fn(currentRecSize);
  });

  // Quick View Modal
  async function openQuickView(id, updateHash = true) {
    const body = $('#rn-detail-body');
    if (!body) return;
    body.innerHTML = '<p style="text-align:center;padding:36px 0;color:var(--muted)">جارٍ تحميل تفاصيل القطعة…</p>';
    openDialog('rn-detail');
    if (updateHash) {
      try { history.replaceState(null, '', '#piece-' + id); } catch {}
    }
    try {
      let detail = state.detailCache.get(id);
      if (!detail) {
        detail = await apiGet('rawnaq_product_detail', { id });
        state.detailCache.set(id, detail);
      }
      renderDetail(detail);
    } catch {
      body.innerHTML = '<p style="text-align:center;padding:28px 0;color:var(--brand)">تعذّر تحميل بيانات القطعة.</p>';
    }
  }

  function renderDetail(p) {
    const body = $('#rn-detail-body');
    if (!body) return;
    const selectedAttrs = {};
    if (p.isVariable && Array.isArray(p.attributes)) {
      p.attributes.forEach((g) => {
        if (g.options && g.options[0]) selectedAttrs[g.key] = g.options[0].value;
      });
    }

    const matchVar = () => {
      if (!p.isVariable || !Array.isArray(p.variations)) return null;
      return p.variations.find((v) =>
        Object.entries(selectedAttrs).every(([k, val]) => !v.attributes[k] || v.attributes[k] === val)
      ) || null;
    };

    const draw = () => {
      const v = matchVar();
      const activePrice = v ? v.priceHtml : p.priceHtml;
      const inStock = v ? v.inStock : p.inStock;
      const activeImg = (v && v.image) ? v.image : p.imageLarge;
      const stockId = v ? v.stockId : p.stockId;
      const stockQty = v ? v.stockQty : p.stockQty;
      const inCartSamePool = (state.cart.items || []).reduce((sum, it) => sum + (it.stockId === stockId ? it.qty : 0), 0);
      const remaining = (stockQty !== null && stockQty !== undefined) ? Math.max(0, stockQty - inCartSamePool) : null;

      let stockBadge = inStock ? 'متوفرة للطلب الفوري' : 'نفدت الكمية';
      if (inStock && remaining !== null && remaining <= 5 && remaining > 0) stockBadge = `متبقي ${remaining} فقط`;
      else if (inStock && remaining === 0) stockBadge = 'الكمية المتاحة بالكامل في سلتكِ';

      const attrsHtml = (p.attributes || []).map((g) => `
        <div class="var-group">
          <div class="var-head">
            <span class="var-label">${esc(g.label)}: <strong>${esc((g.options.find((o) => o.value === selectedAttrs[g.key]) || {}).label || '')}</strong></span>
            ${p.isRing ? '<button type="button" class="var-guide-link" id="rn-qv-ring-guide">حاسبة مقاس الخاتم</button>' : ''}
          </div>
          <div class="var-chips">
            ${g.options.map((o) => `<button type="button" class="var-chip ${selectedAttrs[g.key] === o.value ? 'is-selected' : ''}" data-attr-key="${esc(g.key)}" data-attr-val="${esc(o.value)}">${esc(o.label)}</button>`).join('')}
          </div>
        </div>`).join('');

      const facts = [];
      if (p.material) facts.push(`<div><strong>الخامة والطلاء:</strong> ${esc(p.material)}</div>`);
      if (p.care) facts.push(`<div><strong>العناية:</strong> ${esc(p.care)}</div>`);

      const canAdd = inStock && (!p.isVariable || !!v) && (remaining === null || remaining > 0);
      body.innerHTML = `
        <div class="detail-grid">
          <div class="detail-media"><img src="${esc(activeImg)}" alt="${esc(p.name)}"></div>
          <div class="detail-info">
            <div class="detail-top-meta">
              <span class="detail-stock ${canAdd ? '' : 'is-out'}">${esc(stockBadge)}</span>
              ${p.catName ? `<small style="color:var(--muted)">${esc(p.catName)}</small>` : ''}
            </div>
            <h2 id="rn-detail-title">${esc(p.name)}</h2>
            <div class="detail-price">${activePrice}</div>
            ${p.shortDesc ? `<div class="detail-desc">${p.shortDesc}</div>` : ''}
            ${facts.length ? `<div class="detail-facts">${facts.join('')}</div>` : ''}
            ${attrsHtml}
            <div class="detail-actions">
              <button type="button" class="cta-btn" id="rn-detail-add" ${canAdd ? '' : 'disabled style="opacity:.5;cursor:not-allowed"'}>
                ${canAdd ? 'أضيفي إلى السلة' : 'غير متوفرة للإضافة'}
              </button>
              <a class="ghost-btn" href="${esc(p.url)}">صفحة القطعة الكاملة</a>
            </div>
          </div>
        </div>`;

      all('.var-chip', body).forEach((chip) => {
        chip.addEventListener('click', () => {
          selectedAttrs[chip.dataset.attrKey] = chip.dataset.attrVal;
          draw();
        });
      });

      $('#rn-qv-ring-guide', body)?.addEventListener('click', () => {
        const sizeGroup = (p.attributes || [])[0];
        state.activeDetailApplySize = (sz) => {
          if (sizeGroup) selectedAttrs[sizeGroup.key] = sz;
          openDialog('rn-detail');
          draw();
          showToast(`تم اختيار مقاس الخاتم ${sz}.`);
        };
        calcRingSize();
        openDialog('rn-ring-guide');
      });

      const addBtn = $('#rn-detail-add', body);
      addBtn?.addEventListener('click', async () => {
        addBtn.disabled = true;
        try {
          state.cart = await apiPost('rawnaq_add_cart', {
            product_id: p.id,
            variation_id: v ? v.id : 0,
            qty: 1,
            attributes: selectedAttrs,
          });
          renderCart();
          $('#rn-detail')?.close();
          showToast('أُضيفت القطعة إلى سلتكِ.');
          openDialog('rn-cart');
        } catch (err) {
          showToast(err.message);
          draw();
        }
      });
    };

    draw();
  }

  function openDialog(id) {
    const dlg = document.getElementById(id);
    if (!dlg) return;
    all('dialog[open]').forEach((d) => { if (d !== dlg) d.close(); });
    if (id === 'rn-saved') renderSaved();
    else if (id === 'rn-cart') renderCart();
    else if (id === 'rn-ring-guide') calcRingSize();
    else if (id === 'rn-letters') {
      const ta = $('#rn-gift-text');
      const fb = $('#rn-gift-feedback');
      if (ta) { ta.value = state.cart.giftMessage || ''; updateGiftChars(); }
      if (fb) fb.textContent = '';
    }
    if (!dlg.open) dlg.showModal();
  }

  $('#rn-detail')?.addEventListener('close', () => {
    if (location.hash.startsWith('#piece-')) {
      try { history.replaceState(null, '', location.pathname + location.search); } catch {}
    }
  });

  function updateGiftChars() {
    const ta = $('#rn-gift-text');
    const c = $('#rn-gift-chars');
    if (ta && c) c.textContent = String(ta.value.length);
  }
  $('#rn-gift-text')?.addEventListener('input', updateGiftChars);
  all('[data-phrase]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const ta = $('#rn-gift-text');
      if (!ta) return;
      ta.value = btn.dataset.phrase || '';
      updateGiftChars();
      ta.focus();
    });
  });

  $('#rn-gift-save')?.addEventListener('click', async () => {
    const ta = $('#rn-gift-text');
    const fb = $('#rn-gift-feedback');
    if (!ta) return;
    try {
      state.cart = await apiPost('rawnaq_save_gift', { gift_message: ta.value.trim() });
      renderCart();
      $('#rn-letters')?.close();
      showToast(ta.value.trim() ? 'حُفظت بطاقة الإهداء وستنتقل مع طلبكِ.' : 'تم مسح عبارة البطاقة.');
      if (state.reopenCartAfterGift) {
        state.reopenCartAfterGift = false;
        openDialog('rn-cart');
      }
    } catch (err) {
      if (fb) fb.textContent = err.message;
    }
  });

  $('#rn-gift-copy')?.addEventListener('click', async () => {
    const ta = $('#rn-gift-text');
    const fb = $('#rn-gift-feedback');
    if (!ta || !ta.value.trim()) { if (fb) fb.textContent = 'اكتبي عبارة أو اختاري مناسبة أولاً.'; return; }
    try {
      await navigator.clipboard.writeText(ta.value);
      if (fb) fb.textContent = 'نُسخت العبارة بنجاح.';
    } catch {
      ta.select();
      if (fb) fb.textContent = 'حدّدنا العبارة، انسخيها من قائمة الجهاز.';
    }
  });

  // Live Search
  const searchInput = $('#rn-search');
  const searchMatches = $('#rn-search-matches');
  const searchClear = $('#rn-search-clear');

  searchInput?.addEventListener('input', () => {
    const term = searchInput.value.trim().toLowerCase();
    if (searchClear) searchClear.hidden = !term;
    if (term.length < 2) { searchMatches.hidden = true; return; }
    const hits = state.products.filter((p) =>
      p.name.toLowerCase().includes(term) || (p.catName || '').toLowerCase().includes(term)
    ).slice(0, 6);
    searchMatches.innerHTML = hits.length
      ? hits.map((p) => `<button type="button" class="search-match-item" data-quick-view="${p.id}"><img src="${esc(p.image)}" alt=""><strong>${esc(p.name)}</strong><span class="sm-price">${p.priceHtml}</span></button>`).join('')
      : '<div class="search-empty">لا توجد قطع مطابقة. جرّبي كلمة أقصر.</div>';
    searchMatches.hidden = false;
  });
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
      if (opener.dataset.open === 'rn-ring-guide') state.activeDetailApplySize = null;
      openDialog(opener.dataset.open);
      return;
    }
    if (t.closest('[data-close]')) { t.closest('dialog')?.close(); return; }
    if (t.matches('dialog')) {
      const r = t.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) t.close();
      return;
    }

    const catBtn = t.closest('[data-cat]');
    if (catBtn) { state.cat = Number(catBtn.dataset.cat || 0); renderCatalog(); return; }

    const favBtn = t.closest('[data-fav]');
    if (favBtn) { e.preventDefault(); toggleFav(Number(favBtn.dataset.fav)); return; }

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
        state.cart = await apiPost('rawnaq_add_cart', { product_id: Number(addBtn.dataset.add), qty: 1 });
        renderCart();
        showToast('أُضيفت القطعة إلى سلتكِ.');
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
        state.cart = await apiPost('rawnaq_update_cart', { key: qtyBtn.dataset.cartQty, qty: Number(qtyBtn.dataset.nextQty) });
        renderCart();
      } catch (err) { showToast(err.message); }
      return;
    }

    const remBtn = t.closest('[data-cart-remove]');
    if (remBtn) {
      try {
        state.cart = await apiPost('rawnaq_update_cart', { key: remBtn.dataset.cartRemove, qty: 0 });
        renderCart();
      } catch (err) { showToast(err.message); }
      return;
    }

    if (t.closest('#rn-cart-open-gift')) {
      state.reopenCartAfterGift = true;
      openDialog('rn-letters');
      return;
    }

    if (t.closest('#rn-publish-now')) {
      try {
        await apiPost('rawnaq_publish_store');
        $('#rn-coming-soon-bar')?.remove();
        showToast('تم نشر المتجر للجميع بنجاح.');
      } catch (err) { showToast(err.message); }
    }
  });

  document.addEventListener('change', async (e) => {
    if (e.target.id === 'rn-sort') {
      state.sort = e.target.value;
      renderCatalog();
    } else if (e.target.id === 'rn-cart-wrap') {
      try {
        state.cart = await apiPost('rawnaq_save_gift', { gift_wrap: e.target.checked ? '1' : '0' });
        renderCart();
        showToast(e.target.checked ? 'أُضيف التغليف المخملي الفاخر.' : 'أُزيل التغليف المخملي.');
      } catch (err) { showToast(err.message); }
    }
  });

  paintFavs();
  renderCart();
  updateGiftChars();
  calcRingSize();

  const pieceMatch = location.hash.match(/^#piece-(\d+)$/);
  if (pieceMatch) openQuickView(Number(pieceMatch[1]), false);
})();
