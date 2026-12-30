<?php
namespace Rawnaq\Store;

defined( 'ABSPATH' ) || exit;

function is_rawnaq_wc_page(): bool {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return false;
	}
	if ( empty( get_settings()['skin_wc_pages'] ) ) {
		return false;
	}
	return ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
		|| ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() );
}

function is_rawnaq_policy_page(): bool {
	if ( ! is_page() || empty( get_settings()['skin_wc_pages'] ) ) {
		return false;
	}
	if ( is_page( [ 'shipping-delivery', 'returns-exchange', 'terms-conditions', 'privacy-policy' ] ) ) {
		return true;
	}
	$qid = (int) get_queried_object_id();
	return $qid > 0 && in_array( $qid, policy_page_ids(), true );
}

function is_rawnaq_branded_page(): bool {
	return is_rawnaq_wc_page() || is_rawnaq_policy_page();
}

/**
 * Security & Transactional Cache Isolation (template_redirect so WC conditionals are accurate).
 */
add_action( 'send_headers', static function (): void {
	if ( ! is_admin() && ! headers_sent() ) {
		header( 'X-Frame-Options: SAMEORIGIN' );
	}
}, 20 );

add_action( 'template_redirect', static function (): void {
	if ( is_admin() || headers_sent() || ! function_exists( 'WC' ) ) {
		return;
	}
	$is_transactional = ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() )
		|| ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() );
	if ( $is_transactional ) {
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0', true );
		header( 'Pragma: no-cache', true );
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
}, 1 );

add_filter( 'body_class', static function ( array $classes ): array {
	if ( ! should_render_storefront() && is_rawnaq_branded_page() ) {
		$classes[] = 'rawnaq-wc-page';
		if ( is_rawnaq_policy_page() ) {
			$classes[] = 'rawnaq-policy-page';
		}
	}
	return $classes;
} );

add_filter( 'document_title_parts', static function ( array $parts ): array {
	if ( ! should_render_storefront() && is_rawnaq_branded_page() ) {
		$parts['site'] = get_settings()['name'];
	}
	return $parts;
}, 20 );

/**
 * Localize default English WooCommerce page titles cleanly to Arabic.
 */
add_filter( 'the_title', static function ( string $title, int $post_id = 0 ): string {
	if ( is_admin() || ! is_rawnaq_wc_page() || ! is_singular() || $post_id !== get_queried_object_id() ) {
		return $title;
	}
	$map = [
		'cart'       => 'سلة التسوق',
		'checkout'   => 'إتمام الطلب',
		'my account' => 'حسابي',
		'shop'       => 'المتجر',
	];
	return $map[ strtolower( trim( $title ) ) ] ?? $title;
}, 20, 2 );

add_filter( 'generate_sidebar_layout', static function ( string $layout ): string {
	return ( ! should_render_storefront() && is_rawnaq_branded_page() ) ? 'no-sidebar' : $layout;
}, 99 );

