(() => {
  'use strict';

  const cfg = window.TIBAQ_WC || {};

  // 1. Live cart badge sync with WooCommerce Blocks Store API (zero stale count on /cart/)
  window.addEventListener('load', () => {
    if (!window.wp || !window.wp.data || !window.wp.data.subscribe) return;
    const data = window.wp.data;
    let lastCount;
    const sync = () => {
      const store = data.select('wc/store/cart');
      const count = store && store.getCartData ? store.getCartData().itemsCount : undefined;
      if (typeof count !== 'number' || count === lastCount) return;
      lastCount = count;
      const badge = document.querySelector('.tibaq-wc-count');
      if (badge) {
        badge.textContent = String(count);
        badge.hidden = count === 0;
      }
    };
    data.subscribe(sync, 'wc/store/cart');
    sync();
  });

  // 2. Single Product Page: Save gift message directly into WC()->session
  const pdpBtn = document.getElementById('tibaq-pdp-gift-save');
  const pdpInput = document.getElementById('tibaq-pdp-gift-input');
  const pdpStatus = document.getElementById('tibaq-pdp-gift-status');
  if (pdpBtn && pdpInput && cfg.ajaxUrl) {
    pdpBtn.addEventListener('click', async () => {
      pdpBtn.disabled = true;
      try {
        const fd = new FormData();
        fd.append('action', 'tibaq_save_gift');
        fd.append('nonce', cfg.nonce || '');
        fd.append('gift_message', pdpInput.value.trim());
        const res = await fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
        const json = await res.json();
        if (!res.ok || !json.success) throw new Error(json?.data?.message || 'تعذّر الحفظ.');
        if (pdpStatus) pdpStatus.textContent = pdpInput.value.trim() ? 'حُفظت العبارة وستظهر تلقائياً عند إتمام الطلب.' : 'تم مسح عبارة الإهداء.';
      } catch (err) {
        if (pdpStatus) pdpStatus.textContent = err.message;
      } finally {
        pdpBtn.disabled = false;
      }
    });
  }

  // 3. Checkout: Auto-populate WC()->session gift message into BOTH Blocks (`#order-tibaq-gift`) & Classic (`#tq_gift`)
  if (cfg.isCheckout && !cfg.isThankYou) {
    const injectGift = () => {
      const input = document.querySelector('#order-tibaq-gift, #tq_gift');
      if (!input || input.dataset.tqBound) return;
      input.dataset.tqBound = '1';
      if (cfg.giftMessage && !input.value) {
        const setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.set;
        if (setter) setter.call(input, cfg.giftMessage);
        else input.value = cfg.giftMessage;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
      }
    };
    const root = document.querySelector('main') || document.body;
    new MutationObserver(injectGift).observe(root, { childList: true, subtree: true });
    injectGift();
  }

  // 4. Normalize Arabic-Indic digits (٠١٢٣٤٥٦٧٨٩) in phone inputs cleanly
  const toAsciiDigits = (str) =>
    String(str || '').replace(/[٠-٩]/g, (d) => String(d.charCodeAt(0) - 0x0660)).replace(/[۰-۹]/g, (d) => String(d.charCodeAt(0) - 0x06F0));

  document.addEventListener('input', (e) => {
    const el = e.target;
    if (!el || (el.type !== 'tel' && !/phone/i.test(el.name || el.id || ''))) return;
    const clean = toAsciiDigits(el.value);
    if (clean !== el.value) {
      el.value = clean;
      el.dispatchEvent(new Event('change', { bubbles: true }));
    }
  });
})();
