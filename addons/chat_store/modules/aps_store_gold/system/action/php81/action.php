<?php
$load_addons='chat_store';
require_once dirname(__DIR__,7).'/system/config_addons.php';
require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php';
require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php';
csStoreEnsureSchema();
// Owners may cancel their own active profile effects or clear their own history even when buying is disabled.
$apsOwnerAction = isset($_POST['cancel_profile_service']) || isset($_POST['clear_my_purchases']) || isset($_POST['Delete_song']) || isset($_POST['Delete_photo']) || isset($_POST['Delete_badge']);
$apsOwnerAllowed = $apsOwnerAction && isMember($data) && !isBot($data) && !isGuest($data);
if(!$apsOwnerAllowed && !csStoreModuleCan('aps_profile', 'buy') && !canManageAddons()){ echo '0'; exit; }
apsEnsureNativeSchema();

function apsReply($value) {
    echo (string)$value;
    exit;
}

function apsIsAdmin() {
    return function_exists('canManageAddons') && canManageAddons();
}

function apsInsertPurchaseRow($product, $userId) {
    global $mysqli;
    $productId = (int)$product['id'];
    $productName = (string)$product['store_name'];
    $amount = (int)$product['store_gold'];
    $walletType = (int)$product['store_type'];
    $now = time();
    $stmt = $mysqli->prepare("INSERT INTO aps_store_purchases (user_id, product_id, product_name, amount, wallet_type, purchased_at) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) return false;
    $stmt->bind_param('iisiii', $userId, $productId, $productName, $amount, $walletType, $now);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * Atomically checks product availability, locks the user's wallet, updates a
 * whitelisted profile field, deducts the selected wallet and logs the purchase.
 */
function apsPurchaseUpdateField($productId, $field, $value, $userId) {
    global $mysqli, $data, $addons;
    $allowedFields = array('user_music', 'user_profile', 'user_photo', 'user_shadow', 'user_icon', 'user_badge');
    if (!in_array($field, $allowedFields, true) || !csStoreModuleCan('aps_profile','buy')) return false;
    $walletColumns = array(1 => 'user_gold', 2 => 'user_ruby');
    $userId = (int)$userId;
    $productId = (int)$productId;
    if ($userId < 1 || $productId < 1) return false;

    if (!$mysqli->begin_transaction()) return false;
    try {
        $stmt = $mysqli->prepare("SELECT id, store_name, store_gold, store_type, store_rank, is_active FROM cs_store_aps_products WHERE id = ? LIMIT 1 FOR UPDATE");
        if (!$stmt) throw new RuntimeException('product_query');
        $stmt->bind_param('i', $productId);
        if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('product_exec'); }
        $result = $stmt->get_result();
        $product = $result ? $result->fetch_assoc() : false;
        $stmt->close();
        if (!$product || (int)$product['is_active']!==1 || !in_array((int)$product['store_type'], array(1, 2), true) || (int)$product['store_gold'] < 0 || !boomAllow((int)$product['store_rank'])) throw new RuntimeException('product_invalid');

        $walletType = (int)$product['store_type'];
        $walletColumn = $walletColumns[$walletType];
        $stmt = $mysqli->prepare("SELECT `{$walletColumn}` FROM boom_users WHERE user_id = ? LIMIT 1 FOR UPDATE");
        if (!$stmt) throw new RuntimeException('wallet_query');
        $stmt->bind_param('i', $userId);
        if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('wallet_exec'); }
        $result = $stmt->get_result();
        $wallet = $result ? $result->fetch_assoc() : false;
        $stmt->close();
        if (!$wallet || (int)$wallet[$walletColumn] < (int)$product['store_gold']) throw new RuntimeException('wallet_low');

        $amount = (int)$product['store_gold'];
        $stmt = $mysqli->prepare("UPDATE boom_users SET `{$field}` = ?, `{$walletColumn}` = `{$walletColumn}` - ? WHERE user_id = ? AND `{$walletColumn}` >= ? LIMIT 1");
        if (!$stmt) throw new RuntimeException('update_query');
        $stmt->bind_param('siii', $value, $amount, $userId, $amount);
        $updated = $stmt->execute() && $stmt->affected_rows === 1;
        $stmt->close();
        if (!$updated) throw new RuntimeException('update_failed');
        if (!apsInsertPurchaseRow($product, $userId)) throw new RuntimeException('purchase_log');
        if (!$mysqli->commit()) throw new RuntimeException('commit_failed');
        $data[$field] = $value;
        if (function_exists('redisUpdateUser')) redisUpdateUser($userId);
        return true;
    } catch (Throwable $e) {
        $mysqli->rollback();
        return false;
    }
}

