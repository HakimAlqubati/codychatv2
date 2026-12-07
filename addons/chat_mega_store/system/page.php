<?php
$load_addons = 'chat_mega_store';
require_once __DIR__ . '/../../../system/config_addons.php';
require_once __DIR__ . '/addons_function.php';
$megaStoreSettings = megaStoreSettings();
if (!megaStoreCanView()) { http_response_code(403); echo '<div class="page_full"><div class="page_element"><div class="mega-store-empty">ليس لديك صلاحية مشاهدة المتجر.</div></div></div>'; exit; }
if (empty($megaStoreSettings['enabled']) && !megaStoreIsAdmin()) {
    echo '<div class="page_full"><div class="page_element"><div class="mega-store-empty">المتجر متوقف حالياً.</div></div></div>';
    exit;
}
?>
<div class="page_full mega-store-page">
  <div class="page_element">
    <div id="mega-store-root" class="mega-store-root">
      <div class="mega-store-loading"><i class="fa fa-circle-notch fa-spin"></i><span>جارٍ فتح المتجر...</span></div>
    </div>
  </div>
</div>
