(function ($, window, document) {
    'use strict';

    var cfg = window.CodyPrivateStatusConfig || {};
    var style = cfg.style || {};
    var endpoint = 'addons/private_status/system/activity.php';
    var lastTarget = 0;
    var lastPulse = 0;
    var pendingRequest = false;
    var typingActive = false;
    var typingTarget = 0;
    var lastTypingInput = 0;
    var lastTypingSend = 0;
    var presenceText = '';
    var editingId = 0;
    var originalPlaceholder = '';
    var swipeStart = null;
    var pendingJump = null;
    var historyHookInstalled = false;
    var typingItem = null;
    var observer = null;
    var psLang = cfg.language === 'en';

    function t(ar, en) { return psLang ? en : ar; }
    function currentTarget() { return (typeof currentPrivate !== 'undefined' ? Number(currentPrivate) : 0) || 0; }
    function pageVisible() { return document.visibilityState === 'visible'; }
    function privateOpen() {
        return currentTarget() > 0 && $('#private_center').length &&
            !$('#private_center').hasClass('privhide') && $('#private_center').is(':visible');
    }
    function post(data, success, complete) {
        $.ajax({
            url: endpoint, type: 'POST', dataType: 'json', cache: false, timeout: 9000,
            data: $.extend({token: (typeof utk !== 'undefined' ? utk : '')}, data),
            success: function (response) { if (typeof success === 'function') success(response || {}); },
            complete: function () { if (typeof complete === 'function') complete(); }
        });
    }
    function safeText(value) { return $('<div>').text(String(value == null ? '' : value)).html(); }
    function numericStyle(key, fallback, min, max) {
        var n = Number(style[key]);
        if (isNaN(n)) n = fallback;
        return Math.max(min, Math.min(max, n));
    }
    function validColor(value, fallback) {
        return /^#[0-9a-fA-F]{6}$/.test(String(value || '')) ? value : fallback;
    }

    function applyUiStyle() {
        var opacity = numericStyle('typing_opacity', 16, 5, 100) / 100;
        var bg = validColor(style.typing_bg, '#694A99');
        var rgb = parseInt(bg.slice(1), 16);
        var rgba = 'rgba(' + ((rgb >> 16) & 255) + ',' + ((rgb >> 8) & 255) + ',' + (rgb & 255) + ',' + opacity + ')';
        var side = style.typing_side === 'left' ? 'left' : 'right';
        if (style.typing_side === 'auto') {
            var peerBubble = $('#show_private .inpriv .target_private').last()[0];
            var listBox = document.getElementById('show_private');
            if (peerBubble && listBox) {
                var br = peerBubble.getBoundingClientRect(), lr = listBox.getBoundingClientRect();
                side = ((br.left + br.right) / 2) < ((lr.left + lr.right) / 2) ? 'left' : 'right';
            }
        }
        $('#ps-typing-item').css('text-align', side);
        $('#ps-typing-item .ps-typing-pill').css({
            backgroundColor: rgba,
            color: validColor(style.typing_text, '#A983E6'),
            borderColor: validColor(style.typing_border, '#9B79D0'),
            fontSize: numericStyle('typing_font_size', 12, 8, 22) + 'px',
            borderRadius: numericStyle('typing_radius', 18, 0, 40) + 'px',
            padding: numericStyle('typing_padding_y', 5, 0, 18) + 'px ' + numericStyle('typing_padding_x', 12, 0, 28) + 'px',
            borderWidth: numericStyle('typing_border_width', 1, 0, 5) + 'px',
            maxWidth: numericStyle('typing_max_width', 280, 100, 420) + 'px'
        });
        $('#private_name .ps-presence-line').css({
            textAlign: ['left', 'center', 'right'].indexOf(style.presence_align) >= 0 ? style.presence_align : 'right',
            fontSize: numericStyle('presence_font_size', 11, 8, 18) + 'px',
            marginTop: numericStyle('presence_margin_top', 1, 0, 10) + 'px'
        });
        $('#private_name .ps-presence-line.ps-online').css('color', validColor(style.presence_online_color, '#26C987'));
        $('#private_name .ps-presence-line.ps-last-seen').css('color', validColor(style.presence_last_color, '#9A9AA0'));
        $('#show_private .outpriv .prdate').css('text-align', style.receipt_align || 'right');
        $('.ps-private-receipt').css({
            fontSize: numericStyle('receipt_font_size', 10, 8, 16) + 'px',
            transform: 'translate(' + numericStyle('receipt_offset_x', 0, -30, 30) + 'px,' + numericStyle('receipt_offset_y', 0, -20, 20) + 'px)'
        });
        $('.ps-private-receipt.ps-delivered').css('color', validColor(style.receipt_delivered_color, '#A0A0AA'));
        $('.ps-private-receipt.ps-read').css('color', validColor(style.receipt_read_color, '#2799EC'));
        var outColor=validColor(style.bubble_out_color,'#E7DDF5'), inColor=validColor(style.bubble_in_color,'#F0F1F4');
        $('#show_private').toggleClass('ps-bubble-colors-on',Number(style.bubble_colors_enabled)===1)
            .toggleClass('ps-quote-bubble-on',Number(style.bubble_colors_enabled)===1 && Number(style.quote_bubble_enabled)===1);
        var $list=$('#show_private');
        if($list.length){
            $list[0].style.setProperty('--ps-edited-label-color',validColor(style.edited_text_color,'#A0A0AA'));
            $list[0].style.setProperty('--ps-out-bubble-color',outColor);
            $list[0].style.setProperty('--ps-in-bubble-color',inColor);
            $list[0].style.setProperty('--ps-out-quote-color',hexRgba(outColor,.24));
            $list[0].style.setProperty('--ps-in-quote-color',hexRgba(inColor,.32));
        }
    }
    function hexRgba(hex,alpha){ var n=parseInt(String(hex).slice(1),16); return 'rgba('+((n>>16)&255)+','+((n>>8)&255)+','+(n&255)+','+alpha+')'; }

    function ensurePresenceSlot() {
        var $name = $('#private_name');
        if (!$name.length) return;
        if (!$name.find('.ps-presence-line').length) {
            $name.append('<span class="ps-presence-line" aria-live="polite"></span>');
        }
    }
    function showPresence(presence) {
        ensurePresenceSlot();
        var $line = $('#private_name .ps-presence-line');
        if (!$line.length) return;
        if (!presence || !Number(presence.visible) || !presence.text) {
            $line.text('').hide().removeClass('ps-online ps-last-seen');
            $('#private_top').removeClass('ps-has-presence');
            presenceText = '';
            return;
        }
        if (presenceText !== presence.text) {
            $line.text(presence.text);
            presenceText = presence.text;
        }
        $line.removeClass('ps-online ps-last-seen')
            .addClass(presence.state === 'online' ? 'ps-online' : 'ps-last-seen').show();
        $('#private_top').addClass('ps-has-presence');
        applyUiStyle();
    }

    function ensureTypingItem() {
        $('#ptyping').hide().attr('aria-hidden', 'true');
        if (!$('#show_private').length) return;
        if (!$('#ps-typing-item').length) {
            $('#show_private').append(
                '<li id="ps-typing-item" aria-live="polite" style="display:none">' +
                    '<span class="ps-typing-pill"><span>' + t('يكتب…', 'Typing…') + '</span>' +
                    '<span class="ps-typing-dots"><i></i><i></i><i></i></span></span>' +
                '</li>'
            );
        }
        typingItem = document.getElementById('ps-typing-item');
        applyUiStyle();
    }
    function showTyping(active) {
        ensureTypingItem();
        if (!typingItem) return;
        var shouldShow = !!active && !!Number(cfg.typing) && privateOpen();
        if (shouldShow) {
            var $list = $('#show_private');
            var $item = $('#ps-typing-item');
            if ($item.parent().length && $item.index() !== $list.children().length - 1) $item.appendTo($list);
            $item.show();
            applyUiStyle();
        } else {
            $('#ps-typing-item').hide();
        }
    }

    function collectIds(selector) {
        var ids = [];
        $(selector).each(function () {
            var id = Number($(this).attr('data-id')) || 0;
            if (id > 0) ids.push(id);
        });
        return ids.slice(-100);
    }
    function collectVisibleIds(selector) {
        var ids = [], area = document.getElementById('show_private');
        if (!area) return ids;
        var bounds = area.getBoundingClientRect();
        $(selector).each(function () {
            var id = Number($(this).attr('data-id')) || 0;
            var rect = this.getBoundingClientRect();
            if (id > 0 && rect.bottom > bounds.top && rect.top < bounds.bottom && rect.height > 0) ids.push(id);
        });
        return ids.slice(-100);
    }
    function statusMarkup(state) {
        var read = Number(state.view) === 1;
        var delivered = Number(state.status) === 1;
        var classes = 'ps-private-receipt';
        if (read) classes += ' ps-read';
        else if (delivered) classes += ' ps-delivered';
        var icon = delivered || read ? 'fa-check-double' : 'fa-check';
        var label = read && Number(cfg.readLabel) ? '<span class="ps-read-label">' + t('مقروءة', 'Read') + '</span>' : '';
        var title = read ? t('مقروءة', 'Read') : (delivered ? t('متصل — تم التسليم', 'Delivered') : t('تم الإرسال', 'Sent'));
        return '<span class="' + classes + '" title="' + safeText(title) + '" aria-label="' + safeText(title) + '">' +
            '<i class="fa ' + icon + ' ps-tick" aria-hidden="true"></i>' + label + '</span>';
    }
    function decorateDates(items, editedIds) {
        var states = {};
        (items || []).forEach(function (item) { states[String(item.id)] = item; });
        var edited = {};
        (editedIds || []).forEach(function (id) { edited[String(id)] = true; });
        $('#show_private .outpriv.privlog').each(function () {
            var $row = $(this), id = String($row.attr('data-id') || ''), $date = $row.find('.prdate').first();
            if (!id || !$date.length) return;
            var base = $date.attr('data-ps-date');
            if (typeof base === 'undefined') { base = $date.text().trim(); $date.attr('data-ps-date', base); }
            var $oldReceipt = $date.find('.ps-private-receipt').first();
            var oldRead = $oldReceipt.hasClass('ps-read');
            var oldDelivered = $oldReceipt.hasClass('ps-delivered') || oldRead;
            var state = Object.prototype.hasOwnProperty.call(states,id) ? states[id] : {status:oldDelivered?1:0,view:oldRead?1:0};
            var wasEdited = !!edited[id] || $date.find('.ps-edited-label').length>0;
            $date.empty();
            if (Number(cfg.receipts)) $date.append(statusMarkup(state));
            if (wasEdited) $date.append('<span class="ps-edited-label">' + t('تم التعديل', 'Edited') + '</span>');
            $date.append('<span class="ps-private-timestamp">' + safeText(base) + '</span>');
        });
        applyUiStyle();
    }

    function reactionPickerMarkup(id) {
        var opts = Array.isArray(cfg.reactionOptions) ? cfg.reactionOptions : [];
        var items = opts.map(function (option) {
            var visual = option.src ? '<img src="' + safeText(option.src) + '" alt="' + safeText(option.label) + '" loading="lazy">' : '';
            return '<button type="button" class="ps-reaction-choice" data-id="' + id + '" data-key="' + safeText(option.key) + '" title="' + safeText(option.label) + '">' + visual + '</button>';
        }).join('');
        return '<div class="ps-reaction-picker" hidden>' + (items || '<span class="ps-reaction-empty">' + t('لا توجد تفاعلات متاحة', 'No reactions available') + '</span>') + '</div>';
    }
    function actionMarkup(id, outgoing) {
        var actions=[];
        if(Number(cfg.canCopy)) actions.push(['copy','fa-copy',t('نسخ','Copy')]);
        if(outgoing && Number(cfg.canEdit)) actions.push(['edit','fa-pen',t('تعديل','Edit')]);
        if(outgoing && Number(cfg.canDelete)) {
            actions.push(['delete','fa-trash',t('حذف','Delete')]);
        }
        if(!outgoing && Number(cfg.canReport)) actions.push(['report','fa-flag',t('إبلاغ','Report')]);
        if(!outgoing && Number(cfg.canReply)) actions.push(['reply','fa-reply',t('رد','Reply')]);
        var menu=actions.map(function(a){
            if(a[0]==='delete') return '<div role="button" tabindex="0" class="ps-native-delete boom_request" data-boom="action/action_chat" name="acu_del_plog" data-id="'+id+'" data-target="'+currentTarget()+'"><i class="fa '+a[1]+'"></i><span>'+a[2]+'</span></div>';
            return '<button type="button" class="ps-message-action" data-action="'+a[0]+'" data-id="'+id+'"><i class="fa '+a[1]+'"></i><span>'+a[2]+'</span></button>';
        }).join('');
        if(!menu) menu='<span class="ps-message-empty">'+t('لا توجد خيارات متاحة','No options available')+'</span>';
        var replyDisabled=Number(cfg.canReply)?'':' disabled aria-disabled="true"';
        var reactDisabled=(Number(cfg.canReact)&&Array.isArray(cfg.reactionOptions)&&cfg.reactionOptions.length)?'':' disabled aria-disabled="true"';
        var replySvg='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6 4 11l5 5M4 11h10a6 6 0 0 1 6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        var reactionSvg='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M8.5 14c.9 1.3 2.1 2 3.5 2s2.6-.7 3.5-2M9 9.5h.1m5.8 0h.1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
        var moreSvg='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.7" fill="currentColor"/><circle cx="12" cy="12" r="1.7" fill="currentColor"/><circle cx="19" cy="12" r="1.7" fill="currentColor"/></svg>';
        return '<div class="ps-actions-wrap '+(outgoing?'ps-outgoing':'ps-incoming')+'" data-message-id="'+id+'">'+
            '<button type="button" class="ps-reply-trigger" data-id="'+id+'" aria-label="'+t('رد على الرسالة','Reply to message')+'" title="'+t('رد','Reply')+'"'+replyDisabled+'>'+replySvg+'</button>'+
            '<button type="button" class="ps-reaction-trigger" data-id="'+id+'" aria-label="'+t('التفاعل مع الرسالة','React to message')+'" title="'+t('تفاعل','React')+'"'+reactDisabled+'>'+reactionSvg+'</button>'+
            '<button type="button" class="ps-actions-trigger" data-id="'+id+'" aria-label="'+t('خيارات الرسالة','Message options')+'" aria-expanded="false" title="'+t('المزيد','More')+'">'+moreSvg+'</button>'+
            '<div id="ps-menu-'+id+'" class="ps-message-menu" data-owner="'+id+'" hidden>'+menu+'</div>'+
            '<div id="ps-picker-'+id+'" class="ps-reaction-picker" data-owner="'+id+'" hidden></div></div>';
    }
    function decorateMessages() {
        $('#show_private .privlog').each(function(){
            var $row=$(this),id=Number($row.attr('data-id'))||0;
            if(!id) return;
            var outgoing=$row.hasClass('outpriv');
            var $bubble=$row.find('.prbox').first();
            if(!$bubble.length) return;
            if(!$bubble.find('.ps-actions-wrap').length){
                // The original .privopt flex spacer and .privcont alignment are untouched.
                $bubble.append(actionMarkup(id,outgoing));
            }
            if(!$bubble.find('.ps-reaction-summary').length){
                $bubble.append('<div class="ps-reaction-summary" aria-live="polite" hidden></div>');
            }
        });
    }

    function updateReactionSummary($row, reactions) {
        var $summary = $row.find('.ps-reaction-summary').first();
        if (!$summary.length) {
            var $bubble = $row.find('.prbox').first();
            if (!$bubble.length) return;
            $summary = $('<div class="ps-reaction-summary" aria-live="polite" hidden></div>').appendTo($bubble);
        }
        var list = Array.isArray(reactions) ? reactions : [];
        if (!list.length) { $summary.empty().prop('hidden', true); return; }
        var html = list.map(function (reaction) {
            var visual = reaction.src ? '<img src="' + safeText(reaction.src) + '" alt="' + safeText(reaction.label) + '" loading="lazy">' : '';
            return '<button type="button" class="ps-reaction-pill ' + (Number(reaction.mine) ? 'is-mine' : '') + '" data-id="' + Number($row.attr('data-id')) + '" data-key="' + safeText(reaction.key) + '" aria-pressed="' + (Number(reaction.mine) ? 'true' : 'false') + '" title="' + safeText(reaction.label) + '">' + visual + '<b>' + Number(reaction.count || 0) + '</b></button>';
        }).join('');
        $summary.html(html).prop('hidden', false);
    }
    function decorateReactionSummaries(data) {
        if (!data || typeof data !== 'object') return;
        $('#show_private .privlog').each(function () {
            var $row = $(this), id = String($row.attr('data-id') || '');
            if (id && Object.prototype.hasOwnProperty.call(data, id)) updateReactionSummary($row, data[id]);
        });
    }
    function submitReaction(id, key) {
        if (!Number(cfg.canReact) || !id || !key) return;
        post({ps_action: 'react', target: currentTarget(), message_id: id, reaction_key: key}, function (response) {
            if (!response || Number(response.ok) !== 1) {
                if (typeof callError === 'function') callError(t('تعذر حفظ التفاعل', 'Could not save reaction'));
                return;
            }
            updateReactionSummary($('#priv' + id), response.reactions || []);
        });
    }

    function pulse() {
        if (pendingRequest || typeof currentPrivate === 'undefined') return;
        var target = currentTarget();
        var open = privateOpen() && pageVisible() ? 1 : 0;
        var readIds = (open && target > 0) ? collectVisibleIds('#show_private .inpriv.privlog') : [];
        var sentIds = target > 0 ? collectIds('#show_private .outpriv.privlog') : [];
        var messageIds = target > 0 ? collectIds('#show_private .privlog') : [];
        pendingRequest = true;
        post({ps_action: 'pulse', target: target, read_open: open, read_ids: readIds.join(','), sent_ids: sentIds.join(','), message_ids: messageIds.join(',')}, function (response) {
            if (!response || Number(response.ok) !== 1) return;
            if (target > 0 && target === currentTarget()) {
                showPresence(response.presence || {});
                showTyping(Number(response.typing) === 1);
                decorateMessages(response.edited || []);
                decorateDates(response.messages || [], response.edited || []);
                decorateReactionSummaries(response.reactions || {});
            } else {
                showPresence({visible: 0});
                showTyping(false);
            }
        }, function () { pendingRequest = false; });
    }

    function sendTyping(forceStop) {
        if (!Number(cfg.typing)) return;
        if (forceStop) {
            if (typingActive && typingTarget > 0) post({ps_action: 'typing_stop', target: typingTarget});
            typingActive = false;
            typingTarget = 0;
            return;
        }
        var target = currentTarget();
        if (target < 1 || !privateOpen() || !pageVisible()) return;
        if (typingActive && typingTarget !== target) {
            post({ps_action: 'typing_stop', target: typingTarget});
            typingActive = false;
        }
        if (!typingActive || Date.now() - lastTypingSend > 4000) {
            post({ps_action: 'typing', target: target});
            typingActive = true;
            typingTarget = target;
            lastTypingSend = Date.now();
        }
    }

    function clipboardCopy(text) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function () {
                if (typeof callSuccess === 'function') callSuccess(t('تم نسخ الرسالة', 'Message copied'));
            }).catch(function () { fallbackCopy(text); });
        } else fallbackCopy(text);
    }
    function fallbackCopy(text) {
        var area = document.createElement('textarea');
        area.value = text; area.setAttribute('readonly', 'readonly');
        area.style.position = 'fixed'; area.style.opacity = '0';
        document.body.appendChild(area); area.select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        document.body.removeChild(area);
        if (typeof callSuccess === 'function' && ok) callSuccess(t('تم نسخ الرسالة', 'Message copied'));
        else if (typeof callError === 'function') callError(t('تعذر نسخ الرسالة', 'Copy failed'));
    }
    function replyTo(id) {
        if (!Number(cfg.canReply) || typeof initPrivateQuote !== 'function') return;
        ensureQuotePlacement(); closeAllPopups(); initPrivateQuote(id); ensureQuotePlacement();
    }
    function beginEdit(id) {
        if (!Number(cfg.canEdit) || !id || !$('li#priv' + id).hasClass('outpriv')) return;
        var $row = $('#priv' + id);
        var $bubble = $row.find('.hunter_private').first();
        if (!$bubble.length) return;
        var current = $bubble.text().trim();
        if (!current) return;
        editingId = id;
        var $input = $('#message_content');
        originalPlaceholder = $input.attr('placeholder') || '';
        $input.val(current).attr('placeholder', t('تعديل الرسالة…', 'Edit message…')).focus();
        autoGrowPrivateInput($input.get(0));
        if (!$('#ps-editing-banner').length) {
            $('#message_form').prepend('<div id="ps-editing-banner"><span>' + t('تعديل الرسالة', 'Edit message') + '</span><button type="button" id="ps-cancel-edit"><i class="fa fa-times"></i></button></div>');
        }
        $('#ps-editing-banner').show();
        $('#show_private .ps-message-menu').prop('hidden', true);
        $('#show_private .ps-actions-trigger').attr('aria-expanded', 'false');
    }
    function cancelEdit() {
        editingId = 0;
        $('#message_content').val('').attr('placeholder', originalPlaceholder);
        autoGrowPrivateInput(document.getElementById('message_content'));
        $('#ps-editing-banner').hide();
    }
    function markMessageEdited(id){
        var $date=$('#priv'+id+' .prdate').first(); if(!$date.length) return;
        var $receipt=$date.find('.ps-private-receipt').first().detach();
        var $stamp=$date.find('.ps-private-timestamp').first().detach();
        var base=$date.attr('data-ps-date');
        if(typeof base==='undefined'){ base=$date.text().trim(); $date.attr('data-ps-date',base); }
        if(!$stamp.length) $stamp=$('<span class="ps-private-timestamp"></span>').text(base);
        $date.empty(); if($receipt.length) $date.append($receipt);
        $date.append('<span class="ps-edited-label">'+t('تم التعديل','Edited')+'</span>').append($stamp);
    }
    function saveEdit() {
        var id = editingId, content = String($('#message_content').val() || '').trim();
        if (!id || !content) {
            if (typeof callError === 'function') callError(t('اكتب نص الرسالة أولاً', 'Enter the message first'));
            return;
        }
        post({ps_action: 'edit', target: currentTarget(), message_id: id, content: content}, function (response) {
            if (!response || Number(response.ok) !== 1) {
                var message = response && response.error === 'expired' ? t('انتهت مدة تعديل الرسالة', 'Edit time expired') :
                    response && response.error === 'length' ? t('الرسالة أطول من الحد المسموح', 'Message is too long') : t('تعذر تعديل الرسالة', 'Could not edit message');
                if (typeof callError === 'function') callError(message);
                return;
            }
            $('#priv' + id + ' .hunter_private').html(response.html || safeText(content));
            markMessageEdited(id);
            cancelEdit();
            if (typeof callSuccess === 'function') callSuccess(t('تم تعديل الرسالة', 'Message edited'));
        });
    }
    function openReport(id) {
        if (!Number(cfg.canReport)) return;
        var html = '<div class="ps-dialog"><h3>' + t('الإبلاغ عن الرسالة', 'Report message') + '</h3>' +
            '<p>' + t('اختر سبب البلاغ ليصل إلى إدارة الشات.', 'Choose a reason to send this report to chat staff.') + '</p>' +
            '<select id="ps-report-reason" class="full_input"><option value="0">' + t('اختر السبب', 'Choose reason') + '</option>' +
            '<option value="1">' + t('لغة مسيئة', 'Abusive language') + '</option>' +
            '<option value="2">' + t('محتوى مخالف', 'Inappropriate content') + '</option>' +
            '<option value="3">' + t('احتيال أو إساءة', 'Fraud or abuse') + '</option></select>' +
            '<div class="ps-dialog-buttons"><button type="button" class="reg_button default_btn" onclick="hideOver()">' + t('إلغاء', 'Cancel') + '</button>' +
            '<button type="button" class="reg_button theme_btn" id="ps-report-submit" data-id="' + id + '">' + t('إرسال البلاغ', 'Submit report') + '</button></div></div>';
        if (typeof overModal === 'function') overModal(html, 380);
    }
    function submitReport(id) {
        var reason = Number($('#ps-report-reason').val()) || 0;
        if ([1, 2, 3].indexOf(reason) < 0) {
            if (typeof callError === 'function') callError(t('اختر سبب البلاغ', 'Choose a report reason'));
            return;
        }
        post({ps_action: 'report', target: currentTarget(), message_id: id, reason: reason}, function (response) {
            if (response && Number(response.ok) === 1) {
                if (typeof hideOver === 'function') hideOver();
                if (typeof callSuccess === 'function') callSuccess(response.already ? t('سبق الإبلاغ عن هذه الرسالة', 'This message was already reported') : t('تم إرسال البلاغ للإدارة', 'Report sent to staff'));
            } else if (typeof callError === 'function') {
                callError(t('تعذر إرسال البلاغ', 'Could not submit report'));
            }
        });
    }

    function ensurePrivacyMenu() {
        if (!Number(cfg.privacyControls) || !$('#private_opt').length) return;
        if ($('#private_opt #ps-open-privacy').length) return;
        $('#private_opt').append('<div id="ps-open-privacy" class="submenu_item bhover"><i class="fa fa-user-shield"></i><span>' + t('خصوصية الخاص', 'Private chat privacy') + '</span></div>');
    }
    function openPrivacy() {
        if (!Number(cfg.privacyControls)) return;
        var perms = cfg.privacyPermissions || {}, privacy = cfg.privacy || {};
        var rows = [];
        if (Number(perms.presence)) rows.push(['hide_presence', t('إخفاء «متصل الآن» وآخر ظهور', 'Hide online status and last seen'), privacy.hide_presence]);
        if (Number(perms.typing)) rows.push(['hide_typing', t('إخفاء مؤشر «يكتب…»', 'Hide typing indicator'), privacy.hide_typing]);
        if (Number(perms.receipts)) rows.push(['hide_receipts', t('إيقاف إشعارات قراءة رسائلي', 'Disable read receipts for my messages'), privacy.hide_receipts]);
        if (!rows.length) return;
        var html = '<div class="ps-dialog"><h3>' + t('خصوصية الخاص', 'Private chat privacy') + '</h3><p>' + t('تحكم بما يظهر للآخرين أثناء استخدام الرسائل الخاصة.', 'Choose what other members can see while you use private chat.') + '</p>';
        rows.forEach(function (row) {
            html += '<label class="ps-privacy-row"><input type="checkbox" id="ps-privacy-' + row[0] + '" ' + (Number(row[2]) ? 'checked' : '') + '><span>' + row[1] + '</span></label>';
        });
        html += '<div class="ps-dialog-buttons"><button type="button" class="reg_button default_btn" onclick="hideOver()">' + t('إغلاق', 'Close') + '</button><button type="button" class="reg_button theme_btn" id="ps-privacy-save">' + t('حفظ', 'Save') + '</button></div></div>';
        if (typeof overModal === 'function') overModal(html, 420);
    }
    function savePrivacy() {
        var permissions = cfg.privacyPermissions || {};
        var data = {ps_action: 'privacy_save'};
        if (Number(permissions.presence)) data.hide_presence = $('#ps-privacy-hide_presence').is(':checked') ? 1 : 0;
        if (Number(permissions.typing)) data.hide_typing = $('#ps-privacy-hide_typing').is(':checked') ? 1 : 0;
        if (Number(permissions.receipts)) data.hide_receipts = $('#ps-privacy-hide_receipts').is(':checked') ? 1 : 0;
        post(data, function (response) {
            if (response && Number(response.ok) === 1) {
                cfg.privacy = response.privacy || cfg.privacy;
                if (typeof hideOver === 'function') hideOver();
                if (typeof callSuccess === 'function') callSuccess(t('تم حفظ إعدادات الخصوصية', 'Privacy settings saved'));
                pulse();
            } else if (typeof callError === 'function') callError(t('تعذر حفظ الخصوصية', 'Could not save privacy settings'));
        });
    }

    function closePopup($popup){
        if(!$popup || !$popup.length) return;
        var owner=Number($popup.attr('data-owner'))||0;
        if($popup.hasClass('ps-floating-popup')){
            var $home=$('#priv'+owner+' .ps-actions-wrap').first();
            if($home.length) $popup.appendTo($home);
            $popup.removeClass('ps-floating-popup').css({position:'',left:'',top:'',right:'',bottom:'',maxHeight:''});
        }
        $popup.prop('hidden',true);
    }
    function closeAllPopups(){
        $('.ps-message-menu,.ps-reaction-picker').each(function(){closePopup($(this));});
        $('.ps-actions-trigger').attr('aria-expanded','false');
    }
    function openFloatingPopup($popup,button){
        if(!$popup || !$popup.length || !button) return;
        closeAllPopups(); $popup.appendTo(document.body).addClass('ps-floating-popup').prop('hidden',false);
        var rect=button.getBoundingClientRect(),node=$popup[0];
        var width=Math.min(node.offsetWidth||220,window.innerWidth-16),height=node.offsetHeight||110;
        var left=Math.max(8,Math.min(window.innerWidth-width-8,rect.left+(rect.width-width)/2));
        var top=rect.top-height-7; if(top<8) top=rect.bottom+7; if(top+height>window.innerHeight-8) top=Math.max(8,window.innerHeight-height-8);
        var quote=document.getElementById('pquote_controller');
        if(quote && window.getComputedStyle(quote).display!=='none'){
            var qr=quote.getBoundingClientRect();
            if(top<qr.bottom && top+height>qr.top && left<qr.right && left+width>qr.left){ var above=qr.top-height-7; top=above>=8?above:8; }
        }
        $popup.css({position:'fixed',left:left+'px',top:top+'px',right:'auto',bottom:'auto',maxHeight:(window.innerHeight-16)+'px'});
    }
    function pulseOriginal(id){
        var row=document.getElementById('priv'+id); if(!row) return false;
        row.scrollIntoView({block:'center',behavior:'smooth'});
        row.classList.remove('ps-pulse-twice'); void row.offsetWidth; row.classList.add('ps-pulse-twice');
        window.setTimeout(function(){row.classList.remove('ps-pulse-twice');},1600); return true;
    }
    function insertContextLogs(logs){
        var $list=$('#show_private'),added=false;
        (logs||[]).forEach(function(log){
            if(!log || !log.log_id || document.getElementById('priv'+log.log_id)) return;
            var html=(typeof createPrivateLog==='function')?createPrivateLog(log):'';
            if(html){$list.append(html);added=true;}
        });
        if(added){
            var $logs=$list.children('.privlog').detach().sort(function(a,b){return (Number($(a).attr('data-id'))||0)-(Number($(b).attr('data-id'))||0);});
            $list.prepend($logs); decorateMessages(); pulse();
        }
    }
    function jumpToMessage(id,fromNotification){
        if(!id || !currentTarget() || (!fromNotification && !Number(cfg.canJumpQuote))) return;
        if(pulseOriginal(id)) return;
        post({ps_action:'message_context',target:currentTarget(),message_id:id,from_notification:fromNotification?1:0},function(response){
            if(!response || Number(response.ok)!==1) return;
            insertContextLogs(response.messages||[]);
            window.setTimeout(function(){pulseOriginal(id);},100);
        });
    }
    function quoteIdFromElement(element){
        var classes=String(element.className||''); var match=classes.match(/(?:^|\s)pquote(\d+)(?:\s|$)/);
        return match?Number(match[1]):0;
    }
    function openPrivateNotification(item){
        var parts=String($(item).attr('data')||'').split(':'),peer=Number(parts[0])||0,messageId=Number(parts[1])||0;
        if(!peer || !messageId || typeof window.openPrivate!=='function') return;
        if(currentTarget()===peer && privateOpen()){jumpToMessage(messageId,true);return;}
        var $item=$(item),name=$item.find('.hnotify').first().text().trim(),avatar=$item.find('.notify_avatar img').first().attr('src')||'';
        pendingJump={peer:peer,messageId:messageId}; window.openPrivate(peer,name,avatar);
    }
    function installPrivateHistoryHook(){
        if(historyHookInstalled || typeof window.loadPrivateHistory!=='function') return;
        var nativeLoader=window.loadPrivateHistory;
        var wrapped=function(data){
            var result=nativeLoader.apply(this,arguments),jump=pendingJump;
            if(jump && currentTarget()===jump.peer){
                pendingJump=null;
                window.setTimeout(function(){
                    post({ps_action:'message_context',target:jump.peer,message_id:jump.messageId,from_notification:1},function(response){
                        if(!response || Number(response.ok)!==1) return;
                        insertContextLogs(response.messages||[]); window.setTimeout(function(){pulseOriginal(jump.messageId);},100);
                    });
                },80);
            }
            return result;
        };
        wrapped.__psPrivateStatusHook=true; window.loadPrivateHistory=wrapped; historyHookInstalled=true;
    }
    function ensureQuotePlacement(){
        var $quote=$('#pquote_controller'),$box=$('#private_input'),$form=$('#message_form');
        if($quote.length && $box.length && $form.length && !$quote.parent().is($box)) $quote.insertBefore($form);
    }

    function onActionClick(e) {
        e.preventDefault(); e.stopPropagation();
        var $button=$(this),id=Number($button.attr('data-id'))||0,$menu=$('#ps-menu-'+id);
        var opened=$menu.length && !$menu.prop('hidden') && $menu.hasClass('ps-floating-popup');
        closeAllPopups();
        if(!opened){openFloatingPopup($menu,this);$button.attr('aria-expanded','true');}
    }
    function onMessageAction(e) {
        e.preventDefault(); e.stopPropagation();
        var action=$(this).attr('data-action'),id=Number($(this).attr('data-id'))||0;
        if(action==='copy'){
            var text=$('#priv'+id).find('.hunter_private,.target_private').first().text().trim(); if(text) clipboardCopy(text);
        } else if(action==='edit') beginEdit(id);
        else if(action==='report') openReport(id);
        else if(action==='reply') replyTo(id);
        closeAllPopups();
    }

    function installSwipe() {
        $('#show_private').on('touchstart.psStatus','.privlog',function(e){
            var touch=e.originalEvent.touches&&e.originalEvent.touches[0];
            if(!touch || !Number(cfg.canReply) || $(e.target).closest('button,a,input,.ps-actions-wrap,.ps-floating-popup').length) return;
            swipeStart={id:Number($(this).attr('data-id'))||0,x:touch.clientX,y:touch.clientY,time:Date.now(),row:this,cancelled:false};
        });
        $('#show_private').on('touchmove.psStatus','.privlog',function(e){
            if(!swipeStart || swipeStart.row!==this || swipeStart.cancelled) return;
            var touch=e.originalEvent.touches&&e.originalEvent.touches[0]; if(!touch) return;
            var dx=touch.clientX-swipeStart.x,dy=touch.clientY-swipeStart.y;
            if(Math.abs(dy)>Math.abs(dx)*1.15 && Math.abs(dy)>10){swipeStart.cancelled=true;return;}
            if(dx>8 && dx>Math.abs(dy)*1.1) $(this).addClass('ps-swiping').find('.private_logs').css('transform','translateX('+Math.min(66,dx)+'px)');
        });
        $('#show_private').on('touchend.psStatus touchcancel.psStatus','.privlog',function(e){
            if(!swipeStart || swipeStart.row!==this){swipeStart=null;return;}
            var start=swipeStart,touch=e.originalEvent.changedTouches&&e.originalEvent.changedTouches[0];
            var dx=touch?touch.clientX-start.x:0,dy=touch?touch.clientY-start.y:0,id=Number($(this).attr('data-id'))||0,row=this;
            $(row).removeClass('ps-swiping').addClass('ps-swipe-reset').find('.private_logs').css('transform','');
            window.setTimeout(function(){$(row).removeClass('ps-swipe-reset');},230);
            if(!start.cancelled && id===start.id && dx>62 && dx>Math.abs(dy)*1.2 && Math.abs(dy)<65 && Date.now()-start.time<900) replyTo(id);
            swipeStart=null;
        });
    }

    function installObservers() {
        var header = document.getElementById('private_name');
        if (header && window.MutationObserver) {
            var headObserver = new MutationObserver(function () {
                ensurePresenceSlot();
                if (currentTarget() !== lastTarget) {
                    autoGrowPrivateInput(document.getElementById('message_content'));
        lastTarget = currentTarget(); presenceText = ''; showPresence({visible: 0});
                }
            });
            headObserver.observe(header, {childList: true, subtree: true, characterData: true});
        }
        var list = document.getElementById('show_private');
        if (list && window.MutationObserver) {
            observer = new MutationObserver(function () {
                ensureTypingItem();
                decorateMessages();
                installPrivateHistoryHook();
                if ($('#ps-typing-item').is(':visible') && $('#ps-typing-item').index() !== $('#show_private').children().length - 1) {
                    $('#ps-typing-item').appendTo('#show_private');
                }
            });
            observer.observe(list, {childList: true});
        }
        var privacyMenu = document.getElementById('private_opt');
        if (privacyMenu && window.MutationObserver) {
            var menuObserver = new MutationObserver(ensurePrivacyMenu);
            menuObserver.observe(privacyMenu, {childList: true, subtree: true});
        }
    }

    function autoGrowPrivateInput(input){
        if(!input || input.tagName!=='TEXTAREA') return;
        input.style.height='auto'; input.style.height=Math.min(150,Math.max(42,input.scrollHeight))+'px';
    }
    function insertTextAtCursor(input,text){
        var start=input.selectionStart||0,end=input.selectionEnd||0,value=input.value;
        if(typeof input.setRangeText==='function') input.setRangeText(text,start,end,'end');
        else {input.value=value.slice(0,start)+text+value.slice(end);var pos=start+text.length;input.setSelectionRange(pos,pos);}
        autoGrowPrivateInput(input); $(input).trigger('input');
    }
    document.addEventListener('keydown',function(event){
        var input=event.target;
        if(!input || input.id!=='message_content' || (event.key!=='Enter' && event.keyCode!==13) || event.isComposing || event.keyCode===229) return;
        var consume=function(){event.preventDefault();event.stopPropagation();if(event.stopImmediatePropagation)event.stopImmediatePropagation();};
        if(event.ctrlKey || event.metaKey){
            consume(); $('#private_send').trigger('click'); return;
        }
        var multiline=Number(cfg.multilineEnabled)===1;
        if(multiline){
            consume();
            var count=event.shiftKey?1:Math.max(1,Math.min(5,Number(cfg.multilineNewlines)||2));
            insertTextAtCursor(input,'\n'.repeat(count));
        } else if(event.shiftKey){
            consume(); insertTextAtCursor(input,'\n');
        } else {
            // Enter is routed through CodyChat's native send button; it does not create a second sender.
            consume(); $('#private_send').trigger('click');
        }
    },true);

    $(document).on('input.psStatus', '#message_content', function () {
        autoGrowPrivateInput(this);
        if (editingId) return;
        if (!String($(this).val() || '').trim()) { sendTyping(true); return; }
        lastTypingInput = Date.now(); sendTyping(false);
    });
    $(document).on('blur.psStatus', '#message_content', function () { sendTyping(true); });
    $(document).on('click.psStatus', '.ps-actions-trigger', onActionClick);
    $(document).on('click.psStatus', '.ps-reply-trigger', function(e){ e.preventDefault(); e.stopPropagation(); replyTo(Number($(this).attr('data-id')) || 0); });
    $(document).on('click.psStatus', '.ps-reaction-trigger', function(e){
        e.preventDefault(); e.stopPropagation(); if(this.disabled || !Number(cfg.canReact)) return;
        var id=Number($(this).attr('data-id'))||0,$picker=$('#ps-picker-'+id);
        if(!$picker.children().length) $picker.html($(reactionPickerMarkup(id)).html());
        var opened=$picker.length && !$picker.prop('hidden') && $picker.hasClass('ps-floating-popup');
        closeAllPopups(); if(!opened) openFloatingPopup($picker,this);
    });
    $(document).on('click.psStatus', '.ps-reaction-choice', function(e){ e.preventDefault(); e.stopPropagation(); var id=Number($(this).attr('data-id'))||0, key=String($(this).attr('data-key')||''); closeAllPopups(); submitReaction(id,key); });
    $(document).on('click.psStatus', '.ps-reaction-pill', function(e){ e.preventDefault(); e.stopPropagation(); submitReaction(Number($(this).attr('data-id'))||0,String($(this).attr('data-key')||'')); });
    $(document).on('click.psStatus', '.ps-message-action', onMessageAction);
    $(document).on('click.psStatus','.pquote',function(e){
        if(!Number(cfg.canJumpQuote)) return;
        var id=quoteIdFromElement(this); if(!id) return; e.preventDefault(); e.stopPropagation(); jumpToMessage(id,false);
    });
    $(document).on('click.psStatus','.ps-open-private-message',function(e){ e.preventDefault(); e.stopPropagation(); openPrivateNotification(this); });
    $(document).on('click.psStatus','.ps-native-delete',function(){closeAllPopups();});
    $(document).on('click.psStatus',function(e){ if(!$(e.target).closest('.ps-actions-wrap,.ps-floating-popup').length) closeAllPopups(); });
    $('#show_private').on('scroll.psStatus',closeAllPopups); $(window).on('resize.psStatus',closeAllPopups);
    $(document).on('click.psStatus', '#ps-cancel-edit', cancelEdit);
    $(document).on('click.psStatus', '#ps-report-submit', function () { submitReport(Number($(this).attr('data-id')) || 0); });
    $(document).on('click.psStatus', '#ps-open-privacy', openPrivacy);
    $(document).on('click.psStatus', '#ps-privacy-save', savePrivacy);

    // Capture phase runs before CodyChat's native private-message submit handler.
    document.addEventListener('submit', function (event) {
        if (!event.target || event.target.id !== 'message_form') return;
        if (editingId) {
            event.preventDefault(); event.stopPropagation();
            if (event.stopImmediatePropagation) event.stopImmediatePropagation();
            saveEdit();
        } else {
            sendTyping(true);
            window.setTimeout(function(){autoGrowPrivateInput(document.getElementById('message_content'));},0);
        }
    }, true);

    $(window).on('beforeunload.psStatus pagehide.psStatus', function () { sendTyping(true); });
    $(document).on('visibilitychange.psStatus', function () { if (!pageVisible()) sendTyping(true); });

    $(function () {
        ensurePresenceSlot(); ensureTypingItem(); ensurePrivacyMenu(); ensureQuotePlacement(); installSwipe(); installObservers(); installPrivateHistoryHook();
        autoGrowPrivateInput(document.getElementById('message_content'));
        lastTarget = currentTarget();
        window.setInterval(function () {
            var now = Date.now(), target = currentTarget();
            if (target !== lastTarget) {
                sendTyping(true); lastTarget = target; presenceText = '';
                showPresence({visible: 0}); showTyping(false); cancelEdit(); closeAllPopups();
            }
            if (typingActive && now - lastTypingInput > 4500) sendTyping(true);
            if (now - lastPulse >= 5000) { lastPulse = now; pulse(); }
            ensurePresenceSlot(); ensureTypingItem(); ensurePrivacyMenu(); ensureQuotePlacement(); installPrivateHistoryHook();
        }, 500);
    });
})(jQuery, window, document);
