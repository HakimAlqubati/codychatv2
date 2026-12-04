<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
if(!canEditRoom()){
	die();
}

$target = escape($_POST['target'], true);
$user = userRoomDetails($target);

if(!canRoomAction($user, 6)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="rrank_form" data-boom="action/action_room" name="acu_room_rank" data-target="<?php echo $user['user_id']; ?>">
		<p class="label"><?php echo $lang['room_rank']; ?></p>
		<select class="form_data" name="rank">
			<?php echo listRoomRank($user['room_ranking']); ?>
		</select>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="rrank_form"><?php echo $lang['save']; ?></button>
	<button type="button" class="reg_button default_btn close_modal"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>