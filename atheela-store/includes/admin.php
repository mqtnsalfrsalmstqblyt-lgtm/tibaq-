<?php
namespace Tibaq\Atheela\Store;

defined( 'ABSPATH' ) || exit;

if ( ! is_admin() ) {
	return;
}

add_action( 'admin_menu', static function () {
	add_menu_page(
		'متجر أثيلة',
		'متجر أثيلة',
		'manage_options',
		'atheela-store',
		__NAMESPACE__ . '\\render_admin_page',
		'dashicons-store',
		56
	);
} );

add_action( 'admin_enqueue_scripts', static function ( string $hook ) {
	if ( 'toplevel_page_atheela-store' === $hook ) {
		wp_enqueue_media();
	}
} );

/**
 * Global notice if WooCommerce is inactive or still locked in Coming Soon mode.
 */
add_action( 'admin_notices', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! class_exists( 'WooCommerce' ) ) {
		echo '<div class="notice notice-error"><p><strong>متجر أثيلة:</strong> يرجى تفعيل إضافة <strong>WooCommerce</strong> ليعمل المتجر بكامل ميزاته.</p></div>';
		return;
	}
	if ( 'yes' === get_option( 'woocommerce_coming_soon' ) ) {
		$go_live_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=atheela_store_go_live' ),
			'atheela_store_go_live'
		);
		echo '<div class="notice notice-warning is-dismissible" dir="rtl" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 16px">';
		echo '<p style="margin:0;font-size:14px"><strong>متجر أثيلة:</strong> وضع <strong>«قريباً / Coming Soon»</strong> في WooCommerce ما زال مفعّلاً ويحجب صفحات المتجر والدفع عن الزوار.</p>';
		echo '<a href="' . esc_url( $go_live_url ) . '" class="button button-primary">نشر المتجر للجميع الآن (Live)</a>';
		echo '</div>';
	}
} );

/**
 * Helper: generate tasteful studio-toned PNG product artwork in Media Library via GD.
 */
function create_studio_demo_image( string $slug, array $rgb, int $variant = 0 ): int {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return 0;
	}
	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$file = trailingslashit( $upload['path'] ) . sanitize_file_name( $slug . '-' . wp_generate_password( 4, false, false ) . '.png' );
	$im   = imagecreatetruecolor( 800, 600 );
	if ( ! $im ) {
		return 0;
	}

	// Smooth vertical editorial gradient
	$r1 = max( 0, min( 255, (int) $rgb[0] ) );
	$g1 = max( 0, min( 255, (int) $rgb[1] ) );
	$b1 = max( 0, min( 255, (int) $rgb[2] ) );
	$r2 = max( 0, $r1 - 18 );
	$g2 = max( 0, $g1 - 16 );
	$b2 = max( 0, $b1 - 16 );
	for ( $y = 0; $y < 600; $y++ ) {
		$ratio = $y / 599;
		$col   = imagecolorallocate(
			$im,
			(int) round( $r1 + ( $r2 - $r1 ) * $ratio ),
			(int) round( $g1 + ( $g2 - $g1 ) * $ratio ),
			(int) round( $b1 + ( $b2 - $b1 ) * $ratio )
		);
		imageline( $im, 0, $y, 799, $y, $col );
	}

	$gold  = imagecolorallocate( $im, 232, 198, 148 );
	$blush = imagecolorallocate( $im, 239, 186, 205 );
	$pearl = imagecolorallocate( $im, 250, 246, 248 );

	imagesetthickness( $im, 7 );
	if ( 0 === $variant % 3 ) {
		imageellipse( $im, 400, 315, 220, 220, $gold );
		imagefilledellipse( $im, 400, 205, 44, 44, $pearl );
		imageellipse( $im, 400, 205, 52, 52, $blush );
	} elseif ( 1 === $variant % 3 ) {
		imagearc( $im, 400, 220, 300, 240, 15, 165, $gold );
		imagefilledellipse( $im, 400, 340, 56, 56, $blush );
		imagefilledellipse( $im, 400, 340, 26, 26, $pearl );
	} else {
		imageellipse( $im, 330, 300, 130, 190, $gold );
		imageellipse( $im, 470, 300, 130, 190, $gold );
		imagefilledellipse( $im, 330, 365, 32, 32, $pearl );
		imagefilledellipse( $im, 470, 365, 32, 32, $pearl );
	}

	$saved = imagepng( $im, $file, 6 );
	imagedestroy( $im );
	if ( ! $saved ) {
		return 0;
	}

	$att_id = wp_insert_attachment( [
		'post_mime_type' => 'image/png',
		'post_title'     => $slug,
		'post_status'    => 'inherit',
	], $file );
	if ( is_wp_error( $att_id ) || ! $att_id ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$meta = wp_generate_attachment_metadata( $att_id, $file );
	if ( is_array( $meta ) ) {
		wp_update_attachment_metadata( $att_id, $meta );
	}
	return (int) $att_id;
}

/**
 * Save store settings + sync WhatsApp Payment Gateway enabled flag.
 */
