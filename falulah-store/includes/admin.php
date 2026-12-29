<?php
namespace Falulah\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Register top-level Merchant Dashboard menu for Falulah Store.
 */
add_action( 'admin_menu', static function (): void {
	add_menu_page(
		'متجر فلوله',
		'متجر فلوله',
		'manage_woocommerce',
		'falulah-store',
		__NAMESPACE__ . '\\render_admin_page',
		'dashicons-store',
		56
	);
} );

add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
	if ( 'toplevel_page_falulah-store' !== $hook ) {
		return;
	}
	wp_enqueue_media();
} );

/**
 * Activation notice pointing directly to Falulah Dashboard.
 */
add_action( 'admin_notices', static function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	if ( ! class_exists( 'WooCommerce' ) ) {
		echo '<div class="notice notice-error"><p><strong>متجر فلوله:</strong> يرجى تفعيل إضافة <strong>WooCommerce</strong> أولاً لتشغيل المتجر.</p></div>';
		return;
	}
	if ( defined( 'SF_ENGINE_VERSION' ) ) {
		echo '<div class="notice notice-warning"><p><strong>تنبيه تعارض (فلوله):</strong> النسخة القديمة من إضافة «فلوله للعبايات» ما زالت مفعّلة مع <strong>متجر فلوله v' . esc_html( VERSION ) . '</strong>، ما يسبب تكرار الفوتر وزر واتساب وبوابة الدفع. يرجى <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '"><strong>تعطيل الإضافة القديمة من صفحة الإضافات</strong></a>.</p></div>';
	}
	if ( get_transient( 'falulah_store_activated' ) ) {
		delete_transient( 'falulah_store_activated' );
		echo '<div class="notice notice-success is-dismissible"><p><strong>تم تفعيل متجر فلوله للعبايات والأزياء النسائية (v' . esc_html( VERSION ) . ') بنجاح.</strong> افتحي <a href="' . esc_url( admin_url( 'admin.php?page=falulah-store' ) ) . '"><strong>لوحة متجر فلوله</strong></a> للتهيئة الفورية وإطلاق المتجر خلال ثوانٍ.</p></div>';
	}
} );

/**
 * Product Specs Metabox on WooCommerce Edit Product screen (Fabric, Cut, Extras, Care, Lead Time).
 */
add_action( 'add_meta_boxes', static function (): void {
	add_meta_box(
		'falulah_product_specs',
		'مواصفات التصميم — فلوله',
		__NAMESPACE__ . '\\render_product_specs_metabox',
		'product',
		'normal',
		'default'
	);
} );

function render_product_specs_metabox( \WP_Post $post ): void {
	wp_nonce_field( 'falulah_save_specs', 'falulah_specs_nonce' );
	$fields = [
		'_falulah_fabric'    => [ 'نوع القماش', 'مثال: كريب كوري مطفي فاخر' ],
		'_falulah_cut'       => [ 'القَصّة', 'مثال: كلوش انسيابية واسعة' ],
		'_falulah_shayla'    => [ 'المرفقات / الإضافات', 'مثال: طرحة متناسقة مرفقة' ],
		'_falulah_lead_time' => [ 'التجهيز والتوصيل', 'مثال: 1–3 أيام عمل' ],
		'_falulah_care'      => [ 'إرشادات العناية والغسيل', 'مثال: غسيل يدوي بماء بارد وكي بالبخار' ],
	];
	echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;direction:rtl">';
	foreach ( $fields as $key => [ $label, $ph ] ) {
		$val = (string) get_post_meta( $post->ID, $key, true );
		echo '<p style="margin:0"><label style="display:block;font-weight:600;margin-bottom:4px" for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
		echo '<input type="text" class="widefat" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" placeholder="' . esc_attr( $ph ) . '"></p>';
	}
	echo '</div>';
}

add_action( 'save_post_product', static function ( int $post_id ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['falulah_specs_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['falulah_specs_nonce'] ) ), 'falulah_save_specs' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( [ '_falulah_fabric', '_falulah_cut', '_falulah_shayla', '_falulah_lead_time', '_falulah_care' ] as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) ) );
		}
	}
} );

/**
 * Import bundled editorial WebP demo image into WordPress Media Library (deduped by filename & SHA-256).
 */
function import_demo_image( string $filename, string $title ): int {
	$base = basename( $filename );
	$src  = PLUGIN_DIR . '/assets/demo/' . $base;
	if ( ! is_readable( $src ) ) {
		return 0;
	}
	$hash     = (string) hash_file( 'sha256', $src );
	$existing = get_posts( [
		'post_type'   => 'attachment',
		'post_status' => 'inherit',
		'meta_key'    => '_falulah_demo_file',
		'meta_value'  => $base,
		'fields'      => 'ids',
		'numberposts' => 1,
	] );
	if ( ! empty( $existing ) ) {
		$eid = (int) $existing[0];
		if ( get_post_meta( $eid, '_falulah_demo_sha256', true ) === $hash ) {
			return $eid;
		}
	}

	$upload = wp_upload_bits( $base, null, (string) file_get_contents( $src ) );
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
		return 0;
	}
	$ft        = wp_check_filetype( $upload['file'], null );
	$attach_id = wp_insert_attachment( [
		'post_mime_type' => $ft['type'] ?: 'image/webp',
		'post_title'     => sanitize_text_field( $title ),
		'post_content'   => '',
		'post_status'    => 'inherit',
	], $upload['file'] );
	if ( is_wp_error( $attach_id ) || ! $attach_id ) {
		return 0;
	}
	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	$meta = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
	if ( is_array( $meta ) ) {
		wp_update_attachment_metadata( $attach_id, $meta );
	}
	update_post_meta( $attach_id, '_falulah_demo_seed', '1' );
	update_post_meta( $attach_id, '_falulah_demo_file', $base );
	update_post_meta( $attach_id, '_falulah_demo_sha256', $hash );
	return (int) $attach_id;
}

