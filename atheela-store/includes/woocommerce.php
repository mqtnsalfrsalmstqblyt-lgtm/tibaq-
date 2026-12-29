<?php
namespace Tibaq\Atheela\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Determine whether current request is a standard WooCommerce page (Cart, Checkout, Account, Single Product, Archive).
 */
function is_atheela_wc_page(): bool {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return false;
	}
	$opts = get_settings();
	if ( empty( $opts['skin_wc_pages'] ) ) {
		return false;
	}
	return ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
		|| ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() );
}

/**
 * Determine whether current request is one of the store's legal/policy pages (Shipping, Returns, Terms, Privacy).
 */
function is_atheela_policy_page(): bool {
	if ( ! is_page() ) {
		return false;
	}
	$opts = get_settings();
	if ( empty( $opts['skin_wc_pages'] ) ) {
		return false;
	}
	$slugs = [ 'shipping-delivery', 'returns-exchange', 'terms-conditions', 'privacy-policy' ];
	if ( is_page( $slugs ) ) {
		return true;
	}
	$qid = (int) get_queried_object_id();
	return $qid > 0 && in_array( $qid, policy_page_ids(), true );
}

/**
 * Any WooCommerce or store policy page that should wear the unified Atheela brand chrome.
 */
function is_atheela_branded_page(): bool {
	return is_atheela_wc_page() || is_atheela_policy_page();
}

add_filter( 'body_class', static function ( array $classes ): array {
	if ( ! should_render_storefront() && is_atheela_branded_page() ) {
		$classes[] = 'atheela-wc-page';
		if ( is_atheela_policy_page() ) {
			$classes[] = 'atheela-policy-page';
		}
	}
	return $classes;
} );

/**
 * Replace default site title (e.g. "Level Knot") with configured store name on WooCommerce & policy pages.
 */
add_filter( 'document_title_parts', static function ( array $parts ): array {
	if ( ! should_render_storefront() && is_atheela_branded_page() ) {
		$opts          = get_settings();
		$parts['site'] = $opts['name'];
	}
	return $parts;
}, 20 );

/**
 * Remove GeneratePress blog sidebars on Checkout, Cart, Account, Single Product, and Policy pages.
 */
add_filter( 'generate_sidebar_layout', static function ( string $layout ): string {
	if ( ! should_render_storefront() && is_atheela_branded_page() ) {
		return 'no-sidebar';
	}
	return $layout;
}, 99 );

/**
 * Output branded inline SVG favicon on WooCommerce & policy pages when no WordPress Site Icon is set.
 */
