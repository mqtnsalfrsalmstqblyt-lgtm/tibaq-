<?php
namespace Falulah\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Convert a WooCommerce decimal price string to integer minor units.
 */
function to_minor( $value, ?int $decimals = null ): ?int {
	if ( '' === $value || null === $value ) {
		return null;
	}
	$dec = $decimals ?? ( function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2 );
	$raw = (string) $value;
	if ( ! is_numeric( $raw ) ) {
		return null;
	}
	$formatted = wc_format_decimal( $raw, $dec );
	if ( '' === $formatted || ! is_numeric( $formatted ) ) {
		return null;
	}
	return 0 === $dec
		? (int) round( (float) $formatted )
		: (int) round( (float) $formatted * ( 10 ** $dec ) );
}

/**
 * Clean Falulah branded placeholder SVG URL.
 */
function placeholder_url(): string {
	return esc_url_raw( plugin_dir_url( PLUGIN_FILE ) . 'assets/placeholder.svg' );
}

/**
 * Resolve attachment URL by ordered preferred sizes.
 */
function image_url( int $attachment_id, array $sizes, string $fallback ): string {
	if ( $attachment_id <= 0 ) {
		return $fallback;
	}
	foreach ( $sizes as $size ) {
		$url = wp_get_attachment_image_url( $attachment_id, $size );
		if ( is_string( $url ) && '' !== $url ) {
			return esc_url_raw( $url );
		}
	}
	return $fallback;
}

/**
 * Compute max purchasable units for a product or variation.
 */
function max_units( \WC_Product $product, int $cap = 99 ): int {
	if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return 0;
	}
	if ( $product->is_sold_individually() ) {
		return 1;
	}
	$max = (int) $product->get_max_purchase_quantity();
	if ( $max > 0 ) {
		$cap = min( $cap, $max );
	}
	if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
		$stock = (int) $product->get_stock_quantity() - (int) wc_get_held_stock_quantity( $product );
		$cap   = min( $cap, max( 0, $stock ) );
	}
	return max( 0, min( 99, $cap ) );
}

/**
 * Extract structured abaya/fashion specs only from actual product meta or attributes (never fake specs).
 */
function product_specs( \WC_Product $p ): array {
	$fabric = trim( (string) $p->get_meta( '_falulah_fabric' ) )
		?: trim( (string) $p->get_attribute( 'pa_fabric' ) )
		?: trim( (string) $p->get_attribute( 'القماش' ) );
	$cut = trim( (string) $p->get_meta( '_falulah_cut' ) )
		?: trim( (string) $p->get_attribute( 'pa_fit' ) )
		?: trim( (string) $p->get_attribute( 'القصة' ) );
	$shayla = trim( (string) $p->get_meta( '_falulah_shayla' ) )
		?: trim( (string) $p->get_attribute( 'الطرحة' ) );
	$care = trim( (string) $p->get_meta( '_falulah_care' ) );
	$lead = trim( (string) $p->get_meta( '_falulah_lead_time' ) );

	$specs = [];
	if ( '' !== $fabric ) {
		$specs[] = [ 'label' => 'القماش', 'value' => $fabric ];
	}
	if ( '' !== $cut ) {
		$specs[] = [ 'label' => 'القَصّة', 'value' => $cut ];
	}
	if ( '' !== $shayla ) {
		$specs[] = [ 'label' => 'المرفقات', 'value' => $shayla ];
	}
	if ( '' !== $lead ) {
		$specs[] = [ 'label' => 'التجهيز', 'value' => $lead ];
	}
	return [
		'items' => array_slice( $specs, 0, 4 ),
		'care'  => $care,
	];
}

/**
 * Detect whether a variable product has abaya (50-60) or dress (S-XXL) sizing so the Smart Size Calculator activates accurately.
 */
