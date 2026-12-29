<?php
namespace Tibaq\Atheela\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Ensure WooCommerce session & cart are loaded for wc-ajax calls.
 */
function ensure_wc_cart( bool $create_session = false ): bool {
	if ( ! function_exists( 'WC' ) || ! WC() ) {
		return false;
	}
	if ( null === WC()->session && method_exists( WC(), 'initialize_session' ) ) {
		WC()->initialize_session();
	}
	if ( $create_session && WC()->session && ! WC()->session->has_session() ) {
		WC()->session->set_customer_session_cookie( true );
	}
	if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}
	return null !== WC()->cart;
}

/**
 * Serialize real WC()->cart state for the storefront drawer & card counters.
 */
function serialize_cart(): array {
	if ( ! ensure_wc_cart( false ) ) {
		return [
			'items'             => [],
			'count'             => 0,
			'subtotal'          => 0,
			'shipping'          => 0,
			'hasShipping'       => false,
			'discount'          => 0,
			'total'             => 0,
			'coupons'           => [],
			'freeShippingGoal'  => 0,
			'freeShippingLeft'  => 0,
			'productQuantities' => (object) [],
		];
	}

	WC()->cart->calculate_totals();
	$placeholder = placeholder_url();
	$items       = [];
	$by_product  = [];

	foreach ( WC()->cart->get_cart() as $cart_key => $entry ) {
		$product = $entry['data'] ?? null;
		if ( ! $product instanceof \WC_Product || ! $product->exists() ) {
			continue;
		}
		$qty        = (int) ( $entry['quantity'] ?? 0 );
		$product_id = (int) ( $entry['product_id'] ?? $product->get_id() );
		$var_id     = (int) ( $entry['variation_id'] ?? 0 );

		$by_product[ $product_id ] = ( $by_product[ $product_id ] ?? 0 ) + $qty;

		$unit_display = wc_get_price_to_display( $product );
		$unit_minor   = to_minor( $unit_display ) ?? 0;
		$line_sub     = WC()->cart->display_prices_including_tax()
			? (float) ( $entry['line_subtotal'] ?? 0 ) + (float) ( $entry['line_subtotal_tax'] ?? 0 )
			: (float) ( $entry['line_subtotal'] ?? 0 );
		$line_minor   = to_minor( $line_sub ) ?? ( $unit_minor * $qty );

		$img_id = (int) $product->get_image_id();
		if ( $img_id <= 0 && $var_id > 0 ) {
			$parent = wc_get_product( $product_id );
			if ( $parent ) {
				$img_id = (int) $parent->get_image_id();
			}
		}
		$thumb = image_url( $img_id, [ 'woocommerce_thumbnail', 'thumbnail', 'medium' ], $placeholder );

		$meta_parts = [];
		if ( ! empty( $entry['variation'] ) && is_array( $entry['variation'] ) ) {
			foreach ( $entry['variation'] as $attr_k => $attr_v ) {
				if ( '' === (string) $attr_v ) {
					continue;
				}
				$taxonomy  = str_replace( 'attribute_', '', $attr_k );
				$attr_name = wc_attribute_label( $taxonomy, $product );
				$val_label = (string) $attr_v;
				if ( taxonomy_exists( $taxonomy ) ) {
					$t = get_term_by( 'slug', $attr_v, $taxonomy );
					if ( $t instanceof \WP_Term ) {
						$val_label = $t->name;
					}
				}
				$meta_parts[] = $attr_name . ': ' . $val_label;
			}
		}

		$stock_id = $product->managing_stock() ? (int) $product->get_stock_managed_by_id() : 0;

		$items[] = [
			'key'         => (string) $cart_key,
			'productId'   => $product_id,
			'variationId' => $var_id,
			'stockId'     => $stock_id,
			'name'        => wp_strip_all_tags( $product->get_name() ),
			'meta'        => implode( ' · ', $meta_parts ),
			'url'         => esc_url_raw( $product->get_permalink( $entry ) ),
			'thumb'       => $thumb,
			'qty'         => $qty,
			'max'         => max_units( $product ),
			'unitPrice'   => $unit_minor,
			'lineTotal'   => $line_minor,
		];
	}

	$incl_tax = WC()->cart->display_prices_including_tax();
	$subtotal = to_minor(
		$incl_tax
			? WC()->cart->get_subtotal() + WC()->cart->get_subtotal_tax()
			: WC()->cart->get_subtotal()
	) ?? 0;
	$discount = to_minor(
		$incl_tax
			? WC()->cart->get_discount_total() + WC()->cart->get_discount_tax()
			: WC()->cart->get_discount_total()
	) ?? 0;
	$needs_ship   = WC()->cart->needs_shipping();
	$shipping     = $needs_ship
		? ( to_minor(
			$incl_tax
				? (float) WC()->cart->get_shipping_total() + (float) WC()->cart->get_shipping_tax()
				: (float) WC()->cart->get_shipping_total()
		) ?? 0 )
		: 0;
	$chosen_ship  = ( WC()->session && is_array( WC()->session->get( 'chosen_shipping_methods' ) ) )
		? array_filter( WC()->session->get( 'chosen_shipping_methods' ) )
		: [];
	$has_shipping = $shipping > 0 || ( $needs_ship && ! empty( $chosen_ship ) );
	$total        = to_minor( WC()->cart->get_total( 'edit' ) ) ?? max( 0, $subtotal - $discount + $shipping );

	$coupons = [];
	foreach ( WC()->cart->get_applied_coupons() as $code ) {
		$amt       = to_minor( WC()->cart->get_coupon_discount_amount( $code, ! $incl_tax ) ) ?? 0;
		$coupons[] = [ 'code' => (string) $code, 'amount' => $amt ];
	}

	$opts      = get_settings();
	$dec       = currency_config()['decimals'];
	$goal      = (int) $opts['free_shipping_min'] > 0 ? (int) $opts['free_shipping_min'] * ( 10 ** $dec ) : 0;
	$net_sub   = max( 0, $subtotal - $discount );
	$remaining = $goal > 0 ? max( 0, $goal - $net_sub ) : 0;

	return [
		'items'             => $items,
		'count'             => (int) WC()->cart->get_cart_contents_count(),
		'subtotal'          => $subtotal,
		'shipping'          => $shipping,
		'hasShipping'       => $has_shipping,
		'discount'          => $discount,
		'total'             => $total,
		'coupons'           => $coupons,
		'freeShippingGoal'  => $goal,
		'freeShippingLeft'  => $remaining,
		'productQuantities' => empty( $by_product ) ? (object) [] : $by_product,
	];
}

