<?php
require_once dirname(__DIR__) . '/system/helpers.php';
$cnfGlobalSettings = cnf_settings();
$cnfGlobalItems = (!empty($cnfGlobalSettings['enabled']) && !empty($cnfGlobalSettings['ticker_enabled'])) ? cnf_load_ticker(12) : array();
if (empty($cnfGlobalItems)) return;
$cnfGlobalJson = json_encode($cnfGlobalItems, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$cnfGlobalInterval = max(3, min(30, (int)$cnfGlobalSettings['ticker_interval']));
$cnfGlobalBase = rtrim((string)($setting['domain'] ?? ''), '/') . '/';
?>
<link rel="stylesheet" href="<?php echo cnf_h($cnfGlobalBase . 'addons/chat_notifications/files/style.css?v=1.0.0'); ?>">
<script data-cfasync="false">
(function () {
    'use strict';
    var items = <?php echo $cnfGlobalJson ?: '[]'; ?>;
    var interval = <?php echo (int)$cnfGlobalInterval; ?> * 1000;
    function addTicker() {
        if (!items.length || document.getElementById('cnf_global_ticker')) return;
        var wrap = document.createElement('div');
        wrap.id = 'cnf_global_ticker';
        wrap.className = 'cnf-ticker';
        var track = document.createElement('div');
        track.className = 'cnf-ticker-track';
        var text = document.createElement('span');
        text.className = 'cnf-ticker-text';
        track.appendChild(text);
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'cnf-ticker-close';
        close.setAttribute('aria-label', 'إغلاق');
        close.textContent = '×';
        close.addEventListener('click', function () { wrap.remove(); });
        wrap.appendChild(track);
        wrap.appendChild(close);
        document.body.appendChild(wrap);
        var current = 0;
        function showItem() {
            var item = items[current % items.length];
            text.style.animation = 'none';
            text.textContent = (item.title || '') + ((item.body || '').trim() ? ' — ' + item.body : '');
            void text.offsetWidth;
            text.style.animation = 'cnf-ticker-scroll ' + (interval / 1000) + 's linear infinite';
            current++;
        }
        showItem();
        if (items.length > 1) window.setInterval(showItem, interval);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', addTicker);
    else addTicker();
})();
</script>
