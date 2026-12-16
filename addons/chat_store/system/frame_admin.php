<?php
if(!isset($mysqli)||!isset($data)){
    $load_addons='chat_store';
    require_once('../../../system/config_addons.php');
}
require_once __DIR__.'/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
if(!csStoreIsAdmin()){http_response_code(403);die('No permission');}
$csFrameLayout = array('size'=>132,'x'=>50,'y'=>50);
$csFrameLayoutFile = __DIR__ . '/../files/frame_layout_settings.json';
if(is_file($csFrameLayoutFile) && !is_link($csFrameLayoutFile)){$csFrameRead=json_decode((string)@file_get_contents($csFrameLayoutFile),true);if(is_array($csFrameRead))$csFrameLayout=array_merge($csFrameLayout,array_intersect_key($csFrameRead,$csFrameLayout));}
$csFrameLayout['size']=max(100,min(190,(int)$csFrameLayout['size']));$csFrameLayout['x']=max(0,min(100,(int)$csFrameLayout['x']));$csFrameLayout['y']=max(0,min(100,(int)$csFrameLayout['y']));
$csFramePool=isset($_GET['pool']) && in_array((string)$_GET['pool'],array('vip_frames','standard_frames'),true)?(string)$_GET['pool']:'';
$csFrames = array();
$csDir = __DIR__ . '/../files/frame';
foreach (glob($csDir . '/*') ?: array() as $path) {
    if (!is_file($path) || is_link($path)) continue;
    $name = basename($path);
    if (!preg_match('/\A[a-zA-Z0-9_-]{1,80}\.(?:png|jpe?g|webp|gif)\z/i', $name)) continue;
    $info = @getimagesize($path);
    if ($info && in_array($info['mime'], array('image/png','image/jpeg','image/webp','image/gif'), true)) $csFrames[] = $name;
}
sort($csFrames, SORT_NATURAL | SORT_FLAG_CASE);
$csStoreFrames = array();
$csCatalogSql="SELECT product_id,category_id,product_name,product_desc,effect_value,price,currency,is_free,is_active FROM cs_store_products WHERE category_id IN ('vip_frames','standard_frames')";
if($csFramePool!==''){$csCatalogSql.=" AND category_id='".$mysqli->real_escape_string($csFramePool)."'";}
$csCatalogQuery = $mysqli->query($csCatalogSql.' ORDER BY category_id,sort_order,product_id');
if($csCatalogQuery){ while($csCatalogRow=$csCatalogQuery->fetch_assoc()) $csStoreFrames[]=$csCatalogRow; }
?>
<div class="page_element">
  <div class="tpad5 bpad10"><button type="button" class="reg_button default_btn" onclick="loadLob('addons/chat_store/system/integrated_admin.php<?php echo $csFramePool!==''?'?category='.rawurlencode($csFramePool):''; ?>');"><i class="fa fa-arrow-right"></i> العودة إلى إدارة القسم</button></div>
  <p class="label"><i class="fa fa-picture-o"></i> إدارة إطارات المتجر الأساسي</p>
  <p class="sub_text">هذه الإدارة مستقلة عن بطاقة المستوى وعن إطارات متجر الذهب. ترفع الملفات إلى مجلد هذا المتجر فقط.</p>
  <div class="setting_element"><label class="label">حجم الإطار نسبةً إلى صورة العضو</label><input id="cs_frame_size" type="range" min="100" max="190" value="<?php echo (int)$csFrameLayout['size']; ?>" style="width:100%"><span id="cs_frame_size_value"><?php echo (int)$csFrameLayout['size']; ?>%</span></div>
  <div class="setting_element"><label class="label">الموضع الأفقي (نسبة من مساحة الصورة)</label><input id="cs_frame_x" type="range" min="0" max="100" value="<?php echo (int)$csFrameLayout['x']; ?>" style="width:100%"></div>
  <div class="setting_element"><label class="label">الموضع العمودي (نسبة من مساحة الصورة)</label><input id="cs_frame_y" type="range" min="0" max="100" value="<?php echo (int)$csFrameLayout['y']; ?>" style="width:100%"></div>
  <button type="button" class="reg_button theme_btn tmargin10" onclick="csSaveFrameLayout();">حفظ مقاس وموضع الإطار</button>
  <div class="setting_element" style="border:1px dashed #8888;padding:12px;border-radius:8px;margin:12px 0">
    <p class="label">إضافة إطار إلى كتالوج المتجر مع إعداد سعره قبل الحفظ</p>
    <div class="cs-frame-upload-form">
      <div><label class="label">القسم</label><select id="cs_store_frame_pool" class="full_input"><option value="vip_frames" <?php echo $csFramePool==='vip_frames'?'selected':''; ?>>إطارات VIP</option><option value="standard_frames" <?php echo $csFramePool==='standard_frames'?'selected':''; ?>>الإطارات العادية</option></select></div>
      <div><label class="label">اسم الإطار</label><input id="cs_store_frame_name" class="full_input" type="text" maxlength="140" placeholder="اسم الإطار"></div>
      <div class="wide"><label class="label">وصف الإطار</label><input id="cs_store_frame_desc" class="full_input" type="text" maxlength="500" placeholder="وصف اختياري"></div>
      <div><label class="label">السعر الفردي</label><input id="cs_store_frame_price" class="full_input" type="number" min="0" step="1" value="100"></div>
      <div><label class="label">عملة الدفع</label><select id="cs_store_frame_currency" class="full_input"><option value="1">ذهب</option><option value="2">ياقوت</option></select></div>
      <div><label class="label">أقل رتبة للشراء</label><input id="cs_store_frame_rank" class="full_input" type="number" min="1" max="100" value="1"></div>
      <div><label class="label">مدة الإطار بالأيام (0 دائم)</label><input id="cs_store_frame_days" class="full_input" type="number" min="0" max="3650" value="0"></div>
      <div class="wide"><label class="label">رتب مشاهدة الإطار</label><input id="cs_store_frame_view_ranks" class="full_input" placeholder="فارغ = كل الرتب، أو 1,2,3"></div>
      <div class="wide"><label class="label">رتب شراء الإطار</label><input id="cs_store_frame_buy_ranks" class="full_input" placeholder="فارغ = كل الرتب، أو 2,3"></div>
      <div class="wide"><label class="label">رتب تحصل عليه مجاناً</label><input id="cs_store_frame_free_ranks" class="full_input" placeholder="اختياري، مثال: 8,9,10"></div>
      <div class="wide"><label class="label">أعضاء يحصلون عليه مجاناً</label><input id="cs_store_frame_free_users" class="full_input" placeholder="معرفات مفصولة بفواصل"></div>
      <div class="wide cs-frame-upload-options"><label><input id="cs_store_frame_free" type="checkbox"> مجاني للجميع</label><small class="sub_text">إن لم تختر المجانية، يلزم سعر أكبر من صفر. المجانية المحددة لرتب أو أعضاء لا تجعل المنتج مجانياً للجميع.</small></div>
      <div class="wide"><label class="label">ملف الإطار (PNG أو JPG أو WebP أو GIF)</label><input id="cs_store_frame_upload" class="full_input" type="file" accept="image/png,image/jpeg,image/webp,image/gif"></div>
      <div class="wide"><button id="cs_store_frame_upload_btn" type="button" class="reg_button theme_btn tmargin10" onclick="csUploadStoreFrame();"><i class="fa fa-upload"></i> رفع الإطار وحفظ إعداداته</button></div>
    </div>
    <small class="sub_text">يُحفظ سعر هذا الإطار وعملته ومدته وصلاحياته في سجله المستقل فور الرفع. ويمكن تعديلها لاحقاً من إدارة خدمات المتجر.</small>
  </div>
  <div class="setting_element">
    <label class="label">إطارات كتالوج المتجر (المنتجات المسجلة)</label>
    <?php if(!$csStoreFrames){ ?><p class="sub_text">لا توجد إطارات مضافة إلى الكتالوج بعد.</p><?php } else { ?>
    <div class="cs-frame-admin-grid tmargin10">
      <?php foreach($csStoreFrames as $sf){ $img=csStoreFrameUrl($sf['effect_value']); $isVip=$sf['category_id']==='vip_frames'; ?>
      <div class="cs-frame-admin-card">
        <img loading="lazy" src="<?php echo csStoreH($img); ?>" alt="">
        <b><?php echo csStoreH($sf['product_name']); ?></b>
        <small><?php echo $isVip?'إطارات VIP':'الإطارات العادية'; ?><br><?php echo (int)$sf['is_free']?'مجاني للجميع':number_format((int)$sf['price']).' '.((int)$sf['currency']===2?'ياقوت':'ذهب'); ?><br><?php echo (int)$sf['is_active']?'منشور':'مخفي'; ?></small>
        <button type="button" class="tiny_button theme_btn" onclick="loadLob('addons/chat_store/system/integrated_admin.php');">تعديل السعر والإعدادات</button>
      </div>
      <?php } ?>
    </div>
    <?php } ?>
  </div>
  <div class="setting_element">
    <label class="label" for="cs_frame_upload">رفع إطار إلى المعرض القديم (للميزات الأصلية فقط)</label>
    <input id="cs_frame_upload" class="full_input" type="file" accept="image/png,image/jpeg,image/webp,image/gif">
    <button type="button" class="reg_button theme_btn tmargin10" onclick="csUploadFrame();"><i class="fa fa-upload"></i> رفع الإطار</button>
  </div>
  <div class="cs-frame-admin-grid tmargin15">
    <?php foreach ($csFrames as $frame) { $safe=htmlspecialchars($frame,ENT_QUOTES,'UTF-8'); ?>
    <div class="cs-frame-admin-card"><img loading="lazy" src="addons/chat_store/files/frame/<?php echo rawurlencode($frame); ?>" alt=""><div class="text_small"><?php echo $safe; ?></div><button type="button" class="tiny_button delete_btn" onclick="csDeleteFrame('<?php echo $safe; ?>');">حذف</button></div>
    <?php } ?>
  </div>
