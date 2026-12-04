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
				<?php echo createSwitch('set_pcomment', $pcom, 'setNewsOptions'); ?>
			</div>
		</div>
	</div>
	<div class="switch_item bbackhover">
		<div class="switch_item_text">
			<?php echo $lang['post_likes']; ?>
		</div>
		<div class="switch_item_switch">
			<div class="switch_wrap">
				<?php echo createSwitch('set_plike', $plike, 'setNewsOptions'); ?>
			</div>
		</div>
	</div>
</div>
<script>
setNewsOptions = function(){
	$('#news_opts').attr('data-com', $('#set_pcomment').attr('data'));
	$('#news_opts').attr('data-like', $('#set_plike').attr('data'));
	$('#news_post_form').attr('data-comment', $('#set_pcomment').attr('data'));
	$('#news_post_form').attr('data-like', $('#set_plike').attr('data'));
}
</script>
<?php
echo boomOverModal(clean());
?>