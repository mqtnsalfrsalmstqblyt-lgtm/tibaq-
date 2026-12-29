<?php
namespace Falulah\Store;

defined( 'ABSPATH' ) || exit;

$opts        = get_settings();
$ver         = VERSION;
$base_url    = plugin_dir_url( PLUGIN_FILE );
$catalog     = query_catalog( [ 'page' => 1, 'per_page' => $opts['per_page'] ] );
$categories  = catalog_categories();
$cart        = serialize_cart();
$currency    = currency_config();
$policies    = footer_policy_links();
$pay_badges  = ! empty( $opts['show_trust_badges'] ) ? active_payment_badges( $opts ) : [];
$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' );
$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
$hero_img    = custom_hero_url( $opts ) ?: default_hero_url();
$logo_url    = brand_logo_url( $opts );
$brand_mark  = '' !== $logo_url
	? '<span class="brand-mark is-img"><img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( $opts['name'] ) . '"></span>'
	: '<span class="brand-mark">' . monogram_svg( 24 ) . '</span>';

$bootstrap = [
	'name'          => $opts['name'],
	'whatsapp'      => $opts['whatsapp'],
	'currency'      => $currency,
	'giftWrap'      => [
		'enabled' => ! empty( $opts['gift_wrap_enabled'] ),
		'fee'     => (int) $opts['gift_wrap_fee'] * ( 10 ** $currency['decimals'] ),
		'label'   => $opts['gift_wrap_label'],
	],
	'catalog'       => $catalog,
	'categories'    => $categories,
	'cart'          => $cart,
	'nonce'         => wp_create_nonce( NONCE_ACT ),
	'endpoints'     => [
		'cart'     => \WC_AJAX::get_endpoint( 'falulah_cart' ),
		'add'      => \WC_AJAX::get_endpoint( 'falulah_add' ),
		'update'   => \WC_AJAX::get_endpoint( 'falulah_update' ),
		'coupon'   => \WC_AJAX::get_endpoint( 'falulah_coupon' ),
		'giftWrap' => \WC_AJAX::get_endpoint( 'falulah_gift_wrap' ),
		'catalog'  => \WC_AJAX::get_endpoint( 'falulah_catalog' ),
	],
	'urls'          => [
		'cart'     => $cart_url,
		'checkout' => $checkout_url,
		'account'  => $account_url,
	],
	'placeholder'   => placeholder_url(),
];

$is_admin_user = is_user_logged_in() && current_user_can( 'manage_woocommerce' );
$coming_soon   = 'yes' === get_option( 'woocommerce_coming_soon' );

