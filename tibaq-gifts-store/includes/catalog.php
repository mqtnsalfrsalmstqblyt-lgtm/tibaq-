<?php
namespace Tibaq\GiftsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Top-level WooCommerce product categories with visible products.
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
 * Compute badge text & type (out-of-stock or accurate discount % for simple & variable products).
 */
function product_badge_info( \WC_Product $product ): array {
	if ( ! $product->is_in_stock() ) {
		return [
			'text' => 'نفدت الكمية',
			'type' => 'soldout',
		];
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
		return [
			'text' => $pct > 0 ? ( 'خصم ' . $pct . '%' ) : 'عرض',
			'type' => 'deal',
		];
	}
	return [
		'text' => '',
		'type' => '',
	];
}

/**
 * Serialize a WooCommerce product (Simple or Variable) for the Tibaq Storefront JS engine.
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
	$specs   = product_game_specs( $product );
	$is_var  = $product->is_type( 'variable' );
	$price   = (float) $product->get_price();
	$reg     = (float) $product->get_regular_price();
	$min_p   = $price;
	$max_p   = $price;
	$stock   = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
	$stockid = method_exists( $product, 'get_stock_managed_by_id' ) ? (int) $product->get_stock_managed_by_id() : $id;

	$variations = [];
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
					$choices[] = [
						'value' => (string) $opt,
						'label' => $label,
					];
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
					'regularPrice' => (float) $v->get_regular_price(),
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
		'id'           => $id,
		'stockId'      => $stockid,
		'name'         => $product->get_name(),
		'url'          => $product->get_permalink(),
		'type'         => $product->get_type(),
		'isVariable'   => $is_var,
		'isFastAdd'    => ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ),
		'inStock'      => $product->is_in_stock(),
		'stockQty'     => $stock,
		'backorders'   => $product->backorders_allowed(),
		'onSale'       => $product->is_on_sale(),
		'price'        => $price,
		'minPrice'     => $min_p,
		'maxPrice'     => $max_p,
		'regularPrice' => $reg,
		'priceHtml'    => wp_kses_post( $product->get_price_html() ),
		'badgeText'    => $badge['text'],
		'badgeType'    => $badge['type'],
		'image'        => $thumb,
		'imageLarge'   => $large,
		'catIds'       => $cat_ids,
		'catName'      => $cat_names[0] ?? '',
		'menuOrder'    => (int) $product->get_menu_order(),
		'specs'        => $specs,
		'specsHtml'    => render_game_specs_html( $product, false ),
	];

	if ( $full ) {
		$gallery = [ $large ];
		foreach ( (array) $product->get_gallery_image_ids() as $gid ) {
			$gurl = wp_get_attachment_image_url( (int) $gid, 'large' );
			if ( is_string( $gurl ) && '' !== $gurl ) {
				$gallery[] = $gurl;
			}
		}
		$data['gallery']     = array_values( array_unique( $gallery ) );
		$data['shortDesc']   = wp_kses_post( wpautop( $product->get_short_description() ) );
		$data['specsFull']   = render_game_specs_html( $product, true );
		$data['attributes']  = $attr_groups;
		$data['variations']  = $variations;
	}

	return $data;
}

/**
 * Fetch all visible catalog products cleanly (zero duplicate rows for variable products, supports instant client-side + URL-synced filtering).
 */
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
 * Import the 6 joyful TIBAQ Gifts & Games demo products (idempotent by SKU; includes simple, discounted, out-of-stock, and variable gift edition).
 */
