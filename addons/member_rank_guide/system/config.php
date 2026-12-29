<?php
require(__DIR__ . '/../../../system/config_session.php');
require_once __DIR__ . '/functions.php';
require_once dirname(__DIR__) . '/files/verification-render.php';
require_once dirname(__DIR__) . '/files/privacy-render.php';
if (!canManageAddons() || !rmgIsInstalled()) die();
rmgEnsureSeeded();
$snapshot = rmgGetDraftSnapshot();
$verificationPreview = rmgRenderVerificationPage($snapshot['settings']['verification_page']);
$history = array();
$res = $mysqli->query('SELECT action_name, detail_text, created_at FROM boom_rmg_audit ORDER BY audit_id DESC LIMIT 100');
if ($res) while ($row = $res->fetch_assoc()) $history[] = $row;
$settingsRow = rmgSettingsRow();
$publishedAt = isset($settingsRow['published_at']) ? (int)$settingsRow['published_at'] : 0;
$boot = json_encode(array('snapshot'=>$snapshot,'history'=>$history,'publishedAt'=>$publishedAt,'api'=>'addons/member_rank_guide/system/action.php'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
start();
?>
<link rel="stylesheet" href="addons/member_rank_guide/files/rmg-fonts.css?v=4">
<div class="rmg-admin" dir="rtl">
    <div class="rmg-admin-head">
        <div>
            <div class="rmg-admin-kicker"><i class="fa fa-medal"></i> إضافة مستقلة</div>
            <h1>إدارة دليل البطاقات</h1>
            <p>إدارة معلومات الدليل وتصميمه فقط. هذه البيانات لا تمنح أي عضو رتبة فعلية ولا تعدّل صلاحيات CodyChat.</p>
        </div>
        <div class="rmg-admin-head-actions">
            <span class="rmg-draft-status"><i class="fa fa-pen-to-square"></i> وضع المسودة</span>
            <button type="button" class="rmg-admin-button primary" data-rmg-publish><i class="fa fa-cloud-arrow-up"></i> نشر التغييرات</button>
        </div>
    </div>

    <div class="rmg-admin-layout">
        <aside class="rmg-admin-nav">
            <div class="rmg-admin-nav-title">أقسام لوحة الإدارة</div>
            <button class="is-active" data-rmg-tab="home"><i class="fa fa-gauge"></i><span>الرئيسية</span></button>
            <button data-rmg-tab="visibility"><i class="fa fa-toggle-on"></i><span>إعدادات ظهور الإضافة في الشات</span></button>
            <button data-rmg-tab="menu"><i class="fa fa-bars"></i><span>إدارة القائمة الجانبية</span></button>
            <button data-rmg-tab="verification"><i class="fa fa-certificate"></i><span>شارة التوثيق</span></button>
            <button data-rmg-tab="privacy"><i class="fa fa-shield-halved"></i><span>سياسة الخصوصية والحقوق</span></button>
            <button data-rmg-tab="content"><i class="fa fa-file-lines"></i><span>محتوى الصفحة</span></button>
            <button data-rmg-tab="ranks"><i class="fa fa-list"></i><span>إدارة البطاقات</span></button>
            <button data-rmg-tab="new_card"><i class="fa fa-circle-plus"></i><span>إضافة بطاقة جديدة</span></button>
            <button data-rmg-tab="categories"><i class="fa fa-layer-group"></i><span>تصنيفات البطاقات</span></button>
            <button data-rmg-tab="card"><i class="fa fa-address-card"></i><span>تصميم البطاقة العامة</span></button>
            <button data-rmg-tab="icons"><i class="fa fa-icons"></i><span>تصميم الأيقونات</span></button>
            <button data-rmg-tab="rank_name"><i class="fa fa-heading"></i><span>تصميم اسم البطاقة</span></button>
            <button data-rmg-tab="badge"><i class="fa fa-certificate"></i><span>تصميم الشارات</span></button>
            <button data-rmg-tab="open_card"><i class="fa fa-square-caret-down"></i><span>البطاقة المفتوحة</span></button>
            <button data-rmg-tab="sections"><i class="fa fa-table-cells-large"></i><span>الأقسام الداخلية</span></button>
            <button data-rmg-tab="requirements"><i class="fa fa-list-check"></i><span>المتطلبات والمميزات</span></button>
            <button data-rmg-tab="colors"><i class="fa fa-palette"></i><span>الألوان والتدرجات</span></button>
            <button data-rmg-tab="borders"><i class="fa fa-border-all"></i><span>الحدود والحواف</span></button>
            <button data-rmg-tab="shadows"><i class="fa fa-cloud"></i><span>الظلال والشفافية</span></button>
            <button data-rmg-tab="spacing"><i class="fa fa-arrows-left-right"></i><span>المسافات والأبعاد</span></button>
            <button data-rmg-tab="fonts"><i class="fa fa-font"></i><span>الخطوط والنصوص</span></button>
            <button data-rmg-tab="filters"><i class="fa fa-filter"></i><span>الأزرار والتصفية</span></button>
            <button data-rmg-tab="motion"><i class="fa fa-wand-magic-sparkles"></i><span>الحركة والمؤثرات</span></button>
            <button data-rmg-tab="responsive"><i class="fa fa-mobile-screen"></i><span>الهاتف والكمبيوتر</span></button>
            <button data-rmg-tab="preview"><i class="fa fa-eye"></i><span>المعاينة المباشرة</span></button>
            <button data-rmg-tab="publish"><i class="fa fa-cloud-arrow-up"></i><span>الحفظ والنشر</span></button>
            <button data-rmg-tab="history"><i class="fa fa-clock-rotate-left"></i><span>سجل التعديلات</span></button>
            <button data-rmg-tab="addon"><i class="fa fa-shield-halved"></i><span>إعدادات الإضافة</span></button>
        </aside>

        <main class="rmg-admin-main">
            <section class="rmg-admin-panel is-active" data-rmg-panel="home">
                <div class="rmg-panel-title"><div><h2>الرئيسية</h2><p>ملخص محتوى دليل الرتب وحالة النشر.</p></div></div>
                <div class="rmg-stat-grid">
                    <div class="rmg-stat"><i class="fa fa-medal"></i><strong id="rmg-stat-cards">0</strong><span>إجمالي البطاقات</span></div>
                    <div class="rmg-stat"><i class="fa fa-eye"></i><strong id="rmg-stat-visible">0</strong><span>بطاقات ظاهرة في المسودة</span></div>
                    <div class="rmg-stat"><i class="fa fa-layer-group"></i><strong id="rmg-stat-cats">0</strong><span>التصنيفات</span></div>
                    <div class="rmg-stat"><i class="fa fa-calendar-check"></i><strong id="rmg-stat-published">—</strong><span>آخر نشر</span></div>
                </div>
                <div class="rmg-info-card"><i class="fa fa-circle-info"></i><div><strong>استقلال البيانات</strong><p>كل المحتويات تحفظ في جداول مستقلة باسم <code>boom_rmg_*</code>. لا يوجد ربط بمعرفات الأعضاء ولا اتصال بنظام رتب CodyChat الفعلي.</p></div></div>
                <div class="rmg-home-create">
                    <label class="rmg-field"><span>إنشاء بطاقة جديدة — الاسم فقط</span><input id="rmg-quick-name" type="text" maxlength="120" placeholder="اكتب اسم البطاقة الجديدة"></label>
                    <button type="button" class="rmg-admin-button primary" data-rmg-quick-create><i class="fa fa-plus"></i> حفظ البطاقة</button>
                    <small>ستُنشأ البطاقة مخفية مؤقتاً بأيقونة افتراضية، ثم افتح مربع التعديل عليها لإكمال الأيقونة والوصف والمتطلبات والمميزات والتصميم.</small>
                </div>
                <div class="rmg-home-ranks-head"><h3>بطاقات الدليل</h3><span>اضغط مربع القلم للتعديل، أو اضغط مطولاً على مقبض السحب لتغيير ترتيب البطاقة.</span></div>
                <div id="rmg-home-ranks" class="rmg-home-rank-grid"></div>
                <div class="rmg-home-actions"><button type="button" class="rmg-admin-button" data-rmg-tab-link="preview"><i class="fa fa-eye"></i> معاينة التصميم</button></div>
            </section>

            <section class="rmg-admin-panel" data-rmg-panel="visibility">
                <div class="rmg-panel-title"><div><h2>إعدادات ظهور الإضافة في الشات</h2><p>تشغيل أو إخفاء عنصر دليل الرتب للأجهزة المختلفة.</p></div></div>
                <div class="rmg-settings-grid" data-rmg-setting-zone="visibility"></div>
            </section>
            <section class="rmg-admin-panel" data-rmg-panel="menu">
                <div class="rmg-panel-title"><div><h2>إدارة القائمة الجانبية</h2><p>تغيير الاسم والأيقونة والمكان داخل القائمة الأصلية دون إنشاء قائمة بديلة.</p></div></div>
                <div class="rmg-settings-grid" data-rmg-setting-zone="menu"></div>
            </section>
            <section class="rmg-admin-panel" data-rmg-panel="verification">
                <div class="rmg-panel-title"><div><h2>إدارة شارة التوثيق</h2><p>إدارة مستقلة عن دليل الرتب. كل قسم يحفظ إعداداته وحده، ثم استخدم النشر لإظهار المسودة للأعضاء.</p></div></div>
                <nav class="rmg-vp-admin-tabs" aria-label="أقسام إدارة التوثيق">
                    <button type="button" data-vp-admin-tab="menu">القائمة والصلاحيات</button><button type="button" data-vp-admin-tab="general">المحتوى العام</button><button type="button" data-vp-admin-tab="blue">الزرقاء</button><button type="button" data-vp-admin-tab="gold">الذهبية</button><button type="button" data-vp-admin-tab="requirements">المتطلبات</button><button type="button" data-vp-admin-tab="design">التصميم والحركة</button>
                </nav>
                <div class="rmg-vp-admin-section" data-vp-admin-panel="menu">
                    <h3><i class="fa fa-bars"></i> خيار القائمة الجانبية المستقل</h3>
                    <div class="rmg-vp-admin-grid">
                        <label class="rmg-field"><span>تفعيل خيار شارة التوثيق</span><input type="checkbox" data-vp-field="verification_menu.enabled"></label>
                        <label class="rmg-field"><span>اسم الخيار في القائمة</span><input type="text" data-vp-field="verification_menu.label" maxlength="90"></label>
                        <label class="rmg-field"><span>الاسم المختصر في القائمة المصغرة</span><input type="text" data-vp-field="verification_menu.short_label" maxlength="50"></label>
                        <label class="rmg-field"><span>أيقونة القائمة (Font Awesome)</span><input type="text" data-vp-field="verification_menu.icon" maxlength="40" placeholder="fa-certificate"></label>
                        <label class="rmg-field"><span>لون الأيقونة</span><input type="color" data-vp-field="verification_menu.icon_color"></label>
                        <label class="rmg-field"><span>حجم الأيقونة (px)</span><input type="number" min="12" max="32" data-vp-field="verification_menu.icon_size"></label>
                        <label class="rmg-field"><span>موضع الخيار</span><select data-vp-field="verification_menu.position"><option value="start">أعلى القائمة</option><option value="end">أسفل القائمة</option><option value="before">قبل عنصر محدد</option><option value="after">بعد عنصر محدد</option></select></label>
                        <label class="rmg-field"><span>رمز العنصر المرجعي عند قبل/بعد</span><input type="text" data-vp-field="verification_menu.target" maxlength="160" placeholder="boom:panel/news"></label>
                        <label class="rmg-field"><span>إظهار على الكمبيوتر</span><input type="checkbox" data-vp-field="verification_menu.desktop"></label>
                        <label class="rmg-field"><span>إظهار على الهاتف</span><input type="checkbox" data-vp-field="verification_menu.mobile"></label>
                        <label class="rmg-field"><span>تثبيت الخيار في أعلى القائمة دائماً</span><input type="checkbox" data-vp-field="verification_menu.pin_top"></label>
                        <label class="rmg-field"><span>الرتب المسموح لها برؤية خيار القائمة (أرقام user_rank مفصولة بفواصل، فارغ = الجميع)</span><input type="text" data-vp-field="verification_menu.visible_ranks" placeholder="مثال: 1,2,5"></label>
                    </div>
                <div class="rmg-vp-admin-actions"><button type="button" class="rmg-admin-button primary" data-vp-save-scope="menu"><i class="fa fa-save"></i> حفظ القائمة والصلاحيات</button><span>يحفظ هذا القسم مستقلاً دون استبدال إعدادات الأقسام الأخرى.</span></div></div>
                <div class="rmg-vp-admin-section" data-vp-admin-panel="general">
                    <h3><i class="fa fa-file-lines"></i> محتوى الصفحة والنصوص الأساسية</h3>
                    <div class="rmg-vp-admin-grid">
                        <label class="rmg-field"><span>تشغيل صفحة شارة التوثيق</span><input type="checkbox" data-vp-field="verification_page.enabled"></label>
                        <label class="rmg-field"><span>عنوان الصفحة الرئيسي</span><input type="text" data-vp-field="verification_page.page_title" maxlength="120"></label>
                        <label class="rmg-field"><span>عبارة النظام العلوية</span><input type="text" data-vp-field="verification_page.header_label" maxlength="120"></label>
                        <label class="rmg-field"><span>عنوان قسم المتطلبات</span><input type="text" data-vp-field="verification_page.requirements_title" maxlength="120"></label>
                        <label class="rmg-field"><span>عنوان قسم الامتيازات</span><input type="text" data-vp-field="verification_page.perks_title" maxlength="120"></label>
                        <label class="rmg-field"><span>شارة عدد المتطلبات</span><input type="text" data-vp-field="verification_page.step_label" maxlength="80"></label>
                        <label class="rmg-field"><span>عنوان المقارنة</span><input type="text" data-vp-field="verification_page.comparison_title" maxlength="120"></label>
                        <label class="rmg-field"><span>كلمة قبل قيمة الرتبة</span><input type="text" data-vp-field="verification_page.compare_rank_label" maxlength="50"></label><label class="rmg-field"><span>رتبة المقارنة</span><input type="text" data-vp-field="verification_page.compare_rank" maxlength="120"></label>
                        <label class="rmg-field"><span>كلمة قبل مدة الاشتراك</span><input type="text" data-vp-field="verification_page.compare_duration_label" maxlength="50"></label><label class="rmg-field"><span>مدة الاشتراك في المقارنة</span><input type="text" data-vp-field="verification_page.compare_duration" maxlength="50"></label><label class="rmg-field"><span>النص بعد مدة الاشتراك</span><input type="text" data-vp-field="verification_page.compare_suffix" maxlength="50"></label>
                        <label class="rmg-field"><span>الرتب المسموح لها بفتح صفحة شارة التوثيق (أرقام user_rank، فارغ = الجميع)</span><input type="text" data-vp-field="verification_page.allowed_ranks" placeholder="مثال: 1,2,5"></label>
                    </div>
                    <label class="rmg-field"><span>النص السفلي التوضيحي</span><textarea rows="2" data-vp-field="verification_page.footer_note"></textarea></label>
                    <div class="rmg-vp-admin-grid"><label class="rmg-field"><span>أيقونة التنبيه السفلي — رفع من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.footer_icon_image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.footer_icon_image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.footer_icon_image">تظهر داخل مربع التنبيه الأخضر.</small></label><label class="rmg-field"><span>حجم أيقونة التنبيه السفلي (px)</span><input type="number" min="8" max="48" data-vp-field="verification_page.footer_icon_size"></label></div>
                <div class="rmg-vp-admin-actions"><button type="button" class="rmg-admin-button primary" data-vp-save-scope="general"><i class="fa fa-save"></i> حفظ المحتوى العام</button><span>يحفظ هذا القسم مستقلاً دون استبدال إعدادات الأقسام الأخرى.</span></div></div>
                <div class="rmg-vp-admin-section" data-vp-admin-panel="blue">
                    <h3><i class="fa fa-award"></i> الشارة الزرقاء</h3>
                    <div class="rmg-vp-admin-grid">
                        <label class="rmg-field"><span>نص زر التبديل</span><input type="text" data-vp-field="verification_page.blue.tab_label"></label><label class="rmg-field"><span>الشارة التعريفية</span><input type="text" data-vp-field="verification_page.blue.tag"></label>
                        <label class="rmg-field"><span>العنوان الفرعي</span><input type="text" data-vp-field="verification_page.blue.subtitle"></label>
                        <label class="rmg-field"><span>أيقونة الشارة الاحتياطية</span><select data-vp-field="verification_page.blue.icon"><option value="check">علامة تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option></select></label>
                        <label class="rmg-field"><span>رفع صورة الشارة الكبيرة من معرض الهاتف أو الكمبيوتر</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.blue.icon_image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.blue.icon_image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.blue.icon_image">PNG / JPG / WebP / SVG — الصورة تحل محل الرسم فقط مع بقاء التوهج والطفو.</small></label>
                        <label class="rmg-field"><span>الرتب المسموح لها برؤية الشارة الزرقاء (فارغ = كل من يحق له دخول الصفحة)</span><input type="text" data-vp-field="verification_page.blue.allowed_ranks" placeholder="مثال: 1,2,5"></label>
                        <label class="rmg-field"><span>اللون الرئيسي</span><input type="color" data-vp-field="verification_page.blue.primary"></label>
                        <label class="rmg-field"><span>اللون المساعد</span><input type="color" data-vp-field="verification_page.blue.secondary"></label>
                        <label class="rmg-field"><span>لون الخلفية الفاتحة</span><input type="color" data-vp-field="verification_page.blue.light"></label>
                        <label class="rmg-field"><span>لون النص المتدرج</span><input type="color" data-vp-field="verification_page.blue.text"></label>
                        <label class="rmg-field"><span>لون التوهج</span><input type="color" data-vp-field="verification_page.blue.glow"></label>
                    </div>
                    <label class="rmg-field"><span>وصف الشارة الزرقاء</span><textarea rows="3" data-vp-field="verification_page.blue.description"></textarea></label>
                    <div class="rmg-vp-admin-grid">
                        <label class="rmg-field"><span>ميزة 1 — العنوان</span><input type="text" data-vp-field="verification_page.blue.perks.0.title"></label><label class="rmg-field"><span>ميزة 1 — الوصف</span><input type="text" data-vp-field="verification_page.blue.perks.0.desc"></label><label class="rmg-field"><span>ميزة 1 — الأيقونة</span><select data-vp-field="verification_page.blue.perks.0.icon"><option value="check">تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option><option value="calendar">تقويم</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>ميزة 1 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.blue.perks.0.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.blue.perks.0.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.blue.perks.0.image">صورة مستقلة لهذا الامتياز</small></label><label class="rmg-field"><span>ميزة 1 — حجم الأيقونة (px)</span><input type="number" min="8" max="40" data-vp-field="verification_page.blue.perks.0.icon_size"></label>
                        <label class="rmg-field"><span>ميزة 2 — العنوان</span><input type="text" data-vp-field="verification_page.blue.perks.1.title"></label><label class="rmg-field"><span>ميزة 2 — الوصف</span><input type="text" data-vp-field="verification_page.blue.perks.1.desc"></label><label class="rmg-field"><span>ميزة 2 — الأيقونة</span><select data-vp-field="verification_page.blue.perks.1.icon"><option value="check">تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option><option value="calendar">تقويم</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>ميزة 2 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.blue.perks.1.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.blue.perks.1.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.blue.perks.1.image">صورة مستقلة لهذا الامتياز</small></label><label class="rmg-field"><span>ميزة 2 — حجم الأيقونة (px)</span><input type="number" min="8" max="40" data-vp-field="verification_page.blue.perks.1.icon_size"></label>
                        <label class="rmg-field"><span>ميزة 3 — العنوان</span><input type="text" data-vp-field="verification_page.blue.perks.2.title"></label><label class="rmg-field"><span>ميزة 3 — الوصف</span><input type="text" data-vp-field="verification_page.blue.perks.2.desc"></label><label class="rmg-field"><span>ميزة 3 — الأيقونة</span><select data-vp-field="verification_page.blue.perks.2.icon"><option value="check">تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option><option value="calendar">تقويم</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>ميزة 3 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.blue.perks.2.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.blue.perks.2.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.blue.perks.2.image">صورة مستقلة لهذا الامتياز</small></label><label class="rmg-field"><span>ميزة 3 — حجم الأيقونة (px)</span><input type="number" min="8" max="40" data-vp-field="verification_page.blue.perks.2.icon_size"></label>
                        <label class="rmg-field"><span>ميزة 4 — العنوان</span><input type="text" data-vp-field="verification_page.blue.perks.3.title"></label><label class="rmg-field"><span>ميزة 4 — الوصف</span><input type="text" data-vp-field="verification_page.blue.perks.3.desc"></label><label class="rmg-field"><span>ميزة 4 — الأيقونة</span><select data-vp-field="verification_page.blue.perks.3.icon"><option value="check">تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option><option value="calendar">تقويم</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>ميزة 4 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.blue.perks.3.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.blue.perks.3.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.blue.perks.3.image">صورة مستقلة لهذا الامتياز</small></label><label class="rmg-field"><span>ميزة 4 — حجم الأيقونة (px)</span><input type="number" min="8" max="40" data-vp-field="verification_page.blue.perks.3.icon_size"></label>
                    </div>
                <div class="rmg-vp-admin-actions"><button type="button" class="rmg-admin-button primary" data-vp-save-scope="blue"><i class="fa fa-save"></i> حفظ الشارة الزرقاء</button><span>يحفظ هذا القسم مستقلاً دون استبدال إعدادات الأقسام الأخرى.</span></div></div>
                <div class="rmg-vp-admin-section" data-vp-admin-panel="gold">
                    <h3><i class="fa fa-crown"></i> الشارة الذهبية</h3>
                    <div class="rmg-vp-admin-grid">
                        <label class="rmg-field"><span>نص زر التبديل</span><input type="text" data-vp-field="verification_page.gold.tab_label"></label><label class="rmg-field"><span>الشارة التعريفية</span><input type="text" data-vp-field="verification_page.gold.tag"></label>
                        <label class="rmg-field"><span>العنوان الفرعي</span><input type="text" data-vp-field="verification_page.gold.subtitle"></label>
                        <label class="rmg-field"><span>أيقونة الشارة الاحتياطية</span><select data-vp-field="verification_page.gold.icon"><option value="check">علامة تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option></select></label>
                        <label class="rmg-field"><span>رفع صورة الشارة الكبيرة من معرض الهاتف أو الكمبيوتر</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.gold.icon_image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.gold.icon_image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.gold.icon_image">PNG / JPG / WebP / SVG — الصورة تحل محل الرسم فقط مع بقاء التوهج والطفو.</small></label>
                        <label class="rmg-field"><span>الرتب المسموح لها برؤية الشارة الذهبية (فارغ = كل من يحق له دخول الصفحة)</span><input type="text" data-vp-field="verification_page.gold.allowed_ranks" placeholder="مثال: 1,2,5"></label>
                        <label class="rmg-field"><span>اللون الرئيسي</span><input type="color" data-vp-field="verification_page.gold.primary"></label>
                        <label class="rmg-field"><span>اللون المساعد</span><input type="color" data-vp-field="verification_page.gold.secondary"></label>
                        <label class="rmg-field"><span>لون الخلفية الفاتحة</span><input type="color" data-vp-field="verification_page.gold.light"></label>
                        <label class="rmg-field"><span>لون النص المتدرج</span><input type="color" data-vp-field="verification_page.gold.text"></label>
                        <label class="rmg-field"><span>لون التوهج</span><input type="color" data-vp-field="verification_page.gold.glow"></label>
                    </div>
                    <label class="rmg-field"><span>وصف الشارة الذهبية</span><textarea rows="3" data-vp-field="verification_page.gold.description"></textarea></label>
                    <div class="rmg-vp-admin-grid">
                        <label class="rmg-field"><span>ميزة 1 — العنوان</span><input type="text" data-vp-field="verification_page.gold.perks.0.title"></label><label class="rmg-field"><span>ميزة 1 — الوصف</span><input type="text" data-vp-field="verification_page.gold.perks.0.desc"></label><label class="rmg-field"><span>ميزة 1 — الأيقونة</span><select data-vp-field="verification_page.gold.perks.0.icon"><option value="check">تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option><option value="calendar">تقويم</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>ميزة 1 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.gold.perks.0.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.gold.perks.0.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.gold.perks.0.image">صورة مستقلة لهذا الامتياز</small></label><label class="rmg-field"><span>ميزة 1 — حجم الأيقونة (px)</span><input type="number" min="8" max="40" data-vp-field="verification_page.gold.perks.0.icon_size"></label>
                        <label class="rmg-field"><span>ميزة 2 — العنوان</span><input type="text" data-vp-field="verification_page.gold.perks.1.title"></label><label class="rmg-field"><span>ميزة 2 — الوصف</span><input type="text" data-vp-field="verification_page.gold.perks.1.desc"></label><label class="rmg-field"><span>ميزة 2 — الأيقونة</span><select data-vp-field="verification_page.gold.perks.1.icon"><option value="check">تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option><option value="calendar">تقويم</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>ميزة 2 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.gold.perks.1.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.gold.perks.1.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.gold.perks.1.image">صورة مستقلة لهذا الامتياز</small></label><label class="rmg-field"><span>ميزة 2 — حجم الأيقونة (px)</span><input type="number" min="8" max="40" data-vp-field="verification_page.gold.perks.1.icon_size"></label>
                        <label class="rmg-field"><span>ميزة 3 — العنوان</span><input type="text" data-vp-field="verification_page.gold.perks.2.title"></label><label class="rmg-field"><span>ميزة 3 — الوصف</span><input type="text" data-vp-field="verification_page.gold.perks.2.desc"></label><label class="rmg-field"><span>ميزة 3 — الأيقونة</span><select data-vp-field="verification_page.gold.perks.2.icon"><option value="check">تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option><option value="calendar">تقويم</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>ميزة 3 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.gold.perks.2.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.gold.perks.2.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.gold.perks.2.image">صورة مستقلة لهذا الامتياز</small></label><label class="rmg-field"><span>ميزة 3 — حجم الأيقونة (px)</span><input type="number" min="8" max="40" data-vp-field="verification_page.gold.perks.2.icon_size"></label>
                        <label class="rmg-field"><span>ميزة 4 — العنوان</span><input type="text" data-vp-field="verification_page.gold.perks.3.title"></label><label class="rmg-field"><span>ميزة 4 — الوصف</span><input type="text" data-vp-field="verification_page.gold.perks.3.desc"></label><label class="rmg-field"><span>ميزة 4 — الأيقونة</span><select data-vp-field="verification_page.gold.perks.3.icon"><option value="check">تحقق</option><option value="star">نجمة</option><option value="shield">درع</option><option value="crown">تاج</option><option value="calendar">تقويم</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>ميزة 4 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.gold.perks.3.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.gold.perks.3.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.gold.perks.3.image">صورة مستقلة لهذا الامتياز</small></label><label class="rmg-field"><span>ميزة 4 — حجم الأيقونة (px)</span><input type="number" min="8" max="40" data-vp-field="verification_page.gold.perks.3.icon_size"></label>
                    </div>
                <div class="rmg-vp-admin-actions"><button type="button" class="rmg-admin-button primary" data-vp-save-scope="gold"><i class="fa fa-save"></i> حفظ الشارة الذهبية</button><span>يحفظ هذا القسم مستقلاً دون استبدال إعدادات الأقسام الأخرى.</span></div></div>
                <div class="rmg-vp-admin-section" data-vp-admin-panel="requirements">
                    <h3><i class="fa fa-list-check"></i> متطلبات الشارة — الأيقونات والمحتوى</h3>
                    <div class="rmg-vp-admin-grid">
                        <label class="rmg-field"><span>المتطلب 1 — العنوان</span><input type="text" data-vp-field="verification_page.requirements.0.title"></label><label class="rmg-field"><span>المتطلب 1 — الأيقونة</span><select data-vp-field="verification_page.requirements.0.icon"><option value="crown">تاج</option><option value="calendar">تقويم</option><option value="star">نجمة</option><option value="shield">درع</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>المتطلب 1 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.requirements.0.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.requirements.0.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.requirements.0.image">صورة مستقلة لهذا الشرط</small></label><label class="rmg-field"><span>المتطلب 1 — حجم الأيقونة (px)</span><input type="number" min="8" max="80" data-vp-field="verification_page.requirements.0.icon_size"></label>
                        <label class="rmg-field"><span>المتطلب 2 — العنوان</span><input type="text" data-vp-field="verification_page.requirements.1.title"></label><label class="rmg-field"><span>المتطلب 2 — الأيقونة</span><select data-vp-field="verification_page.requirements.1.icon"><option value="calendar">تقويم</option><option value="crown">تاج</option><option value="star">نجمة</option><option value="shield">درع</option><option value="user">مستخدم</option></select></label>
                        <label class="rmg-field"><span>المتطلب 2 — رفع أيقونة من المعرض</span><input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-vp-upload="verification_page.requirements.1.image"><button type="button" class="rmg-admin-button small" data-vp-remove-asset="verification_page.requirements.1.image">إزالة الصورة الحالية</button><small data-vp-upload-status="verification_page.requirements.1.image">صورة مستقلة لهذا الشرط</small></label><label class="rmg-field"><span>المتطلب 2 — حجم الأيقونة (px)</span><input type="number" min="8" max="80" data-vp-field="verification_page.requirements.1.icon_size"></label>
                    </div>
                    <label class="rmg-field"><span>المتطلب 1 — الوصف</span><textarea rows="2" data-vp-field="verification_page.requirements.0.desc"></textarea></label>
                    <label class="rmg-field"><span>المتطلب 2 — الوصف</span><textarea rows="2" data-vp-field="verification_page.requirements.1.desc"></textarea></label>
                <div class="rmg-vp-admin-actions"><button type="button" class="rmg-admin-button primary" data-vp-save-scope="requirements"><i class="fa fa-save"></i> حفظ المتطلبات</button><span>يحفظ هذا القسم مستقلاً دون استبدال إعدادات الأقسام الأخرى.</span></div></div>
                <div class="rmg-vp-admin-section" data-vp-admin-panel="design">
                    <h3><i class="fa fa-sliders"></i> الأبعاد والتنسيق والحركة</h3>
                    <div class="rmg-vp-admin-grid">
                        <label class="rmg-field"><span>خلفية الصفحة</span><input type="color" data-vp-field="verification_page.background"></label><label class="rmg-field"><span>سطح البطاقة</span><input type="color" data-vp-field="verification_page.surface"></label>
                        <label class="rmg-field"><span>لون النص</span><input type="color" data-vp-field="verification_page.text_color"></label><label class="rmg-field"><span>لون النص الثانوي</span><input type="color" data-vp-field="verification_page.muted"></label>
                        <label class="rmg-field"><span>أقصى عرض للصفحة (px)</span><input type="number" min="320" max="1200" data-vp-field="verification_page.max_width"></label><label class="rmg-field"><span>الحشو الأفقي (px)</span><input type="number" min="0" max="80" data-vp-field="verification_page.page_padding_x"></label>
                        <label class="rmg-field"><span>الحشو العلوي (px)</span><input type="number" min="0" max="120" data-vp-field="verification_page.page_padding_y"></label><label class="rmg-field"><span>حشو قسم المقدمة (px)</span><input type="number" min="0" max="100" data-vp-field="verification_page.hero_padding"></label>
                        <label class="rmg-field"><span>استدارة البطاقة الرئيسية (px)</span><input type="number" min="0" max="80" data-vp-field="verification_page.card_radius"></label><label class="rmg-field"><span>استدارة بطاقة المقارنة (px)</span><input type="number" min="0" max="80" data-vp-field="verification_page.section_radius"></label>
                        <label class="rmg-field"><span>حجم إطار أيقونة الشارة (px)</span><input type="number" min="40" max="220" data-vp-field="verification_page.badge_icon_box"></label><label class="rmg-field"><span>حجم رسم الشارة (px)</span><input type="number" min="30" max="200" data-vp-field="verification_page.badge_icon_size"></label>
                        <label class="rmg-field"><span>حجم أيقونة المتطلب (px)</span><input type="number" min="24" max="100" data-vp-field="verification_page.requirement_icon_size"></label><label class="rmg-field"><span>مدة الانتقال (ms)</span><input type="number" min="0" max="1200" data-vp-field="verification_page.transition_ms"></label>
                        <label class="rmg-field"><span>سرعة اللمعة (ثانية)</span><input type="number" min="0" max="30" step="0.1" data-vp-field="verification_page.shimmer_seconds"></label><label class="rmg-field"><span>مدة الطفو (ثانية)</span><input type="number" min="0" max="30" step="0.1" data-vp-field="verification_page.float_seconds"></label>
                        <label class="rmg-field"><span>مسافة الطفو (px)</span><input type="number" min="0" max="40" data-vp-field="verification_page.float_distance"></label><label class="rmg-field"><span>تشغيل المؤثرات الحركية</span><input type="checkbox" data-vp-field="verification_page.animation_enabled"></label>
                        <label class="rmg-field"><span>نوع الخط</span><select data-vp-field="verification_page.font"><option value="Almarai">الخط المرفق — Almarai (خفيف، عادي، عريض، عريض جداً)</option></select></label>
                        <label class="rmg-field"><span>حجم العنوان الرئيسي (px)</span><input type="number" min="14" max="52" data-vp-field="verification_page.title_size"></label><label class="rmg-field"><span>حجم العنوان الفرعي (px)</span><input type="number" min="12" max="40" data-vp-field="verification_page.subtitle_size"></label>
                        <label class="rmg-field"><span>حجم الوصف (px)</span><input type="number" min="10" max="28" data-vp-field="verification_page.description_size"></label><label class="rmg-field"><span>حجم عنوان القسم (px)</span><input type="number" min="12" max="32" data-vp-field="verification_page.section_title_size"></label>
                        <label class="rmg-field"><span>المسافة بين المتطلبات (px)</span><input type="number" min="0" max="40" data-vp-field="verification_page.requirement_gap"></label><label class="rmg-field"><span>حشو بطاقة المتطلب (px)</span><input type="number" min="0" max="50" data-vp-field="verification_page.requirement_padding"></label>
                        <label class="rmg-field"><span>حشو الإشعار السفلي (px)</span><input type="number" min="0" max="50" data-vp-field="verification_page.footer_padding"></label><label class="rmg-field"><span>حجم خط زري التبديل (px)</span><input type="number" min="9" max="24" data-vp-field="verification_page.tab_font_size"></label>
                        <label class="rmg-field"><span>حجم عنوان الميزة (px)</span><input type="number" min="9" max="24" data-vp-field="verification_page.perk_title_size"></label><label class="rmg-field"><span>حجم وصف الميزة (px)</span><input type="number" min="9" max="20" data-vp-field="verification_page.perk_desc_size"></label>
                        <label class="rmg-field"><span>حشو بطاقة المقارنة (px)</span><input type="number" min="0" max="50" data-vp-field="verification_page.compare_padding"></label><label class="rmg-field"><span>المسافة بين عمودي المقارنة (px)</span><input type="number" min="0" max="40" data-vp-field="verification_page.compare_gap"></label>
                    </div>
                <div class="rmg-vp-admin-actions"><button type="button" class="rmg-admin-button primary" data-vp-save-scope="design"><i class="fa fa-save"></i> حفظ التصميم والحركة</button><span>يحفظ هذا القسم مستقلاً دون استبدال إعدادات الأقسام الأخرى.</span></div></div>
                <div class="rmg-vp-admin-actions"><button type="button" class="rmg-admin-button" id="rmg-vp-save"><i class="fa fa-save"></i> حفظ جميع أقسام التوثيق</button><span>الحفظ كمسودة لا يظهر للأعضاء حتى تضغط «نشر التغييرات».</span></div>
                <div class="rmg-vp-preview-section"><div class="rmg-vp-preview-head"><div><h3><i class="fa fa-eye"></i> معاينة الصفحة بنفس قالب الأعضاء</h3><p>تتغير المعاينة مباشرة مع تعديلات النصوص والألوان والأبعاد والحركة.</p></div><div class="rmg-vp-preview-tools"><button type="button" class="rmg-admin-button small is-active" data-vp-preview-mode="desktop">كمبيوتر</button><button type="button" class="rmg-admin-button small" data-vp-preview-mode="tablet">لوحي</button><button type="button" class="rmg-admin-button small" data-vp-preview-mode="mobile">هاتف</button><button type="button" class="rmg-admin-button small" id="rmg-vp-preview-refresh"><i class="fa fa-rotate"></i> تحديث</button></div></div><div id="rmg-vp-admin-preview" class="rmg-vp-admin-preview"><?php echo $verificationPreview; ?></div></div>
            </section>

            <?php require __DIR__ . '/privacy-admin-panel.php'; ?>

            <section class="rmg-admin-panel" data-rmg-panel="content">
                <div class="rmg-panel-title"><div><h2>محتوى الصفحة</h2><p>نصوص الترويسة ورسالة عدم وجود نتائج.</p></div></div>
                <div class="rmg-settings-grid" data-rmg-setting-zone="content"></div>
            </section>

            <section class="rmg-admin-panel" data-rmg-panel="ranks">
                <div class="rmg-panel-title"><div><h2>إدارة البطاقات</h2><p>إدارة بطاقات الدليل والمحتوى المعلوماتي. هذه بطاقات معلوماتية مستقلة ولا تنشئ أو تمنح أي رتبة لأي مستخدم.</p></div><button type="button" class="rmg-admin-button primary" data-rmg-open-rank><i class="fa fa-plus"></i> إضافة بطاقة جديدة</button></div>
                <div id="rmg-card-admin-list" class="rmg-admin-list"></div>
            </section>
            <section class="rmg-admin-panel" data-rmg-panel="new_card">
                <div class="rmg-panel-title"><div><h2>إضافة بطاقة جديدة</h2><p>أدخل الاسم وحده من الرئيسية لإنشاء بطاقة مخفية، ثم افتح مربع التعديل لإكمال الأيقونة وبقية التفاصيل.</p></div></div>
                <div class="rmg-empty-action"><i class="fa fa-medal"></i><strong>إنشاء بطاقة تعريفية جديدة</strong><p>يفتح المحرر المنفصل لإدخال الاسم والأيقونة والوصف والمتطلبات والمميزات واللون.</p><button type="button" class="rmg-admin-button primary" data-rmg-open-rank><i class="fa fa-plus"></i> فتح محرر البطاقة</button></div>
            </section>
            <section class="rmg-admin-panel" data-rmg-panel="categories">
                <div class="rmg-panel-title"><div><h2>تصنيفات البطاقات</h2><p>إنشاء تصنيفات جديدة وربط كل بطاقة بتصنيف واحد.</p></div><button type="button" class="rmg-admin-button primary" data-rmg-add-category><i class="fa fa-plus"></i> إضافة تصنيف</button></div>
                <div id="rmg-category-admin-list" class="rmg-admin-list"></div>
            </section>

            <?php
            $genericTabs = array(
                'card'=>array('تصميم البطاقة العامة','أبعاد الرأس والبطاقة الأساسية.'),
                'icons'=>array('تصميم الأيقونات','حجم مربع الأيقونة وحدودها وحجم الرسم الداخلي.'),
                'rank_name'=>array('تصميم اسم البطاقة','حجم خط الاسم ومسافات رأس البطاقة.'),
                'badge'=>array('تصميم الشارات','أبعاد الشارة الداخلية وخطها.'),
                'open_card'=>array('البطاقة المفتوحة','حواف وحشو الصندوق الداخلي وسرعة الفتح والإغلاق.'),
                'sections'=>array('الأقسام الداخلية','مظهر أقسام الوصف والمتطلبات والمميزات.'),
                'requirements'=>array('المتطلبات والمميزات','المسافات والحواف والنصوص داخل القوائم والشارات.'),
                'colors'=>array('الألوان والتدرجات','لون خلفية الصفحة وألوان أزرار التصفية وطريقة توليد ألوان كل بطاقة.'),
                'borders'=>array('الحدود والحواف','التحكم بقيم الحواف المنفصلة للبطاقات والأقسام.'),
                'shadows'=>array('الظلال والشفافية','مستوى الظلال وتأثير الألوان المشتقة.'),
                'spacing'=>array('المسافات والأبعاد','مسافات الحاويات والعناصر الداخلية.'),
                'fonts'=>array('الخطوط والنصوص','الخط العام وحجم النصوص وارتفاع السطر.'),
                'filters'=>array('الأزرار والتصفية','أحجام الأزرار والمسافات وحالة الاختيار.'),
                'motion'=>array('الحركة والمؤثرات','مدة الحركة وتفعيلها.'),
                'responsive'=>array('الهاتف والكمبيوتر','إعدادات مخصصة للشاشات الصغيرة واللوحية.'),
            );
            foreach ($genericTabs as $key=>$meta) { ?>
                <section class="rmg-admin-panel" data-rmg-panel="<?php echo rmgEsc($key); ?>">
                    <div class="rmg-panel-title"><div><h2><?php echo rmgEsc($meta[0]); ?></h2><p><?php echo rmgEsc($meta[1]); ?></p></div></div>
                    <div class="rmg-settings-grid" data-rmg-setting-zone="<?php echo rmgEsc($key); ?>"></div>
                </section>
            <?php } ?>

            <section class="rmg-admin-panel" data-rmg-panel="preview">
                <div class="rmg-panel-title"><div><h2>المعاينة المباشرة</h2><p>تتحدث المعاينة مع تغيّر إعدادات التصميم. هذه المعاينة لا تنشر التعديلات للأعضاء.</p></div></div>
                <div class="rmg-preview-toolbar"><button class="rmg-admin-button" data-rmg-preview-mode="desktop">كمبيوتر</button><button class="rmg-admin-button" data-rmg-preview-mode="tablet">جهاز لوحي</button><button class="rmg-admin-button" data-rmg-preview-mode="mobile">هاتف</button><button class="rmg-admin-button" data-rmg-preview-open>فتح بطاقة نموذجية</button></div>
                <div id="rmg-live-preview" class="rmg-live-preview desktop-preview"></div>
            </section>
            <section class="rmg-admin-panel" data-rmg-panel="publish">
                <div class="rmg-panel-title"><div><h2>الحفظ والنشر</h2><p>الحفظ يترك التغييرات كمسودة، والنشر ينقل نسخة منها إلى عرض الأعضاء.</p></div></div>
                <div class="rmg-publish-actions">
                    <button type="button" class="rmg-admin-button primary" data-rmg-save-settings><i class="fa fa-save"></i> حفظ الإعدادات</button>
                    <button type="button" class="rmg-admin-button success" data-rmg-publish><i class="fa fa-cloud-arrow-up"></i> نشر للأعضاء</button>
                    <button type="button" class="rmg-admin-button" data-rmg-cancel><i class="fa fa-rotate-left"></i> إلغاء المسودة وإعادة التحميل</button>
                    <button type="button" class="rmg-admin-button danger" data-rmg-reset-design><i class="fa fa-arrow-rotate-left"></i> استعادة تصميم الصفحة</button>
                </div>
                <div class="rmg-info-card"><i class="fa fa-circle-exclamation"></i><div><strong>تنبيه</strong><p>استعادة التصميم تعيد القيم البصرية الافتراضية فقط، ولا تحذف الرتب أو الأوصاف أو الشروط أو المميزات.</p></div></div>
            </section>
            <section class="rmg-admin-panel" data-rmg-panel="history">
                <div class="rmg-panel-title"><div><h2>سجل التعديلات</h2><p>آخر 100 إجراء محفوظ داخل سجل الإضافة.</p></div></div>
                <div id="rmg-history-list" class="rmg-history-list"></div>
            </section>
            <section class="rmg-admin-panel" data-rmg-panel="addon">
                <div class="rmg-panel-title"><div><h2>إعدادات الإضافة</h2><p>معلومات تقنية حول استقلال الإضافة وتثبيتها.</p></div></div>
                <div class="rmg-info-card"><i class="fa fa-shield-halved"></i><div><strong>عزل كامل عن رتب الشات</strong><p>الإضافة لا تقرأ حسابات الأعضاء أو الرتب الفعلية ولا ترتبط بمعرّفات المستخدمين أو الصلاحيات. لا توجد عمليات منح أو سحب أو تغيير لأي رتبة في الشات.</p></div></div>
                <div class="rmg-info-card"><i class="fa fa-database"></i><div><strong>قاعدة بيانات مستقلة</strong><p>التخزين في الجداول <code>boom_rmg_settings</code> و<code>boom_rmg_categories</code> و<code>boom_rmg_cards</code> و<code>boom_rmg_audit</code>.</p></div></div>
                <div class="rmg-info-card"><i class="fa fa-puzzle-piece"></i><div><strong>التكامل</strong><p>يُضاف عنصر القائمة من نقطة تحميل الإضافات الموجودة في CodyChat، وتعرض الصفحة عبر محتوى المنطقة الوسطى دون استبدال رأس الشات أو شريط الإدخال.</p></div></div>
            </section>
        </main>
    </div>

    <div id="rmg-card-editor" class="rmg-editor-backdrop" aria-hidden="true">
        <div class="rmg-editor-modal" role="dialog" aria-modal="true" aria-labelledby="rmg-editor-title">
            <div class="rmg-editor-head"><div><h2 id="rmg-editor-title">إضافة بطاقة</h2><p>حقول بطاقات معلوماتية فقط.</p></div><button type="button" class="rmg-icon-button" data-rmg-editor-close aria-label="إغلاق"><i class="fa fa-times"></i></button></div>
            <div class="rmg-editor-layout">
                <div class="rmg-editor-fields">
                    <input type="hidden" id="rmg-card-id" value="0">
                    <div class="rmg-form-grid">
                        <label class="rmg-field"><span>اسم البطاقة *</span><input id="rmg-card-name" maxlength="120" required></label>
                        <label class="rmg-field"><span>اللقب التعريفي</span><input id="rmg-card-badge" maxlength="120"></label>
                        <label class="rmg-field"><span>التصنيف</span><select id="rmg-card-category"></select></label>
                        <label class="rmg-field"><span>أيقونة البطاقة *</span><select id="rmg-card-icon"><option value="fa-medal">وسام</option><option value="fa-award">جائزة</option><option value="fa-star">نجمة</option><option value="fa-crown">تاج</option><option value="fa-trophy">كأس</option><option value="fa-gem">جوهرة</option><option value="fa-shield-alt">درع</option><option value="fa-certificate">شارة</option><option value="fa-user-shield">حماية</option><option value="fa-users">مجموعة</option><option value="fa-chess-king">ملك</option><option value="fa-bolt">وميض</option><option value="fa-heart">قلب</option><option value="fa-handshake">تعاون</option><option value="fa-flag">راية</option><option value="fa-fire">شعلة</option><option value="fa-graduation-cap">تعليم</option></select></label>
                        <label class="rmg-field"><span>رفع أيقونة من الجهاز (PNG / JPG / WebP / SVG)</span><input id="rmg-card-icon-upload" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml"><small class="rmg-setting-help">ترفع الأيقونة إلى مجلد الإضافة الآمن وتظهر داخل المربع السابق للاسم.</small></label>
                        <input type="hidden" id="rmg-card-icon-type" value="fa"><input type="hidden" id="rmg-card-icon-value" value="fa-medal">
                        <div class="rmg-icon-upload-preview" id="rmg-card-icon-preview"><span>معاينة الأيقونة</span></div>
                        <label class="rmg-field"><span>اللون الرئيسي</span><input id="rmg-card-color" type="color" value="#000000"></label>
                        <label class="rmg-field"><span>حجم الأيقونة داخل المربع (px)</span><input id="rmg-card-icon-size" type="range" min="8" max="56" step="1" value="21"><output id="rmg-card-icon-size-value" class="rmg-card-icon-size-output">21px</output><small class="rmg-setting-help">هذا الحجم خاص بهذه البطاقة، ولا يغيّر حجم الأيقونات في البطاقات الأخرى.</small></label>
                        <label class="rmg-field"><span>ترتيب البطاقة</span><input id="rmg-card-order" type="number" min="0" max="100000" value="50"></label>
                    </div>
                    <label class="rmg-field full"><span>وصف البطاقة</span><textarea id="rmg-card-description" rows="3"></textarea></label>
                    <div class="rmg-field full"><span>معلومات إضافية (اختياري)</span><div id="rmg-card-requirements-list" class="rmg-editable-text-list"></div><button type="button" class="rmg-admin-button small" data-rmg-item-add="requirements"><i class="fa fa-plus"></i> إضافة شرط</button></div>
                    <div class="rmg-field full"><span>مميزات البطاقة (اختياري)</span><div id="rmg-card-perks-list" class="rmg-editable-text-list"></div><button type="button" class="rmg-admin-button small" data-rmg-item-add="perks"><i class="fa fa-plus"></i> إضافة ميزة</button></div>
                    <div class="rmg-form-flags"><label><input id="rmg-card-visible" type="checkbox" checked> تشغيل البطاقة وعرضها بعد النشر</label><span class="rmg-setting-help">الألوان مشتقة تلقائياً من اللون الرئيسي، ويمكن تجاوز لون أي عنصر اختيارياً أدناه.</span></div>
                    <details class="rmg-advanced-colors"><summary>ألوان مستقلة اختيارية لعناصر هذه البطاقة</summary><p>اترك المربعات غير محددة لاستخدام الألوان المشتقة تلقائياً. عند تحديد عنصر واختيار لونه، يستقل هذا العنصر بلونه دون التأثير على بقية عناصر البطاقة.</p><div id="rmg-card-color-overrides" class="rmg-color-override-grid"></div></details>
                </div>
                <aside class="rmg-editor-preview"><h3>معاينة البطاقة</h3><div id="rmg-card-mini-preview"></div><p>تظهر التعديلات للأعضاء بعد حفظها ثم نشرها.</p></aside>
            </div>
            <div class="rmg-editor-actions"><button type="button" class="rmg-admin-button" data-rmg-editor-cancel>إلغاء</button><button type="button" class="rmg-admin-button primary" data-rmg-card-save><i class="fa fa-save"></i> حفظ البطاقة</button></div>
        </div>
    </div>

    <div id="rmg-category-editor" class="rmg-editor-backdrop" aria-hidden="true">
        <div class="rmg-category-modal" role="dialog" aria-modal="true">
            <div class="rmg-editor-head"><h2 id="rmg-category-title">إضافة تصنيف</h2><button type="button" class="rmg-icon-button" data-rmg-category-close><i class="fa fa-times"></i></button></div>
            <input type="hidden" id="rmg-category-id" value="0">
            <label class="rmg-field"><span>اسم التصنيف *</span><input id="rmg-category-name" maxlength="120"></label>
            <div class="rmg-form-grid"><label class="rmg-field"><span>الأيقونة</span><select id="rmg-category-icon"><option value="fa-star">نجمة</option><option value="fa-medal">وسام</option><option value="fa-shield-alt">درع</option><option value="fa-users">مجموعة</option><option value="fa-crown">تاج</option><option value="fa-folder">مجلد</option><option value="fa-gem">جوهرة</option></select></label><label class="rmg-field"><span>اللون</span><input id="rmg-category-color" type="color" value="#d97706"></label></div>
            <div class="rmg-form-flags"><label><input id="rmg-category-visible" type="checkbox" checked> إظهار التصنيف</label><label class="rmg-field inline"><span>الترتيب</span><input id="rmg-category-order" type="number" value="10" min="0"></label></div>
            <div class="rmg-editor-actions"><button type="button" class="rmg-admin-button" data-rmg-category-cancel>إلغاء</button><button type="button" class="rmg-admin-button primary" data-rmg-category-save>حفظ التصنيف</button></div>
        </div>
    </div>
    <div class="rmg-admin-toast" id="rmg-admin-toast" role="status" aria-live="polite"></div>
</div>
<script>window.RMG_ADMIN_BOOT=<?php echo $boot; ?>;</script>
<script data-cfasync="false" src="addons/member_rank_guide/files/rmg-admin.js?v=10"></script>
<script data-cfasync="false" src="addons/member_rank_guide/files/rmg-verification-admin.js?v=3"></script>
<script data-cfasync="false" src="addons/member_rank_guide/files/rmg-privacy-admin.js?v=3"></script>
<?php
echo boomPage(clean());
?>
