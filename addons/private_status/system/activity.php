<?php
$load_addons='private_status';
require(__DIR__.'/../../../system/config_session.php');
require_once __DIR__.'/addons_function.php';
if(!isset($data['user_id']) || !isset($mysqli) || !($mysqli instanceof mysqli)){ die(); }
$settings=psGetSettings();
if(!$settings['enabled']){ die(); }
session_write_close();
header('Content-Type: application/json; charset=utf-8');

function psReply($payload){ echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); die(); }
function psIds($field,$max=100){
    if(!isset($_POST[$field])) return array();
    $ids=array();
    foreach(explode(',',(string)$_POST[$field]) as $raw){
        $raw=trim($raw);
        if($raw!=='' && ctype_digit($raw)){
            $id=(int)$raw; if($id>0) $ids[$id]=$id;
        }
        if(count($ids)>=$max) break;
    }
    return array_values($ids);
}
function psAllowed($rank,$min){ return (int)$rank >= (int)$min; }
function psReactionSummary($ids,$viewer,$target){
    global $mysqli;
    $out=array();
    $ids=array_values(array_unique(array_filter(array_map('intval',(array)$ids),function($id){ return $id>0; })));
    if(empty($ids) || (int)$target<1) return $out;
    // Include empty lists for messages without reactions so a removed reaction is cleared
    // on the other participant's screen during the next poll.
    foreach($ids as $emptyId) $out[(int)$emptyId]=array();
    $idList=implode(',',$ids); $viewer=(int)$viewer; $target=(int)$target; $conversationId=min($viewer,$target);
    $sql="SELECT r.message_id,r.reaction_key,o.label,o.emoji,o.image_path,COUNT(*) AS total,SUM(CASE WHEN r.user_id='{$viewer}' THEN 1 ELSE 0 END) AS mine
          FROM boom_private_status_reactions r
          INNER JOIN boom_private_status_reaction_options o ON o.reaction_key=r.reaction_key
          INNER JOIN boom_private p ON p.id=r.message_id
          WHERE r.message_id IN ({$idList}) AND r.target_id='{$conversationId}' AND o.enabled=1 AND o.source='gallery' AND o.image_path<>''
            AND ((p.hunter='{$viewer}' AND p.target='{$target}') OR (p.hunter='{$target}' AND p.target='{$viewer}'))
          GROUP BY r.message_id,r.reaction_key,o.label,o.emoji,o.image_path
          ORDER BY total DESC,o.sort_order ASC";
    $q=$mysqli->query($sql);
    if($q){ while($r=$q->fetch_assoc()){
        $mid=(int)$r['message_id'];
        if(!isset($out[$mid])) $out[$mid]=array();
        $out[$mid][]=array('key'=>$r['reaction_key'],'label'=>$r['label'],'emoji'=>$r['emoji'],
            'src'=>$r['image_path']!==''?psReactionOptionUrl($r['image_path']):'',
            'count'=>(int)$r['total'],'mine'=>(int)$r['mine']>0?1:0);
    }}
    return $out;
}
function psCanSeePresence($targetId,$settings){
    global $mysqli,$data;
    if(!psAllowed($data['user_rank'],$settings['presence_min_rank'])) return false;
    if($settings['presence_scope']==='friends'){
        $viewer=(int)$data['user_id']; $targetId=(int)$targetId;
        $friend=$mysqli->query("SELECT 1 FROM boom_friends WHERE ((hunter='{$viewer}' AND target='{$targetId}') OR (hunter='{$targetId}' AND target='{$viewer}')) AND fstatus=3 LIMIT 1");
        if(!$friend || $friend->num_rows<1) return false;
    }
    return true;
}
function psFormatLastSeen($stamp,$timezone,$english=false){
    $stamp=(int)$stamp;
    try { $tz=new DateTimeZone((string)$timezone); }
    catch(Exception $e) { $tz=new DateTimeZone(date_default_timezone_get()); }
    $when=new DateTime('@'.$stamp); $when->setTimezone($tz);
    $now=new DateTime('now',$tz); $age=max(0,$now->getTimestamp()-$stamp);
    $clock=$when->format('h:i'); $period=$when->format('A');
    if($english){
        if($age<86400) return 'Last seen at '.$when->format('h:i A');
        return 'Last seen '.$when->format('d/m/Y').' - '.$when->format('h:i A');
    }
    $periodAr=$period==='AM'?'صباحًا':'مساءً';
    if($age<86400) return 'آخر ظهور منذ '.$clock.' '.$periodAr;
    return 'آخر ظهور '.$when->format('d/m/Y').' - '.$clock.' '.$periodAr;
}
function psPresence($targetId,$settings){
    global $mysqli,$data;
    $empty=array('visible'=>0,'state'=>'','text'=>'');
    $targetId=(int)$targetId;
    if($targetId<1 || $targetId===(int)$data['user_id'] || (!$settings['online_enabled'] && !$settings['last_seen_enabled'])) return $empty;
    if(!psCanSeePresence($targetId,$settings)) return $empty;
    $privacy=psEffectivePrivacy($targetId,$settings);
    if($privacy['hide_presence']) return $empty;
    $query=$mysqli->query("SELECT user_id,last_action,user_status,user_ghost,user_bot,user_timezone FROM boom_users WHERE user_id='{$targetId}' LIMIT 1");
    if(!$query || !$query->num_rows) return $empty;
    $peer=$query->fetch_assoc();
    if(((int)$peer['user_status']===99 || (int)$peer['user_ghost']>time()) && !canViewInvisible()) return $empty;
    $online=((int)$peer['last_action']>=getDelay() || (int)$peer['user_bot']===1);
    if($online && $settings['online_enabled']) return array('visible'=>1,'state'=>'online','text'=>(isset($data['user_language']) && $data['user_language']==='English')?'Online now':'متصل الآن');
    if(!$online && $settings['last_seen_enabled'] && (int)$peer['last_action']>0){
        $english=isset($data['user_language']) && $data['user_language']==='English';
        return array('visible'=>1,'state'=>'last_seen','text'=>psFormatLastSeen((int)$peer['last_action'],$peer['user_timezone'],$english));
    }
    return $empty;
}