function apsPurchaseFrame($frame, $userId) {
    global $mysqli, $data, $addons;
    $userId=(int)$userId;
    if($userId<1 || !csStoreModuleCan('aps_profile','buy')) return false;
    $frame=trim((string)$frame);
    if(strpos($frame,'standard:')!==0) $frame='standard:'.$frame;
    if(!function_exists('csStoreFrameParts') || !csStoreFrameParts($frame)) return false;
    if(!$mysqli->begin_transaction()) return false;
    try {
        $productId=5;
        $stmt=$mysqli->prepare('SELECT id,store_name,store_gold,store_type,store_rank,is_active FROM cs_store_aps_products WHERE id=? LIMIT 1 FOR UPDATE');
        if(!$stmt) throw new RuntimeException('product_query');
        $stmt->bind_param('i',$productId); if(!$stmt->execute()){ $stmt->close(); throw new RuntimeException('product_exec'); }
        $res=$stmt->get_result();$product=$res?$res->fetch_assoc():false;$stmt->close();
        if(!$product || (int)$product['is_active']!==1 || !in_array((int)$product['store_type'],array(1,2),true) || (int)$product['store_gold']<0 || !boomAllow((int)$product['store_rank'])) throw new RuntimeException('product_invalid');
        $walletColumn=((int)$product['store_type']===2)?'user_ruby':'user_gold';$amount=(int)$product['store_gold'];
        $stmt=$mysqli->prepare("SELECT {$walletColumn},photo_frame FROM boom_users WHERE user_id=? LIMIT 1 FOR UPDATE");
        if(!$stmt) throw new RuntimeException('wallet_query');
        $stmt->bind_param('i',$userId);if(!$stmt->execute()){ $stmt->close();throw new RuntimeException('wallet_exec'); }
        $res=$stmt->get_result();$user=$res?$res->fetch_assoc():false;$stmt->close();
        if(!$user || (int)$user[$walletColumn]<$amount) throw new RuntimeException('wallet_low');
        if((string)$user['photo_frame']===$frame){$mysqli->commit();$data['photo_frame']=$frame;return true;}
        $stmt=$mysqli->prepare("UPDATE boom_users SET photo_frame=?, {$walletColumn}={$walletColumn}-? WHERE user_id=? AND {$walletColumn}>=? LIMIT 1");
        if(!$stmt) throw new RuntimeException('update_query');$stmt->bind_param('siii',$frame,$amount,$userId,$amount);
        $ok=$stmt->execute()&&$stmt->affected_rows===1;$stmt->close();if(!$ok)throw new RuntimeException('update_failed');
        if(!apsInsertPurchaseRow($product,$userId))throw new RuntimeException('purchase_log');
        if(!$mysqli->commit())throw new RuntimeException('commit_failed');
        $data['photo_frame']=$frame;if(function_exists('redisUpdateUser'))redisUpdateUser($userId);return true;
    } catch(Throwable $e){$mysqli->rollback();return false;}
}

function apsProfileSetting($productId, $field, $value) {
    global $data;
    $oldValue = isset($data[$field]) ? (string)$data[$field] : '';
    if ($value === 'user') $value = '';
    $value = trim((string)$value);
    if ($value === $oldValue) return 1;
    if (!preg_match('/\A[a-zA-Z0-9_-]{0,80}\z/', $value)) return 0;
    return apsPurchaseUpdateField((int)$productId, $field, $value, (int)$data['user_id']) ? 1 : 0;
}