/**
 * Collect and clear WooCommerce error notices into a clean plain-text Arabic string.
 */
function pop_wc_error( string $fallback ): string {
	if ( ! function_exists( 'wc_get_notices' ) ) {
		return $fallback;
	}
	$errors = wc_get_notices( 'error' );
	wc_clear_notices();
	if ( ! empty( $errors ) ) {
		$first = $errors[0];
		$msg   = is_array( $first ) ? ( $first['notice'] ?? '' ) : (string) $first;
		$msg   = trim( wp_strip_all_tags( html_entity_decode( $msg, ENT_QUOTES, 'UTF-8' ) ) );
		if ( '' !== $msg ) {
			return $msg;
		}
	}
	return $fallback;
}

function ajax_headers(): void {
	nocache_headers();
	header( 'Cache-Control: private, no-store, max-age=0' );
}

function verify_ajax_nonce(): void {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, NONCE_ACT ) ) {
		wp_send_json( [ 'ok' => false, 'code' => 'bad_nonce', 'message' => 'انتهت صلاحية الجلسة. حدّثي الصفحة وحاولي مجددًا.' ], 403 );
	}
}

/**
 * GET /?wc-ajax=atheela_cart — returns live real cart + fresh nonce (safe behind page caches).
 */
function ajax_cart(): void {
	ajax_headers();
	ensure_wc_cart( false );
	wp_send_json( [
		'ok'    => true,
		'nonce' => wp_create_nonce( NONCE_ACT ),
		'cart'  => serialize_cart(),
	], 200 );
}

