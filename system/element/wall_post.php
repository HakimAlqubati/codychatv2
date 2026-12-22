<?php
global $data;
$isPinned = !empty($boom['post_pinned']) && (int)$boom['post_pinned'] === 1;
$pid = (int)$boom['post_id'];
?>
<div class="blist post_element cr_post_card <?php echo $isPinned ? 'is_pinned' : ''; ?>" id="boom_post<?php echo $pid; ?>" data-uid="<?php echo (int)$boom['post_user']; ?>">
	<?php if($isPinned){ ?>
	<div class="cr_pinned_badge"><i class="fa-solid fa-thumbtack"></i> مثبت</div>
	<?php } ?>
	<div class="post_title">
		<div class="post_avatar get_info" data="<?php echo $boom['user_id']; ?>">
			<img src="<?php echo myAvatar($boom['user_tumb']); ?>" style="border-radius:50%;"/>
		</div>
		<div class="hpad5 post_info maxflow bcell_mid">
			<p class="text_small username <?php echo myColor($boom); ?>"><?php echo $boom['user_name']; ?></p>
			<p class="text_xsmall sub_date" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
				<span class="cr_pill_badge cr_pill_rank"><?php echo systemRank($boom['user_rank'], 'rank_icon'); ?> <?php echo rankTitle($boom['user_rank']); ?></span>
				<span><?php echo displayDate($boom['post_date']); ?></span>
			</p>
		</div>
		<div onclick="openPostOptions(this);" class="post_edit bcell_mid_center">
			<i class="fa fa-ellipsis-h"></i>
			<div class="post_menu back_menu bshadow fmenu">
				<div class="submenu_item bhover boom_request" data-boom="box/wall_likes" data-id="<?php echo $pid; ?>">
					<?php echo subMenu('heart', $lang['view_likes'], $lang['like_text']); ?>
				</div>
				<?php if(mySelf($boom['post_user'])){ ?>
				<div class="submenu_item bhover boom_request" data-boom="box/wall_options" data-id="<?php echo $pid; ?>">
					<?php echo subMenu('cogs', $lang['post_options'], $lang['post_config']); ?>
				</div>
				<?php } ?>
				<?php if(canDeleteWall($boom)){ ?>
				<div class="submenu_item bhover boom_request" data-boom="box/delete_post" data-type="wall" data-id="<?php echo $pid; ?>">
					<?php echo subMenu('trash', $lang['delete'], $lang['delete_text']); ?>
				</div>
				<?php } ?>
				<?php if(canReport() && !canDeleteWall($boom)){ ?>
				<div onclick="reportWallLog(<?php echo $pid; ?>);" class="submenu_item bhover">
					<?php echo subMenu('exclamation-circle', $lang['report'], $lang['report_text']); ?>
				</div>
				<?php } ?>
			</div>
		</div>
	</div>
	<div class="post_content cr_post_media" style="padding:10px 2px;line-height:1.85;">
		<?php echo boomPostIt($boom, $boom['post_content']); ?>
		<?php echo boomPostFile($boom['post_file'], $boom['post_file_type']); ?>
	</div>
	<div class="post_control btauto">
		<?php if(allowWallLikes($boom)){ ?>
		<div class="bcell_mid like_container" id="like<?php echo $pid; ?>">
			<?php echo getLikes($pid, $boom['liked'], 'wall'); ?>
		</div>
		<?php } ?>
		<div id="repcounter<?php echo $pid; ?>" data="0" class="bcell_mid comment_count bcauto boom_request" name="wall_comment" data-boom="box/wall_comment" data-id="<?php echo $pid; ?>">
			<span id="repcount<?php echo $pid; ?>"><?php echo $boom['reply_count']; ?></span> <i class="fa-regular fa-comment-dots" style="color:var(--cr-text-muted);"></i>
		</div>
	</div>
	<?php if(allowWallComment($boom) && !muted()){ ?>
	<div class="cr_inline_comment">
		<img src="<?php echo myAvatar($data['user_tumb']); ?>" alt=""/>
		<input type="text" id="cr_wcomm_<?php echo $pid; ?>" placeholder="اكتب تعليقك..." onkeydown="if(event.key==='Enter'){event.preventDefault();crSubmitInlineWallComment(<?php echo $pid; ?>,'cr_wcomm_<?php echo $pid; ?>');}"/>
		<button type="button" class="cr_inline_send" onclick="crSubmitInlineWallComment(<?php echo $pid; ?>,'cr_wcomm_<?php echo $pid; ?>');" aria-label="إرسال"><i class="fa-solid fa-paper-plane"></i></button>
	</div>
	<?php } ?>
</div>
