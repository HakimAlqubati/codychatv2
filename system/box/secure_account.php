<?php
require(__DIR__ . '/../config_session.php');
if(isSecure($data) || !isMember($data)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="secure_form" data-boom="action/action_secure" name="svu_secure" data-form-check="sec_name,sec_pass,sec_email">
		<div class="setting_element">
			<p class="label"><?php echo $lang['username']; ?></p>
			<input type="text" value="<?php echo $data['user_name']; ?>" id="sec_name"  name="name" class="full_input form_data"/>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['password']; ?></p>
			<input type="password" id="sec_pass" name="pass" class="full_input form_data"/>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['email']; ?></p>
			<input type="text" id="sec_email" name="email" class="full_input form_data"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="secure_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
	<button class="reg_button default_btn close_modal"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>