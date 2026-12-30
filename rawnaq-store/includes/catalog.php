<?php
namespace Rawnaq\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Product jewelry metadata fields in WooCommerce Product Editor (General tab).
 */
add_action( 'woocommerce_product_options_general_product_data', static function (): void {
	echo '<div class="options_group"><p style="padding:0 12px"><strong>رونق · تفاصيل القطعة والعناية</strong></p>';
	woocommerce_wp_text_input(
		[
			'id'          => '_rawnaq_material',
			'label'       => 'الخامة والطلاء',
			'placeholder' => 'ستانلس ستيل بطلاء ذهب عيار 18 • لؤلؤ طبيعي',
		]
	);
	woocommerce_wp_text_input(
		[
			'id'          => '_rawnaq_care',
			'label'       => 'إرشادات العناية',
			'placeholder' => 'مقاومة للتأكسد؛ يُحفظ داخل العلبة المخملية',
		]
	);
	echo '</div>';
} );

add_action( 'woocommerce_admin_process_product_object', static function ( $product ): void {
	if ( ! $product instanceof \WC_Product || ! current_user_can( 'edit_post', $product->get_id() ) ) {
		return;
	}
	foreach ( [ '_rawnaq_material', '_rawnaq_care' ] as $meta_key ) {
		if ( isset( $_POST[ $meta_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by WC product save
			$val = sanitize_text_field( wp_unslash( (string) $_POST[ $meta_key ] ) );
			if ( '' !== $val ) {
				$product->update_meta_data( $meta_key, $val );
			} else {
				$product->delete_meta_data( $meta_key );
			}
		}
	}
} );

/**
 * Top-level product categories.
 */
function catalog_categories(): array {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return [];
	}
	$terms = get_terms(
		[
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'parent'     => 0,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
		]
	);
	if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
		return [];
	}
	$list = [];
	foreach ( $terms as $term ) {
		if ( 'uncategorized' === $term->slug ) {
			continue;
		}
		$list[] = [
			'id'    => (int) $term->term_id,
			'slug'  => (string) $term->slug,
			'name'  => (string) $term->name,
			'count' => (int) $term->count,
		];
	}
	return $list;
}

/**
 * Detect whether a product is a ring (word-boundary safe Arabic regex so "إكسسوارات" never matches "سوار").
 */
function is_ring_product( \WC_Product $product ): bool {
	$text = $product->get_name() . ' ' . $product->get_slug();
	return (bool) preg_match( '/(?:^|\s|[-_])(خاتم|خواتم|دبلة|دبل|ring)(?:$|\s|[-_])/iu', $text );
}

/**
 * Compute badge text & type (out-of-stock or exact discount % for simple & variable products).
 */
function product_badge_info( \WC_Product $product ): array {
	if ( ! $product->is_in_stock() ) {
		return [ 'text' => 'نفدت الكمية', 'type' => 'soldout' ];
	}
	if ( $product->is_on_sale() ) {
		$pct = 0;
		if ( $product->is_type( 'simple' ) ) {
			$reg  = (float) $product->get_regular_price();
			$sale = (float) $product->get_price();
			if ( $reg > 0 && $sale < $reg ) {
				$pct = (int) floor( 100 * ( 1 - ( $sale / $reg ) ) + 0.00001 );
			}
		} elseif ( $product->is_type( 'variable' ) ) {
			/** @var \WC_Product_Variable $product */
			$prices = $product->get_variation_prices( true );
			foreach ( $prices['regular_price'] ?? [] as $vid => $r ) {
				$reg  = (float) $r;
				$sale = (float) ( $prices['sale_price'][ $vid ] ?? $reg );
				if ( $reg > 0 && $sale > 0 && $sale < $reg ) {
					$pct = max( $pct, (int) floor( 100 * ( 1 - ( $sale / $reg ) ) + 0.00001 ) );
				}
			}
		}
		return [ 'text' => $pct > 0 ? ( 'خصم ' . $pct . '%' ) : 'عرض خاص', 'type' => 'deal' ];
	}
	return [ 'text' => '', 'type' => '' ];
}

/**
 * Serialize WooCommerce product cleanly for the Rawnaq storefront engine.
 */
