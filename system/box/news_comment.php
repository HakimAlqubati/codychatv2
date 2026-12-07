<?php
require(__DIR__ . '/../config_session.php');
$cnmFile = BOOM_PATH . '/addons/chat_news_manager/system/functions.php';
if (is_file($cnmFile)) require_once $cnmFile;
$id = escape($_POST['id'], true);
$cnmOn = function_exists('cnmIsEnabled') && cnmIsEnabled() && cnmEnsureSchema();
function getNewsComments($id, $limit, $cnmOn = false){
    global $mysqli, $lang;
    $filter = $cnmOn ? ' AND boom_news_reply.reply_parent=0 ' : '';
    $find = $mysqli->query("SELECT boom_news_reply.*,boom_users.* FROM boom_news_reply JOIN boom_users ON boom_news_reply.reply_user=boom_users.user_id WHERE boom_news_reply.parent_id='{$id}' {$filter} ORDER BY boom_news_reply.reply_id DESC LIMIT {$limit}");
    $count = $mysqli->query("SELECT COUNT(reply_id) AS reply_count FROM boom_news_reply WHERE parent_id='{$id}'");
    $moreCount = $cnmOn ? $mysqli->query("SELECT COUNT(reply_id) AS total FROM boom_news_reply WHERE parent_id='{$id}' AND reply_parent=0") : $count;
    $total = $count && $count->num_rows ? (int)$count->fetch_assoc()['reply_count'] : 0;
    $more = $moreCount && $moreCount->num_rows ? (int)$moreCount->fetch_assoc()['total'] : $total;
    $html=''; $last=0;
    if($find && $find->num_rows){
        while($reply=$find->fetch_assoc()){
            $html .= $cnmOn ? cnmRenderReplyTree($reply,'news',$id) : boomTemplate('element/news_reply',$reply);
            $last=(int)$reply['reply_id'];
        }
    } else { $html=emptyZone($lang['no_data']); }
    return array('last'=>$last,'comment'=>$html,'reply_count'=>$total,'more_count'=>$more);
}
$limit=2; $news=newsDetails($id); if(empty($news)) die();
$comment=getNewsComments($news['id'],$limit,$cnmOn);
start();
?>
<div class="tmargin25">
    <?php if(!muted() && allowNewsComment($news)){ ?>
    <div class="bpad20"><div class="reply_post">
        <form class="boom_submit btable" style="width:100%;table-layout:fixed" data-boom="action/action_news" name="acu_nreply" data-id="<?php echo $id; ?>" data-form-check="reply_content<?php echo $id; ?>">
            <div class="bcell_mid"><input type="hidden" class="form_data" name="reply_to" value="0"><input type="text" id="reply_content<?php echo $id; ?>" name="content" maxlength="500" placeholder="<?php echo $lang['comment_here']; ?>" class="add_comment full_input form_data"></div>
            <div class="bcell_mid" style="width:40px"><button type="submit" class="reg_button theme_btn send_btn" style="padding:0 10px;height:36px"><i class="fa fa-paper-plane"></i></button></div>
        </form>
    </div></div>
    <?php } ?>
    <div id="comment_container<?php echo $id; ?>"><?php echo $comment['comment']; ?></div>
    <?php if($comment['more_count'] > $limit && $comment['last'] > 0){ ?>
    <div id="comment_last<?php echo $id; ?>" class="vpad15 centered_element boom_load_request" data-boom="action/action_news" name="acu_load_nreply" data-id="<?php echo $id; ?>" data-last="<?php echo $comment['last']; ?>"><?php echo $lang['load_more']; ?></div>
    <?php } ?>
</div>
<?php echo boomModal(clean(), 500); ?>
