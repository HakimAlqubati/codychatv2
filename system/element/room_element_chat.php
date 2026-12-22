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
$roomId = (int)$boom['room_id'];
$isCurrent = isset($data['user_roomid']) && ((int)$data['user_roomid'] === $roomId);
$access = (int)$boom['access'];
if($access === 0){
	$accessLabel = 'عام';
	$accessIcon  = 'fa-earth-americas';
	$accessClass = 'is_pub';
} elseif($access === 1){
	$accessLabel = 'الأعضاء';
	$accessIcon  = 'fa-user';
	$accessClass = 'is_mem';
} else {
	$accessLabel = 'مميز';
	$accessIcon  = 'fa-gem';
	$accessClass = 'is_vip';
}
$safeRoomName = htmlspecialchars($boom['room_name'], ENT_QUOTES, 'UTF-8');
?>
<div class="room_element room_celem rl_item cr_room_card <?php echo $isCurrent ? 'is_here is_current' : ''; ?> boom_request" data-boom="<?php echo $file; ?>" name="<?php echo $name; ?>" data-room="<?php echo $roomId; ?>" data-check-access="<?php echo $access; ?>" data-check-room="<?php echo $roomId; ?>">
	<div class="cr_room_ic_box rl_ic_wrap">
		<img class="room_cicon lazy" data-src="<?php echo myRoomIcon($boom['room_icon']); ?>" src="<?php echo imgLoader(); ?>" alt=""/>
	</div>
	<div class="cr_room_mid rl_mid">
		<div class="room_cname cr_room_title">
			<span><?php echo $safeRoomName; ?></span>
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
			<span class="cr_room_type_pill <?php echo $accessClass; ?>"><i class="fa-solid <?php echo $accessIcon; ?>"></i> <?php echo $accessLabel; ?></span>
			<?php if($isCurrent){ ?>
			<span class="cr_room_here"><i class="fa-solid fa-check"></i> أنت هنا</span>
			<?php } ?>
		</div>
	</div>
	<div class="rl_end">
		<div class="cr_room_count_pill">
			<span><?php echo (int)$boom['room_count']; ?></span>
			<span class="cr_dot_on"></span>
		</div>
		<button type="button" class="rl_more" data-id="<?php echo $roomId; ?>" data-name="<?php echo $safeRoomName; ?>" onclick="event.stopPropagation(); if(typeof crRoomMore==='function'){crRoomMore(this);}else if(navigator.clipboard){navigator.clipboard.writeText(window.location.href);if(typeof callSuccess==='function'){callSuccess('تم نسخ رابط الغرفة');}}" aria-label="خيارات الغرفة">
			<i class="fa-solid fa-ellipsis-vertical"></i>
		</button>
	</div>
</div>
