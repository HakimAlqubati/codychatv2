(function () {
    'use strict';
    var list = document.getElementById('cnf_feed');
    if (!list) return;
    var api = 'system/api.php';
    var tokenInput = document.getElementById('cnf_page_token');
    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[ch];
        });
    }
    function dateText(ts) {
        if (!ts) return '';
        try { return new Date(parseInt(ts, 10) * 1000).toLocaleString(); } catch (e) { return ''; }
    }
    function cardHtml(item) {
        var unread = !parseInt(item.read_at || 0, 10);
        var typeLabel = item.feed_type === 'private' ? '<span class="cnf-pill">خاص</span>' : '';
        var readAction = unread ? '<button class="cnf-small-button" data-cnf-read="' + escapeHtml(item.feed_type) + '" data-id="' + parseInt(item.id, 10) + '">تحديد كمقروء</button>' : '<span class="cnf-pill">تمت القراءة</span>';
        var image = item.image_path ? '<img class="cnf-card-image" loading="lazy" src="system/image.php?type=' + encodeURIComponent(item.feed_type) + '&id=' + parseInt(item.id, 10) + '" alt="">' : '';
        var body = escapeHtml(item.body || '').replace(/\n/g, '<br>');
        return '<article class="cnf-card ' + (unread ? 'cnf-unread' : '') + '" data-type="' + escapeHtml(item.feed_type) + '" data-id="' + parseInt(item.id, 10) + '">' +
            '<div class="cnf-card-head"><div><h2 class="cnf-card-title">' + escapeHtml(item.title) + '</h2><div class="cnf-card-meta"><span>' + escapeHtml(item.sender_name || '') + '</span><span>•</span><time>' + escapeHtml(dateText(item.created_at)) + '</time>' + typeLabel + '</div></div></div>' +
            '<div class="cnf-card-body">' + body + '</div>' + image +
            '<div class="cnf-card-foot"><span></span><div class="cnf-row-actions">' + readAction + '</div></div></article>';
    }
    function render(feed) {
        if (!feed || !feed.length) {
            list.innerHTML = '<div class="cnf-empty">لا توجد إشعارات</div>';
            return;
        }
        list.innerHTML = feed.map(cardHtml).join('');
    }
    function load() {
        fetch(api + '?op=list&_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (data) { if (data.ok) render(data.feed || []); })
            .catch(function () {});
    }
    list.addEventListener('click', function (event) {
        var readButton = event.target.closest('[data-cnf-read]');
        if (readButton) {
            var fd = new FormData();
            fd.append('op', 'read');
            fd.append('type', readButton.getAttribute('data-cnf-read'));
            fd.append('id', readButton.getAttribute('data-id'));
            fd.append('cnf_token', tokenInput ? tokenInput.value : '');
            readButton.disabled = true;
            fetch(api, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function () { load(); }).catch(function () { readButton.disabled = false; });
            return;
        }
    });
    window.cnfReloadFeed = load;
    // Initial feed is rendered by PHP; refresh in the background without reloading the page.
    setInterval(function () {
        var modal = document.getElementById('cnf_compose_modal');
        if (!modal || !modal.classList.contains('cnf-open')) load();
    }, 25000);
})();
