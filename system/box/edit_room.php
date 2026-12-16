<?php
require(__DIR__ . '/../config_session.php');

if(!canManageRoom()){
	die();
}

if(!isset($_POST['id'])){
	die();
}

$target = escape($_POST['id'], true);
$room = roomDetails($target);

if(empty($room)){
	die();
}
start();
?>
<div id="admin_room_form">
	<div class="modal_content">
		<div id="addr_form" data-boom="action/action_rooms" name="sva_room" data-id="<?php echo $room['room_id']; ?>" class="form_content">
			<div class="setting_element">
				<div class="btable">
					<div id="set_room_icon" class="ricon_current_wrap">
						<img class="ricon_current" src="<?php echo myRoomIcon($room['room_icon']); ?>"/>
						<div class="ricon_control olay">
							<div class="ricon_button boom_request" data-boom="action/room_icon" name="acs_del_rimage" data-id="<?php echo $room['room_id']; ?>">
								<i class="fa fa-times"></i>
							</div>
							<div class="ricon_button">
								<p id="staff_room_image"><i class="fa fa-camera" id="ricon_icon" data="fa-camera"></i></p>
								<input id="ricon_image" class="up_input boom_file_request" data-boom="action/room_icon" name="svs_room_image" data-max="riconMax" data-trigger="staff_room_image" data-id="<?php echo $room['room_id']; ?>" type="file">
							</div>
						</div>
					</div>
					<div class="bcell">
					</div>
				</div>
			</div>

			<div class="setting_element">
				<p class="label"><?php echo $lang['room_name']; ?></p>
				<input class="form_data full_input" name="name" maxlength="30" value="<?php echo $room['room_name']; ?>" type="text"/>
			</div>

			<div class="setting_element">
				<p class="label"><?php echo $lang['room_type']; ?></p>
				<select class="form_data" name="access">
					<?php echo listRoomAccess($room['access']); ?>
				</select>
			</div>

			<div class="setting_element">
				<p class="label"><?php echo $lang['password']; ?></p>
				<input class="form_data full_input" name="password" maxlength="20" value="<?php echo $room['password']; ?>" type="text"/>
			</div>

			<?php if(usePlayer()){ ?>
			<div class="setting_element">
				<p class="label"><?php echo $lang['default_player']; ?></p>
				<select class="form_data" name="player">
					<?php echo adminPlayer($room['room_player_id'], 1); ?>
				</select>
			</div>
			<?php } ?>

			<div class="setting_element">
				<p class="label"><?php echo $lang['room_description']; ?></p>
				<textarea class="form_data full_textarea medium_textarea" name="description" maxlength="150"><?php echo $room['description']; ?></textarea>
			</div>
		</div>
	</div>
	<div class="modal_control">
		<button type="button" class="reg_button theme_btn boom_form_request" data-form="addr_form"><?php echo $lang['save']; ?></button>
	</div>
</div>
<?php
echo boomModal(clean(),500);
?>