<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['photo_settings']); ?>
<div class="page_full">
	<div class="page_element">
		<div id="photo_form" data-boom="action/system_save" name="sva_photo" class="form_content">
			<div class="setting_element ">
				<p class="label"><?php echo $lang['use_photo']; ?></p>
				<select class="form_data" name="use_photo">
					<?php echo onOff($setting['use_photo']); ?>
				</select>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['allow_photo']; ?></p>
				<select class="form_data" name="allow_photo">
					<?php echo listRankMember($setting['allow_photo']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['max_photo']; ?></p>
				<select class="form_data" name="max_photo">
					<?php echo optionCount($setting['max_photo'], 1, 20, 1); ?>
				</select>
			</div>
		</div>
		<div class="form_control">
			<button type="button" class="reg_button theme_btn boom_form_request" data-form="photo_form"><?php echo $lang['save']; ?></button>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>