<?php
$load_addons = 'DSG_Admin_User_Manager';
require_once('../../../system/config_addons.php');
if(!canManageAddons()){
    die();
}
include(addonsLang('DSG_Admin_User_Manager'));
$walletEnabled = isset($setting['use_wallet']) && (int)$setting['use_wallet'] === 1;
$levelEnabled = isset($setting['use_level']) && (int)$setting['use_level'] === 1;
$likesEnabled = isset($setting['use_like']) && (int)$setting['use_like'] === 1;
$likesTableReady = dsgAdminTableExists('boom_dsg_admin_likes');
$logsTableReady = dsgAdminTableExists('boom_dsg_user_manager_logs');
?>
<div class="page_full" dir="rtl">
    <?php echo elementTitle($addons['addons'], 'loadLob(\'admin/setting_addons.php\');'); ?>
    <div class="page_element">
        <div class="setting_element">
            <p class="label">حالة الأنظمة المرتبطة</p>
            <div class="text_small">المحفظة: <?php echo $walletEnabled ? '<span class="success">مفعّلة</span>' : '<span class="error">متوقفة</span>'; ?></div>
            <div class="text_small">المستويات: <?php echo $levelEnabled ? '<span class="success">مفعّلة</span>' : '<span class="error">متوقفة</span>'; ?></div>
            <div class="text_small">إعجابات الملفات الشخصية: <?php echo $likesEnabled ? '<span class="success">مفعّلة</span>' : '<span class="error">متوقفة</span>'; ?></div>
            <div class="text_small">جدول الإعجابات الإدارية: <?php echo $likesTableReady ? '<span class="success">جاهز</span>' : '<span class="error">غير موجود؛ اضغط زر التهيئة أدناه</span>'; ?></div>
            <div class="text_small">سجل التعديلات: <?php echo $logsTableReady ? '<span class="success">جاهز</span>' : '<span class="error">غير موجود؛ اضغط زر التهيئة أدناه</span>'; ?></div>
            <?php if(!$likesTableReady || !$logsTableReady){ ?><button type="button" class="reg_button theme_btn tmargin10" onclick="dsgUpgradeManagerSchema()"><i class="fa fa-database"></i> تهيئة / ترقية قاعدة بيانات الإضافة</button><?php } ?>
            <p class="text_small">الإعجابات التي تمنحها الإدارة تحفظ بشكل مستقل عن الإعجابات الطبيعية وعن الإعجابات المشتراة من متجر المشتريات.</p>
        </div>

        <div class="setting_element">
            <p class="label">البحث عن عضو لإدارة بياناته</p>
            <input id="dsg_member_lookup" class="full_input" type="text" maxlength="190" placeholder="اسم العضو أو البريد الإلكتروني أو رقم العضوية">
            <button type="button" class="reg_button theme_btn tmargin10" onclick="dsgSearchManagedUsers()"><i class="fa fa-search"></i> بحث</button>
            <div id="dsg_member_results" class="tmargin10"></div>
            <p class="text_small">تظهر الحسابات التي تسمح صلاحياتك بتعديلها فقط. التعديل يشمل المستوى والذهب والياقوت والإعجابات بحسب الأنظمة المفعلة.</p>
        </div>

        <div class="setting_element">
            <p class="label">أقل رتبة لاستخدام إدارة الأعضاء</p>
            <select id="set_DSG_Admin_User_Manager_access" class="selectit">
                <?php echo listRank($addons['addons_access']); ?>
            </select>
        </div>
        <div class="setting_element">
            <button onclick="saveDSGAdminManagerSettings();" type="button" class="reg_button theme_btn"><i class="fa fa-save"></i> حفظ الإعدادات</button>
        </div>
        <div class="setting_element">
            <p class="text_small">تُطبّق قواعد CodyChat الأصلية: لا يستطيع الموظف تعديل حساب برتبة مساوية أو أعلى من رتبته، ولا يمكن تعديل الحسابات الضيف أو الآلية أو المحمية.</p>
        </div>
    </div>
</div>
<script data-cfasync="false" type="text/javascript">
window.dsgUpgradeManagerSchema = function(){
    if(!confirm('هل تريد تهيئة جداول الإضافة أو ترقيتها الآن؟')) return;
    $.post('addons/DSG_Admin_User_Manager/system/action.php', {
        action: 'upgrade_schema',
        token: utk
    }, function(response){
        var result = response;
        try { if(typeof response === 'string'){ result = JSON.parse(response); } } catch(e) { result = null; }
        if(result && result.code == 1){
            callSuccess(result.message || 'تمت تهيئة قاعدة البيانات.');
            configAddons('DSG_Admin_User_Manager');
        } else {
            callError((result && result.error) || 'تعذر تهيئة قاعدة البيانات.');
        }
    }, 'json').fail(function(){ callError('تعذر الاتصال بالخادم.'); });
};

window.dsgSearchManagedUsers = function(){
    var query = $('#dsg_member_lookup').val().trim();
    if(!query){ callError('أدخل اسم العضو أو بريده أو رقمه.'); return; }
    $.post('addons/DSG_Admin_User_Manager/system/action.php', {action:'search_user', query:query, token:utk}, function(response){
        var result=response; try{ if(typeof response==='string') result=JSON.parse(response); }catch(e){ result=null; }
        if(!result || result.code != 1){ $('#dsg_member_results').text((result&&result.error)||'تعذر البحث.'); return; }
        var users=result.users||[];
        if(!users.length){ $('#dsg_member_results').text('لا توجد حسابات قابلة للتعديل تطابق البحث.'); return; }
        var html='<div style="overflow-x:auto"><table class="table" style="width:100%"><thead><tr><th>العضو</th><th>البريد الإلكتروني</th><th>الرتبة</th><th>إجراء</th></tr></thead><tbody>';
        users.forEach(function(u){
            var esc=function(v){return $('<div>').text(v==null?'':String(v)).html();};
            html+='<tr><td>'+esc(u.name)+' (#'+u.id+')</td><td>'+esc(u.email)+'</td><td>'+u.rank+'</td><td><button type="button" class="button theme_btn" data-dsg-open-user="'+u.id+'">إدارة</button></td></tr>';
        });
        html+='</tbody></table></div>'; $('#dsg_member_results').html(html);
    },'json').fail(function(){ callError('تعذر الاتصال بالخادم.'); });
};
$(document).off('click.dsgOpenFromSearch','[data-dsg-open-user]').on('click.dsgOpenFromSearch','[data-dsg-open-user]',function(){
    var id=parseInt($(this).attr('data-dsg-open-user'),10)||0; if(!id)return;
    $.post('addons/DSG_Admin_User_Manager/system/edituser_simple.php',{target:id,token:utk},function(markup){showModal(markup,560);}).fail(function(){callError('تعذر فتح بيانات العضو.');});
});

window.saveDSGAdminManagerSettings = function(){
    $.post('addons/DSG_Admin_User_Manager/system/action.php', {
        set_DSG_Admin_User_Manager_access: $('#set_DSG_Admin_User_Manager_access').val(),
        token: utk
    }, function(response){
        var result = response;
        try { if(typeof response === 'string'){ result = JSON.parse(response); } } catch(e) { result = null; }
        if(result && result.code == 1){
            callSuccess(result.message || 'تم حفظ الإعدادات.');
        } else {
            callError((result && result.error) || 'تعذر حفظ الإعدادات.');
        }
    }).fail(function(){ callError('تعذر الاتصال بالخادم.'); });
};
</script>
