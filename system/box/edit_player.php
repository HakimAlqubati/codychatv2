<?php
require(__DIR__ . '/../config_session.php');

if(!isset($_POST['id'])){
	die();
}
$id = escape($_POST['id'], true);
$get_player = $mysqli->query("SELECT * FROM boom_radio_stream WHERE id = '$id'");
if($get_player->num_rows < 1){
	die();
}
else {
	$player = $get_player->fetch_assoc();
}
start();
?>
<div class="modal_content">
	<div id="splayer_form" data-boom="action/action_player" name="svs_player" data-id="<?php echo $player['id']; ?>" class="form_content">
		<div class="setting_element ">
			<p class="label"><?php echo $lang['stream_alias']; ?></p>
			<input class="full_input form_data" name="alias" value="<?php echo $player['stream_alias']; ?>"/>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['stream_url']; ?></p>
			<input class="full_input form_data" name="url" value="<?php echo $player['stream_url']; ?>"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="splayer_form"><?php echo $lang['save']; ?></button>
</div>
<?php
echo boomModal(clean(),500);
?>