add_action( 'wp_head', static function () {
	if ( should_render_storefront() || ! is_atheela_branded_page() ) {
		return;
	}
	$fav = favicon_link_html();
	if ( '' !== $fav ) {
		echo $fav . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}, 5 );

add_action( 'wp_enqueue_scripts', static function () {
	if ( should_render_storefront() || ! is_atheela_branded_page() ) {
		return;
	}
	$base = plugin_dir_url( PLUGIN_FILE );
	wp_enqueue_style( 'atheela-wc-pages', $base . 'assets/wc-pages.css', [], VERSION );
	wp_add_inline_style( 'atheela-wc-pages', ':root{' . css_tokens() . '}' );
}, 30 );

/**
 * Render clean brand mark (uploaded logo image or signature SVG emblem).
 */
function render_brand_mark_html( array $opts ): string {
	$logo = brand_logo_url( $opts );
	if ( '' !== $logo ) {
		return '<span class="atheela-wc-mark is-img"><img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $opts['name'] ) . '"></span>';
	}
	return '<span class="atheela-wc-mark" aria-hidden="true"><svg viewBox="0 0 48 48" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M24 5C18 16 9 22 9 31c0 7 5 12 11 12 10 0 18-10 20-21-5 6-12 7-16 3-4-4-4-11 0-20Z"/><path d="M20 35c8-2 11-9 11-17" stroke-linecap="round"/><circle cx="35" cy="8" r="2.5" fill="currentColor"/></svg></span>';
}

/**
 * Render the cohesive airy Atheela header across ALL Classic, Block WooCommerce, and Policy pages.
 */
function render_wc_header_bar(): void {
	static $printed = false;
	if ( $printed || should_render_storefront() || ! is_atheela_branded_page() ) {
		return;
	}
	$printed     = true;
	$opts        = get_settings();
	$cart_count  = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
	$on_cart     = function_exists( 'is_cart' ) && is_cart();
	$on_account  = function_exists( 'is_account_page' ) && is_account_page();
	?>
	<header class="atheela-wc-header" dir="rtl" lang="ar" aria-label="رأس المتجر">
		<div class="atheela-wc-header-inner">
			<a class="atheela-wc-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo render_brand_mark_html( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="atheela-wc-word">
					<b><?php echo esc_html( $opts['name'] ); ?></b>
					<span><?php echo esc_html( $opts['label'] ); ?></span>
				</span>
			</a>
			<nav class="atheela-wc-nav" aria-label="التنقل السريع">
				<a class="atheela-wc-back" href="<?php echo esc_url( home_url( '/' ) ); ?>">← العودة للمتجر</a>
				<?php if ( ! $on_cart ) : ?>
					<a href="<?php echo esc_url( $cart_url ); ?>">السلة (<?php echo (int) $cart_count; ?>)</a>
				<?php endif; ?>
				<?php if ( ! $on_account ) : ?>
					<a href="<?php echo esc_url( $account_url ); ?>">حسابي</a>
				<?php endif; ?>
			</nav>
		</div>
	</header>
	<?php
}

add_action( 'wp_body_open', __NAMESPACE__ . '\\render_wc_header_bar', 5 );
add_action( 'woocommerce_before_main_content', __NAMESPACE__ . '\\render_wc_header_bar', 5 );

/**
 * Render the cohesive branded Atheela footer on WooCommerce & Store Policy pages.
 */
function render_wc_footer_bar(): void {
	if ( should_render_storefront() || ! is_atheela_branded_page() ) {
		return;
	}
	$opts        = get_settings();
	$policies    = footer_policy_links();
	$pay_badges  = ! empty( $opts['show_trust_badges'] ) ? active_payment_badges( $opts ) : [];
	$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
	?>
	<footer class="atheela-wc-footer" dir="rtl" lang="ar">
		<div class="atheela-wc-footer-inner">
			<a class="atheela-wc-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo render_brand_mark_html( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="atheela-wc-word">
					<b><?php echo esc_html( $opts['name'] ); ?></b>
					<span><?php echo esc_html( $opts['label'] ); ?></span>
				</span>
			</a>
			<nav class="atheela-wc-footer-links" aria-label="روابط المتجر والسياسات">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">المتجر</a>
				<a href="<?php echo esc_url( $cart_url ); ?>">السلة</a>
				<a href="<?php echo esc_url( $account_url ); ?>">حسابي</a>
				<?php foreach ( $policies as $p ) : ?>
					<a href="<?php echo esc_url( $p['url'] ); ?>"><?php echo esc_html( $p['title'] ); ?></a>
				<?php endforeach; ?>
				<?php if ( ! empty( $opts['whatsapp'] ) ) : ?>
					<a href="<?php echo esc_url( 'https://wa.me/' . $opts['whatsapp'] ); ?>" target="_blank" rel="noopener">واتساب</a>
				<?php endif; ?>
			</nav>
		</div>
		<?php if ( ! empty( $pay_badges ) || ! empty( $opts['cr_number'] ) || ! empty( $opts['footer_note'] ) ) : ?>
			<div class="atheela-wc-footer-bottom">
				<?php if ( ! empty( $pay_badges ) ) : ?>
					<div class="atheela-pay-badges" aria-label="وسائل الدفع المفعّلة">
						<?php foreach ( $pay_badges as $badge ) : ?>
							<span><?php echo esc_html( $badge ); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<p class="atheela-wc-copy">
					<?php echo esc_html( $opts['footer_note'] ); ?>
					<?php if ( ! empty( $opts['cr_number'] ) ) : ?>
						<span> · <?php echo esc_html( $opts['cr_number'] ); ?></span>
					<?php endif; ?>
				</p>
			</div>
		<?php endif; ?>
	</footer>
	<?php
}
add_action( 'wp_footer', __NAMESPACE__ . '\\render_wc_footer_bar', 20 );

/**
 * Ensure crisp Arabic currency spacing (e.g. "334.00 ر.س") across Classic & WooCommerce Blocks Store API.
 */
add_filter( 'option_woocommerce_currency_pos', static function ( $pos ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $pos;
	}
	$opts = get_settings();
	if ( empty( $opts['sa_checkout_ux'] ) ) {
		return $pos;
	}
	$currency = get_option( 'woocommerce_currency', 'SAR' );
	$arabic_currencies = [ 'SAR', 'AED', 'KWD', 'QAR', 'BHD', 'OMR', 'EGP', 'JOD', 'YER' ];
	if ( in_array( $currency, $arabic_currencies, true ) && in_array( $pos, [ 'left', 'right' ], true ) ) {
		return 'right_space';
	}
	return $pos;
}, 20 );

