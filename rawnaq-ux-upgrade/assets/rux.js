/* ==========================================================================
   Rawnaq UX Upgrade (v1.0.0) — Frontend Interactions, Accessibility & Polish
   ========================================================================== */
(function () {
  'use strict';

  var cfg = window.RUX || { polish: 1 };

  function normUrl(href) {
    if (!href) return '';
    try {
      var u = new URL(href, window.location.origin);
      return (u.origin + u.pathname.replace(/\/+$/, '') + u.search).toLowerCase();
    } catch (e) {
      return String(href).replace(/\/+$/, '').toLowerCase();
    }
  }

  function arabicPieces(n) {
    n = parseInt(n, 10);
    if (isNaN(n)) return '';
    if (n === 0) return '0 قطع';
    if (n === 1) return 'قطعة واحدة';
    if (n === 2) return 'قطعتين';
    if (n >= 3 && n <= 10) return n + ' قطع';
    return n + ' قطعة';
  }

  /* ----------------------------------------------------------------------
     1. Rotating Announcement Bar
     ---------------------------------------------------------------------- */
  function initAnnounce() {
    var bar = document.querySelector('[data-rux-announce]');
    if (!bar) return;
    try {
      if (window.sessionStorage && sessionStorage.getItem('rux_ann_closed') === '1') {
        return;
      }
    } catch (e) {}
    bar.hidden = false;

    var closeBtn = bar.querySelector('[data-rux-announce-close]');
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        bar.hidden = true;
        try {
          if (window.sessionStorage) sessionStorage.setItem('rux_ann_closed', '1');
        } catch (e) {}
      });
    }

    var items = bar.querySelectorAll('.rux-announce-item');
    if (items.length < 2) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return;
    }

    var idx = 0;
    var paused = false;
    bar.addEventListener('mouseenter', function () { paused = true; });
    bar.addEventListener('mouseleave', function () { paused = false; });
    bar.addEventListener('focusin', function () { paused = true; });
    bar.addEventListener('focusout', function () { paused = false; });

    window.setInterval(function () {
      if (paused || bar.hidden) return;
      items[idx].classList.remove('is-active');
      items[idx].setAttribute('aria-hidden', 'true');
      idx = (idx + 1) % items.length;
      items[idx].classList.add('is-active');
      items[idx].removeAttribute('aria-hidden');
    }, 4500);
  }

  /* ----------------------------------------------------------------------
     2. Footer & Menu Drawer Deduplication + Policy/Contact/Trust Injection
     ---------------------------------------------------------------------- */
  function dedupeNavLinks(container) {
    if (!container) return;
    var seenUrl = Object.create(null);
    var seenText = Object.create(null);
    var links = container.querySelectorAll('a[href]');
    for (var i = 0; i < links.length; i++) {
      var a = links[i];
      var key = normUrl(a.getAttribute('href'));
      var txt = (a.textContent || '').trim();
      if ((key && seenUrl[key]) || (txt === 'سياسة الخصوصية' && seenText[txt])) {
        a.remove();
      } else {
        if (key) seenUrl[key] = true;
        if (txt) seenText[txt] = true;
      }
    }
  }

  function initFooterAndMenu() {
    var footerNavs = document.querySelectorAll('.snr-footer-links, footer nav, .snr-menu-policies');
    for (var i = 0; i < footerNavs.length; i++) {
      dedupeNavLinks(footerNavs[i]);
    }

    var tpl = document.getElementById('rux-footer-tpl');
    if (!tpl || !tpl.content) return;

    var frag = tpl.content.cloneNode(true);
    var extraLinks = frag.querySelector('[data-rux-slot="links"]');
    var contactSlot = frag.querySelector('[data-rux-slot="contact"]');
    var trustSlot = frag.querySelector('[data-rux-slot="trust"]');

    var footerInner = document.querySelector('.snr-footer-inner') ||
      document.querySelector('.snr-footer-band') ||
      document.querySelector('footer[role="contentinfo"]');
    var footerLinks = document.querySelector('.snr-footer-links') ||
      (footerInner && footerInner.querySelector('nav'));

    if (extraLinks && footerLinks) {
      var anchors = Array.prototype.slice.call(extraLinks.querySelectorAll('a'));
      anchors.forEach(function (a) {
        var menuPolicies = document.querySelector('.snr-menu-policies');
        if (menuPolicies) {
          menuPolicies.appendChild(a.cloneNode(true));
        }
        footerLinks.appendChild(a);
      });
      dedupeNavLinks(footerLinks);
      dedupeNavLinks(document.querySelector('.snr-menu-policies'));
    }

    if (footerInner) {
      if (contactSlot && contactSlot.children.length > 0) {
        var existingSupport = footerInner.querySelector('.snr-footer-support');
        if (!existingSupport) {
          footerInner.appendChild(contactSlot);
        } else {
          var socials = contactSlot.querySelector('.rux-footer-social');
          if (socials) existingSupport.appendChild(socials);
        }
      }
      if (trustSlot && trustSlot.children.length > 0) {
        footerInner.appendChild(trustSlot);
      }
    }

    // Re-dedupe if Rawnaq-Flow appends #rn-flow-policy asynchronously after DOMContentLoaded
    if (footerLinks && typeof MutationObserver !== 'undefined') {
      var footerObs = new MutationObserver(function () {
        dedupeNavLinks(footerLinks);
      });
      footerObs.observe(footerLinks, { childList: true });
    }
    window.addEventListener('load', function () {
      var navs = document.querySelectorAll('.snr-footer-links, footer nav, .snr-menu-policies');
      for (var n = 0; n < navs.length; n++) dedupeNavLinks(navs[n]);
    });
    setTimeout(function () {
      if (footerLinks) dedupeNavLinks(footerLinks);
    }, 250);
  }

  /* ----------------------------------------------------------------------
     3. Ring Size Selector + Interactive Size Calculator Bridge
     ---------------------------------------------------------------------- */
  function initRingSize() {
    var box = document.querySelector('[data-rux-size]');
    // Fix cross-sell button text for sized products whose URL points to PDP instead of ?add-to-cart=
    var lookBtns = document.querySelectorAll('.rn-complete-look .rn-look-btn[href]');
    for (var b = 0; b < lookBtns.length; b++) {
      var href = lookBtns[b].getAttribute('href') || '';
      if (href.indexOf('add-to-cart=') === -1 && (lookBtns[b].textContent || '').indexOf('أضيفي') !== -1) {
        lookBtns[b].textContent = 'اختاري المقاس';
      }
    }

    if (!box) return;

    var radios = box.querySelectorAll('input.rux-size-input');
    var currentOut = box.querySelector('[data-rux-size-current]');
    var hint = box.querySelector('[data-rux-size-hint]');
    var defaultHint = hint ? hint.textContent : '';

    function syncSelected() {
      var val = '';
      for (var i = 0; i < radios.length; i++) {
        if (radios[i].checked) { val = radios[i].value; break; }
      }
      if (currentOut) {
        currentOut.textContent = val ? ('مقاس ' + val) : '';
      }
      if (val) {
        box.classList.remove('is-invalid');
        if (hint && defaultHint) hint.textContent = defaultHint;
      }
      return val;
    }

    for (var i = 0; i < radios.length; i++) {
      radios[i].addEventListener('change', syncSelected);
    }
    syncSelected();

    var form = box.closest('form.cart');
    if (form) {
      form.addEventListener('submit', function (e) {
        if (!syncSelected()) {
          e.preventDefault();
          box.classList.add('is-invalid');
          if (hint) hint.textContent = 'يرجى اختيار المقاس قبل الإضافة إلى السلة.';
          box.scrollIntoView({ behavior: 'smooth', block: 'center' });
          if (radios[0]) radios[0].focus();
        }
      });
    }

    // Bridge with Rawnaq Interactive Size Guide (#rn-size-dialog)
    var dlg = document.getElementById('rn-size-dialog');
    var applyBtn = document.getElementById('rn-apply-size');
    var recPrimary = document.getElementById('rn-rec-primary');
    if (!dlg || !applyBtn || !recPrimary) return;

    function findMatchingRadio(code) {
      if (!code) return null;
      var target = String(code).trim().toUpperCase();
      for (var j = 0; j < radios.length; j++) {
        if (String(radios[j].value).trim().toUpperCase() === target) {
          return radios[j];
        }
      }
      return null;
    }

    function detectRecCode() {
      var activeRow = dlg.querySelector('#rn-size-tbody tr.is-rec');
      if (activeRow && activeRow.getAttribute('data-k')) {
        return activeRow.getAttribute('data-k');
      }
      var txt = (recPrimary.textContent || '').trim();
      var m = txt.match(/([0-9]+(?:\.[0-9]+)?|XS|S|M|L|XL)/i);
      return m ? m[1] : '';
    }

    function syncDialogApply() {
      var radio = findMatchingRadio(detectRecCode());
      if (radio) {
        applyBtn.hidden = false;
        applyBtn.textContent = 'اعتماد مقاس ' + radio.value + ' في الطلب';
      }
    }

    var obs = new MutationObserver(syncDialogApply);
    obs.observe(recPrimary, { childList: true, characterData: true, subtree: true });
    var trig = document.getElementById('rn-open-size-guide');
    if (trig) trig.addEventListener('click', function () { setTimeout(syncDialogApply, 30); });

    applyBtn.addEventListener('click', function () {
      var radio = findMatchingRadio(detectRecCode());
      if (!radio) return;
      radio.checked = true;
      radio.dispatchEvent(new Event('change', { bubbles: true }));
      if (typeof dlg.close === 'function') dlg.close();
    });
  }

  /* ----------------------------------------------------------------------
     4. Cart Page Gift Wrap & Hide-Price Sync
     ---------------------------------------------------------------------- */
  function initCartGift() {
    document.addEventListener('change', function (e) {
      var box = e.target && e.target.closest && e.target.closest('[data-rux-gift-box]');
      if (!box) return;
      if (e.target.matches('[data-rux-gift-wrap], [data-rux-hide-price]')) {
        saveCartGift(box, e.target.matches('[data-rux-gift-wrap]'));
      }
    });

    var noteTimer = null;
    document.addEventListener('input', function (e) {
      if (!e.target || !e.target.matches || !e.target.matches('[data-rux-gift-note]')) return;
      var box = e.target.closest('[data-rux-gift-box]');
      if (!box) return;
      clearTimeout(noteTimer);
      noteTimer = setTimeout(function () { saveCartGift(box, false); }, 550);
    });
  }

  function saveCartGift(box, refreshTotals) {
    var wrapCb = box.querySelector('[data-rux-gift-wrap]');
    var hideCb = box.querySelector('[data-rux-hide-price]');
    var noteIn = box.querySelector('[data-rux-gift-note]');
    var extra = box.querySelector('[data-rux-gift-extra]');
    var wrapped = !!(wrapCb && wrapCb.checked);
    if (extra) extra.hidden = !wrapped;

    var url = box.getAttribute('data-ajax');
    var nonce = box.getAttribute('data-nonce');
    if (!url || !nonce) return;

    var body = new URLSearchParams();
    body.set('nonce', nonce);
    if (wrapped) body.set('gift_wrap', '1');
    if (hideCb && hideCb.checked) body.set('hide_price', '1');
    if (noteIn) body.set('gift_note', noteIn.value || '');

    fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function () {
      if (!refreshTotals) return;
      if (window.jQuery) {
        window.jQuery(document.body).trigger('wc_update_cart');
      } else {
        window.location.reload();
      }
    }).catch(function () {});
  }

  /* ----------------------------------------------------------------------
     5. Mobile Sticky Buy Bar Collision Guard (v2.x + v3.x / Rawnaq-Flow)
     ---------------------------------------------------------------------- */
  function initStickyGuard() {
    var bars = document.querySelectorAll('.snr-sticky-buy, #sf-sticky-atc, .sf-sticky-atc, .snr-sticky-atc');
    if (!bars.length) return;

    function isBarVisible(el) {
      if (!el || el.hidden) return false;
      var st = window.getComputedStyle(el);
      if (st.display === 'none' || st.visibility === 'hidden' || parseFloat(st.opacity) < 0.05) {
        return false;
      }
      if (st.position !== 'fixed') return false;
      var rect = el.getBoundingClientRect();
      return rect.height > 20 && rect.bottom > window.innerHeight - 30;
    }

    function sync() {
      var anyOpen = false;
      for (var i = 0; i < bars.length; i++) {
        if (isBarVisible(bars[i])) { anyOpen = true; break; }
      }
      document.body.classList.toggle('rux-sticky-atc-open', anyOpen);
    }

    sync();
    window.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('resize', sync, { passive: true });
    setTimeout(sync, 200);
    setTimeout(sync, 700);

    if (typeof MutationObserver !== 'undefined') {
      var mo = new MutationObserver(sync);
      mo.observe(document.body, { attributes: true, attributeFilter: ['class'] });
      for (var i = 0; i < bars.length; i++) {
        mo.observe(bars[i], { attributes: true, attributeFilter: ['class', 'aria-hidden', 'style'] });
      }
    }
  }

  /* ----------------------------------------------------------------------
     6. Accessibility, Arabic Pluralization, Terms Fix & Copy Polish
     ---------------------------------------------------------------------- */
  function runPolish() {
    if (!cfg.polish) return;

    // Fix #24a: Populate category thumbnail alt attributes from visible category title
    var cats = document.querySelectorAll('.snr-category');
    for (var i = 0; i < cats.length; i++) {
      var img = cats[i].querySelector('img');
      var label = cats[i].querySelector('span');
      if (img && (!img.getAttribute('alt') || img.getAttribute('alt') === '') && label) {
        var name = (label.textContent || '').trim();
        if (name) img.setAttribute('alt', 'قسم ' + name);
      }
    }

    // Fix #24b: Neutralize empty <img src=""> placeholders so AT/audits don't flag broken images
    var imgs = document.querySelectorAll('img');
    for (var j = 0; j < imgs.length; j++) {
      var rawSrc = imgs[j].getAttribute('src');
      if (rawSrc === '' || rawSrc === null) {
        if (!imgs[j].getAttribute('data-src') && !imgs[j].getAttribute('srcset')) {
          imgs[j].setAttribute('alt', '');
          imgs[j].setAttribute('aria-hidden', 'true');
          imgs[j].hidden = true;
        }
      }
    }

    // Fix #28a: Feminine voice on coupon placeholders
    var coupons = document.querySelectorAll('input[name="coupon_code"], #snr18-coupon, #coupon_code');
    for (var k = 0; k < coupons.length; k++) {
      var ph = (coupons[k].getAttribute('placeholder') || '').trim();
      if (ph === 'رمز الخصم' || ph.indexOf('أدخل') !== -1 || ph.indexOf('الكوبون') !== -1 || ph.indexOf('القسيمة') !== -1 || ph.toLowerCase() === 'coupon code') {
        coupons[k].setAttribute('placeholder', 'أدخلي رمز الخصم');
      }
    }

    // Fix #28b: Arabic numeral pluralization ("8 قطعة" -> "8 قطع") in result summaries & aria-labels
    var summaries = document.querySelectorAll('[data-snr-page-summary], .snr-page-summary, .woocommerce-result-count');
    for (var s = 0; s < summaries.length; s++) {
      var el = summaries[s];
      var html = el.innerHTML;
      var updated = html.replace(/(<bdi>\s*(\d+)\s*<\/bdi>|(\d+))\s*قطعة(?!\s*واحدة)/g, function (full, numPart, bdiNum, rawNum) {
        var n = parseInt(bdiNum || rawNum, 10);
        if (n >= 3 && n <= 10) {
          return numPart + ' قطع';
        }
        return full;
      });
      if (updated !== html) el.innerHTML = updated;
    }

    var badgeLinks = document.querySelectorAll('.snr-cart-link[aria-label], .snr-favorites-open[aria-label]');
    for (var a = 0; a < badgeLinks.length; a++) {
      var al = badgeLinks[a].getAttribute('aria-label') || '';
      var fixedAl = al.replace(/(\d+)\s*قطعة/, function (_, d) {
        return arabicPieces(parseInt(d, 10));
      });
      if (fixedAl !== al) badgeLinks[a].setAttribute('aria-label', fixedAl);
    }

    // Fix #29: Hide our category quick-filter bar if another quick-filter widget already exists
    var ourQf = document.querySelector('[data-rux-quick-filters]');
    if (ourQf) {
      var allQf = document.querySelectorAll('[aria-label*="اختصار التصفية"]');
      if (allQf.length > 1) ourQf.hidden = true;
    }

    // Fix Checkout Terms checkbox: bind <abbr class="required">*</abbr> to the last word so it never wraps alone
    var termsLabels = document.querySelectorAll('.woocommerce-terms-and-conditions-wrapper label.woocommerce-form__label-for-checkbox');
    for (var t = 0; t < termsLabels.length; t++) {
      var span = termsLabels[t].querySelector('.woocommerce-terms-and-conditions-checkbox-text');
      var req = termsLabels[t].querySelector(':scope > abbr.required, :scope > .required');
      if (span && req) {
        var wrap = document.createElement('span');
        wrap.className = 'rux-nowrap';
        var last = span.lastChild;
        if (last && last.nodeType === 3) {
          var m = last.nodeValue.match(/^([\s\S]*?\s+)(\S+)\s*$/);
          if (m) {
            last.nodeValue = m[1];
            wrap.appendChild(document.createTextNode(m[2] + '\u00A0'));
          } else {
            wrap.appendChild(document.createTextNode('\u00A0'));
          }
        } else {
          wrap.appendChild(document.createTextNode('\u00A0'));
        }
        wrap.appendChild(req);
        span.appendChild(wrap);
      }
    }

    // Fix masculine & legacy vertical ("العبايات / القطعةية") copy leaks on storefront & My Account
    var copyTargets = document.querySelectorAll(
      '.snr-wa-note, .payment_box.payment_method_snr_whatsapp_manual p, .snr-drawer-empty a, .snr-drawer-empty p, .snr19-welcome, .snr19-empty-box, [data-snr19-favorites]'
    );
    var swaps = [
      ['أكمل الشراء من السلة', 'أكملي الشراء من السلة'],
      ['نسجّل طلبك أولاً', 'نسجّل طلبكِ أولاً'],
      ['افتح واتساب', 'افتحي واتساب'],
      ['تصفّحي العبايات', 'تصفّحي الإكسسوارات'],
      ['تصفّح العبايات', 'تصفّحي الإكسسوارات'],
      ['استكشاف العبايات', 'تصفّحي الإكسسوارات'],
      ['حفظ العبايات من المتجر', 'حفظ الإكسسوارات من المتجر'],
      ['شحناتك القطعةية', 'طلباتكِ'],
      ['تابع طلباتك وحالة تجهيز', 'تابعي طلباتكِ وحالة تجهيز'],
      ['اختاري قطعك المفضّل وأضفه إلى السلة', 'اختاري قطعكِ المفضّلة وأضيفيها إلى السلة']
    ];
    for (var c = 0; c < copyTargets.length; c++) {
      var node = copyTargets[c];
      if (!node.textContent) continue;
      var walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT, null);
      var txtNode;
      while ((txtNode = walker.nextNode())) {
        var orig = txtNode.nodeValue;
        var next = orig;
        for (var r = 0; r < swaps.length; r++) {
          if (next.indexOf(swaps[r][0]) !== -1) {
            next = next.split(swaps[r][0]).join(swaps[r][1]);
          }
        }
        if (next !== orig) txtNode.nodeValue = next;
      }
    }
  }

  function boot() {
    initAnnounce();
    initFooterAndMenu();
    initRingSize();
    initCartGift();
    initStickyGuard();
    runPolish();

    // Re-apply lightweight polish after AJAX catalog/cart/checkout updates
    if (window.jQuery) {
      window.jQuery(document.body).on('wc_fragments_refreshed updated_wc_div updated_checkout', runPolish);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
