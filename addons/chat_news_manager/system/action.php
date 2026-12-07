<?php
$load_addons = 'chat_news_manager';
require('../../../system/config_addons.php');
require_once __DIR__ . '/functions.php';

function cnmActionError(){ return boomError('error'); }
function cnmSafeRemoveNewsMedia($path){
    if (!is_string($path) || strpos($path, 'upload/news/') !== 0) return;
    $full = BOOM_PATH . '/' . $path;
    if (is_file($full)) @unlink($full);
}
function cnmSaveNews(){
    global $mysqli;
    if (!cnmCanEditNews() || !setPost('id')) return cnmActionError();
    $id = escape($_POST['id'], true);
    $news = newsDetails($id);
    if (empty($news)) return cnmActionError();
    $content = isset($_POST['content']) ? escape(clearBreak($_POST['content'])) : '';
    $removeMedia = !empty($_POST['remove_media']);
    $newKey = isset($_POST['post_file']) ? escape($_POST['post_file']) : '';
    $oldFile = (string)$news['news_file'];
    $oldType = (string)$news['news_file_type'];
    $file = $oldFile; $type = $oldType;
    if ($removeMedia) { $file = ''; $type = ''; }
    if ($newKey !== '') {
        $upload = $mysqli->query("SELECT * FROM boom_upload WHERE file_key='{$newKey}' AND file_user='{$GLOBALS['data']['user_id']}' AND file_zone='news' AND file_complete='0' LIMIT 1");
        if (!$upload || !$upload->num_rows) return cnmActionError();
        $u = $upload->fetch_assoc();
        $file = 'upload/news/' . basename($u['file_name']);
        $type = $u['file_type'];
    }
    if ($content === '' && $file === '') return cnmActionError();
    $stmt = $mysqli->prepare('UPDATE boom_news SET news_message=?, news_file=?, news_file_type=? WHERE id=? LIMIT 1');
    if (!$stmt) return cnmActionError();
    $stmt->bind_param('sssi', $content, $file, $type, $id);
    $saved = $stmt->execute(); $stmt->close();
    if (!$saved) return cnmActionError();
    if ($newKey !== '') $mysqli->query("UPDATE boom_upload SET file_complete='1', relative_post='{$id}' WHERE file_key='{$newKey}' AND file_user='{$GLOBALS['data']['user_id']}' LIMIT 1");
    if ($oldFile !== $file) {
        cnmSafeRemoveNewsMedia($oldFile);
        $mysqli->query("DELETE FROM boom_upload WHERE file_zone='news' AND relative_post='{$id}'");
        if ($newKey !== '') $mysqli->query("UPDATE boom_upload SET file_complete='1', relative_post='{$id}' WHERE file_key='{$newKey}' AND file_user='{$GLOBALS['data']['user_id']}' LIMIT 1");
    }
    cnmEnsureSchema();
    $now = time();
    $mysqli->query("INSERT INTO boom_chat_news_meta (news_id,edited_at) VALUES ('{$id}','{$now}') ON DUPLICATE KEY UPDATE edited_at=VALUES(edited_at)");
    return batch(batchHideModal(), batchSuccess('action_complete'), batchReplace('boom_news'.$id, showNewsPost($id)));
}
function cnmToggleNewsPin(){
    global $mysqli;
    if (!cnmCanPinNews() || !setPost('id')) return cnmActionError();
    $id = escape($_POST['id'], true);
    if (empty(newsDetails($id))) return cnmActionError();
    cnmEnsureSchema();
    $meta = cnmNewsMeta($id);
    $pin = $meta['pinned'] ? 0 : 1;
    $at = $pin ? time() : 0;
    $mysqli->query("INSERT INTO boom_chat_news_meta (news_id,pinned,pinned_at) VALUES ('{$id}','{$pin}','{$at}') ON DUPLICATE KEY UPDATE pinned=VALUES(pinned),pinned_at=VALUES(pinned_at)");
    return batch(batchSuccess('action_complete'), batchReplace('boom_news'.$id, showNewsPost($id)), batchAction('cnmSortNews'));
}
function cnmCommentReact(){
    global $mysqli, $data;
    if (!setPost('id','scope','type','post')) return cnmActionError();
    $replyId = escape($_POST['id'], true); $postId = escape($_POST['post'], true);
    $scope = $_POST['scope'] === 'wall' ? 'wall' : 'news'; $type = escape($_POST['type'], true);
    if ($type < 1 || $type > 4 || !boomAllow(1)) return cnmActionError();
    $table = $scope === 'wall' ? 'boom_post_reply' : 'boom_news_reply';
    if ($scope === 'wall') {
        if (!canPostAction($postId)) return cnmActionError();
        $parentPost = wallDetails($postId);
        if (empty($parentPost) || !allowWallLikes($parentPost)) return cnmActionError();
    } else {
        $parentPost = newsDetails($postId);
        if (empty($parentPost) || !allowNewsLikes($parentPost)) return cnmActionError();
    }
    $q = $mysqli->query("SELECT reply_id FROM {$table} WHERE reply_id='{$replyId}' AND parent_id='{$postId}' LIMIT 1");
    if (!$q || !$q->num_rows) return cnmActionError();
    $old = $mysqli->query("SELECT reaction_id,reaction FROM boom_chat_comment_reactions WHERE scope='{$scope}' AND reply_id='{$replyId}' AND user_id='{$data['user_id']}' LIMIT 1");
    if ($old && $old->num_rows) {
        $row = $old->fetch_assoc();
        if ((int)$row['reaction'] === (int)$type) $mysqli->query("DELETE FROM boom_chat_comment_reactions WHERE reaction_id='{$row['reaction_id']}'");
        else $mysqli->query("UPDATE boom_chat_comment_reactions SET reaction='{$type}',created_at='".time()."' WHERE reaction_id='{$row['reaction_id']}'");
    } else {
        $mysqli->query("INSERT INTO boom_chat_comment_reactions (scope,reply_id,post_id,user_id,reaction,created_at) VALUES ('{$scope}','{$replyId}','{$postId}','{$data['user_id']}','{$type}','".time()."')");
    }
    $replyQ = $mysqli->query("SELECT * FROM {$table} WHERE reply_id='{$replyId}' LIMIT 1");
    $reply = $replyQ->fetch_assoc();
    return batch(batchReplace('cnm-reactions'.$replyId, cnmCommentReactionBar($reply, $scope)));
}
if (isset($_POST['cnm_save_news'])) echo cnmSaveNews();
else if (isset($_POST['cnm_toggle_pin'])) echo cnmToggleNewsPin();
else if (isset($_POST['cnm_comment_react'])) echo cnmCommentReact();
die();
?>
