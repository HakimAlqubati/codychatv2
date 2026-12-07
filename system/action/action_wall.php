<?php
require(__DIR__ . '/../config_session.php');

if (!useWall()) {
    die();
}
$cnmFile = BOOM_PATH . '/addons/chat_news_manager/system/functions.php';
if (is_file($cnmFile)) require_once $cnmFile;
$cnmOn = function_exists('cnmIsEnabled') && cnmIsEnabled() && cnmEnsureSchema();

function userPostWall()
{
    global $mysqli, $setting, $data;

    if (postBlocked() || !useWall()) {
        return boomError('error');
    }

    if (!boomAllow(1)) {
        return boomError('error');
    }

    $content = '';
    if (isset($_POST['content'])) {
        $content = clearBreak($_POST['content']);
        $content = escape($content);
    }
    $post_file = isset($_POST['post_file']) ? escape($_POST['post_file']) : '';
    $comment = isset($_POST['comment']) ? 1 : 0;
    $like = isset($_POST['like']) ? 1 : 0;
    $file_content = '';
    $file_type = '';
    $file_ok = 0;

    if (wallLimit()) {
        return boomError('act_limit');
    }

    $content = wordFilter($content);

    if (empty($content) && empty($post_file)) {
        return boomError('error');
    }

    if ($post_file != '') {
        $get_file = $mysqli->query("SELECT * FROM boom_upload WHERE file_key = '$post_file' AND file_user = '{$data['user_id']}' AND file_complete = '0'");
        if ($get_file->num_rows > 0) {
            $file = $get_file->fetch_assoc();
            $file_content = 'upload/wall/' . $file['file_name'];
            $file_type = $file['file_type'];
            $file_ok = 1;
        } else {
            if ($content == '') {
                return boomError('error');
            }
        }
    }

    if (strlen($content) < 2000) {
        $mysqli->query("INSERT INTO boom_post (post_comment, post_like, post_date, post_user, post_content, post_file, post_file_type, post_actual) VALUES ('$comment', '$like', '" . time() . "', '{$data['user_id']}', '$content', '$file_content', '$file_type', '" . time() . "')");
        $postid = $mysqli->insert_id;
        if ($file_ok == 1) {
            $mysqli->query("UPDATE boom_upload SET file_complete = '1', relative_post = '$postid' WHERE file_key = '$post_file' AND file_user = '{$data['user_id']}'");
        }

        $list = getFriendList($data['user_id']);
        if (!empty($list)) {
            $time = time();
            $bsize = 200;
            foreach (array_chunk($list, $bsize) as $batch) {
                $batch_list = listThisArray($batch);
                $mysqli->query("UPDATE boom_users SET user_wall = '$time' WHERE user_id IN ($batch_list)");
            }
            redisListNotify($list);
        }

        addExp('post');
        return batch(
            batchHideModal(),
            batchSuccess('action_complete'),
            batchPrepend('container_wall', showWallPost($postid))
        );
    } else {
        return boomCode(2);
    }
}

function userWallReply()
{
    global $mysqli, $data, $cnmOn;
    if (postBlocked() || !useWall()) return boomError('error');
    $content = isset($_POST['content']) ? escape($_POST['content']) : '';
    $postId = isset($_POST['id']) ? escape($_POST['id'], true) : 0;
    $replyTo = isset($_POST['reply_to']) ? escape($_POST['reply_to'], true) : 0;
    if (wallLimit() || !boomAllow(1) || $content === '' || strlen($content) >= 1001) return boomError('error');
    $content = wordFilter($content);
    if (!canPostAction($postId)) return boomError('error');
    $wall = wallDetails($postId);
    if (empty($wall) || !allowWallComment($wall)) return boomError('error');
    $replyTo = $cnmOn ? (int)$replyTo : 0;
    if ($replyTo > 0) {
        $parent = $mysqli->query("SELECT reply_id FROM boom_post_reply WHERE reply_id='{$replyTo}' AND parent_id='{$postId}' LIMIT 1");
        if (!$parent || !$parent->num_rows) return boomError('error');
    }
    $owner = (int)$wall['post_user'];
    if ($cnmOn) {
        $stmt = $mysqli->prepare('INSERT INTO boom_post_reply (parent_id,reply_uid,reply_date,reply_user,reply_content,reply_parent) VALUES (?,?,?,?,?,?)');
        if (!$stmt) return boomError('error');
        $uid=(int)$data['user_id']; $date=time();
        $stmt->bind_param('iiiisi', $postId, $owner, $date, $uid, $content, $replyTo);
        $saved=$stmt->execute(); $lastId=(int)$stmt->insert_id; $stmt->close();
        if (!$saved) return boomError('error');
    } else {
        $mysqli->query("INSERT INTO boom_post_reply (parent_id,reply_uid,reply_date,reply_user,reply_content) VALUES ('{$postId}','{$owner}','".time()."','{$data['user_id']}','$content')");
        $lastId=(int)$mysqli->insert_id;
    }
    $mysqli->query("UPDATE boom_post SET post_actual='".time()."' WHERE post_id='{$postId}'");
    if (!mySelf($owner)) boomNotify('reply', array('hunter'=>$data['user_id'],'target'=>$owner,'source'=>'post','sourceid'=>$postId,'custom'=>$lastId,'icon'=>'reply','class'=>'show_post','data'=>$postId));
    $q=$mysqli->query("SELECT boom_post_reply.*,boom_users.* FROM boom_post_reply JOIN boom_users ON boom_post_reply.reply_user=boom_users.user_id WHERE boom_post_reply.reply_id='{$lastId}' LIMIT 1");
    if (!$q || !$q->num_rows) return boomError('error');
    $reply=$q->fetch_assoc();
    $html=$cnmOn ? cnmRenderReplyTree($reply,'wall',$postId) : boomTemplate('element/wall_reply',$reply);
    $total=wallReplyCount($postId);
    if ($replyTo > 0 && $cnmOn) return batch(batchSuccess('action_complete'),batchAppend('cnm-thread-'.$replyTo,$html),['etype'=>'load_content','eitem'=>'repcount'.$postId,'econtent'=>$total]);
    return batch(batchSuccess('action_complete'),batchPrepend('comment_container'.$postId,$html),['etype'=>'load_content','eitem'=>'repcount'.$postId,'econtent'=>$total]);
}

