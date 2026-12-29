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
 * Save store settings handler.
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
 * One-click seed 6 clean sample Arabic products (5 simple + 1 variable ring) when store is empty.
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
		[
			'name'    => 'سلسال همسة قمر مطلي ذهب',
			'cat'     => 'سلاسل',
			'regular' => '145',
			'sale'    => '',
			'stock'   => 12,
			'desc'    => 'سلسال ناعم يومي بتصميم هلال مصقول ومقاوم للبهتان، مثالي للارتداء اليومي والمناسبات.',
		],
		[
			'name'    => 'أقراط بتلة الورد المرصّعة بالزركون',
			'cat'     => 'أقراط',
			'regular' => '160',
			'sale'    => '120',
			'stock'   => 8,
			'desc'    => 'أقراط خفيفة الوزن مرصّعة بحبات زركون نقية ومشبك مريح للارتداء الطويل.',
		],
		[
			'name'    => 'سوار تينيس كلاسيك فاخر',
			'cat'     => 'أساور',
			'regular' => '215',
			'sale'    => '',
			'stock'   => 6,
			'desc'    => 'سوار أنيق مرصّع بأحجار متناسقة وقفل أمان مزدوج يضفي بريقاً راقياً على معصمكِ.',
		],
		[
			'name'    => 'طقم هدية أثيلة المخملي مع بطاقة',
			'cat'     => 'هدايا',
			'regular' => '399',
			'sale'    => '340',
			'stock'   => 5,
			'desc'    => 'طقم إكسسوارات متكامل جاهز للإهداء في علبة مخملية وكيس هدايا أنيق.',
		],
		[
			'name'    => 'بروش نجمة الليل الذهبي',
			'cat'     => 'إكسسوارات',
			'regular' => '95',
			'sale'    => '',
			'stock'   => 15,
			'desc'    => 'بروش أنيق يضيف لمسة فخامة هادئة على العبايات والجاكيتات.',
		],
	];

	foreach ( $simple_items as $item ) {
		$p = new \WC_Product_Simple();
		$p->set_name( $item['name'] );
		$p->set_status( 'publish' );
		$p->set_catalog_visibility( 'visible' );
		$p->set_short_description( $item['desc'] );
		$p->set_description( $item['desc'] );
		$p->set_regular_price( $item['regular'] );
		if ( '' !== $item['sale'] ) {
			$p->set_sale_price( $item['sale'] );
		}
		$p->set_manage_stock( true );
		$p->set_stock_quantity( $item['stock'] );
		$p->set_stock_status( 'instock' );
		$cat_id = $ensure_cat( $item['cat'] );
		if ( $cat_id > 0 ) {
			$p->set_category_ids( [ $cat_id ] );
		}
		$p->save();
	}

	// Also seed 1 Variable Ring Product with sizes 6, 7, 8 to showcase full variation support.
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
 * Render the Atheela Store Admin Dashboard & Settings UI.
 */
