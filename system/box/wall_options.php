<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['id'])){
	die();
}
$id = escape($_POST['id'], true);

$wall = wallDetails($id);

if(empty($wall)){
	die();
}
if(!mySelf($wall['post_user'])){
	die();
}
start();
?>
<div class="modal_title">
	<?php echo $lang['post_options']; ?>
</div>
<div class="modal_content">
	<div id="wall_opt_form" data-boom="action/action_wall" name="svu_woptions" data-id="<?php echo $id; ?>">
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['post_comments']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('comment', $wall['post_comment'], 'wall_opt_form'); ?>
				</div>
			</div>
		</div>
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['post_likes']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('like', $wall['post_like'], 'wall_opt_form'); ?>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomModal(clean());
?>