function psCanChangePrivacy($key,$settings,$rank){
    $map=array('hide_presence'=>'privacy_presence','hide_typing'=>'privacy_typing','hide_receipts'=>'privacy_receipts');
    $rankMap=array('hide_presence'=>'privacy_presence_min_rank','hide_typing'=>'privacy_typing_min_rank','hide_receipts'=>'privacy_receipts_min_rank');
    return isset($map[$key]) && !empty($settings[$map[$key]]) && psAllowed($rank,$settings[$rankMap[$key]]);
}
function psEffectivePrivacy($userId,$settings){
    global $mysqli;
    $privacy=psGetPrivacy((int)$userId);
    $userId=(int)$userId;
    if($userId<1) return array('hide_presence'=>0,'hide_typing'=>0,'hide_receipts'=>0);
    $q=$mysqli->query("SELECT user_rank FROM boom_users WHERE user_id='{$userId}' LIMIT 1");
    if(!$q || !$q->num_rows) return array('hide_presence'=>0,'hide_typing'=>0,'hide_receipts'=>0);
    $rank=(int)$q->fetch_assoc()['user_rank'];
    foreach(array('hide_presence'=>'presence','hide_typing'=>'typing','hide_receipts'=>'receipts') as $key=>$suffix){
        $enabledKey='privacy_'.$suffix;
        $rankKey='privacy_'.$suffix.'_min_rank';
        if(empty($settings[$enabledKey]) || !psAllowed($rank,$settings[$rankKey])) $privacy[$key]=0;
    }
    return $privacy;
}

$viewer=(int)$data['user_id'];
$action=isset($_POST['ps_action'])?(string)$_POST['ps_action']:'';
$target=isset($_POST['target'])?(int)$_POST['target']:0;

