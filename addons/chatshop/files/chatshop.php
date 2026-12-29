<?php
if(!defined('BOOM') || empty($addons) || $addons['addons'] !== 'chatshop' || (!boomAllow((int)($addons['addons_access'] ?? 0)) && !canManageAddons())){
    return;
}
require_once __DIR__ . '/../system/bridge.php';
if(isset($data['user_id']) && function_exists('chatShopSyncExpiredMemberships')){ chatShopSyncExpiredMemberships((int)$data['user_id']); }
if(isset($data['user_id']) && function_exists('chatShopSyncExpiredFeatures')){ chatShopSyncExpiredFeatures((int)$data['user_id']); }
$chatShopThemeId = (isset($data['user_id']) && function_exists('chatShopUserThemeId')) ? chatShopUserThemeId((int)$data['user_id']) : '';
?>
<style>
#chatshop-sidebar-link .fmenu_icon{color:#8b5cf6}#chatshop-sidebar-link .fmenu_text{font-weight:600}
#chatshop-overlay{position:fixed;inset:0;z-index:999999;background:transparent;pointer-events:none}
#chatshop-overlay iframe{position:absolute;left:0;right:0;bottom:0;width:100%;height:90dvh;border:0;border-radius:24px 24px 0 0;background:transparent;box-shadow:0 -12px 48px rgba(0,0,0,.28);pointer-events:auto}
@media(min-width:700px){#chatshop-overlay iframe{left:50%;right:auto;transform:translateX(-50%);width:min(100%,1180px)}}
#show_chat .chat_avatar{overflow:visible;position:relative}
#show_chat .chatshop-avatar-frame{position:absolute;z-index:4;max-width:none;object-fit:contain;pointer-events:none;user-select:none}
#show_chat .chatshop-level-pill{position:absolute;z-index:6;left:-7px;top:-7px;display:inline-flex;align-items:center;justify-content:center;gap:2px;min-height:15px;width:max-content;max-width:none;padding:1px 4px;border-radius:6px;border:1px solid rgba(255,255,255,.72);background:linear-gradient(135deg,#5b21b6,#8b5cf6);color:#fff;font-size:9px;font-weight:600;line-height:1.1;white-space:nowrap;box-shadow:0 2px 5px rgba(30,15,65,.28);pointer-events:none}
#show_chat .chatshop-level-pill img{display:block;width:9px;height:9px;max-width:none;filter:brightness(0) invert(1)}
#show_chat .chatshop-special-bubble{position:relative;isolation:isolate;display:inline-block;max-width:100%;padding:7px 12px;border-radius:14px;border:1px solid rgba(255,255,255,.35);font-weight:600;line-height:1.55;overflow-wrap:anywhere;box-shadow:0 3px 12px rgba(15,23,42,.14)}
#show_chat .chatshop-special-content{position:relative;z-index:1;display:inline-block;max-width:100%}
#show_chat .chatshop-design-default{background:linear-gradient(135deg,#f59e0b,#ea580c);color:#fff}
#show_chat .chatshop-design-purple{background:linear-gradient(135deg,#7c3aed,#a855f7);color:#fff}
#show_chat .chatshop-design-blue{background:linear-gradient(135deg,#2563eb,#38bdf8);color:#fff}
#show_chat .chatshop-design-red{background:linear-gradient(135deg,#dc2626,#f43f5e);color:#fff}
#show_chat .chatshop-design-green{background:linear-gradient(135deg,#059669,#34d399);color:#fff}
#show_chat .chatshop-design-gold{background:linear-gradient(135deg,#b45309,#fbbf24);color:#0f172a}
#show_chat .chatshop-design-royal{background:linear-gradient(135deg,#1e1b4b,#4338ca);color:#fef08a}
#show_chat .chatshop-design-pink-blue{background:linear-gradient(90deg,#ec4899,#38bdf8);color:#fff}
#show_chat .chatshop-design-pink{background:linear-gradient(135deg,#db2777,#f472b6);color:#fff}
#show_chat .chatshop-design-rainbow{background:linear-gradient(90deg,#ef4444,#f59e0b,#10b981,#3b82f6,#8b5cf6);color:#fff}
#show_chat .chatshop-design-charcoal{background:linear-gradient(135deg,#111827,#374151);color:#f9fafb}
#show_chat .chatshop-design-sky{background:linear-gradient(135deg,#0284c7,#7dd3fc);color:#0f172a}
#show_chat .chatshop-design-sunset{background:linear-gradient(135deg,#e11d48,#fb923c);color:#fff}
#show_chat .chatshop-design-marine{background:linear-gradient(135deg,#0f172a,#0d9488);color:#fff}
#show_chat .chatshop-design-night{background:linear-gradient(135deg,#09090b,#312e81);color:#e0e7ff}
#show_chat .chatshop-design-fiery{background:linear-gradient(135deg,#7f1d1d,#ea580c);color:#fef08a}
#show_chat .chatshop-design-aurora{background:linear-gradient(135deg,#4f46e5,#ec4899);color:#fff}
#show_chat .chatshop-design-black-gold{background:linear-gradient(135deg,#09090b,#b45309);color:#fde047}
#show_chat .chatshop-design-sleek-white{background:#fff;color:#0f172a;border:1px solid #cbd5e1}
#show_chat .chatshop-design-neon-green{background:linear-gradient(135deg,#065f46,#4ade80);color:#052e16}
#show_chat .chatshop-design-candy{background:linear-gradient(90deg,#f472b6,#c084fc,#38bdf8);color:#fff}
#show_chat .chatshop-design-msg-extra{background:linear-gradient(120deg,#312e81,#7c3aed,#db2777,#0ea5e9);background-size:220% 220%;color:#fff}
#show_chat .chatshop-special-glow{box-shadow:0 0 8px rgba(250,204,21,.45),0 0 17px rgba(139,92,246,.35)}
#show_chat .chatshop-special-shimmer:after{content:'';position:absolute;inset:0;z-index:0;pointer-events:none;border-radius:inherit;background:linear-gradient(110deg,transparent 0 35%,rgba(255,255,255,.55) 48%,transparent 61%);background-size:220% 100%;animation:chatshopShimmer 2.2s linear infinite}
#show_chat .chatshop-special-pulse:before{content:'';position:absolute;inset:0;z-index:0;pointer-events:none;border-radius:inherit;box-shadow:0 0 0 0 rgba(255,255,255,0);animation:chatshopPulse 1.8s ease-in-out infinite}
#show_chat .chatshop-special-shake .chatshop-special-content{animation:chatshopShake 2.8s ease-in-out infinite}
#show_chat .chatshop-special-frame{border:2px solid #fbbf24;box-shadow:0 0 0 2px rgba(251,191,36,.18)}
#show_chat .chatshop-special-bigfont{font-size:1.12em;padding:9px 15px}
#show_chat .chatshop-special-appear{animation:chatshopAppear .38s ease-out both}
@keyframes chatshopShimmer{0%{background-position:0% 50%}100%{background-position:200% 50%}}
@keyframes chatshopPulse{0%,100%{box-shadow:0 0 0 0 rgba(255,255,255,0)}50%{box-shadow:0 0 14px 3px rgba(255,255,255,.28)}}
@keyframes chatshopShake{0%,90%,100%{transform:translateX(0)}92%{transform:translateX(-2px)}94%{transform:translateX(2px)}96%{transform:translateX(-1px)}}
@keyframes chatshopAppear{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:translateY(0)}}
@media(prefers-reduced-motion:reduce){#show_chat .chatshop-special-bubble,#show_chat .chatshop-special-content,#show_chat .chatshop-special-bubble:before,#show_chat .chatshop-special-bubble:after{animation:none!important}}

.chatshop-companion{display:inline-block;vertical-align:middle;max-width:none;object-fit:contain;pointer-events:none;margin-inline:2px;line-height:1}
.chatshop-log-status,.chatshop-user-status{display:block;line-height:1.2;margin-top:2px}
.chatshop-user-name{margin:0!important}
.chatshop-profile-video-toggle{position:absolute;z-index:2;top:12px;right:12px;pointer-events:auto;border:0;border-radius:8px;padding:6px 9px;background:rgba(15,23,42,.72);color:#fff;font-size:11px;font-weight:600;cursor:pointer}
.chatshop-name-neon{animation:chatshopNeon 1.8s ease-in-out infinite}
.chatshop-name-flash{background-size:240% 100%;animation:chatshopNameFlash 2s linear infinite}
.chatshop-name-glitter{background-size:240% 100%;animation:chatshopNameGlitter 2.7s ease-in-out infinite}
.chatshop-name-banner{display:inline-block;vertical-align:baseline}
#show_chat .chatshop-avatar-frame,#show_chat .chatshop-companion,#show_chat .chatshop-name-placard,#show_chat .chatshop-name-banner,#show_chat .chatshop-name-neon,#show_chat .chatshop-name-flash,#show_chat .chatshop-name-glitter,#show_chat .chatshop-level-pill{-webkit-touch-callout:none;user-select:none;-webkit-user-select:none}
#show_chat [class*="chatshop-design-msg-extra"]{background:linear-gradient(120deg,#312e81,#7c3aed,#db2777,#0ea5e9);background-size:220% 220%;color:#fff}
.chatshop-video-audio{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.chatshop-video-audio button{border:0;border-radius:999px;padding:7px 12px;background:rgba(109,40,217,.92);color:#fff;font-weight:600;cursor:pointer}
@keyframes chatshopNeon{0%,100%{filter:drop-shadow(0 0 2px var(--chatshop-name-glow,#38bdf8))}50%{filter:drop-shadow(0 0 5px var(--chatshop-name-glow,#38bdf8)) drop-shadow(0 0 11px var(--chatshop-name-glow,#38bdf8)) brightness(1.25)}}
@keyframes chatshopNameFlash{0%,100%{background-position:0% 50%;filter:brightness(1)}50%{background-position:100% 50%;filter:brightness(1.45)}}
@keyframes chatshopNameGlitter{0%,100%{filter:drop-shadow(0 0 2px currentColor) brightness(1)}50%{filter:drop-shadow(0 0 8px currentColor) brightness(1.5)}}
@media(prefers-reduced-motion:reduce){.chatshop-name-neon,.chatshop-name-flash,.chatshop-name-glitter,.chatshop-name-banner-sweep:after,.chatshop-name-banner-wave,.chatshop-name-banner-glow,.chatshop-name-banner-laser,.chatshop-name-banner-flash{animation:none!important}}


.chatshop-profile-locked{margin:16px;padding:22px 16px;text-align:center;border:1px solid rgba(139,92,246,.22);border-radius:16px;background:rgba(139,92,246,.055)}
.chatshop-lock-icon{width:42px;height:42px;display:flex;align-items:center;justify-content:center;margin:0 auto 9px;border-radius:50%;background:#7c3aed;color:#fff;font-size:18px}
.chatshop-lock-title{font-size:15px;font-weight:600;color:inherit;margin-bottom:5px}
.chatshop-lock-desc{font-size:12px;font-weight:300;color:inherit;opacity:.78;line-height:1.6}
#chatshop-private-gate{margin:7px 10px;padding:12px;border:1px solid rgba(139,92,246,.28);border-radius:12px;background:rgba(124,58,237,.07);color:inherit;text-align:center}
#chatshop-private-gate .cspg-actions{display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin-top:9px}
#chatshop-private-gate button{border:0;border-radius:9px;padding:7px 12px;font-weight:600;cursor:pointer}
#chatshop-private-gate .cspg-primary{background:#6d28d9;color:white}
#chatshop-private-gate .cspg-neutral{background:#e2e8f0;color:#334155}


.pstyletop .chatshop-profile-color{position:absolute;inset:0;z-index:0;pointer-events:none}
.pstyletop.chatshop-profile-shadow{box-shadow:0 0 16px var(--chatshop-profile-shadow),0 0 28px color-mix(in srgb,var(--chatshop-profile-shadow) 55%,transparent)}
.profile_wrap .profile_content_wrap .proicon{color:var(--chatshop-profile-icon,inherit)}


.chatshop-name-banner-sweep:after{content:'';position:absolute;inset:0;width:46%;background:linear-gradient(90deg,transparent,rgba(255,255,255,.65),transparent);animation:chatshopBannerSweep 1.9s linear infinite;pointer-events:none}
.chatshop-name-banner-wave{background-size:270% 270%!important;animation:chatshopBannerWave 3s ease infinite}
.chatshop-name-banner-glow{animation:chatshopBannerGlow 1.9s ease-in-out infinite}
.chatshop-name-banner-laser{animation:chatshopBannerLaser 1.6s ease-in-out infinite}
.chatshop-name-banner-flash{animation:chatshopBannerFlash 1.35s ease-in-out infinite}
@keyframes chatshopBannerSweep{0%{transform:translateX(-200%) skewX(-22deg)}100%{transform:translateX(320%) skewX(-22deg)}}
@keyframes chatshopBannerWave{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
@keyframes chatshopBannerGlow{0%,100%{box-shadow:0 0 0 rgba(255,255,255,0)}50%{box-shadow:0 0 14px rgba(250,204,21,.85)}}
@keyframes chatshopBannerLaser{0%,100%{box-shadow:inset 0 0 0 1px rgba(255,255,255,.45)}50%{box-shadow:inset 0 0 0 2px rgba(255,255,255,.95),0 0 12px rgba(56,189,248,.65)}}
@keyframes chatshopBannerFlash{0%,100%{filter:brightness(1)}50%{filter:brightness(1.32)}}


.chatshop-status-rainbow{border:2px solid #ef4444!important;animation:chatshopStatusRainbow 2.2s linear infinite}
@keyframes chatshopStatusRainbow{0%{border-color:#ef4444}25%{border-color:#f59e0b}50%{border-color:#10b981}75%{border-color:#3b82f6}100%{border-color:#ef4444}}
.chatshop-profile-song .chatshop-song-actions{display:flex;align-items:center;gap:6px;position:relative}
.chatshop-profile-song button{border:0;border-radius:9px;padding:6px 9px;background:rgba(109,40,217,.1);color:#6d28d9;font-weight:600;cursor:pointer}
.chatshop-profile-song .chatshop-song-menu{position:absolute;z-index:8;left:0;top:100%;min-width:130px;padding:8px;background:#fff;border:1px solid #e5e7eb;border-radius:9px;box-shadow:0 6px 18px rgba(15,23,42,.14)}
.chatshop-profile-song .chatshop-song-menu a{display:block;color:#334155;text-decoration:none;font-weight:600;font-size:12px;padding:5px}


/* Full-profile media is a single background layer behind every profile section. */
.profile_wrap.chatshop-profile-media-wrap{position:relative;isolation:isolate;overflow:hidden;background:transparent!important}
.profile_wrap.chatshop-profile-media-wrap>.chatshop-profile-media-layer{position:absolute;inset:0;z-index:0;width:100%;height:100%;overflow:hidden;pointer-events:none}
.profile_wrap.chatshop-profile-media-wrap>.chatshop-profile-media-layer .chatshop-profile-video,.profile_wrap.chatshop-profile-media-wrap>.chatshop-profile-media-layer .chatshop-profile-bg{position:absolute;inset:0;width:100%;height:100%;display:block;pointer-events:none}
.profile_wrap.chatshop-profile-media-wrap>.chatshop-profile-media-layer .chatshop-profile-video{object-fit:cover;object-position:center}
.profile_wrap.chatshop-profile-media-wrap>.chatshop-profile-media-layer .chatshop-profile-bg{background-size:cover;background-position:center;background-repeat:no-repeat}
.profile_wrap.chatshop-profile-media-wrap>:not(.chatshop-profile-media-layer){position:relative;z-index:1}
.profile_wrap.chatshop-profile-media-wrap>.modal_wrap_top.pstyletop{background-color:transparent!important;background-image:none!important}
.profile_wrap.chatshop-profile-media-wrap>.pro_menu_wrap,
.profile_wrap.chatshop-profile-media-wrap>.profile_content_wrap,
.profile_wrap.chatshop-profile-media-wrap .profile_content_wrap .modal_zone,
.profile_wrap.chatshop-profile-media-wrap .profile_content_wrap .proitem,
.profile_wrap.chatshop-profile-media-wrap .profile_content_wrap .blisting{background-color:rgba(255,255,255,.80)!important;color:#172033}
.profile_wrap.chatshop-profile-media-wrap .profile_content_wrap .modal_zone{backdrop-filter:blur(2px)}
.profile_wrap.chatshop-profile-media-wrap #proav,
.profile_wrap.chatshop-profile-media-wrap #profile_like,
.profile_wrap.chatshop-profile-media-wrap #profile_like>* ,
.profile_wrap.chatshop-profile-media-wrap .profile_avatar,
.profile_wrap.chatshop-profile-media-wrap .avatar_profile,
.profile_wrap.chatshop-profile-media-wrap .pro_rank,
.profile_wrap.chatshop-profile-media-wrap .pro_rank img{opacity:1!important}
.profile_wrap.chatshop-profile-media-wrap .profile_content_wrap .proicon{color:var(--chatshop-profile-icon,inherit)}
.profile_wrap.chatshop-profile-media-wrap .chatshop-profile-video{border:0;object-fit:cover}
/* Store themes are viewer-local and never change CodyChat's native user_theme. */
body.chatshop-theme-light{--chatshop-theme-bg:#f4f7fb;--chatshop-theme-panel:rgba(255,255,255,.94);--chatshop-theme-text:#172033;--chatshop-theme-muted:#536174;--chatshop-theme-border:#d8e0eb}
body.chatshop-theme-dark{--chatshop-theme-bg:#0b1220;--chatshop-theme-panel:#172235;--chatshop-theme-text:#f8fafc;--chatshop-theme-muted:#cbd5e1;--chatshop-theme-border:#334155}
body.chatshop-theme-dark-violet{--chatshop-theme-bg:#160e28;--chatshop-theme-panel:#281a40;--chatshop-theme-text:#faf5ff;--chatshop-theme-muted:#ddd6fe;--chatshop-theme-border:#574078}
body.chatshop-theme-turquoise{--chatshop-theme-bg:#07383a;--chatshop-theme-panel:#145255;--chatshop-theme-text:#ecfeff;--chatshop-theme-muted:#ccfbf1;--chatshop-theme-border:#2b7779}
body.chatshop-theme-dark-blue{--chatshop-theme-bg:#081c35;--chatshop-theme-panel:#132d4c;--chatshop-theme-text:#eff6ff;--chatshop-theme-muted:#bfdbfe;--chatshop-theme-border:#315477}
body[class*="chatshop-theme-"] #show_chat,body[class*="chatshop-theme-"] #show_private,body[class*="chatshop-theme-"] #container_show_chat,body[class*="chatshop-theme-"] #show_private_wrap{background-color:var(--chatshop-theme-bg)!important;color:var(--chatshop-theme-text)!important}
body[class*="chatshop-theme-"] .chat_input_container,body[class*="chatshop-theme-"] #container_input,body[class*="chatshop-theme-"] #private_top,body[class*="chatshop-theme-"] #private_content,body[class*="chatshop-theme-"] .hunter_private,body[class*="chatshop-theme-"] .target_private{background-color:var(--chatshop-theme-panel)!important;color:var(--chatshop-theme-text)!important;border-color:var(--chatshop-theme-border)!important}
body[class*="chatshop-theme-"] .user_item,body[class*="chatshop-theme-"] .user_item_data,body[class*="chatshop-theme-"] .chat_message,body[class*="chatshop-theme-"] .ch_logs{color:var(--chatshop-theme-text)!important}
body[class*="chatshop-theme-"] .chat_input_container input,body[class*="chatshop-theme-"] .chat_input_container textarea,body[class*="chatshop-theme-"] #container_input input,body[class*="chatshop-theme-"] #container_input textarea{background:transparent!important;color:var(--chatshop-theme-text)!important;border-color:var(--chatshop-theme-border)!important}
body[class*="chatshop-theme-"] .user_item .user_item_data .list_mood{color:var(--chatshop-theme-muted)!important}
</style>
<script data-cfasync="false">
(function(){
 if(window.__chatShopAddonLoaded) return; window.__chatShopAddonLoaded=true;
 var viewerDecor = <?php echo json_encode(chatShopViewerDecor((int)$data['user_id']), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;
 var chatShopThemeId = <?php echo json_encode($chatShopThemeId, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;
 var chatShopThemes=['light','dark','dark-violet','turquoise','dark-blue'];
 window.chatShopApplyUserTheme=function(id){document.body.classList.remove(...chatShopThemes.map(function(t){return 'chatshop-theme-'+t;}));var theme=String(id||'');if(chatShopThemes.includes(theme)){document.body.classList.add('chatshop-theme-'+theme);}};
 window.chatShopApplyUserTheme(chatShopThemeId||'');
 function applyViewerBackground(el,bg){if(!el)return;if(!bg){el.style.background='';el.style.backgroundSize='';el.style.backgroundPosition='';el.style.backgroundRepeat='';return;}var alpha=Math.max(0,Math.min(.75,Number(bg.dim)||0));var layer=(bg.layer==='255,255,255'?'rgba(255,255,255,':'rgba(15,23,42,')+alpha+')';var items=[];if(alpha>0&&(bg.url||bg.css))items.push('linear-gradient('+layer+','+layer+')');if(bg.url)items.push('url("'+String(bg.url).replace(/["\\]/g,'')+'")');else if(bg.css)items.push(bg.css);if(items.length){el.style.background=items.join(',');el.style.backgroundSize='cover';el.style.backgroundPosition='center';el.style.backgroundRepeat='no-repeat';}else{el.style.background='';}}
 function applyViewerDecor(){applyViewerBackground(document.getElementById('show_chat'),viewerDecor&&viewerDecor.public);applyViewerBackground(document.getElementById('show_private'),viewerDecor&&viewerDecor.private);}
 var particlesFrame=0, particlesObserver=null, particlesCanvas=null, particlesResume=null;
 function stopViewerParticles(){
   if(particlesFrame){cancelAnimationFrame(particlesFrame);particlesFrame=0;}
   if(particlesObserver){particlesObserver.disconnect();particlesObserver=null;}
   if(particlesCanvas){particlesCanvas.remove();particlesCanvas=null;}
   document.querySelectorAll('.chatshop-particle-canvas').forEach(function(n){n.remove();});
   particlesResume=null;
 }
 document.addEventListener('visibilitychange',function(){
   if(!document.hidden && !particlesFrame && particlesResume){particlesResume();}
 });
 window.chatShopSyncDecor=function(decor,theme){
   viewerDecor=decor&&typeof decor==='object'?decor:{};
   window.chatShopApplyUserTheme(theme||'');
   applyViewerDecor();
   stopViewerParticles();
   startViewerParticles();
 };
 function startViewerParticles(){
   var target=document.getElementById('container_show_chat')||document.getElementById('show_chat');
   var cfg=viewerDecor&&viewerDecor.effect;
   if(!target||!cfg||target.querySelector('.chatshop-particle-canvas'))return;
   var canvas=document.createElement('canvas');
   particlesCanvas=canvas;
   canvas.className='chatshop-particle-canvas';
   canvas.style.cssText='position:absolute;inset:0;width:100%;height:100%;pointer-events:none;z-index:2;opacity:.28';
   target.style.position='relative';
   target.appendChild(canvas);
   var ctx=canvas.getContext('2d');
   if(!ctx){canvas.remove();particlesCanvas=null;return;}
   var width=1,height=1,dpr=Math.max(1,Math.min(2,window.devicePixelRatio||1));
   var glyph=String(cfg.glyph||'◆').slice(0,2);
   var color=/^#[0-9a-f]{6}$/i.test(cfg.color)?cfg.color:'#93c5fd';
   var speed=Math.max(.4,Math.min(3,Number(cfg.speed)||1));
   var parts=[];
   function resize(){
     var rect=target.getBoundingClientRect();
     width=Math.max(1,rect.width);height=Math.max(1,rect.height);
     canvas.width=Math.floor(width*dpr);canvas.height=Math.floor(height*dpr);
     canvas.style.width=width+'px';canvas.style.height=height+'px';
     ctx.setTransform(dpr,0,0,dpr,0,0);
     if(!parts.length){
       var count=Math.max(8,Math.min(70,Number(cfg.density)||24));
       for(var i=0;i<count;i++){
         parts.push({x:Math.random()*width,y:Math.random()*height,v:.35+Math.random()*1.05,s:8+Math.random()*8,dx:(Math.random()-.5)*.35});
       }
     }
   }
   function draw(){
     if(document.hidden||!document.body.contains(canvas)){
       if(particlesFrame){cancelAnimationFrame(particlesFrame);particlesFrame=0;}
       return;
     }
     ctx.clearRect(0,0,width,height);ctx.fillStyle=color;ctx.globalAlpha=.8;
     ctx.textAlign='center';ctx.textBaseline='middle';
     parts.forEach(function(part){
       ctx.font=part.s+'px sans-serif';ctx.fillText(glyph,part.x,part.y);
       part.y+=part.v*speed;part.x+=part.dx*speed;
       if(part.y>height+12){part.y=-8;part.x=Math.random()*width;}
       if(part.x< -10)part.x=width+5;
       if(part.x>width+10)part.x=-5;
     });
     ctx.globalAlpha=1;particlesFrame=requestAnimationFrame(draw);
   }
   resize();
   if(window.ResizeObserver){particlesObserver=new ResizeObserver(resize);particlesObserver.observe(target);}
   particlesResume=draw;
   draw();
 }
 if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',function(){applyViewerDecor();startViewerParticles();});}else{applyViewerDecor();startViewerParticles();}

 function menuItem(id,cls){
   var node=document.createElement('div'); node.id=id; node.className=cls;
   node.innerHTML='<div class="fmenu_icon"><i class="fa fa-store menui"></i></div><div class="fmenu_text">متجر الدردشة</div>';
   node.addEventListener('click',function(){window.chatShopOpen();}); return node;
 }
 window.chatShopPrivateNameRefresh=function(who){
   var target=Number(who||0); if(!target || !window.jQuery) return;
   $.post('addons/chatshop/system/action.php',{token:(typeof utk!=='undefined'?utk:''),action:'private_name',target_id:target},function(resp){
     if(resp&&resp.ok&&resp.data&&typeof resp.data.html==='string'&&Number(currentPrivate)===target){$('#private_name').html(resp.data.html);}
   },'json');
 };
 window.chatShopPrivateGateRefresh=function(who){
   var target=Number(who||0); if(!target || !window.jQuery) return;
   var api='addons/chatshop/system/action.php';
   $.post(api,{token:(typeof utk!=='undefined'?utk:''),action:'dm_status',target_id:target},function(resp){
     if(!resp || !resp.ok || Number(currentPrivate)!==target) return;
     var d=resp.data||{}, host=document.getElementById('priv_input'); if(!host) return;
     var old=document.getElementById('chatshop-private-gate'); if(old) old.remove();
     var locked=!!((d.outgoing_requires && !d.outgoing_approved) || d.incoming_pending);
     if(locked){
       $('#private_input').addClass('hidden');$('#private_disabled').addClass('hidden');
     } else {
       if(d.can_send){$('#private_input').removeClass('hidden');$('#private_disabled').addClass('hidden');}
       else{$('#private_input').addClass('hidden');$('#private_disabled').removeClass('hidden');}
       if(!d.incoming_approved) return;
     }
     var card=document.createElement('div');card.id='chatshop-private-gate';
     var html='';
     if(d.incoming_pending){
       html+='<div>هذا العضو يريد مراسلتك. وافق على الطلب قبل بدء المحادثة.</div><div class="cspg-actions"><button class="cspg-primary" data-cspg-accept="1">موافقة</button><button class="cspg-neutral" data-cspg-reject="1">رفض</button></div>';
     }
     if(d.outgoing_requires && !d.outgoing_approved){
       html+='<div>'+(d.outgoing_pending?'تم إرسال طلبك، وهو بانتظار موافقة صاحب الخاص.':'هذا العضو لا يقبل المراسلة إلا بعد الموافقة على طلبك.')+'</div>';
       if(!d.outgoing_pending && d.request_allowed) html+='<div class="cspg-actions"><button class="cspg-primary" data-cspg-request="1">إرسال طلب مراسلة</button></div>';
       else if(!d.outgoing_pending && !d.request_allowed) html+='<div class="cspg-muted">إعدادات الخصوصية لدى هذا العضو لا تسمح بإرسال طلب مراسلة.</div>';
     }
     if(d.incoming_approved){
       html+='<div>سبق أن وافقت على مراسلة هذا العضو. يمكنك إلغاء موافقتك متى شئت.</div><div class="cspg-actions"><button class="cspg-neutral" data-cspg-revoke="1">إلغاء الموافقة</button></div>';
     }
     card.innerHTML=html;
     var gateStyle=d.incoming_pending?d.incoming_request_style:d.request_style;
     if(typeof gateStyle==='string' && /^background:linear-gradient\([0-9]+deg,hsl\([0-9]+ 74% [0-9]+%\),hsl\([0-9]+ 78% [0-9]+%\),hsl\([0-9]+ 76% [0-9]+%\)\);color:#fff;$/.test(gateStyle)){card.style.cssText+=';'+gateStyle;}
     host.appendChild(card);
     card.querySelector('[data-cspg-request]')?.addEventListener('click',function(){
       $.post(api,{token:(typeof utk!=='undefined'?utk:''),action:'dm_request',target_id:target},function(r){if(r&&r.ok){window.chatShopPrivateGateRefresh(target);}else{alert(r&&r.message?r.message:'تعذر إرسال الطلب');}},'json');
     },{once:true});
     card.querySelector('[data-cspg-accept]')?.addEventListener('click',function(){
       $.post(api,{token:(typeof utk!=='undefined'?utk:''),action:'dm_respond',request_id:d.incoming_request_id,accept:1},function(r){if(r&&r.ok){window.chatShopPrivateGateRefresh(target);}else{alert(r&&r.message?r.message:'تعذر قبول الطلب');}},'json');
     });
     card.querySelector('[data-cspg-reject]')?.addEventListener('click',function(){
       $.post(api,{token:(typeof utk!=='undefined'?utk:''),action:'dm_respond',request_id:d.incoming_request_id,accept:0},function(r){if(r&&r.ok){window.chatShopPrivateGateRefresh(target);}else{alert(r&&r.message?r.message:'تعذر رفض الطلب');}},'json');
     });
     card.querySelector('[data-cspg-revoke]')?.addEventListener('click',function(){
       $.post(api,{token:(typeof utk!=='undefined'?utk:''),action:'dm_revoke',other_id:target},function(r){if(r&&r.ok){window.chatShopPrivateGateRefresh(target);}else{alert(r&&r.message?r.message:'تعذر إلغاء الموافقة');}},'json');
     });
   },'json');
 };

 var shopMenuConfig={enabled:true,anchor:'news',position:'after',anchor_text:''};
 var shopMenuConfigLoaded=false;
 var observedMenuHosts=new WeakSet();
 var menuHostObservers=[];
 function cleanMenuText(value){return String(value||'').toLowerCase().replace(/[\u064B-\u065F\u0670]/g,'').replace(/[\s\u200f\u200e]+/g,' ').trim();}
 function anchorWords(){var map={news:['الأخبار','الاخبار','اخبار','news'],categories:['التصنيفات','تصنيفات','categories','category'],friends_wall:['حائط الأصدقاء','حائط الاصدقاء','friends wall','wall']};return map[shopMenuConfig.anchor]||[shopMenuConfig.anchor_text].filter(Boolean);}
 function findMenuAnchor(container,item){
   var words=anchorWords().map(cleanMenuText).filter(Boolean);if(!words.length)return null;
   var selectors='.fmenu_item,.left_menu_item,.lmenu_item,.bhover,a,button';
   var nodes=container.querySelectorAll(selectors);
   for(var i=0;i<nodes.length;i++){
     var node=nodes[i];if(node===item||node.id==='chatshop-sidebar-link'||node.id==='chatshop-sidebar-link-alt')continue;
     var text=cleanMenuText(node.innerText||node.textContent);if(!words.some(function(w){return text.includes(w);}))continue;
     var direct=node;while(direct.parentElement&&direct.parentElement!==container)direct=direct.parentElement;
     if(direct.parentElement===container&&direct!==item)return direct;
   }
   return null;
 }
 function placeStoreItem(container,item){
   if(!container||!item||!shopMenuConfigLoaded)return;
   if(!shopMenuConfig.enabled){if(item.parentNode)item.remove();return;}
   if(item.parentNode!==container)container.appendChild(item);
   var anchor=shopMenuConfig.anchor||'news';
   if(anchor==='top'){if(container.firstElementChild!==item)container.insertBefore(item,container.firstElementChild);return;}
   if(anchor==='bottom'){if(container.lastElementChild!==item)container.appendChild(item);return;}
   var target=findMenuAnchor(container,item);
   if(!target){if(container.lastElementChild!==item)container.appendChild(item);return;}
   if(shopMenuConfig.position==='before'){
     if(item.nextElementSibling!==target)container.insertBefore(item,target);
   }else{
     if(target.nextElementSibling!==item)container.insertBefore(item,target.nextElementSibling);
   }
 }
 function applyStoreMenuPlacement(){
   if(!shopMenuConfigLoaded)return;
   if(!shopMenuConfig.enabled){
     var hiddenMain=document.getElementById('chatshop-sidebar-link');if(hiddenMain)hiddenMain.remove();
     var hiddenAlt=document.getElementById('chatshop-sidebar-link-alt');if(hiddenAlt)hiddenAlt.remove();
     return;
   }
   var left=document.querySelector('#left_main_content');
   if(left){var main=document.getElementById('chatshop-sidebar-link');if(!main)main=menuItem('chatshop-sidebar-link','fmenu_item bhover lmenu_item');placeStoreItem(left,main);}
   var alt=document.querySelector('#left_menu .bsidebar');
   if(alt){var item=document.getElementById('chatshop-sidebar-link-alt');if(!item){item=document.createElement('div');item.id='chatshop-sidebar-link-alt';item.className='bhover left_menu_item';item.title='متجر الدردشة';item.innerHTML='<div class="left_menu_icon"><i class="fa fa-store leftmenui"></i></div><span>متجر الدردشة</span>';item.addEventListener('click',function(){window.chatShopOpen();});}placeStoreItem(alt,item);}
 }
 function observeMenuHost(host){
   if(!host||observedMenuHosts.has(host)||!window.MutationObserver)return;
   observedMenuHosts.add(host);
   var observer=new MutationObserver(function(){applyStoreMenuPlacement();});
   observer.observe(host,{childList:true,subtree:true});menuHostObservers.push(observer);
 }
 function bindMenuHosts(){
   observeMenuHost(document.querySelector('#left_main_content'));
   observeMenuHost(document.querySelector('#left_menu .bsidebar'));
   applyStoreMenuPlacement();
 }
 function loadStoreMenuConfig(){
   var body=new URLSearchParams({action:'sidebar_config',token:(typeof utk!=='undefined'?utk:'' )});
   fetch('addons/chatshop/system/action.php',{method:'POST',body:body,credentials:'same-origin'}).then(function(r){if(!r.ok)throw new Error('sidebar config request failed');return r.json();}).then(function(r){if(r&&r.ok&&r.data&&r.data.sidebar)shopMenuConfig=Object.assign(shopMenuConfig,r.data.sidebar);shopMenuConfigLoaded=true;bindMenuHosts();}).catch(function(){shopMenuConfigLoaded=true;bindMenuHosts();});
 }
 function inject(){loadStoreMenuConfig();}
 window.chatShopClose=function(){var o=document.getElementById('chatshop-overlay');if(o)o.remove();document.removeEventListener('keydown',escClose);};
 window.chatShopAppendPublicMessage=function(log){if(!log || typeof log !== 'object')return;if(typeof appendSelfChatMessage==='function'){appendSelfChatMessage(log);return;}if(typeof createChatLog!=='function')return;var list=document.querySelector('#show_chat ul');if(!list)return;list.insertAdjacentHTML('beforeend',createChatLog(log));if(typeof scrollIt==='function')scrollIt(0);};
 function escClose(e){if(e.key==='Escape')window.chatShopClose();}
 window.chatShopOpen=function(){
   if(document.getElementById('chatshop-overlay'))return;
   var overlay=document.createElement('div');overlay.id='chatshop-overlay';
   overlay.addEventListener('click',function(e){if(e.target===overlay)window.chatShopClose();});
   var frame=document.createElement('iframe');frame.title='متجر الدردشة';frame.allow='autoplay; fullscreen';
   frame.src=new URL('addons/chatshop/files/store_frame.html',document.baseURI).toString();
   overlay.appendChild(frame);document.body.appendChild(overlay);document.addEventListener('keydown',escClose);
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',inject);else inject();
 (function protectChatDecorations(){
   function readMemberName(node){
     var log=node.closest('.chat_log');
     if(log){var name=log.querySelector('.cname .username,.cname .chatshop-name');if(name&&name.textContent.trim())return name.textContent.trim();var av=log.querySelector('.chat_avatar[data-name]');if(av&&av.dataset.name)return av.dataset.name.trim();}
     var avatar=node.closest('.chat_avatar[data-name]');if(avatar&&avatar.dataset.name)return avatar.dataset.name.trim();
     var placard=node.closest('.chatshop-name-placard');if(placard){var inner=placard.querySelector('.chatshop-name,.username');if(inner&&inner.textContent.trim())return inner.textContent.trim();}
     var scope=node.closest('.user_item,.user_item_box,.profile_box,.profile_container,.profile_card,.user_card');
     if(scope){var itemName=scope.querySelector('.username,.user_name,.pro_name,.pdetails_text');if(itemName&&itemName.textContent.trim())return itemName.textContent.trim();}
     return '';
   }
   function pointHitsOverlay(avatar,event){
     if(!avatar)return false;var overlays=avatar.querySelectorAll('.chatshop-avatar-frame,.chatshop-level-pill');
     for(var i=0;i<overlays.length;i++){var r=overlays[i].getBoundingClientRect();if(event.clientX>=r.left&&event.clientX<=r.right&&event.clientY>=r.top&&event.clientY<=r.bottom)return true;}
     return false;
   }
   function copyPlainName(value){if(!value)return;try{if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(value).catch(function(){fallbackCopy(value);});}else{fallbackCopy(value);}}catch(e){fallbackCopy(value);}}
   function fallbackCopy(value){var field=document.createElement('textarea');field.value=value;field.setAttribute('readonly','readonly');field.style.position='fixed';field.style.opacity='0';field.style.pointerEvents='none';document.body.appendChild(field);field.select();try{document.execCommand('copy');}catch(e){}field.remove();}
   document.addEventListener('contextmenu',function(event){
     var target=event.target;if(!target||!target.closest)return;
     var decorated=target.closest('.chatshop-name-placard,.chatshop-name-banner,.chatshop-name-neon,.chatshop-name-flash,.chatshop-name-glitter,.chatshop-companion,.chatshop-avatar-frame,.chatshop-level-pill');
     var avatar=target.closest('.chat_avatar');
     var frameHit=pointHitsOverlay(avatar,event);
     if(!decorated&&!frameHit)return;
     var name=readMemberName(decorated||avatar||target);
     if(!name)return;
     event.preventDefault();event.stopPropagation();copyPlainName(name);
   },true);
 })();
 if(window.MutationObserver&&document.body){
   var menuDiscoveryObserver=new MutationObserver(function(records){
     var relevant=records.some(function(record){return Array.prototype.some.call(record.addedNodes,function(node){return node.nodeType===1&&(node.matches('#left_main_content,#left_menu .bsidebar')||node.querySelector('#left_main_content,#left_menu .bsidebar'));});});
     if(relevant)bindMenuHosts();
   });
   menuDiscoveryObserver.observe(document.body,{childList:true,subtree:true});
 }
})();
</script>
