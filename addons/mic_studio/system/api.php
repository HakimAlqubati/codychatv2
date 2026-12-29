<?php
$load_addons = 'mic_studio';
require(__DIR__ . '/../../../system/config_addons.php');
require(__DIR__ . '/functions.php');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function micx_out($ok,$data=array(),$message=''){ echo micx_json(micx_reply($ok,$data,$message)); exit; }
function micx_post_json($key){ $v=$_POST[$key] ?? ''; if(is_array($v)) return $v; $j=json_decode((string)$v,true); return is_array($j)?$j:array(); }
function micx_identity($id){ return 'u'.(int)$id; }
function micx_room_name_from_session($session){ return micx_room_voice_name($session); }
function micx_upload_error($code){
    $m=array(UPLOAD_ERR_INI_SIZE=>'حجم الملف أكبر من إعدادات PHP.',UPLOAD_ERR_FORM_SIZE=>'الملف أكبر من الحد المسموح.',UPLOAD_ERR_PARTIAL=>'لم يكتمل رفع الملف.',UPLOAD_ERR_NO_FILE=>'اختر ملفاً أولاً.',UPLOAD_ERR_NO_TMP_DIR=>'مجلد الرفع المؤقت غير متاح.',UPLOAD_ERR_CANT_WRITE=>'تعذر حفظ الملف.',UPLOAD_ERR_EXTENSION=>'أوقف امتداد PHP عملية الرفع.');
    return $m[$code] ?? 'فشل رفع الملف.';
}

function micx_api_write_or_rollback($sql,$types,$values,$message){
    global $mysqli;
    $stmt=$mysqli->prepare($sql);
    if(!$stmt){$mysqli->rollback();micx_out(false,array(),$message);}
    $bind=array();$bind[]=&$types;
    foreach($values as $key=>$value){$values[$key]=$value;$bind[]=&$values[$key];}
    if(!call_user_func_array(array($stmt,'bind_param'),$bind)){$stmt->close();$mysqli->rollback();micx_out(false,array(),$message);}
    $ok=$stmt->execute();$stmt->close();
    if(!$ok){$mysqli->rollback();micx_out(false,array(),$message);}
}

$op = isset($_POST['op']) ? trim((string)$_POST['op']) : '';
$roomId=(int)$data['user_roomid'];
$userId=(int)$data['user_id'];
if(function_exists('session_write_close')) session_write_close();

if($op==='state'){
    micx_out(true,micx_state($roomId)['data'] ?? array());
}

if($op==='join_listener' || $op==='join_speaker'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room();
    if(!$allowed) micx_out(false,array(),'المايكات غير مفعلة في هذا الروم.');
    if(empty($global['service_enabled']) || !micx_service()['ready']) micx_out(false,array(),'خدمة الصوت المستقلة غير مهيأة بعد.');
    if(!micx_can('can_view_window')) micx_out(false,array(),'لا تملك صلاحية إظهار نافذة المايكات.');
    if($op==='join_speaker' && empty($global['speaker_join_enabled'])) micx_out(false,array(),'الصعود إلى المقاعد متوقف من إدارة المايكات.');
    if($op==='join_listener' && (empty($global['listener_join_enabled']) || !micx_can('can_join_listeners'))) micx_out(false,array(),'دخول المستمعين غير متاح لرتبتك حالياً.');
    if(micx_is_restricted($roomId,$userId)) micx_out(false,array(),'حسابك مقيّد من دخول المايكات في هذا الروم.');
    if(!$mysqli->begin_transaction()) micx_out(false,array(),'تعذر بدء عملية الانضمام.');
    $roomLock=$mysqli->prepare("SELECT room_id FROM boom_micstudio_sessions WHERE room_id=? AND session_uuid=? AND active=1 FOR UPDATE");
    if(!$roomLock) micx_out(false,array(),'تعذر تأمين جلسة الروم.');
    $roomLock->bind_param('is',$roomId,$session);$roomLock->execute();$roomLocked=$roomLock->get_result()->num_rows>0;$roomLock->close();
    if(!$roomLocked){$mysqli->rollback();micx_out(false,array(),'انتهت جلسة المايكات؛ أعد المحاولة.');}
    $activeMicControl=micx_mic_pause($roomId,$userId,$session);
    if($op==='join_speaker' && $activeMicControl) micx_out(false,array(),'لا يمكنك الصعود للمايك أثناء الكتم أو الإيقاف الإداري.');
    $existing=micx_member($roomId,$session,$userId);
    if($op==='join_speaker'){
        $seat=(int)($_POST['seat'] ?? 0);
        if(!micx_can('can_speak')) micx_out(false,array(),'ليست لديك صلاحية الصعود للمايك.');
        if($seat<1 || $seat>$rc['seat_limit']) micx_out(false,array(),'رقم المقعد غير صالح.');
        // Ensure the seat exists; the unique DB index also prevents double booking races.
        $seatInsert=$mysqli->prepare("INSERT IGNORE INTO boom_micstudio_seats (room_id,seat_no,enabled,label,sort_order) VALUES (?,?,1,'',?)");
        if(!$seatInsert){$mysqli->rollback();micx_out(false,array(),'تعذر تجهيز المقعد.');}$seatInsert->bind_param('iii',$roomId,$seat,$seat);$seatInserted=$seatInsert->execute();$seatInsert->close();if(!$seatInserted){$mysqli->rollback();micx_out(false,array(),'تعذر تجهيز المقعد.');}
        $seatCheck=$mysqli->prepare("SELECT enabled,locked,reserved_user_id FROM boom_micstudio_seats WHERE room_id=? AND seat_no=? FOR UPDATE");
        if(!$seatCheck) micx_out(false,array(),'تعذر فحص المقعد.');
        $seatCheck->bind_param('ii',$roomId,$seat);$seatCheck->execute();$sres=$seatCheck->get_result();$seatRow=$sres?$sres->fetch_assoc():null;$seatCheck->close();
        if(!$seatRow || !(int)$seatRow['enabled']) micx_out(false,array(),'هذا المقعد معطل.');
        $alreadyOnSeat=($existing && $existing['member_role']==='speaker' && (int)$existing['seat_no']===$seat);
        if(!empty($seatRow['locked']) && !$alreadyOnSeat) micx_out(false,array(),'هذا المقعد مقفل من الإدارة ولا يمكن دخوله.');
        if(!empty($seatRow['reserved_user_id']) && (int)$seatRow['reserved_user_id']!==$userId && !$alreadyOnSeat) micx_out(false,array(),'هذا المقعد محجوز لعضو آخر.');
        $count=$mysqli->prepare("SELECT COUNT(*) AS n FROM boom_micstudio_members WHERE session_uuid=? AND member_role='speaker'");
        if(!$count){$mysqli->rollback();micx_out(false,array(),'تعذر التحقق من عدد المتحدثين.');}$count->bind_param('s',$session);$count->execute();$cr=$count->get_result()->fetch_assoc();$count->close();
        if(!$existing && (int)$cr['n'] >= $rc['seat_limit']) micx_out(false,array(),'اكتمل عدد المتحدثين المسموح به.');
        $occupied=$mysqli->prepare("SELECT user_id FROM boom_micstudio_members WHERE session_uuid=? AND seat_no=? AND user_id<>? LIMIT 1");
        if(!$occupied){$mysqli->rollback();micx_out(false,array(),'تعذر التحقق من حجز المقعد.');}$occupied->bind_param('sii',$session,$seat,$userId);$occupied->execute();$or=$occupied->get_result();$isTaken=$or && $or->num_rows>0;$occupied->close();
        if($isTaken) micx_out(false,array(),'المقعد محجوز حالياً بواسطة عضو آخر.');
        if($existing && $existing['member_role']==='listener' && !micx_livekit_request(micx_room_voice_name($session),micx_identity($userId),'RemoveParticipant')){$mysqli->rollback();micx_out(false,array(),'تعذر تجديد صلاحيات اتصالك الصوتي؛ لم يتغير دورك.');}
        if(!micx_music_revoke_if_needed($roomId,$session,$userId,array('member_role'=>'speaker'))){$mysqli->rollback();micx_out(false,array(),'تعذر تطبيق جمهور الموسيقى الجديد من خادم LiveKit؛ لم تتغير عضويتك.');}
        $now=time();
        $delegated=($existing && $existing['member_role']==='speaker') ? ($existing['delegated_permissions_json'] ?? null) : null;
        $save=$mysqli->prepare("INSERT INTO boom_micstudio_members (session_uuid,room_id,user_id,member_role,seat_no,muted,delegated_permissions_json,joined_at,updated_at) VALUES (?,?,?,'speaker',?,0,?,?,?) ON DUPLICATE KEY UPDATE member_role='speaker',seat_no=VALUES(seat_no),muted=0,delegated_permissions_json=VALUES(delegated_permissions_json),updated_at=VALUES(updated_at)");
        if(!$save) micx_out(false,array(),'تعذر تحديث حالة العضو.');
        $save->bind_param('siiisii',$session,$roomId,$userId,$seat,$delegated,$now,$now);
        if(!$save->execute()){ $save->close(); micx_out(false,array(),'تعذر حجز المقعد؛ قد يكون حُجز للتو.'); }
        $save->close();
    } else {
        $count=$mysqli->prepare("SELECT COUNT(*) AS n FROM boom_micstudio_members WHERE session_uuid=? AND member_role='listener'");
        if(!$count){$mysqli->rollback();micx_out(false,array(),'تعذر التحقق من عدد المستمعين.');}$count->bind_param('s',$session);$count->execute();$cr=$count->get_result()->fetch_assoc();$count->close();
        if((!$existing || $existing['member_role']!=='listener') && (int)$cr['n'] >= $rc['listener_limit']) micx_out(false,array(),'اكتمل الحد الأعلى للمستمعين.');
        if($existing && $existing['member_role']==='speaker'){
            if(!micx_livekit_request(micx_room_voice_name($session),micx_identity($userId),'RemoveParticipant')){$mysqli->rollback();micx_out(false,array(),'تعذر تأكيد فصل صوت المتحدث من خادم LiveKit؛ لم تتغير عضويتك.');}
        }
        $nextRole=array('member_role'=>'listener');
        if(!micx_music_revoke_if_needed($roomId,$session,$userId,$nextRole)){$mysqli->rollback();micx_out(false,array(),'تعذر تطبيق جمهور الموسيقى الجديد من خادم LiveKit؛ لم تتغير عضويتك.');}
        $now=time();
        $save=$mysqli->prepare("INSERT INTO boom_micstudio_members (session_uuid,room_id,user_id,member_role,seat_no,muted,delegated_permissions_json,joined_at,updated_at) VALUES (?,?,?,'listener',NULL,0,NULL,?,?) ON DUPLICATE KEY UPDATE member_role='listener',seat_no=NULL,muted=0,delegated_permissions_json=NULL,updated_at=VALUES(updated_at)");
        if(!$save) micx_out(false,array(),'تعذر تحديث حالة المستمع.');$save->bind_param('siiii',$session,$roomId,$userId,$now,$now);
        if(!$save->execute()){ $save->close(); micx_out(false,array(),'تعذر الانضمام إلى المستمعين.'); }$save->close();
    }
    $member=micx_member($roomId,$session,$userId);
    $ticket=micx_ticket_for_member($roomId,$session,$member,$data);
    if(!$ticket){$mysqli->rollback();micx_out(false,array(),'تعذر إصدار تذكرة اتصال الصوت. تحقق من إعدادات LiveKit؛ لم تُعتمد العضوية.');}
    if(!$mysqli->commit()){$mysqli->rollback();micx_out(false,array(),'تعذر اعتماد الانضمام إلى جلسة المايكات.');}
    micx_audit($roomId,$userId,0,$op,array('seat'=>$member['seat_no']));
    micx_out(true,array('ticket'=>$ticket,'state'=>micx_state($roomId)['data']));
}

