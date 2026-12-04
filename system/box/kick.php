<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
if(!canKick()){
	die();
}
$target = escape($_POST['target'], true);
$user = userDetails($target);

if(!canKickUser($user)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="kick_form" data-boom="action/action" name="acs_add_action" data-action="kick" data-target="<?php echo $user['user_id']; ?>">
		<div class="setting_element">
			<p class="label"><?php echo $lang['duration']; ?></p>
			<select id="kick_delay" class="form_data" name="delay">
				<?php echo optionMinutes(5, kickValues()); ?>
			</select>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['reason']; ?> <span class="sub_text text_xsmall"><?php echo $lang['optional']; ?></span></p>
			<textarea id="kick_reason" maxlength="300" class="full_textarea small_textarea form_data" name="reason" type="text"/></textarea>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button delete_btn boom_form_request" data-form="kick_form"><?php echo $lang['kick']; ?></button>
	<button class="close_modal reg_button default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>