/**
 * Curated Falulah Abayas editorial catalog (6 real Variable Abayas 50-60, 1 Variable Inner Dress S-XL, 1 Simple Shayla Set).
 */
function demo_catalog_definitions(): array {
	return [
		[
			'sku'          => 'FL-DAY-01',
			'type'         => 'variable',
			'sizes'        => [ '50', '52', '54', '56', '58', '60' ],
			'shared_stock' => 0,
			'name'         => 'عباية كحلي ملكي بقصة كلوش',
			'price'        => '380',
			'sale'         => '',
			'cat'          => 'daily-abayas',
			'img'          => 'p1-classic-navy.webp',
			'short'        => 'عباية كحلي داكن من الكريب الكوري المطفي بقصة كلوش انسيابية وحواف بيج ناعمة على الأكمام مع طرحة متناسقة.',
			'fabric'       => 'كريب كوري مطفي فاخر',
			'cut'          => 'كلوش واسعة وانسيابية',
			'shayla'       => 'طرحة متناسقة مرفقة',
			'lead_time'    => '1–3 أيام عمل',
			'care'         => 'غسيل يدوي بماء بارد وكي بالبخار للحفاظ على انسيابية القماش.',
		],
		[
			'sku'          => 'FL-DAY-02',
			'type'         => 'variable',
			'sizes'        => [ '50', '52', '54', '56', '58', '60' ],
			'shared_stock' => 0,
			'name'         => 'عباية كتان بيج دافئ ناعم',
			'price'        => '340',
			'sale'         => '295',
			'cat'          => 'daily-abayas',
			'img'          => 'p2-linen-beige.webp',
			'short'        => 'عباية نهارية خفيفة من الكتان الطبيعي باللون البيج الدافئ بقصة مستقيمة وياقة مصقولة وطرحة كتان خفيفة.',
			'fabric'       => 'كتان طبيعي ناعم متوسط السماكة',
			'cut'          => 'مستقيمة عصرية بياقة مصقولة',
			'shayla'       => 'طرحة كتان خفيفة بنفس الدرجة',
			'lead_time'    => '1–3 أيام عمل',
			'care'         => 'يُغسل بماء بارد ويُجفف في الظل ويكوى بالبخار.',
		],
		[
			'sku'          => 'FL-EVE-01',
			'type'         => 'variable',
			'sizes'        => [ '50', '52', '54', '56', '58', '60' ],
			'shared_stock' => 0,
			'name'         => 'عباية حرير مسائية بلمسة ذهبية',
			'price'        => '540',
			'sale'         => '',
			'cat'          => 'evening-abayas',
			'img'          => 'p3-silk-evening.webp',
			'short'        => 'عباية سهرة فاخرة من الحرير الكوري الانسيابي مع تفاصيل يدوية هادئة بالبيج والذهبي على الأكمام.',
			'fabric'       => 'حرير كوري انسيابي فاخر',
			'cut'          => 'مفتوحة انسيابية للمناسبات',
			'shayla'       => 'طرحة شيفون متناسقة',
			'lead_time'    => '1–3 أيام عمل',
			'care'         => 'تنظيف جاف (Dry Clean) وكي بالبخار من الداخل.',
		],
		[
			'sku'          => 'FL-EVE-02',
			'type'         => 'variable',
			'sizes'        => [ '50', '52', '54', '56', '58', '60' ],
			'shared_stock' => 3,
			'name'         => 'عباية بشت سهرة مخمل كحلي',
			'price'        => '590',
			'sale'         => '495',
			'cat'          => 'evening-abayas',
			'img'          => 'p4-bisht-velvet.webp',
			'short'        => 'عباية بشت ملكية من المخمل الحريري الكحلي الداكن بتفاصيل بيج وذهبية راقية على الصدر والأطراف — إصدار محدود.',
			'fabric'       => 'مخمل حريري كحلي داكن',
			'cut'          => 'بشت ملكي واسع ومريح',
			'shayla'       => 'طرحة متناسقة بحافة بيج ناعمة',
			'lead_time'    => '1–3 أيام عمل',
			'care'         => 'تنظيف جاف فقط وكي بالبخار دون ملامسة مباشرة للسطح.',
		],
		[
			'sku'          => 'FL-WRK-01',
			'type'         => 'variable',
			'sizes'        => [ '50', '52', '54', '56', '58', '60' ],
			'shared_stock' => 0,
			'name'         => 'عباية بليزر عملية بقصة رسمية',
			'price'        => '420',
			'sale'         => '',
			'cat'          => 'work-abayas',
			'img'          => 'p5-blazer-abaya.webp',
			'short'        => 'عباية بليزر كحلي داكن بياقة رسمية وأزرار مزدوجة تمنحكِ إطلالة عملية متقنة للدوام والاجتماعات.',
			'fabric'       => 'كريب عملي متماسك مقاوم للتجعّد',
			'cut'          => 'بليزر رسمية مع جيوب جانبية',
			'shayla'       => 'طرحة كحلي سادة متناسقة',
			'lead_time'    => '1–3 أيام عمل',
			'care'         => 'غسيل لطيف بماء بارد وكي بالبخار.',
		],
		[
			'sku'          => 'FL-WRK-02',
			'type'         => 'variable',
			'sizes'        => [ '50', '52', '54', '56', '58', '60' ],
			'shared_stock' => 0,
			'name'         => 'عباية لف كريب كوري أسود',
			'price'        => '360',
			'sale'         => '',
			'cat'          => 'work-abayas',
			'img'          => 'p6-wrap-crepe.webp',
			'short'        => 'عباية لف سوداء فاحمة من الكريب الكوري الفاخر مع حزام خصر بيج دافئ قابل للإزالة وأكمام واسعة أنيقة.',
			'fabric'       => 'كريب كوري أسود فاحم بارد',
			'cut'          => 'لف مريحة بحزام قابل للفك',
			'shayla'       => 'طرحة سوداء بطرف بيج ناعم',
			'lead_time'    => '1–3 أيام عمل',
			'care'         => 'غسيل يدوي بماء بارد بشامبو العبايات وكي بالبخار.',
		],
		[
			'sku'          => 'FL-DRS-01',
			'type'         => 'variable',
			'sizes'        => [ 'S', 'M', 'L', 'XL' ],
			'shared_stock' => 0,
			'name'         => 'فستان داخلي حريري متناسق',
			'price'        => '210',
			'sale'         => '',
			'cat'          => 'dresses-scarves',
			'img'          => 'p7-inner-dress.webp',
			'short'        => 'فستان داخلي محتشم بأكمام طويلة بلون بيج دافئ من الكريب الحريري البارد لارتدائه تحت العبايات المفتوحة.',
			'fabric'       => 'كريب حريري بارد وغير شفاف',
			'cut'          => 'مريحة بياقة دائرية وأكمام كاملة',
			'shayla'       => 'قطعة داخلية مستقلة',
			'lead_time'    => '1–3 أيام عمل',
			'care'         => 'غسيل لطيف بماء بارد وتجفيف على علاقة.',
		],
		[
			'sku'          => 'FL-DRS-02',
			'type'         => 'simple',
			'sizes'        => [],
			'shared_stock' => 0,
			'name'         => 'مجموعة طرح شيفون وحرير (3 قطع)',
			'price'        => '195',
			'sale'         => '165',
			'cat'          => 'dresses-scarves',
			'img'          => 'p8-silk-shayla-set.webp',
			'short'        => 'مجموعة مختارة من 3 طرح فاخرة (كحلي داكن، بيج دافئ، أسود فاحم) داخل علبة إهداء كريمية بشريط كحلي.',
			'fabric'       => 'شيفون وحرير كوري خفيف وثابت',
			'cut'          => 'مقاس 200 × 75 سم لكل طرحة',
			'shayla'       => 'علبة إهداء فاخرة بشريط كحلي',
			'lead_time'    => '1–3 أيام عمل',
			'care'         => 'غسيل يدوي لطيف بماء بارد وكي بالبخار الخفيف.',
		],
	];
}