add_action( 'admin_post_atheela_store_save', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'غير مصرّح لك بتعديل إعدادات المتجر.', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'atheela_store_save' );
	if ( isset( $_POST['atheela_reset_colors'] ) ) {
		$current           = get_settings();
		$current['colors'] = default_settings()['colors'];
		update_option( OPTION_KEY, $current );
		wp_safe_redirect( add_query_arg( [ 'page' => 'atheela-store', 'updated' => 'colors_reset' ], admin_url( 'admin.php' ) ) );
		exit;
	}
	$clean = sanitize_settings( $_POST );
	update_option( OPTION_KEY, $clean );

	// Sync WhatsApp Payment Gateway toggle seamlessly with WooCommerce settings.
	$enable_wa_gw = ! empty( $_POST['enable_wa_gateway'] ) && '' !== $clean['whatsapp'];
	$gw_opts      = get_option( 'woocommerce_atheela_whatsapp_settings', [] );
	if ( ! is_array( $gw_opts ) ) {
		$gw_opts = [];
	}
	$gw_opts['enabled'] = $enable_wa_gw ? 'yes' : 'no';
	if ( empty( $gw_opts['title'] ) ) {
		$gw_opts['title'] = 'الطلب والدفع عبر واتساب';
	}
	if ( empty( $gw_opts['description'] ) ) {
		$gw_opts['description'] = 'سيتم تسجيل طلبكِ وتوجيهكِ مباشرة إلى واتساب المتجر لتأكيد الطلب وإتمام الدفع.';
	}
	update_option( 'woocommerce_atheela_whatsapp_settings', $gw_opts );

	wp_safe_redirect( add_query_arg( [ 'page' => 'atheela-store', 'updated' => '1' ], admin_url( 'admin.php' ) ) );
	exit;
} );

/**
 * One-click disable WooCommerce Coming Soon mode so all visitors can shop & checkout.
 */
add_action( 'admin_post_atheela_store_go_live', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'غير مصرّح لك بهذا الإجراء.', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'atheela_store_go_live' );
	update_option( 'woocommerce_coming_soon', 'no' );
	update_option( 'woocommerce_store_pages_only', 'no' );
	wp_safe_redirect( add_query_arg( [ 'page' => 'atheela-store', 'updated' => 'live' ], admin_url( 'admin.php' ) ) );
	exit;
} );

/**
 * One-click Saudi/Gulf Quick Setup: Go Live, right_space currency, COD fallback, WhatsApp gateway if number set, & default shipping zone.
 */
add_action( 'admin_post_atheela_store_quick_setup', static function () {
	if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'WooCommerce' ) ) {
		wp_die( 'غير مصرّح لك بهذا الإجراء.', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'atheela_store_quick_setup' );

	$opts = get_settings();
	update_option( 'woocommerce_coming_soon', 'no' );
	update_option( 'woocommerce_store_pages_only', 'no' );
	update_option( 'woocommerce_currency_pos', 'right_space' );
	update_option( 'woocommerce_enable_coupons', 'yes' );

	// Enable COD if no payment gateways are currently active.
	$active_gws = WC()->payment_gateways() ? WC()->payment_gateways()->get_available_payment_gateways() : [];
	if ( empty( $active_gws ) ) {
		$cod            = get_option( 'woocommerce_cod_settings', [] );
		$cod            = is_array( $cod ) ? $cod : [];
		$cod['enabled'] = 'yes';
		if ( empty( $cod['title'] ) ) {
			$cod['title'] = 'الدفع عند الاستلام';
		}
		if ( empty( $cod['description'] ) ) {
			$cod['description'] = 'ادفعي نقداً أو بالبطاقة عند استلام طلبكِ.';
		}
		update_option( 'woocommerce_cod_settings', $cod );
	}

	// Enable WhatsApp payment gateway if a WhatsApp number is configured.
	if ( ! empty( $opts['whatsapp'] ) ) {
		$wa            = get_option( 'woocommerce_atheela_whatsapp_settings', [] );
		$wa            = is_array( $wa ) ? $wa : [];
		$wa['enabled'] = 'yes';
		update_option( 'woocommerce_atheela_whatsapp_settings', $wa );
	}

	// Create a default Saudi shipping zone if zero zones exist.
	if ( class_exists( '\WC_Shipping_Zones' ) && empty( \WC_Shipping_Zones::get_zones() ) ) {
		$zone = new \WC_Shipping_Zone();
		$zone->set_zone_name( 'المملكة العربية السعودية' );
		$zone->add_location( 'SA', 'country' );
		$zone->save();
		$instance_id = $zone->add_shipping_method( 'flat_rate' );
		if ( $instance_id ) {
			update_option( 'woocommerce_flat_rate_' . $instance_id . '_settings', [
				'title' => 'توصيل سريع',
				'cost'  => '25',
			] );
		}
	}

	wp_safe_redirect( add_query_arg( [ 'page' => 'atheela-store', 'updated' => 'quick_setup' ], admin_url( 'admin.php' ) ) );
	exit;
} );

/**
 * One-click create Arabic Saudi-compliant store policy pages (never overwrites existing pages).
 */
