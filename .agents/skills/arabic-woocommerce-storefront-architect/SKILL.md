---
name: arabic-woocommerce-storefront-architect
description: معيار وهندسة شاملة لبناء أو تطوير أو تدقيق متاجر WooCommerce عربية (عبايات، مجوهرات، عطور، هدايا، أزياء) بمستوى تجاري قابل للبيع والإطلاق — يغطي البنية المستقلة عن القالب، توازن الواجهة RTL، توافق WooCommerce Blocks وHPOS، بوابة الدفع عبر واتساب، المخزون المشترك بين المقاسات، ضبط العملة العربية <bdi>، الأمان، والتحقق الشامل بـ Docker والمتصفح. استخدم هذه المهارة دائماً عند بناء متجر إلكتروني جديد أو إصلاح/تدقيق متجر WooCommerce عربي.
---
# Arabic WooCommerce Storefront Architect (معيار بناء وتدقيق المتاجر العربية)

هذه المهارة توثّق القواعد الهندسية والتصميمية والتجارية المثبتة عملياً من بناء وتطوير متاجر WooCommerce عربية إنتاجية (مرجع `atheela-store v1.1.2` و`falulah-store v3.0.3`) وتمنع تكرار الأخطاء الشائعة في القوالب/الإضافات المكدّسة أو المنسوخة.

---

## 1. البنية المعمارية والنظافة الهندسية (Zero Bloat & Theme-Agnostic)

1. **استقلالية تامة عن القالب (Classic + FSE Block Themes)**:
   - اعرض الصفحة الرئيسية (`/`) وصفحة المتجر (`/shop/`) عبر `template_include` بقالب مستقل نظيف، لا عبر خطافات خاصة بقالب واحد مثل `generate_header` أو `generate_before_main_content` أو `storefront_header`.
   - وحّد صفحات WooCommerce التفاعلية (`/cart/`، `/checkout/`، `/my-account/`، `/product/...`) وصفحات السياسات (الشحن، الاستبدال، الشروط، الخصوصية) بنفس الهيدر والفوتر مع إخفاء كروم قوالب Classic (`#masthead`, `.site-footer`, `#right-sidebar`) **وقوالب الكتل FSE معاً** (`header.wp-block-template-part`, `footer.wp-block-template-part`, `.wp-site-blocks > header:not(.<prefix>-wc-header)`, `.wp-site-blocks > footer:not(.<prefix>-wc-footer)`, `.wp-site-blocks > search`) في ملف `assets/wc-pages.css`.
   - **منع تراكم الحواف (Nested Container Flattening)**: صفّر `padding-inline` في الحاويات الداخلية المتداخلة (`#page`, `.site-content`, `#content`, `#primary`, `main#main`, `.inside-article`, `.entry-content`) وطبّق `padding-inline` مرة واحدة فقط على الحاوية الرئيسية (`#primary` / `.wp-site-blocks > main`) حتى لا يضيق نموذج الدفع أو «حسابي» على جوال `360px`.
2. **متجر عام للجميع افتراضياً (ليس Sandbox للمدير)**:
   - لا تحجب الواجهة عن الزوار، ولا تحقن `noindex` في الصفحات العامة؛ اقتصر على `Cache-Control: private, no-store` و`X-Robots-Tag: noindex, nofollow` في الصفحات التفاعلية فقط (`/cart/`، `/checkout/`، `/my-account/`، `is_wc_endpoint_url()`).
   - نبّه المدير فقط إن كان `woocommerce_coming_soon` مفعّلاً مع زر نشر بضغطة واحدة، أو إن كانت نسخة قديمة من الإضافة مفعّلة بالتوازي.
3. **وحدات صغيرة ومنظمة — مصدر واحد للحقيقة**:
   - افصل المسؤوليات بوضوح: `settings.php`، `catalog.php`، `ajax.php`، `woocommerce.php`، `admin.php`، `class-wc-gateway-whatsapp.php`، `class-wc-gateway-whatsapp-blocks.php`، `templates/storefront.php`، `assets/storefront.css`، `assets/storefront.js`، `assets/wc-pages.css`، `assets/wc-pages.js`، `assets/wc-whatsapp-blocks.js`.
   - **ممنوع تكرار CSS/JS داخل سلاسل PHP heredoc** أو تكديس 5–12 ملف CSS بحرب `!important`. أضف `[hidden] { display: none !important; }` قاعدةً عالمية واحدة لمنع `display: flex` من إظهار عناصر مخفية.
   - **الخطوط والشعار**: ضمّن الخطوط العربية محلياً بصيغة `woff2` مع `preload` و`font-display: swap` دون طلبات خارجية ودون `onclick`/`onload` المخالفة لـ CSP. لا تورّث `custom_logo` القديم من القالب عند اختيار الشعار المتجهي SVG (`logo_id = 0`).
