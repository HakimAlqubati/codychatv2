<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['database_management']); ?>
<div class="page_full">
	<div class="page_element">
		<div id="cdata_form" data-boom="action/system_save" name="sva_data" class="form_content">
			<div class="setting_element ">
				<p class="label"><?php echo $lang['max_avatar']; ?></p>
				<select class="form_data" name="max_avatar">
					<?php echo optionCount($setting['max_avatar'], 1, 10, 1, 'mb'); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['max_cover']; ?></p>
				<select class="form_data" name="max_cover">
					<?php echo optionCount($setting['max_cover'], 1, 10, 1, 'mb'); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['max_ricon']; ?></p>
				<select class="form_data" name="max_ricon">
					<?php echo optionCount($setting['max_ricon'], 1, 10, 1, 'mb'); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['max_pphoto']; ?></p>
				<select class="form_data" name="max_pphoto">
					<?php echo optionCount($setting['max_pphoto'], 1, 10, 1, 'mb'); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['max_music']; ?></p>
				<select class="form_data" name="max_music">
					<?php echo optionCount($setting['max_music'], 1, 20, 1, 'mb'); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['max_file']; ?></p>
				<select class="form_data" name="max_file">
					<?php echo optionCount($setting['file_weight'], 1, 50, 1, 'mb'); ?>
					<?php echo optionCount($setting['file_weight'], 60, 500, 20, 'mb'); ?>
				</select>
			</div>
		</div>
		<div class="form_control">
			<button type="button" class="reg_button theme_btn boom_form_request" data-form="cdata_form"><?php echo $lang['save']; ?></button>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>