<?php
require(__DIR__ . '/../config_session.php');
start();
?>
<div class="bpad15">
	<div class="text_xxreg bold">
		<?php echo $lang['edit_privacy']; ?>
	</div>
	<div class="text_small sub_text tpad3">
		<?php echo $lang['privacy_text']; ?>
	</div>
</div>
<div class="modal_content">
	<div id="share_form" data-boom="action/action_profile" name="svu_shared">
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['share_age']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('ashare', $data['ashare'], 'share_form'); ?>
				</div>
			</div>
		</div>
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['share_gender']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('sshare', $data['sshare'], 'share_form'); ?>
				</div>
			</div>
		</div>
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['share_location']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('lshare', $data['lshare'], 'share_form'); ?>
				</div>
			</div>
		</div>
		<?php if(isMember($data)){ ?>
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['share_flist']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('fshare', $data['fshare'], 'share_form'); ?>
				</div>
			</div>
		</div>
		<?php } ?>
		<?php if(useGift()){ ?>
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['share_glist']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('gshare', $data['gshare'], 'share_form'); ?>
				</div>
			</div>
		</div>
		<?php } ?>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>