<?php
require(__DIR__ . '/../config_session.php');

$id = escape($_POST['id'], true);

function getWallComments($id, $limit){
	global $mysqli, $lang;

	$find_reply = $mysqli->query("
		SELECT boom_post_reply.*,boom_users.*
		FROM boom_post_reply
		JOIN boom_users ON boom_post_reply.reply_user = boom_users.user_id
		WHERE boom_post_reply.parent_id = '$id'
		ORDER BY boom_post_reply.reply_id DESC
		LIMIT $limit
	");
	
	$count_reply = $mysqli->query("
		SELECT COUNT(reply_id) AS reply_count
		FROM boom_post_reply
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
			$comment .= boomTemplate('element/wall_reply', $reply);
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
$wall = wallDetails($id);
$comment = getWallComments($wall['post_id'], $limit);
start();
?>
<div class="tmargin25">
	<?php if(!muted() && allowWallComment($wall)){ ?>
	<div class="bpad20">
		<div class="reply_post">
			<form class="boom_submit" data-boom="action/action_wall" name="acu_reply_wall" data-id="<?php echo $id; ?>" data-form-check="reply_content<?php echo $id; ?>">
				<input type="text" id="reply_content<?php echo $id; ?>" name="content" maxlength="500" placeholder="<?php echo $lang['comment_here']; ?>" class="add_comment full_input form_data">
			</form>
		</div>
	</div>
	<?php } ?>
	<div id="comment_container<?php echo $id; ?>">
		<?php echo $comment['comment']; ?>
	</div>
	<?php if($comment['reply_count'] > $limit){ ?>
	<div id="comment_last<?php echo $id; ?>" class="vpad15 centered_element boom_load_request" data-boom="action/action_wall" name="acu_load_wreply" data-id="<?php echo $id; ?>" data-last="<?php echo $comment['last']; ?>">
		load more
	</div>
	<?php } ?>
</div>
<?php echo boomModal(clean(), 500); ?>