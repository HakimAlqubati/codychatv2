<?php
require(__DIR__ . '/../config_session.php');

if(!canEditRoom()){
	die();
}
$room = roomDetails($data['user_roomid']);

start();
?>
<div class="modal_title">
	<?php echo $lang['room_settings']; ?>
</div>
<div class="modal_content">
	<div class="setting_element">
		<div class="btable">
			<div id="set_room_icon" class="ricon_current_wrap">
				<img id="room_icon_current" class="ricon_current" src="<?php echo myRoomIcon($room['room_icon']); ?>"/>
				<div class="ricon_control olay">
					<div class="ricon_button boom_request" data-boom="action/room_icon" name="acu_del_rimage">
						<i class="fa fa-times"></i>
					</div>
					<div class="ricon_button">
						<p id="room_file_icon"><i class="fa fa-camera" id="ricon_icon" data="fa-camera"></i></p>
						<input id="ricon_image" class="up_input boom_file_request" data-boom="action/room_icon" name="svu_room_image" data-max="riconMax" data-trigger="room_file_icon" type="file">
					</div>
				</div>
			</div>
			<div class="bcell">
			</div>
		</div>
	</div>
	<div id="save_room_form" data-boom="action/action_room" name="svu_room" data-form-check="set_room_name">
	<div class="setting_element">
		<p class="label"><?php echo $lang['room_name']; ?></p>
		<input id="set_room_name" maxlength="30" class="full_input form_data" name="name" value="<?php echo $room['room_name']; ?>" type="text"/>
	</div>
	<div class="setting_element ">
		<p class="label"><?php echo $lang['room_type']; ?></p>
		<select id="set_room_access" class="form_data" name="access">
			<?php echo listRoomAccess($room['access']); ?>
		</select>
	</div>
	<div class="setting_element">
		<p class="label"><?php echo $lang['password']; ?></p>
		<input id="set_room_password" maxlength="20" class="full_input form_data" name="password" value="<?php echo $room['password']; ?>" type="text"/>
	</div>
	<?php if(usePlayer()){ ?>
	<div class="setting_element ">
		<p class="label"><?php echo $lang['default_player']; ?></p>
		<select id="set_room_player" class="form_data" name="player">
			<?php echo adminPlayer($room['room_player_id'], 1); ?>
		</select>
	</div>
	<?php } ?>
	<div class="setting_element">
		<p class="label"><?php echo $lang['room_description']; ?></p>
		<textarea id="set_room_description" class="full_textarea medium_textarea form_data" name="description" type="text" maxlength="150"><?php echo $room['description']; ?></textarea>
	</div>
</div>
<div class="modal_control">
	<button type="button" id="save_room" class="reg_button theme_btn boom_form_request" data-form="save_room_form"><?php echo $lang['save']; ?></button>
</div>
<?php
echo boomModal(clean(), 500);
?>