<?php
if (!defined('BOOM')) { die(); }
require_once dirname(__DIR__) . '/system/addons_function.php';
$sdConfig = sd_config();
if (empty($sdConfig['general']['enabled']) || empty($sdConfig['general']['show_menu'])) { return; }
$sdLabel = 'اليوميات والقصص';
$sdLabelJs = json_encode($sdLabel, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>
<script data-cfasync="false">
(function () {
    'use strict';
    var label = <?php echo $sdLabelJs; ?>;
    var addonPage = 'addons/Stories_Diaries/files/page.php';
    var badgeAPI = 'addons/Stories_Diaries/files/api.php';
    var badgeRuntime = window.__sdNavBadgeRuntime || (window.__sdNavBadgeRuntime = {busy:false,timer:null,observer:null,style:false,lastCount:-1});
    function badgeRequest(action) {
        var body = new URLSearchParams();
        body.set('action', action);
        body.set('token', window.utk || '');
        return fetch(badgeAPI, {method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body.toString()})
            .then(function(response){return response.json();})
            .then(function(json){if(!json || !json.ok)throw new Error(json && json.message ? json.message : 'badge request failed');return json.data || {};});
    }
    function setBadgeStyle(appearance) {
        appearance = appearance || {};
        var background = /^#[0-9a-f]{6}$/i.test(String(appearance.nav_counter_background || '')) ? appearance.nav_counter_background : '#2563EB';
        var color = /^#[0-9a-f]{6}$/i.test(String(appearance.nav_counter_text || '')) ? appearance.nav_counter_text : '#FFFFFF';
        var size = Math.max(16, Math.min(36, Number(appearance.nav_counter_size) || 22));
        var fontSize = Math.max(8, Math.min(18, Number(appearance.nav_counter_font_size) || 10));
        document.documentElement.style.setProperty('--sd-nav-counter-bg', background);
        document.documentElement.style.setProperty('--sd-nav-counter-color', color);
        document.documentElement.style.setProperty('--sd-nav-counter-size', size + 'px');
        document.documentElement.style.setProperty('--sd-nav-counter-font', fontSize + 'px');
    }
    function installBadgeStyle() {
        if (badgeRuntime.style || !document.head) return;
        var style = document.createElement('style');
        style.id = 'sd-nav-counter-style';
        style.textContent = '.sd-nav-counter{display:none;align-items:center;justify-content:center;box-sizing:border-box;min-width:var(--sd-nav-counter-size,22px);height:var(--sd-nav-counter-size,22px);padding:0 5px;border-radius:999px;background:var(--sd-nav-counter-bg,#2563EB);color:var(--sd-nav-counter-color,#FFFFFF);font-size:var(--sd-nav-counter-font,10px);font-weight:600;line-height:1;font-variant-numeric:tabular-nums;white-space:nowrap;z-index:30;pointer-events:none}.sd-nav-counter.is-visible{display:inline-flex}.sd-sidemenu-counter-anchor{position:relative}.sd-sidemenu-counter-anchor>.sd-nav-counter{position:absolute;top:-5px;right:-6px}.sd-hamburger-counter-anchor{position:relative}.sd-hamburger-counter-anchor>.sd-nav-counter{position:absolute;top:auto;bottom:1px;right:-6px}.sd-fmenu-counter-wrap{display:table-cell;position:relative;vertical-align:middle;width:34px;overflow:visible;text-align:center}.sd-fmenu-counter-wrap>.sd-nav-counter{position:relative}';
        document.head.appendChild(style);
        badgeRuntime.style = true;
    }
    function ensureCounter(host, position) {
        if (!host) return null;
        var badge = null;
        for (var i=0; i<host.children.length; i++) { if (host.children[i].classList && host.children[i].classList.contains('sd-nav-counter')) { badge = host.children[i]; break; } }
        if (!badge) { badge = document.createElement('span'); badge.className = 'sd-nav-counter'; badge.setAttribute('aria-label','عدد القصص واليوميات الجديدة'); badge.setAttribute('aria-live','polite'); host.appendChild(badge); }
        if (position === 'sidebar') host.classList.add('sd-sidemenu-counter-anchor');
        if (position === 'hamburger') host.classList.add('sd-hamburger-counter-anchor');
        return badge;
    }
    function loadStoriesPage() {
        if (typeof window.loadLob === 'function') {
            badgeRequest('badge_mark_read').catch(function(){});
            updateBadge(true);
            window.loadLob(addonPage, label);
            return true;
        }
        return false;
    }
    function bindMenuItem(item) {
        if (!item || item.dataset.sdClickBound === '1') return;
        item.dataset.sdClickBound = '1';
        item.addEventListener('click', loadStoriesPage);
        item.addEventListener('keydown', function (event) { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); loadStoriesPage(); } });
    }
    function installStoriesDiariesMenu() {
        installBadgeStyle();
        var sidebar = document.querySelector('#left_menu .bsidebar');
        if (sidebar) {
            var item = sidebar.querySelector('[data-sd-menu="1"]');
            if (!item) {
                var news = sidebar.querySelector('.left_menu_item[data-boom="panel/news"]');
                if (news) {
                    item = document.createElement('div');
                    item.className = 'bhover left_menu_item sd-native-menu-item';
                    item.setAttribute('title', label); item.setAttribute('aria-label', label);
                    item.setAttribute('role', 'button'); item.setAttribute('tabindex', '0'); item.setAttribute('data-sd-menu', '1');
                    item.innerHTML = '<div class="left_menu_icon"><i class="fa fa-code leftmenui" aria-hidden="true"></i></div>';
                    news.insertAdjacentElement('afterend', item);
                }
            }
            if (item) { bindMenuItem(item); ensureCounter(item.querySelector('.left_menu_icon'), 'sidebar'); }
        }
        var compactMenu = document.querySelector('#chat_left_menu #left_main_content');
        if (compactMenu) {
            var compactItem = compactMenu.querySelector('[data-sd-menu="1"]');
            if (!compactItem) {
                var compactNews = compactMenu.querySelector('#news_menu');
                if (compactNews) {
                    compactItem = document.createElement('div');
                    compactItem.className = 'fmenu_item bhover lmenu_item sd-native-menu-item';
                    compactItem.setAttribute('role','button'); compactItem.setAttribute('tabindex','0'); compactItem.setAttribute('data-sd-menu','1');
                    compactItem.innerHTML = '<div class="fmenu_icon"><i class="fa fa-book-open menui" aria-hidden="true"></i></div><div class="fmenu_text">' + label + '</div><div class="fmenu_notify sd-fmenu-counter-wrap"><span class="sd-nav-counter" aria-label="عدد القصص واليوميات الجديدة" aria-live="polite"></span></div>';
                    compactNews.insertAdjacentElement('afterend', compactItem);
                }
            }
            if (compactItem) {
                bindMenuItem(compactItem);
                if (!compactItem.querySelector('.sd-nav-counter')) { var wrap=document.createElement('div');wrap.className='fmenu_notify sd-fmenu-counter-wrap';var b=document.createElement('span');b.className='sd-nav-counter';b.setAttribute('aria-label','عدد القصص واليوميات الجديدة');b.setAttribute('aria-live','polite');wrap.appendChild(b);compactItem.appendChild(wrap); }
            }
        }
        document.querySelectorAll('#head_burger .notif_zone').forEach(function(zone){ ensureCounter(zone,'hamburger'); });
    }
    function paintBadges(count, enabled) {
        var value = Math.max(0, Number(count) || 0);
        var visible = !!enabled && value > 0 && !document.getElementById('sd-app');
        document.querySelectorAll('.sd-nav-counter').forEach(function(badge){
            badge.classList.toggle('is-visible', visible);
            badge.textContent = String(value);
            badge.setAttribute('aria-label', value + ' من القصص واليوميات الجديدة');
            badge.title = value + ' من القصص واليوميات الجديدة';
        });
        badgeRuntime.lastCount = visible ? value : 0;
    }
    function updateBadge(force) {
        if (badgeRuntime.busy) return;
        badgeRuntime.busy = true;
        badgeRequest('badge_count').then(function(data){
            setBadgeStyle(data.appearance || {});
            var enabled = data.enabled !== false && !!(data.appearance || {}).nav_counter_enabled;
            var count = Number(data.count) || 0;
            if (document.getElementById('sd-app')) {
                paintBadges(0, false);
                if (count > 0) badgeRequest('badge_mark_read').catch(function(){});
            } else {
                paintBadges(count, enabled);
            }
        }).catch(function(){ if (force) paintBadges(0,false); }).finally(function(){badgeRuntime.busy=false;});
    }
    function routeShareLink() {
        var params = new URLSearchParams(window.location.search);
        var storyId = Number(params.get('sd_story') || 0), diaryId = Number(params.get('sd_diary') || 0);
        if ((!storyId && !diaryId) || window.__sdShareRouted) return;
        window.__sdShareRouted = true;
        window.SD_DEEPLINK = storyId ? {type:'story', id:storyId} : {type:'diary', id:diaryId};
        var attempts = 0;
        (function retryLoad() { if (loadStoriesPage()) return; if (++attempts < 40) window.setTimeout(retryLoad, 250); })();
    }
    function installSharePreviews() {
        if (window.__sdSharePreviewObserver || !document.body) return;
        var style = document.createElement('style');
        style.textContent = '.sd-chat-share-preview{display:flex;gap:9px;align-items:center;max-width:300px;margin:7px 0;padding:8px;border:1px solid #dbe2ef;border-radius:12px;background:#fff;color:#1f2937;text-decoration:none;direction:rtl;text-align:right;box-shadow:0 1px 3px rgba(15,23,42,.06)}.sd-chat-share-preview img{width:52px;height:52px;object-fit:cover;border-radius:9px;flex:0 0 52px}.sd-chat-share-preview .sd-share-icon{width:52px;height:52px;border-radius:9px;background:#eef2ff;color:#4f46e5;display:grid;place-items:center;font-size:20px;flex:0 0 52px}.sd-chat-share-preview strong{display:block;font-size:11px;font-weight:600;line-height:1.5}.sd-chat-share-preview small{display:block;font-size:10px;color:#6b7280;line-height:1.45;margin-top:2px}.sd-chat-share-preview .sd-share-author{font-size:9px;color:#4f46e5;margin-top:4px}';
        document.head.appendChild(style);
        function scan(root) {
            if (!root || root.nodeType !== 1 && root !== document) return;
            var links = [];
            if (root.matches && root.matches('a[href]')) links.push(root);
            if (root.querySelectorAll) links = links.concat(Array.from(root.querySelectorAll('a[href]')));
            links.forEach(function (anchor) {
                if (anchor.classList.contains('sd-chat-share-preview') || anchor.dataset.sdPreviewRequested === '1') return;
                var url; try { url = new URL(anchor.getAttribute('href'), window.location.href); } catch (_) { return; }
                if (url.origin !== window.location.origin) return;
                var storyId = Number(url.searchParams.get('sd_story') || 0), diaryId = Number(url.searchParams.get('sd_diary') || 0);
                if (!storyId && !diaryId) return;
                anchor.dataset.sdPreviewRequested = '1';
                var type = storyId ? 'story' : 'diary', id = storyId || diaryId;
                var body = new URLSearchParams(); body.set('action','share_preview'); body.set('type',type); body.set('id',String(id)); body.set('token',window.utk || '');
                fetch('addons/Stories_Diaries/files/api.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body.toString()})
                    .then(function(response){return response.json();})
                    .then(function(json){
                        if(!json || !json.ok || !json.data || !json.data.available || !anchor.isConnected) return;
                        var data=json.data, card=document.createElement('a');card.className='sd-chat-share-preview';card.href=anchor.href;card.setAttribute('aria-label','فتح '+(data.title||'المحتوى المشترك'));
                        if(data.media && data.media.kind==='image') { var image=document.createElement('img');image.src=data.media.url;image.alt='';card.appendChild(image); }
                        else { var icon=document.createElement('span');icon.className='sd-share-icon';icon.textContent=data.kind==='video'?'▶':(data.kind==='audio'?'♫':(type==='story'?'◉':'▤'));card.appendChild(icon); }
                        var text=document.createElement('span');text.style.minWidth='0';var title=document.createElement('strong');title.textContent=data.title||'محتوى مشترك';var description=document.createElement('small');description.textContent=(data.description||'').slice(0,150)||'اضغط لفتح المحتوى مباشرة';var author=document.createElement('small');author.className='sd-share-author';author.textContent='بواسطة '+(data.author||'عضو');text.appendChild(title);text.appendChild(description);text.appendChild(author);card.appendChild(text);anchor.insertAdjacentElement('afterend',card);
                    }).catch(function(){});
            });
        }
        scan(document.body);
        var observer = new MutationObserver(function(records){records.forEach(function(record){record.addedNodes.forEach(function(node){if(node.nodeType===1)scan(node);});});});
        observer.observe(document.body,{childList:true,subtree:true});window.__sdSharePreviewObserver=observer;
    }
    function init() {
        installStoriesDiariesMenu(); routeShareLink(); installSharePreviews(); updateBadge(true);
        if (!badgeRuntime.timer) badgeRuntime.timer = window.setInterval(function(){installStoriesDiariesMenu();updateBadge(false);}, 30000);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true}); else init();
    if (!badgeRuntime.observer && document.documentElement) {
        badgeRuntime.observer = new MutationObserver(function(){ installStoriesDiariesMenu(); });
        badgeRuntime.observer.observe(document.documentElement,{childList:true,subtree:true});
    }
})();
</script>
