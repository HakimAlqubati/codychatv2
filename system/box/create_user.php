<?php
require(__DIR__ . '/../config_session.php');
if(!canCreateUser()){ 
	die(); 
}
start();
?>
<div class="modal_content">
	<div id="new_user_form" data-boom="action/action_users" name="svs_add_user" data-form-check="nuser_name, nuser_pass, nuser_email">
		<div class="setting_element">
			<p class="label"><?php echo $lang['username']; ?></p>
			<input id="nuser_name" class="full_input form_data" name="name" type="text" maxlength="<?php echo $setting['max_username']; ?>" />
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['password']; ?></p>
			<input id="nuser_pass" class="full_input form_data" name="password"type="text" maxlength="30" />
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['email']; ?></p>
			<input id="nuser_email" class="full_input form_data" name="email" type="text" maxlength="80" value="<?php echo 'user_'.lastRecordedId().'@user.com'; ?>"/>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['gender']; ?></p>
			<select class="form_data" name="gender">
				<?php echo listGender($data['user_sex']); ?>
			</select>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['age']; ?></p>
			<select class="form_data" name="age">
				<?php echo listAge($setting['min_age']); ?>
			</select>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="new_user_form"><?php echo $lang['create']; ?></button>
	<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomModal(clean(),500);
?>