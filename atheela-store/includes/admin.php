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
 * Infer the most fitting jewelry studio motif from a product's name first, then categories.
 * Word-boundary safe so Arabic "إكسسوارات" never falsely matches "سوار".
 */
function detect_jewelry_motif( \WC_Product $p ): string {
	$match = static function ( string $text ): ?string {
		$s = mb_strtolower( trim( $text ), 'UTF-8' );
		if ( '' === $s ) {
			return null;
		}
		if ( preg_match( '/خاتم|خواتم|دبلة|دبل|ring/u', $s ) ) {
			return 'ring';
		}
		if ( preg_match( '/أقراط|اقراط|حلق|قرط|earring/u', $s ) ) {
			return 'earrings';
		}
		if ( preg_match( '/بروش|دبوس|نجمة|brooch|pin/u', $s ) ) {
			return 'brooch';
		}
		if ( preg_match( '/هدية|هدايا|طقم|بوكس|علبة|gift|set/u', $s ) ) {
			return 'gift';
		}
		if ( preg_match( '/(?:^|[\s\-،\/])(?:ال)?(?:سوار|أساور|اساور|بنجرة)|bracelet|bangle/u', $s ) ) {
			return 'bracelet';
		}
		if ( preg_match( '/سلسال|سلاسل|عقد|عقود|قلادة|قلادات|تعليقة|necklace|pendant/u', $s ) ) {
			return 'necklace';
		}
		return null;
	};

	$from_name = $match( $p->get_name() );
	if ( null !== $from_name ) {
		return $from_name;
	}
	$cats = [];
	foreach ( (array) $p->get_category_ids() as $cid ) {
		$term = get_term( (int) $cid, 'product_cat' );
		if ( $term instanceof \WP_Term && 'uncategorized' !== $term->slug ) {
			$cats[] = $term->name . ' ' . $term->slug;
		}
	}
	return $match( implode( ' ', $cats ) ) ?? 'necklace';
}

/**
 * Helper: render a 2x supersampled silk-and-gold editorial jewelry studio PNG in the Media Library via GD (v3).
 */