function render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'غير مصرّح لك بدخول هذه الصفحة.', '', [ 'response' => 403 ] );
	}

	$opts           = get_settings();
	$colors         = $opts['colors'];
	$wc_active      = class_exists( 'WooCommerce' );
	$coming_soon    = $wc_active && 'yes' === get_option( 'woocommerce_coming_soon' );
	$product_count  = $wc_active ? count( wc_get_products( [ 'status' => 'publish', 'type' => [ 'simple', 'variable' ], 'limit' => 200, 'return' => 'ids' ] ) ) : 0;
	$gateways_count = 0;
	if ( $wc_active && WC()->payment_gateways() ) {
		$gateways_count = count( WC()->payment_gateways()->get_available_payment_gateways() );
	}
	$zones_count = 0;
	if ( $wc_active && class_exists( '\WC_Shipping_Zones' ) ) {
		$zones_count = count( \WC_Shipping_Zones::get_zones() );
	}

	$updated  = isset( $_GET['updated'] ) ? sanitize_key( (string) $_GET['updated'] ) : '';
	$messages = [
		'1'            => 'تم حفظ إعدادات متجر أثيلة بنجاح.',
		'live'         => 'تم إلغاء وضع «قريباً» وأصبح المتجر متاحاً لجميع الزوار الآن!',
		'seeded'       => 'تم إنشاء 6 منتجات تجريبية بنجاح (5 منتجات بسيطة + خاتم بـ 3 مقاسات).',
		'has_products' => 'المتجر يحتوي بالفعل على منتجات منشورة.',
		'colors_reset' => 'تمت استعادة لوحة الألوان الافتراضية.',
	];

	$go_live_url = wp_nonce_url( admin_url( 'admin-post.php?action=atheela_store_go_live' ), 'atheela_store_go_live' );
	$seed_url    = wp_nonce_url( admin_url( 'admin-post.php?action=atheela_store_seed_demo' ), 'atheela_store_seed_demo' );
	?>
	<div class="wrap" dir="rtl" lang="ar" style="max-width:960px;margin:24px auto;font-family:system-ui,-apple-system,sans-serif">
		<div style="background:<?php echo esc_attr( $colors['night'] ); ?>;color:<?php echo esc_attr( $colors['paper'] ); ?>;padding:24px 28px;border-radius:22px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
			<div>
				<h1 style="color:<?php echo esc_attr( $colors['pink'] ); ?>;margin:0 0 6px;padding:0;font-size:24px">متجر <?php echo esc_html( $opts['name'] ); ?> <span style="font-size:13px;opacity:.8;font-weight:400">v<?php echo esc_html( VERSION ); ?></span></h1>
				<p style="margin:0;font-size:14px;opacity:.92">متجر WooCommerce عام ومتكامل لجميع الزوار — سلة حقيقية، منتجات بسيطة ومتغيرة، كوبونات، وإتمام طلب مباشر.</p>
			</div>
			<div style="display:flex;gap:10px;flex-wrap:wrap">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener" style="background:<?php echo esc_attr( $colors['pink'] ); ?>;color:<?php echo esc_attr( $colors['ink'] ); ?>;text-decoration:none;font-weight:700;padding:10px 20px;border-radius:999px;font-size:14px">فتح المتجر للزوار ↗</a>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>" style="background:rgba(255,255,255,.12);color:#fff;text-decoration:none;font-weight:600;padding:10px 16px;border-radius:999px;font-size:14px">المنتجات</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders' ) ); ?>" style="background:rgba(255,255,255,.12);color:#fff;text-decoration:none;font-weight:600;padding:10px 16px;border-radius:999px;font-size:14px">الطلبات</a>
			</div>
		</div>

		<?php if ( $updated && isset( $messages[ $updated ] ) ) : ?>
			<div class="notice notice-success is-dismissible" style="margin:16px 0 0;border-radius:12px"><p><?php echo esc_html( $messages[ $updated ] ); ?></p></div>
		<?php endif; ?>

		<!-- Readiness Checklist -->
		<div style="background:#fff;border:1px solid #e5e0e9;border-radius:18px;padding:20px 24px;margin-top:18px">
			<h2 style="margin:0 0 14px;font-size:18px">فاحص جاهزية المتجر للزوار</h2>
			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
				<div style="padding:14px;border-radius:14px;border:1px solid <?php echo $coming_soon ? '#f5c2c7' : '#badbcc'; ?>;background:<?php echo $coming_soon ? '#fff5f6' : '#f2fbf6'; ?>">
					<div style="font-weight:700;margin-bottom:4px"><?php echo $coming_soon ? '⚠️ وضع «قريباً» مفعّل' : '✅ المتجر مفتوح للجميع'; ?></div>
					<div style="font-size:13px;color:#555;margin-bottom:8px"><?php echo $coming_soon ? 'صفحات السلة والدفع محجوبة عن الزوار.' : 'الزوار يمكنهم التصفح والشراء بحرية.'; ?></div>
					<?php if ( $coming_soon ) : ?>
						<a href="<?php echo esc_url( $go_live_url ); ?>" class="button button-primary button-small">نشر المتجر الآن (Live)</a>
					<?php endif; ?>
				</div>

				<div style="padding:14px;border-radius:14px;border:1px solid <?php echo $product_count > 0 ? '#badbcc' : '#ffe69c'; ?>;background:<?php echo $product_count > 0 ? '#f2fbf6' : '#fffdf2'; ?>">
					<div style="font-weight:700;margin-bottom:4px"><?php echo $product_count > 0 ? '✅ المنتجات (' . (int) $product_count . ')' : '⚠️ لا توجد منتجات منشورة'; ?></div>
					<div style="font-size:13px;color:#555;margin-bottom:8px"><?php echo $product_count > 0 ? 'تظهر المنتجات البسيطة والمتغيرة مباشرة.' : 'أضف منتجاتك أو أنشئ 6 منتجات تجريبية فوراً.'; ?></div>
					<?php if ( 0 === $product_count && $wc_active ) : ?>
						<a href="<?php echo esc_url( $seed_url ); ?>" class="button button-primary button-small">إنشاء 6 منتجات تجريبية</a>
					<?php else : ?>
						<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>" class="button button-small">إضافة منتج جديد</a>
					<?php endif; ?>
				</div>

				<div style="padding:14px;border-radius:14px;border:1px solid <?php echo $gateways_count > 0 ? '#badbcc' : '#ffe69c'; ?>;background:<?php echo $gateways_count > 0 ? '#f2fbf6' : '#fffdf2'; ?>">
					<div style="font-weight:700;margin-bottom:4px"><?php echo $gateways_count > 0 ? '✅ بوابات الدفع (' . (int) $gateways_count . ')' : '⚠️ لم تُفعّل بوابة دفع'; ?></div>
					<div style="font-size:13px;color:#555;margin-bottom:8px"><?php echo $gateways_count > 0 ? 'الدفع جاهز في صفحة إتمام الطلب.' : 'فعّل الدفع عند الاستلام أو بوابة إلكترونية.'; ?></div>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ); ?>" class="button button-small">إعدادات المدفوعات</a>
				</div>

				<div style="padding:14px;border-radius:14px;border:1px solid <?php echo $zones_count > 0 ? '#badbcc' : '#ffe69c'; ?>;background:<?php echo $zones_count > 0 ? '#f2fbf6' : '#fffdf2'; ?>">
					<div style="font-weight:700;margin-bottom:4px"><?php echo $zones_count > 0 ? '✅ مناطق الشحن (' . (int) $zones_count . ')' : 'ℹ️ مناطق الشحن'; ?></div>
					<div style="font-size:13px;color:#555;margin-bottom:8px"><?php echo $zones_count > 0 ? 'تم ضبط مناطق وأسعار التوصيل.' : 'اضبط مناطق الشحن وأسعار التوصيل.'; ?></div>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ); ?>" class="button button-small">إعدادات الشحن</a>
				</div>
			</div>
		</div>

		<!-- Brand & Storefront Settings -->
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="background:#fff;border:1px solid #e5e0e9;border-radius:18px;padding:22px 24px;margin-top:18px">
			<input type="hidden" name="action" value="atheela_store_save">
			<?php wp_nonce_field( 'atheela_store_save' ); ?>

			<h2 style="margin:0 0 16px;font-size:18px">الهوية ومحتوى الواجهة</h2>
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
					<th><label for="a_h1">عنوان الواجهة (السطر الأول / الثاني)</label></th>
					<td style="display:flex;gap:8px;flex-wrap:wrap">
						<input id="a_h1" name="hero_title_1" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hero_title_1'] ); ?>" placeholder="جمال التفاصيل.">
						<input id="a_h2" name="hero_title_2" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hero_title_2'] ); ?>" placeholder="في متناولكِ.">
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
				<tr>
					<th><label for="a_wa">رقم واتساب للاستفسار (اختياري)</label></th>
					<td>
						<input id="a_wa" name="whatsapp" type="text" class="regular-text" dir="ltr" value="<?php echo esc_attr( $opts['whatsapp'] ); ?>" placeholder="9665XXXXXXXX">
						<p class="description">أدخل الرقم بالصيغة الدولية بدون + أو مسافات ليظهر زر استفسار واتساب أنيق داخل نافذة تفاصيل المنتج والفوتر.</p>
					</td>
				</tr>
				<tr>
					<th><label for="a_ship">حد الشحن المجاني (اختياري)</label></th>
					<td>
						<input id="a_ship" name="free_shipping_min" type="number" min="0" step="1" class="small-text" value="<?php echo esc_attr( (string) $opts['free_shipping_min'] ); ?>">
						<span class="description">أدخل 0 لإخفاء شريط التقدم، أو مثلاً 299 لإظهار المتبقي للشحن المجاني داخل السلة.</span>
					</td>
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
				<label><input type="checkbox" name="enable_home" value="1" <?php checked( $opts['enable_home'], 1 ); ?>> تفعيل واجهة متجر أثيلة على <strong>الصفحة الرئيسية (`/`)</strong> لجميع الزوار</label>
				<label><input type="checkbox" name="enable_shop" value="1" <?php checked( $opts['enable_shop'], 1 ); ?>> تفعيل واجهة متجر أثيلة على <strong>صفحة المتجر (`/shop/`)</strong></label>
				<label><input type="checkbox" name="skin_wc_pages" value="1" <?php checked( $opts['skin_wc_pages'], 1 ); ?>> توحيد تصميم صفحات <strong>إتمام الطلب والسلة وحسابي والمنتج المفرد</strong> مع هوية المتجر</label>
				<label><input type="checkbox" name="sa_checkout_ux" value="1" <?php checked( $opts['sa_checkout_ux'], 1 ); ?>> تبسيط الدفع للسوق السعودي (الرمز البريدي اختياري + تحويل الأرقام العربية في الجوال)</label>
			</fieldset>

			<div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
				<button type="submit" class="button button-primary button-large">حفظ التغييرات</button>
				<button type="submit" name="atheela_reset_colors" value="1" class="button button-secondary">استعادة الألوان الافتراضية</button>
			</div>
		</form>
	</div>
	<?php
}
