<?php
require(__DIR__ . '/../config_session.php');
if(!guestCanRegister()){
	die();
}
start();
?>
<div class="modal_content">
	<div id="register_guest_form" data-boom="action/action_member" name="acu_guest_reg" data-form-check="reg_gname,reg_gpass,reg_gemail">
		<div class="setting_element">
			<p class="label"><?php echo $lang['username']; ?></p>
			<input id="reg_gname" type="text" name="name" value="<?php echo $data['user_name']; ?>" class="full_input form_data"/>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['password']; ?></p>
			<input id="reg_gpass" type="text" name="pass" class="full_input form_data"/>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['email']; ?></p>
			<input id="reg_gemail" type="text" name="email" class="full_input form_data"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="register_guest_form"><i class="fa fa-edit"></i> <?php echo $lang['register']; ?></button>
	<button class="reg_button default_btn close_modal"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>