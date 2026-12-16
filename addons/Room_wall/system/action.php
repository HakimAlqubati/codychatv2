<?php
$load_addons = 'Room_wall';
require_once('../../../system/config_addons.php');







function moreNewsgen(){
	global $mysqli, $data;
    if(!rwsCanView('diary')) return 0;
	
	$gen = (int)$_POST['more_news'];
	$gen_content = '';
    $uid = (int)$data['user_id'];
    $friends = rwsFriendIds($uid);
    $visible = array_merge(array($uid), $friends);
    $visibleCsv = implode(',', array_map('intval', $visible));
    if($visibleCsv === '') $visibleCsv = (string)$uid;
	$get_gen = $mysqli->query("SELECT boom_gen.*, boom_users.*,
	(SELECT count(reply_id) FROM boom_gen_reply WHERE parent_id = boom_gen.id) as reply_count,
	(SELECT like_type FROM boom_gen_like WHERE uid = '{$uid}' AND like_post = boom_gen.id LIMIT 1) as liked
	FROM boom_gen JOIN boom_users ON boom_gen.news_poster = boom_users.user_id
	WHERE boom_gen.id < '{$gen}' AND (boom_gen.news_expires_at=0 OR boom_gen.news_expires_at > '".time()."') AND (boom_gen.news_privacy=0 OR boom_gen.news_poster='{$uid}' OR (boom_gen.news_privacy=1 AND boom_gen.news_poster IN ({$visibleCsv})))
	ORDER BY boom_gen.static DESC, boom_gen.news_date DESC LIMIT 10");

	
	if($get_gen->num_rows > 0){
		while ($gen = $get_gen->fetch_assoc()){
			$gen_content .= genTemplate('element/gen',$gen);
		}
	}
	else { 
		$gen_content .= 0;
	}
	return $gen_content;
}
function loadSxComment(){
	global $mysqli, $data, $lang;
    if(!rwsCanView('diary') || empty(rwsSettings()['diaries']['comments_enabled'])) return boomCode(0);
	
	$id = escape($_POST["id"], true);
    $post = rwsDiaryById((int)$id);
    if(!$post || !rwsCanSeeDiary($post) || (isset($post['news_show_replies']) && (int)$post['news_show_replies']===0)) return boomCode(0);
	
	$load_reply = '';
	$reply_count = 0;
	$find_reply = $mysqli->query("SELECT boom_gen_reply.*, boom_users.*,
	(SELECT count(reply_id) FROM boom_gen_reply WHERE parent_id = '$id' ) as reply_count
	FROM  boom_gen_reply, boom_users WHERE boom_gen_reply.parent_id = '$id' AND boom_gen_reply.reply_user = boom_users.user_id ORDER BY boom_gen_reply.reply_id DESC LIMIT 10");
	if($find_reply->num_rows > 0){
		while($reply = $find_reply->fetch_assoc()){
			$load_reply .= genTemplate('element/gen_reply', $reply);
			$reply_count = $reply['reply_count'];
		}
	}
	if($reply_count > 10){
		$more = '<a onclick="moreSxComment(this,' . $id . ')" class="theme_color text_small more_comment">' . $lang['view_more_comment'] . '</a>';
	}
	else {
		$more = 0;
	}
	return boomCode(1, array("reply" => $load_reply, "more"=> $more));
}
function moreSxComment(){
	global $mysqli, $data, $lang;
    if(!rwsCanView('diary') || empty(rwsSettings()['diaries']['comments_enabled'])) return 0;

	$id = escape($_POST["id"], true);
    $post = rwsDiaryById((int)$id);
    if(!$post || !rwsCanSeeDiary($post) || (isset($post['news_show_replies']) && (int)$post['news_show_replies']===0)) return 0;
	$offset = escape($_POST["current"], true);
	
	$reply_comment = '';
	$find_reply = $mysqli->query("SELECT boom_gen_reply.*, boom_users.*
	FROM  boom_gen_reply, boom_users WHERE boom_gen_reply.parent_id = '$id' AND boom_gen_reply.reply_id < '$offset' AND boom_gen_reply.reply_user = boom_users.user_id ORDER BY boom_gen_reply.reply_id DESC LIMIT 20");
	if($find_reply->num_rows > 0){
		while($reply = $find_reply->fetch_assoc()){
			$reply_comment .= genTemplate('element/gen_reply', $reply);
		}
	}
	else {
		$reply_comment = 0;
	}
	return $reply_comment;
}
function deleteSwReply(){
    global $mysqli, $data;
    $reply_id = escape($_POST['delete_news_reply'], true);
    $reply_info = $mysqli->query("SELECT r.*, g.news_poster AS post_owner, g.news_privacy AS post_privacy FROM boom_gen_reply r JOIN boom_gen g ON g.id=r.parent_id WHERE r.reply_id='{$reply_id}' LIMIT 1");
    if(!$reply_info || $reply_info->num_rows !== 1) return boomCode(0);
    $reply = $reply_info->fetch_assoc();
    $postCheck = array('news_poster'=>$reply['post_owner'],'news_privacy'=>$reply['post_privacy']);
    $canCommentOwner = rwsCanAct('diary','delete',(int)$reply['reply_user']);
    $canDiaryOwner = rwsCanAct('diary','delete',(int)$reply['post_owner']);
    if(!rwsCanView('diary') || !rwsCanSeeDiary($postCheck) || (!$canCommentOwner && !$canDiaryOwner)) return boomCode(0);
    $ids = rwsCommentDescendantIds((int)$reply['parent_id'],(int)$reply_id);
    $csv = implode(',',array_map('intval',$ids));
    if($csv === '') return boomCode(0);
    $mysqli->begin_transaction();
    $ok = $mysqli->query("DELETE FROM boom_gen_reply_like WHERE reply_id IN ({$csv})");
    if($ok) $ok = $mysqli->query("DELETE FROM boom_report WHERE report_type=6 AND report_source IN ('diary_comment','diary_reply') AND report_source_id IN ({$csv})");
    if($ok) $ok = $mysqli->query("DELETE FROM boom_gen_reply WHERE reply_id IN ({$csv})");
    if($ok) $mysqli->commit(); else $mysqli->rollback();
    if(!$ok) return boomCode(0);
    updateStaffNotify();
    return boomCode(1, array('gen'=>(int)$reply['parent_id'], 'reply'=>$reply_id, 'total'=>newsReplyCountgen((int)$reply['parent_id'])));
}

function deleteSw(){
	global $mysqli, $data, $lang;
	$gen = escape($_POST['remove_news'], true);
	$valid = $mysqli->query("
	SELECT boom_gen.*, boom_users.* 
	FROM boom_gen, boom_users 
	WHERE boom_gen.id = '$gen' AND boom_users.user_id = boom_gen.news_poster
	");
	if($valid->num_rows > 0){
		$tnews = $valid->fetch_assoc();
		if(!rwsCanAct('diary','delete',(int)$tnews['news_poster'])){
			return 1;
		}
		$mysqli->query("DELETE FROM boom_gen_reply_like WHERE reply_id IN (SELECT reply_id FROM boom_gen_reply WHERE parent_id = '$gen')");
		$mysqli->query("DELETE FROM boom_report WHERE report_type=6 AND ((report_source='diary' AND report_source_id='$gen') OR (report_source IN ('diary_comment','diary_reply') AND report_source_id IN (SELECT reply_id FROM boom_gen_reply WHERE parent_id='$gen')))");
		$mysqli->query("DELETE FROM boom_gen WHERE id = '$gen'");
		$mysqli->query("DELETE FROM boom_gen_reply WHERE parent_id = '$gen'");
		$mysqli->query("DELETE FROM boom_gen_like WHERE like_post = '$gen'");
		removeRelatedFile($gen, 'gen');
		updateAllNotify();
		if(!mySelf($tnews['user_id'])){
			boomConsole('news_delete', array('hunter'=> $data['user_id'], 'target'=> $tnews['user_id']));
		}
		return 'boom_gen' . $gen;
	}
	else {
		return 1;
	}
}
function swNewsLike(){
	global $mysqli, $data;
	
	if(!rwsCanView('diary') || !boomAllow(1)){
		return '';
	}
	$id = escape($_POST["like_news"], true);
	$type = escape($_POST["like_type"], true);

	$like_result = $mysqli->query("SELECT news_poster, (SELECT like_type FROM boom_gen_like WHERE like_post = '$id' AND uid = '{$data['user_id']}') AS type FROM boom_gen WHERE id = '$id'");
	if($like_result->num_rows > 0){
		$like = $like_result->fetch_assoc();
        $postCheck = rwsDiaryById((int)$id);
        if(!$postCheck || !rwsCanSeeDiary($postCheck) || (isset($postCheck['news_show_likes']) && (int)$postCheck['news_show_likes']===0) || !rwsCanAct('diary','react',(int)$like['news_poster'])) return boomCode(0);
		$mysqli->query("DELETE FROM boom_gen_like WHERE like_post = '$id' AND uid = '{$data['user_id']}'");
		
		if($like['type'] == $type) {
			return boomCode(1, array('data'=> getLikesgen($id, 0, 'gen')));
		}
		else {
			$mysqli->query("INSERT INTO boom_gen_like ( uid, liked_uid, like_type, like_post, like_date) VALUE ('{$data['user_id']}', '{$like['news_poster']}', $type, '$id', '" . time() . "')");
			return boomCode(1, array('data'=> getLikesgen($id, $type, 'gen')));
		}
	}
	else {
		return boomCode(0);
	}
}
function sxReply(){
    global $mysqli, $data;
    if(postBlocked() || !rwsCanView('diary') || empty(rwsSettings()['diaries']['comments_enabled'])) return boomCode(0);
    $postId = isset($_POST['reply_news']) ? (int)$_POST['reply_news'] : 0;
    $post = rwsDiaryById($postId);
    if(!$post || !rwsCanSeeDiary($post) || (isset($post['news_show_replies']) && (int)$post['news_show_replies']===0) || !rwsCanAct('diary','reply',(int)$post['news_poster'])) return boomCode(0);
    $content = rwsApplyLineBreakSetting(rwsSafeText(isset($_POST['content']) ? $_POST['content'] : '', 500),'diary');
    list($validText,$textError) = rwsCommentTextCheck($content);
    if(!$validText) return boomCode(0);
    $uid = (int)$data['user_id']; $owner = (int)$post['news_poster']; $now = time();
    $stmt = $mysqli->prepare('INSERT INTO boom_gen_reply (parent_id,reply_parent_id,reply_to_user,reply_user,reply_date,reply_content,reply_uid) VALUES (?,0,0,?,?,?,?)');
    if(!$stmt) return boomCode(0);
    $stmt->bind_param('iiisi',$postId,$uid,$now,$content,$owner);
    $ok = $stmt->execute(); $replyId = (int)$mysqli->insert_id; $stmt->close();
    if(!$ok || $replyId<1) return boomCode(0);
    $row = rwsCommentRow($replyId);
    $html = rwsRenderDiaryComment($row,rwsCommentThreadRows($postId));
    if($owner!==$uid && !empty(rwsSettings()['diaries']['notify_replies'])){
        $snippet = function_exists('mb_substr') ? mb_substr($content,0,90,'UTF-8') : substr($content,0,90);
        rwsNotify($owner,$uid,'تعليق جديد على يوميتك: '.$snippet,'rws-open-diary-comment',$postId.':'.$replyId);
    }
    return boomCode(1, array('data'=>$html, 'total'=>newsReplyCountgen($postId), 'reply_id'=>$replyId));
}

function sendSwNews(){
	global $mysqli, $setting, $data;
	
	if(postBlocked()){
		return 0;
	}
	
	$gen = rwsApplyLineBreakSetting(clearBreak($_POST['add_news']), 'diary');
	$gen = escape($gen);
	$post_file = escape($_POST['post_file']);
	$gen_file = '';
	$file_type = '';
	$file_ok = 0;

	if(!canPostAdvNews()){
		return 0;
	}
	
	$gen = trimContent($gen);
	
	if(empty($gen) && empty($post_file)){
		return 0;
	}
	if($post_file != ''){
		$get_file = $mysqli->query("SELECT * FROM boom_upload WHERE file_key = '$post_file' AND file_user = '{$data['user_id']}' AND file_complete = '0'");
		if($get_file->num_rows > 0){
			$file = $get_file->fetch_assoc();
			$gen_file = 'upload/news/' . $file['file_name'];
			$file_type = $file['file_type']; 
			$file_ok = 1;
		}
		else {
			if($gen == ''){
				return 0;
			}
		}
	}
	$mysqli->query("UPDATE boom_users SET user_gen = '" . time() . "' WHERE user_id = '{$data['user_id']}'");
	$mysqli->query("INSERT INTO boom_gen ( news_poster, news_message, news_file, news_file_type, news_date ) VALUE ('{$data['user_id']}', '$gen', '$gen_file', '$file_type', '" . time() . "')");
	$gen_id = $mysqli->insert_id;
	if($file_ok == 1){
		$mysqli->query("UPDATE boom_upload SET file_complete = '1', relative_post = '$gen_id' WHERE file_key = '$post_file' AND file_user = '{$data['user_id']}'");			
	}
	updateAllNotify();
	redisUpdateUser($data['user_id']);
	return showNewsPostgen($gen_id);
}


// end of functions
if(isset($_POST['add_news'], $_POST['post_file'])){
    echo 0;
    die();
}
if(isset($_POST['content']) && isset($_POST['reply_news']) && rwsCanView('diary')){
	echo sxReply();
	die();
}
if(isset($_POST['like_news'], $_POST['like_type']) && canLikeAdvNews() ){
	echo swNewsLike();
	die();
}
if(isset($_POST['more_news'])){
	echo moreNewsgen();
	die();
}
if(isset($_POST['id'], $_POST['load_news_comment'])){
	echo loadSxComment();
	die();
}
if(isset($_POST['current'], $_POST['id'], $_POST['load_news_reply'])){
	echo moreSxComment();
	die();
}
if(isset($_POST['delete_news_reply'])){
	echo deleteSwReply();
	die();
}
if(isset($_POST['remove_news'])){
    $legacyDeleteId = (int)$_POST['remove_news'];
    $legacyDeletePost = rwsDiaryById($legacyDeleteId);
    $ownerCanDelete = $legacyDeletePost && rwsCanAct('diary','delete',(int)$legacyDeletePost['news_poster']);
    if(canDelPostAdvNews() || $ownerCanDelete){
        echo deleteSw();
    }
    else {
        echo 1;
    }
    die();
}


if(isset($_POST['mstatic'],$_POST['pin'])){
    $mstatic=(int)$_POST['mstatic'];$pin=(int)$_POST['pin'];$post=rwsDiaryById($mstatic);
    if($post && rwsCanAct('diary','pin',(int)$post['news_poster'])){$mysqli->query("UPDATE boom_gen SET static='{$pin}' WHERE id='{$mstatic}'");echo 1;}else{echo 0;}
    die();
}

die();
?>