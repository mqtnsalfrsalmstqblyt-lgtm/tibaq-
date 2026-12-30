<?php
namespace Rawnaq\Store;

defined( 'ABSPATH' ) || exit;

$opts        = get_settings();
$categories  = catalog_categories();
$products    = catalog_products( 120 );
$cart_data   = build_cart_payload();
$policies    = footer_policy_links();
$pay_badges  = ! empty( $opts['show_trust_badges'] ) ? active_payment_badges() : [];
$base_url    = plugin_dir_url( PLUGIN_FILE );
$logo_url    = brand_logo_url( $opts ) ?: default_logo_url();
$hero_url    = hero_image_url( $opts );
$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
$coming_soon = ( 'yes' === get_option( 'woocommerce_coming_soon', 'no' ) );
$is_admin    = current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
$currency    = currency_symbol_plain();

$boot = [
	'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
	'nonce'      => wp_create_nonce( NONCE_ACT ),
	'homeUrl'    => home_url( '/' ),
	'currency'   => $currency,
	'categories' => $categories,
	'products'   => $products,
	'cart'       => $cart_data,
	'storeName'  => $opts['name'],
];
?>
<!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title><?php echo esc_html( $opts['name'] . ' — ' . $opts['subtitle'] ); ?></title>
<meta name="description" content="<?php echo esc_attr( $opts['hero_desc'] ); ?>">
<link rel="preload" href="<?php echo esc_url( $base_url . 'assets/fonts/beiruti-arabic.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url( $base_url . 'assets/fonts/Tajawal-Regular.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<?php echo favicon_link_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<style>:root{<?php echo css_tokens(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>}</style>
<link rel="stylesheet" href="<?php echo esc_url( $base_url . 'assets/storefront.css?ver=' . rawurlencode( VERSION ) ); ?>">
</head>
<body class="rawnaq-store">
<a class="sr-only skip-link" href="#main">تخطّي إلى المحتوى</a>

