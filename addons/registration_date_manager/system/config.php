<?php
$load_addons = 'registration_date_manager';
require_once __DIR__ . '/../../../system/config_addons.php';
if(!canManageAddons() || (int)$data['user_rank'] < 90){ die(); }
?>
<div class="page_full" dir="rtl">
    <?php echo elementTitle('تغيير تاريخ تسجيل العضو', 'loadL(\'admin/setting_addons.php\');'); ?>
    <div class="page_element">
        <div class="config_section">
            <p class="label">البحث عن العضو</p>
            <div class="setting_element">
                <input id="rdm_lookup" class="full_input" type="text" maxlength="190" placeholder="اسم العضو أو البريد الإلكتروني أو رقم العضوية" />
            </div>
            <button type="button" class="reg_button theme_btn" onclick="rdmSearch()"><i class="fa fa-search"></i> بحث</button>
            <div id="rdm_results" class="tmargin10"></div>
        </div>
        <div class="config_section" id="rdm_editor" style="display:none">
            <p class="label" id="rdm_member_title">بيانات العضو</p>
            <input type="hidden" id="rdm_user_id" value="0" />
            <div class="setting_element"><p class="label">تاريخ التسجيل الجديد</p><input class="full_input" id="rdm_join_date" type="datetime-local" /></div>
            <div class="setting_element"><p class="label">سبب التعديل (اختياري)</p><input class="full_input" id="rdm_reason" type="text" maxlength="255" /></div>
            <p class="sub_text">هذا يغيّر تاريخ انضمام الحساب الأصلي في الشات، وليس تاريخ اشتراك رتبة أو إطار. يمكنك اختيار تاريخ سابق أو تاريخ مستقبلي.</p>
            <button type="button" class="reg_button theme_btn" onclick="rdmSave()"><i class="fa fa-save"></i> حفظ تاريخ التسجيل</button>
        </div>
        <div class="config_section">
            <p class="label">سجل تغييرات تاريخ التسجيل</p>
            <div id="rdm_audit"><button type="button" class="reg_button default_btn" onclick="rdmLoadAudit()">عرض السجل</button></div>
        </div>
    </div>
</div>
<script data-cfasync="false">
(function($){
    function esc(v){return $('<div>').text(v == null ? '' : String(v)).html();}
    function msg(ok,text){ if(ok){callSuccess(text||'تم الحفظ');}else{callError(text||'تعذر تنفيذ العملية');} }
    window.rdmSearch=function(){
        var q=$('#rdm_lookup').val().trim();
        if(!q){msg(false,'أدخل اسم العضو أو بريده أو رقمه.');return;}
        $.post('addons/registration_date_manager/system/action.php',{action:'search',q:q,token:utk},function(r){
            if(!r||!r.ok){$('#rdm_results').text(r&&r.message?r.message:'لم يتم العثور على نتيجة.');return;}
            var html='';(r.users||[]).forEach(function(u){html+='<div class="sub_list_item blisting"><div class="sub_list_name"><b>'+esc(u.name)+'</b><div class="sub_text">'+esc(u.email)+' · #'+u.id+' · التسجيل الحالي: '+esc(u.join_text)+'</div></div><button type="button" class="button theme_btn" data-user="'+u.id+'">اختيار</button></div>';});
            $('#rdm_results').html(html||'لا توجد نتائج.');
        },'json').fail(function(){msg(false,'تعذر الاتصال بالخادم.');});
    };
    $('#rdm_results').on('click','button[data-user]',function(){
        var id=parseInt($(this).attr('data-user'),10)||0;
        $.post('addons/registration_date_manager/system/action.php',{action:'get',user_id:id,token:utk},function(r){
            if(!r||!r.ok){msg(false,r&&r.message);return;}
            $('#rdm_user_id').val(r.user.id);$('#rdm_member_title').text('تعديل تاريخ تسجيل: '+r.user.name+' (#'+r.user.id+')');
            $('#rdm_join_date').val(r.user.join_local);$('#rdm_reason').val('');$('#rdm_editor').show();
        },'json').fail(function(){msg(false,'تعذر تحميل بيانات العضو.');});
    });
    window.rdmSave=function(){
        var id=parseInt($('#rdm_user_id').val(),10)||0, date=$('#rdm_join_date').val();
        if(!id||!date){msg(false,'اختر العضو والتاريخ أولاً.');return;}
        $.post('addons/registration_date_manager/system/action.php',{action:'save',user_id:id,join_date:date,reason:$('#rdm_reason').val(),token:utk},function(r){
            msg(!!(r&&r.ok),r&&r.message);if(r&&r.ok){rdmSearch();rdmLoadAudit();}
        },'json').fail(function(){msg(false,'تعذر حفظ التاريخ.');});
    };
    window.rdmLoadAudit=function(){
        $.post('addons/registration_date_manager/system/action.php',{action:'audit',token:utk},function(r){
            if(!r||!r.ok){$('#rdm_audit').text(r&&r.message?r.message:'تعذر تحميل السجل.');return;}
            var html='<div style="overflow-x:auto"><table class="table" style="width:100%"><thead><tr><th>العضو</th><th>التاريخ السابق</th><th>الجديد</th><th>الإداري</th><th>السبب</th></tr></thead><tbody>';
            (r.rows||[]).forEach(function(x){html+='<tr><td>'+esc(x.target_name)+' (#'+x.target_id+')</td><td>'+esc(x.old_text)+'</td><td>'+esc(x.new_text)+'</td><td>'+esc(x.admin_name)+'</td><td>'+esc(x.reason)+'</td></tr>';});
            html+='</tbody></table></div><button type="button" class="reg_button delete_btn" onclick="rdmClearAudit()">مسح السجل</button>';
            $('#rdm_audit').html(html);
        },'json').fail(function(){msg(false,'تعذر تحميل السجل.');});
    };
    window.rdmClearAudit=function(){if(!confirm('مسح سجل تغييرات تاريخ التسجيل؟'))return;$.post('addons/registration_date_manager/system/action.php',{action:'clear_audit',token:utk},function(r){msg(!!(r&&r.ok),r&&r.message);if(r&&r.ok)rdmLoadAudit();},'json');};
})(jQuery);
</script>
