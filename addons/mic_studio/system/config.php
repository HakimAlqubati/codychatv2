<?php
$load_addons = 'mic_studio';
require(__DIR__ . '/../../../system/config_addons.php');
require(__DIR__ . '/functions.php');
if(!canManageAddons()){ die(); }
$cfg=micx_global();
if(!micx_can_edit_admin()){ die(); }
$rooms=array();
$get=$mysqli->query("SELECT room_id,room_name FROM boom_rooms ORDER BY room_name ASC");
if($get){ while($r=$get->fetch_assoc()) $rooms[]=$r; }
$rankOptions=rankList(0);
$permissions=array(
 'can_moderate_mute'=>'كتم المتحدثين','can_moderate_unmute'=>'إلغاء كتم المتحدثين',
 'can_demote'=>'إنزال المتحدث إلى المستمعين','can_kick_speaker'=>'الطرد من المايك','can_kick_listener'=>'طرد المستمع',
 'can_restrict'=>'تقييد الأعضاء','can_unrestrict'=>'إلغاء التقييد',
 'can_view_window'=>'إظهار نافذة المايكات لهذه الرتبة','can_speak'=>'السماح بدخول مقاعد المتحدثين','can_join_listeners'=>'السماح بدخول قائمة المستمعين',
 'can_pause_mic'=>'إيقاف مايك عضو مؤقتاً','can_resume_mic'=>'استعادة مايك عضو','can_upload_music'=>'رفع الموسيقى وتشغيلها تلقائياً',
 'can_play_music'=>'تشغيل الموسيقى','can_stop_music'=>'إيقاف الموسيقى فقط','can_delete_music'=>'حذف ملفات الموسيقى',
 'can_grant_mute'=>'السماح لهذه الرتبة بمنح صلاحية الكتم المؤقت للمتحدثين','can_grant_kick'=>'السماح لهذه الرتبة بمنح صلاحية الطرد المؤقت للمتحدثين','can_grant_restrict'=>'السماح لهذه الرتبة بمنح صلاحية التقييد المؤقت للمتحدثين','can_edit_settings'=>'تعديل إعدادات الإضافة'
);
?>
<link rel="stylesheet" href="addons/mic_studio/files/admin.css?v=1.0.6">
<div id="ccmx-admin" data-api="addons/mic_studio/system/api.php" data-token="<?php echo htmlspecialchars(setToken(),ENT_QUOTES,'UTF-8'); ?>" data-can-unrestrict="<?php echo micx_can('can_unrestrict')?'1':'0'; ?>">
  <div class="ccmx-admin-head">
    <div><h2>لوحة تحكم المايكات المستقلة</h2><p>إعداد مستقل عن اتصال CodyChat الصوتي الأصلي.</p></div>
    <span class="ccmx-admin-tag">Mic Studio 1.0.6 · CodyChat 11</span>
  </div>
  <nav class="ccmx-admin-tabs" aria-label="أقسام الإدارة">
    <button class="active" data-tab="overview">الرئيسية</button>
    <button data-tab="general">الإعدادات العامة</button>
    <button data-tab="rooms">إدارة الرومات</button>
    <button data-tab="seats">المقاعد والمستمعون</button>
    <button data-tab="design">التصميم والمقاسات</button>
    <button data-tab="audio">الصوت والاتصال</button>
    <button data-tab="permissions">الصلاحيات</button>
    <button data-tab="music">الموسيقى</button>
    <button data-tab="security">الحماية والحالة</button>
  </nav>
  <div class="ccmx-admin-feedback" role="status" aria-live="polite"><span id="adminStatus"></span></div>

  <section class="ccmx-tab active" id="ccmx-tab-overview">
    <div class="ccmx-stat-grid">
      <div class="ccmx-stat"><span>الرومات المفعلة</span><strong id="statRooms">—</strong></div>
      <div class="ccmx-stat"><span>الجلسات النشطة</span><strong id="statSessions">—</strong></div>
      <div class="ccmx-stat"><span>المتحدثون</span><strong id="statSpeakers">—</strong></div>
      <div class="ccmx-stat"><span>المستمعون</span><strong id="statListeners">—</strong></div>
      <div class="ccmx-stat"><span>المقيدون</span><strong id="statRestricted">—</strong></div>
    </div>
    <div class="ccmx-admin-note"><strong>حالة التشغيل:</strong> يجب نشر خدمة LiveKit على خادم يدعم Docker واسم نطاق وشهادة TLS ومنافذ WebRTC، ثم تثبيت بياناتها في المسار الآمن <code>/etc/mic-studio/livekit.php</code>. لا تُحفظ المفاتيح السرية في قاعدة البيانات أو المتصفح. شغّل service/deploy-livekit.sh على خادم الصوت؛ سيضع ملفات التشغيل خارج مجلد الإضافات العام ويولد المفاتيح تلقائياً.</div>
    <div class="ccmx-admin-actions"><button type="button" class="ccmx-primary" id="refreshSnapshot">تحديث الإحصائيات</button></div>
  </section>

  <section class="ccmx-tab" id="ccmx-tab-general">
    <div class="ccmx-admin-grid">
      <label class="ccmx-admin-field ccmx-toggle"><span>تفعيل إضافة المايكات</span><input id="global_enabled" type="checkbox" <?php echo !empty($cfg['global_enabled'])?'checked':''; ?>></label>
      <label class="ccmx-admin-field ccmx-toggle"><span>تشغيل خدمة الصوت المستقلة</span><input id="service_enabled" type="checkbox" <?php echo !empty($cfg['service_enabled'])?'checked':''; ?>></label>
      <label class="ccmx-admin-field"><span>نطاق تفعيل الرومات</span><select id="room_scope"><option value="selected" <?php echo $cfg['room_scope']==='selected'?'selected':''; ?>>الرومات المحددة فقط</option><option value="all" <?php echo $cfg['room_scope']==='all'?'selected':''; ?>>كل الرومات افتراضياً</option></select></label>
      <label class="ccmx-admin-field ccmx-toggle"><span>إظهار النافذة عند دخول الروم</span><input id="show_on_enter" type="checkbox" <?php echo !empty($cfg['show_on_enter'])?'checked':''; ?>></label>
      <label class="ccmx-admin-field ccmx-toggle"><span>السماح بالصعود إلى مقاعد المتحدثين</span><input id="speaker_join_enabled" type="checkbox" <?php echo !empty($cfg['speaker_join_enabled'])?'checked':''; ?>></label>
      <label class="ccmx-admin-field ccmx-toggle"><span>السماح بدخول قائمة المستمعين</span><input id="listener_join_enabled" type="checkbox" <?php echo !empty($cfg['listener_join_enabled'])?'checked':''; ?>></label>
      <label class="ccmx-admin-field"><span>الحد الافتراضي للمقاعد (1–100)</span><input id="seat_limit" type="number" min="1" max="100" value="<?php echo (int)$cfg['seat_limit']; ?>"></label>
      <label class="ccmx-admin-field"><span>الحد الافتراضي للمستمعين (1–100)</span><input id="listener_limit" type="number" min="1" max="100" value="<?php echo (int)$cfg['listener_limit']; ?>"></label>
    </div>
    <div class="ccmx-admin-actions"><button class="ccmx-primary" id="saveGeneral" type="button">حفظ الإعدادات العامة</button></div>
  </section>

  <section class="ccmx-tab" id="ccmx-tab-rooms">
    <p class="ccmx-admin-help">كل روم يملك جلسة ومعرف قناة مستقلين. إيقاف روم لا يوقف الجلسات في بقية الرومات.</p>
    <div class="ccmx-room-list" id="roomList">
      <?php foreach($rooms as $r): $rs=micx_room_row((int)$r['room_id']); ?>
      <div class="ccmx-room-row" data-room="<?php echo (int)$r['room_id']; ?>">
        <div class="ccmx-room-name"><strong><?php echo htmlspecialchars($r['room_name'],ENT_QUOTES,'UTF-8'); ?></strong><small>ID: <?php echo (int)$r['room_id']; ?></small></div>
        <label><input class="room-enabled" type="checkbox" <?php echo ($rs && (int)$rs['enabled']===1) || (!$rs && $cfg['room_scope']==='all')?'checked':''; ?>> تفعيل</label>
        <label><input class="room-show" type="checkbox" <?php echo !$rs || (int)$rs['show_on_enter']===1?'checked':''; ?>> إظهار تلقائي</label>
        <label>المستمعون <input class="room-listeners" type="number" min="1" max="100" value="<?php echo (int)($rs['listener_limit'] ?? $cfg['listener_limit']); ?>"></label>
        <label>جمهور الموسيقى <select class="room-music-audience"><option value="all" <?php echo ($rs['music_audience'] ?? $cfg['music_audience'])==='all'?'selected':''; ?>>كل الروم</option><option value="listeners" <?php echo ($rs['music_audience'] ?? $cfg['music_audience'])==='listeners'?'selected':''; ?>>المستمعون</option><option value="members" <?php echo ($rs['music_audience'] ?? $cfg['music_audience'])==='members'?'selected':''; ?>>المتحدثون والمستمعون</option><option value="speakers" <?php echo ($rs['music_audience'] ?? $cfg['music_audience'])==='speakers'?'selected':''; ?>>المتحدثون فقط</option></select></label>
        <button type="button" class="ccmx-save-room">حفظ الروم</button>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="ccmx-tab" id="ccmx-tab-seats">
    <div class="ccmx-admin-grid">
      <label class="ccmx-admin-field"><span>الروم</span><select id="seatRoom"><option value="">اختر رومًا مفعلاً</option><?php foreach($rooms as $r): ?><option value="<?php echo (int)$r['room_id']; ?>"><?php echo htmlspecialchars($r['room_name'],ENT_QUOTES,'UTF-8'); ?></option><?php endforeach; ?></select></label>
      <label class="ccmx-admin-field"><span>عدد المقاعد لعرضها</span><input id="seatEditorCount" type="number" min="1" max="100" value="20"></label>
    </div>
    <div id="seatEditor" class="ccmx-seat-editor"><div class="ccmx-admin-note">اختر الروم لتفعيل كل مقعد أو تعطيله أو قفله وحجزه وتغيير اسمه وترتيبه.</div></div>
    <div class="ccmx-admin-actions"><button type="button" id="saveSeats" class="ccmx-primary">حفظ المقاعد</button></div>
    <p class="ccmx-admin-help">لا يسمح الخادم بتعطيل مقعد مشغول أو تقليل العدد إلى ما دون آخر مقعد مشغول. انقل العضو أو أنزله أولاً.</p>
  </section>

  <section class="ccmx-tab" id="ccmx-tab-design">
    <div class="ccmx-admin-grid">
      <label class="ccmx-admin-field"><span>عرض البطاقة (px)</span><input data-visual="width" type="number" min="260" max="520" value="<?php echo (int)$cfg['visual']['width']; ?>"></label>
      <label class="ccmx-admin-field"><span>المسافة من أعلى الشريط العلوي (px)</span><input data-visual="top" type="number" min="50" max="500" value="<?php echo (int)$cfg['visual']['top']; ?>"></label>
      <label class="ccmx-admin-field"><span>المسافة من اليمين (px)</span><input data-visual="right" type="number" min="0" max="1000" value="<?php echo (int)$cfg['visual']['right']; ?>"></label>
      <label class="ccmx-admin-field"><span>إزاحة النافذة الصغيرة من اليمين (px)</span><input data-visual="miniRight" type="number" min="0" max="1000" value="<?php echo (int)$cfg['visual']['miniRight']; ?>"></label>
      <label class="ccmx-admin-field"><span>استدارة البطاقة (px)</span><input data-visual="cardRadius" type="number" min="8" max="44" value="<?php echo (int)$cfg['visual']['cardRadius']; ?>"></label>
      <label class="ccmx-admin-field"><span>حجم المقعد (px)</span><input data-visual="seatSize" type="number" min="32" max="64" value="<?php echo (int)$cfg['visual']['seatSize']; ?>"></label>
      <label class="ccmx-admin-field"><span>حجم أزرار التحكم (px)</span><input data-visual="controlSize" type="number" min="24" max="44" value="<?php echo (int)$cfg['visual']['controlSize']; ?>"></label>
      <label class="ccmx-admin-field"><span>التمويه داخل البطاقة</span><input data-visual="blur" type="number" min="0" max="30" value="<?php echo (int)$cfg['visual']['blur']; ?>"></label>
      <label class="ccmx-admin-field"><span>شفافية البطاقة (%)</span><input data-visual="opacity" type="number" min="30" max="100" value="<?php echo (int)$cfg['visual']['opacity']; ?>"></label>
      <label class="ccmx-admin-field"><span>ارتفاع شريط الموسيقى (px)</span><input data-visual="musicBarHeight" type="number" min="28" max="70" value="<?php echo (int)($cfg['visual']['musicBarHeight'] ?? 36); ?>"></label>
      <label class="ccmx-admin-field"><span>ارتفاع بطاقة إيقاف المايك (px)</span><input data-visual="pauseBannerHeight" type="number" min="28" max="70" value="<?php echo (int)($cfg['visual']['pauseBannerHeight'] ?? 34); ?>"></label>
      <label class="ccmx-admin-field ccmx-toggle"><span>تفعيل النبض والحركات البصرية</span><input data-visual="pulse_enabled" type="checkbox" <?php echo !empty($cfg['visual']['pulse_enabled'])?'checked':''; ?>></label>
      <label class="ccmx-admin-field"><span>قوة النبض</span><select data-visual="pulse_strength"><option value="low" <?php echo ($cfg['visual']['pulse_strength']??'low')==='low'?'selected':''; ?>>خفيف</option><option value="strong" <?php echo ($cfg['visual']['pulse_strength']??'low')==='strong'?'selected':''; ?>>قوي</option></select></label>
      <label class="ccmx-admin-field"><span>سرعة النبض</span><select data-visual="pulse_speed"><option value="slow" <?php echo ($cfg['visual']['pulse_speed']??'slow')==='slow'?'selected':''; ?>>بطيء</option><option value="normal" <?php echo ($cfg['visual']['pulse_speed']??'slow')==='normal'?'selected':''; ?>>متوسط</option><option value="fast" <?php echo ($cfg['visual']['pulse_speed']??'slow')==='fast'?'selected':''; ?>>سريع</option></select></label>
      <?php foreach(array('primary'=>'الأزرق الملكي','violet'=>'البنفسجي','dark'=>'الداكن','blue'=>'الأزرق المساند','accent'=>'البنفسجي المضيء') as $k=>$label): ?>
      <label class="ccmx-admin-field ccmx-color-field"><span><?php echo $label; ?></span><input data-visual="<?php echo $k; ?>" type="color" value="<?php echo htmlspecialchars($cfg['visual'][$k],ENT_QUOTES,'UTF-8'); ?>"></label>
      <?php endforeach; ?>
    </div>
    <div class="ccmx-admin-note">هذه القيم تنطبق على بطاقة المايكات فقط؛ لا يتم تغيير خلفية body أو خلفية الشات أو تخطيط الرسائل.</div>
    <div class="ccmx-admin-subhead">النصوص الأساسية للواجهة</div>
    <div class="ccmx-admin-grid">
      <label class="ccmx-admin-field"><span>عنوان نافذة المايكات</span><input id="textTitle" maxlength="40" value="<?php echo htmlspecialchars($cfg['texts']['title'] ?? 'المايكات',ENT_QUOTES,'UTF-8'); ?>"></label>
      <label class="ccmx-admin-field"><span>اسم قسم المستمعين</span><input id="textListeners" maxlength="40" value="<?php echo htmlspecialchars($cfg['texts']['listeners'] ?? 'المستمعون',ENT_QUOTES,'UTF-8'); ?>"></label>
      <label class="ccmx-admin-field"><span>اسم قسم المتحدثين</span><input id="textSpeakers" maxlength="40" value="<?php echo htmlspecialchars($cfg['texts']['speakers'] ?? 'المتصلون',ENT_QUOTES,'UTF-8'); ?>"></label>
    </div>
    <div class="ccmx-admin-actions"><button type="button" id="saveDesign" class="ccmx-primary">حفظ المظهر والمقاسات</button><button type="button" id="resetDesign" class="ccmx-secondary">استعادة القيم المرجعية</button><button type="button" id="saveTexts" class="ccmx-secondary">حفظ النصوص الأساسية</button></div>
  </section>

  <section class="ccmx-tab" id="ccmx-tab-audio">
    <div class="ccmx-admin-grid">
      <label class="ccmx-admin-field"><span>ملف الصوت</span><select id="audioProfile"><option value="high" <?php echo $cfg['audio']['profile']==='high'?'selected':''; ?>>جودة مرتفعة</option><option value="balanced" <?php echo $cfg['audio']['profile']==='balanced'?'selected':''; ?>>متوازن</option><option value="adaptive" <?php echo $cfg['audio']['profile']==='adaptive'?'selected':''; ?>>متكيف</option></select></label>
      <label class="ccmx-admin-field ccmx-toggle"><span>معالجة الصدى (حسب الجهاز)</span><input id="echoCancellation" type="checkbox" <?php echo !empty($cfg['audio']['echoCancellation'])?'checked':''; ?>></label>
      <label class="ccmx-admin-field ccmx-toggle"><span>تقليل الضوضاء (حسب المتصفح)</span><input id="noiseSuppression" type="checkbox" <?php echo !empty($cfg['audio']['noiseSuppression'])?'checked':''; ?>></label>
      <label class="ccmx-admin-field ccmx-toggle"><span>التحكم التلقائي بمستوى الصوت</span><input id="autoGainControl" type="checkbox" <?php echo !empty($cfg['audio']['autoGainControl'])?'checked':''; ?>></label>
    </div>
    <div class="ccmx-admin-note">جودة الاتصال النهائية تتأثر بالمتصفح والشبكة وخادم SFU. لا توجد في هذه النسخة قياسات RTCP كاملة أو لوحة خسارة الحزم والتأخير.</div>
    <div class="ccmx-admin-actions"><button type="button" id="saveAudio" class="ccmx-primary">حفظ إعدادات الصوت</button></div>
  </section>

  <section class="ccmx-tab" id="ccmx-tab-permissions">
    <p class="ccmx-admin-help">الظهور لا يمنح حق الصعود أو الاستماع تلقائياً. اترك خياري الصعود ودخول المستمعين مغلقين للرتب التي لا تريد منحها هذه الصلاحيات.</p>
    <div class="ccmx-admin-grid"><label class="ccmx-admin-field"><span>الرتبة</span><select id="permissionRank"><?php echo $rankOptions; ?></select></label></div>
    <div class="ccmx-permission-grid" id="permissionGrid">
      <?php foreach($permissions as $key=>$label): ?><label><input type="checkbox" data-permission="<?php echo $key; ?>"><span><?php echo $label; ?></span></label><?php endforeach; ?>
    </div>
    <div class="ccmx-admin-note">يفحص الخادم الإذن في كل طلب، ولا يعتبر إخفاء الأزرار حماية. ولا يسمح بتنفيذ إجراء على رتبة مساوية أو أعلى من رتبة المنفذ.</div>
    <div class="ccmx-admin-actions"><button type="button" id="savePermissions" class="ccmx-primary">حفظ صلاحيات الرتبة</button></div>
  </section>

  <section class="ccmx-tab" id="ccmx-tab-music">
    <div class="ccmx-admin-grid">
      <label class="ccmx-admin-field"><span>جمهور الموسيقى</span><select id="musicAudience"><option value="all" <?php echo $cfg['music_audience']==='all'?'selected':''; ?>>جميع أعضاء الروم (موسيقى فقط)</option><option value="listeners" <?php echo $cfg['music_audience']==='listeners'?'selected':''; ?>>المستمعون فقط</option><option value="members" <?php echo $cfg['music_audience']==='members'?'selected':''; ?>>المتحدثون والمستمعون فقط</option><option value="speakers" <?php echo $cfg['music_audience']==='speakers'?'selected':''; ?>>المتحدثون فقط</option></select></label>
      <label class="ccmx-admin-field"><span>الحد الأعلى للملف (MB)</span><input id="musicMaxSize" type="number" min="1" max="100" value="<?php echo (int)$cfg['max_upload_mb']; ?>"></label>
    </div>
    <div class="ccmx-admin-note">تُبث الموسيقى في غرفة LiveKit منفصلة عن غرفة أصوات الأعضاء. عندما يكون الجمهور «كل أعضاء الروم» يصدر الخادم تذكرة موسيقى فقط للعضو حتى لو لم ينضم لقائمة المايكات.</div>
    <div class="ccmx-admin-actions"><button type="button" id="saveMusic" class="ccmx-primary">حفظ إعدادات الموسيقى</button></div>
  </section>

  <section class="ccmx-tab" id="ccmx-tab-security">
    <div class="ccmx-health-row"><span>جاهزية LiveKit والمصادقة</span><strong id="serviceReadiness">يتم الفحص…</strong></div><div class="ccmx-health-row"><span>استجابة HTTP</span><strong id="serviceHttpStatus">—</strong></div><div class="ccmx-health-row"><span>غرف LiveKit النشطة</span><strong id="serviceRoomCount">—</strong></div><div class="ccmx-health-row"><span>قنوات صوت المتحدثين</span><strong id="serviceVoiceRoomCount">—</strong></div><div class="ccmx-health-row"><span>قنوات الموسيقى</span><strong id="serviceMusicRoomCount">—</strong></div><div class="ccmx-health-row"><span>المشاركون داخل LiveKit</span><strong id="serviceParticipantCount">—</strong></div><div class="ccmx-admin-actions"><button class="ccmx-primary" type="button" id="testLiveKit">اختبار اتصال LiveKit الآن</button></div>
    <div class="ccmx-admin-note">لا تُعرض مفاتيح LiveKit السرية هنا ولا تُرسل للمتصفح. يقرأها الخادم من /etc/mic-studio/livekit.php أو من متغيرات البيئة MIC_STUDIO_LIVEKIT_URL و MIC_STUDIO_LIVEKIT_API_KEY و MIC_STUDIO_LIVEKIT_API_SECRET.</div>
    <div class="ccmx-health-row"><span>التكامل الصوتي الأصلي في CodyChat</span><strong>غير مستخدم بواسطة الإضافة</strong></div><div class="ccmx-admin-note">تُسجل عمليات الإضافة الإدارية في سجلات النظام الأصلية داخل لوحة CodyChat؛ لا توجد شاشة سجلات مكررة داخل Mic Studio.</div>
    <div class="ccmx-admin-subhead">المقيدون في الرومات</div>
    <div class="ccmx-admin-grid">
      <label class="ccmx-admin-field"><span>الروم</span><select id="restrictionRoom"><option value="">اختر الروم</option><?php foreach($rooms as $r): ?><option value="<?php echo (int)$r['room_id']; ?>"><?php echo htmlspecialchars($r['room_name'],ENT_QUOTES,'UTF-8'); ?></option><?php endforeach; ?></select></label>
      <div class="ccmx-admin-actions"><button type="button" class="ccmx-secondary" id="loadRestrictions">عرض المقيدين</button></div>
    </div>
    <div id="restrictionList" class="ccmx-room-list"><p class="ccmx-admin-help">اختر رومًا لعرض القيود الفعالة. يتم استخدام جدول القيود الحالي وسجل CodyChat الأصلي؛ لا ينشأ جدول سجل جديد.</p></div>
    <div class="ccmx-health-row"><span>تخزين الملفات</span><strong>مجلد مستقل محمي داخل الإضافة</strong></div>
    <div class="ccmx-health-row"><span>الاختبارات</span><strong>يلزم تنفيذها على خادمك قبل الإنتاج</strong></div>
  </section>
