(function(){
    if (window.CodyNewsManagerLoaded) return;
    window.CodyNewsManagerLoaded = true;

    window.cnmOpenEditNews = function(id){
        $.post('addons/chat_news_manager/system/edit.php', {id:id, token:utk}, function(html){
            if (html) showModal(html, 520);
            else callError(system.error);
        }).fail(function(){ callError(system.error); });
    };

    window.cnmSortNews = function(){
        var host = document.getElementById('container_news');
        if (!host) return;
        var cards = Array.prototype.slice.call(host.querySelectorAll('.news_box[id^="boom_news"]'));
        cards.sort(function(a,b){
            var ap = parseInt(a.getAttribute('data-cnm-pinned') || '0', 10);
            var bp = parseInt(b.getAttribute('data-cnm-pinned') || '0', 10);
            if (ap !== bp) return bp - ap;
            var at = parseInt(a.getAttribute('data-cnm-pinned-at') || '0', 10);
            var bt = parseInt(b.getAttribute('data-cnm-pinned-at') || '0', 10);
            if (at !== bt) return bt - at;
            return parseInt(b.getAttribute('data-cnm-date') || '0', 10) - parseInt(a.getAttribute('data-cnm-date') || '0', 10);
        });
        var current = Array.prototype.slice.call(host.querySelectorAll('.news_box[id^="boom_news"]'));
        for (var i = 0; i < cards.length; i++) {
            if (current[i] !== cards[i]) {
                host.insertBefore(cards[i], current[i] || null);
                current = Array.prototype.slice.call(host.querySelectorAll('.news_box[id^="boom_news"]'));
            }
        }
    };

    window.cnmCollapsePinnedNews = function(root){
        root = root || document;
        root.querySelectorAll('.cnm-news-is-pinned').forEach(function(card){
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
        var body = document.getElementById(button.getAttribute('data-target'));
        if (!body) return;
        var opening = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', opening ? 'true' : 'false');
        body.classList.toggle('cnm-collapsed', !opening);
        var icon = button.querySelector('i');
        if (icon) icon.className = opening ? 'fa fa-minus' : 'fa fa-plus';
        button.setAttribute('title', opening ? 'طي الخبر' : 'عرض الخبر');
    };

    function closeReactionPalettes(except){
        document.querySelectorAll('.cnm-reaction-palette:not([hidden])').forEach(function(palette){
            if (except && (palette === except || palette.contains(except))) return;
            palette.hidden = true;
            var trigger = palette.parentElement && palette.parentElement.querySelector('.cnm-reaction-trigger');
            if (trigger) trigger.setAttribute('aria-expanded','false');
        });
    }
    window.cnmToggleCommentReactions = function(button, event){
        if (event && event.stopPropagation) event.stopPropagation();
        var holder = button.closest('.cnm-comment-reactions');
        if (!holder) return;
        var palette = holder.querySelector('.cnm-reaction-palette');
        if (!palette) return;
        var opening = palette.hidden;
        closeReactionPalettes(palette);
        palette.hidden = !opening;
        button.setAttribute('aria-expanded', opening ? 'true' : 'false');
    };

    window.cnmShowCommentReply = function(button, event){
        if (event && event.stopPropagation) event.stopPropagation();
        var card = button.closest('.cnm-comment-card');
        if (!card) return;
        var box = card.querySelector('.cnm-inline-reply');
        if (!box) return;
        var opening = box.hidden;
        box.hidden = !opening;
        if (opening) {
            var input = box.querySelector('input[type="text"]');
            if (input) input.focus();
        }
    };

    // Close reaction picker on outside tap. It is absolutely positioned, so it never reflows the card.
    document.addEventListener('click', function(event){
        if (!event.target.closest('.cnm-comment-reactions')) closeReactionPalettes();
    });
    // Close the picker immediately after clicking an option; the server response then refreshes the icon and counts.
    document.addEventListener('click', function(event){
        var option = event.target.closest('.cnm-reaction-option');
        if (!option) return;
        var holder = option.closest('.cnm-comment-reactions');
        if (!holder) return;
        var palette = holder.querySelector('.cnm-reaction-palette');
        var trigger = holder.querySelector('.cnm-reaction-trigger');
        if (palette) palette.hidden = true;
        if (trigger) trigger.setAttribute('aria-expanded','false');
    }, true);

    function watchNewsPage(){
        if (typeof MutationObserver === 'undefined' || !document.body) return;
        var activeContainer = null;
        var cardObserver = null;
        var pageObserver = new MutationObserver(function(){
            var nextContainer = document.getElementById('container_news');
            if (nextContainer === activeContainer) return;
            if (cardObserver) { cardObserver.disconnect(); cardObserver = null; }
            activeContainer = nextContainer;
            if (!activeContainer) return;
            // A newly opened news page starts with pinned entries collapsed.
            cnmSortNews();
            cnmCollapsePinnedNews(activeContainer);
            cardObserver = new MutationObserver(function(){ cnmSortNews(); });
            cardObserver.observe(activeContainer, {childList:true});
        });
        pageObserver.observe(document.body, {childList:true, subtree:true});
        var initial = document.getElementById('container_news');
        if (initial) {
            activeContainer = initial;
            cnmSortNews();
            cnmCollapsePinnedNews(initial);
            cardObserver = new MutationObserver(function(){ cnmSortNews(); });
            cardObserver.observe(initial, {childList:true});
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watchNewsPage, {once:true});
    else watchNewsPage();
})();
