<?php
/**
 * Plugin Name: أثيلة — معاينة للمدير على موقع اختبار
 * Description: من أدوات ← معاينة أثيلة. يعرض منتجات WooCommerce التجريبية على موقع اختبار مستقل. لا يغيّر واجهة الزوار ولا يسجّل طلبات.
 * Version: 0.2.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 */
namespace Tibaq\Atheela\Sandbox;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.2.0';
const LIMIT   = 24;
const PREVIEW = 'atheela_sandbox_preview';
const QUOTE   = 'atheela_sandbox_quote';
const CATALOG = 'atheela_sandbox_catalog';

function test_site(): bool {
	if ( is_multisite() ) {
		return false;
	}
	// Check configured site origins, never a request's Host header or a URL parameter.
	$home   = wp_parse_url( home_url() );
	$site   = wp_parse_url( site_url() );
	$host   = strtolower( $home['host'] ?? '' );
	$scheme = strtolower( $home['scheme'] ?? '' );
	if ( ! $host || $host !== strtolower( $site['host'] ?? '' )
		|| ! $scheme || $scheme !== strtolower( $site['scheme'] ?? '' ) ) {
		return false;
	}
	$default_port = 'https' === $scheme ? 443 : 80;
	if ( (int) ( $home['port'] ?? $default_port ) !== (int) ( $site['port'] ?? $default_port ) ) {
		return false;
	}
	$env = wp_get_environment_type();
	if ( in_array( $env, [ 'local', 'development' ], true ) && in_array( $host, [ 'localhost', '127.0.0.1' ], true ) ) {
		return true;
	}
	if ( ! is_ssl() || 'https' !== $scheme ) {
		return false;
	}
	return 'staging' === $env
		|| 1 === preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.(?:s\d+-)?tastewp\.com$/D', $host );
}

function allowed(): bool {
	return test_site() && current_user_can( 'manage_options' ) && current_user_can( 'manage_woocommerce' );
}

function deny( bool $json = false ): void {
	if ( $json ) {
		wp_send_json( [ 'code' => 'forbidden', 'message' => 'انتهت صلاحية جلسة المعاينة.' ], 403 );
	}
	wp_die( 'المعاينة مخصّصة لمدير موقع اختبار مستقل. افتح «أدوات ← معاينة أثيلة» مجددًا من حساب المدير.', '', [ 'response' => 403 ] );
}

register_activation_hook( __FILE__, static function () {
	if ( ! test_site() ) {
		wp_die( 'تعمل هذه النسخة على موقع اختبار مستقل عبر HTTPS بنطاق فرعي من tastewp.com (بما في ذلك s*-tastewp.com) أو بيئة staging مع تطابق عنواني ووردبريس والموقع. لا تستخدمها على متجر فعلي.', '', [ 'response' => 403, 'back_link' => true ] );
	}
	if ( ! defined( 'WC_VERSION' ) ) {
		wp_die( 'فعّل WooCommerce في موقع الاختبار ثم أعد تفعيل أثيلة.', '', [ 'response' => 400, 'back_link' => true ] );
	}
} );

function endpoint( string $action ): string {
	return add_query_arg( 'action', $action, admin_url( 'admin-post.php' ) );
}

function send_security_headers(): void {
	nocache_headers();
	header( 'Cache-Control: private, no-store, max-age=0' );
	header( 'Referrer-Policy: no-referrer' );
	header( 'X-Robots-Tag: noindex, nofollow' );
}

function require_request( string $action, bool $json = false ): void {
	send_security_headers();
	$token = $_POST['_wpnonce'] ?? '';
	if ( ! allowed() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ||
		! is_string( $token ) || ! wp_verify_nonce( $token, $action ) ) {
		deny( $json );
	}
}

function send_json_response( WP_REST_Response|WP_Error $result ): void {
	if ( is_wp_error( $result ) ) {
		$data   = $result->get_error_data();
		$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
		wp_send_json( [ 'code' => $result->get_error_code(), 'message' => $result->get_error_message() ], $status );
	}
	foreach ( $result->get_headers() as $name => $value ) {
		if ( is_string( $name ) && is_string( $value ) && ! preg_match( '/[\r\n]/', $name . $value ) ) {
			header( $name . ': ' . $value );
		}
	}
	wp_send_json( $result->get_data(), $result->get_status() );
}

