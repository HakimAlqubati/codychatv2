<div id="boom_news<?php echo $boom['id']; ?>" data="<?php echo $boom['id']; ?>" class="news_box blist post_element cr_post_card">
	<div class="post_title">
		<div class="post_avatar get_info" data="<?php echo $boom['user_id']; ?>">
			<img src="<?php echo myAvatar($boom['user_tumb']); ?>" style="border-radius:50%;"/>
		</div>
		<div class="bcell_mid hpad5 maxflow post_info">
			<p class="username text_small <?php echo myColor($boom); ?>"><?php echo $boom['user_name']; ?></p>
			<p class="text_xsmall sub_date" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
				<span class="cr_pill_badge cr_pill_rank"><?php echo systemRank($boom['user_rank'], 'rank_icon'); ?> <?php echo rankTitle($boom['user_rank']); ?></span>
				<span><?php echo displayDate($boom['news_date']); ?></span>
			</p>
		</div>
		<div onclick="openPostOptions(this);" class="post_edit bcell_mid_center">
			<i class="fa fa-ellipsis-h"></i>
			<div class="post_menu back_menu bshadow fmenu">
				<div class="submenu_item bhover boom_request" data-boom="box/news_likes" data-id="<?php echo $boom['id']; ?>">
					<?php echo subMenu('heart', $lang['view_likes'], $lang['like_text']); ?>
				</div>
				<?php if(mySelf($boom['news_poster'])){ ?>
				<div class="submenu_item bhover boom_request" data-boom="box/news_options" data-id="<?php echo $boom['id']; ?>">
					<?php echo subMenu('cogs', $lang['post_options'], $lang['post_config']); ?>
				</div>
				<?php } ?>
				<?php if(canDeleteNews($boom)){ ?>
				<div class="submenu_item bhover boom_request" data-boom="box/delete_post" data-type="news" data-id="<?php echo $boom['id']; ?>">
					<?php echo subMenu('trash', $lang['delete'], $lang['delete_text']); ?>
				</div>
				<?php } ?>
				<?php if(canReport() && !canDeleteNews($boom)){ ?>
				<div onclick="reportNewsLog(<?php echo $boom['id']; ?>);" class="submenu_item bhover">
					<?php echo subMenu('exclamation-circle', $lang['report'], $lang['report_text']); ?>
				</div>
				<?php } ?>
			</div>
		</div>
	</div>
	<div class="post_content" style="padding:10px 2px;line-height:1.8;">
		<?php echo boomPostIt($boom, $boom['news_message']); ?>
		<?php echo boomPostFile($boom['news_file'], $boom['news_file_type']); ?>
	</div>
	<div class="post_control btauto">
		<?php if(allowNewsLikes($boom)){ ?>
		<div class="bcell_mid like_container" id="newslike<?php echo $boom['id']; ?>">
			<?php echo getLikes($boom['id'], $boom['liked'], 'news'); ?>
		</div>
		<?php } ?>
		<div id="nrepcounter<?php echo $boom['id']; ?>" data="0" class="bcell_mid comment_count bcauto boom_request" name="news_comment" data-boom="box/news_comment" data-id="<?php echo $boom['id']; ?>">
			<span id="nrepcount<?php echo $boom['id']; ?>"><?php echo $boom['reply_count']; ?></span> <i class="fa-regular fa-comment-dots" style="color:var(--cr-text-muted);"></i>
		</div>
	</div>
</div>