if($op==='leave'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room();
    if($allowed){
        if(!micx_livekit_request(micx_room_voice_name($session),micx_identity($userId),'RemoveParticipant'))micx_out(false,array(),'تعذر تأكيد فصل اتصال الصوت؛ لم يتم إنهاء عضويتك بعد.');
        if(!micx_music_revoke_if_needed($roomId,$session,$userId,null))micx_out(false,array(),'تعذر تأكيد فصل قناة الموسيقى؛ لم يتم إنهاء عضويتك بعد.');
        $del=$mysqli->prepare("DELETE FROM boom_micstudio_members WHERE session_uuid=? AND user_id=?");if(!$del)micx_out(false,array(),'تعذر إنهاء عضوية المايكات.');$del->bind_param('si',$session,$userId);$done=$del->execute();$del->close();if(!$done)micx_out(false,array(),'تعذر إنهاء عضوية المايكات.');
        micx_audit($roomId,$userId,0,'leave'); }
    micx_out(true,array('left'=>true));
}

if($op==='mute_self'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room(); if(!$allowed) micx_out(false,array(),'الجلسة غير نشطة.');
    $member=micx_member($roomId,$session,$userId); if(!$member || $member['member_role']!=='speaker') micx_out(false,array(),'أنت لست متحدثاً.');
    $mute=(int)($_POST['muted'] ?? 0) ? 1 : 0;
    if(!$mute && micx_mic_pause($roomId,$userId,$session)) micx_out(false,array(),'لا يمكن استعادة المايك قبل انتهاء الإيقاف الإداري.');
    if(!micx_livekit_request(micx_room_voice_name($session),micx_identity($userId),'RemoveParticipant')) micx_out(false,array(),'تعذر تجديد صلاحيات اتصال الصوت من LiveKit؛ لم تتغير حالتك.');
    $up=$mysqli->prepare("UPDATE boom_micstudio_members SET muted=?,updated_at=? WHERE session_uuid=? AND user_id=?");if(!$up)micx_out(false,array(),'تعذر تحديث حالة المايك.');$now=time();$up->bind_param('iisi',$mute,$now,$session,$userId);$updated=$up->execute();$up->close();if(!$updated)micx_out(false,array(),'تعذر تحديث حالة المايك.');
    $member=micx_member($roomId,$session,$userId);$ticket=micx_ticket_for_member($roomId,$session,$member,$data);if(!$ticket)micx_out(false,array(),'تعذر تجديد اتصال الصوت بعد تغيير الكتم.');
    $musicCheck=$mysqli->prepare("SELECT audience,status FROM boom_micstudio_music WHERE room_id=? AND session_uuid=? ORDER BY id DESC LIMIT 1");
    if($musicCheck){$musicCheck->bind_param('is',$roomId,$session);$musicCheck->execute();$musicRow=$musicCheck->get_result()->fetch_assoc();$musicCheck->close();if($musicRow && $musicRow['status']==='playing' && !micx_music_allowed($musicRow['audience'],$member)) micx_livekit_request(micx_room_music_name($session),'music-user-'.(int)$userId,'RemoveParticipant');}
    micx_audit($roomId,$userId,$userId,$mute?'self_mute':'self_unmute');
    micx_out(true,array('muted'=>(bool)$mute,'ticket'=>$ticket));
}

if($op==='ticket'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room();if(!$allowed || empty($global['service_enabled']) || !micx_can('can_view_window')) micx_out(false,array(),'خدمة الصوت غير متاحة.');
    $member=micx_member($roomId,$session,$userId);if(!$member) micx_out(false,array(),'يجب الانضمام إلى المتحدثين أو المستمعين أولاً.');
    $ticket=micx_ticket_for_member($roomId,$session,$member,$data);if(!$ticket) micx_out(false,array(),'تعذر إصدار تذكرة الصوت.');micx_out(true,$ticket);
}

