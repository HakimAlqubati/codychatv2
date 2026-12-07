<?php
$load_addons='private_status';
require(__DIR__.'/../../../system/config_addons.php');
if(!canManageAddons()) die();
require_once __DIR__.'/addons_function.php';
if(!psEnsureTables()) die();
$ps=psGetSettings(); $st=psGetStyle();
$psGallery=psEmoticonGallery(1000);
$psSelectedGallery=array_flip(psGetSelectedGalleryKeys());
function psRankSelect($id,$current){
    $html='<select id="'.htmlspecialchars($id,ENT_QUOTES,'UTF-8').'">';
    foreach(rankList() as $rank){
        if((int)$rank===botRank() || (int)$rank===999) continue;
        $html.=rankOption((int)$current,$rank);
    }
    return $html.'</select>';
}
function psToggle($id,$label,$value,$help=''){
    echo '<div class="setting_element"><p class="label">'.htmlspecialchars($label,ENT_QUOTES,'UTF-8').'</p><select id="'.htmlspecialchars($id,ENT_QUOTES,'UTF-8').'">';
    echo '<option value="1"'.selCurrent((int)$value,1).'>مفعل</option><option value="0"'.selCurrent((int)$value,0).'>معطل</option></select>';
    if($help!=='') echo '<p class="sub_text">'.htmlspecialchars($help,ENT_QUOTES,'UTF-8').'</p>';
    echo '</div>';
}
?>
<?php echo elementTitle('الخاص المطوّر — إدارة الإضافة', 'loadL(\'admin/setting_addons.php\');'); ?>
<div class="page_full ps-admin-page">
 <div class="page_element">
  <div class="config_section">
   <h3 class="label">التشغيل والميزات الأساسية</h3>
   <?php
    psToggle('ps_enabled','تشغيل نظام الخاص المطوّر',$ps['enabled']);
    psToggle('ps_typing','مؤشر «يكتب…»',$ps['typing_enabled']);
    psToggle('ps_online','عرض «متصل الآن»',$ps['online_enabled']);
    psToggle('ps_last_seen','عرض «آخر ظهور»',$ps['last_seen_enabled']);
    psToggle('ps_receipts','علامات الإرسال والتسليم والقراءة',$ps['receipts_enabled']);
    psToggle('ps_read_label','إظهار كلمة «مقروءة» بجوار الصحين الأزرقين',$ps['read_label_enabled']);
    psToggle('ps_reactions_enabled','تفعيل التفاعلات على رسائل الخاص',$ps['reactions_enabled'],'عند التفعيل يظهر زر التفاعل على كل رسالة، ويمكن للعضوين رؤية التفاعل وعدده.');
   ?>
   <div class="setting_element"><p class="label">أقل رتبة تستطيع وضع تفاعل على رسائل الخاص</p><?php echo psRankSelect('ps_reaction_min_rank',$ps['reaction_min_rank']); ?></div>
   <?php
   ?>
   <div class="setting_element"><p class="label">من يستطيع رؤية حالة الاتصال وآخر ظهور؟</p><select id="ps_scope"><option value="all" <?php echo selCurrent($ps['presence_scope'],'all'); ?>>كل الأعضاء حسب الرتبة</option><option value="friends" <?php echo selCurrent($ps['presence_scope'],'friends'); ?>>الأصدقاء المقبولون فقط</option></select></div>
   <div class="setting_element"><p class="label">أقل رتبة تستطيع رؤية الحالة</p><?php echo psRankSelect('ps_presence_min_rank',$ps['presence_min_rank']); ?></div>
  </div>

  <div class="config_section">
   <h3 class="label">صلاحيات الأوامر على الرسائل</h3>
   <p class="sub_text">كل رتبة مساوية للقيمة المحددة أو أعلى منها تستطيع استخدام الأمر، مع بقاء قيود النظام الأساسية مثل السماح بالبلاغات والردود.</p>
   <div class="setting_element"><p class="label">أقل رتبة تستطيع الرد على الرسائل</p><?php echo psRankSelect('ps_reply_min_rank',$ps['reply_min_rank']); ?></div>
   <div class="setting_element"><p class="label">أقل رتبة تستطيع نسخ الرسائل</p><?php echo psRankSelect('ps_copy_min_rank',$ps['copy_min_rank']); ?></div>
   <div class="setting_element"><p class="label">أقل رتبة تستطيع تعديل رسائلها</p><?php echo psRankSelect('ps_edit_min_rank',$ps['edit_min_rank']); ?></div>
   <div class="setting_element"><p class="label">أقل رتبة تستطيع الإبلاغ عن رسالة واردة</p><?php echo psRankSelect('ps_report_min_rank',$ps['report_min_rank']); ?></div>
   <div class="setting_element"><p class="label">المدة المسموحة لتعديل الرسالة بالدقائق</p><input type="number" id="ps_edit_minutes" min="0" max="10080" value="<?php echo (int)$ps['edit_minutes']; ?>"><p class="sub_text">ضع 0 للسماح بالتعديل دون حد زمني. التعديل يقتصر على الرسائل النصية التي أرسلها العضو نفسه.</p></div>
  </div>

  <div class="config_section ps-reaction-gallery-section">
   <h3 class="label">معرض التفاعلات الجاهزة لرسائل الخاص</h3>
   <p class="sub_text">اختر صور التفاعلات من معرض الإيموجي الموجود في مجلد emoticon. ستظهر الصور المحددة داخل نافذة التفاعل لكل رسالة. التفاعلات النصية الافتراضية (👍 ❤️ 😂 😮 😢 🙏) متاحة دائماً ما دام النظام مفعلاً. الحد الأقصى 60 صورة.</p>
   <div class="ps-reaction-gallery-toolbar"><span>الصور المختارة: <b id="ps-reaction-selected-count"><?php echo count($psSelectedGallery); ?></b></span><button type="button" class="default_btn" onclick="psReactionGallerySelectAll()">تحديد أول 60 صورة</button><button type="button" class="default_btn" onclick="psReactionGalleryClear()">إلغاء التحديد</button></div>
   <div class="ps-reaction-gallery-grid">
   <?php foreach($psGallery as $item){ $picked=isset($psSelectedGallery[$item['path']]); ?>
    <label class="ps-reaction-gallery-card"><input class="ps-reaction-gallery-pick" type="checkbox" value="<?php echo htmlspecialchars($item['path'],ENT_QUOTES,'UTF-8'); ?>" <?php echo $picked?'checked':''; ?>><img loading="lazy" src="<?php echo htmlspecialchars($item['url'],ENT_QUOTES,'UTF-8'); ?>" alt=""><span><?php echo htmlspecialchars($item['label'],ENT_QUOTES,'UTF-8'); ?></span></label>
   <?php } ?>
   </div>
   <?php if(empty($psGallery)){ ?><p class="sub_text">لم يتم العثور على صور في معرض emoticon. يمكنك إضافة الصور إلى المعرض الأصلي ثم إعادة فتح هذه الصفحة.</p><?php } ?>
  </div>

  <div class="config_section">
   <h3 class="label">خصوصية الأعضاء والتحكم بمن يستطيع إخفاء ظهوره</h3>
   <p class="sub_text">تظهر إعدادات الخصوصية للرتب المسموح لها فقط، وكل عضو يتحكم في خياراته الشخصية من قائمة الخاص.</p>
   <?php
    psToggle('ps_privacy_presence','السماح للعضو بإخفاء حالة الاتصال وآخر ظهور',$ps['privacy_presence']);
    psToggle('ps_privacy_typing','السماح للعضو بإخفاء مؤشر الكتابة',$ps['privacy_typing']);
    psToggle('ps_privacy_receipts','السماح للعضو بإيقاف إشعارات القراءة',$ps['privacy_receipts']);
   ?>
   <div class="setting_element"><p class="label">أقل رتبة تستطيع إخفاء حالة الاتصال وآخر ظهور</p><?php echo psRankSelect('ps_privacy_presence_min_rank',$ps['privacy_presence_min_rank']); ?></div>
   <div class="setting_element"><p class="label">أقل رتبة تستطيع إخفاء مؤشر الكتابة</p><?php echo psRankSelect('ps_privacy_typing_min_rank',$ps['privacy_typing_min_rank']); ?></div>
   <div class="setting_element"><p class="label">أقل رتبة تستطيع إيقاف إشعارات القراءة</p><?php echo psRankSelect('ps_privacy_receipts_min_rank',$ps['privacy_receipts_min_rank']); ?></div>
  </div>

  <div class="config_section ps-admin-style">
   <h3 class="label">المظهر والمواضع</h3>
   <div class="setting_element"><p class="label">جهة مؤشر «يكتب…»</p><select id="ps_typing_side"><option value="auto" <?php echo selCurrent($st['typing_side'],'auto'); ?>>تلقائي حسب جهة رسائل العضو</option><option value="right" <?php echo selCurrent($st['typing_side'],'right'); ?>>يمين</option><option value="left" <?php echo selCurrent($st['typing_side'],'left'); ?>>يسار</option></select></div>
   <div class="setting_element"><p class="label">شفافية خلفية مؤشر الكتابة: <b><span id="ps_typing_opacity_val"><?php echo (int)$st['typing_opacity']; ?></span>%</b></p><input type="range" id="ps_typing_opacity" min="5" max="100" value="<?php echo (int)$st['typing_opacity']; ?>" oninput="$('#ps_typing_opacity_val').text(this.value)"></div>
   <div class="setting_element"><p class="label">لون خلفية مؤشر الكتابة</p><input type="color" id="ps_typing_bg" value="<?php echo htmlspecialchars($st['typing_bg'],ENT_QUOTES,'UTF-8'); ?>"></div>
   <div class="setting_element"><p class="label">لون نص مؤشر الكتابة</p><input type="color" id="ps_typing_text" value="<?php echo htmlspecialchars($st['typing_text'],ENT_QUOTES,'UTF-8'); ?>"></div>
   <div class="setting_element"><p class="label">محاذاة الحالة تحت اسم العضو</p><select id="ps_presence_align"><option value="right" <?php echo selCurrent($st['presence_align'],'right'); ?>>يمين</option><option value="center" <?php echo selCurrent($st['presence_align'],'center'); ?>>وسط</option><option value="left" <?php echo selCurrent($st['presence_align'],'left'); ?>>يسار</option></select></div>
   <div class="setting_element"><p class="label">لون «متصل الآن»</p><input type="color" id="ps_presence_online_color" value="<?php echo htmlspecialchars($st['presence_online_color'],ENT_QUOTES,'UTF-8'); ?>"></div>
   <div class="setting_element"><p class="label">لون «آخر ظهور»</p><input type="color" id="ps_presence_last_color" value="<?php echo htmlspecialchars($st['presence_last_color'],ENT_QUOTES,'UTF-8'); ?>"></div>
   <div class="setting_element"><p class="label">لون علامتي التسليم الرماديتين</p><input type="color" id="ps_receipt_delivered_color" value="<?php echo htmlspecialchars($st['receipt_delivered_color'],ENT_QUOTES,'UTF-8'); ?>"></div>
   <div class="setting_element"><p class="label">لون علامتي القراءة</p><input type="color" id="ps_receipt_read_color" value="<?php echo htmlspecialchars($st['receipt_read_color'],ENT_QUOTES,'UTF-8'); ?>"></div>
  </div>
  <button type="button" class="reg_button theme_btn tmargin10" onclick="savePrivateStatusSettings();"><i class="fa fa-floppy-o"></i> حفظ جميع الإعدادات</button>
  <p class="sub_text tmargin10">البلاغات تُحفظ في نظام بلاغات CodyChat الأصلي، وسجل الرسائل يبقى في جدول الرسائل الخاصة الأصلي. لا تنشئ الإضافة نظام محادثات منفصلاً.</p>
 </div>
