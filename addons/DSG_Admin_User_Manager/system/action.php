<?php
$load_addons = 'DSG_Admin_User_Manager';
require_once('../../../system/config_addons.php');

// Upgrade legacy installs before any transaction or row lock is opened.
if(!dsgPermissionSchemaReady() || !dsgAdminTableExists('boom_dsg_admin_likes') || !dsgAdminTableExists('boom_dsg_user_manager_limits')){
    if(!dsgEnsureSchema()){
        echo boomCode(0, array('error' => 'تعذر تهيئة قاعدة بيانات الإضافة.'));
        exit;
    }
}

// Only the platform's addon managers may change the addon's access setting.
if(isset($_POST['action']) && $_POST['action'] === 'upgrade_schema'){
    if(!dsgCanManageAddonSettings()){ echo boomCode(0,array('error'=>'غير مصرح لك بترقية قاعدة بيانات الإضافة.')); exit; }
    if(!dsgEnsureSchema()){ echo boomCode(0,array('error'=>'تعذر تهيئة قاعدة بيانات الإضافة.')); exit; }
    echo boomCode(1,array('message'=>'تمت تهيئة جداول الإضافة بنجاح.')); exit;
}

if(isset($_POST['set_DSG_Admin_User_Manager_access'])){
    if(!dsgCanManageAddonSettings()){
        echo boomCode(0, array('error' => 'غير مصرح لك بتغيير إعدادات الإضافة.'));
        exit;
    }
    $rank = filter_var($_POST['set_DSG_Admin_User_Manager_access'], FILTER_VALIDATE_INT);
    if($rank === false || $rank < 1 || $rank > 100 || !dsgSaveAddonAccess($rank)){
        echo boomCode(0, array('error' => 'تعذر حفظ إعدادات الصلاحيات.'));
        exit;
    }
    echo boomCode(1, array('message' => 'تم حفظ إعدادات الصلاحيات بنجاح.'));
    exit;
}

if(isset($_POST['action']) && $_POST['action'] === 'save_rank_permissions'){
    if(!dsgCanManageAddonSettings()){
        echo boomCode(0, array('error' => 'غير مصرح لك بتغيير صلاحيات الرتب.'));
        exit;
    }
    if(!dsgEnsureSchema()){
        echo boomCode(0, array('error' => 'تعذر تهيئة جدول صلاحيات الرتب.'));
        exit;
    }
    $raw = (string)($_POST['permissions'] ?? '');
    $permissions = json_decode($raw, true);
    if(!is_array($permissions)){
        echo boomCode(0, array('error' => 'بيانات صلاحيات الرتب غير صالحة.'));
        exit;
    }
    $allowedRanks = array_fill_keys(dsgAdministrativeRanks(), true);
    $fields = array('member_level','member_gold','member_ruby','member_likes','self_level','self_gold','self_ruby','self_likes','notify_member');
    foreach($permissions as $rankKey => $values){
        $rankText = (string)$rankKey;
        if(!ctype_digit($rankText) || !isset($allowedRanks[(int)$rankText]) || !is_array($values) || count($values) !== count($fields)){
            echo boomCode(0, array('error' => 'تحتوي الصلاحيات على رتبة غير إدارية أو غير معروفة.'));
            exit;
        }
        foreach($fields as $field){
            if(!isset($values[$field]) || !is_scalar($values[$field]) || !in_array((string)$values[$field], array('0','1'), true)){
                echo boomCode(0, array('error' => 'أحد مفاتيح صلاحيات الرتبة غير صالح.'));
                exit;
            }
        }
    }
    if(count($permissions) !== count($allowedRanks)){
        echo boomCode(0, array('error' => 'قائمة الرتب الإدارية غير مكتملة. حدّث الصفحة ثم أعد الحفظ.'));
        exit;
    }
    if(!$mysqli->begin_transaction()){
        echo boomCode(0, array('error' => 'تعذر بدء حفظ صلاحيات الرتب.'));
        exit;
    }
    $stmt = $mysqli->prepare('INSERT INTO boom_dsg_user_manager_permissions (rank_value,member_level,member_gold,member_ruby,member_likes,self_level,self_gold,self_ruby,self_likes,notify_member,updated_by,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE member_level=VALUES(member_level),member_gold=VALUES(member_gold),member_ruby=VALUES(member_ruby),member_likes=VALUES(member_likes),self_level=VALUES(self_level),self_gold=VALUES(self_gold),self_ruby=VALUES(self_ruby),self_likes=VALUES(self_likes),notify_member=VALUES(notify_member),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)');
    if(!$stmt){
        $mysqli->rollback();
        echo boomCode(0, array('error' => 'تعذر تجهيز حفظ الصلاحيات.'));
        exit;
    }
    $actorId = (int)$data['user_id'];
    $now = time();
    $saveOk = true;
    foreach($permissions as $rankKey => $values){
        $rank = (int)$rankKey;
        $memberLevel = (int)$values['member_level'];
        $memberGold = (int)$values['member_gold'];
        $memberRuby = (int)$values['member_ruby'];
        $memberLikes = (int)$values['member_likes'];
        $selfLevel = (int)$values['self_level'];
        $selfGold = (int)$values['self_gold'];
        $selfRuby = (int)$values['self_ruby'];
        $selfLikes = (int)$values['self_likes'];
        $notifyMember = (int)$values['notify_member'];
        $stmt->bind_param('iiiiiiiiiiii', $rank, $memberLevel, $memberGold, $memberRuby, $memberLikes, $selfLevel, $selfGold, $selfRuby, $selfLikes, $notifyMember, $actorId, $now);
        if(!$stmt->execute()){ $saveOk = false; break; }
    }
    $stmt->close();
    if(!$saveOk || !$mysqli->commit()){
        $mysqli->rollback();
        echo boomCode(0, array('error' => 'تعذر حفظ الصلاحيات كاملة؛ لم يتم اعتماد التغييرات.'));
        exit;
    }
    echo boomCode(1, array('message' => 'تم حفظ صلاحيات جميع الرتب الإدارية بنجاح.'));
    exit;
}