add_action( 'admin_post_atheela_store_seed_policies', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'غير مصرّح لك بهذا الإجراء.', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'atheela_store_seed_policies' );

	$opts  = get_settings();
	$name  = esc_html( $opts['name'] );
	$pages = [
		'shipping-delivery' => [
			'title'   => 'الشحن والتوصيل',
			'content' => "<h2>سياسة الشحن والتوصيل في {$name}</h2><p>نحرص على تجهيز وتغليف طلبكِ بعناية فائقة خلال 1–2 يوم عمل من تأكيد الطلب.</p><ul><li><strong>التوصيل داخل المدن الرئيسية:</strong> خلال 1–3 أيام عمل.</li><li><strong>بقية المناطق:</strong> خلال 2–5 أيام عمل عبر شركات الشحن المعتمدة.</li><li>يتم تزويدكِ برقم تتبع الشحنة فور تسليمها لشركة التوصيل.</li></ul>",
		],
		'returns-exchange'  => [
			'title'   => 'الاستبدال والاسترجاع',
			'content' => "<h2>سياسة الاستبدال والاسترجاع</h2><p>رضاكِ أولويتنا. يمكنكِ طلب الاستبدال خلال 7 أيام أو الاسترجاع خلال 3 أيام من استلام الطلب وفق الضوابط التالية:</p><ul><li>أن تكون القطعة بحالتها الأصلية وغير مستخدمة وبكامل ملحقاتها وتغليفها.</li><li>في حال وجود عيب مصنعي أو خطأ في الطلب نتحمّل كامل تكاليف الشحن.</li></ul>",
		],
		'terms-conditions'  => [
			'title'   => 'الشروط والأحكام',
			'content' => "<h2>الشروط والأحكام</h2><p>باستخدامكِ لمتجر {$name} وإتمام الطلب، فإنكِ توافقين على صحة بيانات التواصل والعنوان المدخلة لتسهيل التوصيل. جميع الأسعار المعروضة موضّحة بعملة المتجر المعتمدة.</p>",
		],
		'privacy-policy'    => [
			'title'   => 'سياسة الخصوصية',
			'content' => "<h2>سياسة الخصوصية</h2><p>نحترم خصوصيتكِ في {$name} ولا نستخدم بياناتكِ (الاسم، رقم الجوال، العنوان) إلا لإتمام تجهيز طلباتكِ وتوصيلها والتواصل معكِ بشأنها، ولا تتم مشاركتها مع أي طرف ثالث خارج نطاق التوصيل والدفع.</p>",
		],
	];

	$created = 0;
	foreach ( $pages as $slug => $data ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		$pid = wp_insert_post( [
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $data['title'],
			'post_content' => $data['content'],
		] );
		if ( ! is_wp_error( $pid ) && $pid ) {
			$created++;
			if ( 'privacy-policy' === $slug && ! get_option( 'wp_page_for_privacy_policy' ) ) {
				update_option( 'wp_page_for_privacy_policy', (int) $pid );
			}
		}
	}

	wp_safe_redirect( add_query_arg( [ 'page' => 'atheela-store', 'updated' => $created > 0 ? 'policies_created' : 'policies_exist' ], admin_url( 'admin.php' ) ) );
	exit;
} );

/**
 * One-click seed 6 clean sample Arabic products WITH tasteful generated studio PNG images.
 */
