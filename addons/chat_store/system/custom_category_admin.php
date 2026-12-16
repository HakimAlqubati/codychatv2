<?php
$load_addons='chat_store';require_once('../../../system/config_addons.php');require_once __DIR__.'/integrated_lib.php';csStoreEnsureSchema();csStoreEnsureExtensionSchema();if(!csStoreIsAdmin()){http_response_code(403);die('No permission');}
$types=csStoreSupportedServiceTypes();$customCats=array();$cq=$mysqli->query("SELECT category_id,category_name,category_desc FROM cs_store_categories WHERE is_custom=1 AND is_deleted=0 AND category_id<>'name_banners' ORDER BY sort_order,category_name");if($cq){while($cr=$cq->fetch_assoc())$customCats[]=$cr;}
?>
<div class="page_element pad10" id="csCustomCategoryAdmin" dir="rtl">
 <div class="bold"><i class="fa fa-plus-square"></i> إنشاء قسم جديد</div>
 <p class="sub_text">ينشئ قسماً إضافياً دون تعديل الأقسام الأصلية الـ18. اختر نوع خدمة له نقطة ربط فعلية في الشات؛ الأنواع المعروضة هنا هي الأنواع التي يدعمها محرك المتجر حالياً.</p>
 <form id="csCustomCategoryForm" class="tmargin15">
  <input type="hidden" name="action" value="admin_category_create">
  <div class="setting_element"><label class="label">اسم القسم</label><input class="full_input" name="category_name" maxlength="120" required placeholder="مثلاً: لافتات خلف الأسماء"></div>
  <div class="setting_element"><label class="label">وصف القسم</label><textarea class="full_input" name="category_desc" maxlength="255" rows="3" placeholder="وصف مختصر يظهر للأعضاء"></textarea></div>
  <div class="setting_element"><label class="label">نوع الخدمة وربطها داخل الشات</label><select class="full_input" name="service_type" required><?php foreach($types as $key=>$label){?><option value="<?php echo csStoreH($key); ?>"><?php echo csStoreH($label); ?></option><?php } ?></select></div>
  <div class="setting_element"><label class="label">أيقونة القسم</label><select class="full_input" name="category_icon"><option value="fa-magic">تأثيرات</option><option value="fa-font">خطوط</option><option value="fa-paint-brush">ألوان</option><option value="fa-picture-o">صور</option><option value="fa-commenting">رسائل</option><option value="fa-user-circle">ملف عضو</option><option value="fa-trophy">شارة</option></select></div>
  <button type="submit" class="reg_button theme_btn"><i class="fa fa-plus"></i> إنشاء القسم</button>
 </form>
 <div class="sub_text tmargin10">بعد الإنشاء، افتح القسم من إدارة المتجر لإضافة المنتجات والباقات وأماكن ظهور الخدمات. لا تنشئ هذه الأداة نوعاً لا يدعمه المحرك.</div>
 <?php if($customCats){ ?><hr><div class="bold">الأقسام التي أنشأتها</div><div class="pad10">
 <?php foreach($customCats as $cc){ ?><div class="page_element flex_between flex_wrap gap10" style="margin-bottom:7px"><div><b><?php echo csStoreH($cc['category_name']); ?></b><div class="sub_text"><?php echo csStoreH($cc['category_desc']); ?></div></div><button type="button" class="reg_button delete_btn" data-cs-delete-category="<?php echo csStoreH($cc['category_id']); ?>">حذف القسم وخدماته</button></div><?php } ?>
 </div><?php } ?>
</div>
<script data-cfasync="false">
(function($){if(!$)return;$('#csCustomCategoryForm').off('submit.csCustom').on('submit.csCustom',function(e){e.preventDefault();var fd=new FormData(this);fd.append('token',utk);$.ajax({url:'addons/chat_store/system/integrated_action.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',success:function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('addons/chat_store/system/integrated_admin.php?category='+encodeURIComponent(r.category_id));},error:function(){callSaved(system.error,3);}});});
 $('#csCustomCategoryAdmin').off('click.csDeleteCategory').on('click.csDeleteCategory','[data-cs-delete-category]',function(){var cat=$(this).attr('data-cs-delete-category');if(!confirm('سيتم حذف القسم ومنتجاته وإلغاء مشترياته واشتراكاته وتأثيراته لدى الأعضاء. تبقى سجلات الشراء للمراجعة. هل تريد المتابعة؟'))return;var b=$(this);b.prop('disabled',true);$.post('addons/chat_store/system/integrated_action.php',{action:'admin_custom_category_delete',category_id:cat,token:utk},function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('addons/chat_store/system/custom_category_admin.php');else b.prop('disabled',false);},'json').fail(function(){callSaved(system.error,3);b.prop('disabled',false);});});
})(window.jQuery);
</script>
