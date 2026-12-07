<?php
if(!defined('BOOM') || !isset($addons['addons']) || $addons['addons'] !== 'chat_alerts'){
    return;
}
require_once BOOM_PATH . '/system/addon_menu_labels.php';
$chatAlertsMenuTitle = addonMenuLabelGet('chat_alerts', 'نظام الإشعارات');
$chatAlertsCanPublish = !empty($data['user_id']) && boomAllow((int)($addons['addons_access'] ?? 100));
?>
<script data-cfasync="false">
(function($){
    var menuTitle = <?php echo json_encode($chatAlertsMenuTitle, JSON_UNESCAPED_UNICODE); ?>;
    var canPublish = <?php echo $chatAlertsCanPublish ? 'true' : 'false'; ?>;
    if(window.chatAlertsAddonLoaded){ return; }
    window.chatAlertsAddonLoaded = true;

    function buildChatAlertMenus(){
        if(!canPublish){ return; }
        var desktop = $('#left_menu #left_menu_content');
        var mobile = $('#chat_left_menu #left_main_content');

        if(desktop.length && !desktop.find('.chat_alert_menu_item').length){
            var itemDesktop = $('<div class="bhover left_menu_item chat_alert_menu_item" title="' + $('<div/>').text(menuTitle).html() + '" onclick="openChatAlerts();"><div class="left_menu_icon"><i class="fa fa-bullhorn leftmenui"></i></div></div>');
            var wallDesktop = desktop.children('.left_menu_item').filter(function(){ return (($(this).attr('onclick') || '').indexOf('getWall') !== -1); }).first();
            var storyDesktop = desktop.children('#rw_news_desktop_menu').first();
            var newsDesktop = desktop.children('.left_menu_item').filter(function(){ return (($(this).attr('onclick') || '').indexOf('getNews') !== -1); }).first();
            if(wallDesktop.length){ wallDesktop.after(itemDesktop); }
            else if(storyDesktop.length){ storyDesktop.after(itemDesktop); }
            else if(newsDesktop.length){ newsDesktop.after(itemDesktop); }
            else { desktop.append(itemDesktop); }
        }

        if(mobile.length && !mobile.find('.chat_alert_menu_item').length){
            var itemMobile = $('<div class="fmenu_item bhover lmenu_item chat_alert_menu_item" onclick="openChatAlerts();"><div class="fmenu_icon"><i class="fa fa-bullhorn menui"></i></div><div class="fmenu_text"></div><div class="fmenu_notify"></div></div>');
            itemMobile.find('.fmenu_text').text(menuTitle);
            var wallMobile = mobile.children('#wall_menu').first();
            var storyMobile = mobile.children('#rw_news_side_menu').first();
            var newsMobile = mobile.children('#news_menu').first();
            if(wallMobile.length){ wallMobile.after(itemMobile); }
            else if(storyMobile.length){ storyMobile.after(itemMobile); }
            else if(newsMobile.length){ newsMobile.after(itemMobile); }
            else { mobile.append(itemMobile); }
        }
    }

    var tickerDismissed = false;
    function renderChatAlertTicker(data){
        var $host = $('#chat_toping');
        if(!$host.length){ return; }
        var $bar = $('#chat_alert_ticker');
        if(!$bar.length){
            $bar = $('<div id="chat_alert_ticker" class="chat-alert-ticker" hidden role="region" aria-label="الإشعارات المهمة"><i class="fa fa-bullhorn chat-alert-ticker-icon" aria-hidden="true"></i><span class="chat-alert-ticker-label">إعلان</span><div class="chat-alert-ticker-viewport"><div class="chat-alert-ticker-track"></div></div><button type="button" class="chat-alert-ticker-close" aria-label="إخفاء الشريط">×</button></div>');
            $host.prepend($bar);
            $bar.on('click', '.chat-alert-ticker-close', function(e){ e.stopPropagation(); tickerDismissed=true; $bar.prop('hidden',true); });
            $bar.on('click', '.chat-alert-ticker-viewport, .chat-alert-ticker-label, .chat-alert-ticker-icon', function(){ if(typeof window.openChatAlerts==='function'){ window.openChatAlerts(); } });
        }
        if(!data || !data.enabled || !Array.isArray(data.items) || !data.items.length){ $bar.prop('hidden',true); return; }
        if(tickerDismissed){ return; }
        var $track=$bar.find('.chat-alert-ticker-track').empty();
        data.items.slice().reverse().forEach(function(item,index){
            var $message=$('<span class="chat-alert-ticker-text"></span>');
            if(item.title){ $message.append($('<strong></strong>').text(item.title)); }
            $message.append(document.createTextNode(item.message || ''));
            $track.append($message);
            if(index < data.items.length-1){ $track.append('<span class="chat-alert-ticker-separator" aria-hidden="true">◆</span>'); }
        });
        $bar.prop('hidden',false);
        requestAnimationFrame(function(){
            var viewport=$bar.find('.chat-alert-ticker-viewport').width() || $bar.width() || 320;
            var content=$track[0] ? $track[0].scrollWidth : viewport;
            var speed=Math.max(15,Math.min(120,parseInt(data.speed,10)||45));
            var duration=Math.max(8,(viewport+content)/speed);
            $bar[0].style.setProperty('--chat-alert-duration',duration+'s');
            $bar[0].style.setProperty('--chat-alert-start',viewport+'px');
            $track.css('animation-duration',duration+'s');
        });
    }
    function refreshChatAlertTicker(){
        $.ajax({url:'addons/chat_alerts/system/ticker.php',type:'POST',data:{},dataType:'json',cache:false})
            .done(renderChatAlertTicker)
            .fail(function(){ var $bar=$('#chat_alert_ticker'); if($bar.length){ $bar.prop('hidden',true); } });
    }

    window.openChatAlerts = function(){
        if(!canPublish){ return false; }
        $.ajax({
            url: 'addons/chat_alerts/system/panel.php',
            type: 'post',
            cache: false,
            dataType: 'json',
            data: {},
            beforeSend: function(){ prepareLeft(380); },
            success: function(response){
                if(response && response.code == 1){
                    showLeftPanel(response.content, 380, response.title || menuTitle);
                }
            },
            error: function(){ callError(system.error); }
        });
    };

    $(function(){
        buildChatAlertMenus();
        refreshChatAlertTicker();
        window.setInterval(refreshChatAlertTicker, 120000);
    });
})(jQuery);
</script>
<script data-cfasync="false">
boomAddCss('addons/chat_alerts/files/chat_alerts.css');
</script>
