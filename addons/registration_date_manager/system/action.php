<?php
$load_addons = 'registration_date_manager';
require_once __DIR__ . '/../../../system/config_addons.php';
header('Content-Type: application/json; charset=utf-8');

function rdmReply($ok, $message, $extra = array()){
    echo json_encode(array_merge(array('ok'=>(bool)$ok, 'message'=>(string)$message), $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function rdmAdminAllowed(){
    global $data;
    return !empty($data['user_id']) && (int)($data['user_rank'] ?? 0) === 100 && canManageAddons();
}
function rdmProfileOwnerAllowed(){
    global $data;
    return !empty($data['user_id'])
        && (int)($data['user_rank'] ?? 0) === 100
        && (string)($_POST['source'] ?? '') === 'profile';
}
function rdmAvatarUrl($avatar){
    $avatar = basename(str_replace('\\', '/', trim((string)$avatar)));
    if($avatar === '' || $avatar === '.' || $avatar === '..' || !preg_match('/\A[A-Za-z0-9_.-]+\z/D', $avatar)){
        $avatar = 'default_avatar.png';
    }
    if(stripos($avatar, 'default') !== false){
        return 'default_images/avatar/' . $avatar;
    }
    return BOOM_DOMAIN . 'avatar/' . rawurlencode($avatar);
}
function rdmFindUser($id){
    global $mysqli;
    $stmt = $mysqli->prepare('SELECT user_id,user_name,user_email,user_ip,user_tumb,user_join,user_rank,user_bot,user_delete FROM boom_users WHERE user_id = ? AND user_bot = 0 AND user_delete = 0 LIMIT 1');
    if(!$stmt) return null;
    $id = (int)$id;
    $stmt->bind_param('i', $id);
    if(!$stmt->execute()){ $stmt->close(); return null; }
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $user ?: null;
}

$action = (string)($_POST['action'] ?? '');
$isAdminRequest = rdmAdminAllowed();
$isProfileOwnerRequest = rdmProfileOwnerAllowed();
if($action === 'search'){
    if(!$isAdminRequest) rdmReply(false, 'البحث والتعديل من الإضافة مخصصان للمالك صاحب الرتبة 100 فقط.');
    $value = trim((string)($_POST['q'] ?? ''));
    if($value === '' || strlen($value) > 190) rdmReply(false, 'أدخل البريد الإلكتروني أو المعرف أو عنوان IP.');

    $base = 'SELECT user_id,user_name,user_email,user_ip,user_tumb,user_join,user_rank FROM boom_users WHERE user_bot = 0 AND user_delete = 0 AND ';
    if(filter_var($value, FILTER_VALIDATE_EMAIL)){
        $sql = $base . 'user_email = ? ORDER BY user_id DESC LIMIT 20';
        $type = 'email';
    } elseif(filter_var($value, FILTER_VALIDATE_IP)){
        $sql = $base . 'user_ip = ? ORDER BY user_id DESC LIMIT 20';
        $type = 'ip';
    } elseif(ctype_digit($value) && (int)$value > 0){
        $sql = $base . 'user_id = ? LIMIT 1';
        $type = 'id';
    } else {
        rdmReply(false, 'صيغة البحث غير صحيحة. استخدم البريد الإلكتروني أو معرف العضو الرقمي أو عنوان IP.');
    }

    $stmt = $mysqli->prepare($sql);
    if(!$stmt) rdmReply(false, 'تعذر تجهيز البحث.');
    if($type === 'id'){
        $id = (int)$value;
        $stmt->bind_param('i', $id);
    } else {
        $stmt->bind_param('s', $value);
    }
    if(!$stmt->execute()){ $stmt->close(); rdmReply(false, 'تعذر البحث في حسابات الشات.'); }
    $result = $stmt->get_result();
    $users = array();
    if($result){
        while($u = $result->fetch_assoc()){
            $users[] = array(
                'id'=>(int)$u['user_id'],
                'name'=>(string)$u['user_name'],
                'email'=>(string)$u['user_email'],
                'avatar_url'=>rdmAvatarUrl($u['user_tumb']),
                'rank'=>(int)$u['user_rank'],
                'join_text'=>date('Y-m-d', (int)$u['user_join'])
            );
        }
    }
    $stmt->close();
    if(!$users) rdmReply(false, 'لم يتم العثور على حساب عضو مطابق في الشات.');
    rdmReply(true, 'تم العثور على الحسابات المطابقة.', array('users'=>$users));
}

if($action === 'get'){
    if(!$isAdminRequest && !$isProfileOwnerRequest) rdmReply(false, 'زر تعديل تاريخ الانضمام في الملف الشخصي مخصص للرتبة 100 فقط.');
    $id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    if(!$id || $id < 1) rdmReply(false, 'معرف العضو غير صالح.');
    $u = rdmFindUser($id);
    if(!$u) rdmReply(false, 'الحساب غير موجود أو الحساب محذوف أو حساب آلي.');
    $current = date('Y-m-d', (int)$u['user_join']);
    rdmReply(true, 'تم تحميل الحساب.', array('user'=>array(
        'id'=>(int)$u['user_id'],
        'name'=>(string)$u['user_name'],
        'email'=>(string)$u['user_email'],
        'avatar_url'=>rdmAvatarUrl($u['user_tumb']),
        'rank'=>(int)$u['user_rank'],
        'join_date'=>$current
    )));
}

if($action === 'save'){
    if(!$isAdminRequest && !$isProfileOwnerRequest) rdmReply(false, 'تعديل تاريخ الانضمام من الملف الشخصي مخصص للرتبة 100 فقط.');
    $id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $date = trim((string)($_POST['join_date'] ?? ''));
    if(!$id || $id < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) rdmReply(false, 'اختر العضو وتاريخاً صحيحاً.');

    if(!$mysqli->begin_transaction()) rdmReply(false, 'تعذر بدء عملية الحفظ.');
    try {
        $lock = $mysqli->prepare('SELECT user_id,user_join,user_rank,user_bot,user_delete FROM boom_users WHERE user_id = ? LIMIT 1 FOR UPDATE');
        if(!$lock) throw new Exception('تعذر قراءة حساب العضو.');
        $lock->bind_param('i', $id);
        if(!$lock->execute()){ $lock->close(); throw new Exception('تعذر قراءة حساب العضو.'); }
        $res = $lock->get_result();
        $u = $res ? $res->fetch_assoc() : null;
        $lock->close();
        if(!$u || (int)$u['user_delete'] > 0 || (int)$u['user_bot'] > 0){
            throw new Exception('الحساب غير موجود أو الحساب محذوف أو حساب آلي.');
        }

        // CodyChat renders longDate() in the viewing session's timezone.
        // Save the selected day at noon in the manager's session timezone; this
        // minimizes calendar-day shifts for visitors using other timezones.
        try { $tz = new DateTimeZone(date_default_timezone_get()); }
        catch(Throwable $e){ $tz = new DateTimeZone('UTC'); }
        $dt = DateTime::createFromFormat('!Y-m-d H:i:s', $date . ' 12:00:00', $tz);
        $errors = DateTime::getLastErrors();
        if(!$dt || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $dt->format('Y-m-d') !== $date){
            throw new Exception('التاريخ الذي أدخلته غير صحيح.');
        }
        $newJoin = $dt->getTimestamp();
        $oldJoin = (int)$u['user_join'];
        if($newJoin !== $oldJoin){
            // Only the requested join timestamp is changed. All other member fields remain untouched.
            $update = $mysqli->prepare('UPDATE boom_users SET user_join = ? WHERE user_id = ? LIMIT 1');
            if(!$update) throw new Exception('تعذر تجهيز تحديث تاريخ الانضمام.');
            $update->bind_param('ii', $newJoin, $id);
            if(!$update->execute()){ $update->close(); throw new Exception('لم يتم تحديث تاريخ الانضمام.'); }
            $update->close();
        }

        // Read the value back inside the transaction so success is returned only
        // after the requested timestamp is actually present in boom_users.
        $verify = $mysqli->prepare('SELECT user_join FROM boom_users WHERE user_id = ? LIMIT 1');
        if(!$verify) throw new Exception('تعذر التحقق من تاريخ الانضمام بعد التحديث.');
        $verify->bind_param('i', $id);
        if(!$verify->execute()){ $verify->close(); throw new Exception('تعذر التحقق من حفظ التاريخ.'); }
        $verifyResult = $verify->get_result();
        $verifyRow = $verifyResult ? $verifyResult->fetch_assoc() : null;
        $verify->close();
        if(!$verifyRow || (int)$verifyRow['user_join'] !== $newJoin){
            throw new Exception('لم يتم تثبيت التاريخ الجديد في قاعدة البيانات.');
        }
        if(!$mysqli->commit()) throw new Exception('تعذر اعتماد تاريخ الانضمام.');
    } catch(Throwable $e){
        $mysqli->rollback();
        rdmReply(false, $e->getMessage());
    }

    // redisUpdateUser already clears both user and chat-user caches in CodyChat 11.
    if(function_exists('redisUpdateUser')) redisUpdateUser($id);
    rdmReply(true, 'تم حفظ تاريخ الانضمام الجديد في حساب العضو.');
}

rdmReply(false, 'الطلب غير معروف.');
?>