function serialize_product( \WC_Product $product, bool $full = false ): array {
	$id     = (int) $product->get_id();
	$img_id = (int) $product->get_image_id();
	$thumb  = $img_id ? (string) wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' ) : '';
	$large  = $img_id ? (string) wp_get_attachment_image_url( $img_id, 'large' ) : $thumb;
	if ( '' === $thumb ) {
		$thumb = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'woocommerce_thumbnail' ) : '';
		$large = $thumb;
	}

	$cat_ids   = array_map( 'intval', (array) $product->get_category_ids() );
	$cat_names = [];
	foreach ( $cat_ids as $cid ) {
		$term = get_term( $cid, 'product_cat' );
		if ( $term && ! is_wp_error( $term ) ) {
			$cat_names[] = $term->name;
		}
	}

	$badge   = product_badge_info( $product );
	$is_var  = $product->is_type( 'variable' );
	$price   = (float) $product->get_price();
	$min_p   = $price;
	$max_p   = $price;
	$stock   = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
	$stockid = method_exists( $product, 'get_stock_managed_by_id' ) ? (int) $product->get_stock_managed_by_id() : $id;

	$variations  = [];
	$attr_groups = [];

	if ( $is_var ) {
		/** @var \WC_Product_Variable $product */
		$vp    = $product->get_variation_prices( true );
		$vals  = array_map( 'floatval', array_values( $vp['price'] ?? [] ) );
		$min_p = $vals ? min( $vals ) : $price;
		$max_p = $vals ? max( $vals ) : $price;
		$price = $min_p;

		if ( $full ) {
			foreach ( $product->get_variation_attributes() as $attr_name => $options ) {
				$tax_key = 'attribute_' . sanitize_title( $attr_name );
				$choices = [];
				foreach ( (array) $options as $opt ) {
					$label = (string) $opt;
					if ( taxonomy_exists( $attr_name ) ) {
						$term = get_term_by( 'slug', $opt, $attr_name );
						if ( $term && ! is_wp_error( $term ) ) {
							$label = $term->name;
						}
					}
					$choices[] = [ 'value' => (string) $opt, 'label' => $label ];
				}
				$attr_groups[] = [
					'key'     => $tax_key,
					'label'   => wc_attribute_label( $attr_name, $product ),
					'options' => $choices,
				];
			}

			foreach ( $product->get_children() as $vid ) {
				$v = wc_get_product( $vid );
				if ( ! $v instanceof \WC_Product_Variation || ! $v->is_purchasable() ) {
					continue;
				}
				$v_attrs = [];
				foreach ( $v->get_variation_attributes() as $ak => $av ) {
					$v_attrs[ $ak ] = (string) $av;
				}
				$v_stock_id = method_exists( $v, 'get_stock_managed_by_id' ) ? (int) $v->get_stock_managed_by_id() : (int) $v->get_id();
				$v_stock    = $v->managing_stock() ? (int) $v->get_stock_quantity() : ( $product->managing_stock() ? (int) $product->get_stock_quantity() : null );
				$v_img_id   = (int) $v->get_image_id();
				$variations[] = [
					'id'           => (int) $v->get_id(),
					'stockId'      => $v_stock_id,
					'attributes'   => $v_attrs,
					'price'        => (float) $v->get_price(),
					'priceHtml'    => wp_kses_post( $v->get_price_html() ),
					'inStock'      => $v->is_in_stock(),
					'stockQty'     => $v_stock,
					'backorders'   => $v->backorders_allowed(),
					'image'        => $v_img_id ? (string) wp_get_attachment_image_url( $v_img_id, 'large' ) : $large,
				];
			}
		}
	}

	$data = [
		'id'         => $id,
		'stockId'    => $stockid,
		'name'       => $product->get_name(),
		'url'        => $product->get_permalink(),
		'isVariable' => $is_var,
		'isRing'     => is_ring_product( $product ),
		'isFastAdd'  => ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ),
		'inStock'    => $product->is_in_stock(),
		'stockQty'   => $stock,
		'onSale'     => $product->is_on_sale(),
		'price'      => $price,
		'minPrice'   => $min_p,
		'maxPrice'   => $max_p,
		'priceHtml'  => wp_kses_post( $product->get_price_html() ),
		'badgeText'  => $badge['text'],
		'badgeType'  => $badge['type'],
		'image'      => $thumb,
		'imageLarge' => $large,
		'catIds'     => $cat_ids,
		'catName'    => $cat_names[0] ?? '',
		'menuOrder'  => (int) $product->get_menu_order(),
		'material'   => (string) $product->get_meta( '_rawnaq_material' ),
		'care'       => (string) $product->get_meta( '_rawnaq_care' ),
	];

	if ( $full ) {
		$data['shortDesc']  = wp_kses_post( wpautop( $product->get_short_description() ) );
		$data['attributes'] = $attr_groups;
		$data['variations'] = $variations;
	}

	return $data;
}

