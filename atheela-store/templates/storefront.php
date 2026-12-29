<?php
/**
 * Complete public storefront template for Atheela Store v1.1.2.
 *
 * @package Tibaq\Atheela\Store
 */
namespace Tibaq\Atheela\Store;

defined( 'ABSPATH' ) || exit;

$opts       = get_settings();
$catalog    = query_catalog( [ 'page' => 1, 'per_page' => $opts['per_page'] ] );
$categories = catalog_categories();
$cart       = serialize_cart();
$currency   = currency_config();
$policies   = footer_policy_links();
$pay_badges = ! empty( $opts['show_trust_badges'] ) ? active_payment_badges( $opts ) : [];
$logo_url   = brand_logo_url( $opts );
$base_url   = plugin_dir_url( PLUGIN_FILE );
$ver        = rawurlencode( VERSION );
$feature    = $catalog['products'][0] ?? null;

$hero_img = default_hero_url();
if ( ! empty( $opts['hero_image_id'] ) ) {
	$hero_img = image_url( (int) $opts['hero_image_id'], [ 'large', 'full' ], $hero_img );
} elseif ( $feature && ! empty( $feature['image'] ) ) {
	$first_wc  = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $feature['id'] ) : null;
	$first_iid = $first_wc instanceof \WC_Product ? (int) $first_wc->get_image_id() : 0;
	if ( $first_iid > 0 && ! is_generated_demo_image( $first_iid ) ) {
		$hero_img = $feature['image'];
	}
}

$checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' );
$cart_url     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$account_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
$ajax_base    = home_url( '/?wc-ajax=atheela_' );

$brand_mark = '' !== $logo_url
	? '<span class="brand-mark is-img"><img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( $opts['name'] ) . '"></span>'
	: '<span class="brand-mark"><svg><use href="#i-logo"/></svg></span>';

$store_payload = [
	'name'       => $opts['name'],
	'whatsapp'   => $opts['whatsapp'],
	'currency'   => $currency,
	'taxNote'    => tax_note(),
	'couponsOn'  => function_exists( 'wc_coupons_enabled' ) ? wc_coupons_enabled() : true,
	'products'   => $catalog['products'],
	'total'      => $catalog['total'],
	'page'       => $catalog['page'],
	'pages'      => $catalog['pages'],
	'categories' => $categories,
	'cart'       => $cart,
	'nonce'      => wp_create_nonce( NONCE_ACT ),
	'endpoints'  => [
		'cart'    => esc_url_raw( $ajax_base . 'cart' ),
		'add'     => esc_url_raw( $ajax_base . 'add' ),
		'update'  => esc_url_raw( $ajax_base . 'update' ),
		'coupon'  => esc_url_raw( $ajax_base . 'coupon' ),
		'catalog' => esc_url_raw( $ajax_base . 'catalog' ),
	],
	'urls'       => [
		'checkout' => esc_url_raw( $checkout_url ),
		'cart'     => esc_url_raw( $cart_url ),
		'account'  => esc_url_raw( $account_url ),
		'home'     => esc_url_raw( home_url( '/' ) ),
	],
	'scope'      => 'atheela:store:' . get_current_blog_id(),
];

