<?php
/**
 * Checkout & Cart Gifting:
 * - Saudi-friendly checkout fields: required validated mobile, optional postcode, short national address.
 * - Cart-page Gift Wrap + Gift Card Note + "Hide price from printed invoice" synced with engine session keys.
 */
if (!defined('ABSPATH')) { exit; }

/* ------------------------------------------------------------------ *
 * 1. Gift Wrap + Gift Card Note + Hide Invoice Price on Cart & Checkout
 * ------------------------------------------------------------------ */
function rux_gift_fee_amount(): float {
    if (function_exists('sf_rawnaq_gift_wrap_fee')) {
        return (float) sf_rawnaq_gift_wrap_fee();
    }
    return (float) apply_filters('sf_rawnaq_gift_wrap_fee', 15.0);
}

// Fallback fee calculation only if the engine hasn't already added it.
add_action('woocommerce_cart_calculate_fees', static function ($cart = null) {
    if (is_admin() && !defined('DOING_AJAX')) { return; }
    if (function_exists('sf_rawnaq_gift_wrap_fee')) { return; }
    if (!$cart || !function_exists('WC') || !WC()->session || WC()->session->get('sf_gift_wrap') !== 'yes') { return; }
    $fee = rux_gift_fee_amount();
    if ($fee > 0) {
        $cart->add_fee('تغليف إهداء مخملي + بطاقة', $fee, false);
    }
}, 25);

add_action('wc_ajax_rux_gift_prefs', static function () {
    check_ajax_referer('rux_gift_prefs', 'nonce');
    if (!function_exists('WC') || !WC()->session) {
        wp_send_json_error();
    }
    $wrap = !empty($_POST['gift_wrap']) ? 'yes' : 'no';
    $hide = !empty($_POST['hide_price']) ? 'yes' : 'no';
    $note = isset($_POST['gift_note']) ? sanitize_text_field(wp_unslash((string) $_POST['gift_note'])) : '';
    if (function_exists('mb_substr')) {
        $note = mb_substr($note, 0, 140);
    } else {
        $note = substr($note, 0, 140);
    }
    WC()->session->set('sf_gift_wrap', $wrap);
    WC()->session->set('sf_gift_note', $note);
    WC()->session->set('rux_hide_price', $hide);
    if (WC()->cart) {
        WC()->cart->calculate_totals();
    }
    wp_send_json_success(array('gift_wrap' => $wrap, 'hide_price' => $hide));
});

add_action('woocommerce_before_cart_totals', static function () {
    if (!rux_on('polish') || !function_exists('WC') || !WC()->session) { return; }
    $fee = rux_gift_fee_amount();
    if ($fee < 0) { return; }
    $cur = function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : 'ر.س';
    $checked = (WC()->session->get('sf_gift_wrap') === 'yes');
    $hide = (WC()->session->get('rux_hide_price') === 'yes');
    $note = (string) WC()->session->get('sf_gift_note', '');
    $fee_label = $fee > 0 ? (' (+' . number_format_i18n($fee, 0) . ' ' . $cur . ')') : ' (مجاناً)';
    $ajax_url = class_exists('WC_AJAX') ? WC_AJAX::get_endpoint('rux_gift_prefs') : home_url('/?wc-ajax=rux_gift_prefs');
    $nonce = wp_create_nonce('rux_gift_prefs');

    echo '<div class="rux-cart-gift" dir="rtl" data-rux-gift-box data-ajax="' . esc_url($ajax_url) . '" data-nonce="' . esc_attr($nonce) . '">';
    echo '<label class="rux-gift-toggle"><input type="checkbox" data-rux-gift-wrap' . ($checked ? ' checked' : '') . '>';
    echo '<span><strong>تغليف إهداء مخملي فاخر + بطاقة إهداء</strong>' . esc_html($fee_label) . '</span></label>';
    echo '<div class="rux-gift-extra" data-rux-gift-extra' . ($checked ? '' : ' hidden') . '>';
    echo '<label class="rux-gift-note-label" for="rux-cart-gift-note">عبارة بطاقة الإهداء (اختياري)</label>';
    echo '<input type="text" id="rux-cart-gift-note" data-rux-gift-note maxlength="140" value="' . esc_attr($note) . '" placeholder="مثال: كل عام وأنتِ بأجمل إشراقة…">';
    echo '<label class="rux-gift-hide"><input type="checkbox" data-rux-hide-price' . ($hide ? ' checked' : '') . '><span>إخفاء الأسعار من الفاتورة المرفقة مع الشحنة</span></label>';
    echo '</div></div>';
}, 5);

// Add "Hide prices from printed invoice" option on Checkout too.
add_action('woocommerce_after_order_notes', static function () {
    if (!rux_on('polish')) { return; }
    $hide = (function_exists('WC') && WC()->session && WC()->session->get('rux_hide_price') === 'yes');
    echo '<div class="rux-checkout-hide-price" dir="rtl"><label><input type="checkbox" name="rux_hide_price" id="rux_hide_price" value="1"' . ($hide ? ' checked' : '') . '><span>طلب هدية: إخفاء الأسعار من الفاتورة المرفقة مع الشحنة</span></label></div>';
}, 12);

add_action('woocommerce_checkout_update_order_review', static function ($post_data = '') {
    if (!function_exists('WC') || !WC()->session) { return; }
    parse_str((string) $post_data, $parsed);
    WC()->session->set('rux_hide_price', !empty($parsed['rux_hide_price']) ? 'yes' : 'no');
}, 12);

/* ------------------------------------------------------------------ *
 * 2. Saudi Checkout Localization
 * ------------------------------------------------------------------ */
if (!rux_on('checkout')) { return; }

function rux_normalize_digits(string $v): string {
    $v = strtr($v, array(
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ));
    return preg_replace('/\D+/', '', $v);
}