if($action==='message_context'){
    $messageId=(int)($_POST['message_id']??0);
    $fromNotification=((int)($_POST['from_notification']??0)===1);
    if($target<1 || $target===$viewer || $messageId<1) psReply(array('ok'=>0,'error'=>'invalid'));
    if(!$fromNotification && !psCanJumpToQuote((int)$data['user_rank'])) psReply(array('ok'=>0,'error'=>'permission'));
    $peer=userRelationDetails($target);
    if(empty($peer) || !canSendPrivate($peer)) psReply(array('ok'=>0,'error'=>'permission'));
    $belongs=$mysqli->prepare("SELECT id,hunter,target FROM boom_private WHERE id=? AND ((hunter=? AND target=?) OR (hunter=? AND target=?)) LIMIT 1");
    if(!$belongs) psReply(array('ok'=>0,'error'=>'db'));
    $belongs->bind_param('iiiii',$messageId,$viewer,$target,$target,$viewer); $belongs->execute(); $res=$belongs->get_result();
    if(!$res || !$res->num_rows){ $belongs->close(); psReply(array('ok'=>0,'error'=>'not_found')); }
    $messageRow=$res->fetch_assoc(); $belongs->close();
    if($fromNotification){
        // Notification links are allowed only for a message authored by this user
        // and carrying a reaction from the conversation partner.
        if((int)$messageRow['hunter']!==$viewer) psReply(array('ok'=>0,'error'=>'permission'));
        $reactionCheck=$mysqli->prepare("SELECT reaction_id FROM boom_private_status_reactions WHERE message_id=? AND user_id=? LIMIT 1");
        if(!$reactionCheck) psReply(array('ok'=>0,'error'=>'db'));
        $reactionCheck->bind_param('ii',$messageId,$target); $reactionCheck->execute(); $reactionResult=$reactionCheck->get_result();
        $hasReaction=$reactionResult && $reactionResult->num_rows>0; $reactionCheck->close();
        if(!$hasReaction) psReply(array('ok'=>0,'error'=>'permission'));
    }
    $ids=array();
    $before=$mysqli->prepare("SELECT id FROM boom_private WHERE id<? AND ((hunter=? AND target=?) OR (hunter=? AND target=?)) ORDER BY id DESC LIMIT 5");
    if($before){ $before->bind_param('iiiii',$messageId,$viewer,$target,$target,$viewer); $before->execute(); $r=$before->get_result(); if($r) while($row=$r->fetch_assoc()) $ids[]=(int)$row['id']; $before->close(); }
    $ids=array_reverse($ids); $ids[]=$messageId;
    $after=$mysqli->prepare("SELECT id FROM boom_private WHERE id>? AND ((hunter=? AND target=?) OR (hunter=? AND target=?)) ORDER BY id ASC LIMIT 5");
    if($after){ $after->bind_param('iiiii',$messageId,$viewer,$target,$target,$viewer); $after->execute(); $r=$after->get_result(); if($r) while($row=$r->fetch_assoc()) $ids[]=(int)$row['id']; $after->close(); }
    $unique=array_values(array_unique($ids)); $idList=implode(',',array_map('intval',$unique));
    if($idList==='') psReply(array('ok'=>0,'error'=>'not_found'));
    $query=$mysqli->query("SELECT p.*,u.user_id,u.user_name,u.user_color,u.bccolor,u.user_tumb,u.user_bot FROM boom_private p LEFT JOIN boom_users u ON u.user_id=p.hunter WHERE p.id IN ({$idList}) ORDER BY p.id ASC");
    $logs=$query?$query->fetch_all(MYSQLI_ASSOC):array();
    psReply(array('ok'=>1,'message_id'=>$messageId,'messages'=>exportPrivateLogs($logs)));
}

