<?php
require(__DIR__ . '/../config_session.php');

$cnmFunctions = BOOM_PATH . '/addons/chat_news_manager/system/functions.php';
if (is_file($cnmFunctions)) {
	require_once $cnmFunctions;
}
$cnmOn = function_exists('cnmIsEnabled') && cnmIsEnabled() && cnmEnsureSchema();

function postSystemNews(){
	global $mysqli, $data;
	if (!setPost('content')){
		return;
	}
	if (!canPostNews()){
		return boomCode(0);
	}
	$content = escape($_POST['content']);
	$comment = isset($_POST['comment']) ? 1 : 0;
	$like = isset($_POST['like']) ? 1 : 0;
	$post_file = '';
	$file_type = '';
	$news_file = '';
	$file_ok = 0;
	if (isset($_POST['post_file']) && $_POST['post_file'] != ''){
		$post_file = escape($_POST['post_file']);
		$get_file = $mysqli->query("SELECT * FROM boom_upload WHERE file_key = '$post_file' AND file_user = '{$data['user_id']}' AND file_complete = '0'");
		if ($get_file->num_rows > 0){
			$file = $get_file->fetch_assoc();
			$news_file = 'upload/news/' . $file['file_name'];
			$file_type = $file['file_type'];
			$file_ok = 1;
		}
	}
	if ($content == '' && $news_file == ''){
		return boomError('error');
	}
	$mysqli->query("UPDATE boom_users SET user_news = '" . time() . "' WHERE user_id = '{$data['user_id']}'");
	$mysqli->query("INSERT INTO boom_news (news_poster, news_message, news_file_type, news_file, news_date, news_comment, news_like) VALUES ('{$data['user_id']}', '$content', '$file_type', '$news_file', '" . time() . "', '$comment', '$like')");
	$last_id = $mysqli->insert_id;
	if ($file_ok == 1){
		$mysqli->query("UPDATE boom_upload SET file_complete = '1', relative_post = '$last_id' WHERE file_key = '$post_file' AND file_user = '{$data['user_id']}'");
	}
	addExp('post');
	redisUpdateUser($data['user_id']);
	updateAllNotify();
	return batch(
		batchHideModal(),
		batchSuccess('action_complete'),
		batchPrepend('container_news', showNewsPost($last_id))
	);
}

function newsReply(){
    global $mysqli, $data, $cnmOn;
    if (!setPost('id')) return;
    if (!canReplyNews()) return boomCode(0);
    $id = escape($_POST['id'], true);
    $content = isset($_POST['content']) ? escape($_POST['content']) : '';
    $replyTo = isset($_POST['reply_to']) ? escape($_POST['reply_to'], true) : 0;
    if ($content === '') return boomError('error');
    $news = newsDetails($id);
    if (empty($news) || !allowNewsComment($news)) return boomCode(0);
    $replyTo = $cnmOn ? (int)$replyTo : 0;
    if ($replyTo > 0) {
        $parent = $mysqli->query("SELECT reply_id FROM boom_news_reply WHERE reply_id='{$replyTo}' AND parent_id='{$id}' LIMIT 1");
        if (!$parent || !$parent->num_rows) return boomError('error');
    }
    $owner = (int)$news['news_poster'];
    if ($cnmOn) {
        $stmt = $mysqli->prepare('INSERT INTO boom_news_reply (parent_id,reply_user,reply_content,reply_date,reply_uid,reply_parent) VALUES (?,?,?,?,?,?)');
        if (!$stmt) return boomError('error');
        $uid = (int)$data['user_id']; $date = time();
        $stmt->bind_param('iisiii', $id, $uid, $content, $date, $owner, $replyTo);
        $saved = $stmt->execute(); $lastId = (int)$stmt->insert_id; $stmt->close();
        if (!$saved) return boomError('error');
    } else {
        $mysqli->query("INSERT INTO boom_news_reply (parent_id,reply_user,reply_content,reply_date) VALUES ('$id','{$data['user_id']}','$content','".time()."')");
        $lastId = (int)$mysqli->insert_id;
    }
    $get = $mysqli->query("SELECT boom_news_reply.*,boom_users.* FROM boom_news_reply JOIN boom_users ON boom_news_reply.reply_user=boom_users.user_id WHERE boom_news_reply.reply_id='{$lastId}' LIMIT 1");
    if (!$get || !$get->num_rows) return boomError('error');
    $reply = $get->fetch_assoc();
    $html = $cnmOn ? cnmRenderReplyTree($reply,'news',$id) : newsReplyTemplate($reply);
    $total = newsReplyCount($id);
    if ($replyTo > 0 && $cnmOn) {
        return batch(batchSuccess('action_complete'), batchAppend('cnm-thread-'.$replyTo, $html), ['etype'=>'load_content','eitem'=>'nrepcount'.$id,'econtent'=>$total]);
    }
    return batch(batchSuccess('action_complete'), batchPrepend('comment_container'.$id, $html), ['etype'=>'load_content','eitem'=>'nrepcount'.$id,'econtent'=>$total]);
}

