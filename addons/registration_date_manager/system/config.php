<?php
$load_addons = 'registration_date_manager';
require_once __DIR__ . '/../../../system/config_addons.php';
if((int)($data['user_rank'] ?? 0) !== 100 || !canManageAddons()){ die(); }
?>
<div class="page_full" dir="rtl">
    <?php echo elementTitle('تغيير تاريخ انضمام العضو', 'loadL(\'admin/setting_addons.php\');'); ?>
    <div class="page_element">
        <div class="config_section">
            <p class="label">البحث عن حساب العضو — للمالك صاحب الرتبة 100 فقط</p>
            <div class="setting_element">
                <input id="rdm_lookup" class="full_input" type="text" maxlength="190" autocomplete="off" placeholder="البريد الإلكتروني أو معرف العضو أو عنوان IP" />
            </div>
            <button type="button" class="reg_button theme_btn" id="rdm_search"><i class="fa fa-search"></i> بحث</button>
            <div id="rdm_results" class="tmargin10"></div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/editor_modal.php'; ?>
<script data-cfasync="false">
(function($){
    'use strict';
    function notify(ok, message){
        if(ok && typeof callSuccess === 'function'){ callSuccess(message || 'تم الحفظ'); }
        else if(!ok && typeof callError === 'function'){ callError(message || 'تعذر تنفيذ العملية'); }
    }
    $('#rdm_search').off('click.rdmSearch').on('click.rdmSearch', function(){
        var q = $.trim($('#rdm_lookup').val());
        if(!q){ notify(false, 'أدخل البريد الإلكتروني أو المعرف أو عنوان IP.'); return; }
        $('#rdm_results').text('جارٍ البحث...');
        $.post('addons/registration_date_manager/system/action.php', {action:'search', q:q, source:'admin', token:window.utk}, function(r){
            if(!r || !r.ok){ $('#rdm_results').text(r && r.message ? r.message : 'لم يتم العثور على الحساب.'); return; }
            var html = '';
            (r.users || []).forEach(function(u){
                html += '<div class="sub_list_item blisting">'+window.rdmRenderMemberCard(u)+'<button type="button" class="button theme_btn" data-rdm-admin-edit="'+parseInt(u.id,10)+'">تعديل</button></div>';
            });
            $('#rdm_results').html(html || '<div class="sub_text">لا توجد نتائج.</div>');
        }, 'json').fail(function(){ notify(false, 'تعذر الاتصال بالخادم.'); });
    });
    $('#rdm_lookup').off('keydown.rdmSearch').on('keydown.rdmSearch', function(e){
        if(e.key === 'Enter'){ e.preventDefault(); $('#rdm_search').trigger('click'); }
    });
})(jQuery);
</script>
