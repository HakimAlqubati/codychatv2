<?php
$load_addons = 'chat_news_manager';
require(__DIR__ . '/../../../system/config_addons.php');
require_once __DIR__ . '/functions.php';
if (!function_exists('canManageAddons') || !canManageAddons()) die();
if (!cnmUpgradeSchema()) die('<div class="page_full"><div class="page_element error">تعذر تجهيز قاعدة بيانات إدارة الأخبار. راجع صلاحيات قاعدة البيانات ثم أعد فتح الإعدادات.</div></div>');
$settings = cnmSettings();
$addonRow = function_exists('addonsDetails') ? addonsDetails('chat_news_manager') : array();
$enabled = !empty($addonRow) && (int)($addonRow['custom1'] ?? 0) === 1;
$rankNames = array();
foreach (cnmValidRankValues(1) as $rankValue) {
    $rankName = function_exists('rankTitle') ? rankTitle($rankValue) : ('رتبة ' . $rankValue);
    $rankNames[$rankValue] = trim(strip_tags((string)$rankName));
}
$permissions = array(
    'view' => array('title'=>'مشاهدة الأخبار والتعليقات','hint'=>'الرتب التي تستطيع فتح أخبار الشات ورؤية التعليقات والردود.' ,'min'=>1),
    'comment' => array('title'=>'كتابة تعليق رئيسي','hint'=>'الرتب التي تستطيع كتابة تعليق جديد على الخبر أو حائط الأصدقاء.' ,'min'=>1),
    'reply' => array('title'=>'الرد على التعليقات','hint'=>'الرتب التي يظهر لها سهم الرد وشريط كتابة الرد.' ,'min'=>1),
    'react' => array('title'=>'التفاعل مع التعليقات','hint'=>'الرتب التي تستطيع فتح قائمة التفاعلات واختيار أيقونة.' ,'min'=>1),
    'edit' => array('title'=>'تعديل الأخبار','hint'=>'لا يمكن اختيار رتبة أقل من Admin (80).','min'=>80),
    'pin' => array('title'=>'تثبيت وإلغاء تثبيت الأخبار','hint'=>'اختر الرتب الإدارية المسموحة. يمكن إبقاءها للمالك فقط باختيار 100 وحدها.','min'=>70),
);
$rooms = array();
$roomResult = $mysqli->query('SELECT room_id,room_name,topic FROM boom_rooms ORDER BY room_name ASC');
if ($roomResult) while ($room = $roomResult->fetch_assoc()) $rooms[] = $room;
$selectedRoom = isset($_GET['room']) ? (int)$_GET['room'] : (!empty($rooms) ? (int)$rooms[0]['room_id'] : 0);
$topicSegments = array();
if ($selectedRoom > 0) {
    $stmt = $mysqli->prepare('SELECT segments_json FROM boom_chat_room_topics WHERE room_id=? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i',$selectedRoom); $stmt->execute(); $res=$stmt->get_result(); $row=$res?$res->fetch_assoc():false; $stmt->close();
        if ($row) { $decoded=cnmSafeSegments($row['segments_json']); if ($decoded !== false) $topicSegments=$decoded; }
    }
}
$topicJson = json_encode($topicSegments,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
$newsCountResult = $mysqli->query('SELECT COUNT(*) AS n FROM boom_news');
$newsCount = $newsCountResult ? (int)$newsCountResult->fetch_assoc()['n'] : 0;
$replyCountResult = $mysqli->query('SELECT COUNT(*) AS n FROM boom_news_reply');
$replyCount = $replyCountResult ? (int)$replyCountResult->fetch_assoc()['n'] : 0;
$pinnedCountResult = $mysqli->query('SELECT COUNT(*) AS n FROM boom_chat_news_meta WHERE pinned=1');
$pinnedCount = $pinnedCountResult ? (int)$pinnedCountResult->fetch_assoc()['n'] : 0;
?>
<?php echo elementTitle('إدارة أخبار الشات','loadLob(\'admin/setting_addons.php\');'); ?>
<style>
.cnm-admin{direction:rtl;padding-bottom:18px}.cnm-admin *{box-sizing:border-box}.cnm-admin .cnm-tabs{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin:10px 0 14px}.cnm-admin .cnm-tab{border:1px solid rgba(128,128,128,.2);background:rgba(128,128,128,.055);color:inherit;border-radius:9px;padding:10px 6px;font-size:12px;cursor:pointer}.cnm-admin .cnm-tab.active{border-color:#8b5cf6;background:rgba(139,92,246,.12);color:inherit;font-weight:700}.cnm-admin .cnm-pane{display:none}.cnm-admin .cnm-pane.active{display:block}.cnm-admin .cnm-card{padding:14px;margin:0 0 12px;border:1px solid rgba(128,128,128,.2);border-radius:11px;background:rgba(128,128,128,.025)}.cnm-admin .cnm-card-title{font-weight:700;font-size:14px;margin:0 0 5px}.cnm-admin .cnm-hint{font-size:11px;line-height:1.7;opacity:.68;margin:0 0 10px}.cnm-admin .cnm-stat-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.cnm-admin .cnm-stat{padding:12px 8px;border:1px solid rgba(128,128,128,.17);border-radius:9px;text-align:center}.cnm-admin .cnm-stat b{display:block;font-size:20px}.cnm-admin .cnm-stat span{font-size:11px;opacity:.7}.cnm-admin .cnm-rank-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:6px}.cnm-admin .cnm-rank-option{display:flex;gap:7px;align-items:center;border:1px solid rgba(128,128,128,.18);border-radius:7px;padding:7px 8px;font-size:12px;min-width:0}.cnm-admin .cnm-rank-option input{margin:0;accent-color:#8055bf}.cnm-admin .cnm-save{margin-top:10px}.cnm-admin .cnm-switch-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px;border:1px solid rgba(128,128,128,.2);border-radius:9px}.cnm-admin .cnm-switch-row input{width:20px;height:20px;accent-color:#8055bf}.cnm-admin .cnm-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px}.cnm-admin .cnm-field label{display:block;font-size:12px;margin-bottom:5px}.cnm-admin .cnm-field input,.cnm-admin .cnm-field select{width:100%;min-height:35px}.cnm-admin .cnm-preview{border:1px solid rgba(128,128,128,.2);border-radius:9px;padding:12px;margin-top:10px}.cnm-admin .cnm-preview-reply{border-inline-start:2px solid #8055bf;padding:7px 9px;margin-top:8px;background:rgba(128,128,128,.04);border-radius:5px;font-size:12px}.cnm-admin .cnm-editor-toolbar{display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin:8px 0}.cnm-admin .cnm-editor-toolbar button{min-width:34px;height:32px;border:1px solid rgba(128,128,128,.3);border-radius:6px;background:rgba(128,128,128,.08);color:inherit}.cnm-admin #cnm_topic_editor{min-height:135px;max-height:320px;overflow:auto;border:1px solid rgba(128,128,128,.3);border-radius:8px;padding:12px;direction:rtl;text-align:right;background:rgba(128,128,128,.035);line-height:1.8;white-space:pre-wrap;outline:none}.cnm-admin #cnm_topic_editor:empty:before{content:'اكتب موضوع الغرفة هنا';opacity:.45}.cnm-admin .cnm-topic-preview{margin:10px 0;padding:10px;border:1px dashed rgba(128,128,128,.3);border-radius:8px}.cnm-admin .cnm-topic-preview-box{margin:auto;max-width:100%;padding:10px;border-radius:10px;background:#171321;color:#fff;text-align:right;overflow:auto}.cnm-admin .cnm-color-field{display:flex;align-items:center;gap:8px}.cnm-admin .cnm-color-field input{width:46px;height:34px;padding:2px}.cnm-admin .cnm-actions{display:flex;gap:8px;flex-wrap:wrap}.cnm-admin .cnm-muted{opacity:.68;font-size:11px}@media(max-width:560px){.cnm-admin .cnm-tabs{grid-template-columns:repeat(2,minmax(0,1fr))}.cnm-admin .cnm-stat-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.cnm-admin .cnm-stat b{font-size:17px}.cnm-admin .cnm-card{padding:11px}}
</style>
<div class="page_full cnm-admin">
    <div class="page_element">
        <div class="cnm-tabs">
            <button class="cnm-tab active" data-tab="overview" onclick="cnmAdminTab('overview')">نظرة عامة</button>
            <button class="cnm-tab" data-tab="permissions" onclick="cnmAdminTab('permissions')">الصلاحيات والرتب</button>
            <button class="cnm-tab" data-tab="comments" onclick="cnmAdminTab('comments')">التعليقات والردود</button>
            <button class="cnm-tab" data-tab="reactions" onclick="cnmAdminTab('reactions')">التفاعلات</button>
            <button class="cnm-tab" data-tab="editpin" onclick="cnmAdminTab('editpin')">التعديل والتثبيت</button>
            <button class="cnm-tab" data-tab="appearance" onclick="cnmAdminTab('appearance')">المظهر</button>
            <button class="cnm-tab" data-tab="topic" onclick="cnmAdminTab('topic')">موضوع الغرف</button>
        </div>

        <section class="cnm-pane active" id="cnm-pane-overview">
            <div class="cnm-card">
                <div class="cnm-card-title">حالة إضافة الأخبار</div>
                <p class="cnm-hint">تعطيل الإضافة يوقف ميزات إدارة الأخبار فقط. صفحة التعليقات والنظام الأصلي يبقيان موجودين، ولا يتم حذف المنشورات أو الردود أو التفاعلات.</p>
                <div class="cnm-switch-row"><div><b><?php echo $enabled ? 'الإضافة مفعلة' : 'الإضافة متوقفة'; ?></b><div class="cnm-muted">يمكنك تفعيلها أو إيقافها دون إزالة بياناتها.</div></div><input type="checkbox" id="cnm_enabled" <?php echo $enabled?'checked':''; ?> onchange="cnmToggleAddon(this)"></div>
            </div>
            <div class="cnm-card"><div class="cnm-card-title">إحصاءات النظام الحالي</div><div class="cnm-stat-grid"><div class="cnm-stat"><b><?php echo $newsCount; ?></b><span>خبر</span></div><div class="cnm-stat"><b><?php echo $replyCount; ?></b><span>تعليق ورد</span></div><div class="cnm-stat"><b><?php echo $pinnedCount; ?></b><span>خبر مثبت</span></div></div></div>
            <div class="cnm-card"><div class="cnm-card-title">ملاحظات الحفاظ على البيانات</div><p class="cnm-hint">لا تنشئ الإضافة نظام أخبار أو جدول تعليقات بديلًا. تستخدم جدول الأخبار والردود الأصلي، وجدولًا واحدًا لتفاعلات التعليقات، وجدول إعدادات موحدًا. عند إلغاء التثبيت تبقى البيانات محفوظة.</p></div>
        </section>

        <section class="cnm-pane" id="cnm-pane-permissions">
            <div class="cnm-card"><div class="cnm-card-title">تحديد صلاحيات كل رتبة</div><p class="cnm-hint">اختر الرتب الموجودة في الشات. يمكن اختيار أكثر من رتبة لكل وظيفة. التحقق يطبق في الخادم وليس إخفاء الأزرار فقط. إذا لم تختر أي رتبة، فلن تكون الوظيفة متاحة لأي رتبة.</p>
            <?php foreach($permissions as $permission=>$meta){ $selected=$settings[$permission.'_ranks']??array(); $ranks=cnmValidRankValues((int)$meta['min']); ?>
                <div class="cnm-card" style="margin-top:10px;background:rgba(128,128,128,.025)">
                    <div class="cnm-card-title"><?php echo htmlspecialchars($meta['title'],ENT_QUOTES,'UTF-8'); ?></div><p class="cnm-hint"><?php echo htmlspecialchars($meta['hint'],ENT_QUOTES,'UTF-8'); ?></p>
                    <div class="cnm-rank-grid" data-permission-group="<?php echo $permission; ?>">
                        <?php foreach($ranks as $rank){ ?><label class="cnm-rank-option"><input type="checkbox" class="cnm-permission-rank" data-permission="<?php echo $permission; ?>" value="<?php echo (int)$rank; ?>" <?php echo in_array((int)$rank,$selected,true)?'checked':''; ?>><span><?php echo htmlspecialchars($rankNames[$rank]??('رتبة '.$rank),ENT_QUOTES,'UTF-8'); ?></span><small>#<?php echo (int)$rank; ?></small></label><?php } ?>
                    </div>
                    <div class="cnm-actions tmargin10"><button type="button" class="reg_button default_btn small_button" onclick="cnmSelectAllRanks('<?php echo $permission; ?>',true)">تحديد الكل</button><button type="button" class="reg_button default_btn small_button" onclick="cnmSelectAllRanks('<?php echo $permission; ?>',false)">إلغاء الكل</button></div>
                </div>
            <?php } ?>
            <button type="button" class="reg_button theme_btn cnm-save" onclick="cnmSavePermissions()"><i class="fa fa-save"></i> حفظ صلاحيات الرتب</button>
            </div>
        </section>

        <section class="cnm-pane" id="cnm-pane-comments">
            <div class="cnm-card"><div class="cnm-card-title">طريقة عرض التعليقات والردود</div>
                <ul class="sub_text" style="line-height:1.9;padding-right:18px">
                    <li>يظهر أول تعليقين في نافذة الخبر، ثم يظهر زر تحميل المزيد للتعليقات الرئيسية.</li>
                    <li>داخل كل بطاقة تعليق يظهر أول رد فقط، وبقية الردود تحمل تدريجيًا داخل البطاقة نفسها.</li>
                    <li>سهم الرد يفتح حقلًا صغيرًا داخل البطاقة، وعند الإرسال يختفي الحقل ويظهر الرد فورًا أسفل أدوات البطاقة.</li>
                    <li>لا يتم إنشاء ردود متداخلة بلا نهاية؛ الردود الجديدة ترتبط بالتعليق الأصلي وتظهر عبارة الرد على اسم العضو عند الحاجة.</li>
                    <li>تُطبق صلاحية التعليق وصلاحية الرد كل على حدة.</li>
                </ul>
            </div>
            <div class="cnm-card"><div class="cnm-card-title">الحفاظ على حائط الأصدقاء</div><p class="cnm-hint">يستخدم حائط الأصدقاء جدول الردود الأصلي الخاص به، ويشترك مع الأخبار في واجهة البطاقة وتخزين التفاعلات، دون نقل أو خلط تعليقات الأخبار بتعليقات الحائط.</p></div>
        </section>

        <section class="cnm-pane" id="cnm-pane-reactions">
            <div class="cnm-card"><div class="cnm-card-title">أيقونات التفاعل مع التعليق</div><p class="cnm-hint">أيقونات برمجية من مجلد ردود الفعل الأصلي في الشات: إعجاب، عدم إعجاب، حب، وضحك. تفتح الخيارات أسفل زر التفاعل كقائمة عائمة لا تزيد ارتفاع التعليق ولا تحرك سهم الرد.</p>
                <div class="cnm-preview" style="display:flex;gap:12px;align-items:center;justify-content:flex-start;flex-wrap:wrap">
                    <?php foreach(array(1=>'إعجاب',2=>'عدم إعجاب',3=>'حب',4=>'ضحك') as $type=>$label){ ?><div style="display:flex;align-items:center;gap:5px;font-size:12px"><img src="<?php echo cnmReactionIconPath($type); ?>" width="20" height="20" alt=""><span><?php echo $label; ?></span></div><?php } ?>
                </div>
                <p class="cnm-hint">بعد اختيار التفاعل تتبدل أيقونة زر العضو إلى الأيقونة التي اختارها ويظهر الإجمالي بجانبها، مع تحديث أعداد الخيارات داخل القائمة.</p>
            </div>
        </section>

        <section class="cnm-pane" id="cnm-pane-editpin">
            <div class="cnm-card"><div class="cnm-card-title">تعديل الأخبار</div><p class="cnm-hint">تعديل الخبر متاح للرتب التي حددتها في صلاحيات تعديل الأخبار (يبدأ الاختيار من Admin رتبة 80). التعديل يغيّر النص أو المرفق فقط، ولا يغيّر التعليقات أو الردود أو الإعجابات.</p></div>
            <div class="cnm-card"><div class="cnm-card-title">تثبيت وإلغاء تثبيت الأخبار</div><p class="cnm-hint">الرتب المختارة في صلاحية التثبيت فقط ترى خيار التثبيت. الأخبار المثبتة تظل أعلى القائمة عند وصول أخبار جديدة، وتحافظ على ترتيبها بحسب وقت التثبيت. تُطوى محتويات الخبر المثبت افتراضيًا، ويعاد طيها عند مغادرة صفحة الأخبار.</p></div>
        </section>

        <section class="cnm-pane" id="cnm-pane-appearance">
            <div class="cnm-card"><div class="cnm-card-title">تنسيق الردود داخل بطاقة التعليق</div><p class="cnm-hint">تغييرات صغيرة لتوضيح الرد دون تكبير البطاقة: شريط رفيع، صورة أصغر، واسم أصغر قليلًا. يمكن تعديل القيم ضمن حدود آمنة.</p>
                <div class="cnm-form-grid">
                    <div class="cnm-field"><label>لون الشريط البنفسجي</label><input type="color" id="cnm_reply_accent" value="<?php echo htmlspecialchars($settings['reply_accent'],ENT_QUOTES,'UTF-8'); ?>"></div>
                    <div class="cnm-field"><label>حجم صورة صاحب الرد (px)</label><input type="number" id="cnm_reply_avatar_size" min="18" max="28" value="<?php echo (int)$settings['reply_avatar_size']; ?>"></div>
                    <div class="cnm-field"><label>حجم اسم صاحب الرد (px)</label><input type="number" id="cnm_reply_name_size" min="10" max="13" value="<?php echo (int)$settings['reply_name_size']; ?>"></div>
                    <div class="cnm-field"><label>حجم نص الرد (px)</label><input type="number" id="cnm_reply_text_size" min="11" max="14" value="<?php echo (int)$settings['reply_text_size']; ?>"></div>
                </div>
                <div class="cnm-preview"><b>معاينة تقريبية</b><div class="cnm-preview-reply" style="border-color:<?php echo htmlspecialchars($settings['reply_accent'],ENT_QUOTES,'UTF-8'); ?>"><span style="display:inline-block;width:<?php echo (int)$settings['reply_avatar_size']; ?>px;height:<?php echo (int)$settings['reply_avatar_size']; ?>px;border-radius:50%;background:rgba(128,85,191,.2);vertical-align:middle"></span> <b style="font-size:<?php echo (int)$settings['reply_name_size']; ?>px">اسم العضو الذي رد</b><div style="font-size:<?php echo (int)$settings['reply_text_size']; ?>px;margin-top:4px">هذا شكل الرد المختصر داخل بطاقة التعليق.</div></div></div>
                <button type="button" class="reg_button theme_btn cnm-save" onclick="cnmSaveReplyStyle()"><i class="fa fa-save"></i> حفظ مظهر الردود</button>
            </div>
        </section>

        <section class="cnm-pane" id="cnm-pane-topic">
            <div class="cnm-card"><div class="cnm-card-title">الموضوع المثبت لكل غرفة</div><p class="cnm-hint">تم الإبقاء على محرر الموضوع المنسق من الإصدار السابق، ويُحفظ النص كشرائح آمنة بدل قبول HTML أو JavaScript حر.</p>
                <div class="cnm-field"><label>الغرفة</label><select id="cnm_topic_room" onchange="cnmLoadTopic(this.value)"><?php foreach($rooms as $room){ ?><option value="<?php echo (int)$room['room_id']; ?>" <?php echo selCurrent($selectedRoom,$room['room_id']); ?>><?php echo htmlspecialchars((string)$room['room_name'],ENT_QUOTES,'UTF-8'); ?></option><?php } ?></select></div>
                <div class="cnm-editor-toolbar"><button type="button" onclick="document.execCommand('bold',false,null)"><b>B</b></button><button type="button" onclick="document.execCommand('italic',false,null)"><i>I</i></button><button type="button" onclick="document.execCommand('underline',false,null)"><u>U</u></button><label class="cnm-color-field">لون العبارة <input type="color" id="cnm_text_color" value="#FFFFFF" onchange="cnmWrapSelection('color',this.value)"></label><label class="cnm-color-field">الوضوح <input type="range" id="cnm_text_opacity" min="20" max="100" value="100" oninput="$('#cnm_text_opacity_value').text(this.value+'%')" onchange="cnmWrapSelection('opacity',this.value)"><b id="cnm_text_opacity_value">100%</b></label><button type="button" onclick="cnmClearSelectionStyle()">مسح تنسيق</button></div>
                <div id="cnm_topic_editor" contenteditable="true" spellcheck="false"></div>
                <div class="cnm-form-grid tmargin15">
                    <div class="cnm-field"><label>عرض المربع %</label><input type="range" id="cnm_topic_width" min="45" max="100" value="<?php echo (int)$settings['topic_width']; ?>"></div>
                    <div class="cnm-field"><label>محاذاة المربع</label><select id="cnm_topic_align"><option value="right" <?php echo selCurrent($settings['topic_align'],'right'); ?>>يمين</option><option value="center" <?php echo selCurrent($settings['topic_align'],'center'); ?>>وسط</option><option value="left" <?php echo selCurrent($settings['topic_align'],'left'); ?>>يسار</option></select></div>
                    <div class="cnm-field"><label>محاذاة النص</label><select id="cnm_topic_text_align"><option value="right" <?php echo selCurrent($settings['topic_text_align'],'right'); ?>>يمين</option><option value="center" <?php echo selCurrent($settings['topic_text_align'],'center'); ?>>وسط</option><option value="left" <?php echo selCurrent($settings['topic_text_align'],'left'); ?>>يسار</option></select></div>
                    <div class="cnm-field"><label>حجم الخط</label><input type="range" id="cnm_topic_font_size" min="9" max="24" value="<?php echo (int)$settings['topic_font_size']; ?>"></div>
                    <div class="cnm-field"><label>استدارة الحواف</label><input type="range" id="cnm_topic_radius" min="0" max="32" value="<?php echo (int)$settings['topic_radius']; ?>"></div>
                    <div class="cnm-field"><label>حشو المربع</label><input type="range" id="cnm_topic_padding" min="3" max="24" value="<?php echo (int)$settings['topic_padding']; ?>"></div>
                    <div class="cnm-field"><label>سماكة الحافة</label><input type="range" id="cnm_topic_border_width" min="0" max="8" value="<?php echo (int)$settings['topic_border_width']; ?>"></div>
                    <div class="cnm-field"><label>أقصى ارتفاع</label><input type="range" id="cnm_topic_max_height" min="60" max="320" value="<?php echo (int)$settings['topic_max_height']; ?>"></div>
                    <div class="cnm-field"><label>وضوح الخلفية %</label><input type="range" id="cnm_topic_bg_opacity" min="5" max="100" value="<?php echo (int)$settings['topic_bg_opacity']; ?>"></div>
                    <div class="cnm-field"><label>وضوح النص %</label><input type="range" id="cnm_topic_text_opacity" min="5" max="100" value="<?php echo (int)$settings['topic_text_opacity']; ?>"></div>
                </div>
                <div class="cnm-form-grid tmargin10"><label class="cnm-color-field">لون الخلفية <input type="color" id="cnm_topic_bg" value="<?php echo htmlspecialchars($settings['topic_bg'],ENT_QUOTES,'UTF-8'); ?>"></label><label class="cnm-color-field">لون النص <input type="color" id="cnm_topic_text_color" value="<?php echo htmlspecialchars($settings['topic_text_color'],ENT_QUOTES,'UTF-8'); ?>"></label><label class="cnm-color-field">لون الحافة <input type="color" id="cnm_topic_border_color" value="<?php echo htmlspecialchars($settings['topic_border_color'],ENT_QUOTES,'UTF-8'); ?>"></label><div class="cnm-field"><label>تشغيل موضوع الغرفة</label><select id="cnm_topic_enabled"><option value="1" <?php echo selCurrent($settings['topic_enabled'],1); ?>>مفعل</option><option value="0" <?php echo selCurrent($settings['topic_enabled'],0); ?>>معطل</option></select></div></div>
                <div class="cnm-topic-preview"><b class="label">معاينة</b><div class="cnm-topic-preview-box" id="cnm_topic_preview_box">معاينة الموضوع المثبت أعلى الشات.</div></div>
                <div class="cnm-actions"><button type="button" class="reg_button theme_btn" onclick="cnmSaveTopic()">حفظ موضوع الغرفة</button><button type="button" class="reg_button default_btn" onclick="cnmClearTopic()">مسح موضوع الغرفة</button><button type="button" class="reg_button theme_btn" onclick="cnmSaveTopicStyle()">حفظ تنسيق المربع</button></div>
            </div>
        </section>
    </div>
</div>
<script data-cfasync="false">
var cnmInitialSegments=<?php echo $topicJson?:'[]'; ?>;
function cnmAdminTab(name){$('.cnm-tab').removeClass('active');$('.cnm-tab[data-tab="'+name+'"]').addClass('active');$('.cnm-pane').removeClass('active');$('#cnm-pane-'+name).addClass('active');}
function cnmAdminPost(data,done){data.token=utk;$.ajax({url:'addons/chat_news_manager/system/action.php',type:'POST',data:data,dataType:'json',cache:false}).done(function(r){if(r&&Number(r.ok)===1){callSuccess(r.message||system.saved);if(done)done(r);}else callError((r&&r.error)||system.error);}).fail(function(){callError(system.error);});}
function cnmSelectAllRanks(permission,on){$('.cnm-permission-rank[data-permission="'+permission+'"]').prop('checked',!!on);}
function cnmCollectRanks(permission){return $('.cnm-permission-rank[data-permission="'+permission+'"]:checked').map(function(){return Number(this.value);}).get();}
function cnmSavePermissions(){var data={save_permissions:1};['view','comment','reply','react','edit','pin'].forEach(function(k){data[k+'_ranks']=cnmCollectRanks(k);});cnmAdminPost(data);}
function cnmSaveReplyStyle(){cnmAdminPost({save_reply_style:1,reply_accent:$('#cnm_reply_accent').val(),reply_avatar_size:$('#cnm_reply_avatar_size').val(),reply_name_size:$('#cnm_reply_name_size').val(),reply_text_size:$('#cnm_reply_text_size').val()});}
function cnmToggleAddon(input){var enabled=input.checked?1:0;if(!enabled&&!confirm('إيقاف ميزات إدارة الأخبار؟ ستبقى صفحة التعليقات والبيانات الأصلية محفوظة.')){input.checked=true;return;}cnmAdminPost({toggle_enabled:1,enabled:enabled},function(){loadLob('addons/chat_news_manager/system/config.php');});}
function cnmEsc(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function cnmRenderSegmentsEditor(a){var h='';(a||[]).forEach(function(x){var t=cnmEsc(x.text||'').replace(/\n/g,'<br>'),st=[];if(/^#[0-9a-fA-F]{6}$/.test(x.color||''))st.push('color:'+x.color);if(Number(x.opacity)<1)st.push('opacity:'+Math.max(.2,Math.min(1,Number(x.opacity)||1)));if(x.bold)st.push('font-weight:700');if(x.italic)st.push('font-style:italic');if(x.underline)st.push('text-decoration:underline');h+=st.length?'<span style="'+st.join(';')+'">'+t+'</span>':t;});$('#cnm_topic_editor').html(h);cnmPreviewTopic();}
function cnmCollectSegments(){var root=document.getElementById('cnm_topic_editor'),out=[];function add(text,style){if(!text)return;var x={text:text,color:style.color||'',opacity:style.opacity||1,bold:style.bold?1:0,italic:style.italic?1:0,underline:style.underline?1:0};var prev=out[out.length-1];if(prev&&prev.color===x.color&&prev.opacity===x.opacity&&prev.bold===x.bold&&prev.italic===x.italic&&prev.underline===x.underline)prev.text+=text;else out.push(x);}function block(n){return n&&n.nodeType===1&&['div','p','li','blockquote'].indexOf(n.tagName.toLowerCase())!==-1;}function walk(node,style){if(node.nodeType===3){add(node.nodeValue,style);return;}if(node.nodeType!==1)return;var tag=node.tagName.toLowerCase();if(['script','style','iframe','object','img','video','audio','svg','math'].indexOf(tag)!==-1)return;if(tag==='br'){add('\n',style);return;}var n={color:style.color,opacity:style.opacity,bold:style.bold,italic:style.italic,underline:style.underline};var c=node.style&&node.style.color;if(c){var m=c.match(/\d+/g);if(m&&m.length>=3)n.color=('#'+m.slice(0,3).map(function(v){return ('0'+parseInt(v,10).toString(16)).slice(-2);}).join('')).toUpperCase();else if(/^#[0-9a-fA-F]{6}$/.test(c))n.color=c;}var op=node.style?parseFloat(node.style.opacity):NaN;if(Number.isFinite(op))n.opacity=Math.max(.2,Math.min(1,op));if(tag==='b'||tag==='strong')n.bold=1;if(tag==='i'||tag==='em')n.italic=1;if(tag==='u')n.underline=1;var a=Array.prototype.slice.call(node.childNodes);a.forEach(function(ch,i){if(i>0&&(block(ch)||block(a[i-1])))add('\n',n);walk(ch,n);});}Array.prototype.slice.call(root.childNodes).forEach(function(ch,i,a){if(i>0&&(block(ch)||block(a[i-1])))add('\n',{color:'',opacity:1,bold:0,italic:0,underline:0});walk(ch,{color:'',opacity:1,bold:0,italic:0,underline:0});});while(out.length&&out[0].text==='\n')out.shift();while(out.length&&out[out.length-1].text==='\n')out.pop();return out;}
var cnmSavedRange=null;$('#cnm_topic_editor').on('mouseup keyup touchend',function(){var s=window.getSelection();if(s&&s.rangeCount&&!s.isCollapsed)cnmSavedRange=s.getRangeAt(0).cloneRange();});
function cnmWrapSelection(kind,value){var sel=window.getSelection(),range=sel&&sel.rangeCount&&!sel.isCollapsed?sel.getRangeAt(0).cloneRange():cnmSavedRange;if(!range||!$('#cnm_topic_editor').get(0).contains(range.commonAncestorContainer))return;var span=document.createElement('span');if(kind==='color')span.style.color=value;if(kind==='opacity')span.style.opacity=Math.max(.2,Math.min(1,Number(value)/100));try{range.surroundContents(span);}catch(e){var f=range.extractContents();span.appendChild(f);range.insertNode(span);}sel.removeAllRanges();cnmSavedRange=null;cnmPreviewTopic();}
function cnmClearSelectionStyle(){var sel=window.getSelection(),range=sel&&sel.rangeCount&&!sel.isCollapsed?sel.getRangeAt(0).cloneRange():cnmSavedRange;if(!range||!$('#cnm_topic_editor').get(0).contains(range.commonAncestorContainer))return;var text=range.toString();range.deleteContents();range.insertNode(document.createTextNode(text));sel.removeAllRanges();cnmSavedRange=null;cnmPreviewTopic();}
$('#cnm_topic_editor').on('paste',function(e){e.preventDefault();var ev=e.originalEvent||e,txt=(ev.clipboardData||window.clipboardData).getData('text/plain');document.execCommand('insertText',false,txt);cnmPreviewTopic();}).on('input',cnmPreviewTopic);
function cnmRgba(hex,opacity){var h=/^#[0-9a-fA-F]{6}$/.test(hex)?hex:'#171321',n=parseInt(h.slice(1),16);return 'rgba('+((n>>16)&255)+','+((n>>8)&255)+','+(n&255)+','+(Math.max(5,Math.min(100,Number(opacity)||88))/100)+')';}
function cnmPreviewTopic(){var b=$('#cnm_topic_preview_box');if(!b.length)return;b.css({width:$('#cnm_topic_width').val()+'%',margin:$('#cnm_topic_align').val()==='right'?'0 0 0 auto':($('#cnm_topic_align').val()==='left'?'0 auto 0 0':'0 auto'),textAlign:$('#cnm_topic_text_align').val(),fontSize:$('#cnm_topic_font_size').val()+'px',borderRadius:$('#cnm_topic_radius').val()+'px',padding:$('#cnm_topic_padding').val()+'px',border:$('#cnm_topic_border_width').val()+'px solid '+$('#cnm_topic_border_color').val(),backgroundColor:cnmRgba($('#cnm_topic_bg').val(),$('#cnm_topic_bg_opacity').val()),color:$('#cnm_topic_text_color').val(),maxHeight:$('#cnm_topic_max_height').val()+'px'});var html='';cnmCollectSegments().forEach(function(x){var t=cnmEsc(x.text).replace(/\n/g,'<br>'),st=[];if(/^#[0-9a-fA-F]{6}$/.test(x.color||''))st.push('color:'+x.color);if(Number(x.opacity)<1)st.push('opacity:'+Math.max(.2,Math.min(1,Number(x.opacity)||1)));if(x.bold)st.push('font-weight:700');if(x.italic)st.push('font-style:italic');if(x.underline)st.push('text-decoration:underline');html+=st.length?'<span style="'+st.join(';')+'">'+t+'</span>':t;});b.html(html||'معاينة الموضوع المثبت أعلى الشات');}
function cnmTopicRequest(data,done){data.token=utk;$.ajax({url:'addons/chat_news_manager/system/action.php',type:'POST',data:data,dataType:'json'}).done(function(r){if(r&&Number(r.ok)===1){callSuccess(r.message||system.saved);if(done)done(r);}else callError((r&&r.error)||system.error);}).fail(function(){callError(system.error);});}
function cnmLoadTopic(room){cnmTopicRequest({get_topic:1,room_id:room},function(r){cnmRenderSegmentsEditor(r.segments||[]);});}
function cnmSaveTopic(){cnmTopicRequest({save_topic:1,room_id:$('#cnm_topic_room').val(),segments:JSON.stringify(cnmCollectSegments())});}
function cnmClearTopic(){if(!confirm('مسح موضوع هذه الغرفة؟'))return;$('#cnm_topic_editor').empty();cnmSaveTopic();}
function cnmSaveTopicStyle(){cnmAdminPost({save_topic_style:1,topic_enabled:$('#cnm_topic_enabled').val(),topic_width:$('#cnm_topic_width').val(),topic_align:$('#cnm_topic_align').val(),topic_text_align:$('#cnm_topic_text_align').val(),topic_bg:$('#cnm_topic_bg').val(),topic_bg_opacity:$('#cnm_topic_bg_opacity').val(),topic_text_color:$('#cnm_topic_text_color').val(),topic_text_opacity:$('#cnm_topic_text_opacity').val(),topic_border_color:$('#cnm_topic_border_color').val(),topic_border_width:$('#cnm_topic_border_width').val(),topic_radius:$('#cnm_topic_radius').val(),topic_padding:$('#cnm_topic_padding').val(),topic_font_size:$('#cnm_topic_font_size').val(),topic_max_height:$('#cnm_topic_max_height').val()});}
$('#cnm_topic_editor').on('input',cnmPreviewTopic);cnmRenderSegmentsEditor(cnmInitialSegments);cnmPreviewTopic();
</script>