function settings(): array {
	$file = __DIR__ . '/config/store-config.json';
	$shop = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
	if ( ! is_array( $shop ) || ! is_array( $shop['colors'] ?? null ) ) {
		return [];
	}
	foreach ( [ 'name', 'label', 'category' ] as $key ) {
		if ( ! is_string( $shop[ $key ] ?? null ) || '' === trim( $shop[ $key ] )
			|| sanitize_text_field( $shop[ $key ] ) !== $shop[ $key ] ) {
			return [];
		}
	}
	foreach ( [ 'night', 'ink', 'pink', 'paper' ] as $key ) {
		$value = $shop['colors'][ $key ] ?? null;
		if ( ! is_string( $value ) || ! preg_match( '/^#[0-9a-fA-F]{6}$/D', $value ) ) {
			return [];
		}
	}
	if ( isset( $shop['colors']['accent'] ) ) {
		$accent = $shop['colors']['accent'];
		if ( ! is_string( $accent ) || ! preg_match( '/^#[0-9a-fA-F]{6}$/D', $accent ) ) {
			return [];
		}
	}
	return $shop;
}

function tax_note(): string {
	if ( ! did_action( 'woocommerce_init' ) || ! wc_tax_enabled() ) {
		return '';
	}
	return wc_prices_include_tax()
		? 'الأسعار شاملة الضريبة.'
		: 'الأسعار قبل الضريبة وتُحتسب الضريبة عند الدفع الفعلي.';
}

function ready(): bool {
	return allowed() && did_action( 'woocommerce_init' )
		&& 'SAR' === get_woocommerce_currency() && 'SAR' === get_option( 'woocommerce_currency' )
		&& 2 === wc_get_price_decimals() && (bool) settings();
}

