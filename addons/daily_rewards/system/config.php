<?php
$load_addons = 'daily_rewards';
require('../../../system/config_addons.php');
if(!canManageAddons()){
    die();
}
require_once __DIR__ . '/lib.php';
$drAdminConfig = drGetConfig();
$drDays = array('الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت');
$drTasks = $drAdminConfig['tasks'];
$drLogs = $mysqli->query("SELECT l.*, u.user_name FROM boom_dr_claim_log l LEFT JOIN boom_users u ON u.user_id = l.uid ORDER BY l.id DESC LIMIT 50");
$drTotals = array('daily' => 0, 'weekly' => 0, 'gold' => 0, 'ruby' => 0, 'levels' => 0);
$drTotalResult = $mysqli->query("SELECT claim_type, COUNT(*) AS total, COALESCE(SUM(gold_amount),0) AS gold_total, COALESCE(SUM(ruby_amount),0) AS ruby_total, COALESCE(SUM(level_amount),0) AS level_total FROM boom_dr_claim_log GROUP BY claim_type");
if($drTotalResult){
    while($drRow = $drTotalResult->fetch_assoc()){
        $drType = $drRow['claim_type'] === 'weekly' ? 'weekly' : 'daily';
        $drTotals[$drType] = (int)$drRow['total'];
        $drTotals['gold'] += (int)$drRow['gold_total'];
        $drTotals['ruby'] += (int)$drRow['ruby_total'];
        $drTotals['levels'] += (int)$drRow['level_total'];
    }
}
function drAdminH($value){ return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<?php echo elementTitle($addons['addons'], 'loadLob(\'admin/setting_addons.php\');'); ?>
<script>if(typeof boomAddCss === 'function'){boomAddCss('addons/daily_rewards/files/daily_rewards.css');}</script>
<div id="dr-admin" class="page_full">
    <style>
        #dr-admin{direction:rtl;color:#263247;font-family:Almarai,Tahoma,Arial,sans-serif}#dr-admin *{box-sizing:border-box}#dr-admin .dr-admin-head{padding:16px 18px;border-radius:13px;background:linear-gradient(115deg,#6339c7,#7352d6 55%,#3949ab);color:#fff;margin-bottom:14px;box-shadow:0 7px 20px rgba(81,55,160,.14)}#dr-admin .dr-admin-head h2{margin:0 0 5px;font-size:17px;color:#fff}#dr-admin .dr-admin-head p{margin:0;color:rgba(255,255,255,.86);font-size:11px;line-height:1.8}#dr-admin .dr-tabs{display:flex;gap:7px;flex-wrap:wrap;padding:8px;background:#fff;border:1px solid #e9edf4;border-radius:12px;margin-bottom:14px}#dr-admin .dr-tab{border:1px solid transparent;background:#f5f6fa;color:#64748b;border-radius:9px;padding:9px 13px;font-family:inherit;font-size:11px;cursor:pointer}#dr-admin .dr-tab.active{background:#f0eaff;color:#673ab7;border-color:#ded2ff;font-weight:700}#dr-admin .dr-panel{background:#fff;border:1px solid #e8edf4;border-radius:13px;padding:16px;margin-bottom:13px;box-shadow:0 5px 18px rgba(15,23,42,.035)}#dr-admin .dr-panel h3{margin:0 0 5px;font-size:13px;color:#273449}#dr-admin .dr-help{margin:0 0 13px;color:#8a96a8;font-size:10px;line-height:1.8}#dr-admin .dr-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}#dr-admin .dr-field{min-width:0}#dr-admin .dr-field label{display:block;margin-bottom:6px;color:#596579;font-size:10px;font-weight:700}#dr-admin input[type=text],#dr-admin input[type=number],#dr-admin select,#dr-admin textarea{width:100%;min-height:36px;border:1px solid #dfe5ee;border-radius:8px;background:#fff;color:#273449;padding:7px 10px;font-family:inherit;font-size:11px;outline:none}#dr-admin textarea{min-height:54px;resize:vertical;line-height:1.7}#dr-admin input:focus,#dr-admin select:focus,#dr-admin textarea:focus{border-color:#9b83e6;box-shadow:0 0 0 3px rgba(124,58,237,.08)}#dr-admin .dr-check{display:flex;align-items:center;gap:8px;min-height:37px;color:#4b5563;font-size:11px}#dr-admin .dr-check input{width:16px;height:16px;accent-color:#7048c8}#dr-admin .dr-table-wrap{overflow:auto;border:1px solid #edf0f5;border-radius:10px}#dr-admin table{width:100%;border-collapse:collapse;min-width:540px}#dr-admin th,#dr-admin td{padding:9px 10px;text-align:right;border-bottom:1px solid #edf0f5;font-size:10px;vertical-align:middle}#dr-admin th{background:#f8f9fc;color:#667085;font-weight:700}#dr-admin td{color:#344054}#dr-admin tr:last-child td{border-bottom:0}#dr-admin .dr-table-input{width:92px!important;min-width:72px!important}#dr-admin .dr-day-name{font-weight:700;color:#46536a;white-space:nowrap}#dr-admin .dr-save-row{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:14px 0}#dr-admin .dr-save{border:0;border-radius:9px;background:linear-gradient(110deg,#7543ce,#5548bd);color:#fff;padding:10px 18px;font-family:inherit;font-size:11px;font-weight:700;cursor:pointer;box-shadow:0 5px 14px rgba(93,66,183,.18)}#dr-admin .dr-save:disabled{opacity:.6;cursor:wait}#dr-admin .dr-status{font-size:10px;color:#7b8798}#dr-admin .dr-stat-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:9px;margin-bottom:13px}#dr-admin .dr-stat-box{border:1px solid #e9edf4;border-radius:11px;padding:12px;background:linear-gradient(135deg,#fff,#fafbff);min-width:0}#dr-admin .dr-stat-box small{display:block;color:#8a96a8;font-size:9px;margin-bottom:6px}#dr-admin .dr-stat-box b{display:block;color:#344054;font-size:17px;font-variant-numeric:tabular-nums}#dr-admin .dr-task-editor{padding:12px;border:1px solid #edf0f5;border-radius:11px;margin-bottom:9px;background:#fcfcfe}#dr-admin .dr-task-editor-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:9px}#dr-admin .dr-task-editor-head b{font-size:11px;color:#364152}#dr-admin .dr-tag{font-size:9px;padding:4px 7px;border-radius:20px;color:#6b4ac2;background:#f1ecff}#dr-admin .dr-log-daily{color:#047857}#dr-admin .dr-log-weekly{color:#a16207}#dr-admin .dr-note{padding:10px 12px;border:1px solid #f4dfb3;background:#fffbeb;color:#936315;border-radius:9px;font-size:10px;line-height:1.8;margin-top:12px}#dr-admin .dr-empty{padding:22px;color:#98a2b3;text-align:center;font-size:11px}#dr-admin .dr-panel[hidden]{display:none!important}@media(max-width:700px){#dr-admin .dr-grid{grid-template-columns:1fr}#dr-admin .dr-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}#dr-admin .dr-tabs{gap:5px}#dr-admin .dr-tab{padding:8px 10px}#dr-admin .dr-admin-head{padding:13px}}
    </style>
    <div class="dr-admin-head">
        <h2><i class="fa fa-gift"></i> إدارة المكافآت اليومية</h2>
        <p>التحكم في إتاحة المكافآت، الجوائز اليومية والأسبوعية، مهام الأعضاء، ومكان ظهور الخيار في القائمة الجانبية. تتم المطالبات عبر الخادم وتُضاف الجوائز إلى حقول CodyChat الأصلية.</p>
    </div>
    <div class="dr-tabs" role="tablist">
        <button type="button" class="dr-tab active" data-tab="general" onclick="drAdminTab('general')"><i class="fa fa-sliders"></i> عام</button>
        <button type="button" class="dr-tab" data-tab="rewards" onclick="drAdminTab('rewards')"><i class="fa fa-gift"></i> الجوائز</button>
        <button type="button" class="dr-tab" data-tab="tasks" onclick="drAdminTab('tasks')"><i class="fa fa-tasks"></i> المهام</button>
        <button type="button" class="dr-tab" data-tab="menu" onclick="drAdminTab('menu')"><i class="fa fa-bars"></i> القائمة الجانبية</button>
        <button type="button" class="dr-tab" data-tab="logs" onclick="drAdminTab('logs')"><i class="fa fa-history"></i> السجل والإحصاءات</button>
    </div>

    <section class="dr-panel dr-tab-panel" data-panel="general">
        <h3>الإعدادات العامة</h3>
        <p class="dr-help">إيقاف الإضافة يمنع فتح النافذة وتسجيل تقدم المهام والمطالبة بالمكافآت. لا يمكن تسجيل المكافآت لحساب زائر؛ يلزم حساب عضو محفوظ في قاعدة البيانات.</p>
        <div class="dr-grid">
            <div class="dr-field"><label>حالة نظام المكافآت</label><label class="dr-check"><input type="checkbox" id="dr-enabled" <?php echo !empty($drAdminConfig['general']['enabled']) ? 'checked' : ''; ?>> تفعيل المكافآت اليومية</label></div>
            <div class="dr-field"><label for="dr-min-rank">أقل رتبة مسموح لها باستخدام النظام</label><select id="dr-min-rank"><?php echo listRank((int)$drAdminConfig['general']['min_rank']); ?></select></div>
        </div>
        <div class="dr-note">الذهب والجواهر مرتبطان بمحفظة CodyChat الأصلية، وزيادة المستوى مرتبطة بتفعيل نظام المستويات في إعدادات الشات. عند تعطيل أحد الأنظمة لن تضف الإضافة مكافآته المعطلة.</div>
    </section>

    <section class="dr-panel dr-tab-panel" data-panel="rewards" hidden>
        <h3>جوائز أيام الأسبوع</h3>
        <p class="dr-help">ترتيب الأيام يبدأ من الأحد إلى السبت. يتم اعتماد جائزة اليوم عند استكمال المهام المفعلة والمطالبة بها، ولا ينتقل الرصيد إلا مرة واحدة لكل عضو في اليوم.</p>
        <div class="dr-table-wrap"><table>
            <thead><tr><th>اليوم</th><th>ذهب</th><th>جواهر (Ruby)</th><th>مستويات</th></tr></thead><tbody>
            <?php foreach($drDays as $i => $drDay): $drReward = isset($drAdminConfig['rewards']['days'][$i]) ? $drAdminConfig['rewards']['days'][$i] : array('gold'=>0,'ruby'=>0,'levels'=>0); ?>
            <tr><td class="dr-day-name"><?php echo drAdminH($drDay); ?></td><td><input class="dr-table-input" type="number" min="0" max="1000000000" id="dr-day-gold-<?php echo $i; ?>" value="<?php echo (int)$drReward['gold']; ?>"></td><td><input class="dr-table-input" type="number" min="0" max="1000000000" id="dr-day-ruby-<?php echo $i; ?>" value="<?php echo (int)$drReward['ruby']; ?>"></td><td><input class="dr-table-input" type="number" min="0" max="10000" id="dr-day-levels-<?php echo $i; ?>" value="<?php echo (int)$drReward['levels']; ?>"></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <div class="dr-panel" style="margin:14px 0 0;padding:13px;background:#fffcf5;border-color:#f4e8cd;box-shadow:none">
            <h3>الجائزة الكبرى الأسبوعية</h3><p class="dr-help">تُفتح بعد استلام الجوائز اليومية السبعة في الأسبوع نفسه.</p>
            <div class="dr-grid">
                <div class="dr-field"><label for="dr-week-gold">ذهب</label><input type="number" min="0" max="1000000000" id="dr-week-gold" value="<?php echo (int)$drAdminConfig['rewards']['weekly']['gold']; ?>"></div>
                <div class="dr-field"><label for="dr-week-ruby">جواهر (Ruby)</label><input type="number" min="0" max="1000000000" id="dr-week-ruby" value="<?php echo (int)$drAdminConfig['rewards']['weekly']['ruby']; ?>"></div>
                <div class="dr-field"><label for="dr-week-levels">مستويات</label><input type="number" min="0" max="10000" id="dr-week-levels" value="<?php echo (int)$drAdminConfig['rewards']['weekly']['levels']; ?>"></div>
            </div>
        </div>
    </section>

    <section class="dr-panel dr-tab-panel" data-panel="tasks" hidden>
        <h3>مهام اليوم</h3>
        <p class="dr-help">يمكن تفعيل/تعطيل كل مهمة وتعديل عنوانها ووصفها والعدد المطلوب. نوع الحدث مرتبط بعمليات CodyChat الفعلية ولا يمكن تحويل المهمة إلى حدث غير مدعوم من الواجهة.</p>
        <?php foreach($drTasks as $i => $drTask): ?>
        <div class="dr-task-editor" data-task-index="<?php echo $i; ?>">
            <div class="dr-task-editor-head"><b><?php echo drAdminH($drTask['title']); ?></b><span class="dr-tag"><?php echo drAdminH($drTask['key']); ?></span></div>
            <label class="dr-check"><input type="checkbox" class="dr-task-enabled" data-index="<?php echo $i; ?>" <?php echo !empty($drTask['enabled']) ? 'checked' : ''; ?>> تفعيل المهمة</label>
            <div class="dr-grid">
                <div class="dr-field"><label>عنوان المهمة</label><input type="text" maxlength="55" class="dr-task-title" data-index="<?php echo $i; ?>" value="<?php echo drAdminH($drTask['title']); ?>"></div>
                <div class="dr-field"><label>العدد المطلوب للإكمال</label><input type="number" min="1" max="1000000" class="dr-task-target" data-index="<?php echo $i; ?>" value="<?php echo (int)$drTask['target']; ?>"></div>
                <div class="dr-field" style="grid-column:1/-1"><label>وصف المهمة</label><textarea maxlength="150" class="dr-task-description" data-index="<?php echo $i; ?>"><?php echo drAdminH($drTask['description']); ?></textarea></div>
            </div>
        </div>
        <?php endforeach; ?>
        <div class="dr-note">المهام المدمجة: مدة التواجد النشط، تحويل الذهب، إرسال هدية، التعليق على الأخبار، والتفاعل مع الأخبار. لا تحتسب المهام بمجرد الضغط على زر؛ بل بعد نجاح العملية الأصلية في الخادم أو نبضة حضور متحققة.</div>
    </section>

    <section class="dr-panel dr-tab-panel" data-panel="menu" hidden>
        <h3>خيار المكافآت في القائمة الجانبية</h3>
        <p class="dr-help">يظهر المدخل في القائمة اليسرى ويفتح النافذة السفلية مباشرة، من دون شاشة ترحيب منفصلة أو طبقة تعتيم على الشات.</p>
        <div class="dr-grid">
            <div class="dr-field"><label>إظهار خيار القائمة</label><label class="dr-check"><input type="checkbox" id="dr-menu-enabled" <?php echo !empty($drAdminConfig['menu']['enabled']) ? 'checked' : ''; ?>> إظهار المكافآت اليومية</label></div>
            <div class="dr-field"><label for="dr-menu-title">اسم الخيار</label><input type="text" id="dr-menu-title" maxlength="35" value="<?php echo drAdminH($drAdminConfig['menu']['title']); ?>"></div>
            <div class="dr-field"><label for="dr-menu-icon">أيقونة Font Awesome</label><select id="dr-menu-icon">
                <?php $drIcons = array('gift'=>'هدية','calendar-check-o'=>'تقويم ومكافأة','trophy'=>'كأس','star'=>'نجمة','diamond'=>'جوهرة','bolt'=>'وميض'); foreach($drIcons as $drKey=>$drLabel){ echo '<option value="'.drAdminH($drKey).'" '.($drAdminConfig['menu']['icon']===$drKey?'selected':'').'>'.drAdminH($drLabel).'</option>'; } ?>
            </select></div>
            <div class="dr-field"><label for="dr-menu-position">موضع الخيار بين عناصر القائمة الجانبية الأصلية</label><select id="dr-menu-position">
                <option value="after_rooms" <?php echo $drAdminConfig['menu']['position']==='after_rooms'?'selected':''; ?>>بعد قائمة الغرف</option>
                <option value="after_wall" <?php echo $drAdminConfig['menu']['position']==='after_wall'?'selected':''; ?>>بعد حائط الأصدقاء</option>
                <option value="after_news" <?php echo $drAdminConfig['menu']['position']==='after_news'?'selected':''; ?>>بعد الأخبار</option>
                <option value="after_games" <?php echo $drAdminConfig['menu']['position']==='after_games'?'selected':''; ?>>بعد الألعاب</option>
                <option value="after_apps" <?php echo $drAdminConfig['menu']['position']==='after_apps'?'selected':''; ?>>بعد التطبيقات</option>
                <option value="after_tools" <?php echo $drAdminConfig['menu']['position']==='after_tools'?'selected':''; ?>>بعد الأدوات</option>
                <option value="after_store" <?php echo $drAdminConfig['menu']['position']==='after_store'?'selected':''; ?>>بعد المتجر</option>
                <option value="after_leaderboard" <?php echo $drAdminConfig['menu']['position']==='after_leaderboard'?'selected':''; ?>>بعد قائمة التصنيف (كخيار مستقل أسفلها)</option>
                <option value="bottom" <?php echo $drAdminConfig['menu']['position']==='bottom'?'selected':''; ?>>آخر القائمة الجانبية</option>
            </select></div>
            <div class="dr-field"><label>عداد التذكير</label><label class="dr-check"><input type="checkbox" id="dr-menu-reminder" <?php echo !empty($drAdminConfig['menu']['reminder_enabled']) ? 'checked' : ''; ?>> إظهار شارة (1) عند توفر يوم مكافأة جديد حتى استلام مكافأة اليوم</label></div>
        </div>
        <div class="dr-note">يُدرج المدخل كخيار مستقل بعد «قائمة التصنيف» في القائمة الجانبية الأصلية، وليس داخل محتوى التصنيفات ولا كقائمة فرعية. يظهر عداد التذكير بعد بداية اليوم الجديد ويختفي بعد استلام المكافأة اليومية.</div>
    </section>

    <section class="dr-panel dr-tab-panel" data-panel="logs" hidden>
        <h3>إحصاءات وسجل المطالبات</h3>
        <p class="dr-help">السجل يوضح الجوائز التي اعتمدها الخادم فعلياً، وليس مجرد ضغطات الأزرار.</p>
        <div class="dr-stat-grid">
            <div class="dr-stat-box"><small>مطالبات يومية</small><b><?php echo number_format($drTotals['daily']); ?></b></div>
            <div class="dr-stat-box"><small>جوائز أسبوعية</small><b><?php echo number_format($drTotals['weekly']); ?></b></div>
            <div class="dr-stat-box"><small>ذهب موزع</small><b><?php echo number_format($drTotals['gold']); ?></b></div>
            <div class="dr-stat-box"><small>جواهر موزعة</small><b><?php echo number_format($drTotals['ruby']); ?></b></div>
            <div class="dr-stat-box"><small>مستويات ممنوحة</small><b><?php echo number_format($drTotals['levels']); ?></b></div>
        </div>
        <div class="dr-table-wrap"><table>
            <thead><tr><th>العضو</th><th>نوع المطالبة</th><th>التاريخ</th><th>ذهب</th><th>جواهر</th><th>مستويات</th></tr></thead><tbody>
            <?php if($drLogs && $drLogs->num_rows > 0){ while($drLog = $drLogs->fetch_assoc()){ ?>
            <tr><td><?php echo drAdminH($drLog['user_name'] ?: ('#'.$drLog['uid'])); ?></td><td class="<?php echo $drLog['claim_type']==='weekly'?'dr-log-weekly':'dr-log-daily'; ?>"><?php echo $drLog['claim_type']==='weekly'?'الجائزة الأسبوعية':'جائزة يومية'; ?></td><td><?php echo date('Y-m-d H:i', (int)$drLog['created_at']); ?></td><td><?php echo number_format((int)$drLog['gold_amount']); ?></td><td><?php echo number_format((int)$drLog['ruby_amount']); ?></td><td><?php echo number_format((int)$drLog['level_amount']); ?></td></tr>
            <?php }} else { echo '<tr><td colspan="6" class="dr-empty">لا توجد مطالبات مسجلة حتى الآن.</td></tr>'; } ?>
            </tbody></table></div>
    </section>

    <div class="dr-save-row"><button type="button" class="dr-save" id="dr-save-config" onclick="drAdminSave()"><i class="fa fa-floppy-o"></i> حفظ جميع الإعدادات</button><span class="dr-status" id="dr-admin-status">تغييراتك لا تطبق إلا بعد الحفظ.</span></div>
    <script data-cfasync="false">
    function drAdminTab(tab){
        jQuery('#dr-admin .dr-tab').removeClass('active');
        jQuery('#dr-admin .dr-tab[data-tab="'+tab+'"]').addClass('active');
        jQuery('#dr-admin .dr-tab-panel').prop('hidden',true);
        jQuery('#dr-admin .dr-tab-panel[data-panel="'+tab+'"]').prop('hidden',false);
    }
    function drAdminSave(){
        var selectedRank=parseInt(jQuery('#dr-min-rank').val(),10);if(isNaN(selectedRank)){selectedRank=1;}var cfg={general:{enabled:jQuery('#dr-enabled').is(':checked'),min_rank:selectedRank},rewards:{days:[],weekly:{gold:parseInt(jQuery('#dr-week-gold').val(),10)||0,ruby:parseInt(jQuery('#dr-week-ruby').val(),10)||0,levels:parseInt(jQuery('#dr-week-levels').val(),10)||0}},tasks:[],menu:{enabled:jQuery('#dr-menu-enabled').is(':checked'),title:jQuery('#dr-menu-title').val(),icon:jQuery('#dr-menu-icon').val(),position:jQuery('#dr-menu-position').val(),reminder_enabled:jQuery('#dr-menu-reminder').is(':checked')}};
        for(var i=0;i<7;i++){cfg.rewards.days.push({gold:parseInt(jQuery('#dr-day-gold-'+i).val(),10)||0,ruby:parseInt(jQuery('#dr-day-ruby-'+i).val(),10)||0,levels:parseInt(jQuery('#dr-day-levels-'+i).val(),10)||0});}
        jQuery('#dr-admin .dr-task-editor').each(function(){var i=jQuery(this).data('task-index');cfg.tasks.push({enabled:jQuery('.dr-task-enabled[data-index="'+i+'"]').is(':checked'),title:jQuery('.dr-task-title[data-index="'+i+'"]').val(),description:jQuery('.dr-task-description[data-index="'+i+'"]').val(),target:parseInt(jQuery('.dr-task-target[data-index="'+i+'"]').val(),10)||1});});
        var $btn=jQuery('#dr-save-config'),$status=jQuery('#dr-admin-status');
        $btn.prop('disabled',true);$status.text('جارٍ حفظ الإعدادات...');
        jQuery.ajax({url:'addons/daily_rewards/system/admin_action.php',type:'POST',data:{save:1,config:JSON.stringify(cfg)},cache:false})
        .done(function(response){if(String(response).trim()==='5'){$status.text('تم حفظ الإعدادات وتطبيقها.');if(typeof callSuccess==='function'&&typeof system!=='undefined'){callSuccess(system.saved);}}else{$status.text('تعذر الحفظ: '+String(response).trim().substring(0,180));if(typeof callError==='function'&&typeof system!=='undefined'){callError(system.error);}}})
        .fail(function(){$status.text('تعذر الاتصال بالخادم.');if(typeof callError==='function'&&typeof system!=='undefined'){callError(system.error);}})
        .always(function(){$btn.prop('disabled',false);});
    }
    </script>
</div>