add_action( 'admin_post_atheela_store_seed_demo', static function () {
	if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'WooCommerce' ) ) {
		wp_die( 'غير مصرّح لك بهذا الإجراء.', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'atheela_store_seed_demo' );

	$existing = wc_get_products( [ 'status' => 'publish', 'limit' => 1, 'return' => 'ids' ] );
	if ( ! empty( $existing ) ) {
		wp_safe_redirect( add_query_arg( [ 'page' => 'atheela-store', 'updated' => 'has_products' ], admin_url( 'admin.php' ) ) );
		exit;
	}

	$ensure_cat = static function ( string $name ): int {
		$term = term_exists( $name, 'product_cat' );
		if ( ! $term ) {
			$term = wp_insert_term( $name, 'product_cat' );
		}
		return is_array( $term ) ? (int) $term['term_id'] : 0;
	};

	$simple_items = [
		[ 'سلسال همسة قمر مطلي ذهب', 'سلاسل', '145', '', 12, [ 46, 36, 62 ], 1, 'سلسال ناعم يومي بتصميم هلال مصقول ومقاوم للبهتان، مثالي للارتداء اليومي والمناسبات.' ],
		[ 'أقراط بتلة الورد المرصّعة بالزركون', 'أقراط', '160', '120', 8, [ 66, 36, 54 ], 2, 'أقراط خفيفة الوزن مرصّعة بحبات زركون نقية ومشبك مريح للارتداء الطويل.' ],
		[ 'سوار تينيس كلاسيك فاخر', 'أساور', '215', '', 6, [ 36, 52, 56 ], 0, 'سوار أنيق مرصّع بأحجار متناسقة وقفل أمان مزدوج يضفي بريقاً راقياً على معصمكِ.' ],
		[ 'طقم هدية أثيلة المخملي مع بطاقة', 'هدايا', '399', '340', 5, [ 56, 30, 52 ], 1, 'طقم إكسسوارات متكامل جاهز للإهداء في علبة مخملية وكيس هدايا أنيق.' ],
		[ 'بروش نجمة الليل الذهبي', 'إكسسوارات', '95', '', 15, [ 40, 32, 56 ], 2, 'بروش أنيق يضيف لمسة فخامة هادئة على العبايات والجاكيتات.' ],
	];

	foreach ( $simple_items as $idx => $item ) {
		$p = new \WC_Product_Simple();
		$p->set_name( $item[0] );
		$p->set_status( 'publish' );
		$p->set_catalog_visibility( 'visible' );
		$p->set_short_description( $item[7] );
		$p->set_description( $item[7] );
		$p->set_regular_price( $item[2] );
		if ( '' !== $item[3] ) {
			$p->set_sale_price( $item[3] );
		}
		$p->set_manage_stock( true );
		$p->set_stock_quantity( $item[4] );
		$p->set_stock_status( 'instock' );
		$cat_id = $ensure_cat( $item[1] );
		if ( $cat_id > 0 ) {
			$p->set_category_ids( [ $cat_id ] );
		}
		$img_id = create_studio_demo_image( 'atheela-demo-' . ( $idx + 1 ), $item[5], $item[6] );
		if ( $img_id > 0 ) {
			$p->set_image_id( $img_id );
		}
		$p->save();
	}

	// Variable Ring Product with sizes 6, 7, 8 + gallery image
	$ring = new \WC_Product_Variable();
	$ring->set_name( 'خاتم لؤلؤ طبيعي مطلي ذهب عيار 18' );
	$ring->set_status( 'publish' );
	$ring->set_catalog_visibility( 'visible' );
	$ring->set_short_description( 'خاتم أنيق مرصّع بلؤلؤة طبيعية منتقاة بعناية ومتوفر بعدة مقاسات.' );
	$ring->set_description( 'خاتم أنيق مرصّع بلؤلؤة طبيعية منتقاة بعناية ولمسة طلاء ذهبي عيار 18 مقاوم للبهتان.' );
	$ring_cat = $ensure_cat( 'خواتم' );
	if ( $ring_cat > 0 ) {
		$ring->set_category_ids( [ $ring_cat ] );
	}
	$ring_img = create_studio_demo_image( 'atheela-ring-main', [ 58, 36, 60 ], 0 );
	$ring_alt = create_studio_demo_image( 'atheela-ring-alt', [ 74, 46, 66 ], 1 );
	if ( $ring_img > 0 ) {
		$ring->set_image_id( $ring_img );
	}
	if ( $ring_alt > 0 ) {
		$ring->set_gallery_image_ids( [ $ring_alt ] );
	}
	$attr = new \WC_Product_Attribute();
	$attr->set_name( 'المقاس' );
	$attr->set_options( [ '6', '7', '8' ] );
	$attr->set_position( 0 );
	$attr->set_visible( true );
	$attr->set_variation( true );
	$ring->set_attributes( [ $attr ] );
	$ring_id = $ring->save();

	foreach ( [ '6' => 4, '7' => 6, '8' => 3 ] as $size => $qty ) {
		$var = new \WC_Product_Variation();
		$var->set_parent_id( $ring_id );
		$var->set_status( 'publish' );
		$var->set_attributes( [ sanitize_title( 'المقاس' ) => $size ] );
		$var->set_regular_price( '230' );
		$var->set_sale_price( '189' );
		$var->set_manage_stock( true );
		$var->set_stock_quantity( $qty );
		$var->set_stock_status( 'instock' );
		$var->save();
	}
	\WC_Product_Variable::sync( $ring_id );

	wp_safe_redirect( add_query_arg( [ 'page' => 'atheela-store', 'updated' => 'seeded' ], admin_url( 'admin.php' ) ) );
	exit;
} );

/**
 * One-click attach studio demo images to published products that currently have NO image.
 */
add_action( 'admin_post_atheela_store_fill_images', static function () {
	if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'WooCommerce' ) ) {
		wp_die( 'غير مصرّح لك بهذا الإجراء.', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'atheela_store_fill_images' );

	$palettes = [
		[ 58, 36, 60 ],
		[ 46, 36, 62 ],
		[ 66, 36, 54 ],
		[ 36, 52, 56 ],
		[ 56, 30, 52 ],
		[ 40, 32, 56 ],
	];
	$products = wc_get_products( [ 'status' => 'publish', 'type' => [ 'simple', 'variable' ], 'limit' => 24 ] );
	$filled   = 0;
	foreach ( $products as $idx => $p ) {
		if ( ! $p instanceof \WC_Product || (int) $p->get_image_id() > 0 ) {
			continue;
		}
		$img = create_studio_demo_image( 'atheela-art-' . $p->get_id(), $palettes[ $idx % count( $palettes ) ], $idx );
		if ( $img > 0 ) {
			$p->set_image_id( $img );
			$p->save();
			$filled++;
		}
	}

	wp_safe_redirect( add_query_arg( [ 'page' => 'atheela-store', 'updated' => $filled > 0 ? 'images_filled' : 'has_products' ], admin_url( 'admin.php' ) ) );
	exit;
} );

/**
 * Render the commercial Atheela Store Admin Dashboard & Settings UI.
 */
