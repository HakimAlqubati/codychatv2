<?php
$load_addons = 'emoji_manager';
require('../../../system/config_addons.php');
if(!canManageAddons()){ die(); }
require_once __DIR__ . '/runtime.php';
$cats = emojiManagerReadJson('categories', array());
$folders = emojiManagerOrderedFolders();
$rootCount = 0;
foreach(glob(BOOM_PATH . '/emoticon/*') ?: array() as $f){
 if(is_file($f) && in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), array('png','gif','webp','svg'), true)){ $rootCount++; }
}
?>
<div class="page_full"><div class="page_element">
 <div class="config_section">
  <h3>إدارة الإيموجيات دون تعديل ملفات الشات</h3>
  <p class="sub_text">تعمل هذه الإضافة على ملفات الصور وبياناتها فقط داخل مجلدات emoticon وemoticon_icon، وداخل مجلد الإضافة. لا توجد هنا أوامر لاستبدال أو استعادة ملفات PHP أو CSS أو JavaScript الأساسية للشات. تم اكتشاف الأقسام الأصلية تلقائياً لتستطيع الرفع إليها.</p>
 </div>
 <div class="config_section">
  <h3>إدارة الرموز التعبيرية</h3>
  <p class="sub_text">الرئيسية تدعم PNG وGIF وWebP. الأقسام الفرعية تدعم PNG وGIF وفق نافذة اختيار الإيموجي الحالية في الشات. يتم حفظ الصور كما هي دون إعادة ضغط أو تحويل، لذلك يبقى تحريك GIF وAPNG وWebP كما هو عند رفع APNG بصيغة PNG أو WebP في الرئيسية.</p>
  <div class="setting_element"><label class="label">القسم المستهدف</label>
   <select id="em_cat">
    <option value="">الرئيسية (<?php echo (int)$rootCount; ?>)</option>
    <?php foreach($folders as $slug){ $meta = emojiManagerCategoryMeta($slug); $label = isset($meta['label']) && $meta['label'] !== '' ? $meta['label'] : $slug; ?>
     <option value="<?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?>)</option>
    <?php } ?>
   </select>
  </div>
  <div class="setting_element"><label class="label">اسم الإيموجي عند الرفع (اختياري لملف واحد)</label><input id="em_label" type="text" maxlength="80" placeholder="مثال: ضحكة أو Love أو 100" /></div>
  <div class="setting_element"><label class="label">رفع صورة أو مجموعة صور</label><input id="em_files" type="file" accept=".png,.gif,.webp,image/png,image/gif,image/webp" multiple /><p class="sub_text">حد الرفع 50 ملفاً في العملية، و15 ميغابايت للملف الواحد. WebP يُرفع إلى الرئيسية فقط حتى يظهر في نافذة الاختيار الحالية. لا يسمح برفع SVG غير المنقّى حفاظاً على سلامة العرض.</p></div>
  <button class="reg_button theme_btn" type="button" onclick="emojiUploadFiles()">رفع الملفات إلى القسم المحدد</button>
 </div>
 <div class="config_section">
  <h3>إنشاء قسم جديد</h3>
  <div class="setting_element"><label class="label">اسم القسم بالعربية أو الإنجليزية</label><input id="em_new_label" type="text" maxlength="60" placeholder="مثال: تعبيرات مضحكة" /></div>
  <div class="setting_element"><label class="label">رتبة الاستخدام الأدنى (0 للجميع)</label><select id="em_new_rank"><?php echo listRank(0); ?></select></div>
  <div class="setting_element"><label class="label">ترتيب القسم داخل مدير الإيموجي</label><input id="em_new_sort" class="full_input" type="number" min="0" max="1000000" value="100"></div>
  <div class="setting_element"><label class="label">أيقونة القسم PNG (اختياري)</label><input id="em_new_icon" type="file" accept=".png,image/png" /></div>
  <button class="reg_button theme_btn" type="button" onclick="emojiCreateCategory()">إنشاء القسم</button>
  <p class="sub_text">يظهر القسم الجديد في تبويبات الشات التي يدعمها الربط الحالي؛ لا يتم تعديل أي ملف أساسي لإنشائه.</p>
 </div>
 <div class="config_section">
  <h3>الأقسام الموجودة في الشات</h3><div id="em_categories">جارٍ تحميل الأقسام...</div>
  <p class="sub_text">يمكن تعديل اسم القسم ورتبة الاستخدام وأيقونته. حمايةً لملفات الشات، لا تسمح الإضافة بحذف الأقسام الأصلية التي جاءت مع CodyChat أو الملفات القديمة التي لم تُرفع من خلالها.</p>
 </div>
 <div class="config_section">
  <h3>إدارة ملفات الإيموجي</h3>
  <div class="setting_element"><label class="label">تصفية حسب القسم</label>
   <select id="em_list_cat" onchange="emojiLoadItems()"><option value="*">كل الأقسام</option><option value="">الرئيسية</option>
    <?php foreach($folders as $slug){ $meta = emojiManagerCategoryMeta($slug); $label = isset($meta['label']) && $meta['label'] !== '' ? $meta['label'] : $slug; ?>
     <option value="<?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
    <?php } ?>
   </select>
  </div>
  <div class="setting_element"><button class="default_btn" type="button" onclick="emojiLoadItems()">تحديث القائمة</button> <button class="delete_btn" type="button" onclick="emojiDeleteSelected()">حذف الملفات المرفوعة من الإضافة</button> <button class="default_btn" type="button" onclick="emojiSelectAll()">تحديد الكل</button></div>
  <div id="em_items" class="emoji-manager-grid">جارٍ تحميل الرموز...</div>
 </div>
 <div id="em_status" class="sub_text"></div>
