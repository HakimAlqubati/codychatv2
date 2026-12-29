<?php
$load_addons = 'Stories_Diaries';
require_once dirname(__DIR__, 3) . '/system/config_addons.php';
require_once dirname(__DIR__) . '/system/addons_function.php';
if (!sd_is_enabled()) {
    echo '<div style="padding:24px;text-align:center;color:#6b7280">إضافة اليوميات والقصص معطلة حالياً.</div>';
    exit;
}
$config = sd_config();
$canStories = !empty($config['general']['stories_enabled']) && sd_rank_can('story_view');
$canDiaries = !empty($config['general']['diaries_enabled']) && sd_rank_can('diary_view');
if (!$canStories && !$canDiaries) {
    echo '<div style="padding:24px;text-align:center;color:#6b7280">ليست لديك صلاحية مشاهدة هذا القسم.</div>';
    exit;
}
include __DIR__ . '/views/app.php';
?>
<script data-cfasync="false" src="addons/Stories_Diaries/files/assets/js/app.js?v=1.1.2"></script>
<script data-cfasync="false">if (window.StoriesDiaries) { window.StoriesDiaries.init(); }</script>
