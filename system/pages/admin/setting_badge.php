<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['badge_settings']); ?>
<div class="page_full">
	<div class="page_element">
		<div id="badge_form" data-boom="action/system_save" name="sva_badge" class="form_content">
			<div class="setting_element ">
				<p class="label"><?php echo $lang['use_badge']; ?></p>
				<select class="form_data" name="use_badge">
					<?php echo onOff($setting['use_badge']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['bachat']; ?></p>
				<select class="form_data" name="bachat">
					<?php echo optionCount($setting['bachat'], 5, 100, 5); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['bagift']; ?></p>
				<select class="form_data" name="bagift">
					<?php echo optionCount($setting['bagift'], 5, 100, 5); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['balike']; ?></p>
				<select class="form_data" name="balike">
					<?php echo optionCount($setting['balike'], 5, 100, 5); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['bafriend']; ?></p>
				<select class="form_data" name="bafriend">
					<?php echo optionCount($setting['bafriend'], 5, 100, 5); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['baruby']; ?></p>
				<select class="form_data" name="baruby">
					<?php echo optionCount($setting['baruby'], 100, 10000, 100); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['bagold']; ?></p>
				<select class="form_data" name="bagold">
					<?php echo optionCount($setting['bagold'], 1000, 100000, 1000); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['babeat']; ?></p>
				<select class="form_data" name="babeat">
					<?php echo optionCount($setting['babeat'], 100, 10000, 100); ?>
				</select>
			</div>
		</div>
		<div class="form_control">
			<button type="button" class="reg_button theme_btn boom_form_request" data-form="badge_form"><?php echo $lang['save']; ?></button>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>