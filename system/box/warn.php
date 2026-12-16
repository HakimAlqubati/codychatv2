<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
if(!canWarn()){
	die();
}
$target = escape($_POST['target'], true);
$user = userDetails($target);

if(!canWarnUser($user)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="warn_form" data-boom="action/action" name="acs_add_action" data-action="warning" data-target="<?php echo $user['user_id']; ?>">
		<div class="setting_element">
			<p class="label"><?php echo $lang['message']; ?></p>
			<textarea maxlength="300" class="full_textarea small_textarea form_data" name="reason" type="text"/></textarea>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button delete_btn boom_form_request" data-form="warn_form"><?php echo $lang['warn']; ?></button>
	<button class="close_modal reg_button default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>