/**
 * Seed the 8 editorial Falulah demo products (real Variable products for abayas & dress + Simple gift box).
 */
function seed_demo_products(): int {
	if ( ! class_exists( '\WC_Product_Simple' ) || ! class_exists( '\WC_Product_Variable' ) ) {
		return 0;
	}
	$cats_map = [
		'daily-abayas'    => 'عبايات يومية',
		'evening-abayas'  => 'عبايات سهرة',
		'work-abayas'     => 'عبايات عملية',
		'dresses-scarves' => 'فساتين وطرح',
	];
	$cat_ids = [];
	foreach ( $cats_map as $slug => $label ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			$created = wp_insert_term( $label, 'product_cat', [ 'slug' => $slug ] );
			$tid     = ! is_wp_error( $created ) ? (int) $created['term_id'] : 0;
		} else {
			$tid = (int) $term->term_id;
		}
		if ( $tid > 0 ) {
			$cat_ids[ $slug ] = $tid;
		}
	}

	$created_count = 0;
	foreach ( demo_catalog_definitions() as $idx => $it ) {
		$existing_id = function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( $it['sku'] ) : 0;
		if ( $existing_id > 0 && 'trash' !== get_post_status( $existing_id ) ) {
			continue;
		}

		$img_id = import_demo_image( $it['img'], $it['name'] );

		if ( 'variable' === $it['type'] && ! empty( $it['sizes'] ) ) {
			$product = new \WC_Product_Variable();
			$product->set_name( $it['name'] );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$product->set_sku( $it['sku'] );
			$product->set_short_description( $it['short'] );
			$product->set_description( $it['short'] );
			$product->set_menu_order( $idx + 1 );
			if ( ! empty( $cat_ids[ $it['cat'] ] ) ) {
				$product->set_category_ids( [ $cat_ids[ $it['cat'] ] ] );
			}
			if ( $img_id > 0 ) {
				$product->set_image_id( $img_id );
			}
			if ( (int) $it['shared_stock'] > 0 ) {
				$product->set_manage_stock( true );
				$product->set_stock_quantity( (int) $it['shared_stock'] );
				$product->set_stock_status( 'instock' );
			}

			$attr = new \WC_Product_Attribute();
			$attr->set_name( 'المقاس' );
			$attr->set_options( $it['sizes'] );
			$attr->set_visible( true );
			$attr->set_variation( true );
			$product->set_attributes( [ $attr ] );

			$product->update_meta_data( '_falulah_fabric', $it['fabric'] );
			$product->update_meta_data( '_falulah_cut', $it['cut'] );
			$product->update_meta_data( '_falulah_shayla', $it['shayla'] );
			$product->update_meta_data( '_falulah_lead_time', $it['lead_time'] );
			$product->update_meta_data( '_falulah_care', $it['care'] );
			$product->update_meta_data( '_falulah_demo_seed', '1' );
			$parent_id = $product->save();

			foreach ( $it['sizes'] as $size ) {
				$var = new \WC_Product_Variation();
				$var->set_parent_id( $parent_id );
				$var->set_status( 'publish' );
				$var->set_attributes( [ sanitize_title( 'المقاس' ) => $size ] );
				$var->set_regular_price( $it['price'] );
				if ( '' !== $it['sale'] ) {
					$var->set_sale_price( $it['sale'] );
				}
				if ( (int) $it['shared_stock'] > 0 ) {
					$var->set_manage_stock( 'parent' );
				} else {
					$var->set_manage_stock( true );
					$var->set_stock_quantity( 12 );
				}
				$var->set_stock_status( 'instock' );
				$var->save();
			}
			\WC_Product_Variable::sync( $parent_id );
			$created_count++;
		} else {
			$product = new \WC_Product_Simple();
			$product->set_name( $it['name'] );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$product->set_sku( $it['sku'] );
			$product->set_regular_price( $it['price'] );
			if ( '' !== $it['sale'] ) {
				$product->set_sale_price( $it['sale'] );
			}
			$product->set_short_description( $it['short'] );
			$product->set_description( $it['short'] );
			$product->set_menu_order( $idx + 1 );
			$product->set_manage_stock( true );
			$product->set_stock_quantity( 20 );
			$product->set_stock_status( 'instock' );
			if ( ! empty( $cat_ids[ $it['cat'] ] ) ) {
				$product->set_category_ids( [ $cat_ids[ $it['cat'] ] ] );
			}
			if ( $img_id > 0 ) {
				$product->set_image_id( $img_id );
			}
			$product->update_meta_data( '_falulah_fabric', $it['fabric'] );
			$product->update_meta_data( '_falulah_cut', $it['cut'] );
			$product->update_meta_data( '_falulah_shayla', $it['shayla'] );
			$product->update_meta_data( '_falulah_lead_time', $it['lead_time'] );
			$product->update_meta_data( '_falulah_care', $it['care'] );
			$product->update_meta_data( '_falulah_demo_seed', '1' );
			$product->save();
			$created_count++;
		}
	}
	return $created_count;
}

