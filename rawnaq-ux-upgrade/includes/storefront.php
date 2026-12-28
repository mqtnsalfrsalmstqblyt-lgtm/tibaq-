<?php
/**
 * Storefront layer: announcement bar, WhatsApp, footer trust/contact, policy dedupe,
 * payment trust badges, stock wording, related products fill, 404 cleanup, schema, copy fixes.
 */
if (!defined('ABSPATH')) { exit; }

function rux_icon(string $name): string {
    $p = array(
        'wa'    => '<path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.8-1.2 2.2 2.2 0 0 0 .1-1.2c0-.1-.2-.2-.4-.3Z" fill="currentColor"/>',
        'gem'   => '<path d="M6 3h12l3 6-9 12L3 9l3-6Zm-.6 6h13.2M9 3l3 18 3-18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
        'gift'  => '<path d="M3 9h18v4H3zM5 13h14v8H5zM12 9v12M12 9S10 4 7.5 5 9 9 12 9Zm0 0s2-5 4.5-4S15 9 12 9Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
        'swap'  => '<path d="M4 8h13l-3-3M20 16H7l3 3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'lock'  => '<path d="M6 10h12v10H6zM8.5 10V7a3.5 3.5 0 0 1 7 0v3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
        'truck' => '<path d="M2 6h11v10H2zM13 9h4l3 3v4h-7M6 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm11 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
        'shield'=> '<path d="M12 3 4 6v6c0 4.5 3.4 8.2 8 9 4.6-.8 8-4.5 8-9V6l-8-3Zm-3 9 2 2 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'ig'    => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="17.5" cy="6.5" r="1.1" fill="currentColor"/>',
        'snap'  => '<path d="M12 3c3 0 5 2.2 5 5v2.2l1.6-.4c.6 0 .9.7.4 1.1l-1.9 1.2c.7 2 2.2 3.2 3.9 3.6-.3.8-1.4 1.1-2.6 1.2l-.4 1.3c-1.2-.3-2.3 0-3.2.7-1.5 1-2.1 1-3.6 0-.9-.7-2-1-3.2-.7l-.4-1.3c-1.2-.1-2.3-.4-2.6-1.2 1.7-.4 3.2-1.6 3.9-3.6L5 10.9c-.5-.4-.2-1.1.4-1.1l1.6.4V8c0-2.8 2-5 5-5Z" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>',
        'tt'    => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3-3.46M14 3c.5 2.6 2.3 4.3 5 4.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>',
        'x'     => '<path d="M4 4l16 16M20 4 4 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>',
        'mail'  => '<path d="M3 6h18v12H3zM3 7l9 6 9-6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
    );
    return '<svg class="rux-ico" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">' . ($p[$name] ?? '') . '</svg>';
}

/* ------------------------------------------------------------------ *
 * 1. Announcement bar (rotating, dismissible per session).
 * ------------------------------------------------------------------ */
add_action('wp_body_open', static function () {
    if (!rux_on('announce') || is_checkout()) { return; }
    $lines = array_values(array_filter(array_map('trim', explode("\n", (string) rux_opt('announcements', '')))));
    if (!$lines) { return; }
    echo '<div class="rux-announce" role="region" aria-label="عروض المتجر" data-rux-announce hidden><div class="rux-announce-track" aria-live="polite">';
    foreach ($lines as $i => $line) {
        echo '<p class="rux-announce-item' . ($i === 0 ? ' is-active' : '') . '"' . ($i === 0 ? '' : ' aria-hidden="true"') . '><span aria-hidden="true">✦</span> ' . esc_html($line) . '</p>';
    }
    echo '</div><button type="button" class="rux-announce-close" data-rux-announce-close aria-label="إخفاء شريط العروض">×</button></div>';
}, 5);

/* ------------------------------------------------------------------ *
 * 2. Floating WhatsApp button (context-aware message, single-instance).
 * ------------------------------------------------------------------ */
