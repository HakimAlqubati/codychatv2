<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
$target = escape($_POST['target'], true);
$user = userProfileDetails($target);

if(empty($user)){
	die();
}

if(!canModifyAbout($user)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="staff_about_form" data-boom="action/action_users" name="svs_about" data-target="<?php echo $user['user_id']; ?>">
		<div class="setting_element">
			<p class="label"><?php echo $lang['about_me']; ?></p>
			<textarea id="admin_user_about" class="large_textarea about_area full_textarea form_data" name="about" spellcheck="false" maxlength="800" ><?php echo $user['user_about']; ?></textarea>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="staff_about_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean(), 500);
?>