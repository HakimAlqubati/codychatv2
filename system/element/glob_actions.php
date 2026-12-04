<?php if(canPrivate() && userCanPrivate($boom) && !mySelf($boom['user_id']) && !ignoring($boom) && insideChat($boom['cpage'])){ ?>
<div data="<?php echo $boom['user_id']; ?>" value="<?php echo $boom['user_name']; ?>" data-av="<?php echo myAvatar($boom['user_tumb']); ?>" class="gprivate sub_list_item bbackhover action_item">
	<div class="sub_list_icon"><i class="fa fa-comments"></i></div>
	<div class="sub_list_content"><?php echo $lang['private']; ?></div>
</div>
<?php } ?>
<?php if(canCall() && canCallUser($boom) && insideChat($boom['cpage'])){ ?>
<div  data="<?php echo $boom['user_id']; ?>" class="opencall sub_list_item bbackhover action_item">
	<div class="sub_list_icon"><i class="fa fa-phone theme_color"></i></div>
	<div class="sub_list_content"><?php echo $lang['call']; ?></div>
</div>
<?php } ?>
<?php if(canFriend($boom) && userAcceptFriend($boom) && !ignored($boom) && !ignoring($boom) && isMember($data) && isMember($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action_friend" name="acu_add_friend" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-user-plus success"></i></div>
	<div class="sub_list_content"><?php echo $lang['add_friend']; ?></div>
</div>
<?php } ?>
<?php if(!canFriend($boom) && !ignored($boom) && !ignoring($boom) && isMember($data) && isMember($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action_friend" name="acu_del_friend" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-user-times error"></i></div>
	<div class="sub_list_content"><?php echo $lang['unfriend']; ?></div>
</div>
<?php } ?>
<?php if(canSendGift($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/gift" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-gift"></i></div>
	<div class="sub_list_content"><?php echo $lang['send_gift']; ?></div>
</div>
<?php } ?>
<?php if(canShareWallet($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/wallet_share" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-share"></i></div>
	<div class="sub_list_content"><?php echo $lang['share_wallet']; ?></div>
</div>
<?php } ?>
<?php if(!ignoring($boom) && canIgnore($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action_member" name="acu_ignore" data-target="<?php echo $boom['user_id']; ?>" data-glob="1">
	<div class="sub_list_icon"><i class="fa fa-ban error"></i></div>
	<div class="sub_list_content"><?php echo $lang['ignore']; ?></div>
</div>
<?php } ?>
<?php if(ignoring($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action_member" name="acu_unignore" data-target="<?php echo $boom['user_id']; ?>" data-glob="1">
	<div class="sub_list_icon"><i class="fa fa-ban success"></i></div>
	<div class="sub_list_content"><?php echo $lang['unignore']; ?></div>
</div>
<?php } ?>