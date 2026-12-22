<div data="<?php echo $boom['reply_id']; ?>" id="wreply<?php echo $boom['reply_id']; ?>" class="reply_item<?php echo !empty($boom['reply_parent']) ? ' cnm-nested-comment' : ''; ?>">
	<div class="reply_avatar get_info" data="<?php echo $boom['user_id']; ?>">
		<img class="lazy" data-src="<?php echo myAvatar($boom['user_tumb']); ?>" src="<?php echo imgLoader(); ?>"/>
	</div>
	<div class="reply_content">
		<div class="btable">
			<div class="bcell_top maxflow">
				<p class="<?php echo myColor($boom); ?> text_small username"><?php echo $boom['user_name']; ?></p>
				<p class="text_xsmall no_break sub_date"><?php echo displayDate($boom['reply_date']); ?></p>
			</div>
			<?php if(canDeleteWallReply($boom)){ ?>
			<div class="reply_delete bcell_top boom_request" data-boom="box/delete_post" data-type="wall_reply" data-id="<?php echo $boom['reply_id']; ?>">
				<i class="fa fa-times"></i>
			</div>
			<?php } ?>
		</div>
		<?php if(!empty($boom['cnm_reply_to_name'])){ ?><div class="cnm-reply-target">رداً على <?php echo htmlspecialchars($boom['cnm_reply_to_name'], ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
		<div class="text_small vpad3"><?php echo boomPostIt($boom, $boom['reply_content']); ?></div>
		<?php if(!empty($boom['cnm_scope']) && function_exists('cnmCommentReactionBar')){ ?>
		<div class="cnm-comment-tools">
			<?php echo cnmCommentReactionBar($boom, $boom['cnm_scope']); ?>
			<?php if(cnmCanReplyOnComment($boom['cnm_scope'], $boom['cnm_post_id'])){ ?>
			<button type="button" onclick="cnmShowCommentReply(this)" title="رد على التعليق"><i class="fa fa-comment-o"></i> <span><?php echo (int)($boom['cnm_child_count'] ?? 0); ?></span></button>
			<?php } ?>
		</div>
		<?php if(cnmCanReplyOnComment($boom['cnm_scope'], $boom['cnm_post_id'])) echo cnmReplyToCommentForm($boom, $boom['cnm_scope'], $boom['cnm_post_id']); ?>
		<div id="cnm-thread-<?php echo (int)$boom['reply_id']; ?>" class="cnm-thread"></div>
		<?php } ?>
	</div>
</div>