<?php
// Remove only the addon-owned integration block; preserve all other core edits.
$cnfRoot = dirname(__DIR__, 3);
$cnfHeadFile = $cnfRoot . '/control/head_load.php';
if (is_file($cnfHeadFile) && is_writable($cnfHeadFile)) {
    $cnfHeadContent = file_get_contents($cnfHeadFile);
    if ($cnfHeadContent !== false) {
        $cnfHeadContent = preg_replace('/\\n?<!-- CHAT_NOTIFICATIONS_GLOBAL_BEGIN -->.*?<!-- CHAT_NOTIFICATIONS_GLOBAL_END -->\\n?/s', '', $cnfHeadContent, 1);
        file_put_contents($cnfHeadFile, $cnfHeadContent, LOCK_EX);
    }
}
// Uploaded image files are preserved in /addons/chat_notifications/upload/ as a backup.
$mysqli->query('DROP TABLE IF EXISTS boom_chatnotif_log');
$mysqli->query('DROP TABLE IF EXISTS boom_chatnotif_reads');
$mysqli->query('DROP TABLE IF EXISTS boom_chatnotif_private_recipient');
$mysqli->query('DROP TABLE IF EXISTS boom_chatnotif_private');
$mysqli->query('DROP TABLE IF EXISTS boom_chatnotif_targets');
$mysqli->query('DROP TABLE IF EXISTS boom_chatnotif_announcements');
$mysqli->query('DROP TABLE IF EXISTS boom_chatnotif_settings');
?>
