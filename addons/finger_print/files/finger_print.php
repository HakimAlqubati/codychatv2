<?php if (boomAllow((int) $addons['addons_access'])) {
?>
<script data-cfasync="false" type="text/javascript">
$(document).ready(function(){
    $(".avstaff").append(
        "<div data='' onclick='fpOpenSanctionModal(this, \"cemetery\")' class='avset avitem avfinger'><span class='list_icon'><i class='fa fa-ban error'></i></span>إرسال إلى المقبرة</div>" +
        "<div data='' onclick='fpOpenSanctionModal(this, \"jail\")' class='avset avitem avfinger'><span class='list_icon'><i class='fa fa-lock warning'></i></span>السجن بالبصمة</div>" +
        "<div data='' onclick='addFingerprintException(this)' class='avset avitem avfinger'><span class='list_icon'><i class='fa fa-user-check success'></i></span>استثناء الحساب من المقبرة</div>"
    );
});

function fpOpenList(url, height){
    $.post(url, {token: utk}, function(response){
        if(response == 0){ callSaved(system.error, 3); }
        else { overModal(response, height || 520); }
    });
}
showFingerBanned = function(){ fpOpenList('addons/finger_print/system/sw_finger_print.php', 520); };
showFingerprintJail = function(){ fpOpenList('addons/finger_print/system/sw_fp_jail.php', 520); };
showFingerprintVpn = function(){ fpOpenList('addons/finger_print/system/sw_fp_vpn.php', 520); };
showFingerprintHistory = function(){ fpOpenList('addons/finger_print/system/sw_fp_history.php', 520); };
showFingerprintExceptions = function(){ fpOpenList('addons/finger_print/system/sw_fp_exceptions.php', 520); };

fpFilterList = function(value){
    var needle = String(value || '').toLowerCase();
    $('#container_new .fp_item').each(function(){
        var haystack = $(this).text().toLowerCase();
        $(this).toggle(haystack.indexOf(needle) !== -1);
    });
};

fpOpenSanctionModal = function(source, type){
    var target = parseInt($(source).attr('data'), 10);
    if(!target || (type !== 'cemetery' && type !== 'jail')){ return; }
    $.post('addons/finger_print/system/box/sanction.php', {
        target_id: target,
        sanction_type: type,
        token: utk
    }, function(response){
        if(response == 100){ callSaved('العضو لم يسجل بصمة بعد', 3); }
        else if(response == 0){ callSaved(system.error, 3); }
        else { overModal(response, 460); }
    }).fail(function(){ callSaved(system.error, 3); });
};

fpToggleSanctionPermanent = function(){
    var permanent = $('#fp_sanction_permanent').is(':checked');
    $('#fp_sanction_duration, #fp_sanction_unit').prop('disabled', permanent);
    $('#fp_sanction_duration_box').toggleClass('fp_sanction_disabled', permanent);
};

fpSubmitSanction = function(){
    var form = $('#fp_sanction_form');
    if(!form.length){ return; }
    var target = parseInt(form.find('[name="target_id"]').val(), 10);
    var type = form.find('[name="sanction_type"]').val();
    var permanent = $('#fp_sanction_permanent').is(':checked') ? 1 : 0;
    var amount = parseInt($('#fp_sanction_duration').val(), 10);
    var unit = $('#fp_sanction_unit').val();
    var reason = $.trim($('#fp_sanction_reason').val());
    if(!target || (type !== 'cemetery' && type !== 'jail')){ callSaved('بيانات العقوبة غير صحيحة', 3); return; }
    if(!permanent && (!amount || amount < 1 || amount > 36500)){ callSaved('أدخل مدة صحيحة بين 1 و36500', 3); return; }
    if(!reason){ callSaved('اكتب سبب العقوبة أولاً', 3); $('#fp_sanction_reason').focus(); return; }
    var button = $('#fp_sanction_submit');
    button.prop('disabled', true).addClass('disabled').html('<i class="fa fa-spinner fa-spin"></i> جارٍ التنفيذ...');
    var payload = {
        token: utk,
        duration_value: permanent ? 0 : amount,
        duration_unit: unit,
        duration_permanent: permanent,
        reason: reason
    };
    if(type === 'cemetery'){ payload.fp_ban_user = target; }
    else { payload.fp_jail_user = target; }
    $.post('addons/finger_print/system/action.php', payload, function(response){
        if(response == 1){
            callSaved(type === 'cemetery' ? 'تم إرسال البصمة إلى المقبرة وتفعيل مدة الحظر' : 'تم سجن البصمة ونقل الحسابات المرتبطة إليها', 1);
            hideOver();
            closeTrigger();
        }
        else if(response == 100){ callSaved('العضو لم يسجل بصمة بعد', 3); button.prop('disabled', false).removeClass('disabled').html('<i class="fa fa-check"></i> تنفيذ العقوبة'); }
        else if(response == 2){ callSaved('هذه البصمة موجودة بالفعل في المقبرة بعقوبة سارية', 3); button.prop('disabled', false).removeClass('disabled').html('<i class="fa fa-check"></i> تنفيذ العقوبة'); }
        else if(response == 101){ callSaved('هذه البصمة موجودة في المقبرة؛ المقبرة لها الأولوية', 3); button.prop('disabled', false).removeClass('disabled').html('<i class="fa fa-check"></i> تنفيذ العقوبة'); }
        else if(response == 102){ callSaved('مدة العقوبة غير صحيحة أو أكبر من الحد المسموح', 3); button.prop('disabled', false).removeClass('disabled').html('<i class="fa fa-check"></i> تنفيذ العقوبة'); }
        else if(response == 103){ callSaved('اكتب سبب العقوبة أولاً', 3); button.prop('disabled', false).removeClass('disabled').html('<i class="fa fa-check"></i> تنفيذ العقوبة'); }
        else { callSaved(system.error, 3); button.prop('disabled', false).removeClass('disabled').html('<i class="fa fa-check"></i> تنفيذ العقوبة'); }
    }).fail(function(){
        callSaved(system.error, 3);
        button.prop('disabled', false).removeClass('disabled').html('<i class="fa fa-check"></i> تنفيذ العقوبة');
    });
};

/* Backwards-compatible function names: they now open the in-chat modal. */
banFingerPrint = function(source){ fpOpenSanctionModal(source, 'cemetery'); };
jailFingerPrint = function(source){ fpOpenSanctionModal(source, 'jail'); };

fpOpenExceptionModal = function(source, targetId){
    var target = parseInt(targetId || $(source).attr('data') || 0, 10) || 0;
    $.post('addons/finger_print/system/box/exception.php', {target_id:target, token:utk}, function(response){
        if(response == 0){ callSaved(system.error, 3); }
        else { overModal(response, 430); }
    }).fail(function(){ callSaved(system.error, 3); });
};
fpSubmitException = function(){
    var target = parseInt($('#fp_exception_target').val(), 10) || 0;
    var reason = $.trim($('#fp_exception_reason').val());
    if(!target){ callSaved('رقم العضوية غير صحيح', 3); return; }
    if(!reason){ callSaved('اكتب سبب الاستثناء أولاً', 3); $('#fp_exception_reason').focus(); return; }
    $('#fp_exception_submit').prop('disabled', true);
    $.post('addons/finger_print/system/action.php', {fp_add_exception:target, reason:reason, token:utk}, function(response){
        if(response == 1){ callSaved('تم تسجيل الاستثناء للحساب المحدد', 1); hideOver(); closeTrigger(); }
        else if(response == 100){ callSaved('العضو لم يسجل بصمة بعد', 3); }
        else { callSaved(system.error, 3); }
    }).fail(function(){ callSaved(system.error, 3); }).always(function(){ $('#fp_exception_submit').prop('disabled', false); });
};
addFingerprintException = function(source){ fpOpenExceptionModal(source); };
addFingerprintExceptionById = function(){ fpOpenExceptionModal(null, 0); };

removeFingerprintException = function(id){
    if(!confirm('هل تريد إلغاء استثناء هذا الحساب؟ سيعود تطبيق حظر المقبرة عليه عند تطابق البصمة.')){ return; }
    $.post('addons/finger_print/system/action.php', {fp_remove_exception: 1, exception_id: id, token: utk}, function(response){
        if(response == 1){ callSaved('تم إلغاء الاستثناء', 1); $('.exception' + id).fadeOut('fast'); }
        else { callSaved(system.error, 3); }
    });
};

delFingerUser = function(id){
    if(!confirm('هل تريد فك حظر هذه البصمة من المقبرة؟')){ return; }
    $.post('addons/finger_print/system/action.php', {fp_unban: 1, finger_id: id, token: utk}, function(response){
        if(response == 1){ callSaved('تم رفع البصمة من المقبرة. يمكنك إرسالها إليها مرة أخرى من قائمة العضو.', 1); $('.finger' + id).fadeOut('fast'); }
        else { callSaved(system.error, 3); }
    });
};
releaseFingerprintJail = function(id){
    if(!confirm('هل تريد فك السجن عن هذه البصمة وإخراج الحسابات المرتبطة بها؟')){ return; }
    $.post('addons/finger_print/system/action.php', {fp_release_jail: 1, jail_id: id, token: utk}, function(response){
        if(response == 1){ callSaved('تم فك السجن', 1); $('.jail' + id).fadeOut('fast'); }
        else { callSaved(system.error, 3); }
    });
};
</script>
<?php } ?>
<script data-cfasync="false" src="addons/finger_print/system/fingerprint2.min.js"></script>
<script data-cfasync="false" type="text/javascript">
(function(){
    if(typeof Fingerprint2 === 'undefined' || typeof utk === 'undefined'){ return; }
    function identifyFingerprint(){
        try {
            new Fingerprint2().get(function(result){
                if(!result){ return; }
                $.ajax({
                    type: 'POST',
                    url: 'addons/finger_print/system/identify.php',
                    data: {token: utk, fingerprint: result},
                    dataType: 'json',
                    success: function(response){
                        if(!response || !response.status){ return; }
                        if(response.status === 'cemetery'){
                            document.body.innerHTML = '<div style="max-width:520px;margin:60px auto;padding:25px;text-align:center;background:#202327;color:#fff;border-radius:12px;font:16px/2 Arial"><h2 style="color:#ff6868">تم منع الدخول</h2><p>بصمة هذا المتصفح موجودة في المقبرة.</p><p>يرجى التواصل مع الإدارة عند الاعتقاد بوجود خطأ.</p></div>';
                            return;
                        }
                        if(response.status === 'jail'){
                            var currentRoom = (typeof user_room !== 'undefined') ? parseInt(user_room, 10) : 0;
                            if(currentRoom !== parseInt(response.room, 10)){
                                window.location.reload();
                            }
                        }
                    }
                });
            });
        } catch(e) {}
    }
    // Start as soon as the add-on script is loaded so the server learns the
    // browser fingerprint before the member has time to navigate elsewhere.
    if(document.readyState === 'loading'){
        document.addEventListener('DOMContentLoaded', identifyFingerprint, {once:true});
    }
    else {
        identifyFingerprint();
    }
})();
</script>
