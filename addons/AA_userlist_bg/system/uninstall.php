<?php
/**
 * Complete data cleanup for AA_userlist_bg on uninstall.
 * All tables and image files below belong exclusively to this addon.
 */
if (!defined('BOOM')) {
    die();
}

global $mysqli;
if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
    return;
}

// Drop both the current schema and the legacy personal-background table.
$mysqli->query("DROP TABLE IF EXISTS
    `userlist_bg_active`,
    `userlist_bg_owned`,
    `userlist_bg_rank`,
    `userlist_bg_assets`,
    `userlist_bg`");

// Remove every background image uploaded by this addon.
$backgroundDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'background' . DIRECTORY_SEPARATOR;
if (is_dir($backgroundDirectory) && !is_link($backgroundDirectory)) {
    $entries = @scandir($backgroundDirectory);
    if (is_array($entries)) {
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (!preg_match('/\Aulbg_[0-9]+_[0-9]+(?:_[0-9]+)?\.(?:jpg|jpeg|png|gif|webp)\z/i', $entry)) {
                continue;
            }
            $path = $backgroundDirectory . $entry;
            if (is_file($path) && !is_link($path)) {
                @unlink($path);
            }
        }
    }
}
?>
