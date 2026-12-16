<div id="adminplayer<?php echo $boom['id']; ?>" class="sub_list_item blisting stream_item">
	<?php echo $boom['default']; ?>
	<div class="sub_list_name">
		<?php echo $boom['stream_alias']; ?>
	</div>
	<div  class="sub_list_option boom_request" data-boom="box/edit_player" data-id="<?php echo $boom['id']; ?>">
		<i class="fa fa-edit"></i>
	</div>
	<div class="sub_list_option boom_request" data-boom="action/action_player" name="acs_del_player" data-id="<?php echo $boom['id']; ?>">
		<i class="fa fa-times"></i>
	</div>
</div>