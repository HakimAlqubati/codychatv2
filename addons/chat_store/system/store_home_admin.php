<?php
$load_addons='chat_store';require_once('../../../system/config_addons.php');
require_once __DIR__.'/integrated_lib.php';csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
if(!csStoreIsAdmin()){die('No permission');}
$storeTitle=csStoreGetMeta('store_title','متجر الخدمات');
$storeEnabled=csStoreGetMeta('store_enabled','1')==='1';
$sidebarAnchor=csStoreGetMeta('sidebar_anchor','id:news_menu');
$sidebarPosition=csStoreGetMeta('sidebar_position','before');
?>
<div class="page_element pad10">
  <div class="bold" style="font-size:16px"><i class="fa fa-th-large"></i> إعداد الصفحة الرئيسية للمتجر</div>
  <p class="sub_text">هذه الإعدادات تخص صفحة المتجر الرئيسية وبطاقة ظهوره في قائمة الشات فقط. لا تغيّر تصميم صفحات الأقسام الداخلية أو ترتيب منتجاتها.</p>
  <form id="csStoreHomeSettings" class="tmargin10">
    <div class="setting_element">
      <label class="label" for="csStoreTitle">اسم المتجر الرئيسي</label>
      <input class="full_input" id="csStoreTitle" name="store_title" maxlength="60" value="<?php echo csStoreH($storeTitle); ?>" required>
      <small class="sub_text">يظهر هذا الاسم في عنوان المتجر وعنصر القائمة الجانبية.</small>
    </div>
    <div class="setting_element">
      <label class="label" for="csStoreEnabled">حالة المتجر الرئيسي</label>
      <select class="full_input" id="csStoreEnabled" name="store_enabled">
        <option value="1" <?php echo $storeEnabled?'selected':''; ?>>المتجر متاح للأعضاء</option>
        <option value="0" <?php echo !$storeEnabled?'selected':''; ?>>إيقاف المتجر مؤقتاً</option>
      </select>
      <small class="sub_text">عند الإيقاف تبقى لوحة الإدارة والمشتريات والبيانات كما هي، ويرى العضو رسالة قصيرة تفيد بعدم توفر الخدمات حالياً.</small>
    </div>
    <div class="setting_element">
      <label class="label" for="csStoreMenuAnchor">مكان المتجر بالنسبة إلى عناصر القائمة الجانبية</label>
      <select class="full_input" id="csStoreMenuAnchor" name="menu_anchor">
        <option value="top" <?php echo $sidebarAnchor==='top'?'selected':''; ?>>أعلى القائمة الجانبية</option>
      </select>
      <small class="sub_text">تُقرأ عناصر القائمة الحقيقية من الشات عند فتح هذه الصفحة، بما فيها عناصر الإضافات التي تظهر في القائمة.</small>
    </div>
    <div class="setting_element">
      <label class="label" for="csStoreMenuPosition">موضع المتجر</label>
      <select class="full_input" id="csStoreMenuPosition" name="menu_position">
        <option value="before" <?php echo $sidebarPosition==='before'?'selected':''; ?>>قبل العنصر المحدد (فوقه)</option>
        <option value="after" <?php echo $sidebarPosition==='after'?'selected':''; ?>>بعد العنصر المحدد (تحته)</option>
      </select>
    </div>
    <button type="submit" class="reg_button theme_btn"><i class="fa fa-floppy-o"></i> حفظ إعدادات واجهة المتجر</button>
    <button type="button" class="reg_button default_btn" id="csStoreRefreshMenu"><i class="fa fa-refresh"></i> تحديث قائمة العناصر</button>
  </form>
  <div class="page_element tmargin15">
    <div class="bold">تحكم بطاقات الصفحة الرئيسية</div>
    <p class="sub_text">افتح «إدارة خدمات المتجر» لتغيير ترتيب بطاقة كل قسم أو تثبيتها أعلى الصفحة، واختيار أيقونتها وخلفيتها البرمجية. هذه الإعدادات منفصلة عن ترتيب الأقسام والمنتجات الداخلي.</p>
    <button type="button" class="reg_button theme_btn" onclick="loadLob('addons/chat_store/system/integrated_admin.php');"><i class="fa fa-th-large"></i> ترتيب وتخصيص بطاقات الأقسام</button>
  </div>
</div>
<script data-cfasync="false">
(function($){
  if(!$) return;
  var savedAnchor=<?php echo json_encode($sidebarAnchor,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;
  function collectSidebarItems(){
    var $root=$('#left_main_content');
    var selector='.lmenu_item';
    var $storeItem=$root.children(selector).filter(function(){return (this.getAttribute('onclick')||'').indexOf('showChatStore')!==-1;}).first();
    if(!$storeItem.length){var $compactRoot=$('#left_menu_content'),$compactStore=$compactRoot.children('.left_menu_item').filter(function(){return (this.getAttribute('onclick')||'').indexOf('showChatStore')!==-1;}).first();if($compactStore.length){$root=$compactRoot;selector='.left_menu_item';}}
    if(!$root.length||!$root.children(selector).length){$root=$('#left_menu_content');selector='.left_menu_item';}
    var $select=$('#csStoreMenuAnchor');
    var previous=$select.val()||savedAnchor;
    $select.empty().append($('<option>').val('top').text('أعلى القائمة الجانبية'));
    $root.children(selector).each(function(){
      var el=this,$el=$(el);if($el.attr('data-cs-store-menu')==='1')return;
      var id=$el.attr('id')||'';
      var title=$el.attr('title')||'';
      var label=$.trim($el.find('.fmenu_text').first().text()||title||$el.text()||'عنصر قائمة');
      var value=id?'id:'+id:(title?'title:'+title:'text:'+label);
      if(value.length>250)return;
      if($select.find('option').filter(function(){return this.value===value;}).length)return;
      $select.append($('<option>').val(value).text(label));
    });
    if($select.find('option').filter(function(){return this.value===previous;}).length){$select.val(previous);}
    else {
      var $news=$select.find('option').filter(function(){return /الأخبار|news/i.test($(this).text());}).first();
      $select.val($news.length?$news.val():'top');
    }
  }
  collectSidebarItems();
  $('#csStoreRefreshMenu').on('click',collectSidebarItems);
  $('#csStoreHomeSettings').on('submit',function(e){
    e.preventDefault();
    var fd=new FormData(this);fd.append('action','admin_store_ui_save');fd.append('token',utk);
    $.ajax({url:'addons/chat_store/system/integrated_action.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',success:function(r){callSaved(r.message||system.error,r.success?1:3);},error:function(){callSaved(system.error,3);}});
  });
})(window.jQuery);
</script>
