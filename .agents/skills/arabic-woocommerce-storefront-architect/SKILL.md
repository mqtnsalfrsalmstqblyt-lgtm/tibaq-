---
name: arabic-woocommerce-storefront-architect
description: معيار وهندسة شاملة لبناء أو تطوير أو تدقيق متاجر WooCommerce عربية (عبايات، مجوهرات، عطور، هدايا، أزياء) بمستوى تجاري قابل للبيع والإطلاق — يغطي البنية المستقلة عن القالب، توازن الواجهة RTL، توافق WooCommerce Blocks وHPOS، بوابة الدفع عبر واتساب، المخزون المشترك بين المقاسات، ضبط العملة العربية <bdi>، الأمان، والتحقق الشامل بـ Docker والمتصفح. استخدم هذه المهارة دائماً عند بناء متجر إلكتروني جديد أو إصلاح/تدقيق متجر WooCommerce عربي.
---
# Arabic WooCommerce Storefront Architect (معيار بناء وتدقيق المتاجر العربية)

هذه المهارة توثّق القواعد الهندسية والتصميمية والتجارية المثبتة عملياً من بناء وتطوير متاجر WooCommerce عربية إنتاجية (مرجع `atheela-store v1.1.2` و`falulah-store v3.0.3` و`tibaq-gifts-store v3.1.1`) وتمنع تكرار الأخطاء الشائعة في القوالب/الإضافات المكدّسة أو المنسوخة.

---

## 1. البنية المعمارية والنظافة الهندسية (Zero Bloat & Theme-Agnostic)

1. **استقلالية تامة عن القالب (Classic + FSE Block + Custom Standalone Themes)**:
   - اعرض الصفحة الرئيسية (`/`) وصفحة المتجر (`/shop/`) عبر `template_include` بقالب مستقل نظيف، لا عبر خطافات خاصة بقالب واحد مثل `generate_header` أو `generate_before_main_content` أو `storefront_header`.
   - وحّد صفحات WooCommerce التفاعلية (`/cart/`، `/checkout/`، `/my-account/`، `/product/...`) وصفحات السياسات (الشحن، الاستبدال، الشروط، الخصوصية) بنفس الهيدر والفوتر مع إخفاء كروم **جميع أنواع القوالب** في `assets/wc-pages.css`:
     - القوالب المخصّصة والمستقلة: `body.<prefix>-wc-page > header:not(.<prefix>-wc-header)`، `body.<prefix>-wc-page > footer:not(.<prefix>-wc-footer)`، `#page > header/footer:not(...)`، `.site > header/footer:not(...)`، `header.mast`، `footer.bottom`.
     - قوالب Classic: `#masthead`، `.site-header`، `.site-footer`، `#right-sidebar`.
     - قوالب الكتل FSE: `header.wp-block-template-part`، `footer.wp-block-template-part`، `.wp-site-blocks > header/footer:not(...)`، `.wp-site-blocks search`، `.wp-block-search`.
   - **منع تراكم الحواف دون فقدان الهامش في القوالب ذات `<main>` المباشر**: صفّر `padding-inline` في الحاويات المتداخلة (`#page`, `.site-content`, `#content`, `#primary`, `#primary main#main`, `.inside-article`, `.entry-content`) وطبّق `max-width: 1180px` و`padding-inline` مرة واحدة فقط على `#primary, .wp-site-blocks > main, body.<prefix>-wc-page > main` حتى لا يضيق الدفع ولا يلتصق بحافة شاشة `360px`.
   - **تعريب عناوين WooCommerce الافتراضية تلقائياً**: مرّر مرشّح `the_title` على الصفحات التفاعلية لتعريب `Cart / Checkout / My account / Shop` تلقائياً إذا أُنشئت الصفحات قبل تحميل ترجمة WooCommerce.
2. **متجر عام للجميع افتراضياً وتوقيت رؤوس العزل الصحيح**:
   - لا تحجب الواجهة عن الزوار، ولا تحقن `noindex` في الصفحات العامة؛ أرسل `Cache-Control: private, no-store` و`X-Robots-Tag: noindex, nofollow` في الصفحات التفاعلية فقط (`/cart/`، `/checkout/`، `/my-account/`، `is_wc_endpoint_url()`) **عبر خطاف `template_redirect` (أولوية `1`) وليس `send_headers`** لأن الدوال الشرطية (`is_cart()`, `is_checkout()`) لا تكون جاهزة بعد عند `send_headers`.
   - نبّه المدير فقط إن كان `woocommerce_coming_soon` مفعّلاً مع زر نشر بضغطة واحدة، أو إن كانت نسخة قديمة من الإضافة مفعّلة بالتوازي.
