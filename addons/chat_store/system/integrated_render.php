<?php
/* Native rendering layer for the 12 integrated customization services. */
if(!isset($mysqli,$data)) return;
if(!function_exists('csStoreEnsureSchema')) require_once __DIR__.'/integrated_lib.php';
csStoreEnsureSchema();
if(function_exists('csStoreEnsureExtensionSchema')) csStoreEnsureExtensionSchema();
if(function_exists('csStoreExpireSubscriptions')) csStoreExpireSubscriptions((int)($data['user_id']??0));
$csUsers=array();
$csNow=time();
$csq=$mysqli->query("SELECT e.user_id,e.effect_key,e.product_id,e.category_id,e.effect_value,e.effect_meta FROM cs_store_effects e LEFT JOIN cs_store_orders o ON o.user_id=e.user_id AND o.product_id=e.product_id AND e.product_id>0 AND o.order_status=1 LEFT JOIN cs_store_entitlements en ON en.user_id=e.user_id AND en.product_id=e.product_id AND en.is_active=1 AND (en.expires_at=0 OR en.expires_at>'".(int)$csNow."') WHERE (e.expires_at=0 OR e.expires_at>'".(int)$csNow."') AND (e.product_id=0 OR (o.order_id IS NOT NULL AND (o.expires_at=0 OR o.expires_at>'".(int)$csNow."')) OR en.user_id IS NOT NULL)");
if($csq){
    while($r=$csq->fetch_assoc()){
        $uid=(int)$r['user_id'];
        if(!isset($csUsers[$uid])) $csUsers[$uid]=array();
        $meta=json_decode($r['effect_meta'],true);
        $csUsers[$uid][$r['effect_key']]=is_array($meta)?$meta:array('value'=>$r['effect_value']);
    }
}
$csRoom=null;
$roomId=(int)$data['user_roomid'];
$csrq=$mysqli->query("SELECT effect_meta,effect_value FROM cs_store_room_effects WHERE room_id='".$roomId."' AND effect_key='room_appearance' AND (expires_at=0 OR expires_at>'".(int)$csNow."') LIMIT 1");
if($csrq && $csrq->num_rows){
    $csRoom=$csrq->fetch_assoc();
    $csRoom['meta']=json_decode($csRoom['effect_meta'],true);
}
$csOwn=$csUsers[(int)$data['user_id']]??array();
?>
<link rel="stylesheet" href="addons/chat_store/files/integrated_assets/Nick_Styles/Nick_Styles.css?v=1">
<link rel="stylesheet" href="addons/chat_store/files/integrated_assets/AA_fancy_name/fancy.css?v=1">
<link rel="stylesheet" href="addons/chat_store/files/integrated_assets/nick_colors/custom.css?v=1">
<link rel="stylesheet" href="css/fonts.css?v=1">
<link rel="stylesheet" href="addons/chat_store/files/integrated_assets/text_colors/text_colors.css?v=1">
<style id="cs-store-native-effects-css">
@keyframes csStoreGradientFlow{0%{background-position:0% 50%}100%{background-position:100% 50%}}
.cs-store-fancy-name{background-size:220% 220%!important;-webkit-background-clip:text!important;background-clip:text!important;color:transparent!important;animation:csStoreGradientFlow 4s ease-in-out infinite alternate;}
.cs-store-nick-style{display:inline-block;border-radius:5px;padding:1px 5px;box-shadow:0 1px 5px rgba(0,0,0,.16);background-size:200% 200%!important;-webkit-background-clip:text!important;background-clip:text!important;color:transparent!important;}
.cs-store-nick-gif{display:inline-block;min-width:1em;background-size:100% 100%!important;background-repeat:no-repeat!important;}
.cs-store-name-text{display:inline;}
#private_content.cs-store-native-private-bg{position:relative;isolation:isolate;background-image:none!important;}
#private_content.cs-store-native-private-bg:before{content:'';position:absolute;inset:0;background-image:var(--cs-store-private-image);background-position:center;background-size:cover;background-repeat:no-repeat;opacity:var(--cs-store-private-opacity,1);z-index:-1;pointer-events:none;}
</style>
<script data-cfasync="false">
(function($){
 if(!$||window.csStoreIntegratedEffectsLoaded)return;
 window.csStoreIntegratedEffectsLoaded=true;
 var map=<?php echo json_encode($csUsers,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
 var own=<?php echo json_encode($csOwn,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
 var room=<?php echo json_encode($csRoom,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
 function scopeFind(root,selector){var $r=$(root||document);return $r.filter(selector).add($r.find(selector));}
 function removeMatchingClasses($items,pattern){$items.each(function(){var el=this;if(!el.classList)return;Array.prototype.slice.call(el.classList).forEach(function(c){if(pattern.test(c))el.classList.remove(c);});});}
 function setAlias($el,text){
   $el.each(function(){
     var el=this;
     if(!el||!el.childNodes)return;
     var textNodes=[];
     Array.prototype.forEach.call(el.childNodes,function(n){if(n.nodeType===3 && n.nodeValue.trim()!=='')textNodes.push(n);});
     if(textNodes.length){textNodes[0].nodeValue=text;textNodes.slice(1).forEach(function(n){n.nodeValue='';});}
     else{
       var label=el.querySelector('.cs-store-name-text');
       if(label)label.textContent=text;
       else{var span=document.createElement('span');span.className='cs-store-name-text';span.textContent=text;el.insertBefore(span,el.firstChild);}
     }
   });
 }
 function applyName(id,e,root){
   var loc=e.locations||{};var selectors=[];
   if(loc.public_chat===undefined || !!loc.public_chat)selectors.push('.chat_log[data-user="'+id+'"] .username');
   if(loc.online_list===undefined || !!loc.online_list)selectors.push('.user_item[data-id="'+id+'"] .username');
   if((loc.private_chat===undefined || !!loc.private_chat) && String($('#private_av').attr('data')||'')===String(id))selectors.push('#private_name');
   var $names=selectors.length?scopeFind(root,selectors.join(',')):$([]);
   if(!$names.length)return;
   removeMatchingClasses($names,/^(?:bnfont\d+|nbgif\d+|nbackgif\d+|ncolor\d+|n2color\d+|n3color\d+|bcolor\d+|bgcolor\d+|bg2color\d+|bgradd\d+|bgif\d+|bgif_[a-f0-9]{8,24}|prograd\d+|pgrad\d+|cs-store-fancy-name|cs-store-nick-style|cs-store-nick-gif)$/i);
   $names.css({background:'',backgroundImage:'',color:'',backgroundClip:'',webkitBackgroundClip:'',textShadow:'',borderRadius:'',padding:'',boxShadow:'',backgroundSize:'',fontWeight:'',fontStyle:''});
   if(e.font)$names.addClass(e.font);
   if(e.text!==undefined && String(e.text)!=='')setAlias($names,String(e.text));
   if(e.class){
     $names.addClass(e.class);
     if(e.mode==='class' && /^(?:prograd|pgrad)\d+$/i.test(e.class))$names.addClass('cs-store-fancy-name');
     if(e.mode==='gif_text')$names.addClass('cs-store-nick-gif').css({backgroundSize:'100% 100%',webkitBackgroundClip:'text',backgroundClip:'text',color:'transparent'});
     else if(e.mode==='gif_bg')$names.addClass('cs-store-nick-gif').css({padding:'1px 5px',borderRadius:'5px'});
   }
   if(e.color)$names.css('color',e.color);
   if(e.background){
     $names.css({background:e.background});
     if(e.mode==='gradient')$names.addClass('cs-store-fancy-name');
     if(e.mode==='style')$names.addClass('cs-store-nick-style');
   }
   if(e.banner && /^addons\/chat_store\/files\/products\/[a-zA-Z0-9_.-]+\.(?:png|jpe?g|webp|gif)$/i.test(e.banner)){
     var banner=e.banner.replace(/[\"\\\r\n]/g,'');
     var bh=Math.max(16,Math.min(80,parseInt(e.banner_height,10)||30));var bw=Math.max(80,Math.min(400,parseInt(e.banner_max_width,10)||240));var by=Math.max(-30,Math.min(30,parseInt(e.banner_offset_y,10)||0));
     $names.css({display:'inline-block',position:'relative',backgroundImage:'url(\"'+banner+'\")',backgroundPosition:'center',backgroundRepeat:'no-repeat',backgroundSize:'100% 100%',padding:'0 12px',minHeight:bh+'px',height:bh+'px',lineHeight:bh+'px',maxWidth:'min(94vw,'+bw+'px)',verticalAlign:'middle',transform:'translateY('+by+'px)',whiteSpace:'nowrap',boxSizing:'border-box'});
   }
 }
 function applyOne(id,root){
   var e=map[id]||{};
   var name=e.name_appearance||{};
   if(name.color||name.background||name.class||name.font||name.text!==undefined||name.banner)applyName(id,name,root);
   var glow=e.userlist_glow||{};
   var glowLoc=glow.locations||{};
   if(glow.color && (glowLoc.online_list===undefined || !!glowLoc.online_list)){
     scopeFind(root,'.user_item[data-id="'+id+'"]')
       .css({boxShadow:'0 0 10px '+glow.color+', inset 0 0 4px '+glow.color,border:'1px solid '+glow.color,borderRadius:'7px'});
   }
   var msg=e.message_appearance||{};
   if(msg.color||msg.class||msg.font||msg.weight||msg.image||msg.message_banner){
     var msgLoc=msg.locations||{};
     var $messages=(msgLoc.public_chat===undefined || !!msgLoc.public_chat)?scopeFind(root,'.chat_log[data-user="'+id+'"] .mbubble,.chat_log[data-user="'+id+'"] .chat_tmessage'):$([]);
     removeMatchingClasses($messages,/^(?:bfont\d+|ncolor\d+|n2color\d+|n3color\d+|bcolor\d+|bgradd\d+|bgcolor\d+|bg2color\d+|bgif\d+)$/);
     if(msg.class)$messages.addClass(msg.class);
     if(msg.image && /^addons\/chat_store\/files\/user_uploads\/cs_[a-f0-9]{24}\.gif$/i.test(msg.image))$messages.css({backgroundImage:'url("'+msg.image+'")',backgroundSize:'100% 100%',webkitBackgroundClip:'text',backgroundClip:'text',color:'transparent'});
     if(msg.message_banner && /^addons\/chat_store\/files\/products\/[a-zA-Z0-9_.-]+\.(?:png|jpe?g|webp|gif)$/i.test(msg.message_banner)){var banner=msg.message_banner.replace(/[\"\\\r\n]/g,'');$messages.css({backgroundImage:'url(\"'+banner+'\")',backgroundSize:'100% 100%',backgroundPosition:'center',backgroundRepeat:'no-repeat'});}
     if(msg.color)$messages.css('color',msg.color);
     if(msg.font)$messages.addClass(msg.font);
     if(msg.weight){
       $messages.css({fontWeight:(msg.weight.indexOf('heavy')===0?'900':(msg.weight.indexOf('bold')!==-1?'700':'400')),fontStyle:(msg.weight.indexOf('ital')!==-1?'italic':'normal')});
     }
   }
   var mood=e.mood||{};
   var moodLoc=mood.locations||{};
   var $moods=(moodLoc.online_list===undefined || !!moodLoc.online_list)?scopeFind(root,'.user_item[data-id="'+id+'"] .list_mood'):$([]);
   if(mood.text!==undefined)$moods.text(mood.text);
   if(mood.color)$moods.css('color',mood.color);
 }
 function applyTheme(){
   var theme=own.chat_theme||{};
   if(!theme.background)return;
   $('.chat_head,.chat_footer,.modal_top,#large_modal_content .modal_top,.left_title,.top_background,.background_header,.emo_head').css('background',theme.background);
   if(String(theme.background).indexOf('linear-gradient')===0){$('.menui,.panel_bar,.sub_menu_icon,.theme_color').css({background:theme.background,webkitBackgroundClip:'text',backgroundClip:'text',color:'transparent'});}
   else $('.menui,.panel_bar,.sub_menu_icon,.theme_color').css('color',theme.background);
   $('.page_menu_icon').css('background',theme.background);
 }
 function applyRoom(){
   if(!room||!room.meta)return;
   var rm=room.meta;
   if(rm.css && /^(AA_room_style|ex_room_style)\/custom(?:-trans)?(?:[1-9]|1[0-5])?\.css$/.test(rm.group+'/'+rm.file)){
     var old=document.getElementById('csStoreRoomStyle');
     if(old)old.parentNode.removeChild(old);
     $('<link id="csStoreRoomStyle" rel="stylesheet">').attr('href','addons/chat_store/files/integrated_assets/'+rm.group+'/'+rm.file+'?v='+encodeURIComponent(room.effect_value||'1')).appendTo('head');
   }
   else if(rm.image){
     var img=String(rm.image).replace(/["\\\r\n]/g,'');
     $('body,#private_wrap_content').css({'background-image':'url("'+img+'")','background-size':'cover','background-position':'center','background-attachment':'fixed'});
   }
   else if(rm.background)$('body').css('background',rm.background);
 }
 function applyPrivate(){
   var targetId=String(window.currentPrivate||$('#private_av').attr('data')||'').replace(/[^0-9]/g,'');
   var targetBg=targetId&&map[targetId]?map[targetId].private_background:null;
   var ownBg=own.private_background||{};
   // Preserve the original private-background behavior: show the conversation partner's background when set, otherwise the current member's.
   var pbg=(targetBg&&targetBg.image)?targetBg:ownBg;
   if(pbg.image && /^addons\/chat_store\/files\/(?:products|user_uploads)\/[a-zA-Z0-9_.-]+\.(?:png|jpe?g|webp|gif)$/i.test(pbg.image)){
     var img=String(pbg.image).replace(/["\\\r\n]/g,'');
     var opacity=Math.max(0,Math.min(100,parseInt(ownBg.opacity===undefined?100:ownBg.opacity,10)||0))/100;
     $('#private_content').addClass('cs-store-native-private-bg').css({'--cs-store-private-image':'url("'+img+'")','--cs-store-private-opacity':opacity});
   }else{
     $('#private_content').removeClass('cs-store-native-private-bg').css({'--cs-store-private-image':'none','--cs-store-private-opacity':1});
   }
   var sel={top_bg:'#private_top',input_bg:'#private_input',incoming_bg:'.hunter_private',incoming_text:'.hunter_private',outgoing_bg:'.target_private',outgoing_text:'.target_private',composer_bg:'#message_content',composer_text:'#message_content',actions:'#private_send,#ok_priv_item,#emo_item_priv',dates:'.ptdate,.pdate',content_bg:'#private_content',top_text:'#private_top'};
   Object.keys(sel).forEach(function(slot){
     var v=own['private_box_'+slot];if(!v||!v.color)return;
     var prop=(slot==='incoming_text'||slot==='outgoing_text'||slot==='composer_text'||slot==='actions'||slot==='dates'||slot==='top_text')?'color':'background';
     $(sel[slot]).css(prop,v.color);
   });
 }
 function applyAll(root){
   var ids={};
   if(root===document)Object.keys(map).forEach(function(id){ids[id]=1;});
   else{
     var $nodes=scopeFind(root,'.chat_log[data-user],.user_item[data-id]');
     $nodes.each(function(){var id=$(this).attr('data-user')||$(this).attr('data-id');if(id)ids[String(id)]=1;});
   }
   Object.keys(ids).forEach(function(id){applyOne(id,root);});
   applyTheme();applyPrivate();
 }
 $(document).on('click.csStoreGlow','.get_info',function(){
   var id=String($(this).attr('data')||'').replace(/[^0-9]/g,'');
   var glow=(map[id]||{}).userlist_glow||{};
   if(glow.color)setTimeout(function(){$('.large_modal_in').css({boxShadow:'0 0 19px '+glow.color,border:'2px solid '+glow.color});},50);
 });
 $(document).on('click.csStorePrivate','.get_private',function(){setTimeout(applyPrivate,100);});
 $(function(){
   if(typeof window.openPrivate==='function'&&!window.openPrivate._csStoreWrapped){
     var baseOpenPrivate=window.openPrivate;
     var wrappedOpenPrivate=function(){var result=baseOpenPrivate.apply(this,arguments);setTimeout(applyPrivate,150);return result;};
     wrappedOpenPrivate._csStoreWrapped=true;window.openPrivate=wrappedOpenPrivate;
   }
   applyAll(document);applyRoom();
   if(window.MutationObserver&&document.body){
     var obs=new MutationObserver(function(ms){ms.forEach(function(m){Array.prototype.forEach.call(m.addedNodes||[],function(n){if(n.nodeType===1)applyAll(n);});});});
     obs.observe(document.body,{childList:true,subtree:true});
   }
 });
})(window.jQuery);
</script>
