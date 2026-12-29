<?php 
require(__DIR__ . '/../config.php'); 
if(checkCoppa()){
	echo boomModal(boomTemplate('box/coppa'));
	die();
}
start();
?>
<div id="registration_form_box">
	<div class="modal_title">
		<?php echo $lang['register']; ?>
	</div>
	<div class="modal_content">
		<div id="registration_form" data-boom="action/registration" name="acu_register" data-form-check="reg_username, reg_password" data-form-captcha="true">
			<div class="bpad15">
				<input spellcheck="false" id="reg_username" class="full_input form_data" name="username" type="text" maxlength="<?php echo $setting['max_username']; ?>" autocomplete="username" placeholder="<?php echo $lang['username']; ?>">
			</div>
			<div class="bpad15">
				<input spellcheck="false" id="reg_password" class="full_input form_data" name="password" maxlength="30" type="password" autocomplete="new-password" placeholder="<?php echo $lang['password']; ?>">
			</div>
			<div class="bpad15">
				<select id="login_select_gender" class="form_data" name="gender">
					<?php echo listGender(1); ?>
				</select>
			</div>
			<div class="bpad15">
				<select id="reg_select_age" class="form_data" name="age">
					<option value="0" selected><?php echo $lang['age']; ?> (اختياري)</option>
					<?php for($a = 15; $a <= 80; $a++){ ?>
					<option value="<?php echo $a; ?>"><?php echo $a; ?> سنة</option>
					<?php } ?>
				</select>
			</div>
			<div class="clear"></div>
			<?php if(boomRecaptcha()){ ?>
			<div class="recapcha_div tmargin15">
				<div id="boom_recaptcha" class="register_recaptcha">
				</div>
			</div>
			<?php } ?>
		</div>
	</div>
	<div class="modal_control">
		<button id="trigger_registration" type="button" class="theme_btn full_button large_button boom_form_request" data-form="registration_form"><i class="fa fa-edit"></i> <?php echo $lang['register']; ?></button>
		<div class="rules_text_elem vpad10">
			<p class="rules_text text_xsmall sub_text"><?php echo $lang['i_agree']; ?> <span class="rules_click boom_request" data-boom="box/terms"><?php echo $lang['terms']; ?></span></p>
		</div>
	</div>
</div>
<?php
echo batch(
	batchModal(clean(), 400),
	batchCaptcha()
); 
?>
