<?php
if (!defined('BOOM')) { die(); }
if (!isset($mysqli) || !($mysqli instanceof mysqli)) { die(); }

// Remove only reports and notifications owned by this add-on.
$mysqli->query("DELETE FROM `boom_report` WHERE `report_type`=6 AND EXISTS (SELECT 1 FROM `boom_confession_chair_questions` q INNER JOIN `boom_confession_chair_sessions` s ON s.session_id=q.session_id WHERE q.question_id=boom_report.report_post AND s.user_id=boom_report.report_target)");
$mysqli->query("DELETE FROM `boom_notification` WHERE `notify_source`='confession_chair' AND `notify_class`='ccchair-native-notification'");

$mysqli->query("DROP TABLE IF EXISTS `boom_confession_chair_seen`");
$mysqli->query("DROP TABLE IF EXISTS `boom_confession_chair_likes`");
$mysqli->query("DROP TABLE IF EXISTS `boom_confession_chair_logs`");
$mysqli->query("DROP TABLE IF EXISTS `boom_confession_chair_managers`");
$mysqli->query("DROP TABLE IF EXISTS `boom_confession_chair_questions`");
$mysqli->query("DROP TABLE IF EXISTS `boom_confession_chair_sessions`");
$mysqli->query("DROP TABLE IF EXISTS `boom_confession_chair_settings`");

foreach (array('frames'=>'frame_*.*','backgrounds'=>'bg_*.*') as $folder=>$pattern) {
    $dir = BOOM_PATH . '/addons/confession_chair/files/' . $folder;
    if (is_dir($dir)) {
        foreach (glob($dir . '/' . $pattern) as $asset) {
            if (is_file($asset) && !is_link($asset)) { @unlink($asset); }
        }
    }
}
?>
