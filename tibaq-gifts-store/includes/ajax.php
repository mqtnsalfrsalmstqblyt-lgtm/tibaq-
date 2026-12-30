<?php
namespace Tibaq\GiftsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Ensure WooCommerce session & cart are initialized cleanly during AJAX requests.
 */
function ensure_wc_cart(): bool {
	if ( ! function_exists( 'WC' ) ) {
		return false;
	}
	if ( null === WC()->session ) {
		$session_class = apply_filters( 'woocommerce_session_handler', 'WC_Session_Handler' );
		WC()->session  = new $session_class();
		WC()->session->init();
	}
	if ( ! WC()->session->has_session() ) {
		WC()->session->set_customer_session_cookie( true );
	}
	if ( null === WC()->customer ) {
		WC()->customer = new \WC_Customer( get_current_user_id(), true );
	}
	if ( null === WC()->cart ) {
		WC()->cart = new \WC_Cart();
	}
	return true;
}

/**
 * Count total units in the cart sharing a given stockId (enforces parent-managed shared stock across variations).
 */
function cart_qty_for_stock_id( int $stock_id, string $exclude_key = '' ): int {
	if ( ! WC()->cart ) {
		return 0;
	}
	$total = 0;
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		if ( '' !== $exclude_key && $key === $exclude_key ) {
			continue;
		}
		$p = $item['data'] ?? null;
		if ( ! $p instanceof \WC_Product ) {
			continue;
		}
		$sid = method_exists( $p, 'get_stock_managed_by_id' ) ? (int) $p->get_stock_managed_by_id() : (int) $p->get_id();
		if ( $sid === $stock_id ) {
			$total += (int) $item['quantity'];
		}
	}
	return $total;
}

/**
 * Format a numeric amount cleanly with the store currency symbol.
 */
function format_money_plain( float $amount ): string {
	$dec = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;
	$num = ( floor( $amount ) === $amount && $dec > 0 ) ? number_format( $amount, 0, '.', '' ) : number_format( $amount, $dec, '.', '' );
	return $num . ' ' . currency_symbol_plain();
}

/**
 * Build unified JSON cart payload for the Tibaq Drawer, Header Badge, Free Shipping Bar, Gift Wrap & WhatsApp Quick Order.
 */
