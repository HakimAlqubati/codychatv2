<?php
require(__DIR__ . '/../../config_session.php');

if(!canManageRoom()){
	die();
}
start();
?>
<?php echo elementTitle($lang['manage_room']); ?>
<div class="page_full">
	<div class="page_element">
		<div class="admin_add_room">
			<button class="reg_button theme_btn boom_request" data-boom="box/admin_create_room"><i class="fa fa-plus-circle"></i> <?php echo $lang['add_room']; ?></button>
		</div>
		<div id="rom_search" class="vpad15">
			<div class="search_bar">
				<input placeholder="<?php echo $lang['search']; ?>" class="full_input boom_search" data-container="room_listing" data-target="room_item" type="text"/>
				<div class="clear"></div>
			</div>
		</div>
	</div>
	<div class="page_element">
		<div id="room_listing">
			<?php echo adminRoomList(); ?>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>