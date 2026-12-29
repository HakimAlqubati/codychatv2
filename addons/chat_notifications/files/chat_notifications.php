<?php
require_once dirname(__DIR__) . '/system/helpers.php';
$cnfSettings = cnf_settings();
$cnfSiteBase = rtrim((string)($setting['domain'] ?? ''), '/');
$cnfPageUrl = ($cnfSiteBase !== '' ? $cnfSiteBase : '') . '/addons/chat_notifications/page.php';
if (empty($cnfSettings['enabled']) || empty($cnfSettings['page_enabled']) || empty($cnfSettings['menu_enabled'])) return;
?>
<script data-cfasync="false">
(function () {
    'use strict';
    var pageUrl = <?php echo json_encode($cnfPageUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    function addMenu() {
        if (document.querySelector('.cnf-left-menu')) return;
        var icon = '<div title="إشعارات الشات" class="bhover left_menu_item cnf-left-menu" onclick="window.location.href=\'' + pageUrl + '\'"><div class="left_menu_icon"><i class="fa fa-bell leftmenui"></i></div></div>';
        document.querySelectorAll('[id="left_menu_content"]').forEach(function (target) { target.insertAdjacentHTML('beforeend', icon); });
        var mobile = document.getElementById('left_main_content');
        if (mobile) {
            var item = '<div class="fmenu_item bhover lmenu_item cnf-left-menu" onclick="window.location.href=\'' + pageUrl + '\'"><div class="fmenu_icon"><i class="fa fa-bell menui"></i></div><div class="fmenu_text">إشعارات الشات</div></div>';
            mobile.insertAdjacentHTML('beforeend', item);
        }
    }
    addMenu();
})();
</script>