if($op==='moderate'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room();if(!$allowed) micx_out(false,array(),'الجلسة غير متاحة.');
    $targetId=(int)($_POST['target'] ?? 0);$action=trim((string)($_POST['action'] ?? ''));
    $map=array('mute'=>'can_moderate_mute','unmute'=>'can_moderate_unmute','pause_mic'=>'can_pause_mic','resume_mic'=>'can_resume_mic','demote'=>'can_demote','kick_speaker'=>'can_kick_speaker','kick_listener'=>'can_kick_listener','restrict'=>'can_restrict');
    if(!isset($map[$action]) && $action!=='remove') micx_out(false,array(),'الإجراء غير معروف.');
    $member=micx_member($roomId,$session,$targetId);if(!$member) micx_out(false,array(),'العضو ليس ضمن المايكات.');
    // "إخراج من الجلسة" uses the permission that matches the member's actual role.
    // A listener-only moderator must never be able to remove a speaker.
    $requiredPermission = $action==='remove' ? ($member['member_role']==='speaker'?'can_kick_speaker':'can_kick_listener') : $map[$action];
    list($can,$target,$why)=micx_check_target($targetId,$roomId,$requiredPermission);if(!$can) micx_out(false,array(),$why);
    if(in_array($action,array('pause_mic','resume_mic','demote','kick_speaker'),true) && $member['member_role']!=='speaker') micx_out(false,array(),'هذا الإجراء متاح للمتحدث فقط.') ;
    if($action==='kick_listener' && $member['member_role']!=='listener') micx_out(false,array(),'العضو ليس مستمعاً.');
    if(in_array($action,array('mute','unmute','pause_mic','resume_mic'),true) && $member['member_role']!=='speaker')micx_out(false,array(),'إدارة الميكروفون متاحة للمتحدثين فقط.');
    $reason=trim(strip_tags((string)($_POST['reason'] ?? '')));
    $reasonLength=function_exists('mb_strlen')?mb_strlen($reason):strlen($reason);if($reasonLength>255) micx_out(false,array(),'السبب يجب ألا يتجاوز 255 حرفاً.') ;
    $minutes=max(0,min(525600,(int)($_POST['minutes'] ?? 0)));
    $requestedExpiry=(int)($_POST['expires_at'] ?? 0);
    if(in_array($action,array('pause_mic'),true) && $requestedExpiry>0 && ($requestedExpiry<=time() || $requestedExpiry>time()+31536000)) micx_out(false,array(),'اختر تاريخ عودة مستقبلياً خلال سنة واحدة.');
    $now=time();
    $pauseRow=null;
    if(in_array($action,array('mute','unmute','pause_mic','resume_mic'),true)){
        $pauseRead=$mysqli->prepare("SELECT was_muted,pause_type,expires_at FROM boom_micstudio_mic_pauses WHERE room_id=? AND user_id=? LIMIT 1");
        if(!$pauseRead)micx_out(false,array(),'تعذر قراءة حالة كتم أو إيقاف المايك.');
        $pauseRead->bind_param('ii',$roomId,$targetId);$pauseRead->execute();$pauseRow=$pauseRead->get_result()->fetch_assoc();$pauseRead->close();
        if($pauseRow && (int)$pauseRow['expires_at']>0 && (int)$pauseRow['expires_at']<=$now){micx_mic_pause($roomId,$targetId,$session);$pauseRow=null;$member=micx_member($roomId,$session,$targetId);if(!$member)micx_out(false,array(),'انتهت عضوية المتحدث أثناء معالجة انتهاء الكتم.');}
        if(($action==='mute' || $action==='unmute') && $pauseRow && $pauseRow['pause_type']==='pause')micx_out(false,array(),'المايك موقوف إدارياً؛ لا يمكن تغيير الكتم قبل استعادة المايك.');
        if($action==='pause_mic' && $pauseRow && $pauseRow['pause_type']==='mute')micx_out(false,array(),'العضو مكتوم بالفعل؛ ألغِ الكتم أولاً قبل إنشاء إيقاف بموعد عودة.');
        if($action==='resume_mic' && (!$pauseRow || $pauseRow['pause_type']!=='pause'))micx_out(false,array(),'لا يوجد إيقاف مايك مؤقت لهذا العضو.');
    }
    $voiceRoom=micx_room_voice_name($session);$identity=micx_identity($targetId);
    if(in_array($action,array('pause_mic','resume_mic','demote','kick_speaker','kick_listener','remove','restrict'),true) || (in_array($action,array('mute','unmute'),true) && $member['member_role']==='speaker')){
        if(!micx_livekit_request($voiceRoom,$identity,'RemoveParticipant'))micx_out(false,array(),'تعذر تأكيد فصل العضو عن خدمة الصوت؛ لم ينفذ الإجراء الإداري.');
    }
    $futureRole=$member['member_role'];
    if($action==='demote')$futureRole='listener';
    if(in_array($action,array('kick_speaker','kick_listener','remove','restrict'),true))$futureRole=null;
    $futureMember=$futureRole===null?null:array('member_role'=>$futureRole);
    if(!micx_music_revoke_if_needed($roomId,$session,$targetId,$futureMember))micx_out(false,array(),'تعذر فصل العضو عن جمهور الموسيقى الجديد؛ لم ينفذ الإجراء الإداري.');
    // All database changes for a moderation action commit together. SFU permissions
    // are revoked first; if the database transaction fails, no partial moderation
    // state is left behind.
    if(!$mysqli->begin_transaction())micx_out(false,array(),'تعذر بدء تنفيذ الإجراء الإداري.');
    if($action==='mute'){
        $expiry=$minutes>0?$now+($minutes*60):0;
        $wasMuted=$pauseRow?(int)$pauseRow['was_muted']:(int)$member['muted'];
        micx_api_write_or_rollback("INSERT INTO boom_micstudio_mic_pauses (room_id,user_id,pause_type,reason,expires_at,was_muted,actor_id,created_at) VALUES (?,?,'mute',?,?,?,?,?) ON DUPLICATE KEY UPDATE pause_type='mute',reason=VALUES(reason),expires_at=VALUES(expires_at),was_muted=VALUES(was_muted),actor_id=VALUES(actor_id),created_at=VALUES(created_at)",'iisiiii',array($roomId,$targetId,$reason,$expiry,$wasMuted,$userId,$now),'تعذر حفظ الكتم.');
        micx_api_write_or_rollback("UPDATE boom_micstudio_members SET muted=1,updated_at=? WHERE session_uuid=? AND user_id=?",'isi',array($now,$session,$targetId),'تعذر تطبيق الكتم على العضو.');
    } elseif($action==='unmute'){
        micx_api_write_or_rollback("DELETE FROM boom_micstudio_mic_pauses WHERE room_id=? AND user_id=? AND pause_type='mute'",'ii',array($roomId,$targetId),'تعذر إزالة سجل الكتم الحالي.');
        micx_api_write_or_rollback("UPDATE boom_micstudio_members SET muted=0,updated_at=? WHERE session_uuid=? AND user_id=?",'isi',array($now,$session,$targetId),'تعذر إلغاء كتم العضو.');
    } elseif($action==='pause_mic'){
        $expiry=$requestedExpiry>0?$requestedExpiry:($minutes>0?$now+($minutes*60):0);
        $wasMuted=$pauseRow?(int)$pauseRow['was_muted']:(int)$member['muted'];
        micx_api_write_or_rollback("INSERT INTO boom_micstudio_mic_pauses (room_id,user_id,pause_type,reason,expires_at,was_muted,actor_id,created_at) VALUES (?,?,'pause',?,?,?,?,?) ON DUPLICATE KEY UPDATE pause_type='pause',reason=VALUES(reason),expires_at=VALUES(expires_at),was_muted=VALUES(was_muted),actor_id=VALUES(actor_id),created_at=VALUES(created_at)",'iisiiii',array($roomId,$targetId,$reason,$expiry,$wasMuted,$userId,$now),'تعذر حفظ إيقاف المايك.');
        micx_api_write_or_rollback("UPDATE boom_micstudio_members SET muted=1,updated_at=? WHERE session_uuid=? AND user_id=?",'isi',array($now,$session,$targetId),'تعذر تطبيق إيقاف المايك.');
    } elseif($action==='resume_mic'){
        $restore=(int)$pauseRow['was_muted'];
        micx_api_write_or_rollback("DELETE FROM boom_micstudio_mic_pauses WHERE room_id=? AND user_id=? AND pause_type='pause'",'ii',array($roomId,$targetId),'تعذر إزالة الإيقاف الإداري.');
        micx_api_write_or_rollback("UPDATE boom_micstudio_members SET muted=?,updated_at=? WHERE session_uuid=? AND user_id=? AND member_role='speaker'",'iisi',array($restore,$now,$session,$targetId),'تعذر استعادة حالة المايك السابقة.');
    } elseif($action==='demote'){
        micx_api_write_or_rollback("UPDATE boom_micstudio_members SET member_role='listener',seat_no=NULL,muted=0,delegated_permissions_json=NULL,updated_at=? WHERE session_uuid=? AND user_id=?",'isi',array($now,$session,$targetId),'تعذر إنزال المتحدث إلى المستمعين.');
        micx_api_write_or_rollback("DELETE FROM boom_micstudio_mic_pauses WHERE room_id=? AND user_id=?",'ii',array($roomId,$targetId),'تعذر تنظيف حالة المايك عند الإنزال.');
    } elseif(in_array($action,array('kick_speaker','kick_listener','remove'),true)){
        if($minutes>0){$expiry=$now+($minutes*60);micx_api_write_or_rollback("INSERT INTO boom_micstudio_restrictions (room_id,user_id,expires_at,reason,actor_id,created_at) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at),reason=VALUES(reason),actor_id=VALUES(actor_id),created_at=VALUES(created_at)",'iiisii',array($roomId,$targetId,$expiry,$reason,$userId,$now),'تعذر حفظ مدة منع العودة.');}
        micx_api_write_or_rollback("DELETE FROM boom_micstudio_members WHERE session_uuid=? AND user_id=?",'si',array($session,$targetId),'تعذر إخراج العضو من جلسة المايكات.');
        micx_api_write_or_rollback("DELETE FROM boom_micstudio_mic_pauses WHERE room_id=? AND user_id=?",'ii',array($roomId,$targetId),'تعذر تنظيف حالة المايك بعد الطرد.');
    } elseif($action==='restrict'){
        $expiry=$minutes===0?0:$now+($minutes*60);
        micx_api_write_or_rollback("INSERT INTO boom_micstudio_restrictions (room_id,user_id,expires_at,reason,actor_id,created_at) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at),reason=VALUES(reason),actor_id=VALUES(actor_id),created_at=VALUES(created_at)",'iiisii',array($roomId,$targetId,$expiry,$reason,$userId,$now),'تعذر حفظ التقييد.');
        micx_api_write_or_rollback("DELETE FROM boom_micstudio_members WHERE session_uuid=? AND user_id=?",'si',array($session,$targetId),'تعذر إخراج العضو المقيد من الجلسة.');
        micx_api_write_or_rollback("DELETE FROM boom_micstudio_mic_pauses WHERE room_id=? AND user_id=?",'ii',array($roomId,$targetId),'تعذر تنظيف حالة المايك بعد التقييد.');
    }
    if(!$mysqli->commit()){$mysqli->rollback();micx_out(false,array(),'تعذر اعتماد الإجراء الإداري.');}
    micx_audit($roomId,$userId,$targetId,$action,array('reason'=>$reason,'minutes'=>$minutes,'expires_at'=>$requestedExpiry));
    micx_out(true,array('state'=>micx_state($roomId)['data']));
}

