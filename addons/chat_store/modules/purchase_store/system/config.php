<?php
$load_addons='chat_store';
require_once dirname(__DIR__,5).'/system/config_addons.php';
require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/purchase_store/system/addons_function.php';
csStoreEnsureSchema();
if(!canManageAddons()) die();
if(!ps2EnsureSchema()){ die('تعذر تجهيز قاعدة بيانات المتجر.'); }
$s=ps2Settings();
$products=ps2AllAdminProducts();
$categories=ps2Categories($s);
$groups=ps2CategoryGroups();
$globalRanks=ps2RankChoices('global');
$roomRanks=ps2RankChoices('room');
$vipRanks=ps2RankChoices('vip');
$minRanks=ps2MinRankChoices();
$rooms=array();
$roomQuery=$mysqli->query('SELECT room_id,room_name FROM boom_rooms ORDER BY room_name ASC');
if($roomQuery){ while($r=$roomQuery->fetch_assoc()){ $rooms[]=$r; } }
$orders=array();
$orderQuery=$mysqli->query("SELECT o.*,b.user_name AS buyer_name,r.user_name AS recipient_name FROM boom_ps2_store_orders o LEFT JOIN boom_users b ON b.user_id=o.buyer_id LEFT JOIN boom_users r ON r.user_id=o.recipient_id ORDER BY o.order_id DESC LIMIT 60");
if($orderQuery){ while($r=$orderQuery->fetch_assoc()){ $orders[]=$r; } }
?>
<?php echo elementTitle('إدارة خدمة الشراء','loadL(\'admin/setting_addons.php\');'); ?>
<div class="tpad5 bpad10" style="padding:8px 12px"><button type="button" class="reg_button default_btn" onclick="loadLob('addons/chat_store/system/integrated_admin.php?category=purchase_store');"><i class="fa fa-arrow-right"></i> العودة إلى لوحة إدارة المتجر</button></div>

