<?php
require '../../../system/config_admin.php';
require_once __DIR__ . '/addons_function.php';
if (!canManageAddons()) { die('غير مصرح'); }
$s = rt_settings();
$awards = rt_prizes();
$roles = array(
    'king' => 'ملك / ملكة العرش',
    'minister' => 'الوزير المالي',
    'prince' => 'الأمير الملكي'
);
$rankChoices = array();
foreach (rt_valid_chat_ranks() as $rankId) {
    $rankChoices[(int)$rankId] = function_exists('rankTitle') ? rankTitle((int)$rankId) : ('رتبة ' . (int)$rankId);
}
$participateRanks = rt_parse_rank_ids(isset($s['participate_ranks']) ? $s['participate_ranks'] : '1,50,70,80,90,100');
$viewRanks = rt_parse_rank_ids(isset($s['view_ranks']) ? $s['view_ranks'] : '1,50,70,80,90,100');
$styles = array(
    1 => 'هيبة العرش الذهبي', 2 => 'إمبراطورية الظلال', 3 => 'الزمرد الملكي',
    4 => 'ياقوت النار', 5 => 'الفضة النبيلة', 6 => 'الليل الكوني',
    7 => 'الرخام الإمبراطوري', 8 => 'الذهب الأسود', 9 => 'الشفق الملكي', 10 => 'التاج الأسطوري',
    11 => 'العقيق الأسود الملكي', 12 => 'قصر اللؤلؤ', 13 => 'أجنحة العنقاء',
    14 => 'عرش الجليد الإمبراطوري', 15 => 'سلالة الياقوت الأزرق', 16 => 'محكمة الأماثيست',
    17 => 'حدائق الزمرد', 18 => 'المخمل القرمزي', 19 => 'التاج الشمسي', 20 => 'المجرة الإمبراطورية'
);
?>
<link rel="stylesheet" href="addons/royal_throne/files/royal_throne.css?v=1.3.0" />
<div class="rt-admin" dir="rtl">
    <div class="rt-admin-head">
        <div class="rt-admin-emblem">♛</div>
        <div><h2>إدارة العرش الملكي</h2><p>تحكم كامل بالمنافسة والتتويج والخزينة والهوية البصرية</p></div>
        <span class="rt-admin-version">الإصدار 1.3.0</span>
    </div>
    <nav class="rt-admin-tabs" aria-label="أقسام إدارة العرش">
        <button type="button" class="rt-admin-tab is-active" data-rt-tab="contest">المنافسة والرتب</button>
        <button type="button" class="rt-admin-tab" data-rt-tab="access">الصلاحيات</button>
        <button type="button" class="rt-admin-tab" data-rt-tab="economy">الخزينة</button>
        <button type="button" class="rt-admin-tab" data-rt-tab="appearance">الظهور والتصميم</button>
        <button type="button" class="rt-admin-tab" data-rt-tab="entry">رسائل الدخول</button>
        <button type="button" class="rt-admin-tab" data-rt-tab="storm">تأثير الدخول</button>
        <button type="button" class="rt-admin-tab" data-rt-tab="assets">الأيقونات والإطارات</button>
        <button type="button" class="rt-admin-tab" data-rt-tab="awards">الجوائز</button>
        <button type="button" class="rt-admin-tab" data-rt-tab="appointment">التعيين الملكي</button>
        <button type="button" class="rt-admin-tab" data-rt-tab="logs">السجل</button>
    </nav>
    <form id="rtAdminForm" class="rt-admin-form">
        <section class="rt-admin-section" data-rt-panel="contest">
            <h3>إعدادات المنافسة والتتويج</h3>
            <div class="rt-admin-grid">
                <label>مدة المسابقة بالأيام<input type="number" name="contest_days" min="1" max="30" value="<?php echo (int)$s['contest_days']; ?>"></label>
                <label>مدة ملك / ملكة العرش<input type="number" name="king_days" min="1" max="365" value="<?php echo (int)$s['king_days']; ?>"></label>
                <label>مدة الوزير المالي<input type="number" name="minister_days" min="1" max="365" value="<?php echo (int)$s['minister_days']; ?>"></label>
                <label>مدة الأمير الملكي<input type="number" name="prince_days" min="1" max="365" value="<?php echo (int)$s['prince_days']; ?>"></label>
                <label>قوة ملك / ملكة العرش (1–100)<input type="number" name="king_power" min="1" max="100" value="<?php echo (int)$s['king_power']; ?>"></label>
                <label>قوة الوزير المالي (1–100)<input type="number" name="minister_power" min="1" max="100" value="<?php echo (int)$s['minister_power']; ?>"></label>
                <label>قوة الأمير الملكي (1–100)<input type="number" name="prince_power" min="1" max="100" value="<?php echo (int)$s['prince_power']; ?>"></label>
            </div>
            <p class="rt-admin-note">قوة العرش قيمة عرض وترتيب خاصة بالإضافة؛ لا تغيّر رتبة العضو الإدارية أو صلاحيات الإشراف الأصلية في كودي تشات. تتزامن القائمة تلقائياً مع الرتب الموجودة في الشات، وتُستثنى رتب النظام المحجوزة.</p>
        <div class="rt-section-save"><button type="button" class="rt-btn rt-admin-save" data-save-section="contest">حفظ إعدادات المنافسة</button><span class="rt-section-status" aria-live="polite"></span></div></section>

        <section class="rt-admin-section" data-rt-panel="access">
            <h3>صلاحيات الوصول إلى العرش</h3>
            <p class="rt-admin-note">هذه القوائم مستقلة: الأولى تحدد من تُحسب رسائله وتحويلاته في المنافسة، والثانية تحدد من يستطيع فتح صفحة العرش. اترك كل الرتب غير محددة لتعطيل المشاركة أو مشاهدة الصفحة للفئات العادية. لا تغيّر هذه الإعدادات رتبة الشات أو صلاحيات الإشراف.</p>
            <div class="rt-access-columns">
                <div class="rt-access-box">
                    <h4>الرتب المسموح لها بالمشاركة في المنافسة</h4>
                    <div class="rt-rank-checks">
                    <?php foreach ($rankChoices as $rankId=>$rankTitle) { ?>
                        <label><input type="checkbox" name="participate_ranks[]" value="<?php echo (int)$rankId; ?>" <?php echo in_array((int)$rankId, $participateRanks, true) ? 'checked' : ''; ?>><span><?php echo htmlspecialchars($rankTitle, ENT_QUOTES, 'UTF-8'); ?></span><small><?php echo (int)$rankId; ?></small></label>
                    <?php } ?>
                    </div>
                </div>
                <div class="rt-access-box">
                    <h4>الرتب المسموح لها بمشاهدة صفحة العرش</h4>
                    <div class="rt-rank-checks">
                    <?php foreach ($rankChoices as $rankId=>$rankTitle) { ?>
                        <label><input type="checkbox" name="view_ranks[]" value="<?php echo (int)$rankId; ?>" <?php echo in_array((int)$rankId, $viewRanks, true) ? 'checked' : ''; ?>><span><?php echo htmlspecialchars($rankTitle, ENT_QUOTES, 'UTF-8'); ?></span><small><?php echo (int)$rankId; ?></small></label>
                    <?php } ?>
                    </div>
                </div>
            </div>
            <p class="rt-admin-note">حاملو إحدى رتب العرش الثلاث وإدارة الإضافات يستطيعون فتح الصفحة لإدارة مهام العرش، حتى لو لم تكن رتبة الشات الخاصة بهم ضمن قائمة المشاهدة. لا يحصل أي منهم على صلاحيات إشراف الشات بسبب التتويج.</p>
        <div class="rt-section-save"><button type="button" class="rt-btn rt-admin-save" data-save-section="access">حفظ الصلاحيات</button><span class="rt-section-status" aria-live="polite"></span></div></section>

        <section class="rt-admin-section" data-rt-panel="economy">
            <h3>اقتصاد خزينة العرش</h3>
            <div class="rt-admin-grid">
                <label>ذهب الخزينة<input type="number" name="vault_gold" min="0" value="<?php echo (int)$s['vault_gold']; ?>"></label>
                <label>ياقوت الخزينة<input type="number" name="vault_ruby" min="0" value="<?php echo (int)$s['vault_ruby']; ?>"></label>
                <label>مستوى الخزينة<input type="number" name="vault_level" min="0" value="<?php echo (int)$s['vault_level']; ?>"></label>
                <label>زيادة الذهب كل ساعة<input type="number" name="hour_gold" min="0" value="<?php echo (int)$s['hour_gold']; ?>"></label>
                <label>زيادة الياقوت كل ساعة<input type="number" name="hour_ruby" min="0" value="<?php echo (int)$s['hour_ruby']; ?>"></label>
                <label>زيادة المستوى كل ساعة<input type="number" name="hour_level" min="0" value="<?php echo (int)$s['hour_level']; ?>"></label>
            </div>
            <p class="rt-admin-note">القيم هنا قابلة للتعديل وليست أرقاماً مفروضة. تتم إضافة الزيادة تلقائياً بحسب عدد الساعات المنقضية عند تحديث الإضافة.</p>
        <div class="rt-section-save"><button type="button" class="rt-btn rt-admin-save" data-save-section="economy">حفظ إعدادات الخزينة</button><span class="rt-section-status" aria-live="polite"></span></div></section>

        <section class="rt-admin-section" data-rt-panel="appearance">
            <h3>الظهور والتصميم</h3>
            <div class="rt-admin-grid">
                <label class="rt-check-label"><input type="checkbox" name="enabled" value="1" <?php echo !empty($s['enabled']) ? 'checked' : ''; ?>> تفعيل نظام العرش بالكامل</label>
                <label class="rt-check-label"><input type="checkbox" name="sidebar_enabled" value="1" <?php echo !empty($s['sidebar_enabled']) ? 'checked' : ''; ?>> إظهار العرش في القائمة الجانبية</label>
                <label>موضع العرش في القائمة
                    <select name="sidebar_position">
                        <?php foreach (array('after_room'=>'بعد قائمة الغرف','after_wall'=>'بعد الحائط','after_news'=>'بعد الأخبار','after_leaderboard'=>'بعد المتصدرين','last'=>'آخر القائمة') as $v=>$t) { echo '<option value="'.$v.'" '.($s['sidebar_position']===$v?'selected':'').'>'.$t.'</option>'; } ?>
                    </select>
                </label>
                <label>استايل صفحة العرش
                    <select name="page_style"><option value="0" <?php echo (int)$s['page_style']===0?'selected':''; ?>>0 — التصميم العادي</option><?php foreach ($styles as $v=>$t) echo '<option value="'.$v.'" '.((int)$s['page_style']===$v?'selected':'').'>'.$v.' — '.$t.'</option>'; ?></select>
                </label>
                <label>تصميم بطاقات التتويج
                    <select name="card_style"><option value="0" <?php echo (int)$s['card_style']===0?'selected':''; ?>>0 — البطاقات العادية</option><?php foreach ($styles as $v=>$t) echo '<option value="'.$v.'" '.((int)$s['card_style']===$v?'selected':'').'>'.$v.' — '.$t.'</option>'; ?></select>
                </label>
            </div>
            <div class="rt-style-preview"><span>معاينة الأنماط العشرين</span><?php for ($styleNo = 1; $styleNo <= 20; $styleNo++) { ?><div class="rt-style-swatch" data-style="<?php echo $styleNo; ?>" title="<?php echo htmlspecialchars($styles[$styleNo], ENT_QUOTES, 'UTF-8'); ?>"></div><?php } ?></div>
        <div class="rt-section-save"><button type="button" class="rt-btn rt-admin-save" data-save-section="appearance">حفظ الظهور والتصميم</button><span class="rt-section-status" aria-live="polite"></span></div></section>

        <section class="rt-admin-section" data-rt-panel="entry">
            <h3>نصوص دخول أصحاب الرتب</h3>
            <div class="rt-admin-grid">
                <label class="rt-wide">دخول ملك / ملكة العرش<textarea name="king_entry_text" maxlength="240"><?php echo htmlspecialchars($s['king_entry_text'], ENT_QUOTES, 'UTF-8'); ?></textarea></label>
                <label class="rt-wide">دخول الوزير المالي<textarea name="minister_entry_text" maxlength="240"><?php echo htmlspecialchars($s['minister_entry_text'], ENT_QUOTES, 'UTF-8'); ?></textarea></label>
                <label class="rt-wide">دخول الأمير الملكي<textarea name="prince_entry_text" maxlength="240"><?php echo htmlspecialchars($s['prince_entry_text'], ENT_QUOTES, 'UTF-8'); ?></textarea></label>
            </div>
        <div class="rt-section-save"><button type="button" class="rt-btn rt-admin-save" data-save-section="entry">حفظ رسائل الدخول</button><span class="rt-section-status" aria-live="polite"></span></div></section>

        <section class="rt-admin-section" data-rt-panel="storm">
            <h3>إعصار الدخول الناري والذهبي</h3>
            <div class="rt-admin-grid">
                <label class="rt-check-label"><input type="checkbox" name="storm_enabled" value="1" <?php echo !empty($s['storm_enabled']) ? 'checked' : ''; ?>> تفعيل التأثير لملك / ملكة العرش</label>
                <label>تكرار التأثير
                    <select name="storm_mode">
                        <option value="always" <?php echo $s['storm_mode']==='always'?'selected':''; ?>>مع كل انتقال إلى غرفة</option>
                        <option value="hourly" <?php echo $s['storm_mode']==='hourly'?'selected':''; ?>>بعد فترة زمنية</option>
                        <option value="every_n" <?php echo $s['storm_mode']==='every_n'?'selected':''; ?>>بعد عدد من الانتقالات</option>
                        <option value="once_room" <?php echo $s['storm_mode']==='once_room'?'selected':''; ?>>مرة واحدة لكل غرفة</option>
                    </select>
                </label>
                <label>الفترة بالدقائق<input type="number" name="storm_interval" min="1" max="1440" value="<?php echo (int)$s['storm_interval']; ?>"></label>
                <label>كل كم انتقال<input type="number" name="storm_every" min="2" max="100" value="<?php echo (int)$s['storm_every']; ?>"></label>
            </div>
        <div class="rt-section-save"><button type="button" class="rt-btn rt-admin-save" data-save-section="storm">حفظ تأثير الدخول</button><span class="rt-section-status" aria-live="polite"></span></div></section>

        <section class="rt-admin-section" data-rt-panel="assets">
            <h3>أيقونات وإطارات الرتب</h3>
            <div class="rt-upload-grid">
                <?php foreach ($roles as $role=>$title) { ?>
                <div class="rt-upload-card">
                    <h4><?php echo $title; ?></h4>
                    <label>أيقونة الرتبة<input type="file" class="rt-upload-input" data-role="<?php echo $role; ?>" data-kind="icon" accept="image/png,image/jpeg,image/webp"></label>
                    <label>إطار الصورة<input type="file" class="rt-upload-input" data-role="<?php echo $role; ?>" data-kind="frame" accept="image/png,image/jpeg,image/webp"></label>
                    <small>PNG / JPG / WebP — حتى 4MB لكل صورة</small>
                </div>
                <?php } ?>
            </div>
        </section>

        <section class="rt-admin-section" data-rt-panel="awards">
            <h3>جوائز المراكز من الرابع إلى الخامس عشر</h3>
            <div class="rt-award-table-wrap"><table class="rt-award-table"><thead><tr><th>المركز</th><th>نوع الجائزة</th><th>الكمية</th><th>تفعيل</th></tr></thead><tbody>
            <?php for ($n=4; $n<=15; $n++) { $a=isset($awards[$n])?$awards[$n]:array('reward_type'=>'none','reward_amount'=>0,'enabled'=>0); ?>
            <tr><td><?php echo $n; ?></td><td><select name="award_type[<?php echo $n; ?>]"><option value="none" <?php echo $a['reward_type']==='none'?'selected':''; ?>>بدون</option><option value="gold" <?php echo $a['reward_type']==='gold'?'selected':''; ?>>ذهب</option><option value="ruby" <?php echo $a['reward_type']==='ruby'?'selected':''; ?>>ياقوت</option><option value="level" <?php echo $a['reward_type']==='level'?'selected':''; ?>>مستوى</option></select></td><td><input type="number" name="award_amount[<?php echo $n; ?>]" min="0" value="<?php echo (int)$a['reward_amount']; ?>"></td><td><input type="checkbox" name="award_enabled[<?php echo $n; ?>]" value="1" <?php echo !empty($a['enabled'])?'checked':''; ?>></td></tr>
            <?php } ?>
            </tbody></table></div>
        <div class="rt-section-save"><button type="button" class="rt-btn rt-admin-save" data-save-section="awards">حفظ الجوائز</button><span class="rt-section-status" aria-live="polite"></span></div></section>
    </form>
    <section class="rt-admin-section rt-admin-appointment" data-rt-panel="appointment" hidden>
        <h3>رفع ملك / ملكة العرش أو تعيين أحد المناصب</h3>
        <p class="rt-admin-note">اكتب البريد الإلكتروني المسجل للعضو، ثم اختر نوع المنصب والمدة. القيمة 0 تعني أن التتويج لا ينتهي تلقائياً. لا تتغير رتبة الشات الإدارية أو صلاحيات الحساب الأصلية.</p>
        <form id="rtAdminAppointment" class="rt-appoint-form">
            <label>البريد الإلكتروني للعضو<input type="email" name="member_email" maxlength="80" autocomplete="off" spellcheck="false" required placeholder="البريد الإلكتروني المسجل في الشات"></label>
            <div class="rt-appoint-fields">
                <label>نوع الرتبة<select name="role" required><option value="king">ملك / ملكة العرش</option><option value="minister">الوزير المالي</option><option value="prince">الأمير الملكي</option></select></label>
                <label>مدة التتويج بالأيام<input type="number" name="days" min="0" max="3650" value="7" required><small>0 = دون تاريخ انتهاء</small></label>
                <button type="submit" class="rt-btn rt-admin-save">حفظ التتويج</button>
            </div>
            <p id="rtAdminAppointmentStatus" role="status" class="rt-section-status"></p>
        </form>
        <div class="rt-admin-actions"><button type="button" id="rtStartContest" class="rt-btn rt-admin-save">بدء منافسة العرش الآن</button><span id="rtAdminStatus" role="status"></span></div>
    </section>
    <section class="rt-admin-section rt-admin-log-section" data-rt-panel="logs" hidden>
        <div class="rt-log-head"><div><h3>سجل عمليات إدارة العرش</h3><p>تُسجل التعديلات وبدء المسابقات ونتائج التتويج والجوائز والهدايا ورفع الصور وتجدد الخزينة وانتهاء المدد، ويمكنك استعراض السجلات الأقدم على دفعات.</p></div><div class="rt-log-actions"><button type="button" id="rtReloadLogs" class="rt-btn rt-btn-dark">تحديث السجل</button><button type="button" id="rtClearLogs" class="rt-btn rt-btn-danger">حذف جميع السجلات</button></div></div>
        <div class="rt-admin-log-wrap"><table class="rt-admin-log-table"><thead><tr><th>التاريخ</th><th>المنفذ</th><th>نوع العملية</th><th>التفاصيل</th></tr></thead><tbody id="rtAdminLogsBody"><tr><td colspan="4">جارٍ تحميل السجلات...</td></tr></tbody></table></div>
        <div class="rt-log-more-wrap"><button type="button" id="rtMoreLogs" class="rt-btn rt-btn-dark" disabled>تحميل سجلات أقدم</button></div>
        <p id="rtLogsStatus" role="status" class="rt-log-status"></p>
    </section>