if($op==='grant_member_permissions'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room();if(!$allowed)micx_out(false,array(),'الجلسة غير متاحة.');
    $targetId=(int)($_POST['target'] ?? 0);$member=micx_member($roomId,$session,$targetId);
    if(!$member || $member['member_role']!=='speaker')micx_out(false,array(),'يمكن منح الصلاحيات المؤقتة للمتحدث الجالس فقط.');
    list($ok,$target,$why)=micx_check_target($targetId,$roomId,'can_grant_mute');
    if(!$ok && (micx_can('can_grant_kick') || micx_can('can_grant_restrict'))){
        $target=micx_current_room_user($targetId,$roomId);if(!$target || (int)$target['user_rank'] >= (int)$data['user_rank'])micx_out(false,array(),'لا يمكن منح الصلاحيات لرتبة مساوية أو أعلى.');
    } elseif(!$ok){micx_out(false,array(),$why);}
    $input=micx_post_json('permissions');$grants=json_decode((string)($member['delegated_permissions_json'] ?? ''),true);if(!is_array($grants))$grants=array('mute'=>false,'kick'=>false,'restrict'=>false);
    foreach(array('mute','kick','restrict') as $key){$perm='can_grant_'.$key;if(!empty($input[$key]) && !micx_can($perm))micx_out(false,array(),'ليست لديك صلاحية منح '.($key==='mute'?'الكتم':($key==='kick'?'الطرد':'التقييد')).'.');if(micx_can($perm))$grants[$key]=!empty($input[$key]);}
    $json=micx_json($grants);$u=$mysqli->prepare("UPDATE boom_micstudio_members SET delegated_permissions_json=?,updated_at=? WHERE session_uuid=? AND user_id=? AND member_role='speaker'");
    if(!$u)micx_out(false,array(),'تعذر حفظ الصلاحيات المؤقتة.');$now=time();$u->bind_param('sisi',$json,$now,$session,$targetId);$saved=$u->execute();$u->close();if(!$saved)micx_out(false,array(),'تعذر حفظ الصلاحيات المؤقتة.');
    micx_audit($roomId,$userId,$targetId,'grant_member_permissions',array('permissions'=>$grants));
    micx_out(true,array('permissions'=>$grants,'state'=>micx_state($roomId)['data']));
}

if($op==='save_global'){
    if(!micx_can_edit_admin()) micx_out(false,array(),'ليست لديك صلاحية تعديل إعدادات Mic Studio.');
    $input=micx_post_json('config');
    micx_global(); // Run the versioned schema migration before locking the singleton settings row.
    if(!$mysqli->begin_transaction())micx_out(false,array(),'تعذر بدء حفظ الإعدادات.');
    $lock=$mysqli->prepare("SELECT config_json FROM boom_micstudio_settings WHERE id=1 FOR UPDATE");
    if(!$lock){$mysqli->rollback();micx_out(false,array(),'تعذر تأمين إعدادات الإضافة للحفظ.');}
    $lock->execute();$savedRow=$lock->get_result()->fetch_assoc();$lock->close();
    if(!$savedRow){$mysqli->rollback();micx_out(false,array(),'سجل إعدادات الإضافة غير موجود؛ أعد تثبيت التهيئة أولاً.');}
    $current=micx_default_global();$saved=json_decode((string)$savedRow['config_json'],true);if(is_array($saved))$current=array_replace_recursive($current,$saved);
    $cfg=micx_config_validate($input,$current);
    if(array_key_exists('service_enabled',$input) && !empty($cfg['service_enabled']) && empty($current['service_enabled'])){
        $health=micx_service_health();
        if(empty($health['endpoint_ready']) || empty($health['api_authenticated'])){$mysqli->rollback();micx_out(false,array('service_health'=>$health),'لا يمكن تشغيل خدمة الصوت قبل نجاح فحص HTTPS ومصادقة مفاتيح LiveKit.');}
    }
    $closing=empty($cfg['global_enabled']) || empty($cfg['service_enabled']);
    $activeSessions=array();
    if($closing && !empty($current['service_enabled'])){
        $sessions=$mysqli->query("SELECT session_uuid FROM boom_micstudio_sessions WHERE active=1");
        if(!$sessions){$mysqli->rollback();micx_out(false,array(),'تعذر قراءة جلسات الصوت قبل الإيقاف؛ لم تتغير الإعدادات.');}
        while($sessionRow=$sessions->fetch_assoc()){
            $sessionId=(string)$sessionRow['session_uuid'];
            if(!micx_livekit_delete_room(micx_room_voice_name($sessionId)) || !micx_livekit_delete_room(micx_room_music_name($sessionId))){$sessions->free();$mysqli->rollback();micx_out(false,array(),'تعذر إغلاق جميع قنوات LiveKit بأمان؛ لم يتم تعطيل الخدمة ولم تُحذف حالة الأعضاء.');}
            $activeSessions[]=$sessionId;
        }
        $sessions->free();
    }
    $json=micx_json($cfg);$now=time();
    $save=$mysqli->prepare("UPDATE boom_micstudio_settings SET config_json=?,updated_by=?,updated_at=? WHERE id=1");
    if(!$save){$mysqli->rollback();micx_out(false,array(),'تعذر تجهيز حفظ الإعدادات.');}
    $save->bind_param('sii',$json,$userId,$now);$savedOk=$save->execute();$save->close();
    if(!$savedOk){$mysqli->rollback();micx_out(false,array(),'تعذر حفظ الإعدادات.');}
    if($closing){
        $stop=$mysqli->prepare("UPDATE boom_micstudio_music SET status='stopped' WHERE status='playing'");
        if(!$stop){$mysqli->rollback();micx_out(false,array(),'تعذر تحديث حالة الموسيقى أثناء إيقاف الخدمة.');}
        $stopOk=$stop->execute();$stop->close();if(!$stopOk){$mysqli->rollback();micx_out(false,array(),'تعذر تحديث حالة الموسيقى أثناء إيقاف الخدمة.');}
        if(!$mysqli->query("DELETE FROM boom_micstudio_members")){$mysqli->rollback();micx_out(false,array(),'تعذر إنهاء عضويات جلسات Mic Studio.');}
        $off=$mysqli->prepare("UPDATE boom_micstudio_sessions SET active=0,updated_at=? WHERE active=1");
        if(!$off){$mysqli->rollback();micx_out(false,array(),'تعذر إغلاق جلسات Mic Studio.');}
        $off->bind_param('i',$now);$offOk=$off->execute();$off->close();if(!$offOk){$mysqli->rollback();micx_out(false,array(),'تعذر إغلاق جلسات Mic Studio.');}
    }
    if(!$mysqli->commit()){$mysqli->rollback();micx_out(false,array(),'تعذر اعتماد الإعدادات المحفوظة.');}
    micx_audit(0,$userId,0,'save_global',array('keys'=>array_keys($input)));
    micx_out(true,array('config'=>$cfg,'closed_sessions'=>count($activeSessions)));
}

