<?php
/**
 * Plugin Name: رونق — متجر الإكسسوارات النسائية (Rawnaq Store)
 * Description: متجر WooCommerce عربي فاخر للإكسسوارات النسائية والمجوهرات — واجهة مستقلة عن القالب بهوية رونق، منتجات متغيرة حقيقية للخواتم (5–9) مع حاسبة مقاس الخاتم الذكية، تغليف مخملي وبطاقة إهداء (Blocks + Classic)، بوابة الدفع عبر واتساب، شحن مجاني تلقائي، وتوافق كامل مع HPOS.
 * Version: 3.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Author: Rawnaq
 * License: GPL-2.0-or-later
 * Text Domain: rawnaq-store
 */

namespace Rawnaq\Store;

defined( 'ABSPATH' ) || exit;

const VERSION     = '3.0.0';
const OPTION_KEY  = 'rawnaq_store_settings';
const PAGES_OPT   = 'rawnaq_store_pages';
const NONCE_ACT   = 'rawnaq_store_action';
const PLUGIN_FILE = __FILE__;
const PLUGIN_DIR  = __DIR__;

require_once PLUGIN_DIR . '/includes/settings.php';
require_once PLUGIN_DIR . '/includes/catalog.php';
require_once PLUGIN_DIR . '/includes/ajax.php';
require_once PLUGIN_DIR . '/includes/woocommerce.php';
require_once PLUGIN_DIR . '/includes/class-wc-gateway-whatsapp.php';
require_once PLUGIN_DIR . '/includes/admin.php';

/**
 * Declare official compatibility with WooCommerce HPOS and Cart/Checkout Blocks.
 */
add_action( 'before_woocommerce_init', static function (): void {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PLUGIN_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', PLUGIN_FILE, true );
	}
} );

register_activation_hook( PLUGIN_FILE, static function (): void {
	ensure_default_settings();
	ensure_policy_pages();
} );

add_action( 'init', static function (): void {
	if ( ! get_option( OPTION_KEY ) ) {
		ensure_default_settings();
	}
}, 5 );

/**
 * Determine whether current request should render the standalone Rawnaq Storefront.
 */
function should_render_storefront(): bool {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( ! class_exists( 'WooCommerce' ) ) {
		return false;
	}
	$opts = get_settings();
	if ( empty( $opts['enabled'] ) ) {
		return false;
	}
	if ( is_front_page() || ( is_home() && 'posts' === get_option( 'show_on_front' ) ) ) {
		return true;
	}
	if ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
		return true;
	}
	return false;
}

add_filter( 'template_include', static function ( string $template ): string {
	if ( ! should_render_storefront() ) {
		return $template;
	}
	$storefront = PLUGIN_DIR . '/templates/storefront.php';
	return file_exists( $storefront ) ? $storefront : $template;
}, 99 );
