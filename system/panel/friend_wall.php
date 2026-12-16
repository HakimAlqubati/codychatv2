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

start();
?>
<div class="left_keep">
	<div class="pad15">
		<?php if(!muted()){ ?>
		<div class="cr_composer_card">
			<div class="cr_composer_head">
				<img src="<?php echo myAvatar($data['user_tumb']); ?>" alt=""/>
				<div>
					<div style="font-size:14.5px;font-weight:800;color:var(--cr-text);">انشر يومياتك</div>
					<div style="font-size:11.5px;color:var(--cr-text-muted);">شارك الأعضاء كلمة أو صورة أو فيديو</div>
				</div>
			</div>
			<div class="boom_request" data-boom="box/add_wall" style="cursor:pointer;">
				<div class="cr_composer_textarea" style="min-height:60px;display:flex;align-items:center;color:var(--cr-text-muted);">
					بماذا تفكر يا <?php echo htmlspecialchars($data['user_name'], ENT_QUOTES, 'UTF-8'); ?>؟
				</div>
				<div class="cr_composer_bar">
					<span class="cr_wpill"><i class="fa-regular fa-images" style="color:var(--cr-purple);"></i> صورة / فيديو</span>
					<button type="button" class="theme_btn small_button rounded_button"><i class="fa-solid fa-paper-plane"></i> نشر</button>
				</div>
			</div>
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
<?php
echo batch(
	batchHide('wall_notify'),
	batchLeftPanel(clean(), 'اليوميات')
);
?>