$store_json = wp_json_encode(
	$store_payload,
	JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

$is_admin_user = is_user_logged_in() && current_user_can( 'manage_options' );
$coming_soon   = 'yes' === get_option( 'woocommerce_coming_soon' );
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="<?php echo esc_attr( $opts['colors']['paper'] ); ?>">
<meta name="description" content="<?php echo esc_attr( $opts['name'] . ' — ' . $opts['hero_text'] ); ?>">
<link rel="canonical" href="<?php echo esc_url( home_url( '/' ) ); ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?php echo esc_attr( $opts['name'] . ' — ' . $opts['category'] ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $opts['hero_text'] ); ?>">
<meta property="og:image" content="<?php echo esc_url( $hero_img ); ?>">
<title><?php echo esc_html( $opts['name'] . ' — ' . $opts['category'] ); ?></title>
<?php if ( function_exists( 'wp_site_icon' ) ) : wp_site_icon(); endif; ?>
<?php echo favicon_link_html( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<link rel="preload" href="<?php echo esc_url( $hero_img ); ?>" as="image" fetchpriority="high">
<link rel="preload" href="<?php echo esc_url( $base_url . 'assets/fonts/Tajawal-Bold.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url( $base_url . 'assets/fonts/Tajawal-Regular.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url( $base_url . 'assets/fonts/Tajawal-Medium.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?php echo esc_url( $base_url . 'assets/storefront.css?ver=' . $ver ); ?>">
<style>:root{ <?php echo css_tokens( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> }</style>
</head>
<body>
<svg class="svg-defs" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
<symbol id="i-logo" viewBox="0 0 48 48"><path d="M24 5C18 16 9 22 9 31c0 7 5 12 11 12 10 0 18-10 20-21-5 6-12 7-16 3-4-4-4-11 0-20Z" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/><path d="M20 35c8-2 11-9 11-17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="35" cy="8" r="2.5" fill="currentColor"/></symbol>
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
<symbol id="i-ring" viewBox="0 0 24 24"><circle cx="12" cy="14.5" r="7"/><path d="m9 7.5-2-3 2-2h6l2 2-2 3"/></symbol>
<symbol id="i-gem" viewBox="0 0 24 24"><path d="m3 9 4.5-5.5h9L21 9l-9 11.5L3 9Zm0 0h18M9 3.5 7.5 9 12 20.5 16.5 9 15 3.5"/></symbol>
<symbol id="i-pendant" viewBox="0 0 24 24"><path d="M3 4c1 6.5 4.8 10 9 10s8-3.5 9-10"/><path d="M12 14c-4.2 4.2-2.6 7.5 0 7.5s4.2-3.3 0-7.5Z"/></symbol>
<symbol id="i-gift" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8c-5.5 0-6.5-4.5-2.8-4.5 1.8 0 2.8 2.5 2.8 4.5Zm0 0c5.5 0 6.5-4.5 2.8-4.5-1.8 0-2.8 2.5-2.8 4.5Z"/></symbol>
<symbol id="i-spark" viewBox="0 0 24 24"><path d="M5 12c3.5-2 5.5-4.5 7-8.5 1.5 4 3.5 6.5 7 8.5-3.5 2-5.5 4.5-7 8.5-1.5-4-3.5-6.5-7-8.5Z"/></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3.5 2"/></symbol>
<symbol id="i-keys" viewBox="0 0 24 24"><circle cx="15.5" cy="8.5" r="5"/><path d="m11.8 12.2-8.3 8.3m3-3-2-2m4.5-1-2-2"/></symbol>
</svg>

<a class="skip" href="#collection">تخطّي إلى المنتجات</a>

<?php if ( '' !== $opts['announcement'] ) : ?>
  <div id="annBar" class="ann-bar" role="region" aria-label="إعلان المتجر">
    <div class="ann-inner wrap">
      <span><?php echo esc_html( $opts['announcement'] ); ?></span>
      <button type="button" id="annClose" class="ann-close" aria-label="إغلاق الشريط"><svg><use href="#i-close"/></svg></button>
    </div>
  </div>
<?php endif; ?>

<header class="top-shell" aria-label="التنقل الرئيسي">
  <div class="topnav wrap">
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="brand" aria-label="<?php echo esc_attr( $opts['name'] . ' ' . $opts['label'] . '، الرئيسية' ); ?>">
      <?php echo $brand_mark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      <span class="brand-word"><b><?php echo esc_html( $opts['name'] ); ?></b><span><?php echo esc_html( $opts['label'] ); ?></span></span>
    </a>
    <nav class="nav-links" aria-label="روابط المتجر">
      <button type="button" data-jump="home" class="is-current">الرئيسية</button>
      <button type="button" data-jump="collection">المنتجات</button>
      <a href="<?php echo esc_url( $account_url ); ?>">حسابي</a>
    </nav>
    <div class="nav-actions">
      <button class="icon-button" id="searchOpen" type="button" aria-label="ابحثي عن قطعة">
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
        <span class="count" id="cartCount"><?php echo (int) $cart['count']; ?></span>
      </button>
    </div>
  </div>
</header>

<main id="home" tabindex="-1">
  <?php if ( $is_admin_user && $coming_soon ) : ?>
    <div class="admin-alert wrap" role="status">
      <span>تنبيه للمدير: وضع «قريباً» في WooCommerce ما زال مفعّلاً وقد يحجب صفحة الدفع عن الزوار.</span>
      <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=atheela_store_go_live' ), 'atheela_store_go_live' ) ); ?>">نشر المتجر الآن</a>
    </div>
  <?php endif; ?>

  <section class="hero wrap" aria-labelledby="heroTitle">
    <div class="hero-card">
      <div class="hero-copy">
        <span class="hero-kicker"><?php echo esc_html( $opts['category'] ); ?></span>
        <h1 id="heroTitle"><?php echo esc_html( $opts['hero_title_1'] ); ?><br><em><?php echo esc_html( $opts['hero_title_2'] ); ?></em></h1>
        <p id="heroText"><?php echo esc_html( $opts['hero_text'] ); ?></p>
        <div class="hero-actions">
          <button class="primary" type="button" data-jump="collection"><?php echo esc_html( $opts['hero_cta'] ); ?></button>
          <button class="hero-link" type="button" id="heroDetail" <?php echo $feature ? '' : 'hidden'; ?>>معاينة أول قطعة</button>
        </div>
      </div>
      <div class="hero-visual" aria-hidden="true">
        <img id="heroImage" src="<?php echo esc_url( $hero_img ); ?>" alt="" fetchpriority="high">
      </div>
    </div>
  </section>

  <section id="collection" tabindex="-1" class="collection wrap" aria-labelledby="collectionTitle">
    <div class="collection-head">
      <div class="collection-title-wrap">
        <h2 id="collectionTitle">المنتجات</h2>
        <span id="resultCount" class="result-count" aria-live="polite"></span>
      </div>
      <label class="sort">
        <span class="sr-only">ترتيب المنتجات</span>
        <select id="sort" aria-label="ترتيب المنتجات">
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
      <button type="button" id="loadMore" class="load-more-btn">عرض المزيد من المنتجات</button>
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
  <div class="wrap footer-bottom">
    <?php if ( ! empty( $pay_badges ) ) : ?>
      <div class="pay-badges" aria-label="وسائل الدفع المفعّلة">
        <?php foreach ( $pay_badges as $badge ) : ?>
          <span><?php echo esc_html( $badge ); ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <p class="footer-meta">
      <?php echo esc_html( $opts['footer_note'] ); ?>
      <?php if ( ! empty( $opts['cr_number'] ) ) : ?>
        <span> · <?php echo esc_html( $opts['cr_number'] ); ?></span>
      <?php endif; ?>
    </p>
  </div>
</footer>

<?php if ( $is_admin_user ) : ?>
  <a class="admin-pill" href="<?php echo esc_url( admin_url( 'admin.php?page=atheela-store' ) ); ?>">⚙ لوحة المتجر</a>
<?php endif; ?>

<!-- Product Detail Modal -->
<dialog id="productDialog" class="product-dialog" aria-labelledby="detailName">
  <div class="detail-layout">
    <div class="detail-media-col">
      <div class="detail-photo">
        <img id="detailImage" alt="">
        <button type="button" class="dialog-close" data-close="productDialog" aria-label="إغلاق تفاصيل القطعة"><svg><use href="#i-close"/></svg></button>
        <span id="detailTag" class="detail-tag" hidden></span>
      </div>
      <div id="detailThumbs" class="detail-thumbs" hidden></div>
    </div>
    <div class="detail-body">
      <div class="detail-meta-row">
        <span class="eyebrow" id="detailCategory"></span>
        <span class="stock-pill" id="detailStock"></span>
      </div>
      <h2 id="detailName"></h2>
      <p id="detailDesc"></p>
      <div class="detail-price" id="detailPrice"></div>
      <div id="detailVariations" class="detail-variations" hidden></div>
      <div class="qty-row">
        <span>الكمية</span>
        <div class="stepper">
          <button type="button" id="qtyMinus" aria-label="إنقاص الكمية"><svg><use href="#i-minus"/></svg></button>
          <output aria-label="الكمية" id="qtyValue">1</output>
          <button type="button" id="qtyPlus" aria-label="زيادة الكمية"><svg><use href="#i-plus"/></svg></button>
        </div>
      </div>
      <small id="detailLimit" role="status"></small>
      <div class="detail-subtotal">
        <span>الإجمالي</span>
        <b id="detailTotal" aria-live="polite"></b>
      </div>
      <div class="detail-actions">
        <button type="button" id="detailAdd" class="primary"><svg><use href="#i-bag"/></svg><span>أضيفي للسلة</span></button>
        <button class="detail-fav icon-button" type="button" id="detailFav" aria-label="حفظ في المفضلة" aria-pressed="false"><svg><use href="#i-heart"/></svg></button>
      </div>
      <div class="detail-links">
        <a id="detailFullLink" class="text-button" href="#">صفحة المنتج الكاملة</a>
        <a id="detailWa" class="wa-link" href="#" target="_blank" rel="noopener" hidden><svg><use href="#i-chat"/></svg><span>استفسري عبر واتساب</span></a>
      </div>
    </div>
  </div>
</dialog>

<!-- Real WooCommerce Cart Drawer -->
<dialog id="cartDialog" class="drawer" aria-labelledby="cartTitle">
  <header class="drawer-head">
    <div><span class="eyebrow">اختياراتكِ</span><h2 id="cartTitle">سلتكِ</h2></div>
    <button type="button" class="dialog-close" data-close="cartDialog" aria-label="إغلاق السلة"><svg><use href="#i-close"/></svg></button>
  </header>
  <div id="shipBar" class="ship-bar" hidden>
    <span id="shipText"></span>
    <div class="ship-track"><div id="shipFill" class="ship-fill"></div></div>
  </div>
  <div class="drawer-content" id="cartItems"></div>
  <div class="drawer-footer" id="cartFooter">
    <form id="couponForm" class="coupon-box" hidden>
      <input id="couponInput" type="text" placeholder="كود الخصم" aria-label="أدخلي كود الخصم" autocomplete="off">
      <button type="submit" id="couponApply">تطبيق</button>
    </form>
    <div id="couponTags" class="coupon-tags" hidden></div>
    <p id="cartMsg" role="status" hidden></p>
    <div id="cartSubtotalRow" class="sub-line is-neutral" hidden>
      <span>المجموع الفرعي</span>
      <b id="cartSubtotal"></b>
    </div>
    <div id="cartShippingRow" class="sub-line is-neutral" hidden>
      <span>الشحن</span>
      <b id="cartShipping"></b>
    </div>
    <div id="cartDiscountRow" class="sub-line" hidden>
      <span>الخصم</span>
      <b id="cartDiscount"></b>
    </div>
    <div class="total-line">
      <span>الإجمالي</span>
      <b id="cartTotal" aria-live="polite">0</b>
    </div>
    <p id="cartTaxNote" class="tax-note" hidden></p>
    <a class="primary full checkout-cta" id="checkoutBtn" href="<?php echo esc_url( $checkout_url ); ?>">إتمام الطلب</a>
    <a class="wa-cart-btn full" id="cartWaBtn" href="#" target="_blank" rel="noopener" hidden><svg><use href="#i-chat"/></svg><span>طلب سريع عبر واتساب</span></a>
    <a class="text-button full center-link" href="<?php echo esc_url( $cart_url ); ?>">عرض صفحة السلة</a>
  </div>
</dialog>

<!-- Favorites Drawer -->
<dialog id="favDialog" class="drawer" aria-labelledby="favTitle">
  <header class="drawer-head">
    <div><span class="eyebrow">قطع محفوظة</span><h2 id="favTitle">المفضلة</h2></div>
    <button type="button" class="dialog-close" data-close="favDialog" aria-label="إغلاق المفضلة"><svg><use href="#i-close"/></svg></button>
  </header>
  <div class="drawer-content" id="favItems"></div>
</dialog>

<!-- Search Modal -->
<dialog id="searchDialog" class="search-dialog" aria-labelledby="searchTitle">
  <header class="drawer-head">
    <h2 id="searchTitle">ما القطعة التي تبحثين عنها؟</h2>
    <button type="button" class="dialog-close" data-close="searchDialog" aria-label="إغلاق البحث"><svg><use href="#i-close"/></svg></button>
  </header>
  <label class="search-field">
    <svg><use href="#i-search"/></svg>
    <input id="searchInput" type="search" placeholder="لؤلؤ، خاتم، هدية..." aria-label="البحث عن قطعة" autocomplete="off">
  </label>
  <div id="searchResults" aria-live="polite" class="search-results"></div>
</dialog>

<!-- Toast -->
<div id="toast" class="toast" role="status" aria-live="polite" hidden>
  <span class="toast-icon"><svg><use href="#i-check"/></svg></span>
  <span id="toastText"></span>
  <button type="button" id="toastCart">عرض السلة</button>
  <button type="button" id="toastClose" aria-label="إغلاق التنبيه"><svg><use href="#i-close"/></svg></button>
</div>

<script type="application/json" id="store-data"><?php echo $store_json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
<script src="<?php echo esc_url( $base_url . 'assets/storefront.js?ver=' . $ver ); ?>" defer></script>
</body>
</html>
