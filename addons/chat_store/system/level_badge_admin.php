<?php
if(!isset($mysqli)||!isset($data)){
    $load_addons='chat_store';
    require_once('../../../system/config_addons.php');
}
require_once __DIR__.'/integrated_lib.php';
if(!csStoreIsAdmin()){http_response_code(403);die('No permission');}
$csLevelDefaults = array('size'=>22,'font_size'=>11,'x'=>-7,'y'=>0);
$csLevelFile = __DIR__ . '/../files/level_badge_settings.json';
$csLevelConfig = $csLevelDefaults;
if (is_file($csLevelFile) && !is_link($csLevelFile)) {
  $csRead = json_decode((string)@file_get_contents($csLevelFile), true);
  if (is_array($csRead)) $csLevelConfig = array_merge($csLevelDefaults, array_intersect_key($csRead, $csLevelDefaults));
}
?>
<div class="page_element">
  <p class="label"><i class="fa fa-signal"></i> إعداد بطاقة المستوى في الدردشة العامة</p>
  <p class="sub_text">هذه الإعدادات منفصلة تماماً عن إدارة الإطارات. تستخدم رقم مستوى العضو الأصلي من الشات، ولا تنشئ نظام مستوى جديداً.</p>
  <div class="setting_element"><label class="label">حجم البطاقة</label><input id="cs_level_size" class="full_input" type="range" min="16" max="38" value="<?php echo (int)$csLevelConfig['size']; ?>"><span id="cs_level_size_label"><?php echo (int)$csLevelConfig['size']; ?> px</span></div>
  <div class="setting_element"><label class="label">حجم رقم المستوى</label><input id="cs_level_font" class="full_input" type="range" min="9" max="19" value="<?php echo (int)$csLevelConfig['font_size']; ?>"><span id="cs_level_font_label"><?php echo (int)$csLevelConfig['font_size']; ?> px</span></div>
  <div class="setting_element"><label class="label">الموضع الأفقي</label><input id="cs_level_x" class="full_input" type="range" min="-28" max="28" value="<?php echo (int)$csLevelConfig['x']; ?>"><span id="cs_level_x_label"><?php echo (int)$csLevelConfig['x']; ?> px</span></div>
  <div class="setting_element"><label class="label">الموضع العمودي</label><input id="cs_level_y" class="full_input" type="range" min="-28" max="28" value="<?php echo (int)$csLevelConfig['y']; ?>"><span id="cs_level_y_label"><?php echo (int)$csLevelConfig['y']; ?> px</span></div>
  <div class="cs-level-preview-wrap"><div class="cs-level-preview-avatar"><div class="cs-level-preview-badge lite_olay" id="cs_level_preview">25</div></div><p class="sub_text">معاينة توضيحية — خلفية البطاقة تستخدم فئة lite_olay من ثيم الشات.</p></div>
  <button type="button" class="reg_button theme_btn" onclick="csSaveLevelBadge();"><i class="fa fa-save"></i> حفظ الإعدادات</button>
</div>
<style>
.cs-level-preview-wrap{padding:16px;border:1px solid #8885;border-radius:10px;margin:14px 0;overflow:hidden;}
.cs-level-preview-avatar{width:92px;height:92px;margin:26px auto;background:linear-gradient(135deg,#777,#aaa);border-radius:50%;position:relative;}
.cs-level-preview-badge{position:absolute;left:var(--cs-level-x,-7px);top:calc(50% + var(--cs-level-y,0px));transform:translate(0,-50%);width:var(--cs-level-size,22px);height:var(--cs-level-size,22px);display:flex;align-items:center;justify-content:center;border-radius:50%;font-size:var(--cs-level-font,11px);font-weight:700;line-height:1;}
</style>
<script>
(function(){
 var ids=['cs_level_size','cs_level_font','cs_level_x','cs_level_y'];
 function render(){var size=$('#cs_level_size').val(),font=$('#cs_level_font').val(),x=$('#cs_level_x').val(),y=$('#cs_level_y').val();
  $('#cs_level_size_label').text(size+' px');$('#cs_level_font_label').text(font+' px');$('#cs_level_x_label').text(x+' px');$('#cs_level_y_label').text(y+' px');
  $('#cs_level_preview').css({'--cs-level-size':size+'px','--cs-level-font':font+'px','--cs-level-x':x+'px','--cs-level-y':y+'px'});
 }
 ids.forEach(function(id){$('#'+id).on('input',render);}); render();
 $('#cs_level_preview').on('pointerdown',function(e){var startX=e.clientX,startY=e.clientY,baseX=parseInt($('#cs_level_x').val(),10),baseY=parseInt($('#cs_level_y').val(),10);this.setPointerCapture(e.pointerId);function move(ev){$('#cs_level_x').val(Math.max(-28,Math.min(28,baseX+(startX-ev.clientX))));$('#cs_level_y').val(Math.max(-28,Math.min(28,baseY+(ev.clientY-startY))));render();}function up(){document.removeEventListener('pointermove',move);document.removeEventListener('pointerup',up);}document.addEventListener('pointermove',move);document.addEventListener('pointerup',up);});
})();
function csSaveLevelBadge(){
 $.post('addons/chat_store/system/level_badge_action.php',{save_settings:1,size:$('#cs_level_size').val(),font_size:$('#cs_level_font').val(),x:$('#cs_level_x').val(),y:$('#cs_level_y').val(),token:utk},function(r){if(r==1){callSaved(system.saved,1);}else{callSaved(system.error,3);}});
}
</script>