function build_cart_payload(): array {
	ensure_wc_cart();
	$cart = WC()->cart;
	$cart->calculate_totals();

	$opts   = get_settings();
	$items  = [];
	$wa_rows = [];

	foreach ( $cart->get_cart() as $key => $ci ) {
		$p = $ci['data'] ?? null;
		if ( ! $p instanceof \WC_Product ) {
			continue;
		}
		$pid      = (int) $ci['product_id'];
		$vid      = (int) $ci['variation_id'];
		$qty      = (int) $ci['quantity'];
		$stock_id = method_exists( $p, 'get_stock_managed_by_id' ) ? (int) $p->get_stock_managed_by_id() : (int) $p->get_id();
		$stock_p  = ( $stock_id !== (int) $p->get_id() ) ? wc_get_product( $stock_id ) : $p;
		$max_qty  = ( $stock_p instanceof \WC_Product && $stock_p->managing_stock() && ! $stock_p->backorders_allowed() )
			? max( 0, (int) $stock_p->get_stock_quantity() )
			: null;

		$img_id = (int) $p->get_image_id();
		if ( ! $img_id && $pid ) {
			$parent = wc_get_product( $pid );
			$img_id = $parent ? (int) $parent->get_image_id() : 0;
		}
		$img = $img_id ? (string) wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );

		$meta_labels = [];
		$parent_prod = $pid ? wc_get_product( $pid ) : null;
		if ( ! empty( $ci['variation'] ) && is_array( $ci['variation'] ) ) {
			foreach ( $ci['variation'] as $ak => $av ) {
				if ( '' === $av ) {
					continue;
				}
				$tax = str_replace( 'attribute_', '', $ak );
				$lbl = wc_attribute_label( $tax, $parent_prod ?: $p );
				if ( str_contains( $lbl, '%' ) ) {
					$lbl = str_replace( '-', ' ', rawurldecode( $lbl ) );
				}
				$val = str_contains( (string) $av, '%' ) ? rawurldecode( (string) $av ) : (string) $av;
				$meta_labels[] = $lbl . ': ' . $val;
			}
		}

		$line_total = (float) $ci['line_total'] + (float) $ci['line_tax'];
		$title      = $p->get_name();

		$items[] = [
			'key'        => $key,
			'productId'  => $pid,
			'variationId' => $vid,
			'stockId'    => $stock_id,
			'name'       => $title,
			'meta'       => implode( ' · ', $meta_labels ),
			'qty'        => $qty,
			'maxQty'     => $max_qty,
			'url'        => $p->get_permalink(),
			'image'      => $img,
			'lineTotal'  => $line_total,
			'lineHtml'   => wp_kses_post( wc_price( $line_total ) ),
		];

		$wa_rows[] = '• ' . $title . ( $meta_labels ? ' (' . implode( '، ', $meta_labels ) . ')' : '' ) . ' × ' . $qty . ' — ' . format_money_plain( $line_total );
	}

	$subtotal   = (float) $cart->get_subtotal() + (float) $cart->get_subtotal_tax();
	$shipping   = (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax();
	$fees_total = (float) $cart->get_fee_total() + (float) $cart->get_fee_tax();
	$total      = (float) $cart->get_total( 'edit' );
	$count      = (int) $cart->get_cart_contents_count();

	$free_min   = max( 0, (int) $opts['free_shipping_min'] );
	$remaining  = ( $free_min > 0 ) ? max( 0.0, $free_min - $subtotal ) : 0.0;
	$progress   = ( $free_min > 0 ) ? min( 100, (int) round( ( $subtotal / $free_min ) * 100 ) ) : 100;

	$gift_wrap  = ( WC()->session && 'yes' === WC()->session->get( 'tibaq_gift_wrap' ) );
	$gift_msg   = WC()->session ? sanitize_text_field( (string) WC()->session->get( 'tibaq_gift_message', '' ) ) : '';

	$wa_url = '';
	$phone  = preg_replace( '/[^\d]/', '', (string) ( $opts['whatsapp'] ?? '' ) );
	if ( '' !== $phone && ! empty( $wa_rows ) ) {
		$lines = array_merge(
			[ 'مرحباً، أرغب بطلب المنتجات التالية من ' . $opts['name'] . ':', '' ],
			$wa_rows
		);
		if ( $gift_wrap ) {
			$lines[] = '• ' . $opts['gift_wrap_label'] . ' (+' . format_money_plain( (float) $opts['gift_wrap_fee'] ) . ')';
		}
		if ( '' !== $gift_msg ) {
			$lines[] = '• عبارة الإهداء: «' . $gift_msg . '»';
		}
		$lines[] = '';
		$lines[] = 'الإجمالي التقديري: ' . format_money_plain( $total );
		$wa_url  = 'https://wa.me/' . rawurlencode( $phone ) . '?text=' . rawurlencode( implode( "\n", $lines ) );
	}

	return [
		'count'             => $count,
		'items'             => $items,
		'subtotal'          => $subtotal,
		'subtotalHtml'      => wp_kses_post( wc_price( $subtotal ) ),
		'shipping'          => $shipping,
		'shippingHtml'      => $shipping > 0 ? wp_kses_post( wc_price( $shipping ) ) : ( ( $free_min > 0 && $remaining <= 0.0 && $count > 0 ) ? 'شحن مجاني' : 'يُحسب عند الدفع' ),
		'feesTotal'         => $fees_total,
		'feesHtml'          => $fees_total > 0 ? wp_kses_post( wc_price( $fees_total ) ) : '',
		'total'             => $total,
		'totalHtml'         => wp_kses_post( wc_price( $total ) ),
		'freeShippingMin'   => $free_min,
		'freeRemaining'     => $remaining,
		'freeRemainingHtml' => wp_kses_post( wc_price( $remaining ) ),
		'freeProgress'      => $progress,
		'freeUnlocked'      => ( $free_min > 0 && $remaining <= 0.0 && $count > 0 ),
		'giftWrapEnabled'   => ! empty( $opts['gift_wrap_enabled'] ) && (int) $opts['gift_wrap_fee'] > 0,
		'giftWrapFee'       => (int) $opts['gift_wrap_fee'],
		'giftWrapFeeHtml'   => wp_kses_post( wc_price( (float) $opts['gift_wrap_fee'] ) ),
		'giftWrapLabel'     => $opts['gift_wrap_label'],
		'giftWrap'          => $gift_wrap,
		'giftMessage'       => $gift_msg,
		'cartUrl'           => wc_get_cart_url(),
		'checkoutUrl'       => wc_get_checkout_url(),
		'whatsappUrl'       => $wa_url,
	];
}

