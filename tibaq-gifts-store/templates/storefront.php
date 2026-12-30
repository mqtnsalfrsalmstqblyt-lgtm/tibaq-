<?php
namespace Tibaq\GiftsStore;

defined( 'ABSPATH' ) || exit;

$opts        = get_settings();
$categories  = catalog_categories();
$products    = catalog_products( 120 );
$cart_data   = build_cart_payload();
$policies    = footer_policy_links();
$pay_badges  = ! empty( $opts['show_trust_badges'] ) ? active_payment_badges( $opts ) : [];
$base_url    = plugin_dir_url( PLUGIN_FILE );
$logo_url    = brand_logo_url( $opts ) ?: default_logo_url();
$hero_url    = hero_image_url( $opts );
$letter_url  = letter_image_url();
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
	'letterImg'  => $letter_url,
	'storeName'  => $opts['name'],
];
?>
<!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title><?php echo esc_html( $opts['name'] . ' — ' . $opts['hero_first'] . ' ' . $opts['hero_second'] ); ?></title>
<meta name="description" content="<?php echo esc_attr( $opts['hero_desc'] ); ?>">
<link rel="preload" href="<?php echo esc_url( $base_url . 'assets/fonts/alexandria-ar.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<?php echo favicon_link_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<style>:root{<?php echo css_tokens(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>}</style>
<link rel="stylesheet" href="<?php echo esc_url( $base_url . 'assets/storefront.css?ver=' . rawurlencode( VERSION ) ); ?>">
</head>
<body class="tibaq-store">
<a class="sr-only skip-link" href="#main">تخطَّ إلى المحتوى</a>

