<?php
namespace Rawnaq\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Default settings for Rawnaq Jewelry & Accessories Store.
 */
function default_settings(): array {
	return [
		'enabled'           => 1,
		'skin_wc_pages'     => 1,
		'sa_checkout_ux'    => 1,
		'show_trust_badges' => 1,
		'name'              => 'رونق',
		'label'             => 'RAWNAQ JEWELRY',
		'subtitle'          => 'للإكسسوارات النسائية',
		'logo_id'           => 0,
		'hero_image_id'     => 0,
		'hero_eyebrow'      => 'طلاء ذهب عيار 18 · تغليف مخملي فاخر',
		'hero_title'        => 'لمسة رونق تليق بكل إطلالة',
		'hero_desc'         => 'تصاميم ناعمة مطلية بالذهب عيار 18 ومرصّعة باللؤلؤ والكريستال، بلمعان يدوم وتغليف مخملي جاهز للإهداء.',
		'hero_cta'          => 'تصفّحي التشكيلة',
		'about_title'       => 'عن رونق',
		'about_text'        => 'في رونق نختار إكسسوارات نسائية عصرية مطلية بالذهب ومقاومة للتأكسد، تُقدّم في علب مخملية أنيقة تناسب إطلالتك اليومية وهداياك الخاصة.',
		'shipping_text'     => 'يتم تجهيز الطلبات في علب مخملية أنيقة وشحنها خلال 1–3 أيام عمل، مع شحن مجاني تلقائي للطلبات فوق الحد المحدّد.',
		'return_text'       => 'يمكن طلب الاستبدال أو الإرجاع خلال 7 أيام من الاستلام بشرط بقاء القطعة بحالتها الأصلية وغير مستخدمة داخل علبتها المخملية.',
		'whatsapp'          => '',
		'email'             => '',
		'cr_number'         => '',
		'free_shipping_min' => 250,
		'gift_wrap_enabled' => 1,
		'gift_wrap_fee'     => 20,
		'gift_wrap_label'   => 'تغليف إهداء مخملي مع شريط حريري وبطاقة',
		'footer_note'       => '© رونق للإكسسوارات النسائية — جميع الحقوق محفوظة',
	];
}

function get_settings(): array {
	$saved = get_option( OPTION_KEY, [] );
	if ( ! is_array( $saved ) ) {
		$saved = [];
	}
	return wp_parse_args( $saved, default_settings() );
}

function ensure_default_settings(): void {
	$existing = get_option( OPTION_KEY, null );
	if ( null === $existing || ! is_array( $existing ) ) {
		add_option( OPTION_KEY, default_settings(), '', true );
	} else {
		update_option( OPTION_KEY, wp_parse_args( $existing, default_settings() ), true );
	}
}

function sanitize_settings( array $input ): array {
	$def = default_settings();
	$out = [];

	foreach ( [ 'enabled', 'skin_wc_pages', 'sa_checkout_ux', 'show_trust_badges', 'gift_wrap_enabled' ] as $bool_key ) {
		$out[ $bool_key ] = ! empty( $input[ $bool_key ] ) ? 1 : 0;
	}

	foreach ( [ 'name', 'label', 'subtitle', 'hero_eyebrow', 'hero_title', 'hero_cta', 'about_title', 'cr_number', 'gift_wrap_label', 'footer_note' ] as $text_key ) {
		$val              = isset( $input[ $text_key ] ) ? sanitize_text_field( wp_unslash( (string) $input[ $text_key ] ) ) : $def[ $text_key ];
		$out[ $text_key ] = ( '' === $val && in_array( $text_key, [ 'name', 'hero_title', 'hero_cta', 'gift_wrap_label' ], true ) ) ? $def[ $text_key ] : $val;
	}

	foreach ( [ 'hero_desc', 'about_text', 'shipping_text', 'return_text' ] as $area_key ) {
		$out[ $area_key ] = isset( $input[ $area_key ] ) ? sanitize_textarea_field( wp_unslash( (string) $input[ $area_key ] ) ) : $def[ $area_key ];
	}

	$out['logo_id']           = absint( $input['logo_id'] ?? 0 );
	$out['hero_image_id']     = absint( $input['hero_image_id'] ?? 0 );
	$out['whatsapp']          = preg_replace( '/[^\d]/', '', (string) ( $input['whatsapp'] ?? '' ) );
	$out['email']             = sanitize_email( wp_unslash( (string) ( $input['email'] ?? '' ) ) );
	$out['free_shipping_min'] = max( 0, min( 100000, absint( $input['free_shipping_min'] ?? $def['free_shipping_min'] ) ) );
	$out['gift_wrap_fee']     = max( 0, min( 5000, absint( $input['gift_wrap_fee'] ?? $def['gift_wrap_fee'] ) ) );

	return $out;
}

