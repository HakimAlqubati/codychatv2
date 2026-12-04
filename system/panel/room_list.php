<?php
require(__DIR__ . '/../config_session.php');

start();
?>
<div class="chat_rlist pad15 left_keep">
	<div class="vpad5">
		<div class="rtl_elem">
			<?php if(canRoom()){ ?>
			<button class="small_button theme_btn boom_request" data-boom="box/create_room"><i class="fa fa-plus-circle"></i> <?php echo $lang['add_room']; ?></button>
			<?php } ?>
		</div>
	</div>
	<div id="room_filter" class="room_filters tpad10">
		<div class="room_search bpad5">
			<input class="full_input boom_search hpad15" data-container="container_room" data-target="room_element" placeholder="<?php echo $lang['search']; ?>"/>
		</div>
	</div>
	<div id="container_room" class="tpad10">
		<?php echo getRoomList(2); ?>
	</div>
</div>
<?php
echo boomLeftPanel(clean(), $lang['room_list']);
?>