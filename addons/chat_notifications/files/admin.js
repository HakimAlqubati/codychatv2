(function () {
    'use strict';
    var root = document.getElementById('cnf_admin_panel');
    if (!root) return;
    var api = 'addons/chat_notifications/system/api.php';
    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c];
        });
    }
    function date(v) {
        if (!v || parseInt(v, 10) === 0) return '—';
        try { return new Date(parseInt(v, 10) * 1000).toLocaleString(); } catch (e) { return '—'; }
    }
    function post(op, values) {
        if (!window.CNF || !window.CNF.post) return Promise.reject(new Error('composer unavailable'));
        return window.CNF.post(op, values || {});
    }
    function labelAudience(row) {
        if (row.audience === 'all') return 'الجميع والزوار';
        if (row.audience === 'staff') return 'رتب الإدارة';
        return esc(row.target_rank_name || ('رتبة ' + row.target_rank));
    }
    function renderAnnouncements(rows) {
        var body = document.getElementById('cnf_admin_announcements');
        if (!body) return;
        if (!rows.length) { body.innerHTML = '<tr><td colspan="9">لا توجد إعلانات</td></tr>'; return; }
        body.innerHTML = rows.map(function (row) {
            var state = row.status === 'active' ? 'نشط' : 'متوقف';
            var native = parseInt(row.native_requested, 10) ? (parseInt(row.native_sent, 10) === 1 ? 'تم الإرسال' : (parseInt(row.native_sent, 10) === -1 ? 'فشل' : 'قيد المعالجة')) : 'غير مفعل';
            var action = row.status === 'active' ? 'pause' : 'resume';
            var actionLabel = row.status === 'active' ? 'إيقاف' : 'تفعيل';
            var editObj = JSON.stringify({ feed_type: 'announcement', id: row.id, title: row.title, body: row.body, audience: row.audience, target_rank: row.target_rank, show_ticker: row.show_ticker, expires_at: row.expires_at, native_requested: row.native_requested, native_sender_mode: row.native_sender_mode });
            return '<tr><td><strong>' + esc(row.title) + '</strong></td><td>' + esc(row.sender_name) + '</td><td>' + labelAudience(row) + '</td><td>' + esc(date(row.created_at)) + '</td><td>' + state + '</td><td>' + parseInt(row.view_count || 0, 10) + '</td><td>' + parseInt(row.read_count || 0, 10) + '</td><td>' + native + '</td><td><div class="cnf-row-actions"><button type="button" class="cnf-small-button" data-cnf-admin-edit="' + esc(encodeURIComponent(editObj)) + '">تعديل</button><button type="button" class="cnf-small-button" data-cnf-moderate="' + action + '" data-id="' + parseInt(row.id, 10) + '" data-type="announcement">' + actionLabel + '</button><button type="button" class="cnf-danger-button" data-cnf-moderate="delete" data-id="' + parseInt(row.id, 10) + '" data-type="announcement">حذف</button></div></td></tr>';
        }).join('');
    }
    function renderPrivate(rows) {
        var body = document.getElementById('cnf_admin_private');
        if (!body) return;
        if (!rows.length) { body.innerHTML = '<tr><td colspan="7">لا توجد إشعارات خاصة</td></tr>'; return; }
        body.innerHTML = rows.map(function (row) {
            return '<tr><td><strong>' + esc(row.title) + '</strong></td><td>' + esc(row.sender_name) + '</td><td>' + esc(row.recipient_name || '—') + '</td><td>' + esc(date(row.created_at)) + '</td><td>' + (parseInt(row.recipient_read_at || 0, 10) > 0 ? 'قُرئ: ' + esc(date(row.recipient_read_at)) : 'لم يُقرأ') + '</td><td>' + (row.status === 'active' ? 'نشط' : 'متوقف') + '</td><td><div class="cnf-row-actions"><button type="button" class="cnf-small-button" data-cnf-moderate="' + (row.status === 'active' ? 'pause' : 'resume') + '" data-id="' + parseInt(row.id, 10) + '" data-type="private">' + (row.status === 'active' ? 'إيقاف' : 'تفعيل') + '</button><button type="button" class="cnf-danger-button" data-cnf-moderate="delete" data-id="' + parseInt(row.id, 10) + '" data-type="private">حذف</button></div></td></tr>';
        }).join('');
    }
    function renderLogs(rows) {
        var body = document.getElementById('cnf_admin_logs');
        if (!body) return;
        if (!rows.length) { body.innerHTML = '<tr><td colspan="6">لا يوجد سجل</td></tr>'; return; }
        body.innerHTML = rows.map(function (row) {
            return '<tr><td>' + esc(row.event_type) + '</td><td>' + esc(row.ref_type) + ' #' + parseInt(row.ref_id || 0, 10) + '</td><td>' + esc(row.actor_name) + '</td><td>' + esc(row.result) + '</td><td>' + esc(row.details) + '</td><td>' + esc(date(row.created_at)) + '</td></tr>';
        }).join('');
    }
    function load() {
        fetch(api + '?op=admin_data&_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) return;
                var stats = data.stats || {};
                ['announcements', 'private', 'active', 'views', 'reads'].forEach(function (key) {
                    var el = document.getElementById('cnf_stat_' + key);
                    if (el) el.textContent = stats[key] || 0;
                });
                renderAnnouncements(data.announcements || []);
                renderPrivate(data.private || []);
            }).catch(function () {});
        fetch(api + '?op=logs&_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.json(); }).then(function (data) { if (data.ok) renderLogs(data.logs || []); }).catch(function () {});
    }
    var compose = document.getElementById('cnf_admin_compose');
    if (compose) compose.addEventListener('click', function () { if (window.CNF) window.CNF.openComposer(null); });
    var settingsForm = document.getElementById('cnf_settings_form');
    if (settingsForm) settingsForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var fd = new FormData(settingsForm);
        var values = {};
        ['enabled','page_enabled','menu_enabled','private_enabled','native_enabled','ticker_enabled'].forEach(function (key) { values[key] = fd.has(key) ? 1 : 0; });
        values.native_system_id = fd.get('native_system_id') || 0;
        values.ticker_interval = fd.get('ticker_interval') || 6;
        var msg = document.getElementById('cnf_settings_message');
        if (msg) msg.textContent = 'جارٍ الحفظ...';
        post('settings', values).then(function (result) {
            if (msg) msg.textContent = result.message || '';
            load();
        }).catch(function () { if (msg) msg.textContent = 'تعذر حفظ الإعدادات.'; });
    });
    root.addEventListener('click', function (event) {
        var edit = event.target.closest('[data-cnf-admin-edit]');
        if (edit) {
            try {
                var item = JSON.parse(decodeURIComponent(edit.getAttribute('data-cnf-admin-edit')));
                if (window.CNF) window.CNF.openComposer(item);
            } catch (e) {}
            return;
        }
        var moderate = event.target.closest('[data-cnf-moderate]');
        if (moderate) {
            var action = moderate.getAttribute('data-cnf-moderate');
            if (action === 'delete' && !window.confirm('هل تريد حذف هذا الإشعار؟')) return;
            moderate.disabled = true;
            post('moderate', { action: action, type: moderate.getAttribute('data-type'), id: moderate.getAttribute('data-id') })
                .then(function (result) { if (result.message) { moderate.title = result.message; } load(); })
                .catch(function () { moderate.disabled = false; });
        }
    });
    window.cnfAdminReload = load;
    load();
})();
