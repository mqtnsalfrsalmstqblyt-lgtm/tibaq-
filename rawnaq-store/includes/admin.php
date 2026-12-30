<?php
namespace Rawnaq\Store;

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', static function (): void {
	add_menu_page(
		'متجر رونق',
		'متجر رونق',
		'manage_options',
		'rawnaq-store',
		__NAMESPACE__ . '\\render_admin_page',
		'dashicons-superhero-alt',
		56
	);
} );

add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
	if ( 'toplevel_page_rawnaq-store' !== $hook ) {
		return;
	}
	wp_enqueue_media();
} );

add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), static function ( array $links ): array {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=rawnaq-store' ) ) . '">إعدادات المتجر</a>' );
	return $links;
} );

add_action( 'admin_notices', static function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! class_exists( 'WooCommerce' ) ) {
		echo '<div class="notice notice-warning"><p><strong>متجر رونق:</strong> يرجى تثبيت وتفعيل إضافة <strong>WooCommerce</strong> لتشغيل المتجر والمنتجات والطلبات.</p></div>';
	}
	if ( function_exists( 'is_plugin_active' ) && ( is_plugin_active( 'rawnaq-accessories/rawnaq-accessories.php' ) || is_plugin_active( 'rawnaq-ux-upgrade/rawnaq-ux-upgrade.php' ) ) ) {
		echo '<div class="notice notice-warning"><p><strong>تنبيه مهم:</strong> يرجى تعطيل النسخ القديمة (<code>rawnaq-accessories</code> أو <code>rawnaq-ux-upgrade</code>) لأن إضافة <strong>متجر رونق v' . esc_html( VERSION ) . '</strong> تغني عنها بالكامل دون أي تعارض.</p></div>';
	}
} );

