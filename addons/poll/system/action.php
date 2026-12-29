<?php
$load_addons = 'poll';
require(__DIR__ . '/../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
if(!canManageAddons()){
    echo boomCode(0, array('message' => 'ليست لديك صلاحية إدارة الإضافة.'));
    die();
}
session_write_close();
function pollAdminReply($code, $message){ echo boomCode($code, array('message' => $message)); die(); }
function pollPostInt($key, $default = 0){ return isset($_POST[$key]) && is_numeric($_POST[$key]) ? (int)$_POST[$key] : $default; }
$action = isset($_POST['action']) ? (string)$_POST['action'] : '';
if($action === 'save_settings'){
    // Keep the staff permission boundary aligned with CodyChat's isStaff(): rank >= 70.
    $createRank = 70;
    $position = pollPostInt('custom2',3);
    $duration = pollPostInt('custom3',45);
    $maxOptions = pollPostInt('custom4',8);
    $maxActive = pollPostInt('custom5',10);
    $votersVisible = pollPostInt('custom6',1);
    $allowChange = pollPostInt('custom7',1);
    $showClosed = pollPostInt('custom8',1);
    $label = isset($_POST['custom9']) && is_string($_POST['custom9']) ? trim($_POST['custom9']) : 'التصويت';
    $enabled = pollPostInt('custom10',1);
    if(!in_array($position,array(0,1,2,3),true) || !in_array($duration,array(0,45,120,300),true) || $maxOptions < 2 || $maxOptions > 12 || $maxActive < 1 || $maxActive > 30 || !in_array($votersVisible,array(0,1),true) || !in_array($allowChange,array(0,1),true) || !in_array($showClosed,array(0,1),true) || !in_array($enabled,array(0,1),true)){
        pollAdminReply(0, 'تحقق من قيم الإعدادات ثم أعد المحاولة.');
    }
    if($label === ''){ $label = 'التصويت'; }
    if(function_exists('mb_substr')){ $label = mb_substr($label,0,30,'UTF-8'); } else { $label = substr($label,0,90); }
    $stmt = $mysqli->prepare("UPDATE boom_addons SET addons_access = 0, custom1=?, custom2=?, custom3=?, custom4=?, custom5=?, custom6=?, custom7=?, custom8=?, custom9=?, custom10=? WHERE addons='poll'");
    if(!$stmt){ pollAdminReply(0, 'تعذر تجهيز حفظ الإعدادات.'); }
    $values = array_map('strval',array($createRank,$position,$duration,$maxOptions,$maxActive,$votersVisible,$allowChange,$showClosed,$label,$enabled));
    $stmt->bind_param('ssssssssss', $values[0],$values[1],$values[2],$values[3],$values[4],$values[5],$values[6],$values[7],$values[8],$values[9]);
    $ok = $stmt->execute(); $stmt->close();
    if($ok){ redisUpdateAddons('poll'); pollAdminReply(1,'تم حفظ إعدادات إضافة التصويت.'); }
    pollAdminReply(0,'تعذر حفظ إعدادات الإضافة.');
}
if($action === 'manage_poll'){
    $pollId = pollPostInt('poll_id',0);
    $pollAction = isset($_POST['poll_action']) ? (string)$_POST['poll_action'] : '';
    if($pollId < 1 || !in_array($pollAction,array('end','reopen','delete'),true)){ pollAdminReply(0,'الطلب غير صالح.'); }
    if($pollAction === 'delete'){
        $mysqli->begin_transaction();
        $stmt = $mysqli->prepare("DELETE FROM boom_poll_votes WHERE poll_id=?");
        if(!$stmt){ $mysqli->rollback(); pollAdminReply(0,'تعذر تجهيز حذف الأصوات.'); }
        $stmt->bind_param('i',$pollId); $a=$stmt->execute(); $stmt->close();
        $stmt = $mysqli->prepare("DELETE FROM boom_poll_options WHERE poll_id=?");
        if(!$stmt){ $mysqli->rollback(); pollAdminReply(0,'تعذر تجهيز حذف الخيارات.'); }
        $stmt->bind_param('i',$pollId); $b=$stmt->execute(); $stmt->close();
        $stmt = $mysqli->prepare("DELETE FROM boom_polls WHERE poll_id=?");
        if(!$stmt){ $mysqli->rollback(); pollAdminReply(0,'تعذر تجهيز حذف التصويت.'); }
        $stmt->bind_param('i',$pollId); $c=$stmt->execute() && $stmt->affected_rows > 0; $stmt->close();
        if($a && $b && $c && $mysqli->commit()){ pollAdminReply(1,'تم حذف التصويت وأصواته.'); }
        $mysqli->rollback(); pollAdminReply(0,'تعذر حذف التصويت.');
    }
    $stmt = $mysqli->prepare("SELECT poll_duration FROM boom_polls WHERE poll_id=? LIMIT 1");
    if(!$stmt){ pollAdminReply(0,'تعذر تحميل التصويت.'); }
    $stmt->bind_param('i',$pollId); $stmt->execute(); $stmt->bind_result($duration); $found=$stmt->fetch(); $stmt->close();
    if(!$found){ pollAdminReply(0,'التصويت غير موجود.'); }
    $now = time();
    if($pollAction === 'reopen'){
        $expireStmt = $mysqli->prepare("UPDATE boom_polls SET poll_status=0,poll_closed=? WHERE poll_status=1 AND poll_ends>0 AND poll_ends<=?");
        if($expireStmt){ $expireStmt->bind_param('ii',$now,$now); $expireStmt->execute(); $expireStmt->close(); }
        $activeStmt = $mysqli->prepare("SELECT COUNT(*) FROM boom_polls WHERE poll_status=1 AND poll_id<>?");
        if(!$activeStmt){ pollAdminReply(0,'تعذر التحقق من حد التصويتات النشطة.'); }
        $activeStmt->bind_param('i',$pollId);
        if(!$activeStmt->execute()){
            $activeStmt->close(); pollAdminReply(0,'تعذر التحقق من حد التصويتات النشطة.');
        }
        $activeStmt->bind_result($activeCount); $activeStmt->fetch(); $activeStmt->close();
        $maxActive = max(1, (int)$addons['custom5']);
        if((int)$activeCount >= $maxActive){ pollAdminReply(0,'وصلت التصويتات النشطة إلى الحد الذي حدده المدير.'); }
    }
    if($pollAction === 'end'){
        $stmt = $mysqli->prepare("UPDATE boom_polls SET poll_status=0, poll_closed=?, poll_ends=0 WHERE poll_id=?");
        if(!$stmt){ pollAdminReply(0,'تعذر تجهيز تحديث التصويت.'); }
        $stmt->bind_param('ii',$now,$pollId); $message='تم إنهاء التصويت.';
    }
    else{
        $end = (int)$duration > 0 ? $now + (int)$duration : 0;
        $stmt = $mysqli->prepare("UPDATE boom_polls SET poll_status=1, poll_started=?, poll_ends=?, poll_closed=0 WHERE poll_id=?");
        if(!$stmt){ pollAdminReply(0,'تعذر تجهيز تحديث التصويت.'); }
        $stmt->bind_param('iii',$now,$end,$pollId); $message='تمت إعادة فتح التصويت.';
    }
    $ok=$stmt->execute(); $stmt->close();
    pollAdminReply($ok?1:0,$ok?$message:'تعذر تحديث حالة التصويت.');
}
pollAdminReply(0,'طلب غير معروف.');
?>
