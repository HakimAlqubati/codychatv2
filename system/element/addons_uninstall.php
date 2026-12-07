<div class="sub_list_item blisting addons_item btauto">
	<div class="sub_list_avatar">
		<img class="lazy" data-src="addons/<?php echo $boom['addons']; ?>/files/icon.png" src="<?php echo imgLoader(); ?>"/>
	</div>
	<div class="sub_list_name addons_name">
		<?php echo boomUnderClear($boom['addons']); ?>
	</div>
	<div class="sub_list_cell bcauto">
		<button class="default_btn button work_button"><i class="fa fa-clock-o"></i> Uninstalling...</button>
		<?php if(is_file(BOOM_PATH . '/addons/' . $boom['addons'] . '/system/config.php')){ ?>
		<?php if(is_file(BOOM_PATH . '/addons/' . $boom['addons'] . '/system/config.php')){ ?>
		<button type="button" class="config_addons button default_btn load_page" data="addons/<?php echo $boom['addons']; ?>/system/config.php"><i class="fa fa-cogs edit_btn"></i> <span class="hide_mobile"><?php echo $lang['settings']; ?></span></button>
		<?php } ?>
		<?php } ?>
		<?php if(boomAllow(100)){ ?>
		<button class="button delete_btn boom_load_request" data-boom="action/system_addons" name="aca_del_addons" data-addons="<?php echo $boom['addons']; ?>"><i class="fa fa-trash-can edit_btn"></i> <span class="hide_mobile"><?php echo $lang['uninstall']; ?></span></button>
		<?php } ?>
	</div>
</div>