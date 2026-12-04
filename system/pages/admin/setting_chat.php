<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['chat_settings']); ?>
<div class="page_full">
	<div class="page_element">

		<div id="achat_form" data-boom="action/system_save" name="sva_chat" class="form_content">
			<div class="setting_element">
				<p class="label"><?php echo $lang['max_main']; ?></p>
				<select class="form_data" name="max_main">
					<?php echo optionCount($setting['max_main'], 100, 1000, 100); ?>
				</select>
			</div>
			
			<div class="setting_element">
				<p class="label"><?php echo $lang['max_private']; ?></p>
				<select class="form_data" name="max_priv">
					<?php echo optionCount($setting['max_private'], 100, 500, 50); ?>
				</select>
			</div>
			
			<div class="setting_element">
				<p class="label"><?php echo $lang['max_emo']; ?></p>
				<select class="form_data" name="max_emo">
					<?php echo optionCount($setting['max_emo'], 1, 20, 1); ?>
				</select>
			</div>
			
			<div class="setting_element">
				<p class="label"><?php echo $lang['max_offcount']; ?></p>
				<select class="form_data" name="offcount">
					<?php echo optionCount($setting['max_offcount'], 0, 100, 5); ?>
				</select>
			</div>
			
			<div class="setting_element">
				<p class="label"><?php echo $lang['speed']; ?></p>
				<select class="form_data" name="chat_speed">
					<?php echo optionCount($setting['speed'], 1500, 5000, 500, 'ms'); ?>
				</select>
			</div>
			
			<div class="setting_element">
				<p class="label"><?php echo $lang['max_room']; ?></p>
				<select class="form_data" name="max_room">
					<?php echo optionCount($setting['max_room'], 1, 10, 1); ?>
				</select>
			</div>

			<div class="setting_element">
				<p class="label"><?php echo $lang['sub_font']; ?> <?php echo createInfo('subfont'); ?></p>
				<select class="form_data" name="sub_font">
					<?php echo yesNo($setting['sub_font']); ?>
				</select>
			</div>
			
			<div class="setting_element">
				<p class="label"><?php echo $lang['log_join']; ?></p>
				<select class="form_data" name="join_log">
					<?php echo yesNo(useLogs(1)); ?>
				</select>
			</div>
			
			<div class="setting_element">
				<p class="label"><?php echo $lang['log_name']; ?></p>
				<select class="form_data" name="name_log">
					<?php echo yesNo(useLogs(2)); ?>
				</select>
			</div>
			
			<div class="setting_element">
				<p class="label"><?php echo $lang['log_action']; ?></p>
				<select class="form_data" name="action_log">
					<?php echo yesNo(useLogs(3)); ?>
				</select>
			</div>
			
		</div>
		<div class="form_control">
			<button type="button" class="reg_button theme_btn boom_form_request" data-form="achat_form"><?php echo $lang['save']; ?></button>		
		</div>

	</div>
</div>
<?php
echo boomPage(clean());
?>