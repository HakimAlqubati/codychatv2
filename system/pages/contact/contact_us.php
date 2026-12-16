<?php
$cname = '';
$cemail = '';
if(boomLogged()){
	$cname = $data['user_name'];
	$cemail = $data['user_email'];
}
?>
<div class="page_full vheight">
	<?php echo pageTitle($lang['contact_us'], 'envelope'); ?>
	<div class="page_element">
		<div id="contact_wrap"class="pad15">
			<div id="contact_form" data-boom="action/action_contact" name="acu_send_contact" data-form-check="contact_name,contact_email,contact_message" data-form-captcha="true">
				<div class="contact_top bpad20">
					<p><?php echo $lang['contact_top']; ?></p>
				</div>
				<div class="setting_element">
					<p class="label"><?php echo $lang['contact_name']; ?></p>
					<input value="<?php echo $cname; ?>" maxlength="50" id="contact_name" class="full_input form_data" name="name"/>
				</div>
				<div class="setting_element">
					<p class="label"><?php echo $lang['email']; ?></p>
					<input value="<?php echo $cemail; ?>" maxlength="50" id="contact_email" class="full_input form_data" name="email"/>
				</div>
				<div class="setting_element">
					<p class="label"><?php echo $lang['message']; ?></p>
					<textarea value="" autocomplete="false" spellcheck="false" maxlength="2000" id="contact_message" class="large_textarea full_textarea form_data" name="message"></textarea>
				</div>
				<?php if(boomRecaptcha()){ ?>
				<div id="contact_recapt" class="recapcha_div vpad10">
					<div id="boom_recaptcha" class="contact_recapt">
					</div>
				</div>
				<?php } ?>
			</div>
			<div id="contact_send" class="tpad5">
				<button class="reg_button theme_btn boom_form_request" data-form="contact_form"><i class="fa fa-paper-plane"></i> <?php echo $lang['send']; ?></button>
			</div>
		</div>
	</div>
</div>
<script>
$(document).ready(function(){
	selectIt();
	readyCaptcha = function(){
		renderCaptcha();
	}
});
</script>