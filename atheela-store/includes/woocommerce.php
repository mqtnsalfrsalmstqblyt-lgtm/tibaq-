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

add_filter( 'body_class', static function ( array $classes ): array {
	if ( ! should_render_storefront() && is_atheela_wc_page() ) {
		$classes[] = 'atheela-wc-page';
	}
	return $classes;
} );

/**
 * Remove GeneratePress blog sidebars on Checkout, Cart, Account, and Single Product pages so forms never overflow.
 */
add_filter( 'generate_sidebar_layout', static function ( string $layout ): string {
	if ( ! should_render_storefront() && is_atheela_wc_page() ) {
		return 'no-sidebar';
	}
	return $layout;
}, 99 );

add_action( 'wp_enqueue_scripts', static function () {
	if ( should_render_storefront() || ! is_atheela_wc_page() ) {
		return;
	}
	$base = plugin_dir_url( PLUGIN_FILE );
	wp_enqueue_style( 'atheela-wc-pages', $base . 'assets/wc-pages.css', [], VERSION );
	wp_add_inline_style( 'atheela-wc-pages', ':root{' . css_tokens() . '}' );
}, 30 );

/**
 * Render the cohesive airy Atheela header at wp_body_open across ALL Classic & Block WooCommerce pages.
 */
function render_wc_header_bar(): void {
	static $printed = false;
	if ( $printed || should_render_storefront() || ! is_atheela_wc_page() ) {
		return;
	}
	$printed     = true;
	$opts        = get_settings();
	$cart_count  = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
	?>
	<header class="atheela-wc-header" dir="rtl" lang="ar" aria-label="رأس متجر أثيلة">
		<div class="atheela-wc-header-inner">
			<a class="atheela-wc-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="atheela-wc-mark" aria-hidden="true">
					<svg viewBox="0 0 48 48" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M24 5C18 16 9 22 9 31c0 7 5 12 11 12 10 0 18-10 20-21-5 6-12 7-16 3-4-4-4-11 0-20Z"/><path d="M20 35c8-2 11-9 11-17" stroke-linecap="round"/><circle cx="35" cy="8" r="2.5" fill="currentColor"/></svg>
				</span>
				<span class="atheela-wc-word">
					<b><?php echo esc_html( $opts['name'] ); ?></b>
					<span><?php echo esc_html( $opts['label'] ); ?></span>
				</span>
			</a>
			<nav class="atheela-wc-nav" aria-label="التنقل السريع">
				<a class="atheela-wc-back" href="<?php echo esc_url( home_url( '/' ) ); ?>">← العودة للمتجر</a>
				<?php if ( ! is_cart() ) : ?>
					<a href="<?php echo esc_url( $cart_url ); ?>">السلة (<?php echo (int) $cart_count; ?>)</a>
				<?php endif; ?>
				<?php if ( ! is_account_page() ) : ?>
					<a href="<?php echo esc_url( $account_url ); ?>">حسابي</a>
				<?php endif; ?>
			</nav>
		</div>
	</header>
	<?php
}

add_action( 'wp_body_open', __NAMESPACE__ . '\\render_wc_header_bar', 5 );
// Fallback for legacy themes that omit wp_body_open()
add_action( 'woocommerce_before_main_content', __NAMESPACE__ . '\\render_wc_header_bar', 5 );

/**
 * Saudi & Gulf Checkout UX polish: optional postcode in SA + Arabic numeral normalization on phone input.
 */
add_filter( 'woocommerce_get_country_locale', static function ( array $locale ): array {
	$opts = get_settings();
	if ( empty( $opts['sa_checkout_ux'] ) ) {
		return $locale;
	}
	$locale['SA']['postcode']['required'] = false;
	$locale['SA']['postcode']['label']    = 'الرمز البريدي (اختياري)';
	return $locale;
}, 20 );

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
