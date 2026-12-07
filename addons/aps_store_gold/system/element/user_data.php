<div class="sub_list_item members_item blisting" id="found<?php echo $boom['user_id']; ?>">
	<div class="sub_list_avatar"><div class="aa-admin-avatar-host" data-user="<?php echo (int)$boom['user_id']; ?>">
		<img class="lazy admin_user<?php echo $boom['user_id']; ?>" data-src="<?php echo myAvatar($boom['user_tumb']); ?>" src="<?php echo imgLoader(); ?>"/></div>
		<img class="sub_list_active" src="<?php echo userActive($boom); ?>"/>
	</div>
	<div class="sub_list_name" onclick="getProfile(<?php echo $boom['user_id']; ?>);">
		<p class="username <?php echo myColor($boom); ?>"><?php echo htmlspecialchars((string)$boom['user_name'], ENT_QUOTES, 'UTF-8'); ?></p>
	</div>
	<div class="sub_list_option" style="width: 25%;">
		<button onclick="openSendGold(<?php echo $boom['user_id']; ?>);" type="button" class=" reg_button theme_btn"><i class="fa fa fa-send"></i> <?php echo $lang['send']; ?> </button>
	</div>
</div>