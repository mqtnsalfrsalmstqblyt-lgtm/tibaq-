<?php
namespace Tibaq\Atheela\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Default brand, storefront, trust, and palette settings.
 */
function default_settings(): array {
	return [
		'name'              => 'أثيلة',
		'label'             => 'ATHEELA',
		'category'          => 'إكسسوارات وهدايا',
		'announcement'      => '',
		'hero_title_1'      => 'جمال التفاصيل.',
		'hero_title_2'      => 'في متناولكِ.',
		'hero_text'         => 'اختاري قطعتكِ المفضلة وأتمّي طلبكِ بوضوح وسهولة.',
		'hero_cta'          => 'تصفّحي المجموعة',
		'logo_id'           => 0,
		'hero_image_id'     => 0,
		'whatsapp'          => '',
		'cr_number'         => '',
		'free_shipping_min' => 0,
		'per_page'          => 24,
		'enable_home'       => 1,
		'enable_shop'       => 1,
		'skin_wc_pages'     => 1,
		'sa_checkout_ux'    => 1,
		'show_trust_badges' => 1,
		'footer_note'       => 'تسوق آمن ومباشر · جميع الحقوق محفوظة',
		'colors'            => [
			'night' => '#1c1625',
			'ink'   => '#211b2b',
			'pink'  => '#efbacd',
			'paper' => '#fbfafc',
			'sale'  => '#c4234b',
		],
	];
}

/**
 * Retrieve merged & validated settings.
 */
function get_settings(): array {
	$defaults = default_settings();
	$saved    = get_option( OPTION_KEY, [] );
	if ( ! is_array( $saved ) ) {
		$saved = [];
	}
	$merged           = wp_parse_args( $saved, $defaults );
	$saved_colors     = is_array( $saved['colors'] ?? null ) ? $saved['colors'] : [];
	$merged['colors'] = wp_parse_args( $saved_colors, $defaults['colors'] );

	foreach ( $defaults['colors'] as $k => $fallback ) {
		$val = $merged['colors'][ $k ] ?? $fallback;
		if ( ! is_string( $val ) || ! preg_match( '/^#[0-9a-fA-F]{6}$/D', $val ) ) {
			$merged['colors'][ $k ] = $fallback;
		}
	}
	$merged['per_page']          = max( 6, min( 60, (int) $merged['per_page'] ) );
	$merged['free_shipping_min'] = max( 0, (int) $merged['free_shipping_min'] );
	$merged['logo_id']           = absint( $merged['logo_id'] );
	$merged['hero_image_id']     = absint( $merged['hero_image_id'] );
	foreach ( [ 'enable_home', 'enable_shop', 'skin_wc_pages', 'sa_checkout_ux', 'show_trust_badges' ] as $flag ) {
		$merged[ $flag ] = ! empty( $merged[ $flag ] ) ? 1 : 0;
	}
	return $merged;
}

/**
 * Sanitize submitted settings from the Admin screen.
 */
function sanitize_settings( array $input ): array {
	$defaults = default_settings();
	$clean    = [];

	$required_text = [ 'name', 'label', 'category', 'hero_title_1', 'hero_title_2', 'hero_text', 'hero_cta', 'footer_note' ];
	foreach ( $required_text as $field ) {
		$val             = isset( $input[ $field ] ) ? sanitize_text_field( wp_unslash( (string) $input[ $field ] ) ) : '';
		$clean[ $field ] = '' !== trim( $val ) ? $val : $defaults[ $field ];
	}

	$optional_text = [ 'announcement', 'cr_number' ];
	foreach ( $optional_text as $field ) {
		$clean[ $field ] = isset( $input[ $field ] ) ? trim( sanitize_text_field( wp_unslash( (string) $input[ $field ] ) ) ) : '';
	}

	$raw_wa            = isset( $input['whatsapp'] ) ? wp_unslash( (string) $input['whatsapp'] ) : '';
	$clean['whatsapp'] = preg_replace( '/[^\d]/', '', $raw_wa );

	$clean['free_shipping_min'] = max( 0, absint( $input['free_shipping_min'] ?? 0 ) );
	$clean['per_page']          = max( 6, min( 60, absint( $input['per_page'] ?? 24 ) ) );
	$clean['logo_id']           = absint( $input['logo_id'] ?? 0 );
	$clean['hero_image_id']     = absint( $input['hero_image_id'] ?? 0 );

	foreach ( [ 'enable_home', 'enable_shop', 'skin_wc_pages', 'sa_checkout_ux', 'show_trust_badges' ] as $flag ) {
		$clean[ $flag ] = ! empty( $input[ $flag ] ) ? 1 : 0;
	}

	$clean['colors'] = [];
	$in_colors       = is_array( $input['colors'] ?? null ) ? $input['colors'] : [];
	foreach ( $defaults['colors'] as $k => $fallback ) {
		$hex                   = sanitize_hex_color( wp_unslash( (string) ( $in_colors[ $k ] ?? '' ) ) );
		$clean['colors'][ $k ] = $hex ?: $fallback;
	}

	return $clean;
}

