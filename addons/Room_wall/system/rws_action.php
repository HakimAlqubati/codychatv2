<?php
$load_addons = 'Room_wall';
require_once('../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
function rwsOut($ok, $data = array(), $message = ''){
    echo json_encode(array('ok'=>$ok ? 1 : 0, 'data'=>$data, 'message'=>$message), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function rwsPostInt($key){ return isset($_POST[$key]) ? (int)$_POST[$key] : 0; }
function rwsPostString($key, $max = 1500){ return isset($_POST[$key]) ? rwsSafeText($_POST[$key], $max) : ''; }
function rwsStoryById($id){
    global $mysqli;
    $stmt = $mysqli->prepare('SELECT * FROM stories WHERE story_id=? LIMIT 1');
    if(!$stmt) return null;
    $stmt->bind_param('i',$id); $stmt->execute(); $res=$stmt->get_result(); $row=$res?$res->fetch_assoc():null; $stmt->close(); return $row;
}
$op = isset($_POST['op']) ? (string)$_POST['op'] : '';
$uid = (int)$data['user_id'];

if($op === 'create'){
    $section = (isset($_POST['section']) && $_POST['section']==='diary') ? 'diary' : 'story';
    if(!rwsCanPublish($section)) rwsOut(false,array(),'لا تملك صلاحية النشر.');
    $key = isset($_POST['file_key']) ? preg_replace('/[^a-f0-9]/i','',$_POST['file_key']) : '';
    $text = rwsApplyLineBreakSetting(rwsPostString('text', (int)rwsSettings()[$section==='story'?'stories':'diaries']['max_chars']),$section);
    $privacy = isset($_POST['privacy']) && (int)$_POST['privacy']===1 ? 1 : 0;
    $showReplies = !isset($_POST['show_replies']) || (int)$_POST['show_replies']===1 ? 1 : 0;
    $showReactions = !isset($_POST['show_reactions']) || (int)$_POST['show_reactions']===1 ? 1 : 0;
    $currencyChoice = (isset($_POST['currency']) && $_POST['currency']==='ruby') ? 'ruby' : 'gold';
    $cooldown = rwsCooldownRemaining($section);
    if($cooldown>0) rwsOut(false,array('remaining'=>$cooldown),'يرجى الانتظار قبل النشر مرة أخرى.');
    $file = ''; $type = '';
    if($key !== ''){
        $zone = $section==='story' ? 'rws_story' : 'rws_diary';
        $stmt=$mysqli->prepare('SELECT file_name,file_type FROM boom_upload WHERE file_key=? AND file_user=? AND file_zone=? AND file_complete=0 LIMIT 1');
        if(!$stmt) rwsOut(false,array(),'تعذر التحقق من الملف.');
        $stmt->bind_param('sis',$key,$uid,$zone); $stmt->execute(); $res=$stmt->get_result(); $up=$res?$res->fetch_assoc():null; $stmt->close();
        if(!$up) rwsOut(false,array(),'ملف الرفع غير صالح أو انتهت صلاحيته.');
        $file = 'addons/Room_wall/uploads/' . basename($up['file_name']); $type=(string)$up['file_type'];
    }
    if($text==='' && $file==='') rwsOut(false,array(),'أضف نصًا أو ملفًا قبل النشر.');
    if($text!=='' && function_exists('mb_strlen') && mb_strlen($text,'UTF-8') > (int)rwsSettings()[$section==='story'?'stories':'diaries']['max_chars']) rwsOut(false,array(),'النص أطول من الحد المسموح.');
    $costs = rwsChargeBreakdown($section, $type, $text!=='', $currencyChoice);
    if(((int)$costs['gold'] > 0 || (int)$costs['ruby'] > 0) && !rwsAtomicPublishReady($section, $key !== '')) rwsOut(false,array(),'النشر المدفوع متوقف لحماية رصيدك؛ يجب أن تكون جداول المستخدمين والمحتوى والرفع من نوع InnoDB.');
    $mysqli->begin_transaction();
    $charged = rwsChargeWallet($costs);
    if(!$charged){ $mysqli->rollback(); rwsOut(false,array(),'الرصيد غير كافٍ أو المحفظة غير مفعلة.'); }
    $now=time();
    $roomId=isset($data['user_roomid'])?(int)$data['user_roomid']:0;
    $roomInfo=($roomId>0 && function_exists('roomDetails'))?roomDetails($roomId):array();
    $roomName=!empty($roomInfo['room_name'])?rwsSafeText($roomInfo['room_name'],100):'';
    if($section==='story'){
        $duration=max(1,min(168,(int)rwsSettings()['stories']['duration_hours']));
        $expires=$now+($duration*3600);
        $source=$file;
        $stmt=$mysqli->prepare('INSERT INTO stories (story_source,story_description,story_type,story_time,story_seen,user_id,story_room_id,story_room_name,story_privacy,story_expires_at,story_pinned,story_edited,story_show_replies,story_show_reactions) VALUES (?,?,?,?,?,?,?,?,?,?,0,0,?,?)');
        if(!$stmt){ $mysqli->rollback(); rwsOut(false,array(),'تعذر إنشاء القصة.'); }
        $seen='[]'; $stmt->bind_param('sssisiisiiii',$source,$text,$type,$now,$seen,$uid,$roomId,$roomName,$privacy,$expires,$showReplies,$showReactions);
        $ok=$stmt->execute(); $id=(int)$mysqli->insert_id; $stmt->close();
    } else {
        $durationDays=max(1,min(30,(int)rwsSettings()['diaries']['duration_days']));
        $diaryExpires=$now+($durationDays*86400);
        $stmt=$mysqli->prepare('INSERT INTO boom_gen (news_poster,news_message,news_file,news_file_type,news_date,static,news_privacy,news_edited,news_show_replies,news_show_likes,news_room_id,news_room_name,news_expires_at) VALUES (?,?,?,?,?,0,?,0,?,?,?,?,?)');
        if(!$stmt){ $mysqli->rollback(); rwsOut(false,array(),'تعذر إنشاء اليومية.'); }
        $stmt->bind_param('isssiiiiisi',$uid,$text,$file,$type,$now,$privacy,$showReplies,$showReactions,$roomId,$roomName,$diaryExpires); $ok=$stmt->execute(); $id=(int)$mysqli->insert_id; $stmt->close();
    }
    if(!$ok || $id<1){ $mysqli->rollback(); rwsOut(false,array(),'لم يكتمل حفظ المنشور.'); }
    if($key!==''){
        $zone = $section==='story' ? 'rws_story' : 'rws_diary';
        $stmt=$mysqli->prepare('UPDATE boom_upload SET file_complete=1,relative_post=? WHERE file_key=? AND file_user=? AND file_zone=? AND file_complete=0');
        if(!$stmt){ $mysqli->rollback(); rwsOut(false,array(),'تعذر اعتماد الملف المرفوع.'); }
        $stmt->bind_param('isis',$id,$key,$uid,$zone); $fileOk=$stmt->execute() && $stmt->affected_rows===1; $stmt->close();
        if(!$fileOk){ $mysqli->rollback(); rwsOut(false,array(),'لم يتم اعتماد الملف؛ أُلغي حفظ المنشور وأي خصم مرتبط به.'); }
    }
    if($section==='diary'){
        $stmt=$mysqli->prepare('UPDATE boom_users SET user_gen=? WHERE user_id=?'); if($stmt){$stmt->bind_param('ii',$now,$uid);$stmt->execute();$stmt->close();}
    }
    $mysqli->commit();
    if(function_exists('redisUpdateUser')) redisUpdateUser($uid);
    if($section==='story'){
        rwsNotifyFriends($uid,$id);
        rwsOut(true,array('id'=>$id,'section'=>'story','costs'=>$costs,'expires'=>$expires),'تم نشر القصة.');
    }
    $post=showNewsPostgen($id);
    rwsOut(true,array('id'=>$id,'section'=>'diary','html'=>$post,'costs'=>$costs,'expires'=>$diaryExpires),'تم نشر اليومية.');
}

if($op === 'diary_get'){
    $id=rwsPostInt('diary_id');
    if(!rwsCanView('diary')) rwsOut(false,array(),'اليوميات غير متاحة لهذه الرتبة.');
    $post=rwsDiaryById($id);
    if(!$post || !rwsCanSeeDiary($post)) rwsOut(false,array(),'هذه اليومية غير متاحة لك.');
    $html=showNewsPostgen($id);
    if($html==='') rwsOut(false,array(),'تعذر عرض اليومية.');
    rwsOut(true,array('id'=>$id,'html'=>$html));
}

if($op === 'diary_more'){
    if(!rwsCanView('diary')) rwsOut(false,array(),'اليوميات غير متاحة لهذه الرتبة.');
    $beforeId=rwsPostInt('before_id');
    if($beforeId<1) rwsOut(false,array(),'تعذر تحديد آخر يومية معروضة.');
    $uidNow=(int)$data['user_id'];
    $friends=rwsFriendIds($uidNow); $visible=array_merge(array($uidNow),$friends); $csv=implode(',',array_map('intval',$visible)); if($csv==='')$csv=(string)$uidNow;
    $cursor=rwsDiaryById($beforeId);
    if(!$cursor || !rwsCanSeeDiary($cursor)) rwsOut(false,array(),'تغيّرت قائمة اليوميات؛ حدّث الصفحة وحاول مجدداً.');
    $cursorStatic=(int)$cursor['static'];
    $cursorDate=(int)$cursor['news_date'];
    $cursorId=(int)$cursor['id'];
    $now=time();
    $sql="SELECT g.*,u.*,(SELECT COUNT(reply_id) FROM boom_gen_reply WHERE parent_id=g.id) AS reply_count,(SELECT like_type FROM boom_gen_like WHERE uid='{$uidNow}' AND like_post=g.id LIMIT 1) AS liked FROM boom_gen g JOIN boom_users u ON g.news_poster=u.user_id WHERE (g.news_expires_at=0 OR g.news_expires_at>{$now}) AND (g.news_privacy=0 OR g.news_poster='{$uidNow}' OR (g.news_privacy=1 AND g.news_poster IN ({$csv})))";
    $sql.=" AND (g.static<{$cursorStatic} OR (g.static={$cursorStatic} AND (g.news_date<{$cursorDate} OR (g.news_date={$cursorDate} AND g.id<{$cursorId}))))";
    $sql.=" ORDER BY g.static DESC,g.news_date DESC,g.id DESC LIMIT 11";
    $result=$mysqli->query($sql); if(!$result) rwsOut(false,array(),'تعذر تحميل بقية اليوميات.');
    $html='';$items=0;$more=0;
    while($row=$result->fetch_assoc()){
        if($items>=10){$more=1;break;}
        $html.=genTemplate('element/gen',$row);$items++;
    }
    rwsOut(true,array('html'=>$html,'count'=>$items,'more'=>$more));
}

if($op === 'story_list'){
    if(!rwsCanView('story')) rwsOut(false,array(),'القصص غير متاحة لهذه الرتبة.');
    $ownerId=rwsPostInt('user_id');
    $q=$mysqli->query("SELECT * FROM stories WHERE user_id='{$ownerId}' AND ((story_expires_at>".time().") OR (story_expires_at=0 AND story_time>".(time()-86400).")) ORDER BY story_pinned DESC, story_time ASC");
    $items=array();
    if($q){while($row=$q->fetch_assoc()){if(rwsCanSeeStory($row)){ $row['story_source']=rwsStoryMediaUrl($row['story_source']); $items[]=$row; }}}
    if(empty($items)) rwsOut(false,array(),'لا توجد قصص متاحة.');
    rwsOut(true,array('items'=>$items,'owner'=>$ownerId,'me'=>$uid));
}
if($op === 'story_get'){
    if(!rwsCanView('story')) rwsOut(false,array(),'القصص غير متاحة لهذه الرتبة.');
    $id=rwsPostInt('story_id'); $story=rwsStoryById($id);
    if(!$story || !rwsCanSeeStory($story)) rwsOut(false,array(),'هذه القصة غير متاحة لك.');
    rwsOut(true,array('user_id'=>(int)$story['user_id']));
}
if($op === 'story_view'){
    if(!rwsCanView('story')) rwsOut(false,array(),'القصص غير متاحة لهذه الرتبة.');
    $id=rwsPostInt('story_id'); $story=rwsStoryById($id);
    if(!$story || !rwsCanSeeStory($story)) rwsOut(false,array(),'هذه القصة غير متاحة لك.');
    if((int)$story['user_id']!==$uid){
        $stmt=$mysqli->prepare('INSERT INTO boom_wall_story_view (story_id,viewer_id,viewed_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE viewed_at=VALUES(viewed_at)');
        if($stmt){$now=time();$stmt->bind_param('iii',$id,$uid,$now);$stmt->execute();$stmt->close();}
    }
    $owner=userDetails((int)$story['user_id']);
    $story['story_source']=rwsStoryMediaUrl($story['story_source']);
    $story['owner_name']=$owner ? $owner['user_name'] : '';
    $story['owner_tumb']=$owner ? myAvatar($owner['user_tumb']) : '';
    $story['owner_rank']=$owner ? (int)$owner['user_rank'] : 0;
    $story['owner_rank_label']=$owner ? rwsRankLabel($owner) : '';
    $story['owner_rank_html']=$owner ? rwsRankMarkup($owner) : '';
    $story['owner_room_name']=isset($story['story_room_name'])?(string)$story['story_room_name']:'';
    $story['owner_time_label']=rwsRelativeTime((int)$story['story_time']);
    $story['can_delete']=rwsCanAct('story','delete',(int)$story['user_id'])?1:0;
    $story['can_report']=((int)$story['user_id']!==$uid && function_exists('canReport') && canReport())?1:0;
    $story['can_edit']=rwsCanAct('story','edit',(int)$story['user_id'])?1:0;
    $story['can_pin']=rwsCanAct('story','pin',(int)$story['user_id'])?1:0;
    $story['can_react']=((int)$story['user_id']!==$uid && (!isset($story['story_show_reactions']) || (int)$story['story_show_reactions']===1) && rwsCanAct('story','react',(int)$story['user_id']))?1:0;
    $story['can_reply']=((int)$story['user_id']!==$uid && (!isset($story['story_show_replies']) || (int)$story['story_show_replies']===1) && rwsCanAct('story','reply',(int)$story['user_id']))?1:0;
    $story['is_owner']=((int)$story['user_id']===$uid)?1:0;
    $story['can_viewers']=($story['is_owner'] && rwsRankAllowed((int)rwsSettings()['stories']['viewers_rank']))?1:0;
    $counts=array(); foreach(array(1,2,3,4) as $rt){$cq=$mysqli->query("SELECT COUNT(*) AS c FROM boom_wall_story_reaction WHERE story_id='{$id}' AND reaction_type='{$rt}'");$counts[$rt]=$cq?(int)$cq->fetch_assoc()['c']:0;}
    $story['reaction_counts']=$counts;
    $viewCountQ=$mysqli->query("SELECT COUNT(*) AS c FROM boom_wall_story_view WHERE story_id='{$id}'");$story['view_count']=$viewCountQ?(int)$viewCountQ->fetch_assoc()['c']:0;
    $mine=$mysqli->query("SELECT reaction_type FROM boom_wall_story_reaction WHERE story_id='{$id}' AND user_id='{$uid}' LIMIT 1");$mineRow=$mine?$mine->fetch_assoc():null;$story['my_reaction']=$mineRow?(int)$mineRow['reaction_type']:0;
    rwsOut(true,array('story'=>$story));
}
if($op === 'story_react'){
    if(!rwsCanView('story')) rwsOut(false,array(),'القصص غير متاحة لهذه الرتبة.');
    $id=rwsPostInt('story_id'); $reaction=max(1,min(4,rwsPostInt('reaction'))); $story=rwsStoryById($id);
    if(!$story || !rwsCanSeeStory($story) || (isset($story['story_show_reactions']) && (int)$story['story_show_reactions']===0) || !rwsCanAct('story','react',(int)$story['user_id'])) rwsOut(false,array(),'لا يمكنك التفاعل مع هذه القصة.');
    if((int)$story['user_id']===$uid) rwsOut(false,array(),'لا يمكنك التفاعل مع قصتك.');
    $previousReaction=0;
    $oldStmt=$mysqli->prepare('SELECT reaction_type FROM boom_wall_story_reaction WHERE story_id=? AND user_id=? LIMIT 1');
    if($oldStmt){$oldStmt->bind_param('ii',$id,$uid);$oldStmt->execute();$oldResult=$oldStmt->get_result();$oldRow=$oldResult?$oldResult->fetch_assoc():null;$oldStmt->close();if($oldRow)$previousReaction=(int)$oldRow['reaction_type'];}
    $stmt=$mysqli->prepare('INSERT INTO boom_wall_story_reaction (story_id,user_id,reaction_type,created_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE reaction_type=VALUES(reaction_type),created_at=VALUES(created_at)');
    if(!$stmt) rwsOut(false,array(),'تعذر حفظ التفاعل.'); $now=time(); $stmt->bind_param('iiii',$id,$uid,$reaction,$now); $ok=$stmt->execute(); $stmt->close();
    if(!$ok) rwsOut(false,array(),'تعذر حفظ التفاعل.');
    $countQ=$mysqli->query("SELECT COUNT(*) AS c FROM boom_wall_story_reaction WHERE story_id='{$id}'"); $count=$countQ?(int)$countQ->fetch_assoc()['c']:0;
    $counts=array();foreach(array(1,2,3,4) as $rt){$cq=$mysqli->query("SELECT COUNT(*) AS c FROM boom_wall_story_reaction WHERE story_id='{$id}' AND reaction_type='{$rt}'");$counts[$rt]=$cq?(int)$cq->fetch_assoc()['c']:0;}
    $s=rwsSettings(); if($previousReaction!==$reaction && !empty($s['stories']['notify_reactions'])) rwsNotify((int)$story['user_id'],$uid,'تفاعل مع قصتك','rws-open-story',(string)$id);
    rwsOut(true,array('count'=>$count,'reaction'=>$reaction,'counts'=>$counts));
}
if($op === 'story_reply'){
    if(!rwsCanView('story')) rwsOut(false,array(),'القصص غير متاحة لهذه الرتبة.');
    $id=rwsPostInt('story_id'); $text=rwsApplyLineBreakSetting(rwsPostString('text',1500),'story'); $story=rwsStoryById($id);
    if(!$story || (int)$story['user_id']===$uid || !rwsCanSeeStory($story) || (isset($story['story_show_replies']) && (int)$story['story_show_replies']===0) || !rwsCanAct('story','reply',(int)$story['user_id']) || $text==='') rwsOut(false,array(),'لا يمكن إرسال الرد.');
    $owner=userDetails((int)$story['user_id']);
    if(empty($owner) || !canSendPrivate($owner)) rwsOut(false,array(),'عذرًا، هذا العضو أغلق الرسائل الخاصة.');
    $now=time(); $stmt=$mysqli->prepare('INSERT INTO boom_wall_story_reply (story_id,user_id,reply_text,created_at) VALUES (?,?,?,?)');
    if(!$stmt) rwsOut(false,array(),'تعذر حفظ الرد.'); $stmt->bind_param('iisi',$id,$uid,$text,$now); $ok=$stmt->execute(); $replyId=(int)$mysqli->insert_id; $stmt->close();
    if(!$ok) rwsOut(false,array(),'تعذر حفظ الرد.');
    $dm = userPostPrivate($owner, escape('[رد على القصة] ' . $text));
    $s=rwsSettings(); if(!empty($s['stories']['notify_replies'])) rwsNotify((int)$story['user_id'],$uid,'رد على قصتك','rws-open-story',(string)$id);
    rwsOut(true,array('reply_id'=>$replyId,'private_sent'=>($dm!==false?1:0)),'تم إرسال الرد.');
}
if($op === 'story_viewers'){
    if(!rwsCanView('story')) rwsOut(false,array(),'القصص غير متاحة لهذه الرتبة.');
    $id=rwsPostInt('story_id'); $story=rwsStoryById($id);
    if(!$story || (int)$story['user_id']!==$uid || !rwsRankAllowed((int)rwsSettings()['stories']['viewers_rank'])) rwsOut(false,array(),'قائمة المشاهدات غير متاحة.');
    $rows=array();
    $q=$mysqli->query("SELECT v.viewed_at,u.user_id,u.user_name,u.user_tumb,u.user_rank,u.user_role,u.user_roomid,r.reaction_type,(SELECT rr.reply_text FROM boom_wall_story_reply rr WHERE rr.story_id=v.story_id AND rr.user_id=v.viewer_id ORDER BY rr.reply_id DESC LIMIT 1) AS reply_text FROM boom_wall_story_view v JOIN boom_users u ON u.user_id=v.viewer_id LEFT JOIN boom_wall_story_reaction r ON r.story_id=v.story_id AND r.user_id=v.viewer_id WHERE v.story_id='{$id}' ORDER BY v.viewed_at DESC");
    if($q){while($r=$q->fetch_assoc()){$r['rank_label']=rwsRankLabel($r);$r['rank_html']=rwsRankMarkup($r);$r['time_label']=rwsRelativeTime((int)$r['viewed_at']);$rows[]=$r;}}
    rwsOut(true,array('items'=>$rows));
}
if($op === 'story_delete' || $op === 'story_pin' || $op === 'story_edit'){
    $id=rwsPostInt('story_id'); $story=rwsStoryById($id);
    if(!$story || !rwsCanAct('story',($op==='story_delete'?'delete':($op==='story_pin'?'pin':'edit')),(int)$story['user_id'])) rwsOut(false,array(),'ليست لديك صلاحية تنفيذ هذا الإجراء.');
    if($op==='story_pin' && (int)$story['story_privacy']!==0) rwsOut(false,array(),'يمكن تثبيت القصص العامة فقط.');
    if($op==='story_pin'){
        $pin=empty($story['story_pinned'])?1:0; $stmt=$mysqli->prepare('UPDATE stories SET story_pinned=? WHERE story_id=?'); if(!$stmt) rwsOut(false,array(),'تعذر التثبيت.'); $stmt->bind_param('ii',$pin,$id); $ok=$stmt->execute();$stmt->close(); rwsOut($ok,array('pinned'=>$pin));
    }
    if($op==='story_edit'){
        $text=rwsApplyLineBreakSetting(rwsPostString('text',(int)rwsSettings()['stories']['max_chars']),'story'); $privacy=isset($_POST['privacy'])?(int)($_POST['privacy']==='1' || $_POST['privacy']==1): (int)$story['story_privacy'];
        $showReplies=isset($_POST['show_replies'])?(int)($_POST['show_replies']=== '1' || $_POST['show_replies']==1):(int)$story['story_show_replies'];
        $showReactions=isset($_POST['show_reactions'])?(int)($_POST['show_reactions']==='1' || $_POST['show_reactions']==1):(int)$story['story_show_reactions'];
        $source=(string)$story['story_source'];$type=(string)$story['story_type'];$key=isset($_POST['file_key'])?preg_replace('/[^a-f0-9]/i','',$_POST['file_key']):'';
        if($key!==''){
            if(!rwsAtomicPublishReady('story',true)) rwsOut(false,array(),'تعذر استبدال المرفق بأمان؛ يجب أن تكون جداول القصة والرفع والمستخدمين من نوع InnoDB.');
            $stmt=$mysqli->prepare("SELECT file_name,file_type FROM boom_upload WHERE file_key=? AND file_user=? AND file_zone='rws_story' AND file_complete=0 LIMIT 1");if(!$stmt)rwsOut(false,array(),'تعذر التحقق من الملف.');$stmt->bind_param('si',$key,$uid);$stmt->execute();$res=$stmt->get_result();$up=$res?$res->fetch_assoc():null;$stmt->close();if(!$up)rwsOut(false,array(),'ملف التعديل غير صالح.');$source='addons/Room_wall/uploads/'.basename($up['file_name']);$type=(string)$up['file_type'];
            $mysqli->begin_transaction();
        }
        $stmt=$mysqli->prepare('UPDATE stories SET story_description=?,story_privacy=?,story_edited=?,story_show_replies=?,story_show_reactions=?,story_source=?,story_type=?,story_pinned=IF(?=1,0,story_pinned) WHERE story_id=?'); if(!$stmt){if($key!=='')$mysqli->rollback();rwsOut(false,array(),'تعذر تعديل القصة.');} $now=time(); $stmt->bind_param('siiiissii',$text,$privacy,$now,$showReplies,$showReactions,$source,$type,$privacy,$id); $ok=$stmt->execute();$stmt->close();
        if($ok && $key!==''){
            $stmt=$mysqli->prepare("UPDATE boom_upload SET file_complete=1,relative_post=? WHERE file_key=? AND file_user=? AND file_zone='rws_story' AND file_complete=0");
            if(!$stmt){$ok=false;}else{$stmt->bind_param('isi',$id,$key,$uid);$ok=$stmt->execute() && $stmt->affected_rows===1;$stmt->close();}
            if($ok)$mysqli->commit();else $mysqli->rollback();
            if($ok)rwsRemoveOwnedMediaIfUnused((string)$story['story_source'],'rws_story');
        }
        rwsOut($ok,array('id'=>$id),'تم تعديل القصة.');
    }
    $mysqli->begin_transaction(); $ok=true;
    foreach(array('boom_wall_story_view','boom_wall_story_reaction','boom_wall_story_reply') as $table){
        $stmt=$mysqli->prepare("DELETE FROM {$table} WHERE story_id=?");
        if(!$stmt){$ok=false;break;}
        $stmt->bind_param('i',$id);$ok=$stmt->execute() && $ok;$stmt->close();
        if(!$ok) break;
    }
    if($ok){
        $stmt=$mysqli->prepare("DELETE FROM boom_report WHERE report_type=6 AND report_source='story' AND report_source_id=?");
        if(!$stmt)$ok=false;else{$stmt->bind_param('i',$id);$ok=$stmt->execute();$stmt->close();}
    }
    if($ok){
        $stmt=$mysqli->prepare('DELETE FROM stories WHERE story_id=?');
        if(!$stmt)$ok=false;else{$stmt->bind_param('i',$id);$ok=$stmt->execute();$stmt->close();}
    }
    if($ok)$mysqli->commit();else{$mysqli->rollback();rwsOut(false,array(),'تعذر حذف القصة أو تنظيف بياناتها التابعة.');}
    $source=(string)$story['story_source']; rwsRemoveOwnedMediaIfUnused($source,'rws_story');
    rwsOut($ok,array('id'=>$id),'تم حذف القصة.');
}
if($op === 'diary_edit' || $op === 'diary_pin' || $op === 'diary_delete'){
    $id=rwsPostInt('diary_id'); $post=rwsDiaryById($id);
    if(!$post || !rwsCanSeeDiary($post) || !rwsCanAct('diary',($op==='diary_edit'?'edit':($op==='diary_pin'?'pin':'delete')),(int)$post['news_poster'])) rwsOut(false,array(),'ليست لديك صلاحية تنفيذ هذا الإجراء.');
    if($op==='diary_edit'){
        $text=rwsApplyLineBreakSetting(rwsPostString('text',(int)rwsSettings()['diaries']['max_chars']),'diary'); $privacy=isset($_POST['privacy'])?(int)($_POST['privacy']==1): (int)$post['news_privacy'];
        $showReplies=isset($_POST['show_replies'])?(int)($_POST['show_replies']==1):(int)$post['news_show_replies'];$showReactions=isset($_POST['show_reactions'])?(int)($_POST['show_reactions']==1):(int)$post['news_show_likes'];
        $source=(string)$post['news_file'];$fileType=(string)$post['news_file_type'];$key=isset($_POST['file_key'])?preg_replace('/[^a-f0-9]/i','',$_POST['file_key']):'';
        if($key!==''){
            if(!rwsAtomicPublishReady('diary',true)) rwsOut(false,array(),'تعذر استبدال المرفق بأمان؛ يجب أن تكون جداول اليومية والرفع والمستخدمين من نوع InnoDB.');
            $upStmt=$mysqli->prepare("SELECT file_name,file_type FROM boom_upload WHERE file_key=? AND file_user=? AND file_zone='rws_diary' AND file_complete=0 LIMIT 1");if(!$upStmt)rwsOut(false,array(),'تعذر التحقق من المرفق.');$upStmt->bind_param('si',$key,$uid);$upStmt->execute();$upRes=$upStmt->get_result();$up=$upRes?$upRes->fetch_assoc():null;$upStmt->close();if(!$up)rwsOut(false,array(),'ملف التعديل غير صالح.');$source='addons/Room_wall/uploads/'.basename($up['file_name']);$fileType=(string)$up['file_type'];
            $mysqli->begin_transaction();
        }
        $stmt=$mysqli->prepare('UPDATE boom_gen SET news_message=?,news_file=?,news_file_type=?,news_privacy=?,news_edited=?,news_show_replies=?,news_show_likes=? WHERE id=?'); if(!$stmt){if($key!=='')$mysqli->rollback();rwsOut(false,array(),'تعذر تعديل اليومية.');} $now=time(); $stmt->bind_param('sssiiiii',$text,$source,$fileType,$privacy,$now,$showReplies,$showReactions,$id); $ok=$stmt->execute();$stmt->close();
        if($ok && $key!==''){$upStmt=$mysqli->prepare("UPDATE boom_upload SET file_complete=1,relative_post=? WHERE file_key=? AND file_user=? AND file_zone='rws_diary' AND file_complete=0");if(!$upStmt){$ok=false;}else{$upStmt->bind_param('isi',$id,$key,$uid);$ok=$upStmt->execute() && $upStmt->affected_rows===1;$upStmt->close();}if($ok)$mysqli->commit();else $mysqli->rollback();if($ok)rwsRemoveOwnedMediaIfUnused((string)$post['news_file'],'rws_diary');}
        rwsOut($ok,array('id'=>$id),'تم تعديل اليومية مع الاحتفاظ بالإعجابات والتعليقات.');
    }
    if($op==='diary_pin'){
        $pin=empty($post['static'])?1:0; $stmt=$mysqli->prepare('UPDATE boom_gen SET static=? WHERE id=?'); if(!$stmt) rwsOut(false,array(),'تعذر التثبيت.');$stmt->bind_param('ii',$pin,$id);$ok=$stmt->execute();$stmt->close();rwsOut($ok,array('pinned'=>$pin));
    }
    $replyIds=array();$replyQ=$mysqli->query("SELECT reply_id FROM boom_gen_reply WHERE parent_id='{$id}'");
    if($replyQ){while($replyRow=$replyQ->fetch_assoc()){$replyIds[]=(int)$replyRow['reply_id'];}}
    $replyCsv=!empty($replyIds)?implode(',',array_map('intval',$replyIds)):'';
    $mysqli->begin_transaction(); $ok=true;
    if($replyCsv!==''){
        $ok=$mysqli->query("DELETE FROM boom_report WHERE report_type=6 AND report_source IN ('diary_comment','diary_reply') AND report_source_id IN ({$replyCsv})") && $mysqli->query("DELETE FROM boom_gen_reply_like WHERE reply_id IN ({$replyCsv})");
    }
    $stmt=$mysqli->prepare("DELETE FROM boom_report WHERE report_type=6 AND report_source='diary' AND report_source_id=?");
    if(!$stmt)$ok=false;else{$stmt->bind_param('i',$id);$ok=$stmt->execute() && $ok;$stmt->close();}
    $stmt=$mysqli->prepare('DELETE FROM boom_gen_reply WHERE parent_id=?');
    if(!$stmt)$ok=false;else{$stmt->bind_param('i',$id);$ok=$stmt->execute() && $ok;$stmt->close();}
    $stmt=$mysqli->prepare('DELETE FROM boom_gen_like WHERE like_post=?');
    if(!$stmt)$ok=false;else{$stmt->bind_param('i',$id);$ok=$stmt->execute() && $ok;$stmt->close();}
    $stmt=$mysqli->prepare('DELETE FROM boom_gen WHERE id=?');
    if(!$stmt)$ok=false;else{$stmt->bind_param('i',$id);$ok=$stmt->execute() && $ok;$stmt->close();}
    if($ok)$mysqli->commit();else{$mysqli->rollback();rwsOut(false,array(),'تعذر حذف اليومية أو تنظيف بياناتها التابعة.');}
    if(function_exists('removeRelatedFile')) removeRelatedFile($id,'gen');
    $ownFile=(string)$post['news_file']; rwsRemoveOwnedMediaIfUnused($ownFile,'rws_diary');
    rwsOut($ok,array('id'=>$id),'تم حذف اليومية.');
}
if($op === 'diary_react'){
    if(!rwsCanView('diary')) rwsOut(false,array(),'اليوميات غير متاحة لهذه الرتبة.');
    $id=rwsPostInt('diary_id'); $reaction=max(1,min(4,rwsPostInt('reaction'))); $post=rwsDiaryById($id);
    if(!$post || !rwsCanSeeDiary($post) || (isset($post['news_show_likes']) && (int)$post['news_show_likes']===0) || !rwsCanAct('diary','react',(int)$post['news_poster'])) rwsOut(false,array(),'لا يمكنك التفاعل مع هذه اليومية.');
    $mysqli->begin_transaction();
    $current=0; $stmt=$mysqli->prepare('SELECT like_type FROM boom_gen_like WHERE like_post=? AND uid=? ORDER BY id DESC LIMIT 1');
    if($stmt){$stmt->bind_param('ii',$id,$uid);$stmt->execute();$stmt->bind_result($currentVal);if($stmt->fetch())$current=(int)$currentVal;$stmt->close();}
    $stmt=$mysqli->prepare('DELETE FROM boom_gen_like WHERE like_post=? AND uid=?');
    if($stmt){$stmt->bind_param('ii',$id,$uid);$stmt->execute();$stmt->close();}
    if($current!==$reaction){$owner=(int)$post['news_poster'];$now=time();$stmt=$mysqli->prepare('INSERT INTO boom_gen_like (uid,liked_uid,like_type,like_post,like_date) VALUES (?,?,?,?,?)');if(!$stmt){$mysqli->rollback();rwsOut(false,array(),'تعذر حفظ التفاعل.');}$stmt->bind_param('iiiii',$uid,$owner,$reaction,$id,$now);$ok=$stmt->execute();$stmt->close();}else{$ok=true;}
    if(!$ok){$mysqli->rollback();rwsOut(false,array(),'تعذر حفظ التفاعل.');}
    $mysqli->commit();
    $liked=$current===$reaction?0:$reaction;
    if($current!==$reaction && (int)$post['news_poster']!==$uid && !empty(rwsSettings()['diaries']['notify_reactions'])) rwsNotify((int)$post['news_poster'],$uid,'تفاعل مع يوميتك','rws-open-diary',(string)$id);
    rwsOut(true,array('html'=>getLikesgen($id,$liked,'gen')));
}
if($op === 'diary_reply'){
    if(!rwsCanView('diary') || empty(rwsSettings()['diaries']['comments_enabled'])) rwsOut(false,array(),'التعليقات متوقفة أو اليوميات غير متاحة.');
    $id=rwsPostInt('diary_id'); $text=rwsApplyLineBreakSetting(rwsPostString('text',500),'diary'); $post=rwsDiaryById($id);
    if(!$post || !rwsCanSeeDiary($post) || (isset($post['news_show_replies']) && (int)$post['news_show_replies']===0) || !rwsCanAct('diary','reply',(int)$post['news_poster'])) rwsOut(false,array(),'لا يمكنك التعليق على هذه اليومية.');
    list($validText,$textError)=rwsCommentTextCheck($text); if(!$validText) rwsOut(false,array(),$textError);
    $text=wordFilter($text); $now=time(); $owner=(int)$post['news_poster'];
    $stmt=$mysqli->prepare('INSERT INTO boom_gen_reply (parent_id,reply_parent_id,reply_to_user,reply_user,reply_date,reply_content,reply_uid) VALUES (?,0,0,?,?,?,?)');
    if(!$stmt) rwsOut(false,array(),'تعذر حفظ التعليق.');
    $stmt->bind_param('iiisi',$id,$uid,$now,$text,$owner);$ok=$stmt->execute();$replyId=(int)$mysqli->insert_id;$stmt->close();
    if(!$ok || $replyId<1) rwsOut(false,array(),'تعذر حفظ التعليق.');
    $row=rwsCommentRow($replyId);$html=rwsRenderDiaryComment($row,rwsCommentThreadRows($id));
    if($owner!==$uid && !empty(rwsSettings()['diaries']['notify_replies'])){
        $snippet=function_exists('mb_substr')?mb_substr($text,0,90,'UTF-8'):substr($text,0,90);
        rwsNotify($owner,$uid,'تعليق جديد على يوميتك: '.$snippet,'rws-open-diary-comment',$id.':'.$replyId);
    }
    rwsOut(true,array('reply_id'=>$replyId,'total'=>newsReplyCountgen($id),'html'=>$html),'تم إضافة التعليق.');
}
if($op === 'comments_load' || $op === 'comments_more'){
    if(!rwsCanView('diary') || empty(rwsSettings()['diaries']['comments_enabled'])) rwsOut(false,array(),'التعليقات متوقفة أو اليوميات غير متاحة.');
    $id=rwsPostInt('diary_id'); $post=rwsDiaryById($id);
    if(!$post || !rwsCanSeeDiary($post) || (isset($post['news_show_replies']) && (int)$post['news_show_replies']===0)) rwsOut(false,array(),'التعليقات غير متاحة على هذه اليومية.');
    $before=($op==='comments_more')?rwsPostInt('before_id'):0;
    $page=rwsLoadDiaryCommentPage($id,$before);
    $page['total']=newsReplyCountgen($id);
    rwsOut(true,$page);
}
if($op === 'comment_focus'){
    if(!rwsCanView('diary') || empty(rwsSettings()['diaries']['comments_enabled'])) rwsOut(false,array(),'اليوميات غير متاحة لهذه الرتبة.');
    $commentId=rwsPostInt('comment_id'); $row=rwsCommentRow($commentId);
    if(!$row) rwsOut(false,array(),'لم يعد هذا التعليق موجودًا.');
    $postId=(int)$row['parent_id']; $post=rwsDiaryById($postId);
    if(!$post || !rwsCanSeeDiary($post) || (isset($post['news_show_replies']) && (int)$post['news_show_replies']===0)) rwsOut(false,array(),'هذه اليومية غير متاحة لك.');
    $root=$row; $guard=0;
    while((int)$root['reply_parent_id']>0 && $guard<20){ $next=rwsCommentRow((int)$root['reply_parent_id']); if(!$next || (int)$next['parent_id']!==$postId) break; $root=$next; $guard++; }
    $tree=rwsCommentThreadRows($postId);
    $html=rwsRenderDiaryComment($root,$tree);
    rwsOut(true,array('diary_id'=>$postId,'root_id'=>(int)$root['reply_id'],'target_id'=>$commentId,'html'=>$html));
}
if($op === 'comment_add' || $op === 'comment_reply'){
    if(!rwsCanView('diary') || empty(rwsSettings()['diaries']['comments_enabled'])) rwsOut(false,array(),'اليوميات غير متاحة لهذه الرتبة.');
    $id=rwsPostInt('diary_id'); $post=rwsDiaryById($id);
    if(!$post || !rwsCanSeeDiary($post) || (isset($post['news_show_replies']) && (int)$post['news_show_replies']===0)) rwsOut(false,array(),'لا يمكنك التعليق على هذه اليومية.');
    $owner=(int)$post['news_poster'];
    $parentId=0; $replyToUser=0;
    if($op==='comment_add' && !rwsCanAct('diary','reply',$owner)) rwsOut(false,array(),'لا تملك صلاحية التعليق على اليومية.');
    if($op==='comment_reply'){
        $parentId=rwsPostInt('comment_id'); $parent=rwsCommentRow($parentId);
        if(!$parent || (int)$parent['parent_id']!==$id || !rwsCanCommentReply($owner,(int)$parent['reply_parent_id']>0)) rwsOut(false,array(),'لا تملك صلاحية الرد في هذا المستوى.');
        $replyToUser=(int)$parent['reply_user'];
    } elseif(empty(rwsSettings()['diaries']['comments_enabled'])) {
        rwsOut(false,array(),'التعليقات متوقفة من إدارة الإضافة.');
    }
    $text=rwsApplyLineBreakSetting(rwsPostString('text',500),'diary'); list($validText,$textError)=rwsCommentTextCheck($text);
    if(!$validText) rwsOut(false,array(),$textError);
    $text=wordFilter($text); $now=time();
    $stmt=$mysqli->prepare('INSERT INTO boom_gen_reply (parent_id,reply_parent_id,reply_to_user,reply_user,reply_date,reply_content,reply_uid) VALUES (?,?,?,?,?,?,?)');
    if(!$stmt) rwsOut(false,array(),'تعذر حفظ التعليق.');
    $stmt->bind_param('iiiiisi',$id,$parentId,$replyToUser,$uid,$now,$text,$owner);
    $ok=$stmt->execute(); $commentId=(int)$mysqli->insert_id; $stmt->close();
    if(!$ok || $commentId<1) rwsOut(false,array(),'تعذر حفظ التعليق.');
    $row=rwsCommentRow($commentId);
    if($op==='comment_add'){
        $tree=rwsCommentThreadRows($id); $html=rwsRenderDiaryComment($row,$tree);
    } else {
        $row['is_root']=0; $row['reply_depth']=0; $row['thread_hidden']=0; $row['thread_html']='';
        $html=genTemplate('element/gen_comment_item',$row);
    }
    $s=rwsSettings();
    if(!empty($s['diaries']['notify_replies']) && $owner!==$uid){
        $snippet=function_exists('mb_substr')?mb_substr($text,0,90,'UTF-8'):substr($text,0,90);
        rwsNotify($owner,$uid,'تعليق جديد على يوميتك: '.$snippet,'rws-open-diary-comment',$id.':'.$commentId);
    }
    rwsOut(true,array('comment_id'=>$commentId,'parent_id'=>$parentId,'html'=>$html,'total'=>newsReplyCountgen($id),'is_root'=>$op==='comment_add'?1:0),'تم إضافة التعليق.');
}
if($op === 'comment_react'){
    if(!rwsCanView('diary') || empty(rwsSettings()['diaries']['comments_enabled'])) rwsOut(false,array(),'اليوميات غير متاحة لهذه الرتبة.');
    $commentId=rwsPostInt('comment_id'); $reaction=max(1,min(4,rwsPostInt('reaction'))); $comment=rwsCommentRow($commentId);
    if(!$comment) rwsOut(false,array(),'هذا التعليق غير موجود.');
    $post=rwsDiaryById((int)$comment['parent_id']);
    if(!$post || !rwsCanSeeDiary($post) || (isset($post['news_show_replies']) && (int)$post['news_show_replies']===0) || !rwsCanCommentReact((int)$post['news_poster'])) rwsOut(false,array(),'التفاعل على التعليقات غير متاح.');
    $previous=(int)$comment['my_reaction'];
    if($previous===$reaction){
        $stmt=$mysqli->prepare('DELETE FROM boom_gen_reply_like WHERE reply_id=? AND user_id=?');
        if(!$stmt) rwsOut(false,array(),'تعذر إزالة التفاعل.'); $stmt->bind_param('ii',$commentId,$uid); $ok=$stmt->execute(); $stmt->close(); $current=0;
    } else {
        $now=time(); $stmt=$mysqli->prepare('INSERT INTO boom_gen_reply_like (reply_id,user_id,reaction_type,created_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE reaction_type=VALUES(reaction_type),created_at=VALUES(created_at)');
        if(!$stmt) rwsOut(false,array(),'تعذر حفظ التفاعل.'); $stmt->bind_param('iiii',$commentId,$uid,$reaction,$now); $ok=$stmt->execute(); $stmt->close(); $current=$reaction;
    }
    if(!$ok) rwsOut(false,array(),'تعذر تحديث التفاعل.');
    $countQ=$mysqli->query("SELECT COUNT(*) AS c FROM boom_gen_reply_like WHERE reply_id='{$commentId}'"); $count=$countQ?(int)$countQ->fetch_assoc()['c']:0;
    if($current>0 && (int)$comment['reply_user']!==$uid && !empty(rwsSettings()['diaries']['notify_reactions'])){ rwsNotify((int)$comment['reply_user'],$uid,'تفاعل مع تعليقك','rws-open-diary-comment',(int)$comment['parent_id'].':'.$commentId); }
    rwsOut(true,array('reaction'=>$current,'count'=>$count));
}
if($op === 'comment_edit'){
    $commentId=rwsPostInt('comment_id'); $comment=rwsCommentRow($commentId);
    if(!$comment) rwsOut(false,array(),'هذا التعليق غير موجود.');
    $post=rwsDiaryById((int)$comment['parent_id']);
    if(!$post || !rwsCanSeeDiary($post) || (!rwsCanView('diary') && !rwsCanManage()) || !rwsCanAct('diary','edit',(int)$comment['reply_user'])) rwsOut(false,array(),'ليست لديك صلاحية تعديل هذا التعليق.');
    $text=rwsApplyLineBreakSetting(rwsPostString('text',500),'diary'); list($validText,$textError)=rwsCommentTextCheck($text); if(!$validText) rwsOut(false,array(),$textError);
    $text=wordFilter($text); $stmt=$mysqli->prepare('UPDATE boom_gen_reply SET reply_content=? WHERE reply_id=?');
    if(!$stmt) rwsOut(false,array(),'تعذر تعديل التعليق.'); $stmt->bind_param('si',$text,$commentId); $ok=$stmt->execute(); $stmt->close();
    $updated=rwsCommentRow($commentId); $html='';
    if($updated){$updated['is_root']=((int)$updated['reply_parent_id']===0)?1:0;$updated['reply_depth']=0;$updated['thread_hidden']=0;$updated['thread_html']='';$html=genTemplate('element/gen_comment_item',$updated);}
    rwsOut($ok,array('comment_id'=>$commentId,'text'=>$text,'html'=>$html),'تم تعديل التعليق.');
}
if($op === 'comment_delete'){
    $commentId=rwsPostInt('comment_id'); $comment=rwsCommentRow($commentId);
    if(!$comment) rwsOut(false,array(),'هذا التعليق غير موجود.');
    $post=rwsDiaryById((int)$comment['parent_id']);
    $canCommentOwner=rwsCanAct('diary','delete',(int)$comment['reply_user']);
    $canDiaryOwner=$post && rwsCanAct('diary','delete',(int)$post['news_poster']);
    if(!$post || !rwsCanSeeDiary($post) || (!rwsCanView('diary') && !rwsCanManage()) || (!$canCommentOwner && !$canDiaryOwner)) rwsOut(false,array(),'ليست لديك صلاحية حذف هذا التعليق.');
    $ids=rwsCommentDescendantIds((int)$comment['parent_id'],$commentId); $csv=implode(',',array_map('intval',$ids));
    if($csv==='') rwsOut(false,array(),'تعذر تحديد الردود التابعة.');
    $mysqli->begin_transaction();
    $ok=$mysqli->query("DELETE FROM boom_report WHERE report_type=6 AND report_source IN ('diary_comment','diary_reply') AND report_source_id IN ({$csv})") && $mysqli->query("DELETE FROM boom_gen_reply_like WHERE reply_id IN ({$csv})") && $mysqli->query("DELETE FROM boom_gen_reply WHERE reply_id IN ({$csv})");
    if($ok) $mysqli->commit(); else $mysqli->rollback();
    if(!$ok) rwsOut(false,array(),'تعذر حذف التعليق وردوده.');
    rwsOut(true,array('comment_id'=>$commentId,'diary_id'=>(int)$comment['parent_id'],'total'=>newsReplyCountgen((int)$comment['parent_id'])),'تم حذف التعليق والردود التابعة له.');
}

rwsOut(false,array(),'طلب غير معروف.');
?>