function apsProfileFrame($value) {
    global $data;
    $frame=trim((string)$value);
    if(strpos($frame,'standard:')!==0) $frame='standard:'.$frame;
    if(!function_exists('csStoreFrameParts') || !csStoreFrameParts($frame)) return 0;
    if((string)($data['photo_frame']??'')===$frame) return 1;
    return apsPurchaseFrame($frame,(int)$data['user_id'])?1:0;
}

function apsUploadFile($type) {
    global $data;
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) return 3;
    $upload = $_FILES['file'];
    if (!isset($upload['error'], $upload['tmp_name'], $upload['size'], $upload['name']) || (int)$upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) return 2;
    $rules = array(
        'music' => array('id' => 1, 'max' => 12 * 1024 * 1024, 'mimes' => array('audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'audio/ogg' => 'ogg', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav'), 'field' => 'user_music'),
        'photo' => array('id' => 4, 'max' => 5 * 1024 * 1024, 'mimes' => array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'), 'field' => 'user_photo'),
        'badge' => array('id' => 7, 'max' => 2 * 1024 * 1024, 'mimes' => array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'), 'field' => 'user_badge')
    );
    if (!isset($rules[$type])) return 3;
    $rule = $rules[$type];
    if ((int)$upload['size'] < 1 || (int)$upload['size'] > $rule['max']) return 2;
    if (!function_exists('finfo_open') || !function_exists('finfo_file')) return 3;
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if (!$finfo) return 3;
    $mime = finfo_file($finfo, $upload['tmp_name']);
    finfo_close($finfo);
    if (!isset($rule['mimes'][$mime])) return 3;
    if ($type !== 'music') {
        $imageInfo = function_exists('getimagesize') ? @getimagesize($upload['tmp_name']) : false;
        if (!$imageInfo || $imageInfo['mime'] !== $mime || (int)$imageInfo[0] > 5000 || (int)$imageInfo[1] > 5000 || ((int)$imageInfo[0] * (int)$imageInfo[1]) > 12000000) return 3;
    }
    $directory = BOOM_PATH . '/upload/upload';
    if (!is_dir($directory) || !is_writable($directory)) return 2;
    $oldFile = isset($data[$rule['field']]) ? basename((string)$data[$rule['field']]) : '';
    $extension = $rule['mimes'][$mime];
    $filename = encodeFile($extension);
    $destination = $directory . '/' . $filename;
    if (file_exists($destination)) return 2;
    if (!move_uploaded_file($upload['tmp_name'], $destination)) return 2;
    @chmod($destination, 0644);
    if (!apsPurchaseUpdateField($rule['id'], $rule['field'], $filename, (int)$data['user_id'])) {
        @unlink($destination);
        return 0;
    }
    if ($oldFile !== '' && preg_match('/\A[a-zA-Z0-9_.-]{1,120}\z/', $oldFile)) unlinkUpload('upload', $oldFile);
    return 1;
}

function apsDeleteUpload($field) {
    global $data;
    $allowed = array('user_music', 'user_photo', 'user_badge');
    if (!in_array($field, $allowed, true)) return 0;
    $oldFile = isset($data[$field]) ? basename((string)$data[$field]) : '';
    $stmt = $GLOBALS['mysqli']->prepare("UPDATE boom_users SET `{$field}` = '' WHERE user_id = ? LIMIT 1");
    if (!$stmt) return 0;
    $uid = (int)$data['user_id'];
    $stmt->bind_param('i', $uid);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        $data[$field] = '';
        if (function_exists('redisUpdateUser')) redisUpdateUser((int)$data['user_id']);
        if ($oldFile !== '' && preg_match('/\A[a-zA-Z0-9_.-]{1,120}\z/', $oldFile)) unlinkUpload('upload', $oldFile);
    }
    return $ok ? 1 : 0;
}


function apsDisableStoreItem(){
    global $mysqli;
    if(!apsIsAdmin()) return 0;
    $id=isset($_POST['delete_item'])?(int)$_POST['delete_item']:0;
    if($id<1) return 0;
    $stmt=$mysqli->prepare('UPDATE cs_store_aps_products SET is_active=0 WHERE id=? LIMIT 1');
    if(!$stmt) return 0; $stmt->bind_param('i',$id); $ok=$stmt->execute() && $stmt->affected_rows>=0; $stmt->close(); return $ok?5:0;
}