</div>
<script data-cfasync="false">
(function(){
  var root=document.getElementById('ccmx-admin');if(!root||root.dataset.ready==='1')return;root.dataset.ready='1';
  var apiUrl=root.dataset.api, token=root.dataset.token;
  var call=function(op,params){var body=new URLSearchParams({token:token,op:op});Object.keys(params||{}).forEach(function(k){body.set(k,typeof params[k]==='object'?JSON.stringify(params[k]):String(params[k]));});return fetch(apiUrl,{method:'POST',body:body,credentials:'same-origin',cache:'no-store'}).then(function(r){return r.json();}).then(function(x){if(!x||!x.ok)throw new Error(x&&x.message?x.message:'حدث خطأ');return x.data||{};});};
  var status=function(t,bad){var n=root.querySelector('#adminStatus');if(n){n.textContent=t||'';n.classList.toggle('bad',!!bad);}};
  root.querySelectorAll('[data-tab]').forEach(function(b){b.addEventListener('click',function(){root.querySelectorAll('[data-tab]').forEach(x=>x.classList.toggle('active',x===b));root.querySelectorAll('.ccmx-tab').forEach(x=>x.classList.toggle('active',x.id==='ccmx-tab-'+b.dataset.tab));});});
  function showHealth(h){h=h||{};var ready=root.querySelector('#serviceReadiness'),http=root.querySelector('#serviceHttpStatus'),rooms=root.querySelector('#serviceRoomCount'),voice=root.querySelector('#serviceVoiceRoomCount'),music=root.querySelector('#serviceMusicRoomCount'),participants=root.querySelector('#serviceParticipantCount');if(ready)ready.textContent=(h.endpoint_ready&&h.api_authenticated)?'متصل ومصادق':(h.endpoint_ready?'وصل الخادم؛ فشلت المصادقة':(h.configured?'غير متاح':'الإعدادات غير مكتملة'));if(http)http.textContent=h.http_status||'—';if(rooms)rooms.textContent=Number(h.active_rooms||0);if(voice)voice.textContent=Number(h.voice_rooms||0);if(music)music.textContent=Number(h.music_rooms||0);if(participants)participants.textContent=Number(h.active_participants||0);if(h.message)status(h.message,!h.api_authenticated);}
  function snapshot(){return call('admin_snapshot').then(function(d){var s=d.stats||{};['Rooms','Sessions','Speakers','Listeners','Restricted'].forEach(function(k){var map={Rooms:'rooms',Sessions:'sessions',Speakers:'speakers',Listeners:'listeners',Restricted:'restricted'};var n=root.querySelector('#stat'+k);if(n)n.textContent=s[map[k]]||0;});showHealth(d.service_health||{});loadPermission(d.permissions||{});});}
  function saveGlobal(partial){return call('save_global',{config:partial||{}});}
  function generalConfig(){return {global_enabled:root.querySelector('#global_enabled').checked,service_enabled:root.querySelector('#service_enabled').checked,room_scope:root.querySelector('#room_scope').value,show_on_enter:root.querySelector('#show_on_enter').checked,speaker_join_enabled:root.querySelector('#speaker_join_enabled').checked,listener_join_enabled:root.querySelector('#listener_join_enabled').checked,seat_limit:Number(root.querySelector('#seat_limit').value),listener_limit:Number(root.querySelector('#listener_limit').value)};}
  root.querySelector('#saveGeneral').onclick=function(){saveGlobal(generalConfig()).then(()=>status('تم حفظ الإعدادات العامة فقط.')).catch(e=>status(e.message,true));};
  root.querySelectorAll('.ccmx-save-room').forEach(function(btn){btn.onclick=function(){var row=btn.closest('.ccmx-room-row');call('save_room',{room:row.dataset.room,enabled:row.querySelector('.room-enabled').checked?1:0,show_on_enter:row.querySelector('.room-show').checked?1:0,listener_limit:Number(row.querySelector('.room-listeners').value),music_audience:row.querySelector('.room-music-audience').value}).then(()=>status('تم حفظ إعداد الروم.')).catch(e=>status(e.message,true));};});
  var seatRoom=root.querySelector('#seatRoom'),seatCount=root.querySelector('#seatEditorCount'),seatData={};
  function buildSeats(){var n=Math.max(1,Math.min(100,Number(seatCount.value)||20));var box=root.querySelector('#seatEditor');box.innerHTML='';for(var i=1;i<=n;i++){var saved=seatData[i]||{};var row=document.createElement('div');row.className='ccmx-seat-row';row.dataset.seat=i;row.innerHTML='<strong>مقعد '+i+'</strong><label><input class="seat-active" type="checkbox" '+(saved.enabled===undefined||Number(saved.enabled)===1?'checked':'')+'> مفعل</label><label><input class="seat-locked" type="checkbox" '+(Number(saved.locked)===1?'checked':'')+'> مقفل 🔒</label><input class="seat-label" maxlength="80" placeholder="اسم المقعد" value="'+safe(saved.label || ('مايك '+i))+'"><input class="seat-reserve" type="number" min="0" placeholder="معرف العضو للحجز (اختياري)" value="'+Number(saved.reserved_user_id||0)+'"><span>ترتيب <input class="seat-order" type="number" min="1" max="100" value="'+Number(saved.sort_order||i)+'"></span>';box.appendChild(row);}}
  function loadSeatRoom(){var room=Number(seatRoom.value);if(!room){seatData={};buildSeats();return;}call('admin_seats',{room:room}).then(function(d){seatData=d.seats||{};seatCount.value=d.seat_limit||20;buildSeats();status(d.enabled?'تم تحميل إعدادات المقاعد المحفوظة.':'الروم غير مفعل حالياً؛ فعّله من تبويب الرومات أولاً.');}).catch(e=>status(e.message,true));}
  seatRoom.addEventListener('change',loadSeatRoom);seatCount.addEventListener('change',buildSeats);buildSeats();
  root.querySelector('#saveSeats').onclick=function(){
    var room=Number(seatRoom.value);if(!room)return status('اختر الروم أولاً.',true);
    var roomRow=root.querySelector('.ccmx-room-row[data-room="'+room+'"]');if(!roomRow)return status('تعذر العثور على إعدادات الروم.',true);
    if(!roomRow.querySelector('.room-enabled').checked)return status('فعّل المايكات في هذا الروم أولاً.',true);
    var count=Math.max(1,Math.min(100,Number(seatCount.value)||20));
    var seats=Array.from(root.querySelectorAll('.ccmx-seat-row')).map(function(r){return {seat_no:Number(r.dataset.seat),enabled:r.querySelector('.seat-active').checked,locked:r.querySelector('.seat-locked').checked,label:r.querySelector('.seat-label').value,reserved_user_id:Number(r.querySelector('.seat-reserve').value)||0,sort_order:Number(r.querySelector('.seat-order').value)||Number(r.dataset.seat)};});
    call('save_seats',{room:room,seat_limit:count,seats:seats})
      .then(()=>{status('تم حفظ عدد المقاعد وتفاصيلها فقط.');loadSeatRoom();})
      .catch(e=>status(e.message,true));
  };
  function readVisual(){var v={};root.querySelectorAll('[data-visual]').forEach(function(x){v[x.dataset.visual]=x.type==='checkbox'?x.checked:((x.type==='color'||x.tagName==='SELECT')?x.value:Number(x.value));});return v;}
  root.querySelector('#saveDesign').onclick=function(){saveGlobal({visual:readVisual()}).then(()=>status('تم حفظ المقاسات والألوان فقط.')).catch(e=>status(e.message,true));};
  root.querySelector('#saveTexts').onclick=function(){var texts={title:root.querySelector('#textTitle').value.trim(),listeners:root.querySelector('#textListeners').value.trim(),speakers:root.querySelector('#textSpeakers').value.trim()};if(Object.values(texts).some(x=>!x))return status('اكتب نصاً لكل حقل قبل الحفظ.',true);saveGlobal({texts:texts}).then(()=>status('تم حفظ النصوص الأساسية وتطبيقها في واجهة المايكات.')).catch(e=>status(e.message,true));};
  root.querySelector('#resetDesign').onclick=function(){var defaults={width:460,right:5,top:55,miniRight:5,cardRadius:26,seatSize:46,controlSize:31,blur:18,opacity:88,musicBarHeight:36,pauseBannerHeight:34,pulse_enabled:true,pulse_strength:'low',pulse_speed:'slow',primary:'#4f46e5',violet:'#7c3aed',dark:'#18142c',blue:'#2563eb',accent:'#a855f7'};root.querySelectorAll('[data-visual]').forEach(x=>{if(x.type==='checkbox')x.checked=defaults[x.dataset.visual];else x.value=defaults[x.dataset.visual];});};
  root.querySelector('#saveAudio').onclick=function(){var audio={echoCancellation:root.querySelector('#echoCancellation').checked,noiseSuppression:root.querySelector('#noiseSuppression').checked,autoGainControl:root.querySelector('#autoGainControl').checked,profile:root.querySelector('#audioProfile').value};saveGlobal({audio:audio}).then(()=>status('تم حفظ إعدادات الصوت؛ ستطبق على الاتصالات القائمة خلال دورة التحديث التالية.')).catch(e=>status(e.message,true));};
  root.querySelector('#saveMusic').onclick=function(){saveGlobal({music_audience:root.querySelector('#musicAudience').value,max_upload_mb:Number(root.querySelector('#musicMaxSize').value)}).then(()=>status('تم حفظ إعدادات الموسيقى فقط.')).catch(e=>status(e.message,true));};
  var rank=root.querySelector('#permissionRank');
  function loadPermission(map){var val=map[rank.value];if(!val){var r=Number(rank.value);val={can_view_window:true,can_speak:false,can_join_listeners:false,can_grant_mute:false,can_grant_kick:false,can_grant_restrict:false};if(r>=100)['can_speak','can_join_listeners','can_moderate_mute','can_moderate_unmute','can_pause_mic','can_resume_mic','can_demote','can_kick_speaker','can_kick_listener','can_restrict','can_unrestrict','can_upload_music','can_play_music','can_stop_music','can_delete_music','can_grant_mute','can_grant_kick','can_grant_restrict','can_edit_settings'].forEach(k=>val[k]=true);}root.querySelectorAll('[data-permission]').forEach(x=>x.checked=!!val[x.dataset.permission]);}
  rank.onchange=function(){snapshot().catch(e=>status(e.message,true));};
  root.querySelector('#savePermissions').onclick=function(){var p={};root.querySelectorAll('[data-permission]').forEach(x=>p[x.dataset.permission]=x.checked);call('save_permissions',{rank:Number(rank.value),permissions:p}).then(()=>status('تم حفظ صلاحيات الرتبة.')).catch(e=>status(e.message,true));};
  function safe(s){return String(s==null?'':s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
  var restrictionRoom=root.querySelector('#restrictionRoom'),restrictionList=root.querySelector('#restrictionList');
  function loadRestrictions(){var room=Number(restrictionRoom.value);if(!room){restrictionList.textContent='اختر الروم أولاً.';return;}restrictionList.textContent='جارٍ تحميل المقيدين…';call('admin_restrictions',{room:room}).then(function(d){restrictionList.innerHTML='';var rows=d.restrictions||[];if(!rows.length){restrictionList.textContent='لا توجد قيود فعالة في هذا الروم.';return;}rows.forEach(function(item){var row=document.createElement('div');row.className='ccmx-room-row';var info=document.createElement('div');info.className='ccmx-room-name';var name=document.createElement('strong');name.textContent=item.user_name+' · ID '+item.user_id;var meta=document.createElement('small');meta.textContent='السبب: '+(item.reason||'—')+' · المنفذ: '+item.actor_name+' · '+(item.expires_at?('ينتهي: '+new Date(item.expires_at*1000).toLocaleString()):'دائم');info.append(name,meta);row.appendChild(info);if(root.dataset.canUnrestrict==='1'){var action=document.createElement('button');action.type='button';action.className='ccmx-secondary';action.textContent='إلغاء التقييد';action.addEventListener('click',function(){if(!window.confirm('إلغاء تقييد '+item.user_name+' من هذا الروم؟'))return;action.disabled=true;call('unrestrict_member',{room:room,target:item.user_id}).then(function(){status('تم إلغاء التقييد.');loadRestrictions();}).catch(function(e){status(e.message,true);action.disabled=false;});});row.appendChild(action);}else{var denied=document.createElement('small');denied.textContent='لا تملك صلاحية إلغاء التقييد';row.appendChild(denied);}restrictionList.appendChild(row);});status('تم تحميل '+rows.length+' قيداً فعالاً.');}).catch(function(e){restrictionList.textContent=e.message;status(e.message,true);});}
  root.querySelector('#loadRestrictions').onclick=loadRestrictions;
  root.querySelector('#refreshSnapshot').onclick=function(){snapshot().then(()=>status('تم تحديث الإحصائيات وفحص خدمة الصوت.')).catch(e=>status(e.message,true));};
  root.querySelector('#testLiveKit').onclick=function(){var b=root.querySelector('#testLiveKit');b.disabled=true;b.textContent='جارٍ الفحص…';call('service_health').then(showHealth).catch(e=>status(e.message,true)).finally(()=>{b.disabled=false;b.textContent='اختبار اتصال LiveKit الآن';});};
  snapshot().catch(e=>status(e.message,true));
})();
</script>
