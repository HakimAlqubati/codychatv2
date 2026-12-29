<?php
if(!defined('BOOM')){ die(); }
require_once __DIR__ . '/bridge.php';

/*
 * Restore only core fields that this add-on changed, and only while their current
 * values still match the add-on grant. Preserve public chat history; remove only
 * add-on-owned tables and uploaded files after a successful restore.
 */
global $mysqli;
$required = [
    'boom_chatshop_products','boom_chatshop_purchases','boom_chatshop_entitlements',
    'boom_chatshop_user_settings','boom_chatshop_uploads','boom_chatshop_dm_requests',
    'boom_chatshop_dm_approvals','boom_chatshop_audit','boom_chatshop_options','boom_chatshop_settings'
];
foreach($required as $table){
    $safe = $mysqli->real_escape_string($table);
    $check = $mysqli->query("SHOW TABLES LIKE '$safe'");
    if(!$check || !$check->num_rows){ return; }
}

$users = [];
$all = $mysqli->query("SELECT * FROM boom_chatshop_purchases WHERE status IN ('active','expired') ORDER BY user_id ASC,purchase_id ASC");
if(!$all){ return; }
$membershipByUser = [];
$lastUsername = [];
$lastTheme = [];
while($purchase = $all->fetch_assoc()){
    $uid = (int)$purchase['user_id'];
    if($uid < 1){ continue; }
    $users[$uid] = true;
    $meta = json_decode((string)($purchase['meta_json'] ?? ''), true);
    if(!is_array($meta)){ continue; }
    if(!empty($meta['membership'])){ $membershipByUser[$uid][] = $purchase; }
    if(!empty($meta['username_change'])){ $lastUsername[$uid] = $purchase; }
    if(!empty($meta['theme_change'])){ $lastTheme[$uid] = $purchase; }
}

$mysqli->begin_transaction();
try{
    $now = time();
    if(!$mysqli->query("UPDATE boom_chatshop_purchases SET status='revoked',revoked_at='$now' WHERE status IN ('active','expired')")){
        throw new Exception('purchase state update failed');
    }
    if(!$mysqli->query("UPDATE boom_chatshop_entitlements SET status='revoked',updated_at='$now' WHERE status IN ('active','expired')")){
        throw new Exception('entitlement state update failed');
    }
    foreach($membershipByUser as $uid=>$rows){
        if(function_exists('chatShopRestoreMembershipBatch')){
            chatShopRestoreMembershipBatch((int)$uid,$rows);
        }
    }
    foreach($lastUsername as $uid=>$purchase){
        if(function_exists('chatShopRestoreUsername')){ chatShopRestoreUsername((int)$uid,$purchase); }
    }
    foreach($lastTheme as $uid=>$purchase){
        if(function_exists('chatShopRestoreTheme')){ chatShopRestoreTheme((int)$uid,$purchase); }
    }
    $mysqli->commit();
}catch(Throwable $e){
    $mysqli->rollback();
    return;
}

if(function_exists('redisUpdateUser')){
    foreach(array_keys($users) as $uid){ redisUpdateUser((int)$uid); }
}
$files = $mysqli->query("SELECT file_path FROM boom_chatshop_uploads");
$uploadRoot = realpath(__DIR__ . '/../upload');
$coreRoot = defined('BOOM_PATH') ? realpath(BOOM_PATH) : false;
if($files && $uploadRoot && $coreRoot){
    while($row = $files->fetch_assoc()){
        $relative = (string)($row['file_path'] ?? '');
        if(!preg_match('~^addons/chatshop/upload/[0-9]+/[a-f0-9]{40}\.(?:jpg|png|webp|gif|mp3|mp4|webm)$~i',$relative)){ continue; }
        $absolute = realpath($coreRoot . '/' . $relative);
        if($absolute && strpos($absolute,$uploadRoot . DIRECTORY_SEPARATOR)===0 && is_file($absolute)){ @unlink($absolute); }
    }
}
// Remove only the three shipped default assets, and only when their hashes still match.
$shippedAssets = [
    '0/5536b3dd0b5abc53523fa17ef712bffff5d170d4.gif' => '5536b3dd0b5abc53523fa17ef712bffff5d170d4',
    '0/55d89a81f2fc5a468ad2dd3c6dc42a846787dd8f.gif' => '55d89a81f2fc5a468ad2dd3c6dc42a846787dd8f',
    '0/88588e5441324234ef603deba2cb2a3d77805f41.webp' => '88588e5441324234ef603deba2cb2a3d77805f41',
    '0/69c9a1c8527423d3494eb846ac41401a6213d486.gif' => '69c9a1c8527423d3494eb846ac41401a6213d486',
    '0/5d6f44cba733705237eecf1e240b53e40504ddec.gif' => '5d6f44cba733705237eecf1e240b53e40504ddec',
    '0/a3af60c172025b2fab860fc6b59416d26294b6b4.gif' => 'a3af60c172025b2fab860fc6b59416d26294b6b4',
];
if($uploadRoot){
    foreach($shippedAssets as $relative=>$expectedHash){
        $absolute=realpath($uploadRoot . DIRECTORY_SEPARATOR . $relative);
        if($absolute && strpos($absolute,$uploadRoot . DIRECTORY_SEPARATOR)===0 && is_file($absolute) && hash_file('sha1',$absolute)===$expectedHash){
            @unlink($absolute);
        }
    }
}

foreach(array_reverse($required) as $table){
    $safe = $mysqli->real_escape_string($table);
    if(!$mysqli->query("DROP TABLE IF EXISTS `$safe`")){ return; }
}

$uidFolders = glob(__DIR__ . '/../upload/*', GLOB_ONLYDIR) ?: [];
foreach($uidFolders as $folder){
    $items = glob($folder . '/*') ?: [];
    if(!$items){ @rmdir($folder); }
}
?>
