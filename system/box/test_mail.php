<?php 
require(__DIR__ . '/../config_session.php');
if(!boomAllow(100)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="test_mail_form" data-boom="action/system_save" name="test_mail">
		<div class="setting_element">
			<p class="label"><?php echo $lang['email']; ?></p>
			<input class="full_input form_data" name="email" value="<?php echo $data['user_email']; ?>" type="text"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="test_mail_form"><?php echo $lang['save']; ?></button>
	<button class="close_modal reg_button default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomModal(clean());
?>