3. **وحدات صغيرة ومنظمة — مصدر واحد للحقيقة**:
   - افصل المسؤوليات بوضوح: `settings.php`، `catalog.php`، `ajax.php`، `woocommerce.php`، `admin.php`، `class-wc-gateway-whatsapp.php`، `class-wc-gateway-whatsapp-blocks.php`، `templates/storefront.php`، `assets/storefront.css`، `assets/storefront.js`، `assets/wc-pages.css`، `assets/wc-pages.js`، `assets/wc-whatsapp-blocks.js`.
   - **ممنوع تكرار CSS/JS داخل سلاسل PHP heredoc** أو تكديس ملفات CSS بحرب `!important`. ضمّن دائماً قاعدتين عالميتين في `storefront.css`: `[hidden] { display: none !important; }` و**إخفاء `.screen-reader-text` بصرياً** لأن WooCommerce 9+/11+ يحقن `<span class="screen-reader-text">` داخل `get_price_html()` للأسعار المخفّضة ونطاقات المنتجات المتغيرة، وبدون إخفائه تنفجر ارتفاعات البطاقات وتُقصّ أزرار الجوال.
   - **الخطوط والشعار**: ضمّن الخطوط العربية محلياً بصيغة `woff2` مع `preload` و`font-display: swap` دون طلبات خارجية ودون `onclick`/`onload` المخالفة لـ CSP. لا تورّث `custom_logo` القديم من القالب عند اختيار الشعار المتجهي SVG (`logo_id = 0`).
4. **صفر تسرب من مشاريع أو مجالات سابقة (Zero Leakage)**:
   - طابق البادئة، الدوال، نصوص البحث والتحميل، اسم المتجر الديناميكي (حتى داخل وصف بوابة واتساب)، المنتجات التجريبية، ورقم الإصدار الموحد بنسبة 100%.

---

## 2. قواعد UX/UI والتوازن البصري للواجهة العربية (Anti-AI-Slop)

1. **ترتيب المحتوى حسب رحلة المشتري (User Flow First)**:
   - هيدر أبيض خفيف → هيرو مضغوط ومتوازن (على الجوال `<= 190px` ليظهر أول منتجين وسعريهما وأزرار الإضافة فوق الطيّة) → قسم المنتجات + شريط التصنيفات + شبكة المنتجات → فوتر هادئ وموحد بشارات دفع متزامنة فعلياً.
2. **الأيقونات والشارات والأزرار والهيدر على الجوال**:
   - **شارة عدّاد السلة والمفضلة (تمدد للخارج في RTL ومخفية عند `0`)**: أخفِ الشارة تماماً (`hidden`) عند `0`، وثبّتها نحو الخارج بـ `top: 1px; inset-inline-start: 23px;` (و`17px` على `<= 390px` مع هامش حاوية `12px` على الأقل حتى تبقى شارة الخانتين `10+` داخل `x >= 0` دون تغطية مقبض الحقيبة ودون قصّ عند حافة الشاشة) مع `display: inline-flex; font-variant-numeric: tabular-nums; pointer-events: none;`.
   - **إشعار الإضافة السفلي (`.toast`) في RTL**: ممنوع توسيطه بـ `inset-inline-start: 50%; transform: translateX(50%)` لأنه يحصر العرض المتاح في `50%` من عرض الشاشة (`~180px` على جوال `360px`) ويكسر الجمل القصيرة على سطرين. استخدم دائماً: `position: fixed; bottom: 20px; inset-inline: 16px; width: fit-content; max-width: calc(100vw - 32px); margin-inline: auto;` ليبقى الإشعار رشيقاً على سطر واحد.
   - **جميع قوائم الاختيار (`<select>`) وحقل البحث (`input[type="search"]`)**: عطّل السهم الافتراضي في جميع قوائم `<select>` (الترتيب ودرج التصفية معاً) عبر `appearance: none; -webkit-appearance: none; padding-inline: 14px 34px;` مع سهم SVG مضمّن متوازن (`no-repeat left 11px center`)؛ وأخفِ زر المسح الافتراضي في WebKit (`::-webkit-search-cancel-button { appearance: none; }`) عند وجود زر مسح مخصّص.
   - **هيدر سطح المكتب وصفحات WooCommerce على الجوال (`320px–640px`)**: تأكّد من إخفاء زر القائمة `.icon-btn.menu-toggle` على سطح المكتب بأولوية CSS أعلى من `.icon-btn`؛ وحافظ على هيدر صفحات WooCommerce والسياسات على **سطر واحد مشدود داخل حدود `360px`** (`x >= 0` بلا قصّ، زر عودة مختصر، إخفاء الشعار الفرعي اللاتيني على الشاشات الضيقة).
   - **بطاقة المنتج والمعاينة والدرج**: زر المفضلة دائرة بيضاء ناعمة (`34–36px`) متمركزة بدقة؛ والسعر + زر الإضافة داخل حدود البطاقة بلا قصّ حتى عرض `360px`. امنح `.detail-top-meta` في المعاينة السريعة `padding-inline-end: 48px`، واجعل عدّاد الكمية في درج السلة مضغوطاً (`align-self: flex-start`).