function apsChangeStoreItem() {
    global $mysqli;
    if (!apsIsAdmin()) return 0;
    $id = isset($_POST['change_item']) ? (int)$_POST['change_item'] : 0;
    $name = trim((string)($_POST['store_name'] ?? ''));
    $price = isset($_POST['store_gold']) ? (int)$_POST['store_gold'] : -1;
    $rank = isset($_POST['store_rank']) ? (int)$_POST['store_rank'] : -1;
    $method = isset($_POST['store_method']) ? (int)$_POST['store_method'] : 0;
    $active = isset($_POST['store_active']) ? (int)$_POST['store_active'] : 1;
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    if ($id < 1 || $name === '' || $nameLength > 100 || $price < 0 || $price > 100000000 || !in_array($method, array(1, 2), true) || !in_array($active,array(0,1),true)) return 0;
    if ($rank < 0 || $rank > 100 || ($rank > 0 && function_exists('validRank') && !validRank($rank))) return 0;
    $stmt = $mysqli->prepare("UPDATE cs_store_aps_products SET store_name = ?, store_gold = ?, store_rank = ?, store_type = ?, is_active=? WHERE id = ?");
    if (!$stmt) return 0;
    $stmt->bind_param('siiiii', $name, $price, $rank, $method, $active, $id);
    $ok = $stmt->execute() && $stmt->affected_rows >= 0;
    $stmt->close();
    return $ok ? 5 : 0;
}

function apsClearUserItem() {
    global $mysqli;
    if (!apsIsAdmin()) return 0;
    $userId = isset($_POST['foundUserItem']) ? (int)$_POST['foundUserItem'] : 0;
    $productId = isset($_POST['foundItem']) ? (int)$_POST['foundItem'] : 0;
    $field = storeType($productId);
    $allowed = array('user_music','user_shadow','user_profile','user_photo','photo_frame','user_icon','user_badge');
    if ($userId < 1 || !in_array($field, $allowed, true)) return 0;
    $oldFile = '';
    if (in_array($field, array('user_music', 'user_photo', 'user_badge'), true)) {
        $stmt = $mysqli->prepare("SELECT `{$field}` FROM boom_users WHERE user_id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : false;
            $stmt->close();
            if ($row) $oldFile = basename((string)$row[$field]);
        }
    }
    $stmt = $mysqli->prepare("UPDATE boom_users SET `{$field}` = '' WHERE user_id = ? LIMIT 1");
    if (!$stmt) return 0;
    $stmt->bind_param('i', $userId);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        if (function_exists('redisUpdateUser')) redisUpdateUser($userId);
        if ($oldFile !== '' && preg_match('/\A[a-zA-Z0-9_.-]{1,120}\z/', $oldFile)) unlinkUpload('upload', $oldFile);
    }
    return $ok ? 5 : 0;
}


function apsCancelOwnService($field) {
    global $mysqli, $data;
    $allowed = array('user_music','user_profile','user_photo','user_shadow','photo_frame','user_icon','user_badge');
    if (!in_array($field, $allowed, true)) return 0;
    $uid = (int)($data['user_id'] ?? 0);
    if ($uid < 1) return 0;
    $oldFile = '';
    if (in_array($field, array('user_music','user_photo','user_badge'), true)) {
        $read = $mysqli->prepare("SELECT `{$field}` FROM boom_users WHERE user_id=? LIMIT 1");
        if (!$read) return 0;
        $read->bind_param('i', $uid);
        if (!$read->execute()) { $read->close(); return 0; }
        $rs = $read->get_result(); $row = $rs ? $rs->fetch_assoc() : null; $read->close();
        if (!$row) return 0;
        $oldFile = basename((string)$row[$field]);
    }
    $stmt = $mysqli->prepare("UPDATE boom_users SET `{$field}`='' WHERE user_id=? LIMIT 1");
    if (!$stmt) return 0;
    $stmt->bind_param('i', $uid);
    $ok = $stmt->execute(); $affected = $stmt->affected_rows; $stmt->close();
    if (!$ok || $affected < 0) return 0;
    $data[$field] = '';
    if (function_exists('redisUpdateUser')) redisUpdateUser($uid);
    if ($oldFile !== '' && preg_match('/\A[a-zA-Z0-9_.-]{1,120}\z/', $oldFile)) unlinkUpload('upload', $oldFile);
    return 5;
}