function create_studio_demo_image( string $slug, string $motif = 'necklace' ): int {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return 0;
	}
	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$file = trailingslashit( $upload['path'] ) . sanitize_file_name( 'atheela-studio-' . $slug . '-' . wp_generate_password( 4, false, false ) . '.png' );

	// Render at 2x (1600x1200) and downsample to 800x600 for silky anti-aliased jewelry curves.
	$w  = 1600;
	$h  = 1200;
	$im = imagecreatetruecolor( $w, $h );
	if ( ! $im ) {
		return 0;
	}
	imagealphablending( $im, true );

	$palettes = [
		'necklace' => [ [ 251, 243, 246 ], [ 239, 224, 232 ] ],
		'earrings' => [ [ 251, 245, 239 ], [ 240, 228, 219 ] ],
		'bracelet' => [ [ 246, 242, 250 ], [ 233, 225, 241 ] ],
		'gift'     => [ [ 250, 240, 244 ], [ 238, 222, 230 ] ],
		'brooch'   => [ [ 249, 244, 237 ], [ 237, 228, 218 ] ],
		'ring'     => [ [ 250, 243, 246 ], [ 239, 226, 234 ] ],
	];
	$pal = $palettes[ $motif ] ?? $palettes['necklace'];

	// Smooth vertical luxury plaster gradient
	for ( $y = 0; $y < $h; $y++ ) {
		$t   = $y / ( $h - 1 );
		$col = imagecolorallocate(
			$im,
			(int) round( $pal[0][0] + ( $pal[1][0] - $pal[0][0] ) * $t ),
			(int) round( $pal[0][1] + ( $pal[1][1] - $pal[0][1] ) * $t ),
			(int) round( $pal[0][2] + ( $pal[1][2] - $pal[0][2] ) * $t )
		);
		imageline( $im, 0, $y, $w - 1, $y, $col );
	}

	// Warm draped silk light folds across the studio backdrop
	$silk_hi = imagecolorallocatealpha( $im, 255, 253, 251, 108 );
	$silk_sh = imagecolorallocatealpha( $im, 186, 146, 166, 118 );
	imagefilledpolygon( $im, [ 0, 220, 1280, 0, 1600, 0, 1600, 120, 0, 420 ], $silk_hi );
	imagefilledpolygon( $im, [ 0, 860, 1600, 560, 1600, 740, 0, 1040 ], $silk_sh );
	imagefilledpolygon( $im, [ 240, 1200, 1600, 920, 1600, 1120, 680, 1200 ], $silk_hi );

	// Soft radial studio spotlight
	for ( $r = 780; $r >= 160; $r -= 55 ) {
		$alpha = (int) round( 114 + ( $r / 780 ) * 12 );
		$glow  = imagecolorallocatealpha( $im, 255, 255, 255, min( 126, $alpha ) );
		imagefilledellipse( $im, 800, 520, $r * 2, (int) round( $r * 1.55 ), $glow );
	}

	// Subtle editorial arch backdrop with double hairline
	$arch_line  = imagecolorallocatealpha( $im, 192, 162, 178, 86 );
	$arch_inner = imagecolorallocatealpha( $im, 255, 252, 254, 72 );
	imagesetthickness( $im, 4 );
	imagearc( $im, 800, 440, 920, 620, 180, 360, $arch_line );
	imageline( $im, 340, 440, 340, 1020, $arch_line );
	imageline( $im, 1260, 440, 1260, 1020, $arch_line );
	imagesetthickness( $im, 3 );
	imagearc( $im, 800, 446, 876, 590, 180, 360, $arch_inner );

	// Shared 18K champagne-gold & pearl lustre palette
	$shadow   = imagecolorallocatealpha( $im, 112, 78, 98, 102 );
	$shadow2  = imagecolorallocatealpha( $im, 112, 78, 98, 116 );
	$gold_brz = imagecolorallocate( $im, 138, 92, 38 );
	$gold_dk  = imagecolorallocate( $im, 174, 124, 54 );
	$gold_mid = imagecolorallocate( $im, 214, 168, 96 );
	$gold_lt  = imagecolorallocate( $im, 249, 229, 176 );
	$gold_hi  = imagecolorallocate( $im, 255, 248, 224 );
	$pearl_sh = imagecolorallocate( $im, 206, 188, 198 );
	$pearl_md = imagecolorallocate( $im, 247, 241, 244 );
	$pearl_hi = imagecolorallocate( $im, 255, 255, 255 );
	$blush    = imagecolorallocate( $im, 239, 186, 205 );
	$blush_lt = imagecolorallocate( $im, 249, 218, 230 );
	$velvet   = imagecolorallocate( $im, 54, 35, 65 );
	$velvet_l = imagecolorallocate( $im, 78, 52, 92 );

	$draw_pearl = static function ( $img, int $cx, int $cy, int $d ) use ( $pearl_sh, $pearl_md, $pearl_hi, $gold_dk, $gold_lt ): void {
		imagefilledellipse( $img, $cx + 2, $cy + 3, $d, $d, $pearl_sh );
		imagefilledellipse( $img, $cx - (int) round( $d * 0.04 ), $cy - (int) round( $d * 0.04 ), (int) round( $d * 0.90 ), (int) round( $d * 0.90 ), $pearl_md );
		imagefilledellipse( $img, $cx - (int) round( $d * 0.16 ), $cy - (int) round( $d * 0.19 ), (int) round( $d * 0.36 ), (int) round( $d * 0.26 ), $pearl_hi );
		imagefilledellipse( $img, $cx + (int) round( $d * 0.18 ), $cy + (int) round( $d * 0.22 ), (int) round( $d * 0.18 ), (int) round( $d * 0.12 ), $gold_lt );
		imagesetthickness( $img, 3 );
		imageellipse( $img, $cx, $cy, $d, $d, $gold_dk );
	};

	$draw_sparkle = static function ( $img, int $cx, int $cy, int $r, $col, $hi ): void {
		$s = (int) round( $r * 0.22 );
		imagefilledpolygon( $img, [
			$cx, $cy - $r,
			$cx + $s, $cy - $s,
			$cx + $r, $cy,
			$cx + $s, $cy + $s,
			$cx, $cy + $r,
			$cx - $s, $cy + $s,
			$cx - $r, $cy,
			$cx - $s, $cy - $s,
		], $col );
		imagefilledellipse( $img, $cx, $cy, (int) round( $r * 0.34 ), (int) round( $r * 0.34 ), $hi );
	};

	// Soft tabletop floor shadow
	imagefilledellipse( $im, 800, 965, 580, 68, $shadow2 );
	imagefilledellipse( $im, 800, 965, 360, 36, $shadow );

	if ( 'ring' === $motif ) {
		// Sculpted 18K gold solitaire pearl ring with multi-stop metallic highlight
		imagesetthickness( $im, 30 );
		imageellipse( $im, 802, 682, 444, 392, $gold_brz );
		imagesetthickness( $im, 20 );
		imageellipse( $im, 798, 678, 442, 390, $gold_mid );
		imagesetthickness( $im, 8 );
		imageellipse( $im, 793, 673, 434, 382, $gold_lt );
		imagesetthickness( $im, 3 );
		imagearc( $im, 790, 670, 428, 376, 195, 330, $gold_hi );
		// Bezel collar & faceted side zircon accents
		imagefilledellipse( $im, 800, 488, 182, 72, $gold_brz );
		imagefilledellipse( $im, 800, 480, 168, 56, $gold_mid );
		imagefilledellipse( $im, 796, 474, 148, 34, $gold_lt );
		foreach ( [ 698, 902 ] as $dx ) {
			imagefilledellipse( $im, $dx, 486, 40, 40, $gold_dk );
			imagefilledellipse( $im, $dx, 486, 30, 30, $pearl_hi );
			imagefilledellipse( $im, $dx - 4, $dx > 800 ? 482 : 482, 12, 12, $gold_hi );
		}
		// Hero natural pearl
		$draw_pearl( $im, 800, 428, 168 );
		$draw_sparkle( $im, 1025, 378, 34, $gold_mid, $gold_hi );
		$draw_sparkle( $im, 575, 442, 24, $gold_lt, $pearl_hi );
	} elseif ( 'earrings' === $motif ) {
		// Graceful matched pair of pearl-drop gold earrings
		foreach ( [ 610, 990 ] as $ex ) {
			imagefilledellipse( $im, $ex, 350, 68, 68, $gold_brz );
			imagefilledellipse( $im, $ex, 348, 58, 58, $gold_mid );
			imagefilledellipse( $im, $ex, 348, 38, 38, $pearl_hi );
			imagesetthickness( $im, 11 );
			imageline( $im, $ex, 384, $ex, 505, $gold_brz );
			imagesetthickness( $im, 5 );
			imageline( $im, $ex - 2, 384, $ex - 2, 505, $gold_lt );
			imagesetthickness( $im, 18 );
			imagearc( $im, $ex, 650, 224, 282, 0, 180, $gold_brz );
			imagesetthickness( $im, 10 );
			imagearc( $im, $ex - 2, 648, 220, 280, 0, 180, $gold_mid );
			imagesetthickness( $im, 4 );
			imagearc( $im, $ex - 4, 646, 214, 274, 15, 165, $gold_hi );
			imagesetthickness( $im, 15 );
			imageline( $im, $ex, 495, $ex - 112, 650, $gold_brz );
			imageline( $im, $ex, 495, $ex + 112, 650, $gold_brz );
			imagesetthickness( $im, 7 );
			imageline( $im, $ex, 495, $ex - 109, 650, $gold_lt );
			imageline( $im, $ex, 495, $ex + 109, 650, $gold_lt );
			$draw_pearl( $im, $ex, 695, 118 );
		}
		$draw_sparkle( $im, 800, 320, 30, $gold_mid, $gold_hi );
	} elseif ( 'bracelet' === $motif ) {
		// Sculpted oval 18K tennis cuff bracelet studded with sparkling zircon stones
		imagesetthickness( $im, 36 );
		imageellipse( $im, 802, 622, 764, 422, $gold_brz );
		imagesetthickness( $im, 22 );
		imageellipse( $im, 798, 616, 760, 420, $gold_mid );
		imagesetthickness( $im, 8 );
		imageellipse( $im, 794, 610, 750, 410, $gold_lt );
		imagesetthickness( $im, 3 );
		imagearc( $im, 792, 606, 744, 404, 190, 350, $gold_hi );
		for ( $i = 0; $i < 13; $i++ ) {
			$ang = deg2rad( 12 + $i * 13 );
			$sx  = (int) round( 800 + cos( $ang ) * 380 );
			$sy  = (int) round( 620 + sin( $ang ) * 210 );
			imagefilledellipse( $im, $sx, $sy, 48, 48, $gold_brz );
			imagefilledellipse( $im, $sx, $sy, 38, 38, $gold_lt );
			imagefilledellipse( $im, $sx, $sy, 30, 30, $pearl_hi );
			imagefilledellipse( $im, $sx - 4, $sy - 4, 12, 12, $blush_lt );
		}
		$draw_sparkle( $im, 1135, 425, 36, $gold_mid, $gold_hi );
		$draw_sparkle( $im, 468, 488, 24, $gold_lt, $pearl_hi );
	} elseif ( 'gift' === $motif ) {
		// Chic plum-velvet luxury gift box with satin blush ribbon & pearl knot
		imagefilledrectangle( $im, 490, 520, 1110, 910, $velvet );
		imagefilledrectangle( $im, 460, 440, 1140, 552, $velvet_l );
		imagesetthickness( $im, 6 );
		imageline( $im, 460, 552, 1140, 552, $gold_mid );
		imagesetthickness( $im, 2 );
		imageline( $im, 460, 556, 1140, 556, $gold_lt );
		imagefilledrectangle( $im, 754, 440, 846, 910, $blush );
		imagefilledrectangle( $im, 772, 440, 796, 910, $blush_lt );
		imagefilledellipse( $im, 702, 390, 174, 102, $blush );
		imagefilledellipse( $im, 708, 395, 102, 44, $velvet_l );
		imagefilledellipse( $im, 898, 390, 174, 102, $blush );
		imagefilledellipse( $im, 892, 395, 102, 44, $velvet_l );
		imagefilledellipse( $im, 800, 424, 96, 70, $blush_lt );
		$draw_sparkle( $im, 1162, 358, 36, $gold_mid, $gold_hi );
		$draw_sparkle( $im, 430, 420, 26, $gold_lt, $pearl_hi );
		$draw_pearl( $im, 800, 424, 46 );
	} elseif ( 'brooch' === $motif ) {
		// Ornate 8-point celestial 18K gold starburst brooch with central natural pearl
		$cx = 800;
		$cy = 590;
		for ( $i = 0; $i < 8; $i++ ) {
			$ang  = deg2rad( $i * 45 );
			$len  = ( 0 === $i % 2 ) ? 328 : 220;
			$wid  = ( 0 === $i % 2 ) ? 48 : 34;
			$perp = $ang + M_PI_2;
			$pts  = [
				(int) round( $cx + cos( $ang ) * $len ), (int) round( $cy + sin( $ang ) * $len ),
				(int) round( $cx + cos( $perp ) * $wid ), (int) round( $cy + sin( $perp ) * $wid ),
				(int) round( $cx - cos( $ang ) * 40 ), (int) round( $cy - sin( $ang ) * 40 ),
				(int) round( $cx - cos( $perp ) * $wid ), (int) round( $cy - sin( $perp ) * $wid ),
			];
			imagefilledpolygon( $im, $pts, ( 0 === $i % 2 ) ? $gold_mid : $gold_dk );
			// Specular gold ridge along each ray
			imagesetthickness( $im, 5 );
			imageline( $im, $cx, $cy, (int) round( $cx + cos( $ang ) * ( $len - 24 ) ), (int) round( $cy + sin( $ang ) * ( $len - 24 ) ), $gold_lt );
			// Tip zircon jewel
			$tx = (int) round( $cx + cos( $ang ) * ( $len + 20 ) );
			$ty = (int) round( $cy + sin( $ang ) * ( $len + 20 ) );
			imagefilledellipse( $im, $tx, $ty, 30, 30, $gold_brz );
			imagefilledellipse( $im, $tx, $ty, 22, 22, $gold_lt );
			imagefilledellipse( $im, $tx, $ty, 14, 14, $pearl_hi );
		}
		imagefilledellipse( $im, $cx, $cy, 200, 200, $gold_brz );
		imagefilledellipse( $im, $cx, $cy, 180, 180, $gold_lt );
		$draw_pearl( $im, $cx, $cy, 146 );
		$draw_sparkle( $im, 1080, 390, 28, $gold_mid, $gold_hi );
	} else {
		// Necklace: delicate draped 18K golden double chain + sculpted crescent + luminous pearl
		imagesetthickness( $im, 14 );
		imagearc( $im, 800, 120, 884, 944, 22, 158, $gold_brz );
		imagesetthickness( $im, 7 );
		imagearc( $im, 798, 118, 880, 940, 22, 158, $gold_lt );
		imagesetthickness( $im, 6 );
		imagearc( $im, 800, 90, 740, 820, 26, 154, $gold_mid );
		imagesetthickness( $im, 10 );
		imageellipse( $im, 800, 608, 36, 50, $gold_brz );
		imagesetthickness( $im, 4 );
		imageellipse( $im, 799, 606, 32, 46, $gold_lt );
		// Sculpted crescent moon with metallic rim
		$cutout = imagecolorallocate( $im, $pal[0][0], $pal[0][1], $pal[0][2] );
		imagefilledellipse( $im, 802, 727, 230, 230, $gold_brz );
		imagefilledellipse( $im, 798, 723, 222, 222, $gold_mid );
		imagefilledellipse( $im, 790, 718, 202, 202, $gold_lt );
		imagefilledellipse( $im, 838, 702, 174, 174, $cutout );
		$draw_pearl( $im, 822, 718, 100 );
		$draw_sparkle( $im, 1035, 558, 32, $gold_mid, $gold_hi );
		$draw_sparkle( $im, 558, 608, 24, $gold_lt, $pearl_hi );
	}

	// Downsample 2x -> 800x600 for silky anti-aliased output
	$out = imagecreatetruecolor( 800, 600 );
	imagecopyresampled( $out, $im, 0, 0, 0, 0, 800, 600, $w, $h );
	imagedestroy( $im );

	$saved = imagepng( $out, $file, 7 );
	imagedestroy( $out );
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
	update_post_meta( $att_id, '_atheela_demo_art', 'v3' );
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
		[ 'سلسال همسة قمر مطلي ذهب', 'سلاسل', '145', '', 12, 'necklace', 'سلسال ناعم يومي بتصميم هلال مصقول ومقاوم للبهتان، مثالي للارتداء اليومي والمناسبات.' ],
		[ 'أقراط بتلة الورد المرصّعة بالزركون', 'أقراط', '160', '120', 8, 'earrings', 'أقراط خفيفة الوزن مرصّعة بحبات زركون نقية ومشبك مريح للارتداء الطويل.' ],
		[ 'سوار تينيس كلاسيك فاخر', 'أساور', '215', '', 6, 'bracelet', 'سوار أنيق مرصّع بأحجار متناسقة وقفل أمان مزدوج يضفي بريقاً راقياً على معصمكِ.' ],
		[ 'طقم هدية أثيلة المخملي مع بطاقة', 'هدايا', '399', '340', 5, 'gift', 'طقم إكسسوارات متكامل جاهز للإهداء في علبة مخملية وكيس هدايا أنيق.' ],
		[ 'بروش نجمة الليل الذهبي', 'إكسسوارات', '95', '', 15, 'brooch', 'بروش أنيق يضيف لمسة فخامة هادئة على العبايات والجاكيتات.' ],
	];

	foreach ( $simple_items as $idx => $item ) {
		$p = new \WC_Product_Simple();
		$p->set_name( $item[0] );
		$p->set_status( 'publish' );
		$p->set_catalog_visibility( 'visible' );
		$p->set_short_description( $item[6] );
		$p->set_description( $item[6] );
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
		$img_id = create_studio_demo_image( 'demo-' . ( $idx + 1 ), $item[5] );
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
	$ring_img = create_studio_demo_image( 'ring-main', 'ring' );
	$ring_alt = create_studio_demo_image( 'ring-gift', 'gift' );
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
 * One-click attach category-matched light studio artwork to products missing an image OR using legacy dark demo art.
 * Never overwrites real merchant-uploaded photos.
 */
add_action( 'admin_post_atheela_store_fill_images', static function () {
	if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'WooCommerce' ) ) {
		wp_die( 'غير مصرّح لك بهذا الإجراء.', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'atheela_store_fill_images' );

	$products = wc_get_products( [ 'status' => 'publish', 'type' => [ 'simple', 'variable' ], 'limit' => 24 ] );
	$filled   = 0;
	foreach ( $products as $p ) {
		if ( ! $p instanceof \WC_Product ) {
			continue;
		}
		$cur_id = (int) $p->get_image_id();
		if ( $cur_id > 0 && ! is_legacy_demo_image( $cur_id ) ) {
			continue;
		}
		$motif = detect_jewelry_motif( $p );
		$img   = create_studio_demo_image( 'p' . $p->get_id() . '-' . $motif, $motif );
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
	$legacy_images      = 0;
	foreach ( $published_products as $pp ) {
		if ( ! $pp instanceof \WC_Product ) {
			continue;
		}
		$iid = (int) $pp->get_image_id();
		if ( $iid <= 0 ) {
			$missing_images++;
		} elseif ( is_legacy_demo_image( $iid ) ) {
			$legacy_images++;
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
		'seeded'           => 'تم إنشاء 6 منتجات تجريبية مع صور استوديو فاتحة ومطابقة لكل قطعة بنجاح.',
		'images_filled'    => 'تم توليد/ترقية صور العرض الفاتحة والمطابقة لكل قطعة بنجاح (دون المساس بصورك الحقيقية).',
		'policies_created' => 'تم إنشاء صفحات السياسات الأربع ونشرها وربطها تلقائياً بالفوتر بهوية أثيلة.',
		'policies_exist'   => 'صفحات السياسات موجودة بالفعل في الموقع.',
		'has_products'     => 'جميع المنتجات لديها صور محدثة بالفعل.',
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
				<p style="margin:0;font-size:14px;opacity:.92">متجر WooCommerce تجاري متكامل — واجهة عامة للجميع، بوابة دفع عبر واتساب (Classic + Blocks)، كوبونات، وصفحات سياسات بهوية موحّدة.</p>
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

				<div style="padding:14px;border-radius:14px;border:1px solid <?php echo $product_count > 0 && 0 === $missing_images && 0 === $legacy_images ? '#badbcc' : '#ffe69c'; ?>;background:<?php echo $product_count > 0 && 0 === $missing_images && 0 === $legacy_images ? '#f2fbf6' : '#fffdf2'; ?>">
					<div style="font-weight:700;margin-bottom:4px"><?php echo $product_count > 0 ? '✅ المنتجات (' . (int) $product_count . ')' : '⚠️ لا توجد منتجات'; ?></div>
					<div style="font-size:13px;color:#555;margin-bottom:8px">
						<?php
						if ( 0 === $product_count ) {
							echo 'أنشئ 6 منتجات تجريبية بصور عرض فاتحة.';
						} elseif ( $missing_images > 0 ) {
							echo (int) $missing_images . ' منتج بلا صورة حالياً.';
						} elseif ( $legacy_images > 0 ) {
							echo (int) $legacy_images . ' منتج يستخدم صوراً قديمة يمكن ترقيتها بضغطة.';
						} else {
							echo 'جميع المنتجات جاهزة للعرض.';
						}
						?>
					</div>
					<?php if ( 0 === $product_count && $wc_active ) : ?>
						<a href="<?php echo esc_url( $seed_url ); ?>" class="button button-primary button-small">إنشاء 6 منتجات بصور</a>
					<?php elseif ( ( $missing_images > 0 || $legacy_images > 0 ) && $wc_active ) : ?>
						<a href="<?php echo esc_url( $fill_imgs_url ); ?>" class="button button-primary button-small"><?php echo $legacy_images > 0 ? 'ترقية الصور للنسخة الفاتحة' : 'توليد صور عرض فورية'; ?></a>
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
					<div style="font-size:13px;color:#555;margin-bottom:8px"><?php echo $policy_count >= 3 ? 'تظهر بهوية أثيلة في فوتر المتجر والدفع.' : 'أنشئ الشحن والاسترجاع والشروط بضغطة.'; ?></div>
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
							<button type="button" class="button atheela-media-clear" data-target="a_hero_id" data-preview="a_hero_preview">العودة للبانر الافتراضي</button>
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
				<label><input type="checkbox" name="skin_wc_pages" value="1" <?php checked( $opts['skin_wc_pages'], 1 ); ?>> توحيد تصميم وهيدر وفوتر صفحات <strong>إتمام الطلب والسلة وحسابي والمنتج المفرد وصفحات السياسات</strong></label>
				<label><input type="checkbox" name="sa_checkout_ux" value="1" <?php checked( $opts['sa_checkout_ux'], 1 ); ?>> تبسيط الدفع للسوق السعودي والخليجي (الرمز البريدي والمنطقة اختياريان + مسافة واتجاه العملة + تحويل الأرقام العربية)</label>
				<label><input type="checkbox" name="show_trust_badges" value="1" <?php checked( $opts['show_trust_badges'], 1 ); ?>> إظهار شارات وسائل الدفع المفعّلة في الفوتر (تتزامن تلقائياً مع بوابات الدفع النشطة)</label>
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
