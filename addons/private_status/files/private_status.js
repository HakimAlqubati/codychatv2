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
    }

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
            if (typeof base === 'undefined') {
                base = $date.text().trim();
                $date.attr('data-ps-date', base);
            }
            var state = states[id] || {status: 0, view: 0};
            var receipt = '';
            if (Number(cfg.receipts)) receipt = statusMarkup(state);
            $date.empty().append('<span class="ps-private-timestamp">' + safeText(base) + '</span>');
            if (edited[id]) $date.append('<span class="ps-edited-label">' + t('تم التعديل', 'Edited') + '</span>');
            if (receipt) $date.append(receipt);
        });
        applyUiStyle();
    }

    function reactionPickerMarkup(id) {
        var opts = Array.isArray(cfg.reactionOptions) ? cfg.reactionOptions : [];
        var items = opts.map(function (option) {
            var visual = option.src ? '<img src="' + safeText(option.src) + '" alt="' + safeText(option.label) + '" loading="lazy">' : '<span>' + safeText(option.emoji || '') + '</span>';
            return '<button type="button" class="ps-reaction-choice" data-id="' + id + '" data-key="' + safeText(option.key) + '" title="' + safeText(option.label) + '">' + visual + '</button>';
        }).join('');
        return '<div class="ps-reaction-picker" hidden>' + (items || '<span class="ps-reaction-empty">' + t('لا توجد تفاعلات متاحة', 'No reactions available') + '</span>') + '</div>';
    }
    function actionMarkup(id, outgoing) {
        var actions = [];
        if (Number(cfg.canCopy)) actions.push(['copy', 'fa-copy', t('نسخ', 'Copy')]);
        if (outgoing && Number(cfg.canEdit)) actions.push(['edit', 'fa-pen', t('تعديل', 'Edit')]);
        if (!outgoing && Number(cfg.canReport)) actions.push(['report', 'fa-flag', t('إبلاغ', 'Report')]);
        var menu = actions.map(function (a) {
            return '<button type="button" class="ps-message-action" data-action="' + a[0] + '" data-id="' + id + '"><i class="fa ' + a[1] + '"></i><span>' + a[2] + '</span></button>';
        }).join('');
        if (!menu) menu = '<span class="ps-message-empty">' + t('لا توجد خيارات متاحة', 'No options available') + '</span>';
        var replyDisabled = Number(cfg.canReply) ? '' : ' disabled aria-disabled="true"';
        var reactDisabled = (Number(cfg.canReact) && Array.isArray(cfg.reactionOptions) && cfg.reactionOptions.length) ? '' : ' disabled aria-disabled="true"';
        return '<div class="ps-actions-wrap ' + (outgoing ? 'ps-outgoing' : 'ps-incoming') + '">' +
            '<button type="button" class="ps-reply-trigger" data-id="' + id + '" aria-label="' + t('رد على الرسالة', 'Reply to message') + '" title="' + t('رد', 'Reply') + '"' + replyDisabled + '><i class="fa fa-reply" aria-hidden="true"></i></button>' +
            '<button type="button" class="ps-reaction-trigger" data-id="' + id + '" aria-label="' + t('التفاعل مع الرسالة', 'React to message') + '" title="' + t('تفاعل', 'React') + '"' + reactDisabled + '><i class="fa fa-smile-o" aria-hidden="true"></i></button>' +
            '<button type="button" class="ps-actions-trigger" aria-label="' + t('خيارات الرسالة', 'Message options') + '" aria-expanded="false" title="' + t('المزيد', 'More') + '"><i class="fa fa-ellipsis-h" aria-hidden="true"></i></button>' +
            '<div class="ps-message-menu" hidden>' + menu + '</div>' + '<div class="ps-reaction-picker" hidden></div>' + '</div>';
    }
    function decorateMessages(editedIds) {
        var edited = {};
        (editedIds || []).forEach(function (id) { edited[String(id)] = true; });
        $('#show_private .privlog').each(function () {
            var $row = $(this), id = Number($row.attr('data-id')) || 0;
            if (!id) return;
            var outgoing = $row.hasClass('outpriv');
            var $priwrap = $row.find('.priwrap').first();
            if (!$row.find('.ps-actions-wrap').length) {
                var markup = actionMarkup(id, outgoing);
                if (markup) $priwrap.append(markup);
            }
            // The timestamp and three permanent message controls share one compact meta row.
            var $tools = $row.find('.ps-actions-wrap').first();
            var $date = $priwrap.children('.prdate').first();
            if ($tools.length && $date.length && !$priwrap.children('.ps-meta-row').length) {
                var $meta = $('<div class="ps-meta-row"></div>');
                $meta.append($date);
                $meta.append($tools);
                $priwrap.append($meta);
            }
            if (!$row.find('.ps-reaction-summary').length) {
                var $bubble = $row.find('.prbox').first();
                if ($bubble.length) $bubble.append('<div class="ps-reaction-summary" aria-live="polite" hidden></div>');
            }
            if (outgoing && edited[String(id)]) {
                var $stamp = $row.find('.prdate').first();
                if ($stamp.length && !$stamp.find('.ps-edited-label').length) {
                    if (typeof $stamp.attr('data-ps-date') === 'undefined') $stamp.attr('data-ps-date', $stamp.text().trim());
                    var base = $stamp.attr('data-ps-date');
                    $stamp.empty().append('<span class="ps-private-timestamp">' + safeText(base) + '</span>')
                        .append('<span class="ps-edited-label">' + t('تم التعديل', 'Edited') + '</span>');
                }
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
            var visual = reaction.src ? '<img src="' + safeText(reaction.src) + '" alt="' + safeText(reaction.label) + '" loading="lazy">' : '<span class="ps-reaction-emoji">' + safeText(reaction.emoji || '') + '</span>';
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
        initPrivateQuote(id);
        $('#show_private .ps-message-menu, #show_private .ps-reaction-picker').prop('hidden', true);
        $('#show_private .ps-actions-trigger').attr('aria-expanded', 'false');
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
        $('#ps-editing-banner').hide();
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
            var $date = $('#priv' + id + ' .prdate').first();
            if ($date.length) {
                if (typeof $date.attr('data-ps-date') === 'undefined') $date.attr('data-ps-date', $date.text().trim());
                $date.empty().append('<span class="ps-private-timestamp">' + safeText($date.attr('data-ps-date')) + '</span>')
                    .append('<span class="ps-edited-label">' + t('تم التعديل', 'Edited') + '</span>');
            }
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

    function onActionClick(e) {
        e.preventDefault(); e.stopPropagation();
        var $button = $(this), $wrap = $button.closest('.ps-actions-wrap'), $menu = $wrap.find('.ps-message-menu');
        $('.ps-message-menu').not($menu).prop('hidden', true);
        $('.ps-reaction-picker').prop('hidden', true);
        $('.ps-actions-trigger').not($button).attr('aria-expanded', 'false');
        var open = $menu.prop('hidden');
        $menu.prop('hidden', !open);
        $button.attr('aria-expanded', open ? 'true' : 'false');
    }
    function onMessageAction(e) {
        e.preventDefault(); e.stopPropagation();
        var action = $(this).attr('data-action'), id = Number($(this).attr('data-id')) || 0;
        if (action === 'reply') replyTo(id);
        else if (action === 'copy') {
            var text = $('#priv' + id).find('.hunter_private, .target_private').first().text().trim();
            if (text) clipboardCopy(text);
        } else if (action === 'edit') beginEdit(id);
        else if (action === 'report') openReport(id);
        $('.ps-message-menu').prop('hidden', true);
        $('.ps-actions-trigger').attr('aria-expanded', 'false');
    }

    function installSwipe() {
        $('#show_private').on('touchstart.psStatus', '.privlog', function (e) {
            var touch = e.originalEvent.touches && e.originalEvent.touches[0];
            if (!touch) return;
            swipeStart = {id: Number($(this).attr('data-id')) || 0, x: touch.clientX, y: touch.clientY, time: Date.now()};
        });
        $('#show_private').on('touchend.psStatus', '.privlog', function (e) {
            if (!swipeStart || !Number(cfg.canReply)) { swipeStart = null; return; }
            var touch = e.originalEvent.changedTouches && e.originalEvent.changedTouches[0];
            if (!touch) { swipeStart = null; return; }
            var dx = touch.clientX - swipeStart.x, dy = touch.clientY - swipeStart.y;
            var id = Number($(this).attr('data-id')) || 0;
            if (id === swipeStart.id && Math.abs(dx) >= 62 && Math.abs(dx) > Math.abs(dy) * 1.25 && Math.abs(dy) < 65 && Date.now() - swipeStart.time < 900) {
                $(this).addClass('ps-swipe-highlight');
                window.setTimeout(function () { $('#priv' + id).removeClass('ps-swipe-highlight'); }, 550);
                replyTo(id);
            }
            swipeStart = null;
        });
    }

    function installObservers() {
        var header = document.getElementById('private_name');
        if (header && window.MutationObserver) {
            var headObserver = new MutationObserver(function () {
                ensurePresenceSlot();
                if (currentTarget() !== lastTarget) {
                    lastTarget = currentTarget(); presenceText = ''; showPresence({visible: 0});
                }
            });
            headObserver.observe(header, {childList: true, subtree: true, characterData: true});
        }
        var list = document.getElementById('show_private');
        if (list && window.MutationObserver) {
            observer = new MutationObserver(function () {
                ensureTypingItem();
                decorateMessages([]);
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

    $(document).on('input.psStatus', '#message_content', function () {
        if (editingId) return;
        if (!String($(this).val() || '').trim()) { sendTyping(true); return; }
        lastTypingInput = Date.now(); sendTyping(false);
    });
    $(document).on('blur.psStatus', '#message_content', function () { sendTyping(true); });
    $(document).on('click.psStatus', '.ps-actions-trigger', onActionClick);
    $(document).on('click.psStatus', '.ps-reply-trigger', function(e){ e.preventDefault(); e.stopPropagation(); replyTo(Number($(this).attr('data-id')) || 0); });
    $(document).on('click.psStatus', '.ps-reaction-trigger', function(e){
        e.preventDefault(); e.stopPropagation();
        if(this.disabled || !Number(cfg.canReact)) return;
        var $wrap=$(this).closest('.ps-actions-wrap'), $picker=$wrap.find('.ps-reaction-picker');
        if(!$picker.children().length){ var generated=$(reactionPickerMarkup(Number($(this).attr('data-id'))||0)); $picker.replaceWith(generated); $picker=generated; }
        $('.ps-reaction-picker').not($picker).prop('hidden',true);
        $('.ps-message-menu').prop('hidden',true);
        $picker.prop('hidden',!$picker.prop('hidden'));
    });
    $(document).on('click.psStatus', '.ps-reaction-choice', function(e){ e.preventDefault(); e.stopPropagation(); var id=Number($(this).attr('data-id'))||0, key=String($(this).attr('data-key')||''); $(this).closest('.ps-reaction-picker').prop('hidden',true); submitReaction(id,key); });
    $(document).on('click.psStatus', '.ps-reaction-pill', function(e){ e.preventDefault(); e.stopPropagation(); submitReaction(Number($(this).attr('data-id'))||0,String($(this).attr('data-key')||'')); });
    $(document).on('click.psStatus', '.ps-message-action', onMessageAction);
    $(document).on('click.psStatus', function (e) {
        if (!$(e.target).closest('.ps-actions-wrap').length) {
            $('.ps-message-menu, .ps-reaction-picker').prop('hidden', true);
            $('.ps-actions-trigger').attr('aria-expanded', 'false');
        }
    });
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
        }
    }, true);

    $(window).on('beforeunload.psStatus pagehide.psStatus', function () { sendTyping(true); });
    $(document).on('visibilitychange.psStatus', function () { if (!pageVisible()) sendTyping(true); });

    $(function () {
        ensurePresenceSlot(); ensureTypingItem(); ensurePrivacyMenu(); installSwipe(); installObservers();
        lastTarget = currentTarget();
        window.setInterval(function () {
            var now = Date.now(), target = currentTarget();
            if (target !== lastTarget) {
                sendTyping(true); lastTarget = target; presenceText = '';
                showPresence({visible: 0}); showTyping(false); cancelEdit();
            }
            if (typingActive && now - lastTypingInput > 4500) sendTyping(true);
            if (now - lastPulse >= 5000) { lastPulse = now; pulse(); }
            ensurePresenceSlot(); ensureTypingItem(); ensurePrivacyMenu();
        }, 500);
    });
})(jQuery, window, document);