function render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'غير مصرّح لك بدخول هذه الصفحة.', '', [ 'response' => 403 ] );
	}

	$opts        = get_settings();
	$colors      = $opts['colors'];
	$wc_active   = class_exists( 'WooCommerce' );
	$coming_soon = $wc_active && 'yes' === get_option( 'woocommerce_coming_soon' );

	$published_products = $wc_active ? wc_get_products( [ 'status' => 'publish', 'type' => [ 'simple', 'variable' ], 'limit' => 200 ] ) : [];
	$product_count      = count( $published_products );
	$missing_images     = 0;
	foreach ( $published_products as $pp ) {
		if ( $pp instanceof \WC_Product && (int) $pp->get_image_id() <= 0 ) {
			$missing_images++;
		}
	}

	$gateways_count = ( $wc_active && WC()->payment_gateways() ) ? count( WC()->payment_gateways()->get_available_payment_gateways() ) : 0;
	$zones_count    = ( $wc_active && class_exists( '\WC_Shipping_Zones' ) ) ? count( \WC_Shipping_Zones::get_zones() ) : 0;
	$policy_count   = count( footer_policy_links() );

	$wa_gw_opts   = get_option( 'woocommerce_atheela_whatsapp_settings', [] );
	$wa_gw_active = is_array( $wa_gw_opts ) && 'yes' === ( $wa_gw_opts['enabled'] ?? 'no' );
	$wa_ready     = $wa_gw_active && '' !== $opts['whatsapp'];

	$logo_url = brand_logo_url( $opts );
	$hero_url = ! empty( $opts['hero_image_id'] ) ? (string) wp_get_attachment_image_url( (int) $opts['hero_image_id'], 'medium' ) : '';

	$updated  = isset( $_GET['updated'] ) ? sanitize_key( (string) $_GET['updated'] ) : '';
	$messages = [
		'1'                => 'تم حفظ إعدادات المتجر وتحديث بوابة الدفع عبر واتساب بنجاح.',
		'live'             => 'تم إلغاء وضع «قريباً» وأصبح المتجر متاحاً لجميع الزوار الآن!',
		'quick_setup'      => 'تمت التهيئة الفورية بنجاح (نشر المتجر + مسافة العملة + الدفع عند الاستلام + منطقة الشحن).',
		'seeded'           => 'تم إنشاء 6 منتجات تجريبية مع صور عرض أنيقة بنجاح.',
		'images_filled'    => 'تم توليد صور عرض أنيقة للمنتجات التي كانت بلا صورة.',
		'policies_created' => 'تم إنشاء صفحات السياسات الأربع ونشرها وربطها تلقائياً بالفوتر.',
		'policies_exist'   => 'صفحات السياسات موجودة بالفعل في الموقع.',
		'has_products'     => 'المتجر يحتوي بالفعل على منتجات منشورة.',
		'colors_reset'     => 'تمت استعادة لوحة الألوان الافتراضية.',
	];

	$go_live_url     = wp_nonce_url( admin_url( 'admin-post.php?action=atheela_store_go_live' ), 'atheela_store_go_live' );
	$quick_setup_url = wp_nonce_url( admin_url( 'admin-post.php?action=atheela_store_quick_setup' ), 'atheela_store_quick_setup' );
	$seed_url        = wp_nonce_url( admin_url( 'admin-post.php?action=atheela_store_seed_demo' ), 'atheela_store_seed_demo' );
	$fill_imgs_url   = wp_nonce_url( admin_url( 'admin-post.php?action=atheela_store_fill_images' ), 'atheela_store_fill_images' );
	$policies_url    = wp_nonce_url( admin_url( 'admin-post.php?action=atheela_store_seed_policies' ), 'atheela_store_seed_policies' );
	?>
	<div class="wrap" dir="rtl" lang="ar" style="max-width:980px;margin:24px auto;font-family:system-ui,-apple-system,sans-serif">
		<div style="background:<?php echo esc_attr( $colors['night'] ); ?>;color:<?php echo esc_attr( $colors['paper'] ); ?>;padding:24px 28px;border-radius:22px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
			<div>
				<h1 style="color:<?php echo esc_attr( $colors['pink'] ); ?>;margin:0 0 6px;padding:0;font-size:24px">متجر <?php echo esc_html( $opts['name'] ); ?> <span style="font-size:13px;opacity:.82;font-weight:400">v<?php echo esc_html( VERSION ); ?></span></h1>
				<p style="margin:0;font-size:14px;opacity:.92">متجر WooCommerce تجاري متكامل — واجهة عامة للجميع، بوابة دفع عبر واتساب (Classic + Blocks)، كوبونات، وصفحات سياسات.</p>
			</div>
			<div style="display:flex;gap:10px;flex-wrap:wrap">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener" style="background:<?php echo esc_attr( $colors['pink'] ); ?>;color:<?php echo esc_attr( $colors['ink'] ); ?>;text-decoration:none;font-weight:700;padding:10px 20px;border-radius:999px;font-size:14px">فتح المتجر للزوار ↗</a>
				<?php if ( $wc_active && ( $coming_soon || 0 === $gateways_count || 0 === $zones_count ) ) : ?>
					<a href="<?php echo esc_url( $quick_setup_url ); ?>" style="background:#198754;color:#fff;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:999px;font-size:14px">⚡ تهيئة فورية للمتجر</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>" style="background:rgba(255,255,255,.12);color:#fff;text-decoration:none;font-weight:600;padding:10px 16px;border-radius:999px;font-size:14px">المنتجات</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders' ) ); ?>" style="background:rgba(255,255,255,.12);color:#fff;text-decoration:none;font-weight:600;padding:10px 16px;border-radius:999px;font-size:14px">الطلبات</a>
			</div>
		</div>

		<?php if ( $updated && isset( $messages[ $updated ] ) ) : ?>
			<div class="notice notice-success is-dismissible" style="margin:16px 0 0;border-radius:12px"><p><?php echo esc_html( $messages[ $updated ] ); ?></p></div>
		<?php endif; ?>

		<!-- Readiness Checklist -->
		<div style="background:#fff;border:1px solid #e5e0e9;border-radius:18px;padding:20px 24px;margin-top:18px">
			<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px">
				<h2 style="margin:0;font-size:18px">فاحص جاهزية الإطلاق والبيع</h2>
				<?php if ( $wc_active ) : ?>
					<a href="<?php echo esc_url( $quick_setup_url ); ?>" class="button button-secondary">⚡ تشغيل التهيئة الفورية (الدفع + الشحن + النشر)</a>
				<?php endif; ?>
			</div>
			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
				<div style="padding:14px;border-radius:14px;border:1px solid <?php echo $coming_soon ? '#f5c2c7' : '#badbcc'; ?>;background:<?php echo $coming_soon ? '#fff5f6' : '#f2fbf6'; ?>">
					<div style="font-weight:700;margin-bottom:4px"><?php echo $coming_soon ? '⚠️ وضع «قريباً» مفعّل' : '✅ المتجر مفتوح للجميع'; ?></div>
					<div style="font-size:13px;color:#555;margin-bottom:8px"><?php echo $coming_soon ? 'صفحات الدفع محجوبة عن الزوار.' : 'المتجر وصفحة الدفع متاحان للجميع.'; ?></div>
					<?php if ( $coming_soon ) : ?>
						<a href="<?php echo esc_url( $go_live_url ); ?>" class="button button-primary button-small">نشر الآن (Live)</a>
					<?php endif; ?>
				</div>

				<div style="padding:14px;border-radius:14px;border:1px solid <?php echo $product_count > 0 && 0 === $missing_images ? '#badbcc' : '#ffe69c'; ?>;background:<?php echo $product_count > 0 && 0 === $missing_images ? '#f2fbf6' : '#fffdf2'; ?>">
					<div style="font-weight:700;margin-bottom:4px"><?php echo $product_count > 0 ? '✅ المنتجات (' . (int) $product_count . ')' : '⚠️ لا توجد منتجات'; ?></div>
					<div style="font-size:13px;color:#555;margin-bottom:8px">
						<?php
						if ( 0 === $product_count ) {
							echo 'أنشئ 6 منتجات تجريبية بصور عرض فورية.';
						} elseif ( $missing_images > 0 ) {
							echo (int) $missing_images . ' منتج بلا صورة حالياً.';
						} else {
							echo 'جميع المنتجات جاهزة للعرض.';
						}
						?>
					</div>
					<?php if ( 0 === $product_count && $wc_active ) : ?>
						<a href="<?php echo esc_url( $seed_url ); ?>" class="button button-primary button-small">إنشاء 6 منتجات بصور</a>
					<?php elseif ( $missing_images > 0 && $wc_active ) : ?>
						<a href="<?php echo esc_url( $fill_imgs_url ); ?>" class="button button-primary button-small">توليد صور عرض فورية</a>
					<?php else : ?>
						<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>" class="button button-small">إضافة منتج</a>
					<?php endif; ?>
				</div>

				<div style="padding:14px;border-radius:14px;border:1px solid <?php echo $gateways_count > 0 ? '#badbcc' : '#f5c2c7'; ?>;background:<?php echo $gateways_count > 0 ? '#f2fbf6' : '#fff5f6'; ?>">
					<div style="font-weight:700;margin-bottom:4px"><?php echo $gateways_count > 0 ? '✅ طرق الدفع (' . (int) $gateways_count . ')' : '⚠️ لا توجد طريقة دفع'; ?></div>
					<div style="font-size:13px;color:#555;margin-bottom:8px"><?php echo $wa_ready ? 'الدفع عبر واتساب مفعّل وجاهز.' : 'فعّل الدفع عبر واتساب أو الدفع عند الاستلام.'; ?></div>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ); ?>" class="button button-small">إعدادات المدفوعات</a>
				</div>

				<div style="padding:14px;border-radius:14px;border:1px solid <?php echo $policy_count >= 3 ? '#badbcc' : '#ffe69c'; ?>;background:<?php echo $policy_count >= 3 ? '#f2fbf6' : '#fffdf2'; ?>">
					<div style="font-weight:700;margin-bottom:4px"><?php echo $policy_count >= 3 ? '✅ صفحات السياسات (' . (int) $policy_count . ')' : 'ℹ️ صفحات السياسات'; ?></div>
					<div style="font-size:13px;color:#555;margin-bottom:8px"><?php echo $policy_count >= 3 ? 'تظهر تلقائياً في فوتر المتجر والدفع.' : 'أنشئ الشحن والاسترجاع والشروط بضغطة.'; ?></div>
					<?php if ( $policy_count < 4 ) : ?>
						<a href="<?php echo esc_url( $policies_url ); ?>" class="button button-small">إنشاء السياسات بضغطة</a>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<!-- Brand, WhatsApp Payment & Palette Settings -->
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="background:#fff;border:1px solid #e5e0e9;border-radius:18px;padding:22px 24px;margin-top:18px">
			<input type="hidden" name="action" value="atheela_store_save">
			<?php wp_nonce_field( 'atheela_store_save' ); ?>

			<h2 style="margin:0 0 14px;font-size:18px">الهوية والصور والشريط العلوي</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="a_name">اسم المتجر (عربي)</label></th>
					<td><input id="a_name" name="name" type="text" class="regular-text" value="<?php echo esc_attr( $opts['name'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="a_label">الاسم الإنجليزي أسفل الشعار</label></th>
					<td><input id="a_label" name="label" type="text" class="regular-text" dir="ltr" value="<?php echo esc_attr( $opts['label'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="a_cat">التخصص / الوسم العلوي</label></th>
					<td><input id="a_cat" name="category" type="text" class="regular-text" value="<?php echo esc_attr( $opts['category'] ); ?>"></td>
				</tr>
				<tr>
					<th>شعار المتجر (اختياري)</th>
					<td>
						<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
							<input type="hidden" id="a_logo_id" name="logo_id" value="<?php echo (int) $opts['logo_id']; ?>">
							<img id="a_logo_preview" src="<?php echo esc_url( $logo_url ); ?>" alt="" style="width:48px;height:48px;object-fit:contain;border-radius:10px;border:1px solid #e5e0e9;background:#fbfafc;<?php echo $logo_url ? '' : 'display:none'; ?>">
							<button type="button" class="button atheela-media-btn" data-target="a_logo_id" data-preview="a_logo_preview">اختيار شعار من المكتبة</button>
							<button type="button" class="button atheela-media-clear" data-target="a_logo_id" data-preview="a_logo_preview">إزالة</button>
						</div>
					</td>
				</tr>
				<tr>
					<th>صورة الواجهة / الهيرو (اختياري)</th>
					<td>
						<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
							<input type="hidden" id="a_hero_id" name="hero_image_id" value="<?php echo (int) $opts['hero_image_id']; ?>">
							<img id="a_hero_preview" src="<?php echo esc_url( $hero_url ); ?>" alt="" style="width:84px;height:54px;object-fit:cover;border-radius:10px;border:1px solid #e5e0e9;<?php echo $hero_url ? '' : 'display:none'; ?>">
							<button type="button" class="button atheela-media-btn" data-target="a_hero_id" data-preview="a_hero_preview">اختيار صورة الهيرو</button>
							<button type="button" class="button atheela-media-clear" data-target="a_hero_id" data-preview="a_hero_preview">استخدام صورة أول منتج</button>
						</div>
					</td>
				</tr>
				<tr>
					<th><label for="a_ann">شريط إعلانات علوي (اختياري)</label></th>
					<td><input id="a_ann" name="announcement" type="text" class="large-text" value="<?php echo esc_attr( $opts['announcement'] ); ?>" placeholder="مثال: شحن مجاني للطلبات فوق 299 ر.س · تغليف إهداء فاخر"></td>
				</tr>
				<tr>
					<th><label for="a_h1">عنوان الهيرو (سطر أول / ثانٍ)</label></th>
					<td style="display:flex;gap:8px;flex-wrap:wrap">
						<input id="a_h1" name="hero_title_1" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hero_title_1'] ); ?>">
						<input id="a_h2" name="hero_title_2" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hero_title_2'] ); ?>">
					</td>
				</tr>
				<tr>
					<th><label for="a_htext">الوصف المختصر في الهيرو</label></th>
					<td><input id="a_htext" name="hero_text" type="text" class="large-text" value="<?php echo esc_attr( $opts['hero_text'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="a_cta">نص زر التصفح الرئيسي</label></th>
					<td><input id="a_cta" name="hero_cta" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hero_cta'] ); ?>"></td>
				</tr>
			</table>

			<h2 style="margin:22px 0 12px;font-size:18px;border-top:1px solid #eee;padding-top:18px">الدفع والطلب عبر واتساب والثقة</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="a_wa">رقم واتساب المتجر (دولي بدون +)</label></th>
					<td>
						<input id="a_wa" name="whatsapp" type="text" class="regular-text" dir="ltr" value="<?php echo esc_attr( $opts['whatsapp'] ); ?>" placeholder="9665XXXXXXXX أو 9677XXXXXXXX">
						<p class="description">يُستخدم تلقائياً لبوابة <strong>«الطلب والدفع عبر واتساب»</strong> في صفحة إتمام الطلب، وزر <strong>«طلب سريع عبر واتساب»</strong> في السلة، وزر الاستفسار في نافذة المنتج.</p>
						<label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-weight:600">
							<input type="checkbox" name="enable_wa_gateway" value="1" <?php checked( $wa_gw_active || '' === $opts['whatsapp'], true ); ?>>
							تفعيل بوابة <strong>«الطلب والدفع عبر واتساب»</strong> كطريقة دفع رسمية في صفحة إتمام الطلب
						</label>
					</td>
				</tr>
				<tr>
					<th><label for="a_ship">حد الشحن المجاني (اختياري)</label></th>
					<td>
						<input id="a_ship" name="free_shipping_min" type="number" min="0" step="1" class="small-text" value="<?php echo esc_attr( (string) $opts['free_shipping_min'] ); ?>">
						<span class="description">أدخل 0 لإخفاء الشريط، أو مثلاً 299 لإظهار شريط التقدم داخل السلة.</span>
					</td>
				</tr>
				<tr>
					<th><label for="a_cr">السجل التجاري / وثيقة العمل الحر</label></th>
					<td><input id="a_cr" name="cr_number" type="text" class="regular-text" value="<?php echo esc_attr( $opts['cr_number'] ); ?>" placeholder="مثال: السجل التجاري 1010XXXXXX"></td>
				</tr>
				<tr>
					<th><label for="a_per">عدد المنتجات في كل دفعة</label></th>
					<td><input id="a_per" name="per_page" type="number" min="6" max="60" class="small-text" value="<?php echo esc_attr( (string) $opts['per_page'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="a_foot">نص الفوتر</label></th>
					<td><input id="a_foot" name="footer_note" type="text" class="large-text" value="<?php echo esc_attr( $opts['footer_note'] ); ?>"></td>
				</tr>
			</table>

			<h2 style="margin:22px 0 12px;font-size:18px;border-top:1px solid #eee;padding-top:18px">لوحة الألوان</h2>
			<div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:14px">
				<?php
				$color_labels = [
					'night' => 'اللون الداكن (الأزرار الرئيسية)',
					'ink'   => 'لون النص الرئيسي',
					'pink'  => 'لون الهوية (أزرار الإضافة والأقسام)',
					'paper' => 'لون الخلفية',
					'sale'  => 'لون التخفيضات والقلب',
				];
				foreach ( $color_labels as $ck => $clabel ) :
					?>
					<label style="display:flex;flex-direction:column;gap:6px;font-size:13px;font-weight:600">
						<span><?php echo esc_html( $clabel ); ?></span>
						<input type="color" name="colors[<?php echo esc_attr( $ck ); ?>]" value="<?php echo esc_attr( $colors[ $ck ] ); ?>" style="width:64px;height:38px;border:1px solid #d7cfdf;border-radius:8px;cursor:pointer">
					</label>
				<?php endforeach; ?>
			</div>

			<h2 style="margin:22px 0 12px;font-size:18px;border-top:1px solid #eee;padding-top:18px">خيارات العرض وتجربة الشراء</h2>
			<fieldset style="display:grid;gap:10px;margin-bottom:20px">
				<label><input type="checkbox" name="enable_home" value="1" <?php checked( $opts['enable_home'], 1 ); ?>> تفعيل واجهة المتجر على <strong>الصفحة الرئيسية (`/`)</strong> لجميع الزوار</label>
				<label><input type="checkbox" name="enable_shop" value="1" <?php checked( $opts['enable_shop'], 1 ); ?>> تفعيل واجهة المتجر على <strong>صفحة المتجر (`/shop/`)</strong></label>
				<label><input type="checkbox" name="skin_wc_pages" value="1" <?php checked( $opts['skin_wc_pages'], 1 ); ?>> توحيد تصميم وهيدر وفوتر صفحات <strong>إتمام الطلب والسلة وحسابي والمنتج المفرد</strong></label>
				<label><input type="checkbox" name="sa_checkout_ux" value="1" <?php checked( $opts['sa_checkout_ux'], 1 ); ?>> تبسيط الدفع للسوق السعودي والخليجي (الرمز البريدي والمنطقة اختياريان + مسافة العملة + تحويل الأرقام العربية)</label>
				<label><input type="checkbox" name="show_trust_badges" value="1" <?php checked( $opts['show_trust_badges'], 1 ); ?>> إظهار شارات وسائل الدفع الموثوقة في الفوتر (مدى، Apple Pay، Visa، Mastercard، الدفع عند الاستلام)</label>
			</fieldset>

			<div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
				<button type="submit" class="button button-primary button-large">حفظ التغييرات</button>
				<button type="submit" name="atheela_reset_colors" value="1" class="button button-secondary">استعادة الألوان الافتراضية</button>
			</div>
		</form>
	</div>
	<script>
	(function($){
		if (!$ || !window.wp || !wp.media) return;
		$('.atheela-media-btn').on('click', function(e){
			e.preventDefault();
			var target = $('#' + $(this).data('target'));
			var preview = $('#' + $(this).data('preview'));
			var frame = wp.media({ title: 'اختيار صورة', button: { text: 'اعتماد الصورة' }, multiple: false });
			frame.on('select', function(){
				var att = frame.state().get('selection').first().toJSON();
				target.val(att.id || 0);
				if (att.url) preview.attr('src', att.url).show();
			});
			frame.open();
		});
		$('.atheela-media-clear').on('click', function(e){
			e.preventDefault();
			$('#' + $(this).data('target')).val(0);
			$('#' + $(this).data('preview')).attr('src', '').hide();
		});
	})(window.jQuery);
	</script>
	<?php
}
