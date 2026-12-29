(function () {
    'use strict';
    var modal = document.getElementById('cnf_compose_modal');
    var form = document.getElementById('cnf_compose_form');
    if (!modal || !form) return;
    var api = modal.getAttribute('data-api') || 'addons/chat_notifications/system/api.php';
    var audience = document.getElementById('cnf_audience');
    var rankWrap = document.getElementById('cnf_rank_wrap');
    var publicWrap = document.getElementById('cnf_public_audience_wrap');
    var privateToggle = document.getElementById('cnf_is_private');
    var privateWrap = document.getElementById('cnf_private_wrap');
    var nativeToggle = document.getElementById('cnf_native_copy');
    var nativeWrap = document.getElementById('cnf_native_wrap');
    var tickerOption = document.getElementById('cnf_ticker_option');
    var memberSearch = document.getElementById('cnf_member_search');
    var memberResults = document.getElementById('cnf_member_results');
    var memberId = document.getElementById('cnf_target_user_id');
    var selectedMember = document.getElementById('cnf_selected_member');
    var message = document.getElementById('cnf_compose_message');
    var editInput = document.getElementById('cnf_edit_id');
    var searchTimer = null;

    function token() {
        var el = form.querySelector('[name="cnf_token"]');
        return el ? el.value : '';
    }
    function post(op, payload) {
        payload = payload || {};
        payload.op = op;
        payload.cnf_token = token();
        return fetch(api, { method: 'POST', credentials: 'same-origin', body: (function () {
            var fd = new FormData();
            Object.keys(payload).forEach(function (key) { fd.append(key, payload[key]); });
            return fd;
        })() }).then(function (r) { return r.json(); });
    }
    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[ch];
        });
    }
    function updateConditionalFields() {
        var isPrivate = !!(privateToggle && privateToggle.checked);
        if (publicWrap) publicWrap.hidden = isPrivate;
        if (rankWrap) rankWrap.hidden = isPrivate || !audience || audience.value !== 'rank';
        if (privateWrap) privateWrap.hidden = !isPrivate;
        if (tickerOption) tickerOption.hidden = isPrivate;
        if (nativeWrap) nativeWrap.hidden = !(nativeToggle && nativeToggle.checked);
        if (memberId && !isPrivate) memberId.value = '0';
    }
    function close() {
        modal.classList.remove('cnf-open');
        modal.setAttribute('aria-hidden', 'true');
    }
    function open(data) {
        form.reset();
        if (editInput) editInput.value = '0';
        if (memberId) memberId.value = '0';
        if (selectedMember) { selectedMember.hidden = true; selectedMember.textContent = ''; }
        if (memberResults) memberResults.innerHTML = '';
        if (message) message.textContent = '';
        var titleLabel = document.getElementById('cnf_compose_title');
        if (data && data.feed_type === 'announcement') {
            document.getElementById('cnf_title').value = data.title || '';
            document.getElementById('cnf_body').value = data.body || '';
            if (editInput) editInput.value = data.id || '0';
            if (audience) audience.value = data.audience || 'all';
            var targetRank = document.getElementById('cnf_target_rank');
            if (targetRank) targetRank.value = data.target_rank || '0';
            var expiryInput = document.getElementById('cnf_expires_at');
            if (expiryInput && parseInt(data.expires_at || 0, 10) > 0) {
                var expiryDate = new Date(parseInt(data.expires_at, 10) * 1000);
                var two = function (v) { return String(v).padStart(2, '0'); };
                expiryInput.value = expiryDate.getFullYear() + '-' + two(expiryDate.getMonth() + 1) + '-' + two(expiryDate.getDate()) + 'T' + two(expiryDate.getHours()) + ':' + two(expiryDate.getMinutes());
            }
            var tickerInput = document.getElementById('cnf_show_ticker');
            if (tickerInput) tickerInput.checked = parseInt(data.show_ticker || 0, 10) === 1;
            var nativeInput = document.getElementById('cnf_native_copy');
            if (nativeInput) nativeInput.checked = parseInt(data.native_requested || 0, 10) === 1;
            var nativeMode = document.getElementById('cnf_native_sender_mode');
            if (nativeMode && data.native_sender_mode) nativeMode.value = data.native_sender_mode;
            if (titleLabel) titleLabel.textContent = 'تعديل الإعلان';
            var sendButton = document.getElementById('cnf_send_button');
            if (sendButton) sendButton.textContent = 'حفظ التعديل';
        } else {
            if (titleLabel) titleLabel.textContent = 'إرسال إشعار جديد';
            var sendButton2 = document.getElementById('cnf_send_button');
            if (sendButton2) sendButton2.textContent = 'إرسال الإشعار';
        }
        updateConditionalFields();
        modal.classList.add('cnf-open');
        modal.setAttribute('aria-hidden', 'false');
        var title = document.getElementById('cnf_title');
        if (title) setTimeout(function () { title.focus(); }, 50);
    }
    document.querySelectorAll('[data-cnf-close="1"]').forEach(function (el) { el.addEventListener('click', close); });
    var openButton = document.getElementById('cnf_open_compose');
    if (openButton) openButton.addEventListener('click', function () { open(null); });
    if (audience) audience.addEventListener('change', updateConditionalFields);
    if (privateToggle) privateToggle.addEventListener('change', updateConditionalFields);
    if (nativeToggle) nativeToggle.addEventListener('change', updateConditionalFields);

    if (memberSearch) {
        memberSearch.addEventListener('input', function () {
            clearTimeout(searchTimer);
            var query = memberSearch.value.trim();
            if (memberResults) memberResults.innerHTML = '';
            if (memberId) memberId.value = '0';
            if (selectedMember) { selectedMember.hidden = true; selectedMember.textContent = ''; }
            if (query.length < 2) return;
            searchTimer = setTimeout(function () {
                fetch(api + '?op=member_search&q=' + encodeURIComponent(query), { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!memberResults) return;
                        memberResults.innerHTML = '';
                        (data.users || []).forEach(function (user) {
                            var button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'cnf-member-result';
                            button.innerHTML = '<span>' + escapeHtml(user.name) + '</span><small>' + escapeHtml(user.rank) + '</small>';
                            button.addEventListener('click', function () {
                                memberId.value = user.id;
                                if (selectedMember) { selectedMember.textContent = user.name; selectedMember.hidden = false; }
                                memberResults.innerHTML = '';
                                memberSearch.value = user.name;
                            });
                            memberResults.appendChild(button);
                        });
                    }).catch(function () { if (memberResults) memberResults.textContent = 'تعذر البحث عن العضو.'; });
            }, 280);
        });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var isPrivate = !!(privateToggle && privateToggle.checked);
        if (isPrivate && (!memberId || parseInt(memberId.value, 10) < 1)) {
            if (message) message.textContent = 'اختر العضو المستهدف أولاً.';
            return;
        }
        var button = document.getElementById('cnf_send_button');
        if (button) button.disabled = true;
        if (message) message.textContent = 'جارٍ الإرسال...';
        var fd = new FormData(form);
        fd.append('op', 'send');
        fd.set('cnf_token', token());
        fetch(api, { method: 'POST', credentials: 'same-origin', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (result) {
                if (message) message.textContent = result.message || (result.ok ? 'تم الإرسال.' : 'تعذر الإرسال.');
                if (result.ok) {
                    form.reset();
                    if (editInput) editInput.value = '0';
                    if (memberId) memberId.value = '0';
                    if (selectedMember) selectedMember.hidden = true;
                    updateConditionalFields();
                    if (window.cnfReloadFeed) window.cnfReloadFeed();
                    if (window.cnfAdminReload) window.cnfAdminReload();
                    setTimeout(close, 650);
                }
            }).catch(function () { if (message) message.textContent = 'تعذر الاتصال بالخادم.'; })
            .finally(function () { if (button) button.disabled = false; });
    });

    window.CNF = window.CNF || {};
    window.CNF.openComposer = open;
    window.CNF.closeComposer = close;
    window.CNF.post = post;
})();