function detect_size_mode( array $attr_groups ): string {
	foreach ( $attr_groups as $group ) {
		foreach ( $group['options'] as $opt ) {
			$val = strtoupper( trim( (string) ( $opt['label'] ?? $opt['value'] ?? '' ) ) );
			if ( in_array( $val, [ '50', '52', '54', '56', '58', '60' ], true ) ) {
				return 'abaya';
			}
			if ( in_array( $val, [ 'XS', 'S', 'M', 'L', 'XL', 'XXL' ], true ) ) {
				return 'dress';
			}
		}
	}
	return '';
}

/**
 * Serialize a single WC_Product (simple or variable) for the public storefront.
 */
function serialize_product( \WC_Product $p, string $placeholder ): ?array {
	if ( 'publish' !== $p->get_status()
		|| '' !== get_post_field( 'post_password', $p->get_id(), 'raw' )
		|| ! $p->is_visible() ) {
		return null;
	}
	$type = $p->get_type();
	if ( ! in_array( $type, [ 'simple', 'variable' ], true ) ) {
		return null;
	}

	$image_id = (int) $p->get_image_id();
	$thumb    = image_url( $image_id, [ 'medium_large', 'large', 'woocommerce_thumbnail', 'full' ], $placeholder );
	$large    = image_url( $image_id, [ 'large', 'woocommerce_single', 'full' ], $thumb );

	$gallery = [];
	if ( $image_id > 0 ) {
		$gallery[] = [ 'thumb' => $thumb, 'image' => $large ];
	}
	foreach ( array_slice( (array) $p->get_gallery_image_ids(), 0, 5 ) as $gid ) {
		$gid = (int) $gid;
		if ( $gid <= 0 || $gid === $image_id ) {
			continue;
		}
		$g_thumb   = image_url( $gid, [ 'woocommerce_gallery_thumbnail', 'woocommerce_thumbnail', 'medium' ], $placeholder );
		$g_large   = image_url( $gid, [ 'large', 'woocommerce_single', 'full' ], $g_thumb );
		$gallery[] = [ 'thumb' => $g_thumb, 'image' => $g_large ];
	}

	$cat_ids  = $p->get_category_ids();
	$cat_name = 'عبايات';
	$cat_slug = 'all';
	foreach ( (array) $cat_ids as $cid ) {
		$term = get_term( (int) $cid, 'product_cat' );
		if ( $term instanceof \WP_Term && 'uncategorized' !== $term->slug ) {
			$cat_name = $term->name;
			$cat_slug = $term->slug;
			break;
		}
	}

	$desc  = $p->get_short_description() ?: $p->get_description();
	$desc  = trim( wp_strip_all_tags( strip_shortcodes( (string) $desc ) ) );
	$specs = product_specs( $p );

	$base = [
		'id'          => $p->get_id(),
		'type'        => $type,
		'name'        => wp_strip_all_tags( $p->get_name() ),
		'url'         => esc_url_raw( get_permalink( $p->get_id() ) ),
		'category'    => $cat_name,
		'catSlug'     => $cat_slug,
		'description' => $desc,
		'specs'       => $specs['items'],
		'care'        => $specs['care'],
		'thumb'       => $thumb,
		'image'       => $large,
		'gallery'     => $gallery,
		'inStock'     => $p->is_in_stock(),
		'onSale'      => $p->is_on_sale(),
		'sku'         => (string) $p->get_sku(),
	];

	if ( 'simple' === $type ) {
		$display_price = wc_get_price_to_display( $p, [ 'price' => $p->get_price() ] );
		$price         = to_minor( $display_price );
		if ( null === $price ) {
			return null;
		}
		$regular = $price;
		if ( $p->is_on_sale() && '' !== $p->get_regular_price() ) {
			$reg_display = wc_get_price_to_display( $p, [ 'price' => $p->get_regular_price() ] );
			$reg_minor   = to_minor( $reg_display );
			if ( null !== $reg_minor && $reg_minor > $price ) {
				$regular = $reg_minor;
			}
		}
		$max       = max_units( $p );
		$stock_qty = $p->managing_stock() ? max( 0, (int) $p->get_stock_quantity() ) : null;
		$stock_id  = $p->managing_stock() ? (int) $p->get_stock_managed_by_id() : 0;
		return $base + [
			'price'      => $price,
			'regular'    => $regular,
			'maxPrice'   => $price,
			'max'        => $max,
			'stockQty'   => $stock_qty,
			'stockId'    => $stock_id,
			'sizeMode'   => '',
			'attributes' => [],
			'variations' => [],
		];
	}

	/** @var \WC_Product_Variable $p */
	$variations = [];
	$min_price  = null;
	$max_price  = null;
	$min_reg    = null;
	$any_stock  = false;

	foreach ( $p->get_children() as $child_id ) {
		$var = wc_get_product( $child_id );
		if ( ! $var instanceof \WC_Product_Variation || 'publish' !== $var->get_status() || ! $var->is_purchasable() ) {
			continue;
		}
		$vp = to_minor( wc_get_price_to_display( $var, [ 'price' => $var->get_price() ] ) );
		if ( null === $vp ) {
			continue;
		}
		$vr = $vp;
		if ( $var->is_on_sale() && '' !== $var->get_regular_price() ) {
			$vreg = to_minor( wc_get_price_to_display( $var, [ 'price' => $var->get_regular_price() ] ) );
			if ( null !== $vreg && $vreg > $vp ) {
				$vr = $vreg;
			}
		}
		$vmax      = max_units( $var );
		$any_stock = $any_stock || ( $vmax > 0 );
		if ( null === $min_price || $vp < $min_price ) {
			$min_price = $vp;
			$min_reg   = $vr;
		}
		if ( null === $max_price || $vp > $max_price ) {
			$max_price = $vp;
		}

		$v_img_id = (int) $var->get_image_id();
		$v_image  = $v_img_id > 0 ? image_url( $v_img_id, [ 'large', 'woocommerce_single', 'full' ], $large ) : $large;
		$attrs    = [];
		foreach ( $var->get_attributes() as $attr_key => $attr_val ) {
			$attrs[ 'attribute_' . sanitize_title( $attr_key ) ] = (string) $attr_val;
		}

		$variations[] = [
			'id'         => $var->get_id(),
			'price'      => $vp,
			'regular'    => $vr,
			'max'        => $vmax,
			'inStock'    => $vmax > 0,
			'stockQty'   => $var->managing_stock() ? max( 0, (int) $var->get_stock_quantity() ) : null,
			'stockId'    => $var->managing_stock() ? (int) $var->get_stock_managed_by_id() : 0,
			'image'      => $v_image,
			'attributes' => $attrs,
		];
	}

	if ( empty( $variations ) || null === $min_price ) {
		return null;
	}

	$attr_groups = [];
	foreach ( $p->get_variation_attributes() as $attr_name => $options ) {
		$key     = 'attribute_' . sanitize_title( $attr_name );
		$label   = wc_attribute_label( $attr_name, $p );
		$choices = [];
		foreach ( (array) $options as $opt ) {
			$opt_label = (string) $opt;
			if ( taxonomy_exists( $attr_name ) ) {
				$t = get_term_by( 'slug', $opt, $attr_name );
				if ( $t instanceof \WP_Term ) {
					$opt_label = $t->name;
				}
			}
			$choices[] = [ 'value' => (string) $opt, 'label' => $opt_label ];
		}
		$attr_groups[] = [
			'key'     => $key,
			'label'   => $label,
			'options' => $choices,
		];
	}

	return $base + [
		'inStock'    => $any_stock,
		'price'      => $min_price,
		'regular'    => $min_reg ?? $min_price,
		'maxPrice'   => $max_price ?? $min_price,
		'max'        => $any_stock ? 99 : 0,
		'stockQty'   => null,
		'stockId'    => $p->managing_stock() ? (int) $p->get_stock_managed_by_id() : 0,
		'sizeMode'   => detect_size_mode( $attr_groups ),
		'attributes' => $attr_groups,
		'variations' => $variations,
	];
}