function newsLike(){
	global $mysqli, $data;
	if (!setPost('id', 'type')){
		return;
	}
	$id = escape($_POST['id'], true);
	$type = escape($_POST['type'], true);
	$news = newsDetails($id);
	if (empty($news)){
		return boomCode(0);
	}
	if (!allowNewsLikes($news)){
		return boomCode(0);
	}
	$check = $mysqli->query("SELECT * FROM boom_news_like WHERE like_post = '$id' AND uid = '{$data['user_id']}'");
	if ($check->num_rows > 0){
		$like = $check->fetch_assoc();
		if ($like['like_type'] == $type){
			$mysqli->query("DELETE FROM boom_news_like WHERE id = '{$like['id']}'");
			return batch(
				['etype' => 'load_content', 'eitem' => 'newslike' . $id, 'econtent' => getLikes($id, 0, 'news')]
			);
		}
		else {
			$mysqli->query("UPDATE boom_news_like SET like_type = '$type' WHERE id = '{$like['id']}'");
			return batch(
				['etype' => 'load_content', 'eitem' => 'newslike' . $id, 'econtent' => getLikes($id, $type, 'news')]
			);
		}
	}
	else {
		$mysqli->query("INSERT INTO boom_news_like (like_post, uid, like_type, like_date) VALUES ('$id', '{$data['user_id']}', '$type', '" . time() . "')");
		return batch(
			['etype' => 'load_content', 'eitem' => 'newslike' . $id, 'econtent' => getLikes($id, $type, 'news')]
		);
	}
}

function moreNews(){
    global $mysqli, $data;
    if (!setPost('last')) return;
    $offset = max(0, (int)$_POST['last']);
    $order = function_exists('cnmNewsOrderBy') && function_exists('cnmIsEnabled') && cnmIsEnabled() ? cnmNewsOrderBy() : 'news_date DESC, id DESC';
    $list = '';
    $rows = $mysqli->query("SELECT id FROM boom_news ORDER BY {$order} LIMIT {$offset},10");
    if ($rows) while ($row = $rows->fetch_assoc()) $list .= showNewsPost((int)$row['id']);
    if ($list === '') return batch(batchHide('load_more_news'));
    $next = $offset + 10;
    $countQ = $mysqli->query('SELECT COUNT(id) AS total FROM boom_news');
    $total = $countQ ? (int)$countQ->fetch_assoc()['total'] : 0;
    $actions = array(batchAppend('container_news',$list), batchAttr('news_counter','data-last',$next));
    if ($next >= $total) $actions[] = batchHide('load_more_news');
    return batch(...$actions);
}

function newsReplyTemplate($reply){
	return boomTemplate('element/news_reply', $reply);
}

function loadNewsComment(){
    global $mysqli, $cnmOn;
    if (!setPost('id','last')) return;
    $id = escape($_POST['id'], true); $last = max(0,(int)$_POST['last']);
    if ($last < 1) return boomCode(0);
    $filter = $cnmOn ? ' AND r.reply_parent=0 ' : '';
    $q = $mysqli->query("SELECT r.*,u.* FROM boom_news_reply r JOIN boom_users u ON r.reply_user=u.user_id WHERE r.parent_id='{$id}' AND r.reply_id<'{$last}' {$filter} ORDER BY r.reply_id DESC LIMIT 5");
    $list=''; $next=0;
    if ($q) while($reply=$q->fetch_assoc()) { $list .= $cnmOn ? cnmRenderReplyTree($reply,'news',$id) : newsReplyTemplate($reply); $next=(int)$reply['reply_id']; }
    if ($list==='') return batch(batchHide('comment_last'.$id));
    $remaining = $cnmOn ? $mysqli->query("SELECT reply_id FROM boom_news_reply WHERE parent_id='{$id}' AND reply_parent=0 AND reply_id<'{$next}' LIMIT 1") : $mysqli->query("SELECT reply_id FROM boom_news_reply WHERE parent_id='{$id}' AND reply_id<'{$next}' LIMIT 1");
    $actions=array(batchAppend('comment_container'.$id,$list),batchAttr('comment_last'.$id,'data-last',$next));
    if (!$remaining || !$remaining->num_rows || $next < 1) $actions[]=batchHide('comment_last'.$id);
    return batch(...$actions);
}

