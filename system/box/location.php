<?php
require(__DIR__ . '/../config_session.php');
start();
?>
<div class="modal_content">
	<div id="location_form" data-boom="action/action_profile" name="svu_location">
		<div class="setting_element ">
			<p class="label"><?php echo $lang['language']; ?></p>
			<select id="set_profile_language" class="form_data" name="language">
				<?php echo listLanguage($data['user_language'], 1); ?>
			</select>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['country']; ?></p>
			<select id="set_profile_country" class="form_data" name="country">
				<?php echo listCountry($data['country']); ?>
			</select>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['user_timezone']; ?></p>
			<select id="set_profile_timezone" class="form_data" name="timezone">
				<?php echo getTimezone($data['user_timezone']); ?>
			</select>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="location_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean(), 460);
?>