<?php
if (!defined('BOOM')) die();
global $mysqli;

// Remove only tables owned by Royal Throne. This addon does not write to shared
// user profile or chat tables; its user-facing role assignments live in boom_rt_roles.
$tables = array(
    'boom_rt_events', 'boom_rt_entry_log', 'boom_rt_king_state', 'boom_rt_results',
    'boom_rt_awards', 'boom_rt_assets', 'boom_rt_roles', 'boom_rt_admin_log', 'boom_rt_settings'
);
foreach ($tables as $table) {
    if (preg_match('/\\Aboom_rt_[a-z_]+\\z/D', $table)) {
        $mysqli->query("DROP TABLE IF EXISTS `$table`");
    }
}

// Remove only uploaded crown icons/frames within the addon's own asset directory.
$assetDir = realpath(__DIR__ . '/../files/assets');
$baseDir = realpath(__DIR__ . '/../files');
if ($assetDir && $baseDir && strpos($assetDir, $baseDir . DIRECTORY_SEPARATOR) === 0 && is_dir($assetDir)) {
    foreach (glob($assetDir . DIRECTORY_SEPARATOR . '*') ?: array() as $asset) {
        if (is_file($asset) && !is_link($asset) && preg_match('/\\Art_(king|minister|prince)_(icon|frame)_\\d+_[a-f0-9]+\\.(jpg|jpeg|png|webp)\\z/i', basename($asset))) {
            @unlink($asset);
        }
    }
    @rmdir($assetDir);
}
if (function_exists('redisUpdateAddons')) redisUpdateAddons('royal_throne');
?>
