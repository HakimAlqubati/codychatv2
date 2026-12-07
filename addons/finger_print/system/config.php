<?php
$load_addons = 'finger_print';
require_once('../../../system/config_addons.php');
require_once __DIR__ . '/../../../system/addon_menu_labels.php';
require_once(__DIR__ . '/runtime.php');
if (!boomAllow(100)) { die(); }

$fpSettings = fpSettings();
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
.fp_admin_wrap{padding:12px}.fp_cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px}.fp_card{background:var(--chatbox2,#25282d);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:14px}.fp_card strong{display:block;font-size:22px;margin-top:5px}.fp_note{padding:10px 12px;border-radius:8px;background:rgba(59,130,246,.10);margin:10px 0;line-height:1.8}.fp_field{margin:12px 0}.fp_field select{max-width:100%;min-width:180px}.fp_btn{margin-top:12px}.fp_muted{opacity:.75;font-size:12px}
</style>
<?php echo elementTitle('إدارة المقبرة والسجن', 'loadLob(\'admin/setting_addons.php\');'); ?>


<div class="page_full fp_admin_wrap">
    <div class="fp_cards">
        <div class="fp_card"><span>سجلات المقبرة</span><strong><?php echo $cemeteryCount; ?></strong></div>
        <div class="fp_card"><span>عقوبات السجن النشطة</span><strong><?php echo $jailCount; ?></strong></div>
        <div class="fp_card"><span>استثناءات الحسابات</span><strong><?php echo $exceptionCount; ?></strong></div>
        <div class="fp_card"><span>سجلات VPN/Proxy</span><strong><?php echo $vpnCount; ?></strong></div>
        <div class="fp_card"><span>أحداث اليوم</span><strong><?php echo $todayEvents; ?></strong></div>
        <div class="fp_card"><span>عقوبات هذا الشهر</span><strong><?php echo $monthSanctions; ?></strong></div>
    </div>
    <div class="config_section">
        <b>إدارة سجلات المقبرة والسجن</b>
        <div class="fp_admin_tabs">
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_finger_print.php')">المقبرة</button>
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_fp_jail.php')">السجن بالبصمة</button>
            <button type="button" class="reg_button default_btn" onclick="fpOpenAdminPopup('sw_finger_print.php', 'المقبرة')">قائمة المقبرة المنبثقة</button>
            <button type="button" class="reg_button default_btn" onclick="fpOpenAdminPopup('sw_fp_jail.php', 'السجن')">قائمة السجن المنبثقة</button>
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_fp_exceptions.php')">استثناءات المقبرة</button>
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_fp_history.php')">سجل العمليات</button>
            <button type="button" class="reg_button theme_btn" onclick="fpLoadAdminPanel('sw_fp_vpn.php')">سجل VPN</button>
        </div>
        <div id="fp_admin_panel" class="tmargin10"><div class="text_small sub_text">اختر القسم لعرض سجلاته وإدارتها هنا داخل الإضافة.</div></div>
    </div>
    <div class="config_section">
        <div class="setting_element fp_field">
            <p class="label">أقل رتبة تستطيع استخدام المقبرة والسجن</p>
            <select id="fp_access"><?php echo listRank($addons['addons_access']); ?></select>
        </div>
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
        <div class="fp_muted">بعد رفع هذا التحديث اضغط زر التهيئة/الترقية مرة واحدة لإضافة حقل انتهاء مدة المقبرة. الترقية تحفظ السجلات القديمة وتبقي الحظر القديم دائماً كما هو.</div>
    </div>
    <div class="fp_note" style="margin-top:18px">
        <b>قواعد الأولوية:</b> المقبرة تمنع البصمة المحظورة، ثم السجن يحصر البصمة المسجونة في روم السجن، وبعد ذلك يدخل مستخدم VPN العادي إلى الشات بصورة طبيعية. لا تُستخدم عناوين IP وحدها لإصدار عقوبة.
    </div>
</div>
<script>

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
    window.delFingerUser=function(id){if(!confirm('فك حظر هذه البصمة من المقبرة؟'))return;$.post('addons/finger_print/system/action.php',{token:utk,fp_unban:1,finger_id:id},function(r){if(r==1){$('.finger'+id).fadeOut('fast');callSaved('تم رفع البصمة من المقبرة',1);}else callSaved(system.error,3);});};
}
if(typeof window.releaseFingerprintJail!=='function'){
    window.releaseFingerprintJail=function(id){if(!confirm('فك السجن عن هذه البصمة وإخراج الحسابات المرتبطة؟'))return;$.post('addons/finger_print/system/action.php',{token:utk,fp_release_jail:1,jail_id:id},function(r){if(r==1){$('.jail'+id).fadeOut('fast');callSaved('تم فك السجن',1);}else callSaved(system.error,3);});};
}
fpUpgradeDatabase = function(){
    if(!confirm('سيتم إنشاء جداول السجن والسجل وVPN والاستثناءات وتحديث بنية البصمة مع الحفاظ على سجلات المقبرة الحالية. متابعة؟')){ return; }
    $.post('addons/finger_print/system/upgrade.php', {token: utk}, function(response){
        if(response == 1){ callSaved('تمت ترقية قاعدة البيانات. أصبحت مدد المقبرة والسجن اليدوية جاهزة للاستخدام.', 1); window.location.reload(); }
        else { callSaved('تعذرت الترقية؛ راجع صلاحيات قاعدة البيانات وسجل الأخطاء', 3); }
    });
}

fpSaveSettings = function(){
    $.post('addons/finger_print/system/action.php', {
        token: utk,
        fp_save_settings: 1,
        fp_access: $('#fp_access').val(),
        fp_vpn_monitor: $('#fp_vpn_monitor').val(),
        fp_vpn_log: $('#fp_vpn_log').val()
    }, function(response){
        if(response == 1){ callSaved('تم حفظ إعدادات الحماية', 1); }
        else { callSaved(system.error, 3); }
    });
}
</script>
