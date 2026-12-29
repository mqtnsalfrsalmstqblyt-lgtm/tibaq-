<?php
namespace Falulah\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Determine whether current request is a standard WooCommerce page.
 */
function is_falulah_wc_page(): bool {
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
 * Determine whether current request is one of the store's legal/policy pages.
 */
function is_falulah_policy_page(): bool {
	if ( ! is_page() ) {
		return false;
	}
	$opts = get_settings();
	if ( empty( $opts['skin_wc_pages'] ) ) {
		return false;
	}
	if ( is_page( [ 'shipping-delivery', 'returns-exchange', 'terms-conditions', 'privacy-policy' ] ) ) {
		return true;
	}
	$qid = (int) get_queried_object_id();
	return $qid > 0 && in_array( $qid, policy_page_ids(), true );
}

function is_falulah_branded_page(): bool {
	return is_falulah_wc_page() || is_falulah_policy_page();
}

/**
 * Security & Transactional Cache Isolation (private, no-store & noindex ONLY on transactional endpoints).
 */
add_action( 'send_headers', static function (): void {
	if ( is_admin() || headers_sent() ) {
		return;
	}
	header( 'X-Frame-Options: SAMEORIGIN' );
	if ( ! function_exists( 'WC' ) ) {
		return;
	}
	$is_transactional = ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() )
		|| ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() );
	if ( $is_transactional ) {
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
}, 20 );

add_filter( 'body_class', static function ( array $classes ): array {
	if ( ! should_render_storefront() && is_falulah_branded_page() ) {
		$classes[] = 'falulah-wc-page';
		if ( is_falulah_policy_page() ) {
			$classes[] = 'falulah-policy-page';
		}
	}
	return $classes;
} );

add_filter( 'document_title_parts', static function ( array $parts ): array {
	if ( ! should_render_storefront() && is_falulah_branded_page() ) {
		$opts          = get_settings();
		$parts['site'] = $opts['name'];
	}
	return $parts;
}, 20 );

add_filter( 'generate_sidebar_layout', static function ( string $layout ): string {
	if ( ! should_render_storefront() && is_falulah_branded_page() ) {
		return 'no-sidebar';
	}
	return $layout;
}, 99 );

