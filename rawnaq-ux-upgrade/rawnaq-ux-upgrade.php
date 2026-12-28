<?php
/**
 * Plugin Name: رونق — ترقية تجربة المتجر (Rawnaq UX Upgrade)
 * Description: طبقة تحسينات مستقلة فوق محرك رونق: شريط إعلانات، واتساب، صفحات السياسات، اختيار مقاس الخواتم، حقول دفع سعودية، شارات ثقة، أقسام رئيسية إضافية، وإصلاحات واجهة وإمكانية وصول. لا تعدّل ملفات المحرك.
 * Version: 1.2.1
 * Author: Rawnaq Commerce
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * Text Domain: rawnaq-ux-upgrade
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) { exit; }

define('RUX_VERSION', '1.2.1');
define('RUX_FILE', __FILE__);
define('RUX_DIR', plugin_dir_path(__FILE__));
define('RUX_URL', plugin_dir_url(__FILE__));

// HPOS + Cart/Checkout blocks compatibility declaration.
add_action('before_woocommerce_init', static function () {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

/**
 * Default options. Engine config (sf_cfg) is used as a fallback where available,
 * so the plugin adapts to whichever Rawnaq engine version is installed.
 */
function rux_defaults(): array {
    $engine_wa = function_exists('sf_cfg') ? (string) sf_cfg('brand.whatsapp_number', '') : '';
    $threshold = function_exists('sf_cfg') ? (float) sf_cfg('features.free_shipping_threshold', 250) : 250;
    $threshold = (float) apply_filters('sf_free_shipping_threshold', $threshold);
    return array(
        'm_announce'   => 1,
        'm_whatsapp'   => 1,
        'm_home'       => 1,
        'm_ringsize'   => 1,
        'm_checkout'   => 1,
        'm_trust'      => 1,
        'm_polish'     => 1,
        'announcements'=> implode("\n", array(
            $threshold > 0 ? 'شحن مجاني للطلبات فوق ' . rux_num($threshold) . ' ر.س' : 'شحن سريع داخل المملكة',
            'تغليف مخملي فاخر جاهز للإهداء',
            'استبدال مرن خلال 7 أيام',
        )),
        'whatsapp'     => preg_replace('/\D+/', '', $engine_wa),
        'wa_message'   => 'مرحباً رونق، أحتاج مساعدة في اختيار قطعة.',
        'instagram'    => '',
        'snapchat'     => '',
        'tiktok'       => '',
        'x'            => '',
        'email'        => (string) get_option('woocommerce_email_from_address', ''),
        'cr_label'     => 'السجل التجاري',
        'cr_number'    => '',
        'verify_url'   => '',
        'badges'       => array('mada', 'applepay', 'visa', 'mastercard'),
        'delivery'     => 'التوصيل خلال 1–3 أيام عمل داخل المملكة',
        'ring_sizes'   => '5,6,7,8,9',
        'ring_keywords'=> 'خاتم,خواتم,ring',
        'story_title'  => 'حكاية رونق',
        'story_text'   => 'نختار كل قطعة في رونق لتعيش معكِ طويلاً: طلاء ذهبي عيار 18 مقاوم للتأكسد، لؤلؤ ناعم وكريستال مختار بعناية، وعلبة مخملية تجعل كل طلب هديةً جاهزة — لكِ أو لمن تحبّين.',
        'story_image'  => 0,
    );
}

function rux_num($n): string {
    $n = (float) $n;
    return (floor($n) == $n) ? (string) (int) $n : number_format($n, 2, '.', '');
}

function rux_opts(bool $refresh = false): array {
    if ($refresh || !isset($GLOBALS['rux_opts_cache']) || !is_array($GLOBALS['rux_opts_cache'])) {
        $saved = get_option('rux_options', array());
        $GLOBALS['rux_opts_cache'] = array_merge(rux_defaults(), is_array($saved) ? $saved : array());
    }
    return $GLOBALS['rux_opts_cache'];
}

