'use strict';
(() => {
  const store = JSON.parse(document.getElementById('store-data').textContent);
  const $ = (s) => document.querySelector(s);
  const $$ = (s) => Array.from(document.querySelectorAll(s));
  const pluralRules = typeof Intl !== 'undefined' && Intl.PluralRules ? new Intl.PluralRules('ar') : null;

  const money = (n) =>
    new Intl.NumberFormat('ar-SA', {
      numberingSystem: 'latn',
      minimumFractionDigits: n % 100 ? 2 : 0,
      maximumFractionDigits: 2,
    }).format(n / 100) + ' ر.س';

  const arCount = (n, kind) => {
    const rule = pluralRules ? pluralRules.select(n) : n === 0 ? 'zero' : n === 1 ? 'one' : n === 2 ? 'two' : n <= 10 ? 'few' : 'other';
    if (kind === 'product') {
      if (rule === 'zero') return 'لا توجد منتجات';
      if (rule === 'one') return 'منتج واحد';
      if (rule === 'two') return 'منتجان';
      if (rule === 'few') return n + ' منتجات';
      if (rule === 'many') return n + ' منتجًا';
      return n + ' منتج';
    }
    if (rule === 'zero') return '0 قطع';
    if (rule === 'one') return 'قطعة واحدة';
    if (rule === 'two') return 'قطعتان';
    if (rule === 'few') return n + ' قطع';
    return n + ' قطعة';
  };

  const safe = (s) =>
    String(s).replace(
      /[&<>"']/g,
      (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c],
    );

  const icon = (name) => '<svg aria-hidden="true"><use href="#i-' + name + '"></use></svg>';

  let products = [];
  let productById = new Map();
  let groups = [['all', 'الكل']];
  let featureId = null;
  let taxNote = typeof store.taxNote === 'string' ? store.taxNote : '';

  const key = (name) => store.scope + ':' + name;
  const stockLimit = (id) => productById.get(id)?.max ?? 0;
  const remainingUnits = (id) => Math.max(0, stockLimit(id) - (cart[id] || 0));

  let pending = null;
  let refreshing = null;
  let snapshot = null;
  let adjusted = false;
  let group = 'all';
  let detailId = null;
  let quantity = 1;
  let currentDialog = null;
  let toastTimer = 0;
  let previousFocus = null;
  let lastTrigger = null;

  const read = (k, fallback) => {
    try {
      const value = JSON.parse(localStorage.getItem(k));
      return value ?? fallback;
    } catch {
      return fallback;
    }
  };

  let cart = {};
  let favorites = new Set();

  const write = () => {
    try {
      localStorage.setItem(key('cart'), JSON.stringify(cart));
      localStorage.setItem(key('fav'), JSON.stringify([...favorites]));
    } catch {}
  };

  function reconcileState(rawCart, rawFav) {
    let changed = false;
    const nextCart = {};
    if (rawCart && typeof rawCart === 'object' && !Array.isArray(rawCart)) {
      for (const [id, q] of Object.entries(rawCart)) {
        const p = productById.get(Number(id));
        if (p && String(p.id) === id && Number.isInteger(q) && q > 0) {
          nextCart[id] = Math.min(p.max, q);
          changed ||= q !== nextCart[id];
        } else {
          changed = true;
        }
      }
    }
    cart = nextCart;
    favorites = new Set(
      (Array.isArray(rawFav) ? rawFav : [...rawFav]).filter((id) => productById.has(id)),
    );
    return changed;
  }

  function renderTaxNotes() {
    const cartTax = $('#cartTaxNote');
    if (cartTax) {
      cartTax.textContent = taxNote;
      cartTax.hidden = !taxNote;
    }
    const reviewNote = $('#reviewNote');
    if (reviewNote) {
      reviewNote.textContent =
        (taxNote ? taxNote + ' ' : '') +
        'رسوم التوصيل تُحدّد لاحقًا. هذه مراجعة تجريبية دون إرسال أو دفع.';
    }
  }

  function renderHeroFeature() {
    const feature = products[0] || null;
    featureId = feature?.id ?? null;
    const hasFeature = Boolean(feature);
    $('#heroDetail').hidden = !hasFeature;
    if (hasFeature) {
      $('#heroImage').src = feature.image;
    }
  }

  function hydrateCatalog(nextProducts, nextTaxNote) {
    products = Array.isArray(nextProducts) ? nextProducts : [];
    productById = new Map(products.map((p) => [p.id, p]));
    groups = [
      ['all', 'الكل'],
      ...Array.from(new Set(products.map((p) => p.category))).map((c) => [c, c]),
    ];
    if (!groups.some((x) => x[0] === group)) group = 'all';
    if (typeof nextTaxNote === 'string') taxNote = nextTaxNote;
    renderHeroFeature();
    renderTaxNotes();
  }

  hydrateCatalog(store.products, taxNote);
  adjusted = reconcileState(read(key('cart'), {}), read(key('fav'), []));

  const sum = () =>
    Object.entries(cart).reduce((total, [id, q]) => {
      const p = productById.get(Number(id));
      return p ? total + p.price * q : total;
    }, 0);

  const count = () => Object.values(cart).reduce((total, q) => total + q, 0);

  function updateCounts() {
    const c = count();
    const f = favorites.size;
    $('#cartCount').textContent = c;
    $('#cartOpen').setAttribute('aria-label', 'سلة التسوق، ' + arCount(c, 'piece'));
    $('#favCount').textContent = f;
    $('#favCount').hidden = !f;
    $('#favOpen').setAttribute('aria-label', 'المفضلة، ' + arCount(f, 'piece'));
  }

  function jump(id) {
    const el = document.getElementById(id);
    const behavior = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
    el?.focus({ preventScroll: true });
    if (id === 'home') window.scrollTo({ top: 0, behavior });
    else if (el) el.scrollIntoView({ behavior, block: 'start' });
    $$('[data-jump]')
      .filter((b) => b.closest('.nav-links'))
      .forEach((b) => b.classList.toggle('is-current', b.dataset.jump === id));
  }

  function filter(g, scroll = false) {
    if (!groups.some((x) => x[0] === g)) g = 'all';
    group = g;
    renderFilters();
    renderGrid();
    $('#categoryPills .cat-pill[aria-pressed="true"]')?.scrollIntoView({
      behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
      inline: 'nearest',
      block: 'nearest',
    });
    if (scroll) jump('collection');
  }

  function renderFilters() {
    const box = $('#categoryPills');
    box.innerHTML = groups
      .map(
        ([k, label]) =>
          '<button type="button" class="cat-pill" data-cat="' +
          safe(k) +
          '" aria-pressed="' +
          String(group === k) +
          '">' +
          (k === 'all' ? icon('grid') : '') +
          '<span>' +
          safe(label) +
          '</span></button>',
      )
      .join('');
  }

  const cardPrice = (p) => {
    const onSale = p.regular > p.price;
    return (
      (onSale ? '<del>' + money(p.regular) + '</del>' : '') +
      '<span class="price-now' +
      (onSale ? ' is-sale' : '') +
      '">' +
      money(p.price) +
      '</span>'
    );
  };

  const detailPrice = (p) => {
    const onSale = p.regular > p.price;
    return (
      '<span class="price-now' +
      (onSale ? ' is-sale' : '') +
      '">' +
      money(p.price) +
      '</span>' +
      (onSale ? ' <del>' + money(p.regular) + '</del>' : '')
    );
  };

  const discount = (p) => {
    if (p.regular <= p.price) return '';
    const percent = Math.round((100 * (p.regular - p.price)) / p.regular);
    return percent > 0 && percent < 100 ? 'تخفيض ' + percent + '٪' : 'تخفيض';
  };

  const badge = (p) =>
    p.regular > p.price ? '<span class="badge discount">' + discount(p) + '</span>' : '';

  function card(p) {
    const active = favorites.has(p.id);
    const inCart = cart[p.id] || 0;
    const disc = discount(p);
    const thumb = p.thumb || p.image;
    return (
      '<article class="product-card"><button type="button" class="media" data-detail="' +
      p.id +
      '" aria-label="معاينة ' +
      safe(p.name) +
      (disc ? ' ' + disc : '') +
      '">' +
      badge(p) +
      '<img src="' +
      safe(thumb) +
      '" alt="' +
      safe(p.name) +
      '" loading="lazy" width="600" height="450"></button><button type="button" class="card-fav" data-fav="' +
      p.id +
      '" aria-pressed="' +
      active +
      '" aria-label="' +
      (active ? 'إزالة ' : 'حفظ ') +
      safe(p.name) +
      (active ? ' من المفضلة' : ' في المفضلة') +
      '">' +
      icon('heart') +
      '</button><div class="card-bottom"><div class="card-info"><span class="card-meta">' +
      safe(p.category) +
      '</span><button class="card-title" data-detail="' +
      p.id +
      '" type="button"><span class="card-title-text">' +
      safe(p.name) +
      '</span></button></div><div class="card-foot"><div class="card-price">' +
      cardPrice(p) +
      '</div><button type="button" class="add-round' +
      (inCart ? ' is-in-cart' : '') +
      '" data-add="' +
      p.id +
      '" aria-label="أضيفي ' +
      safe(p.name) +
      ' للسلة">' +
      icon(inCart ? 'check' : 'bag') +
      '<span>' +
      (inCart ? 'تم · ' + inCart : 'أضيفي') +
      '</span></button></div></div></article>'
    );
  }

  function renderGrid() {
    const list = products.filter((p) => group === 'all' || p.category === group);
    const sort = $('#sort').value;
    if (sort === 'asc') list.sort((a, b) => a.price - b.price);
    if (sort === 'desc') list.sort((a, b) => b.price - a.price);
    $('#resultCount').textContent =
      list.length === products.length
        ? 'عرض ' + arCount(list.length, 'product')
        : 'عرض ' + arCount(list.length, 'product') + ' من أصل ' + products.length;
    $('#productGrid').innerHTML = list.length
      ? list.map(card).join('')
      : '<p class="empty">لا توجد قطع مطابقة حاليًا.</p>';
  }

  function openDialog(id) {
    const target = document.getElementById(id);
    if (!target || !target.showModal) return;
    if (currentDialog?.open) {
      currentDialog.close();
    } else {
      previousFocus = document.activeElement === document.body ? lastTrigger : document.activeElement;
    }
    if (previousFocus?.closest('#toast')) previousFocus = $('#cartOpen');
    $('#toast').hidden = true;
    currentDialog = target;
    target.showModal();
    document.body.classList.add('body-modal-open');
    if (id === 'searchDialog') $('#searchInput').focus();
    else target.querySelector('.dialog-close')?.focus();
  }

  function closeDialog(id) {
    const d = document.getElementById(id);
    if (d?.open) d.close();
    if (currentDialog === d) {
      currentDialog = null;
      document.body.classList.remove('body-modal-open');
      if (previousFocus?.isConnected && !previousFocus.closest('dialog:not([open])')) {
        previousFocus.focus();
      }
    }
  }

  document.addEventListener(
    'click',
    (e) => {
      const el = e.target.closest('button');
      if (el && !el.closest('dialog')) lastTrigger = el;
    },
    true,
  );

  $('#cartDialog').addEventListener('close', () => {
    if (!$('#cartDialog').open) cancelReview();
  });

  $$('dialog').forEach((d) => {
    d.addEventListener('close', () => {
      if (currentDialog === d && !d.open) {
        currentDialog = null;
        document.body.classList.remove('body-modal-open');
        if (previousFocus?.isConnected && !previousFocus.closest('dialog:not([open])')) {
          previousFocus.focus();
        }
      }
    });
    d.addEventListener('click', (e) => {
      if (e.target === d) {
        const r = d.getBoundingClientRect();
        if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) {
          closeDialog(d.id);
        }
      }
    });
  });

  function detail(id) {
    const p = productById.get(id);
    if (!p) return;
    detailId = id;
    const rem = remainingUnits(id);
    quantity = rem > 0 ? 1 : 0;
    $('#detailImage').src = p.image;
    $('#detailImage').alt = p.name;
    $('#detailName').textContent = p.name;
    $('#detailCategory').textContent = p.category;
    $('#detailDesc').textContent = p.description;
    $('#detailPrice').innerHTML = detailPrice(p);
    const disc = discount(p);
    $('#detailTag').textContent = disc;
    $('#detailTag').hidden = !disc;
    updateDetail();
    openDialog('productDialog');
  }

  function updateDetail() {
    const p = productById.get(detailId);
    if (!p) return;
    const rem = remainingUnits(detailId);
    const inCart = cart[detailId] || 0;
    const addBtn = $('#detailAdd');
    const addLabel = addBtn.querySelector('span');

    if (rem <= 0) {
      quantity = 0;
      $('#qtyValue').textContent = '0';
      $('#qtyMinus').disabled = true;
      $('#qtyPlus').disabled = true;
      addBtn.disabled = true;
      if (addLabel) addLabel.textContent = 'الحد الأقصى في السلة';
      $('#detailTotal').textContent = money(0);
      $('#detailLimit').textContent = 'بلغتِ الحد الأقصى المتاح في السلة (' + arCount(p.max, 'piece') + ').';
    } else {
      quantity = Math.max(1, Math.min(rem, quantity));
      $('#qtyValue').textContent = String(quantity);
      $('#qtyMinus').disabled = quantity <= 1;
      $('#qtyPlus').disabled = quantity >= rem;
      addBtn.disabled = false;
      if (addLabel) addLabel.textContent = 'أضيفي للسلة';
      $('#detailTotal').textContent = money(p.price * quantity);
      if (inCart > 0) {
        $('#detailLimit').textContent =
          'في سلتكِ بالفعل ' + arCount(inCart, 'piece') + ' · يمكنكِ إضافة حتى ' + arCount(rem, 'piece') + ' أخرى.';
      } else if (quantity === rem) {
        $('#detailLimit').textContent = 'الحد المتاح لهذه القطعة هو ' + arCount(p.max, 'piece') + '.';
      } else {
        $('#detailLimit').textContent = '';
      }
    }

    const f = favorites.has(detailId);
    $('#detailFav').setAttribute('aria-pressed', String(f));
    $('#detailFav').setAttribute('aria-label', f ? 'إزالة من المفضلة' : 'حفظ في المفضلة');
  }

  function toast(message, showCart = true) {
    $('#toastCart').hidden = !showCart;
    const t = $('#toast');
    $('#toastText').textContent = message;
    t.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      t.hidden = true;
    }, 3800);
  }

  function cancelReview() {
    if (pending) pending.abort();
    pending = null;
    $('#reviewOrder').removeAttribute('aria-busy');
    $('#reviewOrder').textContent = 'مراجعة الطلب';
  }

  function commitCart() {
    cancelReview();
    snapshot = null;
    $('#cartError').hidden = $('#refresh').hidden = $('#cartUpdate').hidden = true;
    write();
    updateCounts();
    renderCart();
    renderGrid();
  }

  function add(id, qty = 1) {
    if (!productById.has(id) || qty < 1) return false;
    const old = cart[id] || 0;
    const max = stockLimit(id);
    if (old + qty > max) {
      toast('الحد المتاح لهذه القطعة هو ' + arCount(max, 'piece'));
      return false;
    }
    cart[id] = old + qty;
    commitCart();
    toast('أُضيفت القطعة إلى سلتكِ');
    return true;
  }

  function changeQuantity(id, delta) {
    const max = stockLimit(id);
    const v = (cart[id] || 0) + delta;
    if (v <= 0 || !max) return removeItem(id);
    cart[id] = Math.min(max, v);
    commitCart();
    const action = delta > 0 && cart[id] < max ? 'inc' : 'dec';
    $('#cartItems [data-' + action + '="' + id + '"]')?.focus({ preventScroll: true });
  }

  function removeItem(id) {
    delete cart[id];
    commitCart();
    ($('#cartItems [data-remove]') || $('#cartItems [data-shop]'))?.focus();
  }

  function favorite(id) {
    if (!productById.has(id)) return;
    const wasFav = favorites.has(id);
    wasFav ? favorites.delete(id) : favorites.add(id);
    write();
    updateCounts();
    $$('[data-fav="' + id + '"]').forEach((b) => {
      const active = favorites.has(id);
      b.setAttribute('aria-pressed', String(active));
      b.setAttribute(
        'aria-label',
        (active ? 'إزالة ' : 'حفظ ') + productById.get(id).name + (active ? ' من المفضلة' : ' في المفضلة'),
      );
    });
    updateDetail();
    renderFavorites();
    if ($('#favDialog').open) ($('#favItems [data-fav]') || $('#favItems [data-shop]'))?.focus();
    toast(wasFav ? 'أُزيلت من المفضلة' : 'حُفظت في المفضلة', false);
  }

  function renderCart() {
    const ids = Object.keys(cart).map(Number).filter((id) => productById.has(id));
    const box = $('#cartItems');
    if (!ids.length) {
      box.innerHTML =
        '<div class="empty">' +
        icon('bag') +
        '<b>سلتكِ فارغة</b><p>اكتشفي القطع التي تناسبكِ وأضيفي ما يعجبكِ.</p><button class="dark-button" type="button" data-shop>استكشفي المجموعة</button></div>';
    } else {
      box.innerHTML = ids
        .map((id) => {
          const p = productById.get(id);
          const q = cart[id];
          return (
            '<article class="line-item"><img src="' +
            safe(p.thumb || p.image) +
            '" alt=""><div><h3>' +
            safe(p.name) +
            '</h3><span class="unit">' +
            money(p.price) +
            ' للقطعة</span><span class="line-price">' +
            money(p.price * q) +
            '</span><div class="stepper"><button type="button" data-dec="' +
            id +
            '" aria-label="إنقاص كمية ' +
            safe(p.name) +
            '">' +
            icon('minus') +
            '</button><output aria-label="الكمية">' +
            q +
            '</output><button type="button" data-inc="' +
            id +
            '" ' +
            (q >= p.max ? 'disabled' : '') +
            ' aria-label="زيادة كمية ' +
            safe(p.name) +
            '">' +
            icon('plus') +
            '</button></div></div><button type="button" class="remove" data-remove="' +
            id +
            '" aria-label="إزالة ' +
            safe(p.name) +
            '">' +
            icon('close') +
            '</button></article>'
          );
        })
        .join('');
    }
    $('#cartFooter').hidden = !ids.length;
    $('#cartTotal').textContent = money(sum());
  }

  function renderFavorites() {
    const box = $('#favItems');
    const ids = [...favorites].filter((id) => productById.has(id));
    box.innerHTML = ids.length
      ? ids
          .map((id) => {
            const p = productById.get(id);
            return (
              '<article class="line-item"><img src="' +
              safe(p.thumb || p.image) +
              '" alt=""><div><button type="button" data-detail="' +
              id +
              '" class="card-title"><span class="card-title-text">' +
              safe(p.name) +
              '</span></button><span class="line-price">' +
              money(p.price) +
              '</span><button class="text-button" type="button" data-fav="' +
              id +
              '" aria-label="إزالة ' +
              safe(p.name) +
              ' من المفضلة">إزالة</button></div><button type="button" data-add="' +
              id +
              '" class="add-round" aria-label="إضافة ' +
              safe(p.name) +
              ' للسلة">' +
              icon('plus') +
              '</button></article>'
            );
          })
          .join('')
      : '<div class="empty">' +
        icon('heart') +
        '<b>مكان قطعكِ المفضلة</b><p>احفظي أي قطعة تريدين الرجوع إليها.</p><button class="dark-button" data-shop type="button">اكتشفي القطع</button></div>';
  }

  const normalize = (s) =>
    s
      .toLowerCase()
      .replace(/[أإآ]/g, 'ا')
      .replace(/[ى]/g, 'ي')
      .replace(/[ة]/g, 'ه')
      .replace(/[ًٌٍَُِّْـ]/g, '')
      .trim();

  function renderSearch() {
    const q = normalize($('#searchInput').value);
    const list = products.filter(
      (p) => !q || normalize(p.name + ' ' + p.category + ' ' + p.description).includes(q),
    );
    $('#searchResults').innerHTML = list.length
      ? list
          .map(
            (p) =>
              '<button type="button" class="search-row" data-detail="' +
              p.id +
              '"><img src="' +
              safe(p.thumb || p.image) +
              '" alt=""><div><b>' +
              safe(p.name) +
              '</b><span>' +
              money(p.price) +
              '</span></div></button>',
          )
          .join('')
      : '<p class="empty">لا توجد نتائج لكلمة البحث.</p>';
  }

  function renderReview() {
    const list = $('#reviewList');
    list.innerHTML = snapshot.lines
      .map(
        (line) =>
          '<div class="review-line"><span>' +
          safe(line.name) +
          '<small>' +
          line.qty +
          ' × ' +
          money(line.price) +
          '</small></span><b>' +
          money(line.amount) +
          '</b></div>',
      )
      .join('');
    $('#reviewTotal').textContent = money(snapshot.total);
    $('#copyReview').textContent = 'نسخ ملخص الطلب التجريبي';
  }

  function reviewError(message, showRefresh = false) {
    $('#cartError').textContent = message;
    $('#cartError').hidden = false;
    $('#refresh').hidden = !showRefresh;
  }

  function draft() {
    const lines = Object.entries(cart).map(([id, qty]) => {
      const product = productById.get(Number(id));
      return { id: product.id, name: product.name, qty, price: product.price, amount: product.price * qty };
    });
    return { lines, total: sum(), currency: 'SAR', shipping: null };
  }

  function matches(a, b) {
    return (
      b &&
      b.currency === a.currency &&
      a.total === b.total &&
      b.shipping === null &&
      Array.isArray(b.lines) &&
      b.lines.length === a.lines.length &&
      a.lines.every((line, i) => Object.keys(line).every((k) => line[k] === b.lines[i]?.[k]))
    );
  }

  async function postJson(endpointUrl, params, signal) {
    const url = new URL(endpointUrl);
    if (url.origin !== location.origin) throw Error('origin');
    return fetch(url, {
      signal,
      cache: 'no-store',
      credentials: 'same-origin',
      method: 'POST',
      body: new URLSearchParams(params),
      redirect: 'error',
    });
  }

  async function review() {
    if (!count() || pending) return;
    const expected = draft();
    const task = new AbortController();
    pending = task;
    $('#reviewOrder').setAttribute('aria-busy', 'true');
    $('#reviewOrder').textContent = 'جارٍ التحقق…';
    $('#cartError').hidden = $('#refresh').hidden = true;
    const timer = setTimeout(() => task.abort(), 9000);
    try {
      let result;
      if (store.mode === 'offline' && store.quote === null) {
        result = expected;
      } else {
        const response = await postJson(
          store.quote,
          { _wpnonce: store.nonce, items: expected.lines.map((x) => x.id + ':' + x.qty).join(',') },
          task.signal,
        );
        if (task !== pending) return;
        if (response.status === 403) {
          return reviewError('انتهت صلاحية جلسة المعاينة. أعيدي فتح «معاينة أثيلة» من لوحة التحكم.');
        }
        if (response.status === 409) {
          return reviewError('تغيّر توفّر إحدى القطع أو كميتها. حدّثي المنتجات وراجعي السلة.', true);
        }
        if (!response.ok) throw Error('quote');
        result = await response.json();
      }
      if (task !== pending || !$('#cartDialog').open) return;
      if (!matches(expected, result)) {
        return reviewError('تغيّر السعر أو تفاصيل القطعة. حدّثي المنتجات وراجعي الإجمالي الجديد.', true);
      }
      snapshot = result;
      renderReview();
      openDialog('reviewDialog');
    } catch {
      if (task === pending) {
        reviewError('تعذّر التحقق من الأسعار. سلتكِ محفوظة، حاولي المراجعة مجددًا.');
      }
    } finally {
      clearTimeout(timer);
      if (task === pending) cancelReview();
    }
  }

  async function refreshCatalog() {
    if (refreshing || !store.catalog) return;
    const btn = $('#refresh');
    const task = new AbortController();
    refreshing = task;
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    btn.textContent = 'جارٍ تحديث المنتجات…';
    const timer = setTimeout(() => task.abort(), 9000);
    try {
      const response = await postJson(store.catalog, { _wpnonce: store.catalogNonce }, task.signal);
      if (response.status === 403) {
        reviewError('انتهت صلاحية جلسة المعاينة. أعيدي فتح «معاينة أثيلة» من لوحة التحكم.');
        return;
      }
      if (!response.ok) throw Error('catalog');
      const data = await response.json();
      if (!Array.isArray(data.products)) throw Error('catalog');
      hydrateCatalog(data.products, data.taxNote);
      const changed = reconcileState(cart, favorites);
      write();
      renderFilters();
      renderGrid();
      renderFavorites();
      renderCart();
      updateCounts();
      snapshot = null;
      $('#cartError').hidden = true;
      btn.hidden = true;
      $('#cartUpdate').textContent = changed
        ? 'تم تحديث المنتجات وعدّلنا السلة حسب التوفّر الجديد. راجعي السلة قبل المتابعة.'
        : 'تم تحديث المنتجات والأسعار بنجاح. راجعي الإجمالي الجديد قبل المتابعة.';
      $('#cartUpdate').hidden = false;
    } catch {
      reviewError('تعذّر تحديث المنتجات الآن. حاولي مجددًا أو أعيدي فتح المعاينة من لوحة التحكم.', true);
    } finally {
      clearTimeout(timer);
      refreshing = null;
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
      btn.textContent = 'تحديث المنتجات ومراجعة السلة';
    }
  }

  async function copyReview() {
    if (!snapshot) return;
    const contents = [
      store.name + ' | ملخص تجريبي',
      ...snapshot.lines.map(
        (line) => line.name + ' — ' + line.qty + ' × ' + money(line.price) + ' = ' + money(line.amount),
      ),
      'إجمالي القطع ' + money(snapshot.total),
      (taxNote ? taxNote + ' ' : '') + 'رسوم التوصيل تُحدّد لاحقًا. لم يُرسل الطلب ولم يتم الدفع.',
    ].join('\n');
    try {
      await navigator.clipboard.writeText(contents);
      $('#copyReview').textContent = 'تم نسخ الملخص';
    } catch {
      const area = $('#reviewList textarea') || document.createElement('textarea');
      area.readOnly = true;
      area.value = contents;
      area.setAttribute('aria-label', 'ملخص قابل للنسخ');
      $('#reviewList').append(area);
      area.select();
      $('#copyReview').textContent = 'تم تجهيز النص للنسخ اليدوي';
    }
  }

  $('#refresh').addEventListener('click', refreshCatalog);

  document.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    const d = b.dataset;
    if (d.jump) {
      jump(d.jump);
      return;
    }
    if (d.cat) {
      filter(d.cat);
      return;
    }
    if (d.detail) {
      detail(Number(d.detail));
      return;
    }
    if (d.add) {
      if (currentDialog?.id === 'favDialog') closeDialog('favDialog');
      add(Number(d.add));
      return;
    }
    if (d.fav) {
      favorite(Number(d.fav));
      return;
    }
    if (d.inc) {
      changeQuantity(Number(d.inc), 1);
      return;
    }
    if (d.dec) {
      changeQuantity(Number(d.dec), -1);
      return;
    }
    if (d.remove) {
      removeItem(Number(d.remove));
      return;
    }
    if (d.close) {
      closeDialog(d.close);
      return;
    }
    if ('shop' in d) {
      if (currentDialog) closeDialog(currentDialog.id);
      filter('all', true);
      return;
    }
    if ('backCart' in d) {
      renderCart();
      openDialog('cartDialog');
    }
  });

  $('#heroDetail').addEventListener('click', () => {
    if (featureId) detail(featureId);
  });
  $('#qtyMinus').addEventListener('click', () => {
    quantity = Math.max(1, quantity - 1);
    updateDetail();
  });
  $('#qtyPlus').addEventListener('click', () => {
    quantity = Math.min(remainingUnits(detailId), quantity + 1);
    updateDetail();
  });
  $('#detailAdd').addEventListener('click', () => {
    if (!detailId || quantity < 1) return;
    if (add(detailId, quantity)) {
      closeDialog('productDialog');
    }
  });
  $('#detailFav').addEventListener('click', () => {
    if (detailId) favorite(detailId);
  });
  $('#cartOpen').addEventListener('click', () => {
    renderCart();
    openDialog('cartDialog');
  });
  $('#favOpen').addEventListener('click', () => {
    renderFavorites();
    openDialog('favDialog');
  });
  $('#searchOpen').addEventListener('click', () => {
    $('#searchInput').value = '';
    renderSearch();
    openDialog('searchDialog');
  });
  $('#searchInput').addEventListener('input', renderSearch);
  $('#sort').addEventListener('change', renderGrid);
  $('#reviewOrder').addEventListener('click', review);
  $('#copyReview').addEventListener('click', copyReview);
  $('#toastCart').addEventListener('click', () => {
    $('#toast').hidden = true;
    renderCart();
    openDialog('cartDialog');
  });
  $('#toastClose').addEventListener('click', () => {
    $('#toast').hidden = true;
  });

  renderFilters();
  renderGrid();
  renderFavorites();
  renderCart();
  updateCounts();

  if (adjusted) {
    $('#cartUpdate').textContent = 'تغيّر التوفّر. عدّلنا السلة حسب الكميات المتاحة، راجعيها قبل المتابعة.';
    $('#cartUpdate').hidden = false;
    write();
    openDialog('cartDialog');
  }
})();