if(isset($_POST['action']) && $_POST['action'] === 'save_limits'){
    if(!dsgCanManageAddonSettings()){ echo boomCode(0,array('error'=>'غير مصرح لك بتغيير حدود الرفع.')); exit; }
    if(!dsgEnsureSchema()){ echo boomCode(0,array('error'=>'تعذر تهيئة جدول حدود الرفع.')); exit; }
    $limits = json_decode((string)($_POST['limits'] ?? ''), true);
    $allowedStats = array('level','gold','ruby','likes');
    if(!is_array($limits) || count($limits) !== count($allowedStats)){ echo boomCode(0,array('error'=>'بيانات حدود الباقات غير مكتملة.')); exit; }
    foreach($allowedStats as $stat){
        if(!isset($limits[$stat]) || !is_array($limits[$stat])){ echo boomCode(0,array('error'=>'إعداد حد إحدى الباقات مفقود.')); exit; }
        $unlimited = (string)($limits[$stat]['is_unlimited'] ?? '');
        $maxRaw = (string)($limits[$stat]['max_value'] ?? '');
        if(!in_array($unlimited, array('0','1'), true)){ echo boomCode(0,array('error'=>'اختيار الرفع غير المحدود غير صالح.')); exit; }
        if($unlimited === '0' && ($maxRaw === '' || !preg_match('/^\d{1,19}$/D', $maxRaw))){ echo boomCode(0,array('error'=>'أدخل حدّاً رقمياً صحيحاً لكل باقة.')); exit; }
        if($unlimited === '0'){
            $maxNorm = ltrim($maxRaw, '0');
            if($maxNorm === '') $maxNorm = '0';
            $dbLimit = ($stat === 'likes') ? '9007199254740991' : '2147483647';
            if(strlen($maxNorm) > strlen($dbLimit) || (strlen($maxNorm) === strlen($dbLimit) && strcmp($maxNorm, $dbLimit) > 0)){
                echo boomCode(0,array('error'=>'الحد المحدد لإحدى الباقات يتجاوز سعة تخزين الشات.'));
                exit;
            }
        }
    }
    if(!$mysqli->begin_transaction()){ echo boomCode(0,array('error'=>'تعذر بدء حفظ حدود الباقات.')); exit; }
    $stmt=$mysqli->prepare('INSERT INTO boom_dsg_user_manager_limits (stat_key,is_unlimited,max_value,updated_by,updated_at) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE is_unlimited=VALUES(is_unlimited),max_value=VALUES(max_value),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)');
    if(!$stmt){ $mysqli->rollback(); echo boomCode(0,array('error'=>'تعذر تجهيز حفظ الحدود.')); exit; }
    $actorId=(int)$data['user_id']; $now=time(); $ok=true;
    foreach($allowedStats as $stat){
        $unlimited=(int)$limits[$stat]['is_unlimited'];
        $maxValue=$unlimited ? '0' : (string)$limits[$stat]['max_value'];
        $stmt->bind_param('sisii',$stat,$unlimited,$maxValue,$actorId,$now);
        if(!$stmt->execute()){ $ok=false; break; }
    }
    $stmt->close();
    if(!$ok || !$mysqli->commit()){ $mysqli->rollback(); echo boomCode(0,array('error'=>'تعذر حفظ الحدود كاملة؛ لم يتم اعتماد التغييرات.')); exit; }
    echo boomCode(1,array('message'=>'تم حفظ حدود المستوى والذهب والياقوت والإعجابات.')); exit;
}

