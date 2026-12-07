(function(){
    if (window.CodyNewsManagerLoaded) return;
    window.CodyNewsManagerLoaded = true;
    window.cnmOpenEditNews = function(id){
        $.post('addons/chat_news_manager/system/edit.php', {id:id}, function(html){
            if (html) showModal(html, 520);
        });
    };
    window.cnmSortNews = function(){
        var host = document.getElementById('container_news');
        if (!host) return;
        var cards = Array.prototype.slice.call(host.querySelectorAll('.news_box[id^="boom_news"]'));
        cards.sort(function(a,b){
            var ap = parseInt(a.getAttribute('data-cnm-pinned') || '0', 10);
            var bp = parseInt(b.getAttribute('data-cnm-pinned') || '0', 10);
            if (ap !== bp) return bp - ap;
            if (ap && bp) return parseInt(b.getAttribute('data-cnm-pinned-at') || '0', 10) - parseInt(a.getAttribute('data-cnm-pinned-at') || '0', 10);
            return parseInt(b.getAttribute('data-cnm-date') || '0', 10) - parseInt(a.getAttribute('data-cnm-date') || '0', 10);
        });
        cards.forEach(function(card){ host.appendChild(card); });
    };
    window.cnmCollapsePinnedNews = function(root){
        root = root || document;
        var cards = root.querySelectorAll('.cnm-news-is-pinned');
        Array.prototype.forEach.call(cards, function(card){
            var body = card.querySelector('.cnm-news-collapsible');
            var button = card.querySelector('.cnm-news-expand');
            if (body) body.classList.add('cnm-collapsed');
            if (button) {
                button.setAttribute('aria-expanded', 'false');
                button.setAttribute('title', 'عرض الخبر');
                var icon = button.querySelector('i');
                if (icon) icon.className = 'fa fa-plus';
            }
        });
    };
    window.cnmTogglePinnedBody = function(button){
        var id = button.getAttribute('data-target');
        var body = document.getElementById(id);
        if (!body) return;
        var open = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', open ? 'false' : 'true');
        body.classList.toggle('cnm-collapsed', open);
        var icon = button.querySelector('i');
        if (icon) { icon.className = open ? 'fa fa-plus' : 'fa fa-minus'; }
        button.setAttribute('title', open ? 'عرض الخبر' : 'طي الخبر');
    };
    window.cnmToggleCommentReactions = function(button){
        var palette = button.parentNode.querySelector('.cnm-reaction-palette');
        if (palette) palette.style.display = palette.style.display === 'flex' ? 'none' : 'flex';
    };
    window.cnmShowCommentReply = function(button){
        var box = button.closest('.reply_item').querySelector('.cnm-inline-reply');
        if (!box) return;
        var opening = box.style.display === 'none' || box.style.display === '';
        box.style.display = opening ? 'block' : 'none';
        if (opening) { var input = box.querySelector('input[type=text]'); if (input) input.focus(); }
    };
})();
