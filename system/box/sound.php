<?php
require(__DIR__ . '/../config_session.php');
start();
?>
<div class="modal_title">
	<?php echo $lang['sound']; ?>
</div>
<div class="modal_content">
	<div id="sound_form" data-boom="action/action_profile" name="svu_sound">
		<div class="sound_menu_settings">
			<div class="switch_item bbackhover">
				<div class="switch_item_text">
					<?php echo $lang['chat_sound']; ?>
				</div>
				<div class="switch_item_switch">
					<div class="switch_wrap">
						<?php echo createSwitchForm('chat', soundStatus(1), 'sound_form'); ?>
					</div>
				</div>
			</div>
			<div class="switch_item bbackhover">
				<div class="switch_item_text">
					<?php echo $lang['private_sound']; ?>
				</div>
				<div class="switch_item_switch">
					<div class="switch_wrap">
						<?php echo createSwitchForm('private', soundStatus(2), 'sound_form'); ?>
					</div>
				</div>
			</div>
			<div class="switch_item bbackhover">
				<div class="switch_item_text">
					<?php echo $lang['notification_sound']; ?>
				</div>
				<div class="switch_item_switch">
					<div class="switch_wrap">
						<?php echo createSwitchForm('notification', soundStatus(3), 'sound_form'); ?>
					</div>
				</div>
			</div>
			<div class="switch_item bbackhover">
				<div class="switch_item_text">
					<?php echo $lang['username_sound']; ?>
				</div>
				<div class="switch_item_switch">
					<div class="switch_wrap">
						<?php echo createSwitchForm('name', soundStatus(4), 'sound_form'); ?>
					</div>
				</div>
			</div>
			<div class="switch_item bbackhover">
				<div class="switch_item_text">
					<?php echo $lang['call_sound']; ?>
				</div>
				<div class="switch_item_switch">
					<div class="switch_wrap">
						<?php echo createSwitchForm('call', soundStatus(5), 'sound_form'); ?>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomOverModal(clean(), 380);
?>