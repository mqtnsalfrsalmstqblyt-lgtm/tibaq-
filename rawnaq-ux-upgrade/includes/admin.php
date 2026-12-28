<?php
/**
 * Admin: settings screen, launch-readiness checklist, blocking notices, policy page drafts.
 */
if (!defined('ABSPATH')) { exit; }

/** Policy pages the store must have before launch. slug => [title, template]. */
function rux_policy_specs(): array {
    $threshold = function_exists('sf_cfg') ? (float) sf_cfg('features.free_shipping_threshold', 250) : 250;
    $delivery  = (string) rux_opt('delivery', '');
    return array(
        'rawnaq-shipping' => array('الشحن والتوصيل', '<!-- wp:paragraph --><p><strong>تنبيه للمالكة: راجعي هذا القالب وعدّلي المدد والأسعار وشركات الشحن قبل النشر.</strong></p><!-- /wp:paragraph -->'
            . '<!-- wp:heading --><h2>مدة التوصيل</h2><!-- /wp:heading --><!-- wp:paragraph --><p>' . esc_html($delivery) . '. تُجهَّز الطلبات خلال يوم عمل واحد من تأكيد الدفع.</p><!-- /wp:paragraph -->'
            . '<!-- wp:heading --><h2>رسوم الشحن</h2><!-- /wp:heading --><!-- wp:paragraph --><p>يظهر سعر الشحن النهائي في صفحة إتمام الطلب حسب المدينة.' . ($threshold > 0 ? ' الشحن مجاني للطلبات التي تتجاوز ' . esc_html(rux_num($threshold)) . ' ر.س.' : '') . '</p><!-- /wp:paragraph -->'
            . '<!-- wp:heading --><h2>تتبّع الطلب</h2><!-- /wp:heading --><!-- wp:paragraph --><p>تصلكِ رسالة برقم التتبّع فور تسليم الشحنة لشركة الشحن، ويمكنكِ متابعة حالة الطلب من صفحة «طلباتي».</p><!-- /wp:paragraph -->'),
        'rawnaq-returns'  => array('الاستبدال والاسترجاع', '<!-- wp:paragraph --><p><strong>تنبيه للمالكة: راجعي الشروط بما يتوافق مع نظام التجارة الإلكترونية في المملكة قبل النشر.</strong></p><!-- /wp:paragraph -->'
            . '<!-- wp:heading --><h2>مدة الاستبدال</h2><!-- /wp:heading --><!-- wp:paragraph --><p>يمكنكِ طلب الاستبدال أو الاسترجاع خلال 7 أيام من تاريخ الاستلام، بشرط أن تكون القطعة غير مستخدمة وفي علبتها الأصلية.</p><!-- /wp:paragraph -->'
            . '<!-- wp:heading --><h2>القطع المستثناة</h2><!-- /wp:heading --><!-- wp:paragraph --><p>لدواعٍ صحية لا تُسترجع الأقراط بعد فتح غلافها، إلا في حال وجود عيب مصنعي.</p><!-- /wp:paragraph -->'
            . '<!-- wp:heading --><h2>طريقة الطلب</h2><!-- /wp:heading --><!-- wp:paragraph --><p>تواصلي معنا عبر واتساب أو البريد مع رقم الطلب وصورة القطعة، ويُعاد المبلغ بنفس وسيلة الدفع خلال 5–10 أيام عمل من استلام القطعة.</p><!-- /wp:paragraph -->'),
        'rawnaq-terms'    => array('الشروط والأحكام', '<!-- wp:paragraph --><p><strong>تنبيه للمالكة: هذا قالب عام؛ يجب مراجعته قانونياً وإضافة بيانات السجل التجاري قبل النشر.</strong></p><!-- /wp:paragraph -->'
            . '<!-- wp:paragraph --><p>باستخدامكِ متجر رونق وإتمام الطلب فإنكِ توافقين على الشروط التالية: الأسعار بالريال السعودي وتشمل ضريبة القيمة المضافة ما لم يُذكر خلاف ذلك، ويُعدّ الطلب مؤكداً بعد إتمام الدفع، وتخضع عمليات الاستبدال والاسترجاع لسياسة الاستبدال المنشورة.</p><!-- /wp:paragraph -->'),
        'rawnaq-faq'      => array('الأسئلة الشائعة', '<!-- wp:heading --><h2>هل الطلاء يتغيّر لونه؟</h2><!-- /wp:heading --><!-- wp:paragraph --><p>قطعنا مطلية بذهب عيار 18 بطبقة مقاومة للتأكسد. للحفاظ على اللمعان أبعديها عن العطور والماء والمنظفات.</p><!-- /wp:paragraph -->'
            . '<!-- wp:heading --><h2>كيف أعرف مقاس الخاتم؟</h2><!-- /wp:heading --><!-- wp:paragraph --><p>استخدمي «دليل المقاسات» في صفحة الخاتم، فهو يحسب المقاس من محيط الإصبع بالملّيمتر.</p><!-- /wp:paragraph -->'
            . '<!-- wp:heading --><h2>هل يمكن إرسال الطلب كهدية؟</h2><!-- /wp:heading --><!-- wp:paragraph --><p>نعم، اختاري «تغليف الإهداء» عند إتمام الطلب وأضيفي رسالتكِ لتُكتب على بطاقة الإهداء.</p><!-- /wp:paragraph -->'
            . '<!-- wp:heading --><h2>ما هي طرق الدفع المتاحة؟</h2><!-- /wp:heading --><!-- wp:paragraph --><p>تظهر جميع طرق الدفع المتاحة في صفحة إتمام الطلب.</p><!-- /wp:paragraph -->'),
        'rawnaq-contact'  => array('تواصلي معنا', '<!-- wp:paragraph --><p>يسعدنا مساعدتكِ في اختيار القطعة أو متابعة طلبكِ.</p><!-- /wp:paragraph -->'
            . '<!-- wp:shortcode -->[rux_contact]<!-- /wp:shortcode -->'),
    );
}