/**
 * Fetch and serialize a single public product by ID (supports #piece-ID deep links on paginated catalogs).
 */
function fetch_single_product( int $id ): ?array {
	if ( $id <= 0 || ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	$p = wc_get_product( $id );
	if ( $p instanceof \WC_Product_Variation ) {
		$p = wc_get_product( $p->get_parent_id() );
	}
	if ( ! $p instanceof \WC_Product ) {
		return null;
	}
	return serialize_product( $p, placeholder_url() );
}

/**
 * Query storefront catalog with pagination, category filter, search, and sort.
 */
function query_catalog( array $args = [] ): array {
	$opts        = get_settings();
	$page        = max( 1, (int) ( $args['page'] ?? 1 ) );
	$per_page    = max( 1, min( 60, (int) ( $args['per_page'] ?? $opts['per_page'] ) ) );
	$category    = sanitize_title( (string) ( $args['category'] ?? '' ) );
	$search      = sanitize_text_field( (string) ( $args['search'] ?? '' ) );
	$sort        = sanitize_key( (string) ( $args['sort'] ?? 'curated' ) );
	$placeholder = placeholder_url();

	$query_args = [
		'status'     => 'publish',
		'type'       => [ 'simple', 'variable' ],
		'visibility' => 'catalog',
		'limit'      => $per_page,
		'page'       => $page,
		'paginate'   => true,
	];

	if ( '' !== $category && 'all' !== $category ) {
		$query_args['category'] = [ $category ];
	}
	if ( '' !== $search ) {
		$query_args['s'] = $search;
	}

	switch ( $sort ) {
		case 'newest':
			$query_args['orderby'] = 'date';
			$query_args['order']   = 'DESC';
			break;
		case 'asc':
			$query_args['orderby']  = 'meta_value_num';
			$query_args['meta_key'] = '_price';
			$query_args['order']    = 'ASC';
			break;
		case 'desc':
			$query_args['orderby']  = 'meta_value_num';
			$query_args['meta_key'] = '_price';
			$query_args['order']    = 'DESC';
			break;
		case 'sale':
			$sale_ids = wc_get_product_ids_on_sale();
			if ( empty( $sale_ids ) ) {
				return [ 'products' => [], 'total' => 0, 'page' => $page, 'pages' => 0 ];
			}
			$query_args['include'] = $sale_ids;
			$query_args['orderby'] = 'menu_order title';
			$query_args['order']   = 'ASC';
			break;
		default:
			$query_args['orderby'] = [ 'menu_order' => 'ASC', 'date' => 'DESC' ];
			break;
	}

	$results  = wc_get_products( $query_args );
	$products = [];
	foreach ( (array) ( $results->products ?? [] ) as $p ) {
		if ( ! $p instanceof \WC_Product ) {
			continue;
		}
		$row = serialize_product( $p, $placeholder );
		if ( $row ) {
			$products[] = $row;
		}
	}

	return [
		'products' => $products,
		'total'    => (int) ( $results->total ?? count( $products ) ),
		'page'     => $page,
		'pages'    => (int) ( $results->max_num_pages ?? 1 ),
	];
}

/**
 * List non-empty product categories for the category rail.
 */
function catalog_categories(): array {
	$terms = get_terms( [
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'orderby'    => 'menu_order',
		'order'      => 'ASC',
	] );
	if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
		return [];
	}
	$list = [];
	foreach ( $terms as $term ) {
		if ( 'uncategorized' === $term->slug ) {
			continue;
		}
		$list[] = [
			'slug'  => $term->slug,
			'name'  => $term->name,
			'count' => (int) $term->count,
		];
	}
	return $list;
}
