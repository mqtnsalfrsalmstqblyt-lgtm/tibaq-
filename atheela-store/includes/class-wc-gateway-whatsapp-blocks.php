<?php
namespace Tibaq\Atheela\Store;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce Blocks Checkout integration for the Atheela WhatsApp Payment Gateway.
 */
final class WC_Gateway_Atheela_WhatsApp_Blocks extends AbstractPaymentMethodType {
	protected $name = 'atheela_whatsapp';

	public function initialize(): void {
		$this->settings = get_option( 'woocommerce_atheela_whatsapp_settings', [] );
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
			'atheela-whatsapp-blocks',
			plugin_dir_url( PLUGIN_FILE ) . 'assets/wc-whatsapp-blocks.js',
			[ 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ],
			VERSION,
			true
		);
		return [ 'atheela-whatsapp-blocks' ];
	}

	public function get_payment_method_data(): array {
		return [
			'title'       => $this->settings['title'] ?? 'الطلب والدفع عبر واتساب',
			'description' => $this->settings['description'] ?? 'سيتم تسجيل طلبكِ وتوجيهكِ مباشرة إلى واتساب المتجر لتأكيد الطلب وإتمام الدفع.',
			'supports'    => [ 'products' ],
		];
	}
}
