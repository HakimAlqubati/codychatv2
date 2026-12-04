<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['ai']); ?>
<div class="page_full">
	<div>		
		<div class="tab_menu">
			<ul>
				<li class="tab_menu_item tab_selected" data="aitab" data-z="openai"><?php echo $lang['openai']; ?></li>
			</ul>
		</div>
	</div>
	<div class="page_element">
	<div id="aitab">
		<div id="openai" class="tab_zone">
			<div id="ai_form" data-boom="action/system_save" name="sva_ai" class="form_content">
				<div class="setting_element">
					<p class="label"><?php echo $lang['openai_key']; ?> <?php echo createInfo('openai'); ?></p>
					<input class="full_input form_data" name="openai_key" value="<?php echo $setting['openai_key']; ?>" type="text"/>
				</div>
				<div class="setting_element ">
					<p class="label"><?php echo $lang['img_mod']; ?></p>
					<select class="form_data" name="img_mod">
						<?php echo onOff($setting['img_mod']); ?>
					</select>
				</div>
			</div>
			<div class="form_control">
				<button type="button" class="reg_button theme_btn boom_form_request" data-form="ai_form"><?php echo $lang['save']; ?></button>
				<button type="button" class="reg_button default_btn boom_request" data-boom="box/mod_cat"><?php echo $lang['edit_filter']; ?></button>
			</div>
		</div>
	</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>