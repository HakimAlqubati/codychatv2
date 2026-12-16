(function($){
'use strict';
if(!$) return;
var R={cfg:null,me:0,section:'story',fileKey:'',fileType:'',fileUrl:'',storyItems:[],storyIndex:0,currentStory:null,timer:null,tick:null,started:0,paused:false,remaining:0,ringData:{},profileUser:0,longPressed:false,postOptions:{replies:1,reactions:1}};
var endpoint='addons/Room_wall/system/';
function esc(s){return $('<div>').text(s==null?'':String(s)).html();}
function api(op,data,done){var payload=$.extend({op:op,token:window.utk},data||{});$.ajax({url:endpoint+'rws_action.php',type:'POST',data:payload,dataType:'json',success:function(r){if(done)done(r||{});},error:function(){if(done)done({ok:0,message:'تعذر الاتصال بالخادم.'});}});}
function toast(msg){$('.rws-toast').remove();$('<div class="rws-toast"></div>').text(msg).appendTo('body');setTimeout(function(){$('.rws-toast').fadeOut(180,function(){$(this).remove();});},2600);}
function loadConfig(cb){if(R.cfg){cb&&cb(R.cfg);return;}$.ajax({url:endpoint+'rws_public_config.php',type:'POST',dataType:'json',data:{token:window.utk||''},success:function(c){R.cfg=c||{};R.me=parseInt(c.me,10)||0;cb&&cb(R.cfg);},error:function(){cb&&cb({});}});}
function isPrivateLabel(priv){return priv?'خاصة — يراها أصدقاؤك فقط':'عامة — يراها الجميع';}
function reactionIcon(type){var custom=R.cfg&&R.cfg.stories&&R.cfg.stories.reaction_icons&&R.cfg.stories.reaction_icons[type-1];return custom||('default_images/reaction/'+(['','like','dislike','love','funny'][type])+'.svg');}
function priceMarkup(section,type,text){
 var key=section==='story'?'stories':'diaries',c=R.cfg&&R.cfg[key];
 if(!c||!c.paid_enabled)return'';
 var items=[];if(type)items.push(type);if(text)items.push('text');if(!items.length)return'';
 var out='<div class="rws-price-line">';
 items.forEach(function(k){var p=c.prices&&c.prices[k]?c.prices[k]:{amount:0,currency:'gold'};var cur=p.currency==='both'?(($('#rws-currency').val()||'gold')==='ruby'?'ruby':'gold'):(p.currency==='ruby'?'ruby':'gold');var icon=cur==='ruby'?'default_images/icons/ruby.svg':'default_images/icons/gold.svg';var label=k==='text'?'النص':k==='image'?'صورة':k==='video'?'فيديو':'صوت';out+='<span class="rws-price-chip">'+label+' <b>'+(parseInt(p.amount,10)||0)+'</b><img src="'+icon+'" alt=""></span>';});
 out+='</div>';return out;
}
function needsCurrencyChoice(section,type,text){var c=R.cfg&&R.cfg[section==='story'?'stories':'diaries'];if(!c||!c.paid_enabled)return false;var keys=[];if(type)keys.push(type);if(text)keys.push('text');return keys.some(function(k){return c.prices&&c.prices[k]&&c.prices[k].currency==='both'&&parseInt(c.prices[k].amount,10)>0;});}
function syncOverlayToChat(node){
 var el=$(node).get(0);if(!el)return;
 var host=document.getElementById('global_chat'),rect=host&&host.getBoundingClientRect?host.getBoundingClientRect():null;
 if(!rect||rect.width<80||rect.height<80){el.style.left='0px';el.style.top='0px';el.style.width=window.innerWidth+'px';el.style.height=window.innerHeight+'px';el.style.right='auto';el.style.bottom='auto';return;}
 el.style.left=Math.max(0,rect.left)+'px';el.style.top=Math.max(0,rect.top)+'px';el.style.width=Math.max(1,rect.width)+'px';el.style.height=Math.max(1,rect.height)+'px';el.style.right='auto';el.style.bottom='auto';
}
function modal(html){$('#rws-modal-root').remove();$('body').append('<div id="rws-modal-root">'+html+'</div>');syncOverlayToChat('#rws-modal-root');}
function closeModal(){$('#rws-modal-root').remove();R.fileKey='';R.fileType='';R.fileUrl='';}
$(window).on('resize.rwsViewport orientationchange.rwsViewport',function(){if($('#rws-modal-root').length)syncOverlayToChat('#rws-modal-root');if($('#rws-viewer').length)syncViewerViewport();});
function composerHtml(section,text,privacy,editId,flags){
 var key=section==='story'?'stories':'diaries',conf=R.cfg[key]||{},general=R.cfg.general||{},title=editId?(section==='story'?'تعديل القصة':'تعديل اليومية'):(section==='story'?'كتابة قصة جديدة':'كتابة منشور جديد');
 flags=flags||{replies:1,reactions:1};R.postOptions={replies:flags.replies?1:0,reactions:flags.reactions?1:0};
 var choice=needsCurrencyChoice(section,'',!!text)?'<div class="rws-privacy-row"><label>عملة الدفع</label><select id="rws-currency"><option value="gold">ذهب</option><option value="ruby">ياقوت</option></select></div>':'';
 var settingsButton=general.settings_page_enabled!==0?'<button class="rws-toolbar-icon" type="button" id="rws-settings-toggle" title="خيارات المنشور" aria-label="خيارات المنشور"><i class="fa fa-cog"></i></button>':'';
 return '<div class="rws-compose" role="dialog" aria-modal="true"><div class="rws-compose-head"><button class="rws-compose-close" type="button" onclick="rwsCloseComposer()" aria-label="إغلاق">×</button><span>'+title+'</span></div><textarea id="news_data" data-rws-line-breaks="'+(parseInt(conf.line_breaks_enabled,10)===1?'1':'0')+'" maxlength="'+(conf.max_chars||1500)+'" placeholder="اكتب هنا...">'+esc(text||'')+'</textarea><div id="rws-upload-preview" class="rws-upload-preview"></div><div class="rws-compose-tools"><button type="button" id="rws-submit" class="rws-toolbar-icon rws-send-icon" title="نشر" aria-label="نشر"><i class="fa fa-paper-plane"></i></button><label class="rws-toolbar-icon rws-file-label" title="رفع من معرض الهاتف" aria-label="رفع من معرض الهاتف"><i class="fa fa-paperclip"></i><input id="rws-file" type="file" accept="image/*,video/mp4,video/webm,video/quicktime,audio/*"></label><button class="rws-toolbar-icon" type="button" id="rws-emo-toggle" title="تفاعلات الشات" aria-label="تفاعلات الشات"><i class="fa fa-smile-o"></i></button><span class="rws-toolbar-spacer"></span>'+settingsButton+'</div><div id="rws-emo-box" class="rws-emo-box"></div><div class="rws-compose-privacy"><span id="rws-privacy-label">'+isPrivateLabel(privacy)+'</span><label class="rws-switch"><input id="rws-privacy" type="checkbox" '+(privacy?'checked':'')+'><i></i></label></div><div id="rws-price-preview">'+priceMarkup(section,'',!!text)+'</div>'+choice+'<div id="rws-compose-status" class="rws-compose-status" aria-live="polite"></div></div>';
}
window.rwsCloseComposer=closeModal;
window.rwsOpenComposer=function(section,editId){
 section=section==='diary'?'diary':'story';loadConfig(function(c){if(!editId&&((section==='story'&&!c.can_story)||(section==='diary'&&!c.can_diary))){toast('لا تملك صلاحية النشر.');return;}
 R.section=section;R.fileKey='';R.fileType='';R.fileUrl='';var text='',privacy=0,flags={replies:1,reactions:1};
 if(editId){if(section==='story'&&R.currentStory){text=R.currentStory.story_description||'';privacy=parseInt(R.currentStory.story_privacy,10)||0;flags={replies:parseInt(R.currentStory.story_show_replies,10)!==0,reactions:parseInt(R.currentStory.story_show_reactions,10)!==0};}
 else{var node=$('#boom_gen'+editId),postText=node.find('.post_content').get(0);text=(postText?(postText.innerText||postText.textContent):'').trim();privacy=node.find('.post_title .fa-lock').length?1:0;flags={replies:node.attr('data-show-replies')!=='0',reactions:node.attr('data-show-likes')!=='0'};}}
 modal(composerHtml(section,text,privacy,editId,flags));$('#rws-modal-root').data('edit-id',editId||0).data('section',section);
 });
};
function refreshPrices(){var text=$.trim($('#news_data').val()).length>0,section=R.section,media=R.fileType;$('#rws-price-preview').html(priceMarkup(section,media,text));if(needsCurrencyChoice(section,media,text)){if(!$('#rws-currency').length)$('#rws-price-preview').after('<div class="rws-privacy-row"><label>عملة الدفع</label><select id="rws-currency"><option value="gold">ذهب</option><option value="ruby">ياقوت</option></select></div>');}else $('#rws-currency').closest('.rws-privacy-row').remove();}
function privacyNotice(isPrivate){
 $('.rws-privacy-notice').remove();
 var subject=R.section==='diary'?'المنشور':'القصة';
 var message=isPrivate?(subject+' خاص — لن يراه إلا أصدقاؤك.'):(subject+' عام — سيتمكن جميع الأعضاء من رؤيته.');
 $('<div class="rws-privacy-notice '+(isPrivate?'is-private':'is-public')+'" role="status"></div>').text(message).appendTo('body');
 setTimeout(function(){$('.rws-privacy-notice').fadeOut(180,function(){$(this).remove();});},2600);
}
$(document).on('change','#rws-privacy',function(){var isPrivate=$(this).is(':checked');$('#rws-privacy-label').text(isPrivateLabel(isPrivate));privacyNotice(isPrivate);});
$(document).on('input','#news_data',refreshPrices);$(document).on('change','#rws-currency',refreshPrices);
$(document).on('click','#rws-settings-toggle',function(){
 $('#rws-options-overlay').remove();
 var html='<div id="rws-options-overlay" class="rws-options-overlay"><div class="rws-options-card" role="dialog" aria-modal="true"><div class="rws-options-head"><button type="button" id="rws-options-close" aria-label="إغلاق">×</button><strong>خيارات المنشور</strong></div><label class="rws-option-row"><span>تعليقات المنشور</span><span class="rws-switch"><input id="rws-option-replies" type="checkbox" '+(R.postOptions.replies?'checked':'')+'><i></i></span></label><label class="rws-option-row"><span>إعجابات المنشور</span><span class="rws-switch"><input id="rws-option-reactions" type="checkbox" '+(R.postOptions.reactions?'checked':'')+'><i></i></span></label></div></div>';
 $('#rws-modal-root').append(html);
});
$(document).on('change','#rws-option-replies',function(){R.postOptions.replies=$(this).is(':checked')?1:0;});
$(document).on('change','#rws-option-reactions',function(){R.postOptions.reactions=$(this).is(':checked')?1:0;});
$(document).on('click','#rws-options-close',function(){$('#rws-options-overlay').remove();});
$(document).on('click','#rws-options-overlay',function(e){if($(e.target).is('#rws-options-overlay'))$(this).remove();});
$(document).on('click','#rws-emo-toggle',function(){var box=$('#rws-emo-box');if(box.children().length){box.toggle();return;}$.post(endpoint+'rws_smilies.php',{token:window.utk||''},function(html){box.html(html).css('display','flex');});});
$(document).on('change','#rws-file',function(){var file=this.files&&this.files[0];if(!file)return;var root=$('#rws-modal-root'),section=R.section,editId=parseInt(root.data('edit-id'),10)||0,fd=new FormData();fd.append('file',file);fd.append('section',section);if(editId)fd.append('edit_id',editId);fd.append('token',window.utk||'');$('#rws-compose-status').text('جارٍ رفع الملف…');$.ajax({url:endpoint+'rws_upload.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',success:function(r){if(!r.ok){$('#rws-compose-status').text(r.message||'فشل الرفع.');return;}R.fileKey=r.data.key;R.fileType=r.data.type;R.fileUrl=r.data.url;$('#rws-compose-status').text('تم تجهيز الملف.');var html='';if(r.data.type==='image')html='<img src="'+esc(r.data.url)+'" alt="">';else if(r.data.type==='video')html='<video src="'+esc(r.data.url)+'" controls></video>';else html='<i class="fa fa-volume-up"></i> '+esc(file.name);$('#rws-upload-preview').html(html).show();refreshPrices();},error:function(){$('#rws-compose-status').text('تعذر رفع الملف.');}});});
$(document).on('click','#rws-submit',function(){var root=$('#rws-modal-root'),editId=parseInt(root.data('edit-id'),10)||0,section=root.data('section'),text=$.trim($('#news_data').val()),privacy=$('#rws-privacy').is(':checked')?1:0,flags={show_replies:R.postOptions.replies?1:0,show_reactions:R.postOptions.reactions?1:0};if(!text&&!R.fileKey&&!editId){$('#rws-compose-status').text('أضف نصًا أو ملفًا.');return;}var btn=$(this);btn.prop('disabled',true).text('جارٍ الحفظ…');
 if(editId){var op=section==='story'?'story_edit':'diary_edit',idData=section==='story'?{story_id:editId}:{diary_id:editId};var change=$.extend(idData,{text:text,privacy:privacy,show_replies:flags.show_replies,show_reactions:flags.show_reactions});if(R.fileKey)change.file_key=R.fileKey;api(op,change,function(r){btn.prop('disabled',false).text('حفظ التعديل');if(!r.ok){$('#rws-compose-status').text(r.message||'تعذر الحفظ.');return;}closeModal();toast('تم التعديل.');if(section==='story')rwsReloadCurrentStory();else getSwNews();});return;}
 api('create',$.extend({section:section,text:text,file_key:R.fileKey,privacy:privacy,currency:$('#rws-currency').val()||'gold'},flags),function(r){btn.prop('disabled',false).text('نشر الآن');if(!r.ok){$('#rws-compose-status').text(r.message||'فشل النشر.');return;}closeModal();toast(r.message||'تم النشر.');if(section==='diary'){if(r.data&&r.data.html){$('#container_news .empty_zone').remove();$('#container_news').prepend(r.data.html);}}else if(typeof getSwNews==='function')getSwNews();refreshAvatarRings();});
});
window.rwsCloseHub=function(){if(typeof closeLeft==='function')closeLeft();else $('.left_panel').hide();};
window.rwsToggleDiary=function(id,btn){var b=$('#rws-diary-body-'+id);var collapsed=b.hasClass('rws-collapsed');b.toggleClass('rws-collapsed',!collapsed);$(btn).html(collapsed?'<i class="fa fa-minus"></i> إغلاق المحتوى':'<i class="fa fa-plus"></i> فتح المحتوى');};
window.rwsDiaryAction=function(op,id){if(op==='diary_delete'&&!confirm('هل تريد حذف اليومية؟'))return;api(op,{diary_id:id},function(r){if(!r.ok){toast(r.message||'تعذر التنفيذ.');return;}if(op==='diary_delete')$('#boom_gen'+id).remove();else getSwNews();toast(r.message||'تم.');});};
window.rwsEditDiary=function(id){window.rwsOpenComposer('diary',id);};
window.rwsOpenStories=function(ownerId){loadConfig(function(){api('story_list',{user_id:ownerId},function(r){if(!r.ok||!r.data||!r.data.items||!r.data.items.length){toast(r.message||'لا توجد قصص متاحة.');return;}R.storyItems=r.data.items;R.storyIndex=0;R.openedOwner=parseInt(ownerId,10)||0;rwsRenderCurrentStory();});});};
window.rwsCloseViewer=function(){stopTimer();$('#rws-viewer').remove();R.currentStory=null;setTimeout(function(){refreshAvatarRings();if(typeof getSwNews==='function'&&$('.left_panel:visible').length)getSwNews();},250);};
function syncViewerViewport(){
 var viewer=document.getElementById('rws-viewer');if(!viewer)return;
 var host=document.getElementById('global_chat'),rect=host&&host.getBoundingClientRect?host.getBoundingClientRect():null;
 if(!rect||rect.width<80||rect.height<80){viewer.style.left='0px';viewer.style.right='0px';viewer.style.top='0px';viewer.style.bottom='0px';return;}
 viewer.style.left=Math.max(0,rect.left)+'px';viewer.style.right=Math.max(0,window.innerWidth-rect.right)+'px';viewer.style.top=Math.max(0,rect.top)+'px';viewer.style.bottom=Math.max(0,window.innerHeight-rect.bottom)+'px';
}
function ensureViewer(){if($('#rws-viewer').length){syncViewerViewport();return;} $('body').append('<div id="rws-viewer"><div class="rws-viewer-stage"></div><div class="rws-viewer-top"><button class="rws-back" type="button" aria-label="رجوع"><i class="fa fa-arrow-right"></i></button><span class="rws-viewer-pin" style="display:none"><i class="fa fa-thumb-tack"></i></span><div class="rws-viewer-owner"></div><button class="rws-viewer-more" type="button" aria-label="المزيد"><i class="fa fa-ellipsis-v"></i></button></div><div class="rws-story-progress"><span></span></div><div class="rws-story-owner-menu"></div><div class="rws-viewer-actions"></div><div class="rws-viewers-sheet"><div class="rws-viewers-panel"><div class="rws-viewers-head">المشاهدات والتفاعلات</div><div class="rws-viewers-list"></div></div></div><div class="rws-viewer-reply-box"><textarea id="rws-story-reply-input" maxlength="1500" placeholder="اكتب ردًا…"></textarea><button type="button" id="rws-send-story-reply">إرسال</button></div></div>');syncViewerViewport();var v=$('#rws-viewer');v.on('click','.rws-back',window.rwsCloseViewer);v.on('click','.rws-viewer-more',rwsToggleStoryMenu);v.on('click','.rws-viewers-btn',rwsLoadViewers);v.on('click','.rws-viewer-reply-box textarea',function(){ $(this).trigger('focus'); });v.on('click','#rws-send-story-reply',rwsSendStoryReply);v.on('click','.rws-story-reaction',function(){rwsReact(parseInt($(this).data('type'),10));});v.on('click','.rws-viewers-sheet',function(e){if($(e.target).is('.rws-viewers-sheet'))$(this).hide();});v.on('click','.rws-story-caption .rws-caption-more',function(e){e.stopPropagation();var c=$(this).closest('.rws-story-caption');c.toggleClass('expanded');$(this).text(c.hasClass('expanded')?'عرض أقل...':'عرض المزيد...');});v.on('click','.rws-story-owner-menu button',rwsOwnerMenuClick);v.on('mousedown touchstart','.rws-viewer-stage',rwsPauseStart);v.on('mouseup touchend touchcancel','.rws-viewer-stage',rwsPauseEnd);v.on('click','.rws-viewer-stage',function(e){if(R.longPressed){R.longPressed=false;e.preventDefault();e.stopImmediatePropagation();return;}if($(e.target).closest('video,audio,button').length)return;var x=e.originalEvent&&e.originalEvent.changedTouches?e.originalEvent.changedTouches[0].clientX:e.clientX;var rect=this.getBoundingClientRect(),mid=rect.left+rect.width/2;if(x<mid)rwsNextStory();else rwsPrevStory();});}
function stopTimer(){if(R.timer){clearTimeout(R.timer);R.timer=null;}if(R.tick){clearInterval(R.tick);R.tick=null;}R.paused=false;}
function startTimer(seconds){stopTimer();R.remaining=seconds*1000;R.started=Date.now();R.paused=false;R.tick=setInterval(function(){if(R.paused)return;var elapsed=Date.now()-R.started;var left=Math.max(0,R.remaining-elapsed);$('.rws-story-progress span').css('width',((seconds*1000-left)/(seconds*1000)*100)+'%');if(left<=0){stopTimer();rwsNextStory();}},80);}
function rwsPauseStart(){if(R.paused)return;R.longPressed=false;setTimeout(function(){if(!R.pauseTouch)return;R.longPressed=true;R.paused=true;R.remaining=Math.max(0,R.remaining-(Date.now()-R.started));var media=$('.rws-viewer-stage').find('video,audio').get(0);if(media&& !media.paused)media.pause();},250);R.pauseTouch=true;}
function rwsPauseEnd(){R.pauseTouch=false;if(R.paused){R.paused=false;R.started=Date.now();var media=$('.rws-viewer-stage').find('video,audio').get(0);if(media&&media.paused)media.play().catch(function(){});else if(!media&&R.remaining>0){var seconds=Math.max(1,Math.ceil(R.remaining/1000));startTimer(seconds);}}}
function rwsRenderCurrentStory(){if(R.storyIndex<0||R.storyIndex>=R.storyItems.length){window.rwsCloseViewer();return;}var st=R.storyItems[R.storyIndex];api('story_view',{story_id:st.story_id},function(r){if(!r.ok){rwsNextStory();return;}R.currentStory=r.data.story;renderStory(R.currentStory);});}
function renderStory(st){ensureViewer();var v=$('#rws-viewer'),storyLines=!!(R.cfg&&R.cfg.stories&&parseInt(R.cfg.stories.line_breaks_enabled,10)===1),lineClass=storyLines?' rws-linebreaks':'';$('#rws-story-reply-input').attr('data-rws-line-breaks',storyLines?'1':'0');v.show();var ownerSub=(st.owner_rank_html||'')+'<b>'+esc(st.owner_rank_label||'')+'</b>';
 var ownerRoom=st.owner_room_name?'<em>'+esc(st.owner_room_name)+'</em>':'';
 var ownerTime=st.owner_time_label?'<em>'+esc(st.owner_time_label)+'</em>':'';
 $('.rws-viewer-owner').html('<img src="'+esc(st.owner_tumb)+'"><span><b>'+esc(st.owner_name)+'</b><small class="rws-rank-line">'+ownerSub+'</small><small class="rws-room-time">'+ownerRoom+(ownerRoom&&ownerTime?' · ':'')+ownerTime+'</small></span>');var media='',type=st.story_type||'text',src=st.story_source||'';if(type==='image'||type==='img'||type==='photo'){media='<img class="rws-viewer-media" src="'+esc(src)+'" alt="">';}else if(type==='video'||type==='mp4'){media='<video class="rws-viewer-media rws-viewer-video" src="'+esc(src)+'" playsinline controls autoplay></video>';}else if(type==='audio'||type==='voice'){media='<div class="rws-viewer-audio-wrap"><i class="fa fa-volume-up fa-2x"></i><p>مقطع صوتي</p><audio class="rws-viewer-audio" src="'+esc(src)+'" controls autoplay></audio></div>';}else{media='<div class="rws-story-text'+lineClass+'">'+esc(st.story_description||'')+'</div>';}
$('.rws-viewer-stage').html(media);
var caption=st.story_description&&type!=='text'?'<div class="rws-story-caption'+lineClass+'">'+esc(st.story_description)+'<button type="button" class="rws-caption-more">عرض المزيد...</button></div>':'';v.find('.rws-story-caption').remove();if(caption){
 $('.rws-viewer-stage').append(caption);
 setTimeout(function(){var box=$('.rws-story-caption').get(0);if(box && box.scrollHeight<=box.clientHeight+2)$(box).find('.rws-caption-more').hide();},0);
}
var isOwner=parseInt(st.is_owner,10)===1;
var actions='';if(isOwner&&parseInt(st.can_viewers||0,10)){actions+='<button type="button" class="rws-viewers-btn"><i class="fa fa-eye"></i> '+(st.view_count||0)+' المشاهدات</button>'; }else if(!isOwner){if(parseInt(st.can_react||0,10))actions+='<div class="rws-story-reactions">'+[1,2,3,4].map(function(n){var names=['like','dislike','love','funny'];var count=st.reaction_counts&&st.reaction_counts[n]?st.reaction_counts[n]:0;var selected=parseInt(st.my_reaction,10)===n?'style="background:rgba(117,87,200,.55)"':'';return '<button type="button" class="rws-story-reaction" data-type="'+n+'" '+selected+'><img src="'+esc(reactionIcon(n))+'" alt=""><span class="rws-count">'+count+'</span></button>';}).join('')+'</div>';}
$('.rws-viewer-actions').html(actions);$('.rws-viewer-reply-box').css('display',parseInt(st.can_reply||0,10)?'flex':'none');
var menu='';if(st.can_edit)menu+='<button data-action="edit">تعديل</button>';if(st.can_pin&&parseInt(st.story_privacy,10)===0)menu+='<button data-action="pin">'+(parseInt(st.story_pinned,10)?'إلغاء التثبيت':'تثبيت')+'</button>';if(st.can_delete)menu+='<button data-action="delete">حذف</button>';if(!isOwner&&parseInt(st.can_report||0,10)===1)menu+='<button data-action="report">إبلاغ عن القصة</button>'; 
$('.rws-story-owner-menu').html(menu||'<button data-action="close">إغلاق</button>').hide();$('.rws-viewer-pin').toggle(parseInt(st.story_pinned,10)===1);if(type==='video'||type==='mp4'||type==='audio'||type==='voice'){var mediaEl=$('.rws-viewer-stage').find('video,audio').get(0);if(mediaEl){mediaEl.addEventListener('ended',rwsNextStory,{once:true});mediaEl.addEventListener('play',stopTimer,{once:true});}}else{loadConfig(function(c){startTimer(parseInt(c.stories&&c.stories.display_seconds,10)||7);});}
}
function rwsNextStory(){stopTimer();R.storyIndex++;if(R.storyIndex>=R.storyItems.length){window.rwsCloseViewer();return;}rwsRenderCurrentStory();}
function rwsPrevStory(){stopTimer();R.storyIndex=Math.max(0,R.storyIndex-1);rwsRenderCurrentStory();}
function rwsToggleStoryMenu(){$('.rws-story-owner-menu').toggle();}
function rwsOwnerMenuClick(){var action=$(this).data('action'),st=R.currentStory;if(!st)return;if(action==='report'){window.rwsOpenReport('story',parseInt(st.story_id,10));$('.rws-story-owner-menu').hide();return;}if(action==='close'){ $('.rws-story-owner-menu').hide(); return; }if(action==='delete'){if(!confirm('حذف هذه القصة؟'))return;api('story_delete',{story_id:st.story_id},function(r){if(r.ok){toast('تم حذف القصة.');window.rwsCloseViewer();if(typeof getSwNews==='function')getSwNews();}else toast(r.message||'تعذر الحذف.');});}else if(action==='edit'){window.rwsOpenComposer('story',st.story_id);}else if(action==='pin'){api('story_pin',{story_id:st.story_id},function(r){if(r.ok){st.story_pinned=r.data.pinned;toast(r.data.pinned?'تم تثبيت القصة.':'تم إلغاء التثبيت.');$('.rws-story-owner-menu').hide();if(typeof getSwNews==='function')getSwNews();}else toast(r.message||'تعذر التثبيت.');});}else $('.rws-story-owner-menu').hide();}
function rwsReact(type){if(!R.currentStory)return;api('story_react',{story_id:R.currentStory.story_id,reaction:type},function(r){if(r.ok){R.currentStory.my_reaction=type;R.currentStory.reaction_counts=r.data.counts||R.currentStory.reaction_counts;$('.rws-story-reaction').each(function(){var n=parseInt($(this).data('type'),10);$(this).find('.rws-count').text(R.currentStory.reaction_counts[n]||0);$(this).css('background',n===type?'rgba(117,87,200,.55)':'rgba(255,255,255,.13)');});toast('تم تسجيل تفاعلك.');}else toast(r.message||'تعذر التفاعل.');});}
function rwsSendStoryReply(){var text=$.trim($('#rws-story-reply-input').val());if(!text||!R.currentStory)return;api('story_reply',{story_id:R.currentStory.story_id,text:text},function(r){if(r.ok){$('#rws-story-reply-input').val('');$('.rws-viewer-reply-box').hide();toast(r.message||'تم إرسال الرد.');}else toast(r.message||'تعذر إرسال الرد.');});}
function rwsViewerPersonHtml(p,includeReply){
 var reaction=p.reaction_type?'<img class="rws-person-reaction" src="'+esc(reactionIcon(parseInt(p.reaction_type,10)))+'">':'';
 var reply='';
 if(includeReply&&p.reply_text){
  var full=String(p.reply_text),replyLines=!!(R.cfg&&R.cfg.stories&&parseInt(R.cfg.stories.line_breaks_enabled,10)===1);
  reply='<small class="rws-person-reply"><span class="rws-person-reply-text'+(replyLines?' rws-linebreaks':'')+'">'+esc(full)+'</span><button type="button" class="rws-person-reply-more" data-full="'+esc(full)+'" style="display:none">عرض المزيد</button></small>';
 }
 var rank=(p.rank_html||'')+'<b>'+esc(p.rank_label||'')+'</b>';
 var time=p.time_label?'<small class="rws-person-time">'+esc(p.time_label)+'</small>':'';
 return '<div class="rws-viewer-person" data-user="'+p.user_id+'"><img src="'+esc(p.user_tumb)+'"><div class="rws-person-meta"><b>'+esc(p.user_name)+'</b><small class="rws-rank-line">'+rank+'</small>'+time+reply+'</div>'+reaction+'</div>';
}

function rwsViewerGroup(title,items,includeReply){if(!items.length)return'';return '<section class="rws-viewer-group"><div class="rws-viewer-group-title">'+title+' <span>'+items.length+'</span></div>'+items.map(function(p){return rwsViewerPersonHtml(p,includeReply);}).join('')+'</section>';}
function rwsLoadViewers(){if(!R.currentStory)return;api('story_viewers',{story_id:R.currentStory.story_id},function(r){if(!r.ok){toast(r.message||'قائمة المشاهدات غير متاحة.');return;}var items=r.data.items||[],engaged=items.filter(function(p){return parseInt(p.reaction_type,10)>0||!!p.reply_text;}),viewedOnly=items.filter(function(p){return parseInt(p.reaction_type,10)===0&&!p.reply_text;}),html=rwsViewerGroup('المشاهدات',viewedOnly,false)+rwsViewerGroup('التفاعلات والردود',engaged,true);$('.rws-viewers-list').html(html||'<div style="padding:15px;text-align:center">لا توجد مشاهدات بعد.</div>');setTimeout(function(){$('.rws-person-reply').each(function(){var text=$(this).find('.rws-person-reply-text').get(0),button=$(this).find('.rws-person-reply-more');if(text&&text.scrollHeight>text.clientHeight+1)button.show();else button.remove();});},0);$('.rws-viewers-sheet').css('display','flex');});}
$(document).on('click','.rws-person-reply-more',function(e){e.preventDefault();e.stopPropagation();var btn=$(this),box=btn.closest('.rws-person-reply');if(box.hasClass('is-expanded')){box.removeClass('is-expanded');btn.text('عرض المزيد');btn.data('expanded',false);}else{box.addClass('is-expanded');btn.text('عرض أقل');btn.data('expanded',true);}});
$(document).on('click','.rws-viewer-person',function(e){if($(e.target).closest('.rws-person-reply-more').length)return;var id=parseInt($(this).data('user'),10);if(id&&typeof getProfile==='function')getProfile(id);});
function rwsReloadCurrentStory(){if(!R.currentStory)return;var owner=R.currentStory.user_id;window.rwsOpenStories(owner);}
window.swNewsLike=function(id,type){api('diary_react',{diary_id:id,reaction:type},function(r){if(r.ok){$('.swNewsLike'+id).html(r.data.html);}else toast(r.message||'تعذر التفاعل.');});};
window.rwsV2Enabled=true;
window.rwsOpenReport=function(source,id){
 source=String(source||'');id=parseInt(id,10)||0;
 if(!id||['story','diary','diary_comment','diary_reply'].indexOf(source)<0){toast('تعذر فتح نموذج البلاغ.');return false;}
 $.post('system/box/report.php',{id:id,type:6,source:source});return false;
};
window.sxReply=function(id,item){
 var field=$(item),text=$.trim(field.val());if(!text||field.data('rwsSending'))return false;
 field.data('rwsSending',true).prop('disabled',true);
 api('comment_add',{diary_id:id,text:text},function(r){
  field.data('rwsSending',false).prop('disabled',false);
  if(r.ok){field.val('');var box=$('.ncmtbox'+id);box.prepend(r.data.html||'');$('#nrepcounts'+id).text(r.data.total||0).parent().removeClass('hidden');$('.ncmtboxwrap'+id).show();$('.ncmb'+id).show();$('.comment_count').removeClass('hidden');}
  else toast(r.message||'تعذر إضافة التعليق.');
 });return false;
};
window.loadSxComment=function(item,id){
 var trigger=$(item),wrap=$('.ncmtboxwrap'+id),data=String(trigger.attr('data')||'0');
 if(data==='1'){wrap.toggle();return;}
 trigger.attr('data','1');
 api('comments_load',{diary_id:id},function(r){
  if(!r.ok){trigger.attr('data','0');toast(r.message||'تعذر تحميل التعليقات.');return;}
  $('.ncmtbox'+id).html(r.data.html||'');$('.ncmb'+id).show();wrap.show();
  var more=$('.nmorebox'+id);more.empty();if(r.data.more){more.html('<button type="button" class="rws-load-more-comments" onclick="moreSxComment(this,'+id+')">عرض المزيد من التعليقات</button>');}
 });
};
window.moreSxComment=function(button,id){
 var box=$('.ncmtbox'+id),last=box.find('.rws-root-comment').last().attr('data-comment-id');
 if(!last)return;
 $(button).prop('disabled',true).text('جارٍ التحميل…');
 api('comments_more',{diary_id:id,before_id:parseInt(last,10)||0},function(r){
  if(!r.ok){$(button).prop('disabled',false).text('عرض المزيد من التعليقات');toast(r.message||'تعذر تحميل المزيد.');return;}
  box.append(r.data.html||'');if(!r.data.more) $('.nmorebox'+id).empty();else $(button).prop('disabled',false).text('عرض المزيد من التعليقات');
 });
};
window.rwsToggleCommentMenu=function(button){
 var menu=$(button).siblings('.rws-comment-menu');$('.rws-comment-menu').not(menu).hide();$('.rws-comment-reaction-picker').hide();menu.toggle();
};
window.rwsToggleCommentReactions=function(id,button){
 var picker=$(button).siblings('.rws-comment-reaction-picker');$('.rws-comment-reaction-picker').not(picker).hide();$('.rws-comment-menu').hide();picker.toggle();
};
window.rwsReactToComment=function(id,type,button){
 api('comment_react',{comment_id:id,reaction:type},function(r){
  if(!r.ok){toast(r.message||'تعذر حفظ التفاعل.');return;}
  var card=$('#rws-comment-'+id),icons={1:'like',2:'dislike',3:'love',4:'funny'},src=r.data.reaction?('default_images/reaction/'+icons[r.data.reaction]+'.svg'):'default_images/reaction/love.svg';
  card.find('.rws-comment-react-btn img').attr('src',src);card.find('.rws-comment-like-count').text(r.data.count||0);card.find('.rws-comment-reaction-picker').hide();
 });
};
window.rwsToggleCommentReply=function(id,button){
 var input=$('#rws-comment-reply-input-'+id);$('.rws-comment-menu,.rws-comment-reaction-picker').hide();input.toggle();if(input.is(':visible'))input.find('textarea').trigger('focus');
};
window.rwsSendNestedReply=function(postId,commentId,button){
 var area=$('#rws-comment-reply-input-'+commentId),field=area.find('textarea'),text=$.trim(field.val());if(!text)return;
 $(button).prop('disabled',true);
 api('comment_reply',{diary_id:postId,comment_id:commentId,text:text},function(r){
  $(button).prop('disabled',false);if(!r.ok){toast(r.message||'تعذر إرسال الرد.');return;}
  field.val('');area.hide();var parent=$('#rws-comment-'+commentId),main=parent.children('.rws-comment-main'),children=parent.hasClass('rws-root-comment')?main.children('.rws-comment-thread'):main.children('.rws-thread-children');
  if(!children.length){children=$('<div class="rws-thread-children"></div>').appendTo(main);}
  var rootCard=parent.hasClass('rws-root-comment')?parent:parent.closest('.rws-root-comment'),rootId=parseInt(rootCard.attr('data-comment-id'),10)||0;
  var existingReplies=rootCard.find('.rws-reply-card').length,newReply=$(r.data.html||'');
  if(existingReplies>0||!parent.hasClass('rws-root-comment'))newReply.addClass('rws-reply-hidden');
  children.append(newReply);
  var allReplies=rootCard.find('.rws-reply-card').length,hiddenCount=Math.max(0,allReplies-1),more=rootCard.children('.rws-comment-main').children('.rws-comment-thread').children('.rws-thread-more');
  if(hiddenCount>0){
   if(!more.length){more=$('<button type="button" class="rws-thread-more"></button>').attr('onclick','rwsExpandThread('+rootId+',this)').appendTo(rootCard.children('.rws-comment-main').children('.rws-comment-thread'));}
   more.text('عرض المزيد ('+hiddenCount+')');
  }else{more.remove();}
  var count=$('#nrepcounts'+postId);count.text(r.data.total||0).parent().removeClass('hidden');
 });
};
window.rwsExpandThread=function(rootId,button){
 var root=$('#rws-comment-'+rootId);root.find('.rws-reply-hidden').removeClass('rws-reply-hidden');$(button).remove();
};
window.rwsEditComment=function(id){
 var card=$('#rws-comment-'+id),textNode=card.find('.rws-comment-text').first();if(!textNode.length||card.find('.rws-comment-editbox').length)return;
 var oldText=(textNode.get(0).innerText||textNode.text()),max=parseInt(card.attr('data-comment-max'),10)||500,lines=card.attr('data-comment-lines')==='1',box=$('<div class="rws-comment-editbox"><textarea></textarea><div><button type="button" class="rws-edit-save">حفظ</button><button type="button" class="rws-edit-cancel">إلغاء</button></div></div>');box.find('textarea').attr({'maxlength':max,'data-rws-line-breaks':lines?'1':'0'});
 box.find('textarea').val(oldText);textNode.hide().after(box);box.find('textarea').trigger('focus');
 box.on('click','.rws-edit-cancel',function(){box.remove();textNode.show();});
 box.on('click','.rws-edit-save',function(){var next=$.trim(box.find('textarea').val());if(!next)return;var btn=$(this).prop('disabled',true);api('comment_edit',{comment_id:id,text:next},function(r){btn.prop('disabled',false);if(!r.ok){toast(r.message||'تعذر تعديل التعليق.');return;}var rendered=$('<div>').html(r.data.html||'').find('.rws-comment-text').first();if(rendered.length)textNode.html(rendered.html());else textNode.text(r.data.text||next);textNode.show();box.remove();toast('تم تعديل التعليق.');});});
};
window.rwsDeleteComment=function(id){
 if(!confirm('هل تريد حذف هذا التعليق وجميع الردود التابعة له؟'))return;
 api('comment_delete',{comment_id:id},function(r){
  if(!r.ok){toast(r.message||'تعذر حذف التعليق.');return;}
  var card=$('#rws-comment-'+id),wasRoot=card.hasClass('rws-root-comment'),root=wasRoot?card:card.closest('.rws-root-comment');
  card.remove();
  if(!wasRoot&&root.length){
   var replies=root.find('.rws-reply-card'),visible=replies.not('.rws-reply-hidden'),more=root.children('.rws-comment-main').children('.rws-comment-thread').children('.rws-thread-more');
   if(visible.length===0&&replies.length>0)replies.first().removeClass('rws-reply-hidden');
   if(more.length){if(replies.length>1)more.text('عرض المزيد ('+(replies.length-1)+')');else more.remove();}
  }
  var postId=r.data.diary_id,count=$('#nrepcounts'+postId);count.text(r.data.total||0);if((r.data.total||0)<1)count.parent().addClass('hidden');toast('تم حذف التعليق.');
 });
};
function rwsScrollToDiary(node){
 if(!node||!node.length)return;var scroller=$('.left_panel:visible');
 if(scroller.length&&scroller[0].scrollTo){scroller[0].scrollTo({top:node.position().top+scroller.scrollTop()-35,behavior:'smooth'});}
 else $('html,body').animate({scrollTop:node.offset().top-35},260);
}
function rwsFetchDiaryIntoPanel(postId,callback){
 api('diary_get',{diary_id:postId},function(r){
  if(!r.ok){toast(r.message||'اليومية غير متاحة.');return;}
  var attempts=0;
  function attach(){
   var container=$('#container_news'),node=$('#boom_gen'+postId);
   if(!container.length){
    attempts++;
    if(attempts<80){setTimeout(attach,50);return;}
    toast('تعذر فتح صفحة اليوميات.');return;
   }
   if(!node.length){container.find('.empty_zone').remove();container.prepend(r.data.html);node=$('#boom_gen'+postId);}
   if(node.length)callback(node);else toast('تعذر عرض اليومية المطلوبة.');
  }
  attach();
 });
}
function rwsEnsureDiary(postId,callback){
 var node=$('#boom_gen'+postId),panelReady=$('#chat_left:visible').length&&$('#chat_left_data .rws-hub').length;
 if(node.length&&panelReady){callback(node);return;}
 if(typeof getSwNews==='function'){
  getSwNews(function(ok){if(ok===false){toast('تعذر تحميل لوحة اليوميات.');return;}rwsFetchDiaryIntoPanel(postId,callback);});
 } else {rwsFetchDiaryIntoPanel(postId,callback);}
}
function rwsFocusDiaryComment(postId,commentId){
 rwsEnsureDiary(postId,function(node){
  rwsScrollToDiary(node);
  api('comment_focus',{comment_id:commentId},function(r){
   if(!r.ok){toast(r.message||'التعليق لم يعد متاحًا.');return;}
   var box=$('.ncmtbox'+postId),wrap=$('.ncmtboxwrap'+postId),toggle=node.find('.load_comment');
   box.html(r.data.html||'');wrap.show();$('.ncmb'+postId).show();toggle.attr('data','1');
   var root=$('#rws-comment-'+r.data.root_id),target=$('#rws-comment-'+commentId);
   if(!target.length){toast('التعليق لم يعد موجودًا.');return;}
   root.find('.rws-reply-hidden').removeClass('rws-reply-hidden');root.find('.rws-thread-more').remove();
   setTimeout(function(){target.removeClass('rws-comment-pulse');void target[0].offsetWidth;target.addClass('rws-comment-pulse');rwsScrollToDiary(target);setTimeout(function(){target.removeClass('rws-comment-pulse');},1650);},150);
  });
 });
}
$(document).on('click','.rws-comment-dots',function(e){e.stopPropagation();});
$(document).on('click','.rws-comment-menu',function(e){e.stopPropagation();});
$(document).on('click','.rws-comment-reaction-picker',function(e){e.stopPropagation();});
$(document).on('click',function(e){if(!$(e.target).closest('.rws-comment-menu-wrap,.rws-comment-react-wrap').length){$('.rws-comment-menu,.rws-comment-reaction-picker').hide();}});
$(document).on('keydown','textarea[data-rws-line-breaks]',function(e){
 if(e.key!=='Enter')return;
 var field=$(this),enabled=field.attr('data-rws-line-breaks')==='1',shortcut=e.ctrlKey||e.metaKey;
 if(enabled&&!shortcut)return;
 e.preventDefault();
 if(!shortcut&&e.shiftKey)return;
 var form=field.closest('.sx_reply_form'),edit=field.closest('.rws-comment-editbox'),nested=field.closest('.rws-comment-reply-input');
 if(form.length){form.trigger('submit');return;}
 if(edit.length){edit.find('.rws-edit-save').trigger('click');return;}
 if(nested.length){nested.find('button:first').trigger('click');return;}
 if(field.is('#rws-story-reply-input')){rwsSendStoryReply();}
});
$(document).on('click','.rws-open-diary-comment',function(e){
 var raw=String($(this).attr('data')||$(this).data('data')||''),parts=raw.split(':');var postId=parseInt(parts[0],10)||0,commentId=parseInt(parts[1],10)||0;
 if(!postId||!commentId)return;e.preventDefault();e.stopPropagation();rwsFocusDiaryComment(postId,commentId);
});
$(document).on('click','.nemot',function(){$('#rws-emo-box').hide();});
function applyAvatarRings(){if(!R.ringData.items)return;var settings=R.ringData.settings||{},map={};R.ringData.items.forEach(function(x){map[x.user_id]=x.state;});$('.rws-avatar-ring').removeClass('rws-avatar-ring').css('--rws-ring-color','');
function add(node,id,place){id=parseInt(id,10);if(!id||!map[id])return;var state=map[id];if(settings.places&&settings.places[state]&&settings.places[state][place]!==1)return;if(!node)return;var frameClass=String($(node).attr('class')||'');if(/frame/i.test(frameClass)||$(node).find('[data-frame],.rws_frame,.user_frame,.avatar_frame,.store_frame').length)return;var color=state==='private'?settings.private:(state==='seen'?settings.seen:settings.public),width=settings.width&&settings.width[state]?settings.width[state]:2;$(node).addClass('rws-avatar-ring').css({'--rws-ring-color':color,'outline-width':width+'px'}).attr('data-rws-story-user',id);}
$('.chat_avatar[data-id]').each(function(){add(this,$(this).attr('data-id'),'public_chat');});
$('.user_item[data-id]').each(function(){add($(this).find('.user_item_avatar').get(0),$(this).attr('data-id'),'online_list');});
$('.private_avatar .avatar_private[data]').each(function(){add($(this).parent().get(0),$(this).attr('data'),'private_chat');});
if(R.profileUser){add($('#proav').get(0),R.profileUser,'profile');}
}
function refreshAvatarRings(){ $.ajax({url:endpoint+'rws_ring_users.php',type:'POST',dataType:'json',data:{token:window.utk||''},success:function(r){if(r&&r.ok){R.ringData=r;applyAvatarRings();}}}); }
$(document).on('click','.chat_avatar.rws-avatar-ring,.user_item_avatar.rws-avatar-ring,.private_avatar.rws-avatar-ring,#proav.rws-avatar-ring',function(e){var id=parseInt($(this).attr('data-rws-story-user'),10);if(!id){id=parseInt($(this).closest('.user_item').attr('data-id'),10)||parseInt($(this).find('.avatar_private').attr('data'),10)||R.profileUser;}if(!id)return;e.preventDefault();e.stopImmediatePropagation();window.rwsOpenStories(id);});
var oldGetProfile=window.getProfile;if(typeof oldGetProfile==='function'&&!oldGetProfile.__rwsWrapped){window.getProfile=function(id){R.profileUser=parseInt(id,10)||0;var result=oldGetProfile.apply(this,arguments);setTimeout(applyAvatarRings,400);return result;};window.getProfile.__rwsWrapped=true;}
$(document).on('click','.rws-open-story',function(e){var id=parseInt($(this).attr('data'),10)||parseInt($(this).data('data'),10)||0;if(!id)return;e.preventDefault();api('story_get',{story_id:id},function(r){if(r.ok){if(typeof getSwNews==='function')getSwNews();window.rwsOpenStories(r.data.user_id);}else toast(r.message||'القصة غير متاحة.');});});
$(document).on('click','.rws-open-diary',function(e){var id=parseInt($(this).attr('data'),10)||parseInt($(this).data('data'),10)||0;if(!id)return;e.preventDefault();rwsEnsureDiary(id,function(node){node.addClass('rws-notify-target');rwsScrollToDiary(node);setTimeout(function(){node.removeClass('rws-notify-target');},2200);});});
var observerTarget=document.body;if(window.MutationObserver&&observerTarget){var mo=new MutationObserver(function(){if(R.ringData.items&&R.ringData.items.length)applyAvatarRings();});mo.observe(observerTarget,{childList:true,subtree:true});}
$(function(){loadConfig(function(){refreshAvatarRings();setInterval(refreshAvatarRings,45000);});});
})(window.jQuery);
