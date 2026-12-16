<?php
$load_addons='verification_badge';
require_once __DIR__.'/../../../system/config_addons.php';
if(!canManageAddons() || (int)$data['user_rank']<90) die();
require_once __DIR__.'/functions.php';
if(!vbEnsureDisplayColumns()) die();

$types=array();
$typeQuery=$mysqli->query('SELECT * FROM boom_verification_types ORDER BY sort_order ASC,type_id ASC');
if($typeQuery){ while($typeRow=$typeQuery->fetch_assoc()) $types[]=$typeRow; }
$gallery=array();
$iconDir=BOOM_PATH.'/addons/verification_badge/files/icons';
if(is_dir($iconDir)){
 foreach(glob($iconDir.'/*') as $iconPath){
  $ext=strtolower(pathinfo($iconPath,PATHINFO_EXTENSION));
  if(in_array($ext,array('png','jpg','jpeg','gif','webp','svg'),true)) $gallery[]=basename($iconPath);
 }
}
$sizeLocations=array(
 'profile'=>'الملف الشخصي',
 'online'=>'قائمة المتصلين',
 'room_user'=>'الدردشة العامة',
 'news'=>'الأخبار'
);
$settings=array('show_profile'=>1,'show_online'=>1,'show_other'=>1,'show_room_staff'=>1,'show_wall_post'=>1,'show_news'=>1,'show_news_blue'=>1,'show_news_gold'=>1,'show_room_user'=>1,'show_user_list'=>1,'show_user_square'=>1,'show_friend'=>1,'show_user'=>1,'badge_size'=>18);
foreach($sizeLocations as $sizeKey=>$sizeLabel) $settings['size_'.$sizeKey]=18;
$settingsQuery=$mysqli->query('SELECT * FROM boom_verification_settings WHERE setting_id=1 LIMIT 1');
if($settingsQuery && ($settingsRow=$settingsQuery->fetch_assoc())) $settings=array_merge($settings,$settingsRow);

