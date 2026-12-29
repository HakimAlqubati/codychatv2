<?php
$pollEnabled = isset($addons['custom10']) ? (int)$addons['custom10'] : 1;
if($pollEnabled === 1 && boomAllow(0)){ ?>
<script data-cfasync="false">
(function($){
    'use strict';
    var pollTemplateLoaded = false;
    var pollRoot = null;
    var pollState = { polls: [], activeId: 0, canManage: false, canViewVoters: true, maxOptions: 8, defaultDuration: 45, allowChange: true };
    var pollClock = null;
    var pollSync = null;
    var pollToastTimer = null;
    var pollVoterPage = 0;
    var pollVoterTotal = 0;
    var pollVoterContext = null;
    var pollSearchTimer = null;

    function pollEscape(value){
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch){
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch];
        });
    }
    function pollRequest(data, done, fail){
        data.token = typeof utk !== 'undefined' ? utk : '';
        $.ajax({
            url: 'addons/poll/system/poll_api.php', type: 'POST', dataType: 'json', cache: false, data: data,
            success: function(response){
                if(response && typeof response === 'object'){ done(response); }
                else { pollToast('تعذر قراءة استجابة الخادم.'); }
            },
            error: function(){ if(typeof fail === 'function'){ fail(); } pollToast('تعذر الاتصال بالخادم.'); }
        });
    }
    function pollToast(message){
        if(!pollRoot) return;
        var toast = pollRoot.find('#poll-toast');
        toast.text(message).addClass('is-visible');
        clearTimeout(pollToastTimer);
        pollToastTimer = setTimeout(function(){ toast.removeClass('is-visible'); }, 2400);
    }
    function pollTemplate(done){
        if(pollTemplateLoaded && pollRoot && pollRoot.length){ done(); return; }
        $.ajax({
            url: 'addons/poll/system/poll_template.php', type: 'POST', dataType: 'html', cache: false,
            data: {token: typeof utk !== 'undefined' ? utk : ''},
            success: function(html){
                if(!html || html.indexOf('poll-addon-root') === -1){ pollToast('تعذر فتح نافذة التصويت.'); return; }
                $('#poll-addon-root').remove();
                $('body').append(html);
                pollRoot = $('#poll-addon-root');
                pollTemplateLoaded = true;
                pollBind();
                done();
            },
            error: function(){ pollToast('تعذر تحميل نافذة التصويت.'); }
        });
    }
    function pollOpen(){
        pollTemplate(function(){
            pollRoot.addClass('is-open');
            pollShowMain();
            pollRefresh(true);
            clearInterval(pollClock); clearInterval(pollSync);
            pollClock = setInterval(pollUpdateClock, 1000);
            pollSync = setInterval(function(){ if(pollRoot && pollRoot.hasClass('is-open')) pollRefresh(false); }, 12000);
        });
    }
    function pollClose(){
        if(!pollRoot) return;
        pollRoot.removeClass('is-open');
        pollRoot.find('.poll-sub-sheet').removeClass('is-open');
        clearInterval(pollClock); clearInterval(pollSync);
    }
    function pollShowMain(){
        if(!pollRoot) return;
        pollRoot.find('.poll-sub-sheet').removeClass('is-open');
        pollRoot.find('#poll-sheet').addClass('is-visible');
    }
    function pollHideMain(){ if(pollRoot) pollRoot.find('#poll-sheet').removeClass('is-visible'); }
    function pollCurrent(){
        for(var i=0;i<pollState.polls.length;i++){
            if(Number(pollState.polls[i].id) === Number(pollState.activeId)) return pollState.polls[i];
        }
        return null;
    }
    function pollRefresh(showLoading){
        if(showLoading && pollRoot){ pollRoot.find('#poll-cards').html('<div class="poll-loading">جارٍ تحميل التصويتات...</div>'); }
        pollRequest({action:'list'}, function(response){
            if(response.code !== 1){ pollToast(response.message || 'تعذر تحميل التصويتات.'); return; }
            pollState.polls = response.polls || [];
            pollState.canManage = response.can_manage === true;
            pollState.canViewVoters = response.can_view_voters === true;
            pollState.maxOptions = Number(response.max_options || 8);
            pollState.defaultDuration = Number(response.default_duration || 0);
            pollState.allowChange = response.allow_change === true;
            if(!pollCurrent() && pollState.polls.length){ pollState.activeId = Number(pollState.polls[0].id); }
            if(!pollState.polls.length){ pollState.activeId = 0; }
            pollRender();
        });
    }
    function pollRender(){
        if(!pollRoot) return;
        var poll = pollCurrent();
        var actions = pollRoot.find('#poll-actions');
        actions.prop('hidden', !pollState.canManage);
        if(!poll){
            pollRoot.find('#poll-switcher').empty();
            pollRoot.find('#poll-question').text('التصويت');
            pollRoot.find('#poll-status-label').text('لا يوجد تصويت');
            pollRoot.find('#poll-countdown').text('');
            pollRoot.find('#poll-cards').empty();
            pollRoot.find('#poll-empty').prop('hidden', false);
            pollRoot.find('#poll-toggle-btn').prop('disabled', true);
            return;
        }
        pollRoot.find('#poll-empty').prop('hidden', true);
        var switcher = pollRoot.find('#poll-switcher');
        switcher.empty();
        pollState.polls.forEach(function(item){
            var tab = $('<button type="button" class="poll-tab"></button>');
            tab.attr('data-poll-id', item.id).text(item.question);
            if(Number(item.id) === Number(pollState.activeId)) tab.addClass('is-active');
            switcher.append(tab);
        });
        pollRoot.find('#poll-question').text(poll.question);
        var status = pollRoot.find('#poll-status');
        status.toggleClass('is-ended', !poll.is_open);
        if(!poll.is_open){
            pollRoot.find('#poll-status-label').text('انتهى التصويت');
            pollRoot.find('#poll-countdown').text('');
        }
        else if(Number(poll.remaining) === -1){
            pollRoot.find('#poll-status-label').text('التصويت مفتوح');
            pollRoot.find('#poll-countdown').text('دون مدة محددة');
        }
        else{
            pollRoot.find('#poll-status-label').text('بدأ التصويت');
            pollRoot.find('#poll-countdown').text(pollFormatTime(poll.remaining));
        }
        var toggle = pollRoot.find('#poll-toggle-btn');
        toggle.prop('disabled', !pollState.canManage);
        pollRoot.find('#poll-toggle-label').text(poll.is_open ? 'إنهاء التصويت' : 'إعادة بدء');
        var cards = pollRoot.find('#poll-cards');
        cards.empty();
        if(!poll.options || !poll.options.length){
            cards.html('<div class="poll-empty">لا توجد خيارات لهذا التصويت.</div>');
            return;
        }
        poll.options.forEach(function(option, index){
            var voted = Number(poll.my_vote) === Number(option.id);
            var voteLocked = Number(poll.my_vote) > 0 && !pollState.allowChange;
            var votedClass = voted ? ' is-voted' : '';
            var endedClass = !poll.is_open ? ' is-locked' : '';
            var winnerClass = option.winner ? ' is-winner' : '';
            var previews = '';
            if(option.preview && option.preview.length){
                previews = '<div class="poll-avatar-stack">';
                option.preview.slice(0,5).forEach(function(voter){
                    previews += '<img src="'+pollEscape(voter.avatar)+'" alt="'+pollEscape(voter.name)+'" title="'+pollEscape(voter.name)+'">';
                });
                previews += '</div>';
            }
            else{ previews = '<span class="poll-no-voters">'+(option.preview_hidden ? 'المصوتون مخفيون' : 'لا يوجد مصوتون بعد')+'</span>'; }
            var card = '<article class="poll-card'+winnerClass+votedClass+endedClass+'" style="animation-delay:'+Math.min(index*45,280)+'ms">'
                + '<div class="poll-card-top"><div class="poll-card-identity"><span class="poll-rank-pill">'+(index+1)+'</span><span class="poll-option-title">'+pollEscape(option.label)+'</span>'
                + (option.winner ? '<span class="poll-winner">الأعلى</span>' : '')+'</div>'
                + '<div class="poll-card-controls"><div class="poll-stats"><span class="poll-percent">'+Number(option.percent)+'%</span><span class="poll-votes">('+Number(option.count)+')</span></div>'
                + '<button type="button" class="poll-vote-btn'+(voted?' is-voted':'')+'" data-poll-vote="'+Number(option.id)+'" '+((!poll.is_open || voteLocked)?'disabled':'')+'>'+(voted?'صوتك ✓':'تصويت')+'</button></div></div>'
                + '<div class="poll-progress"><div class="poll-progress-fill" data-width="'+Number(option.percent)+'%"></div></div>'
                + '<div class="poll-voters-row">'+previews+(pollState.canViewVoters ? '<button type="button" class="poll-open-voters" data-poll-voters="'+Number(option.id)+'" data-poll-option-label="'+pollEscape(option.label)+'">عرض المصوتين</button>' : '')+'</div></article>';
            cards.append(card);
        });
        requestAnimationFrame(function(){ setTimeout(function(){
            if(!pollRoot) return;
            pollRoot.find('.poll-progress-fill').each(function(){ this.style.width = this.getAttribute('data-width') || '0%'; });
        },35); });
    }
    function pollFormatTime(seconds){
        var s=Math.max(0,Number(seconds)||0), m=Math.floor(s/60), r=s%60;
        return String(m).padStart(2,'0')+':'+String(r).padStart(2,'0');
    }
    function pollUpdateClock(){
        var poll=pollCurrent();
        if(!poll || !poll.is_open || Number(poll.remaining) < 0) return;
        poll.remaining=Math.max(0,Number(poll.remaining)-1);
        pollRoot.find('#poll-countdown').text(pollFormatTime(poll.remaining));
        if(poll.remaining===0) pollRefresh(false);
    }
    function pollVote(optionId){
        var poll=pollCurrent();
        if(!poll || !poll.is_open) return;
        pollRequest({action:'vote',poll_id:poll.id,option_id:optionId},function(response){
            if(response.code===1){ pollToast(response.message || 'تم تسجيل صوتك.'); pollRefresh(false); }
            else{ pollToast(response.message || 'تعذر تسجيل صوتك.'); pollRefresh(false); }
        });
    }
    function pollToggleState(){
        var poll=pollCurrent();
        if(!poll || !pollState.canManage) return;
        pollRequest({action:poll.is_open?'end':'reopen',poll_id:poll.id},function(response){
            pollToast(response.message || (response.code===1?'تم تحديث حالة التصويت.':'تعذر تحديث التصويت.'));
            if(response.code===1) pollRefresh(false);
        });
    }
    function pollNewOption(value){
        var list=pollRoot.find('#poll-option-list');
        if(list.children().length >= pollState.maxOptions){ pollToast('وصلت إلى الحد الأقصى للخيارات.'); return; }
        var row=$('<div class="poll-option-row"><input class="poll-option-input" type="text" maxlength="160" required placeholder="اسم الخيار"><button type="button" class="poll-remove-option" aria-label="حذف الخيار">×</button></div>');
        row.find('input').val(value || '');
        row.find('.poll-remove-option').on('click',function(){ if(list.children().length>2) row.remove(); else pollToast('يجب إبقاء خيارين على الأقل.'); });
        list.append(row);
    }
    function pollOpenComposer(){
        pollHideMain();
        var form=pollRoot.find('#poll-composer-form')[0];
        form.reset();
        pollRoot.find('#poll-duration-select').val(String(pollState.defaultDuration));
        var list=pollRoot.find('#poll-option-list').empty();
        pollNewOption(''); pollNewOption('');
        pollRoot.find('#poll-composer').addClass('is-open');
        pollRoot.find('#poll-question-input').trigger('focus');
    }
    function pollCloseComposer(){ pollRoot.find('#poll-composer').removeClass('is-open'); pollShowMain(); }
    function pollOpenVoters(optionId, optionLabel){
        pollVoterContext={optionId:optionId, label:optionLabel, role:'all', search:''};
        pollVoterPage=0; pollVoterTotal=0;
        pollHideMain();
        pollRoot.find('#poll-voters-title').text('المصوتون');
        pollRoot.find('#poll-voters-subtitle').text(optionLabel);
        pollRoot.find('#poll-voters-search').val('');
        pollRoot.find('[data-poll-role]').removeClass('is-active').filter('[data-poll-role="all"]').addClass('is-active');
        pollRoot.find('#poll-voter-list').empty();
        pollRoot.find('#poll-voters').addClass('is-open');
        pollLoadVoters(false);
    }
    function pollLoadVoters(append){
        if(!pollVoterContext) return;
        pollRequest({action:'voters',option_id:pollVoterContext.optionId,page:pollVoterPage,role:pollVoterContext.role,search:pollVoterContext.search},function(response){
            if(response.code!==1){ pollToast(response.message || 'تعذر تحميل المصوتين.'); return; }
            pollVoterTotal=Number(response.total||0);
            var list=pollRoot.find('#poll-voter-list');
            if(!append) list.empty();
            (response.voters||[]).forEach(function(v){
                var item='<li class="poll-voter"><div class="poll-voter-info"><img src="'+pollEscape(v.avatar)+'" alt="'+pollEscape(v.name)+'"><div><strong>'+pollEscape(v.name)+'</strong><small>'+pollEscape(v.rank)+'</small></div></div><time>'+pollEscape(v.time)+'</time></li>';
                list.append(item);
            });
            if(!response.voters || !response.voters.length){ if(!append) list.html('<li class="poll-voters-empty">لا يوجد مصوتون مطابقون.</li>'); }
            pollRoot.find('#poll-voters-subtitle').text(pollVoterContext.label+' · '+pollVoterTotal+' صوت');
            pollRoot.find('#poll-voters-more').prop('hidden',!response.has_more);
        });
    }
    function pollCloseVoters(){ pollRoot.find('#poll-voters').removeClass('is-open'); pollShowMain(); }
    function pollBind(){
        pollRoot.on('click','[data-poll-close]',pollClose);
        pollRoot.on('click','[data-poll-composer-close]',pollCloseComposer);
        pollRoot.on('click','[data-poll-voters-close]',pollCloseVoters);
        pollRoot.on('click','#poll-add-btn',pollOpenComposer);
        pollRoot.on('click','#poll-toggle-btn',pollToggleState);
        pollRoot.on('click','#poll-add-option',function(){ pollNewOption(''); });
        pollRoot.on('click','.poll-tab',function(){ pollState.activeId=Number($(this).attr('data-poll-id')); pollRender(); });
        pollRoot.on('click','[data-poll-vote]',function(){ pollVote(Number($(this).attr('data-poll-vote'))); });
        pollRoot.on('click','[data-poll-voters]',function(){ pollOpenVoters(Number($(this).attr('data-poll-voters')),$(this).attr('data-poll-option-label')||''); });
        pollRoot.on('submit','#poll-composer-form',function(e){
            e.preventDefault();
            var question=$.trim(pollRoot.find('#poll-question-input').val());
            var options=[];
            pollRoot.find('.poll-option-input').each(function(){ var t=$.trim($(this).val()); if(t) options.push(t); });
            if(question.length<3){ pollToast('اكتب سؤالاً لا يقل عن 3 أحرف.'); return; }
            if(options.length<2){ pollToast('أضف خيارين على الأقل.'); return; }
            if(options.length>pollState.maxOptions){ pollToast('تجاوزت الحد الأقصى للخيارات.'); return; }
            var save=pollRoot.find('#poll-save-btn').prop('disabled',true);
            pollRequest({action:'create',question:question,options:JSON.stringify(options),duration:pollRoot.find('#poll-duration-select').val()},function(response){
                save.prop('disabled',false);
                if(response.code===1){ pollToast(response.message || 'تم إنشاء التصويت.'); pollCloseComposer(); pollRefresh(false); }
                else{ pollToast(response.message || 'تعذر حفظ التصويت.'); }
            },function(){ save.prop('disabled',false); });
        });
        pollRoot.on('click','[data-poll-role]',function(){
            pollRoot.find('[data-poll-role]').removeClass('is-active'); $(this).addClass('is-active');
            if(!pollVoterContext) return;
            pollVoterContext.role=$(this).attr('data-poll-role'); pollVoterPage=0; pollLoadVoters(false);
        });
        pollRoot.on('input','#poll-voters-search',function(){
            if(!pollVoterContext) return;
            pollVoterContext.search=$(this).val(); pollVoterPage=0; clearTimeout(pollSearchTimer);
            pollSearchTimer=setTimeout(function(){pollLoadVoters(false);},250);
        });
        pollRoot.on('click','#poll-voters-more',function(){ pollVoterPage++; pollLoadVoters(true); });
        pollRoot.on('keydown',function(e){ if(e.key==='Escape'){ if(pollRoot.find('.poll-sub-sheet.is-open').length){ pollRoot.find('.poll-sub-sheet.is-open').removeClass('is-open'); pollShowMain(); } else { pollClose(); } } });
    }
    function pollAddSidebarItem(){
        var label = <?php echo json_encode(isset($addons['custom9']) && $addons['custom9'] !== '' ? $addons['custom9'] : 'التصويت', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        var position = <?php echo isset($addons['custom2']) ? (int)$addons['custom2'] : 3; ?>;
        var mode = (typeof leftMode !== 'undefined') ? Number(leftMode) : 2;
        var container, item, anchor = null;
        if(mode === 1){
            container = $('#left_menu > #left_menu_content').first();
            if(!container.length) return;
            item = $('<div>', {id:'poll-sidebar-item', title:label, role:'button', tabindex:0, 'aria-label':label, 'class':'bhover left_menu_item poll-addon-open'})
                .append($('<div>', {'class':'left_menu_icon'}).append($('<i>', {'class':'fa fa-chart-pie leftmenui'})));
            if(position === 0) anchor = container.children('[data-boom="panel/room_list"]').first();
            else if(position === 1) anchor = container.children('[data-boom="panel/friend_wall"]').first();
            else if(position === 2) anchor = container.children('[data-boom="panel/news"]').first();
            if(position === 1 && !anchor.length) anchor = container.children('[data-boom="panel/room_list"]').first();
            if(position === 2 && !anchor.length) anchor = container.children('[data-boom="panel/friend_wall"]').first();
            if(position === 2 && !anchor.length) anchor = container.children('[data-boom="panel/room_list"]').first();
        }
        else{
            container = $('#chat_left_menu #left_menu_content #left_main_content').first();
            if(!container.length) return;
            item = $('<div>', {id:'poll-sidebar-item', role:'button', tabindex:0, 'aria-label':label, 'class':'fmenu_item bhover lmenu_item poll-addon-open'})
                .append($('<div>', {'class':'fmenu_icon'}).append($('<i>', {'class':'fa fa-chart-pie menui'})))
                .append($('<div>', {'class':'fmenu_text'}).text(label));
            if(position === 0) anchor = container.children('#room_menu').first();
            else if(position === 1) anchor = container.children('#wall_menu').first();
            else if(position === 2) anchor = container.children('#news_menu').first();
            if(position === 1 && !anchor.length) anchor = container.children('#room_menu').first();
            if(position === 2 && !anchor.length) anchor = container.children('#wall_menu').first();
            if(position === 2 && !anchor.length) anchor = container.children('#room_menu').first();
        }
        $('#poll-sidebar-item').remove();
        if(position !== 3 && anchor && anchor.length){ item.insertAfter(anchor); }
        else{ container.append(item); }
    }
    $(document).ready(function(){
        boomAddCss('addons/poll/files/poll.css');
        pollAddSidebarItem();
        // Run once more after sibling add-ons finish their own ready handlers so bottom means bottom.
        window.setTimeout(pollAddSidebarItem, 180);
        $(document).off('click.pollAddonOpen').on('click.pollAddonOpen','.poll-addon-open',function(e){
            e.preventDefault();
            if(typeof hideAllMenu==='function') hideAllMenu();
            if(typeof hideAll==='function') hideAll();
            if($('#chat_left').length) $('#chat_left').addClass('left_hide');
            pollOpen();
        });
        $(document).off('keydown.pollAddonOpen').on('keydown.pollAddonOpen','.poll-addon-open',function(e){
            if(e.key === 'Enter' || e.key === ' '){ e.preventDefault(); $(this).trigger('click'); }
        });
    });
})(jQuery);
</script>
<?php } ?>
