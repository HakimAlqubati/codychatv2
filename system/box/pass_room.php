<?php
require(__DIR__ . '/../config_session.php');

if(!isset($_POST['room'])){
	die();
}

$id = escape($_POST['room'], true);

if(!is_numeric($id)){
	die();
}
start();
?>
<div class="centered_element">
	<div class="modal_content">
		<div id="room_pass_form" data-boom="action/action_room" name="acu_join_proom" data-room="<?php echo $id; ?>">
			<div class="pad15">
				<p class="text_large bold bpad5"><?php echo $lang['pass_title']; ?></p>
				<p><?php echo $lang['pass_message']; ?></p>
			</div>
			<div class="setting_element">
				<input id="pass_input" class="full_input centered_element form_data" name="pass" type="password"/>
			</div>
		</div>
	</div>
	<div class="modal_control">
		<button id="access_room" class="reg_button theme_btn boom_form_request" data-form="room_pass_form"><?php echo $lang['ok']; ?></button>
		<button class="close_modal reg_button default_btn"><?php echo $lang['cancel']; ?></button>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>