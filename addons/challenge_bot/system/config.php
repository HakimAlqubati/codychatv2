<?php
$load_addons = 'challenge_bot';
require dirname(__DIR__, 3) . '/system/config_addons.php';
require_once __DIR__ . '/addons_function.php';
cb_ensure_schema();
if (!cb_can_operate()) {
    echo '<div class="page_element"><div class="notice">إدارة بوت المسابقة متاحة للمالك أو للمفوضين المعتمدين.</div></div>';
    return;
}
$adminUrl = defined('BOOM_DOMAIN') ? rtrim(BOOM_DOMAIN, '/') . '/addons/challenge_bot/admin.php' : '../admin.php';
echo '<div class="page_element"><div class="setting_element"><div class="setting_title">بوت المسابقة الآلي</div><p>إعدادات البوت والأسئلة والمكافآت تُدار من لوحة بوت المسابقة.</p><a class="default_btn" target="_blank" rel="noopener" href="' . htmlspecialchars($adminUrl, ENT_QUOTES, 'UTF-8') . '">فتح لوحة إدارة بوت المسابقة</a></div></div>';
?>