3. **تنسيق كامل لصفحات السلة والدفع (Blocks + Classic) و«حسابي» (`/my-account/`)**:
   - نسّق كلاً من Checkout Blocks وClassic `[woocommerce_checkout]` (بطاقة `#customer_details` + بطاقة `#order_review` + صندوق `#payment` + حقول `44px` بعمود كامل `form-row-first/last` على الجوال `<= 640px`).
   - نسّق صفحة «حسابي» بالكامل: بطاقات تسجيل الدخول/التسجيل، شريط تنقّل الحساب الجانبي على سطح المكتب وتحوّله إلى **شريط كبسولات أفقي قابل للتمرير** على الجوال، وجدول الطلبات وبطاقات العناوين.
4. **اتجاه الوحدات والعدادات الرقمية في RTL + الأداء البصري**:
   - أي قيمة تجمع رقماً مع حرف عربي (مثل `15 د`) توضع داخل `<bdi dir="rtl">` حتى لا تنقلب إلى `د 15`؛ وأي عدّاد رقمي بشرطة مائلة (مثل `0 / 160`) يُوضع داخل عنصر `dir="ltr"` حتى لا ينقلب إلى `160 / 0`.
   - روابط مباشرة `#piece-ID` مع AJAX fallback ومسح الهاش عند الإغلاق، و`loading="eager"` لأول 4 بطاقات و`lazy` لما بعدها.

---

## 3. قواعد WooCommerce 11+ وHPOS وBlocks وRTL (إلزامية)

1. **التوافق الكامل مع HPOS وCheckout Blocks ومزامنة Store API**:
   - صرّح بالتوافق مع `custom_order_tables` و`cart_checkout_blocks` في `before_woocommerce_init`. ممنوع حجب Store API (`/wc/store/cart` أو `/wc/store/checkout`).
   - اشترك في `window.wp.data.subscribe(..., 'wc/store/cart')` داخل `wc-pages.js` لمزامنة عدّاد السلة تلقائياً عند تعديل الكميات في Block Cart.
2. **حقول الدفع الإضافية الرسمية وبوابة واتساب (Classic + Blocks معاً)**:
   - سجّل حقول الإهداء أو الملاحظات الإضافية عبر `woocommerce_register_additional_checkout_field` مع حفظ المسوّدة في `WC()->session` (فلا تضيع عند فتح تبويب جديد) وحقنها تلقائياً في Blocks وClassic وتوحيد مفتاح الميتا (`_wc_other/...`).
   - نفّذ `WC_Payment_Gateway` و`AbstractPaymentMethodType` مع قراءة اسم المتجر ديناميكياً وتضمين عبارة الإهداء والتغليف في رسالة واتساب، إلى جانب زر «طلب سريع عبر واتساب» في درج السلة.
3. **تفعيل الشحن المجاني تلقائياً (`woocommerce_package_rates`)**:
   - عند تأهّل الطلب للشحن المجاني (`free_shipping`)، أخفِ الشحن المدفوع (`flat_rate`) تلقائياً مع إبقاء الاستلام المحلي (`local_pickup`) إن وُجد.