<header class="site-header">
	<div class="wrap header-inner">
		<button type="button" class="icon-btn menu-toggle" data-open="tq-menu" aria-label="القائمة">
			<?php echo icon_svg( 'menu', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>

		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<img class="brand-logo" src="<?php echo esc_url( $logo_url ); ?>" width="44" height="44" alt="<?php echo esc_attr( $opts['name'] ); ?>">
			<span class="brand-text">
				<b><?php echo esc_html( $opts['name'] ); ?></b>
				<small dir="ltr"><?php echo esc_html( $opts['label'] ); ?></small>
			</span>
		</a>

		<nav class="nav-links" aria-label="التنقل الرئيسي">
			<a href="#products" class="is-active">المتجر</a>
			<a href="#about"><?php echo esc_html( $opts['about_title'] ); ?></a>
			<a href="#faq">التوصيل والإرجاع</a>
		</nav>

		<div class="search-box" role="search">
			<span class="search-ico" aria-hidden="true"><?php echo icon_svg( 'search', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<input id="tq-search" type="search" placeholder="ابحث عن لعبة أو هدية" aria-label="بحث في المنتجات" autocomplete="off">
			<button type="button" id="tq-search-clear" class="search-clear" aria-label="مسح البحث" hidden><?php echo icon_svg( 'close', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<div id="tq-search-matches" class="search-matches" aria-live="polite" hidden></div>
		</div>

		<div class="header-tools">
			<a class="icon-btn profile-btn" href="<?php echo esc_url( $account_url ); ?>" aria-label="حسابي">
				<?php echo icon_svg( 'account', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
			<button type="button" class="icon-btn badge-btn" data-open="tq-saved" aria-label="المفضلة">
				<?php echo icon_svg( 'heart', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="count" id="tq-saved-count" hidden>0</span>
			</button>
			<button type="button" class="icon-btn badge-btn" data-open="tq-cart" aria-label="سلة التسوق">
				<?php echo icon_svg( 'bag', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="count is-gold" id="tq-cart-count"<?php echo $cart_data['count'] > 0 ? '' : ' hidden'; ?>><?php echo (int) $cart_data['count']; ?></span>
			</button>
		</div>
	</div>
</header>

<main id="main" class="wrap">
	<?php if ( $coming_soon && $is_admin ) : ?>
		<div class="admin-alert" id="tq-coming-soon-bar">
			<span><strong>ملاحظة للمدير:</strong> وضع WooCommerce «قريباً» مفعّل حالياً وقد يحجب المتجر عن الزوار.</span>
			<button type="button" class="admin-alert-btn" id="tq-publish-now">نشر المتجر للجميع الآن</button>
		</div>
	<?php endif; ?>

	<section class="hero" aria-label="الترحيب">
		<img class="hero-img" src="<?php echo esc_url( $hero_url ); ?>" width="2172" height="724" alt="" fetchpriority="high">
		<div class="hero-pitch">
			<h1>
				<?php echo esc_html( $opts['hero_first'] ); ?>
				<span class="hero-highlight">
					<?php echo esc_html( $opts['hero_second'] ); ?>
					<svg viewBox="0 0 150 15" preserveAspectRatio="none" aria-hidden="true"><path d="M3 13Q37 -4 146 6Q151 7 144 9Q56 5 5 15Z" fill="currentColor"/></svg>
				</span>
			</h1>
			<p class="hero-desc"><?php echo esc_html( $opts['hero_desc'] ); ?></p>
			<button type="button" class="cta-btn" data-open="tq-picker">
				<span class="cta-lead-ico"><?php echo icon_svg( 'dice', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span><?php echo esc_html( $opts['hero_cta'] ); ?></span>
				<?php echo icon_svg( 'next', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</section>

	<section class="catalog" id="products" tabindex="-1" aria-label="الألعاب والهدايا">
		<div class="catalog-bar">
			<nav class="cat-tabs" id="tq-cat-tabs" aria-label="فئات المنتجات">
				<button type="button" class="cat-tab is-active" data-cat="0" aria-current="true">الكل</button>
				<?php foreach ( $categories as $cat ) : ?>
					<button type="button" class="cat-tab" data-cat="<?php echo (int) $cat['id']; ?>"><?php echo esc_html( $cat['name'] ); ?></button>
				<?php endforeach; ?>
			</nav>
			<div class="catalog-controls">
				<button type="button" class="filter-trigger" data-open="tq-picker" aria-label="تصفية وترتيب">
					<?php echo icon_svg( 'tune', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>تصفية</span>
				</button>
				<div class="sort-wrap">
					<select id="tq-sort" aria-label="ترتيب المنتجات">
						<option value="">الترتيب الافتراضي</option>
						<option value="asc">الأقل سعراً</option>
						<option value="desc">الأعلى سعراً</option>
						<option value="name">حسب الاسم</option>
					</select>
				</div>
			</div>
		</div>

		<div class="applied-bar" id="tq-applied-bar" hidden></div>

		<div class="product-grid" id="tq-grid">
			<?php
			$total_items = count( $products );
			if ( 0 === $total_items ) :
				?>
				<div class="empty-state">
					<h2>لم تُضف منتجات بعد</h2>
					<p>أضف منتجاتك من WooCommerce أو استورد عينات «هدايا طباق» من لوحة التحكم.</p>
					<?php if ( $is_admin ) : ?>
						<a class="cta-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=tibaq-gifts-store' ) ); ?>">فتح لوحة إدارة طباق</a>
					<?php endif; ?>
				</div>
				<?php
			else :
				foreach ( $products as $idx => $p ) :
					$eager = ( $idx < 4 ) ? 'eager' : 'lazy';
					?>
					<article class="card" data-id="<?php echo (int) $p['id']; ?>">
						<div class="card-media">
							<a class="card-img-link" href="<?php echo esc_url( $p['url'] ); ?>" data-quick-view="<?php echo (int) $p['id']; ?>" aria-label="<?php echo esc_attr( $p['name'] ); ?>">
								<img src="<?php echo esc_url( $p['image'] ); ?>" alt="<?php echo esc_attr( $p['name'] ); ?>" loading="<?php echo esc_attr( $eager ); ?>" decoding="async">
							</a>
							<?php if ( '' !== $p['badgeText'] ) : ?>
								<span class="card-flag <?php echo 'deal' === $p['badgeType'] ? 'is-deal' : 'is-soldout'; ?>"><?php echo esc_html( $p['badgeText'] ); ?></span>
							<?php endif; ?>
							<button type="button" class="fav-btn" data-fav="<?php echo (int) $p['id']; ?>" aria-label="<?php echo esc_attr( 'المفضلة: ' . $p['name'] ); ?>" aria-pressed="false">
								<?php echo icon_svg( 'heart', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						</div>
						<div class="card-body">
							<h3><a href="<?php echo esc_url( $p['url'] ); ?>" data-quick-view="<?php echo (int) $p['id']; ?>"><?php echo esc_html( $p['name'] ); ?></a></h3>
							<?php if ( '' !== $p['specsHtml'] ) : ?>
								<?php echo $p['specsHtml']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php else : ?>
								<small class="card-cat"><?php echo esc_html( $p['catName'] ); ?></small>
							<?php endif; ?>
							<div class="card-buy">
								<div class="card-price"><?php echo $p['priceHtml']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
								<?php if ( $p['isFastAdd'] ) : ?>
									<button type="button" class="add-btn" data-add="<?php echo (int) $p['id']; ?>">
										<?php echo icon_svg( 'plus', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span>أضف</span>
									</button>
								<?php elseif ( $p['isVariable'] && $p['inStock'] ) : ?>
									<button type="button" class="add-btn is-select" data-quick-view="<?php echo (int) $p['id']; ?>">
										<span>اختر الخيار</span>
									</button>
								<?php else : ?>
									<a class="more-link" href="<?php echo esc_url( $p['url'] ); ?>" data-quick-view="<?php echo (int) $p['id']; ?>">التفاصيل <?php echo icon_svg( 'next', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
								<?php endif; ?>
							</div>
						</div>
					</article>
					<?php
				endforeach;
				if ( 0 === ( $total_items % 4 ) || 2 === ( $total_items % 4 ) ) :
					if ( 2 === ( $total_items % 4 ) ) :
						?>
						<section class="greeting-card is-grid-span">
							<img src="<?php echo esc_url( $letter_url ); ?>" width="360" height="360" alt="" loading="lazy">
							<div class="greeting-copy">
								<h2>بخطّ قلبك</h2>
								<p>اكتب إهداءك الآن، وستجده محفوظاً مع طلبك عند الدفع.</p>
								<button type="button" class="cta-btn" data-open="tq-letters">اكتب إهداءك <?php echo icon_svg( 'next', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
							</div>
						</section>
						<?php
					endif;
				endif;
			endif;
			?>
		</div>

		<section class="greeting-card is-standalone" id="tq-standalone-greeting"<?php echo ( $total_items > 0 && 2 === ( $total_items % 4 ) ) ? ' hidden' : ''; ?>>
			<img src="<?php echo esc_url( $letter_url ); ?>" width="360" height="360" alt="" loading="lazy">
			<div class="greeting-copy">
				<h2>بخطّ قلبك</h2>
				<p>اكتب إهداءك الآن، وستجده محفوظاً مع طلبك عند الدفع.</p>
			</div>
			<button type="button" class="cta-btn" data-open="tq-letters">اكتب إهداءك <?php echo icon_svg( 'next', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</section>
	</section>

	<section class="story-section" id="about">
		<div class="story-col">
			<h2><?php echo esc_html( $opts['about_title'] ); ?></h2>
			<p><?php echo esc_html( $opts['about_text'] ); ?></p>
		</div>
		<div class="faq-col" id="faq">
			<h2>قبل أن تطلب</h2>
			<details>
				<summary>كيف أعرف تكلفة التوصيل؟ <?php echo icon_svg( 'plus', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
				<p><?php echo esc_html( $opts['shipping_text'] ); ?></p>
			</details>
			<details>
				<summary>كيف أطلب الاستبدال أو الإرجاع؟ <?php echo icon_svg( 'plus', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
				<p><?php echo esc_html( $opts['return_text'] ); ?></p>
			</details>
			<details>
				<summary>كيف أضيف عبارة إهداء أو تغليف هدية؟ <?php echo icon_svg( 'plus', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
				<p>اكتب رسالتك من بطاقة «بخطّ قلبك» أو من درج السلة (حتى 160 حرفاً)، وستُحفظ في جلستك وتنتقل تلقائياً مع طلبك عند الدفع — ويمكنك أيضاً إضافة تغليف هدايا فاخر من درج السلة.</p>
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
				<a href="<?php echo esc_url( 'mailto:' . $opts['email'] ); ?>">تواصل معنا</a>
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
<dialog id="tq-menu" class="tq-dialog is-drawer is-start" aria-labelledby="tq-menu-title">
	<div class="dialog-head">
		<h2 id="tq-menu-title">القائمة</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<nav class="mobile-nav">
		<a href="#products" data-close>المنتجات</a>
		<a href="#about" data-close><?php echo esc_html( $opts['about_title'] ); ?></a>
		<a href="#faq" data-close>الأسئلة الشائعة</a>
		<a href="<?php echo esc_url( $account_url ); ?>">حسابي</a>
		<a href="<?php echo esc_url( $cart_url ); ?>">سلة التسوق</a>
		<?php if ( ! empty( $opts['whatsapp'] ) ) : ?>
			<a href="<?php echo esc_url( 'https://wa.me/' . $opts['whatsapp'] ); ?>" target="_blank" rel="noopener">تواصل عبر واتساب</a>
		<?php endif; ?>
	</nav>
</dialog>

<!-- Smart Game Picker Drawer -->
<dialog id="tq-picker" class="tq-dialog is-drawer is-end" aria-labelledby="tq-picker-title">
	<div class="dialog-head">
		<h2 id="tq-picker-title">ما الذي يناسبكم؟</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<form id="tq-picker-form" class="picker-form">
		<label>
			<span>الفئة</span>
			<select name="cat">
				<option value="0">كل الفئات</option>
				<?php foreach ( $categories as $cat ) : ?>
					<option value="<?php echo (int) $cat['id']; ?>"><?php echo esc_html( $cat['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label>
			<span>أقصى سعر (<?php echo esc_html( $currency ); ?>)</span>
			<input type="number" name="budget" min="0" step="any" inputmode="decimal" placeholder="أي سعر">
		</label>
		<fieldset>
			<legend>مواصفات اللعبة</legend>
			<label>
				<span>كم عدد اللاعبين؟</span>
				<input type="number" name="players" min="1" max="1440" inputmode="numeric" placeholder="أي عدد">
			</label>
			<label>
				<span>عمر أصغر لاعب (سنة)</span>
				<input type="number" name="age" min="1" max="120" inputmode="numeric" placeholder="أي عمر">
			</label>
			<label>
				<span>أقصى مدة للجولة</span>
				<select name="minutes">
					<option value="">أي مدة</option>
					<option value="15">حتى 15 دقيقة</option>
					<option value="30">حتى 30 دقيقة</option>
					<option value="45">حتى 45 دقيقة</option>
					<option value="60">حتى 60 دقيقة</option>
					<option value="90">حتى 90 دقيقة</option>
					<option value="120">حتى 120 دقيقة</option>
				</select>
			</label>
		</fieldset>
		<label class="check-row"><input type="checkbox" name="available" value="1"><span>المتوفر فقط</span></label>
		<label class="check-row"><input type="checkbox" name="sale" value="1"><span>العروض والخصومات فقط</span></label>
		<label>
			<span>الترتيب</span>
			<select name="sort">
				<option value="">الترتيب الافتراضي</option>
				<option value="asc">الأقل سعراً</option>
				<option value="desc">الأعلى سعراً</option>
				<option value="name">حسب الاسم</option>
			</select>
		</label>
		<div class="picker-actions">
			<button type="submit" class="cta-btn is-full">عرض النتائج <?php echo icon_svg( 'next', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<button type="button" id="tq-picker-reset" class="ghost-btn">مسح الخيارات</button>
		</div>
	</form>
</dialog>

<!-- Interactive Cart Drawer -->
<dialog id="tq-cart" class="tq-dialog is-drawer is-end" aria-labelledby="tq-cart-title">
	<div class="dialog-head">
		<h2 id="tq-cart-title">سلة التسوق</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<div id="tq-cart-body" class="cart-body"></div>
</dialog>

<!-- Favorites Modal -->
<dialog id="tq-saved" class="tq-dialog is-wide" aria-labelledby="tq-saved-title">
	<div class="dialog-head">
		<h2 id="tq-saved-title">المفضلة</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<div id="tq-saved-grid" class="saved-grid" aria-live="polite"></div>
	<small class="dialog-foot-note">تُحفظ المفضلة في متصفحك المحلي حتى 50 منتجاً.</small>
</dialog>

<!-- Gift Card Composer Modal ("بخطّ قلبك") -->
<dialog id="tq-letters" class="tq-dialog" aria-labelledby="tq-letters-title">
	<div class="dialog-head">
		<h2 id="tq-letters-title">كلمات لمن تحب</h2>
		<button type="button" class="icon-btn is-soft" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<p class="dialog-sub">اختر مناسبة أو اكتب رسالتك؛ تُحفظ في جلستك وتنتقل تلقائياً مع طلبك عند الدفع.</p>
	<div class="phrase-chips">
		<button type="button" data-phrase="كل عام وأنت أجمل هدية في حياتنا. أتمنى لك سنة مليئة بالضحكات والمغامرات!">عيد ميلاد</button>
		<button type="button" data-phrase="شكراً لأنك تجعل الأيام العادية مميزة. هذه هدية صغيرة لقلبك الكبير.">شكر</button>
		<button type="button" data-phrase="مبروك هذا الإنجاز! فخور بك، ومتحمّس لكل ما ينتظرك.">تهنئة</button>
		<button type="button" data-phrase="للسهرات التي لا نريدها أن تنتهي، ولضحكاتنا التي لا تُنسى. متى نلعب؟">صداقة</button>
	</div>
	<textarea id="tq-gift-text" rows="4" maxlength="160" aria-label="عبارة الإهداء" placeholder="اكتب هنا أو اختر مناسبة…"><?php echo esc_textarea( $cart_data['giftMessage'] ); ?></textarea>
	<div class="gift-counter" dir="ltr"><span id="tq-gift-chars">0</span> / 160</div>
	<div class="dialog-actions">
		<button type="button" id="tq-gift-save" class="cta-btn">حفظ الإهداء</button>
		<button type="button" id="tq-gift-copy" class="ghost-btn">نسخ النص</button>
	</div>
	<p id="tq-gift-feedback" class="gift-feedback" role="status"></p>
</dialog>

<!-- Product Quick View Modal -->
<dialog id="tq-detail" class="tq-dialog is-wide" aria-labelledby="tq-detail-title">
	<button type="button" class="icon-btn is-soft detail-close" data-close aria-label="إغلاق"><?php echo icon_svg( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	<div id="tq-detail-body" class="detail-body"></div>
</dialog>

<div id="tq-toast" class="toast" role="status" aria-live="polite" hidden></div>
<div id="tq-announce" class="sr-only" aria-live="polite"></div>

<script id="tibaq-boot" type="application/json"><?php echo wp_json_encode( $boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
<script src="<?php echo esc_url( $base_url . 'assets/storefront.js?ver=' . rawurlencode( VERSION ) ); ?>" defer></script>
</body>
</html>
