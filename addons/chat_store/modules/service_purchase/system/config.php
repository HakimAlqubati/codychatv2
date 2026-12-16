<?php
$load_addons='chat_store';
require_once dirname(__DIR__,5).'/system/config_addons.php';
require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/service_purchase/system/functions.php';
csStoreEnsureSchema();
if(!canManageAddons()) die();
require_once __DIR__.'/functions.php';
if(!spEnsureSchema()) die('تعذر تجهيز جداول خدمة الشراء.');
$s=spSettings();
$plans=spAllPlans(false);
$cats=spCategories();
$superRanks=spRankChoices(false);
$roomRanks=spRankChoices(true);
$superOptions=''; foreach($superRanks as $v=>$label){ $superOptions.='<option value="'.(int)$v.'">'.htmlspecialchars($label.' ('.$v.')',ENT_QUOTES,'UTF-8').'</option>'; }
$roomOptions=''; foreach($roomRanks as $v=>$label){ $roomOptions.='<option value="'.(int)$v.'">'.htmlspecialchars($label.' ('.$v.')',ENT_QUOTES,'UTF-8').'</option>'; }
?>
<?php echo elementTitle('إدارة خدمة الشراء','loadL(\'admin/setting_addons.php\');'); ?>
<div class="tpad5 bpad10" style="padding:8px 12px"><button type="button" class="reg_button default_btn" onclick="loadLob('addons/chat_store/system/integrated_admin.php?category=service_purchase');"><i class="fa fa-arrow-right"></i> العودة إلى لوحة إدارة المتجر</button></div>