add_filter('body_class', static function ($classes) {
    if (rux_on('whatsapp') && !is_checkout() && rux_wa_url() !== '') {
        $classes[] = 'rux-has-wa-float';
    }
    return $classes;
});

add_action('wp_footer', static function () {
    if (!rux_on('whatsapp') || is_checkout()) { return; }
    $msg = (string) rux_opt('wa_message', '');
    if (function_exists('is_product') && is_product()) {
        $msg = 'مرحباً رونق، أستفسر عن: ' . wp_strip_all_tags(get_the_title()) . ' — ' . get_permalink();
    }
    $url = rux_wa_url($msg);
    if ($url === '') { return; }
    echo '<a class="rux-wa-float" href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer" aria-label="تواصلي معنا عبر واتساب">' . rux_icon('wa') . '<span class="rux-wa-label">واتساب</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}, 30);

/* ------------------------------------------------------------------ *
 * 3. Footer: policies + contact + social + trust/CR band.
 *    Rendered once; JS moves it into the engine footer when present.
 * ------------------------------------------------------------------ */
function rux_social_links(): array {
    $map = array('instagram' => array('إنستقرام', 'ig'), 'snapchat' => array('سناب شات', 'snap'), 'tiktok' => array('تيك توك', 'tt'), 'x' => array('X', 'x'));
    $out = array();
    foreach ($map as $k => $meta) {
        $u = (string) rux_opt($k, '');
        if ($u !== '') { $out[] = array($u, $meta[0], $meta[1]); }
    }
    return $out;
}

add_action('wp_footer', static function () {
    $policies = rux_published_policy_links();
    $socials  = rux_on('whatsapp') ? rux_social_links() : array();
    $wa       = rux_on('whatsapp') ? rux_wa_url() : '';
    $email    = (string) rux_opt('email', '');
    $cr       = (string) rux_opt('cr_number', '');
    if (!$policies && !$socials && $wa === '' && $cr === '') { return; }
    echo '<template id="rux-footer-tpl">';
    if ($policies) {
        echo '<div class="rux-footer-links" data-rux-slot="links">';
        foreach ($policies as $title => $url) { echo '<a href="' . esc_url($url) . '">' . esc_html($title) . '</a>'; }
        echo '</div>';
    }
    echo '<div class="rux-footer-contact" data-rux-slot="contact">';
    if ($wa !== '' || $email !== '') {
        echo '<p class="rux-footer-title">خدمة العميلات</p>';
        if ($wa !== '') { echo '<a class="rux-footer-wa" href="' . esc_url($wa) . '" target="_blank" rel="noopener noreferrer">' . rux_icon('wa') . '<span>واتساب</span></a>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if ($email !== '') { echo '<a href="mailto:' . esc_attr($email) . '">' . rux_icon('mail') . '<span>' . esc_html($email) . '</span></a>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    if ($socials) {
        echo '<div class="rux-footer-social" aria-label="حسابات رونق">';
        foreach ($socials as $s) { echo '<a href="' . esc_url($s[0]) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr($s[1]) . '">' . rux_icon($s[2]) . '</a>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div>';
    }
    echo '</div>';
    $badges = rux_on('trust') ? rux_badges_html() : '';
    if ($cr !== '' || $badges !== '') {
        echo '<div class="rux-footer-trust" data-rux-slot="trust">' . $badges; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if ($cr !== '') {
            $label = esc_html((string) rux_opt('cr_label', 'السجل التجاري')) . ': <bdi>' . esc_html($cr) . '</bdi>';
            $vu = (string) rux_opt('verify_url', '');
            echo '<p class="rux-cr">' . rux_icon('shield') . ($vu !== '' ? '<a href="' . esc_url($vu) . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>' : '<span>' . $label . '</span>') . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        echo '</div>';
    }
    echo '</template>';
}, 25);

/** Fix duplicated "سياسة الخصوصية": WooCommerce terms page pointing at the privacy page. */
add_filter('woocommerce_get_terms_page_id', static function ($id) {
    $id = (int) $id;
    $privacy = (int) get_option('wp_page_for_privacy_policy', 0);
    if ($id > 0 && $id === $privacy) {
        $ours = (int) (rux_policy_pages()['rawnaq-terms'] ?? 0);
        return ($ours && get_post_status($ours) === 'publish') ? $ours : 0;
    }
    return $id;
}, 99);

/** [rux_contact] — contact card for the contact page. */
add_shortcode('rux_contact', static function () {
    $wa = rux_wa_url();
    $email = (string) rux_opt('email', '');
    ob_start();
    echo '<div class="rux-contact-card" dir="rtl">';
    if ($wa !== '') { echo '<a class="rux-btn rux-btn--wa" href="' . esc_url($wa) . '" target="_blank" rel="noopener noreferrer">' . rux_icon('wa') . ' تواصلي عبر واتساب</a>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    if ($email !== '') { echo '<a class="rux-btn rux-btn--ghost" href="mailto:' . esc_attr($email) . '">' . rux_icon('mail') . ' ' . esc_html($email) . '</a>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo '<p class="rux-contact-hours">نردّ على الرسائل يومياً من 10 صباحاً حتى 10 مساءً.</p></div>';
    return (string) ob_get_clean();
});

/* ------------------------------------------------------------------ *
 * 4. Trust: payment badges + secure note + delivery estimate.
 * ------------------------------------------------------------------ */
function rux_badges_html(): string {
    $labels = rux_badge_labels();
    $sel = array_values(array_intersect(array_keys($labels), (array) rux_opt('badges', array())));
    if (!$sel) { return ''; }
    $h = '<ul class="rux-badges" aria-label="وسائل الدفع المتاحة">';
    foreach ($sel as $k) { $h .= '<li class="rux-badge rux-badge--' . esc_attr($k) . '">' . esc_html($labels[$k]) . '</li>'; }
    return $h . '</ul>';
}

function rux_trust_box(string $context): string {
    $h = '<div class="rux-trust rux-trust--' . esc_attr($context) . '" dir="rtl">';
    $h .= '<p class="rux-trust-line">' . rux_icon('lock') . '<span>دفع آمن ومشفّر بالكامل</span></p>';
    $delivery = (string) rux_opt('delivery', '');
    if ($delivery !== '') { $h .= '<p class="rux-trust-line">' . rux_icon('truck') . '<span>' . esc_html($delivery) . '</span></p>'; }
    $h .= '<p class="rux-trust-line">' . rux_icon('swap') . '<span>استبدال مرن خلال 7 أيام</span></p>';
    $h .= rux_badges_html();
    return $h . '</div>';
}

add_action('woocommerce_after_cart_totals', static function () {
    if (rux_on('trust')) { echo rux_trust_box('cart'); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
});
add_action('woocommerce_review_order_after_payment', static function () {
    if (rux_on('trust')) { echo rux_trust_box('checkout'); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
});
add_action('woocommerce_after_add_to_cart_button', static function () {
    if (!rux_on('trust')) { return; }
    $delivery = (string) rux_opt('delivery', '');
    echo '<div class="rux-pdp-assure" dir="rtl">';
    if ($delivery !== '') {
        echo '<span class="rux-assure-item">' . rux_icon('truck') . '<span>' . esc_html($delivery) . '</span></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    echo '<span class="rux-assure-item">' . rux_icon('gift') . '<span>تغليف إهداء مخملي متاح عند إتمام الطلب</span></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo '</div>';
}, 30);

/* ------------------------------------------------------------------ *
 * 5. Honest stock wording: hide robotic "25 متوفر في المخزون".
 *    The engine shows its own scarcity note when stock is 1–3.
 * ------------------------------------------------------------------ */
add_filter('woocommerce_get_availability_text', static function ($text, $product) {
    if (!rux_on('polish') || !$product instanceof WC_Product || !$product->is_in_stock()) { return $text; }
    if ($product->managing_stock()) {
        $qty = (int) $product->get_stock_quantity();
        if ($qty > 0 && $qty <= 3) {
            return $qty === 1 ? 'باقي قطعة واحدة فقط' : ($qty === 2 ? 'باقي قطعتان فقط' : 'باقي 3 قطع فقط');
        }
    }
    return 'متوفر وجاهز للشحن';
}, 99, 2);

/* ------------------------------------------------------------------ *
 * 6. Related products: always fill 4 slots (no 75% empty row).
 * ------------------------------------------------------------------ */
add_filter('woocommerce_output_related_products_args', static function ($args) {
    if (!rux_on('polish')) { return $args; }
    $args['posts_per_page'] = 4;
    $args['columns'] = 4;
    return $args;
}, 99);

add_filter('woocommerce_related_products', static function ($related, $product_id, $args) {
    if (!rux_on('polish')) { return $related; }
    $need = max(4, (int) ($args['limit'] ?? 4));
    $related = array_values(array_unique(array_map('intval', (array) $related)));
    if (count($related) >= $need) { return $related; }
    $exclude = array_merge($related, array((int) $product_id), array_map('intval', (array) ($args['excluded_ids'] ?? array())));
    $extra = wc_get_products(array(
        'status' => 'publish', 'visibility' => 'catalog', 'stock_status' => 'instock',
        'limit' => $need - count($related), 'exclude' => $exclude, 'orderby' => 'popularity', 'return' => 'ids',
    ));
    return array_merge($related, array_map('intval', (array) $extra));
}, 99, 3);

/* ------------------------------------------------------------------ *
 * 7. 404: drop GeneratePress default block under the branded card, add suggestions.
 * ------------------------------------------------------------------ */
add_filter('generate_do_template_part', static function ($do, $template) {
    if (rux_on('polish') && $template === '404' && (defined('SF_ENGINE_VERSION') || function_exists('sf_cfg'))) {
        return false;
    }
    return $do;
}, 99, 2);
add_action('generate_before_main_content', static function () {
    if (!rux_on('polish') || !is_404()) { return; }
    echo '<section class="rux-404-suggest" dir="rtl"><h2>قد يعجبكِ</h2>' . do_shortcode('[products limit="4" columns="4" orderby="popularity" visibility="visible"]') . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}, 6);

/* ------------------------------------------------------------------ *
 * 8. Organization / OnlineStore schema enrichment on the front page.
 * ------------------------------------------------------------------ */
add_action('wp_head', static function () {
    if (!is_front_page()) { return; }
    $same = array_map(static function ($s) { return $s[0]; }, rux_social_links());
    $wa = preg_replace('/\D+/', '', (string) rux_opt('whatsapp', ''));
    $cr = trim((string) rux_opt('cr_number', ''));
    $email = trim((string) rux_opt('email', ''));
    // Avoid duplicating a bare Store schema when the engine already outputs one.
    if (defined('SF_ENGINE_VERSION') && !$same && $wa === '' && $cr === '' && $email === '') { return; }
    $data = array(
        '@context' => 'https://schema.org',
        '@type' => 'OnlineStore',
        '@id' => home_url('/#onlinestore'),
        'name' => function_exists('sf_cfg') ? (string) sf_cfg('brand.name', get_bloginfo('name')) : get_bloginfo('name'),
        'url' => home_url('/'),
        'description' => get_bloginfo('description'),
        'currenciesAccepted' => 'SAR',
        'priceRange' => '$$',
    );
    $logo = get_site_icon_url(512);
    if ($logo) { $data['logo'] = $logo; }
    if ($same) { $data['sameAs'] = $same; }
    if ($cr !== '') { $data['identifier'] = $cr; }
    if ($wa !== '' || $email !== '') {
        $cp = array('@type' => 'ContactPoint', 'contactType' => 'customer service', 'areaServed' => 'SA', 'availableLanguage' => array('ar'));
        if ($wa !== '') { $cp['telephone'] = '+' . (strpos($wa, '05') === 0 ? '966' . substr($wa, 1) : $wa); }
        if ($email !== '') { $cp['email'] = $email; }
        $data['contactPoint'] = $cp;
    }
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}, 20);

/* ------------------------------------------------------------------ *
 * 9. Copy: one feminine voice + one coupon term ("رمز الخصم").
 * ------------------------------------------------------------------ */
add_filter('gettext_woocommerce', static function ($translation, $text) {
    if (!rux_on('polish')) { return $translation; }
    static $map = array(
        'Coupon code'                    => 'رمز الخصم',
        'Coupon code:'                   => 'رمز الخصم:',
        'Apply coupon'                   => 'تطبيق الخصم',
        'Have a coupon?'                 => 'لديكِ رمز خصم؟',
        'Click here to enter your code'  => 'أدخليه هنا',
        'If you have a coupon code, please apply it below.' => 'إذا كان لديكِ رمز خصم، أدخليه أدناه.',
        'Update cart'                    => 'تحديث السلة',
        'Proceed to checkout'            => 'إتمام الطلب',
        'Place order'                    => 'تأكيد الطلب',
        'Related products'               => 'منتجات ذات صلة',
        'Notes about your order, e.g. special notes for delivery.' => 'ملاحظات للتوصيل أو رسالة الإهداء (اختياري)',
    );
    return $map[$text] ?? $translation;
}, 20, 2);

/* ------------------------------------------------------------------ *
 * 10. Quick-Filter pills on category archives (and sale query support).
 * ------------------------------------------------------------------ */
add_action('woocommerce_product_query', static function ($q) {
    if (is_admin() || !$q->is_main_query()) { return; }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if (isset($_GET['filter_rux_sale']) && $_GET['filter_rux_sale'] === '1') {
        $sale_ids = array_map('intval', (array) wc_get_product_ids_on_sale());
        $existing = array_filter(array_map('intval', (array) $q->get('post__in')));
        $final = $existing ? array_values(array_intersect($existing, $sale_ids)) : $sale_ids;
        $q->set('post__in', $final ? $final : array(0));
    }
}, 20);

add_action('woocommerce_before_shop_loop', static function () {
    if (!rux_on('polish') || !function_exists('is_product_category') || !is_product_category()) { return; }
    $term = get_queried_object();
    if (!$term instanceof WP_Term) { return; }
    $base = get_term_link($term);
    if (is_wp_error($base)) { return; }
    // phpcs:disable WordPress.Security.NonceVerification.Recommended
    $sale = isset($_GET['filter_rux_sale']) && $_GET['filter_rux_sale'] === '1';
    $min  = isset($_GET['min_price']) ? (string) sanitize_text_field(wp_unslash($_GET['min_price'])) : '';
    $max  = isset($_GET['max_price']) ? (string) sanitize_text_field(wp_unslash($_GET['max_price'])) : '';
    // phpcs:enable
    $all_active  = (!$sale && $min === '' && $max === '');
    $u150_active = (!$sale && $min === '' && $max === '150');
    $o150_active = (!$sale && $min === '150' && $max === '');
    $pills = array(
        array('كل القطع', $base, $all_active),
        array('التخفيضات', add_query_arg('filter_rux_sale', '1', $base), $sale),
        array('أقل من 150 ر.س', add_query_arg('max_price', '150', $base), $u150_active),
        array('150 ر.س فأكثر', add_query_arg('min_price', '150', $base), $o150_active),
    );
    echo '<nav class="rux-quick-filters" dir="rtl" aria-label="اختصار التصفية" data-rux-quick-filters>';
    foreach ($pills as $p) {
        echo '<a class="rux-qf-pill' . ($p[2] ? ' is-active' : '') . '" href="' . esc_url($p[1]) . '"' . ($p[2] ? ' aria-current="true"' : '') . '>' . esc_html($p[0]) . '</a>';
    }
    echo '</nav>';
}, 14);

