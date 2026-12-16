<?php
require(__DIR__ . '/../config_session.php');

if(!isset($_POST['com'], $_POST['like'])){
	die();
}

$pcom = escape($_POST['com'], true);
$plike = escape($_POST['like'], true);

start();
?>
<div class="modal_title">
	<?php echo $lang['post_options']; ?>
</div>
<div class="modal_content">
	<div class="switch_item bbackhover">
		<div class="switch_item_text">
			<?php echo $lang['post_comments']; ?>
		</div>
		<div class="switch_item_switch">
			<div class="switch_wrap">
				<?php echo createSwitch('set_wcomment', $pcom, 'setWallOptions'); ?>
			</div>
		</div>
	</div>
	<div class="switch_item bbackhover">
		<div class="switch_item_text">
			<?php echo $lang['post_likes']; ?>
		</div>
		<div class="switch_item_switch">
			<div class="switch_wrap">
				<?php echo createSwitch('set_wlike', $plike, 'setWallOptions'); ?>
			</div>
		</div>
	</div>
</div>
<script>
setWallOptions = function(){
	$('#wall_opts').attr('data-com', $('#set_wcomment').attr('data'));
	$('#wall_opts').attr('data-like', $('#set_wlike').attr('data'));
	$('#wall_post_form').attr('data-comment', $('#set_wcomment').attr('data'));
	$('#wall_post_form').attr('data-like', $('#set_wlike').attr('data'));
}
</script>
<?php
echo boomOverModal(clean());
?>