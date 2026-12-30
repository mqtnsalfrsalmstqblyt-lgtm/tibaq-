<?php
namespace Tibaq\GiftsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Game metadata field definitions (preserves `_tq_*` meta keys for 100% compatibility with existing Tibaq products).
 */
function game_fields(): array {
	return [
		'min'     => 'أقل عدد لاعبين',
		'max'     => 'أقصى عدد لاعبين (اختياري للألعاب المفتوحة)',
		'age'     => 'العمر الأدنى بالسنوات',
		'minutes' => 'مدة الجولة بالدقائق',
	];
}

/**
 * Add Game Specs inputs to WooCommerce Product Editor (General tab).
 */
add_action( 'woocommerce_product_options_general_product_data', static function (): void {
	echo '<div class="options_group tibaq-game-fields"><p style="padding:0 12px"><strong>هدايا طباق · مواصفات اللعبة</strong> — اترك الحقول فارغة للهدايا غير المرتبطة بقواعد لعب.</p>';
	foreach ( game_fields() as $key => $label ) {
		woocommerce_wp_text_input(
			[
				'id'                => '_tq_' . $key,
				'type'              => 'number',
				'label'             => $label,
				'custom_attributes' => [
					'step' => 1,
					'min'  => 1,
					'max'  => 1440,
				],
			]
		);
	}
	echo '</div>';
} );

/**
 * Save Game Specs safely (FIX: allows open-ended min players like "1+" without blocking age/minutes!).
 */
add_action( 'woocommerce_admin_process_product_object', static function ( $product ): void {
	if ( ! $product instanceof \WC_Product || ! current_user_can( 'edit_post', $product->get_id() ) ) {
		return;
	}
	$present = false;
	$numbers = [];
	foreach ( array_keys( game_fields() ) as $key ) {
		$field = '_tq_' . $key;
		if ( isset( $_POST[ $field ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by WC_Meta_Box_Product_Data::save()
			$present         = true;
			$numbers[ $key ] = min( 1440, max( 0, absint( wp_unslash( $_POST[ $field ] ) ) ) );
		} else {
			$numbers[ $key ] = 0;
		}
	}
	if ( ! $present ) {
		return;
	}

	// Only validate player range if BOTH min & max are set and reversed, or max is set without min.
	if ( ( $numbers['min'] > 0 && $numbers['max'] > 0 && $numbers['min'] > $numbers['max'] )
		|| ( 0 === $numbers['min'] && $numbers['max'] > 0 ) ) {
		if ( class_exists( '\WC_Admin_Meta_Boxes' ) ) {
			\WC_Admin_Meta_Boxes::add_error( 'تأكد من أن أقل عدد لاعبين أصغر من أو يساوي أقصى عدد لاعبين. لم تُحفظ خانة عدد اللاعبين.' );
		}
		unset( $numbers['min'], $numbers['max'] );
	}

	foreach ( $numbers as $key => $val ) {
		if ( $val > 0 ) {
			$product->update_meta_data( '_tq_' . $key, $val );
		} else {
			$product->delete_meta_data( '_tq_' . $key );
		}
	}
} );

/**
 * Extract structured game specs for API/JSON and PHP rendering.
 */
function product_game_specs( \WC_Product $product ): array {
	$min  = (int) $product->get_meta( '_tq_min' );
	$max  = (int) $product->get_meta( '_tq_max' );
	$age  = (int) $product->get_meta( '_tq_age' );
	$mins = (int) $product->get_meta( '_tq_minutes' );

	$players_label = '';
	if ( $min > 0 && $max > 0 ) {
		$players_label = ( $min === $max ) ? (string) $min : ( $min . '–' . $max );
	} elseif ( $min > 0 ) {
		$players_label = $min . '+';
	}

	return [
		'minPlayers'   => $min,
		'maxPlayers'   => $max,
		'minAge'       => $age,
		'minutes'      => $mins,
		'playersLabel' => $players_label,
		'minutesLabel' => $mins > 0 ? ( $mins . ' د' ) : '',
		'ageLabel'     => $age > 0 ? ( $age . '+' ) : '',
		'hasSpecs'     => ( '' !== $players_label || $mins > 0 || $age > 0 ),
	];
}

/**
 * Render RTL-safe game specs HTML (FIX: duration "15 د" uses dir="rtl" so it NEVER flips backwards to "د 15"!).
 */
function render_game_specs_html( \WC_Product $product, bool $full = false ): string {
	$s = product_game_specs( $product );
	if ( ! $s['hasSpecs'] ) {
		return '';
	}
	$items = [];
	if ( '' !== $s['playersLabel'] ) {
		$items[] = [
			'icon'  => 'people',
			'label' => 'اللاعبون',
			'value' => $s['playersLabel'],
			'dir'   => 'ltr',
		];
	}
	if ( '' !== $s['minutesLabel'] ) {
		$items[] = [
			'icon'  => 'clock',
			'label' => 'مدة الجولة',
			'value' => $s['minutesLabel'],
			'dir'   => 'rtl',
		];
	}
	if ( '' !== $s['ageLabel'] ) {
		$items[] = [
			'icon'  => 'age',
			'label' => 'العمر',
			'value' => $s['ageLabel'],
			'dir'   => 'ltr',
		];
	}

	$out = '<div class="tibaq-specs' . ( $full ? ' is-full' : '' ) . '">';
	foreach ( $items as $it ) {
		$out .= '<span>';
		if ( 'age' !== $it['icon'] || $full ) {
			$out .= icon_svg( $it['icon'], $full ? 18 : 15 );
		}
		$out .= '<em' . ( $full ? '' : ' class="sr-only"' ) . '>' . esc_html( $it['label'] ) . '</em>';
		$out .= '<bdi dir="' . esc_attr( $it['dir'] ) . '">' . esc_html( $it['value'] ) . '</bdi>';
		$out .= '</span>';
	}
	$out .= '</div>';
	return $out;
}