if($op==='save_room'){
    if(!micx_can_edit_admin()) micx_out(false,array(),'ليست لديك صلاحية إدارة إعدادات المايكات.');
    $rid=(int)($_POST['room'] ?? 0);$global=micx_global();$savedRoomConfig=micx_room_config($rid,$global);
    $enabled=(int)($_POST['enabled'] ?? 0)?1:0;$show=(int)($_POST['show_on_enter'] ?? 1)?1:0;
    $seats=max(1,min(100,(int)$savedRoomConfig['seat_limit']));$listeners=max(1,min(100,(int)($_POST['listener_limit'] ?? $savedRoomConfig['listener_limit'])));
    $audience=(string)($_POST['music_audience'] ?? $savedRoomConfig['music_audience']);if(!in_array($audience,array('all','listeners','members','speakers'),true))$audience='members';
    $roomCheck=$mysqli->prepare("SELECT room_id FROM boom_rooms WHERE room_id=? LIMIT 1");if(!$roomCheck)micx_out(false,array(),'تعذر التحقق من الروم.');
    $roomCheck->bind_param('i',$rid);$roomCheck->execute();$exists=$roomCheck->get_result()->num_rows>0;$roomCheck->close();if(!$exists)micx_out(false,array(),'الروم غير موجود في CodyChat.');
    $activeSession=null;$activeSessionQ=$mysqli->prepare("SELECT session_uuid FROM boom_micstudio_sessions WHERE room_id=? AND active=1 LIMIT 1");
    if(!$activeSessionQ)micx_out(false,array(),'تعذر فحص جلسة الروم.');$activeSessionQ->bind_param('i',$rid);$activeSessionQ->execute();$activeSession=$activeSessionQ->get_result()->fetch_assoc();$activeSessionQ->close();
    if($activeSession){
        $sessionId=(string)$activeSession['session_uuid'];
        $busy=$mysqli->prepare("SELECT MAX(seat_no) AS maxseat FROM boom_micstudio_members WHERE session_uuid=? AND member_role='speaker'");
        if(!$busy)micx_out(false,array(),'تعذر فحص المقاعد المشغولة.');$busy->bind_param('s',$sessionId);$busy->execute();$max=$busy->get_result()->fetch_assoc();$busy->close();
        if((int)($max['maxseat'] ?? 0)>$seats)micx_out(false,array(),'يوجد متحدث على مقعد أعلى من العدد الجديد؛ انقل العضو أو أخلِ المقعد أولاً.');
        $listenerCount=$mysqli->prepare("SELECT COUNT(*) AS n FROM boom_micstudio_members WHERE session_uuid=? AND member_role='listener'");
        if(!$listenerCount)micx_out(false,array(),'تعذر فحص عدد المستمعين.');$listenerCount->bind_param('s',$sessionId);$listenerCount->execute();$listenerTotal=(int)$listenerCount->get_result()->fetch_assoc()['n'];$listenerCount->close();
        if($listenerTotal>$listeners)micx_out(false,array(),'عدد المستمعين الحالي أكبر من الحد الجديد؛ أزل بعض المستمعين أولاً.');
        if(!$enabled && !empty($global['service_enabled'])){
            if(!micx_livekit_delete_room(micx_room_voice_name($sessionId)) || !micx_livekit_delete_room(micx_room_music_name($sessionId)))micx_out(false,array(),'تعذر إغلاق قنوات الصوت والموسيقى في LiveKit؛ لم يتم تعطيل الروم أو حذف أعضائه.');
        }
    }
    if(!$mysqli->begin_transaction())micx_out(false,array(),'تعذر بدء حفظ إعداد الروم.');
    // This tab owns room enable/visibility/listener limit/music audience only.
    // Existing seat_limit is intentionally preserved to prevent cross-tab overwrites.
    $u=$mysqli->prepare("INSERT INTO boom_micstudio_rooms (room_id,enabled,show_on_enter,seat_limit,listener_limit,music_audience,updated_by,updated_at) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),show_on_enter=VALUES(show_on_enter),listener_limit=VALUES(listener_limit),music_audience=VALUES(music_audience),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)");
    if(!$u){$mysqli->rollback();micx_out(false,array(),'تعذر تجهيز حفظ إعدادات الروم.');}
    $now=time();$u->bind_param('iiiiisii',$rid,$enabled,$show,$seats,$listeners,$audience,$userId,$now);$ok=$u->execute();$u->close();if(!$ok){$mysqli->rollback();micx_out(false,array(),'تعذر حفظ إعدادات الروم.');}
    if(!$enabled && $activeSession){
        $sessionId=(string)$activeSession['session_uuid'];
        $stop=$mysqli->prepare("UPDATE boom_micstudio_music SET status='stopped' WHERE session_uuid=? AND status='playing'");
        $off=$mysqli->prepare("UPDATE boom_micstudio_sessions SET active=0,updated_at=? WHERE room_id=? AND active=1");
        $del=$mysqli->prepare("DELETE FROM boom_micstudio_members WHERE room_id=? AND session_uuid=?");
        if(!$stop || !$off || !$del){if($stop)$stop->close();if($off)$off->close();if($del)$del->close();$mysqli->rollback();micx_out(false,array(),'تعذر تجهيز إغلاق جلسة الروم.');}
        $stop->bind_param('s',$sessionId);$stopOk=$stop->execute();$stop->close();
        $off->bind_param('ii',$now,$rid);$offOk=$off->execute();$off->close();
        $del->bind_param('is',$rid,$sessionId);$delOk=$del->execute();$del->close();
        if(!$stopOk || !$offOk || !$delOk){$mysqli->rollback();micx_out(false,array(),'تعذر إغلاق بيانات جلسة الروم.');}
    }
    if(!$mysqli->commit()){$mysqli->rollback();micx_out(false,array(),'تعذر اعتماد إعدادات الروم.');}
    micx_audit($rid,$userId,0,'save_room',array('enabled'=>$enabled,'listeners'=>$listeners,'music_audience'=>$audience));
    micx_out(true,array('saved'=>true));
}

if($op==='admin_restrictions'){
    if(!micx_can_edit_admin())micx_out(false,array(),'ليست لديك صلاحية عرض قائمة التقييد.');
    $rid=(int)($_POST['room'] ?? 0);$roomCheck=$mysqli->prepare("SELECT room_id FROM boom_rooms WHERE room_id=? LIMIT 1");
    if(!$roomCheck)micx_out(false,array(),'تعذر التحقق من الروم.');$roomCheck->bind_param('i',$rid);$roomCheck->execute();$roomExists=$roomCheck->get_result()->num_rows>0;$roomCheck->close();if(!$roomExists)micx_out(false,array(),'الروم غير موجود.');
    $now=time();$expire=$mysqli->prepare("DELETE FROM boom_micstudio_restrictions WHERE room_id=? AND expires_at>0 AND expires_at<=?");if(!$expire)micx_out(false,array(),'تعذر تنظيف القيود المنتهية.');$expire->bind_param('ii',$rid,$now);$expiredOk=$expire->execute();$expire->close();if(!$expiredOk)micx_out(false,array(),'تعذر تنظيف القيود المنتهية.');
    $q=$mysqli->prepare("SELECT r.user_id,r.expires_at,r.reason,r.actor_id,u.user_name,u.user_rank,a.user_name AS actor_name FROM boom_micstudio_restrictions r LEFT JOIN boom_users u ON u.user_id=r.user_id LEFT JOIN boom_users a ON a.user_id=r.actor_id WHERE r.room_id=? AND (r.expires_at=0 OR r.expires_at>?) ORDER BY r.created_at DESC LIMIT 200");
    if(!$q)micx_out(false,array(),'تعذر تحميل قائمة المقيدين.');$q->bind_param('ii',$rid,$now);$q->execute();$res=$q->get_result();$rows=array();while($res && $row=$res->fetch_assoc()){$rows[]=array('user_id'=>(int)$row['user_id'],'user_name'=>(string)($row['user_name'] ?? 'عضو محذوف أو غير متاح'),'user_rank'=>(int)($row['user_rank'] ?? -1),'expires_at'=>(int)$row['expires_at'],'reason'=>(string)$row['reason'],'actor_name'=>(string)($row['actor_name'] ?? 'غير معروف'));}$q->close();
    micx_out(true,array('restrictions'=>$rows,'room_id'=>$rid));
}

if($op==='unrestrict_member'){
    if(!micx_can('can_unrestrict'))micx_out(false,array(),'لا تملك صلاحية إلغاء التقييد.');
    $rid=(int)($_POST['room'] ?? 0);$targetId=(int)($_POST['target'] ?? 0);if($rid<1 || $targetId<1)micx_out(false,array(),'بيانات الروم أو العضو غير صالحة.');
    $rankQuery=$mysqli->prepare("SELECT user_rank FROM boom_users WHERE user_id=? AND user_bot=0 LIMIT 1");if(!$rankQuery)micx_out(false,array(),'تعذر التحقق من رتبة العضو.');$rankQuery->bind_param('i',$targetId);$rankQuery->execute();$rankRow=$rankQuery->get_result()->fetch_assoc();$rankQuery->close();
    if($targetId===(int)$data['user_id'] || ($rankRow && (int)$rankRow['user_rank'] >= (int)$data['user_rank']))micx_out(false,array(),'لا يمكن إلغاء تقييد حسابك أو حساب ذي رتبة مساوية أو أعلى.');
    $roomCheck=$mysqli->prepare("SELECT room_id FROM boom_rooms WHERE room_id=? LIMIT 1");if(!$roomCheck)micx_out(false,array(),'تعذر التحقق من الروم.');$roomCheck->bind_param('i',$rid);$roomCheck->execute();$roomExists=$roomCheck->get_result()->num_rows>0;$roomCheck->close();if(!$roomExists)micx_out(false,array(),'الروم غير موجود.');
    if(!$mysqli->begin_transaction())micx_out(false,array(),'تعذر بدء إلغاء التقييد.');
    $del=$mysqli->prepare("DELETE FROM boom_micstudio_restrictions WHERE room_id=? AND user_id=?");if(!$del){$mysqli->rollback();micx_out(false,array(),'تعذر تجهيز إلغاء التقييد.');}$del->bind_param('ii',$rid,$targetId);$ok=$del->execute();$affected=$del->affected_rows;$del->close();if(!$ok || $affected<1){$mysqli->rollback();micx_out(false,array(),'لا يوجد تقييد فعال لهذا العضو في هذا الروم.');}
    if(!$mysqli->commit()){$mysqli->rollback();micx_out(false,array(),'تعذر اعتماد إلغاء التقييد.');}
    micx_audit($rid,$userId,$targetId,'unrestrict');micx_out(true,array('removed'=>true,'room_id'=>$rid,'target'=>$targetId));
}