function tools_screen(): void {
	if ( ! allowed() ) {
		deny();
	}
	$shop   = settings();
	$colors = $shop['colors'] ?? [ 'night' => '#1c1625', 'ink' => '#211b2b', 'pink' => '#efbacd', 'paper' => '#fbfafc' ];
	$issues = [];
	if ( ! did_action( 'woocommerce_init' ) ) {
		$issues[] = 'فعّل WooCommerce في موقع الاختبار.';
	} else {
		if ( 'SAR' !== get_option( 'woocommerce_currency' ) || 'SAR' !== get_woocommerce_currency() ) {
			$issues[] = 'اختر الريال السعودي (SAR) لعملة موقع الاختبار.';
		}
		if ( 2 !== wc_get_price_decimals() ) {
			$issues[] = 'اضبط عدد المنازل العشرية على 2.';
		}
	}
	if ( ! $shop ) {
		$issues[] = 'تعذّرت قراءة إعدادات أثيلة. تحقّق من سلامة حزمة الإضافة.';
	}
	$products     = $issues ? [] : catalog();
	$has_variable = ! $issues && (bool) wc_get_products( [
		'type'   => 'variable',
		'status' => 'publish',
		'limit'  => 1,
		'return' => 'ids',
	] );
	$note         = $issues ? '' : tax_note();
	?>
	<div class="wrap" lang="ar" dir="rtl" style="max-width:760px;margin:28px auto;text-align:right">
		<div style="background:<?php echo esc_attr( $colors['night'] ); ?>;color:<?php echo esc_attr( $colors['paper'] ); ?>;padding:24px;border-radius:24px">
			<h1 style="color:<?php echo esc_attr( $colors['pink'] ); ?>;padding:0;margin:0 0 8px">معاينة <?php echo esc_html( $shop['name'] ?? 'أثيلة' ); ?></h1>
			<p style="font-size:16px;margin:0">تجربة خاصة بالمدير على موقع اختبار مستقل (الإصدار <?php echo esc_html( VERSION ); ?>). تبقى صفحات الزوار كما هي، وتنتهي التجربة عند مراجعة السلة دون إرسال أو دفع.</p>
		</div>
		<div style="margin-top:16px;background:#ffffff;padding:24px;border-radius:20px;border:1px solid #e5e0e9">
		<?php if ( $issues ) : ?>
			<h2>تجهيز الموقع التجريبي</h2>
			<?php foreach ( $issues as $issue ) : ?>
				<p style="font-size:16px"><?php echo esc_html( $issue ); ?></p>
			<?php endforeach; ?>
			<p>يمكن ضبط العملة والمنازل العشرية من «WooCommerce ← الإعدادات ← عام». لا تغيّر إعدادات متجر فعلي.</p>
		<?php elseif ( ! $products ) : ?>
			<h2>أضف منتجًا تجريبيًا أولًا</h2>
			<p style="font-size:16px">من «المنتجات ← إضافة منتج جديد» أنشئ منتجًا بسيطًا ظاهرًا في الكتالوج، بسعر وكمية متاحة وصورة من جهازك. انشره في موقع الاختبار فقط ثم ارجع إلى هذه الصفحة.</p>
			<?php if ( $has_variable ) : ?>
				<p style="font-size:15px;color:#62596b">ملاحظة: رُصدت منتجات متغيرة (Variable) في الموقع؛ تدعم هذه المعاينة المنتجات البسيطة (Simple) المتاحة في المخزون فقط.</p>
			<?php endif; ?>
		<?php else : ?>
			<h2>معاينة منتجات WooCommerce (<?php echo (int) count( $products ); ?> منتج جاهز)</h2>
			<p style="font-size:16px">تأكد أن الموقع مستقل ولا يحتوي بيانات عملاء. تعرض المعاينة حتى <?php echo (int) LIMIT; ?> منتجًا بسيطًا متاحًا في المخزون بالريال السعودي. يمكنك تعديل المنتجات التجريبية وتحديثها مباشرة من داخل المعاينة.</p>
			<?php if ( $note ) : ?>
				<p style="font-size:15px;color:#5e5966"><strong>وضع الضريبة:</strong> <?php echo esc_html( $note ); ?></p>
			<?php endif; ?>
			<?php if ( $has_variable ) : ?>
				<p style="font-size:15px;color:#5e5966">ملاحظة: المنتجات المتغيرة (Variable) مستبعدة في هذه المعاينة التي تعرض المنتجات البسيطة فقط.</p>
			<?php endif; ?>
			<form id="atheela-launch" action="<?php echo esc_url( endpoint( PREVIEW ) ); ?>" method="post" style="margin-top:16px">
				<?php wp_nonce_field( PREVIEW, '_wpnonce', false ); ?>
				<button type="submit" style="background:<?php echo esc_attr( $colors['pink'] ); ?>;color:<?php echo esc_attr( $colors['ink'] ); ?>;border:0;font-size:17px;font-weight:700;min-height:48px;padding:12px 26px;border-radius:999px;cursor:pointer">فتح المعاينة الخاصة</button>
			</form>
		<?php endif; ?>
		</div>
	</div>
	<?php
}

if ( is_admin() ) {
	add_action( 'admin_menu', static function () {
		if ( allowed() ) {
			add_management_page( 'معاينة أثيلة', 'معاينة أثيلة', 'manage_options', 'atheela-sandbox', __NAMESPACE__ . '\\tools_screen' );
		}
	} );
	add_action( 'admin_post_' . PREVIEW, static function () {
		require_request( PREVIEW, false );
		render();
		exit;
	} );
	add_action( 'admin_post_' . QUOTE, static function () {
		require_request( QUOTE, true );
		$request = new WP_REST_Request();
		$request->set_query_params( [ 'items' => wp_unslash( $_POST['items'] ?? '' ) ] );
		send_json_response( quote( $request ) );
	} );
	add_action( 'admin_post_' . CATALOG, static function () {
		require_request( CATALOG, true );
		send_json_response( catalog_response() );
	} );
}

/** This storefront supports whole retail units of in-stock, simple products. */
function available_units( \WC_Product $product, int $cap ): int {
	if ( ! $product->is_purchasable() || ! $product->is_in_stock() || $product->is_on_backorder( 1 ) ||
		1.0 !== (float) $product->get_min_purchase_quantity() ||
		( method_exists( $product, 'get_purchase_quantity_step' ) && 1.0 !== (float) $product->get_purchase_quantity_step() )
	) {
		return 0;
	}
	$max = (int) $product->get_max_purchase_quantity();
	if ( $max >= 0 ) {
		$cap = min( $cap, $max );
	}
	if ( $product->managing_stock() ) {
		$cap = min( $cap, (int) $product->get_stock_quantity() - (int) wc_get_held_stock_quantity( $product ) );
	}
	return max( 0, min( 99, $cap ) );
}

