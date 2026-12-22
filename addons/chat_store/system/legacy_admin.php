<?php
$load_addons='chat_store';
require_once('../../../system/config_addons.php');
if(!function_exists('canManageAddons') || !canManageAddons()){http_response_code(403);die();}
$legacyRows=array();
$legacyQ=$mysqli->query("SELECT store_id,store_name,store_info,store_price,store_level,store_time FROM boom_store WHERE store_id BETWEEN 1 AND 6 ORDER BY store_id");
if($legacyQ){while($legacyRow=$legacyQ->fetch_assoc())$legacyRows[(int)$legacyRow['store_id']]=$legacyRow;}
$legacySettings=array();$legacySettingQ=$mysqli->query("SELECT allow_sendcoins,allow_takecoins,coins_gift_text,coins_gift_code FROM boom_setting LIMIT 1");
if($legacySettingQ)$legacySettings=$legacySettingQ->fetch_assoc()?:array();
function csLegacyValue($rows,$id,$key,$fallback=''){return htmlspecialchars((string)($rows[$id][$key]??$fallback),ENT_QUOTES,'UTF-8');}
?>
<?php echo elementTitle('الأنظمة الأصلية المحفوظة','loadL(\'addons/chat_store/system/config.php\');'); ?>
<style>
#csLegacyAdmin{direction:rtl;padding:12px;color:var(--text-color)}#csLegacyAdmin .csla-card{border:1px solid rgba(120,120,120,.19);border-radius:12px;padding:12px;margin:10px 0;background:rgba(125,125,125,.025)}#csLegacyAdmin .csla-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}#csLegacyAdmin .csla-wide{grid-column:1/-1}#csLegacyAdmin .csla-help{font-size:11px;line-height:1.6;color:var(--text-muted,#888)}#csLegacyAdmin .csla-plan{border:1px solid rgba(120,120,120,.16);border-radius:9px;padding:10px;margin:9px 0}#csLegacyAdmin .csla-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:10px}
@media(max-width:520px){#csLegacyAdmin .csla-grid{grid-template-columns:1fr}#csLegacyAdmin .csla-wide{grid-column:auto}}
</style>
<div id="csLegacyAdmin" class="page_full">
 <div class="bold">إدارة الأنظمة الأصلية للمتجر</div>
 <p class="csla-help">هذه العروض والإعدادات كانت في لوحة المتجر الأصلية قبل توحيد بطاقات الأقسام. أبقيناها هنا منفصلة عن الأقسام الـ18 حتى لا تتكرر المنتجات أو تختلط جداول الشراء.</p>
 <div class="csla-card">
  <div class="bold"><i class="fa fa-user-plus"></i> خطط الرتب الأصلية (السجلات 1–3)</div>
  <p class="csla-help">تعديل أسماء الخطط ووصفها وسعرها والرتبة المطلوبة ومدة صلاحيتها. تستخدم سجلات boom_store القديمة كما هي.</p>
  <?php for($i=1;$i<=3;$i++){ ?>
  <div class="csla-plan">
   <b>الخطة الأصلية <?php echo $i; ?></b>
   <div class="csla-grid tmargin10">
    <div><label class="label">اسم العرض</label><input id="set_store_item<?php echo $i; ?>" class="full_input" maxlength="120" value="<?php echo csLegacyValue($legacyRows,$i,'store_name'); ?>"></div>
    <div><label class="label">الوصف</label><input id="set_store_info<?php echo $i; ?>" class="full_input" maxlength="255" value="<?php echo csLegacyValue($legacyRows,$i,'store_info'); ?>"></div>
    <div><label class="label">السعر</label><input id="set_store_price<?php echo $i; ?>" class="full_input" type="number" min="0" step="1" value="<?php echo csLegacyValue($legacyRows,$i,'store_price','0'); ?>"></div>
    <div><label class="label">الرتبة المطلوبة</label><input id="set_store_level<?php echo $i; ?>" class="full_input" type="number" min="1" max="100" value="<?php echo csLegacyValue($legacyRows,$i,'store_level','1'); ?>"></div>
    <div class="csla-wide"><label class="label">مدة الصلاحية</label><select id="set_item<?php echo $i; ?>_time1" class="full_input"><option value="1" <?php echo ((int)($legacyRows[$i]['store_time']??1)===1?'selected':''); ?>>7 أيام</option><option value="2" <?php echo ((int)($legacyRows[$i]['store_time']??1)===2?'selected':''); ?>>15 يوماً</option><option value="3" <?php echo ((int)($legacyRows[$i]['store_time']??1)===3?'selected':''); ?>>30 يوماً</option></select></div>
   </div>
  </div>
  <?php } ?>
  <button type="button" class="reg_button theme_btn" id="cslaSaveStaff">حفظ خطط الرتب الأصلية</button>
 </div>
 <div class="csla-card">
  <div class="bold"><i class="fa fa-diamond"></i> خطط Premium الأصلية (السجلات 4–6)</div>
  <p class="csla-help">تعديل عروض Premium القديمة دون نقلها إلى كتالوج المنتجات الجديد.</p>
  <?php for($i=1;$i<=3;$i++){ $id=$i+3; ?>
  <div class="csla-plan">
   <b>خطة Premium <?php echo $i; ?></b>
   <div class="csla-grid tmargin10">
    <div><label class="label">اسم العرض</label><input id="set_store_Primitem<?php echo $i; ?>" class="full_input" maxlength="120" value="<?php echo csLegacyValue($legacyRows,$id,'store_name'); ?>"></div>
    <div><label class="label">الوصف</label><input id="set_store_Priminfo<?php echo $i; ?>" class="full_input" maxlength="255" value="<?php echo csLegacyValue($legacyRows,$id,'store_info'); ?>"></div>
    <div><label class="label">السعر</label><input id="set_store_Primprice<?php echo $i; ?>" class="full_input" type="number" min="0" step="1" value="<?php echo csLegacyValue($legacyRows,$id,'store_price','0'); ?>"></div>
    <div><label class="label">الرتبة المطلوبة</label><input id="set_store_Primlevel<?php echo $i; ?>" class="full_input" type="number" min="1" max="100" value="<?php echo csLegacyValue($legacyRows,$id,'store_level','1'); ?>"></div>
   </div>
  </div>
  <?php } ?>
  <button type="button" class="reg_button theme_btn" id="cslaSavePremium">حفظ خطط Premium الأصلية</button>
 </div>
 <div class="csla-card">
  <div class="bold"><i class="fa fa-coins"></i> إعدادات العملات والهدايا الأصلية</div>
  <div class="csla-grid tmargin10">
   <div><label class="label">الرتب المسموح لها بإرسال العملات</label><select id="set_allow_sendcoins" class="full_input"><?php echo listRank($legacySettings['allow_sendcoins']??1,1); ?></select></div>
   <div><label class="label">الرتب المسموح لها بخصم العملات</label><select id="set_allow_takecoins" class="full_input"><?php echo listRank($legacySettings['allow_takecoins']??10,1); ?></select></div>
   <div><label class="label">نص هدية العملات</label><input id="set_coins_gift" class="full_input" maxlength="120" value="<?php echo htmlspecialchars((string)($legacySettings['coins_gift_text']??''),ENT_QUOTES,'UTF-8'); ?>"></div>
   <div><label class="label">قيمة هدية العملات</label><input id="set_coins_code" class="full_input" type="number" min="0" step="1" value="<?php echo (int)($legacySettings['coins_gift_code']??0); ?>"></div>
  </div>
  <div class="csla-actions"><button type="button" class="reg_button theme_btn" id="cslaSaveCoins">حفظ إعدادات العملات</button><button type="button" class="reg_button default_btn" id="cslaSendGift">إرسال هدية العملات إلى الشات</button><button type="button" class="reg_button delete_btn" id="cslaResetCoins">تصفير أرصدة جميع الأعضاء</button></div>
  <p class="csla-help">تصفير الأرصدة عملية جماعية لا يمكن التراجع عنها؛ ستطلب الصفحة تأكيداً إضافياً قبل إرسال الأمر.</p>
 </div>
 <div class="csla-card">
  <div class="bold"><i class="fa fa-shield"></i> صلاحية ظهور الإضافة الأصلية</div>
  <div class="csla-grid tmargin10"><div class="csla-wide"><label class="label">أقل رتبة تستطيع رؤية المتجر</label><select id="set_addon_access" class="full_input"><?php echo listRank($addons['addons_access'] ?? ($data['addons_access'] ?? 1),1); ?></select></div></div>
  <button type="button" class="reg_button theme_btn tmargin10" id="cslaSaveAccess">حفظ صلاحية الظهور</button>
 </div>
</div>
<script data-cfasync="false">
(function($){if(!$)return;
 function post(payload,successText){payload.token=utk;$.post('addons/chat_store/system/action.php',payload,function(r){if(String(r)==='1')callSaved(successText,1);else callSaved(system.error,3);}).fail(function(){callSaved(system.error,3);});}
 $('#cslaSaveStaff').on('click',function(){var d={};for(var i=1;i<=3;i++){d['set_store_item'+i]=$('#set_store_item'+i).val();d['set_store_info'+i]=$('#set_store_info'+i).val();d['set_store_price'+i]=$('#set_store_price'+i).val();d['set_store_level'+i]=$('#set_store_level'+i).val();d['set_item'+i+'_time1']=$('#set_item'+i+'_time1').val();}post(d,'تم حفظ خطط الرتب الأصلية.');});
 $('#cslaSavePremium').on('click',function(){var d={};for(var i=1;i<=3;i++){d['set_store_Primitem'+i]=$('#set_store_Primitem'+i).val();d['set_store_Priminfo'+i]=$('#set_store_Priminfo'+i).val();d['set_store_Primprice'+i]=$('#set_store_Primprice'+i).val();d['set_store_Primlevel'+i]=$('#set_store_Primlevel'+i).val();}post(d,'تم حفظ خطط Premium الأصلية.');});
 $('#cslaSaveCoins').on('click',function(){post({set_allow_sendcoins:$('#set_allow_sendcoins').val(),set_allow_takecoins:$('#set_allow_takecoins').val()},'تم حفظ إعدادات صلاحيات العملات.');});
 $('#cslaSendGift').on('click',function(){if(!confirm('سيتم إرسال الهدية وإعلانها في الشات والأخبار. متابعة؟'))return;post({set_coins_gift:$('#set_coins_gift').val(),set_coins_code:$('#set_coins_code').val()},'تم إرسال هدية العملات.');});
 $('#cslaSaveAccess').on('click',function(){post({set_addon_access:$('#set_addon_access').val()},'تم حفظ صلاحية ظهور الإضافة.');});
 $('#cslaResetCoins').on('click',function(){if(!confirm('تحذير: سيُصفّر رصيد جميع الأعضاء نهائياً. هل أنت متأكد؟'))return;if(!confirm('تأكيد أخير: لا يمكن استرجاع أرصدة الأعضاء بعد التصفير. تنفيذ؟'))return;post({resetcoins:1},'تم تصفير أرصدة الأعضاء.');});
})(window.jQuery);
</script>
