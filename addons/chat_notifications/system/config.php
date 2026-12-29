<?php
$root = dirname(__DIR__, 3);
require_once $root . '/system/config_session.php';
require_once __DIR__ . '/helpers.php';
if (!cnf_is_admin()) die();
$settings = cnf_settings();
$token = cnf_action_token();
$systemId = cnf_get_system_user_id();
$cnfRootHead = $root . '/control/head_load.php';
$cnfHeadHookActive = is_file($cnfRootHead) && strpos((string)@file_get_contents($cnfRootHead), 'CHAT_NOTIFICATIONS_GLOBAL_BEGIN') !== false;
$systemUsers = array();
$q = $mysqli->query('SELECT user_id, user_name FROM boom_users WHERE user_bot = 1 ORDER BY user_name ASC');
if ($q) while ($u = $q->fetch_assoc()) $systemUsers[] = $u;
?>
<link rel="stylesheet" href="addons/chat_notifications/files/style.css?v=1.0.0">
<div class="page_full cnf-admin" id="cnf_admin_panel">
    <div class="page_element">
        <div class="cnf-admin-section">
            <div class="cnf-feed-head">
                <h2 class="cnf-feed-title">إعدادات إضافة إشعارات الشات</h2>
                <button type="button" class="cnf-primary-button" id="cnf_admin_compose"><i class="fa fa-plus"></i> إرسال إشعار جديد</button>
            </div>
            <div class="cnf-stat-grid">
                <div class="cnf-stat"><strong id="cnf_stat_announcements">—</strong><span>الإعلانات العامة</span></div>
                <div class="cnf-stat"><strong id="cnf_stat_private">—</strong><span>الإشعارات الخاصة</span></div>
                <div class="cnf-stat"><strong id="cnf_stat_active">—</strong><span>الإعلانات النشطة</span></div>
                <div class="cnf-stat"><strong id="cnf_stat_views">—</strong><span>المشاهدات</span></div>
                <div class="cnf-stat"><strong id="cnf_stat_reads">—</strong><span>القراءات</span></div>
            </div>
        </div>

        <div class="cnf-admin-section">
            <h3>الإعدادات العامة</h3>
            <form id="cnf_settings_form">
                <input type="hidden" name="cnf_token" value="<?php echo cnf_h($token); ?>">
                <div class="cnf-settings-grid">
                    <label class="cnf-check-row"><input type="checkbox" name="enabled" value="1" <?php echo !empty($settings['enabled']) ? 'checked' : ''; ?>><span>تفعيل الإضافة</span></label>
                    <label class="cnf-check-row"><input type="checkbox" name="page_enabled" value="1" <?php echo !empty($settings['page_enabled']) ? 'checked' : ''; ?>><span>تفعيل صفحة الإشعارات</span></label>
                    <label class="cnf-check-row"><input type="checkbox" name="menu_enabled" value="1" <?php echo !empty($settings['menu_enabled']) ? 'checked' : ''; ?>><span>إظهار المدخل في القائمة الجانبية اليسرى</span></label>
                    <label class="cnf-check-row"><input type="checkbox" name="private_enabled" value="1" <?php echo !empty($settings['private_enabled']) ? 'checked' : ''; ?>><span>تفعيل الإشعارات الخاصة</span></label>
                    <label class="cnf-check-row"><input type="checkbox" name="native_enabled" value="1" <?php echo !empty($settings['native_enabled']) ? 'checked' : ''; ?>><span>السماح بالربط الاختياري مع النظام الأصلي</span></label>
                    <label class="cnf-check-row"><input type="checkbox" name="ticker_enabled" value="1" <?php echo !empty($settings['ticker_enabled']) ? 'checked' : ''; ?>><span>تشغيل شريط الإعلانات المتحرك</span></label>
                </div>
                <label class="cnf-field" style="max-width:420px;margin-top:12px"><span>حساب النظام المعتمد</span>
                    <select name="native_system_id">
                        <option value="0">استخدام حساب النظام المحدد في إعدادات الموقع</option>
                        <?php foreach ($systemUsers as $systemUser) { ?>
                        <option value="<?php echo (int)$systemUser['user_id']; ?>" <?php echo $systemId === (int)$systemUser['user_id'] ? 'selected' : ''; ?>><?php echo cnf_h($systemUser['user_name']); ?> (#<?php echo (int)$systemUser['user_id']; ?>)</option>
                        <?php } ?>
                    </select>
                </label>
                <label class="cnf-field" style="max-width:240px"><span>سرعة انتقال الشريط (بالثواني)</span><input type="number" name="ticker_interval" min="3" max="30" value="<?php echo (int)$settings['ticker_interval']; ?>"></label>
                <button class="cnf-primary-button" type="submit">حفظ الإعدادات</button>
                <span id="cnf_settings_message" class="cnf-form-message" aria-live="polite"></span>
            </form>
        </div>

        <div class="cnf-admin-section">
            <h3>حالة الشريط في صفحات الموقع</h3>
            <p class="cnf-section-note"><?php echo $cnfHeadHookActive ? 'تم تفعيل نقطة الربط العامة للشريط.' : 'نقطة الربط العامة غير مضافة. امنح ملف control/head_load.php صلاحية كتابة مؤقتة ثم أعد تثبيت الإضافة لتفعيل الشريط في جميع الصفحات.'; ?></p>
        </div>

        <div class="cnf-admin-section">
            <h3>إدارة الإعلانات</h3>
            <div class="cnf-table-wrap">
                <table class="cnf-table">
                    <thead><tr><th>الإعلان</th><th>المرسل</th><th>الجمهور</th><th>تاريخ الإرسال</th><th>الحالة</th><th>المشاهدات</th><th>القراءات</th><th>النظام الأصلي</th><th>الإجراءات</th></tr></thead>
                    <tbody id="cnf_admin_announcements"><tr><td colspan="9">جارٍ تحميل البيانات...</td></tr></tbody>
                </table>
            </div>
        </div>

        <div class="cnf-admin-section">
            <h3>إدارة الإشعارات الخاصة</h3>
            <div class="cnf-table-wrap">
                <table class="cnf-table">
                    <thead><tr><th>الإشعار</th><th>المرسل</th><th>المستلم</th><th>التاريخ</th><th>القراءة</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
                    <tbody id="cnf_admin_private"><tr><td colspan="7">جارٍ تحميل البيانات...</td></tr></tbody>
                </table>
            </div>
        </div>

        <div class="cnf-admin-section">
            <h3>سجل عمليات الإرسال والقراءة</h3>
            <div class="cnf-table-wrap">
                <table class="cnf-table">
                    <thead><tr><th>العملية</th><th>المرجع</th><th>المنفذ</th><th>النتيجة</th><th>التفاصيل</th><th>التاريخ</th></tr></thead>
                    <tbody id="cnf_admin_logs"><tr><td colspan="6">جارٍ تحميل السجل...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php $cnfApiPath = 'addons/chat_notifications/system/api.php'; require __DIR__ . '/composer.php'; ?>
<script src="addons/chat_notifications/files/composer.js?v=1.0.0"></script>
<script src="addons/chat_notifications/files/admin.js?v=1.0.0"></script>