</div>
<script data-cfasync="false">
function psUpdateReactionCount(){ $('#ps-reaction-selected-count').text($('.ps-reaction-gallery-pick:checked').length); }
function psReactionGallerySelectAll(){ $('.ps-reaction-gallery-pick').prop('checked',false).slice(0,60).prop('checked',true); psUpdateReactionCount(); }
function psReactionGalleryClear(){ $('.ps-reaction-gallery-pick').prop('checked',false); psUpdateReactionCount(); }
$(document).on('change','.ps-reaction-gallery-pick',psUpdateReactionCount);
function savePrivateStatusSettings(){
 var fields={save_private_status:1,token:(typeof utk!=='undefined'?utk:''),
  ps_enabled:$('#ps_enabled').val(),ps_typing:$('#ps_typing').val(),ps_online:$('#ps_online').val(),ps_last_seen:$('#ps_last_seen').val(),ps_receipts:$('#ps_receipts').val(),ps_read_label:$('#ps_read_label').val(),ps_reactions_enabled:$('#ps_reactions_enabled').val(),ps_reaction_min_rank:$('#ps_reaction_min_rank').val(),
  ps_scope:$('#ps_scope').val(),ps_presence_min_rank:$('#ps_presence_min_rank').val(),ps_reply_min_rank:$('#ps_reply_min_rank').val(),ps_copy_min_rank:$('#ps_copy_min_rank').val(),ps_edit_min_rank:$('#ps_edit_min_rank').val(),ps_report_min_rank:$('#ps_report_min_rank').val(),ps_edit_minutes:$('#ps_edit_minutes').val(),
  ps_privacy_presence:$('#ps_privacy_presence').val(),ps_privacy_typing:$('#ps_privacy_typing').val(),ps_privacy_receipts:$('#ps_privacy_receipts').val(),ps_privacy_presence_min_rank:$('#ps_privacy_presence_min_rank').val(),ps_privacy_typing_min_rank:$('#ps_privacy_typing_min_rank').val(),ps_privacy_receipts_min_rank:$('#ps_privacy_receipts_min_rank').val(),
  typing_side:$('#ps_typing_side').val(),typing_opacity:$('#ps_typing_opacity').val(),typing_bg:$('#ps_typing_bg').val(),typing_text:$('#ps_typing_text').val(),presence_align:$('#ps_presence_align').val(),presence_online_color:$('#ps_presence_online_color').val(),presence_last_color:$('#ps_presence_last_color').val(),receipt_delivered_color:$('#ps_receipt_delivered_color').val(),receipt_read_color:$('#ps_receipt_read_color').val(),ps_reaction_gallery:JSON.stringify($('.ps-reaction-gallery-pick:checked').map(function(){return this.value;}).get())};
 $.ajax({url:'addons/private_status/system/action.php',type:'POST',data:fields,success:function(r){if(String(r).trim()==='5'){callSuccess(system.saved);}else{callError(system.error);}},error:function(){callError(system.error);}});
}
</script>
<style>
.ps-admin-page .config_section{margin-bottom:14px;padding:12px;border:1px solid rgba(128,128,128,.18);border-radius:10px}
.ps-admin-page .config_section h3{margin:0 0 12px}
.ps-admin-page input[type=number],.ps-admin-page input[type=color]{max-width:100%}
.ps-admin-page .sub_text{opacity:.78;line-height:1.6}.ps-reaction-gallery-toolbar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:10px 0}.ps-reaction-gallery-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:7px;max-height:420px;overflow:auto;padding:4px}.ps-reaction-gallery-card{display:flex;flex-direction:column;align-items:center;gap:4px;border:1px solid rgba(128,128,128,.2);border-radius:8px;padding:7px;min-width:0;text-align:center;font-size:10px}.ps-reaction-gallery-card input{align-self:flex-start}.ps-reaction-gallery-card img{width:34px;height:34px;object-fit:contain}.ps-reaction-gallery-card span{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
</style>
