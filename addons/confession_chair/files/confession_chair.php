<?php
if (!defined('BOOM') || empty($data['user_id']) || !isset($addons['addons']) || $addons['addons'] !== 'confession_chair') { return; }
require_once BOOM_PATH . '/addons/confession_chair/system/addons_function.php';
$ccChairSettings = ccchair_settings();
$ccChairSession = ccchair_active_session(true);
$ccChairVisible = ccchair_can_view_page($ccChairSession, $ccChairSettings);
$ccChairCanReviewReports = ccchair_can_review_reports();
?>
<script data-cfasync="false">
(function($){
    if(window.ccChairAddonLoaded){ return; }
    window.ccChairAddonLoaded = true;
    var pagePath='addons/confession_chair/system/page.php';
    var apiPath='addons/confession_chair/system/api.php';
    var iconPath='addons/confession_chair/files/icon.png';
    var canOpenChair=<?php echo $ccChairVisible ? 'true' : 'false'; ?>;
    var canReviewReports=<?php echo $ccChairCanReviewReports ? 'true' : 'false'; ?>;
    var announcementTimer=null;
    var dismissedSession=0;
    var indicatorTimer=null;
    var reportDecorateTimer=null;

    function api(payload,done){
        payload=payload||{};
        payload.token=(typeof utk!=='undefined'?utk:'');
        $.ajax({url:apiPath,type:'POST',data:payload,dataType:'json',cache:false})
            .done(function(r){if(done){done(r||{code:0,message:'تعذر قراءة الاستجابة.'});}})
            .fail(function(){if(done){done({code:0,message:'تعذر الاتصال بالخادم.'});}});
    }
    function safeText(value){return String(value==null?'':value).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
    function notify(message,success){
        if(typeof callSaved==='function'){callSaved(message,success?1:3);}
        else if(typeof callError==='function'&&!success){callError(message);}
        else{window.alert(message);}
    }
    function goldDot(){return '<span class="ccchair-gold-dot" aria-hidden="true"></span>';}
    function buildChairMenus(){
        if(!canOpenChair){return;}
        var desktop=$('#left_menu #left_menu_content');
        if(desktop.length&&!desktop.find('.ccchair-menu-item').length){
            var item=$('<div title="كرسي الاعتراف" class="bhover left_menu_item ccchair-menu-item" role="button"><div class="left_menu_icon"><img src="'+iconPath+'" alt="">'+goldDot()+'</div></div>');
            var news=desktop.children('.left_menu_item').filter(function(){return ($(this).attr('data-boom')||'')==='panel/news';}).first();
            var wall=desktop.children('.left_menu_item').filter(function(){return ($(this).attr('data-boom')||'')==='panel/friend_wall';}).first();
            if(news.length){news.after(item);}else if(wall.length){wall.after(item);}else{desktop.append(item);}
        }
        var mobile=$('#chat_left_menu #left_main_content');
        if(mobile.length&&!mobile.find('.ccchair-menu-item').length){
            var mobileItem=$('<div class="fmenu_item bhover lmenu_item ccchair-menu-item" role="button"><div class="fmenu_icon"><img src="'+iconPath+'" alt="">'+goldDot()+'</div><div class="fmenu_text">كرسي الاعتراف</div></div>');
            var newsMobile=mobile.children('#news_menu').first();
            var wallMobile=mobile.children('#wall_menu').first();
            if(newsMobile.length){newsMobile.after(mobileItem);}else if(wallMobile.length){wallMobile.after(mobileItem);}else{mobile.append(mobileItem);}
        }
        $('#head_burger').each(function(){if(!$(this).children('.ccchair-burger-dot').length){$(this).append('<span class="ccchair-burger-dot"></span>');}});
        if($('#rlist_open').length&&!$('#rlist_open').children('.ccchair-bottom-dot').length){$('#rlist_open').append('<span class="ccchair-bottom-dot"></span>');}
    }
    function updateDots(show){
        $('.ccchair-menu-item .ccchair-gold-dot,.ccchair-burger-dot,.ccchair-bottom-dot').toggleClass('ccchair-visible',!!show);
    }
    function dismissAnnouncement(sessionId,animate){
        sessionId=Number(sessionId)||0;
        if(announcementTimer){window.clearTimeout(announcementTimer);announcementTimer=null;}
        if(sessionId){dismissedSession=sessionId;try{window.sessionStorage.setItem('ccchair-dismissed-'+sessionId,'1');}catch(e){}}
        var bar=$('#ccchair-announcement');
        if(bar.length){if(animate){bar.stop(true,true).fadeOut(130,function(){$(this).remove();});}else{bar.remove();}}
    }
    function showAnnouncement(data){
        var host=$('#chat_toping');
        if(!host.length){return;}
        var bar=$('#ccchair-announcement');
        if(!data||!data.active||!data.unseen){if(bar.length){bar.remove();}if(announcementTimer){window.clearTimeout(announcementTimer);announcementTimer=null;}return;}
        var sid=Number(data.session_id)||0;
        var dismissed=(dismissedSession===sid);
        try{dismissed=dismissed||window.sessionStorage.getItem('ccchair-dismissed-'+sid)==='1';}catch(e){}
        if(dismissed){if(bar.length){bar.remove();}return;}
        if(bar.length&&Number(bar.attr('data-session'))!==sid){dismissAnnouncement(Number(bar.attr('data-session')),false);bar=$();}
        if(bar.length){return;}
        var seconds=Math.max(2,Math.min(120,Number(data.duration_seconds)||10));
        bar=$('<div id="ccchair-announcement" class="ccchair-announcement" role="status" data-session="'+sid+'"><img class="ccchair-announcement-icon" src="'+iconPath+'" alt=""><span class="ccchair-announcement-text"></span><button type="button" class="ccchair-announcement-go">اذهب الآن</button><button type="button" class="ccchair-announcement-close" aria-label="إغلاق">×</button></div>');
        host.prepend(bar);
        bar.find('.ccchair-announcement-text').text(data.message||('صعد '+(data.name||'عضو')+' على كرسي الاعتراف'));
        bar.on('click','.ccchair-announcement-text,.ccchair-announcement-icon,.ccchair-announcement-go',function(){dismissAnnouncement(sid,true);window.openConfessionChair();});
        bar.on('click','.ccchair-announcement-close',function(e){e.stopPropagation();dismissAnnouncement(sid,true);});
        announcementTimer=window.setTimeout(function(){dismissAnnouncement(sid,true);},seconds*1000);
    }
    function decorateNativeReports(){
        if(!canReviewReports){return;}
        var ids=[];
        $('#report_menu_content .notify_item[id^="report"]').each(function(){
            var id=parseInt(String(this.id).replace('report',''),10);
            if(id>0&&!$(this).attr('data-ccchair-checked')){ids.push(id);}
        });
        if(!ids.length){return;}
        api({action:'report_labels',ids:JSON.stringify(ids)},function(r){
            if(!r||r.code!==1||!Array.isArray(r.items)){return;}
            r.items.forEach(function(item){
                var el=$('#report'+item.report_id);if(!el.length){return;}
                el.attr('data-ccchair-checked','1').attr('data-ccchair-report','1').attr('data-ccchair-question-id',item.question_id||'').removeClass('boom_request').css('cursor','pointer');
                el.find('.notify_text').text(item.message||'بلاغ على سؤال في كرسي الاعتراف');
                el.off('click.ccchairReport').on('click.ccchairReport',function(e){e.preventDefault();e.stopImmediatePropagation();window.openConfessionChair(Number($(this).attr('data-ccchair-question-id'))||0,'reports');});
            });
        });
    }
    window.ccChairRefreshIndicators=function(){
        api({action:'announcement'},function(r){
            var a=r&&r.announcement?r.announcement:null;
            updateDots(!!(a&&a.active&&a.unseen));
            showAnnouncement(a);
        });
        decorateNativeReports();
    };
    window.openConfessionChair=function(questionId,tab){
        if(!canOpenChair&&!questionId){return false;}
        window.ccchairOpenQuestionId=Number(questionId)||0;
        window.ccchairRequestedTab=tab||'';
        if(typeof hideAll==='function'){hideAll();}
        $.post(pagePath,{token:(typeof utk!=='undefined'?utk:''),question_id:window.ccchairOpenQuestionId||0},function(response){
            if(!response){if(typeof callError==='function'){callError(system.error);}return;}
            var scripts=[];
            var markup=String(response).replace(/<script\b[^>]*>([\s\S]*?)<\/script\s*>/gi,function(all,code){if(code&&code.trim()){scripts.push(code);}return '';});
            if(typeof loadPageContent==='function'){loadPageContent(markup);}
            else{$('#page_wrapper').html(markup);if(typeof selectIt==='function'){selectIt();}if(typeof pageTop==='function'){pageTop();}}
            scripts.forEach(function(code){$.globalEval(code);});
        }).fail(function(){if(typeof callError==='function'){callError(system.error);}});
        return false;
    };

    // Native CodyChat notification center: class/data are populated by boomNotify().
    $(document).off('click.ccchairNativeNotification','#notification_menu_content .ccchair-native-notification')
        .on('click.ccchairNativeNotification','#notification_menu_content .ccchair-native-notification',function(e){
            e.preventDefault();
            var qid=parseInt($(this).attr('data'),10)||0;
            if(qid>0){window.openConfessionChair(qid,'questions');}
        });

    $(function(){
        buildChairMenus();
        $(document).off('click.ccchairMenu','.ccchair-menu-item').on('click.ccchairMenu','.ccchair-menu-item',function(e){e.preventDefault();window.openConfessionChair();});
        window.ccChairRefreshIndicators();
        if(indicatorTimer){window.clearInterval(indicatorTimer);}
        indicatorTimer=window.setInterval(window.ccChairRefreshIndicators,10000);
        reportDecorateTimer=window.setInterval(decorateNativeReports,7000);
    });
})(jQuery);
</script>
<script data-cfasync="false">boomAddCss('addons/confession_chair/files/confession_chair.css?v=2.2.5');</script>