function import_demo_catalog(): array {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return [ 'created' => 0, 'skipped' => 0, 'error' => 'يرجى تفعيل WooCommerce أولاً.' ];
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$cat_defs = [
		'board' => [ 'name' => 'ألعاب لوحية', 'slug' => 'tq-board' ],
		'cards' => [ 'name' => 'ألعاب ورقية', 'slug' => 'tq-cards' ],
		'gifts' => [ 'name' => 'هدايا', 'slug' => 'tq-gifts' ],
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
			'sku'      => 'TQ2030-1',
			'name'     => 'بطاقات الألوان',
			'cat'      => 'cards',
			'type'     => 'simple',
			'price'    => '60',
			'sale'     => '48',
			'stock'    => 14,
			'img'      => 'item-0.webp',
			'desc'     => 'اسحب بطاقة وطابق لونها بسرعة وذكاء. لعبة حماسية للجلسات القصيرة بين الأصدقاء والعائلة.',
			'specs'    => [ 'min' => 2, 'max' => 6, 'age' => 7, 'minutes' => 15 ],
		],
		[
			'sku'      => 'TQ2030-2',
			'name'     => 'هدية صغيرة',
			'cat'      => 'gifts',
			'type'     => 'variable',
			'price'    => '75',
			'sale'     => '',
			'stock'    => 8,
			'img'      => 'item-1.webp',
			'desc'     => 'علبة هدية أنيقة جاهزة للإهداء مع بطاقة مخصّصة. اختر لون الشريط وأضف كلماتك عند الطلب.',
			'specs'    => [],
			'attr'     => 'لون الشريط',
			'options'  => [
				[ 'val' => 'أحمر مخملي', 'price' => '75' ],
				[ 'val' => 'ذهبي دافئ', 'price' => '85' ],
				[ 'val' => 'كحلي كلاسيكي', 'price' => '75' ],
			],
		],
		[
			'sku'      => 'TQ2030-3',
			'name'     => 'مسار الفريق',
			'cat'      => 'board',
			'type'     => 'simple',
			'price'    => '145',
			'sale'     => '',
			'stock'    => 10,
			'img'      => 'item-2.webp',
			'desc'     => 'لوح خشبي فاخر يدعو فريقك للتخطيط وتحريك الكرات بذكاء عبر المسارات للوصول إلى خط النهاية.',
			'specs'    => [ 'min' => 2, 'max' => 4, 'age' => 8, 'minutes' => 30 ],
		],
		[
			'sku'      => 'TQ2030-4',
			'name'     => 'سباق القطع',
			'cat'      => 'board',
			'type'     => 'simple',
			'price'    => '115',
			'sale'     => '',
			'stock'    => 12,
			'img'      => 'item-3.webp',
			'desc'     => 'اختر لونك وارمِ النرد وانطلق في سباق ممتع على اللوحة الخشبية لسهرات العائلة والأصدقاء.',
			'specs'    => [ 'min' => 2, 'max' => 4, 'age' => 6, 'minutes' => 20 ],
		],
		[
			'sku'      => 'TQ2030-5',
			'name'     => 'المدينة',
			'cat'      => 'board',
			'type'     => 'simple',
			'price'    => '89',
			'sale'     => '',
			'stock'    => 7,
			'img'      => 'item-4.webp',
			'desc'     => 'رتّب القطع الخشبية الملونة وابتكر مدينة جديدة في كل جولة — لعبة تخطيط وإبداع تناسب الصغار والكبار.',
			'specs'    => [ 'min' => 1, 'max' => 4, 'age' => 5, 'minutes' => 25 ],
		],
		[
			'sku'      => 'TQ2030-6',
			'name'     => 'لغز الكلمة',
			'cat'      => 'cards',
			'type'     => 'simple',
			'price'    => '95',
			'sale'     => '',
			'stock'    => 0,
			'img'      => 'item-5.webp',
			'desc'     => 'مجموعة بطاقات ألغاز شيّقة؛ أعطِ تلميحاً ذكياً لفريقك ليكتشف الكلمة السرية قبل انتهاء الوقت.',
			'specs'    => [ 'min' => 3, 'max' => 10, 'age' => 10, 'minutes' => 15 ],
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
			$product->set_short_description( $it['desc'] );
			$product->set_menu_order( $idx );
			$product->set_manage_stock( true );
			$product->set_stock_quantity( (int) $it['stock'] );
			$product->set_stock_status( $it['stock'] > 0 ? 'instock' : 'outofstock' );
			if ( $img_id > 0 ) {
				$product->set_image_id( $img_id );
			}

			$attr = new \WC_Product_Attribute();
			$attr->set_name( $it['attr'] );
			$attr->set_options( array_column( $it['options'], 'val' ) );
			$attr->set_visible( true );
			$attr->set_variation( true );
			$product->set_attributes( [ $attr ] );
			$parent_id = $product->save();

			$attr_key = sanitize_title( $it['attr'] );
			foreach ( $it['options'] as $v_idx => $opt ) {
				$var = new \WC_Product_Variation();
				$var->set_parent_id( $parent_id );
				$var->set_attributes( [ $attr_key => $opt['val'] ] );
				$var->set_regular_price( $opt['price'] );
				$var->set_manage_stock( false ); // Shares parent's stock pool cleanly (`stockId` enforcement!).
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
			$product->set_short_description( $it['desc'] );
			$product->set_regular_price( $it['price'] );
			if ( '' !== $it['sale'] ) {
				$product->set_sale_price( $it['sale'] );
			}
			$product->set_manage_stock( true );
			$product->set_stock_quantity( (int) $it['stock'] );
			$product->set_stock_status( $it['stock'] > 0 ? 'instock' : 'outofstock' );
			$product->set_menu_order( $idx );
			if ( $img_id > 0 ) {
				$product->set_image_id( $img_id );
			}
			foreach ( $it['specs'] as $sk => $sv ) {
				$product->update_meta_data( '_tq_' . $sk, (int) $sv );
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
