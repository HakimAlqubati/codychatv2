<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['manage_module']); ?>
<div class="page_full">
	<div class="page_element">
		<div id="module_form" data-boom="action/system_save" name="sva_modules" class="form_content">
			<div class="setting_element ">
				<p class="label"><?php echo $lang['use_like']; ?></p>
				<select class="form_data" name="use_like">
					<?php echo onOff($setting['use_like']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['room_system']; ?></p>
				<select class="form_data" name="use_lobby">
					<?php echo onOff($setting['use_lobby']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['wall_system']; ?></p>
				<select class="form_data" name="use_wall">
					<?php echo onOff($setting['use_wall']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['use_geo']; ?></p>
				<select class="form_data" name="use_geo">
					<?php echo onOff($setting['use_geo']); ?>
				</select>
			</div>
			<div class="setting_element ">
				<p class="label"><?php echo $lang['cookie_system']; ?></p>
				<select class="form_data" name="use_cookie">
					<?php echo onOff($setting['cookie_law']); ?>
				</select>
			</div>
		</div>
		<div class="form_control">
			<button type="button" class="reg_button theme_btn boom_form_request" data-form="module_form"><?php echo $lang['save']; ?></button>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>