function apsSendGold() {
    global $mysqli;
    if (!apsIsAdmin()) return 0;
    $userId = isset($_POST['user_gold_id']) ? (int)$_POST['user_gold_id'] : 0;
    $gold = isset($_POST['gold']) ? (int)$_POST['gold'] : 0;
    if ($userId < 1 || $gold < 1 || $gold > COUNTGOLD) return 0;
    $stmt = $mysqli->prepare("UPDATE boom_users SET user_gold = user_gold + ? WHERE user_id = ? AND user_bot = 0 LIMIT 1");
    if (!$stmt) return 0;
    $stmt->bind_param('ii', $gold, $userId);
    $ok = $stmt->execute() && $stmt->affected_rows === 1;
    $stmt->close();
    if ($ok && function_exists('redisUpdateUser')) redisUpdateUser($userId);
    return $ok ? 5 : 0;
}

function apsSearchUsers() {
    global $mysqli, $lang;
    if (!apsIsAdmin()) return '';
    $query = trim((string)($_POST['query'] ?? ''));
    $queryLength = function_exists('mb_strlen') ? mb_strlen($query, 'UTF-8') : strlen($query);
    if ($query === '' || $queryLength > 60) return '';
    $like = '%' . $query . '%';
    $stmt = $mysqli->prepare("SELECT * FROM boom_users WHERE user_rank >= 1 AND user_name LIKE ? AND user_bot = 0 ORDER BY user_name ASC LIMIT 5");
    if (!$stmt) return '';
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $result = $stmt->get_result();
    $html = '';
    if ($result) while ($row = $result->fetch_assoc()) $html .= userSearchStore($row);
    $stmt->close();
    return $html !== '' ? $html : emptyZone($lang['empty'] ?? 'لا توجد نتائج');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') apsReply('0');
if(isset($_POST['cancel_profile_service'])){
    $field = (string)($_POST['cancel_profile_service'] ?? '');
    apsReply(apsCancelOwnService($field));
}
if(isset($_POST['clear_my_purchases'])){
    $userId=(int)$data['user_id'];
    if($userId<1) apsReply('0');
    $stmt=$mysqli->prepare('DELETE FROM aps_store_purchases WHERE user_id=?');
    if(!$stmt) apsReply('0');
    $stmt->bind_param('i',$userId); $ok=$stmt->execute(); $stmt->close();
    apsReply($ok?'5':'0');
}

if (isset($_POST['delete_item'])) apsReply(apsDisableStoreItem());
if (isset($_POST['change_item'])) apsReply(apsChangeStoreItem());
if (isset($_POST['clearUserItem'])) apsReply(apsClearUserItem());
if (isset($_POST['send_gold_store'])) apsReply(apsSendGold());
if (isset($_POST['query'])) apsReply(apsSearchUsers());
if (isset($_POST['upload_music'])) apsReply(apsUploadFile('music'));
if (isset($_POST['upload_photo'])) apsReply(apsUploadFile('photo'));
if (isset($_POST['upload_badge'])) apsReply(apsUploadFile('badge'));
if (isset($_POST['Delete_song'])) apsReply(apsDeleteUpload('user_music'));
if (isset($_POST['Delete_photo'])) apsReply(apsDeleteUpload('user_photo'));
if (isset($_POST['Delete_badge'])) apsReply(apsDeleteUpload('user_badge'));
if (isset($_POST['my_profile_color'])) apsReply(apsProfileSetting(3, 'user_profile', (string)$_POST['my_profile_color']));
if (isset($_POST['my_profile_icon'])) apsReply(apsProfileSetting(6, 'user_icon', (string)$_POST['my_profile_icon']));
if (isset($_POST['my_profile_shadow'])) apsReply(apsProfileSetting(2, 'user_shadow', (string)$_POST['my_profile_shadow']));
if (isset($_POST['my_profile_frame'])) apsReply(apsProfileFrame((string)$_POST['my_profile_frame']));
apsReply('0');
?>