/**
 * POST /?wc-ajax=atheela_add — add simple or variable product to real WC()->cart.
 */
function ajax_add(): void {
	ajax_headers();
	verify_ajax_nonce();
	if ( ! ensure_wc_cart( true ) ) {
		wp_send_json( [ 'ok' => false, 'message' => 'تعذّر الاتصال بسلة المتجر.' ], 503 );
	}

	$product_id   = absint( $_POST['product_id'] ?? 0 );
	$variation_id = absint( $_POST['variation_id'] ?? 0 );
	$quantity     = max( 1, min( 99, absint( $_POST['quantity'] ?? 1 ) ) );
	$variation    = [];

	if ( isset( $_POST['variation'] ) && is_string( $_POST['variation'] ) && '' !== $_POST['variation'] ) {
		$decoded = json_decode( wp_unslash( $_POST['variation'] ), true );
		if ( is_array( $decoded ) ) {
			foreach ( $decoded as $k => $v ) {
				if ( is_string( $k ) && is_string( $v ) && str_starts_with( $k, 'attribute_' ) ) {
					$variation[ sanitize_text_field( $k ) ] = sanitize_text_field( $v );
				}
			}
		}
	}

	$product = wc_get_product( $product_id );
	if ( ! $product instanceof \WC_Product || 'publish' !== $product->get_status() ) {
		wp_send_json( [ 'ok' => false, 'message' => 'المنتج غير متوفر حاليًا.' ], 404 );
	}
	if ( $product->is_type( 'variable' ) && $variation_id <= 0 ) {
		wp_send_json( [ 'ok' => false, 'message' => 'يرجى اختيار الخيارات المطلوبة أولًا.' ], 400 );
	}

	wc_clear_notices();
	$added = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation );
	if ( ! $added ) {
		wp_send_json( [
			'ok'      => false,
			'message' => pop_wc_error( 'تعذّرت إضافة القطعة إلى السلة. تحقّقي من الكمية المتاحة.' ),
			'cart'    => serialize_cart(),
		], 409 );
	}

	wc_clear_notices();
	wp_send_json( [
		'ok'   => true,
		'cart' => serialize_cart(),
	], 200 );
}

/**
 * POST /?wc-ajax=atheela_update — update item quantity or remove item (qty=0).
 */
function ajax_update(): void {
	ajax_headers();
	verify_ajax_nonce();
	if ( ! ensure_wc_cart( true ) ) {
		wp_send_json( [ 'ok' => false, 'message' => 'تعذّر تحديث السلة.' ], 503 );
	}

	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['key'] ) ) : '';
	$qty = max( 0, min( 99, absint( $_POST['quantity'] ?? 0 ) ) );

	if ( '' === $key || ! WC()->cart->get_cart_item( $key ) ) {
		wp_send_json( [ 'ok' => false, 'message' => 'العنصر غير موجود في السلة.', 'cart' => serialize_cart() ], 404 );
	}

	wc_clear_notices();
	if ( 0 === $qty ) {
		WC()->cart->remove_cart_item( $key );
	} else {
		$item    = WC()->cart->get_cart_item( $key );
		$product = $item['data'] ?? null;
		if ( $product instanceof \WC_Product ) {
			$max      = max_units( $product );
			$stock_id = $product->managing_stock() ? (int) $product->get_stock_managed_by_id() : 0;
			if ( $stock_id > 0 && $max > 0 ) {
				$other_reserved = 0;
				foreach ( WC()->cart->get_cart() as $other_key => $other_entry ) {
					if ( $other_key === $key ) {
						continue;
					}
					$op = $other_entry['data'] ?? null;
					if ( $op instanceof \WC_Product && $op->managing_stock() && (int) $op->get_stock_managed_by_id() === $stock_id ) {
						$other_reserved += (int) ( $other_entry['quantity'] ?? 0 );
					}
				}
				$max = max( 0, $max - $other_reserved );
			}
			if ( $max > 0 && $qty > $max ) {
				wp_send_json( [
					'ok'      => false,
					'message' => sprintf( 'الحد المتاح لهذه القطعة هو %d.', $max ),
					'cart'    => serialize_cart(),
				], 409 );
			}
		}
		WC()->cart->set_quantity( $key, $qty, true );
	}
	wc_clear_notices();

	wp_send_json( [
		'ok'   => true,
		'cart' => serialize_cart(),
	], 200 );
}