<style>
.ps2-admin{padding:12px;direction:rtl;color:var(--text-color)}.ps2-admin-card{margin:0 0 14px;border:1px solid rgba(130,90,185,.22);border-radius:14px;overflow:hidden;background:var(--chatbox2,rgba(130,90,185,.035))}.ps2-admin-head{padding:12px 14px;background:linear-gradient(110deg,#5830a4,#8247c9);color:#fff;font-weight:800}.ps2-admin-body{padding:13px}.ps2-admin-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px}.ps2-admin-field{min-width:0}.ps2-admin-field input,.ps2-admin-field select,.ps2-admin-field textarea{width:100%;max-width:100%;box-sizing:border-box}.ps2-admin-field textarea{min-height:75px;resize:vertical}.ps2-admin-hint{font-size:11px;opacity:.7;line-height:1.8;margin-top:5px}.ps2-admin-inline{display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-top:10px}.ps2-admin-inline label{display:flex;gap:6px;align-items:center}.ps2-admin-inline input[type=checkbox]{width:auto}.ps2-admin-products{display:grid;gap:8px}.ps2-admin-product{display:flex;align-items:center;gap:10px;padding:10px;border:1px solid rgba(130,100,160,.15);border-radius:10px;background:rgba(130,100,160,.035)}.ps2-admin-product img{width:38px;height:38px;object-fit:contain;flex:0 0 38px}.ps2-admin-product-info{flex:1;min-width:0}.ps2-admin-product-actions{display:flex;gap:5px;flex-wrap:wrap}.ps2-admin-product-actions button{padding:7px 10px}.ps2-admin-order{padding:11px 0;border-bottom:1px solid rgba(130,100,160,.16)}.ps2-admin-order:last-child{border-bottom:0}.ps2-admin-order-top{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}.ps2-admin-pill{font-size:11px;border-radius:20px;padding:4px 8px;background:rgba(130,100,160,.12)}.ps2-admin-pill.pending{background:rgba(235,174,55,.16);color:#b77b08}.ps2-admin-pill.paid,.ps2-admin-pill.completed{background:rgba(50,170,100,.14);color:#238650}.ps2-admin-pill.rejected{background:rgba(220,70,70,.12);color:#cf4242}.ps2-admin-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:8px}.ps2-admin-preview{width:48px;height:48px;object-fit:contain;border:1px solid rgba(120,100,150,.2);border-radius:10px;padding:4px}.ps2-admin-section-hidden{display:none!important}.ps2-admin-warning{padding:10px;border-radius:9px;background:rgba(230,165,40,.1);font-size:12px;line-height:1.8;margin-top:8px}
</style>
<div class="page_full ps2-admin">
  <section class="ps2-admin-card">
    <div class="ps2-admin-head">إعدادات خدمة الشراء وطرق الدفع</div>
    <div class="ps2-admin-body">
      <div class="ps2-admin-grid">
        <div class="ps2-admin-field"><p class="label">حالة الخدمة</p><select id="ps2_enabled"><option value="1" <?php echo (int)$s['enabled']===1?'selected':''; ?>>مفعل</option><option value="0" <?php echo (int)$s['enabled']===0?'selected':''; ?>>متوقف</option></select></div>
        <div class="ps2-admin-field"><p class="label">اسم الخدمة الظاهر</p><input id="ps2_page_title" class="full_input" maxlength="100" value="<?php echo htmlspecialchars($s['page_title'],ENT_QUOTES,'UTF-8'); ?>"></div>
        <div class="ps2-admin-field"><p class="label">اسم قسم العضويات</p><input id="ps2_membership_label" class="full_input" maxlength="60" value="<?php echo htmlspecialchars($s['membership_label'],ENT_QUOTES,'UTF-8'); ?>"></div>
        <div class="ps2-admin-field"><p class="label">اسم قسم النقود</p><input id="ps2_gold_label" class="full_input" maxlength="60" value="<?php echo htmlspecialchars($s['gold_label'],ENT_QUOTES,'UTF-8'); ?>"></div>
        <div class="ps2-admin-field"><p class="label">اسم قسم الشعلات</p><input id="ps2_flames_label" class="full_input" maxlength="60" value="<?php echo htmlspecialchars($s['flames_label'],ENT_QUOTES,'UTF-8'); ?>"></div>
        <div class="ps2-admin-field"><p class="label">اسم قسم المستويات</p><input id="ps2_levels_label" class="full_input" maxlength="60" value="<?php echo htmlspecialchars($s['levels_label'],ENT_QUOTES,'UTF-8'); ?>"></div>
        <div class="ps2-admin-field"><p class="label">اسم قسم الإعجابات</p><input id="ps2_likes_label" class="full_input" maxlength="60" value="<?php echo htmlspecialchars($s['likes_label'],ENT_QUOTES,'UTF-8'); ?>"></div>
        <div class="ps2-admin-field"><p class="label">اسم العملة الخارجية</p><input id="ps2_currency_label" class="full_input" maxlength="30" value="<?php echo htmlspecialchars($s['currency_label'],ENT_QUOTES,'UTF-8'); ?>" placeholder="ر.س"></div>
        <div class="ps2-admin-field"><p class="label">سعر العملة مقابل الدولار</p><input id="ps2_usd_rate" class="full_input" type="number" min="0.0001" step="0.0001" value="<?php echo htmlspecialchars((string)$s['usd_rate'],ENT_QUOTES,'UTF-8'); ?>"><small class="ps2-admin-hint">عدد وحدات العملة المحلية مقابل دولار واحد. يظهر السعر التقريبي فقط عند اختيار ر.س.</small></div>
        <div class="ps2-admin-field"><p class="label">حد الإهداء اليومي (مستويات)</p><input id="ps2_daily_gift_level_limit" class="full_input" type="number" min="0" max="1000000" step="1" value="<?php echo (int)$s['daily_gift_level_limit']; ?>"><small class="ps2-admin-hint">القيمة الافتراضية 5 مستويات يومياً. ضع 0 لإلغاء الحد.</small></div>
        <div class="ps2-admin-field"><p class="label"><label><input type="checkbox" id="ps2_whatsapp_enabled" <?php echo !empty($s['whatsapp_enabled'])?'checked':''; ?>> تفعيل واتساب</label></p><input id="ps2_whatsapp_number" class="full_input" maxlength="32" value="<?php echo htmlspecialchars($s['whatsapp_number'],ENT_QUOTES,'UTF-8'); ?>" placeholder="9677XXXXXXXX"><small class="ps2-admin-hint">أدخل الرقم الدولي ثم فعّل المفتاح لإظهار الطريقة للمشتري.</small></div>
        <div class="ps2-admin-field"><p class="label"><label><input type="checkbox" id="ps2_paypal_enabled" <?php echo !empty($s['paypal_enabled'])?'checked':''; ?>> تفعيل PayPal</label></p><input id="ps2_paypal_url" class="full_input" maxlength="255" value="<?php echo htmlspecialchars($s['paypal_url'],ENT_QUOTES,'UTF-8'); ?>" placeholder="https://paypal.me/yourname/{amount}"><small class="ps2-admin-hint">يمكن استخدام {amount} للمبلغ و{order} لرقم الطلب.</small></div>
        <div class="ps2-admin-field"><p class="label"><label><input type="checkbox" id="ps2_usdt_enabled" <?php echo !empty($s['usdt_enabled'])?'checked':''; ?>> تفعيل USDT</label></p><input id="ps2_usdt_address" class="full_input" maxlength="255" value="<?php echo htmlspecialchars($s['usdt_address'],ENT_QUOTES,'UTF-8'); ?>" placeholder="عنوان المحفظة"><small class="ps2-admin-hint">أدخل عنوان المحفظة ثم فعّل الطريقة.</small></div>
        <div class="ps2-admin-field"><p class="label">شبكة USDT</p><input id="ps2_usdt_network" class="full_input" maxlength="40" value="<?php echo htmlspecialchars($s['usdt_network'],ENT_QUOTES,'UTF-8'); ?>" placeholder="TRC20"></div>
        <div class="ps2-admin-field"><p class="label"><label><input type="checkbox" id="ps2_bank_enabled" <?php echo !empty($s['bank_enabled'])?'checked':''; ?>> تفعيل التحويل البنكي</label></p><textarea id="ps2_bank_details" class="full_input" maxlength="600" placeholder="اسم البنك، اسم المستفيد، رقم الحساب أو IBAN"><?php echo htmlspecialchars($s['bank_details'],ENT_QUOTES,'UTF-8'); ?></textarea></div>
        <div class="ps2-admin-field"><p class="label"><label><input type="checkbox" id="ps2_custom_enabled" <?php echo !empty($s['custom_enabled'])?'checked':''; ?>> تفعيل طريقة مخصصة</label></p><input id="ps2_custom_name" class="full_input" maxlength="60" value="<?php echo htmlspecialchars($s['custom_name'],ENT_QUOTES,'UTF-8'); ?>" placeholder="اسم طريقة الدفع"><textarea id="ps2_custom_details" class="full_input" maxlength="600" placeholder="تعليمات الدفع أو بيانات التحويل"><?php echo htmlspecialchars($s['custom_details'],ENT_QUOTES,'UTF-8'); ?></textarea></div>
      </div>
      <div class="ps2-admin-field tmargin10"><p class="label">ملاحظة تظهر للمشتري أثناء إتمام الطلب</p><textarea id="ps2_payment_note" class="full_input" maxlength="600"><?php echo htmlspecialchars($s['payment_note'],ENT_QUOTES,'UTF-8'); ?></textarea></div>
      <div class="ps2-admin-inline">
        <label><input type="checkbox" id="ps2_flames_enabled" <?php echo !empty($s['flames_enabled'])?'checked':''; ?>> تفعيل قسم الشعلات</label>
        <label><input type="checkbox" id="ps2_internal_levels_enabled" <?php echo !empty($s['internal_levels_enabled'])?'checked':''; ?>> تفعيل الشراء الداخلي بالمحفظة (المستويات والإعجابات)</label>
      </div>
      <button type="button" class="reg_button theme_btn tmargin10" onclick="ps2SaveSettings()"><i class="fa fa-save"></i> حفظ إعدادات خدمة الشراء</button>
    </div>
  </section>

  <section class="ps2-admin-card">
    <div class="ps2-admin-head">إضافة أو تعديل باقة</div>
    <div class="ps2-admin-body">
      <input type="hidden" id="ps2_product_id" value="0"><input type="hidden" id="ps2_icon_path" value="">
      <div class="ps2-admin-grid">
        <div class="ps2-admin-field"><p class="label">القسم</p><select id="ps2_category" onchange="ps2CategoryChange()">
          <?php foreach($categories as $k=>$v){ ?><option value="<?php echo $k; ?>"><?php echo htmlspecialchars($v,ENT_QUOTES,'UTF-8'); ?></option><?php } ?>
        </select></div>
        <div class="ps2-admin-field" id="ps2_payment_wrap"><p class="label">طريقة الشراء</p><select id="ps2_payment_type" onchange="ps2PaymentChange()"><option value="external">دفع خارجي</option><option value="wallet">بالمحفظة الداخلية (ذهب / ياقوت)</option></select></div>
        <div class="ps2-admin-field ps2-kind-wrap"><p class="label">نوع العضوية</p><select id="ps2_membership_type" onchange="ps2MembershipChange()"><option value="global">رتبة إدارة</option><option value="room">رتبة غرفة</option><option value="vip">رتبة تميز</option></select></div>
        <div class="ps2-admin-field ps2-rank-wrap"><p class="label">الرتبة</p><select id="ps2_rank_value">
          <?php foreach($globalRanks as $v=>$label){ ?><option value="<?php echo (int)$v; ?>"><?php echo htmlspecialchars($label.' ('.$v.')',ENT_QUOTES,'UTF-8'); ?></option><?php } ?>
        </select></div>
        <div class="ps2-admin-field ps2-room-wrap ps2-admin-section-hidden"><p class="label">الغرفة المرتبطة بالرتبة</p><select id="ps2_room_id"><option value="0">اختر الغرفة</option><?php foreach($rooms as $r){ ?><option value="<?php echo (int)$r['room_id']; ?>"><?php echo htmlspecialchars($r['room_name'],ENT_QUOTES,'UTF-8'); ?></option><?php } ?></select></div>
        <div class="ps2-admin-field"><p class="label">اسم الباقة</p><input id="ps2_title" class="full_input" maxlength="120" placeholder="مثال: باقة 100 ألف نقود"></div>
        <div class="ps2-admin-field"><p class="label">الكمية</p><input id="ps2_quantity" class="full_input" type="number" min="1" max="2147483647" step="1" placeholder="مثال: 100000"></div>
        <div class="ps2-admin-field" id="ps2_price_wrap"><p class="label">السعر بالعملة الخارجية</p><input id="ps2_price" class="full_input" type="number" min="0.01" step="0.01" placeholder="40"></div>
        <div class="ps2-admin-field ps2-wallet-wrap ps2-admin-section-hidden"><p class="label">السعر بالذهب (اختياري)</p><input id="ps2_wallet_price" class="full_input" type="number" min="0" step="1" placeholder="اتركه فارغاً لتعطيله"></div>
        <div class="ps2-admin-field ps2-wallet-wrap ps2-admin-section-hidden"><p class="label">السعر بالياقوت (اختياري)</p><input id="ps2_wallet_ruby_price" class="full_input" type="number" min="0" step="1" placeholder="اتركه فارغاً لتعطيله"></div>
        <div class="ps2-admin-field"><p class="label">نسبة التوفير %</p><input id="ps2_discount" class="full_input" type="number" min="0" max="99.99" step="0.01" value="0"></div>
        <div class="ps2-admin-field"><p class="label">أقل رتبة لرؤية الباقة</p><select id="ps2_min_rank"><?php foreach($minRanks as $v=>$label){ ?><option value="<?php echo (int)$v; ?>" <?php echo (int)$v===1?'selected':''; ?>><?php echo htmlspecialchars($label.' ('.$v.')',ENT_QUOTES,'UTF-8'); ?></option><?php } ?></select></div>
        <div class="ps2-admin-field"><p class="label">ترتيب الظهور (الأقل أولاً)</p><input id="ps2_sort" class="full_input" type="number" value="0"></div>
      </div>
      <div class="ps2-admin-field tmargin10"><p class="label">وصف مختصر للباقة</p><textarea id="ps2_description" class="full_input" maxlength="500" placeholder="تفاصيل المنتج"></textarea></div>
      <div class="ps2-admin-grid tmargin10">
        <div class="ps2-admin-field"><p class="label">أيقونة الباقة (PNG / JPG / WEBP)</p><input id="ps2_icon_file" type="file" accept="image/png,image/jpeg,image/webp"><small class="ps2-admin-hint">الحد الأعلى 2 ميجابايت. اتركه فارغاً لاستخدام أيقونة القسم الافتراضية.</small></div>
        <div class="ps2-admin-field"><p class="label">معاينة الأيقونة</p><img id="ps2_icon_preview" class="ps2-admin-preview" src="addons/chat_store/modules/purchase_store/files/icon.svg" alt="معاينة"></div>
      </div>
      <div class="ps2-admin-inline">
        <label><input type="checkbox" id="ps2_popular"> الأكثر طلباً</label>
        <label><input type="checkbox" id="ps2_enabled_product" checked> الباقة مفعلة</label>
        <label class="ps2-recipient-wrap ps2-admin-section-hidden"><input type="checkbox" id="ps2_allow_self" checked> الشراء للنفس</label>
        <label class="ps2-recipient-wrap ps2-admin-section-hidden"><input type="checkbox" id="ps2_allow_gift" checked> الإهداء لعضو آخر</label>
      </div>
      <div class="ps2-admin-actions"><button type="button" class="reg_button theme_btn" onclick="ps2SaveProduct()"><i class="fa fa-save"></i> حفظ الباقة</button><button type="button" class="reg_button default_btn" onclick="ps2ResetProduct()">باقة جديدة</button></div>
      <div class="ps2-admin-warning">ملاحظة: باقات رتب الغرف تتطلب اختيار غرفة موجودة. باقات العضويات لا تمنح الرتبة إلا بعد أن يتحقق المدير من الدفع ويعتمد الطلب.</div>
    </div>
  </section>

  <section class="ps2-admin-card"><div class="ps2-admin-head">الباقات الحالية (<?php echo count($products); ?>)</div><div class="ps2-admin-body"><div class="ps2-admin-products">
    <?php if(empty($products)){ ?><div class="centered_element sub_text pad_box">لا توجد باقات.</div><?php } else { foreach($products as $p){ $payload=json_encode($p,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>
      <div class="ps2-admin-product">
        <img src="<?php echo htmlspecialchars(ps2ProductIcon($p),ENT_QUOTES,'UTF-8'); ?>" alt="">
        <div class="ps2-admin-product-info"><b><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?></b><div class="text_small sub_text"><?php echo htmlspecialchars($categories[$p['category']]??$p['category'],ENT_QUOTES,'UTF-8'); ?> · <?php echo $p['payment_type']==='wallet'?trim(((int)$p['wallet_price']>0?number_format((int)$p['wallet_price']).' ذهب ':'').((int)($p['wallet_ruby_price']??0)>0?number_format((int)$p['wallet_ruby_price']).' ياقوت':'')):ps2FormatMoney($p['price']).' '.htmlspecialchars($s['currency_label'],ENT_QUOTES,'UTF-8'); ?> · <?php echo !empty($p['enabled'])?'مفعلة':'متوقفة'; ?><?php if($p['category']==='membership'&&$p['membership_type']==='room'){ ?> · الغرفة #<?php echo (int)$p['room_id']; ?><?php } ?></div></div>
        <div class="ps2-admin-product-actions"><button type="button" class="button default_btn" onclick='ps2EditProduct(<?php echo $payload; ?>)'>تعديل</button><button type="button" class="button delete_btn" onclick="ps2DeleteProduct(<?php echo (int)$p['product_id']; ?>)">حذف</button></div>
      </div>
    <?php }} ?>
  </div></div></section>

  <section class="ps2-admin-card"><div class="ps2-admin-head">طلبات الشراء الأخيرة (<?php echo count($orders); ?>)</div><div class="ps2-admin-body">
    <?php if(empty($orders)){ ?><div class="centered_element sub_text pad_box">لا توجد طلبات حتى الآن.</div><?php } else { foreach($orders as $o){ ?>
      <div class="ps2-admin-order">
        <div class="ps2-admin-order-top"><b><?php echo htmlspecialchars($o['product_title'],ENT_QUOTES,'UTF-8'); ?> · <?php echo htmlspecialchars($o['order_code'],ENT_QUOTES,'UTF-8'); ?></b><span class="ps2-admin-pill <?php echo htmlspecialchars($o['status'],ENT_QUOTES,'UTF-8'); ?>"><?php echo htmlspecialchars(ps2OrderStatusLabel($o['status']),ENT_QUOTES,'UTF-8'); ?></span></div>
        <div class="text_small sub_text">المشتري: <?php echo htmlspecialchars((string)$o['buyer_name'],ENT_QUOTES,'UTF-8'); ?> · المستفيد: <?php echo htmlspecialchars((string)$o['recipient_name'],ENT_QUOTES,'UTF-8'); ?> · السعر: <?php echo ps2FormatMoney($o['price']).' '.htmlspecialchars($o['currency_label'],ENT_QUOTES,'UTF-8'); ?> · الدفع: <?php echo htmlspecialchars(ps2PaymentMethodLabel($o['payment_method'],$s),ENT_QUOTES,'UTF-8'); ?> · <?php echo date('Y-m-d H:i',(int)$o['created_at']); ?></div>
        <?php if($o['status']==='pending' && !in_array($o['payment_method'],array('internal_gold','internal_ruby'),true)){ ?><div class="ps2-admin-actions"><button type="button" class="button success_btn" onclick="ps2ProcessOrder(<?php echo (int)$o['order_id']; ?>,'approve')">تأكيد الدفع وتسليم المنتج</button><button type="button" class="button delete_btn" onclick="ps2ProcessOrder(<?php echo (int)$o['order_id']; ?>,'reject')">رفض الطلب</button></div><?php } ?>
        <?php if(trim((string)$o['admin_note'])!==''){ ?><div class="text_small sub_text">ملاحظة الإدارة: <?php echo htmlspecialchars($o['admin_note'],ENT_QUOTES,'UTF-8'); ?></div><?php } ?>
      </div>
    <?php }} ?>
  </div></section>
</div>
<script data-cfasync="false">
function ps2AdminPost(data,done){data.token=utk;$.post('addons/chat_store/modules/purchase_store/system/action.php',data,function(r){if(r&&r.code===1){callSuccess(r.emessage||'تم الحفظ');if(done){done(r);}}else{callError((r&&r.emessage)||system.error);}},'json').fail(function(){callError(system.error);});}
function ps2SaveSettings(){ps2AdminPost({action:'save_settings',whatsapp_enabled:$('#ps2_whatsapp_enabled').is(':checked')?1:0,paypal_enabled:$('#ps2_paypal_enabled').is(':checked')?1:0,usdt_enabled:$('#ps2_usdt_enabled').is(':checked')?1:0,bank_enabled:$('#ps2_bank_enabled').is(':checked')?1:0,bank_details:$('#ps2_bank_details').val(),custom_enabled:$('#ps2_custom_enabled').is(':checked')?1:0,custom_name:$('#ps2_custom_name').val(),custom_details:$('#ps2_custom_details').val(),enabled:$('#ps2_enabled').val(),page_title:$('#ps2_page_title').val(),membership_label:$('#ps2_membership_label').val(),gold_label:$('#ps2_gold_label').val(),flames_label:$('#ps2_flames_label').val(),levels_label:$('#ps2_levels_label').val(),likes_label:$('#ps2_likes_label').val(),currency_label:$('#ps2_currency_label').val(),usd_rate:$('#ps2_usd_rate').val(),daily_gift_level_limit:$('#ps2_daily_gift_level_limit').val(),whatsapp_number:$('#ps2_whatsapp_number').val(),paypal_url:$('#ps2_paypal_url').val(),usdt_address:$('#ps2_usdt_address').val(),usdt_network:$('#ps2_usdt_network').val(),payment_note:$('#ps2_payment_note').val(),flames_enabled:$('#ps2_flames_enabled').is(':checked')?1:0,internal_levels_enabled:$('#ps2_internal_levels_enabled').is(':checked')?1:0},function(){loadLob('addons/chat_store/modules/purchase_store/system/config.php');});}
function ps2CategoryChange(){var c=$('#ps2_category').val(),walletAllowed=(c==='levels'||c==='likes');$('.ps2-kind-wrap,.ps2-rank-wrap,.ps2-room-wrap').toggleClass('ps2-admin-section-hidden',c!=='membership');$('.ps2-recipient-wrap').toggleClass('ps2-admin-section-hidden',!walletAllowed);$('#ps2_payment_type').prop('disabled',!walletAllowed);if(!walletAllowed){$('#ps2_payment_type').val('external');}ps2PaymentChange();ps2MembershipChange();}
function ps2PaymentChange(){var c=$('#ps2_category').val(),wallet=$('#ps2_payment_type').val()==='wallet'&&(c==='levels'||c==='likes');$('.ps2-wallet-wrap').toggleClass('ps2-admin-section-hidden',!wallet);$('#ps2_price_wrap').toggleClass('ps2-admin-section-hidden',wallet);$('#ps2_quantity').prop('disabled',false);var label=c==='levels'?'كمية المستويات':(c==='likes'?'عدد الإعجابات':'الكمية');$('#ps2_quantity').closest('.ps2-admin-field').find('p.label').text(label);}
function ps2MembershipChange(){var k=$('#ps2_membership_type').val();var room=k==='room';var opts=room?<?php echo json_encode(implode('',array_map(function($v,$label){return '<option value="'.(int)$v.'">'.htmlspecialchars($label.' ('.$v.')',ENT_QUOTES,'UTF-8').'</option>';},array_keys($roomRanks),array_values($roomRanks)))); ?>:(k==='vip'?<?php echo json_encode(implode('',array_map(function($v,$label){return '<option value="'.(int)$v.'">'.htmlspecialchars($label.' ('.$v.')',ENT_QUOTES,'UTF-8').'</option>';},array_keys($vipRanks),array_values($vipRanks)))); ?>:<?php echo json_encode(implode('',array_map(function($v,$label){return '<option value="'.(int)$v.'">'.htmlspecialchars($label.' ('.$v.')',ENT_QUOTES,'UTF-8').'</option>';},array_keys($globalRanks),array_values($globalRanks)))); ?>);$('#ps2_rank_value').html(opts);$('.ps2-room-wrap').toggleClass('ps2-admin-section-hidden',!room);}
function ps2ResetProduct(){ $('#ps2_product_id').val(0);$('#ps2_category').val('membership');$('#ps2_payment_type').val('external');$('#ps2_membership_type').val('global');$('#ps2_title').val('');$('#ps2_description').val('');$('#ps2_quantity').val(1);$('#ps2_price').val('');$('#ps2_wallet_price').val('');$('#ps2_wallet_ruby_price').val('');$('#ps2_discount').val(0);$('#ps2_rank_value').val(90);$('#ps2_room_id').val(0);$('#ps2_min_rank').val(1);$('#ps2_sort').val(0);$('#ps2_popular').prop('checked',false);$('#ps2_enabled_product').prop('checked',true);$('#ps2_allow_self').prop('checked',true);$('#ps2_allow_gift').prop('checked',true);$('#ps2_icon_path').val('');$('#ps2_icon_file').val('');$('#ps2_icon_preview').attr('src','addons/chat_store/modules/purchase_store/files/icon.svg');ps2CategoryChange();}
function ps2EditProduct(p){$('#ps2_product_id').val(p.product_id);$('#ps2_category').val(p.category);$('#ps2_payment_type').val(p.payment_type);$('#ps2_membership_type').val(p.membership_type||'global');ps2CategoryChange();ps2PaymentChange();ps2MembershipChange();$('#ps2_title').val(p.title);$('#ps2_description').val(p.description);$('#ps2_quantity').val(p.quantity);$('#ps2_price').val(p.price);$('#ps2_wallet_price').val(p.wallet_price);$('#ps2_wallet_ruby_price').val(p.wallet_ruby_price||0);$('#ps2_discount').val(p.discount_percent);$('#ps2_rank_value').val(p.rank_value);$('#ps2_room_id').val(p.room_id);$('#ps2_min_rank').val(p.min_rank);$('#ps2_sort').val(p.sort_order);$('#ps2_popular').prop('checked',Number(p.popular)===1);$('#ps2_enabled_product').prop('checked',Number(p.enabled)===1);$('#ps2_allow_self').prop('checked',Number(p.allow_self)===1);$('#ps2_allow_gift').prop('checked',Number(p.allow_gift)===1);$('#ps2_icon_path').val(p.icon_path||'');$('#ps2_icon_preview').attr('src',p.icon_path||'addons/chat_store/modules/purchase_store/files/icon.svg');$('html,body').animate({scrollTop:$('#ps2_product_id').offset().top-90},250);}
function ps2SaveProduct(){var title=$.trim($('#ps2_title').val());if(!title){callError('اكتب اسم الباقة.');return;}var file=$('#ps2_icon_file')[0].files[0];if(file){var fd=new FormData();fd.append('token',utk);fd.append('action','upload_icon');fd.append('product_icon',file);$.ajax({url:'addons/chat_store/modules/purchase_store/system/action.php',method:'POST',data:fd,processData:false,contentType:false,dataType:'json'}).done(function(r){if(!r||r.code!==1){callError((r&&r.emessage)||system.error);return;}$('#ps2_icon_path').val(r.path);ps2SaveProductData();}).fail(function(){callError(system.error);});}else{ps2SaveProductData();}}
function ps2SaveProductData(){ps2AdminPost({action:'save_product',product_id:$('#ps2_product_id').val(),category:$('#ps2_category').val(),payment_type:$('#ps2_payment_type').val(),membership_type:$('#ps2_membership_type').val(),rank_value:$('#ps2_rank_value').val(),room_id:$('#ps2_room_id').val(),title:$('#ps2_title').val(),description:$('#ps2_description').val(),quantity:$('#ps2_quantity').val(),price:$('#ps2_price').val()||0,wallet_price:$('#ps2_wallet_price').val()||0,wallet_ruby_price:$('#ps2_wallet_ruby_price').val()||0,discount_percent:$('#ps2_discount').val()||0,popular:$('#ps2_popular').is(':checked')?1:0,min_rank:$('#ps2_min_rank').val(),sort_order:$('#ps2_sort').val(),allow_self:$('#ps2_allow_self').is(':checked')?1:0,allow_gift:$('#ps2_allow_gift').is(':checked')?1:0,enabled:$('#ps2_enabled_product').is(':checked')?1:0,icon_path:$('#ps2_icon_path').val()},function(){loadLob('addons/chat_store/modules/purchase_store/system/config.php');});}
function ps2DeleteProduct(id){if(!confirm('هل تريد حذف هذه الباقة؟'))return;ps2AdminPost({action:'delete_product',product_id:id},function(){loadLob('addons/chat_store/modules/purchase_store/system/config.php');});}
function ps2ProcessOrder(id,decision){var msg=decision==='approve'?'تأكيد الدفع وتسليم المنتج إلى العضو؟':'رفض طلب الشراء؟';if(!confirm(msg))return;var note=prompt('ملاحظة إدارية (اختياري):','');if(note===null)return;ps2AdminPost({action:'process_order',order_id:id,decision:decision,admin_note:note},function(){loadLob('addons/chat_store/modules/purchase_store/system/config.php');});}
$('#ps2_icon_file').on('change',function(){var file=this.files[0];if(file){var url=URL.createObjectURL(file);$('#ps2_icon_preview').attr('src',url);}});
ps2CategoryChange();
</script>
