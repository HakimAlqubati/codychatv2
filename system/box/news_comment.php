<?php
require(__DIR__ . '/../config_session.php');

$id = escape($_POST['id'], true);

function getNewsComments($id, $limit){
	global $mysqli, $lang;

	$find_reply = $mysqli->query("
		SELECT boom_news_reply.*,boom_users.*
		FROM boom_news_reply
		JOIN boom_users ON boom_news_reply.reply_user = boom_users.user_id
		WHERE boom_news_reply.parent_id = '$id'
		ORDER BY boom_news_reply.reply_id DESC
		LIMIT $limit
	");
	
	$count_reply = $mysqli->query("
		SELECT COUNT(reply_id) AS reply_count
		FROM boom_news_reply
		WHERE parent_id = '$id'
	");
	
	$comment = '';
	$last = 0;
	$reply_count = 0;
	
	if($count_reply->num_rows > 0){
		$count_data = $count_reply->fetch_assoc();
		$reply_count = $count_data['reply_count'];
	}

	if($find_reply->num_rows > 0){
		while($reply = $find_reply->fetch_assoc()){
			$comment .= boomTemplate('element/news_reply', $reply);
			$last = $reply['reply_id'];
		}
	}
	else {
		$comment = emptyZone($lang['no_data']);
	}
	return array(
		'last' => $last,
		'comment' => $comment,
		'reply_count' => $reply_count,
	);
}

$limit = 8;
$news = newsDetails($id);
$comment = getNewsComments($news['id'], $limit);
start();
?>
<div class="tmargin25">
	<?php if(!muted() && allowNewsComment($news)){ ?>
	<div class="bpad20">
		<div class="reply_post">
			<form class="boom_submit btable" style="width:100%;table-layout:fixed" data-boom="action/action_news" name="acu_nreply" data-id="<?php echo $id; ?>" data-form-check="reply_content<?php echo $id; ?>">
				<div class="bcell_mid">
					<input type="text" id="reply_content<?php echo $id; ?>" name="content" maxlength="500" placeholder="<?php echo $lang['comment_here']; ?>" class="add_comment full_input form_data">
				</div>
				<div class="bcell_mid" style="width:40px">
					<button type="submit" class="reg_button theme_btn send_btn" style="padding:0 10px;height:36px"><i class="fa fa-paper-plane"></i></button>
				</div>
			</form>
		</div>
	</div>
	<?php } ?>
	<div id="comment_container<?php echo $id; ?>">
		<?php echo $comment['comment']; ?>
	</div>
	<?php if($comment['reply_count'] > $limit){ ?>
	<div id="comment_last<?php echo $id; ?>" class="vpad15 centered_element boom_load_request" data-boom="action/action_news" name="acu_load_nreply" data-id="<?php echo $id; ?>" data-last="<?php echo $comment['last']; ?>">
		load more
	</div>
	<?php } ?>
</div>
<?php echo boomModal(clean(), 500); ?>