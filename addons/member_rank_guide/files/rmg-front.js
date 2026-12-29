(function (window, document, $) {
    'use strict';
    if (!$ || window.rmgFrontBooted) return;
    window.rmgFrontBooted = true;

    var cfg = window.RMG_MENU_CONFIG || {};
    var verificationCfg = window.RMG_VERIFICATION_MENU_CONFIG || {};
    var privacyMenusCfg = window.RMG_PRIVACY_MENU_CONFIG || [];
    var privacyTopicCfg = window.RMG_PRIVACY_TOPIC_CONFIG || [];
    var savedChatNodes = null;
    var guideActive = false;
    var styleId = 'rmg-front-style-link';
    var toggleAllGeneration = 0;

    function addStylesheet() {
        if (!document.getElementById('rmg-fonts-style-link')) {
            var fontLink = document.createElement('link'); fontLink.id = 'rmg-fonts-style-link'; fontLink.rel = 'stylesheet'; fontLink.href = 'addons/member_rank_guide/files/rmg-fonts.css?v=4'; document.head.appendChild(fontLink);
        }
        if (!document.getElementById(styleId)) {
            var link = document.createElement('link');
            link.id = styleId;
            link.rel = 'stylesheet';
            link.href = 'addons/member_rank_guide/files/guide.css?v=9';
            document.head.appendChild(link);
        }
        if (!document.getElementById('rmg-page-protection-style')) {
            var protectStyle=document.createElement('style');protectStyle.id='rmg-page-protection-style';
            protectStyle.textContent='.rmg-page,.rmg-verification-page,.rmg-privacy-page{-webkit-user-select:none!important;user-select:none!important;-webkit-touch-callout:none!important}.rmg-page img,.rmg-verification-page img,.rmg-privacy-page img,.rmg-page svg,.rmg-verification-page svg,.rmg-privacy-page svg{-webkit-user-drag:none!important;user-drag:none!important;pointer-events:none}.rmg-page input,.rmg-page textarea,.rmg-verification-page input,.rmg-verification-page textarea,.rmg-privacy-page input,.rmg-privacy-page textarea{-webkit-user-select:text!important;user-select:text!important;-webkit-touch-callout:default!important}@media print{.rmg-page,.rmg-verification-page,.rmg-privacy-page{display:none!important}}';
            document.head.appendChild(protectStyle);
        }
        if (!document.getElementById('rmg-verification-style-link')) {
            var verificationLink = document.createElement('link');
            verificationLink.id = 'rmg-verification-style-link';
            verificationLink.rel = 'stylesheet';
            verificationLink.href = 'addons/member_rank_guide/files/verification.css?v=4';
            document.head.appendChild(verificationLink);
        }
    }

    function menuEntry(compact, menuCfg, isVerification) {
        menuCfg = menuCfg || {};
        var label = compact ? (menuCfg.short_label || menuCfg.label || (isVerification ? 'التوثيق' : 'دليل الرتب')) : (menuCfg.label || (isVerification ? 'شارة التوثيق' : 'نظام رتب الأعضاء'));
        var icon = /^[a-z0-9-]{2,40}$/.test(menuCfg.icon || '') ? menuCfg.icon : (isVerification ? 'fa-certificate' : 'fa-medal');
        var color = /^#[0-9a-fA-F]{6}$/.test(menuCfg.icon_color || '') ? menuCfg.icon_color : (isVerification ? '#0284ff' : '#b45309');
        var size = Math.max(12, Math.min(32, parseInt(menuCfg.icon_size, 10) || 19));
        var bg = menuCfg.background === 'transparent' ? 'transparent' : (/^#[0-9a-fA-F]{6}$/.test(menuCfg.background || '') ? menuCfg.background : 'transparent');
        var entryClass = isVerification ? 'rmg-menu-entry rmg-vp-menu-entry' : 'rmg-menu-entry';
        var page = isVerification ? 'verification.php' : 'open.php';
        var html = compact
            ? '<div title="' + escapeAttr(label) + '" aria-label="' + escapeAttr(label) + '" class="bhover left_menu_item boom_request ' + entryClass + '" data-rmg-launch="1" data-boom="addons/member_rank_guide/system/' + page + '"><div class="left_menu_icon"><i class="fa ' + icon + ' leftmenui"></i></div></div>'
            : '<div title="' + escapeAttr(label) + '" class="fmenu_item bhover lmenu_item boom_request ' + entryClass + '" data-rmg-launch="1" data-boom="addons/member_rank_guide/system/' + page + '"><div class="fmenu_icon"><i class="fa ' + icon + ' menui"></i></div><div class="fmenu_text left_text">' + escapeHtml(label) + '</div></div>';
        var $entry = $(html);
        $entry.css({ '--rmg-menu-color': color, '--rmg-menu-icon-size': size + 'px', '--rmg-menu-gap': Math.max(0, Math.min(32, parseInt(menuCfg.gap, 10) || 8)) + 'px', '--rmg-menu-background': bg });
        $entry.attr('data-rmg-position', menuCfg.pin_top ? 'start' : (menuCfg.position || 'end'));
        if (!menuCfg.desktop) $entry.addClass('rmg-menu-hide-desktop');
        if (!menuCfg.mobile) $entry.addClass('rmg-menu-hide-mobile');
        return $entry;
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (s) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[s];
        });
    }
    function escapeAttr(value) { return escapeHtml(value); }

    function customMenuTargetToken(el) {
        var onclick = (el.getAttribute('onclick') || '').replace(/\s+/g,' ').trim();
        var title = (el.getAttribute('title') || '').replace(/\s+/g,' ').trim();
        var textNode = el.querySelector('.page_menu_text, .fmenu_text, .left_text, .left_menu_text');
        var text = (title || (textNode ? textNode.textContent : el.textContent) || '').replace(/\s+/g,' ').trim();
        var signature = onclick ? 'click|' + onclick : 'text|' + title + '|' + text;
        if (!signature.replace(/[|]/g,'')) return '';
        var hash = 2166136261;
        for (var i=0; i<signature.length; i++) { hash ^= signature.charCodeAt(i); hash = Math.imul(hash, 16777619); }
        return (hash >>> 0).toString(16).padStart(8,'0');
    }

    function findTarget($container, token) {
        var parts = String(token || '').split(':'), type = parts.shift(), value = parts.join(':');
        if (!value) return $();
        return $container.find('*').filter(function(){
            if (this.classList && (this.classList.contains('rmg-menu-entry') || this.classList.contains('rmg-vp-menu-entry') || this.classList.contains('rmg-privacy-menu-entry'))) return false;
            if (type === 'boom') return this.getAttribute('data-boom') === value;
            if (type === 'menu') return this.getAttribute('data-menu') === value;
            if (type === 'id') return this.id === value;
            if (type === 'custom') return customMenuTargetToken(this) === value;
            return false;
        }).first();
    }

    function placeEntry($container, $entry, menuCfg) {
        if (!$container || !$container.length) return;
        menuCfg = menuCfg || {};
        var position = menuCfg.pin_top ? 'start' : (menuCfg.position || 'end');
        var target = menuCfg.target || 'boom:panel/news';
        if (position === 'start') {
            var $lastPinned = $container.children('.rmg-privacy-menu-entry[data-rmg-position="start"], .rmg-menu-entry[data-rmg-position="start"], .rmg-vp-menu-entry[data-rmg-position="start"]').last();
            if ($lastPinned.length) $entry.insertAfter($lastPinned); else $container.prepend($entry);
        }
        else if (position === 'before' || position === 'after') {
            var $target = findTarget($container, target);
            if ($target.length) {
                if (position === 'before') $entry.insertBefore($target);
                else $entry.insertAfter($target);
            } else $container.append($entry);
        } else $container.append($entry);
    }

    function privacyMenuEntry(compact, menuCfg) {
        menuCfg = menuCfg || {};
        var label = compact ? (menuCfg.short_label || menuCfg.label || 'سياسة الخصوصية') : (menuCfg.label || 'سياسة الخصوصية');
        var icon = /^[a-z0-9-]{2,40}$/.test(menuCfg.icon || '') ? menuCfg.icon : 'fa-shield-halved';
        var color = /^#[0-9a-fA-F]{6}$/.test(menuCfg.icon_color || '') ? menuCfg.icon_color : '#6d28d9';
        var size = Math.max(12, Math.min(32, parseInt(menuCfg.icon_size, 10) || 19));
        var route = ['privacy','contact','child','delete'].indexOf(menuCfg.route) !== -1 ? menuCfg.route : 'privacy';
        var href = 'addons/member_rank_guide/system/privacy.php?view=' + encodeURIComponent(route);
        var cls = 'rmg-menu-entry rmg-privacy-menu-entry rmg-privacy-menu-' + route;
        var html = compact
            ? '<div title="' + escapeAttr(label) + '" aria-label="' + escapeAttr(label) + '" class="bhover left_menu_item boom_request ' + cls + '" data-rmg-launch="1" data-boom="' + href + '"><div class="left_menu_icon"><i class="fa ' + icon + ' leftmenui"></i></div></div>'
            : '<div title="' + escapeAttr(label) + '" class="fmenu_item bhover lmenu_item boom_request ' + cls + '" data-rmg-launch="1" data-boom="' + href + '"><div class="fmenu_icon"><i class="fa ' + icon + ' menui"></i></div><div class="fmenu_text left_text">' + escapeHtml(label) + '</div></div>';
        var $entry = $(html);
        $entry.css({ '--rmg-menu-color': color, '--rmg-menu-icon-size': size + 'px' });
        $entry.attr('data-rmg-position', menuCfg.pin_top ? 'start' : (menuCfg.position || 'end'));
        if (!menuCfg.desktop) $entry.addClass('rmg-menu-hide-desktop');
        if (!menuCfg.mobile) $entry.addClass('rmg-menu-hide-mobile');
        return $entry;
    }

    function addMenuEntry() {
        var $rail = $('#left_menu_content').filter(function () { return $(this).closest('#left_menu').length > 0; }).first();
        var $wide = $('#left_main_content').first();
        [$rail, $wide].forEach(function($container){
            if (!$container || !$container.length) return;
            if (cfg.enabled && (cfg.desktop || cfg.mobile) && !$container.find('.rmg-menu-entry:not(.rmg-vp-menu-entry):not(.rmg-privacy-menu-entry)').length) placeEntry($container, menuEntry($container.is($rail), cfg, false), cfg);
            if (verificationCfg.enabled && (verificationCfg.desktop || verificationCfg.mobile) && !$container.find('.rmg-vp-menu-entry').length) placeEntry($container, menuEntry($container.is($rail), verificationCfg, true), verificationCfg);
            privacyMenusCfg.slice().sort(function(a,b){ return (parseInt(a.order,10)||0)-(parseInt(b.order,10)||0); }).forEach(function(menuCfg){
                if (!menuCfg || !menuCfg.enabled || (!menuCfg.desktop && !menuCfg.mobile)) return;
                var cls = '.rmg-privacy-menu-' + menuCfg.route;
                if (!$container.find(cls).length) placeEntry($container, privacyMenuEntry($container.is($rail), menuCfg), menuCfg);
            });
        });
    }

    function enhancePinnedTopics(root) {
        if (!privacyTopicCfg.length) return;
        var $root = root ? $(root) : $('#show_chat');
        if (!$root.length) return;
        $root.find('.topic_log').each(function () {
            var topic = this;
            if (topic.getAttribute('data-rmg-topic-links') === '1') return;
            var host = topic.querySelector('.topic_text');
            if (!host) return;
            var links = document.createElement('div');
            links.className = 'rmg-topic-actions';
            privacyTopicCfg.forEach(function (item) {
                if (!item || ['privacy','child','delete'].indexOf(item.route) === -1) return;
                var link = document.createElement('button');
                link.type = 'button';
                link.className = 'rmg-topic-action boom_request rmg-topic-button';
                link.setAttribute('data-rmg-launch', '1');
                link.setAttribute('data-boom', 'addons/member_rank_guide/system/privacy.php?view=' + encodeURIComponent(item.route));
                link.style.setProperty('--rmg-topic-color', /^#[0-9a-fA-F]{6}$/.test(item.color || '') ? item.color : '#6d28d9');
                var icon = document.createElement('i');
                icon.className = 'fa ' + (/^fa-[a-z0-9-]{2,40}$/.test(item.icon || '') ? item.icon : 'fa-shield-halved');
                var label = document.createElement('span');
                label.textContent = String(item.label || (item.route === 'privacy' ? 'الخصوصية' : (item.route === 'child' ? 'حماية الأطفال' : 'حذف الحساب')));
                link.appendChild(icon); link.appendChild(label); links.appendChild(link);
            });
            if (links.childNodes.length) { host.appendChild(links); topic.setAttribute('data-rmg-topic-links', '1'); }
        });
    }

    function watchPinnedTopics() {
        var host = document.getElementById('show_chat');
        if (!host || !privacyTopicCfg.length || host.getAttribute('data-rmg-topic-observed') === '1') return;
        host.setAttribute('data-rmg-topic-observed', '1');
        enhancePinnedTopics(host);
        if (window.MutationObserver) {
            var observer = new MutationObserver(function (records) {
                records.forEach(function (record) {
                    Array.prototype.forEach.call(record.addedNodes || [], function (node) {
                        if (node.nodeType === 1) {
                            if (node.matches && node.matches('.topic_log')) enhancePinnedTopics(node.parentNode || host);
                            else if (node.querySelector && node.querySelector('.topic_log')) enhancePinnedTopics(node);
                        }
                    });
                });
            });
            observer.observe(host, {childList:true, subtree:true});
        }
    }

    function restoreChat() {
        var $host = $('#warp_show_chat');
        if (savedChatNodes !== null && $host.length) {
            $host.empty().append(savedChatNodes);
        }
        savedChatNodes = null;
        unbindGuideEvents();
        guideActive = false;
        document.documentElement.classList.remove('rmg-guide-open');
    }

    function navigationTarget(target) {
        if (!target || !target.closest) return false;
        if (target.closest('.rmg-page, .rmg-privacy-page')) return false;
        if (target.closest('.rmg-menu-entry, .rmg-vp-menu-entry, .rmg-privacy-menu-entry, .rmg-topic-button')) return false;
        return !!target.closest('.boom_request, .boom_load_request, .boom_form_request, .boom_change_request, .load_page, .page_menu_item, .page_drop_item, .lmenu_item, .left_menu_item, .show_menu, .getmenu');
    }

    // The native chat DOM is detached before CodyChat's delegated AJAX handler replaces the middle area.
    document.addEventListener('click', function (event) {
        if (!guideActive || !navigationTarget(event.target)) return;
        restoreChat();
    }, true);

    function initVerificationPage() {
        var $page = $('.rmg-verification-page').last();
        if (!$page.length) return;
        $page.off('.rmgVerification');
        $page.on('click.rmgVerification', '[data-vp-theme]', function () {
            var theme = $(this).attr('data-vp-theme') === 'gold' ? 'gold' : 'blue';
            var allowed = String($page.attr('data-allowed-themes') || 'blue,gold').split(',');
            if (allowed.indexOf(theme) === -1) return;
            $page.attr('data-theme', theme);
            $page.find('.rmg-vp-tab').removeClass('is-active').filter('[data-vp-theme="' + theme + '"]').addClass('is-active');
            $page.find('.rmg-vp-perks').prop('hidden', true).filter('[data-vp-perks="' + theme + '"]').prop('hidden', false);
            $page.find('[data-vp-mark]').css('display', 'none').filter('[data-vp-mark="' + theme + '"]').css('display', '');
            var customBadge = $page.find('[data-vp-badge-image="' + theme + '"]');
            $page.find('[data-vp-badge-image]').prop('hidden', true);
            customBadge.prop('hidden', false);
            $page.find('[data-vp-badge-fallback]').toggle(!customBadge.length);
            ['tag','subtitle','description'].forEach(function(key){
                var node = $page.find('[data-vp-text="' + key + '"]');
                var value = node.attr('data-' + theme + '-' + key);
                if (value !== undefined) node.text(value);
            });
        });
        var initialTheme = $page.attr('data-theme') || 'blue';
        var initialBadge = $page.find('[data-vp-badge-image="' + initialTheme + '"]');
        $page.find('[data-vp-badge-image]').prop('hidden', true);
        initialBadge.prop('hidden', false);
        $page.find('[data-vp-badge-fallback]').toggle(!initialBadge.length);
        $page.on('click.rmgVerification', '.rmg-vp-close', function(event){ event.preventDefault(); restoreChat(); });
    }

    function initPrivacyPage() {
        var $page = $('.rmg-privacy-page').last();
        if (!$page.length) return;
        $page.off('.rmgPrivacy');
        $page.on('click.rmgPrivacy', '.rmg-p-close', function(event){ event.preventDefault(); restoreChat(); });
        $page.on('click.rmgPrivacy', '.rmg-p-scroll-steps', function(event){
            event.preventDefault();
            var target = $page.find('#rmg-p-delete-steps').get(0);
            if (target) target.scrollIntoView({behavior: window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block:'start'});
        });
        function closeDeleteModal(){
            var $modal=$page.find('[data-rmg-delete-modal]');
            $modal.removeClass('is-open').attr('aria-hidden','true');
            $page.find('[data-rmg-delete-form] [name="password"]').val('');
            $page.find('[data-rmg-delete-feedback]').removeClass('is-success').text('');
        }
        $page.on('click.rmgPrivacy', '[data-rmg-delete-open]', function(event){
            event.preventDefault();
            var $modal=$page.find('[data-rmg-delete-modal]');
            var state=String($(this).attr('data-rmg-delete-state')||'active');
            $modal.addClass('is-open').attr('aria-hidden','false');
            $modal.find('[data-rmg-delete-title]').text($modal.find('[data-rmg-delete-title]').attr(state==='pending'?'data-pending-title':'data-active-title')||'');
            $modal.find('[data-rmg-delete-sub]').text($modal.find('[data-rmg-delete-sub]').attr(state==='pending'?'data-pending-sub':'data-active-sub')||'');
            $modal.find('[data-rmg-delete-desc]').text($modal.find('[data-rmg-delete-desc]').attr(state==='pending'?'data-pending-desc':'data-active-desc')||'');
            $modal.find('[data-rmg-delete-confirm]').toggleClass('is-undo',state==='pending').text($modal.find('[data-rmg-delete-confirm]').attr(state==='pending'?'data-pending-label':'data-active-label')||'تأكيد');
            window.setTimeout(function(){ $modal.find('[name="password"]').trigger('focus'); },30);
        });
        $page.on('click.rmgPrivacy', '[data-rmg-delete-cancel]', function(event){event.preventDefault();closeDeleteModal();});
        $page.on('click.rmgPrivacy', '[data-rmg-delete-modal]', function(event){if(event.target===this)closeDeleteModal();});
        $page.on('keydown.rmgPrivacy', function(event){if(event.key==='Escape' && $page.find('[data-rmg-delete-modal].is-open').length)closeDeleteModal();});
        $page.on('submit.rmgPrivacy', '[data-rmg-delete-form]', function(event){
            event.preventDefault();
            var $form=$(this),$feedback=$form.find('[data-rmg-delete-feedback]'),$confirm=$form.find('[data-rmg-delete-confirm]');
            var $open=$page.find('[data-rmg-delete-open]'),state=String($open.attr('data-rmg-delete-state')||'active');
            var password=String($form.find('[name="password"]').val()||'');
            if(!password){$feedback.removeClass('is-success').text($page.attr('data-rmg-password-required')||'أدخل كلمة المرور.');return;}
            var isUndo=state==='pending',payload={password:password};
            payload[isUndo?'acu_undel_self':'acu_del_self']=1;
            if(typeof window.utk!=='undefined')payload.token=window.utk;
            $confirm.prop('disabled',true);$form.find('[data-rmg-delete-cancel]').prop('disabled',true);$feedback.removeClass('is-success').text(isUndo?'جارٍ إلغاء طلب الحذف...':'جارٍ إرسال طلب الحذف...');
            $.ajax({url:'system/action/action_secure.php',method:'POST',data:payload,dataType:'json',cache:false}).done(function(response){
                var items=Array.isArray(response)?response:[response],result=null;
                for(var i=0;i<items.length;i++){if(items[i]&&items[i].etype){result=items[i];break;}}
                if(!result||result.etype!=='success'){
                    var errorText=(result&&result.econtent)||($page.attr('data-delete-error')||'تعذر تنفيذ العملية. تحقق من كلمة المرور.');
                    $feedback.removeClass('is-success').text(errorText);return;
                }
                var nextState=isUndo?'active':'pending';
                $open.attr('data-rmg-delete-state',nextState).find('[data-rmg-delete-button-label]').text($open.attr(nextState==='pending'?'data-pending-label':'data-active-label')||'');
                $open.find('i').attr('class','fa '+(nextState==='pending'?'fa-rotate-left':'fa-trash-can'));
                var $status=$page.find('[data-rmg-delete-status]');
                $status.toggleClass('is-pending',nextState==='pending').find('span').text($status.attr(nextState==='pending'?'data-pending-text':'data-active-text')||'');
                $status.find('i').attr('class','fa '+(nextState==='pending'?'fa-clock':'fa-shield-check'));
                closeDeleteModal();
                $page.find('[data-rmg-delete-feedback]').addClass('is-success').text(isUndo?'تم التراجع عن طلب الحذف بنجاح.':'تم تسجيل طلب حذف الحساب بنجاح.');
                // State is persisted by CodyChat; the next page load re-reads its native flags.
            }).fail(function(xhr){
                var message=$page.attr('data-delete-error')||'تعذر الاتصال بنظام الحساب. حاول مرة أخرى.';
                try{var r=JSON.parse(xhr.responseText||'{}');if(r&&r.econtent)message=r.econtent;else if(Array.isArray(r)&&r[0]&&r[0].econtent)message=r[0].econtent;}catch(e){}
                $feedback.removeClass('is-success').text(message);
            }).always(function(){$confirm.prop('disabled',false);$form.find('[data-rmg-delete-cancel]').prop('disabled',false);});
        });
        $page.on('submit.rmgPrivacy', '[data-rmg-contact-form]', function(event){
            event.preventDefault();
            var $form = $(this), $status = $form.find('.rmg-p-contact-status'), $button = $form.find('button[type="submit"]');
            var message = String($form.find('[name="message"]').val() || '').trim();
            if (!message) { $status.text($page.attr('data-error-empty') || 'اكتب رسالتك أولاً.').addClass('is-error'); return; }
            $button.prop('disabled', true); $status.removeClass('is-error is-success').text('جارٍ إرسال الرسالة...');
            var payload = {rmg_action:'submit_privacy_contact', message:message, lang:$page.attr('data-rmg-privacy-lang') || 'ar', contact_nonce:$form.find('[name="contact_nonce"]').val() || ''};
            if (typeof window.utk !== 'undefined') payload.token = window.utk;
            $.ajax({url:'addons/member_rank_guide/system/action.php', method:'POST', data:payload, dataType:'json'})
                .done(function(response){
                    if (response && response.ok) { $form.find('[name="message"]').val(''); if (response.nonce) $form.find('[name="contact_nonce"]').val(response.nonce); $status.text(response.message || 'تم تسليم الرسالة.').addClass('is-success'); }
                    else { $status.text((response && response.message) || 'تعذر إرسال الرسالة.').addClass('is-error'); }
                }).fail(function(){ $status.text('تعذر الاتصال بخدمة الرسائل. حاول لاحقاً.').addClass('is-error'); })
                .always(function(){ $button.prop('disabled', false); });
        });
    }

    window.rmgPageOpened = function () {
        guideActive = true;
        bindGuideEvents();
        document.documentElement.classList.add('rmg-guide-open');
        var $host = $('#warp_show_chat');
        if ($host.length) $host.scrollTop(0);
        enhancePage();
        initVerificationPage();
    };
    window.rmgPrivacyPageOpened = function () {
        guideActive = true;
        bindGuideEvents();
        document.documentElement.classList.add('rmg-guide-open');
        var $host = $('#warp_show_chat');
        if ($host.length) $host.scrollTop(0);
        initPrivacyPage();
    };

    function enhancePage() {
        var $page = $('.rmg-page').last();
        if (!$page.length) return;
        $page.find('.rmg-rank-header').attr('aria-label', function () {
            return $(this).find('.rmg-rank-name').text();
        });
        syncToggleAll($page);
    }

    function cancelToggleAll($page) {
        toggleAllGeneration++;
        if ($page && $page.length) $page.removeData('rmgToggleAllTarget');
    }

    function setRankOpen($card, open) {
        $card.toggleClass('is-open', !!open);
        $card.find('.rmg-rank-header').first().attr('aria-expanded', open ? 'true' : 'false');
    }

    function syncToggleAll($page) {
        var $visible = $page.find('.rmg-rank-card:visible').filter(function(){ return $(this).find('.rmg-collapse').length > 0; });
        var allOpen = $visible.length > 0 && $visible.toArray().every(function (el) { return $(el).hasClass('is-open'); });
        var $button = $page.find('.rmg-toggle-all');
        $button.find('span').text(allOpen ? ($button.attr('data-close-label') || 'طي الكل') : ($button.attr('data-open-label') || 'فتح الكل'));
        $button.attr('aria-expanded', allOpen ? 'true' : 'false');
        $button.find('svg').css('transform', allOpen ? 'rotate(180deg)' : 'rotate(0deg)');
    }

    function bindGuideEvents() {
        $(document).off('.rmgGuide');
        $(document).off('.rmgProtection');
        var protectedRoots = '.rmg-page, .rmg-verification-page, .rmg-privacy-page';
        $(document).on('contextmenu.rmgProtection copy.rmgProtection cut.rmgProtection dragstart.rmgProtection auxclick.rmgProtection', protectedRoots + ', ' + protectedRoots + ' img, ' + protectedRoots + ' svg', function (event) {
            if (event.type === 'auxclick' && event.button === 0) return;
            event.preventDefault(); event.stopPropagation(); return false;
        });
        $(document).on('selectstart.rmgProtection', protectedRoots + ' *, ' + protectedRoots, function (event) {
            if ($(event.target).closest('input,textarea,[contenteditable="true"]').length) return;
            event.preventDefault(); return false;
        });
        $(document).on('click.rmgGuide', '.rmg-page-close, .rmg-p-close', function (event) { event.preventDefault(); restoreChat(); });
        $(document).on('keydown.rmgProtection', function(event){
            if (!guideActive || !document.querySelector('.rmg-verification-page, .rmg-page, .rmg-privacy-page')) return;
            var key = String(event.key || '').toLowerCase();
            var editable = $(event.target).closest('input,textarea,select,[contenteditable="true"]').length > 0;
            var devtools = key === 'f12' || ((event.ctrlKey || event.metaKey) && event.shiftKey && ['i','j','c','k'].indexOf(key)!==-1);
            var browserAction = (event.ctrlKey || event.metaKey) && ['s','u','o','p'].indexOf(key)!==-1;
            var clipboard = !editable && (event.ctrlKey || event.metaKey) && ['a','c','x'].indexOf(key)!==-1;
            if (devtools || browserAction || clipboard) { event.preventDefault(); event.stopImmediatePropagation(); return false; }
        });
        $(document).on('click.rmgGuide', 'button.rmg-rank-header', function () {
            var $page = $(this).closest('.rmg-page');
            cancelToggleAll($page);
            var $card = $(this).closest('.rmg-rank-card');
            setRankOpen($card, !$card.hasClass('is-open'));
            syncToggleAll($(this).closest('.rmg-page'));
        });
        $(document).on('click.rmgGuide', '.rmg-filter-btn', function () {
            var $page = $(this).closest('.rmg-page');
            cancelToggleAll($page);
            var filter = String($(this).attr('data-rmg-filter') || 'all');
            $page.find('.rmg-filter-btn').removeClass('is-active').attr('aria-selected', 'false');
            $(this).addClass('is-active').attr('aria-selected', 'true');
            var shown = 0;
            $page.find('.rmg-rank-card').each(function () {
                var match = filter === 'all' || String($(this).attr('data-rmg-category') || '') === filter;
                $(this).toggle(match);
                if (match) shown++;
            });
            $page.find('.rmg-empty-state').toggle(shown === 0);
            syncToggleAll($page);
        });
        $(document).on('click.rmgGuide', '.rmg-toggle-all', function () {
            var $page = $(this).closest('.rmg-page');
            var $cards = $page.find('.rmg-rank-card:visible').filter(function(){ return $(this).find('.rmg-collapse').length > 0; });
            var pendingTarget = $page.data('rmgToggleAllTarget');
            var allOpen = typeof pendingTarget === 'boolean' ? pendingTarget : ($cards.length > 0 && $cards.toArray().every(function (el) { return $(el).hasClass('is-open'); }));
            toggleAllGeneration++;
            var generation = toggleAllGeneration, nodes = $cards.toArray(), index = 0, nextOpen = !allOpen;
            $page.data('rmgToggleAllTarget', nextOpen);
            var $toggle = $page.find('.rmg-toggle-all');
            $toggle.find('span').text(nextOpen ? ($toggle.attr('data-close-label') || 'طي الكل') : ($toggle.attr('data-open-label') || 'فتح الكل'));
            $toggle.attr('aria-expanded', nextOpen ? 'true' : 'false');
            function applyBatch() {
                if (generation !== toggleAllGeneration) return;
                var end = Math.min(index + 4, nodes.length);
                for (; index < end; index++) setRankOpen($(nodes[index]), nextOpen);
                if (index < nodes.length) window.requestAnimationFrame(applyBatch);
                else { $page.removeData('rmgToggleAllTarget'); syncToggleAll($page); }
            }
            window.requestAnimationFrame(applyBatch);
        });
    }

    function unbindGuideEvents() { $(document).off('.rmgGuide').off('.rmgProtection'); toggleAllGeneration++; }

    $(document).ajaxError(function (_event, xhr, settings) {
        if (settings && settings.url && (settings.url.indexOf('member_rank_guide/system/open.php') !== -1 || settings.url.indexOf('member_rank_guide/system/verification.php') !== -1 || settings.url.indexOf('member_rank_guide/system/privacy.php') !== -1)) restoreChat();
    });

    // Save the current message view only when an add-on entry is selected.
    document.addEventListener('click', function (event) {
        var trigger = event.target && event.target.closest ? event.target.closest('.rmg-menu-entry, .rmg-vp-menu-entry, .rmg-privacy-menu-entry, .rmg-topic-button') : null;
        if (!trigger) return;
        addStylesheet();
        if (guideActive) return;
        var $host = $('#warp_show_chat');
        if (!$host.length) return;
        guideActive = true;
        document.documentElement.classList.add('rmg-guide-open');
        var loadingLabel = trigger.classList.contains('rmg-vp-menu-entry') ? 'جارٍ فتح شارة التوثيق...' : (trigger.classList.contains('rmg-privacy-menu-entry') || trigger.classList.contains('rmg-topic-button') ? 'جارٍ فتح الصفحة...' : 'جارٍ فتح دليل الرتب...');
        // Topic buttons live inside #show_chat. Defer detaching that subtree until
        // the same click has bubbled to CodyChat's delegated .boom_request handler.
        // Otherwise jQuery cannot discover the detached button and the request is lost.
        if (trigger.classList.contains('rmg-topic-button')) {
            window.setTimeout(function () {
                if (!guideActive || savedChatNodes !== null) return;
                var $currentHost = $('#warp_show_chat');
                if (!$currentHost.length) return;
                savedChatNodes = $currentHost.contents().detach();
                $currentHost.html('<div class="rmg-loading"><i class="fa fa-spinner fa-spin"></i> ' + loadingLabel + '</div>');
            }, 0);
        } else {
            savedChatNodes = $host.contents().detach();
            $host.html('<div class="rmg-loading"><i class="fa fa-spinner fa-spin"></i> ' + loadingLabel + '</div>');
        }
    }, true);

    $(function () {
        addStylesheet();
        addMenuEntry();
        watchPinnedTopics();
    });
})(window, document, window.jQuery);
