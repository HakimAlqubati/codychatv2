<?php
$load_addons = 'chat_mega_store';
require_once __DIR__ . '/../../../system/config_addons.php';
require_once __DIR__ . '/addons_function.php';
if (!megaStoreIsAdmin()) {
    echo '<div class="page_full"><div class="page_element"><div class="mega-store-empty">هذه الصفحة متاحة لمالك الشات فقط.</div></div></div>';
    exit;
}
?>
<div class="page_full mega-store-page mega-store-admin-page">
  <div class="page_element">
    <div id="mega-store-admin-root" class="mega-store-root">
      <div class="mega-store-loading"><i class="fa fa-circle-notch fa-spin"></i><span>جارٍ تحميل لوحة إدارة المتجر...</span></div>
    </div>
  </div>
</div>
