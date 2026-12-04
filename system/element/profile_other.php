<?php if(canViewWallet($boom)){ ?>
<div class="btable blisting proitem boom_request" data-boom="box/admin_wallet" data-target="<?php echo $boom['user_id']; ?>">
	<div class="bcell_mid"><i class="fa fa-wallet  proicon"></i><?php echo $lang['wallet']; ?></div>
</div>
<?php } ?>
<?php if(canUserHistory($boom)){ ?>
<div class="btable blisting proitem boom_request" data-boom="box/admin_history" data-target="<?php echo $boom['user_id']; ?>">
	<div class="bcell_mid"><i class="fa fa-hourglass  proicon"></i><?php echo $lang['history']; ?></div>
</div>
<?php } ?>
<?php if(canNote($boom)){ ?>
<div class="btable blisting proitem boom_request" data-boom="box/admin_note" data-target="<?php echo $boom['user_id']; ?>">
	<div class="bcell_mid"><i class="fa fa-file-text  proicon"></i><?php echo $lang['note']; ?></div>
</div>
<?php } ?>
<?php if(canLookup($boom)){ ?>
<div class="btable blisting proitem boom_request" data-boom="box/admin_lookup" data-target="<?php echo $boom['user_id']; ?>">
	<div class="bcell_mid"><i class="fa fa-globe  proicon"></i><?php echo $lang['whois']; ?></div>
</div>
<?php } ?>