add_action('update_option_rux_options', static function () { unset($GLOBALS['rux_opts_cache']); });
add_action('add_option_rux_options', static function () { unset($GLOBALS['rux_opts_cache']); });
add_action('delete_option_rux_options', static function () { unset($GLOBALS['rux_opts_cache']); });

function rux_opt(string $key, $default = '') {
    $o = rux_opts();
    return array_key_exists($key, $o) ? $o[$key] : $default;
}

function rux_on(string $module): bool {
    return (bool) rux_opt('m_' . $module, 0);
}

function rux_wa_url(string $message = ''): string {
    $num = preg_replace('/\D+/', '', (string) rux_opt('whatsapp', ''));
    if ($num === '') { return ''; }
    if (strpos($num, '05') === 0 && strlen($num) === 10) { $num = '966' . substr($num, 1); }
    $msg = $message !== '' ? $message : (string) rux_opt('wa_message', '');
    return 'https://wa.me/' . rawurlencode($num) . ($msg !== '' ? '?text=' . rawurlencode($msg) : '');
}

add_action('plugins_loaded', static function () {
    require_once RUX_DIR . 'includes/admin.php';
    if (!class_exists('WooCommerce')) { return; }
    require_once RUX_DIR . 'includes/storefront.php';
    require_once RUX_DIR . 'includes/home.php';
    require_once RUX_DIR . 'includes/checkout.php';
    require_once RUX_DIR . 'includes/ring-size.php';
}, 20);

add_action('wp_head', static function () {
    if (is_admin()) { return; }
    echo "<style id=\"rux-layer-order\">@layer ruxTop, rawnaqFlow, rawnaqAtelier;</style>\n";
}, 1);

add_action('wp_enqueue_scripts', static function () {
    if (is_admin()) { return; }
    wp_enqueue_style('rux-store', RUX_URL . 'assets/rux.css', array(), RUX_VERSION);
    wp_enqueue_script('rux-store', RUX_URL . 'assets/rux.js', array(), RUX_VERSION, array('in_footer' => true, 'strategy' => 'defer'));
    wp_localize_script('rux-store', 'RUX', array(
        'polish' => rux_on('polish') ? 1 : 0,
    ));
}, 99);

add_action('admin_enqueue_scripts', static function () {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash((string) $_GET['page'])) : '';
    if (!in_array($page, array('rux-settings', 'snr-owner'), true)) { return; }
    wp_enqueue_style('rux-admin', RUX_URL . 'assets/rux-admin.css', array(), RUX_VERSION);
    wp_enqueue_script('rux-admin', RUX_URL . 'assets/rux-admin.js', array(), RUX_VERSION, array('in_footer' => true, 'strategy' => 'defer'));
    wp_localize_script('rux-admin', 'RUX_ADMIN', array(
        'upgradeUrl' => admin_url('admin.php?page=rux-settings'),
        'ownerUrl'   => admin_url('admin.php?page=snr-owner'),
    ));
}, 99);

// Fix broken `snr_tab=commercial` link from engine Plugins action row -> `tab=commercial`.
add_action('admin_init', static function () {
    // phpcs:disable WordPress.Security.NonceVerification.Recommended
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash((string) $_GET['page'])) : '';
    $snr_tab = isset($_GET['snr_tab']) ? sanitize_key(wp_unslash((string) $_GET['snr_tab'])) : '';
    // phpcs:enable
    if ($page === 'snr-owner' && $snr_tab !== '' && !isset($_GET['tab'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        wp_safe_redirect(add_query_arg(array('page' => 'snr-owner', 'tab' => $snr_tab), admin_url('admin.php')));
        exit;
    }
});

register_activation_hook(__FILE__, static function () {
    if (get_option('rux_options') === false) {
        add_option('rux_options', array(), '', false);
    }
});