</div></div>
<style>
.emoji-manager-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;margin-top:12px}.em-manager-card{border:1px solid #8885;border-radius:8px;padding:8px;min-width:0}.em-manager-card img{height:48px;max-width:100%;object-fit:contain;display:block;margin:auto}.em-manager-card input{margin:6px 0}.em-manager-card .em-label{width:100%;box-sizing:border-box;margin:5px 0}.em-manager-actions{display:flex;gap:5px;flex-wrap:wrap}.em-manager-actions button{font-size:12px;padding:5px}.em-cat-row{display:flex;gap:8px;align-items:center;padding:8px;border-bottom:1px solid #8884;flex-wrap:wrap}.em-cat-row img{width:32px;height:32px;object-fit:contain}.em-manager-note{font-size:11px;opacity:.75}
</style>
<script>
(function(){
 const endpoint='addons/emoji_manager/system/action.php';
 const esc=function(v){return $('<div>').text(String(v == null ? '' : v)).html()};
 function status(t){$('#em_status').text(t)}
 function post(data,done){data.token=utk;$.post(endpoint,data,function(r){if(typeof r==='string'){try{r=JSON.parse(r)}catch(e){status(r);return}}if(r&&r.message)status(r.message);if(done)done(r)},'json').fail(function(){status('تعذر الاتصال بالخادم')})}
 window.emojiLoadItems=function(){post({list_items:1,folder:$('#em_list_cat').val()},function(r){if(!r||!r.items)return;let h='';r.items.forEach(function(x){h+='<div class="em-manager-card"><label><input class="em-pick" type="checkbox" value="'+esc(x.key)+'" '+(x.managed?'':'disabled title="ملف أصلي؛ الحذف محمي"')+'> تحديد</label><img src="'+esc(x.url)+'?v='+Date.now()+'" alt=""><input class="em-label" maxlength="80" value="'+esc(x.label)+'" data-key="'+esc(x.key)+'"><div class="em-manager-actions"><button type="button" onclick="emojiRename(this)">حفظ الاسم</button></div><small>'+esc(x.file)+'</small><div class="em-manager-note">'+(x.managed?'مرفوع من الإضافة':'ملف أصلي/قديم — الحذف محمي')+'</div></div>'});$('#em_items').html(h||'لا توجد رموز في هذا القسم')})};
 window.emojiRename=function(btn){let i=$(btn).closest('.em-manager-card').find('.em-label');post({rename_item:1,key:i.data('key'),label:i.val()},function(){emojiLoadItems()})};
 window.emojiSelectAll=function(){let a=$('.em-pick:not(:disabled)');let all=a.length===a.filter(':checked').length;a.prop('checked',!all)};
 window.emojiDeleteSelected=function(){let keys=$('.em-pick:checked:not(:disabled)').map(function(){return this.value}).get();if(!keys.length)return status('لا توجد ملفات مرفوعة من الإضافة للحذف');if(!confirm('تأكيد حذف '+keys.length+' ملفاً رفعته هذه الإضافة؟ لن يتم حذف الملفات الأصلية.'))return;post({delete_items:1,keys:JSON.stringify(keys)},function(){emojiLoadItems()})};
 window.emojiUploadFiles=function(){let files=$('#em_files')[0].files;if(!files.length)return status('اختر ملفات أولاً');let fd=new FormData();fd.append('upload_items',1);fd.append('token',utk);fd.append('folder',$('#em_cat').val());fd.append('label',$('#em_label').val());for(let i=0;i<files.length;i++)fd.append('emoji_files[]',files[i]);$.ajax({url:endpoint,method:'POST',data:fd,processData:false,contentType:false,dataType:'json'}).done(function(r){status(r.message||'اكتمل الرفع');$('#em_files').val('');emojiLoadItems()}).fail(function(){status('فشل الرفع؛ تحقق من حدود الرفع في PHP')})};
 window.emojiCreateCategory=function(){let fd=new FormData();fd.append('create_category',1);fd.append('token',utk);fd.append('label',$('#em_new_label').val());fd.append('rank',$('#em_new_rank').val());fd.append('sort_order',$('#em_new_sort').val());let f=$('#em_new_icon')[0].files[0];if(f)fd.append('icon',f);$.ajax({url:endpoint,method:'POST',data:fd,processData:false,contentType:false,dataType:'json'}).done(function(r){status(r.message||'تم');if(r.ok)location.reload()}).fail(function(){status('تعذر إنشاء القسم')})};
 function loadCats(){post({list_categories:1},function(r){if(!r||!r.categories)return;let h='';r.categories.forEach(function(c){let buttons='';if(c.slug!==''){buttons+='<button type="button" onclick="emojiEditCategory(\''+esc(c.slug)+'\',\''+esc(c.label).replace(/\\/g,'\\\\').replace(/'/g,"\\'")+'\','+Number(c.rank)+','+Number(c.sort_order)+')">تعديل البيانات</button><button type="button" onclick="emojiChangeIcon(\''+esc(c.slug)+'\')">تغيير الأيقونة</button>';if(c.can_delete){buttons+='<button class="delete_btn" type="button" onclick="emojiDeleteCategory(\''+esc(c.slug)+'\')">حذف القسم المنشأ من الإضافة</button>'}}h+='<div class="em-cat-row"><img src="'+esc(c.icon)+'?v='+Date.now()+'" alt=""><span style="flex:1">'+esc(c.label)+' ('+Number(c.count)+')</span><span class="em-manager-actions">'+buttons+'</span></div>'});$('#em_categories').html(h||'لا توجد أقسام')})}
 window.emojiEditCategory=function(slug,label,rank,sort){let n=prompt('اسم القسم',label);if(n===null)return;let r=prompt('أقل رتبة مسموحة (0 للجميع)',rank);if(r===null)return;let o=prompt('ترتيب القسم داخل مدير الإيموجي',sort);if(o===null)return;post({edit_category:1,slug:slug,label:n,rank:r,sort_order:o},function(){loadCats()})};
 window.emojiChangeIcon=function(slug){let f=document.createElement('input');f.type='file';f.accept='.png,image/png';f.onchange=function(){if(!f.files.length)return;let fd=new FormData();fd.append('change_icon',1);fd.append('token',utk);fd.append('slug',slug);fd.append('icon',f.files[0]);$.ajax({url:endpoint,method:'POST',data:fd,processData:false,contentType:false,dataType:'json'}).done(function(r){status(r.message||'تم');loadCats()}).fail(function(){status('فشل تحديث الأيقونة')})};f.click()};
 window.emojiDeleteCategory=function(slug){if(!confirm('سيتم حذف القسم الذي أنشأته الإضافة فقط، بشرط ألا يحتوي على ملفات أصلية. هل تريد المتابعة؟'))return;post({delete_category:1,slug:slug},function(r){if(r&&r.ok)location.reload()})};
 $(function(){loadCats();emojiLoadItems()});
})();
</script>