if($op==='admin_seats'){
    if(!micx_can_edit_admin()) micx_out(false,array(),'ليست لديك صلاحية عرض لوحة الإدارة.');
    $rid=(int)($_POST['room'] ?? 0);
    $roomCheck=$mysqli->prepare("SELECT room_id FROM boom_rooms WHERE room_id=? LIMIT 1");
    if(!$roomCheck) micx_out(false,array(),'تعذر التحقق من الروم.');
    $roomCheck->bind_param('i',$rid);$roomCheck->execute();$exists=$roomCheck->get_result()->num_rows>0;$roomCheck->close();
    if(!$exists) micx_out(false,array(),'الروم غير موجود.');
    $rc=micx_room_config($rid,micx_global());
    $q=$mysqli->prepare("SELECT seat_no,enabled,locked,label,reserved_user_id,sort_order FROM boom_micstudio_seats WHERE room_id=? ORDER BY sort_order,seat_no");
    if(!$q)micx_out(false,array(),'تعذر قراءة إعدادات المقاعد.');$seats=array();$q->bind_param('i',$rid);$q->execute();$r=$q->get_result();while($r && $row=$r->fetch_assoc())$seats[(int)$row['seat_no']]=$row;$q->close();
    micx_out(true,array('seats'=>$seats,'seat_limit'=>(int)$rc['seat_limit'],'listener_limit'=>(int)$rc['listener_limit'],'enabled'=>(bool)$rc['enabled']));
}

if($op==='save_seats'){
    if(!micx_can_edit_admin()) micx_out(false,array(),'ليست لديك صلاحية إدارة المقاعد.');
    $rid=(int)($_POST['room'] ?? 0);$list=micx_post_json('seats');$global=micx_global();$rc=micx_room_config($rid,$global);
    $seatLimit=max(1,min(100,(int)($_POST['seat_limit'] ?? $rc['seat_limit'])));
    $listenerLimit=max(1,min(100,(int)$rc['listener_limit']));
    $show=!empty($rc['show_on_enter'])?1:0;$audience=(string)$rc['music_audience'];
    if($rid<1 || !$rc['enabled']) micx_out(false,array(),'فعّل المايكات في الروم أولاً.');
    if(!in_array($audience,array('all','listeners','members','speakers'),true))$audience='members';
    if(!is_array($list) || count($list)>100) micx_out(false,array(),'قائمة المقاعد غير صالحة.');
    $roomExists=$mysqli->prepare("SELECT room_id FROM boom_rooms WHERE room_id=? LIMIT 1");if(!$roomExists)micx_out(false,array(),'تعذر التحقق من الروم.');$roomExists->bind_param('i',$rid);$roomExists->execute();$exists=$roomExists->get_result()->num_rows>0;$roomExists->close();if(!$exists)micx_out(false,array(),'الروم غير موجود.');
    $active=$mysqli->prepare("SELECT session_uuid FROM boom_micstudio_sessions WHERE room_id=? AND active=1 LIMIT 1");if(!$active)micx_out(false,array(),'تعذر فحص جلسة الروم قبل حفظ المقاعد.');$active->bind_param('i',$rid);$active->execute();$activeRow=$active->get_result()->fetch_assoc();$active->close();
    if($activeRow){
        $maxQ=$mysqli->prepare("SELECT COALESCE(MAX(seat_no),0) AS maxseat FROM boom_micstudio_members WHERE session_uuid=? AND member_role='speaker'");if(!$maxQ)micx_out(false,array(),'تعذر فحص المقاعد المشغولة.');$maxQ->bind_param('s',$activeRow['session_uuid']);$maxQ->execute();$maxSeat=(int)$maxQ->get_result()->fetch_assoc()['maxseat'];$maxQ->close();if($maxSeat>$seatLimit)micx_out(false,array(),'يوجد متحدث على مقعد أعلى من العدد الجديد؛ انقل العضو أو أنزله أولاً.');
        $countQ=$mysqli->prepare("SELECT COUNT(*) AS total FROM boom_micstudio_members WHERE session_uuid=? AND member_role='listener'");if(!$countQ)micx_out(false,array(),'تعذر فحص عدد المستمعين.');$countQ->bind_param('s',$activeRow['session_uuid']);$countQ->execute();$listenerTotal=(int)$countQ->get_result()->fetch_assoc()['total'];$countQ->close();if($listenerTotal>$listenerLimit)micx_out(false,array(),'عدد المستمعين الحالي أكبر من الحد الجديد؛ أزل بعض المستمعين أولاً.');
    }
    $clean=array();$seen=array();
    foreach($list as $item){
        $no=(int)($item['seat_no'] ?? 0);if($no<1 || $no>$seatLimit || isset($seen[$no]))micx_out(false,array(),'ترقيم المقاعد يحتوي قيمة مكررة أو خارج النطاق.');$seen[$no]=true;
        $clean[]=array('seat_no'=>$no,'enabled'=>!empty($item['enabled'])?1:0,'locked'=>!empty($item['locked'])?1:0,'label'=>function_exists('mb_substr')?mb_substr(strip_tags((string)($item['label'] ?? '')),0,80):substr(strip_tags((string)($item['label'] ?? '')),0,80),'reserved_user_id'=>max(0,(int)($item['reserved_user_id'] ?? 0)),'sort_order'=>max(1,min(100,(int)($item['sort_order'] ?? $no))));
    }
    foreach($clean as $item){if(!$item['enabled']){$check=$mysqli->prepare("SELECT user_id FROM boom_micstudio_members WHERE room_id=? AND seat_no=? LIMIT 1");if(!$check)micx_out(false,array(),'تعذر فحص إشغال المقعد.');$check->bind_param('ii',$rid,$item['seat_no']);$check->execute();$occupied=$check->get_result()->fetch_assoc();$check->close();if($occupied)micx_out(false,array(),'لا يمكن تعطيل مقعد مشغول؛ انقل العضو أو أنزله أولاً.');}}
    $above=$mysqli->prepare("SELECT user_id FROM boom_micstudio_members WHERE room_id=? AND seat_no>? LIMIT 1");if(!$above)micx_out(false,array(),'تعذر فحص المقاعد خارج العدد المحدد.');$above->bind_param('ii',$rid,$seatLimit);$above->execute();$hasAbove=$above->get_result()->fetch_assoc();$above->close();if($hasAbove)micx_out(false,array(),'يوجد عضو مرتبط بمقعد أعلى من العدد الجديد؛ انقل العضو أو أخرجه أولاً.');
    if(!$mysqli->begin_transaction())micx_out(false,array(),'تعذر بدء حفظ إعداد المقاعد.');
    $now=time();$roomSave=$mysqli->prepare("INSERT INTO boom_micstudio_rooms (room_id,enabled,show_on_enter,seat_limit,listener_limit,music_audience,updated_by,updated_at) VALUES (?,1,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE seat_limit=VALUES(seat_limit),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)");
    if(!$roomSave){$mysqli->rollback();micx_out(false,array(),'تعذر حفظ إعداد المقاعد.');}
    $roomSave->bind_param('iiiisii',$rid,$show,$seatLimit,$listenerLimit,$audience,$userId,$now);
    if(!$roomSave->execute()){$roomSave->close();$mysqli->rollback();micx_out(false,array(),'تعذر حفظ حدود الروم.');}$roomSave->close();
    $seatSave=$mysqli->prepare("INSERT INTO boom_micstudio_seats (room_id,seat_no,enabled,locked,label,reserved_user_id,sort_order) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),locked=VALUES(locked),label=VALUES(label),reserved_user_id=VALUES(reserved_user_id),sort_order=VALUES(sort_order)");
    if(!$seatSave){$mysqli->rollback();micx_out(false,array(),'تعذر تجهيز حفظ المقاعد.');}
    foreach($clean as $item){$seatSave->bind_param('iiiisii',$rid,$item['seat_no'],$item['enabled'],$item['locked'],$item['label'],$item['reserved_user_id'],$item['sort_order']);if(!$seatSave->execute()){$seatSave->close();$mysqli->rollback();micx_out(false,array(),'تعذر حفظ المقعد رقم '.$item['seat_no'].'.');}}
    $seatSave->close();
    $prune=$mysqli->prepare("DELETE FROM boom_micstudio_seats WHERE room_id=? AND seat_no>?");
    if(!$prune){$mysqli->rollback();micx_out(false,array(),'تعذر تنظيف المقاعد خارج العدد المحدد.');}
    $prune->bind_param('ii',$rid,$seatLimit);if(!$prune->execute()){$prune->close();$mysqli->rollback();micx_out(false,array(),'تعذر تنظيف المقاعد خارج العدد المحدد.');}$prune->close();
    if(!$mysqli->commit()){$mysqli->rollback();micx_out(false,array(),'تعذر اعتماد إعدادات المقاعد.');}
    micx_audit($rid,$userId,0,'save_seats',array('count'=>count($clean),'seat_limit'=>$seatLimit,'listener_limit'=>$listenerLimit));
    micx_out(true,array('saved'=>true,'seat_limit'=>$seatLimit,'listener_limit'=>$listenerLimit));
}