function verify_post_nonce(): void {
	if ( 'POST' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
		wp_send_json_error( [ 'message' => 'طلب غير صالح.' ], 405 );
	}
	if ( ! check_ajax_referer( NONCE_ACT, 'nonce', false ) ) {
		wp_send_json_error( [ 'message' => 'انتهت صلاحية الجلسة، حدّث الصفحة وحاول مجدداً.' ], 403 );
	}
}

/**
 * GET/POST: Fetch current cart state.
 */
function ajax_get_cart(): void {
	if ( ! ensure_wc_cart() ) {
		wp_send_json_error( [ 'message' => 'WooCommerce غير مفعّل.' ], 500 );
	}
	wp_send_json_success( build_cart_payload() );
}
add_action( 'wp_ajax_tibaq_get_cart', __NAMESPACE__ . '\\ajax_get_cart' );
add_action( 'wp_ajax_nopriv_tibaq_get_cart', __NAMESPACE__ . '\\ajax_get_cart' );

/**
 * POST: Add simple or variable product to cart with strict shared-stock `stockId` enforcement (`409` on overflow).
 */
function ajax_add_cart(): void {
	verify_post_nonce();
	if ( ! ensure_wc_cart() ) {
		wp_send_json_error( [ 'message' => 'WooCommerce غير مفعّل.' ], 500 );
	}

	$product_id   = absint( $_POST['product_id'] ?? 0 );
	$variation_id = absint( $_POST['variation_id'] ?? 0 );
	$qty          = max( 1, min( 99, absint( $_POST['qty'] ?? 1 ) ) );
	$raw_attrs    = isset( $_POST['attributes'] ) && is_array( $_POST['attributes'] ) ? wp_unslash( $_POST['attributes'] ) : [];
	$attributes   = [];
	foreach ( $raw_attrs as $k => $v ) {
		$attributes[ sanitize_text_field( (string) $k ) ] = sanitize_text_field( (string) $v );
	}

	$product = wc_get_product( $variation_id ?: $product_id );
	if ( ! $product instanceof \WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		wp_send_json_error( [ 'message' => 'هذا المنتج غير متوفر حالياً.' ], 409 );
	}

	if ( $product->is_type( 'variable' ) && 0 === $variation_id ) {
		wp_send_json_error( [ 'message' => 'اختر الخيار المناسب قبل الإضافة للسلة.' ], 422 );
	}

	// Enforce shared stock pool (`get_stock_managed_by_id()`).
	$stock_id = method_exists( $product, 'get_stock_managed_by_id' ) ? (int) $product->get_stock_managed_by_id() : (int) $product->get_id();
	$stock_p  = ( $stock_id !== (int) $product->get_id() ) ? wc_get_product( $stock_id ) : $product;
	if ( $stock_p instanceof \WC_Product && $stock_p->managing_stock() && ! $stock_p->backorders_allowed() ) {
		$available = max( 0, (int) $stock_p->get_stock_quantity() );
		$in_cart   = cart_qty_for_stock_id( $stock_id );
		if ( ( $in_cart + $qty ) > $available ) {
			wp_send_json_error(
				[
					'message'   => 'الكمية المتبقية في المخزون هي ' . $available . ' فقط (لديك ' . $in_cart . ' في السلة).',
					'available' => $available,
					'inCart'    => $in_cart,
				],
				409
			);
		}
	}

	$added = WC()->cart->add_to_cart( $product_id, $qty, $variation_id, $attributes );
	if ( ! $added ) {
		$notices = wc_get_notices( 'error' );
		wc_clear_notices();
		$msg = ! empty( $notices[0]['notice'] ) ? wp_strip_all_tags( (string) $notices[0]['notice'] ) : 'تعذّر إضافة المنتج إلى السلة.';
		wp_send_json_error( [ 'message' => $msg ], 409 );
	}

	wc_clear_notices();
	wp_send_json_success( build_cart_payload() );
}
add_action( 'wp_ajax_tibaq_add_cart', __NAMESPACE__ . '\\ajax_add_cart' );
add_action( 'wp_ajax_nopriv_tibaq_add_cart', __NAMESPACE__ . '\\ajax_add_cart' );

/**
 * POST: Update cart item quantity (`+ / -` stepper inside drawer) with shared-stock `409` enforcement.
 */