function rux_policy_pages(): array {
    $ids = get_option('rux_pages', array());
    $out = array();
    foreach (rux_policy_specs() as $slug => $spec) {
        $id = isset($ids[$slug]) ? (int) $ids[$slug] : 0;
        if ($id && get_post_status($id) === false) { $id = 0; }
        $out[$slug] = $id;
    }
    return $out;
}

/** Published policy pages as [title => url]. Used by footer & menu. */
function rux_published_policy_links(): array {
    $links = array();
    foreach (rux_policy_pages() as $slug => $id) {
        if ($id && get_post_status($id) === 'publish') {
            $links[get_the_title($id)] = get_permalink($id);
        }
    }
    return $links;
}

add_action('admin_post_rux_create_pages', static function () {
    if (!current_user_can('manage_woocommerce')) { wp_die('غير مسموح.'); }
    check_admin_referer('rux_create_pages');
    $ids = rux_policy_pages();
    foreach (rux_policy_specs() as $slug => $spec) {
        if (!empty($ids[$slug])) { continue; }
        $existing = get_page_by_path($slug);
        if ($existing instanceof WP_Post) { $ids[$slug] = $existing->ID; continue; }
        $ids[$slug] = (int) wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'draft',
            'post_title'   => $spec[0],
            'post_name'    => $slug,
            'post_content' => $spec[1],
        ));
    }
    update_option('rux_pages', $ids, false);
    wp_safe_redirect(add_query_arg(array('page' => 'rux-settings', 'rux_msg' => 'pages'), admin_url('admin.php')));
    exit;
});

/** When our terms page gets published, make it the WooCommerce terms page if none/duplicate is set. */
add_action('transition_post_status', static function ($new, $old, $post) {
    if ($new !== 'publish' || !$post instanceof WP_Post || $post->post_type !== 'page') { return; }
    $pages = rux_policy_pages();
    if ((int) ($pages['rawnaq-terms'] ?? 0) !== (int) $post->ID) { return; }
    $current = (int) get_option('woocommerce_terms_page_id', 0);
    $privacy = (int) get_option('wp_page_for_privacy_policy', 0);
    if ($current <= 0 || $current === $privacy || get_post_status($current) !== 'publish') {
        update_option('woocommerce_terms_page_id', (int) $post->ID);
    }
}, 10, 3);