$store_schema = [
	'@context'    => 'https://schema.org',
	'@type'       => 'Store',
	'name'        => $opts['name'] . ' — ' . $opts['category'],
	'url'         => home_url( '/' ),
	'description' => $opts['hero_text'],
	'image'       => $hero_img,
];
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="<?php echo esc_attr( $opts['colors']['ink'] ); ?>">
<meta name="description" content="<?php echo esc_attr( $opts['name'] . ' — ' . $opts['hero_text'] ); ?>">
<link rel="canonical" href="<?php echo esc_url( home_url( '/' ) ); ?>">
<meta property="og:locale" content="ar_AR">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?php echo esc_attr( $opts['name'] ); ?>">
<meta property="og:title" content="<?php echo esc_attr( $opts['name'] . ' — ' . $opts['category'] ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $opts['hero_text'] ); ?>">
<meta property="og:image" content="<?php echo esc_url( $hero_img ); ?>">
<meta property="og:url" content="<?php echo esc_url( home_url( '/' ) ); ?>">
<meta name="twitter:card" content="summary_large_image">
<title><?php echo esc_html( $opts['name'] . ' — ' . $opts['category'] ); ?></title>
<?php if ( function_exists( 'wp_site_icon' ) ) : wp_site_icon(); endif; ?>
<?php echo favicon_link_html( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<link rel="preload" href="<?php echo esc_url( $hero_img ); ?>" as="image" fetchpriority="high">
<link rel="preload" href="<?php echo esc_url( $base_url . 'assets/fonts/beiruti-arabic.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url( $base_url . 'assets/fonts/Tajawal-Regular.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url( $base_url . 'assets/fonts/Tajawal-Bold.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?php echo esc_url( $base_url . 'assets/storefront.css?ver=' . $ver ); ?>">
<style>:root{ <?php echo css_tokens( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> }</style>
<script type="application/ld+json"><?php echo wp_json_encode( $store_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
</head>
<body>
<svg class="svg-defs" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
<symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></symbol>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20.5c-.4 0-.8-.15-1.1-.42C5.4 15.2 2.5 12.4 2.5 8.8A5.2 5.2 0 0 1 7.7 3.5c1.7 0 3.3.82 4.3 2.15 1-1.33 2.6-2.15 4.3-2.15a5.2 5.2 0 0 1 5.2 5.3c0 3.6-2.9 6.4-8.4 11.28-.3.27-.7.42-1.1.42Z"/></symbol>
<symbol id="i-bag" viewBox="0 0 24 24"><path d="M4.5 8h15l1 13h-17l1-13Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></symbol>
<symbol id="i-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
<symbol id="i-minus" viewBox="0 0 24 24"><path d="M5 12h14"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></symbol>
<symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
<symbol id="i-chat" viewBox="0 0 24 24"><path d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 20.5l1.6-5.1A8.5 8.5 0 1 1 21 11.5Z"/></symbol>
<symbol id="i-angle" viewBox="0 0 24 24"><path d="m15 6-6 6 6 6"/></symbol>
<symbol id="i-abaya" viewBox="0 0 24 24"><path d="M9.5 4h5l3.5 4-2 2.5-1.5-1V20h-5V9.5L8 10.5 6 8l3.5-4Z"/></symbol>
<symbol id="i-spark" viewBox="0 0 24 24"><path d="M5 12c3.5-2 5.5-4.5 7-8.5 1.5 4 3.5 6.5 7 8.5-3.5 2-5.5 4.5-7 8.5-1.5-4-3.5-6.5-7-8.5Z"/></symbol>
<symbol id="i-brief" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1.5 1.5 0 0 1 1.5-1.5h3A1.5 1.5 0 0 1 15 5v2M3 12h18"/></symbol>
<symbol id="i-dress" viewBox="0 0 24 24"><path d="M9 3.5 12 6l3-2.5 1 4-2 3 3.5 9.5h-11L10 10.5l-2-3 1-4Z"/></symbol>
<symbol id="i-gift" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8c-5.5 0-6.5-4.5-2.8-4.5 1.8 0 2.8 2.5 2.8 4.5Zm0 0c5.5 0 6.5-4.5 2.8-4.5-1.8 0-2.8 2.5-2.8 4.5Z"/></symbol>
<symbol id="i-ruler" viewBox="0 0 24 24"><path d="M3 15.5 15.5 3 21 8.5 8.5 21 3 15.5Z"/><path d="m12.5 6 2 2m-5 1 2 2m-5 1 2 2"/></symbol>
</svg>

<a class="skip" href="#collection">تخطّي إلى التصاميم</a>

<?php if ( '' !== $opts['announcement'] ) : ?>
  <div id="annBar" class="ann-bar" role="region" aria-label="إعلان المتجر">
    <div class="ann-inner wrap">
      <span><?php echo esc_html( $opts['announcement'] ); ?></span>
      <button type="button" class="ann-close" id="annClose" aria-label="إغلاق الإعلان"><svg><use href="#i-close"/></svg></button>
    </div>
  </div>
<?php endif; ?>

<header class="header">
  <div class="header-inner wrap">
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="brand" aria-label="<?php echo esc_attr( $opts['name'] ); ?>">
      <?php echo $brand_mark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      <span class="brand-word"><b><?php echo esc_html( $opts['name'] ); ?></b><span><?php echo esc_html( $opts['label'] ); ?></span></span>
    </a>
    <nav class="nav-links" aria-label="روابط المتجر">
      <button type="button" data-jump="home" class="is-current">الرئيسية</button>
      <button type="button" data-jump="collection">المجموعات</button>
      <a href="<?php echo esc_url( $account_url ); ?>">حسابي</a>
    </nav>
    <div class="nav-actions">
      <button class="icon-button" id="searchOpen" type="button" aria-label="ابحثي عن عباية">
        <svg><use href="#i-search"/></svg>
      </button>
      <a class="icon-button account-icon" href="<?php echo esc_url( $account_url ); ?>" aria-label="حسابي وطلباتي">
        <svg><use href="#i-user"/></svg>
      </a>
      <button class="icon-button badge-button" id="favOpen" type="button" aria-label="المفضلة">
        <svg><use href="#i-heart"/></svg>
        <span class="count" id="favCount" hidden>0</span>
      </button>
      <button class="icon-button badge-button" id="cartOpen" type="button" aria-label="سلة التسوق">
        <svg><use href="#i-bag"/></svg>
        <span class="count" id="cartCount"<?php echo (int) $cart['count'] === 0 ? ' hidden' : ''; ?>><?php echo (int) $cart['count']; ?></span>
      </button>
    </div>
  </div>
</header>

<main id="home" tabindex="-1">
  <?php if ( $is_admin_user && $coming_soon ) : ?>
    <div class="admin-alert wrap" role="status">
      <span>تنبيه للمدير: وضع «قريباً» في WooCommerce ما زال مفعّلاً وقد يحجب المتجر عن الزوار.</span>
      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0">
        <?php wp_nonce_field( 'falulah_store_admin' ); ?>
        <input type="hidden" name="action" value="falulah_store_admin_action">
        <input type="hidden" name="falulah_act" value="go_live">
        <button type="submit" class="admin-alert-btn">نشر المتجر الآن</button>
      </form>
    </div>
  <?php endif; ?>

  <section class="hero wrap" aria-labelledby="heroTitle">
    <div class="hero-card">
      <div class="hero-copy">
        <p class="eyebrow"><?php echo esc_html( $opts['category'] ); ?></p>
        <h1 id="heroTitle">
          <?php echo esc_html( $opts['hero_title'] ); ?>
          <?php if ( '' !== $opts['hero_title_soft'] ) : ?>
            <span><?php echo esc_html( $opts['hero_title_soft'] ); ?></span>
          <?php endif; ?>
        </h1>
        <p class="hero-text"><?php echo esc_html( $opts['hero_text'] ); ?></p>
        <div class="hero-actions">
          <button type="button" class="btn-primary" data-jump="collection"><?php echo esc_html( $opts['hero_cta'] ); ?></button>
          <?php if ( '' !== $opts['hero_secondary'] ) : ?>
            <button type="button" class="btn-text" id="heroSizeGuide">
              <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><use href="#i-ruler"/></svg>
              <span><?php echo esc_html( $opts['hero_secondary'] ); ?></span>
            </button>
          <?php endif; ?>
        </div>
      </div>
      <figure class="hero-media">
        <img id="heroImage" src="<?php echo esc_url( $hero_img ); ?>" alt="<?php echo esc_attr( $opts['name'] . ' — ' . $opts['category'] ); ?>" width="1200" height="900" fetchpriority="high" decoding="async">
      </figure>
    </div>
  </section>

  <section class="section wrap" id="collection" aria-labelledby="collectionHeading">
    <div class="section-head">
      <div class="section-title-group">
        <h2 id="collectionHeading">المجموعات</h2>
        <span class="catalog-meta" id="catalogMeta"></span>
      </div>
      <label class="sort-wrap">
        <span class="sr-only">ترتيب التصاميم</span>
        <select id="sortSelect" aria-label="ترتيب التصاميم">
          <option value="curated">ترتيب: مختاراتنا</option>
          <option value="newest">الأحدث</option>
          <option value="sale">التخفيضات</option>
          <option value="asc">الأقل سعراً</option>
          <option value="desc">الأعلى سعراً</option>
        </select>
      </label>
    </div>

    <div class="category-rail">
      <button id="catPrior" type="button" class="rail-arrow" aria-label="الأقسام السابقة" hidden><svg><use href="#i-angle"/></svg></button>
      <div id="categoryPills" class="category-pills" role="group" aria-label="تصفية حسب القسم"></div>
      <button id="catMore" type="button" class="rail-arrow" aria-label="المزيد من الأقسام" hidden><svg><use href="#i-angle"/></svg></button>
    </div>

    <div id="productGrid" class="product-grid" aria-live="polite"></div>

    <div id="loadMoreWrap" class="load-more-wrap" hidden>
      <button type="button" id="loadMore" class="load-more-btn">عرض المزيد من التصاميم</button>
    </div>
  </section>
</main>

<footer class="footer">
  <div class="wrap footer-inner">
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="brand footer-brand">
      <?php echo $brand_mark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      <span class="brand-word"><b><?php echo esc_html( $opts['name'] ); ?></b><span><?php echo esc_html( $opts['label'] ); ?></span></span>
    </a>
    <nav class="footer-links" aria-label="روابط سريعة وسياسات">
      <a href="<?php echo esc_url( $cart_url ); ?>">السلة</a>
      <a href="<?php echo esc_url( $checkout_url ); ?>">إتمام الطلب</a>
      <a href="<?php echo esc_url( $account_url ); ?>">حسابي</a>
      <?php foreach ( $policies as $pol ) : ?>
        <a href="<?php echo esc_url( $pol['url'] ); ?>"><?php echo esc_html( $pol['title'] ); ?></a>
      <?php endforeach; ?>
      <?php if ( ! empty( $opts['whatsapp'] ) ) : ?>
        <a href="<?php echo esc_url( 'https://wa.me/' . $opts['whatsapp'] ); ?>" target="_blank" rel="noopener">واتساب</a>
      <?php endif; ?>
    </nav>
  </div>
  <?php if ( ! empty( $pay_badges ) || ! empty( $opts['cr_number'] ) || ! empty( $opts['footer_note'] ) ) : ?>
    <div class="wrap footer-bottom">
      <?php if ( ! empty( $pay_badges ) ) : ?>
        <div class="pay-badges" aria-label="وسائل الدفع المفعّلة">
          <?php foreach ( $pay_badges as $badge ) : ?>
            <span><?php echo esc_html( $badge ); ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <p class="footer-copy">
        <?php echo esc_html( $opts['footer_note'] ); ?>
        <?php if ( ! empty( $opts['cr_number'] ) ) : ?>
          <span> · <?php echo esc_html( $opts['cr_number'] ); ?></span>
        <?php endif; ?>
      </p>
    </div>
  <?php endif; ?>
</footer>

<!-- Quick View Product Dialog -->
<dialog id="productDialog" class="dialog product-dialog" aria-labelledby="detailTitle">
  <div class="dialog-panel product-panel">
    <button class="close-btn modal-close" type="button" data-close="productDialog" aria-label="إغلاق المعاينة"><svg><use href="#i-close"/></svg></button>
    <div class="detail-gallery">
      <div class="detail-stage">
        <img id="detailImg" src="<?php echo esc_url( placeholder_url() ); ?>" alt="" width="800" height="800">
        <span class="detail-sale-badge" id="detailSale" hidden></span>
      </div>
      <div class="detail-thumbs" id="detailThumbs" hidden></div>
    </div>
    <div class="detail-body">
      <div class="detail-top-meta">
        <span class="detail-cat" id="detailCat"></span>
        <span class="detail-stock" id="detailStock"></span>
      </div>
      <h2 id="detailTitle"></h2>
      <p class="detail-desc" id="detailDesc"></p>

      <div class="detail-price-row">
        <strong class="detail-price" id="detailPrice"></strong>
        <del class="detail-regular" id="detailRegular" hidden></del>
      </div>

      <div class="detail-variants" id="detailVariants" hidden></div>

      <button type="button" class="size-guide-trigger" id="detailSizeTrigger" hidden>
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><use href="#i-ruler"/></svg>
        <span>حاسبة ودليل المقاسات الذكية</span>
      </button>

      <dl class="detail-specs" id="detailSpecs" hidden></dl>
      <details class="detail-care" id="detailCare" hidden>
        <summary>إرشادات العناية والغسيل</summary>
        <p id="detailCareText"></p>
      </details>

      <div class="detail-qty-row">
        <span class="detail-label">الكمية</span>
        <div class="qty-control" role="group" aria-label="تحديد الكمية">
          <button type="button" id="qtyMinus" aria-label="تقليل الكمية"><svg><use href="#i-minus"/></svg></button>
          <output id="qtyValue" aria-live="polite">1</output>
          <button type="button" id="qtyPlus" aria-label="زيادة الكمية"><svg><use href="#i-plus"/></svg></button>
        </div>
      </div>
      <p class="detail-limit" id="detailLimit" aria-live="polite"></p>

      <div class="detail-total-row">
        <span>الإجمالي</span>
        <strong id="detailTotal"></strong>
      </div>

      <div class="detail-cta-row">
        <button type="button" class="btn-primary detail-add" id="detailAdd">
          <svg><use href="#i-bag"/></svg>
          <span>أضيفي للسلة</span>
        </button>
        <button type="button" class="icon-button detail-fav" id="detailFav" aria-label="حفظ في المفضلة" aria-pressed="false">
          <svg><use href="#i-heart"/></svg>
        </button>
      </div>

      <div class="detail-sub-actions">
        <a class="detail-link" id="detailPermalink" href="#">صفحة التصميم الكاملة</a>
        <a class="wa-pill" id="detailWa" href="#" target="_blank" rel="noopener" hidden>
          <svg><use href="#i-chat"/></svg>
          <span>استفسري عبر واتساب</span>
        </a>
      </div>
    </div>
  </div>
</dialog>

<!-- Smart Size Calculator Dialog (Abayas 50-60 + Dresses S-XXL, cm/in, live auto-apply) -->
<dialog id="sizeDialog" class="dialog size-dialog" aria-labelledby="sizeDialogTitle">
  <div class="dialog-panel size-panel">
    <div class="size-head">
      <div>
        <p class="eyebrow">دليل فلوله التفاعلي</p>
        <h2 id="sizeDialogTitle">حاسبة المقاسات الذكية</h2>
      </div>
      <button class="close-btn" type="button" data-close="sizeDialog" aria-label="إغلاق حاسبة المقاسات"><svg><use href="#i-close"/></svg></button>
    </div>

    <div class="sg-toolbar">
      <div class="sg-tabs" role="tablist" aria-label="نوع التصميم">
        <button type="button" role="tab" class="sg-tab is-active" data-sg-tab="abaya" aria-selected="true">العبايات (50–60)</button>
        <button type="button" role="tab" class="sg-tab" data-sg-tab="dress" aria-selected="false">الفساتين والأزياء (S–XXL)</button>
      </div>
      <div class="sg-units" role="group" aria-label="وحدة القياس">
        <button type="button" class="sg-unit is-active" data-sg-unit="cm" aria-pressed="true">سم</button>
        <button type="button" class="sg-unit" data-sg-unit="in" aria-pressed="false">إنش</button>
      </div>
    </div>

    <div class="sg-finder">
      <div class="sg-grid">
        <label class="sg-field"><span>الطول (سم)</span><input type="number" id="sgHeight" min="140" max="190" value="162" inputmode="numeric"></label>
        <label class="sg-field"><span>الوزن (كجم)</span><input type="number" id="sgWeight" min="38" max="135" value="62" inputmode="numeric"></label>
        <label class="sg-field"><span>تفضيل القَصّة</span><select id="sgFit"><option value="0">قياسية متناسقة</option><option value="1">واسعة ومريحة</option></select></label>
        <label class="sg-field" id="sgHeelWrap"><span>ارتفاع الحذاء</span><select id="sgHeel"><option value="0">مسطح</option><option value="2">كعب متوسط</option><option value="4">كعب عالي</option></select></label>
      </div>
      <div class="sg-result" aria-live="polite">
        <div class="sg-rec-line">المقاس المقترح لكِ: <strong id="sgRecPrimary">54</strong> <span id="sgRecSecondary"></span></div>
        <p class="sg-rec-tip" id="sgRecTip"></p>
        <button type="button" class="btn-primary sg-apply-btn" id="sgApplyBtn" hidden>اعتماد المقاس في الطلب</button>
      </div>
    </div>

    <div class="sg-table-wrap">
      <table class="sg-table">
        <thead><tr id="sgThead"></tr></thead>
        <tbody id="sgTbody"></tbody>
      </table>
    </div>
  </div>
</dialog>

<!-- Cart Drawer -->
<dialog id="cartDialog" class="dialog drawer" aria-labelledby="cartHeading">
  <div class="drawer-panel">
    <div class="drawer-head">
      <div>
        <p class="eyebrow">اختياراتكِ</p>
        <h2 id="cartHeading">سلتكِ</h2>
      </div>
      <button class="close-btn" type="button" data-close="cartDialog" aria-label="إغلاق السلة"><svg><use href="#i-close"/></svg></button>
    </div>

    <div class="free-ship-bar" id="freeShipBar" hidden>
      <p id="freeShipText"></p>
      <div class="free-ship-track"><span id="freeShipFill"></span></div>
    </div>

    <div class="drawer-body" id="cartBody"></div>

    <div class="drawer-foot" id="cartFoot" hidden>
      <?php if ( ! empty( $opts['gift_wrap_enabled'] ) ) : ?>
        <div class="gift-wrap-box" id="giftWrapBox">
          <label class="gift-wrap-toggle">
            <input type="checkbox" id="giftWrapCheck">
            <span>
              <strong><?php echo esc_html( $opts['gift_wrap_label'] ); ?></strong>
              <?php if ( (int) $opts['gift_wrap_fee'] > 0 ) : ?>
                <small id="giftWrapFeeLabel"></small>
              <?php endif; ?>
            </span>
          </label>
          <div class="gift-note-wrap" id="giftNoteWrap" hidden>
            <input type="text" id="giftNoteInput" maxlength="140" placeholder="عبارة بطاقة الإهداء (اختياري)…" aria-label="عبارة بطاقة الإهداء">
          </div>
        </div>
      <?php endif; ?>

      <form class="coupon-row" id="couponForm" novalidate>
        <input type="text" id="couponInput" placeholder="كود الخصم" autocomplete="off" aria-label="كود الخصم">
        <button type="submit" id="couponSubmit">تطبيق</button>
      </form>
      <div class="coupon-tags" id="couponTags" hidden></div>

      <div class="cart-totals">
        <div class="tot-row"><span>المجموع الفرعي</span><span id="cartSubtotal"></span></div>
        <div class="tot-row" id="cartGiftRow" hidden><span>تغليف الإهداء</span><span id="cartGiftFee"></span></div>
        <div class="tot-row tot-disc" id="cartDiscRow" hidden><span>الخصم</span><span id="cartDiscount"></span></div>
        <div class="tot-row" id="cartShipRow" hidden><span>الشحن</span><span id="cartShipping"></span></div>
        <div class="tot-row tot-grand"><span>الإجمالي</span><strong id="cartTotal"></strong></div>
      </div>

      <a class="btn-primary checkout-btn" id="checkoutBtn" href="<?php echo esc_url( $checkout_url ); ?>">إتمام الطلب</a>
      <a class="wa-checkout-btn" id="cartWaBtn" href="#" target="_blank" rel="noopener" hidden>
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><use href="#i-chat"/></svg>
        <span>طلب سريع عبر واتساب</span>
      </a>
      <a class="cart-page-link" href="<?php echo esc_url( $cart_url ); ?>">عرض صفحة السلة</a>
    </div>
  </div>
</dialog>

<!-- Favorites Drawer -->
<dialog id="favDialog" class="dialog drawer" aria-labelledby="favHeading">
  <div class="drawer-panel">
    <div class="drawer-head">
      <div>
        <p class="eyebrow">المحفوظة</p>
        <h2 id="favHeading">المفضلة</h2>
      </div>
      <button class="close-btn" type="button" data-close="favDialog" aria-label="إغلاق المفضلة"><svg><use href="#i-close"/></svg></button>
    </div>
    <div class="drawer-body" id="favBody"></div>
  </div>
</dialog>

<!-- Search Overlay -->
<dialog id="searchDialog" class="dialog search-dialog" aria-labelledby="searchLabel">
  <div class="search-panel">
    <div class="search-bar">
      <svg class="search-ico" aria-hidden="true"><use href="#i-search"/></svg>
      <label id="searchLabel" for="searchInput" class="sr-only">ابحثي في المتجر</label>
      <input id="searchInput" type="search" placeholder="ابحثي عن عباية كلوش، كتان، بشت، بليزر أو طرحة…" autocomplete="off">
      <button class="close-btn" type="button" data-close="searchDialog" aria-label="إغلاق البحث"><svg><use href="#i-close"/></svg></button>
    </div>
    <div class="search-results" id="searchResults" aria-live="polite"></div>
  </div>
</dialog>

<div id="toast" class="toast" role="status" aria-live="polite" hidden></div>

<script id="falulah-data" type="application/json"><?php echo wp_json_encode( $bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
<script src="<?php echo esc_url( $base_url . 'assets/storefront.js?ver=' . $ver ); ?>" defer></script>
</body>
</html>
