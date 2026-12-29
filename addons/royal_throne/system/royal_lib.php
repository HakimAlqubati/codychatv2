<?php
if(!defined('BOOM')){ die(); }

function royal_stmt($sql, $types = '', $params = array()){
    global $mysqli;
    $st = $mysqli->prepare($sql);
    if(!$st){ return false; }
    if($types !== ''){
        $bind = array();
        $bind[] = $types;
        foreach($params as $k => &$v){ $bind[] = &$v; }
        unset($v);
        call_user_func_array(array($st, 'bind_param'), $bind);
    }
    if(!$st->execute()){
        $st->close();
        return false;
    }
    return $st;
}
function royal_one($sql, $types = '', $params = array()){
    $st = royal_stmt($sql, $types, $params);
    if(!$st){ return null; }
    $res = $st->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $st->close();
    return $row ?: null;
}
function royal_all($sql, $types = '', $params = array()){
    $st = royal_stmt($sql, $types, $params);
    if(!$st){ return array(); }
    $res = $st->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : array();
    $st->close();
    return $rows;
}
function royal_exec($sql, $types = '', $params = array()){
    $st = royal_stmt($sql, $types, $params);
    if(!$st){ return false; }
    $affected = $st->affected_rows;
    $st->close();
    return $affected;
}
function royal_json($data){
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
function royal_reply($ok, $data = array(), $message = ''){
    header('Content-Type: application/json; charset=utf-8');
    echo royal_json(array('ok' => (bool)$ok, 'data' => $data, 'message' => $message));
    exit;
}
function royal_owner(){
    global $data;
    // The native addon-management permission is the authority for delegated managers;
    // the site owner remains allowed even if the permission threshold is configured narrowly.
    return !empty($data) && (isOwner($data) || canManageAddons());
}
function royal_setting($key, $default = ''){
    $row = royal_one("SELECT setting_value FROM boom_rt_settings WHERE setting_key = ?", 's', array($key));
    return $row ? $row['setting_value'] : $default;
}
function royal_save_setting($key, $value, $actor = 0){
    return royal_exec("INSERT INTO boom_rt_settings (setting_key,setting_value,updated_by,updated_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)", 'ssii', array($key, (string)$value, (int)$actor, time()));
}
function royal_audit($action, $target = 0, $details = array(), $actor = null){
    global $data;
    if($actor === null && !empty($data['user_id'])){ $actor = (int)$data['user_id']; }
    if($actor === null){ $actor = 0; }
    return royal_exec("INSERT INTO boom_rt_audit (actor_id,action_key,target_id,details_json,created_at) VALUES (?,?,?,?,?)", 'isisi', array((int)$actor, (string)$action, (int)$target, royal_json($details), time()));
}
function royal_role_labels(){
    return array('king' => 'ملك/ملكة العرش', 'minister' => 'الوزير المالي', 'prince' => 'الأمير الملكي');
}
function royal_active_role($userId){
    $userId=(int)$userId;
    $user=royal_one("SELECT user_id FROM boom_users WHERE user_id=? AND user_delete=0 AND user_bot=0 LIMIT 1",'i',array($userId));
    if(!$user){ return null; }
    $now=time();
    $manualRoles=royal_all("SELECT * FROM boom_rt_roles WHERE user_id=? AND is_active=1 AND (ends_at=0 OR ends_at>?) ORDER BY role_key LIMIT 2", 'ii', array($userId, $now));
    if(count($manualRoles)!==1){ return null; }
    $role=$manualRoles[0]; $role['source']='addon';
    return $role;
}
function royal_role_roster(){
    $out=array();
    $labels=royal_role_labels();
    $rows=royal_all("SELECT r.*,u.user_name,u.user_tumb FROM boom_rt_roles r LEFT JOIN boom_users u ON u.user_id=r.user_id AND u.user_delete=0 AND u.user_bot=0 WHERE r.is_active=1 AND (r.ends_at=0 OR r.ends_at>?)",'i',array(time()));
    $byRole=array();
    foreach($rows as $row){ $byRole[$row['role_key']]=$row; }
    foreach($labels as $roleKey=>$label){
        if(isset($byRole[$roleKey]) && (int)$byRole[$roleKey]['user_id']>0 && !empty($byRole[$roleKey]['user_name'])){
            $row=$byRole[$roleKey];
            $row['source']='addon'; $row['native_rank']=0; $row['holder_count']=1; $row['conflict']=false;
            $out[]=$row;
        }
        else{
            $out[]=array('role_key'=>$roleKey,'user_id'=>0,'user_name'=>'','user_tumb'=>'','starts_at'=>0,'ends_at'=>0,'is_active'=>0,'source'=>'none','native_rank'=>0,'holder_count'=>0,'conflict'=>false);
        }
    }
    return $out;
}
function royal_online_roster($roomId){
    $sql="SELECT u.user_id,u.user_name,u.user_color,u.user_font,u.user_rank,u.user_level,u.user_dj,u.user_onair,u.user_join,u.user_sex,u.user_age,u.user_relation,u.user_tumb,u.user_cover,u.user_status,u.country,u.user_ghost,u.user_mute,u.user_rmute,u.user_mmute,u.room_mute,u.last_action,u.user_bot,u.user_role,u.user_mood,u.sshare,u.lshare,u.ashare,r.role_key AS royal_role FROM boom_users u JOIN (SELECT rr.user_id,MIN(rr.role_key) AS role_key FROM boom_rt_roles rr WHERE rr.is_active=1 AND (rr.ends_at=0 OR rr.ends_at>?) GROUP BY rr.user_id HAVING COUNT(DISTINCT rr.role_key)=1) r ON r.user_id=u.user_id WHERE u.user_roomid=? AND u.last_action>? AND u.user_status!=99 AND u.user_delete=0 AND u.user_bot=0 AND r.role_key IN ('king','minister','prince') ORDER BY FIELD(r.role_key,'king','minister','prince'),u.user_name ASC";
    return royal_all($sql,'iii',array(time(),(int)$roomId,getDelay()));
}
function royal_resource_field($resource){
    $map = array('gold' => 'gold_balance', 'ruby' => 'ruby_balance', 'level' => 'level_balance');
    return isset($map[$resource]) ? $map[$resource] : false;
}
function royal_reserved_field($resource){
    $map = array('gold' => 'gold_reserved', 'ruby' => 'ruby_reserved', 'level' => 'level_reserved');
    return isset($map[$resource]) ? $map[$resource] : false;
}
function royal_resource_enabled($resource){
    // Respect CodyChat's native feature switches. Never credit a wallet or level
    // that the chat has globally disabled.
    if($resource === 'gold' || $resource === 'ruby'){
        return function_exists('useWallet') && useWallet();
    }
    if($resource === 'level'){
        return function_exists('useLevel') && useLevel();
    }
    return false;
}
function royal_role_can_send($role, $resource){
    $permissions = array(
        'king' => array('gold','ruby','level'),
        'minister' => array('gold','ruby'),
        'prince' => array('level'),
    );
    return isset($permissions[$role]) && in_array($resource, $permissions[$role], true);
}
function royal_regenerate(){
    global $mysqli;
    $mysqli->begin_transaction();
    $t = royal_one("SELECT * FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    if(!$t){ $mysqli->rollback(); return false; }
    $now = time();
    $elapsed = max(0, $now - (int)$t['last_regen_at']);
    $updates = array();
    foreach(array('gold','ruby','level') as $r){
        if(!royal_resource_enabled($r)){
            $updates[$r] = array(0, 0.0);
            continue;
        }
        $raw = ($elapsed * (float)$t[$r . '_rate_hour'] / 3600) + (float)$t[$r . '_carry'];
        $earned = (int)floor(max(0, $raw));
        $carry = max(0, $raw - $earned);
        $updates[$r] = array($earned, $carry);
    }
    $ok = royal_exec("UPDATE boom_rt_treasury SET gold_balance=gold_balance+?,ruby_balance=ruby_balance+?,level_balance=level_balance+?,gold_carry=?,ruby_carry=?,level_carry=?,last_regen_at=?,updated_at=? WHERE id=1", 'iiidddii', array($updates['gold'][0],$updates['ruby'][0],$updates['level'][0],$updates['gold'][1],$updates['ruby'][1],$updates['level'][1],$now,$now));
    if($ok === false){ $mysqli->rollback(); return false; }
    $mysqli->commit();
    return true;
}
function royal_notify_user($target, $resource, $amount, $newLevel = 0, $sourceId = 0){
    if($resource === 'gold'){
        boomNotify('gold_share', array('target'=>(int)$target,'custom'=>(int)$amount,'icon'=>'gold','source'=>'royal','sourceid'=>(int)$sourceId));
    }
    elseif($resource === 'ruby'){
        boomNotify('ruby_share', array('target'=>(int)$target,'custom'=>(int)$amount,'icon'=>'ruby','source'=>'royal','sourceid'=>(int)$sourceId));
    }
    else {
        clearNotifyAction((int)$target, 'level');
        boomNotify('level', array('target'=>(int)$target,'custom'=>(int)$newLevel,'icon'=>'level','source'=>'royal','sourceid'=>(int)$sourceId));
    }
}
function royal_grant_to_member($targetId, $resource, $amount){
    global $mysqli, $setting;
    $targetId = (int)$targetId;
    $amount = (int)$amount;
    if($amount <= 0 || !$targetId){ return array(false, 'الكمية أو العضو غير صالح.'); }
    if(!royal_resource_enabled($resource)){
        $feature = ($resource === 'level') ? 'نظام المستويات' : 'نظام المحفظة (الذهب والياقوت)';
        return array(false, 'لا يمكن الصرف لأن '.$feature.' معطّل في إعدادات CodyChat.');
    }
    if($resource === 'gold'){
        $before = royal_one("SELECT user_gold AS balance FROM boom_users WHERE user_id=? AND user_delete=0 FOR UPDATE", 'i', array($targetId));
        if(!$before){ return array(false, 'العضو غير موجود أو غير نشط.'); }
        if((int)$before['balance'] > 2147483647 - $amount){ return array(false, 'سيؤدي هذا التحويل إلى تجاوز الحد الأقصى لحقل الذهب في CodyChat.'); }
        $new = (int)$before['balance'] + $amount;
        if(royal_exec("UPDATE boom_users SET user_gold=user_gold+? WHERE user_id=? AND user_delete=0", 'ii', array($amount,$targetId)) === false){ return array(false, 'تعذر تحديث الذهب.'); }
        return array(true, (int)$before['balance'], $new);
    }
    if($resource === 'ruby'){
        $before = royal_one("SELECT user_ruby AS balance FROM boom_users WHERE user_id=? AND user_delete=0 FOR UPDATE", 'i', array($targetId));
        if(!$before){ return array(false, 'العضو غير موجود أو غير نشط.'); }
        if((int)$before['balance'] > 2147483647 - $amount){ return array(false, 'سيؤدي هذا التحويل إلى تجاوز الحد الأقصى لحقل الجواهر في CodyChat.'); }
        $new = (int)$before['balance'] + $amount;
        if(royal_exec("UPDATE boom_users SET user_ruby=user_ruby+? WHERE user_id=? AND user_delete=0", 'ii', array($amount,$targetId)) === false){ return array(false, 'تعذر تحديث الجواهر.'); }
        return array(true, (int)$before['balance'], $new);
    }
    if($resource === 'level'){
        $target = royal_one("SELECT user_level FROM boom_users WHERE user_id=? AND user_delete=0 FOR UPDATE", 'i', array($targetId));
        if(!$target){ return array(false, 'العضو غير موجود أو غير نشط.'); }
        $levelBefore = (int)$target['user_level'];
        if($amount > 2147483647 - $levelBefore){ return array(false, 'سيؤدي هذا الإرسال إلى تجاوز الحد الأقصى لحقل المستوى في CodyChat.'); }
        $mode = max(1, (int)($setting['level_mode'] ?? 1));
        $exp = royal_one("SELECT exp_current,exp_week,exp_month,exp_total FROM boom_exp WHERE uid=? FOR UPDATE", 'i', array($targetId));
        if(!$exp){
            // Ensure the native XP row exists and is locked before changing user_level.
            if(royal_exec("INSERT IGNORE INTO boom_exp (uid,exp_current,exp_week,exp_month,exp_total) VALUES (?,0,0,0,0)", 'i', array($targetId))===false){
                return array(false, 'تعذر تهيئة سجل خبرة العضو.');
            }
            $exp = royal_one("SELECT exp_current,exp_week,exp_month,exp_total FROM boom_exp WHERE uid=? FOR UPDATE", 'i', array($targetId));
            if(!$exp){ return array(false, 'تعذر قراءة سجل خبرة العضو.'); }
        }
        // A direct royal-level award advances the existing progression field and resets
        // the current-step meter, recording the earned XP in the lifetime total.
        // requiredExp() is user_level * level_mode. Sum the cost of each
        // advanced level arithmetically instead of looping over a user-supplied
        // quantity, which would make large requests a CPU denial-of-service risk.
        $baseLevel = max(1, $levelBefore);
        $xpFloat = (float)$mode * (float)$amount * (2.0 * (float)$baseLevel + (float)$amount - 1.0) / 2.0;
        if(!is_finite($xpFloat) || $xpFloat > PHP_INT_MAX){ return array(false, 'كمية المستوى تتجاوز الحد الآمن للحساب.'); }
        $xp = (int)round($xpFloat);
        $needed = max(0, $xp - (int)$exp['exp_current']);
        foreach(array('exp_week','exp_month','exp_total') as $xpField){
            if((int)$exp[$xpField] > 2147483647 - $needed){ return array(false, 'سيؤدي هذا الإرسال إلى تجاوز الحد الأقصى لسجل الخبرة في CodyChat.'); }
        }
        $newCurrent = (int)$exp['exp_current'] + $needed;
        $leftover = $newCurrent > $xp ? $newCurrent - $xp : 0;
        // Match CodyChat newExp(): carry at most 20 XP to the next level.
        if($leftover > 20){ $leftover = 0; }
        if(royal_exec("UPDATE boom_users SET user_level=user_level+? WHERE user_id=?", 'ii', array($amount,$targetId)) === false){ return array(false, 'تعذر تحديث المستوى.'); }
        if(royal_exec("UPDATE boom_exp SET exp_current=?,exp_week=exp_week+?,exp_month=exp_month+?,exp_total=exp_total+? WHERE uid=?", 'iiiii', array($leftover,$needed,$needed,$needed,$targetId)) === false){ return array(false, 'تعذر تحديث سجل خبرة العضو.'); }
        return array(true, $levelBefore, $levelBefore + $amount, $needed);
    }
    return array(false, 'نوع المورد غير معروف.');
}
function royal_safe_send_resource($actorId, $targetName, $resource, $amount, $requestKey){
    global $mysqli;
    if(!royal_regenerate()){return array(false,'تعذر احتساب تجدد الخزينة.');}
    // This wrapper intentionally uses only the plugin ledger and member wallet fields.
    $amount = (int)$amount;
    $requestKey = preg_replace('/[^A-Za-z0-9_-]/','',(string)$requestKey);
    if(!in_array($resource,array('gold','ruby','level'),true) || $amount<1 || $amount>100000000 || strlen($requestKey)<16 || strlen($requestKey)>80){ return array(false,'بيانات العملية غير صالحة.'); }
    $target=royal_one("SELECT user_id,user_name FROM boom_users WHERE user_name=? AND user_delete=0 AND user_bot=0 LIMIT 1",'s',array(trim($targetName)));
    if(!$target){ return array(false,'لم يتم العثور على عضو حقيقي بهذا الاسم.'); }
    if((int)$target['user_id']===(int)$actorId){ return array(false,'لا يمكن إرسال موارد الخزينة إلى حساب صاحب العملية نفسه.'); }
    $existing=royal_one("SELECT actor_id,target_id,resource,amount,balance_after,status,operation,ledger_id FROM boom_rt_ledger WHERE request_key=?",'s',array($requestKey));
    if($existing){
        if((int)$existing['actor_id']===(int)$actorId && (int)$existing['target_id']===(int)$target['user_id'] && $existing['resource']===$resource && (int)$existing['amount']===$amount && $existing['status']==='success' && $existing['operation']==='send'){
            return array(true,array('resource'=>$resource,'amount'=>$amount,'recipient'=>$target['user_name'],'balance_after'=>(int)$existing['balance_after'],'already_processed'=>true));
        }
        return array(false,'مفتاح الطلب مستخدم لعملية أخرى؛ لم يُنفذ أي تحويل جديد.');
    }
    $mysqli->begin_transaction();
    // Lock the treasury before member rows for a consistent lock order across
    // sends, prize payouts, retries, deposits, and corrections.
    $balField=royal_resource_field($resource); $resField=royal_reserved_field($resource);
    $t=royal_one("SELECT `$balField` AS balance,`$resField` AS reserved FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    if(!$t){$mysqli->rollback();return array(false,'الخزينة غير مهيأة.');}
    $activeFlag=royal_one("SELECT setting_value FROM boom_rt_settings WHERE setting_key='enabled' FOR UPDATE");
    if(!$activeFlag || $activeFlag['setting_value']!=='1'){$mysqli->rollback();return array(false,'إضافة العرش الملكي معطلة حاليًا.');}
    $actor=royal_one("SELECT user_rank FROM boom_users WHERE user_id=? AND user_delete=0 AND user_bot=0 FOR UPDATE",'i',array((int)$actorId));
    if(!$actor){$mysqli->rollback();return array(false,'حساب صاحب العملية غير متاح.');}
    $manualRoles=royal_all("SELECT role_key FROM boom_rt_roles WHERE user_id=? AND is_active=1 AND (ends_at=0 OR ends_at>?) ORDER BY role_key LIMIT 2 FOR UPDATE",'ii',array((int)$actorId,time()));
    if(count($manualRoles)>1){$mysqli->rollback();return array(false,'يوجد أكثر من منصب ملكي نشط لحسابك؛ تم إيقاف الإرسال حتى تصحيح التعيينات.');}
    $role=count($manualRoles)===1 ? $manualRoles[0]['role_key'] : '';
    if(!$role || !royal_role_can_send($role,$resource)){ $mysqli->rollback(); return array(false,'صلاحيات منصبك لا تسمح بإرسال هذا المورد.'); }
    $before=(int)$t['balance']; $available=$before-(int)$t['reserved'];
    if($available<$amount){ $mysqli->rollback(); return array(false,'رصيد الخزينة المتاح غير كافٍ بعد حجز الجوائز.'); }
    $grant=royal_grant_to_member((int)$target['user_id'],$resource,$amount);
    if(!$grant[0]){ $mysqli->rollback(); return array(false,$grant[1]); }
    $after=$before-$amount;
    if(royal_exec("UPDATE boom_rt_treasury SET `$balField`=`$balField`-?,updated_at=? WHERE id=1",'ii',array($amount,time()))===false){ $mysqli->rollback(); return array(false,'فشل خصم الخزينة.'); }
    $st=$mysqli->prepare("INSERT INTO boom_rt_ledger (request_key,actor_id,actor_role,target_id,resource,amount,balance_before,balance_after,operation,status,created_at) VALUES (?,?,?,?,?,?,?,?, 'send','success',?)");
    if(!$st){ $mysqli->rollback(); return array(false,'تعذر تجهيز سجل العملية.'); }
    $actorRole=$role; $targetId=(int)$target['user_id']; $now=time();
    $st->bind_param('sisisiiii',$requestKey,$actorId,$actorRole,$targetId,$resource,$amount,$before,$after,$now);
    if(!$st->execute()){ $st->close(); $mysqli->rollback(); return array(false,'تعذر حفظ سجل العملية.'); }
    $ledgerId=(int)$mysqli->insert_id; $st->close();
    if(royal_audit('treasury_send',(int)$target['user_id'],array('role'=>$role,'resource'=>$resource,'amount'=>$amount,'balance_before'=>$before,'balance_after'=>$after),(int)$actorId)===false){$mysqli->rollback();return array(false,'تعذر حفظ سجل العملية الإدارية؛ أُلغيت العملية المالية.');}
    $mysqli->commit();
    redisUpdateUser((int)$target['user_id']);
    royal_notify_user((int)$target['user_id'],$resource,$amount,$resource==='level'?(int)$grant[2]:0,$ledgerId);
    return array(true,array('resource'=>$resource,'amount'=>$amount,'recipient'=>$target['user_name'],'balance_after'=>$after));
}
function royal_notify_all($message, $sourceId){
    global $setting;
    $users=royal_all("SELECT user_id FROM boom_users WHERE user_delete=0 AND user_bot=0");
    $ids=array_map(function($u){return (int)$u['user_id'];},$users);
    foreach(array_chunk($ids,250) as $batch){
        boomListNotify($batch,'custom',array('custom'=>$message,'icon'=>'announce','source'=>'royal','sourceid'=>(int)$sourceId));
    }
    $rooms=royal_all("SELECT DISTINCT user_roomid AS room_id FROM boom_users WHERE user_delete=0 AND user_bot=0 AND user_roomid>0 AND last_action>?",'i',array(getDelay()));
    foreach($rooms as $r){
        if((int)$r['room_id']>0){botPostChat((int)$setting['system_id'],(int)$r['room_id'],htmlspecialchars($message,ENT_QUOTES,'UTF-8'),array('type'=>'public__message'));}
    }
}
function royal_reward_totals(){
    $rows=royal_all("SELECT resource,SUM(amount) AS total FROM boom_rt_reward_config WHERE enabled=1 AND amount>0 GROUP BY resource");
    $totals=array('gold'=>0,'ruby'=>0,'level'=>0);
    foreach($rows as $r){ $totals[$r['resource']]=(int)$r['total']; }
    return $totals;
}
function royal_start_event($themeId, $durationSeconds, $startsAt, $actorId){
    global $mysqli;
    if(!royal_regenerate()){return array(false,'تعذر احتساب تجدد الخزينة.');}
    $themes=json_decode(file_get_contents(__DIR__.'/../files/themes.json'),true);
    $known=false; foreach($themes as $t){ if($t['id']===$themeId){$known=true;break;} }
    if(!$known){ return array(false,'المملكة المختارة غير معروفة.'); }
    $durationSeconds=max(300,min(2592000,(int)$durationSeconds));
    $startsAt=(int)$startsAt; if($startsAt<time()-60){$startsAt=time();}
    $mysqli->begin_transaction();
    $treasury=royal_one("SELECT * FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    if(!$treasury){$mysqli->rollback();return array(false,'الخزينة غير مهيأة.');}
    $active=royal_one("SELECT event_id FROM boom_rt_events WHERE status IN ('scheduled','running','finishing') LIMIT 1 FOR UPDATE");
    if($active){$mysqli->rollback();return array(false,'هناك مسابقة مجدولة أو جارية بالفعل.');}
    $required=royal_reward_totals();
    foreach($required as $res=>$qty){
        if($qty > 0 && !royal_resource_enabled($res)){
            $mysqli->rollback();
            $feature = ($res === 'level') ? 'نظام المستويات' : 'نظام المحفظة (الذهب والياقوت)';
            return array(false,'لا يمكن بدء المسابقة لأن مكافأة '.$res.' مفعّلة بينما '.$feature.' معطّل في CodyChat.');
        }
        $bf=royal_resource_field($res); $rf=royal_reserved_field($res);
        if((int)$treasury[$bf]-(int)$treasury[$rf]<$qty){
            $mysqli->rollback(); return array(false,'الخزينة لا تكفي لحجز مكافآت '.$res.' المطلوبة: '.$qty.'.');
        }
    }
    // Snapshot source IDs before establishing the actual event start boundary.
    // For an immediate event, starts_at is assigned after the snapshot so activities
    // inserted after the cursor boundary cannot be silently skipped.
    if(!royal_reset_sync_cursors()){$mysqli->rollback();return array(false,'تعذر تجهيز مؤشرات مزامنة النشاط.');}
    $now=time();
    if($startsAt<=$now){$startsAt=$now;}
    $end=$startsAt+$durationSeconds;
    $status=$startsAt>$now?'scheduled':'running';
    $st=$mysqli->prepare("INSERT INTO boom_rt_events (event_type,theme_id,status,starts_at,ends_at,started_by,started_at,created_at) VALUES ('royal_competition',?,?,?,?,?,?,?)");
    if(!$st){$mysqli->rollback();return array(false,'تعذر إنشاء المسابقة.');}
    $startedAt=$status==='running'?$now:0;
    $st->bind_param('ssiiiii',$themeId,$status,$startsAt,$end,$actorId,$startedAt,$now);
    if(!$st->execute()){$st->close();$mysqli->rollback();return array(false,'تعذر حفظ المسابقة.');}
    $eventId=(int)$mysqli->insert_id; $st->close();
    foreach($required as $res=>$qty){
        if($qty>0){
            $rf=royal_reserved_field($res);
            if(royal_exec("UPDATE boom_rt_treasury SET `$rf`=`$rf`+?,updated_at=? WHERE id=1",'ii',array($qty,$now))===false){$mysqli->rollback();return array(false,'تعذر حجز موارد الجوائز.');}
        }
    }
    if($status==='running' && royal_save_setting('theme_id',$themeId,$actorId)===false){$mysqli->rollback();return array(false,'تعذر حفظ الثيم عند بدء المسابقة.');}
    if(royal_audit('event_created',$eventId,array('theme'=>$themeId,'starts_at'=>$startsAt,'ends_at'=>$end,'reserved'=>$required),$actorId)===false){$mysqli->rollback();return array(false,'تعذر حفظ سجل إنشاء المسابقة.');}
    $mysqli->commit();
    if($status==='running'){
        royal_notify_all('تم بدء حدث '.($themes[array_search($themeId,array_column($themes,'id'))]['name'] ?? 'العرش الملكي').'!',$eventId);
    }
    return array(true,array('event_id'=>$eventId,'status'=>$status,'starts_at'=>$startsAt,'ends_at'=>$end));
}
function royal_reset_sync_cursors(){
    $ids=royal_one("SELECT IFNULL((SELECT MAX(post_id) FROM boom_chat),0) AS c,IFNULL((SELECT MAX(id) FROM boom_pro_like),0) AS p,IFNULL((SELECT MAX(reply_id) FROM boom_news_reply),0) AS r,IFNULL((SELECT MAX(id) FROM boom_news_like),0) AS n");
    if(!$ids){return false;}
    return royal_exec("UPDATE boom_rt_sync SET chat_cursor=?,profile_like_cursor=?,news_reply_cursor=?,news_reaction_cursor=?,updated_at=? WHERE id=1",'iiiii',array((int)$ids['c'],(int)$ids['p'],(int)$ids['r'],(int)$ids['n'],time()))!==false;
}
function royal_finish_event($eventId, $actorId = 0){
    global $mysqli;
    $eventId=(int)$eventId;
    $candidate=royal_one("SELECT event_id,status,starts_at,ends_at FROM boom_rt_events WHERE event_id=?",'i',array($eventId));
    if($candidate && $candidate['status']==='running'){royal_sync_points($candidate,true);}

    $mysqli->begin_transaction();
    // Keep the global lock order identical to event creation and payout processing.
    $treasuryLock=royal_one("SELECT id FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    if(!$treasuryLock){$mysqli->rollback();return false;}
    $event=royal_one("SELECT * FROM boom_rt_events WHERE event_id=? FOR UPDATE",'i',array($eventId));
    if(!$event){$mysqli->rollback();return false;}

    if($event['status']==='finished'){
        $mysqli->commit();
        royal_process_payouts($eventId);
        $pending=royal_one("SELECT COUNT(*) AS c FROM boom_rt_payouts WHERE event_id=? AND status IN ('held','failed')",'i',array($eventId));
        if(royal_exec("UPDATE boom_rt_events SET result_state=? WHERE event_id=?",'si',array(((int)($pending['c'] ?? 0)===0?'complete':'partial'),$eventId))===false){return false;}
        return true;
    }

    // A scheduled event may be cancelled by the owner before it starts. Release
    // the exact reservations made from the unchanged reward configuration.
    if($event['status']==='scheduled'){
        $totals=royal_reward_totals();
        foreach($totals as $resource=>$quantity){
            if($quantity>0){
                $reserved=royal_reserved_field($resource);
                if(royal_exec("UPDATE boom_rt_treasury SET `$reserved`=GREATEST(0,`$reserved`-?),updated_at=? WHERE id=1",'ii',array((int)$quantity,time()))===false){$mysqli->rollback();return false;}
            }
        }
        if(royal_exec("UPDATE boom_rt_events SET status='cancelled',finished_at=?,result_state='cancelled' WHERE event_id=? AND status='scheduled'",'ii',array(time(),$eventId))===false){$mysqli->rollback();return false;}
        if(royal_audit('event_cancelled',$eventId,array('reason'=>'owner_cancelled_before_start'),$actorId)===false){$mysqli->rollback();return false;}
        $mysqli->commit();
        royal_notify_all('تم إلغاء الحدث الملكي المجدول قبل بدايته.',$eventId);
        return true;
    }

    if(!in_array($event['status'],array('running','finishing'),true)){$mysqli->rollback();return false;}
    if(royal_exec("UPDATE boom_rt_events SET status='finishing' WHERE event_id=?",'i',array($eventId))===false){$mysqli->rollback();return false;}

    $leaderStmt=royal_stmt("SELECT p.member_id, SUM(p.points) AS points FROM boom_rt_point_log p JOIN boom_users u ON u.user_id=p.member_id AND u.user_delete=0 AND u.user_bot=0 WHERE p.event_id=? GROUP BY p.member_id HAVING SUM(p.points)>0 ORDER BY points DESC,p.member_id ASC LIMIT 15",'i',array($eventId));
    if(!$leaderStmt){$mysqli->rollback();return false;}
    $leaderResult=$leaderStmt->get_result();
    $leaders=$leaderResult ? $leaderResult->fetch_all(MYSQLI_ASSOC) : array();
    $leaderStmt->close();

    $nowFinish=time();
    $previousRoles=royal_all("SELECT role_key,user_id FROM boom_rt_roles WHERE is_active=1 FOR UPDATE");
    if(royal_exec("UPDATE boom_rt_roles SET is_active=0,ends_at=?,updated_at=? WHERE is_active=1",'ii',array($nowFinish,$nowFinish))===false){$mysqli->rollback();return false;}

    $newRoleOwners=array();
    $rank=1;
    foreach($leaders as $leader){
        $memberId=(int)$leader['member_id'];
        $points=(int)$leader['points'];
        $now=time();
        $resultOk=royal_exec("INSERT INTO boom_rt_results (event_id,rank_no,member_id,points,created_at) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE member_id=VALUES(member_id),points=VALUES(points),created_at=VALUES(created_at)",'iiiii',array($eventId,$rank,$memberId,$points,$now));
        if($resultOk===false){$mysqli->rollback();return false;}

        if($rank<=3){
            $role=array(1=>'king',2=>'minister',3=>'prince')[$rank];
            $winner=royal_one("SELECT user_id FROM boom_users WHERE user_id=? AND user_delete=0 AND user_bot=0 FOR UPDATE",'i',array($memberId));
            if(!$winner){$mysqli->rollback();return false;}
            $roleOk=royal_exec("INSERT INTO boom_rt_roles (role_key,user_id,starts_at,ends_at,assigned_by,event_id,is_active,updated_at) VALUES (?,?,?,?,?,?,1,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),starts_at=VALUES(starts_at),ends_at=0,assigned_by=VALUES(assigned_by),event_id=VALUES(event_id),is_active=1,updated_at=VALUES(updated_at)",'siiiiii',array($role,$memberId,$now,0,(int)$actorId,$eventId,$now));
            if($roleOk===false){$mysqli->rollback();return false;}
            $newRoleOwners[$role]=$memberId;
            if(royal_audit('tournament_role_award',$memberId,array('role'=>$role,'event_id'=>$eventId,'rank'=>$rank),$actorId)===false){$mysqli->rollback();return false;}
        }

        if($rank>=4 && $rank<=15){
            $cfg=royal_one("SELECT resource,amount,enabled FROM boom_rt_reward_config WHERE rank_no=?",'i',array($rank));
            if($cfg && (int)$cfg['enabled']===1 && (int)$cfg['amount']>0){
                $request='event-'.$eventId.'-rank-'.$rank;
                $payoutOk=royal_exec("INSERT INTO boom_rt_payouts (event_id,rank_no,member_id,resource,amount,status,request_key,created_at) VALUES (?,?,?,?,?,'held',?,?) ON DUPLICATE KEY UPDATE member_id=VALUES(member_id),resource=VALUES(resource),amount=VALUES(amount)",'iiisisi',array($eventId,$rank,$memberId,$cfg['resource'],(int)$cfg['amount'],$request,$now));
                if($payoutOk===false){$mysqli->rollback();return false;}
            }
        }
        $rank++;
    }

    // Release reservations for enabled prize ranks that have no eligible winner.
    for($pr=4;$pr<=15;$pr++){
        $has=royal_one("SELECT result_id FROM boom_rt_results WHERE event_id=? AND rank_no=?",'ii',array($eventId,$pr));
        if(!$has){
            $cfg=royal_one("SELECT resource,amount,enabled FROM boom_rt_reward_config WHERE rank_no=?",'i',array($pr));
            if($cfg && (int)$cfg['enabled']===1 && (int)$cfg['amount']>0){
                $reserved=royal_reserved_field($cfg['resource']);
                if(royal_exec("UPDATE boom_rt_treasury SET `$reserved`=GREATEST(0,`$reserved`-?),updated_at=? WHERE id=1",'ii',array((int)$cfg['amount'],time()))===false){$mysqli->rollback();return false;}
            }
        }
    }
    if(royal_exec("UPDATE boom_rt_events SET status='finished',finished_at=?,result_state='pending' WHERE event_id=?",'ii',array(time(),$eventId))===false){$mysqli->rollback();return false;}
    if(royal_audit('event_finished',$eventId,array('participants'=>count($leaders),'new_roles'=>$newRoleOwners),$actorId)===false){$mysqli->rollback();return false;}
    $mysqli->commit();

    $roleLabels=royal_role_labels();
    foreach($previousRoles as $previous){
        $rk=$previous['role_key'];$oldId=(int)$previous['user_id'];
        if($oldId>0 && (!isset($newRoleOwners[$rk]) || $newRoleOwners[$rk]!==$oldId)){
            boomNotify('custom',array('target'=>$oldId,'custom'=>'انتهى منصبك في العرش الملكي: '.($roleLabels[$rk] ?? $rk),'icon'=>'announce','source'=>'royal','sourceid'=>$eventId));
        }
    }
    foreach(array_slice($leaders,0,3) as $idx=>$leader){ $message='تم تتويجك في العرش الملكي بالمركز '.($idx+1); boomNotify('custom',array('target'=>(int)$leader['member_id'],'custom'=>$message,'icon'=>'announce','source'=>'royal','sourceid'=>$eventId)); }
    royal_process_payouts($eventId);
    royal_notify_all('انتهت المسابقة الملكية وبدأ إعلان النتائج.',$eventId);
    $pending=royal_one("SELECT COUNT(*) AS c FROM boom_rt_payouts WHERE event_id=? AND status IN ('held','failed')",'i',array($eventId));
    if(royal_exec("UPDATE boom_rt_events SET result_state=? WHERE event_id=?",'si',array(((int)($pending['c'] ?? 0)===0?'complete':'partial'),$eventId))===false){return false;}
    return true;
}
function royal_fail_payout($payoutId, $resource, $amount, $reason){
    global $mysqli;
    $bf=royal_resource_field($resource); $rf=royal_reserved_field($resource);
    if(!$bf || !$rf){ return false; }
    $mysqli->begin_transaction();
    $t=royal_one("SELECT `$rf` AS reserved FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    $p=royal_one("SELECT status FROM boom_rt_payouts WHERE payout_id=? FOR UPDATE",'i',array((int)$payoutId));
    if(!$p || $p['status']!=='held'){$mysqli->rollback();return false;}
    if($t && (int)$t['reserved']>0){
        $release=min((int)$amount,(int)$t['reserved']);
        if(royal_exec("UPDATE boom_rt_treasury SET `$rf`=`$rf`-?,updated_at=? WHERE id=1",'ii',array($release,time()))===false){$mysqli->rollback();return false;}
    }
    $ok=royal_exec("UPDATE boom_rt_payouts SET status='failed',error_text=? WHERE payout_id=? AND status='held'",'si',array(substr((string)$reason,0,250),(int)$payoutId));
    if($ok===false){$mysqli->rollback();return false;}
    $mysqli->commit();
    return true;
}
function royal_process_payouts($eventId = 0){
    global $mysqli;
    $sql="SELECT payout_id FROM boom_rt_payouts WHERE status='held'"; $types=''; $params=array();
    if($eventId){$sql.=" AND event_id=?";$types='i';$params[]=(int)$eventId;}
    $sql.=" ORDER BY payout_id ASC LIMIT 50";
    $rows=royal_all($sql,$types,$params);
    foreach($rows as $row){
        $mysqli->begin_transaction();
        // Lock treasury first, matching normal wallet operations and retry flow.
        $t=royal_one("SELECT gold_balance,gold_reserved,ruby_balance,ruby_reserved,level_balance,level_reserved FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
        $p=royal_one("SELECT * FROM boom_rt_payouts WHERE payout_id=? FOR UPDATE",'i',array((int)$row['payout_id']));
        if(!$p || $p['status']!=='held'){$mysqli->rollback();continue;}
        $bf=royal_resource_field($p['resource']); $rf=royal_reserved_field($p['resource']);
        if(!$bf || !$rf || !$t){$mysqli->rollback();royal_fail_payout((int)$p['payout_id'],$p['resource'],(int)$p['amount'],'الخزينة أو نوع المورد غير متاح.');continue;}
        $user=royal_one("SELECT user_id FROM boom_users WHERE user_id=? AND user_delete=0 AND user_bot=0 FOR UPDATE",'i',array((int)$p['member_id']));
        if(!$user || (int)$t[$bf]<(int)$p['amount'] || (int)$t[$rf]<(int)$p['amount']){
            $release=min((int)$p['amount'],(int)$t[$rf]);
            if($release>0 && royal_exec("UPDATE boom_rt_treasury SET `$rf`=`$rf`-?,updated_at=? WHERE id=1",'ii',array($release,time()))===false){
                $mysqli->rollback();
                continue;
            }
            $reason=!$user?'المستفيد لم يعد متاحًا.':'رصيد الخزينة أو الحجز غير كافٍ.';
            if(royal_exec("UPDATE boom_rt_payouts SET status='failed',error_text=? WHERE payout_id=? AND status='held'",'si',array($reason,(int)$p['payout_id']))===false){
                $mysqli->rollback();
                continue;
            }
            if(royal_audit('payout_failed',(int)$p['member_id'],array('event_id'=>(int)$p['event_id'],'rank'=>(int)$p['rank_no'],'reason'=>$reason),0)===false){
                $mysqli->rollback();
                continue;
            }
            $mysqli->commit();
            continue;
        }
        $grant=royal_grant_to_member((int)$p['member_id'],$p['resource'],(int)$p['amount']);
        if(!$grant[0]){
            $mysqli->rollback();
            royal_fail_payout((int)$p['payout_id'],$p['resource'],(int)$p['amount'],$grant[1]);
            continue;
        }
        $before=(int)$t[$bf]; $after=$before-(int)$p['amount']; $now=time();
        if(royal_exec("UPDATE boom_rt_treasury SET `$bf`=`$bf`-?,`$rf`=`$rf`-?,updated_at=? WHERE id=1",'iii',array((int)$p['amount'],(int)$p['amount'],$now))===false){
            $mysqli->rollback();
            royal_fail_payout((int)$p['payout_id'],$p['resource'],(int)$p['amount'],'تعذر خصم الخزينة.');
            continue;
        }
        $st=$mysqli->prepare("INSERT INTO boom_rt_ledger (request_key,actor_id,actor_role,target_id,resource,amount,balance_before,balance_after,operation,status,created_at) VALUES (?,0,'owner',?,?,?,?,?,'prize','success',?)");
        if(!$st){
            $mysqli->rollback();
            royal_fail_payout((int)$p['payout_id'],$p['resource'],(int)$p['amount'],'تعذر إنشاء السجل المالي.');
            continue;
        }
        $rid=(int)$p['member_id']; $res=$p['resource']; $qty=(int)$p['amount'];
        $st->bind_param('sisiiii',$p['request_key'],$rid,$res,$qty,$before,$after,$now);
        $ledgerOk=$st->execute(); $st->close();
        if(!$ledgerOk){
            $mysqli->rollback();
            royal_fail_payout((int)$p['payout_id'],$p['resource'],(int)$p['amount'],'تعذر حفظ السجل المالي.');
            continue;
        }
        if(royal_exec("UPDATE boom_rt_payouts SET status='paid',paid_at=?,error_text='' WHERE payout_id=? AND status='held'",'ii',array($now,(int)$p['payout_id']))===false){
            $mysqli->rollback();
            royal_fail_payout((int)$p['payout_id'],$p['resource'],(int)$p['amount'],'تعذر تحديث حالة المكافأة.');
            continue;
        }
        $mysqli->commit();
        redisUpdateUser((int)$p['member_id']);
        royal_notify_user((int)$p['member_id'],$p['resource'],(int)$p['amount'],$p['resource']==='level'?(int)$grant[2]:0,(int)$p['payout_id']);
    }
}
function royal_expire_roles(){
    global $mysqli;
    $mysqli->begin_transaction();
    $rows=royal_all("SELECT role_key,user_id FROM boom_rt_roles WHERE is_active=1 AND ends_at>0 AND ends_at<=? ORDER BY role_key FOR UPDATE",'i',array(time()));
    if(!$rows){$mysqli->commit();return true;}
    $now=time();
    foreach($rows as $row){
        if(royal_exec("UPDATE boom_rt_roles SET is_active=0,updated_at=? WHERE role_key=? AND user_id=? AND is_active=1 AND ends_at>0 AND ends_at<=?",'isii',array($now,$row['role_key'],(int)$row['user_id'],$now))===false){$mysqli->rollback();return false;}
        if(royal_audit('role_expired',(int)$row['user_id'],array('role'=>$row['role_key'],'expired_at'=>$now),0)===false){$mysqli->rollback();return false;}
    }
    $mysqli->commit();
    $labels=royal_role_labels();
    foreach($rows as $row){
        boomNotify('custom',array('target'=>(int)$row['user_id'],'custom'=>'انتهت مدة منصبك في العرش الملكي: '.($labels[$row['role_key']] ?? $row['role_key']),'icon'=>'announce','source'=>'royal','sourceid'=>0));
    }
    return true;
}
function royal_tick(){
    global $mysqli;
    if(royal_setting('enabled','1')!=='1'){return;}
    royal_expire_roles();
    royal_regenerate();
    $event=royal_one("SELECT * FROM boom_rt_events WHERE status IN ('scheduled','running','finishing') ORDER BY event_id DESC LIMIT 1");
    if(!$event){
        $finished=royal_one("SELECT event_id FROM boom_rt_events WHERE status='finished' AND result_state IN ('pending','partial') ORDER BY event_id DESC LIMIT 1");
        if($finished){
            royal_process_payouts((int)$finished['event_id']);
            $pending=royal_one("SELECT COUNT(*) AS c FROM boom_rt_payouts WHERE event_id=? AND status IN ('held','failed')",'i',array((int)$finished['event_id']));
            royal_exec("UPDATE boom_rt_events SET result_state=? WHERE event_id=?",'si',array(((int)($pending['c'] ?? 0)===0?'complete':'partial'),(int)$finished['event_id']));
        }
        royal_sync_room_entries(); return;
    }
    $now=time();
    if($event['status']==='scheduled' && (int)$event['starts_at']<=$now){
        $mysqli->begin_transaction();
        $locked=royal_one("SELECT * FROM boom_rt_events WHERE event_id=? FOR UPDATE",'i',array((int)$event['event_id']));
        $changed=0;
        if($locked && $locked['status']==='scheduled' && (int)$locked['starts_at']<=$now){
            $changed=royal_exec("UPDATE boom_rt_events SET status='running',started_at=? WHERE event_id=? AND status='scheduled'",'ii',array($now,(int)$event['event_id']));
            if($changed===false || royal_save_setting('theme_id',$locked['theme_id'],(int)$locked['started_by'])===false || royal_audit('event_started',(int)$locked['event_id'],array('theme_id'=>$locked['theme_id']),0)===false){
                $mysqli->rollback();
                return;
            }
            $event=$locked;
            $event['status']='running';
        }
        $mysqli->commit();
        if($changed>0){
            $themes=json_decode(file_get_contents(__DIR__.'/../files/themes.json'),true);$themeName='العرش الملكي';foreach($themes as $t){if($t['id']===$event['theme_id']){$themeName=$t['name'];break;}}
            royal_notify_all('تم بدء حدث '.$themeName.'!',(int)$event['event_id']);
        }
    }
    if($event['status']==='running'){
        royal_sync_points($event);
        royal_sync_room_entries();
        if((int)$event['ends_at']<=$now){ royal_finish_event((int)$event['event_id'],0); }
    }
    elseif($event['status']==='finishing'){
        royal_finish_event((int)$event['event_id'],0);
    }
    royal_process_payouts((int)$event['event_id']);
}
function royal_add_point($eventId,$memberId,$source,$sourceId,$date){
    global $mysqli;
    if(!$eventId || !$memberId || !$sourceId){return false;}
    if($date < 1){$date=time();}
    $insert=royal_exec("INSERT IGNORE INTO boom_rt_point_log (event_id,member_id,source_key,source_id,points,created_at) VALUES (?,?,?,?,1,?)",'iissi',array((int)$eventId,(int)$memberId,(string)$source,(string)$sourceId,(int)$date));
    return $insert !== false && $insert > 0;
}
function royal_prune_deleted_points($eventId){
    // Preserve zero-point tombstones so deleting and recreating the same activity cannot farm points.
    royal_exec("UPDATE boom_rt_point_log p SET points=0 WHERE p.event_id=? AND p.source_key='message' AND NOT EXISTS (SELECT 1 FROM boom_chat c WHERE c.post_id=CAST(p.source_id AS UNSIGNED))",'i',array((int)$eventId));
    royal_exec("UPDATE boom_rt_point_log p SET points=0 WHERE p.event_id=? AND p.source_key='profile_like' AND NOT EXISTS (SELECT 1 FROM boom_pro_like x WHERE CONCAT(x.hunter,':',x.target)=p.source_id)",'i',array((int)$eventId));
    royal_exec("UPDATE boom_rt_point_log p SET points=0 WHERE p.event_id=? AND p.source_key='news_comment' AND NOT EXISTS (SELECT 1 FROM boom_news_reply r WHERE r.reply_id=CAST(p.source_id AS UNSIGNED))",'i',array((int)$eventId));
    royal_exec("UPDATE boom_rt_point_log p SET points=0 WHERE p.event_id=? AND p.source_key='news_reaction' AND NOT EXISTS (SELECT 1 FROM boom_news_like n WHERE CONCAT(n.uid,':',n.like_post)=p.source_id)",'i',array((int)$eventId));
}
function royal_sync_points($event, $drainAll = false){
    global $mysqli, $setting;
    $eventId=(int)$event['event_id'];
    // Serialize synchronization with competition finalization so no points arrive after ranking closes.
    $mysqli->begin_transaction();
    $locked=royal_one("SELECT status,starts_at,ends_at FROM boom_rt_events WHERE event_id=? FOR UPDATE",'i',array($eventId));
    if(!$locked || $locked['status']!=='running'){$mysqli->rollback();return;}
    $start=(int)$locked['starts_at'];$end=(int)$locked['ends_at'];
    $sync=royal_one("SELECT * FROM boom_rt_sync WHERE id=1 FOR UPDATE");
    if(!$sync){$mysqli->rollback();return;}
    $batch=200;
    $queries=array(
        // LEFT JOINs deliberately retain every source row in the cursor stream.
        // Otherwise deleted/bot/system rows would be invisible to the cursor and
        // repeatedly scanned on every cron run when no eligible row followed them.
        array('chat_cursor','SELECT c.post_id AS sid,c.user_id AS uid,c.post_date AS sdate,c.type AS source_type,IFNULL(c.syslog,0) AS source_syslog,IFNULL(c.pghost,0) AS source_ghost,u.user_delete AS user_deleted,u.user_bot AS user_is_bot FROM boom_chat c LEFT JOIN boom_users u ON u.user_id=c.user_id WHERE c.post_id>? ORDER BY c.post_id ASC LIMIT '.$batch,'message','source_message'),
        array('profile_like_cursor','SELECT p.id AS sid,CONCAT(p.hunter,\':\',p.target) AS point_id,p.hunter AS uid,p.like_date AS sdate,u.user_delete AS user_deleted,u.user_bot AS user_is_bot FROM boom_pro_like p LEFT JOIN boom_users u ON u.user_id=p.hunter WHERE p.id>? ORDER BY p.id ASC LIMIT '.$batch,'profile_like','source_profile_like'),
        array('news_reply_cursor','SELECT r.reply_id AS sid,r.reply_user AS uid,r.reply_date AS sdate,u.user_delete AS user_deleted,u.user_bot AS user_is_bot FROM boom_news_reply r LEFT JOIN boom_users u ON u.user_id=r.reply_user WHERE r.reply_id>? ORDER BY r.reply_id ASC LIMIT '.$batch,'news_comment','source_news_comment'),
        array('news_reaction_cursor','SELECT n.id AS sid,CONCAT(n.uid,\':\',n.like_post) AS point_id,n.uid AS uid,n.like_date AS sdate,u.user_delete AS user_deleted,u.user_bot AS user_is_bot FROM boom_news_like n LEFT JOIN boom_users u ON u.user_id=n.uid WHERE n.id>? ORDER BY n.id ASC LIMIT '.$batch,'news_reaction','source_news_reaction')
    );
    $cursorUpdates=array();
    foreach($queries as $q){
        $cursor=(int)$sync[$q[0]];
        $enabled=royal_setting($q[3],'1')==='1';
        do {
            $rows=royal_all($q[1],'i',array($cursor));
            foreach($rows as $r){
                $cursor=max($cursor,(int)$r['sid']);
                $dt=(int)$r['sdate'];
                $eligible=isset($r['user_deleted'],$r['user_is_bot']) && (int)$r['user_deleted']===0 && (int)$r['user_is_bot']===0 && (int)$r['uid']>0;
                if($q[2]==='message'){
                    $eligible=$eligible && (int)$r['uid']!==(int)($setting['system_id'] ?? 0) && $r['source_type']==='public__message' && (int)$r['source_syslog']===0 && (int)$r['source_ghost']===0;
                }
                if($enabled && $eligible && $dt >= $start && $dt <= $end){$sourceId=(string)($r['point_id'] ?? $r['sid']);royal_add_point($eventId,(int)$r['uid'],$q[2],$sourceId,$dt);}
            }
            // Normal polling is bounded to one 200-row batch per source. The final
            // close drains all remaining batches before the leaderboard is frozen.
        } while($drainAll && count($rows)===$batch);
        $cursorUpdates[$q[0]]=$cursor;
    }
    $ok=royal_exec("UPDATE boom_rt_sync SET chat_cursor=?,profile_like_cursor=?,news_reply_cursor=?,news_reaction_cursor=?,updated_at=? WHERE id=1",'iiiii',array($cursorUpdates['chat_cursor'],$cursorUpdates['profile_like_cursor'],$cursorUpdates['news_reply_cursor'],$cursorUpdates['news_reaction_cursor'],time()));
    if($ok===false){$mysqli->rollback();return;}
    royal_prune_deleted_points($eventId);
    $mysqli->commit();
}
function royal_sync_room_entries(){
    global $mysqli, $setting;
    if(royal_setting('room_effect','1')!=='1'){return;}
    $labels=royal_role_labels();
    $messages=array('king'=>royal_setting('msg_king','دخل %role% %user% إلى الغرفة'),'minister'=>royal_setting('msg_minister','دخل %role% %user% إلى الغرفة'),'prince'=>royal_setting('msg_prince','دخل %role% %user% إلى الغرفة'));
    $candidates=royal_all("SELECT u.user_id,u.user_name,u.user_roomid,u.user_move FROM boom_users u JOIN boom_rt_roles r ON r.user_id=u.user_id AND r.is_active=1 AND (r.ends_at=0 OR r.ends_at>?) WHERE u.user_delete=0 AND u.user_bot=0 AND u.user_status<>99 AND u.user_roomid>0 AND u.last_action>? AND r.role_key IN ('king','minister','prince') GROUP BY u.user_id,u.user_name,u.user_roomid,u.user_move",'ii',array(time(),getDelay()));
    foreach($candidates as $candidate){
        $uid=(int)$candidate['user_id'];$room=(int)$candidate['user_roomid'];$move=(int)$candidate['user_move'];
        $mysqli->begin_transaction();
        // Ensure concurrent state requests cannot announce one room transition twice.
        royal_exec("INSERT IGNORE INTO boom_rt_room_seen (user_id) VALUES (?)",'i',array($uid));
        $seen=royal_one("SELECT * FROM boom_rt_room_seen WHERE user_id=? FOR UPDATE",'i',array($uid));
        $roleRow=royal_active_role($uid);
        if(!$seen || !$roleRow){$mysqli->rollback();continue;}
        if((int)$seen['last_move']===0){
            royal_exec("UPDATE boom_rt_room_seen SET last_room_id=?,last_move=? WHERE user_id=?",'iii',array($room,$move,$uid));
            $mysqli->commit();
            continue;
        }
        if($move <= (int)$seen['last_move'] || $room === (int)$seen['last_room_id']){$mysqli->commit();continue;}
        $count=(int)$seen['move_count']+1;$mode=royal_setting('room_mode','each');$last=(int)$seen['last_announced_at'];$lastRoom=(int)$seen['last_announced_room'];$allow=false;
        if($mode==='each'){$allow=true;}
        elseif($mode==='interval'){$allow=(time()-$last)>=max(60,(int)royal_setting('room_interval','3600'));}
        elseif($mode==='every_n'){$n=max(1,(int)royal_setting('room_every_n','3'));$allow=($count%$n)===0;}
        elseif($mode==='once_room'){$allow=$lastRoom!==$room;}
        $text='';
        if($allow){
            $roleKey=$roleRow['role_key'];
            $text=str_replace(array('%user%','%role%'),array($candidate['user_name'],$labels[$roleKey] ?? 'صاحب منصب'),$messages[$roleKey] ?? '');
            $roomExists=royal_one("SELECT room_id FROM boom_rooms WHERE room_id=?",'i',array($room));
            if(!$roomExists){$text='';}
            if($text!==''){$last=time();$lastRoom=$room;}
        }
        $ok=royal_exec("UPDATE boom_rt_room_seen SET last_room_id=?,last_move=?,last_announced_room=?,last_announced_at=?,move_count=? WHERE user_id=?",'iiiiii',array($room,$move,$lastRoom,$last,$count,$uid));
        if($ok===false){$mysqli->rollback();continue;}
        $mysqli->commit();
        if($text!==''){
            botPostChat((int)$setting['system_id'],$room,htmlspecialchars($text,ENT_QUOTES,'UTF-8'),array('type'=>'public__message'));
            royal_audit('room_announcement',$uid,array('room_id'=>$room,'role'=>$roleRow['role_key'],'message'=>$text),0);
        }
    }
}
function royal_public_state($userId){
    $event=royal_one("SELECT event_id,event_type,theme_id,status,starts_at,ends_at,finished_at,result_state FROM boom_rt_events ORDER BY event_id DESC LIMIT 1");
    $treasury=royal_one("SELECT gold_balance,ruby_balance,level_balance,gold_reserved,ruby_reserved,level_reserved,gold_rate_hour,ruby_rate_hour,level_rate_hour,last_regen_at FROM boom_rt_treasury WHERE id=1");
    $role=royal_active_role($userId);
    $roles=royal_role_roster();
    $online=royal_one("SELECT COUNT(*) AS c FROM boom_users WHERE user_delete=0 AND user_bot=0 AND user_status!=99 AND last_action>?",'i',array(getDelay()));
    $top3=array();
    if($event){$top3=royal_all("SELECT p.member_id,SUM(p.points) AS points,u.user_name,u.user_tumb FROM boom_rt_point_log p JOIN boom_users u ON u.user_id=p.member_id AND u.user_delete=0 AND u.user_bot=0 WHERE p.event_id=? GROUP BY p.member_id HAVING SUM(p.points)>0 ORDER BY points DESC,p.member_id ASC LIMIT 3",'i',array((int)$event['event_id']));}
    $logs=array();
    if($top3){
        $ids=array_map(function($m){return (int)$m['member_id'];},$top3);
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $logs=royal_all("SELECT l.ledger_id,l.actor_role,l.target_id,l.resource,l.amount,l.operation,l.created_at,u.user_name AS target_name FROM boom_rt_ledger l LEFT JOIN boom_users u ON u.user_id=l.target_id WHERE l.status='success' AND l.target_id IN ($marks) ORDER BY l.ledger_id DESC LIMIT 12",str_repeat('i',count($ids)),$ids);
    }
    $roleNames=royal_role_labels();
    foreach($roles as &$r){$r['role_label']=$roleNames[$r['role_key']] ?? ''; $r['avatar']=myAvatar($r['user_tumb'] ?? 'default_avatar.png');} unset($r);
    foreach($top3 as &$m){$m['avatar']=myAvatar($m['user_tumb']);$m['points']=(int)$m['points'];}unset($m);
    foreach($logs as &$l){$l['time_label']=date('Y-m-d H:i',(int)$l['created_at']);$l['resource_label']=array('gold'=>'الذهب','ruby'=>'الجواهر','level'=>'المستوى')[$l['resource']] ?? $l['resource'];}unset($l);
    $theme=royal_setting('theme_id','white-kingdom');
    return array('theme_id'=>$theme,'event'=>$event,'treasury'=>$treasury,'role'=>$role,'roles'=>$roles,'online_count'=>(int)($online['c'] ?? 0),'top3'=>$top3,'logs'=>$logs);
}
function royal_leaderboard($eventId,$offset=0,$limit=10){
    $eventId=(int)$eventId;$offset=max(0,(int)$offset);$limit=max(1,min(25,(int)$limit));
    $rows=royal_all("SELECT p.member_id,SUM(p.points) AS points,u.user_name,u.user_tumb FROM boom_rt_point_log p JOIN boom_users u ON u.user_id=p.member_id AND u.user_delete=0 AND u.user_bot=0 WHERE p.event_id=? GROUP BY p.member_id HAVING SUM(p.points)>0 ORDER BY points DESC,p.member_id ASC LIMIT $limit OFFSET $offset",'i',array($eventId));
    $out=array();$rank=$offset+1;
    foreach($rows as $r){$out[]=array('rank'=>$rank++,'id'=>(int)$r['member_id'],'name'=>$r['user_name'],'points'=>(int)$r['points'],'avatar'=>myAvatar($r['user_tumb']));}
    return $out;
}
function royal_active_event(){
    return royal_one("SELECT * FROM boom_rt_events WHERE status IN ('scheduled','running','finishing') ORDER BY event_id DESC LIMIT 1");
}
function royal_role_assign($roleKey,$userName,$durationSeconds,$actorId,$eventId=0){
    global $mysqli;
    $labels=royal_role_labels(); if(!isset($labels[$roleKey])){return array(false,'المنصب غير معروف.');}
    $user=royal_one("SELECT user_id,user_name FROM boom_users WHERE user_name=? AND user_delete=0 AND user_bot=0 LIMIT 1",'s',array(trim($userName)));
    if(!$user){return array(false,'العضو غير موجود.');}
    $targetId=(int)$user['user_id'];
    $durationSeconds=max(0,min(31536000,(int)$durationSeconds));$start=time();$end=$durationSeconds>0?$start+$durationSeconds:0;
    $mysqli->begin_transaction();
    $liveUser=royal_one("SELECT user_id FROM boom_users WHERE user_id=? AND user_delete=0 AND user_bot=0 FOR UPDATE",'i',array($targetId));
    if(!$liveUser){$mysqli->rollback();return array(false,'لم يعد حساب العضو متاحًا.');}
    $current=royal_one("SELECT user_id FROM boom_rt_roles WHERE role_key=? AND is_active=1 FOR UPDATE",'s',array($roleKey));
    $other=royal_all("SELECT role_key FROM boom_rt_roles WHERE user_id=? AND is_active=1 AND role_key<>? FOR UPDATE",'is',array($targetId,$roleKey));
    // A member can hold only one royal office at a time.
    if(royal_exec("UPDATE boom_rt_roles SET is_active=0,ends_at=?,updated_at=? WHERE user_id=? AND is_active=1 AND role_key<>?",'iiis',array($start,$start,$targetId,$roleKey))===false){$mysqli->rollback();return array(false,'تعذر إنهاء المنصب السابق للعضو.');}
    $ok=royal_exec("INSERT INTO boom_rt_roles (role_key,user_id,starts_at,ends_at,assigned_by,event_id,is_active,updated_at) VALUES (?,?,?,?,?,?,1,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),starts_at=VALUES(starts_at),ends_at=VALUES(ends_at),assigned_by=VALUES(assigned_by),event_id=VALUES(event_id),is_active=1,updated_at=VALUES(updated_at)",'siiiiii',array($roleKey,$targetId,$start,$end,(int)$actorId,(int)$eventId,$start));
    if($ok===false){$mysqli->rollback();return array(false,'تعذر حفظ المنصب.');}
    if(royal_audit('role_assigned',$targetId,array('role'=>$roleKey,'previous_user'=>(int)($current['user_id'] ?? 0),'revoked_roles'=>array_column($other,'role_key'),'ends_at'=>$end),$actorId)===false){$mysqli->rollback();return array(false,'تعذر حفظ سجل التعيين.');}
    $mysqli->commit();
    if($current && (int)$current['user_id'] !== $targetId){boomNotify('custom',array('target'=>(int)$current['user_id'],'custom'=>'انتهى تعيينك في منصب '.$labels[$roleKey],'icon'=>'announce','source'=>'royal','sourceid'=>0));}
    foreach($other as $oldRole){boomNotify('custom',array('target'=>$targetId,'custom'=>'تم إنهاء منصبك السابق: '.$labels[$oldRole['role_key']],'icon'=>'announce','source'=>'royal','sourceid'=>0));}
    boomNotify('custom',array('target'=>$targetId,'custom'=>'تم تعيينك في منصب '.$labels[$roleKey],'icon'=>'announce','source'=>'royal','sourceid'=>0));
    return array(true,array('user'=>$user['user_name'],'role'=>$labels[$roleKey],'ends_at'=>$end));
}
function royal_end_role($roleKey,$actorId){
    global $mysqli;
    if(!isset(royal_role_labels()[$roleKey])){return false;}
    $mysqli->begin_transaction();
    $row=royal_one("SELECT user_id FROM boom_rt_roles WHERE role_key=? AND is_active=1 FOR UPDATE",'s',array($roleKey));
    if(!$row){$mysqli->rollback();return false;}
    $now=time();
    if(royal_exec("UPDATE boom_rt_roles SET is_active=0,ends_at=?,updated_at=? WHERE role_key=? AND is_active=1",'iis',array($now,$now,$roleKey))===false){$mysqli->rollback();return false;}
    if(royal_audit('role_ended',(int)$row['user_id'],array('role'=>$roleKey),$actorId)===false){$mysqli->rollback();return false;}
    $mysqli->commit();
    boomNotify('custom',array('target'=>(int)$row['user_id'],'custom'=>'انتهى منصبك الملكي.','icon'=>'announce','source'=>'royal','sourceid'=>0));
    return true;
}
?>
