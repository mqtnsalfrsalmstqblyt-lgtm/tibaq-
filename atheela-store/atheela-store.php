<?php
/**
 * Plugin Name: أثيلة — متجر إلكتروني متكامل (Atheela Store)
 * Description: متجر WooCommerce عربي متكامل وجاهز للبيع والإطلاق — واجهة عامة هادئة متوازنة، سلة حقيقية، منتجات بسيطة ومتغيرة، كوبونات، صفحات سياسات، وتهيئة فورية للسوق السعودي والخليجي.
 * Version: 1.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 * Text Domain: atheela-store
 */
namespace Tibaq\Atheela\Store;

defined( 'ABSPATH' ) || exit;

const VERSION     = '1.1.0';
const OPTION_KEY  = 'atheela_store_settings';
const NONCE_ACT   = 'atheela_store_action';
const PLUGIN_FILE = __FILE__;
const PLUGIN_DIR  = __DIR__;

require_once PLUGIN_DIR . '/includes/settings.php';
require_once PLUGIN_DIR . '/includes/catalog.php';
require_once PLUGIN_DIR . '/includes/ajax.php';
require_once PLUGIN_DIR . '/includes/woocommerce.php';
require_once PLUGIN_DIR . '/includes/class-wc-gateway-whatsapp.php';
require_once PLUGIN_DIR . '/includes/admin.php';

/**
 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
 */
add_action( 'before_woocommerce_init', static function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PLUGIN_FILE, true );
	}
} );

/**
 * Activation: seed default settings if missing.
 */
register_activation_hook( PLUGIN_FILE, static function () {
	if ( ! get_option( OPTION_KEY ) ) {
		add_option( OPTION_KEY, default_settings() );
	}
	set_transient( 'atheela_store_activated', 1, 60 );
} );

/**
 * Determine whether the current request should render the standalone public Atheela storefront.
 */
function should_render_storefront(): bool {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( ! class_exists( 'WooCommerce' ) || ! did_action( 'woocommerce_init' ) ) {
		return false;
	}
	if ( isset( $_GET['atheela_classic'] ) && '1' === $_GET['atheela_classic'] ) {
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
 * Route homepage (and optionally /shop/) to the public Atheela storefront template.
 */
add_filter( 'template_include', static function ( string $template ): string {
	if ( should_render_storefront() ) {
		return PLUGIN_DIR . '/templates/storefront.php';
	}
	return $template;
}, 99 );

/**
 * Add direct Settings link on the WordPress Plugins screen.
 */
add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), static function ( array $links ): array {
	$url = admin_url( 'admin.php?page=atheela-store' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">إعدادات المتجر</a>' );
	return $links;
} );