function ajax_update_cart(): void {
	verify_post_nonce();
	if ( ! ensure_wc_cart() ) {
		wp_send_json_error( [ 'message' => 'WooCommerce غير مفعّل.' ], 500 );
	}

	$key = sanitize_text_field( wp_unslash( (string) ( $_POST['key'] ?? '' ) ) );
	$qty = max( 0, min( 99, absint( $_POST['qty'] ?? 0 ) ) );

	$item = WC()->cart->get_cart_item( $key );
	if ( empty( $item ) ) {
		wp_send_json_error( [ 'message' => 'العنصر غير موجود في السلة.' ], 404 );
	}

	if ( 0 === $qty ) {
		WC()->cart->remove_cart_item( $key );
		wp_send_json_success( build_cart_payload() );
	}

	$p = $item['data'] ?? null;
	if ( $p instanceof \WC_Product ) {
		$stock_id = method_exists( $p, 'get_stock_managed_by_id' ) ? (int) $p->get_stock_managed_by_id() : (int) $p->get_id();
		$stock_p  = ( $stock_id !== (int) $p->get_id() ) ? wc_get_product( $stock_id ) : $p;
		if ( $stock_p instanceof \WC_Product && $stock_p->managing_stock() && ! $stock_p->backorders_allowed() ) {
			$available  = max( 0, (int) $stock_p->get_stock_quantity() );
			$other_cart = cart_qty_for_stock_id( $stock_id, $key );
			if ( ( $other_cart + $qty ) > $available ) {
				wp_send_json_error(
					[
						'message'   => 'الحد الأقصى المتاح في المخزون هو ' . $available . '.',
						'available' => $available,
					],
					409
				);
			}
		}
	}

	WC()->cart->set_quantity( $key, $qty, true );
	wp_send_json_success( build_cart_payload() );
}
add_action( 'wp_ajax_tibaq_update_cart', __NAMESPACE__ . '\\ajax_update_cart' );
add_action( 'wp_ajax_nopriv_tibaq_update_cart', __NAMESPACE__ . '\\ajax_update_cart' );

/**
 * POST: Save Gift Message (`tibaq_gift_message`) and/or Gift Wrapping toggle (`tibaq_gift_wrap`) in WC()->session.
 */
function ajax_save_gift(): void {
	verify_post_nonce();
	if ( ! ensure_wc_cart() ) {
		wp_send_json_error( [ 'message' => 'WooCommerce غير مفعّل.' ], 500 );
	}

	if ( isset( $_POST['gift_wrap'] ) ) {
		$wrap = ( '1' === (string) $_POST['gift_wrap'] || 'yes' === (string) $_POST['gift_wrap'] ) ? 'yes' : 'no';
		WC()->session->set( 'tibaq_gift_wrap', $wrap );
	}

	if ( isset( $_POST['gift_message'] ) ) {
		$msg = sanitize_text_field( wp_unslash( (string) $_POST['gift_message'] ) );
		if ( str_len_utf8( $msg ) > 160 ) {
			wp_send_json_error( [ 'message' => 'اختصر عبارة الإهداء إلى 160 حرفاً كحد أقصى.' ], 422 );
		}
		WC()->session->set( 'tibaq_gift_message', $msg );
	}

	wp_send_json_success( build_cart_payload() );
}
add_action( 'wp_ajax_tibaq_save_gift', __NAMESPACE__ . '\\ajax_save_gift' );
add_action( 'wp_ajax_nopriv_tibaq_save_gift', __NAMESPACE__ . '\\ajax_save_gift' );

/**
 * GET: Fetch full product detail (variations, gallery, full game specs) for Quick View & `#piece-ID` deep links.
 */
function ajax_product_detail(): void {
	$id = absint( $_GET['id'] ?? 0 );
	if ( ! $id || ! function_exists( 'wc_get_product' ) ) {
		wp_send_json_error( [ 'message' => 'منتج غير موجود.' ], 404 );
	}
	$p = wc_get_product( $id );
	if ( ! $p instanceof \WC_Product || 'publish' !== $p->get_status() || post_password_required( $id ) ) {
		wp_send_json_error( [ 'message' => 'منتج غير متاح.' ], 404 );
	}
	wp_send_json_success( serialize_product( $p, true ) );
}
add_action( 'wp_ajax_tibaq_product_detail', __NAMESPACE__ . '\\ajax_product_detail' );
add_action( 'wp_ajax_nopriv_tibaq_product_detail', __NAMESPACE__ . '\\ajax_product_detail' );

/**
 * POST (Admin only): One-click disable WooCommerce Coming Soon mode.
 */
function ajax_publish_store(): void {
	verify_post_nonce();
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( [ 'message' => 'صلاحيات غير كافية.' ], 403 );
	}
	update_option( 'woocommerce_coming_soon', 'no' );
	wp_send_json_success( [ 'published' => true ] );
}
add_action( 'wp_ajax_tibaq_publish_store', __NAMESPACE__ . '\\ajax_publish_store' );
