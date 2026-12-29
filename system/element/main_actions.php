<?php if(canRankUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/admin_edit_rank" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-star"></i></div>
	<div class="sub_list_content"><?php echo $lang['change_rank']; ?></div>
</div>
<?php } ?>
<?php if(!isWarned($boom) && canWarnUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/warn" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-exclamation-triangle warn"></i></div>
	<div class="sub_list_content"><?php echo $lang['warn']; ?></div>
</div>
<?php } ?>
<?php if(!isMuted($boom) && canMuteUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/mute" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-microphone-slash error"></i></div>
	<div class="sub_list_content"><?php echo $lang['mute']; ?></div>
</div>
<?php } ?>
<?php if(isMuted($boom) && canMuteUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action" name="acs_del_action" data-action="unmute" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-microphone success"></i></div>
	<div class="sub_list_content"><?php echo $lang['unmute']; ?></div>
</div>
<?php } ?>
<?php if(!isMainMuted($boom) && !isMuted($boom) && canMuteUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/mute_main" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-microphone-slash error"></i></div>
	<div class="sub_list_content"><?php echo $lang['main_mute']; ?></div>
</div>
<?php } ?>
<?php if(isMainMuted($boom) && !isMuted($boom) && canMuteUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action" name="acs_del_action" data-action="main_unmute" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-microphone-slash success"></i></div>
	<div class="sub_list_content"><?php echo $lang['main_unmute']; ?></div>
</div>
<?php } ?>
<?php if(!isPrivateMuted($boom) && !isMuted($boom) && canMuteUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/mute_private" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-microphone-slash error"></i></div>
	<div class="sub_list_content"><?php echo $lang['private_mute']; ?></div>
</div>
<?php } ?>
<?php if(isPrivateMuted($boom) && !isMuted($boom) && canMuteUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action" name="acs_del_action" data-action="private_unmute" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-microphone-slash success"></i></div>
	<div class="sub_list_content"><?php echo $lang['private_unmute']; ?></div>
</div>
<?php } ?>
<?php if(!isGhosted($boom) && !isMuted($boom) && canGhostUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/ghost" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-ghost error"></i></div>
	<div class="sub_list_content"><?php echo $lang['ghost']; ?></div>
</div>
<?php } ?>
<?php if(isGhosted($boom) && !isMuted($boom) && canGhostUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action" name="acs_del_action" data-action="unghost" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-ghost success"></i></div>
	<div class="sub_list_content"><?php echo $lang['unghost']; ?></div>
</div>
<?php } ?>
<?php if(isKicked($boom) && canKickUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action" name="acs_del_action" data-action="unkick" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-bolt success"></i></div>
	<div class="sub_list_content"><?php echo $lang['unkick']; ?></div>
</div>
<?php } ?>
<?php if(!isKicked($boom) && canKickUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/kick" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-bolt error"></i></div>
	<div class="sub_list_content"><?php echo $lang['kick']; ?></div>
</div>
<?php } ?>
<?php if(isBanned($boom) && canBanUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="action/action" name="acs_del_action" data-action="unban" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-ban success"></i></div>
	<div class="sub_list_content"><?php echo $lang['unban']; ?></div>
</div>
<?php } ?>
<?php if(!isBanned($boom) && canBanUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/ban" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-ban error"></i></div>
	<div class="sub_list_content"><?php echo $lang['ban']; ?></div>
</div>
<?php } ?>
<?php
// Fingerprint Security: show these actions in the native member-action list,
// immediately after Ban and before Delete Account. Permission is rechecked by the endpoint.
if (function_exists('fpAddonIsActive') && fpAddonIsActive() && function_exists('fpCanManageTarget')) {
    if (fpCanManageTarget($boom, 'cemetery_ban')) { ?>
<div class="sub_list_item bbackhover action_item fp_fingerprint_action" data-target-id="<?php echo (int)$boom['user_id']; ?>" onclick="fpOpenSanctionModal(this, 'cemetery')">
    <div class="sub_list_icon"><i class="fa fa-ban error"></i></div>
    <div class="sub_list_content">إرسال إلى المقبرة</div>
</div>
<?php }
    if (fpCanManageTarget($boom, 'jail')) { ?>
<div class="sub_list_item bbackhover action_item fp_fingerprint_action" data-target-id="<?php echo (int)$boom['user_id']; ?>" onclick="fpOpenSanctionModal(this, 'jail')">
    <div class="sub_list_icon"><i class="fa fa-lock warning"></i></div>
    <div class="sub_list_content">إرسال إلى السجن</div>
</div>
<?php }
}
?>
<?php if(canDeleteUser($boom)){ ?>
<div class="sub_list_item bbackhover action_item boom_request" data-boom="box/delete_account" data-target="<?php echo $boom['user_id']; ?>">
	<div class="sub_list_icon"><i class="fa fa-trash-can error"></i></div>
	<div class="sub_list_content"><?php echo $lang['delete_account']; ?></div>
</div>
<?php } ?>