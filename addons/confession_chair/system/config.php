<?php
$ccRoot = dirname(__DIR__, 3);
require $ccRoot . '/system/config.php';
if (!isset($chat_install) || $chat_install !== 1 || empty($data) || !validSession() || (int)$data['user_rank'] !== 100) {
    http_response_code(403);
    exit('غير مصرح بفتح إعدادات كرسي الاعتراف.');
}
define('BOOM_ADDONS', 'confession_chair');
require_once __DIR__ . '/addons_function.php';
$ccSettings = ccChairSettings();
$ccToken = setToken();
function ccAdminH($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ccAdminToggle($key, $label, $settings, $hint = '') {
    $checked = !empty($settings[$key]) ? ' checked' : '';
    echo '<label class="cc-opt"><input type="checkbox" data-cc-setting="' . ccAdminH($key) . '"' . $checked . '> <span>' . ccAdminH($label) . '</span>';
    if ($hint !== '') echo '<small>' . ccAdminH($hint) . '</small>';
    echo '</label>';
}
function ccAdminNumber($key, $label, $settings, $min, $max, $suffix = '') {
    $value = isset($settings[$key]) ? (int)$settings[$key] : 0;
    echo '<label class="cc-field"><span>' . ccAdminH($label) . '</span><input type="number" data-cc-setting="' . ccAdminH($key) . '" min="' . (int)$min . '" max="' . (int)$max . '" value="' . $value . '"><small>' . ccAdminH($suffix) . '</small></label>';
}
function ccAdminRanks($key, $label, $settings, $adminOnly = false) {
    echo '<fieldset class="cc-ranks"><legend>' . ccAdminH($label) . '</legend><div class="cc-rank-grid">';
    $selected = isset($settings[$key]) && is_array($settings[$key]) ? array_map('intval', $settings[$key]) : array();
    foreach (rankList() as $rank) {
        $rank = (int)$rank;
        if ($rank < 0 || $rank > 100 || ($adminOnly && $rank < 70)) continue;
        $checked = in_array($rank, $selected, true) ? ' checked' : '';
        echo '<label class="cc-rank"><input type="checkbox" data-cc-array="' . ccAdminH($key) . '" value="' . $rank . '"' . $checked . '><span>' . $rank . ' — ' . ccAdminH(rankTitle($rank)) . '</span></label>';
    }
    echo '</div></fieldset>';
}
?>
<style>
.cc-admin{direction:rtl;text-align:right;color:#2d2540;font-size:13px}.cc-admin *{box-sizing:border-box}.cc-admin .cc-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 12px}.cc-admin .cc-tab{border:1px solid #ddd5eb;background:#fff;border-radius:9px;padding:8px 12px;cursor:pointer;color:#493b61}.cc-admin .cc-tab.tab_selected{background:#4b208e;color:#fff;border-color:#4b208e}.cc-admin .cc-panel{display:none;background:#fff;border:1px solid #e7e1f0;border-radius:13px;padding:14px;margin-bottom:12px}.cc-admin .cc-panel:first-of-type{display:block}.cc-admin .cc-panel h3{font-size:14px;margin:0 0 12px;color:#351467}.cc-admin .cc-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:9px}.cc-admin .cc-opt{display:block;border:1px solid #e9e4f0;border-radius:9px;padding:9px;background:#fcfbfe;line-height:1.7}.cc-admin .cc-opt input{vertical-align:middle;margin-left:6px}.cc-admin .cc-opt small,.cc-admin .cc-field small{display:block;color:#82788f;font-size:11px;margin-top:3px}.cc-admin .cc-field{display:inline-flex;vertical-align:top;flex-direction:column;gap:5px;margin:4px 10px 12px 0;min-width:160px}.cc-admin .cc-field input,.cc-admin select{border:1px solid #dcd4eb;border-radius:8px;padding:8px;background:#fff;max-width:220px}.cc-admin .cc-field input[type=color]{width:68px;height:38px;padding:3px;cursor:pointer}.cc-admin .cc-ranks{border:1px solid #e9e4f0;border-radius:10px;padding:10px;margin:12px 0}.cc-admin .cc-ranks legend{padding:0 6px;font-weight:600;color:#4b208e}.cc-admin .cc-rank-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:6px}.cc-admin .cc-rank{background:#faf9fc;border-radius:7px;padding:6px}.cc-admin .cc-rank input{margin-left:5px;vertical-align:middle}.cc-admin .cc-save{background:linear-gradient(120deg,#6231b8,#451b8f);color:white;border:0;border-radius:9px;padding:9px 18px;cursor:pointer;font-weight:600}.cc-admin .cc-result{display:inline-block;margin-right:10px;color:#26734d;font-size:12px}.cc-admin .cc-note{background:#fff9e6;border:1px solid #f1dfaa;padding:9px;border-radius:9px;color:#775511;line-height:1.7;margin:10px 0}.cc-admin .cc-subtitle{color:#766b87;font-size:12px;margin:-5px 0 12px}@media(max-width:520px){.cc-admin .cc-tabs{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.cc-admin .cc-tab{font-size:11px;padding:7px 4px}.cc-admin .cc-panel{padding:10px}}
</style>
<div class="cc-admin" id="cc-chair-admin" data-token="<?php echo ccAdminH($ccToken); ?>" data-action-url="<?php echo ccAdminH(rtrim((string)$setting['domain'], '/') . '/addons/confession_chair/system/action.php'); ?>">
    <div class="cc-tabs" id="cc-chair-tabs">
        <?php $ccTabs = array('activation'=>'التفعيل والظهور','members'=>'إدارة إضافة العضو','duration'=>'مدة الجلسة','questions'=>'الأسئلة والتعليقات','replies'=>'إعدادات الردود','permissions'=>'التعديل والحذف والبلاغات','notifications'=>'الإشعارات'); $ccFirst = true; foreach ($ccTabs as $key=>$label) { ?>
            <button type="button" class="cc-tab tab_menu_item<?php echo $ccFirst ? ' tab_selected' : ''; ?>" data="cc-chair-admin" data-z="cc-panel-<?php echo ccAdminH($key); ?>"><?php echo ccAdminH($label); ?></button>
        <?php $ccFirst = false; } ?>
    </div>

    <section class="cc-panel tab_zone" id="cc-panel-activation" style="display:block">
        <h3>التبويب الأول: التفعيل والظهور</h3><p class="cc-subtitle">تتحقق صلاحيات فتح الصفحة من الخادم أيضاً.</p>
        <div class="cc-options">
            <?php ccAdminToggle('enabled','تشغيل الإضافة',$ccSettings); ?>
            <?php ccAdminToggle('show_menu','إظهار خيار كرسي الاعتراف في القائمة الجانبية',$ccSettings); ?>
            <?php ccAdminToggle('show_empty','إظهار الصفحة عند عدم وجود جلسة',$ccSettings); ?>
            <?php ccAdminToggle('internal_scroll','السماح بالتمرير داخل مساحة الصفحة',$ccSettings); ?>
        </div>
        <?php ccAdminRanks('viewer_ranks','الرتب التي تستطيع رؤية خيار القائمة',$ccSettings,false); ?>
        <?php ccAdminRanks('page_ranks','الرتب التي تستطيع فتح صفحة كرسي الاعتراف',$ccSettings,false); ?>
        <button class="cc-save" data-cc-save="activation">حفظ إعدادات التفعيل والظهور</button><span class="cc-result" aria-live="polite"></span>
    </section>

    <section class="cc-panel tab_zone" id="cc-panel-members">
        <h3>التبويب الثاني: إدارة إضافة العضو</h3>
        <div class="cc-options">
            <?php ccAdminToggle('add_button_enabled','إظهار زر إضافة العضو',$ccSettings); ?>
        </div>
        <div class="cc-note">تقتصر قوائم الرتب الإدارية في هذا التبويب على الرتب من 70 فما فوق. لا يكفي ظهور الزر؛ كل عملية بحث وإنشاء وإنهاء جلسة يعاد فحص صلاحيتها في الخادم.</div>
        <?php ccAdminRanks('add_button_ranks','الرتب التي تستطيع استخدام زر إضافة',$ccSettings,true); ?>
        <?php ccAdminRanks('create_session_ranks','الرتب التي تستطيع إنشاء جلسة جديدة',$ccSettings,true); ?>
        <h4>التحكم في إنهاء جلسة كرسي الاعتراف</h4>
        <p class="cc-subtitle">حدد الرتب الإدارية المسموح لها بإنهاء الجلسة النشطة. لا تحصل أي رتبة على الصلاحية تلقائياً، وتبدأ القائمة من رتبة 70.</p>
        <?php ccAdminRanks('end_session_ranks','الرتب المسموح لها بإنهاء جلسة الكرسي',$ccSettings,true); ?>
        <button class="cc-save" data-cc-save="members">حفظ إعدادات إدارة العضو</button><span class="cc-result" aria-live="polite"></span>
    </section>

    <section class="cc-panel tab_zone" id="cc-panel-duration">
        <h3>التبويب الثالث: مدة الجلسة والعناصر الزمنية</h3>
        <div class="cc-options">
            <?php ccAdminToggle('show_days','إظهار حقل الأيام في نافذة الإضافة',$ccSettings); ?>
            <?php ccAdminToggle('show_hours','إظهار حقل الساعات في نافذة الإضافة',$ccSettings); ?>
            <?php ccAdminToggle('show_minutes','إظهار حقل الدقائق في نافذة الإضافة',$ccSettings); ?>
        </div>
        <?php ccAdminNumber('max_days','الحد الأعلى للأيام',$ccSettings,1,CC_CHAIR_MAX_DAYS,'من يوم واحد إلى 30 يوماً. الساعات 0–23 والدقائق 0–59.'); ?>
        <div class="cc-note">العناصر المخفية لا تدخل في حساب مدة الجلسة. إذا أخفيت جميع العناصر فلن يمكن إنشاء جلسة بمدة صفر؛ يشترط الخادم مدة لا تقل عن دقيقة.</div>
        <button class="cc-save" data-cc-save="duration">حفظ إعدادات المدة</button><span class="cc-result" aria-live="polite"></span>
    </section>

    <section class="cc-panel tab_zone" id="cc-panel-questions">
        <h3>التبويب الرابع: إعدادات الأسئلة والتعليقات</h3>
        <div class="cc-options">
            <?php ccAdminToggle('question_counter','إظهار عداد الحروف',$ccSettings); ?>
            <?php ccAdminToggle('accept_questions','استقبال الأسئلة',$ccSettings); ?>
        </div>
        <?php ccAdminNumber('question_max_chars','الحد الأقصى لحروف السؤال',$ccSettings,1,2000,'من 1 إلى 2000 حرف.'); ?>
        <?php ccAdminNumber('question_limit','عدد الأسئلة المسموح بها لكل عضو',$ccSettings,0,500,'القيمة 0 تعني بلا حد.'); ?>
        <label class="cc-field"><span>طريقة احتساب الأسئلة</span><select data-cc-setting="question_count_mode"><option value="per_session"<?php echo $ccSettings['question_count_mode']==='per_session'?' selected':''; ?>>لكل جلسة</option><option value="all_sessions"<?php echo $ccSettings['question_count_mode']==='all_sessions'?' selected':''; ?>>على جميع الجلسات</option></select></label>
        <?php ccAdminRanks('question_ranks','الرتب المسموح لها بإرسال الأسئلة',$ccSettings,false); ?>
        <div class="cc-note">يتم ربط هوية السؤال بمعرف العضو الحالي من جلسة تسجيل الدخول، ولا يقبل الخادم معرف مرسل لتقمص عضو آخر.</div>
        <button class="cc-save" data-cc-save="questions">حفظ إعدادات الأسئلة</button><span class="cc-result" aria-live="polite"></span>
    </section>

    <section class="cc-panel tab_zone" id="cc-panel-replies">
        <h3>التبويب الخامس: إعدادات الردود</h3>
        <div class="cc-options"><?php ccAdminToggle('show_reply_form','إظهار نموذج الرد لصاحب الكرسي فقط',$ccSettings); ?><?php ccAdminToggle('owner_reply_limit_enabled','تفعيل حد مرات رد صاحب الكرسي على السؤال نفسه',$ccSettings); ?></div>
        <?php ccAdminNumber('reply_max_chars','الحد الأقصى لحروف الرد',$ccSettings,1,2000,'من 1 إلى 2000 حرف.'); ?>
        <?php ccAdminNumber('max_replies_per_question','الحد الإجمالي للردود أسفل السؤال',$ccSettings,0,100,'القيمة 0 تعني بلا حد إجمالي.'); ?>
        <?php ccAdminNumber('owner_reply_limit','عدد ردود صاحب الكرسي على السؤال نفسه',$ccSettings,1,10,'من 1 إلى 10، ويطبق عند تفعيل الخيار أعلاه.'); ?>
        <div class="cc-note">يظهر حقل الرد لصاحب الكرسي الحالي فقط. الحد الإجمالي للردود مستقل عن حد ردود صاحب الكرسي.</div>
        <button class="cc-save" data-cc-save="replies">حفظ إعدادات الردود</button><span class="cc-result" aria-live="polite"></span>
    </section>

    <section class="cc-panel tab_zone" id="cc-panel-permissions">
        <h3>التبويب السادس: التعديل والحذف والبلاغات</h3>
        <h4>صلاحيات صاحب المحتوى</h4>
        <div class="cc-options">
            <?php ccAdminToggle('own_question_edit','السماح لصاحب السؤال بتعديل سؤاله',$ccSettings); ?>
            <?php ccAdminToggle('own_question_delete','السماح لصاحب السؤال بحذف سؤاله',$ccSettings); ?>
            <?php ccAdminToggle('own_reply_edit','السماح لصاحب الرد بتعديل رده',$ccSettings); ?>
            <?php ccAdminToggle('own_reply_delete','السماح لصاحب الرد بحذف رده',$ccSettings); ?>
        </div>
        <h4>صلاحيات الإدارة (من رتبة 70 فما فوق)</h4>
        <div class="cc-options">
            <?php ccAdminToggle('admin_edit_show','إظهار خيار التعديل للإدارة',$ccSettings); ?>
            <?php ccAdminToggle('admin_delete_show','إظهار خيار الحذف للإدارة',$ccSettings); ?>
        </div>
        <?php ccAdminRanks('admin_edit_ranks','الرتب المسموح لها بالتعديل الإداري',$ccSettings,true); ?>
        <?php ccAdminRanks('admin_delete_ranks','الرتب المسموح لها بالحذف الإداري',$ccSettings,true); ?>
        <div class="cc-note">الإبلاغ متاح للأعضاء عن السؤال أو الرد، ويرسل إلى جدول البلاغات الأصلي boom_report بنوع داخلي مخصص لعرضه في صفحة البلاغات نفسها.</div>
        <button class="cc-save" data-cc-save="permissions">حفظ إعدادات التعديل والحذف</button><span class="cc-result" aria-live="polite"></span>
    </section>

    <section class="cc-panel tab_zone" id="cc-panel-notifications">
        <h3>التبويب السابع: الإشعارات والحماية من الإرسال المزعج</h3>
        <h4>إشعارات بداية الجلسة</h4>
        <div class="cc-options"><?php ccAdminToggle('notifications_enabled','استخدام إشعارات CodyChat الأصلية للأسئلة والردود',$ccSettings); ?><?php ccAdminToggle('start_notice_enabled','إظهار الشريط الذهبي لمدة 10 ثوانٍ عند بدء جلسة',$ccSettings); ?></div>
        <label class="cc-field"><span>محتوى إشعار بداية الجلسة</span><input type="text" data-cc-setting="start_notice_text" maxlength="160" value="<?php echo ccAdminH($ccSettings['start_notice_text']); ?>" placeholder="بدأ كرسي الاعتراف مع {member}"><small>اكتب {member} في المكان الذي تريد ظهور اسم العضو الحقيقي فيه. زر «اضغط هنا» يظهر تلقائياً.</small></label>
        <?php ccAdminNumber('start_notice_height','ارتفاع شريط إشعار البداية (بكسل)',$ccSettings,32,100,'من 32 إلى 100 بكسل. مدة العرض ثابتة 10 ثوانٍ.'); ?>
        <label class="cc-field"><span>لون خلفية شريط الإشعار</span><input type="color" data-cc-setting="start_notice_bg" value="<?php echo ccAdminH($ccSettings['start_notice_bg']); ?>"></label>
        <label class="cc-field"><span>لون نص شريط الإشعار</span><input type="color" data-cc-setting="start_notice_text_color" value="<?php echo ccAdminH($ccSettings['start_notice_text_color']); ?>"></label>
        <h4>عداد كرسي الاعتراف الذهبي</h4>
        <div class="cc-options"><?php ccAdminToggle('badge_enabled','إظهار العداد الذهبي عند وجود جلسات جديدة لم تُفتح',$ccSettings); ?></div>
        <?php ccAdminNumber('badge_size','حجم دائرة العداد (بكسل)',$ccSettings,14,44,'عرض وارتفاع الدائرة.'); ?>
        <?php ccAdminNumber('badge_font_size','حجم الرقم داخل الدائرة (بكسل)',$ccSettings,8,24,'يتم ضبط الرقم بشكل مستقل عن حجم الدائرة.'); ?>
        <label class="cc-field"><span>لون خلفية العداد</span><input type="color" data-cc-setting="badge_bg" value="<?php echo ccAdminH($ccSettings['badge_bg']); ?>"></label>
        <label class="cc-field"><span>لون الرقم داخل العداد</span><input type="color" data-cc-setting="badge_text_color" value="<?php echo ccAdminH($ccSettings['badge_text_color']); ?>"></label>
        <div class="cc-note">العداد مستقل عن الأخبار والإشعارات العامة: يعرض عدد جلسات الكرسي الجديدة التي لم تفتحها، ويختفي عند فتح صفحة كرسي الاعتراف. اسم صاحب الكرسي يؤخذ مباشرة من boom_users. الشريط يظهر تحت الشريط العلوي لمدة 10 ثوانٍ فقط.</div>
        <?php ccAdminNumber('rate_limit_window','نافذة تحديد معدل الطلبات (ثانية)',$ccSettings,10,300,'من 10 إلى 300 ثانية.'); ?>
        <?php ccAdminNumber('rate_limit_max','أقصى عدد طلبات في النافذة',$ccSettings,5,100,'من 5 إلى 100 طلب.'); ?>
        <div class="cc-note">إشعار السؤال يذهب لصاحب الكرسي، وإشعار الرد لصاحب السؤال، باستخدام boom_notification الأصلي دون إنشاء جدول إشعارات مستقل.</div>
        <button class="cc-save" data-cc-save="notifications">حفظ إعدادات الإشعارات</button><span class="cc-result" aria-live="polite"></span>
    </section>
</div>
<script>
(function(){
 'use strict';
 var root=document.getElementById('cc-chair-admin'); if(!root || root.dataset.bound==='1') return; root.dataset.bound='1';
 var token=root.getAttribute('data-token')||'';
 function encode(data){var p=new URLSearchParams(); Object.keys(data).forEach(function(k){p.append(k,data[k]);}); return p.toString();}
 function collect(tab){var panel=document.getElementById('cc-panel-'+tab);var out={}; if(!panel)return out;
  panel.querySelectorAll('[data-cc-setting]').forEach(function(el){out[el.getAttribute('data-cc-setting')]=el.type==='checkbox'?(el.checked?1:0):el.value;});
  var arrays={}; panel.querySelectorAll('[data-cc-array]').forEach(function(el){var k=el.getAttribute('data-cc-array');if(!arrays[k])arrays[k]=[];if(el.checked)arrays[k].push(el.value);});
  Object.keys(arrays).forEach(function(k){out[k]=arrays[k];}); return out;
 }
 root.addEventListener('click',function(e){var btn=e.target.closest('[data-cc-save]');if(!btn)return;var tab=btn.getAttribute('data-cc-save');var result=btn.parentNode.querySelector('.cc-result');btn.disabled=true;btn.textContent='جارٍ الحفظ…';
  fetch(root.getAttribute('data-action-url'),{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8','X-Requested-With':'XMLHttpRequest'},body:encode({token:token,action:'save_settings',payload:JSON.stringify({tab:tab,settings:collect(tab)})})})
   .then(function(r){return r.json();}).then(function(r){if(result)result.textContent=r.message|| (r.ok?'تم الحفظ':'تعذر الحفظ');if(!r.ok && result)result.style.color='#b42318';else if(result)result.style.color='#26734d';})
   .catch(function(){if(result){result.textContent='تعذر الاتصال بالخادم.';result.style.color='#b42318';}})
   .finally(function(){btn.disabled=false;btn.textContent='حفظ إعدادات '+({'activation':'التفعيل والظهور','members':'إدارة العضو','duration':'المدة','questions':'الأسئلة','replies':'الردود','permissions':'التعديل والحذف','notifications':'الإشعارات'}[tab]||'التبويب');});
 });
})();
</script>
