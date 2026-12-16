<?php
$file = 'system/action/action_room.php';
$description = $lang['room_no_description'];
$name = 'acu_join_room';

if($boom['password'] != ''){
	$file = 'system/box/pass_room.php';
	$name = 'pass_required';
}
if($boom['description'] != ''){
	$description = $boom['description'];
}
?>
<div class="room_element room_elem blisting boom_request" data-boom="<?php echo $file; ?>" name="<?php echo $name; ?>" data-room="<?php echo $boom['room_id']; ?>" data-check-access="<?php echo $boom['access']; ?>">
	<div class="bcell_mid room_icon_wrap">
		<img class="room_icon lazy" data-src="<?php echo myRoomIcon($boom['room_icon']); ?>" src="<?php echo imgLoader(); ?>"/>
	</div>
	<div class="bcell_mid room_content">
		<div class="room_name roomtitle">
			<?php echo $boom['room_name']; ?>
		</div>
		<div class="room_description roomdesc sub_text">
			<?php echo $description; ?>
		</div>
		<div class="btable">
			<?php if(roomPass($boom['password'])){ ?>
			<div class="roomopt bcell_mid">
				<?php echo roomLock($boom['password'], 'room_tag'); ?>
			</div>
			<?php } ?>
			<div class="roomopt bcell_mid">
				<?php echo roomAccess($boom['access'], 'room_tag'); ?>
			</div>
			<?php if(pinnedRoom($boom)){ ?>
			<div class="roomopt bcell_mid">
				<?php echo roomPinned($boom, 'room_tag'); ?>
			</div>
			<?php } ?>
			<div class="bcell_mid room_count hpad3 rtl_aleft">
				<?php echo $boom['room_count']; ?>
			</div>
			<div class="roomopt bcell_mid">
				<img  class="room_tag" src="default_images/rooms/user_count.svg">
			</div>
		</div>
	</div>
</div>
