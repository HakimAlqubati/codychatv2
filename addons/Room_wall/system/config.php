<?php
$load_addons = 'Room_wall';
require_once('../../../system/config_addons.php');
if(!canManageAddons()) die();
$s = rwsSettings();
function rwsAdminSelect($value){ return listRank((int)$value); }
function rwsChecked($v){ return !empty($v) ? 'checked' : ''; }
function rwsNum($v,$min=0,$max=999){ return max($min,min($max,(int)$v)); }
?>
<div class="page_full rws-admin">
  <div class="page_element">
    <div class="rws-admin-title"><div><b>لوحة التحكم — القصص واليوميات</b><small>إدارة موحدة لإعدادات النشر والخصوصية والصلاحيات والظهور.</small></div></div>
    <div class="rws-admin-nav"><button class="rws-admin-tab active" data-tab="general">عام</button><button class="rws-admin-tab" data-tab="stories"><i class="fa fa-circle-play" aria-hidden="true"></i> القصص</button><button class="rws-admin-tab" data-tab="diaries"><i class="fa fa-book-open" aria-hidden="true"></i> اليوميات</button></div>
    <div class="rws-admin-pane active" data-pane="general">
      <div class="rws-admin-grid">
        <label class="rws-admin-card"><span>تفعيل القصص</span><input type="checkbox" data-rws="general.stories_enabled" <?php echo rwsChecked($s['general']['stories_enabled']); ?>></label>
        <label class="rws-admin-card"><span>تفعيل اليوميات</span><input type="checkbox" data-rws="general.diaries_enabled" <?php echo rwsChecked($s['general']['diaries_enabled']); ?>></label>
        <label class="rws-admin-card"><span>إظهار رابط الإضافة في القائمة الجانبية</span><input type="checkbox" data-rws="general.menu_enabled" <?php echo rwsChecked($s['general']['menu_enabled']); ?>></label>
        <label class="rws-admin-card"><span>إظهار زر إعدادات النشر داخل نافذة الإضافة</span><input type="checkbox" data-rws="general.settings_page_enabled" <?php echo rwsChecked($s['general']['settings_page_enabled']); ?>></label>
      </div>
      <div class="setting_element"><p class="label">اسم رابط القصص واليوميات في القائمة الجانبية</p><input type="text" maxlength="40" data-rws="general.menu_label" value="<?php echo rwsH($s['general']['menu_label']); ?>" placeholder="القصص واليوميات"></div>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="general">حفظ الإعدادات العامة</button>
      <p class="rws-admin-note">صلاحيات هذه اللوحة مرتبطة بصلاحية إدارة الإضافات الأصلية في CodyChat، ولا تظهر للأعضاء.</p>
    </div>
    <?php foreach(array('stories'=>'القصص','diaries'=>'اليوميات') as $section=>$title){ $c=$s[$section]; ?>
    <div class="rws-admin-pane" data-pane="<?php echo $section; ?>">
      <h3><?php echo $title; ?> — الصلاحيات والرتب</h3>
      <h3>صلاحيات الوصول والنشر والتفاعل والإدارة</h3>
      <div class="rws-admin-grid rws-ranks">
        <label>أقل رتبة تستطيع رؤية الخدمة<select data-rws="<?php echo $section; ?>.view_rank"><?php echo rwsAdminSelect($c['view_rank']); ?></select></label>
        <label>أقل رتبة تستطيع النشر<select data-rws="<?php echo $section; ?>.publish_rank"><?php echo rwsAdminSelect($c['publish_rank']); ?></select></label>
        <label>أقل رتبة تستخدم النشر مجانًا<select data-rws="<?php echo $section; ?>.free_rank"><?php echo rwsAdminSelect($c['free_rank']); ?></select></label>
        <label>رتبة حذف محتوى الآخرين<select data-rws="<?php echo $section; ?>.delete_rank"><?php echo rwsAdminSelect($c['delete_rank']); ?></select></label>
        <label>رتبة تعديل محتوى الآخرين<select data-rws="<?php echo $section; ?>.edit_rank"><?php echo rwsAdminSelect($c['edit_rank']); ?></select></label>
        <label>رتبة تثبيت المحتوى<select data-rws="<?php echo $section; ?>.pin_rank"><?php echo rwsAdminSelect($c['pin_rank']); ?></select></label>
        <label>رتبة التفاعل<select data-rws="<?php echo $section; ?>.react_rank"><?php echo rwsAdminSelect($c['react_rank']); ?></select></label>
        <label><?php echo $section==='diaries'?'رتبة التعليق على اليومية':'رتبة الرد على القصة'; ?><select data-rws="<?php echo $section; ?>.reply_rank"><?php echo rwsAdminSelect($c['reply_rank']); ?></select></label>
        <?php if($section==='stories'){ ?><label>رتبة رؤية قائمة المشاهدات<select data-rws="stories.viewers_rank"><?php echo rwsAdminSelect($c['viewers_rank']); ?></select></label><?php } ?>
      </div>
      <?php $rankFields=array('view_rank','publish_rank','free_rank','delete_rank','edit_rank','pin_rank','react_rank','reply_rank'); if($section==='stories') $rankFields[]='viewers_rank'; ?>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="<?php echo implode('|',array_map(function($field) use ($section){return $section.'.'.$field;},$rankFields)); ?>">حفظ صلاحيات الرتب</button>
      <h3>رتب الأعضاء وصلاحياتهم على محتواهم الشخصي</h3>
      <p class="rws-admin-note">اختر أقل رتبة تستطيع تنفيذ كل عملية على محتواها الشخصي فقط؛ الرتبة المختارة والرتب الأعلى منها مسموح لها. هذه الإعدادات لا تمنح تعديل أو حذف أو تثبيت محتوى الأعضاء الآخرين. خيارات رتب الإدارة أعلاه مستقلة وتتحكم بمحتوى الآخرين.</p>
      <div class="rws-admin-grid rws-ranks">
        <label>أي رتبة تستطيع تعديل <?php echo $section==='stories'?'قصتها الشخصية':'منشورها الشخصي'; ?><select data-rws="<?php echo $section; ?>.own_edit_rank"><?php echo rwsAdminSelect($c['own_edit_rank']); ?></select></label>
        <label>أي رتبة تستطيع حذف <?php echo $section==='stories'?'قصتها الشخصية':'منشورها الشخصي'; ?><select data-rws="<?php echo $section; ?>.own_delete_rank"><?php echo rwsAdminSelect($c['own_delete_rank']); ?></select></label>
        <label>أي رتبة تستطيع تثبيت <?php echo $section==='stories'?'قصتها الشخصية':'منشورها الشخصي'; ?><select data-rws="<?php echo $section; ?>.own_pin_rank"><?php echo rwsAdminSelect($c['own_pin_rank']); ?></select></label>
      </div>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="<?php echo $section; ?>.own_edit_rank|<?php echo $section; ?>.own_delete_rank|<?php echo $section; ?>.own_pin_rank">حفظ رتب صلاحيات العضو على محتواه</button>
      <h3>النشر والأسعار</h3>
      <div class="rws-admin-grid">
        <label class="rws-admin-card"><span>تفعيل الدفع للنشر</span><input type="checkbox" data-rws="<?php echo $section; ?>.paid_enabled" <?php echo rwsChecked($c['paid_enabled']); ?>></label>
        <label>الفاصل بين المنشورات بالدقائق<input type="number" min="0" max="10080" data-rws="<?php echo $section; ?>.cooldown_minutes" value="<?php echo rwsNum($c['cooldown_minutes'],0,10080); ?>"></label>
      </div>
      <div class="rws-price-grid">
        <?php foreach(array('text'=>'النص','image'=>'الصورة','video'=>'الفيديو','audio'=>'الصوت') as $type=>$label){ $p=$c['prices'][$type]; ?>
        <div class="rws-price-card"><b><?php echo $label; ?></b><label>السعر<input type="number" min="0" max="1000000" data-rws="<?php echo $section; ?>.prices.<?php echo $type; ?>.amount" value="<?php echo rwsNum($p['amount'],0,1000000); ?>"></label><label>العملة<select data-rws="<?php echo $section; ?>.prices.<?php echo $type; ?>.currency"><option value="gold" <?php echo $p['currency']==='gold'?'selected':''; ?>>ذهب</option><option value="ruby" <?php echo $p['currency']==='ruby'?'selected':''; ?>>ياقوت</option><option value="both" <?php echo $p['currency']==='both'?'selected':''; ?>>الاثنتان — اختيار العضو</option></select></label></div>
        <?php } ?>
      </div>
      <p class="rws-admin-note">السعر صفر مجاني. عند إرفاق نص وملف تُجمع تكلفة النوعين. يتم الخصم من محفظة CodyChat نفسها داخل معاملة واحدة مع حفظ المحتوى.</p>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="<?php echo $section; ?>.paid_enabled|<?php echo $section; ?>.cooldown_minutes|<?php echo $section; ?>.prices">حفظ الأسعار والفاصل الزمني</button>
      <h3>حدود المحتوى والملفات</h3>
      <div class="rws-admin-grid">
        <label>أقصى حجم فيديو (MB)<input type="number" min="1" max="50" data-rws="<?php echo $section; ?>.max_video_mb" value="<?php echo rwsNum($c['max_video_mb'],1,50); ?>"></label>
        <label>أقصى حجم صورة (MB)<input type="number" min="1" max="50" data-rws="<?php echo $section; ?>.max_image_mb" value="<?php echo rwsNum($c['max_image_mb'],1,50); ?>"></label>
        <label>أقصى حجم صوت (MB)<input type="number" min="1" max="50" data-rws="<?php echo $section; ?>.max_audio_mb" value="<?php echo rwsNum($c['max_audio_mb'],1,50); ?>"></label>
        <label>الحد الأقصى للأحرف<input type="number" min="10" max="1500" data-rws="<?php echo $section; ?>.max_chars" value="<?php echo rwsNum($c['max_chars'],10,1500); ?>"></label>
      </div>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="<?php echo $section; ?>.max_video_mb|<?php echo $section; ?>.max_image_mb|<?php echo $section; ?>.max_audio_mb|<?php echo $section; ?>.max_chars">حفظ حدود المحتوى والملفات</button>
      <h3>تنسيق النصوص وتباعد الأسطر</h3>
      <div class="rws-admin-grid">
        <label class="rws-admin-card"><span><?php echo $section==='diaries'?'السماح بتباعد الأسطر في اليوميات والتعليقات والردود باستخدام Enter':'السماح بتباعد الأسطر في نصوص القصص والردود باستخدام Enter'; ?></span><input type="checkbox" data-rws="<?php echo $section; ?>.line_breaks_enabled" <?php echo rwsChecked($c['line_breaks_enabled']); ?>></label>
      </div>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="<?php echo $section; ?>.line_breaks_enabled">حفظ إعداد تباعد الأسطر</button>
      <?php if($section==='diaries'){ ?>
      <h3><i class="fa fa-comments" aria-hidden="true"></i> تحكم التعليقات والردود والتفاعلات</h3>
      <div class="rws-admin-grid">
        <label class="rws-admin-card"><span>السماح بالتعليقات على اليوميات</span><input type="checkbox" data-rws="diaries.comments_enabled" <?php echo rwsChecked($c['comments_enabled']); ?>></label>
        <label class="rws-admin-card"><span>السماح بالرد على التعليقات الأساسية</span><input type="checkbox" data-rws="diaries.comment_replies_enabled" <?php echo rwsChecked($c['comment_replies_enabled']); ?>></label>
        <label>أقل رتبة تستطيع الرد على تعليق أساسي<select data-rws="diaries.comment_reply_rank"><?php echo rwsAdminSelect($c['comment_reply_rank']); ?></select></label>
        <label class="rws-admin-card"><span>السماح بالرد على الردود (مستوى متداخل)</span><input type="checkbox" data-rws="diaries.comment_reply_to_reply_enabled" <?php echo rwsChecked($c['comment_reply_to_reply_enabled']); ?>></label>
        <label>أقل رتبة تستطيع الرد على رد<select data-rws="diaries.comment_reply_to_reply_rank"><?php echo rwsAdminSelect($c['comment_reply_to_reply_rank']); ?></select></label>
        <label class="rws-admin-card"><span>السماح بالتفاعلات على التعليقات والردود</span><input type="checkbox" data-rws="diaries.comment_reactions_enabled" <?php echo rwsChecked($c['comment_reactions_enabled']); ?>></label>
        <label>أقل رتبة تستطيع التفاعل على تعليق أو رد<select data-rws="diaries.comment_react_rank"><?php echo rwsAdminSelect($c['comment_react_rank']); ?></select></label>
        <label>الحد الأقصى لأحرف التعليق والرد (20–500)<input type="number" min="20" max="500" data-rws="diaries.comment_max_chars" value="<?php echo rwsNum($c['comment_max_chars'],20,500); ?>"></label>
        <p class="rws-admin-note">لا يوجد حد أدنى للتعليق أو الرد؛ يُقبل حرف واحد، ويُطبق الحد الأقصى المحدد هنا فقط.</p>
      </div>
      <p class="rws-admin-note">صلاحية التعليق الأساسي تتحكم بها رتبة «التعليق على اليومية» أعلاه. إعدادات المالك والإدارة للتعديل والحذف تُحترم على كل تعليق ورد. يُقبل حرف واحد على الأقل، ويُطبق الحد الأقصى المطبق على الخادم.</p>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="diaries.comments_enabled|diaries.comment_replies_enabled|diaries.comment_reply_to_reply_enabled|diaries.comment_reactions_enabled|diaries.comment_reply_rank|diaries.comment_reply_to_reply_rank|diaries.comment_react_rank|diaries.comment_max_chars">حفظ إعدادات التعليقات والردود</button>
      <h3><i class="fa fa-book-open" aria-hidden="true"></i> مدة بقاء اليوميات</h3>
      <div class="rws-admin-grid">
        <label>مدة بقاء المنشور قبل إخفائه
          <select data-rws="diaries.duration_days">
            <?php for($days=1;$days<=30;$days++){ ?><option value="<?php echo $days; ?>" <?php echo (int)$c['duration_days']===$days?'selected':''; ?>><?php echo $days===1?'24 ساعة':$days.' يوم'; ?></option><?php } ?>
          </select>
        </label>
      </div>
      <p class="rws-admin-note">تُطبّق المدة على اليوميات الجديدة بعد الحفظ. المنشورات القديمة التي لا تحمل تاريخ انتهاء تبقى محفوظة ولا تُحذف.</p>
      <h3>إشعارات اليوميات</h3>
      <div class="rws-admin-grid">
        <label class="rws-admin-card"><span>إشعارات التفاعلات</span><input type="checkbox" data-rws="diaries.notify_reactions" <?php echo rwsChecked($c['notify_reactions']); ?>></label>
        <label class="rws-admin-card"><span>إشعارات الردود والتعليقات</span><input type="checkbox" data-rws="diaries.notify_replies" <?php echo rwsChecked($c['notify_replies']); ?>></label>
      </div>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="diaries.duration_days|diaries.notify_reactions|diaries.notify_replies">حفظ مدة اليوميات وإشعاراتها</button>
      <?php } ?>
      <?php if($section==='stories'){ ?>
      <h3>مدة القصة والتنبيهات</h3>
      <div class="rws-admin-grid">
        <label>مدة بقاء القصة بالساعات<input type="number" min="1" max="168" data-rws="stories.duration_hours" value="<?php echo rwsNum($c['duration_hours'],1,168); ?>"></label>
        <label>مدة عرض الصورة/النص بالثواني<input type="number" min="3" max="30" data-rws="stories.display_seconds" value="<?php echo rwsNum($c['display_seconds'],3,30); ?>"></label>
        <label class="rws-admin-card"><span>إشعار للأصدقاء عند نشر قصة</span><input type="checkbox" data-rws="stories.notify_friends" <?php echo rwsChecked($c['notify_friends']); ?>></label>
        <label class="rws-admin-card"><span>إشعارات التفاعلات</span><input type="checkbox" data-rws="stories.notify_reactions" <?php echo rwsChecked($c['notify_reactions']); ?>></label>
        <label class="rws-admin-card"><span>إشعارات الردود</span><input type="checkbox" data-rws="stories.notify_replies" <?php echo rwsChecked($c['notify_replies']); ?>></label>
      </div>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="stories.duration_hours|stories.display_seconds|stories.notify_friends|stories.notify_reactions|stories.notify_replies">حفظ مدة القصص وإشعاراتها</button>
      <h3>أيقونات تفاعلات القصص</h3>
      <p class="rws-admin-note">يمكن للمالك رفع أربع صور صغيرة للتفاعلات. عند عدم رفع صورة يستخدم المتجر أيقونة التفاعل الأصلية في CodyChat.</p>
      <div class="rws-admin-grid rws-reaction-upload-grid">
        <?php foreach(array(1=>'التفاعل الأول',2=>'التفاعل الثاني',3=>'التفاعل الثالث',4=>'التفاعل الرابع') as $reactionIndex=>$reactionLabel){ $reactionPath=isset($c['reaction_icons'][$reactionIndex-1])?(string)$c['reaction_icons'][$reactionIndex-1]:''; ?>
        <label class="rws-admin-card rws-reaction-upload"><span><?php echo $reactionLabel; ?></span><img class="rws-admin-reaction-preview" src="<?php echo $reactionPath!==''?rwsH($reactionPath):'default_images/reaction/'.array('','like','dislike','love','funny')[$reactionIndex].'.svg'; ?>" alt=""><input type="file" accept="image/png,image/jpeg,image/gif,image/webp" data-rws-reaction="<?php echo $reactionIndex; ?>"><small>PNG / JPG / GIF / WebP · حتى 1.5MB</small></label>
        <?php } ?>
      </div>
      <h3><i class="fa fa-circle-play" aria-hidden="true"></i> مظهر بطاقة القصص والحلقات</h3>
      <div class="rws-admin-grid">
        <label>ارتفاع بطاقة القصص<input type="range" min="130" max="250" data-rws="stories.card_height" value="<?php echo rwsNum($c['card_height'],130,250); ?>"><output><?php echo rwsNum($c['card_height'],130,250); ?>px</output></label>
        <label>حجم دائرة القصة<input type="range" min="48" max="88" data-rws="stories.circle_size" value="<?php echo rwsNum($c['circle_size'],48,88); ?>"><output><?php echo rwsNum($c['circle_size'],48,88); ?>px</output></label>
        <label>المسافة الأفقية بين دوائر القصص<input type="range" min="2" max="28" data-rws="stories.circle_gap" value="<?php echo rwsNum($c['circle_gap'],2,28); ?>"><output><?php echo rwsNum($c['circle_gap'],2,28); ?>px</output></label>
      </div>
      <h4>تحكم مستقل في أماكن وسماكة كل حلقة خارج صفحة القصص</h4>
      <?php foreach(array('public'=>'العامة','private'=>'الخاصة','seen'=>'بعد المشاهدة') as $state=>$stateLabel){ $placeKey='ring_'.$state.'_places'; $widthKey='ring_'.$state.'_width'; ?>
      <div class="rws-admin-ring-group"><b>الحلقة <?php echo $stateLabel; ?></b><label>لون الحلقة <input type="color" data-rws="stories.ring_<?php echo $state; ?>" value="<?php echo rwsH($c['ring_'.$state]); ?>"></label><label>السماكة <input type="range" min="1" max="6" data-rws="stories.<?php echo $widthKey; ?>" value="<?php echo rwsNum($c[$widthKey],1,6); ?>"></label>
        <?php if($state!=='seen'){ ?>
        <div class="rws-admin-grid rws-places">
          <?php foreach(array('public_chat'=>'الدردشة العامة','private_chat'=>'الدردشة الخاصة','online_list'=>'قائمة المتصلين','profile'=>'الملف الشخصي') as $place=>$placeLabel){ ?><label class="rws-admin-card"><span><?php echo $placeLabel; ?></span><input type="checkbox" data-rws="stories.<?php echo $placeKey; ?>.<?php echo $place; ?>" <?php echo rwsChecked($c[$placeKey][$place]); ?>></label><?php } ?>
        </div>
        <button type="button" class="rws-save-fields theme_btn" data-save-fields="stories.ring_<?php echo $state; ?>|stories.<?php echo $widthKey; ?>|stories.<?php echo $placeKey; ?>">حفظ إعدادات الحلقة <?php echo $stateLabel; ?></button>
        <?php } else { ?>
        <p class="rws-admin-note">تظهر الحلقة الرمادية داخل شريط القصص بعد المشاهدة؛ وتُخفى حلقة الصورة خارج الصفحة كما طلبت.</p>
        <button type="button" class="rws-save-fields theme_btn" data-save-fields="stories.ring_seen|stories.ring_seen_width">حفظ الحلقة بعد المشاهدة</button>
        <?php } ?>
      </div>
      <?php } ?>
      <div class="rws-admin-preview"><b>معاينة بطاقة القصص</b><div class="rws-preview-card" data-preview-card><span>القصص</span><div class="rws-preview-circles"><i></i><i></i><i></i></div></div></div>
      <button type="button" class="rws-save-fields theme_btn" data-save-fields="stories.card_height|stories.circle_size|stories.circle_gap">حفظ أبعاد البطاقة والدوائر والمسافة</button>
      <?php } ?>
      <button type="button" class="rws-save-section theme_btn" data-save-section="<?php echo $section; ?>">حفظ جميع إعدادات <?php echo $title; ?></button>
    </div>
    <?php } ?>
    <div class="rws-admin-footer"><button type="button" class="theme_btn rws-save-all">حفظ جميع الإعدادات</button><button type="button" class="default_btn rws-upgrade">تهيئة جداول الدمج / تحديث البيانات</button><span class="rws-admin-status" aria-live="polite"></span></div>
  </div>
