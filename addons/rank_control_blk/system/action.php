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
    if(!rankControlIsActive() || !rankControlIsPrimaryOwner() || (int)($GLOBALS['data']['user_rank'] ?? 0) !== 100){
        rcReply(false, 'هذه العملية متاحة للمالك الرئيسي فقط.');
    }
}
function rcPasswordGuard($password){
    if(!is_string($password) || $password === '' || !userPassword($password)){
        rcReply(false, 'كلمة مرور المالك الرئيسي غير صحيحة.');
    }
}
function rcReservedRank($rank){
    $rank = (int)$rank;
    return ($rank < 2 || $rank > 99 || in_array($rank, rankControlReservedNumbers(), true));
}
function rcRankUsedByAccount($rank){
    global $mysqli;
    $rank = (int)$rank;
    $stmt = $mysqli->prepare('SELECT user_id FROM boom_users WHERE user_rank = ? LIMIT 1');
    if(!$stmt) return true;
    $stmt->bind_param('i', $rank);
    if(!$stmt->execute()){
        $stmt->close();
        return true;
    }
    $stmt->store_result();
    $used = $stmt->num_rows > 0;
    $stmt->close();
    return $used;
}
function rcFindFreeRank(){
    global $mysqli;
    $defined = array_fill_keys(array_map('intval', rankList()), true);
    $accounts = array();
    $query = $mysqli->query('SELECT DISTINCT user_rank FROM boom_users WHERE user_rank BETWEEN 2 AND 99');
    if(!$query) return 0;
    while($row = $query->fetch_assoc()) $accounts[(int)$row['user_rank']] = true;
    for($rank = 2; $rank <= 99; $rank++){
        if(rcReservedRank($rank) || isset($defined[$rank]) || isset($accounts[$rank])) continue;
        return $rank;
    }
    return 0;
}
function rcValidateRankIcon($icon){
    $icon = trim((string)$icon);
    if($icon === '') return '';
    $icon = basename($icon);
    if(!preg_match('/\A[a-zA-Z0-9_.-]{1,100}\z/D', $icon)) return false;
    $customPath = BOOM_PATH . '/addons/rank_control_blk/files/rank_icons/' . $icon;
    $nativePath = BOOM_PATH . '/default_images/rank/' . $icon;
    $customValid = is_file($customPath) && !is_link($customPath);
    $nativeValid = is_file($nativePath) && !is_link($nativePath);
    if(!$customValid && !$nativeValid) return false;
    return $icon;
}
function rcRankAudit($action, $target, $old, $new, $details){
    rankControlWriteAudit($action, $target, $old, $new, $details);
}
function rcUploadIcon(){
    rcPrimaryGuard();
    if(!isset($_FILES['rank_icon_file']) || !is_array($_FILES['rank_icon_file'])) rcReply(false, 'اختر صورة من معرض الهاتف أولاً.');
    $file = $_FILES['rank_icon_file'];
    if(($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) rcReply(false, 'تعذر استلام الصورة.');
    if((int)$file['size'] < 1 || (int)$file['size'] > 2 * 1024 * 1024) rcReply(false, 'حجم الأيقونة يجب ألا يتجاوز 2 ميجابايت.');
    if(!function_exists('getimagesize')) rcReply(false, 'خادم الاستضافة لا يدعم فحص الصور.');
    $image = @getimagesize($file['tmp_name']);
    if(!$image || empty($image['mime'])) rcReply(false, 'الملف ليس صورة سليمة.');
    $mime = $image['mime'];
    if(function_exists('finfo_open')){
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if($finfo){
            $detected = @finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            if($detected && $detected !== $mime) rcReply(false, 'نوع الصورة غير متطابق.');
        }
    }
    $allowed = array('image/png'=>'png', 'image/jpeg'=>'jpg', 'image/gif'=>'gif', 'image/webp'=>'webp');
    if(!isset($allowed[$mime]) || (int)$image[0] > 1200 || (int)$image[1] > 1200 || ((int)$image[0] * (int)$image[1]) > 1000000){
        rcReply(false, 'استخدم PNG أو JPG أو GIF أو WebP بأبعاد لا تتجاوز 1200×1200.');
    }
    $dir = BOOM_PATH . '/addons/rank_control_blk/files/rank_icons';
    if(!is_dir($dir) || !is_writable($dir)) rcReply(false, 'مجلد معرض الأيقونات غير قابل للكتابة على الاستضافة.');
    try {
        $name = 'rank_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    } catch(Throwable $e) {
        $name = 'rank_' . preg_replace('/[^a-zA-Z0-9]/', '', uniqid('', true)) . '.' . $allowed[$mime];
    }
    if(!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) rcReply(false, 'تعذر حفظ الأيقونة في المعرض.');
    rcReply(true, 'تم رفع الأيقونة إلى المعرض.', array('icon'=>$name, 'url'=>'addons/rank_control_blk/files/rank_icons/' . $name));
}

$action = isset($_POST['action']) ? (string)$_POST['action'] : '';

if($action === 'upload_rank_icon'){
    rcUploadIcon();
}

if($action === 'create_rank'){
    rcPrimaryGuard();
    $name = trim(strip_tags((string)($_POST['rank_name'] ?? '')));
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    if($name === '' || $nameLength > 80) rcReply(false, 'اكتب اسماً للرتبة لا يتجاوز 80 حرفاً.');

    $rankRaw = trim((string)($_POST['rank_value'] ?? ''));
    if($rankRaw === ''){
        $rank = rcFindFreeRank();
        if($rank < 2) rcReply(false, 'لا توجد أرقام متاحة لإنشاء رتبة جديدة من 0 إلى 99.');
    } else {
        if(!ctype_digit($rankRaw)) rcReply(false, 'قوة الرتبة يجب أن تكون رقماً صحيحاً من 0 إلى 99.');
        $rank = (int)$rankRaw;
        if(rcReservedRank($rank)) rcReply(false, 'هذا الرقم محجوز في نظام الشات أو خارج نطاق الرتب الجديدة.');
        if(in_array($rank, array_map('intval', rankList()), true) || rcRankUsedByAccount($rank)){
            rcReply(false, 'رقم القوة مستخدم بالفعل. اختر رقماً متاحاً.');
        }
    }

    $iconValue = rcValidateRankIcon((string)($_POST['rank_icon'] ?? ''));
    if($iconValue === false) rcReply(false, 'الأيقونة المختارة غير موجودة أو غير صالحة.');
    $group = $rank >= 70 ? 'staff' : 'member';
    $actor = (int)$data['user_id'];
    $now = time();
    $stmt = $mysqli->prepare('INSERT INTO rank_control_ranks (rank_value, rank_name, rank_icon, rank_group, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if(!$stmt) rcReply(false, 'تعذر تجهيز إنشاء الرتبة.');
    $stmt->bind_param('isssiii', $rank, $name, $iconValue, $group, $actor, $now, $now);
    $ok = $stmt->execute();
    $stmt->close();
    if(!$ok) rcReply(false, 'تعذر حفظ الرتبة. ربما تم حجز الرقم في عملية أخرى؛ حدّث الصفحة وحاول مجدداً.');

    rcRankAudit('rank_create', 0, null, $rank, $name);
    rankControlCache(true);
    rcReply(true, 'تم إنشاء الرتبة بقوة ' . $rank . ' بنجاح.', array('rank_value'=>$rank));
}

if($action === 'update_rank'){
    rcPrimaryGuard();
    $rankRaw = trim((string)($_POST['rank_value'] ?? ''));
    if($rankRaw === '' || !ctype_digit($rankRaw)) rcReply(false, 'رقم الرتبة غير صحيح.');
    $rank = (int)$rankRaw;
    if($rank < 0 || $rank > 100 || !in_array($rank, array_map('intval', rankList()), true)){
        rcReply(false, 'هذه الرتبة غير موجودة في نظام الشات.');
    }
    $name = trim(strip_tags((string)($_POST['rank_name'] ?? '')));
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    if($name === '' || $nameLength > 80) rcReply(false, 'اسم الرتبة مطلوب ولا يتجاوز 80 حرفاً.');

    $iconRaw = trim((string)($_POST['rank_icon'] ?? '__keep__'));
    if($iconRaw === '__keep__'){
        $existing = rankControlGetCustomRank($rank);
        $iconValue = $existing !== null ? basename((string)($existing['rank_icon'] ?? '')) : basename((string)rankIcon($rank));
        if($iconValue !== ''){
            $validated = rcValidateRankIcon($iconValue);
            if($validated === false) $iconValue = '';
            else $iconValue = $validated;
        }
    } else {
        $iconValue = rcValidateRankIcon($iconRaw);
        if($iconValue === false) rcReply(false, 'الأيقونة المختارة غير موجودة أو غير صالحة.');
    }

    $existing = rankControlGetCustomRank($rank);
    $group = !empty($existing['rank_group']) ? (string)$existing['rank_group'] : ($rank >= 70 ? 'staff' : 'member');
    $actor = (int)$data['user_id'];
    $now = time();
    $stmt = $mysqli->prepare('INSERT INTO rank_control_ranks (rank_value, rank_name, rank_icon, rank_group, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE rank_name = VALUES(rank_name), rank_icon = VALUES(rank_icon), rank_group = VALUES(rank_group), updated_at = VALUES(updated_at)');
    if(!$stmt) rcReply(false, 'تعذر تجهيز حفظ تعديل الرتبة.');
    $stmt->bind_param('isssiii', $rank, $name, $iconValue, $group, $actor, $now, $now);
    $ok = $stmt->execute();
    $stmt->close();
    if(!$ok) rcReply(false, 'تعذر حفظ تعديل الرتبة.');

    rcRankAudit('rank_update', 0, $rank, $rank, $name);
    rankControlCache(true);
    rcReply(true, 'تم تعديل اسم الرتبة وأيقونتها بنجاح.');
}

if($action === 'save_permissions'){
    rcPrimaryGuard();
    $raw = (string)($_POST['permissions'] ?? '');
    $permissions = json_decode($raw, true);
    if(!is_array($permissions)) rcReply(false, 'تعذر قراءة إعدادات صلاحيات الرفع والخفض.');

    $allowedRanks = array_fill_keys(array_map('intval', rankList()), true);
    foreach($permissions as $rankKey => $enabledValue){
        $rankText = (string)$rankKey;
        if(!ctype_digit($rankText)) rcReply(false, 'تحتوي القائمة على رقم رتبة غير صحيح.');
        $rank = (int)$rankText;
        if($rank < 2 || $rank > 99 || $rank === 69 || !isset($allowedRanks[$rank])){
            rcReply(false, 'تحتوي القائمة على رتبة لا يسمح لها بصلاحية الرفع والخفض.');
        }
        if(!in_array((int)$enabledValue, array(0,1), true)) rcReply(false, 'قيمة صلاحية الرفع والخفض غير صحيحة.');
    }

    $actor = (int)$data['user_id'];
    $now = time();
    if(!$mysqli->begin_transaction()) rcReply(false, 'تعذر بدء حفظ الصلاحيات.');
    $reset = $mysqli->prepare('UPDATE rank_control_permissions SET can_promote = 0, updated_by = ?, updated_at = ?');
    if(!$reset){ $mysqli->rollback(); rcReply(false, 'تعذر تجهيز تحديث الصلاحيات.'); }
    $reset->bind_param('ii', $actor, $now);
    $resetOk = $reset->execute();
    $reset->close();
    if(!$resetOk){ $mysqli->rollback(); rcReply(false, 'تعذر تحديث الصلاحيات الحالية.'); }

    $save = $mysqli->prepare('INSERT INTO rank_control_permissions (rank_value, can_promote, updated_by, updated_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE can_promote = VALUES(can_promote), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)');
    if(!$save){ $mysqli->rollback(); rcReply(false, 'تعذر تجهيز حفظ صلاحيات الرتب.'); }
    $saveOk = true;
    foreach($permissions as $rankKey => $enabledValue){
        $rank = (int)$rankKey;
        $enabled = (int)$enabledValue;
        $save->bind_param('iiii', $rank, $enabled, $actor, $now);
        if(!$save->execute()){ $saveOk = false; break; }
    }
    $save->close();
    if(!$saveOk){ $mysqli->rollback(); rcReply(false, 'تعذر حفظ أحد إعدادات الصلاحيات، ولم يتم تطبيق أي تغيير.'); }
    if(!$mysqli->commit()){ $mysqli->rollback(); rcReply(false, 'تعذر اعتماد حفظ الصلاحيات.'); }

    rcRankAudit('rank_change_permissions_save', 0, null, null, 'Saved promotion and demotion permissions');
    rankControlCache(true);
    rcReply(true, 'تم حفظ صلاحيات رفع وخفض الرتب. الرتب المفعّل لها الخيار تستطيع تغيير رتب جميع الأعضاء الأقل منها ضمن الحدود المحددة.');
}

if($action === 'grant_owner'){
    rcPrimaryGuard();
    rcPasswordGuard((string)($_POST['owner_password'] ?? ''));

    $lookupValue = trim((string)($_POST['lookup_value'] ?? ''));
    if($lookupValue === '') rcReply(false, 'أدخل البريد أو معرف الحساب أو IP.');
    if(filter_var($lookupValue, FILTER_VALIDATE_EMAIL)) $lookupType = 'email';
    elseif(filter_var($lookupValue, FILTER_VALIDATE_IP)) $lookupType = 'ip';
    elseif(ctype_digit($lookupValue) && (int)$lookupValue > 0) $lookupType = 'id';
    else $lookupType = 'username';

    $lookup = rankControlLookupUser($lookupType, $lookupValue);
    if($lookup['status'] === 'multiple') rcReply(false, 'هذه البيانات تطابق أكثر من حساب. استخدم معرف الحساب الرقمي لتحديد حساب واحد بدقة.');
    if($lookup['status'] !== 'ok' || empty($lookup['users'][0])) rcReply(false, 'لم يتم العثور على حساب مطابق. تحقق من البيانات.');
    $targetId = (int)$lookup['users'][0]['user_id'];
    $primaryId = (int)(rankControlCache()['settings']['primary_owner_id'] ?? 0);
    if($targetId <= 0 || $targetId === (int)$data['user_id'] || $targetId === $primaryId) rcReply(false, 'لا يمكن تفويض حساب المالك الرئيسي أو الحساب الحالي.');

    $actor = (int)$data['user_id'];
    $now = time();
    if(!$mysqli->begin_transaction()) rcReply(false, 'تعذر بدء عملية التفويض.');
    $userStmt = $mysqli->prepare('SELECT * FROM boom_users WHERE user_id = ? AND user_delete = 0 LIMIT 1 FOR UPDATE');
    if(!$userStmt){ $mysqli->rollback(); rcReply(false, 'تعذر قراءة الحساب المطلوب بأمان.'); }
    $userStmt->bind_param('i', $targetId);
    if(!$userStmt->execute()){
        $userStmt->close();
        $mysqli->rollback();
        rcReply(false, 'تعذر قراءة الحساب المطلوب.');
    }
    $userResult = $userStmt->get_result();
    $fullUser = $userResult ? $userResult->fetch_assoc() : null;
    $userStmt->close();
    if(empty($fullUser)){
        $mysqli->rollback();
        rcReply(false, 'الحساب غير موجود أو محذوف. لم يتم التفويض.');
    }
    $previousRank = (int)$fullUser['user_rank'];
    if((int)$fullUser['user_bot'] > 0 || $previousRank < 1 || $previousRank >= 100 || $previousRank === 69 || !validRank($previousRank)){
        $mysqli->rollback();
        rcReply(false, 'لا يمكن تفويض حساب ضيف أو بوت أو حساب لا يحمل رتبة عادية معروفة.');
    }
    $stmt = $mysqli->prepare('INSERT INTO rank_control_owners (user_id, previous_rank, granted_by, granted_at) VALUES (?, ?, ?, ?)');
    if(!$stmt){ $mysqli->rollback(); rcReply(false, 'تعذر تجهيز سجل التفويض.'); }
    $stmt->bind_param('iiii', $targetId, $previousRank, $actor, $now);
    $inserted = $stmt->execute();
    $stmt->close();
    if(!$inserted){ $mysqli->rollback(); rcReply(false, 'تعذر تسجيل التفويض. قد يكون الحساب مفوضاً بالفعل.'); }

    // Temporary owner delegation changes only the rank; do not reset VIP, profile,
    // room, visibility, cover, font, or other account data through userReset().
    if(!rankControlSetRank($targetId, $previousRank, 100, false)){
        $mysqli->rollback();
        if(function_exists('redisFlushAll')) redisFlushAll();
        rcReply(false, 'تعذر تعيين رتبة المالك دون تغيير بيانات الحساب الأخرى.');
    }
    $verify = $mysqli->prepare('SELECT user_rank FROM boom_users WHERE user_id = ? LIMIT 1');
    if(!$verify){ $mysqli->rollback(); if(function_exists('redisFlushAll')) redisFlushAll(); rcReply(false, 'تعذر التحقق من تعيين رتبة المالك.'); }
    $verify->bind_param('i', $targetId);
    $verify->execute();
    $verify->bind_result($assignedRank);
    $assigned = $verify->fetch();
    $verify->close();
    if(!$assigned || (int)$assignedRank !== 100){
        $mysqli->rollback();
        if(function_exists('redisFlushAll')) redisFlushAll();
        rcReply(false, 'لم يتم تثبيت رتبة المالك، لذلك أُلغي التفويض.');
    }
    if(!$mysqli->commit()){
        $mysqli->rollback();
        if(function_exists('redisFlushAll')) redisFlushAll();
        rcReply(false, 'تعذر اعتماد التفويض في قاعدة البيانات.');
    }
    rcRankAudit('owner_grant', $targetId, $previousRank, 100, 'Granted by primary owner after password confirmation');
    if(function_exists('redisFlushAll')) redisFlushAll();
    rcReply(true, 'تم تفويض ' . (string)$fullUser['user_name'] . ' كمالك برتبة 100.');
}

if($action === 'revoke_owner'){
    rcPrimaryGuard();
    rcPasswordGuard((string)($_POST['owner_password'] ?? ''));
    $targetId = isset($_POST['target_id']) && ctype_digit((string)$_POST['target_id']) ? (int)$_POST['target_id'] : 0;
    $cache = rankControlCache();
    $primaryId = (int)($cache['settings']['primary_owner_id'] ?? 0);
    if($targetId <= 0 || $targetId === $primaryId || $targetId === (int)$data['user_id']) rcReply(false, 'لا يمكن إلغاء تفويض المالك الرئيسي أو الحساب الحالي.');

    if(!$mysqli->begin_transaction()) rcReply(false, 'تعذر بدء إلغاء التفويض.');
    $stmt = $mysqli->prepare('SELECT previous_rank FROM rank_control_owners WHERE user_id = ? LIMIT 1 FOR UPDATE');
    if(!$stmt){ $mysqli->rollback(); rcReply(false, 'تعذر قراءة سجل التفويض.'); }
    $stmt->bind_param('i', $targetId);
    $stmt->execute();
    $stmt->bind_result($previousRankValue);
    $hasOwnerRow = $stmt->fetch();
    $stmt->close();
    if(!$hasOwnerRow){ $mysqli->rollback(); rcReply(false, 'هذا الحساب ليس مالكاً مفوضاً من خلال الإضافة.'); }

    $userStmt = $mysqli->prepare('SELECT * FROM boom_users WHERE user_id = ? LIMIT 1 FOR UPDATE');
    if(!$userStmt){ $mysqli->rollback(); rcReply(false, 'تعذر قراءة حساب المالك المفوض.'); }
    $userStmt->bind_param('i', $targetId);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $target = $userResult ? $userResult->fetch_assoc() : null;
    $userStmt->close();
    if(empty($target) || (int)$target['user_rank'] !== 100){ $mysqli->rollback(); rcReply(false, 'الحساب لم يعد يحمل رتبة المالك 100.'); }

    $restoreRank = (int)$previousRankValue;
    if($restoreRank < 1 || $restoreRank > 99 || $restoreRank === 69 || !validRank($restoreRank)) $restoreRank = 1;
    // Restore just the saved rank. Preserve all account data accumulated while delegated.
    if(!rankControlSetRank($targetId, 100, $restoreRank, false)){
        $mysqli->rollback();
        if(function_exists('redisFlushAll')) redisFlushAll();
        rcReply(false, 'تعذر إعادة الرتبة السابقة؛ لم يتم إلغاء التفويض.');
    }

    $verify = $mysqli->prepare('SELECT user_rank FROM boom_users WHERE user_id = ? LIMIT 1');
    if(!$verify){ $mysqli->rollback(); if(function_exists('redisFlushAll')) redisFlushAll(); rcReply(false, 'تعذر التحقق من استعادة الرتبة.'); }
    $verify->bind_param('i', $targetId);
    $verify->execute();
    $verify->bind_result($restoredRank);
    $restored = $verify->fetch();
    $verify->close();
    if(!$restored || (int)$restoredRank !== $restoreRank){
        $mysqli->rollback();
        if(function_exists('redisFlushAll')) redisFlushAll();
        rcReply(false, 'تعذر استعادة الرتبة السابقة؛ لم يتم حذف سجل التفويض.');
    }
    $delete = $mysqli->prepare('DELETE FROM rank_control_owners WHERE user_id = ? LIMIT 1');
    if(!$delete){ $mysqli->rollback(); if(function_exists('redisFlushAll')) redisFlushAll(); rcReply(false, 'تعذر تجهيز حذف سجل التفويض.'); }
    $delete->bind_param('i', $targetId);
    $deleted = $delete->execute();
    $delete->close();
    if(!$deleted){ $mysqli->rollback(); if(function_exists('redisFlushAll')) redisFlushAll(); rcReply(false, 'تعذر حذف سجل التفويض.'); }
    if(!$mysqli->commit()){
        $mysqli->rollback();
        if(function_exists('redisFlushAll')) redisFlushAll();
        rcReply(false, 'تعذر اعتماد إلغاء التفويض.');
    }

    rcRankAudit('owner_revoke', $targetId, 100, $restoreRank, 'Revoked by primary owner');
    if(function_exists('redisFlushAll')) redisFlushAll();
    rcReply(true, 'تم إلغاء التفويض وإعادة الحساب إلى رتبته السابقة (' . $restoreRank . ').');
}

rcReply(false, 'الطلب غير معروف.');
?>
