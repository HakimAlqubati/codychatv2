<?php
if (!defined('BOOM')) { die(); }

// Release every affected member before removing the add-on-owned prison room.
$jailRoom = 0;
$settingsResult = $mysqli->query("SELECT jail_room_id FROM boom_fp_settings WHERE id = 1 LIMIT 1");
if ($settingsResult && $settingsResult->num_rows > 0) {
    $jailRoom = (int)$settingsResult->fetch_assoc()['jail_room_id'];
}
if ($jailRoom > 0) {
    $now = time();
    $stmt = $mysqli->prepare("UPDATE boom_users SET user_roomid = 1, user_role = 0, room_mute = 0, user_move = ?, last_action = ?, user_action = user_action + 1 WHERE user_roomid = ?");
    if ($stmt) {
        $stmt->bind_param('iii', $now, $now, $jailRoom);
        $stmt->execute();
        $stmt->close();
    }
    $mysqli->query("DELETE FROM boom_room_action WHERE action_room = '" . (int)$jailRoom . "'");
    $mysqli->query("DELETE FROM boom_room_staff WHERE room_id = '" . (int)$jailRoom . "'");

    // This narrowly-scoped flag allows only the add-on uninstall to pass the normal room protection.
    $GLOBALS['fp_jail_uninstalling'] = true;
    if (function_exists('deleteRoom')) {
        deleteRoom($jailRoom);
    }
    unset($GLOBALS['fp_jail_uninstalling']);

    // Safety cleanup if the core room helper was unavailable or failed.
    $roomCheck = $mysqli->query("SELECT room_icon FROM boom_rooms WHERE room_id = '" . (int)$jailRoom . "' LIMIT 1");
    if ($roomCheck && $roomCheck->num_rows > 0) {
        $roomData = $roomCheck->fetch_assoc();
        if (!empty($roomData['room_icon']) && function_exists('unlinkRoomIcon')) {
            unlinkRoomIcon($roomData['room_icon']);
        }
        $mysqli->query("DELETE FROM boom_rooms WHERE room_id = '" . (int)$jailRoom . "'");
        $mysqli->query("DELETE FROM boom_chat WHERE post_roomid = '" . (int)$jailRoom . "'");
        $mysqli->query("DELETE FROM boom_room_action WHERE action_room = '" . (int)$jailRoom . "'");
        $mysqli->query("DELETE FROM boom_room_staff WHERE room_id = '" . (int)$jailRoom . "'");
        $mysqli->query("DELETE FROM boom_console WHERE room = '" . (int)$jailRoom . "'");
    }
}

// Restore only legacy native CodyChat bans that were explicitly marked by the old fingerprint add-on.
$legacyCemeteryUsers = array();
$legacyCemeteryRows = $mysqli->query("SELECT DISTINCT ban_user FROM boom_permabanned WHERE ban_date = 0 AND ban_user > 0");
if ($legacyCemeteryRows) {
    while ($legacyCemeteryRow = $legacyCemeteryRows->fetch_assoc()) { $legacyCemeteryUsers[] = (int)$legacyCemeteryRow['ban_user']; }
}
foreach (array_unique($legacyCemeteryUsers) as $legacyUserId) {
    $legacyUser = function_exists('userDetails') ? userDetails($legacyUserId) : array();
    if (!empty($legacyUser) && function_exists('systemUnban')) {
        systemUnban($legacyUser);
    } else {
        $legacyUserId = (int)$legacyUserId;
        $mysqli->query("UPDATE boom_users SET user_banned = 0, ban_msg = '', user_action = user_action + 1 WHERE user_id = '$legacyUserId'");
        $mysqli->query("DELETE FROM boom_banned WHERE ban_user = '$legacyUserId'");
        if (function_exists('redisUpdateUser')) { redisUpdateUser($legacyUserId); }
    }
}

// Delete every add-on-owned sanction, exception and audit record: reinstall starts clean.
$mysqli->query("DROP TABLE IF EXISTS boom_fp_exceptions");
$mysqli->query("DROP TABLE IF EXISTS boom_fp_vpn_log");
$mysqli->query("DROP TABLE IF EXISTS boom_fp_history");
$mysqli->query("DROP TABLE IF EXISTS boom_fp_jail");
$mysqli->query("DROP TABLE IF EXISTS boom_fp_settings");
$mysqli->query("DROP TABLE IF EXISTS boom_permabanned");

// Capture only accounts with add-on fingerprints, so uninstall can invalidate those cached profiles only.
$fingerprintCacheIds = array();
$fingerprintColumnsReady = array();
foreach (array('parmakizi', 'parmakizi_legacy', 'parmakizi_device') as $fingerprintColumn) {
    $columnCheck = $mysqli->query("SHOW COLUMNS FROM boom_users LIKE '" . $mysqli->real_escape_string($fingerprintColumn) . "'");
    if ($columnCheck && $columnCheck->num_rows > 0) { $fingerprintColumnsReady[] = $fingerprintColumn; }
}
if (!empty($fingerprintColumnsReady)) {
    $hasAnyFingerprint = array();
    foreach ($fingerprintColumnsReady as $fingerprintColumn) { $hasAnyFingerprint[] = "(`" . $fingerprintColumn . "` IS NOT NULL AND `" . $fingerprintColumn . "` <> '')"; }
    $cachedUsers = $mysqli->query("SELECT user_id FROM boom_users WHERE " . implode(' OR ', $hasAnyFingerprint));
    if ($cachedUsers) { while ($cachedUser = $cachedUsers->fetch_assoc()) { $fingerprintCacheIds[] = (int)$cachedUser['user_id']; } }
}

// Remove only the fingerprint columns owned by this add-on; leave CodyChat's native bans and moderation data untouched.
foreach (array('parmakizi', 'parmakizi_legacy', 'parmakizi_device') as $fingerprintColumn) {
    $column = $mysqli->query("SHOW COLUMNS FROM boom_users LIKE '" . $mysqli->real_escape_string($fingerprintColumn) . "'");
    if ($column && $column->num_rows > 0) {
        $mysqli->query("ALTER TABLE boom_users DROP COLUMN `" . $fingerprintColumn . "`");
    }
}

// Invalidate only cache entries belonging to accounts that held fingerprint data.
if (function_exists('redisUpdateUser')) {
    foreach (array_unique($fingerprintCacheIds) as $fingerprintUserId) { redisUpdateUser($fingerprintUserId); }
}
if (function_exists('redisUpdateRoom')) { redisUpdateRoom(1); }
?>
