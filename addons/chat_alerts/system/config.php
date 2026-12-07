<?php
$load_addons = 'chat_alerts';
require('../../../system/config_addons.php');
require_once __DIR__ . '/../../../system/addon_menu_labels.php';

if(!canManageAddons()){
    die();
}
?>
<?php echo elementTitle('إعدادات نظام الإشعارات', 'loadLob(\'admin/setting_addons.php\');'); ?>
<?php echo addonMenuLabelSettingsBlock('chat_alerts', 'نظام الإشعارات', 'يظهر اختصار الإضافة في القائمة الجانبية الرئيسية.'); ?>

<div class="page_full">
    <div class="page_element">
        <div class="config_section">
            <div class="setting_element">
                <p class="label">أقل رتبة مسموح لها بنشر الإشعارات</p>
                <select id="set_chat_alert_access" class="full_select">
                    <?php echo caRankOptions($addons['addons_access']); ?>
                </select>
                <p class="sub_text">كل رتبة أعلى من الرتبة المختارة تستطيع النشر أيضاً. اختيار الزائر يسمح لجميع الحسابات المسجلة باستخدام الإضافة.</p>
            </div>
            <button id="save_chat_alert_settings" onclick="saveChatAlertSettings();" type="button" class="tmargin10 reg_button theme_btn"><i class="fa fa-floppy-o"></i> <?php echo $lang['save']; ?></button>
        </div>
        <?php $caTicker = caTickerSettings(); ?>
        <div class="config_section">
            <div class="setting_element">
                <p class="label">شريط الإشعارات المتحرك أعلى الشات</p>
                <select id="ca_ticker_enabled" class="full_select"><option value="1" <?php echo (int)$caTicker['ticker_enabled']===1?'selected':''; ?>>مفعل</option><option value="0" <?php echo (int)$caTicker['ticker_enabled']!==1?'selected':''; ?>>متوقف</option></select>
                <p class="sub_text">يعرض آخر الإشعارات الموجهة للعضو تحت الشريط العلوي، من دون تغيير مركز الإشعارات الأصلي.</p>
            </div>
            <div class="setting_element">
                <p class="label">سرعة حركة الشريط (بكسل/ثانية)</p>
                <input id="ca_ticker_speed" class="full_input" type="number" min="15" max="120" value="<?php echo max(15,min(120,(int)$caTicker['ticker_speed'])); ?>">
            </div>
            <button type="button" class="reg_button theme_btn" onclick="saveChatAlertTicker()">حفظ إعدادات الشريط</button>
        </div>
        <div class="config_section">
            <div class="setting_element">
                <p class="label">طريقة عمل الإضافة</p>
                <p class="sub_text">تظهر الإشعارات الموجهة للأعضاء في أعلى صفحة الأخبار بتصميم مميز. ويمكن اختيار إرسال نسخة تلقائية إلى الخاص من حساب النظام عند نشر كل إشعار.</p>
                <p class="sub_text">لا يتم تعديل رتبة أي عضو أو صلاحيات الغرف أو نظام الأخبار والإشعارات الأصلي.</p>
            </div>
        </div>
    </div>
</div>
<script data-cfasync="false">
saveChatAlertSettings = function(){
    $.post('addons/chat_alerts/system/action.php', {
        save_settings: 1,
        set_chat_alert_access: $('#set_chat_alert_access').val()
    }, function(response){
        if(response == 5){
            callSuccess(system.saved);
        }
        else {
            callError(system.error);
        }
    });
}
saveChatAlertTicker = function(){
    var speed = parseInt($('#ca_ticker_speed').val(), 10);
    if(!Number.isFinite(speed) || speed < 15 || speed > 120){ callError('السرعة يجب أن تكون بين 15 و120.'); return; }
    $.post('addons/chat_alerts/system/action.php', {save_ticker_settings:1,ticker_enabled:$('#ca_ticker_enabled').val(),ticker_speed:speed}, function(r){
        if(r && r.code == 1){ callSuccess(r.message || 'تم حفظ إعدادات الشريط'); }
        else { callError((r && r.message) || system.error); }
    }, 'json').fail(function(){ callError(system.error); });
}
</script>
