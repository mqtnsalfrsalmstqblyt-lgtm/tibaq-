<?php
namespace Tibaq\GiftsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Clean, merchant-friendly Arabic Admin Dashboard for TIBAQ Gifts Store.
 */
add_action( 'admin_menu', static function (): void {
	add_menu_page(
		'هدايا طباق',
		'هدايا طباق',
		'manage_options',
		'tibaq-gifts-store',
		__NAMESPACE__ . '\\render_admin_page',
		'dashicons-buddicons-activity',
		56
	);
} );

add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
	if ( 'toplevel_page_tibaq-gifts-store' !== $hook ) {
		return;
	}
	wp_enqueue_media();
} );

add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), static function ( array $links ): array {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=tibaq-gifts-store' ) ) . '">إعدادات المتجر</a>' );
	return $links;
} );

add_action( 'admin_notices', static function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! class_exists( 'WooCommerce' ) ) {
		echo '<div class="notice notice-warning"><p><strong>هدايا طباق:</strong> يرجى تثبيت وتفعيل إضافة <strong>WooCommerce</strong> لتشغيل المتجر والمنتجات والطلبات.</p></div>';
	}
} );

function render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';

	// Save settings
	if ( isset( $_POST['tibaq_save_settings'] ) ) {
		check_admin_referer( 'tibaq_save_settings_act' );
		$clean = sanitize_settings( $_POST );
		update_option( OPTION_KEY, $clean, true );
		$notice = '<div class="notice notice-success is-dismissible"><p>تم حفظ إعدادات متجر هدايا طباق بنجاح.</p></div>';
	}

	// Import demo products
	if ( isset( $_POST['tibaq_import_demo'] ) ) {
		check_admin_referer( 'tibaq_import_demo_act' );
		if ( empty( $_POST['tibaq_confirm_demo'] ) ) {
			$notice = '<div class="notice notice-error"><p>يرجى تأكيد الموافقة على نشر منتجات العرض أولاً.</p></div>';
		} else {
			$res = import_demo_catalog();
			if ( '' !== $res['error'] ) {
				$notice = '<div class="notice notice-error"><p>' . esc_html( $res['error'] ) . '</p></div>';
			} else {
				$notice = '<div class="notice notice-success is-dismissible"><p>تم استيراد <strong>' . (int) $res['created'] . '</strong> منتجات تجريبية بنجاح (وتم تجاوز ' . (int) $res['skipped'] . ' موجودة مسبقاً).</p></div>';
			}
		}
	}

	// Create/sync policy pages
	if ( isset( $_POST['tibaq_sync_policies'] ) ) {
		check_admin_referer( 'tibaq_sync_policies_act' );
		ensure_policy_pages();
		$notice = '<div class="notice notice-success is-dismissible"><p>تم التأكد من وجود جميع صفحات السياسات الأربع وربطها بالتذييل.</p></div>';
	}

	// Publish Coming Soon
	if ( isset( $_POST['tibaq_publish_live'] ) ) {
		check_admin_referer( 'tibaq_publish_live_act' );
		update_option( 'woocommerce_coming_soon', 'no' );
		$notice = '<div class="notice notice-success is-dismissible"><p>تم نشر المتجر وإلغاء وضع «قريباً» — المتجر مفتوح الآن لجميع الزوار.</p></div>';
	}

	$opts        = get_settings();
	$coming_soon = ( 'yes' === get_option( 'woocommerce_coming_soon', 'no' ) );
	$wa_settings = get_option( 'woocommerce_tibaq_whatsapp_settings', [] );
	$wa_enabled  = ( 'yes' === ( $wa_settings['enabled'] ?? 'no' ) );
	$logo_url    = brand_logo_url( $opts ) ?: default_logo_url();
	$hero_url    = hero_image_url( $opts );
	?>
	<div class="wrap" dir="rtl" style="max-width:980px;font-family:Tahoma,Arial,sans-serif">
		<div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;background:#162540;color:#fff;padding:20px 24px;border-radius:16px;margin:16px 0 20px">
			<div>
				<h1 style="margin:0;color:#fff;font-size:22px">هدايا طباق — لوحة إدارة المتجر <span style="font-size:13px;background:#FFDA38;color:#162540;padding:2px 10px;border-radius:999px;margin-right:8px">v<?php echo esc_html( VERSION ); ?></span></h1>
				<p style="margin:6px 0 0;color:#D6DFEC">تحكّم بهوية المتجر، الغلاف، واتساب، الشحن المجاني، وتغليف الإهداء من مكان واحد دون أي كود.</p>
			</div>
			<div style="display:flex;gap:10px;flex-wrap:wrap">
				<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" style="background:#FFDA38;color:#162540;border:0;font-weight:700;padding:4px 16px;border-radius:10px">معاينة المتجر ↗</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=tibaq_whatsapp' ) ); ?>" style="border-radius:10px">بوابة الدفع عبر واتساب</a>
			</div>
		</div>

		<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

		<?php if ( $coming_soon ) : ?>
			<div style="background:#FFF4DB;border:1px solid #F2D37D;border-radius:14px;padding:16px 20px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
				<div><strong>تنبيه مهم:</strong> وضع WooCommerce «قريباً (Coming Soon)» مفعّل حالياً، مما يحجب المتجر عن الزوار غير المسجلين.</div>
				<form method="post" style="margin:0">
					<?php wp_nonce_field( 'tibaq_publish_live_act' ); ?>
					<button type="submit" name="tibaq_publish_live" value="1" class="button button-primary" style="background:#162540;border-color:#162540;border-radius:10px">نشر المتجر للجميع الآن</button>
				</form>
			</div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'tibaq_save_settings_act' ); ?>

			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:18px">
				<div style="background:#fff;border:1px solid #E5E8EB;border-radius:14px;padding:20px">
					<h2 style="margin-top:0;color:#162540">1. الهوية والغلاف الرئيسي</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th><label for="tq_name">اسم المتجر بالعربية</label></th>
							<td><input id="tq_name" name="name" type="text" class="regular-text" value="<?php echo esc_attr( $opts['name'] ); ?>"></td>
						</tr>
						<tr>
							<th><label for="tq_label">الاسم الإنجليزي الصغير</label></th>
							<td><input id="tq_label" name="label" type="text" class="regular-text" dir="ltr" value="<?php echo esc_attr( $opts['label'] ); ?>"></td>
						</tr>
						<tr>
							<th><label for="tq_logo_id">الشعار (اتركه 0 لشعار طباق المتجهي)</label></th>
							<td>
								<div style="display:flex;align-items:center;gap:10px">
									<img id="tq_logo_prev" src="<?php echo esc_url( $logo_url ); ?>" alt="" style="width:44px;height:44px;object-fit:contain;border:1px solid #E5E8EB;border-radius:10px;padding:4px;background:#fff">
									<input id="tq_logo_id" name="logo_id" type="hidden" value="<?php echo (int) $opts['logo_id']; ?>">
									<button type="button" class="button tq-pick-media" data-target="tq_logo_id" data-preview="tq_logo_prev">اختيار شعار</button>
									<button type="button" class="button tq-clear-media" data-target="tq_logo_id" data-preview="tq_logo_prev" data-fallback="<?php echo esc_url( default_logo_url() ); ?>">افتراضي</button>
								</div>
							</td>
						</tr>
						<tr>
							<th><label for="tq_hero_image_id">صورة الغلاف (نسبة 3:1)</label></th>
							<td>
								<div style="display:flex;align-items:center;gap:10px">
									<img id="tq_hero_prev" src="<?php echo esc_url( $hero_url ); ?>" alt="" style="width:96px;height:36px;object-fit:cover;border:1px solid #E5E8EB;border-radius:8px">
									<input id="tq_hero_image_id" name="hero_image_id" type="hidden" value="<?php echo (int) $opts['hero_image_id']; ?>">
									<button type="button" class="button tq-pick-media" data-target="tq_hero_image_id" data-preview="tq_hero_prev">تغيير الصورة</button>
									<button type="button" class="button tq-clear-media" data-target="tq_hero_image_id" data-preview="tq_hero_prev" data-fallback="<?php echo esc_url( plugin_dir_url( PLUGIN_FILE ) . 'assets/demo/hero.webp' ); ?>">افتراضي</button>
								</div>
							</td>
						</tr>
						<tr>
							<th><label for="tq_hero_first">عنوان الغلاف (السطر الأول / الثاني)</label></th>
							<td style="display:flex;gap:8px">
								<input id="tq_hero_first" name="hero_first" type="text" style="width:48%" value="<?php echo esc_attr( $opts['hero_first'] ); ?>">
								<input name="hero_second" type="text" style="width:48%" value="<?php echo esc_attr( $opts['hero_second'] ); ?>">
							</td>
						</tr>
						<tr>
							<th><label for="tq_hero_desc">وصف الغلاف</label></th>
							<td><textarea id="tq_hero_desc" name="hero_desc" rows="2" class="large-text"><?php echo esc_textarea( $opts['hero_desc'] ); ?></textarea></td>
						</tr>
						<tr>
							<th><label for="tq_hero_cta">نص زر الغلاف</label></th>
							<td><input id="tq_hero_cta" name="hero_cta" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hero_cta'] ); ?>"></td>
						</tr>
					</table>
				</div>

				<div style="background:#fff;border:1px solid #E5E8EB;border-radius:14px;padding:20px">
					<h2 style="margin-top:0;color:#162540">2. واتساب، الشحن المجاني، وتغليف الإهداء</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th><label for="tq_wa">رقم واتساب (دولي بدون +)</label></th>
							<td>
								<input id="tq_wa" name="whatsapp" type="text" class="regular-text" dir="ltr" placeholder="9665XXXXXXXX" value="<?php echo esc_attr( $opts['whatsapp'] ); ?>">
								<p class="description">يُستخدم لزر الطلب السريع في السلة وبوابة الدفع عبر واتساب (الحالة الحالية للبوابة: <strong><?php echo $wa_enabled ? 'مفعّلة' : 'غير مفعّلة بعد'; ?></strong>).</p>
							</td>
						</tr>
						<tr>
							<th><label for="tq_free">حد الشحن المجاني</label></th>
							<td>
								<input id="tq_free" name="free_shipping_min" type="number" min="0" step="1" class="small-text" value="<?php echo (int) $opts['free_shipping_min']; ?>">
								<span><?php echo esc_html( currency_symbol_plain() ); ?> (ضع 0 لإخفاء شريط الشحن المجاني)</span>
							</td>
						</tr>
						<tr>
							<th>تغليف الإهداء الاختياري</th>
							<td>
								<label><input type="checkbox" name="gift_wrap_enabled" value="1" <?php checked( ! empty( $opts['gift_wrap_enabled'] ) ); ?>> تفعيل خيار تغليف هدية فاخر في درج السلة</label><br><br>
								<label>الرسوم: <input name="gift_wrap_fee" type="number" min="0" step="1" class="small-text" value="<?php echo (int) $opts['gift_wrap_fee']; ?>"> <?php echo esc_html( currency_symbol_plain() ); ?></label><br><br>
								<input name="gift_wrap_label" type="text" class="regular-text" value="<?php echo esc_attr( $opts['gift_wrap_label'] ); ?>">
							</td>
						</tr>
						<tr>
							<th><label for="tq_email">بريد خدمة العملاء</label></th>
							<td><input id="tq_email" name="email" type="email" class="regular-text" dir="ltr" value="<?php echo esc_attr( $opts['email'] ); ?>"></td>
						</tr>
						<tr>
							<th><label for="tq_cr">السجل التجاري / رقم التوثيق</label></th>
							<td><input id="tq_cr" name="cr_number" type="text" class="regular-text" placeholder="السجل التجاري: 1010XXXXXX" value="<?php echo esc_attr( $opts['cr_number'] ); ?>"></td>
						</tr>
						<tr>
							<th>خيارات التشغيل</th>
							<td>
								<label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $opts['enabled'] ) ); ?>> تفعيل واجهة متجر هدايا طباق للجميع</label><br>
								<label><input type="checkbox" name="skin_wc_pages" value="1" <?php checked( ! empty( $opts['skin_wc_pages'] ) ); ?>> توحيد تصميم السلة والدفع وحسابي والسياسات</label><br>
								<label><input type="checkbox" name="sa_checkout_ux" value="1" <?php checked( ! empty( $opts['sa_checkout_ux'] ) ); ?>> تفعيل تحسينات السوق العربي (عملة RTL وعناوين مرنة)</label><br>
								<label><input type="checkbox" name="show_trust_badges" value="1" <?php checked( ! empty( $opts['show_trust_badges'] ) ); ?>> عرض شارات وسائل الدفع المفعّلة في التذييل</label>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<div style="background:#fff;border:1px solid #E5E8EB;border-radius:14px;padding:20px;margin-top:18px">
				<h2 style="margin-top:0;color:#162540">3. نبذة المتجر والأسئلة السريعة والتذييل</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th><label for="tq_about_title">عنوان النبذة</label></th>
						<td><input id="tq_about_title" name="about_title" type="text" class="regular-text" value="<?php echo esc_attr( $opts['about_title'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="tq_about_text">نص «عن المتجر»</label></th>
						<td><textarea id="tq_about_text" name="about_text" rows="2" class="large-text"><?php echo esc_textarea( $opts['about_text'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="tq_shipping_text">ملخص التوصيل والشحن</label></th>
						<td><textarea id="tq_shipping_text" name="shipping_text" rows="2" class="large-text"><?php echo esc_textarea( $opts['shipping_text'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="tq_return_text">ملخص الاستبدال والإرجاع</label></th>
						<td><textarea id="tq_return_text" name="return_text" rows="2" class="large-text"><?php echo esc_textarea( $opts['return_text'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="tq_footer_note">سطر حقوق التذييل</label></th>
						<td><input id="tq_footer_note" name="footer_note" type="text" class="regular-text" value="<?php echo esc_attr( $opts['footer_note'] ); ?>"></td>
					</tr>
				</table>
				<p><button type="submit" name="tibaq_save_settings" value="1" class="button button-primary button-hero" style="background:#162540;border-color:#162540;border-radius:12px">حفظ جميع الإعدادات</button></p>
			</div>
		</form>

		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:18px;margin-top:18px">
			<div style="background:#fff;border:1px solid #E5E8EB;border-radius:14px;padding:20px">
				<h2 style="margin-top:0;color:#162540">استيراد منتجات العرض (6 ألعاب وهدايا)</h2>
				<p>يُضيف 6 منتجات تجريبية (ألعاب لوحية، ألعاب ورقية، وهدية متغيرة الألوان مع مخزون مشترك وخصم تجريبي) بضغطة زر دون المساس بأي منتجات موجودة.</p>
				<form method="post">
					<?php wp_nonce_field( 'tibaq_import_demo_act' ); ?>
					<p><label><input type="checkbox" name="tibaq_confirm_demo" value="1" required> أفهم أن هذه العينات ستُنشر في المتجر للعرض والتجربة.</label></p>
					<button type="submit" name="tibaq_import_demo" value="1" class="button button-secondary">استيراد منتجات العرض الآن</button>
				</form>
			</div>
			<div style="background:#fff;border:1px solid #E5E8EB;border-radius:14px;padding:20px">
				<h2 style="margin-top:0;color:#162540">صفحات السياسات والروابط السريعة</h2>
				<p>يتأكد من وجود صفحات: الشحن والتوصيل، الاستبدال والإرجاع، الشروط والأحكام، وسياسة الخصوصية وربطها تلقائياً بالتذييل.</p>
				<form method="post">
					<?php wp_nonce_field( 'tibaq_sync_policies_act' ); ?>
					<button type="submit" name="tibaq_sync_policies" value="1" class="button">فحص وإنشاء صفحات السياسات</button>
					<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>">إدارة المنتجات</a>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders' ) ); ?>">الطلبات</a>
				</form>
			</div>
		</div>
	</div>
	<script>
	jQuery(function($){
		$('.tq-pick-media').on('click', function(){
			var btn = $(this), target = $('#' + btn.data('target')), prev = $('#' + btn.data('preview'));
			var frame = wp.media({ title: 'اختر صورة', multiple: false, library: { type: 'image' } });
			frame.on('select', function(){
				var att = frame.state().get('selection').first().toJSON();
				target.val(att.id);
				prev.attr('src', att.url);
			});
			frame.open();
		});
		$('.tq-clear-media').on('click', function(){
			var btn = $(this);
			$('#' + btn.data('target')).val(0);
			$('#' + btn.data('preview')).attr('src', btn.data('fallback'));
		});
	});
	</script>
	<?php
}
