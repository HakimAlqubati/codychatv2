<?php
if(!defined('BOOM') || !defined('BOOM_PATH') || !isset($mysqli)){
    die();
}
if(!boomRank(100)){
    die();
}
require_once __DIR__ . '/integration.php';
require_once __DIR__ . '/helpers.php';

$integration = mvApplyIntegration();
if(empty($integration['ok'])){
    die('تعذر تثبيت إضافة مظهر الأعضاء: ' . htmlspecialchars($integration['message'] ?? 'فشل ربط ملفات CodyChat.', ENT_QUOTES, 'UTF-8'));
}

$tableCheck = $mysqli->query("SHOW TABLES LIKE 'boom_member_visuals'");
$tableExisted = ($tableCheck && $tableCheck->num_rows > 0);
$createTable = "CREATE TABLE IF NOT EXISTS `boom_member_visuals` (
    `visual_id` int(11) NOT NULL AUTO_INCREMENT,
    `visual_type` varchar(24) NOT NULL,
    `visual_name` varchar(255) NOT NULL DEFAULT '',
    `visual_file` varchar(255) NOT NULL DEFAULT '',
    `target_rank` smallint(5) NOT NULL DEFAULT 0,
    `places` mediumtext DEFAULT NULL,
    `sizes` mediumtext DEFAULT NULL,
    `settings` mediumtext DEFAULT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 0,
    `created_at` int(11) NOT NULL DEFAULT 0,
    `updated_at` int(11) NOT NULL DEFAULT 0,
    PRIMARY KEY (`visual_id`),
    KEY `visual_type_rank_active` (`visual_type`,`target_rank`,`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
if(!$mysqli->query($createTable)){
    if(empty($integration['existing'])){
        mvRestoreIntegration($integration['manifest']);
    }
    die('تعذر إنشاء جدول بيانات الإضافة: ' . htmlspecialchars($mysqli->error, ENT_QUOTES, 'UTF-8'));
}
// Ensure the bundled frame and color texture exist in the existing library table.
if(!mvEnsureBundledAssets($mysqli)){
    if(empty($integration['existing'])){
        if(!$tableExisted){ $mysqli->query("DROP TABLE IF EXISTS `boom_member_visuals`"); }
        mvRestoreIntegration($integration['manifest']);
    }
    die('تعذر إضافة الإطار والخامة المرفقين إلى المكتبة.');
}
if(empty($integration['existing']) && !mvSaveIntegrationManifest($integration['manifest'])){
    if(!$tableExisted){
        $mysqli->query("DROP TABLE IF EXISTS `boom_member_visuals`");
    }
    mvRestoreIntegration($integration['manifest']);
    die('تعذر حفظ سجل دمج الإضافة. تحقق من صلاحيات الكتابة في مجلد الإضافة.');
}

$ad = array(
    'name' => 'member_visuals',
    'access' => 100,
);
?>
