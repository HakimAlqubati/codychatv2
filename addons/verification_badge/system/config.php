<?php
$load_addons='verification_badge';
require_once __DIR__.'/../../../system/config_addons.php';
if(!canManageAddons() || (int)$data['user_rank']<90) die();
require_once __DIR__.'/functions.php';
vbEnsureDisplayColumns();
$types=array();$q=$mysqli->query('SELECT * FROM boom_verification_types ORDER BY sort_order ASC,type_id ASC');if($q)while($r=$q->fetch_assoc())$types[]=$r;
$gallery=array();$dir=BOOM_PATH.'/addons/verification_badge/files/icons';if(is_dir($dir)){foreach(glob($dir.'/*') as $f){$ext=strtolower(pathinfo($f,PATHINFO_EXTENSION));if(in_array($ext,array('png','jpg','jpeg','gif','webp','svg'),true))$gallery[]=basename($f);}}
$settings=array('show_profile'=>1,'show_online'=>1,'show_other'=>1,'show_room_staff'=>1,'show_wall_post'=>1,'show_news'=>1,'show_room_user'=>1,'show_user_list'=>1,'show_user_square'=>1,'show_friend'=>1,'show_user'=>1,'badge_size'=>18);$sq=$mysqli->query('SELECT * FROM boom_verification_settings WHERE setting_id=1');if($sq&&($r=$sq->fetch_assoc()))$settings=array_merge($settings,$r);
$permissionRows=array();$pq=$mysqli->query('SELECT rank_value,allowed_types FROM boom_verification_permissions');if($pq)while($r=$pq->fetch_assoc())$permissionRows[(int)$r['rank_value']]=json_decode($r['allowed_types'],true)?:array();
function vbH($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?>
<div class="page_full" dir="rtl">
 <?php echo elementTitle('علامات توثيق الأعضاء','loadL(\'admin/setting_addons.php\');'); ?>
 <div class="page_element">
  <div class="config_section">
   <p class="label">إنشاء أنواع التوثيق وتعديلها</p>
   <div class="setting_element"><label class="label">اسم النوع</label><input id="vb_type_name" class="full_input" maxlength="80" placeholder="مثال: موثق ذهبي"></div>
   <div class="setting_element"><label class="label">النص الذي يظهر بجانب الشارة</label><input id="vb_label_text" class="full_input" maxlength="80" value="مؤكد" placeholder="مؤكد"></div>
   <div class="setting_element"><label class="label">لون النص</label><input id="vb_label_color" type="color" value="#1877f2"></div>
   <div class="setting_element"><label class="label">موضع الترتيب</label><input id="vb_sort" type="number" min="0" max="999" value="1" class="full_input"></div>
   <div class="setting_element"><label class="label">أيقونة من معرض الإضافة</label><select id="vb_icon" class="full_input"><option value="">بدون أيقونة</option><?php foreach($gallery as $g){ ?><option value="<?php echo vbH($g); ?>"><?php echo vbH($g); ?></option><?php } ?></select></div>
   <div class="setting_element"><label class="label">رفع أيقونة جديدة إلى المعرض</label><input type="file" id="vb_icon_file" accept="image/png,image/jpeg,image/gif,image/webp"></div>
   <button type="button" class="reg_button default_btn" onclick="vbUploadIcon()">رفع الأيقونة</button>
   <input type="hidden" id="vb_type_id" value="0">
   <button type="button" class="reg_button theme_btn" onclick="vbSaveType()"><i class="fa fa-save"></i> حفظ النوع</button>
   <button type="button" class="reg_button default_btn" onclick="vbClearType()">نوع جديد / تفريغ</button>
   <div id="vb_types" class="tmargin10" style="overflow-x:auto">
    <table class="table" style="width:100%"><thead><tr><th>النوع</th><th>النص واللون</th><th>الأيقونة</th><th>الترتيب</th><th>إجراء</th></tr></thead><tbody>
    <?php foreach($types as $t){ ?><tr><td><?php echo vbH($t['type_name']); ?><?php if($t['is_default']){ ?> <small>(افتراضي)</small><?php } ?></td><td><span style="color:<?php echo vbH($t['label_color']); ?>"><?php echo vbH($t['label_text']); ?></span></td><td><?php if($t['icon_file']!==''){ ?><img src="addons/verification_badge/files/icons/<?php echo rawurlencode(basename($t['icon_file'])); ?>" style="width:22px;height:22px;vertical-align:middle" alt=""><?php } ?></td><td><?php echo (int)$t['sort_order']; ?></td><td><button type="button" class="button default_btn" onclick='vbEditType(<?php echo json_encode(array('id'=>(int)$t['type_id'],'name'=>$t['type_name'],'label'=>$t['label_text'],'color'=>$t['label_color'],'icon'=>$t['icon_file'],'sort'=>(int)$t['sort_order']),JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE); ?>)'>تعديل</button> <?php if(!$t['is_default']){ ?><button type="button" class="button delete_btn" onclick="vbDeleteType(<?php echo (int)$t['type_id']; ?>)">حذف</button><?php } ?></td></tr><?php } ?>
    </tbody></table>
   </div>
  </div>
  <div class="config_section">
   <p class="label">صلاحيات التوثيق حسب رتبة الإدارة</p>
   <p class="text_small">حدد أنواع الشارات التي يسمح لكل رتبة بمنحها. المالك برتبة 100 لديه صلاحية كاملة. لا تُمنح الرتبة صلاحية افتراضية حتى تختارها هنا.</p>
   <div style="overflow-x:auto"><table class="table" style="width:100%"><thead><tr><th>الرتبة</th><?php foreach($types as $t){ ?><th><?php echo vbH($t['type_name']); ?></th><?php } ?><th>حفظ</th></tr></thead><tbody>
   <?php foreach(rankList() as $rv){$rv=(int)$rv;if($rv<1||$rv>=100||$rv===69)continue;$allowed=$permissionRows[$rv]??array(); ?><tr><td><?php echo vbH(rankTitle($rv)).' ('.$rv.')'; ?></td><?php foreach($types as $t){ ?><td><input type="checkbox" class="vb_permission" data-rank="<?php echo $rv; ?>" value="<?php echo (int)$t['type_id']; ?>" <?php echo in_array((int)$t['type_id'],array_map('intval',$allowed),true)?'checked':''; ?>></td><?php } ?><td><button type="button" class="button theme_btn" onclick="vbSavePermission(<?php echo $rv; ?>)">حفظ</button></td></tr><?php } ?>
   </tbody></table></div>
  </div>
  <div class="config_section">
   <p class="label">توثيق عضو أو سحب شارة</p>
   <div class="setting_element"><input id="vb_lookup" class="full_input" maxlength="190" placeholder="اسم العضو أو البريد الإلكتروني أو رقم العضوية"></div>
   <button type="button" class="reg_button theme_btn" onclick="vbSearch()"><i class="fa fa-search"></i> بحث</button>
   <div id="vb_results" class="tmargin10"></div>
  </div>
  <div class="config_section">
   <p class="label">أماكن ظهور الشارة وحجمها</p>
   <div class="vb-position-grid">
    <?php foreach(array('profile'=>'الملف الشخصي','online'=>'قائمة المتصلين الأصلية','room_staff'=>'قائمة مشرفي الغرفة','wall_post'=>'منشورات الحائط','news'=>'الأخبار','room_user'=>'قائمة أعضاء الغرفة','user_list'=>'قوائم الأعضاء','user_square'=>'المربعات والصور المصغرة','friend'=>'قائمة الأصدقاء','user'=>'بطاقات الأعضاء الأخرى','other'=>'أي موضع إضافي عام') as $key=>$label){ ?><label class="block"><input type="checkbox" id="vb_show_<?php echo $key; ?>" <?php echo !empty($settings['show_'.$key])?'checked':''; ?>> <?php echo vbH($label); ?></label><?php } ?>
   </div>
   <div class="setting_element"><label class="label">حجم الأيقونة: <span id="vb_size_text"><?php echo (int)$settings['badge_size']; ?></span>px</label><input type="range" id="vb_size" min="12" max="40" value="<?php echo (int)$settings['badge_size']; ?>" oninput="$('#vb_size_text').text(this.value)"></div>
   <button type="button" class="reg_button theme_btn" onclick="vbSaveSettings()">حفظ إعدادات العرض</button>
  </div>
  <div class="config_section">
   <p class="label">سجل عمليات التوثيق</p><div id="vb_audit"><button class="reg_button default_btn" type="button" onclick="vbLoadAudit()">عرض السجل</button></div>
  </div>
 </div>
</div>
<script data-cfasync="false">
(function($){
 function post(action,data,done){data=data||{};data.action=action;data.token=utk;$.post('addons/verification_badge/system/action.php',data,function(r){if(r&&r.ok){if(r.message)callSuccess(r.message);if(done)done(r);}else callError((r&&r.message)||'تعذر تنفيذ العملية.');},'json').fail(function(){callError(system.error);});}
 window.vbClearType=function(){$('#vb_type_id').val(0);$('#vb_type_name').val('');$('#vb_label_text').val('مؤكد');$('#vb_label_color').val('#1877f2');$('#vb_icon').val('');$('#vb_sort').val(1);};
 window.vbEditType=function(t){$('#vb_type_id').val(t.id);$('#vb_type_name').val(t.name);$('#vb_label_text').val(t.label);$('#vb_label_color').val(t.color);$('#vb_icon').val(t.icon);$('#vb_sort').val(t.sort);};
 window.vbSaveType=function(){post('save_type',{type_id:$('#vb_type_id').val(),type_name:$('#vb_type_name').val(),label_text:$('#vb_label_text').val(),label_color:$('#vb_label_color').val(),icon_file:$('#vb_icon').val(),sort_order:$('#vb_sort').val()},function(){loadLob('addons/verification_badge/system/config.php');});};
 window.vbDeleteType=function(id){if(confirm('حذف نوع التوثيق؟'))post('delete_type',{type_id:id},function(){loadLob('addons/verification_badge/system/config.php');});};
 window.vbUploadIcon=function(){var f=$('#vb_icon_file')[0].files[0];if(!f){callError('اختر صورة أولاً.');return;}var fd=new FormData();fd.append('action','upload_icon');fd.append('icon_file',f);fd.append('token',utk);$.ajax({url:'addons/verification_badge/system/action.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json'}).done(function(r){if(!r||!r.ok){callError((r&&r.message)||'فشل الرفع.');return;}callSuccess(r.message);var op=document.createElement('option');op.value=r.icon;op.textContent=r.icon;document.getElementById('vb_icon').appendChild(op);$('#vb_icon').val(r.icon);$('#vb_icon_file').val('');}).fail(function(){callError(system.error);});};
 window.vbSavePermission=function(rank){var ids=[];$('.vb_permission[data-rank="'+rank+'"]:checked').each(function(){ids.push(parseInt(this.value,10));});post('save_permission',{rank_value:rank,allowed_types:JSON.stringify(ids)});};
 window.vbSearch=function(){var q=$('#vb_lookup').val().trim();if(!q){callError('أدخل بيانات البحث.');return;}post('search_user',{q:q},function(r){var esc=function(v){return $('<div>').text(v==null?'':String(v)).html();};var h='<div style="overflow-x:auto"><table class="table" style="width:100%"><thead><tr><th>العضو</th><th>البريد</th><th>الرتبة</th><th>نوع الشارة</th><th>إجراء</th></tr></thead><tbody>';var opts='';$('#vb_types_dummy option').remove();<?php foreach($types as $t){ ?>opts+='<option value="<?php echo (int)$t['type_id']; ?>"><?php echo vbH($t['type_name']); ?></option>';<?php } ?>;(r.users||[]).forEach(function(u){h+='<tr><td>'+esc(u.name)+' (#'+u.id+')</td><td>'+esc(u.email)+'</td><td>'+u.rank+'</td><td><select class="full_input" id="vb_type_for_'+u.id+'">'+opts+'</select></td><td><button class="button theme_btn" type="button" data-vb-grant="'+u.id+'">منح</button> <button class="button delete_btn" type="button" data-vb-revoke="'+u.id+'">سحب</button></td></tr>';});h+='</tbody></table></div>';$('#vb_results').html(h||'لا توجد نتائج.');});};
 $(document).off('click.vbGrant','[data-vb-grant]').on('click.vbGrant','[data-vb-grant]',function(){var id=parseInt($(this).attr('data-vb-grant'),10)||0;var type=parseInt($('#vb_type_for_'+id).val(),10)||0;post('assign',{user_id:id,type_id:type});});
 $(document).off('click.vbRevoke','[data-vb-revoke]').on('click.vbRevoke','[data-vb-revoke]',function(){var id=parseInt($(this).attr('data-vb-revoke'),10)||0;if(confirm('سحب التوثيق عن هذا العضو؟'))post('revoke',{user_id:id});});
 window.vbSaveSettings=function(){var d={badge_size:$('#vb_size').val()};['profile','online','other','room_staff','wall_post','news','room_user','user_list','user_square','friend','user'].forEach(function(k){d['show_'+k]=$('#vb_show_'+k).is(':checked')?1:0;});post('save_settings',d);};
 window.vbLoadAudit=function(){post('audit',{},function(r){var esc=function(v){return $('<div>').text(v==null?'':String(v)).html();};var h='<div style="overflow-x:auto"><table class="table" style="width:100%"><thead><tr><th>التاريخ</th><th>الإداري</th><th>العضو</th><th>العملية</th><th>التفاصيل</th></tr></thead><tbody>';(r.rows||[]).forEach(function(x){h+='<tr><td>'+esc(x.date)+'</td><td>'+esc(x.admin)+'</td><td>'+esc(x.target)+'</td><td>'+esc(x.action)+'</td><td>'+esc(x.details)+'</td></tr>';});h+='</tbody></table></div><button class="reg_button delete_btn" type="button" onclick="vbClearAudit()">مسح السجل</button>';$('#vb_audit').html(h);});};
 window.vbClearAudit=function(){if(confirm('مسح سجل التوثيق نهائياً؟'))post('clear_audit',{},function(){vbLoadAudit();});};
})(jQuery);
</script>
