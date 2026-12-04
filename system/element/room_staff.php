<div id="roomstaff<?php echo $boom['user_id']; ?>" class="ulist_item bbackhover">
	<div class="ulist_avatar">
		<img class="lazy" data-src="<?php echo myAvatar($boom['user_tumb']); ?>" src="<?php echo imgLoader(); ?>"/>
	</div>
	<div class="ulist_name">
		<p class="username <?php echo myColor($boom); ?>"><?php echo $boom["user_name"]; ?></p>
		<p class="text_small sub_text"><?php echo roomRankTitle($boom['room_rank']); ?></p>
	</div>
	<div class="ulist_rank">
		<?php echo roomRank($boom['room_rank'], 'ulist_ranking'); ?>
	</div>
	<?php if(!mySelf($boom['user_id']) && canEditRoom()){ ?>
	<div class="ulist_option boom_request" data-boom="action/action" name="acs_del_action" data-action="remove_room_rank" data-target="<?php echo $boom['user_id']; ?>">
		<i class="fa fa-times"></i>
	</div>
	<?php } ?>
</div>