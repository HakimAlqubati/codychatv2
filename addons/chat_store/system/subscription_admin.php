<?php
$load_addons='chat_store';require_once('../../../system/config_addons.php');require_once __DIR__.'/integrated_lib.php';csStoreEnsureSchema();csStoreEnsureExtensionSchema();if(!csStoreIsAdmin()){http_response_code(403);die('No permission');}
$catId=isset($_GET['category'])?preg_replace('/[^a-zA-Z0-9_]/','',(string)$_GET['category']):'';$st=$mysqli->prepare('SELECT * FROM cs_store_categories WHERE category_id=? LIMIT 1');if(!$st)die('Database error');$st->bind_param('s',$catId);$st->execute();$q=$st->get_result();$category=$q?$q->fetch_assoc():null;$st->close();if(!$category){http_response_code(404);die('Category not found');}
$type=trim((string)$category['service_type']);if($type==='')$type=$catId;$locations=csStoreAvailableLocations($type);$products=array();$ps=$mysqli->prepare('SELECT product_id,product_name,product_image,is_active FROM cs_store_products WHERE category_id=? ORDER BY sort_order,product_id');if($ps){$ps->bind_param('s',$catId);$ps->execute();$pq=$ps->get_result();if($pq)while($r=$pq->fetch_assoc())$products[]=$r;$ps->close();}
$plans=array();$pl=$mysqli->prepare('SELECT * FROM cs_store_subscription_plans WHERE category_id=? ORDER BY sort_order,plan_id');if($pl){$pl->bind_param('s',$catId);$pl->execute();$lq=$pl->get_result();if($lq)while($r=$lq->fetch_assoc())$plans[]=$r;$pl->close();}
$modes=array(1=>'اشتراك يسمح بتغيير المنتجات',2=>'اشتراك لمجموعة منتجات محددة',3=>'اشتراك للقسم / الخدمة كاملة',4=>'اشتراك لمنتج واحد محفوظ فقط');
?>
<style>
.cs-subadmin{padding:12px;direction:rtl}.cs-subcard{border:1px solid #8885;border-radius:11px;padding:12px;margin:10px 0;background:rgba(120,120,120,.035)}.cs-subgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.cs-subgrid .wide{grid-column:1/-1}.cs-subadmin input,.cs-subadmin select,.cs-subadmin textarea{width:100%;min-width:0}.cs-subproducts{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:8px}.cs-subproduct{border:1px solid #8884;border-radius:8px;padding:9px}.cs-subproduct label{display:flex;align-items:center;gap:7px}.cs-subproduct input[type=checkbox]{width:auto}.cs-subhint{font-size:11px;color:var(--text-muted,#888);line-height:1.65}.cs-subplan{border:1px solid #8884;border-radius:9px;padding:10px;margin:8px 0}.cs-subplan-actions{display:flex;gap:6px;flex-wrap:wrap}.cs-subplan-actions button{min-width:85px}@media(max-width:600px){.cs-subgrid{grid-template-columns:1fr}.cs-subgrid .wide{grid-column:auto}.cs-subadmin{padding:8px}}
</style>
<div class="page_element cs-subadmin" id="csSubscriptionAdmin" data-category="<?php echo csStoreH($catId); ?>">
 <div class="bold"><i class="fa fa-refresh"></i> الاشتراكات وأماكن ظهور الخدمات — <?php echo csStoreH($category['category_name']); ?></div>
 <p class="cs-subhint">الشراء المنفرد يبقى مستقلاً. الباقات أدناه طبقة اختيارية فوق المنتجات الحالية. النمط الرابع يقيد الاشتراك بالمنتج المختار وحده؛ أما بقية الأنماط فتطبق صلاحياتها وفق المنتجات المشمولة.</p>
 <div class="cs-subcard">
  <div class="bold">إضافة / تعديل باقة اشتراك</div>
  <form id="csSubscriptionPlanForm" class="tmargin10">
   <input type="hidden" name="action" value="admin_plan_save"><input type="hidden" name="category_id" value="<?php echo csStoreH($catId); ?>"><input type="hidden" name="plan_id" id="csPlanId" value="0">
   <div class="cs-subgrid">
    <div><label class="label">اسم الباقة</label><input class="full_input" name="plan_name" id="csPlanName" maxlength="120" required></div>
    <div><label class="label">نمط الاشتراك</label><select class="full_input" name="subscription_mode" id="csPlanMode"><?php foreach($modes as $k=>$v){?><option value="<?php echo $k; ?>"><?php echo csStoreH($v); ?></option><?php } ?></select></div>
    <div><label class="label">المدة بالأيام</label><input class="full_input" type="number" name="duration_days" id="csPlanDays" min="1" max="3650" value="30" required></div>
    <div><label class="label">السعر</label><input class="full_input" type="number" name="price" id="csPlanPrice" min="0" value="0" required></div>
    <div><label class="label">العملة</label><select class="full_input" name="currency" id="csPlanCurrency"><option value="1">ذهب</option><option value="2">ياقوت</option></select></div>
    <div><label class="label">ترتيب الباقة</label><input class="full_input" type="number" name="sort_order" id="csPlanSort" value="0"></div>
    <div class="wide"><label class="label">معرفات المنتجات المشمولة (للنمط الثاني، أو اتركها فارغة للأنماط الأخرى)</label><input class="full_input" name="allowed_product_ids" id="csPlanAllowed" placeholder="مثال: 12,15,19"><small class="cs-subhint">النمط الرابع يحدد المنتج من معاينة العضو، وليس من هذه القائمة.</small></div>
    <div><label class="label">مصدر الوصف</label><select class="full_input" name="description_mode" id="csPlanDescMode"><option value="auto">تلقائي حسب نوع الاشتراك</option><option value="product">مرتبط بالمنتج المختار</option><option value="manual">وصف يدوي</option></select></div>
    <div><label class="label">عبارة الشارة</label><input class="full_input" name="badge_text" id="csPlanBadge" maxlength="60" placeholder="الأفضل قيمة"></div>
    <div class="wide"><label class="label">الوصف اليدوي / المخصص</label><textarea class="full_input" name="description_text" id="csPlanDesc" maxlength="500" rows="2"></textarea></div>
    <div><label><input type="checkbox" name="badge_visible" id="csPlanBadgeVisible" value="1"> إظهار الشارة</label></div>
    <div><label><input type="checkbox" name="is_active" id="csPlanActive" value="1" checked> تفعيل الباقة</label></div>
    <div class="wide"><button type="submit" class="reg_button theme_btn">حفظ الباقة</button> <button type="button" class="reg_button default_btn" id="csPlanReset">تفريغ النموذج</button></div>
   </div>
  </form>
 </div>
 <div class="cs-subcard"><div class="bold">الباقات المسجلة (<?php echo count($plans); ?>)</div>
  <?php if(!$plans){?><p class="cs-subhint">لا توجد باقات بعد. يمكنك إضافة مدد أسبوعية أو شهرية أو أي عدد أيام هنا.</p><?php }foreach($plans as $p){$json=json_encode($p,JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP);?>
   <div class="cs-subplan"><b><?php echo csStoreH($p['plan_name']); ?></b><div class="cs-subhint"><?php echo csStoreH($modes[(int)$p['subscription_mode']]??''); ?> · <?php echo (int)$p['duration_days']; ?> يوم · <?php echo number_format((int)$p['price']).' '.((int)$p['currency']===2?'ياقوت':'ذهب'); ?> · <?php echo (int)$p['is_active']?'مفعلة':'متوقفة'; ?><?php if((int)$p['badge_visible']&&$p['badge_text']!==''){?> · <?php echo csStoreH($p['badge_text']);?><?php } ?></div><div class="cs-subplan-actions tmargin10"><button type="button" class="tiny_button theme_btn csPlanEdit" data-plan="<?php echo csStoreH($json); ?>">تعديل</button><button type="button" class="tiny_button delete_btn csPlanDelete" data-id="<?php echo (int)$p['plan_id']; ?>">حذف / إيقاف</button></div></div>
  <?php } ?>
 </div>
 <div class="cs-subcard"><div class="bold">أماكن ظهور المنتجات داخل الشات</div><p class="cs-subhint">لا تظهر إلا نقاط الربط التي يدعمها نوع الخدمة الحالي. المنتجات لا تنتقل تلقائياً إلى واجهة أخرى. إذا لم تخصص مواقع، يستخدم المحرك المواقع الافتراضية لهذا النوع.</p>
  <?php if(!$products){?><p class="cs-subhint">لا توجد منتجات في هذا القسم.</p><?php }foreach($products as $product){$stored=csStoreProductLocations((int)$product['product_id']);?>
   <form class="csLocationForm cs-subplan"><input type="hidden" name="action" value="admin_locations_save"><input type="hidden" name="product_id" value="<?php echo (int)$product['product_id']; ?>"><b><?php echo csStoreH($product['product_name']); ?></b> <small class="cs-subhint">#<?php echo (int)$product['product_id']; ?></small>
    <div class="cs-subproducts tmargin10"><?php foreach($locations as $key=>$label){$checked=!$stored?true:!empty($stored[$key]);?><div class="cs-subproduct"><label><input type="checkbox" name="locations[]" value="<?php echo csStoreH($key); ?>" <?php echo $checked?'checked':''; ?>><?php echo csStoreH($label); ?></label></div><?php } ?></div>
    <button type="submit" class="tiny_button theme_btn tmargin10">حفظ أماكن الظهور</button>
   </form>
  <?php } ?>
 </div>
</div>
<script data-cfasync="false">
(function($){if(!$)return;var root=$('#csSubscriptionAdmin');function resetPlan(){var f=$('#csSubscriptionPlanForm')[0];f.reset();$('#csPlanId').val(0);$('#csPlanDays').val(30);$('#csPlanActive').prop('checked',true);}
$('#csPlanReset').on('click',resetPlan);root.on('click','.csPlanEdit',function(){var p=JSON.parse($(this).attr('data-plan'));$('#csPlanId').val(p.plan_id);$('#csPlanName').val(p.plan_name);$('#csPlanMode').val(p.subscription_mode);$('#csPlanDays').val(p.duration_days);$('#csPlanPrice').val(p.price);$('#csPlanCurrency').val(p.currency);$('#csPlanSort').val(p.sort_order);var ids=[];try{ids=JSON.parse(p.allowed_product_ids||'[]')||[];}catch(e){}$('#csPlanAllowed').val(ids.join(','));$('#csPlanDescMode').val(p.description_mode);$('#csPlanDesc').val(p.description_text);$('#csPlanBadge').val(p.badge_text);$('#csPlanBadgeVisible').prop('checked',p.badge_visible==1);$('#csPlanActive').prop('checked',p.is_active==1);$('html,body').animate({scrollTop:0},180);});
$('#csSubscriptionPlanForm').on('submit',function(e){e.preventDefault();var fd=new FormData(this);fd.append('token',utk);$.ajax({url:'addons/chat_store/system/integrated_action.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',success:function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('addons/chat_store/system/subscription_admin.php?category='+encodeURIComponent(root.attr('data-category')));},error:function(){callSaved(system.error,3);}});});
root.on('submit','.csLocationForm',function(e){e.preventDefault();var fd=new FormData(this);fd.append('token',utk);$.ajax({url:'addons/chat_store/system/integrated_action.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',success:function(r){callSaved(r.message||system.error,r.success?1:3);},error:function(){callSaved(system.error,3);}});});
root.on('click','.csPlanDelete',function(){var id=$(this).attr('data-id');if(!confirm('حذف الباقة؟ الاشتراكات النشطة السابقة تحتفظ بسجلها ولا تُستعاد تلقائياً.'))return;$.post('addons/chat_store/system/integrated_action.php',{action:'admin_plan_delete',plan_id:id,token:utk},function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('addons/chat_store/system/subscription_admin.php?category='+encodeURIComponent(root.attr('data-category')));},'json').fail(function(){callSaved(system.error,3);});});
})(window.jQuery);
</script>