if($action==='privacy_save'){
    $old=psGetPrivacy($viewer); $next=$old;
    foreach(array('hide_presence','hide_typing','hide_receipts') as $key){
        if(psCanChangePrivacy($key,$settings,$data['user_rank']) && isset($_POST[$key])){
            $next[$key]=((int)$_POST[$key]===1)?1:0;
        }
    }
    $stmt=$mysqli->prepare("INSERT INTO boom_private_status_privacy (user_id,hide_presence,hide_typing,hide_receipts,updated_at) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE hide_presence=VALUES(hide_presence),hide_typing=VALUES(hide_typing),hide_receipts=VALUES(hide_receipts),updated_at=VALUES(updated_at)");
    if(!$stmt) psReply(array('ok'=>0,'error'=>'db'));
    $now=time();
    $privacyUpdated=((int)$old['hide_receipts'] !== (int)$next['hide_receipts']) ? $now : (int)$old['updated_at'];
    $stmt->bind_param('iiiii',$viewer,$next['hide_presence'],$next['hide_typing'],$next['hide_receipts'],$privacyUpdated);
    $ok=$stmt->execute(); $stmt->close();
    $next['updated_at']=$privacyUpdated;
    if($ok && $next['hide_typing']) $mysqli->query("DELETE FROM boom_private_typing WHERE user_id='{$viewer}'");
    psReply(array('ok'=>$ok?1:0,'privacy'=>$next));
}

if($action==='react'){
    if(!psCanUseReactions((int)$data['user_rank']) || $target<1 || $target===$viewer){
        psReply(array('ok'=>0,'error'=>'permission'));
    }
    $messageId=isset($_POST['message_id'])?(int)$_POST['message_id']:0;
    $reactionKey=isset($_POST['reaction_key'])?(string)$_POST['reaction_key']:'';
    if($messageId<1 || !preg_match('/\A[a-zA-Z0-9_]{3,64}\z/',$reactionKey)) psReply(array('ok'=>0,'error'=>'invalid'));
    $peer=userRelationDetails($target);
    if(empty($peer) || !canSendPrivate($peer)) psReply(array('ok'=>0,'error'=>'permission'));
    $msgCheck=$mysqli->prepare("SELECT id,hunter,target FROM boom_private WHERE id=? AND ((hunter=? AND target=?) OR (hunter=? AND target=?)) LIMIT 1");
    if(!$msgCheck) psReply(array('ok'=>0,'error'=>'db'));
    $msgCheck->bind_param('iiiii',$messageId,$viewer,$target,$target,$viewer); $msgCheck->execute(); $msgFound=$msgCheck->get_result();
    if(!$msgFound || !$msgFound->num_rows){ $msgCheck->close(); psReply(array('ok'=>0,'error'=>'not_found')); }
    $messageRow=$msgFound->fetch_assoc(); $messageAuthor=(int)$messageRow['hunter'];
    $msgCheck->close();
    $conversationId=min($viewer,$target);
    $opt=$mysqli->prepare("SELECT reaction_key FROM boom_private_status_reaction_options WHERE reaction_key=? AND enabled=1 AND source='gallery' AND image_path<>'' LIMIT 1");
    if(!$opt) psReply(array('ok'=>0,'error'=>'db'));
    $opt->bind_param('s',$reactionKey); $opt->execute(); $optFound=$opt->get_result();
    if(!$optFound || !$optFound->num_rows){ $opt->close(); psReply(array('ok'=>0,'error'=>'invalid_reaction')); }
    $opt->close();
    $existing=$mysqli->prepare("SELECT reaction_key FROM boom_private_status_reactions WHERE message_id=? AND user_id=? LIMIT 1");
    if(!$existing) psReply(array('ok'=>0,'error'=>'db'));
    $existing->bind_param('ii',$messageId,$viewer); $existing->execute(); $existingResult=$existing->get_result();
    $oldKey=''; if($existingResult && $existingResult->num_rows) $oldKey=(string)$existingResult->fetch_assoc()['reaction_key'];
    $existing->close();
    $appliedReaction=false;
    if($oldKey===$reactionKey){
        $change=$mysqli->prepare("DELETE FROM boom_private_status_reactions WHERE message_id=? AND user_id=? LIMIT 1");
        if(!$change) psReply(array('ok'=>0,'error'=>'db'));
        $change->bind_param('ii',$messageId,$viewer); $ok=$change->execute(); $change->close();
    }
    else {
        $now=time();
        $change=$mysqli->prepare("INSERT INTO boom_private_status_reactions (message_id,user_id,target_id,reaction_key,created_at) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE target_id=VALUES(target_id),reaction_key=VALUES(reaction_key),created_at=VALUES(created_at)");
        if(!$change) psReply(array('ok'=>0,'error'=>'db'));
        $change->bind_param('iiisi',$messageId,$viewer,$conversationId,$reactionKey,$now); $ok=$change->execute(); $change->close(); $appliedReaction=true;
    }
    if(!$ok) psReply(array('ok'=>0,'error'=>'db'));
    if($appliedReaction && $messageAuthor>0 && $messageAuthor!==$viewer && function_exists('boomNotify')){
        $language=''; $authorQuery=$mysqli->query("SELECT user_language FROM boom_users WHERE user_id='{$messageAuthor}' LIMIT 1");
        if($authorQuery && $authorQuery->num_rows) $language=(string)$authorQuery->fetch_assoc()['user_language'];
        $notice=$language==='English'?'Someone reacted to your private message.':'تفاعل أحد الأعضاء مع رسالتك الخاصة.';
        boomNotify('custom',array('hunter'=>$viewer,'target'=>$messageAuthor,'source'=>'private','sourceid'=>$messageId,'custom'=>$notice,'icon'=>'mail','class'=>'ps-open-private-message','data'=>$viewer.':'.$messageId));
    }
    $summary=psReactionSummary(array($messageId),$viewer,$target);
    psReply(array('ok'=>1,'message_id'=>$messageId,'reactions'=>isset($summary[$messageId])?$summary[$messageId]:array()));
}