if(isset($_POST['action']) && $_POST['action'] === 'reset_all_members_stat'){
    if(!dsgCanManageAddonSettings()){
        echo boomCode(0, array('error'=>'غير مصرح لك باستخدام إعدادات التصفير.'));
        exit;
    }
    if(!dsgEnsureSchema()){
        echo boomCode(0, array('error'=>'تعذر تهيئة قاعدة بيانات الإضافة.'));
        exit;
    }

    $stat = (string)($_POST['stat'] ?? '');
    $userColumns = array('level'=>'user_level', 'gold'=>'user_gold', 'ruby'=>'user_ruby');
    $experienceColumns = array(
        'exp_week'=>'exp_week',
        'exp_month'=>'exp_month',
        'exp_total'=>'exp_total'
    );
    $labels = array(
        'level'=>'المستوى',
        'gold'=>'الذهب',
        'ruby'=>'الياقوت',
        'likes'=>'الإعجابات الإدارية الإضافية',
        'exp_week'=>'الخبرة الأسبوعية',
        'exp_month'=>'الخبرة الشهرية',
        'exp_total'=>'الخبرة طوال الوقت'
    );
    if(!isset($labels[$stat])){
        echo boomCode(0, array('error'=>'خاصية التصفير غير معروفة.'));
        exit;
    }

    $isExperienceReset = isset($experienceColumns[$stat]);
    if(($stat === 'level' || $isExperienceReset) && (!isset($setting['use_level']) || (int)$setting['use_level'] !== 1)){
        echo boomCode(0, array('error'=>'نظام المستوى والخبرة الأصلي غير مفعّل.'));
        exit;
    }
    if(($stat === 'gold' || $stat === 'ruby') && (!isset($setting['use_wallet']) || (int)$setting['use_wallet'] !== 1)){
        echo boomCode(0, array('error'=>'نظام المحفظة الأصلي غير مفعّل.'));
        exit;
    }
    if($stat === 'likes' && (!isset($setting['use_like']) || (int)$setting['use_like'] !== 1 || !dsgAdminTableExists('boom_dsg_admin_likes'))){
        echo boomCode(0, array('error'=>'نظام الإعجابات الإدارية غير مفعّل.'));
        exit;
    }

    // Reset applies directly to active accounts in ranks 0-100, including the owner.
    // Each XP operation touches exactly one boom_exp counter and never changes user_level.
    $rankWhere = 'user_rank BETWEEN 0 AND 100 AND user_delete = 0';
    $accountCountResult = $mysqli->query('SELECT COUNT(*) AS total FROM boom_users WHERE ' . $rankWhere);
    if(!$accountCountResult){
        echo boomCode(0, array('error'=>'تعذر حساب الأعضاء المستهدفين.'));
        exit;
    }
    $accountCountRow = $accountCountResult->fetch_assoc();
    $accountCount = (int)($accountCountRow['total'] ?? 0);
    $oldTotal = '0';
    $affectedRows = 0;

    if(!$mysqli->begin_transaction()){
        echo boomCode(0, array('error'=>'تعذر بدء عملية التصفير.'));
        exit;
    }
    try {
        if($stat === 'likes'){
            $sumQuery = $mysqli->query("SELECT COUNT(*) AS total_users, COALESCE(SUM(al.bonus_likes),0) AS old_total FROM boom_dsg_admin_likes al INNER JOIN boom_users u ON u.user_id = al.user_id WHERE u.user_rank BETWEEN 0 AND 100 AND u.user_delete = 0 AND al.bonus_likes > 0");
            if(!$sumQuery) throw new Exception('تعذر قراءة أرصدة الإعجابات الإدارية.');
            $sumRow = $sumQuery->fetch_assoc();
            $affectedRows = (int)($sumRow['total_users'] ?? 0);
            $oldTotal = (string)($sumRow['old_total'] ?? '0');
            if(!$mysqli->query("UPDATE boom_dsg_admin_likes al INNER JOIN boom_users u ON u.user_id = al.user_id SET al.bonus_likes = 0 WHERE u.user_rank BETWEEN 0 AND 100 AND u.user_delete = 0")){
                throw new Exception('تعذر تصفير الإعجابات الإدارية.');
            }
        } elseif($isExperienceReset){
            $expColumn = $experienceColumns[$stat];
            $sumQuery = $mysqli->query("SELECT COUNT(*) AS total_users, COALESCE(SUM(e.{$expColumn}),0) AS old_total FROM boom_exp e INNER JOIN boom_users u ON u.user_id = e.uid WHERE u.user_rank BETWEEN 0 AND 100 AND u.user_delete = 0 AND e.{$expColumn} > 0");
            if(!$sumQuery) throw new Exception('تعذر قراءة عداد الخبرة قبل التصفير.');
            $sumRow = $sumQuery->fetch_assoc();
            $affectedRows = (int)($sumRow['total_users'] ?? 0);
            $oldTotal = (string)($sumRow['old_total'] ?? '0');
            $resetQuery = $mysqli->query("UPDATE boom_exp e INNER JOIN boom_users u ON u.user_id = e.uid SET e.{$expColumn} = 0 WHERE u.user_rank BETWEEN 0 AND 100 AND u.user_delete = 0");
            if(!$resetQuery) throw new Exception('تعذر تصفير عداد ' . $labels[$stat] . '.');
        } else {
            $column = $userColumns[$stat];
            $sumQuery = $mysqli->query("SELECT COALESCE(SUM({$column}),0) AS old_total FROM boom_users WHERE {$rankWhere}");
            if(!$sumQuery) throw new Exception('تعذر قراءة القيم الحالية.');
            $sumRow = $sumQuery->fetch_assoc();
            $oldTotal = (string)($sumRow['old_total'] ?? '0');

            // Level reset changes the level only. XP counters are reset only by their own buttons.
            $update = $mysqli->prepare("UPDATE boom_users SET {$column} = 0 WHERE {$rankWhere}");
            if(!$update) throw new Exception('تعذر تجهيز تصفير بيانات الأعضاء.');
            if(!$update->execute()){
                $update->close();
                throw new Exception('تعذر تصفير بيانات الأعضاء.');
            }
            $affectedRows = (int)$update->affected_rows;
            $update->close();
        }

        if(!$mysqli->commit()) throw new Exception('تعذر اعتماد عملية التصفير.');
    } catch(Exception $e){
        $mysqli->rollback();
        echo boomCode(0, array('error'=>$e->getMessage()));
        exit;
    }

    // Clear user/chat caches after the committed database update.
    $ids = $mysqli->query('SELECT user_id FROM boom_users WHERE user_rank BETWEEN 0 AND 100 AND user_delete = 0');
    if($ids){
        while($idRow = $ids->fetch_assoc()){
            $refreshId = (int)$idRow['user_id'];
            if(function_exists('redisUpdateUser')) redisUpdateUser($refreshId);
            if(function_exists('redisUpdateChatUser')) redisUpdateChatUser($refreshId);
        }
    }

    $actorInfo = dsgCurrentAdministrativeRank();
    $actorRank = (int)($actorInfo['rank'] ?? 0);
    if($actorRank >= 70 && $actorRank < 100 && dsgIsAdministrativeRank($actorRank)){
        $systemText = 'قام ' . (string)($data['user_name'] ?? 'إداري') . ' بتصفير ' . $labels[$stat] . ' لجميع الحسابات ذات الرتب من 0 إلى 100، بما فيها المالك 100؛ عدد الحسابات: ' . $accountCount . '؛ مجموع القيم السابقة: ' . number_format((float)$oldTotal);
        if($isExperienceReset){
            $systemText .= '؛ تم تصفير عداد الخبرة المحدد فقط دون تغيير المستوى أو عدادات الخبرة الأخرى.';
        }
        if($stat === 'level'){
            $systemText .= '؛ لم يتم تغيير أي عداد خبرة.';
        }
        dsgWriteSystemConsoleLog($systemText, 0);
    }

    $message = 'تم تصفير ' . $labels[$stat] . ' في قاعدة البيانات للحسابات الفعالة ذات الرتب من 0 إلى 100، بما فيها المالك 100. عدد الحسابات: ' . $accountCount . '.';
    if($isExperienceReset){
        $message .= ' تم تصفير هذا العداد وحده؛ لم يتغير المستوى ولا أي عداد خبرة آخر.';
    }
    if($stat === 'level'){
        $message .= ' تم تغيير المستوى فقط دون المساس بالخبرة الحالية أو الأسبوعية أو الشهرية أو الإجمالية.';
    }
    if($stat === 'likes'){
        $message .= ' تم تصفير رصيد الإعجابات الإدارية الإضافية فقط؛ لم يتم التعامل مع أي مصدر إعجابات آخر.';
    }
    echo boomCode(1, array('message'=>$message, 'accounts'=>$accountCount, 'changed'=>$affectedRows));
    exit;
}

