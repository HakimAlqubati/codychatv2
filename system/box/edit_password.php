<?php
require(__DIR__ . '/../config_session.php');
if(!boomAllow(1)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="pass_form" data-boom="action/action_secure" name="svu_pass" data-form-check="actual_pass,new_pass,repeat_pass">
	<div class="setting_element">
		<p class="label"><?php echo $lang['actual_pass']; ?></p>
		<input id="actual_pass" class="full_input form_data" name="actual_pass" maxlength="30" type="password"/>
	</div>
	<div class="setting_element">
		<p class="label"><?php echo $lang['new_pass']; ?></p>
		<input id="new_pass" class="full_input form_data" name="new_pass"  maxlength="30" type="password"/>
	</div>
	<div class="setting_element">
		<p class="label"><?php echo $lang['repeat_pass']; ?></p>
		<input id="repeat_pass" class="full_input form_data" name="repeat_pass" maxlength="30" type="password"/>
	</div>
</div>
<div class="modal_control">
	<button type="button" id="change_password" class="reg_button theme_btn boom_form_request" data-form="pass_form"><?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>