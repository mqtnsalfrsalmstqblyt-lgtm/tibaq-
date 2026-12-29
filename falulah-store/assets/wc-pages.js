(() => {
  'use strict';

  // 1. Normalize Arabic-Indic digits to Western digits on checkout phone inputs.
  const digitMap = { '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9' };
  document.addEventListener('input', (e) => {
    const el = e.target;
    if (!el || !el.name || el.name.indexOf('phone') === -1) return;
    const next = el.value.replace(/[٠-٩]/g, (d) => digitMap[d] || d);
    if (next !== el.value) el.value = next;
  });

  // 2. CSP-safe Smart Size Calculator on Single Product Pages (zero inline scripts).
  const trigger = document.querySelector('[data-falulah-size-open]');
  if (!trigger) return;

  const abayaRows = [
    { k: '50', h: '150–154 سم', chest: 53, sleeve: 66, len: 127 },
    { k: '52', h: '155–159 سم', chest: 56, sleeve: 69, len: 132 },
    { k: '54', h: '160–164 سم', chest: 58, sleeve: 71, len: 137 },
    { k: '56', h: '165–169 سم', chest: 61, sleeve: 74, len: 142 },
    { k: '58', h: '170–174 سم', chest: 64, sleeve: 76, len: 147 },
    { k: '60', h: '175–180 سم', chest: 66, sleeve: 79, len: 152 },
  ];
  const dressRows = [
    { k: 'S', bust: 88, waist: 70, hip: 96, w: '45–56 كجم' },
    { k: 'M', bust: 94, waist: 76, hip: 102, w: '57–66 كجم' },
    { k: 'L', bust: 100, waist: 82, hip: 108, w: '67–78 كجم' },
    { k: 'XL', bust: 108, waist: 90, hip: 116, w: '79–92 كجم' },
    { k: 'XXL', bust: 116, waist: 98, hip: 124, w: '93+ كجم' },
  ];

  let mode = trigger.getAttribute('data-falulah-size-open') === 'dress' ? 'dress' : 'abaya';
  let rec = mode === 'abaya' ? '54' : 'M';

  const dlg = document.createElement('dialog');
  dlg.className = 'falulah-pdp-dialog';
  dlg.setAttribute('dir', 'rtl');
  dlg.innerHTML = `<div class="falulah-pdp-dialog-body">
    <div class="falulah-pdp-dialog-head">
      <h3>حاسبة ودليل مقاسات فلوله</h3>
      <button type="button" class="falulah-pdp-dialog-close" aria-label="إغلاق">×</button>
    </div>
    <div class="falulah-pdp-grid">
      <label>الطول (سم)<input type="number" id="flPdpH" min="140" max="190" value="162" inputmode="numeric"></label>
      <label>الوزن (كجم)<input type="number" id="flPdpW" min="38" max="135" value="62" inputmode="numeric"></label>
      <label>تفضيل القَصّة<select id="flPdpFit"><option value="0">قياسية</option><option value="1">واسعة ومريحة</option></select></label>
      <label id="flPdpHeelWrap">ارتفاع الحذاء<select id="flPdpHeel"><option value="0">مسطح</option><option value="2">كعب متوسط</option><option value="4">كعب عالي</option></select></label>
    </div>
    <div class="falulah-pdp-rec">
      <div>المقاس المقترح لكِ: <strong id="flPdpRec"></strong></div>
      <button type="button" class="falulah-pdp-apply" id="flPdpApply" hidden>اعتماد المقاس في الطلب</button>
    </div>
    <table class="falulah-pdp-table"><thead><tr id="flPdpTh"></tr></thead><tbody id="flPdpTb"></tbody></table>
  </div>`;
  document.body.appendChild(dlg);

  function findSelect() {
    const sels = document.querySelectorAll('form.variations_form select');
    for (const s of sels) {
      const n = (s.name || '').toLowerCase();
      if (n.includes('size') || n.includes('مقاس') || sels.length === 1) return s;
    }
    return null;
  }

  function render() {
    const th = dlg.querySelector('#flPdpTh');
    const tb = dlg.querySelector('#flPdpTb');
    const heelWrap = dlg.querySelector('#flPdpHeelWrap');
    if (heelWrap) heelWrap.hidden = mode !== 'abaya';
    if (mode === 'abaya') {
      th.innerHTML = '<th>المقاس</th><th>الطول</th><th>الصدر</th><th>الكم</th><th>طول العباية</th>';
      tb.innerHTML = abayaRows.map((r) => `<tr data-k="${r.k}"><td><strong>${r.k}</strong></td><td>${r.h}</td><td>${r.chest} سم</td><td>${r.sleeve} سم</td><td>${r.len} سم</td></tr>`).join('');
    } else {
      th.innerHTML = '<th>المقاس</th><th>الصدر</th><th>الخصر</th><th>الأرداف</th><th>الوزن</th>';
      tb.innerHTML = dressRows.map((r) => `<tr data-k="${r.k}"><td><strong>${r.k}</strong></td><td>${r.bust} سم</td><td>${r.waist} سم</td><td>${r.hip} سم</td><td>${r.w}</td></tr>`).join('');
    }
  }

  function calc() {
    const h = Math.max(140, Math.min(190, parseInt(dlg.querySelector('#flPdpH').value, 10) || 162));
    const w = Math.max(38, Math.min(135, parseInt(dlg.querySelector('#flPdpW').value, 10) || 62));
    const fit = parseInt(dlg.querySelector('#flPdpFit').value, 10) || 0;
    const heel = mode === 'abaya' ? (parseInt(dlg.querySelector('#flPdpHeel').value, 10) || 0) : 0;
    const eff = h + heel;
    const ab = eff <= 154 ? '50' : eff <= 159 ? '52' : eff <= 164 ? '54' : eff <= 169 ? '56' : eff <= 174 ? '58' : '60';
    const wIdx = Math.min(4, (w < 57 ? 0 : w < 67 ? 1 : w < 79 ? 2 : w < 93 ? 3 : 4) + fit);
    const dr = ['S', 'M', 'L', 'XL', 'XXL'][wIdx];
    rec = mode === 'abaya' ? ab : dr;
    dlg.querySelector('#flPdpRec').textContent = rec;
    dlg.querySelectorAll('#flPdpTb tr').forEach((tr) => tr.classList.toggle('is-rec', tr.dataset.k === rec));
    const sel = findSelect();
    const apply = dlg.querySelector('#flPdpApply');
    const canApply = Boolean(sel && Array.from(sel.options).some((o) => o.value.toUpperCase() === rec || o.text.toUpperCase() === rec));
    apply.hidden = !canApply;
    if (canApply) apply.textContent = `اعتماد مقاس ${rec} في الطلب`;
  }

  trigger.addEventListener('click', () => { render(); calc(); dlg.showModal(); });
  dlg.querySelector('.falulah-pdp-dialog-close').addEventListener('click', () => dlg.close());
  dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener('close', () => { trigger.focus(); });
  ['#flPdpH', '#flPdpW', '#flPdpFit', '#flPdpHeel'].forEach((s) => {
    const el = dlg.querySelector(s);
    el.addEventListener('input', calc);
    el.addEventListener('change', calc);
  });
  dlg.querySelector('#flPdpApply').addEventListener('click', () => {
    const sel = findSelect();
    if (sel) {
      for (const o of sel.options) {
        if (o.value.toUpperCase() === rec || o.text.toUpperCase() === rec) {
          sel.value = o.value;
          sel.dispatchEvent(new Event('change', { bubbles: true }));
          break;
        }
      }
    }
    dlg.close();
  });
})();
