<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['manage_page']); ?>
<div class="page_full">
	<div>		
		<div class="tab_menu">
			<ul>
				<li class="tab_menu_item tab_selected" data="filter_tab" data-z="privacy_policy"><?php echo $lang['privacy']; ?></li>
				<li class="tab_menu_item" data="filter_tab" data-z="terms_of_use"><?php echo $lang['terms']; ?></li>
				<li class="tab_menu_item" data="filter_tab" data-z="chat_rules"><?php echo $lang['rules']; ?></li>
			</ul>
		</div>
	</div>
	<div id="filter_tab">
		<div id="privacy_policy" class="tab_zone">
			<div class="page_element">
				<div id="privacy_form" data-boom="action/system_save" name="save_page" data-page="privacy_policy">
					<textarea class="bmargin10 full_textarea edit_page_box form_data" name="content" spellcheck="false"><?php echo loadPageData('privacy_policy'); ?></textarea>
				</div>
				<button type="button" class="reg_button theme_btn boom_form_request" data-form="privacy_form"><?php echo $lang['save']; ?></button>
			</div>
		</div>
		<div id="terms_of_use" class="tab_zone hide_zone">
			<div class="page_element">
				<div id="terms_form" data-boom="action/system_save" name="save_page" data-page="terms_of_use">
					 <textarea class="bmargin10 full_textarea edit_page_box form_data" name="content" spellcheck="false"><?php echo loadPageData('terms_of_use'); ?></textarea>
				</div>
				<button type="button" class="reg_button theme_btn boom_form_request" data-form="terms_form"><?php echo $lang['save']; ?></button>
			</div>
		</div>
		<div id="chat_rules" class="tab_zone hide_zone">
			<div class="page_element">
				<div id="rules_form" data-boom="action/system_save" name="save_page" data-page="rules">
					 <textarea class="bmargin10 full_textarea edit_page_box form_data" name="content" spellcheck="false"><?php echo loadPageData('rules'); ?></textarea>
				</div>
				<button type="button" class="reg_button theme_btn boom_form_request" data-form="rules_form"><?php echo $lang['save']; ?></button>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>