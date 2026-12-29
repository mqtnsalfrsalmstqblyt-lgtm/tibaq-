'use strict';
(() => {
  const rawEl = document.getElementById('store-data');
  if (!rawEl) return;
  const store = JSON.parse(rawEl.textContent);
  const $ = (s) => document.querySelector(s);
  const $$ = (s) => Array.from(document.querySelectorAll(s));
  const pluralRules = typeof Intl !== 'undefined' && Intl.PluralRules ? new Intl.PluralRules('ar') : null;

  const cur = store.currency || { code: 'SAR', symbol: 'ر.س', decimals: 2, position: 'right_space' };
  const divisor = 10 ** (cur.decimals ?? 2);

  const isArabicSymbol = /[\u0600-\u06FF]/.test(cur.symbol || '');

  const money = (minor) => {
    const val = (Number(minor) || 0) / divisor;
    const hasFrac = cur.decimals > 0 && Math.abs(Math.round(minor) % divisor) > 0;
    const num = new Intl.NumberFormat('ar-SA', {
      numberingSystem: 'latn',
      minimumFractionDigits: hasFrac ? cur.decimals : 0,
      maximumFractionDigits: cur.decimals,
    }).format(val);
    if (isArabicSymbol) return num + ' ' + cur.symbol;
    if (cur.position === 'left') return cur.symbol + num;
    if (cur.position === 'left_space') return cur.symbol + ' ' + num;
    if (cur.position === 'right') return num + cur.symbol;
    return num + ' ' + cur.symbol;
  };

  const arCount = (n, kind) => {
    const rule = pluralRules
      ? pluralRules.select(n)
      : n === 0 ? 'zero' : n === 1 ? 'one' : n === 2 ? 'two' : n <= 10 ? 'few' : 'other';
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
    String(s ?? '').replace(
      /[&<>"']/g,
      (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c],
    );

  const icon = (name) => '<svg aria-hidden="true"><use href="#i-' + name + '"></use></svg>';

  const normalize = (s) =>
    String(s ?? '')
      .toLowerCase()
      .replace(/[أإآ]/g, 'ا')
      .replace(/[ى]/g, 'ي')
      .replace(/[ة]/g, 'ه')
      .replace(/[ًٌٍَُِّْـ]/g, '')
      .trim();

  // Live storefront state
  let nonce = store.nonce || '';
  let products = Array.isArray(store.products) ? store.products.slice() : [];
  const productById = new Map(products.map((p) => [p.id, p]));
  const categories = Array.isArray(store.categories) ? store.categories : [];
  let totalMatches = Number(store.total) || products.length;
  let currentPage = Number(store.page) || 1;
  let totalPages = Number(store.pages) || 1;
  const serverPagedInitial = totalPages > 1;
  let activeCat = 'all';
  let activeSort = 'curated';
  let cart = store.cart || { items: [], count: 0, subtotal: 0, discount: 0, total: 0, coupons: [], productQuantities: {} };

  const favKey = (store.scope || 'atheela:store') + ':fav';
  const loadFavs = () => {
    try {
      const arr = JSON.parse(localStorage.getItem(favKey));
      return new Set(Array.isArray(arr) ? arr.map(Number).filter(Boolean) : []);
    } catch {
      return new Set();
    }
  };
  const saveFavs = () => {
    try {
      localStorage.setItem(favKey, JSON.stringify([...favorites]));
    } catch {}
  };
  let favorites = loadFavs();

  // Modal & interaction state
  let detailId = null;
  let selectedAttrs = {};
  let quantity = 1;
  let currentDialog = null;
  let previousFocus = null;
  let lastTrigger = null;
  let toastTimer = 0;
  let searchTimer = 0;
  let busy = false;

  const inCartQty = (productId) => Number((cart.productQuantities || {})[productId] || 0);

  const registerProducts = (list) => {
    list.forEach((p) => productById.set(p.id, p));
  };

  // Native wc-ajax helpers
  async function fetchCartBootstrap() {
    try {
      const res = await fetch(store.endpoints.cart, { cache: 'no-store', credentials: 'same-origin' });
      if (!res.ok) return false;
      const data = await res.json();
      if (data.nonce) nonce = data.nonce;
      if (data.cart) {
        cart = data.cart;
        updateCounts();
        renderCart();
        renderGrid();
      }
      return true;
    } catch {
      return false;
    }
  }

  async function postAction(url, fields, retried = false) {
    const body = new URLSearchParams({ ...fields, nonce });
    const res = await fetch(url, {
      method: 'POST',
      cache: 'no-store',
      credentials: 'same-origin',
      body,
    });
    const data = await res.json().catch(() => ({ ok: false, message: 'حدث خطأ غير متوقع.' }));
    if (res.status === 403 && data.code === 'bad_nonce' && !retried) {
      const ok = await fetchCartBootstrap();
      if (ok) return postAction(url, fields, true);
    }
    return { status: res.status, data };
  }

  function toast(message, showCart = true) {
    $('#toastCart').hidden = !showCart;
    $('#toastText').textContent = message;
    $('#toast').hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      $('#toast').hidden = true;
    }, 3800);
  }

  function updateCounts() {
    const c = Number(cart.count) || 0;
    const f = [...favorites].filter((id) => productById.has(id)).length;
    $('#cartCount').textContent = String(c);
    $('#cartOpen').setAttribute('aria-label', 'سلة التسوق، ' + arCount(c, 'piece'));
    $('#favCount').textContent = String(f);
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

  // Category pills with smart icons & horizontal scroll rail arrows
  const categoryIconMap = [
    [/هدايا|هدية|طقم|أطقم/, 'gift'],
    [/خواتم|خاتم|دبل/, 'ring'],
    [/سلاسل|سلسال|عقود|عقد|قلاد|تعليق/, 'pendant'],
    [/ساعات|ساعة/, 'clock'],
    [/ميدال|مفات/, 'keys'],
    [/حقائب|حقيب|شنط/, 'bag'],
    [/(?:^|[\s\-،\/])(?:ال)?(?:أساور|اساور|سوار)|مجوهر/, 'gem'],
    [/أقراط|اقراط|حلق|بروش|إكسسوار|اكسسوار/, 'spark'],
  ];

  const categoryIconFor = (slug, name) => {
    if (slug === 'all') return 'grid';
    const hit = categoryIconMap.find(([re]) => re.test(String(name || '')));
    return hit ? hit[1] : '';
  };

  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
  const railEl = $('#categoryPills');
  const priorArrow = $('#catPrior');
  const moreArrow = $('#catMore');

  function updateCategoryRail() {
    if (!railEl || !priorArrow || !moreArrow) return;
    const maxScroll = Math.max(0, railEl.scrollWidth - railEl.clientWidth);
    const fits = maxScroll <= 2;
    const dist = Math.abs(railEl.scrollLeft);
    priorArrow.hidden = fits || dist <= 2;
    moreArrow.hidden = fits || maxScroll - dist <= 2;
    railEl.style.setProperty('--rail-left', moreArrow.hidden ? '1' : '0');
    railEl.style.setProperty('--rail-right', priorArrow.hidden ? '1' : '0');
  }

  function stepCategoryRail(dir) {
    if (!railEl) return;
    railEl.scrollBy({
      left: dir * Math.max(120, railEl.clientWidth * 0.65),
      behavior: reducedMotion.matches ? 'auto' : 'smooth',
    });
  }

  priorArrow?.addEventListener('click', () => stepCategoryRail(1));
  moreArrow?.addEventListener('click', () => stepCategoryRail(-1));
  railEl?.addEventListener('scroll', updateCategoryRail, { passive: true });
  railEl?.addEventListener('focusin', (e) => {
    if (e.target.matches?.('button:focus-visible')) {
      e.target.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'instant' });
    }
  });
  if (railEl && 'ResizeObserver' in window) {
    new ResizeObserver(updateCategoryRail).observe(railEl);
  }
  window.addEventListener('resize', updateCategoryRail, { passive: true });
  document.fonts?.ready.then(updateCategoryRail);

  function renderFilters() {
    const box = railEl;
    if (!box) return;
    const items = [{ slug: 'all', name: 'الكل' }, ...categories];
    if (items.length <= 1) {
      const seen = new Set();
      products.forEach((p) => {
        if (p.catSlug && p.catSlug !== 'all' && !seen.has(p.catSlug)) {
          seen.add(p.catSlug);
          items.push({ slug: p.catSlug, name: p.category });
        }
      });
    }
    box.innerHTML = items
      .map((cat) => {
        const sym = categoryIconFor(cat.slug, cat.name);
        return (
          '<button type="button" class="cat-pill" data-cat="' +
          safe(cat.slug) +
          '" aria-pressed="' +
          String(activeCat === cat.slug) +
          '">' +
          (sym ? icon(sym) : '') +
          '<span>' +
          safe(cat.name) +
          '</span></button>'
        );
      })
      .join('');
    updateCategoryRail();
  }

  const discountLabel = (price, regular) => {
    if (regular <= price) return '';
    const pct = Math.round((100 * (regular - price)) / regular);
    return pct > 0 && pct < 100 ? 'تخفيض ' + pct + '٪' : 'تخفيض';
  };

  const cardPriceHtml = (p) => {
    const isRange = p.type === 'variable' && p.maxPrice > p.price;
    const onSale = p.regular > p.price;
    return (
      (isRange ? '<span class="price-from">تبدأ من</span>' : '') +
      (onSale ? '<del>' + money(p.regular) + '</del>' : '') +
      '<span class="price-now' +
      (onSale ? ' is-sale' : '') +
      '">' +
      money(p.price) +
      '</span>'
    );
  };

  const detailPriceHtml = (price, regular) => {
    const onSale = regular > price;
    return (
      '<span class="price-now' +
      (onSale ? ' is-sale' : '') +
      '">' +
      money(price) +
      '</span>' +
      (onSale ? ' <del>' + money(regular) + '</del>' : '')
    );
  };

  function cardHtml(p, index = 0) {
    const fav = favorites.has(p.id);
    const inCart = inCartQty(p.id);
    const disc = discountLabel(p.price, p.regular);
    let badgeHtml = '';
    if (!p.inStock) {
      badgeHtml = '<span class="badge out">نفدت الكمية</span>';
    } else if (disc) {
      badgeHtml = '<span class="badge discount">' + disc + '</span>';
    }

    let actionBtn = '';
    if (!p.inStock) {
      actionBtn =
        '<button type="button" class="add-round is-var" data-detail="' +
        p.id +
        '"><span>التفاصيل</span></button>';
    } else if (p.type === 'variable') {
      actionBtn =
        '<button type="button" class="add-round ' +
        (inCart ? 'is-in-cart' : 'is-var') +
        '" data-detail="' +
        p.id +
        '" aria-label="اختاري خيارات ' +
        safe(p.name) +
        '">' +
        icon(inCart ? 'check' : 'bag') +
        '<span>' +
        (inCart ? 'تم · ' + inCart : 'اختاري') +
        '</span></button>';
    } else {
      actionBtn =
        '<button type="button" class="add-round' +
        (inCart ? ' is-in-cart' : '') +
        '" data-add="' +
        p.id +
        '" aria-label="أضيفي ' +
        safe(p.name) +
        ' للسلة">' +
        icon(inCart ? 'check' : 'bag') +
        '<span>' +
        (inCart ? 'تم · ' + inCart : 'أضيفي') +
        '</span></button>';
    }

    return (
      '<article class="product-card"><button type="button" class="media" data-detail="' +
      p.id +
      '" aria-label="معاينة ' +
      safe(p.name) +
      '">' +
      badgeHtml +
      '<img src="' +
      safe(p.thumb || p.image) +
      '" alt="' +
      safe(p.name) +
      '" loading="' +
      (index < 4 ? 'eager' : 'lazy') +
      '" decoding="async" width="600" height="450"></button><button type="button" class="card-fav" data-fav="' +
      p.id +
      '" aria-pressed="' +
      fav +
      '" aria-label="' +
      (fav ? 'إزالة ' : 'حفظ ') +
      safe(p.name) +
      (fav ? ' من المفضلة' : ' في المفضلة') +
      '">' +
      icon('heart') +
      '</button><div class="card-bottom"><div class="card-info"><span class="card-meta">' +
      safe(p.category) +
      '</span><button class="card-title" data-detail="' +
      p.id +
      '" type="button"><span class="card-title-text">' +
      safe(p.name) +
      '</span></button></div><div class="card-foot"><div class="card-price">' +
      cardPriceHtml(p) +
      '</div>' +
      actionBtn +
      '</div></div></article>'
    );
  }

  function filteredLocalProducts() {
    let list = products.slice();
    if (activeCat !== 'all') {
      list = list.filter((p) => p.catSlug === activeCat || p.category === activeCat);
    }
    if (activeSort === 'sale') {
      list = list.filter((p) => p.regular > p.price || p.onSale);
    } else if (activeSort === 'asc') {
      list.sort((a, b) => a.price - b.price);
    } else if (activeSort === 'desc') {
      list.sort((a, b) => b.price - a.price);
    } else if (activeSort === 'newest') {
      list.sort((a, b) => b.id - a.id);
    }
    return list;
  }

  function renderGrid() {
    const list = serverPagedInitial ? products : filteredLocalProducts();
    const shownCount = list.length;
    const totalCount = serverPagedInitial ? totalMatches : products.length;
    $('#resultCount').textContent =
      shownCount === totalCount
        ? 'عرض ' + arCount(shownCount, 'product')
        : 'عرض ' + arCount(shownCount, 'product') + ' من أصل ' + totalCount;
    $('#productGrid').innerHTML = list.length
      ? list.map(cardHtml).join('')
      : '<div class="empty">' + icon('bag') + '<b>لا توجد منتجات مطابقة حاليًا</b><p>جرّبي اختيار قسم آخر أو عرض جميع المنتجات.</p></div>';
    $('#loadMoreWrap').hidden = !(currentPage < totalPages);
  }

  async function fetchServerCatalog({ page = 1, append = false } = {}) {
    const btn = $('#loadMore');
    if (append && btn) {
      btn.disabled = true;
      btn.textContent = 'جارٍ التحميل…';
    }
    try {
      const qs = new URLSearchParams({
        page: String(page),
        category: activeCat,
        sort: activeSort,
      });
      const res = await fetch(store.endpoints.catalog + '&' + qs.toString(), {
        cache: 'no-store',
        credentials: 'same-origin',
      });
      if (!res.ok) return;
      const data = await res.json();
      if (!data.ok || !Array.isArray(data.products)) return;
      registerProducts(data.products);
      products = append ? products.concat(data.products) : data.products;
      totalMatches = Number(data.total) || products.length;
      currentPage = Number(data.page) || page;
      totalPages = Number(data.pages) || 1;
      renderGrid();
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'عرض المزيد من المنتجات';
      }
    }
  }

  function applyFilter(catSlug, scroll = false) {
    activeCat = catSlug || 'all';
    renderFilters();
    $('#categoryPills .cat-pill[aria-pressed="true"]')?.scrollIntoView({
      behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
      inline: 'nearest',
      block: 'nearest',
    });
    if (serverPagedInitial) {
      fetchServerCatalog({ page: 1, append: false });
    } else {
      renderGrid();
    }
    if (scroll) jump('collection');
  }

  // Dialog helpers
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
      const el = e.target.closest('button, a');
      if (el && !el.closest('dialog')) lastTrigger = el;
    },
    true,
  );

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

  // Variation matching for variable products
  function matchedVariation(p) {
    if (!p || p.type !== 'variable' || !Array.isArray(p.variations)) return null;
    const keys = (p.attributes || []).map((a) => a.key);
    if (keys.some((k) => !selectedAttrs[k])) return null;
    return (
      p.variations.find((v) =>
        keys.every((k) => {
          const val = v.attributes?.[k] ?? '';
          return val === '' || val === selectedAttrs[k];
        }),
      ) || null
    );
  }

  function renderVariations(p) {
    const box = $('#detailVariations');
    if (p.type !== 'variable' || !p.attributes?.length) {
      box.hidden = true;
      box.innerHTML = '';
      return;
    }
    box.hidden = false;
    box.innerHTML = p.attributes
      .map(
        (attr) =>
          '<div class="var-group"><span class="var-label">' +
          safe(attr.label) +
          '</span><div class="var-pills">' +
          attr.options
            .map(
              (opt) =>
                '<button type="button" class="var-pill" data-attr-key="' +
                safe(attr.key) +
                '" data-attr-val="' +
                safe(opt.value) +
                '" aria-pressed="' +
                String(selectedAttrs[attr.key] === opt.value) +
                '">' +
                safe(opt.label) +
                '</button>',
            )
            .join('') +
          '</div></div>',
      )
      .join('');
  }

  function renderGalleryThumbs(p) {
    const box = $('#detailThumbs');
    const items = Array.isArray(p.gallery) ? p.gallery : [];
    if (items.length <= 1) {
      box.hidden = true;
      box.innerHTML = '';
      return;
    }
    box.hidden = false;
    box.innerHTML = items
      .map(
        (g, idx) =>
          '<button type="button" class="detail-thumb' +
          (idx === 0 ? ' is-active' : '') +
          '" data-thumb-src="' +
          safe(g.image) +
          '" aria-label="عرض الصورة ' +
          (idx + 1) +
          '"><img src="' +
          safe(g.thumb || g.image) +
          '" alt=""></button>',
      )
      .join('');
  }

  function detail(id) {
    const p = productById.get(id);
    if (!p) return;
    detailId = id;
    quantity = 1;
    selectedAttrs = {};

    // Pre-select first available variation cleanly for variable products
    if (p.type === 'variable' && p.variations?.length) {
      const first = p.variations.find((v) => v.inStock) || p.variations[0];
      (p.attributes || []).forEach((attr) => {
        const preset = first.attributes?.[attr.key];
        selectedAttrs[attr.key] = preset || attr.options?.[0]?.value || '';
      });
    }

    $('#detailImage').src = p.image;
    $('#detailImage').alt = p.name;
    $('#detailName').textContent = p.name;
    $('#detailCategory').textContent = p.category;
    $('#detailDesc').textContent = p.description || '';
    $('#detailDesc').hidden = !p.description;
    $('#detailFullLink').href = p.url || '#';

    const waBtn = $('#detailWa');
    if (store.whatsapp) {
      const msg = 'مرحباً، أود الاستفسار عن: ' + p.name + (p.url ? ' ' + p.url : '');
      waBtn.href = 'https://wa.me/' + encodeURIComponent(store.whatsapp) + '?text=' + encodeURIComponent(msg);
      waBtn.hidden = false;
    } else {
      waBtn.hidden = true;
    }

    renderGalleryThumbs(p);
    renderVariations(p);
    updateDetail();
    openDialog('productDialog');
  }

  // Shared parent-stock awareness across simple products & sibling variations
  function reservedInCart(stockId, productId, variationId) {
    const items = Array.isArray(cart.items) ? cart.items : [];
    return items.reduce((acc, it) => {
      if (stockId > 0) return Number(it.stockId) === stockId ? acc + (Number(it.qty) || 0) : acc;
      if (variationId > 0) return Number(it.variationId) === variationId ? acc + (Number(it.qty) || 0) : acc;
      return Number(it.productId) === productId ? acc + (Number(it.qty) || 0) : acc;
    }, 0);
  }

  function remainingStock(p, variation) {
    const target = variation || p;
    const rawMax = Number(target?.max) || 0;
    if (rawMax <= 0) return 0;
    const stockId = Number(target?.stockId) || 0;
    const reserved = reservedInCart(stockId, p.id, variation ? variation.id : 0);
    return Math.max(0, rawMax - reserved);
  }

  function cartItemCanInc(item) {
    const max = Number(item.max) || 0;
    if (max <= 0) return true;
    const stockId = Number(item.stockId) || 0;
    if (stockId > 0) {
      const totalUsed = reservedInCart(stockId, item.productId, item.variationId);
      return totalUsed < max;
    }
    return (Number(item.qty) || 0) < max;
  }

  function updateDetail() {
    const p = productById.get(detailId);
    if (!p) return;

    const isVar = p.type === 'variable';
    const variation = isVar ? matchedVariation(p) : null;
    const price = variation ? variation.price : p.price;
    const regular = variation ? variation.regular : p.regular;
    const rawMax = isVar ? (variation ? variation.max : 0) : p.max;
    const inStock = isVar ? Boolean(variation && variation.inStock) : p.inStock;
    const available = inStock ? remainingStock(p, variation) : 0;
    const stockQty = variation ? variation.stockQty : p.stockQty;

    if (variation?.image) {
      $('#detailImage').src = variation.image;
    }

    $('#detailPrice').innerHTML = detailPriceHtml(price, regular);
    const disc = discountLabel(price, regular);
    $('#detailTag').textContent = disc;
    $('#detailTag').hidden = !disc;

    const stockEl = $('#detailStock');
    stockEl.className = 'stock-pill';
    if (!inStock) {
      stockEl.textContent = isVar && !variation ? 'اختاري الخيار المناسب' : 'نفدت الكمية';
      stockEl.classList.add('is-out');
    } else if (available <= 0) {
      stockEl.textContent = 'كل الكمية المتاحة في سلتكِ';
      stockEl.classList.add('is-low');
    } else if (typeof stockQty === 'number' && available > 0 && available <= 3) {
      stockEl.textContent = 'متبقي ' + arCount(available, 'piece') + ' فقط';
      stockEl.classList.add('is-low');
    } else {
      stockEl.textContent = 'متوفر وجاهز للشحن';
    }

    const addBtn = $('#detailAdd');
    const addLabel = addBtn.querySelector('span');

    if (!inStock || rawMax <= 0 || available <= 0) {
      quantity = 0;
      $('#qtyValue').textContent = '0';
      $('#qtyMinus').disabled = true;
      $('#qtyPlus').disabled = true;
      addBtn.disabled = true;
      if (addLabel) {
        addLabel.textContent =
          isVar && !variation ? 'اختاري الخيارات' : inStock && available <= 0 ? 'الكمية كاملة في السلة' : 'نفدت الكمية';
      }
      $('#detailTotal').textContent = money(0);
      $('#detailLimit').textContent = inStock && available <= 0 ? 'كل الكمية المتاحة في سلتكِ.' : '';
    } else {
      quantity = Math.max(1, Math.min(available, quantity || 1));
      $('#qtyValue').textContent = String(quantity);
      $('#qtyMinus').disabled = quantity <= 1;
      $('#qtyPlus').disabled = quantity >= available;
      addBtn.disabled = false;
      if (addLabel) addLabel.textContent = 'أضيفي للسلة';
      $('#detailTotal').textContent = money(price * quantity);
      $('#detailLimit').textContent =
        available <= 5 && quantity === available ? 'الحد المتاح حاليًا هو ' + arCount(available, 'piece') + '.' : '';
    }

    const fav = favorites.has(detailId);
    $('#detailFav').setAttribute('aria-pressed', String(fav));
    $('#detailFav').setAttribute('aria-label', fav ? 'إزالة من المفضلة' : 'حفظ في المفضلة');
  }

  // Real WooCommerce Cart mutations
  async function addToCart(productId, qty = 1, variationId = 0, variationAttrs = null, triggerBtn = null) {
    if (busy) return false;
    busy = true;
    if (triggerBtn) triggerBtn.setAttribute('aria-busy', 'true');
    try {
      const payload = {
        product_id: String(productId),
        quantity: String(qty),
      };
      if (variationId > 0) payload.variation_id = String(variationId);
      if (variationAttrs && Object.keys(variationAttrs).length) {
        payload.variation = JSON.stringify(variationAttrs);
      }
      const { data } = await postAction(store.endpoints.add, payload);
      if (data.cart) {
        cart = data.cart;
        updateCounts();
        renderCart();
        renderGrid();
      }
      if (!data.ok) {
        toast(data.message || 'تعذّرت إضافة القطعة إلى السلة.', false);
        return false;
      }
      toast('أُضيفت القطعة إلى سلتكِ', true);
      return true;
    } catch {
      toast('تعذّر الاتصال بالمتجر. حاولي مجددًا.', false);
      return false;
    } finally {
      busy = false;
      if (triggerBtn) triggerBtn.removeAttribute('aria-busy');
    }
  }

  function showCartMessage(msg, isOk = false) {
    const el = $('#cartMsg');
    el.textContent = msg;
    el.className = isOk ? 'is-ok' : '';
    el.hidden = !msg;
  }

  async function updateCartItem(key, nextQty) {
    if (busy) return;
    busy = true;
    showCartMessage('');
    try {
      const { data } = await postAction(store.endpoints.update, { key, quantity: String(nextQty) });
      if (data.cart) {
        cart = data.cart;
        updateCounts();
        renderCart();
        renderGrid();
      }
      if (!data.ok && data.message) {
        showCartMessage(data.message, false);
      }
    } catch {
      showCartMessage('تعذّر تحديث السلة حاليًا.', false);
    } finally {
      busy = false;
    }
  }

  async function handleCoupon(mode, code) {
    if (busy || !code) return;
    busy = true;
    showCartMessage('');
    const btn = $('#couponApply');
    if (btn) btn.disabled = true;
    try {
      const { data } = await postAction(store.endpoints.coupon, { mode, code });
      if (data.cart) {
        cart = data.cart;
        updateCounts();
        renderCart();
      }
      showCartMessage(data.message || '', Boolean(data.ok));
      if (data.ok && mode === 'apply') $('#couponInput').value = '';
    } catch {
      showCartMessage('تعذّر التحقق من كود الخصم.', false);
    } finally {
      busy = false;
      if (btn) btn.disabled = false;
    }
  }

  function renderCart() {
    const items = Array.isArray(cart.items) ? cart.items : [];
    const box = $('#cartItems');

    // Free shipping progress bar
    const shipBar = $('#shipBar');
    const goal = Number(cart.freeShippingGoal) || 0;
    const left = Number(cart.freeShippingLeft) || 0;
    if (goal > 0 && items.length > 0) {
      shipBar.hidden = false;
      const pct = Math.min(100, Math.round(((goal - left) / goal) * 100));
      $('#shipFill').style.width = pct + '%';
      if (left <= 0) {
        shipBar.classList.add('is-free');
        $('#shipText').textContent = 'تهانينا! حصلتِ على شحن مجاني لطلبكِ.';
      } else {
        shipBar.classList.remove('is-free');
        $('#shipText').textContent = 'أضيفي ' + money(left) + ' إضافية للحصول على شحن مجاني.';
      }
    } else {
      shipBar.hidden = true;
    }

    if (!items.length) {
      box.innerHTML =
        '<div class="empty">' +
        icon('bag') +
        '<b>سلتكِ فارغة</b><p>اكتشفي القطع التي تناسبكِ وأضيفي ما يعجبكِ.</p><button class="dark-button" type="button" data-shop>استكشفي المجموعة</button></div>';
    } else {
      box.innerHTML = items
        .map(
          (item) =>
            '<article class="line-item"><img src="' +
            safe(item.thumb) +
            '" alt=""><div><h3>' +
            safe(item.name) +
            '</h3>' +
            (item.meta ? '<span class="line-meta">' + safe(item.meta) + '</span>' : '') +
            '<span class="unit">' +
            money(item.unitPrice) +
            ' للقطعة</span><span class="line-price">' +
            money(item.lineTotal) +
            '</span><div class="stepper"><button type="button" data-cart-dec="' +
            safe(item.key) +
            '" data-qty="' +
            item.qty +
            '" aria-label="إنقاص كمية ' +
            safe(item.name) +
            '">' +
            icon('minus') +
            '</button><output aria-label="الكمية">' +
            item.qty +
            '</output><button type="button" data-cart-inc="' +
            safe(item.key) +
            '" data-qty="' +
            item.qty +
            '" ' +
            (!cartItemCanInc(item) ? 'disabled' : '') +
            ' aria-label="زيادة كمية ' +
            safe(item.name) +
            '">' +
            icon('plus') +
            '</button></div></div><button type="button" class="remove" data-cart-remove="' +
            safe(item.key) +
            '" aria-label="إزالة ' +
            safe(item.name) +
            '">' +
            icon('close') +
            '</button></article>',
        )
        .join('');
    }

    $('#cartFooter').hidden = !items.length;
    $('#couponForm').hidden = !store.couponsOn || !items.length;

    const coupons = Array.isArray(cart.coupons) ? cart.coupons : [];
    const tagsEl = $('#couponTags');
    if (coupons.length) {
      tagsEl.hidden = false;
      tagsEl.innerHTML = coupons
        .map(
          (c) =>
            '<span class="coupon-tag">' +
            safe(c.code) +
            (c.amount > 0 ? ' (-' + money(c.amount) + ')' : '') +
            ' <button type="button" data-remove-coupon="' +
            safe(c.code) +
            '" aria-label="إزالة الكوبون ' +
            safe(c.code) +
            '">×</button></span>',
        )
        .join('');
    } else {
      tagsEl.hidden = true;
      tagsEl.innerHTML = '';
    }

    const subAmt = Number(cart.subtotal) || 0;
    const shipAmt = Number(cart.shipping) || 0;
    const hasShip = Boolean(cart.hasShipping);
    const discAmt = Number(cart.discount) || 0;
    const showBreakdown = shipAmt > 0 || hasShip || discAmt > 0;

    const subRow = $('#cartSubtotalRow');
    if (subRow) {
      subRow.hidden = !showBreakdown;
      $('#cartSubtotal').textContent = money(subAmt);
    }

    const shipRow = $('#cartShippingRow');
    if (shipRow) {
      shipRow.hidden = !(shipAmt > 0 || hasShip);
      shipRow.classList.toggle('is-free', hasShip && shipAmt === 0);
      $('#cartShipping').textContent = shipAmt > 0 ? money(shipAmt) : 'مجاني';
    }

    $('#cartDiscountRow').hidden = discAmt <= 0;
    $('#cartDiscount').textContent = '-' + money(discAmt);
    $('#cartTotal').textContent = money(cart.total || 0);

    const taxEl = $('#cartTaxNote');
    taxEl.textContent = store.taxNote || '';
    taxEl.hidden = !store.taxNote;

    // Express WhatsApp Cart Checkout Button
    const waCartBtn = $('#cartWaBtn');
    if (waCartBtn) {
      if (store.whatsapp && items.length > 0) {
        const lines = [
          'مرحباً، أرغب بالطلب من ' + (store.name || 'المتجر') + ':',
          '',
          ...items.map(
            (it) =>
              '• ' +
              it.name +
              (it.meta ? ' (' + it.meta + ')' : '') +
              ' × ' +
              it.qty +
              ' — ' +
              money(it.lineTotal),
          ),
          '',
        ];
        if (discAmt > 0) lines.push('الخصم: -' + money(discAmt));
        if (shipAmt > 0) lines.push('الشحن: ' + money(shipAmt));
        lines.push('الإجمالي: ' + money(cart.total || 0));
        waCartBtn.href =
          'https://wa.me/' + encodeURIComponent(store.whatsapp) + '?text=' + encodeURIComponent(lines.join('\n'));
        waCartBtn.hidden = false;
      } else {
        waCartBtn.hidden = true;
      }
    }
  }

  // Favorites
  function toggleFavorite(id) {
    if (!productById.has(id)) return;
    const existed = favorites.has(id);
    existed ? favorites.delete(id) : favorites.add(id);
    saveFavs();
    updateCounts();
    $$('[data-fav="' + id + '"]').forEach((b) => {
      const active = favorites.has(id);
      b.setAttribute('aria-pressed', String(active));
      b.setAttribute(
        'aria-label',
        (active ? 'إزالة ' : 'حفظ ') + productById.get(id).name + (active ? ' من المفضلة' : ' في المفضلة'),
      );
    });
    if (detailId === id) updateDetail();
    renderFavorites();
    toast(existed ? 'أُزيلت من المفضلة' : 'حُفظت في المفضلة', false);
  }

  function renderFavorites() {
    const box = $('#favItems');
    const ids = [...favorites].filter((id) => productById.has(id));
    box.innerHTML = ids.length
      ? ids
          .map((id) => {
            const p = productById.get(id);
            const isVar = p.type === 'variable';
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
              '">إزالة</button></div><button type="button" ' +
              (isVar ? 'data-detail="' + id + '"' : 'data-add="' + id + '"') +
              ' class="add-round" aria-label="' +
              (isVar ? 'اختاري ' : 'إضافة ') +
              safe(p.name) +
              '">' +
              icon('plus') +
              '</button></article>'
            );
          })
          .join('')
      : '<div class="empty">' +
        icon('heart') +
        '<b>مكان قطعكِ المفضلة</b><p>احفظي أي قطعة تريدين الرجوع إليها لاحقًا.</p><button class="dark-button" data-shop type="button">اكتشفي القطع</button></div>';
  }

  // Search (instant local + server search fallback when catalog is paged)
  function renderSearchList(list) {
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
      : '<p class="empty">لا توجد نتائج مطابقة لكلمة البحث.</p>';
  }

  function handleSearchInput() {
    const raw = $('#searchInput').value.trim();
    const q = normalize(raw);
    const local = [...productById.values()].filter(
      (p) => !q || normalize(p.name + ' ' + p.category + ' ' + p.description).includes(q),
    );
    renderSearchList(local);

    if (serverPagedInitial && raw.length >= 2) {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(async () => {
        try {
          const res = await fetch(
            store.endpoints.catalog + '&search=' + encodeURIComponent(raw) + '&page=1',
            { cache: 'no-store', credentials: 'same-origin' },
          );
          if (!res.ok) return;
          const data = await res.json();
          if (data.ok && Array.isArray(data.products)) {
            registerProducts(data.products);
            renderSearchList(data.products);
          }
        } catch {}
      }, 280);
    }
  }

  // Event delegation
  document.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    const d = b.dataset;
    if (d.jump) {
      jump(d.jump);
      return;
    }
    if (d.cat) {
      applyFilter(d.cat);
      return;
    }
    if (d.detail) {
      detail(Number(d.detail));
      return;
    }
    if (d.add) {
      if (currentDialog?.id === 'favDialog') closeDialog('favDialog');
      addToCart(Number(d.add), 1, 0, null, b);
      return;
    }
    if (d.fav) {
      toggleFavorite(Number(d.fav));
      return;
    }
    if (d.attrKey) {
      selectedAttrs[d.attrKey] = d.attrVal;
      const p = productById.get(detailId);
      if (p) {
        renderVariations(p);
        updateDetail();
      }
      return;
    }
    if (d.thumbSrc) {
      $('#detailImage').src = d.thumbSrc;
      $$('#detailThumbs .detail-thumb').forEach((t) => t.classList.toggle('is-active', t === b));
      return;
    }
    if (d.cartInc) {
      updateCartItem(d.cartInc, Number(d.qty) + 1);
      return;
    }
    if (d.cartDec) {
      updateCartItem(d.cartDec, Math.max(0, Number(d.qty) - 1));
      return;
    }
    if (d.cartRemove) {
      updateCartItem(d.cartRemove, 0);
      return;
    }
    if (d.removeCoupon) {
      handleCoupon('remove', d.removeCoupon);
      return;
    }
    if (d.close) {
      closeDialog(d.close);
      return;
    }
    if ('shop' in d) {
      if (currentDialog) closeDialog(currentDialog.id);
      applyFilter('all', true);
    }
  });

  $('#heroDetail')?.addEventListener('click', () => {
    const first = products[0];
    if (first) detail(first.id);
  });
  $('#qtyMinus')?.addEventListener('click', () => {
    quantity = Math.max(1, quantity - 1);
    updateDetail();
  });
  $('#qtyPlus')?.addEventListener('click', () => {
    const p = productById.get(detailId);
    const v = p?.type === 'variable' ? matchedVariation(p) : null;
    const avail = p ? remainingStock(p, v) : 1;
    quantity = Math.min(Math.max(1, avail), quantity + 1);
    updateDetail();
  });
  $('#detailAdd')?.addEventListener('click', async () => {
    const p = productById.get(detailId);
    if (!p || quantity < 1) return;
    const isVar = p.type === 'variable';
    const v = isVar ? matchedVariation(p) : null;
    if (isVar && !v) {
      toast('يرجى اختيار الخيارات المطلوبة أولًا.', false);
      return;
    }
    const ok = await addToCart(p.id, quantity, v ? v.id : 0, isVar ? selectedAttrs : null, $('#detailAdd'));
    if (ok) closeDialog('productDialog');
  });
  $('#detailFav')?.addEventListener('click', () => {
    if (detailId) toggleFavorite(detailId);
  });
  $('#cartOpen')?.addEventListener('click', () => {
    showCartMessage('');
    renderCart();
    openDialog('cartDialog');
  });
  $('#favOpen')?.addEventListener('click', () => {
    renderFavorites();
    openDialog('favDialog');
  });
  $('#searchOpen')?.addEventListener('click', () => {
    $('#searchInput').value = '';
    handleSearchInput();
    openDialog('searchDialog');
  });
  $('#searchInput')?.addEventListener('input', handleSearchInput);
  $('#sort')?.addEventListener('change', (e) => {
    activeSort = e.target.value;
    if (serverPagedInitial) fetchServerCatalog({ page: 1, append: false });
    else renderGrid();
  });
  $('#loadMore')?.addEventListener('click', () => {
    if (currentPage < totalPages) fetchServerCatalog({ page: currentPage + 1, append: true });
  });
  $('#couponForm')?.addEventListener('submit', (e) => {
    e.preventDefault();
    handleCoupon('apply', $('#couponInput').value.trim());
  });
  $('#toastCart')?.addEventListener('click', () => {
    $('#toast').hidden = true;
    showCartMessage('');
    renderCart();
    openDialog('cartDialog');
  });
  $('#toastClose')?.addEventListener('click', () => {
    $('#toast').hidden = true;
  });
  const annBar = $('#annBar');
  if (annBar) {
    const annKey = (store.scope || 'atheela:store') + ':ann_closed';
    try {
      if (sessionStorage.getItem(annKey) === '1') annBar.hidden = true;
    } catch {}
    $('#annClose')?.addEventListener('click', () => {
      annBar.hidden = true;
      try {
        sessionStorage.setItem(annKey, '1');
      } catch {}
    });
  }

  // Deep-linking to any product via #piece-ID (local cache + live AJAX fallback for paginated catalogs)
  async function openLinkedProduct() {
    const m = /^#piece-(\d+)$/.exec(location.hash);
    if (!m) return;
    const id = Number(m[1]);
    if (!id) return;
    if (productById.has(id)) {
      detail(id);
      return;
    }
    try {
      const res = await fetch(store.endpoints.catalog + '&product_id=' + encodeURIComponent(String(id)), {
        cache: 'no-store',
        credentials: 'same-origin',
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data.ok && data.product) {
        registerProducts([data.product]);
        detail(data.product.id);
      }
    } catch {}
  }
  $('#productDialog')?.addEventListener('close', () => {
    if (/^#piece-\d+$/.test(location.hash)) {
      history.replaceState(null, '', location.pathname + location.search);
    }
  });
  window.addEventListener('hashchange', openLinkedProduct);

  // Initial paint + live cart bootstrap (cache-safe)
  renderFilters();
  renderGrid();
  renderFavorites();
  renderCart();
  updateCounts();
  fetchCartBootstrap().finally(openLinkedProduct);
})();
