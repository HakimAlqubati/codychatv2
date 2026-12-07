<?php
$load_addons = 'aps_store_gold';
require_once __DIR__ . '/../../../../../system/config_addons.php';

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
    if (!in_array($field, $allowedFields, true) || !boomAllow((int)$addons['addons_access'])) return false;
    $walletColumns = array(1 => 'user_gold', 2 => 'user_ruby');
    $userId = (int)$userId;
    $productId = (int)$productId;
    if ($userId < 1 || $productId < 1) return false;

    if (!$mysqli->begin_transaction()) return false;
    try {
        $stmt = $mysqli->prepare("SELECT id, store_name, store_gold, store_type, store_rank FROM boom_store WHERE id = ? LIMIT 1 FOR UPDATE");
        if (!$stmt) throw new RuntimeException('product_query');
        $stmt->bind_param('i', $productId);
        if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('product_exec'); }
        $result = $stmt->get_result();
        $product = $result ? $result->fetch_assoc() : false;
        $stmt->close();
        if (!$product || !in_array((int)$product['store_type'], array(1, 2), true) || (int)$product['store_gold'] < 0 || !boomAllow((int)$product['store_rank'])) throw new RuntimeException('product_invalid');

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
    $userId = (int)$userId;
    if ($userId < 1 || !boomAllow((int)$addons['addons_access'])) return false;
    if (!is_file(BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php')) return false;
    require_once BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php';
    aaEnsureFrameSchema();
    if (aaFrameLockedUser($userId)) return false;
    $frame = aaSafeFrame($frame);
    if (!$frame || !$mysqli->begin_transaction()) return false;

    try {
        $productId = 5;
        $stmt = $mysqli->prepare("SELECT id, store_name, store_gold, store_type, store_rank FROM boom_store WHERE id = ? LIMIT 1 FOR UPDATE");
        if (!$stmt) throw new RuntimeException('product_query');
        $stmt->bind_param('i', $productId);
        if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('product_exec'); }
        $result = $stmt->get_result();
        $product = $result ? $result->fetch_assoc() : false;
        $stmt->close();
        if (!$product || !in_array((int)$product['store_type'], array(1, 2), true) || (int)$product['store_gold'] < 0 || !boomAllow((int)$product['store_rank'])) throw new RuntimeException('product_invalid');

        $walletColumn = ((int)$product['store_type'] === 1) ? 'user_gold' : 'user_ruby';
        $stmt = $mysqli->prepare("SELECT `{$walletColumn}` FROM boom_users WHERE user_id = ? LIMIT 1 FOR UPDATE");
        if (!$stmt) throw new RuntimeException('wallet_query');
        $stmt->bind_param('i', $userId);
        if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('wallet_exec'); }
        $result = $stmt->get_result();
        $wallet = $result ? $result->fetch_assoc() : false;
        $stmt->close();
        $amount = (int)$product['store_gold'];
        if (!$wallet || (int)$wallet[$walletColumn] < $amount) throw new RuntimeException('wallet_low');

        // Re-check the selected frame while holding the user's wallet lock. This
        // makes rapid double-clicks idempotent instead of charging twice.
        $stmt = $mysqli->prepare("SELECT frame_name FROM photo_frames WHERE user_id = ? LIMIT 1 FOR UPDATE");
        if (!$stmt) throw new RuntimeException('current_frame_query');
        $stmt->bind_param('i', $userId);
        if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('current_frame_exec'); }
        $currentResult = $stmt->get_result();
        $currentRow = $currentResult ? $currentResult->fetch_assoc() : false;
        $stmt->close();
        if ($currentRow && (string)$currentRow['frame_name'] === $frame) {
            if (!$mysqli->commit()) throw new RuntimeException('commit_failed');
            $data['user_frame'] = $frame;
            return true;
        }

        $stmt = $mysqli->prepare("INSERT INTO photo_frames (user_id, frame_name) VALUES (?, ?) ON DUPLICATE KEY UPDATE frame_name = VALUES(frame_name)");
        if (!$stmt) throw new RuntimeException('frame_query');
        $stmt->bind_param('is', $userId, $frame);
        $saved = $stmt->execute();
        $stmt->close();
        if (!$saved) throw new RuntimeException('frame_save');

        $stmt = $mysqli->prepare("UPDATE boom_users SET user_frame = ?, `{$walletColumn}` = `{$walletColumn}` - ? WHERE user_id = ? AND `{$walletColumn}` >= ? LIMIT 1");
        if (!$stmt) throw new RuntimeException('user_update_query');
        $stmt->bind_param('siii', $frame, $amount, $userId, $amount);
        $updated = $stmt->execute() && $stmt->affected_rows === 1;
        $stmt->close();
        if (!$updated) throw new RuntimeException('user_update');
        if (!apsInsertPurchaseRow($product, $userId)) throw new RuntimeException('purchase_log');
        if (!$mysqli->commit()) throw new RuntimeException('commit_failed');
        $data['user_frame'] = $frame;
        if (function_exists('redisUpdateUser')) redisUpdateUser($userId);
        return true;
    } catch (Throwable $e) {
        $mysqli->rollback();
        return false;
    }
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
    $userId = (int)$data['user_id'];
    if (!is_file(BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php')) return 0;
    require_once BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php';
    aaEnsureFrameSchema();
    if (aaFrameLockedUser($userId)) return 0;
    $frame = aaSafeFrame($value);
    if (!$frame) return 0;
    $current = '';
    $stmt = $GLOBALS['mysqli']->prepare("SELECT frame_name FROM photo_frames WHERE user_id = ? LIMIT 1");
    if (!$stmt) return 0;
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : false;
    $stmt->close();
    if ($row) $current = (string)$row['frame_name'];
    if ($current === $frame) return 1;
    return apsPurchaseFrame($frame, $userId) ? 1 : 0;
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

function apsSetAddonAccess() {
    global $mysqli, $addons;
    if (!apsIsAdmin()) return 0;
    $access = isset($_POST['set_store_access']) ? (int)$_POST['set_store_access'] : -1;
    if ($access < 0 || $access > 100 || ($access !== (int)$addons['addons_access'] && (!function_exists('validRank') || !validRank($access)))) return 0;
    $stmt = $mysqli->prepare("UPDATE boom_addons SET addons_access = ? WHERE addons = 'aps_store_gold'");
    if (!$stmt) return 0;
    $stmt->bind_param('i', $access);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok && function_exists('redisUpdateAddons')) redisUpdateAddons('aps_store_gold');
    return $ok ? 5 : 0;
}

function apsChangeStoreItem() {
    global $mysqli;
    if (!apsIsAdmin()) return 0;
    $id = isset($_POST['change_item']) ? (int)$_POST['change_item'] : 0;
    $name = trim((string)($_POST['store_name'] ?? ''));
    $price = isset($_POST['store_gold']) ? (int)$_POST['store_gold'] : -1;
    $rank = isset($_POST['store_rank']) ? (int)$_POST['store_rank'] : -1;
    $method = isset($_POST['store_method']) ? (int)$_POST['store_method'] : 0;
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    if ($id < 1 || $name === '' || $nameLength > 100 || $price < 0 || $price > 100000000 || !in_array($method, array(1, 2), true)) return 0;
    if ($rank < 0 || $rank > 100 || ($rank > 0 && function_exists('validRank') && !validRank($rank))) return 0;
    $stmt = $mysqli->prepare("UPDATE boom_store SET store_name = ?, store_gold = ?, store_rank = ?, store_type = ? WHERE id = ?");
    if (!$stmt) return 0;
    $stmt->bind_param('siiii', $name, $price, $rank, $method, $id);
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
    $allowed = array('user_music','user_shadow','user_profile','user_photo','user_frame','user_icon','user_badge');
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
    if ($field === 'user_frame' && is_file(BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php')) {
        require_once BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php';
        aaEnsureFrameSchema();
        $stmt = $mysqli->prepare("DELETE FROM photo_frames WHERE user_id = ?");
        if ($stmt) { $stmt->bind_param('i', $userId); $stmt->execute(); $stmt->close(); }
    }
    $stmt = $mysqli->prepare("UPDATE boom_users SET `{$field}` = '' WHERE user_id = ? LIMIT 1");
    if (!$stmt) return 0;
    $stmt->bind_param('i', $userId);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        if ($field === 'user_frame' && function_exists('redisUpdateUser')) redisUpdateUser($userId);
        if ($oldFile !== '' && preg_match('/\A[a-zA-Z0-9_.-]{1,120}\z/', $oldFile)) unlinkUpload('upload', $oldFile);
    }
    return $ok ? 5 : 0;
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
if(isset($_POST['clear_my_purchases'])){
    $userId=(int)$data['user_id'];
    if($userId<1) apsReply('0');
    $stmt=$mysqli->prepare('DELETE FROM aps_store_purchases WHERE user_id=?');
    if(!$stmt) apsReply('0');
    $stmt->bind_param('i',$userId); $ok=$stmt->execute(); $stmt->close();
    apsReply($ok?'5':'0');
}

if (isset($_POST['set_store_access'])) apsReply(apsSetAddonAccess());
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
