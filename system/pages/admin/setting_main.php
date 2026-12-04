<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['main_settings']); ?>
<div class="page_full">
	<div>		
		<div class="tab_menu">
			<ul>
				<li class="tab_menu_item tab_selected" data="main_tab" data-z="main_zone"><?php echo $lang['main']; ?></li>
				<li class="tab_menu_item" data="main_tab" data-z="app_zone"><?php echo $lang['app_settings']; ?></li>
				<li class="tab_menu_item" data="main_tab" data-z="maint_zone"><?php echo $lang['maintenance']; ?></li>
			</ul>
		</div>
	</div>
	<div id="main_tab">
		<div id="main_zone" class="tab_zone">
			<div class="page_element">
				<div id="mform" data-boom="action/system_save" name="sva_main" class="form_content">
					<div class="setting_element">
						<p class="label"><?php echo $lang['index_path']; ?> <?php echo createInfo('index_path'); ?></p>
						<input class="full_input form_data" name="index_path" value="<?php echo $setting['domain']; ?>" type="text"/>
					</div>
					<div class="setting_element">
						<p class="label"><?php echo $lang['site_title']; ?></p>
						<input class="full_input form_data" name="title" value="<?php echo $setting['title']; ?>" type="text"/>
					</div>
					<div class="setting_element">
						<p class="label"><?php echo $lang['site_description']; ?></p>
						<input class="full_input form_data" name="description" value="<?php echo $setting['site_description']; ?>" type="text"/>
					</div>
					<div class="setting_element">
						<p class="label"><?php echo $lang['site_keyword']; ?></p>
						<input class="full_input form_data" name="keyword" value="<?php echo $setting['site_keyword']; ?>" type="text"/>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['timezone']; ?></p>
						<select class="form_data" name="timezone">
							<?php echo getTimezone($setting['timezone']); ?>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['default_language']; ?></p>
						<select class="form_data" name="theme">
							<?php echo listLanguage($setting['language'], 1); ?>
						</select>
					</div>
				</div>
				<div class="form_control">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="mform"><?php echo $lang['save']; ?></button>
				</div>
			</div>
		</div>
		<div id="app_zone" class="tab_zone hide_zone">
			<div class="page_element">
				<div id="aform" data-boom="action/system_save" name="sva_app" class="form_content">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['use_app']; ?></p>
						<select class="form_data" name="use_app">
							<?php echo onOff($setting['use_app']); ?>
						</select>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['app_name']; ?></p>
						<input class="full_input form_data" name="app_name" value="<?php echo $setting['app_name']; ?>" type="text"/>
					</div>
					<div class="setting_element ">
						<p class="label"><?php echo $lang['app_color']; ?></p>
						<input class="full_input form_data" name="app_color" value="<?php echo $setting['app_color']; ?>" type="text"/>
					</div>
				</div>
				<div class="form_control">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="aform"><?php echo $lang['save']; ?></button>
				</div>
			</div>
		</div>
		<div id="maint_zone" class="tab_zone hide_zone">
			<div class="page_element">
				<div id="mtform" data-boom="action/system_save" name="sva_maint" class="form_content">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['maint_mode']; ?></p>
						<select class="form_data" name="maintenance">
							<?php echo onOff($setting['maint_mode']); ?>
						</select>
					</div>
				</div>
				<div class="form_control">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="mtform"><?php echo $lang['save']; ?></button>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>