function render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';

	if ( isset( $_POST['rawnaq_save_settings'] ) ) {
		check_admin_referer( 'rawnaq_save_settings_act' );
		update_option( OPTION_KEY, sanitize_settings( $_POST ), true );
		$notice = '<div class="notice notice-success is-dismissible"><p>تم حفظ إعدادات متجر رونق بنجاح.</p></div>';
	}

	if ( isset( $_POST['rawnaq_import_demo'] ) ) {
		check_admin_referer( 'rawnaq_import_demo_act' );
		if ( empty( $_POST['rawnaq_confirm_demo'] ) ) {
			$notice = '<div class="notice notice-error"><p>يرجى تأكيد الموافقة على نشر منتجات العرض أولاً.</p></div>';
		} else {
			$res = import_demo_catalog();
			if ( '' !== $res['error'] ) {
				$notice = '<div class="notice notice-error"><p>' . esc_html( $res['error'] ) . '</p></div>';
			} else {
				$notice = '<div class="notice notice-success is-dismissible"><p>تم استيراد <strong>' . (int) $res['created'] . '</strong> قطع تجريبية بنجاح (وتم تجاوز ' . (int) $res['skipped'] . ' موجودة مسبقاً).</p></div>';
			}
		}
	}

	if ( isset( $_POST['rawnaq_sync_policies'] ) ) {
		check_admin_referer( 'rawnaq_sync_policies_act' );
		ensure_policy_pages();
		$notice = '<div class="notice notice-success is-dismissible"><p>تم التأكد من وجود جميع صفحات السياسات الأربع وربطها بالتذييل.</p></div>';
	}

	if ( isset( $_POST['rawnaq_publish_live'] ) ) {
		check_admin_referer( 'rawnaq_publish_live_act' );
		update_option( 'woocommerce_coming_soon', 'no' );
		$notice = '<div class="notice notice-success is-dismissible"><p>تم نشر المتجر للجميع وإلغاء وضع «قريباً».</p></div>';
	}

	$opts        = get_settings();
	$coming_soon = ( 'yes' === get_option( 'woocommerce_coming_soon', 'no' ) );
	$wa_settings = get_option( 'woocommerce_rawnaq_whatsapp_settings', [] );
	$wa_enabled  = ( 'yes' === ( $wa_settings['enabled'] ?? 'no' ) );
	$logo_url    = brand_logo_url( $opts ) ?: default_logo_url();
	$hero_url    = hero_image_url( $opts );
	?>
	<div class="wrap" dir="rtl" style="max-width:980px;font-family:Tahoma,Arial,sans-serif">
		<div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;background:#3D071B;color:#fff;padding:20px 24px;border-radius:16px;margin:16px 0 20px;border-bottom:4px solid #A1134B">
			<div>
				<h1 style="margin:0;color:#fff;font-size:22px">متجر رونق — لوحة الإدارة <span style="font-size:13px;background:#A1134B;color:#fff;padding:2px 10px;border-radius:999px;margin-right:8px">v<?php echo esc_html( VERSION ); ?></span></h1>
				<p style="margin:6px 0 0;color:#F0DDE4">تحكّم بهوية المتجر، الغلاف، رقم واتساب، الشحن المجاني، والتغليف المخملي من مكان واحد دون أي برمجة.</p>
			</div>
			<div style="display:flex;gap:10px;flex-wrap:wrap">
				<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" style="background:#6EE6B8;color:#2A0412;border:0;font-weight:700;padding:4px 16px;border-radius:10px">معاينة المتجر ↗</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=rawnaq_whatsapp' ) ); ?>" style="border-radius:10px">بوابة الدفع عبر واتساب</a>
			</div>
		</div>

		<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

		<?php if ( $coming_soon ) : ?>
			<div style="background:#FDF4F7;border:1px solid #E7C8D4;border-radius:14px;padding:16px 20px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
				<div><strong>تنبيه مهم:</strong> وضع WooCommerce «قريباً (Coming Soon)» مفعّل حالياً وقد يحجب المتجر عن الزوار.</div>
				<form method="post" style="margin:0">
					<?php wp_nonce_field( 'rawnaq_publish_live_act' ); ?>
					<button type="submit" name="rawnaq_publish_live" value="1" class="button button-primary" style="background:#A1134B;border-color:#A1134B;border-radius:10px">نشر المتجر للجميع الآن</button>
				</form>
			</div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'rawnaq_save_settings_act' ); ?>

			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:18px">
				<div style="background:#fff;border:1px solid #E7DDD6;border-radius:14px;padding:20px">
					<h2 style="margin-top:0;color:#3D071B">1. الهوية والغلاف الرئيسي</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th><label for="rn_name">اسم المتجر بالعربية</label></th>
							<td><input id="rn_name" name="name" type="text" class="regular-text" value="<?php echo esc_attr( $opts['name'] ); ?>"></td>
						</tr>
						<tr>
							<th><label for="rn_label">الاسم الإنجليزي الصغير</label></th>
							<td><input id="rn_label" name="label" type="text" class="regular-text" dir="ltr" value="<?php echo esc_attr( $opts['label'] ); ?>"></td>
						</tr>
						<tr>
							<th><label for="rn_logo_id">الشعار (اتركه 0 لشعار رونق المتجهي)</label></th>
							<td>
								<div style="display:flex;align-items:center;gap:10px">
									<img id="rn_logo_prev" src="<?php echo esc_url( $logo_url ); ?>" alt="" style="width:44px;height:44px;object-fit:contain;border:1px solid #E7DDD6;border-radius:10px;padding:4px;background:#fff">
									<input id="rn_logo_id" name="logo_id" type="hidden" value="<?php echo (int) $opts['logo_id']; ?>">
									<button type="button" class="button rn-pick-media" data-target="rn_logo_id" data-preview="rn_logo_prev">اختيار شعار</button>
									<button type="button" class="button rn-clear-media" data-target="rn_logo_id" data-preview="rn_logo_prev" data-fallback="<?php echo esc_url( default_logo_url() ); ?>">افتراضي</button>
								</div>
							</td>
						</tr>
						<tr>
							<th><label for="rn_hero_image_id">صورة الغلاف</label></th>
							<td>
								<div style="display:flex;align-items:center;gap:10px">
									<img id="rn_hero_prev" src="<?php echo esc_url( $hero_url ); ?>" alt="" style="width:96px;height:40px;object-fit:cover;border:1px solid #E7DDD6;border-radius:8px">
									<input id="rn_hero_image_id" name="hero_image_id" type="hidden" value="<?php echo (int) $opts['hero_image_id']; ?>">
									<button type="button" class="button rn-pick-media" data-target="rn_hero_image_id" data-preview="rn_hero_prev">تغيير الصورة</button>
									<button type="button" class="button rn-clear-media" data-target="rn_hero_image_id" data-preview="rn_hero_prev" data-fallback="<?php echo esc_url( plugin_dir_url( PLUGIN_FILE ) . 'assets/demo/hero-accessories.webp' ); ?>">افتراضي</button>
								</div>
							</td>
						</tr>
						<tr>
							<th><label for="rn_eyebrow">السطر التعريفي العلوي</label></th>
							<td><input id="rn_eyebrow" name="hero_eyebrow" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hero_eyebrow'] ); ?>"></td>
						</tr>
						<tr>
							<th><label for="rn_title">عنوان الغلاف الرئيسي</label></th>
							<td><input id="rn_title" name="hero_title" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hero_title'] ); ?>"></td>
						</tr>
						<tr>
							<th><label for="rn_desc">وصف الغلاف</label></th>
							<td><textarea id="rn_desc" name="hero_desc" rows="2" class="large-text"><?php echo esc_textarea( $opts['hero_desc'] ); ?></textarea></td>
						</tr>
						<tr>
							<th><label for="rn_cta">نص زر الغلاف</label></th>
							<td><input id="rn_cta" name="hero_cta" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hero_cta'] ); ?>"></td>
						</tr>
					</table>
				</div>

				<div style="background:#fff;border:1px solid #E7DDD6;border-radius:14px;padding:20px">
					<h2 style="margin-top:0;color:#3D071B">2. واتساب، الشحن المجاني، والتغليف المخملي</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th><label for="rn_wa">رقم واتساب (دولي بدون +)</label></th>
							<td>
								<input id="rn_wa" name="whatsapp" type="text" class="regular-text" dir="ltr" placeholder="9665XXXXXXXX" value="<?php echo esc_attr( $opts['whatsapp'] ); ?>">
								<p class="description">يُستخدم لزر الطلب السريع وبوابة الدفع عبر واتساب (حالة البوابة: <strong><?php echo $wa_enabled ? 'مفعّلة' : 'غير مفعّلة بعد'; ?></strong>).</p>
							</td>
						</tr>
						<tr>
							<th><label for="rn_free">حد الشحن المجاني</label></th>
							<td>
								<input id="rn_free" name="free_shipping_min" type="number" min="0" step="1" class="small-text" value="<?php echo (int) $opts['free_shipping_min']; ?>">
								<span><?php echo esc_html( currency_symbol_plain() ); ?> (ضع 0 لإخفاء شريط الشحن المجاني)</span>
							</td>
						</tr>
						<tr>
							<th>تغليف الإهداء المخملي</th>
							<td>
								<label><input type="checkbox" name="gift_wrap_enabled" value="1" <?php checked( ! empty( $opts['gift_wrap_enabled'] ) ); ?>> تفعيل خيار التغليف المخملي في درج السلة</label><br><br>
								<label>الرسوم: <input name="gift_wrap_fee" type="number" min="0" step="1" class="small-text" value="<?php echo (int) $opts['gift_wrap_fee']; ?>"> <?php echo esc_html( currency_symbol_plain() ); ?></label><br><br>
								<input name="gift_wrap_label" type="text" class="regular-text" value="<?php echo esc_attr( $opts['gift_wrap_label'] ); ?>">
							</td>
						</tr>
						<tr>
							<th><label for="rn_email">بريد خدمة العميلات</label></th>
							<td><input id="rn_email" name="email" type="email" class="regular-text" dir="ltr" value="<?php echo esc_attr( $opts['email'] ); ?>"></td>
						</tr>
						<tr>
							<th><label for="rn_cr">السجل التجاري / رقم التوثيق</label></th>
							<td><input id="rn_cr" name="cr_number" type="text" class="regular-text" placeholder="السجل التجاري: 1010XXXXXX" value="<?php echo esc_attr( $opts['cr_number'] ); ?>"></td>
						</tr>
						<tr>
							<th>خيارات التشغيل</th>
							<td>
								<label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $opts['enabled'] ) ); ?>> تفعيل واجهة متجر رونق للجميع</label><br>
								<label><input type="checkbox" name="skin_wc_pages" value="1" <?php checked( ! empty( $opts['skin_wc_pages'] ) ); ?>> توحيد تصميم السلة والدفع وحسابي والسياسات</label><br>
								<label><input type="checkbox" name="sa_checkout_ux" value="1" <?php checked( ! empty( $opts['sa_checkout_ux'] ) ); ?>> تفعيل تحسينات السوق العربي (عملة RTL وعناوين مرنة)</label><br>
								<label><input type="checkbox" name="show_trust_badges" value="1" <?php checked( ! empty( $opts['show_trust_badges'] ) ); ?>> عرض شارات وسائل الدفع المفعّلة في التذييل</label>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<div style="background:#fff;border:1px solid #E7DDD6;border-radius:14px;padding:20px;margin-top:18px">
				<h2 style="margin-top:0;color:#3D071B">3. نبذة رونق والأسئلة السريعة والتذييل</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th><label for="rn_about_title">عنوان النبذة</label></th>
						<td><input id="rn_about_title" name="about_title" type="text" class="regular-text" value="<?php echo esc_attr( $opts['about_title'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="rn_about_text">نص «عن رونق»</label></th>
						<td><textarea id="rn_about_text" name="about_text" rows="2" class="large-text"><?php echo esc_textarea( $opts['about_text'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="rn_shipping_text">ملخص التغليف والشحن</label></th>
						<td><textarea id="rn_shipping_text" name="shipping_text" rows="2" class="large-text"><?php echo esc_textarea( $opts['shipping_text'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="rn_return_text">ملخص الاستبدال والإرجاع</label></th>
						<td><textarea id="rn_return_text" name="return_text" rows="2" class="large-text"><?php echo esc_textarea( $opts['return_text'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="rn_footer_note">سطر حقوق التذييل</label></th>
						<td><input id="rn_footer_note" name="footer_note" type="text" class="regular-text" value="<?php echo esc_attr( $opts['footer_note'] ); ?>"></td>
					</tr>
				</table>
				<p><button type="submit" name="rawnaq_save_settings" value="1" class="button button-primary button-hero" style="background:#A1134B;border-color:#A1134B;border-radius:12px">حفظ جميع الإعدادات</button></p>
			</div>
		</form>

		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:18px;margin-top:18px">
			<div style="background:#fff;border:1px solid #E7DDD6;border-radius:14px;padding:20px">
				<h2 style="margin-top:0;color:#3D071B">استيراد تشكيلة العرض (8 قطع إكسسوارات)</h2>
				<p>يُضيف 8 قطع أصلية (أقراط، سلاسل، أساور، أطقم إهداء، وخاتم متغير بمقاسات 5–9 ومخزون مشترك) بضغطة زر دون المساس بأي منتجات موجودة.</p>
				<form method="post">
					<?php wp_nonce_field( 'rawnaq_import_demo_act' ); ?>
					<p><label><input type="checkbox" name="rawnaq_confirm_demo" value="1" required> أفهم أن هذه القطع ستُنشر في المتجر للعرض والتجربة.</label></p>
					<button type="submit" name="rawnaq_import_demo" value="1" class="button button-secondary">استيراد تشكيلة العرض الآن</button>
				</form>
			</div>
			<div style="background:#fff;border:1px solid #E7DDD6;border-radius:14px;padding:20px">
				<h2 style="margin-top:0;color:#3D071B">صفحات السياسات والروابط السريعة</h2>
				<p>يتأكد من وجود صفحات: الشحن والتوصيل، الاستبدال والإرجاع، الشروط والأحكام، وسياسة الخصوصية وربطها تلقائياً بالتذييل.</p>
				<form method="post">
					<?php wp_nonce_field( 'rawnaq_sync_policies_act' ); ?>
					<button type="submit" name="rawnaq_sync_policies" value="1" class="button">فحص وإنشاء صفحات السياسات</button>
					<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>">إدارة المنتجات</a>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders' ) ); ?>">الطلبات</a>
				</form>
			</div>
		</div>
	</div>
	<script>
	jQuery(function($){
		$('.rn-pick-media').on('click', function(){
			var btn = $(this), target = $('#' + btn.data('target')), prev = $('#' + btn.data('preview'));
			var frame = wp.media({ title: 'اختاري صورة', multiple: false, library: { type: 'image' } });
			frame.on('select', function(){
				var att = frame.state().get('selection').first().toJSON();
				target.val(att.id);
				prev.attr('src', att.url);
			});
			frame.open();
		});
		$('.rn-clear-media').on('click', function(){
			var btn = $(this);
			$('#' + btn.data('target')).val(0);
			$('#' + btn.data('preview')).attr('src', btn.data('fallback'));
		});
	});
	</script>
	<?php
}