if(isset($_POST['action']) && $_POST['action'] === 'get_admin_like_bonus'){
    $targetId = isset($_POST['target']) ? filter_var($_POST['target'], FILTER_VALIDATE_INT) : false;
    if($targetId === false || $targetId <= 0){ echo boomCode(0,array('error'=>'رقم العضو غير صالح.')); exit; }
    // This endpoint returns only the DSG administrative bonus. It never reads
    // boom_pro_like or any table owned by the Purchase Store add-on.
    echo boomCode(1,array('bonus'=>dsgGetAdminLikes((int)$targetId))); exit;
}

if(isset($_POST['action']) && $_POST['action'] === 'get_admin_like_leaderboard'){
    if(!isset($setting['use_like']) || (int)$setting['use_like'] !== 1 || !dsgAdminTableExists('boom_dsg_admin_likes')){
        echo boomCode(0,array('error'=>'نظام الإعجابات الإدارية غير مفعّل.')); exit;
    }
    require_once('../../../system/function_leaderboard.php');
    $sql = "SELECT u.user_id,u.user_name,u.user_tumb,u.user_rank,u.user_color,al.bonus_likes AS admin_like_count
        FROM boom_users u
        INNER JOIN boom_dsg_admin_likes al ON al.user_id=u.user_id
        WHERE u.user_rank > 0 AND u.user_bot=0 AND u.user_delete=0 AND al.bonus_likes > 0
        ORDER BY al.bonus_likes DESC,u.user_id ASC LIMIT 100";
    $result=$mysqli->query($sql);
    if(!$result){ echo boomCode(0,array('error'=>'تعذر تحميل ترتيب الإعجابات الإدارية.')); exit; }
    $html=''; $rank=1;
    while($lead=$result->fetch_assoc()){
        $html .= createLeader($lead,$rank,'admin_like_count',likeIcon());
        $rank++;
    }
    if($html==='') $html=emptyZone($lang['no_data']);
    echo boomCode(1,array('html'=>$html)); exit;
}

