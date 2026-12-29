<?php
/**
 * Plugin Name: فلوله — متجر العبايات والأزياء النسائية (Falulah Store)
 * Description: متجر WooCommerce عربي متكامل للعبايات والأزياء النسائية — واجهة فاخرة مستقلة عن القالب بهوية فلوله، منتجات متغيرة حقيقية (50–60 / S–XL)، حاسبة مقاسات ذكية، بوابة الدفع عبر واتساب (Blocks + Classic)، تغليف إهداء، شحن مجاني، وتوافق كامل مع HPOS.
 * Version: 3.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.4
 * License: GPL-2.0-or-later
 * Text Domain: falulah-store
 */
namespace Falulah\Store;

defined( 'ABSPATH' ) || exit;

const VERSION     = '3.0.0';
const OPTION_KEY  = 'falulah_store_settings';
const PAGES_OPT   = 'falulah_store_pages';
const NONCE_ACT   = 'falulah_store_action';
const PLUGIN_FILE = __FILE__;
const PLUGIN_DIR  = __DIR__;

require_once PLUGIN_DIR . '/includes/settings.php';
require_once PLUGIN_DIR . '/includes/catalog.php';
require_once PLUGIN_DIR . '/includes/ajax.php';
require_once PLUGIN_DIR . '/includes/woocommerce.php';
require_once PLUGIN_DIR . '/includes/class-wc-gateway-whatsapp.php';
require_once PLUGIN_DIR . '/includes/admin.php';

/**
 * Declare WooCommerce High-Performance Order Storage (HPOS) & Cart/Checkout Blocks compatibility.
 */
add_action( 'before_woocommerce_init', static function (): void {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PLUGIN_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', PLUGIN_FILE, true );
	}
} );

/**
 * Activation: seed default Falulah settings if absent.
 */
register_activation_hook( PLUGIN_FILE, static function (): void {
	if ( ! get_option( OPTION_KEY ) ) {
		add_option( OPTION_KEY, default_settings() );
	}
	set_transient( 'falulah_store_activated', 1, 120 );
} );

/**
 * Determine whether the current request should render the standalone public Falulah storefront.
 */
function should_render_storefront(): bool {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( ! class_exists( 'WooCommerce' ) || ! did_action( 'woocommerce_init' ) ) {
		return false;
	}
	if ( isset( $_GET['falulah_classic'] ) && '1' === $_GET['falulah_classic'] ) {
		return false;
	}
	$opts = get_settings();
	if ( ! empty( $opts['enable_home'] ) && ( is_front_page() || is_home() ) ) {
		return true;
	}
	if ( ! empty( $opts['enable_shop'] ) && function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
		return true;
	}
	return false;
}

/**
 * Route homepage (and /shop/ when enabled) to the standalone public Falulah storefront template.
 */
add_filter( 'template_include', static function ( string $template ): string {
	if ( should_render_storefront() ) {
		return PLUGIN_DIR . '/templates/storefront.php';
	}
	return $template;
}, 99 );

/**
 * Add quick link to Falulah Store settings on the WordPress Plugins screen.
 */
add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), static function ( array $links ): array {
	$url = admin_url( 'admin.php?page=falulah-store' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '" style="font-weight:700;color:#031326">إعدادات فلوله</a>' );
	return $links;
} );