</div>
<script>
(function($){
 var root=$('.rws-admin'); if(!root.length) return;
 var cfg=<?php echo json_encode($s, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;
 function setPath(obj,path,value){var p=path.split('.'),cur=obj;for(var i=0;i<p.length-1;i++){if(typeof cur[p[i]]!=='object'||cur[p[i]]===null)cur[p[i]]={};cur=cur[p[i]];}cur[p[p.length-1]]=value;}
 function readForm(filters){var out=$.extend(true,{},cfg);root.find('[data-rws]').each(function(){var el=$(this),path=el.attr('data-rws'),v;if(filters&&filters.length&&!filters.some(function(prefix){return path===prefix||path.indexOf(prefix+'.')===0;}))return;if(el.is(':checkbox'))v=el.is(':checked')?1:0;else if(el.attr('type')==='number'||el.attr('type')==='range')v=parseInt(el.val(),10)||0;else v=el.val();setPath(out,path,v);});return out;}
 function save(filters){var val=readForm(filters);$('.rws-admin-status').text('جارٍ الحفظ…');$.post('addons/Room_wall/system/rws_admin_action.php',{settings_json:JSON.stringify(val),token:utk},function(r){if(r&&r.ok){cfg=val;$('.rws-admin-status').text(r.message||'تم الحفظ');if(typeof callSaved==='function')callSaved(system.saved,1);}else{$('.rws-admin-status').text((r&&r.message)||'فشل الحفظ');if(typeof callSaved==='function')callSaved(system.error,3);}},'json').fail(function(){$('.rws-admin-status').text('تعذر الاتصال.');});}
 root.on('change','[data-rws-reaction]',function(){var input=this,file=input.files&&input.files[0],index=parseInt($(input).attr('data-rws-reaction'),10);if(!file||index<1||index>4)return;var fd=new FormData();fd.append('file',file);fd.append('reaction',index);fd.append('token',utk);$('.rws-admin-status').text('جارٍ رفع أيقونة التفاعل…');$.ajax({url:'addons/Room_wall/system/rws_admin_upload_reaction.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',success:function(r){if(r&&r.ok){cfg.stories.reaction_icons[index-1]=r.data.url;$(input).siblings('.rws-admin-reaction-preview').attr('src',r.data.url);$('.rws-admin-status').text('تم حفظ أيقونة التفاعل.');}else $('.rws-admin-status').text((r&&r.message)||'فشل رفع الأيقونة.');},error:function(){$('.rws-admin-status').text('تعذر رفع الأيقونة.');}});});
 root.on('click','.rws-admin-tab',function(){var t=$(this).data('tab');root.find('.rws-admin-tab').removeClass('active');$(this).addClass('active');root.find('.rws-admin-pane').removeClass('active');root.find('[data-pane="'+t+'"]').addClass('active');});
 root.on('click','.rws-save-all',function(){save();});
 root.on('click','.rws-save-section',function(){var section=$(this).attr('data-save-section');save(section?[section]:null);});
 root.on('click','.rws-save-fields',function(){var raw=$(this).attr('data-save-fields')||'',paths=raw.split('|').filter(function(x){return !!x;});save(paths);});
 root.on('click','.rws-upgrade',function(){if(!confirm('سيتم إنشاء الجداول الناقصة وإضافة الحقول فقط، دون حذف اليوميات أو القصص الحالية. متابعة؟'))return;$('.rws-admin-status').text('جارٍ تحديث بنية البيانات…');$.post('addons/Room_wall/system/rws_admin_action.php',{upgrade:1,token:utk},function(r){$('.rws-admin-status').text((r&&r.message)||'تعذر التحديث');},'json').fail(function(){$('.rws-admin-status').text('تعذر الاتصال.');});});
 root.on('input','input[type=range]',function(){var el=$(this),key=el.attr('data-rws');el.siblings('output').text(el.val()+'px');if(key==='stories.card_height')root.find('[data-preview-card]').css('height',el.val()+'px');if(key==='stories.circle_size')root.find('[data-preview-card]').find('i').css({width:el.val()+'px',height:el.val()+'px'});if(key==='stories.circle_gap')root.find('[data-preview-card] .rws-preview-circles').css('gap',el.val()+'px');});
 root.find('[data-preview-card]').css('height',(cfg.stories&&cfg.stories.card_height||170)+'px').find('i').css({width:(cfg.stories&&cfg.stories.circle_size||62)+'px',height:(cfg.stories&&cfg.stories.circle_size||62)+'px'});
 root.find('[data-preview-card] .rws-preview-circles').css('gap',(cfg.stories&&cfg.stories.circle_gap||12)+'px');
})(jQuery);
</script>