/**
 * Explicit uploaded logo ONLY — never inherits stale theme custom_logo.
 */
function brand_logo_url( ?array $opts = null ): string {
	$opts = $opts ?? get_settings();
	$id   = absint( $opts['logo_id'] ?? 0 );
	if ( $id > 0 ) {
		$url = wp_get_attachment_image_url( $id, 'medium' );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}
	return '';
}

function default_logo_url(): string {
	return plugin_dir_url( PLUGIN_FILE ) . 'assets/logo.svg';
}

function hero_image_url( ?array $opts = null ): string {
	$opts = $opts ?? get_settings();
	$id   = absint( $opts['hero_image_id'] ?? 0 );
	if ( $id > 0 ) {
		$url = wp_get_attachment_image_url( $id, 'full' );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}
	return plugin_dir_url( PLUGIN_FILE ) . 'assets/demo/hero-accessories.webp';
}

function favicon_link_html(): string {
	if ( has_site_icon() ) {
		return '';
	}
	return '<link rel="icon" href="' . esc_url( default_logo_url() ) . '" type="image/svg+xml">';
}

/**
 * Authentic Rawnaq design tokens (Burgundy Ink + Royal Raspberry + Warm Ivory + Blush + Subtle Mint).
 */
function css_tokens(): string {
	return '--ink:#3D071B;--ink-deep:#2A0412;--brand:#A1134B;--brand-hover:#7F0E3B;--mint:#6EE6B8;--mint-deep:#0E5E44;--paper:#FFFFFF;--canvas:#FBF9F6;--soft:#F5F0EA;--blush:#FDF4F7;--line:#E7DDD6;--muted:#634B54;--sale:#B0183A;--wa:#126E38;--wa-hover:#0E562C;--ok:#126B4A;--r-card:18px;--r-btn:999px;';
}

/**
 * Sync footer payment badges strictly with enabled WooCommerce payment gateways.
 */
function active_payment_badges(): array {
	if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
		return [];
	}
	$gateways = WC()->payment_gateways()->get_available_payment_gateways();
	$badges   = [];
	foreach ( $gateways as $id => $gw ) {
		if ( 'rawnaq_whatsapp' === $id ) {
			$badges[] = 'الطلب عبر واتساب';
		} elseif ( 'cod' === $id ) {
			$badges[] = 'الدفع عند الاستلام';
		} elseif ( 'bacs' === $id ) {
			$badges[] = 'تحويل بنكي';
		} elseif ( false !== stripos( $id, 'mada' ) ) {
			$badges[] = 'مدى';
		} elseif ( false !== stripos( $id, 'apple' ) ) {
			$badges[] = 'Apple Pay';
		} elseif ( false !== stripos( $id, 'tabby' ) ) {
			$badges[] = 'تابي';
		} elseif ( false !== stripos( $id, 'tamara' ) ) {
			$badges[] = 'تمارا';
		} else {
			$title = wp_strip_all_tags( (string) $gw->get_title() );
			if ( '' !== $title ) {
				$badges[] = $title;
			}
		}
	}
	return array_values( array_unique( array_slice( $badges, 0, 6 ) ) );
}

/**
 * Ensure the 4 policy pages exist cleanly without overwriting merchant edits.
 */
