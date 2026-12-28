<?php
/**
 * Ring sizes for simple products: required size selector, cart/order meta,
 * loop buttons redirect to the product page, and size-guide integration.
 * Per-product override in Product data → General.
 */
if (!defined('ABSPATH')) { exit; }

/** Sizes for a product, or [] if no size selection is needed. */
function rux_product_sizes($product): array {
    if (!rux_on('ringsize')) { return array(); }
    if (is_numeric($product)) { $product = wc_get_product((int) $product); }
    if (!$product instanceof WC_Product || $product->is_type('variable')) { return array(); }
    $base = $product->get_parent_id() ? wc_get_product($product->get_parent_id()) : $product;
    if (!$base instanceof WC_Product) { return array(); }
    $mode = (string) $base->get_meta('_rux_size_mode');
    if ($mode === 'off') { return array(); }
    $needs = ($mode === 'on');
    if (!$needs) {
        $haystack = mb_strtolower($base->get_name() . ' ' . $base->get_slug());
        foreach (wc_get_product_terms($base->get_id(), 'product_cat') as $term) { $haystack .= ' ' . mb_strtolower($term->name . ' ' . $term->slug); }
        foreach (array_filter(array_map('trim', explode(',', (string) rux_opt('ring_keywords', '')))) as $kw) {
            $kw = mb_strtolower($kw);
            // Category names like "أساور وخواتم" also contain bracelets — only match product name/slug for those.
            if ($kw !== '' && (mb_strpos(mb_strtolower($base->get_name() . ' ' . $base->get_slug()), $kw) !== false)) { $needs = true; break; }
        }
    }
    if (!$needs) { return array(); }
    $list = trim((string) $base->get_meta('_rux_sizes'));
    if ($list === '') { $list = (string) rux_opt('ring_sizes', '5,6,7,8,9'); }
    return array_values(array_filter(array_map('trim', explode(',', $list)), 'strlen'));
}

/* ---------- Admin field ---------- */
add_action('woocommerce_product_options_general_product_data', static function () {
    echo '<div class="options_group">';
    woocommerce_wp_select(array(
        'id' => '_rux_size_mode', 'label' => 'اختيار المقاس (رونق)',
        'options' => array('' => 'تلقائي (للخواتم)', 'on' => 'مطلوب دائماً', 'off' => 'غير مطلوب'),
        'desc_tip' => true, 'description' => 'تلقائي: يُطلب المقاس إذا احتوى اسم المنتج على «خاتم».',
    ));
    woocommerce_wp_text_input(array(
        'id' => '_rux_sizes', 'label' => 'المقاسات المتاحة', 'placeholder' => (string) rux_opt('ring_sizes', '5,6,7,8,9'),
        'desc_tip' => true, 'description' => 'مفصولة بفواصل. اتركيه فارغاً للقيمة العامة.',
    ));
    echo '</div>';
});
add_action('woocommerce_admin_process_product_object', static function ($product) {
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the product save nonce.
    $mode = isset($_POST['_rux_size_mode']) ? sanitize_key(wp_unslash($_POST['_rux_size_mode'])) : '';
    $sizes = isset($_POST['_rux_sizes']) ? sanitize_text_field(wp_unslash($_POST['_rux_sizes'])) : '';
    // phpcs:enable
    $product->update_meta_data('_rux_size_mode', in_array($mode, array('on', 'off'), true) ? $mode : '');
    $product->update_meta_data('_rux_sizes', $sizes);
});