/**
 * Safely trash only demo-seeded products (never deletes real merchant items).
 */
function clean_demo_products(): int {
	$pids = get_posts( [
		'post_type'   => 'product',
		'post_status' => [ 'publish', 'draft', 'pending', 'private' ],
		'meta_key'    => '_falulah_demo_seed',
		'meta_value'  => '1',
		'fields'      => 'ids',
		'numberposts' => 100,
	] );
	$removed = 0;
	foreach ( $pids as $pid ) {
		if ( current_user_can( 'delete_post', (int) $pid ) && wp_trash_post( (int) $pid ) ) {
			$removed++;
		}
	}
	return $removed;
}

/**
 * Generate the 4 branded Arabic store policy pages.
 */
function generate_policy_pages(): int {
	$opts    = get_settings();
	$name    = esc_html( $opts['name'] );
	$free    = (int) $opts['free_shipping_min'];
	$saved   = get_option( PAGES_OPT, [] );
	$saved   = is_array( $saved ) ? $saved : [];
	$created = 0;

	$bodies = [
		'shipping' => "<h2>سياسة الشحن والتوصيل — {$name}</h2><p>نجهّز عبايتكِ بعناية مع الكي بالبخار والتغليف الفاخر خلال <strong>1 إلى 3 أيام عمل</strong> من تأكيد الطلب.</p><ul><li>الشحن السريع داخل المملكة والخليج عبر شركات الشحن المعتمدة.</li><li><strong>شحن مجاني</strong> تلقائياً للطلبات التي تبلغ <strong>{$free} ر.س</strong> فأكثر.</li><li>يصلكِ رقم التتبع فور تسليم الطلب لشركة التوصيل.</li></ul>",
		'returns'  => "<h2>سياسة الاستبدال والاسترجاع — {$name}</h2><p>رضاكِ عن القصة والمقاس أولويتنا الأولى في {$name}:</p><ul><li>يمكنكِ طلب <strong>تبديل المقاس أو الاسترجاع خلال 7 أيام</strong> من تاريخ الاستلام.</li><li>يُشترط أن تكون العباية بحالتها الأصلية غير ملبوسة مع البطاقة والتغليف الأصلي والطرحة المرفقة.</li><li>لبدء طلب التبديل تواصلي معنا عبر واتساب برقم الطلب والمقاس المطلوب.</li></ul>",
		'terms'    => "<h2>الشروط والأحكام — {$name}</h2><p>باستخدامكِ لمتجر {$name} وإتمام الطلب، فإنكِ توافقين على الشروط التالية:</p><ul><li>الأسعار المعروضة تشمل التغليف القياسي؛ ويُضاف خيار تغليف الإهداء عند اختياره في السلة.</li><li>تُؤكَّد الطلبات المقدّمة عبر بوابة واتساب بعد مراجعة المقاس والتفاصيل وإتمام التحويل.</li><li>نحتفظ بحق تعديل الأسعار أو العروض الموسمية دون التأثير على الطلبات المؤكّدة مسبقاً.</li></ul>",
		'privacy'  => "<h2>سياسة الخصوصية — {$name}</h2><p>نلتزم بحماية بياناتكِ الشخصية (الاسم، الجوال، عنوان التوصيل) واستخدامها حصراً لتجهيز طلبكِ وتوصيله والتواصل معكِ حول حالته، ولا نشاركها مع أي طرف ثالث باستثناء شركات الشحن والدفع المعتمدة لتنفيذ الطلب.</p>",
	];

	foreach ( policy_page_specs() as $key => $spec ) {
		$existing_id = (int) ( $saved[ $key ] ?? 0 );
		if ( $existing_id > 0 && 'publish' === get_post_status( $existing_id ) ) {
			continue;
		}
		$by_slug = get_page_by_path( $spec['slug'] );
		if ( $by_slug instanceof \WP_Post && 'publish' === $by_slug->post_status ) {
			$saved[ $key ] = $by_slug->ID;
			continue;
		}
		$pid = wp_insert_post( [
			'post_title'   => $spec['title'],
			'post_name'    => $spec['slug'],
			'post_content' => $bodies[ $key ],
			'post_status'  => 'publish',
			'post_type'    => 'page',
		], true );
		if ( ! is_wp_error( $pid ) && $pid > 0 ) {
			$saved[ $key ] = (int) $pid;
			$created++;
		}
	}

	update_option( PAGES_OPT, $saved, false );
	if ( ! empty( $saved['terms'] ) ) {
		update_option( 'woocommerce_terms_page_id', (int) $saved['terms'] );
	}
	if ( ! empty( $saved['privacy'] ) ) {
		update_option( 'wp_page_for_privacy_policy', (int) $saved['privacy'] );
	}
	return $created;
}

