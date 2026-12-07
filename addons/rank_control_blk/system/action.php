<?php
$load_addons = 'rank_control_blk';
require(__DIR__ . '/../../../system/config_addons.php');

header('Content-Type: application/json; charset=utf-8');

function rcReply($ok, $message, $extra = array()){
    $payload = array_merge(array('ok' => (bool)$ok, 'message' => (string)$message), is_array($extra) ? $extra : array());
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function rcPrimaryGuard(){
    if(!rankControlIsActive() || !rankControlIsPrimaryOwner() || empty($GLOBALS['data']['user_rank']) || (int)$GLOBALS['data']['user_rank'] !== 100){
        rcReply(false, 'هذه العملية متاحة للمالك الرئيسي فقط.');
    }
}

function rcPasswordGuard($password){
    if(!is_string($password) || $password === '' || !userPassword($password)){
        rcReply(false, 'كلمة مرور المالك الرئيسي غير صحيحة.');
    }
}

function rcValidCustomRank($rank){
    $rank = (int)$rank;
    return ($rank >= 2 && $rank <= 95 && !in_array($rank, rankControlReservedNumbers(), true));
}
function rcRankBand($group){
    $bands = array(
        'member' => array(2, 49),
        'below_moderator' => array(51, 68),
        'above_moderator' => array(71, 79),
        'staff' => array(81, 95),
    );
    return $bands[$group] ?? false;
}
function rcAllocateRank($group){
    $band = rcRankBand($group);
    if(!$band) return 0;
    $used = array_fill_keys(array_map('intval', rankList()), true);
    for($rank = $band[0]; $rank <= $band[1]; $rank++){
        if(!isset($used[$rank])) return $rank;
    }
    return 0;
}

function rcValidEditableRank($rank, $editing = false){
    $rank = (int)$rank;
    if($rank < 2 || $rank > 95 || in_array($rank, rankControlReservedNumbers(), true)) return false;
    if($editing){
        $existing = rankControlGetCustomRank($rank);
        return !empty($existing);
    }
    return true;
}

function rcRankAudit($action, $target, $old, $new, $details){
    rankControlWriteAudit($action, $target, $old, $new, $details);
}

$action = isset($_POST['action']) ? (string)$_POST['action'] : '';

if($action === 'upload_rank_icon'){
    rcPrimaryGuard();
    if(!isset($_FILES['rank_icon_file']) || !is_array($_FILES['rank_icon_file'])) rcReply(false, 'اختر صورة من المعرض أولاً.');
    $file = $_FILES['rank_icon_file'];
    if(($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) rcReply(false, 'تعذر استلام الصورة.');
    if((int)$file['size'] < 1 || (int)$file['size'] > 2 * 1024 * 1024) rcReply(false, 'حجم الأيقونة يجب ألا يتجاوز 2 ميجابايت.');
    if(!function_exists('getimagesize')) rcReply(false, 'خادم الاستضافة لا يدعم فحص الصور.');
    $image = @getimagesize($file['tmp_name']);
    if(!$image || empty($image['mime'])) rcReply(false, 'الملف ليس صورة سليمة.');
    $mime = $image['mime'];
    if(function_exists('finfo_open')){ $fi=@finfo_open(FILEINFO_MIME_TYPE); if($fi){ $detected=@finfo_file($fi,$file['tmp_name']); finfo_close($fi); if($detected && $detected!==$mime) rcReply(false,'نوع الصورة غير متطابق.'); } }
    $allowed = array('image/png'=>'png','image/jpeg'=>'jpg','image/gif'=>'gif','image/webp'=>'webp');
    if(!isset($allowed[$mime]) || (int)$image[0] > 1200 || (int)$image[1] > 1200 || ((int)$image[0]*(int)$image[1]) > 1000000) rcReply(false, 'استخدم PNG أو JPG أو GIF أو WebP بأبعاد لا تتجاوز 1200×1200.');
    $dir = BOOM_PATH . '/addons/rank_control_blk/files/rank_icons';
    if(!is_dir($dir) || !is_writable($dir)) rcReply(false, 'مجلد أيقونات الرتب غير قابل للكتابة على الاستضافة.');
    try { $name = 'rank_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime]; } catch(Throwable $e) { $name = 'rc_' . uniqid('', true) . '.' . $allowed[$mime]; $name = preg_replace('/[^a-zA-Z0-9_.-]/','',$name); }
    if(!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) rcReply(false, 'تعذر حفظ الأيقونة في معرض الرتب.');
    rcReply(true, 'تم رفع الأيقونة إلى معرض الرتب.', array('icon'=>$name,'url'=>'addons/rank_control_blk/files/rank_icons/'.$name));
}

if($action === 'clear_audit'){
    rcPrimaryGuard();
    if(!$mysqli->query("DELETE FROM rank_control_audit")) rcReply(false, 'تعذر مسح السجل.');
    rankControlCache(true);
    rcReply(true, 'تم مسح سجل العمليات.');
}

if($action === 'save_rank'){
    rcPrimaryGuard();
    $rankRaw = isset($_POST['rank_value']) ? trim((string)$_POST['rank_value']) : '';
    $rankInput = ($rankRaw !== '' && ctype_digit($rankRaw)) ? (int)$rankRaw : 0;
    $editing = ($rankRaw !== '' && ctype_digit($rankRaw));
    $rank = $editing ? $rankInput : 0;
    $name = trim(strip_tags((string)($_POST['rank_name'] ?? '')));
    $iconRaw = trim((string)($_POST['rank_icon'] ?? ''));
    $keepIcon = ($editing && $iconRaw === '__keep__');
    if($keepIcon){
        $existingMeta = rankControlGetCustomRank($rank);
        $icon = ($existingMeta !== null) ? basename((string)($existingMeta['rank_icon'] ?? '')) : basename((string)rankIcon($rank));
    } else {
        $icon = $iconRaw === '' ? '' : basename($iconRaw);
    }
    $group = (string)($_POST['rank_group'] ?? 'member');
    if(!$editing){
        $rank = rcAllocateRank($group);
        if($rank <= 0){ rcReply(false, 'لا توجد أرقام شاغرة في فئة الموضع المحددة. اختر فئة أخرى أو احذف رتبة غير مستخدمة.'); }
    } else {
        $rank = $rankInput;
    }
    if(!rcValidEditableRank($rank, $editing)){
        rcReply(false, 'رقم الرتبة غير صالح أو محجوز في النظام، أو أنها ليست رتبة مخصصة قابلة للتعديل.');
    }
    $band = rcRankBand($group);
    if(!$editing && $band && ($rank < $band[0] || $rank > $band[1])){
        rcReply(false, 'موضع الرتبة لا يطابق فئتها المحددة. أعد اختيار الفئة الصحيحة.');
    }
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    if($name === '' || $nameLength > 80){
        rcReply(false, 'اكتب اسماً للرتبة لا يتجاوز 80 حرفاً.');
    }
    if($icon !== ''){
        $safeIcon = preg_match('/^[a-zA-Z0-9_.-]+$/', $icon);
        $customIconPath = BOOM_PATH . '/addons/rank_control_blk/files/rank_icons/' . $icon;
        $nativeIconPath = BOOM_PATH . '/default_images/rank/' . $icon;
        $customIconValid = $safeIcon && is_file($customIconPath) && !is_link($customIconPath);
        $nativeIconValid = $safeIcon && is_file($nativeIconPath) && !is_link($nativeIconPath);
        if(!$customIconValid && !$nativeIconValid){ rcReply(false, 'الأيقونة المختارة غير موجودة في المعرض أو أيقونات النظام.'); }
    }
    $now = time();
    $actor = (int)$data['user_id'];
    $stmt = $mysqli->prepare("INSERT INTO rank_control_ranks (rank_value, rank_name, rank_icon, rank_group, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE rank_name = VALUES(rank_name), rank_icon = VALUES(rank_icon), rank_group = VALUES(rank_group), updated_at = VALUES(updated_at)");
    if(!$stmt){ rcReply(false, 'تعذر تجهيز حفظ الرتبة.'); }
    $stmt->bind_param('isssiii', $rank, $name, $icon, $group, $actor, $now, $now);
    $ok = $stmt->execute();
    $stmt->close();
    if(!$ok){ rcReply(false, 'تعذر حفظ الرتبة في قاعدة البيانات.'); }
    rcRankAudit('rank_save', 0, null, $rank, $name);
    rankControlCache(true);
    rcReply(true, 'تم حفظ الرتبة بنجاح.');
}

if($action === 'delete_rank'){
    rcPrimaryGuard();
    $rank = isset($_POST['rank_value']) && ctype_digit((string)$_POST['rank_value']) ? (int)$_POST['rank_value'] : 0;
    if(!rcValidCustomRank($rank)){
        rcReply(false, 'لا يمكن حذف رتبة نظامية أو رقم غير صالح.');
    }
    $count = $mysqli->query("SELECT COUNT(*) AS total FROM boom_users WHERE user_rank = '$rank'");
    $row = $count ? $count->fetch_assoc() : ['total' => 0];
    if((int)$row['total'] > 0){
        rcReply(false, 'لا يمكن حذف الرتبة لأن هناك أعضاء يستخدمونها. انقلهم إلى رتب أخرى أولاً.');
    }
    $mysqli->query("DELETE FROM rank_control_permissions WHERE rank_value = '$rank'");
    $mysqli->query("DELETE FROM rank_control_ranks WHERE rank_value = '$rank'");
    rcRankAudit('rank_delete', 0, $rank, null, 'Deleted unused custom rank');
    rankControlCache(true);
    rcReply(true, 'تم حذف الرتبة.');
}

if($action === 'set_permission'){
    rcPrimaryGuard();
    $rank = isset($_POST['rank_value']) && ctype_digit((string)$_POST['rank_value']) ? (int)$_POST['rank_value'] : 0;
    $enabled = isset($_POST['enabled']) && (string)$_POST['enabled'] === '1' ? 1 : 0;
    if($rank < 1 || $rank > 95 || $rank === 69 || !in_array($rank, rankList(), true)){
        rcReply(false, 'هذه الرتبة غير متاحة لتفويض الترقية.');
    }
    $actor = (int)$data['user_id'];
    $now = time();
    $stmt = $mysqli->prepare("INSERT INTO rank_control_permissions (rank_value, can_promote, updated_by, updated_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE can_promote = VALUES(can_promote), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)");
    if(!$stmt){ rcReply(false, 'تعذر حفظ صلاحية الترقية.'); }
    $stmt->bind_param('iiii', $rank, $enabled, $actor, $now);
    $ok = $stmt->execute();
    $stmt->close();
    if(!$ok){ rcReply(false, 'تعذر حفظ صلاحية الترقية.'); }
    rcRankAudit('promotion_permission', 0, null, $rank, $enabled ? 'Enabled promotion permission' : 'Disabled promotion permission');
    rankControlCache(true);
    rcReply(true, $enabled ? 'تم تفعيل صلاحية الترقية لهذه الرتبة.' : 'تم إيقاف صلاحية الترقية لهذه الرتبة.');
}

if($action === 'grant_owner'){
    rcPrimaryGuard();
    rcPasswordGuard((string)($_POST['owner_password'] ?? ''));
    $lookupType = (string)($_POST['lookup_type'] ?? '');
    $lookupValue = trim((string)($_POST['lookup_value'] ?? ''));
    $lookup = rankControlLookupUser($lookupType, $lookupValue);
    if($lookup['status'] === 'multiple'){
        rcReply(false, 'بيانات البحث تطابق أكثر من حساب. استخدم معرف الحساب (User ID) لتحديد شخص واحد بدقة.');
    }
    if($lookup['status'] !== 'ok' || empty($lookup['users'][0])){
        rcReply(false, 'لم يتم العثور على حساب مطابق. تحقق من المعرف أو البريد أو IP.');
    }
    $target = $lookup['users'][0];
    $targetId = (int)$target['user_id'];
    if($targetId === (int)$data['user_id']){
        rcReply(false, 'حساب المالك الرئيسي لا يحتاج إلى تعيين.');
    }
    if((int)$target['user_rank'] === 100){
        rcReply(false, 'هذا الحساب يحمل رتبة 100 بالفعل.');
    }
    if((int)$target['user_rank'] === 0 || (int)$target['user_bot'] > 0){
        rcReply(false, 'لا يمكن تعيين حساب ضيف أو بوت كمالك.');
    }
    $previousRank = (int)$target['user_rank'];
    $actor = (int)$data['user_id'];
    $now = time();
    $stmt = $mysqli->prepare("INSERT INTO rank_control_owners (user_id, previous_rank, granted_by, granted_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE previous_rank = VALUES(previous_rank), granted_by = VALUES(granted_by), granted_at = VALUES(granted_at)");
    if(!$stmt){ rcReply(false, 'تعذر تسجيل المالك الجديد.'); }
    $stmt->bind_param('iiii', $targetId, $previousRank, $actor, $now);
    $ok = $stmt->execute();
    $stmt->close();
    if(!$ok){ rcReply(false, 'تعذر حفظ تعيين المالك.'); }
    $fullUser = userDetails($targetId);
    userReset($fullUser, 100);
    rcRankAudit('owner_grant', $targetId, $previousRank, 100, 'Granted by the primary owner after password confirmation');
    if(function_exists('redisFlushAll')){ redisFlushAll(); }
    rcReply(true, 'تم تعيين ' . $target['user_name'] . ' مالكاً برتبة 100.');
}

if($action === 'revoke_owner'){
    rcPrimaryGuard();
    rcPasswordGuard((string)($_POST['owner_password'] ?? ''));
    $targetId = isset($_POST['target_id']) && ctype_digit((string)$_POST['target_id']) ? (int)$_POST['target_id'] : 0;
    $cache = rankControlCache();
    $primaryId = (int)($cache['settings']['primary_owner_id'] ?? 0);
    if($targetId <= 0 || $targetId === $primaryId){
        rcReply(false, 'لا يمكن سحب رتبة المالك الرئيسي.');
    }
    $stmt = $mysqli->prepare("SELECT previous_rank FROM rank_control_owners WHERE user_id = ? LIMIT 1");
    if(!$stmt){ rcReply(false, 'تعذر قراءة سجل المالك.'); }
    $stmt->bind_param('i', $targetId);
    $stmt->execute();
    $stmt->bind_result($previousRankValue);
    $hasOwnerRow = $stmt->fetch();
    $stmt->close();
    if(!$hasOwnerRow){
        rcReply(false, 'هذا الحساب ليس مالكاً مفوضاً من خلال الإضافة.');
    }
    $target = userDetails($targetId);
    if(empty($target) || (int)$target['user_rank'] !== 100){
        rcReply(false, 'الحساب لم يعد يحمل رتبة 100.');
    }
    $restoreRank = (int)$previousRankValue;
    if($restoreRank < 1 || $restoreRank > 95 || !validRank($restoreRank) || $restoreRank === 69){
        $restoreRank = 1;
    }
    userReset($target, $restoreRank);
    $mysqli->query("DELETE FROM rank_control_owners WHERE user_id = '$targetId'");
    rcRankAudit('owner_revoke', $targetId, 100, $restoreRank, 'Revoked by the primary owner');
    if(function_exists('redisFlushAll')){ redisFlushAll(); }
    rcReply(true, 'تم سحب رتبة المالك وإعادة الحساب إلى الرتبة ' . $restoreRank . '.');
}

rcReply(false, 'طلب غير معروف.');
?>