add_action( 'wp_head', static function (): void {
	if ( should_render_storefront() || ! is_rawnaq_branded_page() ) {
		return;
	}
	$base = plugin_dir_url( PLUGIN_FILE );
	echo '<link rel="preload" href="' . esc_url( $base . 'assets/fonts/beiruti-arabic.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<link rel="preload" href="' . esc_url( $base . 'assets/fonts/Tajawal-Regular.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	$fav = favicon_link_html();
	if ( '' !== $fav ) {
		echo $fav . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}, 5 );

add_action( 'wp_enqueue_scripts', static function (): void {
	if ( should_render_storefront() || ! is_rawnaq_branded_page() ) {
		return;
	}
	$base = plugin_dir_url( PLUGIN_FILE );
	wp_enqueue_style( 'rawnaq-wc-pages', $base . 'assets/wc-pages.css', [], VERSION );
	wp_add_inline_style( 'rawnaq-wc-pages', ':root{' . css_tokens() . '}' );

	wp_enqueue_script( 'rawnaq-wc-pages-js', $base . 'assets/wc-pages.js', [], VERSION, true );
	$gift_msg = ( function_exists( 'WC' ) && WC()->session ) ? sanitize_text_field( (string) WC()->session->get( 'rawnaq_gift_message', '' ) ) : '';
	wp_localize_script(
		'rawnaq-wc-pages-js',
		'RAWNAQ_WC',
		[
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( NONCE_ACT ),
			'giftMessage' => $gift_msg,
			'isCheckout'  => function_exists( 'is_checkout' ) && is_checkout(),
			'isThankYou'  => function_exists( 'is_order_received_page' ) && is_order_received_page(),
			'isProduct'   => function_exists( 'is_product' ) && is_product(),
		]
	);
}, 30 );

function render_brand_mark_html( array $opts ): string {
	$logo = brand_logo_url( $opts ) ?: default_logo_url();
	return '<span class="rawnaq-wc-mark"><img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $opts['name'] ) . '" width="36" height="36"></span>';
}

function render_wc_header_bar(): void {
	static $printed = false;
	if ( $printed || should_render_storefront() || ! is_rawnaq_branded_page() ) {
		return;
	}
	$printed     = true;
	$opts        = get_settings();
	$cart_count  = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
	$on_cart     = function_exists( 'is_cart' ) && is_cart();
	$on_checkout = function_exists( 'is_checkout' ) && is_checkout();
	$on_account  = function_exists( 'is_account_page' ) && is_account_page();
	?>
	<header class="rawnaq-wc-header" dir="rtl" lang="ar" aria-label="رأس المتجر">
		<div class="rawnaq-wc-header-inner">
			<a class="rawnaq-wc-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo render_brand_mark_html( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="rawnaq-wc-word">
					<b><?php echo esc_html( $opts['name'] ); ?></b>
					<span dir="ltr"><?php echo esc_html( $opts['label'] ); ?></span>
				</span>
			</a>
			<nav class="rawnaq-wc-nav" aria-label="التنقل السريع">
				<a class="rawnaq-wc-back" href="<?php echo esc_url( ( $on_checkout && ! is_order_received_page() ) ? $cart_url : home_url( '/' ) ); ?>">
					<?php echo ( $on_checkout && ! is_order_received_page() ) ? '← السلة' : '← المتجر'; ?>
				</a>
				<?php if ( ! $on_cart && ! $on_checkout ) : ?>
					<a class="rawnaq-wc-cart-link" href="<?php echo esc_url( $cart_url ); ?>">
						<span>السلة</span>
						<span class="rawnaq-wc-count"<?php echo $cart_count > 0 ? '' : ' hidden'; ?>><?php echo (int) $cart_count; ?></span>
					</a>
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

function render_wc_footer_bar(): void {
	if ( should_render_storefront() || ! is_rawnaq_branded_page() ) {
		return;
	}
	$opts        = get_settings();
	$policies    = footer_policy_links();
	$pay_badges  = ! empty( $opts['show_trust_badges'] ) ? active_payment_badges() : [];
	$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
	?>
	<footer class="rawnaq-wc-footer" dir="rtl" lang="ar">
		<div class="rawnaq-wc-footer-inner">
			<a class="rawnaq-wc-brand is-light" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo render_brand_mark_html( $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="rawnaq-wc-word">
					<b><?php echo esc_html( $opts['name'] ); ?></b>
					<span dir="ltr"><?php echo esc_html( $opts['label'] ); ?></span>
				</span>
			</a>
			<nav class="rawnaq-wc-footer-links" aria-label="روابط المتجر والسياسات">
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
			<div class="rawnaq-wc-footer-bottom">
				<?php if ( ! empty( $pay_badges ) ) : ?>
					<div class="rawnaq-pay-badges" aria-label="وسائل الدفع المفعّلة">
						<?php foreach ( $pay_badges as $badge ) : ?>
							<span><?php echo esc_html( $badge ); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<p class="rawnaq-wc-copy">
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
 * Single Product Page: Ring Size Guide button + Jewelry Material/Care specs + Gift Note box.
 */
add_action( 'woocommerce_after_add_to_cart_form', static function (): void {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	global $product;
	if ( ! $product instanceof \WC_Product ) {
		return;
	}
	$opts     = get_settings();
	$material = (string) $product->get_meta( '_rawnaq_material' );
	$care     = (string) $product->get_meta( '_rawnaq_care' );
	$is_ring  = is_ring_product( $product );
	$gift_msg = ( function_exists( 'WC' ) && WC()->session ) ? sanitize_text_field( (string) WC()->session->get( 'rawnaq_gift_message', '' ) ) : '';
	?>
	<div class="rawnaq-pdp-extras" dir="rtl" lang="ar">
		<?php if ( $is_ring ) : ?>
			<button type="button" class="rawnaq-ring-open" id="rawnaq-pdp-ring-open">
				<?php echo icon_svg( 'ruler', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span>حاسبة ودليل مقاس الخاتم (5–9)</span>
			</button>
		<?php endif; ?>

		<?php if ( '' !== $material || '' !== $care ) : ?>
			<dl class="rawnaq-pdp-specs">
				<?php if ( '' !== $material ) : ?>
					<div><dt>الخامة والطلاء</dt><dd><?php echo esc_html( $material ); ?></dd></div>
				<?php endif; ?>
				<?php if ( '' !== $care ) : ?>
					<div><dt>العناية واللمعان</dt><dd><?php echo esc_html( $care ); ?></dd></div>
				<?php endif; ?>
			</dl>
		<?php endif; ?>

		<div class="rawnaq-pdp-gift-box">
			<label for="rawnaq-pdp-gift-input">
				<?php echo icon_svg( 'gift', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span>بطاقة إهداء رونق (تنتقل تلقائياً لإتمام الطلب)</span>
			</label>
			<div class="rawnaq-pdp-gift-row">
				<input id="rawnaq-pdp-gift-input" type="text" maxlength="160" value="<?php echo esc_attr( $gift_msg ); ?>" placeholder="اكتبي عبارة الإهداء هنا حتى 160 حرفاً…">
				<button type="button" class="rawnaq-pdp-gift-save" id="rawnaq-pdp-gift-save">حفظ</button>
			</div>
			<small id="rawnaq-pdp-gift-status" class="rawnaq-pdp-gift-status" aria-live="polite"></small>
		</div>

		<div class="rawnaq-pdp-help">
			<details>
				<summary>التغليف المخملي والشحن <?php echo icon_svg( 'down', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
				<p><?php echo esc_html( $opts['shipping_text'] ); ?></p>
			</details>
			<details>
				<summary>الاستبدال والإرجاع <?php echo icon_svg( 'down', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
				<p><?php echo esc_html( $opts['return_text'] ); ?></p>
			</details>
		</div>
	</div>
	<?php
}, 15 );

add_filter( 'woocommerce_product_single_add_to_cart_text', static function (): string {
	return 'أضيفي إلى السلة';
}, 20 );

/**
 * Official Checkout Additional Field (`rawnaq/gift`) for Blocks Checkout + unified Classic field.
 */
add_action( 'woocommerce_init', static function (): void {
	if ( function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
		woocommerce_register_additional_checkout_field(
			[
				'id'                => 'rawnaq/gift',
				'location'          => 'order',
				'type'              => 'text',
				'label'             => 'عبارة بطاقة الإهداء',
				'optionalLabel'     => 'عبارة بطاقة الإهداء (اختياري، حتى 160 حرفاً)',
				'required'          => false,
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => static function ( $text ) {
					if ( is_string( $text ) && str_len_utf8( $text ) > 160 ) {
						return new \WP_Error( 'rawnaq_gift_len', 'اختصري عبارة الإهداء إلى 160 حرفاً.' );
					}
				},
			]
		);
	}
} );

add_action( 'woocommerce_after_order_notes', static function ( $checkout ): void {
	$default = ( function_exists( 'WC' ) && WC()->session ) ? sanitize_text_field( (string) WC()->session->get( 'rawnaq_gift_message', '' ) ) : '';
	$val     = $checkout->get_value( 'rawnaq_gift' );
	if ( '' === (string) $val && '' !== $default ) {
		$val = $default;
	}
	woocommerce_form_field(
		'rawnaq_gift',
		[
			'type'        => 'text',
			'maxlength'   => 160,
			'label'       => 'عبارة بطاقة الإهداء (اختياري)',
			'placeholder' => 'اكتبي كلماتكِ هنا، حتى 160 حرفاً',
			'class'       => [ 'form-row-wide' ],
		],
		$val
	);
} );

/**
 * Optional Velvet Gift Wrap Fee (Blocks + Classic + Drawer).
 */
add_action( 'woocommerce_cart_calculate_fees', static function ( \WC_Cart $cart ): void {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}
	$opts = get_settings();
	if ( empty( $opts['gift_wrap_enabled'] ) || (int) $opts['gift_wrap_fee'] <= 0 ) {
		return;
	}
	if ( ! WC()->session || 'yes' !== WC()->session->get( 'rawnaq_gift_wrap' ) || $cart->is_empty() ) {
		return;
	}
	$cart->add_fee( $opts['gift_wrap_label'], (float) $opts['gift_wrap_fee'], false );
}, 20 );

function persist_gift_meta_to_order( \WC_Order $order ): void {
	$posted_msg = ( isset( $_POST['rawnaq_gift'] ) && is_string( $_POST['rawnaq_gift'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC checkout nonce verified
		? sanitize_text_field( wp_unslash( $_POST['rawnaq_gift'] ) )
		: '';

	if ( '' !== $posted_msg ) {
		if ( str_len_utf8( $posted_msg ) > 160 ) {
			throw new \Exception( 'اختصري عبارة الإهداء إلى 160 حرفاً.' );
		}
		$order->update_meta_data( '_wc_other/rawnaq/gift', $posted_msg );
	} elseif ( function_exists( 'WC' ) && WC()->session ) {
		$existing    = (string) $order->get_meta( '_wc_other/rawnaq/gift' );
		$session_msg = sanitize_text_field( (string) WC()->session->get( 'rawnaq_gift_message', '' ) );
		if ( '' === $existing && '' !== $session_msg ) {
			$order->update_meta_data( '_wc_other/rawnaq/gift', $session_msg );
		}
	}

	if ( function_exists( 'WC' ) && WC()->session ) {
		if ( 'yes' === WC()->session->get( 'rawnaq_gift_wrap' ) ) {
			$order->update_meta_data( '_rawnaq_gift_wrap', 'yes' );
		}
		WC()->session->__unset( 'rawnaq_gift_wrap' );
		WC()->session->__unset( 'rawnaq_gift_message' );
	}
}

add_action( 'woocommerce_checkout_create_order', static function ( $order ): void {
	if ( $order instanceof \WC_Order ) {
		persist_gift_meta_to_order( $order );
	}
}, 20 );

add_action( 'woocommerce_store_api_checkout_update_order_meta', static function ( $order ): void {
	if ( $order instanceof \WC_Order ) {
		persist_gift_meta_to_order( $order );
	}
}, 20 );

function render_order_gift_box( $order ): void {
	if ( ! $order instanceof \WC_Order ) {
		return;
	}
	$has_wrap = ( 'yes' === $order->get_meta( '_rawnaq_gift_wrap' ) );
	$msg      = (string) $order->get_meta( '_wc_other/rawnaq/gift' );
	if ( ! $has_wrap && '' === $msg ) {
		return;
	}
	$opts = get_settings();
	echo '<div class="rawnaq-order-gift" dir="rtl" style="margin:14px 0;padding:14px 18px;background:#FDF4F7;border:1px solid #E7C8D4;border-radius:14px;color:#3D071B">';
	if ( $has_wrap ) {
		echo '<strong>تغليف الإهداء:</strong> ' . esc_html( $opts['gift_wrap_label'] );
	}
	if ( '' !== $msg ) {
		echo ( $has_wrap ? '<br>' : '' ) . '<strong>بطاقة الإهداء:</strong> «' . esc_html( $msg ) . '»';
	}
	echo '</div>';
}
add_action( 'woocommerce_admin_order_data_after_billing_address', __NAMESPACE__ . '\\render_order_gift_box', 20 );
add_action( 'woocommerce_order_details_after_order_table', __NAMESPACE__ . '\\render_order_gift_box', 15 );
add_action( 'woocommerce_email_after_order_table', static function ( $order ): void {
	render_order_gift_box( $order );
}, 15 );

/**
 * Branded Rawnaq Transactional Emails (Burgundy #3D071B + Royal Raspberry #A1134B).
 */
add_filter( 'woocommerce_email_base_color', static function (): string { return '#A1134B'; }, 20 );
add_filter( 'woocommerce_email_background_color', static function (): string { return '#FBF9F6'; }, 20 );
add_filter( 'woocommerce_email_body_background_color', static function (): string { return '#FFFFFF'; }, 20 );
add_filter( 'woocommerce_email_text_color', static function (): string { return '#3D071B'; }, 20 );
add_filter( 'woocommerce_email_footer_text', static function (): string {
	return get_settings()['footer_note'];
}, 20 );
add_filter( 'woocommerce_email_styles', static function ( string $css = '' ): string {
	return $css . "\n#template_header{background-color:#3D071B!important;border-bottom:4px solid #A1134B!important}"
		. "\n#template_header h1{color:#FFFFFF!important;font-family:Tahoma,Arial,sans-serif!important}"
		. "\n#body_content_inner{color:#3D071B!important;direction:rtl;text-align:right}\n";
}, 20 );

/**
 * Arab Currency RTL Spacing + Flexible Gulf Checkout Fields.
 */
add_filter( 'option_woocommerce_currency_pos', static function ( $pos ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $pos;
	}
	if ( empty( get_settings()['sa_checkout_ux'] ) ) {
		return $pos;
	}
	$currency          = get_option( 'woocommerce_currency', 'SAR' );
	$arabic_currencies = [ 'SAR', 'AED', 'KWD', 'QAR', 'BHD', 'OMR', 'EGP', 'JOD', 'YER' ];
	if ( in_array( $currency, $arabic_currencies, true ) && in_array( $pos, [ 'left', 'right' ], true ) ) {
		return 'right_space';
	}
	return $pos;
}, 20 );

add_filter( 'woocommerce_get_country_locale', static function ( array $locale ): array {
	if ( empty( get_settings()['sa_checkout_ux'] ) ) {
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
	if ( empty( get_settings()['sa_checkout_ux'] ) ) {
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

/**
 * Auto-hide paid flat_rate shipping whenever Free Shipping qualifies.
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
	foreach ( $rates as $rate_id => $rate ) {
		if ( isset( $rate->method_id ) && 'local_pickup' === $rate->method_id ) {
			$free[ $rate_id ] = $rate;
		}
	}
	return $free;
}, 100 );