if($action==='edit'){
    $messageId=isset($_POST['message_id'])?(int)$_POST['message_id']:0;
    $raw=isset($_POST['content'])?(string)$_POST['content']:'';
    $raw=trim($raw);
    if($messageId<1 || $target<1 || $target===$viewer || !psAllowed($data['user_rank'],$settings['edit_min_rank']) || $raw==='') psReply(array('ok'=>0,'error'=>'permission'));
    if(isTooLong($raw,$setting['max_private'])) psReply(array('ok'=>0,'error'=>'length'));
    $peer=userRelationDetails($target);
    if(empty($peer) || !canSendPrivate($peer)) psReply(array('ok'=>0,'error'=>'permission'));
    $lookup=$mysqli->prepare("SELECT id,time,file FROM boom_private WHERE id=? AND hunter=? AND target=? LIMIT 1");
    if(!$lookup) psReply(array('ok'=>0,'error'=>'db'));
    $lookup->bind_param('iii',$messageId,$viewer,$target); $lookup->execute(); $found=$lookup->get_result();
    if(!$found || !$found->num_rows){ $lookup->close(); psReply(array('ok'=>0,'error'=>'not_found')); }
    $msg=$found->fetch_assoc(); $lookup->close();
    if((int)$msg['file']!==0) psReply(array('ok'=>0,'error'=>'file_message'));
    if((int)$settings['edit_minutes']>0 && (int)$msg['time'] < time()-((int)$settings['edit_minutes']*60)) psReply(array('ok'=>0,'error'=>'expired'));
    $content=escape($raw); $content=wordFilter($content); $content=textFilter($content);
    if(trim(strip_tags($content))==='') psReply(array('ok'=>0,'error'=>'empty'));
    $update=$mysqli->prepare("UPDATE boom_private SET message=? WHERE id=? AND hunter=? AND target=? AND file=0");
    if(!$update) psReply(array('ok'=>0,'error'=>'db'));
    $update->bind_param('siii',$content,$messageId,$viewer,$target); $ok=$update->execute(); $update->close();
    if(!$ok) psReply(array('ok'=>0,'error'=>'db'));
    $now=time();
    $meta=$mysqli->prepare("INSERT INTO boom_private_status_edits (message_id,editor_id,edited_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE editor_id=VALUES(editor_id),edited_at=VALUES(edited_at)");
    if($meta){ $meta->bind_param('iii',$messageId,$viewer,$now); $meta->execute(); $meta->close(); }
    if(function_exists('redisUpdatePrivateQuote')) redisUpdatePrivateQuote($messageId);
    $log=getPrivateLog($messageId);
    psReply(array('ok'=>1,'message_id'=>$messageId,'html'=>!empty($log)?processPrivateMessage($log):htmlspecialchars($raw,ENT_QUOTES,'UTF-8'),'edited_at'=>$now));
}