$rankValues=array();
foreach(rankList() as $rankValue){
 $rankValue=(int)$rankValue;
 if($rankValue>=70 && $rankValue<100 && $rankValue!==69) $rankValues[$rankValue]=$rankValue;
}
// Rank 99 is reserved for the delegated owner in this chat setup.
$rankValues[99]=99;
ksort($rankValues,SORT_NUMERIC);
$rankGroups=array();
foreach($rankValues as $rankValue){
 $groupStart=(int)(floor($rankValue/10)*10);
 $rankGroups[$groupStart][]=$rankValue;
}
$rankPermissions=array();
foreach($rankValues as $rankValue) $rankPermissions[$rankValue]=verificationBadgeAllowedTypesForRank($rankValue);
function vbH($value){ return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
?>
<div class="page_full" dir="rtl">
 <?php echo elementTitle('علامات توثيق الأعضاء','loadL(\'admin/setting_addons.php\');'); ?>
 <div class="page_element">
  <div class="config_section">
   <p class="label">إنشاء أنواع التوثيق وتعديلها</p>
   <div class="setting_element"><label class="label">اسم النوع</label><input id="vb_type_name" class="full_input" maxlength="80" placeholder="مثال: موثق ذهبي"></div>
   <input type="hidden" id="vb_label_text" value="مؤكد">
   <p class="text_small">تظهر صورة الشارة الأصلية دون استبدالها برمز آخر. ويظهر اسم نوع التوثيق داخل الملف الشخصي، ولا تظهر كلمة «مؤكد» بجانب الأيقونة.</p>
   <div class="setting_element"><label class="label">لون الشارة</label><input id="vb_label_color" type="color" value="#1877f2"></div>
   <div class="setting_element"><label class="label">موضع الترتيب</label><input id="vb_sort" type="number" min="0" max="999" value="1" class="full_input"></div>
   <div class="setting_element"><label class="label">أيقونة من معرض الإضافة</label><select id="vb_icon" class="full_input"><option value="">اختر صورة الشارة من المعرض</option><?php foreach($gallery as $iconName){ ?><option value="<?php echo vbH($iconName); ?>"><?php echo vbH($iconName); ?></option><?php } ?></select></div>
   <div class="setting_element"><label class="label">رفع أيقونة جديدة إلى المعرض</label><input type="file" id="vb_icon_file" accept="image/png,image/jpeg,image/gif,image/webp"></div>
   <button type="button" class="reg_button default_btn" onclick="vbUploadIcon()">رفع الأيقونة</button>
   <input type="hidden" id="vb_type_id" value="0">
   <button type="button" class="reg_button theme_btn" onclick="vbSaveType()"><i class="fa fa-save"></i> حفظ النوع</button>
   <button type="button" class="reg_button default_btn" onclick="vbClearType()">نوع جديد / تفريغ</button>
   <div id="vb_types" class="tmargin10" style="overflow-x:auto">
    <table class="table" style="width:100%"><thead><tr><th>اسم النوع</th><th>لون الشارة</th><th>الأيقونة</th><th>الترتيب</th><th>إجراء</th></tr></thead><tbody>
    <?php foreach($types as $typeRow){ ?>
     <tr>
      <td><?php echo vbH($typeRow['type_name']); ?><?php if($typeRow['is_default']){ ?> <small>(افتراضي)</small><?php } ?></td>
      <td><span aria-label="لون الشارة" style="display:inline-block;width:14px;height:14px;border-radius:50%;background:<?php echo vbH($typeRow['label_color']); ?>;vertical-align:middle"></span></td>
      <td><?php if($typeRow['icon_file']!==''){ ?><img src="addons/verification_badge/files/icons/<?php echo rawurlencode(basename($typeRow['icon_file'])); ?>" style="width:22px;height:22px;vertical-align:middle" alt=""><?php } ?></td>
      <td><?php echo (int)$typeRow['sort_order']; ?></td>
      <td><button type="button" class="button default_btn" onclick='vbEditType(<?php echo json_encode(array('id'=>(int)$typeRow['type_id'],'name'=>$typeRow['type_name'],'label'=>$typeRow['label_text'],'color'=>$typeRow['label_color'],'icon'=>$typeRow['icon_file'],'sort'=>(int)$typeRow['sort_order']),JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE); ?>)'>تعديل</button> <?php if(!$typeRow['is_default']){ ?><button type="button" class="button delete_btn" onclick="vbDeleteType(<?php echo (int)$typeRow['type_id']; ?>)">حذف</button><?php } ?></td>
     </tr>
    <?php } ?>
    </tbody></table>
   </div>
  </div>

  <div class="config_section">
   <p class="label">صلاحيات الشارات لكل رتبة إدارية</p>
   <p class="text_small">كل رتبة مستقلة تمامًا: فعّل المربع للأزرق أو الذهبي أو أي نوع إضافي. لا تنتقل الصلاحية إلى رتبة أعلى أو أقل. يتغير الإعداد ويحفظ فور الضغط على المربع.</p>
   <div class="vb-rank-groups">
    <?php foreach($rankGroups as $groupStart=>$groupRanks){ $groupEnd=$groupStart+9; ?>
     <details class="vb-rank-group">
      <summary><span>الرتب <?php echo (int)$groupStart; ?>–<?php echo (int)$groupEnd; ?></span><span class="vb-rank-count"><?php echo count($groupRanks); ?> رتبة</span></summary>
      <div class="vb-rank-grid">
       <?php foreach($groupRanks as $rankValue){
        $rankTitleText=($rankValue===99)?'المالك المفوض':rankTitle($rankValue);
        $allowedNow=$rankPermissions[$rankValue];
       ?>
        <div class="vb-rank-card" data-vb-rank="<?php echo (int)$rankValue; ?>">
         <div class="vb-rank-title"><?php echo vbH($rankTitleText); ?> <span>(<?php echo (int)$rankValue; ?>)</span></div>
         <div class="vb-rank-options">
          <?php foreach($types as $typeRow){ $typeId=(int)$typeRow['type_id']; $typeClass=($typeId===1?'blue':($typeId===2?'gold':'custom')); ?>
           <label class="vb-rank-toggle vb-rank-<?php echo $typeClass; ?>">
            <input type="checkbox" class="vb-rank-permission" data-rank="<?php echo (int)$rankValue; ?>" data-type="<?php echo $typeId; ?>" <?php echo in_array($typeId,$allowedNow,true)?'checked':''; ?>>
            <span><?php echo vbH($typeRow['type_name']); ?></span>
           </label>
          <?php } ?>
         </div>
         <div class="vb-rank-save-state" aria-live="polite">كل توثيق مستقل لهذه الرتبة</div>
        </div>
       <?php } ?>
      </div>
     </details>
    <?php } ?>
   </div>
   <div class="vb-owner-permission-note">رتبة 100 (المالك): صلاحيتها كاملة ولا تحتاج إلى تفعيل يدوي. خيار توثيق حسابه الشخصي يبقى داخل ملفه الشخصي فقط.</div>
  </div>

  <div class="config_section">
   <p class="label">توثيق عضو أو سحب شارة</p>
   <div class="setting_element"><input id="vb_lookup" class="full_input" maxlength="190" placeholder="اسم العضو أو البريد الإلكتروني أو رقم العضوية"></div>
   <button type="button" class="reg_button theme_btn" onclick="vbSearch()"><i class="fa fa-search"></i> بحث</button>
   <div id="vb_results" class="tmargin10"></div>
  </div>

  <div class="config_section">
   <p class="label">أماكن ظهور الشارة وحجمها</p>
   <p class="text_small">يمكن تشغيل أو إيقاف الشارة لكل موضع بشكل مستقل. وفي قائمة المتصلين تظهر بين الصورة والاسم، وفي الدردشة العامة بين الرتبة والاسم، وفي الأخبار بين الصورة والاسم، ويظل اسم نوع الشارة ظاهرًا داخل الملف الشخصي.</p>
   <div class="vb-position-grid">
    <?php foreach($sizeLocations as $positionKey=>$positionLabel){ ?>
     <label class="block"><input type="checkbox" id="vb_show_<?php echo vbH($positionKey); ?>" <?php echo !empty($settings['show_'.$positionKey])?'checked':''; ?>> <?php echo vbH($positionLabel); ?></label>
    <?php } ?>
   </div>
   <div class="vb-news-switches">
    <p class="label">التحكم المستقل بشارات الأخبار</p>
    <label class="block"><input type="checkbox" id="vb_show_news_blue" <?php echo !empty($settings['show_news_blue'])?'checked':''; ?>> إظهار شارة «مؤكد أزرق» في الأخبار</label>
    <label class="block"><input type="checkbox" id="vb_show_news_gold" <?php echo !empty($settings['show_news_gold'])?'checked':''; ?>> إظهار شارة «مؤكد ذهبي» في الأخبار</label>
   </div>
   <details class="vb-size-details">
    <summary>تخصيص حجم الشارة لكل موضع بشكل مستقل</summary>
    <div class="vb-size-grid">
     <?php foreach($sizeLocations as $positionKey=>$positionLabel){ $sizeValue=max(12,min(40,(int)($settings['size_'.$positionKey]??$settings['badge_size']??18))); ?>
      <label class="vb-size-control">
       <span><?php echo vbH($positionLabel); ?>: <b id="vb_size_text_<?php echo vbH($positionKey); ?>"><?php echo $sizeValue; ?></b>px</span>
       <input type="range" min="12" max="40" step="1" id="vb_size_<?php echo vbH($positionKey); ?>" value="<?php echo $sizeValue; ?>" oninput="$('#vb_size_text_<?php echo vbH($positionKey); ?>').text(this.value)">
      </label>
     <?php } ?>
    </div>
   </details>
   <button type="button" class="reg_button theme_btn" onclick="vbSaveSettings()">حفظ إعدادات العرض والأحجام</button>
  </div>

  <div class="config_section">
   <p class="label">سجل إعدادات الإضافة</p>
   <p class="text_small">عمليات منح الشارات وسحبها ومصادقة الحساب تظهر في سجلات النظام الرئيسية داخل لوحة التحكم.</p>
   <div id="vb_audit"><button class="reg_button default_btn" type="button" onclick="vbLoadAudit()">عرض السجل</button></div>
  </div>
 </div>
</div>
<style>
.vb-rank-group,.vb-size-details{border:1px solid rgba(130,140,155,.28);border-radius:9px;margin:8px 0;overflow:hidden}
.vb-rank-group>summary,.vb-size-details>summary{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px;cursor:pointer;font-weight:600;list-style:none}
.vb-rank-group>summary::-webkit-details-marker,.vb-size-details>summary::-webkit-details-marker{display:none}
.vb-rank-count{font-size:12px;opacity:.7;font-weight:400}
.vb-rank-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:9px;padding:10px}
.vb-rank-card{border:1px solid rgba(130,140,155,.22);border-radius:8px;padding:10px;min-width:0}
.vb-rank-title{font-weight:700;margin-bottom:9px}
.vb-rank-title span{opacity:.65;font-weight:400}
.vb-rank-options{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.vb-rank-toggle{display:inline-flex;align-items:center;gap:5px;font-size:13px;cursor:pointer}
.vb-rank-blue{color:#1877f2}.vb-rank-gold{color:#b88713}
.vb-rank-save-state{font-size:11px;opacity:.6;margin-top:8px;min-height:14px}
.vb-rank-card.is-saving{opacity:.65;pointer-events:none}
.vb-owner-permission-note{padding:10px 12px;border-radius:8px;background:rgba(120,128,140,.08);font-size:12px}
.vb-size-details>summary{justify-content:flex-start}
.vb-size-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;padding:12px}
.vb-size-control{display:flex;flex-direction:column;gap:7px;min-width:0;font-size:13px}
.vb-size-control input{width:100%;max-width:100%}
@media(max-width:520px){.vb-rank-grid,.vb-size-grid{grid-template-columns:1fr}.vb-rank-group>summary,.vb-size-details>summary{padding:10px}.vb-rank-options{gap:7px}}
</style>
<script data-cfasync="false">
(function($){
 function post(action,data,done){
  data=data||{};data.action=action;data.token=utk;
  $.post('addons/verification_badge/system/action.php',data,function(response){
   if(response&&response.ok){if(response.message)callSuccess(response.message);if(done)done(response);}
   else callError((response&&response.message)||'تعذر تنفيذ العملية.');
  },'json').fail(function(){callError(system.error);});
 }
 window.vbClearType=function(){
  $('#vb_type_id').val(0);$('#vb_type_name').val('');$('#vb_label_text').val('مؤكد');$('#vb_label_color').val('#1877f2');$('#vb_icon').val('');$('#vb_sort').val(1);
 };
 window.vbEditType=function(type){
  $('#vb_type_id').val(type.id);$('#vb_type_name').val(type.name);$('#vb_label_text').val(type.label);$('#vb_label_color').val(type.color);$('#vb_icon').val(type.icon);$('#vb_sort').val(type.sort);
 };
 window.vbSaveType=function(){
  post('save_type',{type_id:$('#vb_type_id').val(),type_name:$('#vb_type_name').val(),label_text:$('#vb_label_text').val(),label_color:$('#vb_label_color').val(),icon_file:$('#vb_icon').val(),sort_order:$('#vb_sort').val()},function(){loadLob('addons/verification_badge/system/config.php');});
 };
 window.vbDeleteType=function(id){
  if(confirm('حذف نوع التوثيق؟'))post('delete_type',{type_id:id},function(){loadLob('addons/verification_badge/system/config.php');});
 };
 window.vbUploadIcon=function(){
  var file=$('#vb_icon_file')[0].files[0];if(!file){callError('اختر صورة أولاً.');return;}
  var form=new FormData();form.append('action','upload_icon');form.append('icon_file',file);form.append('token',utk);
  $.ajax({url:'addons/verification_badge/system/action.php',type:'POST',data:form,processData:false,contentType:false,dataType:'json'}).done(function(response){
   if(!response||!response.ok){callError((response&&response.message)||'فشل الرفع.');return;}
   callSuccess(response.message);var option=document.createElement('option');option.value=response.icon;option.textContent=response.icon;document.getElementById('vb_icon').appendChild(option);$('#vb_icon').val(response.icon);$('#vb_icon_file').val('');
  }).fail(function(){callError(system.error);});
 };
 function saveRankPermission(card,changedInput){
  var rank=parseInt(card.attr('data-vb-rank'),10)||0;var ids=[];
  card.find('.vb-rank-permission:checked').each(function(){ids.push(parseInt($(this).attr('data-type'),10)||0);});
  card.addClass('is-saving').find('.vb-rank-save-state').text('جارٍ حفظ الصلاحية...');
  $.post('addons/verification_badge/system/action.php',{action:'save_permission',rank_value:rank,allowed_types:JSON.stringify(ids),token:utk},function(response){
   if(response&&response.ok){card.find('.vb-rank-save-state').text('تم حفظ صلاحية هذه الرتبة');callSuccess('تم حفظ صلاحيات الرتبة '+rank+'.');}
   else{changedInput.prop('checked',!changedInput.prop('checked'));card.find('.vb-rank-save-state').text('تعذر الحفظ؛ أُعيد الخيار إلى حالته السابقة.');callError((response&&response.message)||'تعذر حفظ الصلاحية.');}
  },'json').fail(function(){changedInput.prop('checked',!changedInput.prop('checked'));card.find('.vb-rank-save-state').text('تعذر الاتصال؛ لم يتغير الحفظ.');callError(system.error);}).always(function(){card.removeClass('is-saving');});
 }
 $(document).off('change.vbRankPermission','.vb-rank-permission').on('change.vbRankPermission','.vb-rank-permission',function(){
  var input=$(this);var card=input.closest('.vb-rank-card');saveRankPermission(card,input);
 });
 window.vbSearch=function(){
  var query=$('#vb_lookup').val().trim();if(!query){callError('أدخل بيانات البحث.');return;}
  post('search_user',{q:query},function(response){
   var esc=function(value){return $('<div>').text(value==null?'':String(value)).html();};
   var html='<div style="overflow-x:auto"><table class="table" style="width:100%"><thead><tr><th>العضو</th><th>البريد</th><th>الرتبة</th><th>نوع الشارة</th><th>إجراء</th></tr></thead><tbody>';
   var options='';
   <?php foreach($types as $typeRow){ ?>options+='<option value="<?php echo (int)$typeRow['type_id']; ?>"><?php echo vbH($typeRow['type_name']); ?></option>';<?php } ?>
   (response.users||[]).forEach(function(user){html+='<tr><td>'+esc(user.name)+' (#'+user.id+')</td><td>'+esc(user.email)+'</td><td>'+user.rank+'</td><td><select class="full_input" id="vb_type_for_'+user.id+'">'+options+'</select></td><td><button class="button theme_btn" type="button" data-vb-grant="'+user.id+'">منح</button> <button class="button delete_btn" type="button" data-vb-revoke="'+user.id+'">سحب</button></td></tr>';});
   html+='</tbody></table></div>';$('#vb_results').html((response.users||[]).length?html:'لا توجد نتائج.');
  });
 };
 $(document).off('click.vbGrant','[data-vb-grant]').on('click.vbGrant','[data-vb-grant]',function(){var id=parseInt($(this).attr('data-vb-grant'),10)||0;var type=parseInt($('#vb_type_for_'+id).val(),10)||0;post('assign',{user_id:id,type_id:type});});
 $(document).off('click.vbRevoke','[data-vb-revoke]').on('click.vbRevoke','[data-vb-revoke]',function(){var id=parseInt($(this).attr('data-vb-revoke'),10)||0;if(confirm('سحب التوثيق عن هذا العضو؟'))post('revoke',{user_id:id});});
 window.vbSaveSettings=function(){
  var data={show_news_blue:$('#vb_show_news_blue').is(':checked')?1:0,show_news_gold:$('#vb_show_news_gold').is(':checked')?1:0};
  var positions=<?php echo json_encode(array_keys($sizeLocations)); ?>;
  positions.forEach(function(key){data['show_'+key]=$('#vb_show_'+key).is(':checked')?1:0;data['size_'+key]=$('#vb_size_'+key).val();});
  post('save_settings',data);
 };
 window.vbLoadAudit=function(){
  post('audit',{},function(response){
   var esc=function(value){return $('<div>').text(value==null?'':String(value)).html();};
   var html='<div style="overflow-x:auto"><table class="table" style="width:100%"><thead><tr><th>التاريخ</th><th>الإداري</th><th>العضو</th><th>العملية</th><th>التفاصيل</th></tr></thead><tbody>';
   (response.rows||[]).forEach(function(row){html+='<tr><td>'+esc(row.date)+'</td><td>'+esc(row.admin)+'</td><td>'+esc(row.target)+'</td><td>'+esc(row.action)+'</td><td>'+esc(row.details)+'</td></tr>';});
   html+='</tbody></table></div><button class="reg_button delete_btn" type="button" onclick="vbClearAudit()">مسح السجل</button>';$('#vb_audit').html(html);
  });
 };
 window.vbClearAudit=function(){if(confirm('مسح سجل التوثيق نهائياً؟'))post('clear_audit',{},function(){vbLoadAudit();});};
})(jQuery);
</script>
