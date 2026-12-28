<?php
/**
 * Home page: extra selling sections injected into the engine's home shortcode
 * (trust strip, gift guide by budget, offers/bestsellers, brand story, reviews).
 * Falls back to rendering before the footer if the engine renders home differently.
 */
if (!defined('ABSPATH')) { exit; }

$GLOBALS['rux_home_done'] = false;

function rux_home_trust(): string {
    $threshold = function_exists('sf_cfg') ? (float) sf_cfg('features.free_shipping_threshold', 250) : 0;
    $items = array(
        array('gem', 'ذهب عيار 18', 'طلاء مقاوم للتأكسد بلمعان يدوم'),
        array('gift', 'تغليف مخملي', 'كل طلب جاهز ليكون هدية'),
        array('swap', 'استبدال مرن', 'خلال 7 أيام من الاستلام'),
        $threshold > 0 ? array('truck', 'شحن مجاني', 'للطلبات فوق ' . rux_num($threshold) . ' ر.س') : array('lock', 'دفع آمن', 'بيانات مشفّرة بالكامل'),
    );
    $h = '<section class="rux-trust-strip" aria-label="مزايا رونق"><ul>';
    foreach ($items as $it) {
        $h .= '<li>' . rux_icon($it[0]) . '<div><strong>' . esc_html($it[1]) . '</strong><span>' . esc_html($it[2]) . '</span></div></li>';
    }
    return $h . '</ul></section>';
}

function rux_home_gift_guide(): string {
    $shop = wc_get_page_permalink('shop');
    $tiles = array(
        array('هدايا أقل من 150 ر.س', 'لمسة ناعمة لكل مناسبة', add_query_arg('max_price', 150, $shop)),
        array('من 150 إلى 300 ر.س', 'القطع الأكثر إهداءً', add_query_arg(array('min_price' => 150, 'max_price' => 300), $shop)),
        array('هدايا فاخرة', 'أطقم وصناديق إهداء كاملة', add_query_arg('min_price', 300, $shop)),
    );
    foreach (array('rn-gift-sets', 'gift-sets') as $slug) {
        $t = get_term_by('slug', $slug, 'product_cat');
        if ($t instanceof WP_Term) {
            $link = get_term_link($t);
            if (!is_wp_error($link)) { $tiles[2][2] = $link; }
            break;
        }
    }
    $h = '<section class="rux-home-section rux-gift-guide" aria-labelledby="rux-gg-h"><div class="rux-section-head"><span class="rux-kicker">دليل الهدايا</span><h2 id="rux-gg-h">هدية لمن تحبّين، بالميزانية التي تناسبكِ</h2></div><div class="rux-gg-grid">';
    foreach ($tiles as $i => $t) {
        $h .= '<a class="rux-gg-tile rux-gg-tile--' . ($i + 1) . '" href="' . esc_url($t[2]) . '"><span class="rux-gg-title">' . esc_html($t[0]) . '</span><span class="rux-gg-sub">' . esc_html($t[1]) . '</span><span class="rux-gg-cta">تسوّقي الآن <span aria-hidden="true">←</span></span></a>';
    }
    return $h . '</div></section>';
}

function rux_home_picks(): string {
    $counts = wp_count_posts('product');
    if ((int) ($counts->publish ?? 0) <= 8) { return ''; }
    $sold = wc_get_products(array('status' => 'publish', 'limit' => 1, 'orderby' => 'popularity', 'return' => 'ids'));
    $has_sales = false;
    if ($sold) { $p = wc_get_product((int) $sold[0]); $has_sales = $p && (int) $p->get_total_sales() > 0; }
    if ($has_sales) {
        $title = 'الأكثر طلباً'; $kicker = 'اختيارات العميلات';
        $sc = '[products limit="4" columns="4" best_selling="true" visibility="visible"]';
    } else {
        if (!wc_get_product_ids_on_sale()) { return ''; }
        $title = 'عروض مختارة'; $kicker = 'لفترة محدودة';
        $sc = '[products limit="4" columns="4" on_sale="true" visibility="visible"]';
    }
    $html = do_shortcode($sc);
    if (strpos($html, 'product') === false) { return ''; }
    return '<section class="rux-home-section rux-picks" aria-labelledby="rux-picks-h"><div class="rux-section-head"><span class="rux-kicker">' . esc_html($kicker) . '</span><h2 id="rux-picks-h">' . esc_html($title) . '</h2></div>' . $html . '</section>';
}