/** Reject unsupported precision and prices outside this slice's integer range. */
function minor( $value ): ?int {
	$raw = (string) $value;
	if ( ! preg_match( '/^\d{1,9}(?:\.\d{1,2}0*)?$/D', $raw ) ) {
		return null;
	}
	return (int) str_replace( '.', '', wc_format_decimal( $raw, 2 ) );
}

function row( $p ): ?array {
	if ( ! $p instanceof \WC_Product || ! $p->is_type( 'simple' ) || 'publish' !== $p->get_status()
		|| '' !== get_post_field( 'post_password', $p->get_id(), 'raw' )
		|| ! in_array( $p->get_catalog_visibility(), [ 'visible', 'catalog' ], true )
		|| ! $p->is_visible() ) {
		return null;
	}
	$price = minor( $p->get_price() );
	$max   = available_units( $p, 9 );
	if ( null === $price || ! $max ) {
		return null;
	}
	$regular = $p->is_on_sale() ? minor( $p->get_regular_price() ) : $price;
	return [
		'id'      => $p->get_id(),
		'name'    => wp_strip_all_tags( $p->get_name() ),
		'price'   => $price,
		'regular' => $regular ?? $price,
		'max'     => $max,
	];
}

function placeholder_url(): string {
	$home = trailingslashit( home_url() );
	$wc   = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'woocommerce_thumbnail' ) : '';
	if ( is_string( $wc ) && str_starts_with( $wc, $home ) ) {
		return esc_url_raw( $wc );
	}
	return esc_url_raw( WC()->plugin_url() . '/assets/images/placeholder.webp' );
}

function local_image( int $attachment_id, array $sizes, string $fallback ): string {
	if ( $attachment_id <= 0 ) {
		return $fallback;
	}
	$home = trailingslashit( home_url() );
	foreach ( $sizes as $size ) {
		$url = wp_get_attachment_image_url( $attachment_id, $size );
		if ( is_string( $url ) && str_starts_with( $url, $home ) ) {
			return esc_url_raw( $url );
		}
	}
	return $fallback;
}

function catalog(): array {
	$data        = [];
	$placeholder = placeholder_url();
	$max_pages   = 4;
	for ( $page = 1; $page <= $max_pages && count( $data ) < LIMIT; $page++ ) {
		$products = wc_get_products( [
			'type'         => 'simple',
			'status'       => 'publish',
			'stock_status' => 'instock',
			'limit'        => LIMIT,
			'page'         => $page,
			'orderby'      => [ 'menu_order' => 'ASC', 'ID' => 'ASC' ],
			'order'        => 'ASC',
		] );
		if ( ! $products ) {
			break;
		}
		foreach ( $products as $p ) {
			if ( count( $data ) >= LIMIT ) {
				break;
			}
			$item = row( $p );
			if ( ! $item ) {
				continue;
			}
			$term_id  = $p->get_category_ids()[0] ?? 0;
			$term     = $term_id ? get_term( $term_id, 'product_cat' ) : null;
			$image_id = (int) $p->get_image_id();
			$thumb    = local_image( $image_id, [ 'woocommerce_thumbnail', 'medium_large', 'large', 'full' ], $placeholder );
			$large    = local_image( $image_id, [ 'large', 'woocommerce_single', 'full' ], $thumb );
			$data[]   = $item + [
				'category'    => $term instanceof \WP_Term ? $term->name : 'منتجات',
				'description' => wp_strip_all_tags( strip_shortcodes( $p->get_short_description() ?: $p->get_description() ) ),
				'thumb'       => $thumb,
				'image'       => $large,
			];
		}
		if ( count( $products ) < LIMIT ) {
			break;
		}
	}
	return $data;
}

function catalog_response(): WP_REST_Response|WP_Error {
	if ( ! ready() ) {
		return new WP_Error( 'unavailable', 'تعذّر تحديث المنتجات حاليًا.', [ 'status' => 503 ] );
	}
	return new WP_REST_Response(
		[ 'currency' => 'SAR', 'taxNote' => tax_note(), 'products' => catalog() ],
		200,
		[ 'Cache-Control' => 'private, no-store, max-age=0' ]
	);
}

