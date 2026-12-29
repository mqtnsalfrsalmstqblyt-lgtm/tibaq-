<?php
namespace Falulah\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Default Falulah Abayas brand, palette, shipping, gift-wrap, and storefront settings.
 */
function default_settings(): array {
	return [
		'enable_home'       => 1,
		'enable_shop'       => 1,
		'skin_wc_pages'     => 1,
		'sa_checkout_ux'    => 1,
		'name'              => 'فلوله',
		'label'             => 'FALULAH',
		'category'          => 'عبايات وأزياء نسائية راقية',
		'hero_title'        => 'أناقة هادئة.',
		'hero_title_soft'   => 'تنساب مع كل خطوة.',
		'hero_text'         => 'عبايات بتفصيل متقن من الكريب الكوري والكتان الطبيعي والحرير، مع طرحة متناسقة وتغليف فاخر.',
		'hero_cta'          => 'تصفّحي العبايات',
		'hero_secondary'    => 'حاسبة المقاسات',
		'announcement'      => '',
		'whatsapp'          => '',
		'free_shipping_min' => 350,
		'gift_wrap_enabled' => 1,
		'gift_wrap_fee'     => 15,
		'gift_wrap_label'   => 'تغليف إهداء فاخر + بطاقة إهداء',
		'per_page'          => 24,
		'logo_id'           => 0,
		'hero_image_id'     => 0,
		'cr_number'         => '',
		'show_trust_badges' => 1,
		'footer_note'       => 'فلوله للعبايات والأزياء النسائية · جميع الحقوق محفوظة',
		'colors'            => [
			'accent'      => '#B59678',
			'accent_soft' => '#F7F5F2',
			'ink'         => '#031326',
			'muted'       => '#5E574F',
			'paper'       => '#FFFFFF',
			'soft'        => '#F7F5F2',
			'sand'        => '#EFECE7',
			'line'        => '#E5E0D8',
			'sale'        => '#A62639',
			'wa'          => '#126E38',
		],
	];
}

/**
 * Retrieve merged settings safely.
 */
function get_settings(): array {
	$saved  = get_option( OPTION_KEY, [] );
	$base   = default_settings();
	if ( ! is_array( $saved ) ) {
		return $base;
	}
	$merged           = array_merge( $base, $saved );
	$merged['colors'] = array_merge( $base['colors'], is_array( $saved['colors'] ?? null ) ? $saved['colors'] : [] );
	return $merged;
}

/**
 * Sanitize incoming settings payload from admin form.
 */
function sanitize_settings( array $input ): array {
	$d      = default_settings();
	$colors = $d['colors'];
	if ( isset( $input['colors'] ) && is_array( $input['colors'] ) ) {
		foreach ( $colors as $k => $fallback ) {
			$hex          = sanitize_hex_color( (string) ( $input['colors'][ $k ] ?? '' ) );
			$colors[ $k ] = $hex ?: $fallback;
		}
	}

	$wa = preg_replace( '/[^\d]/', '', (string) ( $input['whatsapp'] ?? '' ) );

	return [
		'enable_home'       => empty( $input['enable_home'] ) ? 0 : 1,
		'enable_shop'       => empty( $input['enable_shop'] ) ? 0 : 1,
		'skin_wc_pages'     => empty( $input['skin_wc_pages'] ) ? 0 : 1,
		'sa_checkout_ux'    => empty( $input['sa_checkout_ux'] ) ? 0 : 1,
		'name'              => sanitize_text_field( (string) ( $input['name'] ?? $d['name'] ) ) ?: $d['name'],
		'label'             => sanitize_text_field( (string) ( $input['label'] ?? $d['label'] ) ),
		'category'          => sanitize_text_field( (string) ( $input['category'] ?? $d['category'] ) ),
		'hero_title'        => sanitize_text_field( (string) ( $input['hero_title'] ?? $d['hero_title'] ) ) ?: $d['hero_title'],
		'hero_title_soft'   => sanitize_text_field( (string) ( $input['hero_title_soft'] ?? $d['hero_title_soft'] ) ),
		'hero_text'         => sanitize_text_field( (string) ( $input['hero_text'] ?? $d['hero_text'] ) ),
		'hero_cta'          => sanitize_text_field( (string) ( $input['hero_cta'] ?? $d['hero_cta'] ) ) ?: $d['hero_cta'],
		'hero_secondary'    => sanitize_text_field( (string) ( $input['hero_secondary'] ?? $d['hero_secondary'] ) ),
		'announcement'      => sanitize_text_field( (string) ( $input['announcement'] ?? '' ) ),
		'whatsapp'          => substr( (string) $wa, 0, 18 ),
		'free_shipping_min' => max( 0, min( 50000, absint( $input['free_shipping_min'] ?? $d['free_shipping_min'] ) ) ),
		'gift_wrap_enabled' => empty( $input['gift_wrap_enabled'] ) ? 0 : 1,
		'gift_wrap_fee'     => max( 0, min( 500, absint( $input['gift_wrap_fee'] ?? $d['gift_wrap_fee'] ) ) ),
		'gift_wrap_label'   => sanitize_text_field( (string) ( $input['gift_wrap_label'] ?? $d['gift_wrap_label'] ) ) ?: $d['gift_wrap_label'],
		'per_page'          => max( 8, min( 60, absint( $input['per_page'] ?? $d['per_page'] ) ) ),
		'logo_id'           => absint( $input['logo_id'] ?? 0 ),
		'hero_image_id'     => absint( $input['hero_image_id'] ?? 0 ),
		'cr_number'         => sanitize_text_field( (string) ( $input['cr_number'] ?? '' ) ),
		'show_trust_badges' => empty( $input['show_trust_badges'] ) ? 0 : 1,
		'footer_note'       => sanitize_text_field( (string) ( $input['footer_note'] ?? $d['footer_note'] ) ),
		'colors'            => $colors,
	];
}