4. **صفر تسرب من مشاريع أو مجالات سابقة (Zero Leakage)**:
   - طابق البادئة، الدوال، نصوص البحث والتحميل، اسم المتجر الديناميكي (حتى داخل وصف بوابة واتساب)، المنتجات التجريبية، ورقم الإصدار الموحد بنسبة 100%.

---

## 2. قواعد UX/UI والتوازن البصري للواجهة العربية (Anti-AI-Slop)

1. **ترتيب المحتوى حسب رحلة المشتري (User Flow First)**:
   - هيدر أبيض خفيف → هيرو مضغوط ومتوازن → قسم المنتجات + شريط التصنيفات `.category-rail` + شبكة المنتجات → فوتر هادئ وموحد بشارات دفع متزامنة فعلياً.
2. **الأيقونات والشارات والأزرار والهيدر على الجوال**:
   - **شارة عدّاد السلة والمفضلة (تمدد للخارج في RTL)**: داخل زر أيقونة `40×40px`، لا تثبّت الشارة بـ `inset-inline-end: 2px` وحده حتى لا تتمدد الأرقام من خانتين (`10+`) للداخل وتغطي مقبض الحقيبة أو القلب. ثبّتها نحو الخارج بـ `top: 1px; inset-inline-start: 23px;` مع `min-width: 18px; height: 18px; padding: 0 4px; display: inline-flex; align-items: center; justify-content: center; font-variant-numeric: tabular-nums; pointer-events: none;` وتختفي (`hidden`) عند `0`.
   - **إشعار الإضافة السفلي (`.toast`) في RTL**: ممنوع توسيطه بـ `inset-inline-start: 50%; transform: translateX(50%)` لأنه يحصر العرض المتاح في `50%` من عرض الشاشة (`~180px` على جوال `360px`) ويكسر الجمل القصيرة على سطرين. استخدم دائماً: `position: fixed; bottom: 20px; inset-inline: 16px; width: fit-content; max-width: calc(100vw - 32px); margin-inline: auto;` ليبقى الإشعار رشيقاً على سطر واحد.
   - **قوائم الاختيار والترتيب (`<select>`)**: ممنوع الاعتماد على السهم الافتراضي للمتصفح (يلتصق بالحافة اليسرى بشكل غير متوازن في Chrome/Android RTL). طبّق دائماً `appearance: none; -webkit-appearance: none; padding-inline: 16px 36px;` مع سهم SVG مضمّن متوازن (`no-repeat left 13px center`).
   - **هيدر صفحات WooCommerce والسياسات على الجوال (`320px–640px`)**: يجب أن يبقى على **سطر واحد مشدود** (`white-space: nowrap`، زر عودة مختصر `← المتجر`، إخفاء الشعار الفرعي اللاتيني على الشاشات الضيقة).
   - **بطاقة المنتج والمعاينة والدرج**: زر المفضلة دائرة بيضاء ناعمة (`36×36px`) متمركزة بدقة؛ والسعر + زر الإضافة على سطر واحد حتى عرض `390px`. امنح `.detail-top-meta` في المعاينة السريعة `padding-inline-end: 48px` حتى لا يتداخل زر الإغلاق `×` مع شارة المخزون، واجعل عدّاد الكمية في درج السلة مضغوطاً (`align-self: flex-start`).
3. **تنسيق كامل لصفحات السلة والدفع (Blocks + Classic) و«حسابي» (`/my-account/`)**:
   - نسّق كلاً من Checkout Blocks وClassic `[woocommerce_checkout]` (بطاقة `#customer_details` + بطاقة `#order_review` + صندوق `#payment` بلون الهوية بدل الرمادي الافتراضي + حقول `44px` بعمود كامل `form-row-first/last` على الجوال `<= 640px`).
   - نسّق صفحة «حسابي» بالكامل: بطاقات تسجيل الدخول/التسجيل، شريط تنقّل الحساب الجانبي على سطح المكتب وتحوّله إلى **شريط كبسولات أفقي قابل للتمرير** على الجوال، وجدول الطلبات وبطاقات العناوين.
4. **شريط التصنيفات الذكي والروابط المباشرة والأداء البصري**:
   - شريط `.category-rail` بأيقونات SVG عربية مصغّرة + أسهم تمرير RTL (`>` يميناً، `<` يساراً) + `mask-image` متكيّف + `ResizeObserver`.
   - روابط مباشرة `#piece-ID` مع AJAX fallback ومسح الهاش عند الإغلاق، و`loading="eager"` لأول 4 بطاقات و`lazy` لما بعدها.

---

## 3. قواعد WooCommerce 11+ وHPOS وBlocks وRTL (إلزامية)

