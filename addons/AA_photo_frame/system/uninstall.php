<?php
/**
 * Complete data cleanup for AA_photo_frame on uninstall.
 * photo_frames is shared with APS Store, so its schema is intentionally kept
 * for compatibility while all frame assignments are cleared.
 */
if (!defined('BOOM')) {
    die();
}

global $mysqli;
if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
    return;
}

// Remove all user selections from the shared frame registry.
$frameTableCheck = $mysqli->query("SHOW TABLES LIKE 'photo_frames'");
if ($frameTableCheck) {
    $hasFrameTable = $frameTableCheck->num_rows > 0;
    $frameTableCheck->free();
    if ($hasFrameTable) {
        // APS Store is the only other component that shares this table.
        $storeAddon = function_exists('addonsDetails') ? addonsDetails('aps_store_gold') : array();
        if (!empty($storeAddon)) {
            $mysqli->query("DELETE FROM `photo_frames`");
        }
        else {
            $mysqli->query("DROP TABLE IF EXISTS `photo_frames`");
        }
    }
}

// Clear the legacy APS Store field, if the profile-store addon created it.
$userFrameColumn = $mysqli->query("SHOW COLUMNS FROM `boom_users` LIKE 'user_frame'");
if ($userFrameColumn) {
    $hasUserFrameColumn = $userFrameColumn->num_rows > 0;
    $userFrameColumn->free();
    if ($hasUserFrameColumn) {
        $changedUsers = $mysqli->query("SELECT `user_id` FROM `boom_users` WHERE `user_frame` <> ''");
        $mysqli->query("UPDATE `boom_users` SET `user_frame` = '' WHERE `user_frame` <> ''");
        if ($changedUsers && function_exists('redisUpdateUser')) {
            while ($changedUser = $changedUsers->fetch_assoc()) {
                redisUpdateUser((int)$changedUser['user_id']);
            }
        }
        if ($changedUsers) {
            $changedUsers->free();
        }
    }
}

// These tables are owned only by AA_photo_frame and are removed completely.
$mysqli->query("DROP TABLE IF EXISTS `photo_frame_rules`, `photo_frame_settings`");

// Delete every uploaded/default frame image, but keep the protected folder files.
$frameDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'frame' . DIRECTORY_SEPARATOR;
if (is_dir($frameDirectory) && !is_link($frameDirectory)) {
    $entries = @scandir($frameDirectory);
    if (is_array($entries)) {
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (!preg_match('/\A[A-Za-z0-9_-]{1,80}\.(?:png|jpe?g|gif|webp)\z/i', $entry)) {
                continue;
            }
            $path = $frameDirectory . $entry;
            if (is_file($path) && !is_link($path)) {
                @unlink($path);
            }
        }
    }
}

// Remove the single legacy APS Store frame asset that was previously copied
// into this engine during migration. It is not used by the other store features.
$legacyStoreFrame = BOOM_PATH . '/addons/aps_store_gold/files/frame/f13.webp';
if (is_file($legacyStoreFrame) && !is_link($legacyStoreFrame)) {
    @unlink($legacyStoreFrame);
}
?>
