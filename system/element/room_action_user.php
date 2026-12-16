<?php
$time_left = boomTimeLeft($boom['timer']);
?>
<div id="ruaction<?php echo $boom['user_id']; ?>" class="ulist_item bbackhover">
	<div class="ulist_avatar">
		<img class="lazy" data-src="<?php echo myAvatar($boom['user_tumb']); ?>" src="<?php echo imgLoader(); ?>"/>
	</div>
	<div class="ulist_name">
		<p class="username <?php echo myColor($boom); ?>"><?php echo $boom["user_name"]; ?></p>
		<?php if($time_left != ''){ ?>
		<p class="sub_text text_xsmall"><?php echo $time_left; ?></p>
		<?php } ?>
	</div>
	<div class="ulist_option boom_request" data-boom="action/action" name="acs_del_action" data-action="<?php echo $boom['action']; ?>" data-target="<?php echo $boom['user_id']; ?>" data-setting="1">
		<i class="fa fa-times"></i>
	</div>
</div>