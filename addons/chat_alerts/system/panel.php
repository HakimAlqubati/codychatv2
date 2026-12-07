<?php
$load_addons = 'chat_alerts';
require(__DIR__ . '/../../../system/config_addons.php');
if(!function_exists('caCanPublish') || !caCanPublish()){
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('code'=>0));
    exit;
}

ob_start();
?>
<div class="left_keep chat_alert_panel">
    <div class="pad20">
        <?php if(caCanPublish()){ ?>
        <div class="chat_alert_compose blist">
            <div class="chat_alert_section_title"><i class="fa fa-paper-plane"></i> إرسال إشعار جديد</div>
            <div class="setting_element">
                <p class="label">عنوان الإشعار (اختياري)</p>
                <input id="chat_alert_title" class="full_input" type="text" maxlength="160" placeholder="اكتب عنواناً مختصراً" />
            </div>
            <div class="setting_element">
                <p class="label">نص الإشعار</p>
                <textarea id="chat_alert_message" class="full_textarea" maxlength="3000" rows="5" placeholder="اكتب الإشعار هنا"></textarea>
            </div>
            <div class="setting_element">
                <p class="label">سيظهر الإشعار باسم</p>
                <select id="chat_alert_display" class="full_select">
                    <option value="1">اسم حسابي</option>
                    <option value="0">نظام الشات</option>
                </select>
            </div>
            <div class="setting_element">
                <p class="label">الجهة المستهدفة</p>
                <select id="chat_alert_target" class="full_select">
                    <option value="-1">جميع الأعضاء المسجلين</option>
                    
                    <?php foreach(array_values(array_filter(rankList(), function($r){ return (int)$r > 0 && (int)$r <= 100 && (int)$r !== 69; })) as $r){ ?><option value="<?php echo (int)$r; ?>"><?php echo htmlspecialchars(rankTitle($r), ENT_QUOTES, 'UTF-8'); ?></option><?php } ?>
                </select>
            </div>
            <label class="chat_alert_check"><input id="chat_alert_private" type="checkbox" value="1" /> إرسال نسخة تلقائية إلى الخاص من حساب نظام الشات</label>
            <p class="sub_text chat_alert_hint">سيصل الإشعار إلى مركز إشعارات النظام فقط، ويمكنك اختيار إرسال نسخة إلى الخاص.</p>
            <button id="send_chat_alert" type="button" class="theme_btn button full_button" onclick="sendChatAlertNow();"><i class="fa fa-paper-plane"></i> إرسال الإشعار</button>
        </div>
        <?php } ?>

        <p class="sub_text chat_alert_hint">سيصل الإشعار إلى مركز إشعارات النظام في الشريط العلوي لدى الحسابات المستهدفة، ولن يُنشر في الأخبار أو داخل هذه الصفحة.</p>
    </div>
</div>
<script data-cfasync="false">
sendChatAlertNow = function(){
    var message = $('#chat_alert_message').val();
    if(!message || !message.trim()){
        callError('اكتب نص الإشعار أولاً');
        return false;
    }
    var $button = $('#send_chat_alert');
    if($button.data('busy')){
        return false;
    }
    $button.data('busy', 1).prop('disabled', true);
    $.post('addons/chat_alerts/system/action.php', {
        send_alert: 1,
        alert_title: $('#chat_alert_title').val(),
        alert_message: message,
        display_mode: $('#chat_alert_display').val(),
        target_rank: $('#chat_alert_target').val(),
        private_copy: $('#chat_alert_private').is(':checked') ? 1 : 0
    }, function(response){
        if(response && response.code == 1){
            var privateCount = parseInt(response.private_count, 10) || 0;
            var successText = 'تم إرسال الإشعار بنجاح';
            if($('#chat_alert_private').is(':checked')){
                successText += ' — أُرسلت نسخة خاصة إلى ' + privateCount + ' حساب';
            }
            callSuccess(successText);
            $('#chat_alert_title').val(''); $('#chat_alert_message').val('');
        }
        else {
            callError('تعذر إرسال الإشعار. تحقق من الصلاحية وحاول مجدداً.');
        }
        $button.data('busy', 0).prop('disabled', false);
    }, 'json').fail(function(){
        callError(system.error);
        $button.data('busy', 0).prop('disabled', false);
    });
    return false;
}
</script>
<?php
$res['content'] = ob_get_clean();
$res['title'] = 'نظام الإشعارات';
echo boomCode(1, $res);
?>
