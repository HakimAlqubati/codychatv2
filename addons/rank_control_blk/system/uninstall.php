<?php
// Keep rank definitions, names, icons, primary-owner identity and audit history.
// Only delegated promotion permissions are removed. Delegated owners are restored
// to their saved pre-delegation rank before the add-on is removed.
if(!defined('BOOM')){ die(); }
global $mysqli, $data;

if(!function_exists('rankControlIsPrimaryOwner') || !rankControlIsPrimaryOwner()){
    if(function_exists('addonInstallError')) addonInstallError();
    die();
}

$cache = rankControlCache();
$primaryId = (int)($cache['settings']['primary_owner_id'] ?? 0);
$owners = [];
$ownerQuery = $mysqli->query('SELECT user_id, previous_rank FROM rank_control_owners ORDER BY granted_at ASC');
if(!$ownerQuery){
    if(function_exists('addonInstallError')) addonInstallError();
    die();
}
while($ownerRow = $ownerQuery->fetch_assoc()) $owners[] = $ownerRow;

if(!$mysqli->begin_transaction()){
    if(function_exists('addonInstallError')) addonInstallError();
    die();
}
$restoredOwners = [];
foreach($owners as $ownerRow){
    $userId = (int)$ownerRow['user_id'];
    if($userId < 1 || $userId === $primaryId) continue;

    $userStmt = $mysqli->prepare('SELECT * FROM boom_users WHERE user_id = ? LIMIT 1 FOR UPDATE');
    if(!$userStmt){ $mysqli->rollback(); if(function_exists('redisFlushAll')) redisFlushAll(); if(function_exists('addonInstallError')) addonInstallError(); die(); }
    $userStmt->bind_param('i', $userId);
    if(!$userStmt->execute()){
        $userStmt->close();
        $mysqli->rollback();
        if(function_exists('redisFlushAll')) redisFlushAll();
        if(function_exists('addonInstallError')) addonInstallError();
        die();
    }
    $userResult = $userStmt->get_result();
    $user = $userResult ? $userResult->fetch_assoc() : null;
    $userStmt->close();

    if(empty($user) || (int)$user['user_rank'] !== 100) continue;

    $restoreRank = (int)$ownerRow['previous_rank'];
    if($restoreRank < 1 || $restoreRank > 99 || $restoreRank === 69 || !validRank($restoreRank)) $restoreRank = 1;

    // Restore only the rank. Never run userReset() during delegation rollback,
    // because it can clear VIP/profile fields or delete rooms unrelated to this add-on.
    if(!rankControlSetRank($userId, 100, $restoreRank, false)){
        $mysqli->rollback();
        if(function_exists('redisFlushAll')) redisFlushAll();
        if(function_exists('addonInstallError')) addonInstallError();
        die();
    }
    $verifyStmt = $mysqli->prepare('SELECT user_rank FROM boom_users WHERE user_id = ? LIMIT 1');
    if(!$verifyStmt){ $mysqli->rollback(); if(function_exists('redisFlushAll')) redisFlushAll(); if(function_exists('addonInstallError')) addonInstallError(); die(); }
    $verifyStmt->bind_param('i', $userId);
    $verifyStmt->execute();
    $verifyStmt->bind_result($newRank);
    $verified = $verifyStmt->fetch();
    $verifyStmt->close();
    if(!$verified || (int)$newRank !== $restoreRank){
        $mysqli->rollback();
        if(function_exists('redisFlushAll')) redisFlushAll();
        if(function_exists('addonInstallError')) addonInstallError();
        die();
    }
    $restoredOwners[] = array('user_id'=>$userId, 'old_rank'=>100, 'new_rank'=>$restoreRank);
}

if(!$mysqli->query('DELETE FROM rank_control_permissions') || !$mysqli->query('DELETE FROM rank_control_owners')){
    $mysqli->rollback();
    if(function_exists('redisFlushAll')) redisFlushAll();
    if(function_exists('addonInstallError')) addonInstallError();
    die();
}
if(!$mysqli->commit()){
    $mysqli->rollback();
    if(function_exists('redisFlushAll')) redisFlushAll();
    if(function_exists('addonInstallError')) addonInstallError();
    die();
}

foreach($restoredOwners as $restored){
    if(function_exists('rankControlWriteAudit')){
        rankControlWriteAudit('owner_uninstall_restore', $restored['user_id'], $restored['old_rank'], $restored['new_rank'], 'Restored automatically during add-on uninstall');
    }
}
if(function_exists('redisFlushAll')) redisFlushAll();
?>
