<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
$target = escape($_POST['target'], true);
$user = userDetails($target);
if(empty($user)){
	die();
}
if(!canBlockUser($user)){
	die();
}
start();
?>
<div class="modal_title">
	<?php echo $lang['block_feature']; ?>
</div>
<div class="modal_content">
	<div id="block_form" data-boom="action/action_users" name="svs_block" data-target="<?php echo $user['user_id']; ?>">
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['block_upload']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('bupload', $user['bupload'], 'block_form'); ?>
				</div>
			</div>
		</div>
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['block_comment']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('bnews', $user['bnews'], 'block_form'); ?>
				</div>
			</div>
		</div>
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['block_call']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('bcall', $user['bcall'], 'block_form'); ?>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>