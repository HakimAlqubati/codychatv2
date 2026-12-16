<?php if(canEditRoom() && canRoomAction($boom, 6)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/edit_room_rank" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-star"></i></div>
	<div class="sub_list_content"><?php echo $lang['change_rank']; ?></div>
</div>
<?php } ?>
<?php if($boom['room_muted'] < time() && canRoomAction($boom, 4, 2)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/room_mute" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-microphone-slash error"></i></div>
	<div class="sub_list_content"><?php echo $lang['mute']; ?></div>
</div>
<?php } ?>
<?php if($boom['room_muted'] > time() && canRoomAction($boom, 4, 2)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action" name="acs_del_action" data-action="room_unmute" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-microphone success"></i></div>
	<div class="sub_list_content"><?php echo $lang['unmute']; ?></div>
</div>
<?php } ?>
<?php if($boom['room_blocked'] < time() && canRoomAction($boom, 5, 2)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/room_block" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa-regular fa-hand error"></i></div>
	<div class="sub_list_content"><?php echo $lang['block']; ?></div>
</div>
<?php } ?>
<?php if($boom['room_blocked'] > time() && canRoomAction($boom, 5, 2)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action" name="acs_del_action" data-action="room_unblock" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa-regular fa-hand success"></i></div>
	<div class="sub_list_content"><?php echo $lang['unblock']; ?></div>
</div>
<?php } ?>