/**
 * POST /?wc-ajax=atheela_coupon — apply or remove a real WooCommerce coupon.
 */
function ajax_coupon(): void {
	ajax_headers();
	verify_ajax_nonce();
	if ( ! ensure_wc_cart( true ) ) {
		wp_send_json( [ 'ok' => false, 'message' => 'تعذّر تطبيق كود الخصم.' ], 503 );
	}

	$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( (string) $_POST['mode'] ) ) : 'apply';
	$code = isset( $_POST['code'] ) ? wc_format_coupon_code( wp_unslash( (string) $_POST['code'] ) ) : '';
	if ( '' === $code ) {
		wp_send_json( [ 'ok' => false, 'message' => 'أدخلي كود الخصم أولًا.', 'cart' => serialize_cart() ], 400 );
	}

	wc_clear_notices();
	if ( 'remove' === $mode ) {
		WC()->cart->remove_coupon( $code );
		wc_clear_notices();
		wp_send_json( [ 'ok' => true, 'message' => 'تمت إزالة كود الخصم.', 'cart' => serialize_cart() ], 200 );
	}

	$ok = WC()->cart->apply_coupon( $code );
	if ( ! $ok ) {
		wp_send_json( [
			'ok'      => false,
			'message' => pop_wc_error( 'كود الخصم غير صالح أو غير قابل للتطبيق على السلة الحالية.' ),
			'cart'    => serialize_cart(),
		], 400 );
	}
	wc_clear_notices();
	wp_send_json( [ 'ok' => true, 'message' => 'تم تطبيق كود الخصم بنجاح.', 'cart' => serialize_cart() ], 200 );
}

/**
 * GET /?wc-ajax=atheela_catalog — live paginated/filtered/sorted product feed or single product lookup.
 */
function ajax_catalog(): void {
	ajax_headers();
	$single_id = absint( $_GET['product_id'] ?? 0 );
	if ( $single_id > 0 ) {
		$product = fetch_single_product( $single_id );
		if ( ! $product ) {
			wp_send_json( [ 'ok' => false, 'message' => 'المنتج غير متوفر.' ], 404 );
		}
		wp_send_json( [ 'ok' => true, 'product' => $product ], 200 );
	}
	$data = query_catalog( [
		'page'     => absint( $_GET['page'] ?? 1 ),
		'category' => sanitize_title( wp_unslash( (string) ( $_GET['category'] ?? 'all' ) ) ),
		'search'   => sanitize_text_field( wp_unslash( (string) ( $_GET['search'] ?? '' ) ) ),
		'sort'     => sanitize_key( wp_unslash( (string) ( $_GET['sort'] ?? 'curated' ) ) ),
	] );
	wp_send_json( [ 'ok' => true ] + $data, 200 );
}

foreach ( [ 'cart', 'add', 'update', 'coupon', 'catalog' ] as $endpoint ) {
	add_action( 'wc_ajax_atheela_' . $endpoint, __NAMESPACE__ . '\\ajax_' . $endpoint );
	add_action( 'wc_ajax_nopriv_atheela_' . $endpoint, __NAMESPACE__ . '\\ajax_' . $endpoint );
}
