<?php
require(__DIR__ . '/../config_session.php');
if(!canRoom()){ 
	die();
}
start();
?>
<div id="add_room_form">
	<div class="modal_content">
		<div id="create_room_form" data-boom="action/action_room" name="user_add_room" data-form-check="set_room_name">
			<div class="setting_element">
				<p class="label"><?php echo $lang['room_name']; ?></p>
				<input id="set_room_name" class="full_input form_data" name="name" type="text" maxlength="30" />
			</div>
			<div class="setting_element">	
				<p class="label"><?php echo $lang['room_type']; ?></p>
				<select id="set_room_type" class="select_room form_data"  name="type">
					<?php echo listRoomAccess(); ?>
				</select>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['password']; ?> <span class="theme_color text_xsmall"><?php echo $lang['optional']; ?></span></p>
				<input id="set_room_password" class="full_input form_data" name="pass" type="text" maxlength="20"/>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['room_description']; ?> <span class="theme_color text_xsmall"><?php echo $lang['optional']; ?></span></p>
				<textarea id="set_room_description" class="full_textarea medium_textarea form_data" name="description" type="text" maxlength="150"></textarea>
			</div>
		</div>
	</div>
	<div class="modal_control">
		<button class="reg_button theme_btn boom_form_request" data-form="create_room_form"><i class="fa fa-plus-circle"></i> <?php echo $lang['create']; ?></button>
		<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>