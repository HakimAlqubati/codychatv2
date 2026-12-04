<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}

$target = escape($_POST['target'], true);
$user = userRoomDetails($target);

if(!canRoomAction($user, 5, 2)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="room_block_form" data-boom="action/action" name="acs_add_action" data-action="room_block" data-target="<?php echo $user['user_id']; ?>">
		<div class="setting_element">
			<p class="label"><?php echo $lang['duration']; ?></p>
			<select id="room_block_delay" class="form_data" name="delay">
				<?php echo optionMinutes(5, blockValues()); ?>
			</select>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['reason']; ?> <span class="sub_text text_xsmall"><?php echo $lang['optional']; ?></span></p>
			<textarea id="room_block_reason" maxlength="300" class="full_textarea small_textarea form_data" name="reason" type="text"></textarea>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button delete_btn boom_form_request" data-form="room_block_form"><?php echo $lang['block']; ?></button>
	<button class="close_modal reg_button default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>