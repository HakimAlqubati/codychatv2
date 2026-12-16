<?php
require(__DIR__ . '/../config_session.php');
if(!canAbout()){ 
	die();
}
start();
?>
<div class="modal_content">
	<div id="about_form" data-boom="action/action_profile" name="svu_about">
		<div class="setting_element">
			<p class="label"><?php echo $lang['about_me']; ?></p>
			<textarea id="set_user_about" class="large_textarea about_area full_textarea form_data" name="about" spellcheck="false" maxlength="800" ><?php echo getUserData($data, 'user_about'); ?></textarea>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" id="save_profile" class="reg_button theme_btn boom_form_request" data-form="about_form"><?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean(), 500);
?>