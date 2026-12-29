<?php
require_once __DIR__ . '/../system/lib.php';
$drConfig = drGetConfig();
if(!drUserAllowed($drConfig) || empty($drConfig['menu']['enabled'])){ return; }
$drTitle = (string)$drConfig['menu']['title'];
$drIcon = preg_replace('/[^a-z0-9-]/i', '', $drConfig['menu']['icon']);
$drPosition = $drConfig['menu']['position'];
?>
<script data-cfasync="false">
(function($){
    if(window.dailyRewardsAddonLoaded){ return; }
    window.dailyRewardsAddonLoaded = true;
    var drMenuTitle = <?php echo json_encode($drTitle, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    var drMenuIcon = <?php echo json_encode($drIcon ?: 'gift'); ?>;
    var drMenuPosition = <?php echo json_encode($drPosition); ?>;
    var drReminderEnabled = <?php echo !empty($drConfig['menu']['reminder_enabled']) ? 'true' : 'false'; ?>;
    var drTemplateLoaded = false;
    var drBusy = false;
    var drState = null;
    var drDailySeconds = 0;
    var drWeeklySeconds = 0;
    var drTick = null;
    var drHeartbeatTimer = null;
    var drStateTimer = null;
    var drReminderTimer = null;
    var drCloseTimer = null;
    var drDrag = {active:false, start:0, delta:0, pointer:null};
    var drApi = 'addons/daily_rewards/system/api.php';

    function drBuildMenuItem(expandedMode, suffix){
        var $item;
        if(expandedMode){
            $item = $('<div id="dr-sidebar-menu-'+suffix+'" class="dr-sidebar-menu fmenu_item bhover lmenu_item" role="button" tabindex="0"><div class="fmenu_icon"><i class="fa fa-'+drMenuIcon+' menui"></i></div><div class="fmenu_text"></div><div class="fmenu_notify"><span class="dr-menu-reminder" aria-label="تذكير بمكافأة اليوم">1</span></div></div>');
            $item.find('.fmenu_text').text(drMenuTitle);
        }
        else{
            $item = $('<div id="dr-sidebar-menu-'+suffix+'" class="dr-sidebar-menu bhover left_menu_item" role="button" tabindex="0"><div class="left_menu_icon"><i class="fa fa-'+drMenuIcon+' leftmenui"></i><span class="dr-menu-reminder dr-menu-reminder-rail" aria-label="تذكير بمكافأة اليوم">1</span></div></div>');
            $item.attr('title', drMenuTitle);
        }
        $item.on('click', function(e){ e.preventDefault(); drOpen(); });
        $item.on('keydown', function(e){ if(e.key === 'Enter' || e.key === ' '){ e.preventDefault(); drOpen(); } });
        return $item;
    }

    function drInsertMenuInto($list, expandedMode, suffix){
        if(!$list.length || $list.find('#dr-sidebar-menu-'+suffix).length){ return; }
        var $item = drBuildMenuItem(expandedMode, suffix);
        var targets = {
            after_rooms: ['#room_menu', '[data-boom="panel/room_list"]'],
            after_wall: ['#wall_menu', '[data-boom="panel/friend_wall"]'],
            after_news: ['#news_menu', '[data-boom="panel/news"]'],
            after_games: ['#game_menu_btn'],
            after_apps: ['#app_menu_btn'],
            after_tools: ['#tool_menu_btn'],
            after_store: ['#store_menu_btn'],
            after_leaderboard: ['#leaderboard_menu_btn']
        };
        var $target = $();
        if(drMenuPosition !== 'bottom' && targets[drMenuPosition]){
            $.each(targets[drMenuPosition], function(_, selector){
                if($target.length){ return false; }
                $target = $list.find(selector).first();
            });
        }
        if($target.length){ $target.after($item); }
        else{ $list.append($item); }
    }

    function drInsertMenu(){
        // CodyChat 11 renders two native left-menu presentations: the compact icon rail
        // and the expanded text menu. Add a peer item to each existing presentation.
        // The entries are not children of categories, leaderboard, or any submenu.
        var $compactList = $('#left_menu').find('#left_menu_content.bsidebar').first();
        var $expandedList = $('#left_main_content').first();
        drInsertMenuInto($compactList, false, 'rail');
        drInsertMenuInto($expandedList, true, 'expanded');
    }

    function drUpdateMenuReminder(state){
        var $badges = $('.dr-sidebar-menu .dr-menu-reminder');
        if(!$badges.length){ return; }
        var show = drReminderEnabled && state && !state.daily_claimed;
        $badges.toggleClass('dr-reminder-visible', !!show);
        if(show){
            $badges.text('1').attr('title','تذكير: أكمل مهام اليوم واستلم مكافأتك');
            $('.dr-sidebar-menu').attr('aria-label', drMenuTitle + ' — لديك مكافأة يومية جديدة');
        }
        else{
            $badges.text('').removeAttr('title');
            $('.dr-sidebar-menu').attr('aria-label', drMenuTitle);
        }
    }

    function drLoadTemplate(done){
        if(drTemplateLoaded && $('#dr-root').length){ done(); return; }
        $.post('addons/daily_rewards/system/template.php', {token:(typeof utk !== 'undefined' ? utk : '')}, function(html){
            if(!html || html.indexOf('dr-root') === -1){ drToast('تعذر تحميل نافذة المكافآت.','error'); return; }
            $('#dr-root').remove();
            $('body').append(html);
            drTemplateLoaded = true;
            drBindSheet();
            done();
        }).fail(function(){ drToast('تعذر الاتصال بالخادم.','error'); });
    }

    function drBindSheet(){
        var $root = $('#dr-root');
        $('#dr-close').off('click').on('click', drClose);
        $('#dr-claim-daily').off('click').on('click', function(){ drClaim('claim_daily'); });
        $('#dr-claim-weekly').off('click').on('click', function(){ drClaim('claim_weekly'); });
        $root.off('click', '.dr-go-news').on('click', '.dr-go-news', function(){
            drClose();
            setTimeout(function(){
                var $news = $('[data-boom="panel/news"]').first();
                if($news.length){ $news.trigger('click'); }
            }, 280);
        });
        var header = document.getElementById('dr-header');
        var sheet = document.getElementById('dr-sheet');
        if(header && sheet){
            header.addEventListener('pointerdown', function(e){
                if(e.target.closest('button')){ return; }
                drDrag.active = true;
                drDrag.start = e.clientY;
                drDrag.delta = 0;
                drDrag.pointer = e.pointerId;
                sheet.classList.add('dr-dragging');
                if(header.setPointerCapture){ header.setPointerCapture(e.pointerId); }
            });
            header.addEventListener('pointermove', function(e){
                if(!drDrag.active){ return; }
                var d = e.clientY - drDrag.start;
                drDrag.delta = d > 0 ? d : d * .2;
                sheet.style.transform = 'translate3d(0,'+drDrag.delta+'px,0)';
            });
            var finish = function(){
                if(!drDrag.active){ return; }
                drDrag.active = false;
                sheet.classList.remove('dr-dragging');
                if(drDrag.delta > 120){ drClose(); }
                else{ sheet.style.transform = ''; }
            };
            header.addEventListener('pointerup', finish);
            header.addEventListener('pointercancel', finish);
        }
    }

    function drOpen(){
        if(typeof hideLeftMenu === 'function'){ hideLeftMenu(); }
        if(typeof closeLeft === 'function'){ closeLeft(); }
        drLoadTemplate(function(){
            var root = document.getElementById('dr-root');
            var sheet = document.getElementById('dr-sheet');
            if(drCloseTimer){ clearTimeout(drCloseTimer); drCloseTimer = null; }
            document.documentElement.classList.add('dr-no-scroll');
            document.body.classList.add('dr-no-scroll');
            root.setAttribute('aria-hidden','false');
            sheet.style.transform = '';
            void sheet.offsetWidth;
            root.classList.add('dr-open');
            drRefresh();
            if(drTick){ clearInterval(drTick); }
            drTick = setInterval(drTickTimers, 1000);
            if(drStateTimer){ clearInterval(drStateTimer); }
            drStateTimer = setInterval(function(){ if($('#dr-root').hasClass('dr-open')){ drRefresh(); } }, 30000);
        });
    }

    function drClose(){
        var root = document.getElementById('dr-root');
        if(!root || !root.classList.contains('dr-open')){ return; }
        root.classList.remove('dr-open');
        root.setAttribute('aria-hidden','true');
        var sheet = document.getElementById('dr-sheet');
        if(sheet){ sheet.classList.remove('dr-dragging'); sheet.style.transform = ''; }
        if(drTick){ clearInterval(drTick); drTick = null; }
        if(drStateTimer){ clearInterval(drStateTimer); drStateTimer = null; }
        drCloseTimer = setTimeout(function(){
            document.documentElement.classList.remove('dr-no-scroll');
            document.body.classList.remove('dr-no-scroll');
            var scroll = document.getElementById('dr-scroll');
            if(scroll){ scroll.scrollTop = 0; }
            drCloseTimer = null;
        }, 280);
    }

    function drPost(command, data, done){
        data = data || {};
        data.do = command;
        if(!data.token && typeof utk !== 'undefined'){ data.token = utk; }
        $.ajax({url:drApi, type:'POST', dataType:'json', data:data, cache:false})
            .done(function(res){ if(done){ done(res || {}); } })
            .fail(function(){ if(done){ done({code:0,message:'تعذر الاتصال بالخادم.'}); } });
    }

    function drRefresh(silent){
        drPost('state', {}, function(res){
            if(!res || res.code !== 1 || !res.state){
                if(!silent){ drToast((res && res.message) || 'تعذر تحميل حالة المكافآت.','error'); }
                drUpdateMenuReminder(null);
                return;
            }
            drState = res.state;
            drDailySeconds = parseInt(drState.daily_seconds || 0,10);
            drWeeklySeconds = parseInt(drState.weekly_seconds || 0,10);
            drUpdateMenuReminder(drState);
            drRender();
        });
    }

    function drRender(){
        if(!drState){ return; }
        drUpdateMenuReminder(drState);
        $('#dr-completed-head').text(drState.completed_days+'/7');
        $('#dr-remaining').text(drState.tasks_total < 1 ? 'لا توجد مهام مفعّلة' : (drState.tasks_done === drState.tasks_total ? 'اكتملت جميع المهام!' : 'متبقي '+(drState.tasks_total-drState.tasks_done)+' من '+drState.tasks_total));
        drRenderDays();
        drRenderTasks();
        drRenderWeekly();
        var dailyBtn = $('#dr-claim-daily');
        if(drState.daily_claimed){
            dailyBtn.prop('disabled',true).removeClass('dr-claim-active').addClass('dr-claim-success').html('<i class="fa fa-check-circle"></i><span>تم استلام جائزة اليوم</span>');
        }
        else if(drState.daily_ready){
            dailyBtn.prop('disabled',false).removeClass('dr-claim-disabled dr-claim-success').addClass('dr-claim-active').html('<i class="fa fa-gift"></i><span>استلام جائزة اليوم</span>');
        }
        else{
            dailyBtn.prop('disabled',true).removeClass('dr-claim-active dr-claim-success').addClass('dr-claim-disabled').html('<i class="fa fa-gift"></i><span>استلام جائزة اليوم</span>');
        }
        var weeklyBtn = $('#dr-claim-weekly');
        if(drState.weekly_claimed){
            weeklyBtn.prop('disabled',true).removeClass('dr-claim-weekly-active').addClass('dr-claim-success').html('<i class="fa fa-check-circle"></i><span>تم استلام الجائزة الكبرى</span>');
        }
        else if(drState.weekly_unlocked){
            weeklyBtn.prop('disabled',false).removeClass('dr-claim-disabled dr-claim-success').addClass('dr-claim-weekly-active').html('<i class="fa fa-trophy"></i><span>المطالبة بالجائزة الكبرى</span>');
        }
        else if(parseInt(drState.weekly_missed_days || 0,10) > 0){
            weeklyBtn.prop('disabled',true).removeClass('dr-claim-weekly-active dr-claim-success').addClass('dr-claim-disabled').html('<i class="fa fa-lock"></i><span>فاتك يوم — الجائزة الكبرى غير مستحقة</span>');
        }
        else{
            weeklyBtn.prop('disabled',true).removeClass('dr-claim-weekly-active dr-claim-success').addClass('dr-claim-disabled').html('<i class="fa fa-trophy"></i><span>أكمل الأيام السبعة لاستحقاق الجائزة الكبرى</span>');
        }
        var notices = [];
        if(parseInt(drState.weekly_missed_days || 0,10) > 0){ notices.push('فاتك '+parseInt(drState.weekly_missed_days,10)+' يوم من هذا الأسبوع؛ لن تُمنح الجائزة الكبرى في هذا الأسبوع.'); }
        if(!drState.wallet_active){ notices.push('مكافآت الذهب والجواهر غير مفعلة لأن نظام المحفظة في الشات متوقف.'); }
        if(!drState.level_active){ notices.push('مكافآت المستوى غير مفعلة لأن نظام المستويات في الشات متوقف.'); }
        $('#dr-feature-note').prop('hidden', notices.length === 0).text(notices.join(' '));
    }

    function drRenderDays(){
        var html = '';
        $.each(drState.days || [], function(i,day){
            var statusClass = 'dr-day-'+day.status;
            var statusText = {completed:'مكتمل',ready:'جاهزة',today:'اليوم',missed:'فائت',locked:'قادم'}[day.status] || '';
            html += '<div class="dr-day '+statusClass+'">'+
                '<div class="dr-day-name">'+drEscape(day.name)+'</div>'+
                '<div class="dr-day-date">'+drEscape(day.date)+'</div>'+
                '<div class="dr-day-mark">'+(day.status==='completed'?'<i class="fa fa-check"></i>':day.status==='ready'?'<i class="fa fa-gift"></i>':day.status==='missed'?'<i class="fa fa-times"></i>':day.status==='today'?'<i class="fa fa-circle"></i>':'<i class="fa fa-lock"></i>')+'</div>'+
                '<span class="dr-day-status">'+statusText+'</span>'+
                '<div class="dr-day-reward"><i class="fa fa-coins"></i><b>'+drNumber(day.gold)+'</b></div>'+
                (day.ruby>0?'<div class="dr-day-reward dr-day-ruby"><i class="fa fa-diamond"></i><b>'+drNumber(day.ruby)+'</b></div>':'')+
                (day.levels>0?'<span class="dr-day-level">+'+drNumber(day.levels)+' مستوى</span>':'')+
            '</div>';
        });
        $('#dr-days').html(html);
    }

    function drRenderTasks(){
        var html = '';
        $.each(drState.tasks || [], function(i,task){
            var percent = Math.min(100, Math.round((task.current / task.target) * 100));
            var done = !!task.done;
            html += '<div class="dr-task '+(done?'dr-task-done':'dr-task-'+drEscape(task.tone))+'">'+
                '<div class="dr-task-top">'+
                    '<span class="dr-task-icon"><i class="'+drEscape(task.icon)+'"></i></span>'+
                    '<span class="dr-task-copy"><b>'+drEscape(task.title)+'</b><small>'+drEscape(task.description)+'</small></span>'+
                    (task.action && !done ? '<button type="button" class="dr-go-news">اذهب</button>' : '<span class="dr-task-count">'+drNumber(task.current)+' / '+drNumber(task.target)+'</span>')+
                '</div>'+
                '<div class="dr-task-progress"><span style="width:'+percent+'%"></span></div>'+
                '<div class="dr-task-foot"><small>'+(done?'اكتملت المهمة':drEscape(task.unit || ''))+'</small><b>'+drNumber(task.current)+' / '+drNumber(task.target)+'</b></div>'+
            '</div>';
        });
        if(!html){ html = '<div class="dr-empty">لا توجد مهام مفعلة حالياً.</div>'; }
        $('#dr-tasks').html(html);
    }

    function drRenderWeekly(){
        var r = drState.weekly_reward || {gold:0,ruby:0,levels:0};
        var prizes = [
            '<div class="dr-prize"><i class="fa fa-coins"></i><b>'+drNumber(r.gold)+'</b><small>عملة ذهبية</small></div>',
            '<div class="dr-prize dr-prize-ruby"><i class="fa fa-diamond"></i><b>'+drNumber(r.ruby)+'</b><small>جوهرة</small></div>',
            '<div class="dr-prize dr-prize-level"><i class="fa fa-line-chart"></i><b>+'+drNumber(r.levels)+'</b><small>مستوى</small></div>'
        ];
        $('#dr-weekly-prizes').html(prizes.join(''));
        $('#dr-week-progress').text(drState.completed_days+' من 7 أيام');
        $('#dr-week-bar').css('width',Math.round((drState.completed_days/7)*100)+'%');
    }

    function drTickTimers(){
        if(!drState || !$('#dr-root').hasClass('dr-open')){ return; }
        if(drDailySeconds>0){ drDailySeconds--; }
        if(drWeeklySeconds>0){ drWeeklySeconds--; }
        var d = drDailySeconds;
        var h = Math.floor(d/3600), m = Math.floor((d%3600)/60), s = d%60;
        $('#dr-daily-timer').text(drPad(h)+':'+drPad(m)+':'+drPad(s));
        var days = Math.floor(drWeeklySeconds/86400), rest = drWeeklySeconds%86400;
        var wh = Math.floor(rest/3600), wm = Math.floor((rest%3600)/60), ws = rest%60;
        $('#dr-week-timer').text('ينتهي الأسبوع بعد '+days+'ي '+drPad(wh)+':'+drPad(wm)+':'+drPad(ws));
        if(drDailySeconds===0 || drWeeklySeconds===0){ drRefresh(); }
    }
    function drPad(n){ return String(n).padStart(2,'0'); }
    function drNumber(n){ return Number(n||0).toLocaleString('en-US'); }
    function drEscape(v){
        return String(v==null?'':v).replace(/[&<>"']/g,function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]; });
    }
    function drToast(message,type){
        if(!$('#dr-toasts').length){ return; }
        var cls = type==='success'?'dr-toast-success':type==='error'?'dr-toast-error':'dr-toast-info';
        var $toast = $('<div class="dr-toast '+cls+'"></div>').text(message);
        $('#dr-toasts').empty().append($toast);
        setTimeout(function(){ $toast.addClass('dr-toast-out'); setTimeout(function(){ $toast.remove(); },250); },2600);
    }

    function drClaim(command){
        if(drBusy){ return; }
        drBusy = true;
        var $btn = command==='claim_daily'?$('#dr-claim-daily'):$('#dr-claim-weekly');
        var oldHtml = $btn.html();
        $btn.prop('disabled',true).html('<i class="fa fa-circle-o-notch fa-spin"></i><span>جارٍ اعتماد المكافأة...</span>');
        drPost(command, {}, function(res){
            drBusy = false;
            if(res && res.code===1){
                drState = res.state || drState;
                if(drState){
                    drDailySeconds = parseInt(drState.daily_seconds||0,10);
                    drWeeklySeconds = parseInt(drState.weekly_seconds||0,10);
                    drRender();
                }
                drToast(res.message || 'تم استلام المكافأة.','success');
            }
            else{
                $btn.html(oldHtml);
                drRefresh();
                drToast((res && res.message) || 'تعذر استلام المكافأة.','error');
            }
        });
    }

    function drHeartbeat(){
        if(document.visibilityState !== 'visible'){ return; }
        drPost('heartbeat', {}, function(){});
    }
    $(document).ready(function(){
        boomAddCss('addons/daily_rewards/files/daily_rewards.css');
        drInsertMenu();
        drRefresh(true);
        if(drReminderTimer){ clearInterval(drReminderTimer); }
        drReminderTimer = setInterval(function(){ drRefresh(true); },60000);
        drHeartbeat();
        if(drHeartbeatTimer){ clearInterval(drHeartbeatTimer); }
        drHeartbeatTimer = setInterval(drHeartbeat,60000);
        document.addEventListener('visibilitychange', function(){ if(document.visibilityState==='visible'){ drHeartbeat(); drRefresh(true); } });
        $(document).on('keydown.dailyRewards',function(e){ if(e.key==='Escape'){ drClose(); } });
    });
})(jQuery);
</script>
