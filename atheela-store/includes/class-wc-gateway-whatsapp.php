<?php
namespace Tibaq\Atheela\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Register the native WooCommerce WhatsApp Payment Gateway (Classic + Blocks compatible).
 */
add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( '\WC_Payment_Gateway' ) ) {
		return;
	}

	if ( ! class_exists( __NAMESPACE__ . '\\WC_Gateway_Atheela_WhatsApp' ) ) {
		class WC_Gateway_Atheela_WhatsApp extends \WC_Payment_Gateway {
			public string $whatsapp_number = '';
			public string $instructions    = '';
			public string $order_status    = 'on-hold';

			public function __construct() {
				$this->id                 = 'atheela_whatsapp';
				$this->has_fields         = false;
				$this->method_title       = 'الدفع والطلب عبر واتساب (أثيلة)';
				$this->method_description = 'يتيح للعميل تأكيد الطلب في WooCommerce ثم الانتقال مباشرة إلى واتساب المتجر برسالة منسّقة تشمل رقم الطلب والمنتجات والإجمالي لإتمام الدفع.';
				$this->supports           = [ 'products' ];

				$this->init_form_fields();
				$this->init_settings();

				$this->enabled         = $this->get_option( 'enabled', 'no' );
				$this->title           = $this->get_option( 'title', 'الطلب والدفع عبر واتساب' );
				$this->description     = $this->get_option( 'description', 'سيتم تسجيل طلبكِ وتوجيهكِ مباشرة إلى واتساب المتجر لتأكيد الطلب وإتمام الدفع.' );
				$this->instructions    = $this->get_option( 'instructions', 'اضغطي على الزر أدناه لإرسال تفاصيل طلبكِ عبر واتساب وإتمام الدفع والتوصيل.' );
				$this->whatsapp_number = preg_replace( '/[^\d]/', '', (string) $this->get_option( 'whatsapp_number', '' ) );
				$this->order_status    = $this->get_option( 'order_status', 'on-hold' );

				add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, [ $this, 'process_admin_options' ] );
				add_action( 'woocommerce_thankyou_' . $this->id, [ $this, 'render_thankyou_box' ] );
			}

			public function init_form_fields(): void {
				$this->form_fields = [
					'enabled'         => [
						'title'   => 'تفعيل / تعطيل',
						'type'    => 'checkbox',
						'label'   => 'تفعيل الدفع عبر واتساب في صفحة إتمام الطلب',
						'default' => 'no',
					],
					'title'           => [
						'title'       => 'العنوان الظاهر للعميل',
						'type'        => 'text',
						'default'     => 'الطلب والدفع عبر واتساب',
						'desc_tip'    => true,
						'description' => 'الاسم الذي يراه العميل ضمن خيارات الدفع.',
					],
					'description'     => [
						'title'   => 'الوصف',
						'type'    => 'textarea',
						'default' => 'سيتم تسجيل طلبكِ وتوجيهكِ مباشرة إلى واتساب المتجر لتأكيد الطلب وإتمام الدفع.',
					],
					'whatsapp_number' => [
						'title'       => 'رقم واتساب الاستلام (دولي بدون +)',
						'type'        => 'text',
						'default'     => '',
						'placeholder' => '9665XXXXXXXX',
						'description' => 'اتركيه فارغاً لاستخدام الرقم المحفوظ في إعدادات «متجر أثيلة» تلقائياً.',
					],
					'instructions'    => [
						'title'   => 'تعليمات صفحة تأكيد الطلب',
						'type'    => 'textarea',
						'default' => 'اضغطي على الزر أدناه لإرسال تفاصيل طلبكِ عبر واتساب وإتمام الدفع والتوصيل.',
					],
					'order_status'    => [
						'title'   => 'حالة الطلب بعد التأكيد',
						'type'    => 'select',
						'default' => 'on-hold',
						'options' => [
							'on-hold'    => 'قيد الانتظار (بانتظار التأكيد والدفع)',
							'pending'    => 'بانتظار الدفع',
							'processing' => 'قيد التنفيذ',
						],
					],
				];
			}

			/**
			 * Resolve active WhatsApp number (gateway setting or fallback to Atheela Store settings).
			 */
			public function resolved_whatsapp_number(): string {
				if ( '' !== $this->whatsapp_number ) {
					return $this->whatsapp_number;
				}
				$opts = get_settings();
				return preg_replace( '/[^\d]/', '', (string) ( $opts['whatsapp'] ?? '' ) );
			}

			public function is_available(): bool {
				if ( 'yes' !== $this->enabled ) {
					return false;
				}
				return '' !== $this->resolved_whatsapp_number();
			}

			/**
			 * Build a clean, formatted Arabic WhatsApp URL for a real WooCommerce order.
			 */
			public function build_order_whatsapp_url( \WC_Order $order ): string {
				$phone = $this->resolved_whatsapp_number();
				if ( '' === $phone ) {
					return '';
				}
				$opts   = get_settings();
				$symbol = html_entity_decode( wp_strip_all_tags( get_woocommerce_currency_symbol( $order->get_currency() ) ), ENT_QUOTES, 'UTF-8' );
				$lines  = [
					'مرحباً، أرغب بتأكيد وإتمام الدفع للطلب #' . $order->get_order_number() . ' من ' . $opts['name'] . ':',
					'',
				];
				foreach ( $order->get_items() as $item ) {
					if ( ! $item instanceof \WC_Order_Item_Product ) {
						continue;
					}
					$meta_bits = [];
					foreach ( $item->get_formatted_meta_data( '_', true ) as $meta ) {
						$meta_bits[] = wp_strip_all_tags( (string) $meta->display_key ) . ': ' . wp_strip_all_tags( (string) $meta->display_value );
					}
					$meta_str = $meta_bits ? ' (' . implode( '، ', $meta_bits ) . ')' : '';
					$row_tot  = number_format( (float) $item->get_total() + (float) $item->get_total_tax(), wc_get_price_decimals(), '.', '' );
					$lines[]  = '• ' . $item->get_name() . $meta_str . ' × ' . $item->get_quantity() . ' — ' . $row_tot . ' ' . $symbol;
				}
				$lines[] = '';
				if ( (float) $order->get_discount_total() > 0 ) {
					$disc    = number_format( (float) $order->get_discount_total() + (float) $order->get_discount_tax(), wc_get_price_decimals(), '.', '' );
					$lines[] = 'الخصم: -' . $disc . ' ' . $symbol;
				}
				if ( (float) $order->get_shipping_total() > 0 ) {
					$ship    = number_format( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(), wc_get_price_decimals(), '.', '' );
					$lines[] = 'الشحن: ' . $ship . ' ' . $symbol;
				}
				$lines[] = 'الإجمالي: ' . number_format( (float) $order->get_total(), wc_get_price_decimals(), '.', '' ) . ' ' . $symbol;
				$lines[] = '';

				$full_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
				if ( '' !== $full_name ) {
					$lines[] = 'الاسم: ' . $full_name;
				}
				if ( $order->get_billing_phone() ) {
					$lines[] = 'الجوال: ' . $order->get_billing_phone();
				}
				$addr = trim( implode( '، ', array_filter( [ $order->get_billing_city(), $order->get_billing_address_1(), $order->get_billing_address_2() ] ) ) );
				if ( '' !== $addr ) {
					$lines[] = 'العنوان: ' . $addr;
				}

				return 'https://wa.me/' . rawurlencode( $phone ) . '?text=' . rawurlencode( implode( "\n", $lines ) );
			}

			/**
			 * Process real WooCommerce checkout order and redirect to Thank You confirmation card.
			 */
			public function process_payment( $order_id ): array {
				$order = wc_get_order( $order_id );
				if ( ! $order instanceof \WC_Order ) {
					return [ 'result' => 'failure' ];
				}

				$status = in_array( $this->order_status, [ 'on-hold', 'pending', 'processing' ], true ) ? $this->order_status : 'on-hold';
				$order->update_status( $status, 'بانتظار تأكيد الطلب والدفع عبر واتساب.' );
				if ( function_exists( 'wc_reduce_stock_levels' ) ) {
					wc_reduce_stock_levels( $order_id );
				}
				if ( WC()->cart ) {
					WC()->cart->empty_cart();
				}

				return [
					'result'   => 'success',
					'redirect' => $this->get_return_url( $order ),
				];
			}

			/**
			 * Render prominent WhatsApp confirmation & payment handoff card on the Order Received page.
			 */
			public function render_thankyou_box( int $order_id ): void {
				$order = wc_get_order( $order_id );
				if ( ! $order instanceof \WC_Order ) {
					return;
				}
				$wa_url = $this->build_order_whatsapp_url( $order );
				if ( '' === $wa_url || ! str_starts_with( $wa_url, 'https://wa.me/' ) ) {
					return;
				}
				[ $base, $query ] = array_pad( explode( '?', $wa_url, 2 ), 2, '' );
				$safe_href        = esc_url( $base ) . ( '' !== $query ? '?' . esc_attr( $query ) : '' );
				?>
				<div class="atheela-wa-confirm" dir="rtl" lang="ar">
					<h2>تم استلام طلبكِ #<?php echo esc_html( $order->get_order_number() ); ?> بنجاح</h2>
					<p><?php echo esc_html( $this->instructions ); ?></p>
					<a class="atheela-wa-btn" href="<?php echo $safe_href; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" target="_blank" rel="noopener">
						<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 20.5l1.6-5.1A8.5 8.5 0 1 1 21 11.5Z"/></svg>
						<span>إرسال الطلب وإتمام الدفع عبر واتساب</span>
					</a>
				</div>
				<?php
			}
		}
	}

	add_filter( 'woocommerce_payment_gateways', static function ( array $gateways ): array {
		$gateways[] = __NAMESPACE__ . '\\WC_Gateway_Atheela_WhatsApp';
		return $gateways;
	} );
}, 11 );

/**
 * Register WooCommerce Blocks Checkout integration so WhatsApp Payment works natively in modern Block Checkout.
 */
add_action( 'woocommerce_blocks_loaded', static function () {
	if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}
	require_once PLUGIN_DIR . '/includes/class-wc-gateway-whatsapp-blocks.php';
	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		static function ( \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $registry ) {
			$registry->register( new WC_Gateway_Atheela_WhatsApp_Blocks() );
		}
	);
} );
