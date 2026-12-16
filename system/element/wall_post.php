<div class="blist post_element" id="boom_post<?php echo $boom['post_id']; ?>">
	<div class="post_title">
		<div class="post_avatar get_info" data="<?php echo $boom['user_id']; ?>">
			<img src="<?php echo myAvatar($boom['user_tumb']); ?>"/>
		</div>
		<div class="hpad5 post_info maxflow bcell_mid">
			<p class="text_small username <?php echo myColor($boom); ?>"><?php echo $boom['user_name']; ?></p>
			<p class="text_xsmall sub_date"><?php echo displayDate($boom['post_date']); ?></p>
		</div>
		<div onclick="openPostOptions(this);" class="post_edit bcell_mid_center">
			<i class="fa fa-ellipsis-h"></i>
			<div class="post_menu back_menu bshadow fmenu">
				<div  class="submenu_item bhover boom_request" data-boom="box/wall_likes" data-id="<?php echo $boom['post_id']; ?>">
					<?php echo subMenu('heart', $lang['view_likes'], $lang['like_text']); ?>
				</div>
				<?php if(mySelf($boom['post_user'])){ ?>
				<div class="submenu_item bhover boom_request" data-boom="box/wall_options" data-id="<?php echo $boom['post_id']; ?>">
					<?php echo subMenu('cogs', $lang['post_options'], $lang['post_config']); ?>
				</div>
				<?php } ?>
				<?php if(canDeleteWall($boom)){ ?>
				<div class="submenu_item bhover boom_request" data-boom="box/delete_post" data-type="wall" data-id="<?php echo $boom['post_id']; ?>">
					<?php echo subMenu('trash', $lang['delete'], $lang['delete_text']); ?>
				</div>
				<?php } ?>
				<?php if(canReport() && !canDeleteWall($boom)){ ?>
				<div onclick="reportWallLog(<?php echo $boom['post_id']; ?>);" class="submenu_item bhover">
					<?php echo subMenu('exclamation-circle', $lang['report'], $lang['report_text']); ?>
				</div>
				<?php } ?>
			</div>
		</div>
	</div>
	<div class="post_content">
		<?php echo boomPostIt($boom, $boom['post_content']); ?>
		<?php echo boomPostFile($boom['post_file'], $boom['post_file_type']); ?>
	</div>
	<div class="post_control btauto">
		<?php if(allowWallLikes($boom)){ ?>
		<div class="bcell_mid like_container" id="like<?php echo $boom['post_id']; ?>">
			<?php echo getLikes($boom['post_id'], $boom['liked'], 'wall'); ?>
		</div>
		<?php } ?>
		<div id="repcounter<?php echo $boom['post_id']; ?>" data="0" class="bcell_mid comment_count bcauto  boom_request" name="wall_comment" data-boom="box/wall_comment" data-id="<?php echo $boom['post_id']; ?>">
			<span id="repcount<?php echo $boom['post_id']; ?>"><?php echo $boom['reply_count']; ?></span> <img class="comment_icon" src="default_images/icons/comment.svg"/>
		</div>
	</div>
</div>