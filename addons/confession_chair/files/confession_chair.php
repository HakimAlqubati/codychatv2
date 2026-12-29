<?php
if (!isset($addons['addons']) || $addons['addons'] !== 'confession_chair' || empty($data['user_id'])) { return; }
$ccRow = $mysqli->query("SELECT settings_json FROM confession_chair_settings WHERE settings_id = 1 LIMIT 1");
$ccCfg = array();
if ($ccRow && $ccRow->num_rows) { $ccRowData = $ccRow->fetch_assoc(); $ccCfg = json_decode($ccRowData['settings_json'], true); }
if (!is_array($ccCfg)) $ccCfg = array();
// Expire timed-out sessions on the next normal chat page request as a fallback when no chair iframe is open.
$ccExpireNow = time();
$ccExpireStmt = $mysqli->prepare("UPDATE confession_chair_sessions SET session_status = 'ended', session_active_lock = NULL, ended_at = ? WHERE session_status = 'active' AND end_at <= ?");
if ($ccExpireStmt) { $ccExpireStmt->bind_param('ii', $ccExpireNow, $ccExpireNow); $ccExpireStmt->execute(); $ccExpireStmt->close(); }
$ccRank = (int)$data['user_rank'];
$ccPageRanks = isset($ccCfg['page_ranks']) && is_array($ccCfg['page_ranks']) ? array_map('intval', $ccCfg['page_ranks']) : array();
$ccMenuRanks = isset($ccCfg['viewer_ranks']) && is_array($ccCfg['viewer_ranks']) ? array_map('intval', $ccCfg['viewer_ranks']) : array();
$ccCanMenu = !empty($ccCfg['enabled']) && !empty($ccCfg['show_menu']) && in_array($ccRank, $ccMenuRanks, true);
$ccCanPage = !empty($ccCfg['enabled']) && in_array($ccRank, $ccPageRanks, true);
if (!$ccCanMenu && !$ccCanPage) return;
$ccLabel = function_exists('addonMenuLabelGet') ? addonMenuLabelGet('confession_chair', 'كرسي الاعتراف') : 'كرسي الاعتراف';
$ccLabel = htmlspecialchars($ccLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$ccToken = setToken();
$ccActionUrl = rtrim((string)$setting['domain'], '/') . '/addons/confession_chair/system/action.php';
?>
<style data-cfasync="false">
@font-face{font-family:CCChairAlmarai;src:url("<?php echo rtrim((string)$setting['domain'], '/') . '/addons/confession_chair/assets/fonts/Almarai-Light.ttf'; ?>") format("truetype");font-style:normal;font-weight:300;font-display:swap}
@font-face{font-family:CCChairAlmarai;src:url("<?php echo rtrim((string)$setting['domain'], '/') . '/addons/confession_chair/assets/fonts/Almarai-Regular.ttf'; ?>") format("truetype");font-style:normal;font-weight:400;font-display:swap}
@font-face{font-family:CCChairAlmarai;src:url("<?php echo rtrim((string)$setting['domain'], '/') . '/addons/confession_chair/assets/fonts/Almarai-Bold.ttf'; ?>") format("truetype");font-style:normal;font-weight:600;font-display:swap}
#cc-chair-overlay{position:fixed;display:none;z-index:99990;background:#f4f2f8;overflow:hidden;box-shadow:0 8px 30px rgba(0,0,0,.24);border:1px solid rgba(30,22,51,.12)}
#cc-chair-overlay.cc-open{display:block}
#cc-chair-frame{width:100%;height:100%;border:0;display:block;background:#f4f2f8}
.cc-chair-menu-icon{font-size:17px;line-height:1;color:#d69b12}
#cc-chair-menu-entry{cursor:pointer}
.cc-chair-native-reaction-zone{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 8px;border-bottom:1px solid #eee9f4}
.cc-chair-reaction-people{padding-top:6px}
.cc-chair-reaction-people .ulist_item{cursor:pointer}
.cc-chair-native-reaction-choice{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-width:96px;padding:8px 14px;border:1px solid #ded6eb;border-radius:8px;background:#fff;color:#493b61;cursor:pointer;font:inherit}
.cc-chair-native-reaction-choice:hover{background:#f7f4fc;border-color:#cfc2e3}
.cc-chair-native-reaction-choice.is-selected{background:#f2ecfb;border-color:#6231b8;color:#451b8f}
.cc-chair-native-reaction-zone img{width:24px;height:24px}
.cc-chair-native-reaction-zone span{font-size:12px}
.cc-chair-native-reaction-count{margin-right:auto;color:#796f88;font-size:11px}
.cc-chair-badge-host{position:relative!important}
.cc-chair-count-badge{position:absolute;z-index:20;top:-7px;right:-7px;display:none;align-items:center;justify-content:center;width:var(--cc-chair-badge-size,22px);height:var(--cc-chair-badge-size,22px);min-width:var(--cc-chair-badge-size,22px);padding:0 3px;border-radius:50%;background:var(--cc-chair-badge-bg,#d8a52b);color:var(--cc-chair-badge-color,#17120a);font-size:var(--cc-chair-badge-font,12px);font-weight:700;line-height:1;border:1px solid rgba(35,22,0,.2);box-shadow:0 2px 5px rgba(0,0,0,.25);font-variant-numeric:tabular-nums;pointer-events:none;white-space:nowrap}
.cc-chair-count-badge.cc-show{display:inline-flex}
#head_burger.cc-chair-head-host{position:relative}
#head_burger .cc-chair-head-badge{top:2px;right:2px}
.cc-chair-menu-entry .left_menu_icon,#left_main_content .cc-chair-menu-entry .fmenu_icon{position:relative}
.cc-chair-menu-entry .cc-chair-menu-badge{top:-6px;right:-6px}
#cc-chair-start-banner{position:fixed;z-index:100005;top:0;left:0;right:0;width:100%;display:flex;align-items:center;justify-content:center;gap:10px;height:44px;padding:4px 14px;background:#d8a52b;color:#201600;box-shadow:0 5px 16px rgba(0,0,0,.22);border-bottom:1px solid rgba(90,57,0,.28);transform:translateY(-115%);opacity:0;visibility:hidden;transition:transform .22s ease,opacity .22s ease,visibility .22s ease;direction:rtl;text-align:center;cursor:pointer;border:0;border-radius:0;appearance:none;font-family:CCChairAlmarai,sans-serif;outline-offset:-3px}
#cc-chair-start-banner.cc-visible{transform:translateY(0);opacity:1;visibility:visible}
#cc-chair-start-banner .cc-chair-banner-text{font:600 13px/1.4 CCChairAlmarai, sans-serif;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0}
#cc-chair-start-banner .cc-chair-banner-link{flex:0 0 auto;font:600 12px/1.4 CCChairAlmarai,sans-serif;text-decoration:underline;white-space:nowrap}
@media(max-width:420px){#cc-chair-start-banner{gap:7px;padding-inline:8px}#cc-chair-start-banner .cc-chair-banner-text{font-size:11px}#cc-chair-start-banner .cc-chair-banner-link{font-size:11px}}
@media(max-width:420px){.cc-chair-native-reaction-zone{flex-wrap:wrap}}
</style>
<div id="cc-chair-overlay" aria-hidden="true"><iframe id="cc-chair-frame" title="كرسي الاعتراف" loading="eager" referrerpolicy="same-origin"></iframe></div>
<button type="button" id="cc-chair-start-banner" aria-label="فتح كرسي الاعتراف"><span class="cc-chair-banner-text" id="cc-chair-banner-text"></span><span class="cc-chair-banner-link">اضغط هنا</span></button>
<script data-cfasync="false">
(function(){
 'use strict';
 if(window.__ccChairMenuBound){return;} window.__ccChairMenuBound=true;
 var canMenu=<?php echo $ccCanMenu ? 'true' : 'false'; ?>;
 var canPage=<?php echo $ccCanPage ? 'true' : 'false'; ?>;
 var label=<?php echo json_encode($ccLabel, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
 var rootUrl=<?php echo json_encode(rtrim((string)$setting['domain'], '/') . '/addons/confession_chair/page.php', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
 var actionUrl=<?php echo json_encode($ccActionUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
 var token=<?php echo json_encode($ccToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
 var overlay=document.getElementById('cc-chair-overlay');
 var frame=document.getElementById('cc-chair-frame');
 var banner=document.getElementById('cc-chair-start-banner');
 var bannerText=document.getElementById('cc-chair-banner-text');
 var pageOpen=false;
 var pollTimer=null;
 var bannerSession=0;
 var bannerHideTimer=null;
 var pendingReactionTarget=null;
 var noticePrefs={badge_enabled:true,badge_size:22,badge_font_size:12,badge_bg:'#d8a52b',badge_text_color:'#17120a'};
 function fit(){
  if(!overlay || !overlay.classList.contains('cc-open')) return;
  var head=document.getElementById('chat_head');
  var input=document.getElementById('main_input');
  var top=head ? Math.max(0,Math.round(head.getBoundingClientRect().bottom)) : 50;
  var bottom=0;
  if(input){var r=input.getBoundingClientRect(); if(r.height>0 && r.top<window.innerHeight) bottom=Math.max(0,Math.round(window.innerHeight-r.top));}
  overlay.style.top=top+'px'; overlay.style.bottom=bottom+'px'; overlay.style.left='0'; overlay.style.right='0';
 }
 function clearBadges(){document.querySelectorAll('.cc-chair-count-badge').forEach(function(b){b.textContent='';b.classList.remove('cc-show');});}
 function open(sessionId, questionId, kind){
  if(!canPage) return;
  pageOpen=true; clearBadges(); hideBanner();
  var params=[];
  if(sessionId) params.push('session='+encodeURIComponent(sessionId));
  if(questionId) params.push('question='+encodeURIComponent(questionId));
  if(kind) params.push('kind='+encodeURIComponent(kind));
  frame.src=rootUrl+(params.length?'?'+params.join('&'):'');
  overlay.classList.add('cc-open'); overlay.setAttribute('aria-hidden','false'); fit();
  setTimeout(fit,80); setTimeout(fit,350);
  if(typeof window.hideMenu==='function'){try{window.hideMenu('chat_left_menu');}catch(e){}}
 }
 function close(){overlay.classList.remove('cc-open'); overlay.setAttribute('aria-hidden','true'); pageOpen=false; pollNotice();}
 window.ccChairOpen=open; window.ccChairClose=close;
 function makeBadge(className){var badge=document.createElement('span');badge.className='cc-chair-count-badge '+className;badge.setAttribute('aria-label','جلسات كرسي الاعتراف الجديدة');return badge;}
 function addMenu(){
  var head=document.getElementById('head_burger');
  if(head && (canMenu||canPage) && !head.querySelector('.cc-chair-head-badge')){head.classList.add('cc-chair-head-host');head.classList.add('cc-chair-badge-host');head.appendChild(makeBadge('cc-chair-head-badge'));}
  if(!canMenu) return;
  var side=document.querySelector('#left_menu_content.bsidebar');
  if(side && !side.querySelector('.cc-chair-menu-entry')){
   var item=document.createElement('div'); item.className='bhover left_menu_item cc-chair-menu-entry'; item.title=label; item.setAttribute('role','button'); item.innerHTML='<div class="left_menu_icon"><span class="cc-chair-menu-icon">♛</span></div>';
   var sideIcon=item.querySelector('.left_menu_icon'); if(sideIcon){sideIcon.classList.add('cc-chair-badge-host');sideIcon.appendChild(makeBadge('cc-chair-menu-badge'));}
   item.addEventListener('click',function(){open(0,0,'');}); side.appendChild(item);
  }
  var fly=document.querySelector('#left_main_content');
  if(fly && !fly.querySelector('.cc-chair-menu-entry')){
   var item2=document.createElement('div'); item2.className='fmenu_item bhover lmenu_item cc-chair-menu-entry'; item2.innerHTML='<div class="fmenu_icon"><span class="cc-chair-menu-icon">♛</span></div><div class="fmenu_text">'+String(label).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];})+'</div>';
   var flyIcon=item2.querySelector('.fmenu_icon'); if(flyIcon){flyIcon.classList.add('cc-chair-badge-host');flyIcon.appendChild(makeBadge('cc-chair-menu-badge'));}
   item2.addEventListener('click',function(){open(0,0,'');}); fly.appendChild(item2);
  }
 }
 addMenu();
 document.addEventListener('DOMContentLoaded',addMenu);
 window.addEventListener('resize',fit,{passive:true});
 function safeColor(value,fallback){var color=String(value||'');return /^#[0-9a-fA-F]{6}$/.test(color)?color:fallback;}
 function applyBadgePrefs(data){
  noticePrefs.badge_enabled=!!data.badge_enabled;
  noticePrefs.badge_size=Math.max(14,Math.min(44,parseInt(data.badge_size,10)||22));
  noticePrefs.badge_font_size=Math.max(8,Math.min(24,parseInt(data.badge_font_size,10)||12));
  noticePrefs.badge_bg=safeColor(data.badge_bg,'#d8a52b');
  noticePrefs.badge_text_color=safeColor(data.badge_text_color,'#17120a');
  document.querySelectorAll('.cc-chair-count-badge').forEach(function(b){
   b.style.setProperty('--cc-chair-badge-size',noticePrefs.badge_size+'px');
   b.style.setProperty('--cc-chair-badge-font',noticePrefs.badge_font_size+'px');
   b.style.setProperty('--cc-chair-badge-bg',noticePrefs.badge_bg);
   b.style.setProperty('--cc-chair-badge-color',noticePrefs.badge_text_color);
  });
 }
 function setBadges(count,data){
  applyBadgePrefs(data||{});
  document.querySelectorAll('.cc-chair-count-badge').forEach(function(b){
   var visible=noticePrefs.badge_enabled && !pageOpen && count>0;
   b.textContent=visible?(count>999?'999+':String(count)):'';
   b.classList.toggle('cc-show',visible);
  });
 }
 function positionBanner(){if(!banner)return;var head=document.getElementById('chat_head');var top=head?Math.max(0,Math.round(head.getBoundingClientRect().bottom)):0;banner.style.top=top+'px';}
 function hideBanner(){if(bannerHideTimer!==null){window.clearTimeout(bannerHideTimer);bannerHideTimer=null;}if(banner)banner.classList.remove('cc-visible');bannerSession=0;}
 function showBanner(data){
  if(!banner||!canPage||pageOpen)return;
  var member=String(data.member_name||'عضو');
  var template=String(data.start_notice_text||'بدأ كرسي الاعتراف مع {member}');
  var phrase=template.replace(/\{member\}/g,member);
  bannerText.textContent=phrase;
  banner.style.height=Math.max(32,Math.min(100,parseInt(data.start_notice_height,10)||44))+'px';
  banner.style.backgroundColor=safeColor(data.start_notice_bg,'#d8a52b');
  banner.style.color=safeColor(data.start_notice_text_color,'#201600');
  if(bannerSession!==parseInt(data.session_id,10)){
   if(bannerHideTimer!==null)window.clearTimeout(bannerHideTimer);
   bannerSession=parseInt(data.session_id,10)||0;positionBanner();banner.classList.add('cc-visible');
   var remaining=Math.max(0,Math.min(10,parseFloat(data.remaining_seconds)||0));
   bannerHideTimer=window.setTimeout(hideBanner,remaining*1000);
  }
  else if(!banner.classList.contains('cc-visible')){positionBanner();banner.classList.add('cc-visible');}
 }
 function pollNotice(){
  if(!(canMenu||canPage)||pageOpen||document.hidden)return;
  var body=new URLSearchParams();body.set('action','notice_state');body.set('token',token);
  fetch(actionUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8','X-Requested-With':'XMLHttpRequest'},body:body.toString()})
   .then(function(response){if(!response.ok)throw new Error('notice request failed');return response.json();})
   .then(function(result){if(!result||!result.ok)return;setBadges(parseInt(result.unread_count,10)||0,result);if(result.show_banner)showBanner(result);else hideBanner();})
   .catch(function(){});
 }
 if(canMenu||canPage){
  addMenu();pollNotice();pollTimer=window.setInterval(pollNotice,2500);
  document.addEventListener('visibilitychange',function(){if(!document.hidden)pollNotice();});
 }
 window.addEventListener('resize',positionBanner,{passive:true});
 banner.addEventListener('click',function(){open(bannerSession,0,'');});
 function htmlEscape(value){return String(value==null?'':value).replace(/[&<>\"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":'&#39;'}[c];});}
 function openNativeReactionWindow(data){
  if(!canPage || typeof window.showModal!=='function') return;
  var kind=data.kind==='reply'?'reply':'question';
  var id=parseInt(data.id,10)||0;
  if(!id) return;
  var source=Array.isArray(data.reactionTypes)?data.reactionTypes:[];
  var counts=data.reactions && data.reactions.counts ? data.reactions.counts : {};
  var members=data.members && typeof data.members==='object' ? data.members : {};
  var mine=data.reactions ? parseInt(data.reactions.mine,10)||0 : 0;
  var menuRows='';
  var zones='';
  var allowedTypes=[];
  source.forEach(function(type){
   var reactionId=parseInt(type.id,10)||0;
   var asset=String(type.asset||'');
   var label=String(type.label||'');
   if(reactionId<1 || !label || allowedTypes.indexOf(reactionId)!==-1) return;
   try{var parsed=new URL(asset,window.location.href);if(parsed.origin!==window.location.origin || !/\/default_images\/reaction\/(like|dislike|love|funny)\.svg$/.test(parsed.pathname))return;asset=parsed.href;}catch(err){return;}
   allowedTypes.push(reactionId);
   var count=parseInt(counts[reactionId],10)||0;
   var active=(mine===reactionId || (!mine && allowedTypes.length===1));
   var zoneId='cc_chair_reaction_'+reactionId;
   menuRows+='<li class="modal_menu_item'+(active?' modal_selected':'')+'" data="ccChairReactionZones" data-z="'+zoneId+'"><img class="wlike_icon" src="'+htmlEscape(asset)+'"/><span class="plike_text">'+count+'</span></li>';
   var people=Array.isArray(members[reactionId])?members[reactionId]:[];
   var peopleHtml=people.map(function(person){
    var userId=parseInt(person.id,10)||0;
    var avatar='';
    try{var avatarUrl=new URL(String(person.avatar||''),window.location.href);if(avatarUrl.origin===window.location.origin && /(?:^|\/)(avatar|default_images\/avatar)\/[a-zA-Z0-9_.-]+$/.test(avatarUrl.pathname))avatar=avatarUrl.href;}catch(err){}
    if(!userId || !avatar) return '';
    var userColor=String(person.color||'').replace(/[^a-zA-Z0-9_ -]/g,'');
    return '<div class="ulist_item bbackhover cc-chair-reaction-user" data-user-id="'+userId+'"><div class="ulist_avatar"><img src="'+htmlEscape(avatar)+'" alt=""/></div><div class="ulist_name"><p class="username '+userColor+'">'+htmlEscape(person.name||'عضو')+'</p></div></div>';
   }).join('');
   if(!peopleHtml) peopleHtml='<div class="empty_zone">لا توجد تفاعلات من هذا النوع حتى الآن.</div>';
   var applyButton=data.canReact?'<button type="button" class="cc-chair-native-reaction-choice'+(mine===reactionId?' is-selected':'')+'" data-reaction-id="'+reactionId+'">'+(mine===reactionId?'إزالة التفاعل':'اختيار التفاعل')+'</button>':'';
   zones+='<div class="modal_zone'+(active?'':' hide_zone')+'" id="'+zoneId+'"><div class="cc-chair-native-reaction-zone"><span><img src="'+htmlEscape(asset)+'" alt=""/> '+htmlEscape(label)+'</span>'+applyButton+'</div><div class="cc-chair-reaction-people">'+peopleHtml+'</div></div>';
  });
  if(!menuRows) return;
  pendingReactionTarget=data.canReact?{kind:kind,id:id,allowedTypes:allowedTypes}:null;
  var html='<div class="modal_title">التفاعلات</div><div class="modal_content"><div class="modal_menu bpad10 bmargin20 modal_mborder"><ul>'+menuRows+'</ul></div><div id="ccChairReactionZones" class="box_height400 hpad5">'+zones+'</div></div>';
  window.showModal(html,400);
 }
 window.addEventListener('message',function(e){
  if(e.origin!==window.location.origin || e.source!==frame.contentWindow || !e.data || typeof e.data!=='object') return;
  if(e.data.type==='cc-chair-close') close();
  if(e.data.type==='cc-chair-focus' && e.data.question){try{frame.contentWindow.postMessage({type:'cc-chair-focus',question:e.data.question},window.location.origin);}catch(err){}}
  if(e.data.type==='cc-chair-open-reactions') openNativeReactionWindow(e.data);
 });
 document.addEventListener('click',function(e){
  var choice=e.target && e.target.closest ? e.target.closest('.cc-chair-native-reaction-choice') : null;
  if(!choice || !pendingReactionTarget || !frame || !frame.contentWindow) return;
  var reactionType=parseInt(choice.getAttribute('data-reaction-id'),10)||0;
  if(pendingReactionTarget.allowedTypes.indexOf(reactionType)===-1) return;
  try{frame.contentWindow.postMessage({type:'cc-chair-reaction-selected',kind:pendingReactionTarget.kind,id:pendingReactionTarget.id,reactionType:reactionType},window.location.origin);}catch(err){}
  pendingReactionTarget=null;
  if(typeof window.hideModal==='function') window.hideModal();
 },true);
 document.addEventListener('click',function(e){
  var user=e.target && e.target.closest ? e.target.closest('.cc-chair-reaction-user') : null;
  if(!user) return;
  var userId=parseInt(user.getAttribute('data-user-id'),10)||0;
  if(userId && typeof window.getProfile==='function'){window.hideModal();window.getProfile(userId);}
 },true);

 // Custom notifications from the native CodyChat notification table open this same page and item.
 document.addEventListener('click',function(e){
  var item=e.target && e.target.closest ? e.target.closest('.cc_chair_notification') : null;
  if(!item) return;
  var raw=item.getAttribute('data')||'';
  var parse=function(key){var m=raw.match(new RegExp('(?:^|\\s)'+key+'="([0-9a-z_-]+)"','i'));return m?m[1]:'';};
  var sid=parse('data-session'), qid=parse('data-question'), kind=parse('data-kind');
  if(!qid) return;
  e.preventDefault(); e.stopPropagation(); if(e.stopImmediatePropagation)e.stopImmediatePropagation();
  open(sid,qid,kind);
 },true);
})();
</script>
