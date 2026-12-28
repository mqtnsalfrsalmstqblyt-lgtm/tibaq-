/* ==========================================================================
   Rawnaq UX Upgrade (v1.2.0) — Admin Dashboard Bridge & Copy Hygiene
   ========================================================================== */
(function () {
  'use strict';

  var cfg = window.RUX_ADMIN || {};

  function run() {
    var snra = document.querySelector('main.snra');
    if (!snra) return;

    // 1. Add seamless navigation bridge to "ترقية رونق ✦" inside snr-owner rail
    if (cfg.upgradeUrl) {
      var nav = snra.querySelector('.snra-nav');
      if (nav && !nav.querySelector('.rux-bridge-link')) {
        var link = document.createElement('a');
        link.className = 'rux-bridge-link';
        link.href = cfg.upgradeUrl;
        link.textContent = 'ترقية وتخصيص المتجر ✦';
        nav.appendChild(link);
      }
    }

    // 2. Scrub legacy perfume/abaya copy leaks in Rawnaq engine admin screens
    var swaps = [
      ['الأقسام القطعةية الأربعة', 'أقسام الإكسسوارات الأربعة'],
      ['والأوصاف القطعةية الكاملة', 'والأوصاف التفصيلية الكاملة'],
      ['منتجات قطعةية جديدة', 'منتجات إكسسوارات جديدة'],
      ['منتجات قطعةية موسومة', 'منتجات إكسسوارات موسومة'],
      ['8 إكسسوارات نيش فاخرة', '8 إكسسوارات عصرية فاخرة'],
      ['شروط الناقل الخاصة بالعبايات', 'شروط الناقل الخاصة بالإكسسوارات'],
      ['الصفحة الرئيسية والعطور', 'الصفحة الرئيسية والإكسسوارات'],
      ['إسناد صورة المسك المفقودة', 'إصلاح الصور التجريبية المفقودة'],
      ['صورة المسك', 'الصورة التجريبية']
    ];
    var walker = document.createTreeWalker(snra, NodeFilter.SHOW_TEXT, null);
    var node;
    while ((node = walker.nextNode())) {
      var orig = node.nodeValue;
      var next = orig;
      for (var i = 0; i < swaps.length; i++) {
        if (next.indexOf(swaps[i][0]) !== -1) {
          next = next.split(swaps[i][0]).join(swaps[i][1]);
        }
      }
      if (next !== orig) node.nodeValue = next;
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', run);
  } else {
    run();
  }
})();
