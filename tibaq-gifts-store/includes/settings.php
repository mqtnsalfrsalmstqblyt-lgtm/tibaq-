<?php
namespace Tibaq\GiftsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Default configuration for TIBAQ Gifts Store.
 */
function default_settings(): array {
	return [
		'enabled'           => 1,
		'skin_wc_pages'     => 1,
		'sa_checkout_ux'    => 1,
		'show_trust_badges' => 1,
		'name'              => 'هدايا طباق',
		'label'             => 'TIBAQ GIFTS',
		'logo_id'           => 0,
		'hero_image_id'     => 0,
		'hero_first'        => 'لكلّ لَمّة',
		'hero_second'       => 'لعبتها',
		'hero_desc'         => 'اختر لعبة تناسب عددكم ووقتكم، أو هدية تحمل كلماتك.',
		'hero_cta'          => 'ساعدني أختار',
		'about_title'       => 'عن طباق',
		'about_text'        => 'في طباق نختار ألعاب الطاولة والبطاقات والهدايا التي تجمع الأصدقاء والعائلة حول طاولة واحدة.',
		'shipping_text'     => 'أدخل عنوانك عند إتمام الطلب لتظهر خيارات الشحن المتاحة وتكلفتها قبل التأكيد. يتفعّل الشحن المجاني تلقائياً عند تجاوز الحد المحدّد.',
		'return_text'       => 'يمكن طلب الاستبدال أو الإرجاع خلال 7 أيام من الاستلام بشرط بقاء اللعبة أو الهدية بتغليفها الأصلي السليم.',
		'whatsapp'          => '',
		'email'             => '',
		'cr_number'         => '',
		'free_shipping_min' => 200,
		'gift_wrap_enabled' => 1,
		'gift_wrap_fee'     => 15,
		'gift_wrap_label'   => 'تغليف هدية فاخر مع بطاقة إهداء',
		'footer_note'       => '© هدايا طباق — جميع الحقوق محفوظة',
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

	foreach ( [ 'name', 'label', 'hero_first', 'hero_second', 'hero_cta', 'about_title', 'cr_number', 'gift_wrap_label', 'footer_note' ] as $text_key ) {
		$val              = isset( $input[ $text_key ] ) ? sanitize_text_field( wp_unslash( (string) $input[ $text_key ] ) ) : $def[ $text_key ];
		$out[ $text_key ] = ( '' === $val && in_array( $text_key, [ 'name', 'hero_first', 'hero_second', 'hero_cta', 'gift_wrap_label' ], true ) ) ? $def[ $text_key ] : $val;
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
 * Resolve brand logo URL (explicit uploaded logo_id ONLY — never inherits stale theme custom_logo).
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
	return plugin_dir_url( PLUGIN_FILE ) . 'assets/demo/hero.webp';
}

function letter_image_url(): string {
	return plugin_dir_url( PLUGIN_FILE ) . 'assets/demo/letter.webp';
}

function favicon_link_html(): string {
	if ( has_site_icon() ) {
		return '';
	}
	return '<link rel="icon" href="' . esc_url( default_logo_url() ) . '" type="image/svg+xml">';
}

/**
 * Brand design tokens shared between standalone storefront and WooCommerce pages.
 */
function css_tokens(): string {
	return '--ink:#162540;--ink-soft:#253A5E;--gold:#FFDA38;--gold-hover:#F5CA18;--coral:#BD3142;--paper:#FFFFFF;--soft:#F5F6F7;--warm:#FFF4DB;--line:#E5E8EB;--muted:#586579;--wa:#126E38;--wa-hover:#0E562C;--ok:#156346;--r-card:20px;--r-btn:12px;--r-pill:999px;';
}

/**
 * Active payment method badges synced strictly with enabled WooCommerce payment gateways.
 */
function active_payment_badges( ?array $opts = null ): array {
	if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
		return [];
	}
	$opts     = $opts ?? get_settings();
	$gateways = WC()->payment_gateways()->get_available_payment_gateways();
	$badges   = [];
	foreach ( $gateways as $id => $gw ) {
		if ( 'tibaq_whatsapp' === $id ) {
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
 * Ensure the 4 store policy pages exist cleanly without overwriting merchant-edited content.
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
			'content' => '<p>' . esc_html( $opts['shipping_text'] ) . '</p><p>يتم تجهيز طلبات الألعاب والهدايا بعناية وتغليفها بما يحمي العلبة أثناء الشحن. تُرسل تفاصيل التتبع فور تسليم الطلب لشركة الشحن.</p>',
		],
		'returns-exchange'  => [
			'title'   => 'الاستبدال والإرجاع',
			'content' => '<p>' . esc_html( $opts['return_text'] ) . '</p><p>لطلب الاستبدال أو الإرجاع، تواصل معنا مع رقم الطلب وصورة واضحة للمنتج وسيتم خدمتك بأسرع وقت.</p>',
		],
		'terms-conditions'  => [
			'title'   => 'الشروط والأحكام',
			'content' => '<p>بإتمامك الطلب من ' . esc_html( $opts['name'] ) . ' فإنك توافق على سياسات الشحن والاستبدال والأسعار المعلنة وقت تأكيد الطلب. نحتفظ بحق التواصل لتأكيد العنوان أو تفاصيل الإهداء قبل الشحن.</p>',
		],
		'privacy-policy'    => [
			'title'   => 'سياسة الخصوصية',
			'content' => '<p>نحترم خصوصيتك ونستخدم بياناتك فقط لتنفيذ طلبك وتوصيله والتواصل معك بشأنه. تُحفظ المفضلة محلياً في متصفحك، وتُحفظ عبارة الإهداء ضمن تفاصيل طلبك في المتجر فقط.</p>',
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
 * Clean inline SVG icon set (crisp unified stroke, zero external icon libraries).
 */
function icon_svg( string $id, int $size = 20 ): string {
	$paths = [
		'people'  => '<circle cx="9" cy="7.5" r="3.4"/><path d="M2 20v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1M16 4a3.5 3.5 0 0 1 0 7m2 3q4 1 4 6"/>',
		'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/>',
		'age'     => '<circle cx="12" cy="12" r="9"/><path d="M8 14q4 5 8 0M9 9v1m6-1v1"/>',
		'account' => '<circle cx="12" cy="7" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'tune'    => '<path d="M3 7h4m6 0h8M3 17h8m6 0h4"/><circle cx="10" cy="7" r="3"/><circle cx="14" cy="17" r="3"/>',
		'bag'     => '<path d="M5 7h14l1.1 12a2 2 0 0 1-2 2H5.9a2 2 0 0 1-2-2L5 7ZM9 9V6a3 3 0 0 1 6 0v3"/>',
		'heart'   => '<path d="M12 21C9 18 2 14 2 8.5a5.5 5.5 0 0 1 10-3 5.5 5.5 0 0 1 10 3C22 14 15 18 12 21Z"/>',
		'search'  => '<circle cx="10.5" cy="10.5" r="7.7"/><path d="m16.5 16.5 5 5"/>',
		'next'    => '<path d="M21 12H3m8-8-8 8 8 8"/>',
		'down'    => '<path d="m6 9 6 6 6-6"/>',
		'menu'    => '<path d="M2 5h20M2 12h20M2 19h15"/>',
		'close'   => '<path d="m5 5 14 14M19 5 5 19"/>',
		'plus'    => '<path d="M12 5v14M5 12h14"/>',
		'minus'   => '<path d="M5 12h14"/>',
		'gift'    => '<path d="M12 8C1 8 5-3 12 8c7-11 11 0 0 0Zm0 0v13M3 8h18v5H3zM5 13v8h14v-8"/>',
		'dice'    => '<rect x="3" y="3" width="18" height="18" rx="4"/><path stroke-width="2.8" d="M8 8h.01M16 8h.01M12 12h.01M8 16h.01M16 16h.01"/>',
		'wa'      => '<path d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 20.5l1.6-5.1A8.5 8.5 0 1 1 21 11.5Z"/>',
		'trash'   => '<path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/>',
		'check'   => '<path d="m5 12 5 5L20 7"/>',
	];
	return '<svg aria-hidden="true" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">' . ( $paths[ $id ] ?? '' ) . '</svg>';
}

/**
 * Cleanly resolve currency symbol as plain text for JS & WhatsApp messages.
 */
function currency_symbol_plain(): string {
	if ( ! function_exists( 'get_woocommerce_currency_symbol' ) ) {
		return 'ر.س';
	}
	return html_entity_decode( wp_strip_all_tags( get_woocommerce_currency_symbol() ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Safe mb_strlen helper when mbstring is unavailable on minimal PHP hosts.
 */
function str_len_utf8( string $text ): int {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
}

function str_sub_utf8( string $text, int $start, int $length ): string {
	return function_exists( 'mb_substr' ) ? mb_substr( $text, $start, $length, 'UTF-8' ) : substr( $text, $start, $length );
}