1. **التوافق الكامل مع HPOS وCheckout Blocks**:
   - صرّح بالتوافق مع `custom_order_tables` و`cart_checkout_blocks` في `before_woocommerce_init`. ممنوع حجب Store API (`/wc/store/cart` أو `/wc/store/checkout`).
2. **بوابة الدفع والطلب عبر واتساب (Classic + Blocks معاً)**:
   - نفّذ `WC_Payment_Gateway` و`AbstractPaymentMethodType` مع قراءة اسم المتجر ديناميكياً في الوصف الافتراضي، إلى جانب زر «طلب سريع عبر واتساب» في درج السلة.
3. **تفعيل الشحن المجاني تلقائياً (`woocommerce_package_rates`)**:
   - عند تأهّل الطلب للشحن المجاني (`free_shipping`)، أخفِ الشحن المدفوع (`flat_rate`) تلقائياً مع إبقاء الاستلام المحلي (`local_pickup`) إن وُجد، حتى يتطابق درج السلة والدفع مع شريط الشحن المجاني فوراً.
4. **قاعدة اتجاه العملة العربية داخل `<bdi>` + مرونة العناوين**:
   - افرض `direction: rtl !important; unicode-bidi: isolate !important;` على `bdi` واضبط `woocommerce_currency_pos` على `right_space`.
   - اجعل `postcode` و`state` اختياريين لدول الخليج والعرب دون تكرار `(اختياري)`، وحوّل الأرقام العربية الهندية في حقل الجوال إلى أرقام قياسية تلقائياً.
5. **المخزون المشترك (`stockId`) والمنتجات المتغيرة وتغليف الإهداء**:
   - مرّر `get_stock_managed_by_id()` كـ `stockId` وافرض الحد المشترك في المعاينة السريعة ودرج السلة والخادم (`409`).
   - أنشئ المنتجات ذات المقاسات كمنتجات متغيرة حقيقية (`WC_Product_Variable`) واربط حاسبة المقاسات بالاختيار الفعلي للمقاس، واحفظ خيارات مثل تغليف الإهداء عبر جلسة WooCommerce + `woocommerce_cart_calculate_fees` + خطافَي الحفظ (`woocommerce_store_api_checkout_update_order_meta` و`woocommerce_checkout_create_order`) ليعمل على Blocks وClassic معاً.
   - احمِ Regex العربي بحدود الكلمة حتى لا تطابق «إكسسوارات» كلمة «سوار».

---

## 4. الأمان وجودة الكود

- Nonces + capability checks + `POST` + تعقيم وتهريب + توافق CSP وHPOS + `uninstall.php` نظيف لا يمس منتجات أو طلبات التاجر.

---

## 5. بوابة التحقق الإلزامية قبل إصدار أي حزمة ZIP

1. **الفحص الساكن**: `php -l`، `node --check`، توازن أقواس CSS، XML للـ SVG، فحص `0` تسرب وتطابق الإصدار.
2. **Docker E2E معزول**: WordPress + MariaDB + WooCommerce 11+ (على قالب حيادي/FSE؛ مرّر `--user 33:33` مع حاوية `wordpress:cli` لمطابقة صلاحيات `www-data`) + اختبارات API (`curl`: المخزون المشترك `409`، تغليف الإهداء، Store API `200`).
3. **تدقيق بصري بالمتصفح الحقيقي (Desktop `1280×800` + Mobile `390×844` و`360×800`)**:
   - 0 أخطاء كونسول، 0 صور مكسورة، 0 تمدد أفقي (`scrollWidth <= innerWidth`).
   - هيدر الجوال على سطر واحد، إشعار الإضافة (`.toast`) على سطر واحد عند `360px`، شارة عدّاد السلة بخانتين (`10+`) لا تغطّي مقبض الحقيبة، سهم قائمة الترتيب متوازن.
   - فحص فعلي للقطات الرئيسية والبطاقات والمعاينة والسلة والدفع (Classic + Blocks) وحسابي والسياسات.
4. **التنظيف والتغليف**: إزالة حاويات Docker المؤقتة، تغليف `<plugin>-vX.Y.Z.zip` دون ملفات مخفية، والتحقق عبر `unzip -tq`.

---

## 6. التطوير المستمر والمزامنة مع GitHub (Continuous Skill Sync)

- عند اكتشاف أي قاعدة هندسية أو بصرية أو إصلاح جديد في أي متجر قادم، حدّث هذه المهارة فوراً عبر `update_skill` **ومزامنة نسختها المطابقة** في المستودع داخل `.agents/skills/arabic-woocommerce-storefront-architect/SKILL.md` وحفظها ودفعها إلى GitHub حتى تبقى المعرفة متاحة تلقائياً في كل جلسة ومشروع جديد.