/** Launch-readiness checks. Each: [label, ok(bool), hint, link]. */
function rux_launch_checks(): array {
    $checks = array();
    $coming_soon = get_option('woocommerce_coming_soon') === 'yes';
    $checks['visibility'] = array('ظهور المتجر للعميلات', !$coming_soon,
        $coming_soon ? 'وضع «قريباً / Coming Soon» في ووكومرس مفعّل حالياً ويحجب صفحات المتجر والدفع عن الزائرات.' : 'المتجر متاح للزائرات.',
        admin_url('admin.php?page=wc-settings&tab=site-visibility'));
    $gateways_on = array();
    if (function_exists('WC') && WC()->payment_gateways()) {
        foreach (WC()->payment_gateways()->payment_gateways() as $gw) {
            if (isset($gw->enabled) && $gw->enabled === 'yes') { $gateways_on[] = $gw->get_title(); }
        }
    }
    $checks['payments'] = array('طرق الدفع', !empty($gateways_on),
        $gateways_on ? 'مفعّل: ' . implode('، ', $gateways_on) : 'لا توجد أي طريقة دفع مفعّلة — لا يمكن لأي عميلة إتمام الطلب. فعّلي مدى/Apple Pay عبر بوابة سعودية (Moyasar أو Tap أو HyperPay) وتابي/تمارا.',
        admin_url('admin.php?page=wc-settings&tab=checkout'));

    $methods = 0;
    if (class_exists('WC_Shipping_Zones') && class_exists('WC_Shipping_Zone')) {
        foreach (WC_Shipping_Zones::get_zones() as $z) {
            foreach ((array) ($z['shipping_methods'] ?? array()) as $m) {
                if (!empty($m->enabled) && $m->enabled === 'yes') { $methods++; }
            }
        }
        $z0 = new WC_Shipping_Zone(0);
        $methods += count($z0->get_shipping_methods(true));
    }
    $checks['shipping'] = array('مناطق وطرق الشحن', $methods > 0,
        $methods > 0 ? $methods . ' طريقة شحن مفعّلة.' : 'لا توجد طرق شحن مفعّلة. أنشئي منطقة «المملكة العربية السعودية» وأضيفي سعراً ثابتاً + شحناً مجانياً بحد أدنى.',
        admin_url('admin.php?page=wc-settings&tab=shipping'));

    $missing = array();
    foreach (rux_policy_pages() as $slug => $id) {
        if (!$id || get_post_status($id) !== 'publish') { $missing[] = rux_policy_specs()[$slug][0]; }
    }
    $checks['policies'] = array('صفحات السياسات والدعم', empty($missing),
        empty($missing) ? 'كل الصفحات منشورة.' : 'غير منشورة: ' . implode('، ', $missing) . '. أنشئي المسودات من الزر أدناه ثم راجعيها وانشريها.', '');

    $terms = (int) get_option('woocommerce_terms_page_id', 0);
    $privacy = (int) get_option('wp_page_for_privacy_policy', 0);
    $checks['terms'] = array('صفحة الشروط مستقلة عن الخصوصية', !($terms > 0 && $terms === $privacy),
        ($terms > 0 && $terms === $privacy) ? 'صفحة الشروط في ووكومرس هي نفسها صفحة الخصوصية (سبب تكرار الرابط في الفوتر). أخفينا التكرار تلقائياً؛ انشري صفحة الشروط لتحلّ محلها.' : 'سليم.',
        admin_url('admin.php?page=wc-settings&tab=advanced'));

    $checks['whatsapp'] = array('رقم واتساب', rux_opt('whatsapp', '') !== '', rux_opt('whatsapp', '') !== '' ? 'مفعّل.' : 'أضيفي رقم واتساب لإظهار زر التواصل العائم.', '');
    $checks['cr'] = array('السجل التجاري / التوثيق', rux_opt('cr_number', '') !== '', rux_opt('cr_number', '') !== '' ? 'يظهر في الفوتر وصفحة الدفع.' : 'إظهار رقم السجل التجاري أو وثيقة العمل الحر يرفع الثقة وهو مطلوب نظامياً.', '');

    $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    $staging = (bool) preg_match('/tastewp|instawp|localhost|\.local$|staging|\.test$/i', $host);
    $checks['domain'] = array('النطاق الرسمي', !$staging, $staging ? 'المتجر يعمل على نطاق تجريبي (' . $host . '). انقليه إلى نطاقكِ الرسمي قبل أي حملة.' : $host, '');
    return $checks;
}