add_action( 'wp_head', static function (): void {
	if ( should_render_storefront() || ! is_falulah_branded_page() ) {
		return;
	}
	$fav = favicon_link_html();
	if ( '' !== $fav ) {
		echo $fav . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}, 5 );

add_action( 'wp_enqueue_scripts', static function (): void {
	if ( should_render_storefront() || ! is_falulah_branded_page() ) {
		return;
	}
	$base = plugin_dir_url( PLUGIN_FILE );
	wp_enqueue_style( 'falulah-wc-pages', $base . 'assets/wc-pages.css', [], VERSION );
	wp_add_inline_style( 'falulah-wc-pages', ':root{' . css_tokens() . '}' );

	if ( ( function_exists( 'is_product' ) && is_product() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
		wp_enqueue_script( 'falulah-wc-pages-js', $base . 'assets/wc-pages.js', [], VERSION, true );
	}
}, 30 );

/**
 * Render crisp Falulah brand mark (uploaded custom logo or transparent silk-ribbon SVG monogram).
 */
function render_brand_mark_html( array $opts ): string {
	$logo = brand_logo_url( $opts );
	if ( '' !== $logo ) {
		return '<span class="falulah-wc-mark is-img"><img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $opts['name'] ) . '"></span>';
	}
	return '<span class="falulah-wc-mark">' . monogram_svg( 24 ) . '</span>';
}

/**
 * Render cohesive branded header across Classic, Block WooCommerce, Single Product, and Policy pages.
 */
function render_wc_header_bar(): void {
	static $printed = false;
	if ( $printed || should_render_storefront() || ! is_falulah_branded_page() ) {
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
	<header class="falulah-wc-header" dir="rtl" lang="ar" aria-label="رأس المتجر">
		<div class="falulah-wc-header-inner">
			<a class="falulah-wc-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo render_brand_mark_html( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="falulah-wc-word">
					<b><?php echo esc_html( $opts['name'] ); ?></b>
					<span><?php echo esc_html( $opts['label'] ); ?></span>
				</span>
			</a>
			<nav class="falulah-wc-nav" aria-label="التنقل السريع">
				<a class="falulah-wc-back" href="<?php echo esc_url( home_url( '/' ) ); ?>">← المتجر</a>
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
 * Render cohesive branded footer on WooCommerce & Store Policy pages.
 */
function render_wc_footer_bar(): void {
	if ( should_render_storefront() || ! is_falulah_branded_page() ) {
		return;
	}
	$opts        = get_settings();
	$policies    = footer_policy_links();
	$pay_badges  = ! empty( $opts['show_trust_badges'] ) ? active_payment_badges( $opts ) : [];
	$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
	?>
	<footer class="falulah-wc-footer" dir="rtl" lang="ar">
		<div class="falulah-wc-footer-inner">
			<a class="falulah-wc-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo render_brand_mark_html( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="falulah-wc-word">
					<b><?php echo esc_html( $opts['name'] ); ?></b>
					<span><?php echo esc_html( $opts['label'] ); ?></span>
				</span>
			</a>
			<nav class="falulah-wc-footer-links" aria-label="روابط المتجر والسياسات">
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
			<div class="falulah-wc-footer-bottom">
				<?php if ( ! empty( $pay_badges ) ) : ?>
					<div class="falulah-pay-badges" aria-label="وسائل الدفع المفعّلة">
						<?php foreach ( $pay_badges as $badge ) : ?>
							<span><?php echo esc_html( $badge ); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<p class="falulah-wc-copy">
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
 * Single Product Page: ONE unified specs grid + Smart Size Calculator trigger (zero duplicate boxes, zero inline JS).
 */
add_action( 'woocommerce_after_add_to_cart_form', static function (): void {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	global $product;
	if ( ! $product instanceof \WC_Product ) {
		return;
	}
	$specs     = product_specs( $product );
	$is_var    = $product->is_type( 'variable' );
	$size_mode = '';
	if ( $is_var ) {
		/** @var \WC_Product_Variable $product */
		$groups = [];
		foreach ( $product->get_variation_attributes() as $name => $options ) {
			$choices = [];
			foreach ( (array) $options as $opt ) {
				$choices[] = [ 'value' => (string) $opt, 'label' => (string) $opt ];
			}
			$groups[] = [ 'options' => $choices ];
		}
		$size_mode = detect_size_mode( $groups );
	}
	?>
	<div class="falulah-pdp-suite" dir="rtl" lang="ar">
		<?php if ( '' !== $size_mode ) : ?>
			<button type="button" class="falulah-size-open" data-falulah-size-open="<?php echo esc_attr( $size_mode ); ?>">
				<span>حاسبة ودليل المقاسات الذكية (عبايات 50–60 · أزياء S–XXL)</span>
			</button>
		<?php endif; ?>
		<?php if ( ! empty( $specs['items'] ) ) : ?>
			<dl class="falulah-pdp-specs" aria-label="مواصفات التصميم">
				<?php foreach ( $specs['items'] as $item ) : ?>
					<div>
						<dt><?php echo esc_html( $item['label'] ); ?></dt>
						<dd><?php echo esc_html( $item['value'] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>
		<?php if ( '' !== $specs['care'] ) : ?>
			<details class="falulah-pdp-care">
				<summary>إرشادات العناية والغسيل</summary>
				<p><?php echo esc_html( $specs['care'] ); ?></p>
			</details>
		<?php endif; ?>
	</div>
	<?php
}, 15 );

/**
 * Feminine Arabic Add-to-Cart copy on WooCommerce single & archive templates.
 */
add_filter( 'woocommerce_product_single_add_to_cart_text', static function (): string {
	return 'أضيفي إلى السلة';
}, 20 );

/**
 * Luxury Gift Wrap Fee (applies seamlessly to Cart Drawer, /cart/, Blocks Checkout, AND Classic Checkout!).
 */
add_action( 'woocommerce_cart_calculate_fees', static function ( \WC_Cart $cart ): void {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}
	$opts = get_settings();
	if ( empty( $opts['gift_wrap_enabled'] ) || (int) $opts['gift_wrap_fee'] <= 0 ) {
		return;
	}
	if ( ! WC()->session || 'yes' !== WC()->session->get( 'falulah_gift_wrap' ) || $cart->is_empty() ) {
		return;
	}
	$cart->add_fee( $opts['gift_wrap_label'], (float) $opts['gift_wrap_fee'], false );
}, 20 );

/**
 * Save Gift Wrap & Gift Card Note HPOS-safely on BOTH Classic Checkout and WooCommerce Blocks Store API!
 */
function persist_gift_wrap_to_order( \WC_Order $order ): void {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	if ( 'yes' !== WC()->session->get( 'falulah_gift_wrap' ) ) {
		return;
	}
	$note = sanitize_text_field( (string) WC()->session->get( 'falulah_gift_note', '' ) );
	$order->update_meta_data( '_falulah_gift_wrap', 'yes' );
	if ( '' !== $note ) {
		$order->update_meta_data( '_falulah_gift_note', $note );
	}
	WC()->session->__unset( 'falulah_gift_wrap' );
	WC()->session->__unset( 'falulah_gift_note' );
}
add_action( 'woocommerce_checkout_create_order', static function ( $order ): void {
	if ( $order instanceof \WC_Order ) {
		persist_gift_wrap_to_order( $order );
	}
}, 20 );
add_action( 'woocommerce_store_api_checkout_update_order_meta', static function ( $order ): void {
	if ( $order instanceof \WC_Order ) {
		persist_gift_wrap_to_order( $order );
	}
}, 20 );

/**
 * Display Gift Wrap details cleanly in Admin Orders, Thank-You / Order Details, and Customer Emails.
 */
function render_order_gift_meta( $order ): void {
	if ( ! $order instanceof \WC_Order || 'yes' !== $order->get_meta( '_falulah_gift_wrap' ) ) {
		return;
	}
	$opts = get_settings();
	$note = (string) $order->get_meta( '_falulah_gift_note' );
	echo '<div class="falulah-order-gift" dir="rtl" style="margin:14px 0;padding:12px 16px;background:#F7F5F2;border:1px solid #E5E0D8;border-radius:12px;color:#031326">';
	echo '<strong>تغليف الإهداء:</strong> ' . esc_html( $opts['gift_wrap_label'] );
	if ( '' !== $note ) {
		echo '<br><strong>عبارة البطاقة:</strong> ' . esc_html( $note );
	}
	echo '</div>';
}
add_action( 'woocommerce_admin_order_data_after_billing_address', __NAMESPACE__ . '\\render_order_gift_meta', 20 );
add_action( 'woocommerce_order_details_after_order_table', __NAMESPACE__ . '\\render_order_gift_meta', 15 );
add_action( 'woocommerce_email_after_order_table', static function ( $order ): void {
	render_order_gift_meta( $order );
}, 15 );

/**
 * Branded Falulah WooCommerce Transactional Emails (Midnight Navy + Champagne Beige + RTL).
 */
add_filter( 'woocommerce_email_base_color', static function (): string { return '#031326'; }, 20 );
add_filter( 'woocommerce_email_background_color', static function (): string { return '#F7F5F2'; }, 20 );
add_filter( 'woocommerce_email_body_background_color', static function (): string { return '#FFFFFF'; }, 20 );
add_filter( 'woocommerce_email_text_color', static function (): string { return '#031326'; }, 20 );
add_filter( 'woocommerce_email_footer_text', static function (): string {
	return get_settings()['footer_note'];
}, 20 );
add_filter( 'woocommerce_email_styles', static function ( string $css = '' ): string {
	return $css . "\n#template_header{background-color:#031326!important;border-bottom:3px solid #B59678!important}"
		. "\n#template_header h1{color:#FFFFFF!important;font-family:Tahoma,Arial,sans-serif!important}"
		. "\n#body_content_inner{color:#031326!important;direction:rtl;text-align:right}\n";
}, 20 );

/**
 * Ensure clean Arabic currency spacing ("380.00 ر.س") across Classic & WooCommerce Blocks Store API.
 */
add_filter( 'option_woocommerce_currency_pos', static function ( $pos ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $pos;
	}
	$opts = get_settings();
	if ( empty( $opts['sa_checkout_ux'] ) ) {
		return $pos;
	}
	$currency          = get_option( 'woocommerce_currency', 'SAR' );
	$arabic_currencies = [ 'SAR', 'AED', 'KWD', 'QAR', 'BHD', 'OMR', 'EGP', 'JOD', 'YER' ];
	if ( in_array( $currency, $arabic_currencies, true ) && in_array( $pos, [ 'left', 'right' ], true ) ) {
		return 'right_space';
	}
	return $pos;
}, 20 );

/**
 * GCC & Arab Checkout UX: optional postcode & state cleanly without duplicate "(اختياري)".
 */
add_filter( 'woocommerce_get_country_locale', static function ( array $locale ): array {
	$opts = get_settings();
	if ( empty( $opts['sa_checkout_ux'] ) ) {
		return $locale;
	}
	foreach ( [ 'SA', 'AE', 'KW', 'QA', 'BH', 'OM', 'YE', 'EG', 'JO' ] as $cc ) {
		if ( ! isset( $locale[ $cc ] ) || ! is_array( $locale[ $cc ] ) ) {
			$locale[ $cc ] = [];
		}
		$locale[ $cc ]['postcode'] = array_merge( $locale[ $cc ]['postcode'] ?? [], [ 'required' => false ] );
		$locale[ $cc ]['state']    = array_merge( $locale[ $cc ]['state'] ?? [], [ 'required' => false ] );
	}
	return $locale;
}, 20 );

add_filter( 'woocommerce_default_address_fields', static function ( array $fields ): array {
	$opts = get_settings();
	if ( empty( $opts['sa_checkout_ux'] ) ) {
		return $fields;
	}
	$base = function_exists( 'wc_get_base_location' ) ? ( wc_get_base_location()['country'] ?? 'SA' ) : 'SA';
	if ( in_array( $base, [ 'SA', 'AE', 'KW', 'QA', 'BH', 'OM', 'YE', 'EG', 'JO' ], true ) ) {
		if ( isset( $fields['postcode'] ) ) {
			$fields['postcode']['required'] = false;
		}
		if ( isset( $fields['state'] ) ) {
			$fields['state']['required'] = false;
		}
	}
	return $fields;
}, 20 );

add_action( 'woocommerce_checkout_init', static function (): void {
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

/**
 * Automatically prefer Free Shipping whenever the order qualifies (hides paid flat_rate so Cart Drawer & Checkout immediately reflect 0 SAR shipping).
 */
add_filter( 'woocommerce_package_rates', static function ( array $rates ): array {
	$free = [];
	foreach ( $rates as $rate_id => $rate ) {
		if ( isset( $rate->method_id ) && 'free_shipping' === $rate->method_id ) {
			$free[ $rate_id ] = $rate;
		}
	}
	if ( empty( $free ) ) {
		return $rates;
	}
	// Preserve local_pickup alongside free_shipping if merchant enabled it; hide paid flat_rate.
	foreach ( $rates as $rate_id => $rate ) {
		if ( isset( $rate->method_id ) && 'local_pickup' === $rate->method_id ) {
			$free[ $rate_id ] = $rate;
		}
	}
	return $free;
}, 100 );

