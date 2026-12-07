<?php
$load_addons = 'confession_chair';
require_once __DIR__ . '/../../../system/config_addons.php';
header('Content-Type: application/json; charset=utf-8');

function ccchair_api_reply($ok, $message = '', $extra = array()) {
    echo json_encode(array_merge(array('code'=>$ok ? 1 : 0,'message'=>(string)$message),is_array($extra)?$extra:array()),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function ccchair_api_require($capability) {
    if (!ccchair_can_manage($capability)) { ccchair_api_reply(false,'لا تملك الصلاحية لتنفيذ هذه العملية.'); }
}
function ccchair_api_length($value) {
    if (function_exists('mb_strlen')) { return mb_strlen($value,'UTF-8'); }
    if (function_exists('iconv_strlen')) { $n=@iconv_strlen($value,'UTF-8'); if ($n!==false) { return $n; } }
    if (preg_match_all('/./us',(string)$value,$m)) { return count($m[0]); }
    return strlen((string)$value);
}
function ccchair_api_clean_ranks($raw) {
    $items=json_decode((string)$raw,true); if (!is_array($items)) { return false; }
    $valid=function_exists('rankList')?rankList():array(0,1,50,70,80,90,100); $out=array();
    foreach ($items as $rank) { $rank=(int)$rank; if (in_array($rank,$valid,true) && $rank!==69 && $rank!==999 && !in_array($rank,$out,true)) { $out[]=$rank; } }
    return $out;
}
function ccchair_api_question($questionId) {
    global $mysqli;
    $stmt=$mysqli->prepare("SELECT `question_id`,`session_id`,`sender_id`,`question_text`,`answer_text`,`status` FROM `boom_confession_chair_questions` WHERE `question_id`=? LIMIT 1");
    if (!$stmt) { return array(); }
    $questionId=(int)$questionId; $stmt->bind_param('i',$questionId); $stmt->execute(); $res=$stmt->get_result(); $row=$res?$res->fetch_assoc():array(); $stmt->close();
    return $row?:array();
}
function ccchair_api_upload($input,$folder,$prefix,$maxBytes,$allowedMimes) {
    if (empty($_FILES[$input]) || !is_uploaded_file($_FILES[$input]['tmp_name'])) { return array(false,'لم يتم اختيار صورة.'); }
    $file=$_FILES[$input];
    if ((int)$file['size']<1 || (int)$file['size']>$maxBytes) { return array(false,'حجم الصورة يتجاوز الحد المسموح.'); }
    $info=@getimagesize($file['tmp_name']); $mime=($info && isset($info['mime']))?$info['mime']:'';
    $map=array('image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp');
    if (!isset($map[$mime]) || !in_array($mime,$allowedMimes,true)) { return array(false,'صيغة الصورة غير مدعومة.'); }
    if ((int)$info[0]<32 || (int)$info[1]<32 || (int)$info[0]>5000 || (int)$info[1]>5000) { return array(false,'أبعاد الصورة غير صالحة.'); }
    $dir=BOOM_PATH.'/addons/confession_chair/files/'.$folder;
    if (!is_dir($dir) && !@mkdir($dir,0755,true)) { return array(false,'تعذر إنشاء مجلد الصور.'); }
    $name=$prefix.bin2hex(random_bytes(12)).'.'.$map[$mime]; $dest=$dir.'/'.$name;
    if (!move_uploaded_file($file['tmp_name'],$dest)) { return array(false,'تعذر حفظ الصورة.'); }
    return array(true,'addons/confession_chair/files/'.$folder.'/'.$name,$dest,$name);
}
function ccchair_api_remove_asset($path,$folder) {
    $safe=ccchair_safe_asset($path,$folder); if ($safe!=='') { @unlink(BOOM_PATH.'/'.$safe); }
}
function ccchair_api_can_view($session,$settings,$targetQuestion) {
    global $data;
    if (ccchair_can_view_page($session,$settings)) { return true; }
    if (!$targetQuestion) { return false; }
    $uid=(int)($data['user_id']??0);
    $details=ccchair_question_row((int)$targetQuestion['question_id'],$uid,$settings);
    return !empty($details);
}

$action=(string)($_POST['action']??'');
$settings=ccchair_settings();
$session=ccchair_active_session(true);
$uid=(int)($data['user_id']??0);
$rank=(int)($data['user_rank']??0);
$targetQuestionId=(int)($_POST['question_id']??0);
$targetQuestion=$targetQuestionId>0?ccchair_api_question($targetQuestionId):array();
$canSee=ccchair_api_can_view($session,$settings,$targetQuestion);

if ($action==='state') {
    $state=ccchair_get_state($targetQuestionId);
    if ($state===false) { ccchair_api_reply(false,'لا تملك صلاحية مشاهدة كرسي الاعتراف.'); }
    if (empty($state['enabled']) && empty($state['can_manage']) && empty($targetQuestion)) { ccchair_api_reply(false,'إضافة كرسي الاعتراف متوقفة حالياً.'); }
    ccchair_api_reply(true,'ok',array('state'=>$state));
}
if ($action==='announcement') { ccchair_api_reply(true,'ok',array('announcement'=>ccchair_announcement_state())); }
if ($action==='mark_seen') {
    if (!$canSee) { ccchair_api_reply(false,'لا تملك صلاحية مشاهدة الصفحة.'); }
    if ($session) {
        $sid=(int)$session['session_id']; $now=time();
        $stmt=$mysqli->prepare("INSERT IGNORE INTO `boom_confession_chair_seen` (`user_id`,`session_id`,`viewed_at`) VALUES (?,?,?)");
        if ($stmt) { $stmt->bind_param('iii',$uid,$sid,$now); $stmt->execute(); $stmt->close(); }
    }
    ccchair_api_reply(true,'تم تسجيل المشاهدة.');
}
if ($action==='user_search') {
    if (!ccchair_can_manage('assign') && !ccchair_can_manage('manage_managers')) { ccchair_api_reply(false,'لا تملك صلاحية البحث عن الأعضاء.'); }
    $term=trim((string)($_POST['term']??''));
    if (strlen($term)<2) { ccchair_api_reply(true,'ok',array('users'=>array())); }
    if (filter_var($term,FILTER_VALIDATE_EMAIL)) {
        $stmt=$mysqli->prepare("SELECT `user_id`,`user_name`,`user_tumb`,`user_rank`,`user_bot` FROM `boom_users` WHERE `user_email`=? AND `user_bot`=0 AND `user_delete`=0 AND `user_rank`<>999 LIMIT 10");
        if (!$stmt) { ccchair_api_reply(false,'تعذر البحث عن العضو.'); }
        $stmt->bind_param('s',$term);
    } else {
        $like='%'.$term.'%';
        $stmt=$mysqli->prepare("SELECT `user_id`,`user_name`,`user_tumb`,`user_rank`,`user_bot` FROM `boom_users` WHERE (`user_name` LIKE ? OR `user_email` LIKE ?) AND `user_bot`=0 AND `user_delete`=0 AND `user_rank`<>999 ORDER BY `user_name` ASC LIMIT 15");
        if (!$stmt) { ccchair_api_reply(false,'تعذر البحث عن العضو.'); }
        $stmt->bind_param('ss',$like,$like);
    }
    $stmt->execute(); $res=$stmt->get_result(); $users=array();
    if ($res) { while ($row=$res->fetch_assoc()) { $users[]=array('user_id'=>(int)$row['user_id'],'user_name'=>$row['user_name'],'avatar'=>ccchair_avatar($row['user_tumb']),'rank_title'=>function_exists('rankTitle')?rankTitle((int)$row['user_rank']):(string)$row['user_rank']); } }
    $stmt->close(); ccchair_api_reply(true,'ok',array('users'=>$users));
}
if ($action==='ask') {
    if (empty($settings['enabled']) || !$session || (int)$session['user_id']===$uid || !ccchair_rank_allowed($settings['question_ranks'],$rank)) { ccchair_api_reply(false,'رتبتك لا تملك صلاحية إرسال الأسئلة.'); }
    $text=trim((string)($_POST['question']??'')); $length=ccchair_api_length($text);
    if ($length<1 || $length>300) { ccchair_api_reply(false,'يجب أن يكون السؤال بين حرف واحد و300 حرف.'); }
    $cooldown=max(0,min(3600,(int)$settings['cooldown_seconds']));
    if ($cooldown>0) {
        $since=time()-$cooldown; $sid=(int)$session['session_id'];
        $stmt=$mysqli->prepare("SELECT `question_id` FROM `boom_confession_chair_questions` WHERE `sender_id`=? AND `session_id`=? AND `created_at`>? LIMIT 1");
        if ($stmt) { $stmt->bind_param('iii',$uid,$sid,$since); $stmt->execute(); $res=$stmt->get_result(); $blocked=$res && $res->num_rows>0; $stmt->close(); if ($blocked) { ccchair_api_reply(false,'انتظر قليلاً قبل إرسال سؤال آخر.'); } }
    }
    $sid=(int)$session['session_id']; $now=time();
    $stmt=$mysqli->prepare("INSERT INTO `boom_confession_chair_questions` (`session_id`,`sender_id`,`question_text`,`answer_text`,`status`,`created_at`) VALUES (?,?,?,'',0,?)");
    if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ السؤال.'); }
    $stmt->bind_param('iisi',$sid,$uid,$text,$now); $ok=$stmt->execute(); $qid=(int)$stmt->insert_id; $stmt->close();
    if ($ok && $qid>0 && !empty($settings['notify_question'])) {
        $senderName=(string)($data['user_name']??'عضو');
        ccchair_notify($uid,(int)$session['user_id'],$qid,'أرسل '.$senderName.' سؤالاً جديداً على كرسي الاعتراف. اضغط لعرض السؤال.','post');
    }
    ccchair_api_reply($ok && $qid>0,'تم إرسال سؤالك بنجاح.');
}
if ($action==='edit_question') {
    if (empty($settings['enabled']) || empty($settings['allow_edit_own']) || !$session || !ccchair_can_view_page($session,$settings)) { ccchair_api_reply(false,'تعديل السؤال غير متاح حالياً.'); }
    $qid=(int)($_POST['question_id']??0); $q=ccchair_api_question($qid);
    if (!$q || (int)$q['session_id']!==(int)$session['session_id'] || (int)$q['sender_id']!==$uid || (int)$q['status']!==0) { ccchair_api_reply(false,'يمكنك تعديل سؤالك الذي لم تتم الإجابة عنه فقط.'); }
    $text=trim((string)($_POST['question']??'')); $len=ccchair_api_length($text);
    if ($len<1 || $len>300) { ccchair_api_reply(false,'السؤال يجب ألا يتجاوز 300 حرف.'); }
    $now=time(); $sid=(int)$session['session_id'];
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_questions` SET `question_text`=?,`edited_at`=? WHERE `question_id`=? AND `sender_id`=? AND `session_id`=? AND `status`=0");
    if (!$stmt) { ccchair_api_reply(false,'تعذر تعديل السؤال.'); }
    $stmt->bind_param('siiii',$text,$now,$qid,$uid,$sid); $ok=$stmt->execute(); $changed=$stmt->affected_rows; $stmt->close();
    ccchair_api_reply($ok && $changed>0,'تم تعديل السؤال.');
}
if ($action==='answer') {
    if (empty($settings['enabled']) || !$session || (int)$session['user_id']!==$uid) { ccchair_api_reply(false,'الإجابة متاحة لصاحب كرسي الاعتراف فقط.'); }
    $qid=(int)($_POST['question_id']??0); $q=ccchair_api_question($qid);
    $answer=trim((string)($_POST['answer']??'')); $len=ccchair_api_length($answer);
    if (!$q || (int)$q['session_id']!==(int)$session['session_id'] || (int)$q['status']!==0) { ccchair_api_reply(false,'هذا السؤال لم يعد بانتظار الإجابة.'); }
    if ($len<1 || $len>1000) { ccchair_api_reply(false,'الإجابة مطلوبة وبحد أقصى 1000 حرف.'); }
    $sid=(int)$session['session_id']; $now=time();
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_questions` SET `answer_text`=?,`status`=1,`answered_at`=?,`answered_by`=? WHERE `question_id`=? AND `session_id`=? AND `status`=0");
    if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ الإجابة.'); }
    $stmt->bind_param('siiii',$answer,$now,$uid,$qid,$sid); $ok=$stmt->execute(); $changed=$stmt->affected_rows; $stmt->close();
    if ($ok && $changed>0 && !empty($settings['notify_answer'])) {
        $chairName=(string)($data['user_name']??'صاحب كرسي الاعتراف');
        ccchair_notify($uid,(int)$q['sender_id'],$qid,'أجاب '.$chairName.' على سؤالك في كرسي الاعتراف. اضغط لعرض الإجابة.','reply');
    }
    ccchair_api_reply($ok && $changed>0,$changed>0?'تم نشر إجابتك.':'تعذر حفظ الإجابة.');
}
if ($action==='skip') {
    if (empty($settings['enabled']) || empty($settings['allow_skip']) || !$session || ((int)$session['user_id']!==$uid && !ccchair_can_manage('moderate'))) { ccchair_api_reply(false,'لا تملك صلاحية تخطي السؤال.'); }
    $qid=(int)($_POST['question_id']??0); $sid=(int)$session['session_id'];
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_questions` SET `status`=2 WHERE `question_id`=? AND `session_id`=? AND `status`=0");
    if (!$stmt) { ccchair_api_reply(false,'تعذر تخطي السؤال.'); }
    $stmt->bind_param('ii',$qid,$sid); $ok=$stmt->execute(); $changed=$stmt->affected_rows; $stmt->close();
    ccchair_api_reply($ok && $changed>0,'تم تخطي السؤال.');
}
if ($action==='react') {
    if (empty($settings['enabled']) || empty($settings['allow_reactions']) || !$canSee || !$session) { ccchair_api_reply(false,'التفاعلات غير متاحة حالياً.'); }
    $qid=(int)($_POST['question_id']??0); $reaction=(int)($_POST['reaction']??0); $q=ccchair_api_question($qid);
    if ($qid<1 || $reaction<1 || $reaction>4 || !$q || (int)$q['session_id']!==(int)$session['session_id']) { ccchair_api_reply(false,'السؤال أو التفاعل غير متاح.'); }
    $stmt=$mysqli->prepare("SELECT `reaction` FROM `boom_confession_chair_likes` WHERE `question_id`=? AND `user_id`=? LIMIT 1");
    if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ التفاعل.'); }
    $stmt->bind_param('ii',$qid,$uid); $stmt->execute(); $res=$stmt->get_result(); $old=$res?$res->fetch_assoc():array(); $stmt->close();
    if ($old && (int)$old['reaction']===$reaction) {
        $stmt=$mysqli->prepare("DELETE FROM `boom_confession_chair_likes` WHERE `question_id`=? AND `user_id`=?");
        if ($stmt) { $stmt->bind_param('ii',$qid,$uid); $stmt->execute(); $stmt->close(); }
    } else {
        $now=time(); $stmt=$mysqli->prepare("INSERT INTO `boom_confession_chair_likes` (`question_id`,`user_id`,`reaction`,`created_at`) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE `reaction`=VALUES(`reaction`),`created_at`=VALUES(`created_at`)");
        if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ التفاعل.'); }
        $stmt->bind_param('iiii',$qid,$uid,$reaction,$now); $ok=$stmt->execute(); $stmt->close();
        if (!$ok) { ccchair_api_reply(false,'تعذر حفظ التفاعل.'); }
    }
    ccchair_api_reply(true,'تم تحديث التفاعل.');
}
if ($action==='likes_list') {
    if (!$canSee || !ccchair_can_view_page($session,$settings) || !$session || empty($settings['enabled']) || empty($settings['allow_reactions'])) { ccchair_api_reply(false,'مشاهدة الإعجابات غير متاحة حالياً.'); }
    $qid=(int)($_POST['question_id']??0); $q=ccchair_api_question($qid);
    if (!$q || (int)$q['session_id']!==(int)$session['session_id']) { ccchair_api_reply(false,'السؤال غير موجود.'); }
    $stmt=$mysqli->prepare("SELECT l.`reaction`,u.`user_id`,u.`user_name`,u.`user_tumb` FROM `boom_confession_chair_likes` l LEFT JOIN `boom_users` u ON u.user_id=l.user_id WHERE l.question_id=? ORDER BY l.created_at DESC LIMIT 150");
    if (!$stmt) { ccchair_api_reply(false,'تعذر تحميل الإعجابات.'); }
    $stmt->bind_param('i',$qid); $stmt->execute(); $res=$stmt->get_result(); $items=array();
    if ($res) { while ($row=$res->fetch_assoc()) { $items[]=array('reaction'=>(int)$row['reaction'],'user_id'=>(int)$row['user_id'],'name'=>$row['user_name']?:'عضو','avatar'=>ccchair_avatar($row['user_tumb']?:'default_avatar.png')); } }
    $stmt->close(); ccchair_api_reply(true,'ok',array('items'=>$items));
}
if ($action==='report') {
    if (empty($settings['enabled']) || empty($settings['allow_reports']) || !$canSee || !ccchair_can_view_page($session,$settings) || !function_exists('canSendReport') || !canSendReport()) { ccchair_api_reply(false,'لا يمكنك إرسال بلاغ حالياً.'); }
    $qid=(int)($_POST['question_id']??0); $reason=(int)($_POST['reason']??0); $q=ccchair_api_question($qid);
    if (!$q || !$session || (int)$q['session_id']!==(int)$session['session_id'] || !function_exists('validReport') || !validReport($reason)) { ccchair_api_reply(false,'اختر سبباً صالحاً للبلاغ.'); }
    $target=(int)$session['user_id'];
    $check=$mysqli->prepare("SELECT `report_id` FROM `boom_report` WHERE `report_user`=? AND `report_post`=? AND `report_target`=? AND `report_type`=6 LIMIT 1");
    if (!$check) { ccchair_api_reply(false,'تعذر التحقق من البلاغ.'); }
    $check->bind_param('iii',$uid,$qid,$target); $check->execute(); $check->store_result(); $exists=$check->num_rows>0; $check->close();
    if ($exists) { ccchair_api_reply(false,'سبق أن أبلغت عن هذا السؤال.'); }
    $now=time(); $stmt=$mysqli->prepare("INSERT INTO `boom_report` (`report_type`,`report_user`,`report_target`,`report_post`,`report_reason`,`report_date`,`report_room`) VALUES (6,?,?,?,?,?,0)");
    if (!$stmt) { ccchair_api_reply(false,'تعذر إرسال البلاغ.'); }
    $stmt->bind_param('iiiii',$uid,$target,$qid,$reason,$now); $ok=$stmt->execute(); $stmt->close();
    if ($ok && function_exists('updateStaffNotify')) { updateStaffNotify(); }
    ccchair_api_reply($ok,'تم إرسال البلاغ إلى إدارة الشات.');
}
if ($action==='report_labels') {
    if (!ccchair_can_review_reports()) { ccchair_api_reply(false,'غير مصرح.'); }
    $raw=json_decode((string)($_POST['ids']??'[]'),true); if (!is_array($raw)) { $raw=array(); }
    $ids=array(); foreach ($raw as $id) { $id=(int)$id; if ($id>0 && !in_array($id,$ids,true)) { $ids[]=$id; } }
    if (!$ids) { ccchair_api_reply(true,'ok',array('items'=>array())); }
    $in=implode(',',$ids);
    $q=$mysqli->query("SELECT r.report_id,q.question_id,q.question_text,u.user_name FROM `boom_report` r INNER JOIN `boom_confession_chair_questions` q ON q.question_id=r.report_post INNER JOIN `boom_confession_chair_sessions` rs ON rs.session_id=q.session_id AND rs.user_id=r.report_target LEFT JOIN `boom_users` u ON u.user_id=r.report_user WHERE r.report_type=6 AND r.report_id IN ({$in}) LIMIT 50");
    $items=array(); if ($q) { while ($row=$q->fetch_assoc()) { $items[]=array('report_id'=>(int)$row['report_id'],'question_id'=>(int)$row['question_id'],'message'=>'بلاغ كرسي الاعتراف: '.(function_exists('mb_substr')?mb_substr((string)$row['question_text'],0,75):substr((string)$row['question_text'],0,75)),'reporter'=>(string)($row['user_name']??'')); } }
    ccchair_api_reply(true,'ok',array('items'=>$items));
}
if ($action==='dismiss_report') {
    if (!ccchair_can_review_reports()) { ccchair_api_reply(false,'لا تملك صلاحية مراجعة البلاغات.'); }
    $rid=(int)($_POST['report_id']??0);
    $stmt=$mysqli->prepare("DELETE FROM `boom_report` WHERE `report_id`=? AND `report_type`=6 AND EXISTS (SELECT 1 FROM `boom_confession_chair_questions` q INNER JOIN `boom_confession_chair_sessions` s ON s.session_id=q.session_id WHERE q.question_id=boom_report.report_post AND s.user_id=boom_report.report_target)");
    if (!$stmt) { ccchair_api_reply(false,'تعذر إغلاق البلاغ.'); }
    $stmt->bind_param('i',$rid); $ok=$stmt->execute(); $changed=$stmt->affected_rows; $stmt->close();
    if (function_exists('updateStaffNotify')) { updateStaffNotify(); }
    ccchair_api_reply($ok && $changed>0,'تم إغلاق البلاغ.');
}
if ($action==='delete_question') {
    $qid=(int)($_POST['question_id']??0); $q=ccchair_api_question($qid);
    if (!$q) { ccchair_api_reply(false,'السؤال غير موجود.'); }
    $isOwner=((int)$q['sender_id']===$uid) && ccchair_can_delete_own() && ccchair_can_view_page($session,$settings) && $session && (int)$q['session_id']===(int)$session['session_id'];
    $isManager=ccchair_can_manage('moderate') || ccchair_is_root();
    if (!$isOwner && !$isManager) { ccchair_api_reply(false,'لا تملك صلاحية حذف هذا السؤال.'); }
    if (!$mysqli->begin_transaction()) { ccchair_api_reply(false,'تعذر تنفيذ الحذف.'); }
    $sid=(int)$q['session_id']; $ok1=$ok2=$ok3=$ok4=false;
    $stmt=$mysqli->prepare("DELETE FROM `boom_confession_chair_likes` WHERE `question_id`=?"); if ($stmt) { $stmt->bind_param('i',$qid); $ok1=$stmt->execute(); $stmt->close(); }
    $stmt=$mysqli->prepare("DELETE FROM `boom_report` WHERE `report_type`=6 AND `report_post`=? AND `report_target`=(SELECT `user_id` FROM `boom_confession_chair_sessions` WHERE `session_id`=? LIMIT 1)"); if ($stmt) { $stmt->bind_param('ii',$qid,$sid); $ok2=$stmt->execute(); $stmt->close(); }
    $stmt=$mysqli->prepare("DELETE FROM `boom_notification` WHERE `notify_source`='confession_chair' AND `notify_id`=?"); if ($stmt) { $stmt->bind_param('i',$qid); $ok3=$stmt->execute(); $stmt->close(); }
    $stmt=$mysqli->prepare("DELETE FROM `boom_confession_chair_questions` WHERE `question_id`=?"); if ($stmt) { $stmt->bind_param('i',$qid); $ok4=$stmt->execute(); $stmt->close(); }
    if ($ok1 && $ok2 && $ok3 && $ok4) { $mysqli->commit(); ccchair_log('question_delete',$qid,'حذف سؤال'); ccchair_api_reply(true,'تم حذف السؤال.'); }
    $mysqli->rollback(); ccchair_api_reply(false,'تعذر حذف السؤال.');
}
if ($action==='assign') {
    ccchair_api_require('assign');
    if (empty($settings['enabled'])) { ccchair_api_reply(false,'فعّل الإضافة أولاً قبل تعيين عضو.'); }
    $targetId=(int)($_POST['user_id']??0); $minutes=(int)($_POST['duration_minutes']??0); $maxMinutes=max(5,min(10080,(int)$settings['max_duration']));
    if ($targetId<1 || $minutes<5 || $minutes>$maxMinutes) { ccchair_api_reply(false,'مدة الجلسة خارج الحد الذي حددته الإدارة.'); }
    $member=ccchair_user($targetId);
    if (!$member || !empty($member['user_bot']) || (int)$member['user_rank']===69 || (int)$member['user_rank']===999) { ccchair_api_reply(false,'العضو المحدد غير صالح.'); }
    $now=time(); $ends=$now+($minutes*60);
    if (!$mysqli->begin_transaction()) { ccchair_api_reply(false,'تعذر بدء عملية التعيين.'); }
    $lock=$mysqli->query("SELECT `active_session_id` FROM `boom_confession_chair_settings` WHERE `id`=1 FOR UPDATE");
    if (!$lock || !$lock->num_rows) { $mysqli->rollback(); ccchair_api_reply(false,'تعذر قراءة حالة الكرسي.'); }
    $old=$lock->fetch_assoc(); $oldId=(int)$old['active_session_id'];
    if ($oldId>0) { $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_sessions` SET `status`=2,`ended_at`=? WHERE `session_id`=? AND `status`=1"); if (!$stmt) { $mysqli->rollback(); ccchair_api_reply(false,'تعذر إنهاء الجلسة السابقة.'); } $stmt->bind_param('ii',$now,$oldId); $stmt->execute(); $stmt->close(); }
    $by=$uid; $stmt=$mysqli->prepare("INSERT INTO `boom_confession_chair_sessions` (`user_id`,`assigned_by`,`started_at`,`ends_at`,`status`) VALUES (?,?,?,?,1)");
    if (!$stmt) { $mysqli->rollback(); ccchair_api_reply(false,'تعذر إنشاء الجلسة.'); }
    $stmt->bind_param('iiii',$targetId,$by,$now,$ends); $ok=$stmt->execute(); $newId=(int)$stmt->insert_id; $stmt->close();
    if (!$ok || $newId<1) { $mysqli->rollback(); ccchair_api_reply(false,'تعذر إنشاء الجلسة.'); }
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `active_session_id`=?,`updated_at`=? WHERE `id`=1");
    if (!$stmt) { $mysqli->rollback(); ccchair_api_reply(false,'تعذر تفعيل الجلسة.'); }
    $stmt->bind_param('ii',$newId,$now); $saved=$stmt->execute(); $stmt->close();
    if (!$saved) { $mysqli->rollback(); ccchair_api_reply(false,'تعذر تفعيل الجلسة.'); }
    $mysqli->commit(); ccchair_log('assign',$targetId,'المدة بالدقائق: '.$minutes);
    ccchair_api_reply(true,'تم تعيين العضو على كرسي الاعتراف.');
}
if ($action==='extend') {
    ccchair_api_require('extend'); if (!$session) { ccchair_api_reply(false,'لا توجد جلسة نشطة.'); }
    $minutes=(int)($_POST['minutes']??0); if ($minutes<1 || $minutes>10080) { ccchair_api_reply(false,'مدة التمديد غير صالحة.'); }
    $sid=(int)$session['session_id']; $newEnd=max(time(),(int)$session['ends_at'])+($minutes*60); $maxMinutes=max(5,min(10080,(int)$settings['max_duration']));
    if ($newEnd-(int)$session['started_at']>$maxMinutes*60) { ccchair_api_reply(false,'التمديد يتجاوز الحد الأقصى للمدة.'); }
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_sessions` SET `ends_at`=? WHERE `session_id`=? AND `status`=1"); if (!$stmt) { ccchair_api_reply(false,'تعذر تمديد الجلسة.'); }
    $stmt->bind_param('ii',$newEnd,$sid); $ok=$stmt->execute(); $stmt->close(); ccchair_log('extend',(int)$session['user_id'],'تمديد '.$minutes.' دقيقة');
    ccchair_api_reply($ok,'تم تمديد الجلسة.');
}
if ($action==='end') {
    ccchair_api_require('end'); if (!$session) { ccchair_api_reply(false,'لا توجد جلسة نشطة.'); }
    $sid=(int)$session['session_id']; $now=time();
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_sessions` SET `status`=2,`ended_at`=? WHERE `session_id`=? AND `status`=1"); if (!$stmt) { ccchair_api_reply(false,'تعذر إنهاء الجلسة.'); }
    $stmt->bind_param('ii',$now,$sid); $ok=$stmt->execute(); $stmt->close();
    $mysqli->query("UPDATE `boom_confession_chair_settings` SET `active_session_id`=0 WHERE `id`=1 AND `active_session_id`=".$sid);
    ccchair_log('end',(int)$session['user_id'],'إنهاء إداري'); ccchair_api_reply($ok,'تم إنهاء الجلسة.');
}
if ($action==='save_ranks') {
    ccchair_api_require('manage_settings');
    $view=ccchair_api_clean_ranks($_POST['viewer_ranks']??''); $ask=ccchair_api_clean_ranks($_POST['question_ranks']??''); $del=ccchair_api_clean_ranks($_POST['delete_own_ranks']??'');
    if ($view===false || $ask===false || $del===false) { ccchair_api_reply(false,'قائمة الرتب غير صالحة.'); }
    $ask=array_values(array_intersect($ask,$view)); $v=json_encode($view); $a=json_encode($ask); $d=json_encode($del); $now=time();
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `viewer_ranks`=?,`question_ranks`=?,`delete_own_ranks`=?,`updated_at`=? WHERE `id`=1");
    if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ الصلاحيات.'); }
    $stmt->bind_param('sssi',$v,$a,$d,$now); $ok=$stmt->execute(); $stmt->close(); ccchair_log('save_ranks',0,'تحديث صلاحيات الرتب'); ccchair_api_reply($ok,'تم حفظ صلاحيات الرتب.');
}
if ($action==='save_assign_ranks') {
    if (!ccchair_is_root()) { ccchair_api_reply(false,'هذه الصلاحية متاحة للإدارة العليا المخوّلة بإدارة الإضافات فقط.'); }
    $raw=json_decode((string)($_POST['assign_ranks']??''),true);
    if (!is_array($raw)) { ccchair_api_reply(false,'قائمة الرتب الإدارية غير صالحة.'); }
    $valid=function_exists('rankList')?rankList():array(70,80,90,100);
    $ranks=array();
    foreach ($raw as $value) {
        $value=(int)$value;
        if ($value>=70 && $value<=100 && $value!==69 && $value!==999 && in_array($value,$valid,true) && !in_array($value,$ranks,true)) { $ranks[]=$value; }
    }
    $encoded=json_encode($ranks); $now=time();
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `assign_ranks`=?,`updated_at`=? WHERE `id`=1");
    if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ رتب التعيين.'); }
    $stmt->bind_param('si',$encoded,$now); $ok=$stmt->execute(); $stmt->close();
    if ($ok) { ccchair_log('save_assign_ranks',0,'رتب إدارية مفوضة بتعيين الأعضاء: '.$encoded); }
    ccchair_api_reply($ok,'تم حفظ رتب التعيين.');
}
if ($action==='save_general') {
    ccchair_api_require('manage_settings');
    $enabled=(int)($_POST['enabled']??0)===1?1:0; $edit=(int)($_POST['allow_edit_own']??0)===1?1:0;
    $reactions=(int)($_POST['allow_reactions']??0)===1?1:0; $reports=(int)($_POST['allow_reports']??0)===1?1:0; $skip=(int)($_POST['allow_skip']??0)===1?1:0;
    $default=max(5,min(10080,(int)($_POST['default_duration']??180))); $max=max($default,min(10080,(int)($_POST['max_duration']??10080)));
    $cooldown=max(0,min(3600,(int)($_POST['cooldown_seconds']??12))); $announce=max(2,min(120,(int)($_POST['announcement_seconds']??10)));
    $notifyQuestion=array_key_exists('notify_question',$_POST)?((int)$_POST['notify_question']===1?1:0):(int)$settings['notify_question']; $notifyAnswer=array_key_exists('notify_answer',$_POST)?((int)$_POST['notify_answer']===1?1:0):(int)$settings['notify_answer'];
    $announceText=trim((string)($_POST['announcement_text']??'')); if ($announceText==='') { $announceText='صعد {name} على كرسي الاعتراف — اذهب الآن'; }
    if (ccchair_api_length($announceText)>500) { ccchair_api_reply(false,'نص الإشعار يجب ألا يتجاوز 500 حرف.'); }
    $now=time();
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `enabled`=?,`allow_edit_own`=?,`allow_reactions`=?,`allow_reports`=?,`allow_skip`=?,`default_duration`=?,`max_duration`=?,`cooldown_seconds`=?,`announcement_seconds`=?,`announcement_text`=?,`notify_question`=?,`notify_answer`=?,`updated_at`=? WHERE `id`=1");
    if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ الإعدادات.'); }
    $stmt->bind_param('iiiiiiiiisiii',$enabled,$edit,$reactions,$reports,$skip,$default,$max,$cooldown,$announce,$announceText,$notifyQuestion,$notifyAnswer,$now);
    $ok=$stmt->execute(); $stmt->close(); ccchair_log('save_general',0,'تحديث الإعدادات العامة'); ccchair_api_reply($ok,'تم حفظ الإعدادات العامة.');
}
if ($action==='save_frame') {
    ccchair_api_require('manage_settings'); $scale=max(70,min(190,(int)($_POST['scale']??125))); $x=max(-40,min(40,(int)($_POST['x']??0))); $y=max(-40,min(40,(int)($_POST['y']??0))); $now=time();
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `frame_scale`=?,`frame_x`=?,`frame_y`=?,`updated_at`=? WHERE `id`=1"); if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ الإطار.'); }
    $stmt->bind_param('iiii',$scale,$x,$y,$now); $ok=$stmt->execute(); $stmt->close(); ccchair_api_reply($ok,'تم حفظ مقاس وموضع الإطار.');
}
if ($action==='upload_frame') {
    ccchair_api_require('manage_settings'); $file=ccchair_api_upload('frame','frames','frame_',4*1024*1024,array('image/png','image/webp')); if (!$file[0]) { ccchair_api_reply(false,$file[1]); }
    $old=(string)$settings['frame_file']; $now=time(); $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `frame_file`=?,`updated_at`=? WHERE `id`=1");
    if (!$stmt) { @unlink($file[2]); ccchair_api_reply(false,'تعذر اعتماد الإطار.'); }
    $stmt->bind_param('si',$file[1],$now); $ok=$stmt->execute(); $stmt->close(); if (!$ok) { @unlink($file[2]); ccchair_api_reply(false,'تعذر اعتماد الإطار.'); }
    $safe=ccchair_safe_asset($old,'frames'); if ($safe!=='') { @unlink(BOOM_PATH.'/'.$safe); }
    ccchair_log('frame_upload',0,$file[3]); ccchair_api_reply(true,'تم رفع الإطار واعتماده.');
}
if ($action==='remove_frame') {
    ccchair_api_require('manage_settings'); $old=(string)$settings['frame_file']; $now=time();
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `frame_file`='',`updated_at`=? WHERE `id`=1"); if (!$stmt) { ccchair_api_reply(false,'تعذر إزالة الإطار.'); }
    $stmt->bind_param('i',$now); $ok=$stmt->execute(); $stmt->close(); $safe=ccchair_safe_asset($old,'frames'); if ($safe!=='') { @unlink(BOOM_PATH.'/'.$safe); }
    ccchair_api_reply($ok,'تمت إزالة الإطار.');
}
if ($action==='save_appearance') {
    ccchair_api_require('manage_settings'); $color=(string)($_POST['color']??'#5633A6');
    if (!preg_match('/\A#[0-9a-fA-F]{6}\z/',$color)) { ccchair_api_reply(false,'لون البطاقة غير صالح.'); }
    $overlay=max(0,min(100,(int)($_POST['overlay']??68))); $now=time();
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `hero_bg_color`=?,`hero_overlay`=?,`updated_at`=? WHERE `id`=1"); if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ المظهر.'); }
    $stmt->bind_param('sii',$color,$overlay,$now); $ok=$stmt->execute(); $stmt->close(); ccchair_api_reply($ok,'تم حفظ مظهر البطاقة.');
}
if ($action==='upload_background') {
    ccchair_api_require('manage_settings'); $file=ccchair_api_upload('background','backgrounds','bg_',8*1024*1024,array('image/png','image/jpeg','image/webp')); if (!$file[0]) { ccchair_api_reply(false,$file[1]); }
    $old=(string)$settings['hero_bg_file']; $now=time(); $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `hero_bg_file`=?,`updated_at`=? WHERE `id`=1");
    if (!$stmt) { @unlink($file[2]); ccchair_api_reply(false,'تعذر اعتماد الخلفية.'); }
    $stmt->bind_param('si',$file[1],$now); $ok=$stmt->execute(); $stmt->close(); if (!$ok) { @unlink($file[2]); ccchair_api_reply(false,'تعذر اعتماد الخلفية.'); }
    $safe=ccchair_safe_asset($old,'backgrounds'); if ($safe!=='') { @unlink(BOOM_PATH.'/'.$safe); }
    ccchair_api_reply(true,'تم رفع الخلفية.');
}
if ($action==='remove_background') {
    ccchair_api_require('manage_settings'); $old=(string)$settings['hero_bg_file']; $now=time();
    $stmt=$mysqli->prepare("UPDATE `boom_confession_chair_settings` SET `hero_bg_file`='',`hero_bg_color`='#5633A6',`hero_overlay`=68,`updated_at`=? WHERE `id`=1"); if (!$stmt) { ccchair_api_reply(false,'تعذر إزالة الخلفية.'); }
    $stmt->bind_param('i',$now); $ok=$stmt->execute(); $stmt->close(); $safe=ccchair_safe_asset($old,'backgrounds'); if ($safe!=='') { @unlink(BOOM_PATH.'/'.$safe); }
    ccchair_api_reply($ok,'عادت البطاقة إلى البنفسجي الأصلي.');
}
if ($action==='save_manager') {
    ccchair_api_require('manage_managers'); $target=(int)($_POST['user_id']??0); $member=ccchair_user($target);
    if ($target<1 || !$member || !empty($member['user_bot']) || $target===$uid) { ccchair_api_reply(false,'اختر عضواً صالحاً غير حسابك.'); }
    $perms=json_decode((string)($_POST['permissions']??''),true); if (!is_array($perms)) { ccchair_api_reply(false,'الصلاحيات غير صالحة.'); }
    $keys=array('assign','extend','end','moderate','manage_settings','manage_managers'); $values=array(); $own=ccchair_manager_row($uid);
    foreach ($keys as $key) { $values[$key]=!empty($perms[$key])?1:0; if (!ccchair_is_root() && $values[$key] && empty($own['can_'.$key])) { ccchair_api_reply(false,'لا يمكنك منح صلاحية لا تملكها.'); } }
    if (!array_sum($values)) { ccchair_api_reply(false,'حدد صلاحية واحدة على الأقل.'); }
    $now=time(); $stmt=$mysqli->prepare("INSERT INTO `boom_confession_chair_managers` (`user_id`,`can_assign`,`can_extend`,`can_end`,`can_moderate`,`can_manage_settings`,`can_manage_managers`,`assigned_by`,`created_at`) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE `can_assign`=VALUES(`can_assign`),`can_extend`=VALUES(`can_extend`),`can_end`=VALUES(`can_end`),`can_moderate`=VALUES(`can_moderate`),`can_manage_settings`=VALUES(`can_manage_settings`),`can_manage_managers`=VALUES(`can_manage_managers`),`assigned_by`=VALUES(`assigned_by`),`created_at`=VALUES(`created_at`)");
    if (!$stmt) { ccchair_api_reply(false,'تعذر حفظ صلاحيات الإداري.'); }
    $stmt->bind_param('iiiiiiiii',$target,$values['assign'],$values['extend'],$values['end'],$values['moderate'],$values['manage_settings'],$values['manage_managers'],$uid,$now);
    $ok=$stmt->execute(); $stmt->close(); ccchair_log('manager_save',$target,'تحديث تفويض إداري'); ccchair_api_reply($ok,'تم حفظ صلاحيات الإداري.');
}
if ($action==='remove_manager') {
    ccchair_api_require('manage_managers'); $target=(int)($_POST['user_id']??0); $stmt=$mysqli->prepare("DELETE FROM `boom_confession_chair_managers` WHERE `user_id`=?");
    if (!$stmt) { ccchair_api_reply(false,'تعذر إلغاء التفويض.'); }
    $stmt->bind_param('i',$target); $ok=$stmt->execute(); $stmt->close(); ccchair_log('manager_remove',$target,'إلغاء التفويض'); ccchair_api_reply($ok,'تم إلغاء التفويض.');
}
ccchair_api_reply(false,'طلب غير معروف.');
?>