if($op==='save_permissions'){
    if(!micx_can_edit_admin()) micx_out(false,array(),'ليست لديك صلاحية تعديل الصلاحيات.');
    $rank=(int)($_POST['rank'] ?? -1);$perms=micx_post_json('permissions');if($rank<0 || $rank>999) micx_out(false,array(),'رتبة غير صالحة.');if((int)($data['user_rank'] ?? 0)<100 && $rank>=(int)$data['user_rank'])micx_out(false,array(),'لا يمكنك تعديل صلاحيات رتبة مساوية أو أعلى من رتبتك.');
    $valid=array('can_view_window','can_speak','can_join_listeners','can_pause_mic','can_resume_mic','can_moderate_mute','can_moderate_unmute','can_demote','can_kick_speaker','can_kick_listener','can_restrict','can_unrestrict','can_upload_music','can_play_music','can_stop_music','can_delete_music','can_control_music','can_grant_mute','can_grant_kick','can_grant_restrict','can_edit_settings');
    $clean=array();foreach($valid as $k) $clean[$k]=!empty($perms[$k]);
    $json=micx_json($clean);$now=time();$u=$mysqli->prepare("INSERT INTO boom_micstudio_permissions (rank_id,permissions_json,updated_by,updated_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE permissions_json=VALUES(permissions_json),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)");
    if(!$u)micx_out(false,array(),'تعذر تجهيز حفظ الصلاحيات.');
    $u->bind_param('isii',$rank,$json,$userId,$now);$ok=$u->execute();$u->close();if(!$ok)micx_out(false,array(),'تعذر حفظ الصلاحيات.');micx_audit(0,$userId,0,'save_permissions',array('rank'=>$rank));micx_out(true,array('saved'=>true));
}

if($op==='music_upload'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room();if(!$allowed) micx_out(false,array(),'المايكات غير مفعلة.');
    if(!micx_can('can_upload_music')) micx_out(false,array(),'لا تملك رتبتك صلاحية رفع الموسيقى.');
    if(empty($global['service_enabled']) || !micx_service()['ready']) micx_out(false,array(),'خدمة الصوت المستقلة غير مهيأة.');
    if(empty($_FILES['song']) || $_FILES['song']['error']!==UPLOAD_ERR_OK) micx_out(false,array(),micx_upload_error($_FILES['song']['error'] ?? UPLOAD_ERR_NO_FILE));
    $file=$_FILES['song'];$max=(int)$global['max_upload_mb']*1024*1024;if($file['size']<1 || $file['size']>$max) micx_out(false,array(),'حجم الملف يتجاوز الحد المسموح.');
    $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file['tmp_name']);$allow=array('audio/mpeg','audio/ogg','audio/wav','audio/x-wav','audio/mp4','audio/aac','audio/webm','audio/flac');if(!in_array($mime,$allow,true)) micx_out(false,array(),'صيغة الملف الصوتي غير مدعومة.');
    // A new upload becomes the selected track; stop the previous independent stream first.
    if(!micx_livekit_delete_room(micx_room_music_name($session)))micx_out(false,array(),'تعذر إيقاف قناة الموسيقى الحالية من LiveKit؛ لم يتم استبدال الملف.');
    $stopOld=$mysqli->prepare("UPDATE boom_micstudio_music SET status='stopped' WHERE room_id=? AND session_uuid=? AND status='playing'");
    if(!$stopOld)micx_out(false,array(),'تعذر تحديث حالة البث السابق.');$stopOld->bind_param('is',$roomId,$session);$stoppedOld=$stopOld->execute();$stopOld->close();if(!$stoppedOld)micx_out(false,array(),'تعذر تحديث حالة البث السابق.');
    $dir=__DIR__.'/../storage/room_'.$roomId;if(!is_dir($dir) && !mkdir($dir,0750,true)) micx_out(false,array(),'تعذر إنشاء مجلد التخزين.');
    $storage=bin2hex(random_bytes(24));$path=$dir.'/'.$storage.'.audio';if(!move_uploaded_file($file['tmp_name'],$path)) micx_out(false,array(),'تعذر تخزين الملف.');
    $rawName=basename((string)$file['name']);$name=function_exists('mb_substr')?mb_substr($rawName,0,190):substr($rawName,0,190);$audience=$rc['music_audience'] ?? ($global['music_audience'] ?? 'members');if(!in_array($audience,array('all','listeners','members','speakers'),true))$audience='members';$size=(int)$file['size'];$now=time();
    $u=$mysqli->prepare("INSERT INTO boom_micstudio_music (room_id,session_uuid,file_name,storage_name,mime_type,size_bytes,audience,status,uploaded_by,created_at) VALUES (?,?,?,?,?,?,?,'uploaded',?,?)");if(!$u){@unlink($path);micx_out(false,array(),'تعذر تجهيز تسجيل ملف الموسيقى.');}$u->bind_param('issssisii',$roomId,$session,$name,$storage,$mime,$size,$audience,$userId,$now);
    if(!$u->execute()){ $u->close(); @unlink($path); micx_out(false,array(),'تعذر تسجيل ملف الموسيقى.'); }$id=$u->insert_id;$u->close();
    micx_audit($roomId,$userId,0,'music_upload',array('music_id'=>$id,'name'=>$name,'size'=>$size));micx_out(true,array('id'=>$id,'name'=>$name,'audience'=>$audience));
}

if($op==='music_token'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room();if(!$allowed || empty($global['service_enabled'])) micx_out(false,array(),'خدمة الصوت غير متاحة.');
    $publish=(int)($_POST['publish'] ?? 0)===1;
    if($publish){
        $musicId=(int)($_POST['music_id'] ?? 0);
        $q=$mysqli->prepare("SELECT id,audience,status,uploaded_by FROM boom_micstudio_music WHERE id=? AND room_id=? AND session_uuid=? LIMIT 1");
    } else {
        $q=$mysqli->prepare("SELECT id,audience,status,uploaded_by FROM boom_micstudio_music WHERE room_id=? AND session_uuid=? AND status='playing' ORDER BY id DESC LIMIT 1");
    }
    if(!$q) micx_out(false,array(),'تعذر الوصول إلى ملف الموسيقى.');
    if($publish)$q->bind_param('iis',$musicId,$roomId,$session);else $q->bind_param('is',$roomId,$session);
    $q->execute();$song=$q->get_result()->fetch_assoc();$q->close();if(!$song) micx_out(false,array(),'لا توجد موسيقى قيد التشغيل أو ملف محدد.');if($publish && !in_array($song['status'],array('uploaded','stopped'),true)) micx_out(false,array(),'هذا الملف قيد التشغيل بالفعل.');
    if($publish){
        $uploadAutoStart=micx_can('can_upload_music') && (int)$song['uploaded_by']===$userId && $song['status']==='uploaded';
        if(!micx_can('can_play_music') && !$uploadAutoStart) micx_out(false,array(),'لا تملك صلاحية تشغيل الموسيقى.');
    }
    $member=micx_member($roomId,$session,$userId);
    if($publish){
        // Enforce a single music publisher per room session.
        if(!micx_livekit_delete_room(micx_room_music_name($session)))micx_out(false,array(),'تعذر إيقاف بث الموسيقى السابق من LiveKit.');
        $stopOld=$mysqli->prepare("UPDATE boom_micstudio_music SET status='stopped' WHERE room_id=? AND session_uuid=? AND status='playing'");
        if(!$stopOld)micx_out(false,array(),'تعذر تحديث حالة البث السابق.');$stopOld->bind_param('is',$roomId,$session);$stoppedOld=$stopOld->execute();$stopOld->close();if(!$stoppedOld)micx_out(false,array(),'تعذر تحديث حالة البث السابق.');
    } else {
        if($song['status']!=='playing' || !micx_music_allowed($song['audience'],$member)) micx_out(false,array(),'أنت خارج جمهور الموسيقى المحدد أو لا توجد موسيقى قيد التشغيل.');
    }
    $ticket=micx_music_token($session,$data,$publish);if(!$ticket) micx_out(false,array(),'تعذر إصدار تذكرة الموسيقى.');
    $ticket['music_id']=(int)$song['id'];$ticket['audience']=$song['audience'];micx_out(true,$ticket);
}

