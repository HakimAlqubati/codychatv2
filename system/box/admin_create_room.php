<?php
require(__DIR__ . '/../config_session.php');
if(!canManageRoom()){
	die();
}
if(!canRoom()){
	die();
}
start();
?>
<div id="admin_add_room_form">
	<div class="modal_content">
		<div id="addroom_form" data-boom="action/action_rooms" name="sva_add_room" class="form_content">
			<div class="setting_element">
				<p class="label"><?php echo $lang['room_name']; ?></p>
				<input class="form_data full_input" name="name" type="text" maxlength="30" />
			</div>
			<div class="setting_element">	
				<p class="label"><?php echo $lang['room_type']; ?></p>
				<select class="form_data select_room" name="type">
					<?php echo listRoomAccess(); ?>
				</select>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['password']; ?></p>
				<input class="form_data full_input" name="password" type="text" maxlength="20"/>
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['room_description']; ?></p>
				<textarea class="form_data full_textarea medium_textarea" name="description" maxlength="150"></textarea>
			</div>
		</div>
	</div>
	<div class="modal_control">
		<button type="button" class="reg_button theme_btn boom_form_request" data-form="addroom_form"><?php echo $lang['create']; ?></button>
	</div>
</div>
<?php
echo boomModal(clean());
?>