<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="{{night}}">
<meta name="description" content="{{name}}: معاينة خاصة دون دفع أو تسجيل طلبات.">
<title>{{name}} — {{category}}</title>
<link rel="preload" href="{{feature}}" as="image" fetchpriority="high">
<link rel="preload" href="{{base}}assets/Tajawal-Bold.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{base}}assets/Tajawal-Regular.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{base}}assets/Tajawal-Medium.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{base}}style.css?ver={{ver}}">
<style>:root{ {{colors}} }</style>
</head>
<body>
<svg class="svg-defs" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
<symbol id="i-logo" viewBox="0 0 48 48"><path d="M24 5C18 16 9 22 9 31c0 7 5 12 11 12 10 0 18-10 20-21-5 6-12 7-16 3-4-4-4-11 0-20Z" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/><path d="M20 35c8-2 11-9 11-17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="35" cy="8" r="2.5" fill="currentColor"/></symbol>
<symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></symbol>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20.5c-.4 0-.8-.15-1.1-.42C5.4 15.2 2.5 12.4 2.5 8.8A5.2 5.2 0 0 1 7.7 3.5c1.7 0 3.3.82 4.3 2.15 1-1.33 2.6-2.15 4.3-2.15a5.2 5.2 0 0 1 5.2 5.3c0 3.6-2.9 6.4-8.4 11.28-.3.27-.7.42-1.1.42Z"/></symbol>
<symbol id="i-bag" viewBox="0 0 24 24"><path d="M4.5 8h15l1 13h-17l1-13Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></symbol>
<symbol id="i-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
<symbol id="i-minus" viewBox="0 0 24 24"><path d="M5 12h14"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></symbol>
<symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
</svg>
<a class="skip" href="#collection">تخطّي إلى المنتجات</a>
<div class="top-shell">
<header class="topnav" aria-label="التنقل الرئيسي">
<a href="#home" class="brand" aria-label="{{name}} {{label}}، الرئيسية"><span class="brand-mark"><svg><use href="#i-logo"/></svg></span><span class="brand-word"><b>{{name}}</b><span>{{label}}</span></span></a>
<nav class="nav-links" aria-label="روابط المتجر"><button type="button" data-jump="home" class="is-current">الرئيسية</button><button type="button" data-jump="collection">المنتجات</button></nav>
<div class="nav-actions"><button class="icon-button" id="searchOpen" type="button" aria-label="ابحثي عن قطعة"><svg><use href="#i-search"/></svg></button><button class="icon-button heart-nav" id="favOpen" type="button" aria-label="المفضلة"><svg><use href="#i-heart"/></svg><span class="count" id="favCount" hidden>0</span></button><button class="bag-button" id="cartOpen" type="button" aria-label="سلة التسوق"><svg><use href="#i-bag"/></svg><span class="bag-label">السلة</span><span class="count" id="cartCount">0</span></button></div>
</header>
</div>
<main id="home" tabindex="-1">
<section class="hero" aria-labelledby="heroTitle">
<div class="hero-visual" aria-hidden="true"><img id="heroImage" class="is-current" src="{{feature}}" alt="" fetchpriority="high"><div class="hero-glow"></div><div class="hero-shade"></div></div>
<div class="hero-content">
<div class="hero-copy"><span class="hero-kicker">{{category}}</span><h1 id="heroTitle">جمال التفاصيل.<br><em>في متناولكِ.</em></h1><p id="heroText">تصفّحي المنتجات، اختاري ما يعجبكِ وأضيفيه مباشرة إلى سلتكِ.</p><div class="hero-actions"><button class="primary" type="button" data-jump="collection"><svg><use href="#i-grid"/></svg> تصفّحي المنتجات</button><button class="ghost" type="button" id="heroDetail" {{empty}}>معاينة القطعة</button></div></div>
<div class="hero-feature" id="heroFeature" {{empty}}><div class="feature-image"><img id="featureThumb" src="{{feature}}" alt=""></div><div><small id="featureType">قطعة مختارة</small><b id="featureName"></b><span id="featurePrice"></span></div><button class="feature-add" id="heroAdd" type="button" aria-label="أضيفي القطعة المختارة إلى السلة"><svg><use href="#i-bag"/></svg><span>أضيفي</span></button></div>
</div>
</section>
<section id="collection" tabindex="-1" class="collection wrap" aria-labelledby="collectionTitle">
<div class="collection-heading"><h2 id="collectionTitle">جميع <span>المنتجات</span></h2><p>الأسعار والتفاصيل أمامكِ، اختاري القسم أو ابحثي عن قطعة.</p></div>
<div class="catalog-bar"><label class="category-select"><span>القسم</span><select id="categoryFilter" aria-label="القسم"></select></label><label class="sort"><span>الترتيب</span><select id="sort" aria-label="ترتيب المنتجات"><option value="curated">مختاراتنا</option><option value="asc">الأقل سعراً</option><option value="desc">الأعلى سعراً</option></select></label><span id="resultCount" class="result-count" aria-live="polite"></span></div>
<div id="productGrid" class="product-grid" aria-live="polite"></div>
</section>
<section class="endnote wrap"><span class="end-icon"><svg><use href="#i-logo"/></svg></span><div><b>اختاري القطعة، راجعي السلة، ثم ملخص الطلب.</b><p>تجربة خاصة لمراجعة الأسعار والكميات دون تسجيل طلب أو دفع.</p></div><button type="button" class="text-button" data-jump="home">العودة إلى البداية</button></section>
</main>
<footer class="footer"><div class="wrap footer-inner"><a href="#home" class="brand footer-brand"><span class="brand-mark"><svg><use href="#i-logo"/></svg></span><span class="brand-word"><b>{{name}}</b><span>{{label}}</span></span></a><span>معاينة خاصة · طِباق</span><span>لا دفع ولا إرسال للطلب</span></div></footer>
<dialog id="productDialog" class="product-dialog" aria-labelledby="detailName"><div class="detail-layout"><div class="detail-photo"><img id="detailImage" alt=""><button type="button" class="dialog-close" data-close="productDialog" aria-label="إغلاق تفاصيل القطعة"><svg><use href="#i-close"/></svg></button><span id="detailTag" class="detail-tag" hidden></span></div><div class="detail-body"><span class="eyebrow" id="detailCategory"></span><h2 id="detailName"></h2><p id="detailDesc"></p><div class="detail-price" id="detailPrice"></div><div class="qty-row"><span>الكمية</span><div class="stepper"><button type="button" id="qtyMinus" aria-label="إنقاص الكمية"><svg><use href="#i-minus"/></svg></button><output aria-label="الكمية" id="qtyValue">1</output><button type="button" id="qtyPlus" aria-label="زيادة الكمية"><svg><use href="#i-plus"/></svg></button></div></div><small id="detailLimit" role="status"></small><div class="detail-subtotal"><span>إجمالي الكمية</span><b id="detailTotal" aria-live="polite"></b></div><div class="detail-actions"><button type="button" id="detailAdd" class="primary"><svg><use href="#i-bag"/></svg><span>أضيفي للسلة</span></button><button class="detail-fav icon-button" type="button" id="detailFav" aria-label="حفظ في المفضلة" aria-pressed="false"><svg><use href="#i-heart"/></svg></button></div><p class="detail-note"><svg><use href="#i-check"/></svg><span>يمكنكِ تعديل الكمية في السلة. لا يتم إرسال الطلب أو دفع قيمته.</span></p></div></div></dialog>
<dialog id="cartDialog" class="drawer" aria-labelledby="cartTitle"><header class="drawer-head"><div><span class="eyebrow">اختياراتكِ</span><h2 id="cartTitle">سلتكِ</h2></div><button type="button" class="dialog-close" data-close="cartDialog" aria-label="إغلاق السلة"><svg><use href="#i-close"/></svg></button></header><div class="drawer-content" id="cartItems"></div><p id="cartUpdate" role="status" hidden></p><div class="drawer-footer" id="cartFooter"><div class="total-line"><span>إجمالي القطع</span><b id="cartTotal" aria-live="polite">0 ر.س</b></div><p id="cartShippingNote">رسوم التوصيل تُحدّد لاحقًا.</p><p id="cartTaxNote" class="tax-note" hidden></p><p id="cartError" role="alert" hidden></p><button type="button" class="text-button" id="refresh" hidden>تحديث المنتجات ومراجعة السلة</button><button type="button" class="primary full" id="reviewOrder">مراجعة الطلب</button></div></dialog>
<dialog id="favDialog" class="drawer" aria-labelledby="favTitle"><header class="drawer-head"><div><span class="eyebrow">قطع محفوظة</span><h2 id="favTitle">المفضلة</h2></div><button type="button" class="dialog-close" data-close="favDialog" aria-label="إغلاق المفضلة"><svg><use href="#i-close"/></svg></button></header><div class="drawer-content" id="favItems"></div></dialog>
<dialog id="searchDialog" class="search-dialog" aria-labelledby="searchTitle"><header class="drawer-head"><h2 id="searchTitle">ما القطعة التي تبحثين عنها؟</h2><button type="button" class="dialog-close" data-close="searchDialog" aria-label="إغلاق البحث"><svg><use href="#i-close"/></svg></button></header><label class="search-field"><svg><use href="#i-search"/></svg><input id="searchInput" type="search" placeholder="لؤلؤ، خاتم، هدية..." aria-label="البحث عن قطعة" autocomplete="off"></label><div id="searchResults" aria-live="polite" class="search-results"></div></dialog>
<dialog id="reviewDialog" class="search-dialog review-dialog" aria-labelledby="reviewTitle"><header class="drawer-head"><div><span class="eyebrow">{{name}} · مراجعة خاصة</span><h2 id="reviewTitle">ملخص طلبكِ</h2></div><button type="button" class="dialog-close" data-close="reviewDialog" aria-label="إغلاق الملخص"><svg><use href="#i-close"/></svg></button></header><div id="reviewList"></div><div class="total-line"><span>إجمالي القطع</span><b id="reviewTotal"></b></div><p class="review-note" id="reviewNote">رسوم التوصيل تُحدّد لاحقًا. هذه مراجعة تجريبية دون إرسال أو دفع.</p><button class="primary full" type="button" id="copyReview">نسخ ملخص الطلب التجريبي</button><button class="text-button full" type="button" data-back-cart>تعديل السلة</button></dialog>
<div id="toast" class="toast" role="status" aria-live="polite" hidden><span class="toast-icon"><svg><use href="#i-check"/></svg></span><span id="toastText"></span><button type="button" id="toastCart">عرض السلة</button><button type="button" id="toastClose" aria-label="إغلاق التنبيه"><svg><use href="#i-close"/></svg></button></div>
<script type="application/json" id="store-data">{{store}}</script>
<script src="{{base}}app.js?ver={{ver}}"></script>
</body>
</html>