if(isset($_POST['action']) && $_POST['action'] === 'search_user'){
    if(!dsgCanAccessManager()){
        echo boomCode(0, array('error' => 'ليست لديك صلاحية استخدام إدارة الأعضاء.'));
        exit;
    }
    $query = trim((string)($_POST['query'] ?? ''));
    if($query === '' || strlen($query) > 190){
        echo boomCode(0, array('error' => 'أدخل الاسم أو البريد الإلكتروني أو رقم العضوية.'));
        exit;
    }
    if(ctype_digit($query)){
        $stmt = $mysqli->prepare('SELECT user_id,user_name,user_email,user_rank,user_bot,user_delete FROM boom_users WHERE user_id = ? LIMIT 10');
        $id = (int)$query;
        if($stmt) $stmt->bind_param('i', $id);
    } else {
        $like = '%' . $query . '%';
        $stmt = $mysqli->prepare('SELECT user_id,user_name,user_email,user_rank,user_bot,user_delete FROM boom_users WHERE (user_email LIKE ? OR user_name LIKE ?) AND user_bot = 0 AND user_delete = 0 ORDER BY user_id DESC LIMIT 10');
        if($stmt) $stmt->bind_param('ss', $like, $like);
    }
    if(!$stmt || !$stmt->execute()){
        echo boomCode(0, array('error' => 'تعذر البحث عن العضو.'));
        exit;
    }
    $result = $stmt->get_result();
    $users = array();
    while($u = $result->fetch_assoc()){
        if(dsgCanEditManagedUser($u)){
            $users[] = array('id'=>(int)$u['user_id'], 'name'=>(string)$u['user_name'], 'email'=>(string)$u['user_email'], 'rank'=>(int)$u['user_rank']);
        }
    }
    $stmt->close();
    echo boomCode(1, array('users'=>$users));
    exit;
}

