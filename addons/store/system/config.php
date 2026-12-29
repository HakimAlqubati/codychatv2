<?php
$load_addons = 'store';
require('../../../system/config_addons.php');
if (!storeAdminCan('view')) { die(); }
?>
<?php echo elementTitle('إدارة متجر الشات', 'loadLob(\'admin/setting_addons.php\');'); ?>
<link rel="stylesheet" type="text/css" href="addons/store/files/admin.css?v=1.9.2" />
<div id="cody-store-admin" class="page_full csa" dir="rtl">
  <div class="page_element">
    <div class="csa-head">
      <div><h2>إدارة متجر الشات</h2><p>إعدادات المتجر والباقات والطلبات والتكامل مع CodyChat 11</p></div>
      <button type="button" class="csa-refresh" id="csa-refresh">تحديث البيانات</button>
    </div>
    <div class="csa-tabs" id="csa-tabs">
      <button class="active" data-tab="dashboard">لوحة المعلومات</button>
      <button data-tab="store">صفحة المتجر والقائمة</button>
      <button data-tab="categories">التصنيفات</button>
      <button data-tab="packages">الباقات</button>
      <button data-tab="reorder">الترتيب</button>
      <button data-tab="design">تصميم المتجر</button>
      <button data-tab="payments">وسائل الدفع</button>
      <button data-tab="gifts">الإهداء والحدود</button>
      <button data-tab="permissions">صلاحيات الرتب</button>
      <button data-tab="orders">الطلبات والمبيعات</button>
      <button data-tab="integrations">ربط CodyChat</button>
      <button data-tab="logs">السجلات</button>
      <button data-tab="admins">الصلاحيات الإدارية</button>
    </div>
    <div id="csa-content" class="csa-content"><div class="csa-loading">جارٍ تحميل بيانات المتجر...</div></div>
    <div id="csa-toast" class="csa-toast" aria-live="polite"></div>
  </div>
</div>
<script data-cfasync="false" src="addons/store/files/theme.js?v=1.9.2"></script>
<script data-cfasync="false" src="addons/store/files/admin.js?v=1.9.2"></script>
