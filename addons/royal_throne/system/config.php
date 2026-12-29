<?php
$load_addons = 'royal_throne';
require('../../../system/config_addons.php');
require_once __DIR__ . '/royal_lib.php';
if(!royal_owner()){ die(); }
royal_tick();
$themes=json_decode(file_get_contents(__DIR__.'/../files/themes.json'),true) ?: array();
$addonEnabled=royal_setting('enabled','1')==='1';
$walletFeatureEnabled=function_exists('useWallet') && useWallet();
$levelFeatureEnabled=function_exists('useLevel') && useLevel();
$treasury=royal_one("SELECT * FROM boom_rt_treasury WHERE id=1") ?: array();
$event=royal_one("SELECT * FROM boom_rt_events ORDER BY event_id DESC LIMIT 1");
$roles=royal_role_roster();
$rewards=royal_all("SELECT * FROM boom_rt_reward_config ORDER BY rank_no ASC");
$assets=royal_all("SELECT * FROM boom_rt_assets ORDER BY asset_key ASC");
$ledger=royal_all("SELECT l.*,u.user_name AS recipient FROM boom_rt_ledger l LEFT JOIN boom_users u ON u.user_id=l.target_id ORDER BY l.ledger_id DESC LIMIT 30");
$audit=royal_all("SELECT a.*,u.user_name FROM boom_rt_audit a LEFT JOIN boom_users u ON u.user_id=a.actor_id ORDER BY a.audit_id DESC LIMIT 40");
$payouts=royal_all("SELECT p.*,u.user_name FROM boom_rt_payouts p LEFT JOIN boom_users u ON u.user_id=p.member_id ORDER BY p.payout_id DESC LIMIT 30");
$eventId=$event ? (int)$event['event_id'] : 0;
$topResults=$eventId ? royal_all("SELECT r.*,u.user_name FROM boom_rt_results r LEFT JOIN boom_users u ON u.user_id=r.member_id WHERE r.event_id=? ORDER BY rank_no ASC",'i',array($eventId)) : array();
function rt_h($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function rt_resource_name($v){ return array('gold'=>'ذهب','ruby'=>'جواهر','level'=>'مستوى')[$v] ?? $v; }
?>
<style>
@font-face{font-family:'Almarai';src:url('../files/fonts/Almarai-Light.ttf') format('truetype');font-style:normal;font-weight:300;font-display:swap}
@font-face{font-family:'Almarai';src:url('../files/fonts/Almarai-Regular.ttf') format('truetype');font-style:normal;font-weight:400;font-display:swap}
@font-face{font-family:'Almarai';src:url('../files/fonts/Almarai-SemiBold-600.ttf') format('truetype');font-style:normal;font-weight:600;font-display:swap}
.rt-admin-wrap{font-family:'Almarai',sans-serif;font-weight:400}
.rt-admin-wrap .bold,.rt-admin-wrap b,.rt-admin-wrap strong,.rt-admin-wrap th,.rt-admin-wrap label,.rt-admin-wrap button,.rt-admin-wrap h2,.rt-admin-wrap h3{font-family:'Almarai',sans-serif;font-weight:600!important}
.rt-admin-wrap input,.rt-admin-wrap select,.rt-admin-wrap textarea,.rt-admin-wrap td,.rt-admin-wrap p,.rt-admin-wrap span{font-family:'Almarai',sans-serif}
</style>
<div class="rt-admin-wrap">
<div class="page_full">
 <div class="page_element">
  <div class="config_section">
   <div class="btable"><div class="bcell_mid"><h2 class="bold">العرش الملكي</h2><p class="sub_text">إدارة مستقلة للعرش والمنافسة والخزينة والمناصب؛ الوصول للمالك أو لمن يملك صلاحية إدارة الإضافات.</p></div><div class="bcell_mid text_right"><span class="label_tag"><?php echo $addonEnabled?'الإضافة مفعّلة':'الإضافة معطّلة'; ?></span> <button class="reg_button theme_btn" type="button" onclick="rtToggleEnabled(<?php echo $addonEnabled?'0':'1'; ?>)"><?php echo $addonEnabled?'تعطيل الإضافة':'تفعيل الإضافة'; ?></button></div></div>
  </div>
  <div class="config_section">
   <div id="rt-tabs" class="rt-tabs">
    <?php $tabs=array('home'=>'الرئيسية','events'=>'الأحداث والثيمات','points'=>'المنافسة والنقاط','roles'=>'المناصب الملكية','rewards'=>'الجوائز','treasury'=>'اقتصاد الخزينة','permissions'=>'الصلاحيات','rooms'=>'دخول الغرف والأصول','logs'=>'السجلات والتقارير'); foreach($tabs as $id=>$label){ ?>
     <button type="button" class="rt-tab <?php echo $id==='home'?'active':''; ?>" data-rt-tab="<?php echo $id; ?>"><?php echo $label; ?></button>
    <?php } ?>
   </div>
   <div class="rt-panel active" data-rt-panel="home">
    <div class="rt-grid">
     <div class="rt-stat"><span>حالة الإضافة</span><b><?php echo $addonEnabled?'مفعّلة':'معطّلة'; ?></b></div>
     <div class="rt-stat"><span>الثيم الحالي</span><b><?php $thName='أبيض نقي'; foreach($themes as $th){if($th['id']===royal_setting('theme_id','white-kingdom')){$thName=$th['name'];break;}} echo rt_h($thName); ?></b></div>
     <div class="rt-stat"><span>حالة المسابقة</span><b><?php echo $event ? rt_h($event['status']) : 'لا توجد مسابقة'; ?></b></div>
     <div class="rt-stat"><span>المتسابقون المسجلون</span><b><?php echo $eventId ? (int)(royal_one("SELECT COUNT(DISTINCT member_id) AS c FROM boom_rt_point_log WHERE event_id=?",'i',array($eventId))['c'] ?? 0) : 0; ?></b></div>
     <div class="rt-stat"><span>الذهب</span><b><?php echo number_format((int)($treasury['gold_balance'] ?? 0)); ?></b></div>
     <div class="rt-stat"><span>الجواهر</span><b><?php echo number_format((int)($treasury['ruby_balance'] ?? 0)); ?></b></div>
     <div class="rt-stat"><span>المستوى</span><b><?php echo number_format((int)($treasury['level_balance'] ?? 0)); ?></b></div>
     <div class="rt-stat"><span>المناصب النشطة</span><b><?php echo count(array_filter($roles,function($r){return (int)$r['is_active']===1 && ((int)$r['ends_at']===0 || (int)$r['ends_at']>time());})); ?></b></div>
    </div>
    <?php if($event){ ?><p class="sub_text tmargin10">المسابقة #<?php echo (int)$event['event_id']; ?> | البداية: <?php echo date('Y-m-d H:i',(int)$event['starts_at']); ?> | النهاية: <?php echo date('Y-m-d H:i',(int)$event['ends_at']); ?> | حالة الجوائز: <?php echo rt_h($event['result_state']); ?></p><?php } ?>
    <p class="sub_text tmargin10">لا يتم عرض أرصدة أو ترتيب افتراضي؛ عند غياب نشاط حقيقي تبقى القوائم فارغة. لتشغيل المزامنة وانتهاء المسابقات تلقائيًا، فعّل مهمة النظام المجدولة الموضحة في INSTALL.txt؛ من دونها تعمل المعالجة عند فتح صفحة العرش أو لوحة الإضافة فقط.</p>
   </div>
   <div class="rt-panel" data-rt-panel="events">
    <h3 class="bold">الثيمات والأحداث</h3>
    <div class="rt-form-grid">
     <div class="setting_element"><p class="label">المملكة (22 ثيمًا من ملف التصميم)</p><select id="rt-theme" class="full_input"><?php foreach($themes as $th){ ?><option value="<?php echo rt_h($th['id']); ?>" <?php echo $th['id']===royal_setting('theme_id','white-kingdom')?'selected':''; ?>><?php echo rt_h($th['name']); ?></option><?php } ?></select></div>
     <div class="setting_element"><p class="label">نوع الحدث المتاح في المرفق</p><input class="full_input" value="المسابقة الملكية" readonly><p class="sub_text">لم يتضمن التصميم المرفق قاموسًا لأنواع أحداث إضافية؛ لم أضف أنواعًا مفترضة.</p></div>
     <div class="setting_element"><p class="label">تاريخ ووقت البداية</p><input class="full_input" type="datetime-local" id="rt-start-at"></div>
     <div class="setting_element"><p class="label">مدة المنافسة (دقائق)</p><input class="full_input" type="number" min="5" max="43200" id="rt-duration" value="1440"></div>
    </div>
    <div class="rt-actions"><button class="reg_button theme_btn" type="button" onclick="rtSetTheme()">تطبيق الثيم على الجميع</button><button class="reg_button theme_btn" type="button" onclick="rtStartEvent()">بدء الحدث وحجز الجوائز</button><button class="reg_button" type="button" onclick="rtEndEvent()">إنهاء المسابقة والتتويج</button></div>
    <p class="sub_text tmargin10">عند التغيير يُحفظ الثيم في قاعدة البيانات ويظهر لكل الأعضاء عند تحديث صفحة العرش. لا يظهر للأعضاء زر تغيير المملكة.</p>
   </div>
   <div class="rt-panel" data-rt-panel="points">
    <h3 class="bold">مصادر النقاط الست</h3>
    <p class="sub_text">القيم المعتمدة: نقطة واحدة لكل رسالة عامة، إعجاب ملف شخصي، تعليق خبر، أو تفاعل خبر. نقاط تحويل الذهب والجواهر متوقفة لعدم وجود سجل أصلي موثوق يربط المرسل بالمستلم والكمية.</p>
    <div class="rt-source-row"><label><input type="checkbox" id="rt-source-message" <?php echo royal_setting('source_message','1')==='1'?'checked':''; ?>> رسالة عامة مقبولة — +1</label></div>
    <div class="rt-source-row"><label><input type="checkbox" id="rt-source-profile-like" <?php echo royal_setting('source_profile_like','1')==='1'?'checked':''; ?>> إعجاب عضو حقيقي — +1</label></div>
    <div class="rt-source-row"><label><input type="checkbox" disabled> كل 10 ذهب محوّل — +1 <em>غير متاح: سجل التحويل الأساسي لا يسجل المرسل/المستلم/المبلغ بشكل صحيح.</em></label></div>
    <div class="rt-source-row"><label><input type="checkbox" disabled> كل 5 جواهر محوّلة — +1 <em>غير متاح للسبب نفسه.</em></label></div>
    <div class="rt-source-row"><label><input type="checkbox" id="rt-source-news-comment" <?php echo royal_setting('source_news_comment','1')==='1'?'checked':''; ?>> تعليق خبر محفوظ — +1</label></div>
    <div class="rt-source-row"><label><input type="checkbox" id="rt-source-news-reaction" <?php echo royal_setting('source_news_reaction','1')==='1'?'checked':''; ?>> تفاعل خبر محفوظ — +1</label></div>
    <button class="reg_button theme_btn tmargin10" type="button" onclick="rtSaveSources()">حفظ مصادر النقاط</button>
    <p class="sub_text tmargin10">القراءة دورية بحد أقصى 200 سجل لكل مصدر في الدورة. النشاط الذي يُحذف قبل أن تفحصه المزامنة قد لا يُلتقط. معرف المصدر الفريد يمنع احتساب النشاط نفسه مرتين.</p>
   </div>
   <div class="rt-panel" data-rt-panel="roles">
    <h3 class="bold">المناصب الملكية</h3>
    <p class="sub_text">المناصب الثلاثة مستقلة بالكامل داخل الإضافة ولا تعتمد على حقل user_rank ولا تغيّر صلاحيات CodyChat. عيّن الملك والوزير المالي والأمير الملكي من هنا، أو اترك التتويج التلقائي يمنح المراكز الثلاثة الأولى بعد انتهاء المسابقة. كل عضو يحمل منصبًا ملكيًا واحدًا فقط.</p>
    <div class="rt-role-grid"><?php foreach($roles as $r){$valid=(int)$r['is_active']===1 && ((int)$r['ends_at']===0 || (int)$r['ends_at']>time()); ?><div class="rt-role-card"><b><?php echo rt_h(royal_role_labels()[$r['role_key']] ?? $r['role_key']); ?></b><span><?php echo $valid ? rt_h($r['user_name'] ?: 'حساب غير متاح') : 'لا يوجد صاحب منصب نشط'; ?></span><?php if($valid){ ?><small><?php echo (int)$r['ends_at']===0?'تعيين بلا تاريخ انتهاء':date('Y-m-d H:i',(int)$r['ends_at']); ?></small><button type="button" class="reg_button" onclick="rtEndRole('<?php echo rt_h($r['role_key']); ?>')">إنهاء المنصب</button><?php } ?></div><?php } ?></div>
    <div class="rt-form-grid tmargin10">
     <div class="setting_element"><p class="label">المنصب</p><select id="rt-role" class="full_input"><option value="king">ملك/ملكة العرش</option><option value="minister">الوزير المالي</option><option value="prince">الأمير الملكي</option></select></div>
     <div class="setting_element"><p class="label">اسم العضو المطابق في الشات (للتعيين اليدوي فقط)</p><input class="full_input" id="rt-role-user" maxlength="60"></div>
     <div class="setting_element"><p class="label">مدة المنصب (أيام، صفر = بلا انتهاء)</p><input class="full_input" id="rt-role-days" type="number" min="0" max="365" value="30"></div>
    </div><button class="reg_button theme_btn tmargin10" type="button" onclick="rtAssignRole()">تعيين / استبدال</button>
   </div>
   <div class="rt-panel" data-rt-panel="rewards">
    <h3 class="bold">مكافآت المراكز 4 إلى 15</h3>
    <form id="rt-rewards-form"><div class="rt-reward-grid">
    <?php foreach($rewards as $rw){ ?><div class="rt-reward-card"><b>المركز <?php echo (int)$rw['rank_no']; ?></b><label><input type="checkbox" name="enabled_<?php echo (int)$rw['rank_no']; ?>" <?php echo (int)$rw['enabled']===1?'checked':''; ?>> تفعيل</label><select name="resource_<?php echo (int)$rw['rank_no']; ?>"><option value="gold" <?php echo $rw['resource']==='gold'?'selected':''; ?>>ذهب</option><option value="ruby" <?php echo $rw['resource']==='ruby'?'selected':''; ?>>جواهر</option><option value="level" <?php echo $rw['resource']==='level'?'selected':''; ?>>مستوى</option></select><input type="number" name="amount_<?php echo (int)$rw['rank_no']; ?>" min="0" max="100000000" value="<?php echo (int)$rw['amount']; ?>" placeholder="الكمية"></div><?php } ?>
    </div></form><button class="reg_button theme_btn tmargin10" type="button" onclick="rtSaveRewards()">حفظ المكافآت</button>
    <p class="sub_text tmargin10">يتم حجز قيمة المكافآت المفعّلة قبل بدء المسابقة، ولا تُتاح للمناصب للصرف. صرف كل مركز له معرف فريد. راجع السجلات لمعرفة الحالات المدفوعة أو الفاشلة.</p>
   </div>
   <div class="rt-panel" data-rt-panel="treasury">
    <h3 class="bold">اقتصاد الخزينة</h3>
    <p class="sub_text tmargin10">حالة أنظمة CodyChat الأصلية: المحفظة (الذهب والياقوت): <?php echo $walletFeatureEnabled?'مفعّلة':'معطّلة'; ?> — نظام المستويات: <?php echo $levelFeatureEnabled?'مفعّل':'معطّل'; ?>. لا تسمح الإضافة بصرف مورد إذا كان نظامه الأصلي معطّلًا، كما تتوقف زيادة رصيده التلقائية أثناء التعطيل.</p>
    <div class="rt-grid"><div class="rt-stat"><span>ذهب | المتاح / المحجوز</span><b><?php echo number_format((int)($treasury['gold_balance'] ?? 0)-(int)($treasury['gold_reserved'] ?? 0)); ?> / <?php echo number_format((int)($treasury['gold_reserved'] ?? 0)); ?></b></div><div class="rt-stat"><span>جواهر | المتاح / المحجوز</span><b><?php echo number_format((int)($treasury['ruby_balance'] ?? 0)-(int)($treasury['ruby_reserved'] ?? 0)); ?> / <?php echo number_format((int)($treasury['ruby_reserved'] ?? 0)); ?></b></div><div class="rt-stat"><span>مستوى | المتاح / المحجوز</span><b><?php echo number_format((int)($treasury['level_balance'] ?? 0)-(int)($treasury['level_reserved'] ?? 0)); ?> / <?php echo number_format((int)($treasury['level_reserved'] ?? 0)); ?></b></div></div>
    <div class="rt-form-grid tmargin10"><div class="setting_element"><p class="label">معدل الذهب في الساعة</p><input id="rt-gold-rate" class="full_input" type="number" min="0" step="0.01" value="<?php echo rt_h($treasury['gold_rate_hour'] ?? 0); ?>"></div><div class="setting_element"><p class="label">معدل الجواهر في الساعة</p><input id="rt-ruby-rate" class="full_input" type="number" min="0" step="0.01" value="<?php echo rt_h($treasury['ruby_rate_hour'] ?? 0); ?>"></div><div class="setting_element"><p class="label">معدل المستوى في الساعة</p><input id="rt-level-rate" class="full_input" type="number" min="0" step="0.01" value="<?php echo rt_h($treasury['level_rate_hour'] ?? 0); ?>"></div></div><button type="button" class="reg_button theme_btn tmargin10" onclick="rtSaveRates()">حفظ التجدد التلقائي</button>
    <div class="rt-form-grid tmargin10"><div class="setting_element"><p class="label">المورد</p><select id="rt-adjust-resource" class="full_input"><option value="gold">ذهب</option><option value="ruby">جواهر</option><option value="level">مستوى</option></select></div><div class="setting_element"><p class="label">نوع التصحيح</p><select id="rt-adjust-direction" class="full_input"><option value="credit">إيداع / إضافة</option><option value="debit">خصم من المتاح</option></select></div><div class="setting_element"><p class="label">الكمية</p><input id="rt-adjust-amount" class="full_input" type="number" min="1" max="100000000"></div></div><button type="button" class="reg_button theme_btn tmargin10" onclick="rtAdjustTreasury()">تأكيد تعديل الخزينة</button>
    <p class="sub_text tmargin10">يُحسب التجدد بالوقت المنقضي ويحفظ الكسر المتبقي. لا يُحتسب بمجرد فتح الصفحة أكثر من مرة. مجموع الأرصدة المعروض في صفحة الأعضاء هو مجموع كميات بوحدات مختلفة، وليس قيمة نقدية موحدة لعدم وجود أسعار تحويل محددة في المرفق.</p>
   </div>
   <div class="rt-panel" data-rt-panel="permissions">
    <h3 class="bold">الصلاحيات الثابتة للمناصب</h3>
    <table class="rt-table"><tr><th>المنصب</th><th>ذهب</th><th>جواهر</th><th>مستوى</th></tr><tr><td>الملك / الملكة</td><td>إرسال</td><td>إرسال</td><td>إرسال</td></tr><tr><td>الوزير المالي</td><td>إرسال</td><td>إرسال</td><td>ممنوع</td></tr><tr><td>الأمير الملكي</td><td>ممنوع</td><td>ممنوع</td><td>إرسال</td></tr></table>
    <p class="sub_text tmargin10">التحقق يتم في الخادم لكل عملية. لا تمنح هذه المناصب رتبة إدارة في CodyChat، ولا تغيّر رتبة العضو أو صلاحياته الأصلية. لا توجد إعدادات تمنح أصحاب المناصب القدرة على تغيير صلاحياتهم.</p>
   </div>
   <div class="rt-panel" data-rt-panel="rooms">
    <h3 class="bold">دخول الغرف والتأثيرات</h3>
    <div class="rt-form-grid"><div class="setting_element"><label><input type="checkbox" id="rt-room-enabled" <?php echo royal_setting('room_effect','1')==='1'?'checked':''; ?>> تفعيل إعلان دخول المناصب</label></div><div class="setting_element"><p class="label">طريقة التكرار</p><select id="rt-room-mode" class="full_input"><option value="each" <?php echo royal_setting('room_mode','each')==='each'?'selected':''; ?>>مع كل انتقال مرصود</option><option value="interval" <?php echo royal_setting('room_mode','each')==='interval'?'selected':''; ?>>بعد فترة زمنية</option><option value="every_n" <?php echo royal_setting('room_mode','each')==='every_n'?'selected':''; ?>>كل عدد انتقالات</option><option value="once_room" <?php echo royal_setting('room_mode','each')==='once_room'?'selected':''; ?>>مرة واحدة لكل غرفة</option></select></div><div class="setting_element"><p class="label">الفترة بالثواني</p><input id="rt-room-interval" class="full_input" type="number" value="<?php echo rt_h(royal_setting('room_interval','3600')); ?>"></div><div class="setting_element"><p class="label">عدد الانتقالات</p><input id="rt-room-every" class="full_input" type="number" value="<?php echo rt_h(royal_setting('room_every_n','3')); ?>"></div></div>
    <?php foreach(array('king'=>'الملك / الملكة','minister'=>'الوزير','prince'=>'الأمير') as $rk=>$rl){ ?><div class="setting_element"><p class="label">رسالة دخول <?php echo $rl; ?> (استخدم %user% و%role%)</p><input id="rt-msg-<?php echo $rk; ?>" class="full_input" maxlength="180" value="<?php echo rt_h(royal_setting('msg_'.$rk,'')); ?>"></div><?php } ?>
    <button type="button" class="reg_button theme_btn tmargin10" onclick="rtSaveRoom()">حفظ إعدادات الغرف</button>
    <p class="sub_text tmargin10">هذه النسخة لا توفر hook لأحداث انتقال الغرف داخل الإضافات؛ عند إعداد مهمة النظام في INSTALL.txt يُفحص الانتقال كل دقيقة تقريبًا، ومن دونها لا يُفحص إلا عند فتح صفحة العرش أو لوحة الإدارة. قد يفوّت الفحص عدة انتقالات بين دورتين ولا يُدّعى أنه فوري.</p>
    <hr class="tmargin20 bmargin20">
    <h3 class="bold">الأيقونات والإطارات</h3>
    <div class="rt-asset-grid"><?php foreach(array('king_icon'=>'أيقونة الملك','queen_icon'=>'أيقونة الملكة','minister_icon'=>'أيقونة الوزير','prince_icon'=>'أيقونة الأمير','frame_king'=>'إطار الملك','frame_queen'=>'إطار الملكة','frame_minister'=>'إطار الوزير','frame_prince'=>'إطار الأمير') as $ak=>$al){$asset=null;foreach($assets as $a){if($a['asset_key']===$ak){$asset=$a;break;}} ?><div class="rt-asset-card"><b><?php echo $al; ?></b><?php if($asset){ ?><img src="files/uploads/<?php echo rt_h($asset['file_name']); ?>?v=<?php echo (int)$asset['created_at']; ?>" alt="<?php echo $al; ?>" style="max-width:90px;max-height:90px;object-fit:contain"><small><?php echo rt_h($asset['mime_type']); ?> · <?php echo number_format((int)$asset['file_size']); ?> بايت</small><?php } else { ?><small>لا يوجد أصل مخصص بعد.</small><?php } ?><form class="rt-upload" enctype="multipart/form-data" onsubmit="return rtUploadAsset(event,'<?php echo $ak; ?>')"><input type="file" accept="image/png,image/jpeg,image/webp,image/gif" required><button class="reg_button" type="submit">رفع / استبدال</button></form><?php if($asset){ ?><button class="reg_button" type="button" onclick="rtDeleteAsset('<?php echo $ak; ?>')">حذف الأصل المخصص</button><?php } ?></div><?php } ?></div>
    <p class="sub_text tmargin10">تُقبل صور PNG/JPEG/WebP/GIF حتى 2MB وبأبعاد لا تتجاوز 1600×1600 وتُخزن داخل مجلد الإضافة. تُستخدم أيقونات وإطارات المناصب في قسم «العرش الملكي» المضاف إلى قائمة المتصلين فقط، ولا تستبدل أصول الأعضاء أو قوالب الشات الأصلية.</p>
   </div>
   <div class="rt-panel" data-rt-panel="logs">
    <h3 class="bold">سجل الخزينة</h3><div class="rt-table-wrap"><table class="rt-table"><tr><th>الوقت</th><th>المنفذ</th><th>المستفيد</th><th>العملية</th><th>المورد</th><th>الكمية</th><th>النتيجة</th></tr><?php foreach($ledger as $l){ ?><tr><td><?php echo date('Y-m-d H:i',(int)$l['created_at']); ?></td><td><?php echo rt_h($l['actor_role']); ?></td><td><?php echo rt_h($l['recipient'] ?: '—'); ?></td><td><?php echo rt_h($l['operation']); ?></td><td><?php echo rt_h(rt_resource_name($l['resource'])); ?></td><td><?php echo number_format((int)$l['amount']); ?></td><td><?php echo rt_h($l['status']); ?></td></tr><?php } ?></table></div>
    <h3 class="bold tmargin20">نتائج آخر مسابقة</h3><div class="rt-table-wrap"><table class="rt-table"><tr><th>المركز</th><th>العضو</th><th>النقاط</th></tr><?php foreach($topResults as $r){ ?><tr><td><?php echo (int)$r['rank_no']; ?></td><td><?php echo rt_h($r['user_name'] ?: 'حساب غير متاح'); ?></td><td><?php echo number_format((int)$r['points']); ?></td></tr><?php } ?></table></div>
    <h3 class="bold tmargin20">سجل صرف الجوائز</h3><div class="rt-table-wrap"><table class="rt-table"><tr><th>المركز</th><th>العضو</th><th>المورد</th><th>الكمية</th><th>الحالة</th><th>الخطأ</th></tr><?php foreach($payouts as $p){ ?><tr><td><?php echo (int)$p['rank_no']; ?></td><td><?php echo rt_h($p['user_name'] ?: '—'); ?></td><td><?php echo rt_h(rt_resource_name($p['resource'])); ?></td><td><?php echo number_format((int)$p['amount']); ?></td><td><?php echo rt_h($p['status']); ?></td><td><?php echo rt_h($p['error_text']); ?></td></tr><?php } ?></table></div>
    <?php if($eventId){ ?><button class="reg_button theme_btn tmargin10" type="button" onclick="rtRetryPayouts(<?php echo $eventId; ?>)">إعادة محاولة الجوائز الفاشلة لهذه المسابقة</button><?php } ?>
    <h3 class="bold tmargin20">السجل الإداري والأحداث</h3><div class="rt-table-wrap"><table class="rt-table"><tr><th>الوقت</th><th>المنفذ</th><th>العملية</th><th>العضو/الهدف</th><th>التفاصيل</th></tr><?php foreach($audit as $a){ ?><tr><td><?php echo date('Y-m-d H:i',(int)$a['created_at']); ?></td><td><?php echo rt_h($a['user_name'] ?: 'النظام'); ?></td><td><?php echo rt_h($a['action_key']); ?></td><td><?php echo (int)$a['target_id']; ?></td><td><code><?php echo rt_h($a['details_json']); ?></code></td></tr><?php } ?></table></div>
   </div>
  </div>
 </div>
</div>
</div>
<style>
.rt-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:15px}.rt-tab{padding:9px 12px;border:1px solid #d8dce4;border-radius:10px;background:#f8f9fb;color:#283142;font-size:12px}.rt-tab.active{background:#263449;color:white;border-color:#263449}.rt-panel{display:none;padding:12px 0}.rt-panel.active{display:block}.rt-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px}.rt-stat,.rt-role-card,.rt-reward-card,.rt-asset-card{padding:12px;border:1px solid #dfe3ea;border-radius:12px;background:#fff;display:flex;flex-direction:column;gap:7px}.rt-stat span,.rt-asset-card small{font-size:11px;color:#667085}.rt-stat b{font-size:16px}.rt-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px}.rt-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.rt-source-row{padding:11px;border-bottom:1px solid #edf0f4;font-size:13px}.rt-source-row input{margin-left:7px}.rt-source-row em{display:block;color:#a45f10;font-size:11px;margin:5px 22px 0 0;font-style:normal}.rt-role-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px}.rt-role-card b,.rt-reward-card b,.rt-asset-card b{font-size:13px}.rt-role-card span{font-size:12px}.rt-reward-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}.rt-reward-card select,.rt-reward-card input[type=number]{border:1px solid #d7dce5;border-radius:7px;padding:7px;max-width:100%}.rt-asset-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:10px}.rt-upload{display:flex;flex-direction:column;gap:6px}.rt-table-wrap{overflow:auto;max-width:100%}.rt-table{border-collapse:collapse;width:100%;font-size:11px;min-width:600px}.rt-table td,.rt-table th{padding:8px;border-bottom:1px solid #e7eaf0;text-align:right}.rt-table th{background:#f4f6f9}.rt-panel .sub_text{line-height:1.7}
</style>
<script>
(function(){
 const api='addons/royal_throne/system/api.php';
 function send(action,data){return $.ajax({url:api,type:'POST',dataType:'json',data:Object.assign({token:utk,action:action},data||{})}).done(function(r){if(r&&r.ok){callSuccess(r.message||system.saved);}else{callError((r&&r.message)||system.error);}}).fail(function(){callError(system.error);});}
 document.querySelectorAll('[data-rt-tab]').forEach(function(btn){btn.addEventListener('click',function(){document.querySelectorAll('[data-rt-tab]').forEach(x=>x.classList.remove('active'));document.querySelectorAll('[data-rt-panel]').forEach(x=>x.classList.remove('active'));btn.classList.add('active');var panel=document.querySelector('[data-rt-panel="'+btn.dataset.rtTab+'"]');if(panel)panel.classList.add('active');});});
 window.rtToggleEnabled=function(enabled){if(confirm(enabled?'تفعيل وظائف العرش الملكي لجميع الأعضاء؟':'تعطيل واجهة العرش ومزامنته وعملياته؟'))send('owner_set_enabled',{enabled:enabled}).done(function(r){if(r&&r.ok)location.reload();});};
 window.rtStartEvent=function(){var raw=document.getElementById('rt-start-at').value;var start=raw?Math.floor(new Date(raw).getTime()/1000):Math.floor(Date.now()/1000);var dur=parseInt(document.getElementById('rt-duration').value||'1440',10);if(!confirm('بدء المسابقة وحجز موارد الجوائز؟'))return;send('owner_start_event',{theme_id:document.getElementById('rt-theme').value,starts_at:start,duration_minutes:dur}).done(function(r){if(r&&r.ok){location.reload();}});};
 window.rtSetTheme=function(){send('owner_set_theme',{theme_id:document.getElementById('rt-theme').value}).done(function(r){if(r&&r.ok)location.reload();});};
 window.rtEndEvent=function(){if(confirm('إنهاء المسابقة الآن وإغلاق تسجيل النقاط وبدء التتويج؟'))send('owner_end_event').done(function(r){if(r&&r.ok)location.reload();});};
 window.rtAssignRole=function(){send('owner_assign_role',{role:document.getElementById('rt-role').value,username:document.getElementById('rt-role-user').value,duration_days:document.getElementById('rt-role-days').value}).done(function(r){if(r&&r.ok)location.reload();});};
 window.rtEndRole=function(role){if(confirm('إنهاء هذا المنصب وسحب صلاحيات صاحبه؟'))send('owner_end_role',{role:role}).done(function(r){if(r&&r.ok)location.reload();});};
 window.rtSaveSources=function(){send('owner_save_sources',{source_message:document.getElementById('rt-source-message').checked?1:0,source_profile_like:document.getElementById('rt-source-profile-like').checked?1:0,source_news_comment:document.getElementById('rt-source-news-comment').checked?1:0,source_news_reaction:document.getElementById('rt-source-news-reaction').checked?1:0});};
 window.rtSaveRewards=function(){var f=document.getElementById('rt-rewards-form');var d={};new FormData(f).forEach((v,k)=>d[k]=v);f.querySelectorAll('input[type=checkbox]').forEach(x=>{if(x.checked)d[x.name]='1';});send('owner_save_rewards',d);};
 window.rtSaveRates=function(){send('owner_save_rates',{gold_rate:document.getElementById('rt-gold-rate').value,ruby_rate:document.getElementById('rt-ruby-rate').value,level_rate:document.getElementById('rt-level-rate').value});};
 window.rtAdjustTreasury=function(){var qty=document.getElementById('rt-adjust-amount').value;var resource=document.getElementById('rt-adjust-resource').value;var direction=document.getElementById('rt-adjust-direction').value;var fingerprint=[resource,direction,qty].join('|');if(!confirm('تأكيد تعديل رصيد الخزينة؟'))return;window.rtAdjustRequest=window.rtAdjustRequest||{};if(window.rtAdjustRequest.fingerprint!==fingerprint){window.rtAdjustRequest={fingerprint:fingerprint,key:(window.crypto&&crypto.randomUUID)?crypto.randomUUID().replace(/-/g,''):'rt'+Date.now()+Math.random().toString(36).slice(2)};}send('owner_treasury_adjust',{resource:resource,direction:direction,amount:qty,request_key:window.rtAdjustRequest.key}).done(function(r){if(r&&r.ok){window.rtAdjustRequest=null;location.reload();}});};
 window.rtSaveRoom=function(){var d={room_mode:document.getElementById('rt-room-mode').value,room_interval:document.getElementById('rt-room-interval').value,room_every_n:document.getElementById('rt-room-every').value,room_effect:document.getElementById('rt-room-enabled').checked?1:0};['king','minister','prince'].forEach(k=>d['msg_'+k]=document.getElementById('rt-msg-'+k).value);send('owner_save_room',d);};
 window.rtUploadAsset=function(e,key){e.preventDefault();var input=e.target.querySelector('input[type=file]');if(!input.files.length)return false;var fd=new FormData();fd.append('token',utk);fd.append('action','owner_upload_asset');fd.append('asset_key',key);fd.append('asset_file',input.files[0]);$.ajax({url:api,type:'POST',data:fd,processData:false,contentType:false,dataType:'json'}).done(function(r){if(r&&r.ok){callSuccess(r.message);location.reload();}else callError((r&&r.message)||system.error);}).fail(function(){callError(system.error);});return false;};
 window.rtDeleteAsset=function(key){if(confirm('حذف هذا الأصل المخصص؟'))send('owner_delete_asset',{asset_key:key}).done(function(r){if(r&&r.ok)location.reload();});};
 window.rtRetryPayouts=function(eventId){if(confirm('إعادة حجز وصرف المكافآت الفاشلة؟'))send('owner_retry_payouts',{event_id:eventId}).done(function(r){if(r&&r.ok)location.reload();});};
})();
</script>
