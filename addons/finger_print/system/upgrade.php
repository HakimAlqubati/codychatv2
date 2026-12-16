<?php
$load_addons = 'finger_print';
require_once('../../../system/config_addons.php');
if (!boomAllow(100)) { echo '0'; exit; }

// Re-run the idempotent installer so existing installations of the original
// fingerprint add-on receive the new jail, history, VPN and exception tables
// without deleting their existing cemetery records.
ob_start();
require(__DIR__ . '/install.php');
ob_end_clean();
$mysqli->query("UPDATE `boom_addons` SET `addons_access` = 100 WHERE `addons` = 'finger_print'");

// One-time safety recovery: an owner account (rank 100) incorrectly moved by an
// earlier fingerprint-jail build is returned to the main room during this explicit upgrade.
// Rank 100 is excluded from all future fingerprint jail/cemetery enforcement.
$ownerJailSettings = $mysqli->query("SELECT jail_room_id FROM boom_fp_settings WHERE id = 1 LIMIT 1");
if ($ownerJailSettings && $ownerJailSettings->num_rows > 0) {
    $ownerJailRoomId = (int)$ownerJailSettings->fetch_assoc()['jail_room_id'];
    if ($ownerJailRoomId > 0) {
        $ownerNow = time();
        $restoreOwner = $mysqli->prepare("UPDATE boom_users SET user_roomid = 1, user_role = 0, room_mute = 0, user_move = ?, last_action = ?, user_action = user_action + 1 WHERE user_rank = 100 AND user_roomid = ?");
        if ($restoreOwner) {
            $restoreOwner->bind_param('iii', $ownerNow, $ownerNow, $ownerJailRoomId);
            $restoreOwner->execute();
            $restoreOwner->close();
        }
    }
}

$requiredTables = array('boom_fp_settings','boom_fp_jail','boom_fp_history','boom_fp_vpn_log','boom_fp_exceptions','boom_permabanned');
$allReady = true;
foreach ($requiredTables as $table) {
    $safeTable = $mysqli->real_escape_string($table);
    $check = $mysqli->query("SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '$safeTable'");
    if (!$check || (int)$check->fetch_assoc()['c'] < 1) { $allReady = false; break; }
}
$column = $mysqli->query("SHOW COLUMNS FROM boom_users LIKE 'parmakizi'");
if (!$column || $column->num_rows < 1) { $allReady = false; }
$legacyFingerprintColumn = $mysqli->query("SHOW COLUMNS FROM boom_users LIKE 'parmakizi_legacy'");
if (!$legacyFingerprintColumn || $legacyFingerprintColumn->num_rows < 1) { $allReady = false; }
$deviceFingerprintColumn = $mysqli->query("SHOW COLUMNS FROM boom_users LIKE 'parmakizi_device'");
if (!$deviceFingerprintColumn || $deviceFingerprintColumn->num_rows < 1) { $allReady = false; }
$cemeteryExpiry = $mysqli->query("SHOW COLUMNS FROM boom_permabanned LIKE 'expires_at'");
if (!$cemeteryExpiry || $cemeteryExpiry->num_rows < 1) { $allReady = false; }
foreach (array('jail_restrictions','jail_allowed_admin_ranks','jail_show_members','jail_show_chat','rank_permissions') as $settingsColumn) {
    $columnCheck = $mysqli->query("SHOW COLUMNS FROM boom_fp_settings LIKE '" . $mysqli->real_escape_string($settingsColumn) . "'");
    if (!$columnCheck || $columnCheck->num_rows < 1) { $allReady = false; }
}
$room = $mysqli->query("SELECT jail_room_id FROM boom_fp_settings WHERE id = 1 LIMIT 1");
if (!$room || $room->num_rows < 1 || (int)$room->fetch_assoc()['jail_room_id'] < 1) { $allReady = false; }
if (isset($ownerJailRoomId) && $ownerJailRoomId > 0 && function_exists('redisUpdateRoom')) { redisUpdateRoom($ownerJailRoomId); redisUpdateRoom(1); }
echo $allReady ? '1' : '0';
exit;
?>