/* ---------- Product page selector ---------- */
add_action('woocommerce_before_add_to_cart_button', static function () {
    global $product;
    $sizes = rux_product_sizes($product);
    if (!$sizes) { return; }
    $current = isset($_REQUEST['rux_size']) ? sanitize_text_field(wp_unslash($_REQUEST['rux_size'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    echo '<div class="rux-size" role="group" aria-labelledby="rux-size-legend" data-rux-size>';
    echo '<div class="rux-size-head" id="rux-size-legend"><span>المقاس <span class="rux-req" aria-hidden="true">*</span></span><span class="rux-size-current" data-rux-size-current></span></div>';
    echo '<div class="rux-size-options" role="radiogroup" aria-label="اختاري المقاس">';
    foreach ($sizes as $i => $s) {
        $id = 'rux-size-' . $i;
        echo '<input type="radio" class="rux-size-input" id="' . esc_attr($id) . '" name="rux_size" value="' . esc_attr($s) . '"' . checked($current, $s, false) . ($i === 0 ? ' required' : '') . '><label for="' . esc_attr($id) . '">' . esc_html($s) . '</label>';
    }
    echo '</div><p class="rux-size-hint" data-rux-size-hint>لا تعرفين مقاسكِ؟ استخدمي «دليل المقاسات».</p></div>';
}, 6);

/* ---------- Validation (classic + Store API) ---------- */
add_filter('woocommerce_add_to_cart_validation', static function ($passed, $product_id, $qty, $variation_id = 0) {
    $sizes = rux_product_sizes($variation_id ?: $product_id);
    if (!$sizes) { return $passed; }
    $size = isset($_REQUEST['rux_size']) ? sanitize_text_field(wp_unslash($_REQUEST['rux_size'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ($size === '' || !in_array($size, $sizes, true)) {
        wc_add_notice('اختاري المقاس قبل الإضافة إلى السلة.', 'error');
        return false;
    }
    return $passed;
}, 20, 4);

add_action('woocommerce_store_api_validate_add_to_cart', static function ($product, $request) {
    $sizes = rux_product_sizes($product);
    if (!$sizes) { return; }
    $data = method_exists($request, 'get_param') ? (array) $request->get_param('rux') : array();
    $size = isset($data['size']) ? sanitize_text_field((string) $data['size']) : '';
    if ($size === '' || !in_array($size, $sizes, true)) {
        throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('rux_size_required', 'اختاري المقاس من صفحة المنتج قبل الإضافة إلى السلة.', 400);
    }
}, 10, 2);

/* ---------- Cart & order meta ---------- */
add_filter('woocommerce_add_cart_item_data', static function ($data, $product_id, $variation_id) {
    if (!rux_product_sizes($variation_id ?: $product_id)) { return $data; }
    $size = isset($_REQUEST['rux_size']) ? sanitize_text_field(wp_unslash($_REQUEST['rux_size'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ($size !== '') { $data['rux_size'] = $size; }
    return $data;
}, 10, 3);

add_filter('woocommerce_get_item_data', static function ($items, $cart_item) {
    if (!empty($cart_item['rux_size'])) {
        $items[] = array('key' => 'المقاس', 'value' => esc_html((string) $cart_item['rux_size']));
    }
    return $items;
}, 10, 2);

add_action('woocommerce_checkout_create_order_line_item', static function ($item, $key, $values) {
    if (!empty($values['rux_size'])) { $item->add_meta_data('المقاس', (string) $values['rux_size'], true); }
}, 10, 3);

/* ---------- Loop / quick add: send sized products to the product page ---------- */
add_filter('woocommerce_product_add_to_cart_url', static function ($url, $product) {
    return rux_product_sizes($product) ? get_permalink($product->get_id()) : $url;
}, 99, 2);
add_filter('woocommerce_product_add_to_cart_text', static function ($text, $product) {
    return rux_product_sizes($product) ? 'اختاري المقاس' : $text;
}, 99, 2);
add_filter('woocommerce_product_supports', static function ($supports, $feature, $product) {
    if ($feature === 'ajax_add_to_cart' && rux_product_sizes($product)) { return false; }
    return $supports;
}, 99, 3);
add_filter('woocommerce_loop_add_to_cart_args', static function ($args, $product) {
    if (rux_product_sizes($product)) {
        $args['class'] = trim(str_replace(array('ajax_add_to_cart', 'add_to_cart_button'), '', (string) ($args['class'] ?? ''))) . ' rux-choose-size';
        $args['attributes']['aria-label'] = 'اختاري مقاس ' . wp_strip_all_tags($product->get_name());
        $args['attributes']['data-rux-sized'] = '1';
    }
    return $args;
}, 99, 2);