/**
 * Configure default shipping zone (Flat Rate 25 + Free Shipping >= threshold) when none exists.
 */
function ensure_default_shipping(): void {
	if ( ! class_exists( '\WC_Shipping_Zones' ) ) {
		return;
	}
	$zones = \WC_Shipping_Zones::get_zones();
	$zone0 = new \WC_Shipping_Zone( 0 );
	if ( ! empty( $zones ) || ! empty( $zone0->get_shipping_methods() ) ) {
		return;
	}
	$opts    = get_settings();
	$flat_id = $zone0->add_shipping_method( 'flat_rate' );
	if ( $flat_id ) {
		update_option( 'woocommerce_flat_rate_' . $flat_id . '_settings', [
			'title'      => 'توصيل سريع',
			'tax_status' => 'none',
			'cost'       => '25',
		] );
	}
	if ( (int) $opts['free_shipping_min'] > 0 ) {
		$free_id = $zone0->add_shipping_method( 'free_shipping' );
		if ( $free_id ) {
			update_option( 'woocommerce_free_shipping_' . $free_id . '_settings', [
				'title'      => 'شحن مجاني',
				'requires'   => 'min_amount',
				'min_amount' => (string) $opts['free_shipping_min'],
			] );
		}
	}
}

/**
 * Handle admin actions (Save settings, Quick Setup, Seed Demo, Clean Demo, Policies, Go Live, Enable WhatsApp Gateway).
 */
add_action( 'admin_post_falulah_store_admin_action', static function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_die( 'غير مصرح.', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'falulah_store_admin' );
	$act = isset( $_POST['falulah_act'] ) ? sanitize_key( wp_unslash( (string) $_POST['falulah_act'] ) ) : '';
	$msg = '';

	switch ( $act ) {
		case 'save_settings':
			$raw  = isset( $_POST['falulah'] ) && is_array( $_POST['falulah'] ) ? wp_unslash( $_POST['falulah'] ) : [];
			$opts = sanitize_settings( $raw );
			update_option( OPTION_KEY, $opts );
			$msg = 'تم حفظ إعدادات متجر فلوله بنجاح.';
			break;

		case 'quick_setup':
			if ( 'USD' === get_option( 'woocommerce_currency', 'USD' ) ) {
				update_option( 'woocommerce_currency', 'SAR' );
			}
			if ( in_array( (string) get_option( 'woocommerce_default_country', 'US:CA' ), [ 'US:CA', 'US', '' ], true ) ) {
				update_option( 'woocommerce_default_country', 'SA' );
			}
			update_option( 'woocommerce_currency_pos', 'right_space' );
			update_option( 'woocommerce_coming_soon', 'no' );
			ensure_default_shipping();
			$p_cnt = generate_policy_pages();
			$d_cnt = seed_demo_products();
			$msg   = sprintf( 'تمت التهيئة الفورية لمتجر فلوله: %d تصاميم تجريبية بمقاسات حقيقية + %d صفحات سياسات + ضبط العملة والشحن ونشر المتجر.', $d_cnt, $p_cnt );
			break;

		case 'seed_demo':
			$cnt = seed_demo_products();
			$msg = sprintf( 'تم إنشاء %d تصاميم تجريبية جديدة (عبايات بمقاسات 50–60 وفستان S–XL وطقم طرح).', $cnt );
			break;

		case 'clean_demo':
			$cnt = clean_demo_products();
			$msg = sprintf( 'تم نقل %d منتجاً تجريبياً إلى سلة المهملات دون المساس بأي منتجات حقيقية.', $cnt );
			break;

		case 'policies':
			$cnt = generate_policy_pages();
			$msg = $cnt > 0 ? sprintf( 'تم إنشاء ونشر %d صفحات سياسات بهوية فلوله.', $cnt ) : 'جميع صفحات السياسات منشورة ومربوطة مسبقاً.';
			break;

		case 'go_live':
			update_option( 'woocommerce_coming_soon', 'no' );
			$msg = 'تم نشر المتجر وإلغاء وضع «قريباً» بنجاح.';
			break;

		case 'enable_wa_gateway':
			$opts = get_settings();
			$gw   = get_option( 'woocommerce_falulah_whatsapp_settings', [] );
			$gw   = is_array( $gw ) ? $gw : [];
			$gw['enabled']         = 'yes';
			$gw['title']           = $gw['title'] ?? 'الطلب والدفع عبر واتساب';
			$gw['description']     = $gw['description'] ?? 'سيتم تسجيل طلبكِ وتوجيهكِ مباشرة إلى واتساب فلوله لتأكيد المقاس وإتمام الدفع.';
			$gw['whatsapp_number'] = $opts['whatsapp'] ?: ( $gw['whatsapp_number'] ?? '' );
			update_option( 'woocommerce_falulah_whatsapp_settings', $gw );
			$msg = '' !== $gw['whatsapp_number']
				? 'تم تفعيل بوابة «الطلب والدفع عبر واتساب» بنجاح (تعمل في Blocks وClassic Checkout معاً).'
				: 'تم تفعيل البوابة — أضيفي رقم واتساب المتجر في الإعدادات أدناه لتظهر فوراً في صفحة الدفع.';
			break;
	}

	if ( '' !== $msg ) {
		set_transient( 'falulah_store_admin_notice', $msg, 60 );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=falulah-store' ) );
	exit;
} );

