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
		<div id="registration_form" data-boom="action/registration" name="acu_register" data-form-check="reg_username, reg_password, reg_email" data-form-captcha="true" data-form-birth="true">
			<div class="bpad15">
				<input spellcheck="false" id="reg_username" class="full_input form_data" name="username" type="text" maxlength="<?php echo $setting['max_username']; ?>" autocomplete="username" placeholder="<?php echo $lang['username']; ?>">
			</div>
			<div class="bpad15">
				<input spellcheck="false" id="reg_password" class="full_input form_data" name="password" maxlength="30" type="password" autocomplete="new-password" placeholder="<?php echo $lang['password']; ?>">
			</div>
			<div class="bpad15">
				<input spellcheck="false" id="reg_email" class="full_input form_data" name="email" maxlength="80" type="text" autocomplete="email" placeholder="<?php echo $lang['email']; ?>">
			</div>
			<div class="bpad15">
				<select id="login_select_gender" class="form_data" name="gender">
					<?php echo listGender(1); ?>
				</select>
			</div>
			<div class="register_date">
				<p class="label hpad5"><?php echo $lang['birth_date']; ?></p>
				<div class="date_form">
					<div class="date_col date_day">
						<select id="date_day">
							<?php echo listDays(); ?>
						</select>
					</div>
					<div class="date_col date_month">
						<select id="date_month">
							<?php echo listMonths(); ?>
						</select>
					</div>
					<div class="date_col date_year">
						<select id="date_year">
							<?php echo listYears(); ?>
						</select>
					</div>
				</div>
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