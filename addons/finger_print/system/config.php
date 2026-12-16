<?php
$load_addons = 'finger_print';
require_once('../../../system/config_addons.php');
require_once __DIR__ . '/../../../system/addon_menu_labels.php';
require_once(__DIR__ . '/runtime.php');
if (!boomAllow(100)) { die(); }

$fpSettings = fpSettings();
$fpRules = fpRestrictionRules();
$fpAllowedRanks = fpAllowedAdminRanks();
$fpRankPermissions = fpRankPermissions();
$fpRankPermissionActions = array(
    'cemetery_ban' => 'حجب المقبرة',
    'cemetery_unban' => 'فك حجب المقبرة',
    'exception_manage' => 'إدارة استثناءات البصمة',
    'jail' => 'إرسال إلى السجن',
    'jail_release' => 'فك سجن العضو',
);
$roomId = (int) $fpSettings['jail_room_id'];
$roomName = 'غير محدد';
if ($roomId > 0) {
    $roomResult = $mysqli->query("SELECT room_name FROM boom_rooms WHERE room_id = '$roomId' LIMIT 1");
    if ($roomResult && $roomResult->num_rows > 0) { $roomName = $roomResult->fetch_assoc()['room_name']; }
}
$cemeteryCount = 0; $jailCount = 0; $vpnCount = 0; $exceptionCount = 0; $todayEvents = 0; $monthSanctions = 0;
$todayStart = strtotime('today');
$monthStart = strtotime(date('Y-m-01'));
$r = $mysqli->query("SELECT COUNT(*) AS c FROM boom_permabanned"); if ($r) { $cemeteryCount = (int) $r->fetch_assoc()['c']; }
$r = $mysqli->query("SELECT COUNT(*) AS c FROM boom_fp_jail WHERE active = 1 AND (expires_at = 0 OR expires_at > " . time() . ")"); if ($r) { $jailCount = (int) $r->fetch_assoc()['c']; }
$r = $mysqli->query("SELECT COUNT(*) AS c FROM boom_fp_vpn_log"); if ($r) { $vpnCount = (int) $r->fetch_assoc()['c']; }
$r = $mysqli->query("SELECT COUNT(*) AS c FROM boom_fp_exceptions WHERE active = 1"); if ($r) { $exceptionCount = (int) $r->fetch_assoc()['c']; }
$r = $mysqli->query("SELECT COUNT(*) AS c FROM boom_fp_history WHERE event_date >= '$todayStart'"); if ($r) { $todayEvents = (int) $r->fetch_assoc()['c']; }
$r = $mysqli->query("SELECT COUNT(*) AS c FROM boom_fp_history WHERE event_date >= '$monthStart' AND event_type IN ('cemetery_add','jail_add')"); if ($r) { $monthSanctions = (int) $r->fetch_assoc()['c']; }
$vpnKeyReady = !empty($setting['vpn_key']);
?>
<style>
.fp_admin_wrap{padding:12px}
.fp_main_nav{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin:0 0 16px}
.fp_main_nav_btn{display:flex;align-items:center;justify-content:center;gap:9px;min-width:0;min-height:48px;padding:10px 12px;border:1px solid rgba(128,128,128,.28);border-radius:10px;background:var(--chatbox2,#25282d);color:inherit;font:inherit;font-weight:700;text-align:center;cursor:pointer;line-height:1.45;transition:border-color .15s ease,background .15s ease}
.fp_main_nav_btn i{flex:0 0 auto;opacity:.85}
.fp_main_nav_btn.is_active{border-color:var(--theme-color,#3988d6);box-shadow:inset 0 0 0 1px var(--theme-color,#3988d6);background:rgba(57,136,214,.10)}
.fp_admin_main_section{display:none;min-width:0}
.fp_admin_main_section.is_active{display:block}
.fp_section_intro{display:flex;flex-direction:column;gap:4px;margin:0 0 13px;padding:0 2px 10px;border-bottom:1px solid rgba(128,128,128,.18);line-height:1.65}
.fp_section_intro b{font-size:16px}
.fp_section_intro span{font-size:12px;opacity:.72}
.fp_admin_tabs{display:flex;flex-wrap:wrap;gap:8px}.fp_admin_tabs button{max-width:100%;white-space:normal}.fp_cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px}.fp_card{background:var(--chatbox2,#25282d);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:14px}.fp_card strong{display:block;font-size:22px;margin-top:5px}.fp_note{padding:10px 12px;border-radius:8px;background:rgba(59,130,246,.10);margin:10px 0;line-height:1.8}.fp_field{margin:12px 0}.fp_field select{max-width:100%;min-width:180px}.fp_btn{margin-top:12px}.fp_muted{opacity:.75;font-size:12px}

.fp_restriction_section{margin-top:14px}.fp_restriction_heading{display:flex;flex-direction:column;gap:5px;margin-bottom:12px}.fp_restriction_grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(215px,1fr));gap:8px}.fp_restriction_card,.fp_rank_card{display:flex;align-items:center;gap:10px;min-width:0;padding:11px;border:1px solid rgba(128,128,128,.22);border-radius:9px;background:rgba(128,128,128,.035);cursor:pointer;line-height:1.55}.fp_restriction_card input,.fp_rank_card input{width:18px;height:18px;flex:0 0 18px;margin:0;accent-color:var(--theme-color,#3988d6)}.fp_restriction_check{display:none;align-items:center;justify-content:center;width:20px;height:20px;border-radius:5px;background:rgba(65,160,105,.14);color:#40a36e;flex:0 0 20px}.fp_restriction_card input:checked+.fp_restriction_check{display:flex}.fp_restriction_card input:checked{display:none}.fp_restriction_label{font-size:13px}.fp_restriction_subhead{font-weight:700;margin:16px 0 7px}.fp_rank_grid,.fp_visibility_grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px;margin-top:8px}.fp_rank_card span{font-size:13px}.fp_rank_card small{opacity:.65}.fp_restriction_section .fp_btn{width:100%;max-width:260px}.fp_rank_perm_grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(245px,1fr));gap:9px;margin-top:10px}.fp_rank_perm_card{border:1px solid rgba(128,128,128,.22);border-radius:10px;padding:11px;min-width:0}.fp_rank_perm_title{font-weight:700;margin-bottom:8px}.fp_rank_perm_actions{display:grid;grid-template-columns:1fr;gap:7px}.fp_rank_perm_action{display:flex;align-items:center;gap:8px;font-size:13px;line-height:1.5;cursor:pointer}.fp_rank_perm_action input{width:18px;height:18px;flex:0 0 18px;margin:0;accent-color:var(--theme-color,#3988d6)}.fp_rank_perm_action input:disabled{opacity:.75}.fp_rank_perm_card small{opacity:.65}@media(max-width:760px){.fp_main_nav{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:390px){.fp_main_nav{grid-template-columns:1fr}.fp_main_nav_btn{justify-content:flex-start}}@media(max-width:520px){.fp_restriction_grid{grid-template-columns:1fr}.fp_rank_grid,.fp_visibility_grid{grid-template-columns:1fr}.fp_restriction_card,.fp_rank_card{padding:10px}.fp_rank_perm_grid{grid-template-columns:1fr}.fp_rank_perm_card{padding:10px}}
</style>
<?php echo elementTitle('إدارة المقبرة والسجن', 'loadLob(\'admin/setting_addons.php\');'); ?>


<div class="page_full fp_admin_wrap">
    <nav class="fp_main_nav" aria-label="أقسام إدارة المقبرة والسجن" role="tablist">
        <button type="button" class="fp_main_nav_btn is_active" role="tab" aria-selected="true" aria-controls="fp_admin_section_home" onclick="fpShowAdminSection('fp_admin_section_home', this)">
            <i class="fa fa-home" aria-hidden="true"></i><span>الرئيسية والإعدادات</span>
        </button>
        <button type="button" class="fp_main_nav_btn" role="tab" aria-selected="false" aria-controls="fp_admin_section_records" onclick="fpShowAdminSection('fp_admin_section_records', this)">
            <i class="fa fa-folder-open" aria-hidden="true"></i><span>إدارة المقبرة والسجن</span>
        </button>
        <button type="button" class="fp_main_nav_btn" role="tab" aria-selected="false" aria-controls="fp_admin_section_restrictions" onclick="fpShowAdminSection('fp_admin_section_restrictions', this)">
            <i class="fa fa-lock" aria-hidden="true"></i><span>قيود السجن</span>
        </button>
        <button type="button" class="fp_main_nav_btn" role="tab" aria-selected="false" aria-controls="fp_admin_section_permissions" onclick="fpShowAdminSection('fp_admin_section_permissions', this)">
            <i class="fa fa-shield" aria-hidden="true"></i><span>صلاحيات رتب الإدارة</span>
        </button>
    </nav>

    <section id="fp_admin_section_home" class="fp_admin_main_section is_active" role="tabpanel" aria-label="الرئيسية والإعدادات">
        <div class="fp_section_intro"><b>الرئيسية والإعدادات</b><span>ملخص حالة المقبرة والسجن وإعدادات الحماية العامة.</span></div>
    <div class="fp_cards">
        <div class="fp_card"><span>سجلات المقبرة</span><strong><?php echo $cemeteryCount; ?></strong></div>
        <div class="fp_card"><span>عقوبات السجن النشطة</span><strong><?php echo $jailCount; ?></strong></div>
        <div class="fp_card"><span>استثناءات الحسابات</span><strong><?php echo $exceptionCount; ?></strong></div>
        <div class="fp_card"><span>سجلات VPN/Proxy</span><strong><?php echo $vpnCount; ?></strong></div>
        <div class="fp_card"><span>أحداث اليوم</span><strong><?php echo $todayEvents; ?></strong></div>
        <div class="fp_card"><span>عقوبات هذا الشهر</span><strong><?php echo $monthSanctions; ?></strong></div>
    </div>
    <div class="config_section">
        <div class="setting_element fp_field">
            <p class="label">مراقبة VPN وProxy</p>
            <select id="fp_vpn_monitor"><option value="1" <?php echo ((int)$fpSettings['vpn_monitor'] === 1 ? 'selected' : ''); ?>>مفعلة – تسجيل فقط</option><option value="0" <?php echo ((int)$fpSettings['vpn_monitor'] === 0 ? 'selected' : ''); ?>>متوقفة</option></select>
            <div class="fp_muted">المستخدم الذي يتصل عبر VPN يدخل بشكل طبيعي؛ لا يوجد منع أو روم مراجعة.</div>
        </div>
        <div class="setting_element fp_field">
            <p class="label">تسجيل محاولات VPN/Proxy</p>
            <select id="fp_vpn_log"><option value="1" <?php echo ((int)$fpSettings['vpn_log'] === 1 ? 'selected' : ''); ?>>تسجيل</option><option value="0" <?php echo ((int)$fpSettings['vpn_log'] === 0 ? 'selected' : ''); ?>>عدم التسجيل</option></select>
        </div>
        <div class="fp_note">
            <b>روم السجن:</b> <?php echo htmlspecialchars($roomName, ENT_QUOTES, 'UTF-8'); ?> (ID: <?php echo $roomId; ?>).<br>
            الروم مقيد للرتبة 100 والمسجونين أصحاب البصمة المطابقة فقط.<br>
            <b>مصدر VPN:</b> <?php echo $vpnKeyReady ? 'مفتاح ProxyCheck موجود في إعدادات حماية CodyChat.' : 'لا يوجد مفتاح VPN في إعدادات CodyChat؛ سيظل دخول VPN مسموحاً لكن لن تتوفر عملية التصنيف الخارجية.'; ?>
        </div>
        <button onclick="fpSaveSettings();" type="button" class="clear_top reg_button theme_btn fp_btn"><i class="fa fa-floppy-o"></i> حفظ الإعدادات</button>
        <button onclick="fpUpgradeDatabase();" type="button" class="clear_top reg_button theme_btn fp_btn"><i class="fa fa-database"></i> تهيئة / ترقية قاعدة بيانات الإضافة</button>
        <div class="fp_muted">بعد رفع هذا التحديث اضغط زر التهيئة/الترقية مرة واحدة لإضافة إعدادات قيود السجن مع الحفاظ على سجلات المقبرة والسجن الحالية.</div>
    </div>
    <div class="fp_note" style="margin-top:18px">
        <b>قواعد الأولوية:</b> المقبرة تمنع البصمة المحظورة، ثم السجن يحصر البصمة المسجونة في روم السجن، وبعد ذلك يدخل مستخدم VPN العادي إلى الشات بصورة طبيعية. لا تُستخدم عناوين IP وحدها لإصدار عقوبة.
    </div>
    </section>

    <section id="fp_admin_section_records" class="fp_admin_main_section" role="tabpanel" aria-label="إدارة المقبرة والسجن" hidden>
        <div class="fp_section_intro"><b>إدارة المقبرة والسجن</b><span>افتح القائمة المطلوبة لإدارة العقوبات والاستثناءات والسجلات.</span></div>
    <div class="config_section">
        <b>إدارة سجلات المقبرة والسجن</b>
        <div class="fp_admin_tabs">
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_finger_print.php')">المقبرة</button>
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_fp_jail.php')">السجن</button>
            <button type="button" class="reg_button default_btn" onclick="fpOpenAdminPopup('sw_finger_print.php', 'المقبرة')">قائمة المقبرة المنبثقة</button>
            <button type="button" class="reg_button default_btn" onclick="fpOpenAdminPopup('sw_fp_jail.php', 'السجن')">قائمة السجن المنبثقة</button>
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_fp_exceptions.php')">استثناءات المقبرة</button>
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_fp_history.php')">سجل العمليات</button>
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_fp_vpn.php')">سجل VPN</button>
        </div>
        <div id="fp_admin_panel" class="tmargin10"><div class="text_small sub_text">اختر القسم لعرض سجلاته وإدارتها هنا داخل الإضافة.</div></div>
    </div>
    </section>

    <section id="fp_admin_section_restrictions" class="fp_admin_main_section" role="tabpanel" aria-label="قيود السجن" hidden>
        <div class="fp_section_intro"><b>قيود السجن</b><span>حدد الخدمات الممنوعة على المسجون، واستثناءات التواصل، وما يظهر داخل روم السجن.</span></div>
    <div class="config_section fp_restriction_section">
        <div class="fp_muted" style="margin-bottom:12px">علامة الصح تعني أن الخدمة مقيدة على العضو المسجون. أزل العلامة للسماح بالخدمة، ثم اضغط حفظ.</div>
        <div id="fp_restriction_grid" class="fp_restriction_grid">
            <?php
            $fpRestrictionLabels = array(
                'private_messages' => 'الرسائل الخاصة',
                'news' => 'النشر والتعليق في الأخبار',
                'wall' => 'النشر والتعليق في حائط الأصدقاء',
                'diaries_stories' => 'اليوميات والقصص',
                'friend_requests' => 'طلبات الصداقة',
                'likes' => 'الإعجابات والتفاعلات',
                'profile_info' => 'الاسم والحالة والعمر والمعلومات والبيانات الشخصية',
                'backgrounds' => 'الصورة الشخصية والخلفيات والغلاف وحذفها',
                'appearance' => 'الثيم والتصميم والألوان',
                'uploads' => 'الصور والملفات والمرفقات والرفع',
                'calls' => 'المكالمات الصوتية والمرئية',
                'shop' => 'الهدايا والمتجر والمعاملات',
                'addons' => 'الإضافات الأخرى والخدمات المضافة',
                'other' => 'بقية الخدمات والأوامر والإجراءات',
            );
            foreach ($fpRestrictionLabels as $fpKey => $fpLabel) {
                $checked = !empty($fpRules[$fpKey]) ? 'checked' : '';
                echo '<label class="fp_restriction_card"><input type="checkbox" value="' . htmlspecialchars($fpKey, ENT_QUOTES, 'UTF-8') . '" ' . $checked . '><span class="fp_restriction_check"><i class="fa fa-check"></i></span><span class="fp_restriction_label">' . htmlspecialchars($fpLabel, ENT_QUOTES, 'UTF-8') . '</span></label>';
            }
            ?>
        </div>
        <div class="fp_restriction_subhead">استثناء الرسائل الخاصة وطلبات الصداقة</div>
        <div class="fp_muted">الرتب المحددة هنا تستطيع استقبال رسالة خاصة وطلب صداقة من العضو المسجون عندما يكون القيد مفعلاً.</div>
        <div id="fp_admin_rank_list" class="fp_rank_grid">
            <?php
            $fpSelectableAdminRanks = array_values(array_unique(array_map('intval', rankList())));
            if (!in_array(99, $fpSelectableAdminRanks, true)) { $fpSelectableAdminRanks[] = 99; }
            if (!in_array(100, $fpSelectableAdminRanks, true)) { $fpSelectableAdminRanks[] = 100; }
            sort($fpSelectableAdminRanks, SORT_NUMERIC);
            foreach ($fpSelectableAdminRanks as $fpRank) {
                if ((int)$fpRank < 70 || (int)$fpRank >= 999) { continue; }
                $fpRankTitle = (int)$fpRank === 99 ? 'المالك المفوض' : rankTitle($fpRank);
            ?>
                <label class="fp_rank_card"><input type="checkbox" value="<?php echo (int)$fpRank; ?>" <?php echo in_array((int)$fpRank, $fpAllowedRanks, true) ? 'checked' : ''; ?>><span><?php echo htmlspecialchars($fpRankTitle, ENT_QUOTES, 'UTF-8'); ?> <small>(<?php echo (int)$fpRank; ?>)</small></span></label>
            <?php } ?>
        </div>
        <div class="fp_restriction_subhead">ما الذي يظهر للمسجون داخل روم السجن؟</div>
        <div class="fp_visibility_grid">
            <label class="fp_rank_card"><input id="fp_show_members" type="checkbox" <?php echo !empty($fpSettings['jail_show_members']) ? 'checked' : ''; ?>><span>إظهار الأعضاء في قائمة المتصلين</span></label>
            <label class="fp_rank_card"><input id="fp_show_chat" type="checkbox" <?php echo !empty($fpSettings['jail_show_chat']) ? 'checked' : ''; ?>><span>إظهار رسائل روم السجن وسجل المحادثة</span></label>
        </div>
        <button type="button" class="reg_button theme_btn fp_btn" onclick="fpSaveRestrictions()"><i class="fa fa-floppy-o"></i> حفظ القيود</button>
    </div>
    </section>

    <section id="fp_admin_section_permissions" class="fp_admin_main_section" role="tabpanel" aria-label="صلاحيات رتب الإدارة" hidden>
        <div class="fp_section_intro"><b>صلاحيات رتب الإدارة</b><span>حدد لكل رتبة إدارية الصلاحيات التي يسمح لها بتنفيذها بصورة مستقلة.</span></div>
    <div class="config_section fp_restriction_section">
        <div class="fp_muted">رتبة 100 تمتلك جميع الصلاحيات دائماً، ولا يمكن تعطيل صلاحياتها.</div>
        <div class="fp_rank_perm_grid" id="fp_rank_perm_grid">
            <?php
            $fpPermissionRanks = array_values(array_unique(array_map('intval', rankList())));
            if (!in_array(99, $fpPermissionRanks, true)) { $fpPermissionRanks[] = 99; }
            if (!in_array(100, $fpPermissionRanks, true)) { $fpPermissionRanks[] = 100; }
            sort($fpPermissionRanks, SORT_NUMERIC);
            foreach ($fpPermissionRanks as $fpPermissionRank) {
                $fpPermissionRank = (int)$fpPermissionRank;
                if ($fpPermissionRank < 70 || $fpPermissionRank > 100) { continue; }
                $fpPermissionTitle = $fpPermissionRank === 99 ? 'المالك المفوض' : rankTitle($fpPermissionRank);
                $fpPermissionMap = isset($fpRankPermissions[(string)$fpPermissionRank]) && is_array($fpRankPermissions[(string)$fpPermissionRank]) ? $fpRankPermissions[(string)$fpPermissionRank] : array();
                echo '<div class="fp_rank_perm_card" data-rank="' . $fpPermissionRank . '"><div class="fp_rank_perm_title">' . htmlspecialchars($fpPermissionTitle, ENT_QUOTES, 'UTF-8') . ' <small>(' . $fpPermissionRank . ')</small></div><div class="fp_rank_perm_actions">';
                foreach ($fpRankPermissionActions as $fpActionKey => $fpActionLabel) {
                    $fpChecked = $fpPermissionRank === 100 || !empty($fpPermissionMap[$fpActionKey]);
                    echo '<label class="fp_rank_perm_action"><input type="checkbox" data-action="' . htmlspecialchars($fpActionKey, ENT_QUOTES, 'UTF-8') . '" ' . ($fpChecked ? 'checked' : '') . ($fpPermissionRank === 100 ? ' disabled' : '') . '><span>' . htmlspecialchars($fpActionLabel, ENT_QUOTES, 'UTF-8') . '</span></label>';
                }
                echo '</div></div>';
            }
            ?>
        </div>
        <button type="button" class="reg_button theme_btn fp_btn" onclick="fpSaveRankPermissions()"><i class="fa fa-floppy-o"></i> حفظ صلاحيات الرتب</button>
    </div>
    </section>
</div>
<script>
fpShowAdminSection=function(sectionId,button){
    var sections=document.querySelectorAll('.fp_admin_main_section');
    var buttons=document.querySelectorAll('.fp_main_nav_btn');
    sections.forEach(function(section){
        var active=section.id===sectionId;
        section.classList.toggle('is_active',active);
        section.hidden=!active;
    });
    buttons.forEach(function(navButton){
        var active=navButton===button;
        navButton.classList.toggle('is_active',active);
        navButton.setAttribute('aria-selected',active?'true':'false');
    });
};

fpSaveRestrictions=function(){
    var restrictions=$('#fp_restriction_grid input:checked').map(function(){return this.value;}).get();
    var ranks=$('#fp_admin_rank_list input:checked').map(function(){return parseInt(this.value,10);}).get();
    $.post('addons/finger_print/system/action.php',{
        token:utk,
        fp_save_restrictions:1,
        fp_restrictions:JSON.stringify(restrictions),
        fp_admin_ranks:JSON.stringify(ranks),
        fp_show_members:$('#fp_show_members').is(':checked')?1:0,
        fp_show_chat:$('#fp_show_chat').is(':checked')?1:0
    },function(r){
        if(r==1){callSaved('تم حفظ قيود السجن بنجاح',1);}else{callSaved(system.error,3);}
    }).fail(function(){callSaved(system.error,3);});
};

fpClearHistory=function(){if(!confirm('هل تريد مسح سجل عمليات المقبرة والسجن نهائياً؟'))return;$.post('addons/finger_print/system/action.php',{token:utk,fp_clear_history:1},function(r){if(r==1){callSaved('تم مسح السجل',1);fpLoadAdminPanel('sw_fp_history.php');}else{callSaved(system.error,3);}});};
fpClearCemetery=function(){if(!confirm('سيتم فك جميع سجلات الحظر الموجودة حالياً في المقبرة. ستبقى بصمات الأجهزة محفوظة بحسابات الأعضاء، ويمكن إرسال أي بصمة إلى المقبرة مجدداً. متابعة؟'))return;$.post('addons/finger_print/system/action.php',{token:utk,fp_clear_cemetery:1},function(r){if(r==1){callSaved('تم حذف سجلات المقبرة، ويمكن إعادة إرسال البصمات إليها',1);fpLoadAdminPanel('sw_finger_print.php');}else{callSaved(system.error,3);}});};
fpClearVpnLog=function(){if(!confirm('هل تريد مسح سجل VPN/Proxy نهائياً؟ لن تتغير إعدادات السماح بالدخول.'))return;$.post('addons/finger_print/system/action.php',{token:utk,fp_clear_vpn_log:1},function(r){if(r==1){callSaved('تم مسح سجل VPN',1);fpLoadAdminPanel('sw_fp_vpn.php');}else{callSaved(system.error,3);}});};
fpLoadAdminPanel=function(file){
    $('#fp_admin_panel').html('<div class="text_small sub_text">جارٍ تحميل السجلات...</div>');
    $.post('addons/finger_print/system/'+file,{token:utk},function(html){$('#fp_admin_panel').html(html);}).fail(function(){$('#fp_admin_panel').html('<div class="text_small error">تعذر تحميل القسم.</div>');});
};
fpOpenAdminPopup=function(file,title){
    var allowed=['sw_finger_print.php','sw_fp_jail.php'];
    if(allowed.indexOf(file)<0){return;}
    $.post('addons/finger_print/system/'+file,{token:utk},function(html){
        if(!html || html==='0'){callSaved(system.error,3);return;}
        overModal('<div class="fp_admin_popup_head"><b>'+String(title||'قائمة البصمة')+'</b></div>'+html,620);
    },'html').fail(function(){callSaved(system.error,3);});
};
/* Standalone action handlers keep the cemetery/jail popups functional from the admin page too. */
if(typeof window.fpFilterList!=='function'){
    window.fpFilterList=function(value){var needle=String(value||'').toLowerCase();$('#container_new .fp_item').each(function(){$(this).toggle($(this).text().toLowerCase().indexOf(needle)!==-1);});};
}
if(typeof window.delFingerUser!=='function'){
    window.delFingerUser=function(id){if(!confirm('فك حجب هذه البصمة من المقبرة؟'))return;$.post('addons/finger_print/system/action.php',{token:utk,fp_unban:1,finger_id:id},function(r){if(r==1){$('.finger'+id).fadeOut('fast');callSaved('تم فك حجب البصمة من المقبرة',1);}else callSaved(system.error,3);});};
}
if(typeof window.releaseFingerprintJail!=='function'){
    window.releaseFingerprintJail=function(id){if(!confirm('فك سجن العضو وإخراج الحسابات المرتبطة بالبصمة؟'))return;$.post('addons/finger_print/system/action.php',{token:utk,fp_release_jail:1,jail_id:id},function(r){if(r==1){$('.jail'+id).fadeOut('fast');callSaved('تم فك سجن العضو',1);}else callSaved(system.error,3);});};
}
fpUpgradeDatabase = function(){
    if(!confirm('سيتم إنشاء جداول السجن والسجل وVPN والاستثناءات وتحديث بنية البصمة مع الحفاظ على سجلات المقبرة الحالية. متابعة؟')){ return; }
    $.post('addons/finger_print/system/upgrade.php', {token: utk}, function(response){
        if(response == 1){ callSaved('تمت ترقية قاعدة البيانات. أصبحت مدد المقبرة والسجن اليدوية جاهزة للاستخدام.', 1); window.location.reload(); }
        else { callSaved('تعذرت الترقية؛ راجع صلاحيات قاعدة البيانات وسجل الأخطاء', 3); }
    });
}

fpSaveRankPermissions=function(){
    var matrix={};
    $('#fp_rank_perm_grid .fp_rank_perm_card').each(function(){
        var rank=String($(this).attr('data-rank'));
        matrix[rank]={};
        $(this).find('input[data-action]').each(function(){
            matrix[rank][String($(this).attr('data-action'))]=$(this).is(':checked')?1:0;
        });
    });
    $.post('addons/finger_print/system/action.php',{token:utk,fp_save_rank_permissions:1,fp_rank_permissions:JSON.stringify(matrix)},function(response){
        if(response==1){callSaved('تم حفظ صلاحيات رتب الإدارة',1);}else{callSaved(system.error,3);}
    }).fail(function(){callSaved(system.error,3);});
};

fpSaveSettings = function(){
    $.post('addons/finger_print/system/action.php', {
        token: utk,
        fp_save_settings: 1,
        fp_vpn_monitor: $('#fp_vpn_monitor').val(),
        fp_vpn_log: $('#fp_vpn_log').val()
    }, function(response){
        if(response == 1){ callSaved('تم حفظ إعدادات الحماية', 1); }
        else { callSaved(system.error, 3); }
    });
}
</script>