/**
 * Render clean, airy Falulah Merchant Dashboard.
 */
function render_admin_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$opts       = get_settings();
	$notice     = get_transient( 'falulah_store_admin_notice' );
	$coming     = 'yes' === get_option( 'woocommerce_coming_soon' );
	$gw_opts    = get_option( 'woocommerce_falulah_whatsapp_settings', [] );
	$wa_gw_on   = is_array( $gw_opts ) && 'yes' === ( $gw_opts['enabled'] ?? 'no' );
	$prod_count = (int) ( wp_count_posts( 'product' )->publish ?? 0 );
	$pol_count  = count( footer_policy_links() );
	$logo_url   = brand_logo_url( $opts );
	$hero_url   = custom_hero_url( $opts ) ?: default_hero_url();
	$action_url = admin_url( 'admin-post.php' );
	if ( is_string( $notice ) && '' !== $notice ) {
		delete_transient( 'falulah_store_admin_notice' );
	}
	?>
	<div class="wrap" dir="rtl" style="max-width:980px;font-family:Tajawal,Tahoma,sans-serif">
		<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin:16px 0 20px;padding:18px 22px;background:#031326;color:#fff;border-radius:14px">
			<div style="display:flex;align-items:center;gap:12px">
				<span style="width:42px;height:42px;border-radius:10px;background:rgba(255,255,255,.1);display:grid;place-items:center;color:#fff"><?php echo monogram_svg( 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<div>
					<h1 style="margin:0;color:#fff;font-size:20px;line-height:1.3">متجر فلوله للعبايات والأزياء النسائية <span style="font-size:12px;font-weight:500;opacity:.8">v<?php echo esc_html( VERSION ); ?></span></h1>
					<p style="margin:2px 0 0;color:#E5E0D8;font-size:13px">واجهة مستقلة عن القالب · عبايات متغيرة (50–60) · حاسبة مقاسات ذكية · بوابة واتساب (Blocks + Classic) · تغليف إهداء</p>
				</div>
			</div>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener" class="button" style="background:#B59678;border-color:#B59678;color:#031326;font-weight:700;padding:6px 16px;height:auto">معاينة المتجر ↗</a>
		</div>

		<?php if ( is_string( $notice ) && '' !== $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><strong><?php echo esc_html( $notice ); ?></strong></p></div>
		<?php endif; ?>

		<!-- Readiness & Quick Launch Card -->
		<div style="background:#fff;border:1px solid #E5E0D8;border-radius:14px;padding:18px 20px;margin-bottom:20px">
			<h2 style="margin:0 0 12px;color:#031326;font-size:16px">الجاهزية والتهيئة الفورية</h2>
			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:10px;margin-bottom:16px">
				<div style="padding:10px 12px;background:#F7F5F2;border-radius:10px">
					<div style="font-size:12px;color:#5E574F">حالة المتجر</div>
					<strong style="color:<?php echo $coming ? '#A62639' : '#126E38'; ?>"><?php echo $coming ? 'وضع قريباً مفعّل' : 'مفتوح للزوار ✓'; ?></strong>
				</div>
				<div style="padding:10px 12px;background:#F7F5F2;border-radius:10px">
					<div style="font-size:12px;color:#5E574F">المنتجات المنشورة</div>
					<strong style="color:#031326"><?php echo (int) $prod_count; ?> منتج</strong>
				</div>
				<div style="padding:10px 12px;background:#F7F5F2;border-radius:10px">
					<div style="font-size:12px;color:#5E574F">بوابة واتساب</div>
					<strong style="color:<?php echo ( $wa_gw_on && '' !== $opts['whatsapp'] ) ? '#126E38' : '#5E574F'; ?>"><?php echo ( $wa_gw_on && '' !== $opts['whatsapp'] ) ? 'مفعّلة وجاهزة ✓' : ( $wa_gw_on ? 'بانتظار الرقم' : 'غير مفعّلة' ); ?></strong>
				</div>
				<div style="padding:10px 12px;background:#F7F5F2;border-radius:10px">
					<div style="font-size:12px;color:#5E574F">صفحات السياسات</div>
					<strong style="color:#031326"><?php echo (int) $pol_count; ?> / 4 منشورة</strong>
				</div>
			</div>

			<div style="display:flex;flex-wrap:wrap;gap:8px">
				<form method="post" action="<?php echo esc_url( $action_url ); ?>">
					<?php wp_nonce_field( 'falulah_store_admin' ); ?>
					<input type="hidden" name="action" value="falulah_store_admin_action">
					<input type="hidden" name="falulah_act" value="quick_setup">
					<button type="submit" class="button button-primary" style="background:#031326;border-color:#031326">التهيئة الفورية الكاملة (8 تصاميم + سياسات + شحن)</button>
				</form>
				<form method="post" action="<?php echo esc_url( $action_url ); ?>">
					<?php wp_nonce_field( 'falulah_store_admin' ); ?>
					<input type="hidden" name="action" value="falulah_store_admin_action">
					<input type="hidden" name="falulah_act" value="enable_wa_gateway">
					<button type="submit" class="button">تفعيل بوابة الدفع عبر واتساب</button>
				</form>
				<form method="post" action="<?php echo esc_url( $action_url ); ?>">
					<?php wp_nonce_field( 'falulah_store_admin' ); ?>
					<input type="hidden" name="action" value="falulah_store_admin_action">
					<input type="hidden" name="falulah_act" value="policies">
					<button type="submit" class="button">إنشاء صفحات السياسات</button>
				</form>
				<?php if ( $coming ) : ?>
					<form method="post" action="<?php echo esc_url( $action_url ); ?>">
						<?php wp_nonce_field( 'falulah_store_admin' ); ?>
						<input type="hidden" name="action" value="falulah_store_admin_action">
						<input type="hidden" name="falulah_act" value="go_live">
						<button type="submit" class="button" style="color:#126E38;border-color:#126E38">نشر المتجر الآن</button>
					</form>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( $action_url ); ?>">
					<?php wp_nonce_field( 'falulah_store_admin' ); ?>
					<input type="hidden" name="action" value="falulah_store_admin_action">
					<input type="hidden" name="falulah_act" value="clean_demo">
					<button type="submit" class="button">نقل التجريبي للمهملات</button>
				</form>
			</div>
		</div>

		<!-- Main Settings Form -->
		<form method="post" action="<?php echo esc_url( $action_url ); ?>" style="background:#fff;border:1px solid #E5E0D8;border-radius:14px;padding:20px 22px">
			<?php wp_nonce_field( 'falulah_store_admin' ); ?>
			<input type="hidden" name="action" value="falulah_store_admin_action">
			<input type="hidden" name="falulah_act" value="save_settings">

			<h2 style="margin:0 0 14px;color:#031326;font-size:16px">الهوية والواجهة والطلب</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th>اسم المتجر والشعار اللاتيني</th>
					<td>
						<input type="text" name="falulah[name]" value="<?php echo esc_attr( $opts['name'] ); ?>" class="regular-text" placeholder="فلوله">
						<input type="text" name="falulah[label]" value="<?php echo esc_attr( $opts['label'] ); ?>" class="regular-text" placeholder="FALULAH" style="max-width:160px">
					</td>
				</tr>
				<tr>
					<th>التصنيف التعريفي</th>
					<td><input type="text" name="falulah[category]" value="<?php echo esc_attr( $opts['category'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th>عنوان الهيرو والوصف</th>
					<td>
						<input type="text" name="falulah[hero_title]" value="<?php echo esc_attr( $opts['hero_title'] ); ?>" class="regular-text" placeholder="السطر الأول">
						<input type="text" name="falulah[hero_title_soft]" value="<?php echo esc_attr( $opts['hero_title_soft'] ); ?>" class="regular-text" placeholder="السطر الثاني" style="margin-top:6px"><br>
						<textarea name="falulah[hero_text]" rows="2" class="large-text" style="margin-top:6px"><?php echo esc_textarea( $opts['hero_text'] ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th>شعار المتجر (اختياري)</th>
					<td>
						<input type="hidden" id="falulah_logo_id" name="falulah[logo_id]" value="<?php echo (int) $opts['logo_id']; ?>">
						<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
							<img id="falulah_logo_preview" src="<?php echo esc_url( $logo_url ); ?>" alt="" style="width:48px;height:48px;object-fit:contain;border:1px solid #E5E0D8;border-radius:10px;<?php echo '' === $logo_url ? 'display:none' : ''; ?>">
							<button type="button" class="button falulah-media-pick" data-target="falulah_logo_id" data-preview="falulah_logo_preview">اختيار شعار</button>
							<button type="button" class="button falulah-media-clear" data-target="falulah_logo_id" data-preview="falulah_logo_preview">استخدام الشعار المتجهي</button>
						</div>
					</td>
				</tr>
				<tr>
					<th>صورة الهيرو</th>
					<td>
						<input type="hidden" id="falulah_hero_id" name="falulah[hero_image_id]" value="<?php echo (int) $opts['hero_image_id']; ?>">
						<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
							<img id="falulah_hero_preview" src="<?php echo esc_url( $hero_url ); ?>" alt="" style="width:96px;height:72px;object-fit:cover;border:1px solid #E5E0D8;border-radius:10px">
							<button type="button" class="button falulah-media-pick" data-target="falulah_hero_id" data-preview="falulah_hero_preview">تغيير صورة الهيرو</button>
							<button type="button" class="button falulah-media-clear" data-target="falulah_hero_id" data-preview="falulah_hero_preview" data-fallback="<?php echo esc_url( default_hero_url() ); ?>">استعادة الصورة الافتراضية</button>
						</div>
					</td>
				</tr>
				<tr>
					<th>رقم واتساب المتجر (دولي بدون +)</th>
					<td>
						<input type="text" name="falulah[whatsapp]" value="<?php echo esc_attr( $opts['whatsapp'] ); ?>" class="regular-text" dir="ltr" placeholder="9665XXXXXXXX">
						<p class="description">يُستخدم تلقائياً لبوابة الدفع عبر واتساب، زر الطلب السريع في السلة، ورابط الاستفسار.</p>
					</td>
				</tr>
				<tr>
					<th>حد الشحن المجاني</th>
					<td><input type="number" name="falulah[free_shipping_min]" value="<?php echo (int) $opts['free_shipping_min']; ?>" min="0" max="50000" class="small-text"> ر.س (0 لإخفاء الشريط)</td>
				</tr>
				<tr>
					<th>تغليف الإهداء الفاخر</th>
					<td>
						<label><input type="checkbox" name="falulah[gift_wrap_enabled]" value="1" <?php checked( $opts['gift_wrap_enabled'], 1 ); ?>> تفعيل خيار تغليف الإهداء وبطاقة الإهداء في السلة والدفع</label><br>
						<div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
							<input type="text" name="falulah[gift_wrap_label]" value="<?php echo esc_attr( $opts['gift_wrap_label'] ); ?>" class="regular-text">
							<input type="number" name="falulah[gift_wrap_fee]" value="<?php echo (int) $opts['gift_wrap_fee']; ?>" min="0" max="500" class="small-text"> ر.س
						</div>
					</td>
				</tr>
				<tr>
					<th>شريط إعلان علوي (اختياري)</th>
					<td><input type="text" name="falulah[announcement]" value="<?php echo esc_attr( $opts['announcement'] ); ?>" class="large-text" placeholder="مثال: شحن مجاني للطلبات فوق 350 ر.س مع طرحة متناسقة"></td>
				</tr>
				<tr>
					<th>السجل التجاري / المعروف وتذييل الفوتر</th>
					<td>
						<input type="text" name="falulah[cr_number]" value="<?php echo esc_attr( $opts['cr_number'] ); ?>" class="regular-text" placeholder="س.ت: 1010XXXXXX">
						<input type="text" name="falulah[footer_note]" value="<?php echo esc_attr( $opts['footer_note'] ); ?>" class="large-text" style="margin-top:6px">
					</td>
				</tr>
				<tr>
					<th>التفعيل والتكامل</th>
					<td>
						<label style="display:block;margin-bottom:4px"><input type="checkbox" name="falulah[enable_home]" value="1" <?php checked( $opts['enable_home'], 1 ); ?>> تفعيل واجهة فلوله على الصفحة الرئيسية (/)</label>
						<label style="display:block;margin-bottom:4px"><input type="checkbox" name="falulah[enable_shop]" value="1" <?php checked( $opts['enable_shop'], 1 ); ?>> تفعيل واجهة فلوله على صفحة المتجر (/shop/)</label>
						<label style="display:block;margin-bottom:4px"><input type="checkbox" name="falulah[skin_wc_pages]" value="1" <?php checked( $opts['skin_wc_pages'], 1 ); ?>> توحيد هيدر وفوتر صفحات السلة والدفع وحسابي والسياسات</label>
						<label style="display:block;margin-bottom:4px"><input type="checkbox" name="falulah[sa_checkout_ux]" value="1" <?php checked( $opts['sa_checkout_ux'], 1 ); ?>> تحسين حقول الدفع والعملة العربية للسوق السعودي والخليجي والعربي</label>
						<label style="display:block"><input type="checkbox" name="falulah[show_trust_badges]" value="1" <?php checked( $opts['show_trust_badges'], 1 ); ?>> عرض شارات وسائل الدفع المفعّلة تلقائياً في الفوتر</label>
					</td>
				</tr>
			</table>
			<p class="submit">
				<button type="submit" class="button button-primary button-large" style="background:#031326;border-color:#031326">حفظ الإعدادات</button>
			</p>
		</form>
	</div>
	<script>
	(function(){
		document.querySelectorAll('.falulah-media-pick').forEach(function(btn){
			btn.addEventListener('click', function(){
				if (!window.wp || !window.wp.media) return;
				var frame = window.wp.media({ title: 'اختيار صورة', button: { text: 'اعتماد' }, multiple: false });
				frame.on('select', function(){
					var att = frame.state().get('selection').first().toJSON();
					var inp = document.getElementById(btn.dataset.target);
					var img = document.getElementById(btn.dataset.preview);
					if (inp) inp.value = att.id || 0;
					if (img && att.url) { img.src = att.url; img.style.display = ''; }
				});
				frame.open();
			});
		});
		document.querySelectorAll('.falulah-media-clear').forEach(function(btn){
			btn.addEventListener('click', function(){
				var inp = document.getElementById(btn.dataset.target);
				var img = document.getElementById(btn.dataset.preview);
				if (inp) inp.value = 0;
				if (img) {
					if (btn.dataset.fallback) { img.src = btn.dataset.fallback; img.style.display = ''; }
					else { img.style.display = 'none'; }
				}
			});
		});
	})();
	</script>
	<?php
}