function moreNewsComment(){
	global $mysqli, $data;
	if (!setPost('id', 'last')){
		return;
	}
	$id = escape($_POST['id'], true);
	$last = escape($_POST['last'], true);
	$list = '';
	$get_reply = $mysqli->query("SELECT * FROM boom_news_reply WHERE parent_id = '$id' ORDER BY reply_date ASC LIMIT $last, 5");
	while ($r = $get_reply->fetch_assoc()){
		$list .= newsReplyTemplate($r);
	}
	if ($list == ''){
		return boomCode(0);
	}
	return boomCode(1, $list);
}

function deleteNewsReply(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$reply = $mysqli->query("SELECT * FROM boom_news_reply WHERE reply_id = '$id'");
	if ($reply->num_rows < 1){
		return boomCode(0);
	}
	$r = $reply->fetch_assoc();
	if (!canDeleteNewsReply($r)){
		return boomCode(0);
	}
	if (isset($GLOBALS['cnmOn']) && $GLOBALS['cnmOn']) {
        cnmDeleteReplyBranch('news', (int)$r['parent_id'], (int)$id);
    } else {
        $mysqli->query("DELETE FROM boom_news_reply WHERE reply_id = '$id'");
    }
	return batch(
		batchHideModal(),
		batchSuccess('action_complete'),
		batchDelete('nreply' . $id),
        ['etype'=>'load_content','eitem'=>'nrepcount'.$r['parent_id'],'econtent'=>newsReplyCount($r['parent_id'])]
	);
}

function deleteNews(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$news = newsDetails($id);
	if (empty($news)){
		return boomCode(0);
	}
	if (!canDeleteNews($news)){
		return boomCode(0);
	}
	if ($news['news_file'] != '' && $news['news_file_type'] != ''){
		$old_file = BOOM_PATH . '/' . $news['news_file'];
		if (file_exists($old_file)){
			unlink($old_file);
		}
	}
	if (isset($GLOBALS['cnmOn']) && $GLOBALS['cnmOn']) { $mysqli->query("DELETE FROM boom_chat_news_meta WHERE news_id = '$id'"); $mysqli->query("DELETE FROM boom_chat_comment_reactions WHERE scope='news' AND post_id = '$id'"); }
    $mysqli->query("DELETE FROM boom_news WHERE id = '$id'");
	$mysqli->query("DELETE FROM boom_news_reply WHERE parent_id = '$id'");
	$mysqli->query("DELETE FROM boom_news_like WHERE like_post = '$id'");
	return batch(
		batchHideModal(),
		batchSuccess('action_complete'),
		batchDelete('boom_news' . $id)
	);
}

function saveNewsOptions(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$news = newsDetails($id);
	if (empty($news)){
		return boomCode(0);
	}
	if ($news['user_id'] != $data['user_id'] && !isStaff($data)){
		return boomCode(0);
	}
	$comment = isset($_POST['news_comment']) ? 1 : 0;
	$like = isset($_POST['news_like']) ? 1 : 0;
	$mysqli->query("UPDATE boom_news SET news_comment = '$comment', news_like = '$like' WHERE news_id = '$id'");
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}

if (isset($_POST['acu_add_news'])){
	echo postSystemNews();
}
else if (isset($_POST['acu_nreply'])){
	echo newsReply();
}
else if (isset($_POST['acu_like_news'])){
	echo newsLike();
}
else if (isset($_POST['acu_more_news'])){
	echo moreNews();
}
else if (isset($_POST['acu_load_nreply'])){
	echo loadNewsComment();
}
else if (isset($_POST['acu_more_nreply'])){
	echo moreNewsComment();
}
else if (isset($_POST['svs_noptions'])){
	echo saveNewsOptions();
}
else if (isset($_POST['acs_del_news'])){
	echo deleteNews();
}
else if (isset($_POST['acu_del_nreply'])){
	echo deleteNewsReply();
}
die();
?>
