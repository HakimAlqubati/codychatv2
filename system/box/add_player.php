<?php
require(__DIR__ . '/../config_session.php');
if(!canManagePlayer()){
	die();
}
start();
?>
<div class="modal_content">
	<div id="addplayer_form" data-boom="action/action_player" name="svs_add_player">
		<div class="setting_element ">
			<p class="label"><?php echo $lang['stream_alias']; ?></p>
			<input class="full_input form_data" name="alias"/>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['stream_url']; ?></p>
			<input  class="full_input form_data" name="url"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="addplayer_form"><?php echo $lang['save']; ?></button>
</div>
<?php
echo boomModal(clean(),500);
?>