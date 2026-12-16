<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
$target = escape($_POST['target'], true);
$user = userDetails($target);
if(!canModifyEmail($user)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="admin_email_form" data-boom="action/action_users" name="svs_email" data-form-check="set_user_email" data-target="<?php echo $user['user_id']; ?>">
		<div class="setting_element ">
			<p class="label"><?php echo $lang['email']; ?></p>
			<input id="set_user_email" class="full_input form_data" name="email" value="<?php echo $user['user_email']; ?>"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="admin_email_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>