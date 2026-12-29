<?php
$load_addons = 'royal_throne';
require('../../../system/config_addons.php');
require_once __DIR__ . '/royal_lib.php';
if(!boomAllow($addons['addons_access'])){header('Content-Type: application/json; charset=utf-8');echo json_encode(array('ok'=>false,'data'=>array(),'message'=>'الإضافة غير متاحة لحسابك.'),JSON_UNESCAPED_UNICODE);exit;}

$action = isset($_POST['action']) ? preg_replace('/[^a-z_]/','',$_POST['action']) : '';
$actorId = (int)$data['user_id'];

if($action === 'owner_set_enabled'){
    if(!royal_owner()){royal_reply(false,array(),'هذه العملية متاحة لمالك الشات أو المدير المخول بإدارة الإضافات.');}
    $enabled=isset($_POST['enabled']) && (string)$_POST['enabled']==='1'?'1':'0';
    global $mysqli;
    $wasEnabled=royal_setting('enabled','1')==='1';
    if($wasEnabled && $enabled==='0' && !royal_regenerate()){royal_reply(false,array(),'تعذر تحديث الخزينة قبل تعطيل الإضافة.');}
    $mysqli->begin_transaction();
    $treasuryLock=royal_one("SELECT id FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    if(!$treasuryLock){$mysqli->rollback();royal_reply(false,array(),'الخزينة غير مهيأة.');}
    if($wasEnabled !== ($enabled==='1') && royal_exec("UPDATE boom_rt_treasury SET last_regen_at=?,updated_at=? WHERE id=1",'ii',array(time(),time()))===false){$mysqli->rollback();royal_reply(false,array(),'تعذر تحديث توقيت التجدد.');}
    if(!$wasEnabled && $enabled==='1'){
        // Do not retroactively count actions performed while the addon was disabled,
        // and reset room-move baselines so no delayed entry announcement is replayed.
        if(!royal_reset_sync_cursors() || royal_exec("DELETE FROM boom_rt_room_seen")===false){$mysqli->rollback();royal_reply(false,array(),'تعذر إعادة تهيئة مؤشرات المزامنة عند إعادة التفعيل.');}
    }
    if(royal_save_setting('enabled',$enabled,$actorId)===false || royal_audit($enabled==='1'?'addon_enabled':'addon_disabled',0,array('enabled'=>$enabled),$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ حالة الإضافة.');}
    $mysqli->commit();
    if($enabled==='1'){royal_tick();}
    royal_reply(true,array('enabled'=>$enabled),'تم '.($enabled==='1'?'تفعيل':'تعطيل').' إضافة العرش الملكي.');
}
if(royal_setting('enabled','1')!=='1'){
    royal_reply(false,array(),'إضافة العرش الملكي معطلة حاليًا من لوحة الإدارة.');
}
if($action === 'state'){
    royal_tick();
    $state = royal_public_state($actorId);
    $eventId = !empty($state['event']['event_id']) ? (int)$state['event']['event_id'] : 0;
    $state['leaderboard'] = $eventId ? royal_leaderboard($eventId,0,10) : array();
    $state['active_role'] = $state['role'] ? array('role_key'=>$state['role']['role_key'],'role_label'=>royal_role_labels()[$state['role']['role_key']] ?? '') : null;
    royal_reply(true,$state);
}
if($action === 'leaderboard'){
    $state = royal_public_state($actorId);
    $eventId = !empty($state['event']['event_id']) ? (int)$state['event']['event_id'] : 0;
    royal_reply(true,array('items'=>$eventId ? royal_leaderboard($eventId,(int)($_POST['offset'] ?? 0),10) : array()));
}
if($action === 'send_asset'){
    royal_tick();
    $result = royal_safe_send_resource($actorId,(string)($_POST['username'] ?? ''),(string)($_POST['resource'] ?? ''),(int)($_POST['amount'] ?? 0),(string)($_POST['request_key'] ?? ''));
    if(!$result[0]){ royal_reply(false,array(),$result[1]); }
    royal_reply(true,$result[1],'تم تنفيذ التحويل وتسجيله.');
}
if($action === 'owner_start_event'){
    if(!royal_owner()){royal_reply(false,array(),'هذه العملية متاحة لمالك الشات أو المدير المخول بإدارة الإضافات.');}
    $start = isset($_POST['starts_at']) ? (int)$_POST['starts_at'] : time();
    $duration = max(300,(int)($_POST['duration_minutes'] ?? 60)*60);
    $result=royal_start_event((string)($_POST['theme_id'] ?? ''),$duration,$start,$actorId);
    if(!$result[0]){royal_reply(false,array(),$result[1]);}
    royal_reply(true,$result[1],'تم إنشاء المسابقة وحجز مكافآتها.');
}
if($action === 'owner_set_theme'){
    if(!royal_owner()){royal_reply(false,array(),'هذه العملية متاحة لمالك الشات أو المدير المخول بإدارة الإضافات.');}
    $themeId=(string)($_POST['theme_id'] ?? '');
    $themes=json_decode(file_get_contents(__DIR__.'/../files/themes.json'),true) ?: array();
    $themeName='';
    foreach($themes as $theme){if($theme['id']===$themeId){$themeName=$theme['name'];break;}}
    if($themeName===''){royal_reply(false,array(),'المملكة المختارة غير معروفة.');}
    global $mysqli;
    $mysqli->begin_transaction();
    if(royal_save_setting('theme_id',$themeId,$actorId)===false || royal_audit('theme_changed',0,array('theme_id'=>$themeId),$actorId)===false){
        $mysqli->rollback();
        royal_reply(false,array(),'تعذر حفظ الثيم وسجل التغيير.');
    }
    $mysqli->commit();
    royal_notify_all('تم تغيير مظهر العرش إلى '.$themeName.'.',0);
    royal_reply(true,array('theme_id'=>$themeId),'تم تطبيق الثيم على العرش وإبلاغ الأعضاء.');
}
if($action === 'owner_end_event'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    $event=royal_active_event();
    if(!$event || !royal_finish_event((int)$event['event_id'],$actorId)){royal_reply(false,array(),'لا توجد مسابقة قابلة للإنهاء.');}
    royal_reply(true,array(),'تم إغلاق المسابقة ومعالجة النتائج.');
}
if($action === 'owner_assign_role'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    $res=royal_role_assign((string)($_POST['role'] ?? ''),(string)($_POST['username'] ?? ''),(int)($_POST['duration_days'] ?? 0)*86400,$actorId,0);
    if(!$res[0]){royal_reply(false,array(),$res[1]);}
    royal_reply(true,$res[1],'تم تحديث المنصب وإرسال الإشعارات.');
}
if($action === 'owner_end_role'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    $roleKey=(string)($_POST['role'] ?? '');
    if(!royal_end_role($roleKey,$actorId)){royal_reply(false,array(),'المنصب غير نشط.');}
    royal_reply(true,array(),'تم إنهاء المنصب.');
}
if($action === 'owner_treasury_adjust'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    global $mysqli;
    if(!royal_regenerate()){royal_reply(false,array(),'تعذر احتساب تجدد الخزينة.');}
    $resource=(string)($_POST['resource'] ?? '');$direction=(string)($_POST['direction'] ?? 'credit');$amount=(int)($_POST['amount'] ?? 0);
    $bf=royal_resource_field($resource);$rf=royal_reserved_field($resource);
    $key=preg_replace('/[^A-Za-z0-9_-]/','',(string)($_POST['request_key'] ?? ''));
    if(!$bf || !in_array($direction,array('credit','debit'),true) || $amount<1 || $amount>100000000 || strlen($key)<16 || strlen($key)>80){royal_reply(false,array(),'بيانات تعديل الخزينة أو مفتاح منع التكرار غير صالحة.');}
    $mysqli->begin_transaction();$t=royal_one("SELECT `$bf` AS balance,`$rf` AS reserved FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    if(!$t){$mysqli->rollback();royal_reply(false,array(),'الخزينة غير مهيأة.');}
    $existingAdjust=royal_one("SELECT actor_id,resource,amount,operation,balance_after,status FROM boom_rt_ledger WHERE request_key=? FOR UPDATE",'s',array($key));
    if($existingAdjust){
        $expectedOperation=$direction==='credit'?'owner_deposit':'owner_correction';
        if((int)$existingAdjust['actor_id']===$actorId && $existingAdjust['resource']===$resource && (int)$existingAdjust['amount']===$amount && $existingAdjust['operation']===$expectedOperation && $existingAdjust['status']==='success'){
            $mysqli->commit();
            royal_reply(true,array('balance'=>(int)$existingAdjust['balance_after'],'already_processed'=>true),'تم تنفيذ هذا التعديل سابقًا؛ لم يتكرر الخصم أو الإيداع.');
        }
        $mysqli->rollback();royal_reply(false,array(),'مفتاح الطلب مستخدم لعملية تعديل مختلفة؛ لم يتغير رصيد الخزينة.');
    }
    if($direction==='debit' && (int)$t['balance']-(int)$t['reserved']<$amount){$mysqli->rollback();royal_reply(false,array(),'لا يمكن خفض الرصيد المحجوز أو صرف أكثر من المتاح.');}
    $before=(int)$t['balance'];$after=$direction==='credit'?$before+$amount:$before-$amount;
    $op=$direction==='credit'?'owner_deposit':'owner_correction';
    if(royal_exec("UPDATE boom_rt_treasury SET `$bf`=?,updated_at=? WHERE id=1",'ii',array($after,time()))===false){$mysqli->rollback();royal_reply(false,array(),'فشل تحديث الخزينة.');}
    $st=$mysqli->prepare("INSERT INTO boom_rt_ledger (request_key,actor_id,actor_role,target_id,resource,amount,balance_before,balance_after,operation,status,created_at) VALUES (?,?, 'owner',0,?,?,?,?,?,'success',?)");
    if(!$st){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ سجل التعديل.');}
    $now=time();$st->bind_param('sisiiisi',$key,$actorId,$resource,$amount,$before,$after,$op,$now);
    if(!$st->execute()){$st->close();$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ السجل المالي.');}
    $st->close();
    if(royal_audit($op,0,array('resource'=>$resource,'amount'=>$amount,'before'=>$before,'after'=>$after),$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ سجل التعديل الإداري.');}
    $mysqli->commit();
    royal_reply(true,array('balance'=>$after),'تم تعديل رصيد الخزينة.');
}
if($action === 'owner_save_rates'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    if(!royal_regenerate()){royal_reply(false,array(),'تعذر احتساب تجدد الخزينة.');}
    $keys=array('gold','ruby','level');$values=array();
    foreach($keys as $key){$values[$key]=max(0,min(100000000,(float)($_POST[$key.'_rate'] ?? 0)));}
    $mysqli->begin_transaction();
    if(royal_exec("UPDATE boom_rt_treasury SET gold_rate_hour=?,ruby_rate_hour=?,level_rate_hour=?,updated_at=? WHERE id=1",'dddi',array($values['gold'],$values['ruby'],$values['level'],time()))===false || royal_audit('rates_changed',0,$values,$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ معدلات التجدد أو سجل التعديل.');}
    $mysqli->commit();
    royal_reply(true,$values,'تم حفظ معدلات التجدد.');
}
if($action === 'owner_save_rewards'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    global $mysqli;
    $mysqli->begin_transaction();
    $lockTreasury=royal_one("SELECT id FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    $activeRewardEvent=royal_one("SELECT event_id FROM boom_rt_events WHERE status IN ('scheduled','running','finishing') LIMIT 1 FOR UPDATE");
    if(!$lockTreasury || $activeRewardEvent){$mysqli->rollback();royal_reply(false,array(),'لا يمكن تغيير المكافآت أثناء وجود مسابقة مجدولة أو جارية.');}
    for($rank=4;$rank<=15;$rank++){
        $enabled=isset($_POST['enabled_'.$rank])?1:0;
        $resource=(string)($_POST['resource_'.$rank] ?? 'gold');if(!in_array($resource,array('gold','ruby','level'),true)){$resource='gold';}
        $amount=max(0,min(100000000,(int)($_POST['amount_'.$rank] ?? 0)));
        if($enabled && $amount > 0 && !royal_resource_enabled($resource)){
            $mysqli->rollback();
            $feature = ($resource === 'level') ? 'نظام المستويات' : 'نظام المحفظة (الذهب والياقوت)';
            royal_reply(false,array(),'لا يمكن تفعيل مكافأة المركز '.$rank.' لأن '.$feature.' معطّل في إعدادات CodyChat.');
        }
        if(royal_exec("UPDATE boom_rt_reward_config SET resource=?,amount=?,enabled=?,updated_at=? WHERE rank_no=?",'siiii',array($resource,$amount,$enabled,time(),$rank))===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ إعداد مكافأة المركز '.$rank.'.');}
    }
    if(royal_audit('rewards_changed',0,array(),$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ سجل تعديل المكافآت.');}
    $mysqli->commit();
    royal_reply(true,array(),'تم حفظ مكافآت المراكز 4 إلى 15.');
}
if($action === 'owner_save_sources'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    global $mysqli;
    $mysqli->begin_transaction();
    // Match event creation's lock order (treasury, then event) and freeze the
    // source policy for the full scheduled/running period. This prevents cursors
    // from silently skipping activity when a source is toggled mid-competition.
    $sourceTreasuryLock=royal_one("SELECT id FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    $activeSourceEvent=royal_one("SELECT event_id FROM boom_rt_events WHERE status IN ('scheduled','running','finishing') ORDER BY event_id DESC LIMIT 1 FOR UPDATE");
    if(!$sourceTreasuryLock || $activeSourceEvent){
        $mysqli->rollback();
        royal_reply(false,array(),'لا يمكن تغيير مصادر النقاط أثناء وجود مسابقة مجدولة أو جارية. أنهِ المسابقة أولًا ثم احفظ الإعدادات.');
    }
    foreach(array('message','profile_like','news_comment','news_reaction') as $src){
        if(royal_save_setting('source_'.$src,(isset($_POST['source_'.$src]) && (string)$_POST['source_'.$src]==='1')?'1':'0',$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ أحد مصادر النقاط.');}
    }
    if(royal_save_setting('source_transfer_gold','0',$actorId)===false || royal_save_setting('source_transfer_ruby','0',$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ حالة مصادر التحويل.');}
    if(royal_audit('point_sources_changed',0,array('message'=>(isset($_POST['source_message']) && (string)$_POST['source_message']==='1'),'profile_like'=>(isset($_POST['source_profile_like']) && (string)$_POST['source_profile_like']==='1'),'news_comment'=>(isset($_POST['source_news_comment']) && (string)$_POST['source_news_comment']==='1'),'news_reaction'=>(isset($_POST['source_news_reaction']) && (string)$_POST['source_news_reaction']==='1')),$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ السجل الإداري.');}
    $mysqli->commit();
    royal_reply(true,array(),'تم حفظ مصادر النقاط القابلة للالتقاط.');
}
if($action === 'owner_retry_payouts'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    global $mysqli;
    $eventId=(int)($_POST['event_id'] ?? 0);
    if($eventId<1){royal_reply(false,array(),'معرف المسابقة غير صالح.');}
    $mysqli->begin_transaction();
    // Serialize retries on the treasury row, then lock the failed payouts inside
    // this transaction so two administrators cannot reserve the same rows twice.
    $t=royal_one("SELECT * FROM boom_rt_treasury WHERE id=1 FOR UPDATE");
    if(!$t){$mysqli->rollback();royal_reply(false,array(),'الخزينة غير مهيأة.');}
    $rows=royal_all("SELECT * FROM boom_rt_payouts WHERE event_id=? AND status='failed' ORDER BY payout_id FOR UPDATE",'i',array($eventId));
    if(!$rows){$mysqli->rollback();royal_reply(true,array(),'لا توجد مكافآت فاشلة لإعادة محاولتها.');}
    $totals=array('gold'=>0,'ruby'=>0,'level'=>0);
    foreach($rows as $p){
        if(!isset($totals[$p['resource']])){$mysqli->rollback();royal_reply(false,array(),'يوجد مورد غير معروف في سجل المكافآت.');}
        $totals[$p['resource']]+=(int)$p['amount'];
    }
    foreach($totals as $res=>$qty){
        $bf=royal_resource_field($res);$rf=royal_reserved_field($res);
        if($qty && (int)$t[$bf]-(int)$t[$rf]<$qty){$mysqli->rollback();royal_reply(false,array(),'لا يكفي الرصيد المتاح لإعادة حجز المكافآت الفاشلة.');}
    }
    foreach($totals as $res=>$qty){
        if($qty){$rf=royal_reserved_field($res);if(royal_exec("UPDATE boom_rt_treasury SET `$rf`=`$rf`+?,updated_at=? WHERE id=1",'ii',array($qty,time()))===false){$mysqli->rollback();royal_reply(false,array(),'تعذر إعادة حجز موارد المكافآت.');}}
    }
    foreach($rows as $p){
        if(royal_exec("UPDATE boom_rt_payouts SET status='held',error_text='' WHERE payout_id=? AND status='failed'",'i',array((int)$p['payout_id']))===false){$mysqli->rollback();royal_reply(false,array(),'تعذر إعادة فتح إحدى المكافآت.');}
    }
    if(royal_audit('payout_retry',$eventId,array('rows'=>count($rows)),$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ سجل إعادة المحاولة.');}
    $mysqli->commit();
    royal_process_payouts($eventId);
    royal_reply(true,array(),'تمت إعادة المحاولة؛ افحص حالة كل مكافأة في السجل.');
}
if($action === 'owner_save_room'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    $mode=(string)($_POST['room_mode'] ?? 'each');if(!in_array($mode,array('each','interval','every_n','once_room'),true)){$mode='each';}
    global $mysqli;
    $mysqli->begin_transaction();
    $roomSettings=array(
        'room_mode'=>$mode,
        'room_interval'=>(string)max(60,min(86400,(int)($_POST['room_interval'] ?? 3600))),
        'room_every_n'=>(string)max(1,min(100,(int)($_POST['room_every_n'] ?? 3))),
        'room_effect'=>(isset($_POST['room_effect']) && (string)$_POST['room_effect']==='1')?'1':'0'
    );
    foreach(array('king','minister','prince') as $r){
        $msg=trim((string)($_POST['msg_'.$r] ?? ''));$roomSettings['msg_'.$r]=mb_substr($msg,0,180,'UTF-8');
    }
    foreach($roomSettings as $key=>$value){if(royal_save_setting($key,$value,$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ إعداد الغرف: '.$key);}}
    if(royal_audit('room_settings_changed',0,array('mode'=>$mode),$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حفظ السجل الإداري.');}
    $mysqli->commit();
    royal_reply(true,array(),'تم حفظ إعدادات دخول الغرف.');
}
if($action === 'owner_upload_asset'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    if(empty($_FILES['asset_file']) || $_FILES['asset_file']['error']!==UPLOAD_ERR_OK){royal_reply(false,array(),'لم يتم استلام ملف صالح.');}
    $key=preg_replace('/[^a-z0-9_]/','',strtolower((string)($_POST['asset_key'] ?? '')));
    $allowed=array('king_icon','queen_icon','minister_icon','prince_icon','frame_king','frame_queen','frame_minister','frame_prince');
    if(!in_array($key,$allowed,true)){royal_reply(false,array(),'معرّف الأصل غير مسموح.');}
    $tmp=$_FILES['asset_file']['tmp_name'];$size=(int)$_FILES['asset_file']['size'];
    if($size<1 || $size>2*1024*1024){royal_reply(false,array(),'الحد الأقصى لحجم الصورة 2 ميغابايت.');}
    $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($tmp);
    $types=array('image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif');
    if(!isset($types[$mime])){royal_reply(false,array(),'امتداد الصورة غير مدعوم.');}
    $info=@getimagesize($tmp);if(!$info || $info[0]>1600 || $info[1]>1600){royal_reply(false,array(),'أبعاد الصورة غير مقبولة.');}
    $file=$key.'_'.bin2hex(random_bytes(8)).'.'.$types[$mime];
    $dest=__DIR__.'/../files/uploads/'.$file;
    if(!move_uploaded_file($tmp,$dest)){royal_reply(false,array(),'تعذر حفظ الصورة داخل مجلد الإضافة.');}
    $old=royal_one("SELECT file_name FROM boom_rt_assets WHERE asset_key=?",'s',array($key));
    global $mysqli;
    $mysqli->begin_transaction();
    if(royal_exec("INSERT INTO boom_rt_assets (asset_key,file_name,mime_type,file_size,uploaded_by,created_at) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE file_name=VALUES(file_name),mime_type=VALUES(mime_type),file_size=VALUES(file_size),uploaded_by=VALUES(uploaded_by),created_at=VALUES(created_at)",'sssiii',array($key,$file,$mime,$size,$actorId,time()))===false || royal_audit('asset_uploaded',0,array('key'=>$key,'file'=>$file),$actorId)===false){
        $mysqli->rollback();@unlink($dest);royal_reply(false,array(),'تعذر حفظ الأصل أو سجل العملية.');
    }
    $mysqli->commit();
    if($old && !empty($old['file_name']) && $old['file_name']!==$file && is_file(__DIR__.'/../files/uploads/'.$old['file_name'])){@unlink(__DIR__.'/../files/uploads/'.$old['file_name']);}
    royal_reply(true,array('file'=>$file),'تم رفع الأصل بنجاح.');
}
if($action === 'owner_delete_asset'){
    if(!royal_owner()){royal_reply(false,array(),'غير مصرح.');}
    $key=preg_replace('/[^a-z0-9_]/','',strtolower((string)($_POST['asset_key'] ?? '')));
    $allowed=array('king_icon','queen_icon','minister_icon','prince_icon','frame_king','frame_queen','frame_minister','frame_prince');
    if(!in_array($key,$allowed,true)){royal_reply(false,array(),'معرّف الأصل غير مسموح.');}
    $asset=royal_one("SELECT file_name FROM boom_rt_assets WHERE asset_key=?",'s',array($key));
    if(!$asset){royal_reply(false,array(),'لا يوجد أصل مخصص لهذا الموضع.');}
    $name=basename((string)$asset['file_name']);
    global $mysqli;
    $mysqli->begin_transaction();
    if(royal_exec("DELETE FROM boom_rt_assets WHERE asset_key=?",'s',array($key))===false || royal_audit('asset_deleted',0,array('key'=>$key,'file'=>$name),$actorId)===false){$mysqli->rollback();royal_reply(false,array(),'تعذر حذف الأصل أو حفظ سجل العملية.');}
    $mysqli->commit();
    $path=__DIR__.'/../files/uploads/'.$name;
    if(is_file($path)){@unlink($path);}
    royal_reply(true,array(),'تم حذف الأصل المخصص.');
}
royal_reply(false,array(),'الإجراء المطلوب غير معروف.');
?>
