(() => {
  'use strict';

  const cfg = window.RAWNAQ_WC || {};

  // 1. Live cart badge sync with WooCommerce Blocks Store API
  window.addEventListener('load', () => {
    if (!window.wp || !window.wp.data || !window.wp.data.subscribe) return;
    const data = window.wp.data;
    let lastCount;
    const sync = () => {
      const store = data.select('wc/store/cart');
      const count = store && store.getCartData ? store.getCartData().itemsCount : undefined;
      if (typeof count !== 'number' || count === lastCount) return;
      lastCount = count;
      const badge = document.querySelector('.rawnaq-wc-count');
      if (badge) {
        badge.textContent = String(count);
        badge.hidden = count === 0;
      }
    };
    data.subscribe(sync, 'wc/store/cart');
    sync();
  });

  // 2. Single Product Page: Save gift card message into WC()->session
  const pdpBtn = document.getElementById('rawnaq-pdp-gift-save');
  const pdpInput = document.getElementById('rawnaq-pdp-gift-input');
  const pdpStatus = document.getElementById('rawnaq-pdp-gift-status');
  if (pdpBtn && pdpInput && cfg.ajaxUrl) {
    pdpBtn.addEventListener('click', async () => {
      pdpBtn.disabled = true;
      try {
        const fd = new FormData();
        fd.append('action', 'rawnaq_save_gift');
        fd.append('nonce', cfg.nonce || '');
        fd.append('gift_message', pdpInput.value.trim());
        const res = await fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
        const json = await res.json();
        if (!res.ok || !json.success) throw new Error(json?.data?.message || 'تعذّر الحفظ.');
        if (pdpStatus) pdpStatus.textContent = pdpInput.value.trim() ? 'حُفظت العبارة وستظهر تلقائياً عند إتمام الطلب.' : 'تم مسح العبارة.';
      } catch (err) {
        if (pdpStatus) pdpStatus.textContent = err.message;
      } finally {
        pdpBtn.disabled = false;
      }
    });
  }

  // 3. Single Product Page: Ring Size Calculator dialog + auto-apply to variation dropdown
  const ringOpen = document.getElementById('rawnaq-pdp-ring-open');
  if (ringOpen) {
    ringOpen.addEventListener('click', () => {
      let dlg = document.getElementById('rawnaq-pdp-ring-dlg');
      if (!dlg) {
        dlg = document.createElement('dialog');
        dlg.id = 'rawnaq-pdp-ring-dlg';
        dlg.setAttribute('dir', 'rtl');
        dlg.style.cssText = 'border:0;border-radius:20px;padding:22px;width:min(92vw,480px);font-family:Tajawal,sans-serif;color:#3D071B;box-shadow:0 24px 64px rgba(42,4,18,.26)';
        dlg.innerHTML = `
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
            <strong style="font-size:1.25rem;font-family:Beiruti,Tajawal,sans-serif">حاسبة مقاس الخاتم (5–9)</strong>
            <button type="button" id="rn-pdp-ring-x" style="width:32px;height:32px;border-radius:50%;border:1px solid #E7DDD6;background:#fff;cursor:pointer">×</button>
          </div>
          <label style="display:block;font-size:.86rem;font-weight:700;margin-bottom:8px">محيط الإصبع بالملم:
            <input id="rn-pdp-circ" type="number" value="54.4" min="45" max="66" step="0.5" style="width:100%;margin-top:6px;min-height:40px;padding:6px 10px;border:1px solid #E7DDD6;border-radius:10px">
          </label>
          <div id="rn-pdp-rec" style="padding:12px;border-radius:12px;background:#FDF4F7;border:1px solid #EED5DF;margin:10px 0 14px;display:flex;justify-content:space-between;align-items:center;gap:10px">
            <span>المقاس المقترح: <strong id="rn-pdp-sz">7</strong></span>
            <button type="button" id="rn-pdp-apply" style="padding:7px 16px;border-radius:999px;border:0;background:#A1134B;color:#fff;font-weight:700;cursor:pointer">تطبيق المقاس</button>
          </div>`;
        document.body.appendChild(dlg);
        const sizes = [{ s: '5', c: 49.3 }, { s: '6', c: 51.9 }, { s: '7', c: 54.4 }, { s: '8', c: 57.0 }, { s: '9', c: 59.5 }];
        let picked = '7';
        const circ = dlg.querySelector('#rn-pdp-circ');
        const szEl = dlg.querySelector('#rn-pdp-sz');
        circ.addEventListener('input', () => {
          const v = parseFloat(circ.value);
          if (Number.isNaN(v)) return;
          picked = sizes.reduce((a, b) => (Math.abs(b.c - v) < Math.abs(a.c - v) ? b : a)).s;
          szEl.textContent = picked;
        });
        dlg.querySelector('#rn-pdp-ring-x').addEventListener('click', () => dlg.close());
        dlg.querySelector('#rn-pdp-apply').addEventListener('click', () => {
          const sel = document.querySelector('form.variations_form select');
          if (sel) {
            sel.value = picked;
            sel.dispatchEvent(new Event('change', { bubbles: true }));
          }
          dlg.close();
        });
      }
      dlg.showModal();
    });
  }

  // 4. Checkout: Auto-populate WC()->session gift message into Blocks (`#order-rawnaq-gift`) & Classic (`#rawnaq_gift`)
  if (cfg.isCheckout && !cfg.isThankYou) {
    const injectGift = () => {
      const input = document.querySelector('#order-rawnaq-gift, #rawnaq_gift');
      if (!input || input.dataset.rnBound) return;
      input.dataset.rnBound = '1';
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

  // 5. Normalize Arabic-Indic digits in phone fields
  const toAscii = (str) =>
    String(str || '').replace(/[٠-٩]/g, (d) => String(d.charCodeAt(0) - 0x0660)).replace(/[۰-۹]/g, (d) => String(d.charCodeAt(0) - 0x06F0));

  document.addEventListener('input', (e) => {
    const el = e.target;
    if (!el || (el.type !== 'tel' && !/phone/i.test(el.name || el.id || ''))) return;
    const clean = toAscii(el.value);
    if (clean !== el.value) {
      el.value = clean;
      el.dispatchEvent(new Event('change', { bubbles: true }));
    }
  });
})();
