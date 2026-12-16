<?php
require(__DIR__ . '/../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="psadd_form" data-boom="action/system_style" name="sva_add_style" class="form_content">
		<div class="setting_element">
			<p class="label">Style name</p>
			<input class="full_input form_data" name="name" type="text"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="psadd_form"><?php echo $lang['add']; ?></button>
</div>
<?php
echo boomModal(clean(),500);
?>