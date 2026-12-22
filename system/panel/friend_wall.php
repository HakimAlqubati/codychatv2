<?php
require(__DIR__ . '/../config_session.php');

if(!useWall()){
	die();
}

$mysqli->query("UPDATE boom_users SET user_wall = 0 WHERE user_id = '{$data['user_id']}'");

$content = '';
$count = 0;

$find_friend = $mysqli->query("SELECT target FROM boom_friends WHERE hunter = '{$data['user_id']}' AND fstatus = '3'");
$friend_array = array($data['user_id']);
if($find_friend->num_rows > 0){
	while($add_friend = $find_friend->fetch_assoc()){
		array_push($friend_array, $add_friend['target']);
	}
}
$newarray = implode(", ", $friend_array);
$wall_post = $mysqli->query("SELECT boom_post.*, boom_users.*,
(SELECT count( parent_id ) FROM boom_post_reply WHERE parent_id = boom_post.post_id ) as reply_count,
(SELECT like_type FROM boom_post_like WHERE uid = '{$data['user_id']}' AND like_post = boom_post.post_id) as liked,
(SELECT count( post_id ) FROM boom_post WHERE post_user IN ($newarray)) as post_count
FROM boom_post, boom_users
WHERE boom_post.post_user = boom_users.user_id AND boom_post.post_user IN ($newarray)
ORDER BY boom_post.post_actual DESC LIMIT 10");

if($wall_post->num_rows > 0){
	while ($wall = $wall_post->fetch_assoc()){
		$count = $wall['post_count'];
		$content .= boomTemplate('element/wall_post', $wall);
	}
}
else {
	$content .= emptyZone($lang['wall_empty']);
}

$myUid = (int)$data['user_id'];
$myAv  = myAvatar($data['user_tumb']);

start();
?>
<div class="left_keep cr_wall_wrap">
	<div class="pad15">
		<div class="cr_wall_tabs" role="tablist">
			<button type="button" class="cr_wall_tab is_active" onclick="crWallFilter('all', this);">
				<i class="fa-solid fa-users"></i>
				<span>منشورات الأصدقاء</span>
			</button>
			<button type="button" class="cr_wall_tab" onclick="crWallFilter('mine', this);">
				<img src="<?php echo $myAv; ?>" alt="" class="cr_wall_tab_av"/>
				<span>صفحتي الشخصية</span>
			</button>
		</div>

		<?php if(!muted()){ ?>
		<div class="feed_compose boom_request" data-boom="box/add_wall" role="button" tabindex="0">
			<img class="feed_compose_av" src="<?php echo $myAv; ?>" alt=""/>
			<span class="feed_compose_pill">كتابة منشور جديد</span>
			<span class="feed_compose_btn" aria-hidden="true"><i class="fa-solid fa-plus"></i></span>
		</div>
		<?php } ?>

		<div id="container_wall">
			<?php echo $content; ?>
		</div>
		<?php if($count > 10){ ?>
		<div id="morenwall" class="centered_element vpad10">
			<button id="wall_counter" class="cr_wpill load_more boom_load_request" data-boom="action/action_wall" name="acu_more_wall" data-current="10" style="padding:8px 22px;">عرض المزيد <i class="fa-solid fa-arrow-down"></i></button>
		</div>
		<?php } ?>
	</div>
</div>
<script>
window.crWallFilter = function(mode, btn){
	var $btn = $(btn);
	$btn.closest('.cr_wall_tabs').find('.cr_wall_tab').removeClass('is_active');
	$btn.addClass('is_active');
	var myId = <?php echo $myUid; ?>;
	var $items = $('#container_wall .post_element');
	$('#cr_wall_mine_empty').remove();
	if(mode === 'mine'){
		var shown = 0;
		$items.each(function(){
			if(parseInt($(this).attr('data-uid'), 10) === myId){
				$(this).show();
				shown++;
			} else {
				$(this).hide();
			}
		});
		if(shown === 0 && $items.length > 0){
			$('#container_wall').append('<div id="cr_wall_mine_empty" class="empty_zone"><p class="sub_text">لا يوجد منشور لعرضه</p></div>');
		}
	} else {
		$items.show();
	}
};
</script>
<?php
echo batch(
	batchHide('wall_notify'),
	batchLeftPanel(clean(), 'منشورات الأصدقاء')
);
?>