</div>
<style>
.cs-frame-admin-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(105px,1fr));gap:9px;}
.cs-frame-admin-card{border:1px solid #8885;border-radius:8px;padding:8px;text-align:center;min-width:0;overflow:hidden;}
.cs-frame-admin-card img{height:68px;width:68px;object-fit:contain;max-width:100%;}.cs-frame-upload-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.cs-frame-upload-form .wide{grid-column:1/-1}.cs-frame-admin-card b{display:block;font-size:12px;overflow-wrap:anywhere;margin:4px 0}.cs-frame-admin-card small{display:block;font-size:11px;line-height:1.5;margin:5px 0}.cs-frame-upload-options{display:flex;align-items:flex-start;gap:8px;flex-direction:column}@media(max-width:560px){.cs-frame-upload-form{grid-template-columns:1fr}.cs-frame-upload-form .wide{grid-column:auto}}
.cs-frame-admin-card .text_small{overflow-wrap:anywhere;margin:5px 0;}
</style>
<script>
$('#cs_frame_size').on('input',function(){$('#cs_frame_size_value').text($(this).val()+'%');});
function csSaveFrameLayout(){ $.post('addons/chat_store/system/frame_admin_action.php',{save_layout:1,size:$('#cs_frame_size').val(),x:$('#cs_frame_x').val(),y:$('#cs_frame_y').val(),token:utk},function(r){if(r&&r.ok){callSaved('تم حفظ مقاس وموضع الإطار',1);}else{callSaved((r&&r.message)||system.error,3);}},'json'); }
function csUploadStoreFrame(){
  var f=document.getElementById('cs_store_frame_upload').files[0],free=$('#cs_store_frame_free').is(':checked'),price=parseInt($('#cs_store_frame_price').val(),10)||0;
  if(!f){callSaved(system.noFile,3);return;}if(!free&&price<1){callSaved('أدخل سعراً أكبر من صفر أو اختر مجاني للجميع.',3);$('#cs_store_frame_price').focus();return;}
  var fd=new FormData();fd.append('action','admin_upload_store_frame');fd.append('category_id',$('#cs_store_frame_pool').val());fd.append('product_name',$('#cs_store_frame_name').val());fd.append('product_desc',$('#cs_store_frame_desc').val());fd.append('price',free?0:price);fd.append('currency',$('#cs_store_frame_currency').val());fd.append('is_free',free?1:0);fd.append('min_rank',$('#cs_store_frame_rank').val());fd.append('duration_days',$('#cs_store_frame_days').val());fd.append('view_ranks',$('#cs_store_frame_view_ranks').val());fd.append('buy_ranks',$('#cs_store_frame_buy_ranks').val());fd.append('free_ranks',$('#cs_store_frame_free_ranks').val());fd.append('free_users',$('#cs_store_frame_free_users').val());fd.append('file',f);fd.append('token',utk);
  var b=$('#cs_store_frame_upload_btn');b.prop('disabled',true).text('جارٍ رفع الإطار وحفظ السعر...');
  $.ajax({url:'addons/chat_store/system/integrated_action.php',type:'post',data:fd,contentType:false,processData:false,dataType:'json',success:function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('addons/chat_store/system/config.php');},error:function(){callSaved(system.error,3);},complete:function(){b.prop('disabled',false).html('<i class="fa fa-upload"></i> رفع الإطار وحفظ إعداداته');}});
}
function csUploadFrame(){
  var f=document.getElementById('cs_frame_upload').files[0]; if(!f){callSaved(system.noFile,3);return;}
  var fd=new FormData();fd.append('upload_frame',1);fd.append('file',f);fd.append('token',utk);
  $.ajax({url:'addons/chat_store/system/frame_admin_action.php',type:'post',data:fd,contentType:false,processData:false,dataType:'json',success:function(r){if(r&&r.ok){callSaved('تم رفع الإطار',1);loadLob('addons/chat_store/system/config.php');}else{callSaved((r&&r.message)||system.error,3);}},error:function(){callSaved(system.error,3);}});
}
function csDeleteFrame(name){
  if(!confirm('حذف الإطار المحدد؟'))return;
  $.post('addons/chat_store/system/frame_admin_action.php',{delete_frame:name,token:utk},function(r){if(r==1){callSaved(system.saved,1);loadLob('addons/chat_store/system/config.php');}else{callSaved('لا يمكن حذف إطار مستخدم أو غير صالح',3);}});
}
</script>