/**
 * Build safe inline CSS variable overrides for :root.
 */
function css_tokens( ?array $settings = null ): string {
	$opts   = $settings ?? get_settings();
	$tokens = '';
	foreach ( [ 'night', 'ink', 'pink', 'paper', 'sale' ] as $key ) {
		$val = $opts['colors'][ $key ] ?? '';
		if ( is_string( $val ) && preg_match( '/^#[0-9a-fA-F]{6}$/D', $val ) ) {
			$tokens .= '--' . $key . ':' . $val . ';';
		}
	}
	return $tokens;
}

/**
 * Currency metadata derived directly from WooCommerce settings.
 */
function currency_config(): array {
	$code   = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'SAR';
	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( wp_strip_all_tags( get_woocommerce_currency_symbol( $code ) ), ENT_QUOTES, 'UTF-8' ) : 'ر.س';
	$dec    = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
	$pos    = get_option( 'woocommerce_currency_pos', 'right_space' );
	return [
		'code'     => $code,
		'symbol'   => $symbol,
		'decimals' => max( 0, min( 4, $dec ) ),
		'position' => $pos,
	];
}

/**
 * Transparent tax notice based on live WooCommerce tax configuration.
 */
function tax_note(): string {
	if ( ! did_action( 'woocommerce_init' ) || ! function_exists( 'wc_tax_enabled' ) || ! wc_tax_enabled() ) {
		return '';
	}
	return wc_prices_include_tax()
		? 'الأسعار شاملة الضريبة.'
		: 'الأسعار قبل الضريبة وتُحتسب الضريبة عند إتمام الطلب.';
}

/**
 * Resolve optional uploaded store logo URL.
 */
function brand_logo_url( ?array $settings = null ): string {
	$opts = $settings ?? get_settings();
	if ( ! empty( $opts['logo_id'] ) ) {
		$url = wp_get_attachment_image_url( (int) $opts['logo_id'], 'medium' );
		if ( is_string( $url ) && '' !== $url ) {
			return esc_url_raw( $url );
		}
	}
	return '';
}

/**
 * Return published policy page links created by the merchant or our policy generator.
 */
function footer_policy_links(): array {
	$slugs = [
		'shipping-delivery' => 'الشحن والتوصيل',
		'returns-exchange'  => 'الاستبدال والاسترجاع',
		'terms-conditions'  => 'الشروط والأحكام',
		'privacy-policy'    => 'سياسة الخصوصية',
	];
	$links = [];
	$seen  = [];

	$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
	foreach ( $slugs as $slug => $fallback_label ) {
		$page = get_page_by_path( $slug );
		if ( ! $page && 'privacy-policy' === $slug && $privacy_id > 0 ) {
			$page = get_post( $privacy_id );
		}
		if ( $page instanceof \WP_Post && 'publish' === $page->post_status && ! isset( $seen[ $page->ID ] ) ) {
			$seen[ $page->ID ] = true;
			$links[]           = [
				'id'    => (int) $page->ID,
				'title' => wp_strip_all_tags( get_the_title( $page ) ) ?: $fallback_label,
				'url'   => esc_url_raw( get_permalink( $page ) ),
			];
		}
	}
	return $links;
}