/** Returns canonical 05XXXXXXXX or '' if not a valid Saudi mobile. */
function rux_sa_mobile(string $raw): string {
    $d = rux_normalize_digits($raw);
    if (strpos($d, '00966') === 0) { $d = substr($d, 5); }
    elseif (strpos($d, '966') === 0) { $d = substr($d, 3); }
    if (strpos($d, '0') === 0) { $d = substr($d, 1); }
    return preg_match('/^5\d{8}$/', $d) ? '0' . $d : '';
}

add_filter('woocommerce_billing_fields', static function ($fields) {
    if (isset($fields['billing_phone'])) {
        $fields['billing_phone']['required'] = true;
        $fields['billing_phone']['label'] = 'رقم الجوال';
        $fields['billing_phone']['placeholder'] = '05XXXXXXXX';
        $fields['billing_phone']['type'] = 'tel';
        $fields['billing_phone']['custom_attributes'] = array_merge(
            (array) ($fields['billing_phone']['custom_attributes'] ?? array()),
            array('inputmode' => 'tel', 'autocomplete' => 'tel', 'dir' => 'ltr')
        );
        $fields['billing_phone']['description'] = 'لتنسيق التوصيل وإرسال رقم التتبّع.';
    }
    if (isset($fields['billing_postcode'])) {
        $fields['billing_postcode']['required'] = false;
    }
    $prio = isset($fields['billing_address_2']['priority']) ? (int) $fields['billing_address_2']['priority'] + 1 : 61;
    $fields['billing_short_address'] = array(
        'label'       => 'العنوان الوطني المختصر',
        'placeholder' => 'مثال: RRRD2929 (اختياري)',
        'required'    => false,
        'class'       => array('form-row-wide'),
        'priority'    => $prio,
        'custom_attributes' => array('dir' => 'ltr', 'maxlength' => '8', 'autocapitalize' => 'characters'),
        'description' => 'يُسرّع التوصيل. تجدينه في تطبيق «سُبل» أو العنوان الوطني.',
    );
    return $fields;
}, 9999);

// Ensure WooCommerce 9+/11+ CartCheckoutUtils::get_phone_field_visibility() treats phone as required.
add_filter('pre_option_woocommerce_checkout_phone_field', static function () {
    return 'required';
}, 99);

// WooCommerce address-i18n.js overwrites label & required state per country on load; patch default & SA.
add_filter('woocommerce_get_country_locale_default', static function ($default) {
    $default['phone']['required'] = true;
    $default['phone']['hidden'] = false;
    $default['phone']['label'] = 'رقم الجوال';
    return $default;
}, 9999);

add_filter('woocommerce_get_country_locale', static function ($locale) {
    $locale['SA']['postcode']['required'] = false;
    $locale['SA']['postcode']['hidden'] = false;
    $locale['SA']['postcode']['label'] = 'الرمز البريدي';
    $locale['SA']['phone']['required'] = true;
    $locale['SA']['phone']['hidden'] = false;
    $locale['SA']['phone']['label'] = 'رقم الجوال';
    return $locale;
}, 9999);

add_action('woocommerce_after_checkout_validation', static function ($data, $errors) {
    $country = (string) ($data['billing_country'] ?? '');
    $phone = (string) ($data['billing_phone'] ?? '');
    if ($phone !== '' && $country === 'SA' && rux_sa_mobile($phone) === '') {
        $errors->add('validation', '<strong>رقم الجوال</strong> غير صحيح. أدخليه بصيغة 05XXXXXXXX.', array('id' => 'billing_phone'));
    }
    $short = strtoupper(preg_replace('/\s+/', '', (string) ($data['billing_short_address'] ?? '')));
    if ($short !== '' && !preg_match('/^[A-Z]{4}\d{4}$/', $short)) {
        $errors->add('validation', '<strong>العنوان الوطني المختصر</strong> يتكوّن من 4 أحرف إنجليزية و4 أرقام، مثل RRRD2929.', array('id' => 'billing_short_address'));
    }
}, 20, 2);

// Store canonical values (HPOS-safe).
add_action('woocommerce_checkout_create_order', static function ($order, $data) {
    if (!$order instanceof WC_Order) { return; }
    if (($data['billing_country'] ?? '') === 'SA') {
        $m = rux_sa_mobile((string) $order->get_billing_phone());
        if ($m !== '') { $order->set_billing_phone($m); }
    }
    $short = strtoupper(preg_replace('/\s+/', '', (string) ($data['billing_short_address'] ?? '')));
    if ($short !== '') { $order->update_meta_data('_billing_short_address', $short); }
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce checkout process.
    $hide_post = !empty($_POST['rux_hide_price']);
    $hide_sess = (function_exists('WC') && WC()->session && WC()->session->get('rux_hide_price') === 'yes');
    if ($hide_post || $hide_sess) {
        $order->update_meta_data('_rux_hide_invoice_price', 'yes');
    }
    if (function_exists('WC') && WC()->session) {
        WC()->session->__unset('rux_hide_price');
    }
}, 20, 2);

// Show the short address and gift-invoice notice to the store owner.
add_action('woocommerce_admin_order_data_after_billing_address', static function ($order) {
    if (!$order instanceof WC_Order) { return; }
    $short = (string) $order->get_meta('_billing_short_address');
    if ($short !== '') {
        echo '<p><strong>العنوان الوطني المختصر:</strong> <bdi>' . esc_html($short) . '</bdi></p>';
    }
    if ($order->get_meta('_rux_hide_invoice_price') === 'yes') {
        echo '<p style="color:#780C36"><strong>تنبيه هدية:</strong> طلب إخفاء الأسعار من الفاتورة المرفقة مع الشحنة.</p>';
    }
});