add_action('admin_notices', static function () {
    if (!current_user_can('manage_woocommerce') || !function_exists('WC')) { return; }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->id === 'woocommerce_page_rux-settings') { return; }
    $checks = rux_launch_checks();
    if ($checks['payments'][1] && $checks['shipping'][1]) { return; }
    echo '<div class="notice notice-error" dir="rtl"><p><strong>رونق — المتجر لا يستطيع استقبال الطلبات:</strong> ';
    if (!$checks['payments'][1]) { echo 'لا توجد طريقة دفع مفعّلة. '; }
    if (!$checks['shipping'][1]) { echo 'لا توجد طريقة شحن مفعّلة. '; }
    echo '<a href="' . esc_url(admin_url('admin.php?page=rux-settings')) . '">افتحي قائمة جاهزية الإطلاق</a></p></div>';
});

add_action('admin_menu', static function () {
    add_submenu_page('woocommerce', 'ترقية رونق', 'ترقية رونق ✦', 'manage_woocommerce', 'rux-settings', 'rux_render_settings');
}, 99);

add_action('admin_init', static function () {
    register_setting('rux_settings', 'rux_options', array('type' => 'array', 'sanitize_callback' => 'rux_sanitize_options'));
});

function rux_badge_labels(): array {
    return array('mada' => 'مدى', 'applepay' => 'Apple Pay', 'stcpay' => 'STC Pay', 'visa' => 'Visa', 'mastercard' => 'Mastercard', 'tabby' => 'تابي', 'tamara' => 'تمارا', 'cod' => 'الدفع عند الاستلام');
}

function rux_sanitize_options($in): array {
    $in = is_array($in) ? $in : array();
    $out = array();
    foreach (array('announce', 'whatsapp', 'home', 'ringsize', 'checkout', 'trust', 'polish') as $m) {
        $out['m_' . $m] = empty($in['m_' . $m]) ? 0 : 1;
    }
    $out['announcements'] = sanitize_textarea_field((string) ($in['announcements'] ?? ''));
    $out['whatsapp'] = preg_replace('/\D+/', '', (string) ($in['whatsapp'] ?? ''));
    foreach (array('wa_message', 'cr_label', 'cr_number', 'delivery', 'ring_sizes', 'ring_keywords', 'story_title') as $k) {
        $out[$k] = sanitize_text_field((string) ($in[$k] ?? ''));
    }
    foreach (array('instagram', 'snapchat', 'tiktok', 'x', 'verify_url') as $k) {
        $out[$k] = esc_url_raw((string) ($in[$k] ?? ''));
    }
    $out['email'] = sanitize_email((string) ($in['email'] ?? ''));
    $out['story_text'] = sanitize_textarea_field((string) ($in['story_text'] ?? ''));
    $out['story_image'] = absint($in['story_image'] ?? 0);
    $valid = array_keys(rux_badge_labels());
    $out['badges'] = array_values(array_intersect($valid, array_map('sanitize_key', (array) ($in['badges'] ?? array()))));
    return $out;
}

