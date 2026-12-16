<?php if(!defined('BOOM')){ die(); } ?>
<style>
.rdm_profile_edit_btn{display:inline-flex;align-items:center;justify-content:center;width:25px;height:25px;margin:0 5px;border:1px solid currentColor;border-radius:4px;background:transparent;color:inherit;vertical-align:middle;cursor:pointer;padding:0;line-height:1}
.rdm_profile_edit_btn i{font-size:12px}
.rdm_editor_card{display:flex;align-items:center;gap:10px;min-width:0;flex-wrap:wrap}
.rdm_editor_card img{width:48px;height:48px;object-fit:cover;border-radius:50%;flex:0 0 48px}
.rdm_editor_details{min-width:0;overflow-wrap:anywhere;flex:1 1 180px}
.rdm_editor_date{width:100%;max-width:100%;min-height:42px;box-sizing:border-box}
.rdm_editor_actions{display:flex;gap:8px;flex-wrap:wrap}
.rdm_editor_actions .reg_button{flex:1 1 130px;min-width:0}
.rdm_editor_body{box-sizing:border-box}
@media (max-width:480px){.rdm_editor_actions .reg_button{flex-basis:100%;width:100%}.rdm_editor_card img{width:42px;height:42px;flex-basis:42px}}
</style>
<script data-cfasync="false">
(function($){
    'use strict';

    function esc(v){ return $('<div>').text(v == null ? '' : String(v)).html(); }
    function notify(ok, message){
        if(ok && typeof callSuccess === 'function'){ callSuccess(message || 'تم الحفظ'); }
        else if(!ok && typeof callError === 'function'){ callError(message || 'تعذر تنفيذ العملية'); }
    }

    window.rdmRenderMemberCard = function(u){
        var avatar = esc(u.avatar_url || 'default_images/avatar/default_avatar.png');
        var name = esc(u.name || '');
        var email = esc(u.email || '');
        return '<div class="rdm_editor_card"><img src="'+avatar+'" alt=""><div class="rdm_editor_details"><b>'+name+'</b><div class="sub_text">#'+parseInt(u.id,10)+' · '+email+' · الرتبة '+parseInt(u.rank,10)+' · تاريخ الانضمام: '+esc(u.join_text || u.join_date || '')+'</div></div></div>';
    };

    function buildEditor(u, source){
        var id = parseInt(u.id,10) || 0;
        var date = String(u.join_date || u.join_text || '');
        return '<div class="modal_content rdm_editor_body">' +
            '<div class="modal_close close_modal" role="button" tabindex="0" aria-label="إغلاق"><div class="bcell_mid"><i class="fa fa-times"></i></div></div>' +
            '<div class="modal_title">تعديل تاريخ الانضمام</div>' +
            '<div class="sub_list_item blisting">'+window.rdmRenderMemberCard(u)+'</div>' +
            '<div class="setting_element tmargin15">' +
                '<label class="label" for="rdm_join_date">تاريخ الانضمام</label>' +
                '<input class="full_input rdm_editor_date" id="rdm_join_date" type="date" inputmode="numeric" value="'+esc(date)+'" />' +
                '<div class="sub_text">اختر اليوم والشهر والسنة. يمكن اختيار تاريخ سابق أو مستقبلي.</div>' +
            '</div>' +
            '<div class="modal_control rdm_editor_actions">' +
                '<button type="button" class="reg_button theme_btn" id="rdm_save" data-user-id="'+id+'" data-source="'+(source === 'profile' ? 'profile' : 'admin')+'"><i class="fa fa-save"></i> حفظ التاريخ</button>' +
                '<button type="button" class="reg_button default_btn close_modal">إلغاء</button>' +
            '</div>' +
        '</div>';
    }

    window.rdmOpenDateEditor = function(id, source){
        id = parseInt(id,10) || 0;
        source = source === 'profile' ? 'profile' : 'admin';
        if(!id){ notify(false, 'معرف العضو غير صالح.'); return; }
        $.post('addons/registration_date_manager/system/action.php', {
            action:'get', user_id:id, source:source, token:window.utk
        }, function(r){
            if(!r || !r.ok){ notify(false, r && r.message); return; }
            if(typeof window.overEmptyModal !== 'function'){
                notify(false, 'نافذة الشات غير متاحة حالياً. حدّث الصفحة وحاول مرة أخرى.');
                return;
            }
            window.overEmptyModal(buildEditor(r.user, source), 520);
        }, 'json').fail(function(){ notify(false, 'تعذر تحميل بيانات العضو.'); });
    };

    $(document).off('click.rdmProfileEdit', '[data-rdm-profile-edit]').on('click.rdmProfileEdit', '[data-rdm-profile-edit]', function(e){
        e.preventDefault(); e.stopPropagation();
        window.rdmOpenDateEditor($(this).attr('data-rdm-profile-edit'), 'profile');
    });
    $(document).off('click.rdmAdminEdit', '[data-rdm-admin-edit]').on('click.rdmAdminEdit', '[data-rdm-admin-edit]', function(e){
        e.preventDefault(); e.stopPropagation();
        window.rdmOpenDateEditor($(this).attr('data-rdm-admin-edit'), 'admin');
    });

    $(document).off('click.rdmSave', '#rdm_save').on('click.rdmSave', '#rdm_save', function(e){
        e.preventDefault();
        var button = $(this);
        var id = parseInt(button.attr('data-user-id'),10) || 0;
        var source = button.attr('data-source') === 'profile' ? 'profile' : 'admin';
        var date = String($('#rdm_join_date').val() || '');
        if(!id || !/^\d{4}-\d{2}-\d{2}$/.test(date)){ notify(false, 'اختر تاريخاً صحيحاً للانضمام.'); return; }
        button.prop('disabled', true);
        $.post('addons/registration_date_manager/system/action.php', {
            action:'save', user_id:id, join_date:date, source:source, token:window.utk
        }, function(r){
            if(r && r.ok){
                notify(true, r.message || 'تم حفظ تاريخ الانضمام الجديد.');
                if(typeof window.hideOver === 'function'){ window.hideOver(); }
                if(source === 'profile'){
                    if(typeof window.getProfile === 'function'){
                        window.setTimeout(function(){ window.getProfile(id); }, 180);
                    }
                } else if($('#rdm_search').length){
                    $('#rdm_search').trigger('click');
                }
            } else {
                notify(false, r && r.message);
            }
        }, 'json').fail(function(){ notify(false, 'تعذر حفظ التاريخ.'); }).always(function(){ button.prop('disabled', false); });
    });
})(jQuery);
</script>