function userMoreWall()
{
    global $mysqli, $data;

    $of = escape($_POST["offset"], true);
    $wall_content = '';
    $find_friend = $mysqli->query("SELECT target FROM boom_friends WHERE hunter = '{$data['user_id']}' AND fstatus = '3'");
    $friend_array = array($data['user_id']);

    if ($find_friend->num_rows > 0) {
        while ($add_friend = $find_friend->fetch_assoc()) {
            array_push($friend_array, $add_friend['target']);
        }
    }

    $newarray = implode(", ", $friend_array);
    $wall_post = $mysqli->query("
        SELECT boom_post.*, boom_users.*,
        (SELECT count(parent_id) FROM boom_post_reply WHERE parent_id = boom_post.post_id) as reply_count,
        (SELECT like_type FROM boom_post_like WHERE uid = '{$data['user_id']}' AND like_post = boom_post.post_id) as liked
        FROM boom_post, boom_users
        WHERE boom_post.post_user = boom_users.user_id AND boom_post.post_user IN ($newarray)
        ORDER BY boom_post.post_actual DESC LIMIT 10 OFFSET $of
    ");

    if ($wall_post->num_rows > 0) {
        while ($wall = $wall_post->fetch_assoc()) {
            $wall_content .= boomTemplate('element/wall_post', $wall);
        }
    } else {
        return boomCode(0);
    }

    return boomCode(1, array('data' => $wall_content));
}

function userPostLike()
{
    global $mysqli, $setting, $data;

    $id = escape($_POST["like"], true);
    $type = escape($_POST["like_type"], true);

    if (!boomAllow(1)) {
        return '';
    }

    if (!canPostAction($id)) {
        return boomCode(0);
    }

    $like_result = $mysqli->query("SELECT post_user, post_like, (SELECT like_type FROM boom_post_like WHERE like_post = '$id' AND uid = '{$data['user_id']}') AS type FROM boom_post WHERE post_id = '$id'");

    if ($like_result->num_rows > 0) {
        $like = $like_result->fetch_assoc();

        if (!allowWallLikes($like)) {
            return boomCode(0);
        }

        $mysqli->query("DELETE FROM boom_post_like WHERE like_post = '$id' AND uid = '{$data['user_id']}'");
        $mysqli->query("DELETE FROM boom_notification WHERE notifier = '{$data['user_id']}' AND notify_id = '$id' AND notify_type = 'like'");

        if ($like['type'] == $type) {
            updateNotify($like['post_user']);
            return batch(
                ['etype' => 'load_content', 'eitem' => 'like' . $id, 'econtent' => getLikes($id, 0, 'wall')]
            );
        } else {
            $mysqli->query("INSERT INTO boom_post_like (uid, liked_uid, like_type, like_post, like_date) VALUE ('{$data['user_id']}', '{$like['post_user']}', $type, '$id', '" . time() . "')");
            if (!mySelf($like['post_user'])) {
                boomNotify('like', array('hunter' => $data['user_id'], 'target' => $like['post_user'], 'source' => 'post', 'sourceid' => $id, 'custom' => $type, 'icon' => 'preact', 'class' => 'show_post', 'data' => $id));
            }
            return batch(
                ['etype' => 'load_content', 'eitem' => 'like' . $id, 'econtent' => getLikes($id, $type, 'wall')]
            );
        }
    } else {
        return boomCode(0);
    }
}

function userLoadComment()
{
    global $mysqli, $data, $lang;

    $id = escape($_POST["id"], true);

    if (!boomAllow(1)) {
        return boomError('error');
    }

    if (!canPostAction($id)) {
        return boomError('error');
    }

    $load_reply = '';
    $reply_count = 0;
    $find_reply = $mysqli->query("
        SELECT boom_post_reply.*, boom_users.*,
        (SELECT count(reply_id) FROM boom_post_reply WHERE parent_id = '$id') as reply_count
        FROM boom_post_reply, boom_users
        WHERE boom_post_reply.parent_id = '$id' AND boom_post_reply.reply_user = boom_users.user_id
        ORDER BY boom_post_reply.reply_id DESC LIMIT 10
    ");

    if ($find_reply->num_rows > 0) {
        while ($reply = $find_reply->fetch_assoc()) {
            $load_reply .= boomTemplate('element/wall_reply', $reply);
            $reply_count = $reply['reply_count'];
        }
    }

    $more = ($reply_count > 10)
        ? '<a onclick="moreComment(this,' . $id . ')" class="theme_color text_small more_comment">' . $lang['view_more_comment'] . '</a>'
        : 0;

    return boomCode(1, array("reply" => $load_reply, "more" => $more));
}

function userLoadReply()
{
    global $mysqli, $data, $lang;

    $id = escape($_POST["id"], true);
    $offset = escape($_POST["current"], true);

    if (!boomAllow(1)) {
        return boomError('error');
    }

    if (!canPostAction($id)) {
        return boomError('error');
    }

    $reply_comment = '';
    $find_reply = $mysqli->query("
        SELECT boom_post_reply.*, boom_users.*
        FROM boom_post_reply, boom_users
        WHERE boom_post_reply.parent_id = '$id' AND boom_post_reply.reply_id < '$offset' AND boom_post_reply.reply_user = boom_users.user_id
        ORDER BY boom_post_reply.reply_id DESC LIMIT 20
    ");

    if ($find_reply->num_rows > 0) {
        while ($reply = $find_reply->fetch_assoc()) {
            $reply_comment .= boomTemplate('element/wall_reply', $reply);
        }
    } else {
        return boomCode(0);
    }

    return boomCode(1, array('data' => $reply_comment));
}

function userLoadWallCommentBatch(){
    global $mysqli, $cnmOn;
    if (!setPost('id','last')) return boomCode(0);
    $id=escape($_POST['id'],true); $last=max(0,(int)$_POST['last']);
    if ($last < 1 || !canPostAction($id)) return batch(batchHide('comment_last'.$id));
    $filter = $cnmOn ? ' AND r.reply_parent=0 ' : '';
    $q=$mysqli->query("SELECT r.*,u.* FROM boom_post_reply r JOIN boom_users u ON r.reply_user=u.user_id WHERE r.parent_id='{$id}' AND r.reply_id<'{$last}' {$filter} ORDER BY r.reply_id DESC LIMIT 5");
    $html=''; $next=0;
    if($q) while($reply=$q->fetch_assoc()){ $html .= $cnmOn ? cnmRenderReplyTree($reply,'wall',$id) : boomTemplate('element/wall_reply',$reply); $next=(int)$reply['reply_id']; }
    if($html==='') return batch(batchHide('comment_last'.$id));
    $filter = $cnmOn ? ' AND reply_parent=0 ' : '';
    $remaining=$mysqli->query("SELECT reply_id FROM boom_post_reply WHERE parent_id='{$id}' AND reply_id<'{$next}' {$filter} LIMIT 1");
    $actions=array(batchAppend('comment_container'.$id,$html),batchAttr('comment_last'.$id,'data-last',$next));
    if(!$remaining || !$remaining->num_rows || $next < 1) $actions[]=batchHide('comment_last'.$id);
    return batch(...$actions);
}

function deleteReply()
{
    global $mysqli, $data, $lang;

    $reply_id = escape($_POST['delete_reply'], true);
    $reply_info = $mysqli->query("
        SELECT boom_post_reply.*, boom_users.*
        FROM boom_post_reply, boom_users
        WHERE boom_post_reply.reply_id = '$reply_id' AND boom_users.user_id = boom_post_reply.reply_user
    ");

    if ($reply_info->num_rows == 1) {
        $reply = $reply_info->fetch_assoc();
        if (canDeleteWallReply($reply)) {
            if (isset($GLOBALS['cnmOn']) && $GLOBALS['cnmOn']) {
                cnmDeleteReplyBranch('wall', (int)$reply['parent_id'], (int)$reply_id);
            } else {
                $mysqli->query("DELETE FROM boom_post_reply WHERE reply_id = '$reply_id'");
            }
            $mysqli->query("DELETE FROM boom_notification WHERE notifier = '{$reply['reply_user']}' AND notify_id = '{$reply['parent_id']}' AND notify_custom = '$reply_id'");
            updateNotify($reply['reply_uid']);
            if (!mySelf($reply['user_id'])) {
                boomConsole('cwall_delete', array('hunter' => $data['user_id'], 'target' => $reply['user_id']));
            }
            $total = wallReplyCount($reply['parent_id']);
            return batch(
                batchHideModal(),
                batchSuccess('action_complete'),
                batchDelete('wreply' . $reply_id),
                ['etype' => 'load_content', 'eitem' => 'repcount' . $reply['parent_id'], 'econtent' => $total]
            );
        } else {
            return boomCode(0);
        }
    } else {
        return boomCode(0);
    }
}

function userDeleteWall()
{
    global $mysqli, $data, $lang;

    $post = escape($_POST["delete_wall_post"], true);
    $valid = $mysqli->query("
        SELECT boom_post.*, boom_users.*
        FROM boom_post, boom_users
        WHERE boom_post.post_id = '$post' AND boom_users.user_id = boom_post.post_user
    ");

    if ($valid->num_rows > 0) {
        $wall = $valid->fetch_assoc();
        if (!canDeleteWall($wall)) {
            return boomError('error');
        }
        if (isset($GLOBALS['cnmOn']) && $GLOBALS['cnmOn']) $mysqli->query("DELETE FROM boom_chat_comment_reactions WHERE scope='wall' AND post_id='$post'");
        $mysqli->query("DELETE FROM boom_post WHERE post_id = '$post'");
        $mysqli->query("DELETE FROM boom_post_reply WHERE parent_id = '$post'");
        $mysqli->query("DELETE FROM boom_notification WHERE notify_id = '$post' AND notify_source = 'post'");
        $mysqli->query("DELETE FROM boom_post_like WHERE like_post = '$post'");
        $mysqli->query("DELETE FROM boom_report WHERE report_post = '$post' AND report_type = 2");
        if ($mysqli->affected_rows > 0) {
            updateStaffNotify();
        }
        removeRelatedFile($post, 'wall');
        $list = getActiveFriendList($wall['user_id'], 1);
        updateListNotify($list);
        if (!mySelf($wall['user_id'])) {
            boomConsole('wall_delete', array('hunter' => $data['user_id'], 'target' => $wall['user_id']));
        } else {
            removeExp('post');
        }
        return batch(
            batchHideModal(),
            batchSuccess('action_complete'),
            batchDelete('boom_post' . $post)
        );
    } else {
        return boomCode(1);
    }
}

function saveWallOptions()
{
    global $mysqli, $setting, $data;

    $id = escape($_POST['post_id'], true);
    $comment = escape($_POST['post_comment'], true);
    $like = escape($_POST['post_like'], true);
    $wall = wallDetails($id);

    if (empty($wall)) {
        return boomError('error');
    }

    if (!mySelf($wall['post_user'])) {
        return boomError('error');
    }

    $val = array(0, 1);
    if (!validValue($comment, $val) || !validValue($like, $val)) {
        return boomError('error');
    }

    $mysqli->query("UPDATE boom_post SET post_comment = '$comment', post_like = '$like' WHERE post_id = '$id'");
    return boomSuccess('saved', array('data' => showWallPost($id)));
}

if (isset($_POST['acu_add_wall'])) {
    echo userPostWall();
    die();
}
if (isset($_POST['acu_reply_wall'])) {
    echo userWallReply();
    die();
}
if (isset($_POST['offset'], $_POST['load_more'], $_POST['load_more_wall'])) {
    echo userMoreWall();
    die();
}
if (isset($_POST['like'], $_POST['like_type'])) {
    echo userPostLike();
    die();
}
if (isset($_POST['delete_reply'])) {
    echo deleteReply();
    die();
}
if (isset($_POST['acu_load_wreply'])) {
    echo userLoadWallCommentBatch();
    die();
}
if (isset($_POST['id'], $_POST['load_comment'])) {
    echo userLoadComment();
    die();
}
if (isset($_POST['current'], $_POST['id'], $_POST['load_reply'])) {
    echo userLoadReply();
    die();
}
if (isset($_POST['delete_wall_post'])) {
    echo userDeleteWall();
    die();
}
if (isset($_POST['acu_del_wall'])) {
    $_POST['delete_wall_post'] = $_POST['id'];
    echo userDeleteWall();
    die();
}
if (isset($_POST['acu_del_wreply'])) {
    $_POST['delete_reply'] = $_POST['id'];
    echo deleteReply();
    die();
}
if (isset($_POST['post_id'], $_POST['post_comment'], $_POST['post_like'])) {
    echo saveWallOptions();
    die();
}
die();
