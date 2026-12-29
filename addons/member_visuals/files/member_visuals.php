<?php
if(!isset($mysqli) || !isset($setting)){
    return;
}
require_once __DIR__ . '/../system/helpers.php';
$mvFrames = [];
$mvBackgrounds = [];
$mvBackgroundColors = [];
$mvLevelSettings = [
    'size' => 18,
    'radius' => 8,
    'offset_y' => -4,
    'number_color' => '#ffffff',
    'background_opacity' => 40,
];
$mvQuery = $mysqli->query("SELECT * FROM boom_member_visuals WHERE is_active = 1 AND visual_type IN ('frame','background','background_color','level_badge') ORDER BY updated_at DESC, visual_id DESC");
if($mvQuery){
    while($mvRow = $mvQuery->fetch_assoc()){
        if($mvRow['visual_type'] === 'frame'){
            $mvRank = (int)$mvRow['target_rank'];
            $mvFrames[(string)$mvRank] = [
                'src' => mvAssetUrl($mvRow['visual_file']),
                'places' => json_decode($mvRow['places'] ?? '', true) ?: [],
                'sizes' => json_decode($mvRow['sizes'] ?? '', true) ?: [],
            ];
        }
        else if($mvRow['visual_type'] === 'background'){
            $mvBackgrounds[(string)(int)$mvRow['target_rank']] = mvAssetUrl($mvRow['visual_file']);
        }
        else if($mvRow['visual_type'] === 'background_color'){
            $mvColorSettings = json_decode($mvRow['settings'] ?? '', true);
            $mvColor = is_array($mvColorSettings) ? trim($mvColorSettings['color'] ?? '') : '';
            if($mvColor !== ''){
                $mvBackgroundColors[(string)(int)$mvRow['target_rank']] = [
                    'value' => $mvColor,
                    'image' => mvAssetUrl($mvRow['visual_file']),
                ];
            }
        }
        else if($mvRow['visual_type'] === 'level_badge'){
            $mvData = json_decode($mvRow['settings'] ?? '', true);
            if(is_array($mvData)){
                $mvLevelSettings = array_merge($mvLevelSettings, $mvData);
            }
        }
    }
}
$mvConfig = [
    'frames' => $mvFrames,
    'backgrounds' => $mvBackgrounds,
    'backgroundColors' => $mvBackgroundColors,
    'level' => $mvLevelSettings,
    'levelEnabled' => (bool)useLevel(),
    'levelIcon' => levelIcon(),
];
?>
<script data-cfasync="false">
(function(){
    const config = <?php echo json_encode($mvConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const placeSelectors = [
        ['.chat_avatar img.cavatar', 'chat', '.chat_avatar'],
        ['.private_avatar img.avatar_private', 'private', '.privlog'],
        ['.reply_avatar img', 'comments', '.reply_avatar'],
        ['.post_avatar[data-cvi-place="news"] img', 'news', '.post_avatar'],
        ['.post_avatar[data-cvi-place="friendwall"] img', 'friendwall', '.post_avatar'],
        ['.profile_avatar img.avatar_profile', 'profile', '.profile_avatar'],
        ['.user_item_avatar img.acav', 'online', '.user_item'],
        ['.ulist_avatar img', 'commands', '.ulist_avatar'],
        ['.user_square_elem > img', 'categories', '.user_square_elem'],
        ['.top_notify_avatar img, .notify_avatar img', 'message', '.top_notify_avatar, .notify_avatar'],
        ['.active_user img.active_avatar, .active_embed img.active_embed_user, .cqav[data-cvi-place="other"] img', 'other', '.active_user, .active_embed, .cqav']
    ];
    function findContext(img, selector){
        return img.closest(selector) || img.parentElement;
    }
    function getUserInfo(img, selector){
        const context = findContext(img, selector);
        const holder = img.closest('[data-rank]') || (context && context.closest('[data-rank]'));
        if(!holder) return null;
        return {holder:holder, rank:String(holder.getAttribute('data-rank') || ''), level:parseInt(holder.getAttribute('data-level') || '0',10) || 0};
    }
    function badgeBackground(opacity){
        const probe=document.createElement('span');
        probe.className='lite_olay'; probe.style.position='absolute'; probe.style.visibility='hidden'; document.body.appendChild(probe);
        const color=getComputedStyle(probe).backgroundColor || 'rgba(100,100,100,0.4)'; probe.remove();
        const m=color.match(/rgba?\((\d+)[, ]+\s*(\d+)[, ]+\s*(\d+)/i);
        if(m) return 'rgba('+m[1]+','+m[2]+','+m[3]+','+(Math.max(0,Math.min(100,opacity))/100)+')';
        return 'rgba(100,100,100,'+(Math.max(0,Math.min(100,opacity))/100)+')';
    }
    function makeAvatar(img, place, selector){
        if(!img || img.dataset.cviDecorated === '1') return;
        const user=getUserInfo(img, selector);
        if(!user || !user.rank) return;
        const frame=config.frames[user.rank];
        if(!frame || !frame.places || !frame.places[place]) return;
        const computed=getComputedStyle(img);
        const rect=img.getBoundingClientRect();
        let width=rect.width || parseFloat(computed.width) || 36;
        let height=rect.height || parseFloat(computed.height) || width;
        if(width <= 0 || height <= 0) return;
        const wrapper=document.createElement('span');
        wrapper.className='cvi-avatar-wrap';
        wrapper.style.width=width+'px'; wrapper.style.height=height+'px';
        wrapper.style.borderRadius=computed.borderRadius || '50%';
        wrapper.style.verticalAlign=computed.verticalAlign || 'middle';
        const parent=img.parentNode;
        parent.insertBefore(wrapper,img);
        wrapper.appendChild(img);
        img.dataset.cviDecorated='1';
        img.classList.add('cvi-avatar-image');
        const size=parseInt(frame.sizes && frame.sizes[place] ? frame.sizes[place] : 120,10);
        const overlay=document.createElement('span');
        overlay.className='cvi-frame-layer';
        overlay.style.backgroundImage='url("'+String(frame.src).replace(/"/g,'%22')+'")';
        overlay.style.transform='scale('+(Math.max(70,Math.min(180,size))/100)+')';
        overlay.setAttribute('aria-hidden','true');
        wrapper.appendChild(overlay);
        if(place === 'chat' && config.levelEnabled && config.level && user.level > 0){
            const settings=config.level;
            const badge=document.createElement('span'); badge.className='cvi-level-badge'; badge.setAttribute('aria-hidden','true');
            const icon=document.createElement('img'); icon.src=config.levelIcon; icon.alt='';
            const number=document.createElement('b'); number.textContent=String(user.level);
            badge.append(icon,number);
            badge.style.height=Math.max(10,Math.min(36,parseInt(settings.size,10)||18))+'px';
            badge.style.borderRadius=Math.max(0,Math.min(24,parseInt(settings.radius,10)||0))+'px';
            badge.style.top=(parseInt(settings.offset_y,10)||0)+'px';
            badge.style.color=/^#[0-9a-f]{6}$/i.test(settings.number_color||'') ? settings.number_color : '#ffffff';
            badge.style.backgroundColor=badgeBackground(parseInt(settings.background_opacity,10)||0);
            const badgeSize=Math.max(10,Math.min(36,parseInt(settings.size,10)||18));
            badge.style.fontSize=(badgeSize*.56)+'px'; icon.style.width=(badgeSize*.72)+'px'; icon.style.height=(badgeSize*.72)+'px';
            wrapper.appendChild(badge);
        }
    }
    function applyAvatars(scope){
        if(!scope || !scope.querySelectorAll) return;
        placeSelectors.forEach(([selector,place,contextSelector])=>{
            const matches=[];
            if(scope.matches && scope.matches(selector)) matches.push(scope);
            scope.querySelectorAll(selector).forEach(el=>matches.push(el));
            matches.forEach(img=>makeAvatar(img,place,contextSelector));
        });
    }
    function applyOnlineBackgrounds(scope){
        if(!scope || !scope.querySelectorAll) return;
        const cards=[];
        if(scope.matches && scope.matches('.user_item[data-rank]')) cards.push(scope);
        scope.querySelectorAll('.user_item[data-rank]').forEach(el=>cards.push(el));
        cards.forEach(card=>{
            const rank=String(card.getAttribute('data-rank')||'');
            const source=config.backgrounds[rank];
            const colorSetting=config.backgroundColors[rank];
            const layers=[];
            if(colorSetting){
                const value=String(colorSetting.value || '').trim();
                if(value && !/(?:url|var|env|attr|expression|javascript|behavior|binding|image-set|cross-fade|paint)\s*\(/i.test(value)){
                    const probe=document.createElement('div');
                    probe.style.background=value;
                    if(probe.style.background){
                        if(probe.style.backgroundColor && probe.style.backgroundColor!=='rgba(0, 0, 0, 0)'){
                            card.classList.add('cvi-has-background-color');
                            card.style.setProperty('--cvi-card-background-color',probe.style.backgroundColor);
                        }
                        if(probe.style.backgroundImage && probe.style.backgroundImage!=='none'){
                            layers.push(probe.style.backgroundImage);
                            if(colorSetting.image) layers.push('url(\"'+String(colorSetting.image).replace(/\"/g,'%22')+'\")');
                        }
                    }
                }
            }
            if(source){
                if(!colorSetting){
                    card.classList.add('cvi-has-background');
                    card.style.setProperty('--cvi-card-background','url(\"'+String(source).replace(/\"/g,'%22')+'\")');
                }
                else {
                    layers.push('url(\"'+String(source).replace(/\"/g,'%22')+'\")');
                }
            }
            if(layers.length){
                card.classList.add('cvi-has-background-layer');
                card.style.setProperty('--cvi-card-background-layer',layers.join(', '));
            }
        });
    }
    function applyAll(scope){ applyAvatars(scope || document); applyOnlineBackgrounds(scope || document); }
    function init(){
        applyAll(document);
        document.addEventListener('load',event=>{ if(event.target && event.target.tagName==='IMG') applyAll(event.target.parentElement || document); },true);
        if(document.body && window.MutationObserver){
            const observer=new MutationObserver(records=>{
                records.forEach(record=>record.addedNodes.forEach(node=>{if(node.nodeType===1) applyAll(node);}));
            });
            observer.observe(document.body,{childList:true,subtree:true});
        }
    }
    if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',init); else init();
})();
</script>
<script data-cfasync="false">$(document).ready(function(){ if(typeof boomAddCss === 'function'){ boomAddCss('addons/member_visuals/files/member_visuals.css'); } });</script>