/**
 * Emit CSS custom properties matching the Falulah luxury palette.
 */
function css_tokens( ?array $opts = null ): string {
	$opts = $opts ?? get_settings();
	$c    = $opts['colors'];
	$map  = [
		'--accent'      => $c['accent'],
		'--accent-soft' => $c['accent_soft'],
		'--ink'         => $c['ink'],
		'--muted'       => $c['muted'],
		'--paper'       => $c['paper'],
		'--soft'        => $c['soft'],
		'--sand'        => $c['sand'],
		'--line'        => $c['line'],
		'--sale'        => $c['sale'],
		'--wa'          => $c['wa'],
	];
	$out = [];
	foreach ( $map as $var => $val ) {
		$hex = sanitize_hex_color( (string) $val );
		if ( $hex ) {
			$out[] = $var . ':' . $hex;
		}
	}
	return implode( ';', $out );
}

/**
 * Resolve uploaded custom logo URL (falls back to WordPress site custom_logo, or empty for vector SVG emblem).
 */
function brand_logo_url( ?array $opts = null ): string {
	$opts = $opts ?? get_settings();
	$id   = absint( $opts['logo_id'] ?? 0 );
	if ( $id <= 0 ) {
		$id = absint( get_theme_mod( 'custom_logo', 0 ) );
	}
	if ( $id > 0 ) {
		$url = wp_get_attachment_image_url( $id, 'medium' );
		if ( is_string( $url ) && '' !== $url ) {
			return esc_url_raw( $url );
		}
	}
	return '';
}

/**
 * Resolve uploaded custom Hero photo URL (empty = use bundled editorial hero-abayas.webp).
 */
function custom_hero_url( ?array $opts = null ): string {
	$opts = $opts ?? get_settings();
	$id   = absint( $opts['hero_image_id'] ?? 0 );
	if ( $id > 0 ) {
		$url = wp_get_attachment_image_url( $id, 'large' );
		if ( is_string( $url ) && '' !== $url ) {
			return esc_url_raw( $url );
		}
	}
	return '';
}

/**
 * Default editorial Hero WebP URL bundled inside the plugin.
 */
function default_hero_url(): string {
	return esc_url_raw( plugin_dir_url( PLUGIN_FILE ) . 'assets/demo/hero-abayas.webp' );
}

/**
 * Inline Falulah silk-ribbon calligraphy monogram SVG (crisp vector on any background).
 */
function monogram_svg( int $size = 24 ): string {
	return '<svg viewBox="0 0 48 48" width="' . $size . '" height="' . $size . '" fill="none" aria-hidden="true">'
		. '<path d="M24 6C17 14 14 21 19 27c4.5 5 11.5 5.5 14 12" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>'
		. '<path d="M31 12c-5 5-15 8-15 16 0 5 4.5 9 10 9 5.5 0 9.5-3.5 9.5-8.5 0-4.2-3.2-7-7.5-7" stroke="#B59678" stroke-width="2.2" stroke-linecap="round"/>'
		. '<circle cx="33" cy="10" r="2.3" fill="#B59678"/>'
		. '</svg>';
}

/**
 * Inline SVG favicon fallback when WordPress Site Icon is not configured.
 */
function favicon_link_html( ?array $opts = null ): string {
	if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
		return '';
	}
	$opts   = $opts ?? get_settings();
	$ink    = sanitize_hex_color( (string) ( $opts['colors']['ink'] ?? '#031326' ) ) ?: '#031326';
	$accent = sanitize_hex_color( (string) ( $opts['colors']['accent'] ?? '#B59678' ) ) ?: '#B59678';
	$svg    = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
		. '<rect width="64" height="64" rx="16" fill="' . $ink . '"/>'
		. '<g transform="translate(8,8)" fill="none">'
		. '<path d="M24 6C17 14 14 21 19 27c4.5 5 11.5 5.5 14 12" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/>'
		. '<path d="M31 12c-5 5-15 8-15 16 0 5 4.5 9 10 9 5.5 0 9.5-3.5 9.5-8.5 0-4.2-3.2-7-7.5-7" stroke="' . $accent . '" stroke-width="2.4" stroke-linecap="round"/>'
		. '<circle cx="33" cy="10" r="2.5" fill="' . $accent . '"/>'
		. '</g></svg>';
	return '<link rel="icon" type="image/svg+xml" href="data:image/svg+xml;charset=utf-8,' . rawurlencode( $svg ) . '">';
}

