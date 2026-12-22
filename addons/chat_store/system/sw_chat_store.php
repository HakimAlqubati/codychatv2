<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
if (!boomAllow($addons['addons_access'] ?? ($data['addons_access'] ?? 0))) { die(); }
require_once __DIR__ . '/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
?>
<div class="pad10" id="csNativeStorePage">
  <div class="bold" style="font-size:17px;margin-bottom:8px"><?php echo csStoreH(csStoreGetMeta('store_title','متجر الخدمات')); ?></div>
  <div class="sub_text" style="margin-bottom:10px">الأقسام والباقات والمشتريات ضمن متجر واحد.</div>
  <?php require __DIR__ . '/services_view.php'; ?>
</div>