if(!isset($_POST['action']) || $_POST['action'] !== 'save_user_stat'){
    echo boomCode(0, array('error' => 'طلب غير صالح.'));
    exit;
}

if(!dsgCanAccessManager()){
    echo boomCode(0, array('error' => 'ليست لديك صلاحية استخدام إدارة الأعضاء.'));
    exit;
}
$userId = isset($_POST['user_id']) ? filter_var($_POST['user_id'], FILTER_VALIDATE_INT) : false;
$stat = isset($_POST['stat']) ? (string)$_POST['stat'] : '';
$method = isset($_POST['method']) ? (string)$_POST['method'] : '';
$valueRaw = isset($_POST['value']) ? trim((string)$_POST['value']) : '';
$reason = isset($_POST['reason']) ? trim(strip_tags((string)$_POST['reason'])) : '';
$reason = mb_substr($reason, 0, 255, 'UTF-8');

if($userId === false || $userId <= 0){
    echo boomCode(0, array('error' => 'رقم العضو غير صالح.'));
    exit;
}
if(!in_array($stat, array('gold', 'ruby', 'level', 'likes'), true)){
    echo boomCode(0, array('error' => 'نوع البيانات المطلوب تعديله غير صالح.'));
    exit;
}
if(!in_array($method, array('set', 'adjust'), true)){
    echo boomCode(0, array('error' => 'طريقة التعديل غير صالحة.'));
    exit;
}
if($valueRaw === '' || !preg_match('/^[+-]?[0-9]{1,19}$/D', $valueRaw)){
    echo boomCode(0, array('error' => 'أدخل رقماً صحيحاً بدون كسور.'));
    exit;
}

// Keep values inside JavaScript's exact integer range as the modal uses number inputs.
$digitsOnly = ltrim($valueRaw, '+-');
$normalizedDigits = ltrim($digitsOnly, '0');
if($normalizedDigits === ''){
    $normalizedDigits = '0';
}
$maxSafeInteger = '9007199254740991';
if(strlen($normalizedDigits) > strlen($maxSafeInteger) || (strlen($normalizedDigits) === strlen($maxSafeInteger) && strcmp($normalizedDigits, $maxSafeInteger) > 0)){
    echo boomCode(0, array('error' => 'القيمة أكبر من النطاق الرقمي المسموح.'));
    exit;
}
$requestedValue = (int)$valueRaw;

$moduleEnabled = false;
if($stat === 'gold' || $stat === 'ruby'){
    $moduleEnabled = isset($setting['use_wallet']) && (int)$setting['use_wallet'] === 1;
} elseif($stat === 'level'){
    $moduleEnabled = isset($setting['use_level']) && (int)$setting['use_level'] === 1;
} elseif($stat === 'likes'){
    $moduleEnabled = isset($setting['use_like']) && (int)$setting['use_like'] === 1 && dsgAdminTableExists('boom_dsg_admin_likes');
}
if(!$moduleEnabled){
    echo boomCode(0, array('error' => 'النظام المرتبط بهذه الخاصية غير مفعّل أو لم تكتمل تهيئته.'));
    exit;
}

if(!$mysqli->begin_transaction()){
    echo boomCode(0, array('error' => 'تعذر بدء عملية التعديل. حاول مرة أخرى.'));
    exit;
}