function invalid(): WP_Error {
	return new WP_Error( 'bad_items', 'راجعي المنتجات والكميات في السلة.', [ 'status' => 400 ] );
}

// Read-only, admin-only catalog prices. No session, order, stock reservation or client-supplied prices.
function quote( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	if ( ! ready() ) {
		return new WP_Error( 'unavailable', 'تعذّر التحقق من الأسعار حاليًا.', [ 'status' => 503 ] );
	}
	$items = $request->get_query_params()['items'] ?? '';
	if ( ! is_string( $items ) || strlen( $items ) > LIMIT * 14 || '' === $items ) {
		return invalid();
	}
	$pairs = explode( ',', $items );
	if ( count( $pairs ) > LIMIT ) {
		return invalid();
	}
	$seen  = [];
	$total = 0;
	$lines = [];
	foreach ( $pairs as $pair ) {
		if ( ! preg_match( '/^([1-9]\d{0,9}):([1-9])$/D', $pair, $m ) || isset( $seen[ $m[1] ] ) ) {
			return invalid();
		}
		$seen[ $m[1] ] = true;
		$qty           = (int) $m[2];
		$item          = row( wc_get_product( (int) $m[1] ) );
		if ( ! $item || $qty > $item['max'] ) {
			return new WP_Error( 'stock', 'تغيّر توفّر إحدى القطع أو كميتها. حدّثي المنتجات وراجعي السلة.', [ 'status' => 409 ] );
		}
		$amount  = $qty * $item['price'];
		$total  += $amount;
		$lines[] = $item + [ 'qty' => $qty, 'amount' => $amount ];
	}
	return new WP_REST_Response(
		[ 'currency' => 'SAR', 'lines' => $lines, 'total' => $total, 'shipping' => null ],
		200,
		[ 'Cache-Control' => 'private, no-store, max-age=0' ]
	);
}

function render(): void {
	send_security_headers();
	header( "Content-Security-Policy: default-src 'none'; script-src 'self'; connect-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'" );
	if ( ! ready() ) {
		wp_die( 'راجعي إعدادات الموقع التجريبي. يلزم WooCommerce بالريال السعودي ومنزلتين عشريتين.', '', [ 'response' => 503 ] );
	}
	$shop     = settings();
	$products = catalog();
	$feature  = $products[0] ?? null;
	$view     = stristr( (string) file_get_contents( __DIR__ . '/view.php' ), '<!doctype html>' );
	$data     = wp_json_encode( [
		'name'         => $shop['name'],
		'products'     => $products,
		'quote'        => endpoint( QUOTE ),
		'nonce'        => wp_create_nonce( QUOTE ),
		'catalog'      => endpoint( CATALOG ),
		'catalogNonce' => wp_create_nonce( CATALOG ),
		'taxNote'      => tax_note(),
		'scope'        => 'atheela:sandbox:' . get_current_blog_id() . ':' . get_current_user_id() . ':' . $shop['label'],
	], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	if ( ! $view || ! $data ) {
		wp_die( 'تعذّر تحميل واجهة المختبر.', '', [ 'response' => 503 ] );
	}
	$tokens = '';
	foreach ( [ 'night', 'ink', 'pink', 'paper', 'accent' ] as $key ) {
		if ( isset( $shop['colors'][ $key ] ) ) {
			$tokens .= '--' . $key . ':' . $shop['colors'][ $key ] . ';';
		}
	}
	// The template is read as text. Replace its escaped slots once, never evaluate merchant data.
	echo strtr( $view, [
		'{{ver}}'      => rawurlencode( VERSION ),
		'{{name}}'     => esc_html( $shop['name'] ),
		'{{label}}'    => esc_html( $shop['label'] ),
		'{{category}}' => esc_html( $shop['category'] ),
		'{{night}}'    => esc_attr( $shop['colors']['night'] ),
		'{{colors}}'   => $tokens,
		'{{base}}'     => esc_url( plugin_dir_url( __FILE__ ) ),
		'{{store}}'    => $data,
		'{{feature}}'  => esc_url( $feature['image'] ?? placeholder_url() ),
		'{{empty}}'    => $feature ? '' : 'hidden',
	] );
}
