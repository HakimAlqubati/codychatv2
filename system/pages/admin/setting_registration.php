<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['registration']); ?>
<div class="page_full">
	<div>		
		<div class="tab_menu">
			<ul>
				<li class="tab_menu_item tab_selected" data="rtab" data-z="main_registration"><?php echo $lang['main']; ?></li>
				<li class="tab_menu_item" data="rtab" data-z="guest_registration"><?php echo rankTitle(0); ?></li>
				<li class="tab_menu_item" data="rtab" data-z="action_registration"><?php echo $lang['action']; ?></li>
				<li class="tab_menu_item" data="rtab" data-z="bridge_registration"><?php echo 'Bridge'; ?></li>
			</ul>
		</div>
	</div>
	<div class="page_element">
		<div id="rtab">
			<div id="main_registration" class="tab_zone">
				<div id="mainr_form" data-boom="action/system_save" name="sva_reg" class="form_content">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['allow_registration']; ?></p>
						<select class="form_data" name="reg">
							<?php echo yesNo($setting['registration']); ?>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['max_reg']; ?></p>
						<select class="form_data" name="max_reg">
							<?php echo optionCount($setting['max_reg'], 1, 50, 1); ?>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['validate']; ?></p>
						<select class="form_data" name="activation">
							<?php echo yesNo($setting['activation']); ?>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['max_name']; ?></p>
						<select class="form_data" name="max_name">
							<?php echo optionCount($setting['max_username'], 4, 20, 1); ?>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['min_age']; ?></p>
						<select class="form_data" name="min_age">
							<?php echo optionCount($setting['min_age'], 9, 99, 1); ?>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['coppa']; ?> <?php echo createInfo('coppa'); ?></p>
						<select class="form_data" name="coppa">
							<?php echo onOff($setting['coppa']); ?>
						</select>
					</div>
				</div>
				<div class="form_control">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="mainr_form"><?php echo $lang['save']; ?></button>
				</div>
			</div>
			<div id="action_registration" class="hide_zone tab_zone">
				<div id="actr_form" data-boom="action/system_save" name="sva_ract" class="form_content">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['reg_act']; ?></p>
						<select class="form_data" name="reg_act">
							<option value="0" <?php echo selCurrent($setting['reg_act'], '0'); ?>><?php echo $lang['action_none']; ?></option>
							<option value="1" <?php echo selCurrent($setting['reg_act'], '1'); ?>><?php echo $lang['mute']; ?></option>
							<option value="2" <?php echo selCurrent($setting['reg_act'], '2'); ?>><?php echo $lang['ghost']; ?></option>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['duration']; ?></p>
						<select class="form_data" name="reg_delay">
							<?php echo optionMinutes($setting['reg_delay'], array(1,2,5,10,15,30,45,60,120,180,360)); ?>
						</select>
					</div>
				</div>
				<div class="form_control">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="actr_form"><?php echo $lang['save']; ?></button>
				</div>
			</div>
			<div id="guest_registration" class="hide_zone tab_zone">
				<div id="guest_reg_form" data-boom="action/system_save" name="sva_guest" class="form_content">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['allow']; ?></p>
						<select class="form_data" name="allow_guest">
							<?php echo yesNo($setting['allow_guest']); ?>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['max_greg']; ?></p>
						<select class="form_data" name="max_guest">
							<?php echo optionCount($setting['max_greg'], 1, 20, 1); ?>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['extended_form']; ?> <?php echo createInfo('guest_form'); ?></p>
						<select class="form_data" name="guest_form">
							<?php echo yesNo($setting['guest_form']); ?>
						</select>
					</div>
				</div>
				<div class="form_control">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="guest_reg_form"><?php echo $lang['save']; ?></button>
				</div>
			</div>
			<div id="bridge_registration" class="hide_zone tab_zone">
				<div id="bridge_form" data-boom="action/system_save" name="sva_bridge" class="form_content">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['bridge']; ?> <?php echo createInfo('bridge'); ?></p>
						<select class="form_data" name="use_bridge">
							<?php echo yesNo($setting['use_bridge']); ?>
						</select>
					</div>
				</div>
				<div class="form_control">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="bridge_form"><?php echo $lang['save']; ?></button>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>