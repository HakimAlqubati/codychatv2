<?php
require(__DIR__ . '/../config_session.php');
if(!isMember($data)){ 
	die();
}
start();
?>
<div class="modal_content">
	<div id="email_form" data-boom="action/action_secure" name="svu_email" data-form-check="set_profile_email, email_password">
		<div class="setting_element ">
			<p class="label"><?php echo $lang['email']; ?></p>
			<input id="set_profile_email" value="<?php echo $data['user_email']; ?>" class="full_input form_data" name="email"/>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['password']; ?></p>
			<input id="email_password" type="password" class="full_input form_data" name="password"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="email_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>