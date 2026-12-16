<?php
$load_addons='chat_store';
require_once('../../../system/config_addons.php');
require_once __DIR__.'/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
if(!function_exists('canManageAddons') || !canManageAddons()){http_response_code(403);die();}
$cats=csStoreCategories();
$storeTitle=csStoreGetMeta('store_title','متجر الخدمات');
$storeEnabled=csStoreGetMeta('store_enabled','1')==='1';
$lifecycle=csStoreGetMeta('store_lifecycle','installed');
$productCounts=array();
$counts=$mysqli->query("SELECT category_id,COUNT(*) AS total,SUM(is_active=1) AS active FROM cs_store_products GROUP BY category_id");
if($counts){while($r=$counts->fetch_assoc())$productCounts[$r['category_id']]=$r;}
// Every store category opens through the same native category-management page.
// The four specialized service engines remain embedded in the store and are
// reached from their own category controls without changing their data tables.
$embeddedSections=csStoreEmbeddedSections();
$categoryRoutes=array();
foreach($cats as $cat){
 $id=(string)$cat['category_id'];
 $categoryRoutes[$id]='addons/chat_store/system/integrated_admin.php?category='.rawurlencode($id);
}
$catIcons=array('fa-paint-brush','fa-sun-o','fa-magic','fa-font','fa-commenting','fa-tint','fa-adjust','fa-smile-o','fa-home','fa-film','fa-file-image-o','fa-comments','fa-trophy','fa-picture-o','fa-shopping-bag','fa-headphones','fa-diamond','fa-user','fa-whatsapp','fa-user-circle');
?>
<?php echo elementTitle('إدارة متجر الخدمات','loadL(\'admin/setting_addons.php\');'); ?>
<style>
.csadm{padding:12px;direction:rtl;color:var(--text-color)}.csadm-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px}.csadm-title{font-size:17px;font-weight:800}.csadm-sub{font-size:11px;line-height:1.7;color:var(--text-muted,#888);margin-top:4px}.csadm-state{font-size:11px;padding:5px 9px;border-radius:18px;border:1px solid rgba(120,120,120,.22);white-space:nowrap}.csadm-tools{display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:9px;margin:12px 0 16px}.csadm-tool{display:flex;align-items:center;gap:10px;text-align:right;width:100%;min-width:0;padding:11px;border:1px solid rgba(125,110,160,.2);border-radius:12px;background:rgba(125,110,160,.045);color:inherit;cursor:pointer}.csadm-tool-icon{width:38px;height:38px;flex:0 0 38px;border-radius:11px;display:grid;place-items:center;background:rgba(125,95,180,.12);font-size:16px}.csadm-tool-copy{min-width:0;display:flex;flex-direction:column;gap:3px}.csadm-tool-copy b{font-size:12px}.csadm-tool-copy small{font-size:10px;color:var(--text-muted,#888);line-height:1.5}.csadm-search{margin:8px 0 12px}.csadm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:11px;align-items:stretch}.csadm-section-card{border:1px solid rgba(125,110,160,.22);border-radius:14px;padding:12px;min-width:0;background:var(--chatbox2,rgba(120,120,120,.035));display:flex;flex-direction:column;gap:9px;transition:border-color .15s,transform .15s}.csadm-section-card:hover{border-color:var(--theme-main,#9876d6);transform:translateY(-1px)}.csadm-section-top{display:flex;align-items:center;justify-content:center;min-height:56px}.csadm-section-icon{width:42px;height:42px;flex:0 0 42px;border-radius:12px;display:grid;place-items:center;border:1px solid rgba(125,110,160,.22);background:rgba(125,95,180,.10);font-size:18px;color:var(--theme-main,#9876d6)}.csadm-section-name{font-size:13px;font-weight:800;text-align:center;line-height:1.5;overflow-wrap:anywhere}.csadm-section-desc{font-size:10px;color:var(--text-muted,#888);text-align:center;line-height:1.65;min-height:32px;overflow-wrap:anywhere}.csadm-section-meta{display:flex;align-items:center;justify-content:center;gap:6px;flex-wrap:wrap;margin-top:auto}.csadm-pill{border-radius:20px;padding:3px 7px;font-size:9px;background:rgba(120,120,120,.10);border:1px solid rgba(120,120,120,.12)}.csadm-pill.off{color:#b75e55;background:rgba(190,70,70,.08)}.csadm-open{width:100%;border:0;border-radius:8px;padding:9px 10px;background:var(--theme-main,#7656b5);color:#fff;font-weight:700;font-size:11px;cursor:pointer}.csadm-empty{padding:16px;text-align:center;border:1px dashed rgba(120,120,120,.3);border-radius:12px;color:var(--text-muted,#888)}
@media(max-width:620px){.csadm{padding:9px}.csadm-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.csadm-section-card{padding:9px;gap:7px}.csadm-section-desc{min-height:42px}.csadm-tools{grid-template-columns:1fr 1fr;gap:7px}.csadm-tool{padding:8px;gap:7px}.csadm-tool-icon{width:34px;height:34px;flex-basis:34px}}
@media(max-width:360px){.csadm-grid,.csadm-tools{grid-template-columns:1fr}.csadm-section-card{padding:12px}}
</style>
<div class="page_full csadm" id="csAddonStoreAdmin">
 <div class="csadm-head"><div><div class="csadm-title"><?php echo csStoreH($storeTitle); ?> — لوحة إدارة الإضافة</div><div class="csadm-sub">إدارة الأقسام والخدمات من مكان واحد. افتح بطاقة القسم للدخول إلى صفحة إدارته التنفيذية.</div></div><span class="csadm-state" style="<?php echo $storeEnabled?'color:#278b58':'color:#b75e55'; ?>"><?php echo $storeEnabled?'المتجر متاح للأعضاء':'المتجر متوقف مؤقتاً'; ?></span></div>
 <?php if($lifecycle!=='installed'){ ?><div class="csadm-tool" style="width:100%;margin:10px 0"><span class="csadm-tool-copy"><b>الإضافة ألغيت سابقاً</b><small>تم تعطيل الاستحقاقات السابقة عمداً. إعادة التفعيل لن تعيد عضويات أو مشتريات الأعضاء تلقائياً.</small></span><button type="button" class="reg_button theme_btn" id="csStoreReactivate">إعادة تفعيل المتجر</button></div><?php } ?>
 <div class="csadm-tools">
  <button type="button" class="csadm-tool" data-csadm-open="addons/chat_store/system/store_home_admin.php"><span class="csadm-tool-icon"><i class="fa fa-cog"></i></span><span class="csadm-tool-copy"><b>الإعدادات الرئيسية</b><small>اسم المتجر، تشغيله، ومكانه في القائمة الجانبية</small></span></button>
  <button type="button" class="csadm-tool" data-csadm-open="addons/chat_store/system/integrated_admin.php"><span class="csadm-tool-icon"><i class="fa fa-th-large"></i></span><span class="csadm-tool-copy"><b>إدارة متقدمة لكل الأقسام</b><small>تعديل معلومات الأقسام ومنتجاتها ومظهرها</small></span></button>
  <button type="button" class="csadm-tool" data-csadm-open="addons/chat_store/system/frame_admin.php"><span class="csadm-tool-icon"><i class="fa fa-picture-o"></i></span><span class="csadm-tool-copy"><b>إدارة الإطارات</b><small>الرفع والتسعير والمقاس والموضع</small></span></button>
  <button type="button" class="csadm-tool" data-csadm-open="addons/chat_store/system/level_badge_admin.php"><span class="csadm-tool-icon"><i class="fa fa-level-up"></i></span><span class="csadm-tool-copy"><b>بطاقة المستوى</b><small>إعدادات شارة المستوى ومظهرها</small></span></button>
  <button type="button" class="csadm-tool" data-csadm-open="addons/chat_store/system/legacy_admin.php"><span class="csadm-tool-icon"><i class="fa fa-history"></i></span><span class="csadm-tool-copy"><b>الأنظمة الأصلية المحفوظة</b><small>خطط الرتب وPremium وإعدادات العملات القديمة</small></span></button>
  <button type="button" class="csadm-tool" data-csadm-open="addons/chat_store/system/custom_category_admin.php"><span class="csadm-tool-icon"><i class="fa fa-plus-square"></i></span><span class="csadm-tool-copy"><b>إنشاء قسم جديد</b><small>إنشاء خدمات إضافية من نقاط الربط المدعومة</small></span></button>
  <button type="button" class="csadm-tool" data-csadm-open="addons/chat_store/system/name_banners_admin.php"><span class="csadm-tool-icon"><i class="fa fa-font"></i></span><span class="csadm-tool-copy"><b>إدارة لافتات خلف الأسماء</b><small>الصور والأبعاد والظهور والسعر والمدة</small></span></button>
 </div>
 <div class="csadm-head"><div><div class="csadm-title">أقسام المتجر (<?php echo count($cats); ?>)</div><div class="csadm-sub">18 قسماً أصلياً ضمن متجر واحد. كل بطاقة تفتح إعدادات القسم وإدارته التفصيلية من لوحة المتجر.</div></div><input id="csadmSearch" class="full_input" style="max-width:290px" type="search" placeholder="ابحث عن قسم أو خدمة..."></div>
 <?php if(!$cats){ ?><div class="csadm-empty">لا توجد أقسام مسجلة في المتجر حالياً.</div><?php } else { ?>
 <div class="csadm-grid" id="csadmGrid">
 <?php foreach($cats as $cat){$id=(string)$cat['category_id'];$route=$categoryRoutes[$id]??'addons/chat_store/system/integrated_admin.php?category='.rawurlencode($id);$module=isset($embeddedSections[$id]);$count=(int)($productCounts[$id]['total']??0);$active=(int)($cat['is_enabled']??0)===1;$icon=(string)($cat['category_icon']??'');if(!in_array($icon,$catIcons,true))$icon=(string)($cat['home_icon']??'fa-magic');if(!in_array($icon,$catIcons,true))$icon='fa-magic';?>
  <article class="csadm-section-card" data-search="<?php echo csStoreH(mb_strtolower($cat['category_name'].' '.$cat['category_desc'].' '.$id,'UTF-8')); ?>">
   <div class="csadm-section-top"><span class="csadm-section-icon"><i class="fa <?php echo csStoreH($icon); ?>" aria-hidden="true"></i></span></div>
   <div class="csadm-section-name"><?php echo csStoreH($cat['category_name']); ?></div>
   <div class="csadm-section-desc"><?php echo csStoreH($cat['category_desc']?:'إدارة إعدادات وخدمات هذا القسم.'); ?></div>
   <div class="csadm-section-meta"><span class="csadm-pill <?php echo $active?'':'off'; ?>"><?php echo $active?'مفعل':'متوقف'; ?></span><span class="csadm-pill"><?php echo $module?'قسم مدمج ضمن المتجر':number_format($count).' منتج'; ?></span></div>
   <button type="button" class="csadm-open" data-csadm-open="<?php echo csStoreH($route); ?>">إدارة القسم <i class="fa fa-angle-left"></i></button>
  </article>
 <?php } ?>
 </div><?php } ?>
</div>
<script data-cfasync="false">
(function($){if(!$)return;
 $('#csAddonStoreAdmin').off('click.csadm').on('click.csadm','[data-csadm-open]',function(){var target=$(this).attr('data-csadm-open');if(target&&/^addons\/chat_store\/[a-zA-Z0-9_/?=&.-]+$/.test(target)){loadLob(target);}});
 $('#csadmSearch').on('input',function(){var q=$.trim($(this).val().toLowerCase());$('#csadmGrid .csadm-section-card').each(function(){var text=String($(this).attr('data-search')||'').toLowerCase();$(this).toggle(!q||text.indexOf(q)!==-1);});});
 $('#csStoreReactivate').on('click',function(){var b=$(this);if(!confirm('سيتم تشغيل المتجر من جديد، دون إعادة تفعيل أي خدمة أو اشتراك سابق لدى الأعضاء. متابعة؟'))return;b.prop('disabled',true);$.post('addons/chat_store/system/integrated_action.php',{action:'admin_store_reactivate',token:utk},function(r){callSaved(r.message||system.error,r.success?1:3);if(r.success)loadLob('addons/chat_store/system/config.php');else b.prop('disabled',false);},'json').fail(function(){callSaved(system.error,3);b.prop('disabled',false);});});
})(window.jQuery);
</script>
