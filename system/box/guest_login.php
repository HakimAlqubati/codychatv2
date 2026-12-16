<?php
require(__DIR__ . '/../config.php');
if(!allowGuest()){
	die();
}
if(checkCoppa()){
	echo boomModal(boomTemplate('box/coppa'));
	die();
}
start();
?>
<div id="guest_form_box">
	<div class="modal_title">
		<?php echo $lang['guest_login']; ?>
	</div>
	<div class="modal_content">
		<div id="guest_login_form" data-boom="action/login" name="acu_guest_login" data-form-captcha="true" data-form-birth="true" data-form-check="guest_username">
			<div>
				<input id="guest_username" class="user_username full_input form_data"  name="username" type="text" maxlength="<?php echo $setting['max_username']; ?>" name="username" autocomplete="off" placeholder="<?php echo $lang['username']; ?>">
			</div>
			<?php if(guestForm()){ ?>
			<div class="vpad15">
				<select class="form_data" name="gender">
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
			<?php } ?>
			<?php if(boomRecaptcha()){ ?>
			<div class="recapcha_div tmargin15">
				<div id="boom_recaptcha" class="guest_recaptcha">
				</div>
			</div>
			<?php } ?>
		</div>
	</div>
	<div class="modal_control">
		<button id="trigger_guest_login" type="button" class="theme_btn full_button large_button boom_form_request" data-form="guest_login_form"><i class="fa fa-sign-in"></i> <?php echo $lang['login']; ?></button>
	</div>
</div>
<?php
echo batch(
	batchModal(clean(), 400),
	batchCaptcha()
); 
?>