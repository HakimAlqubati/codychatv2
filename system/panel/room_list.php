<?php
require(__DIR__ . '/../config_session.php');

start();
?>
<div class="chat_rlist pad15 left_keep cr_rooms_wrap">
	<div id="room_filter" class="rl_head">
		<div class="rl_search_pill">
			<i class="fa-solid fa-magnifying-glass rl_search_ic"></i>
			<input class="rl_search_input boom_search" data-container="container_room" data-target="room_element" placeholder="<?php echo $lang['search']; ?>" autocomplete="off"/>
		</div>
		<?php if(canRoom()){ ?>
		<button type="button" class="rl_add_btn boom_request" data-boom="box/create_room" title="<?php echo $lang['add_room']; ?>" aria-label="<?php echo $lang['add_room']; ?>">
			<i class="fa-solid fa-plus"></i>
		</button>
		<?php } ?>
	</div>
	<div id="container_room" class="rl_card">
		<?php echo getRoomList(2); ?>
	</div>
</div>
<?php
echo boomLeftPanel(clean(), $lang['room_list']);
?>
