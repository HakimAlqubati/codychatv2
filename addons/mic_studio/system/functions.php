<?php
if(!defined('BOOM_ADDONS') || BOOM_ADDONS !== 'mic_studio'){ die(); }

function micx_json($value){ return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); }
function micx_reply($ok, $data = array(), $message = ''){
    return array('ok' => (bool)$ok, 'data' => $data, 'message' => $message);
}
function micx_schema_column_exists($table,$column){
    global $mysqli;
    $stmt=$mysqli->prepare("SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
    if(!$stmt)return false;
    $stmt->bind_param('ss',$table,$column);$stmt->execute();$result=$stmt->get_result();$row=$result?$result->fetch_assoc():null;$stmt->close();
    return $row && (int)$row['total']>0;
}
function micx_schema_table_exists($table){
    global $mysqli;
    $stmt=$mysqli->prepare("SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
    if(!$stmt)return false;
    $stmt->bind_param('s',$table);$stmt->execute();$result=$stmt->get_result();$row=$result?$result->fetch_assoc():null;$stmt->close();
    return $row && (int)$row['total']>0;
}
function micx_schema_migrate(){
    global $mysqli;
    static $checked=false,$ready=true;
    if($checked)return $ready;
    $checked=true;
    $columns=array(
        array('boom_micstudio_members','delegated_permissions_json',"ALTER TABLE boom_micstudio_members ADD COLUMN delegated_permissions_json LONGTEXT NULL AFTER muted"),
        array('boom_micstudio_mic_pauses','pause_type',"ALTER TABLE boom_micstudio_mic_pauses ADD COLUMN pause_type ENUM('pause','mute') NOT NULL DEFAULT 'pause' AFTER user_id"),
        array('boom_micstudio_music','started_by',"ALTER TABLE boom_micstudio_music ADD COLUMN started_by INT UNSIGNED NOT NULL DEFAULT 0 AFTER uploaded_by"),
        array('boom_micstudio_music','started_at',"ALTER TABLE boom_micstudio_music ADD COLUMN started_at INT UNSIGNED NOT NULL DEFAULT 0 AFTER started_by")
    );
    foreach($columns as $column){
        if(!micx_schema_table_exists($column[0])){$ready=false;return false;}
        if(!micx_schema_column_exists($column[0],$column[1])){
            $mysqli->query($column[2]);
            if(!micx_schema_column_exists($column[0],$column[1])){$ready=false;return false;}
        }
    }
    // Drop the legacy Mic Studio audit table if an earlier build created it. All action history belongs to CodyChat's native console.
    if(micx_schema_table_exists('boom_micstudio_audit')){
        if(!$mysqli->query("DROP TABLE boom_micstudio_audit") && micx_schema_table_exists('boom_micstudio_audit')){$ready=false;return false;}
    }
    return true;
}
function micx_default_global(){
    return array(
        'config_version' => 5, 'global_enabled' => true, 'service_enabled' => false, 'room_scope' => 'all',
        'show_on_enter' => true, 'speaker_join_enabled' => false, 'listener_join_enabled' => false, 'seat_limit' => 20, 'listener_limit' => 100,
        'max_upload_mb' => 20, 'music_audience' => 'members',
        'audio' => array('echoCancellation'=>true,'noiseSuppression'=>true,'autoGainControl'=>true,'profile'=>'balanced'),
        'visual' => array('top'=>55,'right'=>5,'miniRight'=>5,'width'=>460,'cardRadius'=>26,'seatSize'=>46,'controlSize'=>31,'blur'=>18,'opacity'=>88,'musicBarHeight'=>36,'pauseBannerHeight'=>34,'pulse_enabled'=>true,'pulse_strength'=>'low','pulse_speed'=>'slow','primary'=>'#4f46e5','violet'=>'#7c3aed','dark'=>'#18142c','blue'=>'#2563eb','accent'=>'#a855f7'),
        'texts' => array('title'=>'المايكات','listeners'=>'المستمعون','speakers'=>'المتصلون')
    );
}
function micx_global(){
    global $mysqli;
    if(!micx_schema_migrate()){
        $safe=micx_default_global();$safe['global_enabled']=false;$safe['service_enabled']=false;return $safe;
    }
    $r = $mysqli->query("SELECT config_json FROM boom_micstudio_settings WHERE id = 1 LIMIT 1");
    $base = micx_default_global();
    if($r && $r->num_rows){
        $row = $r->fetch_assoc(); $saved = json_decode($row['config_json'], true);
        if(is_array($saved)){
            $savedVersion=(int)($saved['config_version'] ?? 1);
            $base = array_replace_recursive($base, $saved);
            if($savedVersion < 4){
                // v1.0.3 keeps the floating panel anchored under the CodyChat top bar and preserves the compact pill alignment.
                $base['visual']['top']=55;
                $base['visual']['right']=5;
                $base['visual']['miniRight']=5;
                $base['visual']['musicBarHeight']=36;
                $base['visual']['pauseBannerHeight']=34;
                unset($base['visual']['bottom']);
                $base['config_version']=4;
                micx_save_global($base, 0);
            }
        }
    }
    if((int)($base['config_version'] ?? 1)<5){$base['config_version']=5;micx_save_global($base,0);}
    return $base;
}
function micx_save_global($cfg, $actor){
    global $mysqli;
    $json = micx_json($cfg); $stmt = $mysqli->prepare("INSERT INTO boom_micstudio_settings (id, config_json, updated_by, updated_at) VALUES (1,?,?,?) ON DUPLICATE KEY UPDATE config_json=VALUES(config_json), updated_by=VALUES(updated_by), updated_at=VALUES(updated_at)");
    if(!$stmt) return false;
    $now = time(); $stmt->bind_param('sii', $json, $actor, $now); $ok = $stmt->execute(); $stmt->close(); return $ok;
}
function micx_room_row($roomId){
    global $mysqli;
    $stmt = $mysqli->prepare("SELECT * FROM boom_micstudio_rooms WHERE room_id = ? LIMIT 1");
    if(!$stmt) return null;
    $stmt->bind_param('i', $roomId); $stmt->execute(); $res = $stmt->get_result(); $row = $res ? $res->fetch_assoc() : null; $stmt->close(); return $row;
}
function micx_room_enabled($roomId, $global, $row){
    if(empty($global['global_enabled'])) return false;
    if(is_array($row) && (int)$row['enabled'] === 1) return true;
    if(($global['room_scope'] ?? 'selected') === 'all' && (!is_array($row) || (int)$row['enabled'] !== 0)) return true;
    return false;
}
function micx_room_config($roomId, $global){
    $row = micx_room_row($roomId);
    $scopeAll = (($global['room_scope'] ?? 'selected') === 'all');
    return array(
        'enabled' => micx_room_enabled($roomId, $global, $row),
        'show_on_enter' => $row ? (bool)$row['show_on_enter'] : (bool)$global['show_on_enter'],
        'seat_limit' => max(1, min(100, (int)($row['seat_limit'] ?? $global['seat_limit']))),
        'listener_limit' => max(1, min(100, (int)($row['listener_limit'] ?? $global['listener_limit']))),
        'music_audience' => in_array(($row['music_audience'] ?? $global['music_audience'] ?? 'members'), array('all','listeners','members','speakers'), true) ? ($row['music_audience'] ?? $global['music_audience'] ?? 'members') : 'members',
        'row' => $row,
        'scope_all' => $scopeAll
    );
}
function micx_service(){
    static $service = null;
    if($service !== null) return $service;
    $path = __DIR__ . '/private_config.php';
    $service = file_exists($path) ? include $path : array();
    if(!is_array($service)) $service = array();
    $service = array(
        'url' => rtrim(trim($service['url'] ?? ''), '/'),
        'api_key' => trim($service['api_key'] ?? ''),
        'api_secret' => trim($service['api_secret'] ?? '')
    );
    $service['ready'] = (bool)(preg_match('/^wss:\/\/[A-Za-z0-9.-]+(?::[0-9]+)?$/i',$service['url']) && $service['api_key'] !== '' && $service['api_secret'] !== '');
    return $service;
}
function micx_uuid(){
    $b = random_bytes(16); $b[6] = chr((ord($b[6]) & 0x0f) | 0x40); $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    $h = bin2hex($b); return substr($h,0,8).'-'.substr($h,8,4).'-'.substr($h,12,4).'-'.substr($h,16,4).'-'.substr($h,20,12);
}
function micx_ensure_session($roomId){
    global $mysqli;
    $stmt = $mysqli->prepare("SELECT session_uuid, active FROM boom_micstudio_sessions WHERE room_id = ? LIMIT 1");
    if(!$stmt) return false;
    $stmt->bind_param('i',$roomId); $stmt->execute(); $res=$stmt->get_result(); $row=$res?$res->fetch_assoc():null; $stmt->close();
    if(!$row){
        $uuid=micx_uuid(); $now=time(); $ins=$mysqli->prepare("INSERT IGNORE INTO boom_micstudio_sessions (room_id, session_uuid, active, created_at, updated_at) VALUES (?,?,1,?,?)");
        if(!$ins) return false; $ins->bind_param('isii',$roomId,$uuid,$now,$now); $ins->execute(); $ins->close();
        $stmt=$mysqli->prepare("SELECT session_uuid, active FROM boom_micstudio_sessions WHERE room_id=? LIMIT 1"); $stmt->bind_param('i',$roomId); $stmt->execute(); $res=$stmt->get_result(); $row=$res?$res->fetch_assoc():null; $stmt->close();
    }
    if(!$row) return false;
    if(!(int)$row['active']){
        $uuid=micx_uuid(); $now=time(); $up=$mysqli->prepare("UPDATE boom_micstudio_sessions SET session_uuid=?, active=1, created_at=?, updated_at=? WHERE room_id=?");
        if(!$up) return false; $up->bind_param('siii',$uuid,$now,$now,$roomId); $up->execute(); $up->close();
        $row['session_uuid']=$uuid;
    }
    return $row['session_uuid'];
}
function micx_member($roomId, $session, $userId){
    global $mysqli;
    $stmt=$mysqli->prepare("SELECT * FROM boom_micstudio_members WHERE room_id=? AND session_uuid=? AND user_id=? LIMIT 1");
    if(!$stmt) return null; $stmt->bind_param('isi',$roomId,$session,$userId); $stmt->execute(); $r=$stmt->get_result(); $row=$r?$r->fetch_assoc():null; $stmt->close(); return $row;
}
function micx_can_edit_admin(){
    global $data;
    if(!function_exists('canManageAddons') || !canManageAddons()) return false;
    // Keep the platform's top administrator able to recover the add-on if a rank permission is misconfigured.
    return (int)($data['user_rank'] ?? 0) >= 100 || micx_can('can_edit_settings');
}
function micx_permissions($rank){
    global $mysqli,$data;
    $defaults=array(
        'can_view_window'=>true,'can_speak'=>false,'can_join_listeners'=>false,
        'can_pause_mic'=>false,'can_resume_mic'=>false,'can_moderate_mute'=>false,'can_moderate_unmute'=>false,
        'can_demote'=>false,'can_kick_speaker'=>false,'can_kick_listener'=>false,'can_restrict'=>false,'can_unrestrict'=>false,
        'can_upload_music'=>false,'can_play_music'=>false,
        'can_stop_music'=>false,'can_delete_music'=>false,'can_control_music'=>false,'can_grant_mute'=>false,
        'can_grant_kick'=>false,'can_grant_restrict'=>false,'can_edit_settings'=>false
    );
    if($rank>=100){
        foreach(array('can_speak','can_join_listeners','can_pause_mic','can_resume_mic','can_moderate_mute','can_moderate_unmute','can_demote','can_kick_speaker','can_kick_listener','can_restrict','can_unrestrict','can_upload_music','can_play_music','can_stop_music','can_delete_music','can_grant_mute','can_grant_kick','can_grant_restrict','can_edit_settings') as $k) $defaults[$k]=true;
    }
    $stmt=$mysqli->prepare("SELECT permissions_json FROM boom_micstudio_permissions WHERE rank_id=? LIMIT 1");
    if($stmt){$stmt->bind_param('i',$rank);$stmt->execute();$r=$stmt->get_result();if($r&&$r->num_rows){$x=json_decode($r->fetch_assoc()['permissions_json'],true);if(is_array($x)){$defaults=array_merge($defaults,$x);if(!array_key_exists('can_play_music',$x))$defaults['can_play_music']=!empty($x['can_control_music']);if(!array_key_exists('can_stop_music',$x))$defaults['can_stop_music']=!empty($x['can_control_music']);if(!array_key_exists('can_delete_music',$x))$defaults['can_delete_music']=!empty($x['can_control_music']);}}$stmt->close();}
    // A member may receive temporary moderation powers only while seated as a speaker.
    if(isset($data['user_id']) && (int)($data['user_rank'] ?? -1)===(int)$rank && (int)($data['user_roomid'] ?? 0)>0){
        $room=(int)$data['user_roomid'];
        $q=$mysqli->prepare("SELECT m.member_role,m.delegated_permissions_json FROM boom_micstudio_members m INNER JOIN boom_micstudio_sessions s ON s.session_uuid=m.session_uuid AND s.active=1 WHERE m.room_id=? AND m.user_id=? LIMIT 1");
        if($q){$uid=(int)$data['user_id'];$q->bind_param('ii',$room,$uid);$q->execute();$member=$q->get_result()->fetch_assoc();$q->close();if($member && $member['member_role']==='speaker'){$grant=json_decode((string)$member['delegated_permissions_json'],true);if(is_array($grant)){if(!empty($grant['mute'])){$defaults['can_moderate_mute']=true;$defaults['can_moderate_unmute']=true;}if(!empty($grant['kick'])){$defaults['can_kick_speaker']=true;$defaults['can_kick_listener']=true;}if(!empty($grant['restrict']))$defaults['can_restrict']=true;}}}
    }
    return $defaults;
}
function micx_can($permission, $rank = null){
    global $data;
    if($rank === null) $rank=(int)$data['user_rank'];
    $p=micx_permissions((int)$rank);return !empty($p[$permission]);
}
function micx_audit($roomId,$actor,$target,$action,$details=array(),$result='ok'){
    global $mysqli;
    // Human-visible action history is written only to CodyChat's native Admin Console.
    // Escape every dynamic value because CodyChat's boomConsole helper builds its INSERT internally.
    if(function_exists('boomConsole')){
        $labels=array('mic_pause_expired'=>'انتهاء الإيقاف المؤقت للمايك تلقائياً','mute'=>'كتم مايك','unmute'=>'إلغاء كتم مايك','demote'=>'إنزال متحدث إلى المستمعين','kick_speaker'=>'طرد من المايك','kick_listener'=>'طرد مستمع','remove'=>'إخراج من جلسة المايكات','restrict'=>'تقييد من المايكات','unrestrict'=>'إلغاء تقييد المايكات','pause_mic'=>'إيقاف المايك مؤقتاً','resume_mic'=>'استعادة المايك','join_speaker'=>'صعود إلى المايك','join_listener'=>'دخول المستمعين','leave'=>'الخروج من المايكات','music_upload'=>'رفع موسيقى','music_playing'=>'تشغيل الموسيقى','music_stopped'=>'إيقاف الموسيقى','music_delete'=>'حذف الموسيقى','save_room'=>'تعديل إعدادات روم المايكات','save_global'=>'تعديل إعدادات Mic Studio','save_permissions'=>'تعديل صلاحيات Mic Studio','save_seats'=>'تعديل إعدادات المقاعد','grant_member_permissions'=>'منح صلاحيات مايك مؤقتة');
        $label='Mic Studio · '.($labels[$action] ?? str_replace('_',' ',$action));
        if($result!=='ok') $label.=' · '.$result;
        $reason=trim((string)($details['reason'] ?? ''));
        $meta=$details; unset($meta['reason']);
        if($meta){ $metaText=micx_json($meta); $reason=trim($reason.($reason!==''?' | ':'').$metaText); }
        if(function_exists('mb_substr')) $reason=mb_substr($reason,0,240); else $reason=substr($reason,0,240);
        $escape=function($value) use ($mysqli){ return mysqli_real_escape_string($mysqli, htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')); };
        $payload=array('hunter'=>(int)$actor,'target'=>(int)$target,'room'=>(int)$roomId,'text'=>$escape($label),'reason'=>$escape($reason),'custom'=>$escape($action));
        @boomConsole('custom',$payload);
    }
}
function micx_livekit_jwt($identity,$name,$room,$canPublish,$canSubscribe=true,$roomAdmin=false,$roomCreate=false,$roomList=false){
    $cfg=micx_service(); if(!$cfg['ready']) return false;
    $now=time(); $head=array('alg'=>'HS256','typ'=>'JWT');
    $video=array();
    if($room!==''){
        $video=array('roomJoin'=>true,'room'=>$room,'canPublish'=>(bool)$canPublish,'canSubscribe'=>(bool)$canSubscribe,'canPublishData'=>false);
        if($canPublish) $video['canPublishSources']=array('microphone');
    }
    if($roomAdmin) $video['roomAdmin']=true;
    if($roomCreate) $video['roomCreate']=true;
    if($roomList) $video['roomList']=true;
    $payload=array(
        'iss'=>$cfg['api_key'], 'sub'=>$identity, 'name'=>function_exists('mb_substr')?mb_substr((string)$name,0,100):substr((string)$name,0,100),
        'nbf'=>$now-5, 'iat'=>$now, 'exp'=>$now+300, 'video'=>$video
    );
    $enc=function($v){ return rtrim(strtr(base64_encode(micx_json($v)),'+/','-_'),'='); };
    $body=$enc($head).'.'.$enc($payload);
    $sig=rtrim(strtr(base64_encode(hash_hmac('sha256',$body,$cfg['api_secret'],true)),'+/','-_'),'=');
    return $body.'.'.$sig;
}
function micx_livekit_request($room,$identity,$method='RemoveParticipant',$payloadExtra=array()){
    if(!is_string($room) || $room==='' || !is_string($identity) || $identity==='') return false;
    $payload=array_merge(array('room'=>$room,'identity'=>$identity),$payloadExtra);
    $result=micx_livekit_api_call($method,$payload,$room,false,false);
    if(!empty($result['ok'])) return true;
    // RemoveParticipant is idempotent for Mic Studio: if LiveKit confirms that
    // the participant is already absent, treat the requested disconnect as done.
    if($method==='RemoveParticipant'){
        $check=micx_livekit_api_call('ListParticipants',array('room'=>$room),$room,false,false);
        if(empty($check['ok'])) return false;
        foreach(($check['data']['participants'] ?? array()) as $participant){
            if((string)($participant['identity'] ?? '')===$identity) return false;
        }
        return true;
    }
    return false;
}
function micx_livekit_delete_room($room){
    if(!is_string($room) || $room==='') return false;
    $result=micx_livekit_api_call('DeleteRoom',array('room'=>$room),$room,false,true);
    if(!empty($result['ok'])) return true;
    // A missing room is already in the requested terminal state.
    $check=micx_livekit_api_call('ListRooms',array(),'',true,false);
    if(empty($check['ok'])) return false;
    foreach(($check['data']['rooms'] ?? array()) as $existing){
        if((string)($existing['name'] ?? '')===$room) return false;
    }
    return true;
}
function micx_livekit_api_call($method,$payload=array(),$room='',$roomList=false,$roomCreate=false){
    $cfg=micx_service();
    if(!$cfg['ready'] || !function_exists('curl_init')) return array('ok'=>false,'error'=>'تعذر استخدام cURL أو بيانات LiveKit غير مكتملة.');
    $token=micx_livekit_jwt('micstudio-admin-check','Mic Studio Health Check',$room,false,false,($room!==''),$roomCreate,$roomList);
    if(!$token) return array('ok'=>false,'error'=>'تعذر توقيع طلب LiveKit.');
    $url=preg_replace('/^wss:/i','https:',$cfg['url']);
    $url=preg_replace('/^ws:/i','http:',$url);
    $url=rtrim($url,'/').'/twirp/livekit.RoomService/'.$method;
    $ch=curl_init($url);
    curl_setopt_array($ch,array(
        CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>6,
        CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER=>array('Authorization: Bearer '.$token,'Content-Type: application/json'),
        CURLOPT_POSTFIELDS=>micx_json($payload)
    ));
    $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
    $json=is_string($raw)?json_decode($raw,true):null;
    return array('ok'=>($raw!==false && $code>=200 && $code<300 && is_array($json)),'status'=>$code,'data'=>is_array($json)?$json:array(),'error'=>$raw===false?$error:($code>=200 && $code<300?'':'رفض LiveKit طلب API.' ));
}
function micx_service_health(){
    $cfg=micx_service();
    $result=array('configured'=>(bool)$cfg['ready'],'endpoint_ready'=>false,'api_authenticated'=>false,'http_status'=>0,'active_rooms'=>0,'active_participants'=>0,'voice_rooms'=>0,'music_rooms'=>0,'checked_at'=>time(),'message'=>'');
    if(!$cfg['ready']){$result['message']='بيانات LiveKit غير مكتملة.';return $result;}
    if(!function_exists('curl_init')){$result['message']='امتداد cURL غير متاح في PHP.';return $result;}
    $url=preg_replace('/^wss:/i','https:',$cfg['url']);$url=preg_replace('/^ws:/i','http:',$url);$url=rtrim($url,'/').'/';
    $ch=curl_init($url);curl_setopt_array($ch,array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>5,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS));
    $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);
    $result['http_status']=$code;$result['endpoint_ready']=($raw!==false && $code===200);
    $api=micx_livekit_api_call('ListRooms',array(),'',true,false);
    $result['api_authenticated']=!empty($api['ok']);
    if(!empty($api['ok'])){
        $rooms=$api['data']['rooms'] ?? array();$result['active_rooms']=count($rooms);
        foreach($rooms as $room){
            $roomName=(string)($room['name'] ?? '');
            if(strpos($roomName,'micstudio-v-')===0)$result['voice_rooms']++;
            elseif(strpos($roomName,'micstudio-m-')===0)$result['music_rooms']++;
            $result['active_participants']+=(int)($room['numParticipants'] ?? $room['num_participants'] ?? 0);
        }
    }
    if(!$result['endpoint_ready'])$result['message']=$raw===false?('تعذر الوصول إلى عنوان LiveKit: '.$err):'وصل الطلب إلى LiveKit لكن فحص الجاهزية لم يرجع HTTP 200.';
    elseif(!$result['api_authenticated'])$result['message']='الخادم متاح، لكن مصادقة API فشلت. تحقق من تطابق المفتاح والسر.';
    else $result['message']='خادم LiveKit متاح ومصادقة API ناجحة.';
    return $result;
}
function micx_room_voice_name($session){ return 'micstudio-v-'.str_replace('-','',$session); }
function micx_room_music_name($session){ return 'micstudio-m-'.str_replace('-','',$session); }
function micx_mic_pause($roomId,$userId,$session=null){
    global $mysqli;
    $stmt=$mysqli->prepare("SELECT pause_type,reason,expires_at,was_muted,actor_id FROM boom_micstudio_mic_pauses WHERE room_id=? AND user_id=? LIMIT 1");
    if(!$stmt)return null;
    $stmt->bind_param('ii',$roomId,$userId);$stmt->execute();$res=$stmt->get_result();$pause=$res?$res->fetch_assoc():null;$stmt->close();
    if(!$pause)return null;
    if((int)$pause['expires_at']>0 && (int)$pause['expires_at']<=time()){
        $del=$mysqli->prepare("DELETE FROM boom_micstudio_mic_pauses WHERE room_id=? AND user_id=?");if($del){$del->bind_param('ii',$roomId,$userId);$del->execute();$del->close();}
        $restore=(int)$pause['was_muted'];
        $up=$mysqli->prepare("UPDATE boom_micstudio_members SET muted=?,updated_at=? WHERE room_id=? AND user_id=? AND member_role IN ('speaker','listener')");
        if($up){$now=time();$up->bind_param('iiii',$restore,$now,$roomId,$userId);$up->execute();$up->close();}
        micx_audit($roomId,0,$userId,'mic_pause_expired',array('type'=>$pause['pause_type'],'reason'=>$pause['reason']));
        return null;
    }
    return array('type'=>(string)$pause['pause_type'],'reason'=>(string)$pause['reason'],'expires_at'=>(int)$pause['expires_at'],'actor_id'=>(int)$pause['actor_id']);
}
function micx_ticket_for_member($roomId,$session,$member,$user){
    $svc=micx_service(); if(!$svc['ready']) return false;
    $pause=micx_mic_pause($roomId,(int)$user['user_id'],$session);
    if(!$pause){ $fresh=micx_member($roomId,$session,(int)$user['user_id']); if($fresh) $member=$fresh; }
    $voiceRoom=micx_room_voice_name($session); $speaker=($member['member_role']==='speaker' && !(int)$member['muted'] && !$pause);
    $token=micx_livekit_jwt('u'.(int)$user['user_id'],$user['user_name'],$voiceRoom,$speaker,true,false);
    if(!$token) return false;
    return array('url'=>$svc['url'],'token'=>$token,'room'=>$voiceRoom,'canPublish'=>$speaker,'canSubscribe'=>true);
}
function micx_music_allowed($audience,$member){
    if($audience==='all') return true;
    if(!$member) return false;
    if($audience==='listeners') return ($member['member_role'] ?? '')==='listener';
    if($audience==='speakers') return ($member['member_role'] ?? '')==='speaker';
    return in_array(($member['member_role'] ?? ''),array('speaker','listener'),true);
}
function micx_music_revoke_if_needed($roomId,$session,$userId,$nextMember){
    global $mysqli;
    $q=$mysqli->prepare("SELECT audience,status FROM boom_micstudio_music WHERE room_id=? AND session_uuid=? AND status='playing' ORDER BY id DESC LIMIT 1");
    if(!$q) return false;
    $q->bind_param('is',$roomId,$session);$q->execute();$song=$q->get_result()->fetch_assoc();$q->close();
    if(!$song || micx_music_allowed((string)$song['audience'],$nextMember)) return true;
    return micx_livekit_request(micx_room_music_name($session),'music-user-'.(int)$userId,'RemoveParticipant');
}
function micx_music_token($session,$user,$publish=false){
    $svc=micx_service(); if(!$svc['ready']) return false;
    $room=micx_room_music_name($session);
    $token=micx_livekit_jwt(($publish?'music-admin-':'music-user-').(int)$user['user_id'],$user['user_name'],$room,$publish,!$publish,false);
    return $token ? array('url'=>$svc['url'],'token'=>$token,'room'=>$room,'canPublish'=>(bool)$publish) : false;
}
function micx_cleanup_user_previous_rooms($userId,$currentRoom){
    global $mysqli;
    $userId=(int)$userId;$currentRoom=(int)$currentRoom;
    if($userId<1) return;
    $cleanSessions=array();
    $q=$mysqli->prepare("SELECT room_id,session_uuid FROM boom_micstudio_members WHERE user_id=? AND room_id<>?");
    if(!$q) return;
    $q->bind_param('ii',$userId,$currentRoom);$q->execute();$r=$q->get_result();
    while($r && $row=$r->fetch_assoc()){
        $oldSession=(string)$row['session_uuid'];
        $voiceRemoved=micx_livekit_request(micx_room_voice_name($oldSession),'u'.$userId,'RemoveParticipant');
        $musicRemoved=micx_livekit_request(micx_room_music_name($oldSession),'music-user-'.$userId,'RemoveParticipant');
        if($voiceRemoved && $musicRemoved) $cleanSessions[]=$oldSession;
    }
    $q->close();
    foreach($cleanSessions as $oldSession){
        $del=$mysqli->prepare("DELETE FROM boom_micstudio_members WHERE user_id=? AND session_uuid=?");
        if($del){$del->bind_param('is',$userId,$oldSession);$del->execute();$del->close();}
    }
}
function micx_cleanup_stale($roomId,$session){
    global $mysqli;
    // Do not discard membership state until the SFU confirms both channels are cleared.
    $q=$mysqli->prepare("SELECT m.user_id FROM boom_micstudio_members m LEFT JOIN boom_users u ON u.user_id=m.user_id WHERE m.room_id=? AND m.session_uuid=? AND (u.user_id IS NULL OR u.user_roomid<>?)");
    if(!$q) return;
    $q->bind_param('isi',$roomId,$session,$roomId);$q->execute();$r=$q->get_result();$cleanIds=array();
    while($r && $x=$r->fetch_assoc()){
        $staleId=(int)$x['user_id'];$voiceRemoved=micx_livekit_request(micx_room_voice_name($session),'u'.$staleId,'RemoveParticipant');
        $musicRemoved=micx_livekit_request(micx_room_music_name($session),'music-user-'.$staleId,'RemoveParticipant');
        if($voiceRemoved && $musicRemoved) $cleanIds[]=$staleId;
    }
    $q->close();
    if(!$cleanIds) return;
    $del=$mysqli->prepare("DELETE FROM boom_micstudio_members WHERE room_id=? AND session_uuid=? AND user_id=?");
    if(!$del) return;
    foreach($cleanIds as $staleId){$del->bind_param('isi',$roomId,$session,$staleId);$del->execute();}
    $del->close();
}
function micx_state($roomId){
    global $mysqli,$data;
    micx_cleanup_user_previous_rooms((int)$data['user_id'],(int)$roomId);
    if((int)$roomId<1) return micx_reply(true,array('active'=>false,'room_id'=>0));
    $global=micx_global(); $rc=micx_room_config($roomId,$global);
    if(!$rc['enabled']) return micx_reply(true,array('active'=>false,'room_id'=>$roomId,'global'=>$global));
    $session=micx_ensure_session($roomId); if(!$session) return micx_reply(false,array(),'تعذر إنشاء جلسة المايكات.');
    micx_cleanup_stale($roomId,$session);
    $expired=$mysqli->prepare("SELECT user_id FROM boom_micstudio_mic_pauses WHERE room_id=? AND expires_at>0 AND expires_at<=?");
    if($expired){$now=time();$expired->bind_param('ii',$roomId,$now);$expired->execute();$expiredRows=$expired->get_result();$expiredIds=array();while($expiredRows && $expiredRow=$expiredRows->fetch_assoc())$expiredIds[]=(int)$expiredRow['user_id'];$expired->close();foreach($expiredIds as $expiredUser) micx_mic_pause($roomId,$expiredUser,$session);}
    $q=$mysqli->prepare("SELECT m.user_id,m.member_role,m.seat_no,m.muted,m.delegated_permissions_json,u.user_name,u.user_tumb,u.user_rank,p.pause_type AS mic_pause_type,p.reason AS mic_pause_reason,p.expires_at AS mic_pause_until,(p.user_id IS NOT NULL) AS has_mic_pause FROM boom_micstudio_members m INNER JOIN boom_users u ON u.user_id=m.user_id LEFT JOIN boom_micstudio_mic_pauses p ON p.room_id=m.room_id AND p.user_id=m.user_id WHERE m.room_id=? AND m.session_uuid=? AND u.user_roomid=? ORDER BY m.member_role DESC, COALESCE(m.seat_no,999), m.joined_at ASC");
    $viewerPerms=micx_permissions((int)$data['user_rank']);
    $canViewDelegated=!empty($viewerPerms['can_grant_mute']) || !empty($viewerPerms['can_grant_kick']) || !empty($viewerPerms['can_grant_restrict']);
    $members=array(); if($q){ $q->bind_param('isi',$roomId,$session,$roomId); $q->execute(); $r=$q->get_result(); while($r && $row=$r->fetch_assoc()){ $members[]=array('id'=>(int)$row['user_id'],'name'=>$row['user_name'],'avatar'=>myAvatar($row['user_tumb']),'rank'=>(int)$row['user_rank'],'rankTitle'=>rankTitle((int)$row['user_rank']),'role'=>$row['member_role'],'seat'=>(int)$row['seat_no'],'muted'=>(bool)$row['muted'],'mic_paused'=>(bool)$row['has_mic_pause'],'mic_pause_type'=>(string)($row['mic_pause_type'] ?? ''),'mic_pause_reason'=>(string)($row['mic_pause_reason'] ?? ''),'mic_pause_until'=>(int)($row['mic_pause_until'] ?? 0),'delegated_permissions'=>$canViewDelegated && is_array(json_decode((string)$row['delegated_permissions_json'],true))?json_decode((string)$row['delegated_permissions_json'],true):array()); } $q->close(); }
    $seatRows=array();
    $seatQ=$mysqli->prepare("SELECT seat_no,enabled,locked,label,reserved_user_id,sort_order FROM boom_micstudio_seats WHERE room_id=? ORDER BY sort_order,seat_no");
    if($seatQ){ $seatQ->bind_param('i',$roomId); $seatQ->execute(); $r=$seatQ->get_result(); while($r && $s=$r->fetch_assoc()) $seatRows[(int)$s['seat_no']]=$s; $seatQ->close(); }
    $speakers=array_values(array_filter($members,function($m){return $m['role']==='speaker';}));
    $listeners=array_values(array_filter($members,function($m){return $m['role']==='listener';}));
    $me=micx_member($roomId,$session,(int)$data['user_id']);
    $perms=$viewerPerms;
    $global['voice_ready']=(!empty($global['service_enabled']) && micx_service()['ready']);
    $musicQ=$mysqli->prepare("SELECT m.id,m.file_name,m.audience,m.status,m.size_bytes,m.uploaded_by,up.user_name AS uploaded_by_name,m.started_by,st.user_name AS started_by_name FROM boom_micstudio_music m LEFT JOIN boom_users up ON up.user_id=m.uploaded_by LEFT JOIN boom_users st ON st.user_id=m.started_by WHERE m.room_id=? AND m.session_uuid=? ORDER BY m.id DESC LIMIT 1");
    $music=null; if($musicQ){$musicQ->bind_param('is',$roomId,$session);$musicQ->execute();$r=$musicQ->get_result();$music=$r?$r->fetch_assoc():null;$musicQ->close();}

    // A rank that cannot see the mic UI may still receive room-wide music only.
    // Revoke its voice participant and membership, but do not create a mic UI or expose room rosters.
    if(empty($perms['can_view_window'])){
        if($me){
            $voiceRemoved=micx_livekit_request(micx_room_voice_name($session),'u'.(int)$data['user_id'],'RemoveParticipant');
            $musicRemoved=micx_music_revoke_if_needed($roomId,$session,(int)$data['user_id'],null);
            if($voiceRemoved && $musicRemoved){
                $drop=$mysqli->prepare("DELETE FROM boom_micstudio_members WHERE room_id=? AND session_uuid=? AND user_id=?");
                if($drop){$drop->bind_param('isi',$roomId,$session,$data['user_id']);$drop->execute();$drop->close();}
            }
        }
        $musicAllowed=($music && $music['status']==='playing' && $music['audience']==='all');
        return micx_reply(true,array('active'=>true,'hidden_by_permission'=>true,'room_id'=>$roomId,'session'=>$session,'global'=>$global,'config'=>$rc,'music'=>$music,'music_allowed'=>$musicAllowed,'service_ready'=>$global['voice_ready']));
    }

    $myPause=micx_mic_pause($roomId,(int)$data['user_id'],$session);
    if(!$myPause && $me) $me=micx_member($roomId,$session,(int)$data['user_id']);
    $musicAllowed=($music && $music['status']==='playing' && micx_music_allowed($music['audience'],$me));
    return micx_reply(true,array('active'=>true,'hidden_by_permission'=>false,'room_id'=>$roomId,'session'=>$session,'config'=>$rc,'global'=>$global,'members'=>$members,'speakers'=>$speakers,'listeners'=>$listeners,'me'=>$me?array('role'=>$me['member_role'],'seat'=>(int)$me['seat_no'],'muted'=>(bool)$me['muted'],'mic_pause'=>$myPause,'delegated_permissions'=>is_array(json_decode((string)($me['delegated_permissions_json'] ?? ''),true))?json_decode((string)$me['delegated_permissions_json'],true):array()):null,'permissions'=>$perms,'seats'=>$seatRows,'music'=>$music,'music_allowed'=>$musicAllowed,'service_ready'=>$global['voice_ready']));
}
function micx_require_room(){
    global $data;
    $roomId=(int)$data['user_roomid']; if($roomId<1) return array(false,0,null,null,null);
    $global=micx_global(); $row=micx_room_row($roomId); $rc=micx_room_config($roomId,$global);
    if(!$rc['enabled']) return array(false,$roomId,$global,$rc,null);
    $session=micx_ensure_session($roomId); return array((bool)$session,$roomId,$global,$rc,$session);
}
function micx_current_room_user($id,$roomId){
    global $mysqli;
    $stmt=$mysqli->prepare("SELECT user_id,user_name,user_tumb,user_rank,user_roomid FROM boom_users WHERE user_id=? AND user_roomid=? AND user_bot=0 LIMIT 1");
    if(!$stmt) return null; $stmt->bind_param('ii',$id,$roomId); $stmt->execute(); $r=$stmt->get_result(); $row=$r?$r->fetch_assoc():null; $stmt->close(); return $row;
}
function micx_is_restricted($roomId,$userId){
    global $mysqli;
    $stmt=$mysqli->prepare("SELECT expires_at FROM boom_micstudio_restrictions WHERE room_id=? AND user_id=? LIMIT 1");
    if(!$stmt) return false; $stmt->bind_param('ii',$roomId,$userId); $stmt->execute(); $r=$stmt->get_result(); $row=$r?$r->fetch_assoc():null; $stmt->close();
    if(!$row) return false; if((int)$row['expires_at']>0 && (int)$row['expires_at']<time()){ $d=$mysqli->prepare("DELETE FROM boom_micstudio_restrictions WHERE room_id=? AND user_id=?"); if($d){$d->bind_param('ii',$roomId,$userId);$d->execute();$d->close();} return false; } return true;
}
function micx_check_target($targetId,$roomId,$permission){
    global $data;
    if(!micx_can($permission)) return array(false,null,'ليست لديك صلاحية تنفيذ هذا الإجراء.');
    $target=micx_current_room_user($targetId,$roomId); if(!$target) return array(false,null,'العضو لم يعد موجوداً في هذا الروم.');
    if((int)$target['user_id']===(int)$data['user_id']) return array(false,null,'لا يمكن تنفيذ هذا الإجراء على حسابك من هذه القائمة.');
    if((int)$target['user_rank'] >= (int)$data['user_rank']) return array(false,null,'لا يمكن تنفيذ الإجراء على رتبة مساوية أو أعلى من رتبتك.');
    return array(true,$target,'');
}
function micx_config_validate($input,$current){
    $out=$current;
    foreach(array('global_enabled','service_enabled','show_on_enter','speaker_join_enabled','listener_join_enabled') as $k){ if(array_key_exists($k,$input)) $out[$k]=(bool)$input[$k]; }
    if(isset($input['room_scope']) && in_array($input['room_scope'],array('all','selected'),true)) $out['room_scope']=$input['room_scope'];
    foreach(array('seat_limit'=>array(1,100),'listener_limit'=>array(1,100),'max_upload_mb'=>array(1,100)) as $k=>$range){ if(isset($input[$k])) $out[$k]=max($range[0],min($range[1],(int)$input[$k])); }
    if(isset($input['music_audience']) && in_array($input['music_audience'],array('all','listeners','members','speakers'),true)) $out['music_audience']=$input['music_audience'];
    if(isset($input['audio']) && is_array($input['audio'])){
        foreach(array('echoCancellation','noiseSuppression','autoGainControl') as $k) if(isset($input['audio'][$k])) $out['audio'][$k]=(bool)$input['audio'][$k];
        if(isset($input['audio']['profile']) && in_array($input['audio']['profile'],array('high','balanced','adaptive'),true)) $out['audio']['profile']=$input['audio']['profile'];
    }
    if(isset($input['visual']) && is_array($input['visual'])){
        $v=$input['visual'];
        foreach(array('top'=>array(50,500),'right'=>array(0,1000),'miniRight'=>array(0,1000),'width'=>array(260,520),'cardRadius'=>array(8,44),'seatSize'=>array(32,64),'controlSize'=>array(24,44),'blur'=>array(0,30),'opacity'=>array(30,100),'musicBarHeight'=>array(28,70),'pauseBannerHeight'=>array(28,70)) as $k=>$range){ if(isset($v[$k])) $out['visual'][$k]=max($range[0],min($range[1],(int)$v[$k])); }
        if(array_key_exists('pulse_enabled',$v)) $out['visual']['pulse_enabled']=(bool)$v['pulse_enabled'];
        if(isset($v['pulse_strength']) && in_array($v['pulse_strength'],array('low','strong'),true)) $out['visual']['pulse_strength']=$v['pulse_strength'];
        if(isset($v['pulse_speed']) && in_array($v['pulse_speed'],array('slow','normal','fast'),true)) $out['visual']['pulse_speed']=$v['pulse_speed'];
        foreach(array('primary','violet','dark','blue','accent') as $k){ if(isset($v[$k]) && preg_match('/^#[0-9a-fA-F]{6}$/',$v[$k])) $out['visual'][$k]=$v[$k]; }
    }
    if(isset($input['texts']) && is_array($input['texts'])){
        foreach(array('title','listeners','speakers') as $k){ if(isset($input['texts'][$k])){$value=trim(strip_tags((string)$input['texts'][$k]));$out['texts'][$k]=function_exists('mb_substr')?mb_substr($value,0,40):substr($value,0,40);} }
    }
    return $out;
}
?>