<style>
.sp-admin{padding:12px;direction:rtl}.sp-admin-card{border:1px solid rgba(128,90,190,.22);border-radius:13px;margin:0 0 14px;overflow:hidden;background:var(--chatbox2,rgba(128,90,190,.035))}.sp-admin-head{padding:12px 14px;background:linear-gradient(110deg,#5830a4,#7440bd);color:#fff;font-weight:800}.sp-admin-body{padding:13px}.sp-admin-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px}.sp-admin-field{min-width:0}.sp-admin-field input,.sp-admin-field select,.sp-admin-field textarea{width:100%;max-width:100%;box-sizing:border-box}.sp-admin-field textarea{min-height:92px;resize:vertical}.sp-admin-inline{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.sp-admin-hint{font-size:11px;opacity:.72;line-height:1.8;margin-top:5px}.sp-admin-row{display:flex;align-items:center;gap:10px;padding:10px;border-bottom:1px dashed rgba(128,128,128,.25)}.sp-admin-row:last-child{border-bottom:0}.sp-admin-row img{width:35px;height:35px;object-fit:contain}.sp-admin-row-info{flex:1;min-width:0}.sp-admin-actions{display:flex;gap:6px;flex-wrap:wrap}.sp-category-fields{display:none}.sp-category-fields.active{display:block}.sp-admin-switch{display:flex;align-items:center;gap:8px}.sp-admin-switch input{width:auto}
</style>
<div class="page_full sp-admin">
  <section class="sp-admin-card">
    <div class="sp-admin-head">الإعدادات العامة وخدمة واتساب</div>
    <div class="sp-admin-body">
      <div class="sp-admin-grid">
        <div class="sp-admin-field"><p class="label">تفعيل ظهور خدمة الشراء</p><select id="sp_enabled"><option value="1" <?php echo ((int)$s['enabled']===1?'selected':''); ?>>مفعلة</option><option value="0" <?php echo ((int)$s['enabled']===0?'selected':''); ?>>متوقفة</option></select></div>
        <div class="sp-admin-field"><p class="label">رقم واتساب مع رمز الدولة</p><input id="sp_whatsapp_number" class="full_input" type="tel" maxlength="32" value="<?php echo htmlspecialchars($s['whatsapp_number'],ENT_QUOTES,'UTF-8'); ?>" placeholder="+9677XXXXXXXX"><p class="sp-admin-hint">هذا الرقم يُحفظ هنا في الإدارة ولا يظهر كنص أو رقم أسفل صفحة الأعضاء.</p></div>
        <div class="sp-admin-field"><p class="label">اسم العملة</p><input id="sp_currency_label" class="full_input" maxlength="30" value="<?php echo htmlspecialchars($s['currency_label'],ENT_QUOTES,'UTF-8'); ?>" placeholder="ريال سعودي"></div>
        <div class="sp-admin-field"><p class="label">اسم صفحة الإضافة</p><input id="sp_page_title" class="full_input" maxlength="120" value="<?php echo htmlspecialchars($s['page_title'],ENT_QUOTES,'UTF-8'); ?>"></div>
        <div class="sp-admin-field"><p class="label">كلمة زر التواصل</p><input id="sp_button_label" class="full_input" maxlength="80" value="<?php echo htmlspecialchars($s['button_label'],ENT_QUOTES,'UTF-8'); ?>" placeholder="تواصل للشراء"></div>
        <div class="sp-admin-field"><p class="label">عنوان بطاقة واتساب أسفل الصفحة</p><input id="sp_footer_title" class="full_input" maxlength="120" value="<?php echo htmlspecialchars($s['footer_title'],ENT_QUOTES,'UTF-8'); ?>"></div>
      </div>
      <div class="sp-admin-field tmargin10"><p class="label">النص أسفل بطاقة واتساب</p><textarea id="sp_footer_note" class="full_input" maxlength="500"><?php echo htmlspecialchars($s['footer_note'],ENT_QUOTES,'UTF-8'); ?></textarea></div>
      <div class="sp-admin-field tmargin10"><p class="label">قالب رسالة واتساب</p><textarea id="sp_message_template" class="full_input" maxlength="2000"><?php echo htmlspecialchars($s['message_template'],ENT_QUOTES,'UTF-8'); ?></textarea><p class="sp-admin-hint">المتغيرات المتاحة: {plan} اسم الباقة، {category} القسم، {price} السعر، {currency} العملة، {details} الكمية أو بيانات الرتبة، {member} اسم العضو، {id} رقم العضوية.</p></div>
      <button type="button" class="reg_button theme_btn tmargin10" onclick="spSaveSettings()"><i class="fa fa-save"></i> حفظ الإعدادات العامة</button>
    </div>
  </section>

  <section class="sp-admin-card">
    <div class="sp-admin-head">إضافة أو تعديل باقة</div>
    <div class="sp-admin-body">
      <input type="hidden" id="sp_plan_id" value="0">
      <div class="sp-admin-grid">
        <div class="sp-admin-field"><p class="label">القسم</p><select id="sp_category" onchange="spCategoryChange()">
          <?php foreach($cats as $k=>$v){ ?><option value="<?php echo $k; ?>"><?php echo htmlspecialchars($v,ENT_QUOTES,'UTF-8'); ?></option><?php } ?>
        </select></div>
        <div class="sp-admin-field"><p class="label">اسم الباقة</p><input id="sp_title" class="full_input" maxlength="120" placeholder="مثال: رتبة مشرف عام"></div>
        <div class="sp-admin-field"><p class="label">سعر الباقة</p><input id="sp_price" class="full_input" type="number" min="0" max="999999999999" step="0.01" placeholder="950"></div>
        <div class="sp-admin-field" id="sp_quantity_field"><p class="label">الكمية</p><input id="sp_quantity" class="full_input" type="number" min="1" max="2147483647" step="1" placeholder="مثال: 100000"></div>
        <div class="sp-admin-field"><p class="label">أقل رتبة تستطيع رؤية الباقة</p><select id="sp_min_rank"><?php echo listRankMember(1); ?></select></div>
        <div class="sp-admin-field"><p class="label">ترتيب الباقة داخل القسم (الأقل أولاً)</p><input id="sp_sort_order" class="full_input" type="number" value="0"></div>
      </div>
      <div class="sp-admin-field tmargin10"><p class="label">وصف مختصر اختياري</p><textarea id="sp_description" class="full_input" maxlength="500" placeholder="تفاصيل توضيحية تظهر أسفل اسم الباقة"></textarea></div>
      <div id="sp_super_fields" class="sp-category-fields">
        <div class="sp-admin-grid">
          <div class="sp-admin-field"><p class="label">قوة الرتبة الإشرافية الموجودة في الشات</p><select id="sp_rank_value"><?php echo $superOptions; ?></select><p class="sp-admin-hint">اختر أي رتبة إشرافية موجودة في نظام الشات، بما فيها الرتب المخصصة الواقعة تحت المشرف وفوقه. أنشئ الرتبة أولاً من إدارة الرتب والصلاحيات. ترتيب الرتب في صفحة الأعضاء يعتمد على قوة الرتبة؛ الرقم الأكبر يظهر قبل الرقم الأقل.</p></div>
          <div class="sp-admin-field"><p class="label">رتبة الارتكاز لتحديد موضعها</p><select id="sp_anchor_rank"><?php echo $superOptions; ?></select></div>
          <div class="sp-admin-field"><p class="label">موضع عرض الباقة</p><select id="sp_placement"><option value="above">فوق الرتبة المحددة</option><option value="below">تحت الرتبة المحددة</option></select></div>
        </div>
      </div>
      <div id="sp_room_fields" class="sp-category-fields">
        <div class="sp-admin-grid">
          <div class="sp-admin-field"><p class="label">قوة رتبة الغرفة</p><select id="sp_room_rank_value"><?php echo $roomOptions; ?></select></div>
          <div class="sp-admin-field"><p class="label">رتبة الغرفة التي ترتبط بها</p><select id="sp_room_anchor_rank"><?php echo $roomOptions; ?></select></div>
          <div class="sp-admin-field"><p class="label">موضع عرض باقة رتبة الغرفة</p><select id="sp_room_placement"><option value="above">فوق الرتبة المحددة</option><option value="below">تحت الرتبة المحددة</option></select></div>
        </div>
        <p class="sp-admin-hint">يدعم النظام رتب مشرف غرفة ومدير غرفة ومالك غرفة. القوة الأعلى يجب أن تكون فوق رتبة الارتكاز، والقوة الأقل تحتها. هذه باقات طلب شراء وتواصل، ولا تمنح الرتبة تلقائياً.</p>
      </div>
      <div class="sp-admin-inline tmargin10">
        <label class="sp-admin-switch"><input id="sp_enabled_plan" type="checkbox" checked> الباقة مفعلة</label>
      </div>
      <div class="sp-admin-inline tmargin10">
        <button type="button" class="reg_button theme_btn" onclick="spSavePlan()"><i class="fa fa-save"></i> حفظ الباقة</button>
        <button type="button" class="reg_button default_btn" onclick="spResetPlan()">باقة جديدة</button>
      </div>
    </div>
  </section>

  <section class="sp-admin-card">
    <div class="sp-admin-head">الباقات الحالية (<?php echo count($plans); ?>)</div>
    <div class="sp-admin-body" id="sp_admin_plans">
      <?php if(empty($plans)){ ?><div class="centered_element sub_text pad_box">لم تُضف أي باقة بعد.</div><?php } else { foreach($plans as $p){ $pjson=json_encode($p,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>
        <div class="sp-admin-row" id="sp_plan_row_<?php echo (int)$p['plan_id']; ?>">
          <img src="<?php echo htmlspecialchars(spPlanIcon($p),ENT_QUOTES,'UTF-8'); ?>" alt="">
          <div class="sp-admin-row-info"><b><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?></b><div class="text_small sub_text"><?php echo htmlspecialchars($cats[$p['category']]??$p['category'],ENT_QUOTES,'UTF-8'); ?> · <?php echo spMoneyText($p['price']).' '.htmlspecialchars($s['currency_label'],ENT_QUOTES,'UTF-8'); ?> · <?php echo ((int)$p['enabled']===1?'مفعلة':'متوقفة'); ?></div><div class="text_xsmall sub_text"><?php echo htmlspecialchars(spPlanDetails($p),ENT_QUOTES,'UTF-8'); ?></div></div>
          <div class="sp-admin-actions"><button type="button" class="reg_button default_btn" data-plan="<?php echo htmlspecialchars($pjson,ENT_QUOTES,'UTF-8'); ?>" onclick="spEditPlan(this)">تعديل</button><button type="button" class="reg_button delete_btn" onclick="spDeletePlan(<?php echo (int)$p['plan_id']; ?>)">حذف</button></div>
        </div>
      <?php }} ?>
    </div>
  </section>
</div>
<script data-cfasync="false">
function spAdminPost(data,done){data.token=utk;$.ajax({url:'addons/chat_store/modules/service_purchase/system/action.php',type:'POST',data:data,dataType:'json',success:function(r){if(r&&r.code===1){callSuccess(r.message||'تم الحفظ');if(done)done(r);}else{callError((r&&r.message)||system.error);}},error:function(){callError(system.error);}});}
function spSaveSettings(){spAdminPost({action:'save_settings',enabled:$('#sp_enabled').val(),whatsapp_number:$('#sp_whatsapp_number').val(),currency_label:$('#sp_currency_label').val(),page_title:$('#sp_page_title').val(),button_label:$('#sp_button_label').val(),footer_title:$('#sp_footer_title').val(),footer_note:$('#sp_footer_note').val(),message_template:$('#sp_message_template').val()},function(){loadLob('addons/chat_store/modules/service_purchase/system/config.php');});}
function spCategoryChange(){var c=$('#sp_category').val();$('#sp_super_fields,#sp_room_fields').removeClass('active');if(c==='supervisory'){$('#sp_super_fields').addClass('active');$('#sp_quantity_field').hide();}else if(c==='room_rank'){$('#sp_room_fields').addClass('active');$('#sp_quantity_field').hide();}else{$('#sp_quantity_field').show();}}
function spResetPlan(){ $('#sp_plan_id').val(0);$('#sp_category').val('supervisory');$('#sp_title,#sp_description').val('');$('#sp_quantity').val('');$('#sp_price').val('');$('#sp_min_rank').val('1');$('#sp_sort_order').val(0);$('#sp_rank_value').prop('selectedIndex',0);$('#sp_anchor_rank').prop('selectedIndex',0);$('#sp_room_rank_value').prop('selectedIndex',0);$('#sp_room_anchor_rank').prop('selectedIndex',0);$('#sp_placement,#sp_room_placement').val('above');$('#sp_enabled_plan').prop('checked',true);spCategoryChange();}
function spEditPlan(button){var p;try{p=JSON.parse(button.getAttribute('data-plan'));}catch(e){callError(system.error);return;}$('#sp_plan_id').val(p.plan_id);$('#sp_category').val(p.category);$('#sp_title').val(p.title);$('#sp_description').val(p.description||'');$('#sp_quantity').val(p.quantity);$('#sp_price').val(p.price);$('#sp_min_rank').val(p.min_rank);$('#sp_sort_order').val(p.sort_order);$('#sp_enabled_plan').prop('checked',Number(p.enabled)===1);if(p.category==='supervisory'){$('#sp_rank_value').val(p.rank_value);$('#sp_anchor_rank').val(p.anchor_rank);$('#sp_placement').val(p.placement);}if(p.category==='room_rank'){$('#sp_room_rank_value').val(p.rank_value);$('#sp_room_anchor_rank').val(p.anchor_rank);$('#sp_room_placement').val(p.placement);}spCategoryChange();document.getElementById('sp_category').scrollIntoView({behavior:'smooth',block:'center'});}
function spSavePlan(){var c=$('#sp_category').val(),rank=0,anchor=0,placement='after';if(c==='supervisory'){rank=$('#sp_rank_value').val();anchor=$('#sp_anchor_rank').val();placement=$('#sp_placement').val();}else if(c==='room_rank'){rank=$('#sp_room_rank_value').val();anchor=$('#sp_room_anchor_rank').val();placement=$('#sp_room_placement').val();}spAdminPost({action:'save_plan',plan_id:$('#sp_plan_id').val(),category:c,title:$('#sp_title').val(),description:$('#sp_description').val(),quantity:$('#sp_quantity').val(),price:$('#sp_price').val(),rank_value:rank,anchor_rank:anchor,placement:placement,min_rank:$('#sp_min_rank').val(),sort_order:$('#sp_sort_order').val(),enabled:$('#sp_enabled_plan').is(':checked')?1:0},function(){loadLob('addons/chat_store/modules/service_purchase/system/config.php');});}
function spDeletePlan(id){if(!confirm('هل تريد حذف هذه الباقة؟'))return;spAdminPost({action:'delete_plan',plan_id:id},function(){loadLob('addons/chat_store/modules/service_purchase/system/config.php');});}
spCategoryChange();
</script>