/**
 * GCC & Saudi Checkout UX polish:
 * - Make postcode & state optional cleanly (never hardcode "(اختياري)" in label so Blocks does not duplicate it).
 * - Prevents premature red validation error on empty state in Saudi Arabia / GCC.
 */
add_filter( 'woocommerce_get_country_locale', static function ( array $locale ): array {
	$opts = get_settings();
	if ( empty( $opts['sa_checkout_ux'] ) ) {
		return $locale;
	}
	foreach ( [ 'SA', 'AE', 'KW', 'QA', 'BH', 'OM' ] as $cc ) {
		if ( ! isset( $locale[ $cc ] ) || ! is_array( $locale[ $cc ] ) ) {
			$locale[ $cc ] = [];
		}
		$locale[ $cc ]['postcode'] = array_merge(
			$locale[ $cc ]['postcode'] ?? [],
			[ 'required' => false ]
		);
		$locale[ $cc ]['state'] = array_merge(
			$locale[ $cc ]['state'] ?? [],
			[ 'required' => false ]
		);
	}
	return $locale;
}, 20 );

add_filter( 'woocommerce_default_address_fields', static function ( array $fields ): array {
	$opts = get_settings();
	if ( empty( $opts['sa_checkout_ux'] ) ) {
		return $fields;
	}
	$base = function_exists( 'wc_get_base_location' ) ? ( wc_get_base_location()['country'] ?? 'SA' ) : 'SA';
	if ( in_array( $base, [ 'SA', 'AE', 'KW', 'QA', 'BH', 'OM' ], true ) ) {
		if ( isset( $fields['postcode'] ) ) {
			$fields['postcode']['required'] = false;
		}
		if ( isset( $fields['state'] ) ) {
			$fields['state']['required'] = false;
		}
	}
	return $fields;
}, 20 );

/**
 * Clear stale non-matching default customer state when base country has no states (prevents red state error on checkout load).
 */
add_action( 'woocommerce_checkout_init', static function () {
	$opts = get_settings();
	if ( empty( $opts['sa_checkout_ux'] ) || ! function_exists( 'WC' ) || ! WC()->customer ) {
		return;
	}
	$country = WC()->customer->get_billing_country();
	$states  = WC()->countries ? WC()->countries->get_states( $country ) : [];
	if ( empty( $states ) ) {
		if ( '' !== WC()->customer->get_billing_state() && strlen( WC()->customer->get_billing_state() ) <= 3 ) {
			WC()->customer->set_billing_state( '' );
		}
		if ( '' !== WC()->customer->get_shipping_state() && strlen( WC()->customer->get_shipping_state() ) <= 3 ) {
			WC()->customer->set_shipping_state( '' );
		}
	}
} );

add_action( 'wp_footer', static function () {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	$opts = get_settings();
	if ( empty( $opts['sa_checkout_ux'] ) ) {
		return;
	}
	?>
	<script>
	(function(){
		var map = {'٠':'0','١':'1','٢':'2','٣':'3','٤':'4','٥':'5','٦':'6','٧':'7','٨':'8','٩':'9'};
		document.addEventListener('input', function(e){
			var el = e.target;
			if (!el || !el.name || el.name.indexOf('phone') === -1) return;
			var next = el.value.replace(/[٠-٩]/g, function(d){ return map[d] || d; });
			if (next !== el.value) el.value = next;
		});
	})();
	</script>
	<?php
}, 30 );