</div>
<script>
(function(){
    var form = document.getElementById('rtAdminForm');
    var status = document.getElementById('rtAdminStatus');
    var logStatus = document.getElementById('rtLogsStatus');
    var logBody = document.getElementById('rtAdminLogsBody');
    var moreLogsButton = document.getElementById('rtMoreLogs');
    var logOffset = 0, logLoading = false, logHasMore = true;
    var api = 'addons/royal_throne/system/api.php';
    var token = <?php echo json_encode(setToken()); ?>;
    function esc(v){return String(v == null ? '' : v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
    function say(t, good){ status.textContent=t; status.className=good?'rt-good':'rt-bad'; }
    function logSay(t, good){ logStatus.textContent=t; logStatus.className=good?'rt-good':'rt-bad'; }
    function post(data){ if(!data.get('rt_action')) data.append('rt_action','save'); data.append('token', token); return fetch(api,{method:'POST',body:data,credentials:'same-origin'}).then(function(r){return r.json();}); }
    var logsLoaded = false;
    function activateTab(name){
        document.querySelectorAll('[data-rt-panel]').forEach(function(panel){panel.hidden = panel.getAttribute('data-rt-panel') !== name;});
        document.querySelectorAll('[data-rt-tab]').forEach(function(tab){tab.classList.toggle('is-active', tab.getAttribute('data-rt-tab') === name);});
        if(name === 'logs' && !logsLoaded){ logsLoaded = true; loadLogs(true); }
    }
    document.querySelectorAll('[data-rt-tab]').forEach(function(tab){tab.addEventListener('click',function(){activateTab(tab.getAttribute('data-rt-tab'));});});
    activateTab('contest');
    function logDetails(raw){
        if(!raw) return '';
        try {
            var d=JSON.parse(raw), labels={contest_id:'المسابقة',days:'الأيام',hours:'الساعات',previous_role:'المنصب السابق',replaced_user_id:'معرّف صاحب المنصب السابق',replaced_user_name:'صاحب المنصب السابق',source:'مصدر العملية',gold:'ذهب',ruby:'ياقوت',level:'مستوى',amount:'الكمية',resource:'المورد',recipient_id:'معرّف المستفيد',user_id:'معرّف العضو',role:'الرتبة',kind:'النوع',path:'الملف',participants:'عدد المشاركين',winner_ids:'معرّفات الفائزين',results:'نتائج المراكز',position_no:'المركز',user_name:'العضو',points:'النقاط',reward_type:'نوع المكافأة',reward_amount:'قيمة المكافأة',participate_ranks:'رتب المشاركة',view_ranks:'رتب المشاهدة',role_days:'مدة الرتب',role_display_power:'قوة العرض',vault:'الخزينة',hourly:'التجدد بالساعة',sidebar:'القائمة الجانبية',styles:'التصاميم',storm:'تأثير الدخول',entry_text:'نصوص الدخول',prizes:'الجوائز',enabled:'التفعيل',king:'ملك العرش',minister:'الوزير المالي',prince:'الأمير الملكي',page:'الصفحة',cards:'البطاقات',position:'الموضع',every_n:'عدد الانتقالات',interval_minutes:'الفترة بالدقائق',ends_at:'موعد الانتهاء'};
            var rankTitles={'0':'زائر','1':'عضو','50':'VIP','70':'مراقب','80':'مدير','90':'مدير عام','100':'مالك الشات'};
            var roleTitles={king:'ملك / ملكة العرش',minister:'الوزير المالي',prince:'الأمير الملكي'};
            var valueTitles={gold:'ذهب',ruby:'ياقوت',level:'مستوى',icon:'أيقونة',frame:'إطار صورة',always:'مع كل دخول',hourly:'كل فترة',every_n:'بعد عدد من الدخولات',once_room:'مرة لكل غرفة',after_room:'بعد الغرف',after_wall:'بعد الحائط',after_news:'بعد الأخبار',after_leaderboard:'بعد المتصدرين',last:'آخر القائمة',email_manual:'تعيين بالبريد الإلكتروني'};
            function detailValue(key, value){
                if(Array.isArray(value)) return value.map(function(v){if(v && typeof v==='object') return Object.keys(v).map(function(child){return (labels[child] || child)+': '+detailValue(child,v[child]);}).join(' / '); return (key==='participate_ranks' || key==='view_ranks') ? (rankTitles[String(v)] || String(v)) : String(v);}).join(' | ');
                if(value && typeof value==='object') return Object.keys(value).map(function(child){return (labels[child] || child)+': '+detailValue(child,value[child]);}).join('، ');
                if((key==='role' || key==='previous_role') && roleTitles[String(value)]) return roleTitles[String(value)];
                if(valueTitles[String(value)]) return valueTitles[String(value)];
                if(key==='enabled' || key==='storm_enabled') return Number(value) ? 'نعم' : 'لا';
                if(key==='ends_at' && Number(value)>0) return new Date(Number(value)*1000).toLocaleString();
                return String(value);
            }
            return Object.keys(d).map(function(k){return (labels[k] || k)+': '+detailValue(k,d[k]);}).join(' · ').slice(0,1800);
        } catch(e){ return String(raw).slice(0,700); }
    }
    function loadLogs(reset){
        if(logLoading) return;
        if(reset !== false){
            logOffset=0; logHasMore=true;
            logBody.innerHTML='<tr><td colspan="4">جارٍ تحميل السجلات...</td></tr>';
            logSay('',true);
        }
        if(!logHasMore) return;
        logLoading=true; moreLogsButton.disabled=true;
        var d=new FormData(); d.append('rt_action','logs'); d.append('offset',String(logOffset));
        post(d).then(function(r){
            if(!r || !r.ok) throw new Error(r && r.message ? r.message : 'تعذر تحميل السجلات.');
            var rows=r.logs || [];
            if(!rows.length){
                if(logOffset===0) logBody.innerHTML='<tr><td colspan="4">لا توجد سجلات حتى الآن.</td></tr>';
                else logSay('وصلت إلى أقدم سجل محفوظ.',true);
                logHasMore=false; moreLogsButton.disabled=true; moreLogsButton.textContent='لا توجد سجلات أقدم';
                return;
            }
            var html=rows.map(function(x){
                var date=new Date(Number(x.created_at)*1000);
                var stamp=isNaN(date.getTime())?'—':date.toLocaleString();
                var roleNames={king:'ملك / ملكة العرش',minister:'الوزير المالي',prince:'الأمير الملكي'};
                var actionNames={settings_saved:'حفظ الإعدادات',contest_start:'بدء المسابقة',contest_end:'إنهاء المسابقة والتتويج',asset_upload:'رفع صورة رتبة',gift:'إرسال هدية',vault_regen:'تجدد الخزينة',title_expired:'انتهاء التتويج',manual_appoint:'تعيين ملكي يدوي'};
                var actor=esc(x.actor_name || 'النظام') + (Number(x.actor_id)>0 ? '<small>المعرّف: '+esc(x.actor_id)+'</small>' : '') + (x.actor_role ? '<small>'+esc(roleNames[x.actor_role] || x.actor_role)+'</small>' : '');
                var details=logDetails(x.details_json);
                return '<tr><td>'+esc(stamp)+'</td><td>'+actor+'</td><td><span class="rt-log-kind">'+esc(actionNames[x.action_key] || x.action_key)+'</span></td><td>'+esc(x.action_text)+(details?'<small class="rt-log-detail">'+esc(details)+'</small>':'')+'</td></tr>';
            }).join('');
            if(logOffset===0) logBody.innerHTML=html; else logBody.insertAdjacentHTML('beforeend',html);
            logOffset += rows.length;
            logHasMore = rows.length === 100;
            moreLogsButton.disabled = !logHasMore;
            moreLogsButton.textContent = logHasMore ? 'تحميل سجلات أقدم' : 'تم عرض جميع السجلات';
            logSay('تم تحميل '+numLog(logOffset)+' سجل.',true);
        }).catch(function(e){
            if(logOffset===0) logBody.innerHTML='<tr><td colspan="4">تعذر تحميل السجلات.</td></tr>';
            logSay(e.message || 'تعذر تحميل السجلات.',false);
        }).finally(function(){logLoading=false; if(logHasMore) moreLogsButton.disabled=false;});
    }
    function numLog(v){return Number(v||0).toLocaleString('en-US');}
    document.querySelectorAll('[data-save-section]').forEach(function(button){
        button.addEventListener('click',function(){
            var panel = button.closest('[data-rt-panel]');
            if(!panel) return;
            var section = panel.getAttribute('data-rt-panel');
            var d = new FormData();
            d.append('rt_action','save_section');
            d.append('section',section);
            panel.querySelectorAll('input[name],select[name],textarea[name]').forEach(function(field){
                if(field.type === 'file' || field.disabled) return;
                if(field.type === 'checkbox' || field.type === 'radio'){
                    if(field.checked) d.append(field.name, field.value || '1');
                }
                else d.append(field.name, field.value);
            });
            var feedback = panel.querySelector('.rt-section-status');
            button.disabled = true;
            if(feedback){feedback.textContent='جارٍ الحفظ...';feedback.className='rt-section-status';}
            post(d).then(function(r){
                if(feedback){feedback.textContent=r.message || (r.ok?'تم الحفظ.':'تعذر الحفظ.');feedback.className='rt-section-status '+(r.ok?'rt-good':'rt-bad');}
                if(r.ok){ if(logsLoaded) loadLogs(true); }
            }).catch(function(){if(feedback){feedback.textContent='تعذر الاتصال بالخادم.';feedback.className='rt-section-status rt-bad';}}).finally(function(){button.disabled=false;});
        });
    });
    var appointmentForm = document.getElementById('rtAdminAppointment');
    appointmentForm.addEventListener('submit',function(e){
        e.preventDefault();
        var feedback = document.getElementById('rtAdminAppointmentStatus');
        var button = appointmentForm.querySelector('button[type="submit"]');
        var d = new FormData(appointmentForm); d.append('rt_action','manual_assign');
        button.disabled = true; feedback.textContent='جارٍ التحقق من البريد واعتماد التتويج...'; feedback.className='rt-section-status';
        post(d).then(function(r){
            feedback.textContent=r.message || (r.ok?'تم التتويج.':'تعذر التعيين.');
            feedback.className='rt-section-status '+(r.ok?'rt-good':'rt-bad');
            if(r.ok){appointmentForm.querySelector('[name="member_email"]').value='';if(logsLoaded)loadLogs(true);}
        }).catch(function(){feedback.textContent='تعذر الاتصال بالخادم.';feedback.className='rt-section-status rt-bad';}).finally(function(){button.disabled=false;});
    });
    document.getElementById('rtStartContest').addEventListener('click',function(){
        if(!window.confirm('هل تريد بدء منافسة العرش بالمدة المحددة؟')) return;
        var d=new FormData(); d.append('rt_action','start'); d.append('days',form.querySelector('[name="contest_days"]').value);
        post(d).then(function(r){say(r.message || 'تم',!!r.ok); if(r.ok && logsLoaded) loadLogs(true);}).catch(function(){say('تعذر الاتصال بالخادم.',false);});
    });
    document.getElementById('rtReloadLogs').addEventListener('click',function(){loadLogs(true);});
    moreLogsButton.addEventListener('click',function(){loadLogs(false);});
    document.getElementById('rtClearLogs').addEventListener('click',function(){
        if(!window.confirm('سيتم حذف جميع سجلات إدارة العرش نهائياً. هل تريد المتابعة؟')) return;
        var d=new FormData(); d.append('rt_action','clear_logs');
        post(d).then(function(r){logSay(r.message || 'تم',!!r.ok); if(r.ok) loadLogs(true);}).catch(function(){logSay('تعذر حذف السجلات.',false);});
    });
    Array.prototype.forEach.call(document.querySelectorAll('.rt-upload-input'),function(input){
        input.addEventListener('change',function(){
            if(!input.files || !input.files[0]) return;
            var card = input.closest('.rt-upload-card');
            var feedback = card ? card.querySelector('.rt-upload-status') : null;
            if(card && !feedback){feedback=document.createElement('small');feedback.className='rt-upload-status';card.appendChild(feedback);}
            var d=new FormData(); d.append('rt_action','upload'); d.append('role',input.dataset.role); d.append('kind',input.dataset.kind); d.append('asset_file',input.files[0]);
            if(feedback){feedback.textContent='جارٍ الرفع والحفظ...';feedback.className='rt-upload-status';}
            input.disabled=true;
            post(d).then(function(r){
                if(feedback){feedback.textContent=r.message || (r.ok?'تم الحفظ.':'تعذر الحفظ.');feedback.className='rt-upload-status '+(r.ok?'rt-good':'rt-bad');}
                if(r.ok && logsLoaded) loadLogs(true);
                if(!r.ok) input.value='';
            }).catch(function(){if(feedback){feedback.textContent='فشل الرفع أو الاتصال بالخادم.';feedback.className='rt-upload-status rt-bad';}}).finally(function(){input.disabled=false;});
        });
    });
})();
</script>
