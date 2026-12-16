<div class="sub_list_item blisting addons_item btauto">
	<div class="sub_list_avatar">
		<img class="lazy" data-src="addons/<?php echo $boom; ?>/files/icon.png" src="<?php echo imgLoader(); ?>"/>
	</div>
	<div class="sub_list_name addons_name">
		<?php echo boomUnderClear($boom); ?>
	</div>
	<?php if(boomAllow(100)){ ?>
	<div class="sub_list_cell bcauto">
		<button type="button" class="activate_addons button theme_btn boom_load_request" name="aca_add_addons" data-boom="action/system_addons" data-addons="<?php echo $boom; ?>"><i class="fa fa-upload edit_btn"></i> <span class="hide_mobile"><?php echo $lang['install']; ?></span></button>
	</div>
	<?php } ?>
</div>