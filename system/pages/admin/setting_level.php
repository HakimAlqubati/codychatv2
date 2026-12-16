<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['level_settings']); ?>
<div class="page_full">
	<div class="page_element">
		<div id="level_form" data-boom="action/system_save" name="sva_level" class="form_content">
			<div class="setting_element ">
				<p class="label"><?php echo $lang['use_level']; ?></p>
				<select class="form_data" name="use_level">
					<?php echo onOff($setting['use_level']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['level_mode']; ?> <?php echo createInfo('level_mode'); ?></p>
				<select class="form_data" name="level_mode">
					<?php echo optionCount($setting['level_mode'], 5, 50, 1); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['exp_chat']; ?></p>
				<select class="form_data" name="exp_chat">
					<?php echo optionCount($setting['exp_chat'], 0, 10, 1, $lang['xp']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['exp_priv']; ?></p>
				<select class="form_data" name="exp_priv">
					<?php echo optionCount($setting['exp_priv'], 0, 10, 1, $lang['xp']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['exp_post']; ?></p>
				<select class="form_data" name="exp_post">
					<?php echo optionCount($setting['exp_post'], 0, 10, 1, $lang['xp']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['exp_gift']; ?></p>
				<select class="form_data" name="exp_gift">
					<?php echo optionCount($setting['exp_gift'], 0, 10, 1, $lang['xp']); ?>
				</select>
			</div>
		</div>
		<div class="form_control">
			<button type="button" class="reg_button theme_btn boom_form_request" data-form="level_form"><?php echo $lang['save']; ?></button>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>