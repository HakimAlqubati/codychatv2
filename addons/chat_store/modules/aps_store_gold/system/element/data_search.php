<div class="sub_list_item members_item blisting" id="found<?php echo $boom['user_id']; ?>">
	<div class="sub_list_avatar"><div class="aa-admin-avatar-host" data-user="<?php echo (int)$boom['user_id']; ?>">
		<img class="lazy admin_user<?php echo $boom['user_id']; ?>" data-src="<?php echo myAvatar($boom['user_tumb']); ?>" src="<?php echo imgLoader(); ?>"/>
	</div>
	<div class="sub_list_name" onclick="getProfile(<?php echo $boom['user_id']; ?>);">
		<p class="username"><?php echo htmlspecialchars((string)$boom['user_name'], ENT_QUOTES, 'UTF-8'); ?></p>
	</div>
	<div onclick="clearItemStore(<?php echo $boom['user_id']; ?>, '<?php echo (int)$boom['data_store']; ?>'); " class="sub_list_option">
		<i class="fa fa-times edit_btn"></i>
	</div>
</div>