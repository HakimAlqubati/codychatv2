<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['email_settings']); ?>
<div class="page_full">
	<div class="page_element">
		<div id="cmail_form" data-boom="action/system_save" name="sva_email" class="form_content">
			<div class="setting_element ">
				<p class="label"><?php echo $lang['mail_type']; ?></p>
				<select class="form_data" name="mail_type">
					<option <?php echo selCurrent($setting['mail_type'], 'mail'); ?> value="mail">mail</option>
					<option <?php echo selCurrent($setting['mail_type'], 'smtp'); ?> value="smtp">smtp</option>
				</select>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['site_email']; ?></p>
				<input class="full_input form_data" name="site_email" value="<?php echo $setting['site_email']; ?>" type="text"/>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['email_from']; ?></p>
				<input class="full_input form_data" name="email_from" value="<?php echo $setting['email_from']; ?>" type="text"/>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['smtp_host']; ?></p>
				<input class="full_input form_data" name="smtp_host" value="<?php echo $setting['smtp_host']; ?>" type="text"/>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['smtp_username']; ?></p>
				<input class="full_input form_data" name="smtp_user" value="<?php echo $setting['smtp_username']; ?>" type="text"/>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['smtp_password']; ?></p>
				<input class="full_input form_data" name="smtp_pass" type="password" value="<?php echo $setting['smtp_password']; ?>"/>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['smtp_port']; ?></p>
				<input class="full_input form_data" name="smtp_port" value="<?php echo $setting['smtp_port']; ?>" type="text"/>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['smtp_encryption']; ?></p>
				<select class="form_data" name="smtp_type">
					<option <?php echo selCurrent($setting['smtp_type'], 'tls'); ?> value="tls">tls</option>
					<option <?php echo selCurrent($setting['smtp_type'], 'ssl'); ?> value="ssl">ssl</option>
				</select>
			</div>
		</div>
		<div class="form_control">
			<button type="button" class="reg_button theme_btn boom_form_request" data-form="cmail_form"><?php echo $lang['save']; ?></button>
			<button type="button" class="reg_button default_btn boom_request" data-boom="box/test_mail"><i class="fa fa-envelope-o"></i> <?php echo $lang['test']; ?></button>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>