function rux_render_settings() {
    if (!current_user_can('manage_woocommerce')) { return; }
    $o = rux_opts();
    $checks = rux_launch_checks();
    $total = count($checks);
    $passed = 0;
    foreach ($checks as $c) { if (!empty($c[1])) { $passed++; } }
    $pct = $total > 0 ? (int) round(($passed / $total) * 100) : 0;
    $f = static function ($k) { return 'rux_options[' . $k . ']'; };
    $field = static function ($label, $html, $hint = '') {
        echo '<div class="rux-field"><label>' . esc_html($label) . '</label>' . $html . ($hint ? '<p class="description">' . esc_html($hint) . '</p>' : '') . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    };
    $text = static function ($k, $ph = '') use ($o, $f) {
        return '<input type="text" name="' . esc_attr($f($k)) . '" value="' . esc_attr((string) $o[$k]) . '" placeholder="' . esc_attr($ph) . '">';
    };

    echo '<div class="wrap rux-admin" dir="rtl">';
    echo '<header class="rux-admin-hero"><div><h1>رونق — ترقية تجربة المتجر ✦</h1><p>لوحة التحكم الموحدة لجاهزية الإطلاق، قنوات التواصل، سياسات المتجر، وتجربة التسوق (الإصدار ' . esc_html(RUX_VERSION) . ').</p></div>';
    echo '<div class="rux-admin-hero-actions">';
    echo '<a class="rux-admin-btn rux-admin-btn--mint" href="' . esc_url(home_url('/')) . '" target="_blank" rel="noopener noreferrer">معاينة المتجر</a>';
    echo '<a class="rux-admin-btn rux-admin-btn--ghost" href="' . esc_url(admin_url('admin.php?page=snr-owner')) . '">لوحة رونق للتشغيل</a>';
    echo '</div></header>';

    if (isset($_GET['rux_msg']) && $_GET['rux_msg'] === 'pages') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        echo '<div class="notice notice-success"><p>تم إنشاء صفحات السياسات كمسودات. راجعي كل صفحة ثم انشريها لتظهر في الفوتر.</p></div>';
    }

    // Card 1: Launch Readiness Checklist + Progress Bar
    echo '<section class="rux-card"><div class="rux-card-head"><h2>جاهزية الإطلاق</h2><span class="rux-score-pill' . ($passed < $total ? ' is-warn' : '') . '">' . esc_html($passed . ' / ' . $total . ' مكتمل (' . $pct . '%)') . '</span></div>';
    echo '<div class="rux-progress" aria-hidden="true"><span style="width:' . (int) $pct . '%"></span></div>';
    echo '<div class="rux-check-list">';
    foreach ($checks as $c) {
        echo '<div class="rux-check-row' . ($c[1] ? '' : ' is-fail') . '"><div class="rux-check-main"><span class="rux-check-badge" aria-hidden="true">' . ($c[1] ? '✓' : '!') . '</span><div><strong>' . esc_html($c[0]) . '</strong><span>' . esc_html($c[2]) . '</span></div></div>';
        if ($c[3]) { echo '<a class="rux-admin-btn rux-admin-btn--soft" href="' . esc_url($c[3]) . '">فتح الإعداد</a>'; }
        echo '</div>';
    }
    echo '</div></section>';

    // Card 2: Store Policy Pages
    echo '<section class="rux-card"><div class="rux-card-head"><h2>صفحات السياسات والدعم</h2></div><div class="rux-policy-chips">';
    foreach (rux_policy_pages() as $slug => $id) {
        $title = rux_policy_specs()[$slug][0];
        if ($id) {
            $live = (get_post_status($id) === 'publish');
            echo '<a class="rux-policy-chip' . ($live ? ' is-live' : '') . '" href="' . esc_url(get_edit_post_link($id)) . '">' . esc_html($title) . ' · ' . esc_html($live ? 'منشورة' : 'مسودة') . '</a>';
        }
    }
    echo '</div><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="rux_create_pages">';
    wp_nonce_field('rux_create_pages');
    echo '<button type="submit" class="rux-admin-btn rux-admin-btn--soft">إنشاء مسودات صفحات السياسات الناقصة</button></form></section>';

    // Settings Form
    echo '<form method="post" action="options.php">';
    settings_fields('rux_settings');

    // Card 3: Feature Toggles
    echo '<section class="rux-card"><div class="rux-card-head"><h2>وحدات الترقية المفعّلة</h2></div><div class="rux-toggle-grid">';
    $mods = array(
        'announce' => 'شريط الإعلانات العلوي',
        'whatsapp' => 'زر واتساب العائم + روابط التواصل',
        'home'     => 'أقسام الرئيسية (المزايا، دليل الهدايا، الحكاية، الآراء)',
        'ringsize' => 'اختيار مقاس الخواتم وربطه بالحاسبة',
        'checkout' => 'حقول الدفع السعودية (جوال إلزامي، رمز بريدي اختياري، العنوان الوطني)',
        'trust'    => 'شارات الثقة ووسائل الدفع في السلة والدفع',
        'polish'   => 'إصلاحات الواجهة واللغة وإمكانية الوصول وتوافق Rawnaq-Flow',
    );
    foreach ($mods as $k => $label) {
        echo '<label class="rux-toggle-item"><input type="checkbox" name="' . esc_attr($f('m_' . $k)) . '" value="1"' . checked(!empty($o['m_' . $k]), true, false) . '><span>' . esc_html($label) . '</span></label>';
    }
    echo '</div></section>';

    echo '<div class="rux-grid-2">';
    // Card 4: Contact & Social Channels
    echo '<section class="rux-card"><div class="rux-card-head"><h2>التواصل وحسابات المتجر</h2></div>';
    $field('رقم واتساب', $text('whatsapp', '9665XXXXXXXX'), 'بالصيغة الدولية بدون + أو 05XXXXXXXX.');
    $field('رسالة واتساب الافتراضية', $text('wa_message'));
    $field('البريد الإلكتروني', '<input type="email" name="' . esc_attr($f('email')) . '" value="' . esc_attr((string) $o['email']) . '">');
    $field('إنستقرام', $text('instagram', 'https://instagram.com/...'));
    $field('سناب شات', $text('snapchat', 'https://snapchat.com/add/...'));
    $field('تيك توك', $text('tiktok', 'https://tiktok.com/@...'));
    $field('X', $text('x', 'https://x.com/...'));
    echo '</section>';

    // Card 5: Trust, Verification & Shipping Copy
    echo '<section class="rux-card"><div class="rux-card-head"><h2>الثقة والتوثيق والتوصيل</h2></div>';
    $field('نوع التوثيق', $text('cr_label'), 'مثال: السجل التجاري / وثيقة العمل الحر.');
    $field('رقم التوثيق', $text('cr_number'));
    $field('رابط التحقق الرسمي', $text('verify_url', 'https://...'), 'رابط منصة المركز السعودي للأعمال أو معروف.');
    $field('نص مدة التوصيل', $text('delivery'));
    $badges = '<div class="rux-badge-checks">';
    foreach (rux_badge_labels() as $k => $label) {
        $badges .= '<label><input type="checkbox" name="' . esc_attr($f('badges')) . '[]" value="' . esc_attr($k) . '"' . checked(in_array($k, (array) $o['badges'], true), true, false) . '><span>' . esc_html($label) . '</span></label>';
    }
    $badges .= '</div>';
    $field('شارات وسائل الدفع المعروضة', $badges, 'اختاري فقط الوسائل المفعّلة فعلياً في WooCommerce.');
    echo '</section>';
    echo '</div>';

    echo '<div class="rux-grid-2">';
    // Card 6: Announcements & Brand Story
    echo '<section class="rux-card"><div class="rux-card-head"><h2>شريط الإعلانات وحكاية رونق</h2></div>';
    $field('رسائل شريط الإعلانات العلوي', '<textarea rows="3" name="' . esc_attr($f('announcements')) . '">' . esc_textarea((string) $o['announcements']) . '</textarea>', 'رسالة في كل سطر، تتبدّل تلقائياً.');
    $field('عنوان قسم الحكاية', $text('story_title'));
    $field('نص قسم الحكاية', '<textarea rows="3" name="' . esc_attr($f('story_text')) . '">' . esc_textarea((string) $o['story_text']) . '</textarea>');
    $field('صورة قسم الحكاية (رقم المرفق)', '<input type="number" min="0" name="' . esc_attr($f('story_image')) . '" value="' . esc_attr((string) $o['story_image']) . '">', 'اتركيها 0 لاستخدام صورة طقم الإهداء تلقائياً.');
    echo '</section>';

    // Card 7: Ring Sizing
    echo '<section class="rux-card"><div class="rux-card-head"><h2>إعدادات مقاسات الخواتم</h2></div>';
    $field('مقاسات الخواتم الافتراضية', $text('ring_sizes'), 'مفصولة بفواصل، ويمكن تخصيصها لكل منتج من شاشة المنتج.');
    $field('كلمات تمييز الخواتم تلقائياً', $text('ring_keywords'), 'أي منتج يحتوي اسمه على هذه الكلمات يتطلب اختيار المقاس قبل الإضافة للسلة.');
    echo '</section>';
    echo '</div>';

    echo '<div class="rux-save-bar"><button type="submit" class="rux-admin-btn rux-admin-btn--ink">حفظ جميع الإعدادات</button></div>';
    echo '</form></div>';
}
