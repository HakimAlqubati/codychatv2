<?php
if (!defined('BOOM')) { define('BOOM', true); }
require_once dirname(__DIR__, 3) . '/system/config_session.php';
require_once __DIR__ . '/addons_function.php';
if (!function_exists('canManageAddons') || !canManageAddons()) { die(); }
$sdAdminConfig = sd_config();
$sdPermissionLabels = array(
    'story_view'=>'مشاهدة القصص','story_publish'=>'نشر القصص','story_edit'=>'تعديل القصص إدارياً','story_delete'=>'حذف القصص إدارياً','story_pin'=>'تثبيت القصص','story_react'=>'التفاعل على القصص','story_reply'=>'الرد على القصص','story_viewers'=>'مشاهدة قوائم المشاهدين',
    'diary_view'=>'مشاهدة اليوميات','diary_publish'=>'نشر اليوميات','diary_edit'=>'تعديل اليوميات إدارياً','diary_delete'=>'حذف اليوميات إدارياً','diary_pin'=>'تثبيت اليوميات','diary_react'=>'التفاعل على اليوميات','diary_comment'=>'التعليق على اليوميات','diary_reply'=>'الرد على التعليقات','comment_react'=>'التفاعل على التعليقات والردود'
);
start();
?>
<style>
@font-face{font-family:'Almarai';src:url('addons/Stories_Diaries/files/assets/fonts/Almarai-Light.ttf') format('truetype');font-style:normal;font-weight:300;font-display:swap}
@font-face{font-family:'Almarai';src:url('addons/Stories_Diaries/files/assets/fonts/Almarai-Regular.ttf') format('truetype');font-style:normal;font-weight:400 500;font-display:swap}
@font-face{font-family:'Almarai';src:url('addons/Stories_Diaries/files/assets/fonts/Almarai-Bold.ttf') format('truetype');font-style:normal;font-weight:600;font-display:swap}
#sd-admin{font-family:'Almarai',sans-serif;--sd-primary:#4F46E5;--sd-border:#e5e7eb;color:#1f2937;font-family:inherit;direction:rtl}
#sd-admin *{box-sizing:border-box}#sd-admin b,#sd-admin strong,#sd-admin .font-bold,#sd-admin .font-extrabold,#sd-admin .font-black{font-weight:600}
#sd-admin .sd-admin-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 16px;padding:16px;border:1px solid var(--sd-border);border-radius:14px;background:linear-gradient(135deg,#fff,#f8faff)}
#sd-admin .sd-admin-title{display:flex;align-items:center;gap:12px;font-size:18px;font-weight:600}
#sd-admin .sd-admin-icon{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;background:#eef2ff;color:var(--sd-primary);font-size:19px}
#sd-admin .sd-admin-layout{display:grid;grid-template-columns:220px minmax(0,1fr);gap:14px;align-items:start}
#sd-admin .sd-admin-nav{position:sticky;top:8px;background:#fff;border:1px solid var(--sd-border);border-radius:14px;padding:7px;display:flex;flex-direction:column;gap:4px}
#sd-admin .sd-admin-nav button{border:0;background:transparent;text-align:right;padding:11px 12px;border-radius:10px;font-size:12px;font-weight:600;color:#4b5563;cursor:pointer;display:flex;align-items:center;gap:9px}
#sd-admin .sd-admin-nav button.active{background:#eef2ff;color:var(--sd-primary)}
#sd-admin .sd-admin-main{min-width:0}
#sd-admin .sd-panel{display:none;background:#fff;border:1px solid var(--sd-border);border-radius:14px;padding:16px}
#sd-admin .sd-panel.active{display:block}
#sd-admin .sd-panel-title{font-weight:600;font-size:15px;margin:0 0 4px;color:#111827}
#sd-admin .sd-panel-desc{font-size:11px;color:#6b7280;margin:0 0 16px;line-height:1.8}
#sd-admin .sd-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
#sd-admin .sd-field{border:1px solid #edf0f4;border-radius:11px;padding:11px;min-width:0}
#sd-admin .sd-field label{display:block;font-size:12px;font-weight:600;margin-bottom:7px;color:#374151}
#sd-admin .sd-field input[type=text],#sd-admin .sd-field input[type=number],#sd-admin .sd-field select,#sd-admin .sd-field textarea{width:100%;min-height:38px;border:1px solid #d1d5db;border-radius:8px;padding:8px 10px;background:#fafafa;color:#1f2937;font:inherit;font-size:12px;outline:none}
#sd-admin .sd-field input:focus,#sd-admin .sd-field select:focus,#sd-admin .sd-field textarea:focus{border-color:var(--sd-primary);background:#fff}
#sd-admin .sd-field small{display:block;color:#9ca3af;font-size:10px;line-height:1.7;margin-top:5px}
#sd-admin .sd-check{display:flex;align-items:center;gap:9px;min-height:38px;font-size:12px;font-weight:600}
#sd-admin .sd-check input{width:17px;height:17px;accent-color:var(--sd-primary)}
#sd-admin .sd-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:15px}
#sd-admin .sd-btn{border:0;border-radius:9px;padding:10px 15px;background:var(--sd-primary);color:#fff;font-size:12px;font-weight:600;cursor:pointer}
#sd-admin .sd-btn.secondary{background:#f3f4f6;color:#374151}
#sd-admin .sd-btn.danger{background:#dc2626;color:#fff}
#sd-admin .sd-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}
#sd-admin .sd-metric{border:1px solid #e5e7eb;border-radius:12px;padding:13px;background:#fff}
#sd-admin .sd-metric span{display:block;color:#6b7280;font-size:10px;font-weight:600}
#sd-admin .sd-metric strong{display:block;margin-top:6px;font-size:22px;font-weight:600;color:#111827}
#sd-admin .sd-table-wrap{width:100%;overflow:auto;border:1px solid #e5e7eb;border-radius:10px;margin-top:12px}
#sd-admin table{width:100%;border-collapse:collapse;min-width:540px;font-size:11px}
#sd-admin th,#sd-admin td{padding:10px;border-bottom:1px solid #eef0f3;text-align:right;vertical-align:middle}
#sd-admin th{background:#f9fafb;color:#4b5563;font-weight:600}
#sd-admin .sd-pill{display:inline-block;padding:4px 8px;border-radius:30px;background:#eef2ff;color:#4338ca;font-size:10px;font-weight:600}
#sd-admin .sd-health{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
#sd-admin .sd-health-item{padding:10px;border-radius:9px;background:#f9fafb;border:1px solid #edf0f4;font-size:11px;display:flex;justify-content:space-between;gap:10px}
#sd-admin .sd-ok{color:#059669;font-weight:600}#sd-admin .sd-fail{color:#dc2626;font-weight:600}
#sd-admin .sd-reactions{display:grid;gap:8px}
#sd-admin .sd-reaction-row{display:grid;grid-template-columns:100px 70px minmax(0,1fr) 38px;gap:7px;align-items:center}
#sd-admin .sd-reaction-row input{width:100%;height:36px;border:1px solid #d1d5db;border-radius:8px;padding:6px;font:inherit}
#sd-admin .sd-mobile-hint{display:none}
@media(max-width:780px){#sd-admin .sd-admin-layout{grid-template-columns:1fr}#sd-admin .sd-admin-nav{position:static;display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}#sd-admin .sd-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){#sd-admin .sd-fields{grid-template-columns:1fr}#sd-admin .sd-health{grid-template-columns:1fr}#sd-admin .sd-admin-head{align-items:flex-start}#sd-admin .sd-admin-nav{grid-template-columns:repeat(2,minmax(0,1fr))}#sd-admin .sd-admin-nav button{padding:9px;font-size:11px}#sd-admin .sd-reaction-row{grid-template-columns:1fr 60px 1fr 34px}#sd-admin .sd-panel{padding:11px}}
</style>
<div id="sd-admin" class="page_full">
    <div class="sd-admin-head">
        <div class="sd-admin-title"><div class="sd-admin-icon"><i class="fa fa-code"></i></div><div>إعدادات اليوميات والقصص<div style="font-size:10px;font-weight:500;color:#6b7280;margin-top:4px">لوحة تحكم مستقلة — الإصدار 1.1.2</div></div></div>
        <span class="sd-pill">إضافة مستقلة</span>
    </div>
    <div class="sd-admin-layout">
        <nav class="sd-admin-nav" aria-label="أقسام الإعدادات">
            <button class="active" data-section="dashboard"><i class="fa fa-chart-pie"></i> لوحة المعلومات</button>
            <button data-section="general"><i class="fa fa-sliders"></i> الإعدادات العامة</button>
            <button data-section="stories"><i class="fa fa-circle-play"></i> إعدادات القصص</button>
            <button data-section="diaries"><i class="fa fa-book-open"></i> إعدادات اليوميات</button>
            <button data-section="permissions"><i class="fa fa-shield-halved"></i> الصلاحيات والرتب</button>
            <button data-section="wallet"><i class="fa fa-coins"></i> الذهب والتكاليف</button>
            <button data-section="notifications"><i class="fa fa-bell"></i> الإشعارات</button>
            <button data-section="reactions"><i class="fa fa-face-smile"></i> التفاعلات</button>
            <button data-section="appearance"><i class="fa fa-palette"></i> إعدادات المظهر</button>
            <button data-section="moderation"><i class="fa fa-scale-balanced"></i> المحتوى والإشراف</button>
            <button data-section="storage"><i class="fa fa-hard-drive"></i> التخزين والمرفقات</button>
            <button data-section="logs"><i class="fa fa-clipboard-list"></i> السجلات والصيانة</button>
        </nav>
        <main class="sd-admin-main">
            <section class="sd-panel active" data-panel="dashboard">
                <h3 class="sd-panel-title">ملخص حالة الإضافة</h3><p class="sd-panel-desc">إحصاءات تشغيلية وحالة قاعدة البيانات والتخزين.</p>
                <div class="sd-metrics" id="sdMetrics"><div class="sd-metric"><span>القصص</span><strong>—</strong></div><div class="sd-metric"><span>اليوميات</span><strong>—</strong></div><div class="sd-metric"><span>المشاهدات</span><strong>—</strong></div><div class="sd-metric"><span>المرفقات</span><strong>—</strong></div><div class="sd-metric"><span>الناشرون</span><strong>—</strong></div><div class="sd-metric"><span>التخزين</span><strong>—</strong></div><div class="sd-metric"><span>البلاغات المفتوحة</span><strong>—</strong></div><div class="sd-metric"><span>حالة النظام</span><strong>—</strong></div></div>
                <div class="sd-panel-title" style="font-size:13px;margin:12px 0">فحوصات السلامة</div><div class="sd-health" id="sdHealth"><div class="sd-health-item">جاري فحص المكونات...</div></div>
            </section>
            <section class="sd-panel" data-panel="general">
                <h3 class="sd-panel-title">الإعدادات العامة</h3><p class="sd-panel-desc">التحكم بحالة الإضافة والوحدات وإظهار عنصر القائمة الجانبية.</p>
                <div class="sd-fields">
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="general.enabled"> تفعيل الإضافة بالكامل</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="general.stories_enabled"> تفعيل القصص</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="general.diaries_enabled"> تفعيل اليوميات</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="general.show_menu"> إظهار رابط الإضافة بالقائمة الجانبية</label></div>
                </div><div class="sd-actions"><button class="sd-btn sd-save">حفظ الإعدادات</button></div>
            </section>
            <section class="sd-panel" data-panel="stories">
                <h3 class="sd-panel-title">إعدادات القصص</h3><p class="sd-panel-desc">مدة صلاحية القصة، ومؤقت مستقل للنص والصورة. الفيديو والصوت ينتقلان عند اكتمال التشغيل فقط.</p>
                <div class="sd-fields">
                    <div class="sd-field"><label>مدة بقاء القصة (ساعة)</label><input type="number" min="1" max="720" data-cfg="stories.expiry_hours"></div>
                    <div class="sd-field"><label>مدة عرض القصة النصية (ثانية)</label><input type="number" min="1" max="60" step="1" data-cfg="stories.text_display_seconds"><small>تنتقل القصة تلقائيًا بعد انتهاء المدة.</small></div>
                    <div class="sd-field"><label>مدة عرض قصة الصورة (ثانية)</label><input type="number" min="1" max="60" step="1" data-cfg="stories.image_display_seconds"><small>تنتقل الصورة تلقائيًا بعد انتهاء المدة.</small></div>
                    <div class="sd-field"><label>الحد الأقصى لأحرف القصة النصية</label><input type="number" min="1" max="5000" data-cfg="stories.text_max"></div>
                    <div class="sd-field"><label>الحد الأقصى لوصف القصة</label><input type="number" min="0" max="1000" data-cfg="stories.caption_max"></div>
                    <div class="sd-field"><label>حد الصورة (MB)</label><input type="number" min="1" max="200" data-cfg="stories.max_image_mb"></div>
                    <div class="sd-field"><label>حد الفيديو (MB)</label><input type="number" min="1" max="500" data-cfg="stories.max_video_mb"></div>
                    <div class="sd-field"><label>حد الصوت (MB)</label><input type="number" min="1" max="200" data-cfg="stories.max_audio_mb"></div>
                    <div class="sd-field"><label>الحد الأقصى لعدد القصص في الرفع الواحد</label><input type="number" min="1" max="20" data-cfg="stories.max_batch_items"></div>
                    <div class="sd-field"><label>الفاصل بين عمليات النشر (ثانية)</label><input type="number" min="0" max="86400" data-cfg="stories.publish_delay_seconds"></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="stories.reactions_enabled"> تفعيل التفاعلات</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="stories.replies_enabled"> تفعيل الردود السريعة</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="stories.viewers_enabled"> تفعيل قوائم المشاهدين</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="stories.pin_enabled"> السماح بتثبيت القصص</label></div>
                </div><div class="sd-actions"><button class="sd-btn sd-save">حفظ إعدادات القصص</button></div>
            </section>
            <section class="sd-panel" data-panel="diaries">
                <h3 class="sd-panel-title">إعدادات اليوميات</h3><p class="sd-panel-desc">التحكم بالنشر والتعليقات والردود والوسائط ومدة الاحتفاظ.</p>
                <div class="sd-fields">
                    <div class="sd-field"><label>مدة بقاء اليومية (يوم)</label><input type="number" min="1" max="3650" data-cfg="diaries.expiry_days"></div>
                    <div class="sd-field"><label>الحد الأقصى للعنوان</label><input type="number" min="0" max="500" data-cfg="diaries.title_max"></div>
                    <div class="sd-field"><label>الحد الأقصى لمحتوى اليومية</label><input type="number" min="1" max="50000" data-cfg="diaries.text_max"></div>
                    <div class="sd-field"><label>الحد الأقصى لأحرف التعليقات والردود</label><input type="number" min="1" max="5000" data-cfg="diaries.comment_max"></div>
                    <div class="sd-field"><label>حد الصورة (MB)</label><input type="number" min="1" max="200" data-cfg="diaries.max_image_mb"></div>
                    <div class="sd-field"><label>حد الفيديو (MB)</label><input type="number" min="1" max="500" data-cfg="diaries.max_video_mb"></div>
                    <div class="sd-field"><label>حد الصوت (MB)</label><input type="number" min="1" max="200" data-cfg="diaries.max_audio_mb"></div>
                    <div class="sd-field"><label>الفاصل بين عمليات النشر (ثانية)</label><input type="number" min="0" max="86400" data-cfg="diaries.publish_delay_seconds"></div>
                    <div class="sd-field"><label>الحد الأقصى لتداخل الردود</label><input type="number" min="1" max="5" data-cfg="diaries.max_comment_depth"></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="diaries.comments_enabled"> تفعيل التعليقات</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="diaries.replies_enabled"> تفعيل الردود</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="diaries.nested_replies"> تفعيل الردود المتداخلة</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="diaries.comment_reactions_enabled"> تفعيل تفاعلات التعليقات</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="diaries.pin_enabled"> السماح بتثبيت اليوميات</label></div>
                </div><div class="sd-actions"><button class="sd-btn sd-save">حفظ إعدادات اليوميات</button></div>
            </section>
            <section class="sd-panel" data-panel="permissions">
                <h3 class="sd-panel-title">الصلاحيات والرتب</h3><p class="sd-panel-desc">كل قيمة تمثل أقل رتبة مطلوبة وفق ترتيب رتب CodyChat 11. يستطيع صاحب المحتوى استخدام صلاحياته الشخصية وفق مفاتيح الملكية أدناه.</p>
                <div class="sd-fields">
                    <?php foreach ($sdPermissionLabels as $key=>$label) { ?>
                    <div class="sd-field"><label><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></label><select data-cfg="permissions.<?php echo $key; ?>"><?php echo listRank((int)$sdAdminConfig['permissions'][$key]); ?></select></div>
                    <?php } ?>
                </div>
                <div class="sd-panel-title" style="font-size:13px;margin:17px 0 8px">صلاحيات صاحب المحتوى</div>
                <div class="sd-fields">
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="owners.edit"> السماح لصاحب المحتوى بالتعديل</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="owners.delete"> السماح لصاحب المحتوى بالحذف</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="owners.pin"> السماح لصاحب المحتوى بالتثبيت</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="owners.viewers"> السماح لصاحب القصة بمشاهدة قائمة المشاهدين</label></div>
                </div>
                <div class="sd-panel-title" style="font-size:13px;margin:17px 0 8px">خيارات الخصوصية</div>
                <div class="sd-fields">
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="privacy.friends_enabled"> تفعيل خصوصية الأصدقاء</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="privacy.rank_enabled"> تفعيل خصوصية الرتب المحددة</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="privacy.private_enabled"> تفعيل الخصوصية الخاصة لصاحب المحتوى</label></div>
                </div><div class="sd-actions"><button class="sd-btn sd-save">حفظ الصلاحيات</button></div>
            </section>
            <section class="sd-panel" data-panel="wallet">
                <h3 class="sd-panel-title">الذهب والتكاليف</h3><p class="sd-panel-desc">الخصم اختياري ويستخدم محفظة الذهب الأصلية في CodyChat. لن ينفذ الخصم ما لم تكن المحفظة الأصلية مفعلة.</p>
                <div class="sd-fields">
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="wallet.enabled"> تفعيل النشر المدفوع</label></div>
                    <?php foreach (array('story_text'=>'نشر قصة نصية','story_image'=>'نشر قصة صورة','story_video'=>'نشر قصة فيديو','story_audio'=>'نشر قصة صوتية','diary_text'=>'نشر يومية نصية','diary_image'=>'نشر يومية بصورة','diary_video'=>'نشر يومية بفيديو','diary_audio'=>'نشر يومية بصوت') as $key=>$label) { ?>
                    <div class="sd-field"><label><?php echo $label; ?> — ذهب</label><input type="number" min="0" max="1000000" data-cfg="wallet.<?php echo $key; ?>"></div>
                    <?php } ?>
                </div><div class="sd-actions"><button class="sd-btn sd-save">حفظ إعدادات الذهب</button></div><p class="sd-panel-desc" style="margin-top:10px">كل عملية نشر مدفوعة تسجل بمعرف فريد داخل سجل المدفوعات لمنع تكرار الخصم عند إعادة إرسال الطلب.</p>
            </section>
            <section class="sd-panel" data-panel="notifications">
                <h3 class="sd-panel-title">إدارة الإشعارات</h3><p class="sd-panel-desc">إشعارات داخلية مستقلة، مع جسر اختياري لنظام إشعارات الشات الأصلي.</p>
                <div class="sd-fields">
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="notifications.story_reactions"> إشعار صاحب القصة بالتفاعل</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="notifications.story_replies"> إشعار صاحب القصة بالرد</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="notifications.diary_reactions"> إشعار صاحب اليومية بالتفاعل</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="notifications.diary_comments"> إشعار صاحب اليومية بالتعليق</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="notifications.comment_replies"> إشعار صاحب التعليق بالرد</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="notifications.friends_new_story"> إشعار الأصدقاء عند نشر قصة</label></div>
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="notifications.native_bridge"> ربط الإشعارات بنظام CodyChat الأصلي</label></div>
                </div><div class="sd-actions"><button class="sd-btn sd-save">حفظ إعدادات الإشعارات</button></div>
            </section>
            <section class="sd-panel" data-panel="reactions">
                <h3 class="sd-panel-title">إدارة التفاعلات</h3><p class="sd-panel-desc">تخصيص مفتاح التفاعل والأيقونة والاسم والترتيب. يجب أن يكون المفتاح ورمز التفاعل فريدين.</p>
                <div id="sdReactionRows" class="sd-reactions"></div>
                <div class="sd-actions"><button type="button" class="sd-btn secondary" id="sdAddReaction">إضافة تفاعل</button><button class="sd-btn sd-save">حفظ التفاعلات</button></div>
            </section>
            <section class="sd-panel" data-panel="appearance">
                <h3 class="sd-panel-title">إعدادات المظهر</h3><p class="sd-panel-desc">تحكم بألوان الإطارات والأحجام مع الحفاظ على قيم المرجع البصري الافتراضية.</p>
                <div class="sd-fields">
                    <div class="sd-field"><label>تدرج إطار القصة الجديدة (CSS)</label><input type="text" data-cfg="appearance.ring_new"></div>
                    <div class="sd-field"><label>لون القصة المشاهدة</label><input type="text" data-cfg="appearance.ring_seen"></div>
                    <div class="sd-field"><label>لون حالة خاصة</label><input type="text" data-cfg="appearance.ring_special"></div>
                    <div class="sd-field"><label>حجم دائرة القصة (px)</label><input type="number" min="40" max="120" data-cfg="appearance.ring_size"></div>
                    <div class="sd-field"><label>سماكة الإطار (px)</label><input type="number" min="1" max="8" step="0.5" data-cfg="appearance.ring_thickness"></div>
                    <div class="sd-field"><label>استدارة البطاقات (px)</label><input type="number" min="0" max="32" data-cfg="appearance.card_radius"></div>
                    <div class="sd-field"><label>ارتفاع بطاقة القصة (px)</label><input type="number" min="140" max="420" data-cfg="appearance.story_grid_height"></div>
                </div>
                <div class="sd-panel-title" style="font-size:13px;margin:17px 0 8px">عداد القصص واليوميات الجديدة</div>
                <p class="sd-panel-desc">يعرض عدد القصص واليوميات الجديدة التي نُشرت منذ آخر فتح لصفحة الإضافة، مع احترام صلاحيات المشاهدة والخصوصية. يظهر بجانب خيار الإضافة في القائمة الجانبية وبجوار زر الثلاث شرطات.</p>
                <div class="sd-fields">
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="appearance.nav_counter_enabled"> تشغيل عداد القصص واليوميات</label></div>
                    <div class="sd-field"><label>لون خلفية العداد</label><input type="color" data-cfg="appearance.nav_counter_background"></div>
                    <div class="sd-field"><label>لون الرقم</label><input type="color" data-cfg="appearance.nav_counter_text"></div>
                    <div class="sd-field"><label>حجم دائرة العداد (px)</label><input type="number" min="16" max="36" data-cfg="appearance.nav_counter_size"></div>
                    <div class="sd-field"><label>حجم الرقم (px)</label><input type="number" min="8" max="18" data-cfg="appearance.nav_counter_font_size"></div>
                </div>
                <div class="sd-actions"><button class="sd-btn sd-save">حفظ إعدادات المظهر والعداد</button></div>
            </section>
            <section class="sd-panel" data-panel="moderation">
                <h3 class="sd-panel-title">المحتوى والإشراف</h3><p class="sd-panel-desc">استعراض المحتوى المنشور والبلاغات وإزالة المحتوى المخالف.</p>
                <div class="sd-actions"><button class="sd-btn secondary" data-admin-list="story">عرض القصص</button><button class="sd-btn secondary" data-admin-list="diary">عرض اليوميات</button><button class="sd-btn secondary" data-admin-list="report">عرض البلاغات</button></div>
                <div id="sdModerationList" class="sd-table-wrap" style="display:none"></div>
                <div class="sd-fields" style="margin-top:14px">
                    <div class="sd-field"><label class="sd-check"><input type="checkbox" data-cfg="moderation.allow_reports"> السماح بالإبلاغ عن المحتوى</label></div>
                </div><div class="sd-actions"><button class="sd-btn sd-save">حفظ إعدادات الإشراف</button></div>
            </section>
            <section class="sd-panel" data-panel="storage">
                <h3 class="sd-panel-title">التخزين والمرفقات</h3><p class="sd-panel-desc">متابعة مساحة الملفات وحدود التخزين والملفات المؤقتة. تُخزن المرفقات في مسار خاص وتُعرض عبر تحقق صلاحيات.</p>
                <div class="sd-fields">
                    <div class="sd-field"><label>الحد الإجمالي للتخزين (MB)</label><input type="number" min="10" max="1000000" data-cfg="storage.max_total_mb"></div>
                    <div class="sd-field"><label>مدة الاحتفاظ بالملفات المؤقتة (ساعة)</label><input type="number" min="1" max="168" data-cfg="storage.staging_hours"></div>
                </div><div class="sd-actions"><button class="sd-btn sd-save">حفظ حدود التخزين</button></div><div id="sdStorageDetails" class="sd-health" style="margin-top:14px"></div><div class="sd-panel-title" style="font-size:13px;margin:14px 0 8px">توزيع الملفات حسب النوع</div><div id="sdMediaDistribution" class="sd-health"></div>
            </section>
            <section class="sd-panel" data-panel="logs">
                <h3 class="sd-panel-title">سجل العمليات والصيانة</h3><p class="sd-panel-desc">فحص الجداول، وتنظيف المحتوى المنتهي والملفات المؤقتة، واستعراض آخر عمليات النظام.</p>
                <div class="sd-actions"><button class="sd-btn" id="sdRunCleanup">تنظيف آمن للملفات المنتهية</button><button class="sd-btn secondary" id="sdLoadPayments">سجل خصومات الذهب</button><button class="sd-btn secondary" id="sdLoadLogs">تحميل سجل العمليات</button></div><div id="sdPaymentsList" class="sd-table-wrap" style="display:none"></div>
                <div id="sdLogsList" class="sd-table-wrap" style="display:none"></div>
            </section>
        </main>
    </div>
    <div id="sdAdminToast" style="position:fixed;bottom:20px;left:20px;z-index:99999;display:none;background:#111827;color:white;padding:12px 16px;border-radius:10px;font-size:12px;box-shadow:0 8px 30px #0002"></div>
</div>
<script data-cfasync="false">
(function(){
 const root=document.getElementById('sd-admin');if(!root||root.dataset.ready==='1')return;root.dataset.ready='1';
 const api='addons/Stories_Diaries/files/api.php';let config={};
 const qs=s=>root.querySelector(s),qsa=s=>Array.from(root.querySelectorAll(s));
 function toast(t){const el=qs('#sdAdminToast');el.textContent=t;el.style.display='block';clearTimeout(el._timer);el._timer=setTimeout(()=>el.style.display='none',3000);}
 async function call(action,data={}){const body=new URLSearchParams({action,token:window.utk||'',...data});const r=await fetch(api,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body});const j=await r.json();if(!r.ok||!j.ok)throw new Error(j.message||'تعذر تنفيذ العملية');return j.data||{};}
 function setPath(obj,path,value){const p=path.split('.');let n=obj;while(p.length>1){const k=p.shift();if(!n[k]||typeof n[k]!=='object')n[k]={};n=n[k];}n[p[0]]=value;}
 function fillForm(){qsa('[data-cfg]').forEach(el=>{const path=el.dataset.cfg;const value=path.split('.').reduce((o,k)=>o&&o[k],config);if(el.type==='checkbox')el.checked=!!value;else el.value=value==null?'':value;});drawReactions(config.reactions||[]);}
 function collectForm(){const c=JSON.parse(JSON.stringify(config));qsa('[data-cfg]').forEach(el=>setPath(c,el.dataset.cfg,el.type==='checkbox'?(el.checked?1:0):el.type==='number'?Number(el.value):el.value));c.reactions=collectReactions();return c;}
 function drawReactions(rows){const host=qs('#sdReactionRows');host.innerHTML='';rows.forEach((r,i)=>{const line=document.createElement('div');line.className='sd-reaction-row';line.innerHTML=`<input type="text" maxlength="24" data-react-key placeholder="المفتاح" value="${escapeAttr(r.key)}"><input type="text" maxlength="8" data-react-emoji placeholder="😀" value="${escapeAttr(r.emoji)}"><input type="text" maxlength="32" data-react-label placeholder="اسم التفاعل" value="${escapeAttr(r.label)}"><button type="button" class="sd-btn danger sd-remove-react" title="حذف">×</button>`;host.appendChild(line);});}
 function escapeAttr(v){return String(v||'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
 function collectReactions(){const rows=qsa('.sd-reaction-row').map(row=>({key:row.querySelector('[data-react-key]').value.trim().toLowerCase(),emoji:row.querySelector('[data-react-emoji]').value.trim(),label:row.querySelector('[data-react-label]').value.trim()}));const keys=new Set(),emojis=new Set();for(const row of rows){if(!row.key||!row.emoji||!row.label)throw new Error('أكمل مفتاح ورمز واسم كل تفاعل أو احذف الصف الفارغ.');if(!/^[a-z0-9_-]{1,24}$/.test(row.key))throw new Error('مفتاح التفاعل يجب أن يكون لاتينيًا قصيرًا دون مسافات.');if(keys.has(row.key))throw new Error('يوجد مفتاح تفاعل مكرر.');if(emojis.has(row.emoji))throw new Error('رمز التفاعل يجب أن يكون فريدًا؛ غيّر الرمز المكرر.');keys.add(row.key);emojis.add(row.emoji);}return rows;}
 function showSection(section){qsa('.sd-admin-nav button').forEach(b=>b.classList.toggle('active',b.dataset.section===section));qsa('.sd-panel').forEach(p=>p.classList.toggle('active',p.dataset.panel===section));}
 async function loadDashboard(){try{const d=await call('admin_metrics');config=d.config||{};fillForm();const m=d.metrics||{};const entries=[['القصص',m.stories],['اليوميات',m.diaries],['المشاهدات',m.views],['المرفقات',m.files],['الناشرون',m.publishers],['جلسات الرفع النشطة',m.active_uploads],['التخزين',`${m.storage_mb||0} MB`],['البلاغات المفتوحة',m.reports],['أخطاء وطلبات مرفوضة خلال 24 ساعة',m.errors],['حالة النظام',m.database]];qs('#sdMetrics').innerHTML=entries.map(x=>`<div class="sd-metric"><span>${x[0]}</span><strong>${x[1]??'—'}</strong></div>`).join('');const h=[];h.push(['اتصال قاعدة البيانات',m.database==='متصلة']);h.push(['صلاحية مجلد التخزين',!!m.storage_writable]);Object.entries(m.tables||{}).forEach(([k,v])=>h.push([`جدول ${k}`,v]));qs('#sdHealth').innerHTML=h.map(([n,ok])=>`<div class="sd-health-item"><span>${n}</span><b class="${ok?'sd-ok':'sd-fail'}">${ok?'سليم':'غير متاح'}</b></div>`).join('');qs('#sdStorageDetails').innerHTML=[['حد PHP للرفع',m.php_upload_max],['حد POST في PHP',m.php_post_max],['حد الذاكرة',m.memory_limit],['المساحة المستخدمة',`${m.storage_mb||0} MB`],['الملفات غير المرتبطة',`${m.orphan_files||0} ملف (${m.orphan_mb||0} MB)`]].map(([n,v])=>`<div class="sd-health-item"><span>${n}</span><b>${v??'—'}</b></div>`).join('');qs('#sdMediaDistribution').innerHTML=(m.media_distribution||[]).length?m.media_distribution.map(x=>`<div class="sd-health-item"><span>${escapeAttr(x.kind)} — ${x.files} ملف</span><b>${x.mb} MB</b></div>`).join(''):'<div class="sd-health-item">لا توجد مرفقات منشورة.</div>';}catch(e){toast(e.message);}}
 async function save(){try{const c=collectForm();const result=await call('admin_save',{config:JSON.stringify(c)});config=result.config||c;fillForm();toast('تم حفظ الإعدادات وتطبيقها.');}catch(e){toast(e.message);}}
 async function listContent(type){try{const d=await call('admin_content',{type,limit:60});const items=d.items||[];const host=qs('#sdModerationList');host.style.display='block';if(!items.length){host.innerHTML='<div style="padding:18px;text-align:center;color:#6b7280">لا يوجد محتوى لعرضه.</div>';return;}const report=type==='report';host.innerHTML=`<table><thead><tr><th>المعرف</th><th>${report?'المبلّغ':'العضو'}</th><th>التفاصيل</th><th>التاريخ</th><th>الحالة</th><th>الإجراء</th></tr></thead><tbody>${items.map(it=>`<tr><td>${it.id}</td><td>${escapeAttr(it.author||'')}</td><td>${escapeAttr(it.label||it.object_type||'')}</td><td>${new Date(Number(it.created_at)*1000).toLocaleString('ar')}</td><td>${it.status==0?'مفتوح':'مغلق'}</td><td>${report?(Number(it.status)===0?`<button class="sd-btn secondary sd-review-report" data-id="${it.id}">إغلاق البلاغ</button>`:'<span class="sd-pill">تمت المراجعة</span>'):`<button class="sd-btn danger sd-admin-delete" data-id="${it.id}" data-type="${type}">حذف</button>`}</td></tr>`).join('')}</tbody></table>`;}catch(e){toast(e.message);}}
 async function payments(){try{const d=await call('admin_payments');const host=qs('#sdPaymentsList');host.style.display='block';host.innerHTML=(d.items||[]).length?`<table><thead><tr><th>العضو</th><th>النوع</th><th>معرف المحتوى</th><th>المبلغ</th><th>العملة</th><th>التاريخ</th></tr></thead><tbody>${d.items.map(x=>`<tr><td>${escapeAttr(x.user_name||x.user_id)}</td><td>${escapeAttr(x.object_type)}</td><td>${x.object_id}</td><td>${x.amount}</td><td>${escapeAttr(x.currency)}</td><td>${new Date(Number(x.created_at)*1000).toLocaleString('ar')}</td></tr>`).join('')}</tbody></table>`:'<div style="padding:18px">لا توجد خصومات مسجلة.</div>';}catch(e){toast(e.message);}}
 async function logs(){try{const d=await call('admin_operations');const host=qs('#sdLogsList');host.style.display='block';host.innerHTML=(d.items||[]).length?`<table><thead><tr><th>المسؤول</th><th>العملية</th><th>النوع</th><th>المعرف</th><th>التفاصيل</th><th>التاريخ</th></tr></thead><tbody>${d.items.map(x=>`<tr><td>${escapeAttr(x.user_name||'')}</td><td>${escapeAttr(x.action_name)}</td><td>${escapeAttr(x.object_type)}</td><td>${x.object_id}</td><td>${escapeAttr(x.details)}</td><td>${new Date(Number(x.created_at)*1000).toLocaleString('ar')}</td></tr>`).join('')}</tbody></table>`:'<div style="padding:18px">لا توجد عمليات مسجلة بعد.</div>';}catch(e){toast(e.message);}}
 root.addEventListener('click',async e=>{const nav=e.target.closest('[data-section]');if(nav){showSection(nav.dataset.section);return;}if(e.target.closest('.sd-save')){await save();return;}const list=e.target.closest('[data-admin-list]');if(list){await listContent(list.dataset.adminList);return;}if(e.target.closest('#sdAddReaction')){const rows=collectReactions();if(rows.length>=12){toast('الحد الأقصى 12 تفاعلاً.');return;}let suffix=1,newKey='';do{newKey='custom_reaction_'+suffix++;}while(rows.some(row=>row.key===newKey));const palette=['✨','🌟','🎉','🔥','👏','🥳','💎','🌈','⚡','🤩','💯','🦋'];const used=new Set(rows.map(row=>row.emoji));const nextEmoji=palette.find(emoji=>!used.has(emoji));if(!nextEmoji){toast('غيّر رمز أحد التفاعلات قبل إضافة المزيد حتى تبقى الرموز فريدة.');return;}rows.push({key:newKey,emoji:nextEmoji,label:'تفاعل جديد'});drawReactions(rows);return;}if(e.target.closest('.sd-remove-react')){e.target.closest('.sd-reaction-row').remove();return;}if(e.target.closest('#sdRunCleanup')){try{const r=await call('admin_cleanup');toast(r.message||'اكتمل التنظيف.');await loadDashboard();}catch(err){toast(err.message);}return;}if(e.target.closest('#sdLoadLogs')){await logs();return;}if(e.target.closest('#sdLoadPayments')){await payments();return;}const del=e.target.closest('.sd-admin-delete');if(del){if(!confirm('هل تريد حذف هذا المحتوى نهائياً؟'))return;try{await call('admin_delete',{type:del.dataset.type,id:del.dataset.id});toast('تم حذف المحتوى.');await listContent(del.dataset.type);await loadDashboard();}catch(err){toast(err.message);}return;}const review=e.target.closest('.sd-review-report');if(review){try{await call('admin_review_report',{id:review.dataset.id,status:1});toast('تم إغلاق البلاغ.');await listContent('report');await loadDashboard();}catch(err){toast(err.message);}return;}});
 loadDashboard();
})();
</script>
<?php echo boomPage(clean()); ?>
