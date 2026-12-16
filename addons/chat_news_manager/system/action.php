<?php
$load_addons = 'chat_news_manager';
require('../../../system/config_addons.php');
require_once __DIR__ . '/functions.php';

function cnmJsonReply($ok,$payload=array()){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(array('ok'=>$ok?1:0),$payload),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
    exit;
}
function cnmIsAdmin(){ return function_exists('canManageAddons') && canManageAddons(); }
function cnmActionError(){ return boomError('error'); }
function cnmFetchNewsRow($id){
    global $mysqli;
    $id=(int)$id;if($id<1)return array();
    $stmt=$mysqli->prepare('SELECT id,news_poster,news_message,news_file,news_file_type FROM boom_news WHERE id=? LIMIT 1');
    if(!$stmt)return array();$stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():false;$stmt->close();return $row?:array();
}
function cnmSafeRemoveNewsMedia($relative){
    if(!is_string($relative)||strpos($relative,'upload/news/')!==0)return;
    $base=realpath(BOOM_PATH.'/upload/news');$file=realpath(BOOM_PATH.'/'.$relative);
    if($base&&$file&&strpos($file,$base.DIRECTORY_SEPARATOR)===0&&is_file($file)&&!is_link($file))@unlink($file);
}
function cnmMinRank($ranks){ return empty($ranks)?0:min(array_map('intval',$ranks)); }
function cnmReadRankPost($key){
    $raw=$_POST[$key]??'[]';
    if(is_array($raw))$raw=json_encode($raw);
    return cnmNormaliseRanks((string)$raw,$key);
}
function cnmSavePermissions(){
    global $mysqli;
    if(!cnmIsAdmin())cnmJsonReply(false,array('error'=>'ليست لديك صلاحية إدارة الإضافة.'));
    $sets=array(
        'view_ranks'=>cnmReadRankPost('view_ranks'),
        'comment_ranks'=>cnmReadRankPost('comment_ranks'),
        'reply_ranks'=>cnmReadRankPost('reply_ranks'),
        'react_ranks'=>cnmReadRankPost('react_ranks'),
        'edit_ranks'=>cnmReadRankPost('edit_ranks'),
        'pin_ranks'=>cnmReadRankPost('pin_ranks')
    );
    $json=array();foreach($sets as $key=>$values)$json[$key]=json_encode($values,JSON_UNESCAPED_UNICODE);
    $mins=array();foreach($sets as $key=>$values)$mins[$key]=cnmMinRank($values);
    $stmt=$mysqli->prepare('UPDATE boom_chat_news_manager_settings SET view_ranks=?,comment_ranks=?,reply_ranks=?,react_ranks=?,edit_ranks=?,pin_ranks=?,view_min_rank=?,comment_min_rank=?,reply_min_rank=?,react_min_rank=?,edit_min_rank=?,pin_min_rank=?,schema_version=3 WHERE setting_id=1');
    if(!$stmt)cnmJsonReply(false,array('error'=>'تعذر تجهيز حفظ الصلاحيات.'));
    $stmt->bind_param('ssssssiiiiii',$json['view_ranks'],$json['comment_ranks'],$json['reply_ranks'],$json['react_ranks'],$json['edit_ranks'],$json['pin_ranks'],$mins['view_ranks'],$mins['comment_ranks'],$mins['reply_ranks'],$mins['react_ranks'],$mins['edit_ranks'],$mins['pin_ranks']);
    $ok=$stmt->execute();$stmt->close();
    cnmJsonReply($ok,array('message'=>$ok?'تم حفظ صلاحيات الرتب.':'تعذر حفظ صلاحيات الرتب.'));
}
function cnmSaveReplyStyle(){
    global $mysqli;
    if(!cnmIsAdmin())cnmJsonReply(false,array('error'=>'ليست لديك صلاحية إدارة الإضافة.'));
    $accent=(string)($_POST['reply_accent']??'#8055BF');
    if(!preg_match('/\A#[0-9a-fA-F]{6}\z/',$accent))cnmJsonReply(false,array('error'=>'لون الشريط غير صالح.'));
    $avatar=max(18,min(28,(int)($_POST['reply_avatar_size']??23)));
    $name=max(10,min(13,(int)($_POST['reply_name_size']??11)));
    $text=max(11,min(14,(int)($_POST['reply_text_size']??12)));
    $stmt=$mysqli->prepare('UPDATE boom_chat_news_manager_settings SET reply_accent=?,reply_avatar_size=?,reply_name_size=?,reply_text_size=? WHERE setting_id=1');
    if(!$stmt)cnmJsonReply(false,array('error'=>'تعذر تجهيز المظهر.'));
    $accent=strtoupper($accent);$stmt->bind_param('siii',$accent,$avatar,$name,$text);$ok=$stmt->execute();$stmt->close();
    cnmJsonReply($ok,array('message'=>'تم حفظ مظهر التعليقات والردود.'));
}
function cnmSaveTopicStyle(){
    global $mysqli;
    if(!cnmIsAdmin())cnmJsonReply(false,array('error'=>'ليست لديك صلاحية إدارة الإضافة.'));
    $topicEnabled=(int)($_POST['topic_enabled']??1);if(!in_array($topicEnabled,array(0,1),true))$topicEnabled=1;
    $align=in_array($_POST['topic_align']??'',array('left','center','right'),true)?$_POST['topic_align']:'center';
    $textAlign=in_array($_POST['topic_text_align']??'',array('left','center','right'),true)?$_POST['topic_text_align']:'right';
    $ranges=array('topic_width'=>array(45,100),'topic_bg_opacity'=>array(5,100),'topic_text_opacity'=>array(5,100),'topic_border_width'=>array(0,8),'topic_radius'=>array(0,32),'topic_padding'=>array(3,24),'topic_font_size'=>array(9,24),'topic_max_height'=>array(60,320));
    $v=array();foreach($ranges as $key=>$range)$v[$key]=max($range[0],min($range[1],(int)($_POST[$key]??$range[0])));
    $colors=array();foreach(array('topic_bg','topic_text_color','topic_border_color') as $key){$color=(string)($_POST[$key]??'');if(!preg_match('/\A#[0-9a-fA-F]{6}\z/',$color))cnmJsonReply(false,array('error'=>'يوجد لون غير صالح.'));$colors[$key]=strtoupper($color);}
    $stmt=$mysqli->prepare('UPDATE boom_chat_news_manager_settings SET topic_enabled=?,topic_width=?,topic_align=?,topic_text_align=?,topic_bg=?,topic_bg_opacity=?,topic_text_color=?,topic_text_opacity=?,topic_border_color=?,topic_border_width=?,topic_radius=?,topic_padding=?,topic_font_size=?,topic_max_height=? WHERE setting_id=1');
    if(!$stmt)cnmJsonReply(false,array('error'=>'تعذر تجهيز إعدادات مربع الموضوع.'));
    $stmt->bind_param('iisssisisiiiii', $topicEnabled,$v['topic_width'],$align,$textAlign,$colors['topic_bg'],$v['topic_bg_opacity'],$colors['topic_text_color'],$v['topic_text_opacity'],$colors['topic_border_color'],$v['topic_border_width'],$v['topic_radius'],$v['topic_padding'],$v['topic_font_size'],$v['topic_max_height']);
    // bind_param type strings cannot contain spacing; bind the values in one explicit signature.
    $ok=$stmt->execute();$stmt->close();
    cnmJsonReply($ok,array('message'=>'تم حفظ إعدادات الموضوع المثبت.'));
}
function cnmToggleEnabled(){
    global $mysqli;
    if(!cnmIsAdmin())cnmJsonReply(false,array('error'=>'ليست لديك صلاحية إدارة الإضافة.'));
    $enabled=(int)($_POST['enabled']??0);$enabled=$enabled===1?1:0;
    $stmt=$mysqli->prepare("UPDATE boom_addons SET custom1=? WHERE addons='chat_news_manager' LIMIT 1");
    if(!$stmt)cnmJsonReply(false,array('error'=>'تعذر تحديث حالة الإضافة.'));
    $value=(string)$enabled;$stmt->bind_param('s',$value);$ok=$stmt->execute();$stmt->close();
    if($ok&&function_exists('redisUpdateAddons'))redisUpdateAddons('chat_news_manager');
    cnmJsonReply($ok,array('message'=>$enabled?'تم تفعيل إدارة الأخبار.':'تم إيقاف ميزات الإضافة مع إبقاء صفحة التعليقات والبيانات الأصلية.'));
}
function cnmGetTopic(){
    global $mysqli;
    if(!cnmIsAdmin())cnmJsonReply(false,array('error'=>'ليست لديك صلاحية عرض الموضوع.'));
    $roomId=(int)($_POST['room_id']??0);if($roomId<1)cnmJsonReply(false,array('error'=>'الغرفة غير محددة.'));
    $stmt=$mysqli->prepare('SELECT segments_json FROM boom_chat_room_topics WHERE room_id=? LIMIT 1');
    if(!$stmt)cnmJsonReply(false,array('error'=>'تعذر تحميل الموضوع.'));
    $stmt->bind_param('i',$roomId);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():false;$stmt->close();
    $segments=$row?cnmSafeSegments($row['segments_json']):array();if($segments===false)$segments=array();
    cnmJsonReply(true,array('segments'=>$segments));
}
function cnmSaveTopic(){
    global $mysqli,$data;
    if(!cnmIsAdmin())cnmJsonReply(false,array('error'=>'ليست لديك صلاحية تعديل الموضوع.'));
    $roomId=(int)($_POST['room_id']??0);if($roomId<1)cnmJsonReply(false,array('error'=>'اختر غرفة صحيحة.'));
    $segments=cnmSafeSegments((string)($_POST['segments']??''));if($segments===false)cnmJsonReply(false,array('error'=>'المحتوى غير صالح أو تجاوز الحد.'));
    $plain=cnmSegmentsPlain($segments);$length=function_exists('mb_strlen')?mb_strlen($plain,'UTF-8'):strlen($plain);if($length>3000)cnmJsonReply(false,array('error'=>'الموضوع يتجاوز 3000 حرف.'));
    $check=$mysqli->prepare('SELECT room_id FROM boom_rooms WHERE room_id=? LIMIT 1');if(!$check)cnmJsonReply(false);$check->bind_param('i',$roomId);$check->execute();$res=$check->get_result();$exists=$res&&$res->num_rows>0;$check->close();if(!$exists)cnmJsonReply(false,array('error'=>'الغرفة غير موجودة.'));
    if(!$mysqli->begin_transaction())cnmJsonReply(false,array('error'=>'تعذر بدء الحفظ.'));
    $stmt=$mysqli->prepare('UPDATE boom_rooms SET topic=? WHERE room_id=? LIMIT 1');if(!$stmt){$mysqli->rollback();cnmJsonReply(false);}
    $stmt->bind_param('si',$plain,$roomId);$ok=$stmt->execute();$stmt->close();
    if($ok&&count($segments)>0){
        $json=json_encode($segments,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$uid=(int)$data['user_id'];$now=time();
        $stmt=$mysqli->prepare('INSERT INTO boom_chat_room_topics (room_id,segments_json,updated_by,updated_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE segments_json=VALUES(segments_json),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)');
        if(!$stmt)$ok=false;else{$stmt->bind_param('isii',$roomId,$json,$uid,$now);$ok=$stmt->execute();$stmt->close();}
    }elseif($ok){$stmt=$mysqli->prepare('DELETE FROM boom_chat_room_topics WHERE room_id=?');if(!$stmt)$ok=false;else{$stmt->bind_param('i',$roomId);$ok=$stmt->execute();$stmt->close();}}
    if(!$ok||!$mysqli->commit()){$mysqli->rollback();cnmJsonReply(false,array('error'=>'تعذر حفظ موضوع الغرفة.'));}
    cnmJsonReply(true,array('message'=>'تم حفظ موضوع الغرفة.'));
}
function cnmSaveNews(){
    global $mysqli,$data;
    $id=(int)($_POST['id']??0);$news=cnmFetchNewsRow($id);if(!$news)return cnmActionError();if(!cnmCanEditNews($news))return boomCode(0);
    $raw=clearBreak((string)($_POST['content']??''));$raw=wordFilter($raw);$content=trimContent($raw);$length=function_exists('mb_strlen')?mb_strlen($content,'UTF-8'):strlen($content);if($length>3000)return boomError('error');
    $newKey=trim((string)($_POST['post_file']??''));$removeMedia=!empty($_POST['remove_media']);$newFile=(string)$news['news_file'];$newType=(string)$news['news_file_type'];$oldFile=$newFile;$replaceFile=false;
    if($newKey!==''){
        $stmt=$mysqli->prepare("SELECT file_name,file_type FROM boom_upload WHERE file_key=? AND file_user=? AND file_zone='news' AND file_complete=0 LIMIT 1");if(!$stmt)return boomError('error');$uid=(int)$data['user_id'];$stmt->bind_param('si',$newKey,$uid);$stmt->execute();$res=$stmt->get_result();$upload=$res?$res->fetch_assoc():false;$stmt->close();
        if(!$upload||basename((string)$upload['file_name'])!==(string)$upload['file_name'])return boomError('error');
        $newFile='upload/news/'.$upload['file_name'];$newType=(string)$upload['file_type'];$replaceFile=true;
    }elseif($removeMedia){$newFile='';$newType='';$replaceFile=true;}
    if(trim(strip_tags($content))===''&&$newFile==='')return boomError('error');
    $uid=(int)$data['user_id'];$now=time();
    if(!$mysqli->begin_transaction())return boomError('error');
    $stmt=$mysqli->prepare('UPDATE boom_news SET news_message=?,news_file=?,news_file_type=? WHERE id=? LIMIT 1');
    if(!$stmt){$mysqli->rollback();return boomError('error');}
    $stmt->bind_param('sssi',$content,$newFile,$newType,$id);$ok=$stmt->execute();$stmt->close();
    if($ok&&$newKey!==''){$stmt=$mysqli->prepare("UPDATE boom_upload SET file_complete=1,relative_post=? WHERE file_key=? AND file_user=? AND file_zone='news' AND file_complete=0 LIMIT 1");if(!$stmt)$ok=false;else{$stmt->bind_param('isi',$id,$newKey,$uid);$ok=$stmt->execute()&&$stmt->affected_rows===1;$stmt->close();}}
    if($ok){$stmt=$mysqli->prepare('INSERT INTO boom_chat_news_meta (news_id,edited_at,edited_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE edited_at=VALUES(edited_at),edited_by=VALUES(edited_by)');if(!$stmt)$ok=false;else{$stmt->bind_param('iii',$id,$now,$uid);$ok=$stmt->execute();$stmt->close();}}
    if(!$ok||!$mysqli->commit()){$mysqli->rollback();return boomError('error');}
    if($replaceFile&&$oldFile!==$newFile&&$oldFile!==''){
        cnmSafeRemoveNewsMedia($oldFile);
        $oldName=basename($oldFile);$stmt=$mysqli->prepare("DELETE FROM boom_upload WHERE file_zone='news' AND relative_post=? AND file_name=?");if($stmt){$stmt->bind_param('is',$id,$oldName);$stmt->execute();$stmt->close();}
    }
    return batch(batchHideModal(),batchSuccess('action_complete'),batchReplace('boom_news'.$id,showNewsPost($id)));
}
function cnmToggleNewsPin(){
    global $mysqli;
    if(!setPost('id')||!cnmCanPinNews())return boomCode(0);
    $id=(int)$_POST['id'];if(empty(newsDetails($id)))return boomCode(0);
    $meta=cnmNewsMeta($id);$pin=$meta['pinned']?0:1;$at=$pin?time():0;
    $stmt=$mysqli->prepare('INSERT INTO boom_chat_news_meta (news_id,pinned,pinned_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE pinned=VALUES(pinned),pinned_at=VALUES(pinned_at)');if(!$stmt)return boomCode(0);
    $stmt->bind_param('iii',$id,$pin,$at);$ok=$stmt->execute();$stmt->close();if(!$ok)return boomCode(0);
    return batch(batchSuccess('action_complete'),batchReplace('boom_news'.$id,showNewsPost($id)),batchAction('cnmSortNews'));
}
function cnmCommentReact(){
    global $mysqli,$data;
    if(!setPost('id','scope','type','post'))return boomCode(0);
    $replyId=(int)$_POST['id'];$postId=(int)$_POST['post'];$scope=$_POST['scope']==='wall'?'wall':'news';$type=(int)$_POST['type'];
    if($replyId<1||$postId<1||$type<1||$type>4||!cnmCanReactToComment($scope,$postId))return boomCode(0);
    $table=$scope==='wall'?'boom_post_reply':'boom_news_reply';
    $check=$mysqli->prepare("SELECT reply_id FROM `{$table}` WHERE reply_id=? AND parent_id=? LIMIT 1");if(!$check)return boomCode(0);$check->bind_param('ii',$replyId,$postId);$check->execute();$res=$check->get_result();$exists=$res&&$res->num_rows>0;$check->close();if(!$exists)return boomCode(0);
    $uid=(int)$data['user_id'];
    $legacyId=cnmColumnExists('boom_chat_comment_reactions','id');
    $idColumn=$legacyId?'id':'reaction_id';
    $idSelect=$legacyId?'id AS reaction_id':'reaction_id';
    $stmt=$mysqli->prepare("SELECT {$idSelect},reaction FROM boom_chat_comment_reactions WHERE scope=? AND reply_id=? AND post_id=? AND user_id=? LIMIT 1");
    if(!$stmt)return boomCode(0);
    $stmt->bind_param('siii',$scope,$replyId,$postId,$uid);$stmt->execute();$res=$stmt->get_result();$old=$res?$res->fetch_assoc():false;$stmt->close();
    if($old&&(int)$old['reaction']===$type){
        $stmt=$mysqli->prepare("DELETE FROM boom_chat_comment_reactions WHERE {$idColumn}=? AND user_id=? LIMIT 1");
        if(!$stmt)return boomCode(0);$rid=(int)$old['reaction_id'];$stmt->bind_param('ii',$rid,$uid);$ok=$stmt->execute();$stmt->close();
    }elseif($old){
        $stmt=$mysqli->prepare("UPDATE boom_chat_comment_reactions SET reaction=?,created_at=? WHERE {$idColumn}=? AND user_id=? LIMIT 1");
        if(!$stmt)return boomCode(0);$now=time();$rid=(int)$old['reaction_id'];$stmt->bind_param('iiii',$type,$now,$rid,$uid);$ok=$stmt->execute();$stmt->close();
    }else{
        $hasLegacyComment=cnmColumnExists('boom_chat_comment_reactions','comment_id');
        if($hasLegacyComment){
            $stmt=$mysqli->prepare('INSERT INTO boom_chat_comment_reactions (scope,reply_id,comment_id,post_id,user_id,reaction,created_at) VALUES (?,?,?,?,?,?,?)');
            if(!$stmt)return boomCode(0);$now=time();$stmt->bind_param('siiiiii',$scope,$replyId,$replyId,$postId,$uid,$type,$now);
        }else{
            $stmt=$mysqli->prepare('INSERT INTO boom_chat_comment_reactions (scope,reply_id,post_id,user_id,reaction,created_at) VALUES (?,?,?,?,?,?)');
            if(!$stmt)return boomCode(0);$now=time();$stmt->bind_param('siiiii',$scope,$replyId,$postId,$uid,$type,$now);
        }
        $ok=$stmt->execute();$stmt->close();
    }
    if(empty($ok))return boomCode(0);
    $reply=array('reply_id'=>$replyId,'parent_id'=>$postId);
    return batch(batchReplace('cnm-reactions-'.$scope.'-'.$replyId,cnmCommentReactionBar($reply,$scope)));
}
function cnmLoadReplies(){
    global $mysqli;
    if(!setPost('post','comment','scope','last'))return batch(batchHide('cnm-more-replies-'.((($_POST['scope']??'')==='wall')?'wall':'news').'-'.(int)($_POST['comment']??0)));
    $postId=(int)$_POST['post'];$rootId=(int)$_POST['comment'];$last=(int)$_POST['last'];$scope=$_POST['scope']==='wall'?'wall':'news';
    if($postId<1||$rootId<1||$last<1||!cnmCanViewCommentThread($scope,$postId))return boomCode(0);
    $table=$scope==='wall'?'boom_post_reply':'boom_news_reply';
    $check=$mysqli->prepare("SELECT reply_id FROM `{$table}` WHERE reply_id=? AND parent_id=? AND reply_parent=0 LIMIT 1");if(!$check)return boomCode(0);$check->bind_param('ii',$rootId,$postId);$check->execute();$res=$check->get_result();$rootExists=$res&&$res->num_rows>0;$check->close();if(!$rootExists)return boomCode(0);
    $stmt=$mysqli->prepare("SELECT r.*,u.* FROM `{$table}` r JOIN boom_users u ON u.user_id=r.reply_user WHERE r.parent_id=? AND r.reply_parent=? AND r.reply_id<? ORDER BY r.reply_id DESC LIMIT 5");if(!$stmt)return boomCode(0);
    $stmt->bind_param('iii',$postId,$rootId,$last);$stmt->execute();$res=$stmt->get_result();$html='';$next=0;if($res)while($row=$res->fetch_assoc()){$html.=cnmRenderChildReply($row,$scope,$postId,$rootId);$next=(int)$row['reply_id'];}$stmt->close();
    if($html==='')return batch(batchHide('cnm-more-replies-'.$scope.'-'.$rootId));
    $remain=$mysqli->prepare("SELECT reply_id FROM `{$table}` WHERE parent_id=? AND reply_parent=? AND reply_id<? LIMIT 1");if(!$remain)return batch(batchAppend('cnm-replies-list-'.$scope.'-'.$rootId,$html),batchAttr('cnm-more-replies-'.$scope.'-'.$rootId,'data-last',$next));
    $remain->bind_param('iii',$postId,$rootId,$next);$remain->execute();$rr=$remain->get_result();$hasMore=$rr&&$rr->num_rows>0;$remain->close();
    $listId='cnm-replies-list-'.$scope.'-'.$rootId;$moreId='cnm-more-replies-'.$scope.'-'.$rootId;$actions=array(batchAppend($listId,$html),batchAttr($moreId,'data-last',$next));if(!$hasMore)$actions[]=batchHide($moreId);
    return batch(...$actions);
}

if(($_SERVER['REQUEST_METHOD']??'')!=='POST')die();
if(isset($_POST['save_permissions'])){if(!cnmUpgradeSchema())cnmJsonReply(false,array('error'=>'تعذر ترقية قاعدة البيانات.'));cnmSavePermissions();}
if(isset($_POST['save_reply_style']))cnmSaveReplyStyle();
if(isset($_POST['save_topic_style']))cnmSaveTopicStyle();
if(isset($_POST['toggle_enabled']))cnmToggleEnabled();
if(isset($_POST['get_topic']))cnmGetTopic();
if(isset($_POST['save_topic']))cnmSaveTopic();
if(isset($_POST['save_settings'])){ // Backward-compatible route from the older admin screen.
    if(isset($_POST['edit_min_rank'])){
        $edit=(int)$_POST['edit_min_rank'];$pin=(int)($_POST['pin_min_rank']??100);
        $ed=array_values(array_filter(cnmValidRankValues(80),function($r)use($edit){return $r>=$edit;}));
        $pi=array_values(array_filter(cnmValidRankValues(70),function($r)use($pin){return $r>=$pin;}));
        $_POST['edit_ranks']=json_encode($ed);$_POST['pin_ranks']=json_encode($pi);
        $_POST['view_ranks']=json_encode(cnmDefaultRankSets()['view_ranks']);$_POST['comment_ranks']=json_encode(cnmDefaultRankSets()['comment_ranks']);
        $_POST['reply_ranks']=json_encode(cnmDefaultRankSets()['reply_ranks']);$_POST['react_ranks']=json_encode(cnmDefaultRankSets()['react_ranks']);
        cnmSavePermissions();
    }
    cnmSaveTopicStyle();
}
$cnmEnabled=cnmIsEnabled();
if(!$cnmEnabled)die();
if(isset($_POST['cnm_save_news'])){echo cnmSaveNews();die();}
if(isset($_POST['cnm_toggle_pin'])){echo cnmToggleNewsPin();die();}
if(isset($_POST['cnm_comment_react'])){echo cnmCommentReact();die();}
if(isset($_POST['cnm_load_replies'])){echo cnmLoadReplies();die();}
die();
?>