/**
 * Return all published policy page IDs (including WP Privacy & WC Terms pages) for unified store branding.
 */
function policy_page_ids(): array {
	$ids = [];
	foreach ( footer_policy_links() as $pol ) {
		if ( ! empty( $pol['id'] ) ) {
			$ids[] = (int) $pol['id'];
		}
	}
	foreach ( [ 'wp_page_for_privacy_policy', 'woocommerce_terms_page_id' ] as $opt_key ) {
		$pid = (int) get_option( $opt_key );
		if ( $pid > 0 ) {
			$ids[] = $pid;
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Build honest footer payment badges automatically synced with active WooCommerce gateways.
 */
function active_payment_badges( ?array $settings = null ): array {
	$opts   = $settings ?? get_settings();
	$badges = [];

	if ( function_exists( 'WC' ) && WC() && WC()->payment_gateways() ) {
		$gateways = WC()->payment_gateways()->get_available_payment_gateways();
		foreach ( $gateways as $gw_id => $gw ) {
			$id = strtolower( (string) $gw_id );
			if ( 'atheela_whatsapp' === $id ) {
				$badges[] = 'الطلب والدفع عبر واتساب';
			} elseif ( 'cod' === $id ) {
				$badges[] = 'الدفع عند الاستلام';
			} elseif ( 'bacs' === $id ) {
				$badges[] = 'تحويل بنكي';
			} elseif ( str_contains( $id, 'tamara' ) ) {
				$badges[] = 'تمارا';
			} elseif ( str_contains( $id, 'tabby' ) ) {
				$badges[] = 'تابي';
			} elseif ( preg_match( '/moyasar|tap|paytabs|hyperpay|myfatoorah|edfapay|urway|telr|payfort|paylink|mada|clickpay|noon/', $id ) ) {
				$badges[] = 'مدى';
				$badges[] = 'Apple Pay';
				$badges[] = 'Visa';
				$badges[] = 'Mastercard';
			} elseif ( preg_match( '/stripe|woocommerce_payments|woopayments|apple_pay/', $id ) ) {
				$badges[] = 'Apple Pay';
				$badges[] = 'Visa';
				$badges[] = 'Mastercard';
			} else {
				$title = trim( wp_strip_all_tags( (string) $gw->get_title() ) );
				if ( '' !== $title ) {
					$badges[] = $title;
				}
			}
		}
	}

	if ( ! empty( $opts['whatsapp'] )
		&& ! in_array( 'الطلب والدفع عبر واتساب', $badges, true )
		&& ! in_array( 'طلب سريع عبر واتساب', $badges, true ) ) {
		$badges[] = 'طلب سريع عبر واتساب';
	}

	return array_values( array_unique( $badges ) );
}

/**
 * Emit a crisp inline SVG favicon matching the store palette when WordPress has no Site Icon set.
 */
function favicon_link_html( ?array $settings = null ): string {
	if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
		return '';
	}
	$opts = $settings ?? get_settings();
	$bg   = $opts['colors']['pink'] ?? '#efbacd';
	$ink  = $opts['colors']['ink'] ?? '#211b2b';
	$svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
		. '<rect width="64" height="64" rx="18" fill="' . $bg . '"/>'
		. '<g transform="translate(8 8)" fill="none" stroke="' . $ink . '" stroke-width="2.8" stroke-linejoin="round">'
		. '<path d="M24 5C18 16 9 22 9 31c0 7 5 12 11 12 10 0 18-10 20-21-5 6-12 7-16 3-4-4-4-11 0-20Z"/>'
		. '<path d="M20 35c8-2 11-9 11-17" stroke-linecap="round"/>'
		. '<circle cx="35" cy="8" r="2.8" fill="' . $ink . '" stroke="none"/>'
		. '</g></svg>';
	return '<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,' . rawurlencode( $svg ) . '">';
}