function rux_home_story(): string {
    $img_id = (int) rux_opt('story_image', 0);
    if (!$img_id) {
        foreach (array('rn-gift-sets', 'gift-sets') as $slug) {
            $ids = wc_get_products(array('status' => 'publish', 'limit' => 1, 'category' => array($slug), 'return' => 'ids'));
            if ($ids) { $img_id = (int) get_post_thumbnail_id((int) $ids[0]); break; }
        }
    }
    $img = $img_id ? wp_get_attachment_image($img_id, 'woocommerce_single', false, array('class' => 'rux-story-img', 'loading' => 'lazy', 'alt' => 'علبة رونق المخملية')) : '';
    $shop = wc_get_page_permalink('shop');
    return '<section class="rux-home-section rux-story' . ($img ? ' has-media' : '') . '" aria-labelledby="rux-story-h">'
        . ($img ? '<div class="rux-story-media">' . $img . '</div>' : '')
        . '<div class="rux-story-copy"><span class="rux-kicker">من نحن</span><h2 id="rux-story-h">' . esc_html((string) rux_opt('story_title', '')) . '</h2><p>' . esc_html((string) rux_opt('story_text', '')) . '</p>'
        . '<a class="rux-btn rux-btn--ghost" href="' . esc_url($shop) . '">اكتشفي المجموعة <span aria-hidden="true">←</span></a></div></section>';
}

function rux_home_reviews(): string {
    $comments = get_comments(array('post_type' => 'product', 'status' => 'approve', 'type' => 'review', 'number' => 3, 'meta_key' => 'rating', 'meta_value' => array(4, 5), 'meta_compare' => 'IN')); // phpcs:ignore WordPress.DB.SlowDBQuery
    if (count($comments) < 3) { return ''; }
    $h = '<section class="rux-home-section rux-reviews" aria-labelledby="rux-rev-h"><div class="rux-section-head"><span class="rux-kicker">آراء العميلات</span><h2 id="rux-rev-h">قالوا عن رونق</h2></div><div class="rux-rev-grid">';
    foreach ($comments as $c) {
        $r = (int) get_comment_meta($c->comment_ID, 'rating', true);
        $h .= '<figure class="rux-rev"><div class="rux-stars" aria-label="' . esc_attr($r . ' من 5') . '">' . str_repeat('★', $r) . str_repeat('☆', 5 - $r) . '</div><blockquote>' . esc_html(wp_trim_words($c->comment_content, 28)) . '</blockquote><figcaption>' . esc_html($c->comment_author) . ' · <a href="' . esc_url(get_permalink((int) $c->comment_post_ID)) . '">' . esc_html(get_the_title((int) $c->comment_post_ID)) . '</a></figcaption></figure>';
    }
    return $h . '</div></section>';
}

function rux_home_after_main(): string {
    return rux_home_gift_guide() . rux_home_picks() . rux_home_story() . rux_home_reviews();
}

add_filter('do_shortcode_tag', static function ($output, $tag) {
    if (!rux_on('home') || !in_array($tag, array('senorita_home', 'storefront_home'), true) || !is_string($output) || $output === '') { return $output; }
    $GLOBALS['rux_home_done'] = true;
    $after = rux_home_after_main();
    $pos = strpos($output, '<section class="snr-how"');
    if ($pos !== false) {
        $output = substr_replace($output, $after, $pos, 0);
    } else {
        $end = strrpos($output, '</div>');
        $output = $end !== false ? substr_replace($output, $after, $end, 0) : $output . $after;
    }
    $cat_pos = strpos($output, '<section class="snr-home-section"');
    if ($cat_pos !== false) {
        return substr_replace($output, rux_home_trust(), $cat_pos, 0);
    }
    $open = strpos($output, '>');
    return $open !== false ? substr_replace($output, rux_home_trust(), $open + 1, 0) : rux_home_trust() . $output;
}, 20, 2);

// Fallback for engine versions that render home without the shortcode.
add_action('generate_before_footer', static function () {
    if (!rux_on('home') || !is_front_page() || !empty($GLOBALS['rux_home_done'])) { return; }
    echo '<div class="rux-home-fallback" dir="rtl">' . rux_home_trust() . rux_home_after_main() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}, 1);
