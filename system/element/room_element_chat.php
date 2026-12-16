<?php
global $data;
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
$isCurrent = isset($data['user_roomid']) && ((int)$data['user_roomid'] === (int)$boom['room_id']);
$accessLabel = ((int)$boom['access'] > 1) ? 'مميز' : 'عام';
?>
<div class="room_element room_celem cr_room_card <?php echo $isCurrent ? 'is_current' : ''; ?> boom_request" data-boom="<?php echo $file; ?>" name="<?php echo $name; ?>" data-room="<?php echo $boom['room_id']; ?>" data-check-access="<?php echo $boom['access']; ?>" data-check-room="<?php echo $boom['room_id']; ?>">
	<div class="cr_room_ic_box">
		<img class="room_cicon lazy" data-src="<?php echo myRoomIcon($boom['room_icon']); ?>" src="<?php echo imgLoader(); ?>" alt=""/>
	</div>
	<div class="cr_room_mid">
		<div class="room_cname cr_room_title">
			<span><?php echo htmlspecialchars($boom['room_name'], ENT_QUOTES, 'UTF-8'); ?></span>
			<?php if(pinnedRoom($boom)){ ?>
			<i class="fa-solid fa-thumbtack" style="color:var(--cr-purple);font-size:12px;"></i>
			<?php } ?>
			<?php if(roomPass($boom['password'])){ ?>
			<i class="fa-solid fa-lock" style="color:#f59e0b;font-size:11px;"></i>
			<?php } ?>
		</div>
		<div class="room_cdescription cr_room_desc">
			<?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?>
		</div>
		<div class="cr_room_tags">
			<span class="cr_room_type_pill"><i class="fa-solid fa-globe"></i> <?php echo $accessLabel; ?></span>
			<?php if($isCurrent){ ?>
			<span class="cr_room_here"><i class="fa-solid fa-check"></i> أنت هنا</span>
			<?php } ?>
		</div>
	</div>
	<div class="cr_room_count_pill">
		<span><?php echo (int)$boom['room_count']; ?></span>
		<span class="cr_dot_on"></span>
	</div>
</div>
