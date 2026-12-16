<?php
$load_addons='chat_store';
require_once('../../../system/config_addons.php');
require_once __DIR__.'/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
if(!csStoreIsAdmin()){die('No permission');}
$allCats=csStoreCategories();
$selectedCategory=isset($_GET['category'])?preg_replace('/[^a-z0-9_]/i','',(string)$_GET['category']):'';
$singleCategory=$selectedCategory!=='';
$cats=$singleCategory?array_values(array_filter($allCats,function($row)use($selectedCategory){return (string)$row['category_id']===$selectedCategory;})):$allCats;
if($singleCategory && !$cats){http_response_code(404);die('القسم غير موجود.');}
$adminReloadUrl='addons/chat_store/system/integrated_admin.php'.($singleCategory?'?category='.rawurlencode($selectedCategory):'');
$nativeCategoryIds=array('name_colors','userlist_glow','fancy_name','nick_styles','text_colors','chat_colors','ANO_chat_colors','mood_color','AA_room_style','ex_room_style','private_bg','private_box_color','vip_frames','standard_frames');
$nativeCats=array_values(array_filter($cats,function($row)use($nativeCategoryIds){return in_array((string)$row['category_id'],$nativeCategoryIds,true) || (int)($row['is_custom']??0)===1;}));
$prods=array();
$q=$mysqli->query("SELECT * FROM cs_store_products ORDER BY category_id,sort_order,product_id");
if($q){while($r=$q->fetch_assoc())$prods[$r['category_id']][]=$r;}
$slotLabels=array('top_bg'=>'خلفية شريط الخاص','input_bg'=>'خلفية حقل الكتابة','incoming_bg'=>'خلفية الرسائل الواردة','incoming_text'=>'لون الرسائل الواردة','outgoing_bg'=>'خلفية الرسائل المرسلة','outgoing_text'=>'لون الرسائل المرسلة','composer_bg'=>'خلفية صندوق الكتابة','composer_text'=>'لون نص صندوق الكتابة','actions'=>'لون أيقونات وأزرار الخاص','dates'=>'لون تواريخ الرسائل','content_bg'=>'خلفية مساحة المحادثة','top_text'=>'لون نص شريط الخاص');
$homeIcons=array('fa-paint-brush'=>'ألوان','fa-sun-o'=>'توهج','fa-magic'=>'زخرفة','fa-font'=>'خطوط','fa-commenting'=>'نصوص','fa-tint'=>'ألوان الشات','fa-adjust'=>'تدرجات','fa-smile-o'=>'حالة ومزاج','fa-home'=>'غرف','fa-film'=>'قوالب غرف إضافية','fa-file-image-o'=>'خلفيات','fa-comments'=>'محادثات','fa-trophy'=>'إطارات VIP','fa-picture-o'=>'إطارات عادية','fa-shopping-bag'=>'متجر وباقات','fa-headphones'=>'دعم وخدمات','fa-diamond'=>'عضويات','fa-user'=>'ملف شخصي');
$homeIconAliases=array('fa-palette'=>'fa-paint-brush','fa-sun'=>'fa-sun-o','fa-wand-magic-sparkles'=>'fa-magic','fa-comment-dots'=>'fa-commenting','fa-droplet'=>'fa-tint','fa-swatchbook'=>'fa-adjust','fa-face-smile'=>'fa-smile-o','fa-house'=>'fa-home','fa-images'=>'fa-film','fa-image'=>'fa-file-image-o','fa-crown'=>'fa-trophy','fa-bag-shopping'=>'fa-shopping-bag','fa-headset'=>'fa-headphones','fa-gem'=>'fa-diamond','fa-user-gear'=>'fa-user','fa-sparkles'=>'fa-magic');
$categoryIcons=array('fa-paint-brush'=>'فرشاة الألوان','fa-sun-o'=>'توهج','fa-magic'=>'سحر وتأثيرات','fa-font'=>'خطوط','fa-commenting'=>'رسائل','fa-tint'=>'ألوان','fa-adjust'=>'تدرجات','fa-smile-o'=>'حالة','fa-home'=>'غرف','fa-film'=>'قوالب','fa-file-image-o'=>'خلفيات','fa-comments'=>'محادثات','fa-trophy'=>'كأس','fa-picture-o'=>'إطارات','fa-shopping-bag'=>'حقيبة تسوق','fa-headphones'=>'دعم','fa-diamond'=>'ماسة','fa-user'=>'عضو','fa-whatsapp'=>'واتساب','fa-user-circle'=>'ملف عضو');
$homeStyles=array('neutral'=>'أبيض هادئ (الافتراضي)','auto'=>'حسب نمط الشات','violet'=>'بنفسجي','blue'=>'أزرق','cyan'=>'سماوي','pink'=>'وردي','indigo'=>'نيلي','green'=>'أخضر','teal'=>'فيروزي','slate'=>'رمادي مزرق','gold'=>'ذهبي','silver'=>'فضي','orange'=>'برتقالي','rose'=>'وردي هادئ');
$homeLayouts=array('classic'=>'1 ـ كلاسيكي أفقي','compact'=>'2 ـ مضغوط','stacked'=>'3 ـ أيقونة علوية ومحتوى أسفل','banner'=>'4 ـ بطاقة بارزة','minimal'=>'5 ـ بسيط وهادئ');
$embeddedSections=csStoreEmbeddedSections();
$moduleActions=$embeddedSections;
$moduleActions['vip_frames']=array('label'=>'إدارة إطارات VIP ورفعها وتسعيرها','path'=>'addons/chat_store/system/frame_admin.php?pool=vip_frames');
$moduleActions['standard_frames']=array('label'=>'إدارة الإطارات العادية ورفعها وتسعيرها','path'=>'addons/chat_store/system/frame_admin.php?pool=standard_frames');
$enabledCount=0;foreach($cats as $c){if((int)$c['is_enabled']===1)$enabledCount++;}
?>
<style>
.csia-toolbar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:10px 0}.csia-toolbar input{flex:1;min-width:180px}
.csia-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;align-items:start}
.csia-card{border:1px solid #8885;border-radius:11px;padding:10px;min-width:0;background:rgba(120,120,120,.035)}
.csia-category-card>summary{display:flex;align-items:center;gap:9px;cursor:pointer;list-style:none;min-height:42px;min-width:0}.csia-category-card>summary::-webkit-details-marker{display:none}.csia-category-card>summary:after{content:'＋';margin-right:auto;color:var(--text-muted,#888);font-size:17px}.csia-category-card[open]>summary:after{content:'−'}
.csia-summary-icon{width:36px;height:36px;flex:0 0 36px;border-radius:10px;display:grid;place-items:center;background:rgba(120,120,120,.10);border:1px solid #8884;font-size:16px}.csia-summary-copy{min-width:0;display:flex;flex-direction:column;gap:3px}.csia-summary-copy b{font-size:13px;overflow-wrap:anywhere}.csia-summary-copy small{font-size:10px;color:var(--text-muted,#888)}.csia-category-body{padding-top:10px}
.csia-products{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.csia-product{border:1px solid #8884;border-radius:8px;padding:8px;min-width:0;background:rgba(120,120,120,.035)}.csia-product b{display:block;overflow-wrap:anywhere}.csia-product small{display:block;line-height:1.5;margin:5px 0}
.csia-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.csia-form .wide{grid-column:1/-1}.csia-help{font-size:11px;color:var(--text-muted,#888);line-height:1.55}.csia-engine{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:10px 0;padding:9px;border:1px dashed #8887;border-radius:8px}.csia-color-row{display:flex;align-items:center;gap:9px;min-width:0}.csia-color-row input[type=color]{width:52px;min-width:52px;height:34px;padding:2px;border:1px solid #8886;border-radius:7px;background:transparent}.csia-range{width:100%;accent-color:var(--theme-main,#8b5cf6)}.csia-color-preview{height:30px;border:1px solid #8885;border-radius:7px;margin-top:5px;background:rgba(128,128,128,.05)}
@media(max-width:740px){.csia-grid{grid-template-columns:1fr}.csia-products{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:420px){.csia-form{grid-template-columns:1fr}.csia-form .wide{grid-column:auto}.csia-products{grid-template-columns:1fr}.csia-card{padding:9px}}
</style>
<div class="page_element pad10">
 <div class="bold"><i class="fa fa-sliders"></i> <?php echo $singleCategory?'إدارة القسم المحدد':'الإدارة الموحدة لأقسام وخدمات المتجر'; ?></div>
 <p class="sub_text">الأقسام الثمانية عشر كلها أجزاء من متجر واحد. لكل قسم إعداداته ومكان ظهوره هنا، أما الأقسام الأربعة ذات الخدمات المركبة فتحتفظ بنماذجها الأصلية داخل الإضافة نفسها حتى تبقى عمليات الشراء والتسليم وسجلاتها كما هي. لا تظهر أدوات الإدارة أو الرفع للأعضاء.</p>
 <?php if($singleCategory){ ?><div class="tmargin10"><button type="button" class="reg_button default_btn" onclick="loadLob('addons/chat_store/system/config.php');"><i class="fa fa-arrow-right"></i> العودة إلى لوحة إدارة المتجر</button></div><?php } ?>
 <div class="csia-toolbar"><div><b><?php echo $singleCategory?'قسم واحد':count($cats).' قسماً'; ?></b> <small class="sub_text">· <?php echo $enabledCount; ?> ظاهرة حالياً</small></div><?php if(!$singleCategory){ ?><input type="search" id="csiaCategorySearch" class="full_input" placeholder="ابحث باسم القسم أو نوع الخدمة..."> <?php } ?></div>
 <?php if($nativeCats){ ?><div class="csia-card" style="margin:10px 0">
  <div class="bold" id="csiaFormTitle">إضافة خدمة أو منتج إلى هذا القسم</div><p class="csia-help">هذا النموذج يضيف منتجات إلى كتالوج خدمات التخصيص الأربعة عشر فقط. أما الباقات وواتساب وعضويات VIP وخدمات الملف الشخصي فهي أيضاً أقسام أصلية في المتجر، وتُدار منتجاتها من أدوات القسم المضمّنة أدناه دون نسخها إلى كتالوج آخر.</p>
  <form id="csiaProductForm" enctype="multipart/form-data" class="tmargin10">
   <input type="hidden" name="action" value="admin_save_product"><input type="hidden" name="product_id" id="csiaProductId" value="0">
   <div class="csia-form">
    <div class="wide"><label class="label">القسم</label><select class="full_input" name="category_id" id="csiaCategory"><?php foreach($nativeCats as $c){?><option value="<?php echo csStoreH($c['category_id']); ?>"><?php echo csStoreH($c['category_name']); ?></option><?php } ?></select></div>
    <div><label class="label">اسم المنتج</label><input class="full_input" name="product_name" id="csiaName" maxlength="140" required></div>
    <div><label class="label">القيمة / اللون / القالب</label><input class="full_input" name="effect_value" id="csiaValue" placeholder="#ffffff أو linear-gradient(...) أو a_custom1"></div>
    <div class="wide"><label class="label">الوصف</label><input class="full_input" name="product_desc" id="csiaDesc" maxlength="500"></div>
    <div id="csiaSlotWrap" class="wide"><label class="label">موضع لون صندوق الخاص</label><select class="full_input" name="effect_slot" id="csiaSlot"><option value="">اختر القسم أولاً</option><?php foreach($slotLabels as $k=>$v){?><option value="<?php echo csStoreH($k); ?>"><?php echo csStoreH($v); ?></option><?php } ?></select></div>
    <div><label class="label">السعر لكل منتج</label><input class="full_input" type="number" min="0" step="1" name="price" id="csiaPrice" value="100"><small class="csia-help">السعر مستقل لكل منتج.</small></div>
    <div><label class="label">العملة</label><select class="full_input" name="currency" id="csiaCurrency"><option value="1">ذهب</option><option value="2">ياقوت</option></select></div>
    <div><label class="label">أقل رتبة مطلوبة</label><input class="full_input" type="number" min="1" max="100" name="min_rank" id="csiaRank" value="1"></div>
    <div><label class="label">مدة المنتج بالأيام (0 دائم)</label><input class="full_input" type="number" min="0" max="3650" name="duration_days" id="csiaDays" value="0"></div>
    <div><label class="label">ترتيب العرض</label><input class="full_input" type="number" name="sort_order" id="csiaOrder" value="0"></div>
    <div><label class="label">صورة المنتج</label><input class="full_input" type="file" name="product_image" accept="image/png,image/jpeg,image/webp,image/gif"></div>
    <div class="wide"><label class="label">الرتب التي تستطيع مشاهدة المنتج</label><input class="full_input" name="view_ranks" id="csiaViewRanks" placeholder="فارغ = كل الرتب، مثال: 1,2,3"></div>
    <div class="wide"><label class="label">الرتب التي تستطيع الشراء</label><input class="full_input" name="buy_ranks" id="csiaBuyRanks" placeholder="فارغ = كل الرتب، مثال: 2,3,4"></div>
    <div class="wide"><label class="label">الرتب التي تحصل على المنتج مجاناً</label><input class="full_input" name="free_ranks" id="csiaFreeRanks" placeholder="مثال: 8,9,10"></div>
    <div class="wide"><label class="label">معرفات الأعضاء الذين يحصلون عليه مجاناً</label><input class="full_input" name="free_users" id="csiaFreeUsers" placeholder="12,44,105"></div>
    <div class="wide"><label><input type="checkbox" name="is_free" id="csiaFree"> مجاني للجميع</label> <label><input type="checkbox" name="is_active" id="csiaActive" checked> منشور في المتجر</label></div>
    <div class="wide"><button class="reg_button theme_btn" type="submit">حفظ المنتج</button> <button type="button" class="reg_button default_btn" id="csiaReset">تفريغ الحقول</button></div>
   </div>
  </form>
 </div><?php } ?>
 <div class="csia-grid" id="csiaCategoryGrid">
 <?php foreach($cats as $c){
   $cid=(string)$c['category_id'];$curHomeIcon=$homeIconAliases[$c['home_icon']??'']??($c['home_icon']??'fa-magic');
   if(!isset($homeIcons[$curHomeIcon]))$curHomeIcon='fa-magic';
   $curCategoryIcon=(string)($c['category_icon']??'fa-magic');if(!isset($categoryIcons[$curCategoryIcon]))$curCategoryIcon='fa-magic';
   $curHomeLayout=(string)($c['home_layout']??'classic');
   $curHomeStyle=(string)($c['home_style']??'neutral');if(!isset($homeStyles[$curHomeStyle]))$curHomeStyle='neutral';if(!isset($homeLayouts[$curHomeLayout]))$curHomeLayout='classic';
   $cardColor=(string)($c['product_card_color']??'#808080');if(!preg_match('/^#[0-9a-f]{6}$/i',$cardColor))$cardColor='#808080';
   $cardTransparency=max(0,min(100,(int)($c['product_card_transparency']??95)));
   $engine=$moduleActions[$cid]??null;
 ?>
  <details class="csia-card csia-category-card" <?php echo $singleCategory?'open':''; ?> data-search="<?php echo csStoreH(mb_strtolower($c['category_name'].' '.$c['category_desc'].' '.$cid,'UTF-8')); ?>">
   <summary><span class="csia-summary-icon"><i class="fa <?php echo csStoreH($curHomeIcon); ?>"></i></span><span class="csia-summary-copy"><b><?php echo csStoreH($c['category_name']); ?></b><small><?php echo isset($embeddedSections[$cid])?'قسم مدمج · خدماته وإدارته داخل المتجر':(count($prods[$cid]??array()).' منتج في كتالوج المتجر'); ?> · <?php echo (int)$c['is_enabled']===1?'ظاهر للأعضاء':'مخفي'; ?> · <?php echo csStoreH($cid); ?></small></span></summary>
   <div class="csia-category-body">
    <form class="csiaCategoryForm">
     <input type="hidden" name="action" value="admin_category_save"><input type="hidden" name="category_id" value="<?php echo csStoreH($cid); ?>">
     <div class="csia-form">
      <div><label class="label">اسم القسم</label><input class="full_input" name="category_name" value="<?php echo csStoreH($c['category_name']); ?>" maxlength="120" required></div>
      <div><label class="label">ترتيب القسم داخل المتجر</label><input class="full_input" type="number" name="sort_order" value="<?php echo (int)$c['sort_order']; ?>" min="-100000" max="100000"></div>
      <div class="wide"><label class="label">وصف القسم</label><input class="full_input" name="category_desc" value="<?php echo csStoreH($c['category_desc']); ?>" maxlength="255"></div>
      <div><label class="label">أيقونة صفحة القسم</label><select class="full_input" name="category_icon"><?php foreach($categoryIcons as $ik=>$il){?><option value="<?php echo csStoreH($ik); ?>" <?php echo $curCategoryIcon===$ik?'selected':''; ?>><?php echo csStoreH($il); ?></option><?php } ?></select></div>
      <div><label class="label">أيقونة بطاقة الصفحة الرئيسية</label><select class="full_input" name="home_icon"><?php foreach($homeIcons as $ik=>$il){?><option value="<?php echo csStoreH($ik); ?>" <?php echo $curHomeIcon===$ik?'selected':''; ?>><?php echo csStoreH($il); ?></option><?php } ?></select></div>
      <div><label class="label">تصميم بطاقة القسم (5 تصاميم)</label><select class="full_input" name="home_layout"><?php foreach($homeLayouts as $lk=>$ll){?><option value="<?php echo csStoreH($lk); ?>" <?php echo $curHomeLayout===$lk?'selected':''; ?>><?php echo csStoreH($ll); ?></option><?php } ?></select></div>
      <div><label class="label">لون / طابع البطاقة الرئيسية</label><select class="full_input" name="home_style"><?php foreach($homeStyles as $sk=>$sl){?><option value="<?php echo csStoreH($sk); ?>" <?php echo ($curHomeStyle===$sk?'selected':''); ?>><?php echo csStoreH($sl); ?></option><?php } ?></select></div>
      <div><label class="label">ترتيب بطاقة الصفحة الرئيسية</label><input class="full_input" type="number" name="home_order" value="<?php echo (int)($c['home_order']??$c['sort_order']); ?>" min="-100000" max="100000"></div>
      <div><label class="label"><input type="checkbox" name="home_pinned" value="1" <?php echo !empty($c['home_pinned'])?'checked':''; ?>> تثبيت البطاقة أعلى الصفحة</label></div>
      <div class="wide"><label class="label">لون مربعات الخدمات داخل هذا القسم</label><div class="csia-color-row"><input type="color" name="product_card_color" value="<?php echo csStoreH($cardColor); ?>"><span class="csia-help">يطبق على بطاقات منتجات هذا القسم، بما فيها بطاقات المحرك المتخصص.</span></div></div>
      <div class="wide"><label class="label">شفافية لون مربع الخدمة: <output class="csia-opacity-value"><?php echo $cardTransparency; ?>%</output></label><input class="csia-range" type="range" name="product_card_transparency" min="0" max="100" value="<?php echo $cardTransparency; ?>"><small class="csia-help">95% شفافية افتراضية تعني ظهور اللون بنسبة 5% فقط. صفر = لون كامل، و100 = شفاف تماماً.</small><div class="csia-color-preview" style="background:<?php $rgb=sscanf($cardColor,'#%02x%02x%02x');echo 'rgba('.(int)$rgb[0].','.(int)$rgb[1].','.(int)$rgb[2].','.number_format((100-$cardTransparency)/100,2,'.','').')'; ?>"></div></div>
      <div><label class="label">رتب مشاهدة القسم</label><input class="full_input" name="view_ranks" value="<?php echo csStoreH($c['view_ranks']??''); ?>" placeholder="فارغ = جميع الرتب أو 1,2,3 أو *"></div>
      <div><label class="label">رتب شراء القسم</label><input class="full_input" name="buy_ranks" value="<?php echo csStoreH($c['buy_ranks']??''); ?>" placeholder="فارغ = جميع الرتب أو 2,3 أو *"></div>
      <div class="wide"><label><input type="checkbox" class="csiaCatState" data-category="<?php echo csStoreH($cid); ?>" <?php echo (int)$c['is_enabled']?'checked':''; ?>> إظهار القسم للأعضاء</label></div>
      <div class="wide"><button type="submit" class="reg_button theme_btn">حفظ بيانات القسم ومظهره</button></div>
     </div>
    </form>
    <?php if($engine){ ?><div class="csia-engine"><span class="csia-help">أدوات هذا القسم المضمّنة — تحتفظ بطريقة الشراء والتسليم وسجلات الأعضاء الأصلية دون إنشاء منتجات أو جداول مكررة.</span><button type="button" class="tiny_button theme_btn" onclick="loadLob('<?php echo csStoreH($engine['path']); ?>');"><?php echo csStoreH($engine['label']); ?></button></div><?php } ?>
    <?php if(!$engine && (in_array($cid,$nativeCategoryIds,true) || (int)($c['is_custom']??0)===1)){ ?><div class="csia-engine"><span class="csia-help">إدارة باقات الاشتراك وأماكن ظهور كل منتج في واجهات الشات المدعومة.</span><button type="button" class="tiny_button theme_btn" onclick="loadLob('addons/chat_store/system/subscription_admin.php?category=<?php echo rawurlencode($cid); ?>');">الباقات وأماكن الظهور</button></div><?php } ?>
    <hr>
    <div class="bold"><i class="fa <?php echo csStoreH($curHomeIcon); ?>"></i> منتجات وخدمات القسم <small>(<?php echo count($prods[$cid]??array()); ?>)</small></div>
    <div class="csia-products tmargin10">
    <?php foreach(($prods[$cid]??array()) as $p){?>
     <div class="csia-product">
      <b><?php echo csStoreH($p['product_name']); ?></b>
      <small><?php echo (int)$p['is_free']===1?'مجاني للجميع':number_format((int)$p['price']).' '.((int)$p['currency']===2?'ياقوت':'ذهب'); ?> · <?php echo (int)$p['is_active']===1?'منشور':'مخفي'; ?><?php if($p['effect_slot']!==''){?><br><?php echo csStoreH($slotLabels[$p['effect_slot']]??$p['effect_slot']);?><?php } ?></small>
      <div class="btable"><div class="bcell_mid"><button type="button" class="tiny_button theme_btn csiaEdit" data-p="<?php echo csStoreH(json_encode($p,JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP)); ?>">تعديل</button></div><div class="bcell_mid"><button type="button" class="tiny_button delete_btn csiaState" data-id="<?php echo (int)$p['product_id']; ?>" data-active="<?php echo (int)!$p['is_active']; ?>"><?php echo (int)$p['is_active']===1?'إخفاء':'نشر'; ?></button></div><div class="bcell_mid"><button type="button" class="tiny_button delete_btn csiaDelete" data-id="<?php echo (int)$p['product_id']; ?>">حذف من المتجر</button></div></div>
     </div>
    <?php } ?>
    </div>
    <?php if(!$engine && empty($prods[$cid])){ ?><p class="csia-help">لا توجد منتجات في الكتالوج الموحد حالياً. يمكنك إضافة خدمة من النموذج أعلى الصفحة.</p><?php } ?>
   </div>
  </details>
 <?php } ?>
 </div>
 <?php if(!$singleCategory){ ?><div class="csia-card tmargin10"><b>أدوات الإدارة الموحّدة</b><p class="csia-help">اسم المتجر وموضعه في القائمة الجانبية وتفعيل المتجر من إعداد الصفحة الرئيسية. إعدادات العضويات والميزات التقليدية محفوظة في محركاتها الأصلية.</p><button type="button" class="reg_button default_btn" onclick="loadLob('addons/chat_store/system/store_home_admin.php');">إعدادات المتجر والقائمة الجانبية</button></div><?php } ?>
</div>
<script data-cfasync="false">
(function($){if(!$)return;
 function reset(){ $('#csiaProductForm')[0].reset();$('#csiaProductId').val(0);$('#csiaFree').prop('checked',false);$('#csiaActive').prop('checked',true);$('#csiaPrice').val(100);$('#csiaFormTitle').text('إضافة خدمة أو منتج إلى الأقسام الأصلية');toggleSlot(); }
 function toggleSlot(){ $('#csiaSlotWrap').toggle($('#csiaCategory').val()==='private_box_color'); }
 $('#csiaReset').on('click',reset);$('#csiaCategory').on('change',toggleSlot);toggleSlot();
 $('#csiaCategorySearch').on('input',function(){var q=$.trim($(this).val().toLowerCase());$('.csia-category-card').each(function(){var hay=String($(this).attr('data-search')||'')+' '+$(this).text().toLowerCase();$(this).toggle(!q||hay.indexOf(q)!==-1);});});
 $('.csiaCategoryForm').on('input change','[name="product_card_transparency"],[name="product_card_color"]',function(){var f=this.form,trans=parseInt($(f).find('[name="product_card_transparency"]').val(),10)||0,color=$(f).find('[name="product_card_color"]').val()||'#808080';$(f).find('.csia-opacity-value').text(trans+'%');var n=parseInt(color.slice(1),16),r=(n>>16)&255,g=(n>>8)&255,b=n&255;$(f).find('.csia-color-preview').css('background','rgba('+r+','+g+','+b+','+((100-trans)/100)+')');});
 $('.csiaEdit').on('click',function(){var p=JSON.parse($(this).attr('data-p'));$('#csiaProductId').val(p.product_id);$('#csiaFormTitle').text('تعديل: '+p.product_name);$('#csiaCategory').val(p.category_id);$('#csiaName').val(p.product_name);$('#csiaValue').val(p.effect_value);$('#csiaDesc').val(p.product_desc);$('#csiaSlot').val(p.effect_slot);$('#csiaPrice').val(p.price);$('#csiaCurrency').val(p.currency);$('#csiaRank').val(p.min_rank);$('#csiaDays').val(p.duration_days);$('#csiaOrder').val(p.sort_order);$('#csiaViewRanks').val(p.view_ranks);$('#csiaBuyRanks').val(p.buy_ranks);$('#csiaFreeRanks').val(p.free_ranks);$('#csiaFreeUsers').val(p.free_users);$('#csiaFree').prop('checked',p.is_free==1);$('#csiaActive').prop('checked',p.is_active==1);toggleSlot();$('html,body').animate({scrollTop:0},200);});
 $('#csiaProductForm').on('submit',function(e){e.preventDefault();if(!$('#csiaFree').is(':checked')&&(parseInt($('#csiaPrice').val(),10)||0)<1){callSaved('أدخل سعراً أكبر من صفر أو فعّل خيار مجاني للجميع.',3);$('#csiaPrice').focus();return;}var fd=new FormData(this);fd.append('token',utk);$.ajax({url:'addons/chat_store/system/integrated_action.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',success:function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('<?php echo csStoreH($adminReloadUrl); ?>');},error:function(){callSaved(system.error,3);}});});
 $('.csiaDelete').on('click',function(){var b=$(this);if(!confirm('إزالة هذه الخدمة من المتجر؟ سيتم إلغاء مشتريات الأعضاء واشتراكات هذا المنتج وإيقاف تأثيره مع الاحتفاظ بسجل الشراء.'))return;b.prop('disabled',true);$.post('addons/chat_store/system/integrated_action.php',{action:'admin_product_delete',product_id:b.attr('data-id'),token:utk},function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('<?php echo csStoreH($adminReloadUrl); ?>');else b.prop('disabled',false);},'json').fail(function(){callSaved(system.error,3);b.prop('disabled',false);});});
 $('.csiaState').on('click',function(){var b=$(this);$.post('addons/chat_store/system/integrated_action.php',{action:'admin_product_state',product_id:b.attr('data-id'),is_active:b.attr('data-active'),token:utk},function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('<?php echo csStoreH($adminReloadUrl); ?>');},'json').fail(function(){callSaved(system.error,3);});});
 $('.csiaCatState').on('change',function(){var c=$(this);$.post('addons/chat_store/system/integrated_action.php',{action:'admin_category_state',category_id:c.attr('data-category'),is_enabled:c.is(':checked')?1:0,token:utk},function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)c.closest('.csia-category-card').find('summary small').first().text(c.is(':checked')?'قسم ظاهر':'قسم مخفي');else c.prop('checked',!c.is(':checked'));},'json').fail(function(){callSaved(system.error,3);c.prop('checked',!c.is(':checked'));});});
 $('.csiaCategoryForm').on('submit',function(e){e.preventDefault();var fd=new FormData(this);fd.append('token',utk);$.ajax({url:'addons/chat_store/system/integrated_action.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',success:function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('<?php echo csStoreH($adminReloadUrl); ?>');},error:function(){callSaved(system.error,3);}});});
})(window.jQuery);
</script>
