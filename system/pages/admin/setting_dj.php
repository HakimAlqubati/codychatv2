<?php
require(__DIR__ . '/../../config_session.php');

if(!canManageDj()){
	die();
}
start();
?>
<?php echo elementTitle($lang['manage_dj']); ?>
<div class="page_full">
	<div class="page_element">
		<div id="add_dj_form" class="form_content" data-boom="action/action_dj" name="acs_add_dj" data-form-check="dj_name">
			<div class="setting_element ">
				<p class="label"><?php echo $lang['username']; ?></p>
				<input id="dj_name" class="full_input form_data" name="target">
			</div>
		</div>
		<div class="form_control">
			<button type="button" class="reg_button theme_btn boom_form_request" data-form="add_dj_form"><i class="fa fa-plus-circle"></i> <?php echo $lang['add']; ?></button>
		</div>
	</div>
	<div class="page_full">
		<div id="dj_listing" class="page_element">
				<?php echo listDj(); ?>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>