function catalog_products( int $limit = 120 ): array {
	if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_products' ) ) {
		return [];
	}
	$args = [
		'status'     => 'publish',
		'visibility' => 'catalog',
		'limit'      => $limit,
		'orderby'    => 'menu_order title',
		'order'      => 'ASC',
	];
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$args['stock_status'] = 'instock';
	}
	$products = wc_get_products( $args );
	$out      = [];
	foreach ( $products as $p ) {
		if ( ! $p instanceof \WC_Product || ! $p->is_visible() || post_password_required( $p->get_id() ) ) {
			continue;
		}
		$out[] = serialize_product( $p, false );
	}
	return $out;
}

/**
 * Import the 8 authentic Rawnaq jewelry & accessories demo products (idempotent by SKU; includes real Variable Ring Sizes 5–9 with shared stock!).
 */
function import_demo_catalog(): array {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return [ 'created' => 0, 'skipped' => 0, 'error' => 'يرجى تفعيل WooCommerce أولاً.' ];
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$cat_defs = [
		'earrings'        => [ 'name' => 'أقراط', 'slug' => 'rn-earrings' ],
		'necklaces'       => [ 'name' => 'سلاسل وعقود', 'slug' => 'rn-necklaces' ],
		'bracelets-rings' => [ 'name' => 'أساور وخواتم', 'slug' => 'rn-bracelets-rings' ],
		'gift-sets'       => [ 'name' => 'أطقم إهداء', 'slug' => 'rn-gift-sets' ],
	];
	$cat_ids = [];
	foreach ( $cat_defs as $k => $cd ) {
		$term = term_exists( $cd['name'], 'product_cat' );
		if ( ! $term ) {
			$term = wp_insert_term( $cd['name'], 'product_cat', [ 'slug' => $cd['slug'] ] );
		}
		if ( is_wp_error( $term ) ) {
			return [ 'created' => 0, 'skipped' => 0, 'error' => $term->get_error_message() ];
		}
		$cat_ids[ $k ] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
	}

	$items = [
		[
			'sku'      => 'RN-EAR-01',
			'name'     => 'أقراط لؤلؤة الفجر الذهبية',
			'cat'      => 'earrings',
			'type'     => 'simple',
			'price'    => '145',
			'sale'     => '',
			'stock'    => 12,
			'img'      => 'p1-pearl-hoops.webp',
			'short'    => 'أقراط حلقية منحوتة بطلاء ذهب عيار 18 تتدلّى منها حبات لؤلؤ طبيعي ناعم لإطلالة أنثوية راقية.',
			'material' => 'ستانلس ستيل بطلاء ذهب 18 قيراط • لؤلؤ طبيعي ناعم',
			'care'     => 'مقاومة للتأكسد؛ يُفضّل تجنّب رش العطور مباشرة وحفظها في العلبة المخملية.',
		],
		[
			'sku'      => 'RN-EAR-02',
			'name'     => 'أقراط قطرات النعناع الكريستالية',
			'cat'      => 'earrings',
			'type'     => 'simple',
			'price'    => '165',
			'sale'     => '135',
			'stock'    => 10,
			'img'      => 'p2-mint-drops.webp',
			'short'    => 'أقراط متدلية رقيقة بحجر كريستال بلون المنت جرين المنعش وإطار ذهبي ناعم يلتقط الضوء ببريق ساحر.',
			'material' => 'طلاء ذهب 18 قيراط • كريستال زركون بلون المنت',
			'care'     => 'يُمسح بقطعة قماش ناعمة بعد الاستخدام للحفاظ على بريق الكريستال.',
		],
		[
			'sku'      => 'RN-NCK-01',
			'name'     => 'سلسلة طبقات رونق الذهبية',
			'cat'      => 'necklaces',
			'type'     => 'simple',
			'price'    => '195',
			'sale'     => '',
			'stock'    => 14,
			'img'      => 'p3-layered-chain.webp',
			'short'    => 'سلسلة بطبقتين متناسقتين بطلاء ذهب عيار 18 مع تعليقة دائرية ملساء تمنحكِ أناقة عصرية متكاملة.',
			'material' => 'ستانلس ستيل مقاوم للصدأ • طلاء ذهب عيار 18 (طبقتان)',
			'care'     => 'مقاومة للماء والتأكسد؛ تُحفظ مفرودة داخل العلبة لتجنّب التشابك.',
		],
		[
			'sku'      => 'RN-NCK-02',
			'name'     => 'عقد الزمرد الناعم',
			'cat'      => 'necklaces',
			'type'     => 'simple',
			'price'    => '220',
			'sale'     => '185',
			'stock'    => 9,
			'img'      => 'p4-emerald-pendant.webp',
			'short'    => 'عقد ذهبي رقيق يتوسطه حجر زمردي فاتح بقطع مستطيل أنيق يضفي لمسة فخامة هادئة على العنق.',
			'material' => 'طلاء ذهب 18 قيراط • حجر كريستال بقطع زمردي',
			'care'     => 'يُحفظ بعيداً عن المواد الكيميائية ويُمسح بقطعة قماش قطنية ناعمة.',
		],
		[
			'sku'      => 'RN-BRC-01',
			'name'     => 'سوار اللمسة الانسيابية',
			'cat'      => 'bracelets-rings',
			'type'     => 'simple',
			'price'    => '155',
			'sale'     => '',
			'stock'    => 11,
			'img'      => 'p5-slim-bangle.webp',
			'short'    => 'سوار مفتوح بتصميم انسيابي مصقول بطلاء ذهب عيار 18 وأطراف مرصّعة بفصوص زركون لامعة.',
			'material' => 'ستانلس ستيل بطلاء ذهب 18 قيراط • فصوص زركون لامعة',
			'care'     => 'مقاوم للتأكسد؛ يُحفظ داخل العلبة المخملية للحفاظ على نعومة السطح.',
		],
		[
			'sku'      => 'RN-RNG-01',
			'name'     => 'خاتم البريق المرصّع',
			'cat'      => 'bracelets-rings',
			'type'     => 'variable',
			'price'    => '125',
			'sale'     => '',
			'stock'    => 8,
			'img'      => 'p6-signet-ring.webp',
			'short'    => 'خاتم ناعم بحلقة ذهبية رفيعة وحجر كريستال سوليتير بقطع كمثري يمنح اليد إشراقة ناعمة (متوفر بمقاسات 5–9).',
			'material' => 'فضة إسترليني بطلاء ذهب 18 قيراط • حجر زركون سوليتير',
			'care'     => 'يُنزع عند استخدام المنظفات المنزلية للحفاظ على لمعان الفص والطلاء.',
			'attr'     => 'مقاس الخاتم',
			'options'  => [ '5', '6', '7', '8', '9' ],
		],
		[
			'sku'      => 'RN-SET-01',
			'name'     => 'طقم رونق الثلاثي للإهداء',
			'cat'      => 'gift-sets',
			'type'     => 'simple',
			'price'    => '340',
			'sale'     => '289',
			'stock'    => 7,
			'img'      => 'p7-royal-set.webp',
			'short'    => 'طقم متكامل من 3 قطع متناغمة (سلسلة، أقراط حلقية، وسوار) داخل علبة مخملية عاجية بشريط منت أنيق.',
			'material' => 'طقم 3 قطع مطلي ذهب 18 قيراط • علبة إهداء مخملية عاجية',
			'care'     => 'تُحفظ كل قطعة في مكانها المخصص داخل العلبة المخملية.',
		],
		[
			'sku'      => 'RN-SET-02',
			'name'     => 'صندوق إهداء اللؤلؤ والذهب',
			'cat'      => 'gift-sets',
			'type'     => 'simple',
			'price'    => '390',
			'sale'     => '329',
			'stock'    => 6,
			'img'      => 'p8-velvet-box.webp',
			'short'    => 'صندوق مخملي بلون الفوشيا الملكي يضم عقد لؤلؤ كلاسيكي وأقراط لؤلؤ وخاتم ذهبي بلمسة فاخرة.',
			'material' => 'طقم لؤلؤ طبيعي وذهب 18 قيراط • صندوق مخملي فوشيا فاخر',
			'care'     => 'يُمسح اللؤلؤ بقطعة قماش ناعمة جافة ويُحفظ داخل الصندوق المخملي.',
		],
	];

	$created = 0;
	$skipped = 0;

	foreach ( $items as $idx => $it ) {
		if ( wc_get_product_id_by_sku( $it['sku'] ) ) {
			$skipped++;
			continue;
		}

		$src_img = PLUGIN_DIR . '/assets/demo/' . $it['img'];
		$img_id  = 0;
		if ( file_exists( $src_img ) ) {
			$tmp = wp_tempnam( $it['sku'] );
			if ( $tmp && copy( $src_img, $tmp ) ) {
				$sideload = media_handle_sideload(
					[
						'name'     => strtolower( $it['sku'] ) . '.webp',
						'tmp_name' => $tmp,
					],
					0,
					$it['name']
				);
				if ( is_wp_error( $sideload ) ) {
					wp_delete_file( $tmp );
				} else {
					$img_id = (int) $sideload;
					update_post_meta( $img_id, '_wp_attachment_image_alt', $it['name'] );
				}
			}
		}

		if ( 'variable' === $it['type'] ) {
			$product = new \WC_Product_Variable();
			$product->set_sku( $it['sku'] );
			$product->set_name( $it['name'] );
			$product->set_status( 'publish' );
			$product->set_category_ids( [ $cat_ids[ $it['cat'] ] ] );
			$product->set_short_description( $it['short'] );
			$product->set_menu_order( $idx );
			$product->set_manage_stock( true );
			$product->set_stock_quantity( (int) $it['stock'] );
			$product->set_stock_status( $it['stock'] > 0 ? 'instock' : 'outofstock' );
			$product->update_meta_data( '_rawnaq_material', $it['material'] );
			$product->update_meta_data( '_rawnaq_care', $it['care'] );
			if ( $img_id > 0 ) {
				$product->set_image_id( $img_id );
			}

			$attr = new \WC_Product_Attribute();
			$attr->set_name( $it['attr'] );
			$attr->set_options( $it['options'] );
			$attr->set_visible( true );
			$attr->set_variation( true );
			$product->set_attributes( [ $attr ] );
			$parent_id = $product->save();

			$attr_key = sanitize_title( $it['attr'] );
			foreach ( $it['options'] as $v_idx => $size_val ) {
				$var = new \WC_Product_Variation();
				$var->set_parent_id( $parent_id );
				$var->set_attributes( [ $attr_key => $size_val ] );
				$var->set_regular_price( $it['price'] );
				$var->set_manage_stock( false ); // Shares parent's stock pool (`stockId` enforcement)
				$var->set_stock_status( 'instock' );
				$var->set_menu_order( $v_idx );
				$var->save();
			}
			\WC_Product_Variable::sync( $parent_id );
		} else {
			$product = new \WC_Product_Simple();
			$product->set_sku( $it['sku'] );
			$product->set_name( $it['name'] );
			$product->set_status( 'publish' );
			$product->set_category_ids( [ $cat_ids[ $it['cat'] ] ] );
			$product->set_short_description( $it['short'] );
			$product->set_regular_price( $it['price'] );
			if ( '' !== $it['sale'] ) {
				$product->set_sale_price( $it['sale'] );
			}
			$product->set_manage_stock( true );
			$product->set_stock_quantity( (int) $it['stock'] );
			$product->set_stock_status( $it['stock'] > 0 ? 'instock' : 'outofstock' );
			$product->set_menu_order( $idx );
			$product->update_meta_data( '_rawnaq_material', $it['material'] );
			$product->update_meta_data( '_rawnaq_care', $it['care'] );
			if ( $img_id > 0 ) {
				$product->set_image_id( $img_id );
			}
			$product->save();
		}

		$created++;
	}

	return [
		'created' => $created,
		'skipped' => $skipped,
		'error'   => '',
	];
}