4. **قاعدة اتجاه العملة العربية داخل `<bdi>` + مرونة العناوين**:
   - افرض `direction: rtl !important; unicode-bidi: isolate !important;` على `bdi` واضبط `woocommerce_currency_pos` على `right_space`.
   - اجعل `postcode` و`state` اختياريين لدول الخليج والعرب دون تكرار `(اختياري)`، وحوّل الأرقام العربية الهندية في حقل الجوال إلى أرقام قياسية تلقائياً.
5. **المخزون المشترك (`stockId`) والمنتجات المتغيرة وتغليف الإهداء وفك ترميز السمات**:
   - مرّر `get_stock_managed_by_id()` كـ `stockId` وافرض الحد المشترك في المعاينة السريعة ودرج السلة والخادم (`409`).
   - **فك ترميز سمات التنوع العربية المخصّصة في درج السلة**: مرّر المنتج الأب إلى `wc_attribute_label( $tax, $parent )` مع احتياطي `rawurldecode()` حتى لا يظهر `%d9%84...` في درج السلة.
   - أنشئ المنتجات ذات المقاسات أو الخيارات كمنتجات متغيرة حقيقية (`WC_Product_Variable`)، واحفظ رسوم التغليف عبر جلسة WooCommerce + `woocommerce_cart_calculate_fees` + خطافَي الحفظ (`woocommerce_store_api_checkout_update_order_meta` و`woocommerce_checkout_create_order`).
   - احمِ Regex العربي بحدود الكلمة حتى لا تطابق «إكسسوارات» كلمة «سوار».

---

## 4. الأمان وجودة الكود

- Nonces + capability checks + `POST` + تعقيم وتهريب + معالجة آمنة لاستجابات JSON + توافق CSP وHPOS + `uninstall.php` نظيف لا يمس منتجات أو طلبات التاجر.

---

## 5. بوابة التحقق الإلزامية قبل إصدار أي حزمة ZIP

1. **الفحص الساكن**: `php -l`، `node --check`، توازن أقواس CSS، XML للـ SVG، فحص `0` تسرب وتطابق الإصدار.
2. **Docker E2E معزول**: WordPress + MariaDB + WooCommerce 11+ (على قالب FSE محايد؛ مرّر `--user 33:33` و`php -d memory_limit=512M /usr/local/bin/wp` مع حاوية `wordpress:cli`) + اختبارات API (`curl`/Python: المخزون المشترك `409`، تغليف الإهداء والجلسة، Store API `200`، ورؤوس `no-store`/`noindex` على `/cart/` و`/checkout/` و`/my-account/` فقط).
3. **تدقيق بصري بالمتصفح الحقيقي (Desktop `1280×800` + Mobile `390×844` و`360×800`)**:
   - 0 أخطاء كونسول، 0 صور مكسورة، 0 تمدد أفقي (`scrollWidth <= innerWidth`).
   - `headerCount === 1` و`footerCount === 1` في جميع الصفحات الداخلية (لا تكرار مع أي قالب)، مع هوامش جانبية مريحة لحاوية `<main>` على `360px`.
   - إخفاء `.screen-reader-text` بالكامل في البطاقات والبحث، إخفاء `.menu-toggle` على سطح المكتب، فك ترميز سمات التنوع العربية في درج السلة.
   - هيدر الجوال `360px` على سطر واحد داخل `x >= 0` بلا قصّ، جميع أزرار البطاقات داخل حدودها، إشعار `.toast` على سطر واحد، شارة عدّاد `10+` داخل `x >= 0` ولا تغطّي مقبض الحقيبة، وسهم `<select>` متوازن.
   - فحص فعلي للقطات الرئيسية والبطاقات والمعاينة والسلة والدفع (Classic + Blocks) وحسابي والسياسات.
4. **التنظيف والتغليف**: إزالة حاويات Docker المؤقتة، تغليف `<plugin>-vX.Y.Z.zip` دون ملفات مخفية، والتحقق عبر `unzip -tq`.

---

## 6. التطوير المستمر والمزامنة مع GitHub (Continuous Skill Sync)

- عند اكتشاف أي قاعدة هندسية أو بصرية أو إصلاح جديد في أي متجر قادم، حدّث هذه المهارة فوراً عبر `update_skill` **ومزامنة نسختها المطابقة** في المستودع داخل `.agents/skills/arabic-woocommerce-storefront-architect/SKILL.md` وحفظها ودفعها إلى GitHub حتى تبقى المعرفة متاحة تلقائياً في كل جلسة ومشروع جديد.