<header class="site-header">
	<div class="wrap header-inner">
		<button type="button" class="icon-btn menu-toggle" data-open="rn-menu" aria-label="القائمة">
			<?php echo icon_svg( 'menu', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>

		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<img class="brand-logo" src="<?php echo esc_url( $logo_url ); ?>" width="42" height="42" alt="<?php echo esc_attr( $opts['name'] ); ?>">
			<span class="brand-text">
				<b><?php echo esc_html( $opts['name'] ); ?></b>
				<small dir="ltr"><?php echo esc_html( $opts['label'] ); ?></small>
			</span>
		</a>

		<nav class="nav-links" aria-label="التنقل الرئيسي">
			<a href="#products" class="is-active">التشكيلة</a>
			<a href="#about"><?php echo esc_html( $opts['about_title'] ); ?></a>
			<button type="button" data-open="rn-ring-guide">دليل مقاس الخاتم</button>
			<a href="#faq">الشحن والعناية</a>
		</nav>

		<div class="search-box" role="search">
			<span class="search-ico" aria-hidden="true"><?php echo icon_svg( 'search', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<input id="rn-search" type="search" placeholder="ابحثي عن أقراط، عقد، سوار أو خاتم…" aria-label="بحث في القطع" autocomplete="off">
			<button type="button" id="rn-search-clear" class="search-clear" aria-label="مسح البحث" hidden><?php echo icon_svg( 'close', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<div id="rn-search-matches" class="search-matches" aria-live="polite" hidden></div>
		</div>

		<div class="header-tools">
			<a class="icon-btn profile-btn" href="<?php echo esc_url( $account_url ); ?>" aria-label="حسابي">
				<?php echo icon_svg( 'account', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
			<button type="button" class="icon-btn badge-btn" data-open="rn-saved" aria-label="المفضلة">
				<?php echo icon_svg( 'heart', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="count" id="rn-saved-count" hidden>0</span>
			</button>
			<button type="button" class="icon-btn badge-btn" data-open="rn-cart" aria-label="سلة التسوق">
				<?php echo icon_svg( 'bag', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="count is-brand" id="rn-cart-count"<?php echo $cart_data['count'] > 0 ? '' : ' hidden'; ?>><?php echo (int) $cart_data['count']; ?></span>
			</button>
		</div>
	</div>
</header>

<main id="main" class="wrap">
	<?php if ( $coming_soon && $is_admin ) : ?>
		<div class="admin-alert" id="rn-coming-soon-bar">
			<span><strong>ملاحظة للمدير:</strong> وضع WooCommerce «قريباً» مفعّل حالياً وقد يحجب المتجر عن الزوار.</span>
			<button type="button" class="admin-alert-btn" id="rn-publish-now">نشر المتجر للجميع الآن</button>
		</div>
	<?php endif; ?>

	<section class="hero" aria-label="الترحيب">
		<img class="hero-img" src="<?php echo esc_url( $hero_url ); ?>" width="1600" height="600" alt="" fetchpriority="high">
		<div class="hero-overlay"></div>
		<div class="hero-pitch">
			<span class="hero-eyebrow"><?php echo esc_html( $opts['hero_eyebrow'] ); ?></span>
			<h1><?php echo esc_html( $opts['hero_title'] ); ?></h1>
			<p class="hero-desc"><?php echo esc_html( $opts['hero_desc'] ); ?></p>
			<div class="hero-actions">
				<a class="cta-btn" href="#products">
					<span><?php echo esc_html( $opts['hero_cta'] ); ?></span>
					<?php echo icon_svg( 'next', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
				<button type="button" class="ghost-hero-btn" data-open="rn-ring-guide">
					<?php echo icon_svg( 'ruler', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>مقاس الخاتم</span>
				</button>
			</div>
		</div>
	</section>

	<section class="catalog" id="products" tabindex="-1" aria-label="تشكيلة رونق">
		<div class="catalog-bar">
			<nav class="cat-tabs" id="rn-cat-tabs" aria-label="أقسام الإكسسوارات">
				<button type="button" class="cat-tab is-active" data-cat="0" aria-current="true">كل القطع</button>
				<?php foreach ( $categories as $cat ) : ?>
					<button type="button" class="cat-tab" data-cat="<?php echo (int) $cat['id']; ?>"><?php echo esc_html( $cat['name'] ); ?></button>
				<?php endforeach; ?>
			</nav>
			<div class="catalog-controls">
				<div class="sort-wrap">
					<select id="rn-sort" aria-label="ترتيب القطع">
						<option value="">ترتيب: مختاراتنا</option>
						<option value="asc">الأقل سعراً</option>
						<option value="desc">الأعلى سعراً</option>
						<option value="sale">العروض أولاً</option>
						<option value="name">حسب الاسم</option>
					</select>
				</div>
			</div>
		</div>

		<div class="product-grid" id="rn-grid">
			<?php if ( empty( $products ) ) : ?>
				<div class="empty-state">
					<h2>نعمل على تجهيز تشكيلة رونق</h2>
					<p>أضيفي قطعكِ من WooCommerce أو استوردي تشكيلة العرض من لوحة «متجر رونق».</p>
					<?php if ( $is_admin ) : ?>
						<a class="cta-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=rawnaq-store' ) ); ?>">فتح لوحة إدارة رونق</a>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<?php foreach ( $products as $idx => $p ) : ?>
					<?php $eager = ( $idx < 4 ) ? 'eager' : 'lazy'; ?>
					<article class="card" data-id="<?php echo (int) $p['id']; ?>">
						<div class="card-media">
							<a class="card-img-link" href="<?php echo esc_url( $p['url'] ); ?>" data-quick-view="<?php echo (int) $p['id']; ?>" aria-label="<?php echo esc_attr( $p['name'] ); ?>">
								<img src="<?php echo esc_url( $p['image'] ); ?>" alt="<?php echo esc_attr( $p['name'] ); ?>" loading="<?php echo esc_attr( $eager ); ?>" decoding="async">
							</a>
							<?php if ( '' !== $p['badgeText'] ) : ?>
								<span class="card-flag <?php echo 'deal' === $p['badgeType'] ? 'is-deal' : 'is-soldout'; ?>"><?php echo esc_html( $p['badgeText'] ); ?></span>
							<?php endif; ?>
							<button type="button" class="fav-btn" data-fav="<?php echo (int) $p['id']; ?>" aria-label="<?php echo esc_attr( 'المفضلة: ' . $p['name'] ); ?>" aria-pressed="false">
								<?php echo icon_svg( 'heart', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						</div>
						<div class="card-body">
							<small class="card-cat"><?php echo esc_html( $p['catName'] ); ?></small>
							<h3><a href="<?php echo esc_url( $p['url'] ); ?>" data-quick-view="<?php echo (int) $p['id']; ?>"><?php echo esc_html( $p['name'] ); ?></a></h3>
							<div class="card-buy">
								<div class="card-price"><?php echo $p['priceHtml']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
								<?php if ( $p['isFastAdd'] ) : ?>
									<button type="button" class="add-btn" data-add="<?php echo (int) $p['id']; ?>">
										<?php echo icon_svg( 'plus', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span>أضيفي</span>
									</button>
								<?php elseif ( $p['isVariable'] && $p['inStock'] ) : ?>
									<button type="button" class="add-btn is-select" data-quick-view="<?php echo (int) $p['id']; ?>">
										<span>اختاري المقاس</span>
									</button>
								<?php else : ?>
									<a class="more-link" href="<?php echo esc_url( $p['url'] ); ?>" data-quick-view="<?php echo (int) $p['id']; ?>">التفاصيل</a>
								<?php endif; ?>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</section>

	<section class="gift-banner">
		<div class="gift-banner-copy">
			<span class="gift-kicker"><?php echo icon_svg( 'gift', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> تغليف رونق المخملي</span>
			<h2>تُهدين قطعةً لمن تحبّين؟</h2>
			<p>اكتبي عبارتكِ الخاصة الآن لتُرفق في بطاقة أنيقة داخل العلبة المخملية وتنتقل تلقائياً مع طلبكِ.</p>
		</div>
		<button type="button" class="cta-btn" data-open="rn-letters">اكتبي بطاقة الإهداء <?php echo icon_svg( 'next', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</section>

	<section class="story-section" id="about">
		<div class="story-col">
			<h2><?php echo esc_html( $opts['about_title'] ); ?></h2>
			<p><?php echo esc_html( $opts['about_text'] ); ?></p>
		</div>
		<div class="faq-col" id="faq">
			<h2>الشحن والعناية بالقطع</h2>
			<details>
				<summary>كم يستغرق التغليف والشحن؟ <?php echo icon_svg( 'plus', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
				<p><?php echo esc_html( $opts['shipping_text'] ); ?></p>
			</details>
			<details>
				<summary>كيف أختار مقاس الخاتم الصحيح؟ <?php echo icon_svg( 'plus', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
				<p>استخدمي حاسبة مقاس الخاتم الذكية (بالمحيط أو القطر بالملم) لتحصلي على مقاسكِ الدقيق بين 5 و9 وتطبيقه فوراً عند الاختيار.</p>
			</details>
			<details>
				<summary>ما هي سياسة الاستبدال والإرجاع؟ <?php echo icon_svg( 'plus', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
				<p><?php echo esc_html( $opts['return_text'] ); ?></p>
			</details>
		</div>
	</section>
</main>

<footer class="site-footer">
	<div class="wrap footer-top">
		<a class="brand is-light" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<img class="brand-logo" src="<?php echo esc_url( $logo_url ); ?>" width="40" height="40" alt="<?php echo esc_attr( $opts['name'] ); ?>">
			<span class="brand-text">
				<b><?php echo esc_html( $opts['name'] ); ?></b>
				<small dir="ltr"><?php echo esc_html( $opts['label'] ); ?></small>
			</span>
		</a>
		<nav class="footer-links" aria-label="روابط المتجر والسياسات">
			<a href="<?php echo esc_url( $account_url ); ?>">حسابي</a>
			<a href="<?php echo esc_url( $cart_url ); ?>">السلة</a>
			<?php foreach ( $policies as $pol ) : ?>
				<a href="<?php echo esc_url( $pol['url'] ); ?>"><?php echo esc_html( $pol['title'] ); ?></a>
			<?php endforeach; ?>
			<?php if ( ! empty( $opts['whatsapp'] ) ) : ?>
				<a href="<?php echo esc_url( 'https://wa.me/' . $opts['whatsapp'] ); ?>" target="_blank" rel="noopener">واتساب</a>
			<?php endif; ?>
			<?php if ( is_email( $opts['email'] ) ) : ?>
				<a href="<?php echo esc_url( 'mailto:' . $opts['email'] ); ?>">تواصلي معنا</a>
			<?php endif; ?>
		</nav>
	</div>
	<div class="wrap footer-bottom">
		<?php if ( ! empty( $pay_badges ) ) : ?>
			<div class="pay-badges" aria-label="وسائل الدفع المفعّلة">
				<?php foreach ( $pay_badges as $b ) : ?>
					<span><?php echo esc_html( $b ); ?></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<small class="footer-copy">
			<?php echo esc_html( $opts['footer_note'] ); ?>
			<?php if ( ! empty( $opts['cr_number'] ) ) : ?>
				<span> · <?php echo esc_html( $opts['cr_number'] ); ?></span>
			<?php endif; ?>
		</small>
	</div>
</footer>

<!-- Mobile Menu Drawer -->
<dialog id="rn-menu" class="rn-dialog is-drawer is-start" aria-labelledby="rn-menu-title">
	<div class="dialog-head">
		<h2 id="rn-menu-title">القائمة</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<nav class="mobile-nav">
		<a href="#products" data-close>تشكيلة الإكسسوارات</a>
		<button type="button" data-open="rn-ring-guide">حاسبة مقاس الخاتم</button>
		<button type="button" data-open="rn-letters">بطاقة الإهداء</button>
		<a href="#about" data-close><?php echo esc_html( $opts['about_title'] ); ?></a>
		<a href="#faq" data-close>الشحن والعناية</a>
		<a href="<?php echo esc_url( $account_url ); ?>">حسابي</a>
		<a href="<?php echo esc_url( $cart_url ); ?>">سلة التسوق</a>
		<?php if ( ! empty( $opts['whatsapp'] ) ) : ?>
			<a href="<?php echo esc_url( 'https://wa.me/' . $opts['whatsapp'] ); ?>" target="_blank" rel="noopener">تواصلي عبر واتساب</a>
		<?php endif; ?>
	</nav>
</dialog>

<!-- Interactive Cart Drawer -->
<dialog id="rn-cart" class="rn-dialog is-drawer is-end" aria-labelledby="rn-cart-title">
	<div class="dialog-head">
		<h2 id="rn-cart-title">سلة التسوق</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<div id="rn-cart-body" class="cart-body"></div>
</dialog>

<!-- Favorites Modal -->
<dialog id="rn-saved" class="rn-dialog is-wide" aria-labelledby="rn-saved-title">
	<div class="dialog-head">
		<h2 id="rn-saved-title">المفضلة</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<div id="rn-saved-grid" class="saved-grid" aria-live="polite"></div>
	<small class="dialog-foot-note">تُحفظ المفضلة في متصفحكِ المحلي حتى 50 قطعة.</small>
</dialog>

<!-- Gift Card Composer Modal -->
<dialog id="rn-letters" class="rn-dialog" aria-labelledby="rn-letters-title">
	<div class="dialog-head">
		<h2 id="rn-letters-title">بطاقة إهداء رونق</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<p class="dialog-sub">اختاري مناسبة أو اكتبي كلماتكِ؛ تُحفظ في جلستكِ وتنتقل تلقائياً مع طلبكِ عند الدفع.</p>
	<div class="phrase-chips">
		<button type="button" data-phrase="لأنكِ تستحقين كل ما هو ناعم وراقٍ، أتمنى أن تزيد هذه القطعة إطلالتكِ إشراقاً.">تقدير</button>
		<button type="button" data-phrase="كل عام وأنتِ أجمل وأقرب إلى القلب، سنة سعيدة تليق بكِ!">عيد ميلاد</button>
		<button type="button" data-phrase="ألف مبروك هذا التميّز الجميل، دمتِ متألقة دائماً.">تهنئة</button>
		<button type="button" data-phrase="هدية صغيرة تعبّر عن محبة كبيرة، لتبقى ذكرى جميلة معكِ.">محبة</button>
	</div>
	<textarea id="rn-gift-text" rows="4" maxlength="160" aria-label="عبارة بطاقة الإهداء" placeholder="اكتبي هنا أو اختاري مناسبة…"><?php echo esc_textarea( $cart_data['giftMessage'] ); ?></textarea>
	<div class="gift-counter" dir="ltr"><span id="rn-gift-chars">0</span> / 160</div>
	<div class="dialog-actions">
		<button type="button" id="rn-gift-save" class="cta-btn">حفظ البطاقة</button>
		<button type="button" id="rn-gift-copy" class="ghost-btn">نسخ النص</button>
	</div>
	<p id="rn-gift-feedback" class="gift-feedback" role="status"></p>
</dialog>

<!-- Smart Ring Size Calculator Modal -->
<dialog id="rn-ring-guide" class="rn-dialog" aria-labelledby="rn-ring-title">
	<div class="dialog-head">
		<h2 id="rn-ring-title">حاسبة ودليل مقاس الخاتم</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<p class="dialog-sub">لفّي شريطاً ورقياً حول الإصبع وقيسي طوله بالملم (المحيط)، أو قيسي القطر الداخلي لخاتم يناسبكِ.</p>
	<div class="ring-calc-grid">
		<label>
			<span>طريقة القياس</span>
			<select id="rn-ring-mode">
				<option value="circ">محيط الإصبع (ملم)</option>
				<option value="diam">القطر الداخلي للخاتم (ملم)</option>
			</select>
		</label>
		<label>
			<span>القياس بالملم</span>
			<input id="rn-ring-val" type="number" min="14" max="66" step="0.5" value="54.4" inputmode="decimal">
		</label>
	</div>
	<div class="ring-rec-box" id="rn-ring-rec">
		<span>المقاس المقترح لكِ: <strong id="rn-ring-out">7</strong> (محيط 54.4 ملم · قطر 17.3 ملم)</span>
		<button type="button" class="cta-btn is-sm" id="rn-ring-apply" hidden>تطبيق مقاس 7</button>
	</div>
	<table class="ring-table" aria-label="جدول مقاسات الخواتم">
		<thead><tr><th>المقاس (US)</th><th>المحيط (ملم)</th><th>القطر الداخلي (ملم)</th></tr></thead>
		<tbody id="rn-ring-rows">
			<tr data-size="5"><td>5</td><td>49.3</td><td>15.7</td></tr>
			<tr data-size="6"><td>6</td><td>51.9</td><td>16.5</td></tr>
			<tr data-size="7" class="is-rec"><td>7</td><td>54.4</td><td>17.3</td></tr>
			<tr data-size="8"><td>8</td><td>57.0</td><td>18.1</td></tr>
			<tr data-size="9"><td>9</td><td>59.5</td><td>18.9</td></tr>
		</tbody>
	</table>
</dialog>

<!-- Product Quick View Modal -->
<dialog id="rn-detail" class="rn-dialog is-wide" aria-labelledby="rn-detail-title">
	<button type="button" class="icon-btn is-soft detail-close" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	<div id="rn-detail-body" class="detail-body"></div>
</dialog>

<div id="rn-toast" class="toast" role="status" aria-live="polite" hidden></div>
<div id="rn-announce" class="sr-only" aria-live="polite"></div>

<script id="rawnaq-boot" type="application/json"><?php echo wp_json_encode( $boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
<script src="<?php echo esc_url( $base_url . 'assets/storefront.js?ver=' . rawurlencode( VERSION ) ); ?>" defer></script>
</body>
</html>