if($op==='music_delete'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room();
    if(!$allowed || !micx_can('can_delete_music')) micx_out(false,array(),'ليست لديك صلاحية حذف الموسيقى.');
    $id=(int)($_POST['music_id'] ?? 0);
    $q=$mysqli->prepare("SELECT storage_name,status FROM boom_micstudio_music WHERE id=? AND room_id=? AND session_uuid=? LIMIT 1");
    if(!$q) micx_out(false,array(),'تعذر الوصول إلى ملف الموسيقى.');
    $q->bind_param('iis',$id,$roomId,$session);$q->execute();$song=$q->get_result()->fetch_assoc();$q->close();
    if(!$song) micx_out(false,array(),'ملف الموسيقى غير موجود.');
    // Close the music room before deleting an active source so subscribers are disconnected.
    if($song['status']==='playing' && !micx_livekit_delete_room(micx_room_music_name($session)))micx_out(false,array(),'تعذر فصل مستمعي الموسيقى؛ لم يحذف الملف.');
    $storage=basename((string)$song['storage_name']);
    if(!preg_match('/^[a-f0-9]{48}$/',$storage)) micx_out(false,array(),'اسم التخزين غير صالح.');
    $path=__DIR__.'/../storage/room_'.$roomId.'/'.$storage.'.audio';
    $del=$mysqli->prepare("DELETE FROM boom_micstudio_music WHERE id=? AND room_id=? AND session_uuid=?");
    if(!$del) micx_out(false,array(),'تعذر حذف ملف الموسيقى.');
    $del->bind_param('iis',$id,$roomId,$session);$ok=$del->execute();$del->close();
    if(!$ok) micx_out(false,array(),'تعذر حذف ملف الموسيقى.');
    if(is_file($path)) @unlink($path);
    micx_audit($roomId,$userId,0,'music_delete',array('music_id'=>$id));
    micx_out(true,array('deleted'=>true));
}

if($op==='music_status'){
    list($allowed,$roomId,$global,$rc,$session)=micx_require_room();
    $id=(int)($_POST['music_id'] ?? 0);$requested=trim((string)($_POST['status'] ?? ''));
    $naturalEnd=($requested==='ended');$status=($requested==='playing')?'playing':'stopped';
    if(!$allowed || ($status==='stopped' && !$naturalEnd && !micx_can('can_stop_music'))) micx_out(false,array(),'لا تملك صلاحية هذا الإجراء على الموسيقى.');
    $exists=$mysqli->prepare("SELECT id,started_by,uploaded_by,status FROM boom_micstudio_music WHERE id=? AND room_id=? AND session_uuid=? LIMIT 1");
    if(!$exists) micx_out(false,array(),'تعذر التحقق من ملف الموسيقى.');
    $exists->bind_param('iis',$id,$roomId,$session);$exists->execute();$songRow=$exists->get_result()->fetch_assoc();$exists->close();
    if(!$songRow) micx_out(false,array(),'ملف الموسيقى غير موجود في جلسة هذا الروم.');
    if($naturalEnd && (int)($songRow['started_by'] ?: $songRow['uploaded_by'])!==$userId) micx_out(false,array(),'لا يمكن اعتماد نهاية بث موسيقى بدأها عضو آخر.');
    if($status==='playing'){
        $uploadAutoStart=micx_can('can_upload_music') && (int)$songRow['uploaded_by']===$userId && $songRow['status']==='uploaded';
        if(!micx_can('can_play_music') && !$uploadAutoStart) micx_out(false,array(),'لا تملك صلاحية تشغيل الموسيقى.');
        // The publisher has already connected through music_token; do not delete this new room here.
        $stopOld=$mysqli->prepare("UPDATE boom_micstudio_music SET status='stopped' WHERE room_id=? AND session_uuid=? AND id<>? AND status='playing'");
        if(!$stopOld)micx_out(false,array(),'تعذر تحديث حالة الأغنية السابقة.');$stopOld->bind_param('isi',$roomId,$session,$id);$stopped=$stopOld->execute();$stopOld->close();if(!$stopped)micx_out(false,array(),'تعذر تحديث حالة الأغنية السابقة.');
    } elseif($status==='stopped'){
        if(!micx_livekit_delete_room(micx_room_music_name($session)))micx_out(false,array(),'تعذر فصل مستمعي الموسيقى من LiveKit؛ لم يتم إيقافها في السجل.');
    }
    if($status==='playing'){
        $u=$mysqli->prepare("UPDATE boom_micstudio_music SET status='playing',started_by=?,started_at=? WHERE id=? AND room_id=? AND session_uuid=?");
        if(!$u)micx_out(false,array(),'تعذر تحديث حالة تشغيل الموسيقى.');$now=time();$u->bind_param('iiiis',$userId,$now,$id,$roomId,$session);
    } else {
        $u=$mysqli->prepare("UPDATE boom_micstudio_music SET status='stopped' WHERE id=? AND room_id=? AND session_uuid=?");
        if(!$u)micx_out(false,array(),'تعذر تحديث حالة إيقاف الموسيقى.');$u->bind_param('iis',$id,$roomId,$session);
    }
    $ok=$u->execute();$u->close();
    micx_audit($roomId,$userId,0,'music_'.$status,array('music_id'=>$id,'automatic_end'=>$naturalEnd));micx_out((bool)$ok,array('status'=>$status));
}

if($op==='service_health'){
    if(!micx_can_edit_admin())micx_out(false,array(),'ليست لديك صلاحية فحص خدمة الصوت.');
    micx_out(true,micx_service_health());
}

if($op==='admin_snapshot'){
    if(!micx_can_edit_admin()) micx_out(false,array(),'ليست لديك صلاحية عرض لوحة الإدارة.');
    $q=$mysqli->query("SELECT room_id,enabled,seat_limit,listener_limit FROM boom_micstudio_rooms ORDER BY room_id");$rooms=array();if($q)while($r=$q->fetch_assoc())$rooms[]=$r;
    $stats=array('rooms'=>0,'speakers'=>0,'listeners'=>0,'occupied_seats'=>0,'restricted'=>0,'sessions'=>0);
    $global=micx_global();$enabledRooms=$mysqli->query("SELECT room_id FROM boom_rooms");
    if($enabledRooms){while($roomRow=$enabledRooms->fetch_assoc()){if(micx_room_config((int)$roomRow['room_id'],$global)['enabled'])$stats['rooms']++;}}
    $c=$mysqli->query("SELECT COALESCE(SUM(member_role='speaker'),0) AS speakers,COALESCE(SUM(member_role='listener'),0) AS listeners,COUNT(*) AS members FROM boom_micstudio_members");if($c && $c->num_rows)$stats=array_merge($stats,$c->fetch_assoc());
    $c=$mysqli->query("SELECT COUNT(*) AS n FROM boom_micstudio_sessions WHERE active=1");if($c)$stats['sessions']=(int)$c->fetch_assoc()['n'];
    $c=$mysqli->query("SELECT COUNT(*) AS n FROM boom_micstudio_restrictions WHERE expires_at=0 OR expires_at>".time());if($c)$stats['restricted']=(int)$c->fetch_assoc()['n'];
    $c=$mysqli->query("SELECT r.room_id,r.room_name FROM boom_rooms r ORDER BY r.room_name ASC");$allRooms=array();if($c)while($r=$c->fetch_assoc())$allRooms[]=$r;
    $perms=array();$c=$mysqli->query("SELECT rank_id,permissions_json FROM boom_micstudio_permissions ORDER BY rank_id");if($c)while($r=$c->fetch_assoc())$perms[$r['rank_id']]=json_decode($r['permissions_json'],true);
    micx_out(true,array('stats'=>$stats,'rooms'=>$allRooms,'room_settings'=>$rooms,'permissions'=>$perms,'global'=>micx_global(),'service_health'=>micx_service_health(),'service_ready'=>micx_service()['ready']));
}

micx_out(false,array(),'عملية غير مدعومة.');
?>