if($action==='report'){
    $messageId=isset($_POST['message_id'])?(int)$_POST['message_id']:0;
    $reason=isset($_POST['reason'])?(int)$_POST['reason']:0;
    if($messageId<1 || !psAllowed($data['user_rank'],$settings['report_min_rank']) || !canSendReport() || !validReport($reason)) psReply(array('ok'=>0,'error'=>'permission'));
    $lookup=$mysqli->prepare("SELECT id,hunter,target FROM boom_private WHERE id=? AND hunter=? AND target=? LIMIT 1");
    if(!$lookup) psReply(array('ok'=>0,'error'=>'db'));
    $lookup->bind_param('iii',$messageId,$target,$viewer); $lookup->execute(); $found=$lookup->get_result();
    if(!$found || !$found->num_rows){ $lookup->close(); psReply(array('ok'=>0,'error'=>'not_found')); }
    $msg=$found->fetch_assoc(); $lookup->close();
    if((int)$msg['hunter']===$viewer) psReply(array('ok'=>0,'error'=>'own_message'));
    $reportedUser=(int)$msg['hunter'];
    $check=$mysqli->prepare("SELECT report_id FROM boom_report WHERE report_user=? AND report_post=? AND report_type=3 LIMIT 1");
    if(!$check) psReply(array('ok'=>0,'error'=>'db'));
    $check->bind_param('ii',$viewer,$messageId); $check->execute(); $existing=$check->get_result();
    if($existing && $existing->num_rows){ $check->close(); psReply(array('ok'=>1,'already'=>1)); }
    $check->close();
    $date=time(); $room=0; $type=3; $reasonText=(string)$reason;
    $insert=$mysqli->prepare("INSERT INTO boom_report (report_type,report_user,report_target,report_post,report_reason,report_date,report_room) VALUES (?,?,?,?,?,?,?)");
    if(!$insert) psReply(array('ok'=>0,'error'=>'db'));
    $insert->bind_param('iiiisii',$type,$viewer,$reportedUser,$messageId,$reasonText,$date,$room);
    $ok=$insert->execute(); $insert->close();
    if($ok) updateStaffNotify();
    psReply(array('ok'=>$ok?1:0));
}

if($action==='typing' || $action==='typing_stop'){
    if(!$settings['typing_enabled'] || $target<1 || $target===$viewer) psReply(array('ok'=>0));
    $myPrivacy=psEffectivePrivacy($viewer,$settings);
    if($myPrivacy['hide_typing']){
        $mysqli->query("DELETE FROM boom_private_typing WHERE user_id='{$viewer}' AND target_id='{$target}'");
        psReply(array('ok'=>0));
    }
    if($action==='typing_stop'){
        $mysqli->query("DELETE FROM boom_private_typing WHERE user_id='{$viewer}' AND target_id='{$target}'");
        psReply(array('ok'=>1));
    }
    $peer=userRelationDetails($target);
    if(empty($peer) || !canSendPrivate($peer)){
        $mysqli->query("DELETE FROM boom_private_typing WHERE user_id='{$viewer}' AND target_id='{$target}'");
        psReply(array('ok'=>0));
    }
    $now=time();
    $stmt=$mysqli->prepare("INSERT INTO boom_private_typing (user_id,target_id,updated_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE updated_at=VALUES(updated_at)");
    if($stmt){ $stmt->bind_param('iii',$viewer,$target,$now); $stmt->execute(); $stmt->close(); }
    $mysqli->query("DELETE FROM boom_private_typing WHERE updated_at < '".($now-45)."'");
    psReply(array('ok'=>1));
}

