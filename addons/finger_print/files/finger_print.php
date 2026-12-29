<?php
if (function_exists('fpAddonIsActive') && fpAddonIsActive() && function_exists('fpCanManageAction') && (fpCanManageAction('cemetery_ban') || fpCanManageAction('cemetery_unban') || fpCanManageAction('exception_manage') || fpCanManageAction('jail') || fpCanManageAction('jail_release'))) {
?>
<script data-cfasync="false" type="text/javascript">
$(document).ready(function(){
    var items = '';
    <?php if (fpCanManageAction('cemetery_ban')) { ?>
    items += "<div data='' onclick='fpOpenSanctionModal(this, \"cemetery\")' class='avset avitem avfinger'><span class='list_icon'><i class='fa fa-ban error'></i></span>إرسال إلى المقبرة</div>";
    <?php } if (fpCanManageAction('jail')) { ?>
    items += "<div data='' onclick='fpOpenSanctionModal(this, \"jail\")' class='avset avitem avfinger'><span class='list_icon'><i class='fa fa-lock warning'></i></span>إرسال إلى السجن</div>";
    <?php } if (fpCanManageAction('exception_manage')) { ?>
    items += "<div data='' onclick='addFingerprintException(this)' class='avset avitem avfinger'><span class='list_icon'><i class='fa fa-user-check success'></i></span>استثناء الحساب من المقبرة</div>";
    items += "<div onclick='showFingerprintExceptions()' class='avset avitem avfinger'><span class='list_icon'><i class='fa fa-list'></i></span>إدارة الاستثناءات</div>";
    <?php } if (fpCanManageAction('cemetery_unban')) { ?>
    items += "<div onclick='showFingerBanned()' class='avset avitem avfinger'><span class='list_icon'><i class='fa fa-unlock'></i></span>إدارة حجب المقبرة</div>";
    <?php } if (fpCanManageAction('jail_release')) { ?>
    items += "<div onclick='showFingerprintJail()' class='avset avitem avfinger'><span class='list_icon'><i class='fa fa-unlock-alt'></i></span>إدارة السجن</div>";
    <?php } ?>
    if(items !== '') { $(".avstaff").append(items); }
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
    var target = parseInt($(source).attr('data-target-id') || $(source).attr('data'), 10);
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
            callSaved(type === 'cemetery' ? 'تم إرسال البصمة إلى المقبرة وتفعيل مدة الحظر' : 'تم إرسال العضو إلى السجن ونقل الحسابات المرتبطة بالبصمة إلى روم السجن', 1);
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
    if(!confirm('هل تريد فك حجب هذه البصمة من المقبرة؟')){ return; }
    $.post('addons/finger_print/system/action.php', {fp_unban: 1, finger_id: id, token: utk}, function(response){
        if(response == 1){ callSaved('تم فك حجب البصمة من المقبرة. يمكنك إرسالها إليها مرة أخرى من قائمة العضو.', 1); $('.finger' + id).fadeOut('fast'); }
        else { callSaved(system.error, 3); }
    });
};
releaseFingerprintJail = function(id){
    if(!confirm('هل تريد فك سجن العضو وإخراج الحسابات المرتبطة بالبصمة؟')){ return; }
    $.post('addons/finger_print/system/action.php', {fp_release_jail: 1, jail_id: id, token: utk}, function(response){
        if(response == 1){ callSaved('تم فك سجن العضو', 1); $('.jail' + id).fadeOut('fast'); }
        else { callSaved(system.error, 3); }
    });
};
</script>
<?php } ?>
<script data-cfasync="false" type="text/javascript">
window.fpShowCemeteryBlockedPage = function(html){
    if (!html) { return; }
    document.body.innerHTML = html;
    document.documentElement.lang = 'ar';
    document.documentElement.dir = 'rtl';
    document.body.style.margin = '0';
    document.body.style.minHeight = '100vh';
    document.body.style.background = '#15181c';
};
window.fpOpenCemeteryContact = function(){
    var modal = document.getElementById('fp_cemetery_contact_modal');
    if (modal) { modal.style.display = 'flex'; }
};
window.fpCloseCemeteryContact = function(){
    var modal = document.getElementById('fp_cemetery_contact_modal');
    if (modal) { modal.style.display = 'none'; }
};
window.fpSubmitCemeteryContact = function(){
    var reason = $.trim($('#fp_cemetery_reason').val() || '');
    var message = $.trim($('#fp_cemetery_message').val() || '');
    var button = $('#fp_cemetery_contact_send');
    var status = $('#fp_cemetery_contact_status');
    if (!reason || !message) {
        status.text('اكتب سبب التواصل وتفاصيل الرسالة أولاً.').css('color','#ffb45d').show();
        return;
    }
    button.prop('disabled', true).text('جارٍ الإرسال...');
    $.post('addons/finger_print/system/cemetery_contact.php', {
        token: (typeof utk !== 'undefined' ? utk : ''),
        fp_cemetery_contact: 1,
        reason: reason,
        message: message
    }, function(response){
        if (String(response).trim() === '1') {
            status.text('تم إرسال رسالتك إلى إدارة الشات بنجاح.').css('color','#79d69a').show();
            $('#fp_cemetery_reason, #fp_cemetery_message').val('');
            button.text('تم الإرسال');
        } else {
            status.text('تعذر إرسال الرسالة. حاول مرة أخرى.').css('color','#ff8b8b').show();
            button.prop('disabled', false).text('إرسال إلى الإدارة');
        }
    }).fail(function(){
        status.text('تعذر الاتصال بخدمة التواصل. حاول مرة أخرى.').css('color','#ff8b8b').show();
        button.prop('disabled', false).text('إرسال إلى الإدارة');
    });
};
$(document).ajaxComplete(function(event, xhr){
    try {
        if (!xhr || !xhr.getResponseHeader) { return; }
        if (xhr.getResponseHeader('X-FP-Jail-Restricted') === '1') {
            if (typeof callSaved === 'function') { callSaved('أنت مسجون، هذه الخدمة مقيدة ولا يمكنك تنفيذ هذا الإجراء.', 3); }
        } else if (xhr.getResponseHeader('X-FP-Fingerprint-Missing') === '1') {
            if (typeof callSaved === 'function') { callSaved('جارٍ التحقق من بصمة الجهاز، أعد المحاولة بعد اكتمال التحقق.', 2); }
        }
    } catch(e) {}
});
</script>
<script data-cfasync="false" src="addons/finger_print/system/fingerprint2.min.js"></script>
<script data-cfasync="false" type="text/javascript">
(function(){
    if (typeof Fingerprint2 === 'undefined' || typeof utk === 'undefined') { return; }

    function fnvPair(value){
        var a = 2166136261, b = 3339675911;
        value = String(value || '');
        for (var i = 0; i < value.length; i++) {
            var code = value.charCodeAt(i);
            a = Math.imul(a ^ code, 16777619) >>> 0;
            b = Math.imul(b ^ (code + i), 2246822519) >>> 0;
        }
        return ('00000000' + a.toString(16)).slice(-8) + ('00000000' + b.toString(16)).slice(-8);
    }

    function canvasSignature(){
        try {
            var canvas = document.createElement('canvas');
            canvas.width = 260;
            canvas.height = 54;
            var context = canvas.getContext('2d');
            if (!context) { return ''; }
            context.textBaseline = 'top';
            context.font = '14px Arial';
            context.fillStyle = '#1769aa';
            context.fillRect(7, 5, 90, 24);
            context.fillStyle = '#f2c14e';
            context.fillText('CodyChat device check 42', 4, 30);
            context.strokeStyle = '#b34c68';
            context.beginPath();
            context.arc(180, 24, 16, 0, Math.PI * 2, true);
            context.stroke();
            return fnvPair(canvas.toDataURL());
        } catch(e) { return ''; }
    }

    function webglSignature(){
        try {
            var canvas = document.createElement('canvas');
            var gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
            if (!gl) { return ''; }
            var extension = gl.getExtension('WEBGL_debug_renderer_info');
            var vendor = extension ? gl.getParameter(extension.UNMASKED_VENDOR_WEBGL) : gl.getParameter(gl.VENDOR);
            var renderer = extension ? gl.getParameter(extension.UNMASKED_RENDERER_WEBGL) : gl.getParameter(gl.RENDERER);
            return String(vendor || '').slice(0, 100) + '|' + String(renderer || '').slice(0, 160);
        } catch(e) { return ''; }
    }

    function highEntropyHints(){
        if (navigator.userAgentData && typeof navigator.userAgentData.getHighEntropyValues === 'function') {
            return navigator.userAgentData.getHighEntropyValues(['architecture','bitness','model','platform']).then(function(value){ return value || {}; }).catch(function(){ return {}; });
        }
        return Promise.resolve({});
    }

    function collectDeviceSignals(){
        return highEntropyHints().then(function(hints){
            var screenData = window.screen || {};
            var timezone = '';
            try { timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch(e) {}
            var platform = hints.platform || navigator.platform || '';
            var languages = Array.isArray(navigator.languages) ? navigator.languages.slice(0, 4).join(',') : '';
            return {
                platform: String(platform).slice(0, 80),
                language: String(navigator.language || '').slice(0, 40),
                languages: languages,
                timezone: String(timezone).slice(0, 80),
                hardware: String(navigator.hardwareConcurrency || ''),
                memory: String(navigator.deviceMemory || ''),
                touch: String(navigator.maxTouchPoints || 0),
                screen: [screenData.width || 0, screenData.height || 0, screenData.availWidth || 0, screenData.availHeight || 0].join('x'),
                pixel_ratio: String(window.devicePixelRatio || 1),
                color_depth: String(screenData.colorDepth || screenData.pixelDepth || ''),
                webgl: webglSignature(),
                canvas: canvasSignature(),
                architecture: String(hints.architecture || '').slice(0, 40),
                bitness: String(hints.bitness || '').slice(0, 20),
                model: String(hints.model || '').slice(0, 80),
                mobile: String(!!(navigator.userAgentData && navigator.userAgentData.mobile))
            };
        });
    }

    function identifyFingerprint(){
        try {
            new Fingerprint2().get(function(legacyFingerprint){
                if (!legacyFingerprint) { return; }
                collectDeviceSignals().then(function(signals){
                    $.ajax({
                        type: 'POST',
                        url: 'addons/finger_print/system/identify.php',
                        data: {
                            token: utk,
                            fingerprint: legacyFingerprint,
                            legacy_fingerprint: legacyFingerprint,
                            device_signals: JSON.stringify(signals || {})
                        },
                        dataType: 'json',
                        success: function(response){
                            if (!response || !response.status) { return; }
                            if (response.status === 'cemetery') {
                                if (response.html && typeof window.fpShowCemeteryBlockedPage === 'function') {
                                    window.fpShowCemeteryBlockedPage(response.html);
                                }
                                return;
                            }
                            if (response.status === 'jail') {
                                var currentRoom = (typeof user_room !== 'undefined') ? parseInt(user_room, 10) : 0;
                                if (currentRoom !== parseInt(response.room, 10)) { window.location.reload(); }
                            }
                        },
                        error: function(){
                            if (typeof callSaved === 'function') { callSaved('تعذر التحقق من بصمة الجهاز. أعد تحميل الصفحة.', 3); }
                        }
                    });
                }).catch(function(){
                    $.post('addons/finger_print/system/identify.php', {token:utk, fingerprint:legacyFingerprint, legacy_fingerprint:legacyFingerprint}, function(response){
                        if (response && response.status === 'cemetery' && response.html) { window.fpShowCemeteryBlockedPage(response.html); }
                        if (response && response.status === 'jail') { window.location.reload(); }
                    }, 'json');
                });
            });
        } catch(e) {}
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', identifyFingerprint, {once:true});
    } else {
        identifyFingerprint();
    }
})();
</script>