try {
    // Lock the target row and re-check the target's live rank and status.
    $targetStmt = $mysqli->prepare('SELECT user_id, user_name, user_language, user_rank, user_bot, user_delete, user_roomid, user_gold, user_ruby, user_level FROM boom_users WHERE user_id = ? LIMIT 1 FOR UPDATE');
    if(!$targetStmt){
        throw new Exception('تعذر قراءة بيانات العضو.');
    }
    $targetStmt->bind_param('i', $userId);
    if(!$targetStmt->execute()){
        $targetStmt->close();
        throw new Exception('تعذر قراءة بيانات العضو.');
    }
    $targetResult = $targetStmt->get_result();
    $target = $targetResult ? $targetResult->fetch_assoc() : null;
    $targetStmt->close();

    if(!$target){
        throw new Exception('العضو غير موجود.');
    }
    if(!dsgCanEditManagedUser($target, $stat)){
        throw new Exception('لا تملك صلاحية تعديل هذه الخاصية لهذا الحساب. تحقق من صلاحيات رتبتك ومن أن رتبة الحساب أقل من رتبتك.');
    }

    $statLabels = array(
        'gold' => array('ar' => 'الذهب', 'en' => 'gold'),
        'ruby' => array('ar' => 'الياقوت', 'en' => 'ruby'),
        'level' => array('ar' => 'المستوى', 'en' => 'level'),
        'likes' => array('ar' => 'الإعجابات الإدارية', 'en' => 'administrative bonus likes'),
    );

    if($stat === 'likes'){
        // This table contains only administrative bonus likes. The native
        // boom_pro_like system and every store add-on are never queried or changed.
        $insertLike = $mysqli->prepare('INSERT IGNORE INTO boom_dsg_admin_likes (user_id, bonus_likes) VALUES (?, 0)');
        if(!$insertLike){
            throw new Exception('تعذر تهيئة رصيد الإعجابات.');
        }
        $insertLike->bind_param('i', $userId);
        if(!$insertLike->execute()){
            $insertLike->close();
            throw new Exception('تعذر تهيئة رصيد الإعجابات.');
        }
        $insertLike->close();

        $likeStmt = $mysqli->prepare('SELECT bonus_likes FROM boom_dsg_admin_likes WHERE user_id = ? LIMIT 1 FOR UPDATE');
        if(!$likeStmt){
            throw new Exception('تعذر قراءة رصيد الإعجابات.');
        }
        $likeStmt->bind_param('i', $userId);
        $likeStmt->execute();
        $likeResult = $likeStmt->get_result();
        $likeRow = $likeResult ? $likeResult->fetch_assoc() : null;
        $likeStmt->close();
        $oldAdminBonus = $likeRow ? (int)$likeRow['bonus_likes'] : 0;
        // The edit field and all limits operate on this administrative balance only.
        $oldValue = $oldAdminBonus;
        $maxValue = PHP_INT_MAX;
    } else {
        $column = array('gold' => 'user_gold', 'ruby' => 'user_ruby', 'level' => 'user_level')[$stat];
        $oldValue = (int)$target[$column];
        $maxValue = 2147483647; // CodyChat stores these fields as signed INT.
    }

    if($method === 'set'){
        $newValue = $requestedValue;
        if($newValue < 0){
            throw new Exception('لا يمكن تعيين قيمة سالبة.');
        }
    } else {
        if($requestedValue === 0){
            throw new Exception('أدخل مقداراً غير صفري للإضافة أو الخصم.');
        }
        if(($requestedValue > 0 && $oldValue > $maxValue - $requestedValue) || ($requestedValue < 0 && $oldValue < -$requestedValue)){
            throw new Exception('القيمة الناتجة خارج النطاق المسموح أو ستجعل الرصيد سالباً.');
        }
        $newValue = $oldValue + $requestedValue;
    }

    if($newValue < 0 || $newValue > $maxValue){
        throw new Exception('القيمة الناتجة خارج النطاق المسموح.');
    }
    $statLimit = dsgGetStatLimits()[$stat] ?? array('is_unlimited'=>1,'max_value'=>0);
    if(empty($statLimit['is_unlimited']) && $newValue > (int)$statLimit['max_value']){
        $limitLabels = array('gold'=>'الذهب','ruby'=>'الياقوت','level'=>'المستوى','likes'=>'الإعجابات الإدارية');
        throw new Exception('تم رفض العملية: الحد الأقصى المسموح لـ' . $limitLabels[$stat] . ' هو ' . number_format((float)$statLimit['max_value']) . '.');
    }
    if($newValue === $oldValue){
        $mysqli->commit();
        echo boomCode(1, array('message' => 'القيمة لم تتغير؛ لم يتم إنشاء سجل تعديل جديد.'));
        exit;
    }

    if($stat === 'likes'){
        $newAdminBonusString = (string)$newValue;
        $updateStmt = $mysqli->prepare('UPDATE boom_dsg_admin_likes SET bonus_likes = ? WHERE user_id = ?');
        if(!$updateStmt){
            throw new Exception('تعذر حفظ الإعجابات الإدارية.');
        }
        $updateStmt->bind_param('si', $newAdminBonusString, $userId);
    } else {
        $updateStmt = $mysqli->prepare("UPDATE boom_users SET {$column} = ? WHERE user_id = ?");
        if(!$updateStmt){
            throw new Exception('تعذر تجهيز تحديث بيانات العضو.');
        }
        $updateStmt->bind_param('ii', $newValue, $userId);
    }
    if(!$updateStmt->execute()){
        $updateStmt->close();
        throw new Exception('فشل حفظ التعديل في قاعدة البيانات.');
    }
    $updateStmt->close();

    $oldString = (string)$oldValue;
    $newString = (string)$newValue;
    $actorInfo = dsgCurrentAdministrativeRank();
    $actorRank = (int)($actorInfo['rank'] ?? 0);

    if(!$mysqli->commit()){
        throw new Exception('تعذر اعتماد العملية في قاعدة البيانات.');
    }
} catch (Exception $e) {
    $mysqli->rollback();
    echo boomCode(0, array('error' => $e->getMessage()));
    exit;
}

