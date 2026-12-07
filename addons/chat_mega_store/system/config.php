<?php
$load_addons = 'chat_mega_store';
require_once __DIR__ . '/../../../system/config_addons.php';
require_once __DIR__ . '/addons_function.php';
if (!megaStoreIsAdmin()) { die(); }
?>
<?php echo elementTitle('إدارة متجر الشات العملاق'); ?>
<div class="page_full"><div class="page_element">
  <div class="setting_element">
    <p class="label">متجر الشات العملاق</p>
    <p class="sub_text">إدارة الأقسام والخدمات والأسعار والوسائط ومشتريات الأعضاء.</p>
    <button type="button" class="reg_button theme_btn" onclick="openMegaStoreAdmin();"><i class="fa fa-store"></i> فتح لوحة إدارة المتجر</button>
  </div>
</div></div>