function ensure_policy_pages(): array {
	$opts  = get_settings();
	$saved = get_option( PAGES_OPT, [] );
	if ( ! is_array( $saved ) ) {
		$saved = [];
	}

	$defs = [
		'shipping-delivery' => [
			'title'   => 'الشحن والتوصيل',
			'content' => '<p>' . esc_html( $opts['shipping_text'] ) . '</p><p>تُغلف جميع القطع داخل علب رونق المخملية المبطنة لحمايتها أثناء الشحن، مع إرسال رقم التتبع فور التسليم للناقل.</p>',
		],
		'returns-exchange'  => [
			'title'   => 'الاستبدال والإرجاع',
			'content' => '<p>' . esc_html( $opts['return_text'] ) . '</p><p>لطلب الاستبدال أو تعديل المقاس، تواصلي معنا برقم الطلب وسنخدمكِ بكل سرور.</p>',
		],
		'terms-conditions'  => [
			'title'   => 'الشروط والأحكام',
			'content' => '<p>بإتمامكِ الطلب من ' . esc_html( $opts['name'] ) . ' فإنكِ توافقين على سياسات الشحن والاستبدال والأسعار المعلنة وقت تأكيد الطلب.</p>',
		],
		'privacy-policy'    => [
			'title'   => 'سياسة الخصوصية',
			'content' => '<p>نحترم خصوصيتكِ تماماً وتُستخدم بياناتكِ فقط لتجهيز طلبكِ وتوصيله والتواصل معكِ بشأنه. تُحفظ المفضلة محلياً في متصفحكِ فقط.</p>',
		],
	];

	foreach ( $defs as $slug => $meta ) {
		$pid = absint( $saved[ $slug ] ?? 0 );
		if ( $pid > 0 && 'publish' === get_post_status( $pid ) ) {
			continue;
		}
		$existing = get_page_by_path( $slug );
		if ( $existing && 'publish' === $existing->post_status ) {
			$saved[ $slug ] = (int) $existing->ID;
			continue;
		}
		$created = wp_insert_post(
			[
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $meta['title'],
				'post_content' => $meta['content'],
			],
			true
		);
		if ( ! is_wp_error( $created ) && (int) $created > 0 ) {
			$saved[ $slug ] = (int) $created;
		}
	}

	update_option( PAGES_OPT, $saved, true );
	return $saved;
}

function policy_page_ids(): array {
	$saved = get_option( PAGES_OPT, [] );
	if ( ! is_array( $saved ) ) {
		return [];
	}
	return array_values( array_filter( array_map( 'absint', $saved ) ) );
}

function footer_policy_links(): array {
	$saved = get_option( PAGES_OPT, [] );
	if ( ! is_array( $saved ) || empty( $saved ) ) {
		$saved = ensure_policy_pages();
	}
	$links = [];
	foreach ( [ 'shipping-delivery', 'returns-exchange', 'terms-conditions', 'privacy-policy' ] as $slug ) {
		$pid = absint( $saved[ $slug ] ?? 0 );
		if ( $pid > 0 && 'publish' === get_post_status( $pid ) ) {
			$url = get_permalink( $pid );
			if ( is_string( $url ) && '' !== $url ) {
				$links[] = [
					'slug'  => $slug,
					'title' => get_the_title( $pid ),
					'url'   => $url,
				];
			}
		}
	}
	return $links;
}

/**
 * Clean unified inline SVG icon set.
 */
function icon_svg( string $id, int $size = 20 ): string {
	$paths = [
		'account' => '<circle cx="12" cy="7" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'bag'     => '<path d="M5 7h14l1.1 12a2 2 0 0 1-2 2H5.9a2 2 0 0 1-2-2L5 7ZM9 9V6a3 3 0 0 1 6 0v3"/>',
		'heart'   => '<path d="M12 21C9 18 2 14 2 8.5a5.5 5.5 0 0 1 10-3 5.5 5.5 0 0 1 10 3C22 14 15 18 12 21Z"/>',
		'search'  => '<circle cx="10.5" cy="10.5" r="7.7"/><path d="m16.5 16.5 5 5"/>',
		'next'    => '<path d="M21 12H3m8-8-8 8 8 8"/>',
		'down'    => '<path d="m6 9 6 6 6-6"/>',
		'menu'    => '<path d="M2 5h20M2 12h20M2 19h15"/>',
		'close'   => '<path d="m5 5 14 14M19 5 5 19"/>',
		'plus'    => '<path d="M12 5v14M5 12h14"/>',
		'gift'    => '<path d="M12 8C1 8 5-3 12 8c7-11 11 0 0 0Zm0 0v13M3 8h18v5H3zM5 13v8h14v-8"/>',
		'ruler'   => '<path d="M3 15 15 3l6 6-12 12-6-6Zm5-5 2 2m2-6 2 2m-9 5 2 2"/>',
		'sparkle' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/>',
		'wa'      => '<path d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 20.5l1.6-5.1A8.5 8.5 0 1 1 21 11.5Z"/>',
		'shield'  => '<path d="M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/>',
	];
	return '<svg aria-hidden="true" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">' . ( $paths[ $id ] ?? '' ) . '</svg>';
}

function currency_symbol_plain(): string {
	if ( ! function_exists( 'get_woocommerce_currency_symbol' ) ) {
		return 'ر.س';
	}
	return html_entity_decode( wp_strip_all_tags( get_woocommerce_currency_symbol() ), ENT_QUOTES, 'UTF-8' );
}

function str_len_utf8( string $text ): int {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
}