// Refresh CodyChat's user caches only after the database transaction commits.
if(function_exists('redisUpdateUser')){
    redisUpdateUser($userId);
}
if(function_exists('redisUpdateChatUser')){
    redisUpdateChatUser($userId);
}

// Use CodyChat's native notification table and counter.
$arabicTarget = isset($target['user_language']) && stripos($target['user_language'], 'Arabic') === 0;
$label = $statLabels[$stat][$arabicTarget ? 'ar' : 'en'];
$oldDisplay = number_format($oldValue);
$newDisplay = number_format($newValue);
$reasonText = ($reason !== '') ? $reason : ($arabicTarget ? 'لم يحدد' : 'not specified');
if($arabicTarget){
    $notifyText = 'تم تعديل ' . $label . ' في حسابك من ' . $oldDisplay . ' إلى ' . $newDisplay . '. هذا رصيد إداري إضافي مستقل. السبب: ' . $reasonText;
} else {
    $notifyText = 'Your ' . $label . ' were updated from ' . $oldDisplay . ' to ' . $newDisplay . '. This is a separate administrative bonus balance. Reason: ' . $reasonText;
}
$actorInfo = dsgCurrentAdministrativeRank();
$actorRank = (int)($actorInfo['rank'] ?? 0);
$actorPermission = dsgGetRankPermission($actorRank);
if($actorRank >= 70 && $actorRank < 100 && dsgIsAdministrativeRank($actorRank)){
    $actorName = (string)($data['user_name'] ?? 'إداري');
    $targetName = (string)($target['user_name'] ?? 'عضو');
    $systemText = 'قام ' . $actorName . ' بتعديل ' . $label . ' للعضو ' . $targetName . ' من ' . $oldDisplay . ' إلى ' . $newDisplay;
    if($reason !== '') $systemText .= '؛ السبب: ' . $reason;
    dsgWriteSystemConsoleLog($systemText, $userId);
}
$notifyIcon = array('gold' => 'gold', 'ruby' => 'ruby', 'level' => 'level', 'likes' => 'plike')[$stat];
if(!empty($actorPermission['notify_member']) && function_exists('boomNotify')){
    boomNotify('custom', array(
        'hunter' => (int)$data['user_id'],
        'target' => $userId,
        'source' => 'dsg_admin_user_manager',
        'sourceid' => $userId,
        'custom' => escape($notifyText),
        'icon' => $notifyIcon
    ));
}

$message = $arabicTarget
    ? 'تم تحديث ' . $label . ' للعضو ' . $target['user_name'] . ' بنجاح. القيمة السابقة: ' . $oldDisplay . '، القيمة الجديدة: ' . $newDisplay . '.'
    : 'Updated ' . $target['user_name'] . "'s " . $label . ' successfully. Previous value: ' . $oldDisplay . ', new value: ' . $newDisplay . '.';

echo boomCode(1, array('message' => $message, 'old_value' => $oldString, 'new_value' => $newString));
?>
