<?php
namespace Falulah\Store;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce Blocks Checkout integration for the Falulah WhatsApp Payment Gateway.
 */
final class WC_Gateway_Falulah_WhatsApp_Blocks extends AbstractPaymentMethodType {
	protected $name = 'falulah_whatsapp';

	public function initialize(): void {
		$this->settings = get_option( 'woocommerce_falulah_whatsapp_settings', [] );
	}

	public function is_active(): bool {
		if ( 'yes' !== ( $this->settings['enabled'] ?? 'no' ) ) {
			return false;
		}
		$gw_num = preg_replace( '/[^\d]/', '', (string) ( $this->settings['whatsapp_number'] ?? '' ) );
		if ( '' !== $gw_num ) {
			return true;
		}
		$opts = get_settings();
		return '' !== preg_replace( '/[^\d]/', '', (string) ( $opts['whatsapp'] ?? '' ) );
	}

	public function get_payment_method_script_handles(): array {
		wp_register_script(
			'falulah-whatsapp-blocks',
			plugin_dir_url( PLUGIN_FILE ) . 'assets/wc-whatsapp-blocks.js',
			[ 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ],
			VERSION,
			true
		);
		return [ 'falulah-whatsapp-blocks' ];
	}

	public function get_payment_method_data(): array {
		$store_name     = get_settings()['name'];
		$default_desc   = 'سيتم تسجيل طلبكِ وتوجيهكِ مباشرة إلى واتساب ' . $store_name . ' لتأكيد المقاس وإتمام الدفع.';
		$saved_desc     = (string) ( $this->settings['description'] ?? '' );
		$legacy_default = 'سيتم تسجيل طلبكِ وتوجيهكِ مباشرة إلى واتساب فلوله لتأكيد المقاس وإتمام الدفع.';
		return [
			'title'       => $this->settings['title'] ?? 'الطلب والدفع عبر واتساب',
			'description' => ( '' === $saved_desc || ( 'فلوله' !== $store_name && $saved_desc === $legacy_default ) ) ? $default_desc : $saved_desc,
			'supports'    => [ 'products' ],
		];
	}
}