if($action!=='pulse') psReply(array('ok'=>0));

$targetValid=false;
if($target>0 && $target!==$viewer){
    $peer=userRelationDetails($target);
    $targetValid=(!empty($peer) && canSendPrivate($peer));
}

// A live session confirms message delivery; a conversation open in the foreground confirms reading.
if($settings['receipts_enabled']){
    $systemId=isset($setting['system_id'])?(int)$setting['system_id']:0;
    $mysqli->query("UPDATE boom_private SET status=1 WHERE target='{$viewer}' AND hunter!='{$systemId}' AND status=0");
}
$readOpen=isset($_POST['read_open'])?(int)$_POST['read_open']:0;
$myPrivacy=psEffectivePrivacy($viewer,$settings);
if($targetValid && $readOpen===1 && $settings['receipts_enabled'] && !$myPrivacy['hide_receipts']){
    $readIds=psIds('read_ids',100);
    if(!empty($readIds)){
        $idList=implode(',',$readIds);
        $readCutoff=max(0,(int)$myPrivacy['updated_at']);
        $mysqli->query("UPDATE boom_private SET view=1 WHERE id IN ({$idList}) AND hunter='{$target}' AND target='{$viewer}' AND view=0 AND time >= '{$readCutoff}'");
    }
}

$typing=0;
if($settings['typing_enabled'] && $targetValid){
    $peerPrivacy=psEffectivePrivacy($target,$settings);
    if(!$peerPrivacy['hide_typing']){
        $now=time();
        $q=$mysqli->query("SELECT updated_at FROM boom_private_typing WHERE user_id='{$target}' AND target_id='{$viewer}' LIMIT 1");
        if($q && $q->num_rows){ $r=$q->fetch_assoc(); if((int)$r['updated_at'] >= $now-10) $typing=1; }
    }
}
$presence=($targetValid && ($settings['online_enabled'] || $settings['last_seen_enabled']))?psPresence($target,$settings):array('visible'=>0,'state'=>'','text'=>'');
$messages=array();
$sentIds=psIds('sent_ids',100);
$messageIds=psIds('message_ids',100);
if($targetValid && $settings['receipts_enabled'] && !empty($sentIds)){
    $sentList=implode(',',$sentIds);
    $recipientPrivacy=psEffectivePrivacy($target,$settings);
    $getStatus=$mysqli->query("SELECT id,status,view FROM boom_private WHERE id IN ({$sentList}) AND hunter='{$viewer}' AND target='{$target}' ORDER BY id DESC");
    if($getStatus){ while($row=$getStatus->fetch_assoc()){
        $messages[]=array('id'=>(int)$row['id'],'status'=>(int)$row['status'],'view'=>$recipientPrivacy['hide_receipts']?0:(int)$row['view']);
    }}
}
$editIds=array();
$reactionData=array();
if($targetValid){
    if(!empty($settings['reactions_enabled'])) $reactionData=psReactionSummary($messageIds,$viewer,$target);
    else foreach($messageIds as $mid) $reactionData[(int)$mid]=array();
}
$allIds=array_unique(array_merge($sentIds,psIds('read_ids',100)));
if(!empty($allIds)){
    $idList=implode(',',array_map('intval',$allIds));
    $q=$mysqli->query("SELECT message_id,edited_at FROM boom_private_status_edits WHERE message_id IN ({$idList})");
    if($q){ while($r=$q->fetch_assoc()) $editIds[]=(int)$r['message_id']; }
}
psReply(array('ok'=>1,'presence'=>$presence,'typing'=>$typing,'messages'=>$messages,'edited'=>$editIds,'reactions'=>$reactionData));
?>
