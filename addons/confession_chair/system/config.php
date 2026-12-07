<?php
$load_addons = 'confession_chair';
require_once __DIR__ . '/../../../system/config_addons.php';
if (!canManageAddons()) { die(); }
?>
<?php echo elementTitle('إعدادات كرسي الاعتراف'); ?>
<div class="page_full"><div class="page_element">
  <div class="config_section"><div class="setting_element">
    <p class="label">إدارة إضافة كرسي الاعتراف</p>
    <p class="sub_text">إعدادات الجلسات والصلاحيات والإشعارات والإطار والخلفية متاحة داخل لوحة الإضافة.</p>
    <button type="button" class="reg_button theme_btn" onclick="loadLob('addons/confession_chair/system/page.php');"><i class="fa fa-gavel"></i> فتح لوحة كرسي الاعتراف</button>
  </div></div>
</div></div>