/**
 * Policy page definitions generated by Falulah Store.
 */
function policy_page_specs(): array {
	return [
		'shipping' => [ 'slug' => 'shipping-delivery', 'title' => 'الشحن والتوصيل' ],
		'returns'  => [ 'slug' => 'returns-exchange',  'title' => 'الاستبدال والاسترجاع' ],
		'terms'    => [ 'slug' => 'terms-conditions',  'title' => 'الشروط والأحكام' ],
		'privacy'  => [ 'slug' => 'privacy-policy',    'title' => 'سياسة الخصوصية' ],
	];
}

/**
 * Collect published Falulah policy page IDs for unified header/footer branding.
 */
function policy_page_ids(): array {
	$ids   = [];
	$saved = get_option( PAGES_OPT, [] );
	if ( is_array( $saved ) ) {
		foreach ( $saved as $pid ) {
			$pid = (int) $pid;
			if ( $pid > 0 && 'publish' === get_post_status( $pid ) ) {
				$ids[] = $pid;
			}
		}
	}
	$privacy_id = (int) get_option( 'wp_page_for_privacy_policy', 0 );
	if ( $privacy_id > 0 && 'publish' === get_post_status( $privacy_id ) ) {
		$ids[] = $privacy_id;
	}
	if ( function_exists( 'wc_get_page_id' ) ) {
		$terms_id = (int) wc_get_page_id( 'terms' );
		if ( $terms_id > 0 && 'publish' === get_post_status( $terms_id ) ) {
			$ids[] = $terms_id;
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Published policy page links for storefront & WooCommerce footers.
 */
function footer_policy_links(): array {
	$links  = [];
	$saved  = get_option( PAGES_OPT, [] );
	$seen   = [];
	$append = static function ( int $pid, string $fallback ) use ( &$links, &$seen ): void {
		if ( $pid <= 0 || isset( $seen[ $pid ] ) || 'publish' !== get_post_status( $pid ) ) {
			return;
		}
		$url = get_permalink( $pid );
		if ( is_string( $url ) && '' !== $url ) {
			$seen[ $pid ] = true;
			$links[]      = [ 'title' => get_the_title( $pid ) ?: $fallback, 'url' => $url ];
		}
	};

	if ( is_array( $saved ) ) {
		foreach ( policy_page_specs() as $key => $spec ) {
			$append( (int) ( $saved[ $key ] ?? 0 ), $spec['title'] );
		}
	}
	if ( empty( $links ) ) {
		foreach ( policy_page_specs() as $spec ) {
			$page = get_page_by_path( $spec['slug'] );
			if ( $page instanceof \WP_Post ) {
				$append( $page->ID, $spec['title'] );
			}
		}
	}
	return $links;
}

/**
 * Reflect actually enabled WooCommerce payment gateways in footer badges (never fake badges).
 */
function active_payment_badges( ?array $opts = null ): array {
	$opts   = $opts ?? get_settings();
	$badges = [];
	if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
		foreach ( WC()->payment_gateways()->payment_gateways() as $gw ) {
			if ( 'yes' !== ( $gw->enabled ?? 'no' ) ) {
				continue;
			}
			$id = (string) $gw->id;
			if ( 'falulah_whatsapp' === $id ) {
				$wa = preg_replace( '/[^\d]/', '', (string) ( $gw->get_option( 'whatsapp_number', '' ) ?: ( $opts['whatsapp'] ?? '' ) ) );
				if ( '' === $wa ) {
					continue;
				}
				$badges[] = 'الطلب والدفع عبر واتساب';
			} elseif ( 'cod' === $id ) {
				$badges[] = 'الدفع عند الاستلام';
			} elseif ( 'bacs' === $id ) {
				$badges[] = 'التحويل البنكي';
			} else {
				$title = trim( wp_strip_all_tags( (string) ( $gw->get_title() ?: $gw->method_title ) ) );
				if ( '' !== $title ) {
					$badges[] = $title;
				}
			}
		}
	}
	return array_values( array_unique( $badges ) );
}

/**
 * Currency formatting configuration from WooCommerce.
 */
function currency_config(): array {
	$code   = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'SAR';
	$symbol = function_exists( 'get_woocommerce_currency_symbol' )
		? html_entity_decode( wp_strip_all_tags( get_woocommerce_currency_symbol( $code ) ), ENT_QUOTES, 'UTF-8' )
		: 'ر.س';
	$pos    = (string) get_option( 'woocommerce_currency_pos', 'right_space' );
	$dec    = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
	$sep    = function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.';
	$thous  = function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',';

	return [
		'code'        => $code,
		'symbol'      => $symbol,
		'position'    => $pos,
		'decimals'    => max( 0, min( 4, $dec ) ),
		'decimalSep'  => $sep,
		'thousandSep' => $thous,
	];
}
